<?php
/**
 * Shiprocket Webhook Handler
 * Updates order status, AWB, and tracking info
 */
include 'config.php';

// Get JSON data from Shiprocket
$json = file_get_contents('php://input');
$data = json_decode($json, true);

if (!$data) {
    die("Invalid payload");
}

// Log for debugging
error_log("Shiprocket Webhook: " . $json);

$sr_order_id = $data['order_id'] ?? '';
$shipment_id = $data['shipment_id'] ?? '';
$awb = $data['awb'] ?? '';
$courier = $data['courier_name'] ?? '';
$status = $data['current_status'] ?? '';

if ($shipment_id) {
    // Update AWB and tracking if provided
    if ($awb) {
        $update_query = "UPDATE orders SET awb_number = ?, courier_name = ?, tracking_id = ? WHERE shiprocket_order_id = ?";
        $stmt = $conn->prepare($update_query);
        $stmt->bind_param("ssss", $awb, $courier, $awb, $shipment_id);
        $stmt->execute();
    }

    // Map Shiprocket status to internal status
    $internal_status = null;
    switch (strtolower($status)) {
        case 'shipped':
        case 'in transit':
            $internal_status = 'shipped';
            break;
        case 'delivered':
            $internal_status = 'delivered';
            break;
        case 'cancelled':
            $internal_status = 'cancelled';
            break;
    }

    if ($internal_status) {
        $update_status = "UPDATE orders SET status = ? WHERE shiprocket_order_id = ?";
        $stmt = $conn->prepare($update_status);
        $stmt->bind_param("ss", $internal_status, $shipment_id);
        $stmt->execute();
    }
}

echo json_encode(['status' => 'success']);
?>
