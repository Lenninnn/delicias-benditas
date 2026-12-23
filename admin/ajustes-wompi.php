<?php
require_once __DIR__ . '/auth-admin.php';
require_admin();
require_once __DIR__ . '/../pagos/wompi.php';
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'none'; style-src 'self' https://fonts.googleapis.com; font-src https://fonts.gstatic.com; script-src 'self'; connect-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");

function h(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function wompi_system_diagnostics(string $env, bool $secure, bool $localTest): array {
    $checks = [];

    // 1. HTTPS
    if ($secure) {
        $checks[] = ['item' => 'Conexión segura (HTTPS)', 'ok' => true, 'detail' => 'El panel está cargado correctamente por HTTPS.'];
    } elseif ($localTest) {
        $checks[] = ['item' => 'Conexión segura (HTTPS)', 'ok' => true, 'detail' => 'Modo local detectado (permitido solo para Pruebas).'];
    } else {
        $checks[] = ['item' => 'Conexión segura (HTTPS)', 'ok' => false, 'detail' => 'Debes abrir este panel por https:// para configurar o activar pagos.'];
    }

    // 2. PHP cURL
    if (function_exists('curl_init')) {
        $checks[] = ['item' => 'Extensión PHP cURL', 'ok' => true, 'detail' => 'Habilitada para consultar la API de Wompi.'];
    } else {
        $checks[] = ['item' => 'Extensión PHP cURL', 'ok' => false, 'detail' => 'Falta activar la extensión PHP cURL en tu hosting.'];
    }

    // 3. Base de datos y tabla wompi_pedidos
    try {
        $conn = delicias_db_connect();
        try {
            $conn->query('SELECT referencia, ambiente, centavos, estado, transaccion FROM wompi_pedidos LIMIT 0');
            $checks[] = ['item' => 'Base de datos y tabla wompi_pedidos', 'ok' => true, 'detail' => 'Conexión MySQL activa y tabla wompi_pedidos verificada.'];
        } catch (mysqli_sql_exception $e) {
            $checks[] = ['item' => 'Tabla wompi_pedidos', 'ok' => false, 'detail' => 'Conectó a MySQL, pero falta crear o actualizar la tabla wompi_pedidos (importa pagos/pedidos.sql).'];
        }
    } catch (Throwable $e) {
        $checks[] = ['item' => 'Conexión a MySQL', 'ok' => false, 'detail' => 'No se pudo conectar a la base de datos. Revisa delicias-env.php fuera de public_html.'];
    }

    // 4. Carpeta privada fuera de public_html
    try {
        $path = wompi_settings_path();
        $dir = dirname($path);
        $parent = dirname($dir);
        $writable = is_dir($dir) ? is_writable($dir) : is_writable($parent);
        if ($writable) {
            $checks[] = ['item' => 'Almacenamiento privado', 'ok' => true, 'detail' => 'Directorio privado fuera de public_html con permisos de escritura.'];
        } else {
            $checks[] = ['item' => 'Almacenamiento privado', 'ok' => false, 'detail' => 'PHP no tiene permisos de escritura fuera de public_html para guardar las llaves.'];
        }
    } catch (Throwable $e) {
        $checks[] = ['item' => 'Almacenamiento privado', 'ok' => false, 'detail' => $e->getMessage()];
    }

    return $checks;
}

try {
    $settings = wompi_settings();
} catch (RuntimeException $e) {
    http_response_code(503);
    exit('No se pudieron leer los ajustes privados de Wompi.');
}

$env = $_GET['ambiente'] ?? $settings['active'];
if (!in_array($env, ['test', 'prod'], true)) { http_response_code(400); exit('Ambiente inválido.'); }
$profile = $settings['profiles'][$env] ?? [];
$base = $profile['base'] ?? ($settings['profiles'][$settings['active']]['base'] ?? '');
$error = '';
$message = $_SESSION['wompi_notice'] ?? '';
unset($_SESSION['wompi_notice']);
$secure = wompi_is_https();
$localTest = $env === 'test' && in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1','::1'], true)
    && in_array(parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST), ['localhost','127.0.0.1','[::1]'], true);
