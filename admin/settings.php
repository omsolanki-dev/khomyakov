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

requireValidCSRF();

// Create site_settings table if it doesn't exist
$create_table = "CREATE TABLE IF NOT EXISTS site_settings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)";
$conn->query($create_table);

$message = '';
$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_settings'])) {
    $settings_to_save = [
        'navbar_color_index' => $_POST['navbar_color_index'] ?? '#002e7a',
        'navbar_color_other' => $_POST['navbar_color_other'] ?? '#002e7a',
        'brand_color_index' => $_POST['brand_color_index'] ?? '#002e7a',
        'brand_color_other' => $_POST['brand_color_other'] ?? '#002e7a',
        'store_gstin' => $_POST['store_gstin'] ?? '',
        'store_address' => $_POST['store_address'] ?? '',
        'store_state_name' => $_POST['store_state_name'] ?? '',
        'store_state_code' => $_POST['store_state_code'] ?? '',
        'shiprocket_email' => $_POST['shiprocket_email'] ?? '',
        'shiprocket_password' => $_POST['shiprocket_password'] ?? '',
        'shiprocket_pickup_location_id' => $_POST['shiprocket_pickup_location_id'] ?? '',
        'shiprocket_pickup_pincode' => $_POST['shiprocket_pickup_pincode'] ?? ''
    ];
    
    foreach ($settings_to_save as $key => $value) {
        $check_query = "SELECT id FROM site_settings WHERE setting_key = ?";
        $check_stmt = $conn->prepare($check_query);
        $check_stmt->bind_param("s", $key);
        $check_stmt->execute();
        $result = $check_stmt->get_result();
        
        if ($result->num_rows > 0) {
            // Update existing setting
            $update_query = "UPDATE site_settings SET setting_value = ? WHERE setting_key = ?";
            $update_stmt = $conn->prepare($update_query);
            $update_stmt->bind_param("ss", $value, $key);
            $update_stmt->execute();
        } else {
            // Insert new setting
            $insert_query = "INSERT INTO site_settings (setting_key, setting_value) VALUES (?, ?)";
            $insert_stmt = $conn->prepare($insert_query);
            $insert_stmt->bind_param("ss", $key, $value);
            $insert_stmt->execute();
        }
    }
    
    $message = 'Settings saved successfully!';
}

// Handle reset
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['reset_settings'])) {
    $keys = ['navbar_color_index', 'navbar_color_other', 'brand_color_index', 'brand_color_other'];
    $placeholders = implode(',', array_fill(0, count($keys), '?'));
    
    $delete_query = "DELETE FROM site_settings WHERE setting_key IN ($placeholders)";
    $delete_stmt = $conn->prepare($delete_query);
    $delete_stmt->bind_param(str_repeat('s', count($keys)), ...$keys);
    $delete_stmt->execute();
    
    $message = 'Settings reset to default!';
}

// Fetch current settings
$default_settings = [
    'navbar_color_index' => '#002e7a',
    'navbar_color_other' => '#002e7a',
    'brand_color_index' => '#002e7a',
    'brand_color_other' => '#002e7a',
    'store_gstin' => '',
    'store_address' => '',
    'store_state_name' => 'Gujarat',
    'store_state_code' => '24',
    'shiprocket_email' => '',
    'shiprocket_password' => '',
    'shiprocket_pickup_location_id' => '',
    'shiprocket_pickup_pincode' => ''
];

$settings = $default_settings;

$fetch_query = "SELECT setting_key, setting_value FROM site_settings";
$fetch_result = $conn->query($fetch_query);

