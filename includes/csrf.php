<?php
/**
 * CSRF Protection Helper Functions
 * 
 * Provides Cross-Site Request Forgery protection for forms
 */

/**
 * Generate a CSRF token and store it in the session
 * 
 * @return string The CSRF token
 */
if (!function_exists('generateCSRFToken')) {
    function generateCSRFToken() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        
        return $_SESSION['csrf_token'];
    }
}

/**
 * Validate a CSRF token against the session token
 * 
 * @param string $token The token to validate
 * @return bool True if valid, false otherwise
 */
if (!function_exists('validateCSRFToken')) {
    function validateCSRFToken($token) {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        if (empty($_SESSION['csrf_token']) || empty($token)) {
            return false;
        }
        
        return hash_equals($_SESSION['csrf_token'], $token);
    }
}

/**
 * Get HTML for CSRF token hidden input field
 * 
 * @return string HTML input field
 */
if (!function_exists('getCSRFField')) {
    function getCSRFField() {
        $token = generateCSRFToken();
        return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token, ENT_QUOTES, 'UTF-8') . '">';
    }
}

/**
 * Regenerate CSRF token (call after login/logout)
 */
if (!function_exists('regenerateCSRFToken')) {
    function regenerateCSRFToken() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
}

/**
 * Check if CSRF protection is enabled
 * 
 * @return bool
 */
if (!function_exists('isCSRFEnabled')) {
    function isCSRFEnabled() {
        return !isset($_ENV['CSRF_ENABLED']) || $_ENV['CSRF_ENABLED'] === 'true';
    }
}

/**
 * Validate CSRF token from POST request and die if invalid
 * Call this at the beginning of POST request handlers
 */
if (!function_exists('requireValidCSRF')) {
    function requireValidCSRF() {
        if (!isCSRFEnabled()) {
            return; // CSRF protection disabled
        }
        
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $token = $_POST['csrf_token'] ?? '';
            
            if (!validateCSRFToken($token)) {
                http_response_code(403);
                die('CSRF validation failed. Please refresh the page and try again.');
            }
        }
    }
}
?>
