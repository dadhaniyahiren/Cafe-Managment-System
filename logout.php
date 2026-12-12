<?php
/**
 * Logout Page
 */

require_once __DIR__ . '/includes/config/config.php';
require_once __DIR__ . '/includes/auth/Auth.php';

$auth = new Auth();
$auth->logout();

// Redirect with success message
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
set_flash_message('success', 'Logged out successfully.');
header('Location: ' . BASE_URL . '/login.php');
exit();
