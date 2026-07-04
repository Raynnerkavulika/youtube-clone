<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$loggedIn = false;
if (function_exists('isLoggedIn')) {
    $loggedIn = isLoggedIn();
} else {
    $loggedIn = isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

if ($loggedIn) {
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $limit = 12;
    $offset = ($page - 1) * $limit;
    $videos = getVideos($limit, $offset);
    $total_videos = getVideoCount();
    $total_pages = ceil($total_videos / $limit);
} else {
    $videos = [];
    $total_videos = 0;
    $total_pages = 0;
}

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

function getThumbnailUrl($thumbnail_url) {
    if (empty($thumbnail_url)) return 'assets/images/placeholder.jpg';
    $thumb_path = 'assets/uploads/thumbnails/' . $thumbnail_url;
    return file_exists($thumb_path) ? $thumb_path : 'assets/images/placeholder.jpg';
}

$total_views = function_exists('getTotalViews') ? getTotalViews() : 0;
$total_channels = function_exists('getTotalChannels') ? getTotalChannels() : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>RayTube — Watch, Share & Discover Amazing Videos</title>
    <link rel="stylesheet" href="assets/css/style.css" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet" />
    <style>
        /* ===== ROOT & BASE ===== */
        :root {
            --primary: #00b894;
            --primary-dark: #00a67e;
            --primary-light: #00d2a0;
            --primary-gradient: linear-gradient(135deg, #00b894, #00a67e);
            --primary-shadow: rgba(0, 184, 148, 0.35);
            --dark: #0a0a0a;
            --gray-900: #1a1a1a;
            --gray-800: #2a2a2a;
            --gray-700: #3a3a3a;
            --gray-600: #606060;
            --gray-400: #888888;
            --gray-200: #e5e5e5;
            --gray-100: #f5f5f5;
            --white: #ffffff;
            --radius: 20px;
            --radius-sm: 12px;
            --shadow: 0 20px 60px rgba(0, 0, 0, 0.08);
            --shadow-hover: 0 30px 80px rgba(0, 184, 148, 0.18);
            --transition: all 0.4s cubic-bezier(0.25, 0.46, 0.45, 0.94);
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: #fafcfb;
            color: var(--dark);
            line-height: 1.6;
            overflow-x: hidden;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 2rem;
        }

        /* ===== BUTTONS ===== */
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 0.6rem;
            padding: 0.75rem 2rem;
            border-radius: 50px;
            font-weight: 600;
            font-size: 1rem;
            border: none;
            cursor: pointer;
            transition: var(--transition);
            text-decoration: none;
        }
        .btn-primary {
            background: var(--primary-gradient);
            color: var(--white);
            box-shadow: 0 8px 30px var(--primary-shadow);
        }
        .btn-primary:hover {
            transform: translateY(-3px) scale(1.02);
            box-shadow: 0 12px 40px var(--primary-shadow);
        }
        .btn-outline {
            background: transparent;
            color: var(--white);
            border: 2px solid rgba(255, 255, 255, 0.4);
        }
        .btn-outline:hover {
            background: rgba(255, 255, 255, 0.1);
            border-color: var(--white);
            transform: translateY(-3px);
        }
        .btn-dark {
            background: var(--dark);
            color: var(--white);
        }
        .btn-dark:hover {
            background: var(--gray-800);
            transform: translateY(-3px);
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.15);
        }
        .btn-white {
            background: var(--white);
            color: var(--primary-dark);
        }
        .btn-white:hover {
            transform: translateY(-3px) scale(1.02);
            box-shadow: 0 12px 40px rgba(0, 0, 0, 0.15);
        }
        .btn-outline-light {
            background: rgba(255, 255, 255, 0.15);
            color: var(--white);
            border: 2px solid rgba(255, 255, 255, 0.3);
        }
        .btn-outline-light:hover {
            background: rgba(255, 255, 255, 0.25);
            border-color: var(--white);
            transform: translateY(-3px);
        }

        /* ===== NAVBAR ===== */
        .navbar {
            background: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border-bottom: 1px solid rgba(0, 0, 0, 0.04);
            padding: 0.8rem 0;
            position: sticky;
            top: 0;
            z-index: 1000;
        }
        .navbar .container {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .navbar .logo {
            font-size: 1.5rem;
            font-weight: 800;
            color: var(--dark);
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 0.4rem;
        }
        .navbar .logo i {
            color: var(--primary);
            font-size: 1.6rem;
        }
        .navbar .nav-links {
            display: flex;
            align-items: center;
            gap: 2rem;
            list-style: none;
        }
        .navbar .nav-links a {
            text-decoration: none;
            color: var(--gray-600);
            font-weight: 500;
            transition: var(--transition);
        }
        .navbar .nav-links a:hover {
            color: var(--primary);
        }
        .navbar .nav-links .btn-primary {
            padding: 0.5rem 1.5rem;
            font-size: 0.9rem;
        }
        .navbar .hamburger {
            display: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: var(--dark);
        }

        /* ===== HERO ===== */
        .hero {
            padding: 4rem 0 3rem;
            position: relative;
            overflow: hidden;
        }
        .hero .hero-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 4rem;
            align-items: center;
        }
        .hero-content h1 {
            font-size: 3.8rem;
            font-weight: 900;
            line-height: 1.1;
            letter-spacing: -0.03em;
            margin-bottom: 1.2rem;
        }
        .hero-content h1 .highlight {
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        .hero-content p {
            font-size: 1.2rem;
            color: var(--gray-600);
            max-width: 500px;
            margin-bottom: 2rem;
            line-height: 1.7;
        }
        .hero-content .cta-group {
            display: flex;
            flex-wrap: wrap;
            gap: 1rem;
            margin-bottom: 2.5rem;
        }
        .hero-content .trust-badge {
            display: flex;
            align-items: center;
            gap: 2rem;
            flex-wrap: wrap;
        }
        .hero-content .trust-badge .stat-item {
            display: flex;
            align-items: center;
            gap: 0.4rem;
            color: var(--gray-600);
            font-size: 0.95rem;
        }
        .hero-content .trust-badge .stat-item i {
            color: var(--primary);
            font-size: 1.1rem;
        }
        .hero-content .trust-badge .stat-item strong {
            color: var(--dark);
            font-weight: 700;
        }
        .hero-visual {
            display: flex;
            justify-content: center;
            align-items: center;
            position: relative;
        }
        .hero-visual .hero-card {
            background: var(--white);
            border-radius: var(--radius);
            padding: 1.5rem;
            box-shadow: var(--shadow-hover);
            width: 100%;
            max-width: 480px;
            border: 1px solid rgba(0, 184, 148, 0.08);
            transition: var(--transition);
        }
        .hero-visual .hero-card:hover {
            transform: translateY(-6px);
        }
        .hero-visual .hero-card .card-thumb {
            border-radius: var(--radius-sm);
            overflow: hidden;
            position: relative;
            padding-bottom: 56.25%;
            background: var(--gray-100);
            margin-bottom: 1rem;
        }
        .hero-visual .hero-card .card-thumb img {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .hero-visual .hero-card .card-thumb .play-btn {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 64px;
            height: 64px;
            background: rgba(0, 184, 148, 0.9);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--white);
            font-size: 1.6rem;
            backdrop-filter: blur(4px);
            transition: var(--transition);
        }
        .hero-visual .hero-card .card-thumb:hover .play-btn {
            transform: translate(-50%, -50%) scale(1.1);
            background: var(--primary);
        }
        .hero-visual .hero-card .card-info h4 {
            font-size: 1rem;
            font-weight: 600;
            margin-bottom: 0.2rem;
        }
        .hero-visual .hero-card .card-info .meta {
            font-size: 0.85rem;
            color: var(--gray-400);
            display: flex;
            gap: 0.8rem;
        }
        .hero-visual .float-badge {
            position: absolute;
            background: var(--white);
            border-radius: var(--radius-sm);
            padding: 0.6rem 1.2rem;
            box-shadow: var(--shadow);
            display: flex;
            align-items: center;
            gap: 0.6rem;
            font-weight: 500;
            font-size: 0.85rem;
            animation: float 6s ease-in-out infinite;
            border: 1px solid rgba(0, 0, 0, 0.04);
        }
        .hero-visual .float-badge i {
            color: var(--primary);
            font-size: 1.1rem;
        }
        .hero-visual .float-badge.fb1 {
            top: -10%;
            right: -8%;
            animation-delay: 0s;
        }
        .hero-visual .float-badge.fb2 {
            bottom: 8%;
            left: -12%;
            animation-delay: 2s;
        }
        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-12px); }
        }

        /* ===== STATS BAR (below hero) ===== */
        .stats-bar {
            background: var(--white);
            border-radius: var(--radius);
            padding: 2rem 3rem;
            box-shadow: var(--shadow);
            display: flex;
            justify-content: space-around;
            flex-wrap: wrap;
            gap: 2rem;
            margin: -2rem 0 2rem;
            position: relative;
            z-index: 2;
            border: 1px solid var(--gray-200);
        }
        .stats-bar .stat {
            text-align: center;
        }
        .stats-bar .stat .number {
            font-size: 2.2rem;
            font-weight: 800;
            color: var(--primary);
            line-height: 1.2;
        }
        .stats-bar .stat .label {
            font-size: 0.9rem;
            color: var(--gray-600);
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        /* ===== RESTRICTED MESSAGE ===== */
        .restricted-message {
            text-align: center;
            padding: 4rem 2rem;
            background: var(--white);
            border-radius: var(--radius);
            border: 2px solid var(--primary);
            margin: 2rem 0;
        }
        .restricted-message i {
            font-size: 3rem;
            color: var(--primary);
            margin-bottom: 1rem;
            display: block;
        }
        .restricted-message h2 {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }
        .restricted-message p {
            color: var(--gray-600);
            max-width: 500px;
            margin: 0 auto 1.5rem;
        }
        .restricted-message .btn-group {
            display: flex;
            justify-content: center;
            gap: 1rem;
            flex-wrap: wrap;
        }

        /* ===== SECTION COMMON ===== */
        .section {
            padding: 4rem 0;
        }
        .section-label {
            text-align: center;
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 0.1em;
            color: var(--primary);
            font-weight: 600;
            margin-bottom: 0.5rem;
        }
        .section-title {
            text-align: center;
            font-size: 2.4rem;
            font-weight: 800;
            margin-bottom: 0.8rem;
        }
        .section-sub {
            text-align: center;
            color: var(--gray-600);
            max-width: 600px;
            margin: 0 auto 3rem;
            font-size: 1.1rem;
        }

        /* ===== FEATURES ===== */
        .features-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 2rem;
        }
        .feature-card {
            background: var(--white);
            padding: 2rem 1.5rem;
            border-radius: var(--radius);
            text-align: center;
            border: 1px solid var(--gray-200);
            transition: var(--transition);
        }
        .feature-card:hover {
            transform: translateY(-8px);
            border-color: var(--primary);
            box-shadow: var(--shadow-hover);
        }
        .feature-card .icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 64px;
            height: 64px;
            border-radius: 16px;
            background: rgba(0, 184, 148, 0.08);
            color: var(--primary);
            font-size: 1.6rem;
            margin-bottom: 1rem;
            transition: var(--transition);
        }
        .feature-card:hover .icon {
            background: var(--primary-gradient);
            color: var(--white);
            transform: scale(1.05);
        }
        .feature-card h4 {
            font-size: 1.1rem;
            font-weight: 700;
            margin-bottom: 0.4rem;
        }
        .feature-card p {
            color: var(--gray-600);
            font-size: 0.95rem;
        }

        /* ===== HOW IT WORKS ===== */
        .steps-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 2rem;
            counter-reset: step;
        }
        .step-card {
            background: var(--white);
            padding: 2rem 1.5rem;
            border-radius: var(--radius);
            text-align: center;
            border: 1px solid var(--gray-200);
            position: relative;
            transition: var(--transition);
        }
        .step-card:hover {
            transform: translateY(-6px);
            box-shadow: var(--shadow-hover);
        }
        .step-card .step-number {
            counter-increment: step;
            font-size: 3rem;
            font-weight: 900;
            color: var(--primary);
            opacity: 0.2;
            line-height: 1;
            margin-bottom: 0.5rem;
        }
        .step-card .step-number::before {
            content: counter(step);
        }
        .step-card h4 {
            font-size: 1.2rem;
            font-weight: 700;
            margin-bottom: 0.4rem;
        }
        .step-card p {
            color: var(--gray-600);
            font-size: 0.95rem;
        }
        .step-card .step-icon {
            font-size: 2rem;
            color: var(--primary);
            margin-bottom: 0.5rem;
        }

        /* ===== TESTIMONIALS ===== */
        .testimonials-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 2rem;
        }
        .testimonial-card {
            background: var(--white);
            padding: 2rem;
            border-radius: var(--radius);
            border: 1px solid var(--gray-200);
            transition: var(--transition);
        }
        .testimonial-card:hover {
            transform: translateY(-6px);
            box-shadow: var(--shadow-hover);
        }
        .testimonial-card .stars {
            color: #f59e0b;
            margin-bottom: 0.5rem;
            font-size: 1.1rem;
        }
        .testimonial-card blockquote {
            font-style: italic;
            color: var(--gray-700);
            margin-bottom: 1rem;
            line-height: 1.6;
        }
        .testimonial-card .author {
            display: flex;
            align-items: center;
            gap: 0.8rem;
        }
        .testimonial-card .author img {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            object-fit: cover;
        }
        .testimonial-card .author .name {
            font-weight: 600;
            font-size: 0.95rem;
        }
        .testimonial-card .author .role {
            font-size: 0.8rem;
            color: var(--gray-400);
        }

        /* ===== CATEGORIES ===== */
        .categories-section {
            padding: 2rem 0 3rem;
        }
        .categories-section .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
            gap: 1rem;
        }
        .categories-section .section-header h2 {
            font-size: 1.6rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .categories-section .section-header h2 i {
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
            padding: 0.5rem 1.4rem;
            background: var(--white);
            border: 1px solid var(--gray-200);
            border-radius: 50px;
            white-space: nowrap;
            color: var(--gray-600);
            font-size: 0.9rem;
            font-weight: 500;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 0.4rem;
        }
        .category-chip i {
            font-size: 0.9rem;
        }
        .category-chip:hover {
            background: var(--primary-gradient);
            color: var(--white);
            border-color: var(--primary);
            transform: translateY(-2px);
            box-shadow: 0 8px 25px var(--primary-shadow);
        }
        .category-chip.active {
            background: var(--primary-gradient);
            color: var(--white);
            border-color: var(--primary);
        }

        /* ===== VIDEO GRID ===== */
        .video-grid-section {
            padding: 0 0 3rem;
        }
        .video-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 1.8rem;
        }
        .video-card {
            background: var(--white);
            border-radius: var(--radius);
            overflow: hidden;
            transition: var(--transition);
            cursor: pointer;
            border: 1px solid var(--gray-200);
        }
        .video-card:hover {
            transform: translateY(-10px);
            border-color: var(--primary);
            box-shadow: var(--shadow-hover);
        }
        .video-thumbnail {
            position: relative;
            padding-bottom: 56.25%;
            background: var(--gray-100);
            overflow: hidden;
        }
        .video-thumbnail img {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s ease;
        }
        .video-card:hover .video-thumbnail img {
            transform: scale(1.05);
        }
        .video-duration {
            position: absolute;
            bottom: 10px;
            right: 10px;
            background: rgba(0, 0, 0, 0.8);
            padding: 0.2rem 0.7rem;
            border-radius: 6px;
            font-size: 0.8rem;
            color: var(--white);
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 0.3rem;
        }
        .video-info {
            padding: 1.2rem;
        }
        .video-title {
            font-size: 1rem;
            font-weight: 600;
            margin-bottom: 0.3rem;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            line-height: 1.4;
        }
        .channel-name {
            color: var(--gray-600);
            font-size: 0.9rem;
            margin-bottom: 0.3rem;
            display: flex;
            align-items: center;
            gap: 0.3rem;
        }
        .channel-name i {
            color: var(--primary);
            font-size: 0.8rem;
        }
        .video-stats {
            color: var(--gray-400);
            font-size: 0.85rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .video-stats .dot {
            color: #ccc;
        }

        /* ===== PAGINATION ===== */
        .pagination {
            display: flex;
            justify-content: center;
            gap: 0.5rem;
            padding: 2.5rem 0 1rem;
            flex-wrap: wrap;
        }
        .pagination a, .pagination span {
            padding: 0.5rem 1.2rem;
            border-radius: 12px;
            background: var(--white);
            color: var(--dark);
            text-decoration: none;
            border: 1px solid var(--gray-200);
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            font-weight: 500;
        }
        .pagination a:hover {
            background: var(--primary-gradient);
            color: var(--white);
            border-color: var(--primary);
            transform: translateY(-2px);
            box-shadow: 0 8px 25px var(--primary-shadow);
        }
        .pagination .active {
            background: var(--primary-gradient);
            color: var(--white);
            border-color: var(--primary);
            box-shadow: 0 8px 25px var(--primary-shadow);
        }

        /* ===== CTA SECTION ===== */
        .cta-section {
            padding: 4rem 0;
            background: var(--primary-gradient);
            border-radius: var(--radius);
            margin: 2rem 0 3rem;
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        .cta-section::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -20%;
            width: 60%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.08) 0%, transparent 70%);
            pointer-events: none;
        }
        .cta-section .cta-content {
            position: relative;
            z-index: 1;
        }
        .cta-section h2 {
            font-size: 2.6rem;
            font-weight: 800;
            color: var(--white);
            margin-bottom: 0.5rem;
        }
        .cta-section p {
            color: rgba(255,255,255,0.85);
            font-size: 1.15rem;
            max-width: 550px;
            margin: 0 auto 2rem;
        }
        .cta-section .btn-group {
            display: flex;
            justify-content: center;
            gap: 1rem;
            flex-wrap: wrap;
        }

        /* ===== NEWSLETTER ===== */
        .newsletter {
            background: var(--white);
            border-radius: var(--radius);
            padding: 3rem 2rem;
            border: 1px solid var(--gray-200);
            text-align: center;
            margin: 2rem 0;
        }
        .newsletter h3 {
            font-size: 1.6rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }
        .newsletter p {
            color: var(--gray-600);
            max-width: 500px;
            margin: 0 auto 1.5rem;
        }
        .newsletter .form-group {
            display: flex;
            justify-content: center;
            gap: 0.5rem;
            flex-wrap: wrap;
        }
        .newsletter input[type="email"] {
            padding: 0.75rem 1.5rem;
            border-radius: 50px;
            border: 1px solid var(--gray-200);
            font-size: 1rem;
            min-width: 260px;
            outline: none;
            transition: var(--transition);
        }
        .newsletter input[type="email"]:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px var(--primary-shadow);
        }

        /* ===== FAQ ===== */
        .faq-list {
            max-width: 800px;
            margin: 0 auto;
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }
        .faq-item {
            background: var(--white);
            border-radius: var(--radius-sm);
            border: 1px solid var(--gray-200);
            overflow: hidden;
        }
        .faq-item .faq-question {
            width: 100%;
            padding: 1.2rem 1.5rem;
            background: none;
            border: none;
            font-size: 1rem;
            font-weight: 600;
            text-align: left;
            cursor: pointer;
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: var(--transition);
        }
        .faq-item .faq-question:hover {
            background: var(--gray-100);
        }
        .faq-item .faq-question i {
            transition: transform 0.3s ease;
        }
        .faq-item .faq-question.active i {
            transform: rotate(180deg);
        }
        .faq-item .faq-answer {
            padding: 0 1.5rem 1.2rem;
            color: var(--gray-600);
            display: none;
        }
        .faq-item .faq-answer.open {
            display: block;
        }

        /* ===== FOOTER ===== */
        .footer {
            padding: 3rem 0 1.5rem;
            border-top: 1px solid var(--gray-200);
            margin-top: 2rem;
        }
        .footer .footer-grid {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr 1fr;
            gap: 2rem;
            margin-bottom: 2rem;
        }
        .footer .brand h3 {
            font-size: 1.4rem;
            font-weight: 800;
            display: flex;
            align-items: center;
            gap: 0.4rem;
        }
        .footer .brand h3 i {
            color: var(--primary);
        }
        .footer .brand p {
            color: var(--gray-600);
            max-width: 300px;
            margin-top: 0.4rem;
        }
        .footer .col h4 {
            font-weight: 600;
            margin-bottom: 0.8rem;
        }
        .footer .col a {
            display: block;
            color: var(--gray-600);
            text-decoration: none;
            padding: 0.2rem 0;
            transition: var(--transition);
        }
        .footer .col a:hover {
            color: var(--primary);
        }
        .footer .bottom {
            border-top: 1px solid var(--gray-200);
            padding-top: 1.5rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
            font-size: 0.9rem;
            color: var(--gray-400);
        }
        .footer .bottom .socials {
            display: flex;
            gap: 1rem;
        }
        .footer .bottom .socials a {
            color: var(--gray-400);
            transition: var(--transition);
        }
        .footer .bottom .socials a:hover {
            color: var(--primary);
        }

        /* ===== EMPTY STATE ===== */
        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            background: var(--white);
            border-radius: var(--radius);
            border: 2px dashed var(--primary);
            grid-column: 1 / -1;
        }
        .empty-state i {
            font-size: 3rem;
            color: var(--primary);
            margin-bottom: 1rem;
            display: block;
        }
        .empty-state h3 {
            font-weight: 700;
            margin-bottom: 0.4rem;
        }
        .empty-state p {
            color: var(--gray-600);
        }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 1024px) {
            .hero .hero-grid { grid-template-columns: 1fr; text-align: center; gap: 2.5rem; }
            .hero-content p { margin: 0 auto 2rem; }
            .hero-content .cta-group { justify-content: center; }
            .hero-content .trust-badge { justify-content: center; }
            .hero-visual .hero-card { max-width: 400px; margin: 0 auto; }
            .features-grid { grid-template-columns: repeat(2, 1fr); }
            .steps-grid { grid-template-columns: 1fr 1fr; }
            .testimonials-grid { grid-template-columns: 1fr 1fr; }
            .footer .footer-grid { grid-template-columns: 1fr 1fr; }
        }

        @media (max-width: 768px) {
            .container { padding: 0 1.2rem; }
            .navbar .nav-links { display: none; }
            .navbar .hamburger { display: block; }
            .navbar .nav-links.open {
                display: flex;
                flex-direction: column;
                position: absolute;
                top: 100%;
                left: 0;
                right: 0;
                background: rgba(255,255,255,0.98);
                backdrop-filter: blur(20px);
                padding: 1.5rem 2rem;
                gap: 1.2rem;
                border-bottom: 1px solid var(--gray-200);
            }
            .hero-content h1 { font-size: 2.4rem; }
            .hero-content p { font-size: 1rem; }
            .hero-visual .float-badge { display: none; }
            .features-grid { grid-template-columns: 1fr 1fr; gap: 1rem; }
            .feature-card { padding: 1.5rem 1rem; }
            .steps-grid { grid-template-columns: 1fr; }
            .testimonials-grid { grid-template-columns: 1fr; }
            .video-grid { grid-template-columns: 1fr 1fr; gap: 1rem; }
            .cta-section h2 { font-size: 1.8rem; }
            .footer .footer-grid { grid-template-columns: 1fr; gap: 1.5rem; }
            .footer .bottom { flex-direction: column; text-align: center; }
            .stats-bar { padding: 1.5rem; flex-direction: column; align-items: center; gap: 1.5rem; }
        }

        @media (max-width: 480px) {
            .hero-content h1 { font-size: 1.8rem; }
            .video-grid { grid-template-columns: 1fr; }
            .features-grid { grid-template-columns: 1fr; }
            .categories-scroll { gap: 0.5rem; }
            .category-chip { font-size: 0.8rem; padding: 0.4rem 1rem; }
            .hero-visual .hero-card { max-width: 100%; padding: 1rem; }
            .pagination a, .pagination span { padding: 0.4rem 0.9rem; font-size: 0.85rem; }
            .cta-section h2 { font-size: 1.5rem; }
            .cta-section p { font-size: 1rem; }
        }

        /* ===== ANIMATIONS ===== */
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .fade-in-up { animation: fadeInUp 0.6s ease forwards; }
        .fade-in-up-d1 { animation-delay: 0.05s; opacity: 0; }
        .fade-in-up-d2 { animation-delay: 0.1s; opacity: 0; }
        .fade-in-up-d3 { animation-delay: 0.15s; opacity: 0; }
        .fade-in-up-d4 { animation-delay: 0.2s; opacity: 0; }
        .fade-in-up-d5 { animation-delay: 0.25s; opacity: 0; }
        .fade-in-up-d6 { animation-delay: 0.3s; opacity: 0; }
        .fade-in-up-d7 { animation-delay: 0.35s; opacity: 0; }
        .fade-in-up-d8 { animation-delay: 0.4s; opacity: 0; }

        .section-hidden { opacity: 0; transform: translateY(30px); transition: all 0.7s ease; }
        .section-visible { opacity: 1; transform: translateY(0); }
    </style>
