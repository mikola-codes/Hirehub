<?php
// ========================================================
// HireHub - Job Seeker Dashboard (JobHunty Reference Implementation)
// ========================================================

require_once __DIR__ . '/../includes/auth-guard.php';
require_once __DIR__ . '/../includes/functions.php';

require_role('seeker');

$pageTitle = 'Dashboard';
$user = current_user();
$pdo = getDBConnection();

// Fetch Seeker Profile
$stmtSeeker = $pdo->prepare("SELECT * FROM job_seeker_profiles WHERE user_id = :uid LIMIT 1");
$stmtSeeker->execute(['uid' => $user['id']]);
$seeker = $stmtSeeker->fetch();
$seekerId = $seeker ? (int)$seeker['id'] : 0;

// Metric Calculations from Database
$stmtTotal = $pdo->prepare("SELECT COUNT(*) FROM applications WHERE seeker_id = :sid");
$stmtTotal->execute(['sid' => $seekerId]);
$totalApplications = (int)$stmtTotal->fetchColumn();

$stmtInterviewed = $pdo->prepare("SELECT COUNT(*) FROM applications WHERE seeker_id = :sid AND status = 'interview'");
$stmtInterviewed->execute(['sid' => $seekerId]);
$totalInterviewed = (int)$stmtInterviewed->fetchColumn();

$stmtShortlisted = $pdo->prepare("SELECT COUNT(*) FROM applications WHERE seeker_id = :sid AND status = 'shortlisted'");
$stmtShortlisted->execute(['sid' => $seekerId]);
$totalShortlisted = (int)$stmtShortlisted->fetchColumn();

$stmtInReview = $pdo->prepare("SELECT COUNT(*) FROM applications WHERE seeker_id = :sid AND status IN ('submitted', 'under_review')");
$stmtInReview->execute(['sid' => $seekerId]);
$totalInReview = (int)$stmtInReview->fetchColumn();

