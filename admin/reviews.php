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

$create_reviews_table = "CREATE TABLE IF NOT EXISTS product_reviews (
    id INT PRIMARY KEY AUTO_INCREMENT,
    product_id INT NOT NULL,
    user_id INT NOT NULL,
    rating TINYINT NOT NULL,
    title VARCHAR(255) DEFAULT NULL,
    comment TEXT NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX (product_id),
    INDEX (user_id),
    INDEX (status)
)";
$conn->query($create_reviews_table);

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_review'])) {
    $review_id = isset($_POST['review_id']) ? intval($_POST['review_id']) : 0;
    $status = isset($_POST['status']) ? $_POST['status'] : '';

    $allowed_statuses = ['pending', 'approved', 'rejected'];

    if ($review_id <= 0 || !in_array($status, $allowed_statuses, true)) {
        $error = 'Invalid review update request.';
    } else {
        $update_query = "UPDATE product_reviews SET status = ? WHERE id = ?";
        $update_stmt = $conn->prepare($update_query);
        $update_stmt->bind_param("si", $status, $review_id);

        if ($update_stmt->execute()) {
            $message = 'Review updated successfully.';
        } else {
            $error = 'Failed to update review.';
        }
    }
}

$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$allowed_statuses = ['pending', 'approved', 'rejected'];
if (!in_array($status_filter, $allowed_statuses, true)) {
    $status_filter = '';
}

$reviews_query = "SELECT r.*, p.name AS product_name, u.name AS user_name, u.email
                  FROM product_reviews r
                  JOIN products p ON r.product_id = p.id
                  JOIN users u ON r.user_id = u.id";
if (!empty($status_filter)) {
    $reviews_query .= " WHERE r.status = ?";
}
$reviews_query .= " ORDER BY r.created_at DESC";

if (!empty($status_filter)) {
    $reviews_stmt = $conn->prepare($reviews_query);
    $reviews_stmt->bind_param("s", $status_filter);
    $reviews_stmt->execute();
    $reviews_result = $reviews_stmt->get_result();
} else {
    $reviews_result = $conn->query($reviews_query);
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
    <title>Reviews - <?php echo BRAND_NAME; ?> Admin</title>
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
        .rating { color: #ff9800; font-size: 16px; }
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
                <a href="orders.php">Orders</a>
                <a href="returns.php">Returns <?php if($pending_returns > 0) echo "($pending_returns)"; ?></a>
                <a href="reviews.php" class="active">Reviews</a>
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
                <h2>Product Reviews</h2>
                <p>Manage customer product reviews</p>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <div class="filter-bar">
                <span>Filter by status:</span>
                <a href="reviews.php" class="btn btn-small <?php echo empty($status_filter) ? '' : 'btn-secondary'; ?>">All</a>
                <a href="reviews.php?status=pending" class="btn btn-small <?php echo $status_filter === 'pending' ? '' : 'btn-secondary'; ?>">Pending</a>
                <a href="reviews.php?status=approved" class="btn btn-small <?php echo $status_filter === 'approved' ? '' : 'btn-secondary'; ?>">Approved</a>
                <a href="reviews.php?status=rejected" class="btn btn-small <?php echo $status_filter === 'rejected' ? '' : 'btn-secondary'; ?>">Rejected</a>
            </div>

            <div class="table-card">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Product</th>
                            <th>Customer</th>
                            <th>Rating</th>
                            <th>Review</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($reviews_result->num_rows > 0): ?>
                            <?php while ($rev = $reviews_result->fetch_assoc()): ?>
                                <tr>
                                    <td style="font-weight: 500;">#<?php echo str_pad($rev['id'], 6, '0', STR_PAD_LEFT); ?></td>
                                    <td><?php echo htmlspecialchars($rev['product_name']); ?></td>
                                    <td>
                                        <?php echo htmlspecialchars($rev['user_name']); ?><br>
                                        <span style="font-size: 12px; color: #999;"><?php echo htmlspecialchars($rev['email']); ?></span>
                                    </td>
                                    <td>
                                        <span class="rating">
                                            <?php echo str_repeat('★', (int)$rev['rating']); ?><?php echo str_repeat('☆', 5 - (int)$rev['rating']); ?>
                                        </span>
                                    </td>
                                    <td style="max-width: 300px;">
                                        <?php if ($rev['title']): ?>
                                            <strong><?php echo htmlspecialchars($rev['title']); ?></strong><br>
                                        <?php endif; ?>
                                        <span style="font-size: 13px; color: #666;">
                                            <?php echo htmlspecialchars(substr($rev['comment'], 0, 100)) . (strlen($rev['comment']) > 100 ? '...' : ''); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="status-badge status-<?php echo $rev['status']; ?>">
                                            <?php echo ucfirst($rev['status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('M d, Y \a\t h:i A', strtotime($rev['created_at'])); ?></td>
                                    <td>
                                        <form method="POST" style="display: flex; gap: 8px; align-items: center;">
                                            <input type="hidden" name="review_id" value="<?php echo $rev['id']; ?>">
                                            <select name="status">
                                                <option value="pending" <?php echo $rev['status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                                <option value="approved" <?php echo $rev['status'] === 'approved' ? 'selected' : ''; ?>>Approved</option>
                                                <option value="rejected" <?php echo $rev['status'] === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                                            </select>
                                            <button type="submit" name="update_review" class="btn btn-secondary btn-small">Update</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" style="text-align: center; padding: 40px; color: #999;">
                                    <?php echo empty($status_filter) ? 'No reviews yet' : 'No ' . $status_filter . ' reviews'; ?>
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
