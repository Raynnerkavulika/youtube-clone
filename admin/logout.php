<?php
require_once '../includes/config.php';

session_start();

// Log admin logout
if (isset($_SESSION['admin_id'])) {
    $stmt = $pdo->prepare("
        INSERT INTO activity_logs (user_id, action, details, ip_address, user_agent) 
        VALUES (?, 'admin_logout', 'Admin logged out', ?, ?)
    ");
    $stmt->execute([
        $_SESSION['admin_user_id'] ?? null,
        $_SERVER['REMOTE_ADDR'],
        $_SERVER['HTTP_USER_AGENT']
    ]);
}

// Clear all session data
$_SESSION = array();
session_destroy();

// Redirect to admin login
header('Location: login.php');
exit;
?>