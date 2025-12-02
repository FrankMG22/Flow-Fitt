<?php
session_name('admin_session');
session_start();

if (!isset($_SESSION['admin_id'])) {
}
require_once '../conexion.php';

header('Content-Type: application/json');

$database = new Database();
$conn = $database->getConnection();

if (!$conn) {
    echo json_encode([]);
    exit;
}

// Cambiar ORDER BY nombre a ORDER BY id_categoria
$sql = "SELECT id_categoria, nombre, nombre_tipo as tipo, descripcion, activa 
        FROM categoria 
        WHERE activa = 1 
        ORDER BY id_categoria ASC";

$result = $conn->query($sql);
$categorias = [];

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $categorias[] = $row;
    }
}

echo json_encode($categorias);
$conn->close();
?>