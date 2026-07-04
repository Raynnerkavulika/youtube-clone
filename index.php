<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

// Get videos with pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 12;
$offset = ($page - 1) * $limit;

$videos = getVideos($limit, $offset);
$total_videos = getVideoCount();
$total_pages = ceil($total_videos / $limit);

// Helper functions
if (!function_exists('safeHtml')) {
    function safeHtml($string) {
        return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
    }
}

function formatNumber($num) {
    if ($num >= 1000000000) return number_format($num / 1000000000, 1) . 'B';
    if ($num >= 1000000) return number_format($num / 1000000, 1) . 'M';
    if ($num >= 1000) return number_format($num / 1000, 1) . 'K';
    return number_format($num);
}

// Function to get thumbnail URL with fallback
function getThumbnailUrl($thumbnail_url) {
    // If thumbnail URL is empty, return placeholder
    if (empty($thumbnail_url)) {
        return 'assets/images/placeholder.jpg';
    }
    
    // Check if the thumbnail file exists
    $thumb_path = 'assets/uploads/thumbnails/' . $thumbnail_url;
    if (file_exists($thumb_path)) {
        return $thumb_path;
    }
    
    // If file doesn't exist, return placeholder
    return 'assets/images/placeholder.jpg';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RayTube - Video Platform</title>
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

        /* Hero Section */
        .hero-section {
            background: var(--primary-gradient);
            padding: 3rem 2rem;
            border-radius: 20px;
            margin-bottom: 2.5rem;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .hero-section::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -20%;
            width: 60%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
            pointer-events: none;
        }

        .hero-section .hero-content {
            position: relative;
            z-index: 1;
        }

        .hero-section .hero-icon {
            display: inline-block;
            background: rgba(255,255,255,0.2);
            padding: 1rem 1.2rem;
            border-radius: 16px;
            margin-bottom: 1rem;
        }

        .hero-section .hero-icon i {
            font-size: 2.5rem;
            color: #FFFFFF;
        }

        .hero-section h1 {
            font-size: 2.5rem;
            font-weight: 800;
            color: #FFFFFF;
            letter-spacing: -0.5px;
            margin-bottom: 0.5rem;
        }

        .hero-section h1 .highlight {
            color: #FFFFFF;
            text-decoration: underline;
            text-decoration-color: rgba(255,255,255,0.3);
        }

        .hero-section p {
            color: rgba(255,255,255,0.9);
            font-size: 1.1rem;
            max-width: 600px;
            margin: 0 auto;
        }

        /* Video Grid */
        .video-grid-section {
            margin-bottom: 2rem;
        }

        .video-grid-section .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .video-grid-section .section-header h2 {
            font-size: 1.5rem;
            font-weight: 700;
            color: #0A0A0A;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .video-grid-section .section-header h2 i {
            color: var(--primary);
        }

        .video-grid-section .section-header .trending-link {
            color: var(--primary);
            text-decoration: none;
            font-weight: 500;
            transition: color 0.3s ease;
            display: flex;
            align-items: center;
            gap: 0.3rem;
        }

        .video-grid-section .section-header .trending-link:hover {
            color: var(--primary-dark);
            text-decoration: underline;
        }

        .video-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 1.5rem;
        }

        .video-card {
            background: #FFFFFF;
            border-radius: 16px;
            overflow: hidden;
            transition: all 0.4s ease;
            cursor: pointer;
            box-shadow: 0 2px 15px rgba(0,0,0,0.06);
            border: 1px solid #E5E5E5;
        }

        .video-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 40px rgba(0, 184, 148, 0.15);
            border-color: var(--primary);
        }

        .video-thumbnail {
            position: relative;
            padding-bottom: 56.25%;
            background: #F1F1F1;
            overflow: hidden;
        }

        .video-thumbnail img {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.4s ease;
        }

        .video-card:hover .video-thumbnail img {
            transform: scale(1.05);
        }

        .video-duration {
            position: absolute;
            bottom: 10px;
            right: 10px;
            background: rgba(0,0,0,0.85);
            padding: 0.2rem 0.6rem;
            border-radius: 4px;
            font-size: 0.8rem;
            color: #FFFFFF;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 0.3rem;
        }

        .video-duration i {
            font-size: 0.7rem;
        }

        .video-info {
            padding: 1.2rem 1rem;
        }

        .video-title {
            font-size: 1rem;
            font-weight: 600;
            margin-bottom: 0.3rem;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            color: #0A0A0A;
            line-height: 1.4;
        }

        .channel-name {
            color: #606060;
            font-size: 0.9rem;
            margin-bottom: 0.3rem;
            display: flex;
            align-items: center;
            gap: 0.3rem;
        }

        .channel-name i {
            font-size: 0.8rem;
            color: var(--primary);
        }

        .video-stats {
            color: #888888;
            font-size: 0.85rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .video-stats i {
            font-size: 0.75rem;
        }

        .video-stats .dot {
            color: #CCCCCC;
        }

        /* Pagination */
        .pagination {
            display: flex;
            justify-content: center;
            gap: 0.5rem;
            padding: 2rem 0;
            flex-wrap: wrap;
        }

        .pagination a, .pagination span {
            padding: 0.5rem 1rem;
            border-radius: 10px;
            background: #FFFFFF;
            color: #0A0A0A;
            text-decoration: none;
            border: 1px solid #E5E5E5;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
        }

        .pagination a:hover {
            background: var(--primary-gradient);
            color: #FFFFFF;
            border-color: var(--primary);
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0, 184, 148, 0.3);
        }

        .pagination .active {
            background: var(--primary-gradient);
            color: #FFFFFF;
            border-color: var(--primary);
            box-shadow: 0 4px 15px rgba(0, 184, 148, 0.3);
        }

        /* Categories Section */
        .categories-section {
            margin-bottom: 2.5rem;
        }

        .categories-section .categories-title {
            font-size: 1.1rem;
            font-weight: 600;
            color: #0A0A0A;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .categories-section .categories-title i {
            color: var(--primary);
        }

        .categories-scroll {
            display: flex;
            gap: 0.8rem;
            overflow-x: auto;
            padding: 0.5rem 0;
            scrollbar-width: none;
        }

        .categories-scroll::-webkit-scrollbar {
            display: none;
        }

        .category-chip {
            padding: 0.5rem 1.2rem;
            background: #F8FFFC;
            border: 1px solid #E5E5E5;
            border-radius: 25px;
            white-space: nowrap;
            color: #606060;
            font-size: 0.9rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 0.4rem;
        }

        .category-chip i {
            font-size: 0.9rem;
        }

        .category-chip:hover {
            background: var(--primary-gradient);
            color: #FFFFFF;
            border-color: var(--primary);
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0, 184, 148, 0.2);
        }

        .category-chip.active {
            background: var(--primary-gradient);
            color: #FFFFFF;
            border-color: var(--primary);
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            background: #F8FFFC;
            border-radius: 16px;
            border: 2px dashed var(--primary);
        }

        .empty-state i {
            font-size: 3rem;
            color: var(--primary);
            margin-bottom: 1rem;
            display: block;
        }

        .empty-state h3 {
            color: #0A0A0A;
            margin-bottom: 0.5rem;
            font-weight: 700;
        }

        .empty-state p {
            color: #606060;
        }

        /* Responsive */
        @media (max-width: 1024px) {
            .video-grid {
                grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
            }
        }

        @media (max-width: 768px) {
            .hero-section {
                padding: 2rem 1.5rem;
            }

            .hero-section h1 {
                font-size: 2rem;
            }

            .hero-section p {
                font-size: 1rem;
            }

            .video-grid {
                grid-template-columns: 1fr 1fr;
                gap: 1rem;
            }

            .video-grid-section .section-header h2 {
                font-size: 1.2rem;
            }

            .categories-scroll {
                gap: 0.5rem;
            }

            .category-chip {
                font-size: 0.8rem;
                padding: 0.4rem 1rem;
            }

            .container {
                padding: 0 1rem !important;
            }
        }

        @media (max-width: 480px) {
            .hero-section h1 {
                font-size: 1.5rem;
            }

            .hero-section .hero-icon i {
                font-size: 2rem;
            }

            .video-grid {
                grid-template-columns: 1fr;
                gap: 0.8rem;
            }

            .video-card {
                border-radius: 12px;
            }

            .video-info {
                padding: 0.8rem;
            }

            .video-title {
                font-size: 0.95rem;
            }
        }

        /* Animations */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .fade-in-up {
            animation: fadeInUp 0.5s ease-out;
        }

        .fade-in-up-d1 { animation-delay: 0.05s; }
        .fade-in-up-d2 { animation-delay: 0.1s; }
        .fade-in-up-d3 { animation-delay: 0.15s; }
        .fade-in-up-d4 { animation-delay: 0.2s; }
        .fade-in-up-d5 { animation-delay: 0.25s; }
    </style>
