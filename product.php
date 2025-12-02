<?php
require_once 'conexion.php';
require_once 'auth.php';

$id_producto = isset($_GET['id']) ? intval($_GET['id']) : 0;
$producto = null;
$imagenes = [];
$talles_disponibles = [];
$en_wishlist = false;

if ($id_producto > 0) {
    $database = new Database();
    $conn = $database->getConnection();
    
    if ($conn) {
        // Obtener producto
        $stmt = $conn->prepare("SELECT 
                p.*, 
                c.nombre as categoria_nombre, 
                m.nombre as marca_nombre,
                CASE 
                    WHEN p.precio_oferta > 0 AND p.precio > p.precio_oferta 
                    THEN ROUND(((p.precio - p.precio_oferta) / p.precio) * 100)
                    ELSE 0 
                END as descuento_calculado
            FROM productos p
            LEFT JOIN categoria c ON p.categoria_id_categoria = c.id_categoria
            LEFT JOIN marca m ON p.marca_id_marca = m.id_marca
            WHERE p.id_productos = ? AND p.activo = 1");
        $stmt->bind_param("i", $id_producto);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $producto = $result->fetch_assoc();
            
            // Verificar si está en wishlist
            if (isset($_SESSION['id_usuario'])) {
                $stmt_wishlist = $conn->prepare("SELECT id_wishlist FROM wishlist WHERE id_usuario = ? AND id_producto = ?");
                $stmt_wishlist->bind_param("ii", $_SESSION['id_usuario'], $id_producto);
                $stmt_wishlist->execute();
                $result_wishlist = $stmt_wishlist->get_result();
                $en_wishlist = $result_wishlist->num_rows > 0;
                $stmt_wishlist->close();
            }
            
            // Obtener imágenes del producto desde tabla de imágenes
            $stmt_img = $conn->prepare("SELECT id_imagen, imagen_data, mime_type, es_principal 
                                        FROM producto_imagenes 
                                        WHERE producto_id = ? 
                                        ORDER BY es_principal DESC, id_imagen ASC");
            $stmt_img->bind_param("i", $id_producto);
            $stmt_img->execute();
            $result_img = $stmt_img->get_result();
            
            while ($img = $result_img->fetch_assoc()) {
                $imagenes[] = $img;
            }
            $stmt_img->close();
            
            // DEBUG: Ver qué imágenes se están recuperando
            error_log("Imágenes encontradas para producto $id_producto: " . count($imagenes));
            
            // Si no hay imágenes en tabla separada, usar imagen por defecto
            if (empty($imagenes)) {
                error_log("No hay imágenes en producto_imagenes para producto $id_producto");
            }
            
            // Obtener talles disponibles
            $stmt_talles = $conn->prepare("SELECT talla, stock 
                                         FROM producto_tallas_stock 
                                         WHERE producto_id = ? AND stock > 0 
                                         ORDER BY talla");
            $stmt_talles->bind_param("i", $id_producto);
            $stmt_talles->execute();
            $result_talles = $stmt_talles->get_result();
            
            while ($talla = $result_talles->fetch_assoc()) {
                $talles_disponibles[] = [
                    'nombre_talle' => trim($talla['talla']),
                    'cantidad_disponible' => $talla['stock']
                ];
            }
            $stmt_talles->close();
        }
        
        $stmt->close();
        $conn->close();
    }
}

if (!$producto) {
    header("Location: index.php");
    exit;
}

require_once 'header.php';

$precioOriginal = floatval($producto['precio']);
$precioOferta = floatval($producto['precio_oferta'] ?? 0);
$descuentoCalculado = intval($producto['descuento_calculado'] ?? 0);
$precioFinal = $precioOferta > 0 ? $precioOferta : $precioOriginal;
?>

<style>
.producto-galeria {
    position: relative;
}

.btn-wishlist-producto {
    position: absolute;
    top: 15px;
    right: 15px;
    width: 50px;
    height: 50px;
    border-radius: 50%;
    background: white;
    border: 2px solid #e0e0e0;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.3s ease;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    z-index: 10;
}

.btn-wishlist-producto:hover {
    transform: scale(1.1);
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
}

.btn-wishlist-producto i {
    font-size: 1.4rem;
    transition: all 0.3s ease;
}

.btn-wishlist-producto.en-wishlist i {
    color: #ff0000;
}

.btn-wishlist-producto:not(.en-wishlist) i {
    color: #999;
}

.btn-wishlist-producto:hover:not(.en-wishlist) i {
    color: #ff0000;
}

/* Botón deshabilitado cuando no hay stock */
.btn-wishlist-producto:disabled,
.btn-wishlist-producto.sin-stock {
    opacity: 0.4;
    cursor: not-allowed;
    pointer-events: none;
    background: #f5f5f5;
}

.btn-wishlist-producto:disabled i,
.btn-wishlist-producto.sin-stock i {
    color: #ccc;
}

/* Animación al agregar/quitar */
@keyframes heartBeat {
    0%, 100% { transform: scale(1); }
    25% { transform: scale(1.3); }
    50% { transform: scale(1.1); }
}

.btn-wishlist-producto.animating {
    animation: heartBeat 0.5s ease;
}
</style>

<main>
    <!-- DEBUG: Información de imágenes -->
<div style="display:none;">
    <p>ID Producto: <?php echo $id_producto; ?></p>
    <p>Total imágenes: <?php echo count($imagenes); ?></p>
    <?php foreach($imagenes as $img): ?>
        <p>Imagen ID: <?php echo $img['id_imagen']; ?></p>
    <?php endforeach; ?>
</div>
    <section id="detalle-producto" class="detalle-producto-section">
        <div class="producto-container">
            <!-- Galería de imágenes -->
            <div class="producto-galeria">
                <!-- Botón de favoritos -->
                <button 
                    class="btn-wishlist-producto <?php echo $en_wishlist ? 'en-wishlist' : ''; ?>" 
                    onclick="toggleWishlistProducto(<?php echo $id_producto; ?>)"
                    title="<?php echo $en_wishlist ? 'Quitar de favoritos' : 'Agregar a favoritos'; ?>">
                    <i class="fa fa-heart" aria-hidden="true"></i>
                </button>
                
                <div class="imagen-principal">
                    <?php if (!empty($imagenes)): ?>
                        <!-- Siempre usar get_image.php para imágenes desde BD -->
                        <img id="mainProductImage" 
                            src="get_image.php?id=<?php echo $imagenes[0]['id_imagen']; ?>" 
                            alt="<?php echo htmlspecialchars($producto['nombre']); ?>"
                            onerror="this.src='assets/img/no-image.png'">

                    
                    <?php endif; ?>
                </div>
                
                <?php if (count($imagenes) > 1): ?>
                <div class="miniaturas">
                    <?php foreach ($imagenes as $index => $imagen): ?>
                        <img src="get_image.php?id=<?php echo $imagen['id_imagen']; ?>" 
                            alt="Vista <?php echo $index + 1; ?>" 
                            onclick="changeImage(this)"
                            class="miniatura <?php echo $index === 0 ? 'activa' : ''; ?>"
                            onerror="this.src='assets/img/no-image.png'">
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
            
            <!-- Información del producto -->
            <div class="producto-info">
                <h1><?php echo htmlspecialchars($producto['nombre']); ?></h1>
                <p class="producto-descripcion"><?php echo htmlspecialchars($producto['descripcion']); ?></p>
                
                <div class="producto-precio">
                    <?php if ($descuentoCalculado > 0): ?>
                    <span class="precio-original">$<?php echo number_format($precioOriginal, 0, ',', '.'); ?></span>
                    <span class="precio-oferta">$<?php echo number_format($precioFinal, 0, ',', '.'); ?></span>
                    <span class="descuento"><?php echo $descuentoCalculado; ?>% OFF</span>
                    <?php else: ?>
                    <span class="precio-normal">$<?php echo number_format($precioOriginal, 0, ',', '.'); ?></span>
                    <?php endif; ?>
                </div>
                
                <!-- Selector de talle con nuevo sistema -->
                <?php if (!empty($talles_disponibles)): ?>
                <div class="selector-talle">
                    <label>Talle:</label>
                    <select id="select-talle">
                        <option value="">Seleccionar talle</option>
                        <?php foreach ($talles_disponibles as $talle): ?>
                        <option value="<?php echo htmlspecialchars($talle['nombre_talle']); ?>">
                            <?php echo htmlspecialchars($talle['nombre_talle']); ?> 
                            (<?php echo $talle['cantidad_disponible']; ?> disponibles)
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>
                
                <!-- Botones de acción -->
                <div class="producto-acciones">
                    <?php if ($producto['stock'] > 0 && !empty($talles_disponibles)): ?>
                    <div class="cantidad-selector">
                        <button onclick="cambiarCantidad(-1)">-</button>
                        <span id="cantidad">1</span>
                        <button onclick="cambiarCantidad(1)">+</button>
                    </div>
                    
                    <button class="btn-agregar-carrito" 
                            onclick="agregarAlCarritoDetalle()">
                        <i class="fa fa-cart-plus" aria-hidden="true" style="color: #ffffffff"></i> Agregar al Carrito
                    </button>
                    
                    <a href="cart.php?agregar=<?php echo $producto['id_productos']; ?>" 
                       class="btn-comprar-ahora">
                        <i class="fa fa-bolt" aria-hidden="true"></i> Comprar ahora
                    </a>
                    <?php else: ?>
                    <div class="sin-stock-mensaje" style="text-align: center; padding: 20px; background: #ffe6e6; border-radius: 8px; border: 2px solid #ff4444;">
                        <i class="fa fa-exclamation-triangle" aria-hidden="true" style="color: #ff4444; font-size: 2rem; margin-bottom: 10px;"></i>
                        <h3 style="color: #ff4444; margin: 10px 0;">Producto sin stock</h3>
                        <p style="color: #666; margin: 5px 0;">Este producto no está disponible en este momento</p>
                        <?php if (empty($talles_disponibles)): ?>
                        <p style="color: #999; font-size: 0.9rem; margin-top: 10px;">No hay talles disponibles actualmente</p>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                </div>
                
                <!-- Información adicional -->
                <div class="producto-detalles">
                    <h3>Detalles del producto</h3>
                    <ul>
                        <?php if (!empty($producto['categoria_nombre'])): ?>
                        <li><strong>Categoría:</strong> <?php echo ucfirst($producto['categoria_nombre']); ?></li>
                        <?php endif; ?>
                        <?php if (!empty($producto['marca_nombre'])): ?>
                        <li><strong>Marca:</strong> <?php echo ucfirst($producto['marca_nombre']); ?></li>
                        <?php endif; ?>
                        <?php if (!empty($producto['color'])): ?>
                        <li><strong>Color:</strong> <?php echo ucfirst($producto['color']); ?></li>
                        <?php endif; ?>
                        <li><strong>Stock total:</strong> <?php echo $producto['stock']; ?> unidades</li>
                        <?php if (!empty($talles_disponibles)): ?>
                        <li><strong>Talles disponibles:</strong> 
                            <?php 
                            $talles_nombres = array_map(function($t) { 
                                return $t['nombre_talle'] . ' (' . $t['cantidad_disponible'] . ')'; 
                            }, $talles_disponibles);
                            echo implode(', ', $talles_nombres);
                            ?>
                        </li>
                        <?php endif; ?>
                        <li><strong>Envío:</strong> Gratis en compras mayores a $50.000</li>
                    </ul>
                </div>
            </div>
        </div>

    </section>
</main>

<script>
// Función para cambiar imagen principal
function changeImage(element) {
    const mainImage = document.getElementById("mainProductImage");
    mainImage.src = element.src;
    
    // Remover clase activa de todas las miniaturas
    document.querySelectorAll('.miniatura').forEach(img => {
        img.classList.remove('activa');
    });
    
    // Agregar clase activa a la miniatura clickeada
    element.classList.add('activa');
}

// Función para cambiar cantidad
function cambiarCantidad(delta) {
    const cantidadElement = document.getElementById('cantidad');
    let cantidad = parseInt(cantidadElement.textContent);
    cantidad = Math.max(1, cantidad + delta);
    cantidadElement.textContent = cantidad;
}

// Agregar al carrito desde detalle
// Agregar al carrito desde detalle - VERSIÓN CORREGIDA
function agregarAlCarritoDetalle() {
    // Verificar si hay stock
    const stockTotal = <?php echo $producto['stock']; ?>;
    const hayTalles = <?php echo !empty($talles_disponibles) ? 'true' : 'false'; ?>;
    
    if (stockTotal <= 0 || !hayTalles) {
        mostrarNotificacion('⚠️ Este producto no tiene stock disponible', 'error');
        return;
    }
    
    const talle = document.getElementById('select-talle')?.value || '';
    const cantidad = parseInt(document.getElementById('cantidad').textContent);
    
    if (hayTalles && !talle) {
        mostrarNotificacion('⚠️ Por favor selecciona un talle', 'error');
        return;
    }
    
    // Validar cantidad
    if (cantidad < 1 || isNaN(cantidad)) {
        mostrarNotificacion('⚠️ Cantidad inválida', 'error');
        return;
    }
    
    // DEBUG: Verificar valores antes de enviar
    console.log('Agregando al carrito:', {
        productoId: <?php echo $producto['id_productos']; ?>,
        cantidad: cantidad,
        talle: talle
    });
    
    // OPCIÓN 1: Usar fetch API (RECOMENDADO)
    agregarAlCarritoAPI(<?php echo $producto['id_productos']; ?>, cantidad, talle);
}

// Función para agregar al carrito mediante API
async function agregarAlCarritoAPI(productoId, cantidad, talle) {
    try {
        const response = await fetch('api/cart.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                id_producto: productoId,
                cantidad: cantidad,
                talle: talle || null
            })
        });
        
        const data = await response.json();
        
        if (data.success) {
            mostrarNotificacion(`✓ ${cantidad} producto(s) agregado(s) al carrito`, 'success');
            
            // Actualizar contador del carrito
            const cartCount = document.getElementById('cart-count');
            const dropdownCartCount = document.getElementById('dropdown-cart-count');
            
            if (cartCount) {
                cartCount.textContent = data.total_items || 0;
                cartCount.style.display = (data.total_items > 0) ? 'flex' : 'none';
            }
            
            if (dropdownCartCount) {
                dropdownCartCount.textContent = data.total_items || 0;
                dropdownCartCount.style.display = (data.total_items > 0) ? 'inline' : 'none';
            }
            
            // Resetear cantidad a 1
            document.getElementById('cantidad').textContent = '1';
            
            // Opcional: preguntar si quiere ir al carrito
            setTimeout(() => {
                if (confirm('¿Deseas ir al carrito de compras?')) {
                    window.location.href = 'cart.php';
                }
            }, 500);
            
        } else {
            mostrarNotificacion(data.error || 'Error al agregar producto', 'error');
        }
    } catch (error) {
        console.error('Error:', error);
        mostrarNotificacion('Error de conexión', 'error');
    }
}

