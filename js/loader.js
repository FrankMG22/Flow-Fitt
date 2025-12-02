/* =====================================================
   SISTEMA DE CARGA FLOW FITT - loader.js
   ===================================================== */

const FlowFittLoader = {
    // Configuración
    config: {
        minLoadTime: 800, // Tiempo mínimo de carga (ms)
        transitionType: 'slide', // 'curtain', 'fade', 'slide'
        showProgress: true,
        autoHideDelay: 500
    },

    // Estado
    state: {
        isLoading: false,
        startTime: null,
        progress: 0
    },

    // Inicializar el sistema
    init() {
        console.log('🚀 Inicializando sistema de carga Flow Fitt...');
        
        // Crear el loader si no existe
        if (!document.getElementById('pageLoader')) {
            this.createLoader();
        }

        // Configurar eventos de navegación
        this.setupNavigationLoaders();
        
        // Ocultar loader inicial cuando la página carga
        this.hideOnLoad();
        
        console.log('✅ Sistema de carga inicializado');
    },

    // Crear HTML del loader
    createLoader() {
    const loaderHTML = `
        <div class="page-loader" id="pageLoader">
            <div class="loader-spinner">
                <div class="spinner-ring"></div>
                <div class="spinner-ring"></div>
                <div class="spinner-ring"></div>
            </div>
            
            <div class="loader-text" id="loaderText">Cargando</div>
            
            ${this.config.showProgress ? `
                <div class="loader-progress">
                    <div class="loader-progress-bar" id="loaderProgressBar" style="width: 0%"></div>
                </div>
                <div class="loader-percentage" id="loaderPercentage">0%</div>
            ` : ''}
            
            <div class="loader-message" id="loaderMessage"></div>
        </div>
        
        <div class="page-transition ${this.config.transitionType}" id="pageTransition"></div>
    `;

    // Insertar al inicio del body
    document.body.insertAdjacentHTML('afterbegin', loaderHTML);
},

    // Mostrar loader
    show(message = 'Cargando...') {
        console.log('⏳ Mostrando loader:', message);
        
        this.state.isLoading = true;
        this.state.startTime = Date.now();
        this.state.progress = 0;

        const loader = document.getElementById('pageLoader');
        const loaderText = document.getElementById('loaderText');
        const loaderMessage = document.getElementById('loaderMessage');
        
        if (loader) {
            loader.classList.remove('hidden');
            if (loaderText) loaderText.textContent = message;
            if (loaderMessage) loaderMessage.textContent = '';
            
            // Simular progreso
            if (this.config.showProgress) {
                this.simulateProgress();
            }
        }
    },

    // Ocultar loader
    hide() {
        console.log('✨ Ocultando loader');
        
        const elapsedTime = Date.now() - this.state.startTime;
        const remainingTime = Math.max(0, this.config.minLoadTime - elapsedTime);

        setTimeout(() => {
            const loader = document.getElementById('pageLoader');
            const progressBar = document.getElementById('loaderProgressBar');
            
            // Completar progreso
            if (progressBar) {
                progressBar.style.width = '100%';
            }

            setTimeout(() => {
                if (loader) {
                    loader.classList.add('hidden');
                }
                this.state.isLoading = false;
                this.state.progress = 0;
            }, 300);

        }, remainingTime);
    },

    // Simular progreso
    simulateProgress() {
        const progressBar = document.getElementById('loaderProgressBar');
        const percentage = document.getElementById('loaderPercentage');
        
        if (!progressBar || !percentage) return;

        const interval = setInterval(() => {
            if (!this.state.isLoading) {
                clearInterval(interval);
                return;
            }

            // Incremento no lineal del progreso
            const increment = Math.random() * 15;
            this.state.progress = Math.min(this.state.progress + increment, 90);

            progressBar.style.width = this.state.progress + '%';
            percentage.textContent = Math.round(this.state.progress) + '%';

        }, 200);
    },

    // Actualizar mensaje
    updateMessage(message) {
        const loaderMessage = document.getElementById('loaderMessage');
        if (loaderMessage) {
            loaderMessage.textContent = message;
        }
    },

    // Ocultar cuando la página carga
    hideOnLoad() {
        if (document.readyState === 'complete') {
            setTimeout(() => this.hide(), this.config.autoHideDelay);
        } else {
            window.addEventListener('load', () => {
                setTimeout(() => this.hide(), this.config.autoHideDelay);
            });
        }
    },

    // Configurar loaders para navegación
    setupNavigationLoaders() {
        // Interceptar todos los links
        document.addEventListener('click', (e) => {
            const link = e.target.closest('a');
            
            if (link && !link.hasAttribute('data-no-loader')) {
                const href = link.getAttribute('href');
                
                // Solo para links internos
                if (href && !href.startsWith('#') && !href.startsWith('javascript:') 
                    && !link.hasAttribute('target') 
                    && href.startsWith('/') || href.includes(window.location.hostname)) {
                    
                    e.preventDefault();
                    this.navigateWithLoader(href);
                }
            }
        });

        // Interceptar formularios
        document.addEventListener('submit', (e) => {
            const form = e.target;
            
            if (form && !form.hasAttribute('data-no-loader')) {
                this.show('Procesando...');
            }
        });
    },

    // Navegar con loader
    navigateWithLoader(url, message = 'Cargando página...') {
        this.showTransition();
        this.show(message);

        setTimeout(() => {
            window.location.href = url;
        }, 400);
    },

    // Mostrar transición de página
    showTransition() {
        const transition = document.getElementById('pageTransition');
        if (transition) {
            transition.classList.add('active');
        }
    },

    // Ocultar transición
    hideTransition() {
        const transition = document.getElementById('pageTransition');
        if (transition) {
            transition.classList.remove('active');
        }
    },

    // Loader para contenido específico
    showContentLoader(containerId, message = 'Cargando...') {
        const container = document.getElementById(containerId);
        if (!container) return;

        const loaderHTML = `
            <div class="inline-loader">
                <div class="inline-loader-spinner"></div>
                <span>${message}</span>
            </div>
        `;

        container.innerHTML = loaderHTML;
    },

    // Skeleton loader para productos
    showProductsSkeleton(containerId, count = 8) {
        const container = document.getElementById(containerId);
        if (!container) return;

        let skeletonHTML = '<div class="products-loading">';
        
        for (let i = 0; i < count; i++) {
            skeletonHTML += `
                <div class="skeleton-card">
                    <div class="skeleton skeleton-image"></div>
                    <div class="skeleton skeleton-text"></div>
                    <div class="skeleton skeleton-text short"></div>
                    <div class="skeleton skeleton-text medium"></div>
                </div>
            `;
        }
        
        skeletonHTML += '</div>';
        container.innerHTML = skeletonHTML;
    },

    // Agregar clase loading a botón
    addButtonLoader(button) {
        if (button) {
            button.classList.add('btn-loading');
            button.disabled = true;
        }
    },

    // Remover clase loading de botón
    removeButtonLoader(button) {
        if (button) {
            button.classList.remove('btn-loading');
            button.disabled = false;
        }
    },

    // Fetch con loader automático
    async fetchWithLoader(url, options = {}, message = 'Cargando...') {
        this.show(message);
        
        try {
            const response = await fetch(url, options);
            const data = await response.json();
            
            this.hide();
            return data;
            
        } catch (error) {
            console.error('Error en fetch:', error);
            this.hide();
            throw error;
        }
    }
};

