<?php
require_once __DIR__ . "/auth-admin.php";
require_admin();
require_once __DIR__ . "/../pagos/wompi.php";
require_once __DIR__ . "/../pagos/pedidos_lib.php";
header('Cache-Control: no-store');

$adminNombre = (string)($_SESSION["admin_nombre"] ?? "Administrador");

// Resumen rápido en vivo (tolerante a fallos si alguna tabla aún no existe)
$stats = [
    'db_ok' => false,
    'pedidos_pendientes' => 0,
    'por_verificar' => 0,
    'pedidos_total' => 0,
    'clientes_total' => 0,
    'experiencias_total' => 0,
    'banco_pendiente' => false,
];

try {
    $conn = delicias_db_connect();
    $stats['db_ok'] = true;

    try {
        $r = $conn->query("SELECT COUNT(*) total,
            SUM(CASE WHEN estado_pedido IN ('recibido','preparando') THEN 1 ELSE 0 END) pendientes,
            SUM(CASE WHEN estado_pago = 'por_verificar' THEN 1 ELSE 0 END) verificar
            FROM pedidos")->fetch_assoc();
        $stats['pedidos_total'] = (int)($r['total'] ?? 0);
        $stats['pedidos_pendientes'] = (int)($r['pendientes'] ?? 0);
        $stats['por_verificar'] = (int)($r['verificar'] ?? 0);
    } catch (Throwable $e) {}

    try {
        $stats['clientes_total'] = (int)($conn->query("SELECT COUNT(*) c FROM clientes")->fetch_assoc()['c'] ?? 0);
    } catch (Throwable $e) {}

    try {
        $stats['experiencias_total'] = (int)($conn->query("SELECT COUNT(*) c FROM experiencias WHERE estado = 'activo'")->fetch_assoc()['c'] ?? 0);
    } catch (Throwable $e) {}

    try {
        $aj = pedido_ajustes($conn);
        foreach (['transferencia_banco', 'transferencia_numero', 'transferencia_documento'] as $k) {
            if (trim((string)($aj[$k] ?? '')) === '' || stripos((string)($aj[$k] ?? ''), 'COMPLETAR') !== false) {
                $stats['banco_pendiente'] = true;
                break;
            }
        }
    } catch (Throwable $e) {}
} catch (Throwable $e) {
    $stats['db_ok'] = false;
}

// Estado actual de Wompi
$wompiStatus = ['state' => 'none', 'label' => 'Sin configurar', 'detail' => 'Faltan credenciales de Wompi'];
try {
    $ws = wompi_settings();
    $activeEnv = $ws['active'] ?? 'test';
    $activeProfile = $ws['profiles'][$activeEnv] ?? [];
    if (wompi_profile_valid($activeProfile)) {
        if ($activeEnv === 'prod') {
            $wompiStatus = ['state' => 'prod', 'label' => 'Pagos reales activos', 'detail' => 'Producción conectada'];
        } else {
            $wompiStatus = ['state' => 'test', 'label' => 'Modo pruebas', 'detail' => 'Sandbox activo (sin cobro real)'];
        }
    } else {
        $diag = wompi_diagnose_profile($activeProfile, $activeEnv);
        $missingCount = count(array_filter($diag, fn($d) => !$d['ok']));
        $wompiStatus = ['state' => 'none', 'label' => 'Pendiente', 'detail' => "Faltan {$missingCount} requisitos por configurar"];
    }
} catch (Throwable $e) {
    $wompiStatus = ['state' => 'none', 'label' => 'Error de lectura', 'detail' => 'Revisa los ajustes de Wompi'];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Panel Admin | Delicias Benditas</title>
<link rel="icon" href="../images/favicon.webp" type="image/webp">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Lato:wght@400;700;900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="admin.css?v=2">
<style>
.dash-hero {
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  gap: 16px;
  flex-wrap: wrap;
  margin-bottom: 22px;
}
.dash-hero h1 { font-size: clamp(2.4rem, 5vw, 3.2rem); line-height: .95; margin-bottom: 6px; }
.dash-hero p { margin: 0; color: #5c2a39; font-size: 1rem; }

.dash-alerts { display: grid; gap: 10px; margin-bottom: 20px; }
.dash-alert {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 14px;
  flex-wrap: wrap;
  padding: 13px 18px;
  border-radius: 14px;
  font-weight: 700;
  font-size: .94rem;
}
.dash-alert.warn { background: #fff4d1; border: 1.5px solid #e0a800; color: #5b4300; }
.dash-alert.err { background: #fde8ec; border: 1.5px solid #c0243f; color: #7a1226; }
.dash-alert a { color: inherit; font-weight: 900; text-decoration: underline; white-space: nowrap; }

.kpi-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
  gap: 14px;
  margin-bottom: 26px;
}
.kpi {
  background: #fff;
  border: 1px solid var(--borde);
  border-radius: 16px;
  padding: 16px 18px;
  box-shadow: 0 8px 22px rgba(128,29,58,.06);
  display: flex;
  flex-direction: column;
  gap: 4px;
  text-decoration: none;
  color: inherit;
  transition: transform .18s ease, box-shadow .18s ease;
}
.kpi:hover { transform: translateY(-2px); box-shadow: 0 14px 28px rgba(128,29,58,.11); }
.kpi small { color: #7d5260; font-weight: 900; font-size: .72rem; text-transform: uppercase; letter-spacing: .07em; }
.kpi strong { font-size: 1.75rem; line-height: 1.15; color: var(--vino); }
.kpi span { font-size: .84rem; color: #6a4250; }
.kpi.kpi-prod strong { color: #115c32; font-size: 1.15rem; margin-top: 4px; }
.kpi.kpi-test strong { color: #8c6200; font-size: 1.15rem; margin-top: 4px; }
.kpi.kpi-none strong { color: #a31c37; font-size: 1.15rem; margin-top: 4px; }

.mod-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 18px;
}
.mod-card {
  background: #fff;
  border: 1px solid var(--borde);
  border-radius: 20px;
  padding: 24px;
  box-shadow: 0 12px 30px rgba(128,29,58,.07);
  display: flex;
  flex-direction: column;
  gap: 14px;
  transition: transform .18s ease, box-shadow .18s ease, border-color .18s ease;
}
.mod-card:hover { transform: translateY(-2px); box-shadow: 0 18px 38px rgba(128,29,58,.12); border-color: rgba(128,29,58,.38); }
.mod-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; }
.mod-icon {
  width: 50px;
  height: 50px;
  border-radius: 14px;
  background: rgba(255, 226, 120, .55);
  color: var(--vino);
  display: grid;
  place-items: center;
  flex: 0 0 auto;
}
.mod-card h2 {
  margin: 0 0 6px;
  font-family: 'Bebas Neue', sans-serif;
  font-size: 1.85rem;
  letter-spacing: .04em;
  color: var(--vino);
  line-height: 1;
}
.mod-card p { margin: 0; color: #5c2a39; font-size: .94rem; line-height: 1.55; }
.mod-tags { display: flex; flex-wrap: wrap; gap: 6px; }
.mod-tags span {
  padding: 3px 10px;
  border-radius: 999px;
  background: rgba(128,29,58,.07);
  color: var(--vino);
  font-size: .72rem;
  font-weight: 800;
  letter-spacing: .05em;
  text-transform: uppercase;
}
.mod-foot { margin-top: auto; padding-top: 6px; display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap; }
.mod-card.featured { grid-column: 1 / -1; background: radial-gradient(circle at 96% 10%, rgba(255,226,120,.26), transparent 38%), #fff; }

@media (max-width: 820px) {
  .mod-grid { grid-template-columns: 1fr; }
  .mod-card.featured { grid-column: auto; }
}
</style>
</head>
<body class="adm">

<?php $nav = 'inicio'; include __DIR__ . '/_nav.php'; ?>

<main class="adm-wrap">
  <div class="dash-hero">
    <div>
      <h1>Panel de Administración</h1>
      <p>Hola, <strong><?= pedido_h($adminNombre) ?></strong>. Aquí tienes el estado general de tu tienda y accesos rápidos.</p>
    </div>
  </div>

  <?php if (!$stats['db_ok'] || $wompiStatus['state'] !== 'prod' || $stats['banco_pendiente']): ?>
  <div class="dash-alerts">
    <?php if (!$stats['db_ok']): ?>
      <div class="dash-alert err">
        <span>✖ No se pudo conectar a la base de datos. Verifica <code>delicias-env.php</code> fuera de <code>public_html</code>.</span>
      </div>
    <?php endif; ?>
    <?php if ($wompiStatus['state'] === 'none'): ?>
      <div class="dash-alert err">
        <span>⚠ Pasarela Wompi sin configurar: los clientes no pueden pagar en línea todavía.</span>
        <a href="ajustes-wompi">Revisar diagnóstico de Wompi →</a>
      </div>
    <?php elseif ($wompiStatus['state'] === 'test'): ?>
      <div class="dash-alert warn">
        <span>⚠ Wompi está en Modo de Pruebas (Sandbox): los pagos son simulados y no entra dinero real.</span>
        <a href="ajustes-wompi?ambiente=prod#credenciales">Activar Producción →</a>
      </div>
    <?php endif; ?>
    <?php if ($stats['banco_pendiente']): ?>
      <div class="dash-alert warn">
        <span>⚠ Faltan datos bancarios reales (banco, cuenta o NIT) para pagos por transferencia.</span>
        <a href="admin-datos-pago">Completar ahora →</a>
      </div>
    <?php endif; ?>
  </div>
  <?php endif; ?>

  <section class="kpi-grid" aria-label="Resumen en vivo">
    <a class="kpi" href="admin-pedidos">
      <small>Por preparar</small>
      <strong><?= $stats['pedidos_pendientes'] ?></strong>
      <span><?= $stats['pedidos_total'] ?> pedidos totales</span>
    </a>
    <a class="kpi" href="admin-pedidos?pago=por_verificar">
      <small>Transferencias por verificar</small>
      <strong><?= $stats['por_verificar'] ?></strong>
      <span>Revisar comprobantes</span>
    </a>
    <a class="kpi" href="admin-clientes">
      <small>Clientes registrados</small>
      <strong><?= $stats['clientes_total'] ?></strong>
      <span>Cuentas activas e historial</span>
    </a>
    <a class="kpi kpi-<?= pedido_h($wompiStatus['state']) ?>" href="ajustes-wompi">
      <small>Pasarela Wompi</small>
      <strong>● <?= pedido_h($wompiStatus['label']) ?></strong>
      <span><?= pedido_h($wompiStatus['detail']) ?></span>
    </a>
  </section>

  <section class="mod-grid" aria-label="Módulos de administración">
    <article class="mod-card featured">
      <div class="mod-head">
        <div class="mod-icon" aria-hidden="true">
          <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z"/><path d="M8 7h8M8 11h8M8 15h5"/></svg>
        </div>
        <span class="pill <?= $stats['pedidos_pendientes'] > 0 ? 'pendiente' : 'pagado' ?>">
          <?= $stats['pedidos_pendientes'] > 0 ? $stats['pedidos_pendientes'] . ' por preparar' : 'Al día' ?>
        </span>
      </div>
      <div>
        <h2>Pedidos y Facturas</h2>
        <p>Consulta todas las facturas con filtros por fecha, método y estado. Actualiza el avance de preparación, verifica pagos y descarga o imprime comprobantes.</p>
      </div>
      <div class="mod-foot">
        <div class="mod-tags"><span>Facturas</span><span>Estados</span><span>Historial</span></div>
        <a href="admin-pedidos" class="btn">Ver pedidos</a>
      </div>
    </article>

    <article class="mod-card">
      <div class="mod-head">
        <div class="mod-icon" aria-hidden="true">
          <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/></svg>
        </div>
        <span class="pill <?= $wompiStatus['state'] === 'prod' ? 'pagado' : ($wompiStatus['state'] === 'test' ? 'pendiente' : 'rechazado') ?>">
          <?= pedido_h($wompiStatus['label']) ?>
        </span>
      </div>
      <div>
        <h2>Ajustes de Wompi</h2>
        <p>Configura llaves de Pruebas y Producción, diagnostica paso a paso qué falta si falla la conexión y copia la URL de eventos para tu panel de Wompi.</p>
      </div>
      <div class="mod-foot">
        <a href="ajustes-wompi" class="btn">Configurar Wompi</a>
      </div>
    </article>

    <article class="mod-card">
      <div class="mod-head">
        <div class="mod-icon" aria-hidden="true">
          <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 21h18M3 10h18M5 6l7-3 7 3M4 10v11M20 10v11M8 14v3M12 14v3M16 14v3"/></svg>
        </div>
        <span class="pill <?= $stats['banco_pendiente'] ? 'pendiente' : 'pagado' ?>">
          <?= $stats['banco_pendiente'] ? 'Falta completar' : 'Configurado' ?>
        </span>
      </div>
      <div>
        <h2>Datos de Pago y Entrega</h2>
        <p>Edita la cuenta bancaria para transferencias, instrucciones de contraentrega y la hora límite para despacho el mismo día.</p>
      </div>
      <div class="mod-foot">
        <a href="admin-datos-pago" class="btn">Editar datos de pago</a>
      </div>
    </article>

    <article class="mod-card">
      <div class="mod-head">
        <div class="mod-icon" aria-hidden="true">
          <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>
        </div>
        <span class="pill activo"><?= $stats['clientes_total'] ?> cuentas</span>
      </div>
      <div>
        <h2>Clientes</h2>
        <p>Gestiona cuentas registradas, edita datos de entrega, genera contraseñas seguras de recuperación y consulta el historial de compras de cada cliente.</p>
      </div>
      <div class="mod-foot">
        <a href="admin-clientes" class="btn">Gestionar clientes</a>
      </div>
    </article>

    <article class="mod-card">
      <div class="mod-head">
        <div class="mod-icon" aria-hidden="true">
          <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m10 9 5 3-5 3V9Z"/></svg>
        </div>
        <span class="pill activo"><?= $stats['experiencias_total'] ?> activas</span>
      </div>
      <div>
        <h2>Experiencias y Galería</h2>
        <p>Sube fotos, videos, posts de redes y momentos de clientes para la sección pública de experiencias y elige qué piezas destacar.</p>
      </div>
      <div class="mod-foot">
        <div class="mod-tags"><span>Fotos</span><span>Videos</span><span>Destacados</span></div>
        <a href="admin-experiencias" class="btn">Administrar galería</a>
      </div>
    </article>
  </section>
</main>

</body>
</html>
