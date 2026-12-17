<?php
// ===== INICIO 1: ACCESO A TIENDA Y PREPARACION =====
// Esta página requiere permiso de Tienda y un turno abierto antes de permitir vender.
require_once __DIR__ . '/../config/sesion.php';
require_once __DIR__ . '/../config/conexionbd.php';
require_once __DIR__ . '/../config/permisos.php';
exigirModuloMaxikiosco($conexion, 'tienda');

// Si la sesión no indica turno abierto, redirigimos y salimos.
if (empty($_SESSION['turno_abierto'])) {
    // Redirigir al dashboard principal con mensaje corto.
    $msg = urlencode('Debe abrir un turno antes de acceder a la tienda.');
    header('Location: ../maxikiosco.php?mensaje=' . $msg);
    exit;
}

// Convierte la clave guardada en sesión en el nombre que verá el operador.
$nombresTiposTurno = ['manana' => 'Mañana', 'tarde' => 'Tarde', 'noche' => 'Noche'];
$tipoTurnoActual = $nombresTiposTurno[$_SESSION['turno_tipo'] ?? ''] ?? 'Sin especificar';

// El token CSRF se enviará al endpoint al confirmar el pago, para rechazar peticiones ajenas.
if (empty($_SESSION['csrf_tienda'])) {
    $_SESSION['csrf_tienda'] = bin2hex(random_bytes(32));
}
$csrfTienda = $_SESSION['csrf_tienda'];

// Trae el catálogo; cada producto se usará para pintar una tarjeta y limitar el carrito por stock.
$sql = "SELECT ID_Producto, Nombre, Codigo, Precio, Stock, Marca FROM productos ORDER BY Nombre ASC";
$resultado = mysqli_query($conexion, $sql);
$productos = [];

if ($resultado) {
    while ($fila = mysqli_fetch_assoc($resultado)) {
        $productos[] = $fila;
    }
}
?>
<!-- ===== FIN 1: ACCESO Y PREPARACION ===== -->

<!-- [ Inicio ] -->
<!-- Inicio (En esta parte se encuenta el codigo de inicio para crear mi pagina Html) -->
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tienda - Turno abierto</title>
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

<!------------------------------------------ [ ESTRUCTURA NUMERO 001 ] ------------------------------------------>

<!-- ===== INICIO 2: CABECERA DEL TURNO ===== -->
<!-- Muestra quién abrió el turno y su tipo para identificar la caja activa. -->
<!-- Cabecera simple que muestra el usuario que abrió el turno -->
<div class="position-relative text-center py-3" style="background: #001f5b">

    <!-- Botón izquierda -->
    <a href="../maxikiosco.php">
        <button class="btn btn-primary position-absolute top-50 start-0 translate-middle-y ms-3" style="background: #ff0000; border: none;">
            ← Volver
        </button>
    </a>

    <!-- Título -->
    <div style="max-width: 1100px; margin: 0 auto; display: flex; justify-content: space-between; align-items: center;">
        <h1  class="text-white m-0">Tienda</h1>
        <div class= "position-absolute top-50 end-0 translate-middle-y me-3 text-white d-flex align-items-center gap-2">    
            <div class="fw-bold text-white m-0">Turno <?= htmlspecialchars($tipoTurnoActual, ENT_QUOTES, 'UTF-8') ?> abierto por:<br>👋 <?= htmlspecialchars($_SESSION['turno_usuario'] ?? 'usuario') ?><?php if (!empty($_SESSION['turno_id'])): ?> · Turno #<?= (int) $_SESSION['turno_id'] ?><?php endif; ?></div>
        </div>
    </div>

</div>
<!-- ===== FIN 2: CABECERA DEL TURNO ===== -->
<!------------------------------------------ [ ESTRUCTURA NUMERO 001 ] ------------------------------------------>

<div id="mensajeVentaGlobal" class="alert alert-success shadow-sm d-none position-fixed top-0 end-0 m-3" role="status" style="z-index: 1100; max-width: min(420px, calc(100vw - 32px));"></div>

<!------------------------------------------ [ ESTRUCTURA NUMERO 002 ] ------------------------------------------>

