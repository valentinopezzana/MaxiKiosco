<!----------------------- [ ESTRUCTURA PRINCIPAL PARA QUE EL CODIGO FUNCIONE EN CASCADA ] ----------------------->

<!-------------------------------------- [ CONEXION MYSQL conexionbd.php ] -------------------------------------->

<?php
    // ===== INICIO 1: ACCESO Y PREPARACION DE FECHAS =====
    // Configura hora argentina, comprueba permiso y asegura que la columna TipoTurno exista.
    date_default_timezone_set('America/Argentina/Buenos_Aires');
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    require_once __DIR__ . '/../config/sesion.php';
    require_once __DIR__ . '/../config/conexionbd.php';
    require_once __DIR__ . '/../config/permisos.php';
    require_once __DIR__ . '/../config/turnos.php';
    exigirModuloMaxikiosco($conexion, 'tiendaantigua');
    asegurarColumnaTipoTurno($conexion);

    if (empty($_SESSION['usuario_id'])) {
        header('Location: ../maxikiosco.php');
        exit;
    }

    // ===== FIN 1: ACCESO Y PREPARACION DE FECHAS =====

    // ===== INICIO 2: VALIDAR FILTROS =====
    // Acepta solo períodos, fechas y tipos de turno previstos; valores inválidos vuelven a los predeterminados.
    $periodosPermitidos = ['dia', 'semana', 'mes', 'anio'];
    $periodo = $_GET['periodo'] ?? 'dia';
    if (!is_string($periodo) || !in_array($periodo, $periodosPermitidos, true)) {
        $periodo = 'dia';
    }

    $fechaEntrada = $_GET['fecha'] ?? date('Y-m-d');
    $fechaSeleccionada = is_string($fechaEntrada)
        ? DateTimeImmutable::createFromFormat('!Y-m-d', $fechaEntrada)
        : false;
    if (!$fechaSeleccionada || $fechaSeleccionada->format('Y-m-d') !== $fechaEntrada) {
        $fechaSeleccionada = new DateTimeImmutable('today');
    }

    $tiposTurno = catalogoTiposTurno();
    $opcionesTipoTurno = ['todos' => 'Todos'] + $tiposTurno + ['sin_especificar' => 'Sin especificar'];
    $filtroTipoTurno = $_GET['tipo_turno'] ?? 'todos';
    if (!is_string($filtroTipoTurno) || !array_key_exists($filtroTipoTurno, $opcionesTipoTurno)) {
        $filtroTipoTurno = 'todos';
    }

    $condicionTipoTurno = '';
    if (isset($tiposTurno[$filtroTipoTurno])) {
        $condicionTipoTurno = " AND filtro_t.TipoTurno = '{$filtroTipoTurno}'";
    } elseif ($filtroTipoTurno === 'sin_especificar') {
        $condicionTipoTurno = " AND (filtro_t.ID_Turno IS NULL OR filtro_t.TipoTurno IS NULL OR filtro_t.TipoTurno NOT IN ('manana', 'tarde', 'noche'))";
    }

    // ===== FIN 2: VALIDAR FILTROS =====

    // ===== INICIO 3: CALCULAR RANGO DE FECHAS =====
    // Cada opción produce inicio incluido y fin excluido; por ejemplo, el año va del 1 de enero al siguiente.
    switch ($periodo) {
        case 'dia':
            $inicioPeriodo = $fechaSeleccionada->setTime(0, 0);
            $finPeriodo = $inicioPeriodo->modify('+1 day');
            $etiquetaPeriodo = 'Día';
            break;
        case 'semana':
            $inicioPeriodo = $fechaSeleccionada->modify('monday this week')->setTime(0, 0);
            $finPeriodo = $inicioPeriodo->modify('+1 week');
            $etiquetaPeriodo = 'Semana';
            break;
        case 'anio':
            $inicioPeriodo = $fechaSeleccionada->setDate((int) $fechaSeleccionada->format('Y'), 1, 1)->setTime(0, 0);
            $finPeriodo = $inicioPeriodo->modify('+1 year');
            $etiquetaPeriodo = 'Año';
            break;
        default:
            $inicioPeriodo = $fechaSeleccionada->modify('first day of this month')->setTime(0, 0);
            $finPeriodo = $inicioPeriodo->modify('+1 month');
            $etiquetaPeriodo = 'Mes';
    }

    $inicioSql = $inicioPeriodo->format('Y-m-d H:i:s');
    $finSql = $finPeriodo->format('Y-m-d H:i:s');
    $rangoPeriodo = $inicioPeriodo->format('d/m/Y') . ' - ' . $finPeriodo->modify('-1 second')->format('d/m/Y');

    // ===== FIN 3: CALCULAR RANGO DE FECHAS =====

    // ===== INICIO 4: CONSULTAR Y AGRUPAR VENTAS =====
    // Une ventas con detalles, productos y turnos; luego agrupa varias filas de productos bajo una venta.
    $consultaVentas = $conexion->prepare(
        'SELECT v.ID_Venta, v.Fecha, v.Total, v.MetodoPago,
                d.ID_Producto, d.Cantidad, d.SubTotal, p.Nombre AS Producto
         FROM ventas AS v
         LEFT JOIN detalleventas AS d ON d.ID_Venta = v.ID_Venta
         LEFT JOIN productos AS p ON p.ID_Producto = d.ID_Producto
            LEFT JOIN turnos AS filtro_t ON filtro_t.ID_Turno = v.ID_Turno
         WHERE v.Fecha >= ? AND v.Fecha < ?' . $condicionTipoTurno . '
         ORDER BY v.Fecha DESC, v.ID_Venta DESC, p.Nombre ASC'
    );
        $consultaVentas->bind_param('ss', $inicioSql, $finSql);
    $consultaVentas->execute();
    $filasVentas = $consultaVentas->get_result()->fetch_all(MYSQLI_ASSOC);

    $ventas = [];
    $productosVendidos = 0;
    foreach ($filasVentas as $fila) {
        $idVenta = (int) $fila['ID_Venta'];
        if (!isset($ventas[$idVenta])) {
            $ventas[$idVenta] = [
                'Fecha' => $fila['Fecha'],
                'Total' => $fila['Total'],
                'MetodoPago' => $fila['MetodoPago'],
                'productos' => [],
            ];
        }

        if ($fila['ID_Producto'] !== null) {
            $ventas[$idVenta]['productos'][] = $fila;
            $productosVendidos += (int) $fila['Cantidad'];
        }
    }

    $importeTotal = array_sum(array_column($ventas, 'Total'));
    function escaparTiendaAntigua($valor): string
    {
        return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
    }

    function dineroTiendaAntigua($valor): string
    {
        return '$' . number_format((float) $valor, 2, ',', '.');
    }
    // ===== FIN 4: CONSULTAR Y AGRUPAR VENTAS =====
