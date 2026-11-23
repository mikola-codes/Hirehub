<?php
// ========================================================
// HireHub - Action: Add Skill Tag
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

$skill = trim($_POST['skill_name'] ?? '');

if (!empty($skill)) {
    try {
        // Prevent duplicate skill tag for same seeker
        $stmtCheck = $pdo->prepare("SELECT id FROM seeker_skills WHERE seeker_id = :sid AND LOWER(skill_name) = LOWER(:sname)");
        $stmtCheck->execute(['sid' => $seekerId, 'sname' => $skill]);
        if (!$stmtCheck->fetch()) {
            $stmt = $pdo->prepare("INSERT INTO seeker_skills (seeker_id, skill_name) VALUES (:sid, :sname)");
            $stmt->execute(['sid' => $seekerId, 'sname' => $skill]);
            flash_set('success', 'Skill "' . e($skill) . '" added.');
        } else {
            flash_set('info', 'Skill already listed in your profile.');
        }
    } catch (Exception $e) {
        flash_set('danger', 'Error adding skill.');
    }
}

redirect('job-seeker/profile.php#skills-section');
