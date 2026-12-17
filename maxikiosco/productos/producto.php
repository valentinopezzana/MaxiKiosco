<!----------------------- [ ESTRUCTURA PRINCIPAL PARA QUE EL CODIGO FUNCIONE EN CASCADA ] ----------------------->

<!-------------------------------------- [ CONEXION MYSQL conexionbd.php ] -------------------------------------->

<?php
    // ===== INICIO 1: PERMISO Y CARGA DE PRODUCTOS =====
    // Inicia la sesión, conecta con MySQL y comprueba que el usuario tenga permiso para Productos.
    require_once __DIR__ . '/../config/sesion.php';
    require_once __DIR__ . '/../config/conexionbd.php';
    require_once __DIR__ . '/../config/permisos.php';
    require_once __DIR__ . '/../config/csrf.php';
    exigirModuloMaxikiosco($conexion, 'productos');
    $csrfToken = tokenCsrfMaxikiosco();

    // 2. Pedimos todos los productos de la tabla productos
    $sql = "SELECT * FROM productos";
    $resultado = mysqli_query($conexion, $sql);

    // 3. Verificamos si la consulta salió bien
    if (!$resultado) {
        // 4. Si hay error, mostramos un mensaje y detenemos la ejecución
        die("Error al consultar productos: " . mysqli_error($conexion));
    }

    // 5. Leemos el mensaje que viene después de eliminar un producto
    $mensaje = $_GET['mensaje'] ?? '';
    // ===== FIN 1: PERMISO Y CARGA DE PRODUCTOS =====
?>

<!-------------------------------------- [ CONEXION MYSQL conexionbd.php ] -------------------------------------->

<!-- [ Inicio ] -->
    <!-- Inicio (En esta parte se encuenta el codigo de inicio para crear mi pagina Html) -->
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Producto</title>
<!-- [ Inicio ] -->

<!-- [ Extensiones ] -->
    <!-- Extensiones (Son mejoras visuales para hacer la pagina mas llamativa) --> 

            <!-- [ Bootstrap CSS ] -->
                <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
            <!-- [ Bootstrap CSS ] -->

            <!-- [ Estilos CSS ] -->
                <!-- Estilos CSS (Esta forma seria para tener los estilos por separado en otra pagina si abrumar el proyecto) -->
                    <link rel="stylesheet" href="../styles.css">
            <!-- [ Estilos CSS ] -->

            <!-- [ Imagen de logo personalizado ] -->
                <link rel="icon" href="https://i.pinimg.com/736x/5d/80/c0/5d80c0c6e4947cffecd10745c854e3ed.jpg">
            <!-- [ Imagen de logo personalizado ] -->

            <!-- [ Estilos para la tabla con scrollbar personalizado ] -->
            <style>
                /* Contenedor de la tabla con scrollbar personalizado */
                #tablaContenedor {
                    scrollbar-width: thin;
                    scrollbar-color: #343a40 #f1f1f1;
                }
                
                #tablaContenedor::-webkit-scrollbar {
                    width: 10px;
                }
                
                #tablaContenedor::-webkit-scrollbar-track {
                    background: #f1f1f1;
                    border-radius: 10px;
                }
                
                #tablaContenedor::-webkit-scrollbar-thumb {
                    background: #343a40;
                    border-radius: 10px;
                    border: 2px solid #f1f1f1;
                }
                
                #tablaContenedor::-webkit-scrollbar-thumb:hover {
                    background: #555;
                }
            </style>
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
    <h1 class="text-white m-0" style="background: #001f5b">Productos</h1>

</div>

<!------------------------------------------ [ ESTRUCTURA NUMERO 001 ] ------------------------------------------>

<!------------------------------------------ [ ESTRUCTURA NUMERO 002 ] ------------------------------------------>

<!-- [ Button ] -->
    <!-- Button (Creamos el boton para cargar productos) -->
<div class="d-flex justify-content-center gap-3 my-3">

    <a href="abm/abmproducto.php">
        <button class="btn btn-success" style="box-shadow: 0 0 10px rgba(0,0,0,.2);">
        Cargar Producto
        </button>
    </a>

</div>

<?php if ($mensaje !== ''): ?>
    <div class="alert alert-info w-100 text-center mb-0"><?= htmlspecialchars($mensaje) ?></div>
<?php endif; ?>

<!------------------------------------------ [ ESTRUCTURA NUMERO 002 ] ------------------------------------------>

<!------------------------------------------ [ ESTRUCTURA NUMERO 003 ] ------------------------------------------>

<!-- ===== INICIO 2: BUSQUEDA LOCAL ===== -->
<!-- Barra de búsqueda: permite buscar por ID, Nombre o Código -->
<!-- El script filtra las filas ya cargadas y no vuelve a consultar MySQL. -->
<div style="width:75%; margin: 20px auto; text-align: center;">
    <div class="input-group mb-3">
        <span class="input-group-text" id="basic-addon1">Buscar</span>
        <input id="searchBox" type="text" class="form-control" placeholder="Buscar producto por ID, Nombre o Código" aria-label="Buscar" aria-describedby="basic-addon1">
        <select id="searchField" class="form-select" style="max-width: 180px;">
            <option value="all" selected>Todos</option>
            <option value="id">ID</option>
            <option value="nombre">Nombre</option>
            <option value="codigo">Código</option>
            <option value="marca">Marca</option>
        </select>
    </div>
