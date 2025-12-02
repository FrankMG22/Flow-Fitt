<?php
session_name('admin_session');
session_start();
require_once '../conexion.php';

if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['imagen']) && isset($_POST['producto_id'])) {
    
    // Protección anti-resubmit
    $post_hash = md5(serialize($_POST) . $_FILES['imagen']['name'] . $_FILES['imagen']['size']);
    
    if (isset($_SESSION['last_upload_hash']) && $_SESSION['last_upload_hash'] === $post_hash) {
        echo json_encode(['success' => false, 'message' => 'Esta imagen ya fue subida']);
        exit;
    }
    
    $producto_id = intval($_POST['producto_id']);
    $es_principal = isset($_POST['es_principal']) ? 1 : 0;
    $file = $_FILES['imagen'];
    
    // Validaciones
    $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
    $max_size = 10 * 1024 * 1024; // 10MB
    
    if ($file['error'] === UPLOAD_ERR_OK) {
        if ($file['size'] <= $max_size) {
            if (in_array($file['type'], $allowed_types)) {
                
                // Comprimir imagen
                $imagen_data = comprimirImagenSimple($file['tmp_name'], $file['type']);
                $mime_type = 'image/jpeg';
                
                $database = new Database();
                $conn = $database->getConnection();
                
                if ($conn) {
                    try {
                        // Si es principal, desmarcar otras imágenes principales
                        if ($es_principal) {
                            $stmt = $conn->prepare("UPDATE producto_imagenes SET es_principal = 0 WHERE producto_id = ?");
                            $stmt->bind_param("i", $producto_id);
                            $stmt->execute();
                            $stmt->close();
                        }
                        
                        // Insertar nueva imagen - usando los nombres correctos de columnas
                        $stmt = $conn->prepare("INSERT INTO producto_imagenes (producto_id, imagen_data, mime_type, es_principal) VALUES (?, ?, ?, ?)");
                        $stmt->bind_param("issi", $producto_id, $imagen_data, $mime_type, $es_principal);
                        
                        if ($stmt->execute()) {
                            $_SESSION['last_upload_hash'] = $post_hash;
                            $stmt->close();
                            $conn->close();
                            echo json_encode(['success' => true, 'message' => 'Imagen subida correctamente']);
                        } else {
                            throw new Exception($conn->error);
                        }
                        
                    } catch (Exception $e) {
                        echo json_encode(['success' => false, 'message' => "Error al guardar: " . $e->getMessage()]);
                    }
                    $conn->close();
                }
            } else {
                echo json_encode(['success' => false, 'message' => "Tipo de archivo no permitido"]);
            }
        } else {
            echo json_encode(['success' => false, 'message' => "Archivo muy grande. Máximo 10MB"]);
        }
    } else {
        echo json_encode(['success' => false, 'message' => "Error al subir archivo"]);
    }
} else {
    echo json_encode(['success' => false, 'message' => "Datos incompletos"]);
}

function comprimirImagenSimple($source, $mime_type) {
    switch ($mime_type) {
        case 'image/jpeg':
        case 'image/jpg':
            $image = imagecreatefromjpeg($source);
            break;
        case 'image/png':
            $image = imagecreatefrompng($source);
            break;
        case 'image/gif':
            $image = imagecreatefromgif($source);
            break;
        case 'image/webp':
            $image = imagecreatefromwebp($source);
            break;
        default:
            return file_get_contents($source);
    }
    
    if (!$image) return file_get_contents($source);
    
    $width = imagesx($image);
    $height = imagesy($image);
    
    $max_dim = 1000;
    if ($width > $max_dim || $height > $max_dim) {
        $ratio = min($max_dim / $width, $max_dim / $height);
        $new_width = round($width * $ratio);
        $new_height = round($height * $ratio);
        
        $new_image = imagecreatetruecolor($new_width, $new_height);
        imagecopyresampled($new_image, $image, 0, 0, 0, 0, $new_width, $new_height, $width, $height);
        imagedestroy($image);
        $image = $new_image;
    }
    
    ob_start();
    imagejpeg($image, null, 75);
    $compressed = ob_get_clean();
    imagedestroy($image);
    
    return $compressed;
}
?>