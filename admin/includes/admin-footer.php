<footer class="admin-footer">
    <div class="footer-content">
        <p>&copy; <?= date('Y') ?> RayTube Admin Panel. All rights reserved.</p>
        <p class="footer-links">
            <a href="../index.php" target="_blank"><i class="fas fa-external-link-alt"></i> View Site</a>
            <a href="settings.php"><i class="fas fa-cog"></i> Settings</a>
            <a href="docs.php"><i class="fas fa-book"></i> Documentation</a>
            <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </p>
    </div>
</footer>

<style>
    .admin-footer {
        background: #FFFFFF;
        border-top: 1px solid #E5E5E5;
        padding: 1rem 2rem;
        margin-top: 2rem;
    }
    
    .footer-content {
        max-width: 1400px;
        margin: 0 auto;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 1rem;
        font-size: 0.85rem;
        color: #888888;
    }
    
    .footer-links {
        display: flex;
        gap: 1.5rem;
    }
    
    .footer-links a {
        color: #888888;
        text-decoration: none;
        transition: color 0.3s ease;
        display: inline-flex;
        align-items: center;
        gap: 0.3rem;
    }
    
    .footer-links a:hover {
        color: var(--primary);
    }
    
    @media (max-width: 768px) {
        .footer-content {
            flex-direction: column;
            text-align: center;
        }
        
        .footer-links {
            flex-wrap: wrap;
            justify-content: center;
        }
    }
</style>