</div>

<!-- Script: filtra las filas por ID, nombre, código o marca. -->
<script>
// Espera a que exista la tabla antes de conectar los controles de búsqueda.
document.addEventListener('DOMContentLoaded', function () {
    const searchBox = document.getElementById('searchBox');
    const searchField = document.getElementById('searchField');
    const table = document.querySelector('table');

    if (!table || !searchBox || !searchField) return;

    // Quita tildes y diferencias entre mayúsculas/minúsculas para que la búsqueda sea flexible.
    function normalize(text) {
        return text.normalize('NFD').replace(/\p{Diacritic}/gu, '').toLowerCase();
    }

    function filterTable() {
        const query = normalize(searchBox.value.trim());
        const field = searchField.value;

        // Recorremos las filas del cuerpo; la primera fila de la tabla es el encabezado.
        const rows = Array.from(table.querySelectorAll('tr')).slice(1);
        rows.forEach(row => {
            const cells = row.querySelectorAll('td');
            // Los índices son posiciones de columnas empezando en cero: ID 0, nombre 1, código 2 y marca 5.
            const id = cells[0] ? normalize(cells[0].textContent) : '';
            const nombre = cells[1] ? normalize(cells[1].textContent) : '';
            const codigo = cells[2] ? normalize(cells[2].textContent) : '';
            // Marca está después de Precio y Stock, por eso corresponde a la celda número 5.
            const marca = cells[5] ? normalize(cells[5].textContent) : '';

            let match = false;
            // Sin texto se dejan visibles todas las filas; "Todos" busca en cada campo permitido.
            if (query === '') {
                match = true;
            } else if (field === 'all') {
                match = id.includes(query) || nombre.includes(query) || codigo.includes(query) || marca.includes(query);
            } else if (field === 'id') {
                match = id.includes(query);
            } else if (field === 'nombre') {
                match = nombre.includes(query);
            } else if (field === 'codigo') {
                match = codigo.includes(query);
            } else if (field === 'marca') {
                // Cuando el selector está en Marca, solo compara el nombre de la marca.
                match = marca.includes(query);
            }

            // Una coincidencia se muestra; las demás filas se ocultan sin consultar otra vez la base.
            row.style.display = match ? '' : 'none';
        });
    }

    searchBox.addEventListener('input', filterTable);
    searchField.addEventListener('change', filterTable);
});
</script>
<!-- Los eventos vuelven a filtrar al escribir o al cambiar el campo seleccionado. -->
<!-- ===== FIN 2: BUSQUEDA LOCAL ===== -->

<!------------------------------------------ [ ESTRUCTURA NUMERO 003 ] ------------------------------------------>

<!------------------------------------------ [ ESTRUCTURA NUMERO 004 ] ------------------------------------------>

<!-- ===== INICIO 3: LISTADO DE PRODUCTOS ===== -->
<!-- Cada fila se imprime desde el resultado de la consulta PHP y ofrece acciones del producto. -->
<!-- [ Tabla Productos ] -->
    <!-- Tabla (En esta parte comenzamos con la creacion de la tabla de productos) -->