</head>
<body>

<!-- ===== NAVBAR ===== -->
<nav class="navbar">
    <div class="container">
        <a href="index.php" class="logo"><i class="fas fa-play-circle"></i> RayTube</a>
        <ul class="nav-links" id="navLinks">
            <?php if ($loggedIn): ?>
                <li><a href="#explore">Explore</a></li>
                <li><a href="#features">Features</a></li>
                <li><a href="#categories">Categories</a></li>
                <li><a href="upload.php" class="btn btn-primary"><i class="fas fa-upload"></i> Upload</a></li>
                <li><a href="logout.php" class="btn btn-outline" style="border-color:var(--gray-200);color:var(--gray-600);">Logout</a></li>
            <?php else: ?>
                <li><a href="login.php" class="btn btn-primary">Login</a></li>
                <li><a href="register.php" class="btn btn-outline" style="border-color:var(--gray-200);color:var(--gray-600);">Register</a></li>
            <?php endif; ?>
        </ul>
        <div class="hamburger" id="hamburger"><i class="fas fa-bars"></i></div>
    </div>
</nav>

<!-- ===== HERO ===== -->
<section class="hero">
    <div class="container">
        <div class="hero-grid">
            <div class="hero-content fade-in-up">
                <h1>Watch, Share &amp; <br /><span class="highlight">Discover</span> Amazing Videos</h1>
                <p>RayTube is the next-gen video platform where creators shine and viewers find their next obsession. Dive in now.</p>
                <div class="cta-group">
                    <?php if ($loggedIn): ?>
                        <a href="#explore" class="btn btn-primary"><i class="fas fa-play"></i> Start Watching</a>
                        <a href="#features" class="btn btn-outline"><i class="fas fa-info-circle"></i> Learn More</a>
                    <?php else: ?>
                        <a href="login.php" class="btn btn-primary"><i class="fas fa-sign-in-alt"></i> Login to Watch</a>
                        <a href="register.php" class="btn btn-outline"><i class="fas fa-user-plus"></i> Create Account</a>
                    <?php endif; ?>
                </div>
                <?php if ($loggedIn): ?>
                    <div class="trust-badge">
                        <span class="stat-item"><i class="fas fa-video"></i> <strong><?= number_format($total_videos) ?></strong> Videos</span>
                        <span class="stat-item"><i class="fas fa-eye"></i> <strong><?= formatNumber($total_views) ?></strong> Views</span>
                        <span class="stat-item"><i class="fas fa-user-circle"></i> <strong><?= number_format($total_channels) ?></strong> Creators</span>
                    </div>
                <?php endif; ?>
            </div>
            <div class="hero-visual fade-in-up" style="animation-delay:0.15s;">
                <div class="hero-card">
                    <div class="card-thumb">
                        <?php if ($loggedIn && !empty($videos) && is_array($videos)):
                            $featured = $videos[array_rand($videos)]; ?>
                            <img src="<?= getThumbnailUrl($featured['thumbnail_url'] ?? '') ?>" alt="<?= safeHtml($featured['title'] ?? 'Featured') ?>" onerror="this.src='assets/images/placeholder.jpg'">
                            <div class="play-btn"><i class="fas fa-play"></i></div>
                        <?php else: ?>
                            <img src="assets/images/placeholder.jpg" alt="Featured video">
                            <div class="play-btn"><i class="fas fa-play"></i></div>
                        <?php endif; ?>
                    </div>
                    <div class="card-info">
                        <?php if ($loggedIn && !empty($videos)): ?>
                            <h4><?= safeHtml($featured['title'] ?? 'Featured Video') ?></h4>
                            <div class="meta">
                                <span><i class="fas fa-user-circle"></i> <?= safeHtml($featured['channel_name'] ?? $featured['username'] ?? 'Creator') ?></span>
                                <span><i class="fas fa-eye"></i> <?= formatNumber($featured['views'] ?? 0) ?></span>
                            </div>
                        <?php else: ?>
                            <h4>Login to see featured content</h4>
                            <div class="meta"><span><i class="fas fa-lock"></i> Restricted</span></div>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="float-badge fb1"><i class="fas fa-fire"></i> Trending Now</div>
                <div class="float-badge fb2"><i class="fas fa-clock"></i> Fresh Content</div>
            </div>
        </div>
    </div>
