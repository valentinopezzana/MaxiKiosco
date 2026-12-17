<!----------------------- [ ESTRUCTURA PRINCIPAL PARA QUE EL CODIGO FUNCIONE EN CASCADA ] ----------------------->

<!-------------------------------------- [ CONEXION MYSQL conexionbd.php ] -------------------------------------->

<?php
    // ===== INICIO 1: ACCESO, PERMISO Y ESTADO =====
    // Abre sesión y conexión, comprueba el permiso Usuarios y averigua si la cuenta actual es admin.
    require_once __DIR__ . '/../../config/sesion.php';
    require_once __DIR__ . '/../../config/conexionbd.php';
    require_once __DIR__ . '/../../config/permisos.php';
    require_once __DIR__ . '/../../config/csrf.php';
    exigirModuloMaxikiosco($conexion, 'usuarios');
    $esAdmin = rolActualMaxikiosco($conexion) === 'admin';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        exigirTokenCsrfMaxikiosco($_POST['csrf'] ?? null);
    }

    // 2. Creamos variables para controlar mensajes y el modo de la página.
    // "alta" = la página se usa para crear un usuario nuevo.
    // "editar" = la página se usa para modificar un usuario existente.
    $mensaje = '';
    $modo = 'alta';
    $usuario = null;
    $usuarioId = 0;
    // ===== FIN 1: ACCESO, PERMISO Y ESTADO =====

    // ===== INICIO 2: ELIMINAR USUARIO =====
    // Los usuarios normales no pueden eliminar admins ni su propia cuenta; el admin puede gestionar usuarios.
    $accion = $_POST['accion'] ?? '';

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $accion === 'eliminar') {
        $idEliminar = (int)($_POST['id'] ?? 0);

        if ($idEliminar > 0) {
            $puedeEliminar = $esAdmin || $idEliminar !== (int) $_SESSION['usuario_id'];
            if (!$esAdmin && $puedeEliminar) {
                $consultaRolObjetivo = $conexion->prepare('SELECT Rol FROM usuarios WHERE ID_Usuario = ?');
                $consultaRolObjetivo->bind_param('i', $idEliminar);
                $consultaRolObjetivo->execute();
                $rolObjetivo = $consultaRolObjetivo->get_result()->fetch_assoc();
                $puedeEliminar = $rolObjetivo && strtolower((string) $rolObjetivo['Rol']) === 'user';
            }

            if ($puedeEliminar) {
                $stmtEliminar = $conexion->prepare('DELETE FROM usuarios WHERE ID_Usuario = ?');
                $stmtEliminar->bind_param('i', $idEliminar);
                $stmtEliminar->execute();
                $mensajeEliminar = 'Usuario eliminado correctamente.';
            } else {
                $mensajeEliminar = 'No puedes eliminar administradores ni tu propia cuenta.';
            }
        } else {
            $mensajeEliminar = 'El usuario seleccionado no es válido.';
        }

        header('Location: ../usuario.php?mensaje=' . urlencode($mensajeEliminar));
        exit;
    }
    // ===== FIN 2: ELIMINAR USUARIO =====

    // ===== INICIO 3: CARGAR USUARIO PARA EDICION =====
    // Lee el ID de la URL y busca la cuenta. Un usuario normal no puede abrir la edición de un admin.
    if (isset($_GET['id']) && $_GET['id'] !== '') {
        $usuarioId = (int)$_GET['id'];
    }

    // 5. Si hay un id válido, buscamos ese usuario en la base de datos.
    if ($usuarioId > 0) {
        $sqlUsuario = "SELECT ID_Usuario, Nombre, Usuario, Rol FROM usuarios WHERE ID_Usuario = ?";
        $stmtUsuario = mysqli_prepare($conexion, $sqlUsuario);

        if ($stmtUsuario) {
            mysqli_stmt_bind_param($stmtUsuario, 'i', $usuarioId);
            mysqli_stmt_execute($stmtUsuario);
            $resultadoUsuario = mysqli_stmt_get_result($stmtUsuario);
            $usuario = mysqli_fetch_assoc($resultadoUsuario);
            mysqli_stmt_close($stmtUsuario);

            if ($usuario && (!$esAdmin && strtolower((string) $usuario['Rol']) === 'admin')) {
                http_response_code(403);
                exit('No puedes modificar la cuenta de un administrador.');
            } elseif ($usuario) {
                $modo = 'editar';
            } else {
                $mensaje = 'No se encontró el usuario solicitado.';
            }
        } else {
            $mensaje = 'Error al cargar el usuario: ' . mysqli_error($conexion);
        }
    }
    // ===== FIN 3: CARGAR USUARIO PARA EDICION =====

    // ===== INICIO 4: VALIDAR Y GUARDAR FORMULARIO =====
    // Recibe los campos por POST. Solo admin puede elegir el rol; para user se fija siempre en user.
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $usuarioId = (int)($_POST['id_usuario'] ?? 0);
        $nombreEntrada = $_POST['nombre'] ?? '';
        $usuarioEntrada = $_POST['usuario'] ?? '';
        $contrasenaEntrada = $_POST['contraseña'] ?? '';
        $rolEntrada = $_POST['rol'] ?? '';
        $nombre = is_string($nombreEntrada) ? trim($nombreEntrada) : '';
        $usuario = is_string($usuarioEntrada) ? trim($usuarioEntrada) : '';
        $contraseña = is_string($contrasenaEntrada) ? $contrasenaEntrada : '';
        $rol = $esAdmin && is_string($rolEntrada) ? trim($rolEntrada) : 'user';
        $puedeGuardar = true;
        $usuarioDuplicado = false;

        if (!$esAdmin && $usuarioId > 0) {
            $consultaRolObjetivo = $conexion->prepare('SELECT Rol FROM usuarios WHERE ID_Usuario = ?');
            $consultaRolObjetivo->bind_param('i', $usuarioId);
            $consultaRolObjetivo->execute();
            $rolObjetivo = $consultaRolObjetivo->get_result()->fetch_assoc();
            $puedeGuardar = $rolObjetivo && strtolower((string) $rolObjetivo['Rol']) === 'user';
        }

        if ($puedeGuardar && $usuario !== '') {
            $consultaDuplicado = $conexion->prepare(
                'SELECT ID_Usuario FROM usuarios WHERE Usuario = ? AND ID_Usuario <> ? LIMIT 1'
            );
            $consultaDuplicado->bind_param('si', $usuario, $usuarioId);
            $consultaDuplicado->execute();
            $usuarioDuplicado = (bool) $consultaDuplicado->get_result()->fetch_assoc();
        }

        if ($puedeGuardar && !$usuarioDuplicado && $nombre !== '' && $usuario !== ''
            && ($usuarioId > 0 || $contraseña !== '') && $rol !== '') {
            // Convertimos los valores para que encajen con la base de datos.
            $rolValor = $rol;

            // 8. Si estamos editando, actualizamos el usuario existente.
            if ($usuarioId > 0) {
                if ($contraseña !== '') {
                    $hashContraseña = password_hash($contraseña, PASSWORD_DEFAULT);
                    $sql = "UPDATE usuarios SET Nombre = ?, Usuario = ?, Contraseña = ?, Rol = ? WHERE ID_Usuario = ?";
                } else {
                    $sql = "UPDATE usuarios SET Nombre = ?, Usuario = ?, Rol = ? WHERE ID_Usuario = ?";
                }
                $stmt = mysqli_prepare($conexion, $sql);

                if ($stmt) {
                    if ($contraseña !== '') {
                        mysqli_stmt_bind_param($stmt, 'ssssi', $nombre, $usuario, $hashContraseña, $rolValor, $usuarioId);
                    } else {
                        mysqli_stmt_bind_param($stmt, 'sssi', $nombre, $usuario, $rolValor, $usuarioId);
                    }

                    if (mysqli_stmt_execute($stmt)) {
                        $mensaje = 'Usuario actualizado correctamente.';
                        $usuario = [
                            'ID_Usuario' => $usuarioId,
                            'Nombre' => $nombre,
                            'Usuario' => $usuario,
                            'Rol' => $rolValor,
                        ];
                        $modo = 'editar';
                    } else {
                        $mensaje = 'Error al actualizar el usuario: ' . mysqli_error($conexion);
                    }

                    mysqli_stmt_close($stmt);
                } else {
                    $mensaje = 'Error al preparar la consulta: ' . mysqli_error($conexion);
                }
            } else {
                // 9. Si no hay id, es un usuario nuevo, así que lo insertamos.
                $hashContraseña = password_hash($contraseña, PASSWORD_DEFAULT);
                $sql = "INSERT INTO usuarios (Nombre, Usuario, Contraseña, Rol) VALUES (?, ?, ?, ?)";
                $stmt = mysqli_prepare($conexion, $sql);

                if ($stmt) {
                    mysqli_stmt_bind_param($stmt, 'ssss', $nombre, $usuario, $hashContraseña, $rolValor);

                    if (mysqli_stmt_execute($stmt)) {
                        $mensaje = 'Usuario guardado correctamente.';
                    } else {
                        $mensaje = 'Error al guardar el usuario: ' . mysqli_error($conexion);
                    }

                    mysqli_stmt_close($stmt);
                } else {
                    $mensaje = 'Error al preparar la consulta: ' . mysqli_error($conexion);
                }
            }
        } elseif ($usuarioDuplicado) {
            $mensaje = 'Ese nombre de usuario ya está en uso.';
        } elseif (!$puedeGuardar) {
            $mensaje = 'No puedes modificar la cuenta de un administrador.';
        } else {
            $mensaje = 'Complete todos los campos obligatorios.';
        }
    }
    // ===== FIN 4: VALIDAR Y GUARDAR FORMULARIO =====

    // ===== INICIO 5: PREPARAR VALORES PARA LA VISTA =====
    // Recupera nombre y usuario para mostrar; la contraseña se deja vacía y debe ingresarse al actualizar.
    $usuarioRegistro = is_array($usuario) ? $usuario : [];
    $nombrePublicado = $_POST['nombre'] ?? '';
    $usuarioPublicado = $_POST['usuario'] ?? '';
    $rolPublicado = $_POST['rol'] ?? '';
    $nombreValor = $usuarioRegistro['Nombre'] ?? (is_string($nombrePublicado) ? $nombrePublicado : '');
    $usuarioValor = $usuarioRegistro['Usuario'] ?? (is_string($usuarioPublicado) ? $usuarioPublicado : '');
    $contraseñaValor = '';
    $rolValor = $esAdmin ? ($usuarioRegistro['Rol'] ?? (is_string($rolPublicado) ? $rolPublicado : '')) : 'user';
    $marcaValor = $usuario['Marca'] ?? ($_POST['marca'] ?? '');
    // ===== FIN 5: PREPARAR VALORES PARA LA VISTA =====
