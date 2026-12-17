# HireHub — Web-Based Job Posting and Recruitment Portal

![PHP Version](https://img.shields.io/badge/PHP-8.2%2B-777BB4?style=flat&logo=php&logoColor=white)
![Database](https://img.shields.io/badge/Database-MariaDB%20%2F%20MySQL-003545?style=flat&logo=mariadb&logoColor=white)
![Server](https://img.shields.io/badge/Server-Apache2%20on%20Ubuntu-E95420?style=flat&logo=ubuntu&logoColor=white)
![UI Framework](https://img.shields.io/badge/UI-Bootstrap%205.3-7952B3?style=flat&logo=bootstrap&logoColor=white)
![Compliance](https://img.shields.io/badge/Compliance-RA%2010173%20(DPA%202012)-0D6EFD?style=flat)
![Architecture](https://img.shields.io/badge/Architecture-Procedural%20PHP%20%2B%20PDO-success?style=flat)

---

## 1. Project Overview

**HireHub** is a full-stack, self-contained web-based job posting and recruitment portal built in **procedural PHP 8.2 with PDO** and **MariaDB/MySQL**, requiring zero external PHP frameworks or Composer packages. It connects university students, graduates, and job seekers with verified employers under administrator governance, while complying with the **Philippine Data Privacy Act of 2012 (RA 10173)**.

## 2. Objectives and Purpose

- **Eliminate Recruitment Fraud:** Enforce two-stage administrative verification of employer business documents (SEC/DTI/BIR) and job post moderation before listings go public.
- **Empower Student Talent:** Provide institutional campus email verification badges and a SQL-based skill recommendation engine.
- **Centralize Hiring Pipelines:** Streamline job posting, resume management, application status tracking, interview scheduling, and CSV reporting in one portal.

## 3. Key Features

- **Public Portal:** Keyword/location/category/type job search (`jobs/index.php`), automatic expiry filtering (`deadline >= CURDATE()`), company directory (`companies/index.php`), and contact form (`contact.php`).
- **Job Seeker Module (`job-seeker/`):** Profile builder with photo upload (`assets/uploads/avatars/`), education/experience timelines, skill tags, `.htaccess`-protected PDF resume vault, simulated 6-digit campus email verification, SQL skill-matched job recommendations, application tracker, and interview timetable.
- **Employer Module (`employer/`):** Company branding & logo upload (`assets/uploads/logos/`), business document verification, job posting wizard with skill tagging, candidate pipeline with private evaluation notes, interview scheduling, and **CSV applicant export** (`actions/export-applicants.php`).
- **Administrator Module (`admin/`):** Executive dashboard with clickable KPIs, user management with anti-self-lockout & **CSV user export** (`actions/export-users.php`), employer & job moderation queues, job categories CRUD with visual icon picker & custom image upload (`assets/uploads/categories/`), contact message management, and security audit logs (`activity_logs`).
- **Theme & UX:** Light/Dark mode switcher inside Account Settings for all roles, responsive mobile sidebar drawer, and form submit loading spinners.

> For a detailed breakdown, see [docs/FEATURES.md](docs/FEATURES.md).

## 4. Technologies Used

| Layer | Technology |
| :--- | :--- |
| **Backend** | PHP 8.2+ (Procedural, PDO Prepared Statements) |
| **Database** | MariaDB / MySQL (`InnoDB`, `utf8mb4_unicode_ci`) |
| **Frontend** | HTML5, CSS3 (`theme.css`, `app.css`), Bootstrap 5.3.3, Bootstrap Icons 1.11.3, Inter Font, Vanilla JS |
| **Web Server** | Apache2 (`mod_rewrite`, `.htaccess` access control) |
| **Hosting** | Ubuntu Linux (Oracle VirtualBox Host-Only Adapter / WSL) or Windows XAMPP |

## 5. System Requirements

- **PHP:** 8.2 or higher (`pdo_mysql`, `mbstring`, `xml`, `curl`, `fileinfo`)
- **Database:** MariaDB 10.4+ or MySQL 8.0+
- **Web Server:** Apache 2.4+ with `AllowOverride All` and `mod_rewrite` enabled

## 6. Project Structure

```text
Hirehub/
├── actions/                  # POST form handlers & CSV export endpoints (35 scripts)
├── admin/                    # Administrator governance pages (8 pages)
├── assets/
│   ├── css/                  # theme.css (light/dark tokens), app.css (layout & components)
│   ├── js/                   # theme.js (theme switcher, sidebar drawer, submit spinners)
│   └── uploads/              # Public uploads (logos/, avatars/, categories/)
├── auth/                     # login.php, register.php, logout.php
├── companies/                # Public company directory & profile pages
├── config/                   # database.php (PDO singleton + optional local.php loader)
├── database/                 # hirehub_db.sql (21-table schema + seed data)
├── docs/                     # Detailed technical documentation & Mermaid diagrams
├── employer/                 # Employer recruitment & pipeline pages (10 pages)
├── includes/                 # auth-guard.php, csrf.php, functions.php, header/navbar/sidebar/topbar/footer
├── job-seeker/               # Job seeker dashboard, profile, resume, applications (9 pages)
├── jobs/                     # Public job search (index.php) & details (details.php)
├── private_uploads/          # .htaccess-protected resumes/ and employer-docs/
├── about.php                 # Platform overview page
├── contact.php               # Public inquiry form
├── download.php              # Authorized file streaming controller (anti-IDOR)
└── index.php                 # Public landing page
```

## 7. Installation and Setup Instructions

1. Clone the repository into your Apache web root (e.g., `/var/www/html/hirehub` on Ubuntu or `C:\xampp\htdocs\hirehub` on Windows).
2. Import `database/hirehub_db.sql` into MariaDB/MySQL.
3. Configure your database credentials in `config/local.php` (see [Environment Configuration](#13-environment-configuration)).
4. Ensure `assets/uploads/` and `private_uploads/` are writable by the web server (`www-data`).

> Full step-by-step Ubuntu VirtualBox & Windows XAMPP instructions: [docs/INSTALLATION.md](docs/INSTALLATION.md).

## 8. Database Configuration

`config/database.php` provides a shared PDO singleton (`getDBConnection()`) with `PDO::ERRMODE_EXCEPTION`, `PDO::FETCH_ASSOC`, and `PDO::ATTR_EMULATE_PREPARES => false`. If `config/local.php` exists, it is loaded first to override default constants (`DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`, `DB_CHARSET`).

## 9. Database Structure

`hirehub_db` consists of **21 normalized InnoDB tables**:
- **Users & Profiles:** `users`, `job_seeker_profiles`, `seeker_education`, `seeker_experience`, `seeker_skills`, `school_verifications`, `resumes`, `employer_profiles`, `employer_documents`
- **Jobs & Applications:** `job_categories`, `jobs`, `job_skills`, `applications`, `application_status_history`, `application_notes`, `interviews`, `saved_jobs`
- **Governance & Logs:** `notifications`, `job_reports`, `activity_logs`, `contact_messages`

> Full table reference and Mermaid ERD: [docs/DATABASE.md](docs/DATABASE.md).

## 10. User Roles and Permissions

HireHub enforces Role-Based Access Control via `includes/auth-guard.php` (`require_login()`, `require_role()`, `require_guest()`):
- **Public / Guest:** Browse approved, non-expired jobs and verified companies; submit contact inquiries.
- **Job Seeker (`seeker`):** Manage profile/photo/skills, upload PDF resumes, verify campus email, apply/bookmark/withdraw, track interviews.
- **Employer (`employer`):** Manage company profile/logo, upload verification docs, post jobs, review applicants, schedule interviews, export CSV.
- **Administrator (`admin`):** Moderate employers and jobs, manage users and categories, view audit logs, export CSV.

> Full permission matrix: [docs/USER_ROLES.md](docs/USER_ROLES.md).

## 11. System Workflow

End-to-end workflows cover Authentication, Employer Verification & Job Publishing, and the Seeker Application & Interview Pipeline.

> Detailed sequence and Mermaid flowcharts: [docs/SYSTEM_WORKFLOW.md](docs/SYSTEM_WORKFLOW.md).

## 12. Application Architecture

HireHub follows a 3-tier architecture separating presentation (`includes/`, `assets/`), application logic (`actions/`, `download.php`), and relational data (`hirehub_db`).

> Architecture diagram and design principles: [docs/SYSTEM_OVERVIEW.md](docs/SYSTEM_OVERVIEW.md).

## 13. Environment Configuration

Create `config/local.php` (git-ignored) for environment-specific database credentials:

```php
<?php
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'hirehub_db');
define('DB_USER', '<YOUR_DB_USER>');
define('DB_PASS', '<YOUR_DB_PASSWORD>');
```

## 14. Running the Application

- **Ubuntu VirtualBox (Host-Only Adapter):** `http://<VM_IP>/hirehub/` (e.g., `http://192.168.56.101/hirehub/`)
- **Windows XAMPP:** `http://localhost/hirehub/`

## 15. Troubleshooting

- **Database connection failed (`Access denied for user 'root'@'localhost'`):** Create `config/local.php` with your dedicated MariaDB user (`hirehub_user`) and password.
- **Permission denied on file uploads:** Run `sudo chown -R www-data:www-data /var/www/html/hirehub/assets/uploads /var/www/html/hirehub/private_uploads`.
- **`.htaccess` not blocking `private_uploads/`:** Ensure `mod_rewrite` is enabled and `AllowOverride All` is set in Apache's virtual host config.

## 16. Security Considerations

- **PDO Prepared Statements:** Used across all database queries to prevent SQL injection.
- **CSRF Protection:** `csrf_field()` and `csrf_verify()` validate tokens on state-changing `POST` requests.
- **XSS Prevention:** All dynamic output is escaped via `e()` (`htmlspecialchars`).
- **Anti-IDOR File Streaming:** `private_uploads/` denies direct HTTP access via `.htaccess`; `download.php` verifies session ownership/role before streaming files.
- **Bcrypt Hashing & Hardened Sessions:** `password_hash()` / `password_verify()` and `httponly`, `samesite=Lax` session cookies.

## 17. Documentation Index

- [System Overview & Architecture](docs/SYSTEM_OVERVIEW.md)
- [System Workflows & Diagrams](docs/SYSTEM_WORKFLOW.md)
- [Database Schema & ERD](docs/DATABASE.md)
- [Implemented Features](docs/FEATURES.md)
- [User Roles & Permissions](docs/USER_ROLES.md)
- [Installation & Deployment Guide](docs/INSTALLATION.md)

## 18. Developers / Contributors

- **mikola-codes** — Project Author & Developer ([GitHub](https://github.com/mikola-codes/Hirehub))
