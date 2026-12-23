<?php
require_once __DIR__ . '/auth-admin.php';
require_admin();
require_once __DIR__ . '/../pagos/pedidos_lib.php';
header('Cache-Control: no-store');

$conn = pedido_db();
$adminId = (int)$_SESSION['admin_id'];
$msg = ''; $err = ''; $nuevaClave = null;

/* Detectar columnas reales de clientes para evitar fallos si el esquema varía entre hostings */
$clientCols = [];
try {
    $resCols = $conn->query('SHOW COLUMNS FROM clientes');
    while ($col = $resCols->fetch_assoc()) {
        $clientCols[$col['Field']] = true;
    }
} catch (Throwable $e) {
    error_log('admin-clientes SHOW COLUMNS: ' . $e->getMessage());
}

$hasCol = fn(string $name): bool => isset($clientCols[$name]);
$dateCol = null;
foreach (['created_at', 'creado', 'fecha_registro', 'fecha_creacion'] as $cand) {
    if ($hasCol($cand)) { $dateCol = $cand; break; }
}

$hasTable = function (string $table) use ($conn): bool {
    static $cache = [];
    if (!array_key_exists($table, $cache)) {
        try {
            $t = $conn->real_escape_string($table);
            $r = $conn->query("SHOW TABLES LIKE '{$t}'");
            $cache[$table] = $r && $r->num_rows > 0;
        } catch (Throwable $e) {
            $cache[$table] = false;
        }
    }
    return $cache[$table];
};

function bitacora(mysqli $conn, int $adminId, string $accion, ?int $clienteId, string $detalle): void {
    try {
        $s = $conn->prepare('INSERT INTO admin_bitacora (admin_id, accion, cliente_id, detalle) VALUES (?,?,?,?)');
        $s->bind_param('isis', $adminId, $accion, $clienteId, $detalle);
        $s->execute();
    } catch (Throwable $e) {
        error_log('admin-clientes bitacora: ' . $e->getMessage());
    }
}

$id = (int)($_GET['id'] ?? 0);

