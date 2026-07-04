<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
require_once 'admin-functions.php';
require_once 'auth-check.php';

// Check permission
if (!hasAdminPermission($_SESSION['admin_user_id'], 'manage_reports')) {
    header('Location: dashboard.php?error=permission_denied');
    exit;
}

$status = isset($_GET['status']) ? $_GET['status'] : 'pending';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

// FIX: Cast limit and offset to int and use in query
$limit = (int)$limit;
$offset = (int)$offset;

// Get reports
$sql = "
    SELECT r.*, 
           ru.username as reporter_name,
           u.username as reported_user,
           v.title as video_title,
           c.comment as comment_text,
           ru2.username as reviewer_name
    FROM reported_content r
    LEFT JOIN users ru ON r.reporter_user_id = ru.id
    LEFT JOIN users u ON r.user_id = u.id
    LEFT JOIN videos v ON r.video_id = v.id
    LEFT JOIN comments c ON r.comment_id = c.id
    LEFT JOIN users ru2 ON r.reviewed_by = ru2.id
    WHERE r.status = ?
    ORDER BY r.created_at DESC
    LIMIT {$limit} OFFSET {$offset}
";

$stmt = $pdo->prepare($sql);
$stmt->execute([$status]);
$reports = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get total count
$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM reported_content WHERE status = ?");
$stmt->execute([$status]);
$total = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
$total_pages = ceil($total / $limit);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - Admin Panel</title>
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

        .badge-danger {
            background: #FFEBEE;
            color: #DC3545;
        }

        .badge-info {
            background: #E3F2FD;
            color: #1976D2;
        }

        .filter-tabs {
            display: flex;
            gap: 0.5rem;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
        }
        
        .filter-tabs a {
            padding: 0.5rem 1.2rem;
            border-radius: 8px;
            text-decoration: none;
            color: #606060;
            font-weight: 500;
            font-size: 0.9rem;
            transition: all 0.3s ease;
            border: 1px solid transparent;
        }
        
        .filter-tabs a:hover {
            background: #F8FFFC;
            color: var(--primary-dark);
        }
        
        .filter-tabs a.active {
            background: var(--primary-gradient);
            color: #FFFFFF;
            border-color: var(--primary);
        }
        
        .report-card {
            background: #FFFFFF;
            border: 1px solid #E5E5E5;
            border-radius: 12px;
            padding: 1.2rem;
            margin-bottom: 1rem;
            transition: all 0.3s ease;
        }
        
        .report-card:hover {
            border-color: var(--primary-light);
            box-shadow: 0 4px 15px rgba(0, 184, 148, 0.05);
        }
        
        .report-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            flex-wrap: wrap;
            gap: 0.5rem;
            margin-bottom: 0.5rem;
        }
        
        .report-header .report-type {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .report-header .report-type .icon {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #FFFFFF;
            font-size: 0.8rem;
            flex-shrink: 0;
        }
        
        .report-header .report-type .icon.video { background: #FF9800; }
        .report-header .report-type .icon.comment { background: #2196F3; }
        .report-header .report-type .icon.user { background: #DC3545; }
        .report-header .report-type .icon.general { background: #6c757d; }
        
        .report-header .report-date {
            color: #888888;
            font-size: 0.85rem;
        }
        
        .report-content {
            color: #0A0A0A;
            font-size: 0.95rem;
            margin-bottom: 0.5rem;
        }
        
        .report-meta {
            color: #888888;
            font-size: 0.85rem;
            display: flex;
            flex-wrap: wrap;
            gap: 1rem;
            margin-top: 0.5rem;
        }
        
        .report-meta span {
            display: flex;
            align-items: center;
            gap: 0.3rem;
        }
        
        .report-meta strong {
            color: #0A0A0A;
        }
        
        .report-actions {
            display: flex;
            gap: 0.5rem;
            margin-top: 1rem;
            flex-wrap: wrap;
        }
        
        .btn-action {
            padding: 0.4rem 1rem;
            border: none;
            border-radius: 8px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 0.85rem;
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
        }
        
        .btn-action.success {
            background: var(--primary-gradient);
            color: #FFFFFF;
        }
        
        .btn-action.success:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0, 184, 148, 0.3);
        }
        
        .btn-action.danger {
            background: #DC3545;
            color: #FFFFFF;
        }
        
        .btn-action.danger:hover {
            background: #C82333;
            transform: translateY(-2px);
        }
        
        .btn-action.secondary {
            background: #F1F1F1;
            color: #0A0A0A;
        }
        
        .btn-action.secondary:hover {
            background: #E5E5E5;
        }
        
        .btn-action.primary {
            background: #007bff;
            color: #FFFFFF;
        }
        
        .btn-action.primary:hover {
            background: #0056b3;
            transform: translateY(-2px);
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

        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            color: #888888;
        }

        .empty-state i {
            font-size: 3rem;
            display: block;
            margin-bottom: 1rem;
            color: var(--primary);
        }

        .empty-state h3 {
            color: #0A0A0A;
            margin-bottom: 0.5rem;
        }

        @media (max-width: 768px) {
            .admin-container {
                padding: 1rem;
            }

            .filter-tabs {
                overflow-x: auto;
                flex-wrap: nowrap;
            }
            
            .filter-tabs a {
                white-space: nowrap;
                font-size: 0.8rem;
                padding: 0.4rem 0.8rem;
            }
            
            .report-header {
                flex-direction: column;
            }
            
            .report-actions {
                flex-wrap: wrap;
            }

            .report-meta {
                flex-direction: column;
                gap: 0.3rem;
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
                    <h1><i class="fas fa-flag" style="color: var(--primary);"></i> Reports</h1>
                    <p class="text-muted">Review and manage reported content</p>
                </div>
                <div>
                    <span class="badge badge-danger"><i class="fas fa-circle" style="font-size: 0.5rem;"></i> <?= getPendingReportsCount() ?> pending</span>
                </div>
            </div>
            
            <div class="filter-tabs">
                <a href="?status=pending" class="<?= $status === 'pending' ? 'active' : '' ?>">
                    <i class="fas fa-clock"></i> Pending
                </a>
                <a href="?status=reviewed" class="<?= $status === 'reviewed' ? 'active' : '' ?>">
                    <i class="fas fa-check-circle"></i> Reviewed
                </a>
                <a href="?status=action_taken" class="<?= $status === 'action_taken' ? 'active' : '' ?>">
                    <i class="fas fa-gavel"></i> Action Taken
                </a>
                <a href="?status=dismissed" class="<?= $status === 'dismissed' ? 'active' : '' ?>">
                    <i class="fas fa-times-circle"></i> Dismissed
                </a>
            </div>
            
            <?php if (!empty($reports)): ?>
                <?php foreach ($reports as $report): ?>
                    <div class="report-card">
                        <div class="report-header">
                            <div class="report-type">
                                <?php if ($report['video_id']): ?>
                                    <span class="icon video"><i class="fas fa-video"></i></span>
                                    <strong>Video Report</strong>
                                <?php elseif ($report['comment_id']): ?>
                                    <span class="icon comment"><i class="fas fa-comment"></i></span>
                                    <strong>Comment Report</strong>
                                <?php elseif ($report['user_id']): ?>
                                    <span class="icon user"><i class="fas fa-user"></i></span>
                                    <strong>User Report</strong>
                                <?php else: ?>
                                    <span class="icon general"><i class="fas fa-flag"></i></span>
                                    <strong>General Report</strong>
                                <?php endif; ?>
                                <span class="badge <?= $report['status'] === 'pending' ? 'badge-danger' : 'badge-info' ?>">
                                    <?= ucfirst($report['status']) ?>
                                </span>
                            </div>
                            <span class="report-date">
                                <i class="far fa-clock"></i> <?= time_ago($report['created_at']) ?>
                            </span>
                        </div>
                        
                        <div class="report-content">
                            <strong>Reason:</strong> <?= htmlspecialchars($report['reason']) ?>
                        </div>
                        
                        <?php if ($report['details']): ?>
                            <div class="report-content" style="color: #606060; font-size: 0.9rem;">
                                <strong>Details:</strong> <?= nl2br(htmlspecialchars($report['details'])) ?>
                            </div>
                        <?php endif; ?>
                        
                        <div class="report-meta">
                            <span><i class="fas fa-user"></i> Reported by: <strong><?= htmlspecialchars($report['reporter_name'] ?? 'Unknown') ?></strong></span>
                            <?php if ($report['reported_user']): ?>
                                <span><i class="fas fa-user"></i> Reported user: <strong><?= htmlspecialchars($report['reported_user']) ?></strong></span>
                            <?php endif; ?>
                            <?php if ($report['video_title']): ?>
                                <span><i class="fas fa-video"></i> Video: <strong><?= htmlspecialchars($report['video_title']) ?></strong></span>
                            <?php endif; ?>
                            <?php if ($report['comment_text']): ?>
                                <span><i class="fas fa-comment"></i> Comment: <strong><?= htmlspecialchars(substr($report['comment_text'], 0, 50)) ?>...</strong></span>
                            <?php endif; ?>
                            <?php if ($report['reviewer_name']): ?>
                                <span><i class="fas fa-check-circle"></i> Reviewed by: <strong><?= htmlspecialchars($report['reviewer_name']) ?></strong></span>
                            <?php endif; ?>
                        </div>
                        
                        <?php if ($report['status'] === 'pending'): ?>
                            <div class="report-actions">
                                <form method="POST" action="api/resolve-report.php" style="display: inline;">
                                    <input type="hidden" name="report_id" value="<?= $report['id'] ?>">
                                    <input type="hidden" name="action" value="action_taken">
                                    <button type="submit" class="btn-action success">
                                        <i class="fas fa-check"></i> Take Action
                                    </button>
                                </form>
                                <form method="POST" action="api/resolve-report.php" style="display: inline;">
                                    <input type="hidden" name="report_id" value="<?= $report['id'] ?>">
                                    <input type="hidden" name="action" value="dismissed">
                                    <button type="submit" class="btn-action secondary">
                                        <i class="fas fa-times"></i> Dismiss
                                    </button>
                                </form>
                                <?php if ($report['video_id']): ?>
                                    <a href="../video.php?id=<?= $report['video_id'] ?>" target="_blank" class="btn-action primary">
                                        <i class="fas fa-eye"></i> View
                                    </a>
                                <?php endif; ?>
                                <?php if ($report['comment_id']): ?>
                                    <a href="../video.php?id=<?= $report['video_id'] ?>#comment-<?= $report['comment_id'] ?>" target="_blank" class="btn-action primary">
                                        <i class="fas fa-eye"></i> View Comment
                                    </a>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-check-circle"></i>
                    <h3>No <?= $status ?> reports</h3>
                    <p>All <?= $status ?> reports have been handled.</p>
                </div>
            <?php endif; ?>
            
            <?php if ($total_pages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                        <a href="?status=<?= $status ?>&page=<?= $page - 1 ?>">
                            <i class="fas fa-chevron-left"></i>
                        </a>
                    <?php endif; ?>
                    
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <?php if ($i == $page): ?>
                            <span class="active"><?= $i ?></span>
                        <?php else: ?>
                            <a href="?status=<?= $status ?>&page=<?= $i ?>"><?= $i ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    
                    <?php if ($page < $total_pages): ?>
                        <a href="?status=<?= $status ?>&page=<?= $page + 1 ?>">
                            <i class="fas fa-chevron-right"></i>
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Auto-hide any alerts after 5 seconds
        setTimeout(() => {
            document.querySelectorAll('.alert').forEach(alert => {
                alert.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
                alert.style.opacity = '0';
                alert.style.transform = 'translateY(-10px)';
                setTimeout(() => alert.remove(), 600);
            });
        }, 5000);

        console.log('📋 Reports page loaded successfully!');
    </script>

    <?php include 'includes/admin-footer.php'; ?>
</body>
</html>