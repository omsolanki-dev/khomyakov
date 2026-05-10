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

$message = '';
$error = '';

// Statistics
$total_products_query = "SELECT COUNT(*) as count FROM products";
$total_products = $conn->query($total_products_query)->fetch_assoc()['count'];

$out_of_stock_query = "SELECT COUNT(*) as count FROM (
    SELECT id FROM products WHERE stock <= 0
    UNION
    SELECT product_id FROM size_mapping WHERE stock <= 0
) as out_stock";
$out_of_stock_count = $conn->query($out_of_stock_query)->fetch_assoc()['count'];

// Get all inventory
$inventory_query = "
    SELECT p.id, p.name, p.category, p.stock as base_stock, sm.size, sm.stock as size_stock 
    FROM products p 
    LEFT JOIN size_mapping sm ON p.id = sm.product_id 
    ORDER BY p.name ASC, sm.size ASC";
$inventory_result = $conn->query($inventory_query);

// Get recent history
$history_query = "
    SELECT h.*, p.name as product_name 
    FROM stock_history h 
    JOIN products p ON h.product_id = p.id 
    ORDER BY h.created_at DESC LIMIT 50";
$history_result = $conn->query($history_query);

$pending_returns_query = "SELECT COUNT(*) as count FROM order_returns WHERE status = 'pending'";


$pending_returns = $conn->query($pending_returns_query)->fetch_assoc()['count'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory Management - <?php echo BRAND_NAME; ?> Admin</title>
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
        .page-header { margin-bottom: 30px; display: flex; justify-content: space-between; align-items: flex-start; }
        .page-header h2 { font-size: 32px; font-weight: 400; margin-bottom: 8px; }
        
        .stats-row { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: white; padding: 25px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
        .stat-label { font-size: 13px; color: #666; text-transform: uppercase; margin-bottom: 8px; }
        .stat-value { font-size: 28px; font-weight: 600; color: #1a1a1a; }

        .card { background: white; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); margin-bottom: 30px; overflow: hidden; }
        .card-header { padding: 20px 30px; border-bottom: 1px solid #f0f0f0; display: flex; justify-content: space-between; align-items: center; }
        .card-header h3 { font-size: 18px; font-weight: 500; }

        table { width: 100%; border-collapse: collapse; }
        th { background: #fafafa; padding: 15px 30px; text-align: left; font-size: 12px; text-transform: uppercase; color: #666; font-weight: 600; }
        td { padding: 15px 30px; border-top: 1px solid #f0f0f0; font-size: 14px; }
        
        .stock-level { padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: 600; }
        .stock-ok { background: #e8f5e9; color: #2e7d32; }
        .stock-low { background: #fff3e0; color: #ef6c00; }
        .stock-empty { background: #ffebee; color: #c62828; }

        .btn { padding: 8px 16px; background: #1a1a1a; color: white; text-decoration: none; border: none; border-radius: 4px; cursor: pointer; font-size: 13px; }
        .btn-small { padding: 4px 10px; font-size: 12px; }
        
        .tabs { display: flex; gap: 30px; margin-bottom: 20px; border-bottom: 1px solid #ddd; padding: 0 30px; background: white; border-radius: 8px 8px 0 0; }
        .tab { padding: 15px 0; color: #666; text-decoration: none; cursor: pointer; border-bottom: 2px solid transparent; font-size: 14px; }
        .tab.active { color: #1a1a1a; border-bottom-color: #1a1a1a; font-weight: 500; }

        .modal { display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); }
        .modal-content { background: white; width: 400px; margin: 10% auto; padding: 30px; border-radius: 8px; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; font-size: 14px; font-weight: 500; }
        .form-group input, .form-group select, .form-group textarea { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; }
    </style>
</head>
<body>
    <div class="admin-container">
        <aside class="sidebar">
            <div class="sidebar-brand"><h1><?php echo BRAND_NAME; ?> Admin</h1></div>
            <nav class="sidebar-nav">
                <a href="dashboard.php">Dashboard</a>
                <a href="analytics.php">Analytics</a>
                <a href="products.php">Products</a>
                <a href="inventory.php" class="active">Inventory</a>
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

        <main class="main-content">
            <div class="page-header">
                <div>
                    <h2>Inventory Management</h2>
                    <p style="color: #666;">Track and adjust your stock levels</p>
                </div>
            </div>

            <div class="stats-row">
                <div class="stat-card">
                    <div class="stat-label">Total Listings</div>
                    <div class="stat-value"><?php echo $total_products; ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Out of Stock Variants</div>
                    <div class="stat-value" style="color: #d32f2f;"><?php echo $out_of_stock_count; ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Stock Status</div>
                    <div class="stat-value" style="font-size: 18px;">Automated Tracking Active</div>
                </div>
            </div>

            <div class="tabs">
                <div class="tab active" onclick="showTab('stock')">Current Stock</div>
                <div class="tab" onclick="showTab('history')">Stock History</div>
            </div>

            <div id="stock-view" class="card">
                <table>
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Size</th>
                            <th>Current Stock</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $inventory_result->data_seek(0);
                        while ($row = $inventory_result->fetch_assoc()): 
                            $stock = $row['size'] ? $row['size_stock'] : $row['base_stock'];
                            $level = 'stock-ok';
                            if ($stock <= 0) $level = 'stock-empty';
                            elseif ($stock <= 10) $level = 'stock-low';
                        ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($row['name']); ?></strong></td>
                            <td><?php echo $row['size'] ? htmlspecialchars($row['size']) : '<span style="color:#999;">Base</span>'; ?></td>
                            <td><?php echo $stock; ?> units</td>
                            <td><span class="stock-level <?php echo $level; ?>"><?php echo strtoupper(str_replace('stock-', '', $level)); ?></span></td>
                            <td>
                                <a href="products.php?edit=<?php echo $row['id']; ?>#sizes-stock" class="btn btn-small">Adjust</a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>

            <div id="history-view" class="card" style="display:none;">
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Product</th>
                            <th>Change</th>
                            <th>Reason</th>
                            <th>Notes</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($h = $history_result->fetch_assoc()): ?>
                        <tr>
                            <td style="color: #666; font-size: 12px;"><?php echo date('M d, H:i', strtotime($h['created_at'])); ?></td>
                            <td>
                                <strong><?php echo htmlspecialchars($h['product_name']); ?></strong>
                                <?php if($h['size']): ?><small>(<?php echo $h['size']; ?>)</small><?php endif; ?>
                            </td>
                            <td style="color: <?php echo $h['quantity_change'] > 0 ? '#2e7d32' : '#c62828'; ?>; font-weight: 500;">
                                <?php echo $h['quantity_change'] > 0 ? '+' : ''; ?><?php echo $h['quantity_change']; ?>
                            </td>
                            <td style="text-transform: capitalize;"><?php echo $h['reason']; ?></td>
                            <td style="color: #666; font-size: 13px;"><?php echo htmlspecialchars($h['notes'] ?? '-'); ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>

    <script>
        function showTab(tab) {
            document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
            if (event) event.target.classList.add('active');
            if (tab === 'stock') {
                document.getElementById('stock-view').style.display = 'block';
                document.getElementById('history-view').style.display = 'none';
            } else {
                document.getElementById('stock-view').style.display = 'none';
                document.getElementById('history-view').style.display = 'block';
            }
        }
    </script>
</body>
</html>
