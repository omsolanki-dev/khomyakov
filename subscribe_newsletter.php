<?php
// subscribe_newsletter.php - Handle newsletter subscription AJAX requests
header('Content-Type: application/json');
include 'config.php';

// Ensure table exists with all required columns
$create_table = "CREATE TABLE IF NOT EXISTS newsletter_subscribers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL DEFAULT '',
    email VARCHAR(255) UNIQUE NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";
$conn->query($create_table);

// Safe migration: add 'name' column if missing (MySQL 5.7+ compatible)
$col_check = $conn->query("SHOW COLUMNS FROM newsletter_subscribers LIKE 'name'");
if ($col_check && $col_check->num_rows === 0) {
    $conn->query("ALTER TABLE newsletter_subscribers ADD COLUMN name VARCHAR(255) NOT NULL DEFAULT '' AFTER id");
}

// Safe migration: add 'status' column if missing
$col_check2 = $conn->query("SHOW COLUMNS FROM newsletter_subscribers LIKE 'status'");
if ($col_check2 && $col_check2->num_rows === 0) {
    $conn->query("ALTER TABLE newsletter_subscribers ADD COLUMN status VARCHAR(20) NOT NULL DEFAULT 'active' AFTER email");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['email'])) {
    $email = filter_var(trim($_POST['email']), FILTER_SANITIZE_EMAIL);
    $name  = trim(strip_tags($_POST['name'] ?? ''));

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid email format.']);
        exit;
    }

    // Check if email already exists
    $check_query = "SELECT id FROM newsletter_subscribers WHERE email = ?";
    $stmt = $conn->prepare($check_query);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        echo json_encode(['status' => 'error', 'message' => 'This email is already subscribed.']);
        exit;
    }

    // Insert new subscriber
    $insert_query = "INSERT INTO newsletter_subscribers (name, email) VALUES (?, ?)";
    $stmt = $conn->prepare($insert_query);
    $stmt->bind_param("ss", $name, $email);

    if ($stmt->execute()) {
        echo json_encode(['status' => 'success', 'message' => 'Thank you for subscribing!']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Failed to subscribe. Please try again later.']);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request.']);
}
?>
