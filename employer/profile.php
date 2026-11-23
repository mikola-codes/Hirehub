<?php
// ========================================================
// HireHub - Employer Company Profile
// ========================================================
require_once __DIR__ . '/../includes/auth-guard.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/csrf.php';

require_role('employer');

$pageTitle = 'Company Profile';
$user = current_user();
$pdo  = getDBConnection();

// Fetch employer profile record
$stmt = $pdo->prepare("SELECT * FROM employer_profiles WHERE user_id = :uid LIMIT 1");
$stmt->execute(['uid' => $user['id']]);
$profile = $stmt->fetch();

if (!$profile) {
    flash_set('danger', 'Employer record missing. Please contact platform support.');
    redirect('employer/dashboard.php');
}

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
                    <h2 class="fw-bold mb-1">Company Profile</h2>
                    <p class="text-muted mb-0">Manage your company branding, overview, and contact information visible to candidates.</p>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <a href="<?= base_url('companies/profile.php?id=' . $profile['id']) ?>" target="_blank" class="btn btn-outline-secondary rounded-pill px-3">
                        <i class="bi bi-box-arrow-up-right me-1"></i> Public Preview
                    </a>
                    <a href="<?= base_url('employer/verification.php') ?>" class="btn btn-outline-primary rounded-pill px-3">
                        <i class="bi bi-patch-check me-1"></i> Verification Status
                    </a>
                </div>
            </div>

            <div class="row g-4">
                <!-- Left Column: Company Card & Status -->
                <div class="col-lg-4">
                    <div class="card border rounded-4 shadow-sm bg-body p-4 text-center mb-4">
                        <div class="position-relative d-inline-block mx-auto mb-3">
                            <?php if (!empty($profile['logo']) && file_exists(__DIR__ . '/../' . $profile['logo'])): ?>
                                <img src="<?= base_url($profile['logo']) ?>" alt="<?= e($profile['company_name']) ?>" class="rounded-4 border shadow-sm object-fit-cover" style="width: 100px; height: 100px;">
                            <?php else: ?>
                                <div class="rounded-4 bg-primary-subtle text-primary d-flex align-items-center justify-content-center fw-bold fs-2 border" style="width: 100px; height: 100px;">
                                    <?= strtoupper(substr($profile['company_name'], 0, 1)) ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <h4 class="fw-bold mb-1"><?= e($profile['company_name']) ?></h4>
                        <p class="text-muted small mb-3"><?= e($profile['tagline'] ?? 'No tagline set') ?></p>

                        <!-- Verification Badge -->
                        <div class="mb-3">
                            <?php if ($profile['verification_status'] === 'verified'): ?>
                                <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2 rounded-pill">
                                    <i class="bi bi-patch-check-fill me-1"></i> Verified Employer
                                </span>
                            <?php elseif ($profile['verification_status'] === 'pending'): ?>
                                <span class="badge bg-warning-subtle text-warning border border-warning-subtle px-3 py-2 rounded-pill">
                                    <i class="bi bi-hourglass-split me-1"></i> Verification Pending
                                </span>
                            <?php elseif ($profile['verification_status'] === 'rejected'): ?>
                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-3 py-2 rounded-pill">
                                    <i class="bi bi-x-circle me-1"></i> Verification Rejected
                                </span>
                            <?php else: ?>
                                <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle px-3 py-2 rounded-pill">
                                    <i class="bi bi-shield me-1"></i> Unverified
                                </span>
                            <?php endif; ?>
                        </div>

                        <div class="border-top pt-3 text-start small text-muted d-flex flex-column gap-2">
                            <div>
                                <i class="bi bi-envelope text-primary me-2"></i>
                                <?= e($user['email']) ?>
                            </div>
                            <?php if (!empty($profile['website'])): ?>
                                <div>
                                    <i class="bi bi-globe text-primary me-2"></i>
                                    <a href="<?= e($profile['website']) ?>" target="_blank" class="text-decoration-none text-muted">
                                        <?= e($profile['website']) ?>
                                    </a>
                                </div>
                            <?php endif; ?>
                            <?php if (!empty($profile['location'])): ?>
                                <div>
                                    <i class="bi bi-geo-alt text-primary me-2"></i>
                                    <?= e($profile['location']) ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Right Column: Profile Edit Form -->
                <div class="col-lg-8">
                    <div class="card border rounded-4 shadow-sm bg-body p-4 p-md-5">
                        <h5 class="fw-bold mb-4">Edit Company Information</h5>

                        <form action="<?= base_url('actions/profile-employer-update.php') ?>" method="POST" enctype="multipart/form-data">
                            <?= csrf_field() ?>

                            <div class="row g-3 mb-3">
                                <div class="col-md-7">
                                    <label for="company_name" class="form-label fw-semibold">Company Name <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control rounded-3" id="company_name" name="company_name" required value="<?= e($profile['company_name']) ?>">
                                </div>
                                <div class="col-md-5">
                                    <label for="industry" class="form-label fw-semibold">Industry</label>
                                    <select class="form-select rounded-3" id="industry" name="industry">
                                        <option value="">Select Industry</option>
                                        <?php
                                        $industries = [
                                            'Information Technology', 'Software & Web Development', 'Financial Services & Banking',
                                            'Healthcare & Biotechnology', 'BPO & Customer Support', 'Education & Training',
                                            'E-Commerce & Retail', 'Digital Marketing & Media', 'Engineering & Construction',
                                            'Logistics & Supply Chain', 'Telecommunications', 'Other'
                                        ];
                                        foreach ($industries as $ind):
                                        ?>
                                            <option value="<?= $ind ?>" <?= ($profile['industry'] === $ind) ? 'selected' : '' ?>><?= $ind ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="tagline" class="form-label fw-semibold">Company Tagline / Slogan</label>
                                <input type="text" class="form-control rounded-3" id="tagline" name="tagline" placeholder="e.g. Empowering Next-Gen Cloud Innovations" value="<?= e($profile['tagline'] ?? '') ?>">
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label for="company_size" class="form-label fw-semibold">Company Size</label>
                                    <select class="form-select rounded-3" id="company_size" name="company_size">
                                        <option value="">Select Size</option>
                                        <option value="1-10 employees" <?= ($profile['company_size'] === '1-10 employees') ? 'selected' : '' ?>>1-10 employees (Startup)</option>
                                        <option value="11-50 employees" <?= ($profile['company_size'] === '11-50 employees') ? 'selected' : '' ?>>11-50 employees (Small)</option>
                                        <option value="51-200 employees" <?= ($profile['company_size'] === '51-200 employees') ? 'selected' : '' ?>>51-200 employees (Medium)</option>
                                        <option value="201-500 employees" <?= ($profile['company_size'] === '201-500 employees') ? 'selected' : '' ?>>201-500 employees (Mid-Enterprise)</option>
                                        <option value="500+ employees" <?= ($profile['company_size'] === '500+ employees') ? 'selected' : '' ?>>500+ employees (Enterprise)</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label for="website" class="form-label fw-semibold">Website URL</label>
                                    <input type="url" class="form-control rounded-3" id="website" name="website" placeholder="https://example.com" value="<?= e($profile['website'] ?? '') ?>">
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="location" class="form-label fw-semibold">Headquarters / Office Address</label>
                                <input type="text" class="form-control rounded-3" id="location" name="location" placeholder="e.g. BGC, Taguig City, Metro Manila" value="<?= e($profile['location'] ?? '') ?>">
                            </div>

                            <div class="mb-3">
                                <label for="logo" class="form-label fw-semibold">Company Logo</label>
                                <input type="file" class="form-control rounded-3" id="logo" name="logo" accept=".jpg,.jpeg,.png,.webp,.svg">
                                <div class="form-text">Accepted formats: JPG, PNG, WEBP, SVG (Max: 2MB). Recommended square aspect ratio.</div>
                            </div>

                            <div class="mb-4">
                                <label for="description" class="form-label fw-semibold">About Company / Overview</label>
                                <textarea class="form-control rounded-3" id="description" name="description" rows="5" placeholder="Share your company mission, culture, team values, and why candidates should join..."><?= e($profile['description'] ?? '') ?></textarea>
                            </div>

                            <div class="d-flex justify-content-end">
                                <button type="submit" class="btn btn-primary rounded-pill px-4 py-2 fw-semibold">
                                    <i class="bi bi-check-lg me-1"></i> Save Changes
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
