<?php
// config/config.php

// Check if constants are already defined before defining them
if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__));
}

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Timezone
date_default_timezone_set('UTC');

// Base URL - Fix this to match your setup
$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'];
$base = '/ip_patent_system/public';

if (!defined('BASE_URL')) {
    define('BASE_URL', $protocol . '://' . $host . $base);
}

// Also define SITE_URL for root access
if (!defined('SITE_URL')) {
    define('SITE_URL', $protocol . '://' . $host . '/ip_patent_system');
}

// Load database class only if not already loaded
if (!class_exists('Database')) {
    require_once BASE_PATH . '/core/Database.php';
}

// Helper functions (check if they don't exist)
if (!function_exists('isLoggedIn')) {
    function isLoggedIn() {
        return isset($_SESSION['user_id']);
    }
}

if (!function_exists('redirect')) {
    function redirect($url) {
        // If URL starts with http, use as-is
        if (strpos($url, 'http') === 0) {
            header("Location: " . $url);
        } else {
            header("Location: " . BASE_URL . "/" . ltrim($url, '/'));
        }
        exit();
    }
}
?>