<!-- ===== INICIO 3: CATALOGO, BUSQUEDA Y CARRITO ===== -->
<!-- La columna izquierda contiene productos; la derecha muestra y permite editar el carrito. -->
<!-- [ CONTENEDOR PRINCIPAL CON LAYOUT FLEX ] -->
<div style="display: flex; gap: 2px; padding: 6px; height: calc(100vh - 150px); margin-bottom: 50px;">
    
    <!-- [ COLUMNA IZQUIERDA - PRODUCTOS ] -->
    <div style="flex: 1; overflow-y: auto; display: flex; flex-direction: column;">
        <div style="margin: 0 auto; width: 100%;">
            <h2 class="mb-4 text-center fw-bold">Catálogo de Productos</h2>
            
            <!-- [ Tabla de busqueda de productos ] -->
            <!-- Barra de búsqueda: permite buscar por ID, Nombre o Código -->
            <div style="width:100%; margin: 0 0 20px 0; text-align: left;">
                <div class="input-group mb-3">
                    <span class="input-group-text" id="basic-addon1">Buscar</span>
                    <input id="searchBox" type="text" class="form-control" placeholder="Buscar producto por ID, Nombre o Código" aria-label="Buscar" aria-describedby="basic-addon1">
                    <select id="searchField" class="form-select" style="max-width: 100px;">
                        <option value="all" selected>Todos</option>
                        <option value="id">ID</option>
                        <option value="nombre">Nombre</option>
                        <option value="codigo">Código</option>
                    </select>
                </div>
            </div>
            <!-- Barra de búsqueda: permite buscar por ID, Nombre o Código -->
            <!-- [ Tabla de busqueda de productos ] -->

            <!-- [ Contenedor de Todas las Cards ] -->
            <div class="card" style="background: #c1ccd2; padding:20px; border-radius:20px; box-shadow:0 0 10px rgba(0,0,0,.2); flex: 1; overflow-y: auto;">

                <?php if (empty($productos)): ?>
                    <div class="alert alert-warning text-center" role="alert"> No hay productos disponibles en el sistema. 
                        <a href="../productos/producto.php" class="alert-link">Carga productos aquí</a>.
                    </div>
                <?php else: ?>
                    <div class="row g-2">
                        <?php foreach ($productos as $producto): ?>
                            <?php
                                $idProducto = $producto['ID_Producto'];
                                $nombreProductoJs = json_encode(
                                    $producto['Nombre'],
                                    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
                                );
                            ?>
                            <div class="col-md">
                                <div class="card h-100 shadow-sm" style="width: 130px; margin: auto; padding: 6px; border-radius: 8px; overflow: hidden;transition: transform 0.3s, box-shadow 0.3s; cursor: pointer;">
                                    
                                    <!-- Imagen del producto -->
                                    <div style="height: 100px; overflow: hidden; background: #f0f0f0;">
                                        <img src="img/Tienda.png" class="card-img-top" alt="Tienda" style="height: 100px; object-fit: contain;">
                                    </div>
                                    <!-- Imagen del producto -->
                                    
                                    <!-- Info del producto -->
                                    <div class="card-body d-flex flex-column p-2">
                                        <h6 class="card-title fw-bold text-truncate" title="<?= htmlspecialchars($producto['Nombre']) ?>" style="font-size: 0.85rem;">
                                            <?= htmlspecialchars($producto['Nombre']) ?>
                                        </h6>
                                        <p class="text-muted mb-1" style="font-size: 0.7rem;">
                                            <strong>Código:</strong> <?= htmlspecialchars($producto['Codigo']) ?>
                                        </p>
                                        <p class="text-muted mb-1" style="font-size: 0.7rem;">
                                            <strong>Marca:</strong> <?= htmlspecialchars($producto['Marca']) ?>
                                        </p>
                                        <div class="mt-auto">
                                            <p class="mb-1 text-success fw-bold" style="font-size: 0.95rem;">
                                                $<?= number_format($producto['Precio'], 2, ',', '.') ?>
                                            </p>
                                            <p class="mb-0 text-muted" style="font-size: 0.7rem;">
                                                Stock: <span class="badge bg-<?= $producto['Stock'] > 0 ? 'success' : 'danger' ?>" style="font-size: 0.65rem;">
                                                <?= $producto['Stock'] ?>
                                                </span>
                                            </p>
                                        </div>
                                    </div>
                                    <!-- Info del producto -->
                                    
                                    <!-- Footer con botón -->
                                    <div class="card-footer bg-white border-top p-1">
                                        <button class="btn btn-primary w-100" style="font-size: 0.7rem; padding: 3px 0;" 
                                            onclick="agregarAlCarrito(<?= (int) $idProducto ?>, <?= htmlspecialchars($nombreProductoJs, ENT_QUOTES, 'UTF-8') ?>, <?= (float) $producto['Precio'] ?>, <?= (int) $producto['Stock'] ?>)">
                                            🛒 Agregar
                                        </button>
                                    </div>
                                    <!-- Footer con botón -->
                                
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

            </div>
            <!-- [ Contenedor de Todas las Cards ] -->

        </div>
    </div>
    <!-- [ COLUMNA IZQUIERDA - PRODUCTOS ] -->

    <!-- [ COLUMNA DERECHA - CARRITO ] -->
    <div style="width: 380px; flex-shrink: 0;">
        <div class="card" style="background:white; height: 100%; padding:0; border-radius:20px; box-shadow:0 0 10px rgba(0,0,0,.2); display: flex; flex-direction: column;">
            
            <!-- [ CARRITO ] (Lado derecho, ancho fijo) -->
            <div id="carritoSidebar" style="background: white; display: flex; flex-direction: column; height: 100%; border-radius: 20px;">
                
                <!-- Header del carrito -->
                <div style="background: #02163d; color: white; padding: 15px; text-align: center; border-bottom: 2px solid #ddd; border-radius: 20px 20px 0 0;">
                    <h5 style="margin: 0; font-size: 1.3rem;">🛒 Carrito</h5>
                </div>
                <!-- Header del carrito -->

                <!-- Contenido del carrito -->
                <div style="flex: 1; overflow-y: auto; padding: 15px; border-bottom: 2px solid #ddd;">
                    <div id="carritoItems">
                        <p class="text-muted text-center py-5">Carrito vacío</p>
                    </div>
                </div>
                <!-- Contenido del carrito -->

                <!-- Footer del carrito -->
                <div style="padding: 15px; background: #f8f9fa; border-top: 2px solid #ddd; border-radius: 0 0 20px 20px;">
                    <div class="d-flex justify-content-between mb-3">
                        <strong>Total:</strong>
                        <strong id="totalCarrito" style="font-size: 1.2rem; color: #28a745;">$0,00</strong>
                    </div>
                    <button class="btn btn-success w-100" onclick="irAPagar()">Pagar</button>
                    <button class="btn btn-outline-secondary w-100 mt-2" onclick="limpiarCarrito()">Limpiar</button>
                </div>
                <!-- Footer del carrito -->

            </div>
            <!-- [ CARRITO ] (Lado derecho, ancho fijo) -->

        </div>
    </div>
    <!-- [ COLUMNA DERECHA - CARRITO ] -->

