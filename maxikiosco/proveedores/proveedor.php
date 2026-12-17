<!----------------------- [ ESTRUCTURA PRINCIPAL PARA QUE EL CODIGO FUNCIONE EN CASCADA ] ----------------------->

<!-------------------------------------- [ CONEXION MYSQL conexionbd.php ] -------------------------------------->

<?php
    // ===== INICIO 1: PERMISO Y CARGA DE PROVEEDORES =====
    // Inicia la sesión, conecta con MySQL y valida el permiso antes de consultar el módulo.
    require_once __DIR__ . '/../config/sesion.php';
    require_once __DIR__ . '/../config/conexionbd.php';
    require_once __DIR__ . '/../config/permisos.php';
    require_once __DIR__ . '/../config/csrf.php';
    exigirModuloMaxikiosco($conexion, 'proveedores');
    $csrfToken = tokenCsrfMaxikiosco();

    // 2. Pedimos todos los proveedores de la tabla proveedores
    $sql = "SELECT * FROM proveedores";
    $resultado = mysqli_query($conexion, $sql);

    // 3. Verificamos si la consulta salió bien
    if (!$resultado) {
        // 4. Si hay error, mostramos un mensaje y detenemos la ejecución
        die("Error al consultar proveedores: " . mysqli_error($conexion));
    }

    // 5. Leemos el mensaje que viene después de eliminar un proveedor
    $mensaje = $_GET['mensaje'] ?? '';
    // ===== FIN 1: PERMISO Y CARGA DE PROVEEDORES =====
?>

<!-------------------------------------- [ CONEXION MYSQL conexionbd.php ] -------------------------------------->

<!-- [ Inicio ] -->
<!-- Inicio (En esta parte se encuenta el codigo de inicio para crear mi pagina Html) -->
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Proveedores</title>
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
    <h1 class="text-white m-0" style="background: #001f5b">Proveedores</h1>

</div>

<!------------------------------------------ [ ESTRUCTURA NUMERO 001 ] ------------------------------------------>

<!------------------------------------------ [ ESTRUCTURA NUMERO 002 ] ------------------------------------------>

<!-- [ Button ] -->
    <!-- Button (Creamos 3 botones uno para agregar, modificar y eliminar proveedores) -->
<div class="d-flex justify-content-center gap-3 my-3">

    <a href="abm/abmproveedor.php">
        <button class="btn btn-success" style="box-shadow: 0 0 10px rgba(0,0,0,.2);">
        Cargar Proveedor
        </button>
    </a>

</div>

<?php if ($mensaje !== ''): ?>
    <div class="alert alert-info w-100 text-center mb-0"><?= htmlspecialchars($mensaje) ?></div>
<?php endif; ?>

<!------------------------------------------ [ ESTRUCTURA NUMERO 002 ] ------------------------------------------>

<!------------------------------------------ [ ESTRUCTURA NUMERO 003 ] ------------------------------------------>

<!-- ===== INICIO 2: TABLA DE PROVEEDORES ===== -->
<!-- Cada fila representa un proveedor; sus botones abren edición o piden confirmación para eliminar. -->
<!-- [ Tabla Proveedores ] -->
    <!-- Tabla (En esta parte comenzamos con la creacion de la tabla de proveedores) -->
<table style="width: 75%; border-collapse: collapse center; margin: 0 auto; text-align: center; border: 1px solid #ccc;">
    <!-- Encabezado de la tabla -->
    <tr style="background-color: #f2f2f2; ">
        <th style="background-color: #343a40; color: white; padding: 10px;">ID</th>
        <th style="background-color: #343a40; color: white; padding: 10px;">Nombre</th>
        <th style="background-color: #343a40; color: white; padding: 10px;">Teléfono</th>
        <th style="background-color: #343a40; color: white; padding: 10px;">Email</th>
        <th style="background-color: #343a40; color: white; padding: 10px;">Acción</th>
    </tr>
    <!-- [ Tabla Proveedores PHP ] -->
        <!-- Tabla Proveedores (Ahora comenzamos con la creacion de la tabla de proveedores pero en php) -->

    <!-- Cuerpo de la tabla: recorremos cada proveedor con PHP -->
    <?php while($fila = mysqli_fetch_assoc($resultado)){ ?>

        <!-- Cada fila representa un proveedor distinto -->
        <tr style="background-color: #f2f2f2;">
            <td style="border: 1px solid #ccc; padding: 8px; text-align: center;"><?= (int) $fila['ID_Proveedor'] ?></td>
            <td style="border: 1px solid #ccc; padding: 8px; text-align: center;"><?= htmlspecialchars($fila['Nombre'], ENT_QUOTES, 'UTF-8') ?></td>
            <td style="border: 1px solid #ccc; padding: 8px; text-align: center;"><?= htmlspecialchars((string) $fila['Telefono'], ENT_QUOTES, 'UTF-8') ?></td>
            <td style="border: 1px solid #ccc; padding: 8px; text-align: center;"><?= htmlspecialchars($fila['Email'], ENT_QUOTES, 'UTF-8') ?></td>
            <td style="border: 1px solid #ccc; padding: 8px; text-align: center;">
                <!-- Botón para modificar el proveedor actual -->
                <a href="abm/abmproveedor.php?id=<?= $fila['ID_Proveedor'] ?>" class="btn btn-warning btn-sm text-white">
                    Modificar
                </a>
                <!-- Botón para eliminar el proveedor actual -->
                <button type="button"
                        class="btn btn-danger btn-sm btn-eliminar-proveedor"
                        data-id="<?= $fila['ID_Proveedor'] ?>"
                        data-csrf="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"
                        data-nombre="<?= htmlspecialchars($fila['Nombre'], ENT_QUOTES, 'UTF-8') ?>">
                    Eliminar
                </button>
            </td>
        </tr>

    <?php } ?>
