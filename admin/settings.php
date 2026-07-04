<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
require_once 'admin-functions.php';
require_once 'auth-check.php';

// Check permission
if (!hasAdminPermission($_SESSION['admin_user_id'], 'manage_settings')) {
    header('Location: dashboard.php?error=permission_denied');
    exit;
}

// Handle form submissions
$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    // Update general settings
    if ($action === 'update_general') {
        $site_name = trim($_POST['site_name'] ?? '');
        $site_description = trim($_POST['site_description'] ?? '');
        $admin_email = trim($_POST['admin_email'] ?? '');
        $timezone = $_POST['timezone'] ?? 'UTC';
        $language = $_POST['language'] ?? 'en';
        $maintenance_mode = isset($_POST['maintenance_mode']) ? 1 : 0;
        $enable_registration = isset($_POST['enable_registration']) ? 1 : 0;
        
        try {
            updateSetting('site_name', $site_name);
            updateSetting('site_description', $site_description);
            updateSetting('admin_email', $admin_email);
            updateSetting('timezone', $timezone);
            updateSetting('language', $language);
            updateSetting('maintenance_mode', $maintenance_mode);
            updateSetting('enable_registration', $enable_registration);
            
            $success_message = 'General settings updated successfully!';
        } catch (Exception $e) {
            $error_message = 'Failed to update settings: ' . $e->getMessage();
        }
    }
    
    // Update video settings
    elseif ($action === 'update_video') {
        $max_video_size = (int)$_POST['max_video_size'] ?? 500;
        $max_video_duration = (int)$_POST['max_video_duration'] ?? 3600;
        $allowed_formats = $_POST['allowed_formats'] ?? [];
        $video_quality = $_POST['video_quality'] ?? [];
        $default_privacy = $_POST['default_privacy'] ?? 'public';
        $enable_comments = isset($_POST['enable_comments']) ? 1 : 0;
        $enable_likes = isset($_POST['enable_likes']) ? 1 : 0;
        
        try {
            updateSetting('max_video_size', $max_video_size);
            updateSetting('max_video_duration', $max_video_duration);
            updateSetting('allowed_video_formats', json_encode($allowed_formats));
            updateSetting('video_quality', json_encode($video_quality));
            updateSetting('default_privacy', $default_privacy);
            updateSetting('enable_comments', $enable_comments);
            updateSetting('enable_likes', $enable_likes);
            
            $success_message = 'Video settings updated successfully!';
        } catch (Exception $e) {
            $error_message = 'Failed to update video settings: ' . $e->getMessage();
        }
    }
    
    // Update payment settings
    elseif ($action === 'update_payment') {
        $views_threshold = (int)$_POST['views_threshold'] ?? 10000;
        $subscribers_threshold = (int)$_POST['subscribers_threshold'] ?? 1000;
        $payout_rate = (float)$_POST['payout_rate'] ?? 0.01;
        $min_payout = (float)$_POST['min_payout'] ?? 50.00;
        $max_payout = (float)$_POST['max_payout'] ?? 10000.00;
        $payout_frequency = $_POST['payout_frequency'] ?? 'monthly';
        $currency = $_POST['currency'] ?? 'USD';
        $is_auto_payment = isset($_POST['is_auto_payment']) ? 1 : 0;
        
        try {
            updateSetting('views_threshold', $views_threshold);
            updateSetting('subscribers_threshold', $subscribers_threshold);
            updateSetting('payout_rate', $payout_rate);
            updateSetting('min_payout', $min_payout);
            updateSetting('max_payout', $max_payout);
            updateSetting('payout_frequency', $payout_frequency);
            updateSetting('currency', $currency);
            updateSetting('is_auto_payment_enabled', $is_auto_payment);
            
            $success_message = 'Payment settings updated successfully!';
        } catch (Exception $e) {
            $error_message = 'Failed to update payment settings: ' . $e->getMessage();
        }
    }
    
    // Update SEO settings
    elseif ($action === 'update_seo') {
        $meta_title = trim($_POST['meta_title'] ?? '');
        $meta_description = trim($_POST['meta_description'] ?? '');
        $meta_keywords = trim($_POST['meta_keywords'] ?? '');
        $og_image = trim($_POST['og_image'] ?? '');
        $twitter_handle = trim($_POST['twitter_handle'] ?? '');
        
        try {
            updateSetting('meta_title', $meta_title);
            updateSetting('meta_description', $meta_description);
            updateSetting('meta_keywords', $meta_keywords);
            updateSetting('og_image', $og_image);
            updateSetting('twitter_handle', $twitter_handle);
            
            $success_message = 'SEO settings updated successfully!';
        } catch (Exception $e) {
            $error_message = 'Failed to update SEO settings: ' . $e->getMessage();
        }
    }
    
    // Update security settings
    elseif ($action === 'update_security') {
        $force_https = isset($_POST['force_https']) ? 1 : 0;
        $enable_2fa = isset($_POST['enable_2fa']) ? 1 : 0;
        $session_timeout = (int)$_POST['session_timeout'] ?? 3600;
        $max_login_attempts = (int)$_POST['max_login_attempts'] ?? 5;
        $password_min_length = (int)$_POST['password_min_length'] ?? 8;
        $require_strong_password = isset($_POST['require_strong_password']) ? 1 : 0;
        
        try {
            updateSetting('force_https', $force_https);
            updateSetting('enable_2fa', $enable_2fa);
            updateSetting('session_timeout', $session_timeout);
            updateSetting('max_login_attempts', $max_login_attempts);
            updateSetting('password_min_length', $password_min_length);
            updateSetting('require_strong_password', $require_strong_password);
            
            $success_message = 'Security settings updated successfully!';
        } catch (Exception $e) {
            $error_message = 'Failed to update security settings: ' . $e->getMessage();
        }
    }
}

