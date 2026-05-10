<?php
/**
 * Input Sanitization Functions
 * Provides secure input sanitization and validation helpers
 */

/**
 * Sanitize a string input
 * @param string $input The input to sanitize
 * @param bool $allow_html Whether to allow HTML tags
 * @return string Sanitized string
 */
function sanitize_string($input, $allow_html = false) {
    if ($allow_html) {
        // Allow only safe HTML tags
        $allowed_tags = '<p><br><strong><em><u><a><ul><ol><li><h1><h2><h3><h4><h5><h6>';
        return strip_tags($input, $allowed_tags);
    }
    
    return htmlspecialchars(strip_tags($input), ENT_QUOTES, 'UTF-8');
}

/**
 * Sanitize and validate an email address
 * @param string $email The email to sanitize
 * @return string|false Sanitized email or false if invalid
 */
function sanitize_email($email) {
    $email = filter_var($email, FILTER_SANITIZE_EMAIL);
    
    if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return $email;
    }
    
    return false;
}

/**
 * Sanitize an integer
 * @param mixed $number The number to sanitize
 * @return int Sanitized integer
 */
function sanitize_int($number) {
    return (int) filter_var($number, FILTER_SANITIZE_NUMBER_INT);
}

/**
 * Sanitize a float/decimal number
 * @param mixed $number The number to sanitize
 * @return float Sanitized float
 */
function sanitize_float($number) {
    return (float) filter_var($number, FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
}

/**
 * Sanitize and validate a URL
 * @param string $url The URL to sanitize
 * @return string|false Sanitized URL or false if invalid
 */
function sanitize_url($url) {
    $url = filter_var($url, FILTER_SANITIZE_URL);
    
    if (filter_var($url, FILTER_VALIDATE_URL)) {
        return $url;
    }
    
    return false;
}

/**
 * Sanitize HTML content (for rich text editors)
 * Removes dangerous tags and attributes
 * @param string $html The HTML to sanitize
 * @return string Sanitized HTML
 */
function sanitize_html($html) {
    // Remove script tags and event handlers
    $html = preg_replace('/<script\b[^>]*>(.*?)<\/script>/is', '', $html);
    $html = preg_replace('/on\w+\s*=\s*["\'][^"\']*["\']/i', '', $html);
    $html = preg_replace('/on\w+\s*=\s*\S+/i', '', $html);
    
    // Remove dangerous tags
    $dangerous_tags = ['iframe', 'object', 'embed', 'applet', 'meta', 'link', 'style', 'form'];
    foreach ($dangerous_tags as $tag) {
        $html = preg_replace('/<' . $tag . '\b[^>]*>(.*?)<\/' . $tag . '>/is', '', $html);
        $html = preg_replace('/<' . $tag . '\b[^>]*\/>/is', '', $html);
    }
    
    return $html;
}

/**
 * Sanitize filename for upload
 * @param string $filename The filename to sanitize
 * @return string Sanitized filename
 */
function sanitize_filename($filename) {
    // Remove path information
    $filename = basename($filename);
    
    // Remove special characters except dots, dashes, and underscores
    $filename = preg_replace('/[^a-zA-Z0-9._-]/', '_', $filename);
    
    // Remove multiple dots (directory traversal prevention)
    $filename = preg_replace('/\.+/', '.', $filename);
    
    // Limit length
    if (strlen($filename) > 255) {
        $ext = pathinfo($filename, PATHINFO_EXTENSION);
        $name = substr(pathinfo($filename, PATHINFO_FILENAME), 0, 250);
        $filename = $name . '.' . $ext;
    }
    
    return $filename;
}

/**
 * Sanitize phone number
 * @param string $phone The phone number to sanitize
 * @return string Sanitized phone number (digits only)
 */
function sanitize_phone($phone) {
    return preg_replace('/[^0-9+]/', '', $phone);
}

/**
 * Sanitize alphanumeric string (username, etc.)
 * @param string $input The input to sanitize
 * @param bool $allow_spaces Whether to allow spaces
 * @return string Sanitized string
 */
function sanitize_alphanumeric($input, $allow_spaces = false) {
    if ($allow_spaces) {
        return preg_replace('/[^a-zA-Z0-9 ]/', '', $input);
    }
    
    return preg_replace('/[^a-zA-Z0-9]/', '', $input);
}

/**
 * Validate and sanitize date
 * @param string $date The date string
 * @param string $format Expected format (default: Y-m-d)
 * @return string|false Sanitized date or false if invalid
 */
function sanitize_date($date, $format = 'Y-m-d') {
    $d = DateTime::createFromFormat($format, $date);
    
    if ($d && $d->format($format) === $date) {
        return $date;
    }
    
    return false;
}

/**
 * Prevent SQL injection by escaping string
 * Note: Use prepared statements instead when possible
 * @param mysqli $conn Database connection
 * @param string $string The string to escape
 * @return string Escaped string
 */
function escape_sql($conn, $string) {
    return $conn->real_escape_string($string);
}

/**
 * Sanitize array of values
 * @param array $array The array to sanitize
 * @param string $type Type of sanitization (string, int, float, email)
 * @return array Sanitized array
 */
function sanitize_array($array, $type = 'string') {
    $sanitized = [];
    
    foreach ($array as $key => $value) {
        $clean_key = sanitize_string($key);
        
        switch ($type) {
            case 'int':
                $sanitized[$clean_key] = sanitize_int($value);
                break;
            case 'float':
                $sanitized[$clean_key] = sanitize_float($value);
                break;
            case 'email':
                $sanitized[$clean_key] = sanitize_email($value);
                break;
            default:
                $sanitized[$clean_key] = sanitize_string($value);
        }
    }
    
    return $sanitized;
}

/**
 * Check if string contains only safe characters
 * @param string $input The input to check
 * @return bool True if safe, false otherwise
 */
function is_safe_string($input) {
    // Check for common injection patterns
    $dangerous_patterns = [
        '/<script/i',
        '/javascript:/i',
        '/on\w+\s*=/i',
        '/<iframe/i',
        '/eval\(/i',
        '/base64_decode/i',
        '/exec\(/i',
        '/system\(/i'
    ];
    
    foreach ($dangerous_patterns as $pattern) {
        if (preg_match($pattern, $input)) {
            return false;
        }
    }
    
    return true;
}
