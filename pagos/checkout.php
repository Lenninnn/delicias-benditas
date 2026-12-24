<?php
require_once __DIR__ . '/../sesion.php';
require_once __DIR__ . '/wompi.php';
require_once __DIR__ . '/pedidos_lib.php';
require __DIR__ . '/catalogo.php';
header('Cache-Control: no-store');

$clienteId = (int)($_SESSION['cliente_id'] ?? 0);
$invitado = $clienteId === 0;
$conn = pedido_db();
$cliente = null;
if (!$invitado) {
    $stmt = $conn->prepare("SELECT * FROM clientes WHERE id = ? AND estado = 'activo'");
    $stmt->bind_param('i', $clienteId);
    $stmt->execute();
    $cliente = $stmt->get_result()->fetch_assoc();
    if (!$cliente) { session_destroy(); header('Location: ../login/', true, 303); exit; }
}
// Iniciar sesión es opcional pero recomendado: quien entra o se registra vuelve aquí con su carrito.
if ($invitado) $_SESSION['volver_a'] = 'pagos/checkout';

// Cambiar cantidades o quitar productos desde esta misma página.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($_POST['accion'] ?? '', ['cantidad', 'quitar'], true)) {
    verify_auth_form();
    $pid = $_POST['producto_id'] ?? '';
    if (is_string($pid) && isset($productos_por_id[$pid])) {
        if ($_POST['accion'] === 'quitar') {
            unset($_SESSION['carrito'][$pid]);
        } else {
            $nueva = (int)($_SESSION['carrito'][$pid] ?? 0) + ((int)($_POST['delta'] ?? 0) <=> 0);
            if ($nueva < 1) unset($_SESSION['carrito'][$pid]); else $_SESSION['carrito'][$pid] = min(99, $nueva);
        }
    }
    header('Location: checkout', true, 303);
    exit;
}

$lineas = pedido_lineas_carrito($_SESSION['carrito'] ?? [], $productos_por_id);
$ajustes = pedido_ajustes($conn);
$itemsEntrega = array_map(fn($l) => $l['producto'], $lineas);
$entrega = $lineas ? pedido_entrega($itemsEntrega, $ajustes['hora_corte_mismo_dia']) : null;
$wompiOk = (bool)wompi_config();
$total = 0;
foreach ($lineas as $l) $total += $l['producto']['precio'] * $l['cantidad'];

$docTipoDefault = 'CC';
$docNumDefault = '';
if (!empty($cliente['documento'])) {
    $docRaw = trim((string)$cliente['documento']);
    if (preg_match('/^(CC|CE|TI|PP|NIT)\s+(.+)$/i', $docRaw, $dm)) {
        $docTipoDefault = strtoupper($dm[1]);
        $docNumDefault = trim($dm[2]);
    } else {
        $docNumDefault = $docRaw;
    }
}

