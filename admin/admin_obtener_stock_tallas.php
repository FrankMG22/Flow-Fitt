<?php
session_name('admin_session');
session_start();
require_once '../conexion.php';

header('Content-Type: application/json');

if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit;
}

if (isset($_GET['producto_id'])) {
    $producto_id = intval($_GET['producto_id']);
    
    $database = new Database();
    $conn = $database->getConnection();
    
    if ($conn) {
        try {
            $stmt = $conn->prepare("SELECT talla, stock FROM producto_tallas_stock WHERE producto_id = ? ORDER BY talla");
            $stmt->bind_param("i", $producto_id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            $stock_tallas = [];
            while ($row = $result->fetch_assoc()) {
                $stock_tallas[$row['talla']] = $row['stock'];
            }
            
            echo json_encode(['success' => true, 'stock_tallas' => $stock_tallas]);
            
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        }
        
        $stmt->close();
        $conn->close();
    } else {
        echo json_encode(['success' => false, 'message' => 'Error de conexión']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'ID de producto no proporcionado']);
}
?>