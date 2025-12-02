<?php
// api_obtener_configuracion_publica.php
session_start();
header('Content-Type: application/json');

require_once 'conexion.php';

try {
    $database = new Database();
    $conn = $database->getConnection();
    
    if (!$conn) {
        throw new Exception('Error de conexión a la base de datos');
    }
    
    // Obtener configuración de widgets (asumiendo que tienes una tabla de configuración)
    // Si no tienes esta tabla, puedes usar valores por defecto
    $config = [
        'widget_hot_sale' => true,
        'widget_destacados' => true,
        'widget_nuevos' => false,
        'widget_ofertas' => false
    ];
    
    // Si tienes una tabla de configuración, descomentar esto:
    /*
    $stmt = $conn->prepare("SELECT nombre_config, valor FROM configuracion WHERE activa = 1");
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $config[$row['nombre_config']] = (bool)$row['valor'];
    }
    $stmt->close();
    */
    
    $conn->close();
    
    echo json_encode([
        'success' => true,
        'config' => $config
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>