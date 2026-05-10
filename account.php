<?php
ini_set('session.gc_maxlifetime', 3600);
$secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
session_set_cookie_params(3600, '/', '', $secure, true);
session_start();
include 'config.php';
include_once 'includes/gst-helpers.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Fetch user info
$user_query = "SELECT * FROM users WHERE id = ?";
$user_stmt = $conn->prepare($user_query);
$user_stmt->bind_param("i", $user_id);
$user_stmt->execute();
$user_result = $user_stmt->get_result();
$user = $user_result->fetch_assoc();

// Profile update
$profile_message = '';
$profile_error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['profile_action']) && $_POST['profile_action'] === 'update') {
    $new_name = trim($_POST['name'] ?? '');
    $new_email = trim($_POST['email'] ?? '');
    $new_password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if ($new_name === '' || $new_email === '') {
        $profile_error = 'Name and email are required.';
    } elseif (!filter_var($new_email, FILTER_VALIDATE_EMAIL)) {
        $profile_error = 'Please enter a valid email address.';
    } else {
        $email_check_query = "SELECT id FROM users WHERE email = ? AND id != ?";
        $email_check_stmt = $conn->prepare($email_check_query);
        $email_check_stmt->bind_param("si", $new_email, $user_id);
        $email_check_stmt->execute();
        $email_check_result = $email_check_stmt->get_result();

        if ($email_check_result->num_rows > 0) {
            $profile_error = 'This email is already in use by another account.';
        } else {
            $update_success = false;

            if ($new_password !== '' || $confirm_password !== '') {
                if ($new_password !== $confirm_password) {
                    $profile_error = 'Passwords do not match.';
                } elseif (strlen($new_password) < 6) {
                    $profile_error = 'Password must be at least 6 characters.';
                } else {
                    $hashed_password = password_hash($new_password, PASSWORD_BCRYPT);
                    $update_query = "UPDATE users SET name = ?, email = ?, password = ? WHERE id = ?";
                    $update_stmt = $conn->prepare($update_query);
                    $update_stmt->bind_param("sssi", $new_name, $new_email, $hashed_password, $user_id);
                    $update_success = $update_stmt->execute();
                }
            } else {
                $update_query = "UPDATE users SET name = ?, email = ? WHERE id = ?";
                $update_stmt = $conn->prepare($update_query);
                $update_stmt->bind_param("ssi", $new_name, $new_email, $user_id);
                $update_success = $update_stmt->execute();
            }

            if ($update_success && $profile_error === '') {
                $profile_message = 'Profile updated successfully.';
                $user['name'] = $new_name;
                $user['email'] = $new_email;
                $_SESSION['user_name'] = $new_name;
                $_SESSION['user_email'] = $new_email;
            } elseif ($profile_error === '') {
                $profile_error = 'Failed to update profile. Please try again.';
            }
        }
    }
}

// Fetch user orders
$orders_query = "SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC";
$orders_stmt = $conn->prepare($orders_query);
$orders_stmt->bind_param("i", $user_id);
$orders_stmt->execute();
$orders_result = $orders_stmt->get_result();

// Addresses: table and actions
$create_addresses_table = "CREATE TABLE IF NOT EXISTS user_addresses (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    full_name VARCHAR(255) NOT NULL,
    phone VARCHAR(50) NOT NULL,
    address_line1 VARCHAR(255) NOT NULL,
    address_line2 VARCHAR(255) DEFAULT NULL,
    city VARCHAR(100) NOT NULL,
    state VARCHAR(100) NOT NULL,
    zip VARCHAR(20) NOT NULL,
    country VARCHAR(100) DEFAULT 'India',
    is_default TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX (user_id),
    INDEX (is_default)
)";
$conn->query($create_addresses_table);

