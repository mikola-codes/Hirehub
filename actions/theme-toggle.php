<?php
// ========================================================
// HireHub - Theme Toggle Asynchronous Handler
// ========================================================

require_once __DIR__ . '/../includes/auth-guard.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && is_logged_in()) {
    $theme = $_POST['theme'] ?? 'system';
    if (in_array($theme, ['light', 'dark', 'system'], true)) {
        $_SESSION['user_theme'] = $theme;
        try {
            $pdo = getDBConnection();
            $stmt = $pdo->prepare("UPDATE users SET theme_preference = :theme WHERE id = :id");
            $stmt->execute([
                'theme' => $theme,
                'id'    => $_SESSION['user_id']
            ]);
        } catch (Exception $e) {
            // Fail silently
        }
    }
}
echo json_encode(['status' => 'ok']);
exit;
