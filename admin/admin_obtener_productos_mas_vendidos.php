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
    // Verificar si existe la tabla pedido_items
    $tabla_items = $conn->query("SHOW TABLES LIKE 'pedido_items'");
    
    if ($tabla_items && $tabla_items->num_rows > 0) {
        // Tu tabla es 'pedido_items', no 'detalle_pedido'
        $query = "SELECT 
                    p.nombre,
                    COALESCE(SUM(pi.cantidad), 0) as vendidos
                  FROM productos p
                  LEFT JOIN pedido_items pi ON p.id_productos = pi.producto_id
                  LEFT JOIN pedidos ped ON pi.pedido_id = ped.id_pedido
                  WHERE (ped.estado != 'cancelado' OR ped.estado IS NULL)
                  GROUP BY p.id_productos, p.nombre
                  HAVING vendidos > 0
                  ORDER BY vendidos DESC
                  LIMIT 5";
    } else {
        // Si no existe, mostrar productos con más stock (simulación)
        $query = "SELECT 
                    nombre,
                    stock as vendidos
                  FROM productos
                  WHERE activo = 1
                  ORDER BY stock DESC
                  LIMIT 5";
    }
    
    $result = $conn->query($query);
    $productos = [];
    
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $productos[] = [
                'nombre' => $row['nombre'],
                'vendidos' => intval($row['vendidos'])
            ];
        }
    }
    
    // Si no hay datos, retornar mensaje amigable
    if (empty($productos)) {
        echo json_encode([
            'success' => true,
            'productos' => [],
            'message' => 'No hay datos de ventas disponibles'
        ]);
    } else {
        echo json_encode([
            'success' => true,
            'productos' => $productos
        ]);
    }
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}

$conn->close();
?>