<?php
// ========================================================
// HireHub - Action: Schedule / Update Interview
// ========================================================
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/auth-guard.php';

require_role('employer');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('employer/interviews.php');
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

$appId          = (int)($_POST['application_id'] ?? 0);
$interviewDate  = trim($_POST['interview_date'] ?? '');
$interviewTime  = trim($_POST['interview_time'] ?? '');
$mode           = trim($_POST['mode'] ?? 'virtual');
$locationOrLink = trim($_POST['location_or_link'] ?? '');
$notes          = trim($_POST['notes'] ?? '');

if (empty($appId) || empty($interviewDate) || empty($interviewTime) || empty($locationOrLink)) {
    flash_set('danger', 'Please provide the interview date, time, and meeting location or link.');
    redirect("employer/applicant-details.php?id={$appId}");
}

$validModes = ['virtual', 'in_person', 'phone'];
if (!in_array($mode, $validModes)) {
    $mode = 'virtual';
}

$scheduledAt = $interviewDate . ' ' . $interviewTime . ':00';

// Verify application ownership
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

try {
    $pdo->beginTransaction();

    // 1. Insert interview record
    $stmtInterview = $pdo->prepare("
        INSERT INTO interviews (
            application_id, scheduled_at, mode, location_or_link, notes, status, created_at, updated_at
        ) VALUES (
            :aid, :sch, :mode, :loc, :notes, 'scheduled', NOW(), NOW()
        )
    ");
    $stmtInterview->execute([
        'aid'   => $appId,
        'sch'   => $scheduledAt,
        'mode'  => $mode,
        'loc'   => $locationOrLink,
        'notes' => $notes ?: null
    ]);

    // 2. Advance application status to 'interview' if not already
    if ($app['status'] !== 'interview') {
        $stmtStatus = $pdo->prepare("
            UPDATE applications SET status = 'interview', updated_at = NOW() WHERE id = :aid
        ");
        $stmtStatus->execute(['aid' => $appId]);

        $stmtHist = $pdo->prepare("
            INSERT INTO application_status_history (
                application_id, previous_status, new_status, comment, changed_by_user_id, created_at
            ) VALUES (
                :aid, :old_st, 'interview', :notes_hist, :uid, NOW()
            )
        ");
        $stmtHist->execute([
            'aid'        => $appId,
            'old_st'     => $app['status'],
            'notes_hist' => 'Interview scheduled for ' . date('M d, Y h:i A', strtotime($scheduledAt)),
            'uid'        => $user['id']
        ]);
    }

    // 3. Send notification to Job Seeker
    $notifTitle   = "Interview Scheduled: {$app['job_title']}";
    $notifMessage = "{$profile['company_name']} has invited you to an interview on " . format_date($interviewDate) . " at " . date('h:i A', strtotime($scheduledAt)) . ".";
    $notifLink    = "job-seeker/interviews.php";

    $stmtNotif = $pdo->prepare("
        INSERT INTO notifications (user_id, type, title, message, link, is_read, created_at)
        VALUES (:uid, 'interview_scheduled', :title, :msg, :link, 0, NOW())
    ");
    $stmtNotif->execute([
        'uid'   => $app['seeker_user_id'],
        'title' => $notifTitle,
        'msg'   => $notifMessage,
        'link'  => $notifLink
    ]);

    $pdo->commit();

    log_activity($user['id'], 'interview_schedule', "Scheduled interview for {$app['first_name']} {$app['last_name']} on {$scheduledAt}");
    flash_set('success', 'Interview scheduled successfully. The candidate has been notified.');
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    flash_set('danger', 'Failed to schedule interview: ' . $e->getMessage());
}

redirect("employer/applicant-details.php?id={$appId}");