// Toggle wishlist del producto
window.toggleWishlistProducto = async function(productoId) {
    const btn = document.querySelector('.btn-wishlist-producto');
    const enWishlist = btn.classList.contains('en-wishlist');
    
    try {
        if (enWishlist) {
            // Eliminar de wishlist
            const response = await fetch(`api/wishlist.php?producto_id=${productoId}`, {
                method: 'DELETE'
            });
            
            const data = await response.json();
            
            if (data.success) {
                btn.classList.remove('en-wishlist');
                btn.title = 'Agregar a favoritos';
                btn.classList.add('animating');
                mostrarNotificacion('Eliminado de favoritos', 'info');
                
                // Actualizar contador
                actualizarContadorWishlist(data.total_items);
                
                setTimeout(() => btn.classList.remove('animating'), 500);
            } else {
                mostrarNotificacion(data.error || 'Error al eliminar de favoritos', 'error');
            }
        } else {
            // Agregar a wishlist
            const response = await fetch('api/wishlist.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    id_producto: productoId
                })
            });
            
            const data = await response.json();
            
            if (data.success) {
                btn.classList.add('en-wishlist');
                btn.title = 'Quitar de favoritos';
                btn.classList.add('animating');
                mostrarNotificacion('Agregado a favoritos', 'success');
                
                // Actualizar contador
                actualizarContadorWishlist(data.total_items);
                
                setTimeout(() => btn.classList.remove('animating'), 500);
            } else {
                mostrarNotificacion(data.error || 'Error al agregar a favoritos', 'error');
            }
        }
    } catch (error) {
        console.error('Error:', error);
        mostrarNotificacion('Error de conexión', 'error');
    }
};

