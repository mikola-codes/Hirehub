<?php
// ========================================================
// HireHub - Employer Notifications Center
// ========================================================
require_once __DIR__ . '/../includes/auth-guard.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/csrf.php';

require_role('employer');

$pageTitle = 'Notifications';
$user = current_user();
$pdo  = getDBConnection();

// Handle Mark All Read action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'mark_all_read') {
    csrf_verify();
    $stmtRead = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = :uid");
    $stmtRead->execute(['uid' => $user['id']]);
    flash_set('success', 'All notifications marked as read.');
    redirect('employer/notifications.php');
}

// Fetch all notifications
$stmt = $pdo->prepare("
    SELECT * FROM notifications 
    WHERE user_id = :uid 
    ORDER BY created_at DESC 
    LIMIT 50
");
$stmt->execute(['uid' => $user['id']]);
$notifications = $stmt->fetchAll();

// Unread count
$unreadCount = 0;
foreach ($notifications as $n) {
    if (!$n['is_read']) $unreadCount++;
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="hh-dashboard-layout">
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="hh-main-content">
        <?php require_once __DIR__ . '/../includes/topbar.php'; ?>

        <div class="container-fluid p-4">
            <?= render_flash() ?>

            <!-- Page Header -->
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
                <div>
                    <h2 class="fw-bold mb-1">Notifications</h2>
                    <p class="text-muted mb-0">Stay informed about candidate applications, admin moderation updates, and system alerts.</p>
                </div>

                <?php if ($unreadCount > 0): ?>
                    <form action="<?= base_url('employer/notifications.php') ?>" method="POST">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="mark_all_read">
                        <button type="submit" class="btn btn-outline-primary rounded-pill px-4">
                            <i class="bi bi-check2-all me-1"></i> Mark All as Read
                        </button>
                    </form>
                <?php endif; ?>
            </div>

            <!-- Notifications Card -->
            <div class="card border rounded-4 shadow-sm bg-body">
                <?php if (empty($notifications)): ?>
                    <div class="text-center py-5">
                        <div class="display-6 text-muted mb-3"><i class="bi bi-bell-slash"></i></div>
                        <h5 class="fw-bold mb-2">No Notifications</h5>
                        <p class="text-muted small mb-0">You're completely caught up! New applicant notifications and status changes will appear here.</p>
                    </div>
                <?php else: ?>
                    <div class="list-group list-group-flush rounded-4">
                        <?php foreach ($notifications as $n): ?>
                            <div class="list-group-item p-4 d-flex align-items-start gap-3 <?= !$n['is_read'] ? 'bg-primary-subtle bg-opacity-10' : '' ?>">
                                <div class="rounded-circle bg-primary-subtle text-primary p-3 fs-5 d-flex align-items-center justify-content-center" style="width: 48px; height: 48px; min-width: 48px;">
                                    <?php if ($n['type'] === 'application_received'): ?>
                                        <i class="bi bi-person-plus"></i>
                                    <?php elseif ($n['type'] === 'verification_status'): ?>
                                        <i class="bi bi-patch-check"></i>
                                    <?php elseif ($n['type'] === 'job_approved'): ?>
                                        <i class="bi bi-check-circle"></i>
                                    <?php else: ?>
                                        <i class="bi bi-info-circle"></i>
                                    <?php endif; ?>
                                </div>
                                <div class="flex-grow-1">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <h6 class="fw-bold text-body mb-0"><?= e($n['title']) ?></h6>
                                        <span class="small text-muted"><?= time_ago($n['created_at']) ?></span>
                                    </div>
                                    <p class="text-muted small mb-2"><?= e($n['message']) ?></p>
                                    <?php if (!empty($n['link'])): ?>
                                        <a href="<?= base_url($n['link']) ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                                            View Details <i class="bi bi-arrow-right ms-1"></i>
                                        </a>
                                    <?php endif; ?>
                                </div>
                                <?php if (!$n['is_read']): ?>
                                    <span class="badge bg-primary rounded-pill p-1" style="width: 10px; height: 10px;"></span>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
