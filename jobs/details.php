<?php
// ========================================================
// HireHub - Job Details View & Application Modal
// ========================================================

require_once __DIR__ . '/../includes/auth-guard.php';
require_once __DIR__ . '/../includes/csrf.php';

$jobId = (int)($_GET['id'] ?? 0);
if (!$jobId) {
    redirect('jobs/index.php');
}

$pdo = getDBConnection();

// Increment views count
$pdo->prepare("UPDATE jobs SET views_count = views_count + 1 WHERE id = :id")->execute(['id' => $jobId]);

// Fetch Job with Employer and Category Info
$stmt = $pdo->prepare("
    SELECT j.*, ep.id AS employer_profile_id, ep.company_name, ep.company_logo, ep.company_website, 
           ep.company_size, ep.industry, ep.address AS company_address, ep.description AS company_description,
           jc.name AS category_name
    FROM jobs j
    JOIN employer_profiles ep ON j.employer_id = ep.id
    JOIN job_categories jc ON j.category_id = jc.id
    WHERE j.id = :id AND j.archived_at IS NULL
    LIMIT 1
");
$stmt->execute(['id' => $jobId]);
$job = $stmt->fetch();

if (!$job) {
    flash_set('danger', 'Job posting not found or has been archived.');
    redirect('jobs/index.php');
}

// Fetch Required Skills
$stmtSkills = $pdo->prepare("SELECT skill_name FROM job_skills WHERE job_id = :id");
$stmtSkills->execute(['id' => $jobId]);
$jobSkills = $stmtSkills->fetchAll(PDO::FETCH_COLUMN);

// Check User Context
$user = current_user();
$existingApplication = null;
$isSaved = false;
$seekerResumes = [];
$isExpired = (strtotime($job['deadline']) < strtotime(date('Y-m-d')));

if ($user && $user['role'] === 'seeker') {
    $stmtSeeker = $pdo->prepare("SELECT id FROM job_seeker_profiles WHERE user_id = :uid");
    $stmtSeeker->execute(['uid' => $user['id']]);
    $seekerId = (int)$stmtSeeker->fetchColumn();

    // Check existing application
    $stmtApp = $pdo->prepare("SELECT * FROM applications WHERE job_id = :jid AND seeker_id = :sid LIMIT 1");
    $stmtApp->execute(['jid' => $jobId, 'sid' => $seekerId]);
    $existingApplication = $stmtApp->fetch();

    // Check if saved
    $stmtSaved = $pdo->prepare("SELECT id FROM saved_jobs WHERE seeker_id = :sid AND job_id = :jid LIMIT 1");
    $stmtSaved->execute(['sid' => $seekerId, 'jid' => $jobId]);
    $isSaved = (bool)$stmtSaved->fetch();

    // Fetch user resumes
    $stmtRes = $pdo->prepare("SELECT * FROM resumes WHERE seeker_id = :sid AND deleted_at IS NULL ORDER BY is_default DESC");
    $stmtRes->execute(['sid' => $seekerId]);
    $seekerResumes = $stmtRes->fetchAll();
}

$pageTitle = $job['title'] . ' at ' . $job['company_name'];
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="container py-4">
    <?= render_flash() ?>

    <div class="row g-4">
        <!-- Main Job Specification Column -->
        <div class="col-lg-8">
            <div class="card border rounded-4 p-4 shadow-sm bg-body mb-4">
                <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start gap-3 mb-4">
                    <div class="d-flex align-items-start gap-3 flex-grow-1" style="min-width: 0;">
                        <div class="hh-company-logo mt-1 flex-shrink-0" style="width: 56px; height: 56px; font-size: 1.4rem;">
                            <?= strtoupper(substr($job['company_name'], 0, 2)) ?>
                        </div>
                        <div class="flex-grow-1" style="min-width: 0;">
                            <h3 class="fw-bold mb-1 text-break"><?= e($job['title']) ?></h3>
                            <div class="text-muted small">
                                <a href="<?= base_url('companies/profile.php?id=' . e($job['employer_profile_id'])) ?>" class="text-muted text-decoration-none fw-semibold">
                                    <?= e($job['company_name']) ?>
                                </a>
                                • <i class="bi bi-geo-alt"></i> <?= e($job['location_address'] ?: ucfirst($job['location_type'])) ?>
                            </div>
                        </div>
                    </div>

                    <!-- Bookmark Button -->
                    <?php if ($user && $user['role'] === 'seeker'): ?>
                        <form action="<?= base_url('actions/save-job.php') ?>" method="POST" class="m-0">
                            <?= csrf_field() ?>
                            <input type="hidden" name="job_id" value="<?= e($job['id']) ?>">
                            <button type="submit" class="btn btn-outline-secondary rounded-pill px-3 py-2 small" title="<?= $isSaved ? 'Remove Bookmark' : 'Save Job' ?>">
                                <i class="bi <?= $isSaved ? 'bi-bookmark-fill text-primary' : 'bi-bookmark' ?> me-1"></i>
                                <?= $isSaved ? 'Saved' : 'Save Job' ?>
                            </button>
                        </form>
                    <?php endif; ?>
                </div>

                <!-- Metadata Badges Grid -->
                <div class="row g-3 p-3 rounded-3 bg-body-tertiary mb-4">
                    <div class="col-6 col-sm-3">
                        <small class="text-muted d-block" style="font-size: 0.75rem;">Salary Range</small>
                        <span class="fw-bold text-primary small"><?= format_currency($job['salary_min']) ?></span>
                    </div>
                    <div class="col-6 col-sm-3">
                        <small class="text-muted d-block" style="font-size: 0.75rem;">Job Type</small>
                        <span class="fw-semibold small"><?= e(ucfirst(str_replace('_', ' ', $job['job_type']))) ?></span>
                    </div>
                    <div class="col-6 col-sm-3">
                        <small class="text-muted d-block" style="font-size: 0.75rem;">Experience</small>
                        <span class="fw-semibold small"><?= e(ucfirst($job['experience_level'])) ?></span>
                    </div>
                    <div class="col-6 col-sm-3">
                        <small class="text-muted d-block" style="font-size: 0.75rem;">Deadline</small>
                        <span class="fw-semibold small <?= $isExpired ? 'text-danger' : '' ?>">
                            <?= format_date($job['deadline']) ?>
                        </span>
                    </div>
                </div>

                <!-- Job Description -->
                <div class="mb-4">
                    <h5 class="fw-bold mb-3">Job Overview</h5>
                    <div class="text-muted lh-base">
                        <?= nl2br(e($job['description'])) ?>
                    </div>
                </div>

                <!-- Qualifications / Requirements -->
                <?php if ($job['requirements']): ?>
                    <div class="mb-4">
                        <h5 class="fw-bold mb-3">Qualifications & Requirements</h5>
                        <div class="text-muted lh-base">
                            <?= nl2br(e($job['requirements'])) ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Benefits -->
                <?php if ($job['benefits']): ?>
                    <div class="mb-4">
                        <h5 class="fw-bold mb-3">Benefits & Perks</h5>
                        <div class="text-muted lh-base">
                            <?= nl2br(e($job['benefits'])) ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Required Skills Tags -->
                <?php if (!empty($jobSkills)): ?>
                    <div class="mb-4">
                        <h5 class="fw-bold mb-3">Key Skills</h5>
                        <div class="d-flex flex-wrap gap-2">
                            <?php foreach ($jobSkills as $sk): ?>
                                <span class="badge bg-body-secondary text-body rounded-pill px-3 py-2 border small">
                                    <?= e($sk) ?>
                                </span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Application Action Card / Area -->
                <div class="pt-4 border-top mt-4">
                    <?php if ($isExpired): ?>
                        <div class="alert alert-secondary border rounded-3 p-3 mb-0 small">
                            <i class="bi bi-clock-history me-1"></i> This job posting expired on <?= format_date($job['deadline']) ?> and is no longer accepting new applications.
                        </div>

                    <?php elseif (!$user): ?>
                        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-center gap-3 p-3 border rounded-3 bg-body-tertiary">
                            <div>
                                <h6 class="fw-bold mb-0">Interested in this position?</h6>
                                <small class="text-muted">Sign in to your HireHub account to submit your resume.</small>
                            </div>
                            <a href="<?= base_url('auth/login.php') ?>" class="btn btn-primary rounded-pill px-4">
                                Log in to Apply
                            </a>
                        </div>

                    <?php elseif ($user['role'] !== 'seeker'): ?>
                        <div class="alert alert-info border rounded-3 p-3 mb-0 small">
                            <i class="bi bi-info-circle me-1"></i> You are logged in as an <strong><?= e(ucfirst($user['role'])) ?></strong>. Only Job Seeker accounts can submit applications.
                        </div>

                    <?php elseif ($existingApplication): ?>
                        <!-- User has already interacted with this job -->
                        <div class="p-4 border rounded-4 bg-body-tertiary">
                            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3">
                                <div>
                                    <small class="text-muted d-block">Application Status</small>
                                    <div class="d-flex align-items-center gap-2 mt-1">
                                        <?= get_status_badge($existingApplication['status']) ?>
                                        <small class="text-muted">Applied on <?= format_date($existingApplication['applied_at']) ?></small>
                                    </div>
                                </div>

                                <div>
                                    <?php if ($existingApplication['status'] === 'withdrawn'): ?>
                                        <form action="<?= base_url('actions/reapply.php') ?>" method="POST" class="d-inline">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="job_id" value="<?= e($job['id']) ?>">
                                            <button type="submit" class="btn btn-primary rounded-pill px-4">
                                                <i class="bi bi-arrow-repeat me-1"></i> Reapply for Job
                                            </button>
                                        </form>
                                    <?php elseif (in_array($existingApplication['status'], ['submitted', 'under_review', 'shortlisted'])): ?>
                                        <form action="<?= base_url('actions/withdraw.php') ?>" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you wish to withdraw your application?');">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="application_id" value="<?= e($existingApplication['id']) ?>">
                                            <button type="submit" class="btn btn-outline-danger rounded-pill px-3">
                                                <i class="bi bi-x-circle me-1"></i> Withdraw Application
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                    <?php else: ?>
                        <!-- Ready to Apply -->
                        <button class="btn btn-primary btn-lg rounded-pill px-5 fw-bold" data-bs-toggle="modal" data-bs-target="#applyModal">
                            Apply Now
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Right Column: Company Snapshot -->
        <div class="col-lg-4">
            <div class="card border rounded-4 p-4 shadow-sm bg-body sticky-top" style="top: 90px;">
                <h6 class="fw-bold mb-3"><i class="bi bi-building text-primary me-2"></i>About the Employer</h6>
                <div class="d-flex align-items-center gap-3 mb-3">
                    <div class="hh-company-logo">
                        <?= strtoupper(substr($job['company_name'], 0, 2)) ?>
                    </div>
                    <div>
                        <h6 class="fw-bold mb-0 small"><?= e($job['company_name']) ?></h6>
                        <small class="text-muted"><?= e($job['industry']) ?></small>
                    </div>
                </div>

                <p class="text-muted small mb-3">
                    <?= e(substr($job['company_description'] ?? 'Verified corporate employer on HireHub.', 0, 160)) ?>...
                </p>

                <div class="d-flex flex-column gap-2 small text-muted border-top pt-3 mb-3">
                    <div><i class="bi bi-people me-2"></i>Company Size: <?= e($job['company_size'] ?? 'Undisclosed') ?></div>
                    <div><i class="bi bi-geo-alt me-2"></i><?= e($job['company_address'] ?? 'Philippines') ?></div>
                    <?php if ($job['company_website']): ?>
                        <div><i class="bi bi-globe me-2"></i><a href="<?= e($job['company_website']) ?>" target="_blank" class="text-primary text-decoration-none"><?= e($job['company_website']) ?></a></div>
                    <?php endif; ?>
                </div>

                <a href="<?= base_url('companies/profile.php?id=' . e($job['employer_profile_id'])) ?>" class="btn btn-outline-secondary btn-sm rounded-pill w-100">
                    View Company Profile
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Apply for Job (APP-01) -->
<?php if ($user && $user['role'] === 'seeker' && !$existingApplication && !$isExpired): ?>
<div class="modal fade" id="applyModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Apply for <?= e($job['title']) ?></h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="<?= base_url('actions/apply.php') ?>" method="POST">
                <div class="modal-body">
                    <?= csrf_field() ?>
                    <input type="hidden" name="job_id" value="<?= e($job['id']) ?>">

                    <?php if (empty($seekerResumes)): ?>
                        <div class="alert alert-warning border rounded-3 p-3 small mb-3">
                            <i class="bi bi-exclamation-triangle-fill me-1"></i> You have not uploaded any PDF resumes yet.
                        </div>
                        <p class="small text-muted mb-3">Please upload a resume first before submitting an application.</p>
                        <a href="<?= base_url('job-seeker/resume.php') ?>" class="btn btn-sm btn-primary rounded-pill px-3">
                            Upload Resume Now &rarr;
                        </a>
                    <?php else: ?>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Select Resume to Submit</label>
                            <select name="resume_id" class="form-select" required>
                                <?php foreach ($seekerResumes as $res): ?>
                                    <option value="<?= e($res['id']) ?>" <?= $res['is_default'] ? 'selected' : '' ?>>
                                        <?= e($res['file_title']) ?> (<?= e($res['original_filename']) ?>) <?= $res['is_default'] ? '★ Default' : '' ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="form-text small">Employers will view this exact PDF document.</div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Cover Letter / Pitch (Optional)</label>
                            <textarea name="cover_letter" class="form-control" rows="4" placeholder="Introduce yourself and explain why your skills make you a strong fit for this role..."></textarea>
                        </div>
                    <?php endif; ?>
                </div>

                <?php if (!empty($seekerResumes)): ?>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-sm btn-primary px-4 fw-semibold">Submit Application</button>
                    </div>
                <?php endif; ?>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
