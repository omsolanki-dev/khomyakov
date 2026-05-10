<?php
/**
 * Optimized Cron Job: Sync Shiprocket Orders
 * Focuses on active orders within a specific window.
 */

ignore_user_abort(true);
set_time_limit(300);

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/shiprocket-api.php';
require_once __DIR__ . '/../../includes/order-functions.php';

// CLI or Token Auth
if (php_sapi_name() !== 'cli' && (!isset($_GET['token']) || $_GET['token'] !== 'CRON_SECURE_TOKEN_2026')) {
    http_response_code(403);
    exit("Unauthorized");
}

// Optimized Sync Logic
$fetch_settings = $conn->query("SELECT setting_key, setting_value FROM site_settings");
$settings = [];
while ($row = $fetch_settings->fetch_assoc()) {
    $settings[$row['setting_key']] = $row['setting_value'];
}
$shiprocket = new ShiprocketAPI($settings['shiprocket_email'] ?? '', $settings['shiprocket_password'] ?? '');

/**
 * Filter Criteria:
 * 1. Status is 'processing' or 'shipped' (Active orders)
 * 2. Order was created within the last 15 days (Window)
 * 3. Not synced in the last 4 hours
 * 4. Must have a Shipment ID or AWB
 */
$sync_query = "SELECT id, shiprocket_shipment_id, shiprocket_order_id, awb_number 
               FROM orders 
               WHERE status IN ('processing', 'shipped') 
               AND created_at > DATE_SUB(NOW(), INTERVAL 15 DAY)
               AND (last_sync_at < DATE_SUB(NOW(), INTERVAL 4 HOUR) OR last_sync_at IS NULL)
               LIMIT 100"; // Increased limit for scalability

$result = $conn->query($sync_query);
$count = 0;
$updated = 0;

if ($result->num_rows > 0) {
    while ($order = $result->fetch_assoc()) {
        $count++;
        $order_id = $order['id'];
        
        // Priority tracking ID
        $sid = $order['shiprocket_shipment_id'] ?? $order['shiprocket_order_id'] ?? $order['awb_number'];
        if (!$sid) continue;

        // Fetch and Update
        $tracking = $shiprocket->trackByShipmentId($sid);
        if ($tracking) {
            if (update_order_from_tracking($conn, $order_id, $tracking)) {
                $updated++;
            }
        }
    }
}

$log_msg = "Cron Sync: Processed $count, Updated $updated orders.";
file_put_contents(__DIR__ . '/../../logs/sync.log', "[" . date('Y-m-d H:i:s') . "] $log_msg\n", FILE_APPEND);
echo "$log_msg\n";
?>
