<?php
// ========================================================
// HireHub - Action: Delete Education Entry (Ownership Verified)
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
    // Strictly verify record ownership
    $stmt = $pdo->prepare("
        DELETE se FROM seeker_education se
        JOIN job_seeker_profiles jsp ON se.seeker_id = jsp.id
        WHERE se.id = :id AND jsp.user_id = :uid
    ");
    $stmt->execute(['id' => $id, 'uid' => $user['id']]);

    flash_set('success', 'Education entry removed.');
} catch (Exception $e) {
    flash_set('danger', 'Failed to remove education entry.');
}

redirect('job-seeker/profile.php#education-section');
