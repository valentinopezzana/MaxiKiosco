<!----------------------- [ ESTRUCTURA PRINCIPAL PARA QUE EL CODIGO FUNCIONE EN CASCADA ] ----------------------->

<!-------------------------------------- [ CONEXION MYSQL conexionbd.php ] -------------------------------------->

<?php
    // ===== INICIO 1: SESION, BASE DE DATOS Y PERMISO =====
    // Inicia la sesión y conecta con MySQL; el permiso evita que un usuario sin acceso abra esta página.
    require_once __DIR__ . '/../../config/sesion.php';
    require_once __DIR__ . '/../../config/conexionbd.php';
    require_once __DIR__ . '/../../config/permisos.php';
    require_once __DIR__ . '/../../config/csrf.php';
    exigirModuloMaxikiosco($conexion, 'productos');
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        exigirTokenCsrfMaxikiosco($_POST['csrf'] ?? null);
    }
    // ===== FIN 1: SESION, BASE DE DATOS Y PERMISO =====

    // ===== INICIO 2: ESTADO INICIAL DE LA PAGINA =====
    // Estas variables indican si se está creando o editando y permiten mostrar mensajes al usuario.
    $mensaje = '';
    $modo = 'alta';
    $producto = null;
    $productoId = 0;
    // ===== FIN 2: ESTADO INICIAL DE LA PAGINA =====

    // ===== INICIO 3: ELIMINAR PRODUCTO =====
    // Las operaciones destructivas solo se aceptan mediante POST con token CSRF válido.
    $accion = $_POST['accion'] ?? '';

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $accion === 'eliminar') {
        $idEliminar = (int)($_POST['id'] ?? 0);

        if ($idEliminar > 0) {
            $sqlEliminar = "DELETE FROM productos WHERE ID_Producto = ?";
            $stmtEliminar = mysqli_prepare($conexion, $sqlEliminar);

            if ($stmtEliminar) {
                mysqli_stmt_bind_param($stmtEliminar, 'i', $idEliminar);
                mysqli_stmt_execute($stmtEliminar);
                mysqli_stmt_close($stmtEliminar);
            }
        }

        header('Location: ../producto.php?mensaje=' . urlencode('Producto eliminado correctamente.'));
        exit;
    }
    // ===== FIN 3: ELIMINAR PRODUCTO =====

    // ===== INICIO 4: DETECTAR MODO EDICION =====
    // Un ID recibido por GET indica que el formulario debe cargar un producto existente.
    if (isset($_GET['id']) && $_GET['id'] !== '') {
        $productoId = (int)$_GET['id'];
    }
    // ===== FIN 4: DETECTAR MODO EDICION =====

    // ===== INICIO 5: CARGAR PRODUCTO PARA EDITAR =====
    // Busca el registro por ID; si existe, cambia el modo a edicion para llenar el formulario.
    if ($productoId > 0) {
        $sqlProducto = "SELECT * FROM productos WHERE ID_Producto = ?";
        $stmtProducto = mysqli_prepare($conexion, $sqlProducto);

        if ($stmtProducto) {
            mysqli_stmt_bind_param($stmtProducto, 'i', $productoId);
            mysqli_stmt_execute($stmtProducto);
            $resultadoProducto = mysqli_stmt_get_result($stmtProducto);
            $producto = mysqli_fetch_assoc($resultadoProducto);
            mysqli_stmt_close($stmtProducto);

            if ($producto) {
                $modo = 'editar';
            } else {
                $mensaje = 'No se encontró el producto solicitado.';
            }
        } else {
            $mensaje = 'Error al cargar el producto: ' . mysqli_error($conexion);
        }
    }
    // ===== FIN 5: CARGAR PRODUCTO PARA EDITAR =====

    // ===== INICIO 6: RECIBIR Y VALIDAR EL FORMULARIO =====
    // Solo procesa datos cuando el navegador envía el formulario con POST.
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $productoId = (int)($_POST['id_producto'] ?? 0);
        $nombre = trim($_POST['nombre'] ?? '');
        $codigo = trim($_POST['codigo'] ?? '');
        $precio = trim($_POST['precio'] ?? '');
        $stock = trim($_POST['stock'] ?? '');
        $marca = trim($_POST['marca'] ?? '');
        // Acepta únicamente un número entero de stock igual o mayor que cero.
        $stockValidado = filter_var($stock, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        $precioValido = is_numeric($precio) && is_finite((float) $precio)
            && (float) $precio >= 0 && (float) $precio <= 99999999.99
            && preg_match('/^\d+(?:\.\d{1,2})?$/', $precio);

        // Validación del servidor: el atributo min del HTML por sí solo se puede omitir.
        if ($nombre !== '' && $codigo !== '' && $precioValido && $stock !== '' && $marca !== '' && $stockValidado !== false) {
            // Convierte precio a decimal y conserva el stock ya validado como entero.
            $precioValor = (float)$precio;
            $stockValor = $stockValidado;

            // ===== INICIO 6A: ACTUALIZAR PRODUCTO EXISTENTE =====
            // Si hay ID, UPDATE modifica ese registro. Los ? se completan con bind_param.
            if ($productoId > 0) {
                $sql = "UPDATE productos SET Nombre = ?, Codigo = ?, Precio = ?, Stock = ?, Marca = ? WHERE ID_Producto = ?";
                $stmt = mysqli_prepare($conexion, $sql);

                if ($stmt) {
                    // s=texto, d=decimal, i=entero; el orden coincide con los ? de la consulta.
                    mysqli_stmt_bind_param($stmt, 'ssdisi', $nombre, $codigo, $precioValor, $stockValor, $marca, $productoId);

                    if (mysqli_stmt_execute($stmt)) {
                        $mensaje = 'Producto actualizado correctamente.';
                        $producto = [
                            'ID_Producto' => $productoId,
                            'Nombre' => $nombre,
                            'Codigo' => $codigo,
                            'Precio' => $precioValor,
                            'Stock' => $stockValor,
                            'Marca' => $marca
                        ];
                        $modo = 'editar';
                    } else {
                        $mensaje = 'Error al actualizar el producto: ' . mysqli_error($conexion);
                    }

                    mysqli_stmt_close($stmt);
                } else {
                    $mensaje = 'Error al preparar la consulta: ' . mysqli_error($conexion);
                }
            // ===== FIN 6A: ACTUALIZAR PRODUCTO EXISTENTE =====
            } else {
                // ===== INICIO 6B: INSERTAR PRODUCTO NUEVO =====
                // Sin ID, INSERT crea un registro nuevo con nombre, código, precio, stock y marca.
                $sql = "INSERT INTO productos (Nombre, Codigo, Precio, Stock, Marca) VALUES (?, ?, ?, ?, ?)";
                $stmt = mysqli_prepare($conexion, $sql);

                if ($stmt) {
                    // s=texto, d=decimal e i=entero; se asocian en el mismo orden que las columnas.
                    mysqli_stmt_bind_param($stmt, 'ssdis', $nombre, $codigo, $precioValor, $stockValor, $marca);

                    if (mysqli_stmt_execute($stmt)) {
                        $mensaje = 'Producto guardado correctamente.';
                    } else {
                        $mensaje = 'Error al guardar el producto: ' . mysqli_error($conexion);
                    }

                    mysqli_stmt_close($stmt);
                } else {
                    $mensaje = 'Error al preparar la consulta: ' . mysqli_error($conexion);
                }
                // ===== FIN 6B: INSERTAR PRODUCTO NUEVO =====
            }
        } elseif ($precio !== '' && !$precioValido) {
            $mensaje = 'El precio debe ser un número válido, positivo y con hasta dos decimales.';
        } elseif ($stock !== '' && $stockValidado === false) {
            // Informa específicamente que el stock debe ser entero y no negativo.
            $mensaje = 'El stock debe ser un número entero mayor o igual a cero.';
        } else {
            // Si falta cualquier otro campo, pide completar el formulario.
            $mensaje = 'Complete todos los campos obligatorios.';
        }
    }
    // ===== FIN 6: RECIBIR, VALIDAR Y GUARDAR EL FORMULARIO =====

    // ===== INICIO 7: VALORES INICIALES DE LOS CAMPOS =====
    // Prioriza los datos guardados; si hubo un error, conserva lo que el usuario había escrito.
    $nombreValor = $producto['Nombre'] ?? ($_POST['nombre'] ?? '');
    $codigoValor = $producto['Codigo'] ?? ($_POST['codigo'] ?? '');
    $precioValor = $producto['Precio'] ?? ($_POST['precio'] ?? '');
    $stockValor = $producto['Stock'] ?? ($_POST['stock'] ?? '');
    $marcaValor = $producto['Marca'] ?? ($_POST['marca'] ?? '');
    // ===== FIN 7: VALORES INICIALES DE LOS CAMPOS =====
