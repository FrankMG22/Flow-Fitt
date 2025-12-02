<?php
require_once '../config/config.php';
require_once '../conexion.php';

// Log para debugging
$log_file = '../logs/mp_webhook.log';

function logWebhook($message) {
    global $log_file;
    $timestamp = date('Y-m-d H:i:s');
    file_put_contents($log_file, "[$timestamp] $message\n", FILE_APPEND | LOCK_EX);
}

// Verificar método
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    logWebhook("Método no permitido: " . $_SERVER['REQUEST_METHOD']);
    exit;
}

// Obtener datos del webhook
$input = file_get_contents('php://input');
$data = json_decode($input, true);

logWebhook("Webhook recibido: " . $input);

if (!$data || !isset($data['type']) || !isset($data['data'])) {
    logWebhook("Datos inválidos recibidos");
    http_response_code(400);
    exit;
}

try {
    // Solo procesar notificaciones de pago
    if ($data['type'] === 'payment') {
        $payment_id = $data['data']['id'];
        
        // SOLUCIÓN: Usar cURL en lugar del SDK para evitar conflictos
        $access_token = MERCADOPAGO_ACCESS_TOKEN;
        $url = "https://api.mercadopago.com/v1/payments/$payment_id";
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $access_token,
            'Content-Type: application/json'
        ]);
        
        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($http_code === 200) {
            $payment = json_decode($response, true);
            
            if ($payment && isset($payment['external_reference'])) {
                $pedido_id = $payment['external_reference'];
                $status = $payment['status'];
                
                $database = new Database();
                $conn = $database->getConnection();
                
                if ($conn) {
                    // Actualizar estado del pedido
                    $estado_pedido = '';
                    switch ($status) {
                        case 'approved':
                            $estado_pedido = 'aprobado';
                            break;
                        case 'rejected':
                            $estado_pedido = 'rechazado';
                            break;
                        case 'cancelled':
                            $estado_pedido = 'cancelado';
                            break;
                        case 'in_process':
                        case 'pending':
                            $estado_pedido = 'pendiente';
                            break;
                        default:
                            $estado_pedido = 'pendiente';
                    }
                    
                    $stmt = $conn->prepare("UPDATE pedidos SET estado = ? WHERE id_pedido = ?");
                    $stmt->bind_param("si", $estado_pedido, $pedido_id);
                    $stmt->execute();
                    $stmt->close();
                    
                    // Actualizar transacción
                    $stmt = $conn->prepare("UPDATE mp_transacciones SET payment_id = ?, status = ?, status_detail = ?, payment_method = ?, payment_type = ? WHERE pedido_id = ?");
                    $stmt->bind_param("sssssi", 
                        $payment_id, 
                        $payment['status'], 
                        $payment['status_detail'], 
                        $payment['payment_method_id'], 
                        $payment['payment_type_id'], 
                        $pedido_id
                    );
                    $stmt->execute();
                    $stmt->close();
                    
                    $conn->close();
                    
                    logWebhook("Pedido $pedido_id actualizado a: $estado_pedido");
                }
            }
        } else {
            logWebhook("Error obteniendo pago $payment_id. HTTP Code: $http_code");
        }
    }
    
    http_response_code(200);
    echo "OK";
    
} catch (Exception $e) {
    logWebhook("Error procesando webhook: " . $e->getMessage());
    http_response_code(500);
}
?>