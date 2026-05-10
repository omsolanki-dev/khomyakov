<?php
session_start();
require_once 'config.php';
require_once 'includes/csrf.php';
require_once 'includes/auth-functions.php';
require_once 'email-config.php';

$error = '';
$success = '';

// Get context and email from URL or Session
$email = $_GET['email'] ?? ($_SESSION['otp_email'] ?? '');
$context = $_GET['context'] ?? ($_SESSION['otp_context'] ?? 'register');

if (empty($email)) {
    header("Location: login.php");
    exit();
}

// Store in session if not there
$_SESSION['otp_email'] = $email;
$_SESSION['otp_context'] = $context;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    requireValidCSRF();
    
    // Combine digits from input
    $otp_code = '';
    if (isset($_POST['otp']) && is_array($_POST['otp'])) {
        $otp_code = implode('', $_POST['otp']);
    }

    if (strlen($otp_code) !== 6) {
        $error = 'Please enter the full 6-digit code';
    } else {
        if (verify_otp_code($conn, $email, $otp_code)) {
            // OTP is valid
            if ($context === 'register') {
                // Verify account
                $update_query = "UPDATE users SET email_verified = 1 WHERE email = ?";
                $update_stmt = $conn->prepare($update_query);
                $update_stmt->bind_param("s", $email);
                $update_stmt->execute();

                // Auto-login as requested
                $user = get_user_by_email($conn, $email);
                session_regenerate_id(true);
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['is_admin'] = $user['is_admin'];
                
                unset($_SESSION['otp_email']);
                unset($_SESSION['otp_context']);
                
                if ($_SESSION['is_admin'] == 1) {
                    header("Location: admin/dashboard.php");
                } else {
                    header("Location: index.php?verified=1");
                }
                exit();
            } elseif ($context === 'admin_login') {
                // Verify admin session
                if (isset($_SESSION['pending_admin_id'])) {
                    $user = get_user_by_email($conn, $email);
                    if ($user && $user['id'] == $_SESSION['pending_admin_id']) {
                        session_regenerate_id(true);
                        $_SESSION['user_id'] = $user['id'];
                        $_SESSION['user_name'] = $user['name'];
                        $_SESSION['user_email'] = $user['email'];
                        $_SESSION['is_admin'] = 1;
                        
                        unset($_SESSION['pending_admin_id']);
                        unset($_SESSION['otp_email']);
                        unset($_SESSION['otp_context']);
                        
                        header("Location: admin/dashboard.php");
                        exit();
                    }
                }
                $error = "Authentication failed. Please try logging in again.";
            }
        } else {
            $error = "Invalid or expired verification code.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Code - <?php echo BRAND_NAME; ?></title>
    <link rel="stylesheet" href="styles.css?v=<?php echo time(); ?>">
    <style>
        .rd-otp-inputs {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin: 40px 0;
        }
        
        .rd-otp-input {
            width: 45px;
            height: 55px;
            text-align: center;
            font-size: 24px;
            font-family: 'Cormorant Garamond', serif;
            border: none;
            border-bottom: 2px solid var(--rd-border);
            background: transparent;
            transition: border-color 0.3s;
        }
        
        .rd-otp-input:focus {
            outline: none;
            border-bottom-color: var(--rd-primary);
        }
        
        .rd-otp-input::-webkit-outer-spin-button,
        .rd-otp-input::-webkit-inner-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }
        
        .rd-auth-card p {
            font-size: 14px;
            color: var(--rd-text-muted);
            text-align: center;
            margin-bottom: var(--rd-space-8);
            letter-spacing: 0.5px;
            line-height: 1.6;
        }
        
        .rd-resend-container {
            margin-top: 30px;
            text-align: center;
            font-size: 13px;
        }
        
        .rd-resend-link {
            color: var(--rd-primary);
            text-decoration: none;
            cursor: pointer;
            border-bottom: 1px solid transparent;
            transition: border-color 0.2s;
        }
        
        .rd-resend-link:hover {
            border-bottom-color: var(--rd-primary);
        }
        
        .rd-resend-link.disabled {
            color: #ccc;
            cursor: not-allowed;
            pointer-events: none;
        }
    </style>
</head>
<body class="rd-page">
    <?php include 'includes/header.php'; ?>
    
    <div class="rd-auth-container" style="padding: 100px 20px;">
        <div class="rd-auth-card">
            <h2>Verification</h2>
            <p>We've sent a 6-digit code to <br><strong><?php echo htmlspecialchars($email); ?></strong></p>
            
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
            
            <form method="POST" id="otpForm">
                <?php echo getCSRFField(); ?>
                
                <div class="rd-otp-inputs">
                    <input type="number" name="otp[]" class="rd-otp-input" maxlength="1" pattern="\d*" inputmode="numeric" required autofocus>
                    <input type="number" name="otp[]" class="rd-otp-input" maxlength="1" pattern="\d*" inputmode="numeric" required>
                    <input type="number" name="otp[]" class="rd-otp-input" maxlength="1" pattern="\d*" inputmode="numeric" required>
                    <input type="number" name="otp[]" class="rd-otp-input" maxlength="1" pattern="\d*" inputmode="numeric" required>
                    <input type="number" name="otp[]" class="rd-otp-input" maxlength="1" pattern="\d*" inputmode="numeric" required>
                    <input type="number" name="otp[]" class="rd-otp-input" maxlength="1" pattern="\d*" inputmode="numeric" required>
                </div>
                
                <button type="submit" class="rd-btn-premium" style="width: 100%; border: none; cursor: pointer;">
                    Verify Account
                </button>
            </form>
            
            <div class="rd-resend-container">
                <p id="timerContainer">Resend code in <span id="timer">60</span>s</p>
                <a id="resendLink" class="rd-resend-link disabled" onclick="resendOTP()">Resend Code</a>
            </div>
            
            <div style="margin-top: 40px; text-align: center;">
                <a href="login.php" style="font-size: 13px; color: var(--rd-text-muted); text-decoration: none;">← Back to login</a>
            </div>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
    
    <script>
        // Handle OTP Input focusing
        const inputs = document.querySelectorAll('.rd-otp-input');
        
        inputs.forEach((input, index) => {
            input.addEventListener('input', (e) => {
                if (e.target.value.length > 0) {
                    if (index < inputs.length - 1) {
                        inputs[index + 1].focus();
                    }
                }
            });
            
            input.addEventListener('keydown', (e) => {
                if (e.key === 'Backspace' && e.target.value.length === 0) {
                    if (index > 0) {
                        inputs[index - 1].focus();
                    }
                }
            });
            
            // Allow pasting full code
            input.addEventListener('paste', (e) => {
                const pasteData = e.clipboardData.getData('text').slice(0, 6);
                if (/^\d+$/.test(pasteData)) {
                    pasteData.split('').forEach((char, i) => {
                        if (inputs[i]) inputs[i].value = char;
                    });
                    inputs[Math.min(pasteData.length, 5)].focus();
                }
                e.preventDefault();
            });
        });

        // Timer for Resend
        let secondsLeft = 60;
        const timerSpan = document.getElementById('timer');
        const timerContainer = document.getElementById('timerContainer');
        const resendLink = document.getElementById('resendLink');

        const countdown = setInterval(() => {
            secondsLeft--;
            timerSpan.textContent = secondsLeft;
            
            if (secondsLeft <= 0) {
                clearInterval(countdown);
                timerContainer.style.display = 'none';
                resendLink.classList.remove('disabled');
            }
        }, 1000);

        function resendOTP() {
            window.location.href = 'resend-otp.php?email=<?php echo urlencode($email); ?>&context=<?php echo urlencode($context); ?>';
        }
    </script>
</body>
</html>
