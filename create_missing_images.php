<?php
// create_missing_images.php - Crear placeholders para imágenes faltantes
require_once 'conexion.php';

$database = new Database();
$conn = $database->getConnection();

if (!$conn) {
    die("Error de conexión");
}

echo "<h2>Creando imágenes faltantes</h2>";
echo "<style>body { font-family: Arial; margin: 20px; } .ok { color: green; } .error { color: red; }</style>";

// Obtener productos con imagen_url pero sin archivo físico
$sql = "SELECT id_productos, nombre, imagen_url FROM productos WHERE imagen_url IS NOT NULL AND imagen_url != ''";
$result = $conn->query($sql);

$creadas = 0;
$errores = 0;
$ya_existen = 0;

while ($row = $result->fetch_assoc()) {
    $imagen_url = $row['imagen_url'];
    $id = $row['id_productos'];
    $nombre = $row['nombre'];
    
    if (file_exists($imagen_url)) {
        echo "<p class='ok'>✅ Ya existe: {$imagen_url}</p>";
        $ya_existen++;
        continue;
    }
    
    // Crear el directorio si no existe
    $dir = dirname($imagen_url);
    if (!is_dir($dir)) {
        if (!mkdir($dir, 0755, true)) {
            echo "<p class='error'>❌ No se pudo crear directorio: {$dir}</p>";
            $errores++;
            continue;
        }
    }
    
    // Crear imagen placeholder
    $width = 400;
    $height = 500;
    $img = imagecreatetruecolor($width, $height);
    
    // Colores
    $bg = imagecolorallocate($img, 245, 245, 245);
    $border = imagecolorallocate($img, 200, 200, 200);
    $text = imagecolorallocate($img, 100, 100, 100);
    
    // Fondo
    imagefilledrectangle($img, 0, 0, $width, $height, $bg);
    
    // Borde
    imagerectangle($img, 0, 0, $width - 1, $height - 1, $border);
    
    // Texto
    $font_size = 5;
    $text_producto = "Producto #{$id}";
    $text_nombre = substr($nombre, 0, 30);
    
    imagestring($img, $font_size, ($width - imagefontwidth($font_size) * strlen($text_producto)) / 2, 
                $height / 2 - 20, $text_producto, $text);
    imagestring($img, $font_size, ($width - imagefontwidth($font_size) * strlen($text_nombre)) / 2, 
                $height / 2 + 10, $text_nombre, $text);
    
    // Guardar imagen
    $extension = pathinfo($imagen_url, PATHINFO_EXTENSION);
    $success = false;
    
    switch (strtolower($extension)) {
        case 'jpg':
        case 'jpeg':
            $success = imagejpeg($img, $imagen_url, 85);
            break;
        case 'png':
            $success = imagepng($img, $imagen_url, 6);
            break;
        case 'gif':
            $success = imagegif($img, $imagen_url);
            break;
        default:
            // Por defecto guardar como PNG
            $success = imagepng($img, $imagen_url, 6);
    }
    
    imagedestroy($img);
    
    if ($success) {
        echo "<p class='ok'>✅ Creada: {$imagen_url}</p>";
        $creadas++;
    } else {
        echo "<p class='error'>❌ Error al crear: {$imagen_url}</p>";
        $errores++;
    }
}

echo "<hr>";
echo "<h3>Resumen:</h3>";
echo "<ul>";
echo "<li>Imágenes ya existentes: {$ya_existen}</li>";
echo "<li class='ok'>Imágenes creadas: {$creadas}</li>";
echo "<li class='error'>Errores: {$errores}</li>";
echo "</ul>";

echo "<p><a href='index.php'>Ir al inicio</a> | <a href='debug_images.php'>Ver diagnóstico</a></p>";
echo "<p><strong>NOTA:</strong> Estas son imágenes de placeholder. Reemplázalas con las imágenes reales de tus productos.</p>";

$conn->close();
?>