<?php
// includes/security.php - Mejoras de seguridad
// Nota: La configuración de sesiones se maneja en session-config.php

// Función para generar token CSRF
function generarTokenCSRF() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Función para validar token CSRF
function validarTokenCSRF($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// Función para sanitizar entrada
function sanitizarEntrada($input) {
    if (is_array($input)) {
        return array_map('sanitizarEntrada', $input);
    }
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

// Función para validar email
function validarEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

// Función para validar contraseña
function validarContrasena($password) {
    // Mínimo 8 caracteres, al menos una mayúscula, una minúscula y un número
    return preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)[a-zA-Z\d@$!%*?&]{8,}$/', $password);
}

// Rate limiting simple
class RateLimiter {
    private static $attempts = [];
    
    public static function checkLimit($key, $maxAttempts = 5, $timeWindow = 300) {
        $now = time();
        $key = md5($key);
        
        if (!isset(self::$attempts[$key])) {
            self::$attempts[$key] = [];
        }
        
        // Limpiar intentos antiguos
        self::$attempts[$key] = array_filter(
            self::$attempts[$key], 
            function($timestamp) use ($now, $timeWindow) {
                return ($now - $timestamp) < $timeWindow;
            }
        );
        
        if (count(self::$attempts[$key]) >= $maxAttempts) {
            return false;
        }
        
        self::$attempts[$key][] = $now;
        return true;
    }
}

// Función para log de seguridad
function logSeguridad($mensaje, $nivel = 'INFO') {
    $logFile = 'logs/security.log';
    $timestamp = date('Y-m-d H:i:s');
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
    
    $logEntry = "[$timestamp] [$nivel] IP: $ip | $mensaje | UA: $userAgent" . PHP_EOL;
    
    // Crear directorio de logs si no existe
    if (!file_exists('logs')) {
        mkdir('logs', 0755, true);
    }
    
    file_put_contents($logFile, $logEntry, FILE_APPEND | LOCK_EX);
}

// Función para detectar intentos de inyección SQL
function detectarInyeccionSQL($input) {
    $patrones = [
        '/(\bunion\b.*\bselect\b)/i',
        '/(\bselect\b.*\bfrom\b)/i',
        '/(\binsert\b.*\binto\b)/i',
        '/(\bupdate\b.*\bset\b)/i',
        '/(\bdelete\b.*\bfrom\b)/i',
        '/(\bdrop\b.*\btable\b)/i',
        '/(\bexec\b|\bexecute\b)/i',
        '/(\bscript\b.*\b>)/i',
        '/(<.*\bscript\b)/i'
    ];
    
    foreach ($patrones as $patron) {
        if (preg_match($patron, $input)) {
            logSeguridad("Posible inyección SQL detectada: " . substr($input, 0, 100), 'WARNING');
            return true;
        }
    }
    
    return false;
}

// Función para validar archivos subidos
function validarArchivo($archivo, $tiposPermitidos = ['jpg', 'jpeg', 'png', 'gif'], $tamañoMaximo = 5242880) {
    if (!isset($archivo['tmp_name']) || !is_uploaded_file($archivo['tmp_name'])) {
        return ['valido' => false, 'error' => 'Archivo no válido'];
    }
    
    if ($archivo['size'] > $tamañoMaximo) {
        return ['valido' => false, 'error' => 'Archivo demasiado grande'];
    }
    
    $extension = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));
    if (!in_array($extension, $tiposPermitidos)) {
        return ['valido' => false, 'error' => 'Tipo de archivo no permitido'];
    }
    
    // Verificar que es realmente una imagen
    $info = getimagesize($archivo['tmp_name']);
    if ($info === false) {
        return ['valido' => false, 'error' => 'No es una imagen válida'];
    }
    
    return ['valido' => true];
}

// Headers de seguridad
function agregarHeadersSeguridad() {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('X-XSS-Protection: 1; mode=block');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Content-Security-Policy: default-src \'self\'; script-src \'self\' \'unsafe-inline\'; style-src \'self\' \'unsafe-inline\'; img-src \'self\' data:;');
}

// Función para limpiar datos de entrada
function limpiarDatos($data) {
    if (is_array($data)) {
        return array_map('limpiarDatos', $data);
    }
    
    // Detectar posibles inyecciones
    if (detectarInyeccionSQL($data)) {
        logSeguridad("Intento de inyección SQL bloqueado", 'WARNING');
        return '';
    }
    
    return sanitizarEntrada($data);
}

// Aplicar headers de seguridad automáticamente
agregarHeadersSeguridad();
?>
