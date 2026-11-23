<?php
// ========================================================
// HireHub - Employer Applicant Review & Evaluation Details
// ========================================================
require_once __DIR__ . '/../includes/auth-guard.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/csrf.php';

require_role('employer');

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

$appId = (int)($_GET['id'] ?? 0);

// Fetch application and verify employer owns the job
$stmtApp = $pdo->prepare("
    SELECT a.*, j.title AS job_title, j.job_type, j.location_type, j.employer_id,
           jsp.id AS profile_id, jsp.first_name, jsp.last_name, jsp.headline, jsp.bio, jsp.location,
           jsp.phone, jsp.is_school_affiliated,
           u.email AS candidate_email,
           r.id AS resume_file_id, r.original_filename AS resume_name, r.stored_filename
    FROM applications a
    JOIN jobs j ON a.job_id = j.id
    JOIN job_seeker_profiles jsp ON a.seeker_id = jsp.id
    JOIN users u ON jsp.user_id = u.id
    LEFT JOIN resumes r ON a.resume_id = r.id
    WHERE a.id = :aid AND j.employer_id = :eid
");
$stmtApp->execute(['aid' => $appId, 'eid' => $profile['id']]);
$application = $stmtApp->fetch();

if (!$application) {
    flash_set('danger', 'Application record not found or unauthorized.');
    redirect('employer/applicants.php');
}

$pageTitle = 'Review Candidate: ' . $application['first_name'] . ' ' . $application['last_name'];

// Fetch seeker skills
$stmtSkills = $pdo->prepare("SELECT skill_name FROM seeker_skills WHERE seeker_id = :sid ORDER BY skill_name ASC");
$stmtSkills->execute(['sid' => $application['profile_id']]);
$candidateSkills = $stmtSkills->fetchAll(PDO::FETCH_COLUMN);

// Fetch seeker education
$stmtEdu = $pdo->prepare("SELECT * FROM seeker_education WHERE seeker_id = :sid ORDER BY start_year DESC");
$stmtEdu->execute(['sid' => $application['profile_id']]);
$candidateEducation = $stmtEdu->fetchAll();

// Fetch seeker experience
$stmtExp = $pdo->prepare("SELECT * FROM seeker_experience WHERE seeker_id = :sid ORDER BY start_date DESC");
$stmtExp->execute(['sid' => $application['profile_id']]);
$candidateExperience = $stmtExp->fetchAll();

// Fetch status timeline (joining users for changer details)
$stmtHistory = $pdo->prepare("
    SELECT h.*, u.email AS changer_email, u.role AS changer_role
    FROM application_status_history h
    JOIN users u ON h.changed_by_user_id = u.id
    WHERE h.application_id = :aid
    ORDER BY h.created_at DESC
");
$stmtHistory->execute(['aid' => $appId]);
$statusHistory = $stmtHistory->fetchAll();

// Fetch private employer notes
$stmtNotes = $pdo->prepare("
    SELECT n.*, u.email AS author_email
    FROM application_notes n
    JOIN users u ON n.author_id = u.id
    WHERE n.application_id = :aid
    ORDER BY n.created_at DESC
");
$stmtNotes->execute(['aid' => $appId]);
$privateNotes = $stmtNotes->fetchAll();

// Fetch scheduled interviews for this application
$stmtInterviews = $pdo->prepare("
    SELECT * FROM interviews WHERE application_id = :aid ORDER BY scheduled_at ASC
");
$stmtInterviews->execute(['aid' => $appId]);
$interviews = $stmtInterviews->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="hh-dashboard-layout">
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="hh-main-content">
        <?php require_once __DIR__ . '/../includes/topbar.php'; ?>

        <div class="container-fluid p-4">
            <?= render_flash() ?>

            <!-- Top Header & Action Buttons -->
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
                <div>
                    <a href="<?= base_url('employer/applicants.php') ?>" class="text-decoration-none small text-muted mb-2 d-inline-block">
                        <i class="bi bi-arrow-left me-1"></i> Back to All Applicants
                    </a>
                    <h2 class="fw-bold mb-1">
                        <?= e($application['first_name'] . ' ' . $application['last_name']) ?>
                        <?php if ($application['is_school_affiliated']): ?>
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill fs-6 fw-normal ms-2">
                                <i class="bi bi-patch-check-fill me-1"></i> Verified Student
                            </span>
                        <?php endif; ?>
                    </h2>
                    <p class="text-muted mb-0">
                        Applied for <strong><?= e($application['job_title']) ?></strong> on <?= format_date($application['applied_at']) ?>
                    </p>
                </div>

                <div class="d-flex align-items-center gap-2">
                    <!-- Status Badge -->
                    <div><?= get_status_badge($application['status']) ?></div>

                    <!-- Action: Update Status Modal Trigger -->
                    <?php if ($application['status'] !== 'withdrawn'): ?>
                        <button type="button" class="btn btn-outline-primary rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#statusModal">
                            <i class="bi bi-pencil-square me-1"></i> Update Stage
                        </button>
                        <button type="button" class="btn btn-primary rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#interviewModal">
                            <i class="bi bi-calendar-plus me-1"></i> Schedule Interview
                        </button>
                    <?php endif; ?>
                </div>
            </div>

            <div class="row g-4">
                <!-- Left Column: Candidate Profile & Resume -->
                <div class="col-lg-8">
                    <!-- Candidate Bio & Contact Card -->
                    <div class="card border rounded-4 shadow-sm bg-body p-4 mb-4">
                        <div class="d-flex align-items-start justify-content-between mb-3">
                            <div>
                                <h5 class="fw-bold mb-1"><?= e($application['headline'] ?? 'Candidate Profile') ?></h5>
                                <div class="text-muted small d-flex flex-wrap gap-3">
                                    <span><i class="bi bi-envelope text-primary me-1"></i> <?= e($application['candidate_email']) ?></span>
                                    <?php if (!empty($application['phone'])): ?>
                                        <span><i class="bi bi-telephone text-primary me-1"></i> <?= e($application['phone']) ?></span>
                                    <?php endif; ?>
                                    <?php if (!empty($application['location'])): ?>
                                        <span><i class="bi bi-geo-alt text-primary me-1"></i> <?= e($application['location']) ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <?php if (!empty($application['bio'])): ?>
                            <div class="border-top pt-3 text-body">
                                <h6 class="fw-bold text-muted small text-uppercase">Summary</h6>
                                <p class="mb-0 lh-base"><?= nl2br(e($application['bio'])) ?></p>
                            </div>
                        <?php endif; ?>

                        <!-- Skills Cloud -->
                        <?php if (!empty($candidateSkills)): ?>
                            <div class="border-top pt-3 mt-3">
                                <h6 class="fw-bold text-muted small text-uppercase mb-2">Technical Skills</h6>
                                <div class="d-flex flex-wrap gap-1">
                                    <?php foreach ($candidateSkills as $sk): ?>
                                        <span class="badge bg-secondary-subtle text-body border rounded-pill px-3 py-1">
                                            <?= e($sk) ?>
                                        </span>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Submitted Cover Letter -->
                    <?php if (!empty($application['cover_letter'])): ?>
                        <div class="card border rounded-4 shadow-sm bg-body p-4 mb-4">
                            <h5 class="fw-bold mb-3"><i class="bi bi-envelope-open text-primary me-2"></i>Cover Letter</h5>
                            <div class="p-3 bg-body-tertiary rounded-3 lh-base text-body">
                                <?= nl2br(e($application['cover_letter'])) ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Attached Resume Document Card -->
                    <div class="card border rounded-4 shadow-sm bg-body p-4 mb-4">
                        <div class="d-flex align-items-center justify-content-between">
                            <div class="d-flex align-items-center gap-3">
                                <div class="rounded-3 bg-danger-subtle text-danger p-3 fs-3">
                                    <i class="bi bi-file-earmark-pdf"></i>
                                </div>
                                <div>
                                    <h6 class="fw-bold mb-1"><?= e($application['resume_name'] ?? 'Candidate_Resume.pdf') ?></h6>
                                    <span class="small text-muted">Official Submitted Application Resume</span>
                                </div>
                            </div>
                            <?php if ($application['resume_file_id']): ?>
                                <a href="<?= base_url('download.php?type=resume&id=' . $application['resume_file_id']) ?>" target="_blank" class="btn btn-outline-primary rounded-pill px-4">
                                    <i class="bi bi-download me-1"></i> View / Download Resume
                                </a>
                            <?php else: ?>
                                <span class="badge bg-secondary-subtle text-secondary px-3 py-2">No file attached</span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Work Experience & Education -->
                    <div class="card border rounded-4 shadow-sm bg-body p-4 mb-4">
                        <h5 class="fw-bold mb-3"><i class="bi bi-briefcase text-primary me-2"></i>Work Experience & Education</h5>
                        <div class="row g-4">
                            <div class="col-md-6">
                                <h6 class="fw-bold text-muted small text-uppercase mb-3">Work History</h6>
                                <?php if (empty($candidateExperience)): ?>
                                    <p class="text-muted small">No work experience listed.</p>
                                <?php else: ?>
                                    <div class="d-flex flex-column gap-3">
                                        <?php foreach ($candidateExperience as $exp): ?>
                                            <div class="border-start border-2 border-primary ps-3">
                                                <div class="fw-bold"><?= e($exp['job_title']) ?></div>
                                                <div class="small text-muted"><?= e($exp['company']) ?></div>
                                                <div class="small text-muted"><?= format_date($exp['start_date']) ?> — <?= $exp['is_current'] ? 'Present' : format_date($exp['end_date']) ?></div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="col-md-6">
                                <h6 class="fw-bold text-muted small text-uppercase mb-3">Education History</h6>
                                <?php if (empty($candidateEducation)): ?>
                                    <p class="text-muted small">No education entries listed.</p>
                                <?php else: ?>
                                    <div class="d-flex flex-column gap-3">
                                        <?php foreach ($candidateEducation as $edu): ?>
                                            <div class="border-start border-2 border-success ps-3">
                                                <div class="fw-bold"><?= e($edu['institution']) ?></div>
                                                <div class="small text-body"><?= e($edu['degree']) ?> in <?= e($edu['field_of_study'] ?? 'General') ?></div>
                                                <div class="small text-muted"><?= e($edu['start_year']) ?> — <?= e($edu['end_year'] ?? 'Present') ?></div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right Column: Status Timeline, Scheduled Interviews & Private Notes -->
                <div class="col-lg-4">
                    <!-- Scheduled Interviews -->
                    <?php if (!empty($interviews)): ?>
                        <div class="card border rounded-4 shadow-sm bg-body p-4 mb-4">
                            <h6 class="fw-bold mb-3"><i class="bi bi-calendar-event text-primary me-2"></i>Scheduled Interviews</h6>
                            <div class="d-flex flex-column gap-3">
                                <?php foreach ($interviews as $iv): ?>
                                    <div class="p-3 bg-body-tertiary rounded-3 border">
                                        <div class="fw-bold text-primary mb-1">
                                            <?= date('M d, Y', strtotime($iv['scheduled_at'])) ?> at <?= date('h:i A', strtotime($iv['scheduled_at'])) ?>
                                        </div>
                                        <div class="small mb-1">
                                            <span class="badge bg-light text-body border rounded-pill px-2 py-0 me-1">
                                                <?= ucfirst(str_replace('_', ' ', $iv['mode'])) ?>
                                            </span>
                                            <?php if (str_starts_with($iv['location_or_link'], 'http')): ?>
                                                <a href="<?= e($iv['location_or_link']) ?>" target="_blank" class="text-decoration-none">
                                                    Meeting Link
                                                </a>
                                            <?php else: ?>
                                                <?= e($iv['location_or_link']) ?>
                                            <?php endif; ?>
                                        </div>
                                        <?php if (!empty($iv['notes'])): ?>
                                            <div class="small text-muted fst-italic">
                                                "<?= e($iv['notes']) ?>"
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Internal Team Notes -->
                    <div class="card border rounded-4 shadow-sm bg-body p-4 mb-4">
                        <h6 class="fw-bold mb-3"><i class="bi bi-journal-text text-primary me-2"></i>Internal Evaluation Notes</h6>
                        <p class="text-muted small mb-3">Private team notes are only visible to your hiring managers.</p>

                        <form action="<?= base_url('actions/applicant-note-save.php') ?>" method="POST" class="mb-4">
                            <?= csrf_field() ?>
                            <input type="hidden" name="application_id" value="<?= $appId ?>">
                            <div class="mb-2">
                                <textarea name="note" class="form-control rounded-3 small" rows="3" placeholder="Add an interview rating, key takeaway, or candidate feedback..." required></textarea>
                            </div>
                            <button type="submit" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                                <i class="bi bi-plus-lg me-1"></i> Add Note
                            </button>
                        </form>

                        <div class="d-flex flex-column gap-2" style="max-height: 280px; overflow-y: auto;">
                            <?php if (empty($privateNotes)): ?>
                                <p class="text-muted small mb-0">No internal notes added yet.</p>
                            <?php else: ?>
                                <?php foreach ($privateNotes as $pn): ?>
                                    <div class="p-2 border-bottom small">
                                        <div class="d-flex justify-content-between text-muted mb-1">
                                            <strong><?= e($pn['author_email']) ?></strong>
                                            <span><?= time_ago($pn['created_at']) ?></span>
                                        </div>
                                        <p class="mb-0 text-body"><?= nl2br(e($pn['note'])) ?></p>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Application Audit History Timeline -->
                    <div class="card border rounded-4 shadow-sm bg-body p-4">
                        <h6 class="fw-bold mb-3"><i class="bi bi-clock-history text-primary me-2"></i>Stage History Audit</h6>
                        <div class="d-flex flex-column gap-3 small">
                            <?php foreach ($statusHistory as $sh): ?>
                                <div class="border-start border-2 border-primary ps-3">
                                    <div class="fw-semibold text-body">
                                        <?= ucfirst(str_replace('_', ' ', $sh['new_status'])) ?>
                                    </div>
                                    <div class="text-muted" style="font-size: 0.8rem;">
                                        By <?= e($sh['changer_email']) ?> (<?= ucfirst($sh['changer_role']) ?>) • <?= format_date($sh['created_at']) ?>
                                    </div>
                                    <?php if (!empty($sh['comment'])): ?>
                                        <div class="text-muted mt-1 fst-italic">"<?= e($sh['comment']) ?>"</div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<!-- Modal 1: Update Application Status -->
<div class="modal fade" id="statusModal" tabindex="-1" aria-labelledby="statusModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header border-bottom p-4">
                <h5 class="modal-title fw-bold" id="statusModalLabel">Transition Application Stage</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="<?= base_url('actions/applicant-status-update.php') ?>" method="POST">
                <div class="modal-body p-4">
                    <?= csrf_field() ?>
                    <input type="hidden" name="application_id" value="<?= $appId ?>">

                    <div class="mb-3">
                        <label for="status" class="form-label fw-semibold">New Stage <span class="text-danger">*</span></label>
                        <select class="form-select rounded-3" id="status" name="status" required>
                            <option value="under_review" <?= ($application['status'] === 'under_review') ? 'selected' : '' ?>>Under Review</option>
                            <option value="shortlisted" <?= ($application['status'] === 'shortlisted') ? 'selected' : '' ?>>Shortlisted</option>
                            <option value="interview" <?= ($application['status'] === 'interview') ? 'selected' : '' ?>>Interview Stage</option>
                            <option value="hired" <?= ($application['status'] === 'hired') ? 'selected' : '' ?>>Hired / Job Offer</option>
                            <option value="rejected" <?= ($application['status'] === 'rejected') ? 'selected' : '' ?>>Declined / Rejected</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="status_note" class="form-label fw-semibold">Audit Feedback / Internal Note</label>
                        <textarea class="form-control rounded-3" id="status_note" name="status_note" rows="3" placeholder="Add an optional comment explaining this transition..."></textarea>
                    </div>
                </div>
                <div class="modal-footer border-top p-3">
                    <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4 fw-semibold">Save Transition</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal 2: Schedule Interview -->
<div class="modal fade" id="interviewModal" tabindex="-1" aria-labelledby="interviewModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header border-bottom p-4">
                <h5 class="modal-title fw-bold" id="interviewModalLabel">Schedule Candidate Interview</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="<?= base_url('actions/interview-save.php') ?>" method="POST">
                <div class="modal-body p-4">
                    <?= csrf_field() ?>
                    <input type="hidden" name="application_id" value="<?= $appId ?>">

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="interview_date" class="form-label fw-semibold">Date <span class="text-danger">*</span></label>
                            <input type="date" class="form-control rounded-3" id="interview_date" name="interview_date" required min="<?= date('Y-m-d') ?>">
                        </div>
                        <div class="col-md-6">
                            <label for="interview_time" class="form-label fw-semibold">Time <span class="text-danger">*</span></label>
                            <input type="time" class="form-control rounded-3" id="interview_time" name="interview_time" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="mode" class="form-label fw-semibold">Interview Mode <span class="text-danger">*</span></label>
                        <select class="form-select rounded-3" id="mode" name="mode" required>
                            <option value="virtual">Virtual (Google Meet / Zoom / Teams)</option>
                            <option value="in_person">In-Person (Office / On-Site)</option>
                            <option value="phone">Phone Call</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="location_or_link" class="form-label fw-semibold">Meeting Link or Location Address <span class="text-danger">*</span></label>
                        <input type="text" class="form-control rounded-3" id="location_or_link" name="location_or_link" required placeholder="https://meet.google.com/xyz or Office Address">
                    </div>

                    <div class="mb-2">
                        <label for="notes" class="form-label fw-semibold">Instructions for Candidate</label>
                        <textarea class="form-control rounded-3" id="notes" name="notes" rows="3" placeholder="Please bring your portfolio or prepare for a 30-minute technical discussion..."></textarea>
                    </div>
                </div>
                <div class="modal-footer border-top p-3">
                    <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4 fw-semibold">Book & Notify Candidate</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
