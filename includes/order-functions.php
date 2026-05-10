<?php
/**
 * Shared Order Logic Functions
 */

require_once __DIR__ . '/../email-config.php';

/**
 * Updates order status and history based on tracking data from Shiprocket
 */
function update_order_from_tracking($conn, $order_id, $tracking_data) {
    if (!$tracking_data || !isset($tracking_data['tracking_data']['shipment_track'][0])) {
        return false;
    }

    $track = $tracking_data['tracking_data']['shipment_track'][0];
    $raw_status = strtoupper(trim($track['current_status'] ?? ''));
    $awb = $track['awb_code'] ?? null;
    $courier = $track['courier_name'] ?? null;
    $history_source = $tracking_data['tracking_data']['shipment_track_activities'] ?? [];

    // Status Mapping
    $status_map = [
        'PICKED UP'         => 'shipped',
        'IN TRANSIT'        => 'shipped',
        'OUT FOR DELIVERY'  => 'shipped',
        'DELIVERED'         => 'completed',
        'CANCELED'          => 'cancelled',
        'RTO'               => 'failed',
        'FAILED'            => 'failed',
        'RETURNED'          => 'returned'
    ];
    $internal_status = $status_map[$raw_status] ?? 'processing';

    // Build history from activities
    $status_history = [];
    foreach ($history_source as $activity) {
        $status_history[] = [
            'status' => strtolower($activity['status']),
            'location' => $activity['location'],
            'time' => gmdate('Y-m-d H:i:s', strtotime($activity['date'])) . 'Z',
            'internal_status' => $status_map[strtoupper($activity['status'])] ?? 'processing'
        ];
    }
    
    // Sort and Limit history to 20 most recent entries
    usort($status_history, function($a, $b) { return strtotime($a['time']) - strtotime($b['time']); });
    if (count($status_history) > 20) {
        $status_history = array_slice($status_history, -20);
    }
    $history_json = json_encode($status_history);

    // Get current state to check for changes
    $stmt = $conn->prepare("SELECT status, tracking_status FROM orders WHERE id = ?");
    $stmt->bind_param("i", $order_id);
    $stmt->execute();
    $current = $stmt->get_result()->fetch_assoc();

    if ($current['status'] === $internal_status && $current['tracking_status'] === $raw_status) {
        // Just update history and sync time if needed, but return true
        $conn->query("UPDATE orders SET status_history = '$history_json', last_sync_at = NOW() WHERE id = $order_id");
        return true;
    }

    // Update DB
    $update_query = "UPDATE orders SET 
        status = ?, 
        tracking_status = ?, 
        status_history = ?, 
        last_updated_at = NOW(), 
        last_sync_at = NOW()";
    
    $params = [$internal_status, $raw_status, $history_json];
    $types = "sss";

    if ($awb) {
        $update_query .= ", awb_number = ?";
        $params[] = $awb;
        $types .= "s";
    }
    if ($courier) {
        $update_query .= ", courier_name = ?";
        $params[] = $courier;
        $types .= "s";
    }

    $update_query .= " WHERE id = ?";
    $params[] = $order_id;
    $types .= "i";

    $update_stmt = $conn->prepare($update_query);
    $update_stmt->bind_param($types, ...$params);
    $result = $update_stmt->execute();

    if ($result && $current['status'] !== $internal_status) {
        // Potentially trigger emails if not already sent by webhook
        // (Optional: Implement logic to prevent duplicate emails between sync and webhook)
    }

    return $result;
}
?>
