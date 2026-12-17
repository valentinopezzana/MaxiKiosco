<!-------------------------------------- [ CONEXION MYSQL conexionbd.php y sesion.php ] -------------------------------------->

<?php
/*
  turnos/turno.php
  -----------------
    Esta página administra el ciclo de vida de un turno de caja:
    apertura con responsable, caja inicial y tipo; cierre con caja entregada;
    resumen de ventas asociado al turno activo.
*/

// ===== INICIO 1: SESION, PERMISO Y DATOS INICIALES =====
// Carga los servicios compartidos, exige permiso para Turnos y asegura la columna TipoTurno.
require_once __DIR__ . '/../config/sesion.php';
require_once __DIR__ . '/../config/conexionbd.php';
require_once __DIR__ . '/../config/permisos.php';
require_once __DIR__ . '/../config/turnos.php';
require_once __DIR__ . '/../config/autenticacion.php';
require_once __DIR__ . '/../config/csrf.php';
exigirModuloMaxikiosco($conexion, 'turnos');
asegurarColumnaTipoTurno($conexion);

$mensajeTurno = '';
$estadoTurno = !empty($_SESSION['turno_abierto']) ? 'abierto' : 'cerrado';
$cajaInicial = isset($_SESSION['turno_caja_inicial']) ? (float)$_SESSION['turno_caja_inicial'] : 0;
$cajaEntregada = isset($_SESSION['turno_caja_entregada']) ? (float)$_SESSION['turno_caja_entregada'] : 0;
$turnoIdActual = isset($_SESSION['turno_id']) ? (int)$_SESSION['turno_id'] : 0;
$tiposTurno = catalogoTiposTurno();
$tipoTurnoActual = (string) ($_SESSION['turno_tipo'] ?? '');
// ===== FIN 1: SESION, PERMISO Y DATOS INICIALES =====

// ===== INICIO 2: RECUPERAR TIPO DEL TURNO ACTIVO =====
// La base de datos es la fuente principal; se actualiza la sesión para mostrar el mismo tipo en otras páginas.
if ($turnoIdActual > 0) {
    $consultaTipoTurno = $conexion->prepare('SELECT TipoTurno FROM turnos WHERE ID_Turno = ?');
    $consultaTipoTurno->bind_param('i', $turnoIdActual);
    $consultaTipoTurno->execute();
    $turnoGuardado = $consultaTipoTurno->get_result()->fetch_assoc();
    if ($turnoGuardado) {
        $tipoTurnoActual = (string) ($turnoGuardado['TipoTurno'] ?? '');
        $_SESSION['turno_tipo'] = $tipoTurnoActual;
    }
}
// ===== FIN 2: RECUPERAR TIPO DEL TURNO ACTIVO =====

