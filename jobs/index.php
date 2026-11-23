<?php
// ========================================================
// HireHub - Public Job Search & Multi-Filter Directory
// ========================================================

require_once __DIR__ . '/../includes/auth-guard.php';
require_once __DIR__ . '/../includes/functions.php';

$pageTitle = 'Find Jobs & Career Opportunities';
$pdo = getDBConnection();

// Fetch filter parameters
$q            = trim($_GET['q'] ?? '');
$loc          = trim($_GET['loc'] ?? '');
$category     = (int)($_GET['category'] ?? 0);
$jobType      = trim($_GET['job_type'] ?? '');
$locationType = trim($_GET['location_type'] ?? '');
$expLevel     = trim($_GET['experience'] ?? '');
$sort         = trim($_GET['sort'] ?? 'newest');
$page         = max(1, (int)($_GET['page'] ?? 1));
$perPage      = 8;
$offset       = ($page - 1) * $perPage;

// Base Query: Only Approved, Unexpired, Non-Archived jobs (JOB-04)
$where = [
    "j.status = 'approved'",
    "j.deadline >= CURDATE()",
    "j.archived_at IS NULL"
];
$params = [];

if ($q !== '') {
    $where[] = "(j.title LIKE :q OR j.description LIKE :q OR EXISTS (SELECT 1 FROM job_skills js WHERE js.job_id = j.id AND js.skill_name LIKE :q))";
    $params['q'] = '%' . $q . '%';
}

if ($loc !== '') {
    $where[] = "(j.location_address LIKE :loc OR j.location_type = 'remote')";
    $params['loc'] = '%' . $loc . '%';
}

if ($category > 0) {
    $where[] = "j.category_id = :category";
    $params['category'] = $category;
}

if ($jobType !== '' && in_array($jobType, ['full_time', 'part_time', 'internship', 'contract', 'remote'], true)) {
    $where[] = "j.job_type = :jobType";
    $params['jobType'] = $jobType;
}

if ($locationType !== '' && in_array($locationType, ['on_site', 'hybrid', 'remote'], true)) {
    $where[] = "j.location_type = :locationType";
    $params['locationType'] = $locationType;
}

if ($expLevel !== '' && in_array($expLevel, ['entry', 'mid', 'senior'], true)) {
    $where[] = "j.experience_level = :expLevel";
    $params['expLevel'] = $expLevel;
}

$whereClause = implode(' AND ', $where);

// Sorting
$orderBy = "j.created_at DESC";
if ($sort === 'salary_high') {
    $orderBy = "j.salary_max DESC, j.salary_min DESC";
} elseif ($sort === 'deadline') {
    $orderBy = "j.deadline ASC";
}

// Total Count for Pagination
$stmtCount = $pdo->prepare("SELECT COUNT(*) FROM jobs j WHERE {$whereClause}");
$stmtCount->execute($params);
$totalJobs = (int)$stmtCount->fetchColumn();
$totalPages = ceil($totalJobs / $perPage);

