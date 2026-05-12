<?php
/**
 * Bootstrap file for PHPUnit tests
 */

// Define base path
if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__));
}

// Suppress all output during tests
ob_start();

// Set error reporting
error_reporting(E_ALL);
ini_set('display_errors', 0);  // Don't display errors during tests
ini_set('log_errors', 1);

// Prevent session headers from being sent
ini_set('session.use_cookies', '0');
ini_set('session.use_only_cookies', '0');
ini_set('session.use_trans_sid', '0');
ini_set('session.cache_limiter', '');
session_save_path(sys_get_temp_dir());

// Start session without headers
@session_start();

// Create a mock header function to prevent output
if (!function_exists('header')) {
    function header($string, $replace = true, $http_response_code = null) {
        // Do nothing - suppress headers during tests
        return;
    }
}

// Create a mock redirect function
if (!function_exists('redirect')) {
    function redirect($url) {
        // Do nothing - suppress redirects during tests
        return;
    }
}

echo "✅ Bootstrap loaded. Tests starting...\n";