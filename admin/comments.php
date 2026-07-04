<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
require_once 'admin-functions.php';
require_once 'auth-check.php';

// Check permission
if (!hasAdminPermission($_SESSION['admin_user_id'], 'manage_comments')) {
    header('Location: dashboard.php?error=permission_denied');
    exit;
}

// Get filters
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$video_id = isset($_GET['video_id']) ? (int)$_GET['video_id'] : 0;
$status = isset($_GET['status']) ? $_GET['status'] : 'all';
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'latest';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

// Build query
$where = "WHERE 1=1";
$params = [];

if ($search) {
    $where .= " AND (c.comment LIKE ? OR u.username LIKE ?)";
    $searchTerm = "%$search%";
    $params = array_merge($params, [$searchTerm, $searchTerm]);
}

if ($video_id > 0) {
    $where .= " AND c.video_id = ?";
    $params[] = $video_id;
}

if ($status !== 'all') {
    $where .= " AND c.is_approved = ?";
    $params[] = $status === 'approved' ? 1 : 0;
}

// Sorting
$orderBy = "c.created_at DESC";
switch ($sort) {
    case 'oldest':
        $orderBy = "c.created_at ASC";
        break;
    case 'likes':
        $orderBy = "c.likes DESC";
        break;
    case 'popular':
        $orderBy = "c.likes DESC, c.created_at DESC";
        break;
    default:
        $orderBy = "c.created_at DESC";
}

// Get comments - FIXED: Cast limit and offset to int
$limit = (int)$limit;
$offset = (int)$offset;

$sql = "
    SELECT c.*, 
           u.username, u.avatar, u.channel_name,
           v.title as video_title, v.user_id as video_owner_id,
           vu.username as video_owner_name,
           (SELECT COUNT(*) FROM comments WHERE parent_comment_id = c.id) as reply_count
    FROM comments c
    JOIN users u ON c.user_id = u.id
    JOIN videos v ON c.video_id = v.id
    JOIN users vu ON v.user_id = vu.id
    $where
    ORDER BY $orderBy
    LIMIT {$limit} OFFSET {$offset}
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$comments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get total count for pagination
$countSql = "
    SELECT COUNT(*) as total
    FROM comments c
    JOIN users u ON c.user_id = u.id
    JOIN videos v ON c.video_id = v.id
    $where
";
$countStmt = $pdo->prepare($countSql);
$countStmt->execute($params);
$total = $countStmt->fetch(PDO::FETCH_ASSOC)['total'];
$total_pages = ceil($total / $limit);

// Get video list for filter
$videoList = $pdo->query("SELECT id, title FROM videos ORDER BY title ASC")->fetchAll(PDO::FETCH_ASSOC);

// Helper functions
function formatNumber($num) {
    if ($num >= 1000000) return number_format($num / 1000000, 1) . 'M';
    if ($num >= 1000) return number_format($num / 1000, 1) . 'K';
    return number_format($num);
}

function getStatusBadge($is_approved) {
    if ($is_approved) {
        return '<span class="status-badge approved"><i class="fas fa-check-circle"></i> Approved</span>';
    } else {
        return '<span class="status-badge pending"><i class="fas fa-clock"></i> Pending</span>';
    }
}

