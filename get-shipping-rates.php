<?php
/**
 * AJAX Endpoint: Get Shipping Rates and EDD
 */
header('Content-Type: application/json');
include 'config.php';
include 'includes/gst-helpers.php';
include 'includes/shiprocket-api.php';

$pincode = isset($_GET['pincode']) ? trim($_GET['pincode']) : '';
$customer_state_code = isset($_GET['state_code']) ? trim($_GET['state_code']) : '';

if (strlen($pincode) !== 6 || !is_numeric($pincode)) {
    echo json_encode(['success' => false, 'message' => 'Invalid Pincode']);
    exit();
}

// Get store settings
$fetch_settings = $conn->query("SELECT setting_key, setting_value FROM site_settings WHERE setting_key IN ('shiprocket_email', 'shiprocket_password', 'shiprocket_pickup_pincode', 'store_state_code')");
$settings = [];
while ($row = $fetch_settings->fetch_assoc()) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

$store_state_code = $settings['store_state_code'] ?? '24';
$pickup_pincode = $settings['shiprocket_pickup_pincode'] ?? '380001';

// Calculate total weight of cart
$user_id = $_SESSION['user_id'] ?? 0;
$weight_query = "SELECT SUM(p.weight_grams * c.quantity) as total_weight 
                 FROM cart c JOIN products p ON c.product_id = p.id 
                 WHERE c.user_id = ?";
$weight_stmt = $conn->prepare($weight_query);
$weight_stmt->bind_param("i", $user_id);
$weight_stmt->execute();
$total_weight_grams = $weight_stmt->get_result()->fetch_assoc()['total_weight'] ?? 500;
if ($total_weight_grams < 500) $total_weight_grams = 500;
$weight_kg = $total_weight_grams / 1000;

$success = false;
$shipping_charge = 120; // Default fallback
$edd = ($customer_state_code === $store_state_code) ? "2–4 days" : "4–7 days";

// Try Shiprocket if credentials available
if (!empty($settings['shiprocket_email']) && !empty($settings['shiprocket_password'])) {
    $shiprocket = new ShiprocketAPI($settings['shiprocket_email'], $settings['shiprocket_password']);
    $rates = $shiprocket->getRates($pickup_pincode, $pincode, $weight_kg);

    if ($rates && isset($rates['status']) && $rates['status'] == 200 && !empty($rates['data']['available_courier_companies'])) {
        // Pick the cheapest one
        $couriers = $rates['data']['available_courier_companies'];
        usort($couriers, function($a, $b) {
            return $a['rate'] <=> $b['rate'];
        });

        $best_courier = $couriers[0];
        $shipping_charge = $best_courier['rate'];
        $edd = $best_courier['expected_delivery_date'] ?? $edd;
        $success = true;
    }
}

// If Shiprocket failed or wasn't used, use manual logic
if (!$success) {
    $shipping_charge = ($customer_state_code === $store_state_code) ? 80 : 149;
}

echo json_encode([
    'success' => true,
    'shipping_charge' => round($shipping_charge, 2),
    'edd' => $edd,
    'source' => $success ? 'shiprocket' : 'fallback'
]);
?>
