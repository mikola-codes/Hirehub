<?php
// ========================================================
// HireHub - Action: User Login Handler
// ========================================================

require_once __DIR__ . '/../includes/auth-guard.php';
require_once __DIR__ . '/../includes/csrf.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('auth/login.php');
}

csrf_verify();

$email    = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

if (empty($email) || empty($password)) {
    flash_set('danger', 'Please enter both your email and password.');
    redirect('auth/login.php');
}

$pdo = getDBConnection();
$stmt = $pdo->prepare("SELECT * FROM users WHERE email = :email LIMIT 1");
$stmt->execute(['email' => $email]);
$user = $stmt->fetch();

// Constant-time comparison & generic error message (AUTH-02, Sec 11)
if (!$user || !password_verify($password, $user['password_hash'])) {
    flash_set('danger', 'Invalid email address or password.');
    redirect('auth/login.php');
}

if ($user['status'] === 'suspended') {
    flash_set('danger', 'Your account has been suspended by an administrator. Please contact support.');
    redirect('auth/login.php');
}

if ($user['status'] === 'inactive') {
    flash_set('warning', 'Your account is deactivated. Please contact support to reactivate your profile.');
    redirect('auth/login.php');
}

// Regenerate session ID to prevent Session Fixation
session_regenerate_id(true);

// Determine Display Name and Profile ID based on role
$displayName = 'User';
$profileId   = null;

if ($user['role'] === 'seeker') {
    $stmtProf = $pdo->prepare("SELECT id, first_name, last_name FROM job_seeker_profiles WHERE user_id = :uid LIMIT 1");
    $stmtProf->execute(['uid' => $user['id']]);
    $prof = $stmtProf->fetch();
    if ($prof) {
        $displayName = $prof['first_name'] . ' ' . $prof['last_name'];
        $profileId   = $prof['id'];
    }
} elseif ($user['role'] === 'employer') {
    $stmtEmp = $pdo->prepare("SELECT id, company_name FROM employer_profiles WHERE user_id = :uid LIMIT 1");
    $stmtEmp->execute(['uid' => $user['id']]);
    $emp = $stmtEmp->fetch();
    if ($emp) {
        $displayName = $emp['company_name'];
        $profileId   = $emp['id'];
    }
} elseif ($user['role'] === 'admin') {
    $displayName = 'Administrator';
}

// Populate authenticated session state
$_SESSION['user_id']    = (int)$user['id'];
$_SESSION['user_email'] = $user['email'];
$_SESSION['user_role']  = $user['role'];
$_SESSION['user_name']  = $displayName;
$_SESSION['user_theme'] = $user['theme_preference'];
$_SESSION['profile_id'] = $profileId;

log_activity('USER_LOGIN', 'Successful login for ' . $user['email']);

// Redirect by role
if ($user['role'] === 'admin') {
    redirect('admin/dashboard.php');
} elseif ($user['role'] === 'employer') {
    redirect('employer/dashboard.php');
} else {
    redirect('job-seeker/dashboard.php');
}
