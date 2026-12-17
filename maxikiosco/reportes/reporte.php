<!----------------------- [ ESTRUCTURA PRINCIPAL PARA QUE EL CODIGO FUNCIONE EN CASCADA ] ----------------------->

<!-------------------------------------- [ CONEXION MYSQL conexionbd.php y sesion.php ] -------------------------------------->
<?php
// El equipo y MySQL usan hora argentina; así el valor predeterminado no salta al día siguiente.
date_default_timezone_set('America/Argentina/Buenos_Aires');

// PARTE 1: CONEXION Y CONTROL DE ACCESO
// La sesión aporta el ID del usuario y la conexión permite consultar MySQL.
require_once __DIR__ . '/../config/sesion.php';
require_once __DIR__ . '/../config/conexionbd.php';
require_once __DIR__ . '/../config/permisos.php';
require_once __DIR__ . '/../config/turnos.php';
exigirModuloMaxikiosco($conexion, 'reportes');

// Solo los usuarios que iniciaron sesión pueden consultar información del negocio.
if (empty($_SESSION['usuario_id'])) {
	header('Location: ../maxikiosco.php?mensaje=' . urlencode('Inicia sesión para ver los reportes.'));
	exit;
}

// Hace que los errores de mysqli puedan capturarse como excepciones de PHP.
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
asegurarColumnaTipoTurno($conexion);
// FIN PARTE 1: conexión y control de acceso.

// PARTE 2: FUNCIONES DE PRESENTACION
// Escapa texto antes de insertarlo en HTML para que no se interprete como código.
function escaparReporte($valor): string
{
	return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
}

// Convierte un importe numérico al formato de moneda usado en Argentina.
function dineroReporte($valor): string
{
	return '$' . number_format((float) $valor, 2, ',', '.');
}
// FIN PARTE 2: funciones de presentación.

// PARTE 3: VALIDACION DEL FILTRO
// El período y la fecha llegan por GET desde el formulario de filtros.
$periodosPermitidos = ['dia', 'semana', 'mes', 'anio'];
$periodo = $_GET['periodo'] ?? 'mes';
if (!in_array($periodo, $periodosPermitidos, true)) {
	$periodo = 'mes';
}

// El filtro se valida contra opciones fijas antes de formar las condiciones SQL.
$tiposTurno = catalogoTiposTurno();
$opcionesTipoTurno = ['todos' => 'Todos'] + $tiposTurno + ['sin_especificar' => 'Sin especificar'];
$filtroTipoTurno = $_GET['tipo_turno'] ?? 'todos';
if (!is_string($filtroTipoTurno) || !array_key_exists($filtroTipoTurno, $opcionesTipoTurno)) {
	$filtroTipoTurno = 'todos';
}

// Solo se interpolan claves de la lista fija anterior, nunca SQL enviado por GET.
$condicionVentasTurno = '';
$condicionTurnos = '';
if (isset($tiposTurno[$filtroTipoTurno])) {
	$condicionVentasTurno = " AND EXISTS (
		SELECT 1 FROM turnos AS filtro_t
		WHERE filtro_t.ID_Turno = v.ID_Turno AND filtro_t.TipoTurno = '{$filtroTipoTurno}'
	)";
	$condicionTurnos = " AND t.TipoTurno = '{$filtroTipoTurno}'";
} elseif ($filtroTipoTurno === 'sin_especificar') {
	$condicionVentasTurno = " AND NOT EXISTS (
		SELECT 1 FROM turnos AS filtro_t
		WHERE filtro_t.ID_Turno = v.ID_Turno AND filtro_t.TipoTurno IN ('manana', 'tarde', 'noche')
	)";
	$condicionTurnos = " AND (t.TipoTurno IS NULL OR t.TipoTurno NOT IN ('manana', 'tarde', 'noche'))";
}

