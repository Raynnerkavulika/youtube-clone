<?php
require_once 'config.php';

// Helper function to safely get PDO connection
function getDB() {
    global $pdo;
    return $pdo;
}

// =============================================
// USER FUNCTIONS
// =============================================

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function getUserById($id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function getUserByUsername($username) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
    $stmt->execute([$username, $username]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function createUser($username, $email, $password, $channel_name = null) {
    global $pdo;
    $password_hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("
        INSERT INTO users (username, email, password_hash, channel_name) 
        VALUES (?, ?, ?, ?)
    ");
    return $stmt->execute([$username, $email, $password_hash, $channel_name ?? $username]);
}

function updateUser($user_id, $data) {
    global $pdo;
    $fields = [];
    $values = [];
    
    foreach ($data as $key => $value) {
        if ($key !== 'id' && $key !== 'password_hash') {
            $fields[] = "$key = ?";
            $values[] = $value;
        }
    }
    
    if (isset($data['password_hash'])) {
        $fields[] = "password_hash = ?";
        $values[] = $data['password_hash'];
    }
    
    $values[] = $user_id;
    $sql = "UPDATE users SET " . implode(', ', $fields) . " WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute($values);
}

function updateUserAvatar($user_id, $avatar_filename) {
    global $pdo;
    $stmt = $pdo->prepare("UPDATE users SET avatar = ? WHERE id = ?");
    return $stmt->execute([$avatar_filename, $user_id]);
}

function verifyUserLogin($username, $password) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
    $stmt->execute([$username, $username]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($user && password_verify($password, $user['password_hash'])) {
        // Update last login
        $stmt = $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
        $stmt->execute([$user['id']]);
        return $user;
    }
    return false;
}

// =============================================
// VIDEO FUNCTIONS
// =============================================

function getVideos($limit = 12, $offset = 0) {
    global $pdo;
    
    // Cast to int and use direct values in query for LIMIT/OFFSET
    $limit = (int)$limit;
    $offset = (int)$offset;
    
    $sql = "
        SELECT v.*, u.username, u.channel_name, u.avatar
        FROM videos v 
        JOIN users u ON v.user_id = u.id 
        WHERE v.status = 'published'
        ORDER BY v.created_at DESC 
        LIMIT {$limit} OFFSET {$offset}
    ";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getTrendingVideos($limit = 12) {
    global $pdo;
    $limit = (int)$limit;
    
    $sql = "
        SELECT v.*, u.username, u.channel_name, u.avatar,
            (v.views * 0.7 + v.likes * 0.3) AS trending_score
        FROM videos v
        JOIN users u ON v.user_id = u.id
        WHERE v.status = 'published' 
        AND v.privacy = 'public'
        AND v.created_at > DATE_SUB(NOW(), INTERVAL 30 DAY)
        ORDER BY trending_score DESC
        LIMIT {$limit}
    ";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getChannelVideos($channel_id, $limit = 12, $offset = 0) {
    global $pdo;
    $limit = (int)$limit;
    $offset = (int)$offset;
    
    $sql = "
        SELECT v.*, u.username, u.channel_name, u.avatar
        FROM videos v 
        JOIN users u ON v.user_id = u.id 
        WHERE v.user_id = ? AND v.status = 'published'
        ORDER BY v.created_at DESC 
        LIMIT {$limit} OFFSET {$offset}
    ";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$channel_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getVideoById($id) {
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT v.*, u.username, u.channel_name, u.channel_description, u.avatar, u.total_subscribers
        FROM videos v 
        JOIN users u ON v.user_id = u.id 
        WHERE v.id = ?
    ");
    $stmt->execute([$id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function getRelatedVideos($video_id, $category, $limit = 10) {
    global $pdo;
    $limit = (int)$limit;
    
    if ($category) {
        $sql = "
            SELECT v.*, u.username, u.channel_name, u.avatar
            FROM videos v 
            JOIN users u ON v.user_id = u.id 
            WHERE v.id != ? 
            AND v.category = ?
            AND v.status = 'published'
            ORDER BY v.views DESC 
            LIMIT {$limit}
        ";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$video_id, $category]);
    } else {
        $sql = "
            SELECT v.*, u.username, u.channel_name, u.avatar
            FROM videos v 
            JOIN users u ON v.user_id = u.id 
            WHERE v.id != ? 
            AND v.status = 'published'
            ORDER BY v.views DESC 
            LIMIT {$limit}
        ";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$video_id]);
    }
    
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function incrementVideoViews($video_id, $user_id = null) {
    global $pdo;
    
    // Validate user_id exists if provided
    if ($user_id !== null) {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        if ($stmt->rowCount() == 0) {
            $user_id = null; // Set to null if user doesn't exist
        }
    }
    
    // Check if already viewed (optional)
    $ip = $_SERVER['REMOTE_ADDR'];
    $stmt = $pdo->prepare("
        SELECT id FROM video_views 
        WHERE video_id = ? AND (user_id = ? OR viewer_ip = ?) 
        AND viewed_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)
    ");
    $stmt->execute([$video_id, $user_id, $ip]);
    
    if ($stmt->rowCount() == 0) {
        // Record view - only insert user_id if it exists
        if ($user_id !== null) {
            $stmt = $pdo->prepare("
                INSERT INTO video_views (video_id, user_id, viewer_ip, viewer_user_agent) 
                VALUES (?, ?, ?, ?)
            ");
            $stmt->execute([$video_id, $user_id, $ip, $_SERVER['HTTP_USER_AGENT'] ?? null]);
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO video_views (video_id, viewer_ip, viewer_user_agent) 
                VALUES (?, ?, ?)
            ");
            $stmt->execute([$video_id, $ip, $_SERVER['HTTP_USER_AGENT'] ?? null]);
        }
        
        // Update video views count
        $stmt = $pdo->prepare("UPDATE videos SET views = views + 1 WHERE id = ?");
        $stmt->execute([$video_id]);
        
        // Update user total views (only if user exists)
        if ($user_id !== null) {
            $stmt = $pdo->prepare("
                UPDATE users u
                SET u.total_views = (
                    SELECT COALESCE(SUM(views), 0) FROM videos WHERE user_id = u.id
                )
                WHERE u.id = ?
            ");
            $stmt->execute([$user_id]);
        }
        
        return true;
    }
    return false;
}

function searchVideos($query, $limit = 20, $offset = 0) {
    global $pdo;
    $limit = (int)$limit;
    $offset = (int)$offset;
    $search_term = '%' . $query . '%';
    
    $sql = "
        SELECT v.*, u.username, u.channel_name, u.avatar
        FROM videos v 
        JOIN users u ON v.user_id = u.id 
        WHERE v.status = 'published' 
        AND (v.title LIKE ? OR v.description LIKE ? OR u.channel_name LIKE ?)
        ORDER BY v.views DESC 
        LIMIT {$limit} OFFSET {$offset}
    ";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$search_term, $search_term, $search_term]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getVideoCount() {
    global $pdo;
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM videos WHERE status = 'published'");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result['count'] ?? 0;
}

function getUserVideoCount($user_id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM videos WHERE user_id = ? AND status = 'published'");
    $stmt->execute([$user_id]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result['count'] ?? 0;
}

function updateVideoStatus($video_id, $status) {
    global $pdo;
    $stmt = $pdo->prepare("UPDATE videos SET status = ? WHERE id = ?");
    return $stmt->execute([$status, $video_id]);
}

function deleteVideo($video_id, $user_id) {
    global $pdo;
    // Check if user owns the video
    $stmt = $pdo->prepare("SELECT video_url FROM videos WHERE id = ? AND user_id = ?");
    $stmt->execute([$video_id, $user_id]);
    $video = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$video) {
        return false;
    }
    
    // Delete the video file
    if ($video['video_url']) {
        $file_path = UPLOAD_DIR . $video['video_url'];
        if (file_exists($file_path)) {
            unlink($file_path);
        }
    }
    
    // Delete from database
    $stmt = $pdo->prepare("DELETE FROM videos WHERE id = ? AND user_id = ?");
    return $stmt->execute([$video_id, $user_id]);
}

// =============================================
// SUBSCRIPTION FUNCTIONS
// =============================================

function isSubscribed($channel_id, $subscriber_id) {
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT id FROM subscribers 
        WHERE channel_id = ? AND subscriber_id = ?
    ");
    $stmt->execute([$channel_id, $subscriber_id]);
    return $stmt->rowCount() > 0;
}

function toggleSubscription($channel_id, $subscriber_id) {
    global $pdo;
    
    if (isSubscribed($channel_id, $subscriber_id)) {
        $stmt = $pdo->prepare("
            DELETE FROM subscribers 
            WHERE channel_id = ? AND subscriber_id = ?
        ");
        $stmt->execute([$channel_id, $subscriber_id]);
        $action = 'unsubscribed';
    } else {
        $stmt = $pdo->prepare("
            INSERT INTO subscribers (channel_id, subscriber_id) 
            VALUES (?, ?)
        ");
        $stmt->execute([$channel_id, $subscriber_id]);
        $action = 'subscribed';
        
        // Create notification for new subscriber
        createNotification(
            $channel_id,
            $subscriber_id,
            'new_subscriber',
            'New subscriber: ' . getUserById($subscriber_id)['username'] . ' subscribed to your channel!',
            'channel.php?id=' . $subscriber_id
        );
    }
    
    // Update subscriber count
    $stmt = $pdo->prepare("
        UPDATE users 
        SET total_subscribers = (
            SELECT COUNT(*) FROM subscribers WHERE channel_id = ?
        ) 
        WHERE id = ?
    ");
    $stmt->execute([$channel_id, $channel_id]);
    
    return $action;
}

function getSubscriberCount($channel_id) {
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as count FROM subscribers WHERE channel_id = ?
    ");
    $stmt->execute([$channel_id]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result['count'] ?? 0;
}

function getChannelSubscribers($channel_id, $limit = 20, $offset = 0) {
    global $pdo;
    $limit = (int)$limit;
    $offset = (int)$offset;
    
    $sql = "
        SELECT u.* 
        FROM subscribers s
        JOIN users u ON s.subscriber_id = u.id
        WHERE s.channel_id = ?
        ORDER BY s.created_at DESC
        LIMIT {$limit} OFFSET {$offset}
    ";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$channel_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getUserSubscriptions($user_id, $limit = 20, $offset = 0) {
    global $pdo;
    $limit = (int)$limit;
    $offset = (int)$offset;
    
    $sql = "
        SELECT u.* 
        FROM subscribers s
        JOIN users u ON s.channel_id = u.id
        WHERE s.subscriber_id = ?
        ORDER BY s.created_at DESC
        LIMIT {$limit} OFFSET {$offset}
    ";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$user_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// =============================================
// PAYMENT FUNCTIONS
// =============================================

function checkEligibility($user_id) {
    global $pdo;
    
    $user = getUserById($user_id);
    if (!$user) return false;
    
    $stmt = $pdo->prepare("
        SELECT COALESCE(SUM(views), 0) as total_views 
        FROM videos WHERE user_id = ? AND status = 'published'
    ");
    $stmt->execute([$user_id]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $total_views = $result['total_views'] ?? 0;
    $total_subscribers = $user['total_subscribers'] ?? 0;
    
    $views_threshold = VIEWS_THRESHOLD;
    $subscribers_threshold = SUBSCRIBERS_THRESHOLD;
    
    return ($total_views >= $views_threshold && 
            $total_subscribers >= $subscribers_threshold);
}

function calculateEarnings($user_id) {
    global $pdo;
    
    $stmt = $pdo->prepare("
        SELECT COALESCE(SUM(views), 0) as total_views 
        FROM videos WHERE user_id = ? AND status = 'published'
    ");
    $stmt->execute([$user_id]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $total_views = $result['total_views'] ?? 0;
    $payout_rate = PAYOUT_RATE;
    return $total_views * $payout_rate;
}

function requestPayout($user_id) {
    global $pdo;
    
    $earnings = calculateEarnings($user_id);
    $min_payout = MIN_PAYOUT;
    
    if ($earnings < $min_payout) {
        return false;
    }
    
    $stmt = $pdo->prepare("
        INSERT INTO payments (user_id, amount, payment_method, status) 
        VALUES (?, ?, 'paypal', 'pending')
    ");
    $stmt->execute([$user_id, $earnings]);
    
    // Create notification
    createNotification(
        $user_id,
        null,
        'payment_received',
        'Payout request of $' . number_format($earnings, 2) . ' has been submitted for processing.',
        'payments.php'
    );
    
    return $pdo->lastInsertId();
}

function getPaymentHistory($user_id, $limit = 20, $offset = 0) {
    global $pdo;
    $limit = (int)$limit;
    $offset = (int)$offset;
    
    $sql = "
        SELECT * FROM payments 
        WHERE user_id = ?
        ORDER BY payment_date DESC
        LIMIT {$limit} OFFSET {$offset}
    ";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$user_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getTotalEarnings($user_id) {
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT COALESCE(SUM(amount), 0) as total 
        FROM payments 
        WHERE user_id = ? AND status = 'completed'
    ");
    $stmt->execute([$user_id]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result['total'] ?? 0;
}

// =============================================
// VIDEO UPLOAD FUNCTION
// =============================================

function uploadVideo($file, $user_id, $title, $description, $category = null, $tags = null) {
    global $pdo;
    
    // Validate file
    $allowed_types = ['video/mp4', 'video/webm', 'video/ogg', 'video/quicktime'];
    if (!in_array($file['type'], $allowed_types)) {
        return ['error' => 'Invalid file type. Allowed: MP4, WebM, OGG'];
    }
    
    if ($file['size'] > MAX_FILE_SIZE) {
        return ['error' => 'File too large. Max size: ' . (MAX_FILE_SIZE / 1024 / 1024) . 'MB'];
    }
    
    // Generate unique filename
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid() . '_' . time() . '.' . $extension;
    $upload_path = UPLOAD_DIR . $filename;
    
    // Create directory if it doesn't exist
    if (!file_exists(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0777, true);
    }
    
    // Move uploaded file
    if (move_uploaded_file($file['tmp_name'], $upload_path)) {
        // Get video duration (if FFmpeg is available)
        $duration = getVideoDuration($upload_path);
        
        // Insert into database
        $stmt = $pdo->prepare("
            INSERT INTO videos (user_id, title, description, video_url, category, tags, duration, status, published_at) 
            VALUES (?, ?, ?, ?, ?, ?, ?, 'published', NOW())
        ");
        $stmt->execute([$user_id, $title, $description, $filename, $category, $tags, $duration]);
        
        $video_id = $pdo->lastInsertId();
        
        // Update user total videos
        $stmt = $pdo->prepare("
            UPDATE users 
            SET total_videos = (
                SELECT COUNT(*) FROM videos WHERE user_id = ? AND status = 'published'
            ) 
            WHERE id = ?
        ");
        $stmt->execute([$user_id, $user_id]);
        
        // Create notification for subscribers
        $subscribers = getChannelSubscribers($user_id, 1000);
        foreach ($subscribers as $subscriber) {
            createNotification(
                $subscriber['id'],
                $user_id,
                'new_video',
                'New video uploaded: ' . $title,
                'video.php?id=' . $video_id
            );
        }
        
        return ['success' => true, 'video_id' => $video_id, 'filename' => $filename];
    }
    
    return ['error' => 'Upload failed. Please check directory permissions.'];
}

// =============================================
// COMMENT FUNCTIONS
// =============================================

function addComment($video_id, $user_id, $comment, $parent_id = null) {
    global $pdo;
    
    $stmt = $pdo->prepare("
        INSERT INTO comments (video_id, user_id, comment, parent_comment_id) 
        VALUES (?, ?, ?, ?)
    ");
    $stmt->execute([$video_id, $user_id, $comment, $parent_id]);
    
    $comment_id = $pdo->lastInsertId();
    
    // Get video owner for notification
    $video = getVideoById($video_id);
    if ($video && $video['user_id'] != $user_id) {
        createNotification(
            $video['user_id'],
            $user_id,
            'comment',
            'New comment on your video: ' . $video['title'],
            'video.php?id=' . $video_id . '#comment-' . $comment_id
        );
    }
    
    return $comment_id;
}

function getVideoComments($video_id, $limit = 50, $offset = 0) {
    global $pdo;
    $limit = (int)$limit;
    $offset = (int)$offset;
    
    $sql = "
        SELECT c.*, u.username, u.avatar, u.channel_name
        FROM comments c
        JOIN users u ON c.user_id = u.id
        WHERE c.video_id = ? AND c.parent_comment_id IS NULL
        ORDER BY c.is_pinned DESC, c.likes DESC, c.created_at DESC
        LIMIT {$limit} OFFSET {$offset}
    ";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$video_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getCommentReplies($comment_id, $limit = 20) {
    global $pdo;
    $limit = (int)$limit;
    
    $sql = "
        SELECT c.*, u.username, u.avatar, u.channel_name
        FROM comments c
        JOIN users u ON c.user_id = u.id
        WHERE c.parent_comment_id = ?
        ORDER BY c.created_at ASC
        LIMIT {$limit}
    ";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$comment_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function deleteComment($comment_id, $user_id) {
    global $pdo;
    // Check if user owns the comment or is admin
    $stmt = $pdo->prepare("SELECT user_id FROM comments WHERE id = ?");
    $stmt->execute([$comment_id]);
    $comment = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$comment) return false;
    
    if ($comment['user_id'] != $user_id) {
        // Check if user is admin
        $user = getUserById($user_id);
        if (!$user || $user['role'] !== 'admin') {
            return false;
        }
    }
    
    $stmt = $pdo->prepare("DELETE FROM comments WHERE id = ?");
    return $stmt->execute([$comment_id]);
}

// =============================================
// LIKE FUNCTIONS
// =============================================

function toggleLike($video_id, $user_id, $type = 'like') {
    global $pdo;
    
    // Check if already liked/disliked
    $stmt = $pdo->prepare("
        SELECT id, type FROM video_likes 
        WHERE video_id = ? AND user_id = ?
    ");
    $stmt->execute([$video_id, $user_id]);
    $existing = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($existing) {
        if ($existing['type'] === $type) {
            // Remove like/dislike
            $stmt = $pdo->prepare("DELETE FROM video_likes WHERE id = ?");
            $stmt->execute([$existing['id']]);
            return ['action' => 'removed', 'type' => $type];
        } else {
            // Change from like to dislike or vice versa
            $stmt = $pdo->prepare("UPDATE video_likes SET type = ? WHERE id = ?");
            $stmt->execute([$type, $existing['id']]);
            return ['action' => 'changed', 'type' => $type];
        }
    } else {
        // Add new like/dislike
        $stmt = $pdo->prepare("INSERT INTO video_likes (video_id, user_id, type) VALUES (?, ?, ?)");
        $stmt->execute([$video_id, $user_id, $type]);
        
        // Create notification if like
        if ($type === 'like') {
            $video = getVideoById($video_id);
            if ($video && $video['user_id'] != $user_id) {
                createNotification(
                    $video['user_id'],
                    $user_id,
                    'like_video',
                    'Someone liked your video: ' . $video['title'],
                    'video.php?id=' . $video_id
                );
            }
        }
        
        return ['action' => 'added', 'type' => $type];
    }
}

function getLikeStatus($video_id, $user_id) {
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT type FROM video_likes 
        WHERE video_id = ? AND user_id = ?
    ");
    $stmt->execute([$video_id, $user_id]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result['type'] ?? null;
}

function getVideoLikesCount($video_id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT likes FROM videos WHERE id = ?");
    $stmt->execute([$video_id]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result['likes'] ?? 0;
}

function getVideoDislikesCount($video_id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT dislikes FROM videos WHERE id = ?");
    $stmt->execute([$video_id]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result['dislikes'] ?? 0;
}

// =============================================
// NOTIFICATION FUNCTIONS
// =============================================

function createNotification($user_id, $from_user_id, $type, $message, $link = null) {
    global $pdo;
    $stmt = $pdo->prepare("
        INSERT INTO notifications (user_id, from_user_id, notification_type, message, link) 
        VALUES (?, ?, ?, ?, ?)
    ");
    return $stmt->execute([$user_id, $from_user_id, $type, $message, $link]);
}

function getNotifications($user_id, $limit = 20, $offset = 0) {
    global $pdo;
    $limit = (int)$limit;
    $offset = (int)$offset;
    
    $sql = "
        SELECT n.*, u.username, u.avatar
        FROM notifications n
        LEFT JOIN users u ON n.from_user_id = u.id
        WHERE n.user_id = ?
        ORDER BY n.created_at DESC
        LIMIT {$limit} OFFSET {$offset}
    ";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$user_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function markNotificationRead($notification_id, $user_id) {
    global $pdo;
    $stmt = $pdo->prepare("
        UPDATE notifications 
        SET is_read = TRUE, read_at = NOW() 
        WHERE id = ? AND user_id = ?
    ");
    return $stmt->execute([$notification_id, $user_id]);
}

function markAllNotificationsRead($user_id) {
    global $pdo;
    $stmt = $pdo->prepare("
        UPDATE notifications 
        SET is_read = TRUE, read_at = NOW() 
        WHERE user_id = ? AND is_read = FALSE
    ");
    return $stmt->execute([$user_id]);
}

function getUnreadNotificationCount($user_id) {
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as count FROM notifications 
        WHERE user_id = ? AND is_read = FALSE
    ");
    $stmt->execute([$user_id]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result['count'] ?? 0;
}

// =============================================
// HELPER FUNCTIONS
// =============================================

function time_ago($timestamp) {
    if (empty($timestamp)) return "Just Now";
    
    $time_ago = strtotime($timestamp);
    $current_time = time();
    $time_difference = $current_time - $time_ago;
    $seconds = $time_difference;
    
    $minutes = round($seconds / 60);
    $hours = round($seconds / 3600);
    $days = round($seconds / 86400);
    $weeks = round($seconds / 604800);
    $months = round($seconds / 2629440);
    $years = round($seconds / 31553280);
    
    if ($seconds <= 60) {
        return "Just Now";
    } else if ($minutes <= 60) {
        return ($minutes == 1) ? "1 minute ago" : "$minutes minutes ago";
    } else if ($hours <= 24) {
        return ($hours == 1) ? "1 hour ago" : "$hours hours ago";
    } else if ($days <= 7) {
        return ($days == 1) ? "1 day ago" : "$days days ago";
    } else if ($weeks <= 4.3) {
        return ($weeks == 1) ? "1 week ago" : "$weeks weeks ago";
    } else if ($months <= 12) {
        return ($months == 1) ? "1 month ago" : "$months months ago";
    } else {
        return ($years == 1) ? "1 year ago" : "$years years ago";
    }
}

function formatViews($views) {
    if ($views >= 1000000000) {
        return number_format($views / 1000000000, 1) . 'B';
    } elseif ($views >= 1000000) {
        return number_format($views / 1000000, 1) . 'M';
    } elseif ($views >= 1000) {
        return number_format($views / 1000, 1) . 'K';
    } else {
        return number_format($views);
    }
}

function sanitizeInput($input) {
    return htmlspecialchars(strip_tags(trim($input)), ENT_QUOTES, 'UTF-8');
}

function generateRandomString($length = 32) {
    return bin2hex(random_bytes($length / 2));
}

function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

function getVideoDuration($video_path) {
    // Check if FFmpeg is available
    $ffmpeg_path = 'ffmpeg'; // or full path to ffmpeg
    
    if (function_exists('exec')) {
        $command = $ffmpeg_path . ' -i ' . escapeshellarg($video_path) . ' 2>&1';
        exec($command, $output, $return_code);
        
        foreach ($output as $line) {
            if (strpos($line, 'Duration:') !== false) {
                preg_match('/Duration: (\d{2}):(\d{2}):(\d{2})\.\d+/', $line, $matches);
                if (count($matches) >= 4) {
                    $hours = (int)$matches[1];
                    $minutes = (int)$matches[2];
                    $seconds = (int)$matches[3];
                    
                    if ($hours > 0) {
                        return sprintf('%d:%02d:%02d', $hours, $minutes, $seconds);
                    } else {
                        return sprintf('%d:%02d', $minutes, $seconds);
                    }
                }
            }
        }
    }
    
    return '00:00';
}

function createThumbnail($video_path, $thumbnail_path) {
    // Check if FFmpeg is available
    $ffmpeg_path = 'ffmpeg'; // or full path to ffmpeg
    
    if (function_exists('exec')) {
        // Generate thumbnail at 10 seconds mark
        $command = $ffmpeg_path . ' -ss 00:00:10 -i ' . escapeshellarg($video_path) . 
                   ' -vf "scale=1280:720" -vframes 1 -f image2 ' . escapeshellarg($thumbnail_path);
        exec($command, $output, $return_code);
        
        if ($return_code === 0 && file_exists($thumbnail_path)) {
            return true;
        }
    }
    
    // If FFmpeg failed, create a placeholder thumbnail
    $placeholder_path = dirname($thumbnail_path) . '/placeholder.jpg';
    if (file_exists($placeholder_path)) {
        copy($placeholder_path, $thumbnail_path);
        return true;
    }
    
    return false;
}

function generateVideoThumbnails($video_id, $video_path) {
    $thumbnails = [];
    $thumbnail_dir = THUMBNAIL_DIR . $video_id . '/';
    
    // Create directory
    if (!file_exists($thumbnail_dir)) {
        mkdir($thumbnail_dir, 0777, true);
    }
    
    // Generate multiple thumbnails at different timestamps
    $timestamps = [5, 15, 30, 60];
    $sizes = [
        'small' => [320, 180],
        'medium' => [640, 360],
        'large' => [1280, 720]
    ];
    
    foreach ($timestamps as $timestamp) {
        foreach ($sizes as $size_name => $dimensions) {
            $filename = $size_name . '_' . $timestamp . '.jpg';
            $path = $thumbnail_dir . $filename;
            
            $command = 'ffmpeg -ss 00:00:' . str_pad($timestamp, 2, '0', STR_PAD_LEFT) . 
                       ' -i ' . escapeshellarg($video_path) . 
                       ' -vf "scale=' . $dimensions[0] . ':' . $dimensions[1] . '" -vframes 1 -f image2 ' . 
                       escapeshellarg($path);
            exec($command);
            
            if (file_exists($path)) {
                $thumbnails[$size_name . '_' . $timestamp] = $path;
            }
        }
    }
    
    return $thumbnails;
}

// =============================================
// CATEGORY FUNCTIONS
// =============================================

function getAllCategories() {
    global $pdo;
    $stmt = $pdo->query("SELECT * FROM categories WHERE is_active = TRUE ORDER BY name");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getCategoryById($id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM categories WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function getCategoryBySlug($slug) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM categories WHERE slug = ?");
    $stmt->execute([$slug]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// =============================================
// TAG FUNCTIONS
// =============================================

function getOrCreateTag($tag_name) {
    global $pdo;
    $slug = strtolower(preg_replace('/[^a-zA-Z0-9-]/', '-', $tag_name));
    
    $stmt = $pdo->prepare("SELECT id FROM tags WHERE name = ? OR slug = ?");
    $stmt->execute([$tag_name, $slug]);
    $tag = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($tag) {
        return $tag['id'];
    }
    
    $stmt = $pdo->prepare("INSERT INTO tags (name, slug) VALUES (?, ?)");
    $stmt->execute([$tag_name, $slug]);
    return $pdo->lastInsertId();
}

function addTagsToVideo($video_id, $tags_string) {
    global $pdo;
    
    $tags = array_map('trim', explode(',', $tags_string));
    $tags = array_filter($tags);
    
    foreach ($tags as $tag_name) {
        $tag_id = getOrCreateTag($tag_name);
        if ($tag_id) {
            $stmt = $pdo->prepare("
                INSERT IGNORE INTO video_tags (video_id, tag_id) 
                VALUES (?, ?)
            ");
            $stmt->execute([$video_id, $tag_id]);
        }
    }
    
    return true;
}

function getVideoTags($video_id) {
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT t.* 
        FROM tags t
        JOIN video_tags vt ON t.id = vt.tag_id
        WHERE vt.video_id = ?
        ORDER BY t.usage_count DESC
    ");
    $stmt->execute([$video_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// =============================================
// PLAYLIST FUNCTIONS
// =============================================

function createPlaylist($user_id, $name, $description = null, $is_public = true) {
    global $pdo;
    $stmt = $pdo->prepare("
        INSERT INTO playlists (user_id, name, description, is_public) 
        VALUES (?, ?, ?, ?)
    ");
    $stmt->execute([$user_id, $name, $description, $is_public]);
    return $pdo->lastInsertId();
}

function addVideoToPlaylist($playlist_id, $video_id) {
    global $pdo;
    // Get current max position
    $stmt = $pdo->prepare("SELECT MAX(position) as max_pos FROM playlists_videos WHERE playlist_id = ?");
    $stmt->execute([$playlist_id]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $position = ($result['max_pos'] ?? -1) + 1;
    
    $stmt = $pdo->prepare("
        INSERT IGNORE INTO playlists_videos (playlist_id, video_id, position) 
        VALUES (?, ?, ?)
    ");
    return $stmt->execute([$playlist_id, $video_id, $position]);
}

function getPlaylistVideos($playlist_id) {
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT v.*, u.username, u.channel_name
        FROM playlists_videos pv
        JOIN videos v ON pv.video_id = v.id
        JOIN users u ON v.user_id = u.id
        WHERE pv.playlist_id = ?
        ORDER BY pv.position ASC
    ");
    $stmt->execute([$playlist_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// =============================================
// ANALYTICS FUNCTIONS
// =============================================

function getVideoAnalytics($video_id) {
    global $pdo;
    
    // Get views by day for last 30 days
    $stmt = $pdo->prepare("
        SELECT DATE(viewed_at) as date, COUNT(*) as views
        FROM video_views
        WHERE video_id = ? AND viewed_at > DATE_SUB(NOW(), INTERVAL 30 DAY)
        GROUP BY DATE(viewed_at)
        ORDER BY date
    ");
    $stmt->execute([$video_id]);
    $views_by_day = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get total views
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM video_views WHERE video_id = ?");
    $stmt->execute([$video_id]);
    $total_views = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Get unique viewers
    $stmt = $pdo->prepare("
        SELECT COUNT(DISTINCT viewer_ip) as unique_viewers 
        FROM video_views 
        WHERE video_id = ?
    ");
    $stmt->execute([$video_id]);
    $unique_viewers = $stmt->fetch(PDO::FETCH_ASSOC);
    
    return [
        'views_by_day' => $views_by_day,
        'total_views' => $total_views['total'] ?? 0,
        'unique_viewers' => $unique_viewers['unique_viewers'] ?? 0
    ];
}

function getChannelAnalytics($channel_id) {
    global $pdo;
    
    // Get subscriber growth
    $stmt = $pdo->prepare("
        SELECT DATE(created_at) as date, COUNT(*) as new_subscribers
        FROM subscribers
        WHERE channel_id = ? AND created_at > DATE_SUB(NOW(), INTERVAL 30 DAY)
        GROUP BY DATE(created_at)
        ORDER BY date
    ");
    $stmt->execute([$channel_id]);
    $subscriber_growth = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get video views for channel
    $stmt = $pdo->prepare("
        SELECT SUM(views) as total_views 
        FROM videos 
        WHERE user_id = ? AND status = 'published'
    ");
    $stmt->execute([$channel_id]);
    $total_views = $stmt->fetch(PDO::FETCH_ASSOC);
    
    return [
        'subscriber_growth' => $subscriber_growth,
        'total_views' => $total_views['total_views'] ?? 0
    ];
}

// =============================================
// SESSION FUNCTIONS
// =============================================

function createSession($user_id, $session_token, $expires_at = null) {
    global $pdo;
    if (!$expires_at) {
        $expires_at = date('Y-m-d H:i:s', strtotime('+7 days'));
    }
    
    $stmt = $pdo->prepare("
        INSERT INTO sessions (user_id, session_token, expires_at) 
        VALUES (?, ?, ?)
    ");
    return $stmt->execute([$user_id, $session_token, $expires_at]);
}

function validateSession($session_token) {
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT * FROM sessions 
        WHERE session_token = ? AND is_active = TRUE 
        AND expires_at > NOW()
    ");
    $stmt->execute([$session_token]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function invalidateSession($session_token) {
    global $pdo;
    $stmt = $pdo->prepare("UPDATE sessions SET is_active = FALSE WHERE session_token = ?");
    return $stmt->execute([$session_token]);
}

function invalidateAllUserSessions($user_id) {
    global $pdo;
    $stmt = $pdo->prepare("UPDATE sessions SET is_active = FALSE WHERE user_id = ?");
    return $stmt->execute([$user_id]);
}

// =============================================
// REPORT FUNCTIONS (FIXED)
// =============================================

function reportContent($reporter_id, $reason, $details = null, $video_id = null, $comment_id = null, $user_id = null) {
    global $pdo;
    $stmt = $pdo->prepare("
        INSERT INTO reported_content (reporter_user_id, video_id, comment_id, user_id, reason, details) 
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    return $stmt->execute([$reporter_id, $video_id, $comment_id, $user_id, $reason, $details]);
}

function getReportedContent($limit = 50, $offset = 0) {
    global $pdo;
    $limit = (int)$limit;
    $offset = (int)$offset;
    
    $sql = "
        SELECT r.*, 
               ru.username as reporter_name,
               u.username as reported_user_name,
               v.title as video_title,
               c.comment as comment_text
        FROM reported_content r
        LEFT JOIN users ru ON r.reporter_user_id = ru.id
        LEFT JOIN users u ON r.user_id = u.id
        LEFT JOIN videos v ON r.video_id = v.id
        LEFT JOIN comments c ON r.comment_id = c.id
        WHERE r.status = 'pending'
        ORDER BY r.created_at ASC
        LIMIT {$limit} OFFSET {$offset}
    ";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function updateReportStatus($report_id, $status, $reviewed_by = null) {
    global $pdo;
    $stmt = $pdo->prepare("
        UPDATE reported_content 
        SET status = ?, reviewed_by = ?, reviewed_at = NOW() 
        WHERE id = ?
    ");
    return $stmt->execute([$status, $reviewed_by, $report_id]);
}

// =============================================
// EXCEPTION HANDLING
// =============================================

function handleError($message, $type = 'error') {
    $error_messages = [
        'error' => '<div class="alert alert-danger">' . $message . '</div>',
        'success' => '<div class="alert alert-success">' . $message . '</div>',
        'warning' => '<div class="alert alert-warning">' . $message . '</div>',
        'info' => '<div class="alert alert-info">' . $message . '</div>'
    ];
    
    return $error_messages[$type] ?? $error_messages['error'];
}

// =============================================
// END OF FUNCTIONS
// =============================================
?>