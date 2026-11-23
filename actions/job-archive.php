<?php
// ========================================================
// HireHub - Action: Archive or Close Job
// ========================================================
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/auth-guard.php';

require_role('employer');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('employer/jobs.php');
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

$jobId  = (int)($_POST['job_id'] ?? 0);
$action = trim($_POST['job_action'] ?? 'close'); // 'close' or 'archive'

// Check job ownership
$stmtJob = $pdo->prepare("SELECT * FROM jobs WHERE id = :id AND employer_id = :eid");
$stmtJob->execute(['id' => $jobId, 'eid' => $profile['id']]);
$job = $stmtJob->fetch();

if (!$job) {
    flash_set('danger', 'Job posting not found or unauthorized.');
    redirect('employer/jobs.php');
}

try {
    if ($action === 'archive') {
        $stmtUpdate = $pdo->prepare("
            UPDATE jobs 
            SET archived_at = NOW(),
                status = 'closed',
                updated_at = NOW()
            WHERE id = :id AND employer_id = :eid
        ");
        $stmtUpdate->execute(['id' => $jobId, 'eid' => $profile['id']]);
        flash_set('info', "Job posting '{$job['title']}' has been moved to archives.");
        log_activity($user['id'], 'job_archive', "Archived job #{$jobId}: {$job['title']}");
    } else {
        $stmtUpdate = $pdo->prepare("
            UPDATE jobs 
            SET status = 'closed',
                updated_at = NOW()
            WHERE id = :id AND employer_id = :eid
        ");
        $stmtUpdate->execute(['id' => $jobId, 'eid' => $profile['id']]);
        flash_set('info', "Job posting '{$job['title']}' is now closed to new applications.");
        log_activity($user['id'], 'job_close', "Closed job #{$jobId}: {$job['title']}");
    }
} catch (PDOException $e) {
    flash_set('danger', 'Failed to update job status: ' . $e->getMessage());
}

redirect('employer/jobs.php');
