<!----------------------- [ ESTRUCTURA PRINCIPAL PARA QUE EL CODIGO FUNCIONE EN CASCADA ] ----------------------->

<!-------------------------------------- [ CONEXION MYSQL conexionbd.php ] -------------------------------------->

<?php
    // ===== INICIO 1: ACCESO AL MODULO =====
    // Prepara sesión y conexión, y verifica que el usuario tenga permiso para proveedores.
    require_once __DIR__ . '/../../config/sesion.php';
    require_once __DIR__ . '/../../config/conexionbd.php';
    require_once __DIR__ . '/../../config/permisos.php';
    require_once __DIR__ . '/../../config/csrf.php';
    exigirModuloMaxikiosco($conexion, 'proveedores');
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        exigirTokenCsrfMaxikiosco($_POST['csrf'] ?? null);
    }

    // 2. Creamos variables para controlar mensajes y el modo de la página.
    // "alta" = la página se usa para crear un producto nuevo.
    // "editar" = la página se usa para modificar un producto existente.
    $mensaje = '';
    $modo = 'alta';
    $proveedor = null;
    $proveedorId = 0;
    // ===== FIN 1: ACCESO Y ESTADO INICIAL =====

    // ===== INICIO 2: ELIMINAR PROVEEDOR =====
    // Las operaciones destructivas solo se aceptan mediante POST con token CSRF válido.
    $accion = $_POST['accion'] ?? '';

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $accion === 'eliminar') {
        $idEliminar = (int)($_POST['id'] ?? 0);

        if ($idEliminar > 0) {
            $sqlEliminar = "DELETE FROM proveedores WHERE ID_Proveedor = ?";
            $stmtEliminar = mysqli_prepare($conexion, $sqlEliminar);

            if ($stmtEliminar) {
                mysqli_stmt_bind_param($stmtEliminar, 'i', $idEliminar);
                mysqli_stmt_execute($stmtEliminar);
                mysqli_stmt_close($stmtEliminar);
            }
        }

        header('Location: ../proveedor.php?mensaje=' . urlencode('Proveedor eliminado correctamente.'));
        exit;
    }
    // ===== FIN 2: ELIMINAR PROVEEDOR =====

    // ===== INICIO 3: CARGAR PROVEEDOR PARA EDICION =====
    // El ID de la URL selecciona el registro que se buscará y mostrará en el formulario.
    if (isset($_GET['id']) && $_GET['id'] !== '') {
        $proveedorId = (int)$_GET['id'];
    }

    // 5. Si hay un id válido, buscamos ese proveedor en la base de datos.
    if ($proveedorId > 0) {
        $sqlProveedor = "SELECT * FROM proveedores WHERE ID_Proveedor = ?";
        $stmtProveedor = mysqli_prepare($conexion, $sqlProveedor);

        if ($stmtProveedor) {
            mysqli_stmt_bind_param($stmtProveedor, 'i', $proveedorId);
            mysqli_stmt_execute($stmtProveedor);
            $resultadoProveedor = mysqli_stmt_get_result($stmtProveedor);
            $proveedor = mysqli_fetch_assoc($resultadoProveedor);
            mysqli_stmt_close($stmtProveedor);

            if ($proveedor) {
                $modo = 'editar';
            } else {
                $mensaje = 'No se encontró el proveedor solicitado.';
            }
        } else {
            $mensaje = 'Error al cargar el proveedor: ' . mysqli_error($conexion);
        }
    }
    // ===== FIN 3: CARGAR PROVEEDOR PARA EDICION =====

    // ===== INICIO 4: VALIDAR Y GUARDAR FORMULARIO =====
    // POST significa que se envió el formulario; se recortan espacios y se validan campos requeridos.
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $proveedorId = (int)($_POST['id_proveedor'] ?? 0);
        $nombre = trim($_POST['nombre'] ?? '');
        $telefono = trim($_POST['telefono'] ?? '');
        $email = trim($_POST['email'] ?? '');

        // 6. Validamos que todos los campos estén completos.
        if ($nombre !== '' && $telefono !== '' && $email !== '') {
            // Convertimos los valores para que encajen con la base de datos.
            $telefonoValor = $telefono;
            $emailValor = $email;

            // Con ID se modifica el proveedor existente; sin ID se crea uno nuevo.
            if ($proveedorId > 0) {
                $sql = "UPDATE proveedores SET Nombre = ?, Telefono = ?, Email = ? WHERE ID_Proveedor = ?";
                $stmt = mysqli_prepare($conexion, $sql);

                if ($stmt) {
                    mysqli_stmt_bind_param($stmt, 'sssi', $nombre, $telefonoValor, $emailValor, $proveedorId);

                    if (mysqli_stmt_execute($stmt)) {
                        $mensaje = 'Proveedor actualizado correctamente.';
                        $proveedor = [
                            'ID_Proveedor' => $proveedorId,
                            'Nombre' => $nombre,
                            'Telefono' => $telefonoValor,
                            'Email' => $emailValor
                        ];
                        $modo = 'editar';
                    } else {
                        $mensaje = 'Error al actualizar el proveedor: ' . mysqli_error($conexion);
                    }

                    mysqli_stmt_close($stmt);
                } else {
                    $mensaje = 'Error al preparar la consulta: ' . mysqli_error($conexion);
                }
            } else {
                // 9. Si no hay id, es un proveedor nuevo, así que lo insertamos.
                $sql = "INSERT INTO proveedores (Nombre, Telefono, Email) VALUES (?, ?, ?)";
                $stmt = mysqli_prepare($conexion, $sql);

                if ($stmt) {
                    mysqli_stmt_bind_param($stmt, 'sss', $nombre, $telefonoValor, $emailValor);

                    if (mysqli_stmt_execute($stmt)) {
                        $mensaje = 'Proveedor guardado correctamente.';
                    } else {
                        $mensaje = 'Error al guardar el proveedor: ' . mysqli_error($conexion);
                    }

                    mysqli_stmt_close($stmt);
                } else {
                    $mensaje = 'Error al preparar la consulta: ' . mysqli_error($conexion);
                }
            }
        } else {
            $mensaje = 'Complete todos los campos obligatorios.';
        }
    }
    // ===== FIN 4: VALIDAR Y GUARDAR FORMULARIO =====

    // ===== INICIO 5: PREPARAR VALORES PARA LA VISTA =====
    // Usa los datos de MySQL al editar; si el envío falló, conserva lo que se había escrito.
    $nombreValor = $proveedor['Nombre'] ?? ($_POST['nombre'] ?? '');
    $telefonoValor = $proveedor['Telefono'] ?? ($_POST['telefono'] ?? '');
    $emailValor = $proveedor['Email'] ?? ($_POST['email'] ?? '');
    $marcaValor = $proveedor['Marca'] ?? ($_POST['marca'] ?? '');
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
    <title><?= $modo === 'editar' ? 'Modificar Proveedor' : 'Alta Proveedor' ?></title>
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
    <a href="../proveedor.php">
        <button class="btn btn-primary position-absolute top-50 start-0 translate-middle-y ms-3" style="background: #ff0000">
            ← Volver
        </button>
    </a>

    <!-- Título -->
    <h1 class="text-white m-0" style="background: #001f5b"><?= $modo === 'editar' ? 'Modificar Proveedor' : 'Alta Proveedor' ?></h1>

