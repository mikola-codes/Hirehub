<?php
// ========================================================
// HireHub - Action: Update Password (AUTH-05)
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

$currentPassword = $_POST['current_password'] ?? '';
$newPassword     = $_POST['new_password'] ?? '';
$confirmPassword = $_POST['confirm_password'] ?? '';

if (strlen($newPassword) < 8) {
    flash_set('danger', 'New password must be at least 8 characters long.');
    redirect('job-seeker/settings.php');
}

if ($newPassword !== $confirmPassword) {
    flash_set('danger', 'New passwords do not match.');
    redirect('job-seeker/settings.php');
}

$stmt = $pdo->prepare("SELECT password_hash FROM users WHERE id = :id LIMIT 1");
$stmt->execute(['id' => $user['id']]);
$userRecord = $stmt->fetch();

if (!$userRecord || !password_verify($currentPassword, $userRecord['password_hash'])) {
    flash_set('danger', 'Current password is incorrect.');
    redirect('job-seeker/settings.php');
}

try {
    $newHash = password_hash($newPassword, PASSWORD_BCRYPT);
    $stmtUp = $pdo->prepare("UPDATE users SET password_hash = :hash WHERE id = :id");
    $stmtUp->execute(['hash' => $newHash, 'id' => $user['id']]);

    log_activity('PASSWORD_CHANGE', 'User updated account password');
    flash_set('success', 'Your password has been changed successfully.');
} catch (Exception $e) {
    flash_set('danger', 'Failed to update password.');
}

redirect('job-seeker/settings.php');
