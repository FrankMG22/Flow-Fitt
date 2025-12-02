<?php
// Verificar si ya hay sesión iniciada
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Verificar si el usuario está logueado y tiene productos en el carrito
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

if (empty($_SESSION['carrito'])) {
    header("Location: cart.php");
    exit;
}

require_once 'conexion.php';

// Calcular totales
$total = 0;
$total_items = 0;
$ahorro_total = 0;

foreach ($_SESSION['carrito'] as $item) {
    $subtotal = $item['precio'] * $item['cantidad'];
    $total += $subtotal;
    $total_items += $item['cantidad'];
    
    if (isset($item['precio_oferta']) && $item['precio_oferta'] > 0) {
        $ahorro_total += ($item['precio_original'] - $item['precio_oferta']) * $item['cantidad'];
    }
}

require_once 'header.php';
?>

<main class="checkout">
    <link rel="stylesheet" href="assets/fontawesome/css/all.min.css">
    <link rel="stylesheet" href="css/checkout.css">
    <!-- Barra de progreso mejorada -->
    <section class="checkout-steps" id="stepsBar">
        <div class="step active" data-step="1">
            <div class="dot">1</div>
            <div class="label">Contacto</div>
        </div>
        <div class="line"></div>
        <div class="step" data-step="2">
            <div class="dot">2</div>
            <div class="label">Entrega</div>
        </div>
        <div class="line"></div>
        <div class="step" data-step="3">
            <div class="dot">3</div>
            <div class="label">Pago</div>
        </div>
    </section>

    <section class="checkout-content">
        <div class="checkout-left">
            <form id="checkout-form">
                <!-- Paso 1: Datos de contacto -->
                <div class="checkout-step active" id="step-1">
                    <h2>Datos de Contacto</h2>
                    
                    <div class="form-group">
                        <label for="email"><i class="fa fa-envelope" aria-hidden="true"></i> Email *</label>
                        <input type="email" id="email" name="email" required placeholder="tu@email.com">
                    </div>
                    
                    <div class="form-group">
                        <label for="codigo_postal"><i class="fa fa-map-marker" aria-hidden="true"></i> Código Postal *</label>
                        <input type="text" id="codigo_postal" name="codigo_postal" required placeholder="Ej: 3700">
                    </div>
                    
                    <button type="button" class="btn-next" onclick="nextStep()">Continuar <i class="fa fa-chevron-right" aria-hidden="true"></i></button>
                </div>

                <!-- Paso 2: Método de entrega -->
                <div class="checkout-step" id="step-2">
                    <div class="delivery-header">
                        <h2><i class="fa fa-truck" aria-hidden="true"></i> Método de Entrega</h2>
                        <button type="button" id="changeCp" class="btn-small">Cambiar CP <span id="cpDisplay">3700</span></button>
                    </div>

                    <!-- Envío a domicilio -->
                    <div class="delivery-section">
                        <div class="section-caption">Envío a domicilio</div>
                        
                        <label class="delivery-option">
                            <input type="radio" name="delivery" value="correo" data-price="9460">
                            <div class="option-info">
                                <div class="option-name">Correo Argentino Clásico - Envío a domicilio</div>
                                <div class="option-desc">Llega entre martes 14/10 y miércoles 15/10</div>
                            </div>
                            <div class="option-price">$9.460,00</div>
                        </label>

                        <label class="delivery-option">
                            <input type="radio" name="delivery" value="oca" data-price="16307.52">
                            <div class="option-info">
                                <div class="option-name">OCA Envío a domicilio</div>
                                <div class="option-desc">Llega a partir de lunes 27/10</div>
                            </div>
                            <div class="option-price">$16.307,52</div>
                        </label>
                    </div>

                    <!-- Retirar por -->
                    <div class="delivery-section">
                        <div class="section-caption">Retirar por</div>
                        
                        <label class="delivery-option">
                            <input type="radio" name="delivery" value="punto1" data-price="6866.01">
                            <div class="option-info">
                                <div class="option-name">Punto de retiro</div>
                                <div class="option-desc">
                                    Retirás entre el martes 14/10 y el miércoles 15/10<br>
                                    Lunes a viernes, de 07:00 a 13:00
                                </div>
                            </div>
                            <div class="option-price">$6.866,01</div>
                        </label>

                        <label class="delivery-option">
                            <input type="radio" name="delivery" value="punto2" data-price="12350.22">
                            <div class="option-info">
                                <div class="option-name">Punto de retiro</div>
                                <div class="option-desc">
                                    Retirás el jueves 16/10<br>
                                    Lunes a viernes, de 08:00 a 12:00
                                </div>
                            </div>
                            <div class="option-price">$12.350,22</div>
                        </label>

                        <label class="delivery-option">
                            <input type="radio" name="delivery" value="midway" data-price="0">
                            <div class="option-info">
                                <div class="option-name">Retiro en FlowFitt</div>
                                <div class="option-desc">
                                    Podés retirar una vez que el pedido figure como empaquetado. OBLIGATORIO: NÚMERO DE PEDIDO.<br>
                                    Presidencia Roque Sáenz Peña
                                </div>
                            </div>
                            <div class="option-price free">Gratis</div>
                        </label>
                    </div>

                    <!-- Información de envío -->
                    <div class="shipping-form">
                        <h3><i class="fa fa-cube" aria-hidden="true"></i> Información de Envío</h3>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="nombre">Nombre completo *</label>
                                <input type="text" id="nombre" name="nombre" required>
                            </div>
                            <div class="form-group">
                                <label for="telefono">Teléfono *</label>
                                <input type="tel" id="telefono" name="telefono" required>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="direccion">Dirección *</label>
                            <input type="text" id="direccion" name="direccion" required>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="ciudad">Ciudad *</label>
                                <input type="text" id="ciudad" name="ciudad" required>
                            </div>
                            <div class="form-group">
                                <label for="provincia">Provincia *</label>
                                <input type="text" id="provincia" name="provincia" required>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="observaciones">Observaciones (opcional)</label>
                            <textarea id="observaciones" name="observaciones" rows="3"></textarea>
                        </div>
                    </div>

                    <div class="checkout-actions">
                        <button type="button" class="btn-prev" onclick="previousStep()"><i class="fa fa-chevron-left" aria-hidden="true"></i> Volver</button>
                        <button type="button" class="btn-next" onclick="nextStep()">Continuar al Pago <i class="fa fa-chevron-right" aria-hidden="true"></i></button>
                    </div>
                </div>

                <!-- Paso 3: Método de pago -->
                <div class="checkout-step" id="step-3">
                    <h2><i class="fa fa-credit-card-alt" aria-hidden="true"></i> Método de Pago</h2>
                    
                    <div class="payment-note">
                        Pagos con transferencias bancarias: enviar comprobante con nombre completo y número de orden al WhatsApp indicado. 
                        Retiro en pickup: presentar el número de pedido y nombre completo.
                    </div>

                    <div class="order-summary-box">
                        <div><strong id="sumEmail">correo@example.com</strong></div>
                        <div id="sumAddress">Dirección, CP, Provincia, Localidad</div>
                        <div id="sumShipping">Método de envío seleccionado</div>
                    </div>

                    <div class="payment-methods">
                        <div class="payment-method">
                            <input type="radio" id="mercadopago" name="payment_method" value="mercadopago" checked>
                            <label for="mercadopago">
                                <div class="pay-info">
                                    <div class="pay-name">Pagar con Mercado Pago</div>
                                    <div class="pay-desc">Tarjeta, débito, efectivo y dinero en cuenta</div>
                                </div>
                                <div class="pay-logo">MP</div>
                            </label>
                        </div>
                    </div>

                    <div class="checkout-actions">
                        <button type="button" class="btn-prev" onclick="previousStep()"><i class="fa fa-chevron-left" aria-hidden="true"></i> Volver</button>
                        <button type="button" class="btn-confirm" onclick="confirmOrder()"><i class="fa fa-check" aria-hidden="true"></i> Realizar Pedido</button>
                    </div>
                    
                    <div class="security-notice">
                        <p><i class="fa fa-lock" aria-hidden="true"></i> Tu información está protegida. No almacenamos datos de tarjetas de crédito.</p>
                    </div>
                </div>
            </form>
        </div>

        <!-- Resumen del pedido -->
        <aside class="checkout-summary">
            <h3><i class="fa fa-list" aria-hidden="true"></i> Resumen de tu Pedido</h3>
            
            <div class="order-items">
                <?php foreach ($_SESSION['carrito'] as $item): ?>
                <div class="order-item">
                    <?php
                    // Estrategia robusta para obtener la imagen
                    $imagen_url = 'assets/img/no-image.png';
                    $producto_id = null;
                    
                    // Buscar el producto_id de diferentes maneras
                    if (isset($item['producto_id']) && !empty($item['producto_id'])) {
                        $producto_id = $item['producto_id'];
                    } elseif (isset($item['id']) && !empty($item['id'])) {
                        $producto_id = $item['id'];
                    } elseif (is_numeric(key($_SESSION['carrito']))) {
                        // Si las keys del array son los IDs de producto
                        $producto_id = key($_SESSION['carrito']);
                    }
                    
                    // Si encontramos un producto_id, usar get_image.php
                    if ($producto_id) {
                        $imagen_url = "get_image.php?producto=" . $producto_id;
                    }
                    
                    // DEBUG: Ver qué URL se está generando
                    // echo "<!-- DEBUG: producto_id: $producto_id, imagen_url: $imagen_url -->";
                    ?>
                    <img src="<?php echo htmlspecialchars($imagen_url); ?>" 
                        alt="<?php echo htmlspecialchars($item['nombre']); ?>"
                        onerror="this.onerror=null; this.src='assets/img/no-image.png'"
                        style="width: 60px; height: 60px; object-fit: cover; border-radius: 8px;">
                    <div class="item-details">
                        <h4><?php echo htmlspecialchars($item['nombre']); ?></h4>
                        <p>Cantidad: <?php echo $item['cantidad']; ?></p>
                        <p class="item-price">$<?php echo number_format($item['precio'] * $item['cantidad'], 0); ?></p>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <div class="order-totals">
                <div class="total-line">
                    <span>Subtotal (<?php echo $total_items; ?> productos):</span>
                    <span>$<?php echo number_format($total, 0); ?></span>
                </div>
                
                <?php if ($ahorro_total > 0): ?>
                <div class="total-line savings">
                    <span>💰 Ahorras:</span>
                    <span>-$<?php echo number_format($ahorro_total, 0); ?></span>
                </div>
                <?php endif; ?>
                
                <div class="total-line" id="summaryShippingLine" style="display:none">
                    <span>Envío:</span>
                    <span id="summaryShipping">$0</span>
                </div>
                
                <div class="total-line grand-total">
                    <span>Total:</span>
                    <span id="summaryGrand">$<?php echo number_format($total, 0); ?></span>
                </div>
            </div>
        </aside>
    </section>
