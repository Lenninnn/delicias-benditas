<?php
require_once __DIR__ . "/db_connection.php";

try {
    $conn = delicias_db_connect();
} catch (mysqli_sql_exception $e) {
    error_log("Delicias Benditas: conexión MySQL fallida (" . $e->getCode() . ").");
    http_response_code(503);
    exit("El servicio no está disponible en este momento. Intenta de nuevo más tarde.");
}
