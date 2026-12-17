# HireHub — Implemented Features

All features listed below are verified against the current PHP source code.

## 1. Public Portal
- **Landing Page (`index.php`):** Centered hero search bar (keyword + location), **Explore by Category** grid (supporting Bootstrap Icons and custom uploaded category images), and **Featured Openings**.
- **Job Search & Filtering (`jobs/index.php`):** Multi-criteria filtering by keyword, location, category, job type, workplace (`on_site`, `hybrid`, `remote`), experience level, and sorting (`newest`, `salary_high`, `deadline`). Automatically excludes expired (`deadline < CURDATE()`) and archived jobs.
- **Job Details (`jobs/details.php`):** Displays full job specification, required skills, employer summary, view counter (`views_count`), bookmark toggle, and application form.
- **Company Directory (`companies/index.php`, `companies/profile.php`):** Browse verified employers and view their active openings.
- **Static & Support Pages (`about.php`, `contact.php`):** Platform overview and public inquiry submission (`actions/contact-send.php`).

## 2. Job Seeker Module (`job-seeker/`)
- **Dashboard (`dashboard.php`):** Application metrics, upcoming interview card, recent applications, and **SQL-based Job Recommendations** ranked by matching `seeker_skills` against `job_skills`.
- **Profile & Photo Upload (`profile.php`):** Edit personal info, upload profile photo (`assets/uploads/avatars/seeker_<id>.*`, PNG/JPG/WEBP up to 2MB), manage skills, education, and work experience timelines.
- **Resume Vault (`resume.php`):** Upload PDF resumes (stored in `private_uploads/resumes/`), set default resume, download securely via `download.php`, or soft-delete.
- **Campus Verification (`settings.php` &rarr; `actions/school-verify.php`):** Zero-SMTP simulated 6-digit confirmation code for school emails, granting the **School Verified** badge.
- **Applications & Interviews (`applications.php`, `application-details.php`, `interviews.php`, `saved-jobs.php`):** Track status transitions, view chronological status history, withdraw/reapply, and view scheduled interviews.
- **Appearance & Privacy (`settings.php`):** Dark/Light mode toggle, password update, and RA 10173 account deactivation.

## 3. Employer Module (`employer/`)
- **Dashboard (`dashboard.php`):** Active jobs, total applicants, pending review count, and verification status banner.
- **Company Profile & Logo (`profile.php`):** Update company details and upload company logo (`assets/uploads/logos/`).
- **Document Verification (`verification.php`):** Upload SEC/DTI/BIR documents into `private_uploads/` for admin review.
- **Job Management (`jobs.php`, `job-form.php`):** Create, edit, and archive job vacancies with salary range, deadline, and skill tags.
- **Applicant Pipeline & CSV Export (`applicants.php`, `applicant-details.php`):** Filter applicants by job and status, **Export CSV** (`actions/export-applicants.php`), download resumes, add private notes (`application_notes`), update statuses, and schedule interviews (`interviews.php`).

## 4. Administrator Module (`admin/`)
- **Executive Dashboard (`dashboard.php`):** Clickable KPI cards linking to User Management, Employer Review, Job Approvals, and Active Jobs.
- **User Management & CSV Export (`users.php`):** Filter by role, toggle user status (`active`, `inactive`, `suspended`) with anti-self-lockout protection, and **Export CSV** (`actions/export-users.php`).
- **Employer & Job Moderation (`employers.php`, `job-approvals.php`):** Review company verification documents and approve/reject pending job listings.
- **Job Categories (`categories.php`):** Full CRUD with a visual 16-icon picker and custom image upload (`assets/uploads/categories/`).
- **Messages & Audit Logs (`messages.php`, `logs.php`):** Manage contact form inquiries and inspect `activity_logs` (user, action, IP address, user agent, timestamp).
