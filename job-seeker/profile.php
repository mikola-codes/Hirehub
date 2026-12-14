<?php
// ========================================================
// HireHub - Job Seeker Profile Management
// ========================================================

require_once __DIR__ . '/../includes/auth-guard.php';
require_once __DIR__ . '/../includes/csrf.php';

require_role('seeker');

$pageTitle = 'My Profile';
$user = current_user();
$pdo  = getDBConnection();

// Fetch Profile
$stmtProf = $pdo->prepare("SELECT * FROM job_seeker_profiles WHERE user_id = :uid LIMIT 1");
$stmtProf->execute(['uid' => $user['id']]);
$seeker = $stmtProf->fetch();
$seekerId = $seeker ? (int)$seeker['id'] : 0;

// Fetch Education
$stmtEdu = $pdo->prepare("SELECT * FROM seeker_education WHERE seeker_id = :sid ORDER BY start_year DESC");
$stmtEdu->execute(['sid' => $seekerId]);
$educationList = $stmtEdu->fetchAll();

// Fetch Work Experience
$stmtExp = $pdo->prepare("SELECT * FROM seeker_experience WHERE seeker_id = :sid ORDER BY start_date DESC");
$stmtExp->execute(['sid' => $seekerId]);
$experienceList = $stmtExp->fetchAll();

// Fetch Skills
$stmtSkills = $pdo->prepare("SELECT * FROM seeker_skills WHERE seeker_id = :sid ORDER BY skill_name ASC");
$stmtSkills->execute(['sid' => $seekerId]);
$skillsList = $stmtSkills->fetchAll();

