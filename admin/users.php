<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
require_once 'admin-functions.php';
require_once 'auth-check.php';

// Check permission
if (!hasAdminPermission($_SESSION['admin_user_id'], 'manage_users')) {
    header('Location: dashboard.php?error=permission_denied');
    exit;
}

$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 20;
$offset = ($page - 1) * $limit;
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Build query
$where = "WHERE 1=1";
$params = [];
if ($search) {
    $where .= " AND (username LIKE ? OR email LIKE ? OR channel_name LIKE ?)";
    $params = ["%$search%", "%$search%", "%$search%"];
}

// Get users - FIXED: Cast limit and offset to int and use in query
$limit = (int)$limit;
$offset = (int)$offset;

$sql = "
    SELECT u.*, 
           (SELECT COUNT(*) FROM videos WHERE user_id = u.id) as video_count,
           (SELECT COUNT(*) FROM subscribers WHERE channel_id = u.id) as subscriber_count
    FROM users u
    $where
    ORDER BY u.created_at DESC
    LIMIT {$limit} OFFSET {$offset}
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get total count
$countSql = "SELECT COUNT(*) as count FROM users $where";
$countStmt = $pdo->prepare($countSql);
$countStmt->execute($params);
$total = $countStmt->fetch(PDO::FETCH_ASSOC)['count'];
$total_pages = ceil($total / $limit);

