<?php
session_name('admin_session');
session_start();
require_once '../conexion.php';

if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit;
}

if (!isset($_POST['id_imagen'])) {
    echo json_encode(['success' => false, 'message' => 'ID de imagen no especificado']);
    exit;
}

$id_imagen = intval($_POST['id_imagen']);

$database = new Database();
$conn = $database->getConnection();

if ($conn) {
    $stmt = $conn->prepare("DELETE FROM producto_imagenes WHERE id_imagen = ?");
    $stmt->bind_param("i", $id_imagen);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Imagen eliminada correctamente']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error al eliminar imagen']);
    }
    
    $stmt->close();
    $conn->close();
} else {
    echo json_encode(['success' => false, 'message' => 'Error de conexión']);
}
?>