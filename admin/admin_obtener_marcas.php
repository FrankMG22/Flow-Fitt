<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// ✅ INICIAR SESIÓN ESPECÍFICA PARA ADMIN - ESTO ES CLAVE
session_name('admin_session');
session_start();

if (!isset($_SESSION['admin_id'])) {
}

require_once '../conexion.php';

// Verificar que el usuario sea administrador
if (!isset($_SESSION['admin_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'No autorizado - Sesión: ' . session_id()]);
    exit;
}

header('Content-Type: application/json');

try {
    $database = new Database();
    $conn = $database->getConnection();

    if (!$conn) {
        throw new Exception('Error de conexión a la base de datos');
    }

    // Query para obtener marcas
    $query = "SELECT 
                id_marca, 
                nombre, 
                descripcion, 
                logo_data, 
                mime_type, 
                activa 
              FROM marca 
              WHERE activa = 1 
              ORDER BY nombre";
    
    $result = $conn->query($query);
    
    if ($result === false) {
        throw new Exception('Error en la consulta: ' . $conn->error);
    }
    
    $marcas = [];
    
    while ($row = $result->fetch_assoc()) {
        // Convertir logo BLOB a base64 si existe
        if (!empty($row['logo_data'])) {
            $row['logo_data'] = base64_encode($row['logo_data']);
        }
        $marcas[] = $row;
    }
    
    echo json_encode([
        'success' => true, 
        'marcas' => $marcas,
        'total' => count($marcas)
    ]);
    
} catch (Exception $e) {
    error_log("Error en admin_obtener_marcas.php: " . $e->getMessage());
    echo json_encode([
        'success' => false, 
        'message' => 'Error: ' . $e->getMessage(),
        'marcas' => []
    ]);
}

if (isset($conn)) {
    $conn->close();
}
?>