// main.js - Versión unificada con paginación
document.addEventListener('DOMContentLoaded', () => {
    // Variables globales para paginación
    let currentPage = 1;
    let productsPerPage = 15;
    let totalProducts = 0;
    let currentFilters = {};
    let productosGlobal = [];
    let categoriasGlobal = [];
    let marcasGlobal = [];

    // ==================== FUNCIONES GLOBALES (DEFINIR PRIMERO) ====================

    // Hacer funciones disponibles globalmente ANTES de usarlas
    window.pagination = {
        cambiarPagina: (nuevaPagina) => {
            const totalPages = Math.ceil(totalProducts / productsPerPage);
            if (nuevaPagina < 1 || nuevaPagina > totalPages) return;
            cargarProductos(currentFilters, nuevaPagina);
        },
        
        cambiarProductosPorPagina: (cantidad) => {
            productsPerPage = cantidad;
            currentPage = 1;
            cargarProductos(currentFilters, currentPage);
        },
        
        aplicarFiltros: () => {
            const categorias = [];
            const marcas = [];
            let ofertas = null;
            let busqueda = '';
            
            document.querySelectorAll('input[data-categoria]:checked').forEach(cb => {
                categorias.push(cb.dataset.categoria);
            });
            
            document.querySelectorAll('input[data-marca]:checked').forEach(cb => {
                marcas.push(cb.dataset.marca);
            });
            
            if (document.getElementById('oferta-con')?.checked) {
                ofertas = 'con';
            } else if (document.getElementById('oferta-sin')?.checked) {
                ofertas = 'sin';
            }
            
            // Obtener búsqueda
            const searchInput = document.querySelector('.search-bar input');
            if (searchInput && searchInput.value.trim()) {
                busqueda = searchInput.value.trim();
            }
            
            currentPage = 1;
            cargarProductos({ categorias, marcas, ofertas, busqueda }, 1);
        },
        
        limpiarFiltros: () => {
            document.querySelectorAll('.filter-options input[type="checkbox"]').forEach(cb => {
                cb.checked = false;
            });
            
            const catTodos = document.getElementById('cat-todos');
            const marcaTodas = document.getElementById('marca-todas');
            const ofertaTodas = document.getElementById('oferta-todas');
            
            if (catTodos) catTodos.checked = true;
            if (marcaTodas) marcaTodas.checked = true;
            if (ofertaTodas) ofertaTodas.checked = true;
            
            // Limpiar búsqueda
            const searchInput = document.querySelector('.search-bar input');
            if (searchInput) {
                searchInput.value = '';
            }
            
            currentPage = 1;
            cargarProductos({}, 1);
        }
    };

    // ==================== INICIALIZAR ====================
    
    cargarProductos({}, 1);
    cargarFiltros();
    configurarEventosGlobales();

    // ==================== SISTEMA DE PAGINACIÓN ====================

    async function cargarProductos(filtros = {}, page = 1) {
        const container = document.getElementById('productos-container') || document.querySelector('.productos');
        if (!container) return;

        container.innerHTML = '<div class="loading-products"><div class="spinner"></div><p>Cargando productos...</p></div>';
        
        currentFilters = filtros;
        currentPage = page;
        
        console.log('Aplicando filtros:', filtros, 'Página:', page);
        
        const params = new URLSearchParams();
        if (filtros.categorias && filtros.categorias.length > 0) {
            params.append('categorias', filtros.categorias.join(','));
        }
        if (filtros.marcas && filtros.marcas.length > 0) {
            params.append('marcas', filtros.marcas.join(','));
        }
        if (filtros.ofertas) {
            params.append('ofertas', filtros.ofertas);
        }
        if (filtros.busqueda) {
            params.append('busqueda', filtros.busqueda);
        }
        
        // Agregar parámetros de paginación
        params.append('page', page);
        params.append('perPage', productsPerPage);
        
        const url = 'get_productos.php?' + params.toString();
        console.log('URL de la petición:', url);
        
        try {
            const response = await fetch(url);
            if (!response.ok) {
                throw new Error(`Error HTTP: ${response.status}`);
            }
            const data = await response.json();
            console.log('Respuesta recibida:', data);
            
            if (data.error) {
                throw new Error(data.error);
            }
            
            const productos = data.productos || [];
            const pagination = data.pagination || {};
            
            if (!productos || productos.length === 0) {
                container.innerHTML = `
                    <div class="no-products">
                        <i class="fas fa-box-open"></i>
                        <h3>No se encontraron productos</h3>
                        <p>Intenta con otros filtros</p>
                    </div>
                `;
                return;
            }
            
            // Actualizar datos de paginación
            productosGlobal = productos;
            totalProducts = pagination.totalProducts || productos.length;
            
            // Renderizar productos y paginación
            renderProductosPaginados();
            
        } catch (error) {
            console.error('Error al cargar productos:', error);
            container.innerHTML = `
                <div class="error-products">
                    <i class="fas fa-exclamation-triangle"></i>
                    <h3>Error al cargar productos</h3>
                    <p>${error.message}</p>
                    <button onclick="window.pagination.cambiarPagina(${currentPage})" class="btn-retry">
                        Intentar nuevamente
                    </button>
                </div>
            `;
        }
    }

    function renderProductosPaginados() {
        const container = document.getElementById('productos-container') || document.querySelector('.productos');
        if (!container) return;
        
        // Renderizar productos
        const productosHTML = productosGlobal.map(producto => {
            const precioOriginal = parseFloat(producto.precio) || 0;
            const precioOferta = parseFloat(producto.precio_oferta) || 0;
            const descuento = parseInt(producto.descuento) || 0;
            const precioFinal = precioOferta > 0 ? precioOferta : precioOriginal;
            const tieneOferta = precioOferta > 0 && descuento > 0;
            
            // Determinar fuente de imagen
            let imagenSrc;
            if (producto.imagen_url && producto.imagen_url !== '') {
                imagenSrc = producto.imagen_url;
            } else {
                imagenSrc = `get_image.php?producto=${producto.id_productos}`;
            }
            
            return `
                <div class="producto-card" data-producto-id="${producto.id_productos}" style="cursor: pointer;">
                    <div class="producto-imagen">
                        <img src="${imagenSrc}" alt="${producto.nombre}" 
                             onerror="this.src='assets/img/placeholder.jpg'">
                        ${tieneOferta ? `<span class="descuento-badge">-${descuento}%</span>` : ''}
                        <button class="btn-agregar-carrito" data-producto-id="${producto.id_productos}">
                            🛒 Agregar
                        </button>
                    </div>
                    <div class="producto-info">
                        <h3 class="producto-nombre">${producto.nombre}</h3>
                        
                        <div class="producto-precios">
                            ${tieneOferta ? `
                                <span class="precio-original">$${precioOriginal.toFixed(2)}</span>
                                <span class="precio-oferta">$${precioFinal.toFixed(2)}</span>
                            ` : `
                                <span class="precio-normal">$${precioFinal.toFixed(2)}</span>
                            `}
                        </div>
                        <div class="producto-meta">
                            <span class="categoria">${producto.categoria_nombre || ''}</span>
                            <span class="marca">${producto.marca_nombre || ''}</span>
                        </div>
                    </div>
                </div>
            `;
        }).join('');
        
        // Renderizar paginación
        const paginacionHTML = renderPaginacion();
        
        container.innerHTML = `
            <div class="productos-grid">
                ${productosHTML}
            </div>
            ${paginacionHTML}
        `;
        
        // Configurar eventos de click en tarjetas
        configurarClickTarjetas();
        
        // Scroll suave al inicio de productos
        if (currentPage > 1) {
            container.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }

    

    function configurarClickTarjetas() {
        document.querySelectorAll('.producto-card').forEach(card => {
            card.addEventListener('click', function(e) {
                // No redirigir si se hace clic en el botón de agregar al carrito
                if (e.target.closest('.btn-agregar-carrito')) {
                    return;
                }
                
                const productoId = this.getAttribute('data-producto-id');
                if (productoId) {
                    window.location.href = `product.php?id=${productoId}`;
                }
            });
        });
    }

    function renderPaginacion() {
        const totalPages = Math.ceil(totalProducts / productsPerPage);
        
        if (totalPages <= 1) return '';
        
        let paginacionHTML = '<div class="pagination">';
        
        // Botón anterior
        paginacionHTML += `
            <button class="pagination-btn ${currentPage === 1 ? 'disabled' : ''}" 
                    onclick="window.pagination.cambiarPagina(${currentPage - 1})"
                    ${currentPage === 1 ? 'disabled' : ''}>
                <i class="fas fa-chevron-left"></i> Anterior
            </button>
        `;
        
        // Números de página
        paginacionHTML += '<div class="pagination-numbers">';
        
        let startPage = Math.max(1, currentPage - 2);
        let endPage = Math.min(totalPages, currentPage + 2);
        
        if (currentPage <= 3) {
            endPage = Math.min(5, totalPages);
        }
        
        if (currentPage >= totalPages - 2) {
            startPage = Math.max(1, totalPages - 4);
        }
        
        if (startPage > 1) {
            paginacionHTML += `
                <button class="pagination-number" onclick="window.pagination.cambiarPagina(1)">1</button>
                ${startPage > 2 ? '<span class="pagination-dots">...</span>' : ''}
            `;
        }
        
        for (let i = startPage; i <= endPage; i++) {
            paginacionHTML += `
                <button class="pagination-number ${i === currentPage ? 'active' : ''}" 
                        onclick="window.pagination.cambiarPagina(${i})">
                    ${i}
                </button>
            `;
        }
        
        if (endPage < totalPages) {
            paginacionHTML += `
                ${endPage < totalPages - 1 ? '<span class="pagination-dots">...</span>' : ''}
                <button class="pagination-number" onclick="window.pagination.cambiarPagina(${totalPages})">${totalPages}</button>
            `;
        }
        
        paginacionHTML += '</div>';
        
        paginacionHTML += `
            <button class="pagination-btn ${currentPage === totalPages ? 'disabled' : ''}" 
                    onclick="window.pagination.cambiarPagina(${currentPage + 1})"
                    ${currentPage === totalPages ? 'disabled' : ''}>
                Siguiente <i class="fas fa-chevron-right"></i>
            </button>
        `;
        
        paginacionHTML += '</div>';
        
        return paginacionHTML;
    }

    // ==================== FILTROS Y CARRITO ====================

    async function cargarFiltros() {
        try {
            console.log('Cargando filtros...');
            
            try {
                const responseCategorias = await fetch('api/categories.php');
                if (responseCategorias.ok) {
                    const dataCategorias = await responseCategorias.json();
                    if (dataCategorias.success && Array.isArray(dataCategorias.categorias)) {
                        categoriasGlobal = dataCategorias.categorias;
                        actualizarFiltrosCategorias();
                    }
                }
            } catch (error) {
                console.warn('No se pudieron cargar categorías:', error);
            }

            try {
                const responseMarcas = await fetch('api/brands.php');
                if (responseMarcas.ok) {
                    const dataMarcas = await responseMarcas.json();
                    if (dataMarcas.success && Array.isArray(dataMarcas.marcas)) {
                        marcasGlobal = dataMarcas.marcas;
                        actualizarFiltrosMarcas();
                    }
                }
            } catch (error) {
                console.warn('No se pudieron cargar marcas:', error);
            }

        } catch (error) {
            console.error('Error general al cargar filtros:', error);
        }
    }

    function actualizarFiltrosCategorias() {
        const filterGroups = document.querySelectorAll('.filter-group');
        let categoriasContainer = null;
        
        for (const group of filterGroups) {
            if (group.querySelector('#cat-todos')) {
                categoriasContainer = group;
                break;
            }
        }
        
        if (!categoriasContainer || !Array.isArray(categoriasGlobal)) return;

        const opcionesExistentes = document.querySelectorAll('.filter-option input[id^="cat-"]:not(#cat-todos)');
        opcionesExistentes.forEach(el => {
            if (el.parentElement) {
                el.parentElement.remove();
            }
        });

        categoriasGlobal.forEach(categoria => {
            const div = document.createElement('div');
            div.className = 'filter-option';
            div.innerHTML = `
                <input type="checkbox" id="cat-${categoria.id || categoria.id_categorias}" 
                       data-categoria="${categoria.id || categoria.id_categorias}">
                <label for="cat-${categoria.id || categoria.id_categorias}">${categoria.nombre || 'Sin nombre'}</label>
            `;
            categoriasContainer.appendChild(div);
        });

        configurarEventosFiltros();
    }

    function actualizarFiltrosMarcas() {
        const filterGroups = document.querySelectorAll('.filter-group');
        let marcasContainer = null;
        
        for (const group of filterGroups) {
            if (group.querySelector('#marca-todas')) {
                marcasContainer = group;
                break;
            }
        }
        
        if (!marcasContainer || !Array.isArray(marcasGlobal)) return;

        const opcionesExistentes = document.querySelectorAll('.filter-option input[id^="marca-"]:not(#marca-todas)');
        opcionesExistentes.forEach(el => {
            if (el.parentElement) {
                el.parentElement.remove();
            }
        });

        marcasGlobal.forEach(marca => {
            const div = document.createElement('div');
            div.className = 'filter-option';
            div.innerHTML = `
                <input type="checkbox" id="marca-${marca.id || marca.id_marcas}" 
                       data-marca="${marca.id || marca.id_marcas}">
                <label for="marca-${marca.id || marca.id_marcas}">${marca.nombre || 'Sin nombre'}</label>
                
            `;
            marcasContainer.appendChild(div);
        });

        configurarEventosFiltros();
    }

    function configurarEventosGlobales() {
        configurarEventosFiltros();
        configurarBusqueda();
        configurarCarrito();
    }

    function configurarEventosFiltros() {
        // Botones de filtros - usar delegación de eventos
        document.body.addEventListener('click', function(e) {
            if (e.target.classList.contains('btn-apply') || e.target.closest('.btn-apply')) {
                window.pagination.aplicarFiltros();
            }
            if (e.target.classList.contains('btn-clear') || e.target.closest('.btn-clear')) {
                window.pagination.limpiarFiltros();
            }
        });
        
        // Aplicar filtros automáticamente - usar delegación
        document.body.addEventListener('change', function(e) {
            if (e.target.matches('input[data-categoria], input[data-marca], #oferta-con, #oferta-sin')) {
                setTimeout(() => window.pagination.aplicarFiltros(), 300);
            }
        });
        
        // Checkboxes "Todos"
        document.body.addEventListener('change', function(e) {
            if (e.target.id === 'cat-todos' && e.target.checked) {
                document.querySelectorAll('input[data-categoria]').forEach(cb => cb.checked = false);
                window.pagination.aplicarFiltros();
            }
            
            if (e.target.id === 'marca-todas' && e.target.checked) {
                document.querySelectorAll('input[data-marca]').forEach(cb => cb.checked = false);
                window.pagination.aplicarFiltros();
            }
        });
    }

    function configurarBusqueda() {
        const searchButton = document.querySelector('.search-bar button');
        const searchInput = document.querySelector('.search-bar input');
        
        if (searchButton && searchInput) {
            searchButton.addEventListener('click', function() {
                const texto = searchInput.value.trim();
                currentFilters.busqueda = texto;
                currentPage = 1;
                cargarProductos(currentFilters, 1);
            });

            searchInput.addEventListener('keydown', function(e) {
                if (e.key === 'Enter') {
                    searchButton.click();
                }
            });
        }
    }

    function configurarCarrito() {
        document.body.addEventListener('click', async function(e) {
            const btn = e.target.closest('.btn-agregar-carrito');
            if (!btn) return;
            
            e.stopPropagation();
            
            const id = btn.getAttribute('data-producto-id');
            if (!id) return;
            
            try {
                const res = await fetch('api/cart.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ id_producto: parseInt(id), cantidad: 1 })
                });
                const data = await res.json();
                
                if (data.success) {
                    const countEl = document.getElementById('cart-count');
                    if (countEl) {
                        countEl.textContent = data.total_items;
                        countEl.style.transform = 'scale(1.3)';
                        setTimeout(() => countEl.style.transform = 'scale(1)', 200);
                    }
                    
                    btn.textContent = '✓ Agregado';
                    btn.style.background = '#27ae60';
                    setTimeout(() => {
                        btn.innerHTML = '🛒 Agregar';
                        btn.style.background = '';
                    }, 1500);
                } else if (data.error) {
                    alert(data.error);
                }
            } catch (err) {
                console.error(err);
                alert('Error al agregar al carrito');
            }
        });
    }

    // Agregar estilos CSS para animaciones
    const style = document.createElement('style');
    style.textContent = `
        @keyframes slideIn {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        @keyframes slideOut {
            from { transform: translateX(0); opacity: 1; }
            to { transform: translateX(100%); opacity: 0; }
        }
        .loading-products { text-align: center; padding: 40px; }
        .spinner { 
            border: 4px solid #f3f3f3; 
            border-top: 4px solid #007bff; 
            border-radius: 50%; 
            width: 40px; 
            height: 40px; 
            animation: spin 2s linear infinite; 
            margin: 0 auto 20px; 
        }
        @keyframes spin { 
            0% { transform: rotate(0deg); } 
            100% { transform: rotate(360deg); } 
        }
        .producto-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 16px rgba(0,0,0,0.2);
            transition: all 0.3s ease;
        }
    `;
    document.head.appendChild(style);
});