?>

<!-------------------------------------- [ CONEXION MYSQL conexionbd.php ] -------------------------------------->

<!-- [ Inicio ] -->
<!-- Inicio (En esta parte se encuenta el codigo de inicio para crear mi pagina Html) -->
<!-- ===== INICIO 8: DOCUMENTO Y ESTILOS ===== -->
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $modo === 'editar' ? 'Modificar Producto' : 'Alta Producto' ?></title>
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
<!-- ===== FIN 8: DOCUMENTO Y ESTILOS ===== -->
<!----------------------- [ ESTRUCTURA PRINCIPAL PARA QUE EL CODIGO FUNCIONE EN CASCADA ] ----------------------->

<!---------------------------------- [ COMIENZO DEL LA ESTRUCTURA DEL CODIGO ] ---------------------------------->

<!-- [ Body ] -->
    <!-- Body (En este apartado es donde la pagina comienza a dar vida, en base al codigo que implementemos) -->
<body>
<!-- ===== INICIO 9: CABECERA, MENSAJES Y FORMULARIO ===== -->

<!------------------------------------------ [ ESTRUCTURA NUMERO 001 ] ------------------------------------------>

<div class="position-relative text-center py-3" style="background: #001f5b">
    
    <!-- Botón izquierda -->
    <a href="../producto.php">
        <button class="btn btn-primary position-absolute top-50 start-0 translate-middle-y ms-3" style="background: #ff0000">
            ← Volver
        </button>
    </a>

    <!-- Título -->
    <h1 class="text-white m-0" style="background: #001f5b"><?= $modo === 'editar' ? 'Modificar Producto' : 'Alta Producto' ?></h1>