</main>

<script>
const baseTotal = <?php echo (int)$total; ?>;
let currentStep = 1;
let shippingCost = 0;

function formatMoney(n) { 
    return '$' + n.toLocaleString('es-AR', {minimumFractionDigits:0}); 
}

function updateTotals() {
    const line = document.getElementById('summaryShippingLine');
    const ship = document.getElementById('summaryShipping');
    const grand = document.getElementById('summaryGrand');
    
    if (shippingCost > 0 || shippingCost === 0) {
        line.style.display = 'flex';
        ship.textContent = formatMoney(Math.round(shippingCost));
    }
    
    const totalFinal = baseTotal + shippingCost;
    grand.textContent = formatMoney(Math.round(totalFinal));
}

function updateStepIndicator() {
    document.querySelectorAll('.checkout-steps .step').forEach(step => {
        step.classList.remove('active');
    });
    document.querySelector(`.checkout-steps .step[data-step="${currentStep}"]`).classList.add('active');
}

function nextStep() {
    // Validaciones por paso
    if (currentStep === 1) {
        const email = document.getElementById('email').value.trim();
        const cp = document.getElementById('codigo_postal').value.trim();
        
        if (!email || !cp) {
            alert('Por favor completá tu email y código postal');
            return;
        }
        document.getElementById('cpDisplay').textContent = cp;
        
    } else if (currentStep === 2) {
        const selectedDelivery = document.querySelector('.delivery-option input:checked');
        if (!selectedDelivery) {
            alert('Por favor seleccioná un método de entrega');
            return;
        }
        
        // Validar formulario de envío
        const requiredFields = ['nombre', 'telefono', 'direccion', 'ciudad', 'provincia'];
        for (const field of requiredFields) {
            const element = document.getElementById(field);
            if (!element.value.trim()) {
                alert('Por favor completá todos los campos obligatorios de envío');
                element.focus();
                return;
            }
        }
        
        // Actualizar resumen visual
        const email = document.getElementById('email').value.trim();
        const address = `${document.getElementById('direccion').value}, ${document.getElementById('ciudad').value}, ${document.getElementById('provincia').value}, CP ${document.getElementById('codigo_postal').value}`;
        const shipText = selectedDelivery.closest('.delivery-option').querySelector('.option-name').textContent;
        
        document.getElementById('sumEmail').textContent = email;
        document.getElementById('sumAddress').textContent = address;
        document.getElementById('sumShipping').textContent = shipText + ` - ${document.getElementById('summaryShipping').textContent}`;
    }
    
    // Cambiar al siguiente paso
    document.getElementById(`step-${currentStep}`).classList.remove('active');
    currentStep++;
    document.getElementById(`step-${currentStep}`).classList.add('active');
    updateStepIndicator();
}

