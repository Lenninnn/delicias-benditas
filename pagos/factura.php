<?php
require_once __DIR__ . '/../sesion.php';
require_once __DIR__ . '/wompi.php';
require_once __DIR__ . '/pedidos_lib.php';
header('Cache-Control: private, no-store');

$esAdmin = isset($_SESSION['admin_id']);
$clienteId = (int)($_SESSION['cliente_id'] ?? 0);
$numero = $_GET['n'] ?? '';
if (!is_string($numero) || !preg_match('/^DB-\d{4}-\d{6}$/D', $numero)) { http_response_code(404); exit('Factura no disponible.'); }
$esInvitadoDueno = !empty($_SESSION['facturas_invitado'][$numero]);
if (!$esAdmin && !$clienteId && !$esInvitadoDueno) {
    $_SESSION['volver_a'] = '';
    header('Location: ../login/', true, 303);
    exit;
}

$conn = pedido_db();
$p = pedido_cargar($conn, $numero);
// Un cliente solo ve sus propias facturas; el admin ve todas.
if (!$p || (!$esAdmin && !$esInvitadoDueno && (int)$p['cliente_id'] !== $clienteId)) { http_response_code(404); exit('Factura no disponible.'); }
$aj = pedido_ajustes($conn);

// Reintentar el pago en línea de una factura pendiente o rechazada (solo el cliente dueño).
$aviso = '';
if (!$esAdmin && $_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'pagar_wompi') {
    verify_auth_form();
    if ($p['metodo_pago'] === 'wompi' && in_array($p['estado_pago'], ['pendiente', 'rechazado'], true)
        && $p['estado_pedido'] !== 'cancelado' && wompi_config()) {
        $ref = 'DB-' . bin2hex(random_bytes(16));
        $w = $conn->prepare('UPDATE pedidos SET wompi_referencia=? WHERE id=?');
        $w->bind_param('si', $ref, $p['id']);
        $w->execute();
        if (!$clienteId) $_SESSION['wompi_guest_receipts'][$ref] = true;
        $items = [];
        foreach ($p['items'] as $it) {
            $items[] = ['id' => $it['producto_id'], 'nombre' => $it['nombre'], 'precio' => (int)$it['precio_unitario'],
                'cantidad' => (int)$it['cantidad'], 'subtotal' => (int)$it['subtotal']];
        }
        $costoEnvioRetry = pedido_costo_envio($p);
        if ($costoEnvioRetry > 0) {
            $items[] = ['id' => 'envio-domicilio', 'nombre' => 'Envío a domicilio', 'precio' => $costoEnvioRetry,
                'cantidad' => 1, 'subtotal' => $costoEnvioRetry];
        }
        wompi_start(['payment_ref' => $ref, 'total' => (int)$p['total'], 'items' => $items]);
    }
    $aviso = 'No se pudo iniciar el pago en línea para esta factura.';
}

$esNuevo = isset($_GET['nuevo']);
$entregaTxt = $p['tipo_entrega'] === 'mismo_dia' ? 'Mismo día' : 'Siguiente día hábil';
$costoEnvio = pedido_costo_envio($p);
$esRecoger = pedido_es_recoger($p);
$modalidadTxt = $esRecoger ? 'Pasar a recoger en punto ($0 COP)' : ($costoEnvio > 0 ? 'Envío a domicilio (+' . pedido_cop($costoEnvio) . ')' : 'Envío a domicilio');
$wa = 'https://wa.me/573046180514?text=' . rawurlencode('Hola, te escribo por mi pedido ' . $p['numero_factura']);
?>
<!DOCTYPE html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Factura <?= pedido_h($p['numero_factura']) ?> | Delicias Benditas</title>
<link rel="icon" href="../images/favicon.webp" type="image/webp">
<link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Lato:wght@400;700;900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="pagos.css?v=4"></head>
<body class="pay-page">
<header class="pay-top"><div class="pay-top-in">
    <a href="../"><img src="../images/delicias-benditas-logo-500.png" alt="Delicias Benditas"></a>
    <nav>
        <?php if ($esAdmin): ?><a href="../admin/admin-pedidos">← Pedidos</a><?php else: ?><?php if ($clienteId): ?><a href="mis-pedidos">← Mis pedidos</a><?php endif; ?><a href="../productos">Productos</a><?php endif; ?>
    </nav>
