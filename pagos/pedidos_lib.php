<?php
/* ============================================================
   Pedidos y facturas · Delicias Benditas
   Funciones compartidas por checkout, factura, historial y admin.
============================================================ */
require_once __DIR__ . '/../db_connection.php';

const PEDIDO_METODOS = [
    'wompi' => 'Pago en línea (Wompi)',
    'transferencia' => 'Transferencia bancaria',
    'contraentrega' => 'Contraentrega (efectivo)',
];
const PEDIDO_ESTADOS = [
    'recibido' => 'Recibido', 'preparando' => 'Preparando', 'enviado' => 'Enviado',
    'entregado' => 'Entregado', 'cancelado' => 'Cancelado',
];
const PEDIDO_ESTADOS_PAGO = [
    'pendiente' => 'Pendiente', 'por_verificar' => 'Por verificar', 'pagado' => 'Pagado',
    'rechazado' => 'Rechazado', 'anulado' => 'Anulado',
];
const PEDIDO_COSTO_DOMICILIO = 11900;
const PEDIDO_DIR_RECOGER = 'Recoger en punto (Carrera 47 # 48-65 INT 803, Medellín)';
const PEDIDO_TIPOS_DOC = [
    'CC' => 'Cédula de ciudadanía',
    'CE' => 'Cédula de extranjería',
    'TI' => 'Tarjeta de identidad',
    'PP' => 'Pasaporte',
    'NIT' => 'NIT',
];

function pedido_costo_envio(array $pedido): int {
    return max(0, (int)($pedido['total'] ?? 0) - (int)($pedido['subtotal'] ?? 0));
}

function pedido_es_recoger(array $pedido): bool {
    return pedido_costo_envio($pedido) === 0
        && stripos((string)($pedido['direccion_entrega'] ?? ''), 'Recoger en punto') === 0;
}

/** Conexión con la hora de la base fija en UTC: así las fechas se guardan y se leen siempre igual. */
function pedido_db(): mysqli {
    try {
        $c = delicias_db_connect();
        $c->query("SET time_zone = '+00:00'");
        return $c;
    } catch (mysqli_sql_exception $e) {
        error_log("Delicias Benditas: conexión MySQL fallida en pedidos (" . $e->getCode() . ").");
        http_response_code(503);
        exit("El servicio no está disponible en este momento. Intenta de nuevo más tarde.");
    }
}

