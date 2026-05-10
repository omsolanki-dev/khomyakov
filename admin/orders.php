<?php
ini_set('session.gc_maxlifetime', 3600);
$secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
session_set_cookie_params(3600, '/', '', $secure, true);
session_start();
include '../config.php';
$unread_contacts_query = "SELECT COUNT(*) as count FROM contact_messages WHERE status = 'unread'";
$unread_contacts_count = $conn->query($unread_contacts_query)->fetch_assoc()['count'];

include_once '../email-config.php';

if (!isset($_SESSION['user_id']) || !$_SESSION['is_admin']) {
    header("Location: ../login.php");
    exit();
}

requireValidCSRF();

$message = '';
$error = '';

// Handle status update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_status'])) {
    $order_id = intval($_POST['order_id']);
    $new_status = $_POST['status'];
    
    // Get old status
    $old_status_query = "SELECT status FROM orders WHERE id = ?";
    $old_status_stmt = $conn->prepare($old_status_query);
    $old_status_stmt->bind_param("i", $order_id);
    $old_status_stmt->execute();
    $old_status_result = $old_status_stmt->get_result();
    $old_status = $old_status_result->fetch_assoc()['status'];

    $update_query = "UPDATE orders SET status = ? WHERE id = ?";
    $update_stmt = $conn->prepare($update_query);
    $update_stmt->bind_param("si", $new_status, $order_id);
    if ($update_stmt->execute()) {
        $message = 'Order status updated successfully';
        
        // Restore stock if order is cancelled
        if ($new_status === 'cancelled' && $old_status !== 'cancelled') {
            restore_stock_for_order($conn, $order_id);
        }
        
        if (function_exists('send_email')) {
            $info_query = "SELECT o.*, u.name, u.email FROM orders o JOIN users u ON o.user_id = u.id WHERE o.id = ?";
            $info_stmt = $conn->prepare($info_query);
            $info_stmt->bind_param("i", $order_id);
            if ($info_stmt->execute()) {
                $info_result = $info_stmt->get_result();
                if ($info = $info_result->fetch_assoc()) {
                    if ($new_status === 'shipped') {
                        send_lifecycle_email('shipped', $info, ['order_id' => $order_id]);
                    } elseif ($new_status === 'completed') {
                        send_lifecycle_email('delivered', $info, ['order_id' => $order_id]);
                    } else {
                        // Generic status update email using professional template
                        $order_number = str_pad($order_id, 6, '0', STR_PAD_LEFT);
                        $subject = 'Update on Order #' . $order_number . ' - ' . BRAND_NAME;
                        $content = "<p>Hello " . htmlspecialchars($info['name']) . ",</p>
                                   <p>There has been an update to your order #{$order_number}.</p>
                                   <p>Current status: <strong>" . ucfirst($new_status) . "</strong></p>
                                   <p style='margin-top: 40px;'><a href='" . BASE_URL . "account.php' class='cta-button'>View Order Details</a></p>";
                        send_email($info['email'], $subject, $content);
                    }
                }
            }
        }
    } else {
        $error = 'Failed to update order status';
    }
}

$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$search_term = isset($_GET['search']) ? trim($_GET['search']) : '';

$orders_query = "SELECT o.*, u.name, u.email FROM orders o JOIN users u ON o.user_id = u.id";
$conditions = [];
$params = [];
$types = '';

if (!empty($status_filter)) {
    $conditions[] = "o.status = ?";
    $params[] = $status_filter;
    $types .= 's';
}

if (!empty($search_term)) {
    $search_conditions = [
        "o.id LIKE ?",
        "u.name LIKE ?",
        "u.email LIKE ?",
        "o.payment_method LIKE ?",
        "DATE_FORMAT(o.created_at, '%Y-%m-%d') LIKE ?",
        "DATE_FORMAT(o.created_at, '%M %d, %Y') LIKE ?"
    ];
    $conditions[] = "(" . implode(" OR ", $search_conditions) . ")";
    $search_param = "%{$search_term}%";
    for ($i = 0; $i < 6; $i++) {
        $params[] = $search_param;
        $types .= 's';
    }
}

if (!empty($conditions)) {
    $orders_query .= " WHERE " . implode(" AND ", $conditions);
}
$orders_query .= " ORDER BY o.created_at DESC";

if (!empty($params)) {
    $orders_stmt = $conn->prepare($orders_query);
    $orders_stmt->bind_param($types, ...$params);
    $orders_stmt->execute();
    $orders_result = $orders_stmt->get_result();
} else {
    $orders_result = $conn->query($orders_query);
}

$pending_returns_query = "SELECT COUNT(*) as count FROM order_returns WHERE status = 'pending'";
$pending_returns_result = $conn->query($pending_returns_query);


