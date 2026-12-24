<?php
require_once __DIR__ . '/auth-admin.php';
require_admin();
require_once __DIR__ . '/../pagos/pedidos_lib.php';
header('Cache-Control: no-store');
$conn = pedido_db();
$adminId = (int)$_SESSION['admin_id'];
$msg = ''; $err = '';

/* ---------- Actualizar un pedido ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_auth_form();
    $num = $_POST['numero'] ?? '';
    $ep = $_POST['estado_pedido'] ?? ''; $epago = $_POST['estado_pago'] ?? '';
    $nota = mb_substr(trim((string)($_POST['nota'] ?? '')), 0, 500);
    $notasAdmin = mb_substr(trim((string)($_POST['notas_admin'] ?? '')), 0, 500);
    $p = is_string($num) ? pedido_cargar($conn, $num) : null;
    if (!$p || !isset(PEDIDO_ESTADOS[$ep]) || !isset(PEDIDO_ESTADOS_PAGO[$epago])) {
        $err = 'Datos inválidos.';
    } else {
        $cambios = [];
        if ($ep !== $p['estado_pedido']) $cambios[] = 'Pedido → ' . PEDIDO_ESTADOS[$ep];
        if ($epago !== $p['estado_pago']) $cambios[] = 'Pago → ' . PEDIDO_ESTADOS_PAGO[$epago];
        $id = (int)$p['id'];
        $up = $conn->prepare('UPDATE pedidos SET estado_pedido=?, estado_pago=?, notas_admin=NULLIF(?, "") WHERE id=?');
        $up->bind_param('sssi', $ep, $epago, $notasAdmin, $id);
        $up->execute();
        if ($cambios || $nota !== '') {
            pedido_historial($conn, $id, $ep !== $p['estado_pedido'] ? $ep : null, $epago !== $p['estado_pago'] ? $epago : null,
                trim(($cambios ? implode(' · ', $cambios) . '. ' : '') . $nota), $adminId);
        }
        header('Location: admin-pedidos?n=' . rawurlencode($num) . '&ok=1', true, 303);
        exit;
    }
}

/* ---------- Detalle ---------- */
$numero = $_GET['n'] ?? '';
if (is_string($numero) && preg_match('/^DB-\d{4}-\d{6}$/D', $numero)) {
    $p = pedido_cargar($conn, $numero);
    if ($p) { ?>
<!DOCTYPE html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Pedido <?= pedido_h($p['numero_factura']) ?> | Admin</title>
<link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Lato:wght@400;700;900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="admin.css?v=1"></head><body class="adm">
<?php $nav = 'pedidos'; include __DIR__ . '/_nav.php'; ?>
<main class="adm-wrap">
<h1>Pedido <?= pedido_h($p['numero_factura']) ?></h1>
<p class="adm-sub"><?= pedido_h(pedido_fecha($p['creado'])) ?> · <?= pedido_h($p['cliente_nombre']) ?>
    <?php if ($p['cliente_id']): ?>· <a href="admin-clientes?id=<?= (int)$p['cliente_id'] ?>">ver cliente</a><?php else: ?>· <span class="muted">(invitado o cliente eliminado)</span><?php endif; ?></p>
<?php if (isset($_GET['ok'])): ?><div class="msg ok">✔ Pedido actualizado.</div><?php endif; ?>
<?php if ($err): ?><div class="msg err"><?= pedido_h($err) ?></div><?php endif; ?>
<div class="grid2">
    <section class="card"><h2>Gestionar</h2>
    <form method="post"><input type="hidden" name="auth_token" value="<?= auth_form_token() ?>"><input type="hidden" name="numero" value="<?= pedido_h($p['numero_factura']) ?>">
        <div class="row2">
            <label class="f">Estado del pedido<select name="estado_pedido"><?php foreach (PEDIDO_ESTADOS as $k => $v): ?><option value="<?= $k ?>" <?= $p['estado_pedido'] === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select></label>
            <label class="f">Estado del pago<select name="estado_pago"><?php foreach (PEDIDO_ESTADOS_PAGO as $k => $v): ?><option value="<?= $k ?>" <?= $p['estado_pago'] === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select></label>
        </div>
        <label class="f" style="margin-bottom:12px">Nota para el historial (opcional)<textarea name="nota" rows="2" maxlength="500"></textarea></label>
        <label class="f" style="margin-bottom:14px">Notas internas (no las ve el cliente)<textarea name="notas_admin" rows="2" maxlength="500"><?= pedido_h($p['notas_admin']) ?></textarea></label>
        <button class="btn" type="submit">Guardar cambios</button>
        <a class="btn alt" href="../pagos/factura?n=<?= rawurlencode($p['numero_factura']) ?>" target="_blank">Ver / imprimir factura</a>
    </form></section>
    <section class="card"><h2>Resumen</h2>
        <?php $costoEnvioAdm = pedido_costo_envio($p); $esRecogerAdm = pedido_es_recoger($p); ?>
        <p><strong>Documento:</strong> <?= pedido_h($p['cliente_documento'] ?: '—') ?></p>
        <p><strong>Método:</strong> <?= pedido_h(PEDIDO_METODOS[$p['metodo_pago']] ?? '') ?></p>
        <p><strong>Modalidad:</strong> <?= $esRecogerAdm ? 'Pasar a recoger en punto ($0 COP)' : ($costoEnvioAdm > 0 ? ('Domicilio (+' . pedido_h(pedido_cop($costoEnvioAdm)) . ')') : 'Domicilio') ?></p>
        <p><strong>Pedido:</strong> <span class="pill <?= pedido_h($p['estado_pedido']) ?>"><?= pedido_h(PEDIDO_ESTADOS[$p['estado_pedido']]) ?></span>
           <strong>Pago:</strong> <span class="pill <?= pedido_h($p['estado_pago']) ?>"><?= pedido_h(PEDIDO_ESTADOS_PAGO[$p['estado_pago']]) ?></span></p>
        <p><strong>Subtotal productos:</strong> <?= pedido_h(pedido_cop((int)$p['subtotal'])) ?> · <strong>Domicilio:</strong> <?= $costoEnvioAdm > 0 ? pedido_h(pedido_cop($costoEnvioAdm)) : '$0 COP' ?></p>
        <p><strong>Total:</strong> <?= pedido_h(pedido_cop((int)$p['total'])) ?></p>
        <p><strong>Entrega:</strong> <?= $p['tipo_entrega'] === 'mismo_dia' ? 'Mismo día' : 'Siguiente día hábil' ?> · <?= pedido_h(pedido_fecha($p['fecha_entrega_estimada'] ? $p['fecha_entrega_estimada'] . ' 12:00:00' : null, false)) ?></p>
        <p><strong>Dirección:</strong> <?= pedido_h($p['direccion_entrega']) ?>, <?= pedido_h($p['ciudad_entrega']) ?></p>
        <p><strong>Contacto:</strong> <?= pedido_h($p['cliente_telefono']) ?> · <?= pedido_h($p['cliente_correo']) ?></p>
        <?php if ($p['notas_cliente']): ?><p><strong>Nota del cliente:</strong> <?= pedido_h($p['notas_cliente']) ?></p><?php endif; ?>
        <?php if ($p['wompi_referencia']): ?><p class="muted">Ref. Wompi: <?= pedido_h($p['wompi_referencia']) ?></p><?php endif; ?>
    </section>
</div>
<section class="card"><h2>Productos</h2><div class="tbl-wrap"><table class="t"><thead><tr><th>Producto</th><th class="num">Cant.</th><th class="num">Precio</th><th class="num">Subtotal</th></tr></thead><tbody>
<?php foreach ($p['items'] as $it): ?><tr><td><?= pedido_h($it['nombre']) ?> <span class="muted">· <?= pedido_h($it['unidades']) ?></span></td><td class="num"><?= (int)$it['cantidad'] ?></td><td class="num"><?= pedido_h(pedido_cop((int)$it['precio_unitario'])) ?></td><td class="num"><?= pedido_h(pedido_cop((int)$it['subtotal'])) ?></td></tr><?php endforeach; ?>
</tbody></table></div></section>
<section class="card"><h2>Historial</h2><ul class="timeline">
<?php foreach ($p['historial'] as $h): ?><li><?= pedido_h($h['nota'] ?: 'Actualización') ?><small><?= pedido_h(pedido_fecha($h['creado'])) ?><?= $h['admin_id'] ? ' · por admin' : '' ?></small></li><?php endforeach; ?>
</ul></section>
</main></body></html>
<?php
        exit;
    }
}