$error = '';
$vals = [
    'telefono' => (string)($cliente['telefono'] ?? ''), 'direccion' => (string)($cliente['direccion'] ?? ''),
    'ciudad' => (string)($cliente['ciudad'] ?? ''), 'notas' => '', 'metodo' => '', 'nombre' => '', 'correo' => '',
    'modalidad_entrega' => 'domicilio', 'tipo_documento' => $docTipoDefault, 'numero_documento' => $docNumDefault,
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $lineas) {
    verify_auth_form();
    foreach (['telefono', 'direccion', 'ciudad', 'notas', 'metodo', 'nombre', 'correo', 'modalidad_entrega', 'tipo_documento', 'numero_documento'] as $k) {
        $v = $_POST[$k] ?? '';
        $vals[$k] = is_string($v) ? trim($v) : '';
    }
    $vals['telefono'] = mb_substr($vals['telefono'], 0, 30);
    $vals['direccion'] = mb_substr($vals['direccion'], 0, 255);
    $vals['ciudad'] = mb_substr($vals['ciudad'], 0, 100);
    $vals['notas'] = mb_substr($vals['notas'], 0, 500);
    $vals['nombre'] = mb_substr($vals['nombre'], 0, 120);
    $vals['correo'] = mb_substr($vals['correo'], 0, 160);
    $vals['tipo_documento'] = strtoupper($vals['tipo_documento']);
    $vals['numero_documento'] = mb_substr($vals['numero_documento'], 0, 40);

    $esRecoger = $vals['modalidad_entrega'] === 'recoger';

    if ($invitado && mb_strlen($vals['nombre']) < 3) {
        $error = 'Escribe tu nombre completo.';
    } elseif ($invitado && !filter_var($vals['correo'], FILTER_VALIDATE_EMAIL)) {
        $error = 'Escribe un correo válido para enviarte los datos de tu pedido.';
    } elseif (!in_array($vals['modalidad_entrega'], ['domicilio', 'recoger'], true)) {
        $error = 'Elige si deseas envío a domicilio o pasar a recoger.';
    } elseif (!isset(PEDIDO_TIPOS_DOC[$vals['tipo_documento']])) {
        $error = 'Selecciona un tipo de documento válido.';
    } elseif (!preg_match('/^[A-Za-z0-9.\-]{5,30}$/', $vals['numero_documento'])) {
        $error = 'Escribe un número de documento válido (entre 5 y 30 caracteres).';
    } elseif (!isset(PEDIDO_METODOS[$vals['metodo']])) {
        $error = 'Elige un método de pago.';
    } elseif ($vals['metodo'] === 'wompi' && !$wompiOk) {
        $error = 'El pago en línea no está disponible por ahora. Elige otro método.';
    } elseif (!preg_match('/^[0-9 +()-]{7,30}$/', $vals['telefono'])) {
        $error = 'Escribe un teléfono o WhatsApp válido.';
    } elseif (!$esRecoger && (mb_strlen($vals['direccion']) < 6 || $vals['ciudad'] === '')) {
        $error = 'Completa la dirección y la ciudad de entrega para el domicilio.';
    } else {
        try {
            $documentoCompleto = $vals['tipo_documento'] . ' ' . $vals['numero_documento'];
            $vals['documento'] = $documentoCompleto;
            $costoEnvio = $esRecoger ? 0 : PEDIDO_COSTO_DOMICILIO;
            $totalFinal = $total + $costoEnvio;

            if ($invitado) {
                $quien = ['id' => null, 'primer_nombre' => $vals['nombre'], 'documento' => $documentoCompleto, 'correo' => $vals['correo']];
            } else {
                // Se guardan los datos de contacto para próximos pedidos (sin pisar la dirección si solo pasa a recoger).
                try {
                    if ($esRecoger) {
                        $up = $conn->prepare("UPDATE clientes SET telefono=?, documento=IF(documento IS NULL OR documento='', ?, documento) WHERE id=?");
                        $up->bind_param('ssi', $vals['telefono'], $documentoCompleto, $clienteId);
                    } else {
                        $up = $conn->prepare("UPDATE clientes SET telefono=?, direccion=?, ciudad=?, documento=IF(documento IS NULL OR documento='', ?, documento) WHERE id=?");
                        $up->bind_param('ssssi', $vals['telefono'], $vals['direccion'], $vals['ciudad'], $documentoCompleto, $clienteId);
                    }
                    $up->execute();
                } catch (Throwable $e) {
                    error_log('Checkout actualizar perfil cliente: ' . $e->getMessage());
                }
                $quien = $cliente;
            }

            [$pedidoId, $numero] = pedido_crear($conn, $quien, $lineas, $vals['metodo'], $entrega, $vals);
            $_SESSION['carrito'] = [];
            unset($_SESSION['wompi_cart']);
            if ($invitado) pedido_recordar_invitado($numero);

            if ($vals['metodo'] === 'wompi') {
                $ref = 'DB-' . bin2hex(random_bytes(16));
                $w = $conn->prepare('UPDATE pedidos SET wompi_referencia=? WHERE id=?');
                $w->bind_param('si', $ref, $pedidoId);
                $w->execute();
                if ($invitado) $_SESSION['wompi_guest_receipts'][$ref] = true;
                $items = [];
                foreach ($lineas as $l) {
                    $items[] = ['id' => $l['producto']['id'], 'nombre' => $l['producto']['nombre'],
                        'precio' => $l['producto']['precio'], 'cantidad' => $l['cantidad'],
                        'subtotal' => $l['producto']['precio'] * $l['cantidad']];
                }
                if ($costoEnvio > 0) {
                    $items[] = ['id' => 'envio-domicilio', 'nombre' => 'Envío a domicilio',
                        'precio' => $costoEnvio, 'cantidad' => 1, 'subtotal' => $costoEnvio];
                }
                wompi_start(['payment_ref' => $ref, 'total' => $totalFinal, 'items' => $items]);
            }
            pedido_notificar_admin($conn, $numero, 'nuevo');
            header('Location: factura?nuevo=1&n=' . rawurlencode($numero), true, 303);
            exit;
        } catch (Throwable $e) {
            error_log('Checkout: ' . $e->getMessage());
            $error = 'No pudimos crear tu pedido. Inténtalo de nuevo en un momento.';
        }
    }
}
$metodoSel = $vals['metodo'];
$modalidadSel = $vals['modalidad_entrega'] === 'recoger' ? 'recoger' : 'domicilio';
$costoEnvioVista = $modalidadSel === 'domicilio' ? PEDIDO_COSTO_DOMICILIO : 0;
$totalVista = $total + $costoEnvioVista;
$clienteFlash = null;
if (!$invitado && !empty($_SESSION['cliente_flash']) && is_array($_SESSION['cliente_flash'])) {
    $clienteFlash = $_SESSION['cliente_flash'];
    unset($_SESSION['cliente_flash']);
} elseif (!$invitado && isset($_GET['bienvenido'])) {
    $clienteFlash = [
        'titulo' => '¡Cuenta creada con éxito!',
        'texto' => 'Bienvenido, ' . ($cliente['primer_nombre'] ?? '') . '. Ya tienes sesión iniciada y tu carrito sigue listo para finalizar.',
    ];
}
?>
<!DOCTYPE html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Finalizar pedido | Delicias Benditas</title>
<link rel="icon" href="../images/favicon.webp" type="image/webp">
<link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Lato:wght@400;700;900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="pagos.css?v=4"></head>
<body class="pay-page">
<header class="pay-top"><div class="pay-top-in">
    <a href="../"><img src="../images/delicias-benditas-logo-500.png" alt="Delicias Benditas"></a>
    <nav>
        <a href="../productos">← Seguir comprando</a>
        <?php if ($invitado): ?>
            <a href="../login/?checkout=1">Iniciar sesión</a>
        <?php else: ?>
            <span class="session-pill"><span class="session-dot" aria-hidden="true"></span><?= pedido_h($cliente['primer_nombre'] ?? '') ?></span>
            <a href="mis-pedidos">Mis pedidos</a>
        <?php endif; ?>
    </nav>
