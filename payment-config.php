<?php
// Razorpay Payment Configuration

// Load API keys from environment variables
define('RAZORPAY_KEY_ID', $_ENV['RAZORPAY_KEY_ID']);
define('RAZORPAY_KEY_SECRET', $_ENV['RAZORPAY_KEY_SECRET']);

// Payment status
define('PAYMENT_PENDING', 'pending');
define('PAYMENT_SUCCESS', 'success');
define('PAYMENT_FAILED', 'failed');

// Helper function to create Razorpay order
function createRazorpayOrder($amount, $orderId, $customerEmail, $customerName) {
    $key_id = RAZORPAY_KEY_ID;
    $key_secret = RAZORPAY_KEY_SECRET;

    // Amount in paise (₹1 = 100 paise)
    $amount_paise = (int) round($amount * 100);

    $data = array(
        'amount' => $amount_paise,
        'currency' => 'INR',
        'receipt' => 'order_' . $orderId,
        'payment_capture' => 1,
        'notes' => array(
            'order_id' => $orderId,
            'customer_email' => $customerEmail,
            'customer_name' => $customerName
        )
    );

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, 'https://api.razorpay.com/v1/orders');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPAUTH, CURLAUTH_BASIC);
    curl_setopt($ch, CURLOPT_USERPWD, $key_id . ':' . $key_secret);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json'));
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);

    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($http_code === 200 || $http_code === 201) {
        return json_decode($response, true);
    }

    return false;
}

// Helper function to verify Razorpay signature
function verifyRazorpaySignature($razorpayOrderId, $razorpayPaymentId, $razorpaySignature) {
    $generated_signature = hash_hmac('sha256', $razorpayOrderId . '|' . $razorpayPaymentId, RAZORPAY_KEY_SECRET);
    return hash_equals($generated_signature, $razorpaySignature);
}

// Helper function to fetch Razorpay payment details (optional)
function getRazorpayPaymentDetails($paymentId) {
    $key_id = RAZORPAY_KEY_ID;
    $key_secret = RAZORPAY_KEY_SECRET;

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, 'https://api.razorpay.com/v1/payments/' . urlencode($paymentId));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPAUTH, CURLAUTH_BASIC);
    curl_setopt($ch, CURLOPT_USERPWD, $key_id . ':' . $key_secret);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);

    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($http_code === 200) {
        return json_decode($response, true);
    }

    return false;
}
?>
