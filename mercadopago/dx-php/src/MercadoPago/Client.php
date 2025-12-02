<?php
namespace MercadoPago;

class Client {
    private $base_url = "https://api.mercadopago.com";
    
    public function get($path, $options = []) {
        return $this->request('GET', $path, $options);
    }
    
    public function post($path, $data = [], $options = []) {
        return $this->request('POST', $path, array_merge($options, ['json' => $data]));
    }
    
    private function request($method, $path, $options = []) {
        $url = $this->base_url . $path;
        $access_token = Config::getAccessToken();
        
        $headers = [
            'Authorization: Bearer ' . $access_token,
            'Content-Type: application/json',
            'User-Agent: MercadoPago FlowFitt SDK/2.0'
        ];
        
        $ch = curl_init();
        
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        
        if ($method === 'POST' && isset($options['json'])) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($options['json']));
        }
        
        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        return [
            'status' => $http_code,
            'response' => json_decode($response, true)
        ];
    }
}
?>