<?php
// ========================================================
// HireHub - About Us
// ========================================================
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/auth-guard.php';

$page_title = 'About HireHub — Connecting Talent with Opportunity';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<div class="py-5 bg-body-tertiary border-bottom">
    <div class="container text-center py-4">
        <span class="badge bg-primary-subtle text-primary px-3 py-2 rounded-pill fw-semibold mb-3">Our Mission</span>
        <h1 class="display-5 fw-bold mb-3">Empowering Careers, Accelerating Growth</h1>
        <p class="lead text-body-secondary mx-auto" style="max-width: 680px;">
            HireHub bridges the gap between emerging student talent and leading forward-thinking employers through a modern, secure, and intuitive recruitment portal.
        </p>
    </div>
</div>

<div class="container py-5">
    <!-- Value Pillars -->
    <div class="row g-4 mb-5">
        <div class="col-md-4">
            <div class="card h-100 border-0 shadow-sm p-4 text-center rounded-4">
                <div class="rounded-circle bg-primary-subtle text-primary d-inline-flex align-items-center justify-content-center mx-auto mb-3" style="width: 64px; height: 64px;">
                    <i class="bi bi-mortarboard fs-3"></i>
                </div>
                <h4 class="fw-bold mb-2">Student & Graduate First</h4>
                <p class="text-body-secondary mb-0">
                    Built-in campus badge verification ensures academic credentials are recognized, giving students and alumni standout credibility.
                </p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card h-100 border-0 shadow-sm p-4 text-center rounded-4">
                <div class="rounded-circle bg-success-subtle text-success d-inline-flex align-items-center justify-content-center mx-auto mb-3" style="width: 64px; height: 64px;">
                    <i class="bi bi-shield-check fs-3"></i>
                </div>
                <h4 class="fw-bold mb-2">Verified Employers</h4>
                <p class="text-body-secondary mb-0">
                    Strict administrative moderation and documentary verification prevent fraudulent job advertisements and protect job seekers.
                </p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card h-100 border-0 shadow-sm p-4 text-center rounded-4">
                <div class="rounded-circle bg-info-subtle text-info d-inline-flex align-items-center justify-content-center mx-auto mb-3" style="width: 64px; height: 64px;">
                    <i class="bi bi-lock fs-3"></i>
                </div>
                <h4 class="fw-bold mb-2">Data Privacy & Security</h4>
                <p class="text-body-secondary mb-0">
                    Compliant with RA 10173 (Philippine Data Privacy Act). Multi-tiered access controls safeguard sensitive resumes and personal data.
                </p>
            </div>
        </div>
    </div>

    <!-- System & Tech Specifications -->
    <div class="card border-0 bg-body-tertiary rounded-4 p-4 p-lg-5 mb-5">
        <div class="row align-items-center g-4">
            <div class="col-lg-6">
                <h3 class="fw-bold mb-3">Engineered for Academic Excellence & Practical Utility</h3>
                <p class="text-body-secondary mb-4">
                    HireHub is developed as a comprehensive web-based recruitment portal demonstrating enterprise design patterns in pure procedural PHP 8 with PDO and MySQL. It features zero-external-SMTP dependency, simulated verification loops, and role-based access control.
                </p>
                <div class="row g-3">
                    <div class="col-sm-6">
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-check-circle-fill text-primary"></i>
                            <span class="fw-medium">Modern, Responsive UI</span>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-check-circle-fill text-primary"></i>
                            <span class="fw-medium">Bootstrap 5.3 Dark/Light</span>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-check-circle-fill text-primary"></i>
                            <span class="fw-medium">21 Relational Tables</span>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-check-circle-fill text-primary"></i>
                            <span class="fw-medium">Anti-IDOR Ownership Guards</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-6 text-center">
                <div class="p-4 bg-body rounded-4 shadow-sm border text-start">
                    <h5 class="fw-bold mb-3"><i class="bi bi-terminal me-2 text-primary"></i>Platform Architecture</h5>
                    <ul class="list-unstyled mb-0 d-flex flex-column gap-2 text-body-secondary small">
                        <li><strong>Backend Runtime:</strong> PHP 8.2+ with PDO MySQL</li>
                        <li><strong>Database Engine:</strong> MariaDB 10.4 / InnoDB (UTF8mb4)</li>
                        <li><strong>Styling & Components:</strong> Bootstrap 5.3 + Bootstrap Icons</li>
                        <li><strong>Security Layer:</strong> CSRF Tokens, Bcrypt Passwords, .htaccess upload protection</li>
                        <li><strong>Compliance:</strong> Philippine Data Privacy Act of 2012 (RA 10173)</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <!-- Ready to get started CTA -->
    <div class="text-center py-4">
        <h3 class="fw-bold mb-3">Ready to Take the Next Step?</h3>
        <p class="text-body-secondary mb-4">Join thousands of students and companies actively collaborating on HireHub.</p>
        <div class="d-flex justify-content-center gap-3">
            <a href="<?= base_url('jobs/index.php') ?>" class="btn btn-primary hh-btn-pill px-4 py-2">Explore Open Jobs</a>
            <a href="<?= base_url('contact.php') ?>" class="btn btn-outline-secondary hh-btn-pill px-4 py-2">Get in Touch</a>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