</div>
<!-- [ CONTENEDOR PRINCIPAL CON LAYOUT FLEX ] -->
<!-- ===== FIN 3: CATALOGO Y CARRITO ===== -->

<!------------------------------------------ [ ESTRUCTURA NUMERO 002 ] ------------------------------------------>

<!------------------------------------------ [ ESTRUCTURA NUMERO 003 ] ------------------------------------------>

<!-- ===== INICIO 4: MODAL DE PAGO ===== -->
<!-- Permite elegir efectivo, tarjeta o QR y muestra la calculadora correspondiente. -->
<!-- Modal que muestra las formas de pago disponibles para el total del carrito. -->
<div class="modal fade" id="modalPago" tabindex="-1" aria-labelledby="tituloModalPago" aria-hidden="true">

    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">

        <div class="modal-content">

            <div class="modal-header">
                <div>
                    <h2 class="modal-title fs-5" id="tituloModalPago">Seleccionar forma de pago</h2>
                    <p class="text-muted mb-0">Total: <strong id="totalModalPago">$0,00</strong></p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <div class="modal-body">
                <fieldset>

                    <legend class="fs-6 mb-3">¿Cómo va a pagar el cliente?</legend>
                    
                    <div class="form-check payment-option border rounded p-3 mb-2">
                        <input class="form-check-input" type="radio" name="metodoPago" id="pagoEfectivo" value="Efectivo" onchange="seleccionarMetodoPago(this.value)">
                        <label class="form-check-label ms-2" for="pagoEfectivo">Efectivo</label>
                    </div>

                    <div class="form-check payment-option border rounded p-3 mb-2">
                        <input class="form-check-input" type="radio" name="metodoPago" id="pagoTarjeta" value="Tarjeta" onchange="seleccionarMetodoPago(this.value)">
                        <label class="form-check-label ms-2" for="pagoTarjeta">Tarjeta</label>
                    </div>

                    <div class="form-check payment-option border rounded p-3">
                        <input class="form-check-input" type="radio" name="metodoPago" id="pagoQr" value="QR" onchange="seleccionarMetodoPago(this.value)">
                        <label class="form-check-label ms-2" for="pagoQr">QR</label>
                    </div>

                </fieldset>

                <!-- La calculadora aparece únicamente al elegir efectivo. -->
                <section id="calculadoraEfectivo" class="cash-calculator d-none" aria-labelledby="tituloCalculadoraEfectivo">
                    <h3 id="tituloCalculadoraEfectivo" class="fs-6">Calculadora de vuelto</h3>
                    <div class="cash-calculator__summary">
                        <div>
                            <span>Total a pagar</span>
                            <strong id="totalCalculadoraEfectivo">$0,00</strong>
                        </div>
                        <div>
                            <span>Dinero recibido</span>
                            <output id="dineroRecibido" aria-live="polite">$0,00</output>
                        </div>
                    </div>
                    <div class="cash-calculator__change">
                        <span>Vuelto</span>
                        <output id="vueltoCalculado" aria-live="polite">Ingresa el dinero recibido</output>
                    </div>
                    <div class="cash-calculator__keys" aria-label="Teclado para ingresar el dinero recibido">
                        <button type="button" onclick="teclearImporte('7')">7</button>
                        <button type="button" onclick="teclearImporte('8')">8</button>
                        <button type="button" onclick="teclearImporte('9')">9</button>
                        <button type="button" class="cash-key-secondary" onclick="teclearImporte('borrar')" aria-label="Borrar último dígito">⌫</button>
                        <button type="button" onclick="teclearImporte('4')">4</button>
                        <button type="button" onclick="teclearImporte('5')">5</button>
                        <button type="button" onclick="teclearImporte('6')">6</button>
                        <button type="button" class="cash-key-secondary" onclick="teclearImporte('limpiar')">C</button>
                        <button type="button" onclick="teclearImporte('1')">1</button>
                        <button type="button" onclick="teclearImporte('2')">2</button>
                        <button type="button" onclick="teclearImporte('3')">3</button>
                        <button type="button" onclick="teclearImporte(',')">,</button>
                        <button type="button" class="cash-key-zero" onclick="teclearImporte('0')">0</button>
                        <button type="button" onclick="teclearImporte('00')">00</button>
                        <button type="button" class="cash-key-equals" onclick="calcularVuelto()">=</button>
                    </div>
                </section>
                <!-- La calculadora aparece únicamente al elegir efectivo. -->

                <!-- Al elegir tarjeta, permite ingresar el porcentaje y muestra el recargo y el total final. -->
                <section id="calculadoraTarjeta" class="card-fee-calculator d-none" aria-labelledby="tituloCalculadoraTarjeta">
                    <h3 id="tituloCalculadoraTarjeta" class="fs-6">Recargo de tarjeta</h3>
                    <div class="card-fee-calculator__row">
                        <span>Total de la compra</span>
                        <strong id="subtotalTarjeta">$0,00</strong>
                    </div>
                    <label for="porcentajeTarjeta" class="form-label mt-3">Porcentaje que se suma (%)</label>
                    <input id="porcentajeTarjeta" class="form-control" type="number" min="0" step="0.01" inputmode="decimal" placeholder="Ejemplo: 10" oninput="actualizarCalculadoraTarjeta()">
                    <div class="card-fee-calculator__row mt-3">
                        <span>Recargo (<output id="porcentajeMostrado">0%</output>)</span>
                        <strong id="importeRecargoTarjeta">$0,00</strong>
                    </div>
                    <div class="card-fee-calculator__total">
                        <span>Total con tarjeta</span>
                        <output id="totalConTarjeta">Ingresa un porcentaje</output>
                    </div>
                </section>
                <!-- Al elegir tarjeta, permite ingresar el porcentaje y muestra el recargo y el total final. -->

                <!-- Al elegir QR, muestra el total de la compra sin recargo de tarjeta. -->
                <section id="resumenQr" class="alert alert-success mt-3 d-none" aria-live="polite">
                    <span class="d-block">Total a pagar con QR</span>
                    <strong id="totalCompraQr" class="fs-4">$0,00</strong>
                </section>
                <!-- Al elegir QR, muestra el total de la compra sin recargo de tarjeta. -->

                <div id="mensajeMetodoPago" class="alert alert-info mt-3 mb-0 d-none" role="status"></div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" id="confirmarMetodoPago" class="btn btn-success" onclick="confirmarMetodoPago()">Elegir método</button>
            </div>

        </div>

    </div>

