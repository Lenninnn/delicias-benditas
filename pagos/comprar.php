<?php
require_once __DIR__ . '/../sesion.php';
require_once __DIR__ . '/wompi.php';
header('Cache-Control: no-store');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST', true, 405);
    exit;
}
$config = wompi_config();
if (!$config) {
    http_response_code(503);
    exit('El pago en línea aún no está disponible. Vuelve a intentarlo más tarde.');
}
// El catálogo envía el token de sesión. La portada estática usa un POST del mismo origen.
if (isset($_POST['auth_token'])) {
    verify_auth_form();
} elseif (($_SERVER['HTTP_SEC_FETCH_SITE'] ?? '') !== 'same-origin') {
    $origin = parse_url($config['base'], PHP_URL_SCHEME) . '://' . parse_url($config['base'], PHP_URL_HOST);
    $port = parse_url($config['base'], PHP_URL_PORT);
    if ($port !== null) $origin .= ':' . $port;
    if (($_SERVER['HTTP_ORIGIN'] ?? '') !== $origin) {
        http_response_code(403);
        exit('Abre la tienda para iniciar la compra.');
    }
}
require __DIR__ . '/catalogo.php';
$id = $_POST['producto_id'] ?? null;
$qty = filter_var($_POST['cantidad'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 99]]);
if (!is_string($id) || !isset($productos_por_id[$id]) || !$qty) {
    http_response_code(400);
    exit('El producto o la cantidad no están disponibles.');
}
$product = $productos_por_id[$id];
if (!empty($product['consultar_whatsapp']) || (int)($product['precio'] ?? 0) <= 0) {
    http_response_code(400);
    exit('Este producto se cotiza directamente por WhatsApp.');
}
$total = $product['precio'] * $qty;
$customer = (int)($_SESSION['cliente_id'] ?? 0);
$key = hash('sha256', json_encode([$config['PUBLIC_KEY'], $customer, $id, $qty, $total]));
$ref = $_SESSION['wompi_direct'][$key] ?? ('DB-' . bin2hex(random_bytes(16)));
$_SESSION['wompi_direct'][$key] = $ref;
if ($customer === 0) $_SESSION['wompi_guest_receipts'][$ref] = true;
wompi_start(['payment_ref' => $ref, 'total' => $total, 'items' => [[
    'id' => $id, 'nombre' => $product['nombre'], 'precio' => $product['precio'],
    'cantidad' => $qty, 'subtotal' => $total,
]]]);
