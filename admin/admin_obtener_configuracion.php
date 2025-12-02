<?php
// admin/admin_obtener_configuracion.php
session_name('admin_session');
session_start();

header('Content-Type: application/json');

// Verificar sesión de admin
if (!isset($_SESSION['admin_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'No autorizado']);
    exit;
}

require_once __DIR__ . '/../conexion.php';

try {
    $database = new Database();
    $conn = $database->getConnection();
    
    if (!$conn) {
        throw new Exception('Error de conexión a la base de datos');
    }
    
    // Verificar si existe la tabla configuracion
    $check_table = $conn->query("SHOW TABLES LIKE 'configuracion'");
    
    if ($check_table->num_rows === 0) {
        // La tabla no existe, crearla
        $create_table = "CREATE TABLE IF NOT EXISTS `configuracion` (
            `id_config` int(11) NOT NULL AUTO_INCREMENT,
            `clave` varchar(100) NOT NULL,
            `valor` text NOT NULL,
            `tipo` enum('boolean','number','text','json') DEFAULT 'boolean',
            `descripcion` varchar(255) DEFAULT NULL,
            `activa` tinyint(1) DEFAULT 1,
            `fecha_modificacion` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
            PRIMARY KEY (`id_config`),
            UNIQUE KEY `clave` (`clave`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
        
        if (!$conn->query($create_table)) {
            throw new Exception('Error al crear tabla configuracion');
        }
        
        // Insertar configuraciones por defecto
        $defaults = [
            "('widget_hot_sale', '1', 'boolean', 'Mostrar widget de HOT SALE (productos con +30% descuento)')",
            "('widget_destacados', '1', 'boolean', 'Mostrar widget de Productos Destacados')",
            "('widget_nuevos', '0', 'boolean', 'Mostrar widget de Productos Nuevos')",
            "('envio_gratis_desde', '50000', 'number', 'Monto mínimo para envío gratis')"
        ];
        
        foreach ($defaults as $default) {
            $conn->query("INSERT INTO configuracion (clave, valor, tipo, descripcion) VALUES $default");
        }
    }
    
    // Obtener todas las configuraciones
    $result = $conn->query("SELECT * FROM configuracion WHERE activa = 1 ORDER BY clave");
    
    $configuraciones = [];
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $configuraciones[] = [
                'id_config' => $row['id_config'],
                'clave' => $row['clave'],
                'valor' => $row['valor'],
                'tipo' => $row['tipo'],
                'descripcion' => $row['descripcion']
            ];
        }
    }
    
    $conn->close();
    
    echo json_encode([
        'success' => true,
        'configuraciones' => $configuraciones
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>