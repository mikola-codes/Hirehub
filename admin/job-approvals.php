<?php
// ========================================================
// HireHub - Admin Job Vacancy Moderation Queue
// ========================================================
require_once __DIR__ . '/../includes/auth-guard.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/csrf.php';

require_role('admin');

$pageTitle = 'Job Moderation Queue';
$pdo = getDBConnection();

$statusFilter = trim($_GET['status'] ?? 'pending');

$where = "j.archived_at IS NULL";
$params = [];

if ($statusFilter !== 'all') {
    $where .= " AND j.status = :status";
    $params['status'] = $statusFilter;
}

$stmtJobs = $pdo->prepare("
    SELECT j.*, jc.name AS category_name, ep.company_name, ep.verification_status, ep.company_logo
    FROM jobs j
    JOIN job_categories jc ON j.category_id = jc.id
    JOIN employer_profiles ep ON j.employer_id = ep.id
    WHERE {$where}
    ORDER BY j.created_at DESC
");
$stmtJobs->execute($params);
$jobs = $stmtJobs->fetchAll();

// Counts for status tabs
$countPending  = (int)$pdo->query("SELECT COUNT(*) FROM jobs WHERE status = 'pending' AND archived_at IS NULL")->fetchColumn();
$countApproved = (int)$pdo->query("SELECT COUNT(*) FROM jobs WHERE status = 'approved' AND archived_at IS NULL")->fetchColumn();
$countRejected = (int)$pdo->query("SELECT COUNT(*) FROM jobs WHERE status = 'rejected' AND archived_at IS NULL")->fetchColumn();
$countAll      = (int)$pdo->query("SELECT COUNT(*) FROM jobs WHERE archived_at IS NULL")->fetchColumn();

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
                    <h2 class="fw-bold mb-1">Job Moderation Queue</h2>
                    <p class="text-muted mb-0">Review submitted job postings from employers before they appear in public candidate searches.</p>
                </div>
            </div>

            <!-- Status Tabs -->
            <ul class="nav nav-pills mb-4 gap-2 border-bottom pb-3">
                <li class="nav-item">
                    <a class="nav-link rounded-pill px-3 <?= $statusFilter === 'pending' ? 'active' : '' ?>" href="<?= base_url('admin/job-approvals.php?status=pending') ?>">
                        <i class="bi bi-clock me-1"></i> Pending Moderation <span class="badge bg-warning-subtle text-warning ms-1"><?= $countPending ?></span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link rounded-pill px-3 <?= $statusFilter === 'approved' ? 'active' : '' ?>" href="<?= base_url('admin/job-approvals.php?status=approved') ?>">
                        <i class="bi bi-check2-circle me-1"></i> Approved <span class="badge bg-success-subtle text-success ms-1"><?= $countApproved ?></span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link rounded-pill px-3 <?= $statusFilter === 'rejected' ? 'active' : '' ?>" href="<?= base_url('admin/job-approvals.php?status=rejected') ?>">
                        <i class="bi bi-x-circle me-1"></i> Rejected <span class="badge bg-danger-subtle text-danger ms-1"><?= $countRejected ?></span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link rounded-pill px-3 <?= $statusFilter === 'all' ? 'active' : '' ?>" href="<?= base_url('admin/job-approvals.php?status=all') ?>">
                        All Jobs <span class="badge bg-secondary-subtle text-secondary ms-1"><?= $countAll ?></span>
                    </a>
                </li>
            </ul>

            <!-- Jobs Listing -->
            <div class="card border rounded-4 shadow-sm bg-body">
                <?php if (empty($jobs)): ?>
                    <div class="text-center py-5">
                        <div class="display-6 text-muted mb-3"><i class="bi bi-check2-all"></i></div>
                        <h5 class="fw-bold mb-2">No Jobs to Review</h5>
                        <p class="text-muted small mb-0">There are no job postings in the '<?= e($statusFilter) ?>' moderation queue.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light small">
                                <tr>
                                    <th class="ps-4">Job Vacancy</th>
                                    <th>Employer</th>
                                    <th>Category</th>
                                    <th>Salary & Type</th>
                                    <th>Deadline</th>
                                    <th>Status</th>
                                    <th class="text-end pe-4">Moderation</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($jobs as $j): ?>
                                    <tr>
                                        <td class="ps-4">
                                            <div class="fw-bold text-body">
                                                <a href="<?= base_url('jobs/details.php?id=' . $j['id']) ?>" target="_blank" class="text-decoration-none text-body">
                                                    <?= e($j['title']) ?>
                                                </a>
                                            </div>
                                            <div class="small text-muted">
                                                Posted on <?= format_date($j['created_at']) ?>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="fw-semibold text-body d-flex align-items-center gap-1">
                                                <?= e($j['company_name']) ?>
                                                <?php if ($j['verification_status'] === 'verified'): ?>
                                                    <i class="bi bi-patch-check-fill text-success" title="Verified Employer"></i>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td class="small">
                                            <span class="badge bg-light text-body border rounded-pill px-3 py-1">
                                                <?= e($j['category_name']) ?>
                                            </span>
                                        </td>
                                        <td class="small">
                                            <div><?= ucfirst(str_replace('_', ' ', $j['job_type'])) ?></div>
                                            <?php if ($j['salary_min']): ?>
                                                <span class="fw-semibold text-primary"><?= format_currency($j['salary_min']) ?></span>
                                            <?php else: ?>
                                                <span class="text-muted">Not specified</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="small text-muted">
                                            <?= format_date($j['deadline']) ?>
                                        </td>
                                        <td>
                                            <?= get_status_badge($j['status']) ?>
                                        </td>
                                        <td class="text-end pe-4">
                                            <div class="d-flex justify-content-end gap-2">
                                                <a href="<?= base_url('jobs/details.php?id=' . $j['id']) ?>" target="_blank" class="btn btn-sm btn-outline-secondary rounded-pill px-3" title="Inspect Public Preview">
                                                    Preview
                                                </a>

                                                <?php if ($j['status'] !== 'approved'): ?>
                                                    <form action="<?= base_url('actions/admin-approve-job.php') ?>" method="POST" onsubmit="return confirm('Approve this job posting for public publication?');">
                                                        <?= csrf_field() ?>
                                                        <input type="hidden" name="job_id" value="<?= $j['id'] ?>">
                                                        <input type="hidden" name="action" value="approve">
                                                        <button type="submit" class="btn btn-sm btn-success rounded-pill px-3 fw-semibold">
                                                            <i class="bi bi-check-lg"></i> Approve
                                                        </button>
                                                    </form>
                                                <?php endif; ?>

                                                <?php if ($j['status'] !== 'rejected'): ?>
                                                    <button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-3 fw-semibold" data-bs-toggle="modal" data-bs-target="#rejectJobModal<?= $j['id'] ?>">
                                                        <i class="bi bi-x-lg"></i> Reject
                                                    </button>

                                                    <!-- Rejection Modal -->
                                                    <div class="modal fade text-start" id="rejectJobModal<?= $j['id'] ?>" tabindex="-1" aria-hidden="true">
                                                        <div class="modal-dialog modal-dialog-centered">
                                                            <div class="modal-content rounded-4 border-0 shadow">
                                                                <div class="modal-header border-bottom p-4">
                                                                    <h5 class="modal-title fw-bold">Reject Job: <?= e($j['title']) ?></h5>
                                                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                                </div>
                                                                <form action="<?= base_url('actions/admin-approve-job.php') ?>" method="POST">
                                                                    <div class="modal-body p-4">
                                                                        <?= csrf_field() ?>
                                                                        <input type="hidden" name="job_id" value="<?= $j['id'] ?>">
                                                                        <input type="hidden" name="action" value="reject">

                                                                        <div class="mb-3">
                                                                            <label for="rej_<?= $j['id'] ?>" class="form-label fw-semibold">Moderation Reason <span class="text-danger">*</span></label>
                                                                            <textarea class="form-control rounded-3" id="rej_<?= $j['id'] ?>" name="rejection_reason" rows="3" required placeholder="State why this vacancy is rejected (e.g. Unrealistic requirements, suspicious content)..."></textarea>
                                                                        </div>
                                                                    </div>
                                                                    <div class="modal-footer border-top p-3">
                                                                        <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                                                                        <button type="submit" class="btn btn-danger rounded-pill px-4 fw-semibold">Confirm Rejection</button>
                                                                    </div>
                                                                </form>
                                                            </div>
                                                        </div>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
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
