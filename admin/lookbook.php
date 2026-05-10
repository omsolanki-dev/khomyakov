<?php
session_start();
include '../config.php';

// Check if user is admin
if (!isset($_SESSION['user_id']) || !$_SESSION['is_admin']) {
    header("Location: ../login.php");
    exit();
}

// Create table if it doesn't exist
$create_table = "CREATE TABLE IF NOT EXISTS lookbook_images (
    id INT PRIMARY KEY AUTO_INCREMENT,
    image_path VARCHAR(255) NOT NULL,
    display_order INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX (display_order)
)";
$conn->query($create_table);

// Create uploads/lookbook directory if it doesn't exist
$upload_dir = dirname(__DIR__) . '/uploads/lookbook';
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

// Static counts for sidebar
$unread_contacts_query = "SELECT COUNT(*) as count FROM contact_messages WHERE status = 'unread'";
$unread_contacts_count = $conn->query($unread_contacts_query)->fetch_assoc()['count'];

$pending_returns_query = "SELECT COUNT(*) as count FROM order_returns WHERE status = 'pending'";
$pending_returns = $conn->query($pending_returns_query)->fetch_assoc()['count'];

$message = '';
$error = '';

// Handle image upload
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['lookbook_images'])) {
    $files = $_FILES['lookbook_images'];
    $file_count = count($files['name']);
    
    $order_query = "SELECT MAX(display_order) as max_order FROM lookbook_images";
    $order_result = $conn->query($order_query);
    $max_order = $order_result->fetch_assoc()['max_order'] ?? 0;
    
    $uploaded_count = 0;
    for ($i = 0; $i < $file_count; $i++) {
        if ($files['error'][$i] == 0) {
            $file_tmp = $files['tmp_name'][$i];
            $file_name = $files['name'][$i];
            $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
            
            $allowed_types = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
            if (in_array($file_ext, $allowed_types)) {
                $new_filename = uniqid() . '.' . $file_ext;
                $destination = $upload_dir . '/' . $new_filename;
                
                if (move_uploaded_file($file_tmp, $destination)) {
                    $max_order++;
                    $image_path = 'uploads/lookbook/' . $new_filename;
                    $insert_query = "INSERT INTO lookbook_images (image_path, display_order) VALUES (?, ?)";
                    $stmt = $conn->prepare($insert_query);
                    $stmt->bind_param("si", $image_path, $max_order);
                    $stmt->execute();
                    $uploaded_count++;
                }
            }
        }
    }
    
    if ($uploaded_count > 0) {
        $message = "$uploaded_count image(s) uploaded successfully!";
    } else {
        $error = "No images were uploaded.";
    }
}

// Handle image deletion
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $query = "SELECT image_path FROM lookbook_images WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $image = $result->fetch_assoc();
        $file_path = dirname(__DIR__) . '/' . $image['image_path'];
        if (file_exists($file_path)) {
            unlink($file_path);
        }
        $delete_query = "DELETE FROM lookbook_images WHERE id = ?";
        $delete_stmt = $conn->prepare($delete_query);
        $delete_stmt->bind_param("i", $id);
        $delete_stmt->execute();
        $message = "Image deleted successfully!";
    }
}

// Handle reordering
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['reorder'])) {
    $order_data = json_decode($_POST['order_data'], true);
    if (is_array($order_data)) {
        foreach ($order_data as $item) {
            $update_query = "UPDATE lookbook_images SET display_order = ? WHERE id = ?";
            $stmt = $conn->prepare($update_query);
            $stmt->bind_param("ii", $item['order'], $item['id']);
            $stmt->execute();
        }
        // If AJAX request, return success
        if (isset($_POST['ajax'])) {
            header('Content-Type: application/json');
            echo json_encode(['success' => true]);
            exit;
        }
        $message = "Order updated successfully!";
    }
}

