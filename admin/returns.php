<?php
// [Previous PHP code remains the same - lines 1-123]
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

$create_returns_table = "CREATE TABLE IF NOT EXISTS order_returns (
    id INT PRIMARY KEY AUTO_INCREMENT,
    order_id INT NOT NULL,
    order_item_id INT NOT NULL,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    type VARCHAR(20) NOT NULL,
    reason TEXT NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'pending',
    resolution_note TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX (user_id),
    INDEX (order_id),
    INDEX (status)
)";
$conn->query($create_returns_table);

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_return'])) {
    $return_id = isset($_POST['return_id']) ? intval($_POST['return_id']) : 0;
    $new_status = isset($_POST['status']) ? $_POST['status'] : '';
    $resolution_note = isset($_POST['resolution_note']) ? trim($_POST['resolution_note']) : '';

    $allowed_statuses = ['pending', 'approved', 'rejected', 'completed'];

    if ($return_id <= 0 || !in_array($new_status, $allowed_statuses, true)) {
        $error = 'Invalid return update request.';
    } else {
        // Get old status
        $old_status_query = "SELECT status FROM order_returns WHERE id = ?";
        $old_status_stmt = $conn->prepare($old_status_query);
        $old_status_stmt->bind_param("i", $return_id);
        $old_status_stmt->execute();
        $old_status_result = $old_status_stmt->get_result();
        $old_status = $old_status_result->fetch_assoc()['status'];
        
        $return_details_query = "SELECT r.*, u.email, u.name, p.name as product_name 
                                 FROM order_returns r 
                                 JOIN users u ON r.user_id = u.id 
                                 JOIN products p ON r.product_id = p.id 
                                 WHERE r.id = ?";
        $return_details_stmt = $conn->prepare($return_details_query);
        $return_details_stmt->bind_param("i", $return_id);
        $return_details_stmt->execute();
        $return_details = $return_details_stmt->get_result()->fetch_assoc();
        
        $update_query = "UPDATE order_returns SET status = ?, resolution_note = ? WHERE id = ?";
        $update_stmt = $conn->prepare($update_query);
        $update_stmt->bind_param("ssi", $new_status, $resolution_note, $return_id);

        if ($update_stmt->execute()) {
            $message = 'Return request updated successfully.';
            
            // Restore stock if return is completed
            if ($new_status === 'completed' && $old_status !== 'completed') {
                restore_stock_for_return($conn, $return_id);
            }
            
            if (function_exists('send_email') && $return_details) {
                $subject = 'Return Request Update - ' . BRAND_NAME;
                $status_text = ucfirst($new_status);
                $return_number = str_pad($return_id, 6, '0', STR_PAD_LEFT);
                
                $body = '<p>Hi ' . htmlspecialchars($return_details['name']) . ',</p>';
                $body .= '<p>Your return request #' . $return_number . ' has been updated.</p>';
                $body .= '<p><strong>Product:</strong> ' . htmlspecialchars($return_details['product_name']) . '</p>';
                $body .= '<p><strong>Status:</strong> ' . $status_text . '</p>';
                
                if (!empty($resolution_note)) {
                    $body .= '<p><strong>Admin Note:</strong><br>' . nl2br(htmlspecialchars($resolution_note)) . '</p>';
                }
                
                if ($new_status === 'approved') {
                    $body .= '<p>Your return has been approved.</p>';
                } elseif ($new_status === 'rejected') {
                    $body .= '<p>Unfortunately, your return request has been rejected.</p>';
                } elseif ($new_status === 'completed') {
                    $body .= '<p>Your return has been completed. Refunds will be processed within 5-7 business days.</p>';
                }
                
                $body .= '<p>Thank you!</p>';
                
                send_email($return_details['email'], $subject, $body);
            }
        } else {
            $error = 'Failed to update return request.';
        }
    }
}

$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$allowed_statuses = ['pending', 'approved', 'rejected', 'completed'];
if (!in_array($status_filter, $allowed_statuses, true)) {
    $status_filter = '';
}

$returns_query = "SELECT r.*, u.name AS user_name, u.email, p.name AS product_name
                  FROM order_returns r
                  JOIN users u ON r.user_id = u.id
                  JOIN orders o ON r.order_id = o.id
                  JOIN products p ON r.product_id = p.id";
if (!empty($status_filter)) {
    $returns_query .= " WHERE r.status = ?";
}
$returns_query .= " ORDER BY r.created_at DESC";

