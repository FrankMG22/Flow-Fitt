<?php
require_once 'conexion.php';
require_once 'auth.php';

require_once 'header.php';
?>

<style>
body {
    background: linear-gradient(135deg, rgba(226,226,226,1) 0%, rgba(219,219,219,1) 50%, rgba(209,209,209,1) 50%, rgba(209,209,209,1) 50%, rgba(254,254,254,1) 100%) center/cover no-repeat;
    min-height: 100vh;
    margin: 0;
    font-family: 'Segoe UI', sans-serif;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(20px); }
    to { opacity: 1; transform: translateY(0); }
}

.notification {
    position: fixed;
    top: 20px;
    right: 20px;
    padding: 15px 25px;
    border-radius: 8px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
    z-index: 10000;
    font-weight: 600;
    animation: slideIn 0.3s ease;
}

.notification.success {
    background: #27ae60;
    color: white;
}

.notification.error {
    background: #e74c3c;
    color: white;
}

.notification.info {
    background: #3498db;
    color: white;
}

.notification.fade-out {
    animation: slideOut 0.3s ease;
}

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

/* Estilos para la wishlist */
.wishlist-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 20px;
}

.wishlist-container h1 {
    text-align: center;
    margin-bottom: 30px;
    color: #ff0000ff;
    font-weight: 700;
}

.wishlist-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(360px, 1fr));
    gap: 30px;
    justify-content: center;
}

/* Estilos para las tarjetas */
.card {
    width: 100%;
    background: #fff;
    border-radius: 15px;
    box-shadow: 0 5px 20px rgba(0,0,0,.1);
    transition: .3s;
    font-family: 'Segoe UI', sans-serif;
    overflow: hidden;
    position: relative;
    cursor: pointer;
    animation: fadeIn 0.4s ease;
}

.card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 25px rgba(0,0,0,.15);
}

.badge {
    position: absolute;
    top: 10px;
    right: 10px;
    background: linear-gradient(to right, rgba(169,3,41,1) 0%, rgba(196,72,72,1) 44%, rgba(170,34,56,1) 100%);
    color: #fff;
    padding: 5px 10px;
    font-size: 11px;
    font-weight: 600;
    letter-spacing: 1px;
    text-transform: uppercase;
    border-radius: 10px;
    box-shadow: 0 3px 10px rgba(0,0,0,.2);
    z-index: 10;
}

.tilt {
    overflow: hidden;
}

.img {
    height: 200px;
    overflow: hidden;
}

.img img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform .5s;
}

.card:hover .img img {
    transform: scale(1.05);
}

.info {
    padding: 20px;
}

.cat {
    font-size: 11px;
    font-weight: 600;
    letter-spacing: 1px;
    text-transform: uppercase;
    color: #71717A;
    margin-bottom: 5px;
}

.title {
    font-size: 18px;
    font-weight: 700;
    color: #18181B;
    margin: 0 0 10px;
    letter-spacing: -.5px;
}

.desc {
    font-size: 13px;
    color: #52525B;
    line-height: 1.4;
    margin-bottom: 12px;
}

.feats {
    display: flex;
    gap: 6px;
    margin-bottom: 15px;
}

.feat {
    font-size: 10px;
    background: #F4F4F5;
    color: #71717A;
    padding: 3px 8px;
    border-radius: 10px;
    font-weight: 500;
}

.bottom {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 12px;
}

.price {
    display: flex;
    flex-direction: column;
}

.old {
    font-size: 13px;
    text-decoration: line-through;
    color: #A1A1AA;
    margin-bottom: 2px;
}

.new {
    font-size: 20px;
    font-weight: 700;
    color: #18181B;
}

.btn {
    background: linear-gradient(45deg, #18181B, #27272A);
    color: #fff;
    border: none;
    border-radius: 10px;
    padding: 8px 15px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 6px;
    transition: .3s;
    box-shadow: 0 3px 10px rgba(0,0,0,.1);
    position: relative;
    overflow: hidden;
}

.btn:hover {
    background: linear-gradient(45deg, #27272A, #3F3F46);
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(0,0,0,.15);
}

.btn:before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,.1), transparent);
    transition: .5s;
}

.btn:hover:before {
    left: 100%;
}

.icon {
    transition: transform .3s;
}

.btn:hover .icon {
    transform: rotate(-10deg) scale(1.1);
}

