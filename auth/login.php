<?php
// ========================================================
// HireHub - User Authentication (Login)
// ========================================================

require_once __DIR__ . '/../includes/auth-guard.php';
require_once __DIR__ . '/../includes/csrf.php';

require_guest();

$pageTitle = 'Login to HireHub';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-12 col-md-8 col-lg-5">
            <div class="card border rounded-4 shadow-sm p-4 p-sm-5 bg-body">
                <div class="text-center mb-4">
                    <div class="brand-icon mx-auto mb-3" style="width: 48px; height: 48px; background: var(--hh-primary); color: #FFF; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.5rem;">
                        <i class="bi bi-bullseye"></i>
                    </div>
                    <h3 class="fw-bold mb-1">Welcome back</h3>
                    <p class="text-muted small">Enter your credentials to access your HireHub account</p>
                </div>

                <?= render_flash() ?>

                <form action="<?= base_url('actions/auth-login.php') ?>" method="POST">
                    <?= csrf_field() ?>

                    <div class="mb-3">
                        <label for="email" class="form-label small fw-semibold">Email address</label>
                        <div class="input-group">
                            <span class="input-group-text bg-body border-end-0 text-muted"><i class="bi bi-envelope"></i></span>
                            <input type="email" class="form-control border-start-0 ps-0" id="email" name="email" placeholder="name@example.com" required autofocus>
                        </div>
                    </div>

                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label for="password" class="form-label small fw-semibold mb-0">Password</label>
                        </div>
                        <div class="input-group">
                            <span class="input-group-text bg-body border-end-0 text-muted"><i class="bi bi-lock"></i></span>
                            <input type="password" class="form-control border-start-0 ps-0" id="password" name="password" placeholder="••••••••" required>
                        </div>
                    </div>

                    <div class="d-grid mb-4">
                        <button type="submit" class="btn btn-primary py-2 fw-semibold">Log In</button>
                    </div>

                    <div class="text-center">
                        <p class="text-muted small mb-0">Don't have an account? <a href="<?= base_url('auth/register.php') ?>" class="text-primary text-decoration-none fw-semibold">Create account</a></p>
                    </div>
                </form>

                <!-- Defense Demo Quick-Fill Section -->
                <div class="mt-4 pt-3 border-top">
                    <p class="text-muted small fw-semibold text-center mb-2">Demo Accounts (Capstone Defense)</p>
                    <div class="d-flex flex-wrap gap-2 justify-content-center">
                        <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill" onclick="fillDemo('seeker@student.local', 'Seeker123!')">
                            <i class="bi bi-person me-1"></i> Job Seeker
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill" onclick="fillDemo('employer@techcorp.local', 'Employer123!')">
                            <i class="bi bi-building me-1"></i> Employer
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill" onclick="fillDemo('admin@hirehub.local', 'Admin123!')">
                            <i class="bi bi-shield me-1"></i> Admin
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function fillDemo(email, pass) {
    document.getElementById('email').value = email;
    document.getElementById('password').value = pass;
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
