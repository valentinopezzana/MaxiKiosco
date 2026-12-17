<!----------------------- [ ESTRUCTURA PRINCIPAL PARA QUE EL CODIGO FUNCIONE EN CASCADA ] ----------------------->

<!-------------------------------------- [ CONEXION MYSQL conexionbd.php y sesion.php ] -------------------------------------->


<?php

// ===== INICIO 1: CARGAR SERVICIOS Y MENSAJES =====
// Este bloque se encarga de iniciar la sesión del usuario y conectar con la base de datos.
// Sin esto, no se puede saber si el usuario ya está logueado ni verificar sus datos.
require_once __DIR__ . '/config/sesion.php';
require_once __DIR__ . '/config/conexionbd.php';
// Trae el catálogo de módulos y las funciones para consultar permisos.
require_once __DIR__ . '/config/permisos.php';
require_once __DIR__ . '/config/autenticacion.php';
require_once __DIR__ . '/config/csrf.php';

// Variable para guardar mensajes que luego se muestran en pantalla.
$mensaje = '';
// ===== FIN 1: CARGAR SERVICIOS Y MENSAJES =====

// ===== INICIO 2: CERRAR SESION =====
// El formulario de salida envía accion=cerrar_sesion; se vacía la sesión y vuelve al menú sin autenticar.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'cerrar_sesion') {
    exigirTokenCsrfMaxikiosco($_POST['csrf'] ?? null);
    session_unset();
    session_destroy();
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}
// ===== FIN 2: CERRAR SESION =====

// ===== INICIO 3: INICIAR SESION =====
// Comprueba usuario y contraseña; si coinciden, guarda ID, nombre y rol en la sesión.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'login') {
    exigirTokenCsrfMaxikiosco($_POST['csrf'] ?? null);
    $usuarioEntrada = $_POST['usuario'] ?? '';
    $passwordEntrada = $_POST['contraseña'] ?? '';
    $usuarioInput = is_string($usuarioEntrada) ? trim($usuarioEntrada) : '';
    $passwordInput = is_string($passwordEntrada) ? $passwordEntrada : '';

    // Primero verificamos que ambos campos no estén vacíos.
    if ($usuarioInput !== '' && $passwordInput !== '') {
        $usuarioSesion = autenticarUsuarioMaxikiosco($conexion, $usuarioInput, $passwordInput);

        if ($usuarioSesion) {
            session_regenerate_id(true);
            $_SESSION['usuario_id'] = (int) $usuarioSesion['ID_Usuario'];
            $_SESSION['usuario_nombre'] = $usuarioSesion['Nombre'];
            $_SESSION['usuario_usuario'] = $usuarioSesion['Usuario'];
            $_SESSION['usuario_rol'] = $usuarioSesion['Rol'];
            $logueado = true;
            $nombreUsuario = $usuarioSesion['Nombre'];
            header('Location: ' . $_SERVER['PHP_SELF']);
            exit;
        } else {
            $mensaje = 'Usuario o contraseña incorrectos.';
        }
    } else {
        $mensaje = 'Complete usuario y contraseña.';
    }
}
// ===== FIN 3: INICIAR SESION =====

// ===== INICIO 4: CALCULAR ROL Y PERMISOS DEL MENU =====
// El rol se consulta desde la base para que los cambios recientes surtan efecto.
$esAdmin = $logueado && rolActualMaxikiosco($conexion) === 'admin';
// Admin recibe todos los módulos; user solo los que seleccionó el administrador en roles.php.
$permisosModulos = $logueado ? obtenerPermisosModulosMaxikiosco($conexion) : [];
// Si la cuenta ya no existe, la sesión deja de considerarse válida.
$logueado = $logueado && rolActualMaxikiosco($conexion) !== null;
// ===== FIN 4: CALCULAR ROL Y PERMISOS DEL MENU =====
?>

