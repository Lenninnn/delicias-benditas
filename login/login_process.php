<?php
require_once __DIR__ . "/../sesion.php";
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ./");
    exit;
}
verify_auth_form();

$usuario = is_string($_POST["username"] ?? null) ? trim($_POST["username"]) : "";
$password = $_POST["password"] ?? "";

if ($usuario === "" || !is_string($password) || $password === "" || strpos($password, "\0") !== false) {
    die("Debes ingresar documento/correo y contraseña.");
}

require __DIR__ . "/../conexion.php";

$sql = "SELECT id, primer_nombre, documento, correo, password_hash, estado 
        FROM clientes 
        WHERE documento = ? OR correo = ? 
        LIMIT 1";

try {
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $usuario, $usuario);
    $stmt->execute();
    $stmt->bind_result($id, $nombre, $documento, $correo, $hash, $estado);
    $encontrado = $stmt->fetch();
    $stmt->close();
} catch (mysqli_sql_exception $e) {
    http_response_code(503);
    exit("El acceso no está disponible en este momento.");
}

if (!$encontrado || !password_verify($password, $hash) || $estado !== "activo") {
    header("Location: ./?error=acceso", true, 303);
    exit;
}

session_regenerate_id(true);
unset($_SESSION["auth_form_token"]);
$_SESSION["cliente_id"] = $id;
$_SESSION["cliente_nombre"] = $nombre;
$_SESSION["cliente_documento"] = $documento;
$_SESSION["cliente_correo"] = $correo;

require_once __DIR__ . "/../pagos/pedidos_lib.php";
pedido_vincular_invitado((int)$_SESSION["cliente_id"]);

$_SESSION["cliente_flash"] = [
    "tipo" => "login",
    "titulo" => "¡Bienvenido de nuevo, {$nombre}!",
    "texto" => "Tu sesión está activa. Puedes continuar tu pedido o revisar tus facturas.",
];

$destino = ($_SESSION["volver_a"] ?? "") === "pagos/checkout" ? "../pagos/checkout" : "../productos";
unset($_SESSION["volver_a"]);
header("Location: " . $destino);
exit;
?>
