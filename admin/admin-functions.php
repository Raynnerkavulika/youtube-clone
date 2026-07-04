<?php
// Admin helper functions

function getTotalUsers() {
    global $pdo;
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM users");
    return $stmt->fetch(PDO::FETCH_ASSOC)['count'];
}

function getTotalVideos() {
    global $pdo;
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM videos");
    return $stmt->fetch(PDO::FETCH_ASSOC)['count'];
}

function getTotalComments() {
    global $pdo;
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM comments");
    return $stmt->fetch(PDO::FETCH_ASSOC)['count'];
}

function getTotalReports() {
    global $pdo;
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM reported_content");
    return $stmt->fetch(PDO::FETCH_ASSOC)['count'];
}

function getPendingReportsCount() {
    global $pdo;
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM reported_content WHERE status = 'pending'");
    return $stmt->fetch(PDO::FETCH_ASSOC)['count'];
}

function getRecentActivities($limit = 10) {
    global $pdo;
    // Cast to int for safety
    $limit = (int)$limit;
    
    $sql = "
        SELECT l.*, u.username 
        FROM activity_logs l
        LEFT JOIN users u ON l.user_id = u.id
        ORDER BY l.created_at DESC
        LIMIT {$limit}
    ";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getMonthlyStats() {
    global $pdo;
    $stats = [];
    for ($i = 5; $i >= 0; $i--) {
        $month = date('Y-m', strtotime("-$i months"));
        $label = date('M', strtotime("-$i months"));
        
        $stmt = $pdo->prepare("
            SELECT 
                (SELECT COUNT(*) FROM users WHERE DATE_FORMAT(created_at, '%Y-%m') = ?) as users,
                (SELECT COUNT(*) FROM videos WHERE DATE_FORMAT(created_at, '%Y-%m') = ?) as videos
        ");
        $stmt->execute([$month, $month]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        $stats[$label] = [
            'users' => (int)$result['users'],
            'videos' => (int)$result['videos']
        ];
    }
    return $stats;
}

function getActivityIcon($action) {
    $icons = [
        'admin_login' => 'sign-in-alt',
        'user_delete' => 'user-times',
        'video_delete' => 'trash',
        'comment_delete' => 'comment-slash',
        'user_ban' => 'ban',
        'user_unban' => 'check',
        'report_resolve' => 'check-double',
        'settings_update' => 'cog',
        'video_feature' => 'star',
        'video_unfeature' => 'star-o'
    ];
    return $icons[$action] ?? 'circle';
}

// Additional admin functions
function getAdminById($admin_id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM admin_users WHERE id = ?");
    $stmt->execute([$admin_id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function getAdminByUserId($user_id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM admin_users WHERE user_id = ?");
    $stmt->execute([$user_id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function getAllAdmins() {
    global $pdo;
    $stmt = $pdo->query("
        SELECT u.*, a.role, a.id as admin_id, a.created_at as admin_since
        FROM users u
        JOIN admin_users a ON u.id = a.user_id
        ORDER BY a.created_at DESC
    ");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function isAdmin($user_id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT id FROM admin_users WHERE user_id = ?");
    $stmt->execute([$user_id]);
    return $stmt->rowCount() > 0;
}

function getAdminRole($user_id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT role FROM admin_users WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result['role'] ?? null;
}

function hasAdminPermission($user_id, $permission) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT permissions FROM admin_users WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$result) return false;
    
    $permissions = json_decode($result['permissions'], true);
    
    // Super admin has all permissions
    if (isset($permissions['all']) && $permissions['all'] === true) {
        return true;
    }
    
    return isset($permissions[$permission]) && $permissions[$permission] === true;
}

function logAdminActivity($admin_id, $action, $details) {
    global $pdo;
    $stmt = $pdo->prepare("
        INSERT INTO activity_logs (user_id, action, details, ip_address, user_agent) 
        VALUES (?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $admin_id, 
        $action, 
        $details, 
        $_SERVER['REMOTE_ADDR'], 
        $_SERVER['HTTP_USER_AGENT']
    ]);
}

// REMOVED: getTotalEarnings() - Already exists in functions.php
// REMOVED: getPendingPayouts() - Not needed or can be added if not exists
// REMOVED: getTotalSubscribers() - Already exists in functions.php
// REMOVED: getTotalViews() - Can use existing functions

// Admin-specific functions that don't conflict
function getPendingPayoutsCount() {
    global $pdo;
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM payments WHERE status = 'pending'");
    return $stmt->fetch(PDO::FETCH_ASSOC)['count'];
}

function getTotalEarningsAdmin() {
    global $pdo;
    $stmt = $pdo->query("SELECT COALESCE(SUM(amount), 0) as total FROM payments WHERE status = 'completed'");
    return $stmt->fetch(PDO::FETCH_ASSOC)['total'];
}

function getTotalSubscribersAdmin() {
    global $pdo;
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM subscribers");
    return $stmt->fetch(PDO::FETCH_ASSOC)['count'];
}

function getTotalViewsAdmin() {
    global $pdo;
    $stmt = $pdo->query("SELECT COALESCE(SUM(views), 0) as total FROM videos");
    return $stmt->fetch(PDO::FETCH_ASSOC)['total'];
}

function getNewUsersCount($days = 30) {
    global $pdo;
    $days = (int)$days;
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as count 
        FROM users 
        WHERE created_at > DATE_SUB(NOW(), INTERVAL ? DAY)
    ");
    $stmt->execute([$days]);
    return $stmt->fetch(PDO::FETCH_ASSOC)['count'];
}

function getNewVideosCount($days = 30) {
    global $pdo;
    $days = (int)$days;
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as count 
        FROM videos 
        WHERE created_at > DATE_SUB(NOW(), INTERVAL ? DAY)
    ");
    $stmt->execute([$days]);
    return $stmt->fetch(PDO::FETCH_ASSOC)['count'];
}

function getNewCommentsCount($days = 30) {
    global $pdo;
    $days = (int)$days;
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as count 
        FROM comments 
        WHERE created_at > DATE_SUB(NOW(), INTERVAL ? DAY)
    ");
    $stmt->execute([$days]);
    return $stmt->fetch(PDO::FETCH_ASSOC)['count'];
}

function getChannelWithMostSubscribers($limit = 5) {
    global $pdo;
    $limit = (int)$limit;
    $sql = "
        SELECT u.id, u.username, u.channel_name, u.total_subscribers 
        FROM users u
        WHERE u.total_subscribers > 0
        ORDER BY u.total_subscribers DESC
        LIMIT {$limit}
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getVideoWithMostViews($limit = 5) {
    global $pdo;
    $limit = (int)$limit;
    $sql = "
        SELECT v.id, v.title, v.views, u.username, u.channel_name 
        FROM videos v
        JOIN users u ON v.user_id = u.id
        WHERE v.status = 'published'
        ORDER BY v.views DESC
        LIMIT {$limit}
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getRecentReports($limit = 10) {
    global $pdo;
    $limit = (int)$limit;
    $sql = "
        SELECT r.*, u.username as reporter_name 
        FROM reported_content r
        LEFT JOIN users u ON r.reporter_user_id = u.id
        ORDER BY r.created_at DESC
        LIMIT {$limit}
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>