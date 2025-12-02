<?php
session_name('admin_session');
session_start();

if (!isset($_SESSION['admin_id'])) {
}
require_once '../conexion.php';

// Verificar sesión de admin
if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit;
}

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['id_usuario'])) {
    echo json_encode(['success' => false, 'message' => 'Solicitud inválida']);
    exit;
}

$id_usuario = intval($_POST['id_usuario']);
$tipo_usuario = $_POST['tipo'] ?? 'admin'; // Por defecto admin para simplificar

try {
    $database = new Database();
    $conn = $database->getConnection();
    
    if (!$conn) {
        throw new Exception("Error de conexión a la base de datos");
    }

    // Solo permitir eliminar admins por ahora (más seguro)
    if ($tipo_usuario === 'admin') {
        // No permitir eliminar el admin principal (id 5)
        if ($id_usuario === 5) {
            echo json_encode(['success' => false, 'message' => 'No se puede eliminar el administrador principal']);
            exit;
        }
        
        $query = "UPDATE administradores SET activo = 0 WHERE id_admin = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $id_usuario);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Usuario eliminado correctamente']);
        } else {
            throw new Exception("Error al eliminar usuario: " . $conn->error);
        }
        
        $stmt->close();
    } else {
        echo json_encode(['success' => false, 'message' => 'Solo se pueden eliminar administradores por ahora']);
    }
    
    $conn->close();

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
?>