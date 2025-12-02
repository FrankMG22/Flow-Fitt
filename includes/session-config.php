<?php
// includes/session-config.php - Configuración de sesiones
// Este archivo debe ser incluido ANTES de cualquier session_start()

// Solo configurar si no hay sesión activa
if (session_status() === PHP_SESSION_NONE) {
    // Configuración de seguridad de sesiones
    ini_set('session.cookie_httponly', 1);
    ini_set('session.cookie_secure', isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on');
    ini_set('session.use_strict_mode', 1);
    ini_set('session.cookie_samesite', 'Strict');
    ini_set('session.gc_maxlifetime', 3600); // 1 hora
    ini_set('session.cookie_lifetime', 0); // Sesión hasta cerrar navegador
    
    // Configuración adicional de seguridad
    ini_set('session.use_only_cookies', 1);
    ini_set('session.cookie_secure', 0); // Cambiar a 1 en HTTPS
    ini_set('session.entropy_length', 32);
    ini_set('session.hash_function', 'sha256');
}
?>
