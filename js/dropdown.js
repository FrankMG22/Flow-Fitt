// js/dropdown.js - JavaScript para el dropdown del usuario
document.addEventListener('DOMContentLoaded', function() {
    const userProfile = document.getElementById('userProfile');
    const userDropdown = document.getElementById('userDropdown');
    const dropdownOverlay = document.getElementById('dropdownOverlay');
    
    // Solo ejecutar si los elementos existen (usuario logueado)
    if (userProfile && userDropdown && dropdownOverlay) {
        
        // Toggle dropdown
        userProfile.addEventListener('click', function(e) {
            e.stopPropagation();
            userProfile.classList.toggle('active');
            userDropdown.classList.toggle('show');
            dropdownOverlay.classList.toggle('show');
        });

        // Cerrar dropdown al hacer click en overlay
        dropdownOverlay.addEventListener('click', function() {
            userProfile.classList.remove('active');
            userDropdown.classList.remove('show');
            dropdownOverlay.classList.remove('show');
        });

        // Cerrar dropdown al hacer click fuera
        document.addEventListener('click', function(e) {
            if (!userProfile.contains(e.target) && !userDropdown.contains(e.target)) {
                userProfile.classList.remove('active');
                userDropdown.classList.remove('show');
                dropdownOverlay.classList.remove('show');
            }
        });

        // Cerrar dropdown con tecla Escape
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                userProfile.classList.remove('active');
                userDropdown.classList.remove('show');
                dropdownOverlay.classList.remove('show');
            }
        });

        // Actualizar avatar con inicial del nombre
        updateUserAvatar();
    }

    // Función para actualizar el avatar con la inicial del usuario
    function updateUserAvatar() {
        const userNameElement = document.querySelector('.user-name-display');
        const userAvatar = document.querySelector('.user-avatar');
        
        if (userNameElement && userAvatar) {
            const userName = userNameElement.textContent.trim();
            if (userName) {
                const inicial = userName.charAt(0).toUpperCase();
                userAvatar.innerHTML = inicial;
                
                // Opcional: agregar clase para estilizar el avatar
                userAvatar.classList.add('avatar-with-initial');
            }
        }
    }

    // Actualizar contadores del carrito y wishlist
    updateCartCount();
    updateWishlistCount();

    // Función para actualizar contador del carrito
    function updateCartCount() {
        const cartCount = document.getElementById('cart-count');
        if (cartCount) {
            // Aquí puedes obtener el número de items del carrito desde:
            // 1. localStorage/sessionStorage
            // 2. Una petición AJAX a la base de datos
            // 3. Un data attribute en el HTML
            
            // Ejemplo con localStorage:
            const cartItems = JSON.parse(localStorage.getItem('cartItems') || '[]');
            const totalItems = cartItems.reduce((total, item) => total + (item.quantity || 1), 0);
            
            cartCount.textContent = totalItems;
            
            // Ocultar/mostrar badge si está vacío
            if (totalItems === 0) {
                cartCount.style.display = 'none';
            } else {
                cartCount.style.display = 'flex';
            }
        }
    }

    // Función para actualizar contador de wishlist
    function updateWishlistCount() {
        const wishlistCount = document.getElementById('wishlist-count');
        const dropdownWishlistCount = document.getElementById('dropdown-wishlist-count');
        
        if (wishlistCount || dropdownWishlistCount) {
            // Similar al carrito, obtener de localStorage o base de datos
            const wishlistItems = JSON.parse(localStorage.getItem('wishlistItems') || '[]');
            const totalItems = wishlistItems.length;
            
            // Actualizar ambos contadores
            if (wishlistCount) {
                wishlistCount.textContent = totalItems;
                if (totalItems === 0) {
                    wishlistCount.style.display = 'none';
                } else {
                    wishlistCount.style.display = 'flex';
                }
            }
            
            if (dropdownWishlistCount) {
                dropdownWishlistCount.textContent = totalItems;
                if (totalItems === 0) {
                    dropdownWishlistCount.style.display = 'none';
                } else {
                    dropdownWishlistCount.style.display = 'inline-flex';
                }
            }
        }
    }

    // Event listeners para actualizar contadores cuando cambien
    window.addEventListener('storage', function(e) {
        if (e.key === 'cartItems') {
            updateCartCount();
        }
        if (e.key === 'wishlistItems') {
            updateWishlistCount();
        }
    });

    // También puedes llamar a estas funciones cuando se agreguen/eliminen items
    window.updateHeaderCounters = function() {
        updateCartCount();
        updateWishlistCount();
    };
});

// Función global para manejar errores de carga de imágenes
window.addEventListener('error', function(e) {
    if (e.target.tagName === 'IMG') {
        console.log('Error cargando imagen:', e.target.src);
        // Opcional: cargar imagen placeholder
        // e.target.src = 'assets/img/placeholder.jpg';
    }
}, true);