<?php
session_start();
require_once 'conexion.php';
require_once 'header.php';

$pedido_id = $_GET['pedido_id'] ?? 0;
?>

<main>
    <section class="payment-result">
        <div class="result-container warning">
            <div class="result-icon">⏳</div>
            <h1>Pago Pendiente</h1>
            <p>Tu pedido #<?php echo $pedido_id; ?> está siendo procesado.</p>
            <p>Te notificaremos cuando se complete el pago.</p>
            
            <div class="result-actions">
                <a href="index.php" class="btn-primary">Seguir comprando</a>
                <a href="orders.php" class="btn-secondary">Ver estado del pedido</a>
            </div>
            
            <div class="pending-info">
                <p><strong>Los pagos pendientes pueden demorar hasta 24 horas en acreditarse.</strong></p>
            </div>
        </div>
    </section>
</main>

<?php require_once 'footer.php'; ?>