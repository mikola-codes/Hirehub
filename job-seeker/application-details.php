<?php
// ========================================================
// HireHub - Application Details & Timeline (APP-04)
// ========================================================

require_once __DIR__ . '/../includes/auth-guard.php';
require_once __DIR__ . '/../includes/csrf.php';

require_role('seeker');

$appId = (int)($_GET['id'] ?? 0);
if (!$appId) {
    redirect('job-seeker/applications.php');
}

$user = current_user();
$pdo  = getDBConnection();

$stmtProf = $pdo->prepare("SELECT id FROM job_seeker_profiles WHERE user_id = :uid");
$stmtProf->execute(['uid' => $user['id']]);
$seekerId = (int)$stmtProf->fetchColumn();

// Fetch Application with Ownership Check
$stmtApp = $pdo->prepare("
    SELECT a.*, j.id AS job_id, j.title AS job_title, j.job_type, j.location_type, j.location_address, j.deadline,
           ep.id AS employer_id, ep.company_name, ep.company_logo,
           r.id AS resume_id, r.file_title, r.original_filename
    FROM applications a
    JOIN jobs j ON a.job_id = j.id
    JOIN employer_profiles ep ON j.employer_id = ep.id
    LEFT JOIN resumes r ON a.resume_id = r.id
    WHERE a.id = :id AND a.seeker_id = :sid
    LIMIT 1
");
$stmtApp->execute(['id' => $appId, 'sid' => $seekerId]);
$application = $stmtApp->fetch();

if (!$application) {
    flash_set('danger', 'Application record not found.');
    redirect('job-seeker/applications.php');
}

// Fetch Application Status History Timeline
$stmtHistory = $pdo->prepare("
    SELECT ash.*, u.role AS actor_role
    FROM application_status_history ash
    JOIN users u ON ash.changed_by_user_id = u.id
    WHERE ash.application_id = :aid
    ORDER BY ash.created_at ASC
");
$stmtHistory->execute(['aid' => $appId]);
$historyList = $stmtHistory->fetchAll();

// Fetch Interview if Scheduled
$stmtInterview = $pdo->prepare("SELECT * FROM interviews WHERE application_id = :aid AND status = 'scheduled' LIMIT 1");
$stmtInterview->execute(['aid' => $appId]);
$interview = $stmtInterview->fetch();

$pageTitle = 'Application: ' . $application['job_title'];
require_once __DIR__ . '/../includes/header.php';
?>

<div class="hh-dashboard-wrapper">
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

    <div class="hh-main-content">
        <?php require_once __DIR__ . '/../includes/topbar.php'; ?>

        <div class="hh-body-container">
            <?= render_flash() ?>

            <!-- Back Navigation -->
            <div class="mb-3">
                <a href="<?= base_url('job-seeker/applications.php') ?>" class="text-muted text-decoration-none small fw-semibold">
                    &larr; Back to Applications
                </a>
            </div>

            <!-- Application Header Card -->
            <div class="card hh-card p-4 mb-4">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                    <div class="d-flex align-items-center gap-3">
                        <div class="hh-company-logo" style="width: 56px; height: 56px; font-size: 1.4rem;">
                            <?= strtoupper(substr($application['company_name'], 0, 2)) ?>
                        </div>
                        <div>
                            <h4 class="fw-bold mb-1"><?= e($application['job_title']) ?></h4>
                            <div class="text-muted small">
                                <a href="<?= base_url('companies/profile.php?id=' . e($application['employer_id'])) ?>" class="text-muted text-decoration-none fw-semibold">
                                    <?= e($application['company_name']) ?>
                                </a>
                                • <?= e($application['location_type']) ?> • Applied on <?= format_date($application['applied_at']) ?>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex align-items-center gap-3">
                        <div><?= get_status_badge($application['status']) ?></div>

                        <?php if (in_array($application['status'], ['submitted', 'under_review', 'shortlisted'])): ?>
                            <form action="<?= base_url('actions/withdraw.php') ?>" method="POST" onsubmit="return confirm('Withdraw application?');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="application_id" value="<?= e($application['id']) ?>">
                                <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3">
                                    Withdraw
                                </button>
                            </form>
                        <?php elseif ($application['status'] === 'withdrawn'): ?>
                            <form action="<?= base_url('actions/reapply.php') ?>" method="POST">
                                <?= csrf_field() ?>
                                <input type="hidden" name="job_id" value="<?= e($application['job_id']) ?>">
                                <button type="submit" class="btn btn-sm btn-primary rounded-pill px-4">
                                    <i class="bi bi-arrow-repeat me-1"></i> Reapply
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="row g-4">
                <!-- Left: Application Status History Timeline -->
                <div class="col-lg-8">
                    <div class="card hh-card p-4 mb-4">
                        <h5 class="fw-bold mb-4"><i class="bi bi-clock-history text-primary me-2"></i>Status Progression & Audit Timeline</h5>

                        <div class="position-relative ps-4" style="border-left: 2px solid var(--hh-border); margin-left: 10px;">
                            <?php foreach ($historyList as $step): ?>
                                <div class="mb-4 position-relative">
                                    <!-- Timeline Dot -->
                                    <span class="position-absolute rounded-circle bg-primary" 
                                          style="width: 14px; height: 14px; left: -31px; top: 4px; border: 3px solid var(--hh-card-bg);"></span>
                                    
                                    <div class="d-flex align-items-center gap-2 mb-1">
                                        <?= get_status_badge($step['new_status']) ?>
                                        <small class="text-muted">• <?= time_ago($step['created_at']) ?> (<?= format_date($step['created_at']) ?>)</small>
                                    </div>

                                    <?php if ($step['comment']): ?>
                                        <p class="text-muted small mb-0 mt-1"><?= e($step['comment']) ?></p>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Submitted Cover Letter -->
                    <?php if ($application['cover_letter']): ?>
                        <div class="card hh-card p-4">
                            <h6 class="fw-bold mb-2">Submitted Cover Letter</h6>
                            <p class="text-muted small mb-0 lh-base"><?= nl2br(e($application['cover_letter'])) ?></p>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Right: Interview & Resume Attachments -->
                <div class="col-lg-4">
                    <!-- Scheduled Interview Widget -->
                    <?php if ($interview): ?>
                        <div class="card hh-card p-4 mb-4 border-info">
                            <div class="d-flex align-items-center gap-2 text-info fw-bold mb-3">
                                <i class="bi bi-calendar-check-fill fs-5"></i>
                                <span>Interview Scheduled!</span>
                            </div>
                            <div class="small mb-2">
                                <span class="text-muted d-block">Date & Time:</span>
                                <strong><?= date('h:i A — l, F d, Y', strtotime($interview['scheduled_at'])) ?></strong>
                            </div>
                            <div class="small mb-3">
                                <span class="text-muted d-block">Mode & Meeting Link:</span>
                                <a href="<?= e($interview['location_or_link']) ?>" target="_blank" class="text-primary text-decoration-none fw-semibold">
                                    <i class="bi bi-camera-video me-1"></i> <?= e($interview['location_or_link']) ?>
                                </a>
                            </div>
                            <?php if ($interview['notes']): ?>
                                <div class="p-2 rounded bg-body-tertiary small text-muted">
                                    <strong>Recruiter Notes:</strong> <?= e($interview['notes']) ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <!-- Submitted Resume Card -->
                    <div class="card hh-card p-4">
                        <h6 class="fw-bold mb-3"><i class="bi bi-file-earmark-pdf text-danger me-2"></i>Attached Resume</h6>
                        <?php if ($application['resume_id']): ?>
                            <div class="p-3 border rounded-3 bg-body mb-3">
                                <div class="fw-bold small"><?= e($application['file_title']) ?></div>
                                <small class="text-muted d-block"><?= e($application['original_filename']) ?></small>
                            </div>
                            <a href="<?= base_url('download.php?type=resume&id=' . e($application['resume_id'])) ?>" class="btn btn-sm btn-outline-primary rounded-pill w-100" download>
                                <i class="bi bi-download me-1"></i> Download Submitted Resume
                            </a>
                        <?php else: ?>
                            <p class="text-muted small mb-0">No resume attached.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
