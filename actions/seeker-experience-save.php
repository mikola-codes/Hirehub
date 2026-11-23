<?php
// ========================================================
// HireHub - Action: Save Experience Entry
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

$stmtProf = $pdo->prepare("SELECT id FROM job_seeker_profiles WHERE user_id = :uid");
$stmtProf->execute(['uid' => $user['id']]);
$seekerId = (int)$stmtProf->fetchColumn();

$company     = trim($_POST['company'] ?? '');
$jobTitle    = trim($_POST['job_title'] ?? '');
$location    = trim($_POST['location'] ?? '');
$startDate   = $_POST['start_date'] ?? '';
$isCurrent   = isset($_POST['is_current']) ? 1 : 0;
$endDate     = $isCurrent ? null : ($_POST['end_date'] ?: null);
$description = trim($_POST['description'] ?? '');

if (empty($company) || empty($jobTitle) || empty($startDate)) {
    flash_set('danger', 'Please enter the company, position title, and start date.');
    redirect('job-seeker/profile.php#experience-section');
}

try {
    $stmt = $pdo->prepare("
        INSERT INTO seeker_experience (seeker_id, company, job_title, location, start_date, end_date, is_current, description)
        VALUES (:sid, :comp, :title, :loc, :start, :end, :curr, :desc)
    ");
    $stmt->execute([
        'sid'   => $seekerId,
        'comp'  => $company,
        'title' => $jobTitle,
        'loc'   => $location ?: null,
        'start' => $startDate,
        'end'   => $endDate,
        'curr'  => $isCurrent,
        'desc'  => $description ?: null
    ]);

    flash_set('success', 'Work experience successfully added.');
} catch (Exception $e) {
    flash_set('danger', 'Error adding work experience: ' . $e->getMessage());
}

redirect('job-seeker/profile.php#experience-section');
