<?php
ini_set('session.gc_maxlifetime', 3600);
$secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
session_set_cookie_params(3600, '/', '', $secure, true);
session_start();
include '../config.php';
include '../includes/order-functions.php';

if (!isset($_SESSION['user_id']) || !$_SESSION['is_admin']) {
    header("Location: ../login.php");
    exit();
}

requireValidCSRF();

$order_id = isset($_GET['order_id']) ? intval($_GET['order_id']) : 0;

if ($order_id === 0) {
    header("Location: orders.php");
    exit();
}

// Fetch order
$order_query = "SELECT o.*, u.name, u.email FROM orders o JOIN users u ON o.user_id = u.id WHERE o.id = ?";
$order_stmt = $conn->prepare($order_query);
$order_stmt->bind_param("i", $order_id);
$order_stmt->execute();
$order_result = $order_stmt->get_result();

if ($order_result->num_rows === 0) {
    header("Location: orders.php");
    exit();
}

$order = $order_result->fetch_assoc();

// Fetch order items (including snapshot data)
$items_query = "SELECT oi.*, p.name FROM order_items oi JOIN products p ON oi.product_id = p.id WHERE oi.order_id = ?";
$items_stmt = $conn->prepare($items_query);
$items_stmt->bind_param("i", $order_id);
$items_stmt->execute();
$items_result = $items_stmt->get_result();

// Fetch shared data for sidebar
$unread_contacts_query = "SELECT COUNT(*) as count FROM contact_messages WHERE status = 'unread'";
$unread_contacts_count = $conn->query($unread_contacts_query)->fetch_assoc()['count'];

$pending_returns_query = "SELECT COUNT(*) as count FROM order_returns WHERE status = 'pending'";
$pending_returns = $conn->query($pending_returns_query)->fetch_assoc()['count'];

