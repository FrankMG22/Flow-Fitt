<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_name('admin_session');
session_start();

if (!isset($_SESSION['admin_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit;
}

require_once '../conexion.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_producto = intval($_POST['id_producto'] ?? 0);
    $nombre = trim($_POST['nombre'] ?? '');
    $precio = floatval($_POST['precio'] ?? 0);
    $categoria_id = intval($_POST['categoria'] ?? 0);
    $marca_id = intval($_POST['marca'] ?? 0);
    $color = trim($_POST['color'] ?? '');
    $descuento = floatval($_POST['descuento'] ?? 0);
    $descripcion = trim($_POST['descripcion'] ?? '');
    $stock_tallas = $_POST['stock_talla'] ?? [];

    // Validaciones
    if ($id_producto <= 0 || empty($nombre) || $precio <= 0 || $categoria_id <= 0 || $marca_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Datos incompletos o inválidos']);
        exit;
    }

    $database = new Database();
    $conn = $database->getConnection();

    if (!$conn) {
        echo json_encode(['success' => false, 'message' => 'Error de conexión a la base de datos']);
        exit;
    }

    try {
        $conn->begin_transaction();

        // Calcular precio oferta si hay descuento
        $precio_oferta = 0;
        if ($descuento > 0) {
            $precio_oferta = $precio - ($precio * $descuento / 100);
        }

        // Actualizar producto principal
        $stmt = $conn->prepare("UPDATE productos SET nombre = ?, descripcion = ?, precio = ?, precio_oferta = ?, descuento = ?, color = ?, categoria_id_categoria = ?, marca_id_marca = ? WHERE id_productos = ?");
        
        if ($stmt === false) {
            throw new Exception("Error al preparar consulta: " . $conn->error);
        }
        
        $stmt->bind_param("ssdddssii", $nombre, $descripcion, $precio, $precio_oferta, $descuento, $color, $categoria_id, $marca_id, $id_producto);
        
        if (!$stmt->execute()) {
            throw new Exception("Error al actualizar producto: " . $stmt->error);
        }
        $stmt->close();

        // Eliminar stock por talla existente
        $stmt_delete = $conn->prepare("DELETE FROM producto_tallas_stock WHERE producto_id = ?");
        $stmt_delete->bind_param("i", $id_producto);
        $stmt_delete->execute();
        $stmt_delete->close();

        // Insertar nuevo stock por talla
        $total_stock = 0;
        if (!empty($stock_tallas) && is_array($stock_tallas)) {
            $stmt_talla = $conn->prepare("INSERT INTO producto_tallas_stock (producto_id, talla, stock) VALUES (?, ?, ?)");
            
            if ($stmt_talla === false) {
                throw new Exception("Error al preparar consulta de tallas: " . $conn->error);
            }
            
            foreach ($stock_tallas as $talla => $stock) {
                $stock_val = intval($stock);
                $talla_limpia = trim($talla);
                
                if ($stock_val > 0 && !empty($talla_limpia)) {
                    $stmt_talla->bind_param("isi", $id_producto, $talla_limpia, $stock_val);
                    if (!$stmt_talla->execute()) {
                        throw new Exception("Error al insertar stock para talla $talla_limpia: " . $stmt_talla->error);
                    }
                    $total_stock += $stock_val;
                }
            }
            $stmt_talla->close();
        }

        // Actualizar stock total en producto
        $stmt_update = $conn->prepare("UPDATE productos SET stock = ? WHERE id_productos = ?");
        $stmt_update->bind_param("ii", $total_stock, $id_producto);
        if (!$stmt_update->execute()) {
            throw new Exception("Error al actualizar stock total: " . $stmt_update->error);
        }
        $stmt_update->close();

        $conn->commit();
        echo json_encode(['success' => true, 'message' => 'Producto actualizado correctamente']);

    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
    
    $conn->close();
} else {
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
}
?>