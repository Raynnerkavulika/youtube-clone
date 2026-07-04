<?php
// my-videos.php
require_once 'includes/config.php';
require_once 'includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$user = getUserById($user_id);

// Get all videos for this user
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 12;
$offset = ($page - 1) * $limit;
$videos = getChannelVideos($user_id, $limit, $offset);
$total_videos = getUserVideoCount($user_id);
$total_pages = ceil($total_videos / $limit);

function safeHtml($string) {
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}

function formatNumber($num) {
    if ($num >= 1000000000) return number_format($num / 1000000000, 1) . 'B';
    if ($num >= 1000000) return number_format($num / 1000000, 1) . 'M';
    if ($num >= 1000) return number_format($num / 1000, 1) . 'K';
    return number_format($num);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Videos - RayTube</title>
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

        .my-videos-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem;
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .page-header h1 {
            font-size: 2rem;
            font-weight: 800;
            color: #0A0A0A;
        }

        .page-header h1 i {
            color: var(--primary);
            margin-right: 0.5rem;
        }

        .page-header .actions {
            display: flex;
            gap: 1rem;
        }

        .btn-primary {
            padding: 0.7rem 1.5rem;
            background: var(--primary-gradient);
            color: #FFFFFF;
            border: none;
            border-radius: 10px;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            transition: all 0.3s ease;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(0, 184, 148, 0.3);
        }

        .video-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 1.5rem;
        }

        .video-card {
            background: #FFFFFF;
            border-radius: 16px;
            overflow: hidden;
            border: 1px solid #E5E5E5;
            transition: all 0.3s ease;
            position: relative;
        }

        .video-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0, 184, 148, 0.1);
            border-color: var(--primary-light);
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
        }

        .video-thumbnail .duration {
            position: absolute;
            bottom: 10px;
            right: 10px;
            background: rgba(0,0,0,0.85);
            padding: 0.2rem 0.5rem;
            border-radius: 4px;
            font-size: 0.75rem;
            color: #FFFFFF;
        }

        .video-thumbnail .edit-btn {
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
        }

        .video-card:hover .video-thumbnail .edit-btn {
            opacity: 1;
        }

        .video-thumbnail .edit-btn:hover {
            background: var(--primary-gradient);
            transform: scale(1.1);
        }

        .video-thumbnail .status-badge {
            position: absolute;
            top: 10px;
            left: 10px;
            padding: 0.2rem 0.8rem;
            border-radius: 20px;
            font-size: 0.7rem;
            font-weight: 600;
            text-transform: uppercase;
        }

        .status-badge.published {
            background: #E6F9F1;
            color: var(--primary-dark);
        }

        .status-badge.draft {
            background: #FFF3E0;
            color: #E65100;
        }

        .status-badge.private {
            background: #E3F2FD;
            color: #1976D2;
        }

        .status-badge.unlisted {
            background: #F3E5F5;
            color: #7B1FA2;
        }

        .video-info {
            padding: 1rem;
        }

        .video-info h3 {
            font-size: 1rem;
            font-weight: 600;
            color: #0A0A0A;
            margin-bottom: 0.3rem;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .video-info .meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            color: #888888;
            font-size: 0.85rem;
            flex-wrap: wrap;
            gap: 0.5rem;
        }

        .video-info .meta .stats {
            display: flex;
            gap: 0.8rem;
        }

        .video-info .meta .stats span {
            display: flex;
            align-items: center;
            gap: 0.2rem;
        }

        .video-actions-bottom {
            display: flex;
            gap: 0.5rem;
            margin-top: 0.8rem;
            padding-top: 0.8rem;
            border-top: 1px solid #F5F5F5;
        }

        .video-actions-bottom a {
            padding: 0.3rem 0.8rem;
            border-radius: 6px;
            text-decoration: none;
            font-size: 0.8rem;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .video-actions-bottom .btn-edit {
            background: var(--primary-gradient);
            color: #FFFFFF;
        }

        .video-actions-bottom .btn-edit:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0, 184, 148, 0.3);
        }

        .video-actions-bottom .btn-view {
            background: #F1F1F1;
            color: #0A0A0A;
        }

        .video-actions-bottom .btn-view:hover {
            background: #E5E5E5;
        }

        .video-actions-bottom .btn-delete {
            background: #FFEBEE;
            color: #DC3545;
        }

        .video-actions-bottom .btn-delete:hover {
            background: #FFCDD2;
        }

        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            background: #F8FFFC;
            border-radius: 16px;
            border: 2px dashed var(--primary);
        }

        .empty-state i {
            font-size: 3rem;
            color: var(--primary);
            display: block;
            margin-bottom: 1rem;
        }

        .empty-state h3 {
            color: #0A0A0A;
            margin-bottom: 0.5rem;
        }

        .empty-state p {
            color: #606060;
        }

        .pagination {
            display: flex;
            justify-content: center;
            gap: 0.5rem;
            padding: 2rem 0;
            flex-wrap: wrap;
        }

        .pagination a, .pagination span {
            padding: 0.5rem 1rem;
            border-radius: 8px;
            background: #FFFFFF;
            color: #0A0A0A;
            text-decoration: none;
            border: 1px solid #E5E5E5;
            transition: all 0.3s ease;
        }

        .pagination a:hover {
            background: var(--primary-gradient);
            color: #FFFFFF;
            border-color: var(--primary);
        }

        .pagination .active {
            background: var(--primary-gradient);
            color: #FFFFFF;
            border-color: var(--primary);
        }

        @media (max-width: 768px) {
            .my-videos-container {
                padding: 1rem;
            }
            
            .page-header {
                flex-direction: column;
                align-items: stretch;
            }
            
            .video-grid {
                grid-template-columns: 1fr;
            }
            
            .video-info .meta {
                flex-direction: column;
                align-items: flex-start;
            }
        }
    </style>
