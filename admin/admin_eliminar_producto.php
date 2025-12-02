<?php
session_name('admin_session');
session_start();

if (!isset($_SESSION['admin_id'])) {
}
require_once '../conexion.php';

if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id_producto'])) {
    $id_producto = intval($_POST['id_producto']);
    
    $database = new Database();
    $conn = $database->getConnection();
    
    if ($conn) {
        try {
            // Desactivar producto en lugar de eliminar (borrado lógico)
            $stmt = $conn->prepare("UPDATE productos SET activo = 0 WHERE id_productos = ?");
            $stmt->bind_param("i", $id_producto);
            
            if ($stmt->execute()) {
                echo json_encode(['success' => true, 'message' => 'Producto eliminado correctamente']);
            } else {
                throw new Exception($conn->error);
            }
            
            $stmt->close();
            $conn->close();
            
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Error al eliminar producto: ' . $e->getMessage()]);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Error de conexión']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Solicitud inválida']);
}
?>