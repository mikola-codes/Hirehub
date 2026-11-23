<?php
// ========================================================
// HireHub - Action: Save Private Applicant Evaluation Note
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
$stmt = $pdo->prepare("SELECT id FROM employer_profiles WHERE user_id = :uid LIMIT 1");
$stmt->execute(['uid' => $user['id']]);
$profile = $stmt->fetch();

if (!$profile) {
    flash_set('danger', 'Employer profile not found.');
    redirect('employer/dashboard.php');
}

$appId = (int)($_POST['application_id'] ?? 0);
$note  = trim($_POST['note'] ?? '');

if (empty($note)) {
    flash_set('danger', 'Note content cannot be blank.');
    redirect("employer/applicant-details.php?id={$appId}");
}

// Verify application ownership
$stmtCheck = $pdo->prepare("
    SELECT a.id 
    FROM applications a
    JOIN jobs j ON a.job_id = j.id
    WHERE a.id = :aid AND j.employer_id = :eid
");
$stmtCheck->execute(['aid' => $appId, 'eid' => $profile['id']]);
if (!$stmtCheck->fetch()) {
    flash_set('danger', 'Unauthorized or invalid application.');
    redirect('employer/applicants.php');
}

try {
    $stmtInsert = $pdo->prepare("
        INSERT INTO application_notes (application_id, author_id, note, created_at)
        VALUES (:aid, :author, :note, NOW())
    ");
    $stmtInsert->execute([
        'aid'    => $appId,
        'author' => $user['id'],
        'note'   => $note
    ]);

    log_activity($user['id'], 'note_add', "Added private note to application #{$appId}");
    flash_set('success', 'Private evaluation note added successfully.');
} catch (PDOException $e) {
    flash_set('danger', 'Failed to save note: ' . $e->getMessage());
}

redirect("employer/applicant-details.php?id={$appId}");
