<?php
require_once 'conexion.php';

header('Content-Type: image/jpeg');

$id = $_GET['id'] ?? 0;
$tipo = $_GET['tipo'] ?? 'producto';

$database = new Database();
$conn = $database->getConnection();

if ($conn) {
    if ($tipo === 'principal') {
        // Buscar en producto_imagenes
        $stmt = $conn->prepare("
            SELECT imagen_data, mime_type 
            FROM producto_imagenes 
            WHERE producto_id = ? AND es_principal = 1 
            LIMIT 1
        ");
    } else {
        // Buscar en productos
        $stmt = $conn->prepare("
            SELECT imagen_data, mime_type 
            FROM productos 
            WHERE id_productos = ? 
            LIMIT 1
        ");
    }
    
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        if (!empty($row['imagen_data'])) {
            header('Content-Type: ' . ($row['mime_type'] ?: 'image/jpeg'));
            echo $row['imagen_data'];
            exit;
        }
    }
    
    $conn->close();
}

// Si no hay imagen, mostrar imagen por defecto
readfile('../assets/img/no-image.png');
?>