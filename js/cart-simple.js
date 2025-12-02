// cart-simple.js - Versión sin API, todo funciona con PHP tradicional

document.addEventListener('DOMContentLoaded', () => {
    console.log('Cart simple JS loaded');
    
    // Actualizar contador del carrito en el header
    actualizarContadorCarrito();
    
    // Agregar animaciones a los botones
    const botonesEliminar = document.querySelectorAll('.btn-remove');
    botonesEliminar.forEach(btn => {
        btn.addEventListener('click', (e) => {
            const cartItem = e.target.closest('.cart-item');
            if (cartItem) {
                cartItem.style.animation = 'fadeOut 0.3s ease';
            }
        });
    });
    
    // Agregar confirmación visual al cambiar cantidades
    const inputsCantidad = document.querySelectorAll('input[name="cantidad"]');
    inputsCantidad.forEach(input => {
        input.addEventListener('change', function() {
            this.style.borderColor = '#27ae60';
            setTimeout(() => {
                this.style.borderColor = '';
            }, 500);
        });
    });
    
    // Auto-submit al cambiar cantidad con debounce
    let timeoutId;
    inputsCantidad.forEach(input => {
        input.addEventListener('input', function() {
            clearTimeout(timeoutId);
            const form = this.closest('form');
            
            timeoutId = setTimeout(() => {
                if (this.value > 0) {
                    mostrarNotificacion('Actualizando cantidad...', 'info');
                    form.submit();
                }
            }, 1000); // Espera 1 segundo después de que el usuario deje de escribir
        });
    });
});

// Función para actualizar el contador del carrito en el header
function actualizarContadorCarrito() {
    const cartCount = document.getElementById('cart-count');
    if (!cartCount) return;
    
    // Contar items en la página actual
    const cartItems = document.querySelectorAll('.cart-item');
    if (cartItems.length > 0) {
        let total = 0;
        cartItems.forEach(item => {
            const input = item.querySelector('input[name="cantidad"]');
            if (input) {
                total += parseInt(input.value) || 0;
            }
        });
        cartCount.textContent = total;
        
        // Animación del contador
        cartCount.style.transform = 'scale(1.2)';
        setTimeout(() => {
            cartCount.style.transform = 'scale(1)';
        }, 200);
    } else {
        cartCount.textContent = '0';
    }
}

// Función para proceder al pago
function procederPago(total) {
    if (confirm(`¿Confirmar compra por $${total}?`)) {
        mostrarNotificacion('Redirigiendo al checkout...', 'info');
        // Aquí integrarías con MercadoPago u otro gateway
        setTimeout(() => {
            alert('🚀 Funcionalidad de pago en desarrollo\nTotal: $' + total);
            // window.location.href = 'checkout.php';
        }, 1000);
    }
}

// Función para vaciar el carrito
function vaciarCarrito() {
    if (confirm('¿Estás seguro de vaciar todo el carrito?')) {
        window.location.href = 'cart.php?vaciar=1';
    }
}

// Sistema de notificaciones
function mostrarNotificacion(mensaje, tipo = 'info') {
    // Remover notificación anterior si existe
    const notifAnterior = document.querySelector('.notification');
    if (notifAnterior) {
        notifAnterior.remove();
    }
    
    const notification = document.createElement('div');
    notification.className = `notification ${tipo}`;
    notification.textContent = mensaje;
    
    document.body.appendChild(notification);
    
    // Auto-remover después de 3 segundos
    setTimeout(() => {
        notification.classList.add('fade-out');
        setTimeout(() => {
            if (notification.parentNode) {
                notification.parentNode.removeChild(notification);
            }
        }, 300);
    }, 3000);
};