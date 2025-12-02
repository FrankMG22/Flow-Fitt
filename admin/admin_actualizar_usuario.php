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

$id_usuario = isset($_POST['id_usuario']) ? intval($_POST['id_usuario']) : 0;
$rol = $_POST['rol'] ?? 'cliente';
$activo = isset($_POST['activo']) ? intval($_POST['activo']) : 1;

if ($id_usuario <= 0) {
    echo json_encode(['success' => false, 'message' => 'ID inválido']);
    exit;
}

$database = new Database();
$conn = $database->getConnection();

$stmt = $conn->prepare("UPDATE usuario SET rol = ?, activo = ? WHERE id_usuario = ?");
$stmt->bind_param("sii", $rol, $activo, $id_usuario);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Usuario actualizado']);
} else {
    echo json_encode(['success' => false, 'message' => $conn->error]);
}

$stmt->close();
$conn->close();
?>