// Interpreta la fecha como año-mes-día. Si el usuario envió algo inválido,
// se usa la fecha actual para evitar errores en las consultas.
$fechaEntrada = $_GET['fecha'] ?? date('Y-m-d');
$fechaSeleccionada = DateTimeImmutable::createFromFormat('!Y-m-d', $fechaEntrada);
if (!$fechaSeleccionada || $fechaSeleccionada->format('Y-m-d') !== $fechaEntrada) {
	$fechaSeleccionada = new DateTimeImmutable('today');
}
// FIN PARTE 3: validación de filtros.

// PARTE 4: CALCULO DEL INTERVALO
// Cada filtro produce un inicio incluido y un fin excluido: [inicio, fin).
// Por ejemplo, un día incluye desde las 00:00 hasta antes de las 00:00 del día siguiente.
switch ($periodo) {
	case 'dia':
		$inicio = $fechaSeleccionada->setTime(0, 0);
		$fin = $inicio->modify('+1 day');
		$etiquetaPeriodo = 'Día';
		break;
	case 'semana':
		$inicio = $fechaSeleccionada->modify('monday this week')->setTime(0, 0);
		$fin = $inicio->modify('+1 week');
		$etiquetaPeriodo = 'Semana';
		break;
	case 'anio':
		$inicio = $fechaSeleccionada->setDate((int) $fechaSeleccionada->format('Y'), 1, 1)->setTime(0, 0);
		$fin = $inicio->modify('+1 year');
		$etiquetaPeriodo = 'Año';
		break;
	default:
		$inicio = $fechaSeleccionada->modify('first day of this month')->setTime(0, 0);
		$fin = $inicio->modify('+1 month');
		$etiquetaPeriodo = 'Mes';
}

// MySQL recibe los límites en formato DATETIME para comparar con ventas.Fecha.
$inicioSql = $inicio->format('Y-m-d H:i:s');
$finSql = $fin->format('Y-m-d H:i:s');
// FIN PARTE 4: cálculo del intervalo.

// PARTE 5: INDICADORES GENERALES
// Esta consulta calcula cuántas ventas hubo, cuánto se vendió y cuánto sumaron los recargos.
// Los signos ? son parámetros; bind_param agrega los límites sin concatenarlos al SQL.
$consultaResumen = $conexion->prepare(
	'SELECT COUNT(*) AS cantidad_ventas,
			COALESCE(SUM(Total), 0) AS total_vendido,
			COALESCE(SUM(Recargo), 0) AS total_recargos
	 FROM ventas AS v
	 WHERE v.Fecha >= ? AND v.Fecha < ?' . $condicionVentasTurno
);
$consultaResumen->bind_param('ss', $inicioSql, $finSql);
$consultaResumen->execute();
$resumen = $consultaResumen->get_result()->fetch_assoc();

// La cantidad de unidades está en detalleventas, que contiene una fila por producto vendido.
// El JOIN conecta cada detalle con su venta para aplicar el mismo período.
$consultaUnidades = $conexion->prepare(
	'SELECT COALESCE(SUM(d.Cantidad), 0) AS unidades
	 FROM detalleventas AS d
	 INNER JOIN ventas AS v ON v.ID_Venta = d.ID_Venta
	 WHERE v.Fecha >= ? AND v.Fecha < ?' . $condicionVentasTurno
);
$consultaUnidades->bind_param('ss', $inicioSql, $finSql);
$consultaUnidades->execute();
$unidadesVendidas = (int) $consultaUnidades->get_result()->fetch_assoc()['unidades'];

$cantidadVentas = (int) $resumen['cantidad_ventas'];
$totalVendido = (float) $resumen['total_vendido'];
$totalRecargos = (float) $resumen['total_recargos'];
// Evita dividir por cero cuando el período todavía no tiene ventas.
$promedioVenta = $cantidadVentas > 0 ? $totalVendido / $cantidadVentas : 0;
// FIN PARTE 5: indicadores generales.