</div>

<!------------------------------------------ [ ESTRUCTURA NUMERO 003 ] ------------------------------------------>
<!-- ===== FIN 4: MODAL DE PAGO ===== -->


<!------------------------------------------ [ ESTRUCTURA NUMERO 000 ] ------------------------------------------>

<!-- ===== INICIO 5: ESTILOS DEL CARRITO Y FORMAS DE PAGO ===== -->
<!-- CSS para efectos hover en cards -->
<style>
    /* Resalta la forma de pago seleccionada y mantiene legible el texto. */
    .payment-option {
        cursor: pointer;
        transition: background-color .15s ease, border-color .15s ease, color .15s ease;
    }

    .payment-option.selected {
        border-color: #ff0000 !important;
        background-color: #ff0000;
        color: #fff;
    }

    .payment-option.selected .form-check-label { color: #fff; }
    .payment-option .form-check-input,
    .payment-option .form-check-label { cursor: pointer; }
    .payment-option.selected .form-check-input:checked {
        border-color: #fff;
        background-color: #c90000;
    }

    /* Teclado numérico que se muestra al seleccionar efectivo. */
    .cash-calculator {
        margin-top: 18px;
        padding: 16px;
        border-radius: 8px;
        background: #211c20;
        color: #fff;
    }

    .cash-calculator__summary {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 10px;
        margin-bottom: 10px;
    }

    .cash-calculator__summary > div,
    .cash-calculator__change {
        display: flex;
        flex-direction: column;
        gap: 4px;
        padding: 10px;
        border: 1px solid #5d555a;
        border-radius: 5px;
    }

    .cash-calculator__summary span,
    .cash-calculator__change span {
        color: #d0c8cd;
        font-size: .82rem;
    }

    .cash-calculator__summary strong,
    .cash-calculator__summary output {
        font-size: 1.15rem;
        font-weight: 700;
        overflow-wrap: anywhere;
    }

    .cash-calculator__change {
        min-height: 70px;
        margin-bottom: 10px;
        background: #342c32;
    }

    #vueltoCalculado {
        color: #72d2a0;
        font-size: 1.2rem;
        font-weight: 700;
        overflow-wrap: anywhere;
    }

    .cash-calculator__keys {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 4px;
    }

    .cash-calculator__keys button {
        min-height: 52px;
        border: 0;
        border-radius: 4px;
        background: #393438;
        color: #fff;
        font: inherit;
        font-size: 1.1rem;
    }

    .cash-calculator__keys button:hover { background: #514950; }
    .cash-calculator__keys .cash-key-secondary { background: #544b52; }
    .cash-calculator__keys .cash-key-zero { grid-column: span 2; }
    .cash-calculator__keys .cash-key-equals { background: #35b6eb; color: #102b36; font-weight: 700; }

    /* Resumen del recargo y total que se cobrará al seleccionar tarjeta. */
    .card-fee-calculator {
        margin-top: 18px;
        padding: 16px;
        border: 1px solid #dce3dc;
        border-radius: 8px;
        background: #f4f7f3;
    }

    .card-fee-calculator__row,
    .card-fee-calculator__total {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
    }

    .card-fee-calculator__row span { color: #56645d; }
    .card-fee-calculator__row strong { text-align: right; }

    .card-fee-calculator__total {
        margin-top: 12px;
        padding: 12px;
        border-radius: 5px;
        background: #145c45;
        color: #fff;
        font-weight: 700;
    }

    .card-fee-calculator__total output { text-align: right; }

    @media (max-width: 480px) {
        .cash-calculator { padding: 12px; }
        .cash-calculator__keys button { min-height: 46px; }
        .card-fee-calculator { padding: 12px; }
    }

    /* Estilos de las tarjetas */
    
    .card:hover {
        transform: translateY(-5px);box-shadow: 0 8px 16px rgba(0, 0, 0, 0.2) !important;
    }

    /* Personalización de la barra de desplazamiento (Scrollbar) */
    /* Para navegadores basados en Webkit (Chrome, Safari, Edge) */
    ::-webkit-scrollbar {
        width: 10px;
        height: 10px;
    }

    ::-webkit-scrollbar-track {
        background: #f1f1f1;
        border-radius: 10px;
    }

    ::-webkit-scrollbar-thumb {
        background: #001f5b;
        border-radius: 10px;
        border: 2px solid #f1f1f1;
    }

    ::-webkit-scrollbar-thumb:hover {
        background: #0a2d6e;
    }

    /* Para Firefox */
    * {
        scrollbar-width: thin;
        scrollbar-color: #001f5b #f1f1f1;
    }
</style>
<!-- CSS para efectos hover en cards -->
<!-- ===== FIN 5: ESTILOS DEL CARRITO Y FORMAS DE PAGO ===== -->

<!------------------------------------------ [ ESTRUCTURA NUMERO 000 ] ------------------------------------------>


<!-------------------------------------------- [ SCRIPT NUMERO 001 ] -------------------------------------------->

<!-- ===== INICIO 6: LOGICA DEL CARRITO Y COBRO ===== -->
<!-- [ Carrito ] -->
<!-- Script para carrito -->
<script>
    let carrito = {};
    let importeRecibido = '';
    const csrfTienda = <?= json_encode($csrfTienda) ?>;

    function centavosDeImporte(importe) {
        // Convierte el texto de moneda a centavos enteros para evitar errores de redondeo.
        if (!importe) return 0;

        const partes = importe.replace(',', '.').split('.');
        const pesos = Number(partes[0] || 0);
        const centavos = Number((partes[1] || '').padEnd(2, '0'));
        return pesos * 100 + centavos;
    }

    function formatoMoneda(centavos) {
        // Convierte centavos a moneda local para mostrar importes al operador.
        return '$' + (centavos / 100).toLocaleString('es-AR', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }

    function totalCarritoEnCentavos() {
        return Object.values(carrito).reduce(
            (total, item) => total + Math.round(item.precio * 100) * item.cantidad,
            0
        );
    }

    function agregarAlCarrito(id, nombre, precio, stock) {
        // Agrega una unidad y comprueba el stock mostrado antes de aumentar la cantidad.
        document.getElementById('mensajeVentaGlobal').classList.add('d-none');

        if (carrito[id]) {
            // Si ya existe, aumentar cantidad
            if (carrito[id].cantidad < stock) {
                carrito[id].cantidad++;
            } else {
                alert('Stock insuficiente');
                return;
            }
        } else {
            // Agregar nuevo producto
            carrito[id] = {
                nombre: nombre,
                precio: precio,
                cantidad: 1,
                stock: stock
            };
        }
        actualizarCarrito();
    }

    function actualizarCarrito() {
        // Redibuja las líneas del carrito y recalcula el total que aparece en pantalla.
        const carritoItemsDiv = document.getElementById('carritoItems');
        const totalCarritoSpan = document.getElementById('totalCarrito');
        
        if (Object.keys(carrito).length === 0) {
            carritoItemsDiv.innerHTML = '<p class="text-muted text-center py-5">Carrito vacío</p>';
            totalCarritoSpan.textContent = '$0,00';
            return;
        }

        let html = '';
        let total = 0;

        for (let id in carrito) {
            const item = carrito[id];
            const subtotal = item.precio * item.cantidad;
            total += subtotal;

            html += `
                <div style="border-bottom: 1px solid #eee; padding: 10px 0; margin-bottom: 10px;">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <div>
                            <p class="fw-bold mb-1" style="font-size: 0.9rem;">${item.nombre}</p>
                            <p class="text-muted mb-0" style="font-size: 0.85rem;">$${item.precio.toLocaleString('es-AR', { minimumFractionDigits: 2 })}</p>
                        </div>
                        <button class="btn btn-sm btn-danger" onclick="eliminarDelCarrito(${id})">✕</button>
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
                        <div class="btn-group" role="group" style="width: auto;">
                            <button class="btn btn-sm btn-outline-secondary" onclick="cambiarCantidad(${id}, -1)">−</button>
                            <input type="text" readonly class="form-control form-control-sm" value="${item.cantidad}" style="width: 50px; text-align: center; border: 1px solid #dee2e6;">
                            <button class="btn btn-sm btn-outline-secondary" onclick="cambiarCantidad(${id}, 1)">+</button>
                        </div>
                        <p class="mb-0 fw-bold" style="color: #28a745; font-size: 0.95rem;">$${subtotal.toLocaleString('es-AR', { minimumFractionDigits: 2 })}</p>
                    </div>
                </div>
            `;
        }

        carritoItemsDiv.innerHTML = html;
        totalCarritoSpan.textContent = '$' + total.toLocaleString('es-AR', { minimumFractionDigits: 2 });
    }

    function cambiarCantidad(id, cambio) {
        if (!carrito[id]) return;
        
        const nuevaCantidad = carrito[id].cantidad + cambio;
        if (nuevaCantidad <= 0) {
            eliminarDelCarrito(id);
        } else if (nuevaCantidad <= carrito[id].stock) {
            carrito[id].cantidad = nuevaCantidad;
            actualizarCarrito();
        } else {
            alert('Stock insuficiente');
        }
    }

    function eliminarDelCarrito(id) {
        delete carrito[id];
        actualizarCarrito();
    }

    function irAPagar() {
        // Abre el modal solo si hay productos y restablece los campos de un cobro nuevo.
        if (Object.keys(carrito).length === 0) {
            alert('El carrito está vacío');
            return;
        }

        const total = Object.values(carrito).reduce(
            (acumulado, item) => acumulado + item.precio * item.cantidad,
            0
        );
        document.getElementById('totalModalPago').textContent = '$' + total.toLocaleString('es-AR', {
            minimumFractionDigits: 2
        });

        document.querySelectorAll('input[name="metodoPago"]').forEach(opcion => {
            opcion.checked = false;
            opcion.disabled = false;
        });
        document.querySelectorAll('.payment-option').forEach(opcion => opcion.classList.remove('selected'));

        document.getElementById('mensajeMetodoPago').classList.add('d-none');
        const botonConfirmar = document.getElementById('confirmarMetodoPago');
        botonConfirmar.disabled = false;
        botonConfirmar.textContent = 'Elegir método';
        botonConfirmar.classList.remove('d-none');
        document.getElementById('calculadoraEfectivo').classList.add('d-none');
        document.getElementById('calculadoraTarjeta').classList.add('d-none');
        document.getElementById('resumenQr').classList.add('d-none');
        document.getElementById('totalCompraQr').textContent = formatoMoneda(totalCarritoEnCentavos());
        document.getElementById('porcentajeTarjeta').value = '';
        document.getElementById('porcentajeTarjeta').disabled = false;
        document.getElementById('totalCalculadoraEfectivo').textContent = formatoMoneda(totalCarritoEnCentavos());
        importeRecibido = '';
        actualizarCalculadoraEfectivo();
        actualizarCalculadoraTarjeta();
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalPago')).show();
    }

    function seleccionarMetodoPago(metodo) {
        // Muestra la calculadora de efectivo, tarjeta o QR según el método elegido.
        const esEfectivo = metodo === 'Efectivo';
        const esTarjeta = metodo === 'Tarjeta';
        const esQr = metodo === 'QR';
        document.querySelectorAll('.payment-option').forEach(contenedor => {
            const radio = contenedor.querySelector('input[name="metodoPago"]');
            contenedor.classList.toggle('selected', radio.value === metodo);
        });
        document.getElementById('calculadoraEfectivo').classList.toggle('d-none', !esEfectivo);
        document.getElementById('calculadoraTarjeta').classList.toggle('d-none', !esTarjeta);
        document.getElementById('resumenQr').classList.toggle('d-none', !esQr);
        document.getElementById('totalCompraQr').textContent = formatoMoneda(totalCarritoEnCentavos());
        document.getElementById('mensajeMetodoPago').classList.add('d-none');
        document.getElementById('confirmarMetodoPago').textContent = esEfectivo
            ? 'Confirmar efectivo'
            : (esTarjeta ? 'Confirmar tarjeta' : 'Elegir método');

        if (!esEfectivo) {
            importeRecibido = '';
        }
        if (!esTarjeta) {
            document.getElementById('porcentajeTarjeta').value = '';
        }
        document.getElementById('porcentajeTarjeta').disabled = false;
        actualizarCalculadoraEfectivo();
        actualizarCalculadoraTarjeta();
    }

    function teclearImporte(tecla) {
        if (tecla === 'limpiar') {
            importeRecibido = '';
        } else if (tecla === 'borrar') {
            importeRecibido = importeRecibido.slice(0, -1);
        } else if (tecla === ',') {
            if (!importeRecibido.includes(',')) {
                importeRecibido = importeRecibido || '0';
                importeRecibido += ',';
            }
        } else if (tecla === '00') {
            if (importeRecibido.includes(',')) {
                const decimales = importeRecibido.split(',')[1];
                if (decimales.length > 0) return;
                importeRecibido += '00';
            } else {
                importeRecibido = String(Number(importeRecibido || 0) * 100);
            }
        } else if (/^\d$/.test(tecla)) {
            const decimales = importeRecibido.split(',')[1] || '';
            if (importeRecibido.includes(',') && decimales.length >= 2) return;
            importeRecibido = (importeRecibido === '0' ? '' : importeRecibido) + tecla;
        }

        actualizarCalculadoraEfectivo();
    }

    function actualizarCalculadoraEfectivo() {
        // Compara el importe recibido con el total y muestra lo que falta o el vuelto.
        const total = totalCarritoEnCentavos();
        const recibido = centavosDeImporte(importeRecibido);
        const salidaRecibido = document.getElementById('dineroRecibido');
        const salidaVuelto = document.getElementById('vueltoCalculado');

        if (!salidaRecibido || !salidaVuelto) return;

        salidaRecibido.textContent = formatoMoneda(recibido);
        salidaVuelto.classList.remove('text-danger');

        if (!importeRecibido) {
            salidaVuelto.textContent = 'Ingresa el dinero recibido';
        } else if (recibido < total) {
            salidaVuelto.textContent = 'Faltan ' + formatoMoneda(total - recibido);
            salidaVuelto.classList.add('text-danger');
        } else {
            salidaVuelto.textContent = formatoMoneda(recibido - total);
        }
    }

    function calcularVuelto() {
        actualizarCalculadoraEfectivo();
    }

    function calcularRecargoTarjeta() {
        // Calcula porcentaje y total de tarjeta en centavos para conservar precisión.
        const campoPorcentaje = document.getElementById('porcentajeTarjeta');
        const porcentajeValido = campoPorcentaje.value.trim() !== ''
            && Number.isFinite(Number(campoPorcentaje.value))
            && Number(campoPorcentaje.value) >= 0;
        const porcentaje = porcentajeValido ? Number(campoPorcentaje.value) : 0;
        const subtotal = totalCarritoEnCentavos();
        const recargo = porcentajeValido ? Math.round(subtotal * porcentaje / 100) : 0;

        return { porcentajeValido, porcentaje, subtotal, recargo, total: subtotal + recargo };
    }

    function actualizarCalculadoraTarjeta() {
        const salidaSubtotal = document.getElementById('subtotalTarjeta');
        const salidaPorcentaje = document.getElementById('porcentajeMostrado');
        const salidaRecargo = document.getElementById('importeRecargoTarjeta');
        const salidaTotal = document.getElementById('totalConTarjeta');

        if (!salidaSubtotal || !salidaPorcentaje || !salidaRecargo || !salidaTotal) return;

        const calculo = calcularRecargoTarjeta();
        salidaSubtotal.textContent = formatoMoneda(calculo.subtotal);
        salidaPorcentaje.textContent = calculo.porcentajeValido
            ? calculo.porcentaje.toLocaleString('es-AR') + '%'
            : 'sin elegir';
        salidaRecargo.textContent = formatoMoneda(calculo.recargo);
        salidaTotal.textContent = calculo.porcentajeValido
            ? formatoMoneda(calculo.total)
            : 'Ingresa un porcentaje';
    }

    async function confirmarMetodoPago() {
        // Valida el método y envía productos y pago como JSON al servidor.
        const opcionElegida = document.querySelector('input[name="metodoPago"]:checked');

        if (!opcionElegida) {
            alert('Selecciona efectivo, tarjeta o QR.');
            return;
        }

        if (opcionElegida.value === 'Efectivo' && centavosDeImporte(importeRecibido) < totalCarritoEnCentavos()) {
            alert('El dinero recibido debe ser igual o mayor al total a pagar.');
            return;
        }

        const calculoTarjeta = opcionElegida.value === 'Tarjeta' ? calcularRecargoTarjeta() : null;
        if (calculoTarjeta && !calculoTarjeta.porcentajeValido) {
            alert('Ingresa un porcentaje válido para calcular el recargo de tarjeta.');
            return;
        }

        const botonConfirmar = document.getElementById('confirmarMetodoPago');
        const mensaje = document.getElementById('mensajeMetodoPago');
        const textoOriginal = botonConfirmar.textContent;
        botonConfirmar.disabled = true;
        botonConfirmar.textContent = 'Guardando venta...';

        const venta = {
            metodoPago: opcionElegida.value,
            porcentajeTarjeta: calculoTarjeta ? calculoTarjeta.porcentaje : 0,
            importeRecibidoCentavos: opcionElegida.value === 'Efectivo'
                ? centavosDeImporte(importeRecibido)
                : 0,
            productos: Object.entries(carrito).map(([id, item]) => ({
                idProducto: Number(id),
                cantidad: item.cantidad
            }))
        };

        try {
            const respuesta = await fetch('procesar_venta.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': csrfTienda
                },
                body: JSON.stringify(venta)
            });
            const contenidoRespuesta = await respuesta.text();
            let resultado;
            try {
                resultado = JSON.parse(contenidoRespuesta);
            } catch (errorJson) {
                throw new Error('El servidor devolvió una respuesta no válida. Revisa la conexión a la base de datos y vuelve a intentar.');
            }

            if (!respuesta.ok || !resultado.ok) {
                throw new Error(resultado.mensaje || 'No se pudo guardar la venta.');
            }

            const detalleVuelto = opcionElegida.value === 'Efectivo'
                ? ' Vuelto: ' + formatoMoneda(resultado.vueltoCentavos) + '.'
                : '';
            const detalleRecargo = resultado.recargoCentavos > 0
                ? ' Recargo: ' + formatoMoneda(resultado.recargoCentavos) + '.'
                : '';
            mensaje.textContent = 'Venta #' + resultado.idVenta + ' guardada. Total: '
                + formatoMoneda(resultado.totalCentavos) + '.' + detalleRecargo + detalleVuelto;
            mensaje.classList.remove('d-none');

            const mensajeGlobal = document.getElementById('mensajeVentaGlobal');
            mensajeGlobal.textContent = mensaje.textContent;
            mensajeGlobal.classList.remove('d-none');

            document.querySelectorAll('input[name="metodoPago"]').forEach(opcion => {
                opcion.disabled = true;
            });
            document.getElementById('porcentajeTarjeta').disabled = true;
            botonConfirmar.classList.add('d-none');

            carrito = {};
            actualizarCarrito();
            bootstrap.Modal.getOrCreateInstance(document.getElementById('modalPago')).hide();
        } catch (error) {
            alert(error.message);
            botonConfirmar.disabled = false;
            botonConfirmar.textContent = textoOriginal;
        }
    }

    function limpiarCarrito() {
        // Vacía el carrito solo después de confirmar la acción.
        if (Object.keys(carrito).length === 0) {
            alert('El carrito ya está vacío');
            return;
        }
        if (confirm('¿Estás seguro de que deseas limpiar el carrito?')) {
            carrito = {};
            actualizarCarrito();
        }
    }
</script>
<!-- Script para carrito -->
<!-- [ Carrito ] -->
<!-- ===== FIN 6: LOGICA DEL CARRITO Y COBRO ===== -->

<!-------------------------------------------- [ SCRIPT NUMERO 001 ] -------------------------------------------->

<!-------------------------------------------- [ SCRIPT NUMERO 002 ] -------------------------------------------->

<!-- ===== INICIO 7: FILTRAR TARJETAS DE PRODUCTOS ===== -->
<!-- Este script oculta o muestra tarjetas según el texto y campo seleccionados. -->
<!-- [ Tabla de busqueda de productos ] -->
<!-- Script: filtrado de cards por ID / Nombre / Código -->
<script>
document.addEventListener('DOMContentLoaded', function () {
    const searchBox = document.getElementById('searchBox');
    const searchField = document.getElementById('searchField');
    const cards = document.querySelectorAll('.col-md');

    if (!cards || !searchBox || !searchField) return;

    function normalize(text) {
        return text.normalize('NFD').replace(/\p{Diacritic}/gu, '').toLowerCase();
    }

    function filterCards() {
        const query = normalize(searchBox.value.trim());
        const field = searchField.value;

        // Recorremos cada card de producto
        cards.forEach(card => {
            const titleEl = card.querySelector('h6.card-title');
            const codigoEl = Array.from(card.querySelectorAll('p')).find(p => p.textContent.includes('Código:'));
            const precioEl = Array.from(card.querySelectorAll('p')).find(p => p.textContent.includes('$'));
            
            const nombre = titleEl ? normalize(titleEl.textContent) : '';
            const codigo = codigoEl ? normalize(codigoEl.textContent.replace('Código:', '')) : '';
            const precio = precioEl ? normalize(precioEl.textContent) : '';

            let match = false;
            if (query === '') {
                match = true;
            } else if (field === 'all') {
                match = nombre.includes(query) || codigo.includes(query);
            } else if (field === 'nombre') {
                match = nombre.includes(query);
            } else if (field === 'codigo') {
                match = codigo.includes(query);
            }

            card.style.display = match ? '' : 'none';
        });
    }

    searchBox.addEventListener('input', filterCards);
    searchField.addEventListener('change', filterCards);
});
</script>
<!-- Script: filtrado de cards por ID / Nombre / Código -->
<!-- [ Tabla de busqueda de productos ] -->
<!-- ===== FIN 7: FILTRAR TARJETAS ===== -->

<!-------------------------------------------- [ SCRIPT NUMERO 002 ] -------------------------------------------->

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