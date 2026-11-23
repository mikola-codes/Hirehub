<?php
// ========================================================
// HireHub - Action: School Affiliation Email Verification
// ========================================================

require_once __DIR__ . '/../includes/auth-guard.php';
require_once __DIR__ . '/../includes/csrf.php';

require_role('seeker');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('job-seeker/settings.php');
}

csrf_verify();

$user = current_user();
$pdo  = getDBConnection();

$stmtProf = $pdo->prepare("SELECT id FROM job_seeker_profiles WHERE user_id = :uid");
$stmtProf->execute(['uid' => $user['id']]);
$seekerId = (int)$stmtProf->fetchColumn();

$action = $_POST['action'] ?? '';

if ($action === 'request_code') {
    $schoolEmail = trim($_POST['school_email'] ?? '');

    if (!filter_var($schoolEmail, FILTER_VALIDATE_EMAIL)) {
        flash_set('danger', 'Please enter a valid school email address.');
        redirect('job-seeker/settings.php#school-badge');
    }

    // Generate simulated 6-digit verification code
    $code = str_pad((string)random_int(100000, 999999), 6, '0', STR_PAD_LEFT);

    $stmt = $pdo->prepare("
        INSERT INTO school_verifications (seeker_id, school_email, verification_code, is_verified)
        VALUES (:sid, :email, :code, 0)
        ON DUPLICATE KEY UPDATE school_email = :email, verification_code = :code, is_verified = 0
    ");
    $stmt->execute([
        'sid'   => $seekerId,
        'email' => $schoolEmail,
        'code'  => $code
    ]);

    // In-app alert showcasing code for local defense presentation
    flash_set('info', "Verification code sent to {$schoolEmail}! (For Capstone Defense: Your confirmation code is <strong>{$code}</strong>)");
    redirect('job-seeker/settings.php#school-badge');

} elseif ($action === 'verify_code') {
    $submittedCode = trim($_POST['verification_code'] ?? '');

    $stmt = $pdo->prepare("SELECT * FROM school_verifications WHERE seeker_id = :sid LIMIT 1");
    $stmt->execute(['sid' => $seekerId]);
    $ver = $stmt->fetch();

    if ($ver && $ver['verification_code'] === $submittedCode) {
        $pdo->beginTransaction();

        $stmtUp = $pdo->prepare("UPDATE school_verifications SET is_verified = 1, verified_at = NOW() WHERE seeker_id = :sid");
        $stmtUp->execute(['sid' => $seekerId]);

        $stmtProfUp = $pdo->prepare("UPDATE job_seeker_profiles SET is_school_affiliated = 1 WHERE id = :sid");
        $stmtProfUp->execute(['sid' => $seekerId]);

        $pdo->commit();

        flash_set('success', 'Congratulations! Your school affiliation has been verified. The verified campus badge is now displayed on your profile.');
    } else {
        flash_set('danger', 'Incorrect confirmation code. Please check and try again.');
    }

    redirect('job-seeker/settings.php#school-badge');
}

redirect('job-seeker/settings.php');
