<?php
session_name('admin_session');
session_start();

if (!isset($_SESSION['admin_id'])) {
}
require_once '../conexion.php';

header('Content-Type: application/json');

if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_usuario = isset($_POST['id_usuario']) ? intval($_POST['id_usuario']) : 0;
    $nombre = isset($_POST['nombre']) ? trim($_POST['nombre']) : '';
    $apellido = isset($_POST['apellido']) ? trim($_POST['apellido']) : '';
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $rol = isset($_POST['rol']) ? trim($_POST['rol']) : 'cliente';
    $activo = isset($_POST['activo']) ? intval($_POST['activo']) : 1;
    $cambiar_password = isset($_POST['cambiar_password']) && $_POST['cambiar_password'] === '1';
    $nueva_password = isset($_POST['nueva_password']) ? trim($_POST['nueva_password']) : '';

    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['success' => false, 'message' => 'Email inválido']);
        exit;
    }

    if (!in_array($rol, ['cliente', 'admin'])) {
        echo json_encode(['success' => false, 'message' => 'Rol inválido']);
        exit;
    }

    $database = new Database();
    $conn = $database->getConnection();

    if (!$conn) {
        echo json_encode(['success' => false, 'message' => 'Error de conexión']);
        exit;
    }

    try {
        // Verificar que el email no esté en uso por otro usuario
        $stmt = $conn->prepare("SELECT id_usuario FROM usuario WHERE email = ? AND id_usuario != ?");
        $stmt->bind_param("si", $email, $id_usuario);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            echo json_encode(['success' => false, 'message' => 'El email ya está en uso por otro usuario']);
            $stmt->close();
            $conn->close();
            exit;
        }
        $stmt->close();

        // Actualizar usuario
        if ($cambiar_password && !empty($nueva_password)) {
            // Actualizar con nueva contraseña
            $password_hash = password_hash($nueva_password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE usuario SET nombre = ?, apellido = ?, email = ?, password = ?, rol = ?, activo = ? WHERE id_usuario = ?");
            $stmt->bind_param("sssssii", $nombre, $apellido, $email, $password_hash, $rol, $activo, $id_usuario);
        } else {
            // Actualizar sin cambiar contraseña
            $stmt = $conn->prepare("UPDATE usuario SET nombre = ?, apellido = ?, email = ?, rol = ?, activo = ? WHERE id_usuario = ?");
            $stmt->bind_param("ssssii", $nombre, $apellido, $email, $rol, $activo, $id_usuario);
        }

        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Usuario actualizado correctamente']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error al actualizar: ' . $conn->error]);
        }

        $stmt->close();
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    }

    $conn->close();
} else {
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
}
?>