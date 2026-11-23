<?php
// ========================================================
// HireHub - Job Seeker: Saved / Bookmarked Jobs (SEEK-05)
// ========================================================

require_once __DIR__ . '/../includes/auth-guard.php';
require_once __DIR__ . '/../includes/csrf.php';

require_role('seeker');

$pageTitle = 'Saved Jobs';
$user = current_user();
$pdo  = getDBConnection();

$stmtProf = $pdo->prepare("SELECT id FROM job_seeker_profiles WHERE user_id = :uid");
$stmtProf->execute(['uid' => $user['id']]);
$seekerId = (int)$stmtProf->fetchColumn();

// Fetch Saved Jobs
$stmt = $pdo->prepare("
    SELECT sj.id AS bookmark_id, sj.created_at AS bookmarked_at,
           j.*, ep.id AS employer_id, ep.company_name, ep.company_logo
    FROM saved_jobs sj
    JOIN jobs j ON sj.job_id = j.id
    JOIN employer_profiles ep ON j.employer_id = ep.id
    WHERE sj.seeker_id = :sid AND j.archived_at IS NULL
    ORDER BY sj.created_at DESC
");
$stmt->execute(['sid' => $seekerId]);
$savedJobs = $stmt->fetchAll();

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
                    <h2 class="fw-bold mb-1">Saved Jobs</h2>
                    <p class="text-muted mb-0 small">Keep track of interesting job postings and apply when ready</p>
                </div>
                <a href="<?= base_url('jobs/index.php') ?>" class="btn btn-primary hh-btn-pill px-4">
                    <i class="bi bi-search me-1"></i> Find More Jobs
                </a>
            </div>

            <div class="card hh-card p-4">
                <?php if (empty($savedJobs)): ?>
                    <div class="hh-empty-state py-5 border-0">
                        <div class="hh-empty-icon"><i class="bi bi-bookmark"></i></div>
                        <h6 class="fw-bold mb-1">No saved jobs</h6>
                        <p class="text-muted small mb-3">You can bookmark positions while browsing to review and apply later.</p>
                        <a href="<?= base_url('jobs/index.php') ?>" class="btn btn-sm btn-primary rounded-pill px-4">Explore Jobs</a>
                    </div>
                <?php else: ?>
                    <div class="row g-3">
                        <?php foreach ($savedJobs as $job): ?>
                            <?php $isClosed = (strtotime($job['deadline']) < strtotime(date('Y-m-d')) || $job['status'] !== 'approved'); ?>
                            <div class="col-md-6 col-xl-4">
                                <div class="card border rounded-4 p-4 shadow-sm bg-body h-100 d-flex flex-column">
                                    <div class="d-flex align-items-center justify-content-between mb-3">
                                        <div class="hh-company-logo">
                                            <?= strtoupper(substr($job['company_name'], 0, 2)) ?>
                                        </div>
                                        <form action="<?= base_url('actions/save-job.php') ?>" method="POST" class="m-0">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="job_id" value="<?= e($job['id']) ?>">
                                            <button type="submit" class="btn btn-sm btn-link text-danger p-0" title="Remove bookmark">
                                                <i class="bi bi-bookmark-fill fs-5"></i>
                                            </button>
                                        </form>
                                    </div>

                                    <h6 class="fw-bold mb-1 text-truncate">
                                        <a href="<?= base_url('jobs/details.php?id=' . e($job['id'])) ?>" class="text-decoration-none text-body">
                                            <?= e($job['title']) ?>
                                        </a>
                                    </h6>
                                    <small class="text-muted d-block mb-3"><?= e($job['company_name']) ?></small>

                                    <div class="d-flex flex-wrap gap-2 mb-3">
                                        <span class="badge bg-secondary-subtle text-secondary rounded-pill small"><?= e(ucfirst(str_replace('_', ' ', $job['job_type']))) ?></span>
                                        <span class="badge bg-body-secondary text-body rounded-pill small border"><?= e(ucfirst($job['location_type'])) ?></span>
                                    </div>

                                    <div class="mt-auto pt-3 border-top d-flex align-items-center justify-content-between">
                                        <span class="fw-bold text-primary small"><?= format_currency($job['salary_min']) ?></span>
                                        <?php if ($isClosed): ?>
                                            <span class="badge bg-danger-subtle text-danger rounded-pill small">Closed / Expired</span>
                                        <?php else: ?>
                                            <a href="<?= base_url('jobs/details.php?id=' . e($job['id'])) ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                                                Apply Now
                                            </a>
                                        <?php endif; ?>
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
