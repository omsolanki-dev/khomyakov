<?php
ini_set('session.gc_maxlifetime', 3600);
$secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
session_set_cookie_params(3600, '/', '', $secure, true);
session_start();
include 'config.php';
include 'includes/csrf.php';
include_once 'email-config.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Validate CSRF token
    requireValidCSRF();
    
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // Validation
    if (empty($name) || empty($email) || empty($password)) {
        $error = 'All fields are required';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email format';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters';
    } else {
        // Check if email already exists
        $check_query = "SELECT id FROM users WHERE email = ?";
        $check_stmt = $conn->prepare($check_query);
        $check_stmt->bind_param("s", $email);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();

        if ($check_result->num_rows > 0) {
            $error = 'Email already registered';
        } else {
            $hashed_password = password_hash($password, PASSWORD_BCRYPT);

            $insert_query = "INSERT INTO users (name, email, password, created_at) VALUES (?, ?, ?, NOW())";
            $insert_stmt = $conn->prepare($insert_query);
            $insert_stmt->bind_param("sss", $name, $email, $hashed_password);

            if ($insert_stmt->execute()) {
                // Generate and send OTP for email verification
                require_once 'includes/auth-functions.php';
                $otp = generate_and_store_otp($conn, $email);
                
                if ($otp) {
                    $user_data = ['name' => $name, 'email' => $email];
                    send_lifecycle_email('otp_verification', $user_data, ['otp' => $otp]);
                    
                    $success = 'Account created! Please verify your email with the code sent to you.';
                    header("refresh:2;url=verify-otp.php?email=" . urlencode($email) . "&context=register");
                } else {
                    // This shouldn't happen but good to handle
                    $success = 'Registration successful! Please log in.';
                    header("refresh:2;url=login.php");
                }
            } else {
                $error = 'Registration failed. Please try again.';
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Account - <?php echo BRAND_NAME; ?></title>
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
    
    <div class="rd-auth-container" style="padding: 60px 20px;">
        <div class="rd-auth-card">
            <h2>Create account</h2>
            <p>Join our collection</p>
            
            <?php if ($error): ?>
                <div class="rd-alert rd-alert-error" style="border-radius: 0; border: none; background: #fff5f5; color: #d93025; padding: 12px; margin-bottom: 30px; font-size: 13px; text-align: center;">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="rd-alert rd-alert-success" style="border-radius: 0; border: none; background: #f0fdf4; color: #1e8e3e; padding: 12px; margin-bottom: 30px; font-size: 13px; text-align: center;">
                    <?php echo htmlspecialchars($success); ?>
                </div>
            <?php endif; ?>
            
            <form method="POST">
                <?php echo getCSRFField(); ?>
                
                <div class="rd-form-group">
                    <label for="name" class="rd-label-caps">Full name</label>
                    <input 
                        type="text" 
                        id="name" 
                        name="name" 
                        class="rd-input-underline" 
                        placeholder="John Doe"
                        required
                        autofocus
                        style="width: 100%; font-size: 15px;"
                    >
                </div>
                
                <div class="rd-form-group" style="margin-top: 30px;">
                    <label for="email" class="rd-label-caps">Email</label>
                    <input 
                        type="email" 
                        id="email" 
                        name="email" 
                        class="rd-input-underline" 
                        placeholder="you@example.com"
                        required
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
                            placeholder="At least 6 characters"
                            required
                            style="width: 100%; font-size: 15px; padding-right: 40px;"
                        >
                        <button type="button" class="rd-password-toggle" id="togglePassword">
                            <svg class="eye-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0z"/><circle cx="12" cy="12" r="3"/></svg>
                            <svg class="eye-off-icon" style="display: none;" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.52 13.52 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/><line x1="2" y1="2" x2="22" y2="22"/></svg>
                        </button>
                    </div>
                </div>
                
                <div class="rd-form-group" style="margin-top: 30px;">
                    <label for="confirm_password" class="rd-label-caps">Confirm password</label>
                    <div class="rd-password-wrapper">
                        <input 
                            type="password" 
                            id="confirm_password" 
                            name="confirm_password" 
                            class="rd-input-underline" 
                            placeholder="Re-enter password"
                            required
                            style="width: 100%; font-size: 15px; padding-right: 40px;"
                        >
                        <button type="button" class="rd-password-toggle" id="toggleConfirmPassword">
                            <svg class="eye-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0z"/><circle cx="12" cy="12" r="3"/></svg>
                            <svg class="eye-off-icon" style="display: none;" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.52 13.52 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/><line x1="2" y1="2" x2="22" y2="22"/></svg>
                        </button>
                    </div>
                </div>
                
                <button type="submit" class="rd-btn-premium" style="width: 100%; margin-top: 40px; border: none; cursor: pointer;">
                    Create account
                </button>
            </form>
            
            <div class="rd-auth-divider">
                <span>or</span>
            </div>
            
            <a href="google-login.php" class="rd-google-btn">
                <img src="https://www.gstatic.com/firebasejs/ui/2.0.0/images/auth/google.svg" alt="Google">
                Continue with Google
            </a>
            
            <div class="rd-auth-footer">
                <p>Already have an account? <a href="login.php">Log in</a></p>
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
        setupPasswordToggle('#toggleConfirmPassword', '#confirm_password');
    </script>
</body>
</html>
