<?php
require_once __DIR__ . '/config.php';

// PHPMailer classes (library should be in PHPMailer/ at project root)
require_once __DIR__ . '/PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/PHPMailer/src/SMTP.php';
require_once __DIR__ . '/PHPMailer/src/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

function build_email_template($subject, $contentHtml, $token = '') {
    $brand   = BRAND_NAME;
    $year    = date('Y');
    $baseUrl = defined('BASE_URL') ? BASE_URL : '';

    $safeSubject = htmlspecialchars($subject, ENT_QUOTES, 'UTF-8');
    $safeBrand   = strtoupper(htmlspecialchars($brand, ENT_QUOTES, 'UTF-8'));
    $safeBaseUrl = htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8');

    $template = <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    
    <style>
        body { margin: 0; padding: 0; background-color: #fcfcfc; -webkit-text-size-adjust: 100%; -ms-text-size-adjust: 100%; }
        table { border-spacing: 0; mso-table-lspace: 0pt; mso-table-rspace: 0pt; }
        img { border: 0; outline: none; text-decoration: none; -ms-interpolation-mode: bicubic; }
        .wrapper { width: 100%; table-layout: fixed; background-color: #fcfcfc; padding-bottom: 40px; }
        .main-table { width: 100%; max-width: 600px; margin: 0 auto; background-color: #ffffff; border: 1px solid #f0f0f0; }
        .content-padding { padding: 40px 50px; }
        .brand-header { padding: 30px 0; text-align: center; border-bottom: 1px solid #f9f9f9; }
        .brand-name { font-family: 'Cormorant Garamond', serif; font-size: 18px; letter-spacing: 6px; text-transform: lowercase; color: #1a1a1a; font-weight: 300; }
        .email-title { font-family: 'Cormorant Garamond', serif; font-size: 28px; color: #1a1a1a; margin-bottom: 25px; font-weight: 400; line-height: 1.2; }
        .email-text { font-family: 'Cormorant Garamond', serif; font-size: 16px; line-height: 1.8; color: #444; margin-bottom: 20px; }
        .cta-button { display: inline-block; padding: 15px 40px; background-color: #ffffff; color: #1a1a1a; text-decoration: none; border: 1px solid #1a1a1a; font-family: 'Cormorant Garamond', serif; font-size: 12px; font-weight: 600; letter-spacing: 2px; text-transform: uppercase; transition: all 0.3s; }
        .order-table { width: 100%; margin: 30px 0; border-collapse: collapse; }
        .order-table th { text-align: left; padding: 12px 0; font-family: 'Cormorant Garamond', serif; font-size: 11px; text-transform: uppercase; letter-spacing: 1px; color: #999; border-bottom: 1px solid #eee; }
        .order-table td { padding: 15px 0; font-family: 'Cormorant Garamond', serif; font-size: 15px; color: #1a1a1a; border-bottom: 1px solid #f9f9f9; }
        .footer { text-align: center; padding: 40px 20px; }
        .footer-text { font-family: 'Cormorant Garamond', serif; font-size: 10px; color: #aaa; letter-spacing: 1px; text-transform: uppercase; line-height: 2; }
        .footer-links a { color: #1a1a1a; text-decoration: none; border-bottom: 1px solid #ccc; padding-bottom: 2px; }
    </style>
</head>
<body>
    <div class="wrapper">
        <table class="main-table" role="presentation">
            <tr>
                <td class="brand-header">
                    <div class="brand-name">{$safeBrand}</div>
                </td>
            </tr>
            <tr>
                <td class="content-padding">
                    <h1 class="email-title">{$safeSubject}</h1>
                    <div class="email-text">
                        {$contentHtml}
                    </div>
                </td>
            </tr>
            <tr>
                <td class="footer">
                    <p class="footer-text">
                        &copy; {$year} {$safeBrand} ONLINE<br>
                        <span class="footer-links">
                            <a href="{$safeBaseUrl}shop.php">SHOP</a> &nbsp; 
                            <a href="{$safeBaseUrl}account.php">MY ACCOUNT</a> &nbsp; 
                            <a href="{$safeBaseUrl}contact.php">HELP</a>
                        </span>
                    </p>
                    <p class="footer-text" style="margin-top: 20px; color: #ddd;">
                        No longer wish to receive these emails? <a href="{$safeBaseUrl}unsubscribe.php?token={$token}" style="color: #bbb; text-decoration: underline;">Unsubscribe</a>
                    </p>
                </td>
            </tr>
        </table>
    </div>
</body>
</html>
HTML;

    return $template;
}

function send_email($to, $subject, $html_body) {
    global $conn; // Access the database connection

    if (empty($to)) return false;
    
    // Instead of sending via PHPMailer synchronously, insert into queue
    if (isset($conn) && $conn instanceof mysqli) {
        $insert_query = "INSERT INTO email_queue (to_email, subject, html_body) VALUES (?, ?, ?)";
        $stmt = $conn->prepare($insert_query);
        if ($stmt) {
            $stmt->bind_param("sss", $to, $subject, $html_body);
            if ($stmt->execute()) {
                return true;
            }
        }
    }
    
    // Fallback or log if conn is not available
    $log  = '[' . date('Y-m-d H:i:s') . "] EMAIL QUEUE FAILED to $to: Database connection not available\n";
    @file_put_contents(__DIR__ . '/email-log.txt', $log, FILE_APPEND);
    return false;
}

function send_lifecycle_email($type, $user_data, $extra_data = []) {
    $to = $user_data['email'];
    $name = explode(' ', $user_data['name'])[0];
    $subject = '';
    $html = '';

    switch ($type) {
        case 'welcome':
            $subject = "Welcome to " . BRAND_NAME;
            $html = "<p>It's a pleasure to have you with us, {$name}.</p>
                     <p>Your account has been successfully created. Explore our latest collections and discover the philosophy behind each piece.</p>
                     <p style='margin-top: 40px;'><a href='" . BASE_URL . "shop.php' class='cta-button'>Start Exploring</a></p>";
            break;

        case 'order_placed':
            $order_no = str_pad($extra_data['order_id'], 6, '0', STR_PAD_LEFT);
            $subject = "Order Confirming: #{$order_no}";
            $items_html = "<table class='order-table'><tr><th>Item</th><th>Qty</th><th>Price</th></tr>";
            foreach ($extra_data['items'] as $item) {
                $items_html .= "<tr><td>{$item['name']}</td><td>{$item['quantity']}</td><td>₹" . number_format($item['price'], 0) . "</td></tr>";
            }
            $items_html .= "</table>";
            
            $html = "<p>Thank you for your inquiry, {$name}.</p>
                     <p>Your order #{$order_no} has been received and is currently being processed by our production team.</p>
                     {$items_html}
                     <div style='margin-top: 20px; border-top: 1px solid #1a1a1a; padding-top: 20px;'>
                        <p style='margin: 5px 0;'>Shipping: ₹149</p>
                        <p style='margin: 5px 0; font-size: 13px; color: #666;'>Taxes: Inclusive</p>
                        <p style='margin: 15px 0 0; font-size: 18px;'><strong>Total Amount: ₹" . number_format($extra_data['total'], 0) . "</strong></p>
                     </div>
                     <p style='margin-top: 40px;'><a href='" . BASE_URL . "account.php' class='cta-button'>View Order Status</a></p>";
            break;

        case 'shipped':
            $order_no = str_pad($extra_data['order_id'], 6, '0', STR_PAD_LEFT);
            $subject = "Your pieces have been dispatched";
            $html = "<p>Great news, {$name}.</p>
                     <p>Your order #{$order_no} has been carefully packaged and is now on its way to you.</p>
                     <p>You can track your shipment through the link below or in your personal account.</p>
                     <p style='margin-top: 40px;'><a href='" . BASE_URL . "account.php' class='cta-button'>Track Shipment</a></p>";
            break;

        case 'delivered':
            $order_no = str_pad($extra_data['order_id'], 6, '0', STR_PAD_LEFT);
            $subject = "Delivered: #{$order_no}";
            $html = "<p>Hello {$name},</p>
                     <p>Our records indicate that your order #{$order_no} has been successfully delivered.</p>
                     <p>We hope the pieces exceed your expectations. We'd love to hear your thoughts on the quality and fit.</p>
                     <p style='margin-top: 40px;'><a href='" . BASE_URL . "shop.php' class='cta-button'>Leave a Review</a></p>";
            break;
            
        case 'otp_verification':
            $otp = $extra_data['otp'];
            $subject = "Your Verification Code";
            $html = "<p>Hello {$name},</p>
                     <p>Your one-time verification code is:</p>
                     <div style='text-align: center; padding: 30px 0;'>
                        <span style=\"font-family: 'Cormorant Garamond', sans-serif; font-size: 32px; letter-spacing: 10px; font-weight: 600; color: #1a1a1a; border: 1px solid #eee; padding: 15px 30px; background: #fafafa;\">{$otp}</span>
                     </div>
                     <p style='text-align: center; color: #666; font-size: 14px;'>This code will expire in 10 minutes. Please do not share this code with anyone.</p>
                     <p style='margin-top: 40px;'>If you didn't request this code, please ignore this email or contact our support team.</p>";
            break;
    }

    return send_email($to, $subject, $html);
}
