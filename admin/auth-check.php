<?php
// Admin authentication check
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

// Check if user still has admin privileges
$stmt = $pdo->prepare("
    SELECT u.id, a.role, a.id as admin_id 
    FROM users u
    JOIN admin_users a ON u.id = a.user_id
    WHERE a.id = ? AND u.is_active = 1
");
$stmt->execute([$_SESSION['admin_id']]);
$admin = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$admin) {
    session_destroy();
    header('Location: login.php');
    exit;
}

// Update session with latest data
$_SESSION['admin_role'] = $admin['role'];