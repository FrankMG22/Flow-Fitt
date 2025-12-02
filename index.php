<?php
require_once 'conexion.php';
require_once 'auth.php';

// Obtener categorías y marcas para filtros dinámicos
$categorias = [];
$marcas = [];
$database = new Database();
$conn = $database->getConnection();

if ($conn) {
    // Obtener categorías - SIMPLIFICADO (sin género)
    $result = $conn->query("SELECT id_categoria, nombre, 
                           (SELECT COUNT(*) FROM productos WHERE categoria_id_categoria = categoria.id_categoria AND activo = 1) as producto_count
                           FROM categoria 
                           WHERE activa = 1 
                           ORDER BY nombre");
    
    if ($result && $result->num_rows > 0) {
        while($categoria = $result->fetch_assoc()) {
            $categorias[] = $categoria;
        }
    }
    
    // Obtener marcas - SIMPLIFICADO
    $result = $conn->query("SELECT id_marca, nombre,
                           (SELECT COUNT(*) FROM productos WHERE marca_id_marca = marca.id_marca AND activo = 1) as producto_count
                           FROM marca 
                           WHERE activa = 1 
                           ORDER BY nombre");
    
    if ($result && $result->num_rows > 0) {
        while($marca = $result->fetch_assoc()) {
            $marcas[] = $marca;
        }
    }
    
    $conn->close();
}

// Configuración del carrusel - Puedes agregar o quitar slides aquí
$carousel_slides = [
    [
        'image' => 'assets/img/carrusel/imagen.png',
        'eyebrow' => 'AHORA TENES',
        'title_black' => 'NUEVAS',
        'title_accent' => 'COLECCIONES',
        'subtitle' => 'DE LAS MEJORES MARCAS.',
        'cta_text' => 'Comprar Ahora'
    ],
    [
        'image' => 'assets/img/carrusel/imagen1.png',
        'eyebrow' => 'DESCUBRE',
        'title_black' => 'ESTILO',
        'title_accent' => 'DEPORTIVO',
        'subtitle' => 'MODA Y RENDIMIENTO EN UNO.',
        'cta_text' => 'Ver Más'
    ],
    [
        'image' => 'assets/img/carrusel/imagen2.png',
        'eyebrow' => 'APROVECHA',
        'title_black' => 'OFERTAS',
        'title_accent' => 'ESPECIALES',
        'subtitle' => 'HASTA 50% DE DESCUENTO.',
        'cta_text' => 'Ver Ofertas'
    ]
];

require_once 'header.php'; 
?>

<link rel="stylesheet" href="css/widgets.css">

<div class="main-container">
    <aside class="filter-sidebar" id="filterSidebar">
        <div class="filter-group">
            <h4>Categoría</h4>
            <div class="filter-options">
                <div class="filter-option">
                    <input type="checkbox" id="cat-todos" checked>
                    <label for="cat-todos">Todos</label>
                </div>
                <?php foreach ($categorias as $categoria): ?>
                <div class="filter-option">
                    <input type="checkbox" id="cat-<?php echo $categoria['id_categoria']; ?>" data-categoria="<?php echo $categoria['id_categoria']; ?>">
                    <label for="cat-<?php echo $categoria['id_categoria']; ?>"><?php echo htmlspecialchars($categoria['nombre']); ?></label>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        
        <!-- Filtro por Marca -->
        <div class="filter-group">
            <h4>Marca</h4>
            <div class="filter-options">
                <div class="filter-option">
                    <input type="checkbox" id="marca-todas" checked>
                    <label for="marca-todas">Todas</label>
                    
                </div>
                <?php foreach ($marcas as $marca): ?>
                <div class="filter-option">
                    <input type="checkbox" id="marca-<?php echo $marca['id_marca']; ?>" data-marca="<?php echo $marca['id_marca']; ?>">
                    <label for="marca-<?php echo $marca['id_marca']; ?>">
                        <?php echo htmlspecialchars($marca['nombre']); ?>
                    </label>
                    
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        
        <!-- Filtro por Oferta -->
        <div class="filter-group">
            <h4>Oferta</h4>
            <div class="filter-options">
                <div class="filter-option">
                    <input type="checkbox" id="oferta-todas" checked>
                    <label for="oferta-todas">Todas</label>
                </div>
                <div class="filter-option">
                    <input type="checkbox" id="oferta-con">
                    <label for="oferta-con">En oferta</label>
                </div>
                <div class="filter-option">
                    <input type="checkbox" id="oferta-sin">
                    <label for="oferta-sin">Sin oferta</label>
                </div>
            </div>
        </div>
    </aside>

    <!-- Overlay para móvil - DEBE ESTAR FUERA del aside -->
    <div class="filter-overlay" id="filterOverlay"></div>
    
    <!-- Contenido principal -->
    <main class="main-content">
        <!-- Hero Carousel -->
        <section class="hero-carousel">
            <div class="carousel-container">
                <div class="carousel-slides" id="carouselSlides">
                    <?php foreach ($carousel_slides as $index => $slide): ?>
                    <div class="carousel-slide">
                        <div class="hero-content">
                            <small class="hero-eyebrow"><?php echo htmlspecialchars($slide['eyebrow']); ?></small>
                            <h2 class="hero-title">
                                <span class="hero-title-black"><?php echo htmlspecialchars($slide['title_black']); ?></span>
                                <span class="hero-title-accent"><?php echo htmlspecialchars($slide['title_accent']); ?></span>
                            </h2>
                            <p class="hero-subtitle"><?php echo htmlspecialchars($slide['subtitle']); ?></p>
                            <a href="#productos-container" class="hero-cta">
                                <?php echo htmlspecialchars($slide['cta_text']); ?> 
                                <i class="fa fa-chevron-right" aria-hidden="true"></i>
                            </a>
                        </div>
                        <div class="hero-image-container">
                            <img src="<?php echo htmlspecialchars($slide['image']); ?>" 
                                 alt="Slide <?php echo $index + 1; ?>"
                                 onerror="this.src='assets/img/no-image.png'">
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- Controles del carrusel -->
                <div class="carousel-controls">
                    <button class="carousel-btn" onclick="heroCarousel.prev()" aria-label="Anterior">
                        <i class="fa fa-chevron-left" aria-hidden="true"></i>
                    </button>
                    
                    <div class="carousel-indicators" id="carouselIndicators">
                        <?php foreach ($carousel_slides as $index => $slide): ?>
                        <div class="carousel-indicator <?php echo $index === 0 ? 'active' : ''; ?>" 
                             onclick="heroCarousel.goToSlide(<?php echo $index; ?>)"
                             data-slide="<?php echo $index; ?>">
                        </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <button class="carousel-btn" onclick="heroCarousel.next()" aria-label="Siguiente">
                        <i class="fa fa-chevron-right" aria-hidden="true"></i>
                    </button>
                </div>
            </div>
        </section>

        <!-- ✨ WIDGETS DINÁMICOS ✨ -->
        <div id="dynamic-widgets-container"></div>

        <!-- Barra de información -->
        <section class="info-bar">
            <div class="info-item">
                <div class="info-icon">
                    <i class="fa fa-truck" aria-hidden="true"></i>
                </div>
                <div class="info-content">
                    <h4>Envío Gratis</h4>
                    <p>En compras desde $50.000</p>
                </div>
            </div>

            <div class="info-item">
                <div class="info-icon">
                    <i class="fa fa-shield-alt" aria-hidden="true"></i>
                </div>
                <div class="info-content">
                    <h4>Compra Segura</h4>
                    <p>Mercado Pago y Tarjetas</p>
                </div>
            </div>

            <div class="info-item">
                <div class="info-icon">
                    <i class="fa fa-headset" aria-hidden="true"></i>
                </div>
                <div class="info-content">
                    <h4>¿Necesitas ayuda?</h4>
                    <p class="info-phone">+54 9 364 417-0405</p>
                </div>
            </div>

            <div class="info-item">
                <div class="info-icon">
                    <i class="fa fa-undo" aria-hidden="true"></i>
                </div>
                <div class="info-content">
                    <h4>Devoluciones</h4>
                    <p>15 días para cambios</p>
                </div>
            </div>
        </section>

        <!-- Selector de productos por página -->
        <div class="products-per-page" style="display: flex;">
            <label>Mostrar:</label>
            <select onchange="window.pagination.cambiarProductosPorPagina(parseInt(this.value))">
                <option value="15" selected>12 productos</option>
                <option value="30">24 productos</option>
                <option value="45">36 productos</option>
                <option value="60">48 productos</option>
            </select>
        </div>

        <!-- Contenedor de productos -->
        <section class="productos" id="productos-container">
            <div class="loading-products">
                <div class="spinner"></div>
                <p>Cargando productos...</p>
            </div>
        </section>
    </main>
</div>

<script>
// Sistema de carrusel para el hero
const heroCarousel = {
    currentSlide: 0,
    totalSlides: <?php echo count($carousel_slides); ?>,
    slidesContainer: null,
    indicators: null,
    autoplayInterval: null,
    autoplayDelay: 5000,
    
    init() {
        this.slidesContainer = document.getElementById('carouselSlides');
        this.indicators = document.querySelectorAll('.carousel-indicator');
        
        if (!this.slidesContainer) {
            console.warn('Carousel container not found');
            return;
        }
        
        // Iniciar autoplay
        this.startAutoplay();
        
        // Pausar autoplay al hover
        const carousel = document.querySelector('.hero-carousel');
        if (carousel) {
            carousel.addEventListener('mouseenter', () => this.stopAutoplay());
            carousel.addEventListener('mouseleave', () => this.startAutoplay());
        }
        
        // Soporte para gestos táctiles
        this.setupTouchControls();
        
        // Soporte para teclado
        document.addEventListener('keydown', (e) => {
            if (e.key === 'ArrowLeft') this.prev();
            if (e.key === 'ArrowRight') this.next();
        });
        
        console.log('Carrusel inicializado correctamente');
    },
    
    goToSlide(index) {
        if (index < 0 || index >= this.totalSlides) return;
        
        this.currentSlide = index;
        const offset = -index * 100;
        this.slidesContainer.style.transform = `translateX(${offset}%)`;
        
        // Actualizar indicadores
        this.indicators.forEach((indicator, i) => {
            indicator.classList.toggle('active', i === index);
        });
        
        // Reiniciar autoplay
        this.restartAutoplay();
    },
    
    next() {
        const nextSlide = (this.currentSlide + 1) % this.totalSlides;
        this.goToSlide(nextSlide);
    },
    
    prev() {
        const prevSlide = (this.currentSlide - 1 + this.totalSlides) % this.totalSlides;
        this.goToSlide(prevSlide);
    },
    
    startAutoplay() {
        this.autoplayInterval = setInterval(() => this.next(), this.autoplayDelay);
    },
    
    stopAutoplay() {
        if (this.autoplayInterval) {
            clearInterval(this.autoplayInterval);
            this.autoplayInterval = null;
        }
    },
    
    restartAutoplay() {
        this.stopAutoplay();
        this.startAutoplay();
    },
    
    setupTouchControls() {
        let startX = 0;
        let currentX = 0;
        let isDragging = false;
        
        const carousel = document.querySelector('.carousel-container');
        if (!carousel) return;
        
        carousel.addEventListener('touchstart', (e) => {
            startX = e.touches[0].clientX;
            isDragging = true;
            this.stopAutoplay();
        });
        
        carousel.addEventListener('touchmove', (e) => {
            if (!isDragging) return;
            currentX = e.touches[0].clientX;
        });
        
        carousel.addEventListener('touchend', () => {
            if (!isDragging) return;
            
            const diff = startX - currentX;
            const threshold = 50;
            
            if (Math.abs(diff) > threshold) {
                if (diff > 0) {
                    this.next();
                } else {
                    this.prev();
                }
            }
            
            isDragging = false;
            this.startAutoplay();
        });
    }
};

// Sistema de filtros dropdown
const filtersSystem = {
    filtersToggle: null,
    filtersDropdown: null,
    filtersOverlay: null,
    isInitialized: false,

    init() {
        if (this.isInitialized) {
            console.log('Sistema de filtros ya inicializado');
            return;
        }

        this.filtersToggle = document.getElementById('filtersToggle');
        this.filtersDropdown = document.getElementById('filtersDropdown');
        this.filtersOverlay = document.getElementById('filtersOverlay');

        if (!this.filtersToggle || !this.filtersDropdown) {
            console.warn('Elementos de filtros no encontrados');
            return;
        }

        console.log('Inicializando sistema de filtros dropdown...');

        // Click en el botón
        this.filtersToggle.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            this.toggleFilters();
        });

        // Click en el overlay
        if (this.filtersOverlay) {
            this.filtersOverlay.addEventListener('click', () => {
                this.closeFilters();
            });
        }

        // Cerrar con ESC
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && this.filtersDropdown.classList.contains('active')) {
                this.closeFilters();
            }
        });

        // Prevenir que clicks dentro del dropdown lo cierren
        this.filtersDropdown.addEventListener('click', (e) => {
            e.stopPropagation();
        });

        this.isInitialized = true;
        console.log('Sistema de filtros dropdown inicializado');
    },

    toggleFilters() {
        const isActive = this.filtersDropdown.classList.contains('active');
        
        if (isActive) {
            this.closeFilters();
        } else {
            this.openFilters();
        }
    },

    openFilters() {
        console.log('Abriendo filtros dropdown...');
        this.filtersDropdown.classList.add('active');
        if (this.filtersOverlay) {
            this.filtersOverlay.classList.add('active');
        }
    },

    closeFilters() {
        console.log('Cerrando filtros dropdown...');
        this.filtersDropdown.classList.remove('active');
        if (this.filtersOverlay) {
            this.filtersOverlay.classList.remove('active');
        }
    }
};

