<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Iniciar sesión específica para admin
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

header('Content-Type: application/json');

if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    
    $database = new Database();
    $conn = $database->getConnection();
    
    if ($conn) {
        try {
            // Query para obtener un producto específico
            $stmt = $conn->prepare("
                SELECT 
                    p.id_productos,
                    p.nombre,
                    p.descripcion, 
                    p.precio,
                    p.precio_oferta,
                    p.descuento,
                    p.stock,
                    p.talla,
                    p.color,
                    p.activo,
                    p.categoria_id_categoria as categoria_id,
                    p.marca_id_marca as marca_id,
                    c.nombre as categoria_nombre,
                    m.nombre as marca_nombre
                FROM productos p 
                LEFT JOIN categoria c ON p.categoria_id_categoria = c.id_categoria 
                LEFT JOIN marca m ON p.marca_id_marca = m.id_marca 
                WHERE p.id_productos = ? AND p.activo = 1
            ");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $producto = $result->fetch_assoc();
                echo json_encode([
                    'success' => true, 
                    'producto' => $producto
                ]);
            } else {
                echo json_encode([
                    'success' => false, 
                    'message' => 'Producto no encontrado'
                ]);
            }
            
            $stmt->close();
            $conn->close();
            
        } catch (Exception $e) {
            echo json_encode([
                'success' => false, 
                'message' => 'Error: ' . $e->getMessage()
            ]);
        }
    } else {
        echo json_encode([
            'success' => false, 
            'message' => 'Error de conexión a la base de datos'
        ]);
    }
} else {
    echo json_encode([
        'success' => false, 
        'message' => 'ID no proporcionado'
    ]);
}
?>