// ===== INICIO 3: PROCESAR APERTURA O CIERRE =====
// Los formularios POST indican qué acción ejecutar y aportan credenciales y valores de caja.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigirTokenCsrfMaxikiosco($_POST['csrf'] ?? null);
    $accion = $_POST['accion'] ?? '';
    $usuarioEntrada = $_POST['usuario'] ?? '';
    $passwordEntrada = $_POST['contraseña'] ?? '';
    $usuarioInput = is_string($usuarioEntrada) ? trim($usuarioEntrada) : '';
    $passwordInput = is_string($passwordEntrada) ? $passwordEntrada : '';

    if ($accion === 'abrir_turno') {
        // APERTURA: lee caja y tipo; valida los datos y las credenciales antes de insertar el turno.
        $cajaEntrada = $_POST['caja_recibida'] ?? '';
        $cajaValida = is_string($cajaEntrada) && preg_match('/^\d+(?:\.\d{1,2})?$/', $cajaEntrada)
            && is_finite((float) $cajaEntrada) && (float) $cajaEntrada <= 99999999.99;
        $cajaRecibida = $cajaValida ? (float) $cajaEntrada : -1;
        $tipoTurno = $_POST['tipo_turno'] ?? '';
        $tipoTurnoValido = is_string($tipoTurno) && array_key_exists($tipoTurno, $tiposTurno);

        if ($usuarioInput !== '' && $passwordInput !== '' && $cajaRecibida >= 0 && $tipoTurnoValido) {
            $usuarioSesion = autenticarUsuarioMaxikiosco($conexion, $usuarioInput, $passwordInput);

            if ($usuarioSesion) {
                $idUsuario = (int) $usuarioSesion['ID_Usuario'];
                $nombreUsuario = $usuarioSesion['Nombre'];
                $sql_insert = "INSERT INTO turnos (ID_Usuario, Usuario, CajaInicial, Estado, ID_Venta, TipoTurno)
                               VALUES (?, ?, ?, 'abierto', 0, ?)";
                $stmt_insert = mysqli_prepare($conexion, $sql_insert);

                if ($stmt_insert) {
                    mysqli_stmt_bind_param($stmt_insert, 'isds', $idUsuario, $nombreUsuario, $cajaRecibida, $tipoTurno);
                    if (mysqli_stmt_execute($stmt_insert)) {
                        $idTurnoNuevo = mysqli_insert_id($conexion);
                        $_SESSION['turno_id'] = $idTurnoNuevo;
                        $_SESSION['turno_abierto'] = true;
                        $_SESSION['turno_usuario'] = $nombreUsuario;
                        $_SESSION['turno_tipo'] = $tipoTurno;
                        $_SESSION['turno_caja_inicial'] = $cajaRecibida;
                        $_SESSION['turno_caja_entregada'] = 0;
                        $estadoTurno = 'abierto';
                        $tipoTurnoActual = $tipoTurno;
                        $cajaInicial = $cajaRecibida;
                        $mensajeTurno = 'Turno abierto correctamente. Caja recibida: $' . number_format($cajaRecibida, 2, ',', '.');
                    } else {
                        $mensajeTurno = 'Error al registrar turno en BD: ' . mysqli_error($conexion);
                    }
                    mysqli_stmt_close($stmt_insert);
                } else {
                    $mensajeTurno = 'No se pudo preparar la apertura del turno.';
                }
            } else {
                $mensajeTurno = 'Usuario o contraseña incorrectos.';
            }
        } else {
            $mensajeTurno = $tipoTurnoValido
                ? 'Complete usuario, contraseña y el monto de caja recibida.'
                : 'Seleccione si el turno es mañana, tarde o noche.';
        }
    } elseif ($accion === 'cerrar_turno') {
        // CIERRE: valida la caja entregada y las credenciales antes de cerrar el turno actual en MySQL.
        $cajaEntrada = $_POST['caja_entregada'] ?? '';
        $cajaValida = is_string($cajaEntrada) && preg_match('/^\d+(?:\.\d{1,2})?$/', $cajaEntrada)
            && is_finite((float) $cajaEntrada) && (float) $cajaEntrada <= 99999999.99;
        $cajaFinal = $cajaValida ? (float) $cajaEntrada : -1;

        if ($usuarioInput !== '' && $passwordInput !== '' && $cajaFinal >= 0) {
            $usuarioSesion = autenticarUsuarioMaxikiosco($conexion, $usuarioInput, $passwordInput);

            if ($usuarioSesion) {
                if ($turnoIdActual > 0) {
                        $sql_update = "UPDATE turnos
                                      SET CajaEntregada = ?, FechaCierre = NOW(), Estado = 'cerrado'
                                      WHERE ID_Turno = ? AND ID_Usuario = ? AND Estado = 'abierto'";
                        $stmt_update = mysqli_prepare($conexion, $sql_update);

                        if ($stmt_update) {
                            $idUsuarioCierre = (int) $usuarioSesion['ID_Usuario'];
                            mysqli_stmt_bind_param($stmt_update, 'dii', $cajaFinal, $turnoIdActual, $idUsuarioCierre);
                            $actualizado = mysqli_stmt_execute($stmt_update) && mysqli_stmt_affected_rows($stmt_update) === 1;
                            mysqli_stmt_close($stmt_update);

                            if ($actualizado) {
                                $_SESSION['turno_abierto'] = false;
                                $_SESSION['turno_caja_entregada'] = $cajaFinal;
                                $estadoTurno = 'cerrado';
                                $cajaEntregada = $cajaFinal;
                                $mensajeTurno = 'Turno cerrado correctamente. Caja entregada: $' . number_format($cajaFinal, 2, ',', '.');
                            } else {
                                $mensajeTurno = 'No se pudo cerrar el turno. Verifique que siga abierto y que corresponda al usuario ingresado.';
                            }
                        } else {
                            $mensajeTurno = 'No se pudo preparar el cierre del turno.';
                        }
                } else {
                    $mensajeTurno = 'No hay un turno válido en esta sesión. No se cerró el turno.';
                }
            } else {
                $mensajeTurno = 'Usuario o contraseña incorrectos.';
            }
        } else {
            $mensajeTurno = 'Complete usuario, contraseña y el monto de caja entregada.';
        }
    }
}
// ===== FIN 3: PROCESAR APERTURA O CIERRE =====
?>

    <?php
    // ===== INICIO 4: CALCULAR RESUMEN DEL TURNO =====
    // Suma ventas, unidades y cantidad solo para el ID del turno actual.
    $totalVentas = 0.0;
    $productosVendidos = 0;
    $numeroVentas = 0;

    if ($turnoIdActual > 0) {
        $consultaResumen = mysqli_prepare(
            $conexion,
            'SELECT COALESCE(SUM(Total), 0) AS total_ventas, COUNT(*) AS numero_ventas
             FROM ventas WHERE ID_Turno = ?'
        );
        if ($consultaResumen) {
            mysqli_stmt_bind_param($consultaResumen, 'i', $turnoIdActual);
            mysqli_stmt_execute($consultaResumen);
            $resumen = mysqli_fetch_assoc(mysqli_stmt_get_result($consultaResumen));
            $totalVentas = (float) $resumen['total_ventas'];
            $numeroVentas = (int) $resumen['numero_ventas'];
            mysqli_stmt_close($consultaResumen);
        }

        $consultaProductos = mysqli_prepare(
            $conexion,
            'SELECT COALESCE(SUM(d.Cantidad), 0) AS productos_vendidos
             FROM detalleventas AS d
             INNER JOIN ventas AS v ON v.ID_Venta = d.ID_Venta
             WHERE v.ID_Turno = ?'
        );
        if ($consultaProductos) {
            mysqli_stmt_bind_param($consultaProductos, 'i', $turnoIdActual);
            mysqli_stmt_execute($consultaProductos);
            $resumenProductos = mysqli_fetch_assoc(mysqli_stmt_get_result($consultaProductos));
            $productosVendidos = (int) $resumenProductos['productos_vendidos'];
            mysqli_stmt_close($consultaProductos);
    }
    }
    // ===== FIN 4: CALCULAR RESUMEN DEL TURNO =====
    ?>

