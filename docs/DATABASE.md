# HireHub — Database Documentation & ERD

- **Database Name:** `hirehub_db`
- **Engine:** `InnoDB`
- **Character Set:** `utf8mb4` / `utf8mb4_unicode_ci`
- **Schema File:** `database/hirehub_db.sql`
- **Total Tables:** 21

---

## 1. Entity Relationship Diagram (ERD)

```mermaid
erDiagram
    users ||--o| job_seeker_profiles : "has"
    users ||--o| employer_profiles : "has"
    users ||--o{ notifications : "receives"
    users ||--o{ activity_logs : "generates"

    job_seeker_profiles ||--o{ seeker_education : "has"
    job_seeker_profiles ||--o{ seeker_experience : "has"
    job_seeker_profiles ||--o{ seeker_skills : "has"
    job_seeker_profiles ||--o| school_verifications : "has"
    job_seeker_profiles ||--o{ resumes : "uploads"
    job_seeker_profiles ||--o{ saved_jobs : "bookmarks"
    job_seeker_profiles ||--o{ applications : "submits"

    employer_profiles ||--o{ employer_documents : "submits"
    employer_profiles ||--o{ jobs : "posts"
    job_categories ||--o{ jobs : "categorizes"

    jobs ||--o{ job_skills : "requires"
    jobs ||--o{ applications : "receives"
    jobs ||--o{ saved_jobs : "bookmarked_in"
    jobs ||--o{ job_reports : "reported_in"

    applications ||--o{ application_status_history : "tracks"
    applications ||--o{ application_notes : "has"
    applications ||--o{ interviews : "schedules"
```

---

## 2. Table Reference

### Core & Profile Tables

| Table | Purpose | Key Columns & ENUMs |
| :--- | :--- | :--- |
| `users` | Authentication & account status | `id` (PK), `email` (UNIQUE), `password_hash`, `role` (`seeker`, `employer`, `admin`), `status` (`active`, `inactive`, `suspended`), `theme_preference` (`light`, `dark`, `system`), `consent_at` |
| `job_seeker_profiles` | Student/candidate profile | `id` (PK), `user_id` (FK &rarr; `users.id`, UNIQUE), `first_name`, `last_name`, `headline`, `gender` (`male`, `female`, `prefer_not_to_say`, `other`), `is_school_affiliated`, `avatar_url` |
| `seeker_education` | Academic history | `id` (PK), `seeker_id` (FK &rarr; `job_seeker_profiles.id`), `institution`, `degree`, `start_year`, `end_year`, `is_current` |
| `seeker_experience` | Work/org experience | `id` (PK), `seeker_id` (FK &rarr; `job_seeker_profiles.id`), `company`, `job_title`, `start_date`, `end_date`, `is_current` |
| `seeker_skills` | Candidate skill tags | `id` (PK), `seeker_id` (FK &rarr; `job_seeker_profiles.id`), `skill_name` (indexed) |
| `school_verifications` | Campus email verification | `id` (PK), `seeker_id` (FK, UNIQUE), `school_email`, `verification_code`, `is_verified`, `verified_at` |
| `resumes` | Uploaded PDF resumes | `id` (PK), `seeker_id` (FK), `file_title`, `stored_filename`, `original_filename`, `file_size`, `is_default`, `deleted_at` |
| `employer_profiles` | Company profile & status | `id` (PK), `user_id` (FK &rarr; `users.id`, UNIQUE), `company_name`, `company_logo`, `verification_status` (`unverified`, `pending`, `verified`, `rejected`) |
| `employer_documents` | Business verification docs | `id` (PK), `employer_id` (FK &rarr; `employer_profiles.id`), `document_type`, `stored_filename`, `review_status` (`pending`, `approved`, `rejected`) |

### Jobs, Applications & Governance Tables

| Table | Purpose | Key Columns & ENUMs |
| :--- | :--- | :--- |
| `job_categories` | Industry categories | `id` (PK), `name`, `slug` (UNIQUE), `icon_class` (Bootstrap icon or `assets/uploads/categories/...` path), `is_active` |
| `jobs` | Job vacancies | `id` (PK), `employer_id` (FK), `category_id` (FK), `job_type` (`full_time`, `part_time`, `internship`, `contract`, `remote`), `experience_level` (`entry`, `mid`, `senior`), `location_type` (`on_site`, `hybrid`, `remote`), `salary_period` (`hourly`, `monthly`, `yearly`), `status` (`draft`, `pending`, `approved`, `rejected`, `closed`), `deadline`, `views_count`, `archived_at` |
| `job_skills` | Required skills per job | `id` (PK), `job_id` (FK &rarr; `jobs.id`), `skill_name` (indexed) |
| `applications` | Job applications | `id` (PK), `job_id` (FK), `seeker_id` (FK), `resume_id` (FK, `ON DELETE RESTRICT`), `status` (`submitted`, `under_review`, `shortlisted`, `interview`, `hired`, `rejected`, `withdrawn`), UNIQUE `(job_id, seeker_id)` |
| `application_status_history` | Audit trail of stage changes | `id` (PK), `application_id` (FK), `previous_status`, `new_status`, `changed_by_user_id` (FK), `comment` |
| `application_notes` | Private employer notes | `id` (PK), `application_id` (FK), `author_id` (FK), `note` |
| `interviews` | Scheduled interviews | `id` (PK), `application_id` (FK), `scheduled_at`, `mode` (`in_person`, `virtual`, `phone`), `location_or_link`, `status` (`scheduled`, `completed`, `cancelled`) |
| `saved_jobs` | Bookmarked jobs | `id` (PK), `seeker_id` (FK), `job_id` (FK), UNIQUE `(seeker_id, job_id)` |
| `notifications` | In-app notifications | `id` (PK), `user_id` (FK), `title`, `message`, `action_url`, `is_read` |
| `job_reports` | Job report records | `id` (PK), `job_id` (FK), `reporter_user_id` (FK, `SET NULL`), `reason`, `status` (`pending`, `reviewed`, `dismissed`) |
| `activity_logs` | Security & action audit logs | `id` (PK), `user_id` (FK, `SET NULL`), `action`, `details`, `ip_address`, `user_agent` |
| `contact_messages` | Public contact form messages | `id` (PK), `name`, `email`, `subject`, `message`, `is_read` |