.meta {
    display: flex;
    justify-content: space-between;
    align-items: center;
    border-top: 1px solid #F4F4F5;
    padding-top: 12px;
}

.rating {
    display: flex;
    align-items: center;
    gap: 2px;
}

.rcount {
    margin-left: 6px;
    font-size: 11px;
    color: #71717A;
}

.stock {
    font-size: 11px;
    font-weight: 600;
    color: #22C55E;
}

.wishlist-actions {
    display: flex;
    gap: 10px;
    margin-top: 15px;
}

.btn-agregar-carrito {
    flex: 1;
    padding: 12px 20px;
    background: #520e0e;
    color: white;
    border: none;
    border-radius: 8px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
}

.btn-eliminar-wishlist {
    padding: 12px 20px;
    background: #e74c3c;
    color: white;
    border: none;
    border-radius: 8px;
    cursor: pointer;
    transition: all 0.3s ease;
}

.btn-agregar-carrito:hover {
    background: #3d0a0a;
}

.btn-eliminar-wishlist:hover {
    background: #c0392b;
}

.wishlist-empty {
    grid-column: 1 / -1;
    text-align: center;
    padding: 60px 20px;
}

.wishlist-loading {
    grid-column: 1 / -1;
    text-align: center;
    padding: 3rem;
}

