<?php
// api/wishlist.php - API para manejo de wishlist
session_start(); // IMPORTANTE: Iniciar sesión primero

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once '../conexion.php';

// DEBUG: Ver qué hay en la sesión
error_log("SESSION en wishlist API: " . print_r($_SESSION, true));

// Verificar que el usuario esté logueado - REVISAR TODAS LAS POSIBLES VARIABLES DE SESIÓN
$user_id = null;
if (isset($_SESSION['id_usuario'])) {
    $user_id = $_SESSION['id_usuario'];
} elseif (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
} elseif (isset($_SESSION['usuario_id'])) {
    $user_id = $_SESSION['usuario_id'];
}

if (!$user_id) {
    error_log("Usuario no autenticado. SESSION: " . print_r($_SESSION, true));
    http_response_code(401);
    echo json_encode([
        'success' => false, 
        'error' => 'Usuario no autenticado. Por favor inicia sesión.',
        'session_debug' => array_keys($_SESSION) // Para debug
    ]);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];

try {
    $database = new Database();
    $conn = $database->getConnection();
    
    if (!$conn) {
        throw new Exception('Error de conexión a la base de datos');
    }
    
    switch ($method) {
        case 'GET':
            // Obtener wishlist del usuario
            $sql = "SELECT 
                        w.id_wishlist, 
                        p.id_productos as id_producto, 
                        p.nombre, 
                        p.precio, 
                        p.precio_oferta, 
                        p.stock,
                        w.fecha_agregado,
                        COALESCE(
                            (SELECT pi.id_imagen 
                             FROM producto_imagenes pi 
                             WHERE pi.producto_id = p.id_productos 
                             ORDER BY pi.es_principal DESC, pi.id_imagen ASC 
                             LIMIT 1), 
                            0
                        ) as imagen_id
                    FROM wishlist w 
                    INNER JOIN productos p ON w.id_producto = p.id_productos 
                    WHERE w.id_usuario = ? AND p.activo = 1
                    ORDER BY w.fecha_agregado DESC";
            
            $stmt = $conn->prepare($sql);
            if (!$stmt) {
                throw new Exception("Error en preparación SQL: " . $conn->error);
            }
            
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            $wishlist = [];
            
            while ($row = $result->fetch_assoc()) {
                $precio = (float)$row['precio'];
                $precio_oferta = (float)$row['precio_oferta'];
                
                // Calcular si tiene descuento
                $tiene_descuento = ($precio_oferta > 0 && $precio > $precio_oferta);
                $precio_final = $tiene_descuento ? $precio_oferta : $precio;
                $descuento = $tiene_descuento ? round((($precio - $precio_oferta) / $precio) * 100) : 0;
                
                $wishlist[] = [
                    'id_wishlist' => (int)$row['id_wishlist'],
                    'id_producto' => (int)$row['id_producto'],
                    'nombre' => $row['nombre'],
                    'precio' => $precio,
                    'precio_oferta' => $precio_oferta,
                    'precio_final' => $precio_final,
                    'descuento' => $descuento,
                    'stock' => (int)$row['stock'],
                    'imagen_id' => (int)$row['imagen_id'],
                    'fecha_agregado' => $row['fecha_agregado']
                ];
            }
            
            $stmt->close();
            
            echo json_encode([
                'success' => true,
                'wishlist' => $wishlist,
                'total_items' => count($wishlist)
            ]);
            break;
            
        case 'POST':
            // Agregar producto a wishlist
            $input = json_decode(file_get_contents('php://input'), true);
            $producto_id = $input['id_producto'] ?? $_POST['id_producto'] ?? null;
            
            error_log("POST wishlist - producto_id: $producto_id, user_id: $user_id");
            
            if (!$producto_id) {
                throw new Exception('ID de producto requerido');
            }
            
            // Verificar que el producto existe y está activo
            $checkSql = "SELECT id_productos FROM productos WHERE id_productos = ? AND activo = 1";
            $checkStmt = $conn->prepare($checkSql);
            if (!$checkStmt) {
                throw new Exception("Error en preparación SQL: " . $conn->error);
            }
            
            $checkStmt->bind_param("i", $producto_id);
            $checkStmt->execute();
            
            if ($checkStmt->get_result()->num_rows === 0) {
                $checkStmt->close();
                throw new Exception('Producto no disponible');
            }
            $checkStmt->close();
            
            // Verificar si ya existe en wishlist
            $existingSql = "SELECT id_wishlist FROM wishlist WHERE id_usuario = ? AND id_producto = ?";
            $existingStmt = $conn->prepare($existingSql);
            if (!$existingStmt) {
                throw new Exception("Error en preparación SQL: " . $conn->error);
            }
            
            $existingStmt->bind_param("ii", $user_id, $producto_id);
            $existingStmt->execute();
            $existingResult = $existingStmt->get_result();
            
            if ($existingResult->num_rows > 0) {
                $existingStmt->close();
                throw new Exception('El producto ya está en tu wishlist');
            }
            $existingStmt->close();
            
            // Insertar en wishlist
            $insertSql = "INSERT INTO wishlist (id_usuario, id_producto, fecha_agregado) VALUES (?, ?, NOW())";
            $insertStmt = $conn->prepare($insertSql);
            if (!$insertStmt) {
                throw new Exception("Error en preparación SQL: " . $conn->error);
            }
            
            $insertStmt->bind_param("ii", $user_id, $producto_id);
            
            if (!$insertStmt->execute()) {
                error_log("Error al insertar en wishlist: " . $insertStmt->error);
                $insertStmt->close();
                throw new Exception('Error al agregar producto a wishlist');
            }
            $insertStmt->close();
            
            // Contar total de items en wishlist
            $countSql = "SELECT COUNT(*) as total FROM wishlist WHERE id_usuario = ?";
            $countStmt = $conn->prepare($countSql);
            $countStmt->bind_param("i", $user_id);
            $countStmt->execute();
            $countResult = $countStmt->get_result();
            $total_items = $countResult->fetch_assoc()['total'];
            $countStmt->close();
            
            echo json_encode([
                'success' => true, 
                'message' => 'Producto agregado a favoritos',
                'total_items' => (int)$total_items
            ]);
            break;
            
        case 'DELETE':
            // Eliminar producto de wishlist
            // Soporta eliminación por ID de wishlist o por ID de producto
            $wishlist_id = $_GET['id'] ?? null;
            $producto_id = $_GET['producto_id'] ?? null;
            
            error_log("DELETE wishlist - wishlist_id: $wishlist_id, producto_id: $producto_id, user_id: $user_id");
            
            if ($wishlist_id) {
                // Eliminar por ID de wishlist
                $deleteSql = "DELETE FROM wishlist WHERE id_wishlist = ? AND id_usuario = ?";
                $deleteStmt = $conn->prepare($deleteSql);
                if (!$deleteStmt) {
                    throw new Exception("Error en preparación SQL: " . $conn->error);
                }
                $deleteStmt->bind_param("ii", $wishlist_id, $user_id);
            } elseif ($producto_id) {
                // Eliminar por ID de producto
                $deleteSql = "DELETE FROM wishlist WHERE id_producto = ? AND id_usuario = ?";
                $deleteStmt = $conn->prepare($deleteSql);
                if (!$deleteStmt) {
                    throw new Exception("Error en preparación SQL: " . $conn->error);
                }
                $deleteStmt->bind_param("ii", $producto_id, $user_id);
            } else {
                throw new Exception('ID de wishlist o producto requerido');
            }
            
            $deleteStmt->execute();
            
            if ($deleteStmt->affected_rows === 0) {
                error_log("No se eliminó ninguna fila. SQL: $deleteSql");
                $deleteStmt->close();
                throw new Exception('Item no encontrado en wishlist');
            }
            $deleteStmt->close();
            
            // Contar total de items restantes en wishlist
            $countSql = "SELECT COUNT(*) as total FROM wishlist WHERE id_usuario = ?";
            $countStmt = $conn->prepare($countSql);
            $countStmt->bind_param("i", $user_id);
            $countStmt->execute();
            $countResult = $countStmt->get_result();
            $total_items = $countResult->fetch_assoc()['total'];
            $countStmt->close();
            
            echo json_encode([
                'success' => true, 
                'message' => 'Producto eliminado de favoritos',
                'total_items' => (int)$total_items
            ]);
            break;
            
        default:
            http_response_code(405);
            echo json_encode(['success' => false, 'error' => 'Método no permitido']);
    }
    
    $conn->close();
    
} catch (Exception $e) {
    error_log("Error en wishlist API: " . $e->getMessage());
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>