$address_message = '';
$address_error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['address_action'])) {
    $action = $_POST['address_action'];

    if ($action === 'add') {
        $full_name = trim($_POST['full_name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $address_line1 = trim($_POST['address_line1'] ?? '');
        $address_line2 = trim($_POST['address_line2'] ?? '');
        $city = trim($_POST['city'] ?? '');
        $state_info = trim($_POST['state_info'] ?? '');
        $state = '';
        $state_code = '';
        if (!empty($state_info)) {
            $parts = explode('|', $state_info);
            $state = $parts[0];
            $state_code = $parts[1] ?? '';
        }
        $zip = trim($_POST['zip'] ?? '');
        $country = trim($_POST['country'] ?? 'India');
        $is_default = isset($_POST['is_default']) ? 1 : 0;

        if ($full_name === '' || $phone === '' || $address_line1 === '' || $city === '' || $state === '' || $zip === '') {
            $address_error = 'Please fill in all required address fields.';
        } else {
            if ($is_default) {
                $clear_default_query = "UPDATE user_addresses SET is_default = 0 WHERE user_id = ?";
                $clear_default_stmt = $conn->prepare($clear_default_query);
                $clear_default_stmt->bind_param("i", $user_id);
                $clear_default_stmt->execute();
            }

            $insert_address_query = "INSERT INTO user_addresses (user_id, full_name, phone, address_line1, address_line2, city, state, state_code, zip, country, is_default) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $insert_address_stmt = $conn->prepare($insert_address_query);
            $insert_address_stmt->bind_param("isssssssssi", $user_id, $full_name, $phone, $address_line1, $address_line2, $city, $state, $state_code, $zip, $country, $is_default);

            if ($insert_address_stmt->execute()) {
                $address_message = 'Address added successfully.';
            } else {
                $address_error = 'Failed to add address. Please try again.';
            }
        }
    } elseif ($action === 'delete') {
        $address_id = isset($_POST['address_id']) ? intval($_POST['address_id']) : 0;
        if ($address_id > 0) {
            $delete_address_query = "DELETE FROM user_addresses WHERE id = ? AND user_id = ?";
            $delete_address_stmt = $conn->prepare($delete_address_query);
            $delete_address_stmt->bind_param("ii", $address_id, $user_id);
            $delete_address_stmt->execute();

            if ($delete_address_stmt->affected_rows > 0) {
                $address_message = 'Address removed.';
            } else {
                $address_error = 'Unable to remove address.';
            }
        }
    } elseif ($action === 'set_default') {
        $address_id = isset($_POST['address_id']) ? intval($_POST['address_id']) : 0;
        if ($address_id > 0) {
            $clear_default_query = "UPDATE user_addresses SET is_default = 0 WHERE user_id = ?";
            $clear_default_stmt = $conn->prepare($clear_default_query);
            $clear_default_stmt->bind_param("i", $user_id);
            $clear_default_stmt->execute();

            $set_default_query = "UPDATE user_addresses SET is_default = 1 WHERE id = ? AND user_id = ?";
            $set_default_stmt = $conn->prepare($set_default_query);
            $set_default_stmt->bind_param("ii", $address_id, $user_id);
            $set_default_stmt->execute();

            if ($set_default_stmt->affected_rows > 0) {
                $address_message = 'Default address updated.';
            } else {
                $address_error = 'Unable to update default address.';
            }
        }
    }
}

// Fetch user addresses
$addresses = [];
$addr_query = "SELECT * FROM user_addresses WHERE user_id = ? ORDER BY is_default DESC, created_at DESC";
$addr_stmt = $conn->prepare($addr_query);
$addr_stmt->bind_param("i", $user_id);
$addr_stmt->execute();
$addr_result = $addr_stmt->get_result();
while ($row = $addr_result->fetch_assoc()) {
    $addresses[] = $row;
}
?>

<!DOCTYPE html>
<html lang="en">
<?php
    $page_title = "My Account";
    $meta_description = "Manage your profile, view order history, and handle address locations in your private account dashboard.";
    include 'includes/head.php';
?>
    <style>
        html {
            scroll-behavior: smooth;
        }

        .account-section {
            padding-top: 100px;
            padding-bottom: 100px;
        }
        
        .account-container {
            display: grid;
            grid-template-columns: 240px 1fr;
            gap: 80px;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }
        
        .account-nav {
            display: flex;
            flex-direction: column;
            gap: 15px;
            position: sticky;
            top: 140px;
            height: fit-content;
        }
        
        .account-nav a {
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 2px;
            color: var(--rd-text-muted);
            text-decoration: none;
            padding: 10px 0;
            border-bottom: 1px solid transparent;
            width: fit-content;
            transition: all 0.3s;
        }
        
        .account-nav a:hover, .account-nav a.active {
            color: var(--rd-primary);
            border-bottom-color: var(--rd-primary);
        }
        
        .account-main {
            display: flex;
            flex-direction: column;
            gap: 80px;
        }
        
        .account-content-block {
            border: none;
            padding: 0;
            margin-bottom: 0;
            scroll-margin-top: 120px;
        }
        
        .account-block-title {
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 2.5px;
            margin-bottom: 40px;
            font-weight: 400;
            padding-bottom: 15px;
            border-bottom: 1px solid var(--rd-border);
        }
        
        .account-info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 40px;
        }
        
        .account-info-item label {
            font-size: 9px;
            text-transform: uppercase;
            letter-spacing: 2px;
            color: var(--rd-text-muted);
            margin-bottom: 10px;
            display: block;
        }
        
        .account-info-item p {
            font-size: 15px;
            letter-spacing: 0.5px;
            font-weight: 400;
        }
        
        .address-action-btn {
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 2px;
            color: var(--rd-primary);
            text-decoration: none;
            border-bottom: 1px solid var(--rd-primary);
            padding-bottom: 2px;
            transition: opacity 0.3s;
            background: none;
            border: none;
            cursor: pointer;
            padding: 0;
            font-family: inherit;
        }
        
        .address-action-btn:hover {
            opacity: 0.7;
        }
        
        .order-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .order-table th {
            text-align: left;
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 2px;
            color: var(--rd-text-muted);
            padding-bottom: 20px;
            font-weight: 400;
            border-bottom: 1px solid var(--rd-border);
        }
        
        .order-table td {
            padding: 25px 0;
            border-bottom: 1px solid var(--rd-border);
            font-size: 13px;
        }
        
        .status-tag {
            font-size: 9px;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            padding: 4px 10px;
            background: #f8f9fa;
        }
        
        .address-card {
            background: #f8f7f5;
            border: 1px solid var(--rd-primary);
            padding: 30px;
            margin-bottom: 20px;
            font-size: 13px;
            line-height: 1.8;
            font-weight: 400;
        }
        
        .address-card strong {
            display: block;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            margin-bottom: 15px;
            font-weight: 400;
        }
        
        .auth-form-group label {
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 2px;
            color: var(--rd-text-muted);
            margin-bottom: 10px;
        }
        
        .auth-form-group input {
            border: none;
            border-bottom: 1px solid var(--rd-border);
            padding: 10px 0;
            background: transparent;
            font-family: inherit;
            font-size: 14px;
        }
        
        .auth-btn {
            background: var(--rd-primary);
            color: white;
            border: none;
            padding: 18px 40px;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 2px;
            cursor: pointer;
            transition: opacity 0.3s;
        }
        
        @media (max-width: 968px) {
            .account-container {
                grid-template-columns: 1fr;
                gap: 60px;
            }
            .account-nav {
                flex-direction: row;
                overflow-x: auto;
                padding-bottom: 10px;
                position: static;
            }
            .account-nav a {
                white-space: nowrap;
            }
        }
    </style>
</head>
<body class="rd-page">
    <?php include 'includes/header.php'; ?>

    <section class="account-section">
        <div class="account-container">
            <!-- Sidebar Navigation -->
            <aside class="account-nav">
                <a href="#profile" class="active">Profile</a>
                <a href="#orders">Orders</a>
                <a href="#addresses">Addresses</a>
                <!-- <a href="my-returns.php">Returns</a> -->
                <a href="contact.php">Contact Us</a>
                <a href="help.php#returns">Return and Refund Policy</a>
                <a href="logout.php" style="margin-top: 30px; color: #d93025; opacity: 0.8;">Log out</a>
            </aside>

            <!-- Main Account Content -->
            <main class="account-main">
                <!-- Profile Section -->
                <div id="profile" class="account-content-block">
                    <div style="display: flex; justify-content: space-between; align-items: baseline; margin-bottom: var(--space-lg);">
                        <h2 class="account-block-title">Profile information</h2>
                        <a href="#" onclick="toggleProfileEdit(); return false;" class="address-action-btn" id="edit-btn-text">Edit Details</a>
                    </div>
                    
                    <?php if ($profile_message): ?>
                        <div class="auth-alert alert-success"><?php echo htmlspecialchars($profile_message); ?></div>
                    <?php endif; ?>

                    <?php if ($profile_error): ?>
                        <div class="auth-alert alert-error"><?php echo htmlspecialchars($profile_error); ?></div>
                    <?php endif; ?>

                    <div class="account-info-grid">
                        <div class="account-info-item">
                            <label>Full Name</label>
                            <p><?php echo htmlspecialchars($user['name']); ?></p>
                        </div>
                        <div class="account-info-item">
                            <label>Email Address</label>
                            <p><?php echo htmlspecialchars($user['email']); ?></p>
                        </div>
                        <div class="account-info-item">
                            <label>Customer Since</label>
                            <p><?php echo date('F d, Y', strtotime($user['created_at'])); ?></p>
                        </div>
                    </div>

                    <div id="profile-edit-form" style="display: none; margin-top: 60px; padding-top: 60px; border-top: 1px solid var(--rd-border);">
                        <form method="POST" style="max-width: 600px;">
                            <input type="hidden" name="profile_action" value="update">
                            <div class="auth-form-group" style="margin-bottom: 30px;">
                                <label for="name">Full name</label>
                                <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($user['name']); ?>" required style="width: 100%;">
                            </div>
                            <div class="auth-form-group" style="margin-bottom: 30px;">
                                <label for="email">Email address</label>
                                <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required style="width: 100%;">
                            </div>
                            <div class="form-v2-row" style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin-bottom: 40px;">
                                <div class="auth-form-group">
                                    <label for="password">New password</label>
                                    <input type="password" id="password" name="password" style="width: 100%;">
                                </div>
                                <div class="auth-form-group">
                                    <label for="confirm_password">Confirm password</label>
                                    <input type="password" id="confirm_password" name="confirm_password" style="width: 100%;">
                                </div>
                            </div>
                            <button type="submit" class="rd-btn-premium">Save Changes</button>
                        </form>
                    </div>
                </div>

                <!-- Orders Section -->
                <div id="orders" class="account-content-block">
                    <h2 class="account-block-title">Transactions</h2>
                    <?php if ($orders_result->num_rows > 0): ?>
                        <div class="table-responsive">
                            <table class="order-table">
                                <thead>
                                    <tr>
                                        <th>Ref</th>
                                        <th>Date</th>
                                        <th>Status</th>
                                        <th>Total</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($order = $orders_result->fetch_assoc()): ?>
                                        <tr>
                                            <td style="font-weight: 400;">#<?php echo str_pad($order['id'], 6, '0', STR_PAD_LEFT); ?></td>
                                            <td><?php echo date('M d, Y', strtotime($order['created_at'])); ?></td>
                                            <td>
                                                <span class="status-tag">
                                                    <?php echo str_replace('_', ' ', $order['status']); ?>
                                                </span>
                                                <?php if (!empty($order['tracking_status'])): ?>
                                                    <div style="font-size: 8px; color: #999; margin-top: 5px; text-transform: uppercase; letter-spacing: 1px;">
                                                        Live: <?php echo htmlspecialchars($order['tracking_status']); ?>
                                                    </div>
                                                <?php endif; ?>
                                            </td>
                                            <td>₹<?php echo number_format($order['total_amount'], 0); ?></td>
                                            <td style="text-align: right; white-space: nowrap;">
                                                <a href="order-details.php?order_id=<?php echo $order['id']; ?>" class="address-action-btn">View</a>
                                                <?php if ($order['status'] !== 'pending_payment'): ?>
                                                    <a href="generate-invoice.php?order_id=<?php echo $order['id']; ?>" target="_blank" class="address-action-btn" style="margin-left: 15px; border-color: #666; color: #666;">Invoice</a>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <p style="font-size: 13px; color: var(--rd-text-muted); margin-bottom: 20px;">No transaction history found.</p>
                        <a href="shop.php" class="address-action-btn">Browse Collection</a>
                    <?php endif; ?>
                </div>

                <!-- Addresses Section -->
                <div id="addresses" class="account-content-block" style="border-bottom: none;">
                    <h2 class="account-block-title">Saved Locations</h2>
                    
                    <?php if ($address_message): ?>
                        <div class="rd-alert rd-alert-success" style="margin-bottom: 30px;"><?php echo htmlspecialchars($address_message); ?></div>
                    <?php endif; ?>

                    <?php if ($address_error): ?>
                        <div class="rd-alert rd-alert-error" style="margin-bottom: 30px;"><?php echo htmlspecialchars($address_error); ?></div>
                    <?php endif; ?>

                    <div class="address-cards-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 30px;">
                        <?php foreach ($addresses as $addr): ?>
                            <div class="address-card">
                                <span style="display: block; font-size: 11px; text-transform: uppercase; letter-spacing: 1.5px; margin-bottom: 15px; font-weight: 400;"><?php echo htmlspecialchars($addr['full_name']); ?> <?php if ($addr['is_default']): ?><span style="font-size: 8px; color: var(--rd-primary); border: 1px solid var(--rd-primary); padding: 2px 6px; margin-left: 10px; vertical-align: middle;">DEFAULT</span><?php endif; ?></span>
                                <p><?php echo htmlspecialchars($addr['address_line1']); ?></p>
                                <?php if ($addr['address_line2']): ?><p><?php echo htmlspecialchars($addr['address_line2']); ?></p><?php endif; ?>
                                <p><?php echo htmlspecialchars($addr['city']); ?>, <?php echo htmlspecialchars($addr['state']); ?> <?php echo htmlspecialchars($addr['zip']); ?></p>
                                <p><?php echo htmlspecialchars($addr['country']); ?></p>
                                <p style="margin-top: 10px; opacity: 0.6;">T: <?php echo htmlspecialchars($addr['phone']); ?></p>
                                
                                <div class="address-actions" style="margin-top: 25px; display: flex; gap: 20px;">
                                    <?php if (!$addr['is_default']): ?>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="address_action" value="set_default">
                                            <input type="hidden" name="address_id" value="<?php echo $addr['id']; ?>">
                                            <button type="submit" class="address-action-btn">Set Default</button>
                                        </form>
                                    <?php endif; ?>
                                    <form method="POST" style="display: inline;" onsubmit="return confirm('Remove address?');">
                                        <input type="hidden" name="address_action" value="delete">
                                        <input type="hidden" name="address_id" value="<?php echo $addr['id']; ?>">
                                        <button type="submit" class="address-action-btn" style="color: #d93025; border-color: #d93025;">Remove</button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div style="margin-top: 80px;">
                        <h3 class="account-block-title" style="font-size: 12px; border: none; margin-bottom: 30px;">Register New Location</h3>
                        <form method="POST" style="max-width: 800px;">
                            <input type="hidden" name="address_action" value="add">
                            <div class="form-v2-row">
                                <div class="auth-form-group">
                                    <label for="full_name">Recipient Name</label>
                                    <input type="text" id="full_name" name="full_name" required style="width: 100%;">
                                </div>
                                <div class="auth-form-group">
                                    <label for="phone">Phone Contact</label>
                                    <input type="text" id="phone" name="phone" required style="width: 100%;">
                                </div>
                            </div>
                            <div class="auth-form-group" style="margin-bottom: 30px;">
                                <label for="address_line1">Street Address</label>
                                <input type="text" id="address_line1" name="address_line1" required placeholder="House number and street" style="width: 100%;">
                            </div>
                            <div class="auth-form-group" style="margin-bottom: 30px;">
                                <label for="address_line2">Suite / Unit (Optional)</label>
                                <input type="text" id="address_line2" name="address_line2" style="width: 100%;">
                            </div>
                            <div class="form-v2-row" style="grid-template-columns: repeat(3, 1fr);">
                                <div class="auth-form-group">
                                    <label for="city">City</label>
                                    <input type="text" id="city" name="city" required style="width: 100%;">
                                </div>
                                <div class="auth-form-group">
                                    <label for="state">Province / State</label>
                                    <select id="state" name="state_info" required style="width: 100%; border: none; border-bottom: 1px solid var(--rd-border); background: transparent; padding: 10px 0; font-family: inherit; font-size: 14px;">
                                        <option value="">Select State</option>
                                        <?php foreach (getIndianStates() as $code => $name): ?>
                                            <option value="<?php echo "$name|$code"; ?>"><?php echo $name; ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="auth-form-group">
                                    <label for="zip">Postal Code</label>
                                    <input type="text" id="zip" name="zip" required style="width: 100%;">
                                </div>
                            </div>
                            <div class="auth-form-group" style="margin-top: 20px; margin-bottom: 40px;">
                                <label style="display: flex; align-items: center; gap: 15px; font-weight: normal; cursor: pointer; text-transform: uppercase; font-size: 10px; letter-spacing: 1.5px;">
                                    <input type="checkbox" name="is_default" value="1" style="width: auto;"> Mark as primary collection point
                                </label>
                            </div>
                            <button type="submit" class="rd-btn-premium">Register Address</button>
                        </form>
                    </div>
                </div>
            </main>
        </div>
    </section>

    <?php include 'includes/footer.php'; ?>

    <script>
    function toggleProfileEdit() {
        const form = document.getElementById('profile-edit-form');
        const btnText = document.getElementById('edit-btn-text');
        
        if (form.style.display === 'none') {
            form.style.display = 'block';
            btnText.textContent = 'Cancel';
        } else {
            form.style.display = 'none';
            btnText.textContent = 'Edit profile';
        }
    }
    </script>
    <?php include 'includes/cart-popup-script.php'; ?>
</body>
</html>

