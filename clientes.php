<?php
require_once 'conexion.php';
require_once 'auth.php'; // <- Agregar esta línea
// Resto del código...
$database = new Database();
$pdo = $database->getPDOConnection();

echo "<h2>👥 Gestión de Clientes</h2>";

// Insertar cliente de ejemplo
if (isset($_POST['agregar_cliente'])) {
    $stmt = $pdo->prepare("INSERT INTO Cliente (nombre, apellido, email, telefono, direccion_envio, dni) 
                          VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([
        $_POST['nombre'],
        $_POST['apellido'],
        $_POST['email'],
        $_POST['telefono'],
        $_POST['direccion'],
        $_POST['dni']
    ]);
    echo "<p style='color: green;'>✅ Cliente agregado exitosamente</p>";
}

// Mostrar formulario para agregar cliente
echo '
<form method="POST" style="max-width: 500px; margin: 20px; padding: 20px; border: 1px solid #ddd; border-radius: 8px;">
    <h3>Agregar Nuevo Cliente</h3>
    <input type="text" name="nombre" placeholder="Nombre" required style="width: 100%; padding: 8px; margin: 5px 0;">
    <input type="text" name="apellido" placeholder="Apellido" required style="width: 100%; padding: 8px; margin: 5px 0;">
    <input type="email" name="email" placeholder="Email" required style="width: 100%; padding: 8px; margin: 5px 0;">
    <input type="text" name="telefono" placeholder="Teléfono" style="width: 100%; padding: 8px; margin: 5px 0;">
    <input type="text" name="dni" placeholder="DNI" style="width: 100%; padding: 8px; margin: 5px 0;">
    <textarea name="direccion" placeholder="Dirección de envío" style="width: 100%; padding: 8px; margin: 5px 0;"></textarea>
    <button type="submit" name="agregar_cliente" style="background: #007bff; color: white; padding: 10px; border: none; border-radius: 4px;">Agregar Cliente</button>
</form>';

// Mostrar clientes existentes
$clientes = $pdo->query("SELECT * FROM Cliente ORDER BY id_cliente DESC");
echo "<h3>Clientes Registrados</h3>";
echo "<table border='1' style='width: 100%; border-collapse: collapse;'>
        <tr style='background: #f8f9fa;'>
            <th>ID</th><th>Nombre</th><th>Email</th><th>Teléfono</th><th>DNI</th>
        </tr>";

foreach ($clientes as $cliente) {
    echo "<tr>
            <td>{$cliente['id_cliente']}</td>
            <td>{$cliente['nombre']} {$cliente['apellido']}</td>
            <td>{$cliente['email']}</td>
            <td>{$cliente['telefono']}</td>
            <td>{$cliente['dni']}</td>
          </tr>";
}
echo "</table>";
?>