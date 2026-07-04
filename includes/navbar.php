<?php
// Check if user is logged in
$isLoggedIn = isLoggedIn();
$user = null;
if ($isLoggedIn) {
    $user = getUserById($_SESSION['user_id']);
}

// Only declare helper functions if they don't already exist
if (!function_exists('getColorFromString')) {
    function getColorFromString($string) {
        if (empty($string)) return '#00b894';
        $hash = md5($string);
        $colors = ['#00b894', '#00a67e', '#00d2a0', '#00c9a7', '#00b894', '#00a67e'];
        $index = hexdec(substr($hash, 0, 2)) % count($colors);
        return $colors[$index];
    }
}

// Only declare safeHtml if it doesn't already exist
if (!function_exists('safeHtml')) {
    function safeHtml($string) {
        return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
    }
}

// Use SITE_URL from config for all links
$base = SITE_URL;

// Fix for login/register links - they should use the base path
// If SITE_URL doesn't end with a slash, add it
$base_path = rtrim(SITE_URL, '/') . '/';
?>
<nav class="navbar">
    <div class="navbar-left">
        <a href="<?= $base_path ?>index.php" class="logo">
            <i class="fas fa-play"></i> RayTube
        </a>
    </div>
    
    <div class="search-bar">
        <form action="<?= $base_path ?>search.php" method="GET">
            <i class="fas fa-search search-icon"></i>
            <input type="text" name="q" placeholder="Search videos..." 
                   value="<?= isset($_GET['q']) ? safeHtml($_GET['q']) : '' ?>">
            <button type="submit">
                <i class="fas fa-arrow-right"></i>
            </button>
        </form>
    </div>
    
    <div class="navbar-right">
        <?php if ($isLoggedIn && $user): ?>
            <a href="<?= $base_path ?>upload.php" class="upload-btn" title="Upload Video">
                <i class="fas fa-upload"></i>
            </a>
            
            <a href="<?= $base_path ?>notifications.php" class="notifications-btn" title="Notifications">
                <i class="fas fa-bell"></i>
                <?php if ($isLoggedIn): ?>
                    <?php $unreadCount = getUnreadNotificationCount($_SESSION['user_id']); ?>
                    <?php if ($unreadCount > 0): ?>
                        <span class="notification-badge"><?= $unreadCount > 99 ? '99+' : $unreadCount ?></span>
                    <?php endif; ?>
                <?php endif; ?>
            </a>
            
            <div class="user-menu">
                <div class="user-avatar" onclick="toggleUserMenu()">
                    <?php if (!empty($user['avatar'])): ?>
                        <img src="<?= $base_path ?>assets/uploads/avatars/<?= safeHtml($user['avatar']) ?>" alt="Avatar">
                    <?php else: ?>
                        <div class="avatar-placeholder" style="background: <?= getColorFromString($user['username']) ?>">
                            <?= strtoupper(substr($user['username'] ?? 'U', 0, 1)) ?>
                        </div>
                    <?php endif; ?>
                </div>
                
                <div class="user-dropdown" id="userDropdown" style="display: none;">
                    <div class="dropdown-header">
                        <strong><?= safeHtml($user['channel_name'] ?? $user['username']) ?></strong>
                        <small><i class="fas fa-envelope"></i> <?= safeHtml($user['email']) ?></small>
                    </div>
                    <div class="dropdown-divider"></div>
                    <a href="<?= $base_path ?>channel.php?id=<?= $user['id'] ?>">
                        <i class="fas fa-tv"></i> Your Channel
                    </a>
                    <a href="<?= $base_path ?>my-videos.php">
                        <i class="fas fa-video"></i> My Videos
                    </a>
                    <a href="<?= $base_path ?>dashboard.php">
                        <i class="fas fa-chart-pie"></i> Dashboard
                    </a>
                    <a href="<?= $base_path ?>payments.php">
                        <i class="fas fa-wallet"></i> Earnings
                    </a>
                    <a href="<?= $base_path ?>settings.php">
                        <i class="fas fa-cog"></i> Settings
                    </a>
                    <div class="dropdown-divider"></div>
                    <a href="<?= $base_path ?>logout.php" class="logout-link">
                        <i class="fas fa-sign-out-alt"></i> Sign Out
                    </a>
                </div>
            </div>
        <?php else: ?>
            <div class="auth-buttons">
                <a href="<?= $base_path ?>login.php" class="btn-login">
                    <i class="fas fa-sign-in-alt"></i> Sign In
                </a>
                <a href="<?= $base_path ?>register.php" class="btn-signup">
                    <i class="fas fa-user-plus"></i> Sign Up
                </a>
            </div>
        <?php endif; ?>
    </div>
</nav>

