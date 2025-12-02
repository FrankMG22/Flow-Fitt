<?php
// includes/cache.php - Sistema de caché simple
class Cache {
    private static $cacheDir = 'cache/';
    private static $defaultTTL = 3600; // 1 hora
    
    public static function init() {
        if (!file_exists(self::$cacheDir)) {
            mkdir(self::$cacheDir, 0755, true);
        }
    }
    
    public static function get($key) {
        self::init();
        $file = self::$cacheDir . md5($key) . '.cache';
        
        if (!file_exists($file)) {
            return null;
        }
        
        $data = unserialize(file_get_contents($file));
        
        if ($data['expires'] < time()) {
            unlink($file);
            return null;
        }
        
        return $data['content'];
    }
    
    public static function set($key, $content, $ttl = null) {
        self::init();
        $ttl = $ttl ?: self::$defaultTTL;
        $file = self::$cacheDir . md5($key) . '.cache';
        
        $data = [
            'content' => $content,
            'expires' => time() + $ttl,
            'created' => time()
        ];
        
        return file_put_contents($file, serialize($data), LOCK_EX) !== false;
    }
    
    public static function delete($key) {
        self::init();
        $file = self::$cacheDir . md5($key) . '.cache';
        
        if (file_exists($file)) {
            return unlink($file);
        }
        
        return true;
    }
    
    public static function clear() {
        self::init();
        $files = glob(self::$cacheDir . '*.cache');
        
        foreach ($files as $file) {
            unlink($file);
        }
        
        return true;
    }
    
    public static function cleanup() {
        self::init();
        $files = glob(self::$cacheDir . '*.cache');
        $now = time();
        
        foreach ($files as $file) {
            $data = unserialize(file_get_contents($file));
            if ($data['expires'] < $now) {
                unlink($file);
            }
        }
    }
}

// Función para generar clave de caché
function generarClaveCache($prefix, $params = []) {
    return $prefix . '_' . md5(serialize($params));
}

// Función para caché de consultas de base de datos
function cacheQuery($key, $callback, $ttl = 3600) {
    $cached = Cache::get($key);
    
    if ($cached !== null) {
        return $cached;
    }
    
    $result = $callback();
    Cache::set($key, $result, $ttl);
    
    return $result;
}

// Limpiar caché expirado al inicio
Cache::cleanup();
?>
