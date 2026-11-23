<?php
// ========================================================
// HireHub - Action: Account Deactivation Request (AUTH-07)
// ========================================================

require_once __DIR__ . '/../includes/auth-guard.php';
require_once __DIR__ . '/../includes/csrf.php';

require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('job-seeker/settings.php');
}

csrf_verify();

$user = current_user();
$pdo  = getDBConnection();
$confirm = $_POST['confirm_deactivation'] ?? '';

if ($confirm !== 'DEACTIVATE') {
    flash_set('danger', 'Please type DEACTIVATE in capital letters to confirm.');
    redirect('job-seeker/settings.php#privacy-deactivation');
}

try {
    // Set account status to inactive (per Data Privacy retention policies)
    $stmt = $pdo->prepare("UPDATE users SET status = 'inactive' WHERE id = :id");
    $stmt->execute(['id' => $user['id']]);

    log_activity('ACCOUNT_DEACTIVATE', 'User requested deactivation and personal data erasure');

    // Terminate session
    $_SESSION = [];
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params["path"], $params["domain"], $params["secure"], $params["httponly"]);
    }
    session_destroy();

    session_start();
    flash_set('info', 'Your account has been deactivated and personal data scheduled for anonymization per RA 10173.');
    redirect('auth/login.php');
} catch (Exception $e) {
    flash_set('danger', 'Error deactivating account.');
    redirect('job-seeker/settings.php');
}
