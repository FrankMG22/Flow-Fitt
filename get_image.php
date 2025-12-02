<?php
require_once 'conexion.php';

// Prevenir cualquier salida antes de los headers
ob_start();

$database = new Database();
$conn = $database->getConnection();

if (!$conn) {
    // Mostrar imagen por defecto si no hay conexión
    serveDefaultImage();
}

$imagen_data = null;
$mime_type = 'image/jpeg';

try {
    // DEBUG: Log de parámetros recibidos
    error_log("get_image.php llamado con: id=" . ($_GET['id'] ?? 'null') . ", producto=" . ($_GET['producto'] ?? 'null'));
    
    // Caso 1: Si se proporciona id de imagen (de tabla producto_imagenes)
    if (isset($_GET['id']) && !empty($_GET['id'])) {
        $id_imagen = intval($_GET['id']);
        
        $stmt = $conn->prepare("SELECT imagen_data, mime_type FROM producto_imagenes WHERE id_imagen = ?");
        $stmt->bind_param("i", $id_imagen);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $imagen_data = $row['imagen_data'];
            $mime_type = $row['mime_type'] ?? 'image/jpeg';
            error_log("Imagen encontrada en producto_imagenes con id: $id_imagen");
        } else {
            error_log("No se encontró imagen en producto_imagenes con id: $id_imagen");
        }
        $stmt->close();
    }
    
    // Caso 2: Si se proporciona id de producto y no encontramos imagen específica
    if (empty($imagen_data) && isset($_GET['producto']) && !empty($_GET['producto'])) {
        $id_producto = intval($_GET['producto']);
        
        // Buscar cualquier imagen del producto
        $stmt = $conn->prepare("SELECT imagen_data, mime_type FROM producto_imagenes WHERE producto_id = ? LIMIT 1");
        $stmt->bind_param("i", $id_producto);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $imagen_data = $row['imagen_data'];
            $mime_type = $row['mime_type'] ?? 'image/jpeg';
            error_log("Imagen encontrada para producto: $id_producto");
        } else {
            error_log("No se encontraron imágenes para producto: $id_producto");
        }
        $stmt->close();
    }
    
    $conn->close();
    
    // Limpiar cualquier salida previa
    ob_end_clean();
    
    // Si se encontró imagen, mostrarla
    if ($imagen_data) {
        header("Content-Type: " . $mime_type);
        header("Cache-Control: public, max-age=2592000");
        header("Expires: " . gmdate('D, d M Y H:i:s \G\M\T', time() + 2592000));
        echo $imagen_data;
        exit;
    } else {
        error_log("No se pudo encontrar ninguna imagen");
    }
    
} catch (Exception $e) {
    error_log("Error en get_image.php: " . $e->getMessage());
}

// Si no se encontró imagen, mostrar imagen por defecto
serveDefaultImage();

function serveDefaultImage() {
    ob_end_clean();
    $default_image = 'assets/img/no-image.png';
    if (file_exists($default_image)) {
        header('Content-Type: image/png');
        readfile($default_image);
    } else {
        // Si no existe la imagen por defecto, enviar header de imagen vacía
        header('Content-Type: image/png');
        echo base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=');
    }
    exit;
}
?>