<?php
ini_set('session.gc_maxlifetime', 3600);
$secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
session_set_cookie_params(3600, '/', '', $secure, true);
session_start();
include '../config.php';

if (!isset($_SESSION['user_id']) || !$_SESSION['is_admin']) {
    header("Location: ../login.php");
    exit();
}

// Fetch shared data for sidebar
$unread_contacts_query = "SELECT COUNT(*) as count FROM contact_messages WHERE status = 'unread'";
$unread_contacts_count = $conn->query($unread_contacts_query)->fetch_assoc()['count'];

$pending_returns_query = "SELECT COUNT(*) as count FROM order_returns WHERE status = 'pending'";
$pending_returns = $conn->query($pending_returns_query)->fetch_assoc()['count'];

// Fetch Webhook Events
$events_query = "SELECT we.*, o.invoice_number FROM webhook_events we 
                 LEFT JOIN orders o ON we.order_id = o.id 
                 ORDER BY we.processed_at DESC LIMIT 100";
$events_result = $conn->query($events_query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Webhook Logs - Admin</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #f5f5f5; }
        .admin-container { display: flex; min-height: 100vh; }
        .sidebar { width: 250px; background: #1a1a1a; color: white; padding: 30px 0; position: fixed; height: 100vh; }
        .sidebar-brand { padding: 0 25px 25px; border-bottom: 1px solid rgba(255,255,255,0.1); margin-bottom: 25px; }
        .sidebar-brand h1 { font-size: 20px; font-weight: 500; }
        .sidebar-nav { padding: 0 15px; }
        .sidebar-nav a { display: block; padding: 12px 15px; color: rgba(255,255,255,0.7); text-decoration: none; border-radius: 5px; margin-bottom: 5px; transition: all 0.2s; }
        .sidebar-nav a:hover, .sidebar-nav a.active { background: rgba(255,255,255,0.1); color: white; }
        
        .main-content { margin-left: 250px; flex: 1; padding: 40px; }
        .page-header { margin-bottom: 30px; }
        .page-header h2 { font-size: 32px; font-weight: 400; margin-bottom: 8px; }
        
        .table-card { background: white; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); overflow: hidden; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #fafafa; padding: 15px 20px; text-align: left; font-size: 12px; text-transform: uppercase; color: #666; font-weight: 500; }
        td { padding: 15px 20px; border-top: 1px solid #f0f0f0; font-size: 13px; }
        
        .json-payload { font-family: monospace; font-size: 11px; color: #666; max-width: 300px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; cursor: pointer; }
        .json-payload:hover { color: #1a1a1a; }
        .status-pill { padding: 4px 8px; border-radius: 4px; font-size: 11px; font-weight: 500; text-transform: uppercase; }
        .status-delivered { background: #e8f5e9; color: #2e7d32; }
        .status-shipped { background: #e3f2fd; color: #1976d2; }
    </style>
</head>
<body>
    <div class="admin-container">
        <aside class="sidebar">
            <div class="sidebar-brand"><h1>Admin Dashboard</h1></div>
            <nav class="sidebar-nav">
                <a href="dashboard.php">Dashboard</a>
                <a href="orders.php">Orders</a>
                <a href="webhook-logs.php" class="active">Webhook Logs</a>
                <a href="../index.php">View Store</a>
                <a href="../logout.php">Logout</a>
            </nav>
        </aside>

        <main class="main-content">
            <div class="page-header">
                <h2>Shiprocket Webhook Events</h2>
                <p>Monitor raw data flow for order tracking</p>
            </div>

            <div class="table-card">
                <table>
                    <thead>
                        <tr>
                            <th>Processed At</th>
                            <th>Event ID</th>
                            <th>Order</th>
                            <th>Type</th>
                            <th>Payload Snippet</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = $events_result->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo date('d M, h:i A', strtotime($row['processed_at'])); ?></td>
                                <td style="color: #999;"><?php echo htmlspecialchars($row['event_id']); ?></td>
                                <td><a href="order-details.php?order_id=<?php echo $row['order_id']; ?>" style="color: #1a1a1a; text-decoration: none; font-weight: 500;">#<?php echo htmlspecialchars($row['invoice_number'] ?? $row['order_id']); ?></a></td>
                                <td><span class="status-pill status-<?php echo strtolower($row['event_type']); ?>"><?php echo htmlspecialchars($row['event_type']); ?></span></td>
                                <td><div class="json-payload" title='<?php echo htmlspecialchars($row['payload']); ?>'><?php echo htmlspecialchars($row['payload']); ?></div></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
</body>
</html>
