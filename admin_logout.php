<?php
// Cerrar sesión específica de admin
session_name('admin_session');
session_start();

// Destruir solo la sesión de admin
session_unset();
session_destroy();

// Redirigir al login de admin
header("Location: admin_login.php");
exit;
?>