$diagnosticChecks = null;

function wompi_admin_password_ok(): void {
    $conn = delicias_db_connect();
    $stmt = $conn->prepare('SELECT password FROM admins WHERE id=?');
    $stmt->bind_param('i', $_SESSION['admin_id']);
    $stmt->execute();
    $stmt->bind_result($hash);
    $pass = $_POST['admin_password'] ?? '';
    if (!$stmt->fetch() || !is_string($pass) || $pass === '' || !password_verify($pass, $hash)) {
        throw new DomainException('Contraseña de administrador incorrecta o vacía.');
    }
    $stmt->close();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_auth_form();
    try {
        $action = $_POST['action'] ?? '';
        if (!in_array($action, ['check','save','activate','switch'], true)) throw new DomainException('Acción inválida.');

        // Cambiar el ambiente activo sin tocar las credenciales ya guardadas.
        if ($action === 'switch') {
            $target = $_POST['switch_to'] ?? '';
            if (!in_array($target, ['test','prod'], true)) throw new DomainException('Ambiente inválido.');
            $targetLocal = $target === 'test' && in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1','::1'], true);
            if (!$secure && !$targetLocal) throw new DomainException('Abre el administrador por HTTPS para cambiar el ambiente.');
            if ($target === 'prod' && empty($_POST['confirm_live'])) throw new DomainException('Marca la casilla confirmando que deseas habilitar cobros reales.');
            wompi_admin_password_ok();
            $saved = $settings['profiles'][$target] ?? [];
            if (!wompi_profile_valid($saved)) throw new DomainException('Guarda primero las cuatro credenciales válidas de ese ambiente.');
            wompi_check_merchant($saved);
            wompi_set_active($target, (string)($_POST['revision'] ?? ''));
            $_SESSION['wompi_notice'] = $target === 'prod'
                ? 'Listo: la tienda ya recibe pagos reales con Wompi.'
                : 'Listo: la tienda quedó en modo de pruebas (Sandbox). No se cobra dinero real.';
            header('Location: ajustes-wompi?ambiente=' . $target, true, 303);
            exit;
        }

        $base = is_string($_POST['base'] ?? null) ? rtrim(trim($_POST['base']), '/') : '';
        $candidate = ['env' => $env, 'base' => $base];
        foreach (WOMPI_FIELDS as $key => $fieldTitle) {
            $value = $_POST[$key] ?? '';
            if (!is_string($value)) throw new DomainException('Revisa los campos del formulario.');
            $candidate[$key] = trim($value) !== '' ? trim($value) : ($profile[$key] ?? '');
        }

        // Ejecutar diagnóstico completo paso a paso (sistema + URL + 4 credenciales)
        $sysChecks = wompi_system_diagnostics($env, $secure, $localTest);
        $profChecks = wompi_diagnose_profile($candidate, $env);
        $diagnosticChecks = array_merge($sysChecks, $profChecks);

        // Si la llave pública tiene formato válido y cURL está activo, probar también la conexión real con Wompi
        $pubOk = false;
        foreach ($profChecks as $chk) {
            if ($chk['item'] === WOMPI_FIELDS['PUBLIC_KEY'] && $chk['ok']) $pubOk = true;
        }
        if ($pubOk && function_exists('curl_init')) {
            try {
                $merchantName = wompi_check_merchant($candidate);
                $diagnosticChecks[] = [
                    'item' => 'Conexión en vivo con API de Wompi',
                    'ok' => true,
                    'detail' => 'Wompi reconoció tu llave pública correctamente' . ($merchantName !== '' ? " (comercio: {$merchantName})." : '.'),
                ];
            } catch (Throwable $e) {
                $diagnosticChecks[] = [
                    'item' => 'Conexión en vivo con API de Wompi',
                    'ok' => false,
                    'detail' => $e->getMessage(),
                ];
            }
        } else {
            $diagnosticChecks[] = [
                'item' => 'Conexión en vivo con API de Wompi',
                'ok' => false,
                'detail' => 'No se pudo probar hasta corregir el formato de la Llave pública o habilitar cURL.',
            ];
        }

        $failed = array_values(array_filter($diagnosticChecks, fn($c) => !$c['ok']));
        if ($failed) {
            $countFailed = count($failed);
            $error = $countFailed === 1
                ? 'Falta corregir 1 requisito antes de conectar Wompi:'
                : "Faltan corregir {$countFailed} requisitos antes de conectar Wompi:";
        } else {
            if ($env === 'prod' && $action === 'activate' && empty($_POST['confirm_live'])) {
                throw new DomainException('Marca la casilla «Confirmo que quiero activar cobros reales» para activar Producción.');
            }
            if (in_array($action, ['save','activate'], true)) {
                wompi_admin_password_ok();
                wompi_save_profile($candidate, (string)($_POST['revision'] ?? ''), $action === 'activate');
                $_SESSION['wompi_notice'] = $action === 'activate'
                    ? 'Conexión verificada, credenciales guardadas y ambiente activado correctamente.'
                    : 'Credenciales guardadas correctamente. La tienda conserva el ambiente activo anterior hasta que decidas cambiarlo.';
                header('Location: ajustes-wompi?ambiente=' . $env, true, 303);
                exit;
            }
            $message = 'Todo correcto: Wompi reconoció tu comercio, las 4 credenciales tienen formato válido y el servidor está listo.';
            if (($_SERVER['HTTP_ACCEPT'] ?? '') === 'application/json') {
                header('Content-Type: application/json');
                echo json_encode(['ok' => true, 'message' => $message, 'checks' => $diagnosticChecks], JSON_UNESCAPED_UNICODE);
                exit;
            }
            $message .= ' Para guardar, escribe tu contraseña de administrador y pulsa «Guardar y activar».';
        }
    } catch (DomainException | RuntimeException $e) {
        $error = $e->getMessage();
    } catch (Throwable $e) {
        error_log('Wompi ajustes: ' . $e->getMessage());
        $error = 'No se pudo completar la operación en este momento. Revisa el error_log del hosting.';
    }
}

