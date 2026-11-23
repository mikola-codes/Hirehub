<?php
// ========================================================
// HireHub - User Logout & Session Termination
// ========================================================

require_once __DIR__ . '/../includes/auth-guard.php';

if (is_logged_in()) {
    log_activity('USER_LOGOUT', 'User logged out successfully');
}

// Clear all session data
$_SESSION = [];

// Destroy session cookie
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Destroy session on server
session_destroy();

// Start fresh session for flash message
session_start();
flash_set('success', 'You have been safely logged out.');
redirect('auth/login.php');
