<?php
ini_set('session.gc_maxlifetime', 3600);
$secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
session_set_cookie_params(3600, '/', '', $secure, true);
session_start();
include '../config.php';
$unread_contacts_query = "SELECT COUNT(*) as count FROM contact_messages WHERE status = 'unread'";
$unread_contacts_count = $conn->query($unread_contacts_query)->fetch_assoc()['count'];


if (!isset($_SESSION['user_id']) || !$_SESSION['is_admin']) {
    header("Location: ../login.php");
    exit();
}

// Get statistics
$users_query = "SELECT COUNT(*) as count FROM users";
$users_result = $conn->query($users_query);
$users_count = $users_result->fetch_assoc()['count'];

$products_query = "SELECT COUNT(*) as count FROM products";
$products_result = $conn->query($products_query);
$products_count = $products_result->fetch_assoc()['count'];

$orders_query = "SELECT COUNT(*) as count FROM orders";
$orders_result = $conn->query($orders_query);
$orders_count = $orders_result->fetch_assoc()['count'];

$pending_orders_query = "SELECT COUNT(*) as count FROM orders WHERE status = 'pending'";
$pending_orders_result = $conn->query($pending_orders_query);
$pending_orders_count = $pending_orders_result->fetch_assoc()['count'];

$revenue_query = "SELECT SUM(total_amount) as total FROM orders WHERE status = 'completed'";
$revenue_result = $conn->query($revenue_query);
$revenue = $revenue_result->fetch_assoc()['total'] ?? 0;

// Payment method breakdown
$razorpay_query = "SELECT COUNT(*) as count FROM orders WHERE payment_method = 'razorpay'";
$razorpay_result = $conn->query($razorpay_query);
$razorpay_count = $razorpay_result->fetch_assoc()['count'];

$cod_query = "SELECT COUNT(*) as count FROM orders WHERE payment_method = 'cod'";
$cod_result = $conn->query($cod_query);
$cod_count = $cod_result->fetch_assoc()['count'];

// Pending returns
$returns_query = "SELECT COUNT(*) as count FROM order_returns WHERE status = 'pending'";
$returns_result = $conn->query($returns_query);
$pending_returns = $returns_result->fetch_assoc()['count'];



// Low stock products
$low_stock_products = get_low_stock_products($conn, 10, 5);

