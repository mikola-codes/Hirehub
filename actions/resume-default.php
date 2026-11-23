<?php
// ========================================================
// HireHub - Action: Set Default Resume
// ========================================================

require_once __DIR__ . '/../includes/auth-guard.php';
require_once __DIR__ . '/../includes/csrf.php';

require_role('seeker');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('job-seeker/resume.php');
}

csrf_verify();

$user = current_user();
$pdo  = getDBConnection();
$id   = (int)($_POST['id'] ?? 0);

$stmtProf = $pdo->prepare("SELECT id FROM job_seeker_profiles WHERE user_id = :uid");
$stmtProf->execute(['uid' => $user['id']]);
$seekerId = (int)$stmtProf->fetchColumn();

try {
    $pdo->beginTransaction();

    // Reset all resumes for this seeker to not default
    $stmtReset = $pdo->prepare("UPDATE resumes SET is_default = 0 WHERE seeker_id = :sid");
    $stmtReset->execute(['sid' => $seekerId]);

    // Set selected resume to default
    $stmtSet = $pdo->prepare("UPDATE resumes SET is_default = 1 WHERE id = :id AND seeker_id = :sid AND deleted_at IS NULL");
    $stmtSet->execute(['id' => $id, 'sid' => $seekerId]);

    $pdo->commit();
    flash_set('success', 'Default resume updated.');
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    flash_set('danger', 'Failed to update default resume.');
}

redirect('job-seeker/resume.php');
