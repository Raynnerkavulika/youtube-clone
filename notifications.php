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

// Handle actions
$action = isset($_GET['action']) ? $_GET['action'] : '';
$notification_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Mark single notification as read
if ($action === 'mark_read' && $notification_id > 0) {
    markNotificationRead($notification_id, $user_id);
    header('Location: notifications.php');
    exit;
}

// Mark all as read
if ($action === 'mark_all_read') {
    markAllNotificationsRead($user_id);
    header('Location: notifications.php');
    exit;
}

// Delete notification
if ($action === 'delete' && $notification_id > 0) {
    $stmt = $pdo->prepare("DELETE FROM notifications WHERE id = ? AND user_id = ?");
    $stmt->execute([$notification_id, $user_id]);
    header('Location: notifications.php');
    exit;
}

// Get pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 20;
$offset = ($page - 1) * $limit;
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';

// Build filter condition
$filter_condition = '';
if ($filter !== 'all') {
    if ($filter === 'unread') {
        $filter_condition = "AND is_read = FALSE";
    } elseif ($filter === 'read') {
        $filter_condition = "AND is_read = TRUE";
    } elseif ($filter === 'subscription') {
        $filter_condition = "AND notification_type = 'new_subscriber'";
    } elseif ($filter === 'comment') {
        $filter_condition = "AND notification_type IN ('comment', 'reply')";
    } elseif ($filter === 'like') {
        $filter_condition = "AND notification_type = 'like_video'";
    } elseif ($filter === 'payment') {
        $filter_condition = "AND notification_type IN ('payment_received', 'payment_processed')";
    }
}

// Get notifications with pagination
$sql = "
    SELECT n.*, u.username, u.avatar, u.channel_name
    FROM notifications n
    LEFT JOIN users u ON n.from_user_id = u.id
    WHERE n.user_id = ? $filter_condition
    ORDER BY n.created_at DESC
    LIMIT {$limit} OFFSET {$offset}
";

$stmt = $pdo->prepare($sql);
$stmt->execute([$user_id]);
$notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get total count for pagination
$count_sql = "
    SELECT COUNT(*) as total 
    FROM notifications 
    WHERE user_id = ? $filter_condition
";
$count_stmt = $pdo->prepare($count_sql);
$count_stmt->execute([$user_id]);
$total_notifications = $count_stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
$total_pages = ceil($total_notifications / $limit);

// Get unread count
$unread_count = getUnreadNotificationCount($user_id);

// Get count by type for filtering
$type_counts = [];
$types = [
    'subscription' => "SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND notification_type = 'new_subscriber'",
    'comment' => "SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND notification_type IN ('comment', 'reply')",
    'like' => "SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND notification_type = 'like_video'",
    'payment' => "SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND notification_type IN ('payment_received', 'payment_processed')"
];

foreach ($types as $key => $query) {
    $stmt = $pdo->prepare($query);
    $stmt->execute([$user_id]);
    $type_counts[$key] = $stmt->fetch(PDO::FETCH_ASSOC)['count'] ?? 0;
}

// Helper function
if (!function_exists('safeHtml')) {
    function safeHtml($string) {
        return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
    }
}

function getNotificationIcon($type) {
    $icons = [
        'new_subscriber' => 'fa-user-plus',
        'new_video' => 'fa-video',
        'comment' => 'fa-comment',
        'reply' => 'fa-reply',
        'like_video' => 'fa-heart',
        'like_comment' => 'fa-heart',
        'video_mentioned' => 'fa-at',
        'payment_received' => 'fa-money-bill-wave',
        'payment_processed' => 'fa-check-circle',
        'account_verified' => 'fa-check-circle',
        'video_approved' => 'fa-check',
        'video_rejected' => 'fa-times-circle',
        'milestone' => 'fa-trophy'
    ];
    return $icons[$type] ?? 'fa-bell';
}

