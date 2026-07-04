<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
require_once 'admin-functions.php';
require_once 'auth-check.php';

// Get admin info
$admin_id = $_SESSION['admin_user_id'];
$stmt = $pdo->prepare("
    SELECT u.*, a.role, a.permissions, a.created_at as admin_since
    FROM users u
    JOIN admin_users a ON u.id = a.user_id
    WHERE u.id = ?
");
$stmt->execute([$admin_id]);
$admin = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$admin) {
    header('Location: dashboard.php');
    exit;
}

// Handle form submissions
$success_message = '';
$error_message = '';
$active_tab = isset($_GET['tab']) ? $_GET['tab'] : 'profile';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    // Update profile
    if ($action === 'update_profile') {
        $full_name = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $bio = trim($_POST['bio'] ?? '');
        $location = trim($_POST['location'] ?? '');
        $website = trim($_POST['website'] ?? '');
        
        if (empty($full_name)) {
            $error_message = 'Please enter your full name';
        } elseif (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error_message = 'Please enter a valid email address';
        } else {
            try {
                // Check if email exists for other users
                $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
                $stmt->execute([$email, $admin_id]);
                if ($stmt->rowCount() > 0) {
                    $error_message = 'Email already in use by another user';
                } else {
                    $stmt = $pdo->prepare("
                        UPDATE users 
                        SET full_name = ?, email = ?, channel_description = ?, location = ?, website = ?
                        WHERE id = ?
                    ");
                    $stmt->execute([$full_name, $email, $bio, $location, $website, $admin_id]);
                    $success_message = 'Profile updated successfully!';
                    
                    // Refresh admin data
                    $stmt = $pdo->prepare("
                        SELECT u.*, a.role, a.permissions, a.created_at as admin_since
                        FROM users u
                        JOIN admin_users a ON u.id = a.user_id
                        WHERE u.id = ?
                    ");
                    $stmt->execute([$admin_id]);
                    $admin = $stmt->fetch(PDO::FETCH_ASSOC);
                }
            } catch (Exception $e) {
                $error_message = 'Failed to update profile: ' . $e->getMessage();
            }
        }
    }
    
    // Update avatar
    elseif ($action === 'update_avatar') {
        if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === 0) {
            $file = $_FILES['avatar'];
            $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            
            if (!in_array($file['type'], $allowed_types)) {
                $error_message = 'Invalid file type. Please upload JPG, PNG, GIF, or WEBP.';
            } elseif ($file['size'] > 5 * 1024 * 1024) {
                $error_message = 'File is too large. Maximum size is 5MB.';
            } else {
                $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
                $filename = 'admin_avatar_' . $admin_id . '_' . time() . '.' . $extension;
                $upload_path = '../assets/uploads/avatars/' . $filename;
                
                if (!file_exists('../assets/uploads/avatars/')) {
                    mkdir('../assets/uploads/avatars/', 0777, true);
                }
                
                if (move_uploaded_file($file['tmp_name'], $upload_path)) {
                    // Delete old avatar if exists
                    if (!empty($admin['avatar']) && file_exists('../assets/uploads/avatars/' . $admin['avatar'])) {
                        unlink('../assets/uploads/avatars/' . $admin['avatar']);
                    }
                    
                    $stmt = $pdo->prepare("UPDATE users SET avatar = ? WHERE id = ?");
                    $stmt->execute([$filename, $admin_id]);
                    $success_message = 'Avatar updated successfully!';
                    
                    // Refresh admin data
                    $admin['avatar'] = $filename;
                } else {
                    $error_message = 'Failed to upload avatar.';
                }
            }
        } else {
            $error_message = 'Please select an image to upload.';
        }
    }
    
    // Change password
    elseif ($action === 'change_password') {
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        
        if (empty($current_password)) {
            $error_message = 'Please enter your current password';
        } elseif (empty($new_password)) {
            $error_message = 'Please enter a new password';
        } elseif (strlen($new_password) < 8) {
            $error_message = 'Password must be at least 8 characters';
        } elseif (!preg_match('/[A-Z]/', $new_password) || !preg_match('/[a-z]/', $new_password) || !preg_match('/[0-9]/', $new_password)) {
            $error_message = 'Password must contain uppercase, lowercase, and number';
        } elseif ($new_password !== $confirm_password) {
            $error_message = 'Passwords do not match';
        } else {
            // Verify current password
            if (password_verify($current_password, $admin['password_hash'])) {
                $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
                $stmt->execute([$new_hash, $admin_id]);
                $success_message = 'Password changed successfully!';
                
                // Log activity
                logAdminActivity($admin_id, 'admin_password_change', 'Changed password');
            } else {
                $error_message = 'Current password is incorrect';
            }
        }
    }
}

