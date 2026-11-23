<?php
// ========================================================
// HireHub - Action: Update Applicant Status
// ========================================================
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/auth-guard.php';

require_role('employer');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('employer/applicants.php');
}

csrf_verify();

$user = current_user();
$pdo  = getDBConnection();

// Fetch employer profile record
$stmt = $pdo->prepare("SELECT id, company_name FROM employer_profiles WHERE user_id = :uid LIMIT 1");
$stmt->execute(['uid' => $user['id']]);
$profile = $stmt->fetch();

if (!$profile) {
    flash_set('danger', 'Employer profile not found.');
    redirect('employer/dashboard.php');
}

$appId     = (int)($_POST['application_id'] ?? 0);
$newStatus = trim($_POST['status'] ?? '');
$note      = trim($_POST['status_note'] ?? '');

$allowedStatuses = ['submitted', 'under_review', 'shortlisted', 'interview', 'hired', 'rejected'];
if (!in_array($newStatus, $allowedStatuses)) {
    flash_set('danger', 'Invalid application status specified.');
    redirect("employer/applicant-details.php?id={$appId}");
}

// Fetch application and verify employer owns the job
$stmtApp = $pdo->prepare("
    SELECT a.*, j.title AS job_title, j.employer_id, jsp.user_id AS seeker_user_id, jsp.first_name, jsp.last_name
    FROM applications a
    JOIN jobs j ON a.job_id = j.id
    JOIN job_seeker_profiles jsp ON a.seeker_id = jsp.id
    WHERE a.id = :aid AND j.employer_id = :eid
");
$stmtApp->execute(['aid' => $appId, 'eid' => $profile['id']]);
$app = $stmtApp->fetch();

if (!$app) {
    flash_set('danger', 'Application record not found or access denied.');
    redirect('employer/applicants.php');
}

$oldStatus = $app['status'];

if ($oldStatus === 'withdrawn') {
    flash_set('warning', 'This application was withdrawn by the candidate and cannot be updated.');
    redirect("employer/applicant-details.php?id={$appId}");
}

try {
    $pdo->beginTransaction();

    // 1. Update application status
    $stmtUp = $pdo->prepare("
        UPDATE applications 
        SET status = :st, updated_at = NOW() 
        WHERE id = :aid
    ");
    $stmtUp->execute(['st' => $newStatus, 'aid' => $appId]);

    // 2. Insert status history log
    $stmtHist = $pdo->prepare("
        INSERT INTO application_status_history (
            application_id, previous_status, new_status, comment, changed_by_user_id, created_at
        ) VALUES (
            :aid, :old_st, :new_st, :notes, :uid, NOW()
        )
    ");
    $stmtHist->execute([
        'aid'    => $appId,
        'old_st' => $oldStatus,
        'new_st' => $newStatus,
        'notes'  => $note ?: null,
        'uid'    => $user['id']
    ]);

    // 3. Notify seeker
    $statusLabels = [
        'submitted'    => 'Submitted',
        'under_review' => 'Under Review',
        'shortlisted'  => 'Shortlisted',
        'interview'    => 'Interview Stage',
        'hired'        => 'Hired / Job Offer Extended',
        'rejected'     => 'Application Status Updated'
    ];
    $displayLabel = $statusLabels[$newStatus] ?? ucfirst($newStatus);

    $notifTitle   = "Application Update: {$app['job_title']}";
    $notifMessage = "{$profile['company_name']} has updated your application status to {$displayLabel}.";
    $notifLink    = "job-seeker/application-details.php?id={$appId}";

    $stmtNotif = $pdo->prepare("
        INSERT INTO notifications (user_id, type, title, message, link, is_read, created_at)
        VALUES (:uid, 'application_status', :title, :msg, :link, 0, NOW())
    ");
    $stmtNotif->execute([
        'uid'   => $app['seeker_user_id'],
        'title' => $notifTitle,
        'msg'   => $notifMessage,
        'link'  => $notifLink
    ]);

    $pdo->commit();

    log_activity($user['id'], 'applicant_status_update', "Updated application #{$appId} for {$app['first_name']} {$app['last_name']} to {$newStatus}");
    flash_set('success', "Candidate status updated to " . ucfirst(str_replace('_', ' ', $newStatus)) . ".");
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    flash_set('danger', 'Failed to update applicant status: ' . $e->getMessage());
}

redirect("employer/applicant-details.php?id={$appId}");
