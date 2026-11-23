<?php
// ========================================================
// HireHub - Action: Upload PDF Resume
// ========================================================

require_once __DIR__ . '/../includes/auth-guard.php';
require_once __DIR__ . '/../includes/csrf.php';

require_role('seeker');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('job-seeker/resume.php');
}

csrf_verify();

$user = current_user();
$pdo  = getDBConnection();

$stmtProf = $pdo->prepare("SELECT id FROM job_seeker_profiles WHERE user_id = :uid");
$stmtProf->execute(['uid' => $user['id']]);
$seekerId = (int)$stmtProf->fetchColumn();

$fileTitle = trim($_POST['file_title'] ?? '');

if (empty($_FILES['resume_file']) || $_FILES['resume_file']['error'] !== UPLOAD_ERR_OK) {
    flash_set('danger', 'Please select a valid PDF file to upload.');
    redirect('job-seeker/resume.php');
}

$file = $_FILES['resume_file'];

// 1. Strict Size Check (5MB max)
$maxSize = 5 * 1024 * 1024; // 5242880 bytes
if ($file['size'] > $maxSize) {
    flash_set('danger', 'The uploaded file exceeds the 5MB size limit.');
    redirect('job-seeker/resume.php');
}

// 2. Strict MIME Type Validation using finfo (Not extension)
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mimeType = finfo_file($finfo, $file['tmp_name']);
finfo_close($finfo);

if ($mimeType !== 'application/pdf') {
    flash_set('danger', 'Invalid file type. Only standard PDF (.pdf) documents are accepted.');
    redirect('job-seeker/resume.php');
}

// 3. Generate randomized, safe stored filename
$originalName = basename($file['name']);
$storedName   = 'res_' . bin2hex(random_bytes(16)) . '.pdf';
$targetDir    = __DIR__ . '/../private_uploads/resumes/';

if (!is_dir($targetDir)) {
    mkdir($targetDir, 0755, true);
}

$destination = $targetDir . $storedName;

if (!move_uploaded_file($file['tmp_name'], $destination)) {
    flash_set('danger', 'Failed to store resume on server. Please try again.');
    redirect('job-seeker/resume.php');
}

// 4. Save metadata to database
try {
    // Check if user already has an active resume
    $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM resumes WHERE seeker_id = :sid AND deleted_at IS NULL");
    $stmtCount->execute(['sid' => $seekerId]);
    $existingCount = (int)$stmtCount->fetchColumn();

    $isDefault = ($existingCount === 0) ? 1 : 0;

    $stmt = $pdo->prepare("
        INSERT INTO resumes (seeker_id, file_title, stored_filename, original_filename, file_size, is_default)
        VALUES (:sid, :title, :stored, :orig, :size, :def)
    ");
    $stmt->execute([
        'sid'    => $seekerId,
        'title'  => $fileTitle ?: $originalName,
        'stored' => $storedName,
        'orig'   => $originalName,
        'size'   => $file['size'],
        'def'    => $isDefault
    ]);

    flash_set('success', 'Resume uploaded successfully.');
} catch (Exception $e) {
    // Clean up file if database insert failed
    @unlink($destination);
    flash_set('danger', 'Failed to record resume in database: ' . $e->getMessage());
}

redirect('job-seeker/resume.php');