</section>

<!-- ===== STATS BAR (visible to all) ===== -->
<div class="container">
    <div class="stats-bar fade-in-up">
        <div class="stat"><div class="number"><?= number_format($total_videos) ?></div><div class="label">Videos</div></div>
        <div class="stat"><div class="number"><?= formatNumber($total_views) ?></div><div class="label">Views</div></div>
        <div class="stat"><div class="number"><?= number_format($total_channels) ?></div><div class="label">Creators</div></div>
        <div class="stat"><div class="number">99.9%</div><div class="label">Uptime</div></div>
    </div>
</div>

<!-- ===== FEATURES (visible to all) ===== -->
<section class="section" id="features">
    <div class="container">
        <p class="section-label">Why RayTube</p>
        <h2 class="section-title">Built for <span style="color:var(--primary);">Creators</span> &amp; Viewers</h2>
        <p class="section-sub">Everything you need to share your story and discover incredible content.</p>
        <div class="features-grid">
            <div class="feature-card fade-in-up-d1">
                <div class="icon"><i class="fas fa-rocket"></i></div>
                <h4>Lightning Fast</h4>
                <p>Optimized for speed, so you can watch and upload without delays.</p>
            </div>
            <div class="feature-card fade-in-up-d2">
                <div class="icon"><i class="fas fa-palette"></i></div>
                <h4>Beautiful UI</h4>
                <p>Clean, modern design that puts your content front and center.</p>
            </div>
            <div class="feature-card fade-in-up-d3">
                <div class="icon"><i class="fas fa-shield-alt"></i></div>
                <h4>Safe &amp; Secure</h4>
                <p>Your content is protected with enterprise-grade security.</p>
            </div>
            <div class="feature-card fade-in-up-d4">
                <div class="icon"><i class="fas fa-globe"></i></div>
                <h4>Global Reach</h4>
                <p>Share your videos with audiences around the world.</p>
            </div>
        </div>
    </div>