if ($error && ($_SERVER['HTTP_ACCEPT'] ?? '') === 'application/json') {
    http_response_code(422);
    header('Content-Type: application/json');
    echo json_encode(['ok' => false, 'message' => $error, 'checks' => $diagnosticChecks ?? []], JSON_UNESCAPED_UNICODE);
    exit;
}

// Diagnóstico inicial (en carga GET) para mostrar siempre qué falta exactamente
if ($diagnosticChecks === null) {
    $diagnosticChecks = array_merge(
        wompi_system_diagnostics($env, $secure, $localTest),
        wompi_diagnose_profile($profile, $env)
    );
}
$pendingCount = count(array_filter($diagnosticChecks, fn($c) => !$c['ok']));

$activeProfile = $settings['profiles'][$settings['active']] ?? [];
$activeOk = wompi_profile_valid($activeProfile);
$activeEnv = $settings['active'];
$label = $env === 'prod' ? 'Producción' : 'Pruebas';
$prefixes = wompi_field_prefixes($env);
$webhookUrl = ($base ?: 'https://deliciasbenditas.com') . '/pagos/eventos?ambiente=' . $env;
$cards = [
    'prod' => ['title' => 'Recibir pagos reales', 'tag' => 'Producción', 'desc' => 'Los clientes pagan de verdad y el dinero ingresa a tu cuenta de Wompi.', 'btn' => 'Activar pagos reales'],
    'test' => ['title' => 'Modo de pruebas', 'tag' => 'Sandbox', 'desc' => 'Simula pagos con tarjetas de prueba. No se cobra ni se mueve dinero real.', 'btn' => 'Activar modo pruebas'],
];
?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Ajustes de Wompi | Delicias Benditas</title>
<link rel="icon" href="../images/favicon.webp" type="image/webp">
<link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Lato:wght@400;700;900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="admin.css?v=2">
<link rel="stylesheet" href="ajustes-wompi.css?v=2">
</head>
<body class="adm">

<?php $nav = 'wompi'; include __DIR__ . '/_nav.php'; ?>

