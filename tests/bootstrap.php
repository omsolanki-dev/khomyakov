<?php
/**
 * PHPUnit Bootstrap File
 * Loads dependencies and configuration for tests
 */

// Load Composer autoloader
require_once __DIR__ . '/../vendor/autoload.php';

// Load environment variables for testing
use Dotenv\Dotenv;

$dotenv = Dotenv::createImmutable(__DIR__ . '/..');
$dotenv->load();

// Set test environment
$_ENV['APP_ENV'] = 'testing';
$_ENV['APP_DEBUG'] = 'true';

// Start session for tests that need it
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
