<?php
// ========================================================
// HireHub - Action: Bookmark / Save Job Toggle (SEEK-05)
// ========================================================

require_once __DIR__ . '/../includes/auth-guard.php';
require_once __DIR__ . '/../includes/csrf.php';

require_role('seeker');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('jobs/index.php');
}

csrf_verify();

$user  = current_user();
$pdo   = getDBConnection();
$jobId = (int)($_POST['job_id'] ?? 0);

$stmtProf = $pdo->prepare("SELECT id FROM job_seeker_profiles WHERE user_id = :uid");
$stmtProf->execute(['uid' => $user['id']]);
$seekerId = (int)$stmtProf->fetchColumn();

// Toggle saved state
$stmtCheck = $pdo->prepare("SELECT id FROM saved_jobs WHERE seeker_id = :sid AND job_id = :jid");
$stmtCheck->execute(['sid' => $seekerId, 'jid' => $jobId]);
$saved = $stmtCheck->fetch();

if ($saved) {
    $stmtDel = $pdo->prepare("DELETE FROM saved_jobs WHERE id = :id");
    $stmtDel->execute(['id' => $saved['id']]);
    flash_set('info', 'Job removed from your bookmarks.');
} else {
    $stmtIns = $pdo->prepare("INSERT INTO saved_jobs (seeker_id, job_id) VALUES (:sid, :jid)");
    $stmtIns->execute(['sid' => $seekerId, 'jid' => $jobId]);
    flash_set('success', 'Job bookmarked to your Saved Jobs.');
}

$referer = $_SERVER['HTTP_REFERER'] ?? base_url('jobs/details.php?id=' . $jobId);
header("Location: $referer");
exit;
