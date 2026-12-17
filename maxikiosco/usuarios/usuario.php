<!----------------------- [ ESTRUCTURA PRINCIPAL PARA QUE EL CODIGO FUNCIONE EN CASCADA ] ----------------------->

<!-------------------------------------- [ CONEXION MYSQL conexionbd.php ] -------------------------------------->

<?php
    // ===== INICIO 1: PERMISO Y CONSULTA DE USUARIOS =====
    // Comprueba acceso al módulo antes de cargar las cuentas.
    require_once __DIR__ . '/../config/sesion.php';
    require_once __DIR__ . '/../config/conexionbd.php';
    require_once __DIR__ . '/../config/permisos.php';
    require_once __DIR__ . '/../config/csrf.php';
    exigirModuloMaxikiosco($conexion, 'usuarios');
    $csrfToken = tokenCsrfMaxikiosco();

    $esAdmin = rolActualMaxikiosco($conexion) === 'admin';
    $sql = 'SELECT ID_Usuario, Nombre, Usuario, Rol FROM usuarios';
    $resultado = mysqli_query($conexion, $sql);

    // 3. Verificamos si la consulta salió bien
    if (!$resultado) {
        // 4. Si hay error, mostramos un mensaje y detenemos la ejecución
        die("Error al consultar usuarios: " . mysqli_error($conexion));
    }

    // 5. Leemos el mensaje que viene después de eliminar un usuario
    $mensaje = $_GET['mensaje'] ?? '';
    // ===== FIN 1: PERMISO Y CONSULTA DE USUARIOS =====
?>

<!-------------------------------------- [ CONEXION MYSQL conexionbd.php ] -------------------------------------->

<!-- [ Inicio ] -->
<!-- Inicio (En esta parte se encuenta el codigo de inicio para crear mi pagina Html) -->
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Usuario</title>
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
    <h1 class="text-white m-0" style="background: #001f5b">Usuario</h1>

</div>

<!------------------------------------------ [ ESTRUCTURA NUMERO 001 ] ------------------------------------------>

<!------------------------------------------ [ ESTRUCTURA NUMERO 002 ] ------------------------------------------>

<!-- [ Button ] -->
    <!-- Button (Creamos 3 botones uno para agregar, modificar y eliminar proveedores) -->
<div class="d-flex justify-content-center gap-3 my-3">

    <a href="abm/abmusuario.php">
        <button class="btn btn-success" style="box-shadow: 0 0 10px rgba(0,0,0,.2);">
        Cargar Usuario
        </button>
    </a>

</div>

<?php if ($mensaje !== ''): ?>
    <div class="alert alert-info w-100 text-center mb-0"><?= htmlspecialchars($mensaje) ?></div>
<?php endif; ?>

<!------------------------------------------ [ ESTRUCTURA NUMERO 002 ] ------------------------------------------>

<!------------------------------------------ [ ESTRUCTURA NUMERO 003 ] ------------------------------------------>

<!-- ===== INICIO 2: TABLA Y ACCIONES ===== -->
<!-- Las filas se generan con el resultado SQL; las acciones cambian según el rol y el rol de la fila. -->
<!-- [ Tabla Usuarios ] -->
    <!-- Tabla (En esta parte comenzamos con la creacion de la tabla de usuarios) -->
