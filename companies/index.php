<?php
// ========================================================
// HireHub - Public: Browse Verified Companies (PUB-02)
// ========================================================

require_once __DIR__ . '/../includes/auth-guard.php';
require_once __DIR__ . '/../includes/functions.php';

$pageTitle = 'Explore Top Verified Employers';
$pdo = getDBConnection();

$q        = trim($_GET['q'] ?? '');
$industry = trim($_GET['industry'] ?? '');

$where = ["ep.verification_status = 'verified'"];
$params = [];

if ($q !== '') {
    $where[] = "(ep.company_name LIKE :q OR ep.description LIKE :q)";
    $params['q'] = '%' . $q . '%';
}

if ($industry !== '') {
    $where[] = "ep.industry = :industry";
    $params['industry'] = $industry;
}

$whereClause = implode(' AND ', $where);

$stmt = $pdo->prepare("
    SELECT ep.*, 
           (SELECT COUNT(*) FROM jobs j WHERE j.employer_id = ep.id AND j.status = 'approved' AND j.deadline >= CURDATE() AND j.archived_at IS NULL) AS open_jobs_count
    FROM employer_profiles ep
    WHERE {$whereClause}
    ORDER BY open_jobs_count DESC, ep.company_name ASC
");
$stmt->execute($params);
$companies = $stmt->fetchAll();

$industries = $pdo->query("SELECT DISTINCT industry FROM employer_profiles WHERE verification_status = 'verified' AND industry IS NOT NULL AND industry != '' ORDER BY industry ASC")->fetchAll(PDO::FETCH_COLUMN);

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="container py-4">
    <!-- Header Banner -->
    <div class="text-center py-4 mb-4">
        <h2 class="display-6 fw-bold mb-2">Explore Verified Employers</h2>
        <p class="text-muted small">Discover trusted organizations offering internships and professional careers</p>
    </div>

    <!-- Search & Filters -->
    <div class="card border rounded-4 shadow-sm p-3 mb-4 bg-body">
        <form action="<?= base_url('companies/index.php') ?>" method="GET" class="row g-2 align-items-center">
            <div class="col-md-6">
                <div class="input-group">
                    <span class="input-group-text bg-transparent border-end-0 text-muted"><i class="bi bi-search"></i></span>
                    <input type="text" name="q" class="form-control border-start-0 ps-0" placeholder="Search company name or keyword..." value="<?= e($q) ?>">
                </div>
            </div>
            <div class="col-md-4">
                <select name="industry" class="form-select" onchange="this.form.submit()">
                    <option value="">All Industries</option>
                    <?php foreach ($industries as $ind): ?>
                        <option value="<?= e($ind) ?>" <?= $industry === $ind ? 'selected' : '' ?>><?= e($ind) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary w-100 fw-semibold">Search</button>
            </div>
        </form>
    </div>

    <!-- Companies Grid -->
    <?php if (empty($companies)): ?>
        <div class="hh-empty-state">
            <div class="hh-empty-icon"><i class="bi bi-buildings"></i></div>
            <h5 class="fw-bold mb-1">No companies found</h5>
            <p class="text-muted small mb-3">Try clearing your search terms or filters.</p>
            <a href="<?= base_url('companies/index.php') ?>" class="btn btn-sm btn-primary rounded-pill px-4">Reset</a>
        </div>
    <?php else: ?>
        <div class="row g-4">
            <?php foreach ($companies as $comp): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card border rounded-4 p-4 shadow-sm bg-body h-100 d-flex flex-column hover-elevate">
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <div class="hh-company-logo" style="width: 52px; height: 52px; font-size: 1.3rem;">
                                <?= strtoupper(substr($comp['company_name'], 0, 2)) ?>
                            </div>
                            <div>
                                <h5 class="fw-bold mb-0">
                                    <a href="<?= base_url('companies/profile.php?id=' . e($comp['id'])) ?>" class="text-decoration-none text-body">
                                        <?= e($comp['company_name']) ?>
                                    </a>
                                </h5>
                                <span class="badge bg-success-subtle text-success rounded-pill small">
                                    <i class="bi bi-patch-check-fill me-1"></i> Verified
                                </span>
                            </div>
                        </div>

                        <p class="text-muted small flex-grow-1 line-clamp-2">
                            <?= e(substr($comp['description'] ?? 'Verified corporate recruiter on HireHub.', 0, 130)) ?>...
                        </p>

                        <div class="small text-muted mb-3 d-flex flex-column gap-1">
                            <div><i class="bi bi-tag me-1 text-primary"></i> <?= e($comp['industry']) ?></div>
                            <div><i class="bi bi-people me-1 text-primary"></i> <?= e($comp['company_size'] ?? 'Undisclosed') ?> employees</div>
                        </div>

                        <div class="pt-3 border-top d-flex align-items-center justify-content-between">
                            <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-2 fw-semibold">
                                <?= $comp['open_jobs_count'] ?> Open Position<?= $comp['open_jobs_count'] == 1 ? '' : 's' ?>
                            </span>
                            <a href="<?= base_url('companies/profile.php?id=' . e($comp['id'])) ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                                View Profile
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