</section>

<!-- ===== HOW IT WORKS (visible to all) ===== -->
<section class="section" style="padding-top:0;">
    <div class="container">
        <p class="section-label">Simple Steps</p>
        <h2 class="section-title">How It Works</h2>
        <p class="section-sub">Get started in three easy steps and join our community.</p>
        <div class="steps-grid">
            <div class="step-card fade-in-up-d1">
                <div class="step-icon"><i class="fas fa-upload"></i></div>
                <div class="step-number"></div>
                <h4>Upload Your Video</h4>
                <p>Share your content with the world – it's quick and easy.</p>
            </div>
            <div class="step-card fade-in-up-d2">
                <div class="step-icon"><i class="fas fa-share-alt"></i></div>
                <div class="step-number"></div>
                <h4>Share &amp; Engage</h4>
                <p>Get feedback, build an audience, and grow your channel.</p>
            </div>
            <div class="step-card fade-in-up-d3">
                <div class="step-icon"><i class="fas fa-play-circle"></i></div>
                <div class="step-number"></div>
                <h4>Watch &amp; Enjoy</h4>
                <p>Discover amazing content from creators around the globe.</p>
            </div>
        </div>
    </div>
</section>

<!-- ===== TESTIMONIALS (visible to all) ===== -->
<section class="section" style="padding-top:0;">
    <div class="container">
        <p class="section-label">Testimonials</p>
        <h2 class="section-title">What Our Users Say</h2>
        <p class="section-sub">Real stories from creators and viewers who love RayTube.</p>
        <div class="testimonials-grid">
            <div class="testimonial-card fade-in-up-d1">
                <div class="stars"><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i></div>
                <blockquote>"RayTube made it so easy to share my music videos. The community is amazing and I've grown my audience faster than anywhere else."</blockquote>
                <div class="author">
                    <img src="https://ui-avatars.com/api/?name=Jane+Smith&background=00b894&color=fff&size=48" alt="Avatar">
                    <div><div class="name">Jane Smith</div><div class="role">Musician</div></div>
                </div>
            </div>
            <div class="testimonial-card fade-in-up-d2">
                <div class="stars"><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i></div>
                <blockquote>"I love the clean design and how fast videos load. RayTube is my go‑to platform for discovering new content every day."</blockquote>
                <div class="author">
                    <img src="https://ui-avatars.com/api/?name=Mike+Johnson&background=00b894&color=fff&size=48" alt="Avatar">
                    <div><div class="name">Mike Johnson</div><div class="role">Viewer</div></div>
                </div>
            </div>
            <div class="testimonial-card fade-in-up-d3">
                <div class="stars"><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i></div>
                <blockquote>"Uploading is a breeze and the analytics help me understand my audience. RayTube is a game‑changer for content creators."</blockquote>
                <div class="author">
                    <img src="https://ui-avatars.com/api/?name=Emily+Davis&background=00b894&color=fff&size=48" alt="Avatar">
                    <div><div class="name">Emily Davis</div><div class="role">YouTuber</div></div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php if ($loggedIn): ?>
    <!-- ===== CATEGORIES (logged in) ===== -->
    <section class="categories-section" id="categories">
        <div class="container">
            <div class="section-header">
                <h2><i class="fas fa-tags"></i> Browse Categories</h2>
                <span style="color:var(--gray-400);font-size:0.95rem;"><i class="fas fa-arrow-right"></i> Scroll to explore</span>
            </div>
            <div class="categories-scroll">
                <span class="category-chip active"><i class="fas fa-fire"></i> Trending</span>
                <span class="category-chip"><i class="fas fa-video"></i> All</span>
                <span class="category-chip"><i class="fas fa-music"></i> Music</span>
                <span class="category-chip"><i class="fas fa-gamepad"></i> Gaming</span>
                <span class="category-chip"><i class="fas fa-graduation-cap"></i> Education</span>
                <span class="category-chip"><i class="fas fa-utensils"></i> Food</span>
                <span class="category-chip"><i class="fas fa-plane"></i> Travel</span>
                <span class="category-chip"><i class="fas fa-dumbbell"></i> Sports</span>
                <span class="category-chip"><i class="fas fa-laptop-code"></i> Tech</span>
                <span class="category-chip"><i class="fas fa-palette"></i> Art</span>
            </div>
        </div>
    </section>

    <!-- ===== VIDEO GRID (logged in) ===== -->
    <section class="video-grid-section" id="explore">
        <div class="container">
            <div class="section-header" style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.5rem;flex-wrap:wrap;gap:1rem;">
                <h2 style="font-size:1.6rem;font-weight:700;display:flex;align-items:center;gap:0.5rem;">
                    <i class="fas fa-fire" style="color:var(--primary);"></i> Featured Videos
                </h2>
                <span style="color:var(--gray-400);font-size:0.9rem;"><i class="fas fa-play-circle"></i> <?= $total_videos ?> videos available</span>
            </div>
            <div class="video-grid">
                <?php if (!empty($videos) && is_array($videos)): ?>
                    <?php foreach ($videos as $index => $video): ?>
                        <?php if (is_array($video)): ?>
                            <div class="video-card fade-in-up fade-in-up-d<?= ($index % 5) + 1 ?>" onclick="window.location.href='video.php?id=<?= $video['id'] ?? 0 ?>'">
                                <div class="video-thumbnail">
                                    <img src="<?= getThumbnailUrl($video['thumbnail_url'] ?? '') ?>" alt="<?= safeHtml($video['title'] ?? 'Video') ?>" loading="lazy" onerror="this.src='assets/images/placeholder.jpg'">
                                    <span class="video-duration"><i class="fas fa-clock"></i> <?= safeHtml($video['duration'] ?? '00:00') ?></span>
                                </div>
                                <div class="video-info">
                                    <h3 class="video-title"><?= safeHtml($video['title'] ?? 'Untitled') ?></h3>
                                    <p class="channel-name"><i class="fas fa-user-circle"></i> <?= safeHtml($video['channel_name'] ?? $video['username'] ?? 'Unknown') ?></p>
                                    <p class="video-stats"><i class="fas fa-eye"></i> <?= formatNumber($video['views'] ?? 0) ?> views <span class="dot">•</span> <i class="far fa-clock"></i> <?= time_ago($video['created_at'] ?? 'now') ?></p>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-state"><i class="fas fa-video-slash"></i><h3>No Videos Found</h3><p>Check back later for new content!</p></div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- ===== PAGINATION (logged in) ===== -->
    <?php if ($total_pages > 1): ?>
        <div class="container">
            <div class="pagination fade-in-up">
                <?php if ($page > 1): ?><a href="?page=<?= $page - 1 ?>"><i class="fas fa-chevron-left"></i> Previous</a><?php endif; ?>
                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <?php if ($i == $page): ?><span class="active"><?= $i ?></span><?php else: ?><a href="?page=<?= $i ?>"><?= $i ?></a><?php endif; ?>
                <?php endfor; ?>
                <?php if ($page < $total_pages): ?><a href="?page=<?= $page + 1 ?>">Next <i class="fas fa-chevron-right"></i></a><?php endif; ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- ===== CTA SECTION (logged in) ===== -->
    <section class="cta-section fade-in-up">
        <div class="container">
            <div class="cta-content">
                <h2>Ready to share your story?</h2>
                <p>Join thousands of creators who use RayTube to express themselves and build an audience.</p>
                <div class="btn-group">
                    <a href="upload.php" class="btn btn-white"><i class="fas fa-upload"></i> Start Uploading</a>
                    <a href="#explore" class="btn btn-outline-light"><i class="fas fa-play"></i> Browse Videos</a>
                </div>
            </div>
        </div>
    </section>

