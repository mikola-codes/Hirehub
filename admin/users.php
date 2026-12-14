<?php
// ========================================================
// HireHub - Admin User Management
// ========================================================
require_once __DIR__ . '/../includes/auth-guard.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/csrf.php';

require_role('admin');

$pageTitle = 'User Management';
$currentUser = current_user();
$pdo = getDBConnection();

$roleFilter   = trim($_GET['role'] ?? 'all');
$statusFilter = trim($_GET['status'] ?? 'all');
$search       = trim($_GET['search'] ?? '');

$whereClauses = ["1=1"];
$params = [];

if ($roleFilter !== 'all' && in_array($roleFilter, ['seeker', 'employer', 'admin'])) {
    $whereClauses[] = "u.role = :role";
    $params['role'] = $roleFilter;
}

if ($statusFilter !== 'all' && in_array($statusFilter, ['active', 'inactive', 'suspended'])) {
    $whereClauses[] = "u.status = :status";
    $params['status'] = $statusFilter;
}

if (!empty($search)) {
    $whereClauses[] = "(u.email LIKE :search OR ep.company_name LIKE :search OR CONCAT(jsp.first_name, ' ', jsp.last_name) LIKE :search)";
    $params['search'] = "%{$search}%";
}

$whereSql = implode(' AND ', $whereClauses);