<table style="width: 75%; border-collapse: collapse center; margin: 0 auto; text-align: center; border: 1px solid #ccc;">
    <!-- Encabezado de la tabla -->
    <tr style="background-color: #f2f2f2; ">
        <th style="background-color: #343a40; color: white; padding: 10px;">ID</th>
        <th style="background-color: #343a40; color: white; padding: 10px;">Nombre</th>
        <th style="background-color: #343a40; color: white; padding: 10px;">Usuario</th>
        <th style="background-color: #343a40; color: white; padding: 10px;">Rol</th>
        <th style="background-color: #343a40; color: white; padding: 10px;">Acción</th>
    </tr>
    <!-- [ Tabla Usuarios PHP ] -->
        <!-- Tabla Usuarios (Ahora comenzamos con la creacion de la tabla de usuarios pero en php) -->

    <!-- Cuerpo de la tabla: recorremos cada usuario con PHP -->
    <?php while($fila = mysqli_fetch_assoc($resultado)){ ?>
        <?php $filaEsAdmin = strtolower(trim((string) $fila['Rol'])) === 'admin'; ?>

        <!-- Cada fila representa un usuario distinto -->
        <tr style="background-color: #f2f2f2;">
            <td style="border: 1px solid #ccc; padding: 8px; text-align: center;"><?= (int) $fila['ID_Usuario'] ?></td>
            <td style="border: 1px solid #ccc; padding: 8px; text-align: center;"><?= htmlspecialchars($fila['Nombre'], ENT_QUOTES, 'UTF-8') ?></td>
            <td style="border: 1px solid #ccc; padding: 8px; text-align: center;"><?= htmlspecialchars($fila['Usuario'], ENT_QUOTES, 'UTF-8') ?></td>
            <td style="border: 1px solid #ccc; padding: 8px; text-align: center;"><?= htmlspecialchars($fila['Rol'], ENT_QUOTES, 'UTF-8') ?></td>
            <td style="border: 1px solid #ccc; padding: 8px; text-align: center;">
                <?php if (!$esAdmin && $filaEsAdmin): ?>
                    <button type="button" class="btn btn-warning btn-sm text-white" data-bs-toggle="modal" data-bs-target="#avisoAdminModal">Modificar</button>
                    <button type="button" class="btn btn-danger btn-sm" data-bs-toggle="modal" data-bs-target="#avisoAdminModal">Eliminar</button>
                <?php else: ?>
                    <!-- Si el usuario seleccionado es user, se mantienen las acciones habituales. -->
                    <a href="abm/abmusuario.php?id=<?= (int) $fila['ID_Usuario'] ?>" class="btn btn-warning btn-sm text-white">Modificar</a>
                    <button type="button"
                            class="btn btn-danger btn-sm btn-eliminar-usuario"
                            data-id="<?= (int) $fila['ID_Usuario'] ?>"
                            data-csrf="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"
                            data-nombre="<?= htmlspecialchars($fila['Nombre'], ENT_QUOTES, 'UTF-8') ?>">
                        Eliminar
                    </button>
                <?php endif; ?>
            </td>
        </tr>

    <?php } ?>
</table>
<!-- ===== FIN 2: TABLA Y ACCIONES ===== -->

<?php if (!$esAdmin): ?>
    <!-- Avisa que los usuarios normales no pueden modificar ni eliminar cuentas admin. -->
    <div class="modal fade" id="avisoAdminModal" tabindex="-1" aria-labelledby="avisoAdminTitulo" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="avisoAdminTitulo">Acción no permitida</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">No está permitido modificar un administrador ni eliminarlo.</div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Entendido</button>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>
<!-- El aviso anterior se muestra al user si intenta modificar o eliminar una cuenta admin. -->

<!------------------------------------------ [ ESTRUCTURA NUMERO 003 ] ------------------------------------------>

<!------------------------------------------ [ ESTRUCTURA NUMERO 004 ] ------------------------------------------>

<!-- ===== INICIO 3: MODALES Y ACCIONES DEL NAVEGADOR ===== -->
<!-- Un modal confirma la eliminación; JavaScript envía el ID elegido al ABM después de confirmar. -->
<!-- Botón para eliminar el usuario actual (Aca lo separo por estructura, para tener un mejor control del proyecto en si mismo) -->
    <!-- Modal de confirmación personalizado -->
<div class="modal fade" id="confirmarEliminacionModal" tabindex="-1" aria-labelledby="confirmarEliminacionLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="confirmarEliminacionLabel">Confirmar eliminación</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <p id="mensajeConfirmacion">¿Seguro que querés eliminar este usuario?</p>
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

        // Variable para guardar el ID del usuario que se quiere eliminar.
        let usuarioIdAEliminar = null;
        let csrfUsuarioAEliminar = '';

        // Busca todos los botones con la clase .btn-eliminar-usuario.
        document.querySelectorAll('.btn-eliminar-usuario').forEach(function (boton) {
            // Cuando se hace clic en uno de esos botones, se ejecuta esta función.
            boton.addEventListener('click', function () {
                // Obtiene el ID del usuario desde el atributo data-id del botón.
                usuarioIdAEliminar = this.getAttribute('data-id');
                csrfUsuarioAEliminar = this.dataset.csrf;

                // Obtiene el nombre del usuario desde data-nombre.
                const nombreUsuario = this.getAttribute('data-nombre') || 'este usuario';

                // Cambia el texto del mensaje del modal para mostrar el nombre del usuario.
                mensajeConfirmacion.textContent = '¿Desea eliminar a "' + nombreUsuario + '"?';

                // Crea una instancia del modal de Bootstrap y lo muestra.
                const modal = new bootstrap.Modal(modalElement);
                modal.show();
            });
        });

        // Cuando se confirma en el modal, redirige al mismo archivo de ABM para eliminar el usuario.
        botonConfirmar.addEventListener('click', function () {
            if (usuarioIdAEliminar) {
                const form = document.createElement('form');
                form.method = 'post';
                form.action = 'abm/abmusuario.php';
                [['accion', 'eliminar'], ['id', usuarioIdAEliminar], ['csrf', csrfUsuarioAEliminar]].forEach(function (campo) {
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
<!-- ===== FIN 3: MODALES Y ACCIONES DEL NAVEGADOR ===== -->
 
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