function pedido_h(?string $v): string {
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function pedido_cop(int $v): string {
    return '$' . number_format($v, 0, ',', '.') . ' COP';
}

function pedido_fecha(?string $dt, bool $conHora = true): string {
    if (!$dt) return '—';
    $t = new DateTimeImmutable($dt, new DateTimeZone('UTC'));
    $t = $t->setTimezone(new DateTimeZone('America/Bogota'));
    $meses = ['ene','feb','mar','abr','may','jun','jul','ago','sep','oct','nov','dic'];
    $s = $t->format('j') . ' ' . $meses[(int)$t->format('n') - 1] . ' ' . $t->format('Y');
    return $conHora ? $s . ', ' . $t->format('g:i a') : $s;
}

function pedido_ajustes(mysqli $conn): array {
    $out = [];
    try {
        $res = $conn->query('SELECT clave, valor FROM ajustes');
        while ($row = $res->fetch_assoc()) $out[$row['clave']] = (string)$row['valor'];
    } catch (mysqli_sql_exception $e) {
        // La tabla ajustes aún no existe: se usan los valores por defecto.
    }
    return $out + [
        'transferencia_banco' => '', 'transferencia_tipo_cuenta' => '', 'transferencia_numero' => '',
        'transferencia_titular' => 'Delicias Benditas', 'transferencia_documento' => '',
        'transferencia_instrucciones' => 'Envía el comprobante por WhatsApp indicando tu número de factura.',
        'contraentrega_instrucciones' => 'Paga en efectivo al recibir tu pedido.',
        'hora_corte_mismo_dia' => '16:00',
        'correo_pedidos' => delicias_env('DELICIAS_MAIL_PEDIDOS') ?: 'pedidos@deliciasbenditas.com, gerencia@deliciasbenditas.com',
    ];
}

/**
 * Cuándo sale el pedido.
 * - Listos para consumo / hojaldrados: el mismo día si se confirma antes de la hora de corte.
 * - Congelados: siempre el siguiente día hábil.
 * Día hábil = lunes a viernes. (No contempla festivos.)
 */
function pedido_entrega(array $items, string $corte = '16:00', ?DateTimeImmutable $ahora = null): array {
    $tz = new DateTimeZone('America/Bogota');
    $ahora = ($ahora ?? new DateTimeImmutable('now', $tz))->setTimezone($tz);
    $congelados = false; $listos = false;
    foreach ($items as $it) {
        if (($it['linea'] ?? '') === 'congelados') $congelados = true; else $listos = true;
    }
    [$h, $m] = array_map('intval', explode(':', preg_match('/^\d{1,2}:\d{2}$/', $corte) ? $corte : '16:00'));
    $limite = $ahora->setTime($h, $m);
    $dow = (int)$ahora->format('N');
    $abierto = $dow <= 5 && $ahora < $limite;

    $siguiente = $ahora->modify('+1 day');
    while ((int)$siguiente->format('N') >= 6) $siguiente = $siguiente->modify('+1 day');
    $horaTxt = $limite->format('g:i') . ' p.m.';

    if ($listos && !$congelados && $abierto) {
        return ['tipo' => 'mismo_dia', 'fecha' => $ahora->format('Y-m-d'),
            'mensaje' => "Tu pedido sale HOY: lo confirmaste antes de las $horaTxt"];
    }
    if ($listos && !$congelados) {
        return ['tipo' => 'siguiente_dia_habil', 'fecha' => $siguiente->format('Y-m-d'),
            'mensaje' => "Los pedidos confirmados después de las $horaTxt (o en fin de semana) salen el siguiente día hábil."];
    }
    if ($listos && $congelados) {
        return ['tipo' => 'siguiente_dia_habil', 'fecha' => $siguiente->format('Y-m-d'),
            'mensaje' => 'Tu pedido incluye congelados, que siempre salen el siguiente día hábil. Por eso se entrega completo ese día.'];
    }
    return ['tipo' => 'siguiente_dia_habil', 'fecha' => $siguiente->format('Y-m-d'),
        'mensaje' => 'Los congelados siempre se entregan el siguiente día hábil.'];
}

function pedido_historial(mysqli $conn, int $pedidoId, ?string $estadoPedido, ?string $estadoPago, string $nota, ?int $adminId = null): void {
    $conn->query("SET time_zone = '+00:00'");
    $stmt = $conn->prepare('INSERT INTO pedido_historial (pedido_id, estado_pedido, estado_pago, nota, admin_id) VALUES (?, ?, ?, ?, ?)');
    $stmt->bind_param('isssi', $pedidoId, $estadoPedido, $estadoPago, $nota, $adminId);
    $stmt->execute();
}

function pedido_siguiente_factura(mysqli $conn): string {
    $anio = (int)(new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('Y');
    $stmt = $conn->prepare('INSERT INTO factura_consecutivo (anio, ultimo) VALUES (?, LAST_INSERT_ID(1))
        ON DUPLICATE KEY UPDATE ultimo = LAST_INSERT_ID(ultimo + 1)');
    $stmt->bind_param('i', $anio);
    $stmt->execute();
    $n = (int)$conn->insert_id;
    return sprintf('DB-%d-%06d', $anio, $n);
}

/**
 * Crea el pedido con su factura, ítems e historial. Devuelve [id, numero_factura].
 * $cliente: fila de clientes. $lineas: [['producto'=>array del catálogo,'cantidad'=>int], ...]
 */
function pedido_crear(mysqli $conn, array $cliente, array $lineas, string $metodo, array $entrega, array $datos): array {
    if (!isset(PEDIDO_METODOS[$metodo])) throw new InvalidArgumentException('Método de pago inválido.');
    $subtotal = 0;
    foreach ($lineas as $l) $subtotal += $l['producto']['precio'] * $l['cantidad'];
    $modalidad = (($datos['modalidad_entrega'] ?? 'domicilio') === 'recoger') ? 'recoger' : 'domicilio';
    $costoEnvio = $modalidad === 'domicilio' ? PEDIDO_COSTO_DOMICILIO : 0;
    $nombre = trim(implode(' ', array_filter([$cliente['primer_nombre'] ?? '', $cliente['segundo_nombre'] ?? '',
        $cliente['primer_apellido'] ?? '', $cliente['segundo_apellido'] ?? ''])));
    $estadoPago = $metodo === 'transferencia' ? 'por_verificar' : 'pendiente';

    $conn->begin_transaction();
    try {
        $numero = pedido_siguiente_factura($conn);
        $stmt = $conn->prepare('INSERT INTO pedidos
            (numero_factura, cliente_id, cliente_nombre, cliente_documento, cliente_correo, cliente_telefono,
             direccion_entrega, ciudad_entrega, metodo_pago, estado_pago, subtotal, total, tipo_entrega,
             fecha_entrega_estimada, notas_cliente)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
        $cid = !empty($cliente['id']) ? (int)$cliente['id'] : null; // null = compra como invitado
        $doc = trim((string)($datos['documento'] ?? ($cliente['documento'] ?? '')));
        $correo = (string)$cliente['correo'];
        $tel = $datos['telefono'];
        $dir = $modalidad === 'recoger' ? PEDIDO_DIR_RECOGER : $datos['direccion'];
        $ciu = $modalidad === 'recoger' ? 'Medellín' : $datos['ciudad'];
        $notas = $datos['notas'];
        $total = $subtotal + $costoEnvio;
        $stmt->bind_param('sissssssssiisss', $numero, $cid, $nombre, $doc, $correo, $tel, $dir, $ciu,
            $metodo, $estadoPago, $subtotal, $total, $entrega['tipo'], $entrega['fecha'], $notas);
        $stmt->execute();
        $pedidoId = (int)$conn->insert_id;

        $ins = $conn->prepare('INSERT INTO pedido_items (pedido_id, producto_id, nombre, linea, unidades, cantidad, precio_unitario, subtotal)
            VALUES (?,?,?,?,?,?,?,?)');
        foreach ($lineas as $l) {
            $p = $l['producto']; $q = (int)$l['cantidad']; $sub = $p['precio'] * $q;
            $ins->bind_param('issssiii', $pedidoId, $p['id'], $p['nombre'], $p['linea'], $p['unidades'], $q, $p['precio'], $sub);
            $ins->execute();
        }
        $modalidadNota = $modalidad === 'domicilio'
            ? ('Domicilio +' . pedido_cop($costoEnvio))
            : 'Pasar a recoger en punto';
        pedido_historial($conn, $pedidoId, 'recibido', $estadoPago, 'Pedido creado por el cliente (' . PEDIDO_METODOS[$metodo] . ' · ' . $modalidadNota . ').');
        $conn->commit();
    } catch (Throwable $e) {
        $conn->rollback();
        throw $e;
    }
    return [$pedidoId, $numero];
}

/** Sincroniza el estado de pago de la factura cuando Wompi confirma la transacción. */
function pedido_sync_wompi(mysqli $conn, string $referencia, string $estadoWompi): void {
    $map = ['APPROVED' => 'pagado', 'DECLINED' => 'rechazado', 'ERROR' => 'rechazado', 'VOIDED' => 'anulado', 'PENDING' => 'pendiente'];
    if (!isset($map[$estadoWompi])) return;
    $nuevo = $map[$estadoWompi];
    $stmt = $conn->prepare('SELECT id, numero_factura, estado_pago FROM pedidos WHERE wompi_referencia = ? LIMIT 1');
    $stmt->bind_param('s', $referencia);
    $stmt->execute();
    $stmt->bind_result($id, $numeroFactura, $actual);
    if (!$stmt->fetch()) return;
    $stmt->close();
    if ($actual === $nuevo || ($actual === 'pagado' && $nuevo !== 'anulado')) return;
    $up = $conn->prepare('UPDATE pedidos SET estado_pago = ? WHERE id = ?');
    $up->bind_param('si', $nuevo, $id);
    $up->execute();
    pedido_historial($conn, (int)$id, null, $nuevo, 'Wompi informó: ' . $estadoWompi . '.');
    if ($nuevo === 'pagado' && $actual !== 'pagado' && is_string($numeroFactura) && $numeroFactura !== '') {
        pedido_notificar_admin($conn, $numeroFactura, 'wompi_pagado');
    }
}

/** Un pedido con sus ítems e historial, o null. */
function pedido_cargar(mysqli $conn, string $numero): ?array {
    $stmt = $conn->prepare('SELECT * FROM pedidos WHERE numero_factura = ? LIMIT 1');
    $stmt->bind_param('s', $numero);
    $stmt->execute();
    $pedido = $stmt->get_result()->fetch_assoc();
    if (!$pedido) return null;
    $id = (int)$pedido['id'];
    $items = $conn->prepare('SELECT * FROM pedido_items WHERE pedido_id = ? ORDER BY id');
    $items->bind_param('i', $id);
    $items->execute();
    $pedido['items'] = $items->get_result()->fetch_all(MYSQLI_ASSOC);
    $hist = $conn->prepare('SELECT * FROM pedido_historial WHERE pedido_id = ? ORDER BY creado, id');
    $hist->bind_param('i', $id);
    $hist->execute();
    $pedido['historial'] = $hist->get_result()->fetch_all(MYSQLI_ASSOC);
    return $pedido;
}

/** Línea del carrito de sesión → [['producto'=>..., 'cantidad'=>...]] solo con productos existentes. */
function pedido_lineas_carrito(array $carrito, array $productos_por_id): array {
    $lineas = [];
    foreach ($carrito as $id => $cant) {
        $cant = (int)$cant;
        if ($cant < 1 || !isset($productos_por_id[$id])) continue;
        if (!empty($productos_por_id[$id]['consultar_whatsapp']) || (int)($productos_por_id[$id]['precio'] ?? 0) <= 0) continue;
        $lineas[] = ['producto' => $productos_por_id[$id], 'cantidad' => min(99, $cant)];
    }
    return $lineas;
}

/** Recuerda en la sesión las facturas hechas sin cuenta, para poder verlas después. */
function pedido_recordar_invitado(string $numero): void {
    $_SESSION['facturas_invitado'][$numero] = true;
}

/** Al iniciar sesión o registrarse, las facturas de invitado de esta sesión pasan al historial del cliente. */
function pedido_vincular_invitado(int $clienteId): void {
    $numeros = array_keys($_SESSION['facturas_invitado'] ?? []);
    if (!$numeros || $clienteId < 1) return;
    try {
        $conn = pedido_db();
        $up = $conn->prepare('UPDATE pedidos SET cliente_id = ? WHERE numero_factura = ? AND cliente_id IS NULL');
        foreach ($numeros as $n) {
            $up->bind_param('is', $clienteId, $n);
            $up->execute();
        }
        unset($_SESSION['facturas_invitado']);
    } catch (Throwable $e) {
        error_log('Vincular facturas: ' . $e->getMessage());
    }
}

/** Extrae correos válidos separados por coma o punto y coma (protegido contra inyección de cabeceras). */
function pedido_parse_correos(string $raw): array {
    $valid = [];
    foreach (preg_split('/[,;]+/', $raw) ?: [] as $part) {
        $addr = trim(str_replace(["\r", "\n"], '', $part));
        if ($addr !== '' && filter_var($addr, FILTER_VALIDATE_EMAIL)) {
            $valid[] = $addr;
        }
    }
    return array_values(array_unique($valid));
}

/** Envío HTML UTF-8 interno usando el servidor de correo del hosting (From del mismo dominio). */
function pedido_enviar_html(array $destinatarios, string $asunto, string $html, ?string $replyTo = null): bool {
    if (!$destinatarios) return false;
    $fromRaw = trim(str_replace(["\r", "\n"], '', (string)(delicias_env('DELICIAS_MAIL_FROM') ?: 'pedidos@deliciasbenditas.com')));
    $from = filter_var($fromRaw, FILTER_VALIDATE_EMAIL) ? $fromRaw : 'pedidos@deliciasbenditas.com';

    $asuntoLimpio = trim(str_replace(["\r", "\n"], ' ', $asunto));
    $asuntoCod = '=?UTF-8?B?' . base64_encode($asuntoLimpio) . '?=';

    $headers = [
        'MIME-Version: 1.0',
        'Content-Type: text/html; charset=UTF-8',
        'From: Delicias Benditas <' . $from . '>',
    ];
    if ($replyTo !== null) {
        $rt = trim(str_replace(["\r", "\n"], '', $replyTo));
        if ($rt !== '' && filter_var($rt, FILTER_VALIDATE_EMAIL)) {
            $headers[] = 'Reply-To: ' . $rt;
        }
    }
    $headersStr = implode("\r\n", $headers);
    $to = implode(', ', $destinatarios);

    $ok = @mail($to, $asuntoCod, $html, $headersStr, '-f' . $from);
    if (!$ok) {
        $ok = @mail($to, $asuntoCod, $html, $headersStr);
    }
    if (!$ok) {
        error_log('Delicias Benditas: mail() devolvió false al notificar a ' . $to);
    }
    return $ok;
}

/** Notifica por correo SOLO al equipo de Delicias Benditas (nunca al cliente). */
function pedido_notificar_admin(mysqli $conn, string $numeroFactura, string $motivo = 'nuevo'): bool {
    try {
        $pedido = pedido_cargar($conn, $numeroFactura);
        if (!$pedido) return false;

        $ajustes = pedido_ajustes($conn);
        $destinatarios = pedido_parse_correos((string)($ajustes['correo_pedidos'] ?? ''));
        if (!$destinatarios) {
            $destinatarios = ['pedidos@deliciasbenditas.com', 'gerencia@deliciasbenditas.com'];
        }

        $num = (string)$pedido['numero_factura'];
        $metodoClave = (string)($pedido['metodo_pago'] ?? '');
        $metodoTxt = PEDIDO_METODOS[$metodoClave] ?? $metodoClave;
        $estadoPagoClave = (string)($pedido['estado_pago'] ?? 'pendiente');
        $estadoPagoTxt = PEDIDO_ESTADOS_PAGO[$estadoPagoClave] ?? $estadoPagoClave;
        $totalTxt = pedido_cop((int)$pedido['total']);
        $subtotalTxt = pedido_cop((int)$pedido['subtotal']);
        $costoEnvio = pedido_costo_envio($pedido);
        $esRecoger = pedido_es_recoger($pedido);
        $modalidadTxt = $esRecoger
            ? 'Pasar a recoger en punto ($0 COP)'
            : ($costoEnvio > 0 ? ('Domicilio (+' . pedido_cop($costoEnvio) . ')') : 'Domicilio');
        $clienteNombre = (string)($pedido['cliente_nombre'] ?? 'Cliente');
        $clienteCorreo = (string)($pedido['cliente_correo'] ?? '');
        $clienteTel = (string)($pedido['cliente_telefono'] ?? '');
        $telDigitos = preg_replace('/\D+/', '', $clienteTel);
        if ($telDigitos !== '' && strlen($telDigitos) === 10) {
            $telDigitos = '57' . $telDigitos;
        }
        $waLink = $telDigitos !== '' ? ('https://wa.me/' . $telDigitos) : '';
        $fechaEntrega = !empty($pedido['fecha_entrega_estimada'])
            ? pedido_fecha($pedido['fecha_entrega_estimada'] . ' 12:00:00', false)
            : 'Por confirmar';
        $fechaCreado = pedido_fecha((string)($pedido['creado'] ?? ''), true);
        $adminUrl = 'https://deliciasbenditas.com/admin/admin-pedidos?n=' . rawurlencode($num);

        $etiqueta = $motivo === 'wompi_pagado' ? 'PAGO CONFIRMADO EN WOMPI' : 'NUEVO PEDIDO RECIBIDO';
        $asunto = ($motivo === 'wompi_pagado'
            ? "Nuevo pedido PAGADO (Wompi) {$num} · {$totalTxt} · {$clienteNombre}"
            : "Nuevo pedido {$num} ({$metodoTxt}) · {$totalTxt} · {$clienteNombre}");

        $filasItems = '';
        foreach ($pedido['items'] ?? [] as $it) {
            $filasItems .= '<tr>'
                . '<td style="padding:10px 8px;border-bottom:1px solid #f0e4e8;color:#3a1d27;font-weight:700">'
                . pedido_h($it['nombre'])
                . '<div style="font-size:12px;font-weight:400;color:#7a5360">'
                . pedido_h(ucfirst((string)$it['linea'])) . ' · ' . pedido_h($it['unidades'])
                . '</div></td>'
                . '<td style="padding:10px 8px;border-bottom:1px solid #f0e4e8;text-align:center;color:#3a1d27">' . (int)$it['cantidad'] . '</td>'
                . '<td style="padding:10px 8px;border-bottom:1px solid #f0e4e8;text-align:right;color:#3a1d27">' . pedido_h(pedido_cop((int)$it['precio_unitario'])) . '</td>'
                . '<td style="padding:10px 8px;border-bottom:1px solid #f0e4e8;text-align:right;color:#801D3A;font-weight:700">' . pedido_h(pedido_cop((int)$it['subtotal'])) . '</td>'
                . '</tr>';
        }

        $notasHtml = '';
        if (trim((string)($pedido['notas_cliente'] ?? '')) !== '') {
            $notasHtml = '<tr><td style="padding:6px 0;color:#7a5360;width:140px;vertical-align:top"><strong>Notas:</strong></td>'
                . '<td style="padding:6px 0;color:#3a1d27">' . nl2br(pedido_h($pedido['notas_cliente'])) . '</td></tr>';
        }
        $docHtml = '';
        if (trim((string)($pedido['cliente_documento'] ?? '')) !== '') {
            $docHtml = '<tr><td style="padding:6px 0;color:#7a5360"><strong>Documento:</strong></td>'
                . '<td style="padding:6px 0;color:#3a1d27">' . pedido_h($pedido['cliente_documento']) . '</td></tr>';
        }
        $telHtml = pedido_h($clienteTel);
        if ($waLink !== '') {
            $telHtml .= ' · <a href="' . pedido_h($waLink) . '" style="color:#1b8a4b;font-weight:700;text-decoration:none">Abrir WhatsApp →</a>';
        }

        $html = '<!DOCTYPE html><html lang="es"><head><meta charset="utf-8"></head>'
            . '<body style="margin:0;padding:20px;background:#faf5f0;font-family:Arial,Helvetica,sans-serif;color:#3a1d27">'
            . '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:640px;margin:0 auto;background:#ffffff;border-radius:16px;overflow:hidden;border:1px solid #eadce0">'
            . '<tr><td style="background:#801D3A;padding:24px 28px;color:#ffffff">'
            . '<div style="display:inline-block;padding:4px 10px;border-radius:999px;background:#FFE278;color:#801D3A;font-size:11px;font-weight:900;letter-spacing:1px">' . pedido_h($etiqueta) . '</div>'
            . '<h1 style="margin:12px 0 4px;font-size:24px;line-height:1.2;color:#ffffff">Pedido ' . pedido_h($num) . '</h1>'
            . '<div style="font-size:14px;color:#ffefb3">Total: <strong>' . pedido_h($totalTxt) . '</strong> · ' . pedido_h($metodoTxt) . ' · Estado pago: <strong>' . pedido_h($estadoPagoTxt) . '</strong></div>'
            . '</td></tr>'
            . '<tr><td style="padding:24px 28px">'
            . '<h2 style="margin:0 0 10px;font-size:15px;text-transform:uppercase;letter-spacing:.8px;color:#801D3A">Datos del cliente y entrega</h2>'
            . '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="font-size:14px;background:#fffbf5;border:1px solid #f0e4e8;border-radius:10px;padding:12px 16px">'
            . '<tr><td style="padding:6px 0;color:#7a5360;width:140px"><strong>Cliente:</strong></td><td style="padding:6px 0;color:#3a1d27">' . pedido_h($clienteNombre) . '</td></tr>'
            . $docHtml
            . '<tr><td style="padding:6px 0;color:#7a5360"><strong>Teléfono:</strong></td><td style="padding:6px 0;color:#3a1d27">' . $telHtml . '</td></tr>'
            . '<tr><td style="padding:6px 0;color:#7a5360"><strong>Correo:</strong></td><td style="padding:6px 0;color:#3a1d27">' . pedido_h($clienteCorreo) . '</td></tr>'
            . '<tr><td style="padding:6px 0;color:#7a5360"><strong>Modalidad:</strong></td><td style="padding:6px 0;color:#801D3A;font-weight:700">' . pedido_h($modalidadTxt) . '</td></tr>'
            . '<tr><td style="padding:6px 0;color:#7a5360"><strong>Dirección:</strong></td><td style="padding:6px 0;color:#3a1d27">' . pedido_h($pedido['direccion_entrega']) . ' — ' . pedido_h($pedido['ciudad_entrega']) . '</td></tr>'
            . '<tr><td style="padding:6px 0;color:#7a5360"><strong>Entrega est.:</strong></td><td style="padding:6px 0;color:#3a1d27">' . pedido_h($fechaEntrega) . '</td></tr>'
            . '<tr><td style="padding:6px 0;color:#7a5360"><strong>Fecha pedido:</strong></td><td style="padding:6px 0;color:#3a1d27">' . pedido_h($fechaCreado) . '</td></tr>'
            . $notasHtml
            . '</table>'
            . '<h2 style="margin:22px 0 10px;font-size:15px;text-transform:uppercase;letter-spacing:.8px;color:#801D3A">Detalle de productos</h2>'
            . '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="border-collapse:collapse;font-size:14px">'
            . '<thead><tr style="background:#f8eef1;color:#801D3A">'
            . '<th style="padding:10px 8px;text-align:left">Producto</th>'
            . '<th style="padding:10px 8px;text-align:center">Cant.</th>'
            . '<th style="padding:10px 8px;text-align:right">Unitario</th>'
            . '<th style="padding:10px 8px;text-align:right">Subtotal</th>'
            . '</tr></thead><tbody>' . $filasItems . '</tbody>'
            . '<tfoot>'
            . '<tr><td colspan="3" style="padding:10px 8px 4px;text-align:right;color:#7a5360">Subtotal productos</td>'
            . '<td style="padding:10px 8px 4px;text-align:right;color:#3a1d27">' . pedido_h($subtotalTxt) . '</td></tr>'
            . '<tr><td colspan="3" style="padding:4px 8px 10px;text-align:right;color:#7a5360">' . ($esRecoger ? 'Pasar a recoger en punto' : 'Domicilio') . '</td>'
            . '<td style="padding:4px 8px 10px;text-align:right;color:#3a1d27">' . ($costoEnvio > 0 ? pedido_h(pedido_cop($costoEnvio)) : '$0 COP') . '</td></tr>'
            . '<tr><td colspan="3" style="padding:12px 8px;border-top:2px solid #801D3A;text-align:right;font-weight:900;color:#3a1d27">TOTAL</td>'
            . '<td style="padding:12px 8px;border-top:2px solid #801D3A;text-align:right;font-weight:900;font-size:16px;color:#801D3A">' . pedido_h($totalTxt) . '</td></tr></tfoot>'
            . '</table>'
            . '<div style="margin-top:24px;text-align:center">'
            . '<a href="' . pedido_h($adminUrl) . '" style="display:inline-block;padding:12px 24px;border-radius:8px;background:#801D3A;color:#ffffff;font-weight:900;text-decoration:none;font-size:14px">Abrir pedido en el panel admin →</a>'
            . '</div>'
            . '</td></tr>'
            . '<tr><td style="padding:14px 28px;background:#faf5f0;font-size:12px;color:#7a5360;text-align:center">'
            . 'Aviso automático interno de Delicias Benditas (deliciasbenditas.com). Este correo no se envía al cliente.'
            . '</td></tr></table></body></html>';

        return pedido_enviar_html($destinatarios, $asunto, $html, $clienteCorreo);
    } catch (Throwable $e) {
        error_log('Notificación pedido ' . $numeroFactura . ': ' . $e->getMessage());
        return false;
    }
}

/** Envía un correo de prueba desde el panel admin para confirmar recepción. */
function pedido_enviar_correo_prueba(string $rawDestinos): bool {
    $destinatarios = pedido_parse_correos($rawDestinos);
    if (!$destinatarios) return false;
    $ahora = (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('d/m/Y g:i a');
    $html = '<!DOCTYPE html><html lang="es"><head><meta charset="utf-8"></head>'
        . '<body style="margin:0;padding:20px;background:#faf5f0;font-family:Arial,Helvetica,sans-serif;color:#3a1d27">'
        . '<div style="max-width:540px;margin:0 auto;background:#fff;border-radius:14px;border:1px solid #eadce0;overflow:hidden">'
        . '<div style="background:#801D3A;padding:20px 24px;color:#fff"><strong style="color:#FFE278;font-size:12px;letter-spacing:1px">PRUEBA DE CORREO</strong>'
        . '<h1 style="margin:6px 0 0;font-size:20px">Notificaciones de pedidos activas</h1></div>'
        . '<div style="padding:20px 24px;font-size:14px;line-height:1.6">'
        . '<p style="margin:0 0 10px">Si estás leyendo este mensaje, los avisos automáticos de nuevos pedidos de <strong>deliciasbenditas.com</strong> están funcionando correctamente.</p>'
        . '<p style="margin:0;color:#7a5360">Enviado el ' . pedido_h($ahora) . ' (hora Colombia) a: <strong>' . pedido_h(implode(', ', $destinatarios)) . '</strong>.</p>'
        . '</div></div></body></html>';
    return pedido_enviar_html($destinatarios, 'Prueba de avisos de pedidos · Delicias Benditas', $html);
}