$pending_returns = $pending_returns_result->fetch_assoc()['count'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Orders - <?php echo BRAND_NAME; ?> Admin</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; scrollbar-width: thin; scrollbar-color: #002e7a transparent; }
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: #002e7a; border-radius: 0; }
        ::-webkit-scrollbar-thumb:hover { background: #001c4a; }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #f5f5f5; }
        .admin-container { display: flex; min-height: 100vh; }
        .sidebar { width: 250px; background: #1a1a1a; color: white; padding: 30px 0; position: fixed; height: 100vh; overflow-y: auto; }
        .sidebar-brand { padding: 0 25px 25px; border-bottom: 1px solid rgba(255,255,255,0.1); margin-bottom: 25px; }
        .sidebar-brand h1 { font-size: 20px; font-weight: 500; }
        .sidebar-nav { padding: 0 15px; }
        .sidebar-nav a { display: block; padding: 12px 15px; color: rgba(255,255,255,0.7); text-decoration: none; border-radius: 5px; margin-bottom: 5px; transition: all 0.2s; }
        .sidebar-nav a:hover, .sidebar-nav a.active { background: rgba(255,255,255,0.1); color: white; }
        .sidebar-divider { margin: 20px 0; padding-top: 20px; border-top: 1px solid rgba(255,255,255,0.1); }
        .main-content { margin-left: 250px; flex: 1; padding: 40px; }
        .page-header { margin-bottom: 30px; }
        .page-header h2 { font-size: 32px; font-weight: 400; margin-bottom: 8px; }
        .page-header p { color: #666; font-size: 15px; }
        .alert { padding: 15px 20px; border-radius: 5px; margin-bottom: 25px; }
        .alert-success { background: #e8f5e9; color: #2e7d32; border: 1px solid #c8e6c9; }
        .alert-error { background: #ffebee; color: #c62828; border: 1px solid #ffcdd2; }
        .filter-bar { background: white; padding: 20px; border-radius: 8px; margin-bottom: 25px; display: flex; gap: 12px; flex-wrap: wrap; align-items: center; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
        .filter-bar span { font-size: 14px; font-weight: 500; }
        .search-container { display: flex; gap: 8px; margin-left: auto; }
        .search-input { padding: 8px 12px; border: 1px solid #e0e0e0; border-radius: 5px; font-size: 13px; width: 250px; }
        .search-input:focus { outline: none; border-color: #002e7a; }
        .btn { padding: 10px 20px; background: #1a1a1a; color: white; text-decoration: none; border-radius: 5px; font-size: 13px; border: none; cursor: pointer; transition: opacity 0.2s; display: inline-block; }
        .btn:hover { opacity: 0.9; }
        .btn-secondary { background: #f5f5f5; color: #1a1a1a; }
        .btn-small { padding: 8px 16px; font-size: 13px; }
        .table-card { background: white; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); overflow: hidden; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #fafafa; padding: 15px 20px; text-align: left; font-size: 12px; text-transform: uppercase; color: #666; font-weight: 500; letter-spacing: 0.5px; }
        td { padding: 18px 20px; border-top: 1px solid #f0f0f0; font-size: 14px; }
        tr:hover { background: #fafafa; }
        .status-badge { padding: 5px 12px; border-radius: 12px; font-size: 12px; font-weight: 500; text-transform: capitalize; }
        .status-pending, .status-pending_payment { background: #fff4e6; color: #ff9800; }
        .status-processing { background: #e3f2fd; color: #1976d2; }
        .status-shipped { background: #f3e5f5; color: #7b1fa2; }
        .status-completed { background: #e8f5e9; color: #4caf50; }
        .status-cancelled { background: #ffebee; color: #f44336; }
        select { padding: 8px 12px; border: 1px solid #e0e0e0; border-radius: 5px; font-size: 13px; }
    </style>
</head>
<body>
    <div class="admin-container">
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

        <main class="main-content">
            <div class="page-header">
                <h2>Orders Management</h2>
                <p>Manage all customer orders</p>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <div class="filter-bar">
                <span>Filter by status:</span>
                <a href="orders.php" class="btn btn-small <?php echo empty($status_filter) ? '' : 'btn-secondary'; ?>">All</a>
                <a href="orders.php?status=pending_payment" class="btn btn-small <?php echo $status_filter === 'pending_payment' ? '' : 'btn-secondary'; ?>">Pending Payment</a>
                <a href="orders.php?status=processing" class="btn btn-small <?php echo $status_filter === 'processing' ? '' : 'btn-secondary'; ?>">Processing</a>
                <a href="orders.php?status=shipped" class="btn btn-small <?php echo $status_filter === 'shipped' ? '' : 'btn-secondary'; ?>">Shipped</a>
                <a href="orders.php?status=completed" class="btn btn-small <?php echo $status_filter === 'completed' ? '' : 'btn-secondary'; ?>">Completed</a>
                <a href="orders.php?status=cancelled" class="btn btn-small <?php echo $status_filter === 'cancelled' ? '' : 'btn-secondary'; ?>">Cancelled</a>
                
                <div class="search-container">
                    <form method="GET" style="display: flex; gap: 8px;">
                        <?php if (!empty($status_filter)): ?>
                            <input type="hidden" name="status" value="<?php echo htmlspecialchars($status_filter); ?>">
                        <?php endif; ?>
                        <input type="text" name="search" class="search-input" placeholder="Search by Order ID, Name, Email..." value="<?php echo htmlspecialchars($_GET['search'] ?? ''); ?>">
                        <button type="submit" class="btn btn-small">Search</button>
                        <?php if (!empty($_GET['search'])): ?>
                            <a href="orders.php<?php echo !empty($status_filter) ? '?status=' . $status_filter : ''; ?>" class="btn btn-small btn-secondary">Clear</a>
                        <?php endif; ?>
                    </form>
                </div>
            </div>

            <div class="table-card">
                <table>
                    <thead>
                        <tr>
                            <th>Order ID</th>
                            <th>Customer</th>
                            <th>Date</th>
                            <th>Payment</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($orders_result->num_rows > 0): ?>
                            <?php while ($order = $orders_result->fetch_assoc()): ?>
                                <tr>
                                    <td style="font-weight: 500;">#<?php echo str_pad($order['id'], 6, '0', STR_PAD_LEFT); ?></td>
                                    <td>
                                        <?php echo htmlspecialchars($order['name']); ?><br>
                                        <span style="font-size: 12px; color: #999;"><?php echo htmlspecialchars($order['email']); ?></span>
                                    </td>
                                    <td><?php echo date('M d, Y \a\t h:i A', strtotime($order['created_at'])); ?></td>
                                    <td style="text-transform: capitalize;"><?php echo str_replace('_', ' ', $order['payment_method']); ?></td>
                                    <td style="font-weight: 500;">₹<?php echo number_format($order['total_amount'], 0); ?></td>
                                    <td>
                                        <span class="status-badge status-<?php echo $order['status']; ?>">
                                            <?php echo ucfirst($order['status']); ?>
                                        </span>
                                        <?php if (!empty($order['tracking_status'])): ?>
                                            <div style="font-size: 10px; color: #666; margin-top: 4px; font-weight: 500; text-transform: uppercase; letter-spacing: 0.5px;">
                                                Live: <?php echo htmlspecialchars($order['tracking_status']); ?>
                                            </div>
                                        <?php endif; ?>
                                        <?php if (!empty($order['awb_number'])): ?>
                                            <div style="font-size: 9px; color: #999; margin-top: 2px;">
                                                AWB: <?php echo htmlspecialchars($order['awb_number']); ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td style="display: flex; gap: 8px; align-items: center;">
                                        <a href="order-details.php?order_id=<?php echo $order['id']; ?>" class="btn btn-secondary btn-small">View</a>
                                        <form method="POST" style="display: flex; gap: 8px; align-items: center;">
                                            <?php echo getCSRFField(); ?>
                                            <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                            <select name="status">
                                                <optgroup label="Core Status">
                                                    <option value="pending" <?php echo $order['status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                                    <option value="pending_payment" <?php echo $order['status'] === 'pending_payment' ? 'selected' : ''; ?>>Pending Payment</option>
                                                    <option value="processing" <?php echo $order['status'] === 'processing' ? 'selected' : ''; ?>>Processing</option>
                                                </optgroup>
                                                <optgroup label="Automated (Shiprocket)" <?php echo ($order['status'] === 'shipped' || $order['status'] === 'completed') ? '' : 'disabled'; ?>>
                                                    <option value="shipped" <?php echo $order['status'] === 'shipped' ? 'selected' : ''; ?>>Shipped</option>
                                                    <option value="completed" <?php echo $order['status'] === 'completed' ? 'selected' : ''; ?>>Completed</option>
                                                </optgroup>
                                                <optgroup label="Manual Exceptions">
                                                    <option value="cancelled" <?php echo $order['status'] === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                                    <option value="failed" <?php echo $order['status'] === 'failed' ? 'selected' : ''; ?>>Failed Delivery</option>
                                                    <option value="returned" <?php echo $order['status'] === 'returned' ? 'selected' : ''; ?>>Returned</option>
                                                </optgroup>
                                            </select>
                                            <button type="submit" name="update_status" class="btn btn-secondary btn-small">Update</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" style="text-align: center; padding: 40px; color: #999;">
                                    <?php 
                                    if (!empty($search_term)) {
                                        echo 'No orders found for "' . htmlspecialchars($search_term) . '"';
                                        if (!empty($status_filter)) {
                                            echo ' in ' . htmlspecialchars($status_filter) . ' orders';
                                        }
                                    } elseif (!empty($status_filter)) {
                                        echo 'No ' . htmlspecialchars($status_filter) . ' orders';
                                    } else {
                                        echo 'No orders yet';
                                    }
                                    ?>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
</body>
</html>