// PARTE 6: ESTRUCTURA DE DATOS PARA EL GRAFICO
// Se preparan las etiquetas y valores en el mismo orden que espera Chart.js.
// Día: una barra por hora; semana/mes: una barra por fecha; año: una barra por mes.
$ventasPorMes = [];
if ($periodo === 'dia') {
	$columnaTramo = 'HOUR(v.Fecha)';
	$etiquetasGrafico = array_map(static fn($hora) => str_pad((string) $hora, 2, '0', STR_PAD_LEFT) . ':00', range(0, 23));
	$indicesGrafico = array_fill(0, 24, 0.0);
	$mapaTramos = array_fill_keys(range(0, 23), true);
} elseif ($periodo === 'anio') {
	$columnaTramo = 'MONTH(v.Fecha)';
	$etiquetasGrafico = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];
	$indicesGrafico = array_fill(0, 12, 0.0);
	$ventasPorMes = array_fill(0, 12, 0);
	$mapaTramos = array_fill_keys(range(1, 12), true);
} else {
	// Crea un espacio para cada fecha del período, incluso cuando ese día no tuvo ventas.
	$columnaTramo = 'DATE(v.Fecha)';
	$etiquetasGrafico = [];
	$indicesGrafico = [];
	$mapaTramos = [];
	for ($fechaTramo = $inicio; $fechaTramo < $fin; $fechaTramo = $fechaTramo->modify('+1 day')) {
		$claveTramo = $fechaTramo->format('Y-m-d');
		$mapaTramos[$claveTramo] = count($etiquetasGrafico);
		$etiquetasGrafico[] = $fechaTramo->format('d/m');
		$indicesGrafico[] = 0.0;
	}
}

// La expresión de agrupación proviene de las opciones fijas anteriores, no del usuario.
// La consulta devuelve únicamente los tramos que tienen ventas.
$consultaGrafico = $conexion->prepare(
	"SELECT {$columnaTramo} AS tramo, COALESCE(SUM(v.Total), 0) AS total, COUNT(*) AS cantidad_ventas
	 FROM ventas AS v
	 WHERE v.Fecha >= ? AND v.Fecha < ? {$condicionVentasTurno}
	 GROUP BY tramo
	 ORDER BY tramo"
);
$consultaGrafico->bind_param('ss', $inicioSql, $finSql);
$consultaGrafico->execute();
$filasGrafico = $consultaGrafico->get_result()->fetch_all(MYSQLI_ASSOC);

// Coloca cada total en su posición. Los tramos sin ventas conservan el cero inicial.
foreach ($filasGrafico as $filaGrafico) {
	$claveTramo = $periodo === 'dia'
		? (int) $filaGrafico['tramo']
		: ($periodo === 'anio' ? (int) $filaGrafico['tramo'] : (string) $filaGrafico['tramo']);

	if (isset($mapaTramos[$claveTramo])) {
		$indice = $periodo === 'dia' ? $claveTramo : ($periodo === 'anio' ? $claveTramo - 1 : $mapaTramos[$claveTramo]);
		$indicesGrafico[$indice] = (float) $filaGrafico['total'];
		if ($periodo === 'anio') {
			$ventasPorMes[$indice] = (int) $filaGrafico['cantidad_ventas'];
		}
	}
}
// FIN PARTE 6: datos del gráfico.

