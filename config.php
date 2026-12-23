<?php
/**
 * CONFIGURACIÓN TIENDA
 * Personaliza estos valores para tu tienda
 */

// ============================================================
// INFORMACIÓN DE LA TIENDA
// ============================================================
define('STORE_NAME', 'Delicias Benditas');
define('STORE_PHONE', '+1 (555) 123-4567');
define('STORE_ADDRESS', 'Calle Principal #123');
define('STORE_CITY', 'Tu Ciudad');

// ============================================================
// EMAIL
// ============================================================
define('ADMIN_EMAIL', 'pedidos@deliciasbenditas.com');
define('SUPPORT_EMAIL', 'pedidos@deliciasbenditas.com');
define('MAIL_FROM', 'pedidos@deliciasbenditas.com');

// ============================================================
// HORARIO DE ATENCIÓN
// ============================================================
define('STORE_HOURS', [
    'lunes' => '08:00 - 18:00',
    'martes' => '08:00 - 18:00',
    'miercoles' => '08:00 - 18:00',
    'jueves' => '08:00 - 18:00',
    'viernes' => '08:00 - 19:00',
    'sabado' => '09:00 - 17:00',
    'domingo' => 'Cerrado'
]);

// ============================================================
// MÉTODOS DE PAGO
// ============================================================
define('PAYMENT_METHODS', [
    'tarjeta' => 'Tarjeta de Crédito/Débito',
    'transferencia' => 'Transferencia Bancaria',
    'paypal' => 'PayPal',
    'efectivo' => 'Efectivo al Recibir',
    'criptomoneda' => 'Criptomoneda'
]);

// ============================================================
// CONFIGURACIÓN DE ENVÍOS
// ============================================================
define('SHIPPING_COST_LOCAL', 5.00);
define('SHIPPING_COST_NATIONAL', 15.00);
define('FREE_SHIPPING_OVER', 100.00);
define('ESTIMATED_DELIVERY', '2-3 días hábiles');

// ============================================================
// POLÍTICAS
// ============================================================
define('RETURN_DAYS', 30);
define('WARRANTY_MONTHS', 12);

// ============================================================
// REDES SOCIALES
// ============================================================
define('SOCIAL_LINKS', [
    'facebook' => 'https://facebook.com/delicilasbenditas',
    'instagram' => 'https://instagram.com/deliciasbenditas',
    'whatsapp' => 'https://wa.me/1234567890',
    'tiktok' => 'https://tiktok.com/@delicilasbenditas'
]);

// ============================================================
// DESCUENTOS Y PROMOCIONES
// ============================================================
define('BULK_DISCOUNT_THRESHOLD', 5); // Descuento por compra al mayor
define('BULK_DISCOUNT_PERCENT', 10);
define('PROMO_CODE_ACTIVE', true);
define('PROMO_CODE', 'DELICIAS2026');
define('PROMO_DISCOUNT_PERCENT', 15);

// ============================================================
// CATEGORÍAS DE PRODUCTOS
// ============================================================
define('PRODUCT_CATEGORIES', [
    'papas' => '🥔 Papas',
    'maiz' => '🌽 Maíz',
    'mezclas' => '🎉 Mezclas',
    'salsas' => '🌶️ Salsas'
]);

// ============================================================
// FUNCIONES AUXILIARES
// ============================================================

/**
 * Obtener configuración de forma segura
 */
function get_config($key, $default = null) {
    $key_upper = strtoupper($key);
    return defined($key_upper) ? constant($key_upper) : $default;
}

/**
 * Formatear precio
 */
function format_price($price) {
    return number_format($price, 2, ',', '.');
}

/**
 * Aplicar descuento al por mayor
 */
function apply_bulk_discount($quantity, $price) {
    if ($quantity >= BULK_DISCOUNT_THRESHOLD) {
        return $price * (1 - BULK_DISCOUNT_PERCENT / 100);
    }
    return $price;
}

/**
 * Aplicar código promocional
 */
function validate_promo_code($code) {
    if (PROMO_CODE_ACTIVE && $code === PROMO_CODE) {
        return PROMO_DISCOUNT_PERCENT;
    }
    return 0;
}

/**
 * Enviar email de confirmación
 */
function send_confirmation_email($email, $subject, $html_body) {
    $headers = "MIME-Version: 1.0\r\n";
    $headers .= "Content-type: text/html; charset=UTF-8\r\n";
    $headers .= "From: " . MAIL_FROM . "\r\n";
    $headers .= "Reply-To: " . SUPPORT_EMAIL . "\r\n";
    
    return mail($email, $subject, $html_body, $headers);
}

/**
 * Validar horario de retiro
 */
function is_valid_pickup_time($date, $time) {
    $timestamp = strtotime("$date $time");
    $day = strtolower(date('l', $timestamp)); // lunes, martes, etc
    
    if ($day === 'sunday') {
        return false; // Cerrado domingos
    }
    
    $hours = explode('-', STORE_HOURS[$day]);
    $opening = strtotime(trim($hours[0]));
    $closing = strtotime(trim($hours[1]));
    
    return $timestamp >= $opening && $timestamp <= $closing;
}

?>