<?php else: ?>
    <!-- ===== RESTRICTED MESSAGE (guests) ===== -->
    <div class="container">
        <div class="restricted-message fade-in-up">
            <i class="fas fa-lock"></i>
            <h2>Access Restricted</h2>
            <p>Please log in or create an account to view the full content, explore videos, and enjoy all features.</p>
            <div class="btn-group">
                <a href="login.php" class="btn btn-primary"><i class="fas fa-sign-in-alt"></i> Login</a>
                <a href="register.php" class="btn btn-dark"><i class="fas fa-user-plus"></i> Register</a>
            </div>
        </div>
    </div>

    <!-- ===== CTA SECTION (guests) ===== -->
    <section class="cta-section fade-in-up">
        <div class="container">
            <div class="cta-content">
                <h2>Join the Community Today</h2>
                <p>Sign up now to start watching, sharing, and creating amazing content.</p>
                <div class="btn-group">
                    <a href="register.php" class="btn btn-white"><i class="fas fa-user-plus"></i> Get Started</a>
                    <a href="login.php" class="btn btn-outline-light"><i class="fas fa-sign-in-alt"></i> Login</a>
                </div>
            </div>
        </div>
    </section>
<?php endif; ?>

<!-- ===== NEWSLETTER (visible to all) ===== -->
<section class="section" style="padding-top:0;">
    <div class="container">
        <div class="newsletter fade-in-up">
            <h3><i class="fas fa-envelope" style="color:var(--primary);"></i> Stay Updated</h3>
            <p>Subscribe to our newsletter and get the latest videos and news directly in your inbox.</p>
            <form class="form-group" onsubmit="alert('Newsletter subscription successful!'); return false;">
                <input type="email" placeholder="Enter your email" required>
                <button type="submit" class="btn btn-primary"><i class="fas fa-paper-plane"></i> Subscribe</button>
            </form>
        </div>
    </div>
