<?php
// api/reviews.php - API para manejo de reviews
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../conexion.php';
require_once '../auth.php';

$method = $_SERVER['REQUEST_METHOD'];

try {
    $database = new Database();
    $conn = $database->getConnection();
    
    if (!$conn) {
        throw new Exception('Error de conexión a la base de datos');
    }
    
    switch ($method) {
        case 'GET':
            // Obtener reviews de un producto
            $producto_id = $_GET['producto_id'] ?? null;
            
            if (!$producto_id) {
                throw new Exception('ID de producto requerido');
            }
            
            $sql = "SELECT r.*, u.nombre as usuario_nombre, u.username
                    FROM Review r 
                    JOIN usuario u ON r.id_usuario = u.id_usuario 
                    WHERE r.id_producto = ? AND r.aprobado = 1
                    ORDER BY r.fecha_review DESC";
            
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $producto_id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            $reviews = [];
            $total_calificacion = 0;
            $cantidad_reviews = 0;
            
            while ($row = $result->fetch_assoc()) {
                $reviews[] = [
                    'id' => $row['id_review'],
                    'usuario' => $row['usuario_nombre'] ?: $row['username'],
                    'calificacion' => (int)$row['calificacion'],
                    'comentario' => $row['comentario'],
                    'fecha' => $row['fecha_review']
                ];
                $total_calificacion += $row['calificacion'];
                $cantidad_reviews++;
            }
            
            $promedio = $cantidad_reviews > 0 ? round($total_calificacion / $cantidad_reviews, 1) : 0;
            
            echo json_encode([
                'success' => true,
                'reviews' => $reviews,
                'estadisticas' => [
                    'promedio' => $promedio,
                    'total' => $cantidad_reviews,
                    'distribucion' => [
                        '5' => 0, '4' => 0, '3' => 0, '2' => 0, '1' => 0
                    ]
                ]
            ]);
            break;
            
        case 'POST':
            // Crear nueva review
            if (!isset($_SESSION['user_id'])) {
                throw new Exception('Usuario no autenticado');
            }
            
            $input = json_decode(file_get_contents('php://input'), true);
            $producto_id = $input['producto_id'] ?? null;
            $calificacion = $input['calificacion'] ?? null;
            $comentario = $input['comentario'] ?? '';
            $user_id = $_SESSION['user_id'];
            
            if (!$producto_id || !$calificacion) {
                throw new Exception('Producto ID y calificación requeridos');
            }
            
            if ($calificacion < 1 || $calificacion > 5) {
                throw new Exception('La calificación debe estar entre 1 y 5');
            }
            
            // Verificar si ya existe una review del usuario para este producto
            $checkSql = "SELECT id_review FROM Review WHERE id_usuario = ? AND id_producto = ?";
            $checkStmt = $conn->prepare($checkSql);
            $checkStmt->bind_param("ii", $user_id, $producto_id);
            $checkStmt->execute();
            
            if ($checkStmt->get_result()->num_rows > 0) {
                throw new Exception('Ya has calificado este producto');
            }
            
            // Insertar nueva review
            $insertSql = "INSERT INTO Review (id_usuario, id_producto, calificacion, comentario) VALUES (?, ?, ?, ?)";
            $insertStmt = $conn->prepare($insertSql);
            $insertStmt->bind_param("iiis", $user_id, $producto_id, $calificacion, $comentario);
            $insertStmt->execute();
            
            echo json_encode(['success' => true, 'message' => 'Review enviada correctamente']);
            break;
            
        default:
            http_response_code(405);
            echo json_encode(['success' => false, 'error' => 'Método no permitido']);
    }
    
    $conn->close();
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>
