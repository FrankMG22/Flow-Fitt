<?php
// upload_product_image.php
require_once 'conexion.php';
require_once 'auth.php';

// Verificar que sea admin
if (!isset($_SESSION['admin']) || $_SESSION['admin'] != 1) {
    header("Location: index.php");
    exit;
}

$mensaje = '';
$error = '';
$debug = [];

// Función para comprimir y redimensionar imagen
function comprimirImagen($source, $mime_type, $quality = 75, $max_width = 1000, $max_height = 1000) {
    // Crear imagen desde el source según el tipo
    switch ($mime_type) {
        case 'image/jpeg':
        case 'image/jpg':
            $image = imagecreatefromjpeg($source);
            break;
        case 'image/png':
            $image = imagecreatefrompng($source);
            break;
        case 'image/gif':
            $image = imagecreatefromgif($source);
            break;
        case 'image/webp':
            $image = imagecreatefromwebp($source);
            break;
        default:
            return false;
    }
    
    if (!$image) return false;
    
    // Obtener dimensiones originales
    $width = imagesx($image);
    $height = imagesy($image);
    
    // Calcular nuevas dimensiones manteniendo proporción
    $ratio = min($max_width / $width, $max_height / $height);
    
    if ($ratio < 1) {
        $new_width = round($width * $ratio);
        $new_height = round($height * $ratio);
        
        // Crear nueva imagen redimensionada
        $new_image = imagecreatetruecolor($new_width, $new_height);
        
        // Preservar transparencia para PNG
        if ($mime_type == 'image/png') {
            imagealphablending($new_image, false);
            imagesavealpha($new_image, true);
        }
        
        imagecopyresampled($new_image, $image, 0, 0, 0, 0, $new_width, $new_height, $width, $height);
        imagedestroy($image);
        $image = $new_image;
    }
    
    // Convertir a JPEG con compresión
    ob_start();
    imagejpeg($image, null, $quality);
    $compressed_data = ob_get_clean();
    
    imagedestroy($image);
    
    return $compressed_data;
}

