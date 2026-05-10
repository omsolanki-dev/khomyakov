<?php
/**
 * Enhanced Logger
 * Provides structured logging with multiple levels and log rotation
 */

// Log levels
define('LOG_LEVEL_DEBUG', 'DEBUG');
define('LOG_LEVEL_INFO', 'INFO');
define('LOG_LEVEL_WARNING', 'WARNING');
define('LOG_LEVEL_ERROR', 'ERROR');
define('LOG_LEVEL_SECURITY', 'SECURITY');

class Logger {
    private static $log_dir;
    private static $max_log_age_days = 30;
    
    /**
     * Initialize logger
     */
    public static function init() {
        self::$log_dir = __DIR__ . '/../logs';
        if (!file_exists(self::$log_dir)) {
            mkdir(self::$log_dir, 0755, true);
        }
        
        // Clean old logs on init
        self::cleanOldLogs();
    }
    
    /**
     * Log a message
     * @param string $level Log level
     * @param string $message Message to log
     * @param array $context Additional context
     * @param string $log_file Log file name (without extension)
     */
    private static function log($level, $message, $context = [], $log_file = 'application') {
        if (!self::$log_dir) {
            self::init();
        }
        
        $timestamp = date('Y-m-d H:i:s');
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'CLI';
        $user_id = $_SESSION['user_id'] ?? 'guest';
        $request_uri = $_SERVER['REQUEST_URI'] ?? 'N/A';
        
        $log_entry = sprintf(
            "[%s] [%s] [User:%s] [IP:%s] %s\n",
            $timestamp,
            $level,
            $user_id,
            $ip,
            $message
        );
        
        if (!empty($context)) {
            $log_entry .= "Context: " . json_encode($context, JSON_PRETTY_PRINT) . "\n";
        }
        
        $log_entry .= "URI: " . $request_uri . "\n";
        $log_entry .= str_repeat('-', 80) . "\n";
        
        $filepath = self::$log_dir . '/' . $log_file . '.log';
        error_log($log_entry, 3, $filepath);
    }
    
    /**
     * Log debug message
     */
    public static function debug($message, $context = []) {
        self::log(LOG_LEVEL_DEBUG, $message, $context, 'debug');
    }
    
    /**
     * Log info message
     */
    public static function info($message, $context = []) {
        self::log(LOG_LEVEL_INFO, $message, $context, 'application');
    }
    
    /**
     * Log warning message
     */
    public static function warning($message, $context = []) {
        self::log(LOG_LEVEL_WARNING, $message, $context, 'application');
    }
    
    /**
     * Log error message
     */
    public static function error($message, $context = []) {
        self::log(LOG_LEVEL_ERROR, $message, $context, 'error');
    }
    
    /**
     * Log security event
     */
    public static function security($message, $context = []) {
        self::log(LOG_LEVEL_SECURITY, $message, $context, 'security');
    }
    
    /**
     * Clean old log files
     */
    private static function cleanOldLogs() {
        if (!self::$log_dir || !file_exists(self::$log_dir)) {
            return;
        }
        
        $cutoff_time = time() - (self::$max_log_age_days * 24 * 60 * 60);
        $log_files = glob(self::$log_dir . '/*.log');
        
        foreach ($log_files as $file) {
            if (filemtime($file) < $cutoff_time) {
                unlink($file);
            }
        }
    }
    
    /**
     * Rotate log file if too large
     * @param string $log_file Log file name
     * @param int $max_size_mb Maximum size in MB
     */
    public static function rotateIfNeeded($log_file, $max_size_mb = 10) {
        if (!self::$log_dir) {
            self::init();
        }
        
        $filepath = self::$log_dir . '/' . $log_file . '.log';
        
        if (file_exists($filepath) && filesize($filepath) > ($max_size_mb * 1024 * 1024)) {
            $backup_name = $log_file . '_' . date('Y-m-d_H-i-s') . '.log';
            $backup_path = self::$log_dir . '/' . $backup_name;
            rename($filepath, $backup_path);
        }
    }
}

// Initialize logger
Logger::init();

// Convenience functions for backward compatibility
function log_info($message, $context = []) {
    Logger::info($message, $context);
}

function log_warning($message, $context = []) {
    Logger::warning($message, $context);
}

function log_security($message, $context = []) {
    Logger::security($message, $context);
}
?>
