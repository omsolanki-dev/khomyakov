<?php
/**
 * Centralized Error Handler
 * Logs errors securely and shows user-friendly messages
 */

// Error log file path
define('ERROR_LOG_FILE', __DIR__ . '/../logs/error.log');

/**
 * Log error to file
 * @param string $message Error message
 * @param string $type Error type (database, file, validation, etc.)
 * @param array $context Additional context
 */
function log_error($message, $type = 'general', $context = []) {
    // Create logs directory if it doesn't exist
    $log_dir = dirname(ERROR_LOG_FILE);
    if (!file_exists($log_dir)) {
        mkdir($log_dir, 0755, true);
    }
    
    $timestamp = date('Y-m-d H:i:s');
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
    $request_uri = $_SERVER['REQUEST_URI'] ?? 'unknown';
    
    $log_entry = sprintf(
        "[%s] [%s] %s\nIP: %s\nURI: %s\nUser-Agent: %s\nContext: %s\n---\n",
        $timestamp,
        strtoupper($type),
        $message,
        $ip,
        $request_uri,
        $user_agent,
        json_encode($context)
    );
    
    error_log($log_entry, 3, ERROR_LOG_FILE);
}

/**
 * Show user-friendly error page
 * @param string $title Error title
 * @param string $message User-friendly message
 * @param int $http_code HTTP status code
 */
function show_error_page($title = 'Error', $message = 'Something went wrong', $http_code = 500) {
    http_response_code($http_code);
    
    // Check if custom error page exists
    $error_page = __DIR__ . "/../{$http_code}.php";
    if (file_exists($error_page)) {
        include $error_page;
        exit();
    }
    
    // Default error page
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?php echo htmlspecialchars($title); ?></title>
        <style>
            * { margin: 0; padding: 0; box-sizing: border-box; }
            body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #f5f5f5; display: flex; align-items: center; justify-content: center; min-height: 100vh; padding: 20px; }
            .error-container { background: white; padding: 60px 40px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); max-width: 500px; text-align: center; }
            h1 { font-size: 48px; color: #002e7a; margin-bottom: 20px; }
            p { color: #666; font-size: 16px; line-height: 1.6; margin-bottom: 30px; }
            a { display: inline-block; padding: 12px 30px; background: #002e7a; color: white; text-decoration: none; border-radius: 5px; transition: opacity 0.2s; }
            a:hover { opacity: 0.9; }
        </style>
    </head>
    <body>
        <div class="error-container">
            <h1><?php echo htmlspecialchars($title); ?></h1>
            <p><?php echo htmlspecialchars($message); ?></p>
            <a href="/">Return to Homepage</a>
        </div>
    </body>
    </html>
    <?php
    exit();
}

/**
 * Handle database connection errors
 * @param mysqli $conn Database connection
 */
function handle_db_error($conn) {
    $error_message = $conn->connect_error ?? 'Unknown database error';
    log_error("Database connection failed: " . $error_message, 'database');
    show_error_page(
        'Service Unavailable',
        'We are experiencing technical difficulties. Please try again later.',
        503
    );
}

/**
 * Set error reporting based on environment
 */
function configure_error_reporting() {
    // In production, hide errors from users
    if (isset($_ENV['APP_ENV']) && $_ENV['APP_ENV'] === 'production') {
        ini_set('display_errors', 0);
        ini_set('display_startup_errors', 0);
        error_reporting(E_ALL);
    } else {
        // Development mode - show errors
        ini_set('display_errors', 1);
        ini_set('display_startup_errors', 1);
        error_reporting(E_ALL);
    }
}

// Configure error reporting on include
configure_error_reporting();
?>
