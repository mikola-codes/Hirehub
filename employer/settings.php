<?php
// ========================================================
// HireHub - Employer Account Settings & Security
// ========================================================
require_once __DIR__ . '/../includes/auth-guard.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/csrf.php';

require_role('employer');

$pageTitle = 'Employer Settings';
$user = current_user();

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
                    <h2 class="fw-bold mb-1">Account Settings & Security</h2>
                    <p class="text-muted mb-0">Manage password credentials and account compliance controls.</p>
                </div>
            </div>

            <div class="row g-4">
                <!-- Change Password -->
                <div class="col-lg-6">
                    <div class="card border rounded-4 shadow-sm bg-body p-4 p-md-5">
                        <h5 class="fw-bold mb-3"><i class="bi bi-key text-primary me-2"></i>Change Password</h5>
                        <p class="text-muted small mb-4">Update your password regularly to safeguard your company recruitment portal.</p>

                        <form action="<?= base_url('actions/settings-password-update.php') ?>" method="POST">
                            <?= csrf_field() ?>

                            <div class="mb-3">
                                <label for="current_password" class="form-label fw-semibold">Current Password <span class="text-danger">*</span></label>
                                <input type="password" class="form-control rounded-3" id="current_password" name="current_password" required>
                            </div>

                            <div class="mb-3">
                                <label for="new_password" class="form-label fw-semibold">New Password <span class="text-danger">*</span></label>
                                <input type="password" class="form-control rounded-3" id="new_password" name="new_password" required minlength="8">
                                <div class="form-text">Must be at least 8 characters long.</div>
                            </div>

                            <div class="mb-4">
                                <label for="confirm_password" class="form-label fw-semibold">Confirm New Password <span class="text-danger">*</span></label>
                                <input type="password" class="form-control rounded-3" id="confirm_password" name="confirm_password" required minlength="8">
                            </div>

                            <button type="submit" class="btn btn-primary rounded-pill px-4 py-2 fw-semibold">
                                <i class="bi bi-shield-check me-1"></i> Update Password
                            </button>
                        </form>
                    </div>
                </div>

                <!-- RA 10173 & Account Deactivation -->
                <div class="col-lg-6">
                    <div class="card border-danger border-opacity-25 rounded-4 shadow-sm bg-body p-4 p-md-5">
                        <h5 class="fw-bold text-danger mb-3"><i class="bi bi-shield-slash text-danger me-2"></i>Account Deactivation</h5>
                        <p class="text-muted small mb-3">
                            In compliance with the <strong>Philippine Data Privacy Act of 2012 (RA 10173)</strong>, you have the right to request the deactivation of your account and anonymization of personal credentials.
                        </p>

                        <div class="alert alert-warning border-warning-subtle small rounded-3 mb-4">
                            <strong>Warning:</strong> Deactivating your company account will immediately close all active job postings and withdraw access from your recruitment team.
                        </div>

                        <form action="<?= base_url('actions/account-deactivate.php') ?>" method="POST" onsubmit="return confirm('Are you absolutely certain you wish to deactivate this account?');">
                            <?= csrf_field() ?>

                            <div class="mb-4">
                                <label for="confirm_text" class="form-label fw-semibold">Type <span class="text-danger">DEACTIVATE</span> to confirm:</label>
                                <input type="text" class="form-control rounded-3" id="confirm_text" name="confirm_text" required placeholder="DEACTIVATE">
                            </div>

                            <button type="submit" class="btn btn-outline-danger rounded-pill px-4 py-2 fw-semibold">
                                <i class="bi bi-trash3 me-1"></i> Deactivate Account
                            </button>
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
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
