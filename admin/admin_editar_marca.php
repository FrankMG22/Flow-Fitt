<?php
session_name('admin_session');
session_start();

if (!isset($_SESSION['admin_id'])) {
}
require_once '../conexion.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
    exit;
}

// Verificar sesión de admin
if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit;
}

$id = isset($_POST['id_marca']) ? intval($_POST['id_marca']) : 0;
$nombre = $_POST['nombre'] ?? '';
$descripcion = $_POST['descripcion'] ?? '';

if ($id <= 0 || empty($nombre)) {
    echo json_encode(['success' => false, 'message' => 'Datos inválidos']);
    exit;
}

$database = new Database();
$conn = $database->getConnection();

if (!$conn) {
    echo json_encode(['success' => false, 'message' => 'Error de conexión']);
    exit;
}

try {
    // Verificar si se subió un logo
    if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['logo'];
        
        // Validar tipo de archivo
        $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
        if (!in_array($file['type'], $allowed_types)) {
            throw new Exception('Tipo de archivo no permitido');
        }
        
        // Validar tamaño (máximo 5MB)
        if ($file['size'] > 5 * 1024 * 1024) {
            throw new Exception('El archivo es muy grande. Máximo 5MB');
        }
        
        $logo_data = file_get_contents($file['tmp_name']);
        $mime_type = $file['type'];
        
        $stmt = $conn->prepare("UPDATE marca SET nombre = ?, descripcion = ?, logo_data = ?, mime_type = ? WHERE id_marca = ?");
        $stmt->bind_param("ssssi", $nombre, $descripcion, $logo_data, $mime_type, $id);
    } else {
        // Actualizar sin cambiar el logo
        $stmt = $conn->prepare("UPDATE marca SET nombre = ?, descripcion = ? WHERE id_marca = ?");
        $stmt->bind_param("ssi", $nombre, $descripcion, $id);
    }

    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Marca actualizada correctamente']);
    } else {
        throw new Exception('Error en la base de datos: ' . $conn->error);
    }
    
    $stmt->close();
    $conn->close();
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>