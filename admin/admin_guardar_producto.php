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
    // Obtener datos del formulario con valores por defecto
    $nombre = trim($_POST['nombre'] ?? '');
    $precio = floatval($_POST['precio'] ?? 0);
    $categoria_id = intval($_POST['categoria'] ?? 0);
    $marca_id = intval($_POST['marca'] ?? 0);
    $color = trim($_POST['color'] ?? '');
    $descuento = floatval($_POST['descuento'] ?? 0);
    $descripcion = trim($_POST['descripcion'] ?? '');
    $stock_tallas = $_POST['stock_talla'] ?? [];

    // Debug: Ver los datos recibidos
    error_log("Datos recibidos - Nombre: $nombre, Precio: $precio, Categoria: $categoria_id, Marca: $marca_id");

    // Validaciones básicas
    if (empty($nombre) || $precio <= 0 || $categoria_id <= 0 || $marca_id <= 0) {
        $error_msg = "Datos incompletos: ";
        if (empty($nombre)) $error_msg .= "Nombre vacío, ";
        if ($precio <= 0) $error_msg .= "Precio inválido, ";
        if ($categoria_id <= 0) $error_msg .= "Categoría inválida, ";
        if ($marca_id <= 0) $error_msg .= "Marca inválida";
        
        echo json_encode(['success' => false, 'message' => $error_msg]);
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

        // Insertar producto principal (usando proveedor_id_proveedor = 1 como valor por defecto)
        $proveedor_id = 1; // Valor por defecto
        
        // CORREGIDO: Solo 9 parámetros en lugar de 10
        $stmt = $conn->prepare("INSERT INTO productos (nombre, descripcion, precio, precio_oferta, descuento, color, categoria_id_categoria, marca_id_marca, proveedor_id_proveedor, activo, stock) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1, 0)");
        
        if ($stmt === false) {
            throw new Exception("Error al preparar consulta: " . $conn->error);
        }
        
        // CORREGIDO: 'ssdddssii' - 9 parámetros (eliminé un 'i' del final)
        $stmt->bind_param("ssdddssii", $nombre, $descripcion, $precio, $precio_oferta, $descuento, $color, $categoria_id, $marca_id, $proveedor_id);
        
        if (!$stmt->execute()) {
            throw new Exception("Error al insertar producto: " . $stmt->error);
        }
        
        $producto_id = $conn->insert_id;
        $stmt->close();

        // Insertar stock por talla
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
                    $stmt_talla->bind_param("isi", $producto_id, $talla_limpia, $stock_val);
                    if (!$stmt_talla->execute()) {
                        throw new Exception("Error al insertar stock para talla $talla_limpia: " . $stmt_talla->error);
                    }
                    $total_stock += $stock_val;
                    error_log("Stock insertado - Talla: $talla_limpia, Stock: $stock_val");
                }
            }
            $stmt_talla->close();
        }

        // Actualizar stock total en producto
        if ($total_stock > 0) {
            $stmt_update = $conn->prepare("UPDATE productos SET stock = ? WHERE id_productos = ?");
            $stmt_update->bind_param("ii", $total_stock, $producto_id);
            if (!$stmt_update->execute()) {
                throw new Exception("Error al actualizar stock total: " . $stmt_update->error);
            }
            $stmt_update->close();
        }

        // ⭐ MANEJO DE IMAGEN MEJORADO CON SOPORTE AVIF
        $imagen_data = null;
        $mime_type = null;

        if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['imagen'];
            
            // Validaciones
            $allowed_types = [
                'image/jpeg', 
                'image/jpg', 
                'image/png', 
                'image/gif', 
                'image/webp',
                'image/avif'  // ⭐ AGREGADO: Soporte para AVIF
            ];
            $max_size = 10 * 1024 * 1024; // 10MB
            
            if ($file['size'] > $max_size) {
                throw new Exception('Imagen muy grande. Máximo 10MB');
            }
            
            // Verificar el tipo real del archivo
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $real_mime_type = finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);
            
            if (!in_array($real_mime_type, $allowed_types)) {
                throw new Exception('Tipo de archivo no permitido: ' . $real_mime_type);
            }
            
            // OPCIÓN A: Guardar como BLOB en la BD
            $imagen_data = comprimirImagen($file['tmp_name'], $real_mime_type);
            $mime_type = 'image/jpeg'; // Siempre convertimos a JPEG
            
            // Insertar imagen en producto_imagenes
            $stmt_imagen = $conn->prepare("INSERT INTO producto_imagenes (producto_id, imagen_data, mime_type, es_principal) VALUES (?, ?, ?, 1)");
            if ($stmt_imagen) {
                $stmt_imagen->bind_param("iss", $producto_id, $imagen_data, $mime_type);
                $stmt_imagen->execute();
                $stmt_imagen->close();
            }
        }

        $conn->commit();
        
        error_log("Producto guardado exitosamente - ID: $producto_id, Stock total: $total_stock");
        echo json_encode([
            'success' => true, 
            'message' => 'Producto guardado correctamente', 
            'producto_id' => $producto_id,
            'stock_total' => $total_stock
        ]);

    } catch (Exception $e) {
        $conn->rollback();
        error_log("Error al guardar producto: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }
    
    if ($conn) {
        $conn->close();
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
}

// ⭐ FUNCIÓN COMPRIMIR IMAGEN MEJORADA CON SOPORTE AVIF
function comprimirImagen($source, $mime_type) {
    // Verificar que el archivo existe y es legible
    if (!file_exists($source) || !is_readable($source)) {
        return file_get_contents($source);
    }
    
    // Obtener el tamaño del archivo
    $file_size = filesize($source);
    if ($file_size === 0) {
        return file_get_contents($source);
    }
    
    try {
        switch ($mime_type) {
            case 'image/jpeg':
            case 'image/jpg':
                $image = @imagecreatefromjpeg($source);
                break;
            case 'image/png':
                $image = @imagecreatefrompng($source);
                if ($image) {
                    // Preservar transparencia para PNG
                    imagealphablending($image, false);
                    imagesavealpha($image, true);
                }
                break;
            case 'image/gif':
                $image = @imagecreatefromgif($source);
                break;
            case 'image/webp':
                $image = @imagecreatefromwebp($source);
                break;
            case 'image/avif':
                // ⭐ AGREGADO: Soporte para AVIF (requiere PHP 8.1+ con soporte GD para AVIF)
                if (function_exists('imagecreatefromavif')) {
                    $image = @imagecreatefromavif($source);
                } else {
                    // Si no hay soporte para AVIF, usar el archivo original
                    return file_get_contents($source);
                }
                break;
            default:
                // Si no es un tipo reconocido, devolver el archivo original
                return file_get_contents($source);
        }
        
        // Si no se pudo crear la imagen, devolver el original
        if (!$image) {
            return file_get_contents($source);
        }
        
        // Redimensionar si es muy grande
        $width = imagesx($image);
        $height = imagesy($image);
        $max_dim = 800; // Máximo 800px
        
        if ($width > $max_dim || $height > $max_dim) {
            $ratio = min($max_dim / $width, $max_dim / $height);
            $new_width = round($width * $ratio);
            $new_height = round($height * $ratio);
            
            $new_image = imagecreatetruecolor($new_width, $new_height);
            
            // Preservar transparencia para PNG
            if ($mime_type == 'image/png') {
                imagealphablending($new_image, false);
                imagesavealpha($new_image, true);
                $transparent = imagecolorallocatealpha($new_image, 0, 0, 0, 127);
                imagefill($new_image, 0, 0, $transparent);
            }
            
            imagecopyresampled($new_image, $image, 0, 0, 0, 0, 
                              $new_width, $new_height, $width, $height);
            imagedestroy($image);
            $image = $new_image;
        }
        
        // Comprimir y convertir a JPEG (excepto si necesitamos transparencia)
        ob_start();
        
        if ($mime_type == 'image/png') {
            // Para PNG, mantener formato PNG pero comprimir
            imagepng($image, null, 9); // Máxima compresión PNG
            $mime_type = 'image/png';
        } else {
            // Para otros formatos, convertir a JPEG
            imagejpeg($image, null, 80); // Calidad 80%
            $mime_type = 'image/jpeg';
        }
        
        $compressed = ob_get_clean();
        imagedestroy($image);
        
        return $compressed;
        
    } catch (Exception $e) {
        // En caso de error, devolver el archivo original
        error_log("Error al comprimir imagen: " . $e->getMessage());
        return file_get_contents($source);
    }
}
?>