<!-------------------------------------- [ CONEXION MYSQL conexionbd.php y sesion.php ] -------------------------------------->

<!----------------------- [ ESTRUCTURA PRINCIPAL PARA QUE EL CODIGO FUNCIONE EN CASCADA] ----------------------->

<!-- [ Inicio ] -->
<!-- Inicio (En esta parte se encuenta el codigo de inicio para crear mi pagina Html) -->
<!DOCTYPE html>
<!-- ===== INICIO 5: PANTALLA DE APERTURA Y CIERRE ===== -->
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Turnos</title>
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
<!----------------------- [ ESTRUCTURA PRINCIPAL PARA QUE EL CODIGO FUNCIONE EN CASCADA] ----------------------->

<!---------------------------------- [ COMIENZO DEL LA ESTRUCTURA DEL CODIGO] ---------------------------------->

<!-- [ Body ] -->
    <!-- Body (En este apartado es donde la pagina comienza a dar vida, en base al codigo que implementemos) -->
<body>

<!------------------------------------------ [ ESTRUCTURA NUMERO 001] ------------------------------------------>

<div class="position-relative text-center py-3" style="background: #001f5b">
    
    <!-- Botón izquierda -->
    <a href="../maxikiosco.php">
        <button class="btn btn-primary position-absolute top-50 start-0 translate-middle-y ms-3" style="background: #ff0000; border: none;">
            ← Volver
        </button>
    </a>

    <!-- Título -->
    <h1 class="text-white m-0" style="background: #001f5b">Turno</h1>

</div>

<!------------------------------------------ [ ESTRUCTURA NUMERO 001] ------------------------------------------>

<!------------------------------------------ [ ESTRUCTURA NUMERO 002] ------------------------------------------>

