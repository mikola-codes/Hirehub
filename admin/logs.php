<?php
// ========================================================
// HireHub - Admin Audit Logs Viewer
// ========================================================
require_once __DIR__ . '/../includes/auth-guard.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/csrf.php';

require_role('admin');

$pageTitle = 'Security & Audit Logs';
$pdo = getDBConnection();

$actionFilter = trim($_GET['action_type'] ?? 'all');
$search       = trim($_GET['search'] ?? '');

$where = "1=1";
$params = [];

if ($actionFilter !== 'all' && !empty($actionFilter)) {
    $where .= " AND al.action = :act";
    $params['act'] = $actionFilter;
}

if (!empty($search)) {
    $where .= " AND (al.details LIKE :s OR u.email LIKE :s OR al.action LIKE :s)";
    $params['s'] = "%{$search}%";
}

$stmtLogs = $pdo->prepare("
    SELECT al.*, u.email, u.role
    FROM activity_logs al
    LEFT JOIN users u ON al.user_id = u.id
    WHERE {$where}
    ORDER BY al.created_at DESC
    LIMIT 100
");
$stmtLogs->execute($params);
$logs = $stmtLogs->fetchAll();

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
                    <h2 class="fw-bold mb-1">System Audit Logs</h2>
                    <p class="text-muted mb-0">Trace security events, administrative moderation decisions, authentication records, and user actions.</p>
                </div>

                <!-- Search form -->
                <form method="GET" action="<?= base_url('admin/logs.php') ?>" class="d-flex gap-2">
                    <input type="text" name="search" class="form-control rounded-pill px-3" placeholder="Filter audit trail..." value="<?= e($search) ?>">
                    <button type="submit" class="btn btn-primary rounded-pill px-3">
                        <i class="bi bi-search"></i>
                    </button>
                </form>
            </div>

            <!-- Logs Table -->
            <div class="card border rounded-4 shadow-sm bg-body">
                <?php if (empty($logs)): ?>
                    <div class="text-center py-5">
                        <div class="display-6 text-muted mb-3"><i class="bi bi-journal-x"></i></div>
                        <h5 class="fw-bold mb-2">No Log Entries Found</h5>
                        <p class="text-muted small mb-0">No system events match your query.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" style="font-size: 0.9rem;">
                            <thead class="table-light small">
                                <tr>
                                    <th class="ps-4">Timestamp</th>
                                    <th>User</th>
                                    <th>Action</th>
                                    <th>Details</th>
                                    <th>IP Address</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($logs as $l): ?>
                                    <tr>
                                        <td class="ps-4 text-nowrap text-muted">
                                            <?= format_date($l['created_at']) ?>
                                            <div class="small"><?= date('h:i:s A', strtotime($l['created_at'])) ?></div>
                                        </td>
                                        <td>
                                            <?php if ($l['email']): ?>
                                                <div class="fw-semibold text-body"><?= e($l['email']) ?></div>
                                                <span class="badge bg-light text-muted border rounded-pill px-2 py-0 small"><?= ucfirst($l['role']) ?></span>
                                            <?php else: ?>
                                                <span class="text-muted fst-italic">System / Anonymous</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-1 font-monospace">
                                                <?= e($l['action']) ?>
                                            </span>
                                        </td>
                                        <td class="text-body" style="max-width: 380px;">
                                            <?= e($l['details']) ?>
                                        </td>
                                        <td class="text-muted font-monospace small">
                                            <?= e($l['ip_address'] ?? '127.0.0.1') ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
