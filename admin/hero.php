<?php
ini_set('session.gc_maxlifetime', 3600);
$secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
session_set_cookie_params(3600, '/', '', $secure, true);
session_start();
include '../config.php';
$unread_contacts_query = "SELECT COUNT(*) as count FROM contact_messages WHERE status = 'unread'";
$unread_contacts_count = $conn->query($unread_contacts_query)->fetch_assoc()['count'];


// Check if user is admin
if (!isset($_SESSION['is_admin']) || !$_SESSION['is_admin']) {
    header("Location: ../login.php");
    exit();
}

$message = '';
$error = '';

// Handle hero image upload
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $is_mobile = isset($_FILES['hero_image_mobile']);
    $file_input_name = $is_mobile ? 'hero_image_mobile' : 'hero_image';
    $setting_key = $is_mobile ? 'hero_image_mobile' : 'hero_image';
    $prefix = $is_mobile ? 'hero_mobile_' : 'hero_home_';
    
    if (isset($_FILES[$file_input_name]) && $_FILES[$file_input_name]['error'] == 0) {
        $file_tmp = $_FILES[$file_input_name]['tmp_name'];
        $file_size = $_FILES[$file_input_name]['size'];
        $file_ext = strtolower(pathinfo($_FILES[$file_input_name]['name'], PATHINFO_EXTENSION));
        $allowed_ext = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $max_size = 10 * 1024 * 1024; // 10MB

        if (!in_array($file_ext, $allowed_ext)) {
            $_SESSION['error'] = "Invalid file format. Allowed: JPG, PNG, GIF, WebP";
        } elseif ($file_size > $max_size) {
            $_SESSION['error'] = "Image is too large. Maximum size is 10MB.";
        } else {
            $uploads_dir = '../uploads/hero/';
            if (!is_dir($uploads_dir)) {
                mkdir($uploads_dir, 0755, true);
            }

            $new_filename = $prefix . time() . '.' . $file_ext;
            $upload_path = $uploads_dir . $new_filename;
            $db_path = 'uploads/hero/' . $new_filename;

            if (move_uploaded_file($file_tmp, $upload_path)) {
                // Update or Insert site setting
                $check_query = "SELECT id FROM site_settings WHERE setting_key = ?";
                $stmt = $conn->prepare($check_query);
                $stmt->bind_param("s", $setting_key);
                $stmt->execute();
                $check_result = $stmt->get_result();
                
                if ($check_result->num_rows > 0) {
                    $update_query = "UPDATE site_settings SET setting_value = ? WHERE setting_key = ?";
                    $stmt = $conn->prepare($update_query);
                    $stmt->bind_param("ss", $db_path, $setting_key);
                } else {
                    $insert_query = "INSERT INTO site_settings (setting_key, setting_value) VALUES (?, ?)";
                    $stmt = $conn->prepare($insert_query);
                    $stmt->bind_param("ss", $setting_key, $db_path);
                }

                if ($stmt->execute()) {
                    $_SESSION['message'] = ($is_mobile ? "Mobile" : "Desktop") . " hero image updated successfully!";
                } else {
                    $_SESSION['error'] = "Error updating database.";
                }
            } else {
                $_SESSION['error'] = "Error uploading image.";
            }
        }
    } else {
        $_SESSION['error'] = "No image selected or upload error.";
    }
    header("Location: hero.php");
    exit();
}

// Handle delete/reset hero image
if (isset($_GET['reset'])) {
    $type = $_GET['reset'];
    if ($type === 'mobile') {
        $delete_query = "DELETE FROM site_settings WHERE setting_key = 'hero_image_mobile'";
        $msg = "Mobile hero image reset.";
    } else {
        $delete_query = "DELETE FROM site_settings WHERE setting_key = 'hero_image'";
        $msg = "Desktop hero image reset to default.";
    }
    
    if ($conn->query($delete_query)) {
        $_SESSION['message'] = $msg;
    } else {
        $_SESSION['error'] = "Error resetting hero image.";
    }
    header("Location: hero.php");
    exit();
}

// Get messages from session
$message = $_SESSION['message'] ?? '';
$error = $_SESSION['error'] ?? '';
unset($_SESSION['message'], $_SESSION['error']);

// Fetch current hero images
$hero_query = "SELECT setting_key, setting_value FROM site_settings WHERE setting_key IN ('hero_image', 'hero_image_mobile')";
$hero_result = $conn->query($hero_query);
$current_hero = '';
$current_hero_mobile = '';
if ($hero_result && $hero_result->num_rows > 0) {
    while ($row = $hero_result->fetch_assoc()) {
        if ($row['setting_key'] === 'hero_image') {
            $current_hero = $row['setting_value'] ?? '';
        } elseif ($row['setting_key'] === 'hero_image_mobile') {
            $current_hero_mobile = $row['setting_value'] ?? '';
        }
    }
}

