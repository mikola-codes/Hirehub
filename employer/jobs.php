<?php
// ========================================================
// HireHub - Employer Job Postings Management
// ========================================================
require_once __DIR__ . '/../includes/auth-guard.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/csrf.php';

require_role('employer');

$pageTitle = 'My Job Postings';
$user = current_user();
$pdo  = getDBConnection();

// Fetch employer profile record
$stmt = $pdo->prepare("SELECT * FROM employer_profiles WHERE user_id = :uid LIMIT 1");
$stmt->execute(['uid' => $user['id']]);
$profile = $stmt->fetch();

if (!$profile) {
    flash_set('danger', 'Employer profile missing.');
    redirect('employer/dashboard.php');
}

$tab = trim($_GET['tab'] ?? 'all');

// Build query based on active tab
$whereClauses = ["j.employer_id = :eid"];
$params = ['eid' => $profile['id']];

if ($tab === 'active') {
    $whereClauses[] = "j.status = 'approved' AND j.deadline >= CURDATE() AND j.archived_at IS NULL";
} elseif ($tab === 'pending') {
    $whereClauses[] = "j.status = 'pending' AND j.archived_at IS NULL";
} elseif ($tab === 'draft') {
    $whereClauses[] = "j.status = 'draft' AND j.archived_at IS NULL";
} elseif ($tab === 'closed') {
    $whereClauses[] = "(j.status = 'closed' OR j.deadline < CURDATE()) AND j.archived_at IS NULL";
} elseif ($tab === 'archived') {
    $whereClauses[] = "j.archived_at IS NOT NULL";
}

$whereSql = implode(' AND ', $whereClauses);