<main class="adm-wrap wompi-wrap">
  <div class="wompi-head">
    <div>
      <h1>Ajustes de Wompi</h1>
      <p class="adm-sub">Configura las llaves, revisa el diagnóstico exacto de conexión y activa Pruebas o Producción.</p>
    </div>
  </div>

  <div class="mode-banner mode-<?= $activeOk ? h($activeEnv) : 'none' ?>" role="status">
    <?php if (!$activeOk): ?>
      <strong>● Pagos en línea sin configurar</strong>
      <span>Completa los requisitos marcados abajo en rojo para habilitar los cobros con Wompi.</span>
    <?php elseif ($activeEnv === 'prod'): ?>
      <strong>● PAGOS REALES ACTIVOS (Producción)</strong>
      <span>La tienda está cobrando dinero real en <?= h($activeProfile['base'] ?? '') ?>.</span>
    <?php else: ?>
      <strong>● MODO DE PRUEBAS ACTIVO (Sandbox)</strong>
      <span>La tienda NO cobra dinero real; solo simula pagos para pruebas.</span>
    <?php endif; ?>
  </div>

  <?php if ($error): ?>
    <div class="msg err" role="alert"><?= h($error) ?></div>
  <?php endif; ?>
  <?php if ($message): ?>
    <div class="msg ok" role="status">✔ <?= h($message) ?></div>
  <?php endif; ?>

  <div class="env-cards">
    <?php foreach ($cards as $mode => $card):
      $saved = wompi_profile_valid($settings['profiles'][$mode] ?? []);
      $isActive = $activeOk && $activeEnv === $mode; ?>
      <section class="env-card env-<?= $mode ?><?= $isActive ? ' is-active' : '' ?>">
        <div class="env-card-top">
          <span class="env-tag"><?= $card['tag'] ?></span>
          <span class="pill <?= $saved ? 'pagado' : 'rechazado' ?>"><?= $saved ? '✔ Listo' : '✖ Pendiente' ?></span>
        </div>
        <h2><?= $card['title'] ?></h2>
        <p><?= $card['desc'] ?></p>
        <?php if ($isActive): ?>
          <p class="env-on">● ACTIVO en la tienda ahora</p>
        <?php elseif ($saved): ?>
          <form method="post" class="switch-form">
            <input type="hidden" name="auth_token" value="<?= auth_form_token() ?>">
            <input type="hidden" name="revision" value="<?= h($settings['revision']) ?>">
            <input type="hidden" name="action" value="switch">
            <input type="hidden" name="switch_to" value="<?= $mode ?>">
            <label class="f">Contraseña de administrador<input name="admin_password" type="password" autocomplete="current-password" required></label>
            <?php if ($mode === 'prod'): ?>
              <label class="check"><input type="checkbox" name="confirm_live" value="1" required> Confirmo que quiero cobrar dinero real.</label>
            <?php endif; ?>
            <button class="btn primary-env" type="submit"><?= $card['btn'] ?></button>
          </form>
        <?php else: ?>
          <a class="btn alt sm" href="?ambiente=<?= $mode ?>#credenciales">Configurar <?= $card['tag'] ?> →</a>
        <?php endif; ?>
      </section>
    <?php endforeach; ?>
  </div>

  <!-- Diagnóstico paso a paso -->
  <section class="card diag-card" aria-label="Diagnóstico de conexión Wompi">
    <div class="diag-head">
      <div>
        <h2>Diagnóstico para <?= h($label) ?></h2>
        <p class="muted">Revisión automática de servidor, base de datos, URL y llaves.</p>
      </div>
      <span class="pill <?= $pendingCount === 0 ? 'pagado' : 'rechazado' ?>" data-diag-badge>
        <?= $pendingCount === 0 ? '✔ Todo listo' : "✖ {$pendingCount} pendiente" . ($pendingCount === 1 ? '' : 's') ?>
      </span>
    </div>
    <ul class="diag-list" data-diag-list>
      <?php foreach ($diagnosticChecks as $chk): ?>
        <li class="<?= $chk['ok'] ? 'is-ok' : 'is-fail' ?>">
          <span class="diag-ico" aria-hidden="true"><?= $chk['ok'] ? '✔' : '✖' ?></span>
          <div>
            <strong><?= h($chk['item']) ?></strong>
            <span><?= h($chk['detail']) ?></span>
          </div>
        </li>
      <?php endforeach; ?>
    </ul>
  </section>

  <!-- Credenciales -->
  <section class="card" id="credenciales">
    <div class="creds-head">
      <div>
        <h2>Credenciales de Wompi · <?= h($label) ?></h2>
        <p class="muted">
          <?= $env === 'prod' ? 'Pagos reales: todas las llaves deben empezar por prefijo de producción.' : 'Sandbox: todas las llaves deben empezar por prefijo de pruebas.' ?>
          Se guardan fuera de <code>public_html</code> con permisos <code>0600</code>.
        </p>
      </div>
      <nav class="env-tabs" aria-label="Cambiar pestaña de ambiente">
        <?php foreach (['test' => 'Pruebas (Sandbox)', 'prod' => 'Producción (Real)'] as $mode => $title): ?>
          <a href="?ambiente=<?= $mode ?>#credenciales" <?= $env === $mode ? 'aria-current="page"' : '' ?>><?= $title ?></a>
        <?php endforeach; ?>
      </nav>
    </div>

    <form method="post" autocomplete="off" data-wompi-form class="wompi-form">
      <input type="hidden" name="auth_token" value="<?= auth_form_token() ?>">
      <input type="hidden" name="revision" value="<?= h($settings['revision']) ?>">

      <label class="f">
        URL pública de la tienda <small class="field-hint">(solo raíz HTTPS, sin /pagos/eventos)</small>
        <input name="base" type="url" required placeholder="https://deliciasbenditas.com" value="<?= h($base) ?>">
      </label>

      <div class="fields-grid">
        <?php foreach (WOMPI_FIELDS as $key => $title): ?>
          <label class="f">
            <?= h($title) ?> <small class="field-hint">(empieza por <code><?= h($prefixes[$key]) ?></code>)</small>
            <input name="<?= $key ?>" type="password" autocomplete="new-password" maxlength="270"
              <?= empty($profile[$key]) ? 'required' : '' ?>
              placeholder="<?= empty($profile[$key]) ? $prefixes[$key] . '...' : 'Guardada · déjala en blanco para conservarla' ?>">
          </label>
        <?php endforeach; ?>
      </div>

      <div class="validate-row">
        <button type="submit" name="action" value="check" class="btn alt">Validar conexión con Wompi</button>
        <span class="muted">Comprueba cada campo, la base de datos y la respuesta en vivo de Wompi sin guardar aún.</span>
      </div>

      <div class="msg" hidden data-validation aria-live="polite"></div>

      <hr class="sep">

      <div class="save-box">
        <label class="f">
          Tu contraseña de administrador <small class="field-hint">(requerida para guardar cambios)</small>
          <input name="admin_password" type="password" autocomplete="current-password" placeholder="Ingresa tu clave del panel admin">
        </label>

        <?php if ($env === 'prod'): ?>
          <label class="check">
            <input type="checkbox" name="confirm_live" value="1">
            Confirmo que quiero activar cobros reales en producción (solo necesario al pulsar «Guardar y activar»).
          </label>
        <?php endif; ?>

        <div class="btn-row">
          <button type="submit" name="action" value="save" class="btn alt">Guardar sin activar</button>
          <button type="submit" name="action" value="activate" class="btn">Guardar y activar <?= h($label) ?></button>
        </div>
      </div>
    </form>
  </section>

  <!-- Webhook / URL de eventos -->
  <section class="card webhook-card">
    <h2>URL de eventos (Webhook) para Wompi · <?= h($label) ?></h2>
    <p class="muted">Copia esta dirección y pégala en <strong>comercios.wompi.co → Desarrolladores → URL de eventos</strong> (en el ambiente <?= h($label) ?>):</p>
    <div class="webhook-box">
      <code data-webhook-url><?= h($webhookUrl) ?></code>
      <button type="button" class="btn sm" data-copy-webhook>Copiar URL</button>
    </div>
  </section>
</main>

<script src="ajustes-wompi.js?v=2"></script>
</body>
</html>
