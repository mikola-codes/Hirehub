<?php
// ========================================================
// HireHub - Action: Update Employer Profile
// ========================================================
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/auth-guard.php';

require_role('employer');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('employer/profile.php');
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

$companyName = trim($_POST['company_name'] ?? '');
$tagline     = trim($_POST['tagline'] ?? '');
$industry    = trim($_POST['industry'] ?? '');
$companySize = trim($_POST['company_size'] ?? '');
$website     = trim($_POST['website'] ?? '');
$location    = trim($_POST['location'] ?? '');
$description = trim($_POST['description'] ?? '');

if (empty($companyName)) {
    flash_set('danger', 'Company name is required.');
    redirect('employer/profile.php');
}

// Handle Logo Upload if provided
$logoPath = $profile['logo']; // retain current by default
if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
    $fileTmp   = $_FILES['logo']['tmp_name'];
    $fileSize  = $_FILES['logo']['size'];
    $fileName  = $_FILES['logo']['name'];
    $ext       = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
    $allowed   = ['jpg', 'jpeg', 'png', 'webp', 'svg'];

    if ($fileSize > 2 * 1024 * 1024) {
        flash_set('danger', 'Logo file size exceeds the 2MB limit.');
        redirect('employer/profile.php');
    }

    $finfo    = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $fileTmp);
    finfo_close($finfo);

    $allowedMimes = ['image/jpeg', 'image/png', 'image/webp', 'image/svg+xml'];
    if (!in_array($mimeType, $allowedMimes) || !in_array($ext, $allowed)) {
        flash_set('danger', 'Invalid logo format. Only JPG, PNG, WEBP, and SVG images are allowed.');
        redirect('employer/profile.php');
    }

    $newFileName = 'logo_' . $profile['id'] . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
    $targetDir   = __DIR__ . '/../assets/uploads/logos/';
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0755, true);
    }
    $targetPath  = $targetDir . $newFileName;

    if (move_uploaded_file($fileTmp, $targetPath)) {
        $logoPath = 'assets/uploads/logos/' . $newFileName;
    }
}

try {
    $stmtUpdate = $pdo->prepare("
        UPDATE employer_profiles
        SET company_name = :company_name,
            tagline      = :tagline,
            industry     = :industry,
            company_size = :company_size,
            website      = :website,
            location     = :location,
            description  = :description,
            logo         = :logo,
            updated_at   = NOW()
        WHERE id = :id
    ");

    $stmtUpdate->execute([
        'company_name' => $companyName,
        'tagline'      => $tagline ?: null,
        'industry'     => $industry ?: null,
        'company_size' => $companySize ?: null,
        'website'      => $website ?: null,
        'location'     => $location ?: null,
        'description'  => $description ?: null,
        'logo'         => $logoPath,
        'id'           => $profile['id']
    ]);

    log_activity($user['id'], 'profile_update', 'Updated company profile for ' . $companyName);
    flash_set('success', 'Company profile updated successfully.');
} catch (PDOException $e) {
    flash_set('danger', 'Failed to update company profile: ' . $e->getMessage());
}

redirect('employer/profile.php');