// Recent orders
$recent_orders_query = "SELECT o.*, u.name FROM orders o JOIN users u ON o.user_id = u.id ORDER BY o.created_at DESC LIMIT 10";
$recent_orders_result = $conn->query($recent_orders_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - <?php echo BRAND_NAME; ?></title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            scrollbar-width: thin;
            scrollbar-color: #002e7a transparent;
        }
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: #002e7a; border-radius: 0; }
        ::-webkit-scrollbar-thumb:hover { background: #001c4a; }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #f5f5f5;
        }
        
        .admin-container {
            display: flex;
            min-height: 100vh;
        }
        
        /* Sidebar */
        .sidebar {
            width: 250px;
            background: #1a1a1a;
            color: white;
            padding: 30px 0;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
        }
        
        .sidebar-brand {
            padding: 0 25px 25px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            margin-bottom: 25px;
        }
        
        .sidebar-brand h1 {
            font-size: 20px;
            font-weight: 500;
        }
        
        .sidebar-nav {
            padding: 0 15px;
        }
        
        .sidebar-nav a {
            display: block;
            padding: 12px 15px;
            color: rgba(255,255,255,0.7);
            text-decoration: none;
            border-radius: 5px;
            margin-bottom: 5px;
            transition: all 0.2s;
        }
        
        .sidebar-nav a:hover,
        .sidebar-nav a.active {
            background: rgba(255,255,255,0.1);
            color: white;
        }
        
        .sidebar-divider {
            margin: 20px 0;
            padding-top: 20px;
            border-top: 1px solid rgba(255,255,255,0.1);
        }
        
        /* Main Content */
        .main-content {
            margin-left: 250px;
            flex: 1;
            padding: 40px;
        }
        
        .page-header {
            margin-bottom: 35px;
        }
        
        .page-header h2 {
            font-size: 32px;
            font-weight: 400;
            margin-bottom: 8px;
        }
        
        .page-header p {
            color: #666;
            font-size: 15px;
        }
        
        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 25px;
            margin-bottom: 35px;
        }
        
        .stat-card {
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        
        .stat-label {
            font-size: 13px;
            color: #666;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 10px;
        }
        
        .stat-value {
            font-size: 36px;
            font-weight: 600;
            color: #1a1a1a;
        }
        
        .stat-note {
            font-size: 13px;
            color: #ff9800;
            margin-top: 8px;
        }
        
        /* Two Column Layout */
        .two-col {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 25px;
            margin-bottom: 35px;
        }
        
        .card {
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        
        .card-title {
            font-size: 18px;
            font-weight: 500;
            margin-bottom: 25px;
        }
        
        .payment-stat {
            margin-bottom: 25px;
        }
        
        .payment-stat:last-child {
            margin-bottom: 0;
        }
        
        .payment-label {
            font-size: 13px;
            color: #666;
            margin-bottom: 8px;
        }
        
        .payment-value {
            font-size: 32px;
            font-weight: 600;
            color: #1a1a1a;
        }
        
        .payment-percent {
            font-size: 13px;
            color: #666;
            margin-top: 5px;
        }
        
        /* Buttons */
        .btn {
            display: block;
            padding: 12px 20px;
            background: #1a1a1a;
            color: white;
            text-align: center;
            text-decoration: none;
            border-radius: 5px;
            margin-bottom: 12px;
            transition: opacity 0.2s;
        }
        
        .btn:hover {
            opacity: 0.9;
        }
        
        .btn-secondary {
            background: #f5f5f5;
            color: #1a1a1a;
        }
        
        /* Table */
        .table-card {
            background: white;
            border-radius: 8px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        .table-header {
            padding: 25px 30px;
            border-bottom: 1px solid #e0e0e0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .table-header h3 {
            font-size: 18px;
            font-weight: 500;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th {
            background: #fafafa;
            padding: 15px 30px;
            text-align: left;
            font-size: 12px;
            text-transform: uppercase;
            color: #666;
            font-weight: 500;
            letter-spacing: 0.5px;
        }
        
        td {
            padding: 18px 30px;
            border-top: 1px solid #f0f0f0;
            font-size: 14px;
        }
        
        tr:hover {
            background: #fafafa;
        }
        
        .status-badge {
            padding: 5px 12px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 500;
            text-transform: capitalize;
        }
        
        .status-pending { background: #fff4e6; color: #ff9800; }
        .status-completed { background: #e8f5e9; color: #4caf50; }
        .status-shipped { background: #e3f2fd; color: #2196f3; }
        
        /* Alerts */
        .alert-card {
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            margin-bottom: 35px;
            border-left: 4px solid #f44336;
            overflow: hidden;
        }

        .alert-header {
            padding: 20px 30px;
            border-bottom: 1px solid #f0f0f0;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .alert-header h3 {
            font-size: 18px;
            font-weight: 500;
            color: #d32f2f;
        }

        .alert-list {
            padding: 0;
            list-style: none;
            max-height: 400px;
            overflow-y: auto;
        }

        .alert-item {
            padding: 15px 30px;
            border-bottom: 1px solid #f0f0f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .alert-item:last-child {
            border-bottom: none;
        }

        .alert-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .alert-level {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
        }

        .level-critical { background: #ffebee; color: #c62828; }
        .level-warning { background: #fff3e0; color: #ef6c00; }
        
        .btn-small {
            padding: 8px 16px;
            font-size: 13px;
            display: inline-block;
        }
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
                <a href="dashboard.php" class="active">Dashboard</a>
                <a href="analytics.php">Analytics</a>
                <a href="products.php">Products</a>
                <a href="inventory.php">Inventory</a>
                <a href="orders.php">Orders</a>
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
                <h2>Dashboard</h2>
                <p>Welcome back, <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'Admin'); ?></p>
            </div>

            <!-- Stats Grid -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-label">Total Revenue</div>
                    <div class="stat-value">₹<?php echo number_format($revenue, 0); ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Total Orders</div>
                    <div class="stat-value"><?php echo $orders_count; ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Pending Orders</div>
                    <div class="stat-value"><?php echo $pending_orders_count; ?></div>
                    <?php if ($pending_orders_count > 0): ?>
                        <div class="stat-note">Requires attention</div>
                    <?php endif; ?>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Total Products</div>
                    <div class="stat-value"><?php echo $products_count; ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Total Users</div>
                    <div class="stat-value"><?php echo $users_count; ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Pending Returns</div>
                    <div class="stat-value"><?php echo $pending_returns; ?></div>
                    <?php if ($pending_returns > 0): ?>
                        <div class="stat-note">Requires attention</div>
                    <?php endif; ?>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Unread Messages</div>
                    <div class="stat-value"><?php echo $unread_contacts_count; ?></div>
                    <?php if ($unread_contacts_count > 0): ?>
                        <div class="stat-note">New inquiries</div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Low Stock Alerts -->
            <?php if (!empty($low_stock_products)): ?>
                <div class="alert-card">
                    <div class="alert-header">
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <span style="font-size: 20px;">⚠️</span>
                            <h3>Low Stock Alerts (<?php echo count($low_stock_products); ?>)</h3>
                        </div>
                        <a href="inventory.php" class="btn btn-secondary btn-small">Manage All</a>
                    </div>
                    <ul class="alert-list">
                        <?php foreach ($low_stock_products as $product): ?>
                            <li class="alert-item">
                                <div class="alert-info">
                                    <span class="alert-level level-<?php echo $product['level']; ?>">
                                        <?php echo $product['level']; ?>
                                    </span>
                                    <div>
                                        <strong style="font-size: 15px; color: #1a1a1a;"><?php echo htmlspecialchars($product['name']); ?></strong>
                                        <?php if ($product['size']): ?>
                                            <span style="color: #666; margin-left: 5px;">Size: <?php echo htmlspecialchars($product['size']); ?></span>
                                        <?php else: ?>
                                            <span style="color: #666; margin-left: 5px;">(Base Stock)</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div style="display: flex; align-items: center; gap: 20px;">
                                    <span style="font-weight: 500; color: <?php echo $product['level'] === 'critical' ? '#c62828' : '#e65100'; ?>;">
                                        <?php echo $product['stock']; ?> units remaining
                                    </span>
                                    <a href="products.php?edit=<?php echo $product['id']; ?>" class="btn btn-secondary btn-small">Restock</a>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <!-- Two Column Layout -->
            <div class="two-col">
                <!-- Payment Methods -->
                <div class="card">
                    <h3 class="card-title">Payment Methods</h3>
                    <div class="payment-stat">
                        <div class="payment-label">Razorpay (Online)</div>
                        <div class="payment-value"><?php echo $razorpay_count; ?></div>
                        <div class="payment-percent"><?php echo $orders_count > 0 ? round(($razorpay_count / $orders_count) * 100) : 0; ?>% of total orders</div>
                    </div>
                    <div class="payment-stat">
                        <div class="payment-label">Cash on Delivery (Legacy)</div>
                        <div class="payment-value"><?php echo $cod_count; ?></div>
                        <div class="payment-percent"><?php echo $orders_count > 0 ? round(($cod_count / $orders_count) * 100) : 0; ?>% of total orders</div>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="card">
                    <h3 class="card-title">Quick Actions</h3>
                    <a href="products.php?action=add" class="btn">+ Add New Product</a>
                    <a href="inventory.php" class="btn btn-secondary">Manage Inventory</a>
                    <a href="orders.php?status=pending" class="btn btn-secondary">View Pending Orders <?php if($pending_orders_count > 0) echo "($pending_orders_count)"; ?></a>
                    <?php if ($pending_returns > 0): ?>
                        <a href="returns.php?status=pending" class="btn btn-secondary">View Pending Returns (<?php echo $pending_returns; ?>)</a>
                    <?php endif; ?>
                    <a href="categories.php" class="btn btn-secondary">Manage Categories</a>
                    
                </div>
            </div>

            <!-- Recent Orders -->
            <div class="table-card">
                <div class="table-header">
                    <h3>Recent Orders</h3>
                    <a href="orders.php" class="btn btn-secondary btn-small">View All</a>
                </div>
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
                        <?php if ($recent_orders_result->num_rows > 0): ?>
                            <?php while ($order = $recent_orders_result->fetch_assoc()): ?>
                                <tr>
                                    <td style="font-weight: 500;">#<?php echo str_pad($order['id'], 6, '0', STR_PAD_LEFT); ?></td>
                                    <td><?php echo htmlspecialchars($order['name']); ?></td>
                                    <td><?php echo date('M d, Y \a\t h:i A', strtotime($order['created_at'])); ?></td>
                                    <td style="text-transform: capitalize;"><?php echo str_replace('_', ' ', $order['payment_method']); ?></td>
                                    <td style="font-weight: 500;">₹<?php echo number_format($order['total_amount'], 0); ?></td>
                                    <td>
                                        <span class="status-badge status-<?php echo $order['status']; ?>">
                                            <?php echo ucfirst(htmlspecialchars($order['status'])); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="orders.php?edit=<?php echo $order['id']; ?>" class="btn btn-secondary btn-small">View</a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" style="text-align: center; padding: 40px; color: #999;">No orders yet</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
</body>
</html>
