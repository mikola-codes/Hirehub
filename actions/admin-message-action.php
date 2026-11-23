<?php
// ========================================================
// HireHub - Action: Moderate Contact Messages (Admin)
// ========================================================
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/auth-guard.php';

require_role('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin/messages.php');
}

csrf_verify();

$currentUser = current_user();
$pdo         = getDBConnection();

$msgId  = (int)($_POST['message_id'] ?? 0);
$action = trim($_POST['action'] ?? ''); // 'mark_read', 'mark_unread', 'delete'

if ($msgId <= 0) {
    flash_set('danger', 'Invalid message identifier.');
    redirect('admin/messages.php');
}

try {
    if ($action === 'mark_read') {
        $stmt = $pdo->prepare("UPDATE contact_messages SET is_read = 1 WHERE id = :id");
        $stmt->execute(['id' => $msgId]);
        flash_set('success', 'Message marked as read.');
    } elseif ($action === 'mark_unread') {
        $stmt = $pdo->prepare("UPDATE contact_messages SET is_read = 0 WHERE id = :id");
        $stmt->execute(['id' => $msgId]);
        flash_set('info', 'Message marked as unread.');
    } elseif ($action === 'delete') {
        $stmt = $pdo->prepare("DELETE FROM contact_messages WHERE id = :id");
        $stmt->execute(['id' => $msgId]);
        log_activity($currentUser['id'], 'message_delete', "Deleted contact message #{$msgId}");
        flash_set('success', 'Message permanently deleted.');
    } else {
        flash_set('danger', 'Invalid message action.');
    }
} catch (PDOException $e) {
    flash_set('danger', 'Error updating message: ' . $e->getMessage());
}

redirect('admin/messages.php');
