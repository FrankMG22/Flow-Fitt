<?php
session_name('admin_session');
session_start();
require_once '../conexion.php';

if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit;
}

if (!isset($_GET['producto_id'])) {
    echo json_encode(['success' => false, 'message' => 'ID de producto no especificado']);
    exit;
}

$producto_id = intval($_GET['producto_id']);

$database = new Database();
$conn = $database->getConnection();

if ($conn) {
    // Usando los nombres exactos de tus columnas
    $stmt = $conn->prepare("SELECT id_imagen, imagen_data, mime_type, es_principal FROM producto_imagenes WHERE producto_id = ? ORDER BY es_principal DESC, id_imagen DESC");
    $stmt->bind_param("i", $producto_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $imagenes = [];
    while ($row = $result->fetch_assoc()) {
        // Codificar la imagen en base64 para mostrarla en el frontend
        $row['imagen_data'] = base64_encode($row['imagen_data']);
        $imagenes[] = $row;
    }
    
    $stmt->close();
    $conn->close();
    
    echo json_encode(['success' => true, 'imagenes' => $imagenes]);
} else {
    echo json_encode(['success' => false, 'message' => 'Error de conexión']);
}
?>