<?php
// ========================================================
// HireHub - Admin Employer Verification Review Queue
// ========================================================
require_once __DIR__ . '/../includes/auth-guard.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/csrf.php';

require_role('admin');

$pageTitle = 'Employer Verification Reviews';
$pdo = getDBConnection();

$statusFilter = trim($_GET['status'] ?? 'pending');

$where = "1=1";
$params = [];

if ($statusFilter !== 'all') {
    $where .= " AND ep.verification_status = :status";
    $params['status'] = $statusFilter;
}

$stmtEmployers = $pdo->prepare("
    SELECT ep.*, u.email,
           (SELECT COUNT(*) FROM employer_documents ed WHERE ed.employer_id = ep.id) AS document_count,
           (SELECT COUNT(*) FROM jobs j WHERE j.employer_id = ep.id) AS total_jobs
    FROM employer_profiles ep
    JOIN users u ON ep.user_id = u.id
    WHERE {$where}
    ORDER BY ep.updated_at DESC
");
$stmtEmployers->execute($params);
$employers = $stmtEmployers->fetchAll();

// Counts for status tabs
$countPending  = (int)$pdo->query("SELECT COUNT(*) FROM employer_profiles WHERE verification_status = 'pending'")->fetchColumn();
$countVerified = (int)$pdo->query("SELECT COUNT(*) FROM employer_profiles WHERE verification_status = 'verified'")->fetchColumn();
$countRejected = (int)$pdo->query("SELECT COUNT(*) FROM employer_profiles WHERE verification_status = 'rejected'")->fetchColumn();
$countAll      = (int)$pdo->query("SELECT COUNT(*) FROM employer_profiles")->fetchColumn();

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
                    <h2 class="fw-bold mb-1">Employer Verification Queue</h2>
                    <p class="text-muted mb-0">Audit submitted business documents (SEC, BIR 2303, Mayor's Permits) and manage verification badges.</p>
                </div>
            </div>

            <!-- Status Tabs -->
            <ul class="nav nav-pills mb-4 gap-2 border-bottom pb-3">
                <li class="nav-item">
                    <a class="nav-link rounded-pill px-3 <?= $statusFilter === 'pending' ? 'active' : '' ?>" href="<?= base_url('admin/employers.php?status=pending') ?>">
                        <i class="bi bi-hourglass-split me-1"></i> Pending Review <span class="badge bg-warning-subtle text-warning ms-1"><?= $countPending ?></span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link rounded-pill px-3 <?= $statusFilter === 'verified' ? 'active' : '' ?>" href="<?= base_url('admin/employers.php?status=verified') ?>">
                        <i class="bi bi-patch-check me-1"></i> Verified <span class="badge bg-success-subtle text-success ms-1"><?= $countVerified ?></span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link rounded-pill px-3 <?= $statusFilter === 'rejected' ? 'active' : '' ?>" href="<?= base_url('admin/employers.php?status=rejected') ?>">
                        <i class="bi bi-x-circle me-1"></i> Rejected <span class="badge bg-danger-subtle text-danger ms-1"><?= $countRejected ?></span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link rounded-pill px-3 <?= $statusFilter === 'all' ? 'active' : '' ?>" href="<?= base_url('admin/employers.php?status=all') ?>">
                        All Employers <span class="badge bg-secondary-subtle text-secondary ms-1"><?= $countAll ?></span>
                    </a>
                </li>
            </ul>

            <!-- Employer Queue -->
            <?php if (empty($employers)): ?>
                <div class="card border rounded-4 shadow-sm bg-body p-5 text-center">
                    <div class="display-6 text-muted mb-3"><i class="bi bi-shield-check"></i></div>
                    <h5 class="fw-bold mb-2">No Verification Requests</h5>
                    <p class="text-muted small mb-0">There are currently no employers matching the '<?= e($statusFilter) ?>' review queue.</p>
                </div>
            <?php else: ?>
                <div class="d-flex flex-column gap-4">
                    <?php foreach ($employers as $emp): ?>
                        <?php
                            // Fetch documents for this employer
                            $stmtDocs = $pdo->prepare("SELECT * FROM employer_documents WHERE employer_id = :eid ORDER BY uploaded_at DESC");
                            $stmtDocs->execute(['eid' => $emp['id']]);
                            $docs = $stmtDocs->fetchAll();
                        ?>
                        <div class="card border rounded-4 shadow-sm bg-body p-4">
                            <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-start gap-4">
                                <!-- Company Details -->
                                <div class="flex-grow-1">
                                    <div class="d-flex align-items-center gap-3 mb-2">
                                        <h4 class="fw-bold text-body mb-0"><?= e($emp['company_name']) ?></h4>
                                        <?= get_status_badge($emp['verification_status']) ?>
                                    </div>
                                    <div class="text-muted small d-flex flex-wrap gap-3 mb-3">
                                        <span><i class="bi bi-envelope text-primary me-1"></i> <?= e($emp['email']) ?></span>
                                        <?php if (!empty($emp['industry'])): ?>
                                            <span><i class="bi bi-building text-primary me-1"></i> <?= e($emp['industry']) ?></span>
                                        <?php endif; ?>
                                        <?php if (!empty($emp['location'])): ?>
                                            <span><i class="bi bi-geo-alt text-primary me-1"></i> <?= e($emp['location']) ?></span>
                                        <?php endif; ?>
                                        <?php if (!empty($emp['website'])): ?>
                                            <span><i class="bi bi-globe text-primary me-1"></i> <a href="<?= e($emp['website']) ?>" target="_blank" class="text-muted"><?= e($emp['website']) ?></a></span>
                                        <?php endif; ?>
                                    </div>

                                    <?php if (!empty($emp['description'])): ?>
                                        <p class="small text-muted mb-3"><?= nl2br(e(substr($emp['description'], 0, 300))) ?>...</p>
                                    <?php endif; ?>

                                    <?php if (!empty($emp['rejection_reason'])): ?>
                                        <div class="alert alert-danger border-danger-subtle small rounded-3 p-2 mb-3">
                                            <strong>Previous Feedback:</strong> <?= e($emp['rejection_reason']) ?>
                                        </div>
                                    <?php endif; ?>

                                    <!-- Submitted Documents Accordion / List -->
                                    <h6 class="fw-bold small text-uppercase text-muted mb-2">
                                        <i class="bi bi-file-earmark-check me-1"></i> Submitted Legal Documents (<?= count($docs) ?>)
                                    </h6>
                                    <?php if (empty($docs)): ?>
                                        <p class="text-muted small fst-italic mb-0">No business documents uploaded yet.</p>
                                    <?php else: ?>
                                        <div class="d-flex flex-wrap gap-2">
                                            <?php foreach ($docs as $d): ?>
                                                <div class="p-2 border rounded-3 bg-body-tertiary d-flex align-items-center gap-2 small">
                                                    <i class="bi bi-file-earmark-pdf text-danger fs-5"></i>
                                                    <div>
                                                        <div class="fw-semibold text-body"><?= e($d['document_type']) ?></div>
                                                        <div class="text-muted" style="font-size: 0.75rem;">
                                                            <?= e($d['original_filename']) ?> (<?= round($d['file_size'] / 1024, 1) ?> KB)
                                                        </div>
                                                    </div>
                                                    <a href="<?= base_url('download.php?type=employer_doc&id=' . $d['id']) ?>" target="_blank" class="btn btn-sm btn-outline-primary rounded-pill ms-2 px-2 py-0">
                                                        <i class="bi bi-download"></i> View
                                                    </a>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <!-- Action Toolbar -->
                                <div class="d-flex flex-column gap-2 text-lg-end" style="min-width: 200px;">
                                    <?php if ($emp['verification_status'] !== 'verified'): ?>
                                        <form action="<?= base_url('actions/admin-verify-employer.php') ?>" method="POST" onsubmit="return confirm('Approve verification for <?= e(addslashes($emp['company_name'])) ?>?');">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="employer_id" value="<?= $emp['id'] ?>">
                                            <input type="hidden" name="action" value="approve">
                                            <button type="submit" class="btn btn-success rounded-pill w-100 py-2 fw-semibold">
                                                <i class="bi bi-patch-check me-1"></i> Approve & Verify
                                            </button>
                                        </form>
                                    <?php endif; ?>

                                    <?php if ($emp['verification_status'] !== 'rejected'): ?>
                                        <button type="button" class="btn btn-outline-danger rounded-pill w-100 py-2 fw-semibold" data-bs-toggle="modal" data-bs-target="#rejectModal<?= $emp['id'] ?>">
                                            <i class="bi bi-x-circle me-1"></i> Reject Verification
                                        </button>

                                        <!-- Reject Modal -->
                                        <div class="modal fade text-start" id="rejectModal<?= $emp['id'] ?>" tabindex="-1" aria-hidden="true">
                                            <div class="modal-dialog modal-dialog-centered">
                                                <div class="modal-content rounded-4 border-0 shadow">
                                                    <div class="modal-header border-bottom p-4">
                                                        <h5 class="modal-title fw-bold">Reject Verification: <?= e($emp['company_name']) ?></h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                    </div>
                                                    <form action="<?= base_url('actions/admin-verify-employer.php') ?>" method="POST">
                                                        <div class="modal-body p-4">
                                                            <?= csrf_field() ?>
                                                            <input type="hidden" name="employer_id" value="<?= $emp['id'] ?>">
                                                            <input type="hidden" name="action" value="reject">

                                                            <div class="mb-3">
                                                                <label for="reason_<?= $emp['id'] ?>" class="form-label fw-semibold">Rejection Feedback / Notes <span class="text-danger">*</span></label>
                                                                <textarea class="form-control rounded-3" id="reason_<?= $emp['id'] ?>" name="rejection_reason" rows="4" required placeholder="Please state clearly why the business certificates were rejected (e.g. Expired Mayor's permit, illegible SEC certificate)..."></textarea>
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer border-top p-3">
                                                            <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                                                            <button type="submit" class="btn btn-danger rounded-pill px-4 fw-semibold">Submit Rejection</button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endif; ?>

                                    <a href="<?= base_url('companies/profile.php?id=' . $emp['id']) ?>" target="_blank" class="btn btn-outline-secondary rounded-pill w-100">
                                        <i class="bi bi-box-arrow-up-right me-1"></i> View Profile
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
