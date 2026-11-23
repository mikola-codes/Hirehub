<?php
// ========================================================
// HireHub - Action: Verify / Reject Employer (Admin)
// ========================================================
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/auth-guard.php';

require_role('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin/employers.php');
}

csrf_verify();

$currentUser = current_user();
$pdo         = getDBConnection();

$employerId = (int)($_POST['employer_id'] ?? 0);
$action     = trim($_POST['action'] ?? ''); // 'approve' or 'reject'
$reason     = trim($_POST['rejection_reason'] ?? '');

// Fetch employer record
$stmtEmp = $pdo->prepare("
    SELECT ep.*, u.id AS user_id, u.email 
    FROM employer_profiles ep
    JOIN users u ON ep.user_id = u.id
    WHERE ep.id = :id
");
$stmtEmp->execute(['id' => $employerId]);
$employer = $stmtEmp->fetch();

if (!$employer) {
    flash_set('danger', 'Employer profile not found.');
    redirect('admin/employers.php');
}

try {
    $pdo->beginTransaction();

    if ($action === 'approve') {
        // 1. Update employer profile
        $stmtUp = $pdo->prepare("
            UPDATE employer_profiles 
            SET verification_status = 'verified',
                verified_at = NOW(),
                rejection_reason = NULL,
                updated_at = NOW()
            WHERE id = :id
        ");
        $stmtUp->execute(['id' => $employerId]);

        // 2. Mark pending employer documents as approved
        $stmtDocs = $pdo->prepare("
            UPDATE employer_documents 
            SET review_status = 'approved',
                reviewed_at = NOW()
            WHERE employer_id = :eid AND review_status = 'pending'
        ");
        $stmtDocs->execute(['eid' => $employerId]);

        // 3. Notify employer
        $notifTitle = "Company Verified Successfully!";
        $notifMsg   = "Congratulations! {$employer['company_name']} has been verified by administrators. Your jobs can now be published directly.";
        $stmtNotif = $pdo->prepare("
            INSERT INTO notifications (user_id, type, title, message, link, is_read, created_at)
            VALUES (:uid, 'verification_status', :title, :msg, 'employer/verification.php', 0, NOW())
        ");
        $stmtNotif->execute([
            'uid'   => $employer['user_id'],
            'title' => $notifTitle,
            'msg'   => $notifMsg
        ]);

        $pdo->commit();
        log_activity($currentUser['id'], 'employer_verify', "Approved verification for employer #{$employerId}: {$employer['company_name']}");
        flash_set('success', "Employer '{$employer['company_name']}' has been verified successfully.");

    } elseif ($action === 'reject') {
        if (empty($reason)) {
            $reason = 'Submitted business registration documents did not meet verification criteria.';
        }

        // 1. Update employer profile
        $stmtUp = $pdo->prepare("
            UPDATE employer_profiles 
            SET verification_status = 'rejected',
                rejection_reason = :reason,
                updated_at = NOW()
            WHERE id = :id
        ");
        $stmtUp->execute(['reason' => $reason, 'id' => $employerId]);

        // 2. Mark pending employer documents as rejected
        $stmtDocs = $pdo->prepare("
            UPDATE employer_documents 
            SET review_status = 'rejected',
                rejection_reason = :reason,
                reviewed_at = NOW()
            WHERE employer_id = :eid AND review_status = 'pending'
        ");
        $stmtDocs->execute(['reason' => $reason, 'eid' => $employerId]);

        // 3. Notify employer
        $notifTitle = "Verification Request Update";
        $notifMsg   = "Your company verification request was not approved. Feedback: {$reason}";
        $stmtNotif = $pdo->prepare("
            INSERT INTO notifications (user_id, type, title, message, link, is_read, created_at)
            VALUES (:uid, 'verification_status', :title, :msg, 'employer/verification.php', 0, NOW())
        ");
        $stmtNotif->execute([
            'uid'   => $employer['user_id'],
            'title' => $notifTitle,
            'msg'   => $notifMsg
        ]);

        $pdo->commit();
        log_activity($currentUser['id'], 'employer_reject', "Rejected verification for employer #{$employerId}: {$employer['company_name']}");
        flash_set('warning', "Employer '{$employer['company_name']}' verification rejected with feedback.");

    } else {
        $pdo->rollBack();
        flash_set('danger', 'Invalid action specified.');
    }
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    flash_set('danger', 'Error updating employer verification: ' . $e->getMessage());
}

redirect('admin/employers.php');
