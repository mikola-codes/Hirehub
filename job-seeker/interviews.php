<?php
// ========================================================
// HireHub - Job Seeker: Interview Schedule (SEEK-07)
// ========================================================

require_once __DIR__ . '/../includes/auth-guard.php';
require_once __DIR__ . '/../includes/functions.php';

require_role('seeker');

$pageTitle = 'Upcoming Interviews';
$user = current_user();
$pdo  = getDBConnection();

$stmtProf = $pdo->prepare("SELECT id FROM job_seeker_profiles WHERE user_id = :uid");
$stmtProf->execute(['uid' => $user['id']]);
$seekerId = (int)$stmtProf->fetchColumn();

// Fetch scheduled interviews
$stmt = $pdo->prepare("
    SELECT i.*, j.id AS job_id, j.title AS job_title, ep.company_name, ep.company_logo
    FROM interviews i
    JOIN applications a ON i.application_id = a.id
    JOIN jobs j ON a.job_id = j.id
    JOIN employer_profiles ep ON j.employer_id = ep.id
    WHERE a.seeker_id = :sid
    ORDER BY i.scheduled_at ASC
");
$stmt->execute(['sid' => $seekerId]);
$interviews = $stmt->fetchAll();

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
                    <h2 class="fw-bold mb-1">Interview Timetable</h2>
                    <p class="text-muted mb-0 small">Review scheduled recruiter meetings, virtual conference links, and instructions</p>
                </div>
            </div>

            <div class="card hh-card p-4">
                <?php if (empty($interviews)): ?>
                    <div class="hh-empty-state py-5 border-0">
                        <div class="hh-empty-icon"><i class="bi bi-calendar-check"></i></div>
                        <h6 class="fw-bold mb-1">No interviews scheduled yet</h6>
                        <p class="text-muted small mb-0">When employers shortlist your profile and invite you to an interview, your schedule and links will appear here.</p>
                    </div>
                <?php else: ?>
                    <div class="d-flex flex-column gap-3">
                        <?php foreach ($interviews as $iv): ?>
                            <div class="p-4 border rounded-4 bg-body d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                                <div class="d-flex align-items-start gap-3">
                                    <div class="hh-company-logo mt-1">
                                        <?= strtoupper(substr($iv['company_name'], 0, 2)) ?>
                                    </div>
                                    <div>
                                        <h5 class="fw-bold mb-1"><?= e($iv['company_name']) ?></h5>
                                        <div class="text-primary small fw-semibold mb-2">
                                            Position: <?= e($iv['job_title']) ?>
                                        </div>
                                        <div class="small text-muted d-flex flex-wrap gap-3">
                                            <span><i class="bi bi-calendar3 me-1 text-primary"></i> <?= date('l, F d, Y', strtotime($iv['scheduled_at'])) ?></span>
                                            <span><i class="bi bi-clock me-1 text-primary"></i> <?= date('h:i A', strtotime($iv['scheduled_at'])) ?></span>
                                            <span><i class="bi bi-broadcast me-1 text-info"></i> Mode: <?= e(ucfirst(str_replace('_', ' ', $iv['mode']))) ?></span>
                                        </div>
                                        <?php if ($iv['notes']): ?>
                                            <p class="text-muted small mb-0 mt-2 bg-body-tertiary p-2 rounded">
                                                <strong>Instructions:</strong> <?= e($iv['notes']) ?>
                                            </p>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <div class="text-md-end flex-shrink-0">
                                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-2 mb-2 d-inline-block">
                                        <?= e(ucfirst($iv['status'])) ?>
                                    </span>
                                    <div>
                                        <a href="<?= e($iv['location_or_link']) ?>" target="_blank" class="btn btn-sm btn-primary rounded-pill px-4">
                                            <i class="bi bi-box-arrow-up-right me-1"></i> Join Meeting / Location
                                        </a>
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
