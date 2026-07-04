<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
require_once 'admin-functions.php';

// Check admin authentication
require_once 'auth-check.php';

// Get statistics
$total_users = getTotalUsers();
$total_videos = getTotalVideos();
$total_comments = getTotalComments();
$total_reports = getTotalReports();
$pending_reports = getPendingReportsCount();
$recent_activities = getRecentActivities(10);

// Get monthly stats for chart
$monthly_stats = getMonthlyStats();

// Additional statistics
$total_subscribers = getTotalSubscribersAdmin();
$total_views = getTotalViewsAdmin();
$total_earnings = getTotalEarningsAdmin();
$pending_payouts = getPendingPayoutsCount();
$new_users_today = getNewUsersCount(1);
$new_videos_today = getNewVideosCount(1);
$new_comments_today = getNewCommentsCount(1);

// Get top videos
$top_videos = getVideoWithMostViews(5);

// Get top channels
$top_channels = getChannelWithMostSubscribers(5);

// Get recent reports
$recent_reports = getRecentReports(5);

// Get server info
$server_info = [
    'php_version' => phpversion(),
    'mysql_version' => $pdo->query("SELECT VERSION()")->fetchColumn(),
    'server_software' => $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown',
    'upload_max_filesize' => ini_get('upload_max_filesize'),
    'post_max_size' => ini_get('post_max_size'),
    'memory_limit' => ini_get('memory_limit'),
    'max_execution_time' => ini_get('max_execution_time') . 's',
];

// Helper function to format numbers
function formatNumber($num) {
    if ($num >= 1000000000) return number_format($num / 1000000000, 1) . 'B';
    if ($num >= 1000000) return number_format($num / 1000000, 1) . 'M';
    if ($num >= 1000) return number_format($num / 1000, 1) . 'K';
    return number_format($num);
}

// Get growth percentages (calculate from previous month)
function getGrowthPercentage($current, $previous) {
    if ($previous == 0) return $current > 0 ? 100 : 0;
    return round((($current - $previous) / $previous) * 100, 1);
}

// Get previous month stats
$prev_month_stats = getMonthlyStats();
$prev_month_keys = array_keys($prev_month_stats);
$current_month = end($prev_month_stats);
$previous_month = prev($prev_month_stats);