</section>

<!-- ===== FAQ (visible to all) ===== -->
<section class="section" style="padding-top:0;">
    <div class="container">
        <p class="section-label">FAQ</p>
        <h2 class="section-title">Frequently Asked Questions</h2>
        <p class="section-sub">Find quick answers to common questions about RayTube.</p>
        <div class="faq-list">
            <div class="faq-item">
                <button class="faq-question">What is RayTube? <i class="fas fa-chevron-down"></i></button>
                <div class="faq-answer">RayTube is a video sharing platform where creators can upload, share, and monetize their content, and viewers can discover amazing videos.</div>
            </div>
            <div class="faq-item">
                <button class="faq-question">Is it free to use? <i class="fas fa-chevron-down"></i></button>
                <div class="faq-answer">Yes, RayTube is completely free for both viewers and creators. We offer premium features for advanced analytics and customization.</div>
            </div>
            <div class="faq-item">
                <button class="faq-question">How do I upload a video? <i class="fas fa-chevron-down"></i></button>
                <div class="faq-answer">Simply click the "Upload" button in the navigation bar, select your video file, fill in the details, and publish. It's that easy!</div>
            </div>
            <div class="faq-item">
                <button class="faq-question">Can I monetize my content? <i class="fas fa-chevron-down"></i></button>
                <div class="faq-answer">Absolutely! Once you reach a certain threshold of views and subscribers, you can apply for our monetization program.</div>
            </div>
        </div>
    </div>