</div>

<!-- Mensaje de alerta -->
<?php if ($mensaje !== ''): ?>
    <div class="alert alert-info mt-3 mb-0 text-center"><?= htmlspecialchars($mensaje) ?></div>
<?php endif; ?>

<!------------------------------------------ [ ESTRUCTURA NUMERO 001 ] ------------------------------------------>

<!------------------------------------------ [ ESTRUCTURA NUMERO 002 ] ------------------------------------------>

<!-- ===== INICIO 6: FORMULARIO HTML ===== -->
<!-- El mismo formulario sirve para alta y edición; el modo cambia el título y el botón. -->
<!-- 1. Formulario principal. Aquí el usuario puede crear o editar un proveedor. -->
<section id="FORMULARIO">
    <div class="container mt-5">
        <h2><?= $modo === 'editar' ? 'Modificar Proveedor' : 'Nuevo Proveedor' ?></h2>

        <!-- 2. El formulario se envía al mismo archivo para que PHP procese los datos. -->
        <form method="post">
            <input type="hidden" name="csrf" value="<?= htmlspecialchars(tokenCsrfMaxikiosco(), ENT_QUOTES, 'UTF-8') ?>">
            <!-- 3. Si estamos editando, enviamos el id oculto para saber qué proveedor actualizar. -->
            <?php if ($modo === 'editar' && $proveedor): ?>
                <input type="hidden" name="id_proveedor" value="<?= (int)$proveedor['ID_Proveedor'] ?>">
            <?php endif; ?>

            <!-- 4. Campo nombre: se llena con el valor del proveedor o con un texto vacío si es nuevo. -->
            <div class="mb-3">
                <label class="form-label">Nombre</label>
                <input type="text" class="form-control" name="nombre" value="<?= htmlspecialchars($nombreValor) ?>" required style="box-shadow: 0 0 10px rgba(0,0,0,.2);">
            </div>

            <!-- 5. Campo teléfono: identifica al proveedor. -->
            <div class="mb-3">
                <label class="form-label">Teléfono</label>
                <input type="text" class="form-control" name="telefono" value="<?= htmlspecialchars($telefonoValor) ?>" required style="box-shadow: 0 0 10px rgba(0,0,0,.2);">
            </div>

            <!-- 6. Campo email: se guarda como dirección de correo electrónico. -->
            <div class="mb-3">
                <label class="form-label">Email</label>
                <input type="email" class="form-control" name="email" value="<?= htmlspecialchars($emailValor) ?>" required style="box-shadow: 0 0 10px rgba(0,0,0,.2);">
            </div>

            <!-- 7. Botón para guardar o actualizar según el modo actual. -->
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