<?php
require __DIR__ . '/wompi.php';
header('Cache-Control: no-store');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST', true, 405);
    exit;
}
$env = $_GET['ambiente'] ?? '';
if (!in_array($env, ['test', 'prod'], true)) { http_response_code(404); exit; }
$config = wompi_config($env);
if (!$config) { http_response_code(503); exit; }
if (($_GET['ambiente'] ?? '') !== $config['env']) { http_response_code(404); exit; }
$body = file_get_contents('php://input', false, null, 0, 65537);
if (strlen($body) > 65536) { http_response_code(413); exit; }
$event = json_decode($body, true);
if (!is_array($event)) { http_response_code(400); exit; }
if (($event['event'] ?? '') !== 'transaction.updated') exit;
if (!wompi_signed_event($event, $config)) { http_response_code(403); exit; }
$id = $event['data']['transaction']['id'] ?? null;
if (!is_string($id) || !preg_match('/^[A-Za-z0-9_-]{1,100}$/D', $id)) { http_response_code(400); exit; }
try {
    $transaction = wompi_fetch_transaction($id, $config);
    require __DIR__ . '/../conexion.php';
    wompi_apply_transaction($conn, $transaction, $config['env']);
} catch (Throwable $e) {
    error_log('Wompi: verificación temporalmente no disponible.');
    http_response_code(503);
}
