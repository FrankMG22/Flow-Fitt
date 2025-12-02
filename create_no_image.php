<?php
// create_no_image.php - Ejecutar UNA VEZ para crear la imagen por defecto

// Verificar/crear directorio
$dir = 'assets/img';
if (!is_dir($dir)) {
    mkdir($dir, 0755, true);
}

// Crear imagen
$width = 400;
$height = 500;
$img = imagecreatetruecolor($width, $height);

// Colores
$bg = imagecolorallocate($img, 245, 245, 245);
$border = imagecolorallocate($img, 220, 220, 220);
$rect_fill = imagecolorallocate($img, 230, 230, 230);
$text_color = imagecolorallocate($img, 150, 150, 150);

// Fondo
imagefilledrectangle($img, 0, 0, $width, $height, $bg);

// Rectángulo central (simulando marco de imagen)
$margin = 80;
imagefilledrectangle($img, $margin, $margin, $width - $margin, $height - $margin, $rect_fill);
imagerectangle($img, $margin, $margin, $width - $margin, $height - $margin, $border);

// Círculo (simulando icono de imagen)
$center_x = $width / 2;
$center_y = $height / 2 - 30;
$radius = 40;
imagefilledellipse($img, $center_x, $center_y, $radius * 2, $radius * 2, $border);

// Triángulo (simulando montaña en icono de imagen)
$triangle = [
    $center_x - 30, $center_y + 50,  // punto izquierdo
    $center_x + 30, $center_y + 50,  // punto derecho
    $center_x, $center_y + 10        // punto superior
];
imagefilledpolygon($img, $triangle, $border);

// Texto "Sin imagen"
$font = 5; // Fuente grande incorporada
$text = "SIN IMAGEN";
$text_width = imagefontwidth($font) * strlen($text);
$text_x = ($width - $text_width) / 2;
$text_y = $height - 100;
imagestring($img, $font, $text_x, $text_y, $text, $text_color);

// Texto adicional
$text2 = "Producto sin fotografia";
$text2_width = imagefontwidth(3) * strlen($text2);
$text2_x = ($width - $text2_width) / 2;
$text2_y = $text_y + 30;
imagestring($img, 3, $text2_x, $text2_y, $text2, $text_color);

// Guardar como PNG
$filename = $dir . '/no-image.png';
if (imagepng($img, $filename, 6)) {
    echo "✅ Imagen creada exitosamente: $filename<br>";
    echo "<img src='$filename' style='border: 2px solid #333; margin-top: 20px;'><br>";
    echo "<a href='index.php'>Ir al inicio</a>";
} else {
    echo "❌ Error al crear la imagen";
}

imagedestroy($img);
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Crear imagen por defecto</title>
    <style>
        body { font-family: Arial; padding: 20px; }
        a { display: inline-block; margin-top: 20px; padding: 10px 20px; background: #333; color: white; text-decoration: none; border-radius: 5px; }
    </style>
</head>
<body>
    <h2>Crear imagen por defecto (no-image.png)</h2>
</body>
</html>