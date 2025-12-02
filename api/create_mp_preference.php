<?php
require_once '../config/config.php';
require_once '../conexion.php';

header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Método no permitido']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    echo json_encode(['success' => false, 'error' => 'Datos inválidos']);
    exit;
}

try {
    // Crear preferencia usando cURL directamente (sin SDK)
    $access_token = MERCADOPAGO_ACCESS_TOKEN;
    $url = "https://api.mercadopago.com/checkout/preferences";
    
    // Preparar items para MercadoPago
    $items = [];
    foreach ($input['items'] as $item) {
        $items[] = [
            'title' => $item['nombre'],
            'quantity' => (int)$item['cantidad'], 
            'currency_id' => 'ARS',
            'unit_price' => (float)$item['precio'] 
        ];
    }
    
    $preference_data = [
    'items' => $items,
    'back_urls' => [
            'success' => 'http://localhost/FlowFitt/payment_success.php',
            'failure' => 'http://localhost/FlowFitt/payment_failure.php', 
            'pending' => 'http://localhost/FlowFitt/payment_pending.php'
        ],
        // 'auto_return' => 'approved', // Elimina esta línea temporalmente
        'external_reference' => 'test_' . time()
    ];
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Bearer ' . $access_token,
        'Content-Type: application/json'
    ]);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($preference_data));
    
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    $result = json_decode($response, true);
    
    if ($http_code === 201 && isset($result['id'])) {
        echo json_encode([
            'success' => true,
            'preference_id' => $result['id'],
            'init_point' => $result['init_point'] // URL para redirigir
        ]);
    } else {
        throw new Exception($result['message'] ?? 'Error creating preference');
    }
    
} catch (Exception $e) {
    error_log("Error MercadoPago: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'error' => APP_DEBUG ? $e->getMessage() : 'Error interno del servidor'
    ]);
}
?>