<?php
session_start();
include '../config.php';
$unread_contacts_query = "SELECT COUNT(*) as count FROM contact_messages WHERE status = 'unread'";
$unread_contacts_count = $conn->query($unread_contacts_query)->fetch_assoc()['count'];


// Check if user is admin
if (!isset($_SESSION['is_admin']) || !$_SESSION['is_admin']) {
    header("Location: ../login.php");
    exit();
}

// Handle message actions
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $conn->query("DELETE FROM contact_messages WHERE id = $id");
    header("Location: contacts.php?deleted=1");
    exit();
}

if (isset($_GET['mark_read'])) {
    $id = intval($_GET['mark_read']);
    $conn->query("UPDATE contact_messages SET status = 'read' WHERE id = $id");
    header("Location: contacts.php?updated=1");
    exit();
}

// Fetch messages
$query = "SELECT * FROM contact_messages ORDER BY created_at DESC";
$result = $conn->query($query);
$messages = $result->fetch_all(MYSQLI_ASSOC);

// Counts for sidebar


$pending_returns_query = "SELECT COUNT(*) as count FROM order_returns WHERE status = 'pending'";
$pending_returns = $conn->query($pending_returns_query)->fetch_assoc()['count'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Messages - Admin</title>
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
        
        .btn { padding: 8px 15px; color: white; text-decoration: none; border-radius: 4px; font-size: 12px; border: none; cursor: pointer; display: inline-block; }
        .btn-blue { background: #1a1a1a; }
        .btn-danger { background: #fee2e2; color: #991b1b; }
        .btn-success { background: #e8f5e9; color: #2e7d32; }
        
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; padding: 15px; font-size: 12px; text-transform: uppercase; color: #666; border-bottom: 1px solid #eee; }
        td { padding: 15px; font-size: 14px; border-bottom: 1px solid #eee; vertical-align: top; }
        
        .badge { padding: 4px 8px; border-radius: 4px; font-size: 10px; font-weight: 600; text-transform: uppercase; }
        .badge-unread { background: #fff7ed; color: #9a3412; }
        .badge-read { background: #f3f4f6; color: #4b5563; }
        
        .message-preview { max-width: 300px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; color: #666; cursor: pointer; }
        .message-full { font-size: 13px; line-height: 1.6; background: #fcfcfc; padding: 15px; margin-top: 10px; border-left: 3px solid #1a1a1a; display: none; }
    </style>
</head>
<body>
    <div class="admin-container">
        <aside class="sidebar">
            <div class="sidebar-brand"><h1>Admin</h1></div>
            <nav class="sidebar-nav">
                <a href="dashboard.php">Dashboard</a>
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

        <main class="main-content">
            <div class="page-header">
                <h1 class="page-title">Customer Messages</h1>
            </div>

            <div class="card">
                <table>
                    <thead>
                        <tr>
                            <th>Status</th>
                            <th>Date</th>
                            <th>Customer</th>
                            <th>Subject</th>
                            <th>Inquiry</th>
                            <th style="text-align: right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($messages)): ?>
                            <tr><td colspan="6" style="text-align: center; color: #999; padding: 50px;">No messages yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($messages as $msg): ?>
                                <tr>
                                    <td>
                                        <span class="badge badge-<?php echo $msg['status']; ?>">
                                            <?php echo $msg['status']; ?>
                                        </span>
                                    </td>
                                    <td style="color: #666; font-size: 12px;">
                                        <?php echo date('M d, Y H:i', strtotime($msg['created_at'])); ?>
                                    </td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($msg['name']); ?></strong><br>
                                        <span style="font-size: 12px; color: #666;"><?php echo htmlspecialchars($msg['email']); ?></span>
                                    </td>
                                    <td><?php echo htmlspecialchars($msg['subject']); ?></td>
                                    <td>
                                        <div class="message-preview" onclick="toggleMsg(<?php echo $msg['id']; ?>)">
                                            <?php echo htmlspecialchars($msg['message']); ?>
                                        </div>
                                        <div id="full-<?php echo $msg['id']; ?>" class="message-full">
                                            <?php echo nl2br(htmlspecialchars($msg['message'])); ?>
                                        </div>
                                    </td>
                                    <td style="text-align: right; white-space: nowrap;">
                                        <?php if ($msg['status'] === 'unread'): ?>
                                            <a href="?mark_read=<?php echo $msg['id']; ?>" class="btn btn-success">Mark Read</a>
                                        <?php endif; ?>
                                        <a href="?delete=<?php echo $msg['id']; ?>" class="btn btn-danger" onclick="return confirm('Delete this message?')">Delete</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>

    <script>
    function toggleMsg(id) {
        const el = document.getElementById('full-' + id);
        el.style.display = (el.style.display === 'block') ? 'none' : 'block';
    }
    </script>
</body>
</html>
