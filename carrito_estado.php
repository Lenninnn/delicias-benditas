<?php
require_once __DIR__ . "/sesion.php";

header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");

$carrito = $_SESSION["carrito"] ?? [];
$unidades = 0;

foreach ($carrito as $cantidad) {
    $unidades += max(0, (int)$cantidad);
}

$loggedIn = isset($_SESSION["cliente_id"]);
$flash = null;
if ($loggedIn && !empty($_SESSION["cliente_flash"]) && is_array($_SESSION["cliente_flash"])) {
    $flash = $_SESSION["cliente_flash"];
    unset($_SESSION["cliente_flash"]);
}

echo json_encode([
    "logged_in" => $loggedIn,
    "nombre" => $loggedIn ? (string)($_SESSION["cliente_nombre"] ?? "") : "",
    "correo" => $loggedIn ? (string)($_SESSION["cliente_correo"] ?? "") : "",
    "unidades" => $unidades,
    "flash" => $flash,
], JSON_UNESCAPED_UNICODE);
