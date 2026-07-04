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

// Get categories for dropdown
$categories = getAllCategories();

// Initialize variables
$error = '';
$success = false;
$uploaded_video_id = 0;

// Helper function
if (!function_exists('safeHtml')) {
    function safeHtml($string) {
        return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
    }
}

// Handle video upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['video_file'])) {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $tags = trim($_POST['tags'] ?? '');
    $privacy = $_POST['privacy'] ?? 'public';
    $allow_comments = isset($_POST['allow_comments']) ? 1 : 0;
    $allow_rating = isset($_POST['allow_rating']) ? 1 : 0;
    $is_monetized = isset($_POST['is_monetized']) ? 1 : 0;
    
    // Validate
    $errors = [];
    
    if (empty($title)) {
        $errors[] = 'Please enter a video title';
    } elseif (strlen($title) < 3) {
        $errors[] = 'Title must be at least 3 characters';
    }
    
    if (empty($category)) {
        $errors[] = 'Please select a category';
    }
    
    if (empty($_FILES['video_file']['name'])) {
        $errors[] = 'Please select a video file to upload';
    } else {
        $file = $_FILES['video_file'];
        $allowed_types = ['video/mp4', 'video/webm', 'video/ogg', 'video/quicktime', 'video/x-msvideo', 'video/x-matroska'];
        $max_size = MAX_FILE_SIZE;
        
        if (!in_array($file['type'], $allowed_types)) {
            $errors[] = 'Invalid file type. Supported: MP4, WebM, OGG, MOV, AVI, MKV';
        }
        
        if ($file['size'] > $max_size) {
            $errors[] = 'File is too large. Maximum size is ' . ($max_size / 1024 / 1024) . 'MB';
        }
    }
    
    // Validate thumbnail if uploaded
    $thumbnail_filename = null;
    if (isset($_FILES['thumbnail']) && $_FILES['thumbnail']['error'] === 0) {
        $thumbnail = $_FILES['thumbnail'];
        $allowed_image_types = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
        
        if (!in_array($thumbnail['type'], $allowed_image_types)) {
            $errors[] = 'Invalid thumbnail format. Supported: JPG, PNG, WEBP, GIF';
       } elseif ($thumbnail['size'] > 10 * 1024 * 1024) {
    $errors[] = 'Thumbnail is too large. Maximum size is 10MB';
        } else {
            $thumbnail_ext = pathinfo($thumbnail['name'], PATHINFO_EXTENSION);
            $thumbnail_filename = 'thumb_' . uniqid() . '_' . time() . '.' . $thumbnail_ext;
        }
    }
    
    if (empty($errors)) {
        $result = uploadVideo($_FILES['video_file'], $user_id, $title, $description, $category, $tags);
        
        if ($result['success'] ?? false) {
            $uploaded_video_id = $result['video_id'];
            $video_filename = $result['filename'];
            
            // Upload thumbnail if provided
            if ($thumbnail_filename) {
                $thumb_upload_path = THUMBNAIL_DIR . $thumbnail_filename;
                if (!file_exists(THUMBNAIL_DIR)) {
                    mkdir(THUMBNAIL_DIR, 0777, true);
                }
                
                if (move_uploaded_file($_FILES['thumbnail']['tmp_name'], $thumb_upload_path)) {
                    // Update video with thumbnail
                    $stmt = $pdo->prepare("UPDATE videos SET thumbnail_url = ? WHERE id = ?");
                    $stmt->execute([$thumbnail_filename, $uploaded_video_id]);
                }
            } else {
                // Generate thumbnail from video (requires FFmpeg)
                $video_path = UPLOAD_DIR . $video_filename;
                $thumb_filename = 'thumb_' . $uploaded_video_id . '_' . time() . '.jpg';
                $thumb_path = THUMBNAIL_DIR . $thumb_filename;
                
                if (generateVideoThumbnail($video_path, $thumb_path)) {
                    $stmt = $pdo->prepare("UPDATE videos SET thumbnail_url = ? WHERE id = ?");
                    $stmt->execute([$thumb_filename, $uploaded_video_id]);
                }
            }
            
            // Update privacy and comment settings
            $stmt = $pdo->prepare("
                UPDATE videos 
                SET privacy = ?, allow_comments = ?, allow_rating = ?, is_monetized = ?
                WHERE id = ?
            ");
            $stmt->execute([$privacy, $allow_comments, $allow_rating, $is_monetized, $uploaded_video_id]);
            
            // Add tags to video
            if (!empty($tags)) {
                addTagsToVideo($uploaded_video_id, $tags);
            }
            
            $success = true;
        } else {
            $error = $result['error'] ?? 'Upload failed. Please try again.';
        }
    } else {
        $error = implode('<br>', $errors);
    }
}

