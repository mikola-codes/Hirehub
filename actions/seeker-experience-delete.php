<?php
// ========================================================
// HireHub - Action: Delete Experience Entry (Ownership Verified)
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
        DELETE se FROM seeker_experience se
        JOIN job_seeker_profiles jsp ON se.seeker_id = jsp.id
        WHERE se.id = :id AND jsp.user_id = :uid
    ");
    $stmt->execute(['id' => $id, 'uid' => $user['id']]);

    flash_set('success', 'Work experience removed.');
} catch (Exception $e) {
    flash_set('danger', 'Failed to remove experience record.');
}

redirect('job-seeker/profile.php#experience-section');
