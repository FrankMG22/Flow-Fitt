<?php
header('Content-Type: application/json; charset=utf-8');

session_name('admin_session');
session_start();

if (!isset($_SESSION['admin_id'])) {
}
require_once __DIR__ . '/../conexion.php';

try {
    $database = new Database();
    $conn = $database->getConnection();
    
    if (!$conn) {
        throw new Exception("Error de conexión a la base de datos");
    }
    
    $id_categoria = isset($_GET['id_categoria']) ? intval($_GET['id_categoria']) : 0;
    
    if ($id_categoria <= 0) {
        echo json_encode([
            'success' => false,
            'message' => 'ID de categoría no válido'
        ]);
        exit;
    }
    
    // CORREGIDO: usar nombre_tipo en lugar de tipo
    $sql_categoria = "SELECT id_categoria, nombre, nombre_tipo FROM categoria WHERE id_categoria = ?";
    $stmt_categoria = $conn->prepare($sql_categoria);
    $stmt_categoria->bind_param("i", $id_categoria);
    $stmt_categoria->execute();
    $result_categoria = $stmt_categoria->get_result();
    
    if ($result_categoria->num_rows === 0) {
        echo json_encode([
            'success' => false,
            'message' => 'Categoría no encontrada'
        ]);
        exit;
    }
    
    $categoria = $result_categoria->fetch_assoc();
    $stmt_categoria->close();
    
    // Sistema de tallas por categoría - ACTUALIZADO con tus categorías reales
    $talles_por_tipo = [
        // Ropa - todas las categorías de prendas
        'Pantalones' => ['XS', 'S', 'M', 'L', 'XL', 'XXL', 'XXXL', '28', '30', '32', '34', '36', '38', '40'],
        'Buzos' => ['XS', 'S', 'M', 'L', 'XL', 'XXL', 'XXXL'],
        'Camperas' => ['XS', 'S', 'M', 'L', 'XL', 'XXL', 'XXXL'],
        'Camisetas' => ['XS', 'S', 'M', 'L', 'XL', 'XXL', 'XXXL'],
        'Camisetas de Fútbol' => ['XS', 'S', 'M', 'L', 'XL', 'XXL', 'XXXL'],
        
        // Zapatillas/Botines
        'Zapatillas' => ['36', '37', '38', '39', '40', '41', '42', '43', '44', '45', '46'],
        'Botines de Fútbol' => ['36', '37', '38', '39', '40', '41', '42', '43', '44', '45', '46'],

        // Por defecto para cualquier categoría de ropa
        'Ropa' => ['XS', 'S', 'M', 'L', 'XL', 'XXL', 'XXXL'],
        'Prendas' => ['XS', 'S', 'M', 'L', 'XL', 'XXL', 'XXXL'],
        
        // Accesorios
        'Accesorios' => ['Única', 'XS', 'S', 'M', 'L', 'XL'],
        
        // Por defecto (si no coincide con nada)
        'default' => ['XS', 'S', 'M', 'L', 'XL', 'XXL']
    ];
    
    // Usar nombre_tipo para determinar las tallas
    $tipo_categoria = $categoria['nombre_tipo'] ?? '';
    
    // Si el nombre_tipo está vacío, usar el nombre de la categoría
    if (empty($tipo_categoria)) {
        $tipo_categoria = $categoria['nombre'];
    }
    
    // Buscar tallas (case-sensitive primero, luego case-insensitive)
    $talles = $talles_por_tipo['default']; // Valor por defecto
    
    // Buscar coincidencia exacta primero
    if (isset($talles_por_tipo[$tipo_categoria])) {
        $talles = $talles_por_tipo[$tipo_categoria];
    } else {
        // Buscar coincidencia case-insensitive
        $tipo_categoria_lower = strtolower($tipo_categoria);
        foreach ($talles_por_tipo as $tipo => $tallas_array) {
            if (strtolower($tipo) === $tipo_categoria_lower) {
                $talles = $tallas_array;
                break;
            }
        }
        
        // Si sigue sin coincidir, determinar por palabras clave
        if ($talles === $talles_por_tipo['default']) {
            $tipo_lower = strtolower($tipo_categoria);
            
            if (strpos($tipo_lower, 'zapatilla') !== false || 
                strpos($tipo_lower, 'calzado') !== false ||
                strpos($tipo_lower, 'zapato') !== false) {
                $talles = $talles_por_tipo['Zapatillas'];
            } elseif (strpos($tipo_lower, 'accesorio') !== false) {
                $talles = $talles_por_tipo['Accesorios'];
            } elseif (strpos($tipo_lower, 'pantalon') !== false || 
                     strpos($tipo_lower, 'buzo') !== false ||
                     strpos($tipo_lower, 'campera') !== false ||
                     strpos($tipo_lower, 'camiseta') !== false ||
                     strpos($tipo_lower, 'remera') !== false) {
                $talles = $talles_por_tipo['Ropa'];
            }
        }
    }
    
    echo json_encode([
        'success' => true,
        'categoria' => $categoria['nombre'],
        'tipo' => $tipo_categoria,
        'talles' => $talles,
        'debug' => [ // Información de depuración
            'id_categoria' => $id_categoria,
            'nombre_tipo_original' => $categoria['nombre_tipo'],
            'tipo_detectado' => $tipo_categoria
        ]
    ]);
    
    $conn->close();
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error del servidor',
        'debug' => 'Exception: ' . $e->getMessage()
    ]);
}
?>