<?php
/**
 * Rate Limiter for Login Protection
 * Prevents brute force attacks by limiting failed login attempts
 */

// Create login_attempts table if it doesn't exist
function create_login_attempts_table($conn) {
    $sql = "CREATE TABLE IF NOT EXISTS login_attempts (
        id INT PRIMARY KEY AUTO_INCREMENT,
        ip_address VARCHAR(45) NOT NULL,
        username VARCHAR(255) NOT NULL,
        attempt_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_ip_username (ip_address, username),
        INDEX idx_attempt_time (attempt_time)
    )";
    $conn->query($sql);
}

/**
 * Check if user/IP is rate limited
 * @param mysqli $conn Database connection
 * @param string $username Username attempting login
 * @param string $ip_address IP address of user
 * @return array ['blocked' => bool, 'remaining_time' => int]
 */
function check_rate_limit($conn, $username, $ip_address) {
    create_login_attempts_table($conn);
    
    // Configuration
    $max_attempts = 5;
    $lockout_duration = 15 * 60; // 15 minutes in seconds
    
    $current_time = time();
    
    // Clean up old attempts (older than lockout duration)
    $cleanup_cutoff = $current_time - $lockout_duration;
    $cleanup_sql = "DELETE FROM login_attempts WHERE UNIX_TIMESTAMP(attempt_time) < ?";
    $cleanup_stmt = $conn->prepare($cleanup_sql);
    $cleanup_stmt->bind_param("i", $cleanup_cutoff);
    $cleanup_stmt->execute();
    
    // Count recent failed attempts and get the most recent one
    $count_cutoff = $current_time - $lockout_duration;
    $count_sql = "SELECT COUNT(*) as attempt_count, 
                         MAX(UNIX_TIMESTAMP(attempt_time)) as last_attempt_unix
                  FROM login_attempts 
                  WHERE (ip_address = ? OR username = ?) 
                  AND UNIX_TIMESTAMP(attempt_time) > ?";
    $count_stmt = $conn->prepare($count_sql);
    $count_stmt->bind_param("ssi", $ip_address, $username, $count_cutoff);
    $count_stmt->execute();
    $result = $count_stmt->get_result()->fetch_assoc();
    
    $attempt_count = intval($result['attempt_count']);
    $last_attempt_unix = $result['last_attempt_unix'];
    
    // If we have enough attempts to trigger lockout
    if ($attempt_count >= $max_attempts && $last_attempt_unix > 0) {
        // Calculate time since last attempt
        $time_since_last = $current_time - $last_attempt_unix;
        
        // If still within lockout period
        if ($time_since_last < $lockout_duration) {
            $remaining_time = $lockout_duration - $time_since_last;
            
            return [
                'blocked' => true,
                'remaining_time' => $remaining_time,
                'attempts' => $attempt_count
            ];
        }
    }
    
    return [
        'blocked' => false,
        'remaining_time' => 0,
        'attempts' => $attempt_count
    ];
}

/**
 * Record a failed login attempt
 * @param mysqli $conn Database connection
 * @param string $username Username that failed
 * @param string $ip_address IP address of user
 */
function record_failed_login($conn, $username, $ip_address) {
    create_login_attempts_table($conn);
    
    $sql = "INSERT INTO login_attempts (ip_address, username) VALUES (?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $ip_address, $username);
    $stmt->execute();
}

/**
 * Clear login attempts after successful login
 * @param mysqli $conn Database connection
 * @param string $username Username that succeeded
 * @param string $ip_address IP address of user
 */
function clear_login_attempts($conn, $username, $ip_address) {
    create_login_attempts_table($conn);
    
    $sql = "DELETE FROM login_attempts WHERE ip_address = ? OR username = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $ip_address, $username);
    $stmt->execute();
}

/**
 * Get user's IP address (handles proxies)
 * @return string IP address
 */
function get_user_ip() {
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        return $_SERVER['HTTP_CLIENT_IP'];
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        return $_SERVER['HTTP_X_FORWARDED_FOR'];
    } else {
        return $_SERVER['REMOTE_ADDR'];
    }
}
?>
