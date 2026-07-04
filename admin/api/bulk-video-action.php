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
$ids = $data['ids'] ?? [];
$action = $data['action'] ?? '';

if (empty($ids)) {
    echo json_encode(['success' => false, 'message' => 'No videos selected']);
    exit;
}

if (empty($action)) {
    echo json_encode(['success' => false, 'message' => 'No action selected']);
    exit;
}

// Sanitize IDs
$ids = array_map('intval', $ids);
$placeholders = implode(',', array_fill(0, count($ids), '?'));

try {
    switch ($action) {
        case 'publish':
            $stmt = $pdo->prepare("UPDATE videos SET status = 'published' WHERE id IN ($placeholders)");
            $stmt->execute($ids);
            $message = count($ids) . ' videos published successfully';
            break;
        case 'draft':
            $stmt = $pdo->prepare("UPDATE videos SET status = 'draft' WHERE id IN ($placeholders)");
            $stmt->execute($ids);
            $message = count($ids) . ' videos moved to draft';
            break;
        case 'private':
            $stmt = $pdo->prepare("UPDATE videos SET status = 'private' WHERE id IN ($placeholders)");
            $stmt->execute($ids);
            $message = count($ids) . ' videos made private';
            break;
        case 'unlisted':
            $stmt = $pdo->prepare("UPDATE videos SET status = 'unlisted' WHERE id IN ($placeholders)");
            $stmt->execute($ids);
            $message = count($ids) . ' videos made unlisted';
            break;
        case 'block':
            $stmt = $pdo->prepare("UPDATE videos SET status = 'blocked' WHERE id IN ($placeholders)");
            $stmt->execute($ids);
            $message = count($ids) . ' videos blocked successfully';
            break;
        case 'delete':
            // Get video files first
            $stmt = $pdo->prepare("SELECT id, video_url, thumbnail_url FROM videos WHERE id IN ($placeholders)");
            $stmt->execute($ids);
            $videos = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            foreach ($videos as $video) {
                if (!empty($video['video_url'])) {
                    $video_path = '../../' . UPLOAD_DIR . $video['video_url'];
                    if (file_exists($video_path)) {
                        unlink($video_path);
                    }
                }
                if (!empty($video['thumbnail_url'])) {
                    $thumb_path = '../../' . THUMBNAIL_DIR . $video['thumbnail_url'];
                    if (file_exists($thumb_path)) {
                        unlink($thumb_path);
                    }
                }
            }
            
            $stmt = $pdo->prepare("DELETE FROM videos WHERE id IN ($placeholders)");
            $stmt->execute($ids);
            $message = count($ids) . ' videos deleted successfully';
            break;
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
            exit;
    }
    
    // Log activity
    logAdminActivity($_SESSION['admin_user_id'], 'video_bulk_action', 'Bulk action: ' . $action . ' on ' . count($ids) . ' videos');
    
    echo json_encode(['success' => true, 'message' => $message]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>