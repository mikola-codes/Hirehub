<?php
// ========================================================
// HireHub - Contact Us
// ========================================================
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/auth-guard.php';

$page_title = 'Contact Us — HireHub Support';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<div class="py-5 bg-body-tertiary border-bottom">
    <div class="container text-center py-4">
        <span class="badge bg-primary-subtle text-primary px-3 py-2 rounded-pill fw-semibold mb-3">Support & Inquiries</span>
        <h1 class="display-5 fw-bold mb-3">We'd Love to Hear From You</h1>
        <p class="lead text-body-secondary mx-auto" style="max-width: 600px;">
            Have questions about student badges, employer verification, or technical feedback? Send us a message and our team will get back to you promptly.
        </p>
    </div>
</div>

<div class="container py-5">
    <div class="row g-5">
        <!-- Contact Form -->
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5">
                <h4 class="fw-bold mb-4">Send a Message</h4>

                <?= render_flash() ?>

                <form action="<?= base_url('actions/contact-send.php') ?>" method="POST">
                    <?= csrf_field() ?>

                    <div class="mb-3">
                        <label for="name" class="form-label fw-semibold">Your Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control rounded-3" id="name" name="name" required placeholder="e.g. Maria Santos" value="<?= is_logged_in() ? e(current_user()['name'] ?? '') : '' ?>">
                    </div>

                    <div class="mb-3">
                        <label for="email" class="form-label fw-semibold">Email Address <span class="text-danger">*</span></label>
                        <input type="email" class="form-control rounded-3" id="email" name="email" required placeholder="e.g. maria@example.com" value="<?= is_logged_in() ? e(current_user()['email']) : '' ?>">
                    </div>

                    <div class="mb-3">
                        <label for="subject" class="form-label fw-semibold">Subject <span class="text-danger">*</span></label>
                        <input type="text" class="form-control rounded-3" id="subject" name="subject" required placeholder="e.g. Question regarding Employer Document Verification">
                    </div>

                    <div class="mb-4">
                        <label for="message" class="form-label fw-semibold">Message <span class="text-danger">*</span></label>
                        <textarea class="form-control rounded-3" id="message" name="message" rows="5" required placeholder="Please describe your inquiry or feedback in detail..."></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary hh-btn-pill px-4 py-2 fw-semibold">
                        <i class="bi bi-send me-1"></i> Send Inquiry
                    </button>
                </form>
            </div>
        </div>

        <!-- Contact Information & Quick FAQs -->
        <div class="col-lg-5">
            <div class="d-flex flex-column gap-4">
                <div class="card border-0 shadow-sm rounded-4 p-4">
                    <h5 class="fw-bold mb-3"><i class="bi bi-geo-alt text-primary me-2"></i>Office Location</h5>
                    <p class="text-body-secondary mb-0">
                        HireHub Project Lab<br>
                        Metro Manila, Philippines<br>
                        Email: <a href="mailto:support@hirehub.local" class="text-decoration-none">support@hirehub.local</a>
                    </p>
                </div>

                <div class="card border-0 shadow-sm rounded-4 p-4">
                    <h5 class="fw-bold mb-3"><i class="bi bi-clock-history text-primary me-2"></i>Response Time</h5>
                    <p class="text-body-secondary mb-0">
                        Our administrative moderation team reviews all submitted inquiries and company verification requests within 24 to 48 business hours.
                    </p>
                </div>

                <div class="card border-0 shadow-sm rounded-4 p-4 bg-primary-subtle border-primary-subtle">
                    <h5 class="fw-bold text-primary mb-2"><i class="bi bi-mortarboard-fill me-2"></i>Campus Partner Inquiries</h5>
                    <p class="text-body-secondary small mb-0">
                        Are you a university or college registrar seeking automated student badge verification integration? Mention your institution name in your message subject.
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
