<?php
// Verificar si ya hay sesión iniciada
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/conexion.php';

// Inicializar carrito si no existe
if (!isset($_SESSION['carrito'])) {
    $_SESSION['carrito'] = [];
}

// Verificar si el usuario está logueado
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Agregar producto al carrito
if (isset($_GET['agregar'])) {
    $id_producto = intval($_GET['agregar']);
    $database = new Database();
    $conn = $database->getConnection();
    
    if ($conn) {
        try {
            // CONSULTA ACTUALIZADA - incluye precio_oferta
            $stmt = $conn->prepare("SELECT id_productos, nombre, precio, precio_oferta, stock FROM productos WHERE id_productos = ?");
            $stmt->bind_param("i", $id_producto);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows === 1) {
                $producto = $result->fetch_assoc();
                
                // Verificar stock disponible
                if ($producto['stock'] > 0) {
                    // Verificar si el producto ya está en el carrito
                    $encontrado = false;
                    foreach ($_SESSION['carrito'] as &$item) {
                        if ($item['id'] == $id_producto) {
                            if ($item['cantidad'] < $producto['stock']) {
                                $item['cantidad']++;
                                $encontrado = true;
                            }
                            break;
                        }
                    }
                    
                    if (!$encontrado) {
                        // Usar precio de oferta si existe, sino precio normal
                        $precio_final = ($producto['precio_oferta'] > 0) ? $producto['precio_oferta'] : $producto['precio'];
                        
                        $_SESSION['carrito'][] = [
                            'id' => $producto['id_productos'],
                            'nombre' => $producto['nombre'],
                            'precio' => $precio_final,
                            'precio_original' => $producto['precio'],
                            'precio_oferta' => $producto['precio_oferta'],
                            'cantidad' => 1,
                            'stock' => $producto['stock']
                        ];
                    }
                }
            }
            $stmt->close();
        } catch (Exception $e) {
            error_log("Error al agregar producto al carrito: " . $e->getMessage());
        } finally {
            $conn->close();
        }
    }
    if (isset($_SERVER['HTTP_REFERER'])) {
    header("Location: " . $_SERVER['HTTP_REFERER']);
    } else {
        header("Location: index.php");
    }
    exit;
}

// Eliminar producto del carrito
if (isset($_GET['eliminar'])) {
    $id_eliminar = intval($_GET['eliminar']);
    foreach ($_SESSION['carrito'] as $key => $item) {
        if ($item['id'] == $id_eliminar) {
            unset($_SESSION['carrito'][$key]);
            break;
        }
    }
    $_SESSION['carrito'] = array_values($_SESSION['carrito']);
    header("Location: cart.php");
    exit;
}

// Actualizar cantidad
if (isset($_POST['actualizar_cantidad'])) {
    $id_producto = intval($_POST['id_producto']);
    $cantidad = intval($_POST['cantidad']);
    
    if ($cantidad <= 0) {
        foreach ($_SESSION['carrito'] as $key => $item) {
            if ($item['id'] == $id_producto) {
                unset($_SESSION['carrito'][$key]);
                break;
            }
        }
        $_SESSION['carrito'] = array_values($_SESSION['carrito']);
    } else {
        foreach ($_SESSION['carrito'] as &$item) {
            if ($item['id'] == $id_producto) {
                // Verificar que no exceda el stock
                if ($cantidad <= $item['stock']) {
                    $item['cantidad'] = $cantidad;
                }
                break;
            }
        }
    }
    header("Location: cart.php");
    exit;
}

// Vaciar carrito
if (isset($_GET['vaciar'])) {
    $_SESSION['carrito'] = [];
    header("Location: cart.php");
    exit;
}

// Calcular totales
$total = 0;
$total_items = 0;
$ahorro_total = 0;