</head>
<body>
    <?php include 'includes/navbar.php'; ?>

    <div class="container" style="max-width: 1400px; margin: 0 auto; padding: 0 2rem;">

        <!-- Hero Section -->
        <div class="hero-section fade-in-up">
            <div class="hero-content">
                <div class="hero-icon">
                    <i class="fas fa-play-circle"></i>
                </div>
                <h1>Discover Amazing <span class="highlight">Videos</span></h1>
                <p>Watch, share, and enjoy the best content from creators around the world</p>
            </div>
        </div>

        <!-- Categories Section -->
        <div class="categories-section fade-in-up">
            <div class="categories-title">
                <i class="fas fa-tags"></i> Browse Categories
            </div>
            <div class="categories-scroll">
                <span class="category-chip active">
                    <i class="fas fa-fire"></i> Trending
                </span>
                <span class="category-chip">
                    <i class="fas fa-video"></i> All
                </span>
                <span class="category-chip">
                    <i class="fas fa-music"></i> Music
                </span>
                <span class="category-chip">
                    <i class="fas fa-gamepad"></i> Gaming
                </span>
                <span class="category-chip">
                    <i class="fas fa-graduation-cap"></i> Education
                </span>
                <span class="category-chip">
                    <i class="fas fa-utensils"></i> Food
                </span>
                <span class="category-chip">
                    <i class="fas fa-plane"></i> Travel
                </span>
                <span class="category-chip">
                    <i class="fas fa-dumbbell"></i> Sports
                </span>
                <span class="category-chip">
                    <i class="fas fa-laptop-code"></i> Technology
                </span>
                <span class="category-chip">
                    <i class="fas fa-palette"></i> Art
                </span>
            </div>
        </div>

        <!-- Video Grid Section -->
        <div class="video-grid-section fade-in-up">
            <div class="section-header">
                <h2>
                    <i class="fas fa-fire" style="color: var(--primary);"></i> 
                    Featured Videos
                </h2>
                <a href="#" class="trending-link">
                    View All <i class="fas fa-arrow-right"></i>
                </a>
            </div>

            <div class="video-grid">
                <?php if (!empty($videos) && is_array($videos)): ?>
                    <?php foreach ($videos as $index => $video): ?>
                        <?php if (is_array($video)): ?>
                            <div class="video-card fade-in-up fade-in-up-d<?= ($index % 5) + 1 ?>" 
                                 onclick="window.location.href='video.php?id=<?= $video['id'] ?? 0 ?>'">
                                <div class="video-thumbnail">
                                    <img src="<?= getThumbnailUrl($video['thumbnail_url'] ?? '') ?>" 
                                         alt="<?= safeHtml($video['title'] ?? 'Video') ?>"
                                         loading="lazy"
                                         onerror="this.src='assets/images/placeholder.jpg'">
                                    <span class="video-duration">
                                        <i class="fas fa-clock"></i> <?= safeHtml($video['duration'] ?? '00:00') ?>
                                    </span>
                                </div>
                                <div class="video-info">
                                    <h3 class="video-title"><?= safeHtml($video['title'] ?? 'Untitled') ?></h3>
                                    <p class="channel-name">
                                        <i class="fas fa-user-circle"></i> 
                                        <?= safeHtml($video['channel_name'] ?? $video['username'] ?? 'Unknown') ?>
                                    </p>
                                    <p class="video-stats">
                                        <i class="fas fa-eye"></i> <?= formatNumber($video['views'] ?? 0) ?> views
                                        <span class="dot">•</span>
                                        <i class="far fa-clock"></i> <?= time_ago($video['created_at'] ?? 'now') ?>
                                    </p>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-state" style="grid-column: 1 / -1;">
                        <i class="fas fa-video-slash"></i>
                        <h3>No Videos Found</h3>
                        <p>Check back later for new content!</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
            <div class="pagination fade-in-up">
                <?php if ($page > 1): ?>
                    <a href="?page=<?= $page - 1 ?>">
                        <i class="fas fa-chevron-left"></i> Previous
                    </a>
                <?php endif; ?>
                
                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <?php if ($i == $page): ?>
                        <span class="active"><?= $i ?></span>
                    <?php else: ?>
                        <a href="?page=<?= $i ?>"><?= $i ?></a>
                    <?php endif; ?>
                <?php endfor; ?>
                
                <?php if ($page < $total_pages): ?>
                    <a href="?page=<?= $page + 1 ?>">
                        Next <i class="fas fa-chevron-right"></i>
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>

    </div>

    <script src="assets/js/main.js"></script>
    <script>
        // Category chips click handler
        document.querySelectorAll('.category-chip').forEach(chip => {
            chip.addEventListener('click', function() {
                document.querySelectorAll('.category-chip').forEach(c => c.classList.remove('active'));
                this.classList.add('active');
                // Here you would typically filter videos by category
                console.log('Category selected:', this.textContent.trim());
            });
        });

        // Smooth scroll to top when pagination link clicked
        document.querySelectorAll('.pagination a').forEach(link => {
            link.addEventListener('click', function(e) {
                // Let the link work normally but scroll to top smoothly
                setTimeout(() => {
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                }, 100);
            });
        });

        console.log('🎬 RayTube loaded successfully!');
        console.log('💡 Features:');
        console.log('- Browse featured videos');
        console.log('- Filter by categories');
        console.log('- Responsive grid layout');
        console.log('- Smooth animations');
    </script>

    <?php include 'includes/footer.php'; ?>
</body>
</html>