@media (max-width: 400px) {
    .card {
        width: 90%;
        margin: 0 auto;
    }
    
    .title {
        font-size: 16px;
    }
    
    .img {
        height: 180px;
    }
    
    .bottom {
        flex-direction: column;
        align-items: flex-start;
        gap: 10px;
    }
    
    .price {
        margin-bottom: 5px;
    }
    
    .btn {
        width: 100%;
        justify-content: center;
    }
    
    .wishlist-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<main>
    <div class="wishlist-container">
        <h1>MIS FAVORITOS</h1>
        
        <div id="wishlist-items" class="wishlist-grid">
            <!-- Loading state -->
            <div class="wishlist-loading">
                <div style="display: inline-block; width: 40px; height: 40px; border: 4px solid #f3f3f3; border-top: 4px solid #520e0e; border-radius: 50%; animation: spin 1s linear infinite;"></div>
                <p style="margin-top: 15px; color: #666;">Cargando tus favoritos...</p>
            </div>
        </div>
    </div>
</main>

<script>
document.addEventListener('DOMContentLoaded', () => {
    cargarWishlist();

    async function cargarWishlist() {
        try {
            const response = await fetch('api/wishlist.php');
            const data = await response.json();
            
            if (data.success) {
                mostrarWishlist(data.wishlist);
                actualizarContadorWishlist(data.total_items);
            } else {
                mostrarError(data.error || 'Error al cargar wishlist');
            }
        } catch (error) {
            console.error('Error:', error);
            mostrarError('Error de conexión al servidor');
        }
    }

    function mostrarWishlist(wishlist) {
        const container = document.getElementById('wishlist-items');
        
        if (wishlist.length === 0) {
            container.innerHTML = `
                <div class="wishlist-empty">
                    <div style="font-size: 4rem; margin-bottom: 20px;">
                        <i class="fa fa-heart" aria-hidden="true" style="color: #ff0000;"></i>
                    </div>
                    <h3 style="color: #666; font-size: 1.8rem; margin-bottom: 15px;">Tu lista de favoritos está vacía</h3>
                    <p style="color: #999; font-size: 1.1rem; margin-bottom: 30px;">¡Empieza a agregar productos que te gusten!</p>
                    <a href="index.php" class="btn-explorar" style="display: inline-block; padding: 12px 30px; background: #520e0e; color: white; text-decoration: none; border-radius: 8px; font-weight: 600; transition: all 0.3s ease;">
                        Explorar productos
                    </a>
                </div>
            `;
            return;
        }

        container.innerHTML = wishlist.map(item => {
            // Calcular descuento basado en precio vs precio_oferta
            const tieneDescuento = item.precio_oferta > 0 && item.precio > item.precio_oferta;
            const descuento = tieneDescuento 
                ? Math.round(((item.precio - item.precio_oferta) / item.precio) * 100) 
                : 0;
            const precioFinal = tieneDescuento ? item.precio_oferta : item.precio;
            
            // Construir URL de imagen
            const imagenUrl = item.imagen_id > 0 
                ? `get_image.php?id=${item.imagen_id}` 
                : 'assets/img/no-image.png';
            
            return `
                <div class="card">
                    ${tieneDescuento ? `<div class="badge">${descuento}% OFF</div>` : ''}
                    <div class="tilt">
                        <div class="img">
                            <img src="${imagenUrl}" 
                                alt="${item.nombre}"
                                onerror="this.src='assets/img/no-image.png'"
                                loading="lazy">
                        </div>
                    </div>
                    <div class="info">
                        <div class="cat">Producto</div>
                        <h3 class="title">${item.nombre}</h3>
                        <div class="desc">${item.descripcion || 'Descripción no disponible'}</div>
                        
                        <div class="bottom">
                            <div class="price">
                                ${tieneDescuento ? `
                                    <span class="old">$${item.precio.toLocaleString()}</span>
                                    <span class="new">$${precioFinal.toLocaleString()}</span>
                                ` : `
                                    <span class="new">$${item.precio.toLocaleString()}</span>
                                `}
                            </div>
                        </div>
                        
                        <div class="meta">
                            <div class="stock" style="color: ${item.stock > 10 ? '#22C55E' : item.stock > 0 ? '#F59E0B' : '#EF4444'}">
                                ${item.stock > 10 ? 'En stock' : item.stock > 0 ? 'Últimas unidades' : 'Sin stock'}
                            </div>
                        </div>
                        
                        <div class="wishlist-actions">
                            <button onclick="agregarAlCarrito(${item.id_producto}, '${item.nombre.replace(/'/g, "\\'")}', ${precioFinal})" 
                                    class="btn-agregar-carrito"
                                    ${item.stock <= 0 ? 'disabled' : ''}
                                    style="${item.stock <= 0 ? 'opacity:0.5;cursor:not-allowed;' : ''}">
                                ${item.stock > 0 ? '🛒 Agregar al carrito' : 'Sin stock'}
                            </button>
                            <button onclick="eliminarDeWishlist(${item.id_wishlist})" 
                                    class="btn-eliminar-wishlist"
                                    title="Eliminar de favoritos">
                                <i class="fa fa-times" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>
                </div>
            `;
        }).join('');
    }

    window.eliminarDeWishlist = async function(wishlistId) {
        if (!confirm('¿Eliminar este producto de favoritos?')) {
            return;
        }
        
        try {
            const response = await fetch(`api/wishlist.php?id=${wishlistId}`, {
                method: 'DELETE'
            });
            
            const data = await response.json();
            
            if (data.success) {
                mostrarNotificacion('Producto eliminado de favoritos', 'success');
                actualizarContadorWishlist(data.total_items);
                cargarWishlist();
            } else {
                mostrarNotificacion(data.error || 'Error al eliminar producto', 'error');
            }
        } catch (error) {
            console.error('Error:', error);
            mostrarNotificacion('Error de conexión', 'error');
        }
    };

    function mostrarError(mensaje) {
        const container = document.getElementById('wishlist-items');
        container.innerHTML = `
            <div style="text-align: center; padding: 60px 20px; grid-column: 1 / -1;">
                <div style="font-size: 3rem; color: #e74c3c; margin-bottom: 15px;">⚠️</div>
                <h3 style="color: #e74c3c; margin-bottom: 15px;">Error</h3>
                <p style="color: #666; margin-bottom: 30px;">${mensaje}</p>
                <button onclick="location.reload()" style="padding: 12px 24px; background: #3498db; color: white; border: none; border-radius: 8px; cursor: pointer; font-weight: 600; font-size: 1rem;">
                    Reintentar
                </button>
            </div>
        `;
    }

    function mostrarNotificacion(mensaje, tipo = 'info') {
        const notifAnterior = document.querySelector('.notification');
        if (notifAnterior) notifAnterior.remove();
        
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

    // Función global para agregar al carrito
    window.agregarAlCarrito = async function(id, nombre, precio) {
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
                mostrarNotificacion(`${nombre} agregado al carrito`, 'success');
                
                // Actualizar contador del carrito
                const cartCount = document.getElementById('cart-count');
                if (cartCount && data.total_items) {
                    cartCount.textContent = data.total_items;
                }
            } else {
                mostrarNotificacion(data.error || 'Error al agregar producto', 'error');
            }
        } catch (error) {
            console.error('Error:', error);
            mostrarNotificacion('Error de conexión', 'error');
        }
    };
});
</script>

<?php require_once 'footer.php'; ?>