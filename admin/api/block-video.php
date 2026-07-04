<?php
require_once '../../includes/config.php';
require_once '../../includes/functions.php';
require_once '../admin-functions.php';
require_once '../auth-check.php';

header('Content-Type: application/json');

// Check if user is logged in and has permission
if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit;
}

if (!hasAdminPermission($_SESSION['admin_user_id'], 'manage_videos')) {
    echo json_encode(['success' => false, 'message' => 'Permission denied']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$video_id = $data['video_id'] ?? 0;
$reason = $data['reason'] ?? '';

if ($video_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid video ID']);
    exit;
}

try {
    // Check if video exists
    $stmt = $pdo->prepare("SELECT id FROM videos WHERE id = ?");
    $stmt->execute([$video_id]);
    if ($stmt->rowCount() == 0) {
        echo json_encode(['success' => false, 'message' => 'Video not found']);
        exit;
    }
    
    // Update video status to blocked
    $stmt = $pdo->prepare("UPDATE videos SET status = 'blocked', copyright_claim = ? WHERE id = ?");
    $stmt->execute([$reason, $video_id]);
    
    // Log activity
    logAdminActivity($_SESSION['admin_user_id'], 'video_block', 'Blocked video ID: ' . $video_id . ' - Reason: ' . $reason);
    
    echo json_encode(['success' => true, 'message' => 'Video blocked successfully']);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>