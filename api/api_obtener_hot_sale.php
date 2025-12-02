<?php
// api/obtener_hot_sale.php
session_start();
header('Content-Type: application/json');

require_once __DIR__ . '/../conexion.php';

try {
    $database = new Database();
    $conn = $database->getConnection();
    
    if (!$conn) {
        throw new Exception('Error de conexión a la base de datos');
    }
    
    // Verificar si el widget está activo
    $config_check = $conn->query("SELECT valor FROM configuracion WHERE clave = 'widget_hot_sale' AND activa = 1");
    if ($config_check && $config_check->num_rows > 0) {
        $config = $config_check->fetch_assoc();
        if ($config['valor'] != '1') {
            echo json_encode(['success' => true, 'productos' => [], 'descuento_minimo' => 0]);
            exit;
        }
    }
    
    // Obtener productos con descuento >= 30%
    $sql = "SELECT 
                p.id_productos as id,
                p.nombre,
                p.precio as precio_original,
                p.precio_oferta,
                CASE 
                    WHEN p.precio_oferta > 0 THEN p.precio_oferta 
                    ELSE p.precio 
                END as precio_final,
                ROUND(((p.precio - p.precio_oferta) / p.precio) * 100, 0) as descuento,
                m.nombre as marca,
                p.color,
                pi.imagen_data as imagen,
                pi.mime_type
            FROM productos p
            LEFT JOIN marca m ON p.marca_id_marca = m.id_marca
            LEFT JOIN (
                SELECT producto_id, imagen_data, mime_type
                FROM producto_imagenes
                WHERE es_principal = 1 
                   OR id_imagen IN (
                    SELECT MIN(id_imagen) 
                    FROM producto_imagenes 
                    GROUP BY producto_id
                )
                GROUP BY producto_id
            ) pi ON p.id_productos = pi.producto_id
            WHERE p.activo = 1 
            AND p.precio_oferta > 0
            AND ((p.precio - p.precio_oferta) / p.precio) * 100 >= 30
            AND p.stock > 0
            ORDER BY descuento DESC
            LIMIT 8";
    
    $result = $conn->query($sql);
    
    $productos = [];
    $descuento_minimo = 30;
    
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            if ($row['imagen']) {
                $row['imagen'] = base64_encode($row['imagen']);
            }
            $productos[] = $row;
        }
    }
    
    $conn->close();
    
    echo json_encode([
        'success' => true,
        'productos' => $productos,
        'descuento_minimo' => $descuento_minimo
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'productos' => []
    ]);
}
?>