// Check Campus Verification Badge
$stmtVer = $pdo->prepare("SELECT is_verified FROM school_verifications WHERE seeker_id = :sid AND is_verified = 1");
$stmtVer->execute(['sid' => $seekerId]);
$isCampusVerified = (bool)$stmtVer->fetch();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="hh-dashboard-wrapper">
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

    <div class="hh-main-content">
        <?php require_once __DIR__ . '/../includes/topbar.php'; ?>

        <div class="hh-body-container">
            <?= render_flash() ?>

            <!-- Profile Header Card -->
            <div class="card hh-card p-4 mb-4">
                <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
                    <div class="d-flex align-items-center gap-3">
                        <div class="hh-avatar overflow-hidden" style="width: 64px; height: 64px; font-size: 1.75rem;">
                            <?php
                            $avatarMatches = glob(__DIR__ . '/../assets/uploads/avatars/seeker_' . (int)$user['id'] . '.*') ?: [];
                            if (!empty($avatarMatches)):
                                $avatarUrl = base_url('assets/uploads/avatars/' . basename($avatarMatches[0])) . '?v=' . filemtime($avatarMatches[0]);
                            ?>
                                <img src="<?= e($avatarUrl) ?>" alt="Profile Photo" class="w-100 h-100 object-fit-cover rounded-circle">
                            <?php else: ?>
                                <?= strtoupper(substr($seeker['first_name'] ?? 'U', 0, 1)) ?>
                            <?php endif; ?>
                        </div>
                        <div>
                            <div class="d-flex align-items-center gap-2">
                                <h4 class="fw-bold mb-0"><?= e($seeker['first_name'] . ' ' . $seeker['last_name']) ?></h4>
                                <?php if ($isCampusVerified): ?>
                                    <span class="badge bg-primary rounded-pill px-2 py-1 small" title="Verified Campus Affiliate">
                                        <i class="bi bi-patch-check-fill me-1"></i> School Verified
                                    </span>
                                <?php endif; ?>
                            </div>
                            <p class="text-muted small mb-0"><?= e($seeker['headline'] ?? 'Job Seeker on HireHub') ?></p>
                            <small class="text-muted"><i class="bi bi-geo-alt me-1"></i><?= e($seeker['location'] ?? 'Location not specified') ?></small>
                        </div>
                    </div>
                    <div>
                        <a href="<?= base_url('job-seeker/resume.php') ?>" class="btn btn-outline-primary hh-btn-pill px-4">
                            <i class="bi bi-file-earmark-pdf me-1"></i> Manage Resumes
                        </a>
                    </div>
                </div>
            </div>

            <!-- Tabbed / Multi-Section Grid -->
            <div class="row g-4">
                <!-- Left Column: Personal Demographics Form -->
                <div class="col-lg-7">
                    <div class="card hh-card p-4">
                        <h5 class="fw-bold mb-3"><i class="bi bi-person-lines-fill text-primary me-2"></i>Personal Information</h5>
                        <form action="<?= base_url('actions/profile-seeker-update.php') ?>" method="POST" enctype="multipart/form-data">
                            <?= csrf_field() ?>

                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Profile Photo (Optional, PNG/JPG/WEBP, max 2MB)</label>
                                <input type="file" name="profile_photo" class="form-control form-control-sm" accept="image/png,image/jpeg,image/webp">
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-sm-6">
                                    <label class="form-label small fw-semibold">First Name</label>
                                    <input type="text" name="first_name" class="form-control" value="<?= e($seeker['first_name']) ?>" required>
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label small fw-semibold">Last Name</label>
                                    <input type="text" name="last_name" class="form-control" value="<?= e($seeker['last_name']) ?>" required>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Professional Headline</label>
                                <input type="text" name="headline" class="form-control" value="<?= e($seeker['headline']) ?>" placeholder="e.g. Junior Web Developer | BSCS Student">
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-sm-6">
                                    <label class="form-label small fw-semibold">Phone Number</label>
                                    <input type="tel" name="phone" class="form-control" value="<?= e($seeker['phone']) ?>" placeholder="+63 912 345 6789">
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label small fw-semibold">Location (City, Country)</label>
                                    <input type="text" name="location" class="form-control" value="<?= e($seeker['location']) ?>" placeholder="e.g. Manila, Philippines">
                                </div>
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-sm-6">
                                    <label class="form-label small fw-semibold">Gender</label>
                                    <select name="gender" class="form-select">
                                        <option value="">Select gender...</option>
                                        <option value="male" <?= $seeker['gender'] === 'male' ? 'selected' : '' ?>>Male</option>
                                        <option value="female" <?= $seeker['gender'] === 'female' ? 'selected' : '' ?>>Female</option>
                                        <option value="prefer_not_to_say" <?= $seeker['gender'] === 'prefer_not_to_say' ? 'selected' : '' ?>>Prefer not to say</option>
                                        <option value="other" <?= $seeker['gender'] === 'other' ? 'selected' : '' ?>>Other</option>
                                    </select>
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label small fw-semibold">School / University</label>
                                    <input type="text" name="school_name" class="form-control" value="<?= e($seeker['school_name']) ?>" placeholder="e.g. Pamantasan Lungsod">
                                </div>
                            </div>

                            <div class="mb-3 form-check">
                                <input type="checkbox" class="form-check-input" id="schoolAffiliated" name="is_school_affiliated" value="1" <?= $seeker['is_school_affiliated'] ? 'checked' : '' ?>>
                                <label class="form-check-label small" for="schoolAffiliated">
                                    I am currently a student or alumnus of the school community
                                </label>
                            </div>

                            <div class="mb-4">
                                <label class="form-label small fw-semibold">About / Professional Bio</label>
                                <textarea name="bio" class="form-control" rows="4" placeholder="Brief summary of your academic background, career goals, and technical passions..."><?= e($seeker['bio']) ?></textarea>
                            </div>

                            <button type="submit" class="btn btn-primary px-4 fw-semibold">Save Changes</button>
                        </form>
                    </div>
                </div>

                <!-- Right Column: Skills & School Badge Status -->
                <div class="col-lg-5">
                    <!-- Skills Section -->
                    <div class="card hh-card p-4 mb-4" id="skills-section">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h5 class="fw-bold mb-0"><i class="bi bi-stars text-primary me-2"></i>Skills & Competencies</h5>
                        </div>

                        <!-- Add Skill Form -->
                        <form action="<?= base_url('actions/seeker-skill-save.php') ?>" method="POST" class="input-group mb-3">
                            <?= csrf_field() ?>
                            <input type="text" name="skill_name" class="form-control" placeholder="Add skill (e.g. PHP, MySQL)" required>
                            <button type="submit" class="btn btn-outline-primary fw-semibold"><i class="bi bi-plus-lg"></i> Add</button>
                        </form>

                        <!-- Skill Tags Cloud -->
                        <div class="d-flex flex-wrap gap-2">
                            <?php if (empty($skillsList)): ?>
                                <p class="text-muted small mb-0">No skills added yet. Add relevant skills to improve job matching.</p>
                            <?php else: ?>
                                <?php foreach ($skillsList as $sk): ?>
                                    <span class="badge bg-body border rounded-pill px-3 py-2 text-body d-inline-flex align-items-center gap-2 small">
                                        <?= e($sk['skill_name']) ?>
                                        <form action="<?= base_url('actions/seeker-skill-delete.php') ?>" method="POST" class="d-inline m-0 p-0">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="id" value="<?= e($sk['id']) ?>">
                                            <button type="submit" class="btn-close btn-close-white-dark p-0" style="font-size: 0.65rem;" title="Remove skill"></button>
                                        </form>
                                    </span>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- School Affiliation Verification Card -->
                    <div class="card hh-card p-4">
                        <h6 class="fw-bold mb-2"><i class="bi bi-mortarboard text-primary me-2"></i>Campus Badge Status</h6>
                        <?php if ($isCampusVerified): ?>
                            <div class="alert alert-success border rounded-3 p-3 mb-0 small">
                                <i class="bi bi-check-circle-fill me-1"></i> Your school email is verified! Employers see your verified campus badge on applications.
                            </div>
                        <?php else: ?>
                            <p class="text-muted small mb-3">
                                Verify your school email to earn a verified student/alumni badge on your profile and applications.
                            </p>
                            <a href="<?= base_url('job-seeker/settings.php#school-badge') ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                                Verify School Email &rarr;
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Education & Experience Full-Width Sections -->
            <div class="row g-4 mt-2">
                <!-- Education Section -->
                <div class="col-lg-6" id="education-section">
                    <div class="card hh-card p-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h5 class="fw-bold mb-0"><i class="bi bi-book text-primary me-2"></i>Education History</h5>
                            <button class="btn btn-sm btn-outline-primary rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#addEduModal">
                                <i class="bi bi-plus-lg me-1"></i> Add
                            </button>
                        </div>

                        <?php if (empty($educationList)): ?>
                            <div class="p-4 text-center text-muted small border rounded-3">
                                No educational qualifications added yet.
                            </div>
                        <?php else: ?>
                            <div class="d-flex flex-column gap-3">
                                <?php foreach ($educationList as $edu): ?>
                                    <div class="p-3 border rounded-3 bg-body d-flex justify-content-between align-items-start">
                                        <div>
                                            <h6 class="fw-bold mb-0 small"><?= e($edu['institution']) ?></h6>
                                            <div class="text-primary small fw-medium"><?= e($edu['degree']) ?> <?= $edu['field_of_study'] ? 'in ' . e($edu['field_of_study']) : '' ?></div>
                                            <small class="text-muted">
                                                <?= e($edu['start_year']) ?> — <?= $edu['is_current'] ? 'Present (Enrolled)' : e($edu['end_year']) ?>
                                            </small>
                                        </div>
                                        <form action="<?= base_url('actions/seeker-education-delete.php') ?>" method="POST" onsubmit="return confirm('Remove this education entry?');">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="id" value="<?= e($edu['id']) ?>">
                                            <button type="submit" class="btn btn-sm btn-link text-danger p-0"><i class="bi bi-trash"></i></button>
                                        </form>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Experience Section -->
                <div class="col-lg-6" id="experience-section">
                    <div class="card hh-card p-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h5 class="fw-bold mb-0"><i class="bi bi-briefcase text-primary me-2"></i>Work Experience & Internships</h5>
                            <button class="btn btn-sm btn-outline-primary rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#addExpModal">
                                <i class="bi bi-plus-lg me-1"></i> Add
                            </button>
                        </div>

                        <?php if (empty($experienceList)): ?>
                            <div class="p-4 text-center text-muted small border rounded-3">
                                No prior work or internship experience listed.
                            </div>
                        <?php else: ?>
                            <div class="d-flex flex-column gap-3">
                                <?php foreach ($experienceList as $exp): ?>
                                    <div class="p-3 border rounded-3 bg-body d-flex justify-content-between align-items-start">
                                        <div>
                                            <h6 class="fw-bold mb-0 small"><?= e($exp['job_title']) ?></h6>
                                            <div class="text-primary small fw-medium"><?= e($exp['company']) ?> <?= $exp['location'] ? '• ' . e($exp['location']) : '' ?></div>
                                            <small class="text-muted d-block mb-1">
                                                <?= date('M Y', strtotime($exp['start_date'])) ?> — <?= $exp['is_current'] ? 'Present' : date('M Y', strtotime($exp['end_date'])) ?>
                                            </small>
                                            <?php if ($exp['description']): ?>
                                                <p class="text-muted small mb-0"><?= nl2br(e($exp['description'])) ?></p>
                                            <?php endif; ?>
                                        </div>
                                        <form action="<?= base_url('actions/seeker-experience-delete.php') ?>" method="POST" onsubmit="return confirm('Remove this experience entry?');">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="id" value="<?= e($exp['id']) ?>">
                                            <button type="submit" class="btn btn-sm btn-link text-danger p-0"><i class="bi bi-trash"></i></button>
                                        </form>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