// =====================================================
// UTILIDADES ADICIONALES
// =====================================================

// Animar entrada de contenido
function animateContentIn(selector) {
    const elements = document.querySelectorAll(selector);
    elements.forEach((el, index) => {
        el.style.opacity = '0';
        el.style.transform = 'translateY(20px)';
        
        setTimeout(() => {
            el.style.transition = 'all 0.6s ease';
            el.style.opacity = '1';
            el.style.transform = 'translateY(0)';
        }, index * 100);
    });
}

// Lazy loading de imágenes con loader
function setupLazyLoading() {
    const images = document.querySelectorAll('img[data-src]');
    
    const imageObserver = new IntersectionObserver((entries, observer) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const img = entry.target;
                const placeholder = img.parentElement.querySelector('.skeleton-image');
                
                img.src = img.dataset.src;
                
                img.onload = () => {
                    img.classList.add('loaded');
                    if (placeholder) {
                        placeholder.style.display = 'none';
                    }
                };
                
                observer.unobserve(img);
            }
        });
    });
    
    images.forEach(img => imageObserver.observe(img));
}
// Implementar lazy loading con loader
function setupImageLoading() {
    const images = document.querySelectorAll('.producto-imagen[data-src]');
    
    const imageObserver = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const img = entry.target;
                const skeleton = img.previousElementSibling;
                
                // Mostrar skeleton mientras carga
                if (skeleton && skeleton.classList.contains('skeleton')) {
                    skeleton.style.display = 'block';
                }
                
                img.src = img.dataset.src;
                
                img.onload = () => {
                    img.classList.add('loaded');
                    if (skeleton) {
                        skeleton.style.display = 'none';
                    }
                };
                
                imageObserver.unobserve(img);
            }
        });
    });
    
    images.forEach(img => imageObserver.observe(img));
}

// Llamar cuando se cargan los productos
document.addEventListener('DOMContentLoaded', setupImageLoading);
// =====================================================
// INICIALIZACIÓN AUTOMÁTICA
// =====================================================

// Inicializar cuando el DOM esté listo
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => {
        FlowFittLoader.init();
    });
} else {
    FlowFittLoader.init();
}

// Exportar para uso global
window.FlowFittLoader = FlowFittLoader;