<?php
// ========================================================
// HireHub - Public Navigation Bar
// ========================================================
$isAuth = is_logged_in();
$user   = current_user();
$publicUri = str_replace('\\', '/', $_SERVER['REQUEST_URI'] ?? $_SERVER['PHP_SELF'] ?? '');
$publicScript = basename($_SERVER['PHP_SELF'] ?? '');
?>
<nav class="navbar navbar-expand-lg bg-body border-bottom sticky-top py-3">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2 fw-bold fs-4 text-decoration-none" href="<?= base_url() ?>">
            <div class="brand-icon" style="width: 36px; height: 36px; background: var(--hh-primary); color: #FFF; border-radius: 10px; display: flex; align-items: center; justify-content: center;">
                <i class="bi bi-bullseye"></i>
            </div>
            <span>Hire<span class="text-primary">Hub</span></span>
        </a>

        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarPublic" aria-controls="navbarPublic" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarPublic">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0 ms-lg-4 gap-lg-1">
                <li class="nav-item">
                    <a class="nav-link fw-medium <?= str_contains($publicUri, '/jobs/') ? 'active text-primary fw-semibold' : '' ?>" href="<?= base_url('jobs/index.php') ?>">Find Jobs</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link fw-medium <?= str_contains($publicUri, '/companies/') ? 'active text-primary fw-semibold' : '' ?>" href="<?= base_url('companies/index.php') ?>">Companies</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link fw-medium <?= $publicScript === 'about.php' ? 'active text-primary fw-semibold' : '' ?>" href="<?= base_url('about.php') ?>">About Us</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link fw-medium <?= $publicScript === 'contact.php' ? 'active text-primary fw-semibold' : '' ?>" href="<?= base_url('contact.php') ?>">Contact</a>
                </li>
            </ul>

            <div class="d-flex align-items-center gap-2 mt-3 mt-lg-0">
                <!-- Theme Toggle Button -->
                <button class="hh-icon-btn hh-theme-toggle" type="button" title="Toggle Light / Dark Mode">
                    <i class="bi bi-moon-stars hh-theme-icon"></i>
                </button>

                <?php if ($isAuth): ?>
                    <?php 
                        $dashUrl = 'job-seeker/dashboard.php';
                        if ($user['role'] === 'employer') $dashUrl = 'employer/dashboard.php';
                        if ($user['role'] === 'admin') $dashUrl = 'admin/dashboard.php';
                    ?>
                    <a href="<?= base_url($dashUrl) ?>" class="btn btn-primary hh-btn-pill px-4">
                        <i class="bi bi-speedometer2 me-1"></i> Dashboard
                    </a>
                <?php else: ?>
                    <a href="<?= base_url('auth/login.php') ?>" class="btn btn-outline-secondary hh-btn-pill px-4">Log In</a>
                    <a href="<?= base_url('auth/register.php') ?>" class="btn btn-primary hh-btn-pill px-4">Sign Up</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>
