<?php
// api/brands.php - API endpoint para marcas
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
    
    // Obtener marcas con conteo de productos
    $sql = "SELECT m.*, COUNT(p.id_productos) as producto_count 
            FROM marca m 
            LEFT JOIN productos p ON m.id_marca = p.marca_id_marca AND p.activo = 1
            WHERE m.activa = 1
            GROUP BY m.id_marca 
            ORDER BY m.nombre";
    
    $result = $conn->query($sql);
    $marcas = [];
    
    while ($row = $result->fetch_assoc()) {
        $marcas[] = [
            'id' => $row['id_marca'],
            'nombre' => $row['nombre'],
            'descripcion' => $row['descripcion'],
            'logo_url' => $row['logo_url'],
            'producto_count' => (int)$row['producto_count']
        ];
    }
    
    $conn->close();
    
    echo json_encode([
        'success' => true,
        'marcas' => $marcas
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>
