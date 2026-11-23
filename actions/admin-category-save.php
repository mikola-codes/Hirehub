<?php
// ========================================================
// HireHub - Action: Save Job Category (Admin)
// ========================================================
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/auth-guard.php';

require_role('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin/categories.php');
}

csrf_verify();

$currentUser = current_user();
$pdo         = getDBConnection();

$catId       = (int)($_POST['category_id'] ?? 0);
$name        = trim($_POST['name'] ?? '');
$icon        = trim($_POST['icon'] ?? 'bi-briefcase');
$isActive    = isset($_POST['is_active']) ? 1 : 0;

if (empty($name)) {
    flash_set('danger', 'Category name is required.');
    redirect('admin/categories.php');
}

// Generate slug
$slugBase = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name), '-'));

try {
    if ($catId > 0) {
        // Edit category
        $stmtUpdate = $pdo->prepare("
            UPDATE job_categories 
            SET name = :name,
                icon_class = :icon,
                is_active = :active
            WHERE id = :id
        ");
        $stmtUpdate->execute([
            'name'   => $name,
            'icon'   => $icon,
            'active' => $isActive,
            'id'     => $catId
        ]);

        log_activity($currentUser['id'], 'category_update', "Updated category #{$catId}: {$name}");
        flash_set('success', "Category '{$name}' updated successfully.");
    } else {
        // Check slug uniqueness
        $stmtSlug = $pdo->prepare("SELECT id FROM job_categories WHERE slug = :slug");
        $stmtSlug->execute(['slug' => $slugBase]);
        $slug = $slugBase;
        if ($stmtSlug->fetch()) {
            $slug = $slugBase . '-' . substr(bin2hex(random_bytes(2)), 0, 4);
        }

        $stmtInsert = $pdo->prepare("
            INSERT INTO job_categories (name, slug, icon_class, is_active, created_at)
            VALUES (:name, :slug, :icon, :active, NOW())
        ");
        $stmtInsert->execute([
            'name'   => $name,
            'slug'   => $slug,
            'icon'   => $icon,
            'active' => $isActive
        ]);

        $newId = (int)$pdo->lastInsertId();
        log_activity($currentUser['id'], 'category_create', "Created category #{$newId}: {$name}");
        flash_set('success', "Category '{$name}' created successfully.");
    }
} catch (PDOException $e) {
    flash_set('danger', 'Failed to save category: ' . $e->getMessage());
}

redirect('admin/categories.php');
