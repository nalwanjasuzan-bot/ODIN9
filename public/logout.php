<?php
/**
 * ODIN9 - Multi-Sport Analytics Platform
 * Logout Page
 * Version: 1.0.0
 * 
 * This file handles user logout.
 */

// Load configuration
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

// Check if user is logged in
if (isLoggedIn()) {
    // Log the user out
    logoutUser();
}

// Clear any session data
$_SESSION = [];

// Redirect to login page with message
setFlashMessage('success', 'You have been successfully logged out.');

// Redirect to home page or login page
header('Location: /login.php');
exit;
?>