</section>

<!-- ===== FOOTER ===== -->
<footer class="footer">
    <div class="container">
        <div class="footer-grid">
            <div class="brand">
                <h3><i class="fas fa-play-circle"></i> RayTube</h3>
                <p>The next-generation video platform for creators and viewers alike.</p>
            </div>
            <div class="col">
                <h4>Explore</h4>
                <a href="#explore">Videos</a>
                <a href="#categories">Categories</a>
                <a href="#">Trending</a>
            </div>
            <div class="col">
                <h4>Creators</h4>
                <a href="upload.php">Upload</a>
                <a href="#">Creator Hub</a>
                <a href="#">Guidelines</a>
            </div>
            <div class="col">
                <h4>Company</h4>
                <a href="#">About</a>
                <a href="#">Blog</a>
                <a href="#">Contact</a>
            </div>
        </div>
        <div class="bottom">
            <span>&copy; <?= date('Y') ?> RayTube. All rights reserved.</span>
            <div class="socials">
                <a href="#"><i class="fab fa-twitter"></i></a>
                <a href="#"><i class="fab fa-youtube"></i></a>
                <a href="#"><i class="fab fa-github"></i></a>
                <a href="#"><i class="fab fa-discord"></i></a>
            </div>
        </div>
    </div>
</footer>

