<?php
// Iniciar sesión específica para admin
session_name('admin_session');
session_start();
require_once 'conexion.php';

// Verificar sesión de ADMIN con nombre específico
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit;
}

// Timeout de sesión (30 minutos)
if (isset($_SESSION['admin_login_time']) && (time() - $_SESSION['admin_login_time']) > 1800) {
    session_unset();
    session_destroy();
    header("Location: admin_login.php?timeout=1");
    exit;
}

// ✅ SOLUCIÓN: Procesar subida de imagen CON PROTECCIÓN ANTI-RESUBMIT
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['imagen']) && isset($_POST['producto_id'])) {
    
    // Generar hash único del POST para evitar duplicados
    $post_hash = md5(serialize($_POST) . $_FILES['imagen']['name'] . $_FILES['imagen']['size']);
    
    // Verificar si ya se procesó este POST
    if (isset($_SESSION['last_upload_hash']) && $_SESSION['last_upload_hash'] === $post_hash) {
        header("Location: admin_dashboard.php?already_uploaded=1");
        exit;
    }
    
    $producto_id = intval($_POST['producto_id']);
    $es_principal = isset($_POST['es_principal']) ? 1 : 0;
    $file = $_FILES['imagen'];
    
    // Validaciones
    $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
    $max_size = 10 * 1024 * 1024; // 10MB
    
    if ($file['error'] === UPLOAD_ERR_OK) {
        if ($file['size'] <= $max_size) {
            if (in_array($file['type'], $allowed_types)) {
                
                // Comprimir imagen antes de guardar
                $imagen_data = comprimirImagenSimple($file['tmp_name'], $file['type']);
                $mime_type = 'image/jpeg';
                
                $database = new Database();
                $conn = $database->getConnection();
                
                if ($conn) {
                    try {
                        // Si es principal, desmarcar otras imágenes principales
                        if ($es_principal) {
                            $stmt = $conn->prepare("UPDATE producto_imagenes SET es_principal = 0 WHERE producto_id = ?");
                            $stmt->bind_param("i", $producto_id);
                            $stmt->execute();
                            $stmt->close();
                        }
                        
                        // Insertar nueva imagen
                        $stmt = $conn->prepare("INSERT INTO producto_imagenes (producto_id, imagen_data, mime_type, es_principal) VALUES (?, ?, ?, ?)");
                        $stmt->bind_param("issi", $producto_id, $imagen_data, $mime_type, $es_principal);
                        
                        if ($stmt->execute()) {
                            $_SESSION['last_upload_hash'] = $post_hash;
                            $stmt->close();
                            $conn->close();
                            header("Location: admin_dashboard.php?upload_success=1");
                            exit;
                        } else {
                            throw new Exception($conn->error);
                        }
                        
                    } catch (Exception $e) {
                        $error = "Error al guardar: " . $e->getMessage();
                    }
                    
                    $conn->close();
                }
            } else {
                $error = "Tipo de archivo no permitido";
            }
        } else {
            $error = "Archivo muy grande. Máximo 10MB";
        }
    } else {
        $error = "Error al subir archivo";
    }
    
    if (isset($error)) {
        header("Location: admin_dashboard.php?upload_error=" . urlencode($error));
        exit;
    }
}

// Función simple de compresión
function comprimirImagenSimple($source, $mime_type) {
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
            return file_get_contents($source);
    }
    
    if (!$image) return file_get_contents($source);
    
    $width = imagesx($image);
    $height = imagesy($image);
    
    $max_dim = 1000;
    if ($width > $max_dim || $height > $max_dim) {
        $ratio = min($max_dim / $width, $max_dim / $height);
        $new_width = round($width * $ratio);
        $new_height = round($height * $ratio);
        
        $new_image = imagecreatetruecolor($new_width, $new_height);
        imagecopyresampled($new_image, $image, 0, 0, 0, 0, $new_width, $new_height, $width, $height);
        imagedestroy($image);
        $image = $new_image;
    }
    
    ob_start();
    imagejpeg($image, null, 75);
    $compressed = ob_get_clean();
    imagedestroy($image);
    
    return $compressed;
}

// Mensajes según parámetros GET
$mensaje = '';
$error = '';

if (isset($_GET['upload_success'])) {
    $mensaje = "✅ Imagen subida correctamente";
}
if (isset($_GET['already_uploaded'])) {
    $mensaje = "ℹ️ Esta imagen ya fue subida";
}
if (isset($_GET['upload_error'])) {
    $error = "❌ " . htmlspecialchars($_GET['upload_error']);
}

// Obtener lista de productos para el select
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

