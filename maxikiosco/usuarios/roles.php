<!----------------------- [ ESTRUCTURA PRINCIPAL PARA QUE EL CODIGO FUNCIONE EN CASCADA ] ----------------------->

<!-------------------------------------- [ CONEXION MYSQL conexionbd.php ] -------------------------------------->

<?php
    // ===== INICIO 1: AUTORIZAR Y PREPARAR PANEL =====
    // Comprueba admin, crea la tabla si falta y carga el catálogo que alimenta las opciones de la pantalla.
    // Se necesita la sesión, la conexión SQL y las funciones compartidas de permisos.
    require_once __DIR__ . '/../config/sesion.php';
    require_once __DIR__ . '/../config/conexionbd.php';
    require_once __DIR__ . '/../config/permisos.php';
    exigirAdminMaxikiosco($conexion);

    // La tabla se crea si todavía no existe; no borra los permisos guardados.
    crearTablaPermisosMaxikiosco($conexion);

    // Este catálogo determina qué tarjetas se pueden habilitar desde esta pantalla.
    $modulos = catalogoModulosMaxikiosco();
    $mensaje = '';
    $error = '';
    // ===== FIN 1: AUTORIZAR Y PREPARAR PANEL =====

    // ===== INICIO 2: CREAR TOKEN DEL FORMULARIO =====
    // El token CSRF comprueba que el POST se envió desde este formulario y esta sesión.
    if (empty($_SESSION['csrf_roles'])) {
        $_SESSION['csrf_roles'] = bin2hex(random_bytes(32));
    }
    // ===== FIN 2: CREAR TOKEN DEL FORMULARIO =====

    // INICIO: procesar el formulario enviado al presionar "Guardar permisos".
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_POST['csrf'] ?? '';
        // Si el token no coincide, se rechaza el envío antes de modificar la base.
        if (!is_string($token) || !hash_equals($_SESSION['csrf_roles'], $token)) {
            $error = 'La sesión del formulario venció. Recarga la página e inténtalo nuevamente.';
        } else {
            // Un checkbox desmarcado no se envía en POST; por eso una lista ausente significa "ningún módulo".
            $seleccionados = $_POST['modulos'] ?? [];
            if (!is_array($seleccionados)) {
                $seleccionados = [];
            }
            // Se aceptan solo claves de texto que estén definidas en el catálogo.
            $seleccionados = array_values(array_filter($seleccionados, 'is_string'));
            $seleccionados = array_intersect(array_keys($modulos), $seleccionados);

            try {
                // La transacción hace que se guarden todos los permisos juntos o ninguno.
                $conexion->begin_transaction();
                $guardarPermiso = $conexion->prepare(
                    // Si ya existe el par rol/módulo, se actualiza; si no, se inserta.
                    'INSERT INTO permisos_roles (Rol, Modulo, Permitido) VALUES (?, ?, ?)
                     ON DUPLICATE KEY UPDATE Permitido = VALUES(Permitido)'
                );
                $rolConfigurado = 'user';
                foreach ($modulos as $clave => $_modulo) {
                    // Se guarda 1 para los marcados y 0 para los desmarcados.
                    $permitido = in_array($clave, $seleccionados, true) ? 1 : 0;
                    $guardarPermiso->bind_param('ssi', $rolConfigurado, $clave, $permitido);
                    $guardarPermiso->execute();
                }
                $conexion->commit();
                $mensaje = 'Permisos guardados para el rol Usuario.';
            } catch (Throwable $exception) {
                $conexion->rollback();
                $error = 'No se pudieron guardar los permisos. Inténtalo nuevamente.';
            }
        }
    }
    // FIN: procesar el formulario.

    // ===== INICIO 3: CARGAR PERMISOS ACTUALES =====
    // Todos empiezan apagados; luego se activan los módulos que tienen Permitido = 1.
    $permisosUsuario = array_fill_keys(array_keys($modulos), false);
    $consultaPermisos = $conexion->query("SELECT Modulo FROM permisos_roles WHERE Rol = 'user' AND Permitido = 1");
    foreach ($consultaPermisos->fetch_all(MYSQLI_ASSOC) as $filaPermiso) {
        if (array_key_exists($filaPermiso['Modulo'], $permisosUsuario)) {
            $permisosUsuario[$filaPermiso['Modulo']] = true;
        }
    }
    // ===== FIN 3: CARGAR PERMISOS ACTUALES =====

    // ===== INICIO 3A: ESCAPAR TEXTO PARA HTML =====
    // Esta función convierte caracteres especiales para imprimir valores de forma segura en la página.
    function escaparRoles($valor): string
    {
        return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
    }
    // ===== FIN 3A: ESCAPAR TEXTO PARA HTML =====
?>

<!-------------------------------------- [ CONEXION MYSQL conexionbd.php ] -------------------------------------->

<!-- [ Inicio ] -->
<!-- Inicio (En esta parte se encuenta el codigo de inicio para crear mi pagina Html) -->
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Roles</title>
<!-- [ Inicio ] -->

