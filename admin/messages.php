<?php
// ========================================================
// HireHub - Admin Contact Inquiries & Feedback
// ========================================================
require_once __DIR__ . '/../includes/auth-guard.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/csrf.php';

require_role('admin');

$pageTitle = 'Contact Messages & Support Inquiries';
$pdo = getDBConnection();

$filter = trim($_GET['filter'] ?? 'all');

$where = "1=1";
if ($filter === 'unread') {
    $where = "is_read = 0";
} elseif ($filter === 'read') {
    $where = "is_read = 1";
}

$stmtMessages = $pdo->prepare("SELECT * FROM contact_messages WHERE {$where} ORDER BY created_at DESC");
$stmtMessages->execute();
$messages = $stmtMessages->fetchAll();

$countUnread = (int)$pdo->query("SELECT COUNT(*) FROM contact_messages WHERE is_read = 0")->fetchColumn();
$countTotal  = (int)$pdo->query("SELECT COUNT(*) FROM contact_messages")->fetchColumn();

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
                    <h2 class="fw-bold mb-1">Support & Feedback Inquiries</h2>
                    <p class="text-muted mb-0">Messages submitted through the public Contact page by users, employers, and academic partners.</p>
                </div>
            </div>

            <!-- Tab Navigation -->
            <ul class="nav nav-pills mb-4 gap-2 border-bottom pb-3">
                <li class="nav-item">
                    <a class="nav-link rounded-pill px-3 <?= $filter === 'all' ? 'active' : '' ?>" href="<?= base_url('admin/messages.php?filter=all') ?>">
                        All Messages <span class="badge bg-secondary-subtle text-secondary ms-1"><?= $countTotal ?></span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link rounded-pill px-3 <?= $filter === 'unread' ? 'active' : '' ?>" href="<?= base_url('admin/messages.php?filter=unread') ?>">
                        <i class="bi bi-envelope me-1"></i> Unread <span class="badge bg-danger-subtle text-danger ms-1"><?= $countUnread ?></span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link rounded-pill px-3 <?= $filter === 'read' ? 'active' : '' ?>" href="<?= base_url('admin/messages.php?filter=read') ?>">
                        <i class="bi bi-envelope-open me-1"></i> Read / Resolved
                    </a>
                </li>
            </ul>

            <!-- Messages Card -->
            <div class="card border rounded-4 shadow-sm bg-body">
                <?php if (empty($messages)): ?>
                    <div class="text-center py-5">
                        <div class="display-6 text-muted mb-3"><i class="bi bi-inbox"></i></div>
                        <h5 class="fw-bold mb-2">No Messages Found</h5>
                        <p class="text-muted small mb-0">No contact submissions match the current filter.</p>
                    </div>
                <?php else: ?>
                    <div class="list-group list-group-flush rounded-4">
                        <?php foreach ($messages as $m): ?>
                            <div class="list-group-item p-4 <?= !$m['is_read'] ? 'bg-primary-subtle bg-opacity-10' : '' ?>">
                                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-start gap-2 mb-2">
                                    <div>
                                        <h5 class="fw-bold mb-1 d-flex align-items-center gap-2">
                                            <?= e($m['subject']) ?>
                                            <?php if (!$m['is_read']): ?>
                                                <span class="badge bg-danger rounded-pill small" style="font-size: 0.7rem;">New</span>
                                            <?php endif; ?>
                                        </h5>
                                        <div class="small text-muted">
                                            From: <strong><?= e($m['name']) ?></strong> &lt;<a href="mailto:<?= e($m['email']) ?>" class="text-decoration-none"><?= e($m['email']) ?></a>&gt;
                                        </div>
                                    </div>
                                    <div class="small text-muted">
                                        <?= format_date($m['created_at']) ?> (<?= time_ago($m['created_at']) ?>)
                                    </div>
                                </div>

                                <div class="p-3 bg-body-tertiary rounded-3 my-3 text-body lh-base">
                                    <?= nl2br(e($m['message'])) ?>
                                </div>

                                <div class="d-flex justify-content-end gap-2">
                                    <form action="<?= base_url('actions/admin-message-action.php') ?>" method="POST">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="message_id" value="<?= $m['id'] ?>">
                                        <?php if ($m['is_read']): ?>
                                            <input type="hidden" name="action" value="mark_unread">
                                            <button type="submit" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
                                                <i class="bi bi-envelope me-1"></i> Mark as Unread
                                            </button>
                                        <?php else: ?>
                                            <input type="hidden" name="action" value="mark_read">
                                            <button type="submit" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                                                <i class="bi bi-check2 me-1"></i> Mark as Read
                                            </button>
                                        <?php endif; ?>
                                    </form>

                                    <a href="mailto:<?= e($m['email']) ?>?subject=Re: <?= urlencode($m['subject']) ?>" class="btn btn-sm btn-primary rounded-pill px-3">
                                        <i class="bi bi-reply me-1"></i> Reply via Email
                                    </a>

                                    <form action="<?= base_url('actions/admin-message-action.php') ?>" method="POST" onsubmit="return confirm('Permanently delete this message?');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="message_id" value="<?= $m['id'] ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3">
                                            <i class="bi bi-trash3"></i>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
