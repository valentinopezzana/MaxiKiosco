<?php
// ===== INICIO 1: FORMATO DE RESPUESTA JSON =====
// Este endpoint no devuelve HTML: todas las salidas informan estado y datos en JSON al navegador.
header('Content-Type: application/json; charset=utf-8');

function responderVenta(int $estado, array $datos): void
{
    http_response_code($estado);
    echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    exit;
}

function dineroEnCentavos($valor): int
{
    $partes = explode('.', (string) $valor, 2);
    $pesos = (int) $partes[0];
    $centavos = isset($partes[1]) ? (int) str_pad(substr($partes[1], 0, 2), 2, '0') : 0;

    return $pesos * 100 + $centavos;
}

function dineroParaMySql(int $centavos): string
{
    return intdiv($centavos, 100) . '.' . str_pad((string) ($centavos % 100), 2, '0', STR_PAD_LEFT);
}
// ===== FIN 1: FORMATO Y FUNCIONES DE DINERO =====

// ===== INICIO 2: CONEXION, PERMISO Y VALIDACIONES DE LA PETICION =====
// Cualquier salida accidental de los includes impediría responder JSON válido.
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
try {
    require_once __DIR__ . '/../config/sesion.php';
    require_once __DIR__ . '/../config/conexionbd.php';
    require_once __DIR__ . '/../config/permisos.php';
} catch (Throwable $error) {
    error_log('Error al iniciar el guardado de venta: ' . $error->getMessage());
    responderVenta(500, ['ok' => false, 'mensaje' => 'No se pudo conectar con la base de datos.']);
}

// Rechaza la petición antes de validar o guardar datos si el rol no tiene acceso a Tienda.
if (empty(obtenerPermisosModulosMaxikiosco($conexion)['tienda'])) {
    responderVenta(403, ['ok' => false, 'mensaje' => 'No tienes permiso para registrar ventas.']);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responderVenta(405, ['ok' => false, 'mensaje' => 'Método de solicitud no permitido.']);
}

if (empty($_SESSION['turno_abierto']) || empty($_SESSION['usuario_id'])) {
    responderVenta(401, ['ok' => false, 'mensaje' => 'Inicia sesión y abre un turno para registrar la venta.']);
}

$turnoId = filter_var($_SESSION['turno_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($turnoId === false) {
    responderVenta(401, ['ok' => false, 'mensaje' => 'No hay un turno válido asociado a esta sesión. Vuelve a abrir el turno.']);
}
$usuarioId = (int) $_SESSION['usuario_id'];

$tokenRecibido = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
if (!isset($_SESSION['csrf_tienda']) || !hash_equals($_SESSION['csrf_tienda'], $tokenRecibido)) {
    responderVenta(403, ['ok' => false, 'mensaje' => 'La sesión venció. Recarga la tienda e inténtalo nuevamente.']);
}

$datos = json_decode(file_get_contents('php://input'), true);
if (!is_array($datos)) {
    responderVenta(400, ['ok' => false, 'mensaje' => 'Los datos de la venta no son válidos.']);
}

$metodoPago = $datos['metodoPago'] ?? '';
$productosRecibidos = $datos['productos'] ?? null;

if (!in_array($metodoPago, ['Efectivo', 'Tarjeta', 'QR'], true)
    || !is_array($productosRecibidos)
    || count($productosRecibidos) === 0
    || count($productosRecibidos) > 100) {
    responderVenta(400, ['ok' => false, 'mensaje' => 'Revisa los productos y la forma de pago.']);
}

$productosSolicitados = [];
foreach ($productosRecibidos as $producto) {
    $idProducto = filter_var($producto['idProducto'] ?? null, FILTER_VALIDATE_INT);
    $cantidad = filter_var($producto['cantidad'] ?? null, FILTER_VALIDATE_INT);

    if (!$idProducto || !$cantidad || $cantidad < 1 || $cantidad > 1000 || isset($productosSolicitados[$idProducto])) {
        responderVenta(400, ['ok' => false, 'mensaje' => 'Hay un producto o cantidad no válida en el carrito.']);
    }

    $productosSolicitados[$idProducto] = $cantidad;
}

$porcentajeTarjeta = 0.0;
if ($metodoPago === 'Tarjeta') {
    $porcentajeRecibido = $datos['porcentajeTarjeta'] ?? null;
    if (!is_numeric($porcentajeRecibido) || !is_finite((float) $porcentajeRecibido)
        || (float) $porcentajeRecibido < 0 || (float) $porcentajeRecibido > 100) {
        responderVenta(400, ['ok' => false, 'mensaje' => 'El porcentaje de recargo no es válido.']);
    }
    $porcentajeTarjeta = (float) $porcentajeRecibido;
}

$importeRecibido = filter_var(
    $datos['importeRecibidoCentavos'] ?? 0,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 0]]
);
if ($importeRecibido === false) {
    responderVenta(400, ['ok' => false, 'mensaje' => 'El importe recibido no es válido.']);
}
// ===== FIN 2: CONEXION, PERMISO Y VALIDACIONES DE LA PETICION =====

// ===== INICIO 3: TRANSACCION DE VENTA =====
// La transacción agrupa validaciones, inserciones y descuento de stock: ante un error se revierte todo.
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$transaccionIniciada = false;

