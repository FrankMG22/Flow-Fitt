<?php
// api/update_profile.php
session_start();

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once '../conexion.php';

// Verificar autenticación
$user_id = $_SESSION['user_id'] ?? $_SESSION['id_usuario'] ?? null;

if (!$user_id) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'error' => 'Usuario no autenticado'
    ]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'error' => 'Método no permitido'
    ]);
    exit;
}

try {
    $input = json_decode(file_get_contents('php://input'), true);
    
    $nombre = trim($input['nombre'] ?? '');
    $apellido = trim($input['apellido'] ?? '');
    $username = trim($input['username'] ?? '');
    
    // Validaciones
    if (empty($nombre) || empty($apellido)) {
        throw new Exception('El nombre y apellido son obligatorios');
    }
    
    if (strlen($nombre) < 2 || strlen($nombre) > 50) {
        throw new Exception('El nombre debe tener entre 2 y 50 caracteres');
    }
    
    if (strlen($apellido) < 2 || strlen($apellido) > 50) {
        throw new Exception('El apellido debe tener entre 2 y 50 caracteres');
    }
    
    // Validar username si se proporciona
    if (!empty($username)) {
        if (strlen($username) < 3 || strlen($username) > 25) {
            throw new Exception('El nombre de usuario debe tener entre 3 y 25 caracteres');
        }
        
        // Verificar que el username no esté en uso por otro usuario
        $database = new Database();
        $conn = $database->getConnection();
        
        $stmt = $conn->prepare("SELECT id_usuario FROM usuario WHERE username = ? AND id_usuario != ?");
        $stmt->bind_param("si", $username, $user_id);
        $stmt->execute();
        
        if ($stmt->get_result()->num_rows > 0) {
            $stmt->close();
            $conn->close();
            throw new Exception('El nombre de usuario ya está en uso');
        }
        $stmt->close();
    } else {
        $database = new Database();
        $conn = $database->getConnection();
    }
    
    if (!$conn) {
        throw new Exception('Error de conexión a la base de datos');
    }
    
    // Actualizar datos
    if (!empty($username)) {
        $sql = "UPDATE usuario SET nombre = ?, apellido = ?, username = ? WHERE id_usuario = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssi", $nombre, $apellido, $username, $user_id);
    } else {
        $sql = "UPDATE usuario SET nombre = ?, apellido = ? WHERE id_usuario = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssi", $nombre, $apellido, $user_id);
    }
    
    if (!$stmt->execute()) {
        $stmt->close();
        $conn->close();
        throw new Exception('Error al actualizar el perfil');
    }
    
    $stmt->close();
    $conn->close();
    
    // Actualizar variables de sesión
    $_SESSION['user_name'] = $nombre;
    $_SESSION['user_lastname'] = $apellido;
    if (!empty($username)) {
        $_SESSION['user_username'] = $username;
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Perfil actualizado correctamente',
        'nombre_actualizado' => true
    ]);
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>