// Fetch Recent Applications (Matching JobHunty visual card rows)
$stmtRecent = $pdo->prepare("
    SELECT a.*, j.title AS job_title, j.job_type, j.location_address, j.location_type,
           ep.company_name, ep.company_logo
    FROM applications a
    JOIN jobs j ON a.job_id = j.id
    JOIN employer_profiles ep ON j.employer_id = ep.id
    WHERE a.seeker_id = :sid
    ORDER BY a.applied_at DESC
    LIMIT 5
");
$stmtRecent->execute(['sid' => $seekerId]);
$recentApplications = $stmtRecent->fetchAll();

// Fetch Next Upcoming Interview
$stmtNextInterview = $pdo->prepare("
    SELECT i.*, j.title AS job_title, ep.company_name, ep.company_logo
    FROM interviews i
    JOIN applications a ON i.application_id = a.id
    JOIN jobs j ON a.job_id = j.id
    JOIN employer_profiles ep ON j.employer_id = ep.id
    WHERE a.seeker_id = :sid AND i.status = 'scheduled' AND i.scheduled_at >= NOW()
    ORDER BY i.scheduled_at ASC
    LIMIT 1
");
$stmtNextInterview->execute(['sid' => $seekerId]);
$upcomingInterview = $stmtNextInterview->fetch();

// Fetch Rule-Based Recommended Jobs (Pure SQL Match Score)
$stmtRecJobs = $pdo->prepare("
    SELECT j.*, ep.company_name, ep.company_logo, ep.verification_status, jc.name AS category_name,
           COUNT(DISTINCT js.skill_name) AS skill_matches
    FROM jobs j
    JOIN employer_profiles ep ON j.employer_id = ep.id
    JOIN job_categories jc ON j.category_id = jc.id
    LEFT JOIN job_skills js ON j.id = js.job_id 
        AND js.skill_name IN (SELECT skill_name FROM seeker_skills WHERE seeker_id = :sid)
    WHERE j.status = 'approved' 
      AND j.deadline >= CURDATE() 
      AND j.archived_at IS NULL
      AND j.id NOT IN (SELECT job_id FROM applications WHERE seeker_id = :sid2)
    GROUP BY j.id
    ORDER BY skill_matches DESC, j.created_at DESC
    LIMIT 4
");
$stmtRecJobs->execute(['sid' => $seekerId, 'sid2' => $seekerId]);
$recommendedJobs = $stmtRecJobs->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="hh-dashboard-wrapper">
    <!-- Sidebar Navigation -->
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

    <!-- Main Content Area -->
    <div class="hh-main-content">
        <!-- Top Navigation Bar -->
        <?php require_once __DIR__ . '/../includes/topbar.php'; ?>

        <div class="hh-body-container">
            <?= render_flash() ?>

            <!-- Welcome Greeting Banner -->
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
                <div>
                    <h2 class="fw-bold mb-1">Good morning, <?= e($seeker['first_name'] ?? 'Candidate') ?></h2>
                    <p class="text-muted mb-0 small">
                        Here is what's happening with your job applications and recruitment progress.
                    </p>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <span class="badge bg-body border rounded-pill px-3 py-2 text-muted small">
                        <i class="bi bi-calendar-range me-1 text-primary"></i> <?= date('M 01') ?> - <?= date('M t') ?>
                    </span>
                </div>
            </div>

            <!-- KPI Summary Cards Row (JobHunty 3-Column Layout) -->
            <div class="row g-4 mb-4">
                <!-- Column 1: Application Counts -->
                <div class="col-lg-4 col-md-6">
                    <div class="card hh-card d-flex flex-column justify-content-between">
                        <div>
                            <div class="hh-metric-title">Total Jobs Applied</div>
                            <div class="d-flex align-items-center justify-content-between mb-4">
                                <span class="hh-metric-value"><?= $totalApplications ?></span>
                                <div class="p-3 rounded-3 bg-primary-subtle text-primary fs-3">
                                    <i class="bi bi-file-earmark-text"></i>
                                </div>
                            </div>
                        </div>
                        <div class="pt-3 border-top">
                            <div class="hh-metric-title mb-1">Interviewed</div>
                            <div class="d-flex align-items-center justify-content-between">
                                <span class="hh-metric-value fs-2"><?= $totalInterviewed ?></span>
                                <div class="p-2 rounded-2 bg-info-subtle text-info fs-4">
                                    <i class="bi bi-chat-dots"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Column 2: Status Breakdown Chart Card -->
                <div class="col-lg-4 col-md-6">
                    <div class="card hh-card d-flex flex-column justify-content-between text-center">
                        <div class="hh-metric-title text-start mb-2">Jobs Applied Status</div>
                        
                        <div class="my-auto py-2">
                            <!-- Minimalist Ring / Progress Chart Visual -->
                            <div class="position-relative d-inline-block">
                                <svg width="140" height="140" viewBox="0 0 36 36" class="circular-chart">
                                    <path class="circle-bg" stroke="var(--hh-border)" stroke-width="3.8" fill="none"
                                          d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831" />
                                    <path class="circle" stroke="var(--hh-primary)" stroke-width="3.8"
                                          stroke-dasharray="<?= $totalApplications > 0 ? round(($totalShortlisted + $totalInterviewed) / $totalApplications * 100) : 0 ?>, 100"
                                          stroke-linecap="round" fill="none"
                                          d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831" />
                                </svg>
                                <div class="position-absolute top-50 start-50 translate-middle text-center">
                                    <span class="fw-bold fs-4 d-block lh-1 text-primary">
                                        <?= $totalApplications > 0 ? round(($totalShortlisted + $totalInterviewed) / $totalApplications * 100) : 0 ?>%
                                    </span>
                                    <small class="text-muted" style="font-size: 0.65rem;">Positive</small>
                                </div>
                            </div>

                            <div class="d-flex justify-content-center gap-4 mt-3 small">
                                <div>
                                    <span class="d-inline-block rounded-circle bg-primary me-1" style="width: 8px; height: 8px;"></span>
                                    <span class="text-muted">Shortlisted: <strong><?= $totalShortlisted ?></strong></span>
                                </div>
                                <div>
                                    <span class="d-inline-block rounded-circle bg-warning me-1" style="width: 8px; height: 8px;"></span>
                                    <span class="text-muted">In Review: <strong><?= $totalInReview ?></strong></span>
                                </div>
                            </div>
                        </div>

                        <div class="pt-3 border-top text-start">
                            <a href="<?= base_url('job-seeker/applications.php') ?>" class="text-primary text-decoration-none fw-semibold small d-inline-flex align-items-center gap-1">
                                View All Applications <i class="bi bi-arrow-right"></i>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Column 3: Upcoming Interview Schedule Card -->
                <div class="col-lg-4 col-md-12">
                    <div class="card hh-card d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h6 class="fw-bold mb-0">Upcoming Interviews</h6>
                                <span class="badge bg-body border rounded-pill px-2 py-1 text-muted small">
                                    <?= date('d M') ?>
                                </span>
                            </div>

                            <?php if ($upcomingInterview): ?>
                                <div class="p-3 rounded-3 border bg-body-tertiary mb-3">
                                    <div class="d-flex align-items-center gap-3 mb-2">
                                        <div class="hh-company-logo" style="width: 38px; height: 38px; font-size: 1rem;">
                                            <?= strtoupper(substr($upcomingInterview['company_name'], 0, 2)) ?>
                                        </div>
                                        <div>
                                            <h6 class="fw-bold mb-0 small"><?= e($upcomingInterview['company_name']) ?></h6>
                                            <small class="text-muted"><?= e($upcomingInterview['job_title']) ?></small>
                                        </div>
                                    </div>
                                    <div class="small text-muted mt-2 d-flex align-items-center gap-2">
                                        <i class="bi bi-clock text-primary"></i>
                                        <span><?= date('h:i A — M d, Y', strtotime($upcomingInterview['scheduled_at'])) ?></span>
                                    </div>
                                    <div class="small text-truncate mt-1">
                                        <i class="bi bi-camera-video text-info me-1"></i>
                                        <a href="<?= e($upcomingInterview['location_or_link']) ?>" target="_blank" class="text-primary text-decoration-none">
                                            <?= e($upcomingInterview['location_or_link']) ?>
                                        </a>
                                    </div>
                                </div>
                            <?php else: ?>
                                <div class="p-4 text-center text-muted small my-auto">
                                    <i class="bi bi-calendar-x fs-3 d-block mb-2 text-muted"></i>
                                    No upcoming interviews scheduled.
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="pt-3 border-top">
                            <a href="<?= base_url('job-seeker/interviews.php') ?>" class="text-primary text-decoration-none fw-semibold small d-inline-flex align-items-center gap-1">
                                View Interview Schedule <i class="bi bi-arrow-right"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recommended Jobs For You (Pure SQL Rule-Based Matching) -->
            <?php if (!empty($recommendedJobs)): ?>
                <div class="card hh-card p-4 mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div>
                            <h5 class="fw-bold mb-1">
                                <i class="bi bi-stars text-primary me-2"></i>Recommended Positions For You
                            </h5>
                            <p class="text-muted small mb-0">Rule-based recommendations ranked by matching your profile skills and education.</p>
                        </div>
                        <a href="<?= base_url('jobs/index.php') ?>" class="text-primary text-decoration-none fw-semibold small">
                            Explore All Jobs <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>

                    <div class="row g-3">
                        <?php foreach ($recommendedJobs as $rj): ?>
                            <div class="col-md-6">
                                <div class="p-3 border rounded-4 bg-body hover-elevate h-100 d-flex flex-column justify-content-between">
                                    <div>
                                        <div class="d-flex justify-content-between align-items-start mb-2">
                                            <div class="d-flex align-items-center gap-2">
                                                <div class="rounded-3 bg-primary-subtle text-primary d-flex align-items-center justify-content-center fw-bold small" style="width: 38px; height: 38px;">
                                                    <?= strtoupper(substr($rj['company_name'], 0, 2)) ?>
                                                </div>
                                                <div>
                                                    <div class="fw-semibold text-body small text-truncate" style="max-width: 180px;">
                                                        <?= e($rj['company_name']) ?>
                                                    </div>
                                                    <div class="text-muted small" style="font-size: 0.72rem;">
                                                        <?= e($rj['location_type']) ?>
                                                    </div>
                                                </div>
                                            </div>
                                            <div>
                                                <?php if ($rj['skill_matches'] > 0): ?>
                                                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill small" style="font-size: 0.72rem;">
                                                        <i class="bi bi-lightning-charge-fill me-1"></i><?= $rj['skill_matches'] ?> Skill Match
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary-subtle text-muted border border-secondary-subtle rounded-pill small" style="font-size: 0.72rem;">
                                                        Recommended
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                        </div>

                                        <h6 class="fw-bold text-body mb-2">
                                            <a href="<?= base_url('jobs/details.php?id=' . $rj['id']) ?>" class="text-decoration-none text-body">
                                                <?= e($rj['title']) ?>
                                            </a>
                                        </h6>

                                        <div class="d-flex flex-wrap gap-2 small text-muted mb-3" style="font-size: 0.78rem;">
                                            <span class="badge bg-light text-body border rounded-pill px-2 py-0"><?= e($rj['category_name']) ?></span>
                                            <span><?= ucfirst(str_replace('_', ' ', $rj['job_type'])) ?></span>
                                            <?php if ($rj['salary_min']): ?>
                                                • <span class="fw-semibold text-primary"><?= format_currency($rj['salary_min']) ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </div>

                                    <div class="border-top pt-2 d-flex justify-content-between align-items-center">
                                        <span class="text-muted small" style="font-size: 0.72rem;">
                                            Deadline: <?= format_date($rj['deadline']) ?>
                                        </span>
                                        <a href="<?= base_url('jobs/details.php?id=' . $rj['id']) ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3 py-0" style="font-size: 0.8rem;">
                                            Apply Now
                                        </a>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Recent Applications History Section (JobHunty Table Card List) -->
            <div class="card hh-card p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h5 class="fw-bold mb-0">Recent Applications History</h5>
                    <a href="<?= base_url('job-seeker/applications.php') ?>" class="text-primary text-decoration-none fw-semibold small">
                        View All
                    </a>
                </div>

                <?php if (empty($recentApplications)): ?>
                    <div class="hh-empty-state py-4 border-0">
                        <div class="hh-empty-icon mb-2" style="width: 48px; height: 48px; font-size: 1.25rem;"><i class="bi bi-inbox"></i></div>
                        <h6 class="fw-bold mb-1">No applications yet</h6>
                        <p class="text-muted small mb-3">Browse available jobs and submit your first application.</p>
                        <a href="<?= base_url('jobs/index.php') ?>" class="btn btn-sm btn-primary rounded-pill px-3">Find Jobs</a>
                    </div>
                <?php else: ?>
                    <div class="d-flex flex-column gap-2">
                        <?php foreach ($recentApplications as $app): ?>
                            <div class="hh-activity-item mb-0">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="hh-company-logo">
                                        <?= strtoupper(substr($app['company_name'], 0, 2)) ?>
                                    </div>
                                    <div>
                                        <h6 class="fw-bold mb-0 small"><?= e($app['job_title']) ?></h6>
                                        <div class="text-muted small" style="font-size: 0.78rem;">
                                            <?= e($app['company_name']) ?> • <?= e($app['location_type']) ?> • <?= e(ucfirst(str_replace('_', ' ', $app['job_type']))) ?>
                                        </div>
                                    </div>
                                </div>

                                <div class="d-flex align-items-center gap-4">
                                    <div class="text-end d-none d-sm-block">
                                        <small class="text-muted d-block" style="font-size: 0.72rem;">Date Applied</small>
                                        <span class="small fw-medium"><?= format_date($app['applied_at']) ?></span>
                                    </div>

                                    <div>
                                        <?= get_status_badge($app['status']) ?>
                                    </div>

                                    <div class="dropdown">
                                        <button class="btn btn-sm btn-light border-0" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                            <i class="bi bi-three-dots"></i>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end shadow-sm border p-1 small">
                                            <li>
                                                <a class="dropdown-item rounded-2" href="<?= base_url('job-seeker/application-details.php?id=' . e($app['id'])) ?>">
                                                    <i class="bi bi-eye me-2 text-muted"></i> View Details
                                                </a>
                                            </li>
                                            <?php if (in_array($app['status'], ['submitted', 'under_review', 'shortlisted'])): ?>
                                                <li>
                                                    <a class="dropdown-item text-danger rounded-2" href="<?= base_url('job-seeker/applications.php?action=withdraw&id=' . e($app['id'])) ?>">
                                                        <i class="bi bi-x-circle me-2"></i> Withdraw
                                                    </a>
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
