<?php
require_once __DIR__ . '/auth-admin.php';
require_admin();
require_once __DIR__ . '/../pagos/pedidos_lib.php';
header('Cache-Control: no-store');
$conn = pedido_db();
$campos = [
    'transferencia_banco' => ['Banco', 100], 'transferencia_tipo_cuenta' => ['Tipo de cuenta (Ahorros / Corriente)', 40],
    'transferencia_numero' => ['Número de cuenta', 60], 'transferencia_titular' => ['Titular', 120],
    'transferencia_documento' => ['NIT / CC del titular', 40],
];
$msg = ''; $err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_auth_form();
    $accion = (string)($_POST['accion'] ?? 'guardar');
    if ($accion === 'probar_correo') {
        $destinoPrueba = trim((string)($_POST['correo_pedidos'] ?? ''));
        $validos = pedido_parse_correos($destinoPrueba);
        if (!$validos) {
            $err = 'Escribe al menos un correo válido para enviar la prueba.';
        } elseif (pedido_enviar_correo_prueba(implode(', ', $validos))) {
            $msg = 'Correo de prueba enviado a ' . implode(', ', $validos) . '. Revisa tu bandeja de entrada (o spam).';
        } else {
            $err = 'El servidor no pudo enviar el correo de prueba. Revisa el registro de errores del hosting.';
        }
    } else {
        $vals = [];
        foreach ($campos as $k => [$label, $max]) $vals[$k] = mb_substr(trim((string)($_POST[$k] ?? '')), 0, $max);
        $vals['transferencia_instrucciones'] = mb_substr(trim((string)($_POST['transferencia_instrucciones'] ?? '')), 0, 500);
        $vals['contraentrega_instrucciones'] = mb_substr(trim((string)($_POST['contraentrega_instrucciones'] ?? '')), 0, 500);
        $correoPedidosRaw = mb_substr(trim((string)($_POST['correo_pedidos'] ?? '')), 0, 250);
        $correosValidos = pedido_parse_correos($correoPedidosRaw);
        $corte = trim((string)($_POST['hora_corte_mismo_dia'] ?? ''));
        if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/D', $corte)) {
            $err = 'La hora de corte debe tener el formato HH:MM, por ejemplo 16:00.';
        } elseif (!$correosValidos) {
            $err = 'Escribe un correo válido donde recibir los avisos de pedidos (ej. pedidos@deliciasbenditas.com).';
        } else {
            $vals['hora_corte_mismo_dia'] = $corte;
            $vals['correo_pedidos'] = implode(', ', $correosValidos);
            $st = $conn->prepare('INSERT INTO ajustes (clave, valor) VALUES (?, ?) ON DUPLICATE KEY UPDATE valor = VALUES(valor)');
            foreach ($vals as $k => $v) { $st->bind_param('ss', $k, $v); $st->execute(); }
            $msg = 'Datos de pago y notificaciones guardados correctamente.';
        }
    }
}
$a = pedido_ajustes($conn);
?>
<!DOCTYPE html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Datos de pago | Admin</title>
<link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Lato:wght@400;700;900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="admin.css?v=1"></head><body class="adm">
<?php $nav = 'pago'; include __DIR__ . '/_nav.php'; ?>
<main class="adm-wrap" style="max-width:760px">
<h1>Datos de pago y entrega</h1>
<p class="adm-sub">Lo que ven los clientes cuando eligen transferencia o contraentrega, y la hora límite para despachar el mismo día.</p>
<?php if ($msg): ?><div class="msg ok">✔ <?= pedido_h($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="msg err"><?= pedido_h($err) ?></div><?php endif; ?>
<form method="post"><input type="hidden" name="auth_token" value="<?= auth_form_token() ?>">
<section class="card"><h2>Transferencia bancaria</h2>
<?php foreach ($campos as $k => [$label, $max]): ?>
    <label class="f" style="margin-bottom:12px"><?= pedido_h($label) ?><input name="<?= $k ?>" maxlength="<?= $max ?>" value="<?= pedido_h($a[$k]) ?>"></label>
<?php endforeach; ?>
    <label class="f">Instrucciones para el cliente<textarea name="transferencia_instrucciones" rows="3" maxlength="500"><?= pedido_h($a['transferencia_instrucciones']) ?></textarea></label>
</section>
<section class="card"><h2>Contraentrega (efectivo)</h2>
    <label class="f">Mensaje para el cliente<textarea name="contraentrega_instrucciones" rows="2" maxlength="500"><?= pedido_h($a['contraentrega_instrucciones']) ?></textarea></label>
</section>
<section class="card"><h2>Entrega el mismo día</h2>
    <label class="f">Hora límite (formato 24 h, hora de Colombia)<input name="hora_corte_mismo_dia" value="<?= pedido_h($a['hora_corte_mismo_dia']) ?>" pattern="([01]\d|2[0-3]):[0-5]\d" placeholder="16:00"></label>
    <p class="muted" style="margin:8px 0 0">Listos para consumo y hojaldrados confirmados antes de esta hora salen el mismo día hábil. Los congelados siempre salen el siguiente día hábil.</p>
</section>
<section class="card"><h2>Notificaciones de nuevos pedidos</h2>
    <label class="f">Correo(s) que reciben el aviso de pedido nuevo<input name="correo_pedidos" maxlength="250" value="<?= pedido_h($a['correo_pedidos']) ?>" placeholder="pedidos@deliciasbenditas.com, gerencia@deliciasbenditas.com"></label>
    <p class="muted" style="margin:8px 0 12px">Solo llega al equipo (no se envía al cliente). Puedes poner varios correos separados por coma. En transferencia y contraentrega llega de inmediato; en Wompi llega apenas se confirme el pago.</p>
    <button class="btn-alt" type="submit" name="accion" value="probar_correo">Enviar correo de prueba</button>
</section>
<button class="btn" type="submit" name="accion" value="guardar">Guardar</button>
</form></main></body></html>
