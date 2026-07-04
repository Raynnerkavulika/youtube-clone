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

if ($video_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid video ID']);
    exit;
}

try {
    // Check if video exists and get current featured status
    $stmt = $pdo->prepare("SELECT is_featured FROM videos WHERE id = ?");
    $stmt->execute([$video_id]);
    $video = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$video) {
        echo json_encode(['success' => false, 'message' => 'Video not found']);
        exit;
    }
    
    // Toggle featured status
    $new_status = $video['is_featured'] ? 0 : 1;
    $stmt = $pdo->prepare("UPDATE videos SET is_featured = ? WHERE id = ?");
    $stmt->execute([$new_status, $video_id]);
    
    // Log activity
    logAdminActivity($_SESSION['admin_user_id'], 'video_feature', 'Toggled feature for video ID: ' . $video_id . ' - New status: ' . ($new_status ? 'Featured' : 'Unfeatured'));
    
    echo json_encode(['success' => true, 'featured' => (bool)$new_status]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>