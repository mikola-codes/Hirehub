<?php
// ========================================================
// HireHub - Notifications Center (NOT-01, NOT-03)
// ========================================================

require_once __DIR__ . '/../includes/auth-guard.php';
require_once __DIR__ . '/../includes/csrf.php';

require_login();

$pageTitle = 'Notifications';
$user = current_user();
$pdo  = getDBConnection();

// Mark all as read if requested
if (isset($_GET['mark_all']) && $_GET['mark_all'] === '1') {
    $stmtUp = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = :uid");
    $stmtUp->execute(['uid' => $user['id']]);
    flash_set('success', 'All notifications marked as read.');
    redirect('job-seeker/notifications.php');
}

// Fetch Notifications
$stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = :uid ORDER BY created_at DESC LIMIT 50");
$stmt->execute(['uid' => $user['id']]);
$notifications = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="hh-dashboard-wrapper">
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

    <div class="hh-main-content">
        <?php require_once __DIR__ . '/../includes/topbar.php'; ?>

        <div class="hh-body-container">
            <?= render_flash() ?>

            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2 class="fw-bold mb-1">In-App Notifications</h2>
                    <p class="text-muted mb-0 small">Updates on your applications, interviews, and account activity</p>
                </div>
                <?php if (!empty($notifications)): ?>
                    <a href="<?= base_url('job-seeker/notifications.php?mark_all=1') ?>" class="btn btn-outline-secondary hh-btn-pill px-4 small">
                        <i class="bi bi-check2-all me-1"></i> Mark All as Read
                    </a>
                <?php endif; ?>
            </div>

            <div class="card hh-card p-4">
                <?php if (empty($notifications)): ?>
                    <div class="hh-empty-state py-5 border-0">
                        <div class="hh-empty-icon"><i class="bi bi-bell-slash"></i></div>
                        <h6 class="fw-bold mb-1">No notifications</h6>
                        <p class="text-muted small mb-0">You're all caught up! New updates on your applications will appear here.</p>
                    </div>
                <?php else: ?>
                    <div class="d-flex flex-column gap-2">
                        <?php foreach ($notifications as $n): ?>
                            <div class="p-3 border rounded-3 d-flex align-items-center justify-content-between gap-3 <?= $n['is_read'] ? 'bg-body' : 'bg-primary-subtle border-primary-subtle' ?>">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="p-2 rounded-2 <?= $n['is_read'] ? 'bg-body-secondary text-muted' : 'bg-primary text-white' ?> fs-5">
                                        <i class="bi bi-bell"></i>
                                    </div>
                                    <div>
                                        <div class="fw-bold small <?= $n['is_read'] ? '' : 'text-primary' ?>"><?= e($n['title']) ?></div>
                                        <p class="text-muted small mb-0"><?= e($n['message']) ?></p>
                                        <small class="text-muted" style="font-size: 0.72rem;"><?= time_ago($n['created_at']) ?></small>
                                    </div>
                                </div>

                                <?php if ($n['action_url']): ?>
                                    <a href="<?= base_url($n['action_url']) ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3 flex-shrink-0">
                                        View
                                    </a>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
