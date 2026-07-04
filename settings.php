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

// Initialize variables
$success_message = '';
$error_message = '';
$active_tab = isset($_GET['tab']) ? $_GET['tab'] : 'profile';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    // Update Profile
    if ($action === 'update_profile') {
        $full_name = trim($_POST['full_name'] ?? '');
        $channel_name = trim($_POST['channel_name'] ?? '');
        $channel_description = trim($_POST['channel_description'] ?? '');
        $website = trim($_POST['website'] ?? '');
        $location = trim($_POST['location'] ?? '');
        
        // Validate
        if (empty($channel_name)) {
            $error_message = 'Channel name is required';
        } else {
            try {
                $stmt = $pdo->prepare("
                    UPDATE users 
                    SET full_name = ?, channel_name = ?, channel_description = ?, website = ?, location = ?
                    WHERE id = ?
                ");
                $stmt->execute([$full_name, $channel_name, $channel_description, $website, $location, $user_id]);
                $success_message = 'Profile updated successfully!';
                
                // Refresh user data
                $user = getUserById($user_id);
            } catch (PDOException $e) {
                $error_message = 'Failed to update profile: ' . $e->getMessage();
            }
        }
    }
    
    // Update Password
    elseif ($action === 'update_password') {
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        
        if (empty($current_password)) {
            $error_message = 'Please enter your current password';
        } elseif (empty($new_password)) {
            $error_message = 'Please enter a new password';
        } elseif (strlen($new_password) < 8) {
            $error_message = 'Password must be at least 8 characters';
        } elseif ($new_password !== $confirm_password) {
            $error_message = 'Passwords do not match';
        } else {
            // Verify current password
            if (password_verify($current_password, $user['password_hash'])) {
                $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
                $stmt->execute([$new_hash, $user_id]);
                $success_message = 'Password updated successfully!';
            } else {
                $error_message = 'Current password is incorrect';
            }
        }
    }
    
    // Update Avatar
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
                $filename = 'avatar_' . $user_id . '_' . time() . '.' . $extension;
                $upload_path = 'assets/uploads/avatars/' . $filename;
                
                // Create directory if it doesn't exist
                if (!file_exists('assets/uploads/avatars/')) {
                    mkdir('assets/uploads/avatars/', 0777, true);
                }
                
                if (move_uploaded_file($file['tmp_name'], $upload_path)) {
                    // Delete old avatar if exists
                    if (!empty($user['avatar']) && file_exists('assets/uploads/avatars/' . $user['avatar'])) {
                        unlink('assets/uploads/avatars/' . $user['avatar']);
                    }
                    
                    $stmt = $pdo->prepare("UPDATE users SET avatar = ? WHERE id = ?");
                    $stmt->execute([$filename, $user_id]);
                    $success_message = 'Avatar updated successfully!';
                    $user = getUserById($user_id);
                } else {
                    $error_message = 'Failed to upload avatar.';
                }
            }
        } else {
            $error_message = 'Please select an image to upload.';
        }
    }
    
    // Update Notification Settings
    elseif ($action === 'update_notifications') {
        $notify_subscriptions = isset($_POST['notify_subscriptions']) ? 1 : 0;
        $notify_comments = isset($_POST['notify_comments']) ? 1 : 0;
        $notify_likes = isset($_POST['notify_likes']) ? 1 : 0;
        $notify_payments = isset($_POST['notify_payments']) ? 1 : 0;
        $notify_new_videos = isset($_POST['notify_new_videos']) ? 1 : 0;
        
        // For now, we'll store in session or you can create a settings table
        $_SESSION['notification_settings'] = [
            'subscriptions' => $notify_subscriptions,
            'comments' => $notify_comments,
            'likes' => $notify_likes,
            'payments' => $notify_payments,
            'new_videos' => $notify_new_videos
        ];
        
        $success_message = 'Notification settings updated successfully!';
    }
    
    // Update Privacy Settings
    elseif ($action === 'update_privacy') {
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        $show_email = isset($_POST['show_email']) ? 1 : 0;
        $show_subscribers = isset($_POST['show_subscribers']) ? 1 : 0;
        
        // Update user privacy settings
        $stmt = $pdo->prepare("UPDATE users SET is_active = ? WHERE id = ?");
        $stmt->execute([$is_active, $user_id]);
        
        // Store other privacy settings in session or create settings table
        $_SESSION['privacy_settings'] = [
            'show_email' => $show_email,
            'show_subscribers' => $show_subscribers
        ];
        
        $success_message = 'Privacy settings updated successfully!';
    }
}

