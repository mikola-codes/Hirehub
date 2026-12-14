<?php
// ========================================================
// HireHub - Admin Job Categories Management
// ========================================================
require_once __DIR__ . '/../includes/auth-guard.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/csrf.php';

require_role('admin');

$pageTitle = 'Job Categories Management';
$pdo = getDBConnection();

$stmtCategories = $pdo->query("
    SELECT jc.*,
           (SELECT COUNT(*) FROM jobs j WHERE j.category_id = jc.id AND j.archived_at IS NULL) AS job_count
    FROM job_categories jc
    ORDER BY jc.name ASC
");
$categories = $stmtCategories->fetchAll();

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
                    <h2 class="fw-bold mb-1">Job Categories</h2>
                    <p class="text-muted mb-0">Organize and manage classification sectors and icons used for candidate discovery.</p>
                </div>
                <div>
                    <button type="button" class="btn btn-primary rounded-pill px-4 py-2 fw-semibold" data-bs-toggle="modal" data-bs-target="#addCategoryModal">
                        <i class="bi bi-plus-circle me-1"></i> Add New Category
                    </button>
                </div>
            </div>

            <!-- Categories Grid -->
            <div class="row g-4">
                <?php foreach ($categories as $cat): ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="card border rounded-4 shadow-sm bg-body p-4 h-100 d-flex flex-column justify-content-between">
                            <div>
                                <div class="d-flex justify-content-between align-items-start mb-3">
                                    <div class="rounded-3 bg-primary-subtle text-primary p-3 fs-3 d-flex align-items-center justify-content-center" style="width: 56px; height: 56px;">
                                        <i class="bi <?= e($cat['icon_class'] ?: 'bi-briefcase') ?>"></i>
                                    </div>
                                    <div>
                                        <?php if ($cat['is_active']): ?>
                                            <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-1">Active</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle rounded-pill px-3 py-1">Inactive</span>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <h5 class="fw-bold mb-1 text-body"><?= e($cat['name']) ?></h5>
                                <p class="text-muted small mb-3"><?= e($cat['slug']) ?></p>
                            </div>

                            <div class="border-top pt-3 d-flex justify-content-between align-items-center">
                                <span class="badge bg-light text-body border rounded-pill px-3 py-1 small">
                                    <i class="bi bi-briefcase me-1"></i> <?= $cat['job_count'] ?> Active Jobs
                                </span>
                                <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#editModal<?= $cat['id'] ?>">
                                    <i class="bi bi-pencil me-1"></i> Edit
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Edit Modal -->
                    <div class="modal fade text-start" id="editModal<?= $cat['id'] ?>" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog modal-dialog-centered">
                            <div class="modal-content rounded-4 border-0 shadow">
                                <div class="modal-header border-bottom p-4">
                                    <h5 class="modal-title fw-bold">Edit Category: <?= e($cat['name']) ?></h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>
                                <form action="<?= base_url('actions/admin-category-save.php') ?>" method="POST" enctype="multipart/form-data">
                                    <div class="modal-body p-4">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="category_id" value="<?= $cat['id'] ?>">

                                        <div class="mb-3">
                                            <label class="form-label fw-semibold">Category Name <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control rounded-3" name="name" required value="<?= e($cat['name']) ?>">
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label fw-semibold">Category Icon</label>
                                            <div class="input-group mb-2">
                                                <span class="input-group-text bg-body-tertiary"><i class="bi <?= e($cat['icon_class'] ?: 'bi-briefcase') ?> text-primary fs-5 hh-icon-preview"></i></span>
                                                <input type="text" class="form-control hh-icon-input" name="icon" value="<?= e($cat['icon_class'] ?: 'bi-briefcase') ?>" placeholder="e.g. bi-code-slash">
                                            </div>
                                            <div class="d-flex flex-wrap gap-1 p-2 border rounded-3 bg-body-tertiary mb-2">
                                                <?php
                                                $presetIcons = ['bi-code-slash', 'bi-palette', 'bi-briefcase', 'bi-megaphone', 'bi-book', 'bi-gear', 'bi-heart-pulse', 'bi-headset', 'bi-graph-up', 'bi-laptop', 'bi-building', 'bi-shield-check', 'bi-cash-stack', 'bi-truck', 'bi-camera', 'bi-tools'];
                                                foreach ($presetIcons as $pIcon): ?>
                                                    <button type="button" class="btn btn-sm btn-outline-secondary hh-pick-icon <?= ($cat['icon_class'] === $pIcon) ? 'active' : '' ?>" data-icon="<?= $pIcon ?>" title="<?= $pIcon ?>">
                                                        <i class="bi <?= $pIcon ?>"></i>
                                                    </button>
                                                <?php endforeach; ?>
                                            </div>
                                            <label class="form-label small text-muted mb-1">Or upload a custom image (PNG, JPG, WEBP, SVG):</label>
                                            <input type="file" class="form-control form-control-sm" name="icon_image" accept="image/png,image/jpeg,image/webp,image/svg+xml">
                                        </div>

                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="is_active" id="active_<?= $cat['id'] ?>" value="1" <?= $cat['is_active'] ? 'checked' : '' ?>>
                                            <label class="form-check-label fw-medium" for="active_<?= $cat['id'] ?>">
                                                Category is active and visible on public search
                                            </label>
                                        </div>
                                    </div>
                                    <div class="modal-footer border-top p-3">
                                        <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                                        <button type="submit" class="btn btn-primary rounded-pill px-4 fw-semibold">Save Changes</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </main>
</div>

<!-- Add Category Modal -->
<div class="modal fade" id="addCategoryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header border-bottom p-4">
                <h5 class="modal-title fw-bold">Add New Job Category</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="<?= base_url('actions/admin-category-save.php') ?>" method="POST">
                <div class="modal-body p-4">
                    <?= csrf_field() ?>
                    <input type="hidden" name="category_id" value="0">

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Category Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control rounded-3" name="name" required placeholder="e.g. Data Science & Machine Learning">
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-semibold">Bootstrap Icon Class</label>
                        <input type="text" class="form-control rounded-3" name="icon" value="bi-briefcase" placeholder="e.g. bi-cpu, bi-cash-coin, bi-megaphone">
                    </div>

                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="is_active" id="add_active" value="1" checked>
                        <label class="form-check-label fw-medium" for="add_active">
                            Set as active immediately
                        </label>
                    </div>
                </div>
                <div class="modal-footer border-top p-3">
                    <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4 fw-semibold">Create Category</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
<script>
document.querySelectorAll('.hh-pick-icon').forEach(btn => {
    btn.addEventListener('click', function() {
        const icon = this.dataset.icon;
        const container = this.closest('.mb-3');
        const input = container.querySelector('.hh-icon-input');
        const preview = container.querySelector('.hh-icon-preview');
        if (input) input.value = icon;
        if (preview) preview.className = 'bi ' + icon + ' text-primary fs-5 hh-icon-preview';
        container.querySelectorAll('.hh-pick-icon').forEach(b => b.classList.remove('active'));
        this.classList.add('active');
    });
});
</script>
