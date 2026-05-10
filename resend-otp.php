<?php
session_start();
require_once 'config.php';
require_once 'includes/auth-functions.php';
require_once 'email-config.php';

$email = $_GET['email'] ?? '';
$context = $_GET['context'] ?? 'register';

if (empty($email)) {
    header("Location: login.php");
    exit();
}

$user = get_user_by_email($conn, $email);

if ($user) {
    // Generate and send new OTP
    $otp = generate_and_store_otp($conn, $email);
    
    if ($otp) {
        $user_data = [
            'name' => $user['name'],
            'email' => $user['email']
        ];
        send_lifecycle_email('otp_verification', $user_data, ['otp' => $otp]);
        
        // Redirect back with success message
        header("Location: verify-otp.php?email=" . urlencode($email) . "&context=" . urlencode($context) . "&resent=1");
        exit();
    }
}

// If something goes wrong, redirect to login
header("Location: login.php?error=resend_failed");
exit();
?>
