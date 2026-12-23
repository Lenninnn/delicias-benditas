<?php
@ini_set("display_errors", "0");
@ini_set("display_startup_errors", "0");
@ini_set("log_errors", "1");

if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER["HTTPS"]) && strtolower((string)$_SERVER["HTTPS"]) !== "off")
        || (($_SERVER["REQUEST_SCHEME"] ?? "") === "https")
        || ((int)($_SERVER["SERVER_PORT"] ?? 0) === 443)
        || (strtolower((string)($_SERVER["HTTP_X_FORWARDED_PROTO"] ?? "")) === "https");

    session_start([
        "use_strict_mode" => 1,
        "use_only_cookies" => 1,
        "cookie_httponly" => true,
        "cookie_secure" => $isHttps,
        "cookie_samesite" => "Lax",
    ]);
}

function auth_form_token(): string {
    if (empty($_SESSION["auth_form_token"])) {
        $_SESSION["auth_form_token"] = bin2hex(random_bytes(32));
    }
    return $_SESSION["auth_form_token"];
}

function verify_auth_form(): void {
    $submitted = $_POST["auth_token"] ?? null;
    if (!is_string($submitted) || !isset($_SESSION["auth_form_token"]) ||
        !hash_equals($_SESSION["auth_form_token"], $submitted)) {
        http_response_code(403);
        exit("El formulario ha caducado. Vuelve a abrir la página e intenta de nuevo.");
    }
}
