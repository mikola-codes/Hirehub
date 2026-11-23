<?php
// ========================================================
// HireHub - Employer Interview Schedule Management
// ========================================================
require_once __DIR__ . '/../includes/auth-guard.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/csrf.php';

require_role('employer');

$pageTitle = 'Scheduled Interviews';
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

$tab = trim($_GET['tab'] ?? 'upcoming');

// Build query
$where = "j.employer_id = :eid";
if ($tab === 'upcoming') {
    $where .= " AND iv.scheduled_at >= NOW() AND iv.status = 'scheduled'";
} elseif ($tab === 'past') {
    $where .= " AND (iv.scheduled_at < NOW() OR iv.status = 'completed')";
} elseif ($tab === 'cancelled') {
    $where .= " AND iv.status = 'cancelled'";
}

$stmtInterviews = $pdo->prepare("
    SELECT iv.*,
           a.id AS application_id,
           j.title AS job_title,
           jsp.first_name, jsp.last_name, jsp.headline, jsp.is_school_affiliated,
           u.email AS candidate_email
    FROM interviews iv
    JOIN applications a ON iv.application_id = a.id
    JOIN jobs j ON a.job_id = j.id
    JOIN job_seeker_profiles jsp ON a.seeker_id = jsp.id
    JOIN users u ON jsp.user_id = u.id
    WHERE {$where}
    ORDER BY iv.scheduled_at ASC
");
$stmtInterviews->execute(['eid' => $profile['id']]);
$interviews = $stmtInterviews->fetchAll();

// Counts for tabs
$countUpcoming = (int)$pdo->query("
    SELECT COUNT(*) FROM interviews iv
    JOIN applications a ON iv.application_id = a.id
    JOIN jobs j ON a.job_id = j.id
    WHERE j.employer_id = {$profile['id']} 
      AND iv.scheduled_at >= NOW() 
      AND iv.status = 'scheduled'
")->fetchColumn();

$countPast = (int)$pdo->query("
    SELECT COUNT(*) FROM interviews iv
    JOIN applications a ON iv.application_id = a.id
    JOIN jobs j ON a.job_id = j.id
    WHERE j.employer_id = {$profile['id']} 
      AND (iv.scheduled_at < NOW() OR iv.status = 'completed')
")->fetchColumn();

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
                    <h2 class="fw-bold mb-1">Interview Timetable</h2>
                    <p class="text-muted mb-0">Track all upcoming and completed candidate meetings across your open vacancies.</p>
                </div>
            </div>

            <!-- Tab Navigation -->
            <ul class="nav nav-pills mb-4 gap-2 border-bottom pb-3">
                <li class="nav-item">
                    <a class="nav-link rounded-pill px-3 <?= $tab === 'upcoming' ? 'active' : '' ?>" href="<?= base_url('employer/interviews.php?tab=upcoming') ?>">
                        <i class="bi bi-calendar-event me-1"></i> Upcoming <span class="badge bg-primary-subtle text-primary ms-1"><?= $countUpcoming ?></span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link rounded-pill px-3 <?= $tab === 'past' ? 'active' : '' ?>" href="<?= base_url('employer/interviews.php?tab=past') ?>">
                        <i class="bi bi-clock-history me-1"></i> Completed / Past <span class="badge bg-secondary-subtle text-secondary ms-1"><?= $countPast ?></span>
                    </a>
                </li>
            </ul>

            <!-- Interviews Listing -->
            <div class="card border rounded-4 shadow-sm bg-body">
                <?php if (empty($interviews)): ?>
                    <div class="text-center py-5">
                        <div class="display-6 text-muted mb-3"><i class="bi bi-calendar-x"></i></div>
                        <h5 class="fw-bold mb-2">No Interviews Scheduled</h5>
                        <p class="text-muted small mb-0">Navigate to Candidate Pipeline to book interviews with qualified applicants.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light small">
                                <tr>
                                    <th class="ps-4">Candidate</th>
                                    <th>Job Role</th>
                                    <th>Date & Time</th>
                                    <th>Mode & Location</th>
                                    <th>Instructions</th>
                                    <th class="text-end pe-4">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($interviews as $iv): ?>
                                    <tr>
                                        <td class="ps-4">
                                            <div class="fw-bold text-body">
                                                <a href="<?= base_url('employer/applicant-details.php?id=' . $iv['application_id']) ?>" class="text-decoration-none text-body">
                                                    <?= e($iv['first_name'] . ' ' . $iv['last_name']) ?>
                                                </a>
                                                <?php if ($iv['is_school_affiliated']): ?>
                                                    <i class="bi bi-patch-check-fill text-primary ms-1" title="Campus Verified"></i>
                                                <?php endif; ?>
                                            </div>
                                            <div class="small text-muted"><?= e($iv['candidate_email']) ?></div>
                                        </td>
                                        <td class="small fw-medium text-body">
                                            <?= e($iv['job_title']) ?>
                                        </td>
                                        <td>
                                            <div class="fw-semibold text-primary">
                                                <i class="bi bi-calendar3 me-1"></i> <?= date('M d, Y', strtotime($iv['scheduled_at'])) ?>
                                            </div>
                                            <div class="small text-muted">
                                                <i class="bi bi-clock me-1"></i> <?= date('h:i A', strtotime($iv['scheduled_at'])) ?>
                                            </div>
                                        </td>
                                        <td class="small">
                                            <span class="badge bg-light text-body border rounded-pill px-2 py-1 mb-1">
                                                <?= ucfirst(str_replace('_', ' ', $iv['mode'])) ?>
                                            </span>
                                            <div class="text-truncate" style="max-width: 200px;">
                                                <?php if (str_starts_with($iv['location_or_link'], 'http')): ?>
                                                    <a href="<?= e($iv['location_or_link']) ?>" target="_blank" class="text-decoration-none">
                                                        <i class="bi bi-link-45deg me-1"></i> <?= e($iv['location_or_link']) ?>
                                                    </a>
                                                <?php else: ?>
                                                    <i class="bi bi-geo-alt me-1 text-muted"></i> <?= e($iv['location_or_link']) ?>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td class="small text-muted" style="max-width: 250px;">
                                            <?= !empty($iv['notes']) ? e($iv['notes']) : '<span class="text-muted fst-italic">None</span>' ?>
                                        </td>
                                        <td class="text-end pe-4">
                                            <a href="<?= base_url('employer/applicant-details.php?id=' . $iv['application_id']) ?>" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
                                                Candidate Profile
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
