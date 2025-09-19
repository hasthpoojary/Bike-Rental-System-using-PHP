<?php
// PayPal API Configuration
define('PAYPAL_CLIENT_ID', 'YOUR_PAYPAL_CLIENT_ID'); // Replace with your PayPal client ID
define('PAYPAL_CLIENT_SECRET', 'YOUR_PAYPAL_CLIENT_SECRET'); // Replace with your PayPal client secret
define('PAYPAL_CURRENCY', 'USD');
define('PAYPAL_MODE', 'sandbox'); // Change to 'live' for production

// PayPal API URLs
define('PAYPAL_API_URL', PAYPAL_MODE === 'sandbox' 
    ? 'https://api-m.sandbox.paypal.com' 
    : 'https://api-m.paypal.com');

// PayPal API Endpoints
define('PAYPAL_OAUTH_URL', PAYPAL_API_URL . '/v1/oauth2/token');
define('PAYPAL_ORDERS_URL', PAYPAL_API_URL . '/v2/checkout/orders');

// Function to get PayPal access token
function getPayPalAccessToken() {
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, PAYPAL_OAUTH_URL);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, "grant_type=client_credentials");
    curl_setopt($ch, CURLOPT_USERPWD, PAYPAL_CLIENT_ID . ":" . PAYPAL_CLIENT_SECRET);
    
    $headers = array();
    $headers[] = 'Accept: application/json';
    $headers[] = 'Accept-Language: en_US';
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    
    $result = curl_exec($ch);
    if (curl_errno($ch)) {
        return false;
    }
    curl_close($ch);
    
    $json = json_decode($result);
    return $json->access_token;
}

// Function to create PayPal order
function createPayPalOrder($amount, $description) {
    $access_token = getPayPalAccessToken();
    if (!$access_token) {
        return false;
    }
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, PAYPAL_ORDERS_URL);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_POST, 1);
    
    $data = array(
        'intent' => 'CAPTURE',
        'purchase_units' => array(
            array(
                'amount' => array(
                    'currency_code' => PAYPAL_CURRENCY,
                    'value' => number_format($amount, 2, '.', '')
                ),
                'description' => $description
            )
        )
    );
    
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    
    $headers = array();
    $headers[] = 'Content-Type: application/json';
    $headers[] = 'Authorization: Bearer ' . $access_token;
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    
    $result = curl_exec($ch);
    if (curl_errno($ch)) {
        return false;
    }
    curl_close($ch);
    
    return json_decode($result);
}

// Function to capture PayPal payment
function capturePayPalPayment($order_id) {
    $access_token = getPayPalAccessToken();
    if (!$access_token) {
        return false;
    }
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, PAYPAL_ORDERS_URL . '/' . $order_id . '/capture');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_POST, 1);
    
    $headers = array();
    $headers[] = 'Content-Type: application/json';
    $headers[] = 'Authorization: Bearer ' . $access_token;
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    
    $result = curl_exec($ch);
    if (curl_errno($ch)) {
        return false;
    }
    curl_close($ch);
    
    return json_decode($result);
}
?> 