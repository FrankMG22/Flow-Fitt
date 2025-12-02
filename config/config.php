<?php
// config/config.php - Configuración centralizada

// Configuración general
define('SITE_URL', 'http://localhost/flowfitt/');

// En lugar de: require_once '../vendor/autoload.php';
require_once '../mercadopago/dx-php/src/MercadoPago/Config.php';
require_once '../mercadopago/dx-php/src/MercadoPago/Client.php';

// URLs de retorno después del pago
define('MP_SUCCESS_URL', SITE_URL . 'payment_success.php');
define('MP_PENDING_URL', SITE_URL . 'payment_pending.php');
define('MP_FAILURE_URL', SITE_URL . 'payment_failure.php');

// Configuración de la base de datos
define('DB_HOST', 'localhost');
define('DB_NAME', 'flowfitt');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Configuración de la aplicación
define('APP_NAME', 'FlowFitt');
define('APP_VERSION', '2.0.0');
define('APP_URL', 'http://localhost/FlowFitt/');
define('APP_DEBUG', true);

// Configuración de seguridad
define('SESSION_LIFETIME', 3600); // 1 hora
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOGIN_LOCKOUT_TIME', 300); // 5 minutos
define('CSRF_TOKEN_LIFETIME', 3600);

// Configuración de archivos
define('UPLOAD_MAX_SIZE', 5242880); // 5MB
define('ALLOWED_IMAGE_TYPES', ['jpg', 'jpeg', 'png', 'gif', 'webp']);
define('UPLOAD_PATH', 'uploads/');

// Configuración de caché
define('CACHE_ENABLED', true);
define('CACHE_DEFAULT_TTL', 3600); // 1 hora
define('CACHE_PRODUCTS_TTL', 1800); // 30 minutos
define('CACHE_CATEGORIES_TTL', 7200); // 2 horas

// Configuración de paginación
define('PRODUCTS_PER_PAGE', 12);
define('REVIEWS_PER_PAGE', 10);

// Configuración de notificaciones
define('NOTIFICATION_DURATION', 3000); // 3 segundos

// Configuración de moneda
define('CURRENCY_SYMBOL', '$');
define('CURRENCY_CODE', 'ARS');

// Configuración de email (para futuras funcionalidades)
define('SMTP_HOST', '');
define('SMTP_PORT', 587);
define('SMTP_USER', '');
define('SMTP_PASS', '');
define('FROM_EMAIL', 'noreply@flowfitt.com');
define('FROM_NAME', 'FlowFitt');

// Configuración de pagos (para futuras integraciones)
define('MERCADOPAGO_PUBLIC_KEY', 'TEST-5040cb4a-9809-4ff6-a01c-1cf88922c39b');
define('MERCADOPAGO_ACCESS_TOKEN', 'TEST-2978570586276640-090413-2a2b07f7c1427c83670b783f31687a6b-438074414');
define('STRIPE_PUBLIC_KEY', '');
define('STRIPE_SECRET_KEY', '');

// Configuración de redes sociales
define('FACEBOOK_URL', '');
define('INSTAGRAM_URL', '');
define('TWITTER_URL', '');

// Configuración de SEO
define('META_DESCRIPTION', 'FlowFitt - Tu tienda de ropa deportiva online. Encuentra las mejores marcas y productos deportivos.');
define('META_KEYWORDS', 'ropa deportiva, zapatillas, camisetas, pantalones, nike, adidas, puma');

// Configuración de analytics
define('GOOGLE_ANALYTICS_ID', '');

// Configuración de desarrollo
if (APP_DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// Configuración de zona horaria
date_default_timezone_set('America/Argentina/Buenos_Aires');

// Configuración de memoria y tiempo de ejecución
ini_set('memory_limit', '256M');
ini_set('max_execution_time', 30);

// Función para obtener configuración
function getConfig($key, $default = null) {
    return defined($key) ? constant($key) : $default;
}

// Función para verificar si estamos en desarrollo
function isDevelopment() {
    return getConfig('APP_DEBUG', false);
}

// Función para obtener URL base
function getBaseUrl() {
    return getConfig('APP_URL', 'http://localhost/FlowFitt/');
}

// Función para formatear precio
function formatPrice($price, $currency = null) {
    $currency = $currency ?: getConfig('CURRENCY_SYMBOL', '$');
    return $currency . number_format($price, 0, ',', '.');
}

// Función para generar URL
function url($path = '') {
    return getBaseUrl() . ltrim($path, '/');
}

// Función para redireccionar
function redirect($path) {
    header('Location: ' . url($path));
    exit;
}

// Función para obtener IP del usuario
function getUserIP() {
    $ipKeys = ['HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR'];
    foreach ($ipKeys as $key) {
        if (array_key_exists($key, $_SERVER) === true) {
            foreach (explode(',', $_SERVER[$key]) as $ip) {
                $ip = trim($ip);
                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false) {
                    return $ip;
                }
            }
        }
    }
    return $_SERVER['REMOTE_ADDR'] ?? 'unknown';
}
?>
