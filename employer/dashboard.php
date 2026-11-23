<?php
// ========================================================
// HireHub - Employer Dashboard
// ========================================================

require_once __DIR__ . '/../includes/auth-guard.php';
require_once __DIR__ . '/../includes/functions.php';

require_role('employer');

$pageTitle = 'Employer Dashboard';
$user = current_user();
$pdo = getDBConnection();

// Fetch Employer Profile
$stmtEmp = $pdo->prepare("SELECT * FROM employer_profiles WHERE user_id = :uid LIMIT 1");
$stmtEmp->execute(['uid' => $user['id']]);
$employer = $stmtEmp->fetch();
$employerId = $employer ? (int)$employer['id'] : 0;

// Metric Calculations
$stmtTotalJobs = $pdo->prepare("SELECT COUNT(*) FROM jobs WHERE employer_id = :eid AND archived_at IS NULL");
$stmtTotalJobs->execute(['eid' => $employerId]);
$totalJobs = (int)$stmtTotalJobs->fetchColumn();

$stmtActiveJobs = $pdo->prepare("SELECT COUNT(*) FROM jobs WHERE employer_id = :eid AND status = 'approved' AND deadline >= CURDATE() AND archived_at IS NULL");
$stmtActiveJobs->execute(['eid' => $employerId]);
$activeJobs = (int)$stmtActiveJobs->fetchColumn();

