<?php
include 'config.php';
include 'includes/shiprocket-api.php';

$fetch_settings = $conn->query("SELECT setting_key, setting_value FROM site_settings WHERE setting_key IN ('shiprocket_email', 'shiprocket_password', 'shiprocket_pickup_pincode', 'store_state_code')");
$settings = [];
while ($row = $fetch_settings->fetch_assoc()) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

$shiprocket = new ShiprocketAPI($settings['shiprocket_email'], $settings['shiprocket_password']);

$pickup_pincode = $settings['shiprocket_pickup_pincode'] ?? '380001';
$delivery_pincode = '400001'; // Mumbai, Maharashtra (outer state)
$weight_kg = 0.5;

echo "Pickup: $pickup_pincode\nDelivery: $delivery_pincode\n";
$rates = $shiprocket->getRates($pickup_pincode, $delivery_pincode, $weight_kg);

print_r($rates);
