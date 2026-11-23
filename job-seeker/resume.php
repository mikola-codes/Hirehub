<?php
// ========================================================
// HireHub - Job Seeker Resume Management
// ========================================================

require_once __DIR__ . '/../includes/auth-guard.php';
require_once __DIR__ . '/../includes/csrf.php';

require_role('seeker');

$pageTitle = 'Manage Resumes';
$user = current_user();
$pdo  = getDBConnection();

$stmtProf = $pdo->prepare("SELECT id FROM job_seeker_profiles WHERE user_id = :uid");
$stmtProf->execute(['uid' => $user['id']]);
$seekerId = (int)$stmtProf->fetchColumn();

// Fetch Active (Non-deleted) Resumes
$stmtRes = $pdo->prepare("SELECT * FROM resumes WHERE seeker_id = :sid AND deleted_at IS NULL ORDER BY is_default DESC, uploaded_at DESC");
$stmtRes->execute(['sid' => $seekerId]);
$resumes = $stmtRes->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="hh-dashboard-wrapper">
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

    <div class="hh-main-content">
        <?php require_once __DIR__ . '/../includes/topbar.php'; ?>

        <div class="hh-body-container">
            <?= render_flash() ?>

            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2 class="fw-bold mb-1">Resume Management</h2>
                    <p class="text-muted mb-0 small">Upload and manage your PDF resumes for job applications</p>
                </div>
                <button class="btn btn-primary hh-btn-pill px-4" data-bs-toggle="modal" data-bs-target="#uploadResumeModal">
                    <i class="bi bi-cloud-arrow-up me-1"></i> Upload New Resume
                </button>
            </div>

            <!-- Resumes List -->
            <div class="row g-4">
                <div class="col-lg-8">
                    <div class="card hh-card p-4">
                        <h5 class="fw-bold mb-3">Your Uploaded Resumes</h5>

                        <?php if (empty($resumes)): ?>
                            <div class="hh-empty-state py-5 border-0">
                                <div class="hh-empty-icon"><i class="bi bi-file-earmark-pdf"></i></div>
                                <h6 class="fw-bold mb-1">No resumes uploaded yet</h6>
                                <p class="text-muted small mb-3">Upload your resume in PDF format (maximum 5MB) to apply for jobs.</p>
                                <button class="btn btn-sm btn-primary rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#uploadResumeModal">
                                    Upload Resume
                                </button>
                            </div>
                        <?php else: ?>
                            <div class="d-flex flex-column gap-3">
                                <?php foreach ($resumes as $res): ?>
                                    <div class="p-3 border rounded-3 bg-body d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3">
                                        <div class="d-flex align-items-center gap-3">
                                            <div class="p-3 rounded-2 bg-danger-subtle text-danger fs-3">
                                                <i class="bi bi-file-earmark-pdf"></i>
                                            </div>
                                            <div>
                                                <div class="d-flex align-items-center gap-2">
                                                    <h6 class="fw-bold mb-0"><?= e($res['file_title']) ?></h6>
                                                    <?php if ($res['is_default']): ?>
                                                        <span class="badge bg-primary-subtle text-primary rounded-pill small">Default</span>
                                                    <?php endif; ?>
                                                </div>
                                                <small class="text-muted d-block">
                                                    <?= e($res['original_filename']) ?> • <?= round($res['file_size'] / 1024, 1) ?> KB • Uploaded <?= format_date($res['uploaded_at']) ?>
                                                </small>
                                            </div>
                                        </div>

                                        <div class="d-flex align-items-center gap-2">
                                            <!-- Preview in Modal -->
                                            <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#previewModal<?= e($res['id']) ?>">
                                                <i class="bi bi-eye me-1"></i> Preview
                                            </button>

                                            <!-- Direct Download Link via download.php -->
                                            <a href="<?= base_url('download.php?type=resume&id=' . e($res['id'])) ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3" download>
                                                <i class="bi bi-download"></i>
                                            </a>

                                            <!-- Set Default Toggle -->
                                            <?php if (!$res['is_default']): ?>
                                                <form action="<?= base_url('actions/resume-default.php') ?>" method="POST" class="d-inline">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="id" value="<?= e($res['id']) ?>">
                                                    <button type="submit" class="btn btn-sm btn-light border rounded-pill px-2" title="Set as default">
                                                        <i class="bi bi-star"></i>
                                                    </button>
                                                </form>
                                            <?php endif; ?>

                                            <!-- Delete -->
                                            <form action="<?= base_url('actions/resume-delete.php') ?>" method="POST" class="d-inline" onsubmit="return confirm('Remove this resume?');">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="id" value="<?= e($res['id']) ?>">
                                                <button type="submit" class="btn btn-sm btn-link text-danger p-1" title="Delete">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </div>

                                    <!-- PDF Preview Modal -->
                                    <div class="modal fade" id="previewModal<?= e($res['id']) ?>" tabindex="-1" aria-hidden="true">
                                        <div class="modal-dialog modal-xl modal-dialog-centered">
                                            <div class="modal-content border-0 shadow">
                                                <div class="modal-header">
                                                    <h6 class="modal-title fw-bold"><?= e($res['file_title']) ?></h6>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                </div>
                                                <div class="modal-body p-0" style="height: 75vh;">
                                                    <iframe src="<?= base_url('download.php?type=resume&id=' . e($res['id'])) ?>" width="100%" height="100%" style="border: none;"></iframe>
                                                </div>
                                                <div class="modal-footer">
                                                    <a href="<?= base_url('download.php?type=resume&id=' . e($res['id'])) ?>" class="btn btn-sm btn-primary px-3" download>
                                                        <i class="bi bi-download me-1"></i> Download PDF
                                                    </a>
                                                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Close</button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Guidelines Card -->
                <div class="col-lg-4">
                    <div class="card hh-card p-4">
                        <h6 class="fw-bold mb-3"><i class="bi bi-info-circle text-primary me-2"></i>Resume Guidelines</h6>
                        <ul class="small text-muted ps-3 mb-3 d-flex flex-column gap-2">
                            <li><strong>Accepted format:</strong> PDF (.pdf) format only. Word documents (.docx) are prohibited for security and layout consistency.</li>
                            <li><strong>File limit:</strong> Maximum 5 MB per document.</li>
                            <li><strong>Default Resume:</strong> Your default resume is automatically selected when you click "Apply Now".</li>
                            <li><strong>Privacy:</strong> Resumes are stored in a secured directory and are only accessible by you and employers receiving your applications.</li>
                        </ul>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

<!-- Modal: Upload Resume -->
<div class="modal fade" id="uploadResumeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Upload PDF Resume</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="<?= base_url('actions/resume-upload.php') ?>" method="POST" enctype="multipart/form-data">
                <div class="modal-body">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Resume Title</label>
                        <input type="text" name="file_title" class="form-control" placeholder="e.g. Software Developer Resume 2026" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Select PDF Document (Max 5MB)</label>
                        <input type="file" name="resume_file" class="form-control" accept=".pdf,application/pdf" required>
                        <small class="text-muted" style="font-size: 0.75rem;">Only .pdf files are accepted.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-primary px-3">Upload File</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
