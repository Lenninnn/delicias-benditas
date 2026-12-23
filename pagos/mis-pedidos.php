<?php
require_once __DIR__ . '/../sesion.php';
require_once __DIR__ . '/pedidos_lib.php';
header('Cache-Control: private, no-store');
$clienteId = (int)($_SESSION['cliente_id'] ?? 0);
if (!$clienteId) { header('Location: ../login/', true, 303); exit; }

$conn = pedido_db();
$stmt = $conn->prepare('SELECT numero_factura, creado, metodo_pago, estado_pago, estado_pedido, total FROM pedidos WHERE cliente_id = ? ORDER BY creado DESC, id DESC');
$stmt->bind_param('i', $clienteId);
$stmt->execute();
$pedidos = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$nombre = trim((string)($_SESSION['cliente_nombre'] ?? 'Cliente'));
$correo = trim((string)($_SESSION['cliente_correo'] ?? ''));
$inicial = mb_strtoupper(mb_substr($nombre !== '' ? $nombre : 'C', 0, 1, 'UTF-8'), 'UTF-8');

$flash = null;
if (!empty($_SESSION['cliente_flash']) && is_array($_SESSION['cliente_flash'])) {
    $flash = $_SESSION['cliente_flash'];
    unset($_SESSION['cliente_flash']);
} elseif (isset($_GET['bienvenido'])) {
    $flash = [
        'tipo' => 'registro',
        'titulo' => "¡Bienvenido, {$nombre}!",
        'texto' => 'Tu cuenta está activa y ya tienes sesión iniciada.',
    ];
}

$totalPedidos = count($pedidos);
$enCurso = count(array_filter($pedidos, fn($p) => in_array($p['estado_pedido'], ['recibido', 'preparando', 'enviado'], true)));
$totalComprado = array_sum(array_map(fn($p) => $p['estado_pago'] === 'pagado' ? (int)$p['total'] : 0, $pedidos));
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Mis pedidos | Delicias Benditas</title>
<link rel="icon" href="../images/favicon.webp" type="image/webp">
<link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Lato:wght@400;700;900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="pagos.css?v=3">
</head>
<body class="pay-page">
<header class="pay-top"><div class="pay-top-in">
    <a href="../"><img src="../images/delicias-benditas-logo-500.png" alt="Delicias Benditas"></a>
    <nav>
        <span class="session-pill" title="Sesión iniciada como <?= pedido_h($nombre) ?>">
            <span class="session-dot" aria-hidden="true"></span>
            <?= pedido_h($nombre) ?>
        </span>
        <a href="../productos">Productos</a>
        <a href="../logout">Cerrar sesión</a>
    </nav>
</div></header>

<main class="pay-wrap">
  <?php if ($flash): ?>
    <div class="welcome-banner" role="status" aria-live="polite">
      <div class="welcome-ico" aria-hidden="true">✔</div>
      <div class="welcome-copy">
        <strong><?= pedido_h($flash['titulo'] ?? '¡Sesión iniciada!') ?></strong>
        <span><?= pedido_h($flash['texto'] ?? '') ?></span>
      </div>
      <button type="button" class="welcome-close" aria-label="Cerrar aviso" onclick="this.closest('.welcome-banner').remove()">×</button>
    </div>
  <?php endif; ?>

  <section class="account-hero">
    <div class="account-id">
      <div class="account-avatar" aria-hidden="true"><?= pedido_h($inicial) ?></div>
      <div>
        <div class="account-status"><span class="session-dot" aria-hidden="true"></span> Sesión activa</div>
        <h1>¡Hola, <?= pedido_h($nombre) ?>!</h1>
        <p class="account-sub">
          <?= $correo !== '' ? pedido_h($correo) . ' · ' : '' ?>Aquí encuentras el estado y las facturas de todos tus pedidos.
        </p>
      </div>
    </div>
    <div class="account-actions">
      <a class="btn-pay account-cta" href="../productos">Hacer un pedido</a>
    </div>
  </section>

  <section class="account-kpis" aria-label="Resumen de tu cuenta">
    <div class="akpi">
      <small>Pedidos realizados</small>
      <strong><?= $totalPedidos ?></strong>
    </div>
    <div class="akpi">
      <small>En proceso</small>
      <strong><?= $enCurso ?></strong>
    </div>
    <div class="akpi">
      <small>Total pagado</small>
      <strong><?= pedido_h(pedido_cop($totalComprado)) ?></strong>
    </div>
  </section>

  <section class="orders-section">
    <div class="orders-head">
      <h2>Historial de pedidos</h2>
      <?php if ($pedidos): ?><span class="orders-count"><?= $totalPedidos ?> <?= $totalPedidos === 1 ? 'pedido' : 'pedidos' ?></span><?php endif; ?>
    </div>

    <?php if (!$pedidos): ?>
      <div class="card empty-fancy">
        <div class="empty-ico" aria-hidden="true">
          <svg width="38" height="38" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
        </div>
        <h3>¡Tu cuenta ya está lista para pedir!</h3>
        <p>Todavía no tienes pedidos registrados. Explora nuestro catálogo de fritos, congelados y hojaldrados y tu factura aparecerá automáticamente aquí.</p>
        <div class="empty-actions">
          <a class="btn-pay empty-main-btn" href="../productos">Explorar productos</a>
          <a class="btn-alt" href="../productos?linea=congelados">Congelados</a>
          <a class="btn-alt" href="../productos?linea=fritos">Fritos</a>
          <a class="btn-alt" href="../productos?linea=hojaldrados">Hojaldrados</a>
        </div>
      </div>
    <?php else: ?>
      <div class="order-cards">
        <?php foreach ($pedidos as $p): ?>
          <article class="order-card">
            <div class="order-card-top">
              <div>
                <a class="order-num" href="factura?n=<?= rawurlencode($p['numero_factura']) ?>"><?= pedido_h($p['numero_factura']) ?></a>
                <span class="order-date"><?= pedido_h(pedido_fecha($p['creado'])) ?></span>
              </div>
              <strong class="order-total"><?= pedido_h(pedido_cop((int)$p['total'])) ?></strong>
            </div>
            <div class="order-card-mid">
              <div class="order-meta">
                <span>Método: <strong><?= pedido_h(PEDIDO_METODOS[$p['metodo_pago']] ?? $p['metodo_pago']) ?></strong></span>
              </div>
              <div class="order-pills">
                <span class="pill <?= pedido_h($p['estado_pago']) ?>">Pago: <?= pedido_h(PEDIDO_ESTADOS_PAGO[$p['estado_pago']] ?? $p['estado_pago']) ?></span>
                <span class="pill <?= pedido_h($p['estado_pedido']) ?>">Pedido: <?= pedido_h(PEDIDO_ESTADOS[$p['estado_pedido']] ?? $p['estado_pedido']) ?></span>
              </div>
            </div>
            <div class="order-card-foot">
              <a class="btn-alt order-btn" href="factura?n=<?= rawurlencode($p['numero_factura']) ?>">Ver factura y detalle →</a>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>
</main>
</body>
</html>
