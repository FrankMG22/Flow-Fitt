<?php
namespace MercadoPago\Entities;

use MercadoPago\Client;
use MercadoPago\Config;

class Preference {
    public $id;
    public $items = [];
    public $back_urls = [];
    public $auto_return;
    public $external_reference;
    
    public function save() {
        $client = new Client();
        
        $data = [
            'items' => $this->items,
            'back_urls' => $this->back_urls,
            'auto_return' => $this->auto_return,
            'external_reference' => $this->external_reference
        ];
        
        $response = $client->post('/checkout/preferences', $data);
        
        if ($response['status'] === 201) {
            $this->id = $response['response']['id'];
            return true;
        } else {
            throw new \Exception('Error creating preference: ' . 
                ($response['response']['message'] ?? 'Unknown error'));
        }
    }
}
?>