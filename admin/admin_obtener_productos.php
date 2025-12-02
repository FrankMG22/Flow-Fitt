<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);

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

try {
    $database = new Database();
    $conn = $database->getConnection();

    if (!$conn) {
        throw new Exception('Error de conexión a la base de datos');
    }

    // Query para obtener TODOS los productos (lista)
    $sql = "SELECT 
                p.id_productos, 
                p.nombre, 
                p.descripcion, 
                p.precio, 
                p.precio_oferta, 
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
            WHERE p.activo = 1
            ORDER BY p.id_productos DESC";

    $stmt = $conn->prepare($sql);
    
    if ($stmt === false) {
        throw new Exception('Error al preparar la consulta: ' . $conn->error);
    }

    if (!$stmt->execute()) {
        throw new Exception('Error al ejecutar la consulta: ' . $stmt->error);
    }

    $result = $stmt->get_result();
    $productos = [];

    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $productos[] = [
                'id_productos' => $row['id_productos'],
                'nombre' => $row['nombre'],
                'descripcion' => $row['descripcion'],
                'precio' => floatval($row['precio']),
                'precio_oferta' => floatval($row['precio_oferta'] ?? 0),
                'stock' => intval($row['stock']),
                'talla' => $row['talla'],
                'color' => $row['color'],
                'activo' => $row['activo'],
                'categoria_id' => $row['categoria_id'],
                'categoria' => $row['categoria_nombre'],
                'marca_id' => $row['marca_id'],
                'marca' => $row['marca_nombre']
            ];
        }
    }

    $stmt->close();
    $conn->close();

    // Retornar DIRECTAMENTE el array (sin envolver en objeto)
    echo json_encode($productos);

} catch (Exception $e) {
    // En caso de error, devolver array vacío
    error_log("Error en admin_obtener_productos.php: " . $e->getMessage());
    echo json_encode([]);
}
?>