// PARTE 7: REPORTE DE TURNOS
// Para cada turno se calculan sus ventas, importe y unidades:
// - El usuario de la venta debe coincidir con el usuario del turno.
// - La venta debe ocurrir entre la apertura y el cierre; NOW() representa un turno aún abierto.
// - También se aplican los límites del período elegido arriba.
// Se limita la lista a 100 turnos y se ordena desde el más reciente.
$consultaTurnos = $conexion->prepare(
	"SELECT t.ID_Turno, t.Usuario, t.TipoTurno, t.FechaApertura, t.FechaCierre, t.Estado,
			t.CajaInicial, t.CajaEntregada,
			COALESCE(ventas_turno.cantidad_ventas, 0) AS cantidad_ventas,
			COALESCE(ventas_turno.total_vendido, 0) AS total_vendido,
			COALESCE(productos_turno.unidades_vendidas, 0) AS unidades_vendidas
	 FROM turnos AS t
	 LEFT JOIN (
		 SELECT v.ID_Turno, COUNT(*) AS cantidad_ventas, SUM(v.Total) AS total_vendido
		 FROM ventas AS v
		 WHERE v.Fecha >= ? AND v.Fecha < ? {$condicionVentasTurno}
		 GROUP BY v.ID_Turno
	 ) AS ventas_turno ON ventas_turno.ID_Turno = t.ID_Turno
	 LEFT JOIN (
		 SELECT v.ID_Turno, SUM(d.Cantidad) AS unidades_vendidas
		 FROM ventas AS v
		 INNER JOIN detalleventas AS d ON d.ID_Venta = v.ID_Venta
		 WHERE v.Fecha >= ? AND v.Fecha < ? {$condicionVentasTurno}
		 GROUP BY v.ID_Turno
	 ) AS productos_turno ON productos_turno.ID_Turno = t.ID_Turno
	 WHERE t.FechaApertura >= ? AND t.FechaApertura < ? {$condicionTurnos}
	 ORDER BY t.FechaApertura DESC
	 LIMIT 100"
);
// Cada conjunto se agrupa una vez por turno, evitando volver a consultar las ventas por cada fila.
$consultaTurnos->bind_param(
	'ssssss',
	$inicioSql,
	$finSql,
	$inicioSql,
	$finSql,
	$inicioSql,
	$finSql
);
$consultaTurnos->execute();
$turnos = $consultaTurnos->get_result()->fetch_all(MYSQLI_ASSOC);
// FIN PARTE 7: reporte de turnos.

// PARTE 8: PRODUCTOS DESTACADOS
// Suma unidades y subtotales por producto dentro del período.
// Ordena por cantidad vendida y luego por importe; LIMIT 10 deja los diez primeros.
$consultaDestacados = $conexion->prepare(
	'SELECT p.ID_Producto, p.Nombre, p.Marca,
			SUM(d.Cantidad) AS unidades_vendidas,
			SUM(d.SubTotal) AS importe_vendido
	 FROM detalleventas AS d
	 INNER JOIN ventas AS v ON v.ID_Venta = d.ID_Venta
	 INNER JOIN productos AS p ON p.ID_Producto = d.ID_Producto
	 WHERE v.Fecha >= ? AND v.Fecha < ? ' . $condicionVentasTurno . '
	 GROUP BY p.ID_Producto, p.Nombre, p.Marca
	 ORDER BY unidades_vendidas DESC, importe_vendido DESC
	 LIMIT 10'
);
$consultaDestacados->bind_param('ss', $inicioSql, $finSql);
$consultaDestacados->execute();
$productosDestacados = $consultaDestacados->get_result()->fetch_all(MYSQLI_ASSOC);

// Texto legible que muestra el intervalo que se está consultando.
$nombrePeriodo = $inicio->format('d/m/Y') . ' - ' . $fin->modify('-1 second')->format('d/m/Y');
// FIN PARTE 8: productos destacados y nombre del intervalo.
?>

<!-------------------------------------- [ CONEXION MYSQL conexionbd.php y sesion.php ] -------------------------------------->
<!-- [ Inicio ] -->
    <!-- Inicio (En esta parte se encuenta el codigo de inicio para crear mi pagina Html) -->

<!-- PARTE 9: DOCUMENTO HTML Y ESTILOS -->
<!DOCTYPE html>
<html lang="es">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Reportes | MaxiKiosco</title>
<!-- [ Inicio ] -->

