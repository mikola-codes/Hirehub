<?php
// ========================================================
// HireHub - Action: Update User Status (Admin)
// ========================================================
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/auth-guard.php';

require_role('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin/users.php');
}

csrf_verify();

$currentUser = current_user();
$pdo         = getDBConnection();

$targetUserId = (int)($_POST['user_id'] ?? 0);
$newStatus    = trim($_POST['status'] ?? '');
$reason       = trim($_POST['reason'] ?? '');

$validStatuses = ['active', 'inactive', 'suspended'];
if (!in_array($newStatus, $validStatuses)) {
    flash_set('danger', 'Invalid user status specified.');
    redirect('admin/users.php');
}

if ($targetUserId === (int)$currentUser['id']) {
    flash_set('danger', 'Action denied: Administrators cannot modify their own operational status.');
    redirect('admin/users.php');
}

// Fetch target user
$stmtUser = $pdo->prepare("SELECT id, email, role, status FROM users WHERE id = :id");
$stmtUser->execute(['id' => $targetUserId]);
$targetUser = $stmtUser->fetch();

if (!$targetUser) {
    flash_set('danger', 'User account not found.');
    redirect('admin/users.php');
}

try {
    $stmtUpdate = $pdo->prepare("
        UPDATE users 
        SET status = :status, updated_at = NOW() 
        WHERE id = :id
    ");
    $stmtUpdate->execute([
        'status' => $newStatus,
        'id'     => $targetUserId
    ]);

    // Send notification to user
    $notifTitle = "Account Status Updated: " . ucfirst($newStatus);
    $notifMsg   = "Your HireHub account status has been set to " . ucfirst($newStatus) . " by system administration.";
    if (!empty($reason)) {
        $notifMsg .= " Reason: {$reason}";
    }

    $stmtNotif = $pdo->prepare("
        INSERT INTO notifications (user_id, type, title, message, link, is_read, created_at)
        VALUES (:uid, 'account_status', :title, :msg, NULL, 0, NOW())
    ");
    $stmtNotif->execute([
        'uid'   => $targetUserId,
        'title' => $notifTitle,
        'msg'   => $notifMsg
    ]);

    log_activity($currentUser['id'], 'user_status_update', "Updated status of user #{$targetUserId} ({$targetUser['email']}) to {$newStatus}");
    flash_set('success', "Account for {$targetUser['email']} successfully updated to " . ucfirst($newStatus) . ".");
} catch (PDOException $e) {
    flash_set('danger', 'Failed to update user status: ' . $e->getMessage());
}

redirect('admin/users.php');