<div id="tablaContenedor" style="width: 75%; margin: 0 auto; max-height: 600px; overflow-y: auto; border: 1px solid #ccc; border-radius: 8px;">
    <table style="width: 100%; border-collapse: collapse; text-align: center;">
        <!-- Encabezado de la tabla (sticky) -->
        <thead style="position: sticky; top: 0; z-index: 10;">
            <tr style="background-color: #343a40; color: white;">
                <th style="padding: 10px; border: 1px solid #ccc;">ID</th>
                <th style="padding: 10px; border: 1px solid #ccc;">Nombre</th>
                <th style="padding: 10px; border: 1px solid #ccc;">Código</th>
                <th style="padding: 10px; border: 1px solid #ccc;">Precio</th>
                <th style="padding: 10px; border: 1px solid #ccc;">Stock</th>
                <th style="padding: 10px; border: 1px solid #ccc;">Marca</th>
                <th style="padding: 10px; border: 1px solid #ccc;">Acción</th>
            </tr>
        </thead>
        <!-- [ Tabla Productos PHP ] -->
            <!-- Tabla Productos (Ahora comenzamos con la creacion de la tabla de productos pero en php) -->

        <!-- Cuerpo de la tabla: recorremos cada producto con PHP -->
        <tbody>
            <?php while($fila = mysqli_fetch_assoc($resultado)){ ?>

                <!-- Cada fila representa un producto distinto -->
                <tr style="background-color: #f2f2f2;">
                    <td style="border: 1px solid #ccc; padding: 8px; text-align: center;"><?= (int) $fila['ID_Producto'] ?></td>
                    <td style="border: 1px solid #ccc; padding: 8px; text-align: center;"><?= htmlspecialchars($fila['Nombre'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td style="border: 1px solid #ccc; padding: 8px; text-align: center;"><?= htmlspecialchars((string) $fila['Codigo'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td style="border: 1px solid #ccc; padding: 8px; text-align: center;">$<?= number_format((float) $fila['Precio'], 2, ',', '.') ?></td>
                    <td style="border: 1px solid #ccc; padding: 8px; text-align: center;"><?= (int) $fila['Stock'] ?></td>
                    <td style="border: 1px solid #ccc; padding: 8px; text-align: center;"><?= htmlspecialchars($fila['Marca'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td style="border: 1px solid #ccc; padding: 8px; text-align: center;">
                        <!-- Botón para modificar el producto actual -->
                        <a href="abm/abmproducto.php?id=<?= $fila['ID_Producto'] ?>" class="btn btn-warning btn-sm text-white">
                            Modificar
                        </a>
                        <!-- Botón para eliminar el producto actual -->
                        <button type="button"
                                class="btn btn-danger btn-sm btn-eliminar-producto"
                                data-id="<?= $fila['ID_Producto'] ?>"
                                data-csrf="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"
                                data-nombre="<?= htmlspecialchars($fila['Nombre'], ENT_QUOTES, 'UTF-8') ?>">
                            Eliminar
                        </button>
                    </td>
                </tr>

            <?php } ?>
        </tbody>
        
    </table>
</div>
<!-- ===== FIN 3: LISTADO DE PRODUCTOS ===== -->

<!------------------------------------------ [ ESTRUCTURA NUMERO 004 ] ------------------------------------------>

<!------------------------------------------ [ ESTRUCTURA NUMERO 005 ] ------------------------------------------>

<!-- Botón para eliminar el producto actual (Aca lo separo por estructura, para tener un mejor control del proyecto en si mismo) -->
<!-- ===== INICIO 4: CONFIRMAR Y EJECUTAR ELIMINACION ===== -->
<!-- El modal confirma la elección y JavaScript manda el ID al ABM para eliminarlo. -->
    <!-- Modal de confirmación personalizado -->
<div class="modal fade" id="confirmarEliminacionModal" tabindex="-1" aria-labelledby="confirmarEliminacionLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="confirmarEliminacionLabel">Confirmar eliminación</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <p id="mensajeConfirmacion">¿Seguro que querés eliminar este producto?</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-danger" id="btnConfirmarEliminar">Sí, eliminar</button>
            </div>
        </div>
    </div>
</div>

<!-- [ MODAL DE ELIMINACION ] -->
<script>
    // Espera a que la página termine de cargar para ejecutar este código.
    document.addEventListener('DOMContentLoaded', function () {
        
        // Busca el modal en el HTML usando su id.
        const modalElement = document.getElementById('confirmarEliminacionModal');

        // Busca el párrafo donde se mostrará el mensaje de confirmación.
        const mensajeConfirmacion = document.getElementById('mensajeConfirmacion');

        // Busca el botón de confirmar dentro del modal.
        const botonConfirmar = document.getElementById('btnConfirmarEliminar');

        // Variable para guardar el ID del producto que se quiere eliminar.
        let productoIdAEliminar = null;
        let csrfProductoAEliminar = '';

        // Busca todos los botones con la clase .btn-eliminar-producto.
        document.querySelectorAll('.btn-eliminar-producto').forEach(function (boton) {
            // Cuando se hace clic en uno de esos botones, se ejecuta esta función.
            boton.addEventListener('click', function () {
                // Obtiene el ID del producto desde el atributo data-id del botón.
                productoIdAEliminar = this.getAttribute('data-id');
                csrfProductoAEliminar = this.dataset.csrf;

                // Obtiene el nombre del producto desde data-nombre.
                const nombreProducto = this.getAttribute('data-nombre') || 'este producto';

                // Cambia el texto del mensaje del modal para mostrar el nombre del producto.
                mensajeConfirmacion.textContent = '¿Desea eliminar a "' + nombreProducto + '"?';

                // Crea una instancia del modal de Bootstrap y lo muestra.
                const modal = new bootstrap.Modal(modalElement);
                modal.show();
            });
        });

        // Cuando se confirma en el modal, redirige al mismo archivo de ABM para eliminar el producto.
        botonConfirmar.addEventListener('click', function () {
            if (productoIdAEliminar) {
                const form = document.createElement('form');
                form.method = 'post';
                form.action = 'abm/abmproducto.php';
                [['accion', 'eliminar'], ['id', productoIdAEliminar], ['csrf', csrfProductoAEliminar]].forEach(function (campo) {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = campo[0];
                    input.value = campo[1];
                    form.appendChild(input);
                });
                document.body.appendChild(form);
                form.submit();
            }
        });

    });
</script>
<!-- [ MODAL DE ELIMINACION ] -->
<!-- ===== FIN 4: CONFIRMAR Y EJECUTAR ELIMINACION ===== -->

<!------------------------------------------ [ ESTRUCTURA NUMERO 005 ] ------------------------------------------>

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