<!-- [ Extensiones ] -->
    <!-- Extensiones (Son mejoras visuales para hacer la pagina mas llamativa) --> 
	 
	<!-- [ Bootstrap CSS ] -->
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
	<style>
		/* Variables de color para mantener una paleta consistente en la pantalla. */
		:root {
			--report-ink: #172b3a;
			--report-muted: #64727c;
			--report-navy: #001f5b;
			--report-cyan: #30c6c5;
			--report-red: #e7463a;
			--report-line: #dce3e7;
			--report-paper: #f4f6f7;
		}

		/* Fondo, encabezado y contenedor que centra el contenido del reporte. */
		body { margin: 0; background: var(--report-paper); color: var(--report-ink); }
		.report-header { background: var(--report-navy); color: #fff; }
		.report-header__inner, .report-main { width: min(1240px, calc(100% - 32px)); margin: 0 auto; }
		.report-header__inner { min-height: 82px; display: flex; align-items: center; justify-content: space-between; gap: 20px; }
		.report-header h1 { margin: 0; font-size: 1.55rem; }
		.report-header p { margin: 4px 0 0; color: #c9d6e6; font-size: .9rem; }
		.report-main { padding: 28px 0 48px; }
		/* Separación entre secciones y disposición de los títulos. */
		.report-section { margin-top: 24px; padding: 22px 0; border-top: 1px solid var(--report-line); }
		.section-heading { display: flex; align-items: end; justify-content: space-between; gap: 16px; margin-bottom: 16px; }
		.section-heading h2 { margin: 0; font-size: 1.22rem; }
		.section-heading p { margin: 5px 0 0; color: var(--report-muted); font-size: .9rem; }
		/* Barra de filtros y selector segmentado de período. */
		.filter-bar { display: flex; align-items: end; flex-wrap: wrap; gap: 16px; padding: 18px; border: 1px solid var(--report-line); border-radius: 6px; background: #fff; }
		.filter-bar label { display: grid; gap: 6px; color: var(--report-muted); font-size: .82rem; font-weight: 700; }
		.filter-bar .form-control { min-width: 180px; }
		.period-options { display: flex; padding: 3px; border: 1px solid var(--report-line); border-radius: 5px; background: #f3f6f7; }
		.period-options input { position: absolute; opacity: 0; pointer-events: none; }
		.period-options label { padding: 8px 12px; border-radius: 3px; color: var(--report-muted); cursor: pointer; }
		.period-options input:checked + label { background: var(--report-navy); color: #fff; }
		.period-options input:focus-visible + label { outline: 2px solid var(--report-cyan); }
		/* Indicadores de resumen, gráfico y tablas con desplazamiento horizontal. */
		.metrics { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); border: 1px solid var(--report-line); border-radius: 6px; background: #fff; }
		.metric { min-width: 0; padding: 18px 20px; border-right: 1px solid var(--report-line); }
		.metric:last-child { border-right: 0; }
		.metric span { display: block; color: var(--report-muted); font-size: .84rem; }
		.metric strong { display: block; margin-top: 5px; font-size: 1.45rem; overflow-wrap: anywhere; }
		.chart-panel { padding: 16px; border: 1px solid var(--report-line); border-radius: 6px; background: #fff; }
		.chart-wrap { position: relative; height: 300px; }
		.table-shell { overflow-x: auto; border: 1px solid var(--report-line); border-radius: 6px; background: #fff; }
		.table-shell table { min-width: 760px; margin: 0; }
		.table-shell thead th { background: #edf2f4; color: #43525d; font-size: .8rem; white-space: nowrap; }
		.table-shell td { vertical-align: middle; }
		.state-badge { display: inline-block; padding: 4px 8px; border-radius: 20px; background: #e4f5ee; color: #176746; font-size: .78rem; font-weight: 700; }
		.state-badge.is-open { background: #fff1d5; color: #805600; }
		.empty-state { padding: 24px; color: var(--report-muted); text-align: center; }
		.report-footer { padding: 18px; color: var(--report-muted); text-align: center; font-size: .86rem; }

		/* En pantallas angostas, apila filtros y muestra métricas en dos columnas. */
		@media (max-width: 760px) {
			.report-header__inner { min-height: 72px; }
			.report-header h1 { font-size: 1.25rem; }
			.report-main { padding-top: 18px; }
			.filter-bar { align-items: stretch; }
			.filter-bar > * { width: 100%; }
			.period-options label { flex: 1; padding: 8px 5px; text-align: center; }
			.filter-bar .form-control { min-width: 0; }
			.metrics { grid-template-columns: repeat(2, minmax(0, 1fr)); }
			.metric:nth-child(2) { border-right: 0; }
			.metric:nth-child(-n+2) { border-bottom: 1px solid var(--report-line); }
			.chart-wrap { height: 260px; }
		}
	</style>
	<!-- CSS para el color principal del fondo -->
    <style>
        body {background-color: #dce3e7;}
    </style>


	<!-- [ Bootstrap CSS ] -->

<!-- [ Extensiones ] -->
</head>
<!-- FIN PARTE 9: documento y estilos. -->
<!----------------------- [ ESTRUCTURA PRINCIPAL PARA QUE EL CODIGO FUNCIONE EN CASCADA ] ----------------------->

<!---------------------------------- [ COMIENZO DEL LA ESTRUCTURA DEL CODIGO ] ---------------------------------->

<!-- [ Body ] -->
    <!-- Body (En este apartado es donde la pagina comienza a dar vida, en base al codigo que implementemos) -->
<body>

<!------------------------------------------ [ ESTRUCTURA NUMERO 001 ] ------------------------------------------>

<!-- PARTE 10: cabecera y filtros del reporte. -->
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
            <h1 class="text-white m-0" style="background: #001f5b">Reporte de ventas</h1>

</div>
<!------------------------------------------ [ ESTRUCTURA NUMERO 001 ] ------------------------------------------>

<!------------------------------------------ [ ESTRUCTURA NUMERO 002 ] ------------------------------------------>

<main class="report-main">
	<!-- GET recarga el reporte con el período y la fecha de referencia seleccionados. -->
	<form class="filter-bar" method="get" action="reporte.php">
		<fieldset class="border-0 p-0 m-0">
			<legend class="form-label mb-2">Período</legend>
			<div class="period-options" role="group" aria-label="Elegir período del reporte">
				<?php foreach (['dia' => 'Día', 'semana' => 'Semana', 'mes' => 'Mes', 'anio' => 'Año'] as $valorPeriodo => $textoPeriodo): ?>
					<input type="radio" name="periodo" id="periodo-<?= escaparReporte($valorPeriodo) ?>" value="<?= escaparReporte($valorPeriodo) ?>" <?= $periodo === $valorPeriodo ? 'checked' : '' ?> onchange="this.form.submit()">
					<label for="periodo-<?= escaparReporte($valorPeriodo) ?>"><?= escaparReporte($textoPeriodo) ?></label>
				<?php endforeach; ?>
			</div>
		</fieldset>
		<label for="fechaReporte">Fecha de referencia
			<input class="form-control" type="date" id="fechaReporte" name="fecha" value="<?= escaparReporte($fechaSeleccionada->format('Y-m-d')) ?>">
		</label>
		<label for="tipoTurnoReporte">Tipo de turno
			<select class="form-control" id="tipoTurnoReporte" name="tipo_turno">
				<?php foreach ($opcionesTipoTurno as $valorTipo => $nombreTipo): ?>
					<option value="<?= escaparReporte($valorTipo) ?>" <?= $filtroTipoTurno === $valorTipo ? 'selected' : '' ?>><?= escaparReporte($nombreTipo) ?></option>
				<?php endforeach; ?>
			</select>
		</label>
		<button class="btn btn-primary" type="submit" style="background: var(--report-navy); border-color: var(--report-navy);">Actualizar reporte</button>
		<span class="ms-auto text-secondary small">Período: <?= escaparReporte($nombrePeriodo) ?> · Turno: <?= escaparReporte($opcionesTipoTurno[$filtroTipoTurno]) ?></span>
	</form>
	<!-- FIN PARTE 10: cabecera y filtros del reporte. -->

	<!-- Los radios cambian el período; el botón aplica la fecha elegida. -->
	<!-- PARTE 11: RESUMEN GENERAL -->
	<section class="report-section" aria-labelledby="resumen-titulo">
		<div class="section-heading">
			<div>
				<h2 id="resumen-titulo">Resumen general</h2>
				<p><?= escaparReporte($etiquetaPeriodo) ?> seleccionado</p>
			</div>
		</div>
		<div class="metrics">
			<div class="metric"><span>Ventas</span><strong><?= number_format($cantidadVentas, 0, ',', '.') ?></strong></div>
			<div class="metric"><span>Importe vendido</span><strong><?= escaparReporte(dineroReporte($totalVendido)) ?></strong></div>
			<div class="metric"><span>Productos vendidos</span><strong><?= number_format($unidadesVendidas, 0, ',', '.') ?></strong></div>
			<div class="metric"><span>Promedio por venta</span><strong><?= escaparReporte(dineroReporte($promedioVenta)) ?></strong></div>
		</div>
		<p class="small text-secondary mt-2 mb-0">Recargos incluidos en el total: <?= escaparReporte(dineroReporte($totalRecargos)) ?>.</p>
	</section>
	<!-- FIN PARTE 11: resumen general. -->

	<!-- PARTE 12: GRAFICO DE VENTAS -->
	<!-- El canvas es el espacio donde Chart.js dibuja barras con los datos calculados en PHP. -->
	<section class="report-section" aria-labelledby="grafico-titulo">
		<div class="section-heading">
			<div>
				<h2 id="grafico-titulo">Ventas del período</h2>
				<p><?= $periodo === 'dia' ? 'Importe por hora' : ($periodo === 'anio' ? 'Importe por mes' : 'Importe por día') ?></p>
			</div>
		</div>
		<div class="chart-panel">
			<div class="chart-wrap"><canvas id="graficoVentas" aria-label="Gráfico de importe vendido en el período" role="img"></canvas></div>
		</div>
		<?php if ($periodo === 'anio'): ?>
			<div class="table-shell mt-3">
				<table class="table table-hover">
					<thead><tr><th>Mes</th><th>Ventas</th><th>Importe vendido</th></tr></thead>
					<tbody>
						<?php foreach ($etiquetasGrafico as $indiceMes => $mes): ?>
							<tr>
								<td><?= escaparReporte($mes) ?></td>
								<td><?= number_format($ventasPorMes[$indiceMes], 0, ',', '.') ?></td>
								<td><?= escaparReporte(dineroReporte($indicesGrafico[$indiceMes])) ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		<?php endif; ?>
	</section>
	<!-- FIN PARTE 12: gráfico y detalle mensual del año. -->

	<!-- PARTE 13: TABLA DE TURNOS -->
	<!-- Si no hubo turnos muestra un mensaje; si hay, genera una fila por cada turno. -->
	<section class="report-section" aria-labelledby="turnos-titulo">
		<div class="section-heading">
			<div>
				<h2 id="turnos-titulo">Reporte de turnos</h2>
				<p>Ventas asociadas al usuario dentro del horario de cada turno. Se muestran hasta 100 turnos.</p>
			</div>
		</div>
		<div class="table-shell">
			<table class="table table-hover">
				<thead>
					<tr><th>Turno</th><th>Tipo</th><th>Usuario</th><th>Apertura</th><th>Cierre</th><th>Estado</th><th>Ventas</th><th>Productos</th><th>Total vendido</th><th>Caja inicial</th><th>Caja entregada</th></tr>
				</thead>
				<tbody>
					<?php if (!$turnos): ?>
						<tr><td colspan="11" class="empty-state">No hay turnos en este período y tipo.</td></tr>
					<?php else: ?>
						<?php foreach ($turnos as $turno): ?>
							<tr>
								<td>#<?= (int) $turno['ID_Turno'] ?></td>
								<td><?= escaparReporte(nombreTipoTurno($turno['TipoTurno'] ?? null)) ?></td>
								<td><?= escaparReporte($turno['Usuario']) ?></td>
								<td><?= date('d/m/Y H:i', strtotime($turno['FechaApertura'])) ?></td>
								<td><?= $turno['FechaCierre'] ? date('d/m/Y H:i', strtotime($turno['FechaCierre'])) : 'En curso' ?></td>
								<td><span class="state-badge <?= $turno['Estado'] === 'abierto' ? 'is-open' : '' ?>"><?= escaparReporte(ucfirst($turno['Estado'] ?? 'sin estado')) ?></span></td>
								<td><?= (int) $turno['cantidad_ventas'] ?></td>
								<td><?= (int) $turno['unidades_vendidas'] ?></td>
								<td><?= escaparReporte(dineroReporte($turno['total_vendido'])) ?></td>
								<td><?= escaparReporte(dineroReporte($turno['CajaInicial'])) ?></td>
								<td><?= $turno['CajaEntregada'] === null ? 'Pendiente' : escaparReporte(dineroReporte($turno['CajaEntregada'])) ?></td>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>
		</div>
	</section>
	<!-- FIN PARTE 13: reporte de turnos. -->

	<!-- PARTE 14: PRODUCTOS MAS VENDIDOS -->
	<!-- PHP recorre el ranking que obtuvo la consulta de productos destacados. -->
	<section class="report-section" aria-labelledby="destacados-titulo">
		<div class="section-heading">
			<div>
				<h2 id="destacados-titulo">Productos destacados</h2>
				<p>Los 10 productos con más unidades vendidas en el período.</p>
			</div>
		</div>
		<div class="table-shell">
			<table class="table table-hover">
				<thead><tr><th>#</th><th>Producto</th><th>Marca</th><th>Unidades vendidas</th><th>Importe vendido</th></tr></thead>
				<tbody>
					<?php if (!$productosDestacados): ?>
						<tr><td colspan="5" class="empty-state">No hay productos vendidos en este período.</td></tr>
					<?php else: ?>
						<?php foreach ($productosDestacados as $indice => $producto): ?>
							<tr>
								<td><?= $indice + 1 ?></td>
								<td><?= escaparReporte($producto['Nombre']) ?></td>
								<td><?= escaparReporte($producto['Marca']) ?></td>
								<td><?= number_format((int) $producto['unidades_vendidas'], 0, ',', '.') ?></td>
								<td><?= escaparReporte(dineroReporte($producto['importe_vendido'])) ?></td>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>
		</div>
	</section>
	<!-- FIN PARTE 14: productos destacados. -->
</main>

<!------------------------------------------ [ ESTRUCTURA NUMERO 002 ] ------------------------------------------>

<!------------------------------------------ [ ESTRUCTURA NUMERO 003 ] ------------------------------------------>

<!-- [ Footer ] -->
    <!-- Footer (Es algo mas que nada estetico, no cumple ninguna funcion, va al final de la pagina) -->

<footer style="background: #001f5b; color:white; text-align:center; padding:15px; position: fixed; bottom: 0; left: 0; right: 0; width: 100%;">
    © 2026 NexByte - Todos los derechos reservados
</footer>
<!-- [ Footer ] -->

<!-- Chart.js dibuja el gráfico; requiere conexión a Internet para cargar desde CDN. -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.8/dist/chart.umd.min.js"></script>
<script>
// PHP convierte los arreglos a JSON para transferirlos de forma segura a JavaScript.
const etiquetasVentas = <?= json_encode($etiquetasGrafico, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
const valoresVentas = <?= json_encode($indicesGrafico, JSON_NUMERIC_CHECK) ?>;

// PARTE 15: CONFIGURACION DEL GRAFICO
// Cada índice de valoresVentas corresponde a la etiqueta en la misma posición.
new Chart(document.getElementById('graficoVentas'), {
	type: 'bar',
	data: {
		labels: etiquetasVentas,
		datasets: [{
			label: 'Importe vendido',
			data: valoresVentas,
			backgroundColor: 'rgba(48, 198, 197, .72)',
			borderColor: '#1a9f9e',
			borderWidth: 1,
			borderRadius: 3,
			maxBarThickness: 28
		}]
	},
	options: {
		// Se adapta al ancho disponible, muestra moneda en el tooltip y limita etiquetas densas.
		responsive: true,
		maintainAspectRatio: false,
		plugins: {
			legend: { display: false },
			tooltip: { callbacks: { label: context => '$' + Number(context.raw).toLocaleString('es-AR', { minimumFractionDigits: 2 }) } }
		},
		scales: {
			x: { grid: { display: false }, ticks: { maxTicksLimit: 16 } },
			y: { beginAtZero: true, ticks: { callback: value => '$' + Number(value).toLocaleString('es-AR') } }
		}
	}
});
// FIN PARTE 15: configuración del gráfico.

</script>

<!------------------------------------------ [ ESTRUCTURA NUMERO 003 ] ------------------------------------------>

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