if (!empty($status_filter)) {
    $returns_stmt = $conn->prepare($returns_query);
    $returns_stmt->bind_param("s", $status_filter);
    $returns_stmt->execute();
    $returns_result = $returns_stmt->get_result();
} else {
    $returns_result = $conn->query($returns_query);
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
    <title>Returns - <?php echo BRAND_NAME; ?> Admin</title>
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
        .status-pending { background: #fff4e6; color: #ff9800; }
        .status-approved { background: #e8f5e9; color: #4caf50; }
        .status-rejected { background: #ffebee; color: #f44336; }
        .status-completed { background: #e3f2fd; color: #2196f3; }
        .modal { display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); z-index: 9999; align-items: center; justify-content: center; }
        .modal-content { background: white; border-radius: 8px; padding: 35px; max-width: 600px; width: 90%; max-height: 90vh; overflow-y: auto; }
        .modal-header { font-size: 22px; font-weight: 500; margin-bottom: 25px; }
        .modal-info { background: #fafafa; padding: 20px; border-radius: 5px; margin-bottom: 25px; }
        .modal-label { font-size: 13px; color: #666; margin-bottom: 5px; }
        .modal-value { font-size: 14px; font-weight: 500; margin-bottom: 15px; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; font-size: 14px; font-weight: 500; margin-bottom: 8px; }
        .form-control { width: 100%; padding: 12px 15px; border: 1px solid #e0e0e0; border-radius: 5px; font-size: 14px; font-family: inherit; }
        .form-control:focus { outline: none; border-color: #1a1a1a; }
        textarea.form-control { resize: vertical; min-height: 100px; }
        .modal-actions { display: flex; gap: 12px; justify-content: flex-end; margin-top: 25px; }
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
                <a href="orders.php">Orders</a>
                <a href="returns.php" class="active">Returns <?php if($pending_returns > 0) echo "($pending_returns)"; ?></a>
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
                <h2>Returns & Exchanges</h2>
                <p>Manage customer return and exchange requests</p>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <div class="filter-bar">
                <span>Filter by status:</span>
                <a href="returns.php" class="btn btn-small <?php echo empty($status_filter) ? '' : 'btn-secondary'; ?>">All</a>
                <a href="returns.php?status=pending" class="btn btn-small <?php echo $status_filter === 'pending' ? '' : 'btn-secondary'; ?>">Pending</a>
                <a href="returns.php?status=approved" class="btn btn-small <?php echo $status_filter === 'approved' ? '' : 'btn-secondary'; ?>">Approved</a>
                <a href="returns.php?status=rejected" class="btn btn-small <?php echo $status_filter === 'rejected' ? '' : 'btn-secondary'; ?>">Rejected</a>
                <a href="returns.php?status=completed" class="btn btn-small <?php echo $status_filter === 'completed' ? '' : 'btn-secondary'; ?>">Completed</a>
            </div>

            <div class="table-card">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Order</th>
                            <th>Product</th>
                            <th>Customer</th>
                            <th>Type</th>
                            <th>Reason</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($returns_result->num_rows > 0): ?>
                            <?php while ($ret = $returns_result->fetch_assoc()): ?>
                                <tr>
                                    <td style="font-weight: 500;">#<?php echo str_pad($ret['id'], 6, '0', STR_PAD_LEFT); ?></td>
                                    <td>#<?php echo str_pad($ret['order_id'], 6, '0', STR_PAD_LEFT); ?></td>
                                    <td><?php echo htmlspecialchars($ret['product_name']); ?></td>
                                    <td>
                                        <?php echo htmlspecialchars($ret['user_name']); ?><br>
                                        <span style="font-size: 12px; color: #999;"><?php echo htmlspecialchars($ret['email']); ?></span>
                                    </td>
                                    <td style="text-transform: capitalize;"><?php echo htmlspecialchars($ret['type']); ?></td>
                                    <td style="max-width: 200px; font-size: 13px;">
                                        <?php echo htmlspecialchars(substr($ret['reason'], 0, 50)) . (strlen($ret['reason']) > 50 ? '...' : ''); ?>
                                    </td>
                                    <td>
                                        <span class="status-badge status-<?php echo $ret['status']; ?>">
                                            <?php echo ucfirst(htmlspecialchars($ret['status'])); ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('M d, Y \a\t h:i A', strtotime($ret['created_at'])); ?></td>
                                    <td>
                                        <button onclick="openModal(<?php echo $ret['id']; ?>, '<?php echo htmlspecialchars($ret['status']); ?>', '<?php echo htmlspecialchars($ret['resolution_note'] ?? '', ENT_QUOTES); ?>', '<?php echo htmlspecialchars($ret['reason'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($ret['product_name'], ENT_QUOTES); ?>')" class="btn btn-secondary btn-small">Update</button>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="9" style="text-align: center; padding: 40px; color: #999;">
                                    <?php echo empty($status_filter) ? 'No return requests yet' : 'No ' . $status_filter . ' returns'; ?>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>

    <div id="modal" class="modal">
        <div class="modal-content">
            <h3 class="modal-header">Update Return Request</h3>
            
            <div class="modal-info">
                <div class="modal-label">Product</div>
                <div class="modal-value" id="modalProduct"></div>
                <div class="modal-label">Customer Reason</div>
                <div class="modal-value" id="modalReason"></div>
            </div>
            
            <form method="POST">
                <input type="hidden" name="return_id" id="modalReturnId">
                
                <div class="form-group">
                    <label>Status</label>
                    <select name="status" id="modalStatus" class="form-control" required>
                        <option value="pending">Pending</option>
                        <option value="approved">Approved</option>
                        <option value="rejected">Rejected</option>
                        <option value="completed">Completed</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Resolution Note (sent to customer)</label>
                    <textarea name="resolution_note" id="modalNote" class="form-control" placeholder="Add a note for the customer..."></textarea>
                </div>
                
                <div class="modal-actions">
                    <button type="button" onclick="closeModal()" class="btn btn-secondary">Cancel</button>
                    <button type="submit" name="update_return" class="btn">Update & Notify Customer</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openModal(id, status, note, reason, product) {
            document.getElementById('modalReturnId').value = id;
            document.getElementById('modalStatus').value = status;
            document.getElementById('modalNote').value = note;
            document.getElementById('modalReason').textContent = reason;
            document.getElementById('modalProduct').textContent = product;
            document.getElementById('modal').style.display = 'flex';
        }
        
        function closeModal() {
            document.getElementById('modal').style.display = 'none';
        }
        
        document.getElementById('modal').addEventListener('click', function(e) {
            if (e.target === this) closeModal();
        });
    </script>
</body>
</html>
