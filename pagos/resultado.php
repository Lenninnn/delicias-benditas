<?php
require_once __DIR__ . '/../sesion.php';
require_once __DIR__ . '/wompi.php';
header('Cache-Control: private, no-store');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'none'; style-src 'self'; base-uri 'none'; frame-ancestors 'none'");
$ref = $_GET['ref'] ?? '';
if (!is_string($ref) || !preg_match('/^DB-[a-f0-9]{32}$/D', $ref)) {
    http_response_code(404);
    exit('Pedido no disponible.');
}
$guest = isset($_SESSION['wompi_guest_receipts'][$ref]);
$customer = $guest ? 0 : (int)($_SESSION['cliente_id'] ?? 0);
if (!$guest && !$customer) {
    http_response_code(403);
    exit('Consulta este pedido desde el navegador o la cuenta que usaste para comprar.');
}
require __DIR__ . '/../conexion.php';
try {
    $stmt = $conn->prepare('SELECT centavos, estado, productos, ambiente FROM wompi_pedidos WHERE referencia=? AND cliente_id=?');
    $stmt->bind_param('si', $ref, $customer);
    $stmt->execute();
    $stmt->bind_result($amount, $status, $snapshot, $env);
    if (!$stmt->fetch()) { http_response_code(404); exit('Pedido no disponible.'); }
    $stmt->close();

    $config = wompi_config($env);
    $txId = $_GET['id'] ?? null;
    if ($config && in_array($status, ['CREATED', 'PENDING'], true) && is_string($txId) && preg_match('/^[A-Za-z0-9_-]{1,100}$/D', $txId)) {
        try {
            $tx = wompi_fetch_transaction($txId, $config);
            if ($tx['reference'] === $ref) {
                wompi_apply_transaction($conn, $tx, $config['env']);
                $refresh = $conn->prepare('SELECT estado FROM wompi_pedidos WHERE referencia=? AND ambiente=? AND cliente_id=?');
                $refresh->bind_param('ssi', $ref, $config['env'], $customer);
                $refresh->execute();
                $refresh->bind_result($updatedStatus);
                if ($refresh->fetch()) {
                    $status = $updatedStatus;
                }
                $refresh->close();
            }
        } catch (Throwable $e) {
            error_log('Wompi: consulta de retorno temporalmente no disponible.');
        }
    }
} catch (mysqli_sql_exception $e) {
    http_response_code(503);
    exit('La consulta del pago no está disponible en este momento.');
}

$pending = in_array($status, ['CREATED', 'PENDING'], true);
if (!$pending && ($_SESSION['wompi_cart']['ref'] ?? '') === $ref) {
    if ($status === 'APPROVED') {
        $ordered = array_column(json_decode($snapshot, true), 'cantidad', 'id');
        if ($ordered == ($_SESSION['carrito'] ?? [])) $_SESSION['carrito'] = [];
    }
    unset($_SESSION['wompi_cart']);
}
if (!$pending) {
    $key = array_search($ref, $_SESSION['wompi_direct'] ?? [], true);
    if ($key !== false) unset($_SESSION['wompi_direct'][$key]);
}
$labels = ['CREATED' => 'Esperando confirmación', 'PENDING' => 'Pago pendiente',
    'APPROVED' => 'Pago aprobado', 'DECLINED' => 'Pago rechazado',
    'VOIDED' => 'Pago anulado', 'ERROR' => 'El pago no se completó'];
?>
<!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Estado del pago | Delicias Benditas</title><link rel="stylesheet" href="../style.css"></head>
<body class="store-page"><main class="store-wrap">
<h1><?= $labels[$status] ?></h1>
<p>Pedido <?= htmlspecialchars($ref) ?></p>
<p>Total del pedido <strong>$<?= number_format($amount / 100, 0, ',', '.') ?> COP</strong></p>
<?php if ($pending): ?>
<p>Estamos esperando la confirmación de Wompi. Puedes volver a consultar este pedido.</p>
<?php $refreshHref = '?ref=' . rawurlencode($ref) . (is_string($txId) && preg_match('/^[A-Za-z0-9_-]{1,100}$/D', $txId) ? '&id=' . rawurlencode($txId) : ''); ?>
<a class="store-btn primary" href="<?= htmlspecialchars($refreshHref) ?>">Actualizar estado</a>
<?php endif; ?>
<?php
try {
    if ($customer) {
        $fq = $conn->prepare('SELECT numero_factura FROM pedidos WHERE wompi_referencia=? AND cliente_id=? LIMIT 1');
        $fq->bind_param('si', $ref, $customer);
    } else {
        $fq = $conn->prepare('SELECT numero_factura FROM pedidos WHERE wompi_referencia=? AND cliente_id IS NULL LIMIT 1');
        $fq->bind_param('s', $ref);
    }
    $fq->execute();
    $fq->bind_result($facturaNum);
    $puedeVerFactura = $fq->fetch() && ($customer || !empty($_SESSION['facturas_invitado'][$facturaNum]));
    $fq->close();
    if ($puedeVerFactura): ?>
<a class="store-btn primary" href="factura?n=<?= rawurlencode($facturaNum) ?>">Ver mi factura</a>
<?php endif; } catch (Throwable $e) {} ?>
<a class="store-btn compact" href="../productos">Volver al catálogo</a>
</main></body></html>
