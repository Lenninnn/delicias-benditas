<?php
require_once __DIR__ . '/../db_connection.php';

const WOMPI_FIELDS = [
    'PUBLIC_KEY' => 'Llave pública',
    'PRIVATE_KEY' => 'Llave privada',
    'INTEGRITY_SECRET' => 'Secreto de integridad',
    'EVENTS_SECRET' => 'Secreto de eventos',
];

function wompi_settings_path(): string {
    $root = realpath(($_SERVER['DOCUMENT_ROOT'] ?? '') ?: dirname(__DIR__));
    if (!$root || $root === '/') throw new RuntimeException('No se encontró el directorio privado de la tienda.');
    // Una instalación en una subcarpeta tiene su propio archivo fuera de la raíz pública.
    $site = substr(hash('sha256', dirname(__DIR__)), 0, 16);
    return dirname($root) . "/.delicias-wompi-$site/settings.json";
}

function wompi_settings(): array {
    $path = wompi_settings_path();
    if (file_exists($path)) {
        $state = json_decode((string)@file_get_contents($path), true);
        if (!is_array($state) || !in_array($state['active'] ?? '', ['test','prod'], true)
            || !is_array($state['profiles'] ?? null) || !is_string($state['revision'] ?? null)) {
            throw new RuntimeException('No se pueden leer los ajustes guardados.');
        }
        return $state;
    }
    $env = delicias_env('WOMPI_ENV') ?: 'test';
    $profile = ['env' => $env, 'base' => rtrim(trim((string)delicias_env('WOMPI_SITE_URL')), '/')];
    foreach (WOMPI_FIELDS as $key => $label) $profile[$key] = trim((string)delicias_env('WOMPI_' . $key));
    return ['revision' => '', 'active' => $env, 'profiles' => [$env => $profile]];
}

function wompi_field_prefixes(string $env): array {
    return [
        'PUBLIC_KEY' => "pub_{$env}_",
        'PRIVATE_KEY' => "prv_{$env}_",
        'INTEGRITY_SECRET' => "{$env}_integrity_",
        'EVENTS_SECRET' => "{$env}_events_",
    ];
}

function wompi_profile_valid(array $profile): bool {
    $env = $profile['env'] ?? '';
    $base = $profile['base'] ?? '';
    if (!in_array($env, ['test','prod'], true) || !filter_var($base, FILTER_VALIDATE_URL)
        || parse_url($base, PHP_URL_SCHEME) !== 'https' || preg_match('/[?#@\\\\]/', $base)) return false;
    foreach (wompi_field_prefixes($env) as $key => $prefix) {
        if (!preg_match('/^' . $prefix . '[A-Za-z0-9_-]{1,250}$/D', $profile[$key] ?? '')) return false;
    }
    return true;
}

/**
 * Devuelve una lista detallada de problemas encontrados en el perfil (vacía si todo está bien).
 * Cada elemento tiene: ['item' => string, 'ok' => bool, 'detail' => string]
 */
function wompi_diagnose_profile(array $profile, string $env): array {
    $checks = [];
    $otherEnv = $env === 'prod' ? 'test' : 'prod';
    $envLabel = $env === 'prod' ? 'Producción' : 'Pruebas (Sandbox)';
    $otherLabel = $otherEnv === 'prod' ? 'Producción' : 'Pruebas (Sandbox)';

    $base = trim((string)($profile['base'] ?? ''));
    if ($base === '') {
        $checks[] = ['item' => 'URL pública de la tienda', 'ok' => false, 'detail' => 'Falta escribir la URL (ej: https://deliciasbenditas.com).'];
    } elseif (preg_match('/[?#@\\\\]/', $base) || stripos($base, '/pagos/eventos') !== false) {
        $checks[] = ['item' => 'URL pública de la tienda', 'ok' => false, 'detail' => 'Escribe solo la dirección raíz (https://deliciasbenditas.com), sin /pagos/eventos ni parámetros.'];
    } elseif (!filter_var($base, FILTER_VALIDATE_URL) || parse_url($base, PHP_URL_SCHEME) !== 'https') {
        $checks[] = ['item' => 'URL pública de la tienda', 'ok' => false, 'detail' => 'Debe ser una dirección válida que empiece por https:// (ej: https://deliciasbenditas.com).'];
    } else {
        $checks[] = ['item' => 'URL pública de la tienda', 'ok' => true, 'detail' => $base];
    }

    $prefixes = wompi_field_prefixes($env);
    $otherPrefixes = wompi_field_prefixes($otherEnv);
    foreach (WOMPI_FIELDS as $key => $label) {
        $val = trim((string)($profile[$key] ?? ''));
        $prefix = $prefixes[$key];
        $otherPrefix = $otherPrefixes[$key];
        if ($val === '') {
            $checks[] = ['item' => $label, 'ok' => false, 'detail' => "Falta ingresar esta credencial (debe empezar por {$prefix})."];
        } elseif (strpos($val, $otherPrefix) === 0) {
            $checks[] = ['item' => $label, 'ok' => false, 'detail' => "Pegaste una llave de {$otherLabel} ({$otherPrefix}…), pero estás configurando {$envLabel} ({$prefix}…)."];
        } elseif (strpos($val, $prefix) !== 0) {
            $checks[] = ['item' => $label, 'ok' => false, 'detail' => "No coincide con el prefijo esperado ({$prefix}…). Verifica que no la hayas intercambiado con otra llave."];
        } elseif (!preg_match('/^' . $prefix . '[A-Za-z0-9_-]{1,250}$/D', $val)) {
            $checks[] = ['item' => $label, 'ok' => false, 'detail' => "Contiene espacios o caracteres inválidos después de {$prefix}."];
        } else {
            $checks[] = ['item' => $label, 'ok' => true, 'detail' => "Formato válido ({$prefix}…)."];
        }
    }

    return $checks;
}

