<?php
// ========================================================
// HireHub - Employer Verification Documents & Moderation
// ========================================================
require_once __DIR__ . '/../includes/auth-guard.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/csrf.php';

require_role('employer');

$pageTitle = 'Document Verification';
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

// Fetch uploaded documents
$stmtDocs = $pdo->prepare("
    SELECT * FROM employer_documents 
    WHERE employer_id = :eid 
    ORDER BY uploaded_at DESC
");
$stmtDocs->execute(['eid' => $profile['id']]);
$documents = $stmtDocs->fetchAll();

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
                    <h2 class="fw-bold mb-1">Company Verification</h2>
                    <p class="text-muted mb-0">Upload official business registration documents to earn the Verified Employer badge and publish active job postings.</p>
                </div>
            </div>

            <!-- Status Banner -->
            <?php if ($profile['verification_status'] === 'verified'): ?>
                <div class="alert alert-success border-success-subtle rounded-4 p-4 mb-4 d-flex align-items-center gap-3 shadow-sm">
                    <div class="fs-1 text-success"><i class="bi bi-patch-check-fill"></i></div>
                    <div>
                        <h5 class="fw-bold mb-1 text-success">Your Company is Verified!</h5>
                        <p class="mb-0 text-success-emphasis">
                            Your credentials and business documents have been verified by HireHub platform administrators on <?= format_date($profile['verified_at']) ?>. Your job postings are published directly to students and job seekers.
                        </p>
                    </div>
                </div>
            <?php elseif ($profile['verification_status'] === 'pending'): ?>
                <div class="alert alert-warning border-warning-subtle rounded-4 p-4 mb-4 d-flex align-items-center gap-3 shadow-sm">
                    <div class="fs-1 text-warning"><i class="bi bi-hourglass-split"></i></div>
                    <div>
                        <h5 class="fw-bold mb-1 text-warning-emphasis">Verification Review in Progress</h5>
                        <p class="mb-0 text-warning-emphasis">
                            Our compliance administrators are reviewing your submitted business documents. This typically takes 24 to 48 hours. You may post draft jobs in the meantime.
                        </p>
                    </div>
                </div>
            <?php elseif ($profile['verification_status'] === 'rejected'): ?>
                <div class="alert alert-danger border-danger-subtle rounded-4 p-4 mb-4 d-flex align-items-center gap-3 shadow-sm">
                    <div class="fs-1 text-danger"><i class="bi bi-exclamation-triangle-fill"></i></div>
                    <div>
                        <h5 class="fw-bold mb-1 text-danger">Verification Unsuccessful</h5>
                        <p class="mb-1 text-danger-emphasis">
                            Administrator Feedback: <strong><?= e($profile['rejection_reason'] ?? 'Submitted documents did not meet verification criteria.') ?></strong>
                        </p>
                        <p class="mb-0 text-danger-emphasis small">Please upload updated or clearer copies of your business permits below.</p>
                    </div>
                </div>
            <?php else: ?>
                <div class="alert alert-info border-info-subtle rounded-4 p-4 mb-4 d-flex align-items-center gap-3 shadow-sm">
                    <div class="fs-1 text-info"><i class="bi bi-shield-lock"></i></div>
                    <div>
                        <h5 class="fw-bold mb-1 text-info-emphasis">Verification Required</h5>
                        <p class="mb-0 text-info-emphasis">
                            In accordance with HireHub security guidelines and Philippine DOLE standards, employers must upload valid business registration proof before job vacancies become publicly searchable.
                        </p>
                    </div>
                </div>
            <?php endif; ?>

            <div class="row g-4">
                <!-- Left: Document Upload Form -->
                <div class="col-lg-5">
                    <div class="card border rounded-4 shadow-sm bg-body p-4">
                        <h5 class="fw-bold mb-3"><i class="bi bi-cloud-arrow-up text-primary me-2"></i>Upload Verification Proof</h5>
                        <p class="text-muted small mb-4">
                            Please upload clear, legible copies of any of the following accepted registration documents:
                        </p>

                        <form action="<?= base_url('actions/employer-doc-upload.php') ?>" method="POST" enctype="multipart/form-data">
                            <?= csrf_field() ?>

                            <div class="mb-3">
                                <label for="document_type" class="form-label fw-semibold">Document Classification <span class="text-danger">*</span></label>
                                <select class="form-select rounded-3" id="document_type" name="document_type" required>
                                    <option value="">Select Document Type</option>
                                    <option value="SEC / DTI Registration Certificate">SEC / DTI Registration Certificate</option>
                                    <option value="BIR Certificate of Registration (Form 2303)">BIR Certificate of Registration (Form 2303)</option>
                                    <option value="Mayor's / Business Permit">Mayor's / Business Permit</option>
                                    <option value="Other Proof of Business">Other Proof of Business</option>
                                </select>
                            </div>

                            <div class="mb-4">
                                <label for="document" class="form-label fw-semibold">Document File (PDF / Images) <span class="text-danger">*</span></label>
                                <input type="file" class="form-control rounded-3" id="document" name="document" accept=".pdf,.jpg,.jpeg,.png" required>
                                <div class="form-text">Max file size: 5MB. Files are securely encrypted and protected in private directories.</div>
                            </div>

                            <button type="submit" class="btn btn-primary rounded-pill w-100 py-2 fw-semibold">
                                <i class="bi bi-upload me-1"></i> Submit for Verification
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Right: Uploaded Documents Table -->
                <div class="col-lg-7">
                    <div class="card border rounded-4 shadow-sm bg-body p-4">
                        <h5 class="fw-bold mb-3"><i class="bi bi-file-earmark-lock text-primary me-2"></i>Submitted Documents (<?= count($documents) ?>)</h5>

                        <?php if (empty($documents)): ?>
                            <div class="text-center py-5">
                                <div class="display-6 text-muted mb-3"><i class="bi bi-folder-x"></i></div>
                                <h6 class="fw-bold mb-1">No Documents Uploaded Yet</h6>
                                <p class="text-muted small mb-0">Submit your business certificates using the form on the left.</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0">
                                    <thead class="table-light small">
                                        <tr>
                                            <th>Document</th>
                                            <th>Uploaded</th>
                                            <th>Status</th>
                                            <th class="text-end">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($documents as $doc): ?>
                                            <tr>
                                                <td>
                                                    <div class="fw-semibold text-body"><?= e($doc['document_type']) ?></div>
                                                    <div class="small text-muted text-truncate" style="max-width: 200px;">
                                                        <?= e($doc['original_filename']) ?> (<?= round($doc['file_size'] / 1024, 1) ?> KB)
                                                    </div>
                                                </td>
                                                <td class="small text-muted">
                                                    <?= format_date($doc['uploaded_at']) ?>
                                                </td>
                                                <td>
                                                    <?php if ($doc['review_status'] === 'approved'): ?>
                                                        <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2 py-1">
                                                            <i class="bi bi-check-circle me-1"></i> Approved
                                                        </span>
                                                    <?php elseif ($doc['review_status'] === 'rejected'): ?>
                                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-2 py-1" title="<?= e($doc['rejection_reason'] ?? '') ?>">
                                                            <i class="bi bi-x-circle me-1"></i> Rejected
                                                        </span>
                                                    <?php else: ?>
                                                        <span class="badge bg-warning-subtle text-warning border border-warning-subtle rounded-pill px-2 py-1">
                                                            <i class="bi bi-clock me-1"></i> Pending
                                                        </span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="text-end">
                                                    <a href="<?= base_url('download.php?type=employer_doc&id=' . $doc['id']) ?>" target="_blank" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
                                                        <i class="bi bi-download me-1"></i> View
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
