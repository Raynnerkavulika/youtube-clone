<?php
// api/track-view.php – Full working version with error handling

error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/php_errors.log');

ob_start();

// Include config and functions using absolute paths
$config_path = dirname(__DIR__) . '/includes/config.php';
$functions_path = dirname(__DIR__) . '/includes/functions.php';

if (!file_exists($config_path) || !file_exists($functions_path)) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Config or functions file not found']);
    ob_end_clean();
    exit;
}

require_once $config_path;
require_once $functions_path;

header('Content-Type: application/json');

// Ensure database connection exists
if (!isset($pdo) || !($pdo instanceof PDO)) {
    // Fallback connection (adjust credentials if needed)
    $db_host = defined('DB_HOST') ? DB_HOST : 'localhost';
    $db_name = defined('DB_NAME') ? DB_NAME : 'raytube';
    $db_user = defined('DB_USER') ? DB_USER : 'root';
    $db_pass = defined('DB_PASS') ? DB_PASS : '';
    try {
        $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8mb4", $db_user, $db_pass);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'DB connection failed: ' . $e->getMessage()]);
        ob_end_clean();
        exit;
    }
}

try {
    session_start();

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['success' => false, 'error' => 'Method not allowed']);
        exit;
    }

    $input = json_decode(file_get_contents('php://input'), true);
    $video_id = (int)($input['video_id'] ?? 0);
    $watched = (int)($input['watched_seconds'] ?? 0);
    $duration = (int)($input['duration'] ?? 0);

    if ($video_id <= 0 || $duration <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Invalid video data']);
        exit;
    }

    // Check video exists
    $stmt = $pdo->prepare("SELECT id, duration FROM videos WHERE id = ?");
    $stmt->execute([$video_id]);
    $video = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$video) {
        http_response_code(404);
        echo json_encode(['success' => false, 'error' => 'Video not found']);
        exit;
    }

    $video_duration = (int)($video['duration'] ?? $duration);

    // Qualify: 30+ seconds or 50%+ of video
    if (!($watched >= 30 || $watched >= $video_duration * 0.5)) {
        echo json_encode(['success' => false, 'reason' => 'Watch time too short']);
        exit;
    }

    // Ensure table exists (if not already)
    $pdo->exec("CREATE TABLE IF NOT EXISTS video_views (
        id INT PRIMARY KEY AUTO_INCREMENT,
        video_id INT NOT NULL,
        user_id INT NULL,
        session_id VARCHAR(255) NOT NULL,
        ip_address VARCHAR(45) NOT NULL,
        user_agent TEXT,
        watched_duration INT NOT NULL,
        video_duration INT NOT NULL,
        is_valid TINYINT(1) DEFAULT 1,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_video_user (video_id, user_id),
        INDEX idx_video_session (video_id, session_id),
        INDEX idx_video_ip (video_id, ip_address),
        INDEX idx_created (created_at)
    )");

    // Anti-spam: one view per user/session per 24h
    $user_id = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
    $session_id = session_id();
    $ip = $_SERVER['REMOTE_ADDR'];
    $user_agent = $_SERVER['HTTP_USER_AGENT'];
    $time_limit = date('Y-m-d H:i:s', strtotime('-24 hours'));

    if ($user_id) {
        $stmt = $pdo->prepare("SELECT id FROM video_views 
                               WHERE video_id = ? AND user_id = ? 
                               AND created_at > ? LIMIT 1");
        $stmt->execute([$video_id, $user_id, $time_limit]);
    } else {
        $stmt = $pdo->prepare("SELECT id FROM video_views 
                               WHERE video_id = ? AND session_id = ? AND ip_address = ?
                               AND created_at > ? LIMIT 1");
        $stmt->execute([$video_id, $session_id, $ip, $time_limit]);
    }

    if ($stmt->rowCount() > 0) {
        echo json_encode(['success' => false, 'reason' => 'Already counted recently']);
        exit;
    }

    // Insert view record
    $stmt = $pdo->prepare("INSERT INTO video_views 
                           (video_id, user_id, session_id, ip_address, user_agent, 
                            watched_duration, video_duration, is_valid, created_at)
                           VALUES (?, ?, ?, ?, ?, ?, ?, 1, NOW())");
    $stmt->execute([
        $video_id,
        $user_id,
        $session_id,
        $ip,
        $user_agent,
        $watched,
        $video_duration
    ]);

    // Increment public view count
    $stmt = $pdo->prepare("UPDATE videos SET views = views + 1 WHERE id = ?");
    $stmt->execute([$video_id]);

    // Get new total
    $stmt = $pdo->prepare("SELECT views FROM videos WHERE id = ?");
    $stmt->execute([$video_id]);
    $new_views = (int)$stmt->fetchColumn();

    echo json_encode([
        'success' => true,
        'message' => 'View counted',
        'total_views' => $new_views
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
} catch (Error $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

ob_end_clean();