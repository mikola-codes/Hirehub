<?php
// ========================================================
// HireHub - Authentication Guard & Session Management
// ========================================================

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';

// Configure hardened session cookies
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on',
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

/**
 * Checks if a user is currently authenticated.
 *
 * @return bool
 */
function is_logged_in(): bool {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Returns the current authenticated user's session payload.
 *
 * @return array|null
 */
function current_user(): ?array {
    if (!is_logged_in()) {
        return null;
    }
    return [
        'id'               => $_SESSION['user_id'],
        'email'            => $_SESSION['user_email'] ?? '',
        'role'             => $_SESSION['user_role'] ?? '',
        'name'             => $_SESSION['user_name'] ?? 'User',
        'theme_preference' => $_SESSION['user_theme'] ?? 'system',
        'profile_id'       => $_SESSION['profile_id'] ?? null,
    ];
}

/**
 * Requires the user to be logged in. Redirects to login if unauthenticated.
 *
 * @return void
 */
function require_login(): void {
    if (!is_logged_in()) {
        flash_set('warning', 'Please log in to access this page.');
        redirect('auth/login.php');
    }
}

/**
 * Enforces role-based access control.
 *
 * @param string|array $roles Single role or array of allowed roles ('seeker', 'employer', 'admin')
 * @return void
 */
function require_role($roles): void {
    require_login();

    $allowed = is_array($roles) ? $roles : [$roles];
    $currentRole = $_SESSION['user_role'] ?? '';

    if (!in_array($currentRole, $allowed, true)) {
        http_response_code(403);
        echo "<div style='text-align:center; padding:50px; font-family:sans-serif;'>
                <h2>403 - Unauthorized Access</h2>
                <p>You do not have permission to view this resource.</p>
                <a href='" . base_url() . "'>Return to Homepage</a>
              </div>";
        exit;
    }
}

/**
 * Restricts access to guests/visitors only (e.g. login and registration pages).
 *
 * @return void
 */
function require_guest(): void {
    if (is_logged_in()) {
        $role = $_SESSION['user_role'] ?? '';
        if ($role === 'admin') {
            redirect('admin/dashboard.php');
        } elseif ($role === 'employer') {
            redirect('employer/dashboard.php');
        } else {
            redirect('job-seeker/dashboard.php');
        }
    }
}

/**
 * Audits an activity to the activity_logs table [Could Tier].
 *
 * @param string $action
 * @param string|null $details
 * @return void
 */
function log_activity(string $action, ?string $details = null): void {
    try {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare("
            INSERT INTO activity_logs (user_id, action, details, ip_address, user_agent)
            VALUES (:user_id, :action, :details, :ip, :ua)
        ");
        $stmt->execute([
            'user_id' => $_SESSION['user_id'] ?? null,
            'action'  => $action,
            'details' => $details,
            'ip'      => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
            'ua'      => $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown'
        ]);
    } catch (Exception $e) {
        // Silently fail activity logging so it never breaks core workflows
    }
}
