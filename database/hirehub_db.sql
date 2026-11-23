-- ========================================================
-- HireHub Database Schema & Initial Seed Data
-- Database Name: hirehub_db
-- Storage Engine: InnoDB
-- Character Set: utf8mb4 / utf8mb4_unicode_ci
-- Target Environment: PHP 8.1+ / MySQL / MariaDB (XAMPP)
-- ========================================================

CREATE DATABASE IF NOT EXISTS hirehub_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE hirehub_db;

-- --------------------------------------------------------
-- Disable foreign key checks for clean creation/reset
-- --------------------------------------------------------
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS contact_messages;
DROP TABLE IF EXISTS activity_logs;
DROP TABLE IF EXISTS job_reports;
DROP TABLE IF EXISTS notifications;
DROP TABLE IF EXISTS saved_jobs;
DROP TABLE IF EXISTS interviews;
DROP TABLE IF EXISTS application_notes;
DROP TABLE IF EXISTS application_status_history;
DROP TABLE IF EXISTS applications;
DROP TABLE IF EXISTS resumes;
DROP TABLE IF EXISTS job_skills;
DROP TABLE IF EXISTS jobs;
DROP TABLE IF EXISTS job_categories;
DROP TABLE IF EXISTS employer_documents;
DROP TABLE IF EXISTS employer_profiles;
DROP TABLE IF EXISTS school_verifications;
DROP TABLE IF EXISTS seeker_skills;
DROP TABLE IF EXISTS seeker_experience;
DROP TABLE IF EXISTS seeker_education;
DROP TABLE IF EXISTS job_seeker_profiles;
DROP TABLE IF EXISTS users;

SET FOREIGN_KEY_CHECKS = 1;

