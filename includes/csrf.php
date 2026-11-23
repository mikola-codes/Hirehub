<?php
// ========================================================
// HireHub - CSRF (Cross-Site Request Forgery) Protection
// ========================================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Returns or generates a cryptographically secure CSRF token.
 *
 * @return string
 */
function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Generates an HTML hidden input tag with the CSRF token.
 *
 * @return string
 */
function csrf_field(): string {
    $token = htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8');
    return "<input type=\"hidden\" name=\"csrf_token\" value=\"{$token}\">";
}

/**
 * Verifies that the submitted CSRF token matches the session token.
 * Terminates execution with HTTP 403 if invalid.
 *
 * @return void
 */
function csrf_verify(): void {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $submitted = $_POST['csrf_token'] ?? '';
        $sessionToken = $_SESSION['csrf_token'] ?? '';

        if (empty($submitted) || empty($sessionToken) || !hash_equals($sessionToken, $submitted)) {
            http_response_code(403);
            die('Invalid CSRF security token. Please refresh the page and try again.');
        }
    }
}
