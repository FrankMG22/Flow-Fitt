<?php
session_name('admin_session');
session_start();
require_once 'conexion.php';

// Establecer headers para JSON
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Manejar preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

// Verificar autenticación de administrador
if (!isset($_SESSION['admin_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'No autorizado. Inicie sesión como administrador.']);
    exit;
}

// Función para obtener imágenes del producto
function obtenerImagenesProducto($producto_id, $conn) {
    $imagenes = [];
    
    try {
        // Obtener imágenes de la tabla producto_imagenes
        $stmt = $conn->prepare("SELECT 
                id_imagen, 
                producto_id, 
                es_principal, 
                fecha_subida,
                mime_type
            FROM producto_imagenes 
            WHERE producto_id = ? 
            ORDER BY es_principal DESC, id_imagen ASC");
        $stmt->bind_param("i", $producto_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            // Generar URL para cada imagen
            $row['imagen_url'] = "get_image.php?id=" . $row['id_imagen'] . "&producto=" . $producto_id;
            $imagenes[] = $row;
        }
        $stmt->close();
        
        return $imagenes;
        
    } catch (Exception $e) {
        error_log("Error al obtener imágenes: " . $e->getMessage());
        return [];
    }
}

// Manejar diferentes métodos HTTP
switch ($_SERVER['REQUEST_METHOD']) {
    case 'POST':
        handlePostRequest();
        break;
        
    case 'GET':
        handleGetRequest();
        break;
        
    default:
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Método no permitido']);
        exit;
}

function handlePostRequest() {
    // Determinar el tipo de contenido
    $contentType = isset($_SERVER["CONTENT_TYPE"]) ? trim($_SERVER["CONTENT_TYPE"]) : '';
    
    if (strpos($contentType, 'application/json') !== false) {
        // Datos JSON
        $input = json_decode(file_get_contents('php://input'), true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'JSON inválido']);
            return;
        }
        $producto_id = isset($input['producto_id']) ? intval($input['producto_id']) : 0;
        $accion = isset($input['accion']) ? $input['accion'] : 'obtener';
        
    } else {
        // Datos FormData
        $producto_id = isset($_POST['producto_id']) ? intval($_POST['producto_id']) : 0;
        $accion = isset($_POST['accion']) ? $_POST['accion'] : 'obtener';
    }
    
    // Validar ID del producto
    if ($producto_id <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'ID de producto inválido']);
        return;
    }
    
    $database = new Database();
    $conn = $database->getConnection();
    
    if (!$conn) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Error de conexión a la base de datos']);
        return;
    }
    
    try {
        switch ($accion) {
            case 'obtener':
                obtenerImagenes($producto_id, $conn);
                break;
                
            case 'eliminar':
                $id_imagen = isset($input['id_imagen']) ? intval($input['id_imagen']) : 0;
                eliminarImagen($id_imagen, $producto_id, $conn);
                break;
                
            case 'establecer_principal':
                $id_imagen = isset($input['id_imagen']) ? intval($input['id_imagen']) : 0;
                establecerImagenPrincipal($id_imagen, $producto_id, $conn);
                break;
                
            case 'subir':
                subirImagen($producto_id, $conn);
                break;
                
            default:
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Acción no válida']);
        }
        
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Error del servidor: ' . $e->getMessage()]);
    } finally {
        if ($conn) {
            $conn->close();
        }
    }
}

function handleGetRequest() {
    // Para GET, podemos obtener el producto_id desde query parameters
    $producto_id = isset($_GET['producto_id']) ? intval($_GET['producto_id']) : 0;
    
    if ($producto_id <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'ID de producto inválido']);
        return;
    }
    
    $database = new Database();
    $conn = $database->getConnection();
    
    if (!$conn) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Error de conexión a la base de datos']);
        return;
    }
    
    try {
        obtenerImagenes($producto_id, $conn);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Error del servidor: ' . $e->getMessage()]);
    } finally {
        if ($conn) {
            $conn->close();
        }
    }
}