$stmtJobs = $pdo->prepare("
    SELECT j.*, jc.name AS category_name,
           (SELECT COUNT(*) FROM applications a WHERE a.job_id = j.id) AS applicants_count
    FROM jobs j
    JOIN job_categories jc ON j.category_id = jc.id
    WHERE {$whereSql}
    ORDER BY j.created_at DESC
");
$stmtJobs->execute($params);
$jobs = $stmtJobs->fetchAll();

// Counts for tabs
$countTabs = [];
$statusQueries = [
    'all'      => "SELECT COUNT(*) FROM jobs WHERE employer_id = :eid",
    'active'   => "SELECT COUNT(*) FROM jobs WHERE employer_id = :eid AND status = 'approved' AND deadline >= CURDATE() AND archived_at IS NULL",
    'pending'  => "SELECT COUNT(*) FROM jobs WHERE employer_id = :eid AND status = 'pending' AND archived_at IS NULL",
    'draft'    => "SELECT COUNT(*) FROM jobs WHERE employer_id = :eid AND status = 'draft' AND archived_at IS NULL",
    'closed'   => "SELECT COUNT(*) FROM jobs WHERE employer_id = :eid AND (status = 'closed' OR deadline < CURDATE()) AND archived_at IS NULL",
    'archived' => "SELECT COUNT(*) FROM jobs WHERE employer_id = :eid AND archived_at IS NOT NULL"
];
foreach ($statusQueries as $k => $sql) {
    $st = $pdo->prepare($sql);
    $st->execute(['eid' => $profile['id']]);
    $countTabs[$k] = (int)$st->fetchColumn();
}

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
                    <h2 class="fw-bold mb-1">My Job Postings</h2>
                    <p class="text-muted mb-0">Manage published job openings, view application metrics, and publish new roles.</p>
                </div>
                <div>
                    <a href="<?= base_url('employer/job-form.php') ?>" class="btn btn-primary rounded-pill px-4 py-2 fw-semibold">
                        <i class="bi bi-plus-circle me-1"></i> Post New Job
                    </a>
                </div>
            </div>

            <!-- Tab Navigation -->
            <ul class="nav nav-pills mb-4 gap-2 border-bottom pb-3">
                <li class="nav-item">
                    <a class="nav-link rounded-pill px-3 <?= $tab === 'all' ? 'active' : '' ?>" href="<?= base_url('employer/jobs.php?tab=all') ?>">
                        All Jobs <span class="badge bg-secondary-subtle text-secondary ms-1"><?= $countTabs['all'] ?></span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link rounded-pill px-3 <?= $tab === 'active' ? 'active' : '' ?>" href="<?= base_url('employer/jobs.php?tab=active') ?>">
                        Active <span class="badge bg-success-subtle text-success ms-1"><?= $countTabs['active'] ?></span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link rounded-pill px-3 <?= $tab === 'pending' ? 'active' : '' ?>" href="<?= base_url('employer/jobs.php?tab=pending') ?>">
                        Pending Approval <span class="badge bg-warning-subtle text-warning ms-1"><?= $countTabs['pending'] ?></span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link rounded-pill px-3 <?= $tab === 'draft' ? 'active' : '' ?>" href="<?= base_url('employer/jobs.php?tab=draft') ?>">
                        Drafts <span class="badge bg-info-subtle text-info ms-1"><?= $countTabs['draft'] ?></span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link rounded-pill px-3 <?= $tab === 'closed' ? 'active' : '' ?>" href="<?= base_url('employer/jobs.php?tab=closed') ?>">
                        Closed / Expired <span class="badge bg-secondary-subtle text-secondary ms-1"><?= $countTabs['closed'] ?></span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link rounded-pill px-3 <?= $tab === 'archived' ? 'active' : '' ?>" href="<?= base_url('employer/jobs.php?tab=archived') ?>">
                        Archived <span class="badge bg-dark-subtle text-dark ms-1"><?= $countTabs['archived'] ?></span>
                    </a>
                </li>
            </ul>

            <!-- Jobs Listing -->
            <div class="card border rounded-4 shadow-sm bg-body">
                <?php if (empty($jobs)): ?>
                    <div class="text-center py-5">
                        <div class="display-6 text-muted mb-3"><i class="bi bi-briefcase"></i></div>
                        <h5 class="fw-bold mb-2">No Job Postings Found</h5>
                        <p class="text-muted small mb-4">You have no vacancies in this category.</p>
                        <a href="<?= base_url('employer/job-form.php') ?>" class="btn btn-outline-primary rounded-pill px-4">
                            <i class="bi bi-plus-lg me-1"></i> Create Your First Job Post
                        </a>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light small">
                                <tr>
                                    <th class="ps-4">Job Details</th>
                                    <th>Category</th>
                                    <th>Applicants</th>
                                    <th>Views</th>
                                    <th>Deadline</th>
                                    <th>Status</th>
                                    <th class="text-end pe-4">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($jobs as $j): ?>
                                    <tr>
                                        <td class="ps-4">
                                            <div class="fw-bold text-body fs-6">
                                                <a href="<?= base_url('jobs/details.php?id=' . $j['id']) ?>" target="_blank" class="text-decoration-none text-body">
                                                    <?= e($j['title']) ?>
                                                </a>
                                            </div>
                                            <div class="small text-muted">
                                                <?= ucfirst(str_replace('_', ' ', $j['job_type'])) ?> • <?= ucfirst(str_replace('_', ' ', $j['location_type'])) ?>
                                                <?php if ($j['salary_min']): ?>
                                                    • <span class="text-primary fw-semibold"><?= format_currency($j['salary_min']) ?></span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td class="small">
                                            <span class="badge bg-light text-body border rounded-pill px-3 py-1">
                                                <?= e($j['category_name']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <a href="<?= base_url('employer/applicants.php?job_id=' . $j['id']) ?>" class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-2 text-decoration-none fw-semibold">
                                                <i class="bi bi-people me-1"></i> <?= $j['applicants_count'] ?> Applicants
                                            </a>
                                        </td>
                                        <td class="small text-muted">
                                            <i class="bi bi-eye me-1"></i> <?= $j['views_count'] ?>
                                        </td>
                                        <td class="small text-muted">
                                            <?= format_date($j['deadline']) ?>
                                            <?php if (strtotime($j['deadline']) < time()): ?>
                                                <div class="text-danger small fw-semibold">Expired</div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?= get_status_badge($j['status']) ?>
                                        </td>
                                        <td class="text-end pe-4">
                                            <div class="dropdown">
                                                <button class="btn btn-sm btn-outline-secondary rounded-pill px-3 dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                                    Manage
                                                </button>
                                                <ul class="dropdown-menu dropdown-menu-end shadow-sm rounded-3">
                                                    <li>
                                                        <a class="dropdown-item" href="<?= base_url('jobs/details.php?id=' . $j['id']) ?>" target="_blank">
                                                            <i class="bi bi-box-arrow-up-right me-2 text-muted"></i> View on Portal
                                                        </a>
                                                    </li>
                                                    <li>
                                                        <a class="dropdown-item" href="<?= base_url('employer/applicants.php?job_id=' . $j['id']) ?>">
                                                            <i class="bi bi-people me-2 text-primary"></i> View Applicants
                                                        </a>
                                                    </li>
                                                    <li>
                                                        <a class="dropdown-item" href="<?= base_url('employer/job-form.php?id=' . $j['id']) ?>">
                                                            <i class="bi bi-pencil me-2 text-warning"></i> Edit Posting
                                                        </a>
                                                    </li>
                                                    <li><hr class="dropdown-divider"></li>
                                                    <?php if ($j['status'] !== 'closed'): ?>
                                                        <li>
                                                            <form action="<?= base_url('actions/job-archive.php') ?>" method="POST" onsubmit="return confirm('Close this job posting? Candidates will no longer be able to apply.');">
                                                                <?= csrf_field() ?>
                                                                <input type="hidden" name="job_id" value="<?= $j['id'] ?>">
                                                                <input type="hidden" name="job_action" value="close">
                                                                <button type="submit" class="dropdown-item text-danger">
                                                                    <i class="bi bi-x-circle me-2"></i> Close Job
                                                                </button>
                                                            </form>
                                                        </li>
                                                    <?php endif; ?>
                                                    <?php if (!$j['archived_at']): ?>
                                                        <li>
                                                            <form action="<?= base_url('actions/job-archive.php') ?>" method="POST" onsubmit="return confirm('Archive this job posting?');">
                                                                <?= csrf_field() ?>
                                                                <input type="hidden" name="job_id" value="<?= $j['id'] ?>">
                                                                <input type="hidden" name="job_action" value="archive">
                                                                <button type="submit" class="dropdown-item text-muted">
                                                                    <i class="bi bi-archive me-2"></i> Archive Job
                                                                </button>
                                                            </form>
                                                        </li>
                                                    <?php endif; ?>
                                                </ul>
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