<!-- [ TURNO ] -->
<div class="col">
    <div class="card" 
            style="
            background: #c1ccd2; 
            width:1200px; 
            margin:30px auto; 
            padding:30px; 
            border-radius:20px; 
            box-shadow:0 0 10px rgba(0,0,0,.2);"
            >
            <!-- [ RELOJ ] -->
                <div class="reloj-contenedor" 
                    style="
                    text-align: center;
                    background: rgba(0, 0, 0, 0.3);
                    padding: 30px;
                    border-radius: 15px;
                    box-shadow: 0 4px 8px rgba(0,0,0,0.3);"
                    >
                    <div id="fechaActual" class="fecha"
                    style="
                    font-size: 1.2rem;
                    margin-bottom: 10px;
                    letter-spacing: 2px;"
                    ></div>
                    <div id="relojActual" class="reloj"
                    style="
                    font-size: 3.5rem;
                    font-weight: bold;"                    
                    ></div>
                </div>
                <!-- RELOJ (Creamos un reloj, el cual este siempre en movimiento que no este estatico, este va a mostrar siempre Nombre del Dia, Fecha, Mes, Año, Hora, Minutos y Segundos) -->
                <script>
                    function actualizarReloj() {
                    const ahora = new Date();
                    
                    // Opciones para formatear la fecha
                    const opcionesFecha = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
                    const fechaFormateada = ahora.toLocaleDateString('es-ES', opcionesFecha);
                    
                    // Mostrar la fecha
                    document.getElementById('fechaActual').textContent = fechaFormateada;
                    
                    // Obtener y mostrar la hora en tiempo real
                    const horaFormateada = ahora.toLocaleTimeString('es-ES');
                    document.getElementById('relojActual').textContent = horaFormateada;
                    }

                    // Actualizar el reloj cada segundo (1000 milisegundos)
                    setInterval(actualizarReloj, 1000);
                    
                    // Ejecutar inmediatamente para que no haya retraso al cargar
                    actualizarReloj();
                </script>
                <!-- [ RELOJ ] -->
            <div class="card-body">
            <div class="text-center">
                <?php if ($mensajeTurno !== ''): ?>
                    <div class="alert alert-info text-start"><?= htmlspecialchars($mensajeTurno) ?></div>
                <?php endif; ?>

                <?php if ($estadoTurno === 'cerrado'): ?>
                    <!-- Turno cerrado: muestra el formulario para abrirlo con caja y tipo. -->
                    <h5 class="card-title" style="text-align: center">ABRIR TURNO</h5>
                    <p class="text-muted">Ingrese el usuario y contraseña del responsable, además de la caja recibida para abrir el turno.</p>
                    <form method="post" class="text-start mx-auto" style="max-width: 500px;">
                        <input type="hidden" name="accion" value="abrir_turno">
                        <input type="hidden" name="csrf" value="<?= htmlspecialchars(tokenCsrfMaxikiosco(), ENT_QUOTES, 'UTF-8') ?>">
                        <div class="mb-3">
                            <label class="form-label">Usuario</label>
                            <input type="text" name="usuario" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Contraseña</label>
                            <input type="password" name="contraseña" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Caja recibida</label>
                            <input type="number" step="0.01" min="0" name="caja_recibida" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="tipoTurno">Tipo de turno</label>
                            <select class="form-select" id="tipoTurno" name="tipo_turno" required>
                                <option value="">Seleccione el turno</option>
                                <?php foreach ($tiposTurno as $claveTipo => $nombreTipo): ?>
                                    <option value="<?= htmlspecialchars($claveTipo, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($nombreTipo, ENT_QUOTES, 'UTF-8') ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-success w-100">Abrir Turno</button>
                    </form>
                <?php else: ?>
                    <!-- Turno abierto: muestra responsable, tipo, caja inicial y formulario de cierre. -->
                    <h5 class="card-title" style="text-align: center">TURNOS ACTIVO</h5>
                                        <!--
                                                Explicación de la UI:
                                                - Si el turno está abierto mostramos quién lo abrió y la caja inicial.
                                                - El formulario de cierre pide: usuario, contraseña y caja entregada.
                                                - Al enviar el formulario, JavaScript intercepta el envío, muestra
                                                    el modal con el resumen del día y el valor ingresado en
                                                    "caja entregada". Si el operador confirma, el formulario
                                                    se envía realmente al servidor para procesar el cierre.
                                        -->
                                        <p class="text-muted">Turno <?= htmlspecialchars($tiposTurno[$tipoTurnoActual] ?? 'Sin especificar', ENT_QUOTES, 'UTF-8') ?> abierto por <?= htmlspecialchars($_SESSION['turno_usuario'] ?? 'usuario') ?><?php if ($turnoIdActual > 0): ?> · Turno #<?= $turnoIdActual ?><?php endif; ?>.</p>
                                        <p class="fw-bold">Caja inicial recibida: $<?= number_format($cajaInicial, 2, ',', '.') ?></p>
                    <form id="formCerrarTurno" method="post" class="text-start mx-auto" style="max-width: 500px;">
                        <input type="hidden" name="accion" value="cerrar_turno">
                        <input type="hidden" name="csrf" value="<?= htmlspecialchars(tokenCsrfMaxikiosco(), ENT_QUOTES, 'UTF-8') ?>">
                        <div class="mb-3">
                            <label class="form-label">Usuario</label>
                            <input type="text" name="usuario" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Contraseña</label>
                            <input type="password" name="contraseña" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Caja entregada</label>
                            <input id="inputCajaEntregada" type="number" step="0.01" min="0" name="caja_entregada" class="form-control" required>
                        </div>
                        <button type="submit" class="btn btn-danger w-100">Cerrar Turno</button>
                    </form>

                    <!-- Modal resumen cierre de turno -->
                    <!-- El resumen calculado por PHP se confirma antes de enviar el formulario de cierre. -->
                    <div class="modal fade" id="modalResumenCierre" tabindex="-1" aria-labelledby="modalResumenCierreLabel" aria-hidden="true">
                        <div class="modal-dialog modal-lg modal-dialog-centered">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title" id="modalResumenCierreLabel">Resumen del turno <?= htmlspecialchars($tiposTurno[$tipoTurnoActual] ?? 'Sin especificar', ENT_QUOTES, 'UTF-8') ?> #<?= $turnoIdActual ?></h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                                </div>
                                <div class="modal-body">
                                    <div class="row g-3">
                                        <div class="col-6 col-md-4">
                                            <div class="stat-card p-3 rounded-4" style="border-left:5px solid #ff8c00; background:white;">
                                                <div class="fw-bold fs-4" id="modal_totalVentas">$<?= number_format($totalVentas,2,',','.') ?></div>
                                                <div class="text-muted small">Total de Ventas</div>
                                            </div>
                                        </div>
                                        <div class="col-6 col-md-4">
                                            <div class="stat-card p-3 rounded-4" style="border-left:5px solid #ff8c00; background:white;">
                                                <div class="fw-bold fs-4" id="modal_productosVendidos"><?= $productosVendidos ?></div>
                                                <div class="text-muted small">Productos Vendidos</div>
                                            </div>
                                        </div>
                                        <div class="col-6 col-md-4">
                                            <div class="stat-card p-3 rounded-4" style="border-left:5px solid #ff8c00; background:white;">
                                                <div class="fw-bold fs-4" id="modal_numeroVentas"><?= $numeroVentas ?></div>
                                                <div class="text-muted small">Numero de Ventas</div>
                                            </div>
                                        </div>
                                    </div>
                                    <hr>
                                    <p class="mt-3">Caja entregada (ingresada): <span id="modal_cajaEntregada">$0.00</span></p>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                                    <button type="button" id="confirmCerrarTurno" class="btn btn-danger">Confirmar y Cerrar Turno</button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <script>
                        document.addEventListener('DOMContentLoaded', function () {
                            var formCerrar = document.getElementById('formCerrarTurno');
                            var modalEl = document.getElementById('modalResumenCierre');
                            var modal = new bootstrap.Modal(modalEl);
                            var modalCaja = document.getElementById('modal_cajaEntregada');
                            var inputCaja = document.getElementById('inputCajaEntregada');

                            formCerrar.addEventListener('submit', function (e) {
                                e.preventDefault();
                                var caja = parseFloat(inputCaja.value) || 0;
                                modalCaja.textContent = '$' + caja.toFixed(2).replace('.', ',');
                                modal.show();
                            });

                            document.getElementById('confirmCerrarTurno').addEventListener('click', function () {
                                // Enviar el formulario realmente
                                formCerrar.submit();
                            });
                        });
                    </script>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<!-- ===== FIN 5: PANTALLA DE APERTURA Y CIERRE ===== -->

