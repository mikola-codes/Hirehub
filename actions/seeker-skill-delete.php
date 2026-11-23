<?php
// ========================================================
// HireHub - Action: Remove Skill Tag (Ownership Verified)
// ========================================================

require_once __DIR__ . '/../includes/auth-guard.php';
require_once __DIR__ . '/../includes/csrf.php';

require_role('seeker');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('job-seeker/profile.php');
}

csrf_verify();

$user = current_user();
$pdo  = getDBConnection();
$id   = (int)($_POST['id'] ?? 0);

try {
    $stmt = $pdo->prepare("
        DELETE ss FROM seeker_skills ss
        JOIN job_seeker_profiles jsp ON ss.seeker_id = jsp.id
        WHERE ss.id = :id AND jsp.user_id = :uid
    ");
    $stmt->execute(['id' => $id, 'uid' => $user['id']]);

    flash_set('success', 'Skill removed.');
} catch (Exception $e) {
    flash_set('danger', 'Failed to remove skill.');
}

redirect('job-seeker/profile.php#skills-section');