</div></header>
<main class="pay-wrap">
<?php if ($aviso): ?><div class="notice-box err"><?= pedido_h($aviso) ?></div><?php endif; ?>
<?php if ($esNuevo): ?><div class="notice-box ok">✔ ¡Gracias! Tu pedido quedó registrado con esta factura.</div><?php endif; ?>

<?php if (!$esAdmin && !$clienteId): ?><div class="notice-box" role="note"><span style="font-size:1.4rem">💡</span><div><strong>Guarda tu historial de pedidos.</strong> Crea tu cuenta o inicia sesión y esta factura quedará guardada en «Mis pedidos». Mientras tanto, anota tu número: <b><?= pedido_h($p['numero_factura']) ?></b>.<br>
    <a class="btn-alt" style="margin-top:8px" href="../login/?modo=registro">Crear mi cuenta</a> <a class="btn-alt" style="margin-top:8px" href="../login/">Iniciar sesión</a></div></div><?php endif; ?>

<div class="inv-actions">
    <button class="btn-alt" type="button" onclick="window.print()">🖨 Imprimir / guardar PDF</button>
    <a class="btn-alt" href="<?= pedido_h($wa) ?>" target="_blank" rel="noopener">Escribir por WhatsApp</a>
    <?php if (!$esAdmin && $p['metodo_pago'] === 'wompi' && in_array($p['estado_pago'], ['pendiente', 'rechazado'], true) && $p['estado_pedido'] !== 'cancelado' && wompi_config()): ?>
    <form method="post" style="display:inline"><input type="hidden" name="auth_token" value="<?= auth_form_token() ?>">
        <input type="hidden" name="accion" value="pagar_wompi"><button class="btn-alt" type="submit" style="background:var(--vino);color:#fff">Pagar ahora con Wompi</button></form>
    <?php endif; ?>
</div>

