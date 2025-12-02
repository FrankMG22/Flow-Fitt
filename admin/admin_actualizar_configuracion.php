<?php
// admin_actualizar_configuracion.php
session_name('admin_session');
session_start();

header('Content-Type: application/json');

// Verificar sesión de admin
if (!isset($_SESSION['admin_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'No autorizado']);
    exit;
}

require_once __DIR__ . '/../conexion.php';

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Método no permitido');
    }
    
    $clave = $_POST['clave'] ?? null;
    $valor = $_POST['valor'] ?? null;
    
    if (!$clave || $valor === null) {
        throw new Exception('Clave y valor son requeridos');
    }
    
    $database = new Database();
    $conn = $database->getConnection();
    
    if (!$conn) {
        throw new Exception('Error de conexión a la base de datos');
    }
    
    // Actualizar configuración
    $stmt = $conn->prepare("UPDATE configuracion SET valor = ? WHERE clave = ?");
    $stmt->bind_param("ss", $valor, $clave);
    
    if (!$stmt->execute()) {
        throw new Exception('Error al actualizar configuración');
    }
    
    $stmt->close();
    $conn->close();
    
    echo json_encode([
        'success' => true,
        'message' => 'Configuración actualizada correctamente'
    ]);
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>