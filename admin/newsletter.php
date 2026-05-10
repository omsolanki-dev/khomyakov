<?php
// admin/newsletter.php - Newsletter Subscriber Management & Broadcast System
ini_set('session.gc_maxlifetime', 3600);
$secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
session_set_cookie_params(3600, '/', '', $secure, true);
session_start();
include '../config.php';
include '../email-config.php';

// Check if user is admin
if (!isset($_SESSION['user_id']) || !$_SESSION['is_admin']) {
    header("Location: ../login.php");
    exit();
}

// Fetch shared data for sidebar
$unread_contacts_query = "SELECT COUNT(*) as count FROM contact_messages WHERE status = 'unread'";
$unread_contacts_count = $conn->query($unread_contacts_query)->fetch_assoc()['count'];

$pending_returns_query = "SELECT COUNT(*) as count FROM order_returns WHERE status = 'pending'";
$pending_returns = $conn->query($pending_returns_query)->fetch_assoc()['count'];

$message = '';
$error = '';

// Handle delete subscriber
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $delete_query = "DELETE FROM newsletter_subscribers WHERE id = ?";
    $stmt = $conn->prepare($delete_query);
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        $message = "Subscriber removed successfully.";
    } else {
        $error = "Failed to remove subscriber.";
    }
}

// Handle Export CSV
if (isset($_GET['export'])) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="newsletter_subscribers_' . date('Y-m-d') . '.csv"');
    
    $output = fopen('php://output', 'w');
    fputcsv($output, ['ID', 'Name', 'Email', 'Subscription Date']);
    
    $query = "SELECT * FROM newsletter_subscribers ORDER BY created_at DESC";
    $result = $conn->query($query);
    while ($row = $result->fetch_assoc()) {
        fputcsv($output, [$row['id'], $row['name'], $row['email'], $row['created_at']]);
    }
    fclose($output);
    exit();
}

// Handle Broadcast Email
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_broadcast'])) {
    $subject = trim($_POST['subject']);
    $content = $_POST['content'];
    
    if (empty($subject) || empty($content)) {
        $error = "Subject and content are required.";
    } else {
        // Create campaign record
        $campaign_query = "INSERT INTO newsletter_campaigns (subject, content, created_by) VALUES (?, ?, ?)";
        $campaign_stmt = $conn->prepare($campaign_query);
        $campaign_stmt->bind_param("ssi", $subject, $content, $_SESSION['user_id']);
        
        if ($campaign_stmt->execute()) {
            $campaign_id = $conn->insert_id;
            
            $query = "SELECT email FROM newsletter_subscribers WHERE status = 'active'";
            $result = $conn->query($query);
            $count = 0;
            
            while ($subscriber = $result->fetch_assoc()) {
                $status = 'sent';
                if (!send_email($subscriber['email'], $subject, $content)) {
                    $status = 'failed';
                } else {
                    $count++;
                }
                
                // Log the send
                $log_query = "INSERT INTO newsletter_logs (campaign_id, email, status) VALUES (?, ?, ?)";
                $log_stmt = $conn->prepare($log_query);
                $log_stmt->bind_param("iss", $campaign_id, $subscriber['email'], $status);
                $log_stmt->execute();
            }
            
            // Update sent count in campaign
            $update_campaign = "UPDATE newsletter_campaigns SET sent_count = ? WHERE id = ?";
            $update_stmt = $conn->prepare($update_campaign);
            $update_stmt->bind_param("ii", $count, $campaign_id);
            $update_stmt->execute();
            
            $message = "Successfully sent broadcast to $count subscribers. Campaign saved to history.";
        } else {
            $error = "Failed to create campaign: " . $conn->error;
        }
    }
}

// Fetch subscribers
$query = "SELECT * FROM newsletter_subscribers ORDER BY created_at DESC";
$result = $conn->query($query);
$subscribers = $result->fetch_all(MYSQLI_ASSOC);