</div>

<!-- Mensaje de alerta -->
<?php if ($mensaje !== ''): ?>
    <div class="alert alert-info mt-3 mb-0 text-center"><?= htmlspecialchars($mensaje) ?></div>
<?php endif; ?>

<!------------------------------------------ [ ESTRUCTURA NUMERO 001 ] ------------------------------------------>

<!------------------------------------------ [ ESTRUCTURA NUMERO 002 ] ------------------------------------------>

<!-- 1. Formulario principal. Aquí el usuario puede crear o editar un producto. -->
<section id="FORMULARIO">
    <div class="container mt-5">
        <h2><?= $modo === 'editar' ? 'Modificar Producto' : 'Nuevo Producto' ?></h2>

        <!-- 2. El formulario se envía al mismo archivo para que PHP procese los datos. -->
        <form method="post">
            <input type="hidden" name="csrf" value="<?= htmlspecialchars(tokenCsrfMaxikiosco(), ENT_QUOTES, 'UTF-8') ?>">
            <!-- 3. Si estamos editando, enviamos el id oculto para saber qué producto actualizar. -->
            <?php if ($modo === 'editar' && $producto): ?>
                <input type="hidden" name="id_producto" value="<?= (int)$producto['ID_Producto'] ?>">
            <?php endif; ?>

            <!-- 4. Campo nombre: se llena con el valor del producto o con un texto vacío si es nuevo. -->
            <div class="mb-3">
                <label class="form-label">Nombre</label>
                <input type="text" class="form-control" name="nombre" value="<?= htmlspecialchars($nombreValor) ?>" required style="box-shadow: 0 0 10px rgba(0,0,0,.2);" placeholder="Introducir Nombre del Producto">
            </div>

            <!-- 5. Campo código: identifica al producto. -->
            <div class="mb-3">
                <label class="form-label">Codigo</label>
                <input type="text" class="form-control" name="codigo" value="<?= htmlspecialchars($codigoValor) ?>" required style="box-shadow: 0 0 10px rgba(0,0,0,.2);" placeholder="Introducir Codigo del Producto">
            </div>

            <!-- 6. Campo precio: se guarda como número decimal. -->
            <div class="mb-3">
                <label class="form-label">Precio</label>
                <input type="number" min="0" step="0.01" class="form-control" name="precio" value="<?= htmlspecialchars((string)$precioValor) ?>" required style="box-shadow: 0 0 10px rgba(0,0,0,.2);" placeholder="Introducir Precio del Producto">
            </div>

            <!-- 7. Campo stock: indica cuántas unidades hay disponibles. -->
            <div class="mb-3">
                <label class="form-label">Stock</label>
                <input type="number" min="0" step="1" class="form-control" name="stock" value="<?= htmlspecialchars((string)$stockValor) ?>" required style="box-shadow: 0 0 10px rgba(0,0,0,.2);" placeholder="Introducir Stock del Producto">
            </div>

            <!-- 8. Campo marca: describe la marca del producto. -->
            <div class="mb-3">
                <label class="form-label">Marca</label>
                <input type="text" class="form-control" name="marca" value="<?= htmlspecialchars($marcaValor) ?>" required style="box-shadow: 0 0 10px rgba(0,0,0,.2);" placeholder="Introducir Marca del Producto">
            </div>

            <!-- 9. Botón para guardar o actualizar según el modo actual. -->
            <button class="btn btn-primary" type="submit" style="box-shadow: 0 0 10px rgba(0,0,0,.2);">
                <?= $modo === 'editar' ? 'Actualizar' : 'Guardar' ?>
            </button>

        </form>
    </div>
</section>
<!-- ===== FIN 9: CABECERA, MENSAJES Y FORMULARIO ===== -->

<!------------------------------------------ [ ESTRUCTURA NUMERO 002 ] ------------------------------------------>

<!------------------------------------------ [ ESTRUCTURA NUMERO 003 ] ------------------------------------------>

<!------------------------------------------ [ ESTRUCTURA NUMERO 003 ] ------------------------------------------>

<!------------------------------------------ [ ESTRUCTURA NUMERO 000 ] ------------------------------------------>

<!-- [ Footer ] -->
    <!-- Footer (Es algo mas que nada estetico, no cumple ninguna funcion, va al final de la pagina) -->

<!-- ===== INICIO 10: PIE DE PAGINA Y SCRIPTS ===== -->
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
<!-- ===== FIN 10: PIE DE PAGINA Y SCRIPTS ===== -->
<!-- [ Fin ] -->