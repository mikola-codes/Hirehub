<?php
// ========================================================
// HireHub - Dashboard Top Navigation Bar (JobHunty Style)
// ========================================================
$currentUser = current_user();
$topbarUnreadCount = 0;
$topbarNotifs = [];

if ($currentUser) {
    $db = getDBConnection();
    $stmtTb = $db->prepare("SELECT * FROM notifications WHERE user_id = :uid ORDER BY created_at DESC LIMIT 5");
    $stmtTb->execute(['uid' => $currentUser['id']]);
    $topbarNotifs = $stmtTb->fetchAll();
    foreach ($topbarNotifs as $tn) {
        if (!$tn['is_read']) $topbarUnreadCount++;
    }
}

$notifLink = 'job-seeker/notifications.php';
if ($currentUser && $currentUser['role'] === 'employer') {
    $notifLink = 'employer/notifications.php';
} elseif ($currentUser && $currentUser['role'] === 'admin') {
    $notifLink = 'admin/messages.php';
}
?>
<header class="hh-topbar">
    <div class="d-flex align-items-center gap-3" style="min-width: 0;">
        <h1 class="hh-page-title text-truncate"><?= e($pageTitle ?? 'Dashboard') ?></h1>
    </div>

    <div class="hh-topbar-actions flex-shrink-0">
        <!-- Date Badge -->
        <div class="d-none d-md-flex align-items-center gap-2 px-3 py-1 border rounded-pill text-muted small bg-body text-nowrap">
            <i class="bi bi-calendar3 text-primary"></i>
            <span><?= date('M d, Y') ?></span>
        </div>

        <!-- Back to Homepage -->
        <a href="<?= base_url() ?>" class="btn btn-outline-secondary hh-btn-pill d-none d-sm-inline-flex align-items-center gap-2 text-nowrap">
            <i class="bi bi-arrow-left"></i>
            <span>Back to homepage</span>
        </a>

        <!-- In-App Notification Bell -->
        <div class="dropdown">
            <button class="hh-icon-btn position-relative" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="Notifications">
                <i class="bi bi-bell"></i>
                <?php if ($topbarUnreadCount > 0): ?>
                    <span class="hh-badge-count">
                        <?= $topbarUnreadCount > 9 ? '9+' : $topbarUnreadCount ?>
                    </span>
                <?php endif; ?>
            </button>
            <div class="dropdown-menu dropdown-menu-end shadow-sm border p-0 mt-2" style="width: 320px;">
                <div class="p-3 border-bottom d-flex align-items-center justify-content-between">
                    <h6 class="mb-0 fw-bold">Notifications</h6>
                    <?php if ($topbarUnreadCount > 0): ?>
                        <span class="badge bg-danger-subtle text-danger rounded-pill small"><?= $topbarUnreadCount ?> new</span>
                    <?php else: ?>
                        <span class="badge bg-secondary-subtle text-muted rounded-pill small">Caught up</span>
                    <?php endif; ?>
                </div>
                <div class="list-group list-group-flush small" style="max-height: 280px; overflow-y: auto;">
                    <?php if (empty($topbarNotifs)): ?>
                        <div class="p-4 text-center text-muted small">
                            <i class="bi bi-bell-slash fs-4 d-block mb-1 text-muted"></i>
                            No notifications yet.
                        </div>
                    <?php else: ?>
                        <?php foreach ($topbarNotifs as $tn): ?>
                            <a href="<?= base_url($tn['link'] ?? $notifLink) ?>" class="list-group-item list-group-item-action p-3 <?= !$tn['is_read'] ? 'bg-primary-subtle bg-opacity-25' : '' ?>">
                                <div class="fw-semibold text-body mb-1 text-truncate"><?= e($tn['title']) ?></div>
                                <div class="text-muted small text-truncate"><?= e($tn['message']) ?></div>
                                <div class="text-muted small mt-1" style="font-size: 0.72rem;"><?= time_ago($tn['created_at']) ?></div>
                            </a>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                <div class="p-2 border-top text-center bg-body-tertiary">
                    <a href="<?= base_url($notifLink) ?>" class="text-primary text-decoration-none small fw-semibold">
                        View All Activity <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                </div>
            </div>
        </div>

        <!-- Dark / Light Theme Toggle -->
        <button class="hh-icon-btn hh-theme-toggle" type="button" title="Toggle Light / Dark Mode">
            <i class="bi bi-moon-stars hh-theme-icon"></i>
        </button>

        <!-- Mobile Sidebar Toggle -->
        <button class="hh-icon-btn d-lg-none" id="hhSidebarToggle" aria-label="Toggle Navigation" title="Toggle Menu">
            <i class="bi bi-list fs-5"></i>
        </button>
    </div>
</header>
