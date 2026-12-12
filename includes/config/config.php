<?php
/**
 * Cafe Management System Configuration File
 */

// Prevent direct access
if (count(get_included_files()) === 1) {
    http_response_code(403);
    exit('Direct access not permitted');
}

// Error reporting (set to 0 in production, 1 for development)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Set default timezone
date_default_timezone_set('Asia/Kolkata');

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_PORT', '3306');
define('DB_NAME', 'cafe_management');
define('DB_USER', 'root');
define('DB_PASS', '');

// Base Paths
define('BASE_PATH', dirname(__DIR__, 2));
define('BASE_URL', '/Cafe-Managment-System');

// Session Settings
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    // Secure cookie configuration - set secure flag if HTTPS is enabled
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['SERVER_PORT'] == 443);
    ini_set('session.cookie_secure', $secure ? 1 : 0);
    ini_set('session.cookie_samesite', 'Lax');
    
    session_start();
}

// Global Currency and Defaults
define('DEFAULT_CURRENCY', 'INR');
define('DEFAULT_CURRENCY_SYMBOL', '₹');
define('DEFAULT_TAX_PERCENTAGE', 5.00); // 5% GST