</div></header>
<main class="pay-wrap">
<?php if ($clienteFlash): ?>
    <div class="welcome-banner" role="status" aria-live="polite">
        <div class="welcome-ico" aria-hidden="true">✔</div>
        <div class="welcome-copy">
            <strong><?= pedido_h($clienteFlash['titulo'] ?? '¡Sesión iniciada!') ?></strong>
            <span><?= pedido_h($clienteFlash['texto'] ?? '') ?></span>
        </div>
        <button type="button" class="welcome-close" aria-label="Cerrar aviso" onclick="this.closest('.welcome-banner').remove()">×</button>
    </div>
<?php endif; ?>
<h1>Finalizar pedido</h1>
<p class="pay-sub"><?= $invitado ? 'Revisa tu pedido, completa tus datos y elige cómo pagar. No necesitas cuenta, pero te la recomendamos.' : 'Hola, ' . pedido_h($cliente['primer_nombre']) . '. Revisa tu pedido, confirma la entrega y elige cómo pagar.' ?></p>

<?php if (!$lineas): ?>
    <div class="card empty"><h2>Tu carrito está vacío</h2><p>Agrega productos para poder finalizar tu pedido.</p>
    <a class="btn-alt" href="../productos">Ver productos</a></div>
<?php else: ?>
<?php if ($error): ?><div class="notice-box err" role="alert"><?= pedido_h($error) ?></div><?php endif; ?>
<?php $corteTxt = date('g:i', strtotime($ajustes['hora_corte_mismo_dia'])); ?>
<div class="notice-box" role="note"><span style="font-size:1.4rem">🕓</span><div><strong>Antes de pagar, ten en cuenta la entrega</strong>
    <ul class="delivery-list">
        <li><b>Listos para consumo y hojaldrados:</b> si pagas y confirmas antes de las <?= pedido_h($corteTxt) ?> p.m. (lun–vie), tu pedido sale <b>el mismo día</b>.</li>
        <li><b>Congelados:</b> siempre se entregan el <b>siguiente día hábil</b>.</li>
        <li>Si mezclas ambos, el pedido completo sale el siguiente día hábil.</li>
    </ul>
    <span class="delivery-now"><?= pedido_h($entrega['mensaje']) ?>  Entrega estimada: <b><?= pedido_h(pedido_fecha($entrega['fecha'] . ' 12:00:00', false)) ?></b>.</span></div></div>