foreach ($_SESSION['carrito'] as $item) {
    $subtotal = $item['precio'] * $item['cantidad'];
    $total += $subtotal;
    $total_items += $item['cantidad'];
    
    // Calcular ahorro si hay precio de oferta
    if (isset($item['precio_oferta']) && $item['precio_oferta'] > 0) {
        $ahorro_total += ($item['precio_original'] - $item['precio_oferta']) * $item['cantidad'];
    }
}

// Costos de envío (gratis si supera cierto monto)
$costo_envio = ($total >= 50000) ? 0 : 2000;
$total_final = $total + $costo_envio;

require_once 'header.php';
?>

<main>
    <link rel="stylesheet" href="assets/fontawesome/css/all.min.css">
    <link rel="stylesheet" href="css/carrito.css">
    <section class="cart-section">
        <h2>CARRITO DE COMPRA</h2>
        
        <div id="cart-items">
            <?php if (empty($_SESSION['carrito'])): ?>
                <div class="cart-empty">
                    <p>Tu carrito está vacío</p>
                    <a href="index.php" class="btn-continue-shopping">Continuar comprando</a>
                </div>
            <?php else: ?>
                <?php 
                // Obtener las imágenes de todos los productos del carrito
                $database = new Database();
                $conn = $database->getConnection();
                $imagenes_carrito = [];
                
                if ($conn) {
                    $ids_productos = array_column($_SESSION['carrito'], 'id');
                    if (!empty($ids_productos)) {
                        $placeholders = implode(',', array_fill(0, count($ids_productos), '?'));
                        $stmt = $conn->prepare("
                            SELECT producto_id, id_imagen 
                            FROM producto_imagenes 
                            WHERE producto_id IN ($placeholders) 
                            GROUP BY producto_id
                            ORDER BY es_principal DESC, id_imagen ASC
                        ");
                        $types = str_repeat('i', count($ids_productos));
                        $stmt->bind_param($types, ...$ids_productos);
                        $stmt->execute();
                        $result = $stmt->get_result();
                        while ($row = $result->fetch_assoc()) {
                            $imagenes_carrito[$row['producto_id']] = $row['id_imagen'];
                        }
                        $stmt->close();
                    }
                    $conn->close();
                }
                ?>
                
                <?php foreach ($_SESSION['carrito'] as $item): ?>
                <?php 
                // Obtener el ID de la imagen para este producto
                $imagen_id = $imagenes_carrito[$item['id']] ?? null;
                ?>
                <div class="cart-item">
                    <img src="get_image.php?<?php echo $imagen_id ? "id={$imagen_id}" : "producto={$item['id']}"; ?>"
                        alt="<?php echo htmlspecialchars($item['nombre']); ?>" 
                        class="cart-item-image"
                        loading="lazy"
                        onerror="this.src='assets/img/no-image.png'">
                    
                    <div class="cart-item-details">
                        <h3><?php echo htmlspecialchars($item['nombre']); ?></h3>
                        <p class="cart-item-price">
                            <?php if (isset($item['precio_oferta']) && $item['precio_oferta'] > 0): ?>
                                <span class="price-original" style="text-decoration: line-through; color: #999; margin-right: 8px;"
                                    data-precio="<?php echo $item['precio_original']; ?>">
                                    $<?php echo number_format($item['precio_original'], 0); ?>
                                </span>
                                <span class="precio-final" data-precio="<?php echo $item['precio']; ?>">
                                    $<?php echo number_format($item['precio'], 0); ?>
                                </span>
                            <?php else: ?>
                                <span class="precio-final" data-precio="<?php echo $item['precio']; ?>">
                                    $<?php echo number_format($item['precio'], 0); ?>
                                </span>
                            <?php endif; ?>
                        </p>
                        <small style="color: #666;">Stock disponible: <?php echo $item['stock']; ?></small>
                    </div>
                    
                    <div class="cart-item-quantity">
                        <input type="number" 
                            class="quantity-input"
                            value="<?php echo $item['cantidad']; ?>" 
                            min="1" 
                            max="<?php echo $item['stock']; ?>"
                            data-product-id="<?php echo $item['id']; ?>">
                    </div>
                    
                    <div class="cart-item-subtotal">
                        $<?php echo number_format($item['precio'] * $item['cantidad'], 0); ?>
                    </div>
                    
                    <div class="cart-item-actions">
                        <a href="cart.php?eliminar=<?php echo $item['id']; ?>" 
                        class="btn-remove" 
                        onclick="return confirm('¿Eliminar este producto?')"
                        title="Eliminar producto"><i class="fa fa-trash" aria-hidden="true" style="color: red"></i></a>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        
        <?php if (!empty($_SESSION['carrito'])): ?>
        <div class="cart-summary">
            <div class="cart-totals">
                <h3>Resumen de compra</h3>
                
                <div class="total-line">
                    <span>Productos (<?php echo $total_items; ?>):</span>
                    <span>$<?php echo number_format($total, 0); ?></span>
                </div>
                
                <?php if ($ahorro_total > 0): ?>
                <div class="total-line savings-line">
                    <span><i class="fa fa-usd" aria-hidden="true"></i> Ahorras:</span>
                    <span>-$<?php echo number_format($ahorro_total, 0); ?></span>
                </div>
                <?php endif; ?>
                
                <div class="total-line">
                    <span>Envío:</span>
                    <span>
                        <?php if ($costo_envio == 0): ?>
                            <span style="color: #27ae60; font-weight: 600;">¡GRATIS!</span>
                        <?php else: ?>
                            $<?php echo number_format($costo_envio, 0); ?>
                        <?php endif; ?>
                    </span>
                </div>
                
                <div class="total-line grand-total">
                    <span>Total:</span>
                    <span>$<?php echo number_format($total_final, 0); ?></span>
                </div>
                
                <div class="cart-actions">
                    <a href="checkout.php" class="btn-checkout">
                        <i class="fa fa-credit-card-alt" aria-hidden="true"></i> Finalizar compra
                    </a>
                    <a href="index.php" class="btn-continue-shopping">
                        <i class="fa fa-chevron-left" aria-hidden="true"></i> Continuar comprando
                    </a>
                    <a href="cart.php?vaciar=1" 
                       class="btn-clear-cart"
                       onclick="return confirm('¿Vaciar todo el carrito?')">
                        <i class="fa fa-trash" aria-hidden="true" style="color: #b96464ff"></i> Vaciar carrito
                    </a>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </section>
</main>

<script>
document.addEventListener('DOMContentLoaded', () => {

    actualizarContadorHeader();

    // Delegación de eventos para eliminar productos
    const cartItemsContainer = document.getElementById('cart-items');
    if (cartItemsContainer) {
        cartItemsContainer.addEventListener('click', function(e) {
            if (e.target.classList.contains('btn-eliminar') || e.target.closest('.btn-eliminar')) {
                const btn = e.target.classList.contains('btn-eliminar') ? e.target : e.target.closest('.btn-eliminar');
                const productoId = btn.dataset.carritoId || btn.dataset.productoId;
                if (productoId) {
                    eliminarDelCarrito(productoId);
                }
            }
        });

        // Delegación de eventos para actualizar cantidades
        cartItemsContainer.addEventListener('change', function(e) {
            if (e.target.classList.contains('cantidad-input')) {
                const productoId = e.target.dataset.carritoId || e.target.dataset.productoId;
                const nuevaCantidad = parseInt(e.target.value);
                if (productoId && nuevaCantidad > 0) {
                    actualizarCantidad(productoId, nuevaCantidad);
                }
            }
        });
    }

    async function cargarCarrito() {
        try {
            const response = await fetch('api/cart.php');
            const data = await response.json();
            
            if (data.success) {
                mostrarCarrito(data.carrito, data.total, data.total_items);
                actualizarContadorHeader(data.total_items);
            } else {
                mostrarError(data.error || 'Error al cargar el carrito');
            }
        } catch (error) {
            console.error('Error:', error);
            mostrarError('Error de conexión al servidor');
        }
    }

        // FUNCIÓN CORREGIDA mostrarCarrito() en el <script>
        function mostrarCarrito(carrito, total, totalItems) {
            const cartItems = document.getElementById('cart-items');
            const cartSummary = document.querySelector('.cart-summary');
            
            if (!cartItems) return;
            
            if (carrito.length === 0) {
                cartItems.innerHTML = `
                    <div class="cart-empty">
                        <p>Tu carrito está vacío</p>
                        <a href="index.php" class="btn-continue-shopping">Continuar comprando</a>
                    </div>
                `;
                if (cartSummary) {
                    cartSummary.innerHTML = '';
                }
                return;
            }

            // Reconstruir el HTML del carrito
            cartItems.innerHTML = carrito.map(item => {
                // Usar id_producto de la API
                const productoId = item.id_producto || item.id_carrito || item.id;
                
                // CORRECCIÓN: Usar imagen_id si existe, sino producto_id
                const imagenParam = item.imagen_id 
                    ? `id=${item.imagen_id}` 
                    : `producto=${productoId}`;
                
                const precioFinal = item.precio_unitario || item.precio;
                const precioOriginal = item.precio;
                const tieneOferta = item.precio_oferta && item.precio_oferta > 0;
                const subtotal = item.subtotal || (precioFinal * item.cantidad);
                
                return `
                    <div class="cart-item">
                        <img src="get_image.php?${imagenParam}" 
                            alt="${item.nombre}" 
                            class="cart-item-image"
                            loading="lazy"
                            onerror="this.src='assets/img/no-image.png'">
                        
                        <div class="cart-item-details">
                            <h3>${item.nombre}</h3>
                            <p class="cart-item-price">
                                ${tieneOferta ? `
                                    <span class="price-original" style="text-decoration: line-through; color: #999; margin-right: 8px;">
                                        $${Number(precioOriginal).toLocaleString('es-AR')}
                                    </span>
                                ` : ''}
                                <span class="precio-final">
                                    $${Number(precioFinal).toLocaleString('es-AR')}
                                </span>
                            </p>
                            <small style="color: #666;">Stock disponible: ${item.stock}</small>
                        </div>
                        
                        <div class="cart-item-quantity">
                            <input type="number" 
                                class="quantity-input"
                                value="${item.cantidad}" 
                                min="1" 
                                max="${item.stock}"
                                data-product-id="${productoId}">
                        </div>
                        
                        <div class="cart-item-subtotal">
                            $${Number(subtotal).toLocaleString('es-AR')}
                        </div>
                        
                        <div class="cart-item-actions">
                            <a href="cart.php?eliminar=${productoId}" 
                            class="btn-remove" 
                            onclick="return confirm('¿Eliminar este producto?')"
                            title="Eliminar producto">
                                <i class="fa fa-trash" aria-hidden="true"></i>
                            </a>
                        </div>
                    </div>
                `;
            }).join('');
            
            // Actualizar resumen
            if (cartSummary) {
                const costoEnvio = total >= 50000 ? 0 : 2000;
                const totalFinal = total + costoEnvio;
                
                const totalLineElement = cartSummary.querySelector('.total-line:first-child span:last-child');
                const grandTotalElement = cartSummary.querySelector('.grand-total span:last-child');
                const productCountElement = cartSummary.querySelector('.total-line:first-child span:first-child');
                
                if (totalLineElement) totalLineElement.textContent = `$${Number(total).toLocaleString('es-AR')}`;
                if (grandTotalElement) grandTotalElement.textContent = `$${Number(totalFinal).toLocaleString('es-AR')}`;
                if (productCountElement) productCountElement.textContent = `Productos (${totalItems}):`;
            }
        }

    async function eliminarDelCarrito(productoId) {
        if (!confirm('¿Eliminar este producto del carrito?')) {
            return;
        }
        
        try {
            const response = await fetch(`api/cart.php?id=${productoId}`, {
                method: 'DELETE'
            });
            
            const data = await response.json();
            
            if (data.success) {
                mostrarNotificacion('Producto eliminado del carrito', 'success');
                cargarCarrito();
                actualizarContadorHeader(data.total_items);
            } else {
                mostrarNotificacion(data.error || 'Error al eliminar producto', 'error');
            }
        } catch (error) {
            console.error('Error:', error);
            mostrarNotificacion('Error de conexión', 'error');
        }
    }

    async function actualizarCantidad(productoId, cantidad) {
        if (cantidad < 1) {
            eliminarDelCarrito(productoId);
            return;
        }

        try {
            const response = await fetch('api/cart.php', {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    id_carrito: productoId,
                    cantidad: cantidad
                })
            });
            
            const data = await response.json();
            
            if (data.success) {
                mostrarNotificacion('Cantidad actualizada', 'success');
                cargarCarrito();
                actualizarContadorHeader(data.total_items);
            } else {
                mostrarNotificacion(data.error || 'Error al actualizar cantidad', 'error');
                cargarCarrito();
            }
        } catch (error) {
            console.error('Error:', error);
            mostrarNotificacion('Error de conexión', 'error');
            cargarCarrito();
        }
    }

    async function vaciarCarrito() {
        if (!confirm('¿Estás seguro de vaciar todo el carrito?')) {
            return;
        }
        
        try {
            const response = await fetch('api/cart.php');
            const data = await response.json();
            
            if (data.success && data.carrito.length > 0) {
                // Eliminar cada producto
                for (const item of data.carrito) {
                    await fetch(`api/cart.php?id=${item.id_producto}`, { method: 'DELETE' });
                }
                mostrarNotificacion('Carrito vaciado', 'success');
                cargarCarrito();
                actualizarContadorHeader(0);
            }
        } catch (error) {
            console.error('Error:', error);
            mostrarNotificacion('Error al vaciar carrito', 'error');
        }
    }

    function actualizarContadorHeader(totalItems = null) {
        const cartCount = document.getElementById('cart-count');
        if (cartCount && totalItems !== null) {
            cartCount.textContent = totalItems;
            
            // Animación del contador
            cartCount.style.transform = 'scale(1.3)';
            setTimeout(() => {
                cartCount.style.transform = 'scale(1)';
            }, 200);
        }
    }

    function mostrarError(mensaje) {
        const cartItems = document.getElementById('cart-items');
        if (cartItems) {
            cartItems.innerHTML = `
                <div style="text-align:center;padding:3rem;">
                    <div style="font-size:3rem;color:#e74c3c;margin-bottom:1rem;">⚠️</div>
                    <h3 style="color:#e74c3c;margin-bottom:1rem;">Error</h3>
                    <p style="color:#666;margin-bottom:2rem;">${mensaje}</p>
                    <button onclick="location.reload()" style="padding:10px 20px;background:#3498db;color:white;border:none;border-radius:8px;cursor:pointer;font-weight:600;">
                        Reintentar
                    </button>
                </div>
            `;
        }
    }

    function mostrarNotificacion(mensaje, tipo = 'info') {
        const notification = document.createElement('div');
        notification.className = `notification ${tipo}`;
        notification.textContent = mensaje;
        
        document.body.appendChild(notification);
        
        setTimeout(() => {
            notification.classList.add('fade-out');
            setTimeout(() => {
                if (notification.parentNode) {
                    notification.parentNode.removeChild(notification);
                }
            }, 300);
        }, 3000);
    }

    // Función global para proceder al pago
    window.procederPago = function(total) {
        if (confirm(`¿Confirmar compra por $${total.toLocaleString()}?`)) {
            mostrarNotificacion('Redirigiendo al checkout...', 'info');
            setTimeout(() => {
                alert('Funcionalidad de pago en desarrollo');
            }, 1000);
        }
    }
});
</script>

<?php require_once 'footer.php'; ?>