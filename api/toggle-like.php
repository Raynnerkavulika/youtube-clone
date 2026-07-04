<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

session_start();

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['error' => 'Not logged in']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$video_id = $data['video_id'] ?? 0;
$type = $data['type'] ?? 'like';

if ($video_id <= 0) {
    echo json_encode(['error' => 'Invalid video ID']);
    exit;
}

$user_id = $_SESSION['user_id'];
$result = toggleLike($video_id, $user_id, $type);

// Get updated counts
global $pdo;
$stmt = $pdo->prepare("SELECT likes, dislikes FROM videos WHERE id = ?");
$stmt->execute([$video_id]);
$video = $stmt->fetch(PDO::FETCH_ASSOC);

$like_status = getLikeStatus($video_id, $user_id);

echo json_encode([
    'success' => true,
    'action' => $result['action'],
    'type' => $result['type'],
    'likes' => $video['likes'],
    'dislikes' => $video['dislikes'],
    'user_like' => $like_status
]);