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
$logo_url = $_POST['logo_url'] ?? '';
$descripcion = $_POST['descripcion'] ?? '';

$stmt = $conn->prepare("INSERT INTO marca (nombre, logo_url, descripcion, activa) VALUES (?, ?, ?, 1)");
$stmt->bind_param("sss", $nombre, $logo_url, $descripcion);

if ($stmt->execute()) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => $conn->error]);
}

$stmt->close();
$conn->close();
?>