// Function to generate thumbnail from video using FFmpeg
function generateVideoThumbnail($video_path, $thumb_path) {
    if (!file_exists($video_path)) {
        return false;
    }
    
    // Check if FFmpeg is available
    $ffmpeg_path = 'ffmpeg'; // or full path to ffmpeg
    
    if (function_exists('exec')) {
        // Generate thumbnail at 10 seconds mark
        $command = $ffmpeg_path . ' -ss 00:00:10 -i ' . escapeshellarg($video_path) . 
                   ' -vf "scale=1280:720" -vframes 1 -f image2 ' . escapeshellarg($thumb_path) . ' 2>&1';
        exec($command, $output, $return_code);
        
        if ($return_code === 0 && file_exists($thumb_path)) {
            return true;
        }
    }
    
    return false;
}

// Check if user is eligible for monetization
$is_eligible = checkEligibility($user_id);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload Video - RayTube</title>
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

        .upload-container {
            max-width: 1000px;
            margin: 0 auto;
            padding: 2rem;
        }

        .upload-header {
            margin-bottom: 2.5rem;
            text-align: center;
        }

        .upload-header .header-icon {
            display: inline-block;
            background: var(--primary-gradient);
            padding: 1rem 1.2rem;
            border-radius: 16px;
            margin-bottom: 1rem;
            box-shadow: 0 10px 30px rgba(0, 184, 148, 0.3);
        }

        .upload-header .header-icon i {
            font-size: 2.5rem;
            color: #FFFFFF;
        }

        .upload-header h1 {
            font-size: 2.2rem;
            font-weight: 800;
            color: #0A0A0A;
            letter-spacing: -0.5px;
        }

        .upload-header h1 .highlight {
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .upload-header p {
            color: #606060;
            font-size: 1rem;
        }

        .upload-card {
            background: #FFFFFF;
            border-radius: 24px;
            border: 1px solid #E5E5E5;
            padding: 2.5rem;
            box-shadow: 0 10px 40px rgba(0,0,0,0.06);
            animation: slideUp 0.6s ease-out;
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Upload Area */
        .upload-area {
            border: 3px dashed #D1D5DB;
            border-radius: 16px;
            padding: 3rem 2rem;
            text-align: center;
            cursor: pointer;
            transition: all 0.4s ease;
            background: #FAFBFC;
            position: relative;
        }

        .upload-area:hover {
            border-color: var(--primary);
            background: #F0FFF4;
            transform: translateY(-2px);
        }

        .upload-area.dragover {
            border-color: var(--primary);
            background: #E6F9F1;
            transform: scale(1.01);
        }

        .upload-area .upload-icon-wrapper {
            display: inline-block;
            background: var(--primary-gradient);
            padding: 1.2rem;
            border-radius: 50%;
            margin-bottom: 1rem;
            box-shadow: 0 10px 30px rgba(0, 184, 148, 0.2);
        }

        .upload-area .upload-icon-wrapper i {
            font-size: 3rem;
            color: #FFFFFF;
        }

        .upload-area h3 {
            color: #0A0A0A;
            font-size: 1.3rem;
            margin-bottom: 0.5rem;
            font-weight: 600;
        }

        .upload-area p {
            color: #888888;
            font-size: 0.95rem;
        }

        .upload-area .file-types {
            color: #AAAAAA;
            font-size: 0.85rem;
            margin-top: 0.5rem;
        }

        .upload-area .file-types i {
            margin: 0 0.2rem;
        }

        .upload-area .max-size {
            color: #AAAAAA;
            font-size: 0.85rem;
            margin-top: 0.2rem;
        }

        .upload-area input[type="file"] {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            opacity: 0;
            cursor: pointer;
        }

        /* File Preview */
        .file-preview {
            display: none;
            margin-top: 1.5rem;
            padding: 1.5rem;
            background: #F8F9FA;
            border-radius: 16px;
            border: 1px solid #E5E5E5;
            animation: fadeIn 0.4s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .file-preview .preview-header {
            display: flex;
            align-items: center;
            gap: 1.2rem;
            flex-wrap: wrap;
        }

        .file-preview .preview-header .file-icon-wrapper {
            background: var(--primary-gradient);
            padding: 0.8rem 1rem;
            border-radius: 12px;
        }

        .file-preview .preview-header .file-icon-wrapper i {
            font-size: 2rem;
            color: #FFFFFF;
        }

        .file-preview .preview-header .file-info {
            flex: 1;
            min-width: 150px;
        }

        .file-preview .preview-header .file-info .file-name {
            font-weight: 600;
            color: #0A0A0A;
            font-size: 1rem;
        }

        .file-preview .preview-header .file-info .file-size {
            color: #888888;
            font-size: 0.85rem;
        }

        .file-preview .preview-header .remove-file {
            padding: 0.6rem 1.2rem;
            background: #FFEBEE;
            color: #DC3545;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .file-preview .preview-header .remove-file:hover {
            background: #FFCDD2;
            transform: scale(1.02);
        }

        /* Thumbnail Upload */
        .thumbnail-upload-area {
            border: 2px dashed #D1D5DB;
            border-radius: 12px;
            padding: 2rem;
            text-align: center;
            cursor: pointer;
            transition: all 0.4s ease;
            background: #FAFBFC;
            position: relative;
            min-height: 200px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }

        .thumbnail-upload-area:hover {
            border-color: var(--primary);
            background: #F0FFF4;
        }

        .thumbnail-upload-area.dragover {
            border-color: var(--primary);
            background: #E6F9F1;
        }

        .thumbnail-upload-area .thumb-icon {
            font-size: 3rem;
            color: #AAAAAA;
            margin-bottom: 0.5rem;
        }

        .thumbnail-upload-area p {
            color: #888888;
            font-size: 0.9rem;
        }

        .thumbnail-upload-area .thumb-preview {
            display: none;
            max-width: 100%;
            max-height: 300px;
            border-radius: 8px;
            margin-top: 0.5rem;
        }

        .thumbnail-upload-area input[type="file"] {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            opacity: 0;
            cursor: pointer;
        }

        .thumbnail-upload-area .remove-thumb {
            position: absolute;
            top: 10px;
            right: 10px;
            padding: 0.3rem 0.6rem;
            background: #FFEBEE;
            color: #DC3545;
            border: none;
            border-radius: 50%;
            cursor: pointer;
            font-size: 1rem;
            transition: all 0.3s ease;
            display: none;
        }

        .thumbnail-upload-area .remove-thumb:hover {
            background: #FFCDD2;
        }

        /* Progress Bar */
        .upload-progress {
            display: none;
            margin-top: 1.5rem;
            padding: 1rem;
            background: #F8F9FA;
            border-radius: 12px;
            border: 1px solid #E5E5E5;
        }

        .upload-progress .progress-bar {
            height: 8px;
            background: #E5E5E5;
            border-radius: 4px;
            overflow: hidden;
        }

        .upload-progress .progress-bar .progress-fill {
            height: 100%;
            background: var(--primary-gradient);
            border-radius: 4px;
            transition: width 0.3s ease;
            width: 0%;
        }

        .upload-progress .progress-info {
            display: flex;
            justify-content: space-between;
            margin-top: 0.6rem;
            font-size: 0.9rem;
            color: #606060;
        }

        .upload-progress .progress-info .progress-percentage {
            font-weight: 600;
            color: var(--primary);
        }

        /* Form Styles */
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
            min-height: 120px;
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

        /* Toggle Switches */
        .toggle-group {
            display: flex;
            gap: 2rem;
            flex-wrap: wrap;
        }

        .toggle-switch {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 0.5rem;
            border-radius: 12px;
            transition: background 0.3s ease;
        }

        .toggle-switch:hover {
            background: #F8F9FA;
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
            font-size: 0.8rem;
        }

        /* Tag Input */
        .tag-input-container {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            padding: 0.5rem;
            border: 2px solid #E5E5E5;
            border-radius: 12px;
            background: #FAFBFC;
            transition: all 0.3s ease;
            min-height: 50px;
        }

        .tag-input-container:focus-within {
            border-color: var(--primary);
            background: #FFFFFF;
            box-shadow: 0 0 0 4px rgba(0, 184, 148, 0.1);
        }

        .tag-input-container .tag {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            padding: 0.3rem 0.8rem 0.3rem 1rem;
            background: #E6F9F1;
            color: var(--primary-dark);
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 500;
            animation: fadeIn 0.3s ease;
        }

        .tag-input-container .tag .remove-tag {
            cursor: pointer;
            font-weight: 700;
            opacity: 0.6;
            transition: opacity 0.3s ease;
            background: none;
            border: none;
            color: var(--primary-dark);
            font-size: 1rem;
        }

        .tag-input-container .tag .remove-tag:hover {
            opacity: 1;
        }

        .tag-input-container input {
            flex: 1;
            border: none;
            background: transparent;
            padding: 0.3rem;
            font-size: 0.95rem;
            outline: none;
            color: #0A0A0A;
            min-width: 120px;
        }

        .tag-input-container input::placeholder {
            color: #AAAAAA;
        }

        /* Submit Button */
        .btn-upload {
            width: 100%;
            padding: 1.1rem;
            background: var(--primary-gradient);
            color: #FFFFFF;
            border: none;
            border-radius: 12px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.8rem;
            position: relative;
            overflow: hidden;
        }

        .btn-upload i {
            font-size: 1.2rem;
        }

        .btn-upload::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.15), transparent);
            transition: left 0.6s ease;
        }

        .btn-upload:hover::before {
            left: 100%;
        }

        .btn-upload:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 30px rgba(0, 184, 148, 0.3);
        }

        .btn-upload:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }

        .btn-upload .spinner {
            display: none;
            width: 22px;
            height: 22px;
            border: 3px solid rgba(255,255,255,0.3);
            border-radius: 50%;
            border-top-color: #FFFFFF;
            animation: spin 0.8s ease-in-out infinite;
        }

        .btn-upload.loading .spinner {
            display: inline-block;
        }

        .btn-upload.loading .btn-text {
            display: none;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        /* Success Message */
        .success-message {
            text-align: center;
            padding: 3rem 2rem;
        }

        .success-message .success-icon-wrapper {
            display: inline-block;
            background: #E8F5E9;
            padding: 1.5rem;
            border-radius: 50%;
            margin-bottom: 1.5rem;
            animation: bounceIn 0.6s ease-out;
        }

        @keyframes bounceIn {
            0% { transform: scale(0) rotate(-10deg); opacity: 0; }
            50% { transform: scale(1.2) rotate(5deg); }
            100% { transform: scale(1) rotate(0); opacity: 1; }
        }

        .success-message .success-icon-wrapper i {
            font-size: 3rem;
            color: #2E7D32;
        }

        .success-message h2 {
            color: #2E7D32;
            margin-bottom: 0.5rem;
            font-weight: 700;
        }

        .success-message p {
            color: #606060;
        }

        .success-actions {
            display: flex;
            gap: 1rem;
            justify-content: center;
            margin-top: 1.5rem;
            flex-wrap: wrap;
        }

        .success-actions a {
            padding: 0.8rem 2rem;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .success-actions .btn-view {
            background: var(--primary-gradient);
            color: #FFFFFF;
        }

        .success-actions .btn-view:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(0, 184, 148, 0.3);
        }

        .success-actions .btn-channel {
            background: #0A0A0A;
            color: #FFFFFF;
        }

        .success-actions .btn-channel:hover {
            background: #1A1A1A;
            transform: translateY(-2px);
        }

        .success-actions .btn-upload-more {
            background: #F1F1F1;
            color: #0A0A0A;
        }

        .success-actions .btn-upload-more:hover {
            background: #E5E5E5;
            transform: translateY(-2px);
        }

        /* Alerts */
        .alert {
            padding: 1rem 1.2rem;
            border-radius: 12px;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: flex-start;
            gap: 0.8rem;
        }

        .alert-danger {
            background: #FFEBEE;
            color: #C62828;
            border: 1px solid #FFCDD2;
        }

        .alert .alert-icon {
            font-size: 1.5rem;
            flex-shrink: 0;
            margin-top: 0.1rem;
        }

        .alert .alert-text {
            flex: 1;
        }

        .alert .alert-text strong {
            display: block;
            margin-bottom: 0.2rem;
        }

        /* Upload Tips */
        .upload-tips {
            margin-top: 2.5rem;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.2rem;
        }

        .tip-card {
            background: #FFFFFF;
            border-radius: 16px;
            padding: 1.5rem;
            border: 1px solid #E5E5E5;
            transition: all 0.3s ease;
            text-align: center;
        }

        .tip-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
            border-color: var(--primary);
        }

        .tip-card .tip-icon {
            display: inline-block;
            background: #E6F9F1;
            padding: 0.8rem;
            border-radius: 50%;
            margin-bottom: 0.8rem;
        }

        .tip-card .tip-icon i {
            font-size: 1.8rem;
            color: var(--primary);
        }

        .tip-card h4 {
            color: #0A0A0A;
            margin-bottom: 0.3rem;
            font-weight: 600;
        }

        .tip-card p {
            color: #888888;
            font-size: 0.9rem;
            margin: 0;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .upload-container {
                padding: 1rem;
            }

            .upload-card {
                padding: 1.5rem;
            }

            .upload-area {
                padding: 2rem 1rem;
            }

            .upload-area .upload-icon-wrapper i {
                font-size: 2.5rem;
            }

            .form-row {
                grid-template-columns: 1fr;
            }

            .toggle-group {
                flex-direction: column;
                gap: 1rem;
            }

            .success-actions {
                flex-direction: column;
                align-items: stretch;
            }

            .success-actions a {
                justify-content: center;
            }

            .upload-header h1 {
                font-size: 1.8rem;
            }

            .upload-tips {
                grid-template-columns: 1fr;
            }

            .thumbnail-upload-area {
                min-height: 150px;
                padding: 1rem;
            }
        }

        @media (max-width: 480px) {
            .upload-header h1 {
                font-size: 1.5rem;
            }

            .upload-area h3 {
                font-size: 1rem;
            }

            .file-preview .preview-header {
                flex-direction: column;
                text-align: center;
            }

            .file-preview .preview-header .remove-file {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <?php include 'includes/navbar.php'; ?>

    <div class="upload-container">
        <!-- Header -->
        <div class="upload-header">
            <div class="header-icon">
                <i class="fas fa-upload"></i>
            </div>
            <h1>Upload <span class="highlight">Video</span></h1>
            <p>Share your content with the RayTube community</p>
        </div>

        <?php if ($success && $uploaded_video_id > 0): ?>
            <!-- Success Message -->
            <div class="upload-card">
                <div class="success-message">
                    <div class="success-icon-wrapper">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <h2>Video Uploaded Successfully!</h2>
                    <p>Your video is now live and ready to be watched by the world.</p>
                    <div class="success-actions">
                        <a href="video.php?id=<?= $uploaded_video_id ?>" class="btn-view">
                            <i class="fas fa-eye"></i> View Video
                        </a>
                        <a href="channel.php?id=<?= $user_id ?>" class="btn-channel">
                            <i class="fas fa-tv"></i> Go to Channel
                        </a>
                        <a href="upload.php" class="btn-upload-more">
                            <i class="fas fa-plus-circle"></i> Upload Another
                        </a>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <!-- Upload Form -->
            <div class="upload-card">
                <?php if ($error): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-circle alert-icon"></i>
                        <div class="alert-text">
                            <strong>Upload Failed</strong>
                            <?= $error ?>
                        </div>
                    </div>
                <?php endif; ?>

                <form id="uploadForm" method="POST" enctype="multipart/form-data">
                    <!-- Video File Upload -->
                    <div class="form-group">
                        <label>
                            <i class="fas fa-video"></i> Video File <span class="required">*</span>
                        </label>
                        <div class="upload-area" id="uploadArea">
                            <div class="upload-icon-wrapper">
                                <i class="fas fa-cloud-upload-alt"></i>
                            </div>
                            <h3>Click or drag to upload</h3>
                            <p>Choose a video file to share with the community</p>
                            <div class="file-types">
                                <i class="fas fa-file-video"></i> MP4, WebM, OGG, MOV, AVI, MKV
                            </div>
                            <div class="max-size">
                                <i class="fas fa-weight-hanging"></i> Max size: <?= MAX_FILE_SIZE / 1024 / 1024 ?>MB
                            </div>
                            <input type="file" name="video_file" id="videoFile" accept="video/*" required>
                        </div>
                    </div>

                    <!-- File Preview -->
                    <div class="file-preview" id="filePreview">
                        <div class="preview-header">
                            <div class="file-icon-wrapper">
                                <i class="fas fa-file-video"></i>
                            </div>
                            <div class="file-info">
                                <div class="file-name" id="fileName">video.mp4</div>
                                <div class="file-size" id="fileSize">0 MB</div>
                            </div>
                            <button type="button" class="remove-file" onclick="removeFile()">
                                <i class="fas fa-times"></i> Remove
                            </button>
                        </div>
                    </div>

                    <!-- Thumbnail Upload -->
                    <div class="form-group">
                        <label>
                            <i class="fas fa-image"></i> Thumbnail <span class="required">*</span>
                        </label>
                        <p style="color: #888888; font-size: 0.85rem; margin-bottom: 0.5rem;">
                            <i class="fas fa-info-circle"></i> Upload a custom thumbnail or we'll generate one automatically.
                        </p>
                        <div class="thumbnail-upload-area" id="thumbnailArea">
                            <i class="fas fa-image thumb-icon"></i>
                            <p>Click or drag to upload a thumbnail</p>
                            <p style="color: #AAAAAA; font-size: 0.8rem;">Recommended: 1280x720 pixels, JPG, PNG, WEBP</p>
                            <img class="thumb-preview" id="thumbPreview" alt="Thumbnail Preview">
                            <button type="button" class="remove-thumb" id="removeThumb" onclick="removeThumbnail()">
                                <i class="fas fa-times"></i>
                            </button>
                            <input type="file" name="thumbnail" id="thumbnailFile" accept="image/*">
                        </div>
                    </div>

                    <!-- Upload Progress -->
                    <div class="upload-progress" id="uploadProgress">
                        <div class="progress-bar">
                            <div class="progress-fill" id="progressFill"></div>
                        </div>
                        <div class="progress-info">
                            <span><i class="fas fa-spinner fa-spin"></i> Uploading...</span>
                            <span class="progress-percentage" id="progressPercentage">0%</span>
                        </div>
                    </div>

                    <!-- Title -->
                    <div class="form-group">
                        <label for="title">
                            <i class="fas fa-heading"></i> Title <span class="required">*</span>
                        </label>
                        <div class="input-wrapper">
                            <i class="fas fa-pencil-alt input-icon"></i>
                            <input type="text" id="title" name="title" 
                                   placeholder="Enter a catchy title for your video"
                                   required>
                        </div>
                        <div class="help-text">
                            <i class="fas fa-lightbulb"></i> A good title helps people find your video. Be descriptive and engaging!
                        </div>
                    </div>

                    <!-- Description -->
                    <div class="form-group">
                        <label for="description">
                            <i class="fas fa-align-left"></i> Description
                        </label>
                        <textarea id="description" name="description" 
                                  placeholder="Describe your video in detail. What will viewers learn or enjoy?"></textarea>
                        <div class="help-text">
                            <i class="fas fa-info-circle"></i> A detailed description helps viewers understand your content and improves searchability.
                        </div>
                    </div>

                    <!-- Category & Privacy -->
                    <div class="form-row">
                        <div class="form-group">
                            <label for="category">
                                <i class="fas fa-folder-open"></i> Category <span class="required">*</span>
                            </label>
                            <div class="input-wrapper">
                                <i class="fas fa-tag input-icon"></i>
                                <select id="category" name="category" required>
                                    <option value="">Select a category</option>
                                    <?php foreach ($categories as $category): ?>
                                        <option value="<?= safeHtml($category['name']) ?>">
                                            <?= safeHtml($category['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="privacy">
                                <i class="fas fa-lock"></i> Privacy
                            </label>
                            <div class="input-wrapper">
                                <i class="fas fa-globe input-icon"></i>
                                <select id="privacy" name="privacy">
                                    <option value="public"><i class="fas fa-globe"></i> Public - Everyone can see</option>
                                    <option value="unlisted"><i class="fas fa-link"></i> Unlisted - Only people with link</option>
                                    <option value="private"><i class="fas fa-lock"></i> Private - Only you can see</option>
                                </select>
                            </div>
                            <div class="help-text">
                                <i class="fas fa-info-circle"></i> Choose who can view your video.
                            </div>
                        </div>
                    </div>

                    <!-- Tags -->
                    <div class="form-group">
                        <label for="tags">
                            <i class="fas fa-tags"></i> Tags
                        </label>
                        <div class="tag-input-container" id="tagContainer">
                            <div id="tagList"></div>
                            <input type="text" id="tagInput" placeholder="Add tags (press Enter or comma to add)" 
                                   autocomplete="off">
                        </div>
                        <input type="hidden" name="tags" id="tagsHidden">
                        <div class="help-text">
                            <i class="fas fa-lightbulb"></i> Add relevant tags to help people discover your video. Press Enter or comma to add a tag.
                        </div>
                    </div>

                    <!-- Toggle Options -->
                    <div class="form-group">
                        <label><i class="fas fa-cog"></i> Video Settings</label>
                        <div class="toggle-group">
                            <div class="toggle-switch">
                                <input type="checkbox" id="allow_comments" name="allow_comments" checked>
                                <label for="allow_comments" class="toggle-track">
                                    <span class="toggle-thumb"></span>
                                </label>
                                <div>
                                    <div class="toggle-label"><i class="fas fa-comment"></i> Allow Comments</div>
                                    <div class="toggle-description">Let viewers comment on your video</div>
                                </div>
                            </div>
                            <div class="toggle-switch">
                                <input type="checkbox" id="allow_rating" name="allow_rating" checked>
                                <label for="allow_rating" class="toggle-track">
                                    <span class="toggle-thumb"></span>
                                </label>
                                <div>
                                    <div class="toggle-label"><i class="fas fa-thumbs-up"></i> Allow Rating</div>
                                    <div class="toggle-description">Let viewers like/dislike your video</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Monetization (if eligible) -->
                    <?php if ($is_eligible): ?>
                    <div class="form-group">
                        <div class="toggle-switch">
                            <input type="checkbox" id="is_monetized" name="is_monetized">
                            <label for="is_monetized" class="toggle-track">
                                <span class="toggle-thumb"></span>
                            </label>
                            <div>
                                <div class="toggle-label"><i class="fas fa-dollar-sign"></i> Monetize this video</div>
                                <div class="toggle-description">Earn money from ads on this video</div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Submit Button -->
                    <button type="submit" class="btn-upload" id="uploadBtn">
                        <span class="spinner"></span>
                        <span class="btn-text"><i class="fas fa-upload"></i> Upload Video</span>
                    </button>

                    <div style="margin-top: 1.2rem; text-align: center; color: #888888; font-size: 0.85rem;">
                        <i class="fas fa-info-circle"></i> By uploading, you agree to our 
                        <a href="#" style="color: var(--primary); text-decoration: none; font-weight: 500;">Terms of Service</a> and 
                        <a href="#" style="color: var(--primary); text-decoration: none; font-weight: 500;">Community Guidelines</a>
                    </div>
                </form>
            </div>

            <!-- Upload Tips -->
            <div class="upload-tips">
                <div class="tip-card">
                    <div class="tip-icon">
                        <i class="fas fa-bullseye"></i>
                    </div>
                    <h4>Be Engaging</h4>
                    <p>Hook viewers in the first few seconds</p>
                </div>
                <div class="tip-card">
                    <div class="tip-icon">
                        <i class="fas fa-camera"></i>
                    </div>
                    <h4>Quality Matters</h4>
                    <p>Use good lighting and clear audio</p>
                </div>
                <div class="tip-card">
                    <div class="tip-icon">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <h4>Optimize Title</h4>
                    <p>Use keywords viewers search for</p>
                </div>
                <div class="tip-card">
                    <div class="tip-icon">
                        <i class="fas fa-comments"></i>
                    </div>
                    <h4>Engage with Comments</h4>
                    <p>Reply to build community</p>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <script>
        // File upload handling
        const uploadArea = document.getElementById('uploadArea');
        const fileInput = document.getElementById('videoFile');
        const filePreview = document.getElementById('filePreview');
        const fileName = document.getElementById('fileName');
        const fileSize = document.getElementById('fileSize');
        const progressFill = document.getElementById('progressFill');
        const progressPercentage = document.getElementById('progressPercentage');
        const uploadProgress = document.getElementById('uploadProgress');
        const uploadBtn = document.getElementById('uploadBtn');

        // Thumbnail handling
        const thumbnailArea = document.getElementById('thumbnailArea');
        const thumbnailFile = document.getElementById('thumbnailFile');
        const thumbPreview = document.getElementById('thumbPreview');
        const removeThumb = document.getElementById('removeThumb');

        // Drag and drop for video
        uploadArea.addEventListener('dragover', (e) => {
            e.preventDefault();
            uploadArea.classList.add('dragover');
        });

        uploadArea.addEventListener('dragleave', () => {
            uploadArea.classList.remove('dragover');
        });

        uploadArea.addEventListener('drop', (e) => {
            e.preventDefault();
            uploadArea.classList.remove('dragover');
            const files = e.dataTransfer.files;
            if (files.length > 0) {
                fileInput.files = files;
                handleFileSelect(files[0]);
            }
        });

        // Drag and drop for thumbnail
        thumbnailArea.addEventListener('dragover', (e) => {
            e.preventDefault();
            thumbnailArea.classList.add('dragover');
        });

        thumbnailArea.addEventListener('dragleave', () => {
            thumbnailArea.classList.remove('dragover');
        });

        thumbnailArea.addEventListener('drop', (e) => {
            e.preventDefault();
            thumbnailArea.classList.remove('dragover');
            const files = e.dataTransfer.files;
            if (files.length > 0 && files[0].type.startsWith('image/')) {
                thumbnailFile.files = files;
                handleThumbnailSelect(files[0]);
            }
        });

        // Video file selection
        fileInput.addEventListener('change', function() {
            if (this.files.length > 0) {
                handleFileSelect(this.files[0]);
            }
        });

        // Thumbnail file selection
        thumbnailFile.addEventListener('change', function() {
            if (this.files.length > 0) {
                handleThumbnailSelect(this.files[0]);
            }
        });

        function handleFileSelect(file) {
            const allowedTypes = ['video/mp4', 'video/webm', 'video/ogg', 'video/quicktime', 'video/x-msvideo', 'video/x-matroska'];
            if (!allowedTypes.includes(file.type)) {
                alert('Invalid file type. Please upload a video file.');
                fileInput.value = '';
                return;
            }

            const maxSize = <?= MAX_FILE_SIZE ?>;
            if (file.size > maxSize) {
                alert('File is too large. Maximum size is ' + (maxSize / 1024 / 1024) + 'MB');
                fileInput.value = '';
                return;
            }

            fileName.textContent = file.name;
            fileSize.textContent = (file.size / 1024 / 1024).toFixed(2) + ' MB';
            filePreview.style.display = 'block';
            uploadArea.style.display = 'none';
        }

        function handleThumbnailSelect(file) {
            if (!file.type.startsWith('image/')) {
                alert('Please select an image file for the thumbnail.');
                thumbnailFile.value = '';
                return;
            }

            if (file.size > 2 * 1024 * 1024) {
                alert('Thumbnail is too large. Maximum size is 2MB.');
                thumbnailFile.value = '';
                return;
            }

            const reader = new FileReader();
            reader.onload = function(e) {
                thumbPreview.src = e.target.result;
                thumbPreview.style.display = 'block';
                removeThumb.style.display = 'block';
                thumbnailArea.querySelector('.thumb-icon').style.display = 'none';
                thumbnailArea.querySelector('p').style.display = 'none';
            };
            reader.readAsDataURL(file);
        }

        function removeThumbnail() {
            thumbnailFile.value = '';
            thumbPreview.style.display = 'none';
            thumbPreview.src = '';
            removeThumb.style.display = 'none';
            thumbnailArea.querySelector('.thumb-icon').style.display = 'block';
            thumbnailArea.querySelector('p').style.display = 'block';
        }

        function removeFile() {
            fileInput.value = '';
            filePreview.style.display = 'none';
            uploadArea.style.display = 'block';
            uploadProgress.style.display = 'none';
            progressFill.style.width = '0%';
            progressPercentage.textContent = '0%';
        }

        // Tags functionality
        const tagInput = document.getElementById('tagInput');
        const tagList = document.getElementById('tagList');
        const tagsHidden = document.getElementById('tagsHidden');
        let tags = [];

        tagInput.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' || e.key === ',') {
                e.preventDefault();
                const tag = this.value.trim();
                if (tag && !tags.includes(tag) && tags.length < 10) {
                    addTag(tag);
                    this.value = '';
                }
            }
        });

        tagInput.addEventListener('blur', function() {
            const tag = this.value.trim();
            if (tag && !tags.includes(tag) && tags.length < 10) {
                addTag(tag);
                this.value = '';
            }
        });

        function addTag(tag) {
            tags.push(tag);
            updateTags();
        }

        function removeTag(tag) {
            tags = tags.filter(t => t !== tag);
            updateTags();
        }

        function updateTags() {
            tagList.innerHTML = '';
            tags.forEach(tag => {
                const tagEl = document.createElement('span');
                tagEl.className = 'tag';
                tagEl.innerHTML = `${tag} <button class="remove-tag" onclick="removeTag('${tag}')">×</button>`;
                tagList.appendChild(tagEl);
            });
            tagsHidden.value = tags.join(',');
        }

        // Form submission
        document.getElementById('uploadForm').addEventListener('submit', function(e) {
            const title = document.getElementById('title').value.trim();
            const category = document.getElementById('category').value;
            const file = fileInput.files[0];

            if (!file) {
                e.preventDefault();
                alert('Please select a video file to upload.');
                return;
            }

            if (!title) {
                e.preventDefault();
                alert('Please enter a title for your video.');
                document.getElementById('title').focus();
                return;
            }

            if (!category) {
                e.preventDefault();
                alert('Please select a category for your video.');
                document.getElementById('category').focus();
                return;
            }

            uploadProgress.style.display = 'block';
            uploadBtn.classList.add('loading');
            uploadBtn.disabled = true;

            let progress = 0;
            const interval = setInterval(() => {
                progress += Math.random() * 8;
                if (progress > 95) {
                    progress = 95;
                    clearInterval(interval);
                }
                updateProgress(progress);
            }, 300);
        });

        function updateProgress(percent) {
            const rounded = Math.round(percent);
            progressFill.style.width = rounded + '%';
            progressPercentage.textContent = rounded + '%';
        }

        // Character counter for title
        document.getElementById('title').addEventListener('input', function() {
            const maxLength = 100;
            const current = this.value.length;
            const remaining = maxLength - current;
            const helpText = this.parentElement.parentElement.querySelector('.help-text');
            
            if (remaining < 10 && remaining >= 0) {
                helpText.style.color = '#DC3545';
                helpText.innerHTML = `<i class="fas fa-exclamation-circle"></i> ${remaining} characters remaining. Keep it concise!`;
            } else if (current > 0) {
                helpText.style.color = '#888888';
                helpText.innerHTML = `<i class="fas fa-info-circle"></i> ${remaining} characters remaining. A good title helps people find your video.`;
            } else {
                helpText.style.color = '#888888';
                helpText.innerHTML = `<i class="fas fa-lightbulb"></i> A good title helps people find your video. Be descriptive and engaging!`;
            }
        });

        // Description character counter
        document.getElementById('description').addEventListener('input', function() {
            const maxLength = 5000;
            const current = this.value.length;
            const remaining = maxLength - current;
            const helpText = this.parentElement.querySelector('.help-text');
            
            if (remaining < 100) {
                helpText.style.color = '#DC3545';
                helpText.innerHTML = `<i class="fas fa-exclamation-circle"></i> ${remaining} characters remaining. Consider making it more concise.`;
            } else {
                helpText.style.color = '#888888';
                helpText.innerHTML = `<i class="fas fa-info-circle"></i> A detailed description helps viewers understand your content and improves searchability. (${remaining} characters left)`;
            }
        });

        // Keyboard shortcut: Ctrl+Enter to submit
        document.addEventListener('keydown', function(e) {
            if ((e.key === 'Enter' && (e.ctrlKey || e.metaKey)) || (e.key === 's' && (e.ctrlKey || e.metaKey))) {
                const form = document.getElementById('uploadForm');
                if (form && document.activeElement && document.activeElement.closest('form') === form) {
                    e.preventDefault();
                    form.dispatchEvent(new Event('submit'));
                }
            }
        });

        console.log('🎬 Upload page loaded successfully!');
        console.log('💡 Tips for a successful upload:');
        console.log('📝 Write a compelling title (max 100 characters)');
        console.log('🖼️ Upload a high-quality thumbnail (1280x720)');
        console.log('🏷️ Add relevant tags (max 10)');
        console.log('💬 Enable comments to engage with viewers');
        console.log('⌨️ Use Ctrl+Enter or Ctrl+S to submit quickly');
    </script>

    <?php include 'includes/footer.php'; ?>
</body>
</html>