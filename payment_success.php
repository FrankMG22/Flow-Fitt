<?php
session_start();
require_once 'conexion.php';
require_once 'header.php';

$pedido_id = $_GET['pedido_id'] ?? 0;
?>

<main>
    <section class="payment-result">
        <div class="result-container success">
            <div class="result-icon">✅</div>
            <h1>¡Pago Exitoso!</h1>
            <p>Tu pedido #<?php echo $pedido_id; ?> ha sido procesado correctamente.</p>
            <p>Recibirás un email de confirmación shortly.</p>
            
            <div class="result-actions">
                <a href="index.php" class="btn-primary">Seguir comprando</a>
                <a href="orders.php" class="btn-secondary">Ver mis pedidos</a>
            </div>
        </div>
    </section>
</main>

<?php 
// Limpiar carrito después de pago exitoso
if ($pedido_id > 0) {
    $_SESSION['carrito'] = [];
}
require_once 'footer.php'; 
?>