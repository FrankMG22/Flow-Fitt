<?php
require_once 'conexion.php';

header('Content-Type: application/json');

$database = new Database();
$conn = $database->getConnection();

if (!$conn) {
    echo json_encode(['error' => 'Error de conexión a la base de datos']);
    exit;
}

// Obtener y validar parámetros
$categorias = isset($_GET['categorias']) && !empty($_GET['categorias']) ? 
    array_filter(explode(',', $_GET['categorias'])) : [];

$marcas = isset($_GET['marcas']) && !empty($_GET['marcas']) ? 
    array_filter(explode(',', $_GET['marcas'])) : [];

$ofertas = isset($_GET['ofertas']) ? $_GET['ofertas'] : null;
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$perPage = isset($_GET['perPage']) ? intval($_GET['perPage']) : 12;

// Validar paginación
$page = max(1, $page);
$perPage = max(1, min(100, $perPage)); // Máximo 100 productos por página
$offset = ($page - 1) * $perPage;

try {
    // Construir consulta base
    $sql = "SELECT SQL_CALC_FOUND_ROWS 
            p.id_productos, 
            p.nombre, 
            p.descripcion, 
            p.precio, 
            p.precio_oferta, 
            p.descuento,
            p.imagen_url,
            p.stock,
            c.nombre as categoria_nombre,
            m.nombre as marca_nombre
            FROM productos p
            LEFT JOIN categoria c ON p.categoria_id_categoria = c.id_categoria
            LEFT JOIN marca m ON p.marca_id_marca = m.id_marca
            WHERE p.activo = 1";

    $params = [];
    $types = "";

    // Aplicar filtros de categorías
    if (!empty($categorias)) {
        $placeholders = str_repeat('?,', count($categorias) - 1) . '?';
        $sql .= " AND p.categoria_id_categoria IN ($placeholders)";
        $params = array_merge($params, $categorias);
        $types .= str_repeat('i', count($categorias));
    }

    // Aplicar filtros de marcas
    if (!empty($marcas)) {
        $placeholders = str_repeat('?,', count($marcas) - 1) . '?';
        $sql .= " AND p.marca_id_marca IN ($placeholders)";
        $params = array_merge($params, $marcas);
        $types .= str_repeat('i', count($marcas));
    }

    // Aplicar filtro de ofertas
    if ($ofertas === 'con') {
        $sql .= " AND p.descuento > 0 AND p.precio_oferta IS NOT NULL";
    } elseif ($ofertas === 'sin') {
        $sql .= " AND (p.descuento = 0 OR p.descuento IS NULL OR p.precio_oferta IS NULL)";
    }

    // Orden y límites
    $sql .= " ORDER BY p.id_productos DESC LIMIT ? OFFSET ?";
    $params[] = $perPage;
    $params[] = $offset;
    $types .= 'ii';

    // Preparar y ejecutar
    $stmt = $conn->prepare($sql);
    
    if ($params) {
        $stmt->bind_param($types, ...$params);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();

    $productos = [];
    while ($row = $result->fetch_assoc()) {
        // Asegurar que los valores numéricos sean correctos
        $row['precio'] = floatval($row['precio']);
        $row['precio_oferta'] = $row['precio_oferta'] ? floatval($row['precio_oferta']) : null;
        $row['descuento'] = intval($row['descuento']);
        $row['stock'] = intval($row['stock']);
        
        $productos[] = $row;
    }

    // Obtener total de productos
    $totalResult = $conn->query("SELECT FOUND_ROWS() as total");
    $totalRow = $totalResult->fetch_assoc();
    $totalProducts = intval($totalRow['total']);
    $totalPages = ceil($totalProducts / $perPage);

    $response = [
        'success' => true,
        'productos' => $productos,
        'pagination' => [
            'currentPage' => $page,
            'totalPages' => $totalPages,
            'totalProducts' => $totalProducts,
            'perPage' => $perPage,
            'hasNextPage' => $page < $totalPages,
            'hasPrevPage' => $page > 1
        ]
    ];

} catch (Exception $e) {
    $response = [
        'success' => false,
        'error' => 'Error en la consulta: ' . $e->getMessage()
    ];
}

$conn->close();

echo json_encode($response);
?>