<?php
// api/cart.php - API para manejo del carrito usando SESIONES
session_start();

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/../conexion.php';

// Verificar que el usuario esté logueado
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Usuario no autenticado']);
    exit;
}

// Inicializar carrito en sesión si no existe
if (!isset($_SESSION['carrito'])) {
    $_SESSION['carrito'] = [];
}

$method = $_SERVER['REQUEST_METHOD'];
$user_id = $_SESSION['user_id'];

try {
    $database = new Database();
    $conn = $database->getConnection();
    
    if (!$conn) {
        throw new Exception('Error de conexión a la base de datos');
    }
    
    switch ($method) {
        case 'GET':
            // Obtener carrito del usuario desde la SESIÓN
            $carrito = [];
            $total = 0;
            
            if (!empty($_SESSION['carrito'])) {
                // Obtener información actualizada de los productos con imagen_id
                $ids = array_column($_SESSION['carrito'], 'id');
                $placeholders = implode(',', array_fill(0, count($ids), '?'));
                
                $sql = "SELECT p.id_productos, p.nombre, p.precio, p.precio_oferta, p.stock,
                        COALESCE(
                            (SELECT pi.id_imagen 
                             FROM producto_imagenes pi 
                             WHERE pi.producto_id = p.id_productos 
                             ORDER BY pi.es_principal DESC, pi.id_imagen ASC 
                             LIMIT 1), 
                            0
                        ) as imagen_id
                        FROM productos p
                        WHERE p.id_productos IN ($placeholders) AND p.activo = 1";
                
                $stmt = $conn->prepare($sql);
                $types = str_repeat('i', count($ids));
                $stmt->bind_param($types, ...$ids);
                $stmt->execute();
                $result = $stmt->get_result();
                
                $productos = [];
                while ($row = $result->fetch_assoc()) {
                    $productos[$row['id_productos']] = $row;
                }
                $stmt->close();
                
                // Construir carrito con información actualizada
                foreach ($_SESSION['carrito'] as $key => $item) {
                    if (!isset($productos[$item['id']])) {
                        // Producto ya no existe, eliminarlo del carrito
                        unset($_SESSION['carrito'][$key]);
                        continue;
                    }
                    
                    $producto = $productos[$item['id']];
                    
                    // Calcular precio final
                    $precio_final = ($producto['precio_oferta'] > 0) 
                        ? $producto['precio_oferta'] 
                        : $producto['precio'];
                    
                    $subtotal = $precio_final * $item['cantidad'];
                    $total += $subtotal;
                    
                    $carrito[] = [
                        'id_carrito' => $item['id'],
                        'id_producto' => $item['id'],
                        'nombre' => $producto['nombre'],
                        'precio' => (float)$producto['precio'],
                        'precio_oferta' => (float)$producto['precio_oferta'],
                        'precio_unitario' => $precio_final,
                        'cantidad' => (int)$item['cantidad'],
                        'subtotal' => round($subtotal, 2),
                        'imagen_id' => (int)$producto['imagen_id'],
                        'stock' => (int)$producto['stock'],
                        'talle' => $item['talle'] ?? null
                    ];
                }
                
                // Limpiar carrito de elementos eliminados
                $_SESSION['carrito'] = array_values($_SESSION['carrito']);
            }
            
            echo json_encode([
                'success' => true,
                'cart' => $carrito,
                'carrito' => $carrito, // Ambas claves por compatibilidad
                'total' => round($total, 2),
                'total_items' => array_sum(array_column($_SESSION['carrito'], 'cantidad'))
            ]);
            break;
            
        case 'POST':
            // Agregar producto al carrito
            $input = json_decode(file_get_contents('php://input'), true);
            $producto_id = $input['id_producto'] ?? $_POST['id_producto'] ?? null;
            $cantidad = $input['cantidad'] ?? $_POST['cantidad'] ?? 1;
            $talle = $input['talle'] ?? $_POST['talle'] ?? null;
            
            if (!$producto_id) {
                throw new Exception('ID de producto requerido');
            }
            
            // Verificar que el producto existe y está activo
            $checkSql = "SELECT p.id_productos, p.nombre, p.precio, p.precio_oferta, p.stock,
                        COALESCE(
                            (SELECT pi.id_imagen 
                             FROM producto_imagenes pi 
                             WHERE pi.producto_id = p.id_productos 
                             ORDER BY pi.es_principal DESC, pi.id_imagen ASC 
                             LIMIT 1), 
                            0
                        ) as imagen_id
                        FROM productos p
                        WHERE p.id_productos = ? AND p.activo = 1";
            $checkStmt = $conn->prepare($checkSql);
            $checkStmt->bind_param("i", $producto_id);
            $checkStmt->execute();
            $producto = $checkStmt->get_result()->fetch_assoc();
            $checkStmt->close();
            
            if (!$producto) {
                throw new Exception('Producto no disponible');
            }
            
            if ($cantidad > $producto['stock']) {
                throw new Exception('Cantidad no disponible en stock');
            }
            
            // Verificar si ya existe en el carrito (mismo producto y talle)
            $encontrado = false;
            foreach ($_SESSION['carrito'] as &$item) {
                $mismo_talle = (!$talle && !isset($item['talle'])) || 
                               (isset($item['talle']) && $item['talle'] === $talle);
                
                if ($item['id'] == $producto_id && $mismo_talle) {
                    $nueva_cantidad = $item['cantidad'] + $cantidad;
                    
                    if ($nueva_cantidad > $producto['stock']) {
                        throw new Exception('Cantidad excede el stock disponible');
                    }
                    
                    $item['cantidad'] = $nueva_cantidad;
                    $encontrado = true;
                    break;
                }
            }
            
            if (!$encontrado) {
                // Agregar nuevo producto al carrito
                $precio_final = ($producto['precio_oferta'] > 0) 
                    ? $producto['precio_oferta'] 
                    : $producto['precio'];
                
                $nuevo_item = [
                    'id' => $producto['id_productos'],
                    'nombre' => $producto['nombre'],
                    'precio' => $precio_final,
                    'precio_original' => $producto['precio'],
                    'precio_oferta' => $producto['precio_oferta'],
                    'imagen_id' => $producto['imagen_id'],
                    'cantidad' => $cantidad,
                    'stock' => $producto['stock']
                ];
                
                if ($talle) {
                    $nuevo_item['talle'] = $talle;
                }
                
                $_SESSION['carrito'][] = $nuevo_item;
            }
            
            $total_items = array_sum(array_column($_SESSION['carrito'], 'cantidad'));
            
            echo json_encode([
                'success' => true, 
                'message' => 'Producto agregado al carrito',
                'total_items' => $total_items
            ]);
            break;
            
        case 'PUT':
            // Actualizar cantidad de un producto
            $input = json_decode(file_get_contents('php://input'), true);
            $producto_id = $input['id_carrito'] ?? $input['id_producto'] ?? null;
            $cantidad = $input['cantidad'] ?? null;
            
            if (!$producto_id || !$cantidad) {
                throw new Exception('ID de producto y cantidad requeridos');
            }
            
            if ($cantidad <= 0) {
                throw new Exception('La cantidad debe ser mayor a 0');
            }
            
            // Buscar el producto en el carrito
            $encontrado = false;
            foreach ($_SESSION['carrito'] as &$item) {
                if ($item['id'] == $producto_id) {
                    if ($cantidad > $item['stock']) {
                        throw new Exception('Cantidad excede el stock disponible');
                    }
                    
                    $item['cantidad'] = $cantidad;
                    $encontrado = true;
                    break;
                }
            }
            
            if (!$encontrado) {
                throw new Exception('Producto no encontrado en el carrito');
            }
            
            $total_items = array_sum(array_column($_SESSION['carrito'], 'cantidad'));
            
            echo json_encode([
                'success' => true, 
                'message' => 'Cantidad actualizada',
                'total_items' => $total_items
            ]);
            break;
            
        case 'DELETE':
            // Eliminar producto del carrito
            $producto_id = $_GET['id'] ?? null;
            
            if (!$producto_id) {
                throw new Exception('ID de producto requerido');
            }
            
            $encontrado = false;
            foreach ($_SESSION['carrito'] as $key => $item) {
                if ($item['id'] == $producto_id) {
                    unset($_SESSION['carrito'][$key]);
                    $encontrado = true;
                    break;
                }
            }
            
            if (!$encontrado) {
                throw new Exception('Producto no encontrado en el carrito');
            }
            
            // Reindexar el array
            $_SESSION['carrito'] = array_values($_SESSION['carrito']);
            
            $total_items = array_sum(array_column($_SESSION['carrito'], 'cantidad'));
            
            echo json_encode([
                'success' => true, 
                'message' => 'Producto eliminado del carrito',
                'total_items' => $total_items
            ]);
            break;
            
        default:
            http_response_code(405);
            echo json_encode(['success' => false, 'error' => 'Método no permitido']);
    }
    
    $conn->close();
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>