// Helper function
if (!function_exists('safeHtml')) {
    function safeHtml($string) {
        return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
    }
}

// Get notification settings from session or set defaults
$notify_settings = $_SESSION['notification_settings'] ?? [
    'subscriptions' => 1,
    'comments' => 1,
    'likes' => 1,
    'payments' => 1,
    'new_videos' => 1
];

$privacy_settings = $_SESSION['privacy_settings'] ?? [
    'show_email' => 0,
    'show_subscribers' => 1
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - RayTube</title>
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

        .settings-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem;
        }

        .settings-header {
            margin-bottom: 2.5rem;
            text-align: center;
        }

        .settings-header .header-icon {
            display: inline-block;
            background: var(--primary-gradient);
            padding: 1rem 1.2rem;
            border-radius: 16px;
            margin-bottom: 1rem;
            box-shadow: 0 10px 30px rgba(0, 184, 148, 0.3);
        }

        .settings-header .header-icon i {
            font-size: 2.5rem;
            color: #FFFFFF;
        }

        .settings-header h1 {
            font-size: 2.2rem;
            font-weight: 800;
            color: #0A0A0A;
            letter-spacing: -0.5px;
        }

        .settings-header h1 .highlight {
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .settings-header p {
            color: #606060;
            font-size: 1rem;
        }

        .settings-layout {
            display: grid;
            grid-template-columns: 280px 1fr;
            gap: 2rem;
        }

        /* Sidebar */
        .settings-sidebar {
            background: #FFFFFF;
            border-radius: 16px;
            border: 1px solid #E5E5E5;
            overflow: hidden;
            height: fit-content;
            position: sticky;
            top: 100px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.04);
        }

        .settings-sidebar .sidebar-item {
            display: flex;
            align-items: center;
            gap: 0.8rem;
            padding: 1rem 1.5rem;
            color: #606060;
            text-decoration: none;
            border-bottom: 1px solid #F5F5F5;
            transition: all 0.3s ease;
            font-weight: 500;
            cursor: pointer;
        }

        .settings-sidebar .sidebar-item:last-child {
            border-bottom: none;
        }

        .settings-sidebar .sidebar-item i {
            width: 20px;
            text-align: center;
            font-size: 1.1rem;
            transition: all 0.3s ease;
        }

        .settings-sidebar .sidebar-item:hover {
            background: #F8FFFC;
            color: var(--primary-dark);
            transform: translateX(5px);
        }

        .settings-sidebar .sidebar-item.active {
            background: #F0FFF4;
            color: var(--primary-dark);
            border-left: 4px solid var(--primary);
            font-weight: 600;
        }

        .settings-sidebar .sidebar-item.active i {
            color: var(--primary);
        }

        .settings-sidebar .sidebar-item.danger {
            color: #DC3545;
        }

        .settings-sidebar .sidebar-item.danger:hover {
            background: #FFF5F5;
            color: #DC3545;
        }

        .settings-sidebar .sidebar-item.danger.active {
            background: #FFF5F5;
            border-left-color: #DC3545;
        }

        .settings-sidebar .sidebar-item.danger.active i {
            color: #DC3545;
        }

        /* Main Content */
        .settings-content {
            background: #FFFFFF;
            border-radius: 16px;
            border: 1px solid #E5E5E5;
            padding: 2.5rem;
            box-shadow: 0 4px 20px rgba(0,0,0,0.04);
        }

        .settings-content .tab-content {
            display: none;
        }

        .settings-content .tab-content.active {
            display: block;
            animation: fadeIn 0.4s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .settings-content .tab-content h2 {
            font-size: 1.5rem;
            font-weight: 700;
            color: #0A0A0A;
            margin-bottom: 0.5rem;
        }

        .settings-content .tab-content h2 i {
            color: var(--primary);
            margin-right: 0.5rem;
        }

        .settings-content .tab-content .tab-description {
            color: #606060;
            margin-bottom: 2rem;
            font-size: 0.95rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            font-weight: 600;
            color: #0A0A0A;
            margin-bottom: 0.5rem;
            font-size: 0.95rem;
        }

        .form-group label i {
            color: var(--primary);
            margin-right: 0.3rem;
        }

        .form-group label .required {
            color: #DC3545;
            margin-left: 2px;
        }

        .form-group .help-text {
            color: #888888;
            font-size: 0.8rem;
            margin-top: 0.3rem;
        }

        .form-group .help-text i {
            margin-right: 0.3rem;
        }

        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 0.8rem 1rem;
            border: 2px solid #E5E5E5;
            border-radius: 12px;
            font-size: 1rem;
            transition: all 0.3s ease;
            background: #FAFBFC;
            color: #0A0A0A;
            font-family: inherit;
        }

        .form-group input:focus,
        .form-group textarea:focus,
        .form-group select:focus {
            outline: none;
            border-color: var(--primary);
            background: #FFFFFF;
            box-shadow: 0 0 0 4px rgba(0, 184, 148, 0.1);
        }

        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }

        .form-group .input-wrapper {
            position: relative;
        }

        .form-group .input-wrapper .input-icon {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: #888888;
            font-size: 1rem;
            pointer-events: none;
        }

        .form-group .input-wrapper input,
        .form-group .input-wrapper select {
            padding-left: 2.8rem;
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

        .btn-save i {
            font-size: 1rem;
        }

        .btn-save:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(0, 184, 148, 0.3);
        }

        .btn-save:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }

        .btn-danger {
            padding: 0.8rem 2rem;
            background: #DC3545;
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

        .btn-danger:hover {
            background: #C82333;
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(220, 53, 69, 0.3);
        }

        /* Avatar Upload */
        .avatar-upload {
            display: flex;
            align-items: center;
            gap: 2rem;
            padding: 1.5rem;
            background: #F8FFFC;
            border-radius: 12px;
            border: 2px dashed var(--primary);
        }

        .avatar-upload .current-avatar {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            overflow: hidden;
            background: var(--primary-gradient);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.5rem;
            font-weight: bold;
            color: #FFFFFF;
            flex-shrink: 0;
            box-shadow: 0 4px 15px rgba(0, 184, 148, 0.2);
        }

        .avatar-upload .current-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .avatar-upload .upload-controls {
            flex: 1;
        }

        .avatar-upload .upload-controls .file-input-wrapper {
            position: relative;
            overflow: hidden;
            display: inline-block;
        }

        .avatar-upload .upload-controls .file-input-wrapper input[type="file"] {
            position: absolute;
            left: 0;
            top: 0;
            opacity: 0;
            width: 100%;
            height: 100%;
            cursor: pointer;
        }

        .avatar-upload .upload-controls .file-input-wrapper .btn-upload {
            padding: 0.6rem 1.5rem;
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

        .avatar-upload .upload-controls .file-input-wrapper .btn-upload:hover {
            background: #1A1A1A;
            transform: translateY(-2px);
        }

        /* Toggle Switch */
        .toggle-switch {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 0.8rem 0;
            border-bottom: 1px solid #F5F5F5;
            transition: all 0.3s ease;
        }

        .toggle-switch:last-child {
            border-bottom: none;
        }

        .toggle-switch:hover {
            background: #F8FFFC;
            padding-left: 0.5rem;
            border-radius: 8px;
        }

        .toggle-switch input[type="checkbox"] {
            display: none;
        }

        .toggle-switch .toggle-track {
            width: 50px;
            height: 28px;
            background: #D1D5DB;
            border-radius: 14px;
            cursor: pointer;
            transition: all 0.3s ease;
            position: relative;
            flex-shrink: 0;
        }

        .toggle-switch .toggle-track .toggle-thumb {
            width: 22px;
            height: 22px;
            background: #FFFFFF;
            border-radius: 50%;
            position: absolute;
            top: 3px;
            left: 3px;
            transition: all 0.3s ease;
            box-shadow: 0 2px 4px rgba(0,0,0,0.2);
        }

        .toggle-switch input[type="checkbox"]:checked + .toggle-track {
            background: var(--primary-gradient);
        }

        .toggle-switch input[type="checkbox"]:checked + .toggle-track .toggle-thumb {
            left: 25px;
        }

        .toggle-switch .toggle-label {
            color: #0A0A0A;
            font-weight: 500;
            font-size: 0.95rem;
        }

        .toggle-switch .toggle-description {
            color: #888888;
            font-size: 0.85rem;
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

        /* Channel URL Box */
        .channel-url-box {
            padding: 1.5rem;
            background: #F8FFFC;
            border-radius: 12px;
            border: 1px solid #E5E5E5;
            margin-bottom: 1.5rem;
        }

        .channel-url-box .url-display {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .channel-url-box .url-display .url-text {
            color: var(--primary-dark);
            font-weight: 500;
            word-break: break-all;
        }

        .channel-url-box .url-display .url-text i {
            margin-right: 0.5rem;
        }

        /* Danger Zone */
        .danger-zone {
            border: 2px solid #DC3545;
            border-radius: 12px;
            padding: 1.5rem;
            margin-top: 1.5rem;
            background: #FFF8F8;
        }

        .danger-zone h3 {
            color: #DC3545;
            margin-bottom: 0.5rem;
            font-weight: 700;
        }

        .danger-zone h3 i {
            margin-right: 0.5rem;
        }

        .danger-zone p {
            color: #606060;
            margin-bottom: 1rem;
        }

        .danger-zone ul {
            color: #606060;
            margin: 0.5rem 0 1rem 1.5rem;
            padding: 0;
        }

        .danger-zone ul li {
            margin-bottom: 0.3rem;
        }

        /* Channel Art */
        .channel-art-placeholder {
            padding: 2rem;
            background: #F8FFFC;
            border: 2px dashed var(--primary);
            border-radius: 12px;
            text-align: center;
            transition: all 0.3s ease;
        }

        .channel-art-placeholder:hover {
            background: #F0FFF4;
            transform: scale(1.01);
        }

        .channel-art-placeholder i {
            font-size: 3rem;
            color: var(--primary);
            margin-bottom: 0.5rem;
        }

        /* Responsive */
        @media (max-width: 1024px) {
            .settings-layout {
                grid-template-columns: 1fr;
            }

            .settings-sidebar {
                position: static;
                display: flex;
                overflow-x: auto;
                border-bottom: 1px solid #E5E5E5;
            }

            .settings-sidebar .sidebar-item {
                border-bottom: none;
                border-right: 1px solid #F5F5F5;
                white-space: nowrap;
                padding: 0.8rem 1.2rem;
            }

            .settings-sidebar .sidebar-item:last-child {
                border-right: none;
            }

            .settings-sidebar .sidebar-item.active {
                border-left: none;
                border-bottom: 3px solid var(--primary);
            }

            .settings-sidebar .sidebar-item.danger.active {
                border-bottom-color: #DC3545;
            }
        }

        @media (max-width: 768px) {
            .settings-container {
                padding: 1rem;
            }

            .settings-content {
                padding: 1.5rem;
            }

            .form-row {
                grid-template-columns: 1fr;
            }

            .avatar-upload {
                flex-direction: column;
                text-align: center;
            }

            .settings-header h1 {
                font-size: 1.8rem;
            }

            .settings-header .header-icon i {
                font-size: 2rem;
            }

            .channel-url-box .url-display {
                flex-direction: column;
                align-items: flex-start;
            }
        }

        @media (max-width: 480px) {
            .settings-sidebar .sidebar-item {
                padding: 0.6rem 0.8rem;
                font-size: 0.85rem;
            }

            .settings-sidebar .sidebar-item i {
                font-size: 0.9rem;
            }

            .settings-content {
                padding: 1rem;
            }
        }
    </style>
</head>
<body>
    <?php include 'includes/navbar.php'; ?>

    <div class="settings-container">
        <!-- Header -->
        <div class="settings-header">
            <div class="header-icon">
                <i class="fas fa-cog"></i>
            </div>
            <h1><span class="highlight">Settings</span></h1>
            <p>Manage your account, channel, and preferences</p>
        </div>

        <?php if ($success_message): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle alert-icon"></i>
                <div class="alert-text">
                    <strong>Success!</strong>
                    <?= safeHtml($success_message) ?>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($error_message): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle alert-icon"></i>
                <div class="alert-text">
                    <strong>Error!</strong>
                    <?= safeHtml($error_message) ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- Settings Layout -->
        <div class="settings-layout">
            <!-- Sidebar -->
            <div class="settings-sidebar">
                <a href="?tab=profile" class="sidebar-item <?= $active_tab === 'profile' ? 'active' : '' ?>">
                    <i class="fas fa-user"></i> Profile
                </a>
                <a href="?tab=channel" class="sidebar-item <?= $active_tab === 'channel' ? 'active' : '' ?>">
                    <i class="fas fa-tv"></i> Channel
                </a>
                <a href="?tab=avatar" class="sidebar-item <?= $active_tab === 'avatar' ? 'active' : '' ?>">
                    <i class="fas fa-image"></i> Avatar
                </a>
                <a href="?tab=password" class="sidebar-item <?= $active_tab === 'password' ? 'active' : '' ?>">
                    <i class="fas fa-lock"></i> Password
                </a>
                <a href="?tab=notifications" class="sidebar-item <?= $active_tab === 'notifications' ? 'active' : '' ?>">
                    <i class="fas fa-bell"></i> Notifications
                </a>
                <a href="?tab=privacy" class="sidebar-item <?= $active_tab === 'privacy' ? 'active' : '' ?>">
                    <i class="fas fa-shield-alt"></i> Privacy
                </a>
                <a href="?tab=danger" class="sidebar-item danger <?= $active_tab === 'danger' ? 'active' : '' ?>">
                    <i class="fas fa-exclamation-triangle"></i> Danger Zone
                </a>
            </div>

            <!-- Content -->
            <div class="settings-content">
                <!-- Profile Tab -->
                <div class="tab-content <?= $active_tab === 'profile' ? 'active' : '' ?>" id="profile">
                    <h2><i class="fas fa-user-edit"></i> Profile Settings</h2>
                    <p class="tab-description">Update your personal information and profile details.</p>
                    
                    <form method="POST" action="">
                        <input type="hidden" name="action" value="update_profile">
                        
                        <div class="form-group">
                            <label for="full_name"><i class="fas fa-id-card"></i> Full Name</label>
                            <input type="text" id="full_name" name="full_name" 
                                   value="<?= safeHtml($user['full_name'] ?? '') ?>"
                                   placeholder="Enter your full name">
                        </div>
                        
                        <div class="form-group">
                            <label for="channel_name"><i class="fas fa-tag"></i> Channel Name <span class="required">*</span></label>
                            <input type="text" id="channel_name" name="channel_name" 
                                   value="<?= safeHtml($user['channel_name'] ?? '') ?>"
                                   placeholder="Enter your channel name" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="channel_description"><i class="fas fa-align-left"></i> Channel Description</label>
                            <textarea id="channel_description" name="channel_description" 
                                      placeholder="Tell your audience about your channel"><?= safeHtml($user['channel_description'] ?? '') ?></textarea>
                            <div class="help-text">
                                <i class="fas fa-info-circle"></i> Describe what your channel is about. This will appear on your channel page.
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="website"><i class="fas fa-globe"></i> Website</label>
                                <div class="input-wrapper">
                                    <i class="fas fa-link input-icon"></i>
                                    <input type="url" id="website" name="website" 
                                           value="<?= safeHtml($user['website'] ?? '') ?>"
                                           placeholder="https://yourwebsite.com">
                                </div>
                            </div>
                            <div class="form-group">
                                <label for="location"><i class="fas fa-map-marker-alt"></i> Location</label>
                                <div class="input-wrapper">
                                    <i class="fas fa-map-pin input-icon"></i>
                                    <input type="text" id="location" name="location" 
                                           value="<?= safeHtml($user['location'] ?? '') ?>"
                                           placeholder="City, Country">
                                </div>
                            </div>
                        </div>
                        
                        <button type="submit" class="btn-save">
                            <i class="fas fa-save"></i> Save Changes
                        </button>
                    </form>
                </div>

                <!-- Channel Tab -->
                <div class="tab-content <?= $active_tab === 'channel' ? 'active' : '' ?>" id="channel">
                    <h2><i class="fas fa-tv"></i> Channel Settings</h2>
                    <p class="tab-description">Manage your channel appearance and content settings.</p>
                    
                    <div class="channel-url-box">
                        <div class="url-display">
                            <div>
                                <label style="font-weight: 600; color: #0A0A0A; font-size: 0.95rem;">
                                    <i class="fas fa-link" style="color: var(--primary);"></i> Channel URL
                                </label>
                                <div class="url-text">
                                    <i class="fas fa-external-link-alt"></i> <?= SITE_URL ?>channel.php?id=<?= $user_id ?>
                                </div>
                            </div>
                            <a href="channel.php?id=<?= $user_id ?>" class="btn-save" style="text-decoration: none; display: inline-flex; padding: 0.5rem 1.5rem; font-size: 0.9rem;">
                                <i class="fas fa-eye"></i> View Channel
                            </a>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="channel_art"><i class="fas fa-image"></i> Channel Art</label>
                        <div class="channel-art-placeholder">
                            <i class="fas fa-upload"></i>
                            <p style="color: #606060; margin-top: 0.5rem;">Channel banner image</p>
                            <p style="color: #888888; font-size: 0.85rem;">
                                <i class="fas fa-info-circle"></i> Recommended size: 2560 x 1440 pixels
                            </p>
                            <button class="btn-save" style="margin-top: 0.5rem; font-size: 0.85rem; padding: 0.4rem 1.2rem;">
                                <i class="fas fa-upload"></i> Upload Banner
                            </button>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="default_privacy"><i class="fas fa-lock"></i> Default Video Privacy</label>
                        <select id="default_privacy">
                            <option value="public"><i class="fas fa-globe"></i> Public</option>
                            <option value="unlisted"><i class="fas fa-link"></i> Unlisted</option>
                            <option value="private"><i class="fas fa-lock"></i> Private</option>
                        </select>
                        <div class="help-text">
                            <i class="fas fa-info-circle"></i> Choose the default privacy setting for your new uploads.
                        </div>
                    </div>
                </div>

                <!-- Avatar Tab -->
                <div class="tab-content <?= $active_tab === 'avatar' ? 'active' : '' ?>" id="avatar">
                    <h2><i class="fas fa-user-circle"></i> Avatar</h2>
                    <p class="tab-description">Update your profile picture.</p>
                    
                    <form method="POST" action="" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="update_avatar">
                        
                        <div class="avatar-upload">
                            <div class="current-avatar">
                                <?php if (!empty($user['avatar']) && file_exists('assets/uploads/avatars/' . $user['avatar'])): ?>
                                    <img src="assets/uploads/avatars/<?= safeHtml($user['avatar']) ?>" alt="Avatar">
                                <?php else: ?>
                                    <?= strtoupper(substr($user['channel_name'] ?? $user['username'], 0, 1)) ?>
                                <?php endif; ?>
                            </div>
                            <div class="upload-controls">
                                <p style="font-weight: 600; margin-bottom: 0.5rem;">Upload New Avatar</p>
                                <p style="color: #888888; font-size: 0.85rem; margin-bottom: 1rem;">
                                    <i class="fas fa-info-circle"></i> Recommended: Square image, at least 200x200 pixels. 
                                    Max file size: 5MB. Supported formats: JPG, PNG, GIF, WEBP
                                </p>
                                <div class="file-input-wrapper">
                                    <button type="button" class="btn-upload">
                                        <i class="fas fa-folder-open"></i> Choose File
                                    </button>
                                    <input type="file" name="avatar" accept="image/*">
                                </div>
                            </div>
                        </div>
                        
                        <button type="submit" class="btn-save" style="margin-top: 1.5rem;">
                            <i class="fas fa-upload"></i> Upload Avatar
                        </button>
                    </form>
                </div>

                <!-- Password Tab -->
                <div class="tab-content <?= $active_tab === 'password' ? 'active' : '' ?>" id="password">
                    <h2><i class="fas fa-key"></i> Change Password</h2>
                    <p class="tab-description">Update your password to keep your account secure.</p>
                    
                    <form method="POST" action="">
                        <input type="hidden" name="action" value="update_password">
                        
                        <div class="form-group">
                            <label for="current_password"><i class="fas fa-unlock"></i> Current Password <span class="required">*</span></label>
                            <div class="input-wrapper">
                                <i class="fas fa-lock input-icon"></i>
                                <input type="password" id="current_password" name="current_password" 
                                       placeholder="Enter your current password" required>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="new_password"><i class="fas fa-lock"></i> New Password <span class="required">*</span></label>
                                <div class="input-wrapper">
                                    <i class="fas fa-shield-alt input-icon"></i>
                                    <input type="password" id="new_password" name="new_password" 
                                           placeholder="Enter new password" required>
                                </div>
                                <div class="help-text">
                                    <i class="fas fa-info-circle"></i> Must be at least 8 characters with uppercase, lowercase, number, and special character.
                                </div>
                            </div>
                            <div class="form-group">
                                <label for="confirm_password"><i class="fas fa-check-circle"></i> Confirm New Password <span class="required">*</span></label>
                                <div class="input-wrapper">
                                    <i class="fas fa-check input-icon"></i>
                                    <input type="password" id="confirm_password" name="confirm_password" 
                                           placeholder="Confirm new password" required>
                                </div>
                            </div>
                        </div>
                        
                        <button type="submit" class="btn-save">
                            <i class="fas fa-save"></i> Update Password
                        </button>
                    </form>
                </div>

                <!-- Notifications Tab -->
                <div class="tab-content <?= $active_tab === 'notifications' ? 'active' : '' ?>" id="notifications">
                    <h2><i class="fas fa-bell"></i> Notification Settings</h2>
                    <p class="tab-description">Choose what notifications you want to receive.</p>
                    
                    <form method="POST" action="">
                        <input type="hidden" name="action" value="update_notifications">
                        
                        <div class="toggle-switch">
                            <input type="checkbox" id="notify_subscriptions" name="notify_subscriptions" 
                                   <?= $notify_settings['subscriptions'] ? 'checked' : '' ?>>
                            <label for="notify_subscriptions" class="toggle-track">
                                <span class="toggle-thumb"></span>
                            </label>
                            <div>
                                <div class="toggle-label"><i class="fas fa-user-plus"></i> New Subscribers</div>
                                <div class="toggle-description">Get notified when someone subscribes to your channel</div>
                            </div>
                        </div>
                        
                        <div class="toggle-switch">
                            <input type="checkbox" id="notify_comments" name="notify_comments" 
                                   <?= $notify_settings['comments'] ? 'checked' : '' ?>>
                            <label for="notify_comments" class="toggle-track">
                                <span class="toggle-thumb"></span>
                            </label>
                            <div>
                                <div class="toggle-label"><i class="fas fa-comment"></i> Comments</div>
                                <div class="toggle-description">Get notified when someone comments on your videos</div>
                            </div>
                        </div>
                        
                        <div class="toggle-switch">
                            <input type="checkbox" id="notify_likes" name="notify_likes" 
                                   <?= $notify_settings['likes'] ? 'checked' : '' ?>>
                            <label for="notify_likes" class="toggle-track">
                                <span class="toggle-thumb"></span>
                            </label>
                            <div>
                                <div class="toggle-label"><i class="fas fa-heart"></i> Likes</div>
                                <div class="toggle-description">Get notified when someone likes your videos</div>
                            </div>
                        </div>
                        
                        <div class="toggle-switch">
                            <input type="checkbox" id="notify_payments" name="notify_payments" 
                                   <?= $notify_settings['payments'] ? 'checked' : '' ?>>
                            <label for="notify_payments" class="toggle-track">
                                <span class="toggle-thumb"></span>
                            </label>
                            <div>
                                <div class="toggle-label"><i class="fas fa-money-bill-wave"></i> Payments</div>
                                <div class="toggle-description">Get notified about payment updates and earnings</div>
                            </div>
                        </div>
                        
                        <div class="toggle-switch">
                            <input type="checkbox" id="notify_new_videos" name="notify_new_videos" 
                                   <?= $notify_settings['new_videos'] ? 'checked' : '' ?>>
                            <label for="notify_new_videos" class="toggle-track">
                                <span class="toggle-thumb"></span>
                            </label>
                            <div>
                                <div class="toggle-label"><i class="fas fa-video"></i> New Videos from Subscriptions</div>
                                <div class="toggle-description">Get notified when channels you subscribe to upload new videos</div>
                            </div>
                        </div>
                        
                        <button type="submit" class="btn-save">
                            <i class="fas fa-save"></i> Save Notification Settings
                        </button>
                    </form>
                </div>

                <!-- Privacy Tab -->
                <div class="tab-content <?= $active_tab === 'privacy' ? 'active' : '' ?>" id="privacy">
                    <h2><i class="fas fa-shield-alt"></i> Privacy Settings</h2>
                    <p class="tab-description">Control your privacy and visibility on the platform.</p>
                    
                    <form method="POST" action="">
                        <input type="hidden" name="action" value="update_privacy">
                        
                        <div class="toggle-switch">
                            <input type="checkbox" id="is_active" name="is_active" 
                                   <?= ($user['is_active'] ?? 1) ? 'checked' : '' ?>>
                            <label for="is_active" class="toggle-track">
                                <span class="toggle-thumb"></span>
                            </label>
                            <div>
                                <div class="toggle-label"><i class="fas fa-user-check"></i> Account Active</div>
                                <div class="toggle-description">Make your account visible to others. Uncheck to hide your channel.</div>
                            </div>
                        </div>
                        
                        <div class="toggle-switch">
                            <input type="checkbox" id="show_email" name="show_email" 
                                   <?= $privacy_settings['show_email'] ? 'checked' : '' ?>>
                            <label for="show_email" class="toggle-track">
                                <span class="toggle-thumb"></span>
                            </label>
                            <div>
                                <div class="toggle-label"><i class="fas fa-envelope"></i> Show Email</div>
                                <div class="toggle-description">Display your email address on your public profile</div>
                            </div>
                        </div>
                        
                        <div class="toggle-switch">
                            <input type="checkbox" id="show_subscribers" name="show_subscribers" 
                                   <?= $privacy_settings['show_subscribers'] ? 'checked' : '' ?>>
                            <label for="show_subscribers" class="toggle-track">
                                <span class="toggle-thumb"></span>
                            </label>
                            <div>
                                <div class="toggle-label"><i class="fas fa-users"></i> Show Subscriber Count</div>
                                <div class="toggle-description">Display your subscriber count publicly</div>
                            </div>
                        </div>
                        
                        <button type="submit" class="btn-save">
                            <i class="fas fa-save"></i> Save Privacy Settings
                        </button>
                    </form>
                </div>

                <!-- Danger Zone Tab -->
                <div class="tab-content <?= $active_tab === 'danger' ? 'active' : '' ?>" id="danger">
                    <h2><i class="fas fa-exclamation-triangle"></i> Danger Zone</h2>
                    <p class="tab-description">Permanently delete your account and all associated data.</p>
                    
                    <div class="danger-zone">
                        <h3><i class="fas fa-trash-alt"></i> Delete Account</h3>
                        <p>Once you delete your account, there is no going back. Please be certain.</p>
                        <p style="color: #DC3545; font-weight: 500;">
                            <i class="fas fa-exclamation-circle"></i> This action will permanently delete:
                        </p>
                        <ul>
                            <li><i class="fas fa-video"></i> All your videos and content</li>
                            <li><i class="fas fa-comments"></i> All comments and interactions</li>
                            <li><i class="fas fa-users"></i> Your channel and subscribers</li>
                            <li><i class="fas fa-database"></i> All personal data associated with your account</li>
                        </ul>
                        <button class="btn-danger" onclick="confirmDelete()">
                            <i class="fas fa-exclamation-triangle"></i> Delete My Account
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Tab switching
        document.querySelectorAll('.settings-sidebar .sidebar-item').forEach(item => {
            item.addEventListener('click', function(e) {
                e.preventDefault();
                const tab = this.getAttribute('href').split('tab=')[1];
                window.location.href = '?tab=' + tab;
            });
        });

        // Avatar file upload preview
        document.querySelector('input[name="avatar"]')?.addEventListener('change', function(e) {
            const file = this.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const preview = document.querySelector('.current-avatar');
                    preview.innerHTML = '<img src="' + e.target.result + '" alt="Avatar Preview">';
                };
                reader.readAsDataURL(file);
            }
        });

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
                    error.innerHTML = '<i class="fas fa-exclamation-circle"></i> Passwords do not match';
                    this.parentElement.appendChild(error);
                }
            } else {
                this.style.borderColor = '';
                const error = this.parentElement.querySelector('.error-message');
                if (error) error.remove();
            }
        });

        // Password strength indicator
        document.getElementById('new_password')?.addEventListener('input', function() {
            const password = this.value;
            const strengthText = this.parentElement.parentElement.querySelector('.help-text');
            
            if (password.length === 0) {
                strengthText.innerHTML = '<i class="fas fa-info-circle"></i> Must be at least 8 characters with uppercase, lowercase, number, and special character.';
                strengthText.style.color = '#888888';
                return;
            }
            
            let strength = 0;
            if (password.length >= 8) strength++;
            if (/[A-Z]/.test(password)) strength++;
            if (/[a-z]/.test(password)) strength++;
            if (/[0-9]/.test(password)) strength++;
            if (/[^a-zA-Z0-9]/.test(password)) strength++;
            
            let message, color;
            if (strength <= 2) {
                message = 'Weak password';
                color = '#DC3545';
            } else if (strength <= 3) {
                message = 'Fair password';
                color = '#FFA500';
            } else if (strength <= 4) {
                message = 'Good password';
                color = '#4CAF50';
            } else {
                message = 'Strong password 💪';
                color = '#00b894';
            }
            
            strengthText.innerHTML = `<i class="fas fa-shield-alt"></i> ${message}`;
            strengthText.style.color = color;
        });

        // Delete account confirmation
        function confirmDelete() {
            if (confirm('⚠️ Are you sure you want to delete your account? This action cannot be undone!')) {
                if (confirm('Type "DELETE" to confirm')) {
                    const input = prompt('Please type "DELETE" to confirm account deletion:');
                    if (input === 'DELETE') {
                        fetch('api/delete-account.php', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                            },
                            body: JSON.stringify({ confirm: 'DELETE' })
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                window.location.href = 'logout.php';
                            } else {
                                alert('Failed to delete account: ' + data.message);
                            }
                        })
                        .catch(error => {
                            alert('Error deleting account: ' + error.message);
                        });
                    } else {
                        alert('Account deletion cancelled.');
                    }
                }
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

        console.log('⚙️ Settings page loaded successfully!');
        console.log('💡 Tips:');
        console.log('- Customize your profile and channel');
        console.log('- Upload a professional avatar');
        console.log('- Manage notification preferences');
        console.log('- Review privacy settings');
    </script>

    <?php include 'includes/footer.php'; ?>
</body>
</html>