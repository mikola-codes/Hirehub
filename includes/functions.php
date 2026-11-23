<?php
// ========================================================
// HireHub - Core Helper Functions & Formatting
// ========================================================

/**
 * Escapes HTML entities to prevent Cross-Site Scripting (XSS).
 *
 * @param string|null $string
 * @return string
 */
function e(?string $string): string {
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Generates an absolute project URL.
 *
 * @param string $path
 * @return string
 */
function base_url(string $path = ''): string {
    // Project root relative to htdocs
    $base = '/hirehub';
    $path = ltrim($path, '/');
    return empty($path) ? $base : $base . '/' . $path;
}

/**
 * Redirects to a specified URL and exits.
 *
 * @param string $path
 * @return void
 */
function redirect(string $path): void {
    if (!str_starts_with($path, 'http://') && !str_starts_with($path, 'https://')) {
        $path = base_url($path);
    }
    header("Location: $path");
    exit;
}

/**
 * Sets a flash message to be displayed on the next request.
 *
 * @param string $type success|danger|warning|info
 * @param string $message
 * @return void
 */
function flash_set(string $type, string $message): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $_SESSION['flash'] = [
        'type'    => $type,
        'message' => $message,
    ];
}

/**
 * Alias for flash_set()
 */
function set_flash(string $type, string $message): void {
    flash_set($type, $message);
}

/**
 * Retrieves and clears the current flash message.
 *
 * @return array|null ['type' => string, 'message' => string]
 */
function flash_get(): ?array {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Alias for flash_get()
 */
function get_flash(): ?array {
    return flash_get();
}

/**
 * Renders the flash message as a Bootstrap alert if present.
 *
 * @return string
 */
function render_flash(): string {
    $flash = flash_get();
    if (!$flash) {
        return '';
    }
    $type = e($flash['type']);
    $msg  = e($flash['message']);
    return "
    <div class=\"alert alert-{$type} alert-dismissible fade show rounded-3 mb-4 shadow-sm\" role=\"alert\">
        {$msg}
        <button type=\"button\" class=\"btn-close\" data-bs-dismiss=\"alert\" aria-label=\"Close\"></button>
    </div>";
}

/**
 * Generates JobHunty-styled status pill badges.
 *
 * @param string $status
 * @return string
 */
function get_status_badge(string $status): string {
    $normalized = strtolower(trim($status));

    $badges = [
        'submitted'    => ['label' => 'Submitted',    'class' => 'hh-badge-submitted'],
        'under_review' => ['label' => 'In Review',    'class' => 'hh-badge-under-review'],
        'shortlisted'  => ['label' => 'Shortlisted',  'class' => 'hh-badge-shortlisted'],
        'interview'    => ['label' => 'Interview',    'class' => 'hh-badge-interview'],
        'hired'        => ['label' => 'Hired',        'class' => 'hh-badge-hired'],
        'rejected'     => ['label' => 'Rejected',     'class' => 'hh-badge-rejected'],
        'withdrawn'    => ['label' => 'Withdrawn',    'class' => 'hh-badge-withdrawn'],
        // Job posting statuses
        'draft'        => ['label' => 'Draft',        'class' => 'hh-badge-draft'],
        'pending'      => ['label' => 'Pending',      'class' => 'hh-badge-pending'],
        'approved'     => ['label' => 'Active',       'class' => 'hh-badge-approved'],
        'closed'       => ['label' => 'Closed',       'class' => 'hh-badge-closed'],
        'expired'      => ['label' => 'Expired',      'class' => 'hh-badge-expired'],
        // Verification statuses
        'verified'     => ['label' => 'Verified',     'class' => 'hh-badge-hired'],
        'unverified'   => ['label' => 'Unverified',   'class' => 'hh-badge-withdrawn'],
    ];

    if (isset($badges[$normalized])) {
        $b = $badges[$normalized];
        return "<span class=\"hh-badge {$b['class']}\">" . e($b['label']) . "</span>";
    }

    return "<span class=\"hh-badge hh-badge-withdrawn\">" . e(ucfirst(str_replace('_', ' ', $status))) . "</span>";
}

/**
 * Formats a monetary amount into Philippine Peso (₱).
 *
 * @param float|int|string|null $amount
 * @return string
 */
function format_currency($amount): string {
    if ($amount === null || $amount === '') {
        return 'Competitive';
    }
    return '₱' . number_format((float)$amount, 2);
}

/**
 * Formats date into readable format (e.g., "24 July 2026").
 *
 * @param string|null $datetime
 * @return string
 */
function format_date(?string $datetime): string {
    if (!$datetime) return 'N/A';
    return date('d M Y', strtotime($datetime));
}

/**
 * Returns human-friendly time elapsed (e.g., "2 hours ago").
 *
 * @param string|null $datetime
 * @return string
 */
function time_ago(?string $datetime): string {
    if (!$datetime) return '';
    $timestamp = strtotime($datetime);
    $diff = time() - $timestamp;

    if ($diff < 60) return 'Just now';
    if ($diff < 3600) return floor($diff / 60) . 'm ago';
    if ($diff < 86400) return floor($diff / 3600) . 'h ago';
    if ($diff < 604800) return floor($diff / 86400) . 'd ago';
    return date('M d, Y', $timestamp);
}
