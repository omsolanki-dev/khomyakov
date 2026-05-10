<?php
session_start();
require_once __DIR__ . '/includes/google-auth-config.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/email-config.php';

$client = getGoogleClient();

if (isset($_GET['code'])) {
    $token = $client->fetchAccessTokenWithAuthCode($_GET['code']);
    
    if (!isset($token['error'])) {
        $client->setAccessToken($token['access_token']);
        $google_oauth = new Google\Service\Oauth2($client);
        $google_account_info = $google_oauth->userinfo->get();
        
        $email = $google_account_info->email;
        $name = $google_account_info->name;
        $google_id = $google_account_info->id;
        $avatar = $google_account_info->picture;
        
        include 'config.php';
        
        // Check if user already exists
        $stmt = $conn->prepare("SELECT id, name, email, is_admin FROM users WHERE google_id = ? OR email = ?");
        $stmt->bind_param("ss", $google_id, $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();
            
            // SECURITY: Block Google Login for Admins
            if ($user['is_admin'] == 1) {
                header('Location: login.php?error=admin_google_blocked');
                exit();
            }

            // User exists, log them in
            // Link their google account and update avatar if needed
            $update_stmt = $conn->prepare("UPDATE users SET google_id = ?, oauth_provider = 'google', oauth_id = ?, avatar_url = ? WHERE id = ?");
            $update_stmt->bind_param("sssi", $google_id, $google_id, $avatar, $user['id']);
            $update_stmt->execute();
        } else {
            // New user, create account
            $temp_password = password_hash(bin2hex(random_bytes(10)), PASSWORD_BCRYPT);
            $insert_stmt = $conn->prepare("INSERT INTO users (name, email, password, google_id, oauth_provider, oauth_id, avatar_url, email_verified, created_at) VALUES (?, ?, ?, ?, 'google', ?, ?, 1, NOW())");
            $insert_stmt->bind_param("ssssss", $name, $email, $temp_password, $google_id, $google_id, $avatar);
            $insert_stmt->execute();
            
            $user_id = $insert_stmt->insert_id;
            $user = [
                'id' => $user_id,
                'name' => $name,
                'email' => $email,
                'is_admin' => 0
            ];
            
            // Send welcome email
            send_lifecycle_email('welcome', $user);
        }
        
        // Set session
        // Regenerate session ID to prevent session fixation
        session_regenerate_id(true);
        
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['is_admin'] = $user['is_admin'];
        
        // Regenerate CSRF token
        if (function_exists('regenerateCSRFToken')) {
            regenerateCSRFToken();
        }
        
        // Process pending cart item if exists
        if (isset($_SESSION['pending_cart_item'])) {
            $pending = $_SESSION['pending_cart_item'];
            $user_id = $user['id'];
            $product_id = $pending['product_id'];
            $quantity = $pending['quantity'];
            $size = $pending['size'];
            
            // Check if item already in cart
            $check_query = "SELECT id, quantity FROM cart WHERE user_id = ? AND product_id = ? AND size <=> ?";
            $check_stmt = $conn->prepare($check_query);
            $check_stmt->bind_param("iis", $user_id, $product_id, $size);
            $check_stmt->execute();
            $check_result = $check_stmt->get_result();
            
            if ($check_result->num_rows > 0) {
                // Update existing cart item
                $cart_item = $check_result->fetch_assoc();
                $new_quantity = $cart_item['quantity'] + $quantity;
                $update_query = "UPDATE cart SET quantity = ? WHERE id = ?";
                $update_stmt = $conn->prepare($update_query);
                $update_stmt->bind_param("ii", $new_quantity, $cart_item['id']);
                $update_stmt->execute();
            } else {
                // Insert new cart item
                $insert_query = "INSERT INTO cart (user_id, product_id, quantity, size) VALUES (?, ?, ?, ?)";
                $insert_stmt = $conn->prepare($insert_query);
                $insert_stmt->bind_param("iiis", $user_id, $product_id, $quantity, $size);
                $insert_stmt->execute();
            }
            
            // Clear pending cart item
            unset($_SESSION['pending_cart_item']);
        }
        
        // Check for return URL from OAuth state
        $return_url = isset($_GET['state']) ? $_GET['state'] : null;
        
        // Decode and validate return URL
        if ($return_url) {
            $decoded_url = urldecode($return_url);
            if (strpos($decoded_url, '/') === 0 || strpos($decoded_url, 'cart.php') === 0 || strpos($decoded_url, 'product.php') === 0 || strpos($decoded_url, 'shop.php') === 0) {
                header('Location: ' . $decoded_url);
            } else {
                header('Location: index.php');
            }
        } else {
            header('Location: index.php');
        }
        exit();
    }
}

header('Location: login.php?error=google_failed');
exit();
?>