// Fetch pending returns for sidebar
$pending_returns_query = "SELECT COUNT(*) as count FROM order_returns WHERE status = 'pending'";
$pending_returns_result = $conn->query($pending_returns_query);


$pending_returns = $pending_returns_result->fetch_assoc()['count'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hero Image Management - <?php echo BRAND_NAME; ?></title>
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

        .alert {
            padding: 15px 20px;
            border-radius: 5px;
            margin-bottom: 25px;
        }

        .alert-success {
            background: #e8f5e9;
            color: #2e7d32;
            border: 1px solid #c8e6c9;
        }

        .alert-error {
            background: #ffebee;
            color: #c62828;
            border: 1px solid #ffcdd2;
        }

        .card {
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }

        .card-title {
            font-size: 18px;
            font-weight: 500;
            margin-bottom: 25px;
            color: #1a1a1a;
        }

        .hero-preview {
            width: 100%;
            height: 350px;
            background: #f9f9f9;
            border-radius: 8px;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 1px solid #eee;
            margin-bottom: 20px;
        }

        .hero-preview img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .hero-placeholder {
            text-align: center;
            color: #999;
        }

        .form-group {
            margin-bottom: 25px;
        }

        .form-group label {
            display: block;
            margin-bottom: 10px;
            font-size: 14px;
            font-weight: 500;
        }

        .form-control {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
        }

        .btn {
            padding: 12px 25px;
            background: #1a1a1a;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 500;
            transition: opacity 0.2s;
        }

        .btn:hover {
            opacity: 0.9;
        }

        .btn-reset {
            background: #f5f5f5;
            color: #d32f2f;
            text-decoration: none;
            padding: 8px 15px;
            font-size: 13px;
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
                <a href="hero.php" class="active">Hero Image</a>
                <a href="settings.php">Site Settings</a>
                <div class="sidebar-divider"></div>
                <a href="../index.php">View Store</a>
                <a href="../logout.php">Logout</a>
            </nav>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <div class="page-header">
                <h2>Homepage Hero Image</h2>
                <p>Customize the main banner of your store's homepage</p>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(400px, 1fr)); gap: 30px;">
                <div class="card" style="margin-bottom: 0;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                        <h3 class="card-title" style="margin-bottom: 0;">Desktop Hero Banner</h3>
                        <?php if ($current_hero): ?>
                            <a href="hero.php?reset=desktop" class="btn btn-reset" onclick="return confirm('Reset to default product hero image?')">Reset</a>
                        <?php endif; ?>
                    </div>
                    
                    <div class="hero-preview">
                        <?php if ($current_hero): ?>
                            <img src="../<?php echo htmlspecialchars($current_hero); ?>" alt="Desktop Hero Banner">
                        <?php else: ?>
                            <div class="hero-placeholder">
                                <p>Using default product image</p>
                                <span style="font-size: 12px;">Upload an image below to override</span>
                            </div>
                        <?php endif; ?>
                    </div>

                    <form method="POST" enctype="multipart/form-data">
                        <div class="form-group">
                            <label for="hero_image">Upload New Desktop Banner</label>
                            <input type="file" id="hero_image" name="hero_image" accept="image/*" class="form-control" required>
                            <p style="font-size: 12px; color: #707070; margin-top: 10px;">
                                Recommended: Landscape image (1920x1080px). Max size: 10MB.
                            </p>
                        </div>
                        <button type="submit" class="btn">Update Desktop Banner</button>
                    </form>
                </div>

                <div class="card" style="margin-bottom: 0;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                        <h3 class="card-title" style="margin-bottom: 0;">Mobile Hero Banner</h3>
                        <?php if ($current_hero_mobile): ?>
                            <a href="hero.php?reset=mobile" class="btn btn-reset" onclick="return confirm('Remove mobile hero image?')">Remove</a>
                        <?php endif; ?>
                    </div>
                    
                    <div class="hero-preview" style="width: 200px; margin: 0 auto 20px;">
                        <?php if ($current_hero_mobile): ?>
                            <img src="../<?php echo htmlspecialchars($current_hero_mobile); ?>" alt="Mobile Hero Banner">
                        <?php else: ?>
                            <div class="hero-placeholder">
                                <p>Using Desktop Banner</p>
                                <span style="font-size: 12px;">Upload mobile-specific image to override</span>
                            </div>
                        <?php endif; ?>
                    </div>

                    <form method="POST" enctype="multipart/form-data">
                        <div class="form-group">
                            <label for="hero_image_mobile">Upload New Mobile Banner</label>
                            <input type="file" id="hero_image_mobile" name="hero_image_mobile" accept="image/*" class="form-control" required>
                            <p style="font-size: 12px; color: #707070; margin-top: 10px;">
                                Recommended: Portrait image (1080x1920px). Max size: 10MB.
                            </p>
                        </div>
                        <button type="submit" class="btn">Update Mobile Banner</button>
                    </form>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
