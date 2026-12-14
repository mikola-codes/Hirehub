<?php
// ========================================================
// HireHub - Role-Tailored Sidebar (JobHunty Reference)
// ========================================================

$user = current_user();
$role = $user['role'] ?? 'seeker';
$currentScript = basename($_SERVER['PHP_SELF'] ?? '');
$currentUri = str_replace('\\', '/', $_SERVER['REQUEST_URI'] ?? $_SERVER['PHP_SELF'] ?? '');

$userName = !empty($user['name']) ? $user['name'] : (!empty($user['email']) ? explode('@', $user['email'])[0] : 'User');
$userEmail = $user['email'] ?? '';
$userInitial = strtoupper(substr($userName, 0, 1));
?>
<aside class="hh-sidebar">
    <!-- Brand / Logo -->
    <a href="<?= base_url() ?>" class="hh-sidebar-brand">
        <div class="brand-icon">
            <i class="bi bi-bullseye"></i>
        </div>
        <span>Hire<span class="text-primary">Hub</span></span>
    </a>

    <!-- Navigation Menu -->
    <div class="hh-nav-group-title">Main Menu</div>
    <ul class="hh-sidebar-nav">
        <?php if ($role === 'seeker'): ?>
            <li>
                <a href="<?= base_url('job-seeker/dashboard.php') ?>" class="hh-nav-link <?= $currentScript === 'dashboard.php' ? 'active' : '' ?>">
                    <i class="bi bi-grid-1x2"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            <li>
                <a href="<?= base_url('job-seeker/applications.php') ?>" class="hh-nav-link <?= $currentScript === 'applications.php' ? 'active' : '' ?>">
                    <i class="bi bi-file-earmark-text"></i>
                    <span>My Applications</span>
                </a>
            </li>
            <li>
                <a href="<?= base_url('jobs/index.php') ?>" class="hh-nav-link <?= str_contains($currentUri, '/jobs/') ? 'active' : '' ?>">
                    <i class="bi bi-search"></i>
                    <span>Find Jobs</span>
                </a>
            </li>
            <li>
                <a href="<?= base_url('companies/index.php') ?>" class="hh-nav-link <?= str_contains($currentUri, '/companies/') ? 'active' : '' ?>">
                    <i class="bi bi-buildings"></i>
                    <span>Browse Companies</span>
                </a>
            </li>
            <li>
                <a href="<?= base_url('job-seeker/profile.php') ?>" class="hh-nav-link <?= $currentScript === 'profile.php' ? 'active' : '' ?>">
                    <i class="bi bi-person"></i>
                    <span>My Profile</span>
                </a>
            </li>
            <li>
                <a href="<?= base_url('job-seeker/resume.php') ?>" class="hh-nav-link <?= $currentScript === 'resume.php' ? 'active' : '' ?>">
                    <i class="bi bi-file-earmark-pdf"></i>
                    <span>My Resume</span>
                </a>
            </li>
            <li>
                <a href="<?= base_url('job-seeker/interviews.php') ?>" class="hh-nav-link <?= $currentScript === 'interviews.php' ? 'active' : '' ?>">
                    <i class="bi bi-calendar-check"></i>
                    <span>Interviews</span>
                </a>
            </li>
            <li>
                <a href="<?= base_url('job-seeker/saved-jobs.php') ?>" class="hh-nav-link <?= $currentScript === 'saved-jobs.php' ? 'active' : '' ?>">
                    <i class="bi bi-bookmark"></i>
                    <span>Saved Jobs</span>
                </a>
            </li>

        <?php elseif ($role === 'employer'): ?>
            <li>
                <a href="<?= base_url('employer/dashboard.php') ?>" class="hh-nav-link <?= $currentScript === 'dashboard.php' ? 'active' : '' ?>">
                    <i class="bi bi-grid-1x2"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            <li>
                <a href="<?= base_url('employer/jobs.php') ?>" class="hh-nav-link <?= $currentScript === 'jobs.php' ? 'active' : '' ?>">
                    <i class="bi bi-briefcase"></i>
                    <span>My Job Posts</span>
                </a>
            </li>
            <li>
                <a href="<?= base_url('employer/job-form.php') ?>" class="hh-nav-link <?= $currentScript === 'job-form.php' ? 'active' : '' ?>">
                    <i class="bi bi-plus-circle"></i>
                    <span>Post a Job</span>
                </a>
            </li>
            <li>
                <a href="<?= base_url('employer/applicants.php') ?>" class="hh-nav-link <?= $currentScript === 'applicants.php' ? 'active' : '' ?>">
                    <i class="bi bi-people"></i>
                    <span>Applicants</span>
                </a>
            </li>
            <li>
                <a href="<?= base_url('employer/interviews.php') ?>" class="hh-nav-link <?= $currentScript === 'interviews.php' ? 'active' : '' ?>">
                    <i class="bi bi-calendar-event"></i>
                    <span>Interviews</span>
                </a>
            </li>
            <li>
                <a href="<?= base_url('employer/profile.php') ?>" class="hh-nav-link <?= $currentScript === 'profile.php' ? 'active' : '' ?>">
                    <i class="bi bi-building"></i>
                    <span>Company Profile</span>
                </a>
            </li>
            <li>
                <a href="<?= base_url('employer/verification.php') ?>" class="hh-nav-link <?= $currentScript === 'verification.php' ? 'active' : '' ?>">
                    <i class="bi bi-patch-check"></i>
                    <span>Verification</span>
                </a>
            </li>

        <?php elseif ($role === 'admin'): ?>
            <li>
                <a href="<?= base_url('admin/dashboard.php') ?>" class="hh-nav-link <?= $currentScript === 'dashboard.php' ? 'active' : '' ?>">
                    <i class="bi bi-speedometer2"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            <li>
                <a href="<?= base_url('admin/users.php') ?>" class="hh-nav-link <?= $currentScript === 'users.php' ? 'active' : '' ?>">
                    <i class="bi bi-people"></i>
                    <span>User Management</span>
                </a>
            </li>
            <li>
                <a href="<?= base_url('admin/employers.php') ?>" class="hh-nav-link <?= $currentScript === 'employers.php' ? 'active' : '' ?>">
                    <i class="bi bi-shield-check"></i>
                    <span>Employer Review</span>
                </a>
            </li>
            <li>
                <a href="<?= base_url('admin/job-approvals.php') ?>" class="hh-nav-link <?= $currentScript === 'job-approvals.php' ? 'active' : '' ?>">
                    <i class="bi bi-check2-circle"></i>
                    <span>Job Approvals</span>
                </a>
            </li>
            <li>
                <a href="<?= base_url('admin/categories.php') ?>" class="hh-nav-link <?= $currentScript === 'categories.php' ? 'active' : '' ?>">
                    <i class="bi bi-tags"></i>
                    <span>Job Categories</span>
                </a>
            </li>
            <li>
                <a href="<?= base_url('admin/messages.php') ?>" class="hh-nav-link <?= $currentScript === 'messages.php' ? 'active' : '' ?>">
                    <i class="bi bi-chat-dots"></i>
                    <span>Contact Messages</span>
                </a>
            </li>
            <li>
                <a href="<?= base_url('admin/logs.php') ?>" class="hh-nav-link <?= $currentScript === 'logs.php' ? 'active' : '' ?>">
                    <i class="bi bi-shield-shaded"></i>
                    <span>Audit Logs</span>
                </a>
            </li>
        <?php endif; ?>
    </ul>

    <!-- Settings Group -->
    <div class="hh-nav-group-title mt-3">Settings</div>
    <ul class="hh-sidebar-nav">
        <li>
            <a href="<?= base_url($role === 'admin' ? 'admin/settings.php' : ($role === 'employer' ? 'employer/settings.php' : 'job-seeker/settings.php')) ?>" class="hh-nav-link <?= $currentScript === 'settings.php' ? 'active' : '' ?>">
                <i class="bi bi-gear"></i>
                <span>Settings</span>
            </a>
        </li>
        <li>
            <a href="<?= base_url('about.php') ?>" class="hh-nav-link <?= $currentScript === 'about.php' ? 'active' : '' ?>">
                <i class="bi bi-question-circle"></i>
                <span>Help & About</span>
            </a>
        </li>
    </ul>

    <!-- Sticky Bottom Profile Dock -->
    <div class="hh-sidebar-footer">
        <div class="dropdown">
            <a href="#" class="hh-user-card" data-bs-toggle="dropdown" aria-expanded="false">
                <div class="hh-avatar overflow-hidden">
                    <?php
                    $sbAvatarMatches = ($role === 'seeker' && !empty($user['id'])) ? (glob(__DIR__ . '/../assets/uploads/avatars/seeker_' . (int)$user['id'] . '.*') ?: []) : [];
                    if (!empty($sbAvatarMatches)):
                        $sbAvatarUrl = base_url('assets/uploads/avatars/' . basename($sbAvatarMatches[0])) . '?v=' . filemtime($sbAvatarMatches[0]);
                    ?>
                        <img src="<?= e($sbAvatarUrl) ?>" alt="Avatar" class="w-100 h-100 object-fit-cover rounded-circle">
                    <?php else: ?>
                        <?= e($userInitial) ?>
                    <?php endif; ?>
                </div>
                <div class="hh-user-info">
                    <span class="hh-user-name"><?= e($userName) ?></span>
                    <span class="hh-user-sub"><?= e($userEmail) ?></span>
                </div>
                <i class="bi bi-three-dots-vertical ms-auto text-muted"></i>
            </a>
            <ul class="dropdown-menu dropdown-menu-end shadow-sm border p-2">
                <li><span class="dropdown-item-text text-muted small text-uppercase fw-bold"><?= e(ucfirst($role)) ?></span></li>
                <li><hr class="dropdown-divider"></li>
                <?php if ($role !== 'admin'): ?>
                <li>
                    <a class="dropdown-item rounded-2" href="<?= base_url($role === 'employer' ? 'employer/profile.php' : 'job-seeker/profile.php') ?>">
                        <i class="bi bi-person me-2 text-primary"></i> My Profile
                    </a>
                </li>
                <?php endif; ?>
                <li>
                    <a class="dropdown-item rounded-2" href="<?= base_url($role === 'admin' ? 'admin/settings.php' : ($role === 'employer' ? 'employer/settings.php' : 'job-seeker/settings.php')) ?>">
                        <i class="bi bi-gear me-2 text-secondary"></i> Account Settings
                    </a>
                </li>
                <li><hr class="dropdown-divider"></li>
                <li>
                    <a class="dropdown-item rounded-2" href="<?= base_url('auth/logout.php') ?>">
                        <i class="bi bi-box-arrow-right text-danger me-2"></i> Log out
                    </a>
                </li>
            </ul>
        </div>
    </div>
</aside>