<!-- [ Extensiones ] -->
<!-- Extensiones (Son mejoras visuales para hacer la pagina mas llamativa) --> 

            <!-- [ Bootstrap CSS ] -->
                <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
            <!-- [ Bootstrap CSS ] -->

            <style>
                body { background: #f4f6f7; color: #172b3a; }
                .roles-main { width: min(1120px, calc(100% - 32px)); margin: 32px auto 48px; }
                .modulo-option { min-height: 100%; border: 1px solid #dce3e7; border-radius: 6px; background: #fff; }
                .modulo-option img { width: 52px; height: 52px; object-fit: contain; }
            </style>

            <!-- [ Estilos CSS ] -->
                <!-- Estilos CSS (Esta forma seria para tener los estilos por separado en otra pagina si abrumar el proyecto) -->
                    <link rel="stylesheet" href="../styles.css">
            <!-- [ Estilos CSS ] -->

            <!-- [ Imagen de logo personalizado ] -->
                <link rel="icon" href="https://i.pinimg.com/736x/5d/80/c0/5d80c0c6e4947cffecd10745c854e3ed.jpg">
            <!-- [ Imagen de logo personalizado ] -->
             
            <!-- CSS para el color principal del fondo -->
                <style>
                    body {
                        background-color: #dce3e7;
                    }
                </style>
                
<!-- [ Extensiones ] -->
</head>
<!----------------------- [ ESTRUCTURA PRINCIPAL PARA QUE EL CODIGO FUNCIONE EN CASCADA ] ----------------------->

<!---------------------------------- [ COMIENZO DEL LA ESTRUCTURA DEL CODIGO ] ---------------------------------->

<!-- [ Body ] -->
    <!-- Body (En este apartado es donde la pagina comienza a dar vida, en base al codigo que implementemos) -->
<body>

<!------------------------------------------ [ ESTRUCTURA NUMERO 001 ] ------------------------------------------>

<div class="position-relative text-center py-3" style="background: #001f5b">
    
    <!-- Nombre del usuario logueado -->
    <?php if ($logueado): ?>
        <div class="position-absolute top-50 end-0 translate-middle-y me-3 text-white fw-bold">
            Hola,👋 <?= htmlspecialchars($nombreUsuario) ?>
        </div>
    <?php endif; ?>

    <!-- Botón izquierda -->
    <a href="../maxikiosco.php">
        <button class="btn btn-primary position-absolute top-50 start-0 translate-middle-y ms-3" style="background: #ff0000; border: none;">
            ← Volver
        </button>
    </a>

    <!-- Título -->
    <h1 class="text-white m-0" style="background: #001f5b">Gestion de Roles</h1>

</div>

<!------------------------------------------ [ ESTRUCTURA NUMERO 001 ] ------------------------------------------>

<!-- INICIO: contenido principal del panel de permisos. -->
<!-- ===== INICIO 4: INTERFAZ DE PERMISOS ===== -->
<main class="roles-main">
    <div class="mb-4">
        <h2 class="h4 mb-1">Acceso del rol Usuario</h2>
        <p class="text-secondary mb-0">Elegí a qué módulos pueden acceder todos los usuarios con rol <strong>user</strong>. Los administradores siempre tienen acceso completo.</p>
    </div>

    <?php if ($mensaje !== ''): ?>
        <div class="alert alert-success" role="status"><?= escaparRoles($mensaje) ?></div>
    <?php endif; ?>
    <?php if ($error !== ''): ?>
        <div class="alert alert-danger" role="alert"><?= escaparRoles($error) ?></div>
    <?php endif; ?>

    <!-- El formulario envía el token CSRF y las claves de módulos seleccionadas. -->
    <form method="post">
        <input type="hidden" name="csrf" value="<?= escaparRoles($_SESSION['csrf_roles']) ?>">
        <div class="row g-3">
            <!-- Se genera una opción por cada módulo del catálogo, sin repetir tarjetas a mano. -->
            <?php foreach ($modulos as $clave => $modulo): ?>
                <div class="col-12 col-sm-6 col-lg-4">
                    <label class="modulo-option d-flex align-items-center gap-3 p-3" for="modulo-<?= escaparRoles($clave) ?>">
                        <img src="../<?= escaparRoles($modulo['imagen']) ?>" alt="">
                        <span class="flex-grow-1">
                            <strong class="d-block"><?= escaparRoles($modulo['nombre']) ?></strong>
                            <span class="small text-secondary">Permitir acceso</span>
                        </span>
                        <input class="form-check-input m-0" type="checkbox" id="modulo-<?= escaparRoles($clave) ?>" name="modulos[]" value="<?= escaparRoles($clave) ?>" <?= $permisosUsuario[$clave] ? 'checked' : '' ?>>
                    </label>
                </div>
            <?php endforeach; ?>
        </div>
        <!-- Enviar guarda los cambios; volver regresa al menú principal. -->
        <div class="d-flex flex-wrap gap-2 mt-4">
            <button class="btn btn-primary" type="submit">Guardar permisos</button>
        </div>
    </form>
</main>
<!-- FIN: contenido principal del panel de permisos. -->
<!-- ===== FIN 4: INTERFAZ DE PERMISOS ===== -->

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

<!-- [ Body ] -->
</body>
<!-- [ Body ] -->

<!----------------------------------- [ CIERRE DEL LA ESTRUCTURA DEL CODIGO ] ----------------------------------->

<!-- [ Fin ] -->
    <!-- Fin (Asi termina el codigo Html) -->
</html>
<!-- [ Fin ] -->