// Fetch all lookbook images
$images_query = "SELECT * FROM lookbook_images ORDER BY display_order ASC";
$images_result = $conn->query($images_query);
$images = [];
while ($row = $images_result->fetch_assoc()) {
    $images[] = $row;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lookbook Management - Admin</title>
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
        .page-header { margin-bottom: 30px; display: flex; justify-content: space-between; align-items: center; }
        .page-header h2 { font-size: 32px; font-weight: 400; }
        .btn { padding: 12px 24px; background: #1a1a1a; color: white; text-decoration: none; border-radius: 5px; font-size: 14px; border: none; cursor: pointer; transition: opacity 0.2s; display: inline-block; }
        .btn:hover { opacity: 0.9; }
        .upload-section { background: white; padding: 30px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); margin-bottom: 30px; }
        .upload-section h3 { font-size: 18px; margin-bottom: 20px; }
        .alert { padding: 15px; margin-bottom: 20px; border-radius: 4px; }
        .alert-success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .alert-error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .image-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 20px; }
        .image-card { background: white; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); padding: 15px; cursor: move; }
        .image-card img { width: 100%; height: 350px; object-fit: cover; border-radius: 4px; margin-bottom: 12px; }
        .image-footer { display: flex; justify-content: space-between; align-items: center; }
        .order-badge { font-size: 11px; color: #666; text-transform: uppercase; letter-spacing: 1px; }
        .btn-delete { background: #dc3545; color: white; padding: 6px 12px; border-radius: 4px; border: none; cursor: pointer; font-size: 11px; text-transform: uppercase; text-decoration: none; }
        .btn-delete:hover { background: #c82333; }
        .dragging { opacity: 0.5; }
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
                <a href="categories.php">Categories</a>
                <a href="lookbook.php" class="active">Lookbook</a>
                <a href="hero.php">Hero Image</a>
                <a href="settings.php">Site Settings</a>
                <div class="sidebar-divider"></div>
                <a href="../index.php">View Store</a>
                <a href="../logout.php">Logout</a>
            </nav>
        </aside>

        <main class="main-content">
            <div class="page-header">
                <h2>Lookbook Management</h2>
                <a href="../lookbook.php" target="_blank" class="btn">View Live Lookbook</a>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <div class="upload-section">
                <h3>Upload Lookbook Images</h3>
                <form method="POST" enctype="multipart/form-data">
                    <input type="file" name="lookbook_images[]" accept="image/*" multiple required style="margin-bottom: 15px; display: block;">
                    <button type="submit" class="btn">Upload to Gallery</button>
                </form>
            </div>

            <div class="image-grid" id="imagesGrid">
                <?php if (count($images) > 0): ?>
                    <?php foreach ($images as $image): ?>
                        <div class="image-card" data-id="<?php echo $image['id']; ?>" draggable="true">
                            <img src="../<?php echo htmlspecialchars($image['image_path']); ?>" alt="Lookbook Image">
                            <div class="image-footer">
                                <span class="order-badge">Order: <?php echo $image['display_order']; ?></span>
                                <a href="?delete=<?php echo $image['id']; ?>" class="btn-delete" onclick="return confirm('Delete this image?');">✕ Delete</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p style="grid-column: 1/-1; text-align: center; padding: 40px; color: #666;">No images yet. Upload some images to display in the gallery.</p>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script>
        const grid = document.getElementById('imagesGrid');
        let draggedItem = null;

        if (grid) {
            grid.addEventListener('dragstart', (e) => {
                draggedItem = e.target.closest('.image-card');
                if (draggedItem) {
                    draggedItem.classList.add('dragging');
                }
            });

            grid.addEventListener('dragend', () => {
                if (draggedItem) {
                    draggedItem.classList.remove('dragging');
                    saveOrder();
                }
            });

            grid.addEventListener('dragover', (e) => {
                e.preventDefault();
                if (!draggedItem) return;
                const afterElement = getDragAfterElement(grid, e.clientY);
                if (afterElement == null) {
                    grid.appendChild(draggedItem);
                } else {
                    grid.insertBefore(draggedItem, afterElement);
                }
            });
        }

        function getDragAfterElement(container, y) {
            const draggableElements = [...container.querySelectorAll('.image-card:not(.dragging)')];
            return draggableElements.reduce((closest, child) => {
                const box = child.getBoundingClientRect();
                const offset = y - box.top - box.height / 2;
                if (offset < 0 && offset > closest.offset) {
                    return { offset: offset, element: child };
                } else {
                    return closest;
                }
            }, { offset: Number.NEGATIVE_INFINITY }).element;
        }

        function saveOrder() {
            const cards = [...grid.querySelectorAll('.image-card')];
            const orderData = cards.map((card, index) => {
                const order = index + 1;
                card.querySelector('.order-badge').textContent = 'Order: ' + order;
                return { id: card.dataset.id, order: order };
            });

            const formData = new FormData();
            formData.append('reorder', '1');
            formData.append('ajax', '1');
            formData.append('order_data', JSON.stringify(orderData));

            fetch('lookbook.php', {
                method: 'POST',
                body: formData
            });
        }
    </script>
</body>
</html>