// Handle Shiprocket Actions
if (isset($_POST['sync_shiprocket']) || isset($_POST['fetch_tracking'])) {
    include '../includes/shiprocket-api.php';
    
    // Fetch Store Settings
    $fetch_settings = $conn->query("SELECT setting_key, setting_value FROM site_settings");
    $settings = [];
    while ($row = $fetch_settings->fetch_assoc()) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
    
    $shiprocket = new ShiprocketAPI($settings['shiprocket_email'] ?? '', $settings['shiprocket_password'] ?? '');

    if (isset($_POST['sync_shiprocket']) && empty($order['shiprocket_order_id'])) {
        // Create order in Shiprocket
        $ship_items = [];
        $total_weight_kg = 0;
        $items_stmt->execute(); // Reset iterator
        $items_res = $items_stmt->get_result();
        while ($it = $items_res->fetch_assoc()) {
            $ship_items[] = [
                'name' => $it['name'],
                'sku' => $it['product_id'],
                'units' => $it['quantity'],
                'selling_price' => $it['price'],
                'discount' => 0,
                'tax' => $it['gst_rate'] ?? 5,
                'hsn' => $it['hsn_code'] ?? ''
            ];
            $it_weight = $it['weight_grams'] ?? 500;
            $total_weight_kg += ($it_weight * $it['quantity']) / 1000;
        }
        if ($total_weight_kg < 0.5) $total_weight_kg = 0.5;

        $orderData = [
            'order_id' => $order['invoice_number'] ?? $order['id'],
            'order_date' => date('Y-m-d H:i', strtotime($order['created_at'])),
            'pickup_location' => $settings['shiprocket_pickup_location_id'] ?? 'Primary',
            'billing_customer_name' => $order['name'],
            'billing_last_name' => '',
            'billing_address' => $order['shipping_address'],
            'billing_city' => $order['city'],
            'billing_pincode' => $order['zip_code'],
            'billing_state' => $order['state'],
            'billing_country' => 'India',
            'billing_email' => $order['email'],
            'billing_phone' => $order['phone'] ?? '', 
            'shipping_is_billing' => true,
            'order_items' => $ship_items,
            'payment_method' => 'Prepaid',
            'sub_total' => $order['total_amount'],
            'length' => 10, 'breadth' => 10, 'height' => 10, 'weight' => $total_weight_kg
        ];
        
        $sr_res = $shiprocket->createOrder($orderData);
        $sr_id = $sr_res['shipment_id'] ?? $sr_res['payload']['shipment_id'] ?? null;

        if ($sr_id) {
            $conn->query("UPDATE orders SET shiprocket_order_id = '$sr_id' WHERE id = $order_id");
            $success_msg = "Order synced with Shiprocket. Shipment ID: $sr_id";
            if (!empty($sr_res['payload']['awb_assign_error'])) {
                $error_msg = "Order synced, but AWB failed: " . $sr_res['payload']['awb_assign_error'];
            }
        } else {
            $err = 'Unknown Error';
            $details = [];

            // Extract primary message
            if (isset($sr_res['message'])) {
                $err = $sr_res['message'];
            } elseif (isset($sr_res['payload']['error_message'])) {
                $err = $sr_res['payload']['error_message'];
            } elseif (isset($sr_res['payload']['awb_assign_error'])) {
                $err = $sr_res['payload']['awb_assign_error'];
            }

            // Extract nested errors (validation errors, etc)
            $error_sources = [
                $sr_res['errors'] ?? null,
                $sr_res['payload']['errors'] ?? null
            ];
            
            foreach ($error_sources as $source) {
                if (is_array($source)) {
                    foreach ($source as $key => $msg) {
                        $details[] = is_array($msg) ? implode(', ', $msg) : $msg;
                    }
                } elseif (is_string($source)) {
                    $details[] = $source;
                }
            }

            // Append details if any
            if (!empty($details)) {
                $err .= " - Details: " . implode(' | ', $details);
            }

            // Special check for wallet balance
            if (stripos($err, 'wallet') !== false || stripos($err, 'balance') !== false || (isset($sr_res['status_code']) && $sr_res['status_code'] == 402)) {
                $err = "Insufficient Shiprocket Wallet Balance. Please recharge your account to sync this order. (" . $err . ")";
            }

            $error_msg = "Sync Failed: " . $err;
            
            // For debugging: dump the raw response into error log
            error_log("Shiprocket Sync Failed Response: " . json_encode($sr_res));
        }
    }

    if (isset($_POST['fetch_tracking']) || (isset($sr_id) && $sr_id)) {
        // Fetch latest tracking info from API
        $sid = $order['shiprocket_shipment_id'] ?? $order['shiprocket_order_id'] ?? ($sr_id ?? null);
        if ($sid) {
            $tracking = $shiprocket->trackByShipmentId($sid);
            if ($tracking) {
                update_order_from_tracking($conn, $order_id, $tracking);
                $success_msg = "Latest tracking information fetched.";
            } else {
                $error_msg = "Could not fetch tracking info.";
            }
        }
    }

    // Refresh order data
    $order_stmt->execute();
    $order = $order_stmt->get_result()->fetch_assoc();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order #<?php echo str_pad($order['id'], 6, '0', STR_PAD_LEFT); ?> - Admin</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; scrollbar-width: thin; scrollbar-color: #002e7a transparent; }
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: #002e7a; border-radius: 0; }
        ::-webkit-scrollbar-thumb:hover { background: #001c4a; }
        
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #f5f5f5; }
        
        .admin-container { display: flex; min-height: 100vh; }
        
        /* Sidebar */
        .sidebar { width: 250px; background: #1a1a1a; color: white; padding: 30px 0; position: fixed; height: 100vh; overflow-y: auto; }
        .sidebar-brand { padding: 0 25px 25px; border-bottom: 1px solid rgba(255,255,255,0.1); margin-bottom: 25px; }
        .sidebar-brand h1 { font-size: 20px; font-weight: 500; }
        .sidebar-nav { padding: 0 15px; }
        .sidebar-nav a { display: block; padding: 12px 15px; color: rgba(255,255,255,0.7); text-decoration: none; border-radius: 5px; margin-bottom: 5px; transition: all 0.2s; }
        .sidebar-nav a:hover, .sidebar-nav a.active { background: rgba(255,255,255,0.1); color: white; }
        .sidebar-divider { margin: 20px 0; padding-top: 20px; border-top: 1px solid rgba(255,255,255,0.1); }
        
        /* Main Content */
        .main-content { margin-left: 250px; flex: 1; padding: 40px; }
        .page-header { margin-bottom: 35px; display: flex; justify-content: space-between; align-items: flex-start; }
        .page-header h2 { font-size: 32px; font-weight: 400; margin-bottom: 8px; }
        .page-header p { color: #666; font-size: 15px; }
        
        /* Cards & Grids */
        .details-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 25px; margin-bottom: 35px; }
        .card { background: white; padding: 30px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
        .card-title { font-size: 16px; font-weight: 600; text-transform: uppercase; letter-spacing: 1px; color: #666; margin-bottom: 20px; border-bottom: 1px solid #f0f0f0; padding-bottom: 15px; }
        
        .info-item { margin-bottom: 15px; }
        .info-label { font-size: 12px; color: #999; text-transform: uppercase; margin-bottom: 4px; display: block; }
        .info-value { font-size: 14px; color: #1a1a1a; font-weight: 500; line-height: 1.6; }
        
        /* Table */
        .table-card { background: white; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); overflow: hidden; }
        .table-header { padding: 25px 30px; border-bottom: 1px solid #e0e0e0; }
        .table-header h3 { font-size: 18px; font-weight: 500; }
        
        table { width: 100%; border-collapse: collapse; }
        th { background: #fafafa; padding: 15px 30px; text-align: left; font-size: 12px; text-transform: uppercase; color: #666; font-weight: 500; letter-spacing: 0.5px; }
        td { padding: 18px 30px; border-top: 1px solid #f0f0f0; font-size: 14px; }
        
        .btn { padding: 10px 20px; background: #1a1a1a; color: white; text-decoration: none; border-radius: 5px; font-size: 13px; border: none; cursor: pointer; transition: opacity 0.2s; display: inline-block; }
        .btn:hover { opacity: 0.9; }
        .btn-secondary { background: #f5f5f5; color: #1a1a1a; border: 1px solid #ddd; }
        
        .status-badge { padding: 5px 12px; border-radius: 12px; font-size: 12px; font-weight: 500; text-transform: capitalize; }
        .status-pending { background: #fff4e6; color: #ff9800; }
        .status-completed { background: #e8f5e9; color: #4caf50; }
        
        .alert { padding: 15px 30px; border-radius: 8px; margin-bottom: 25px; font-size: 14px; }
        .alert-success { background: #e8f5e9; color: #2e7d32; border: 1px solid #c8e6c9; }
        .alert-error { background: #ffebee; color: #c62828; border: 1px solid #ffcdd2; }

        /* Timeline Styles */
        .timeline { margin-top: 20px; position: relative; padding-left: 20px; }
        .timeline::before { content: ''; position: absolute; left: 0; top: 0; bottom: 0; width: 2px; background: #e0e0e0; }
        .timeline-item { position: relative; padding-bottom: 20px; }
        .timeline-item::after { content: ''; position: absolute; left: -24px; top: 0; width: 10px; height: 10px; border-radius: 50%; background: #1a1a1a; border: 2px solid white; }
        .timeline-time { font-size: 11px; color: #999; margin-bottom: 4px; }
        .timeline-status { font-size: 13px; font-weight: 500; text-transform: uppercase; }
        .timeline-location { font-size: 11px; color: #666; }
    </style>
</head>
<body>
    <div class="admin-container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-brand">
                <h1><?php echo BRAND_NAME; ?> Admin</h1>
            </div>
            <nav class="sidebar-nav">
                <a href="dashboard.php">Dashboard</a>
                <a href="analytics.php">Analytics</a>
                <a href="products.php">Products</a>
                <a href="inventory.php">Inventory</a>
                <a href="orders.php" class="active">Orders</a>
                <a href="returns.php">Returns <?php if($pending_returns > 0) echo "($pending_returns)"; ?></a>
                <a href="reviews.php">Reviews</a>
                <a href="newsletter.php">Newsletter</a>
                <a href="contacts.php">Messages <?php if($unread_contacts_count > 0) echo "($unread_contacts_count)"; ?></a>
                <a href="users.php">Users</a>
                <a href="categories.php">Categories</a>
                <a href="lookbook.php">Lookbook</a>
                <a href="hero.php">Hero Image</a>
                <a href="settings.php">Site Settings</a>
                <div class="sidebar-divider"></div>
                <a href="../index.php">View Store</a>
                <a href="../logout.php">Logout</a>
            </nav>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <div class="page-header">
                <div>
                    <a href="orders.php" style="color: #666; text-decoration: none; font-size: 13px; display: block; margin-bottom: 15px;">← Back to Orders</a>
                    <h2>Order #<?php echo str_pad($order['id'], 6, '0', STR_PAD_LEFT); ?></h2>
                    <p>Managed shipment for <?php echo htmlspecialchars($order['name']); ?></p>
                </div>
                <div style="display: flex; gap: 12px;">
                    <a href="../generate-invoice.php?order_id=<?php echo $order['id']; ?>" target="_blank" class="btn btn-secondary">Download Invoice</a>
                    <form method="POST" style="display: flex; gap: 8px;">
                        <?php echo getCSRFField(); ?>
                        <?php if (empty($order['shiprocket_order_id'])): ?>
                            <button type="submit" name="sync_shiprocket" class="btn">Sync Shiprocket</button>
                        <?php else: ?>
                            <button type="submit" name="fetch_tracking" class="btn">Fetch Tracking Details</button>
                            <div style="background: #1a1a1a; color: white; padding: 10px 20px; border-radius: 5px; font-size: 13px;">
                                Shipment ID: <?php echo $order['shiprocket_order_id']; ?>
                            </div>
                        <?php endif; ?>
                    </form>
                </div>
            </div>

            <?php if (isset($success_msg)): ?>
                <div class="alert alert-success"><?php echo $success_msg; ?></div>
            <?php endif; ?>
            <?php if (isset($error_msg)): ?>
                <div class="alert alert-error"><?php echo $error_msg; ?></div>
            <?php endif; ?>

            <div class="details-grid">
                <!-- Order Info -->
                <div class="card">
                    <h3 class="card-title">Order Info</h3>
                    <div class="info-item">
                        <span class="info-label">Order Date</span>
                        <span class="info-value"><?php echo date('d M, Y', strtotime($order['created_at'])); ?> at <?php echo date('h:i A', strtotime($order['created_at'])); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Invoice Number</span>
                        <span class="info-value"><?php echo htmlspecialchars($order['invoice_number'] ?? 'N/A'); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Status</span>
                        <span class="status-badge status-<?php echo $order['status']; ?>"><?php echo str_replace('_', ' ', $order['status']); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Shipping Charge</span>
                        <span class="info-value">₹<?php echo number_format($order['shipping_price_inclusive'] ?? 0, 0); ?></span>
                    </div>
                    <div class="info-item" style="margin-top: 15px; padding-top: 15px; border-top: 1px dotted #e0e0e0;">
                        <span class="info-label" style="color: #1a1a1a;">Total Amount</span>
                        <span class="info-value" style="font-size: 24px; font-weight: 600;">₹<?php echo number_format($order['total_amount'], 0); ?></span>
                    </div>
                    <?php if (!empty($order['last_sync_at'])): ?>
                        <div class="info-item">
                            <span class="info-label">Last API Sync</span>
                            <span class="info-value"><?php echo date('d M, Y h:i A', strtotime($order['last_sync_at'])); ?></span>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Shipping Info -->
                <div class="card">
                    <h3 class="card-title">Shipping & Tracking</h3>
                    <div class="info-item">
                        <span class="info-label">Courier Partner</span>
                        <span class="info-value"><?php echo htmlspecialchars($order['courier_name'] ?? 'Not Assigned'); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">AWB Number</span>
                        <span class="info-value"><?php echo htmlspecialchars($order['awb_number'] ?? 'N/A'); ?></span>
                    </div>
                    <?php if (!empty($order['tracking_status'])): ?>
                        <div class="info-item">
                            <span class="info-label">Current Status</span>
                            <span class="status-badge" style="background: #e3f2fd; color: #1976d2;"><?php echo htmlspecialchars($order['tracking_status']); ?></span>
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($order['awb_number'])): ?>
                        <a href="https://shiprocket.co/tracking/<?php echo $order['awb_number']; ?>" target="_blank" class="btn btn-secondary" style="width: 100%; text-align: center; margin-top: 10px;">Track Shipment →</a>
                    <?php endif; ?>
                </div>

                <!-- Customer Info -->
                <div class="card">
                    <h3 class="card-title">Customer Details</h3>
                    <div class="info-item">
                        <span class="info-label">Name</span>
                        <span class="info-value"><?php echo htmlspecialchars($order['name']); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Contact</span>
                        <span class="info-value"><?php echo htmlspecialchars($order['phone'] ?? 'N/A'); ?><br><?php echo htmlspecialchars($order['email']); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Shipping Address</span>
                        <span class="info-value">
                            <?php echo htmlspecialchars($order['shipping_address']); ?><br>
                            <?php echo htmlspecialchars($order['city']); ?>, <?php echo htmlspecialchars($order['state']); ?> <?php echo htmlspecialchars($order['zip_code']); ?>
                        </span>
                    </div>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 25px;">
                <!-- Order Items -->
                <div class="table-card">
                    <div class="table-header">
                        <h3>Order Items</h3>
                    </div>
                    <table>
                        <thead>
                            <tr>
                                <th>Product Description</th>
                                <th>HSN</th>
                                <th>Size</th>
                                <th>Qty</th>
                                <th style="text-align: right;">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $items_result->data_seek(0);
                            while ($item = $items_result->fetch_assoc()): 
                            ?>
                                <tr>
                                    <td style="font-weight: 500;"><?php echo htmlspecialchars($item['name']); ?></td>
                                    <td style="color: #666;"><?php echo htmlspecialchars($item['hsn_code'] ?? 'N/A'); ?></td>
                                    <td><span style="background: #f0f0f0; padding: 2px 8px; border-radius: 4px; font-size: 12px;"><?php echo $item['size'] ? htmlspecialchars($item['size']) : 'N/A'; ?></span></td>
                                    <td><?php echo $item['quantity']; ?></td>
                                    <td style="text-align: right; font-weight: 600;">₹<?php echo number_format(($item['price_inclusive'] ?? $item['price']) * $item['quantity'], 0); ?></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Status History Timeline -->
                <div class="card">
                    <h3 class="card-title">Tracking Timeline</h3>
                    <?php 
                    $history = json_decode($order['status_history'] ?? '[]', true);
                    if (!empty($history)): 
                        usort($history, function($a, $b) { return strtotime($b['time']) - strtotime($a['time']); });
                    ?>
                        <div class="timeline">
                            <?php foreach ($history as $event): ?>
                                <div class="timeline-item">
                                    <div class="timeline-time"><?php echo date('d M, h:i A', strtotime($event['time'])); ?></div>
                                    <div class="timeline-status"><?php echo htmlspecialchars($event['status']); ?></div>
                                    <?php if (!empty($event['location'])): ?>
                                        <div class="timeline-location"><?php echo htmlspecialchars($event['location']); ?></div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p style="color: #999; font-size: 13px;">No tracking updates available yet.</p>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