/* ---------- Acciones ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_auth_form();
    $id = (int)($_POST['id'] ?? 0);
    $accion = $_POST['accion'] ?? '';
    $c = null;
    try {
        $st = $conn->prepare('SELECT * FROM clientes WHERE id = ?');
        $st->bind_param('i', $id);
        $st->execute();
        $c = $st->get_result()->fetch_assoc();
    } catch (Throwable $e) {
        error_log('admin-clientes load: ' . $e->getMessage());
    }

    if (!$c) {
        $err = 'Cliente no encontrado.';
    } elseif ($accion === 'editar') {
        $f = fn($k, $n) => mb_substr(trim((string)($_POST[$k] ?? '')), 0, $n);
        $nombre1 = $f('primer_nombre', 100); $nombre2 = $f('segundo_nombre', 100);
        $ape1 = $f('primer_apellido', 100); $ape2 = $f('segundo_apellido', 100);
        $doc = $f('documento', 60); $correo = $f('correo', 160);
        $tel = $f('telefono', 30); $dir = $f('direccion', 255); $ciu = $f('ciudad', 100);
        $notas = trim((string)($_POST['notas_admin'] ?? ''));
        $estado = ($_POST['estado'] ?? '') === 'inactivo' ? 'inactivo' : 'activo';

        if ($nombre1 === '' || $ape1 === '' || $doc === '' || !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            $err = 'Revisa nombre, apellido, documento y un correo válido.';
        } else {
            try {
                $sets = ['primer_nombre=?', 'primer_apellido=?', 'documento=?', 'correo=?'];
                $types = 'ssss';
                $params = [$nombre1, $ape1, $doc, $correo];

                $optNullable = [
                    'segundo_nombre' => $nombre2,
                    'segundo_apellido' => $ape2,
                    'telefono' => $tel,
                    'direccion' => $dir,
                    'ciudad' => $ciu,
                    'notas_admin' => $notas,
                ];
                foreach ($optNullable as $colName => $val) {
                    if ($hasCol($colName)) {
                        $sets[] = "{$colName}=NULLIF(?,'')";
                        $types .= 's';
                        $params[] = $val;
                    }
                }
                if ($hasCol('estado')) {
                    $sets[] = 'estado=?';
                    $types .= 's';
                    $params[] = $estado;
                }
                $types .= 'i';
                $params[] = $id;

                $u = $conn->prepare('UPDATE clientes SET ' . implode(', ', $sets) . ' WHERE id=?');
                $u->bind_param($types, ...$params);
                $u->execute();
                bitacora($conn, $adminId, 'editar_cliente', $id, "Datos actualizados ($doc).");
                $msg = 'Datos del cliente guardados.';
            } catch (mysqli_sql_exception $e) {
                $err = $e->getCode() === 1062 ? 'Ya existe otro cliente con ese documento o correo.' : 'No se pudieron guardar los cambios.';
            }
        }
    } elseif ($accion === 'clave') {
        $pw = $_POST['nueva_clave'] ?? '';
        if (!is_string($pw) || strlen($pw) < 10 || strlen($pw) > 72 || !preg_match('/[a-z]/', $pw) || !preg_match('/[A-Z]/', $pw) || !preg_match('/\d/', $pw)) {
            $err = 'La contraseña debe tener entre 10 y 72 caracteres, con mayúscula, minúscula y número. Usa «Sugerir».';
        } else {
            try {
                $hash = password_hash($pw, PASSWORD_DEFAULT);
                $pwSets = ['password_hash=?'];
                if ($hasCol('password_cambiada_en')) $pwSets[] = 'password_cambiada_en=UTC_TIMESTAMP()';
                if ($hasCol('debe_cambiar_password')) $pwSets[] = 'debe_cambiar_password=1';
                $u = $conn->prepare('UPDATE clientes SET ' . implode(', ', $pwSets) . ' WHERE id=?');
                $u->bind_param('si', $hash, $id);
                $u->execute();
                foreach (['sesiones_clientes', 'password_resets'] as $t) {
                    if ($hasTable($t)) {
                        try { $d = $conn->prepare("DELETE FROM $t WHERE cliente_id = ?"); $d->bind_param('i', $id); $d->execute(); } catch (Throwable $e) {}
                    }
                }
                bitacora($conn, $adminId, 'cambio_password', $id, 'Contraseña cambiada por el administrador.');
                $nuevaClave = $pw;
                $msg = 'Contraseña cambiada. Entrégasela al cliente por un canal seguro: no volverá a mostrarse.';
            } catch (Throwable $e) {
                error_log('admin-clientes clave: ' . $e->getMessage());
                $err = 'No se pudo actualizar la contraseña.';
            }
        }
    } elseif ($accion === 'eliminar') {
        if (trim((string)($_POST['confirmar'] ?? '')) !== (string)($c['documento'] ?? '')) {
            $err = 'Para eliminar, escribe el documento del cliente exactamente.';
        } else {
            $conn->begin_transaction();
            try {
                if ($hasTable('pedidos')) {
                    $u = $conn->prepare('UPDATE pedidos SET cliente_id = NULL WHERE cliente_id = ?');
                    $u->bind_param('i', $id); $u->execute();
                }
                foreach (['sesiones_clientes', 'password_resets', 'login_intentos'] as $t) {
                    if ($hasTable($t)) {
                        try { $d = $conn->prepare("DELETE FROM $t WHERE cliente_id = ?"); $d->bind_param('i', $id); $d->execute(); } catch (Throwable $e) {}
                    }
                }
                $d = $conn->prepare('DELETE FROM clientes WHERE id = ?');
                $d->bind_param('i', $id); $d->execute();
                bitacora($conn, $adminId, 'eliminar_cliente', $id, 'Eliminado: ' . ($c['primer_nombre'] ?? '') . ' ' . ($c['primer_apellido'] ?? '') . ' (' . ($c['documento'] ?? '') . '). Facturas conservadas.');
                $conn->commit();
                header('Location: admin-clientes?eliminado=1', true, 303);
                exit;
            } catch (Throwable $e) {
                $conn->rollback();
                error_log('admin-clientes eliminar: ' . $e->getMessage());
                $err = 'No se pudo eliminar al cliente.';
            }
        }
    }
}

/* ---------- Detalle ---------- */
if ($id > 0) {
    $c = null;
    try {
        $st = $conn->prepare('SELECT * FROM clientes WHERE id = ?');
        $st->bind_param('i', $id);
        $st->execute();
        $c = $st->get_result()->fetch_assoc();
    } catch (Throwable $e) {
        error_log('admin-clientes detail: ' . $e->getMessage());
    }
    if ($c) {
        $pedidos = [];
        if ($hasTable('pedidos')) {
            try {
                $ps = $conn->prepare('SELECT numero_factura, creado, metodo_pago, estado_pago, estado_pedido, total FROM pedidos WHERE cliente_id = ? ORDER BY creado DESC, id DESC');
                $ps->bind_param('i', $id); $ps->execute();
                $pedidos = $ps->get_result()->fetch_all(MYSQLI_ASSOC);
            } catch (Throwable $e) {}
        }
        $bit = [];
        if ($hasTable('admin_bitacora')) {
            try {
                $bs = $conn->prepare('SELECT accion, detalle, creado FROM admin_bitacora WHERE cliente_id = ? ORDER BY creado DESC, id DESC LIMIT 15');
                $bs->bind_param('i', $id); $bs->execute();
                $bit = $bs->get_result()->fetch_all(MYSQLI_ASSOC);
            } catch (Throwable $e) {}
        }
        $totalCompras = array_sum(array_map(fn($p) => $p['estado_pago'] === 'pagado' ? (int)$p['total'] : 0, $pedidos));
        $fechaReg = $dateCol && !empty($c[$dateCol]) ? pedido_fecha($c[$dateCol], false) : '—';
        $estadoVal = (string)($c['estado'] ?? 'activo');
        ?>
<!DOCTYPE html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Cliente <?= pedido_h($c['primer_nombre'] ?? '') ?> | Admin</title>
<link rel="icon" href="../images/favicon.webp" type="image/webp">
<link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Lato:wght@400;700;900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="admin.css?v=2"></head><body class="adm">
<?php $nav = 'clientes'; include __DIR__ . '/_nav.php'; ?>
<main class="adm-wrap">
<h1><?= pedido_h(($c['primer_nombre'] ?? '') . ' ' . ($c['primer_apellido'] ?? '')) ?></h1>
<p class="adm-sub">Documento <?= pedido_h($c['documento'] ?? '') ?> · registrado el <?= pedido_h($fechaReg) ?> ·
    <span class="pill <?= pedido_h($estadoVal) ?>"><?= pedido_h($estadoVal) ?></span> · <a href="admin-clientes">← todos los clientes</a></p>
<?php if ($msg): ?><div class="msg ok">✔ <?= pedido_h($msg) ?></div><?php endif; ?>
<?php if ($nuevaClave): ?><div class="msg warn">Nueva contraseña: <span class="newpw"><?= pedido_h($nuevaClave) ?></span></div><?php endif; ?>
<?php if ($err): ?><div class="msg err"><?= pedido_h($err) ?></div><?php endif; ?>

<div class="grid2">
<section class="card"><h2>Datos del cliente</h2>
<form method="post"><input type="hidden" name="auth_token" value="<?= auth_form_token() ?>"><input type="hidden" name="accion" value="editar"><input type="hidden" name="id" value="<?= $id ?>">
    <div class="row2"><label class="f">Primer nombre<input name="primer_nombre" required value="<?= pedido_h($c['primer_nombre'] ?? '') ?>"></label>
        <label class="f">Segundo nombre<input name="segundo_nombre" value="<?= pedido_h($c['segundo_nombre'] ?? '') ?>"></label></div>
    <div class="row2"><label class="f">Primer apellido<input name="primer_apellido" required value="<?= pedido_h($c['primer_apellido'] ?? '') ?>"></label>
        <label class="f">Segundo apellido<input name="segundo_apellido" value="<?= pedido_h($c['segundo_apellido'] ?? '') ?>"></label></div>
    <div class="row2"><label class="f">Documento<input name="documento" required value="<?= pedido_h($c['documento'] ?? '') ?>"></label>
        <label class="f">Correo<input type="email" name="correo" required value="<?= pedido_h($c['correo'] ?? '') ?>"></label></div>
    <div class="row2"><label class="f">Teléfono<input name="telefono" value="<?= pedido_h($c['telefono'] ?? '') ?>"></label>
        <label class="f">Ciudad<input name="ciudad" value="<?= pedido_h($c['ciudad'] ?? '') ?>"></label></div>
    <label class="f" style="margin-bottom:12px">Dirección<input name="direccion" value="<?= pedido_h($c['direccion'] ?? '') ?>"></label>
    <div class="row2"><label class="f">Estado de la cuenta<select name="estado"><option value="activo" <?= $estadoVal === 'activo' ? 'selected' : '' ?>>Activo</option><option value="inactivo" <?= $estadoVal !== 'activo' ? 'selected' : '' ?>>Inactivo (no puede ingresar)</option></select></label></div>
    <label class="f" style="margin-bottom:14px">Notas internas<textarea name="notas_admin" rows="2"><?= pedido_h($c['notas_admin'] ?? '') ?></textarea></label>
    <button class="btn" type="submit">Guardar datos</button>
</form></section>

<div>
<section class="card"><h2>Cambiar contraseña</h2>
<p class="muted" style="margin:0 0 10px">Escribe una nueva o usa «Sugerir» para generar una segura. Al guardar se cierran sus sesiones abiertas.</p>
<form method="post" autocomplete="off"><input type="hidden" name="auth_token" value="<?= auth_form_token() ?>"><input type="hidden" name="accion" value="clave"><input type="hidden" name="id" value="<?= $id ?>">
    <div class="pwbox"><input class="in" id="nueva_clave" name="nueva_clave" type="text" minlength="10" maxlength="72" required placeholder="Nueva contraseña" autocomplete="new-password">
        <button class="btn alt" type="button" id="sugerir">Sugerir</button></div>
    <p class="muted" id="fuerza" style="margin:8px 0 12px">Mínimo 10 caracteres, con mayúscula, minúscula y número.</p>
    <button class="btn" type="submit">Cambiar contraseña</button>
</form></section>

<section class="card"><h2>Resumen</h2>
    <p><strong><?= count($pedidos) ?></strong> pedidos · <strong><?= pedido_h(pedido_cop($totalCompras)) ?></strong> pagados</p>
    <p class="muted">Último cambio de contraseña: <?= !empty($c['password_cambiada_en']) ? pedido_h(pedido_fecha($c['password_cambiada_en'])) : 'nunca' ?></p>
</section>

<section class="card" style="border-color:#c0243f"><h2 style="color:#c0243f">Eliminar cliente</h2>
<p class="muted" style="margin:0 0 10px">Se borra la cuenta, pero <strong>sus facturas se conservan</strong>. No se puede deshacer.</p>
<form method="post" onsubmit="return confirm('¿Eliminar definitivamente a este cliente?')"><input type="hidden" name="auth_token" value="<?= auth_form_token() ?>"><input type="hidden" name="accion" value="eliminar"><input type="hidden" name="id" value="<?= $id ?>">
    <label class="f" style="margin-bottom:10px">Escribe su documento (<?= pedido_h($c['documento'] ?? '') ?>) para confirmar<input name="confirmar" required autocomplete="off"></label>
    <button class="btn danger" type="submit">Eliminar cliente</button></form></section>
</div>
</div>

<section class="card"><h2>Pedidos del cliente</h2>
<?php if (!$pedidos): ?><p class="muted">Todavía no ha hecho pedidos.</p><?php else: ?>
<div class="tbl-wrap"><table class="t"><thead><tr><th>Factura</th><th>Fecha</th><th>Método</th><th>Pago</th><th>Pedido</th><th class="num">Total</th></tr></thead><tbody>
<?php foreach ($pedidos as $p): ?><tr><td><a href="admin-pedidos?n=<?= rawurlencode($p['numero_factura']) ?>"><?= pedido_h($p['numero_factura']) ?></a></td>
<td><?= pedido_h(pedido_fecha($p['creado'])) ?></td><td><?= pedido_h(PEDIDO_METODOS[$p['metodo_pago']] ?? '') ?></td>
<td><span class="pill <?= pedido_h($p['estado_pago']) ?>"><?= pedido_h(PEDIDO_ESTADOS_PAGO[$p['estado_pago']] ?? $p['estado_pago']) ?></span></td>
<td><span class="pill <?= pedido_h($p['estado_pedido']) ?>"><?= pedido_h(PEDIDO_ESTADOS[$p['estado_pedido']] ?? $p['estado_pedido']) ?></span></td>
<td class="num"><strong><?= pedido_h(pedido_cop((int)$p['total'])) ?></strong></td></tr><?php endforeach; ?>
</tbody></table></div><?php endif; ?></section>

<?php if ($bit): ?><section class="card"><h2>Acciones del administrador</h2><ul class="timeline">
<?php foreach ($bit as $b): ?><li><?= pedido_h($b['detalle']) ?><small><?= pedido_h(pedido_fecha($b['creado'])) ?></small></li><?php endforeach; ?></ul></section><?php endif; ?>
</main>
<script>
(() => {
  const input = document.getElementById('nueva_clave'), hint = document.getElementById('fuerza');
  const pick = (set, n) => Array.from(crypto.getRandomValues(new Uint32Array(n)), v => set[v % set.length]);
  document.getElementById('sugerir').addEventListener('click', () => {
    const lower = 'abcdefghijkmnopqrstuvwxyz', upper = 'ABCDEFGHJKLMNPQRSTUVWXYZ', digits = '23456789', sym = '!@#$%&*?';
    const chars = [...pick(lower, 6), ...pick(upper, 4), ...pick(digits, 3), ...pick(sym, 1)];
    for (let i = chars.length - 1; i > 0; i--) { const j = crypto.getRandomValues(new Uint32Array(1))[0] % (i + 1); [chars[i], chars[j]] = [chars[j], chars[i]]; }
    input.value = chars.join(''); input.dispatchEvent(new Event('input'));
  });
  input.addEventListener('input', () => {
    const v = input.value, ok = v.length >= 10 && /[a-z]/.test(v) && /[A-Z]/.test(v) && /\d/.test(v);
    hint.textContent = ok ? '✔ Contraseña segura.' : 'Mínimo 10 caracteres, con mayúscula, minúscula y número.';
  });
})();
</script>
</body></html>
<?php
        exit;
    }
}

