<?php
require_once __DIR__ . "/../sesion.php";
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ./");
    exit;
}
verify_auth_form();

foreach (["primer_nombre", "segundo_nombre", "primer_apellido", "segundo_apellido", "documento", "correo", "password", "confirm_password", "telefono", "direccion", "ciudad"] as $campo) {
    if (isset($_POST[$campo]) && !is_string($_POST[$campo])) {
        http_response_code(400);
        exit("Los datos de registro no son válidos.");
    }
}

$primer_nombre     = trim($_POST["primer_nombre"] ?? "");
$segundo_nombre    = trim($_POST["segundo_nombre"] ?? "");
$primer_apellido   = trim($_POST["primer_apellido"] ?? "");
$segundo_apellido  = trim($_POST["segundo_apellido"] ?? "");
$documento         = trim($_POST["documento"] ?? "");
$correo            = trim($_POST["correo"] ?? "");
$password          = $_POST["password"] ?? "";
$confirm_password  = $_POST["confirm_password"] ?? "";
$telefono          = mb_substr(trim($_POST["telefono"] ?? ""), 0, 30);
$direccion         = mb_substr(trim($_POST["direccion"] ?? ""), 0, 255);
$ciudad            = mb_substr(trim($_POST["ciudad"] ?? ""), 0, 100);

if (
    empty($primer_nombre) ||
    empty($primer_apellido) ||
    empty($documento) ||
    empty($correo) ||
    empty($password) ||
    empty($confirm_password)
) {
    die("Todos los campos obligatorios deben estar completos.");
}

if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
    die("El correo no es válido.");
}

if ($password !== $confirm_password) {
    die("Las contraseñas no coinciden.");
}

if (strlen($password) < 6) {
    die("La contraseña debe tener mínimo 6 caracteres.");
}

if (strlen($password) > 72 || strpos($password, "\0") !== false) {
    exit("Elige una contraseña válida de hasta 72 bytes.");
}

require __DIR__ . "/../conexion.php";
$password_hash = password_hash($password, PASSWORD_DEFAULT);

$sql = "INSERT INTO clientes (
    primer_nombre,
    segundo_nombre,
    primer_apellido,
    segundo_apellido,
    documento,
    correo,
    password_hash,
    estado,
    telefono,
    direccion,
    ciudad
) VALUES (?, ?, ?, ?, ?, ?, ?, 'activo', NULLIF(?, ''), NULLIF(?, ''), NULLIF(?, ''))";

try {
    $stmt = $conn->prepare($sql);

    $stmt->bind_param(
        "ssssssssss",
        $primer_nombre,
        $segundo_nombre,
        $primer_apellido,
        $segundo_apellido,
        $documento,
        $correo,
        $password_hash,
        $telefono,
        $direccion,
        $ciudad
    );

    $stmt->execute();
} catch (mysqli_sql_exception $e) {
    http_response_code($e->getCode() === 1062 ? 409 : 503);
    exit("No se pudo completar el registro. Revisa tus datos o intenta más tarde.");
}

session_regenerate_id(true);
unset($_SESSION["auth_form_token"]);
$_SESSION["cliente_id"] = $stmt->insert_id;
$_SESSION["cliente_nombre"] = $primer_nombre;
$_SESSION["cliente_documento"] = $documento;
$_SESSION["cliente_correo"] = $correo;

require_once __DIR__ . "/../pagos/pedidos_lib.php";
pedido_vincular_invitado((int)$_SESSION["cliente_id"]);

$_SESSION["cliente_flash"] = [
    "tipo" => "registro",
    "titulo" => "¡Cuenta creada con éxito!",
    "texto" => "Bienvenido, {$primer_nombre}. Ya tienes sesión iniciada y tus pedidos quedarán guardados en tu cuenta.",
];

$destino = ($_SESSION["volver_a"] ?? "") === "pagos/checkout"
    ? "../pagos/checkout?bienvenido=1"
    : "../pagos/mis-pedidos?bienvenido=1";
unset($_SESSION["volver_a"]);
header("Location: " . $destino);
exit;
