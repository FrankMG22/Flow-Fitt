<?php

session_name('admin_session');
session_start();
require_once '../conexion.php';

header('Content-Type: application/json');

// Verificar sesión de admin
if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit;
}

$database = new Database();
$conn = $database->getConnection();

if (!$conn) {
    echo json_encode(['success' => false, 'message' => 'Error de conexión']);
    exit;
}

try {
    // Inicializar array con 12 meses en 0
    $ventas = array_fill(0, 12, 0);
    
    // Query ajustado a tu tabla (fecha_creacion en vez de fecha_pedido)
    $query = "SELECT 
                MONTH(fecha_creacion) as mes,
                SUM(total) as total_ventas
              FROM pedidos 
              WHERE YEAR(fecha_creacion) = YEAR(CURDATE())
                AND estado != 'cancelado'
              GROUP BY MONTH(fecha_creacion)
              ORDER BY mes";
    
    $result = $conn->query($query);
    
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $mes_index = intval($row['mes']) - 1; // Convertir mes 1-12 a índice 0-11
            $ventas[$mes_index] = floatval($row['total_ventas']);
        }
    }
    
    echo json_encode([
        'success' => true,
        'ventas' => $ventas
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}

$conn->close();
?>