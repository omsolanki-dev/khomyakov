<?php
date_default_timezone_set('UTC');
// Security Headers
header("X-Frame-Options: SAMEORIGIN");
header("X-Content-Type-Options: nosniff");
header("Referrer-Policy: strict-origin-when-cross-origin");
header("X-XSS-Protection: 1; mode=block");

// Load environment variables
require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/includes/error-handler.php';
require_once __DIR__ . '/includes/logger.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/sanitize.php';
require_once __DIR__ . '/includes/session-security.php';
require_once __DIR__ . '/includes/seo-functions.php';

use Dotenv\Dotenv;

$dotenv = Dotenv::createImmutable(__DIR__);
$dotenv->load();

// Database Configuration
$servername = $_ENV['DB_HOST'];
$username = $_ENV['DB_USER'];
$password = $_ENV['DB_PASS'];
$dbname = $_ENV['DB_NAME'];

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    handle_db_error($conn);
}

// Set charset to UTF-8
$conn->set_charset("utf8mb4");

// Define base URL
if (!defined('BASE_URL')) {
    define('BASE_URL', $_ENV['BASE_URL']);
}
if (!defined('ADMIN_URL')) {
    define('ADMIN_URL', BASE_URL . 'admin/');
}
if (!defined('BRAND_NAME')) {
    define('BRAND_NAME', $_ENV['BRAND_NAME']);
}

// Session configuration - configure before session_start() is called
// This should be called before session_start() in each file

// Include stock management functions
require_once __DIR__ . '/includes/stock-functions.php';

// Create stock_history table if it doesn't exist
$create_stock_history = "CREATE TABLE IF NOT EXISTS stock_history (
    id INT PRIMARY KEY AUTO_INCREMENT,
    product_id INT NOT NULL,
    size VARCHAR(10) DEFAULT NULL,
    quantity_change INT NOT NULL,
    reason ENUM('order', 'cancellation', 'return', 'manual', 'restock') NOT NULL,
    reference_id INT DEFAULT NULL,
    reference_type VARCHAR(50) DEFAULT NULL,
    notes TEXT DEFAULT NULL,
    created_by INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX (product_id),
    INDEX (created_at)
)";
$conn->query($create_stock_history);

// Create site_settings table if it doesn't exist
$create_site_settings = "CREATE TABLE IF NOT EXISTS site_settings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    setting_key VARCHAR(50) UNIQUE NOT NULL,
    setting_value TEXT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)";
$conn->query($create_site_settings);

// Email OTP Table and User column migrations
$create_email_otps = "CREATE TABLE IF NOT EXISTS email_otps (
    id INT PRIMARY KEY AUTO_INCREMENT,
    email VARCHAR(100) NOT NULL,
    otp_code VARCHAR(255) NOT NULL,
    expires_at DATETIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX (email)
)";
$conn->query($create_email_otps);

// Email Queue Table for Background Processing
$create_email_queue = "CREATE TABLE IF NOT EXISTS email_queue (
    id INT PRIMARY KEY AUTO_INCREMENT,
    to_email VARCHAR(100) NOT NULL,
    subject VARCHAR(255) NOT NULL,
    html_body LONGTEXT NOT NULL,
    status ENUM('pending', 'sent', 'failed') DEFAULT 'pending',
    attempts INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX (status),
    INDEX (created_at)
)";
$conn->query($create_email_queue);

// Check if email_verified column exists in users table
$check_col = $conn->query("SHOW COLUMNS FROM users LIKE 'email_verified'");
if ($check_col->num_rows == 0) {
    $conn->query("ALTER TABLE users ADD COLUMN email_verified BOOLEAN DEFAULT FALSE AFTER is_admin");
}
?>
