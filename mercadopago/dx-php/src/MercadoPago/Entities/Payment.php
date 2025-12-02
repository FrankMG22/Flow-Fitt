<?php
namespace MercadoPago\Entities;

use MercadoPago\Client;
use MercadoPago\Config;

class Payment {
    public static function find_by_id($id) {
        $client = new Client();
        $response = $client->get("/v1/payments/{$id}");
        
        if ($response['status'] === 200) {
            $payment = new self();
            $payment->id = $response['response']['id'];
            $payment->status = $response['response']['status'];
            $payment->status_detail = $response['response']['status_detail'];
            $payment->external_reference = $response['response']['external_reference'];
            $payment->payment_method_id = $response['response']['payment_method_id'];
            $payment->payment_type_id = $response['response']['payment_type_id'];
            
            return $payment;
        }
        
        return null;
    }
    
    public $id;
    public $status;
    public $status_detail;
    public $external_reference;
    public $payment_method_id;
    public $payment_type_id;
}
?>