/* ---------- Listado con filtros ---------- */
$q = trim((string)($_GET['q'] ?? ''));
$fp = $_GET['pago'] ?? ''; $fe = $_GET['estado'] ?? ''; $fm = $_GET['metodo'] ?? '';
$desde = $_GET['desde'] ?? ''; $hasta = $_GET['hasta'] ?? '';
$where = []; $types = ''; $args = [];
if ($q !== '') {
    $like = '%' . $q . '%';
    $where[] = '(numero_factura LIKE ? OR cliente_nombre LIKE ? OR cliente_documento LIKE ? OR cliente_correo LIKE ? OR cliente_telefono LIKE ?)';
    $types .= 'sssss'; array_push($args, $like, $like, $like, $like, $like);
}
if (isset(PEDIDO_ESTADOS_PAGO[$fp])) { $where[] = 'estado_pago = ?'; $types .= 's'; $args[] = $fp; }
if (isset(PEDIDO_ESTADOS[$fe])) { $where[] = 'estado_pedido = ?'; $types .= 's'; $args[] = $fe; }
if (isset(PEDIDO_METODOS[$fm])) { $where[] = 'metodo_pago = ?'; $types .= 's'; $args[] = $fm; }
if (is_string($desde) && preg_match('/^\d{4}-\d{2}-\d{2}$/D', $desde)) { $where[] = 'creado >= CONVERT_TZ(?, "-05:00", "+00:00")'; $types .= 's'; $args[] = $desde . ' 00:00:00'; }
if (is_string($hasta) && preg_match('/^\d{4}-\d{2}-\d{2}$/D', $hasta)) { $where[] = 'creado <= CONVERT_TZ(?, "-05:00", "+00:00")'; $types .= 's'; $args[] = $hasta . ' 23:59:59'; }
$w = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$run = function (string $sql, string $t, array $a) use ($conn) {
    $s = $conn->prepare($sql);
    if ($t !== '') $s->bind_param($t, ...$a);
    $s->execute();
    return $s->get_result();
};
$pag = max(1, (int)($_GET['p'] ?? 1)); $per = 25; $off = ($pag - 1) * $per;
$tot = $run("SELECT COUNT(*) c, COALESCE(SUM(CASE WHEN estado_pago='pagado' THEN total END),0) pagado, COALESCE(SUM(total),0) suma FROM pedidos $w", $types, $args)->fetch_assoc();
$rows = $run("SELECT numero_factura, creado, cliente_nombre, cliente_documento, metodo_pago, estado_pago, estado_pedido, total FROM pedidos $w ORDER BY creado DESC, id DESC LIMIT $per OFFSET $off", $types, $args)->fetch_all(MYSQLI_ASSOC);
$pend = $conn->query("SELECT COUNT(*) c FROM pedidos WHERE estado_pedido IN ('recibido','preparando') AND estado_pedido<>'cancelado'")->fetch_assoc()['c'];
$porVer = $conn->query("SELECT COUNT(*) c FROM pedidos WHERE estado_pago='por_verificar'")->fetch_assoc()['c'];
$pages = max(1, (int)ceil($tot['c'] / $per));
$qs = fn(array $x) => http_build_query(array_filter(array_merge($_GET, $x), fn($v) => $v !== '' && $v !== null));
?>
<!DOCTYPE html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Pedidos y facturas | Admin</title>
<link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Lato:wght@400;700;900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="admin.css?v=1"></head><body class="adm">
<?php $nav = 'pedidos'; include __DIR__ . '/_nav.php'; ?>
<main class="adm-wrap">
<h1>Pedidos y facturas</h1>
<p class="adm-sub">Todas las facturas quedan registradas. Busca por número, cliente, documento, correo o teléfono.</p>
<div class="stats">
    <div class="stat"><small>Resultados</small><strong><?= (int)$tot['c'] ?></strong></div>
    <div class="stat"><small>Total facturado</small><strong><?= pedido_h(pedido_cop((int)$tot['suma'])) ?></strong></div>
    <div class="stat"><small>Total pagado</small><strong><?= pedido_h(pedido_cop((int)$tot['pagado'])) ?></strong></div>
    <div class="stat"><small>Por preparar</small><strong><?= (int)$pend ?></strong></div>
    <div class="stat"><small>Transferencias por verificar</small><strong><?= (int)$porVer ?></strong></div>
