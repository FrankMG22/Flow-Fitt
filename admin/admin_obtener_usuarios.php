<?php
session_name('admin_session');
session_start();

if (!isset($_SESSION['admin_id'])) {
}
require_once '../conexion.php';

// Verificar que el usuario sea administrador
if (!isset($_SESSION['admin_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit;
}

$database = new Database();
$conn = $database->getConnection();

if (!$conn) {
    echo json_encode(['success' => false, 'message' => 'Error de conexión a la base de datos']);
    exit;
}

try {
    // Obtener usuarios
    $stmt = $conn->prepare("
        SELECT 
            id_usuario, 
            nombre, 
            apellido, 
            email, 
            username,
            activo,
            ultimo_login,
            'cliente' as rol
        FROM usuario 
        WHERE activo = 1
        ORDER BY id_usuario DESC
    ");
    $stmt->execute();
    $result = $stmt->get_result();
    
    $usuarios = [];
    while ($row = $result->fetch_assoc()) {
        $usuarios[] = $row;
    }
    
    // Obtener administradores (si tienes una tabla separada)
    $stmt = $conn->prepare("
        SELECT 
            id_admin as id_usuario, 
            nombre, 
            '' as apellido, 
            email, 
            username,
            activo,
            ultimo_acceso as ultimo_login,
            'admin' as rol
        FROM administradores 
        WHERE activo = 1
    ");
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $usuarios[] = $row;
    }
    
    $stmt->close();
    $conn->close();
    
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true, 
        'usuarios' => $usuarios,
        'total' => count($usuarios)
    ]);
    
} catch (Exception $e) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>