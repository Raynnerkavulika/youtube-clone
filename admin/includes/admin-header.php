<?php
$current_page = basename($_SERVER['PHP_SELF']);
?>
<nav class="admin-nav">
    <div class="nav-brand">
        <a href="dashboard.php">
            <i class="fas fa-shield-alt"></i>
            <span>RayTube <span class="admin-label">Admin</span></span>
        </a>
    </div>
    
    <div class="nav-search">
        <form action="search.php" method="GET">
            <i class="fas fa-search"></i>
            <input type="text" name="q" placeholder="Search admin..." value="<?= isset($_GET['q']) ? htmlspecialchars($_GET['q']) : '' ?>">
        </form>
    </div>
    
    <div class="nav-right">
        <a href="notifications.php" class="nav-icon" title="Notifications">
            <i class="fas fa-bell"></i>
            <span class="badge badge-danger">3</span>
        </a>
        
        <div class="admin-user">
            <div class="user-avatar">
                <?= strtoupper(substr($_SESSION['admin_username'], 0, 1)) ?>
            </div>
            <div class="user-info">
                <span class="user-name"><?= htmlspecialchars($_SESSION['admin_username']) ?></span>
                <span class="user-role"><?= ucfirst($_SESSION['admin_role']) ?></span>
            </div>
            <div class="dropdown-menu">
                <a href="profile.php"><i class="fas fa-user"></i> Profile</a>
                <a href="settings.php"><i class="fas fa-cog"></i> Settings</a>
                <div class="divider"></div>
                <a href="logout.php" class="text-danger"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>
    </div>
</nav>

<style>
    .admin-nav {
        background: #FFFFFF;
        padding: 0.8rem 2rem;
        display: flex;
        justify-content: space-between;
        align-items: center;
        border-bottom: 1px solid #E5E5E5;
        position: sticky;
        top: 0;
        z-index: 100;
        box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    }
    
    .nav-brand a {
        font-size: 1.3rem;
        font-weight: 800;
        color: #0A0A0A;
        text-decoration: none;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }
    
    .nav-brand a i {
        color: var(--primary);
        font-size: 1.5rem;
    }
    
    .admin-label {
        background: var(--primary-gradient);
        color: #FFFFFF;
        padding: 0.1rem 0.5rem;
        border-radius: 4px;
        font-size: 0.7rem;
        font-weight: 600;
        margin-left: 0.3rem;
    }
    
    .nav-search {
        flex: 1;
        max-width: 400px;
        margin: 0 2rem;
        position: relative;
    }
    
    .nav-search input {
        width: 100%;
        padding: 0.6rem 1rem 0.6rem 2.5rem;
        border: 1px solid #E5E5E5;
        border-radius: 8px;
        font-size: 0.9rem;
        transition: all 0.3s ease;
        background: #F8FFFC;
    }
    
    .nav-search input:focus {
        outline: none;
        border-color: var(--primary);
        box-shadow: 0 0 0 3px rgba(0, 184, 148, 0.1);
    }
    
    .nav-search i {
        position: absolute;
        left: 12px;
        top: 50%;
        transform: translateY(-50%);
        color: #888888;
    }
    
    .nav-right {
        display: flex;
        align-items: center;
        gap: 1.5rem;
    }
    
    .nav-icon {
        position: relative;
        color: #606060;
        font-size: 1.2rem;
        text-decoration: none;
        transition: color 0.3s ease;
    }
    
    .nav-icon:hover {
        color: var(--primary);
    }
    
    .nav-icon .badge {
        position: absolute;
        top: -8px;
        right: -8px;
        font-size: 0.6rem;
        padding: 0.1rem 0.4rem;
        border-radius: 50%;
        min-width: 18px;
        text-align: center;
    }
    
    .admin-user {
        display: flex;
        align-items: center;
        gap: 0.8rem;
        cursor: pointer;
        position: relative;
    }
    
    .user-avatar {
        width: 38px;
        height: 38px;
        border-radius: 50%;
        background: var(--primary-gradient);
        color: #FFFFFF;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        font-size: 1rem;
    }
    
    .user-info {
        line-height: 1.2;
    }
    
    .user-name {
        font-weight: 600;
        color: #0A0A0A;
        font-size: 0.9rem;
        display: block;
    }
    
    .user-role {
        font-size: 0.75rem;
        color: #888888;
        display: block;
    }
    
    .dropdown-menu {
        display: none;
        position: absolute;
        top: calc(100% + 10px);
        right: 0;
        background: #FFFFFF;
        border: 1px solid #E5E5E5;
        border-radius: 12px;
        min-width: 200px;
        padding: 0.5rem 0;
        box-shadow: 0 10px 40px rgba(0,0,0,0.12);
        z-index: 1001;
    }
    
    .admin-user:hover .dropdown-menu {
        display: block;
    }
    
    .dropdown-menu a {
        display: flex;
        align-items: center;
        gap: 0.8rem;
        padding: 0.6rem 1.2rem;
        color: #606060;
        text-decoration: none;
        font-size: 0.9rem;
        transition: all 0.3s ease;
    }
    
    .dropdown-menu a:hover {
        background: #F8FFFC;
        color: var(--primary-dark);
    }
    
    .dropdown-menu .divider {
        height: 1px;
        background: #F0F0F0;
        margin: 0.3rem 0;
    }
    
    .dropdown-menu .text-danger {
        color: #DC3545;
    }
    
    .dropdown-menu .text-danger:hover {
        background: #FFF5F5;
        color: #DC3545;
    }
    
    @media (max-width: 768px) {
        .admin-nav {
            padding: 0.6rem 1rem;
            flex-wrap: wrap;
            gap: 0.5rem;
        }
        
        .nav-search {
            order: 3;
            flex: 1 1 100%;
            margin: 0;
        }
        
        .user-info {
            display: none;
        }
        
        .nav-brand a {
            font-size: 1.1rem;
        }
    }
</style>

<script>
// Toggle dropdown on click
document.querySelector('.admin-user').addEventListener('click', function(e) {
    const dropdown = this.querySelector('.dropdown-menu');
    if (dropdown) {
        dropdown.style.display = dropdown.style.display === 'block' ? 'none' : 'block';
        e.stopPropagation();
    }
});

// Close dropdown on outside click
document.addEventListener('click', function() {
    document.querySelectorAll('.dropdown-menu').forEach(el => {
        el.style.display = 'none';
    });
});
</script>