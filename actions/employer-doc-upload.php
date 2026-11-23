<?php
// ========================================================
// HireHub - Action: Upload Employer Verification Document
// ========================================================
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/auth-guard.php';

require_role('employer');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('employer/verification.php');
}

csrf_verify();

$user = current_user();
$pdo  = getDBConnection();

// Fetch employer profile record
$stmt = $pdo->prepare("SELECT * FROM employer_profiles WHERE user_id = :uid LIMIT 1");
$stmt->execute(['uid' => $user['id']]);
$profile = $stmt->fetch();

if (!$profile) {
    flash_set('danger', 'Employer profile not found.');
    redirect('employer/dashboard.php');
}

$documentType = trim($_POST['document_type'] ?? '');
$validDocTypes = [
    'SEC / DTI Registration Certificate',
    'BIR Certificate of Registration (Form 2303)',
    'Mayor\'s / Business Permit',
    'Other Proof of Business'
];

if (!in_array($documentType, $validDocTypes)) {
    flash_set('danger', 'Please select a valid document classification.');
    redirect('employer/verification.php');
}

if (!isset($_FILES['document']) || $_FILES['document']['error'] !== UPLOAD_ERR_OK) {
    flash_set('danger', 'Please select a valid PDF or image document to upload.');
    redirect('employer/verification.php');
}

$fileTmp   = $_FILES['document']['tmp_name'];
$fileSize  = $_FILES['document']['size'];
$fileName  = $_FILES['document']['name'];
$ext       = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
$allowedExts = ['pdf', 'jpg', 'jpeg', 'png'];

if ($fileSize > 5 * 1024 * 1024) {
    flash_set('danger', 'File size exceeds the 5MB maximum limit.');
    redirect('employer/verification.php');
}

$finfo    = finfo_open(FILEINFO_MIME_TYPE);
$mimeType = finfo_file($finfo, $fileTmp);
finfo_close($finfo);

$allowedMimes = ['application/pdf', 'image/jpeg', 'image/png'];
if (!in_array($mimeType, $allowedMimes) || !in_array($ext, $allowedExts)) {
    flash_set('danger', 'Invalid document format. Only PDF, JPG, and PNG files are allowed.');
    redirect('employer/verification.php');
}

$uploadDir = __DIR__ . '/../private_uploads/employer-docs/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

$storedFilename = 'emp_doc_' . $profile['id'] . '_' . bin2hex(random_bytes(10)) . '.' . $ext;
$targetPath = $uploadDir . $storedFilename;

if (!move_uploaded_file($fileTmp, $targetPath)) {
    flash_set('danger', 'Failed to securely store document on server.');
    redirect('employer/verification.php');
}

try {
    $pdo->beginTransaction();

    $stmtInsert = $pdo->prepare("
        INSERT INTO employer_documents (
            employer_id, document_type, stored_filename, original_filename, file_size, review_status, uploaded_at
        ) VALUES (
            :eid, :doctype, :stored, :orig, :size, 'pending', NOW()
        )
    ");
    $stmtInsert->execute([
        'eid'     => $profile['id'],
        'doctype' => $documentType,
        'stored'  => $storedFilename,
        'orig'    => $fileName,
        'size'    => $fileSize
    ]);

    // Update employer profile status to pending if currently unverified or rejected
    if ($profile['verification_status'] === 'unverified' || $profile['verification_status'] === 'rejected') {
        $stmtUpdateProfile = $pdo->prepare("
            UPDATE employer_profiles 
            SET verification_status = 'pending',
                rejection_reason = NULL,
                updated_at = NOW()
            WHERE id = :id
        ");
        $stmtUpdateProfile->execute(['id' => $profile['id']]);
    }

    $pdo->commit();

    log_activity($user['id'], 'document_upload', "Uploaded verification document: {$documentType}");
    flash_set('success', 'Verification document uploaded successfully and queued for administrative review.');
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if (file_exists($targetPath)) {
        unlink($targetPath);
    }
    flash_set('danger', 'Failed to record document: ' . $e->getMessage());
}

redirect('employer/verification.php');