// Fetch Paginated Results
$stmtJobs = $pdo->prepare("
    SELECT j.*, ep.company_name, ep.company_logo, jc.name AS category_name
    FROM jobs j
    JOIN employer_profiles ep ON j.employer_id = ep.id
    JOIN job_categories jc ON j.category_id = jc.id
    WHERE {$whereClause}
    ORDER BY {$orderBy}
    LIMIT {$perPage} OFFSET {$offset}
");
$stmtJobs->execute($params);
$jobs = $stmtJobs->fetchAll();

// Fetch Active Categories for sidebar filter
$categories = $pdo->query("SELECT * FROM job_categories WHERE is_active = 1 ORDER BY name ASC")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="container py-4">
    <!-- Search Banner -->
    <div class="card border rounded-4 shadow-sm p-4 mb-4 bg-body">
        <form action="<?= base_url('jobs/index.php') ?>" method="GET" class="row g-2 align-items-center">
            <div class="col-md-5">
                <div class="input-group">
                    <span class="input-group-text bg-transparent border-end-0 text-muted"><i class="bi bi-search"></i></span>
                    <input type="text" name="q" class="form-control border-start-0 ps-0" placeholder="Job title, keywords, or skills..." value="<?= e($q) ?>">
                </div>
            </div>
            <div class="col-md-4">
                <div class="input-group">
                    <span class="input-group-text bg-transparent border-end-0 text-muted"><i class="bi bi-geo-alt"></i></span>
                    <input type="text" name="loc" class="form-control border-start-0 ps-0" placeholder="City or location..." value="<?= e($loc) ?>">
                </div>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-primary w-100 fw-semibold">Search</button>
            </div>
        </form>
    </div>

    <div class="row g-4">
        <!-- Filter Sidebar -->
        <div class="col-lg-3">
            <div class="card border rounded-4 p-4 shadow-sm bg-body">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold mb-0"><i class="bi bi-funnel text-primary me-1"></i> Filters</h6>
                    <a href="<?= base_url('jobs/index.php') ?>" class="text-muted small text-decoration-none">Clear All</a>
                </div>

                <form action="<?= base_url('jobs/index.php') ?>" method="GET">
                    <?php if ($q): ?><input type="hidden" name="q" value="<?= e($q) ?>"><?php endif; ?>
                    <?php if ($loc): ?><input type="hidden" name="loc" value="<?= e($loc) ?>"><?php endif; ?>

                    <!-- Category Filter -->
                    <div class="mb-4">
                        <label class="form-label small fw-bold">Job Category</label>
                        <select name="category" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">All Categories</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= e($cat['id']) ?>" <?= $category === (int)$cat['id'] ? 'selected' : '' ?>>
                                    <?= e($cat['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Job Type Filter -->
                    <div class="mb-4">
                        <label class="form-label small fw-bold">Job Type</label>
                        <div class="d-flex flex-column gap-2 small">
                            <?php
                            $types = [
                                'full_time'  => 'Full Time',
                                'part_time'  => 'Part Time',
                                'internship' => 'Internship',
                                'contract'   => 'Contract',
                            ];
                            foreach ($types as $key => $lbl): ?>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="job_type" value="<?= $key ?>" id="type_<?= $key ?>" <?= $jobType === $key ? 'checked' : '' ?> onchange="this.form.submit()">
                                    <label class="form-check-label" for="type_<?= $key ?>"><?= $lbl ?></label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Location Setting -->
                    <div class="mb-4">
                        <label class="form-label small fw-bold">Workplace</label>
                        <div class="d-flex flex-column gap-2 small">
                            <?php
                            $locations = [
                                'on_site' => 'On-Site',
                                'hybrid'  => 'Hybrid',
                                'remote'  => 'Remote',
                            ];
                            foreach ($locations as $k => $l): ?>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="location_type" value="<?= $k ?>" id="loc_<?= $k ?>" <?= $locationType === $k ? 'checked' : '' ?> onchange="this.form.submit()">
                                    <label class="form-check-label" for="loc_<?= $k ?>"><?= $l ?></label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Experience Level -->
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Experience Level</label>
                        <div class="d-flex flex-column gap-2 small">
                            <?php
                            $exps = [
                                'entry'  => 'Entry Level / Intern',
                                'mid'    => 'Mid Level',
                                'senior' => 'Senior Level',
                            ];
                            foreach ($exps as $ek => $el): ?>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="experience" value="<?= $ek ?>" id="exp_<?= $ek ?>" <?= $expLevel === $ek ? 'checked' : '' ?> onchange="this.form.submit()">
                                    <label class="form-check-label" for="exp_<?= $ek ?>"><?= $el ?></label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Main Results List -->
        <div class="col-lg-9">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <span class="text-muted small">Showing <strong><?= $totalJobs ?></strong> job opportunities</span>
                <form action="<?= base_url('jobs/index.php') ?>" method="GET" class="d-flex align-items-center gap-2">
                    <?php if ($q): ?><input type="hidden" name="q" value="<?= e($q) ?>"><?php endif; ?>
                    <?php if ($category): ?><input type="hidden" name="category" value="<?= e($category) ?>"><?php endif; ?>
                    <span class="text-muted small">Sort:</span>
                    <select name="sort" class="form-select form-select-sm" style="width: auto;" onchange="this.form.submit()">
                        <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest First</option>
                        <option value="salary_high" <?= $sort === 'salary_high' ? 'selected' : '' ?>>Highest Salary</option>
                        <option value="deadline" <?= $sort === 'deadline' ? 'selected' : '' ?>>Closing Soon</option>
                    </select>
                </form>
            </div>

            <?php if (empty($jobs)): ?>
                <div class="hh-empty-state">
                    <div class="hh-empty-icon"><i class="bi bi-search"></i></div>
                    <h5 class="fw-bold mb-1">No jobs match your criteria</h5>
                    <p class="text-muted small mb-3">Try adjusting your filters, clearing your keywords, or checking back soon.</p>
                    <a href="<?= base_url('jobs/index.php') ?>" class="btn btn-sm btn-primary rounded-pill px-4">Reset Filters</a>
                </div>
            <?php else: ?>
                <div class="d-flex flex-column gap-3">
                    <?php foreach ($jobs as $job): ?>
                        <div class="card border rounded-4 p-4 shadow-sm bg-body hover-elevate transition-all">
                            <div class="row align-items-center g-3">
                                <div class="col-12 col-md-8 col-xl-9">
                                    <div class="d-flex align-items-start gap-3">
                                        <div class="hh-company-logo mt-1 flex-shrink-0">
                                            <?= strtoupper(substr($job['company_name'], 0, 2)) ?>
                                        </div>
                                        <div class="flex-grow-1" style="min-width: 0;">
                                            <h5 class="fw-bold mb-1">
                                                <a href="<?= base_url('jobs/details.php?id=' . e($job['id'])) ?>" class="text-decoration-none text-body">
                                                    <?= e($job['title']) ?>
                                                </a>
                                            </h5>
                                            <div class="text-muted small mb-2 text-truncate">
                                                <a href="<?= base_url('companies/profile.php?id=' . e($job['employer_id'])) ?>" class="text-muted text-decoration-none fw-medium">
                                                    <?= e($job['company_name']) ?>
                                                </a>
                                                • <i class="bi bi-geo-alt"></i> <?= e($job['location_address'] ?: ucfirst($job['location_type'])) ?>
                                            </div>

                                            <div class="d-flex flex-wrap gap-2 mb-3">
                                                <span class="badge bg-primary-subtle text-primary rounded-pill small"><?= e(ucfirst(str_replace('_', ' ', $job['job_type']))) ?></span>
                                                <span class="badge bg-secondary-subtle text-secondary rounded-pill small"><?= e(ucfirst($job['location_type'])) ?></span>
                                                <span class="badge bg-body-secondary text-body rounded-pill small border"><?= e(ucfirst($job['experience_level'])) ?></span>
                                            </div>

                                            <p class="text-muted small mb-0 line-clamp-2">
                                                <?= e(substr(strip_tags($job['description']), 0, 160)) ?>...
                                            </p>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-12 col-md-4 col-xl-3 text-md-end">
                                    <div class="d-flex flex-row flex-md-column justify-content-between align-items-center align-items-md-end gap-2">
                                        <div class="text-start text-md-end">
                                            <div class="fw-bold text-primary fs-5"><?= format_currency($job['salary_min']) ?></div>
                                            <small class="text-muted d-block" style="font-size: 0.75rem;">Deadline: <?= format_date($job['deadline']) ?></small>
                                        </div>
                                        <a href="<?= base_url('jobs/details.php?id=' . e($job['id'])) ?>" class="btn btn-sm btn-primary rounded-pill px-4 text-nowrap">
                                            View Details
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Pagination -->
                <?php if ($totalPages > 1): ?>
                    <nav class="mt-4" aria-label="Job pagination">
                        <ul class="pagination justify-content-center">
                            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                <li class="page-item <?= $page === $i ? 'active' : '' ?>">
                                    <a class="page-link rounded-2 mx-1" href="<?= base_url('jobs/index.php?page=' . $i . ($q ? '&q=' . urlencode($q) : '') . ($category ? '&category=' . $category : '')) ?>">
                                        <?= $i ?>
                                    </a>
                                </li>
                            <?php endfor; ?>
                        </ul>
                    </nav>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