// Procesar subida de imágenes
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['imagenes']) && isset($_POST['producto_id'])) {
    $producto_id = intval($_POST['producto_id']);
    $es_principal = isset($_POST['es_principal']) ? 1 : 0;
    
    $archivos = $_FILES['imagenes'];
    $total_archivos = count($archivos['name']);
    $subidas_exitosas = 0;
    
    $debug[] = "📦 Total de archivos recibidos: $total_archivos";
    
    // Validaciones globales
    $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
    $max_size = 10 * 1024 * 1024; // 10MB
    
    $database = new Database();
    $conn = $database->getConnection();
    
    if ($conn) {
        // Verificar límite de MySQL
        $result = $conn->query("SHOW VARIABLES LIKE 'max_allowed_packet'");
        if ($result) {
            $row = $result->fetch_assoc();
            $max_packet = $row['Value'];
            $debug[] = "📦 Max allowed packet MySQL: " . round($max_packet / 1024 / 1024, 2) . " MB";
        }
        
        // Configurar timeouts
        $conn->query("SET SESSION wait_timeout = 300");
        $conn->query("SET SESSION interactive_timeout = 300");
        
        // Procesar cada archivo
        for ($i = 0; $i < $total_archivos; $i++) {
            $file_name = $archivos['name'][$i];
            $file_tmp = $archivos['tmp_name'][$i];
            $file_size = $archivos['size'][$i];
            $file_error = $archivos['error'][$i];
            $file_type = $archivos['type'][$i];
            
            // Saltar archivos vacíos
            if (empty($file_name) || $file_error === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            
            $debug[] = "---";
            $debug[] = "📁 Procesando: $file_name";
            $debug[] = "📊 Tamaño: " . round($file_size / 1024 / 1024, 2) . " MB";
            
            if ($file_error === UPLOAD_ERR_OK) {
                if ($file_size <= $max_size) {
                    if (in_array($file_type, $allowed_types)) {
                        
                        // Comprimir imagen
                        $debug[] = "🔄 Comprimiendo...";
                        $imagen_data = comprimirImagen($file_tmp, $file_type, 75, 1000, 1000);
                        
                        if ($imagen_data === false) {
                            $imagen_data = file_get_contents($file_tmp);
                            $debug[] = "⚠️ Sin comprimir";
                        } else {
                            $tamano_comprimido = strlen($imagen_data);
                            $debug[] = "✅ Comprimida: " . round($tamano_comprimido / 1024 / 1024, 2) . " MB";
                            
                            // Comprimir más si es necesario
                            if ($tamano_comprimido > 800000) {
                                $debug[] = "🔄 Comprimiendo más...";
                                $imagen_data = comprimirImagen($file_tmp, $file_type, 60, 800, 800);
                                $debug[] = "✅ Nueva compresión: " . round(strlen($imagen_data) / 1024 / 1024, 2) . " MB";
                            }
                        }
                        
                        $mime_type = 'image/jpeg';
                        
                        // Verificar si es la primera imagen, hacerla principal
                        $es_principal_actual = $es_principal;
                        if ($i == 0 && $es_principal) {
                            $stmt = $conn->prepare("UPDATE producto_imagenes SET es_principal = 0 WHERE producto_id = ?");
                            $stmt->bind_param("i", $producto_id);
                            $stmt->execute();
                            $stmt->close();
                            $es_principal_actual = 1;
                        } else {
                            $es_principal_actual = 0;
                        }
                        
                        try {
                            // Insertar imagen
                            $stmt = $conn->prepare("INSERT INTO producto_imagenes (producto_id, imagen_data, mime_type, es_principal) VALUES (?, ?, ?, ?)");
                            
                            if (!$stmt) {
                                throw new Exception("Error al preparar: " . $conn->error);
                            }
                            
                            $stmt->bind_param("issi", $producto_id, $imagen_data, $mime_type, $es_principal_actual);
                            
                            if ($stmt->execute()) {
                                $id_insertado = $conn->insert_id;
                                $debug[] = "✅ Guardada con ID: $id_insertado";
                                $subidas_exitosas++;
                            } else {
                                throw new Exception($stmt->error);
                            }
                            
                            $stmt->close();
                            
                        } catch (Exception $e) {
                            $debug[] = "❌ Error: " . $e->getMessage();
                            
                            if (strpos($e->getMessage(), 'MySQL server has gone away') !== false) {
                                $debug[] = "💡 Solución: Aumenta max_allowed_packet en my.ini";
                            }
                        }
                        
                    } else {
                        $debug[] = "❌ Tipo no permitido: $file_type";
                    }
                } else {
                    $debug[] = "❌ Archivo muy grande";
                }
            } else {
                $debug[] = "❌ Error de upload: $file_error";
            }
        }
        
        $conn->close();
        
        if ($subidas_exitosas > 0) {
            $mensaje = "✅ Se subieron $subidas_exitosas imagen(es) correctamente";
            // IMPORTANTE: Redirigir para evitar resubmit
            header("Location: " . $_SERVER['PHP_SELF'] . "?success=" . $subidas_exitosas);
            exit;
        } else {
            $error = "❌ No se pudo subir ninguna imagen";
        }
        
    } else {
        $error = "❌ Error de conexión a BD";
    }
}

// Mostrar mensaje de éxito si viene de redirect
if (isset($_GET['success'])) {
    $mensaje = "✅ Se subieron " . intval($_GET['success']) . " imagen(es) correctamente";
}

// Obtener lista de productos
$database = new Database();
$conn = $database->getConnection();
$productos = [];

if ($conn) {
    $result = $conn->query("SELECT id_productos, nombre FROM productos WHERE activo = 1 ORDER BY nombre");
    while ($row = $result->fetch_assoc()) {
        $productos[] = $row;
    }
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Subir Imágenes de Producto</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: Arial, sans-serif;
            background: #f5f5f5;
            padding: 20px;
        }
        
        .container {
            max-width: 900px;
            margin: 0 auto;
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        h1 {
            margin-bottom: 30px;
            color: #333;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #333;
        }
        
        select, input[type="file"] {
            width: 100%;
            padding: 12px;
            border: 2px solid #ddd;
            border-radius: 8px;
            font-size: 16px;
        }
        
        input[type="file"] {
            cursor: pointer;
        }
        
        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-top: 15px;
        }
        
        .checkbox-group input[type="checkbox"] {
            width: 20px;
            height: 20px;
            cursor: pointer;
        }
        
        .preview-container {
            margin-top: 20px;
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            gap: 15px;
        }
        
        .preview-item {
            position: relative;
            border: 2px dashed #ddd;
            border-radius: 8px;
            padding: 10px;
            background: #fafafa;
            text-align: center;
        }
        
        .preview-item img {
            max-width: 100%;
            max-height: 150px;
            border-radius: 8px;
        }
        
        .preview-item .filename {
            font-size: 11px;
            color: #666;
            margin-top: 5px;
            word-break: break-all;
        }
        
        .preview-empty {
            grid-column: 1 / -1;
            padding: 40px;
            text-align: center;
            color: #999;
            border: 2px dashed #ddd;
            border-radius: 8px;
            background: #fafafa;
        }
        
        button {
            width: 100%;
            padding: 15px;
            background: #000;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s;
            margin-top: 20px;
        }
        
        button:hover {
            background: #333;
            transform: translateY(-2px);
        }
        
        button:disabled {
            background: #ccc;
            cursor: not-allowed;
            transform: none;
        }
        
        .mensaje {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            animation: slideIn 0.3s ease;
        }
        
        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .mensaje.exito {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .mensaje.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .debug {
            background: #fff3cd;
            border: 1px solid #ffc107;
            padding: 15px;
            border-radius: 8px;
            margin-top: 20px;
            font-size: 14px;
            max-height: 400px;
            overflow-y: auto;
        }
        
        .debug h3 {
            margin-bottom: 10px;
            color: #856404;
        }
        
        .debug-item {
            padding: 5px 0;
            color: #856404;
            font-family: monospace;
        }
        
        .volver {
            display: inline-block;
            margin-top: 20px;
            color: #666;
            text-decoration: none;
            padding: 10px 20px;
            border: 1px solid #ddd;
            border-radius: 8px;
            transition: all 0.3s;
        }
        
        .volver:hover {
            color: #000;
            border-color: #000;
        }
        
        .info-box {
            background: #e7f3ff;
            border: 1px solid #b3d9ff;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        .info-box ul {
            margin: 10px 0 0 20px;
        }
        
        .info-box li {
            margin: 5px 0;
        }
        
        .file-count {
            margin-top: 10px;
            font-size: 14px;
            color: #666;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>📸 Subir Imágenes de Producto</h1>
        
        <div class="info-box">
            <strong>ℹ️ Información:</strong>
            <ul>
                <li><strong>MULTI-UPLOAD:</strong> Puedes seleccionar múltiples imágenes a la vez</li>
                <li>Tamaño máximo por imagen: 10MB</li>
                <li>Compresión automática a menos de 800KB</li>
                <li>Formatos: JPG, PNG, GIF, WebP</li>
                <li>La primera imagen será la principal (si marcas la opción)</li>
            </ul>
        </div>
        
        <?php if ($mensaje): ?>
        <div class="mensaje exito"><?php echo $mensaje; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
        <div class="mensaje error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <form method="POST" enctype="multipart/form-data" id="uploadForm">
            <div class="form-group">
                <label>Producto:</label>
                <select name="producto_id" required>
                    <option value="">Seleccionar producto...</option>
                    <?php foreach ($productos as $prod): ?>
                    <option value="<?php echo $prod['id_productos']; ?>">
                        <?php echo htmlspecialchars($prod['nombre']); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label>Imágenes del producto (selecciona múltiples):</label>
                <input type="file" name="imagenes[]" accept="image/*" multiple required id="fileInput">
                <div class="file-count" id="fileCount">No hay archivos seleccionados</div>
                
                <div class="preview-container" id="previewContainer">
                    <div class="preview-empty">Vista previa de las imágenes aparecerá aquí</div>
                </div>
            </div>
            
            <div class="checkbox-group">
                <input type="checkbox" name="es_principal" id="es_principal" checked>
                <label for="es_principal" style="margin: 0;">Marcar la primera imagen como principal</label>
            </div>
            
            <button type="submit" id="submitBtn" disabled>📤 Subir Imagen(es)</button>
        </form>
        
        <?php if (!empty($debug)): ?>
        <div class="debug">
            <h3>🔍 Log de procesamiento:</h3>
            <?php foreach ($debug as $item): ?>
            <div class="debug-item"><?php echo htmlspecialchars($item); ?></div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
        
        <a href="admin_productos.php" class="volver">← Volver a productos</a>
    </div>
    
    <script>
        // Vista previa de múltiples imágenes
        document.getElementById('fileInput').addEventListener('change', function(e) {
            const files = e.target.files;
            const previewContainer = document.getElementById('previewContainer');
            const fileCount = document.getElementById('fileCount');
            const submitBtn = document.getElementById('submitBtn');
            
            previewContainer.innerHTML = '';
            
            if (files.length === 0) {
                previewContainer.innerHTML = '<div class="preview-empty">Vista previa de las imágenes aparecerá aquí</div>';
                fileCount.textContent = 'No hay archivos seleccionados';
                submitBtn.disabled = true;
                return;
            }
            
            fileCount.textContent = `${files.length} archivo(s) seleccionado(s)`;
            submitBtn.disabled = false;
            
            // Crear vista previa para cada archivo
            Array.from(files).forEach((file, index) => {
                const sizeMB = file.size / 1024 / 1024;
                
                if (sizeMB > 10) {
                    const errorDiv = document.createElement('div');
                    errorDiv.className = 'preview-item';
                    errorDiv.style.borderColor = '#e74c3c';
                    errorDiv.innerHTML = `
                        <div style="color: #e74c3c; padding: 20px;">
                            ❌ Muy grande<br>
                            <small>${file.name.substring(0, 20)}...</small><br>
                            <small>${sizeMB.toFixed(2)} MB</small>
                        </div>
                    `;
                    previewContainer.appendChild(errorDiv);
                    submitBtn.disabled = true;
                    return;
                }
                
                const reader = new FileReader();
                reader.onload = function(e) {
                    const previewItem = document.createElement('div');
                    previewItem.className = 'preview-item';
                    previewItem.innerHTML = `
                        <img src="${e.target.result}" alt="Preview ${index + 1}">
                        <div class="filename">${file.name}</div>
                    `;
                    
                    // Marcar la primera como principal
                    if (index === 0 && document.getElementById('es_principal').checked) {
                        previewItem.style.borderColor = '#28a745';
                        previewItem.style.borderWidth = '3px';
                        const badge = document.createElement('div');
                        badge.style.cssText = 'position: absolute; top: 5px; right: 5px; background: #28a745; color: white; padding: 3px 8px; border-radius: 5px; font-size: 10px; font-weight: bold;';
                        badge.textContent = 'PRINCIPAL';
                        previewItem.style.position = 'relative';
                        previewItem.appendChild(badge);
                    }
                    
                    previewContainer.appendChild(previewItem);
                };
                reader.readAsDataURL(file);
            });
        });
        
        // Mostrar progreso al enviar
        document.getElementById('uploadForm').addEventListener('submit', function() {
            const btn = document.getElementById('submitBtn');
            btn.disabled = true;
            btn.textContent = '⏳ Subiendo y comprimiendo imágenes...';
        });
    </script>
</body>
</html>