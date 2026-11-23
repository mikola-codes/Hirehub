<?php
// ========================================================
// HireHub - Action: Delete Resume (Soft-Delete)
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
    // Soft-delete to preserve application history
    $stmt = $pdo->prepare("
        UPDATE resumes SET deleted_at = NOW(), is_default = 0
        WHERE id = :id AND seeker_id = :sid AND deleted_at IS NULL
    ");
    $stmt->execute(['id' => $id, 'sid' => $seekerId]);

    // If another resume exists, make it default
    $stmtNext = $pdo->prepare("SELECT id FROM resumes WHERE seeker_id = :sid AND deleted_at IS NULL ORDER BY uploaded_at DESC LIMIT 1");
    $stmtNext->execute(['sid' => $seekerId]);
    $nextId = $stmtNext->fetchColumn();

    if ($nextId) {
        $stmtUpNext = $pdo->prepare("UPDATE resumes SET is_default = 1 WHERE id = :nid");
        $stmtUpNext->execute(['nid' => $nextId]);
    }

    flash_set('success', 'Resume has been removed.');
} catch (Exception $e) {
    flash_set('danger', 'Failed to remove resume.');
}

redirect('job-seeker/resume.php');
