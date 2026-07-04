<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$video_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($video_id <= 0) { header('Location: index.php'); exit; }

$video = getVideoById($video_id);
if (!$video) { header('Location: index.php'); exit; }

$user_id = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;

// REMOVED: incrementVideoViews($video_id, $user_id);
// Views are now counted via AJAX after valid watch time.

$is_subscribed = false;
if ($user_id) {
    $is_subscribed = isSubscribed($video['user_id'], $user_id);
}

// Fetch video owner directly
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$video['user_id']]);
$owner = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$owner) {
    $owner = [
        'id' => $video['user_id'],
        'username' => 'Unknown User',
        'channel_name' => 'Unknown Channel',
        'avatar' => null,
        'total_subscribers' => 0,
        'channel_description' => ''
    ];
}

$related_videos = getRelatedVideos($video_id, $video['category'] ?? null, 10);
$like_status = null;
if ($user_id) {
    $like_status = getLikeStatus($video_id, $user_id);
}
$comments = getVideoComments($video_id, 50);

if (!function_exists('safeHtml')) {
    function safeHtml($string) {
        return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
    }
}

function formatNumber($num) {
    if ($num >= 1000000000) return number_format($num / 1000000000, 1) . 'B';
    if ($num >= 1000000) return number_format($num / 1000000, 1) . 'M';
    if ($num >= 1000) return number_format($num / 1000, 1) . 'K';
    return number_format($num);
}

