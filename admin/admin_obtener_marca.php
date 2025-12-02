<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_name('admin_session');
session_start();

if (!isset($_SESSION['admin_id'])) {
}
require_once '../conexion.php';

header('Content-Type: application/json');

// Verificar sesión de admin
if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit;
}

if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    
    $database = new Database();
    $conn = $database->getConnection();

    if (!$conn) {
        echo json_encode(['success' => false, 'message' => 'Error de conexión']);
        exit;
    }

    try {
        // Query para obtener UNA marca específica
        $query = "SELECT 
                    id_marca, 
                    nombre, 
                    descripcion, 
                    logo_data, 
                    mime_type, 
                    activa 
                  FROM marca 
                  WHERE id_marca = ? AND activa = 1";
        
        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $marca = $result->fetch_assoc();
            
            // Convertir logo BLOB a base64 si existe
            if (!empty($marca['logo_data'])) {
                $marca['logo_data'] = base64_encode($marca['logo_data']);
            }
            
            echo json_encode([
                'success' => true, 
                'marca' => $marca
            ]);
        } else {
            echo json_encode([
                'success' => false, 
                'message' => 'Marca no encontrada'
            ]);
        }
        
        $stmt->close();
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false, 
            'message' => 'Error: ' . $e->getMessage()
        ]);
    }

    $conn->close();
} else {
    echo json_encode([
        'success' => false, 
        'message' => 'ID no proporcionado'
    ]);
}
?>