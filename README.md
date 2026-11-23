# HireHub — Web-Based Job Posting and Recruitment Portal

![PHP Version](https://img.shields.io/badge/PHP-8.2%2B-777BB4?style=flat&logo=php&logoColor=white)
![Database](https://img.shields.io/badge/Database-MariaDB%2010.4%20%2F%20MySQL-003545?style=flat&logo=mariadb&logoColor=white)
![UI Framework](https://img.shields.io/badge/UI-Bootstrap%205.3-7952B3?style=flat&logo=bootstrap&logoColor=white)
![Compliance](https://img.shields.io/badge/Compliance-RA%2010173%20(DPA%202012)-0D6EFD?style=flat)
![Architecture](https://img.shields.io/badge/Architecture-Procedural%20PHP%20%2B%20PDO-success?style=flat)

**HireHub** is an enterprise-grade recruitment portal designed specifically for university students, recent graduates, verified corporate employers, and academic administrators. Engineered in pure procedural **PHP 8.2 with PDO** (zero frameworks, zero composer dependencies), HireHub runs completely portable in standard **XAMPP** environments while implementing JobHunty-inspired UI aesthetics, native dark/light mode, and strict compliance with the **Philippine Data Privacy Act of 2012 (RA 10173)**.

---

## 🌟 Key Features & Role Matrix

### 🎓 1. Job Seeker Module
- **Candidate Dashboard:** Metric summary cards, application status breakdown donut chart, upcoming interview alerts, and recent application history.
- **Pure SQL Recommendation Engine:** Rule-based algorithm ranking jobs by matching the student's listed skills against job requirements (+1 point per skill match).
- **Profile & Resume Builder:** Demographics editor, skill tags, dynamic modal-driven work experience and education timelines.
- **Simulated School Verification (Zero-External-SMTP):** On-screen 6-digit confirmation code verification for campus email addresses, immediately granting a **Verified Campus Student** badge.
- **Secure PDF Resume Vault:** 5MB file ceiling, MIME validation, hashed filename storage, primary resume toggle, and soft-delete capabilities.
- **Application Tracker & Timeline:** Real-time stage tracking (Submitted, Under Review, Shortlisted, Interview, Hired, Rejected, Withdrawn) with complete chronological audit history.
- **Interviews Timetable:** Track upcoming and completed interviews with direct meeting links (Google Meet/Zoom) and preparation instructions.
- **Settings & Privacy:** Password updates and RA 10173 account deactivation with automatic profile anonymization.

### 🏢 2. Employer Module
- **Recruitment Dashboard:** Active openings counter, total candidates, pending review queue, and verification status alerts.
- **Company Branding & Profile:** Company name, industry classification, employee size, office location, website URL, bio, and company logo upload.
- **Documentary Verification:** Upload business registration documents (SEC / DTI Certificate, BIR Form 2303, Mayor's Permit) with administrative review status tracking.
- **Job Vacancy Wizard:** Comprehensive posting editor with salary range (Min/Max/Period/Negotiable), deadline picker, employment type, workplace type (On-site/Hybrid/Remote), and comma-separated skill tagging.
- **Candidate Pipeline:** Filter candidates by job opening and recruitment stage with live count badges.
- **Candidate Evaluation:** 360° applicant review, secure resume download via `download.php`, private internal team notes (`application_notes`), and interview scheduling modal.
- **Interview Management:** Schedule candidate meetings (Virtual, In-Person, Phone) with automated candidate notifications.

### 🛡️ 3. Administrator Governance Module
- **Executive Dashboard:** Global platform analytics (Total Users, Seekers, Employers, Active Jobs, Pending Approvals).
- **User Directory:** Search and filter users by role and status, with an account status toggle modal (Active, Inactive, Suspended) and anti-self-lockout protection.
- **Employer Verification Queue:** Review submitted SEC/BIR/Mayor's permits with one-click approval or rejection with audit feedback.
- **Job Moderation Queue:** Review pending job vacancies from unverified employers, approving them for public search or declining with moderation notes.
- **Job Categories Taxonomy:** Full CRUD for industry categories with slug generation and Bootstrap Icon selection.
- **Public Inquiry Management:** Read, reply via email, filter, and moderate inquiries submitted through the contact form.
- **Security Audit Logs:** Chronological event logs in `activity_logs` tracking user actions, administrative moderation, IP addresses, and timestamps.

---

## 🔒 Security Architecture

- **Role-Based Access Control (RBAC):** Centralized authorization guards (`require_login()`, `require_role('seeker')`, `require_role('employer')`, `require_role('admin')`) preventing privilege escalation.
- **Anti-IDOR Document Delivery:** Candidate resumes and business documents are quarantined in `private_uploads/` protected by an Apache `.htaccess` (`Require all denied`). File streaming is strictly arbitrated by `download.php` validating owner, hiring employer, or admin roles.
- **CSRF Token Engine:** Cryptographically secure, session-bound CSRF tokens validated on all state-changing POST requests.
- **SQL Injection Prevention:** 100% parameterized queries using PDO prepared statements.
- **XSS Sanitization:** Global `e()` HTML escaping on all dynamic outputs.
- **Bcrypt Password Hashing:** Secure credential storage using `password_hash()` and `password_verify()`.

---

## 🚀 Local Installation & Setup Guide (XAMPP)

### Prerequisites
- [XAMPP](https://www.apachefriends.org/) (PHP 8.2+, Apache, MariaDB/MySQL)
- Git (optional, for version control)

### Step 1: Place Files in XAMPP `htdocs`
Copy the project folder into your XAMPP web directory:
```
C:\xampp\htdocs\hirehub\
```

### Step 2: Start Apache & MySQL
Open the **XAMPP Control Panel** and click **Start** for both **Apache** and **MySQL**.

### Step 3: Import Database
1. Open your browser and navigate to **phpMyAdmin**:  
   `http://localhost/phpmyadmin/`
2. Create a new database named **`hirehub_db`** with collation **`utf8mb4_unicode_ci`**.
3. Select `hirehub_db`, go to the **Import** tab, and choose the file:  
   `C:\xampp\htdocs\hirehub\database\hirehub_db.sql`
4. Click **Import** (creates all 21 tables and loads initial seed data).

### Step 4: Access HireHub
Open your web browser and navigate to:  
👉 **`http://localhost/hirehub/`**

---

## 🔑 Demo Quick-Fill Credentials (For Defense Presentations)

The login page (`auth/login.php`) includes convenient one-click **Demo Quick-Fill Buttons** for seamless evaluation:

| Role | Demo Email | Password | Primary Purpose |
| :--- | :--- | :--- | :--- |
| **Job Seeker** | `seeker@student.local` | `Seeker123!` | Test candidate dashboard, skills matching, campus badge verification, and job applications. |
| **Employer** | `employer@techcorp.local` | `Employer123!` | Test vacancy creation, applicant review, internal notes, and interview scheduling. |
| **Administrator** | `admin@hirehub.local` | `Admin123!` | Test employer documentary approvals, job moderation, category management, and audit logs. |

---

## 📁 Project Directory Structure

```
hirehub/
├── actions/                  # Server-side POST action handlers (CSRF protected)
├── admin/                    # Administrator governance & moderation views
├── assets/                   # CSS (theme tokens & layout), JS (theme engine), images
├── auth/                     # Authentication views (Login, Register, Logout)
├── companies/                # Public company directory and profiles
├── config/                   # PDO database singleton connection
├── database/                 # hirehub_db.sql (21 tables schema & seeds)
├── employer/                 # Employer recruitment dashboard & applicant tools
├── includes/                 # Headers, footers, navbars, sidebars, topbars, auth-guard
├── job-seeker/               # Candidate dashboard, profile builder, resume vault
├── jobs/                     # Public job discovery search and vacancy details
├── private_uploads/          # Quarantined document vault (.htaccess Require all denied)
│   ├── employer-docs/        # Stored business permits (SEC, BIR 2303, Mayor's Permit)
│   └── resumes/              # Stored candidate PDF resumes
├── about.php                 # Public About Us & mission page
├── contact.php               # Public contact & support inquiry form
├── download.php              # Anti-IDOR secure file delivery streamer
└── index.php                 # Public landing page with hero & featured vacancies
```

---

## 📜 Compliance & Legal

Developed in compliance with the **Philippine Data Privacy Act of 2012 (Republic Act No. 10173)**. User consent timestamps are explicitly audited, candidate personal data is shielded behind multi-tier access controls, and full account deactivation with anonymization is accessible to all registered data subjects.

---

## 👥 Authors & Capstone Project Information
- **Project Name:** HireHub — Web-Based Job Posting and Recruitment Portal
- **Target Platform:** Procedural PHP 8 / MariaDB / Apache (XAMPP)
- **Year:** 2026
