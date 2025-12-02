<?php
// auth.php - Control de autenticación centralizado
// Incluir configuración de sesiones antes de iniciar sesión
require_once __DIR__ . '/includes/session-config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Incluir funciones de seguridad después de iniciar sesión
require_once __DIR__ . '/includes/security.php';

// Páginas que NO requieren autenticación
$paginas_publicas = [
    'login.php', 
    'register.php', 
    'conexion.php',
    'forgot_password.php',
    'reset_password.php'     
];

$current_page = basename($_SERVER['PHP_SELF']);

// Lógica de redirección
// Si está logueado e intenta acceder a login o register, redirigir a index
if (isset($_SESSION['user_id']) && in_array($current_page, ['login.php', 'register.php'])) {
    header("Location: index.php");
    exit;
}

// Si NO está logueado e intenta acceder a páginas protegidas, redirigir a login
if (!isset($_SESSION['user_id']) && !in_array($current_page, $paginas_publicas)) {
    header("Location: login.php");
    exit;
}
?>