function previousStep() {
    document.getElementById(`step-${currentStep}`).classList.remove('active');
    currentStep--;
    document.getElementById(`step-${currentStep}`).classList.add('active');
    updateStepIndicator();
}

// Event listeners para opciones de envío
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.delivery-option input').forEach(radio => {
        radio.addEventListener('change', function() {
            shippingCost = parseFloat(this.dataset.price || '0');
            updateTotals();
        });
    });
    
    // Cambiar CP
    document.getElementById('changeCp').addEventListener('click', function() {
        const cp = prompt('Ingresa tu Código Postal', document.getElementById('cpDisplay').textContent);
        if (cp) { 
            document.getElementById('cpDisplay').textContent = cp;
            document.getElementById('codigo_postal').value = cp;
        }
    });
    
    updateTotals();
});

async function confirmOrder() {
    const paymentMethod = document.querySelector('input[name="payment_method"]:checked').value;
    
    if (paymentMethod !== 'mercadopago') {
        alert('⚠️ Por el momento solo aceptamos pagos con MercadoPago');
        return;
    }
    
    // Recopilar todos los datos
    const orderData = {
        email: document.getElementById('email').value.trim(),
        cp: document.getElementById('codigo_postal').value.trim(),
        shipping: {
            nombre: document.getElementById('nombre').value.trim(),
            telefono: document.getElementById('telefono').value.trim(),
            direccion: document.getElementById('direccion').value.trim(),
            ciudad: document.getElementById('ciudad').value.trim(),
            provincia: document.getElementById('provincia').value.trim(),
            observaciones: document.getElementById('observaciones').value.trim()
        },
        delivery_method: document.querySelector('.delivery-option input:checked')?.value || '',
        shipping_cost: shippingCost,
        payment_method: paymentMethod,
        total: baseTotal + shippingCost,
        items: <?php echo json_encode($_SESSION['carrito']); ?>,
        user_id: <?php echo $_SESSION['user_id']; ?>
    };
    
    try {
        const btn = document.querySelector('.btn-confirm');
        btn.disabled = true;
        btn.textContent = 'Procesando...';
        
        const response = await fetch('api/create_mp_preference.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(orderData)
        });
        
        const data = await response.json();
        
        if (data.success && data.preference_id) {
            window.location.href = `https://www.mercadopago.com.ar/checkout/v1/redirect?preference_id=${data.preference_id}`;
        } else if (data.success && data.init_point) {
            window.location.href = data.init_point;
        } else {
            throw new Error(data.error || 'Error al crear el pago');
        }
        
    } catch (error) {
        console.error('Error:', error);
        alert('❌ Error al procesar el pago: ' + error.message);
        
        const btn = document.querySelector('.btn-confirm');
        btn.disabled = false;
        btn.textContent = '✅ Realizar Pedido';
    }
}
</script>

<?php require_once 'footer.php'; ?>