?>

<!-------------------------------------- [ CONEXION MYSQL conexionbd.php ] -------------------------------------->

<!-- [ Inicio ] -->
<!-- Inicio (En esta parte se encuenta el codigo de inicio para crear mi pagina Html) -->
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tienda Antigua</title>
<!-- [ Inicio ] -->

<!-- [ Extensiones ] -->
<!-- Extensiones (Son mejoras visuales para hacer la pagina mas llamativa) --> 

            <!-- [ Bootstrap CSS ] -->
                <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
            <!-- [ Bootstrap CSS ] -->

            <style>
                body { background: #f4f6f7; color: #172b3a; }
                .ventas-main { width: min(1200px, calc(100% - 32px)); margin: 28px auto 40px; }
                .resumen-ventas { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px; margin-bottom: 24px; }
                .resumen-ventas > div { padding: 16px 18px; border: 1px solid #dce3e7; border-radius: 6px; background: #fff; }
                .resumen-ventas span { display: block; color: #64727c; font-size: .9rem; }
                .resumen-ventas strong { display: block; margin-top: 4px; font-size: 1.35rem; }
                .tabla-ventas { overflow-x: auto; border: 1px solid #dce3e7; border-radius: 6px; background: #fff; }
                .tabla-ventas table { min-width: 760px; margin: 0; }
                .tabla-ventas th { background: #edf2f4; color: #43525d; white-space: nowrap; }
                .tabla-ventas td { vertical-align: middle; }
                @media (max-width: 650px) {
                    .resumen-ventas { grid-template-columns: 1fr; }
                    .ventas-header { padding: 18px 110px !important; }
                    .ventas-header h1 { font-size: 1.35rem; }
                }
            </style>
            <!-- CSS para el color principal del fondo -->
                <style>
                    body {
                        background-color: #dce3e7;
                    }
                </style>
            <!-- [ Estilos CSS ] -->
                <!-- Estilos CSS (Esta forma seria para tener los estilos por separado en otra pagina si abrumar el proyecto) -->
                    <link rel="stylesheet" href="../styles.css">
            <!-- [ Estilos CSS ] -->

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
            <h1 class="text-white m-0" style="background: #001f5b">Tienda Antigua</h1>

</div>

<!------------------------------------------ [ ESTRUCTURA NUMERO 001 ] ------------------------------------------>

<!-- ===== INICIO 5: FILTROS, RESUMEN Y DETALLE DE VENTAS ===== -->
<main class="ventas-main">
    <div class="mb-4">
        <h2 class="h4 mb-1">Ventas del período seleccionado</h2>
        <p class="text-secondary mb-0"><?= escaparTiendaAntigua($etiquetaPeriodo) ?>: <?= escaparTiendaAntigua($rangoPeriodo) ?> · Turno: <?= escaparTiendaAntigua($opcionesTipoTurno[$filtroTipoTurno]) ?></p>
    </div>

    <form class="row g-2 align-items-end mb-4" method="get" action="<?= escaparTiendaAntigua($_SERVER['PHP_SELF']) ?>">
        <div class="col-12 col-sm-4 col-md-3">
            <label class="form-label" for="periodoVentas">Período</label>
            <select class="form-select" id="periodoVentas" name="periodo">
                <option value="dia" <?= $periodo === 'dia' ? 'selected' : '' ?>>Día</option>
                <option value="semana" <?= $periodo === 'semana' ? 'selected' : '' ?>>Semana</option>
                <option value="mes" <?= $periodo === 'mes' ? 'selected' : '' ?>>Mes</option>
                <option value="anio" <?= $periodo === 'anio' ? 'selected' : '' ?>>Año</option>
            </select>
        </div>
        <div class="col-12 col-sm-5 col-md-3">
            <label class="form-label" for="fechaVentas">Fecha de referencia</label>
            <input class="form-control" type="date" id="fechaVentas" name="fecha" value="<?= escaparTiendaAntigua($fechaSeleccionada->format('Y-m-d')) ?>" required>
        </div>
        <div class="col-12 col-sm-5 col-md-3">
            <label class="form-label" for="tipoTurnoVentas">Tipo de turno</label>
            <select class="form-select" id="tipoTurnoVentas" name="tipo_turno">
                <?php foreach ($opcionesTipoTurno as $valorTipo => $nombreTipo): ?>
                    <option value="<?= escaparTiendaAntigua($valorTipo) ?>" <?= $filtroTipoTurno === $valorTipo ? 'selected' : '' ?>><?= escaparTiendaAntigua($nombreTipo) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-12 col-sm-auto">
            <button class="btn btn-primary" type="submit">Filtrar ventas</button>
        </div>
    </form>

    <section class="resumen-ventas" aria-label="Resumen de ventas del período seleccionado">
        <div><span>Cantidad de ventas</span><strong><?= count($ventas) ?></strong></div>
        <div><span>Productos vendidos</span><strong><?= number_format($productosVendidos, 0, ',', '.') ?></strong></div>
        <div><span>Importe total</span><strong><?= escaparTiendaAntigua(dineroTiendaAntigua($importeTotal)) ?></strong></div>
    </section>

    <div class="tabla-ventas">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>Venta</th>
                    <th>Fecha y hora</th>
                    <th>Forma de pago</th>
                    <th>Productos vendidos</th>
                    <th>Importe</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$ventas): ?>
                    <tr><td colspan="5" class="text-center text-secondary py-4">No hay ventas registradas en este período.</td></tr>
                <?php else: ?>
                    <?php foreach ($ventas as $idVenta => $venta): ?>
                        <tr>
                            <td>#<?= (int) $idVenta ?></td>
                            <td><?= date('d/m/Y H:i', strtotime($venta['Fecha'])) ?></td>
                            <td><?= escaparTiendaAntigua($venta['MetodoPago'] ?: 'No registrado') ?></td>
                            <td>
                                <ul class="list-unstyled mb-0">
                                    <?php foreach ($venta['productos'] as $producto): ?>
                                        <li>
                                            <?= (int) $producto['Cantidad'] ?> ×
                                            <?= escaparTiendaAntigua($producto['Producto'] ?? ('Producto #' . $producto['ID_Producto'])) ?>
                                            <span class="text-secondary">(<?= escaparTiendaAntigua(dineroTiendaAntigua($producto['SubTotal'])) ?>)</span>
                                        </li>
                                    <?php endforeach; ?>
                                    <?php if (!$venta['productos']): ?>
                                        <li class="text-secondary">Sin productos detallados</li>
                                    <?php endif; ?>
                                </ul>
                            </td>
                            <td class="fw-bold"><?= escaparTiendaAntigua(dineroTiendaAntigua($venta['Total'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</main>
<!-- ===== FIN 5: FILTROS, RESUMEN Y DETALLE DE VENTAS ===== -->

<!------------------------------------------ [ ESTRUCTURA NUMERO 003 ] ------------------------------------------>

<!------------------------------------------ [ ESTRUCTURA NUMERO 003 ] ------------------------------------------>

<!------------------------------------------ [ ESTRUCTURA NUMERO 004 ] ------------------------------------------>
 
<!------------------------------------------ [ ESTRUCTURA NUMERO 004 ] ------------------------------------------>

<!------------------------------------------ [ ESTRUCTURA NUMERO 000 ] ------------------------------------------>

<!-- [ Footer ] -->
    <!-- Footer (Es algo mas que nada estetico, no cumple ninguna funcion, va al final de la pagina) -->

<footer style="background: #001f5b; color:white; text-align:center; padding:15px; position: fixed; bottom: 0; left: 0; right: 0; width: 100%;">
    © 2026 NexByte - Todos los derechos reservados
</footer>
<!-- [ Footer ] -->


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