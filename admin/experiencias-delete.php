<?php
require_once __DIR__ . "/auth-admin.php";
require_admin();

$wantsJson = stripos($_SERVER["HTTP_ACCEPT"] ?? "", "application/json") !== false
  || strtolower($_SERVER["HTTP_X_REQUESTED_WITH"] ?? "") === "xmlhttprequest";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
  if ($wantsJson) {
    http_response_code(405);
    header("Content-Type: application/json; charset=utf-8");
    echo json_encode(["ok" => false, "message" => "Método no permitido."], JSON_UNESCAPED_UNICODE);
    exit;
  }
  header("Location: admin-experiencias");
  exit;
}

verify_auth_form();
require_once __DIR__ . "/../conexion.php";

$id = isset($_POST["id"]) ? (int) $_POST["id"] : 0;
$deleted = false;

if ($id > 0) {
  $stmt = $conn->prepare("SELECT archivo FROM experiencias WHERE id = ?");
  $stmt->bind_param("i", $id);
  $stmt->execute();
  $result = $stmt->get_result();
  $item = $result->fetch_assoc();
  $stmt->close();

  if ($item) {
    $uploadsRoot = realpath(__DIR__ . "/../uploads/experiencias");
    $filePath = realpath(__DIR__ . "/../" . ltrim((string)$item["archivo"], "/"));

    $deleteStmt = $conn->prepare("DELETE FROM experiencias WHERE id = ?");
    $deleteStmt->bind_param("i", $id);

    if ($deleteStmt->execute()) {
      $deleted = true;
      if ($uploadsRoot && $filePath && strpos($filePath, $uploadsRoot . DIRECTORY_SEPARATOR) === 0 && is_file($filePath)) {
        @unlink($filePath);
      }
    }

    $deleteStmt->close();
  }
}

if ($wantsJson) {
  header("Content-Type: application/json; charset=utf-8");
  echo json_encode([
    "ok" => $deleted,
    "id" => $id,
    "message" => $deleted ? "Experiencia eliminada correctamente." : "No se encontró el contenido a eliminar.",
  ], JSON_UNESCAPED_UNICODE);
  exit;
}

header("Location: admin-experiencias" . ($deleted ? "?eliminado=1" : ""));
exit;