// ========== 🎨 SISTEMA DE WIDGETS DINÁMICOS ========== 
const widgetsSystem = {
    config: {},
    
    async init() {
        console.log('🎨 Inicializando sistema de widgets...');
        await this.cargarConfiguracion();
        await this.renderizarWidgets();
    },
    
    async cargarConfiguracion() {
        try {
            const response = await fetch('api/api_obtener_configuracion_publica.php');
            const data = await response.json();
            
            if (data.success) {
                this.config = data.config;
                console.log('✅ Configuración cargada:', this.config);
            }
        } catch (error) {
            console.error('❌ Error cargando configuración:', error);
        }
    },
    
    async renderizarWidgets() {
        const container = document.getElementById('dynamic-widgets-container');
        if (!container) return;
        
        container.innerHTML = '';
        
        // Widget HOT SALE
        if (this.config.widget_hot_sale) {
            const hotSaleWidget = await this.crearWidgetHotSale();
            if (hotSaleWidget) container.appendChild(hotSaleWidget);
        }
        
        // Widget Destacados
        if (this.config.widget_destacados) {
            const destacadosWidget = await this.crearWidgetDestacados();
            if (destacadosWidget) container.appendChild(destacadosWidget);
        }
    },
    
    async crearWidgetHotSale() {
        try {
            const response = await fetch('api/api_obtener_hot_sale.php');
            const data = await response.json();
            
            if (!data.success || data.productos.length === 0) {
                console.log('No hay productos en HOT SALE');
                return null;
            }
            
            const section = document.createElement('section');
            section.className = 'hot-sale-section';
            section.style.cssText = `
                background: linear-gradient(135deg, #ff6b6b 0%, #ee5a6f 100%);
                padding: 3rem 2rem;
                margin: 2rem 0;
                border-radius: 12px;
                box-shadow: 0 10px 30px rgba(238, 90, 111, 0.3);
            `;
            
            section.innerHTML = `
                <div style="text-align: center; margin-bottom: 2rem;">
                    <div style="display: inline-flex; align-items: center; gap: 0.5rem; background: rgba(255,255,255,0.2); padding: 0.5rem 1.5rem; border-radius: 50px; margin-bottom: 1rem;">
                        <span style="font-size: 1.5rem;">🔥</span>
                        <span style="color: white; font-weight: bold; font-size: 0.9rem;">HOT SALE</span>
                    </div>
                    <h2 style="color: white; font-size: 2.5rem; margin: 0; text-shadow: 2px 2px 4px rgba(0,0,0,0.2);">
                        ¡OFERTAS IMPERDIBLES!
                    </h2>
                    <p style="color: rgba(255,255,255,0.9); margin-top: 0.5rem; font-size: 1.1rem;">
                        Hasta ${data.descuento_minimo}% de descuento en productos seleccionados
                    </p>
                </div>
                <div class="hot-sale-grid" style="
                    display: grid;
                    grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
                    gap: 1.5rem;
                    margin-top: 2rem;
                ">
                    ${data.productos.map(producto => this.crearTarjetaProducto(producto, true)).join('')}
                </div>
            `;
            
            return section;
        } catch (error) {
            console.error('Error creando widget HOT SALE:', error);
            return null;
        }
    },
    
    async crearWidgetDestacados() {
        try {
            const response = await fetch('api/api_obtener_destacados.php');
            const data = await response.json();
            
            if (!data.success || data.productos.length === 0) {
                console.log('No hay productos destacados');
                return null;
            }
            
            const section = document.createElement('section');
            section.className = 'destacados-section';
            section.style.cssText = `
                padding: 3rem 2rem;
                margin: 2rem 0;
                background: #f8f9fa;
                border-radius: 12px;
            `;
            
            section.innerHTML = `
                <div style="text-align: center; margin-bottom: 2rem;">
                    <div style="display: inline-flex; align-items: center; gap: 0.5rem; background: #ffc107; padding: 0.5rem 1.5rem; border-radius: 50px; margin-bottom: 1rem;">
                        <span style="font-size: 1.5rem;">⭐</span>
                        <span style="color: #333; font-weight: bold; font-size: 0.9rem;">DESTACADOS</span>
                    </div>
                    <h2 style="color: #333; font-size: 2rem; margin: 0;">
                        Los Más Populares
                    </h2>
                    <p style="color: #666; margin-top: 0.5rem;">
                        Los productos favoritos de nuestros clientes
                    </p>
                </div>
                <div class="destacados-grid" style="
                    display: grid;
                    grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
                    gap: 1.5rem;
                    margin-top: 2rem;
                ">
                    ${data.productos.map(producto => this.crearTarjetaProducto(producto, false)).join('')}
                </div>
            `;
            
            return section;
        } catch (error) {
            console.error('Error creando widget Destacados:', error);
            return null;
        }
    },
    
    crearTarjetaProducto(producto, isHotSale = false) {
        const imagenSrc = producto.imagen && producto.mime_type 
            ? `data:${producto.mime_type};base64,${producto.imagen}`
            : 'assets/img/no-image.png';
        
        const precioOriginal = parseFloat(producto.precio_original);
        const precioFinal = parseFloat(producto.precio_final);
        const descuento = parseFloat(producto.descuento);
        
        const cardBg = isHotSale ? 'white' : '#fff';
        const cardShadow = isHotSale ? '0 8px 20px rgba(0,0,0,0.15)' : '0 4px 10px rgba(0,0,0,0.1)';
        
        return `
            <div class="producto-card" style="
                background: ${cardBg};
                border-radius: 12px;
                overflow: hidden;
                box-shadow: ${cardShadow};
                transition: transform 0.3s ease, box-shadow 0.3s ease;
                cursor: pointer;
                position: relative;
            " onmouseover="this.style.transform='translateY(-8px)'; this.style.boxShadow='0 12px 30px rgba(0,0,0,0.2)';"
               onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='${cardShadow}';">
                
                ${descuento > 0 ? `
                    <div style="
                        position: absolute;
                        top: 10px;
                        right: 10px;
                        background: ${isHotSale ? '#ff6b6b' : '#52796f'};
                        color: white;
                        padding: 0.5rem 0.75rem;
                        border-radius: 8px;
                        font-weight: bold;
                        font-size: 0.9rem;
                        z-index: 1;
                        box-shadow: 0 4px 8px rgba(0,0,0,0.2);
                    ">
                        -${descuento.toFixed(0)}%
                    </div>
                ` : ''}
                
                <div style="
                    width: 100%;
                    height: 250px;
                    background: #f8f9fa;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    overflow: hidden;
                ">
                    <img src="${imagenSrc}" 
                         alt="${producto.nombre}"
                         style="
                            max-width: 100%;
                            max-height: 100%;
                            object-fit: contain;
                         "
                         onerror="this.src='assets/img/no-image.png'">
                </div>
                
                <div style="padding: 1.5rem;">
                    <div style="
                        font-size: 0.75rem;
                        color: #666;
                        text-transform: uppercase;
                        letter-spacing: 0.5px;
                        margin-bottom: 0.5rem;
                    ">
                        ${producto.marca || 'Sin marca'}
                    </div>
                    
                    <h3 style="
                        margin: 0 0 0.5rem 0;
                        font-size: 1.1rem;
                        color: #333;
                        line-height: 1.4;
                        height: 2.8em;
                        overflow: hidden;
                        display: -webkit-box;
                        -webkit-line-clamp: 2;
                        -webkit-box-orient: vertical;
                    ">
                        ${producto.nombre}
                    </h3>
                    
                    ${producto.color ? `
                        <div style="
                            font-size: 0.85rem;
                            color: #666;
                            margin-bottom: 1rem;
                        ">
                            Color: <strong>${producto.color}</strong>
                        </div>
                    ` : ''}
                    
                    <div style="margin-top: 1rem;">
                        ${descuento > 0 ? `
                            <div style="
                                font-size: 0.9rem;
                                color: #999;
                                text-decoration: line-through;
                                margin-bottom: 0.25rem;
                            ">
                                $${precioOriginal.toFixed(2)}
                            </div>
                        ` : ''}
                        
                        <div style="
                            font-size: 1.5rem;
                            font-weight: bold;
                            color: ${isHotSale ? '#ff6b6b' : '#52796f'};
                        ">
                            $${precioFinal.toFixed(2)}
                        </div>
                    </div>
                    
                    <button onclick="window.location.href='producto.php?id=${producto.id}'" style="
                        width: 100%;
                        margin-top: 1rem;
                        padding: 0.75rem;
                        background: ${isHotSale ? '#ff6b6b' : '#52796f'};
                        color: white;
                        border: none;
                        border-radius: 8px;
                        font-weight: bold;
                        cursor: pointer;
                        transition: all 0.3s ease;
                    " onmouseover="this.style.opacity='0.9'; this.style.transform='scale(1.05)';"
                       onmouseout="this.style.opacity='1'; this.style.transform='scale(1)';">
                        Ver Detalles
                    </button>
                </div>
            </div>
        `;
    }
};

// UN SOLO DOMContentLoaded para inicializar todo
document.addEventListener('DOMContentLoaded', () => {
    console.log('=== Inicializando todos los sistemas ===');
    
    // 1. Inicializar carrusel
    heroCarousel.init();
    
    // 2. Inicializar filtros dropdown
    setTimeout(() => {
        filtersSystem.init();
        
        // 3. Mover el contenido de filtros al dropdown
        const filterGroups = document.querySelectorAll('.filter-sidebar .filter-group');
        const dropdownContent = document.getElementById('filtersDropdownContent');
        
        if (filterGroups.length > 0 && dropdownContent) {
            console.log('Moviendo filtros al dropdown...');
            filterGroups.forEach(group => {
                dropdownContent.appendChild(group.cloneNode(true));
            });
        }
    }, 200);
    
    // 4. Inicializar widgets dinámicos
    setTimeout(() => {
        widgetsSystem.init();
    }, 500);
    
    console.log('=== Inicialización completa ===');
});
</script>

<script src="js/main.js"></script>


<?php require_once 'footer.php'; ?>