$stmtApplicants = $pdo->prepare("
    SELECT COUNT(*) FROM applications a
    JOIN jobs j ON a.job_id = j.id
    WHERE j.employer_id = :eid
");
$stmtApplicants->execute(['eid' => $employerId]);
$totalApplicants = (int)$stmtApplicants->fetchColumn();

$stmtPendingReview = $pdo->prepare("
    SELECT COUNT(*) FROM applications a
    JOIN jobs j ON a.job_id = j.id
    WHERE j.employer_id = :eid AND a.status IN ('submitted', 'under_review')
");
$stmtPendingReview->execute(['eid' => $employerId]);
$pendingReview = (int)$stmtPendingReview->fetchColumn();

// Fetch Recent Applicants
$stmtRecentApps = $pdo->prepare("
    SELECT a.*, j.title AS job_title, jsp.first_name, jsp.last_name, jsp.headline, jsp.location
    FROM applications a
    JOIN jobs j ON a.job_id = j.id
    JOIN job_seeker_profiles jsp ON a.seeker_id = jsp.id
    WHERE j.employer_id = :eid
    ORDER BY a.applied_at DESC
    LIMIT 6
");
$stmtRecentApps->execute(['eid' => $employerId]);
$recentApplicants = $stmtRecentApps->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="hh-dashboard-wrapper">
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

    <div class="hh-main-content">
        <?php require_once __DIR__ . '/../includes/topbar.php'; ?>

        <div class="hh-body-container">
            <?= render_flash() ?>

            <!-- Verification Notice if Unverified -->
            <?php if (($employer['verification_status'] ?? '') !== 'verified'): ?>
                <div class="alert alert-warning border rounded-3 p-3 mb-4 d-flex align-items-center justify-content-between">
                    <div>
                        <i class="bi bi-exclamation-triangle-fill me-2 fs-5"></i>
                        <strong>Company Verification Required:</strong> Your account is currently <?= e(ucfirst($employer['verification_status'] ?? 'unverified')) ?>. You must be verified by an administrator before publishing job listings.
                    </div>
                    <a href="<?= base_url('employer/verification.php') ?>" class="btn btn-sm btn-warning rounded-pill px-3">
                        Submit Documents
                    </a>
                </div>
            <?php endif; ?>

            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2 class="fw-bold mb-1"><?= e($employer['company_name'] ?? 'Company Overview') ?></h2>
                    <p class="text-muted mb-0 small">Recruitment pipeline and candidate activity summary</p>
                </div>
                <a href="<?= base_url('employer/job-form.php') ?>" class="btn btn-primary hh-btn-pill px-4">
                    <i class="bi bi-plus-circle me-1"></i> Post New Job
                </a>
            </div>

            <!-- Metric Cards Row -->
            <div class="row g-4 mb-4">
                <div class="col-sm-6 col-lg-3">
                    <div class="card hh-card p-4">
                        <div class="hh-metric-title">Active Job Posts</div>
                        <div class="d-flex align-items-center justify-content-between">
                            <span class="hh-metric-value"><?= $activeJobs ?></span>
                            <div class="p-3 rounded-3 bg-primary-subtle text-primary fs-4"><i class="bi bi-briefcase"></i></div>
                        </div>
                        <small class="text-muted mt-2 d-block"><?= $totalJobs ?> total postings</small>
                    </div>
                </div>

                <div class="col-sm-6 col-lg-3">
                    <div class="card hh-card p-4">
                        <div class="hh-metric-title">Total Applicants</div>
                        <div class="d-flex align-items-center justify-content-between">
                            <span class="hh-metric-value"><?= $totalApplicants ?></span>
                            <div class="p-3 rounded-3 bg-info-subtle text-info fs-4"><i class="bi bi-people"></i></div>
                        </div>
                        <small class="text-muted mt-2 d-block">Across all positions</small>
                    </div>
                </div>

                <div class="col-sm-6 col-lg-3">
                    <div class="card hh-card p-4">
                        <div class="hh-metric-title">Pending Review</div>
                        <div class="d-flex align-items-center justify-content-between">
                            <span class="hh-metric-value text-warning"><?= $pendingReview ?></span>
                            <div class="p-3 rounded-3 bg-warning-subtle text-warning fs-4"><i class="bi bi-hourglass-split"></i></div>
                        </div>
                        <small class="text-muted mt-2 d-block">Awaiting screening</small>
                    </div>
                </div>

                <div class="col-sm-6 col-lg-3">
                    <div class="card hh-card p-4">
                        <div class="hh-metric-title">Verification Status</div>
                        <div class="d-flex align-items-center justify-content-between">
                            <div><?= get_status_badge($employer['verification_status'] ?? 'unverified') ?></div>
                            <div class="p-3 rounded-3 bg-success-subtle text-success fs-4"><i class="bi bi-patch-check"></i></div>
                        </div>
                        <small class="text-muted mt-2 d-block">Admin validated</small>
                    </div>
                </div>
            </div>

            <!-- Recent Applicants Table Card -->
            <div class="card hh-card p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h5 class="fw-bold mb-0">Recent Candidates</h5>
                    <a href="<?= base_url('employer/applicants.php') ?>" class="text-primary text-decoration-none fw-semibold small">Manage All Applicants &rarr;</a>
                </div>

                <?php if (empty($recentApplicants)): ?>
                    <div class="hh-empty-state py-4 border-0">
                        <div class="hh-empty-icon mb-2"><i class="bi bi-people"></i></div>
                        <h6 class="fw-bold mb-1">No applicants yet</h6>
                        <p class="text-muted small">As candidates apply to your approved job openings, they will appear here.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead class="text-muted small">
                                <tr>
                                    <th>Candidate</th>
                                    <th>Target Position</th>
                                    <th>Applied Date</th>
                                    <th>Status</th>
                                    <th class="text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentApplicants as $cand): ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center gap-3">
                                                <div class="hh-avatar" style="width: 36px; height: 36px; font-size: 0.9rem;">
                                                    <?= strtoupper(substr($cand['first_name'], 0, 1)) ?>
                                                </div>
                                                <div>
                                                    <div class="fw-semibold small"><?= e($cand['first_name'] . ' ' . $cand['last_name']) ?></div>
                                                    <small class="text-muted"><?= e($cand['headline'] ?? $cand['location']) ?></small>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="small fw-medium"><?= e($cand['job_title']) ?></td>
                                        <td class="small text-muted"><?= format_date($cand['applied_at']) ?></td>
                                        <td><?= get_status_badge($cand['status']) ?></td>
                                        <td class="text-end">
                                            <a href="<?= base_url('employer/applicant-details.php?id=' . e($cand['id'])) ?>" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
                                                Review
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
