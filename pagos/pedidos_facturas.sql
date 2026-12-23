-- ============================================================
-- DELICIAS BENDITAS · Pedidos, facturas, métodos de pago y gestión de clientes
-- Se puede ejecutar más de una vez (todo usa IF NOT EXISTS / INSERT IGNORE) en phpMyAdmin (pestaña SQL) sobre la base u272949270_delibend.
-- No toca wompi_pedidos ni borra datos existentes.
-- ============================================================

-- 1) Datos de entrega del cliente + control de contraseña ------------------
-- Cada columna usa IF NOT EXISTS: si ya la tienes (ej. telefono), la omite sin error.
-- (Requiere MariaDB, que es lo que usa Hostinger. Si te da error de sintaxis, avísame.)
ALTER TABLE clientes
    ADD COLUMN IF NOT EXISTS telefono VARCHAR(30) NULL,
    ADD COLUMN IF NOT EXISTS direccion VARCHAR(255) NULL,
    ADD COLUMN IF NOT EXISTS ciudad VARCHAR(100) NULL,
    ADD COLUMN IF NOT EXISTS notas_admin TEXT NULL,
    ADD COLUMN IF NOT EXISTS debe_cambiar_password TINYINT(1) NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS password_cambiada_en TIMESTAMP NULL DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS actualizado TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;

-- 2) Consecutivo de facturas (uno por año, se incrementa de forma atómica) ----
CREATE TABLE IF NOT EXISTS factura_consecutivo (
    anio SMALLINT UNSIGNED NOT NULL,
    ultimo INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (anio)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3) Pedidos / facturas ---------------------------------------------------
--    Guarda una "foto" de los datos del cliente: si el admin elimina al cliente,
--    la factura y su historial se conservan (la app deja cliente_id en NULL al eliminarlo).
CREATE TABLE IF NOT EXISTS pedidos (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    numero_factura VARCHAR(20) NOT NULL,                 -- ej: DB-2026-000001
    cliente_id BIGINT UNSIGNED NULL,                     -- sin llave foránea: el tipo de clientes.id puede variar y la factura debe sobrevivir al cliente
    cliente_nombre VARCHAR(255) NOT NULL,
    cliente_documento VARCHAR(60) NOT NULL,
    cliente_correo VARCHAR(160) NOT NULL,
    cliente_telefono VARCHAR(30) NULL,
    direccion_entrega VARCHAR(255) NULL,
    ciudad_entrega VARCHAR(100) NULL,

    metodo_pago ENUM('wompi','transferencia','contraentrega') NOT NULL,
    estado_pago ENUM('pendiente','por_verificar','pagado','rechazado','anulado') NOT NULL DEFAULT 'pendiente',
    estado_pedido ENUM('recibido','preparando','enviado','entregado','cancelado') NOT NULL DEFAULT 'recibido',

    subtotal INT UNSIGNED NOT NULL DEFAULT 0,            -- COP
    total INT UNSIGNED NOT NULL DEFAULT 0,               -- COP

    tipo_entrega ENUM('mismo_dia','siguiente_dia_habil') NOT NULL DEFAULT 'siguiente_dia_habil',
    fecha_entrega_estimada DATE NULL,

    wompi_referencia VARCHAR(35) CHARACTER SET ascii COLLATE ascii_bin NULL,  -- enlaza con wompi_pedidos.referencia
    comprobante VARCHAR(255) NULL,                       -- ruta del comprobante de transferencia (opcional)
    notas_cliente VARCHAR(500) NULL,
    notas_admin VARCHAR(500) NULL,

    creado TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actualizado TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    UNIQUE KEY uniq_pedidos_factura (numero_factura),
    KEY idx_pedidos_cliente (cliente_id),
    KEY idx_pedidos_estado (estado_pedido, estado_pago),
    KEY idx_pedidos_creado (creado),
    KEY idx_pedidos_wompi (wompi_referencia)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4) Productos de cada pedido (con nombre y precio del momento de la compra) --
CREATE TABLE IF NOT EXISTS pedido_items (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    pedido_id INT UNSIGNED NOT NULL,
    producto_id VARCHAR(60) NOT NULL,                    -- id del catálogo, ej: c-carne-60-20
    nombre VARCHAR(200) NOT NULL,
    linea VARCHAR(30) NOT NULL,                          -- fritos / congelados / hojaldrados
    unidades VARCHAR(60) NULL,                           -- ej: 20 unidades
    cantidad SMALLINT UNSIGNED NOT NULL,
    precio_unitario INT UNSIGNED NOT NULL,
    subtotal INT UNSIGNED NOT NULL,
    PRIMARY KEY (id),
    KEY idx_items_pedido (pedido_id),
    CONSTRAINT fk_items_pedido FOREIGN KEY (pedido_id) REFERENCES pedidos (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5) Histórico de cada pedido (quién cambió qué y cuándo) ------------------
CREATE TABLE IF NOT EXISTS pedido_historial (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    pedido_id INT UNSIGNED NOT NULL,
    estado_pedido VARCHAR(20) NULL,
    estado_pago VARCHAR(20) NULL,
    nota VARCHAR(500) NULL,
    admin_id INT NULL,                                   -- NULL = lo hizo el sistema / el cliente
    creado TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_hist_pedido (pedido_id, creado),
    CONSTRAINT fk_hist_pedido FOREIGN KEY (pedido_id) REFERENCES pedidos (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6) Datos para pagar por transferencia (los edita el admin, sin tocar código) --
CREATE TABLE IF NOT EXISTS ajustes (
    clave VARCHAR(60) NOT NULL,
    valor TEXT NULL,
    PRIMARY KEY (clave)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO ajustes (clave, valor) VALUES
    ('transferencia_banco', 'COMPLETAR BANCO'),
    ('transferencia_tipo_cuenta', 'Ahorros'),
    ('transferencia_numero', 'COMPLETAR NÚMERO DE CUENTA'),
    ('transferencia_titular', 'Delicias Benditas'),
    ('transferencia_documento', 'COMPLETAR NIT / CC'),
    ('transferencia_instrucciones', 'Envía el comprobante por WhatsApp al 304 618 0514 indicando tu número de factura.'),
    ('contraentrega_instrucciones', 'Paga en efectivo al recibir tu pedido. Ten el valor exacto si es posible.'),
    ('hora_corte_mismo_dia', '16:00');

-- 7) Bitácora de acciones del admin sobre clientes (eliminar, cambiar clave, etc.) --
CREATE TABLE IF NOT EXISTS admin_bitacora (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    admin_id INT NULL,
    accion VARCHAR(40) NOT NULL,                         -- cambio_password, eliminar_cliente, editar_cliente...
    cliente_id BIGINT UNSIGNED NULL,
    detalle VARCHAR(500) NULL,
    creado TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_bitacora_creado (creado),
    KEY idx_bitacora_cliente (cliente_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