<!-- ===== SCRIPTS ===== -->
<script src="assets/js/main.js"></script>
<script>
    // Hamburger
    const hamburger = document.getElementById('hamburger');
    const navLinks = document.getElementById('navLinks');
    hamburger.addEventListener('click', () => navLinks.classList.toggle('open'));

    // Category chips (only if logged in)
    <?php if ($loggedIn): ?>
    document.querySelectorAll('.category-chip').forEach(chip => {
        chip.addEventListener('click', function() {
            document.querySelectorAll('.category-chip').forEach(c => c.classList.remove('active'));
            this.classList.add('active');
            console.log('Category selected:', this.textContent.trim());
        });
    });
    <?php endif; ?>

    // FAQ accordion
    document.querySelectorAll('.faq-question').forEach(btn => {
        btn.addEventListener('click', function() {
            const answer = this.nextElementSibling;
            const isOpen = answer.classList.contains('open');
            // Close others
            document.querySelectorAll('.faq-answer').forEach(a => a.classList.remove('open'));
            document.querySelectorAll('.faq-question').forEach(b => b.classList.remove('active'));
            if (!isOpen) {
                answer.classList.add('open');
                this.classList.add('active');
            }
        });
    });

    // Smooth scroll for anchor links
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function(e) {
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                e.preventDefault();
                target.scrollIntoView({ behavior: 'smooth', block: 'start' });
                navLinks.classList.remove('open');
            }
        });
    });

    // Intersection Observer for scroll animations
    const sections = document.querySelectorAll('.section-hidden');
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) entry.target.classList.add('section-visible');
        });
    }, { threshold: 0.1 });
    sections.forEach(s => observer.observe(s));

    console.log('🚀 RayTube Landing Page loaded!');
    <?php if ($loggedIn): ?>
        console.log('📹 ' + '<?= $total_videos ?>' + ' videos ready to watch.');
    <?php else: ?>
        console.log('🔒 Please login to access content.');
    <?php endif; ?>
</script>

</body>
</html>