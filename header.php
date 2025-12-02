<?php
// Incluir configuración de sesiones antes de iniciar sesión
require_once __DIR__ . '/includes/session-config.php';

// Control de sesión seguro - Evitar session_start() duplicado
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Incluir funciones de seguridad después de iniciar sesión
require_once __DIR__ . '/includes/security.php';

// Páginas que pueden verse sin login
$paginas_publicas = ['login.php', 'register.php', 'conexion.php', 'reset_password.php', 'forgot_password.php'];

// Definir página actual de manera segura
$current_page = basename($_SERVER['PHP_SELF']);

// Control de redirecciones para usuarios logueados
if (isset($_SESSION['user_id']) && in_array($current_page, ['login.php', 'register.php'])) {
    if ($current_page !== 'index.php') {
        header("Location: index.php");
        exit;
    }
}

// Control de redirecciones para usuarios NO logueados
if (!isset($_SESSION['user_id']) && !in_array($current_page, $paginas_publicas)) {
    if ($current_page !== 'login.php') {
        header("Location: login.php");
        exit;
    }
}

// URL base del sitio
$base_url = "http://localhost/flowfitt/";
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>
        <?php 
        // Título dinámico según la página
        switch ($current_page) {
            case 'index.php':
                echo 'FlowFitt - Tienda Deportiva';
                break;
            case 'register.php':
                echo 'Registrarse - FlowFitt';
                break;
            case 'login.php':
                echo 'Iniciar sesión - FlowFitt';
                break;
            case 'cart.php':
                echo 'Carrito - FlowFitt';
                break;
            case 'product.php':
                echo 'Producto - FlowFitt';
                break;
            case 'wishlist.php':
                echo 'Lista de Deseos - FlowFitt';
                break;
            case 'profile.php':
                echo 'Mi Perfil - FlowFitt';
                break;
            case 'orders.php':
                echo 'Mis Pedidos - FlowFitt';
                break;
            default:
                echo 'FlowFitt - Tienda Deportiva';
        }
        ?>
    </title>
    <base href="<?php echo $base_url; ?>">
    <link href="css/styles.css?v=<?php echo time(); ?>" rel="stylesheet">

    <!-- Sistema de Carga Flow Fitt -->
    <link rel="stylesheet" href="css/loader.css">
    <script src="js/loader.js?v=<?php echo time(); ?>"></script>
    <!-- Font Awesome para iconos -->
    <link rel="stylesheet" href="assets/fontawesome/css/all.min.css">
    
    <!-- Scripts de optimización -->
    <script src="js/dropdown.js?v=<?php echo time(); ?>"></script>
    
    <!-- Meta tags adicionales -->
    <meta name="description" content="<?php echo defined('META_DESCRIPTION') ? META_DESCRIPTION : 'FlowFitt - Tu tienda de ropa deportiva online'; ?>">
    <meta name="keywords" content="<?php echo defined('META_KEYWORDS') ? META_KEYWORDS : 'ropa deportiva, zapatillas, camisetas'; ?>">
    
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="assets/img/logo.png">
    
</head>
<body <?php if (in_array($current_page, ['login.php', 'register.php', 'forgot_password.php', 'reset_password.php'])) echo 'class="login-bg"'; ?>>
    