try {
    $conexion->begin_transaction();
    $transaccionIniciada = true;

    // Bloquea el turno mientras se guarda la venta y rechaza ventas en turnos cerrados.
    $consultaTurno = $conexion->prepare(
        "SELECT ID_Turno FROM turnos WHERE ID_Turno = ? AND ID_Usuario = ? AND Estado = 'abierto' FOR UPDATE"
    );
    $consultaTurno->bind_param('ii', $turnoId, $usuarioId);
    $consultaTurno->execute();
    if (!$consultaTurno->get_result()->fetch_assoc()) {
        throw new RuntimeException('El turno ya está cerrado o no pertenece al usuario de la sesión.');
    }

    // Consultar y bloquear cada producto impide usar precios desactualizados o vender stock inexistente.
    $consultaProducto = $conexion->prepare(
        'SELECT Nombre, Precio, Stock FROM productos WHERE ID_Producto = ? FOR UPDATE'
    );
    $lineasVenta = [];
    $subtotalCentavos = 0;

    foreach ($productosSolicitados as $idProducto => $cantidad) {
        $consultaProducto->bind_param('i', $idProducto);
        $consultaProducto->execute();
        $productoBd = $consultaProducto->get_result()->fetch_assoc();

        if (!$productoBd) {
            throw new RuntimeException('Uno de los productos ya no existe. Actualiza la tienda.');
        }
        if ((int) $productoBd['Stock'] < $cantidad) {
            throw new RuntimeException('Stock insuficiente para ' . $productoBd['Nombre'] . '. Actualiza el carrito.');
        }

        $precioCentavos = dineroEnCentavos($productoBd['Precio']);
        $subtotalLinea = $precioCentavos * $cantidad;
        $subtotalCentavos += $subtotalLinea;
        $lineasVenta[] = [
            'id' => (int) $idProducto,
            'cantidad' => $cantidad,
            'subtotal' => $subtotalLinea,
        ];
    }

    // Los importes se calculan en centavos para evitar errores de coma flotante.
    $recargoCentavos = $metodoPago === 'Tarjeta'
        ? (int) round($subtotalCentavos * $porcentajeTarjeta / 100)
        : 0;
    $totalCentavos = $subtotalCentavos + $recargoCentavos;

    if ($metodoPago === 'Efectivo' && $importeRecibido < $totalCentavos) {
        throw new RuntimeException('El dinero recibido no alcanza para cubrir el total.');
    }

    $totalSql = dineroParaMySql($totalCentavos);
    $recargoSql = dineroParaMySql($recargoCentavos);
    // Guarda la cabecera de la venta; cada producto se guarda luego en detalleventas.
    $insertarVenta = $conexion->prepare(
        'INSERT INTO ventas (Fecha, Total, Recargo, ID_Usuario, ID_Turno, MetodoPago)
            VALUES (NOW(), ?, ?, ?, ?, ?)'
    );
    $insertarVenta->bind_param('ssiis', $totalSql, $recargoSql, $usuarioId, $turnoId, $metodoPago);
    $insertarVenta->execute();
    $idVenta = (int) $conexion->insert_id;

    $insertarDetalle = $conexion->prepare(
        'INSERT INTO detalleventas (ID_Venta, ID_Producto, Cantidad, SubTotal) VALUES (?, ?, ?, ?)'
    );
    $descontarStock = $conexion->prepare(
        'UPDATE productos SET Stock = Stock - ? WHERE ID_Producto = ? AND Stock >= ?'
    );

    foreach ($lineasVenta as $linea) {
        $subtotalSql = dineroParaMySql($linea['subtotal']);
        $insertarDetalle->bind_param('iiis', $idVenta, $linea['id'], $linea['cantidad'], $subtotalSql);
        $insertarDetalle->execute();

        $descontarStock->bind_param('iii', $linea['cantidad'], $linea['id'], $linea['cantidad']);
        $descontarStock->execute();
        if ($descontarStock->affected_rows !== 1) {
            throw new RuntimeException('El stock cambió mientras se procesaba la venta. Inténtalo nuevamente.');
        }
    }

    // Si todas las líneas se guardaron y se descontó el stock, confirma los cambios en MySQL.
    $conexion->commit();

    responderVenta(200, [
        'ok' => true,
        'idVenta' => $idVenta,
        'totalCentavos' => $totalCentavos,
        'recargoCentavos' => $recargoCentavos,
        'vueltoCentavos' => $metodoPago === 'Efectivo' ? $importeRecibido - $totalCentavos : 0,
    ]);
} catch (RuntimeException $error) {
    if ($transaccionIniciada) {
        $conexion->rollback();
    }
    responderVenta(409, ['ok' => false, 'mensaje' => $error->getMessage()]);
} catch (Throwable $error) {
    if ($transaccionIniciada) {
        $conexion->rollback();
    }
    error_log('Error al guardar venta: ' . $error->getMessage());
    responderVenta(500, ['ok' => false, 'mensaje' => 'No se pudo guardar la venta. Revisa la migración de la base e inténtalo otra vez.']);
}
// ===== FIN 3: TRANSACCION DE VENTA =====