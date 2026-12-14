<?php
// ========================================================
// HireHub - Export Platform Users to CSV (Admin)
// ========================================================
require_once __DIR__ . '/../includes/auth-guard.php';
require_once __DIR__ . '/../includes/functions.php';

require_role('admin');
$pdo = getDBConnection();

$stmt = $pdo->query("
    SELECT id, name, email, role, status, created_at
    FROM users
    ORDER BY created_at DESC
");
$rows = $stmt->fetchAll();

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="hirehub_users_' . date('Y-m-d') . '.csv"');

$out = fopen('php://output', 'w');
fputcsv($out, ['User ID', 'Name', 'Email', 'Role', 'Status', 'Created At']);
foreach ($rows as $r) {
    fputcsv($out, [
        $r['id'],
        $r['name'],
        $r['email'],
        ucfirst($r['role']),
        ucfirst($r['status']),
        $r['created_at'],
    ]);
}
fclose($out);
exit;
