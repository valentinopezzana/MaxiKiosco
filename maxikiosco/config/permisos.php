<?php
// Este archivo centraliza los nombres, permisos y controles de acceso del menú.
// Las páginas protegidas incluyen este archivo y llaman a la función de control correspondiente.

// INICIO: catálogo de tarjetas y sus rutas.
// La clave (por ejemplo, 'productos') identifica al módulo en la base de datos
// y también es el valor que se usa en los controles de acceso.
function catalogoModulosMaxikiosco(): array
{
    return [
        'tienda' => ['nombre' => 'Tienda ⭐⭐⭐', 'imagen' => 'img/Tienda.png', 'ruta' => 'tienda/tienda.php'],
        'turnos' => ['nombre' => 'Turnos ⭐⭐⭐', 'imagen' => 'img/Turno.png', 'ruta' => 'turnos/turno.php'],
        'proveedores' => ['nombre' => 'Proveedores ⭐⭐⭐', 'imagen' => 'img/Proveedor.png', 'ruta' => 'proveedores/proveedor.php'],
        'productos' => ['nombre' => 'Productos ⭐⭐⭐', 'imagen' => 'img/Producto.png', 'ruta' => 'productos/producto.php'],
        'usuarios' => ['nombre' => 'Usuarios ⭐⭐⭐', 'imagen' => 'img/Usuario.png', 'ruta' => 'usuarios/usuario.php'],
        'reportes' => ['nombre' => 'Reportes ⭐⭐⭐', 'imagen' => 'img/Reporte.png', 'ruta' => 'reportes/reporte.php'],
        'tiendaantigua' => ['nombre' => 'Tienda Antigua ⭐⭐⭐', 'imagen' => 'img/TiendaAntigua.png', 'ruta' => 'tiendaantigua/tiendaantigua.php'],
    ];
}
// FIN: catálogo de tarjetas y sus rutas.

// INICIO: creación de la tabla de permisos.
// La tabla guarda una fila por rol y módulo; Permitido vale 1 si tiene acceso y 0 si no.
// IF NOT EXISTS permite llamar esta función muchas veces sin duplicar la tabla.
function crearTablaPermisosMaxikiosco(mysqli $conexion): void
{
    static $creada = false;
    if ($creada) {
        return;
    }

    $conexion->query(
        "CREATE TABLE IF NOT EXISTS permisos_roles (
            Rol VARCHAR(20) NOT NULL,
            Modulo VARCHAR(50) NOT NULL,
            Permitido TINYINT(1) NOT NULL DEFAULT 0,
            PRIMARY KEY (Rol, Modulo)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );
    $creada = true;
}
// FIN: creación de la tabla de permisos.

// INICIO: consulta del rol actual.
// Se consulta MySQL en vez de confiar solo en la sesión, para respetar cambios de rol
// hechos desde otra pantalla. El resultado se guarda en memoria durante esta petición.
function rolActualMaxikiosco(mysqli $conexion): ?string
{
    static $rol = false;
    if ($rol !== false) {
        return $rol;
    }

    $usuarioId = (int) ($_SESSION['usuario_id'] ?? 0);
    if ($usuarioId < 1) {
        return $rol = null;
    }

    $consulta = $conexion->prepare('SELECT Rol FROM usuarios WHERE ID_Usuario = ? LIMIT 1');
    $consulta->bind_param('i', $usuarioId);
    $consulta->execute();
    $fila = $consulta->get_result()->fetch_assoc();
    if (!$fila) {
        $_SESSION = [];
        return $rol = null;
    }

    $rol = strtolower(trim((string) $fila['Rol']));
    $_SESSION['usuario_rol'] = $rol;
    return $rol;
}
// FIN: consulta del rol actual.

// INICIO: armado de los permisos efectivos del usuario.
// Primero todos los módulos quedan denegados. Admin recibe acceso completo;
// user solo recibe los módulos marcados en permisos_roles.
function obtenerPermisosModulosMaxikiosco(mysqli $conexion): array
{
    $modulos = catalogoModulosMaxikiosco();
    $permisos = array_fill_keys(array_keys($modulos), false);
    $rol = rolActualMaxikiosco($conexion);

    if ($rol === 'admin') {
        return array_fill_keys(array_keys($modulos), true);
    }
    if ($rol !== 'user') {
        return $permisos;
    }

    crearTablaPermisosMaxikiosco($conexion);
    $consulta = $conexion->prepare('SELECT Modulo FROM permisos_roles WHERE Rol = ? AND Permitido = 1');
    $consulta->bind_param('s', $rol);
    $consulta->execute();
    foreach ($consulta->get_result()->fetch_all(MYSQLI_ASSOC) as $fila) {
        if (array_key_exists($fila['Modulo'], $permisos)) {
            $permisos[$fila['Modulo']] = true;
        }
    }

    return $permisos;
}
// FIN: armado de los permisos efectivos.

// INICIO: protección de una página o acción de un módulo.
// Devuelve 401 si no hay sesión, 404 si la clave no existe y 403 si el usuario
// no tiene permiso. Si el control termina sin exit, el módulo puede continuar.
function exigirModuloMaxikiosco(mysqli $conexion, string $modulo): void
{
    if (rolActualMaxikiosco($conexion) === null) {
        http_response_code(401);
        exit('Inicia sesión para continuar.');
    }

    if (!array_key_exists($modulo, catalogoModulosMaxikiosco())) {
        http_response_code(404);
        exit('La sección solicitada no existe.');
    }

    $permisos = obtenerPermisosModulosMaxikiosco($conexion);
    if (empty($permisos[$modulo])) {
        http_response_code(403);
        exit('No tienes permiso para acceder a esta sección.');
    }
}
// FIN: protección de módulo.

// INICIO: protección exclusiva para administradores.
// Se usa en la pantalla que cambia los permisos del rol user.
function exigirAdminMaxikiosco(mysqli $conexion): void
{
    if (rolActualMaxikiosco($conexion) === null) {
        http_response_code(401);
        exit('Inicia sesión para continuar.');
    }

    if (rolActualMaxikiosco($conexion) !== 'admin') {
        http_response_code(403);
        exit('Solo un administrador puede gestionar los permisos.');
    }
}
// FIN: protección de administrador.