$_SESSION['admin_login_time'] = time();
?>
<link rel="icon" type="image/x-icon" href="assets/img/logo_admin.png">
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FlowFitt - Dashboard Admin</title>
    <link rel="stylesheet" href="css/admin_dashboard.css">
    <link rel="stylesheet" href="assets/fontawesome/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <button class="menu-toggle" onclick="toggleSidebar()">☰</button>
    
    <div class="dashboard-container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="logo">
                <h1>
                    <span class="flow-text">FLOW</span>
                    <span class="fitt-text">FITT</span>
                </h1>
                <p>Panel de Administración</p>
                <p style="font-size: 0.8rem; color: #666666ff; margin-top: 0.5rem;">
                    Usuario: <?php echo htmlspecialchars($_SESSION['admin_username']); ?>
                </p>
                <a href="admin_logout.php">
                    Cerrar Sesión
                </a>
            </div>
            <nav>
                <div class="nav-item active" onclick="showSection('dashboard')">
                    <span class="nav-icon"><i class="fa fa-bar-chart" aria-hidden="true"></i></span>
                    <span>Dashboard</span>
                </div>
                <div class="nav-item" onclick="showSection('productos')">
                    <span class="nav-icon"><i class="fa fa-database" aria-hidden="true"></i></span>
                    <span>Productos</span>
                </div>
                <div class="nav-item" onclick="showSection('categorias')">
                    <span class="nav-icon"><i class="fa fa-ticket" aria-hidden="true"></i></span>
                    <span>Categorías</span>
                </div>
                <div class="nav-item" onclick="showSection('marcas')">
                    <span class="nav-icon"><i class="fa fa-ticket" aria-hidden="true"></i></span>
                    <span>Marcas</span>
                </div>
                <div class="nav-item" onclick="showSection('pedidos')">
                    <span class="nav-icon"><i class="fa fa-cubes" aria-hidden="true"></i></span>
                    <span>Pedidos</span>
                </div>
                <div class="nav-item" onclick="showSection('usuarios')">
                    <span class="nav-icon"><i class="fa fa-users" aria-hidden="true"></i></span>
                    <span>Usuarios</span>
                </div>
            </nav>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <!-- Dashboard Section -->
            <div id="dashboard" class="content-section active">
                <div class="content-header">
                    <h2>PANEL PRINCIPAL</h2>
                    <p>Resumen general de FlowFitt</p>
                </div>

                <!-- Stats Cards -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-number" id="total-productos">0</div>
                        <div class="stat-label">Productos Totales</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number" id="total-pedidos">0</div>
                        <div class="stat-label">Pedidos Totales</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number" id="total-usuarios">0</div>
                        <div class="stat-label">Usuarios Registrados</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number" id="ventas-mes">$0</div>
                        <div class="stat-label">Ventas del Mes</div>
                    </div>
                </div>

                <!-- Sección de Gráficos -->
                <section class="charts-section">
                    <div class="chart-container">
                        <h2><i class="fas fa-chart-line"></i> Ventas Mensuales</h2>
                        <canvas id="salesLineChart"></canvas>
                    </div>
                    <div class="chart-container">
                        <h2><i class="fas fa-chart-bar"></i> Productos por Categoría</h2>
                        <canvas id="categoryBarChart"></canvas>
                    </div>
                </section>

                <!-- Sección de Listas -->
                <section class="lists-section">
                    <div class="list-container">
                        <h2><i class="fas fa-shopping-cart"></i> Pedidos Recientes</h2>
                        <table>
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Cliente</th>
                                    <th>Estado</th>
                                    <th>Total</th>
                                </tr>
                            </thead>
                            <tbody id="recent-orders-table">
                                <tr>
                                    <td colspan="4" style="text-align: center; color: #666;">No hay pedidos recientes</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    
                    <div class="list-container">
                        <h2><i class="fas fa-star"></i> Productos Más Vendidos</h2>
                        <ul class="top-products" id="top-products-list">
                            <li style="text-align: center; color: #666; padding: 20px;">
                                Cargando productos...
                            </li>
                        </ul>
                    </div>
                </section>

                <!-- Acciones Rápidas -->
                <div class="form-container">
                    <h3>Acciones Rápidas</h3>
                    <div style="display: flex; gap: 1rem; flex-wrap: wrap; margin-top: 1rem;">
                        <button class="btn btn-primary" onclick="showSection('productos')">
                            <i class="fas fa-plus"></i> Agregar Producto
                        </button>
                        <button class="btn btn-success" onclick="showSection('pedidos')">
                            <i class="fas fa-eye"></i> Ver Pedidos
                        </button>
                        <button class="btn btn-info" onclick="actualizarDashboardCompleto()">
                            <i class="fas fa-sync"></i> Actualizar Dashboard
                        </button>
                    </div>
                </div>
            </div>

            <!-- Productos sección -->
            <div id="productos" class="content-section">
                <div class="content-header">
                    <h2>GESTIÓN DE PRODUCTOS</h2>
                    <p>Agregar, editar y administrar productos</p>
                </div>

                <div class="form-container">
                    <h3>Agregar Nuevo Producto</h3>
                    <form id="producto-form" onsubmit="agregarProducto(event)">
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="nombre">Nombre del Producto</label>
                                <input type="text" id="nombre" name="nombre" required>
                            </div>
                            <div class="form-group">
                                <label for="precio">Precio ($)</label>
                                <input type="number" id="precio" name="precio" step="0.01" required>
                            </div>
                            <div class="form-group">
                                <label for="categoria">Categoría</label>
                                <select id="categoria" name="categoria" required>
                                    <option value="">Seleccionar categoría</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="marca">Marca</label>
                                <select id="marca" name="marca" required>
                                    <option value="">Seleccionar marca</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="talla">Talla 
                                    <small style="color: #666;">(Selecciona una)</small>
                                </label>
                                <select id="talla" name="talla" required disabled>
                                    <option value="" disabled selected>Primero selecciona una categoría</option>
                                </select>
                                <small style="color: #666; margin-top: 5px; display: block;">
                                    Las tallas se cargarán automáticamente según la categoría
                                </small>
                            </div>
                            <div class="form-group">
                                <label for="color">Color</label>
                                <input type="text" id="color" name="color" required>
                            </div>
                            <div class="form-group">
                                <label for="descuento">Descuento (%)</label>
                                <input type="number" id="descuento" name="descuento" step="0.01" min="0" max="100" value="0">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="descripcion">Descripción</label>
                            <textarea id="descripcion" name="descripcion" rows="3" required></textarea>
                        </div>

                        <div class="form-group">
                            <label>Imagen del Producto</label>
                            <div class="image-upload" onclick="document.getElementById('imagen').click()">
                                <input type="file" id="imagen" name="imagen" accept="image/*" style="display: none;" onchange="previewImage(event)">
                                <p>Haz clic para subir imagen</p>
                                <img id="image-preview" class="image-preview" style="display: none;">
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary">Agregar Producto</button>
                    </form>
                </div>

                <!-- ========== SISTEMA DE FILTROS ========== -->
                <div class="filtros-container" style="background: white; padding: 1.5rem; border-radius: 8px; margin-bottom: 1.5rem; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                    <h3 style="margin-bottom: 1rem; color: #333;">
                        <i class="fas fa-filter"></i> Filtrar Productos
                    </h3>
                    
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1rem; margin-bottom: 1rem;">
                        <!-- Búsqueda por texto -->
                        <div class="form-group" style="margin: 0;">
                            <label for="filtro-busqueda" style="display: block; margin-bottom: 0.5rem; font-weight: 600; color: #555;">
                                <i class="fas fa-search"></i> Buscar
                            </label>
                            <input type="text" 
                                id="filtro-busqueda" 
                                placeholder="Buscar por nombre, ID o descripción..." 
                                style="width: 100%; padding: 0.6rem; border: 1px solid #ddd; border-radius: 6px; font-size: 0.95rem;">
                        </div>
                        
                        <!-- Filtro por categoría -->
                        <div class="form-group" style="margin: 0;">
                            <label for="filtro-categoria" style="display: block; margin-bottom: 0.5rem; font-weight: 600; color: #555;">
                                <i class="fas fa-tag"></i> Categoría
                            </label>
                            <select id="filtro-categoria" 
                                    style="width: 100%; padding: 0.6rem; border: 1px solid #ddd; border-radius: 6px; font-size: 0.95rem; background: white; cursor: pointer;">
                                <option value="">Todas las categorías</option>
                            </select>
                        </div>
                        
                        <!-- Filtro por marca -->
                        <div class="form-group" style="margin: 0;">
                            <label for="filtro-marca" style="display: block; margin-bottom: 0.5rem; font-weight: 600; color: #555;">
                                <i class="fas fa-bookmark"></i> Marca
                            </label>
                            <select id="filtro-marca" 
                                    style="width: 100%; padding: 0.6rem; border: 1px solid #ddd; border-radius: 6px; font-size: 0.95rem; background: white; cursor: pointer;">
                                <option value="">Todas las marcas</option>
                            </select>
                        </div>
                        
                        <!-- Filtro por estado -->
                        <div class="form-group" style="margin: 0;">
                            <label for="filtro-estado" style="display: block; margin-bottom: 0.5rem; font-weight: 600; color: #555;">
                                <i class="fas fa-toggle-on"></i> Estado
                            </label>
                            <select id="filtro-estado" 
                                    style="width: 100%; padding: 0.6rem; border: 1px solid #ddd; border-radius: 6px; font-size: 0.95rem; background: white; cursor: pointer;">
                                <option value="">Todos los estados</option>
                                <option value="1">Activo</option>
                                <option value="0">Inactivo</option>
                            </select>
                        </div>
                    </div>
                    
                    <!-- Botones de acción y contador -->
                    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
                        <div>
                            <button id="btn-limpiar-filtros" 
                                    class="btn btn-secondary" 
                                    style="padding: 0.6rem 1.5rem; border: none; border-radius: 6px; font-weight: 600; cursor: pointer; background: #6c757d; color: white; transition: all 0.3s;">
                                <i class="fas fa-eraser"></i> Limpiar Filtros
                            </button>
                        </div>
                        
                        <div id="productos-resultados" 
                            style="color: #666; font-size: 0.95rem; font-weight: 500;">
                            Mostrando todos los productos
                        </div>
                    </div>
                </div>

                <!-- ========== TABLA DE PRODUCTOS ========== -->
                <div class="table-container">
                    <h3 style="padding: 1rem;">Productos Existentes</h3>
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nombre</th>
                                <th>Precio</th>
                                <th>Stock</th>
                                <th>Categoría</th>
                                <th>Marca</th>
                                <th>Estado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="productos-table">
                            <!-- Los productos se cargarán aquí dinámicamente -->
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- ========== ESTILOS ADICIONALES ========== -->
            <style>
                /* Switch Toggle para Widgets */
                .switch {
                    position: relative;
                    display: inline-block;
                    width: 60px;
                    height: 34px;
                }

                .switch input {
                    opacity: 0;
                    width: 0;
                    height: 0;
                }

                .slider {
                    position: absolute;
                    cursor: pointer;
                    top: 0;
                    left: 0;
                    right: 0;
                    bottom: 0;
                    background-color: #ccc;
                    transition: .4s;
                }

                .slider:before {
                    position: absolute;
                    content: "";
                    height: 26px;
                    width: 26px;
                    left: 4px;
                    bottom: 4px;
                    background-color: white;
                    transition: .4s;
                }

                input:checked + .slider {
                    background-color: #52796f;
                }

                input:focus + .slider {
                    box-shadow: 0 0 1px #52796f;
                }

                input:checked + .slider:before {
                    transform: translateX(26px);
                }

                .slider.round {
                    border-radius: 34px;
                }

                .slider.round:before {
                    border-radius: 50%;
                }
            /* Estilos para los filtros */
            .filtros-container input:focus,
            .filtros-container select:focus {
                outline: none;
                border-color: #520e0e;
                box-shadow: 0 0 0 3px rgba(82, 14, 14, 0.1);
            }

            #btn-limpiar-filtros:hover {
                background: #5a6268 !important;
                transform: translateY(-2px);
                box-shadow: 0 4px 8px rgba(0,0,0,0.2);
            }

            #btn-limpiar-filtros:active {
                transform: translateY(0);
            }

            /* Animación para cuando cambian los resultados */
            #productos-table tr {
                animation: fadeIn 0.3s ease-in;
            }

            @keyframes fadeIn {
                from {
                    opacity: 0;
                    transform: translateY(-10px);
                }
                to {
                    opacity: 1;
                    transform: translateY(0);
                }
            }

            /* Responsive */
            @media (max-width: 768px) {
                .filtros-container > div:first-of-type {
                    grid-template-columns: 1fr !important;
                }
                
                .filtros-container > div:last-of-type {
                    flex-direction: column;
                    align-items: stretch !important;
                }
                
                #btn-limpiar-filtros {
                    width: 100%;
                }
                
                #productos-resultados {
                    text-align: center;
                    width: 100%;
                }
            }
            </style>

            <!-- Categorías Section -->
            <div id="categorias" class="content-section">
                <div class="content-header">
                    <h2>
                        GESTIÓN DE CATEGORÍAS
                    </h2>
                    <p>Administrar categorías de productos</p>
                </div>

                <div class="form-container">
                    <h3>Agregar Nueva Categoría</h3>
                    <form id="categoria-form" onsubmit="agregarCategoria(event)">
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="cat-nombre">Nombre de la Categoría</label>
                                <input type="text" id="cat-nombre" name="nombre" required>
                            </div>
                            <div class="form-group">
                                <label for="cat-tipo">Tipo</label>
                                <input type="text" id="cat-tipo" name="tipo" required>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="cat-descripcion">Descripción</label>
                            <textarea id="cat-descripcion" name="descripcion" rows="3"></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary">Agregar Categoría</button>
                    </form>
                </div>

                <div class="table-container">
                    <h3 style="padding: 1rem;">Categorías Existentes</h3>
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nombre</th>
                                <th>Tipo</th>
                                <th>Descripción</th>
                                <th>Estado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="categorias-table">
                            <!-- Se cargarán dinámicamente -->
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Marcas Section -->
            <div id="marcas" class="content-section">
                <div class="content-header">
                    <h2>
                        GESTIÓN DE MARCAS
                    </h2>
                    <p>Administrar marcas de productos</p>
                </div>

                <!-- En la sección de Marcas, reemplaza el formulario actual: -->
                <div class="form-container">
                    <h3><?php echo isset($marcaEditando) ? 'Editar Marca' : 'Agregar Nueva Marca'; ?></h3>
                    <form id="marca-form" onsubmit="agregarMarca(event)" enctype="multipart/form-data">
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="marca-nombre">Nombre de la Marca *</label>
                                <input type="text" id="marca-nombre" name="nombre" required>
                            </div>
                            <div class="form-group">
                                <label for="marca-logo">Logo de la Marca</label>
                                <div class="image-upload" onclick="document.getElementById('marca-logo').click()">
                                    <input type="file" id="marca-logo" name="logo" accept="image/*" style="display: none;" onchange="previewMarcaLogo(event)">
                                    <p>Haz clic para subir logo</p>
                                    <img id="marca-logo-preview" class="image-preview" style="display: none;">
                                </div>
                                <small style="color: #666;">Formatos: JPG, PNG, GIF, WEBP (Máx. 5MB)</small>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="marca-descripcion">Descripción</label>
                            <textarea id="marca-descripcion" name="descripcion" rows="3"></textarea>
                        </div>
                        
                        <?php if (isset($marcaEditando)): ?>
                            <input type="hidden" name="id_marca" value="<?php echo $marcaEditando['id_marca']; ?>">
                            <input type="hidden" name="accion" value="editar">
                        <?php endif; ?>
                        
                        <button type="submit" class="btn btn-primary">
                            <?php echo isset($marcaEditando) ? 'Actualizar Marca' : 'Agregar Marca'; ?>
                        </button>
                        
                        <?php if (isset($marcaEditando)): ?>
                            <button type="button" class="btn btn-secondary" onclick="cancelarEdicionMarca()">Cancelar</button>
                        <?php endif; ?>
                    </form>
                </div>

                <div class="table-container">
                    <h3 style="padding: 1rem;">Marcas Existentes</h3>
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nombre</th>
                                <th>Descripción</th>
                                <th>Logo</th>
                                <th>Estado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="marcas-table">
                            <!-- Se cargarán dinámicamente -->
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Pedidos Section -->
            <div id="pedidos" class="content-section">
                <div class="content-header">
                    <h2>
                        GESTIÓN DE PEDIDOS
                    </h2>
                    <p>Ver y administrar pedidos de clientes</p>
                </div>

                <div class="table-container">
                    <h3 style="padding: 1rem;">Pedidos Recientes</h3>
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Cliente</th>
                                <th>Total</th>
                                <th>Estado</th>
                                <th>Fecha</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="pedidos-table">
                            <tr>
                                <td colspan="6" style="text-align: center; color: #666;">No hay pedidos registrados</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Usuarios Section -->
            <div id="usuarios" class="content-section">
                <div class="content-header">
                    <h2>
                        GESTIÓN DE USUARIOS
                    </h2>
                    <p>Ver y administrar usuarios registrados</p>
                </div>

                <!-- Modal para editar usuario -->
                <div id="modal-editar-usuario" class="modal" style="display: none;">
                    <div class="modal-content">
                        <span class="close" onclick="cerrarModalUsuario()">&times;</span>
                        <h3>Editar Usuario</h3>
                        <form id="editar-usuario-form" onsubmit="guardarEdicionUsuario(event)">
                            <input type="hidden" id="edit-user-id" name="id_usuario">
                            
                            <div class="form-grid">
                                <div class="form-group">
                                    <label for="edit-nombre">Nombre</label>
                                    <input type="text" id="edit-nombre" name="nombre" required>
                                </div>
                                <div class="form-group">
                                    <label for="edit-apellido">Apellido</label>
                                    <input type="text" id="edit-apellido" name="apellido">
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="edit-email">Email</label>
                                <input type="email" id="edit-email" name="email" required>
                            </div>

                            <div class="form-grid">
                                <div class="form-group">
                                    <label for="edit-rol">Rol</label>
                                    <select id="edit-rol" name="rol" required>
                                        <option value="cliente">Cliente</option>
                                        <option value="admin">Administrador</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label for="edit-activo">Estado</label>
                                    <select id="edit-activo" name="activo" required>
                                        <option value="1">Activo</option>
                                        <option value="0">Inactivo</option>
                                    </select>
                                </div>
                            </div>

                            <div class="form-group">
                                <div class="checkbox-group">
                                    <input type="checkbox" id="edit-cambiar-password" name="cambiar_password" value="1" onchange="togglePasswordField()">
                                    <label for="edit-cambiar-password">Cambiar contraseña</label>
                                </div>
                            </div>

                            <div class="form-group" id="password-field" style="display: none;">
                                <label for="edit-password">Nueva Contraseña</label>
                                <input type="password" id="edit-password" name="nueva_password" minlength="6">
                                <small style="color: #666;">Mínimo 6 caracteres</small>
                            </div>

                            <div style="display: flex; gap: 1rem; margin-top: 1rem;">
                                <button type="submit" class="btn btn-primary">Guardar Cambios</button>
                                <button type="button" class="btn btn-secondary" onclick="cerrarModalUsuario()">Cancelar</button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="table-container">
                    <h3 style="padding: 1rem;">Usuarios Registrados</h3>
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nombre</th>
                                <th>Email</th>
                                <th>Rol</th>
                                <th>Estado</th>
                                <th>Último Login</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="usuarios-table">
                            <!-- Los usuarios se cargarán aquí dinámicamente -->
                        </tbody>
                    </table>
                </div>
                
            <!-- Configuración de Página Section -->
            <div id="configuracion" class="content-section">
                <div class="content-header">
                    <h2>⚙️ PERSONALIZACIÓN DE LA PÁGINA</h2>
                    <p>Configura qué widgets y secciones se muestran en la tienda</p>
                </div>

                <div class="form-container">
                    <h3>🎨 Widgets Disponibles</h3>
                    <p style="color: #666; margin-bottom: 1.5rem;">
                        Activa o desactiva las secciones especiales que aparecerán en la página principal de tu tienda.
                    </p>
                    
                    <div id="configuraciones-container" style="display: grid; gap: 1.5rem;">
                        <!-- Los widgets se cargarán dinámicamente aquí -->
                        <div style="text-align: center; padding: 2rem; color: #666;">
                            <i class="fas fa-spinner fa-spin" style="font-size: 2rem;"></i>
                            <p>Cargando configuraciones...</p>
                        </div>
                    </div>
                </div>

                <div class="form-container" style="margin-top: 2rem;">
                    <h3>👁️ Vista Previa</h3>
                    <p style="color: #666;">
                        Los cambios se aplicarán inmediatamente en la página principal de la tienda.
                    </p>
                    <a href="index.php" target="_blank" class="btn btn-info">
                        <i class="fas fa-external-link-alt"></i> Ver Página Principal
                    </a>
                </div>
            </div>
        </main>
    </div>

    <script>
        // Variables globales
        let productos = [];
        let categorias = [];
        let marcas = [];
        let pedidos = [];
        let productosOriginal = [];
        let filtrosActivos = {
            busqueda: '',
            categoria: '',
            marca: '',
            estado: ''
        };
        let salesChart = null;
        let categoryChart = null;

        // ========== FUNCIÓN MEJORADA PARA ACTUALIZAR TABLA DE PRODUCTOS ==========
        function actualizarTablaProductos() {
            console.log('🔍 Cargando lista de productos...');
            
            fetch('admin/admin_obtener_productos.php')
                .then(response => {
                    console.log('📡 Respuesta lista productos:', response.status);
                    if (!response.ok) {
                        throw new Error(`Error HTTP: ${response.status}`);
                    }
                    return response.json();
                })
                .then(productos => {
                    console.log('✅ Lista de productos recibida:', productos);
                    
                    // VALIDACIÓN - asegurar que es un array
                    if (!Array.isArray(productos)) {
                        console.error('❌ productos no es un array:', typeof productos, productos);
                        productos = [];
                    }

                    // Guardar productos originales para filtros
                    productosOriginal = productos;

                    // Inicializar filtrosActivos si no existe
                    if (!filtrosActivos) {
                        filtrosActivos = {
                            busqueda: '',
                            categoria: '',
                            marca: '',
                            estado: ''
                        };
                    }

                    // Renderizar directamente la primera vez
                    renderizarTablaProductos(productos);
                    
                    console.log('✅ Tabla de productos actualizada correctamente');
                })
                .catch(error => {
                    console.error('❌ Error cargando lista de productos:', error);
                    showAlert('Error al cargar productos: ' + error.message, 'error');
                    
                    const tbody = document.getElementById('productos-table');
                    if (tbody) {
                        tbody.innerHTML = '<tr><td colspan="8" style="text-align: center; color: #666;">Error al cargar productos</td></tr>';
                    }
                });
        }
        // ========== FUNCIÓN PARA INICIALIZAR GRÁFICOS ==========
        function inicializarGraficos() {
            console.log('🎨 Inicializando gráficos...');
            
            // Gráfico de Ventas Mensuales (Línea)
            const salesCtx = document.getElementById('salesLineChart');
            if (salesCtx) {
                if (salesChart) {
                    salesChart.destroy();
                }
                
                salesChart = new Chart(salesCtx.getContext('2d'), {
                    type: 'line',
                    data: {
                        labels: ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'],
                        datasets: [{
                            label: 'Ventas',
                            data: [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0],
                            borderColor: '#52796f',
                            backgroundColor: 'rgba(82, 121, 111, 0.2)',
                            fill: true,
                            tension: 0.3,
                            pointRadius: 5,
                            pointBackgroundColor: '#52796f',
                            pointHoverRadius: 7,
                            pointHoverBackgroundColor: '#354f52'
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: true,
                        plugins: {
                            legend: { 
                                display: false 
                            },
                            tooltip: {
                                mode: 'index',
                                intersect: false,
                                backgroundColor: 'rgba(0, 0, 0, 0.8)',
                                titleColor: '#fff',
                                bodyColor: '#fff',
                                borderColor: '#52796f',
                                borderWidth: 1,
                                padding: 12,
                                displayColors: true,
                                callbacks: {
                                    label: function(context) {
                                        return 'Ventas: ' + context.parsed.y.toFixed(2);
                                    }
                                }
                            }
                        },
                        scales: {
                            x: { 
                                display: true, 
                                grid: { display: false },
                                ticks: { color: '#666' }
                            },
                            y: { 
                                display: true, 
                                beginAtZero: true,
                                grid: { color: 'rgba(0, 0, 0, 0.05)' },
                                ticks: { 
                                    color: '#666',
                                    callback: function(value) {
                                        return ' ' + value;
                                    }
                                }
                            }
                        }
                    }
                });
                console.log('✅ Gráfico de ventas creado');
            }

            // Gráfico de Productos por Categoría (Barras)
            const categoryCtx = document.getElementById('categoryBarChart');
            if (categoryCtx) {
                if (categoryChart) {
                    categoryChart.destroy();
                }
                
                categoryChart = new Chart(categoryCtx.getContext('2d'), {
                    type: 'bar',
                    data: {
                        labels: [],
                        datasets: [{
                            label: 'Productos por Categoría',
                            data: [],
                            backgroundColor: [
                                '#2a9d8f',
                                '#e76f51',
                                '#264653',
                                '#f4a261',
                                '#52796f',
                                '#84a98c',
                                '#cad2c5'
                            ],
                            borderRadius: 6,
                            maxBarThickness: 60,
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: true,
                        plugins: {
                            legend: { 
                                display: false 
                            },
                            tooltip: { 
                                enabled: true,
                                backgroundColor: 'rgba(0, 0, 0, 0.8)',
                                titleColor: '#fff',
                                bodyColor: '#fff',
                                borderColor: '#52796f',
                                borderWidth: 1,
                                padding: 12,
                                callbacks: {
                                    label: function(context) {
                                        return 'Productos: ' + context.parsed.y;
                                    }
                                }
                            }
                        },
                        scales: {
                            x: { 
                                grid: { display: false },
                                ticks: { color: '#666' }
                            },
                            y: { 
                                beginAtZero: true,
                                grid: { color: 'rgba(0, 0, 0, 0.05)' },
                                ticks: { 
                                    color: '#666',
                                    stepSize: 1
                                }
                            }
                        }
                    }
                });
                console.log('✅ Gráfico de categorías creado');
            }
        }
        
        // ========== FUNCIÓN PARA CARGAR PRODUCTOS POR CATEGORÍA ==========
        function cargarProductosPorCategoria() {
            console.log('📊 Cargando productos por categoría...');
            
            fetch('admin/admin_obtener_productos_por_categoria.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success && categoryChart) {
                        console.log('✅ Datos de categorías recibidos:', data.categorias);
                        
                        const labels = data.categorias.map(cat => cat.nombre);
                        const valores = data.categorias.map(cat => parseInt(cat.cantidad));
                        
                        categoryChart.data.labels = labels;
                        categoryChart.data.datasets[0].data = valores;
                        categoryChart.update();
                    } else {
                        console.log('⚠️ Usando datos de ejemplo para categorías');
                    }
                })
                .catch(error => {
                    console.error('❌ Error cargando productos por categoría:', error);
                });
        }
        
        // ========== FUNCIÓN PARA CARGAR PEDIDOS RECIENTES ==========
        function cargarPedidosRecientes() {
            console.log('📦 Cargando pedidos recientes...');
            
            fetch('admin/admin_obtener_pedidos_recientes.php')
                .then(response => response.json())
                .then(data => {
                    const tbody = document.getElementById('recent-orders-table');
                    if (!tbody) return;
                    
                    tbody.innerHTML = '';
                    
                    if (data.success && data.pedidos && data.pedidos.length > 0) {
                        console.log('✅ Pedidos recientes cargados:', data.pedidos.length);
                        
                        data.pedidos.forEach(pedido => {
                            const row = document.createElement('tr');
                            
                            // Determinar clase de estado
                            let statusClass = 'pending';
                            if (pedido.estado === 'enviado') statusClass = 'shipped';
                            else if (pedido.estado === 'entregado') statusClass = 'delivered';
                            else if (pedido.estado === 'cancelado') statusClass = 'cancelled';
                            
                            row.innerHTML = `
                                <td>#${pedido.id_pedido}</td>
                                <td>${pedido.cliente || 'Cliente'}</td>
                                <td><span class="status ${statusClass}">${pedido.estado || 'Pendiente'}</span></td>
                                <td>${parseFloat(pedido.total || 0).toFixed(2)}</td>
                            `;
                            tbody.appendChild(row);
                        });
                    } else {
                        console.log('⚠️ No hay pedidos recientes');
                        tbody.innerHTML = '<tr><td colspan="4" style="text-align: center; color: #666;">No hay pedidos recientes</td></tr>';
                    }
                })
                .catch(error => {
                    console.error('❌ Error cargando pedidos recientes:', error);
                    const tbody = document.getElementById('recent-orders-table');
                    if (tbody) {
                        tbody.innerHTML = '<tr><td colspan="4" style="text-align: center; color: #666;">Error al cargar pedidos</td></tr>';
                    }
                });
        }

        // ========== FUNCIÓN PARA CARGAR PRODUCTOS MÁS VENDIDOS ==========
        function cargarProductosMasVendidos() {
            console.log('⭐ Cargando productos más vendidos...');
            
            fetch('admin/admin_obtener_productos_mas_vendidos.php')
                .then(response => response.json())
                .then(data => {
                    const lista = document.getElementById('top-products-list');
                    if (!lista) return;
                    
                    lista.innerHTML = '';
                    
                    if (data.success && data.productos && data.productos.length > 0) {
                        console.log('✅ Productos más vendidos cargados:', data.productos.length);
                        
                        data.productos.forEach(producto => {
                            const li = document.createElement('li');
                            li.innerHTML = `
                                <span>${producto.nombre}</span>
                                <span>${producto.vendidos || 0} vendidos</span>
                            `;
                            lista.appendChild(li);
                        });
                    } else {
                        console.log('⚠️ No hay productos vendidos');
                        lista.innerHTML = '<li style="text-align: center; color: #666; padding: 20px;">No hay datos de ventas disponibles</li>';
                    }
                })
                .catch(error => {
                    console.error('❌ Error cargando productos más vendidos:', error);
                    const lista = document.getElementById('top-products-list');
                    if (lista) {
                        lista.innerHTML = '<li style="text-align: center; color: #666; padding: 20px;">Error al cargar productos</li>';
                    }
                });
        }

        // ========== FUNCIÓN PARA ACTUALIZAR TODO EL DASHBOARD ==========
        function actualizarDashboardCompleto() {
            console.log('🔄 Actualizando dashboard completo...');
            
            showAlert('Actualizando dashboard...', 'info');
            
            // Actualizar estadísticas
            actualizarEstadisticas();
            
            // Actualizar gráficos
            cargarDatosVentasMensuales();
            cargarProductosPorCategoria();
            
            // Actualizar listas
            cargarPedidosRecientes();
            cargarProductosMasVendidos();
            
            setTimeout(() => {
                showAlert('✅ Dashboard actualizado correctamente', 'success');
            }, 1000);
        }

        // ========== FUNCIÓN PARA CARGAR DATOS DE VENTAS MENSUALES ==========
        function cargarDatosVentasMensuales() {
            console.log('📊 Cargando datos de ventas mensuales...');
            
            fetch('admin/admin_obtener_ventas_mensuales.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success && salesChart) {
                        console.log('✅ Datos de ventas recibidos:', data.ventas);
                        
                        // Actualizar datos del gráfico
                        salesChart.data.datasets[0].data = data.ventas;
                        salesChart.update();
                    } else {
                        console.log('⚠️ Usando datos de ejemplo para ventas');
                        // Datos de ejemplo si no hay ventas reales
                        const datosEjemplo = [1200, 1900, 3000, 2500, 3500, 4000, 4500, 4800, 5000, 4200, 3800, 5500];
                        if (salesChart) {
                            salesChart.data.datasets[0].data = datosEjemplo;
                            salesChart.update();
                        }
                    }
                })
                .catch(error => {
                    console.error('❌ Error cargando ventas mensuales:', error);
                    // Datos de ejemplo en caso de error
                    const datosEjemplo = [1200, 1900, 3000, 2500, 3500, 4000, 4500, 4800, 5000, 4200, 3800, 5500];
                    if (salesChart) {
                        salesChart.data.datasets[0].data = datosEjemplo;
                        salesChart.update();
                    }
                });
        }

        // ========== FUNCIÓN PARA RENDERIZAR TABLA CON PRODUCTOS FILTRADOS ==========
        function renderizarTablaProductos(productos) {
            const tbody = document.getElementById('productos-table');
            if (!tbody) {
                console.error('❌ No se encontró el tbody con id productos-table');
                return;
            }
            
            tbody.innerHTML = '';

            if (productos.length === 0) {
                tbody.innerHTML = '<tr><td colspan="8" style="text-align: center; color: #666;">No se encontraron productos con estos filtros</td></tr>';
                return;
            }

            productos.forEach((producto, index) => {
                console.log(`Procesando producto ${index}:`, producto);
                
                const row = document.createElement('tr');
                row.innerHTML = `
                    <td>${producto.id_productos}</td>
                    <td>${producto.nombre}</td>
                    <td>$${parseFloat(producto.precio).toFixed(2)}</td>
                    <td>${producto.stock}</td>
                    <td>${producto.categoria || 'N/A'}</td>
                    <td>${producto.marca || 'N/A'}</td>
                    <td><span class="badge ${producto.activo == 1 ? 'badge-success' : 'badge-danger'}">${producto.activo == 1 ? 'Activo' : 'Inactivo'}</span></td>
                    <td>
                        <div style="display: flex; gap: 0.3rem; flex-wrap: wrap;">
                            <button class="btn btn-primary" onclick="editarProducto(${producto.id_productos})" style="padding: 0.3rem 0.8rem; font-size: 0.8rem;">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button class="btn btn-danger" onclick="eliminarProducto(${producto.id_productos})" style="padding: 0.3rem 0.8rem; font-size: 0.8rem;">
                                <i class="fas fa-trash"></i>
                            </button>
                            <button class="btn btn-info" onclick="gestionarImagenes(${producto.id_productos})" style="padding: 0.3rem 0.8rem; font-size: 0.8rem;">
                                <i class="fas fa-images"></i>
                            </button>
                        </div>
                    </td>
                `;
                tbody.appendChild(row);
            });

            // Actualizar contador
            document.getElementById('total-productos').textContent = productos.length;
            
            // Actualizar texto de resultados
            const resultadosTexto = document.getElementById('productos-resultados');
            if (resultadosTexto) {
                if (productos.length === productosOriginal.length) {
                    resultadosTexto.textContent = `Mostrando todos los productos (${productos.length})`;
                } else {
                    resultadosTexto.textContent = `Mostrando ${productos.length} de ${productosOriginal.length} productos`;
                }
            }
        }

        // ========== FUNCIÓN PARA LIMPIAR FILTROS ==========
        function limpiarFiltrosProductos() {
            console.log('🧹 Limpiando filtros...');
            
            filtrosActivos = {
                busqueda: '',
                categoria: '',
                marca: '',
                estado: ''
            };
            
            // Limpiar inputs
            const inputBusqueda = document.getElementById('filtro-busqueda');
            const selectCategoria = document.getElementById('filtro-categoria');
            const selectMarca = document.getElementById('filtro-marca');
            const selectEstado = document.getElementById('filtro-estado');
            
            if (inputBusqueda) inputBusqueda.value = '';
            if (selectCategoria) selectCategoria.value = '';
            if (selectMarca) selectMarca.value = '';
            if (selectEstado) selectEstado.value = '';
            
            // Mostrar todos los productos
            renderizarTablaProductos(productosOriginal);
            
            showAlert('Filtros limpiados correctamente', 'info');
        }

        // ========== INICIALIZAR EVENTOS DE FILTRADO ==========
        function inicializarFiltrosProductos() {
            console.log('🔧 Inicializando filtros de productos...');
            
            // Búsqueda en tiempo real
            const inputBusqueda = document.getElementById('filtro-busqueda');
            if (inputBusqueda) {
                inputBusqueda.addEventListener('input', function(e) {
                    filtrosActivos.busqueda = e.target.value;
                    aplicarFiltrosProductos();
                });
                console.log('✅ Evento búsqueda configurado');
            }
            
            // Filtro por categoría
            const selectCategoria = document.getElementById('filtro-categoria');
            if (selectCategoria) {
                selectCategoria.addEventListener('change', function(e) {
                    filtrosActivos.categoria = e.target.value;
                    aplicarFiltrosProductos();
                });
                console.log('✅ Evento categoría configurado');
            }
            
            // Filtro por marca
            const selectMarca = document.getElementById('filtro-marca');
            if (selectMarca) {
                selectMarca.addEventListener('change', function(e) {
                    filtrosActivos.marca = e.target.value;
                    aplicarFiltrosProductos();
                });
                console.log('✅ Evento marca configurado');
            }
            
            // Filtro por estado
            const selectEstado = document.getElementById('filtro-estado');
            if (selectEstado) {
                selectEstado.addEventListener('change', function(e) {
                    filtrosActivos.estado = e.target.value;
                    aplicarFiltrosProductos();
                });
                console.log('✅ Evento estado configurado');
            }
            
            // Botón limpiar filtros
            const btnLimpiar = document.getElementById('btn-limpiar-filtros');
            if (btnLimpiar) {
                btnLimpiar.addEventListener('click', limpiarFiltrosProductos);
                console.log('✅ Evento limpiar filtros configurado');
            }
        }

        // ========== CARGAR OPCIONES DE FILTROS DESDE EL SERVIDOR ==========
        function cargarOpcionesFiltros() {
            console.log('📥 Cargando opciones de filtros...');
            
            // Cargar categorías para filtro
            fetch('admin/admin_obtener_categorias.php')
                .then(response => response.json())
                .then(categorias => {
                    const select = document.getElementById('filtro-categoria');
                    if (select) {
                        select.innerHTML = '<option value="">Todas las categorías</option>';
                        categorias.forEach(categoria => {
                            const option = document.createElement('option');
                            option.value = categoria.id_categoria;
                            option.textContent = categoria.nombre;
                            select.appendChild(option);
                        });
                        console.log('✅ Categorías de filtro cargadas');
                    }
                })
                .catch(error => console.error('Error cargando categorías para filtro:', error));
            
            // Cargar marcas para filtro
            fetch('admin/admin_obtener_marcas.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success && Array.isArray(data.marcas)) {
                        const select = document.getElementById('filtro-marca');
                        if (select) {
                            select.innerHTML = '<option value="">Todas las marcas</option>';
                            data.marcas.forEach(marca => {
                                const option = document.createElement('option');
                                option.value = marca.id_marca;
                                option.textContent = marca.nombre;
                                select.appendChild(option);
                            });
                            console.log('✅ Marcas de filtro cargadas');
                        }
                    }
                })
                .catch(error => console.error('Error cargando marcas para filtro:', error));
        }

        // ========== FUNCIÓN COMPLETA PARA APLICAR FILTROS ==========
        function aplicarFiltrosProductos() {
            console.log('🔍 Aplicando filtros:', filtrosActivos);
            
            let productosFiltrados = [...productosOriginal];
            
            // Filtro por búsqueda (nombre, ID, descripción)
            if (filtrosActivos.busqueda) {
                const busqueda = filtrosActivos.busqueda.toLowerCase();
                productosFiltrados = productosFiltrados.filter(p => 
                    (p.nombre && p.nombre.toLowerCase().includes(busqueda)) ||
                    (p.id_productos && p.id_productos.toString().includes(busqueda)) ||
                    (p.descripcion && p.descripcion.toLowerCase().includes(busqueda))
                );
            }
            
           // Filtro por categoría
            if (filtrosActivos.categoria) {
                console.log('Filtrando por categoría:', filtrosActivos.categoria);
                productosFiltrados = productosFiltrados.filter(p => {
                    console.log('Producto categoria_id:', p.categoria_id_categoria, 'Buscando:', filtrosActivos.categoria);
                    return p.categoria_id_categoria == filtrosActivos.categoria || 
                        p.categoria_id == filtrosActivos.categoria ||
                        p.id_categoria == filtrosActivos.categoria;
                });
                console.log('Productos después de filtro categoría:', productosFiltrados.length);
            }

            // Filtro por marca
            if (filtrosActivos.marca) {
                console.log('Filtrando por marca:', filtrosActivos.marca);
                productosFiltrados = productosFiltrados.filter(p => {
                    console.log('Producto marca_id:', p.marca_id_marca, 'Buscando:', filtrosActivos.marca);
                    return p.marca_id_marca == filtrosActivos.marca || 
                        p.marca_id == filtrosActivos.marca ||
                        p.id_marca == filtrosActivos.marca;
                });
                console.log('Productos después de filtro marca:', productosFiltrados.length);
            }
            
            // Filtro por estado
            if (filtrosActivos.estado !== '') {
                productosFiltrados = productosFiltrados.filter(p => 
                    p.activo == filtrosActivos.estado
                );
            }
            
            renderizarTablaProductos(productosFiltrados);
        }

        // ========== FUNCIÓN PARA MOSTRAR SECCIONES ==========
        function showSection(sectionName) {
            console.log('📍 Mostrando sección:', sectionName);
            
            const sections = document.querySelectorAll('.content-section');
            sections.forEach(section => section.classList.remove('active'));
            
            const targetSection = document.getElementById(sectionName);
            if (targetSection) {
                targetSection.classList.add('active');
            }
            
            const navItems = document.querySelectorAll('.nav-item');
            navItems.forEach(item => item.classList.remove('active'));
            event.target.closest('.nav-item').classList.add('active');
            
            if (window.innerWidth <= 768) {
                document.querySelector('.sidebar').classList.remove('open');
            }
            
            // ✅ CARGAR CONFIGURACIONES cuando se muestra esa sección
            if (sectionName === 'configuracion') {
                console.log('🎯 Sección de configuración activada');
                setTimeout(() => {
                    console.log('⏳ Llamando a cargarConfiguraciones()...');
                    cargarConfiguraciones();
                }, 300);
            }
        }

        function toggleSidebar() {
            document.querySelector('.sidebar').classList.toggle('open');
        }

        // ========== FUNCIÓN PARA MOSTRAR ALERTAS ==========
        function showAlert(message, type = 'success') {
            const alertDiv = document.createElement('div');
            alertDiv.className = `alert alert-${type}`;
            alertDiv.textContent = message;
            
            const container = document.querySelector('.main-content');
            container.insertBefore(alertDiv, container.firstChild);
            
            setTimeout(() => {
                alertDiv.remove();
            }, 3000);
        }

        // ========== SISTEMA DE TALLES DINÁMICOS CON STOCK INDIVIDUAL ==========
        document.addEventListener('DOMContentLoaded', function() {
            const categoriaSelect = document.getElementById('categoria');
            const tallaContainer = document.getElementById('talla-container');

            // Crear contenedor para tallas y stocks si no existe
            if (!tallaContainer) {
                const formGroupTalla = document.querySelector('.form-group label[for="talla"]').closest('.form-group');
                const newTallaContainer = document.createElement('div');
                newTallaContainer.id = 'talla-container';
                newTallaContainer.innerHTML = `
                    <label>Stock por Talla <small style="color: #666;">(Especifica el stock para cada talla)</small></label>
                    <div id="tallas-stock-container"></div>
                    <small style="color: #666; margin-top: 5px; display: block;">
                        Las tallas se cargarán automáticamente según la categoría
                    </small>
                `;
                formGroupTalla.parentNode.insertBefore(newTallaContainer, formGroupTalla.nextSibling);
                // Ocultar el select original de talla
                formGroupTalla.style.display = 'none';
            }
            
            if (categoriaSelect) {
                categoriaSelect.addEventListener('change', function() {
                    const categoriaId = this.value;
                    
                    console.log('Categoría seleccionada:', categoriaId);
                    
                    if (!categoriaId) {
                        document.getElementById('tallas-stock-container').innerHTML = '<p style="color: #666; text-align: center;">Primero selecciona una categoría</p>';
                        return;
                    }
                    
                    // Mostrar loading
                    document.getElementById('tallas-stock-container').innerHTML = '<p style="color: #666; text-align: center;">Cargando tallas...</p>';
                    
                    // Cargar tallas según categoría
                    const url = `admin/admin_obtener_talles.php?id_categoria=${categoriaId}`;
                    console.log('Fetching:', url);
                    
                    fetch(url)
                        .then(response => {
                            console.log('Response status:', response.status);
                            if (!response.ok) {
                                throw new Error(`HTTP error! status: ${response.status}`);
                            }
                            return response.json();
                        })
                        .then(data => {
                            console.log('Datos recibidos:', data);
                            
                            if (data.success) {
                                const container = document.getElementById('tallas-stock-container');
                                container.innerHTML = '';
                                
                                // Crear campos para cada talla
                                data.talles.forEach((talla, index) => {
                                    const tallaDiv = document.createElement('div');
                                    tallaDiv.className = 'talla-stock-item';
                                    tallaDiv.style.cssText = 'display: flex; align-items: center; gap: 1rem; margin-bottom: 0.5rem; padding: 0.5rem; background: #f8f9fa; border-radius: 5px;';
                                    
                                    tallaDiv.innerHTML = `
                                        <div style="min-width: 60px;">
                                            <strong>${talla}</strong>
                                        </div>
                                        <div style="flex: 1;">
                                            <input type="number" 
                                                name="stock_talla[${talla}]" 
                                                placeholder="Stock para ${talla}" 
                                                min="0" 
                                                value="0"
                                                style="width: 100%; padding: 0.5rem; border: 1px solid #ddd; border-radius: 4px;">
                                        </div>
                                        <div>
                                            <button type="button" class="btn-remove-talla" onclick="removerTalla(this)" style="background: #e74c3c; color: white; border: none; border-radius: 50%; width: 30px; height: 30px; cursor: pointer;">×</button>
                                        </div>
                                    `;
                                    
                                    container.appendChild(tallaDiv);
                                });
                                
                                // Agregar opción para añadir talla personalizada
                                const addTallaDiv = document.createElement('div');
                                addTallaDiv.style.cssText = 'display: flex; gap: 0.5rem; margin-top: 1rem;';
                                addTallaDiv.innerHTML = `
                                    <input type="text" id="nueva-talla" placeholder="Agregar talla personalizada" style="flex: 1; padding: 0.5rem; border: 1px solid #ddd; border-radius: 4px;">
                                    <button type="button" class="btn btn-secondary" onclick="agregarTallaPersonalizada()" style="padding: 0.5rem 1rem;">+ Agregar</button>
                                `;
                                container.appendChild(addTallaDiv);
                                
                            } else {
                                document.getElementById('tallas-stock-container').innerHTML = '<p style="color: red;">Error al cargar tallas</p>';
                                console.error('Error del servidor:', data);
                                showAlert('Error: ' + data.message, 'error');
                            }
                        })
                        .catch(error => {
                            console.error('Error en fetch:', error);
                            document.getElementById('tallas-stock-container').innerHTML = '<p style="color: red;">Error de conexión</p>';
                            showAlert('Error al cargar tallas: ' + error.message, 'error');
                        });
                });
            }    
            // Inicializar todo
            actualizarTablaCategorias();
            actualizarTablaMarcas();
            actualizarTablaUsuarios();
            actualizarEstadisticas();
            actualizarSelectCategorias();
            actualizarSelectMarcas();
            
            // ✅ CARGAR PRODUCTOS Y FILTROS AL FINAL
            setTimeout(() => {
                console.log('⏰ Inicializando sistema completo...');
                actualizarTablaProductos(); // Cargar productos primero
                setTimeout(() => {
                    inicializarFiltrosProductos(); // Luego inicializar eventos
                    cargarOpcionesFiltros(); // Finalmente cargar opciones
                }, 500);
            }, 1000);
            setTimeout(() => {
                console.log('🎨 Inicializando sistema de gráficos...');
                inicializarGraficos();
                
                // Cargar datos después de crear los gráficos
                setTimeout(() => {
                    cargarDatosVentasMensuales();
                    cargarProductosPorCategoria();
                    cargarPedidosRecientes();
                    cargarProductosMasVendidos();
                }, 500);
            }, 1500);
        // Esperar a que todo esté listo y luego configurar el evento
        setTimeout(() => {
            const navItems = document.querySelectorAll('.nav-item');
            navItems.forEach(item => {
                item.addEventListener('click', function() {
                    const sectionName = this.getAttribute('onclick')?.match(/showSection\('(\w+)'\)/)?.[1];
                    
                    // Si es la sección de configuración, cargar datos
                    if (sectionName === 'configuracion') {
                        console.log('🎯 Clic en Configuración detectado');
                        setTimeout(() => {
                            console.log('⏳ Cargando configuraciones...');
                            cargarConfiguraciones();
                        }, 300);
                    }
                });
            });
            
            console.log('✅ Eventos de navegación configurados');
        }, 2000);
});