function getRoleBadge($user_id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT role FROM admin_users WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $role = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($role) {
        $colors = [
            'super_admin' => 'danger',
            'admin' => 'warning',
            'moderator' => 'info'
        ];
        return '<span class="badge badge-' . ($colors[$role['role']] ?? 'secondary') . '">' . ucfirst($role['role']) . '</span>';
    }
    return '<span class="badge badge-secondary">User</span>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Users - Admin Panel</title>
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

        .badge-danger {
            background: #FFEBEE;
            color: #DC3545;
        }

        .badge-warning {
            background: #FFF3E0;
            color: #E65100;
        }

        .badge-secondary {
            background: #F5F5F5;
            color: #888888;
        }

        .table-container {
            overflow-x: auto;
            background: #FFFFFF;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        table thead {
            background: #F8FAFB;
        }
        
        table th {
            padding: 0.8rem 1rem;
            text-align: left;
            font-weight: 600;
            font-size: 0.85rem;
            color: #606060;
            border-bottom: 1px solid #E5E5E5;
        }
        
        table td {
            padding: 0.8rem 1rem;
            border-bottom: 1px solid #F5F5F5;
            font-size: 0.9rem;
            vertical-align: middle;
        }
        
        table tr:hover {
            background: #F8FFFC;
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
        
        .user-cell {
            display: flex;
            align-items: center;
            gap: 0.8rem;
        }
        
        .user-cell .user-info {
            line-height: 1.3;
        }
        
        .user-cell .user-info .username {
            font-weight: 600;
            color: #0A0A0A;
        }
        
        .user-cell .user-info .email {
            color: #888888;
            font-size: 0.8rem;
        }
        
        .actions-cell {
            display: flex;
            gap: 0.3rem;
            flex-wrap: wrap;
        }
        
        .btn-icon {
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
        
        .btn-icon:hover {
            background: #F0F0F0;
            color: #0A0A0A;
        }
        
        .btn-icon.danger:hover {
            background: #FFEBEE;
            color: #DC3545;
        }
        
        .btn-icon.success:hover {
            background: #E6F9F1;
            color: var(--primary);
        }
        
        .search-bar {
            display: flex;
            gap: 1rem;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
            align-items: center;
        }
        
        .search-bar form {
            display: flex;
            gap: 0.5rem;
            flex: 1;
            flex-wrap: wrap;
        }
        
        .search-bar input {
            flex: 1;
            min-width: 200px;
            padding: 0.6rem 1rem;
            border: 1px solid #E5E5E5;
            border-radius: 8px;
            font-size: 0.9rem;
            transition: all 0.3s ease;
        }
        
        .search-bar input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(0, 184, 148, 0.1);
        }
        
        .search-bar .btn-search {
            padding: 0.6rem 1.5rem;
            background: var(--primary-gradient);
            color: #FFFFFF;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .search-bar .btn-search:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0, 184, 148, 0.3);
        }
        
        .search-bar .btn-search.clear {
            background: #F1F1F1;
            color: #0A0A0A;
            text-decoration: none;
        }
        
        .search-bar .btn-search.clear:hover {
            background: #E5E5E5;
        }
        
        .pagination {
            display: flex;
            justify-content: center;
            gap: 0.5rem;
            margin-top: 2rem;
            flex-wrap: wrap;
        }
        
        .pagination a, .pagination span {
            padding: 0.4rem 0.8rem;
            border-radius: 8px;
            border: 1px solid #E5E5E5;
            text-decoration: none;
            color: #0A0A0A;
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
            color: #00b894;
        }

        .empty-state h3 {
            color: #0A0A0A;
            margin-bottom: 0.5rem;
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

        @media (max-width: 768px) {
            .admin-container {
                padding: 1rem;
            }

            .search-bar {
                flex-direction: column;
            }
            
            .search-bar form {
                flex-direction: column;
            }

            .search-bar input {
                width: 100%;
            }
            
            .search-bar .btn-search {
                width: 100%;
                justify-content: center;
            }
            
            table td, table th {
                padding: 0.6rem 0.8rem;
                font-size: 0.8rem;
            }
            
            .user-cell .user-info .email {
                font-size: 0.7rem;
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
                    <h1><i class="fas fa-users" style="color: var(--primary);"></i> Users</h1>
                    <p class="text-muted">Manage all users on the platform</p>
                </div>
                <div>
                    <span class="badge badge-info"><i class="fas fa-users"></i> <?= number_format($total) ?> total</span>
                </div>
            </div>
            
            <div class="search-bar">
                <form method="GET">
                    <input type="text" name="search" placeholder="Search by username, email, or channel..." value="<?= htmlspecialchars($search) ?>">
                    <button type="submit" class="btn-search"><i class="fas fa-search"></i> Search</button>
                    <?php if ($search): ?>
                        <a href="users.php" class="btn-search clear">Clear</a>
                    <?php endif; ?>
                </form>
            </div>
            
            <?php if (!empty($users)): ?>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Channel</th>
                            <th>Videos</th>
                            <th>Subscribers</th>
                            <th>Joined</th>
                            <th>Role</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                            <tr>
                                <td>
                                    <div class="user-cell">
                                        <div class="user-avatar-sm">
                                            <?php if (!empty($user['avatar'])): ?>
                                                <img src="../assets/uploads/avatars/<?= htmlspecialchars($user['avatar']) ?>" alt="Avatar">
                                            <?php else: ?>
                                                <?= strtoupper(substr($user['username'], 0, 1)) ?>
                                            <?php endif; ?>
                                        </div>
                                        <div class="user-info">
                                            <div class="username"><?= htmlspecialchars($user['username']) ?></div>
                                            <div class="email"><?= htmlspecialchars($user['email']) ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td><?= htmlspecialchars($user['channel_name'] ?? '—') ?></td>
                                <td><?= number_format($user['video_count'] ?? 0) ?></td>
                                <td><?= number_format($user['subscriber_count'] ?? 0) ?></td>
                                <td><?= date('M d, Y', strtotime($user['created_at'])) ?></td>
                                <td><?= getRoleBadge($user['id']) ?></td>
                                <td>
                                    <div class="actions-cell">
                                        <a href="../channel.php?id=<?= $user['id'] ?>" target="_blank" class="btn-icon" title="View Channel">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <button onclick="banUser(<?= $user['id'] ?>)" class="btn-icon danger" title="Ban User">
                                            <i class="fas fa-ban"></i>
                                        </button>
                                        <button onclick="deleteUser(<?= $user['id'] ?>)" class="btn-icon danger" title="Delete User">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <?php if ($total_pages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                        <a href="?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>"><i class="fas fa-chevron-left"></i></a>
                    <?php endif; ?>
                    
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <?php if ($i == $page): ?>
                            <span class="active"><?= $i ?></span>
                        <?php else: ?>
                            <a href="?page=<?= $i ?>&search=<?= urlencode($search) ?>"><?= $i ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    
                    <?php if ($page < $total_pages): ?>
                        <a href="?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>"><i class="fas fa-chevron-right"></i></a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-users-slash"></i>
                    <h3>No Users Found</h3>
                    <p>Try adjusting your search criteria.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Ban User Modal -->
    <div class="modal-overlay" id="banModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-ban" style="color: #DC3545;"></i> Ban User</h3>
                <button class="modal-close" onclick="closeModal('banModal')">&times;</button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to ban this user?</p>
                <p style="color: #606060; font-size: 0.9rem; margin-top: 0.5rem;">Banned users will not be able to access the platform.</p>
            </div>
            <div class="modal-footer">
                <button class="btn-modal secondary" onclick="closeModal('banModal')">Cancel</button>
                <button class="btn-modal danger" id="confirmBanBtn"><i class="fas fa-ban"></i> Ban User</button>
            </div>
        </div>
    </div>

    <!-- Delete User Modal -->
    <div class="modal-overlay" id="deleteModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-trash" style="color: #DC3545;"></i> Delete User</h3>
                <button class="modal-close" onclick="closeModal('deleteModal')">&times;</button>
            </div>
            <div class="modal-body">
                <p style="color: #DC3545; font-weight: 500;">⚠️ This action cannot be undone!</p>
                <p>Are you sure you want to permanently delete this user?</p>
                <p style="color: #606060; font-size: 0.9rem; margin-top: 0.5rem;">This will also delete all videos, comments, and interactions.</p>
                <div style="margin-top: 1rem;">
                    <label style="font-weight: 600; display: block; margin-bottom: 0.3rem;">Type "DELETE" to confirm</label>
                    <input type="text" id="deleteConfirm" placeholder="Type DELETE here" style="width: 100%; padding: 0.6rem; border: 1px solid #E5E5E5; border-radius: 8px;">
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn-modal secondary" onclick="closeModal('deleteModal')">Cancel</button>
                <button class="btn-modal danger" id="confirmDeleteBtn"><i class="fas fa-trash"></i> Delete</button>
            </div>
        </div>
    </div>

    <script>
        let currentUserId = null;

        // Ban user
        function banUser(userId) {
            currentUserId = userId;
            document.getElementById('banModal').classList.add('active');
        }

        document.getElementById('confirmBanBtn').addEventListener('click', function() {
            const btn = this;
            const originalText = btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
            btn.disabled = true;

            fetch('api/ban-user.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ user_id: currentUserId })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('User banned successfully!');
                    location.reload();
                } else {
                    alert('Failed to ban user: ' + data.message);
                    btn.innerHTML = originalText;
                    btn.disabled = false;
                }
            })
            .catch(error => {
                alert('Error: ' + error.message);
                btn.innerHTML = originalText;
                btn.disabled = false;
            });
        });

        // Delete user
        function deleteUser(userId) {
            currentUserId = userId;
            document.getElementById('deleteModal').classList.add('active');
            document.getElementById('deleteConfirm').value = '';
        }

        document.getElementById('confirmDeleteBtn').addEventListener('click', function() {
            const confirmText = document.getElementById('deleteConfirm').value;
            if (confirmText !== 'DELETE') {
                alert('Please type "DELETE" to confirm.');
                return;
            }

            const btn = this;
            const originalText = btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
            btn.disabled = true;

            fetch('api/delete-user.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ user_id: currentUserId })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('User deleted successfully!');
                    location.reload();
                } else {
                    alert('Failed to delete user: ' + data.message);
                    btn.innerHTML = originalText;
                    btn.disabled = false;
                }
            })
            .catch(error => {
                alert('Error: ' + error.message);
                btn.innerHTML = originalText;
                btn.disabled = false;
            });
        });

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
</body>
</html>