<section class="card"><h2>Tu pedido</h2>
    <?php foreach ($lineas as $l): $p = $l['producto']; ?>
    <div class="cart-line">
        <?php if (!empty($p['imagen'])): ?><img src="../<?= pedido_h($p['imagen']) ?>" alt="<?= pedido_h($p['nombre']) ?>"><?php else: ?><span class="noimg"></span><?php endif; ?>
        <div class="cl-info"><strong><?= pedido_h($p['nombre']) ?></strong>
            <small><?= pedido_h(pedido_cop($p['precio'])) ?> c/u<?= $p['unidades'] !== '1 unidad' ? ' · ' . pedido_h($p['unidades']) : '' ?> · <?= pedido_h($p['linea_label']) ?></small></div>
        <form method="post" class="stepper">
            <input type="hidden" name="auth_token" value="<?= auth_form_token() ?>">
            <input type="hidden" name="accion" value="cantidad"><input type="hidden" name="producto_id" value="<?= pedido_h($p['id']) ?>">
            <button name="delta" value="-1" aria-label="Quitar uno">−</button><span><?= (int)$l['cantidad'] ?></span><button name="delta" value="1" aria-label="Agregar uno">+</button>
        </form>
        <strong class="cl-sub"><?= pedido_h(pedido_cop($p['precio'] * $l['cantidad'])) ?></strong>
        <form method="post"><input type="hidden" name="auth_token" value="<?= auth_form_token() ?>">
            <input type="hidden" name="accion" value="quitar"><input type="hidden" name="producto_id" value="<?= pedido_h($p['id']) ?>">
            <button class="cl-del" aria-label="Quitar <?= pedido_h($p['nombre']) ?>" title="Quitar">×</button></form>
    </div>
    <?php endforeach; ?>
    <div class="sum-total"><span>Total</span><span><?= pedido_h(pedido_cop($total)) ?></span></div>
    <p style="margin:14px 0 0"><a class="btn-alt" href="../productos">+ Seguir comprando</a></p>
</section>

<?php if ($invitado): ?>
<section class="card login-gate" id="acceso">
    <h2>Te recomendamos crear tu cuenta</h2>
    <p>Con tu cuenta guardamos tus datos, tus facturas y todo tu <strong>historial de pedidos</strong>, y compras más rápido la próxima vez. <strong>No es obligatorio:</strong> puedes pagar ahora como invitado.</p>
    <div class="gate-actions">
        <a class="btn-alt big" href="../login/?checkout=1">Iniciar sesión</a>
        <a class="btn-alt big" href="../login/?checkout=1&amp;modo=registro">Crear mi cuenta</a>
    </div>
    <small>Tu carrito se conserva y vuelves aquí al terminar.</small>