function getNotificationColor($type) {
    $colors = [
        'new_subscriber' => '#00b894',
        'new_video' => '#0984e3',
        'comment' => '#fdcb6e',
        'reply' => '#6c5ce7',
        'like_video' => '#e17055',
        'like_comment' => '#00b894',
        'video_mentioned' => '#00cec9',
        'payment_received' => '#00b894',
        'payment_processed' => '#00b894',
        'account_verified' => '#00b894',
        'video_approved' => '#00b894',
        'video_rejected' => '#d63031',
        'milestone' => '#fdcb6e'
    ];
    return $colors[$type] ?? '#636e72';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications - RayTube</title>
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

        .notifications-container {
            max-width: 1000px;
            margin: 0 auto;
            padding: 2rem;
        }

        .notifications-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            flex-wrap: wrap;
            gap: 1rem;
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

        .notifications-header .header-left {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .notifications-header .header-icon {
            display: inline-block;
            background: var(--primary-gradient);
            padding: 0.8rem 1rem;
            border-radius: 12px;
            box-shadow: 0 10px 20px rgba(0, 184, 148, 0.2);
        }

        .notifications-header .header-icon i {
            font-size: 1.8rem;
            color: #FFFFFF;
        }

        .notifications-header h1 {
            font-size: 2rem;
            font-weight: 800;
            color: #0A0A0A;
        }

        .notifications-header h1 .highlight {
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .notifications-header .unread-badge {
            background: var(--primary-gradient);
            color: #FFFFFF;
            padding: 0.2rem 0.8rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            box-shadow: 0 4px 10px rgba(0, 184, 148, 0.3);
        }

        .notifications-header .unread-badge i {
            margin-right: 0.3rem;
        }

        .notifications-header .header-actions {
            display: flex;
            gap: 0.8rem;
            flex-wrap: wrap;
        }

        .btn-action {
            padding: 0.6rem 1.2rem;
            border-radius: 10px;
            border: 1px solid #E5E5E5;
            background: #FFFFFF;
            color: #0A0A0A;
            cursor: pointer;
            font-size: 0.9rem;
            font-weight: 500;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-action i {
            font-size: 1rem;
        }

        .btn-action:hover {
            background: #F5F5F5;
            border-color: #CCCCCC;
            transform: translateY(-2px);
        }

        .btn-action.primary {
            background: var(--primary-gradient);
            color: #FFFFFF;
            border: none;
        }

        .btn-action.primary:hover {
            box-shadow: 0 10px 20px rgba(0, 184, 148, 0.3);
            transform: translateY(-2px);
        }

        /* Filter Bar */
        .filter-bar {
            display: flex;
            gap: 0.5rem;
            margin-bottom: 2rem;
            flex-wrap: wrap;
            border-bottom: 2px solid #E5E5E5;
            padding-bottom: 0.8rem;
            animation: fadeIn 0.6s ease-out;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        .filter-bar .filter-btn {
            padding: 0.4rem 1.2rem;
            border: none;
            background: transparent;
            color: #606060;
            cursor: pointer;
            font-size: 0.9rem;
            font-weight: 500;
            border-radius: 20px;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .filter-bar .filter-btn i {
            font-size: 0.9rem;
        }

        .filter-bar .filter-btn:hover {
            background: #F0F0F0;
            color: #0A0A0A;
        }

        .filter-bar .filter-btn.active {
            background: var(--primary-gradient);
            color: #FFFFFF;
            box-shadow: 0 4px 15px rgba(0, 184, 148, 0.3);
        }

        .filter-bar .filter-btn .count {
            background: #F0F0F0;
            padding: 0.1rem 0.5rem;
            border-radius: 10px;
            font-size: 0.75rem;
            color: #606060;
            margin-left: 0.2rem;
        }

        .filter-bar .filter-btn.active .count {
            background: rgba(255,255,255,0.2);
            color: #FFFFFF;
        }

        /* Notification List */
        .notification-list {
            display: flex;
            flex-direction: column;
            gap: 0.8rem;
        }

        .notification-item {
            display: flex;
            align-items: flex-start;
            gap: 1.2rem;
            padding: 1.2rem 1.5rem;
            background: #FFFFFF;
            border-radius: 16px;
            border: 1px solid #E5E5E5;
            transition: all 0.3s ease;
            position: relative;
            animation: slideIn 0.4s ease-out;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateX(-20px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        .notification-item:hover {
            background: #FAFBFC;
            border-color: #CCCCCC;
            transform: translateX(5px);
        }

        .notification-item.unread {
            border-left: 4px solid var(--primary);
            background: #F8FFFC;
        }

        .notification-item.unread:hover {
            background: #F0FFF4;
        }

        .notification-item .notification-avatar-wrapper {
            position: relative;
            flex-shrink: 0;
        }

        .notification-item .notification-avatar-wrapper .notification-icon {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            color: #FFFFFF;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
        }

        .notification-item .notification-avatar-wrapper .online-dot {
            position: absolute;
            bottom: 2px;
            right: 2px;
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background: var(--primary);
            border: 2px solid #FFFFFF;
        }

        .notification-avatar {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            overflow: hidden;
            background: var(--primary-gradient);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #FFFFFF;
            font-weight: bold;
            font-size: 1.1rem;
            flex-shrink: 0;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 4px 10px rgba(0, 184, 148, 0.2);
        }

        .notification-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .notification-avatar:hover {
            transform: scale(1.05);
            box-shadow: 0 8px 20px rgba(0, 184, 148, 0.3);
        }

        .notification-item .notification-content {
            flex: 1;
            min-width: 0;
        }

        .notification-item .notification-content .notification-message {
            color: #0A0A0A;
            font-size: 0.95rem;
            line-height: 1.6;
        }

        .notification-item .notification-content .notification-message strong {
            font-weight: 600;
            color: var(--primary-dark);
        }

        .notification-item .notification-content .notification-message .highlight {
            color: var(--primary);
            font-weight: 500;
        }

        .notification-item .notification-content .notification-message .message-text {
            color: #333333;
        }

        .notification-item .notification-content .notification-time {
            color: #888888;
            font-size: 0.8rem;
            margin-top: 0.4rem;
            display: flex;
            align-items: center;
            gap: 0.8rem;
        }

        .notification-item .notification-content .notification-time i {
            margin-right: 0.2rem;
        }

        .notification-item .notification-content .notification-time .read-status {
            display: inline-block;
            width: 8px;
            height: 8px;
            background: var(--primary);
            border-radius: 50%;
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }

        .notification-item .notification-content .notification-time .read-status.read {
            background: #E5E5E5;
            animation: none;
        }

        .notification-item .notification-actions {
            display: flex;
            gap: 0.3rem;
            flex-shrink: 0;
            align-items: center;
        }

        .notification-item .notification-actions .action-btn {
            width: 34px;
            height: 34px;
            border: none;
            background: transparent;
            border-radius: 50%;
            cursor: pointer;
            color: #888888;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.9rem;
        }

        .notification-item .notification-actions .action-btn:hover {
            background: #F0F0F0;
            color: #0A0A0A;
            transform: scale(1.1);
        }

        .notification-item .notification-actions .action-btn.delete:hover {
            background: #FFEBEE;
            color: #DC3545;
        }

        .notification-item .notification-actions .action-btn.mark-read:hover {
            background: #E6F9F1;
            color: var(--primary);
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            background: #FFFFFF;
            border-radius: 16px;
            border: 1px solid #E5E5E5;
            animation: fadeIn 0.5s ease-out;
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

        /* Toast Notification */
        .toast {
            position: fixed;
            bottom: 2rem;
            right: 2rem;
            background: #FFFFFF;
            padding: 1rem 1.5rem;
            border-radius: 12px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.15);
            border: 1px solid #E5E5E5;
            transform: translateY(100px);
            opacity: 0;
            transition: all 0.4s ease;
            z-index: 1000;
            max-width: 400px;
        }

        .toast.show {
            transform: translateY(0);
            opacity: 1;
        }

        .toast .toast-content {
            display: flex;
            align-items: center;
            gap: 0.8rem;
        }

        .toast .toast-content .toast-icon {
            width: 40px;
            height: 40px;
            background: var(--primary-gradient);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #FFFFFF;
            font-size: 1.2rem;
            flex-shrink: 0;
        }

        .toast .toast-content .toast-message {
            color: #0A0A0A;
            font-weight: 500;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .notifications-container {
                padding: 1rem;
            }

            .notifications-header {
                flex-direction: column;
                align-items: stretch;
            }

            .notifications-header .header-left {
                justify-content: center;
            }

            .notifications-header .header-actions {
                justify-content: stretch;
            }

            .notifications-header .header-actions .btn-action {
                flex: 1;
                justify-content: center;
            }

            .filter-bar {
                overflow-x: auto;
                flex-wrap: nowrap;
                padding-bottom: 0.8rem;
                gap: 0.3rem;
            }

            .filter-bar .filter-btn {
                white-space: nowrap;
                font-size: 0.8rem;
                padding: 0.3rem 0.8rem;
            }

            .notification-item {
                flex-wrap: wrap;
                padding: 1rem;
            }

            .notification-item .notification-actions {
                width: 100%;
                justify-content: flex-end;
                margin-top: 0.5rem;
                padding-top: 0.5rem;
                border-top: 1px solid #F0F0F0;
            }

            .notification-item .notification-content .notification-message {
                font-size: 0.9rem;
            }

            .toast {
                bottom: 1rem;
                right: 1rem;
                left: 1rem;
                max-width: none;
            }
        }

        @media (max-width: 480px) {
            .notifications-header h1 {
                font-size: 1.5rem;
            }

            .notifications-header .header-icon i {
                font-size: 1.4rem;
            }

            .notification-item .notification-avatar-wrapper .notification-icon {
                width: 40px;
                height: 40px;
                font-size: 1rem;
            }

            .notification-avatar {
                width: 40px;
                height: 40px;
                font-size: 0.9rem;
            }

            .filter-bar .filter-btn {
                font-size: 0.75rem;
                padding: 0.2rem 0.6rem;
            }
        }
    </style>
</head>
<body>
    <?php include 'includes/navbar.php'; ?>

    <div class="notifications-container">
        <!-- Header -->
        <div class="notifications-header">
            <div class="header-left">
                <div class="header-icon">
                    <i class="fas fa-bell"></i>
                </div>
                <h1><span class="highlight">Notifications</span></h1>
                <?php if ($unread_count > 0): ?>
                    <span class="unread-badge">
                        <i class="fas fa-circle"></i> <?= $unread_count ?> new
                    </span>
                <?php endif; ?>
            </div>
            <div class="header-actions">
                <?php if ($unread_count > 0): ?>
                    <a href="?action=mark_all_read" class="btn-action primary">
                        <i class="fas fa-check-double"></i> Mark All as Read
                    </a>
                <?php endif; ?>
                <a href="settings.php?tab=notifications" class="btn-action">
                    <i class="fas fa-cog"></i> Settings
                </a>
            </div>
        </div>

        <!-- Filter Bar -->
        <div class="filter-bar">
            <a href="?filter=all" class="filter-btn <?= $filter === 'all' ? 'active' : '' ?>">
                <i class="fas fa-list"></i> All <span class="count"><?= $total_notifications ?></span>
            </a>
            <a href="?filter=unread" class="filter-btn <?= $filter === 'unread' ? 'active' : '' ?>">
                <i class="fas fa-envelope"></i> Unread <span class="count"><?= $unread_count ?></span>
            </a>
            <a href="?filter=read" class="filter-btn <?= $filter === 'read' ? 'active' : '' ?>">
                <i class="fas fa-check-circle"></i> Read
            </a>
            <a href="?filter=subscription" class="filter-btn <?= $filter === 'subscription' ? 'active' : '' ?>">
                <i class="fas fa-user-plus"></i> Subscriptions <span class="count"><?= $type_counts['subscription'] ?></span>
            </a>
            <a href="?filter=comment" class="filter-btn <?= $filter === 'comment' ? 'active' : '' ?>">
                <i class="fas fa-comment"></i> Comments <span class="count"><?= $type_counts['comment'] ?></span>
            </a>
            <a href="?filter=like" class="filter-btn <?= $filter === 'like' ? 'active' : '' ?>">
                <i class="fas fa-heart"></i> Likes <span class="count"><?= $type_counts['like'] ?></span>
            </a>
            <a href="?filter=payment" class="filter-btn <?= $filter === 'payment' ? 'active' : '' ?>">
                <i class="fas fa-money-bill-wave"></i> Payments <span class="count"><?= $type_counts['payment'] ?></span>
            </a>
        </div>

        <!-- Notification List -->
        <?php if (!empty($notifications)): ?>
            <div class="notification-list">
                <?php foreach ($notifications as $notification): ?>
                    <div class="notification-item <?= $notification['is_read'] ? '' : 'unread' ?>" 
                         id="notification-<?= $notification['id'] ?>">
                        
                        <!-- Avatar / Icon -->
                        <?php if ($notification['from_user_id']): ?>
                            <div class="notification-avatar" 
                                 onclick="window.location.href='channel.php?id=<?= $notification['from_user_id'] ?>'"
                                 title="<?= safeHtml($notification['username'] ?? 'User') ?>">
                                <?php if (!empty($notification['avatar'])): ?>
                                    <img src="assets/uploads/avatars/<?= safeHtml($notification['avatar']) ?>" alt="Avatar">
                                <?php else: ?>
                                    <?= strtoupper(substr($notification['username'] ?? 'U', 0, 1)) ?>
                                <?php endif; ?>
                            </div>
                        <?php else: ?>
                            <div class="notification-avatar-wrapper">
                                <div class="notification-icon" style="background: <?= getNotificationColor($notification['notification_type']) ?>;">
                                    <i class="fas <?= getNotificationIcon($notification['notification_type']) ?>"></i>
                                </div>
                            </div>
                        <?php endif; ?>
                        
                        <!-- Content -->
                        <div class="notification-content">
                            <div class="notification-message">
                                <?php if ($notification['from_user_id']): ?>
                                    <strong><?= safeHtml($notification['username'] ?? 'Someone') ?></strong>
                                <?php endif; ?>
                                <span class="message-text"><?= safeHtml($notification['message']) ?></span>
                            </div>
                            <div class="notification-time">
                                <i class="far fa-clock"></i> <?= time_ago($notification['created_at']) ?>
                                <?php if (!$notification['is_read']): ?>
                                    <span class="read-status"></span>
                                <?php else: ?>
                                    <span class="read-status read"></span>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <!-- Actions -->
                        <div class="notification-actions">
                            <?php if (!$notification['is_read']): ?>
                                <a href="?action=mark_read&id=<?= $notification['id'] ?>" 
                                   class="action-btn mark-read" title="Mark as read">
                                    <i class="fas fa-check"></i>
                                </a>
                            <?php endif; ?>
                            <?php if ($notification['link']): ?>
                                <a href="<?= safeHtml($notification['link']) ?>" 
                                   class="action-btn" title="View">
                                    <i class="fas fa-eye"></i>
                                </a>
                            <?php endif; ?>
                            <button class="action-btn delete" 
                                    onclick="deleteNotification(<?= $notification['id'] ?>)"
                                    title="Delete">
                                <i class="fas fa-trash-alt"></i>
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                        <a href="?page=<?= $page - 1 ?>&filter=<?= $filter ?>">
                            <i class="fas fa-chevron-left"></i> Previous
                        </a>
                    <?php endif; ?>
                    
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <?php if ($i == $page): ?>
                            <span class="active"><?= $i ?></span>
                        <?php else: ?>
                            <a href="?page=<?= $i ?>&filter=<?= $filter ?>"><?= $i ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    
                    <?php if ($page < $total_pages): ?>
                        <a href="?page=<?= $page + 1 ?>&filter=<?= $filter ?>">
                            Next <i class="fas fa-chevron-right"></i>
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <!-- Empty State -->
            <div class="empty-state">
                <div class="empty-icon">
                    <i class="fas fa-bell-slash"></i>
                </div>
                <?php if ($filter === 'unread'): ?>
                    <h3>All Caught Up!</h3>
                    <p>You have no unread notifications. <i class="fas fa-smile" style="color: var(--primary);"></i></p>
                <?php else: ?>
                    <h3>No Notifications Yet</h3>
                    <p>When you get notifications, they'll appear here.</p>
                    <p style="margin-top: 0.5rem; color: #888888; font-size: 0.9rem;">
                        <i class="fas fa-lightbulb" style="color: var(--primary);"></i> 
                        Subscribe to channels, comment on videos, and engage with the community!
                    </p>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Toast Notification -->
    <div class="toast" id="toast">
        <div class="toast-content">
            <div class="toast-icon">
                <i class="fas fa-check"></i>
            </div>
            <span class="toast-message" id="toastMessage">Action completed successfully!</span>
        </div>
    </div>

    <script>
        // Delete notification
        function deleteNotification(id) {
            if (confirm('Are you sure you want to delete this notification?')) {
                window.location.href = '?action=delete&id=' + id;
            }
        }

        // Show toast message
        function showToast(message) {
            const toast = document.getElementById('toast');
            const toastMessage = document.getElementById('toastMessage');
            toastMessage.textContent = message;
            toast.classList.add('show');
            setTimeout(() => {
                toast.classList.remove('show');
            }, 3000);
        }

        // Auto-refresh notifications every 30 seconds
        let refreshInterval = setInterval(() => {
            fetch('api/get-notification-count.php')
            .then(response => response.json())
            .then(data => {
                if (data.unread_count > 0) {
                    const badge = document.querySelector('.unread-badge');
                    if (badge) {
                        badge.innerHTML = `<i class="fas fa-circle"></i> ${data.unread_count} new`;
                    } else {
                        const headerLeft = document.querySelector('.header-left');
                        if (headerLeft) {
                            const newBadge = document.createElement('span');
                            newBadge.className = 'unread-badge';
                            newBadge.innerHTML = `<i class="fas fa-circle"></i> ${data.unread_count} new`;
                            headerLeft.appendChild(newBadge);
                        }
                    }
                }
            })
            .catch(() => {});
        }, 30000);

        // Stop auto-refresh when user leaves page
        window.addEventListener('beforeunload', function() {
            clearInterval(refreshInterval);
        });

        // Keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            // 'r' key - mark all as read
            if (e.key === 'r' && e.ctrlKey) {
                e.preventDefault();
                if (confirm('Mark all notifications as read?')) {
                    window.location.href = '?action=mark_all_read';
                }
            }
        });

        console.log('🔔 Notifications page loaded successfully!');
        console.log('💡 Tips:');
        console.log('- Use filters to find specific notifications');
        console.log('- Click the bell icon to mark as read');
        console.log('- Press Ctrl+R to mark all as read');
    </script>

    <?php include 'includes/footer.php'; ?>
</body>
</html>