<?php
// ========================================================
// HireHub - Employer Job Posting Form (Create / Edit)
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

$jobId = (int)($_GET['id'] ?? 0);
$job   = null;
$skillsList = [];

if ($jobId > 0) {
    // Edit Mode: Verify employer owns this job
    $stmtJob = $pdo->prepare("SELECT * FROM jobs WHERE id = :id AND employer_id = :eid");
    $stmtJob->execute(['id' => $jobId, 'eid' => $profile['id']]);
    $job = $stmtJob->fetch();

    if (!$job) {
        flash_set('danger', 'Job posting not found or unauthorized.');
        redirect('employer/jobs.php');
    }

    // Fetch existing skills
    $stmtSkills = $pdo->prepare("SELECT skill_name FROM job_skills WHERE job_id = :jid ORDER BY id ASC");
    $stmtSkills->execute(['jid' => $jobId]);
    $skillsList = $stmtSkills->fetchAll(PDO::FETCH_COLUMN);
    $pageTitle = 'Edit Job: ' . $job['title'];
} else {
    $pageTitle = 'Post a New Job';
}

// Fetch active categories
$categories = $pdo->query("SELECT * FROM job_categories ORDER BY name ASC")->fetchAll();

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
                    <h2 class="fw-bold mb-1"><?= $jobId ? 'Edit Job Posting' : 'Post a New Opportunity' ?></h2>
                    <p class="text-muted mb-0">Fill in the role details, skills required, and compensation below to connect with qualified candidates.</p>
                </div>
                <div>
                    <a href="<?= base_url('employer/jobs.php') ?>" class="btn btn-outline-secondary rounded-pill px-4">
                        <i class="bi bi-arrow-left me-1"></i> Back to Jobs
                    </a>
                </div>
            </div>

            <!-- Verification Status Notice -->
            <?php if ($profile['verification_status'] !== 'verified'): ?>
                <div class="alert alert-warning border-warning-subtle rounded-4 p-3 mb-4 d-flex align-items-center gap-3">
                    <i class="bi bi-info-circle-fill fs-4 text-warning"></i>
                    <div>
                        <strong>Notice:</strong> Your company is currently unverified. Any published job postings will be held in <strong>Pending Approval</strong> until your business registration documents are verified by administrators.
                        <a href="<?= base_url('employer/verification.php') ?>" class="alert-link ms-1">Submit documents here</a>.
                    </div>
                </div>
            <?php endif; ?>

            <div class="card border rounded-4 shadow-sm bg-body p-4 p-md-5">
                <form action="<?= base_url('actions/job-save.php') ?>" method="POST">
                    <?= csrf_field() ?>
                    <input type="hidden" name="job_id" value="<?= $jobId ?>">

                    <!-- Section 1: Basic Information -->
                    <h5 class="fw-bold text-primary mb-3"><i class="bi bi-briefcase me-2"></i>1. Job Overview</h5>
                    <div class="row g-3 mb-4">
                        <div class="col-md-8">
                            <label for="title" class="form-label fw-semibold">Job Title <span class="text-danger">*</span></label>
                            <input type="text" class="form-control rounded-3" id="title" name="title" required placeholder="e.g. Junior PHP / Laravel Developer" value="<?= e($job['title'] ?? '') ?>">
                        </div>
                        <div class="col-md-4">
                            <label for="category_id" class="form-label fw-semibold">Job Category <span class="text-danger">*</span></label>
                            <select class="form-select rounded-3" id="category_id" name="category_id" required>
                                <option value="">Select Category</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= $cat['id'] ?>" <?= (($job['category_id'] ?? 0) == $cat['id']) ? 'selected' : '' ?>>
                                        <?= e($cat['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <!-- Section 2: Type, Workplace & Experience -->
                    <div class="row g-3 mb-4">
                        <div class="col-md-4">
                            <label for="job_type" class="form-label fw-semibold">Employment Type <span class="text-danger">*</span></label>
                            <select class="form-select rounded-3" id="job_type" name="job_type" required>
                                <option value="full_time" <?= (($job['job_type'] ?? '') === 'full_time') ? 'selected' : '' ?>>Full Time</option>
                                <option value="part_time" <?= (($job['job_type'] ?? '') === 'part_time') ? 'selected' : '' ?>>Part Time</option>
                                <option value="internship" <?= (($job['job_type'] ?? '') === 'internship') ? 'selected' : '' ?>>Internship / OJT</option>
                                <option value="contract" <?= (($job['job_type'] ?? '') === 'contract') ? 'selected' : '' ?>>Contract / Project</option>
                                <option value="remote" <?= (($job['job_type'] ?? '') === 'remote') ? 'selected' : '' ?>>Remote</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="experience_level" class="form-label fw-semibold">Experience Level <span class="text-danger">*</span></label>
                            <select class="form-select rounded-3" id="experience_level" name="experience_level" required>
                                <option value="entry" <?= (($job['experience_level'] ?? '') === 'entry') ? 'selected' : '' ?>>Entry Level / Fresh Graduate</option>
                                <option value="mid" <?= (($job['experience_level'] ?? '') === 'mid') ? 'selected' : '' ?>>Mid Level (1-3 Years)</option>
                                <option value="senior" <?= (($job['experience_level'] ?? '') === 'senior') ? 'selected' : '' ?>>Senior Level (4+ Years)</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="location_type" class="form-label fw-semibold">Workplace Type <span class="text-danger">*</span></label>
                            <select class="form-select rounded-3" id="location_type" name="location_type" required>
                                <option value="on_site" <?= (($job['location_type'] ?? '') === 'on_site') ? 'selected' : '' ?>>On-site</option>
                                <option value="hybrid" <?= (($job['location_type'] ?? '') === 'hybrid') ? 'selected' : '' ?>>Hybrid</option>
                                <option value="remote" <?= (($job['location_type'] ?? '') === 'remote') ? 'selected' : '' ?>>Remote</option>
                            </select>
                        </div>
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-md-8">
                            <label for="location_address" class="form-label fw-semibold">Workplace Location / Address</label>
                            <input type="text" class="form-control rounded-3" id="location_address" name="location_address" placeholder="e.g. BGC, Taguig City, Metro Manila" value="<?= e($job['location_address'] ?? ($profile['location'] ?? '')) ?>">
                        </div>
                        <div class="col-md-4">
                            <label for="deadline" class="form-label fw-semibold">Application Deadline <span class="text-danger">*</span></label>
                            <input type="date" class="form-control rounded-3" id="deadline" name="deadline" required min="<?= date('Y-m-d') ?>" value="<?= e($job['deadline'] ?? date('Y-m-d', strtotime('+30 days'))) ?>">
                        </div>
                    </div>

                    <!-- Section 3: Compensation -->
                    <hr class="my-4">
                    <h5 class="fw-bold text-primary mb-3"><i class="bi bi-cash-stack me-2"></i>2. Salary & Compensation</h5>
                    <div class="row g-3 mb-4">
                        <div class="col-md-4">
                            <label for="salary_min" class="form-label fw-semibold">Minimum Salary (₱)</label>
                            <input type="number" step="0.01" class="form-control rounded-3" id="salary_min" name="salary_min" placeholder="e.g. 25000" value="<?= e($job['salary_min'] ?? '') ?>">
                        </div>
                        <div class="col-md-4">
                            <label for="salary_max" class="form-label fw-semibold">Maximum Salary (₱)</label>
                            <input type="number" step="0.01" class="form-control rounded-3" id="salary_max" name="salary_max" placeholder="e.g. 35000" value="<?= e($job['salary_max'] ?? '') ?>">
                        </div>
                        <div class="col-md-4">
                            <label for="salary_period" class="form-label fw-semibold">Payment Frequency</label>
                            <select class="form-select rounded-3" id="salary_period" name="salary_period">
                                <option value="monthly" <?= (($job['salary_period'] ?? '') === 'monthly') ? 'selected' : '' ?>>Per Month</option>
                                <option value="hourly" <?= (($job['salary_period'] ?? '') === 'hourly') ? 'selected' : '' ?>>Per Hour</option>
                                <option value="yearly" <?= (($job['salary_period'] ?? '') === 'yearly') ? 'selected' : '' ?>>Per Year</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="is_salary_negotiable" name="is_salary_negotiable" value="1" <?= (!empty($job['is_salary_negotiable'])) ? 'checked' : '' ?>>
                                <label class="form-check-label fw-medium" for="is_salary_negotiable">
                                    Salary is negotiable based on candidate experience
                                </label>
                            </div>
                        </div>
                    </div>

                    <!-- Section 4: Skills & Details -->
                    <hr class="my-4">
                    <h5 class="fw-bold text-primary mb-3"><i class="bi bi-stars me-2"></i>3. Role Description & Required Skills</h5>

                    <div class="mb-3">
                        <label for="skills" class="form-label fw-semibold">Required Skills (Comma separated)</label>
                        <input type="text" class="form-control rounded-3" id="skills" name="skills" placeholder="e.g. PHP, MySQL, JavaScript, Bootstrap, Git" value="<?= e(implode(', ', $skillsList)) ?>">
                        <div class="form-text">These skills power our automated recommendation algorithm for student candidates.</div>
                    </div>

                    <div class="mb-3">
                        <label for="description" class="form-label fw-semibold">Job Description <span class="text-danger">*</span></label>
                        <textarea class="form-control rounded-3" id="description" name="description" rows="6" required placeholder="Describe the day-to-day role responsibilities, team structure, and projects..."><?= e($job['description'] ?? '') ?></textarea>
                    </div>

                    <div class="mb-3">
                        <label for="requirements" class="form-label fw-semibold">Qualifications & Requirements</label>
                        <textarea class="form-control rounded-3" id="requirements" name="requirements" rows="4" placeholder="e.g. Degree in Computer Science, familiarity with OOP principles, strong problem-solving skills..."><?= e($job['requirements'] ?? '') ?></textarea>
                    </div>

                    <div class="mb-4">
                        <label for="benefits" class="form-label fw-semibold">Perks & Benefits</label>
                        <textarea class="form-control rounded-3" id="benefits" name="benefits" rows="3" placeholder="e.g. Health insurance (HMO), flexible hours, equipment allowance, 13th month pay..."><?= e($job['benefits'] ?? '') ?></textarea>
                    </div>

                    <div class="d-flex justify-content-between align-items-center pt-3 border-top">
                        <a href="<?= base_url('employer/jobs.php') ?>" class="btn btn-outline-secondary rounded-pill px-4">Cancel</a>
                        <div class="d-flex gap-2">
                            <button type="submit" name="action_type" value="draft" class="btn btn-outline-secondary rounded-pill px-4">
                                Save as Draft
                            </button>
                            <button type="submit" name="action_type" value="publish" class="btn btn-primary rounded-pill px-5 fw-semibold">
                                <?= $jobId ? 'Update Posting' : 'Publish Job Posting' ?>
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