</section>
<?php endif; ?>
<form method="post" class="pay-grid" autocomplete="on" id="checkoutForm" data-subtotal="<?= (int)$total ?>" data-domicilio="<?= (int)PEDIDO_COSTO_DOMICILIO ?>">
<input type="hidden" name="auth_token" value="<?= auth_form_token() ?>">
<div>
    <section class="card"><h2>¿Cómo quieres recibir tu pedido?</h2>
        <div class="methods">
            <label class="method">
                <input type="radio" name="modalidad_entrega" value="domicilio" <?= $modalidadSel === 'domicilio' ? 'checked' : '' ?> required>
                <strong>Envío a domicilio <em class="method-price">+<?= pedido_h(pedido_cop(PEDIDO_COSTO_DOMICILIO)) ?></em></strong>
                <span>Te llevamos el pedido hasta tu dirección. El costo del domicilio se suma al total.</span>
            </label>
            <label class="method">
                <input type="radio" name="modalidad_entrega" value="recoger" <?= $modalidadSel === 'recoger' ? 'checked' : '' ?> required>
                <strong>Pasar a recoger en punto <em class="method-price free">Gratis · $0 COP</em></strong>
                <span>Recoge tu pedido sin costo adicional en Carrera 47 # 48-65 INT 803, Medellín (Lun–Vie 7am–5pm · Sáb 7am–12m).</span>
            </label>
        </div>
    </section>

    <section class="card"><h2>Datos de entrega</h2>
        <?php if ($invitado): ?>
        <div class="two">
            <label class="field">Nombre completo<input name="nombre" required maxlength="120" value="<?= pedido_h($vals['nombre']) ?>" autocomplete="name"></label>
            <label class="field">Correo electrónico<input name="correo" type="email" required maxlength="160" value="<?= pedido_h($vals['correo']) ?>" autocomplete="email"></label>
        </div>
        <?php endif; ?>
        <div class="two">
            <label class="field">Tipo de documento
                <select name="tipo_documento" required>
                    <?php foreach (PEDIDO_TIPOS_DOC as $docKey => $docLabel): ?>
                        <option value="<?= pedido_h($docKey) ?>" <?= $vals['tipo_documento'] === $docKey ? 'selected' : '' ?>><?= pedido_h($docLabel) ?> (<?= pedido_h($docKey) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="field">Número de documento<input name="numero_documento" required maxlength="30" pattern="[A-Za-z0-9.\-]{5,30}" value="<?= pedido_h($vals['numero_documento']) ?>" placeholder="Ej: 1027800067"></label>
        </div>
        <div class="two">
            <label class="field">Teléfono / WhatsApp<input name="telefono" required maxlength="30" value="<?= pedido_h($vals['telefono']) ?>" autocomplete="tel"></label>
            <label class="field" data-domicilio-field <?= $modalidadSel === 'recoger' ? 'hidden' : '' ?>>Ciudad<input name="ciudad" <?= $modalidadSel === 'domicilio' ? 'required' : '' ?> maxlength="100" value="<?= pedido_h($vals['ciudad']) ?>" autocomplete="address-level2" placeholder="Ej: Medellín"></label>
        </div>
        <div data-domicilio-field <?= $modalidadSel === 'recoger' ? 'hidden' : '' ?>>
            <label class="field">Dirección de entrega<input name="direccion" <?= $modalidadSel === 'domicilio' ? 'required' : '' ?> maxlength="255" value="<?= pedido_h($vals['direccion']) ?>" autocomplete="street-address" placeholder="Calle / carrera, número, barrio, indicaciones"></label>
        </div>
        <div class="pickup-info" data-recoger-info <?= $modalidadSel === 'recoger' ? '' : 'hidden' ?>>
            <strong>📍 Punto de recogida sin costo:</strong> Carrera 47 # 48-65 INT 803, Medellín · Horario: Lunes a viernes 7am – 5pm · Sábados 7am – 12m.
        </div>
        <label class="field">Notas para tu pedido (opcional)<textarea name="notas" rows="2" maxlength="500"><?= pedido_h($vals['notas']) ?></textarea></label>
    </section>

    <section class="card"><h2>Método de pago</h2>
        <div class="methods">
            <label class="method<?= $wompiOk ? '' : ' is-off' ?>">
                <input type="radio" name="metodo" value="wompi" <?= $metodoSel === 'wompi' ? 'checked' : '' ?> <?= $wompiOk ? '' : 'disabled' ?> required>
                <strong>Pagar en línea con Wompi</strong>
                <span><?= $wompiOk ? 'Tarjeta, PSE, Nequi y más. Pago seguro y confirmación inmediata.' : 'No disponible por ahora.' ?></span>
            </label>
            <label class="method">
                <input type="radio" name="metodo" value="transferencia" <?= $metodoSel === 'transferencia' ? 'checked' : '' ?> required>
                <strong>Transferencia bancaria</strong>
                <span>Verás los datos de la cuenta en tu factura y envías el comprobante.</span>
            </label>
            <label class="method">
                <input type="radio" name="metodo" value="contraentrega" <?= $metodoSel === 'contraentrega' ? 'checked' : '' ?> required>
                <strong>Contraentrega (efectivo)</strong>
                <span>Pagas en efectivo cuando recibes o recoges tu pedido.</span>
            </label>
        </div>
    </section>
</div>

<aside>
    <section class="card"><h2>Confirmar</h2>
        <div class="sum-row"><span>Subtotal productos</span><span><?= pedido_h(pedido_cop($total)) ?></span></div>
        <div class="sum-row"><span data-envio-label><?= $modalidadSel === 'domicilio' ? 'Domicilio' : 'Pasar a recoger' ?></span><strong data-envio-valor><?= $costoEnvioVista > 0 ? ('+' . pedido_h(pedido_cop($costoEnvioVista))) : '$0 COP' ?></strong></div>
        <div class="sum-total"><span>Total a pagar</span><span data-total-final><?= pedido_h(pedido_cop($totalVista)) ?></span></div>
        <button class="btn-pay" type="submit">Confirmar pedido</button>
        <p style="font-size:.82rem;color:#7d5260;margin:12px 0 0">Al confirmar se genera tu factura con número único. Podrás consultarla siempre en «Mis pedidos».</p>
    </section>
</aside>
</form>
<script>
(() => {
  const form = document.getElementById('checkoutForm');
  if (!form) return;
  const subtotal = Number(form.dataset.subtotal || 0);
  const costoDomicilio = Number(form.dataset.domicilio || 11900);
  const radios = form.querySelectorAll('input[name="modalidad_entrega"]');
  const domFields = form.querySelectorAll('[data-domicilio-field]');
  const recogerInfo = form.querySelector('[data-recoger-info]');
  const envioLabel = form.querySelector('[data-envio-label]');
  const envioValor = form.querySelector('[data-envio-valor]');
  const totalFinal = form.querySelector('[data-total-final]');
  const fmt = (n) => '$' + n.toLocaleString('es-CO') + ' COP';

  const syncModalidad = () => {
    const sel = form.querySelector('input[name="modalidad_entrega"]:checked')?.value || 'domicilio';
    const recoger = sel === 'recoger';
    domFields.forEach((box) => {
      box.hidden = recoger;
      box.querySelectorAll('input').forEach((inp) => { inp.required = !recoger; });
    });
    if (recogerInfo) recogerInfo.hidden = !recoger;
    const envio = recoger ? 0 : costoDomicilio;
    if (envioLabel) envioLabel.textContent = recoger ? 'Pasar a recoger' : 'Domicilio';
    if (envioValor) envioValor.textContent = envio > 0 ? ('+' + fmt(envio)) : '$0 COP';
    if (totalFinal) totalFinal.textContent = fmt(subtotal + envio);
  };

  radios.forEach((r) => r.addEventListener('change', syncModalidad));
  syncModalidad();
})();
</script>
<?php endif; ?>
</main></body></html>
