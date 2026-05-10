<?php
ini_set('session.gc_maxlifetime', 3600);
$secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
session_set_cookie_params(3600, '/', '', $secure, true);
session_start();
include 'config.php';
include 'includes/csrf.php';
require_once 'includes/auth-functions.php';
require_once 'email-config.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Validate CSRF token
    requireValidCSRF();
    
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    if (empty($email) || empty($password)) {
        $error = 'Email and password are required';
    } else {
        // Check rate limit
        $user_ip = get_user_ip();
        $rate_limit = check_rate_limit($conn, $email, $user_ip);
        
        if ($rate_limit['blocked']) {
            $minutes = ceil($rate_limit['remaining_time'] / 60);
            $error = "Too many failed login attempts. Please try again in {$minutes} minute(s).";
        } else {
            $query = "SELECT id, name, email, password, is_admin, email_verified FROM users WHERE email = ?";
            $stmt = $conn->prepare($query);
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows === 1) {
                $user = $result->fetch_assoc();
                if (password_verify($password, $user['password'])) {
                    // Clear failed login attempts
                    clear_login_attempts($conn, $email, $user_ip);
                    
                    // Check if email is verified
                    if ($user['email_verified'] == 0) {
                        $otp = generate_and_store_otp($conn, $email);
                        if ($otp) {
                            send_lifecycle_email('otp_verification', ['name' => $user['name'], 'email' => $user['email']], ['otp' => $otp]);
                            header("Location: verify-otp.php?email=" . urlencode($email) . "&context=register");
                            exit();
                        }
                    }

                    // Check for Admin 2FA
                    if ($user['is_admin'] == 1) {
                        $otp = generate_and_store_otp($conn, $email);
                        if ($otp) {
                            $_SESSION['pending_admin_id'] = $user['id'];
                            send_lifecycle_email('otp_verification', ['name' => $user['name'], 'email' => $user['email']], ['otp' => $otp]);
                            header("Location: verify-otp.php?email=" . urlencode($email) . "&context=admin_login");
                            exit();
                        }
                    }

                    // Log successful login
                    Logger::security('Successful login', ['email' => $email, 'user_id' => $user['id']]);
                    
                    // Regenerate session ID to prevent session fixation
                    session_regenerate_id(true);
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_name'] = $user['name'];
                    $_SESSION['user_email'] = $user['email'];
                    $_SESSION['is_admin'] = $user['is_admin'];
                    
                    // Regenerate CSRF token after login
                    regenerateCSRFToken();
                    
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

                    // Check for return URL
                    $return_url = isset($_GET['return']) ? $_GET['return'] : null;
                    
                    if ($user['is_admin']) {
                        header("Location: admin/dashboard.php");
                    } elseif ($return_url) {
                        // Decode the URL and validate it's an internal path
                        $decoded_url = urldecode($return_url);
                        // Security: Only allow internal URLs starting with / or relative paths
                        if (strpos($decoded_url, '/') === 0 || strpos($decoded_url, 'product.php') === 0 || strpos($decoded_url, 'shop.php') === 0 || strpos($decoded_url, 'cart.php') === 0) {
                            header("Location: " . $decoded_url);
                        } else {
                            header("Location: index.php");
                        }
                    } else {
                        header("Location: index.php");
                    }
                    exit();
                } else {
                    // Record failed login attempt
                    record_failed_login($conn, $email, $user_ip);
                    Logger::security('Failed login - invalid password', ['email' => $email]);
                    $error = 'Invalid password';
                }
            } else {
                // Record failed login attempt
                record_failed_login($conn, $email, $user_ip);
                Logger::security('Failed login - email not found', ['email' => $email]);
                $error = 'Email not found';
            }
        }
    }
}

