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
    // Ajustado a tu estructura: tabla 'usuario' y campo 'fecha_creacion'
    $query = "SELECT 
                p.id_pedido,
                p.total,
                p.estado,
                p.fecha_creacion,
                COALESCE(CONCAT(u.nombre, ' ', u.apellido), u.nombre, 'Cliente') as cliente
              FROM pedidos p
              LEFT JOIN usuario u ON p.usuario_id = u.id_usuario
              ORDER BY p.fecha_creacion DESC
              LIMIT 5";
    
    $result = $conn->query($query);
    $pedidos = [];
    
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $pedidos[] = [
                'id_pedido' => $row['id_pedido'],
                'cliente' => $row['cliente'],
                'estado' => $row['estado'],
                'total' => floatval($row['total']),
                'fecha' => $row['fecha_creacion']
            ];
        }
    }
    
    echo json_encode([
        'success' => true,
        'pedidos' => $pedidos
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}

$conn->close();
?>