<!-------------------------------------- [ CONEXION MYSQL conexionbd.php y sesion.php ] -------------------------------------->

<!-- [ Inicio ] -->
    <!-- Inicio (En esta parte se encuenta el codigo de inicio para crear mi pagina Html) -->
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Maxikiosco</title>
<!-- [ Inicio ] -->

<!-- [ Extensiones ] -->
    <!-- Extensiones (Son mejoras visuales para hacer la pagina mas llamativa) --> 

            <!-- [ Bootstrap CSS ] -->
                <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
            <!-- [ Bootstrap CSS ] -->

            <!-- [ Estilos CSS ] -->
                <!-- Estilos CSS (Esta forma seria para tener los estilos por separado en otra pagina si abrumar el proyecto) -->
                    <link rel="stylesheet" href="styles.css">
            <!-- [ Estilos CSS ] -->
                <!-- CSS para efectos hover en cards -->
                <style>
                    .card:hover {
                        transform: translateY(-5px);
                        box-shadow: 0 8px 16px rgba(0, 0, 0, 0.2) !important;
                    }
                </style>
                <!-- CSS para el color principal del fondo -->
                <style>
                    body {
                        background-color: #dce3e7;
                    }
                </style>
                
            <!-- [ Imagen de logo personalizado ] -->
                <link rel="icon" href="https://i.pinimg.com/736x/5d/80/c0/5d80c0c6e4947cffecd10745c854e3ed.jpg">
            <!-- [ Imagen de logo personalizado ] -->

<!-- [ Extensiones ] -->
</head>
<!----------------------- [ ESTRUCTURA PRINCIPAL PARA QUE EL CODIGO FUNCIONE EN CASCADA ] ----------------------->

<!---------------------------------- [ COMIENZO DEL LA ESTRUCTURA DEL CODIGO ] ---------------------------------->

<!-- [ Body ] -->
    <!-- Body (En este apartado es donde la pagina comienza a dar vida, en base al codigo que implementemos) -->
<body>

<!------------------------------------------ [ ESTRUCTURA NUMERO 001 ] ------------------------------------------>

<!-- ===== INICIO 5: CABECERA Y FORMULARIO DE ACCESO ===== -->
<div class="position-relative text-center py-3" style="background: #001f5b">
    <!--
        Aquí se decide qué mostrar en la parte superior derecha:
        - Si el usuario ya inició sesión, se muestra su nombre y un botón para cerrar sesión.
        - Si todavía no inició sesión, se muestra el formulario con Usuario y Contraseña.
    -->
    <?php if ($logueado): ?>
        <!-- Si ya existe una sesión activa, mostramos el saludo del usuario y el botón para salir -->
        <div class="position-absolute top-50 end-0 translate-middle-y me-3 text-white d-flex align-items-center gap-2">
            <span class="fw-bold">Hola,👋 <?= htmlspecialchars($nombreUsuario) ?></span>
            <form method="post" class="d-inline">
                <!-- Este input oculta la acción para indicar que se quiere cerrar la sesión -->
                <input type="hidden" name="accion" value="cerrar_sesion">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars(tokenCsrfMaxikiosco(), ENT_QUOTES, 'UTF-8') ?>">
                <button type="submit" class="btn btn-primary" style="background: #ff0000; border: none;">
                    Cerrar sesión
                </button>
            </form>
        </div>
    <?php else: ?>
        <!-- Si no hay sesión activa, mostramos el formulario de login -->
        <form method="post" class="position-absolute top-50 end-0 translate-middle-y me-3 d-flex gap-2 align-items-center">
            <!-- Este input indica que el formulario debe validar el inicio de sesión -->
            <input type="hidden" name="accion" value="login">
            <input type="hidden" name="csrf" value="<?= htmlspecialchars(tokenCsrfMaxikiosco(), ENT_QUOTES, 'UTF-8') ?>">
            <input type="text" name="usuario" class="form-control form-control-sm" placeholder="Usuario" required>
            <input type="password" name="contraseña" class="form-control form-control-sm" placeholder="Contraseña" required>
            <button type="submit" class="btn btn-primary" style="background: #ff0000; border: none;">
                Iniciar sesión
            </button>
        </form>
    <?php endif; ?>

    <!-- Título principal de la página -->
    <h1 class="text-white m-0" style="background: #001f5b">Maxikiosco</h1>