function wompi_check_merchant(array $profile): string {
    if (!function_exists('curl_init')) {
        throw new RuntimeException('Falta la extensión PHP cURL en el servidor para conectar con Wompi.');
    }
    $host = $profile['env'] === 'prod' ? 'production.wompi.co' : 'sandbox.wompi.co';
    $curl = curl_init("https://$host/v1/merchants/info");
    curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_TIMEOUT => 12,
        CURLOPT_HTTPHEADER => ['x-merchant-public-key: ' . $profile['PUBLIC_KEY']]]);
    $body = curl_exec($curl);
    $curlErr = curl_error($curl);
    $code = (int)curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    if ($body === false || $code === 0) {
        throw new RuntimeException("No se pudo conectar con {$host} desde el hosting" . ($curlErr ? " ({$curlErr})." : '. Revisa la conexión saliente HTTPS del servidor.'));
    }
    $decoded = json_decode((string)$body, true);
    if ($code === 401 || $code === 403 || $code === 404) {
        $envName = $profile['env'] === 'prod' ? 'Producción' : 'Pruebas (Sandbox)';
        throw new RuntimeException("Wompi rechazó la Llave pública (HTTP {$code}). Verifica que copiaste la llave completa y activa de {$envName}.");
    }
    if ($code !== 200 || empty($decoded['data']['presigned_acceptance']['acceptance_token'])) {
        throw new RuntimeException("Wompi respondió de forma inesperada (HTTP {$code}). Intenta nuevamente o revisa la llave pública.");
    }
    return (string)($decoded['data']['name'] ?? '');
}

function wompi_save_profile(array $profile, string $revision, bool $activate = true): void {
    $path = wompi_settings_path();
    $dir = dirname($path);
    if (!is_dir($dir) && !@mkdir($dir, 0700) && !is_dir($dir)) {
        throw new RuntimeException('PHP necesita permiso para crear su carpeta privada junto a la raíz pública.');
    }
    $lock = @fopen($dir . '/settings.lock', 'c');
    if (!$lock || !flock($lock, LOCK_EX)) throw new RuntimeException('No se pudieron bloquear los ajustes.');
    $temp = null;
    try {
        $state = wompi_settings();
        if ($state['revision'] !== $revision) throw new RuntimeException('Los ajustes cambiaron en otra sesión. Recarga la página.');
        $state['profiles'][$profile['env']] = $profile;
        if ($activate || empty($state['profiles'][$state['active']])) $state['active'] = $profile['env'];
        $state['revision'] = bin2hex(random_bytes(16));
        $json = json_encode($state, JSON_THROW_ON_ERROR);
        $temp = tempnam($dir, 'settings-');
        // Copia de seguridad del estado anterior: las credenciales nunca se pierden por un guardado fallido.
        if (file_exists($path)) @copy($path, $dir . '/settings.bak.json');
        if (!$temp || realpath(dirname($temp)) !== realpath($dir) || !chmod($temp, 0600)
            || file_put_contents($temp, $json) !== strlen($json) || !rename($temp, $path)) {
            throw new RuntimeException('No se pudo guardar el archivo privado de Wompi.');
        }
    } finally {
        if ($temp && file_exists($temp)) unlink($temp);
        fclose($lock);
    }
}

// Cambia el ambiente activo (pruebas / producción) sin tocar las credenciales guardadas.
function wompi_set_active(string $env, string $revision): void {
    $path = wompi_settings_path();
    $dir = dirname($path);
    if (!is_dir($dir)) throw new RuntimeException('Aún no hay credenciales guardadas.');
    $lock = @fopen($dir . '/settings.lock', 'c');
    if (!$lock || !flock($lock, LOCK_EX)) throw new RuntimeException('No se pudieron bloquear los ajustes.');
    $temp = null;
    try {
        $state = wompi_settings();
        if ($state['revision'] !== $revision) throw new RuntimeException('Los ajustes cambiaron en otra sesión. Recarga la página.');
        if (!wompi_profile_valid($state['profiles'][$env] ?? [])) throw new DomainException('Guarda primero las credenciales de este ambiente.');
        $state['active'] = $env;
        $state['revision'] = bin2hex(random_bytes(16));
        $json = json_encode($state, JSON_THROW_ON_ERROR);
        @copy($path, $dir . '/settings.bak.json');
        $temp = tempnam($dir, 'settings-');
        if (!$temp || !chmod($temp, 0600) || file_put_contents($temp, $json) !== strlen($json) || !rename($temp, $path)) {
            throw new RuntimeException('No se pudo guardar el archivo privado de Wompi.');
        }
    } finally {
        if ($temp && file_exists($temp)) unlink($temp);
        fclose($lock);
    }
}
