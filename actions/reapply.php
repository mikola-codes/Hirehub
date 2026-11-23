<?php
// ========================================================
// HireHub - Action: Reapply for Job (APP-03)
// ========================================================

require_once __DIR__ . '/../includes/auth-guard.php';
require_once __DIR__ . '/../includes/csrf.php';

require_role('seeker');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('job-seeker/applications.php');
}

csrf_verify();

$user  = current_user();
$pdo   = getDBConnection();
$jobId = (int)($_POST['job_id'] ?? 0);

$stmtProf = $pdo->prepare("SELECT id, first_name, last_name FROM job_seeker_profiles WHERE user_id = :uid");
$stmtProf->execute(['uid' => $user['id']]);
$seeker = $stmtProf->fetch();
$seekerId = (int)$seeker['id'];

// 1. Verify Job is Open & Approved
$stmtJob = $pdo->prepare("
    SELECT j.*, ep.user_id AS employer_user_id
    FROM jobs j
    JOIN employer_profiles ep ON j.employer_id = ep.id
    WHERE j.id = :id AND j.status = 'approved' AND j.deadline >= CURDATE() AND j.archived_at IS NULL
    LIMIT 1
");
$stmtJob->execute(['id' => $jobId]);
$job = $stmtJob->fetch();

if (!$job) {
    flash_set('danger', 'This position is closed or no longer accepting applications.');
    redirect('job-seeker/applications.php');
}

// 2. Fetch existing application
$stmtApp = $pdo->prepare("SELECT * FROM applications WHERE job_id = :jid AND seeker_id = :sid LIMIT 1");
$stmtApp->execute(['jid' => $jobId, 'sid' => $seekerId]);
$app = $stmtApp->fetch();

if (!$app || $app['status'] !== 'withdrawn') {
    flash_set('warning', 'Only previously withdrawn applications can be reactivated.');
    redirect('job-seeker/applications.php');
}

try {
    $pdo->beginTransaction();

    // Re-activate row in applications
    $stmtUp = $pdo->prepare("
        UPDATE applications 
        SET status = 'submitted', applied_at = NOW()
        WHERE id = :id
    ");
    $stmtUp->execute(['id' => $app['id']]);

    // History log
    $stmtHist = $pdo->prepare("
        INSERT INTO application_status_history (application_id, previous_status, new_status, changed_by_user_id, comment)
        VALUES (:aid, 'withdrawn', 'submitted', :uid, 'Candidate reactivated application.')
    ");
    $stmtHist->execute([
        'aid' => $app['id'],
        'uid' => $user['id']
    ]);

    // Notify Employer
    $stmtNotif = $pdo->prepare("
        INSERT INTO notifications (user_id, title, message, action_url)
        VALUES (:uid, :title, :msg, :url)
    ");
    $stmtNotif->execute([
        'uid'   => $job['employer_user_id'],
        'title' => 'Application Reactivated',
        'msg'   => "{$seeker['first_name']} {$seeker['last_name']} reapplied for '{$job['title']}'.",
        'url'   => 'employer/applicants.php'
    ]);

    $pdo->commit();
    flash_set('success', 'Your application for "' . e($job['title']) . '" has been successfully reactivated!');
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    flash_set('danger', 'Failed to reapply: ' . $e->getMessage());
}

redirect('job-seeker/applications.php');