</div>
<!-- ===== FIN 5: CABECERA Y FORMULARIO DE ACCESO ===== -->

<!-- [ Mensaje de bienvenida o instrucciones ] -->
<?php if ($mensaje !== ''): ?>
    <div class="alert alert-warning text-center mt-3 mb-0"><?= htmlspecialchars($mensaje) ?></div>
<?php endif; ?>
<!-- [ Mensaje de bienvenida o instrucciones ] -->

<!------------------------------------------ [ ESTRUCTURA NUMERO 001 ] ------------------------------------------>

<!------------------------------------------ [ ESTRUCTURA NUMERO 002 ] ------------------------------------------>

<!-- [ Funcio de Login ] -->
    <!-- Guarda Todos los menus disponibles del sistema, estos no aparecen hasta que se inicie sesión -->
<?php if ($logueado): ?>

<!-- ===== INICIO 6: MENU DINAMICO DE TARJETAS ===== -->
<!-- Dibuja solo los módulos permitidos; Roles se muestra únicamente a admin. -->
<section id="CARDS">
    <div class="container mt-5">
        <div class="row g-3 justify-content-center">
            
            <!-- Recorre el catálogo central; cada tarjeta mantiene su nombre, imagen y ruta. -->
            <?php foreach (catalogoModulosMaxikiosco() as $claveModulo => $modulo): ?>
                <!-- Si el permiso es falso, no se muestra la tarjeta al usuario actual. -->
                <?php if (empty($permisosModulos[$claveModulo])) continue; ?>
                <div class="col-6 col-md-4 col-lg-3 col-xl-2">
                    <div class="card h-100" style="background:white; margin:10px auto; padding:18px; border-radius:12px; box-shadow:0 0 10px rgba(0,0,0,.2);">
                        <img src="<?= htmlspecialchars($modulo['imagen'], ENT_QUOTES, 'UTF-8') ?>" class="card-img-top" alt="<?= htmlspecialchars($modulo['nombre'], ENT_QUOTES, 'UTF-8') ?>" style="height:110px; object-fit:contain;">
                        <div class="card-body d-flex flex-column">
                            <h5 class="card-title text-center"><?= htmlspecialchars($modulo['nombre'], ENT_QUOTES, 'UTF-8') ?></h5>
                            <!-- Tienda requiere además un turno abierto para permitir cargar ventas. -->
                            <?php if ($claveModulo === 'tienda' && empty($_SESSION['turno_abierto'])): ?>
                                <button type="button" class="btn btn-primary btn-sm w-100 mt-auto" style="background:#ff0000; border:none;" data-bs-toggle="modal" data-bs-target="#modalTurnoCerrado">Ver más</button>
                            <?php else: ?>
                                <a href="<?= htmlspecialchars($modulo['ruta'], ENT_QUOTES, 'UTF-8') ?>" class="btn btn-primary btn-sm w-100 mt-auto" style="background:#ff0000; border:none;">Ver más</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>

            <!-- La administración de permisos es una tarjeta reservada a los administradores. -->
            <?php if ($esAdmin): ?>
                <div class="col-6 col-md-4 col-lg-3 col-xl-2">
                    <div class="card h-100" style="background:white; margin:10px auto; padding:18px; border-radius:12px; box-shadow:0 0 10px rgba(0,0,0,.2);">
                        <img src="img/Roles.png" class="card-img-top" alt="Roles" style="height:110px; object-fit:contain;">
                        <div class="card-body d-flex flex-column">
                            <h5 class="card-title text-center">Roles ⚙️⚙️⚙️</h5>
                            <a href="usuarios/roles.php" class="btn btn-primary btn-sm w-100 mt-auto" style="background:#ff0000; border:none;">Configurar</a>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

        </div>
    </div>
