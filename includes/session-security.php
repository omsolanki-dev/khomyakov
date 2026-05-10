<?php
/**
 * Session Security Functions
 * Enhanced session management with fingerprinting and security features
 */

/**
 * Generate session fingerprint based on user agent and IP
 * @return string Session fingerprint hash
 */
function generate_session_fingerprint() {
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    
    // Create fingerprint from user agent and IP
    return hash('sha256', $user_agent . $ip_address . 'SALT_KEY_CHANGE_ME');
}

/**
 * Initialize secure session with fingerprinting
 */
function init_secure_session() {
    // Generate or validate fingerprint
    $current_fingerprint = generate_session_fingerprint();
    
    if (isset($_SESSION['fingerprint'])) {
        // Validate existing fingerprint
        if ($_SESSION['fingerprint'] !== $current_fingerprint) {
            // Fingerprint mismatch - possible session hijacking
            session_unset();
            session_destroy();
            session_start();
            return false;
        }
    } else {
        // Set fingerprint for new session
        $_SESSION['fingerprint'] = $current_fingerprint;
    }
    
    // Update last activity time
    $_SESSION['last_activity'] = time();
    
    return true;
}

/**
 * Check if session has expired due to inactivity
 * @param int $timeout Timeout in seconds (default: 30 minutes)
 * @return bool True if expired, false otherwise
 */
function is_session_expired($timeout = 1800) {
    if (isset($_SESSION['last_activity'])) {
        $elapsed = time() - $_SESSION['last_activity'];
        
        if ($elapsed > $timeout) {
            return true;
        }
    }
    
    $_SESSION['last_activity'] = time();
    return false;
}

/**
 * Regenerate session ID (call after login or privilege escalation)
 * @param bool $delete_old_session Whether to delete old session data
 */
function regenerate_session_id($delete_old_session = true) {
    session_regenerate_id($delete_old_session);
    
    // Update fingerprint
    $_SESSION['fingerprint'] = generate_session_fingerprint();
    $_SESSION['last_activity'] = time();
}

/**
 * Destroy session securely
 */
function destroy_session() {
    $_SESSION = [];
    
    // Delete session cookie
    if (isset($_COOKIE[session_name()])) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }
    
    session_destroy();
}

/**
 * Get time until session expires
 * @param int $timeout Session timeout in seconds
 * @return int Seconds until expiration
 */
function get_session_time_remaining($timeout = 1800) {
    if (isset($_SESSION['last_activity'])) {
        $elapsed = time() - $_SESSION['last_activity'];
        return max(0, $timeout - $elapsed);
    }
    
    return $timeout;
}

/**
 * Check if user is logged in with valid session
 * @return bool True if logged in, false otherwise
 */
function is_logged_in() {
    if (!isset($_SESSION['user_id'])) {
        return false;
    }
    
    // Check session expiration
    if (is_session_expired()) {
        destroy_session();
        return false;
    }
    
    // Validate fingerprint
    if (!init_secure_session()) {
        return false;
    }
    
    return true;
}

/**
 * Require login - redirect if not authenticated
 * @param string $redirect_url URL to redirect to if not logged in
 */
function require_login($redirect_url = '../login.php') {
    if (!is_logged_in()) {
        header("Location: $redirect_url");
        exit();
    }
}

/**
 * Require admin privileges
 * @param string $redirect_url URL to redirect to if not admin
 */
function require_admin($redirect_url = '../index.php') {
    require_login();
    
    if (!isset($_SESSION['is_admin']) || !$_SESSION['is_admin']) {
        header("Location: $redirect_url");
        exit();
    }
}