<style>
    :root {
        --primary: #00b894;
        --primary-dark: #00a67e;
        --primary-light: #00d2a0;
        --primary-gradient: linear-gradient(135deg, #00b894, #00a67e);
        --primary-shadow: rgba(0, 184, 148, 0.3);
    }

    .navbar {
        background: #FFFFFF;
        padding: 0.8rem 2rem;
        display: flex;
        justify-content: space-between;
        align-items: center;
        position: sticky;
        top: 0;
        z-index: 1000;
        box-shadow: 0 2px 20px rgba(0,0,0,0.06);
        border-bottom: 1px solid #E5E5E5;
        flex-wrap: wrap;
        gap: 0.8rem;
    }

    .navbar-left {
        display: flex;
        align-items: center;
    }

    .logo {
        font-size: 1.5rem;
        font-weight: 800;
        color: #0A0A0A;
        text-decoration: none;
        display: flex;
        align-items: center;
        gap: 0.5rem;
        transition: all 0.3s ease;
    }

    .logo i {
        background: var(--primary-gradient);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
        font-size: 1.6rem;
    }

    .logo:hover {
        transform: scale(1.02);
    }

    .search-bar {
        flex: 1;
        max-width: 600px;
        margin: 0 1.5rem;
    }

    .search-bar form {
        display: flex;
        align-items: center;
        background: #F8FFFC;
        border-radius: 25px;
        border: 2px solid #E5E5E5;
        overflow: hidden;
        transition: all 0.3s ease;
        position: relative;
    }

    .search-bar form:focus-within {
        border-color: var(--primary);
        box-shadow: 0 0 0 4px rgba(0, 184, 148, 0.1);
        background: #FFFFFF;
    }

    .search-bar .search-icon {
        position: absolute;
        left: 14px;
        color: #888888;
        font-size: 0.9rem;
        pointer-events: none;
    }

    .search-bar input {
        flex: 1;
        padding: 0.7rem 1rem 0.7rem 2.8rem;
        background: transparent;
        border: none;
        color: #0A0A0A;
        font-size: 0.95rem;
        outline: none;
        font-family: inherit;
    }

    .search-bar input::placeholder {
        color: #AAAAAA;
    }

    .search-bar button {
        padding: 0.7rem 1.2rem;
        background: transparent;
        border: none;
        color: #888888;
        cursor: pointer;
        transition: all 0.3s ease;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1rem;
    }

    .search-bar button:hover {
        color: var(--primary);
    }

    .navbar-right {
        display: flex;
        align-items: center;
        gap: 1.2rem;
    }

    .upload-btn,
    .notifications-btn {
        color: #606060;
        text-decoration: none;
        display: flex;
        align-items: center;
        transition: all 0.3s ease;
        position: relative;
        font-size: 1.2rem;
        padding: 0.3rem;
        border-radius: 50%;
        width: 38px;
        height: 38px;
        justify-content: center;
    }

    .upload-btn:hover,
    .notifications-btn:hover {
        color: var(--primary);
        background: #F8FFFC;
    }

    .notification-badge {
        position: absolute;
        top: 0;
        right: 0;
        background: var(--primary-gradient);
        color: #FFFFFF;
        font-size: 0.6rem;
        padding: 0.1rem 0.4rem;
        border-radius: 50%;
        min-width: 18px;
        text-align: center;
        font-weight: 600;
        box-shadow: 0 2px 8px rgba(0, 184, 148, 0.3);
        transform: translate(25%, -25%);
    }

    .user-menu {
        position: relative;
        cursor: pointer;
    }

    .user-avatar {
        width: 38px;
        height: 38px;
        border-radius: 50%;
        overflow: hidden;
        border: 2px solid transparent;
        transition: all 0.3s ease;
        cursor: pointer;
        box-shadow: 0 2px 10px rgba(0,0,0,0.06);
    }

    .user-avatar:hover {
        border-color: var(--primary);
        transform: scale(1.05);
        box-shadow: 0 4px 15px rgba(0, 184, 148, 0.2);
    }

    .user-avatar img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .avatar-placeholder {
        width: 100%;
        height: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: bold;
        font-size: 1rem;
        color: #FFFFFF;
    }

    .user-dropdown {
        position: absolute;
        top: calc(100% + 10px);
        right: 0;
        background: #FFFFFF;
        border: 1px solid #E5E5E5;
        border-radius: 12px;
        min-width: 230px;
        padding: 0.5rem 0;
        box-shadow: 0 10px 40px rgba(0,0,0,0.12);
        z-index: 1001;
        animation: dropdownSlide 0.2s ease-out;
    }

    @keyframes dropdownSlide {
        from {
            opacity: 0;
            transform: translateY(-10px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .dropdown-header {
        padding: 0.8rem 1.2rem;
        display: flex;
        flex-direction: column;
        gap: 0.2rem;
    }

    .dropdown-header strong {
        color: #0A0A0A;
        font-size: 0.95rem;
        font-weight: 600;
    }

    .dropdown-header small {
        color: #888888;
        font-size: 0.8rem;
        display: flex;
        align-items: center;
        gap: 0.3rem;
    }

    .dropdown-header small i {
        font-size: 0.7rem;
    }

    .dropdown-divider {
        height: 1px;
        background: #F0F0F0;
        margin: 0.3rem 0;
    }

    .user-dropdown a {
        display: flex;
        align-items: center;
        gap: 0.8rem;
        padding: 0.6rem 1.2rem;
        color: #606060;
        text-decoration: none;
        font-size: 0.9rem;
        transition: all 0.3s ease;
        font-weight: 500;
    }

    .user-dropdown a i {
        width: 20px;
        text-align: center;
        font-size: 1rem;
        color: #888888;
        transition: all 0.3s ease;
    }

    .user-dropdown a:hover {
        background: #F8FFFC;
        color: var(--primary-dark);
    }

    .user-dropdown a:hover i {
        color: var(--primary);
    }

    .user-dropdown .logout-link {
        color: #DC3545;
    }

    .user-dropdown .logout-link i {
        color: #DC3545;
    }

    .user-dropdown .logout-link:hover {
        background: #FFF5F5;
        color: #DC3545;
    }

    .auth-buttons {
        display: flex;
        gap: 0.8rem;
    }

    .btn-login,
    .btn-signup {
        padding: 0.5rem 1.2rem;
        border-radius: 25px;
        text-decoration: none;
        font-weight: 500;
        font-size: 0.9rem;
        transition: all 0.3s ease;
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
    }

    .btn-login {
        color: #0A0A0A;
        background: transparent;
        border: 1px solid #E5E5E5;
    }

    .btn-login:hover {
        background: #F8FFFC;
        border-color: var(--primary);
        color: var(--primary-dark);
        transform: translateY(-2px);
    }

    .btn-signup {
        color: #FFFFFF;
        background: var(--primary-gradient);
        border: 1px solid var(--primary);
        box-shadow: 0 4px 15px rgba(0, 184, 148, 0.2);
    }

    .btn-signup:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 25px rgba(0, 184, 148, 0.3);
    }

    .btn-signup i {
        font-size: 0.85rem;
    }

    /* Responsive */
    @media (max-width: 768px) {
        .navbar {
            padding: 0.6rem 1rem;
            gap: 0.5rem;
        }

        .search-bar {
            order: 3;
            flex: 1 1 100%;
            margin: 0.2rem 0;
        }

        .search-bar form {
            border-radius: 20px;
        }

        .search-bar input {
            padding: 0.5rem 0.8rem 0.5rem 2.4rem;
            font-size: 0.85rem;
        }

        .search-bar .search-icon {
            left: 10px;
            font-size: 0.8rem;
        }

        .search-bar button {
            padding: 0.5rem 0.8rem;
        }

        .logo {
            font-size: 1.2rem;
        }

        .logo i {
            font-size: 1.3rem;
        }

        .navbar-right {
            gap: 0.8rem;
        }

        .upload-btn,
        .notifications-btn {
            font-size: 1rem;
            width: 34px;
            height: 34px;
        }

        .user-avatar {
            width: 34px;
            height: 34px;
        }

        .auth-buttons .btn-login,
        .auth-buttons .btn-signup {
            padding: 0.4rem 0.8rem;
            font-size: 0.8rem;
        }

        .user-dropdown {
            right: -10px;
            min-width: 200px;
        }
    }

    @media (max-width: 480px) {
        .navbar {
            padding: 0.5rem 0.8rem;
        }

        .logo {
            font-size: 1rem;
        }

        .logo i {
            font-size: 1.1rem;
        }

        .auth-buttons .btn-login,
        .auth-buttons .btn-signup {
            padding: 0.3rem 0.6rem;
            font-size: 0.75rem;
        }

        .auth-buttons .btn-login i,
        .auth-buttons .btn-signup i {
            display: none;
        }

        .user-dropdown {
            min-width: 180px;
            right: -5px;
        }

        .user-dropdown a {
            font-size: 0.85rem;
            padding: 0.5rem 1rem;
        }
    }
</style>

<script>
// Toggle user dropdown
function toggleUserMenu() {
    const dropdown = document.getElementById('userDropdown');
    if (dropdown.style.display === 'none' || dropdown.style.display === '') {
        dropdown.style.display = 'block';
    } else {
        dropdown.style.display = 'none';
    }
}

// Close dropdown when clicking outside
document.addEventListener('click', function(event) {
    const dropdown = document.getElementById('userDropdown');
    const userMenu = document.querySelector('.user-menu');
    if (dropdown && userMenu && !userMenu.contains(event.target)) {
        dropdown.style.display = 'none';
    }
});

// Close dropdown on escape key
document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') {
        const dropdown = document.getElementById('userDropdown');
        if (dropdown && dropdown.style.display === 'block') {
            dropdown.style.display = 'none';
        }
    }
});

// Log when user is logged in
<?php if ($isLoggedIn): ?>
console.log('👤 Logged in as: <?= safeHtml($user['username'] ?? 'User') ?>');
console.log('📹 Access "My Videos" from the dropdown menu');
<?php endif; ?>
</script>