<?php
// Cargador manual del SDK de Mercado Pago
function loadMercadoPagoSDK() {
    $sdk_path = __DIR__ . '/../mercadopago/sdk-php/';
    
    if (!file_exists($sdk_path)) {
        throw new Exception('SDK de Mercado Pago no encontrado en: ' . $sdk_path);
    }
    
    // Cargar clases esenciales
    require_once $sdk_path . 'src/MercadoPago/Config.php';
    require_once $sdk_path . 'src/MercadoPago/Client.php';
    require_once $sdk_path . 'src/MercadoPago/Entities/Preference.php';
    require_once $sdk_path . 'src/MercadoPago/Entities/Payment.php';
    require_once $sdk_path . 'src/MercadoPago/Entities/Item.php';
    
    // Configurar autoloader básico para otras clases
    spl_autoload_register(function ($class) use ($sdk_path) {
        if (strpos($class, 'MercadoPago\\') === 0) {
            $class_path = str_replace('MercadoPago\\', '', $class);
            $class_path = str_replace('\\', '/', $class_path);
            $file = $sdk_path . 'src/' . $class_path . '.php';
            
            if (file_exists($file)) {
                require_once $file;
            }
        }
    });
}
?>