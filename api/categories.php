<?php
// api/categories.php - API endpoint para categorías
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../conexion.php';
require_once '../auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

try {
    $database = new Database();
    $conn = $database->getConnection();
    
    if (!$conn) {
        throw new Exception('Error de conexión a la base de datos');
    }
    
    // Obtener categorías con conteo de productos
    $sql = "SELECT c.*, COUNT(p.id_productos) as producto_count 
            FROM categoria c 
            LEFT JOIN productos p ON c.id_categoria = p.categoria_id_categoria AND p.activo = 1
            WHERE c.activa = 1
            GROUP BY c.id_categoria 
            ORDER BY c.nombre";
    
    $result = $conn->query($sql);
    $categorias = [];
    
    while ($row = $result->fetch_assoc()) {
        $categorias[] = [
            'id' => $row['id_categoria'],
            'nombre' => $row['nombre'],
            'descripcion' => $row['descripcion'],
            'producto_count' => (int)$row['producto_count']
        ];
    }
    
    $conn->close();
    
    echo json_encode([
        'success' => true,
        'categorias' => $categorias
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>