// Get admin activity logs
$stmt = $pdo->prepare("
    SELECT * FROM activity_logs 
    WHERE user_id = ? 
    ORDER BY created_at DESC 
    LIMIT 20
");
$stmt->execute([$admin_id]);
$activity_logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get admin statistics
$admin_stats = [
    'total_videos' => $pdo->query("SELECT COUNT(*) FROM videos WHERE user_id = $admin_id")->fetchColumn(),
    'total_comments' => $pdo->query("SELECT COUNT(*) FROM comments WHERE user_id = $admin_id")->fetchColumn(),
    'total_subscribers' => $pdo->query("SELECT COUNT(*) FROM subscribers WHERE channel_id = $admin_id")->fetchColumn(),
    'admin_since' => date('M d, Y', strtotime($admin['admin_since'])),
];

// Helper function to get role badge
function getAdminRoleBadge($role) {
    $colors = [
        'super_admin' => '#FF4757',
        'admin' => '#FF6B81',
        'moderator' => '#2ED573'
    ];
    return '<span class="role-badge" style="background: ' . ($colors[$role] ?? '#6c757d') . '; padding: 0.2rem 0.8rem; border-radius: 20px; font-size: 0.75rem; font-weight: 600; color: #FFFFFF; display: inline-block;">' . ucfirst(str_replace('_', ' ', $role)) . '</span>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Profile - RayTube</title>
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

        .profile-container {
            max-width: 1000px;
            margin: 0 auto;
            padding: 2rem;
        }

        .profile-layout {
            display: grid;
            grid-template-columns: 300px 1fr;
            gap: 2rem;
        }

        /* Profile Sidebar */
        .profile-sidebar {
            background: #FFFFFF;
            border-radius: 16px;
            border: 1px solid #E5E5E5;
            padding: 2rem;
            text-align: center;
        }

        .profile-avatar {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            margin: 0 auto 1rem;
            overflow: hidden;
            border: 4px solid var(--primary);
            background: var(--primary-gradient);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
            font-weight: bold;
            color: #FFFFFF;
            position: relative;
        }

        .profile-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .profile-avatar .avatar-overlay {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            background: rgba(0,0,0,0.6);
            padding: 0.3rem;
            font-size: 0.7rem;
            opacity: 0;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .profile-avatar:hover .avatar-overlay {
            opacity: 1;
        }

        .profile-name {
            font-size: 1.3rem;
            font-weight: 700;
            color: #0A0A0A;
            margin-bottom: 0.2rem;
        }

        .profile-username {
            color: #888888;
            font-size: 0.9rem;
            margin-bottom: 0.5rem;
        }

        .profile-role {
            margin-bottom: 1rem;
        }

        .profile-stats {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 0.5rem;
            padding: 1rem 0;
            border-top: 1px solid #E5E5E5;
            border-bottom: 1px solid #E5E5E5;
            margin: 1rem 0;
        }

        .profile-stats .stat-item {
            text-align: center;
        }

        .profile-stats .stat-item .stat-value {
            font-size: 1.2rem;
            font-weight: 700;
            color: #0A0A0A;
        }

        .profile-stats .stat-item .stat-label {
            font-size: 0.7rem;
            color: #888888;
        }

        .profile-menu {
            display: flex;
            flex-direction: column;
            gap: 0.3rem;
            margin-top: 1rem;
        }

        .profile-menu .menu-item {
            display: flex;
            align-items: center;
            gap: 0.8rem;
            padding: 0.6rem 1rem;
            color: #606060;
            text-decoration: none;
            border-radius: 8px;
            transition: all 0.3s ease;
            font-weight: 500;
            font-size: 0.9rem;
            cursor: pointer;
            border: none;
            background: none;
            width: 100%;
            text-align: left;
        }

        .profile-menu .menu-item:hover {
            background: #F8FFFC;
            color: var(--primary-dark);
        }

        .profile-menu .menu-item.active {
            background: #F0FFF4;
            color: var(--primary-dark);
        }

        .profile-menu .menu-item i {
            width: 20px;
            text-align: center;
            font-size: 1rem;
        }

        /* Profile Content */
        .profile-content {
            background: #FFFFFF;
            border-radius: 16px;
            border: 1px solid #E5E5E5;
            padding: 2rem;
        }

        .profile-content .tab-content {
            display: none;
        }

        .profile-content .tab-content.active {
            display: block;
            animation: fadeIn 0.3s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .profile-content .tab-content h2 {
            font-size: 1.5rem;
            font-weight: 700;
            color: #0A0A0A;
            margin-bottom: 0.5rem;
        }

        .profile-content .tab-content .tab-description {
            color: #606060;
            margin-bottom: 2rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            font-weight: 600;
            color: #0A0A0A;
            margin-bottom: 0.5rem;
            font-size: 0.9rem;
        }

        .form-group label i {
            color: var(--primary);
            margin-right: 0.3rem;
        }

        .form-group .help-text {
            color: #888888;
            font-size: 0.8rem;
            margin-top: 0.3rem;
        }

        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 0.8rem 1rem;
            border: 2px solid #E5E5E5;
            border-radius: 10px;
            font-size: 1rem;
            transition: all 0.3s ease;
            background: #FAFBFC;
            color: #0A0A0A;
            font-family: inherit;
        }

        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: var(--primary);
            background: #FFFFFF;
            box-shadow: 0 0 0 4px rgba(0, 184, 148, 0.1);
        }

        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.5rem;
        }

        .btn-save {
            padding: 0.8rem 2rem;
            background: var(--primary-gradient);
            color: #FFFFFF;
            border: none;
            border-radius: 10px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-save:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(0, 184, 148, 0.3);
        }

        .btn-avatar-upload {
            padding: 0.4rem 1.2rem;
            background: #0A0A0A;
            color: #FFFFFF;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-avatar-upload:hover {
            background: #1A1A1A;
        }

        /* Activity Log */
        .activity-item {
            display: flex;
            gap: 1rem;
            padding: 0.8rem 0;
            border-bottom: 1px solid #F5F5F5;
            transition: all 0.3s ease;
        }

        .activity-item:hover {
            padding-left: 0.5rem;
            background: #F8FFFC;
            border-radius: 8px;
        }

        .activity-item .activity-icon {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: #F0F0F0;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #606060;
            flex-shrink: 0;
        }

        .activity-item .activity-content {
            flex: 1;
        }

        .activity-item .activity-content .activity-text {
            color: #0A0A0A;
            font-size: 0.9rem;
        }

        .activity-item .activity-content .activity-time {
            color: #888888;
            font-size: 0.8rem;
            margin-top: 0.2rem;
        }

        /* Alerts */
        .alert {
            padding: 1rem 1.2rem;
            border-radius: 12px;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.8rem;
            animation: slideDown 0.4s ease;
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

        .alert-success {
            background: #E8F5E9;
            color: #2E7D32;
            border: 1px solid #A5D6A7;
        }

        .alert-danger {
            background: #FFEBEE;
            color: #C62828;
            border: 1px solid #FFCDD2;
        }

        .alert .alert-icon {
            font-size: 1.5rem;
            flex-shrink: 0;
        }

        .alert .alert-text {
            flex: 1;
        }

        .alert .alert-text strong {
            display: block;
            margin-bottom: 0.2rem;
        }

        /* Responsive */
        @media (max-width: 1024px) {
            .profile-layout {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            .profile-container {
                padding: 1rem;
            }

            .profile-content {
                padding: 1rem;
            }

            .form-row {
                grid-template-columns: 1fr;
            }

            .profile-stats {
                grid-template-columns: 1fr;
            }

            .profile-avatar {
                width: 80px;
                height: 80px;
                font-size: 2rem;
            }
        }

        @media (max-width: 480px) {
            .profile-sidebar {
                padding: 1rem;
            }

            .profile-menu .menu-item {
                font-size: 0.8rem;
                padding: 0.4rem 0.8rem;
            }
        }
    </style>
</head>
<body>
    <?php include 'includes/admin-header.php'; ?>

    <div class="profile-container">
        <div class="profile-layout">
            <!-- Sidebar -->
            <div class="profile-sidebar">
                <div class="profile-avatar" id="avatarContainer">
                    <?php if (!empty($admin['avatar']) && file_exists('../assets/uploads/avatars/' . $admin['avatar'])): ?>
                        <img src="../assets/uploads/avatars/<?= htmlspecialchars($admin['avatar']) ?>" alt="Avatar" id="avatarPreview">
                    <?php else: ?>
                        <?= strtoupper(substr($admin['username'] ?? 'A', 0, 1)) ?>
                    <?php endif; ?>
                    <div class="avatar-overlay" onclick="document.getElementById('avatarInput').click()">
                        <i class="fas fa-camera"></i> Change
                    </div>
                </div>

                <div class="profile-name"><?= htmlspecialchars($admin['full_name'] ?? $admin['username']) ?></div>
                <div class="profile-username">@<?= htmlspecialchars($admin['username']) ?></div>
                <div class="profile-role"><?= getAdminRoleBadge($admin['role']) ?></div>

                <div class="profile-stats">
                    <div class="stat-item">
                        <div class="stat-value"><?= number_format($admin_stats['total_videos']) ?></div>
                        <div class="stat-label">Videos</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-value"><?= number_format($admin_stats['total_comments']) ?></div>
                        <div class="stat-label">Comments</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-value"><?= number_format($admin_stats['total_subscribers']) ?></div>
                        <div class="stat-label">Subscribers</div>
                    </div>
                </div>

                <div class="profile-menu">
                    <button class="menu-item active" data-tab="profile">
                        <i class="fas fa-user"></i> My Profile
                    </button>
                    <button class="menu-item" data-tab="security">
                        <i class="fas fa-shield-alt"></i> Security
                    </button>
                    <button class="menu-item" data-tab="activity">
                        <i class="fas fa-history"></i> Activity Log
                    </button>
                </div>

                <div style="margin-top: 1rem; padding-top: 1rem; border-top: 1px solid #E5E5E5;">
                    <p style="color: #888888; font-size: 0.8rem;">
                        <i class="fas fa-calendar-alt"></i> Admin since <?= $admin_stats['admin_since'] ?>
                    </p>
                </div>
            </div>

            <!-- Content -->
            <div class="profile-content">
                <?php if ($success_message): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle alert-icon"></i>
                        <div class="alert-text">
                            <strong>Success!</strong> <?= htmlspecialchars($success_message) ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($error_message): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-circle alert-icon"></i>
                        <div class="alert-text">
                            <strong>Error!</strong> <?= htmlspecialchars($error_message) ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Profile Tab -->
                <div class="tab-content active" id="tab-profile">
                    <h2><i class="fas fa-user-edit" style="color: var(--primary);"></i> My Profile</h2>
                    <p class="tab-description">Update your personal information and profile details.</p>

                    <form method="POST" action="" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="update_profile">

                        <div class="form-group">
                            <label for="full_name"><i class="fas fa-id-card"></i> Full Name</label>
                            <input type="text" id="full_name" name="full_name" value="<?= htmlspecialchars($admin['full_name'] ?? '') ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="email"><i class="fas fa-envelope"></i> Email Address</label>
                            <input type="email" id="email" name="email" value="<?= htmlspecialchars($admin['email']) ?>" required>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="location"><i class="fas fa-map-marker-alt"></i> Location</label>
                                <input type="text" id="location" name="location" value="<?= htmlspecialchars($admin['location'] ?? '') ?>" placeholder="City, Country">
                            </div>
                            <div class="form-group">
                                <label for="website"><i class="fas fa-globe"></i> Website</label>
                                <input type="url" id="website" name="website" value="<?= htmlspecialchars($admin['website'] ?? '') ?>" placeholder="https://example.com">
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="bio"><i class="fas fa-align-left"></i> Bio</label>
                            <textarea id="bio" name="bio" placeholder="Tell us about yourself"><?= htmlspecialchars($admin['channel_description'] ?? '') ?></textarea>
                            <div class="help-text">
                                <i class="fas fa-info-circle"></i> A brief description about yourself.
                            </div>
                        </div>

                        <button type="submit" class="btn-save">
                            <i class="fas fa-save"></i> Save Changes
                        </button>
                    </form>

                    <!-- Avatar Upload -->
                    <div style="margin-top: 2rem; padding-top: 2rem; border-top: 1px solid #E5E5E5;">
                        <h3 style="margin-bottom: 0.5rem;"><i class="fas fa-image" style="color: var(--primary);"></i> Profile Picture</h3>
                        <p style="color: #606060; margin-bottom: 1rem; font-size: 0.9rem;">Upload a new profile picture.</p>
                        
                        <form method="POST" action="" enctype="multipart/form-data">
                            <input type="hidden" name="action" value="update_avatar">
                            <div style="display: flex; gap: 1rem; align-items: center; flex-wrap: wrap;">
                                <div style="display: flex; gap: 0.5rem; align-items: center;">
                                    <input type="file" id="avatarInput" name="avatar" accept="image/*" style="display: none;" onchange="previewAvatar(this)">
                                    <button type="button" class="btn-avatar-upload" onclick="document.getElementById('avatarInput').click()">
                                        <i class="fas fa-upload"></i> Choose Image
                                    </button>
                                    <span style="color: #888888; font-size: 0.85rem;">Max 5MB, JPG, PNG, WEBP</span>
                                </div>
                                <button type="submit" class="btn-save" style="padding: 0.4rem 1.2rem; font-size: 0.9rem;">
                                    <i class="fas fa-upload"></i> Upload
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Security Tab -->
                <div class="tab-content" id="tab-security">
                    <h2><i class="fas fa-shield-alt" style="color: var(--primary);"></i> Security</h2>
                    <p class="tab-description">Update your password and security settings.</p>

                    <form method="POST" action="">
                        <input type="hidden" name="action" value="change_password">

                        <div class="form-group">
                            <label for="current_password"><i class="fas fa-unlock"></i> Current Password</label>
                            <input type="password" id="current_password" name="current_password" placeholder="Enter your current password" required>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="new_password"><i class="fas fa-lock"></i> New Password</label>
                                <input type="password" id="new_password" name="new_password" placeholder="Enter new password" required>
                                <div class="help-text">
                                    <i class="fas fa-info-circle"></i> Must be at least 8 characters with uppercase, lowercase, and number.
                                </div>
                            </div>
                            <div class="form-group">
                                <label for="confirm_password"><i class="fas fa-check-circle"></i> Confirm Password</label>
                                <input type="password" id="confirm_password" name="confirm_password" placeholder="Confirm new password" required>
                            </div>
                        </div>

                        <button type="submit" class="btn-save">
                            <i class="fas fa-key"></i> Change Password
                        </button>
                    </form>
                </div>

                <!-- Activity Tab -->
                <div class="tab-content" id="tab-activity">
                    <h2><i class="fas fa-history" style="color: var(--primary);"></i> Activity Log</h2>
                    <p class="tab-description">View your recent activity and actions.</p>

                    <?php if (!empty($activity_logs)): ?>
                        <?php foreach ($activity_logs as $log): ?>
                            <div class="activity-item">
                                <div class="activity-icon">
                                    <i class="fas fa-<?= getActivityIcon($log['action']) ?>"></i>
                                </div>
                                <div class="activity-content">
                                    <div class="activity-text"><?= htmlspecialchars($log['details']) ?></div>
                                    <div class="activity-time">
                                        <i class="far fa-clock"></i> <?= time_ago($log['created_at']) ?>
                                        <span style="margin-left: 1rem;">
                                            <i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($log['ip_address'] ?? 'Unknown IP') ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div style="text-align: center; padding: 3rem; color: #888888;">
                            <i class="fas fa-history" style="font-size: 3rem; display: block; margin-bottom: 1rem; color: var(--primary);"></i>
                            <p>No activity logs found.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Tab switching
        document.querySelectorAll('.profile-menu .menu-item').forEach(item => {
            item.addEventListener('click', function() {
                const tab = this.dataset.tab;
                
                // Update active states
                document.querySelectorAll('.profile-menu .menu-item').forEach(i => i.classList.remove('active'));
                this.classList.add('active');
                
                document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
                document.getElementById('tab-' + tab).classList.add('active');
            });
        });

        // Avatar preview
        function previewAvatar(input) {
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const preview = document.getElementById('avatarContainer');
                    const img = preview.querySelector('img') || document.createElement('img');
                    img.src = e.target.result;
                    img.alt = 'Avatar Preview';
                    preview.innerHTML = '';
                    preview.appendChild(img);
                    preview.appendChild(document.querySelector('.avatar-overlay').cloneNode(true));
                };
                reader.readAsDataURL(input.files[0]);
            }
        }

        // Auto-hide alerts after 5 seconds
        setTimeout(() => {
            document.querySelectorAll('.alert').forEach(alert => {
                alert.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
                alert.style.opacity = '0';
                alert.style.transform = 'translateY(-10px)';
                setTimeout(() => alert.remove(), 600);
            });
        }, 5000);

        // Password confirmation validation
        document.getElementById('confirm_password')?.addEventListener('input', function() {
            const password = document.getElementById('new_password').value;
            const confirm = this.value;
            if (password && confirm && password !== confirm) {
                this.style.borderColor = '#DC3545';
                if (!this.parentElement.querySelector('.error-message')) {
                    const error = document.createElement('div');
                    error.className = 'error-message';
                    error.style.cssText = 'color: #DC3545; font-size: 0.8rem; margin-top: 0.3rem;';
                    error.textContent = 'Passwords do not match';
                    this.parentElement.appendChild(error);
                }
            } else {
                this.style.borderColor = '';
                const error = this.parentElement.querySelector('.error-message');
                if (error) error.remove();
            }
        });

        console.log('👤 Admin profile loaded successfully!');
    </script>

    <?php include 'includes/admin-footer.php'; ?>
</body>
</html>