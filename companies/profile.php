<?php
// ========================================================
// HireHub - Public: Company Profile View (PUB-02)
// ========================================================

require_once __DIR__ . '/../includes/auth-guard.php';
require_once __DIR__ . '/../includes/functions.php';

$companyId = (int)($_GET['id'] ?? 0);
if (!$companyId) {
    redirect('companies/index.php');
}

$pdo = getDBConnection();

$stmt = $pdo->prepare("SELECT * FROM employer_profiles WHERE id = :id AND verification_status = 'verified' LIMIT 1");
$stmt->execute(['id' => $companyId]);
$company = $stmt->fetch();

if (!$company) {
    flash_set('danger', 'Company profile not found or not currently verified.');
    redirect('companies/index.php');
}

// Fetch active open jobs for this company
$stmtJobs = $pdo->prepare("
    SELECT j.*, jc.name AS category_name
    FROM jobs j
    JOIN job_categories jc ON j.category_id = jc.id
    WHERE j.employer_id = :eid AND j.status = 'approved' AND j.deadline >= CURDATE() AND j.archived_at IS NULL
    ORDER BY j.created_at DESC
");
$stmtJobs->execute(['eid' => $companyId]);
$activeJobs = $stmtJobs->fetchAll();

$pageTitle = $company['company_name'] . ' — Careers & Profile';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="container py-4">
    <!-- Company Header Card -->
    <div class="card border rounded-4 p-4 shadow-sm bg-body mb-4">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
            <div class="d-flex align-items-center gap-3">
                <div class="hh-company-logo" style="width: 64px; height: 64px; font-size: 1.6rem;">
                    <?= strtoupper(substr($company['company_name'], 0, 2)) ?>
                </div>
                <div>
                    <div class="d-flex align-items-center gap-2">
                        <h3 class="fw-bold mb-0"><?= e($company['company_name']) ?></h3>
                        <span class="badge bg-success-subtle text-success rounded-pill px-2 py-1 small">
                            <i class="bi bi-patch-check-fill me-1"></i> Verified
                        </span>
                    </div>
                    <div class="text-muted small">
                        <?= e($company['industry']) ?> • <i class="bi bi-geo-alt"></i> <?= e($company['address'] ?? 'Philippines') ?>
                    </div>
                </div>
            </div>

            <?php if ($company['company_website']): ?>
                <div>
                    <a href="<?= e($company['company_website']) ?>" target="_blank" class="btn btn-outline-secondary rounded-pill px-4">
                        <i class="bi bi-globe me-1"></i> Visit Website
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="row g-4">
        <!-- Left: Company Overview & Openings -->
        <div class="col-lg-8">
            <div class="card border rounded-4 p-4 shadow-sm bg-body mb-4">
                <h5 class="fw-bold mb-3">About <?= e($company['company_name']) ?></h5>
                <p class="text-muted lh-base mb-0">
                    <?= nl2br(e($company['description'] ?? 'No detailed description provided.')) ?>
                </p>
            </div>

            <div class="card border rounded-4 p-4 shadow-sm bg-body">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h5 class="fw-bold mb-0">Open Positions (<?= count($activeJobs) ?>)</h5>
                </div>

                <?php if (empty($activeJobs)): ?>
                    <p class="text-muted small mb-0">There are no open positions at this time. Check back later!</p>
                <?php else: ?>
                    <div class="d-flex flex-column gap-3">
                        <?php foreach ($activeJobs as $jb): ?>
                            <div class="p-3 border rounded-3 bg-body d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 hover-elevate">
                                <div class="flex-grow-1" style="min-width: 0;">
                                    <h6 class="fw-bold mb-1 text-break">
                                        <a href="<?= base_url('jobs/details.php?id=' . e($jb['id'])) ?>" class="text-decoration-none text-body">
                                            <?= e($jb['title']) ?>
                                        </a>
                                    </h6>
                                    <div class="small text-muted mb-2">
                                        <?= e(ucfirst(str_replace('_', ' ', $jb['job_type']))) ?> • <?= e(ucfirst($jb['location_type'])) ?> • Deadline: <?= format_date($jb['deadline']) ?>
                                    </div>
                                    <span class="fw-bold text-primary small"><?= format_currency($jb['salary_min']) ?></span>
                                </div>
                                <a href="<?= base_url('jobs/details.php?id=' . e($jb['id'])) ?>" class="btn btn-sm btn-outline-primary rounded-pill px-4 text-nowrap">
                                    View Job
                                </a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Right: Company Quick Facts -->
        <div class="col-lg-4">
            <div class="card border rounded-4 p-4 shadow-sm bg-body">
                <h6 class="fw-bold mb-3">Company Details</h6>
                <div class="d-flex flex-column gap-3 small text-muted">
                    <div>
                        <strong class="text-body d-block">Industry</strong>
                        <?= e($company['industry'] ?? 'Not specified') ?>
                    </div>
                    <div>
                        <strong class="text-body d-block">Company Size</strong>
                        <?= e($company['company_size'] ?? 'Undisclosed') ?> employees
                    </div>
                    <div>
                        <strong class="text-body d-block">Contact Email</strong>
                        <?= e($company['company_email']) ?>
                    </div>
                    <div>
                        <strong class="text-body d-block">Headquarters</strong>
                        <?= e($company['address'] ?? 'Philippines') ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
