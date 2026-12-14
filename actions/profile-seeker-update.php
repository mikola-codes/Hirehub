<?php
// ========================================================
// HireHub - Action: Update Seeker Profile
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

$firstName      = trim($_POST['first_name'] ?? '');
$lastName       = trim($_POST['last_name'] ?? '');
$headline       = trim($_POST['headline'] ?? '');
$phone          = trim($_POST['phone'] ?? '');
$gender         = $_POST['gender'] ?? null;
$location       = trim($_POST['location'] ?? '');
$schoolName     = trim($_POST['school_name'] ?? '');
$isAffiliated   = isset($_POST['is_school_affiliated']) ? 1 : 0;
$bio            = trim($_POST['bio'] ?? '');

if (empty($firstName) || empty($lastName)) {
    flash_set('danger', 'First and last name are required.');
    redirect('job-seeker/profile.php');
}

// Handle optional profile photo upload
if (!empty($_FILES['profile_photo']['name']) && $_FILES['profile_photo']['error'] === UPLOAD_ERR_OK) {
    $allowed = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp'];
    $mime = mime_content_type($_FILES['profile_photo']['tmp_name']);
    if (isset($allowed[$mime]) && $_FILES['profile_photo']['size'] <= 2 * 1024 * 1024) {
        $avatarDir = __DIR__ . '/../assets/uploads/avatars/';
        if (!is_dir($avatarDir)) {
            mkdir($avatarDir, 0775, true);
        }
        foreach (glob($avatarDir . 'seeker_' . (int)$user['id'] . '.*') ?: [] as $oldFile) {
            @unlink($oldFile);
        }
        $filename = 'seeker_' . (int)$user['id'] . '.' . $allowed[$mime];
        move_uploaded_file($_FILES['profile_photo']['tmp_name'], $avatarDir . $filename);
    }
}

if (!in_array($gender, ['male', 'female', 'prefer_not_to_say', 'other', ''], true)) {
    $gender = null;
}

try {
    $stmt = $pdo->prepare("
        UPDATE job_seeker_profiles SET
            first_name = :first_name,
            last_name = :last_name,
            headline = :headline,
            phone = :phone,
            gender = :gender,
            location = :location,
            school_name = :school_name,
            is_school_affiliated = :is_school_affiliated,
            bio = :bio
        WHERE user_id = :uid
    ");
    $stmt->execute([
        'first_name'           => $firstName,
        'last_name'            => $lastName,
        'headline'             => $headline ?: null,
        'phone'                => $phone ?: null,
        'gender'               => $gender ?: null,
        'location'             => $location ?: null,
        'school_name'          => $schoolName ?: null,
        'is_school_affiliated' => $isAffiliated,
        'bio'                  => $bio ?: null,
        'uid'                  => $user['id']
    ]);

    $_SESSION['user_name'] = $firstName . ' ' . $lastName;

    flash_set('success', 'Your profile details have been successfully updated.');
} catch (Exception $e) {
    flash_set('danger', 'Failed to update profile: ' . $e->getMessage());
}

redirect('job-seeker/profile.php');