<article class="invoice">
    <div class="inv-head">
        <img src="../images/delicias-benditas-logo-500.png" alt="Delicias Benditas">
        <div class="meta"><small>Factura de venta</small><strong><?= pedido_h($p['numero_factura']) ?></strong>
            <small><?= pedido_h(pedido_fecha($p['creado'])) ?></small></div>
    </div>
    <div class="inv-strip"></div>
    <div class="inv-body">
        <div class="inv-cols">
            <div class="inv-box"><h3>Cliente</h3>
                <p><?= pedido_h($p['cliente_nombre']) ?></p>
                <p>Doc: <?= pedido_h($p['cliente_documento']) ?></p>
                <p><?= pedido_h($p['cliente_correo']) ?></p>
                <?php if ($p['cliente_telefono']): ?><p>Tel: <?= pedido_h($p['cliente_telefono']) ?></p><?php endif; ?></div>
            <div class="inv-box"><h3>Entrega</h3>
                <p><strong><?= pedido_h($modalidadTxt) ?></strong></p>
                <p><?= pedido_h($p['direccion_entrega']) ?>, <?= pedido_h($p['ciudad_entrega']) ?></p>
                <p><?= pedido_h($entregaTxt) ?> · <?= pedido_h(pedido_fecha($p['fecha_entrega_estimada'] ? $p['fecha_entrega_estimada'] . ' 12:00:00' : null, false)) ?></p>
                <p>Pedido: <span class="pill <?= pedido_h($p['estado_pedido']) ?>"><?= pedido_h(PEDIDO_ESTADOS[$p['estado_pedido']] ?? $p['estado_pedido']) ?></span>
                   Pago: <span class="pill <?= pedido_h($p['estado_pago']) ?>"><?= pedido_h(PEDIDO_ESTADOS_PAGO[$p['estado_pago']] ?? $p['estado_pago']) ?></span></p></div>
        </div>

        <table class="t">
            <thead><tr><th>Producto</th><th class="num">Cant.</th><th class="num">Precio</th><th class="num">Subtotal</th></tr></thead>
            <tbody>
            <?php foreach ($p['items'] as $it): ?>
                <tr><td><?= pedido_h($it['nombre']) ?><br><small style="color:#7d5260"><?= pedido_h($it['unidades']) ?> · <?= pedido_h(ucfirst($it['linea'])) ?></small></td>
                    <td class="num"><?= (int)$it['cantidad'] ?></td>
                    <td class="num"><?= pedido_h(pedido_cop((int)$it['precio_unitario'])) ?></td>
                    <td class="num"><?= pedido_h(pedido_cop((int)$it['subtotal'])) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <div class="inv-subrow"><span>Subtotal productos</span><span><?= pedido_h(pedido_cop((int)$p['subtotal'])) ?></span></div>
        <div class="inv-subrow"><span><?= $esRecoger ? 'Pasar a recoger en punto' : 'Domicilio' ?></span><span><?= $costoEnvio > 0 ? pedido_h(pedido_cop($costoEnvio)) : '$0 COP' ?></span></div>
        <div class="inv-total"><span>Total</span><span><?= pedido_h(pedido_cop((int)$p['total'])) ?></span></div>

        <div class="inv-pay">
            <h3>Método de pago: <?= pedido_h(PEDIDO_METODOS[$p['metodo_pago']] ?? $p['metodo_pago']) ?></h3>
            <?php if ($p['metodo_pago'] === 'transferencia'): ?>
                <p>Transfiere <strong><?= pedido_h(pedido_cop((int)$p['total'])) ?></strong> a esta cuenta e indica el número de factura <strong><?= pedido_h($p['numero_factura']) ?></strong>:</p>
                <dl>
                    <dt>Banco</dt><dd><?= pedido_h($aj['transferencia_banco']) ?></dd>
                    <dt>Tipo de cuenta</dt><dd><?= pedido_h($aj['transferencia_tipo_cuenta']) ?></dd>
                    <dt>Número</dt><dd><?= pedido_h($aj['transferencia_numero']) ?></dd>
                    <dt>Titular</dt><dd><?= pedido_h($aj['transferencia_titular']) ?></dd>
                    <dt>NIT / CC</dt><dd><?= pedido_h($aj['transferencia_documento']) ?></dd>
                </dl>
                <p style="margin-top:10px"><?= pedido_h($aj['transferencia_instrucciones']) ?></p>
            <?php elseif ($p['metodo_pago'] === 'contraentrega'): ?>
                <p>Pagas <strong><?= pedido_h(pedido_cop((int)$p['total'])) ?></strong> en efectivo al recibir tu pedido.</p>
                <p><?= pedido_h($aj['contraentrega_instrucciones']) ?></p>
            <?php else: ?>
                <p>Estado del pago en línea: <strong><?= pedido_h(PEDIDO_ESTADOS_PAGO[$p['estado_pago']] ?? $p['estado_pago']) ?></strong>.
                <?php if ($p['estado_pago'] === 'pendiente'): ?>Si ya pagaste, la confirmación puede tardar unos minutos.<?php endif; ?></p>
            <?php endif; ?>
        </div>

        <?php if ($p['notas_cliente']): ?><p style="margin-top:18px"><strong>Notas del cliente:</strong> <?= pedido_h($p['notas_cliente']) ?></p><?php endif; ?>

        <div class="inv-foot"><strong>CON SABOR, CON BENDICIÓN</strong><br>
            Delicias Benditas · Carrera 47 # 48 65 INT 803, Medellín · WhatsApp 304 618 0514 · Tel 444-5046</div>
    </div>
</article>

<section class="card no-print" style="margin-top:22px"><h2>Seguimiento</h2>
    <ul class="timeline">
    <?php foreach ($p['historial'] as $h): ?>
        <li><?= pedido_h($h['nota'] ?: 'Actualización') ?>
            <small><?= pedido_h(pedido_fecha($h['creado'])) ?><?php if ($h['estado_pedido']): ?> · Pedido: <?= pedido_h(PEDIDO_ESTADOS[$h['estado_pedido']] ?? $h['estado_pedido']) ?><?php endif; ?><?php if ($h['estado_pago']): ?> · Pago: <?= pedido_h(PEDIDO_ESTADOS_PAGO[$h['estado_pago']] ?? $h['estado_pago']) ?><?php endif; ?></small></li>
    <?php endforeach; ?>
    </ul>
</section>
</main></body></html>