$user_growth = getGrowthPercentage($current_month['users'] ?? 0, $previous_month['users'] ?? 0);
$video_growth = getGrowthPercentage($current_month['videos'] ?? 0, $previous_month['videos'] ?? 0);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - RayTube</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/admin.css">
    <style>
        /* Additional Dashboard Styles */
        .dashboard-stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .stat-small-card {
            background: #FFFFFF;
            border-radius: 12px;
            padding: 1rem 1.2rem;
            border: 1px solid #E5E5E5;
            transition: all 0.3s ease;
        }

        .stat-small-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.06);
            border-color: var(--primary);
        }

        .stat-small-card .stat-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 0.3rem;
        }

        .stat-small-card .stat-header .stat-icon {
            font-size: 1.2rem;
            color: var(--primary);
        }

        .stat-small-card .stat-header .stat-change {
            font-size: 0.7rem;
            font-weight: 600;
            padding: 0.1rem 0.5rem;
            border-radius: 12px;
        }

        .stat-small-card .stat-header .stat-change.positive {
            color: #00a67e;
            background: #E6F9F1;
        }

        .stat-small-card .stat-header .stat-change.negative {
            color: #DC3545;
            background: #FFEBEE;
        }

        .stat-small-card .stat-value {
            font-size: 1.5rem;
            font-weight: 700;
            color: #0A0A0A;
        }

        .stat-small-card .stat-label {
            color: #888888;
            font-size: 0.8rem;
        }

        .stat-small-card .stat-label i {
            margin-right: 0.2rem;
            color: var(--primary);
        }

        .dashboard-row-3 {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 2rem;
            margin-bottom: 2rem;
        }

        .top-list-item {
            display: flex;
            align-items: center;
            gap: 0.8rem;
            padding: 0.5rem 0;
            border-bottom: 1px solid #F5F5F5;
            transition: all 0.3s ease;
        }

        .top-list-item:hover {
            padding-left: 0.5rem;
            background: #F8FFFC;
            border-radius: 8px;
        }

        .top-list-item .rank {
            width: 28px;
            height: 28px;
            border-radius: 50%;
            background: #F0F0F0;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 0.8rem;
            color: #606060;
            flex-shrink: 0;
        }

        .top-list-item .rank.gold { background: #FFD700; color: #0A0A0A; }
        .top-list-item .rank.silver { background: #C0C0C0; color: #0A0A0A; }
        .top-list-item .rank.bronze { background: #CD7F32; color: #FFFFFF; }

        .top-list-item .item-info {
            flex: 1;
            min-width: 0;
        }

        .top-list-item .item-info .item-title {
            font-weight: 500;
            color: #0A0A0A;
            font-size: 0.9rem;
            display: -webkit-box;
            -webkit-line-clamp: 1;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .top-list-item .item-info .item-meta {
            color: #888888;
            font-size: 0.8rem;
        }

        .top-list-item .item-value {
            font-weight: 600;
            color: var(--primary-dark);
            font-size: 0.9rem;
            white-space: nowrap;
        }

        .server-info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0.5rem;
        }

        .server-info-item {
            display: flex;
            justify-content: space-between;
            padding: 0.3rem 0;
            border-bottom: 1px solid #F5F5F5;
            font-size: 0.85rem;
        }

        .server-info-item .label {
            color: #888888;
        }

        .server-info-item .value {
            color: #0A0A0A;
            font-weight: 500;
        }

        .quick-actions-grid-2 {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 1rem;
            margin-top: 1rem;
        }

        .quick-action-card {
            background: #FFFFFF;
            border: 1px solid #E5E5E5;
            border-radius: 12px;
            padding: 1.2rem;
            text-align: center;
            text-decoration: none;
            color: #0A0A0A;
            transition: all 0.3s ease;
        }

        .quick-action-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 10px 30px rgba(0, 184, 148, 0.1);
            border-color: var(--primary);
        }

        .quick-action-card i {
            font-size: 2rem;
            color: var(--primary);
            display: block;
            margin-bottom: 0.5rem;
        }

        .quick-action-card .label {
            font-weight: 500;
            font-size: 0.9rem;
            display: block;
        }

        .quick-action-card .description {
            color: #888888;
            font-size: 0.8rem;
            margin-top: 0.2rem;
        }

        .quick-action-card .badge {
            position: absolute;
            top: -8px;
            right: -8px;
        }

        .quick-action-card.has-notification {
            position: relative;
        }

        @media (max-width: 1024px) {
            .dashboard-row-3 {
                grid-template-columns: 1fr 1fr;
            }
        }

        @media (max-width: 768px) {
            .dashboard-row-3 {
                grid-template-columns: 1fr;
            }

            .server-info-grid {
                grid-template-columns: 1fr;
            }

            .dashboard-stats-grid {
                grid-template-columns: 1fr 1fr;
            }
        }

        @media (max-width: 480px) {
            .dashboard-stats-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <?php include 'includes/admin-header.php'; ?>
    
    <div class="admin-container">
        <div class="admin-content">
            <div class="page-header">
                <div>
                    <h1><i class="fas fa-chart-pie" style="color: var(--primary);"></i> Dashboard</h1>
                    <p class="text-muted">Welcome back, <?= htmlspecialchars($_SESSION['admin_username']) ?>! Here's what's happening on your platform.</p>
                </div>
                <div class="header-actions">
                    <span class="badge badge-success"><i class="fas fa-circle" style="font-size: 0.5rem;"></i> Live</span>
                    <span class="badge badge-info"><i class="fas fa-clock"></i> <?= date('F d, Y H:i') ?></span>
                </div>
            </div>

            <!-- Main Stats Grid -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon" style="background: #E6F9F1; color: var(--primary);">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-info">
                        <div class="stat-value"><?= formatNumber($total_users) ?></div>
                        <div class="stat-label">Total Users</div>
                    </div>
                    <div class="stat-change <?= $user_growth >= 0 ? 'positive' : 'negative' ?>">
                        <i class="fas fa-<?= $user_growth >= 0 ? 'arrow-up' : 'arrow-down' ?>"></i> <?= abs($user_growth) ?>%
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon" style="background: #FFF3E0; color: #FF9800;">
                        <i class="fas fa-video"></i>
                    </div>
                    <div class="stat-info">
                        <div class="stat-value"><?= formatNumber($total_videos) ?></div>
                        <div class="stat-label">Total Videos</div>
                    </div>
                    <div class="stat-change <?= $video_growth >= 0 ? 'positive' : 'negative' ?>">
                        <i class="fas fa-<?= $video_growth >= 0 ? 'arrow-up' : 'arrow-down' ?>"></i> <?= abs($video_growth) ?>%
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon" style="background: #E3F2FD; color: #2196F3;">
                        <i class="fas fa-comments"></i>
                    </div>
                    <div class="stat-info">
                        <div class="stat-value"><?= formatNumber($total_comments) ?></div>
                        <div class="stat-label">Total Comments</div>
                    </div>
                    <div class="stat-change positive">
                        <i class="fas fa-arrow-up"></i> 15%
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon" style="background: #FFEBEE; color: #DC3545;">
                        <i class="fas fa-flag"></i>
                    </div>
                    <div class="stat-info">
                        <div class="stat-value"><?= formatNumber($total_reports) ?></div>
                        <div class="stat-label">Total Reports</div>
                    </div>
                    <div class="stat-change <?= $pending_reports > 0 ? 'negative' : 'positive' ?>">
                        <i class="fas fa-<?= $pending_reports > 0 ? 'exclamation-triangle' : 'check' ?>"></i>
                        <?= $pending_reports ?> pending
                    </div>
                </div>
            </div>

            <!-- Quick Stats -->
            <div class="dashboard-stats-grid">
                <div class="stat-small-card">
                    <div class="stat-header">
                        <span class="stat-icon"><i class="fas fa-dollar-sign"></i></span>
                        <span class="stat-change positive"><i class="fas fa-arrow-up"></i> 12%</span>
                    </div>
                    <div class="stat-value">$<?= formatNumber($total_earnings) ?></div>
                    <div class="stat-label"><i class="fas fa-money-bill-wave"></i> Total Earnings</div>
                </div>
                <div class="stat-small-card">
                    <div class="stat-header">
                        <span class="stat-icon"><i class="fas fa-eye"></i></span>
                        <span class="stat-change positive"><i class="fas fa-arrow-up"></i> 8%</span>
                    </div>
                    <div class="stat-value"><?= formatNumber($total_views) ?></div>
                    <div class="stat-label"><i class="fas fa-eye"></i> Total Views</div>
                </div>
                <div class="stat-small-card">
                    <div class="stat-header">
                        <span class="stat-icon"><i class="fas fa-users"></i></span>
                        <span class="stat-change positive"><i class="fas fa-arrow-up"></i> 6%</span>
                    </div>
                    <div class="stat-value"><?= formatNumber($total_subscribers) ?></div>
                    <div class="stat-label"><i class="fas fa-users"></i> Total Subscribers</div>
                </div>
                <div class="stat-small-card">
                    <div class="stat-header">
                        <span class="stat-icon"><i class="fas fa-clock"></i></span>
                        <span class="stat-change <?= $pending_payouts > 0 ? 'negative' : 'positive' ?>">
                            <i class="fas fa-<?= $pending_payouts > 0 ? 'exclamation-circle' : 'check' ?>"></i>
                            <?= $pending_payouts ?>
                        </span>
                    </div>
                    <div class="stat-value"><?= formatNumber($pending_payouts) ?></div>
                    <div class="stat-label"><i class="fas fa-wallet"></i> Pending Payouts</div>
                </div>
                <div class="stat-small-card">
                    <div class="stat-header">
                        <span class="stat-icon"><i class="fas fa-user-plus"></i></span>
                        <span class="stat-change positive"><i class="fas fa-arrow-up"></i> <?= $new_users_today ?></span>
                    </div>
                    <div class="stat-value"><?= formatNumber($new_users_today) ?></div>
                    <div class="stat-label"><i class="fas fa-user-plus"></i> New Users Today</div>
                </div>
                <div class="stat-small-card">
                    <div class="stat-header">
                        <span class="stat-icon"><i class="fas fa-upload"></i></span>
                        <span class="stat-change positive"><i class="fas fa-arrow-up"></i> <?= $new_videos_today ?></span>
                    </div>
                    <div class="stat-value"><?= formatNumber($new_videos_today) ?></div>
                    <div class="stat-label"><i class="fas fa-upload"></i> New Videos Today</div>
                </div>
            </div>

            <!-- Charts and Activity Row -->
            <div class="dashboard-row">
                <div class="dashboard-card">
                    <div class="card-header">
                        <h3><i class="fas fa-chart-line" style="color: var(--primary);"></i> Monthly Overview</h3>
                        <span class="text-muted">Last 6 months</span>
                    </div>
                    <div class="chart-container">
                        <canvas id="monthlyChart"></canvas>
                    </div>
                </div>
                <div class="dashboard-card">
                    <div class="card-header">
                        <h3><i class="fas fa-clock" style="color: var(--primary);"></i> Recent Activity</h3>
                        <a href="logs.php" class="btn-link">View All <i class="fas fa-arrow-right"></i></a>
                    </div>
                    <div class="activity-list">
                        <?php foreach ($recent_activities as $activity): ?>
                            <div class="activity-item">
                                <div class="activity-icon">
                                    <i class="fas fa-<?= getActivityIcon($activity['action']) ?>"></i>
                                </div>
                                <div class="activity-content">
                                    <div class="activity-text"><?= htmlspecialchars($activity['details']) ?></div>
                                    <div class="activity-time">
                                        <i class="far fa-clock"></i> <?= time_ago($activity['created_at']) ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Top Content Row -->
            <div class="dashboard-row-3">
                <div class="dashboard-card">
                    <div class="card-header">
                        <h3><i class="fas fa-fire" style="color: #FF9800;"></i> Top Videos</h3>
                        <a href="videos.php" class="btn-link">View All <i class="fas fa-arrow-right"></i></a>
                    </div>
                    <?php if (!empty($top_videos)): ?>
                        <?php foreach ($top_videos as $index => $video): ?>
                            <div class="top-list-item">
                                <span class="rank <?= $index === 0 ? 'gold' : ($index === 1 ? 'silver' : ($index === 2 ? 'bronze' : '')) ?>">
                                    <?= $index + 1 ?>
                                </span>
                                <div class="item-info">
                                    <div class="item-title"><?= htmlspecialchars($video['title']) ?></div>
                                    <div class="item-meta">
                                        <i class="fas fa-user"></i> <?= htmlspecialchars($video['channel_name'] ?? $video['username']) ?>
                                    </div>
                                </div>
                                <div class="item-value"><?= formatNumber($video['views']) ?></div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p style="color: #888888; text-align: center; padding: 1rem;">No videos yet</p>
                    <?php endif; ?>
                </div>

                <div class="dashboard-card">
                    <div class="card-header">
                        <h3><i class="fas fa-trophy" style="color: #FFD700;"></i> Top Channels</h3>
                        <a href="users.php" class="btn-link">View All <i class="fas fa-arrow-right"></i></a>
                    </div>
                    <?php if (!empty($top_channels)): ?>
                        <?php foreach ($top_channels as $index => $channel): ?>
                            <div class="top-list-item">
                                <span class="rank <?= $index === 0 ? 'gold' : ($index === 1 ? 'silver' : ($index === 2 ? 'bronze' : '')) ?>">
                                    <?= $index + 1 ?>
                                </span>
                                <div class="item-info">
                                    <div class="item-title"><?= htmlspecialchars($channel['channel_name'] ?? $channel['username']) ?></div>
                                    <div class="item-meta">
                                        <i class="fas fa-video"></i> <?= formatNumber($channel['total_videos'] ?? 0) ?> videos
                                    </div>
                                </div>
                                <div class="item-value"><?= formatNumber($channel['total_subscribers']) ?></div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p style="color: #888888; text-align: center; padding: 1rem;">No channels yet</p>
                    <?php endif; ?>
                </div>

                <div class="dashboard-card">
                    <div class="card-header">
                        <h3><i class="fas fa-flag" style="color: #DC3545;"></i> Recent Reports</h3>
                        <a href="reports.php" class="btn-link">View All <i class="fas fa-arrow-right"></i></a>
                    </div>
                    <?php if (!empty($recent_reports)): ?>
                        <?php foreach ($recent_reports as $report): ?>
                            <div class="top-list-item">
                                <div class="item-info">
                                    <div class="item-title">
                                        <span class="badge badge-danger" style="font-size: 0.6rem;">New</span>
                                        <?= htmlspecialchars($report['reason']) ?>
                                    </div>
                                    <div class="item-meta">
                                        <i class="fas fa-user"></i> <?= htmlspecialchars($report['reporter_name'] ?? 'Unknown') ?>
                                        <i class="far fa-clock"></i> <?= time_ago($report['created_at']) ?>
                                    </div>
                                </div>
                                <a href="reports.php?status=pending" class="btn-action view" title="View Reports">
                                    <i class="fas fa-arrow-right"></i>
                                </a>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p style="color: #888888; text-align: center; padding: 1rem;">
                            <i class="fas fa-check-circle" style="color: var(--primary);"></i> No pending reports
                        </p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="dashboard-card">
                <div class="card-header">
                    <h3><i class="fas fa-bolt" style="color: var(--primary);"></i> Quick Actions</h3>
                </div>
                <div class="quick-actions-grid-2">
                    <a href="users.php" class="quick-action-card">
                        <i class="fas fa-users"></i>
                        <span class="label">Manage Users</span>
                        <span class="description">View and manage all users</span>
                    </a>
                    <a href="videos.php" class="quick-action-card">
                        <i class="fas fa-video"></i>
                        <span class="label">Manage Videos</span>
                        <span class="description">Moderate video content</span>
                    </a>
                    <a href="reports.php" class="quick-action-card <?= $pending_reports > 0 ? 'has-notification' : '' ?>">
                        <i class="fas fa-flag"></i>
                        <span class="label">Review Reports</span>
                        <span class="description"><?= $pending_reports > 0 ? $pending_reports . ' pending reports' : 'No pending reports' ?></span>
                        <?php if ($pending_reports > 0): ?>
                            <span class="badge badge-danger" style="position: absolute; top: -8px; right: -8px;"><?= $pending_reports ?></span>
                        <?php endif; ?>
                    </a>
                    <a href="comments.php" class="quick-action-card">
                        <i class="fas fa-comments"></i>
                        <span class="label">Moderate Comments</span>
                        <span class="description">Review and manage comments</span>
                    </a>
                    <a href="payments.php" class="quick-action-card <?= $pending_payouts > 0 ? 'has-notification' : '' ?>">
                        <i class="fas fa-wallet"></i>
                        <span class="label">Payments</span>
                        <span class="description"><?= $pending_payouts > 0 ? $pending_payouts . ' pending payouts' : 'No pending payouts' ?></span>
                        <?php if ($pending_payouts > 0): ?>
                            <span class="badge badge-danger" style="position: absolute; top: -8px; right: -8px;"><?= $pending_payouts ?></span>
                        <?php endif; ?>
                    </a>
                    <a href="settings.php" class="quick-action-card">
                        <i class="fas fa-cog"></i>
                        <span class="label">Settings</span>
                        <span class="description">Configure platform settings</span>
                    </a>
                    <a href="../index.php" class="quick-action-card" target="_blank">
                        <i class="fas fa-external-link-alt"></i>
                        <span class="label">View Site</span>
                        <span class="description">Go to the live website</span>
                    </a>
                    <a href="clear-cache.php" class="quick-action-card">
                        <i class="fas fa-broom"></i>
                        <span class="label">Clear Cache</span>
                        <span class="description">Clear system cache</span>
                    </a>
                </div>
            </div>

            <!-- Server Info -->
            <div class="dashboard-card" style="margin-top: 2rem;">
                <div class="card-header">
                    <h3><i class="fas fa-server" style="color: var(--primary);"></i> Server Information</h3>
                </div>
                <div class="server-info-grid">
                    <div class="server-info-item">
                        <span class="label"><i class="fab fa-php"></i> PHP Version</span>
                        <span class="value"><?= htmlspecialchars($server_info['php_version']) ?></span>
                    </div>
                    <div class="server-info-item">
                        <span class="label"><i class="fas fa-database"></i> MySQL Version</span>
                        <span class="value"><?= htmlspecialchars($server_info['mysql_version']) ?></span>
                    </div>
                    <div class="server-info-item">
                        <span class="label"><i class="fas fa-server"></i> Server Software</span>
                        <span class="value"><?= htmlspecialchars($server_info['server_software']) ?></span>
                    </div>
                    <div class="server-info-item">
                        <span class="label"><i class="fas fa-weight-hanging"></i> Upload Max Size</span>
                        <span class="value"><?= htmlspecialchars($server_info['upload_max_filesize']) ?></span>
                    </div>
                    <div class="server-info-item">
                        <span class="label"><i class="fas fa-upload"></i> Post Max Size</span>
                        <span class="value"><?= htmlspecialchars($server_info['post_max_size']) ?></span>
                    </div>
                    <div class="server-info-item">
                        <span class="label"><i class="fas fa-microchip"></i> Memory Limit</span>
                        <span class="value"><?= htmlspecialchars($server_info['memory_limit']) ?></span>
                    </div>
                    <div class="server-info-item">
                        <span class="label"><i class="fas fa-clock"></i> Max Execution Time</span>
                        <span class="value"><?= htmlspecialchars($server_info['max_execution_time']) ?></span>
                    </div>
                    <div class="server-info-item">
                        <span class="label"><i class="fas fa-calendar-alt"></i> Server Time</span>
                        <span class="value"><?= date('Y-m-d H:i:s') ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php include 'includes/admin-footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        // Monthly Chart
        const ctx = document.getElementById('monthlyChart').getContext('2d');
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: <?= json_encode(array_keys($monthly_stats)) ?>,
                datasets: [{
                    label: 'New Users',
                    data: <?= json_encode(array_column($monthly_stats, 'users')) ?>,
                    borderColor: '#00b894',
                    backgroundColor: 'rgba(0, 184, 148, 0.1)',
                    tension: 0.4,
                    fill: true
                }, {
                    label: 'New Videos',
                    data: <?= json_encode(array_column($monthly_stats, 'videos')) ?>,
                    borderColor: '#FF9800',
                    backgroundColor: 'rgba(255, 152, 0, 0.1)',
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                        labels: {
                            usePointStyle: true,
                            padding: 20
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: 'rgba(0,0,0,0.05)'
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        }
                    }
                }
            }
        });
    </script>
</body>
</html>