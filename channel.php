<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Get channel ID from URL
$channel_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($channel_id <= 0) {
    header('Location: index.php');
    exit;
}

// Get channel/user data
$channel = getUserById($channel_id);

if (!$channel) {
    header('Location: index.php');
    exit;
}

// Get current user ID if logged in
$user_id = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;

// Check if current user is subscribed
$is_subscribed = false;
if ($user_id) {
    $is_subscribed = isSubscribed($channel_id, $user_id);
}

// Get channel videos with pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 12;
$offset = ($page - 1) * $limit;
$videos = getChannelVideos($channel_id, $limit, $offset);
$total_videos = getUserVideoCount($channel_id);
$total_pages = ceil($total_videos / $limit);

// Get subscriber count
$subscriber_count = getSubscriberCount($channel_id);

// Get channel stats
$total_views = $channel['total_views'] ?? 0;
$total_videos_count = $channel['total_videos'] ?? 0;

// Get recent subscribers (for display)
$recent_subscribers = getChannelSubscribers($channel_id, 5);

// Check if viewing own channel
$is_own_channel = ($user_id && $user_id == $channel_id);

// Helper function for safe HTML - only if not exists
if (!function_exists('safeHtml')) {
    function safeHtml($string) {
        return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
    }
}

function getColorFromString($string) {
    if (empty($string)) return '#00b894';
    $hash = md5($string);
    $colors = ['#00b894', '#00a67e', '#00d2a0', '#00c9a7', '#00b894', '#00a67e'];
    $index = hexdec(substr($hash, 0, 2)) % count($colors);
    return $colors[$index];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= safeHtml($channel['channel_name'] ?? $channel['username']) ?> - RayTube</title>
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

        /* Channel Page Styles */
        .channel-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 2rem;
        }

        /* Channel Header */
        .channel-header {
            background: linear-gradient(135deg, #0A0A0A 0%, #1A1A1A 50%, #2A2A2A 100%);
            padding: 3.5rem 2.5rem;
            margin-bottom: 2.5rem;
            border-radius: 20px;
            position: relative;
            overflow: hidden;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
        }

        .channel-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, rgba(0, 184, 148, 0.15) 0%, transparent 60%);
            pointer-events: none;
        }

        .channel-header::after {
            content: '';
            position: absolute;
            top: -50%;
            right: -20%;
            width: 60%;
            height: 200%;
            background: radial-gradient(circle, rgba(0, 184, 148, 0.05) 0%, transparent 70%);
            pointer-events: none;
        }

        .channel-header-content {
            display: flex;
            align-items: center;
            gap: 3rem;
            position: relative;
            z-index: 1;
        }

        .channel-avatar-large {
            width: 140px;
            height: 140px;
            border-radius: 50%;
            background: var(--primary-gradient);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3.5rem;
            font-weight: bold;
            color: #FFFFFF;
            flex-shrink: 0;
            overflow: hidden;
            border: 4px solid rgba(255,255,255,0.15);
            box-shadow: 0 15px 40px rgba(0, 184, 148, 0.3);
            transition: all 0.4s ease;
        }

        .channel-avatar-large:hover {
            transform: scale(1.05) rotate(-5deg);
            box-shadow: 0 20px 50px rgba(0, 184, 148, 0.4);
        }

        .channel-avatar-large img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .channel-info {
            flex: 1;
        }

        .channel-info h1 {
            font-size: 2.8rem;
            font-weight: 800;
            color: #FFFFFF;
            margin-bottom: 0.3rem;
            display: flex;
            align-items: center;
            gap: 0.8rem;
            letter-spacing: -0.5px;
        }

        .channel-info h1 .verified-badge {
            font-size: 1.2rem;
            background: var(--primary-gradient);
            color: #FFFFFF;
            padding: 0.1rem 0.5rem;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 10px rgba(0, 184, 148, 0.3);
        }

        .channel-info .channel-handle {
            color: #AAAAAA;
            font-size: 1.1rem;
            margin-bottom: 0.5rem;
        }

        .channel-info .channel-handle i {
            margin-right: 0.3rem;
            color: var(--primary);
        }

        .channel-info .channel-stats {
            display: flex;
            gap: 2rem;
            color: #AAAAAA;
            font-size: 0.95rem;
            margin-bottom: 0.8rem;
            flex-wrap: wrap;
        }

        .channel-info .channel-stats span {
            display: flex;
            align-items: center;
            gap: 0.4rem;
        }

        .channel-info .channel-stats span i {
            color: var(--primary);
        }

        .channel-info .channel-stats strong {
            color: #FFFFFF;
            font-weight: 600;
        }

        .channel-info .channel-description {
            color: #CCCCCC;
            font-size: 1rem;
            max-width: 600px;
            line-height: 1.8;
        }

        .channel-actions {
            display: flex;
            gap: 1rem;
            margin-top: 1.2rem;
            flex-wrap: wrap;
        }

        .subscribe-btn-large {
            padding: 0.8rem 2.2rem;
            background: var(--primary-gradient);
            border: none;
            border-radius: 25px;
            color: #FFFFFF;
            font-weight: 600;
            font-size: 1rem;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 0.6rem;
            box-shadow: 0 4px 15px rgba(0, 184, 148, 0.3);
        }

        .subscribe-btn-large:hover {
            transform: scale(1.05);
            box-shadow: 0 8px 25px rgba(0, 184, 148, 0.4);
        }

        .subscribe-btn-large.subscribed {
            background: #2A2A2A;
            color: #CCCCCC;
            box-shadow: none;
        }

        .subscribe-btn-large.subscribed:hover {
            background: #3A3A3A;
            transform: scale(1.05);
        }

        .subscribe-btn-large .subscriber-count {
            font-weight: 400;
            opacity: 0.8;
            font-size: 0.9rem;
        }

        .btn-channel-action {
            padding: 0.8rem 1.5rem;
            background: rgba(255,255,255,0.08);
            border: 1px solid rgba(255,255,255,0.15);
            border-radius: 25px;
            color: #FFFFFF;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 0.6rem;
            text-decoration: none;
            font-size: 0.95rem;
        }

        .btn-channel-action i {
            font-size: 1rem;
        }

        .btn-channel-action:hover {
            background: rgba(255,255,255,0.15);
            transform: translateY(-2px);
        }

        .btn-channel-action.primary {
            background: var(--primary-gradient);
            border-color: var(--primary);
            box-shadow: 0 4px 15px rgba(0, 184, 148, 0.2);
        }

        .btn-channel-action.primary:hover {
            box-shadow: 0 8px 25px rgba(0, 184, 148, 0.3);
            transform: translateY(-2px);
        }

        /* Channel Navigation */
        .channel-nav {
            display: flex;
            gap: 2.5rem;
            border-bottom: 2px solid #E5E5E5;
            padding: 0 0.5rem;
            margin-bottom: 2.5rem;
            overflow-x: auto;
        }

        .channel-nav a {
            padding: 1rem 0.5rem;
            color: #606060;
            text-decoration: none;
            font-weight: 500;
            border-bottom: 3px solid transparent;
            transition: all 0.3s ease;
            white-space: nowrap;
            font-size: 0.95rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .channel-nav a i {
            font-size: 1rem;
        }

        .channel-nav a:hover {
            color: #0A0A0A;
        }

        .channel-nav a.active {
            color: var(--primary-dark);
            border-bottom-color: var(--primary);
            font-weight: 600;
        }

        /* Recent Subscribers Section */
        .subscribers-section {
            margin-bottom: 2.5rem;
            background: #F8FFFC;
            border-radius: 16px;
            padding: 1.5rem 2rem;
            border: 1px solid #E5E5E5;
        }

        .subscribers-section .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
            margin-bottom: 1rem;
        }

        .subscribers-section .section-header h3 {
            font-size: 1.1rem;
            font-weight: 600;
            color: #0A0A0A;
        }

        .subscribers-section .section-header h3 i {
            color: var(--primary);
            margin-right: 0.5rem;
        }

        .subscribers-section .section-header a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 500;
            transition: color 0.3s ease;
        }

        .subscribers-section .section-header a:hover {
            color: var(--primary-dark);
            text-decoration: underline;
        }

        .subscribers-list {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
        }

        .subscriber-avatar {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            background: var(--primary-gradient);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #FFFFFF;
            font-weight: bold;
            font-size: 0.9rem;
            overflow: hidden;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 4px 10px rgba(0, 184, 148, 0.15);
        }

        .subscriber-avatar:hover {
            transform: scale(1.15) rotate(-5deg);
            box-shadow: 0 8px 20px rgba(0, 184, 148, 0.25);
        }

        .subscriber-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        /* Video Grid */
        .video-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 1.5rem;
        }

        .video-card {
            background: #FFFFFF;
            border-radius: 16px;
            overflow: hidden;
            transition: all 0.4s ease;
            cursor: pointer;
            box-shadow: 0 2px 15px rgba(0,0,0,0.06);
            border: 1px solid #E5E5E5;
            position: relative;
        }

        .video-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 40px rgba(0, 184, 148, 0.15);
            border-color: var(--primary);
        }

        .video-thumbnail {
            position: relative;
            padding-bottom: 56.25%;
            background: #F1F1F1;
            overflow: hidden;
        }

        .video-thumbnail img {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.4s ease;
        }

        .video-card:hover .video-thumbnail img {
            transform: scale(1.05);
        }

        .video-duration {
            position: absolute;
            bottom: 10px;
            right: 10px;
            background: rgba(0,0,0,0.85);
            padding: 0.2rem 0.6rem;
            border-radius: 4px;
            font-size: 0.8rem;
            color: #FFFFFF;
            font-weight: 500;
        }

        /* Edit Button Overlay */
        .edit-overlay-btn {
            position: absolute;
            top: 10px;
            right: 10px;
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: rgba(0,0,0,0.7);
            color: #FFFFFF;
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            transition: all 0.3s ease;
            opacity: 0;
            z-index: 10;
            border: none;
            cursor: pointer;
        }

        .video-card:hover .edit-overlay-btn {
            opacity: 1;
        }

        .edit-overlay-btn:hover {
            background: var(--primary-gradient);
            transform: scale(1.1);
        }

        .video-info {
            padding: 1.2rem 1rem;
        }

        .video-title {
            font-size: 1rem;
            font-weight: 600;
            margin-bottom: 0.3rem;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            color: #0A0A0A;
            line-height: 1.4;
        }

        .video-stats {
            color: #888888;
            font-size: 0.85rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .video-stats i {
            font-size: 0.75rem;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            background: #F8FFFC;
            border-radius: 16px;
            border: 2px dashed var(--primary);
        }

        .empty-state .empty-icon {
            display: inline-block;
            background: var(--primary-gradient);
            padding: 1.5rem;
            border-radius: 50%;
            margin-bottom: 1.5rem;
            box-shadow: 0 10px 30px rgba(0, 184, 148, 0.2);
        }

        .empty-state .empty-icon i {
            font-size: 3rem;
            color: #FFFFFF;
        }

        .empty-state h3 {
            color: #0A0A0A;
            margin-bottom: 0.5rem;
            font-weight: 700;
        }

        .empty-state p {
            color: #606060;
        }

        /* Pagination */
        .pagination {
            display: flex;
            justify-content: center;
            gap: 0.5rem;
            padding: 2rem 0;
            flex-wrap: wrap;
        }

        .pagination a, .pagination span {
            padding: 0.5rem 1rem;
            border-radius: 10px;
            background: #FFFFFF;
            color: #0A0A0A;
            text-decoration: none;
            border: 1px solid #E5E5E5;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
        }

        .pagination a:hover {
            background: var(--primary-gradient);
            color: #FFFFFF;
            border-color: var(--primary);
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0, 184, 148, 0.3);
        }

        .pagination .active {
            background: var(--primary-gradient);
            color: #FFFFFF;
            border-color: var(--primary);
            box-shadow: 0 4px 15px rgba(0, 184, 148, 0.3);
        }

        /* Share Modal */
        .modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.6);
            backdrop-filter: blur(8px);
            z-index: 1000;
            justify-content: center;
            align-items: center;
        }

        .modal-overlay.active {
            display: flex;
        }

        .modal-content {
            background: #FFFFFF;
            border-radius: 20px;
            padding: 2.5rem;
            max-width: 500px;
            width: 90%;
            max-height: 80vh;
            overflow-y: auto;
            animation: modalSlideUp 0.4s ease-out;
        }

        @keyframes modalSlideUp {
            from {
                opacity: 0;
                transform: translateY(30px) scale(0.95);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .modal-header h3 {
            color: #0A0A0A;
            font-weight: 700;
            font-size: 1.3rem;
        }

        .modal-header h3 i {
            color: var(--primary);
            margin-right: 0.5rem;
        }

        .modal-close {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: #888888;
            transition: color 0.3s ease;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .modal-close:hover {
            background: #F5F5F5;
            color: #0A0A0A;
        }

        .modal-body {
            color: #606060;
        }

        .modal-body p {
            margin-bottom: 1rem;
        }

        .share-url {
            display: flex;
            gap: 0.5rem;
            margin: 1rem 0;
        }

        .share-url input {
            flex: 1;
            padding: 0.7rem 1rem;
            border: 2px solid #E5E5E5;
            border-radius: 10px;
            font-size: 0.9rem;
            color: #0A0A0A;
            background: #FAFBFC;
            transition: border-color 0.3s ease;
        }

        .share-url input:focus {
            outline: none;
            border-color: var(--primary);
        }

        .share-url button {
            padding: 0.7rem 1.5rem;
            background: var(--primary-gradient);
            color: #FFFFFF;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .share-url button:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(0, 184, 148, 0.3);
        }

        .share-buttons {
            display: flex;
            gap: 0.5rem;
            margin-top: 1rem;
            flex-wrap: wrap;
        }

        .share-buttons button {
            flex: 1;
            padding: 0.7rem;
            border: 2px solid #E5E5E5;
            border-radius: 10px;
            background: #FFFFFF;
            cursor: pointer;
            font-size: 0.9rem;
            font-weight: 500;
            transition: all 0.3s ease;
            min-width: 80px;
            color: #0A0A0A;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }

        .share-buttons button:hover {
            background: #F5F5F5;
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(0,0,0,0.08);
        }

        .share-buttons button.twitter:hover {
            background: #E8F5FE;
            border-color: #1DA1F2;
            color: #1DA1F2;
        }

        .share-buttons button.facebook:hover {
            background: #E8F0FE;
            border-color: #1877F2;
            color: #1877F2;
        }

        .share-buttons button.whatsapp:hover {
            background: #E8F5E9;
            border-color: #25D366;
            color: #25D366;
        }

        .share-buttons button.email:hover {
            background: #FFF5F5;
            border-color: #EA4335;
            color: #EA4335;
        }

        /* Responsive */
        @media (max-width: 1024px) {
            .channel-header {
                padding: 2.5rem 2rem;
            }

            .channel-avatar-large {
                width: 110px;
                height: 110px;
                font-size: 2.8rem;
            }

            .channel-info h1 {
                font-size: 2.2rem;
            }
        }

        @media (max-width: 768px) {
            .channel-container {
                padding: 0 1rem;
            }

            .channel-header {
                padding: 2rem 1.5rem;
                border-radius: 16px;
            }

            .channel-header-content {
                flex-direction: column;
                text-align: center;
                gap: 1.5rem;
            }

            .channel-avatar-large {
                width: 90px;
                height: 90px;
                font-size: 2.2rem;
            }

            .channel-info h1 {
                font-size: 1.8rem;
                justify-content: center;
            }

            .channel-info .channel-stats {
                justify-content: center;
                gap: 1rem;
                font-size: 0.85rem;
            }

            .channel-info .channel-description {
                text-align: center;
                margin: 0 auto;
                font-size: 0.9rem;
            }

            .channel-actions {
                justify-content: center;
            }

            .channel-nav {
                gap: 1.2rem;
                padding: 0;
                margin-bottom: 1.5rem;
            }

            .channel-nav a {
                font-size: 0.85rem;
                padding: 0.8rem 0.3rem;
            }

            .subscribers-section {
                padding: 1rem 1.2rem;
            }

            .video-grid {
                grid-template-columns: 1fr 1fr;
                gap: 1rem;
            }

            .share-buttons {
                flex-direction: column;
            }

            .subscribers-list {
                justify-content: center;
            }
        }

        @media (max-width: 480px) {
            .channel-avatar-large {
                width: 70px;
                height: 70px;
                font-size: 1.8rem;
            }

            .channel-info h1 {
                font-size: 1.4rem;
            }

            .channel-info .channel-stats {
                font-size: 0.75rem;
                gap: 0.8rem;
                flex-wrap: wrap;
                justify-content: center;
            }

            .subscribe-btn-large {
                padding: 0.5rem 1.2rem;
                font-size: 0.85rem;
            }

            .btn-channel-action {
                padding: 0.5rem 1rem;
                font-size: 0.8rem;
            }

            .video-grid {
                grid-template-columns: 1fr;
                gap: 0.8rem;
            }

            .modal-content {
                padding: 1.5rem;
            }

            .share-url {
                flex-direction: column;
            }

            .share-url button {
                width: 100%;
                justify-content: center;
            }
        }

        /* Animations */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .fade-in-up {
            animation: fadeInUp 0.5s ease-out;
        }

        .fade-in-up-d1 { animation-delay: 0.1s; }
        .fade-in-up-d2 { animation-delay: 0.2s; }
        .fade-in-up-d3 { animation-delay: 0.3s; }
    </style>
</head>
<body>
    <?php include 'includes/navbar.php'; ?>

    <div class="channel-container">
        <!-- Channel Header -->
        <div class="channel-header fade-in-up">
            <div class="channel-header-content">
                <div class="channel-avatar-large">
                    <?php if (!empty($channel['avatar'])): ?>
                        <img src="assets/uploads/avatars/<?= safeHtml($channel['avatar']) ?>" alt="Avatar">
                    <?php else: ?>
                        <?= strtoupper(substr($channel['channel_name'] ?? $channel['username'], 0, 1)) ?>
                    <?php endif; ?>
                </div>
                
                <div class="channel-info">
                    <h1>
                        <?= safeHtml($channel['channel_name'] ?? $channel['username']) ?>
                        <?php if ($channel['is_verified'] ?? false): ?>
                            <span class="verified-badge"><i class="fas fa-check"></i></span>
                        <?php endif; ?>
                    </h1>
                    <div class="channel-handle">
                        <i class="fas fa-at"></i> <?= safeHtml($channel['username']) ?>
                    </div>
                    
                    <div class="channel-stats">
                        <span>
                            <i class="fas fa-users"></i> <strong><?= number_format($subscriber_count) ?></strong> subscribers
                        </span>
                        <span>
                            <i class="fas fa-video"></i> <strong><?= number_format($total_videos_count) ?></strong> videos
                        </span>
                        <span>
                            <i class="fas fa-eye"></i> <strong><?= number_format($total_views) ?></strong> total views
                        </span>
                        <span>
                            <i class="fas fa-calendar-alt"></i> Joined <?= date('M Y', strtotime($channel['created_at'] ?? 'now')) ?>
                        </span>
                    </div>
                    
                    <?php if (!empty($channel['channel_description'])): ?>
                        <div class="channel-description">
                            <?= nl2br(safeHtml($channel['channel_description'])) ?>
                        </div>
                    <?php endif; ?>
                    
                    <div class="channel-actions">
                        <?php if ($user_id && $user_id != $channel_id): ?>
                            <button class="subscribe-btn-large <?= $is_subscribed ? 'subscribed' : '' ?>" 
                                    onclick="toggleSubscription(this, <?= $channel_id ?>)">
                                <i class="fas <?= $is_subscribed ? 'fa-check-circle' : 'fa-plus-circle' ?>"></i>
                                <span><?= $is_subscribed ? 'Subscribed' : 'Subscribe' ?></span>
                                <span class="subscriber-count"><?= number_format($subscriber_count) ?></span>
                            </button>
                        <?php endif; ?>
                        
                        <?php if ($is_own_channel): ?>
                            <a href="upload.php" class="btn-channel-action primary">
                                <i class="fas fa-upload"></i> Upload Video
                            </a>
                            <a href="dashboard.php" class="btn-channel-action">
                                <i class="fas fa-chart-bar"></i> Dashboard
                            </a>
                            <a href="settings.php" class="btn-channel-action">
                                <i class="fas fa-cog"></i> Settings
                            </a>
                            <a href="my-videos.php" class="btn-channel-action">
                                <i class="fas fa-video"></i> My Videos
                            </a>
                        <?php endif; ?>
                        
                        <button class="btn-channel-action" onclick="shareChannel()">
                            <i class="fas fa-share-alt"></i> Share
                        </button>
                        <button class="btn-channel-action" onclick="reportChannel()">
                            <i class="fas fa-flag"></i> Report
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Channel Navigation -->
        <div class="channel-nav">
            <a href="#" class="active"><i class="fas fa-video"></i> Videos</a>
            <a href="#playlists"><i class="fas fa-list"></i> Playlists</a>
            <a href="#about"><i class="fas fa-info-circle"></i> About</a>
            <a href="#community"><i class="fas fa-comments"></i> Community</a>
            <a href="#channels"><i class="fas fa-link"></i> Channels</a>
        </div>

        <!-- Recent Subscribers (if any) -->
        <?php if (!empty($recent_subscribers) && is_array($recent_subscribers)): ?>
            <div class="subscribers-section fade-in-up fade-in-up-d1">
                <div class="section-header">
                    <h3><i class="fas fa-user-plus"></i> Recent Subscribers</h3>
                    <a href="#"><i class="fas fa-arrow-right"></i> See all</a>
                </div>
                <div class="subscribers-list">
                    <?php foreach ($recent_subscribers as $subscriber): ?>
                        <?php if (is_array($subscriber) && isset($subscriber['id'])): ?>
                            <div class="subscriber-avatar" title="<?= safeHtml($subscriber['username'] ?? 'User') ?>"
                                 onclick="window.location.href='channel.php?id=<?= $subscriber['id'] ?>'">
                                <?php if (!empty($subscriber['avatar'])): ?>
                                    <img src="assets/uploads/avatars/<?= safeHtml($subscriber['avatar']) ?>" alt="Avatar">
                                <?php else: ?>
                                    <?= strtoupper(substr($subscriber['username'] ?? 'U', 0, 1)) ?>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- Video Grid -->
        <?php if (!empty($videos) && is_array($videos)): ?>
            <div class="video-grid fade-in-up fade-in-up-d2">
                <?php foreach ($videos as $video): ?>
                    <?php if (is_array($video) && isset($video['id'])): ?>
                        <div class="video-card" onclick="window.location.href='video.php?id=<?= $video['id'] ?>'">
                            <div class="video-thumbnail">
                                <img src="<?= safeHtml($video['thumbnail_url'] ?? 'assets/images/placeholder.jpg') ?>" 
                                     alt="<?= safeHtml($video['title'] ?? 'Video') ?>"
                                     loading="lazy">
                                <span class="video-duration"><i class="fas fa-clock"></i> <?= safeHtml($video['duration'] ?? '00:00') ?></span>
                                
                                <!-- Edit Button for Video Owner -->
                                <?php if ($is_own_channel): ?>
                                    <a href="edit-video.php?id=<?= $video['id'] ?>" class="edit-overlay-btn" onclick="event.stopPropagation();" title="Edit Video">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                <?php endif; ?>
                            </div>
                            <div class="video-info">
                                <h3 class="video-title"><?= safeHtml($video['title'] ?? 'Untitled') ?></h3>
                                <p class="video-stats">
                                    <i class="fas fa-eye"></i> <?= number_format($video['views'] ?? 0) ?> views 
                                    <span style="color: #CCCCCC;">•</span>
                                    <i class="fas fa-clock"></i> <?= time_ago($video['created_at'] ?? 'now') ?>
                                </p>
                            </div>
                        </div>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>

            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
                <div class="pagination fade-in-up fade-in-up-d3">
                    <?php if ($page > 1): ?>
                        <a href="?id=<?= $channel_id ?>&page=<?= $page - 1 ?>">
                            <i class="fas fa-chevron-left"></i> Previous
                        </a>
                    <?php endif; ?>
                    
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <?php if ($i == $page): ?>
                            <span class="active"><?= $i ?></span>
                        <?php else: ?>
                            <a href="?id=<?= $channel_id ?>&page=<?= $i ?>"><?= $i ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    
                    <?php if ($page < $total_pages): ?>
                        <a href="?id=<?= $channel_id ?>&page=<?= $page + 1 ?>">
                            Next <i class="fas fa-chevron-right"></i>
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="empty-state fade-in-up">
                <div class="empty-icon">
                    <i class="fas fa-video-slash"></i>
                </div>
                <h3>No videos yet</h3>
                <p>
                    <?php if ($is_own_channel): ?>
                        Start sharing your content by uploading your first video!
                    <?php else: ?>
                        This channel hasn't uploaded any videos yet.
                    <?php endif; ?>
                </p>
                <?php if ($is_own_channel): ?>
                    <a href="upload.php" class="btn-channel-action primary" style="display: inline-block; margin-top: 1rem; padding: 0.8rem 2rem;">
                        <i class="fas fa-upload"></i> Upload Video
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Share Modal -->
    <div class="modal-overlay" id="shareModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-share-alt"></i> Share Channel</h3>
                <button class="modal-close" onclick="closeModal()"><i class="fas fa-times"></i></button>
            </div>
            <div class="modal-body">
                <p>Share this channel with your friends!</p>
                <div class="share-url">
                    <input type="text" id="shareUrl" value="<?= SITE_URL ?>channel.php?id=<?= $channel_id ?>" readonly>
                    <button onclick="copyUrl()"><i class="fas fa-copy"></i> Copy</button>
                </div>
                <div class="share-buttons">
                    <button class="twitter" onclick="shareOnTwitter()"><i class="fab fa-twitter"></i> Twitter</button>
                    <button class="facebook" onclick="shareOnFacebook()"><i class="fab fa-facebook"></i> Facebook</button>
                    <button class="whatsapp" onclick="shareOnWhatsApp()"><i class="fab fa-whatsapp"></i> WhatsApp</button>
                    <button class="email" onclick="shareByEmail()"><i class="fas fa-envelope"></i> Email</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Toggle subscription
        function toggleSubscription(button, channelId) {
            const isSubscribed = button.classList.contains('subscribed');
            const action = isSubscribed ? 'unsubscribe' : 'subscribe';
            
            fetch('api/subscribe.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ channel_id: channelId, action: action })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    button.classList.toggle('subscribed');
                    const icon = button.querySelector('i');
                    const textSpan = button.querySelector('span:first-child');
                    const countSpan = button.querySelector('.subscriber-count');
                    
                    if (data.subscribed) {
                        icon.className = 'fas fa-check-circle';
                        textSpan.textContent = 'Subscribed';
                    } else {
                        icon.className = 'fas fa-plus-circle';
                        textSpan.textContent = 'Subscribe';
                    }
                    
                    if (countSpan) {
                        countSpan.textContent = formatNumber(data.subscriber_count);
                    }
                    
                    // Update the subscriber count in the header
                    const stats = document.querySelector('.channel-stats');
                    if (stats) {
                        const subText = stats.querySelector('span:first-child');
                        if (subText) {
                            subText.innerHTML = `<i class="fas fa-users"></i> <strong>${formatNumber(data.subscriber_count)}</strong> subscribers`;
                        }
                    }
                }
            })
            .catch(error => console.error('Error:', error));
        }

        // Format number
        function formatNumber(num) {
            if (num >= 1000000000) return (num/1000000000).toFixed(1) + 'B';
            if (num >= 1000000) return (num/1000000).toFixed(1) + 'M';
            if (num >= 1000) return (num/1000).toFixed(1) + 'K';
            return num.toString();
        }

        // Share functions
        function shareChannel() {
            document.getElementById('shareModal').classList.add('active');
            document.getElementById('shareUrl').value = window.location.href;
        }

        function closeModal() {
            document.getElementById('shareModal').classList.remove('active');
        }

        function copyUrl() {
            const urlInput = document.getElementById('shareUrl');
            urlInput.select();
            document.execCommand('copy');
            
            // Show feedback
            const btn = urlInput.nextElementSibling;
            const originalText = btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-check"></i> Copied!';
            setTimeout(() => {
                btn.innerHTML = originalText;
            }, 2000);
        }

        function shareOnTwitter() {
            const url = encodeURIComponent(window.location.href);
            const text = encodeURIComponent('Check out this channel!');
            window.open(`https://twitter.com/intent/tweet?url=${url}&text=${text}`, '_blank');
        }

        function shareOnFacebook() {
            const url = encodeURIComponent(window.location.href);
            window.open(`https://www.facebook.com/sharer/sharer.php?u=${url}`, '_blank');
        }

        function shareOnWhatsApp() {
            const url = encodeURIComponent(window.location.href);
            const text = encodeURIComponent('Check out this channel!');
            window.open(`https://api.whatsapp.com/send?text=${text}%20${url}`, '_blank');
        }

        function shareByEmail() {
            const url = encodeURIComponent(window.location.href);
            const subject = encodeURIComponent('Check out this channel!');
            const body = encodeURIComponent(`I thought you might like this channel: ${window.location.href}`);
            window.location.href = `mailto:?subject=${subject}&body=${body}`;
        }

        function reportChannel() {
            if (confirm('Are you sure you want to report this channel?')) {
                alert('Report submitted. We will review this channel.');
            }
        }

        // Close modal on outside click
        document.getElementById('shareModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeModal();
            }
        });

        // Close modal on escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeModal();
            }
        });

        // Smooth scroll for channel navigation
        document.querySelectorAll('.channel-nav a').forEach(link => {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                const target = this.getAttribute('href');
                if (target && target !== '#') {
                    const element = document.querySelector(target);
                    if (element) {
                        element.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    }
                }
                document.querySelectorAll('.channel-nav a').forEach(l => l.classList.remove('active'));
                this.classList.add('active');
            });
        });

        console.log('📺 Channel page loaded successfully!');
        console.log('💡 Features:');
        console.log('- Subscribe to channels');
        console.log('- Share channels on social media');
        console.log('- View channel videos');
        console.log('- Check subscriber stats');
        console.log('- Edit videos (for channel owners)');
    </script>

    <?php include 'includes/footer.php'; ?>
</body>
</html>