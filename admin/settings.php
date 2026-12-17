<?php
// ========================================================
// HireHub - Admin Settings & Profile
// ========================================================
require_once __DIR__ . '/../includes/auth-guard.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/csrf.php';

require_role('admin');

$pageTitle = 'Administrator Settings';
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
                    <h2 class="fw-bold mb-1">Administrator Settings</h2>
                    <p class="text-muted mb-0">Manage master credentials, platform environment details, and security controls.</p>
                </div>
            </div>

            <div class="row g-4">
                <!-- Change Password -->
                <div class="col-lg-6">
                    <div class="card border rounded-4 shadow-sm bg-body p-4 p-md-5">
                        <h5 class="fw-bold mb-3"><i class="bi bi-key text-primary me-2"></i>Change Administrator Password</h5>
                        <p class="text-muted small mb-4">Maintain strong passphrases for administrative system control.</p>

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
                                <i class="bi bi-shield-check me-1"></i> Update Admin Password
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Platform Diagnostics & Architecture -->
                <div class="col-lg-6">
                    <div class="card border rounded-4 shadow-sm bg-body p-4 p-md-5">
                        <h5 class="fw-bold mb-3"><i class="bi bi-cpu text-primary me-2"></i>Platform Architecture & Status</h5>
                        <p class="text-muted small mb-4">Runtime environment specifications and system audit.</p>

                        <ul class="list-group list-group-flush small">
                            <li class="list-group-item d-flex justify-content-between align-items-center bg-transparent px-0 py-2">
                                <span class="text-muted">PHP Version:</span>
                                <span class="fw-semibold font-monospace"><?= PHP_VERSION ?></span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center bg-transparent px-0 py-2">
                                <span class="text-muted">Database Server:</span>
                                <span class="fw-semibold font-monospace">MariaDB 10.4.32 (InnoDB)</span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center bg-transparent px-0 py-2">
                                <span class="text-muted">Character Set:</span>
                                <span class="fw-semibold font-monospace">utf8mb4_unicode_ci</span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center bg-transparent px-0 py-2">
                                <span class="text-muted">Web Server:</span>
                                <span class="fw-semibold font-monospace">Apache 2.4.58 (XAMPP)</span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center bg-transparent px-0 py-2">
                                <span class="text-muted">Compliance Standard:</span>
                                <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill">RA 10173 (DPA 2012)</span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center bg-transparent px-0 py-2">
                                <span class="text-muted">Upload Security:</span>
                                <span class="badge bg-info-subtle text-info border border-info-subtle rounded-pill">.htaccess Guard Active</span>
                            </li>
                        </ul>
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