<?php if (!in_array($current_page, ['login.php', 'register.php', 'forgot_password.php', 'reset_password.php'])): ?>
        
    <div class="main-container">
        <header>
            <!-- Logo -->
            <div class="logo-container">
                <a href="index.php" class="logo">
                    <h1>
                        <span class="flow-text">FLOW</span><span class="fitt-text">FITT</span>
                    </h1>
                </a>
            </div>

            <!-- Mostrar barra de búsqueda solo en index.php -->
            <?php if ($current_page == 'index.php'): ?>
            <div class="header-filters">
                <div class="search-bar">
                    <input type="text" placeholder="Buscar productos..." aria-label="Buscar productos">
                    <button type="button">Buscar</button>
                </div>
                
                <!-- Botón de filtros con dropdown -->
                <div class="filters-container">
                    <button type="button" class="filters-toggle" id="filtersToggle" aria-label="Filtros">
                        <i class="fa fa-filter"></i>
                    </button>
                    
                    <!-- Dropdown de filtros -->
                    <div class="filters-dropdown" id="filtersDropdown">
                        <div class="filters-dropdown-header">
                            <h3>
                                <i class="fa fa-filter"></i>
                                Filtros de Búsqueda
                            </h3>
                        </div>
                        
                        <div class="filters-dropdown-content" id="filtersDropdownContent">
                            <!-- El contenido se cargará dinámicamente desde index.php -->
                        </div>
                        
                        <div class="filters-dropdown-footer">
                            <div class="filter-actions">
                                <button class="btn-apply" onclick="window.pagination.aplicarFiltros(); filtersSystem.closeFilters();">
                                    Aplicar
                                </button>
                                <button class="btn-clear" onclick="window.pagination.limpiarFiltros();">
                                    Limpiar
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Overlay -->
                <div class="filters-overlay" id="filtersOverlay"></div>
            </div>
        <?php endif; ?>

            <!-- Área de usuario y carrito -->
            <div class="user-area">
                <!-- Carrito de compras con dropdown -->
                <div class="cart-container">
                    <button class="cart-btn" id="cartButton" aria-label="Carrito de compras">
                        <span class="icon-wrap" aria-hidden="true">
                            <i class="fa fa-shopping-cart" aria-hidden="true"></i>
                        </span>
                    </button>

                    <!-- Dropdown del carrito -->
                    <div class="cart-dropdown" id="cartDropdown">
                        <div class="cart-dropdown-header">
                            <h3>
                                <i class="fa fa-shopping-cart" aria-hidden="true"></i>
                                Mi Carrito
                            </h3>
                        </div>

                        <div class="cart-dropdown-items" id="cartDropdownItems">
                            <!-- Los items se cargarán dinámicamente -->
                        </div>

                        <div class="cart-dropdown-footer" id="cartDropdownFooter" style="display: none;">
                            <div class="cart-total">
                                <span class="cart-total-label">Total:</span>
                                <span class="cart-total-amount" id="cartTotalAmount">$0</span>
                            </div>
                            <div class="cart-dropdown-actions">
                                <a href="cart.php" class="btn-view-cart">Ver Carrito</a>
                                <a href="checkout.php" class="btn-checkout">Finalizar</a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Overlay del carrito -->
                <div class="cart-overlay" id="cartOverlay"></div>

                <?php if (isset($_SESSION['user_id'])): ?>
                <!-- Perfil de usuario con dropdown -->
                <div class="user-profile" id="userProfile">
                    <div class="user-avatar">
                        <i class="fas fa-user"></i>
                    </div>
                    <span class="user-name-display">
                        <?php 
                            echo htmlspecialchars($_SESSION['user_name']);
                            if (isset($_SESSION['user_lastname']) && !empty($_SESSION['user_lastname'])) {
                                echo ' ' . htmlspecialchars($_SESSION['user_lastname']);
                            }
                        ?>
                    </span>
                    <i class="fas fa-chevron-down dropdown-arrow"></i>
                    
                    <!-- Badge de wishlist en el avatar -->
                    <span class="wishlist-badge" id="wishlist-count">0</span>
                </div>

                <!-- Menú desplegable -->
                <div class="user-dropdown" id="userDropdown">
                    <div class="dropdown-header">
                        <div class="user-name">
                            <?php 
                                echo htmlspecialchars($_SESSION['user_name']);
                                if (isset($_SESSION['user_lastname']) && !empty($_SESSION['user_lastname'])) {
                                    echo ' ' . htmlspecialchars($_SESSION['user_lastname']);
                                }
                            ?>
                        </div>
                        <div class="user-email"><?php echo htmlspecialchars($_SESSION['user_email'] ?? 'usuario@email.com'); ?></div>
                    </div>
                    <div class="dropdown-menu">
                        <a href="profile.php" class="dropdown-item">
                            <i class="fas fa-user-circle"></i>
                            Mi Perfil
                        </a>
                        <a href="orders.php" class="dropdown-item">
                            <i class="fas fa-box"></i>
                            Mis Pedidos
                        </a>
                        <a href="wishlist.php" class="dropdown-item">
                            <i class="fa fa-heart" aria-hidden="true"></i>
                            Lista de Deseos
                            <span class="dropdown-badge" id="dropdown-wishlist-count">0</span>
                        </a>
                        <div class="dropdown-divider"></div>
                        <a href="logout.php" class="dropdown-item logout">
                            <i class="fas fa-sign-out-alt"></i>
                            Cerrar Sesión
                        </a>
                    </div>
                </div>

                <!-- Overlay para cerrar dropdown -->
                <div class="dropdown-overlay" id="dropdownOverlay"></div>
                <?php else: ?>
                <!-- Mostrar opciones de login/register si no está logueado -->
                <div class="auth-buttons">
                    <a href="login.php" class="login-btn">Iniciar Sesión</a>
                    <a href="register.php" class="register-btn">Registrarse</a>
                </div>
                <?php endif; ?>
            </div>
        </header>

        <script>
        // Sistema de carrito desplegable
        const cartDropdownSystem = {
            cartButton: null,
            cartDropdown: null,
            cartOverlay: null,
            cartItems: [],
            
            init() {
                this.cartButton = document.getElementById('cartButton');
                this.cartDropdown = document.getElementById('cartDropdown');
                this.cartOverlay = document.getElementById('cartOverlay');
                
                // Event listeners
                this.cartButton.addEventListener('click', (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    this.toggleCart();
                });
                
                this.cartOverlay.addEventListener('click', () => this.closeCart());
                
                // Cerrar con ESC
                document.addEventListener('keydown', (e) => {
                    if (e.key === 'Escape' && this.cartDropdown.classList.contains('active')) {
                        this.closeCart();
                    }
                });
                
                // Cargar carrito inicial
                this.loadCart();
            },
            
            toggleCart() {
                const isActive = this.cartDropdown.classList.contains('active');
                if (isActive) {
                    this.closeCart();
                } else {
                    this.openCart();
                }
            },
            
            openCart() {
                this.cartDropdown.classList.add('active');
                this.cartOverlay.classList.add('active');
                this.loadCart(); // Recargar al abrir
            },
            
            closeCart() {
                this.cartDropdown.classList.remove('active');
                this.cartOverlay.classList.remove('active');
            },
            
            async loadCart() {
                try {
                    const response = await fetch('api/cart.php');
                    const data = await response.json();
                    
                    if (data.success) {
                        this.cartItems = data.cart || data.carrito || [];
                        this.renderCart();
                        this.updateCartCount(data.total_items || 0);
                    } else {
                        console.error('Error al cargar carrito:', data.error);
                    }
                } catch (error) {
                    console.error('Error al cargar carrito:', error);
                }
            },
            
            renderCart() {
                const container = document.getElementById('cartDropdownItems');
                const footer = document.getElementById('cartDropdownFooter');
                
                if (this.cartItems.length === 0) {
                    container.innerHTML = `
                        <div class="cart-dropdown-empty">
                            <i class="fa fa-shopping-cart" aria-hidden="true"></i>
                            <p><strong>Tu carrito está vacío</strong></p>
                            <p>Agrega productos para comenzar</p>
                        </div>
                    `;
                    footer.style.display = 'none';
                    return;
                }
                
                footer.style.display = 'block';
                
                container.innerHTML = this.cartItems.map(item => `
                    <div class="cart-dropdown-item">
                        <img src="get_image.php?id=${item.imagen_id || 0}" 
                             alt="${item.nombre}"
                             class="cart-item-image"
                             onerror="this.src='assets/img/no-image.png'">
                        <div class="cart-item-info">
                            <div class="cart-item-name">${item.nombre}</div>
                            <div class="cart-item-details">
                                <span>Cant: ${item.cantidad}</span>
                                ${item.talle ? `<span>Talle: ${item.talle}</span>` : ''}
                            </div>
                            <div class="cart-item-price">$${item.precio_unitario.toLocaleString()}</div>
                        </div>
                        <button class="cart-item-remove" 
                                onclick="cartDropdownSystem.removeItem(${item.id_carrito})"
                                title="Eliminar">
                            <i class="fa fa-times" aria-hidden="true"></i>
                        </button>
                    </div>
                `).join('');
                
                // Calcular total
                const total = this.cartItems.reduce((sum, item) => 
                    sum + (item.precio_unitario * item.cantidad), 0
                );
                
                document.getElementById('cartTotalAmount').textContent = 
                    `$${total.toLocaleString()}`;
            },
            
            async removeItem(cartId) {
                try {
                    const response = await fetch(`api/cart.php?id=${cartId}`, {
                        method: 'DELETE'
                    });
                    
                    const data = await response.json();
                    
                    if (data.success) {
                        this.loadCart();
                    }
                } catch (error) {
                    console.error('Error al eliminar item:', error);
                }
            },
            
            updateCartCount(count) {
                const cartCount = document.getElementById('cart-count');
                if (cartCount) {
                    cartCount.textContent = count;
                    cartCount.style.display = count > 0 ? 'flex' : 'none';
                }
            }
        };
        
        // Inicializar cuando carga el DOM
        document.addEventListener('DOMContentLoaded', () => {
            cartDropdownSystem.init();
        });
        </script>
    <?php endif; ?>
    <main>