function mostrarNotificacion(mensaje, tipo = 'info') {
    const notifAnterior = document.querySelector('.notification');
    if (notifAnterior) notifAnterior.remove();
    
    const notification = document.createElement('div');
    notification.className = `notification ${tipo}`;
    notification.textContent = mensaje;
    notification.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        background: ${tipo === 'success' ? '#27ae60' : tipo === 'error' ? '#e74c3c' : '#3498db'};
        color: white;
        padding: 15px 25px;
        border-radius: 8px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        z-index: 10000;
        font-weight: 600;
        animation: slideIn 0.3s ease;
    `;
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.style.animation = 'slideOut 0.3s ease';
        setTimeout(() => {
            if (notification.parentNode) {
                notification.parentNode.removeChild(notification);
            }
        }, 300);
    }, 3000);
}

function actualizarContadorWishlist(count) {
    const wishlistCount = document.getElementById('wishlist-count');
    const dropdownCount = document.getElementById('dropdown-wishlist-count');
    
    if (wishlistCount) {
        wishlistCount.textContent = count;
        wishlistCount.style.display = count > 0 ? 'flex' : 'none';
    }
    
    if (dropdownCount) {
        dropdownCount.textContent = count;
        dropdownCount.style.display = count > 0 ? 'inline' : 'none';
    }
}

// Habilitar botón cuando se selecciona un talle (solo si hay stock)
<?php if (!empty($talles_disponibles) && $producto['stock'] > 0): ?>
document.addEventListener('DOMContentLoaded', function() {
    const selectTalle = document.getElementById('select-talle');
    const btnCarrito = document.querySelector('.btn-agregar-carrito');
    
    if (selectTalle && btnCarrito) {
        // Inicialmente deshabilitado
        btnCarrito.disabled = true;
        
        selectTalle.addEventListener('change', function() {
            btnCarrito.disabled = !this.value;
        });
    }
});
<?php endif; ?>

// ========== CÓDIGO MEJORADO DE product.js ==========
document.addEventListener('DOMContentLoaded', () => {
    // Cargar productos recomendados desde la API
    cargarProductosRecomendados();

    async function cargarProductosRecomendados() {
        try {
            const response = await fetch('api/products.php?limit=4');
            if (!response.ok) {
                throw new Error('Error en la respuesta del servidor');
            }
            const data = await response.json();
            
            if (data.success && data.productos && Array.isArray(data.productos)) {
                mostrarRecomendados(data.productos);
            } else {
                console.warn('No se pudieron cargar productos recomendados');
            }
        } catch (error) {
            console.error('Error al cargar productos recomendados:', error);
        }
    }

    function mostrarRecomendados(productos) {
        const cont = document.getElementById('recomendados-producto');
        if (!cont) return;

        // Filtrar el producto actual para no mostrarlo en recomendados
        const params = new URLSearchParams(window.location.search);
        const idActual = params.get('id');
        const productosFiltrados = productos.filter(prod => prod.id_productos != idActual);
        
        if (productosFiltrados.length === 0) {
            cont.innerHTML = '<p style="text-align: center; color: #666;">No hay productos recomendados disponibles</p>';
            return;
        }

        cont.innerHTML = `
            <h3 class="recomendados-titulo">Productos recomendados</h3>
            <div class="recomendados-grid">
                ${productosFiltrados.slice(0, 4).map(prod => {
                    const precioFinal = prod.precio_oferta > 0 ? prod.precio_oferta : prod.precio;
                    const descuento = prod.precio_oferta > 0 ? 
                        Math.round(((prod.precio - prod.precio_oferta) / prod.precio) * 100) : 0;
                    
                    return `
                    <div class="recomendado-card">
                        <img src="${prod.imagen_url || 'assets/img/no-image.png'}" 
                             alt="${prod.nombre}" 
                             onerror="this.src='assets/img/no-image.png'">
                        <h4>${prod.nombre}</h4>
                        <div class="recomendado-precio">
                            ${prod.precio_oferta > 0 ? `
                                <span class="precio-original" style="text-decoration: line-through; color: #999; font-size: 0.9em;">
                                    $${prod.precio.toLocaleString()}
                                </span>
                                <span class="precio-oferta" font-weight: bold;">
                                    $${precioFinal.toLocaleString()}
                                </span>
                                <span class="descuento-badge" style="background: #e74c3c; color: white; padding: 2px 6px; border-radius: 4px; font-size: 0.8em;">
                                    ${descuento}% OFF
                                </span>
                            ` : `
                                <span class="precio-normal">$${prod.precio.toLocaleString()}</span>
                            `}
                        </div>
                        <a href="product.php?id=${prod.id_productos}" class="btn-ver-detalle">Ver detalle</a>
                    </div>
                `}).join('')}
            </div>
        `;
    }

    // Función global para agregar al carrito
    window.agregarCarrito = async function(id) {
        try {
            const response = await fetch('api/cart.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    id_producto: id,
                    cantidad: 1
                })
            });
            
            const data = await response.json();
            
            if (data.success) {
                alert("Producto agregado al carrito");
                // Actualizar contador del carrito
                const cartCount = document.getElementById('cart-count');
                if (cartCount) {
                    cartCount.textContent = data.total_items;
                }
            } else {
                alert(data.error || 'Error al agregar producto');
            }
        } catch (error) {
            console.error('Error:', error);
            alert('Error de conexión');
        }
    };
});

// Agregar estilos para animaciones
const style = document.createElement('style');
style.textContent = `
    @keyframes slideIn {
        from {
            transform: translateX(100%);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }
    
    @keyframes slideOut {
        from {
            transform: translateX(0);
            opacity: 1;
        }
        to {
            transform: translateX(100%);
            opacity: 0;
        }
    }
`;
document.head.appendChild(style);
</script>

<?php require_once 'footer.php'; ?>