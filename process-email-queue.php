<?php
// process-email-queue.php
// This script is called asynchronously to process the email queue.
// It will process a small batch of emails to prevent timing out.

// Prevent caching
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Content-Type: application/json");

// Ignore user abort and set time limit so it doesn't fail if browser disconnects
ignore_user_abort(true);
set_time_limit(60);

// Flush early response to client (if using PHP-FPM, this helps close the connection early)
if (function_exists('fastcgi_finish_request')) {
    echo json_encode(["status" => "processing"]);
    fastcgi_finish_request();
} else {
    // For Apache/mod_php, we can attempt to close the connection early
    ob_start();
    echo json_encode(["status" => "processing"]);
    header('Connection: close');
    header('Content-Length: ' . ob_get_length());
    ob_end_flush();
    @ob_flush();
    flush();
}

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/PHPMailer/src/SMTP.php';
require_once __DIR__ . '/PHPMailer/src/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Build email template function (duplicated from email-config.php or we could require email-config.php, 
// but since email-config.php has send_email which we changed, we just need the template builder)
// To avoid redefining functions, let's just require email-config.php
require_once __DIR__ . '/email-config.php';

// Process up to 5 emails per run
$limit = 5;

// Fetch pending emails
$query = "SELECT id, to_email, subject, html_body, attempts FROM email_queue WHERE status = 'pending' ORDER BY id ASC LIMIT ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $limit);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    exit(); // Nothing to process
}

// Setup PHPMailer instance (reusable)
$mail = new PHPMailer(true);
try {
    $mail->isSMTP();
    $mail->Host       = $_ENV['SMTP_HOST'];
    $mail->SMTPAuth   = true;
    $mail->Username   = $_ENV['SMTP_USER'];
    $mail->Password   = $_ENV['SMTP_PASS'];
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = (int)$_ENV['SMTP_PORT'];
    $mail->setFrom($_ENV['SMTP_FROM_EMAIL'], $_ENV['SMTP_FROM_NAME']);
    $mail->isHTML(true);
    
    // We want to keep the SMTP connection alive for the batch if possible
    $mail->SMTPKeepAlive = true; 
} catch (Exception $e) {
    $log = '[' . date('Y-m-d H:i:s') . "] EMAIL QUEUE: Failed to setup PHPMailer: " . $e->getMessage() . "\n";
    @file_put_contents(__DIR__ . '/email-log.txt', $log, FILE_APPEND);
    exit();
}

while ($row = $result->fetch_assoc()) {
    $id = $row['id'];
    $to = $row['to_email'];
    $subject = $row['subject'];
    $html_body = $row['html_body'];
    $attempts = $row['attempts'] + 1;
    
    $status = 'failed';
    
    try {
        $mail->clearAddresses();
        $mail->addAddress($to);
        
        $token = base64_encode($to);
        $final_body = build_email_template($subject, $html_body, $token);
        
        $mail->Subject = $subject;
        $mail->Body    = $final_body;
        $mail->AltBody = strip_tags($html_body);

        if ($mail->send()) {
            $status = 'sent';
        }
    } catch (Exception $e) {
        $log = '[' . date('Y-m-d H:i:s') . "] EMAIL QUEUE FAILED to $to: " . $mail->ErrorInfo . "\n";
        @file_put_contents(__DIR__ . '/email-log.txt', $log, FILE_APPEND);
        
        // If it fails but we haven't tried 3 times, keep it pending
        if ($attempts < 3) {
            $status = 'pending';
        }
    }
    
    // Update queue record
    $update_query = "UPDATE email_queue SET status = ?, attempts = ? WHERE id = ?";
    $update_stmt = $conn->prepare($update_query);
    $update_stmt->bind_param("sii", $status, $attempts, $id);
    $update_stmt->execute();
}

// Close SMTP connection
$mail->smtpClose();
?>
