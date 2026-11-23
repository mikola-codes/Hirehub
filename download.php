<?php
// ========================================================
// HireHub - Secure Authorized File Delivery Controller
// ========================================================

require_once __DIR__ . '/includes/auth-guard.php';

require_login();

$user = current_user();
$type = $_GET['type'] ?? '';
$id   = (int)($_GET['id'] ?? 0);

if (!$type || !$id) {
    http_response_code(400);
    die('Invalid file download request parameters.');
}

$pdo = getDBConnection();

if ($type === 'resume') {
    // 1. Fetch resume record
    $stmt = $pdo->prepare("SELECT * FROM resumes WHERE id = :id");
    $stmt->execute(['id' => $id]);
    $resume = $stmt->fetch();

    if (!$resume) {
        http_response_code(404);
        die('Resume document not found.');
    }

    $isAuthorized = false;

    // Check A: Is requester the job seeker owner?
    if ($user['role'] === 'seeker') {
        $stmtOwner = $pdo->prepare("SELECT id FROM job_seeker_profiles WHERE user_id = :uid");
        $stmtOwner->execute(['uid' => $user['id']]);
        $seekerProfile = $stmtOwner->fetch();
        if ($seekerProfile && (int)$seekerProfile['id'] === (int)$resume['seeker_id']) {
            $isAuthorized = true;
        }
    }

    // Check B: Is requester an employer who received an application with this resume?
    if (!$isAuthorized && $user['role'] === 'employer') {
        $stmtApp = $pdo->prepare("
            SELECT a.id FROM applications a
            JOIN jobs j ON a.job_id = j.id
            JOIN employer_profiles ep ON j.employer_id = ep.id
            WHERE a.resume_id = :resume_id AND ep.user_id = :uid
            LIMIT 1
        ");
        $stmtApp->execute([
            'resume_id' => $resume['id'],
            'uid'       => $user['id']
        ]);
        if ($stmtApp->fetch()) {
            $isAuthorized = true;
        }
    }

    // Check C: Administrator
    if ($user['role'] === 'admin') {
        $isAuthorized = true;
    }

    if (!$isAuthorized) {
        http_response_code(403);
        die('Access denied: You are not authorized to view or download this resume.');
    }

    $filePath = __DIR__ . '/private_uploads/resumes/' . basename($resume['stored_filename']);
    $downloadName = $resume['original_filename'];

} elseif ($type === 'employer_doc') {
    // 2. Fetch employer document record
    $stmt = $pdo->prepare("SELECT * FROM employer_documents WHERE id = :id");
    $stmt->execute(['id' => $id]);
    $doc = $stmt->fetch();

    if (!$doc) {
        http_response_code(404);
        die('Employer verification document not found.');
    }

    $isAuthorized = false;

    // Check A: Is requester the employer owner?
    if ($user['role'] === 'employer') {
        $stmtEmp = $pdo->prepare("SELECT id FROM employer_profiles WHERE user_id = :uid");
        $stmtEmp->execute(['uid' => $user['id']]);
        $empProfile = $stmtEmp->fetch();
        if ($empProfile && (int)$empProfile['id'] === (int)$doc['employer_id']) {
            $isAuthorized = true;
        }
    }

    // Check B: Administrator
    if ($user['role'] === 'admin') {
        $isAuthorized = true;
    }

    if (!$isAuthorized) {
        http_response_code(403);
        die('Access denied: You are not authorized to view this company document.');
    }

    $filePath = __DIR__ . '/private_uploads/employer-docs/' . basename($doc['stored_filename']);
    $downloadName = $doc['original_filename'];

} else {
    http_response_code(400);
    die('Unsupported download document type.');
}

// Verify physical file existence
if (!file_exists($filePath)) {
    http_response_code(404);
    die('The requested file is no longer available on disk.');
}

// Serve file with strict binary headers
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mimeType = finfo_file($finfo, $filePath) ?: 'application/pdf';
finfo_close($finfo);

header('Content-Type: ' . $mimeType);
header('Content-Disposition: inline; filename="' . str_replace('"', '', $downloadName) . '"');
header('Content-Length: ' . filesize($filePath));
header('Cache-Control: private, max-age=0, must-revalidate');
header('Pragma: public');

// Stream file
readfile($filePath);
exit;