function obtenerImagenes($producto_id, $conn) {
    $imagenes = obtenerImagenesProducto($producto_id, $conn);
    
    echo json_encode([
        'success' => true, 
        'imagenes' => $imagenes,
        'total' => count($imagenes),
        'producto_id' => $producto_id
    ]);
}

function eliminarImagen($id_imagen, $producto_id, $conn) {
    if ($id_imagen <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'ID de imagen inválido']);
        return;
    }
    
    // Verificar que la imagen pertenece al producto
    $stmt = $conn->prepare("SELECT id_imagen FROM producto_imagenes WHERE id_imagen = ? AND producto_id = ?");
    $stmt->bind_param("ii", $id_imagen, $producto_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Imagen no encontrada']);
        $stmt->close();
        return;
    }
    $stmt->close();
    
    // Eliminar la imagen
    $stmt = $conn->prepare("DELETE FROM producto_imagenes WHERE id_imagen = ?");
    $stmt->bind_param("i", $id_imagen);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Imagen eliminada correctamente']);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Error al eliminar la imagen']);
    }
    $stmt->close();
}

function establecerImagenPrincipal($id_imagen, $producto_id, $conn) {
    if ($id_imagen <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'ID de imagen inválido']);
        return;
    }
    
    // Iniciar transacción
    $conn->begin_transaction();
    
    try {
        // Quitar principal de todas las imágenes del producto
        $stmt = $conn->prepare("UPDATE producto_imagenes SET es_principal = 0 WHERE producto_id = ?");
        $stmt->bind_param("i", $producto_id);
        $stmt->execute();
        $stmt->close();
        
        // Establecer la imagen seleccionada como principal
        $stmt = $conn->prepare("UPDATE producto_imagenes SET es_principal = 1 WHERE id_imagen = ? AND producto_id = ?");
        $stmt->bind_param("ii", $id_imagen, $producto_id);
        
        if ($stmt->execute()) {
            $conn->commit();
            echo json_encode(['success' => true, 'message' => 'Imagen principal establecida correctamente']);
        } else {
            throw new Exception('Error al establecer imagen principal');
        }
        $stmt->close();
        
    } catch (Exception $e) {
        $conn->rollback();
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
}

function subirImagen($producto_id, $conn) {
    // Verificar si se subió un archivo
    if (!isset($_FILES['imagen']) || $_FILES['imagen']['error'] !== UPLOAD_ERR_OK) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Error al subir la imagen']);
        return;
    }
    
    $archivo = $_FILES['imagen'];
    
    // Validar tipo de archivo
    $tiposPermitidos = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
    $mime_type = mime_content_type($archivo['tmp_name']);
    
    if (!in_array($mime_type, $tiposPermitidos)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Tipo de archivo no permitido']);
        return;
    }
    
    // Validar tamaño (máximo 5MB)
    if ($archivo['size'] > 5 * 1024 * 1024) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'La imagen es demasiado grande (máximo 5MB)']);
        return;
    }
    
    // Leer el archivo
    $imagen_data = file_get_contents($archivo['tmp_name']);
    if ($imagen_data === false) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Error al leer el archivo']);
        return;
    }
    
    // Verificar si es la primera imagen (será principal)
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM producto_imagenes WHERE producto_id = ?");
    $stmt->bind_param("i", $producto_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $es_principal = ($row['total'] == 0) ? 1 : 0;
    $stmt->close();
    
    // Insertar la imagen
    $stmt = $conn->prepare("INSERT INTO producto_imagenes (producto_id, imagen_data, mime_type, es_principal) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("issi", $producto_id, $imagen_data, $mime_type, $es_principal);
    
    if ($stmt->execute()) {
        $id_imagen = $stmt->insert_id;
        echo json_encode([
            'success' => true, 
            'message' => 'Imagen subida correctamente',
            'id_imagen' => $id_imagen,
            'es_principal' => $es_principal
        ]);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Error al guardar la imagen en la base de datos']);
    }
    $stmt->close();
}
?>