</table>
<!-- ===== FIN 2: TABLA DE PROVEEDORES ===== -->

<!------------------------------------------ [ ESTRUCTURA NUMERO 003 ] ------------------------------------------>

<!------------------------------------------ [ ESTRUCTURA NUMERO 004 ] ------------------------------------------>

<!-- ===== INICIO 3: CONFIRMAR Y EJECUTAR ELIMINACION ===== -->
<!-- El modal confirma la elección y el script envía el ID al ABM para borrar el registro. -->
<!-- Botón para eliminar el proveedor actual (Aca lo separo por estructura, para tener un mejor control del proyecto en si mismo) -->
    <!-- Modal de confirmación personalizado -->
<div class="modal fade" id="confirmarEliminacionModal" tabindex="-1" aria-labelledby="confirmarEliminacionLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="confirmarEliminacionLabel">Confirmar eliminación</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <p id="mensajeConfirmacion">¿Seguro que querés eliminar este proveedor?</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-danger" id="btnConfirmarEliminar">Sí, eliminar</button>
            </div>
        </div>
    </div>
</div>

<!-- [ MODAL DE ELIMINACION ] -->
<!-- ===== FIN 3: CONFIRMAR Y EJECUTAR ELIMINACION ===== -->
<script>
    // Espera a que la página termine de cargar para ejecutar este código.
    document.addEventListener('DOMContentLoaded', function () {
        
        // Busca el modal en el HTML usando su id.
        const modalElement = document.getElementById('confirmarEliminacionModal');

        // Busca el párrafo donde se mostrará el mensaje de confirmación.
        const mensajeConfirmacion = document.getElementById('mensajeConfirmacion');

        // Busca el botón de confirmar dentro del modal.
        const botonConfirmar = document.getElementById('btnConfirmarEliminar');

        // Variable para guardar el ID del proveedor que se quiere eliminar.
        let proveedorIdAEliminar = null;
        let csrfProveedorAEliminar = '';

        // Busca todos los botones con la clase .btn-eliminar-proveedor.
        document.querySelectorAll('.btn-eliminar-proveedor').forEach(function (boton) {
            // Cuando se hace clic en uno de esos botones, se ejecuta esta función.
            boton.addEventListener('click', function () {
                // Obtiene el ID del proveedor desde el atributo data-id del botón.
                proveedorIdAEliminar = this.getAttribute('data-id');
                csrfProveedorAEliminar = this.dataset.csrf;

                // Obtiene el nombre del proveedor desde data-nombre.
                const nombreProveedor = this.getAttribute('data-nombre') || 'este proveedor';

                // Cambia el texto del mensaje del modal para mostrar el nombre del proveedor.
                mensajeConfirmacion.textContent = '¿Desea eliminar a "' + nombreProveedor + '"?';

                // Crea una instancia del modal de Bootstrap y lo muestra.
                const modal = new bootstrap.Modal(modalElement);
                modal.show();
            });
        });

        // Cuando se confirma en el modal, redirige al mismo archivo de ABM para eliminar el proveedor.
        botonConfirmar.addEventListener('click', function () {
            if (proveedorIdAEliminar) {
                const form = document.createElement('form');
                form.method = 'post';
                form.action = 'abm/abmproveedor.php';
                [['accion', 'eliminar'], ['id', proveedorIdAEliminar], ['csrf', csrfProveedorAEliminar]].forEach(function (campo) {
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
 
<!------------------------------------------ [ ESTRUCTURA NUMERO 004 ] ------------------------------------------>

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