// Fetch campaign history
$history_query = "SELECT c.*, u.name as creator FROM newsletter_campaigns c LEFT JOIN users u ON c.created_by = u.id ORDER BY c.sent_at DESC";
$history_result = $conn->query($history_query);
$history = $history_result->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Newsletter Management - <?php echo BRAND_NAME; ?> Admin</title>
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
        .card { background: white; padding: 30px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); margin-bottom: 30px; }
        .page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        .page-title { font-size: 24px; font-weight: 400; }
        .btn { padding: 10px 20px; background: #1a1a1a; color: white; text-decoration: none; border-radius: 5px; font-size: 13px; border: none; cursor: pointer; transition: opacity 0.2s; display: inline-block; }
        .btn:hover { opacity: 0.9; }
        .btn-secondary { background: #f5f5f5; color: #1a1a1a; border: 1px solid #ddd; }
        .btn-danger { background: #fee2e2; color: #991b1b; }
        .alert { padding: 15px 20px; border-radius: 5px; margin-bottom: 25px; }
        .alert-success { background: #e8f5e9; color: #2e7d32; border: 1px solid #c8e6c9; }
        .alert-error { background: #fef2f2; color: #991b1b; border: 1px solid #fee2e2; }
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; padding: 15px; font-size: 12px; text-transform: uppercase; color: #666; border-bottom: 1px solid #eee; }
        td { padding: 15px; font-size: 14px; border-bottom: 1px solid #eee; }
        .tabs { display: flex; gap: 20px; margin-bottom: 25px; border-bottom: 1px solid #ddd; }
        .tab { padding: 10px 0; font-size: 14px; color: #666; cursor: pointer; border-bottom: 2px solid transparent; }
        .tab.active { color: #1a1a1a; font-weight: 600; border-bottom-color: #1a1a1a; }
        .badge { padding: 4px 8px; border-radius: 4px; font-size: 11px; font-weight: 600; text-transform: uppercase; }
        .badge-success { background: #e8f5e9; color: #2e7d32; }
        .badge-info { background: #e3f2fd; color: #0288d1; }
        .broadcast-form { display: flex; flex-direction: column; gap: 20px; }
        .form-group { display: flex; flex-direction: column; gap: 8px; }
        .form-group label { font-size: 13px; font-weight: 600; color: #333; }
        .form-control { padding: 12px; border: 1px solid #ddd; border-radius: 5px; font-family: inherit; font-size: 14px; }
        textarea.form-control { min-height: 200px; resize: vertical; }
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
                <a href="inventory.php">Inventory</a>
                <a href="orders.php">Orders</a>
                <a href="returns.php">Returns <?php if($pending_returns > 0) echo "($pending_returns)"; ?></a>
                <a href="reviews.php">Reviews</a>
                <a href="newsletter.php" class="active">Newsletter</a>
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
                <h1 class="page-title">Newsletter Management</h1>
                <a href="?export=1" class="btn btn-secondary">Export to CSV</a>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-success"><?php echo $message; ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>

            <div class="tabs">
                <div class="tab active" onclick="showSection('list')">Subscribers List</div>
                <div class="tab" onclick="showSection('broadcast')">Send Broadcast</div>
                <div class="tab" onclick="showSection('history')">Campaign History</div>
            </div>

            <!-- Subscribers List Section -->
            <div id="listSection" class="card">
                <table>
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email Address</th>
                            <th>Status</th>
                            <th>Subscribed On</th>
                            <th style="text-align: right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($subscribers)): ?>
                            <tr><td colspan="4" style="text-align: center; color: #999; padding: 40px;">No subscribers found.</td></tr>
                        <?php else: ?>
                            <?php foreach ($subscribers as $sub): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($sub['name'] ?? '—'); ?></td>
                                    <td><?php echo htmlspecialchars($sub['email']); ?></td>
                                    <td><span class="badge <?php echo ($sub['status'] ?? 'active') === 'active' ? 'badge-success' : ''; ?>"><?php echo htmlspecialchars($sub['status'] ?? 'active'); ?></span></td>
                                    <td><?php echo date('M d, Y H:i', strtotime($sub['created_at'])); ?></td>
                                    <td style="text-align: right;">
                                        <a href="?delete=<?php echo $sub['id']; ?>" class="btn btn-danger" onclick="return confirm('Remove this subscriber?')">Remove</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Broadcast Section -->
            <div id="broadcastSection" class="card" style="display: none;">
                <form method="POST" class="broadcast-form">
                    <div class="form-group">
                        <label>Subject</label>
                        <input type="text" name="subject" class="form-control" placeholder="e.g. New Summer Collection is Here!" required>
                    </div>
                    <div class="form-group">
                        <label>Email Content (HTML supported)</label>
                        <textarea name="content" class="form-control" placeholder="Type your newsletter content here..." required></textarea>
                        <small style="color: #666;">This content will be wrapped in your professional brand template.</small>
                    </div>
                    <div>
                        <button type="submit" name="send_broadcast" class="btn" style="padding: 15px 40px;">SEND TO ALL SUBSCRIBERS</button>
                    </div>
                </form>
            </div>

            <!-- History Section -->
            <div id="historySection" class="card" style="display: none;">
                <table>
                    <thead>
                        <tr>
                            <th>Sent Date</th>
                            <th>Subject</th>
                            <th>Recipient Count</th>
                            <th>Created By</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($history)): ?>
                            <tr><td colspan="4" style="text-align: center; color: #999; padding: 40px;">No campaign history found.</td></tr>
                        <?php else: ?>
                            <?php foreach ($history as $camp): ?>
                                <tr>
                                    <td><?php echo date('M d, Y H:i', strtotime($camp['sent_at'])); ?></td>
                                    <td><?php echo htmlspecialchars($camp['subject']); ?></td>
                                    <td><span class="badge badge-info"><?php echo $camp['sent_count']; ?> Recipients</span></td>
                                    <td><?php echo htmlspecialchars($camp['creator'] ?? 'Admin'); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>

    <script>
    function showSection(section) {
        document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
        document.querySelector(`.tab[onclick="showSection('${section}')"]`).classList.add('active');
        
        document.getElementById('listSection').style.display = 'none';
        document.getElementById('broadcastSection').style.display = 'none';
        document.getElementById('historySection').style.display = 'none';
        
        document.getElementById(section + 'Section').style.display = 'block';
    }
    </script>
</body>
</html>