?>

<!-------------------------------------- [ CONEXION MYSQL conexionbd.php ] -------------------------------------->

<!-- [ Inicio ] -->
<!-- Inicio (En esta parte se encuenta el codigo de inicio para crear mi pagina Html) -->
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $modo === 'editar' ? 'Modificar Usuario' : 'Alta Usuario' ?></title>
<!-- [ Inicio ] -->

<!-- [ Extensiones ] -->
<!-- Extensiones (Son mejoras visuales para hacer la pagina mas llamativa) --> 

            <!-- [ Bootstrap CSS ] -->
                <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
            <!-- [ Bootstrap CSS ] -->

            <!-- [ Estilos CSS ] -->
                <!-- Estilos CSS (Esta forma seria para tener los estilos por separado en otra pagina si abrumar el proyecto) -->
                    <link rel="stylesheet" href="../../styles.css">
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
    
    <!-- Botón izquierda -->
    <a href="../usuario.php">
        <button class="btn btn-primary position-absolute top-50 start-0 translate-middle-y ms-3" style="background: #ff0000">
            ← Volver
        </button>
    </a>

    <!-- Título -->
    <h1 class="text-white m-0" style="background: #001f5b"><?= $modo === 'editar' ? 'Modificar Usuario' : 'Alta Usuario' ?></h1>