// ========== FUNCIONES PARA GESTIÓN DE TALLAS ==========
function agregarTallaPersonalizada() {
    const nuevaTallaInput = document.getElementById('nueva-talla');
    const tallaNombre = nuevaTallaInput.value.trim();
    
    if (!tallaNombre) {
        showAlert('Por favor ingresa un nombre para la talla', 'error');
        return;
    }
    
    const container = document.getElementById('tallas-stock-container');
    const tallasExistentes = container.querySelectorAll('.talla-stock-item strong');
    
    // Verificar si la talla ya existe
    for (let talla of tallasExistentes) {
        if (talla.textContent === tallaNombre) {
            showAlert('Esta talla ya existe', 'error');
            return;
        }
    }
    
    // Agregar nueva talla
    const tallaDiv = document.createElement('div');
    tallaDiv.className = 'talla-stock-item';
    tallaDiv.style.cssText = 'display: flex; align-items: center; gap: 1rem; margin-bottom: 0.5rem; padding: 0.5rem; background: #f8f9fa; border-radius: 5px;';
    
    tallaDiv.innerHTML = `
        <div style="min-width: 60px;">
            <strong>${tallaNombre}</strong>
        </div>
        <div style="flex: 1;">
            <input type="number" 
                   name="stock_talla[${tallaNombre}]" 
                   placeholder="Stock para ${tallaNombre}" 
                   min="0" 
                   value="0"
                   style="width: 100%; padding: 0.5rem; border: 1px solid #ddd; border-radius: 4px;">
        </div>
        <div>
            <button type="button" class="btn-remove-talla" onclick="removerTalla(this)" style="background: #e74c3c; color: white; border: none; border-radius: 50%; width: 30px; height: 30px; cursor: pointer;">×</button>
        </div>
    `;
    
    // Insertar antes del div de agregar talla
    const addTallaDiv = container.querySelector('div:last-child');
    container.insertBefore(tallaDiv, addTallaDiv);
    
    nuevaTallaInput.value = '';
    showAlert(`Talla "${tallaNombre}" agregada`, 'success');
}

