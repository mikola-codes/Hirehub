<?php
// ========================================================
// HireHub - Public Homepage
// ========================================================

require_once __DIR__ . '/includes/auth-guard.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Find Jobs, Internships & Verified Employers';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';

// Fetch Active Categories
$pdo = getDBConnection();
$categories = [];
$featuredJobs = [];

try {
    $stmtCat = $pdo->query("SELECT * FROM job_categories WHERE is_active = 1 LIMIT 8");
    $categories = $stmtCat->fetchAll();

    $stmtJobs = $pdo->query("
        SELECT j.*, ep.company_name, ep.company_logo, jc.name AS category_name
        FROM jobs j
        JOIN employer_profiles ep ON j.employer_id = ep.id
        JOIN job_categories jc ON j.category_id = jc.id
        WHERE j.status = 'approved' AND j.deadline >= CURDATE() AND j.archived_at IS NULL
        ORDER BY j.created_at DESC
        LIMIT 6
    ");
    $featuredJobs = $stmtJobs->fetchAll();
} catch (Exception $e) {
    // Database connection or table not yet initialized
}
?>

<!-- Hero Section -->
<section class="py-5 bg-body border-bottom">
    <div class="container py-4">
        <div class="row align-items-center g-5">
            <div class="col-lg-7">
                <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-2 fw-semibold mb-3">
                    <i class="bi bi-mortarboard me-1"></i> Bridging School Community & Industry
                </span>
                <h1 class="display-4 fw-bold lh-sm mb-3">
                    Discover Opportunities. <br><span class="text-primary">Launch Your Career.</span>
                </h1>
                <p class="lead text-muted mb-4">
                    HireHub is the dedicated recruitment and job search portal connecting students, graduates, and professionals with verified employers.
                </p>

                <!-- Search Bar -->
                <form action="<?= base_url('jobs/index.php') ?>" method="GET" class="card border rounded-pill shadow-sm p-2 bg-body">
                    <div class="row g-2 align-items-center">
                        <div class="col-md-5">
                            <div class="input-group ps-3">
                                <span class="input-group-text bg-transparent border-0 text-muted ps-0"><i class="bi bi-search"></i></span>
                                <input type="text" name="q" class="form-control border-0 shadow-none ps-0" placeholder="Job title or keywords...">
                            </div>
                        </div>
                        <div class="col-md-4 border-start-md">
                            <div class="input-group ps-2">
                                <span class="input-group-text bg-transparent border-0 text-muted"><i class="bi bi-geo-alt"></i></span>
                                <input type="text" name="loc" class="form-control border-0 shadow-none ps-0" placeholder="Location or Remote">
                            </div>
                        </div>
                        <div class="col-md-3 text-end pe-2">
                            <button type="submit" class="btn btn-primary rounded-pill w-100 py-2 fw-semibold">Search Jobs</button>
                        </div>
                    </div>
                </form>

                <div class="mt-4 d-flex flex-wrap gap-2 align-items-center">
                    <span class="text-muted small fw-semibold me-2">Popular:</span>
                    <a href="<?= base_url('jobs/index.php?q=PHP') ?>" class="badge bg-body-secondary text-body text-decoration-none rounded-pill px-3 py-2 border">PHP</a>
                    <a href="<?= base_url('jobs/index.php?q=Internship') ?>" class="badge bg-body-secondary text-body text-decoration-none rounded-pill px-3 py-2 border">Internship</a>
                    <a href="<?= base_url('jobs/index.php?q=Junior+Developer') ?>" class="badge bg-body-secondary text-body text-decoration-none rounded-pill px-3 py-2 border">Junior Developer</a>
                    <a href="<?= base_url('jobs/index.php?q=Remote') ?>" class="badge bg-body-secondary text-body text-decoration-none rounded-pill px-3 py-2 border">Remote</a>
                </div>
            </div>

            <div class="col-lg-5 text-center d-none d-lg-block">
                <div class="p-4 bg-body-tertiary rounded-4 border shadow-sm">
                    <div class="p-4 text-start">
                        <div class="d-flex align-items-center gap-3 mb-4">
                            <div class="brand-icon" style="width: 48px; height: 48px; background: var(--hh-primary); color: #FFF; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.5rem;">
                                <i class="bi bi-briefcase"></i>
                            </div>
                            <div>
                                <h5 class="mb-0 fw-bold">Verified Recruitment</h5>
                                <small class="text-muted">Strict employer validation & policy oversight</small>
                            </div>
                        </div>

                        <div class="hh-activity-item p-3 mb-3 border rounded-3 bg-body">
                            <div class="d-flex align-items-center gap-3">
                                <div class="hh-company-logo">TC</div>
                                <div>
                                    <div class="fw-bold small">Junior Web Developer</div>
                                    <div class="text-muted" style="font-size: 0.75rem;">TechCorp Solutions • Hybrid</div>
                                </div>
                            </div>
                            <span class="hh-badge hh-badge-hired">Active</span>
                        </div>

                        <div class="hh-activity-item p-3 mb-0 border rounded-3 bg-body">
                            <div class="d-flex align-items-center gap-3">
                                <div class="hh-company-logo text-info">IN</div>
                                <div>
                                    <div class="fw-bold small">Software Intern</div>
                                    <div class="text-muted" style="font-size: 0.75rem;">Campus Dev Guild • Remote</div>
                                </div>
                            </div>
                            <span class="hh-badge hh-badge-shortlisted">Internship</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Job Categories Section -->
<section class="py-5">
    <div class="container py-3">
        <div class="d-flex justify-content-between align-items-end mb-4">
            <div>
                <h2 class="fw-bold mb-1">Explore by Category</h2>
                <p class="text-muted mb-0">Browse job openings sorted by specialized career paths</p>
            </div>
            <a href="<?= base_url('jobs/index.php') ?>" class="text-primary text-decoration-none fw-semibold">View All Jobs &rarr;</a>
        </div>

        <div class="row g-3">
            <?php foreach ($categories as $cat): ?>
                <div class="col-6 col-md-4 col-lg-3">
                    <a href="<?= base_url('jobs/index.php?category=' . e($cat['id'])) ?>" class="card h-100 border rounded-3 p-3 text-decoration-none text-body bg-body hover-elevate">
                        <div class="d-flex align-items-center gap-3">
                            <div class="p-2 rounded-2 bg-primary-subtle text-primary fs-4 flex-shrink-0">
                                <i class="bi <?= e($cat['icon_class']) ?>"></i>
                            </div>
                            <div class="flex-grow-1" style="min-width: 0;">
                                <h6 class="fw-bold mb-0 text-truncate" title="<?= e($cat['name']) ?>"><?= e($cat['name']) ?></h6>
                                <small class="text-muted">Explore &rarr;</small>
                            </div>
                        </div>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Featured Jobs Section -->
<section class="py-5 bg-body border-top">
    <div class="container py-3">
        <div class="d-flex justify-content-between align-items-end mb-4">
            <div>
                <h2 class="fw-bold mb-1">Featured Openings</h2>
                <p class="text-muted mb-0">Latest approved positions actively accepting candidate applications</p>
            </div>
            <a href="<?= base_url('jobs/index.php') ?>" class="text-primary text-decoration-none fw-semibold">Search All &rarr;</a>
        </div>

        <?php if (empty($featuredJobs)): ?>
            <div class="hh-empty-state">
                <div class="hh-empty-icon"><i class="bi bi-briefcase"></i></div>
                <h5 class="fw-bold">No active jobs found</h5>
                <p class="text-muted small">Check back soon as new verified employers post openings daily.</p>
            </div>
        <?php else: ?>
            <div class="row g-3">
                <?php foreach ($featuredJobs as $job): ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="card h-100 border rounded-4 p-4 shadow-sm bg-body d-flex flex-column">
                            <div class="d-flex align-items-center gap-3 mb-3">
                                <div class="hh-company-logo">
                                    <?= strtoupper(substr($job['company_name'], 0, 2)) ?>
                                </div>
                                <div class="overflow-hidden">
                                    <h6 class="fw-bold mb-0 text-truncate"><?= e($job['title']) ?></h6>
                                    <small class="text-muted text-truncate d-block"><?= e($job['company_name']) ?></small>
                                </div>
                            </div>

                            <div class="d-flex flex-wrap gap-2 mb-3">
                                <span class="badge bg-secondary-subtle text-secondary rounded-pill small"><?= e(ucfirst(str_replace('_', ' ', $job['job_type']))) ?></span>
                                <span class="badge bg-body-secondary text-body rounded-pill small border"><?= e(ucfirst($job['location_type'])) ?></span>
                            </div>

                            <p class="text-muted small flex-grow-1 line-clamp-2">
                                <?= e(substr(strip_tags($job['description']), 0, 110)) ?>...
                            </p>

                            <div class="pt-3 border-top d-flex align-items-center justify-content-between">
                                <span class="fw-bold text-primary"><?= format_currency($job['salary_min']) ?></span>
                                <a href="<?= base_url('jobs/details.php?id=' . e($job['id'])) ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                                    View Details
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- Footer -->
<footer class="py-4 border-top bg-body text-center text-muted small">
    <div class="container">
        <p class="mb-1">© <?= date('Y') ?> HireHub — A Web-Based Job Posting and Recruitment Portal.</p>
        <p class="mb-0">Designed in compliance with the Philippine Data Privacy Act of 2012 (RA 10173).</p>
    </div>
</footer>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
