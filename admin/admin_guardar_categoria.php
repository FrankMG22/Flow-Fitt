<?php
session_name('admin_session');
session_start();

if (!isset($_SESSION['admin_id'])) {
}
require_once '../conexion.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
    exit;
}

$database = new Database();
$conn = $database->getConnection();

$nombre = $_POST['nombre'] ?? '';
$tipo = $_POST['tipo'] ?? '';
$descripcion = $_POST['descripcion'] ?? '';

$stmt = $conn->prepare("INSERT INTO categoria (nombre, nombre_tipo, descripcion, activa) VALUES (?, ?, ?, 1)");
$stmt->bind_param("sss", $nombre, $tipo, $descripcion);

if ($stmt->execute()) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => $conn->error]);
}

$stmt->close();
$conn->close();
?>