</div>

<!-- Mensaje de alerta -->
<?php if ($mensaje !== ''): ?>
    <div class="alert alert-info mt-3 mb-0 text-center"><?= htmlspecialchars($mensaje) ?></div>
<?php endif; ?>

<!------------------------------------------ [ ESTRUCTURA NUMERO 001 ] ------------------------------------------>

<!------------------------------------------ [ ESTRUCTURA NUMERO 002 ] ------------------------------------------>

<!-- ===== INICIO 6: FORMULARIO HTML ===== -->
<!-- El formulario cambia entre alta y edición; solo admin ve el selector para asignar el rol. -->
<!-- 1. Formulario principal. Aquí el usuario puede crear o editar un usuario. -->
<section id="FORMULARIO">
    <div class="container mt-5">
        <h2><?= $modo === 'editar' ? 'Modificar Usuario' : 'Nuevo Usuario' ?></h2>

        <!-- 2. El formulario se envía al mismo archivo para que PHP procese los datos. -->
        <form method="post">
            <input type="hidden" name="csrf" value="<?= htmlspecialchars(tokenCsrfMaxikiosco(), ENT_QUOTES, 'UTF-8') ?>">
            <!-- 3. Si estamos editando, enviamos el id oculto para saber qué usuario actualizar. -->
            <?php if ($modo === 'editar' && $usuario): ?>
                <input type="hidden" name="id_usuario" value="<?= (int)$usuario['ID_Usuario'] ?>">
            <?php endif; ?>

            <!-- 4. Campo nombre: se llena con el valor del usuario o con un texto vacío si es nuevo. -->
            <div class="mb-3">
                <label class="form-label">Nombre</label>
                <input type="text" class="form-control" name="nombre" value="<?= htmlspecialchars($nombreValor) ?>" required style="box-shadow: 0 0 10px rgba(0,0,0,.2);" placeholder="Introducir Nombre del Empleado">
            </div>

            <!-- 5. Campo usuario: identifica al usuario. -->
            <div class="mb-3">
                <label class="form-label">Usuario</label>
                <input type="text" class="form-control" name="usuario" value="<?= htmlspecialchars($usuarioValor) ?>" required style="box-shadow: 0 0 10px rgba(0,0,0,.2);" placeholder="Introducir Usuario">
            </div>

            <!-- 6. Campo contraseña: se guarda como contraseña del usuario. -->
            <div class="mb-3">
                <label class="form-label">Contraseña</label>
                <input type="password" class="form-control" name="contraseña" value="<?= htmlspecialchars($contraseñaValor) ?>" <?= $modo === 'alta' ? 'required' : '' ?> style="box-shadow: 0 0 10px rgba(0,0,0,.2);" placeholder="<?= $modo === 'editar' ? 'Dejar vacío para conservar la contraseña' : 'Introducir Contraseña' ?>">
            </div>

            <!-- El rol admin solo puede asignarlo un administrador. -->
            <?php if ($esAdmin): ?>
                <div class="mb-3">
                    <label class="form-label">Rol</label>
                    <select class="form-select" name="rol" required style="box-shadow: 0 0 10px rgba(0,0,0,.2);">
                        <option value="">Seleccione un rol</option>
                        <option value="admin" <?= $rolValor === 'admin' ? 'selected' : '' ?>>Administrador</option>
                        <option value="user" <?= $rolValor === 'user' ? 'selected' : '' ?>>Usuario</option>
                    </select>
                </div>
            <?php else: ?>
                <input type="hidden" name="rol" value="user">
                <div class="mb-3"><span class="form-label d-block">Rol</span><strong>Usuario</strong></div>
            <?php endif; ?>

            <!-- 8. Botón para guardar o actualizar según el modo actual. -->
            <button class="btn btn-primary" type="submit" style="box-shadow: 0 0 10px rgba(0,0,0,.2);">
                <?= $modo === 'editar' ? 'Actualizar' : 'Guardar' ?>
            </button>

        </form>
    </div>
</section>
<!-- ===== FIN 6: FORMULARIO HTML ===== -->

<!------------------------------------------ [ ESTRUCTURA NUMERO 002 ] ------------------------------------------>

<!------------------------------------------ [ ESTRUCTURA NUMERO 003 ] ------------------------------------------>

<!------------------------------------------ [ ESTRUCTURA NUMERO 003 ] ------------------------------------------>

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