<!------------------------------------------ [ ESTRUCTURA NUMERO 002] ------------------------------------------>

<!------------------------------------------ [ ESTRUCTURA NUMERO 003] ------------------------------------------>

<!------------------------------------------ [ ESTRUCTURA NUMERO 003] ------------------------------------------>

<!------------------------------------------ [ ESTRUCTURA NUMERO 003] ------------------------------------------>

<!------------------------------------------ [ ESTRUCTURA NUMERO 000] ------------------------------------------>

<!-- [ Footer ] -->
    <!-- Footer (Es algo mas que nada estetico, no cumple ninguna funcion, va al final de la pagina) -->

<footer style="background: #001f5b; color:white; text-align:center; padding:15px; position: fixed; bottom: 0; left: 0; right: 0; width: 100%;">
    © 2026 NexByte - Todos los derechos reservados
</footer>

<!------------------------------------------ [ ESTRUCTURA NUMERO 000] ------------------------------------------>

<!-- [ Bootstrap CSS ] -->
    <!-- Bootstrap CSS (IMPORTANTE para carousel, modal, etc) -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
    <!-- [ Bootstrap CSS ] -->
</body>
<!-- [ Body ] -->

<!----------------------------------- [ CIERRE DEL LA ESTRUCTURA DEL CODIGO] ----------------------------------->

<!-- [ Fin ] -->
    <!-- Fin (Asi termina el codigo Html) -->
</html>
<!-- [ Fin ] -->