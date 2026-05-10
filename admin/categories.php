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

// Handle add category
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_category'])) {
    $category_name = trim($_POST['category_name']);

    if (empty($category_name)) {
        $error = 'Category name is required';
    } else {
        $check_query = "SELECT id FROM products WHERE category = ?";
        $check_stmt = $conn->prepare($check_query);
        $check_stmt->bind_param("s", $category_name);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();

        if ($check_result->num_rows > 0) {
            $error = 'Category already exists';
        } else {
            $message = 'Category name is available for use';
        }
    }
}

// Handle delete category
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['delete_category'])) {
    $category_to_delete = $_POST['category_to_delete'];
    if ($category_to_delete !== 'Uncategorized') {
        // Move products to Uncategorized
        $move_query = "UPDATE products SET category = 'Uncategorized' WHERE category = ?";
        $move_stmt = $conn->prepare($move_query);
        $move_stmt->bind_param("s", $category_to_delete);
        
        if ($move_stmt->execute()) {
            $message = "Category '$category_to_delete' deleted. Products moved to Uncategorized.";
        } else {
            $error = "Failed to delete category.";
        }
    } else {
        $error = "Cannot delete the default 'Uncategorized' category.";
    }
}

// Get all categories with product count
$categories_query = "SELECT DISTINCT category FROM products ORDER BY category ASC";
$categories_result = $conn->query($categories_query);

$stats_query = "SELECT category, COUNT(*) as count FROM products GROUP BY category ORDER BY category ASC";
$stats_result = $conn->query($stats_query);
$stats = [];
while ($row = $stats_result->fetch_assoc()) {
    $stats[$row['category']] = $row['count'];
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
    <title>Categories - <?php echo BRAND_NAME; ?> Admin</title>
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
        .form-card { background: white; padding: 30px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); margin-bottom: 30px; max-width: 500px; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; font-size: 14px; font-weight: 500; margin-bottom: 8px; }
        .form-group input { width: 100%; padding: 12px 15px; border: 1px solid #e0e0e0; border-radius: 5px; font-size: 14px; }
        .form-group input:focus { outline: none; border-color: #1a1a1a; }
        .btn { padding: 12px 24px; background: #1a1a1a; color: white; text-decoration: none; border-radius: 5px; font-size: 14px; border: none; cursor: pointer; transition: opacity 0.2s; }
        .btn:hover { opacity: 0.9; }
        .table-card { background: white; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); overflow: hidden; }
        .table-header { padding: 25px 30px; border-bottom: 1px solid #e0e0e0; }
        .table-header h3 { font-size: 18px; font-weight: 500; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #fafafa; padding: 15px 30px; text-align: left; font-size: 12px; text-transform: uppercase; color: #666; font-weight: 500; letter-spacing: 0.5px; }
        td { padding: 18px 30px; border-top: 1px solid #f0f0f0; font-size: 14px; }
        tr:hover { background: #fafafa; }
        .count-badge { background: #f5f5f5; padding: 5px 12px; border-radius: 12px; font-size: 12px; font-weight: 500; color: #666; }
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
                <a href="reviews.php">Reviews</a>
                <a href="newsletter.php">Newsletter</a>
                <a href="contacts.php">Messages <?php if($unread_contacts_count > 0) echo "($unread_contacts_count)"; ?></a>
                
                <a href="users.php">Users</a>
                <a href="categories.php" class="active">Categories</a>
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
                <h2>Categories Management</h2>
                <p>Manage product categories</p>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <div class="form-card">
                <h3 style="margin-bottom: 20px; font-size: 18px; font-weight: 500;">Add New Category</h3>
                <form method="POST">
                    <div class="form-group">
                        <label for="category_name">Category Name</label>
                        <input type="text" id="category_name" name="category_name" placeholder="e.g., T-Shirts, Hoodies, Accessories" required>
                    </div>
                    <button type="submit" name="add_category" class="btn">Check Availability</button>
                </form>
                <p style="margin-top: 15px; font-size: 13px; color: #666;">
                    Note: Categories are created automatically when you add products. This form checks if a category name is available.
                </p>
            </div>

            <div class="table-card">
                <div class="table-header">
                    <h3>All Categories</h3>
                </div>
                <table>
                    <thead>
                        <tr>
                            <th>Category Name</th>
                            <th>Products Count</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($categories_result->num_rows > 0): ?>
                            <?php $categories_result->data_seek(0); ?>
                            <?php while ($category = $categories_result->fetch_assoc()): ?>
                                <tr>
                                    <td style="font-weight: 500;"><?php echo htmlspecialchars($category['category']); ?></td>
                                    <td>
                                        <span class="count-badge">
                                            <?php echo isset($stats[$category['category']]) ? $stats[$category['category']] : 0; ?> products
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($category['category'] !== 'Uncategorized'): ?>
                                            <form method="POST" onsubmit="return confirm('Are you sure? Products in this category will be moved to Uncategorized.');">
                                                <input type="hidden" name="category_to_delete" value="<?php echo htmlspecialchars($category['category']); ?>">
                                                <button type="submit" name="delete_category" class="btn btn-small btn-danger" style="padding: 6px 12px; font-size: 12px;">Delete</button>
                                            </form>
                                        <?php else: ?>
                                            <span style="color: #999; font-size: 12px;">Default</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="2" style="text-align: center; padding: 40px; color: #999;">No categories yet. Add products to create categories.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
</body>
</html>
