<?php
// api/obtener_productos.php
error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');

require_once '../conexion.php';

try {
    $database = new Database();
    $conn = $database->getConnection();
    
    if (!$conn) {
        throw new Exception('Error de conexión a la base de datos');
    }
    
    // Construir la consulta SQL base - CORREGIDA (sin campo descuento)
    $sql = "SELECT 
                p.id_productos,
                p.nombre,
                p.descripcion,
                p.precio,
                p.precio_oferta,
                p.imagen_url,
                p.stock,
                p.talla,
                p.color,
                p.activo,
                m.nombre as marca_nombre,
                c.nombre as categoria_nombre
            FROM productos p
            LEFT JOIN marca m ON p.marca_id_marca = m.id_marca
            LEFT JOIN categoria c ON p.categoria_id_categoria = c.id_categoria
            WHERE p.activo = 1";
    
    $params = [];
    $types = "";
    
    // Filtro por categorías
    if (isset($_GET['categorias']) && !empty($_GET['categorias'])) {
        $categorias = explode(',', $_GET['categorias']);
        $placeholders = implode(',', array_fill(0, count($categorias), '?'));
        $sql .= " AND p.categoria_id_categoria IN ($placeholders)";
        foreach ($categorias as $cat) {
            $params[] = intval($cat);
            $types .= "i";
        }
    }
    
    // Filtro por marcas
    if (isset($_GET['marcas']) && !empty($_GET['marcas'])) {
        $marcas = explode(',', $_GET['marcas']);
        $placeholders = implode(',', array_fill(0, count($marcas), '?'));
        $sql .= " AND p.marca_id_marca IN ($placeholders)";
        foreach ($marcas as $marca) {
            $params[] = intval($marca);
            $types .= "i";
        }
    }
    
    // Filtro por ofertas - CORREGIDO
    if (isset($_GET['ofertas'])) {
        if ($_GET['ofertas'] === 'con') {
            $sql .= " AND p.precio_oferta > 0 AND p.precio_oferta < p.precio";
        } elseif ($_GET['ofertas'] === 'sin') {
            $sql .= " AND (p.precio_oferta = 0 OR p.precio_oferta >= p.precio OR p.precio_oferta IS NULL)";
        }
    }
    
    // Ordenar resultados
    $sql .= " ORDER BY p.id_productos DESC";
    
    // Preparar y ejecutar la consulta
    $stmt = $conn->prepare($sql);
    
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    
    $productos = [];
    while ($row = $result->fetch_assoc()) {
        // Determinar la URL de la imagen
        $imagen_url = 'assets/img/no-image.png';
        
        if (!empty($row['imagen_url'])) {
            $imagen_url = $row['imagen_url'];
        }
        
        // Calcular descuento basado en precio y precio_oferta
        $precio = (float)$row['precio'];
        $precio_oferta = (float)($row['precio_oferta'] ?? 0);
        $descuento_calculado = 0;
        
        if ($precio_oferta > 0 && $precio > $precio_oferta) {
            $descuento_calculado = round((($precio - $precio_oferta) / $precio) * 100);
        }
        
        $productos[] = [
            'id_productos' => (int)$row['id_productos'],
            'nombre' => $row['nombre'],
            'descripcion' => $row['descripcion'],
            'precio' => $precio,
            'precio_oferta' => $precio_oferta,
            'descuento' => $descuento_calculado, // Calculado, no de la base de datos
            'imagen_url' => $imagen_url,
            'stock' => (int)$row['stock'],
            'talla' => $row['talla'],
            'color' => $row['color'],
            'marca_nombre' => $row['marca_nombre'] ?: 'Sin marca',
            'categoria_nombre' => $row['categoria_nombre'] ?: 'Sin categoría'
        ];
    }
    
    $stmt->close();
    $conn->close();
    
    // Devolver respuesta JSON
    echo json_encode($productos);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'error' => true,
        'message' => $e->getMessage()
    ]);
}
?>