</head>
<body>
    <?php include 'includes/navbar.php'; ?>

    <div class="my-videos-container">
        <div class="page-header">
            <h1><i class="fas fa-video"></i> My Videos</h1>
            <div class="actions">
                <a href="upload.php" class="btn-primary">
                    <i class="fas fa-upload"></i> Upload Video
                </a>
                <a href="dashboard.php" class="btn-primary" style="background: #F1F1F1; color: #0A0A0A;">
                    <i class="fas fa-chart-pie"></i> Dashboard
                </a>
            </div>
        </div>

        <?php if (!empty($videos) && is_array($videos)): ?>
            <div class="video-grid">
                <?php foreach ($videos as $video): ?>
                    <div class="video-card">
                        <div class="video-thumbnail">
                            <img src="<?= safeHtml($video['thumbnail_url'] ?? 'assets/images/placeholder.jpg') ?>" 
                                 alt="<?= safeHtml($video['title'] ?? 'Video') ?>">
                            <span class="duration"><i class="fas fa-clock"></i> <?= safeHtml($video['duration'] ?? '00:00') ?></span>
                            <span class="status-badge <?= $video['status'] ?? 'draft' ?>">
                                <?= ucfirst($video['status'] ?? 'draft') ?>
                            </span>
                            <a href="edit-video.php?id=<?= $video['id'] ?>" class="edit-btn" title="Edit Video">
                                <i class="fas fa-edit"></i>
                            </a>
                        </div>
                        <div class="video-info">
                            <h3><?= safeHtml($video['title'] ?? 'Untitled') ?></h3>
                            <div class="meta">
                                <div class="stats">
                                    <span><i class="fas fa-eye"></i> <?= formatNumber($video['views'] ?? 0) ?></span>
                                    <span><i class="fas fa-heart"></i> <?= formatNumber($video['likes'] ?? 0) ?></span>
                                    <span><i class="fas fa-comment"></i> <?= formatNumber($video['comments_count'] ?? 0) ?></span>
                                </div>
                                <span><i class="far fa-calendar-alt"></i> <?= date('M d, Y', strtotime($video['created_at'] ?? 'now')) ?></span>
                            </div>
                            <div class="video-actions-bottom">
                                <a href="edit-video.php?id=<?= $video['id'] ?>" class="btn-edit">
                                    <i class="fas fa-edit"></i> Edit
                                </a>
                                <a href="video.php?id=<?= $video['id'] ?>" class="btn-view" target="_blank">
                                    <i class="fas fa-eye"></i> View
                                </a>
                                <a href="#" class="btn-delete" onclick="deleteVideo(<?= $video['id'] ?>, event)">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <?php if ($total_pages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                        <a href="?page=<?= $page - 1 ?>"><i class="fas fa-chevron-left"></i></a>
                    <?php endif; ?>
                    
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <?php if ($i == $page): ?>
                            <span class="active"><?= $i ?></span>
                        <?php else: ?>
                            <a href="?page=<?= $i ?>"><?= $i ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    
                    <?php if ($page < $total_pages): ?>
                        <a href="?page=<?= $page + 1 ?>"><i class="fas fa-chevron-right"></i></a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-video-slash"></i>
                <h3>No Videos Yet</h3>
                <p>You haven't uploaded any videos yet. Start sharing your content!</p>
                <a href="upload.php" class="btn-primary" style="margin-top: 1rem; display: inline-block;">
                    <i class="fas fa-upload"></i> Upload Your First Video
                </a>
            </div>
        <?php endif; ?>
    </div>

    <script>
        function deleteVideo(videoId, event) {
            event.preventDefault();
            if (confirm('Are you sure you want to delete this video? This action cannot be undone!')) {
                if (confirm('Type "DELETE" to confirm')) {
                    const input = prompt('Please type "DELETE" to confirm deletion:');
                    if (input === 'DELETE') {
                        window.location.href = 'edit-video.php?id=' + videoId + '&tab=danger';
                    } else {
                        alert('Deletion cancelled.');
                    }
                }
            }
        }
    </script>

    <?php include 'includes/footer.php'; ?>
</body>
</html>