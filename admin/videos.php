<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
require_once 'admin-functions.php';
require_once 'auth-check.php';

// Check permission
if (!hasAdminPermission($_SESSION['admin_user_id'], 'manage_videos')) {
    header('Location: dashboard.php?error=permission_denied');
    exit;
}

// Get filters
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$status = isset($_GET['status']) ? $_GET['status'] : 'all';
$category = isset($_GET['category']) ? $_GET['category'] : 'all';
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'latest';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

// Build query
$where = "WHERE 1=1";
$params = [];

if ($search) {
    $where .= " AND (v.title LIKE ? OR v.description LIKE ? OR u.username LIKE ?)";
    $searchTerm = "%$search%";
    $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm]);
}

if ($status !== 'all') {
    $where .= " AND v.status = ?";
    $params[] = $status;
}

if ($category !== 'all') {
    $where .= " AND v.category = ?";
    $params[] = $category;
}

// Sorting
$orderBy = "v.created_at DESC";
switch ($sort) {
    case 'views':
        $orderBy = "v.views DESC";
        break;
    case 'likes':
        $orderBy = "v.likes DESC";
        break;
    case 'oldest':
        $orderBy = "v.created_at ASC";
        break;
    case 'title':
        $orderBy = "v.title ASC";
        break;
    default:
        $orderBy = "v.created_at DESC";
}

// Get videos - FIXED: Cast limit and offset to int and use in query
$limit = (int)$limit;
$offset = (int)$offset;

$sql = "
    SELECT v.*, u.username, u.channel_name, u.avatar,
           (SELECT COUNT(*) FROM comments WHERE video_id = v.id) as comment_count
    FROM videos v
    JOIN users u ON v.user_id = u.id
    $where
    ORDER BY $orderBy
    LIMIT {$limit} OFFSET {$offset}
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$videos = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get total count for pagination
$countSql = "
    SELECT COUNT(*) as total
    FROM videos v
    JOIN users u ON v.user_id = u.id
    $where
";
$countStmt = $pdo->prepare($countSql);
$countStmt->execute($params);
$total = $countStmt->fetch(PDO::FETCH_ASSOC)['total'];
$total_pages = ceil($total / $limit);

// Get categories for filter
$categories = getAllCategories();

// Helper function
function formatNumber($num) {
    if ($num >= 1000000000) return number_format($num / 1000000000, 1) . 'B';
    if ($num >= 1000000) return number_format($num / 1000000, 1) . 'M';
    if ($num >= 1000) return number_format($num / 1000, 1) . 'K';
    return number_format($num);
}

function getStatusBadge($status) {
    $colors = [
        'published' => '#28a745',
        'draft' => '#ffc107',
        'private' => '#17a2b8',
        'unlisted' => '#6c757d',
        'blocked' => '#dc3545',
        'processing' => '#007bff'
    ];
    return '<span class="status-badge" style="background: ' . ($colors[$status] ?? '#6c757d') . '; padding: 0.2rem 0.8rem; border-radius: 20px; font-size: 0.75rem; font-weight: 600; color: #FFFFFF; display: inline-block;">' . ucfirst($status) . '</span>';
}