function getCommentExcerpt($comment, $length = 100) {
    if (strlen($comment) <= $length) {
        return htmlspecialchars($comment);
    }
    return htmlspecialchars(substr($comment, 0, $length)) . '...';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Comments - Admin Panel</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/admin.css">
    <style>
        :root {
            --primary: #00b894;
            --primary-dark: #00a67e;
            --primary-light: #00d2a0;
            --primary-gradient: linear-gradient(135deg, #00b894, #00a67e);
        }

        .admin-container {
            max-width: 1400px;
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

        .comment-table {
            width: 100%;
            border-collapse: collapse;
        }

        .comment-table thead {
            background: #F8FAFB;
        }

        .comment-table th {
            padding: 1rem;
            text-align: left;
            font-weight: 600;
            font-size: 0.85rem;
            color: #606060;
            border-bottom: 1px solid #E5E5E5;
        }

        .comment-table td {
            padding: 1rem;
            border-bottom: 1px solid #F5F5F5;
            font-size: 0.9rem;
            vertical-align: middle;
        }

        .comment-table tr:hover {
            background: #F8FFFC;
        }

        .comment-cell {
            max-width: 300px;
        }

        .comment-cell .comment-text {
            color: #0A0A0A;
            line-height: 1.5;
        }

        .comment-cell .comment-meta {
            color: #888888;
            font-size: 0.8rem;
            margin-top: 0.3rem;
        }

        .comment-cell .comment-meta i {
            margin-right: 0.2rem;
            color: #00b894;
        }

        .user-cell {
            display: flex;
            align-items: center;
            gap: 0.8rem;
        }

        .user-avatar-sm {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: var(--primary-gradient);
            color: #FFFFFF;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 0.8rem;
            overflow: hidden;
            flex-shrink: 0;
        }

        .user-avatar-sm img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .user-cell .user-info .username {
            font-weight: 600;
            color: #0A0A0A;
        }

        .user-cell .user-info .channel {
            color: #888888;
            font-size: 0.8rem;
        }

        .video-info {
            color: #0A0A0A;
        }

        .video-info .video-title {
            font-weight: 500;
            display: -webkit-box;
            -webkit-line-clamp: 1;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .video-info .video-owner {
            color: #888888;
            font-size: 0.8rem;
        }

        .status-badge {
            padding: 0.2rem 0.8rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
        }

        .status-badge.approved {
            background: #E6F9F1;
            color: #00a67e;
        }

        .status-badge.pending {
            background: #FFF3E0;
            color: #E65100;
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

        .btn-action.approve:hover {
            background: #E6F9F1;
            color: #00b894;
        }

        .btn-action.delete:hover {
            background: #FFEBEE;
            color: #DC3545;
        }

        .btn-action.view:hover {
            background: #E3F2FD;
            color: #1976D2;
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
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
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

        .comment-content-preview {
            background: #F8FFFC;
            padding: 1rem;
            border-radius: 8px;
            border: 1px solid #E5E5E5;
            margin: 1rem 0;
            max-height: 200px;
            overflow-y: auto;
        }

        .comment-content-preview p {
            margin: 0;
            color: #0A0A0A;
            line-height: 1.6;
        }

        @media (max-width: 1024px) {
            .comment-table {
                display: block;
                overflow-x: auto;
            }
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

            .filter-bar select {
                width: 100%;
            }

            .comment-table th,
            .comment-table td {
                padding: 0.6rem 0.8rem;
                font-size: 0.8rem;
            }

            .comment-cell {
                max-width: 150px;
            }

            .stats-row {
                gap: 1rem;
            }

            .actions-cell {
                flex-wrap: wrap;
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
                    <h1><i class="fas fa-comments" style="color: var(--primary);"></i> Manage Comments</h1>
                    <p class="text-muted">View, moderate, and manage all comments on the platform</p>
                </div>
                <div>
                    <span class="badge badge-info"><i class="fas fa-comment"></i> <?= number_format($total) ?> total</span>
                </div>
            </div>

            <!-- Stats Row -->
            <div class="stats-row">
                <div class="stat-item">
                    <i class="fas fa-check-circle"></i>
                    <strong><?= number_format(getTotalComments()) ?></strong> Total Comments
                </div>
                <div class="stat-item">
                    <i class="fas fa-clock"></i>
                    <strong><?= getNewCommentsCount(7) ?></strong> This Week
                </div>
                <div class="stat-item">
                    <i class="fas fa-calendar-alt"></i>
                    <strong><?= getNewCommentsCount(30) ?></strong> This Month
                </div>
                <div class="stat-item">
                    <i class="fas fa-thumbs-up"></i>
                    <strong><?= $pdo->query("SELECT COALESCE(SUM(likes), 0) as total FROM comments")->fetch(PDO::FETCH_ASSOC)['total'] ?></strong> Total Likes
                </div>
            </div>

            <!-- Filter Bar -->
            <form method="GET" action="" class="filter-bar">
                <div class="search-box">
                    <i class="fas fa-search"></i>
                    <input type="text" name="search" placeholder="Search comments or users..." value="<?= htmlspecialchars($search) ?>">
                </div>
                
                <select name="video_id">
                    <option value="0" <?= $video_id === 0 ? 'selected' : '' ?>>All Videos</option>
                    <?php foreach ($videoList as $video): ?>
                        <option value="<?= $video['id'] ?>" <?= $video_id == $video['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars(substr($video['title'], 0, 40)) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <select name="status">
                    <option value="all" <?= $status === 'all' ? 'selected' : '' ?>>All Status</option>
                    <option value="approved" <?= $status === 'approved' ? 'selected' : '' ?>>Approved</option>
                    <option value="pending" <?= $status === 'pending' ? 'selected' : '' ?>>Pending</option>
                </select>

                <select name="sort">
                    <option value="latest" <?= $sort === 'latest' ? 'selected' : '' ?>>Latest</option>
                    <option value="oldest" <?= $sort === 'oldest' ? 'selected' : '' ?>>Oldest</option>
                    <option value="likes" <?= $sort === 'likes' ? 'selected' : '' ?>>Most Liked</option>
                    <option value="popular" <?= $sort === 'popular' ? 'selected' : '' ?>>Most Popular</option>
                </select>

                <button type="submit" class="btn-filter"><i class="fas fa-filter"></i> Filter</button>
                <a href="comments.php" class="btn-reset"><i class="fas fa-times"></i> Reset</a>
            </form>

            <!-- Comments Table -->
            <?php if (!empty($comments)): ?>
            <div class="table-container">
                <table class="comment-table">
                    <thead>
                        <tr>
                            <th>Comment</th>
                            <th>User</th>
                            <th>Video</th>
                            <th>Likes</th>
                            <th>Replies</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($comments as $comment): ?>
                            <tr>
                                <td class="comment-cell">
                                    <div class="comment-text"><?= getCommentExcerpt($comment['comment'], 80) ?></div>
                                    <div class="comment-meta">
                                        <i class="far fa-clock"></i> <?= time_ago($comment['created_at']) ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="user-cell">
                                        <div class="user-avatar-sm">
                                            <?php if (!empty($comment['avatar'])): ?>
                                                <img src="../assets/uploads/avatars/<?= htmlspecialchars($comment['avatar']) ?>" alt="Avatar">
                                            <?php else: ?>
                                                <?= strtoupper(substr($comment['username'], 0, 1)) ?>
                                            <?php endif; ?>
                                        </div>
                                        <div class="user-info">
                                            <div class="username"><?= htmlspecialchars($comment['username']) ?></div>
                                            <div class="channel"><?= htmlspecialchars($comment['channel_name'] ?? '') ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="video-info">
                                        <div class="video-title"><?= htmlspecialchars($comment['video_title']) ?></div>
                                        <div class="video-owner">
                                            <i class="fas fa-user"></i> <?= htmlspecialchars($comment['video_owner_name']) ?>
                                        </div>
                                    </div>
                                </td>
                                <td><?= formatNumber($comment['likes']) ?></td>
                                <td><?= formatNumber($comment['reply_count'] ?? 0) ?></td>
                                <td><?= getStatusBadge($comment['is_approved']) ?></td>
                                <td>
                                    <div class="actions-cell">
                                        <a href="../video.php?id=<?= $comment['video_id'] ?>#comment-<?= $comment['id'] ?>" target="_blank" class="btn-action view" title="View Comment">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <?php if (!$comment['is_approved']): ?>
                                            <button class="btn-action approve" onclick="approveComment(<?= $comment['id'] ?>)" title="Approve Comment">
                                                <i class="fas fa-check"></i>
                                            </button>
                                        <?php endif; ?>
                                        <button class="btn-action delete" onclick="deleteComment(<?= $comment['id'] ?>)" title="Delete Comment">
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
                        <a href="?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>&video_id=<?= $video_id ?>&status=<?= urlencode($status) ?>&sort=<?= urlencode($sort) ?>">
                            <i class="fas fa-chevron-left"></i>
                        </a>
                    <?php endif; ?>
                    
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <?php if ($i == $page): ?>
                            <span class="active"><?= $i ?></span>
                        <?php else: ?>
                            <a href="?page=<?= $i ?>&search=<?= urlencode($search) ?>&video_id=<?= $video_id ?>&status=<?= urlencode($status) ?>&sort=<?= urlencode($sort) ?>">
                                <?= $i ?>
                            </a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    
                    <?php if ($page < $total_pages): ?>
                        <a href="?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>&video_id=<?= $video_id ?>&status=<?= urlencode($status) ?>&sort=<?= urlencode($sort) ?>">
                            <i class="fas fa-chevron-right"></i>
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php else: ?>
                <!-- Empty State -->
                <div class="empty-state">
                    <i class="fas fa-comment-slash"></i>
                    <h3>No Comments Found</h3>
                    <p>Try adjusting your search or filter criteria.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Delete Modal -->
    <div class="modal-overlay" id="deleteModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-trash" style="color: #DC3545;"></i> Delete Comment</h3>
                <button class="modal-close" onclick="closeModal('deleteModal')">&times;</button>
            </div>
            <div class="modal-body">
                <p style="color: #DC3545; font-weight: 500;">⚠️ This action cannot be undone!</p>
                <p>Are you sure you want to permanently delete this comment?</p>
                <div class="comment-content-preview">
                    <p id="deleteCommentPreview">Loading comment...</p>
                </div>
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
        let currentCommentId = null;
        let currentCommentText = '';

        // Approve comment
        function approveComment(commentId) {
            if (!confirm('Approve this comment?')) {
                return;
            }

            fetch('api/approve-comment.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ comment_id: commentId })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert('Failed to approve comment: ' + data.message);
                }
            })
            .catch(error => {
                alert('Error: ' + error.message);
            });
        }

        // Delete comment
        function deleteComment(commentId, commentText = '') {
            currentCommentId = commentId;
            currentCommentText = commentText;
            
            // Find the comment text from the table row
            const row = event.target.closest('tr');
            if (row) {
                const commentCell = row.querySelector('.comment-text');
                if (commentCell) {
                    currentCommentText = commentCell.textContent.trim();
                }
            }
            
            document.getElementById('deleteCommentPreview').textContent = currentCommentText || 'Loading comment...';
            document.getElementById('deleteModal').classList.add('active');
            document.getElementById('deleteConfirm').value = '';
        }

        function confirmDelete() {
            const confirmText = document.getElementById('deleteConfirm').value;
            if (confirmText !== 'DELETE') {
                alert('Please type "DELETE" to confirm.');
                return;
            }

            const btn = document.querySelector('#deleteModal .btn-modal.danger');
            const originalText = btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
            btn.disabled = true;

            fetch('api/delete-comment-admin.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ comment_id: currentCommentId })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Comment deleted successfully!');
                    location.reload();
                } else {
                    alert('Failed to delete comment: ' + data.message);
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