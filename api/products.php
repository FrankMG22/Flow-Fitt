<?php
// api/products.php - API endpoint para productos - VERSIÓN CORREGIDA
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// CORREGIR RUTAS - usar rutas absolutas del servidor
require_once __DIR__ . '/../conexion.php';
require_once __DIR__ . '/../auth.php';

// Solo permitir GET requests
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
    
    // Obtener parámetros de filtrado
    $categoria = $_GET['categoria'] ?? '';
    $marca = $_GET['marca'] ?? '';
    $precio_min = $_GET['precio_min'] ?? '';
    $precio_max = $_GET['precio_max'] ?? '';
    $oferta = $_GET['oferta'] ?? '';
    $busqueda = $_GET['busqueda'] ?? '';
    $limit = $_GET['limit'] ?? 50;
    $offset = $_GET['offset'] ?? 0;
    
    // Construir query base - CORREGIDO: usar precio_oferta en lugar de descuento
    $sql = "SELECT 
                p.*, 
                c.nombre as categoria_nombre, 
                m.nombre as marca_nombre,
                -- Calcular descuento basado en precio y precio_oferta
                CASE 
                    WHEN p.precio_oferta > 0 AND p.precio > p.precio_oferta 
                    THEN ROUND(((p.precio - p.precio_oferta) / p.precio) * 100)
                    ELSE 0 
                END as descuento_calculado
            FROM productos p 
            LEFT JOIN categoria c ON p.categoria_id_categoria = c.id_categoria 
            LEFT JOIN marca m ON p.marca_id_marca = m.id_marca 
            WHERE p.activo = 1";
    
    $params = [];
    $types = '';
    
    // Aplicar filtros
    if (!empty($categoria) && $categoria !== 'todos') {
        $sql .= " AND c.nombre = ?";
        $params[] = $categoria;
        $types .= 's';
    }
    
    if (!empty($marca) && $marca !== 'todas') {
        $sql .= " AND m.nombre = ?";
        $params[] = $marca;
        $types .= 's';
    }
    
    if (!empty($precio_min)) {
        $sql .= " AND p.precio >= ?";
        $params[] = (float)$precio_min;
        $types .= 'd';
    }
    
    if (!empty($precio_max)) {
        $sql .= " AND p.precio <= ?";
        $params[] = (float)$precio_max;
        $types .= 'd';
    }
    
    // Filtro de ofertas CORREGIDO
    if ($oferta === 'con') {
        $sql .= " AND p.precio_oferta > 0 AND p.precio_oferta < p.precio";
    } elseif ($oferta === 'sin') {
        $sql .= " AND (p.precio_oferta = 0 OR p.precio_oferta >= p.precio OR p.precio_oferta IS NULL)";
    }
    
    if (!empty($busqueda)) {
        $sql .= " AND (p.nombre LIKE ? OR p.descripcion LIKE ? OR m.nombre LIKE ?)";
        $searchTerm = "%$busqueda%";
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $types .= 'sss';
    }
    
    $sql .= " ORDER BY p.fecha_creacion DESC LIMIT ? OFFSET ?";
    $params[] = (int)$limit;
    $params[] = (int)$offset;
    $types .= 'ii';
    
    $stmt = $conn->prepare($sql);
    
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    
    $productos = [];
    while ($row = $result->fetch_assoc()) {
        // Calcular precio final basado en precio_oferta
        $precio_final = $row['precio_oferta'] > 0 ? $row['precio_oferta'] : $row['precio'];
        $descuento_aplicado = (int)$row['descuento_calculado'];
        
        $productos[] = [
            'id' => $row['id_productos'],
            'nombre' => $row['nombre'],
            'descripcion' => $row['descripcion'],
            'precio' => (float)$row['precio'],
            'precio_oferta' => (float)$row['precio_oferta'],
            'precio_final' => round($precio_final, 2),
            'descuento' => $descuento_aplicado,
            'imagen' => $row['imagen_url'] ?: 'assets/img/no-image.png',
            'categoria' => $row['categoria_nombre'],
            'marca' => $row['marca_nombre'],
            'stock' => (int)$row['stock'],
            'talla' => $row['talla'],
            'color' => $row['color'],
            'activo' => (bool)$row['activo'],
            'fecha_creacion' => $row['fecha_creacion']
        ];
    }
    
    // Obtener conteos para filtros - CORREGIDO
    $countSql = "SELECT 
        COUNT(*) as total,
        COUNT(CASE WHEN p.precio_oferta > 0 AND p.precio > p.precio_oferta THEN 1 END) as con_oferta,
        COUNT(CASE WHEN p.precio_oferta = 0 OR p.precio_oferta >= p.precio OR p.precio_oferta IS NULL THEN 1 END) as sin_oferta
        FROM productos p 
        LEFT JOIN categoria c ON p.categoria_id_categoria = c.id_categoria 
        LEFT JOIN marca m ON p.marca_id_marca = m.id_marca 
        WHERE p.activo = 1";
    
    $countStmt = $conn->prepare($countSql);
    $countStmt->execute();
    $counts = $countStmt->get_result()->fetch_assoc();
    
    $conn->close();
    
    echo json_encode([
        'success' => true,
        'productos' => $productos,
        'pagination' => [
            'total' => $counts['total'],
            'limit' => (int)$limit,
            'offset' => (int)$offset,
            'has_more' => count($productos) == $limit
        ],
        'filters' => [
            'con_oferta' => $counts['con_oferta'],
            'sin_oferta' => $counts['sin_oferta']
        ]
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>