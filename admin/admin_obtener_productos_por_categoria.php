<?php

session_name('admin_session');
session_start();
require_once '../conexion.php';

header('Content-Type: application/json');

// Verificar sesión de admin
if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit;
}

$database = new Database();
$conn = $database->getConnection();

if (!$conn) {
    echo json_encode(['success' => false, 'message' => 'Error de conexión']);
    exit;
}

try {
    // Ajustado a tu estructura: tabla 'categoria' (singular) y 'categoria_id_categoria'
    $query = "SELECT 
                c.nombre,
                COUNT(p.id_productos) as cantidad
              FROM categoria c
              LEFT JOIN productos p ON c.id_categoria = p.categoria_id_categoria
              WHERE c.activa = 1
              GROUP BY c.id_categoria, c.nombre
              ORDER BY cantidad DESC
              LIMIT 7";
    
    $result = $conn->query($query);
    $categorias = [];
    
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $categorias[] = [
                'nombre' => $row['nombre'],
                'cantidad' => intval($row['cantidad'])
            ];
        }
    }
    
    echo json_encode([
        'success' => true,
        'categorias' => $categorias
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}

$conn->close();
?>