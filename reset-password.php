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
$reset_email = '';
$token = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = trim($_POST['token'] ?? '');
} else {
    $token = trim($_GET['token'] ?? '');
}

if ($token === '') {
    $error = 'Invalid or missing password reset token.';
} else {
    $select_query = "SELECT email, expires_at FROM password_resets WHERE token = ? LIMIT 1";
    $select_stmt = $conn->prepare($select_query);
    $select_stmt->bind_param('s', $token);
    $select_stmt->execute();
    $select_result = $select_stmt->get_result();

    if ($select_result->num_rows === 0) {
        $error = 'Invalid or expired password reset token.';
    } else {
        $row = $select_result->fetch_assoc();
        if (strtotime($row['expires_at']) < time()) {
            $error = 'Invalid or expired password reset token.';
        } else {
            $reset_email = $row['email'];
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $error === '' && $reset_email !== '') {
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match';
    } else {
        $hashed_password = password_hash($password, PASSWORD_BCRYPT);

        $update_query = "UPDATE users SET password = ? WHERE email = ?";
        $update_stmt = $conn->prepare($update_query);
        $update_stmt->bind_param('ss', $hashed_password, $reset_email);
        $update_stmt->execute();

        $delete_query = "DELETE FROM password_resets WHERE email = ?";
        $delete_stmt = $conn->prepare($delete_query);
        $delete_stmt->bind_param('s', $reset_email);
        $delete_stmt->execute();

        $success = 'Your password has been reset successfully. Redirecting to login...';
        header('refresh:2;url=login.php');
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - <?php echo BRAND_NAME; ?></title>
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
        
        .rd-email-badge {
            display: block;
            padding: var(--rd-space-3);
            background: #f8f9fa;
            border: 1px solid var(--rd-border);
            font-size: 12px;
            color: var(--rd-text-muted);
            margin-bottom: var(--rd-space-8);
            text-align: center;
            letter-spacing: 0.5px;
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
            <h2>Reset Password</h2>
            <p>Enter your new password below</p>
            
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
            
            <?php if ($error === '' && $success === '' && $reset_email !== ''): ?>
                <div class="rd-email-badge">
                    Resetting password for: <strong><?php echo htmlspecialchars($reset_email); ?></strong>
                </div>
                
                <form method="POST">
                    <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
                    
                    <div class="rd-form-group">
                        <label for="password" class="rd-label-caps">New password</label>
                        <input 
                            type="password" 
                            id="password" 
                            name="password" 
                            class="rd-input-underline" 
                            placeholder="At least 6 characters"
                            required
                            autofocus
                            style="width: 100%; font-size: 15px;"
                        >
                    </div>
                    
                    <div class="rd-form-group" style="margin-top: 30px;">
                        <label for="confirm_password" class="rd-label-caps">Confirm new password</label>
                        <input 
                            type="password" 
                            id="confirm_password" 
                            name="confirm_password" 
                            class="rd-input-underline" 
                            placeholder="Re-enter your password"
                            required
                            style="width: 100%; font-size: 15px;"
                        >
                    </div>
                    
                    <button type="submit" class="rd-btn-premium" style="width: 100%; margin-top: 40px; border: none; cursor: pointer;">
                        Update Password
                    </button>
                </form>
            <?php endif; ?>
            
            <div class="rd-auth-footer">
                <a href="login.php">← Back to login</a>
            </div>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
</html>
