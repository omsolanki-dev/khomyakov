<?php
ini_set('session.gc_maxlifetime', 3600);
$secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
session_set_cookie_params(3600, '/', '', $secure, true);
session_start();
include 'config.php';

$create_table = "CREATE TABLE IF NOT EXISTS password_resets (
    id INT PRIMARY KEY AUTO_INCREMENT,
    email VARCHAR(255) NOT NULL,
    token VARCHAR(255) NOT NULL,
    expires_at DATETIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX (email),
    INDEX (token)
)";
$conn->query($create_table);

$error = '';
$success = '';
$reset_link = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email'] ?? '');

    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address';
    } else {
        $user_query = "SELECT id FROM users WHERE email = ?";
        $user_stmt = $conn->prepare($user_query);
        $user_stmt->bind_param('s', $email);
        $user_stmt->execute();
        $user_result = $user_stmt->get_result();

        if ($user_result->num_rows > 0) {
            try {
                $token = bin2hex(random_bytes(32));
            } catch (Exception $e) {
                $error = 'Unable to generate reset token. Please try again later.';
            }

            if ($error === '') {
                $expires_at = date('Y-m-d H:i:s', time() + 3600);

                $delete_query = "DELETE FROM password_resets WHERE email = ?";
                $delete_stmt = $conn->prepare($delete_query);
                $delete_stmt->bind_param('s', $email);
                $delete_stmt->execute();

                $insert_query = "INSERT INTO password_resets (email, token, expires_at) VALUES (?, ?, ?)";
                $insert_stmt = $conn->prepare($insert_query);
                $insert_stmt->bind_param('sss', $email, $token, $expires_at);
                $insert_stmt->execute();

                $reset_link = BASE_URL . 'reset-password.php?token=' . urlencode($token);
            }
        }

        if ($error === '') {
            $success = 'If an account with that email exists, a password reset link has been generated.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - <?php echo BRAND_NAME; ?></title>
    <link rel="stylesheet" href="styles.css?v=<?php echo time(); ?>">

    <style>
        .rd-auth-card p {
            font-size: 14px;
            color: var(--rd-text-muted);
            text-align: center;
            margin-bottom: var(--rd-space-8);
            letter-spacing: 0.5px;
            line-height: 1.6;
        }
        
        .rd-reset-link-box {
            margin-top: var(--rd-space-8);
            padding: var(--rd-space-4);
            background: #f8f9fa;
            border-radius: 0;
            border: 1px dashed var(--rd-border);
            text-align: center;
        }
        
        .rd-reset-link-box p {
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: var(--rd-space-2);
        }
        
        .rd-reset-link-box a {
            font-size: 13px;
            color: var(--rd-primary);
            word-break: break-all;
            text-decoration: underline;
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
    </style>
</head>
    <?php include 'includes/header.php'; ?>
    
    <div class="rd-auth-container">
        <div class="rd-auth-card">
            <h2>Forgot Password?</h2>
            <p>Enter your email address and we'll send you a link to reset your password.</p>
            
            <?php if ($error): ?>
                <div class="rd-alert rd-alert-error" style="border-radius: 0; border: none; background: #fff5f5; color: #d93025; padding: 12px; margin-bottom: 30px; font-size: 13px; text-align: center;">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="rd-alert rd-alert-success" style="border-radius: 0; border: none; background: #f0fdf4; color: #1e8e3e; padding: 12px; margin-bottom: 30px; font-size: 13px; text-align: center;">
                    <?php echo htmlspecialchars($success); ?>
                </div>
                <?php if ($reset_link): ?>
                    <div class="rd-reset-link-box">
                        <p><strong>Testing link:</strong></p>
                        <a href="<?php echo htmlspecialchars($reset_link); ?>"><?php echo htmlspecialchars($reset_link); ?></a>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
            
            <form method="POST">
                <div class="rd-form-group">
                    <label for="email" class="rd-label-caps">Email address</label>
                    <input 
                        type="email" 
                        id="email" 
                        name="email" 
                        class="rd-input-underline" 
                        placeholder="you@example.com"
                        required
                        autofocus
                        value="<?php echo isset($email) ? htmlspecialchars($email) : ''; ?>"
                        style="width: 100%; font-size: 15px;"
                    >
                </div>
                
                <button type="submit" class="rd-btn-premium" style="width: 100%; margin-top: 40px; border: none; cursor: pointer;">
                    Send Reset Link
                </button>
            </form>
            
            <div class="rd-auth-footer">
                <a href="login.php">← Back to login</a>
            </div>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
</html>
