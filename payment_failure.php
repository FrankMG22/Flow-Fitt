<?php
session_start();
require_once 'conexion.php';
require_once 'header.php';

$pedido_id = $_GET['pedido_id'] ?? 0;
?>

<main>
    <section class="payment-result">
        <div class="result-container error">
            <div class="result-icon">❌</div>
            <h1>Pago Rechazado</h1>
            <p>Lo sentimos, hubo un problema con tu pago.</p>
            <p>Pedido #<?php echo $pedido_id; ?></p>
            
            <div class="result-actions">
                <a href="cart.php" class="btn-primary">Volver al carrito</a>
                <a href="index.php" class="btn-secondary">Seguir comprando</a>
            </div>
            
            <div class="help-info">
                <p><strong>¿Necesitas ayuda?</strong></p>
                <p>Contacta con nuestro soporte: soporte@flowfitt.com</p>
            </div>
        </div>
    </section>
</main>

<?php require_once 'footer.php'; ?>