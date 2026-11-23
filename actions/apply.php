<?php
// ========================================================
// HireHub - Action: Submit Job Application (APP-01)
// ========================================================

require_once __DIR__ . '/../includes/auth-guard.php';
require_once __DIR__ . '/../includes/csrf.php';

require_role('seeker');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('jobs/index.php');
}

csrf_verify();

$user = current_user();
$pdo  = getDBConnection();

$jobId       = (int)($_POST['job_id'] ?? 0);
$resumeId    = (int)($_POST['resume_id'] ?? 0);
$coverLetter = trim($_POST['cover_letter'] ?? '');

$stmtProf = $pdo->prepare("SELECT id, first_name, last_name FROM job_seeker_profiles WHERE user_id = :uid");
$stmtProf->execute(['uid' => $user['id']]);
$seeker = $stmtProf->fetch();
$seekerId = (int)$seeker['id'];

// 1. Validate Job is Open & Approved
$stmtJob = $pdo->prepare("
    SELECT j.*, ep.user_id AS employer_user_id, ep.company_name
    FROM jobs j
    JOIN employer_profiles ep ON j.employer_id = ep.id
    WHERE j.id = :id AND j.status = 'approved' AND j.deadline >= CURDATE() AND j.archived_at IS NULL
    LIMIT 1
");
$stmtJob->execute(['id' => $jobId]);
$job = $stmtJob->fetch();

if (!$job) {
    flash_set('danger', 'This job posting is closed or no longer accepting applications.');
    redirect('jobs/details.php?id=' . $jobId);
}

// 2. Validate Resume belongs to Seeker and is not deleted
$stmtRes = $pdo->prepare("SELECT id FROM resumes WHERE id = :id AND seeker_id = :sid AND deleted_at IS NULL");
$stmtRes->execute(['id' => $resumeId, 'sid' => $seekerId]);
if (!$stmtRes->fetch()) {
    flash_set('danger', 'Please select a valid resume from your uploaded documents.');
    redirect('jobs/details.php?id=' . $jobId);
}

// 3. Prevent Duplicate Applications
$stmtCheck = $pdo->prepare("SELECT id, status FROM applications WHERE job_id = :jid AND seeker_id = :sid");
$stmtCheck->execute(['jid' => $jobId, 'sid' => $seekerId]);
$existing = $stmtCheck->fetch();

if ($existing) {
    if ($existing['status'] === 'withdrawn') {
        flash_set('info', 'You previously withdrew from this position. Please click "Reapply" to reactivate.');
    } else {
        flash_set('warning', 'You have already submitted an application for this position.');
    }
    redirect('jobs/details.php?id=' . $jobId);
}

// 4. Insert Application within Transaction
try {
    $pdo->beginTransaction();

    $stmtApp = $pdo->prepare("
        INSERT INTO applications (job_id, seeker_id, resume_id, cover_letter, status)
        VALUES (:jid, :sid, :rid, :cover, 'submitted')
    ");
    $stmtApp->execute([
        'jid'   => $jobId,
        'sid'   => $seekerId,
        'rid'   => $resumeId,
        'cover' => $coverLetter ?: null
    ]);
    $applicationId = (int)$pdo->lastInsertId();

    // 5. Audit in application_status_history (APP-04)
    $stmtHist = $pdo->prepare("
        INSERT INTO application_status_history (application_id, previous_status, new_status, changed_by_user_id, comment)
        VALUES (:aid, NULL, 'submitted', :uid, 'Application submitted by candidate.')
    ");
    $stmtHist->execute([
        'aid' => $applicationId,
        'uid' => $user['id']
    ]);

    // 6. Trigger In-App Notification to Employer (NOT-01)
    $stmtNotif = $pdo->prepare("
        INSERT INTO notifications (user_id, title, message, action_url)
        VALUES (:uid, :title, :msg, :url)
    ");
    $stmtNotif->execute([
        'uid'   => $job['employer_user_id'],
        'title' => 'New Applicant: ' . $job['title'],
        'msg'   => "{$seeker['first_name']} {$seeker['last_name']} applied for '{$job['title']}'.",
        'url'   => 'employer/applicants.php'
    ]);

    $pdo->commit();

    flash_set('success', 'Your application for "' . e($job['title']) . '" was successfully submitted!');
    redirect('job-seeker/applications.php');

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    flash_set('danger', 'Failed to submit application: ' . $e->getMessage());
    redirect('jobs/details.php?id=' . $jobId);
}