</div>
<form class="card" method="get"><div class="filters">
    <label class="f" style="grid-column: span 2">Buscar<input type="search" name="q" value="<?= pedido_h($q) ?>" placeholder="DB-2026-000001, nombre, documento…"></label>
    <label class="f">Pago<select name="pago"><option value="">Todos</option><?php foreach (PEDIDO_ESTADOS_PAGO as $k => $v): ?><option value="<?= $k ?>" <?= $fp === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select></label>
    <label class="f">Pedido<select name="estado"><option value="">Todos</option><?php foreach (PEDIDO_ESTADOS as $k => $v): ?><option value="<?= $k ?>" <?= $fe === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select></label>
    <label class="f">Método<select name="metodo"><option value="">Todos</option><?php foreach (PEDIDO_METODOS as $k => $v): ?><option value="<?= $k ?>" <?= $fm === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select></label>
    <label class="f">Desde<input type="date" name="desde" value="<?= pedido_h((string)$desde) ?>"></label>
    <label class="f">Hasta<input type="date" name="hasta" value="<?= pedido_h((string)$hasta) ?>"></label>
    <div><button class="btn" type="submit">Filtrar</button> <a class="btn alt" href="admin-pedidos">Limpiar</a></div>
</div></form>
<section class="card"><div class="tbl-wrap"><table class="t">
<thead><tr><th>Factura</th><th>Fecha</th><th>Cliente</th><th>Método</th><th>Pago</th><th>Pedido</th><th class="num">Total</th></tr></thead><tbody>
<?php if (!$rows): ?><tr><td colspan="7" class="muted" style="text-align:center;padding:26px">No hay pedidos con estos filtros.</td></tr><?php endif; ?>
<?php foreach ($rows as $r): ?>
<tr><td><a href="admin-pedidos?n=<?= rawurlencode($r['numero_factura']) ?>"><?= pedido_h($r['numero_factura']) ?></a></td>
<td><?= pedido_h(pedido_fecha($r['creado'])) ?></td>
<td><?= pedido_h($r['cliente_nombre']) ?><br><span class="muted"><?= pedido_h($r['cliente_documento']) ?></span></td>
<td><?= pedido_h(PEDIDO_METODOS[$r['metodo_pago']] ?? '') ?></td>
<td><span class="pill <?= pedido_h($r['estado_pago']) ?>"><?= pedido_h(PEDIDO_ESTADOS_PAGO[$r['estado_pago']]) ?></span></td>
<td><span class="pill <?= pedido_h($r['estado_pedido']) ?>"><?= pedido_h(PEDIDO_ESTADOS[$r['estado_pedido']]) ?></span></td>
<td class="num"><strong><?= pedido_h(pedido_cop((int)$r['total'])) ?></strong></td></tr>
<?php endforeach; ?>
</tbody></table></div>
<?php if ($pages > 1): ?><div class="pager">
    <?php if ($pag > 1): ?><a class="btn alt sm" href="?<?= pedido_h($qs(['p' => $pag - 1])) ?>">← Anterior</a><?php endif; ?>
    <span class="muted">Página <?= $pag ?> de <?= $pages ?></span>
    <?php if ($pag < $pages): ?><a class="btn alt sm" href="?<?= pedido_h($qs(['p' => $pag + 1])) ?>">Siguiente →</a><?php endif; ?>
</div><?php endif; ?>
</section>
</main></body></html>
