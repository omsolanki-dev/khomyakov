<?php
// unsubscribe.php - Securely handle newsletter unsubscriptions
include 'config.php';

$message = '';
$status_type = 'info';

if (isset($_GET['token'])) {
    $email = base64_decode($_GET['token']);
    
    if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
        // Update subscriber status
        $update_query = "UPDATE newsletter_subscribers SET status = 'unsubscribed' WHERE email = ?";
        $stmt = $conn->prepare($update_query);
        $stmt->bind_param("s", $email);
        
        if ($stmt->execute()) {
            if ($stmt->affected_rows > 0) {
                $message = "You have been successfully unsubscribed from our newsletter.";
                $status_type = 'success';
            } else {
                $message = "Your email was not found in our active subscriber list.";
                $status_type = 'error';
            }
        } else {
            $message = "An error occurred while processing your request. Please try again later.";
            $status_type = 'error';
        }
    } else {
        $message = "Invalid unsubscribe link.";
        $status_type = 'error';
    }
} else {
    header("Location: index.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Unsubscribe - <?php echo BRAND_NAME; ?></title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #fcfcfc; display: flex; align-items: center; justify-content: center; min-height: 100vh; margin: 0; }
        .card { background: white; padding: 40px; border-radius: 2px; border: 1px solid #eee; max-width: 400px; width: 90%; text-align: center; }
        .brand { font-size: 18px; letter-spacing: 4px; text-transform: lowercase; margin-bottom: 30px; display: block; text-decoration: none; color: #002e7a; }
        .message { font-size: 15px; line-height: 1.6; color: #002e7a; margin-bottom: 30px; }
        .btn { display: inline-block; padding: 12px 30px; background: #1a1a1a; color: white; text-decoration: none; font-size: 12px; letter-spacing: 2px; text-transform: uppercase; font-weight: 600; transition: opacity 0.2s; }
        .btn:hover { opacity: 0.9; }
        .error { color: #c62828; }
        .success { color: #2e7d32; }
    </style>
</head>
<body>
    <div class="card">
        <a href="index.php" class="brand"><?php echo BRAND_NAME; ?></a>
        <div class="message <?php echo $status_type; ?>">
            <?php echo $message; ?>
        </div>
        <a href="index.php" class="btn">Return to Store</a>
    </div>
</body>
</html>