</section>
<!-- ===== FIN 6: MENU DINAMICO DE TARJETAS ===== -->

<!------------------------------------------ [ ESTRUCTURA NUMERO 002 ] ------------------------------------------>

<!------------------------------------------ [ ESTRUCTURA NUMERO 003 ] ------------------------------------------>

<!-- INICIO: aviso que aparece si el usuario tiene acceso a Tienda pero aún no abrió un turno. -->

<?php if (empty($_SESSION['turno_abierto']) && !empty($permisosModulos['tienda'])): ?>
    <div class="modal fade" id="modalTurnoCerrado" tabindex="-1" aria-labelledby="modalTurnoCerradoLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalTurnoCerradoLabel">Turno no abierto</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    No hay un turno abierto, por favor registre un turno.
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                    <a href="turnos/turno.php" class="btn btn-primary">Ir a registrar turno</a>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<!-- MODAL para turno cerrado -->
<!-- FIN: aviso de turno cerrado. -->

<!------------------------------------------ [ ESTRUCTURA NUMERO 003 ] ------------------------------------------>

<!-- Mensaje de Inicio de Sesión -->
<?php else: ?>
    <div class="container mt-5">
        <img src="https://i.pinimg.com/736x/5d/80/c0/5d80c0c6e4947cffecd10745c854e3ed.jpg"class="card-img-top" alt="Proveedor" style="height: 450px; object-fit: contain;">
        <div class="alert alert-info text-center">Debes iniciar sesión para acceder al sistema.</div>
    </div>
<?php endif; ?>
<!-- Mensaje de Inicio de Sesión -->

<!-- [ Funcio de Login ] -->

<!------------------------------------------ [ ESTRUCTURA NUMERO 003 ] ------------------------------------------>

<!------------------------------------------ [ ESTRUCTURA NUMERO 003 ] ------------------------------------------>

<!------------------------------------------ [ ESTRUCTURA NUMERO 004 ] ------------------------------------------>

<!------------------------------------------ [ ESTRUCTURA NUMERO 005 ] ------------------------------------------>

<!------------------------------------------ [ ESTRUCTURA NUMERO 005 ] ------------------------------------------>

<!------------------------------------------ [ ESTRUCTURA NUMERO 006 ] ------------------------------------------>

<!------------------------------------------ [ ESTRUCTURA NUMERO 006 ] ------------------------------------------>

<!------------------------------------------ [ ESTRUCTURA NUMERO 007 ] ------------------------------------------>

<!------------------------------------------ [ ESTRUCTURA NUMERO 000 ] ------------------------------------------>

<!-- [ Footer ] -->
    <!-- Footer (Es algo mas que nada estetico, no cumple ninguna funcion, va al final de la pagina) -->

<footer style="background: #001f5b; color:white; text-align:center; padding:15px; position: fixed; bottom: 0; left: 0; right: 0; width: 100%;">
    © 2026 NexByte - Todos los derechos reservados
</footer>

<!------------------------------------------ [ ESTRUCTURA NUMERO 000 ] ------------------------------------------>

<!-- [ Bootstrap CSS ] -->
    <!-- Bootstrap CSS (IMPORTANTE para carousel, modal, etc) -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
    <!-- [ Bootstrap CSS ] -->
</body>
<!-- [ Body ] -->

<!----------------------------------- [ CIERRE DEL LA ESTRUCTURA DEL CODIGO ] ----------------------------------->

<!-- [ Fin ] -->
    <!-- Fin (Asi termina el codigo Html) -->
</html>
<!-- [ Fin ] -->