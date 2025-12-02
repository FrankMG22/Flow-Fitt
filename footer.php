    <footer>
            <div class="footer-content">
                <p>© 2025 FlowFitt - Todos los derechos reservados</p>
                <div class="footer-links">
                    <a href="terminos.php">Términos y Condiciones</a>
                    <a href="privacidad.php">Política de Privacidad</a>
                    <a href="contacto.php">Contacto</a>
                </div>
            </div>
        </footer>
    
    <!-- Scripts globales -->
    <script>
    // Función básica para el toggle de contraseña
    document.addEventListener('DOMContentLoaded', function() {
        // Toggle para mostrar/ocultar contraseña
        const toggleButtons = document.querySelectorAll('#toggle-password');
        toggleButtons.forEach(button => {
            button.addEventListener('click', function() {
                const passwordField = this.previousElementSibling;
                if (passwordField.type === 'password') {
                    passwordField.type = 'text';
                    this.textContent = '🔒';
                } else {
                    passwordField.type = 'password';
                    this.textContent = '👁️';
                }
            });
        });
        
        // Actualizar contador del carrito
        const cartCount = document.getElementById('cart-count');
        if (cartCount) {
            // Aquí iría la lógica real para obtener items del carrito
            const cartItems = JSON.parse(localStorage.getItem('cart')) || [];
            const totalItems = cartItems.reduce((total, item) => total + item.cantidad, 0);
            cartCount.textContent = totalItems;
        }
    });
    </script>
    
    <!-- Scripts específicos por página -->
    <?php 
    $current_page = basename($_SERVER['PHP_SELF']);
    
    if ($current_page == 'index.php'): ?>
    <script src="js/main.js" defer></script>
    <?php endif; ?>
</body>
</html>
