<?php
// ========================================================
// HireHub - Job Seeker: Application Tracker (SEEK-06)
// ========================================================

require_once __DIR__ . '/../includes/auth-guard.php';
require_once __DIR__ . '/../includes/csrf.php';

require_role('seeker');

$pageTitle = 'My Applications';
$user = current_user();
$pdo  = getDBConnection();

$stmtProf = $pdo->prepare("SELECT id FROM job_seeker_profiles WHERE user_id = :uid");
$stmtProf->execute(['uid' => $user['id']]);
$seekerId = (int)$stmtProf->fetchColumn();

// Filter by Status Tab
$filter = trim($_GET['status'] ?? 'all');
$where = ["a.seeker_id = :sid"];
$params = ['sid' => $seekerId];

if ($filter !== 'all') {
    if ($filter === 'active') {
        $where[] = "a.status IN ('submitted', 'under_review', 'shortlisted', 'interview')";
    } elseif (in_array($filter, ['submitted', 'under_review', 'shortlisted', 'interview', 'hired', 'rejected', 'withdrawn'], true)) {
        $where[] = "a.status = :filter";
        $params['filter'] = $filter;
    }
}

$whereClause = implode(' AND ', $where);

$stmtApps = $pdo->prepare("
    SELECT a.*, j.title AS job_title, j.job_type, j.location_address, j.location_type, j.deadline,
           ep.company_name, ep.company_logo
    FROM applications a
    JOIN jobs j ON a.job_id = j.id
    JOIN employer_profiles ep ON j.employer_id = ep.id
    WHERE {$whereClause}
    ORDER BY a.applied_at DESC
");
$stmtApps->execute($params);
$applications = $stmtApps->fetchAll();

// Counts for status tabs
$counts = [];
$statusList = ['all', 'active', 'submitted', 'under_review', 'shortlisted', 'interview', 'hired', 'rejected', 'withdrawn'];
foreach ($statusList as $st) {
    if ($st === 'all') {
        $stmtC = $pdo->prepare("SELECT COUNT(*) FROM applications WHERE seeker_id = :sid");
        $stmtC->execute(['sid' => $seekerId]);
    } elseif ($st === 'active') {
        $stmtC = $pdo->prepare("SELECT COUNT(*) FROM applications WHERE seeker_id = :sid AND status IN ('submitted', 'under_review', 'shortlisted', 'interview')");
        $stmtC->execute(['sid' => $seekerId]);
    } else {
        $stmtC = $pdo->prepare("SELECT COUNT(*) FROM applications WHERE seeker_id = :sid AND status = :st");
        $stmtC->execute(['sid' => $seekerId, 'st' => $st]);
    }
    $counts[$st] = (int)$stmtC->fetchColumn();
}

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
                    <h2 class="fw-bold mb-1">My Applications</h2>
                    <p class="text-muted mb-0 small">Track the real-time status and recruitment progress of your job submissions</p>
                </div>
                <a href="<?= base_url('jobs/index.php') ?>" class="btn btn-primary hh-btn-pill px-4">
                    <i class="bi bi-search me-1"></i> Browse More Jobs
                </a>
            </div>

            <!-- Status Tabs -->
            <div class="card border rounded-4 p-2 shadow-sm bg-body mb-4">
                <ul class="nav nav-pills flex-nowrap overflow-x-auto gap-1">
                    <li class="nav-item">
                        <a class="nav-link rounded-pill small fw-semibold <?= $filter === 'all' ? 'active' : '' ?>" href="<?= base_url('job-seeker/applications.php?status=all') ?>">
                            All <span class="badge bg-body-secondary text-body rounded-pill ms-1"><?= $counts['all'] ?></span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link rounded-pill small fw-semibold <?= $filter === 'active' ? 'active' : '' ?>" href="<?= base_url('job-seeker/applications.php?status=active') ?>">
                            Active <span class="badge bg-body-secondary text-body rounded-pill ms-1"><?= $counts['active'] ?></span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link rounded-pill small fw-semibold <?= $filter === 'shortlisted' ? 'active' : '' ?>" href="<?= base_url('job-seeker/applications.php?status=shortlisted') ?>">
                            Shortlisted <span class="badge bg-body-secondary text-body rounded-pill ms-1"><?= $counts['shortlisted'] ?></span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link rounded-pill small fw-semibold <?= $filter === 'interview' ? 'active' : '' ?>" href="<?= base_url('job-seeker/applications.php?status=interview') ?>">
                            Interview <span class="badge bg-body-secondary text-body rounded-pill ms-1"><?= $counts['interview'] ?></span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link rounded-pill small fw-semibold <?= $filter === 'hired' ? 'active' : '' ?>" href="<?= base_url('job-seeker/applications.php?status=hired') ?>">
                            Hired <span class="badge bg-body-secondary text-body rounded-pill ms-1"><?= $counts['hired'] ?></span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link rounded-pill small fw-semibold <?= $filter === 'rejected' ? 'active' : '' ?>" href="<?= base_url('job-seeker/applications.php?status=rejected') ?>">
                            Rejected <span class="badge bg-body-secondary text-body rounded-pill ms-1"><?= $counts['rejected'] ?></span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link rounded-pill small fw-semibold <?= $filter === 'withdrawn' ? 'active' : '' ?>" href="<?= base_url('job-seeker/applications.php?status=withdrawn') ?>">
                            Withdrawn <span class="badge bg-body-secondary text-body rounded-pill ms-1"><?= $counts['withdrawn'] ?></span>
                        </a>
                    </li>
                </ul>
            </div>

            <!-- Applications List -->
            <div class="card hh-card p-4">
                <?php if (empty($applications)): ?>
                    <div class="hh-empty-state py-5 border-0">
                        <div class="hh-empty-icon"><i class="bi bi-inbox"></i></div>
                        <h6 class="fw-bold mb-1">No applications found</h6>
                        <p class="text-muted small mb-3">You don't have any applications matching the selected status filter.</p>
                        <a href="<?= base_url('jobs/index.php') ?>" class="btn btn-sm btn-primary rounded-pill px-4">Find Jobs</a>
                    </div>
                <?php else: ?>
                    <div class="d-flex flex-column gap-3">
                        <?php foreach ($applications as $app): ?>
                            <div class="hh-activity-item mb-0 p-3">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="hh-company-logo">
                                        <?= strtoupper(substr($app['company_name'], 0, 2)) ?>
                                    </div>
                                    <div>
                                        <h6 class="fw-bold mb-0">
                                            <a href="<?= base_url('jobs/details.php?id=' . e($app['job_id'])) ?>" class="text-decoration-none text-body">
                                                <?= e($app['job_title']) ?>
                                            </a>
                                        </h6>
                                        <div class="text-muted small">
                                            <?= e($app['company_name']) ?> • <?= e($app['location_type']) ?> • <?= e(ucfirst(str_replace('_', ' ', $app['job_type']))) ?>
                                        </div>
                                    </div>
                                </div>

                                <div class="d-flex align-items-center gap-4">
                                    <div class="text-end d-none d-md-block">
                                        <small class="text-muted d-block" style="font-size: 0.72rem;">Applied Date</small>
                                        <span class="small fw-medium"><?= format_date($app['applied_at']) ?></span>
                                    </div>

                                    <div>
                                        <?= get_status_badge($app['status']) ?>
                                    </div>

                                    <div class="dropdown">
                                        <button class="btn btn-sm btn-light border rounded-pill px-3 py-1" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                            Actions <i class="bi bi-chevron-down ms-1 small"></i>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end shadow-sm border p-1 small">
                                            <li>
                                                <a class="dropdown-item rounded-2" href="<?= base_url('job-seeker/application-details.php?id=' . e($app['id'])) ?>">
                                                    <i class="bi bi-clock-history me-2 text-primary"></i> View Timeline
                                                </a>
                                            </li>
                                            <li>
                                                <a class="dropdown-item rounded-2" href="<?= base_url('jobs/details.php?id=' . e($app['job_id'])) ?>">
                                                    <i class="bi bi-box-arrow-up-right me-2 text-muted"></i> Job Details
                                                </a>
                                            </li>
                                            <?php if (in_array($app['status'], ['submitted', 'under_review', 'shortlisted'])): ?>
                                                <li><hr class="dropdown-divider"></li>
                                                <li>
                                                    <form action="<?= base_url('actions/withdraw.php') ?>" method="POST" onsubmit="return confirm('Withdraw application?');">
                                                        <?= csrf_field() ?>
                                                        <input type="hidden" name="application_id" value="<?= e($app['id']) ?>">
                                                        <button type="submit" class="dropdown-item text-danger rounded-2">
                                                            <i class="bi bi-x-circle me-2"></i> Withdraw
                                                        </button>
                                                    </form>
                                                </li>
                                            <?php elseif ($app['status'] === 'withdrawn'): ?>
                                                <li><hr class="dropdown-divider"></li>
                                                <li>
                                                    <form action="<?= base_url('actions/reapply.php') ?>" method="POST">
                                                        <?= csrf_field() ?>
                                                        <input type="hidden" name="job_id" value="<?= e($app['job_id']) ?>">
                                                        <button type="submit" class="dropdown-item text-primary rounded-2">
                                                            <i class="bi bi-arrow-repeat me-2"></i> Reapply
                                                        </button>
                                                    </form>
                                                </li>
                                            <?php endif; ?>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
