<?php
require_once __DIR__ . '/../includes/session-config.php';
require_once __DIR__ . '/../includes/database.php';

header('Content-Type: application/json');

try {
    $db = Database::getConnection();
    
    // Obtener categorías activas
    $stmt_categorias = $db->prepare("
        SELECT id_categoria, nombre, nombre_tipo 
        FROM categoria 
        WHERE activa = 1 
        ORDER BY nombre
    ");
    $stmt_categorias->execute();
    $categorias = $stmt_categorias->get_result()->fetch_all(MYSQLI_ASSOC);
    
    // Obtener marcas activas
    $stmt_marcas = $db->prepare("
        SELECT id_marca, nombre 
        FROM marca 
        WHERE activa = 1 
        ORDER BY nombre
    ");
    $stmt_marcas->execute();
    $marcas = $stmt_marcas->get_result()->fetch_all(MYSQLI_ASSOC);
    
    // Obtener conteo de productos por categoría
    $stmt_cat_count = $db->prepare("
        SELECT c.id_categoria, COUNT(p.id_producto) as count
        FROM categoria c
        LEFT JOIN productos p ON c.id_categoria = p.id_categoria AND p.activo = 1
        WHERE c.activa = 1
        GROUP BY c.id_categoria
    ");
    $stmt_cat_count->execute();
    $categorias_count = $stmt_cat_count->get_result()->fetch_all(MYSQLI_ASSOC);
    
    // Obtener conteo de productos por marca
    $stmt_marca_count = $db->prepare("
        SELECT m.id_marca, COUNT(p.id_producto) as count
        FROM marca m
        LEFT JOIN productos p ON m.id_marca = p.id_marca AND p.activo = 1
        WHERE m.activa = 1
        GROUP BY m.id_marca
    ");
    $stmt_marca_count->execute();
    $marcas_count = $stmt_marca_count->get_result()->fetch_all(MYSQLI_ASSOC);
    
    // Combinar datos
    $categorias_con_count = [];
    foreach ($categorias as $categoria) {
        $count = 0;
        foreach ($categorias_count as $cat_count) {
            if ($cat_count['id_categoria'] == $categoria['id_categoria']) {
                $count = $cat_count['count'];
                break;
            }
        }
        $categorias_con_count[] = [
            'id' => $categoria['id_categoria'],
            'nombre' => $categoria['nombre'],
            'tipo' => $categoria['nombre_tipo'],
            'count' => $count
        ];
    }
    
    $marcas_con_count = [];
    foreach ($marcas as $marca) {
        $count = 0;
        foreach ($marcas_count as $marca_count) {
            if ($marca_count['id_marca'] == $marca['id_marca']) {
                $count = $marca_count['count'];
                break;
            }
        }
        $marcas_con_count[] = [
            'id' => $marca['id_marca'],
            'nombre' => $marca['nombre'],
            'count' => $count
        ];
    }
    
    echo json_encode([
        'success' => true,
        'categorias' => $categorias_con_count,
        'marcas' => $marcas_con_count
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => 'Error al cargar filtros: ' . $e->getMessage()
    ]);
}
?>