<?php
require_once 'conexion.php';
require_once 'auth.php';

$id_producto = isset($_GET['id']) ? intval($_GET['id']) : 0;
$producto = null;

if ($id_producto > 0) {
    $database = new Database();
    $conn = $database->getConnection();
    
    if ($conn) {
        $stmt = $conn->prepare("SELECT p.*, c.nombre as categoria_nombre, m.nombre as marca_nombre 
                               FROM productos p
                               LEFT JOIN categoria c ON p.categoria_id_categoria = c.id_categoria
                               LEFT JOIN marca m ON p.marca_id_marca = m.id_marca
                               WHERE p.id_productos = ? AND p.activo = 1");
        $stmt->bind_param("i", $id_producto);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $producto = $result->fetch_assoc();
            // Convertir string de tallas a array
            $producto['tallas_array'] = explode(',', $producto['talla']);
        }
        
        $stmt->close();
        $conn->close();
    }
}

if (!$producto) {
    header("Location: index.php");
    exit;
}

require_once 'header.php';

$precioOriginal = floatval($producto['precio']);
$descuento = floatval($producto['descuento']);
$precioFinal = $descuento > 0 ? $precioOriginal * (1 - $descuento / 100) : $precioOriginal;
?>

<main>
    <div class="product-detail">
        <!-- Columna de imágenes -->
        <div class="product-images">
            <img id="detalle-img-principal" 
                 src="<?php echo htmlspecialchars($producto['imagen_url'] ?: 'assets/img/default-product.jpg'); ?>" 
                 alt="<?php echo htmlspecialchars($producto['nombre']); ?>">
        </div>

        <!-- Columna de información -->
        <div class="product-info">
            <h1><?php echo htmlspecialchars($producto['nombre']); ?></h1>
            
            <div class="precio-container">
                <?php if ($descuento > 0): ?>
                    <p class="precio-original">$<?php echo number_format($precioOriginal, 2); ?></p>
                    <p class="precio-oferta">$<?php echo number_format($precioFinal, 2); ?></p>
                    <span class="badge-oferta">-<?php echo $descuento; ?>%</span>
                <?php else: ?>
                    <p class="precio">$<?php echo number_format($precioOriginal, 2); ?></p>
                <?php endif; ?>
            </div>

            <p class="descripcion"><?php echo nl2br(htmlspecialchars($producto['descripcion'])); ?></p>

            <!-- Selector de tallas -->
            <div class="tallas-disponibles">
                <h3>Tallas disponibles:</h3>
                <div class="tallas-grid">
                    <?php foreach ($producto['tallas_array'] as $talla): ?>
                        <button class="talla-btn" data-talla="<?php echo trim($talla); ?>">
                            <?php echo trim($talla); ?>
                        </button>
                    <?php endforeach; ?>
                </div>
                <input type="hidden" id="talla-seleccionada" value="">
            </div>

            <div class="info-adicional">
                <p><strong>Color:</strong> <?php echo htmlspecialchars($producto['color']); ?></p>
                <p><strong>Categoría:</strong> <?php echo htmlspecialchars($producto['categoria_nombre']); ?></p>
                <p><strong>Marca:</strong> <?php echo htmlspecialchars($producto['marca_nombre']); ?></p>
                <p><strong>Stock:</strong> <?php echo $producto['stock']; ?> unidades</p>
            </div>

            <button class="btn-agregar-carrito" onclick="agregarAlCarrito(<?php echo $producto['id_productos']; ?>)">
                🛒 Agregar al Carrito
            </button>
        </div>
    </div>
</main>


<script>
// Manejar selección de tallas
document.querySelectorAll('.talla-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        document.querySelectorAll('.talla-btn').forEach(b => b.classList.remove('selected'));
        this.classList.add('selected');
        document.getElementById('talla-seleccionada').value = this.dataset.talla;
    });
});

function agregarAlCarrito(idProducto) {
    const tallaSeleccionada = document.getElementById('talla-seleccionada').value;
    
    if (!tallaSeleccionada) {
        alert('Por favor selecciona una talla');
        return;
    }
    
    fetch('agregar_carrito.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ 
            id_producto: idProducto, 
            cantidad: 1,
            talla: tallaSeleccionada
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            const cartCount = document.getElementById('cart-count');
            if (cartCount) {
                cartCount.textContent = data.total_items;
            }
            alert('Producto agregado al carrito');
        } else {
            alert(data.message || 'Error al agregar producto');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error al agregar producto');
    });
}
</script>

<?php require_once 'footer.php'; ?>