$is_owner = ($user_id && $user_id == $video['user_id']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= safeHtml($video['title'] ?? 'Video') ?> - RayTube</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #00b894;
            --primary-dark: #00a67e;
            --primary-light: #00d2a0;
            --primary-gradient: linear-gradient(135deg, #00b894, #00a67e);
            --primary-shadow: rgba(0, 184, 148, 0.3);
        }

        .video-page-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 2rem;
        }

        .video-player-wrapper {
            display: grid;
            grid-template-columns: 1fr 380px;
            gap: 2rem;
        }

        .video-player-section {
            background: #000000;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
        }

        .video-player-section video {
            width: 100%;
            max-height: 70vh;
            display: block;
        }

        .video-details {
            padding: 1.5rem;
            background: #FFFFFF;
            border-radius: 0 0 16px 16px;
        }

        .video-title-large {
            font-size: 1.8rem;
            font-weight: 700;
            color: #0A0A0A;
            margin-bottom: 0.5rem;
            line-height: 1.3;
        }

        .video-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
            padding: 1rem 0;
            border-top: 1px solid #E5E5E5;
            border-bottom: 1px solid #E5E5E5;
        }

        .channel-section {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .channel-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: var(--primary-gradient);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 1.2rem;
            cursor: pointer;
            overflow: hidden;
            flex-shrink: 0;
            color: #FFFFFF;
            box-shadow: 0 4px 15px rgba(0, 184, 148, 0.2);
            transition: all 0.3s ease;
        }

        .channel-avatar:hover {
            transform: scale(1.05);
        }

        .channel-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .channel-info strong {
            cursor: pointer;
            color: #0A0A0A;
            font-size: 1rem;
            transition: color 0.3s ease;
        }

        .channel-info strong:hover {
            color: var(--primary);
        }

        .subscriber-count {
            color: #888888;
            font-size: 0.85rem;
        }

        .subscribe-btn {
            padding: 0.5rem 1.5rem;
            background: var(--primary-gradient);
            border: none;
            border-radius: 25px;
            color: #FFFFFF;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            white-space: nowrap;
            box-shadow: 0 4px 15px rgba(0, 184, 148, 0.2);
        }

        .subscribe-btn:hover {
            transform: scale(1.05);
            box-shadow: 0 8px 25px rgba(0, 184, 148, 0.3);
        }

        .subscribe-btn.subscribed {
            background: #2A2A2A;
            color: #CCCCCC;
            box-shadow: none;
        }

        .subscribe-btn.subscribed:hover {
            background: #3A3A3A;
            transform: scale(1.05);
        }

        .video-actions {
            display: flex;
            align-items: center;
            gap: 1.5rem;
            flex-wrap: wrap;
        }

        .like-section {
            display: flex;
            align-items: center;
            gap: 0.3rem;
        }

        .like-btn, .dislike-btn {
            display: flex;
            align-items: center;
            gap: 0.4rem;
            padding: 0.3rem 0.8rem;
            background: transparent;
            border: none;
            color: #606060;
            cursor: pointer;
            border-radius: 25px;
            transition: all 0.3s ease;
            font-size: 0.95rem;
            font-weight: 500;
        }

        .like-btn:hover, .dislike-btn:hover {
            background: #F0F0F0;
        }

        .like-btn.active, .dislike-btn.active {
            color: var(--primary);
        }

        .like-btn.active i, .dislike-btn.active i {
            color: var(--primary);
        }

        .btn-edit-video-action {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            padding: 0.3rem 1rem;
            background: var(--primary-gradient);
            color: #FFFFFF;
            border: none;
            border-radius: 25px;
            text-decoration: none;
            font-weight: 500;
            font-size: 0.9rem;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .btn-edit-video-action:hover {
            transform: scale(1.05);
            box-shadow: 0 4px 15px rgba(0, 184, 148, 0.3);
        }

        .btn-edit-video-action i {
            font-size: 0.9rem;
        }

        .video-stats-info {
            display: flex;
            align-items: center;
            gap: 1rem;
            color: #888888;
            font-size: 0.95rem;
        }

        .video-stats-info i {
            margin-right: 0.3rem;
            color: var(--primary);
        }

        .video-description {
            padding: 1rem;
            background: #F8FFFC;
            border-radius: 12px;
            margin: 1rem 0;
            border: 1px solid #E5E5E5;
            color: #0A0A0A;
            line-height: 1.8;
        }

        .video-tags {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            margin-top: 0.5rem;
        }

        .tag {
            color: var(--primary);
            font-size: 0.9rem;
            cursor: pointer;
            transition: all 0.3s ease;
            padding: 0.2rem 0.6rem;
            background: #E6F9F1;
            border-radius: 20px;
        }

        .tag:hover {
            background: var(--primary-gradient);
            color: #FFFFFF;
        }

        .video-sidebar {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .sidebar-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.5rem 0;
        }

        .sidebar-header h3 {
            font-size: 1.1rem;
            font-weight: 700;
            color: #0A0A0A;
        }

        .sidebar-header h3 i {
            color: var(--primary);
            margin-right: 0.5rem;
        }

        .sidebar-header a {
            color: var(--primary);
            text-decoration: none;
            font-size: 0.85rem;
            font-weight: 500;
        }

        .related-video {
            display: flex;
            gap: 0.8rem;
            padding: 0.8rem;
            cursor: pointer;
            transition: all 0.3s ease;
            border-radius: 12px;
            border: 1px solid transparent;
        }

        .related-video:hover {
            background: #F8FFFC;
            border-color: var(--primary-light);
            transform: translateX(5px);
        }

        .related-thumbnail {
            position: relative;
            width: 168px;
            height: 94px;
            flex-shrink: 0;
            background: #F1F1F1;
            border-radius: 8px;
            overflow: hidden;
        }

        .related-thumbnail img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .related-thumbnail .duration {
            position: absolute;
            bottom: 6px;
            right: 6px;
            background: rgba(0,0,0,0.85);
            padding: 0.1rem 0.4rem;
            border-radius: 4px;
            font-size: 0.7rem;
            color: #FFFFFF;
        }

        .related-info {
            flex: 1;
            min-width: 0;
        }

        .related-info h4 {
            font-size: 0.95rem;
            margin-bottom: 0.3rem;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            color: #0A0A0A;
            font-weight: 600;
        }

        .related-info p {
            color: #888888;
            font-size: 0.85rem;
            display: flex;
            align-items: center;
            gap: 0.3rem;
        }

        .related-info p i {
            font-size: 0.7rem;
            color: var(--primary);
        }

        .related-info span {
            color: #888888;
            font-size: 0.8rem;
        }

        .comments-section {
            max-width: 1400px;
            margin: 2rem auto 0;
            padding: 0 2rem;
        }

        .comments-section .comments-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .comments-section .comments-header h3 {
            font-size: 1.3rem;
            font-weight: 700;
            color: #0A0A0A;
        }

        .comments-section .comments-header h3 i {
            color: var(--primary);
            margin-right: 0.5rem;
        }

        .comments-section .comments-header .sort-btn {
            padding: 0.4rem 1rem;
            border: 1px solid #E5E5E5;
            border-radius: 20px;
            background: transparent;
            color: #606060;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .comments-section .comments-header .sort-btn:hover {
            border-color: var(--primary);
            color: var(--primary);
        }

        .comment-form {
            display: flex;
            gap: 1rem;
            margin: 1.5rem 0;
            padding: 1rem;
            background: #F8FFFC;
            border-radius: 12px;
            border: 1px solid #E5E5E5;
        }

        .comment-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--primary-gradient);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            flex-shrink: 0;
            overflow: hidden;
            color: #FFFFFF;
            box-shadow: 0 4px 10px rgba(0, 184, 148, 0.2);
        }

        .comment-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .comment-form form {
            flex: 1;
            display: flex;
            gap: 0.5rem;
        }

        .comment-form textarea {
            flex: 1;
            padding: 0.8rem;
            background: #FFFFFF;
            border: 2px solid #E5E5E5;
            border-radius: 10px;
            color: #0A0A0A;
            font-size: 0.95rem;
            resize: vertical;
            min-height: 60px;
            transition: all 0.3s ease;
            font-family: inherit;
        }

        .comment-form textarea:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(0, 184, 148, 0.1);
        }

        .comment-form .btn-submit {
            padding: 0.8rem 1.5rem;
            background: var(--primary-gradient);
            color: #FFFFFF;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
            white-space: nowrap;
        }

        .comment-form .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(0, 184, 148, 0.3);
        }

        .comment {
            display: flex;
            gap: 1rem;
            padding: 1rem 0;
            border-bottom: 1px solid #F0F0F0;
            animation: fadeIn 0.3s ease;
        }

        .comment:last-child {
            border-bottom: none;
        }

        .comment-content {
            flex: 1;
        }

        .comment-header {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 0.3rem;
        }

        .comment-header strong {
            font-size: 0.9rem;
            color: #0A0A0A;
        }

        .comment-header span {
            color: #888888;
            font-size: 0.8rem;
        }

        .comment-content p {
            color: #0A0A0A;
            line-height: 1.6;
        }

        .comment-actions {
            display: flex;
            gap: 1rem;
            margin-top: 0.5rem;
        }

        .comment-actions button {
            background: transparent;
            border: none;
            color: #888888;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 0.3rem;
            font-size: 0.85rem;
            transition: all 0.3s ease;
            padding: 0.2rem 0.5rem;
            border-radius: 20px;
        }

        .comment-actions button:hover {
            background: #F0F0F0;
            color: var(--primary);
        }

        .comment-actions button.liked {
            color: var(--primary);
        }

        .reply-form {
            margin-top: 0.5rem;
            padding-left: 3.5rem;
            display: none;
        }

        .reply-form.active {
            display: block;
            animation: fadeIn 0.3s ease;
        }

        .reply-form form {
            display: flex;
            gap: 0.5rem;
        }

        .reply-form textarea {
            flex: 1;
            padding: 0.6rem;
            border: 2px solid #E5E5E5;
            border-radius: 8px;
            font-size: 0.9rem;
            transition: all 0.3s ease;
            font-family: inherit;
            resize: vertical;
            min-height: 40px;
        }

        .reply-form textarea:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(0, 184, 148, 0.1);
        }

        .reply-form .btn-reply {
            padding: 0.6rem 1.2rem;
            background: var(--primary-gradient);
            color: #FFFFFF;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s ease;
            white-space: nowrap;
        }

        .reply-form .btn-reply:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(0, 184, 148, 0.3);
        }

        .reply-form .btn-cancel {
            padding: 0.6rem 1.2rem;
            background: #F1F1F1;
            color: #0A0A0A;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .reply-form .btn-cancel:hover {
            background: #E5E5E5;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .empty-comments {
            text-align: center;
            padding: 3rem 2rem;
            color: #888888;
            background: #F8FFFC;
            border-radius: 12px;
            border: 1px solid #E5E5E5;
        }

        .empty-comments i {
            font-size: 3rem;
            color: var(--primary);
            display: block;
            margin-bottom: 1rem;
        }

        @media (max-width: 1024px) {
            .video-player-wrapper {
                grid-template-columns: 1fr;
            }
            .video-sidebar {
                display: grid;
                grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
                gap: 1rem;
            }
            .sidebar-header {
                grid-column: 1 / -1;
            }
        }

        @media (max-width: 768px) {
            .video-page-container {
                padding: 1rem;
            }
            .video-title-large {
                font-size: 1.4rem;
            }
            .video-meta {
                flex-direction: column;
                align-items: stretch;
            }
            .video-actions {
                justify-content: space-between;
            }
            .video-stats-info {
                flex-wrap: wrap;
            }
            .video-sidebar {
                grid-template-columns: 1fr;
            }
            .comments-section {
                padding: 0 1rem;
            }
            .comment-form {
                flex-direction: column;
            }
            .comment-form form {
                flex-direction: column;
            }
            .related-thumbnail {
                width: 120px;
                height: 68px;
            }
            .comments-section .comments-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 0.5rem;
            }
        }

        @media (max-width: 480px) {
            .video-player-wrapper {
                grid-template-columns: 1fr;
            }
            .video-title-large {
                font-size: 1.2rem;
            }
            .channel-section {
                flex-wrap: wrap;
            }
            .subscribe-btn {
                width: 100%;
                text-align: center;
            }
            .video-actions {
                flex-wrap: wrap;
            }
            .related-video {
                flex-direction: column;
            }
            .related-thumbnail {
                width: 100%;
                height: 180px;
            }
            .reply-form form {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <?php include 'includes/navbar.php'; ?>

    <div class="video-page-container">
        <div class="video-player-wrapper">
            <div>
                <div class="video-player-section">
                    <video id="video-player" controls autoplay>
                        <source src="assets/uploads/videos/<?= safeHtml($video['video_url'] ?? '') ?>" type="video/mp4">
                        Your browser does not support the video tag.
                    </video>
                    
                    <div class="video-details">
                        <h1 class="video-title-large"><?= safeHtml($video['title'] ?? 'Untitled') ?></h1>
                        
                        <div class="video-meta">
                            <div class="channel-section">
                                <div class="channel-avatar" onclick="window.location.href='channel.php?id=<?= $video['user_id'] ?? 0 ?>'">
                                    <?php if (!empty($owner['avatar'])): ?>
                                        <img src="assets/uploads/avatars/<?= safeHtml($owner['avatar']) ?>" alt="Avatar">
                                    <?php else: ?>
                                        <?= strtoupper(substr($owner['channel_name'] ?? $owner['username'] ?? 'U', 0, 1)) ?>
                                    <?php endif; ?>
                                </div>
                                <div class="channel-info">
                                    <strong onclick="window.location.href='channel.php?id=<?= $video['user_id'] ?? 0 ?>'">
                                        <?= safeHtml($owner['channel_name'] ?? $owner['username'] ?? 'Unknown Channel') ?>
                                    </strong>
                                    <br>
                                    <span class="subscriber-count">
                                        <i class="fas fa-users"></i> <?= number_format($owner['total_subscribers'] ?? 0) ?> subscribers
                                    </span>
                                </div>
                                <?php if ($user_id && $user_id != ($video['user_id'] ?? 0)): ?>
                                    <button class="subscribe-btn <?= $is_subscribed ? 'subscribed' : '' ?>" 
                                            data-channel-id="<?= $video['user_id'] ?? 0 ?>"
                                            onclick="toggleSubscription(this, <?= $video['user_id'] ?? 0 ?>)">
                                        <i class="fas <?= $is_subscribed ? 'fa-check-circle' : 'fa-plus-circle' ?>"></i>
                                        <?= $is_subscribed ? 'Subscribed' : 'Subscribe' ?>
                                    </button>
                                <?php endif; ?>
                            </div>
                            
                            <div class="video-actions">
                                <div class="like-section">
                                    <button class="like-btn <?= $like_status === 'like' ? 'active' : '' ?>" 
                                            onclick="toggleLike(<?= $video['id'] ?? 0 ?>, 'like')">
                                        <i class="fas fa-thumbs-up"></i>
                                        <span id="like-count"><?= formatNumber($video['likes'] ?? 0) ?></span>
                                    </button>
                                    <button class="dislike-btn <?= $like_status === 'dislike' ? 'active' : '' ?>" 
                                            onclick="toggleLike(<?= $video['id'] ?? 0 ?>, 'dislike')">
                                        <i class="fas fa-thumbs-down"></i>
                                        <span id="dislike-count"><?= formatNumber($video['dislikes'] ?? 0) ?></span>
                                    </button>
                                </div>
                                
                                <?php if ($is_owner): ?>
                                    <a href="edit-video.php?id=<?= $video['id'] ?>" class="btn-edit-video-action">
                                        <i class="fas fa-edit"></i> Edit Video
                                    </a>
                                <?php endif; ?>
                                
                                <button class="like-btn" onclick="shareVideo()" style="padding: 0.3rem 0.8rem;">
                                    <i class="fas fa-share-alt"></i> Share
                                </button>
                                
                                <button class="like-btn" onclick="reportVideo()" style="padding: 0.3rem 0.8rem;">
                                    <i class="fas fa-flag"></i>
                                </button>
                            </div>
                        </div>
                        
                        <div class="video-stats-info">
                            <span id="view-count"><i class="fas fa-eye"></i> <?= formatNumber($video['views'] ?? 0) ?> views</span>
                            <span><i class="far fa-calendar-alt"></i> <?= date('M d, Y', strtotime($video['created_at'] ?? 'now')) ?></span>
                            <?php if (!empty($video['category'])): ?>
                                <span><i class="fas fa-folder"></i> <?= safeHtml($video['category']) ?></span>
                            <?php endif; ?>
                        </div>
                        
                        <div class="video-description">
                            <?= nl2br(safeHtml($video['description'] ?? 'No description available.')) ?>
                        </div>
                        
                        <div class="video-tags">
                            <?php if (!empty($video['tags'])): ?>
                                <?php foreach (explode(',', (string)$video['tags']) as $tag): ?>
                                    <span class="tag">#<?= safeHtml(trim($tag)) ?></span>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="video-sidebar">
                <div class="sidebar-header">
                    <h3><i class="fas fa-list"></i> Related Videos</h3>
                    <a href="#"><i class="fas fa-arrow-right"></i></a>
                </div>
                
                <?php if (!empty($related_videos) && is_array($related_videos)): ?>
                    <?php foreach ($related_videos as $related): ?>
                        <?php if (is_array($related) && isset($related['id'])): ?>
                            <div class="related-video" onclick="window.location.href='video.php?id=<?= $related['id'] ?>'">
                                <div class="related-thumbnail">
                                    <img src="<?= safeHtml($related['thumbnail_url'] ?? 'assets/images/placeholder.jpg') ?>" 
                                         alt="<?= safeHtml($related['title'] ?? 'Video') ?>"
                                         loading="lazy">
                                    <span class="duration"><?= safeHtml($related['duration'] ?? '00:00') ?></span>
                                </div>
                                <div class="related-info">
                                    <h4><?= safeHtml($related['title'] ?? 'Untitled') ?></h4>
                                    <p><i class="fas fa-user-circle"></i> <?= safeHtml($related['channel_name'] ?? $related['username'] ?? 'Unknown') ?></p>
                                    <span><i class="fas fa-eye"></i> <?= formatNumber($related['views'] ?? 0) ?> views</span>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p style="color: #888888; text-align: center; padding: 2rem;">
                        <i class="fas fa-video-slash" style="display: block; font-size: 2rem; color: var(--primary); margin-bottom: 0.5rem;"></i>
                        No related videos found.
                    </p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="comments-section">
        <div class="comments-header">
            <h3><i class="fas fa-comments"></i> <?= number_format($video['comments_count'] ?? 0) ?> Comments</h3>
            <button class="sort-btn"><i class="fas fa-sort"></i> Sort by</button>
        </div>
        
        <?php if ($user_id && is_array($owner)): ?>
            <div class="comment-form">
                <div class="comment-avatar">
                    <?php if (!empty($_SESSION['user_avatar'])): ?>
                        <img src="assets/uploads/avatars/<?= safeHtml($_SESSION['user_avatar']) ?>" alt="Avatar">
                    <?php else: ?>
                        <?= strtoupper(substr($_SESSION['username'] ?? 'U', 0, 1)) ?>
                    <?php endif; ?>
                </div>
                <form id="commentForm" onsubmit="submitComment(event, <?= $video['id'] ?? 0 ?>)">
                    <textarea id="commentInput" placeholder="Write a comment..." required></textarea>
                    <button type="submit" class="btn-submit">
                        <i class="fas fa-paper-plane"></i> Comment
                    </button>
                </form>
            </div>
        <?php endif; ?>
        
        <div id="comments-list">
            <?php if (!empty($comments) && is_array($comments)): ?>
                <?php foreach ($comments as $comment): ?>
                    <?php if (is_array($comment) && isset($comment['id'])): ?>
                        <div class="comment" id="comment-<?= $comment['id'] ?>">
                            <div class="comment-avatar" onclick="window.location.href='channel.php?id=<?= $comment['user_id'] ?? 0 ?>'">
                                <?php if (!empty($comment['avatar'])): ?>
                                    <img src="assets/uploads/avatars/<?= safeHtml($comment['avatar']) ?>" alt="Avatar">
                                <?php else: ?>
                                    <?= strtoupper(substr($comment['username'] ?? 'U', 0, 1)) ?>
                                <?php endif; ?>
                            </div>
                            <div class="comment-content">
                                <div class="comment-header">
                                    <strong><?= safeHtml($comment['username'] ?? 'Unknown') ?></strong>
                                    <span><i class="far fa-clock"></i> <?= time_ago($comment['created_at'] ?? 'now') ?></span>
                                </div>
                                <p><?= nl2br(safeHtml($comment['comment'] ?? '')) ?></p>
                                <div class="comment-actions">
                                    <button onclick="likeComment(<?= $comment['id'] ?? 0 ?>, this)">
                                        <i class="fas fa-thumbs-up"></i>
                                        <span id="comment-like-<?= $comment['id'] ?? 0 ?>"><?= $comment['likes'] ?? 0 ?></span>
                                    </button>
                                    <?php if ($user_id): ?>
                                        <button onclick="showReplyForm(<?= $comment['id'] ?? 0 ?>)">
                                            <i class="fas fa-reply"></i> Reply
                                        </button>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="reply-form" id="reply-form-<?= $comment['id'] ?? 0 ?>">
                                    <form onsubmit="submitReply(event, <?= $video['id'] ?? 0 ?>, <?= $comment['id'] ?? 0 ?>)">
                                        <textarea id="reply-input-<?= $comment['id'] ?? 0 ?>" placeholder="Write a reply..." required></textarea>
                                        <button type="submit" class="btn-reply"><i class="fas fa-paper-plane"></i> Reply</button>
                                        <button type="button" class="btn-cancel" onclick="hideReplyForm(<?= $comment['id'] ?? 0 ?>)">Cancel</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-comments">
                    <i class="fas fa-comment-slash"></i>
                    <h4 style="color: #0A0A0A;">No Comments Yet</h4>
                    <p>Be the first to share your thoughts!</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="modal-overlay" id="shareModal" style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); z-index: 1000; justify-content: center; align-items: center;">
        <div style="background: #FFFFFF; border-radius: 16px; padding: 2rem; max-width: 500px; width: 90%; animation: slideUp 0.3s ease-out;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
                <h3 style="color: #0A0A0A;"><i class="fas fa-share-alt" style="color: var(--primary);"></i> Share Video</h3>
                <button onclick="closeModal()" style="background: none; border: none; font-size: 1.5rem; cursor: pointer; color: #888888;">&times;</button>
            </div>
            <div style="display: flex; gap: 0.5rem; margin-bottom: 1rem;">
                <input type="text" id="shareUrl" value="<?= SITE_URL ?>video.php?id=<?= $video_id ?>" readonly style="flex: 1; padding: 0.5rem; border: 1px solid #E5E5E5; border-radius: 8px;">
                <button onclick="copyUrl()" style="padding: 0.5rem 1rem; background: var(--primary-gradient); color: #FFFFFF; border: none; border-radius: 8px; cursor: pointer;">
                    <i class="fas fa-copy"></i> Copy
                </button>
            </div>
            <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
                <button onclick="shareOnTwitter()" style="flex: 1; padding: 0.5rem; background: #1DA1F2; color: #FFFFFF; border: none; border-radius: 8px; cursor: pointer;">
                    <i class="fab fa-twitter"></i> Twitter
                </button>
                <button onclick="shareOnFacebook()" style="flex: 1; padding: 0.5rem; background: #1877F2; color: #FFFFFF; border: none; border-radius: 8px; cursor: pointer;">
                    <i class="fab fa-facebook"></i> Facebook
                </button>
                <button onclick="shareOnWhatsApp()" style="flex: 1; padding: 0.5rem; background: #25D366; color: #FFFFFF; border: none; border-radius: 8px; cursor: pointer;">
                    <i class="fab fa-whatsapp"></i> WhatsApp
                </button>
                <button onclick="shareByEmail()" style="flex: 1; padding: 0.5rem; background: #EA4335; color: #FFFFFF; border: none; border-radius: 8px; cursor: pointer;">
                    <i class="fas fa-envelope"></i> Email
                </button>
            </div>
        </div>
    </div>

    <!-- ============================================================ -->
    <!--   View Tracking Script – counts only after 30s or 50%        -->
    <!-- ============================================================ -->
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const video = document.getElementById('video-player');
        if (!video) {
            console.error('❌ Video element not found!');
            return;
        }
        console.log('✅ Video element found');

        let viewReported = false;
        let totalWatched = 0;
        let watchInterval = null;

        function formatNumber(num) {
            if (num >= 1000000) return (num/1000000).toFixed(1) + 'M';
            if (num >= 1000) return (num/1000).toFixed(1) + 'K';
            return num;
        }

        function sendViewReport() {
            if (viewReported) return;
            const duration = Math.floor(video.duration || 0);
            const watched = Math.min(Math.floor(totalWatched), duration);

            fetch('api/track-view.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    video_id: <?= $video_id ?>,
                    watched_seconds: watched,
                    duration: duration
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    viewReported = true;
                    console.log('✅ View counted! New total:', data.total_views);
                    const viewSpan = document.getElementById('view-count');
                    if (viewSpan) {
                        viewSpan.innerHTML = `<i class="fas fa-eye"></i> ${formatNumber(data.total_views)} views`;
                    }
                } else {
                    console.log('ℹ️ View not counted:', data.reason || data.error);
                }
            })
            .catch(err => console.error('❌ Error reporting view:', err));
        }

        function checkAndReport() {
            if (viewReported) return;
            if (!video.duration) return;
            const duration = video.duration;
            const currentTime = video.currentTime || 0;
            const pctWatched = (currentTime / duration) * 100;

            if (pctWatched >= 50 || totalWatched >= 30) {
                sendViewReport();
            }
        }

        video.addEventListener('play', function() {
            if (viewReported) return;
            if (watchInterval) clearInterval(watchInterval);
            watchInterval = setInterval(function() {
                if (video.paused || video.ended) return;
                totalWatched++;
                checkAndReport();
            }, 1000);
        });

        video.addEventListener('pause', function() {
            if (watchInterval) {
                clearInterval(watchInterval);
                watchInterval = null;
            }
        });

        video.addEventListener('ended', function() {
            if (watchInterval) {
                clearInterval(watchInterval);
                watchInterval = null;
            }
            if (!viewReported) {
                sendViewReport();
            }
        });

        video.addEventListener('loadedmetadata', function() {
            console.log('📋 Duration:', video.duration);
        });

        video.addEventListener('timeupdate', function() {
            if (!viewReported) checkAndReport();
        });
    });
    </script>
    <!-- ============================================================ -->

    <script src="assets/js/main.js"></script>
    <script>
        // Like/Dislike functions
        function toggleLike(videoId, type) {
            fetch('api/toggle-like.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ video_id: videoId, type: type })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const likeBtn = document.querySelector('.like-btn');
                    const dislikeBtn = document.querySelector('.dislike-btn');
                    const likeCount = document.getElementById('like-count');
                    const dislikeCount = document.getElementById('dislike-count');
                    
                    likeBtn.classList.toggle('active', data.user_like === 'like');
                    dislikeBtn.classList.toggle('active', data.user_like === 'dislike');
                    
                    if (data.likes !== undefined) likeCount.textContent = formatNumber(data.likes);
                    if (data.dislikes !== undefined) dislikeCount.textContent = formatNumber(data.dislikes);
                }
            })
            .catch(error => console.error('Error:', error));
        }

        // Subscription function
        function toggleSubscription(button, channelId) {
            const isSubscribed = button.classList.contains('subscribed');
            const action = isSubscribed ? 'unsubscribe' : 'subscribe';
            
            fetch('api/subscribe.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ channel_id: channelId, action: action })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    button.classList.toggle('subscribed');
                    if (data.subscribed) {
                        button.innerHTML = '<i class="fas fa-check-circle"></i> Subscribed';
                    } else {
                        button.innerHTML = '<i class="fas fa-plus-circle"></i> Subscribe';
                    }
                    const countElement = document.querySelector('.subscriber-count');
                    if (countElement) {
                        countElement.innerHTML = '<i class="fas fa-users"></i> ' + data.subscriber_count + ' subscribers';
                    }
                }
            })
            .catch(error => console.error('Error:', error));
        }

        // Comment functions
        function submitComment(event, videoId) {
            event.preventDefault();
            const input = document.getElementById('commentInput');
            const comment = input.value.trim();
            if (!comment) return;
            
            fetch('api/add-comment.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ video_id: videoId, comment: comment })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) location.reload();
            })
            .catch(error => console.error('Error:', error));
        }

        function showReplyForm(commentId) {
            const form = document.getElementById('reply-form-' + commentId);
            if (form) {
                form.classList.toggle('active');
                const input = document.getElementById('reply-input-' + commentId);
                if (input && form.classList.contains('active')) input.focus();
            }
        }

        function hideReplyForm(commentId) {
            const form = document.getElementById('reply-form-' + commentId);
            if (form) form.classList.remove('active');
        }

        function submitReply(event, videoId, parentId) {
            event.preventDefault();
            const input = document.getElementById('reply-input-' + parentId);
            if (!input) return;
            const comment = input.value.trim();
            if (!comment) return;
            
            fetch('api/add-comment.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ video_id: videoId, comment: comment, parent_id: parentId })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) location.reload();
            })
            .catch(error => console.error('Error:', error));
        }

        function likeComment(commentId, button) {
            fetch('api/like-comment.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ comment_id: commentId })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const likeSpan = document.getElementById('comment-like-' + commentId);
                    if (likeSpan) likeSpan.textContent = data.likes;
                    if (button) button.classList.toggle('liked');
                }
            })
            .catch(error => console.error('Error:', error));
        }

        // Share functions
        function shareVideo() {
            document.getElementById('shareModal').style.display = 'flex';
            document.getElementById('shareUrl').value = window.location.href;
        }

        function closeModal() {
            document.getElementById('shareModal').style.display = 'none';
        }

        function copyUrl() {
            const urlInput = document.getElementById('shareUrl');
            urlInput.select();
            document.execCommand('copy');
            alert('URL copied to clipboard!');
        }

        function shareOnTwitter() {
            const url = encodeURIComponent(window.location.href);
            const text = encodeURIComponent('Check out this video!');
            window.open(`https://twitter.com/intent/tweet?url=${url}&text=${text}`, '_blank');
        }

        function shareOnFacebook() {
            const url = encodeURIComponent(window.location.href);
            window.open(`https://www.facebook.com/sharer/sharer.php?u=${url}`, '_blank');
        }

        function shareOnWhatsApp() {
            const url = encodeURIComponent(window.location.href);
            const text = encodeURIComponent('Check out this video!');
            window.open(`https://api.whatsapp.com/send?text=${text}%20${url}`, '_blank');
        }

        function shareByEmail() {
            const url = encodeURIComponent(window.location.href);
            const subject = encodeURIComponent('Check out this video!');
            const body = encodeURIComponent(`I thought you might like this video: ${window.location.href}`);
            window.location.href = `mailto:?subject=${subject}&body=${body}`;
        }

        function reportVideo() {
            if (confirm('Are you sure you want to report this video?')) {
                fetch('api/report-content.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ video_id: <?= $video_id ?>, reason: 'Inappropriate content' })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) alert('Report submitted. Thank you for helping keep our community safe!');
                    else alert('Failed to submit report. Please try again.');
                })
                .catch(error => console.error('Error:', error));
            }
        }

        document.getElementById('shareModal').addEventListener('click', function(e) {
            if (e.target === this) closeModal();
        });

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') closeModal();
        });
    </script>

    <?php include 'includes/footer.php'; ?>
</body>
</html>