$stmtUsers = $pdo->prepare("
    SELECT u.*,
           ep.company_name, ep.verification_status,
           CONCAT(jsp.first_name, ' ', jsp.last_name) AS seeker_name,
           jsp.is_school_affiliated
    FROM users u
    LEFT JOIN employer_profiles ep ON u.id = ep.user_id
    LEFT JOIN job_seeker_profiles jsp ON u.id = jsp.user_id
    WHERE {$whereSql}
    ORDER BY u.created_at DESC
");
$stmtUsers->execute($params);
$users = $stmtUsers->fetchAll();

// Counts for role tabs
$countSeekers   = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'seeker'")->fetchColumn();
$countEmployers = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'employer'")->fetchColumn();
$countAdmins    = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
$countTotal     = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();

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
                    <h2 class="fw-bold mb-1">User Directory</h2>
                    <p class="text-muted mb-0">Manage all registered candidates, verified employers, and platform administrators.</p>
                </div>
                <a href="<?= base_url('actions/export-users.php') ?>" class="btn btn-outline-primary rounded-pill px-4 fw-semibold">
                    <i class="bi bi-download me-1"></i> Export CSV
                </a>
            </div>

            <!-- Role Pills -->
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
                <ul class="nav nav-pills gap-2 flex-nowrap overflow-x-auto pb-2 pb-md-0">
                    <li class="nav-item">
                        <a class="nav-link rounded-pill px-3 text-nowrap <?= $roleFilter === 'all' ? 'active' : '' ?>" href="<?= base_url('admin/users.php?role=all') ?>">
                            All Users <span class="badge bg-secondary-subtle text-secondary ms-1"><?= $countTotal ?></span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link rounded-pill px-3 <?= $roleFilter === 'seeker' ? 'active' : '' ?>" href="<?= base_url('admin/users.php?role=seeker') ?>">
                            Job Seekers <span class="badge bg-primary-subtle text-primary ms-1"><?= $countSeekers ?></span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link rounded-pill px-3 <?= $roleFilter === 'employer' ? 'active' : '' ?>" href="<?= base_url('admin/users.php?role=employer') ?>">
                            Employers <span class="badge bg-success-subtle text-success ms-1"><?= $countEmployers ?></span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link rounded-pill px-3 <?= $roleFilter === 'admin' ? 'active' : '' ?>" href="<?= base_url('admin/users.php?role=admin') ?>">
                            Admins <span class="badge bg-danger-subtle text-danger ms-1"><?= $countAdmins ?></span>
                        </a>
                    </li>
                </ul>

                <!-- Search & Status Filter Form -->
                <form method="GET" action="<?= base_url('admin/users.php') ?>" class="d-flex gap-2">
                    <?php if ($roleFilter !== 'all'): ?>
                        <input type="hidden" name="role" value="<?= e($roleFilter) ?>">
                    <?php endif; ?>
                    <select name="status" class="form-select rounded-pill" onchange="this.form.submit()">
                        <option value="all">All Statuses</option>
                        <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>Active</option>
                        <option value="inactive" <?= $statusFilter === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                        <option value="suspended" <?= $statusFilter === 'suspended' ? 'selected' : '' ?>>Suspended</option>
                    </select>
                    <input type="text" name="search" class="form-control rounded-pill px-3" placeholder="Search by email / name..." value="<?= e($search) ?>">
                    <button type="submit" class="btn btn-primary rounded-pill px-3">
                        <i class="bi bi-search"></i>
                    </button>
                </form>
            </div>

            <!-- Users Table -->
            <div class="card border rounded-4 shadow-sm bg-body">
                <?php if (empty($users)): ?>
                    <div class="text-center py-5">
                        <div class="display-6 text-muted mb-3"><i class="bi bi-people"></i></div>
                        <h5 class="fw-bold mb-2">No Users Found</h5>
                        <p class="text-muted small mb-0">No accounts match the current filter or search criteria.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light small">
                                <tr>
                                    <th class="ps-4">User / Identity</th>
                                    <th>Role</th>
                                    <th>Status</th>
                                    <th>Consent (RA 10173)</th>
                                    <th>Registered</th>
                                    <th class="text-end pe-4">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($users as $u): ?>
                                    <?php 
                                        $displayName = $u['email'];
                                        if ($u['role'] === 'seeker' && !empty($u['seeker_name'])) {
                                            $displayName = $u['seeker_name'];
                                        } elseif ($u['role'] === 'employer' && !empty($u['company_name'])) {
                                            $displayName = $u['company_name'];
                                        }
                                    ?>
                                    <tr>
                                        <td class="ps-4">
                                            <div class="fw-bold text-body d-flex align-items-center gap-2">
                                                <?= e($displayName) ?>
                                                <?php if ($u['is_school_affiliated']): ?>
                                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill small" title="Campus Verified">
                                                        <i class="bi bi-patch-check-fill"></i>
                                                    </span>
                                                <?php endif; ?>
                                                <?php if ($u['role'] === 'employer' && $u['verification_status'] === 'verified'): ?>
                                                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill small" title="Verified Employer">
                                                        <i class="bi bi-patch-check-fill"></i>
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                            <div class="small text-muted"><?= e($u['email']) ?></div>
                                        </td>
                                        <td>
                                            <?php if ($u['role'] === 'admin'): ?>
                                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-3 py-1">Administrator</span>
                                            <?php elseif ($u['role'] === 'employer'): ?>
                                                <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-1">Employer</span>
                                            <?php else: ?>
                                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-1">Job Seeker</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?= get_status_badge($u['status']) ?>
                                        </td>
                                        <td class="small text-muted">
                                            <?php if ($u['consent_at']): ?>
                                                <span class="text-success"><i class="bi bi-shield-check me-1"></i> Agreed</span>
                                                <div class="small"><?= format_date($u['consent_at']) ?></div>
                                            <?php else: ?>
                                                <span class="text-muted"><i class="bi bi-dash"></i> None</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="small text-muted">
                                            <?= format_date($u['created_at']) ?>
                                        </td>
                                        <td class="text-end pe-4">
                                            <?php if ((int)$u['id'] !== (int)$currentUser['id']): ?>
                                                <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#userModal<?= $u['id'] ?>">
                                                    Manage Status
                                                </button>

                                                <!-- Status Modal -->
                                                <div class="modal fade text-start" id="userModal<?= $u['id'] ?>" tabindex="-1" aria-hidden="true">
                                                    <div class="modal-dialog modal-dialog-centered">
                                                        <div class="modal-content rounded-4 border-0 shadow">
                                                            <div class="modal-header border-bottom p-4">
                                                                <h5 class="modal-title fw-bold">Manage Account Status</h5>
                                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                            </div>
                                                            <form action="<?= base_url('actions/admin-user-status.php') ?>" method="POST">
                                                                <div class="modal-body p-4">
                                                                    <?= csrf_field() ?>
                                                                    <input type="hidden" name="user_id" value="<?= $u['id'] ?>">

                                                                    <p class="small text-muted mb-3">
                                                                        Updating status for <strong><?= e($u['email']) ?></strong> (Role: <?= ucfirst($u['role']) ?>)
                                                                    </p>

                                                                    <div class="mb-3">
                                                                        <label for="status_<?= $u['id'] ?>" class="form-label fw-semibold">Account Status <span class="text-danger">*</span></label>
                                                                        <select class="form-select rounded-3" id="status_<?= $u['id'] ?>" name="status" required>
                                                                            <option value="active" <?= $u['status'] === 'active' ? 'selected' : '' ?>>Active (Full access)</option>
                                                                            <option value="inactive" <?= $u['status'] === 'inactive' ? 'selected' : '' ?>>Inactive (Deactivated)</option>
                                                                            <option value="suspended" <?= $u['status'] === 'suspended' ? 'selected' : '' ?>>Suspended (Blocked from login)</option>
                                                                        </select>
                                                                    </div>

                                                                    <div class="mb-2">
                                                                        <label for="reason_<?= $u['id'] ?>" class="form-label fw-semibold">Reason / Audit Feedback</label>
                                                                        <textarea class="form-control rounded-3" id="reason_<?= $u['id'] ?>" name="reason" rows="3" placeholder="Optional explanation sent to user notification center..."></textarea>
                                                                    </div>
                                                                </div>
                                                                <div class="modal-footer border-top p-3">
                                                                    <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                                                                    <button type="submit" class="btn btn-primary rounded-pill px-4 fw-semibold">Save Status</button>
                                                                </div>
                                                            </form>
                                                        </div>
                                                    </div>
                                                </div>
                                            <?php else: ?>
                                                <span class="badge bg-secondary-subtle text-muted rounded-pill px-3 py-1">Current Session</span>
                                            <?php endif; ?>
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