function getPrivacyIcon($privacy) {
    $icons = [
        'public' => 'fa-globe',
        'unlisted' => 'fa-link',
        'private' => 'fa-lock'
    ];
    return '<i class="fas ' . ($icons[$privacy] ?? 'fa-globe') . '" title="' . ucfirst($privacy) . '"></i>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Videos - Admin Panel</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/admin.css">
    <style>
        :root {
            --primary: #00b894;
            --primary-dark: #00a67e;
            --primary-light: #00d2a0;
            --primary-gradient: linear-gradient(135deg, #00b894, #00a67e);
            --primary-shadow: rgba(0, 184, 148, 0.3);
        }

        .admin-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 2rem;
        }

        .admin-content {
            animation: fadeIn 0.5s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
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
            font-size: 1.8rem;
            font-weight: 700;
            color: #0A0A0A;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .text-muted {
            color: #888888;
            font-size: 0.95rem;
        }

        .badge {
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
        }

        .badge-info {
            background: #E3F2FD;
            color: #1976D2;
        }

        .stats-row {
            display: flex;
            gap: 2rem;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
        }

        .stats-row .stat-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.9rem;
            color: #606060;
        }

        .stats-row .stat-item strong {
            color: #0A0A0A;
            font-size: 1.1rem;
        }

        .stats-row .stat-item i {
            color: #00b894;
        }

        .filter-bar {
            display: flex;
            gap: 1rem;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
            align-items: center;
        }

        .filter-bar .search-box {
            flex: 1;
            min-width: 200px;
            position: relative;
        }

        .filter-bar .search-box input {
            width: 100%;
            padding: 0.6rem 1rem 0.6rem 2.5rem;
            border: 1px solid #E5E5E5;
            border-radius: 8px;
            font-size: 0.9rem;
            transition: all 0.3s ease;
        }

        .filter-bar .search-box input:focus {
            outline: none;
            border-color: #00b894;
            box-shadow: 0 0 0 3px rgba(0, 184, 148, 0.1);
        }

        .filter-bar .search-box i {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: #888888;
        }

        .filter-bar select {
            padding: 0.6rem 1rem;
            border: 1px solid #E5E5E5;
            border-radius: 8px;
            font-size: 0.9rem;
            background: #FFFFFF;
            cursor: pointer;
            min-width: 130px;
        }

        .filter-bar select:focus {
            outline: none;
            border-color: #00b894;
        }

        .filter-bar .btn-filter {
            padding: 0.6rem 1.5rem;
            background: #00b894;
            color: #FFFFFF;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .filter-bar .btn-filter:hover {
            background: #00a67e;
            transform: translateY(-2px);
        }

        .filter-bar .btn-reset {
            padding: 0.6rem 1.5rem;
            background: #F1F1F1;
            color: #0A0A0A;
            border: 1px solid #E5E5E5;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s ease;
            text-decoration: none;
        }

        .filter-bar .btn-reset:hover {
            background: #E5E5E5;
        }

        .table-container {
            background: #FFFFFF;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .video-table {
            width: 100%;
            border-collapse: collapse;
        }

        .video-table thead {
            background: #F8FAFB;
        }

        .video-table th {
            padding: 1rem;
            text-align: left;
            font-weight: 600;
            font-size: 0.85rem;
            color: #606060;
            border-bottom: 1px solid #E5E5E5;
        }

        .video-table td {
            padding: 1rem;
            border-bottom: 1px solid #F5F5F5;
            font-size: 0.9rem;
            vertical-align: middle;
        }

        .video-table tr:hover {
            background: #F8FFFC;
        }

        .video-table .video-cell {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .video-table .video-thumb {
            width: 120px;
            height: 68px;
            border-radius: 6px;
            overflow: hidden;
            background: #F1F1F1;
            flex-shrink: 0;
        }

        .video-table .video-thumb img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .video-table .video-info .title {
            font-weight: 500;
            color: #0A0A0A;
            display: -webkit-box;
            -webkit-line-clamp: 1;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .video-table .video-info .channel {
            color: #888888;
            font-size: 0.8rem;
        }

        .video-table .video-info .channel i {
            margin-right: 0.2rem;
            color: #00b894;
        }

        .checkbox-col {
            width: 40px;
            text-align: center;
        }

        .checkbox-col input[type="checkbox"] {
            width: 18px;
            height: 18px;
            accent-color: #00b894;
            cursor: pointer;
        }

        .actions-cell {
            display: flex;
            gap: 0.3rem;
            flex-wrap: wrap;
        }

        .btn-action {
            width: 32px;
            height: 32px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            color: #606060;
            background: transparent;
        }

        .btn-action:hover {
            background: #F0F0F0;
            color: #0A0A0A;
        }

        .btn-action.view:hover {
            background: #E3F2FD;
            color: #1976D2;
        }

        .btn-action.edit:hover {
            background: #E6F9F1;
            color: #00b894;
        }

        .btn-action.feature:hover {
            background: #FFF3E0;
            color: #FF9800;
        }

        .btn-action.block:hover {
            background: #FFEBEE;
            color: #DC3545;
        }

        .btn-action.delete:hover {
            background: #FFEBEE;
            color: #DC3545;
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
            background: #00b894;
            color: #FFFFFF;
            border-color: #00b894;
        }

        .pagination .active {
            background: #00b894;
            color: #FFFFFF;
            border-color: #00b894;
        }

        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            color: #888888;
        }

        .empty-state i {
            font-size: 3rem;
            display: block;
            margin-bottom: 1rem;
            color: #00b894;
        }

        .empty-state h3 {
            color: #0A0A0A;
            margin-bottom: 0.5rem;
        }

        .bulk-actions {
            display: flex;
            gap: 0.5rem;
            margin: 1rem 0;
            padding: 1rem;
            background: #F8FFFC;
            border-radius: 8px;
            border: 1px solid #E5E5E5;
            align-items: center;
        }

        .bulk-actions select {
            padding: 0.4rem 1rem;
            border: 1px solid #E5E5E5;
            border-radius: 6px;
            font-size: 0.9rem;
        }

        .bulk-actions .btn-bulk {
            padding: 0.4rem 1.2rem;
            background: #00b894;
            color: #FFFFFF;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .bulk-actions .btn-bulk:hover {
            background: #00a67e;
        }

        @media (max-width: 768px) {
            .admin-container {
                padding: 1rem;
            }
            
            .filter-bar {
                flex-direction: column;
            }
            
            .filter-bar .search-box {
                width: 100%;
            }
            
            .video-table {
                display: block;
                overflow-x: auto;
            }
            
            .video-table th,
            .video-table td {
                padding: 0.6rem 0.8rem;
                font-size: 0.8rem;
            }
            
            .video-table .video-thumb {
                width: 80px;
                height: 45px;
            }
            
            .stats-row {
                gap: 1rem;
            }
            
            .bulk-actions {
                flex-wrap: wrap;
            }
        }

        /* Modal Styles */
        .modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
            justify-content: center;
            align-items: center;
        }

        .modal-overlay.active {
            display: flex;
        }

        .modal-content {
            background: #FFFFFF;
            border-radius: 16px;
            padding: 2rem;
            max-width: 500px;
            width: 90%;
            max-height: 80vh;
            overflow-y: auto;
            animation: slideUp 0.3s ease-out;
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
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
        }

        .modal-close {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: #888888;
        }

        .modal-close:hover {
            color: #0A0A0A;
        }

        .modal-body textarea {
            width: 100%;
            padding: 0.8rem;
            border: 1px solid #E5E5E5;
            border-radius: 8px;
            font-size: 0.95rem;
            resize: vertical;
            min-height: 100px;
            font-family: inherit;
        }

        .modal-body textarea:focus {
            outline: none;
            border-color: #00b894;
        }

        .modal-footer {
            display: flex;
            gap: 0.5rem;
            margin-top: 1rem;
            justify-content: flex-end;
        }

        .btn-modal {
            padding: 0.6rem 1.5rem;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .btn-modal.primary {
            background: #00b894;
            color: #FFFFFF;
        }

        .btn-modal.primary:hover {
            background: #00a67e;
        }

        .btn-modal.danger {
            background: #DC3545;
            color: #FFFFFF;
        }

        .btn-modal.danger:hover {
            background: #C82333;
        }

        .btn-modal.secondary {
            background: #F1F1F1;
            color: #0A0A0A;
        }

        .btn-modal.secondary:hover {
            background: #E5E5E5;
        }
    </style>
</head>
<body>
    <?php include 'includes/admin-header.php'; ?>

    <div class="admin-container">
        <div class="admin-content">
            <div class="page-header">
                <div>
                    <h1><i class="fas fa-video" style="color: var(--primary);"></i> Manage Videos</h1>
                    <p class="text-muted">View, manage, and moderate all videos on the platform</p>
                </div>
                <div>
                    <span class="badge badge-info"><i class="fas fa-video"></i> <?= number_format($total) ?> total</span>
                </div>
            </div>

            <!-- Stats Row -->
            <div class="stats-row">
                <div class="stat-item">
                    <i class="fas fa-check-circle"></i>
                    <strong><?= getTotalVideos() ?></strong> Total Videos
                </div>
                <div class="stat-item">
                    <i class="fas fa-eye"></i>
                    <strong><?= number_format(getTotalViewsAdmin()) ?></strong> Total Views
                </div>
                <div class="stat-item">
                    <i class="fas fa-clock"></i>
                    <strong><?= getNewVideosCount(7) ?></strong> This Week
                </div>
                <div class="stat-item">
                    <i class="fas fa-calendar-alt"></i>
                    <strong><?= getNewVideosCount(30) ?></strong> This Month
                </div>
            </div>

            <!-- Filter Bar -->
            <form method="GET" action="" class="filter-bar">
                <div class="search-box">
                    <i class="fas fa-search"></i>
                    <input type="text" name="search" placeholder="Search videos..." value="<?= htmlspecialchars($search) ?>">
                </div>
                
                <select name="status">
                    <option value="all" <?= $status === 'all' ? 'selected' : '' ?>>All Status</option>
                    <option value="published" <?= $status === 'published' ? 'selected' : '' ?>>Published</option>
                    <option value="draft" <?= $status === 'draft' ? 'selected' : '' ?>>Draft</option>
                    <option value="private" <?= $status === 'private' ? 'selected' : '' ?>>Private</option>
                    <option value="unlisted" <?= $status === 'unlisted' ? 'selected' : '' ?>>Unlisted</option>
                    <option value="blocked" <?= $status === 'blocked' ? 'selected' : '' ?>>Blocked</option>
                </select>

                <select name="category">
                    <option value="all" <?= $category === 'all' ? 'selected' : '' ?>>All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= htmlspecialchars($cat['name']) ?>" <?= $category === $cat['name'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($cat['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <select name="sort">
                    <option value="latest" <?= $sort === 'latest' ? 'selected' : '' ?>>Latest</option>
                    <option value="oldest" <?= $sort === 'oldest' ? 'selected' : '' ?>>Oldest</option>
                    <option value="views" <?= $sort === 'views' ? 'selected' : '' ?>>Most Viewed</option>
                    <option value="likes" <?= $sort === 'likes' ? 'selected' : '' ?>>Most Liked</option>
                    <option value="title" <?= $sort === 'title' ? 'selected' : '' ?>>Title A-Z</option>
                </select>

                <button type="submit" class="btn-filter"><i class="fas fa-filter"></i> Filter</button>
                <a href="videos.php" class="btn-reset"><i class="fas fa-times"></i> Reset</a>
            </form>

            <!-- Bulk Actions -->
            <?php if (!empty($videos)): ?>
            <div class="bulk-actions" id="bulkActions">
                <input type="checkbox" id="selectAll" onchange="toggleAllVideos(this)">
                <label for="selectAll" style="font-weight: 500; cursor: pointer;">Select All</label>
                <select id="bulkAction">
                    <option value="">Bulk Action</option>
                    <option value="publish">Publish</option>
                    <option value="draft">Move to Draft</option>
                    <option value="private">Make Private</option>
                    <option value="block">Block</option>
                    <option value="delete">Delete</option>
                </select>
                <button class="btn-bulk" onclick="applyBulkAction()">Apply</button>
            </div>
            <?php endif; ?>

            <!-- Video Table -->
            <?php if (!empty($videos)): ?>
            <div class="table-container">
                <table class="video-table">
                    <thead>
                        <tr>
                            <th class="checkbox-col">
                                <input type="checkbox" id="selectAllHeader" onchange="toggleAllVideos(this)">
                            </th>
                            <th>Video</th>
                            <th>Channel</th>
                            <th>Views</th>
                            <th>Likes</th>
                            <th>Comments</th>
                            <th>Status</th>
                            <th>Privacy</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($videos as $video): ?>
                            <tr>
                                <td class="checkbox-col">
                                    <input type="checkbox" class="video-checkbox" value="<?= $video['id'] ?>">
                                </td>
                                <td>
                                    <div class="video-cell">
                                        <div class="video-thumb">
                                            <img src="<?= !empty($video['thumbnail_url']) ? '../assets/uploads/thumbnails/' . htmlspecialchars($video['thumbnail_url']) : '../assets/images/placeholder.jpg' ?>" 
                                                 alt="<?= htmlspecialchars($video['title']) ?>">
                                        </div>
                                        <div class="video-info">
                                            <div class="title"><?= htmlspecialchars($video['title']) ?></div>
                                            <div class="channel">
                                                <i class="fas fa-user-circle"></i> <?= htmlspecialchars($video['channel_name'] ?? $video['username']) ?>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td><?= htmlspecialchars($video['channel_name'] ?? $video['username']) ?></td>
                                <td><?= formatNumber($video['views']) ?></td>
                                <td><?= formatNumber($video['likes']) ?></td>
                                <td><?= formatNumber($video['comment_count'] ?? 0) ?></td>
                                <td><?= getStatusBadge($video['status']) ?></td>
                                <td class="privacy-icon"><?= getPrivacyIcon($video['privacy']) ?></td>
                                <td>
                                    <div class="actions-cell">
                                        <a href="../video.php?id=<?= $video['id'] ?>" target="_blank" class="btn-action view" title="View Video">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="../edit-video.php?id=<?= $video['id'] ?>" class="btn-action edit" title="Edit Video">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <button class="btn-action feature" onclick="toggleFeature(<?= $video['id'] ?>)" title="Feature/Unfeature">
                                            <i class="fas fa-star"></i>
                                        </button>
                                        <button class="btn-action block" onclick="blockVideo(<?= $video['id'] ?>)" title="Block Video">
                                            <i class="fas fa-ban"></i>
                                        </button>
                                        <button class="btn-action delete" onclick="deleteVideo(<?= $video['id'] ?>)" title="Delete Video">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                        <a href="?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>&status=<?= urlencode($status) ?>&category=<?= urlencode($category) ?>&sort=<?= urlencode($sort) ?>">
                            <i class="fas fa-chevron-left"></i>
                        </a>
                    <?php endif; ?>
                    
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <?php if ($i == $page): ?>
                            <span class="active"><?= $i ?></span>
                        <?php else: ?>
                            <a href="?page=<?= $i ?>&search=<?= urlencode($search) ?>&status=<?= urlencode($status) ?>&category=<?= urlencode($category) ?>&sort=<?= urlencode($sort) ?>">
                                <?= $i ?>
                            </a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    
                    <?php if ($page < $total_pages): ?>
                        <a href="?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>&status=<?= urlencode($status) ?>&category=<?= urlencode($category) ?>&sort=<?= urlencode($sort) ?>">
                            <i class="fas fa-chevron-right"></i>
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php else: ?>
                <!-- Empty State -->
                <div class="empty-state">
                    <i class="fas fa-video-slash"></i>
                    <h3>No Videos Found</h3>
                    <p>Try adjusting your search or filter criteria.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Block Modal -->
    <div class="modal-overlay" id="blockModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-ban" style="color: #DC3545;"></i> Block Video</h3>
                <button class="modal-close" onclick="closeModal('blockModal')">&times;</button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to block this video?</p>
                <p style="color: #606060; font-size: 0.9rem; margin-top: 0.5rem;">Blocked videos will not be visible to users.</p>
                <div style="margin-top: 1rem;">
                    <label style="font-weight: 600; display: block; margin-bottom: 0.3rem;">Reason (optional)</label>
                    <textarea id="blockReason" placeholder="Enter reason for blocking..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn-modal secondary" onclick="closeModal('blockModal')">Cancel</button>
                <button class="btn-modal danger" onclick="confirmBlock()"><i class="fas fa-ban"></i> Block Video</button>
            </div>
        </div>
    </div>

    <!-- Delete Modal -->
    <div class="modal-overlay" id="deleteModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-trash" style="color: #DC3545;"></i> Delete Video</h3>
                <button class="modal-close" onclick="closeModal('deleteModal')">&times;</button>
            </div>
            <div class="modal-body">
                <p style="color: #DC3545; font-weight: 500;">⚠️ This action cannot be undone!</p>
                <p>Are you sure you want to permanently delete this video?</p>
                <p style="color: #606060; font-size: 0.9rem; margin-top: 0.5rem;">This will also delete all comments and interactions.</p>
                <div style="margin-top: 1rem;">
                    <label style="font-weight: 600; display: block; margin-bottom: 0.3rem;">Type "DELETE" to confirm</label>
                    <input type="text" id="deleteConfirm" placeholder="Type DELETE here" style="width: 100%; padding: 0.6rem; border: 1px solid #E5E5E5; border-radius: 8px;">
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn-modal secondary" onclick="closeModal('deleteModal')">Cancel</button>
                <button class="btn-modal danger" onclick="confirmDelete()"><i class="fas fa-trash"></i> Delete</button>
            </div>
        </div>
    </div>

  <script>
    let currentVideoId = null;

    // Toggle all checkboxes
    function toggleAllVideos(checkbox) {
        document.querySelectorAll('.video-checkbox').forEach(cb => {
            cb.checked = checkbox.checked;
        });
    }

    // Bulk actions
    function applyBulkAction() {
        const action = document.getElementById('bulkAction').value;
        const selected = document.querySelectorAll('.video-checkbox:checked');
        
        if (selected.length === 0) {
            alert('Please select at least one video.');
            return;
        }
        
        if (!action) {
            alert('Please select an action.');
            return;
        }
        
        const ids = Array.from(selected).map(cb => cb.value);
        
        // Confirm for delete action
        if (action === 'delete') {
            if (!confirm(`⚠️ Are you sure you want to delete ${selected.length} video(s)? This cannot be undone!`)) {
                return;
            }
            const confirmText = prompt('Type "DELETE" to confirm:');
            if (confirmText !== 'DELETE') {
                alert('Deletion cancelled.');
                return;
            }
        }
        
        // Show loading state
        const btn = document.querySelector('.btn-bulk');
        const originalText = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
        btn.disabled = true;
        
        fetch('api/bulk-video-action.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ ids: ids, action: action })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert(data.message);
                location.reload();
            } else {
                alert('Failed to apply action: ' + data.message);
                btn.innerHTML = originalText;
                btn.disabled = false;
            }
        })
        .catch(error => {
            alert('Error: ' + error.message);
            btn.innerHTML = originalText;
            btn.disabled = false;
        });
    }

    // Block video
    function blockVideo(videoId) {
        currentVideoId = videoId;
        document.getElementById('blockModal').classList.add('active');
        document.getElementById('blockReason').value = '';
    }

    function confirmBlock() {
        const reason = document.getElementById('blockReason').value;
        
        // Show loading state
        const btn = document.querySelector('#blockModal .btn-modal.danger');
        const originalText = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
        btn.disabled = true;
        
        fetch('api/block-video.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ video_id: currentVideoId, reason: reason })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Video blocked successfully!');
                location.reload();
            } else {
                alert('Failed to block video: ' + data.message);
                btn.innerHTML = originalText;
                btn.disabled = false;
            }
        })
        .catch(error => {
            alert('Error: ' + error.message);
            btn.innerHTML = originalText;
            btn.disabled = false;
        });
    }

    // Delete video
    function deleteVideo(videoId) {
        currentVideoId = videoId;
        document.getElementById('deleteModal').classList.add('active');
        document.getElementById('deleteConfirm').value = '';
    }

    function confirmDelete() {
        const confirmText = document.getElementById('deleteConfirm').value;
        if (confirmText !== 'DELETE') {
            alert('Please type "DELETE" to confirm.');
            return;
        }
        
        // Show loading state
        const btn = document.querySelector('#deleteModal .btn-modal.danger');
        const originalText = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
        btn.disabled = true;
        
        fetch('api/delete-video-admin.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ video_id: currentVideoId })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Video deleted successfully!');
                location.reload();
            } else {
                alert('Failed to delete video: ' + data.message);
                btn.innerHTML = originalText;
                btn.disabled = false;
            }
        })
        .catch(error => {
            alert('Error: ' + error.message);
            btn.innerHTML = originalText;
            btn.disabled = false;
        });
    }

    // Toggle feature
    function toggleFeature(videoId) {
        const btn = event.target.closest('.btn-action.feature');
        const icon = btn.querySelector('i');
        const originalClass = icon.className;
        
        // Show loading
        icon.className = 'fas fa-spinner fa-spin';
        btn.disabled = true;
        
        fetch('api/toggle-feature.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ video_id: videoId })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Update icon
                if (data.featured) {
                    icon.className = 'fas fa-star';
                    btn.title = 'Unfeature Video';
                } else {
                    icon.className = 'far fa-star';
                    btn.title = 'Feature Video';
                }
                btn.disabled = false;
            } else {
                alert('Failed to toggle feature: ' + data.message);
                icon.className = originalClass;
                btn.disabled = false;
            }
        })
        .catch(error => {
            alert('Error: ' + error.message);
            icon.className = originalClass;
            btn.disabled = false;
        });
    }

    // Close modal
    function closeModal(modalId) {
        document.getElementById(modalId).classList.remove('active');
    }

    // Close modal on outside click
    document.querySelectorAll('.modal-overlay').forEach(modal => {
        modal.addEventListener('click', function(e) {
            if (e.target === this) {
                this.classList.remove('active');
            }
        });
    });

    // Close modal on escape key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            document.querySelectorAll('.modal-overlay.active').forEach(modal => {
                modal.classList.remove('active');
            });
        }
    });
</script>

    <?php include 'includes/admin-footer.php'; ?>
</body>
</html>