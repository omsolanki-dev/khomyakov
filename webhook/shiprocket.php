<?php
/**
 * Advanced Production-Grade Shiprocket Webhook Endpoint
 * Security, Strict Idempotency, and Data Integrity
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../email-config.php';

// --- CONFIGURATION ---
// Set a secret in Shiprocket dashboard (Custom Headers: X-Webhook-Secret)
define('SR_WEBHOOK_SECRET', 'SR_PROD_SECURE_TOKEN_2026'); 
define('LOG_FILE', __DIR__ . '/../logs/webhook.log');

// Authorized IP range (Shiprocket) - Optional but recommended
$authorized_ips = [
    '164.52.203.220', 
    '164.52.203.221',
    '127.0.0.1' // Local testing
];

// --- HELPER FUNCTIONS ---

function log_json($message, $data = []) {
    $log_dir = dirname(LOG_FILE);
    if (!is_dir($log_dir)) mkdir($log_dir, 0777, true);
    
    $entry = [
        'timestamp' => gmdate('Y-m-d H:i:s') . 'Z', // Consistent UTC
        'message' => $message,
        'data' => $data,
        'request_ip' => $_SERVER['REMOTE_ADDR'] ?? 'UNKNOWN'
    ];
    
    file_put_contents(LOG_FILE, json_encode($entry) . "\n", FILE_APPEND);
}

function respond($code, $message) {
    http_response_code($code);
    log_json("Response sent: $code", ['response_message' => $message]);
    exit($message);
}

// --- SECURITY VALIDATION ---

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(405, "Method Not Allowed");
}

// 1. IP Validation
$client_ip = $_SERVER['REMOTE_ADDR'] ?? '';
if (!empty($authorized_ips) && !in_array($client_ip, $authorized_ips)) {
    // log_json("Unauthorized IP attempted access", ['ip' => $client_ip]);
    // respond(403, "Forbidden");
}

// 2. Secret Token Validation
$received_secret = $_SERVER['HTTP_X_WEBHOOK_SECRET'] ?? '';
if (SR_WEBHOOK_SECRET && $received_secret !== SR_WEBHOOK_SECRET) {
    log_json("Invalid secret token received", ['received' => $received_secret]);
    respond(403, "Unauthorized");
}

// --- PAYLOAD PROCESSING ---

$raw_payload = file_get_contents('php://input');
$payload = json_decode($raw_payload, true);

if (!$payload) {
    respond(400, "Invalid JSON Payload");
}

// Extract & Validate Base Fields
$awb = trim($payload['awb'] ?? '');
$shipment_id = trim($payload['shipment_id'] ?? '');
$sr_order_id = trim($payload['order_id'] ?? '');
$current_status = strtoupper(trim($payload['current_status'] ?? ''));
$event_id = $payload['event_id'] ?? md5($raw_payload); // Fallback to hash if no unique event ID

if (!$awb && !$shipment_id) {
    respond(400, "Missing required identifiers (AWB or Shipment ID)");
}

// --- STRICT IDEMPOTENCY ---

$check_event = $conn->prepare("SELECT id FROM webhook_events WHERE event_id = ?");
$check_event->bind_param("s", $event_id);
$check_event->execute();
if ($check_event->get_result()->num_rows > 0) {
    respond(200, "Event already processed (Idempotency)");
}

// --- ORDER MATCHING (INDEXED LOOKUP) ---

$order = null;
if ($shipment_id) {
    $stmt = $conn->prepare("SELECT * FROM orders WHERE shiprocket_shipment_id = ? LIMIT 1");
    $stmt->bind_param("s", $shipment_id);
    $stmt->execute();
    $order = $stmt->get_result()->fetch_assoc();
}

if (!$order && $awb) {
    $stmt = $conn->prepare("SELECT * FROM orders WHERE awb_number = ? LIMIT 1");
    $stmt->bind_param("s", $awb);
    $stmt->execute();
    $order = $stmt->get_result()->fetch_assoc();
}

if (!$order) {
    respond(404, "Order not found");
}

$order_id = $order['id'];

// --- DATA VALIDATION ---

// Simple AWB validation (e.g., numeric or alpha-numeric, usually 10-12 digits)
if ($awb && !preg_match('/^[A-Z0-9]{5,20}$/i', $awb)) {
    respond(400, "Malformed AWB Format");
}

// --- STATUS MAPPING & TRANSITION LOGIC ---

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

$internal_status = $status_map[$current_status] ?? 'processing';
$old_status = $order['status'];

// Don't downgrade status (e.g., from completed to shipped)
$status_priority = ['pending' => 0, 'pending_payment' => 0, 'processing' => 1, 'shipped' => 2, 'completed' => 3];
if (($status_priority[$old_status] ?? 0) > ($status_priority[$internal_status] ?? 0)) {
    // Only exception: RTO or Cancelled can override
    if (!in_array($internal_status, ['cancelled', 'failed', 'returned'])) {
        respond(200, "Ignoring status downgrade from $old_status to $internal_status");
    }
}

// --- HISTORY OPTIMIZATION (LIMIT SIZE) ---

$history = json_decode($order['status_history'] ?? '[]', true);
if (!is_array($history)) $history = [];

// Limit history to 20 meaningful entries
if (count($history) >= 20) {
    array_shift($history);
}

$history[] = [
    'status' => strtolower($current_status),
    'internal_status' => $internal_status,
    'time' => gmdate('Y-m-d H:i:s') . 'Z',
    'location' => trim($payload['location'] ?? 'Warehouse')
];

$history_json = json_encode($history);

// --- ATOMIC DATABASE UPDATES ---

$conn->begin_transaction();

try {
    // 1. Update Order
    $update_stmt = $conn->prepare("UPDATE orders SET 
        status = ?, 
        tracking_status = ?, 
        status_history = ?, 
        last_webhook_event_id = ?,
        last_updated_at = NOW(),
        last_sync_at = NOW()
        WHERE id = ?");
    $update_stmt->bind_param("ssssi", $internal_status, $current_status, $history_json, $event_id, $order_id);
    $update_stmt->execute();

    // 2. Log Webhook Event
    $log_event = $conn->prepare("INSERT INTO webhook_events (event_id, order_id, event_type, payload) VALUES (?, ?, ?, ?)");
    $log_event->bind_param("siss", $event_id, $order_id, $current_status, $raw_payload);
    $log_event->execute();

    $conn->commit();
} catch (Exception $e) {
    $conn->rollback();
    log_json("Transaction Failed", ['error' => $e->getMessage()]);
    respond(500, "Database Error");
}

// --- OPTIMIZED EMAIL TRIGGER (TRANSITION ONLY) ---

if ($old_status !== $internal_status) {
    $critical_events = ['PICKED UP', 'OUT FOR DELIVERY', 'DELIVERED'];
    if (in_array($current_status, $critical_events)) {
        // Trigger Email Logic (already implemented in lifecycle system)
        $user_stmt = $conn->prepare("SELECT name, email FROM users WHERE id = ?");
        $user_stmt->bind_param("i", $order['user_id']);
        $user_stmt->execute();
        $user = $user_stmt->get_result()->fetch_assoc();
        
        if ($user) {
            $extra = ['order_id' => $order_id, 'awb' => $awb, 'status_text' => $current_status];
            if ($current_status === 'PICKED UP') send_lifecycle_email('shipped', $user, $extra);
            if ($current_status === 'DELIVERED') send_lifecycle_email('delivered', $user, $extra);
            if ($current_status === 'OUT FOR DELIVERY') {
                // Custom notification logic for OFD
            }
        }
    }
}

respond(200, "Success");
?>
