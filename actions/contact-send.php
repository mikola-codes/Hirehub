<?php
// ========================================================
// HireHub - Action: Send Contact Message
// ========================================================
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/csrf.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('contact.php');
}

csrf_verify();

$name    = trim($_POST['name'] ?? '');
$email   = trim($_POST['email'] ?? '');
$subject = trim($_POST['subject'] ?? '');
$message = trim($_POST['message'] ?? '');

if (empty($name) || empty($email) || empty($subject) || empty($message)) {
    flash_set('danger', 'Please fill in all required fields.');
    redirect('contact.php');
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    flash_set('danger', 'Please enter a valid email address.');
    redirect('contact.php');
}

try {
    $db = get_db();
    $stmt = $db->prepare("
        INSERT INTO contact_messages (name, email, subject, message, is_read, created_at)
        VALUES (?, ?, ?, ?, 0, NOW())
    ");
    $stmt->execute([$name, $email, $subject, $message]);

    flash_set('success', 'Thank you! Your message has been sent successfully. We will review it shortly.');
} catch (PDOException $e) {
    flash_set('danger', 'An error occurred while sending your message. Please try again.');
}

redirect('contact.php');