-- --------------------------------------------------------
-- 1. Table: users
-- --------------------------------------------------------
CREATE TABLE users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(191) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('seeker', 'employer', 'admin') NOT NULL,
    status ENUM('active', 'inactive', 'suspended') NOT NULL DEFAULT 'active',
    theme_preference ENUM('light', 'dark', 'system') NOT NULL DEFAULT 'system',
    consent_at TIMESTAMP NULL COMMENT 'Data Privacy Act (RA 10173) consent timestamp',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_users_role_status (role, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 2. Table: job_seeker_profiles
-- --------------------------------------------------------
CREATE TABLE job_seeker_profiles (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL UNIQUE,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    headline VARCHAR(191) NULL,
    phone VARCHAR(30) NULL,
    gender ENUM('male', 'female', 'prefer_not_to_say', 'other') NULL,
    bio TEXT NULL,
    location VARCHAR(150) NULL,
    school_name VARCHAR(191) NULL,
    is_school_affiliated TINYINT(1) NOT NULL DEFAULT 0,
    avatar_url VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 3. Table: seeker_education
-- --------------------------------------------------------
CREATE TABLE seeker_education (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    seeker_id INT UNSIGNED NOT NULL,
    institution VARCHAR(191) NOT NULL,
    degree VARCHAR(100) NOT NULL,
    field_of_study VARCHAR(100) NULL,
    start_year YEAR NOT NULL,
    end_year YEAR NULL,
    is_current TINYINT(1) NOT NULL DEFAULT 0,
    FOREIGN KEY (seeker_id) REFERENCES job_seeker_profiles(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 4. Table: seeker_experience
-- --------------------------------------------------------
CREATE TABLE seeker_experience (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    seeker_id INT UNSIGNED NOT NULL,
    company VARCHAR(191) NOT NULL,
    job_title VARCHAR(150) NOT NULL,
    location VARCHAR(150) NULL,
    start_date DATE NOT NULL,
    end_date DATE NULL,
    is_current TINYINT(1) NOT NULL DEFAULT 0,
    description TEXT NULL,
    FOREIGN KEY (seeker_id) REFERENCES job_seeker_profiles(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 5. Table: seeker_skills
-- --------------------------------------------------------
CREATE TABLE seeker_skills (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    seeker_id INT UNSIGNED NOT NULL,
    skill_name VARCHAR(100) NOT NULL,
    INDEX idx_seeker_skills_name (skill_name),
    FOREIGN KEY (seeker_id) REFERENCES job_seeker_profiles(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 6. Table: school_verifications
-- --------------------------------------------------------
CREATE TABLE school_verifications (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    seeker_id INT UNSIGNED NOT NULL UNIQUE,
    school_email VARCHAR(191) NOT NULL,
    verification_code VARCHAR(10) NOT NULL,
    is_verified TINYINT(1) NOT NULL DEFAULT 0,
    verified_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (seeker_id) REFERENCES job_seeker_profiles(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 7. Table: resumes
-- --------------------------------------------------------
CREATE TABLE resumes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    seeker_id INT UNSIGNED NOT NULL,
    file_title VARCHAR(150) NOT NULL,
    stored_filename VARCHAR(255) NOT NULL,
    original_filename VARCHAR(255) NOT NULL,
    file_size INT UNSIGNED NOT NULL,
    is_default TINYINT(1) NOT NULL DEFAULT 0,
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    FOREIGN KEY (seeker_id) REFERENCES job_seeker_profiles(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 8. Table: employer_profiles
-- --------------------------------------------------------
CREATE TABLE employer_profiles (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL UNIQUE,
    company_name VARCHAR(191) NOT NULL,
    company_email VARCHAR(191) NOT NULL,
    company_website VARCHAR(255) NULL,
    company_logo VARCHAR(255) NULL,
    industry VARCHAR(100) NULL,
    company_size VARCHAR(50) NULL,
    description TEXT NULL,
    address TEXT NULL,
    verification_status ENUM('unverified', 'pending', 'verified', 'rejected') NOT NULL DEFAULT 'unverified',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 9. Table: employer_documents
-- --------------------------------------------------------
CREATE TABLE employer_documents (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    employer_id INT UNSIGNED NOT NULL,
    document_type VARCHAR(100) NOT NULL,
    stored_filename VARCHAR(255) NOT NULL,
    original_filename VARCHAR(255) NOT NULL,
    file_size INT UNSIGNED NOT NULL,
    review_status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
    rejection_reason TEXT NULL,
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    reviewed_at TIMESTAMP NULL,
    FOREIGN KEY (employer_id) REFERENCES employer_profiles(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 10. Table: job_categories
-- --------------------------------------------------------
CREATE TABLE job_categories (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(120) NOT NULL UNIQUE,
    icon_class VARCHAR(50) NOT NULL DEFAULT 'bi-briefcase',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 11. Table: jobs
-- --------------------------------------------------------
CREATE TABLE jobs (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    employer_id INT UNSIGNED NOT NULL,
    category_id INT UNSIGNED NOT NULL,
    title VARCHAR(191) NOT NULL,
    slug VARCHAR(220) NOT NULL,
    job_type ENUM('full_time', 'part_time', 'internship', 'contract', 'remote') NOT NULL DEFAULT 'full_time',
    experience_level ENUM('entry', 'mid', 'senior') NOT NULL DEFAULT 'entry',
    location_type ENUM('on_site', 'hybrid', 'remote') NOT NULL DEFAULT 'on_site',
    location_address VARCHAR(255) NULL,
    salary_min DECIMAL(10,2) NULL,
    salary_max DECIMAL(10,2) NULL,
    salary_period ENUM('hourly', 'monthly', 'yearly') NOT NULL DEFAULT 'monthly',
    is_salary_negotiable TINYINT(1) NOT NULL DEFAULT 0,
    description TEXT NOT NULL,
    requirements TEXT NULL,
    benefits TEXT NULL,
    deadline DATE NOT NULL,
    status ENUM('draft', 'pending', 'approved', 'rejected', 'closed') NOT NULL DEFAULT 'draft',
    rejection_reason TEXT NULL,
    approved_by INT UNSIGNED NULL,
    archived_at TIMESTAMP NULL,
    views_count INT UNSIGNED NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_jobs_search (status, deadline, category_id),
    INDEX idx_jobs_employer (employer_id),
    FOREIGN KEY (employer_id) REFERENCES employer_profiles(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES job_categories(id) ON DELETE RESTRICT,
    FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 12. Table: job_skills
-- --------------------------------------------------------
CREATE TABLE job_skills (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    job_id INT UNSIGNED NOT NULL,
    skill_name VARCHAR(100) NOT NULL,
    INDEX idx_job_skills_name (skill_name),
    FOREIGN KEY (job_id) REFERENCES jobs(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 13. Table: applications
-- --------------------------------------------------------
CREATE TABLE applications (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    job_id INT UNSIGNED NOT NULL,
    seeker_id INT UNSIGNED NOT NULL,
    resume_id INT UNSIGNED NOT NULL,
    cover_letter TEXT NULL,
    status ENUM('submitted', 'under_review', 'shortlisted', 'interview', 'hired', 'rejected', 'withdrawn') NOT NULL DEFAULT 'submitted',
    applied_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_job_seeker (job_id, seeker_id),
    INDEX idx_applications_status (status),
    FOREIGN KEY (job_id) REFERENCES jobs(id) ON DELETE CASCADE,
    FOREIGN KEY (seeker_id) REFERENCES job_seeker_profiles(id) ON DELETE CASCADE,
    FOREIGN KEY (resume_id) REFERENCES resumes(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 14. Table: application_status_history
-- --------------------------------------------------------
CREATE TABLE application_status_history (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    application_id INT UNSIGNED NOT NULL,
    previous_status VARCHAR(50) NULL,
    new_status VARCHAR(50) NOT NULL,
    changed_by_user_id INT UNSIGNED NOT NULL,
    comment TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (application_id) REFERENCES applications(id) ON DELETE CASCADE,
    FOREIGN KEY (changed_by_user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 15. Table: application_notes
-- --------------------------------------------------------
CREATE TABLE application_notes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    application_id INT UNSIGNED NOT NULL,
    author_id INT UNSIGNED NOT NULL,
    note TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (application_id) REFERENCES applications(id) ON DELETE CASCADE,
    FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 16. Table: interviews
-- --------------------------------------------------------
CREATE TABLE interviews (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    application_id INT UNSIGNED NOT NULL,
    scheduled_at DATETIME NOT NULL,
    mode ENUM('in_person', 'virtual', 'phone') NOT NULL DEFAULT 'virtual',
    location_or_link VARCHAR(255) NOT NULL,
    notes TEXT NULL,
    status ENUM('scheduled', 'completed', 'cancelled') NOT NULL DEFAULT 'scheduled',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (application_id) REFERENCES applications(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 17. Table: saved_jobs
-- --------------------------------------------------------
CREATE TABLE saved_jobs (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    seeker_id INT UNSIGNED NOT NULL,
    job_id INT UNSIGNED NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_seeker_saved_job (seeker_id, job_id),
    FOREIGN KEY (seeker_id) REFERENCES job_seeker_profiles(id) ON DELETE CASCADE,
    FOREIGN KEY (job_id) REFERENCES jobs(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 18. Table: notifications
-- --------------------------------------------------------
CREATE TABLE notifications (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    title VARCHAR(150) NOT NULL,
    message TEXT NOT NULL,
    action_url VARCHAR(255) NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user_notifications (user_id, is_read),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 19. Table: job_reports [Could Tier]
-- --------------------------------------------------------
CREATE TABLE job_reports (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    job_id INT UNSIGNED NOT NULL,
    reporter_user_id INT UNSIGNED NULL,
    reason VARCHAR(150) NOT NULL,
    details TEXT NULL,
    status ENUM('pending', 'reviewed', 'dismissed') NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (job_id) REFERENCES jobs(id) ON DELETE CASCADE,
    FOREIGN KEY (reporter_user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 20. Table: activity_logs [Could Tier]
-- --------------------------------------------------------
CREATE TABLE activity_logs (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NULL,
    action VARCHAR(100) NOT NULL,
    details TEXT NULL,
    ip_address VARCHAR(45) NULL,
    user_agent VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 21. Table: contact_messages
-- --------------------------------------------------------
CREATE TABLE contact_messages (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(191) NOT NULL,
    subject VARCHAR(191) NOT NULL,
    message TEXT NOT NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ========================================================
-- INITIAL SEED DATA
-- ========================================================

-- 1. Default Accounts
-- Passwords:
-- Admin:    Admin123!
-- Employer: Employer123!
-- Seeker:   Seeker123!
INSERT INTO users (id, email, password_hash, role, status, theme_preference, consent_at, created_at) VALUES
(1, 'admin@hirehub.local', '$2y$10$a.LmTM.S8lITBlOAvymG1uY9iNG05uITa25uA526SkZ66HFyGL65u', 'admin', 'active', 'system', NOW(), NOW()),
(2, 'employer@techcorp.local', '$2y$10$8LS.TYmGTQoDrQepPTXGGetL8QP/Yt.6ThQg7pXhaQPPR1DL2//de', 'employer', 'active', 'system', NOW(), NOW()),
(3, 'seeker@student.local', '$2y$10$J2YVZImic8Oo/tia7zVabeDQ208VJ6xWNT59G2RVYf2Hbh1uXI1tq', 'seeker', 'active', 'system', NOW(), NOW());

-- 2. Profiles
INSERT INTO job_seeker_profiles (id, user_id, first_name, last_name, headline, phone, gender, bio, location, school_name, is_school_affiliated, avatar_url) VALUES
(1, 3, 'Jake', 'Gyll', 'Aspiring Full-Stack Software Developer & BSCS Student', '+63 912 345 6789', 'male', 'Passionate computer science student with hands-on experience in PHP, JavaScript, Bootstrap, and database systems. Looking for an internship or junior developer role.', 'Quezon City, Philippines', 'Pamantasan Lungsod', 1, NULL);

INSERT INTO seeker_skills (seeker_id, skill_name) VALUES
(1, 'PHP'),
(1, 'MySQL'),
(1, 'JavaScript'),
(1, 'Bootstrap'),
(1, 'HTML5/CSS3'),
(1, 'Git');

INSERT INTO seeker_education (seeker_id, institution, degree, field_of_study, start_year, end_year, is_current) VALUES
(1, 'Pamantasan Lungsod', 'Bachelor of Science in Computer Science', 'Software Development', 2023, 2027, 1);

INSERT INTO seeker_experience (seeker_id, company, job_title, location, start_date, end_date, is_current, description) VALUES
(1, 'Campus Dev Guild', 'Web Development Officer', 'Manila', '2024-08-01', NULL, 1, 'Assisted in maintaining student organization web projects and mentored fellow computer science peers.');

INSERT INTO employer_profiles (id, user_id, company_name, company_email, company_website, company_logo, industry, company_size, description, address, verification_status) VALUES
(1, 2, 'TechCorp Solutions Inc.', 'careers@techcorp.local', 'https://techcorp.example.com', NULL, 'Information Technology', '51-200', 'TechCorp Solutions is a leading software consultancy specializing in enterprise web applications, cloud hosting, and digital transformation.', 'BGC, Taguig City, Metro Manila', 'verified');

-- 3. Job Categories
INSERT INTO job_categories (id, name, slug, icon_class, is_active) VALUES
(1, 'Software & Technology', 'software-technology', 'bi-code-slash', 1),
(2, 'Design & Multimedia', 'design-multimedia', 'bi-palette', 1),
(3, 'Business & Management', 'business-management', 'bi-briefcase', 1),
(4, 'Marketing & Communications', 'marketing-communications', 'bi-megaphone', 1),
(5, 'Education & Training', 'education-training', 'bi-book', 1),
(6, 'Engineering & Architecture', 'engineering-architecture', 'bi-gear', 1),
(7, 'Healthcare & Medical', 'healthcare-medical', 'bi-heart-pulse', 1),
(8, 'Customer Support', 'customer-support', 'bi-headset', 1);

-- 4. Sample Jobs
INSERT INTO jobs (id, employer_id, category_id, title, slug, job_type, experience_level, location_type, location_address, salary_min, salary_max, salary_period, is_salary_negotiable, description, requirements, benefits, deadline, status, approved_by, views_count) VALUES
(1, 1, 1, 'Junior PHP / Web Developer', 'junior-php-web-developer', 'full_time', 'entry', 'hybrid', 'Taguig City, Metro Manila', 25000.00, 35000.00, 'monthly', 1, 
'We are seeking a talented and enthusiastic Junior Web Developer to join our core engineering team. You will assist in developing and maintaining web applications built with PHP, MySQL, and modern front-end tooling.', 
'- Strong foundational knowledge of PHP 8.x and MySQL\n- Familiarity with HTML5, CSS3, JavaScript, and Bootstrap\n- Understanding of relational databases and PDO\n- Good problem-solving skills and willingness to learn', 
'- Flexible hybrid work arrangement (2 days on-site)\n- Health insurance (HMO) coverage\n- Annual learning and certification allowance\n- 14th month pay and performance bonuses', 
DATE_ADD(CURDATE(), INTERVAL 30 DAY), 'approved', 1, 42),

(2, 1, 1, 'Web Development Intern (Software Engineering)', 'web-development-intern', 'internship', 'entry', 'remote', 'Remote (Philippines)', 8000.00, 12000.00, 'monthly', 0, 
'TechCorp is looking for passionate BSCS or BSIT student interns for our upcoming technical cohort. You will receive 1-on-1 mentorship from senior engineers and work on real-world web features.', 
'- Currently pursuing a degree in Computer Science, IT, or related field\n- Basic knowledge of web programming (HTML, CSS, JS, PHP/MySQL)\n- Able to commit at least 300 internship hours', 
'- Monthly internship allowance\n- Certificate of Internship Completion\n- Direct pathway to full-time junior developer employment upon graduation', 
DATE_ADD(CURDATE(), INTERVAL 45 DAY), 'approved', 1, 88);

-- 5. Job Skills
INSERT INTO job_skills (job_id, skill_name) VALUES
(1, 'PHP'),
(1, 'MySQL'),
(1, 'Bootstrap'),
(1, 'JavaScript'),
(2, 'HTML5/CSS3'),
(2, 'JavaScript'),
(2, 'PHP');

-- 6. Seeded Resume for Demo Seeker
INSERT INTO resumes (id, seeker_id, file_title, stored_filename, original_filename, file_size, is_default, uploaded_at) VALUES
(1, 1, 'Jake_Gyll_Resume_2026.pdf', 'demo_resume_jake_gyll.pdf', 'Jake_Gyll_Resume.pdf', 245760, 1, NOW());

-- 7. Seeded Application matching JobHunty reference
INSERT INTO applications (id, job_id, seeker_id, resume_id, cover_letter, status, applied_at) VALUES
(1, 1, 1, 1, 'I am excited to apply for the Junior PHP / Web Developer role at TechCorp. My academic background and hands-on PHP projects align well with your team requirements.', 'shortlisted', DATE_SUB(NOW(), INTERVAL 2 DAY));

INSERT INTO application_status_history (application_id, previous_status, new_status, changed_by_user_id, comment, created_at) VALUES
(1, NULL, 'submitted', 3, 'Application submitted by candidate.', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(1, 'submitted', 'under_review', 2, 'Candidate profile and resume reviewed by HR.', DATE_SUB(NOW(), INTERVAL 1 DAY)),
(1, 'under_review', 'shortlisted', 2, 'Candidate shortlisted for technical interview.', NOW());

-- 8. Seeded Interview matching JobHunty dashboard preview
INSERT INTO interviews (id, application_id, scheduled_at, mode, location_or_link, notes, status) VALUES
(1, 1, DATE_ADD(NOW(), INTERVAL 3 DAY), 'virtual', 'https://meet.google.com/abc-defg-hij', 'Initial technical assessment with the Engineering Lead. Please have your development environment ready.', 'scheduled');

-- 9. Seeded Notifications
INSERT INTO notifications (user_id, title, message, action_url, is_read, created_at) VALUES
(3, 'Application Shortlisted', 'Congratulations! Your application for Junior PHP / Web Developer has been shortlisted by TechCorp Solutions Inc.', 'job-seeker/applications.php', 0, NOW()),
(3, 'Interview Scheduled', 'TechCorp Solutions Inc. has scheduled a technical interview for your application.', 'job-seeker/interviews.php', 0, NOW()),
(2, 'New Applicant Received', 'Jake Gyll submitted an application for the Junior PHP / Web Developer position.', 'employer/applicants.php', 1, DATE_SUB(NOW(), INTERVAL 2 DAY));
