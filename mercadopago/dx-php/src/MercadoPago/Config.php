<?php
namespace MercadoPago;

class Config {
    private static $access_token;
    private static $public_key;
    
    public static function setAccessToken($token) {
        self::$access_token = $token;
    }
    
    public static function getAccessToken() {
        return self::$access_token;
    }
    
    public static function setPublicKey($key) {
        self::$public_key = $key;
    }
    
    public static function getPublicKey() {
        return self::$public_key;
    }
}
?>