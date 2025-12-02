<?php
session_name('admin_session');
session_start();
require_once '../conexion.php';

if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit;
}

if (!isset($_POST['id_imagen']) || !isset($_POST['producto_id'])) {
    echo json_encode(['success' => false, 'message' => 'Datos incompletos']);
    exit;
}

$id_imagen = intval($_POST['id_imagen']);
$producto_id = intval($_POST['producto_id']);

$database = new Database();
$conn = $database->getConnection();

if ($conn) {
    // Primero, desmarcar todas las imágenes como principales
    $stmt = $conn->prepare("UPDATE producto_imagenes SET es_principal = 0 WHERE producto_id = ?");
    $stmt->bind_param("i", $producto_id);
    $stmt->execute();
    $stmt->close();
    
    // Luego, establecer la imagen seleccionada como principal
    $stmt = $conn->prepare("UPDATE producto_imagenes SET es_principal = 1 WHERE id_imagen = ?");
    $stmt->bind_param("i", $id_imagen);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Imagen establecida como principal']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error al establecer imagen principal']);
    }
    
    $stmt->close();
    $conn->close();
} else {
    echo json_encode(['success' => false, 'message' => 'Error de conexión']);
}
?>