while ($row = $fetch_result->fetch_assoc()) {
    $settings[$row['setting_key']] = $row['setting_value'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Site Settings - Admin</title>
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
        .settings-title { font-size: 24px; font-weight: 400; margin-bottom: 30px; }
        .settings-section-title { font-size: 14px; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 20px; padding-bottom: 10px; border-bottom: 1px solid #eee; font-weight: 600; color: #666; }
        .settings-row { display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin-bottom: 25px; }
        .settings-field { display: flex; flex-direction: column; gap: 8px; }
        .settings-label { font-size: 12px; font-weight: 500; color: #666; }
        .color-input-wrapper { display: flex; align-items: center; gap: 12px; }
        .color-input { width: 50px; height: 35px; border: 1px solid #ddd; border-radius: 4px; cursor: pointer; }
        .color-value { font-size: 13px; font-family: monospace; color: #1a1a1a; }
        
        .btn { padding: 12px 24px; background: #1a1a1a; color: white; text-decoration: none; border-radius: 5px; font-size: 14px; border: none; cursor: pointer; transition: opacity 0.2s; display: inline-block; }
        .btn:hover { opacity: 0.9; }
        .alert { padding: 15px 20px; border-radius: 5px; margin-bottom: 25px; }
        .alert-success { background: #e8f5e9; color: #2e7d32; border: 1px solid #c8e6c9; }
        
        .preview-section { margin-top: 30px; border-top: 1px solid #eee; padding-top: 30px; }
        .preview-box { background: #f9f9f9; border: 1px solid #eee; padding: 25px; margin-bottom: 20px; border-radius: 6px; }
        .preview-label { font-size: 11px; text-transform: uppercase; letter-spacing: 1px; color: #999; margin-bottom: 15px; }
        .preview-nav { display: flex; gap: 25px; align-items: center; }
        .preview-brand { font-size: 16px; font-weight: 400; }
        .preview-link { font-size: 13px; font-weight: 400; letter-spacing: 1px; }
        
        .form-input { padding: 12px 15px; border: 1px solid #e0e0e0; border-radius: 5px; font-size: 14px; width: 100%; font-family: inherit; }
        .form-input:focus { border-color: #1a1a1a; outline: none; }
    </style>
</head>
<body>
    <?php
    $pending_returns_query = "SELECT COUNT(*) as count FROM order_returns WHERE status = 'pending'";
    

$pending_returns = $conn->query($pending_returns_query)->fetch_assoc()['count'];
    ?>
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
                <a href="hero.php">Hero Image</a>
                <a href="settings.php" class="active">Site Settings</a>
                <div class="sidebar-divider"></div>
                <a href="../index.php">View Store</a>
                <a href="../logout.php">Logout</a>
            </nav>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <h1 class="settings-title">Site Settings</h1>
            
            <?php if ($message): ?>
                <div class="alert alert-success">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>
            
            <form method="POST">
                <?php echo getCSRFField(); ?>
                <div class="card">
                    <h2 class="settings-section-title">Navbar & Brand Colors</h2>
                    
                    <div class="settings-row">
                        <div class="settings-field">
                            <label class="settings-label">Navbar Color (Index Page)</label>
                            <div class="color-input-wrapper">
                                <input type="color" name="navbar_color_index" class="color-input" value="<?php echo $settings['navbar_color_index']; ?>" onchange="updatePreview()">
                                <span class="color-value" id="navbar-index-value"><?php echo $settings['navbar_color_index']; ?></span>
                            </div>
                        </div>
                        
                        <div class="settings-field">
                            <label class="settings-label">Navbar Color (Other Pages)</label>
                            <div class="color-input-wrapper">
                                <input type="color" name="navbar_color_other" class="color-input" value="<?php echo $settings['navbar_color_other']; ?>" onchange="updatePreview()">
                                <span class="color-value" id="navbar-other-value"><?php echo $settings['navbar_color_other']; ?></span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="settings-row">
                        <div class="settings-field">
                            <label class="settings-label">Brand Name Color (Index Page)</label>
                            <div class="color-input-wrapper">
                                <input type="color" name="brand_color_index" class="color-input" value="<?php echo $settings['brand_color_index']; ?>" onchange="updatePreview()">
                                <span class="color-value" id="brand-index-value"><?php echo $settings['brand_color_index']; ?></span>
                            </div>
                        </div>
                        
                        <div class="settings-field">
                            <label class="settings-label">Brand Name Color (Other Pages)</label>
                            <div class="color-input-wrapper">
                                <input type="color" name="brand_color_other" class="color-input" value="<?php echo $settings['brand_color_other']; ?>" onchange="updatePreview()">
                                <span class="color-value" id="brand-other-value"><?php echo $settings['brand_color_other']; ?></span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="preview-section">
                        <div class="preview-box">
                            <div class="preview-label">Preview: Index Page</div>
                            <div class="preview-nav">
                                <span class="preview-brand" id="preview-brand-index" style="color: <?php echo $settings['brand_color_index']; ?>">khomyakov</span>
                                <span class="preview-link" id="preview-nav-index" style="color: <?php echo $settings['navbar_color_index']; ?>">Shop</span>
                                <span class="preview-link" style="color: <?php echo $settings['navbar_color_index']; ?>">About</span>
                            </div>
                        </div>
                        
                        <div class="preview-box">
                            <div class="preview-label">Preview: Other Pages</div>
                            <div class="preview-nav">
                                <span class="preview-brand" id="preview-brand-other" style="color: <?php echo $settings['brand_color_other']; ?>">khomyakov</span>
                                <span class="preview-link" id="preview-nav-other" style="color: <?php echo $settings['navbar_color_other']; ?>">Shop</span>
                                <span class="preview-link" style="color: <?php echo $settings['navbar_color_other']; ?>">About</span>
                            </div>
                        </div>
                    </div>
                    
                    <div style="display: flex; gap: 15px; margin-top: 20px;">
                        <button type="submit" name="save_settings" class="btn">Save Appearance</button>
                    </div>
                </div>

                <div class="card">
                    <h2 class="settings-section-title">Business & GST Settings</h2>
                    <div class="settings-row">
                        <div class="settings-field">
                            <label class="settings-label">Store GSTIN</label>
                            <input type="text" name="store_gstin" class="form-input" value="<?php echo htmlspecialchars($settings['store_gstin']); ?>" placeholder="e.g. 24AAAAA0000A1Z5">
                        </div>
                        <div class="settings-field">
                            <label class="settings-label">Store State Name & Code</label>
                            <div style="display: flex; gap: 10px;">
                                <input type="text" name="store_state_name" class="form-input" style="flex: 2;" value="<?php echo htmlspecialchars($settings['store_state_name']); ?>" placeholder="Gujarat">
                                <input type="text" name="store_state_code" class="form-input" style="flex: 1;" value="<?php echo htmlspecialchars($settings['store_state_code']); ?>" placeholder="24">
                            </div>
                        </div>
                    </div>
                    <div class="settings-field" style="margin-bottom: 25px;">
                        <label class="settings-label">Business Address (For Invoice)</label>
                        <textarea name="store_address" class="form-input" style="min-height: 80px;"><?php echo htmlspecialchars($settings['store_address']); ?></textarea>
                    </div>
                    <div style="display: flex; gap: 15px;">
                        <button type="submit" name="save_settings" class="btn">Save Business Info</button>
                    </div>
                </div>

                <div class="card">
                    <h2 class="settings-section-title">Shiprocket Integration</h2>
                    <div class="settings-row">
                        <div class="settings-field">
                            <label class="settings-label">Shiprocket Email</label>
                            <input type="email" name="shiprocket_email" class="form-input" value="<?php echo htmlspecialchars($settings['shiprocket_email']); ?>">
                        </div>
                        <div class="settings-field">
                            <label class="settings-label">Shiprocket Password</label>
                            <input type="password" name="shiprocket_password" class="form-input" value="<?php echo htmlspecialchars($settings['shiprocket_password']); ?>">
                        </div>
                    </div>
                    <div class="settings-row">
                        <div class="settings-field">
                            <label class="settings-label">Pickup Location ID (from dashboard)</label>
                            <input type="text" name="shiprocket_pickup_location_id" class="form-input" value="<?php echo htmlspecialchars($settings['shiprocket_pickup_location_id']); ?>">
                        </div>
                        <div class="settings-field">
                            <label class="settings-label">Pickup Pincode</label>
                            <input type="text" name="shiprocket_pickup_pincode" class="form-input" value="<?php echo htmlspecialchars($settings['shiprocket_pickup_pincode']); ?>">
                        </div>
                    </div>
                    <div style="display: flex; gap: 15px;">
                        <button type="submit" name="save_settings" class="btn">Save Shiprocket Keys</button>
                    </div>
                </div>
            </form>
        </main>
    </div>
    
    <script>
    function updatePreview() {
        document.getElementById('navbar-index-value').textContent = document.querySelector('input[name="navbar_color_index"]').value;
        document.getElementById('navbar-other-value').textContent = document.querySelector('input[name="navbar_color_other"]').value;
        document.getElementById('brand-index-value').textContent = document.querySelector('input[name="brand_color_index"]').value;
        document.getElementById('brand-other-value').textContent = document.querySelector('input[name="brand_color_other"]').value;
        
        document.getElementById('preview-brand-index').style.color = document.querySelector('input[name="brand_color_index"]').value;
        document.getElementById('preview-brand-other').style.color = document.querySelector('input[name="brand_color_other"]').value;
        
        const navIndexLinks = document.querySelectorAll('#preview-nav-index, #preview-nav-index ~ .preview-link');
        navIndexLinks.forEach(link => { link.style.color = document.querySelector('input[name="navbar_color_index"]').value; });
        
        const navOtherLinks = document.querySelectorAll('#preview-nav-other, #preview-nav-other ~ .preview-link');
        navOtherLinks.forEach(link => { link.style.color = document.querySelector('input[name="navbar_color_other"]').value; });
    }
    </script>
</body>
</html>