/* ---------- Listado ---------- */
$q = trim((string)($_GET['q'] ?? ''));
$like = '%' . $q . '%';
$rows = [];
$listError = '';

try {
    $selTel = $hasCol('telefono') ? 'c.telefono' : "'' AS telefono";
    $selEstado = $hasCol('estado') ? 'c.estado' : "'activo' AS estado";
    $selFecha = $dateCol ? "c.{$dateCol} AS fecha_reg" : 'NULL AS fecha_reg';
    $hasPedidos = $hasTable('pedidos');
    $selPedidos = $hasPedidos ? '(SELECT COUNT(*) FROM pedidos p WHERE p.cliente_id = c.id) AS pedidos' : '0 AS pedidos';
    $selPagado = $hasPedidos ? "(SELECT COALESCE(SUM(p.total),0) FROM pedidos p WHERE p.cliente_id = c.id AND p.estado_pago='pagado') AS pagado" : '0 AS pagado';

    $sql = "SELECT c.id, c.primer_nombre, c.primer_apellido, c.documento, c.correo, {$selTel}, {$selEstado}, {$selFecha}, {$selPedidos}, {$selPagado} FROM clientes c";

    $types = '';
    $args = [];
    if ($q !== '') {
        $nameParts = ['c.primer_nombre'];
        if ($hasCol('segundo_nombre')) $nameParts[] = 'c.segundo_nombre';
        $nameParts[] = 'c.primer_apellido';
        if ($hasCol('segundo_apellido')) $nameParts[] = 'c.segundo_apellido';
        $conds = ["CONCAT_WS(' ', " . implode(', ', $nameParts) . ') LIKE ?', 'c.documento LIKE ?', 'c.correo LIKE ?'];
        $types = 'sss';
        $args = [$like, $like, $like];
        if ($hasCol('telefono')) {
            $conds[] = 'c.telefono LIKE ?';
            $types .= 's';
            $args[] = $like;
        }
        $sql .= ' WHERE ' . implode(' OR ', $conds);
    }

    $orderBy = $dateCol ? "c.{$dateCol} DESC, c.id DESC" : 'c.id DESC';
    $sql .= " ORDER BY {$orderBy} LIMIT 200";

    $s = $conn->prepare($sql);
    if ($types !== '') $s->bind_param($types, ...$args);
    $s->execute();
    $rows = $s->get_result()->fetch_all(MYSQLI_ASSOC);
} catch (Throwable $e) {
    error_log('admin-clientes list: ' . $e->getMessage());
    $listError = 'No se pudo cargar la lista de clientes. Revisa que la tabla clientes exista en la base de datos.';
}
?>
<!DOCTYPE html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Clientes | Admin</title>
<link rel="icon" href="../images/favicon.webp" type="image/webp">
<link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Lato:wght@400;700;900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="admin.css?v=2"></head><body class="adm">
<?php $nav = 'clientes'; include __DIR__ . '/_nav.php'; ?>
<main class="adm-wrap">
<h1>Clientes</h1>
<p class="adm-sub">Cualquier persona puede registrarse desde la página. Aquí los gestionas: editar datos, cambiar contraseña, eliminar y ver sus pedidos.</p>
<?php if (isset($_GET['eliminado'])): ?><div class="msg ok">✔ Cliente eliminado. Sus facturas se conservaron.</div><?php endif; ?>
<?php if ($listError): ?><div class="msg err">✖ <?= pedido_h($listError) ?></div><?php endif; ?>
<form class="card" method="get"><div class="filters">
    <label class="f" style="grid-column: span 2">Buscar<input type="search" name="q" value="<?= pedido_h($q) ?>" placeholder="Nombre, documento, correo o teléfono"></label>
    <div><button class="btn" type="submit">Buscar</button> <a class="btn alt" href="admin-clientes">Limpiar</a></div>
