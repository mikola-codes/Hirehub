# HireHub — System Workflows

This document details the end-to-end operational workflows verified against the application source code.

---

## 1. Authentication & Session Flow

1. **Registration (`auth/register.php` &rarr; `actions/auth-register.php`):**
   - Visitor selects **Job Seeker** or **Employer** role.
   - Server validates CSRF token, email uniqueness, and password strength, hashes password with `password_hash()` (Bcrypt), and inserts into `users` with `consent_at = NOW()`.
   - Creates a corresponding row in `job_seeker_profiles` or `employer_profiles` (`verification_status = 'unverified'`).
2. **Login (`auth/login.php` &rarr; `actions/auth-login.php`):**
   - Validates credentials with `password_verify()`, checks `status === 'active'`, regenerates session ID, and populates `$_SESSION` (`user_id`, `user_email`, `user_role`, `user_name`, `user_theme`, `profile_id`).
   - Redirects to the role-specific dashboard (`job-seeker/dashboard.php`, `employer/dashboard.php`, or `admin/dashboard.php`).
3. **Logout (`auth/logout.php`):**
   - Clears session variables, destroys the session cookie, and redirects to `auth/login.php`.

```mermaid
flowchart TD
    A[Visitor opens auth/login.php] --> B[POST actions/auth-login.php]
    B --> C{Valid credentials & active status?}
    C -- No --> D[Flash error & redirect to login]
    C -- Yes --> E[Set hardened session cookie & $_SESSION]
    E --> F{Check user role}
    F -- seeker --> G[job-seeker/dashboard.php]
    F -- employer --> H[employer/dashboard.php]
    F -- admin --> I[admin/dashboard.php]
```

---

## 2. Employer Verification & Job Publishing Workflow

1. **Company Verification (`employer/verification.php` &rarr; `actions/employer-doc-upload.php`):**
   - Employer uploads business registration documents (e.g., SEC/DTI/BIR) into `private_uploads/employer-docs/` (or `employer_docs/`) and records them in `employer_documents` (`review_status = 'pending'`).
   - `employer_profiles.verification_status` updates to `pending`.
2. **Admin Review (`admin/employers.php` &rarr; `actions/admin-verify-employer.php`):**
   - Admin inspects documents via `download.php?type=employer_doc&id=...` and approves (`verified`) or rejects (`rejected`).
3. **Job Posting (`employer/job-form.php` &rarr; `actions/job-save.php`):**
   - Employer creates a job with category, salary, deadline, and comma-separated skills (`job_skills`).
   - Jobs submitted for review enter `status = 'pending'` until approved by an admin in `admin/job-approvals.php` (`actions/admin-approve-job.php`), after which `status = 'approved'` makes them visible in `jobs/index.php` and `index.php` (as long as `deadline >= CURDATE()` and `archived_at IS NULL`).

---

## 3. Job Seeker Application & Hiring Pipeline

1. **Discovery & Recommendations:**
   - Seekers browse `jobs/index.php` or view skill-matched recommendations on `job-seeker/dashboard.php` (SQL join between `seeker_skills` and `job_skills`).
2. **Application Submission (`jobs/details.php` &rarr; `actions/apply.php`):**
   - Seeker selects a resume from `resumes` and submits a cover letter.
   - Inserts into `applications` (`status = 'submitted'`), logs initial entry in `application_status_history`, and notifies the employer in `notifications`.
3. **Employer Review & Interview (`employer/applicant-details.php`):**
   - Employer downloads resume via `download.php?type=resume&id=...`, adds private notes (`actions/applicant-note-save.php` &rarr; `application_notes`), and updates status (`actions/applicant-status-update.php` &rarr; `under_review`, `shortlisted`, `interview`, `hired`, `rejected`).
   - Employer schedules interviews (`actions/interview-save.php` &rarr; `interviews`) with mode (`virtual`, `in_person`, `phone`) and meeting link/location, notifying the seeker.
4. **Seeker Withdrawal & Reapplication:**
   - Seekers can withdraw (`actions/withdraw.php`) or reapply (`actions/reapply.php`), with every transition recorded in `application_status_history`.

```mermaid
stateDiagram-v2
    [*] --> submitted: Seeker applies
    submitted --> under_review: Employer reviews
    under_review --> shortlisted: Employer shortlists
    shortlisted --> interview: Interview scheduled
    interview --> hired: Offer accepted
    submitted --> rejected
    under_review --> rejected
    shortlisted --> rejected
    interview --> rejected
    submitted --> withdrawn: Seeker withdraws
    withdrawn --> submitted: Seeker reapplies
```
