<?php
// ========================================================
// HireHub - Action: Save (Create / Update) Job Posting
// ========================================================
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/auth-guard.php';

require_role('employer');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('employer/jobs.php');
}

csrf_verify();

$user = current_user();
$pdo  = getDBConnection();

// Fetch employer profile record
$stmt = $pdo->prepare("SELECT * FROM employer_profiles WHERE user_id = :uid LIMIT 1");
$stmt->execute(['uid' => $user['id']]);
$profile = $stmt->fetch();

if (!$profile) {
    flash_set('danger', 'Employer profile not found.');
    redirect('employer/dashboard.php');
}

$jobId               = (int)($_POST['job_id'] ?? 0);
$categoryId          = (int)($_POST['category_id'] ?? 0);
$title               = trim($_POST['title'] ?? '');
$jobType             = trim($_POST['job_type'] ?? 'full_time');
$experienceLevel     = trim($_POST['experience_level'] ?? 'entry');
$locationType        = trim($_POST['location_type'] ?? 'on_site');
$locationAddress     = trim($_POST['location_address'] ?? '');
$salaryMin           = !empty($_POST['salary_min']) ? (float)$_POST['salary_min'] : null;
$salaryMax           = !empty($_POST['salary_max']) ? (float)$_POST['salary_max'] : null;
$salaryPeriod        = trim($_POST['salary_period'] ?? 'monthly');
$isSalaryNegotiable  = isset($_POST['is_salary_negotiable']) ? 1 : 0;
$deadline            = trim($_POST['deadline'] ?? '');
$description         = trim($_POST['description'] ?? '');
$requirements        = trim($_POST['requirements'] ?? '');
$benefits            = trim($_POST['benefits'] ?? '');
$skillsRaw           = trim($_POST['skills'] ?? ''); // comma-separated
$actionType          = trim($_POST['action_type'] ?? 'publish'); // 'publish' or 'draft'

// Validation
if (empty($title) || empty($categoryId) || empty($deadline) || empty($description)) {
    flash_set('danger', 'Please fill in all mandatory job posting fields.');
    $redir = $jobId ? "employer/job-form.php?id={$jobId}" : "employer/job-form.php";
    redirect($redir);
}

// Generate unique slug
$slugBase = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $title), '-'));
$slug = $slugBase . '-' . substr(bin2hex(random_bytes(4)), 0, 6);

// Status logic:
// If employer is verified and chooses publish -> 'approved' (or 'pending' based on system config)
// Per Master Prompt: If employer is verified, jobs can be active immediately, otherwise pending admin approval.
if ($actionType === 'draft') {
    $targetStatus = 'draft';
} else {
    $targetStatus = ($profile['verification_status'] === 'verified') ? 'approved' : 'pending';
}

try {
    $pdo->beginTransaction();

    if ($jobId > 0) {
        // Edit existing job: Verify ownership
        $stmtCheck = $pdo->prepare("SELECT id FROM jobs WHERE id = :id AND employer_id = :eid");
        $stmtCheck->execute(['id' => $jobId, 'eid' => $profile['id']]);
        if (!$stmtCheck->fetch()) {
            $pdo->rollBack();
            flash_set('danger', 'Job posting not found or unauthorized.');
            redirect('employer/jobs.php');
        }

        $stmtUpdate = $pdo->prepare("
            UPDATE jobs SET
                category_id          = :cid,
                title                = :title,
                job_type             = :job_type,
                experience_level     = :exp_level,
                location_type        = :loc_type,
                location_address     = :loc_addr,
                salary_min           = :s_min,
                salary_max           = :s_max,
                salary_period        = :s_period,
                is_salary_negotiable = :s_neg,
                description          = :desc,
                requirements         = :reqs,
                benefits             = :benefits,
                deadline             = :deadline,
                status               = :status,
                updated_at           = NOW()
            WHERE id = :id AND employer_id = :eid
        ");

        $stmtUpdate->execute([
            'cid'        => $categoryId,
            'title'      => $title,
            'job_type'   => $jobType,
            'exp_level'  => $experienceLevel,
            'loc_type'   => $locationType,
            'loc_addr'   => $locationAddress ?: null,
            's_min'      => $salaryMin,
            's_max'      => $salaryMax,
            's_period'   => $salaryPeriod,
            's_neg'      => $isSalaryNegotiable,
            'desc'       => $description,
            'reqs'       => $requirements ?: null,
            'benefits'   => $benefits ?: null,
            'deadline'   => $deadline,
            'status'     => $targetStatus,
            'id'         => $jobId,
            'eid'        => $profile['id']
        ]);

        $activeJobId = $jobId;
        $successMsg = 'Job posting updated successfully.';
    } else {
        // Create new job
        $stmtInsert = $pdo->prepare("
            INSERT INTO jobs (
                employer_id, category_id, title, slug, job_type, experience_level, location_type,
                location_address, salary_min, salary_max, salary_period, is_salary_negotiable,
                description, requirements, benefits, deadline, status, created_at, updated_at
            ) VALUES (
                :eid, :cid, :title, :slug, :job_type, :exp_level, :loc_type,
                :loc_addr, :s_min, :s_max, :s_period, :s_neg,
                :desc, :reqs, :benefits, :deadline, :status, NOW(), NOW()
            )
        ");

        $stmtInsert->execute([
            'eid'        => $profile['id'],
            'cid'        => $categoryId,
            'title'      => $title,
            'slug'       => $slug,
            'job_type'   => $jobType,
            'exp_level'  => $experienceLevel,
            'loc_type'   => $locationType,
            'loc_addr'   => $locationAddress ?: null,
            's_min'      => $salaryMin,
            's_max'      => $salaryMax,
            's_period'   => $salaryPeriod,
            's_neg'      => $isSalaryNegotiable,
            'desc'       => $description,
            'reqs'       => $requirements ?: null,
            'benefits'   => $benefits ?: null,
            'deadline'   => $deadline,
            'status'     => $targetStatus
        ]);

        $activeJobId = (int)$pdo->lastInsertId();
        $successMsg = ($targetStatus === 'approved') 
            ? 'Job successfully published and visible to candidates!' 
            : 'Job posting submitted and pending administrator moderation.';
    }

    // Sync job skills
    $stmtDelSkills = $pdo->prepare("DELETE FROM job_skills WHERE job_id = :jid");
    $stmtDelSkills->execute(['jid' => $activeJobId]);

    if (!empty($skillsRaw)) {
        $skillList = array_map('trim', explode(',', $skillsRaw));
        $stmtSkill = $pdo->prepare("INSERT INTO job_skills (job_id, skill_name) VALUES (:jid, :sname)");
        foreach ($skillList as $sk) {
            if (!empty($sk)) {
                $stmtSkill->execute(['jid' => $activeJobId, 'sname' => $sk]);
            }
        }
    }

    $pdo->commit();
    log_activity($user['id'], 'job_save', "Saved job posting #{$activeJobId}: {$title}");
    flash_set('success', $successMsg);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    flash_set('danger', 'Failed to save job posting: ' . $e->getMessage());
    $redir = $jobId ? "employer/job-form.php?id={$jobId}" : "employer/job-form.php";
    redirect($redir);
}

redirect('employer/jobs.php');
