<?php
@ini_set("display_errors", "0");
@ini_set("display_startup_errors", "0");
@ini_set("log_errors", "1");

function delicias_env(string $key, ?string $default = null): ?string {
    static $fileConfig = null;
    if ($fileConfig === null) {
        $fileConfig = [];
        $candidates = [];
        $docRoot = realpath((string)($_SERVER["DOCUMENT_ROOT"] ?? ""));
        if ($docRoot && $docRoot !== "/") {
            $candidates[] = dirname($docRoot) . "/delicias-env.php";
        }
        $candidates[] = dirname(__DIR__) . "/delicias-env.php";

        foreach (array_unique($candidates) as $configPath) {
            if (@is_file($configPath) && @is_readable($configPath)) {
                $loaded = require $configPath;
                if (is_array($loaded)) {
                    $fileConfig = $loaded;
                    break;
                }
            }
        }
    }

    if (array_key_exists($key, $fileConfig) && $fileConfig[$key] !== null) {
        return (string) $fileConfig[$key];
    }

    foreach ([$key, "REDIRECT_" . $key] as $candidate) {
        $val = getenv($candidate);
        if ($val !== false) {
            return $val;
        }
        if (isset($_ENV[$candidate])) {
            return (string) $_ENV[$candidate];
        }
        if (isset($_SERVER[$candidate])) {
            return (string) $_SERVER[$candidate];
        }
    }

    return $default;
}

function delicias_db_connect(): mysqli {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $host = delicias_env("DELICIAS_DB_HOST") ?: "localhost";
    $user = delicias_env("DELICIAS_DB_USER");
    $pass = delicias_env("DELICIAS_DB_PASSWORD");
    $name = delicias_env("DELICIAS_DB_NAME") ?: "delicias_web";
    $port = delicias_env("DELICIAS_DB_PORT");
    $socket = delicias_env("DELICIAS_DB_SOCKET") ?: null;

    $conn = new mysqli(
        $host,
        ($user !== null && $user !== "") ? $user : ini_get("mysqli.default_user"),
        $pass !== null ? $pass : ini_get("mysqli.default_pw"),
        $name,
        (int) (($port !== null && $port !== "") ? $port : (ini_get("mysqli.default_port") ?: 3306)),
        $socket
    );
    $conn->set_charset("utf8mb4");
    return $conn;
}
