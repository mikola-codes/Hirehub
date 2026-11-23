<?php
// ========================================================
// HireHub - Action: Withdraw Application (APP-02)
// ========================================================

require_once __DIR__ . '/../includes/auth-guard.php';
require_once __DIR__ . '/../includes/csrf.php';

require_role('seeker');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('job-seeker/applications.php');
}

csrf_verify();

$user = current_user();
$pdo  = getDBConnection();
$appId = (int)($_POST['application_id'] ?? 0);

$stmtProf = $pdo->prepare("SELECT id, first_name, last_name FROM job_seeker_profiles WHERE user_id = :uid");
$stmtProf->execute(['uid' => $user['id']]);
$seeker = $stmtProf->fetch();
$seekerId = (int)$seeker['id'];

// Fetch application and verify ownership
$stmt = $pdo->prepare("
    SELECT a.*, j.title AS job_title, ep.user_id AS employer_user_id
    FROM applications a
    JOIN jobs j ON a.job_id = j.id
    JOIN employer_profiles ep ON j.employer_id = ep.id
    WHERE a.id = :id AND a.seeker_id = :sid
    LIMIT 1
");
$stmt->execute(['id' => $appId, 'sid' => $seekerId]);
$application = $stmt->fetch();

if (!$application) {
    flash_set('danger', 'Application record not found.');
    redirect('job-seeker/applications.php');
}

if (in_array($application['status'], ['hired', 'rejected'], true)) {
    flash_set('warning', 'Applications with status "Hired" or "Rejected" cannot be withdrawn.');
    redirect('job-seeker/applications.php');
}

try {
    $pdo->beginTransaction();

    $prevStatus = $application['status'];

    $stmtUp = $pdo->prepare("UPDATE applications SET status = 'withdrawn' WHERE id = :id");
    $stmtUp->execute(['id' => $appId]);

    // History log
    $stmtHist = $pdo->prepare("
        INSERT INTO application_status_history (application_id, previous_status, new_status, changed_by_user_id, comment)
        VALUES (:aid, :prev, 'withdrawn', :uid, 'Candidate withdrew their application.')
    ");
    $stmtHist->execute([
        'aid'  => $appId,
        'prev' => $prevStatus,
        'uid'  => $user['id']
    ]);

    // Notify Employer
    $stmtNotif = $pdo->prepare("
        INSERT INTO notifications (user_id, title, message, action_url)
        VALUES (:uid, :title, :msg, :url)
    ");
    $stmtNotif->execute([
        'uid'   => $application['employer_user_id'],
        'title' => 'Application Withdrawn',
        'msg'   => "{$seeker['first_name']} {$seeker['last_name']} withdrew their application for '{$application['job_title']}'.",
        'url'   => 'employer/applicants.php'
    ]);

    $pdo->commit();
    flash_set('info', 'Your application has been withdrawn.');
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    flash_set('danger', 'Failed to withdraw application.');
}

redirect('job-seeker/applications.php');
