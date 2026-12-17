# HireHub — System Overview & Architecture

## 1. Introduction

**HireHub** is a self-contained, web-based job posting and recruitment portal built with **procedural PHP 8.2 (PDO)**, **MariaDB/MySQL**, **Apache2**, and **Bootstrap 5.3**. It connects university students, recent graduates, and job seekers with verified employers under administrator oversight.

## 2. Architectural Design

HireHub uses a **3-tier, page-controller + action-handler architecture** with zero external PHP frameworks or Composer dependencies:

```text
+-------------------------------------------------------------------+
|                     1. Presentation Tier                          |
|  HTML5, CSS3 (theme.css, app.css), Bootstrap 5.3, Bootstrap Icons |
|  JavaScript (theme.js: theme toggle, sidebar drawer, spinners)    |
+-------------------------------------------------------------------+
                                  |
                                  v
+-------------------------------------------------------------------+
|                     2. Application Tier (PHP 8.2)                 |
|  - Public Pages: index.php, jobs/, companies/, about.php, contact |
|  - Role Portals: job-seeker/, employer/, admin/                   |
|  - Action Handlers: actions/*.php (POST state-changing endpoints) |
|  - Shared Guards & Helpers: includes/auth-guard.php, csrf.php,    |
|    functions.php, header.php, navbar.php, sidebar.php, topbar.php |
|  - Secure File Delivery: download.php                             |
+-------------------------------------------------------------------+
                                  |
                                  v
+-------------------------------------------------------------------+
|                     3. Data Tier (MariaDB / MySQL)                |
|  - config/database.php (PDO singleton + optional config/local.php)|
|  - Database: hirehub_db (21 InnoDB tables, utf8mb4_unicode_ci)    |
|  - Protected Storage: private_uploads/ (.htaccess denied)         |
|  - Public Uploads: assets/uploads/ (logos, avatars, categories)   |
+-------------------------------------------------------------------+
```

## 3. Core Architectural Principles

- **Zero-Framework Simplicity:** Pure procedural PHP 8.2 with PDO prepared statements (`ATTR_EMULATE_PREPARES => false`, `ATTR_ERRMODE => ERRMODE_EXCEPTION`).
- **Separation of Views and Mutations:** Page templates (`job-seeker/*.php`, `employer/*.php`, `admin/*.php`) handle read-only rendering, while all `POST` mutations are routed to dedicated scripts in `actions/*.php`.
- **Centralized Security Guards:** Every protected page and action includes `includes/auth-guard.php` and `includes/csrf.php` to enforce session authentication, role-based access control (`require_role()`), and CSRF token validation.
- **Environment Portability:** `config/database.php` loads `config/local.php` if present (git-ignored), allowing seamless switching between Windows XAMPP and Ubuntu VirtualBox/WSL without modifying tracked files.
- **Data Privacy (RA 10173):** Supports consent timestamps at registration (`users.consent_at`) and user-initiated account deactivation (`actions/account-deactivate.php`).
