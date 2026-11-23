<?php
// ========================================================
// HireHub - Action: Moderate / Approve Job Posting (Admin)
// ========================================================
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/auth-guard.php';

require_role('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin/job-approvals.php');
}

csrf_verify();

$currentUser = current_user();
$pdo         = getDBConnection();

$jobId   = (int)($_POST['job_id'] ?? 0);
$action  = trim($_POST['action'] ?? ''); // 'approve' or 'reject'
$reason  = trim($_POST['rejection_reason'] ?? '');

// Fetch job record
$stmtJob = $pdo->prepare("
    SELECT j.*, ep.company_name, ep.user_id AS employer_user_id
    FROM jobs j
    JOIN employer_profiles ep ON j.employer_id = ep.id
    WHERE j.id = :id
");
$stmtJob->execute(['id' => $jobId]);
$job = $stmtJob->fetch();

if (!$job) {
    flash_set('danger', 'Job posting not found.');
    redirect('admin/job-approvals.php');
}

try {
    $pdo->beginTransaction();

    if ($action === 'approve') {
        $stmtUp = $pdo->prepare("
            UPDATE jobs 
            SET status = 'approved',
                approved_by = :admin_id,
                rejection_reason = NULL,
                updated_at = NOW()
            WHERE id = :id
        ");
        $stmtUp->execute([
            'admin_id' => $currentUser['id'],
            'id'       => $jobId
        ]);

        // Send notification to employer
        $notifTitle = "Job Posting Approved: {$job['title']}";
        $notifMsg   = "Your job vacancy '{$job['title']}' has been reviewed and approved! It is now active and visible to candidates.";
        $stmtNotif = $pdo->prepare("
            INSERT INTO notifications (user_id, type, title, message, link, is_read, created_at)
            VALUES (:uid, 'job_approved', :title, :msg, 'employer/jobs.php', 0, NOW())
        ");
        $stmtNotif->execute([
            'uid'   => $job['employer_user_id'],
            'title' => $notifTitle,
            'msg'   => $notifMsg
        ]);

        $pdo->commit();
        log_activity($currentUser['id'], 'job_approve', "Approved job #{$jobId}: {$job['title']}");
        flash_set('success', "Job posting '{$job['title']}' approved and published.");

    } elseif ($action === 'reject') {
        if (empty($reason)) {
            $reason = 'Job posting does not meet content guidelines or has incomplete role information.';
        }

        $stmtUp = $pdo->prepare("
            UPDATE jobs 
            SET status = 'rejected',
                rejection_reason = :reason,
                updated_at = NOW()
            WHERE id = :id
        ");
        $stmtUp->execute([
            'reason' => $reason,
            'id'     => $jobId
        ]);

        // Send notification to employer
        $notifTitle = "Job Posting Moderation Update";
        $notifMsg   = "Your job post '{$job['title']}' was not approved. Moderation Feedback: {$reason}";
        $stmtNotif = $pdo->prepare("
            INSERT INTO notifications (user_id, type, title, message, link, is_read, created_at)
            VALUES (:uid, 'job_rejected', :title, :msg, 'employer/jobs.php', 0, NOW())
        ");
        $stmtNotif->execute([
            'uid'   => $job['employer_user_id'],
            'title' => $notifTitle,
            'msg'   => $notifMsg
        ]);

        $pdo->commit();
        log_activity($currentUser['id'], 'job_reject', "Rejected job #{$jobId}: {$job['title']}");
        flash_set('warning', "Job posting '{$job['title']}' rejected with feedback.");

    } else {
        $pdo->rollBack();
        flash_set('danger', 'Invalid moderation action specified.');
    }
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    flash_set('danger', 'Error moderating job: ' . $e->getMessage());
}

redirect('admin/job-approvals.php');
