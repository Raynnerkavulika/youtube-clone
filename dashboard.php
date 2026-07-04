<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
if (!isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$user = getUserById($user_id);

// Get channel statistics
$subscriber_count = getSubscriberCount($user_id);
$total_videos = getUserVideoCount($user_id);
$total_views = $user['total_views'] ?? 0;
$total_likes = 0;
$total_comments = 0;

// Get all videos for this user
$videos = getChannelVideos($user_id, 100, 0);

// Calculate totals
foreach ($videos as $video) {
    $total_likes += $video['likes'] ?? 0;
    $total_comments += $video['comments_count'] ?? 0;
}

// Calculate earnings
$earnings = calculateEarnings($user_id);
$is_eligible = checkEligibility($user_id);

// Get recent videos (last 5)
$recent_videos = array_slice($videos, 0, 5);

// Get payment history
$payment_history = getPaymentHistory($user_id, 5);

// Get notification count
$notification_count = getUnreadNotificationCount($user_id);

// Helper function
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

// Get current month's stats
$current_month = date('Y-m');
$monthly_views = 0;
$monthly_videos = 0;

foreach ($videos as $video) {
    if (strpos($video['created_at'] ?? '', $current_month) === 0) {
        $monthly_videos++;
        $monthly_views += $video['views'] ?? 0;
    }
}

// Calculate growth percentages (mock data - in production you'd calculate from previous month)
$view_growth = 12.5;
$subscriber_growth = 8.3;
$earning_growth = 15.7;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - RayTube</title>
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

        /* Dashboard Styles */
        .dashboard-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 2rem;
        }

        .dashboard-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2.5rem;
            flex-wrap: wrap;
            gap: 1.5rem;
            animation: slideDown 0.5s ease-out;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .dashboard-header .header-left {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .dashboard-header .header-icon {
            display: inline-block;
            background: var(--primary-gradient);
            padding: 0.8rem 1rem;
            border-radius: 14px;
            box-shadow: 0 10px 20px rgba(0, 184, 148, 0.2);
        }

        .dashboard-header .header-icon i {
            font-size: 1.8rem;
            color: #FFFFFF;
        }

        .dashboard-header .header-text h1 {
            font-size: 2rem;
            font-weight: 800;
            color: #0A0A0A;
            letter-spacing: -0.5px;
        }

        .dashboard-header .header-text h1 .highlight {
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .dashboard-header .header-text .welcome-text {
            color: #606060;
            font-size: 0.95rem;
        }

        .dashboard-header .header-text .welcome-text strong {
            color: var(--primary-dark);
        }

        .dashboard-actions {
            display: flex;
            gap: 0.8rem;
            flex-wrap: wrap;
        }

        .btn-dashboard {
            padding: 0.7rem 1.5rem;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.95rem;
        }

        .btn-dashboard i {
            font-size: 1rem;
        }

        .btn-dashboard.primary {
            background: var(--primary-gradient);
            color: #FFFFFF;
            border: none;
            box-shadow: 0 4px 15px rgba(0, 184, 148, 0.3);
        }

        .btn-dashboard.primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(0, 184, 148, 0.4);
        }

        .btn-dashboard.secondary {
            background: #F1F1F1;
            color: #0A0A0A;
            border: 1px solid #E5E5E5;
        }

        .btn-dashboard.secondary:hover {
            background: #E5E5E5;
            transform: translateY(-2px);
        }

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2.5rem;
        }

        .stat-card {
            background: #FFFFFF;
            border-radius: 16px;
            padding: 1.5rem;
            box-shadow: 0 2px 15px rgba(0,0,0,0.06);
            border: 1px solid #E5E5E5;
            transition: all 0.4s ease;
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--primary-gradient);
            opacity: 0;
            transition: opacity 0.4s ease;
        }

        .stat-card:hover::before {
            opacity: 1;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(0, 184, 148, 0.12);
            border-color: var(--primary);
        }

        .stat-card .stat-icon {
            display: inline-block;
            background: #E6F9F1;
            padding: 0.5rem 0.6rem;
            border-radius: 10px;
            margin-bottom: 0.8rem;
        }

        .stat-card .stat-icon i {
            font-size: 1.5rem;
            color: var(--primary);
        }

        .stat-card .stat-value {
            font-size: 2rem;
            font-weight: 700;
            color: #0A0A0A;
            margin-bottom: 0.2rem;
        }

        .stat-card .stat-label {
            color: #606060;
            font-size: 0.9rem;
            font-weight: 500;
        }

        .stat-card .stat-change {
            font-size: 0.8rem;
            font-weight: 600;
            margin-top: 0.5rem;
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            padding: 0.2rem 0.8rem;
            border-radius: 20px;
        }

        .stat-card .stat-change.positive {
            color: var(--primary-dark);
            background: #E6F9F1;
        }

        .stat-card .stat-change.negative {
            color: #DC3545;
            background: #FFEBEE;
        }

        /* Dashboard Layout */
        .dashboard-row {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 2rem;
            margin-bottom: 2rem;
        }

        .dashboard-card {
            background: #FFFFFF;
            border-radius: 16px;
            padding: 1.5rem;
            box-shadow: 0 2px 15px rgba(0,0,0,0.06);
            border: 1px solid #E5E5E5;
            transition: all 0.3s ease;
        }

        .dashboard-card:hover {
            box-shadow: 0 8px 30px rgba(0, 184, 148, 0.08);
            border-color: var(--primary-light);
        }

        .dashboard-card .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .dashboard-card .card-header h3 {
            font-size: 1.1rem;
            font-weight: 600;
            color: #0A0A0A;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .dashboard-card .card-header h3 i {
            color: var(--primary);
        }

        .dashboard-card .card-header a {
            color: var(--primary);
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 500;
            transition: color 0.3s ease;
            display: flex;
            align-items: center;
            gap: 0.3rem;
        }

        .dashboard-card .card-header a:hover {
            color: var(--primary-dark);
            text-decoration: underline;
        }

        /* Recent Videos List */
        .video-list-item {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 0.8rem 0.5rem;
            border-bottom: 1px solid #F5F5F5;
            cursor: pointer;
            transition: all 0.3s ease;
            border-radius: 8px;
        }

        .video-list-item:hover {
            background: #F8FFFC;
            padding-left: 1rem;
            transform: translateX(5px);
        }

        .video-list-item:last-child {
            border-bottom: none;
        }

        .video-list-item .video-thumb-small {
            width: 120px;
            height: 68px;
            border-radius: 8px;
            background: #F1F1F1;
            overflow: hidden;
            flex-shrink: 0;
        }

        .video-list-item .video-thumb-small img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .video-list-item .video-info {
            flex: 1;
            min-width: 0;
        }

        .video-list-item .video-info .video-title {
            font-weight: 500;
            color: #0A0A0A;
            font-size: 0.95rem;
            display: -webkit-box;
            -webkit-line-clamp: 1;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .video-list-item .video-info .video-meta {
            color: #888888;
            font-size: 0.8rem;
        }

        .video-list-item .video-info .video-meta i {
            margin-right: 0.2rem;
        }

        .video-list-item .video-stats {
            text-align: right;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .video-list-item .video-stats .views {
            font-weight: 600;
            color: #0A0A0A;
            font-size: 0.9rem;
        }

        .video-list-item .video-stats .date {
            color: #888888;
            font-size: 0.8rem;
        }

        /* Edit Button for Video */
        .btn-edit-video {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: transparent;
            color: #888888;
            text-decoration: none;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
        }

        .btn-edit-video:hover {
            background: #E6F9F1;
            color: var(--primary);
            transform: scale(1.1);
        }

        .btn-edit-video i {
            font-size: 0.9rem;
        }

        /* Eligibility Card */
        .eligibility-card {
            background: linear-gradient(135deg, #F8FFFC 0%, #E6F9F1 100%);
            border: 1px solid var(--primary-light);
            border-radius: 16px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            transition: all 0.3s ease;
        }

        .eligibility-card:hover {
            box-shadow: 0 8px 25px rgba(0, 184, 148, 0.12);
        }

        .eligibility-card .eligibility-title {
            font-weight: 700;
            color: var(--primary-dark);
            margin-bottom: 0.5rem;
            font-size: 1.1rem;
        }

        .eligibility-card .eligibility-title i {
            margin-right: 0.5rem;
        }

        .eligibility-card .eligibility-progress {
            margin: 1rem 0;
        }

        .eligibility-card .eligibility-progress .progress-bar {
            height: 8px;
            background: #E5E5E5;
            border-radius: 4px;
            overflow: hidden;
        }

        .eligibility-card .eligibility-progress .progress-bar .progress-fill {
            height: 100%;
            background: var(--primary-gradient);
            border-radius: 4px;
            transition: width 1.2s ease;
        }

        .eligibility-card .eligibility-progress .progress-labels {
            display: flex;
            justify-content: space-between;
            font-size: 0.8rem;
            color: #606060;
            margin-top: 0.3rem;
        }

        .eligibility-card .eligibility-status {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.6rem 1rem;
            border-radius: 10px;
            margin-top: 1rem;
            font-weight: 500;
        }

        .eligibility-card .eligibility-status.eligible {
            background: #E6F9F1;
            color: var(--primary-dark);
        }

        .eligibility-card .eligibility-status.eligible i {
            color: var(--primary);
        }

        .eligibility-card .eligibility-status.not-eligible {
            background: #FFF5F5;
            color: #DC3545;
        }

        .eligibility-card .eligibility-status.not-eligible i {
            color: #DC3545;
        }

        /* Payment History */
        .payment-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.8rem 0.5rem;
            border-bottom: 1px solid #F5F5F5;
            border-radius: 8px;
            transition: all 0.3s ease;
        }

        .payment-item:hover {
            background: #F8FFFC;
            padding-left: 1rem;
        }

        .payment-item:last-child {
            border-bottom: none;
        }

        .payment-item .payment-info .payment-amount {
            font-weight: 600;
            color: #0A0A0A;
        }

        .payment-item .payment-info .payment-date {
            color: #888888;
            font-size: 0.85rem;
        }

        .payment-item .payment-status {
            padding: 0.2rem 0.8rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
        }

        .payment-item .payment-status.completed {
            background: #E6F9F1;
            color: var(--primary-dark);
        }

        .payment-item .payment-status.pending {
            background: #FFF3E0;
            color: #E65100;
        }

        .payment-item .payment-status.failed {
            background: #FFEBEE;
            color: #DC3545;
        }

        /* Quick Actions */
        .quick-actions {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0.8rem;
        }

        .quick-action-btn {
            padding: 1.2rem 0.8rem;
            background: #F8FFFC;
            border: 1px solid #E5E5E5;
            border-radius: 12px;
            text-decoration: none;
            color: #0A0A0A;
            text-align: center;
            transition: all 0.3s ease;
        }

        .quick-action-btn i {
            font-size: 1.8rem;
            display: block;
            margin-bottom: 0.5rem;
            color: var(--primary);
            transition: all 0.3s ease;
        }

        .quick-action-btn .action-label {
            font-size: 0.85rem;
            font-weight: 500;
        }

        .quick-action-btn:hover {
            background: var(--primary-gradient);
            color: #FFFFFF;
            border-color: var(--primary);
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0, 184, 148, 0.25);
        }

        .quick-action-btn:hover i {
            color: #FFFFFF;
        }

        /* My Videos Button */
        .my-videos-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.6rem 1.2rem;
            background: #0A0A0A;
            color: #FFFFFF;
            border: none;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
            font-size: 0.9rem;
        }

        .my-videos-btn:hover {
            background: #1A1A1A;
            transform: translateY(-2px);
        }

        /* Tips Grid */
        .tips-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }

        .tip-item {
            padding: 1rem;
            background: #F8FFFC;
            border-radius: 12px;
            border: 1px solid #E5E5E5;
            transition: all 0.3s ease;
        }

        .tip-item:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(0, 184, 148, 0.08);
            border-color: var(--primary-light);
        }

        .tip-item .tip-icon {
            font-size: 1.5rem;
            margin-bottom: 0.3rem;
            display: block;
        }

        .tip-item h4 {
            font-weight: 600;
            color: #0A0A0A;
            margin-bottom: 0.2rem;
            font-size: 0.95rem;
        }

        .tip-item p {
            color: #888888;
            font-size: 0.85rem;
            margin: 0;
        }

        /* Responsive */
        @media (max-width: 1024px) {
            .dashboard-row {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            .dashboard-container {
                padding: 1rem;
            }

            .dashboard-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }

            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 1rem;
            }

            .stat-card .stat-value {
                font-size: 1.5rem;
            }

            .quick-actions {
                grid-template-columns: 1fr 1fr;
            }

            .tips-grid {
                grid-template-columns: 1fr;
            }

            .video-list-item {
                flex-wrap: wrap;
            }

            .video-list-item .video-thumb-small {
                width: 80px;
                height: 45px;
            }

            .video-list-item .video-stats {
                text-align: left;
                width: 100%;
                margin-left: 0;
            }

            .dashboard-header .header-left {
                width: 100%;
            }

            .dashboard-actions {
                width: 100%;
                justify-content: stretch;
            }

            .dashboard-actions .btn-dashboard {
                flex: 1;
                justify-content: center;
            }
        }

        @media (max-width: 480px) {
            .stats-grid {
                grid-template-columns: 1fr 1fr;
                gap: 0.8rem;
            }

            .stat-card {
                padding: 1rem;
            }

            .stat-card .stat-value {
                font-size: 1.2rem;
            }

            .quick-actions {
                grid-template-columns: 1fr;
            }

            .dashboard-card {
                padding: 1rem;
            }

            .dashboard-header .header-text h1 {
                font-size: 1.5rem;
            }

            .dashboard-header .header-icon i {
                font-size: 1.4rem;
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
        .fade-in-up-d4 { animation-delay: 0.4s; }
    </style>
</head>
<body>
    <?php include 'includes/navbar.php'; ?>

    <div class="dashboard-container">
        <!-- Dashboard Header -->
        <div class="dashboard-header">
            <div class="header-left">
                <div class="header-icon">
                    <i class="fas fa-chart-pie"></i>
                </div>
                <div class="header-text">
                    <h1><span class="highlight">Dashboard</span></h1>
                    <p class="welcome-text">
                        <i class="fas fa-hand-wave" style="color: var(--primary);"></i> Welcome back, <strong><?= safeHtml($user['channel_name'] ?? $user['username']) ?></strong>! 
                        Here's what's happening with your channel.
                    </p>
                </div>
            </div>
            <div class="dashboard-actions">
                <a href="upload.php" class="btn-dashboard primary">
                    <i class="fas fa-upload"></i> Upload Video
                </a>
                <a href="my-videos.php" class="my-videos-btn">
                    <i class="fas fa-video"></i> My Videos
                </a>
                <a href="channel.php?id=<?= $user_id ?>" class="btn-dashboard secondary">
                    <i class="fas fa-tv"></i> View Channel
                </a>
                <a href="settings.php" class="btn-dashboard secondary">
                    <i class="fas fa-cog"></i> Settings
                </a>
            </div>
        </div>

        <!-- Stats Grid -->
        <div class="stats-grid">
            <div class="stat-card fade-in-up fade-in-up-d1">
                <div class="stat-icon">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-value"><?= formatNumber($subscriber_count) ?></div>
                <div class="stat-label">Subscribers</div>
                <?php if ($subscriber_count > 0): ?>
                    <span class="stat-change positive">
                        <i class="fas fa-arrow-up"></i> <?= number_format($subscriber_growth, 1) ?>%
                    </span>
                <?php endif; ?>
            </div>
            <div class="stat-card fade-in-up fade-in-up-d2">
                <div class="stat-icon">
                    <i class="fas fa-video"></i>
                </div>
                <div class="stat-value"><?= number_format($total_videos) ?></div>
                <div class="stat-label">Videos</div>
                <?php if ($monthly_videos > 0): ?>
                    <span class="stat-change positive">
                        <i class="fas fa-arrow-up"></i> <?= $monthly_videos ?> this month
                    </span>
                <?php endif; ?>
            </div>
            <div class="stat-card fade-in-up fade-in-up-d3">
                <div class="stat-icon">
                    <i class="fas fa-eye"></i>
                </div>
                <div class="stat-value"><?= formatNumber($total_views) ?></div>
                <div class="stat-label">Total Views</div>
                <?php if ($monthly_views > 0): ?>
                    <span class="stat-change positive">
                        <i class="fas fa-arrow-up"></i> <?= formatNumber($monthly_views) ?> this month
                    </span>
                <?php endif; ?>
            </div>
            <div class="stat-card fade-in-up fade-in-up-d4">
                <div class="stat-icon">
                    <i class="fas fa-heart"></i>
                </div>
                <div class="stat-value"><?= formatNumber($total_likes) ?></div>
                <div class="stat-label">Total Likes</div>
            </div>
            <div class="stat-card fade-in-up fade-in-up-d1">
                <div class="stat-icon">
                    <i class="fas fa-comments"></i>
                </div>
                <div class="stat-value"><?= formatNumber($total_comments) ?></div>
                <div class="stat-label">Comments</div>
            </div>
            <div class="stat-card fade-in-up fade-in-up-d2">
                <div class="stat-icon">
                    <i class="fas fa-dollar-sign"></i>
                </div>
                <div class="stat-value">$<?= number_format($earnings, 2) ?></div>
                <div class="stat-label">Earnings</div>
                <?php if ($earnings > 0): ?>
                    <span class="stat-change positive">
                        <i class="fas fa-arrow-up"></i> <?= number_format($earning_growth, 1) ?>%
                    </span>
                <?php endif; ?>
            </div>
        </div>

        <!-- Dashboard Row -->
        <div class="dashboard-row">
            <!-- Recent Videos -->
            <div class="dashboard-card fade-in-up">
                <div class="card-header">
                    <h3><i class="fas fa-history"></i> Recent Videos</h3>
                    <a href="my-videos.php"><i class="fas fa-arrow-right"></i> View All</a>
                </div>
                
                <?php if (!empty($recent_videos)): ?>
                    <?php foreach ($recent_videos as $video): ?>
                        <div class="video-list-item" onclick="window.location.href='video.php?id=<?= $video['id'] ?>'">
                            <div class="video-thumb-small">
                                <img src="<?= safeHtml($video['thumbnail_url'] ?? 'assets/images/placeholder.jpg') ?>" 
                                     alt="<?= safeHtml($video['title'] ?? 'Video') ?>">
                            </div>
                            <div class="video-info">
                                <div class="video-title"><?= safeHtml($video['title'] ?? 'Untitled') ?></div>
                                <div class="video-meta">
                                    <i class="fas fa-eye"></i> <?= formatNumber($video['views'] ?? 0) ?> views
                                </div>
                            </div>
                            <div class="video-stats">
                                <div class="views"><?= formatNumber($video['views'] ?? 0) ?></div>
                                <div class="date"><?= time_ago($video['created_at'] ?? 'now') ?></div>
                                <a href="edit-video.php?id=<?= $video['id'] ?>" class="btn-edit-video" onclick="event.stopPropagation();" title="Edit Video">
                                    <i class="fas fa-edit"></i>
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div style="text-align: center; padding: 2.5rem 1rem; color: #888888;">
                        <i class="fas fa-video-slash" style="font-size: 2.5rem; display: block; margin-bottom: 0.5rem; color: var(--primary);"></i>
                        <p style="font-weight: 500;">You haven't uploaded any videos yet.</p>
                        <a href="upload.php" class="btn-dashboard primary" style="margin-top: 1rem; display: inline-block;">
                            <i class="fas fa-upload"></i> Upload Your First Video
                        </a>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Right Column -->
            <div>
                <!-- Eligibility Card -->
                <div class="eligibility-card fade-in-up">
                    <div class="eligibility-title">
                        <i class="fas fa-trophy"></i> Monetization Status
                    </div>
                    <p style="color: #606060; font-size: 0.9rem;">
                        <?php if ($is_eligible): ?>
                            <i class="fas fa-check-circle" style="color: var(--primary);"></i> Congratulations! You're eligible for monetization!
                        <?php else: ?>
                            <i class="fas fa-info-circle" style="color: var(--primary);"></i> Keep creating great content to reach monetization requirements.
                        <?php endif; ?>
                    </p>
                    
                    <div class="eligibility-progress">
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: <?= min(100, ($total_views / VIEWS_THRESHOLD) * 100) ?>%;"></div>
                        </div>
                        <div class="progress-labels">
                            <span><i class="fas fa-eye"></i> <?= formatNumber($total_views) ?> views</span>
                            <span>Target: <?= formatNumber(VIEWS_THRESHOLD) ?></span>
                        </div>
                    </div>
                    <div class="eligibility-progress">
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: <?= min(100, ($subscriber_count / SUBSCRIBERS_THRESHOLD) * 100) ?>%;"></div>
                        </div>
                        <div class="progress-labels">
                            <span><i class="fas fa-users"></i> <?= formatNumber($subscriber_count) ?> subscribers</span>
                            <span>Target: <?= formatNumber(SUBSCRIBERS_THRESHOLD) ?></span>
                        </div>
                    </div>
                    
                    <div class="eligibility-status <?= $is_eligible ? 'eligible' : 'not-eligible' ?>">
                        <?php if ($is_eligible): ?>
                            <i class="fas fa-check-circle"></i> Eligible for monetization
                        <?php else: ?>
                            <i class="fas fa-clock"></i> Not yet eligible
                        <?php endif; ?>
                    </div>
                    
                    <?php if ($is_eligible && $earnings >= MIN_PAYOUT): ?>
                        <a href="payments.php" class="btn-dashboard primary" style="width: 100%; text-align: center; margin-top: 1rem; justify-content: center;">
                            <i class="fas fa-money-bill-wave"></i> Request Payout ($<?= number_format($earnings, 2) ?>)
                        </a>
                    <?php endif; ?>
                </div>

                <!-- Payment History -->
                <div class="dashboard-card fade-in-up" style="margin-top: 1.5rem;">
                    <div class="card-header">
                        <h3><i class="fas fa-history"></i> Payment History</h3>
                        <a href="payments.php"><i class="fas fa-arrow-right"></i> View All</a>
                    </div>
                    
                    <?php if (!empty($payment_history)): ?>
                        <?php foreach ($payment_history as $payment): ?>
                            <div class="payment-item">
                                <div class="payment-info">
                                    <div class="payment-amount">$<?= number_format($payment['amount'], 2) ?></div>
                                    <div class="payment-date"><i class="far fa-calendar-alt"></i> <?= date('M d, Y', strtotime($payment['payment_date'])) ?></div>
                                </div>
                                <span class="payment-status <?= $payment['status'] ?>">
                                    <?= ucfirst($payment['status']) ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div style="text-align: center; padding: 1.5rem; color: #888888;">
                            <i class="fas fa-wallet" style="font-size: 2rem; display: block; margin-bottom: 0.5rem; color: var(--primary);"></i>
                            <p>No payment history yet.</p>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Quick Actions -->
                <div class="dashboard-card fade-in-up" style="margin-top: 1.5rem;">
                    <div class="card-header">
                        <h3><i class="fas fa-bolt"></i> Quick Actions</h3>
                    </div>
                    <div class="quick-actions">
                        <a href="upload.php" class="quick-action-btn">
                            <i class="fas fa-upload"></i>
                            <span class="action-label">Upload Video</span>
                        </a>
                        <a href="my-videos.php" class="quick-action-btn">
                            <i class="fas fa-video"></i>
                            <span class="action-label">My Videos</span>
                        </a>
                        <a href="channel.php?id=<?= $user_id ?>" class="quick-action-btn">
                            <i class="fas fa-tv"></i>
                            <span class="action-label">My Channel</span>
                        </a>
                        <a href="settings.php" class="quick-action-btn">
                            <i class="fas fa-cog"></i>
                            <span class="action-label">Settings</span>
                        </a>
                        <a href="analytics.php" class="quick-action-btn">
                            <i class="fas fa-chart-line"></i>
                            <span class="action-label">Analytics</span>
                        </a>
                        <a href="payments.php" class="quick-action-btn">
                            <i class="fas fa-wallet"></i>
                            <span class="action-label">Payments</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Bottom Section -->
        <div class="dashboard-row">
            <!-- Quick Tips -->
            <div class="dashboard-card fade-in-up">
                <div class="card-header">
                    <h3><i class="fas fa-lightbulb"></i> Tips for Growth</h3>
                </div>
                <div class="tips-grid">
                    <div class="tip-item">
                        <i class="fas fa-calendar-check tip-icon" style="color: var(--primary);"></i>
                        <h4>Post Consistently</h4>
                        <p>Upload on a regular schedule to keep your audience engaged.</p>
                    </div>
                    <div class="tip-item">
                        <i class="fas fa-image tip-icon" style="color: var(--primary);"></i>
                        <h4>Quality Thumbnails</h4>
                        <p>Eye-catching thumbnails increase click-through rates.</p>
                    </div>
                    <div class="tip-item">
                        <i class="fas fa-comment-dots tip-icon" style="color: var(--primary);"></i>
                        <h4>Engage with Comments</h4>
                        <p>Reply to comments to build a community.</p>
                    </div>
                    <div class="tip-item">
                        <i class="fas fa-share-alt tip-icon" style="color: var(--primary);"></i>
                        <h4>Share Your Content</h4>
                        <p>Promote your videos on social media platforms.</p>
                    </div>
                </div>
            </div>

            <!-- Notifications -->
            <div class="dashboard-card fade-in-up">
                <div class="card-header">
                    <h3><i class="fas fa-bell"></i> Notifications</h3>
                    <?php if ($notification_count > 0): ?>
                        <span style="background: var(--primary-gradient); color: #FFFFFF; padding: 0.1rem 0.8rem; border-radius: 20px; font-size: 0.8rem; font-weight: 600;">
                            <i class="fas fa-circle" style="font-size: 0.5rem; vertical-align: middle; margin-right: 0.3rem;"></i>
                            <?= $notification_count ?> new
                        </span>
                    <?php endif; ?>
                </div>
                
                <?php if ($notification_count > 0): ?>
                    <div style="padding: 0.8rem; background: #F8FFFC; border-radius: 10px; border: 1px solid #E5E5E5;">
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <span style="font-weight: 500;">You have <?= $notification_count ?> unread notifications</span>
                            <a href="notifications.php" style="color: var(--primary); text-decoration: none; font-size: 0.9rem; font-weight: 500;">
                                View All <i class="fas fa-arrow-right"></i>
                            </a>
                        </div>
                    </div>
                <?php endif; ?>
                
                <div style="margin-top: 1rem;">
                    <p style="color: #888888; font-size: 0.9rem;">
                        <?php if ($notification_count > 0): ?>
                            <i class="fas fa-bell" style="color: var(--primary);"></i> <?= $notification_count ?> unread notifications waiting for you.
                        <?php else: ?>
                            <i class="fas fa-check-circle" style="color: var(--primary);"></i> All caught up! No new notifications.
                        <?php endif; ?>
                    </p>
                </div>
                
                <?php if ($is_eligible && $earnings >= MIN_PAYOUT): ?>
                    <div style="margin-top: 1rem; padding: 1rem; background: #F8FFFC; border-radius: 12px; border: 1px solid var(--primary-light);">
                        <p style="color: var(--primary-dark); font-weight: 600;">
                            <i class="fas fa-money-bill-wave"></i> You have $<?= number_format($earnings, 2) ?> available for payout!
                        </p>
                        <a href="payments.php" style="color: var(--primary); text-decoration: none; font-weight: 500; font-size: 0.9rem;">
                            Request Payout <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>
</body>
</html>