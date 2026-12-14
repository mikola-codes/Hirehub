<?php
// ========================================================
// HireHub - Employer Applicants Pipeline
// ========================================================
require_once __DIR__ . '/../includes/auth-guard.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/csrf.php';

require_role('employer');

$pageTitle = 'Candidate Applicants';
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

$jobFilter    = (int)($_GET['job_id'] ?? 0);
$statusFilter = trim($_GET['status'] ?? 'all');

// Fetch all jobs for filter dropdown
$stmtMyJobs = $pdo->prepare("SELECT id, title FROM jobs WHERE employer_id = :eid ORDER BY title ASC");
$stmtMyJobs->execute(['eid' => $profile['id']]);
$myJobs = $stmtMyJobs->fetchAll();

// Build applicants query
$whereClauses = ["j.employer_id = :eid"];
$params = ['eid' => $profile['id']];

if ($jobFilter > 0) {
    $whereClauses[] = "a.job_id = :jid";
    $params['jid'] = $jobFilter;
}

if ($statusFilter !== 'all' && !empty($statusFilter)) {
    $whereClauses[] = "a.status = :st";
    $params['st'] = $statusFilter;
}

$whereSql = implode(' AND ', $whereClauses);

$stmtApps = $pdo->prepare("
    SELECT a.*, j.title AS job_title,
           jsp.first_name, jsp.last_name, jsp.headline, jsp.location, jsp.is_school_affiliated,
           u.email AS seeker_email,
           r.original_filename AS resume_name
    FROM applications a
    JOIN jobs j ON a.job_id = j.id
    JOIN job_seeker_profiles jsp ON a.seeker_id = jsp.id
    JOIN users u ON jsp.user_id = u.id
    LEFT JOIN resumes r ON a.resume_id = r.id
    WHERE {$whereSql}
    ORDER BY a.applied_at DESC
");
$stmtApps->execute($params);
$applicants = $stmtApps->fetchAll();

// Total count metrics for status tabs
$statusCounts = [];
$statuses = ['all', 'submitted', 'under_review', 'shortlisted', 'interview', 'hired', 'rejected', 'withdrawn'];
foreach ($statuses as $st) {
    $cWhere = ["j.employer_id = :eid"];
    $cParams = ['eid' => $profile['id']];
    if ($jobFilter > 0) {
        $cWhere[] = "a.job_id = :jid";
        $cParams['jid'] = $jobFilter;
    }
    if ($st !== 'all') {
        $cWhere[] = "a.status = :st";
        $cParams['st'] = $st;
    }
    $cSql = "SELECT COUNT(*) FROM applications a JOIN jobs j ON a.job_id = j.id WHERE " . implode(' AND ', $cWhere);
    $stCount = $pdo->prepare($cSql);
    $stCount->execute($cParams);
    $statusCounts[$st] = (int)$stCount->fetchColumn();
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
                    <h2 class="fw-bold mb-1">Candidate Pipeline</h2>
                    <p class="text-muted mb-0">Review candidate submissions, schedule interviews, and manage application stages.</p>
                </div>

                <!-- Job Filter Dropdown & Export -->
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <form method="GET" action="<?= base_url('employer/applicants.php') ?>" class="d-flex gap-2">
                        <?php if ($statusFilter !== 'all'): ?>
                            <input type="hidden" name="status" value="<?= e($statusFilter) ?>">
                        <?php endif; ?>
                        <select name="job_id" class="form-select rounded-pill" onchange="this.form.submit()">
                            <option value="0">All Job Vacancies (<?= count($myJobs) ?>)</option>
                            <?php foreach ($myJobs as $mj): ?>
                                <option value="<?= $mj['id'] ?>" <?= ($jobFilter === (int)$mj['id']) ? 'selected' : '' ?>>
                                    <?= e($mj['title']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                    <a href="<?= base_url('actions/export-applicants.php') ?>" class="btn btn-outline-primary rounded-pill px-3 fw-semibold text-nowrap">
                        <i class="bi bi-download me-1"></i> Export CSV
                    </a>
                </div>
            </div>

            <!-- Status Navigation Tabs -->
            <ul class="nav nav-pills mb-4 gap-2 border-bottom pb-3 overflow-x-auto flex-nowrap">
                <?php
                $tabLabels = [
                    'all'          => 'All Candidates',
                    'submitted'    => 'New',
                    'under_review' => 'In Review',
                    'shortlisted'  => 'Shortlisted',
                    'interview'    => 'Interview',
                    'hired'        => 'Hired',
                    'rejected'     => 'Declined',
                    'withdrawn'    => 'Withdrawn'
                ];
                foreach ($tabLabels as $key => $lbl):
                    $queryStr = http_build_query([
                        'job_id' => $jobFilter ?: null,
                        'status' => $key === 'all' ? null : $key
                    ]);
                ?>
                    <li class="nav-item">
                        <a class="nav-link rounded-pill px-3 text-nowrap <?= $statusFilter === $key ? 'active' : '' ?>" href="<?= base_url('employer/applicants.php?' . $queryStr) ?>">
                            <?= $lbl ?> <span class="badge bg-secondary-subtle text-secondary ms-1"><?= $statusCounts[$key] ?></span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>

            <!-- Applicants Table / List -->
            <div class="card border rounded-4 shadow-sm bg-body">
                <?php if (empty($applicants)): ?>
                    <div class="text-center py-5">
                        <div class="display-6 text-muted mb-3"><i class="bi bi-people"></i></div>
                        <h5 class="fw-bold mb-2">No Candidates Found</h5>
                        <p class="text-muted small mb-0">No applicants match your current job or status filter.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light small">
                                <tr>
                                    <th class="ps-4">Candidate</th>
                                    <th>Applied For</th>
                                    <th>Applied Date</th>
                                    <th>Status</th>
                                    <th class="text-end pe-4">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($applicants as $app): ?>
                                    <tr>
                                        <td class="ps-4">
                                            <div class="d-flex align-items-center gap-3">
                                                <div class="rounded-circle bg-primary-subtle text-primary d-flex align-items-center justify-content-center fw-bold" style="width: 44px; height: 44px; min-width: 44px;">
                                                    <?= strtoupper(substr($app['first_name'], 0, 1) . substr($app['last_name'], 0, 1)) ?>
                                                </div>
                                                <div>
                                                    <div class="fw-bold text-body d-flex align-items-center gap-2">
                                                        <a href="<?= base_url('employer/applicant-details.php?id=' . $app['id']) ?>" class="text-decoration-none text-body">
                                                            <?= e($app['first_name'] . ' ' . $app['last_name']) ?>
                                                        </a>
                                                        <?php if ($app['is_school_affiliated']): ?>
                                                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill small" title="Verified Campus Graduate / Student">
                                                                <i class="bi bi-patch-check-fill me-1"></i> Student Badge
                                                            </span>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div class="small text-muted">
                                                        <?= e($app['headline'] ?? 'No headline specified') ?>
                                                        <?php if (!empty($app['location'])): ?>
                                                            • <i class="bi bi-geo-alt"></i> <?= e($app['location']) ?>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="fw-medium text-body"><?= e($app['job_title']) ?></div>
                                            <a href="<?= base_url('jobs/details.php?id=' . $app['job_id']) ?>" target="_blank" class="small text-decoration-none text-muted">
                                                <i class="bi bi-box-arrow-up-right me-1"></i> View Vacancy
                                            </a>
                                        </td>
                                        <td class="small text-muted">
                                            <?= format_date($app['applied_at']) ?>
                                            <div class="small"><?= time_ago($app['applied_at']) ?></div>
                                        </td>
                                        <td>
                                            <?= get_status_badge($app['status']) ?>
                                        </td>
                                        <td class="text-end pe-4">
                                            <a href="<?= base_url('employer/applicant-details.php?id=' . $app['id']) ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                                                Review Candidate <i class="bi bi-arrow-right ms-1"></i>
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
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