// Check for URL errors
if (isset($_GET['error'])) {
    if ($_GET['error'] == 'admin_google_blocked') {
        $error = 'Administrators must use traditional email/password login with OTP verification.';
    } elseif ($_GET['error'] == 'resend_failed') {
        $error = 'Failed to resend code. Please try logging in again.';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?php echo BRAND_NAME; ?></title>
    <link rel="stylesheet" href="styles.css?v=<?php echo time(); ?>">

    <style>
        .rd-auth-card p {
            font-size: 14px;
            color: var(--rd-text-muted);
            text-align: center;
            margin-bottom: var(--rd-space-8);
            letter-spacing: 0.5px;
        }
        
        .rd-auth-divider {
            display: flex;
            align-items: center;
            margin: var(--rd-space-8) 0;
            opacity: 0.5;
        }
        
        .rd-auth-divider::before,
        .rd-auth-divider::after {
            content: '';
            flex: 1;
            border-bottom: 1px solid var(--rd-border);
        }
        
        .rd-auth-divider span {
            padding: 0 var(--rd-space-4);
            color: var(--rd-text-muted);
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .rd-google-btn {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: var(--rd-space-3);
            width: 100%;
            padding: var(--rd-space-4);
            background: transparent;
            border: 1px solid var(--rd-border);
            font-family: var(--rd-font);
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: var(--rd-text);
            text-decoration: none;
            transition: all var(--rd-transition);
        }
        
        .rd-google-btn:hover {
            border-color: var(--rd-primary);
            background: var(--rd-bg-gray);
        }
        
        .rd-google-btn img {
            width: 16px;
            height: 16px;
        }
        
        .rd-auth-footer {
            margin-top: var(--rd-space-10);
            text-align: center;
            font-size: 13px;
        }
        
        .rd-auth-footer a {
            color: var(--rd-primary);
            text-decoration: none;
            border-bottom: 1px solid transparent;
            transition: border-color 0.2s;
        }
        
        .rd-auth-footer a:hover {
            border-bottom-color: var(--rd-primary);
        }
        
        .rd-auth-footer p {
            margin-top: var(--rd-space-4);
            color: var(--rd-text-muted);
        }

        /* Password Toggle Styles */
        .rd-password-wrapper {
            position: relative;
            display: flex;
            align-items: center;
        }

        .rd-password-toggle {
            position: absolute;
            right: 10px;
            background: none;
            border: none;
            padding: 8px;
            cursor: pointer;
            color: var(--rd-text-muted);
            display: flex;
            align-items: center;
            justify-content: center;
            transition: color 0.2s;
            z-index: 10;
        }

        .rd-password-toggle:hover {
            color: var(--rd-primary);
        }

        .rd-password-toggle svg {
            width: 18px;
            height: 18px;
            stroke-width: 1.5;
        }
    </style>
</head>
<body class="rd-page">
    <?php include 'includes/header.php'; ?>
    
    <div class="rd-auth-container">
        <div class="rd-auth-card">
            <h2>Log in</h2>
            <p>Welcome back</p>
            
            <?php if ($error): ?>
                <div class="rd-alert rd-alert-error" style="border-radius: 0; border: none; background: #fff5f5; color: #d93025; padding: 12px; margin-bottom: 30px; font-size: 13px; text-align: center;">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            
            <form method="POST">
                <?php echo getCSRFField(); ?>
                
                <div class="rd-form-group">
                    <label for="email" class="rd-label-caps">Email</label>
                    <input 
                        type="email" 
                        id="email" 
                        name="email" 
                        class="rd-input-underline" 
                        placeholder="you@example.com"
                        required
                        autofocus
                        style="width: 100%; font-size: 15px;"
                    >
                </div>
                
                <div class="rd-form-group" style="margin-top: 30px;">
                    <label for="password" class="rd-label-caps">Password</label>
                    <div class="rd-password-wrapper">
                        <input 
                            type="password" 
                            id="password" 
                            name="password" 
                            class="rd-input-underline" 
                            placeholder="Enter your password"
                            required
                            style="width: 100%; font-size: 15px; padding-right: 40px;"
                        >
                        <button type="button" class="rd-password-toggle" id="togglePassword">
                            <svg class="eye-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0z"/><circle cx="12" cy="12" r="3"/></svg>
                            <svg class="eye-off-icon" style="display: none;" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.52 13.52 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/><line x1="2" y1="2" x2="22" y2="22"/></svg>
                        </button>
                    </div>
                </div>
                
                <button type="submit" class="rd-btn-premium" style="width: 100%; margin-top: 40px; border: none; cursor: pointer;">
                    Log in
                </button>
            </form>
            
            <div class="rd-auth-divider">
                <span>or</span>
            </div>
            
            <a href="google-login.php<?php echo isset($_GET['return']) ? '?return=' . urlencode($_GET['return']) : ''; ?>" class="rd-google-btn">
                <img src="https://www.gstatic.com/firebasejs/ui/2.0.0/images/auth/google.svg" alt="Google">
                Continue with Google
            </a>
            
            <div class="rd-auth-footer">
                <a href="forgot-password.php">Forgot password?</a>
                <p>Don't have an account? <a href="register.php">Sign up</a></p>
            </div>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
    <?php include 'includes/cart-popup-script.php'; ?>

    <script>
        function setupPasswordToggle(toggleId, inputId) {
            const toggle = document.querySelector(toggleId);
            const input = document.querySelector(inputId);
            const eyeIcon = toggle.querySelector('.eye-icon');
            const eyeOffIcon = toggle.querySelector('.eye-off-icon');

            toggle.addEventListener('click', function () {
                const type = input.getAttribute('type') === 'password' ? 'text' : 'password';
                input.setAttribute('type', type);
                
                if (type === 'password') {
                    eyeIcon.style.display = 'block';
                    eyeOffIcon.style.display = 'none';
                } else {
                    eyeIcon.style.display = 'none';
                    eyeOffIcon.style.display = 'block';
                }
            });
        }

        setupPasswordToggle('#togglePassword', '#password');
    </script>
</body>
</html>
