<?php
// ========================================================
// HireHub - User Registration
// ========================================================

require_once __DIR__ . '/../includes/auth-guard.php';
require_once __DIR__ . '/../includes/csrf.php';

require_guest();

$pageTitle = 'Create an Account | HireHub';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-12 col-md-9 col-lg-6">
            <div class="card border rounded-4 shadow-sm p-4 p-sm-5 bg-body">
                <div class="text-center mb-4">
                    <h3 class="fw-bold mb-1">Join HireHub</h3>
                    <p class="text-muted small">Connect with verified employers and exciting career opportunities</p>
                </div>

                <?= render_flash() ?>

                <!-- Role Selector Tabs -->
                <ul class="nav nav-pills nav-fill mb-4 p-1 bg-body-tertiary rounded-3" id="roleTab" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active rounded-2 fw-semibold" id="seeker-tab" data-bs-toggle="pill" data-bs-target="#seeker-panel" type="button" role="tab" onclick="setRole('seeker')">
                            <i class="bi bi-person me-1"></i> Job Seeker
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link rounded-2 fw-semibold" id="employer-tab" data-bs-toggle="pill" data-bs-target="#employer-panel" type="button" role="tab" onclick="setRole('employer')">
                            <i class="bi bi-building me-1"></i> Employer
                        </button>
                    </li>
                </ul>

                <form action="<?= base_url('actions/auth-register.php') ?>" method="POST" id="registerForm">
                    <?= csrf_field() ?>
                    <input type="hidden" name="role" id="selectedRole" value="seeker">

                    <!-- Seeker-Specific Fields -->
                    <div id="seekerFields">
                        <div class="row g-2 mb-3">
                            <div class="col-sm-6">
                                <label for="first_name" class="form-label small fw-semibold">First name</label>
                                <input type="text" class="form-control" id="first_name" name="first_name" placeholder="John" required>
                            </div>
                            <div class="col-sm-6">
                                <label for="last_name" class="form-label small fw-semibold">Last name</label>
                                <input type="text" class="form-control" id="last_name" name="last_name" placeholder="Doe" required>
                            </div>
                        </div>
                    </div>

                    <!-- Employer-Specific Fields -->
                    <div id="employerFields" class="d-none">
                        <div class="mb-3">
                            <label for="company_name" class="form-label small fw-semibold">Company name</label>
                            <input type="text" class="form-control" id="company_name" name="company_name" placeholder="e.g. Acme Innovations Inc.">
                        </div>
                        <div class="mb-3">
                            <label for="industry" class="form-label small fw-semibold">Industry</label>
                            <select class="form-select" id="industry" name="industry">
                                <option value="Information Technology">Information Technology</option>
                                <option value="Design & Multimedia">Design & Multimedia</option>
                                <option value="Business & Finance">Business & Finance</option>
                                <option value="Engineering">Engineering</option>
                                <option value="Healthcare">Healthcare</option>
                                <option value="Education">Education</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                    </div>

                    <!-- Shared Fields -->
                    <div class="mb-3">
                        <label for="reg_email" class="form-label small fw-semibold">Email address</label>
                        <input type="email" class="form-control" id="reg_email" name="email" placeholder="name@example.com" required>
                    </div>

                    <div class="mb-3">
                        <label for="reg_password" class="form-label small fw-semibold">Password</label>
                        <input type="password" class="form-control" id="reg_password" name="password" placeholder="At least 8 characters" required minlength="8">
                    </div>

                    <div class="mb-3">
                        <label for="password_confirm" class="form-label small fw-semibold">Confirm password</label>
                        <input type="password" class="form-control" id="password_confirm" name="password_confirm" placeholder="Re-type password" required minlength="8">
                    </div>

                    <!-- Data Privacy Act (RA 10173) Consent Checkbox -->
                    <div class="mb-4 form-check">
                        <input type="checkbox" class="form-check-input" id="privacy_consent" name="privacy_consent" value="1" required>
                        <label class="form-check-label small text-muted" for="privacy_consent">
                            I consent to the collection and processing of my recruitment data pursuant to the <strong>Philippine Data Privacy Act of 2012 (RA 10173)</strong> and agree to HireHub's Terms of Service.
                        </label>
                    </div>

                    <div class="d-grid mb-3">
                        <button type="submit" class="btn btn-primary py-2 fw-semibold">Create Account</button>
                    </div>

                    <div class="text-center">
                        <p class="text-muted small mb-0">Already have an account? <a href="<?= base_url('auth/login.php') ?>" class="text-primary text-decoration-none fw-semibold">Log in</a></p>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function setRole(role) {
    document.getElementById('selectedRole').value = role;
    const seekerFields = document.getElementById('seekerFields');
    const employerFields = document.getElementById('employerFields');
    const firstName = document.getElementById('first_name');
    const lastName = document.getElementById('last_name');
    const companyName = document.getElementById('company_name');

    if (role === 'employer') {
        seekerFields.classList.add('d-none');
        employerFields.classList.remove('d-none');
        firstName.removeAttribute('required');
        lastName.removeAttribute('required');
        companyName.setAttribute('required', 'required');
    } else {
        seekerFields.classList.remove('d-none');
        employerFields.classList.add('d-none');
        firstName.setAttribute('required', 'required');
        lastName.setAttribute('required', 'required');
        companyName.removeAttribute('required');
    }
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
