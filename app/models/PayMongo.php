<?php
class PayMongo {
    private $secret_key;
    private $public_key;
    private $api_url;
    
    public function __construct() {
        $this->secret_key = PAYMONGO_SECRET;
        $this->public_key = PAYMONGO_PUBLIC;
        $this->api_url = PAYMONGO_API_URL;
    }
    
    public function createPaymentLink($amount, $description, $redirect_url = null) {
        $data = [
            'data' => [
                'attributes' => [
                    'amount' => $amount * 100, // Convert to cents
                    'currency' => 'PHP',
                    'description' => $description
                ]
            ]
        ];
        
        return $this->makeRequest('/payment_links', 'POST', $data);
    }
    
    public function createGCashPayment($amount, $description, $redirect_url = null) {
        $data = [
            'data' => [
                'attributes' => [
                    'amount' => $amount * 100,
                    'currency' => 'PHP',
                    'description' => $description,
                    'type' => 'gcash',
                    'redirect' => [
                        'success' => $redirect_url . '&status=success',
                        'failed' => $redirect_url . '&status=failed'
                    ]
                ]
            ]
        ];
        
        return $this->makeRequest('/sources', 'POST', $data);
    }
    
    public function createCardPayment($amount, $description, $card_token, $billing_address = null) {
        $data = [
            'data' => [
                'attributes' => [
                    'amount' => $amount * 100,
                    'currency' => 'PHP',
                    'description' => $description,
                    'source' => [
                        'id' => $card_token,
                        'type' => 'token'
                    ]
                ]
            ]
        ];
        
        if ($billing_address) {
            $data['data']['attributes']['billing'] = $billing_address;
        }
        
        return $this->makeRequest('/payments', 'POST', $data);
    }
    
    public function createCardToken($card_number, $exp_month, $exp_year, $cvc, $name) {
        $data = [
            'data' => [
                'attributes' => [
                    'type' => 'card',
                    'details' => [
                        'card_number' => $card_number,
                        'exp_month' => (int)$exp_month,
                        'exp_year' => (int)$exp_year,
                        'cvc' => $cvc
                    ],
                    'billing' => [
                        'name' => $name,
                        'email' => $_SESSION['user_email'] ?? '',
                        'phone' => ''
                    ]
                ]
            ]
        ];
        
        return $this->makeRequest('/tokens', 'POST', $data);
    }
    
    public function getPaymentStatus($payment_id) {
        return $this->makeRequest("/payments/{$payment_id}", 'GET');
    }
    
    public function getSourceStatus($source_id) {
        return $this->makeRequest("/sources/{$source_id}", 'GET');
    }
    
    public function getPaymentLink($link_id) {
        return $this->makeRequest("/payment_links/{$link_id}", 'GET');
    }
    
    public function refundPayment($payment_id, $amount = null) {
        $data = [
            'data' => [
                'attributes' => [
                    'payment_id' => $payment_id
                ]
            ]
        ];
        
        if ($amount) {
            $data['data']['attributes']['amount'] = $amount * 100;
        }
        
        return $this->makeRequest('/refunds', 'POST', $data);
    }
    
    private function makeRequest($endpoint, $method = 'GET', $data = null) {
        $url = $this->api_url . $endpoint;
        
        $headers = [
            'Content-Type: application/json',
            'Authorization: Basic ' . base64_encode($this->secret_key . ':'),
            'Accept: application/json'
        ];
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        
        if ($method === 'POST' && $data) {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        } elseif ($method === 'PUT' && $data) {
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PUT');
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        } elseif ($method === 'DELETE') {
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'DELETE');
        }
        
        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        
        if ($error) {
            return [
                'success' => false,
                'error' => $error,
                'http_code' => $http_code
            ];
        }
        
        $response_data = json_decode($response, true);
        
        if ($http_code >= 200 && $http_code < 300) {
            return [
                'success' => true,
                'data' => $response_data,
                'http_code' => $http_code
            ];
        } else {
            return [
                'success' => false,
                'error' => $response_data['errors'][0]['detail'] ?? 'API request failed',
                'data' => $response_data,
                'http_code' => $http_code
            ];
        }
    }
    
    public function getPublicKey() {
        return $this->public_key;
    }
    
    public function formatAmount($amount) {
        return number_format($amount, 2, '.', ',');
    }
    
    public function validateCard($card_number, $exp_month, $exp_year, $cvc) {
        $errors = [];
        
        // Basic card validation
        if (!preg_match('/^\d{16}$/', $card_number)) {
            $errors[] = 'Invalid card number';
        }
        
        if (!preg_match('/^\d{2}$/', $exp_month) || $exp_month < 1 || $exp_month > 12) {
            $errors[] = 'Invalid expiration month';
        }
        
        if (!preg_match('/^\d{4}$/', $exp_year) || $exp_year < date('Y')) {
            $errors[] = 'Invalid expiration year';
        }
        
        if (!preg_match('/^\d{3,4}$/', $cvc)) {
            $errors[] = 'Invalid CVC';
        }
        
        return $errors;
    }
}
?>
