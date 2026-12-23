<?php
require_once __DIR__ . '/ajustes.php';

function wompi_is_https(): bool {
    if (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') {
        return true;
    }
    return ($_SERVER['REQUEST_SCHEME'] ?? '') === 'https' || (int)($_SERVER['SERVER_PORT'] ?? 0) === 443;
}

function wompi_config(?string $requestedEnv = null): ?array {
    try {
        $settings = wompi_settings();
    } catch (RuntimeException $e) {
        return null;
    }
    $env = $requestedEnv ?? $settings['active'];
    $profile = $settings['profiles'][$env] ?? [];
    if (!wompi_profile_valid($profile) || ($env === 'prod' && !wompi_is_https())) return null;
    return $profile;
}

function wompi_cart_reference(array $items): ?string {
    $config = wompi_config();
    if (!$items || !$config || empty($_SESSION['cliente_id'])) {
        unset($_SESSION['wompi_cart']);
        return null;
    }
    $lines = [];
    foreach ($items as $item) {
        $lines[$item['id']] = [$item['precio'], $item['cantidad']];
    }
    ksort($lines);
    $hash = hash('sha256', json_encode([$config['PUBLIC_KEY'], $_SESSION['cliente_id'], $lines]));
    if (($_SESSION['wompi_cart']['hash'] ?? '') !== $hash) {
        $_SESSION['wompi_cart'] = ['hash' => $hash, 'ref' => 'DB-' . bin2hex(random_bytes(16))];
    }
    return $_SESSION['wompi_cart']['ref'];
}

function wompi_start(array $cart): void {
    $config = wompi_config();
    $ref = $cart['payment_ref'];
    if (!$config || !$ref) {
        http_response_code(409);
        exit('Actualiza el carrito y revisa el total antes de pagar.');
    }
    require __DIR__ . '/../conexion.php';
    $items = [];
    foreach ($cart['items'] as $line) {
        $items[] = array_intersect_key($line, array_flip(['id', 'nombre', 'precio', 'cantidad', 'subtotal']));
    }
    $snapshot = json_encode($items, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    $amount = $cart['total'] * 100;
    $customer = (int)($_SESSION['cliente_id'] ?? 0);
    try {
        $insert = $conn->prepare('INSERT INTO wompi_pedidos (referencia, ambiente, cliente_id, centavos, productos) VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE referencia=referencia');
        $insert->bind_param('ssiis', $ref, $config['env'], $customer, $amount, $snapshot);
        $insert->execute();
        $read = $conn->prepare('SELECT estado FROM wompi_pedidos WHERE referencia=? AND ambiente=? AND cliente_id=? AND centavos=?');
        $read->bind_param('ssii', $ref, $config['env'], $customer, $amount);
        $read->execute();
        $read->bind_result($status);
        if (!$read->fetch()) {
            http_response_code(409);
            exit('Actualiza el carrito antes de continuar.');
        }
    } catch (mysqli_sql_exception $e) {
        http_response_code(503);
        exit('El pago no está disponible en este momento.');
    }
    $return = $config['base'] . '/pagos/resultado?ref=' . $ref;
    if ($status !== 'CREATED') {
        header('Location: ' . $return, true, 303);
        exit;
    }
    $expires = gmdate('Y-m-d\TH:i:s.000\Z', time() + 1800);
    $params = [
        'public-key' => $config['PUBLIC_KEY'], 'reference' => $ref,
        'amount-in-cents' => $amount, 'currency' => 'COP', 'expiration-time' => $expires,
        'signature:integrity' => hash('sha256', $ref . $amount . 'COP' . $expires . $config['INTEGRITY_SECRET']),
        'redirect-url' => $return,
    ];
    header('Cache-Control: no-store');
    header('Location: https://checkout.wompi.co/p/?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986), true, 303);
    exit;
}

function wompi_signed_event(array $event, array $config): bool {
    $signature = $event['signature'] ?? [];
    $properties = $signature['properties'] ?? null;
    if (($event['environment'] ?? '') !== $config['env'] || !is_array($properties)
        || !in_array('transaction.id', $properties, true) || !is_int($event['timestamp'] ?? null)
        || !is_string($signature['checksum'] ?? null)) {
        return false;
    }
    $values = '';
    foreach ($properties as $path) {
        if (!is_string($path)) return false;
        $value = $event['data'] ?? null;
        foreach (explode('.', $path) as $key) {
            if (!is_array($value) || !array_key_exists($key, $value)) return false;
            $value = $value[$key];
        }
        if (!is_int($value) && !is_string($value)) return false;
        $values .= $value;
    }
    return hash_equals(hash('sha256', $values . $event['timestamp'] . $config['EVENTS_SECRET']), strtolower($signature['checksum']));
}

// La notificación identifica la transacción. La API autenticada confirma sus datos.
function wompi_fetch_transaction(string $id, array $config): array {
    $host = $config['env'] === 'prod' ? 'production.wompi.co' : 'sandbox.wompi.co';
    $curl = curl_init('https://' . $host . '/v1/transactions/' . rawurlencode($id));
    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 3, CURLOPT_TIMEOUT => 10,
        CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $config['PRIVATE_KEY']],
    ]);
    $body = curl_exec($curl);
    if (!is_string($body) || curl_getinfo($curl, CURLINFO_RESPONSE_CODE) !== 200) {
        throw new RuntimeException('Consulta de pago no disponible');
    }
    $data = json_decode($body, true)['data'] ?? [];
    if (($data['id'] ?? null) !== $id || !is_string($data['reference'] ?? null)
        || !is_int($data['amount_in_cents'] ?? null) || !isset($data['currency'], $data['status'])) {
        throw new RuntimeException('Respuesta de pago incompleta');
    }
    return $data;
}

function wompi_apply_transaction(mysqli $conn, array $tx, string $env): void {
    if ($tx['currency'] !== 'COP' || !in_array($tx['status'], ['APPROVED', 'DECLINED', 'VOIDED', 'ERROR', 'PENDING'], true)) return;
    // La actualización atómica evita que un reintento atrasado revierta una aprobación o anulación.
    $sql = "UPDATE wompi_pedidos SET estado=?, transaccion=? WHERE referencia=? AND ambiente=? AND centavos=?
        AND (
            (estado IN ('CREATED','PENDING') AND (transaccion IS NULL OR transaccion=?))
            OR (estado IN ('PENDING','DECLINED','ERROR') AND ? IN ('APPROVED','VOIDED'))
            OR (estado='APPROVED' AND transaccion=? AND ?='VOIDED')
        )";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('ssssissss', $tx['status'], $tx['id'], $tx['reference'], $env, $tx['amount_in_cents'], $tx['id'], $tx['status'], $tx['id'], $tx['status']);
    $stmt->execute();
    // La factura del cliente refleja el estado real del pago.
    try {
        require_once __DIR__ . '/pedidos_lib.php';
        $actual = $conn->prepare('SELECT estado FROM wompi_pedidos WHERE referencia=? AND ambiente=?');
        $actual->bind_param('ss', $tx['reference'], $env);
        $actual->execute();
        $actual->bind_result($estadoFinal);
        if ($actual->fetch()) { $actual->close(); pedido_sync_wompi($conn, $tx['reference'], $estadoFinal); }
    } catch (Throwable $e) {
        error_log('Pedidos: no se pudo sincronizar el pago con la factura.');
    }
}
