<?php
// ========================================================
// HireHub - Job Seeker Account Settings & School Badge
// ========================================================

require_once __DIR__ . '/../includes/auth-guard.php';
require_once __DIR__ . '/../includes/csrf.php';

require_role('seeker');

$pageTitle = 'Account Settings';
$user = current_user();
$pdo  = getDBConnection();

$stmtProf = $pdo->prepare("SELECT id FROM job_seeker_profiles WHERE user_id = :uid");
$stmtProf->execute(['uid' => $user['id']]);
$seekerId = (int)$stmtProf->fetchColumn();

// Fetch School Verification
$stmtVer = $pdo->prepare("SELECT * FROM school_verifications WHERE seeker_id = :sid LIMIT 1");
$stmtVer->execute(['sid' => $seekerId]);
$schoolVer = $stmtVer->fetch();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="hh-dashboard-wrapper">
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

    <div class="hh-main-content">
        <?php require_once __DIR__ . '/../includes/topbar.php'; ?>

        <div class="hh-body-container">
            <?= render_flash() ?>

            <div class="mb-4">
                <h2 class="fw-bold mb-1">Account & Privacy Settings</h2>
                <p class="text-muted mb-0 small">Manage your security credentials, campus affiliations, and data privacy options</p>
            </div>

            <div class="row g-4">
                <!-- Change Password Card (AUTH-05) -->
                <div class="col-lg-6">
                    <div class="card hh-card p-4">
                        <h5 class="fw-bold mb-3"><i class="bi bi-shield-lock text-primary me-2"></i>Change Password</h5>
                        <form action="<?= base_url('actions/settings-password-update.php') ?>" method="POST">
                            <?= csrf_field() ?>

                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Current Password</label>
                                <input type="password" name="current_password" class="form-control" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label small fw-semibold">New Password (Min. 8 characters)</label>
                                <input type="password" name="new_password" class="form-control" minlength="8" required>
                            </div>

                            <div class="mb-4">
                                <label class="form-label small fw-semibold">Confirm New Password</label>
                                <input type="password" name="confirm_password" class="form-control" minlength="8" required>
                            </div>

                            <button type="submit" class="btn btn-primary px-4 fw-semibold">Update Password</button>
                        </form>
                    </div>
                </div>

                <!-- School Affiliation Verification (SEEK-04) -->
                <div class="col-lg-6" id="school-badge">
                    <div class="card hh-card p-4">
                        <h5 class="fw-bold mb-2"><i class="bi bi-mortarboard text-primary me-2"></i>Campus Affiliation Badge</h5>
                        <p class="text-muted small mb-3">
                            Connect your university or college email (e.g. <code>@school.edu.ph</code>) to display a verified student/alumni badge on all your job applications.
                        </p>

                        <?php if ($schoolVer && $schoolVer['is_verified']): ?>
                            <div class="p-3 border rounded-3 bg-success-subtle border-success-subtle text-success d-flex align-items-center gap-3">
                                <i class="bi bi-patch-check-fill fs-3"></i>
                                <div>
                                    <div class="fw-bold small">Campus Affiliation Verified</div>
                                    <small><?= e($schoolVer['school_email']) ?> • Verified on <?= format_date($schoolVer['verified_at']) ?></small>
                                </div>
                            </div>
                        <?php else: ?>
                            <!-- Step 1: Request Code -->
                            <form action="<?= base_url('actions/school-verify.php') ?>" method="POST" class="mb-3">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="request_code">
                                <label class="form-label small fw-semibold">School Email Address</label>
                                <div class="input-group">
                                    <input type="email" name="school_email" class="form-control" value="<?= e($schoolVer['school_email'] ?? '') ?>" placeholder="student@school.edu.ph" required>
                                    <button type="submit" class="btn btn-outline-primary fw-semibold">Get Code</button>
                                </div>
                            </form>

                            <!-- Step 2: Confirm Code -->
                            <?php if ($schoolVer && !$schoolVer['is_verified']): ?>
                                <form action="<?= base_url('actions/school-verify.php') ?>" method="POST" class="p-3 border rounded-3 bg-body-tertiary">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="verify_code">
                                    <label class="form-label small fw-semibold">Enter 6-Digit Confirmation Code</label>
                                    <div class="input-group">
                                        <input type="text" name="verification_code" class="form-control" placeholder="123456" maxlength="6" required>
                                        <button type="submit" class="btn btn-primary fw-semibold">Verify Badge</button>
                                    </div>
                                    <div class="form-text small text-muted">Simulated code was provided in the notification alert above.</div>
                                </form>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Data Privacy & Deactivation (AUTH-07, RA 10173) -->
                <div class="col-12" id="privacy-deactivation">
                    <div class="card hh-card p-4 border-danger-subtle">
                        <h5 class="fw-bold text-danger mb-2"><i class="bi bi-shield-slash text-danger me-2"></i>Data Privacy & Account Deactivation</h5>
                        <p class="text-muted small mb-3">
                            In compliance with the <strong>Philippine Data Privacy Act of 2012 (RA 10173)</strong>, you retain the right to withdraw consent and request the deactivation and erasure of your personal recruitment information.
                        </p>

                        <form action="<?= base_url('actions/account-deactivate.php') ?>" method="POST" onsubmit="return confirm('Are you absolutely sure you want to deactivate your HireHub account?');" class="row g-3 align-items-center">
                            <?= csrf_field() ?>
                            <div class="col-sm-6 col-md-5">
                                <label class="form-label small fw-semibold">Type <code>DEACTIVATE</code> to confirm:</label>
                                <input type="text" name="confirm_deactivation" class="form-control form-control-sm" placeholder="DEACTIVATE" required>
                            </div>
                            <div class="col-sm-6 col-md-4 pt-sm-4">
                                <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-4">
                                    Deactivate My Account
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Appearance & Theme -->
                <div class="col-12">
                    <div class="card hh-card p-4 d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3">
                        <div>
                            <h5 class="fw-bold mb-1"><i class="bi bi-palette text-primary me-2"></i>Appearance & Theme</h5>
                            <p class="text-muted small mb-0">Switch between Light Mode and Dark Mode across your HireHub workspace.</p>
                        </div>
                        <button type="button" class="btn btn-outline-primary rounded-pill px-4 fw-semibold hh-theme-toggle text-nowrap">
                            <i class="bi bi-moon-stars hh-theme-icon me-1"></i> Toggle Dark / Light Mode
                        </button>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