<!-- Modal: Add Education -->
<div class="modal fade" id="addEduModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Add Education Entry</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="<?= base_url('actions/seeker-education-save.php') ?>" method="POST">
                <div class="modal-body">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">School / University Name</label>
                        <input type="text" name="institution" class="form-control" placeholder="e.g. Pamantasan Lungsod" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Degree / Program</label>
                        <input type="text" name="degree" class="form-control" placeholder="e.g. BS Computer Science" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Field of Study / Major</label>
                        <input type="text" name="field_of_study" class="form-control" placeholder="e.g. Software Engineering">
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Start Year</label>
                            <input type="number" name="start_year" class="form-control" value="<?= date('Y') - 2 ?>" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">End Year</label>
                            <input type="number" name="end_year" class="form-control" value="<?= date('Y') + 2 ?>">
                        </div>
                    </div>
                    <div class="form-check">
                        <input type="checkbox" name="is_current" value="1" class="form-check-input" id="eduCurrent">
                        <label class="form-check-label small" for="eduCurrent">I am currently enrolled here</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-primary px-3">Save Education</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Add Experience -->
<div class="modal fade" id="addExpModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Add Work Experience</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="<?= base_url('actions/seeker-experience-save.php') ?>" method="POST">
                <div class="modal-body">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Company / Organization</label>
                        <input type="text" name="company" class="form-control" placeholder="e.g. TechCorp Solutions" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Job Title / Role</label>
                        <input type="text" name="job_title" class="form-control" placeholder="e.g. Web Development Intern" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Location</label>
                        <input type="text" name="location" class="form-control" placeholder="e.g. Taguig or Remote">
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Start Date</label>
                            <input type="date" name="start_date" class="form-control" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">End Date</label>
                            <input type="date" name="end_date" class="form-control">
                        </div>
                    </div>
                    <div class="form-check mb-3">
                        <input type="checkbox" name="is_current" value="1" class="form-check-input" id="expCurrent">
                        <label class="form-check-label small" for="expCurrent">I am currently working in this role</label>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Responsibilities & Highlights</label>
                        <textarea name="description" class="form-control" rows="3" placeholder="Key contributions, tools used, and achievements..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-primary px-3">Save Experience</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
