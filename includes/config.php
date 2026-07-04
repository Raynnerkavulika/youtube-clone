<?php
session_start();

// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'video_platform');

// Site configuration - FIX THIS!
define('SITE_URL', 'http://localhost/raytube/'); // Changed from video-platform to raytube
define('UPLOAD_DIR', 'assets/uploads/videos/');
define('THUMBNAIL_DIR', 'assets/uploads/thumbnails/');
define('MAX_FILE_SIZE', 500 * 1024 * 1024); // 500MB

// Payment thresholds
define('VIEWS_THRESHOLD', 10000);
define('SUBSCRIBERS_THRESHOLD', 1000);
define('PAYOUT_RATE', 0.01);
define('MIN_PAYOUT', 50.00);
// Error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Timezone
date_default_timezone_set('UTC');

// Connect to database
try {
    $pdo = new PDO("mysql:host=".DB_HOST.";dbname=".DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}
?>