</div></form>
<section class="card"><div class="tbl-wrap"><table class="t">
<thead><tr><th>Cliente</th><th>Contacto</th><th>Registro</th><th class="num">Pedidos</th><th class="num">Pagado</th><th>Estado</th></tr></thead><tbody>
<?php if (!$rows): ?><tr><td colspan="6" class="muted" style="text-align:center;padding:26px">No hay clientes<?= $q !== '' ? ' con esa búsqueda' : '' ?>.</td></tr><?php endif; ?>
<?php foreach ($rows as $r): ?>
<tr><td><a href="admin-clientes?id=<?= (int)$r['id'] ?>"><?= pedido_h(($r['primer_nombre'] ?? '') . ' ' . ($r['primer_apellido'] ?? '')) ?></a><br><span class="muted">Doc. <?= pedido_h($r['documento'] ?? '') ?></span></td>
<td><?= pedido_h($r['correo'] ?? '') ?><br><span class="muted"><?= pedido_h($r['telefono'] ?? '') ?></span></td>
<td><?= !empty($r['fecha_reg']) ? pedido_h(pedido_fecha($r['fecha_reg'], false)) : '—' ?></td>
<td class="num"><?= (int)$r['pedidos'] ?></td><td class="num"><?= pedido_h(pedido_cop((int)$r['pagado'])) ?></td>
<td><span class="pill <?= pedido_h($r['estado'] ?? 'activo') ?>"><?= pedido_h($r['estado'] ?? 'activo') ?></span></td></tr>
<?php endforeach; ?>
</tbody></table></div></section>
</main></body></html>
