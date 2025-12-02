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

$id = isset($_POST['id_categoria']) ? intval($_POST['id_categoria']) : 0;
$nombre = $_POST['nombre'] ?? '';
$tipo = $_POST['tipo'] ?? '';
$descripcion = $_POST['descripcion'] ?? '';

if ($id <= 0) {
    echo json_encode(['success' => false, 'message' => 'ID inválido']);
    exit;
}

$database = new Database();
$conn = $database->getConnection();

$stmt = $conn->prepare("UPDATE categoria SET nombre = ?, nombre_tipo = ?, descripcion = ? WHERE id_categoria = ?");
$stmt->bind_param("sssi", $nombre, $tipo, $descripcion, $id);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Categoría actualizada']);
} else {
    echo json_encode(['success' => false, 'message' => $conn->error]);
}

$stmt->close();
$conn->close();
?>