// Helper function to get setting
function getSetting($key, $default = '') {
    global $pdo;
    $stmt = $pdo->prepare("SELECT setting_value FROM site_settings WHERE setting_key = ?");
    $stmt->execute([$key]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result ? $result['setting_value'] : $default;
}

// Helper function to update setting
function updateSetting($key, $value) {
    global $pdo;
    $stmt = $pdo->prepare("
        INSERT INTO site_settings (setting_key, setting_value, updated_at) 
        VALUES (?, ?, NOW()) 
        ON DUPLICATE KEY UPDATE setting_value = ?, updated_at = NOW()
    ");
    return $stmt->execute([$key, $value, $value]);
}

// Get all settings
$settings = [
    'general' => [
        'site_name' => getSetting('site_name', 'RayTube'),
        'site_description' => getSetting('site_description', 'A beautiful video sharing platform'),
        'admin_email' => getSetting('admin_email', 'admin@example.com'),
        'timezone' => getSetting('timezone', 'UTC'),
        'language' => getSetting('language', 'en'),
        'maintenance_mode' => getSetting('maintenance_mode', 0),
        'enable_registration' => getSetting('enable_registration', 1),
    ],
    'video' => [
        'max_video_size' => getSetting('max_video_size', 500),
        'max_video_duration' => getSetting('max_video_duration', 3600),
        'allowed_formats' => json_decode(getSetting('allowed_video_formats', '["mp4","webm","ogg"]'), true),
        'video_quality' => json_decode(getSetting('video_quality', '["1080p","720p","480p","360p"]'), true),
        'default_privacy' => getSetting('default_privacy', 'public'),
        'enable_comments' => getSetting('enable_comments', 1),
        'enable_likes' => getSetting('enable_likes', 1),
    ],
    'payment' => [
        'views_threshold' => getSetting('views_threshold', 10000),
        'subscribers_threshold' => getSetting('subscribers_threshold', 1000),
        'payout_rate' => getSetting('payout_rate', 0.01),
        'min_payout' => getSetting('min_payout', 50.00),
        'max_payout' => getSetting('max_payout', 10000.00),
        'payout_frequency' => getSetting('payout_frequency', 'monthly'),
        'currency' => getSetting('currency', 'USD'),
        'is_auto_payment_enabled' => getSetting('is_auto_payment_enabled', 0),
    ],
    'seo' => [
        'meta_title' => getSetting('meta_title', 'RayTube - Video Platform'),
        'meta_description' => getSetting('meta_description', 'Watch and share amazing videos'),
        'meta_keywords' => getSetting('meta_keywords', 'video, sharing, platform, streaming'),
        'og_image' => getSetting('og_image', ''),
        'twitter_handle' => getSetting('twitter_handle', '@raytube'),
    ],
    'security' => [
        'force_https' => getSetting('force_https', 0),
        'enable_2fa' => getSetting('enable_2fa', 0),
        'session_timeout' => getSetting('session_timeout', 3600),
        'max_login_attempts' => getSetting('max_login_attempts', 5),
        'password_min_length' => getSetting('password_min_length', 8),
        'require_strong_password' => getSetting('require_strong_password', 1),
    ]
];

// Helper function to check if setting is checked
function isChecked($value) {
    return $value ? 'checked' : '';
}

// Helper function to select option
function selected($value, $compare) {
    return $value == $compare ? 'selected' : '';
}

$active_tab = isset($_GET['tab']) ? $_GET['tab'] : 'general';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - Admin Panel</title>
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

        .settings-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem;
        }

        .settings-layout {
            display: grid;
            grid-template-columns: 250px 1fr;
            gap: 2rem;
        }

        /* Sidebar */
        .settings-sidebar {
            background: #FFFFFF;
            border-radius: 12px;
            border: 1px solid #E5E5E5;
            overflow: hidden;
            height: fit-content;
            position: sticky;
            top: 100px;
        }

        .settings-sidebar .sidebar-item {
            display: flex;
            align-items: center;
            gap: 0.8rem;
            padding: 0.8rem 1.2rem;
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

        .settings-sidebar .sidebar-item:hover {
            background: #F8FFFC;
            color: var(--primary-dark);
        }

        .settings-sidebar .sidebar-item.active {
            background: #F0FFF4;
            color: var(--primary-dark);
            border-left: 3px solid var(--primary);
        }

        .settings-sidebar .sidebar-item i {
            width: 20px;
            font-size: 1rem;
        }

        .settings-content {
            background: #FFFFFF;
            border-radius: 12px;
            border: 1px solid #E5E5E5;
            padding: 2rem;
        }

        .settings-content .tab-content {
            display: none;
        }

        .settings-content .tab-content.active {
            display: block;
            animation: fadeIn 0.3s ease;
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

        .settings-content .tab-content .tab-description {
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

        .form-group .help-text i {
            margin-right: 0.3rem;
        }

        .form-group input,
        .form-group textarea,
        .form-group select {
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

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.5rem;
        }

        .form-row-3 {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 1.5rem;
        }

        /* Toggle Switch */
        .toggle-switch {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 0.5rem 0;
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

        /* Checkbox Group */
        .checkbox-group {
            display: flex;
            flex-wrap: wrap;
            gap: 0.8rem;
            margin-top: 0.3rem;
        }

        .checkbox-group label {
            display: flex;
            align-items: center;
            gap: 0.4rem;
            font-weight: 400;
            font-size: 0.9rem;
            cursor: pointer;
            padding: 0.3rem 0.8rem;
            background: #F8FFFC;
            border: 1px solid #E5E5E5;
            border-radius: 8px;
            transition: all 0.3s ease;
        }

        .checkbox-group label:hover {
            background: #E6F9F1;
            border-color: var(--primary);
        }

        .checkbox-group input[type="checkbox"] {
            width: 18px;
            height: 18px;
            accent-color: var(--primary);
            cursor: pointer;
        }

        /* Buttons */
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

        .btn-save i {
            font-size: 1rem;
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
        }

        @media (max-width: 768px) {
            .settings-container {
                padding: 1rem;
            }

            .settings-content {
                padding: 1rem;
            }

            .form-row {
                grid-template-columns: 1fr;
            }

            .form-row-3 {
                grid-template-columns: 1fr;
            }

            .settings-sidebar .sidebar-item {
                padding: 0.6rem 0.8rem;
                font-size: 0.85rem;
            }
        }
    </style>
</head>
<body>
    <?php include 'includes/admin-header.php'; ?>

    <div class="settings-container">
        <div class="page-header">
            <div>
                <h1><i class="fas fa-cog" style="color: var(--primary);"></i> Settings</h1>
                <p class="text-muted">Manage your platform configuration and preferences</p>
            </div>
        </div>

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

        <div class="settings-layout">
            <!-- Sidebar -->
            <div class="settings-sidebar">
                <a href="?tab=general" class="sidebar-item <?= $active_tab === 'general' ? 'active' : '' ?>">
                    <i class="fas fa-globe"></i> General
                </a>
                <a href="?tab=video" class="sidebar-item <?= $active_tab === 'video' ? 'active' : '' ?>">
                    <i class="fas fa-video"></i> Video
                </a>
                <a href="?tab=payment" class="sidebar-item <?= $active_tab === 'payment' ? 'active' : '' ?>">
                    <i class="fas fa-money-bill-wave"></i> Payment
                </a>
                <a href="?tab=seo" class="sidebar-item <?= $active_tab === 'seo' ? 'active' : '' ?>">
                    <i class="fas fa-search"></i> SEO
                </a>
                <a href="?tab=security" class="sidebar-item <?= $active_tab === 'security' ? 'active' : '' ?>">
                    <i class="fas fa-shield-alt"></i> Security
                </a>
            </div>

            <!-- Content -->
            <div class="settings-content">
                <!-- General Tab -->
                <div class="tab-content <?= $active_tab === 'general' ? 'active' : '' ?>" id="tab-general">
                    <h2><i class="fas fa-globe" style="color: var(--primary);"></i> General Settings</h2>
                    <p class="tab-description">Configure your platform's general settings and preferences.</p>

                    <form method="POST" action="">
                        <input type="hidden" name="action" value="update_general">

                        <div class="form-group">
                            <label for="site_name"><i class="fas fa-tag"></i> Site Name</label>
                            <input type="text" id="site_name" name="site_name" value="<?= htmlspecialchars($settings['general']['site_name']) ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="site_description"><i class="fas fa-align-left"></i> Site Description</label>
                            <textarea id="site_description" name="site_description"><?= htmlspecialchars($settings['general']['site_description']) ?></textarea>
                            <div class="help-text">
                                <i class="fas fa-info-circle"></i> This description will appear in search results and social media shares.
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="admin_email"><i class="fas fa-envelope"></i> Admin Email</label>
                            <input type="email" id="admin_email" name="admin_email" value="<?= htmlspecialchars($settings['general']['admin_email']) ?>" required>
                            <div class="help-text">
                                <i class="fas fa-info-circle"></i> This email will receive system notifications.
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="timezone"><i class="fas fa-clock"></i> Timezone</label>
                                <select id="timezone" name="timezone">
                                    <?php
                                    $timezones = ['UTC', 'America/New_York', 'America/Los_Angeles', 'Europe/London', 'Europe/Paris', 'Asia/Dubai', 'Asia/Kolkata', 'Asia/Tokyo', 'Australia/Sydney'];
                                    foreach ($timezones as $tz):
                                    ?>
                                        <option value="<?= $tz ?>" <?= selected($settings['general']['timezone'], $tz) ?>><?= $tz ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="language"><i class="fas fa-language"></i> Language</label>
                                <select id="language" name="language">
                                    <option value="en" <?= selected($settings['general']['language'], 'en') ?>>English</option>
                                    <option value="es" <?= selected($settings['general']['language'], 'es') ?>>Spanish</option>
                                    <option value="fr" <?= selected($settings['general']['language'], 'fr') ?>>French</option>
                                    <option value="de" <?= selected($settings['general']['language'], 'de') ?>>German</option>
                                </select>
                            </div>
                        </div>

                        <div class="toggle-switch">
                            <input type="checkbox" id="maintenance_mode" name="maintenance_mode" <?= isChecked($settings['general']['maintenance_mode']) ?>>
                            <label for="maintenance_mode" class="toggle-track">
                                <span class="toggle-thumb"></span>
                            </label>
                            <div>
                                <div class="toggle-label">Maintenance Mode</div>
                                <div class="toggle-description">Enable to put the site in maintenance mode. Only admins can access.</div>
                            </div>
                        </div>

                        <div class="toggle-switch">
                            <input type="checkbox" id="enable_registration" name="enable_registration" <?= isChecked($settings['general']['enable_registration']) ?>>
                            <label for="enable_registration" class="toggle-track">
                                <span class="toggle-thumb"></span>
                            </label>
                            <div>
                                <div class="toggle-label">Enable Registration</div>
                                <div class="toggle-description">Allow new users to register on the platform.</div>
                            </div>
                        </div>

                        <button type="submit" class="btn-save">
                            <i class="fas fa-save"></i> Save General Settings
                        </button>
                    </form>
                </div>

                <!-- Video Tab -->
                <div class="tab-content <?= $active_tab === 'video' ? 'active' : '' ?>" id="tab-video">
                    <h2><i class="fas fa-video" style="color: var(--primary);"></i> Video Settings</h2>
                    <p class="tab-description">Configure video upload and playback settings.</p>

                    <form method="POST" action="">
                        <input type="hidden" name="action" value="update_video">

                        <div class="form-row">
                            <div class="form-group">
                                <label for="max_video_size"><i class="fas fa-weight-hanging"></i> Max Video Size (MB)</label>
                                <input type="number" id="max_video_size" name="max_video_size" value="<?= $settings['video']['max_video_size'] ?>" min="10" max="5000" required>
                            </div>
                            <div class="form-group">
                                <label for="max_video_duration"><i class="fas fa-clock"></i> Max Video Duration (seconds)</label>
                                <input type="number" id="max_video_duration" name="max_video_duration" value="<?= $settings['video']['max_video_duration'] ?>" min="60" max="86400" required>
                                <div class="help-text">
                                    <i class="fas fa-info-circle"></i> <?= round($settings['video']['max_video_duration'] / 60) ?> minutes
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label><i class="fas fa-file-video"></i> Allowed Video Formats</label>
                            <div class="checkbox-group">
                                <?php
                                $formats = ['mp4', 'webm', 'ogg', 'mov', 'avi', 'mkv'];
                                $allowed_formats = $settings['video']['allowed_formats'];
                                foreach ($formats as $format):
                                ?>
                                    <label>
                                        <input type="checkbox" name="allowed_formats[]" value="<?= $format ?>" <?= in_array($format, $allowed_formats) ? 'checked' : '' ?>>
                                        <?= strtoupper($format) ?>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="form-group">
                            <label><i class="fas fa-sliders-h"></i> Video Qualities</label>
                            <div class="checkbox-group">
                                <?php
                                $qualities = ['1080p', '720p', '480p', '360p', '240p'];
                                $video_qualities = $settings['video']['video_quality'];
                                foreach ($qualities as $quality):
                                ?>
                                    <label>
                                        <input type="checkbox" name="video_quality[]" value="<?= $quality ?>" <?= in_array($quality, $video_qualities) ? 'checked' : '' ?>>
                                        <?= $quality ?>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="default_privacy"><i class="fas fa-lock"></i> Default Privacy</label>
                            <select id="default_privacy" name="default_privacy">
                                <option value="public" <?= selected($settings['video']['default_privacy'], 'public') ?>>Public</option>
                                <option value="unlisted" <?= selected($settings['video']['default_privacy'], 'unlisted') ?>>Unlisted</option>
                                <option value="private" <?= selected($settings['video']['default_privacy'], 'private') ?>>Private</option>
                            </select>
                        </div>

                        <div class="toggle-switch">
                            <input type="checkbox" id="enable_comments" name="enable_comments" <?= isChecked($settings['video']['enable_comments']) ?>>
                            <label for="enable_comments" class="toggle-track">
                                <span class="toggle-thumb"></span>
                            </label>
                            <div>
                                <div class="toggle-label"><i class="fas fa-comment"></i> Enable Comments</div>
                                <div class="toggle-description">Allow users to comment on videos.</div>
                            </div>
                        </div>

                        <div class="toggle-switch">
                            <input type="checkbox" id="enable_likes" name="enable_likes" <?= isChecked($settings['video']['enable_likes']) ?>>
                            <label for="enable_likes" class="toggle-track">
                                <span class="toggle-thumb"></span>
                            </label>
                            <div>
                                <div class="toggle-label"><i class="fas fa-thumbs-up"></i> Enable Likes</div>
                                <div class="toggle-description">Allow users to like/dislike videos.</div>
                            </div>
                        </div>

                        <button type="submit" class="btn-save">
                            <i class="fas fa-save"></i> Save Video Settings
                        </button>
                    </form>
                </div>

                <!-- Payment Tab -->
                <div class="tab-content <?= $active_tab === 'payment' ? 'active' : '' ?>" id="tab-payment">
                    <h2><i class="fas fa-money-bill-wave" style="color: var(--primary);"></i> Payment Settings</h2>
                    <p class="tab-description">Configure monetization and payout settings.</p>

                    <form method="POST" action="">
                        <input type="hidden" name="action" value="update_payment">

                        <div class="form-row">
                            <div class="form-group">
                                <label for="views_threshold"><i class="fas fa-eye"></i> Views Threshold</label>
                                <input type="number" id="views_threshold" name="views_threshold" value="<?= $settings['payment']['views_threshold'] ?>" min="100" required>
                                <div class="help-text">
                                    <i class="fas fa-info-circle"></i> Minimum views needed for monetization eligibility.
                                </div>
                            </div>
                            <div class="form-group">
                                <label for="subscribers_threshold"><i class="fas fa-users"></i> Subscribers Threshold</label>
                                <input type="number" id="subscribers_threshold" name="subscribers_threshold" value="<?= $settings['payment']['subscribers_threshold'] ?>" min="10" required>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="payout_rate"><i class="fas fa-dollar-sign"></i> Payout Rate ($ per 1000 views)</label>
                                <input type="number" id="payout_rate" name="payout_rate" value="<?= $settings['payment']['payout_rate'] ?>" step="0.001" min="0.001" required>
                            </div>
                            <div class="form-group">
                                <label for="currency"><i class="fas fa-money-bill"></i> Currency</label>
                                <select id="currency" name="currency">
                                    <option value="USD" <?= selected($settings['payment']['currency'], 'USD') ?>>USD - US Dollar</option>
                                    <option value="EUR" <?= selected($settings['payment']['currency'], 'EUR') ?>>EUR - Euro</option>
                                    <option value="GBP" <?= selected($settings['payment']['currency'], 'GBP') ?>>GBP - British Pound</option>
                                    <option value="CAD" <?= selected($settings['payment']['currency'], 'CAD') ?>>CAD - Canadian Dollar</option>
                                    <option value="AUD" <?= selected($settings['payment']['currency'], 'AUD') ?>>AUD - Australian Dollar</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="min_payout"><i class="fas fa-arrow-up"></i> Minimum Payout ($)</label>
                                <input type="number" id="min_payout" name="min_payout" value="<?= $settings['payment']['min_payout'] ?>" step="0.01" min="0.01" required>
                            </div>
                            <div class="form-group">
                                <label for="max_payout"><i class="fas fa-arrow-down"></i> Maximum Payout ($)</label>
                                <input type="number" id="max_payout" name="max_payout" value="<?= $settings['payment']['max_payout'] ?>" step="0.01" min="0.01" required>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="payout_frequency"><i class="fas fa-calendar-alt"></i> Payout Frequency</label>
                            <select id="payout_frequency" name="payout_frequency">
                                <option value="weekly" <?= selected($settings['payment']['payout_frequency'], 'weekly') ?>>Weekly</option>
                                <option value="biweekly" <?= selected($settings['payment']['payout_frequency'], 'biweekly') ?>>Bi-Weekly</option>
                                <option value="monthly" <?= selected($settings['payment']['payout_frequency'], 'monthly') ?>>Monthly</option>
                                <option value="manual" <?= selected($settings['payment']['payout_frequency'], 'manual') ?>>Manual</option>
                            </select>
                        </div>

                        <div class="toggle-switch">
                            <input type="checkbox" id="is_auto_payment" name="is_auto_payment" <?= isChecked($settings['payment']['is_auto_payment_enabled']) ?>>
                            <label for="is_auto_payment" class="toggle-track">
                                <span class="toggle-thumb"></span>
                            </label>
                            <div>
                                <div class="toggle-label">Auto-Payment</div>
                                <div class="toggle-description">Automatically process payments according to the payout frequency.</div>
                            </div>
                        </div>

                        <button type="submit" class="btn-save">
                            <i class="fas fa-save"></i> Save Payment Settings
                        </button>
                    </form>
                </div>

                <!-- SEO Tab -->
                <div class="tab-content <?= $active_tab === 'seo' ? 'active' : '' ?>" id="tab-seo">
                    <h2><i class="fas fa-search" style="color: var(--primary);"></i> SEO Settings</h2>
                    <p class="tab-description">Configure SEO and social media sharing settings.</p>

                    <form method="POST" action="">
                        <input type="hidden" name="action" value="update_seo">

                        <div class="form-group">
                            <label for="meta_title"><i class="fas fa-tag"></i> Meta Title</label>
                            <input type="text" id="meta_title" name="meta_title" value="<?= htmlspecialchars($settings['seo']['meta_title']) ?>">
                            <div class="help-text">
                                <i class="fas fa-info-circle"></i> Recommended length: 50-60 characters.
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="meta_description"><i class="fas fa-align-left"></i> Meta Description</label>
                            <textarea id="meta_description" name="meta_description"><?= htmlspecialchars($settings['seo']['meta_description']) ?></textarea>
                            <div class="help-text">
                                <i class="fas fa-info-circle"></i> Recommended length: 150-160 characters.
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="meta_keywords"><i class="fas fa-tags"></i> Meta Keywords</label>
                            <input type="text" id="meta_keywords" name="meta_keywords" value="<?= htmlspecialchars($settings['seo']['meta_keywords']) ?>">
                            <div class="help-text">
                                <i class="fas fa-info-circle"></i> Comma separated keywords.
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="og_image"><i class="fas fa-image"></i> OG Image URL</label>
                                <input type="url" id="og_image" name="og_image" value="<?= htmlspecialchars($settings['seo']['og_image']) ?>">
                                <div class="help-text">
                                    <i class="fas fa-info-circle"></i> Image used when sharing on social media.
                                </div>
                            </div>
                            <div class="form-group">
                                <label for="twitter_handle"><i class="fab fa-twitter"></i> Twitter Handle</label>
                                <input type="text" id="twitter_handle" name="twitter_handle" value="<?= htmlspecialchars($settings['seo']['twitter_handle']) ?>">
                            </div>
                        </div>

                        <button type="submit" class="btn-save">
                            <i class="fas fa-save"></i> Save SEO Settings
                        </button>
                    </form>
                </div>

                <!-- Security Tab -->
                <div class="tab-content <?= $active_tab === 'security' ? 'active' : '' ?>" id="tab-security">
                    <h2><i class="fas fa-shield-alt" style="color: var(--primary);"></i> Security Settings</h2>
                    <p class="tab-description">Configure security and user authentication settings.</p>

                    <form method="POST" action="">
                        <input type="hidden" name="action" value="update_security">

                        <div class="toggle-switch">
                            <input type="checkbox" id="force_https" name="force_https" <?= isChecked($settings['security']['force_https']) ?>>
                            <label for="force_https" class="toggle-track">
                                <span class="toggle-thumb"></span>
                            </label>
                            <div>
                                <div class="toggle-label">Force HTTPS</div>
                                <div class="toggle-description">Redirect all HTTP traffic to HTTPS.</div>
                            </div>
                        </div>

                        <div class="toggle-switch">
                            <input type="checkbox" id="enable_2fa" name="enable_2fa" <?= isChecked($settings['security']['enable_2fa']) ?>>
                            <label for="enable_2fa" class="toggle-track">
                                <span class="toggle-thumb"></span>
                            </label>
                            <div>
                                <div class="toggle-label">Enable 2FA</div>
                                <div class="toggle-description">Require two-factor authentication for admin accounts.</div>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="session_timeout"><i class="fas fa-clock"></i> Session Timeout (seconds)</label>
                                <input type="number" id="session_timeout" name="session_timeout" value="<?= $settings['security']['session_timeout'] ?>" min="60" required>
                                <div class="help-text">
                                    <i class="fas fa-info-circle"></i> <?= round($settings['security']['session_timeout'] / 60) ?> minutes
                                </div>
                            </div>
                            <div class="form-group">
                                <label for="max_login_attempts"><i class="fas fa-key"></i> Max Login Attempts</label>
                                <input type="number" id="max_login_attempts" name="max_login_attempts" value="<?= $settings['security']['max_login_attempts'] ?>" min="1" required>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="password_min_length"><i class="fas fa-lock"></i> Min Password Length</label>
                                <input type="number" id="password_min_length" name="password_min_length" value="<?= $settings['security']['password_min_length'] ?>" min="6" max="20" required>
                            </div>
                            <div class="form-group">
                                <label>&nbsp;</label>
                                <div class="toggle-switch" style="padding-top: 0;">
                                    <input type="checkbox" id="require_strong_password" name="require_strong_password" <?= isChecked($settings['security']['require_strong_password']) ?>>
                                    <label for="require_strong_password" class="toggle-track">
                                        <span class="toggle-thumb"></span>
                                    </label>
                                    <div>
                                        <div class="toggle-label">Require Strong Password</div>
                                        <div class="toggle-description">Require mixed case, numbers, and special characters.</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <button type="submit" class="btn-save">
                            <i class="fas fa-save"></i> Save Security Settings
                        </button>
                    </form>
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
        console.log('💡 Features:');
        console.log('- General settings (site name, description, email)');
        console.log('- Video settings (size, duration, formats, quality)');
        console.log('- Payment settings (thresholds, rates, currency)');
        console.log('- SEO settings (meta tags, social sharing)');
        console.log('- Security settings (HTTPS, 2FA, session, passwords)');
    </script>

    <?php include 'includes/admin-footer.php'; ?>
</body>
</html>