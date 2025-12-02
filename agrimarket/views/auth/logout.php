<?php
require_once dirname(__DIR__, 2) . '/bootstrap.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Unset all session variables
$_SESSION = array();

// Destroy the session
session_destroy();

// Redirect to login page
header('Location: /agrimarket/views/auth/login.php');
exit(); 