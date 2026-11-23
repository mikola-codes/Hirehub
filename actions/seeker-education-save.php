<?php
// ========================================================
// HireHub - Action: Save Education Entry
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

// Get Seeker Profile ID
$stmtProf = $pdo->prepare("SELECT id FROM job_seeker_profiles WHERE user_id = :uid");
$stmtProf->execute(['uid' => $user['id']]);
$seekerId = (int)$stmtProf->fetchColumn();

$institution  = trim($_POST['institution'] ?? '');
$degree       = trim($_POST['degree'] ?? '');
$fieldOfStudy = trim($_POST['field_of_study'] ?? '');
$startYear    = (int)($_POST['start_year'] ?? date('Y'));
$isCurrent    = isset($_POST['is_current']) ? 1 : 0;
$endYear      = $isCurrent ? null : (int)($_POST['end_year'] ?? date('Y'));

if (empty($institution) || empty($degree) || empty($startYear)) {
    flash_set('danger', 'Please enter the institution, degree, and starting year.');
    redirect('job-seeker/profile.php#education-section');
}

try {
    $stmt = $pdo->prepare("
        INSERT INTO seeker_education (seeker_id, institution, degree, field_of_study, start_year, end_year, is_current)
        VALUES (:sid, :inst, :deg, :field, :start, :end, :curr)
    ");
    $stmt->execute([
        'sid'   => $seekerId,
        'inst'  => $institution,
        'deg'   => $degree,
        'field' => $fieldOfStudy ?: null,
        'start' => $startYear,
        'end'   => $endYear,
        'curr'  => $isCurrent
    ]);

    flash_set('success', 'Education entry successfully added.');
} catch (Exception $e) {
    flash_set('danger', 'Error adding education entry: ' . $e->getMessage());
}

redirect('job-seeker/profile.php#education-section');
