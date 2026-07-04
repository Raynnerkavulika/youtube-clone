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
    // Get video info
    $stmt = $pdo->prepare("SELECT video_url, thumbnail_url FROM videos WHERE id = ?");
    $stmt->execute([$video_id]);
    $video = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$video) {
        echo json_encode(['success' => false, 'message' => 'Video not found']);
        exit;
    }
    
    // Delete video file
    if (!empty($video['video_url'])) {
        $video_path = '../../' . UPLOAD_DIR . $video['video_url'];
        if (file_exists($video_path)) {
            unlink($video_path);
        }
    }
    
    // Delete thumbnail
    if (!empty($video['thumbnail_url'])) {
        $thumb_path = '../../' . THUMBNAIL_DIR . $video['thumbnail_url'];
        if (file_exists($thumb_path)) {
            unlink($thumb_path);
        }
    }
    
    // Delete from database
    $stmt = $pdo->prepare("DELETE FROM videos WHERE id = ?");
    $stmt->execute([$video_id]);
    
    // Log activity
    logAdminActivity($_SESSION['admin_user_id'], 'video_delete', 'Deleted video ID: ' . $video_id);
    
    echo json_encode(['success' => true, 'message' => 'Video deleted successfully']);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>