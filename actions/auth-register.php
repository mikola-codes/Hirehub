<?php
// ========================================================
// HireHub - Action: User Registration Handler
// ========================================================

require_once __DIR__ . '/../includes/auth-guard.php';
require_once __DIR__ . '/../includes/csrf.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('auth/register.php');
}

csrf_verify();

$role            = trim($_POST['role'] ?? 'seeker');
$email           = trim($_POST['email'] ?? '');
$password        = $_POST['password'] ?? '';
$passwordConfirm = $_POST['password_confirm'] ?? '';
$privacyConsent  = $_POST['privacy_consent'] ?? '0';

// 1. Mandatory Data Privacy Act (RA 10173) Consent Check
if ($privacyConsent !== '1') {
    flash_set('danger', 'You must agree to the Data Privacy Act (RA 10173) terms to register.');
    redirect('auth/register.php');
}

// 2. Input Validations
if (!in_array($role, ['seeker', 'employer'], true)) {
    flash_set('danger', 'Invalid account type selected.');
    redirect('auth/register.php');
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    flash_set('danger', 'Please enter a valid email address.');
    redirect('auth/register.php');
}

if (strlen($password) < 8) {
    flash_set('danger', 'Password must be at least 8 characters long.');
    redirect('auth/register.php');
}

if ($password !== $passwordConfirm) {
    flash_set('danger', 'Passwords do not match. Please re-enter.');
    redirect('auth/register.php');
}

$pdo = getDBConnection();

// 3. Check for existing email
$stmtCheck = $pdo->prepare("SELECT id FROM users WHERE email = :email LIMIT 1");
$stmtCheck->execute(['email' => $email]);
if ($stmtCheck->fetch()) {
    flash_set('danger', 'An account with that email address already exists.');
    redirect('auth/register.php');
}

// 4. Role-Specific Field Validations
$firstName   = trim($_POST['first_name'] ?? '');
$lastName    = trim($_POST['last_name'] ?? '');
$companyName = trim($_POST['company_name'] ?? '');
$industry    = trim($_POST['industry'] ?? 'Information Technology');

if ($role === 'seeker' && (empty($firstName) || empty($lastName))) {
    flash_set('danger', 'Please provide your first and last name.');
    redirect('auth/register.php');
}

if ($role === 'employer' && empty($companyName)) {
    flash_set('danger', 'Please provide your company name.');
    redirect('auth/register.php');
}

// 5. Database Insertion within Transaction
try {
    $pdo->beginTransaction();

    $passwordHash = password_hash($password, PASSWORD_BCRYPT);

    $stmtUser = $pdo->prepare("
        INSERT INTO users (email, password_hash, role, status, consent_at)
        VALUES (:email, :hash, :role, 'active', NOW())
    ");
    $stmtUser->execute([
        'email' => $email,
        'hash'  => $passwordHash,
        'role'  => $role
    ]);
    $userId = (int)$pdo->lastInsertId();

    $profileId = null;
    $displayName = '';

    if ($role === 'seeker') {
        $stmtProf = $pdo->prepare("
            INSERT INTO job_seeker_profiles (user_id, first_name, last_name)
            VALUES (:uid, :first, :last)
        ");
        $stmtProf->execute([
            'uid'   => $userId,
            'first' => $firstName,
            'last'  => $lastName
        ]);
        $profileId = (int)$pdo->lastInsertId();
        $displayName = $firstName . ' ' . $lastName;
    } else {
        $stmtEmp = $pdo->prepare("
            INSERT INTO employer_profiles (user_id, company_name, company_email, industry, verification_status)
            VALUES (:uid, :name, :cemail, :ind, 'unverified')
        ");
        $stmtEmp->execute([
            'uid'    => $userId,
            'name'   => $companyName,
            'cemail' => $email,
            'ind'    => $industry
        ]);
        $profileId = (int)$pdo->lastInsertId();
        $displayName = $companyName;
    }

    $pdo->commit();

    // Auto-login newly registered user
    session_regenerate_id(true);
    $_SESSION['user_id']    = $userId;
    $_SESSION['user_email'] = $email;
    $_SESSION['user_role']  = $role;
    $_SESSION['user_name']  = $displayName;
    $_SESSION['user_theme'] = 'system';
    $_SESSION['profile_id'] = $profileId;

    log_activity('USER_REGISTER', "New account registered as {$role}: {$email}");

    if ($role === 'employer') {
        flash_set('success', 'Registration successful! Welcome to HireHub. Please complete your company verification.');
        redirect('employer/verification.php');
    } else {
        flash_set('success', 'Welcome to HireHub! Complete your profile and upload your resume to start applying.');
        redirect('job-seeker/profile.php');
    }

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    flash_set('danger', 'Registration failed: ' . $e->getMessage());
    redirect('auth/register.php');
}
