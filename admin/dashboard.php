<?php
// ========================================================
// HireHub - Administrator Dashboard
// ========================================================

require_once __DIR__ . '/../includes/auth-guard.php';
require_once __DIR__ . '/../includes/functions.php';

require_role('admin');

$pageTitle = 'Administrator Dashboard';
$pdo = getDBConnection();

// Global Platform Statistics
$totalUsers = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$totalSeekers = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'seeker'")->fetchColumn();
$totalEmployers = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'employer'")->fetchColumn();
$pendingEmployers = (int)$pdo->query("SELECT COUNT(*) FROM employer_profiles WHERE verification_status = 'pending'")->fetchColumn();
$pendingJobs = (int)$pdo->query("SELECT COUNT(*) FROM jobs WHERE status = 'pending' AND archived_at IS NULL")->fetchColumn();
$activeJobs = (int)$pdo->query("SELECT COUNT(*) FROM jobs WHERE status = 'approved' AND deadline >= CURDATE() AND archived_at IS NULL")->fetchColumn();

// Fetch Pending Employer Verifications
$stmtPendingEmp = $pdo->query("
    SELECT ep.*, u.email
    FROM employer_profiles ep
    JOIN users u ON ep.user_id = u.id
    WHERE ep.verification_status = 'pending'
    ORDER BY ep.created_at ASC
    LIMIT 5
");
$pendingEmployerList = $stmtPendingEmp->fetchAll();

// Fetch Jobs Awaiting Approval
$stmtPendingJobs = $pdo->query("
    SELECT j.*, ep.company_name
    FROM jobs j
    JOIN employer_profiles ep ON j.employer_id = ep.id
    WHERE j.status = 'pending' AND j.archived_at IS NULL
    ORDER BY j.created_at ASC
    LIMIT 5
");
$pendingJobList = $stmtPendingJobs->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="hh-dashboard-wrapper">
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

    <div class="hh-main-content">
        <?php require_once __DIR__ . '/../includes/topbar.php'; ?>

        <div class="hh-body-container">
            <?= render_flash() ?>

            <div class="mb-4">
                <h2 class="fw-bold mb-1">Platform Administration</h2>
                <p class="text-muted mb-0 small">System oversight, verification requests, and content moderation queues</p>
            </div>

            <!-- Global Platform Metric Cards -->
            <div class="row g-3 mb-4">
                <div class="col-6 col-md-4 col-xl-2">
                    <a href="<?= base_url('admin/users.php') ?>" class="text-decoration-none d-block h-100">
                        <div class="card hh-card p-3 hover-elevate">
                            <small class="text-muted fw-semibold">Total Users</small>
                            <span class="hh-metric-value fs-3 my-2"><?= $totalUsers ?></span>
                            <small class="text-muted">Registered</small>
                        </div>
                    </a>
                </div>
                <div class="col-6 col-md-4 col-xl-2">
                    <a href="<?= base_url('admin/users.php?role=seeker') ?>" class="text-decoration-none d-block h-100">
                        <div class="card hh-card p-3 hover-elevate">
                            <small class="text-muted fw-semibold">Job Seekers</small>
                            <span class="hh-metric-value fs-3 my-2"><?= $totalSeekers ?></span>
                            <small class="text-muted">Candidates</small>
                        </div>
                    </a>
                </div>
                <div class="col-6 col-md-4 col-xl-2">
                    <a href="<?= base_url('admin/users.php?role=employer') ?>" class="text-decoration-none d-block h-100">
                        <div class="card hh-card p-3 hover-elevate">
                            <small class="text-muted fw-semibold">Employers</small>
                            <span class="hh-metric-value fs-3 my-2"><?= $totalEmployers ?></span>
                            <small class="text-muted">Companies</small>
                        </div>
                    </a>
                </div>
                <div class="col-6 col-md-4 col-xl-2">
                    <a href="<?= base_url('admin/employers.php') ?>" class="text-decoration-none d-block h-100">
                        <div class="card hh-card p-3 border-warning hover-elevate">
                            <small class="text-warning fw-semibold">Pending Verifications</small>
                            <span class="hh-metric-value fs-3 my-2 text-warning"><?= $pendingEmployers ?></span>
                            <small class="text-muted">Companies</small>
                        </div>
                    </a>
                </div>
                <div class="col-6 col-md-4 col-xl-2">
                    <a href="<?= base_url('admin/job-approvals.php') ?>" class="text-decoration-none d-block h-100">
                        <div class="card hh-card p-3 border-primary hover-elevate">
                            <small class="text-primary fw-semibold">Job Approvals</small>
                            <span class="hh-metric-value fs-3 my-2 text-primary"><?= $pendingJobs ?></span>
                            <small class="text-muted">Awaiting review</small>
                        </div>
                    </a>
                </div>
                <div class="col-6 col-md-4 col-xl-2">
                    <a href="<?= base_url('jobs/index.php') ?>" class="text-decoration-none d-block h-100">
                        <div class="card hh-card p-3 hover-elevate">
                            <small class="text-muted fw-semibold">Active Jobs</small>
                            <span class="hh-metric-value fs-3 my-2"><?= $activeJobs ?></span>
                            <small class="text-muted">Live listings</small>
                        </div>
                    </a>
                </div>
            </div>

            <!-- Two Columns of Moderation Queues -->
            <div class="row g-4">
                <!-- Column 1: Employer Verifications Queue -->
                <div class="col-lg-6">
                    <div class="card hh-card p-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h6 class="fw-bold mb-0">
                                <i class="bi bi-shield-check text-warning me-1"></i> Employer Verifications
                            </h6>
                            <a href="<?= base_url('admin/employers.php') ?>" class="text-primary text-decoration-none small fw-semibold">View All</a>
                        </div>

                        <?php if (empty($pendingEmployerList)): ?>
                            <div class="p-4 text-center text-muted small">
                                <i class="bi bi-check-circle fs-3 d-block mb-1 text-success"></i>
                                No pending employer verification submissions.
                            </div>
                        <?php else: ?>
                            <div class="d-flex flex-column gap-2">
                                <?php foreach ($pendingEmployerList as $emp): ?>
                                    <div class="d-flex align-items-center justify-content-between p-3 border rounded-3 bg-body">
                                        <div>
                                            <div class="fw-semibold small"><?= e($emp['company_name']) ?></div>
                                            <small class="text-muted"><?= e($emp['email']) ?> • <?= e($emp['industry']) ?></small>
                                        </div>
                                        <a href="<?= base_url('admin/employers.php?id=' . e($emp['id'])) ?>" class="btn btn-sm btn-outline-warning rounded-pill px-3">
                                            Review
                                        </a>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Column 2: Job Approvals Queue -->
                <div class="col-lg-6">
                    <div class="card hh-card p-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h6 class="fw-bold mb-0">
                                <i class="bi bi-check2-circle text-primary me-1"></i> Job Post Approvals
                            </h6>
                            <a href="<?= base_url('admin/job-approvals.php') ?>" class="text-primary text-decoration-none small fw-semibold">View All</a>
                        </div>

                        <?php if (empty($pendingJobList)): ?>
                            <div class="p-4 text-center text-muted small">
                                <i class="bi bi-check-circle fs-3 d-block mb-1 text-success"></i>
                                No jobs currently awaiting moderation.
                            </div>
                        <?php else: ?>
                            <div class="d-flex flex-column gap-2">
                                <?php foreach ($pendingJobList as $jb): ?>
                                    <div class="d-flex align-items-center justify-content-between p-3 border rounded-3 bg-body">
                                        <div>
                                            <div class="fw-semibold small"><?= e($jb['title']) ?></div>
                                            <small class="text-muted"><?= e($jb['company_name']) ?> • Deadline: <?= format_date($jb['deadline']) ?></small>
                                        </div>
                                        <a href="<?= base_url('admin/job-approvals.php?id=' . e($jb['id'])) ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                                            Moderate
                                        </a>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