function removerTalla(button) {
    const tallaItem = button.closest('.talla-stock-item');
    const tallaNombre = tallaItem.querySelector('strong').textContent;
    
    if (confirm(`¿Estás seguro de que quieres eliminar la talla "${tallaNombre}"?`)) {
        tallaItem.remove();
        showAlert(`Talla "${tallaNombre}" eliminada`, 'success');
    }
}

        // ========== FUNCIONES DE PRODUCTOS ==========
        function agregarProducto(event) {
            event.preventDefault();

            const form = document.getElementById('producto-form');
            const formData = new FormData(form);
            
            // Determinar si es edición o creación
            const idProducto = formData.get('id_producto');
            const url = idProducto ? 'admin/admin_editar_producto.php' : 'admin/admin_guardar_producto.php';

            fetch(url, {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert(idProducto ? '✅ Producto actualizado correctamente!' : '✅ Producto guardado correctamente!', 'success');
                    form.reset();
                    document.getElementById('image-preview').style.display = 'none';
                    document.getElementById('tallas-stock-container').innerHTML = '<p style="color: #666; text-align: center;">Primero selecciona una categoría</p>';
                    
                    // Restaurar botón si era edición
                    if (idProducto) {
                        const submitBtn = document.querySelector('#producto-form button[type="submit"]');
                        submitBtn.textContent = 'Agregar Producto';
                        submitBtn.classList.remove('btn-success');
                        submitBtn.classList.add('btn-primary');
                        
                        const hiddenInput = document.querySelector('input[name="id_producto"]');
                        if (hiddenInput) {
                            hiddenInput.remove();
                        }
                    }
                    
                    actualizarTablaProductos();
                } else {
                    showAlert(data.message, 'error');
                }
            })
            .catch(() => {
                showAlert('Error de conexión con el servidor', 'error');
            });
        }

        // Función para preview de logo de marca
        function previewMarcaLogo(event) {
            const file = event.target.files[0];
            const preview = document.getElementById('marca-logo-preview');
            
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.src = e.target.result;
                    preview.style.display = 'block';
                }
                reader.readAsDataURL(file);
            }
        }

        function editarProducto(id) {
            console.log('🔍 Editando producto ID:', id);
            
            fetch('admin/admin_obtener_producto.php?id=' + id)
                .then(response => {
                    console.log('📡 Respuesta obtener producto:', response.status);
                    if (!response.ok) {
                        throw new Error(`Error HTTP: ${response.status}`);
                    }
                    return response.json();
                })
                .then(data => {
                    console.log('✅ Datos del producto:', data);
                    
                    if (!data.success) {
                        throw new Error(data.message || 'Error al cargar producto');
                    }

                    if (!data.producto) {
                        throw new Error('No se encontraron datos del producto');
                    }

                    const producto = data.producto;
                    
                    // Llenar el formulario con los datos del producto
                    document.getElementById('nombre').value = producto.nombre || '';
                    document.getElementById('precio').value = producto.precio || 0;
                    document.getElementById('categoria').value = producto.categoria_id || '';
                    document.getElementById('marca').value = producto.marca_id || '';
                    document.getElementById('color').value = producto.color || '';
                    document.getElementById('descuento').value = producto.descuento || 0;
                    document.getElementById('descripcion').value = producto.descripcion || '';
                    
                    // Agregar campo hidden para el ID
                    let hiddenInput = document.querySelector('input[name="id_producto"]');
                    if (!hiddenInput) {
                        hiddenInput = document.createElement('input');
                        hiddenInput.type = 'hidden';
                        hiddenInput.name = 'id_producto';
                        document.getElementById('producto-form').appendChild(hiddenInput);
                    }
                    hiddenInput.value = id;
                    
                    // Cambiar texto del botón
                    const submitBtn = document.querySelector('#producto-form button[type="submit"]');
                    submitBtn.textContent = 'Actualizar Producto';
                    submitBtn.classList.remove('btn-primary');
                    submitBtn.classList.add('btn-success');
                    
                    // Cargar las tallas y stock específicos
                    if (producto.categoria_id) {
                        // Disparar el cambio de categoría para cargar las tallas
                        const categoriaSelect = document.getElementById('categoria');
                        categoriaSelect.dispatchEvent(new Event('change'));
                        
                        // Después de cargar las tallas, llenar los stocks
                        setTimeout(() => {
                            if (producto.stock_tallas) {
                                Object.keys(producto.stock_tallas).forEach(talla => {
                                    const input = document.querySelector(`input[name="stock_talla[${talla}]"]`);
                                    if (input) {
                                        input.value = producto.stock_tallas[talla];
                                    }
                                });
                            }
                        }, 1000);
                    }
                    
                    showAlert('✅ Producto cargado para edición', 'success');
                    showSection('productos');
                    
                    // Scroll al formulario
                    document.getElementById('productos').scrollIntoView({ behavior: 'smooth' });
                })
                .catch(error => {
                    console.error('❌ Error cargando producto:', error);
                    showAlert('Error al cargar producto: ' + error.message, 'error');
                });
        }

        // Función auxiliar para llenar el formulario
        function llenarFormularioEdicion(producto, id) {
            // Llenar el formulario con los datos del producto
            document.getElementById('nombre').value = producto.nombre || '';
            document.getElementById('precio').value = producto.precio || 0;
            document.getElementById('categoria').value = producto.categoria_id || '';
            document.getElementById('marca').value = producto.marca_id || '';
            document.getElementById('color').value = producto.color || '';
            document.getElementById('descuento').value = producto.descuento || 0;
            document.getElementById('descripcion').value = producto.descripcion || '';
            
            // Agregar campo hidden para el ID
            let hiddenInput = document.querySelector('input[name="id_producto"]');
            if (!hiddenInput) {
                hiddenInput = document.createElement('input');
                hiddenInput.type = 'hidden';
                hiddenInput.name = 'id_producto';
                document.getElementById('producto-form').appendChild(hiddenInput);
            }
            hiddenInput.value = id;
            
            // Cambiar texto del botón
            const submitBtn = document.querySelector('#producto-form button[type="submit"]');
            submitBtn.textContent = 'Actualizar Producto';
            submitBtn.classList.remove('btn-primary');
            submitBtn.classList.add('btn-success');
            
            showAlert('Producto cargado para edición', 'success');
            showSection('productos');
            
            // Scroll al formulario
            document.getElementById('productos').scrollIntoView({ behavior: 'smooth' });
        }

        // Función para verificar que todos los archivos existen
        function verificarArchivosProductos() {
            console.log('🔍 Verificando archivos de productos...');
            
            const archivos = [
                'admin/admin_obtener_productos.php', // LISTA - con S
                'admin/admin_obtener_producto.php',  // INDIVIDUAL - sin S  
                'admin/admin_editar_producto.php',
                'admin/admin_guardar_producto.php',
                'admin/admin_eliminar_producto.php'
            ];
            
            archivos.forEach(archivo => {
                fetch(archivo)
                    .then(response => {
                        if (response.ok) {
                            console.log(`✅ ${archivo} - EXISTE (${response.status})`);
                        } else {
                            console.log(`❌ ${archivo} - NO EXISTE (${response.status})`);
                        }
                    })
                    .catch(error => {
                        console.log(`❌ ${archivo} - ERROR: ${error.message}`);
                    });
            });
        }

        // Ejecutar al cargar
        document.addEventListener('DOMContentLoaded', function() {
            setTimeout(verificarArchivosProductos, 1000);
        });
        
        // Función para eliminar producto
        function eliminarProducto(id) {
            if (confirm('¿Estás seguro de que quieres eliminar este producto?')) {
                fetch('admin/admin_eliminar_producto.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `id_producto=${id}`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showAlert('✅ Producto eliminado correctamente', 'success');
                        actualizarTablaProductos();
                    } else {
                        showAlert(data.message, 'error');
                    }
                })
                .catch(() => {
                    showAlert('Error de conexión', 'error');
                });
            }
        }

        function gestionarImagenes(productoId) {
            // Crear modal para subir imágenes
            const modal = document.createElement('div');
            modal.className = 'modal';
            modal.style.cssText = `
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: rgba(0,0,0,0.5);
                display: flex;
                justify-content: center;
                align-items: center;
                z-index: 1000;
            `;
            
            modal.innerHTML = `
                <div class="modal-content" style="background: white; padding: 2rem; border-radius: 8px; max-width: 500px; width: 90%;">
                    <div style="display: flex; justify-content: between; align-items: center; margin-bottom: 1rem;">
                        <h3>Gestionar Imágenes del Producto</h3>
                        <button onclick="this.closest('.modal').remove()" style="background: none; border: none; font-size: 1.5rem; cursor: pointer;">×</button>
                    </div>
                    
                    <form id="form-subir-imagen" enctype="multipart/form-data">
                        <input type="hidden" name="producto_id" value="${productoId}">
                        
                        <div class="form-group">
                            <label>Seleccionar Imagen</label>
                            <input type="file" name="imagen" accept="image/*" required 
                                style="width: 100%; padding: 0.5rem; border: 1px solid #ddd; border-radius: 4px;">
                        </div>
                        
                        <div class="form-group" style="margin: 1rem 0;">
                            <label style="display: flex; align-items: center; gap: 0.5rem;">
                                <input type="checkbox" name="es_principal" value="1">
                                <span>Establecer como imagen principal</span>
                            </label>
                        </div>
                        
                        <button type="submit" class="btn btn-primary" style="width: 100%;">Subir Imagen</button>
                    </form>
                    
                    <div id="imagenes-actuales" style="margin-top: 2rem;">
                        <h4>Imágenes Actuales</h4>
                        <div id="lista-imagenes" style="margin-top: 1rem;">
                            Cargando imágenes...
                        </div>
                    </div>
                </div>
            `;
            
            document.body.appendChild(modal);
            
            // Configurar el formulario
            const form = modal.querySelector('#form-subir-imagen');
            form.addEventListener('submit', function(e) {
                e.preventDefault();
                subirImagen(productoId, new FormData(this));
            });
            
            // Cargar imágenes actuales
            cargarImagenesProducto(productoId);
            
            // Cerrar modal al hacer clic fuera
            modal.addEventListener('click', function(e) {
                if (e.target === modal) {
                    modal.remove();
                }
            });
        }

        function subirImagen(productoId, formData) {
            fetch('admin/admin_subir_imagen.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert('✅ Imagen subida correctamente', 'success');
                    cargarImagenesProducto(productoId);
                    document.querySelector('#form-subir-imagen').reset();
                } else {
                    showAlert('❌ ' + data.message, 'error');
                }
            })
            .catch(error => {
                showAlert('❌ Error de conexión: ' + error.message, 'error');
            });
        }

        function eliminarImagen(imagenId, productoId) {
            if (confirm('¿Estás seguro de que quieres eliminar esta imagen?')) {
                fetch('admin/admin_eliminar_imagen.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `id_imagen=${imagenId}`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showAlert('✅ Imagen eliminada correctamente', 'success');
                        cargarImagenesProducto(productoId);
                    } else {
                        showAlert('❌ ' + data.message, 'error');
                    }
                })
                .catch(() => {
                    showAlert('❌ Error de conexión', 'error');
                });
            }
        }

        // ========== FUNCIONES DE CONFIGURACIÓN DE PÁGINA ==========
        function cargarConfiguraciones() {
        console.log('⚙️ cargarConfiguraciones() INICIADA');
        console.log('📍 URL de fetch: admin/admin_obtener_configuracion.php');
            
            fetch('admin/admin_obtener_configuracion.php')
                .then(response => response.json())
                .then(data => {
                    if (!data.success) {
                        throw new Error(data.message);
                    }
                    
                    const container = document.getElementById('configuraciones-container');
                    container.innerHTML = '';
                    
                    // Agrupar configuraciones por tipo
                    const widgets = data.configuraciones.filter(c => c.clave.startsWith('widget_'));
                    const settings = data.configuraciones.filter(c => !c.clave.startsWith('widget_'));
                    
                    // Renderizar widgets
                    if (widgets.length > 0) {
                        widgets.forEach(config => {
                            const widgetCard = crearTarjetaWidget(config);
                            container.appendChild(widgetCard);
                        });
                    }
                    
                    // Renderizar configuraciones adicionales
                    if (settings.length > 0) {
                        const settingsDiv = document.createElement('div');
                        settingsDiv.style.cssText = 'grid-column: 1 / -1; margin-top: 1rem; padding-top: 1rem; border-top: 2px solid #e0e0e0;';
                        settingsDiv.innerHTML = '<h4 style="margin-bottom: 1rem;">⚙️ Configuraciones Adicionales</h4>';
                        
                        const settingsGrid = document.createElement('div');
                        settingsGrid.style.cssText = 'display: grid; gap: 1rem;';
                        
                        settings.forEach(config => {
                            const settingItem = crearItemConfiguracion(config);
                            settingsGrid.appendChild(settingItem);
                        });
                        
                        settingsDiv.appendChild(settingsGrid);
                        container.appendChild(settingsDiv);
                    }
                    
                    console.log('✅ Configuraciones cargadas');
                })
                .catch(error => {
                    console.error('❌ Error cargando configuraciones:', error);
                    document.getElementById('configuraciones-container').innerHTML = `
                        <div style="text-align: center; padding: 2rem; color: #e74c3c;">
                            <i class="fas fa-exclamation-triangle" style="font-size: 2rem;"></i>
                            <p>Error al cargar configuraciones: ${error.message}</p>
                        </div>
                    `;
                });
        }

        function crearTarjetaWidget(config) {
            const card = document.createElement('div');
            card.style.cssText = `
                background: ${config.valor ? '#f0f9ff' : '#f8f9fa'};
                border: 2px solid ${config.valor ? '#3b82f6' : '#dee2e6'};
                border-radius: 12px;
                padding: 1.5rem;
                transition: all 0.3s ease;
            `;
            
            // Obtener icono y título personalizado según el widget
            let icon = '🔲';
            let titulo = config.descripcion;
            let subtitulo = '';
            
            if (config.clave === 'widget_hot_sale') {
                icon = '🔥';
                titulo = 'HOT SALE';
                subtitulo = 'Productos con descuentos destacados (+30%)';
            } else if (config.clave === 'widget_destacados') {
                icon = '⭐';
                titulo = 'Productos Destacados';
                subtitulo = 'Los productos más populares de tu tienda';
            }
            
            card.innerHTML = `
                <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 1rem;">
                    <div>
                        <div style="font-size: 2rem; margin-bottom: 0.5rem;">${icon}</div>
                        <h4 style="margin: 0; color: #333;">${titulo}</h4>
                        <p style="margin: 0.5rem 0 0 0; color: #666; font-size: 0.9rem;">${subtitulo}</p>
                    </div>
                    <label class="switch">
                        <input type="checkbox" 
                            id="config-${config.id_config}" 
                            data-clave="${config.clave}"
                            ${config.valor ? 'checked' : ''}
                            onchange="toggleConfiguracion('${config.clave}', this.checked)">
                        <span class="slider round"></span>
                    </label>
                </div>
                <div style="margin-top: 1rem; padding-top: 1rem; border-top: 1px solid #dee2e6;">
                    <span class="badge ${config.valor ? 'badge-success' : 'badge-secondary'}">
                        ${config.valor ? '✓ Activo' : '○ Desactivado'}
                    </span>
                </div>
            `;
            
            return card;
        }

        function crearItemConfiguracion(config) {
            const item = document.createElement('div');
            item.style.cssText = 'background: white; padding: 1rem; border-radius: 8px; border: 1px solid #dee2e6;';
            
            let inputHtml = '';
            if (config.tipo === 'number') {
                inputHtml = `
                    <input type="number" 
                        id="config-${config.id_config}"
                        value="${config.valor}"
                        onchange="actualizarConfiguracion('${config.clave}', this.value)"
                        style="width: 100px; padding: 0.5rem; border: 1px solid #ddd; border-radius: 4px;">
                `;
            } else if (config.tipo === 'text') {
                inputHtml = `
                    <input type="text" 
                        id="config-${config.id_config}"
                        value="${config.valor}"
                        onchange="actualizarConfiguracion('${config.clave}', this.value)"
                        style="width: 100%; padding: 0.5rem; border: 1px solid #ddd; border-radius: 4px;">
                `;
            }
            
            item.innerHTML = `
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <div style="flex: 1;">
                        <strong>${config.descripcion}</strong>
                        <div style="font-size: 0.85rem; color: #666; margin-top: 0.25rem;">
                            ${config.clave}
                        </div>
                    </div>
                    <div>
                        ${inputHtml}
                    </div>
                </div>
            `;
            
            return item;
        }

        function toggleConfiguracion(clave, activo) {
            const valor = activo ? '1' : '0';
            actualizarConfiguracion(clave, valor);
        }

        function actualizarConfiguracion(clave, valor) {
            console.log(`📝 Actualizando ${clave} = ${valor}`);
            
            const formData = new FormData();
            formData.append('clave', clave);
            formData.append('valor', valor);
            
            fetch('admin/admin_actualizar_configuracion.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert('✅ Configuración actualizada correctamente', 'success');
                    // Recargar configuraciones para reflejar cambios
                    setTimeout(() => cargarConfiguraciones(), 500);
                } else {
                    showAlert('❌ ' + data.message, 'error');
                }
            })
            .catch(error => {
                showAlert('❌ Error de conexión: ' + error.message, 'error');
            });
        }


        function establecerPrincipal(imagenId, productoId) {
            fetch('admin/admin_establecer_principal.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `id_imagen=${imagenId}&producto_id=${productoId}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert('✅ Imagen establecida como principal', 'success');
                    cargarImagenesProducto(productoId);
                } else {
                    showAlert('❌ ' + data.message, 'error');
                }
            })
            .catch(() => {
                showAlert('❌ Error de conexión', 'error');
            });
        }

        function cargarImagenesProducto(productoId) {
            fetch(`admin/admin_obtener_imagenes.php?producto_id=${productoId}`)
            .then(response => {
                if (!response.ok) {
                    throw new Error(`Error HTTP: ${response.status}`);
                }
                return response.json();
            })
            .then(data => {
                const container = document.getElementById('lista-imagenes');
                
                if (data.success && data.imagenes && data.imagenes.length > 0) {
                    let html = '<div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 1rem;">';
                    
                    data.imagenes.forEach(imagen => {
                        html += `
                            <div style="border: 1px solid #ddd; padding: 0.5rem; border-radius: 4px; text-align: center;">
                                <img src="data:${imagen.mime_type};base64,${imagen.imagen_data}" 
                                    style="max-width: 100%; max-height: 100px; object-fit: contain;">
                                <div style="margin-top: 0.5rem;">
                                    ${imagen.es_principal == 1 ? '<span class="badge badge-success" style="background: #28a745; color: white; padding: 0.2rem 0.5rem; border-radius: 4px; font-size: 0.8rem;">Principal</span>' : ''}
                                    <button onclick="eliminarImagen(${imagen.id_imagen}, ${productoId})" 
                                            class="btn btn-danger" 
                                            style="padding: 0.2rem 0.5rem; font-size: 0.8rem; margin-top: 0.5rem;">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                    ${imagen.es_principal == 0 ? `
                                    <button onclick="establecerPrincipal(${imagen.id_imagen}, ${productoId})" 
                                            class="btn btn-primary" 
                                            style="padding: 0.2rem 0.5rem; font-size: 0.8rem; margin-top: 0.5rem;">
                                        <i class="fas fa-star"></i>
                                    </button>
                                    ` : ''}
                                </div>
                            </div>
                        `;
                    });
                    
                    html += '</div>';
                    container.innerHTML = html;
                } else {
                    container.innerHTML = '<p style="color: #666; text-align: center;">No hay imágenes para este producto</p>';
                }
            })
            .catch(error => {
                console.error('Error cargando imágenes:', error);
                document.getElementById('lista-imagenes').innerHTML = '<p style="color: red;">Error al cargar imágenes: ' + error.message + '</p>';
            });
        }

        // ========== FUNCIONES DE CATEGORÍAS ==========
        let categoriaEditandoId = null;

        function agregarCategoria(event) {
            event.preventDefault();
            const form = document.getElementById('categoria-form');
            const formData = new FormData(form);
            
            if (categoriaEditandoId) {
                formData.append('id_categoria', categoriaEditandoId);
            }
            
            const url = categoriaEditandoId ? 'admin/admin_editar_categoria.php' : 'admin/admin_guardar_categoria.php';
            
            fetch(url, {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert(categoriaEditandoId ? '✅ Categoría actualizada correctamente' : '✅ Categoría agregada correctamente', 'success');
                    form.reset();
                    categoriaEditandoId = null;
                    
                    const submitBtn = form.querySelector('button[type="submit"]');
                    submitBtn.textContent = 'Agregar Categoría';
                    submitBtn.classList.remove('btn-success');
                    submitBtn.classList.add('btn-primary');
                    
                    actualizarTablaCategorias();
                    actualizarSelectCategorias();
                } else {
                    showAlert(data.message, 'error');
                }
            })
            .catch(() => {
                showAlert('Error de conexión con el servidor', 'error');
            });
        }

        function actualizarSelectCategorias() {
            fetch('admin/admin_obtener_categorias.php')
                .then(response => response.json())
                .then(categorias => {
                    const select = document.getElementById('categoria');
                    select.innerHTML = '<option value="">Seleccionar categoría</option>';
                    
                    categorias.forEach(categoria => {
                        const option = document.createElement('option');
                        option.value = categoria.id_categoria;
                        option.textContent = categoria.nombre;
                        select.appendChild(option);
                    });
                });
        }

        function actualizarTablaCategorias() {
            fetch('admin/admin_obtener_categorias.php')
                .then(response => response.json())
                .then(categorias => {
                    const tbody = document.getElementById('categorias-table');
                    tbody.innerHTML = '';

                    if (categorias.length === 0) {
                        tbody.innerHTML = '<tr><td colspan="6" style="text-align: center; color: #666;">No hay categorías registradas</td></tr>';
                        return;
                    }

                    categorias.forEach(categoria => {
                        const row = document.createElement('tr');
                        row.innerHTML = `
                            <td>${categoria.id_categoria}</td>
                            <td>${categoria.nombre}</td>
                            <td>${categoria.tipo}</td>
                            <td>${categoria.descripcion || 'N/A'}</td>
                            <td><span class="badge ${categoria.activa == 1 ? 'badge-success' : 'badge-danger'}">${categoria.activa == 1 ? 'Activa' : 'Inactiva'}</span></td>
                            <td>
                                <div style="display: flex; gap: 0.3rem;">
                                    <button class="btn btn-primary" onclick="editarCategoria(${categoria.id_categoria})" style="padding: 0.3rem 0.8rem; font-size: 0.8rem;">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="btn btn-danger" onclick="eliminarCategoria(${categoria.id_categoria})" style="padding: 0.3rem 0.8rem; font-size: 0.8rem;">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        `;
                        tbody.appendChild(row);
                    });
                });
        }

        function editarCategoria(id) {
            fetch('admin/admin_obtener_categorias.php')
                .then(response => response.json())
                .then(categorias => {
                    const categoria = categorias.find(c => c.id_categoria == id);
                    if (categoria) {
                        document.getElementById('cat-nombre').value = categoria.nombre;
                        document.getElementById('cat-tipo').value = categoria.tipo;
                        document.getElementById('cat-descripcion').value = categoria.descripcion || '';
                        
                        categoriaEditandoId = id;
                        
                        const submitBtn = document.querySelector('#categoria-form button[type="submit"]');
                        submitBtn.textContent = 'Actualizar Categoría';
                        submitBtn.classList.remove('btn-primary');
                        submitBtn.classList.add('btn-success');
                        
                        showAlert('Categoría cargada para edición', 'success');
                    }
                });
        }

        function eliminarCategoria(id) {
            if (confirm('¿Estás seguro de que quieres eliminar esta categoría?')) {
                fetch('admin/admin_eliminar_categoria.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `id_categoria=${id}`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showAlert('✅ Categoría eliminada correctamente', 'success');
                        actualizarTablaCategorias();
                        actualizarSelectCategorias();
                    } else {
                        showAlert(data.message, 'error');
                    }
                })
                .catch(() => {
                    showAlert('Error de conexión con el servidor', 'error');
                });
            }
        }

        // ========== FUNCIONES DE MARCAS ==========
        let marcaEditandoId = null;

        function agregarMarca(event) {
            event.preventDefault();
            
            const form = document.getElementById('marca-form');
            const formData = new FormData(form);
            
            // Determinar si es edición o creación
            const idMarca = formData.get('id_marca');
            const url = idMarca ? 'admin/admin_editar_marca.php' : 'admin/admin_guardar_marca.php';
            
            fetch(url, {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert(idMarca ? '✅ Marca actualizada correctamente' : '✅ Marca agregada correctamente', 'success');
                    form.reset();
                    document.getElementById('marca-logo-preview').style.display = 'none';
                    
                    // Restaurar botón si era edición
                    if (idMarca) {
                        cancelarEdicionMarca();
                    }
                    
                    actualizarTablaMarcas();
                } else {
                    showAlert(data.message, 'error');
                }
            })
            .catch(() => {
                showAlert('Error de conexión con el servidor', 'error');
            });
        }

        function actualizarSelectMarcas() {
            console.log('🔍 Cargando marcas para select...');
            
            fetch('admin/admin_obtener_marcas.php')
                .then(response => {
                    if (!response.ok) {
                        throw new Error(`Error HTTP: ${response.status}`);
                    }
                    return response.json();
                })
                .then(data => {
                    console.log('📊 Datos para select:', data);
                    
                    const select = document.getElementById('marca');
                    if (!select) {
                        console.error('❌ No se encontró el select con id marca');
                        return;
                    }
                    
                    select.innerHTML = '<option value="">Seleccionar marca</option>';
                    
                    // VALIDACIÓN ROBUSTA - ESTA ES PROBABLEMENTE LA LÍNEA 1058
                    if (data && data.success && Array.isArray(data.marcas)) {
                        data.marcas.forEach((marca, index) => {
                            console.log(`Agregando marca ${index} al select:`, marca);
                            const option = document.createElement('option');
                            option.value = marca.id_marca || '';
                            option.textContent = marca.nombre || 'Sin nombre';
                            select.appendChild(option);
                        });
                        
                        console.log('✅ Select de marcas actualizado');
                    } else {
                        console.error('❌ Error en datos de marcas para select:', data);
                        // Agregar opción por defecto si hay error
                        const option = document.createElement('option');
                        option.value = '';
                        option.textContent = 'Error cargando marcas';
                        select.appendChild(option);
                    }
                })
                .catch(error => {
                    console.error('❌ Error cargando select de marcas:', error);
                    
                    const select = document.getElementById('marca');
                    if (select) {
                        select.innerHTML = '<option value="">Error cargando marcas</option>';
                    }
                });
        }



        function actualizarTablaMarcas() {
            console.log('🔍 Cargando marcas...');
            
            fetch('admin/admin_obtener_marcas.php')
                .then(response => {
                    console.log('📡 Respuesta marcas:', response.status);
                    if (!response.ok) {
                        throw new Error(`Error HTTP: ${response.status}`);
                    }
                    return response.json();
                })
                .then(data => {
                    console.log('✅ Datos recibidos:', data);
                    
                    // VALIDACIÓN ROBUSTA - EVITA EL ERROR
                    if (!data || typeof data !== 'object') {
                        console.error('❌ Data no es un objeto:', data);
                        throw new Error('Respuesta inválida del servidor');
                    }
                    
                    if (!data.success) {
                        console.error('❌ Success es false:', data.message);
                        throw new Error(data.message || 'Error al cargar marcas');
                    }

                    // ASEGURAR QUE marcas ES UN ARRAY - ESTA ES LA LÍNEA CLAVE
                    const marcas = Array.isArray(data.marcas) ? data.marcas : [];
                    console.log(`📊 Marcas a mostrar: ${marcas.length}`, marcas);

                    const tbody = document.getElementById('marcas-table');
                    if (!tbody) {
                        console.error('❌ No se encontró el tbody con id marcas-table');
                        return;
                    }
                    
                    tbody.innerHTML = '';

                    if (marcas.length === 0) {
                        tbody.innerHTML = '<tr><td colspan="6" style="text-align: center; color: #666;">No hay marcas registradas</td></tr>';
                        return;
                    }

                    // USAR forEach CON EL ARRAY GARANTIZADO - ESTA ES PROBABLEMENTE LA LÍNEA 1003
                    marcas.forEach((marca, index) => {
                        console.log(`Procesando marca ${index}:`, marca);
                        
                        const row = document.createElement('tr');
                        
                        // Validar que marca tenga las propiedades necesarias
                        const id = marca.id_marca || 0;
                        const nombre = marca.nombre || 'N/A';
                        const descripcion = marca.descripcion || 'N/A';
                        const activa = marca.activa || 0;
                        
                        // Mostrar logo si existe
                        let logoHtml = 'N/A';
                        if (marca.logo_data && marca.logo_data !== 'null') {
                            logoHtml = `<img src="data:${marca.mime_type || 'image/jpeg'};base64,${marca.logo_data}" 
                                        alt="Logo ${nombre}" 
                                        style="max-width:60px; max-height:40px; object-fit:contain;">`;
                        }
                        
                        row.innerHTML = `
                            <td>${id}</td>
                            <td>${nombre}</td>
                            <td>${descripcion}</td>
                            <td>${logoHtml}</td>
                            <td><span class="badge ${activa == 1 ? 'badge-success' : 'badge-danger'}">${activa == 1 ? 'Activa' : 'Inactiva'}</span></td>
                            <td>
                                <div style="display: flex; gap: 0.3rem;">
                                    <button class="btn btn-primary" onclick="editarMarca(${id})" style="padding: 0.3rem 0.8rem; font-size: 0.8rem;">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="btn btn-danger" onclick="eliminarMarca(${id})" style="padding: 0.3rem 0.8rem; font-size: 0.8rem;">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        `;
                        tbody.appendChild(row);
                    });
                    
                    console.log('✅ Tabla de marcas actualizada correctamente');
                })
                .catch(error => {
                    console.error('❌ Error cargando marcas:', error);
                    showAlert('Error al cargar marcas: ' + error.message, 'error');
                    
                    // Mostrar tabla vacía en caso de error
                    const tbody = document.getElementById('marcas-table');
                    if (tbody) {
                        tbody.innerHTML = '<tr><td colspan="6" style="text-align: center; color: #666;">Error al cargar marcas</td></tr>';
                    }
                });
        }

        function editarMarca(id) {
            console.log('🔍 Editando marca ID:', id);
            
            // En lugar de cargar TODAS las marcas, cargar solo la marca específica
            fetch('admin/admin_obtener_marca.php?id=' + id) // Nuevo endpoint para una marca específica
                .then(response => {
                    console.log('📡 Respuesta obtener marca:', response.status);
                    if (!response.ok) {
                        // Si no existe el endpoint individual, cargar todas y filtrar
                        console.log('❌ Endpoint individual no existe, cargando todas las marcas...');
                        return fetch('admin/admin_obtener_marcas.php');
                    }
                    return response.json();
                })
                .then(data => {
                    console.log('✅ Datos recibidos:', data);
                    
                    let marca = null;
                    
                    // Si es respuesta del endpoint individual
                    if (data && data.success && data.marca) {
                        marca = data.marca;
                    } 
                    // Si es respuesta del endpoint de todas las marcas
                    else if (Array.isArray(data)) {
                        marca = data.find(m => m.id_marca == id);
                    }
                    // Si es respuesta con estructura {success: true, marcas: [...]}
                    else if (data && data.success && Array.isArray(data.marcas)) {
                        marca = data.marcas.find(m => m.id_marca == id);
                    }
                    // Si es respuesta directa del endpoint individual
                    else if (data && data.id_marca) {
                        marca = data;
                    }
                    
                    if (marca) {
                        llenarFormularioMarca(marca, id);
                    } else {
                        throw new Error('Marca no encontrada');
                    }
                })
                .catch(error => {
                    console.error('❌ Error cargando marca:', error);
                    showAlert('Error al cargar marca: ' + error.message, 'error');
                });
        }

        // Función auxiliar para llenar el formulario de marca
        function llenarFormularioMarca(marca, id) {
            console.log('📝 Llenando formulario con marca:', marca);
            
            document.getElementById('marca-nombre').value = marca.nombre || '';
            document.getElementById('marca-descripcion').value = marca.descripcion || '';
            
            // Mostrar logo actual si existe
            const preview = document.getElementById('marca-logo-preview');
            if (marca.logo_data && marca.logo_data !== 'null') {
                preview.src = `data:${marca.mime_type || 'image/jpeg'};base64,${marca.logo_data}`;
                preview.style.display = 'block';
            } else {
                preview.style.display = 'none';
            }
            
            // Cambiar texto del botón
            const submitBtn = document.querySelector('#marca-form button[type="submit"]');
            submitBtn.textContent = 'Actualizar Marca';
            submitBtn.classList.remove('btn-primary');
            submitBtn.classList.add('btn-success');
            
            // Agregar campo hidden para ID
            let hiddenInput = document.querySelector('input[name="id_marca"]');
            if (!hiddenInput) {
                hiddenInput = document.createElement('input');
                hiddenInput.type = 'hidden';
                hiddenInput.name = 'id_marca';
                document.getElementById('marca-form').appendChild(hiddenInput);
            }
            hiddenInput.value = id;
            
            showAlert('Marca cargada para edición', 'success');
            
            // Scroll al formulario de marcas
            document.getElementById('marcas').scrollIntoView({ behavior: 'smooth' });
        }

        function cancelarEdicionMarca() {
            document.getElementById('marca-form').reset();
            document.getElementById('marca-logo-preview').style.display = 'none';
            
            const submitBtn = document.querySelector('#marca-form button[type="submit"]');
            submitBtn.textContent = 'Agregar Marca';
            submitBtn.classList.remove('btn-success');
            submitBtn.classList.add('btn-primary');
            
            const hiddenInput = document.querySelector('input[name="id_marca"]');
            if (hiddenInput) {
                hiddenInput.remove();
            }
            
            showAlert('Edición cancelada', 'info');
        }

        function eliminarMarca(id) {
            if (confirm('¿Estás seguro de que quieres eliminar esta marca?')) {
                fetch('admin/admin_eliminar_marca.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `id_marca=${id}`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showAlert('<i class="fa fa-check" aria-hidden="true"></i> Marca eliminada correctamente', 'success');
                        actualizarTablaMarcas();
                        actualizarSelectMarcas();
                    } else {
                        showAlert(data.message, 'error');
                    }
                })
                .catch(() => {
                    showAlert('Error de conexión', 'error');
                });
            }
        }

        function verificarArchivosMarcas() {
            console.log('🔍 Verificando archivos de marcas...');
            
            const archivos = [
                'admin/admin_obtener_marcas.php', // Para lista (CON S)
                'admin/admin_obtener_marca.php',  // Para individual (SIN S) - OPCIONAL
                'admin/admin_editar_marca.php',
                'admin/admin_guardar_marca.php',
                'admin/admin_eliminar_marca.php'
            ];
            
            archivos.forEach(archivo => {
                fetch(archivo)
                    .then(response => {
                        if (response.ok) {
                            console.log(`✅ ${archivo} - EXISTE (${response.status})`);
                        } else {
                            console.log(`❌ ${archivo} - NO EXISTE (${response.status})`);
                        }
                    })
                    .catch(error => {
                        console.log(`❌ ${archivo} - ERROR: ${error.message}`);
                    });
            });
        }

        // Ejecutar al cargar
        document.addEventListener('DOMContentLoaded', function() {
            setTimeout(verificarArchivosMarcas, 1000);
        });
        // Cargar configuraciones cuando se muestre la sección
        const navConfiguracion = document.querySelector('.nav-item[onclick*="configuracion"]');
        if (navConfiguracion) {
            navConfiguracion.addEventListener('click', function() {
                setTimeout(() => cargarConfiguraciones(), 300);
            });
        }

        // ========== FUNCIONES DE USUARIOS ==========
        function actualizarTablaUsuarios() {
            fetch('admin/admin_obtener_usuarios.php')
                .then(response => response.json())
                .then(data => {
                    if (!data.success) {
                        showAlert('Error al cargar usuarios: ' + data.message, 'error');
                        return;
                    }

                    const tbody = document.getElementById('usuarios-table');
                    tbody.innerHTML = '';

                    if (data.usuarios.length === 0) {
                        tbody.innerHTML = '<tr><td colspan="7" style="text-align: center; color: #666;">No hay usuarios registrados</td></tr>';
                        return;
                    }

                    data.usuarios.forEach(usuario => {
                        const row = document.createElement('tr');
                        
                        const tipo = usuario.rol === 'admin' ? 'admin' : 'cliente';
                        
                        let ultimoLogin = 'Nunca';
                        if (usuario.ultimo_login) {
                            const fecha = new Date(usuario.ultimo_login);
                            ultimoLogin = fecha.toLocaleString('es-ES');
                        }
                        
                        const nombreCompleto = (usuario.nombre || '') + (usuario.apellido ? ' ' + usuario.apellido : '');
                        const nombreDisplay = nombreCompleto.trim() || usuario.email || 'N/A';
                        
                        row.innerHTML = `
                            <td>${usuario.id_usuario}</td>
                            <td>${nombreDisplay}</td>
                            <td>${usuario.email}</td>
                            <td>
                                <span class="badge ${usuario.rol === 'admin' ? 'badge-primary' : 'badge-secondary'}">
                                    ${usuario.rol}
                                </span>
                            </td>
                            <td>
                                <span class="badge ${usuario.activo == 1 ? 'badge-success' : 'badge-danger'}">
                                    ${usuario.activo == 1 ? 'Activo' : 'Inactivo'}
                                </span>
                            </td>
                            <td>${ultimoLogin}</td>
                            <td>
                                <button class="btn btn-primary" onclick="editarUsuario(${usuario.id_usuario})" style="padding: 0.3rem 1rem; font-size: 0.8rem;">Editar</button>
                                <button class="btn btn-danger" onclick="eliminarUsuario(${usuario.id_usuario}, '${tipo}')" style="padding: 0.3rem 1rem; font-size: 0.8rem;">Eliminar</button>
                            </td>
                        `;
                        tbody.appendChild(row);
                    });

                    document.getElementById('total-usuarios').textContent = data.usuarios.length;
                })
                .catch(error => {
                    console.error('Error:', error);
                    showAlert('Error de conexión al cargar usuarios', 'error');
                });
        }

        function editarUsuario(id) {
            fetch('admin/admin_obtener_usuarios.php')
                .then(response => response.json())
                .then(data => {
                    if (!data.success) {
                        showAlert('Error al cargar usuario', 'error');
                        return;
                    }
                    
                    const usuario = data.usuarios.find(u => u.id_usuario == id);
                    if (usuario) {
                        document.getElementById('edit-user-id').value = usuario.id_usuario;
                        document.getElementById('edit-nombre').value = usuario.nombre || '';
                        document.getElementById('edit-apellido').value = usuario.apellido || '';
                        document.getElementById('edit-email').value = usuario.email;
                        document.getElementById('edit-rol').value = usuario.rol;
                        document.getElementById('edit-activo').value = usuario.activo;
                        document.getElementById('edit-cambiar-password').checked = false;
                        document.getElementById('password-field').style.display = 'none';
                        document.getElementById('edit-password').value = '';
                        
                        document.getElementById('modal-editar-usuario').style.display = 'block';
                    }
                })
                .catch(() => {
                    showAlert('Error de conexión', 'error');
                });
        }

        function cerrarModalUsuario() {
            document.getElementById('modal-editar-usuario').style.display = 'none';
        }

        function togglePasswordField() {
            const checkbox = document.getElementById('edit-cambiar-password');
            const passwordField = document.getElementById('password-field');
            const passwordInput = document.getElementById('edit-password');
            
            if (checkbox.checked) {
                passwordField.style.display = 'block';
                passwordInput.required = true;
            } else {
                passwordField.style.display = 'none';
                passwordInput.required = false;
                passwordInput.value = '';
            }
        }

        function guardarEdicionUsuario(event) {
            event.preventDefault();
            
            const formData = new FormData(event.target);
            
            fetch('admin/admin_editar_usuario.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert('✅ Usuario actualizado correctamente', 'success');
                    cerrarModalUsuario();
                    actualizarTablaUsuarios();
                } else {
                    showAlert(data.message, 'error');
                }
            })
            .catch(() => {
                showAlert('Error de conexión', 'error');
            });
        }

        function eliminarUsuario(id, tipo) {
            if (!confirm('¿Estás seguro de que quieres eliminar este usuario?')) {
                return;
            }
            
            fetch('admin/admin_eliminar_usuario.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `id_usuario=${id}&tipo=${tipo}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert('✅ Usuario eliminado correctamente', 'success');
                    actualizarTablaUsuarios();
                } else {
                    showAlert(data.message, 'error');
                }
            })
            .catch(() => {
                showAlert('Error de conexión', 'error');
            });
        }

        // Cerrar modal al hacer clic fuera
        window.onclick = function(event) {
            const modal = document.getElementById('modal-editar-usuario');
            if (event.target == modal) {
                cerrarModalUsuario();
            }
        }

        // ========== FUNCIONES DE ESTADÍSTICAS ==========
        function actualizarEstadisticas() {
            // Las estadísticas se actualizan automáticamente al cargar los datos
            document.getElementById('total-pedidos').textContent = pedidos.length;
            
            const ventasMes = pedidos.reduce((total, pedido) => total + pedido.total, 0);
            document.getElementById('ventas-mes').textContent = `${ventasMes.toFixed(2)}`;
        }

        // ========== FUNCIONES PARA IMÁGENES ==========
        function previewImage(event) {
            const file = event.target.files[0];
            const preview = document.getElementById('image-preview');
            
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.src = e.target.result;
                    preview.style.display = 'block';
                }
                reader.readAsDataURL(file);
            }
        }

        function previewUploadImage(event) {
            const file = event.target.files[0];
            const preview = document.getElementById('upload-preview');
            
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.innerHTML = `<img src="${e.target.result}" style="max-width: 100%; max-height: 300px; border-radius: 8px;">`;
                }
                reader.readAsDataURL(file);
            }
        }

        // ========== MANEJO RESPONSIVE ==========
        window.addEventListener('resize', function() {
            if (window.innerWidth > 768) {
                document.querySelector('.sidebar').classList.remove('open');
            }
        });
    </script>
</body>
</html>