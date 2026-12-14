<?php
// ========================================================
// HireHub - Export Employer Applicants to CSV
// ========================================================
require_once __DIR__ . '/../includes/auth-guard.php';
require_once __DIR__ . '/../includes/functions.php';

require_role('employer');
$user = current_user();
$pdo = getDBConnection();

$stmtEmp = $pdo->prepare("SELECT id FROM employer_profiles WHERE user_id = :uid LIMIT 1");
$stmtEmp->execute(['uid' => $user['id']]);
$employer = $stmtEmp->fetch();
$employerId = $employer ? (int)$employer['id'] : 0;

$stmt = $pdo->prepare("
    SELECT a.id AS application_id, j.title AS job_title,
           jsp.first_name, jsp.last_name, u.email,
           a.status, a.applied_at
    FROM applications a
    JOIN jobs j ON a.job_id = j.id
    JOIN job_seeker_profiles jsp ON a.seeker_id = jsp.id
    JOIN users u ON jsp.user_id = u.id
    WHERE j.employer_id = :eid
    ORDER BY a.applied_at DESC
");
$stmt->execute(['eid' => $employerId]);
$rows = $stmt->fetchAll();

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="hirehub_applicants_' . date('Y-m-d') . '.csv"');

$out = fopen('php://output', 'w');
fputcsv($out, ['Application ID', 'Job Title', 'First Name', 'Last Name', 'Email', 'Status', 'Applied At']);
foreach ($rows as $r) {
    fputcsv($out, [
        $r['application_id'],
        $r['job_title'],
        $r['first_name'],
        $r['last_name'],
        $r['email'],
        ucfirst(str_replace('_', ' ', $r['status'])),
        $r['applied_at'],
    ]);
}
fclose($out);
exit;
