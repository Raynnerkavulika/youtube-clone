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
$video_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($video_id <= 0) {
    header('Location: dashboard.php');
    exit;
}

// Get video data
$video = getVideoById($video_id);

if (!$video) {
    header('Location: dashboard.php');
    exit;
}

// Check if user owns this video
if ($video['user_id'] != $user_id) {
    header('Location: dashboard.php');
    exit;
}

// Get categories
$categories = getAllCategories();

// Initialize variables
$success_message = '';
$error_message = '';
$active_tab = isset($_GET['tab']) ? $_GET['tab'] : 'details';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    // Update video details
    if ($action === 'update_details') {
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $category = trim($_POST['category'] ?? '');
        $tags = trim($_POST['tags'] ?? '');
        $privacy = $_POST['privacy'] ?? 'public';
        $allow_comments = isset($_POST['allow_comments']) ? 1 : 0;
        $allow_rating = isset($_POST['allow_rating']) ? 1 : 0;
        
        // Validate
        if (empty($title)) {
            $error_message = 'Please enter a video title';
        } elseif (strlen($title) < 3) {
            $error_message = 'Title must be at least 3 characters';
        } elseif (empty($category)) {
            $error_message = 'Please select a category';
        } else {
            try {
                $stmt = $pdo->prepare("
                    UPDATE videos 
                    SET title = ?, description = ?, category = ?, tags = ?, 
                        privacy = ?, allow_comments = ?, allow_rating = ?
                    WHERE id = ? AND user_id = ?
                ");
                $stmt->execute([
                    $title, $description, $category, $tags,
                    $privacy, $allow_comments, $allow_rating,
                    $video_id, $user_id
                ]);
                
                // Update tags
                if (!empty($tags)) {
                    // Remove old tags
                    $stmt = $pdo->prepare("DELETE FROM video_tags WHERE video_id = ?");
                    $stmt->execute([$video_id]);
                    // Add new tags
                    addTagsToVideo($video_id, $tags);
                }
                
                $success_message = 'Video details updated successfully!';
                
                // Refresh video data
                $video = getVideoById($video_id);
            } catch (PDOException $e) {
                $error_message = 'Failed to update video: ' . $e->getMessage();
            }
        }
    }
    
    // Update thumbnail
    elseif ($action === 'update_thumbnail') {
        if (isset($_FILES['thumbnail']) && $_FILES['thumbnail']['error'] === 0) {
            $file = $_FILES['thumbnail'];
            $allowed_types = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
            
            if (!in_array($file['type'], $allowed_types)) {
                $error_message = 'Invalid thumbnail format. Supported: JPG, PNG, WEBP, GIF';
            } elseif ($file['size'] > 10 * 1024 * 1024) {
            $error_message = 'Thumbnail is too large. Maximum size is 10MB';
            } else {
                // Delete old thumbnail if exists
                if (!empty($video['thumbnail_url']) && file_exists(THUMBNAIL_DIR . $video['thumbnail_url'])) {
                    unlink(THUMBNAIL_DIR . $video['thumbnail_url']);
                }
                
                $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
                $filename = 'thumb_' . $video_id . '_' . time() . '.' . $extension;
                $upload_path = THUMBNAIL_DIR . $filename;
                
                if (!file_exists(THUMBNAIL_DIR)) {
                    mkdir(THUMBNAIL_DIR, 0777, true);
                }
                
                if (move_uploaded_file($file['tmp_name'], $upload_path)) {
                    $stmt = $pdo->prepare("UPDATE videos SET thumbnail_url = ? WHERE id = ?");
                    $stmt->execute([$filename, $video_id]);
                    $success_message = 'Thumbnail updated successfully!';
                    
                    // Refresh video data
                    $video = getVideoById($video_id);
                } else {
                    $error_message = 'Failed to upload thumbnail.';
                }
            }
        } else {
            $error_message = 'Please select an image to upload.';
        }
    }
    
    // Generate thumbnail from video
    elseif ($action === 'generate_thumbnail') {
        $video_path = UPLOAD_DIR . $video['video_url'];
        $thumb_filename = 'thumb_' . $video_id . '_' . time() . '.jpg';
        $thumb_path = THUMBNAIL_DIR . $thumb_filename;
        
        if (generateVideoThumbnail($video_path, $thumb_path)) {
            // Delete old thumbnail
            if (!empty($video['thumbnail_url']) && file_exists(THUMBNAIL_DIR . $video['thumbnail_url'])) {
                unlink(THUMBNAIL_DIR . $video['thumbnail_url']);
            }
            
            $stmt = $pdo->prepare("UPDATE videos SET thumbnail_url = ? WHERE id = ?");
            $stmt->execute([$thumb_filename, $video_id]);
            $success_message = 'Thumbnail generated successfully!';
            
            // Refresh video data
            $video = getVideoById($video_id);
        } else {
            $error_message = 'Failed to generate thumbnail. Make sure FFmpeg is installed.';
        }
    }
    
    // Update video status
    elseif ($action === 'update_status') {
        $status = $_POST['status'] ?? 'published';
        
        $stmt = $pdo->prepare("UPDATE videos SET status = ? WHERE id = ? AND user_id = ?");
        $stmt->execute([$status, $video_id, $user_id]);
        $success_message = 'Video status updated successfully!';
        
        // Refresh video data
        $video = getVideoById($video_id);
    }
    
    // Delete video
    elseif ($action === 'delete_video') {
        $confirm = $_POST['confirm'] ?? '';
        if ($confirm === 'DELETE') {
            // Delete video file
            if (!empty($video['video_url']) && file_exists(UPLOAD_DIR . $video['video_url'])) {
                unlink(UPLOAD_DIR . $video['video_url']);
            }
            
            // Delete thumbnail
            if (!empty($video['thumbnail_url']) && file_exists(THUMBNAIL_DIR . $video['thumbnail_url'])) {
                unlink(THUMBNAIL_DIR . $video['thumbnail_url']);
            }
            
            // Delete from database
            $stmt = $pdo->prepare("DELETE FROM videos WHERE id = ? AND user_id = ?");
            $stmt->execute([$video_id, $user_id]);
            
            header('Location: dashboard.php?deleted=1');
            exit;
        } else {
            $error_message = 'Please type "DELETE" to confirm deletion.';
        }
    }
}

// Function to generate thumbnail from video
function generateVideoThumbnail($video_path, $thumb_path) {
    if (!file_exists($video_path)) {
        return false;
    }
    
    $ffmpeg_path = 'ffmpeg';
    
    if (function_exists('exec')) {
        $command = $ffmpeg_path . ' -ss 00:00:10 -i ' . escapeshellarg($video_path) . 
                   ' -vf "scale=1280:720" -vframes 1 -f image2 ' . escapeshellarg($thumb_path) . ' 2>&1';
        exec($command, $output, $return_code);
        
        if ($return_code === 0 && file_exists($thumb_path)) {
            return true;
        }
    }
    
    return false;
}

// Helper function
if (!function_exists('safeHtml')) {
    function safeHtml($string) {
        return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
    }
}

// Get existing tags - using the function from functions.php
$existing_tags = getVideoTags($video_id);
// Extract just the tag names from the array of tag objects
$tag_names = array_column($existing_tags, 'name');
$tags_string = implode(',', $tag_names);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Video - RayTube</title>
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

        .edit-container {
            max-width: 1000px;
            margin: 0 auto;
            padding: 2rem;
        }

        .edit-header {
            margin-bottom: 2.5rem;
            text-align: center;
        }

        .edit-header .header-icon {
            display: inline-block;
            background: var(--primary-gradient);
            padding: 1rem 1.2rem;
            border-radius: 16px;
            margin-bottom: 1rem;
            box-shadow: 0 10px 30px rgba(0, 184, 148, 0.3);
        }

        .edit-header .header-icon i {
            font-size: 2.5rem;
            color: #FFFFFF;
        }

        .edit-header h1 {
            font-size: 2.2rem;
            font-weight: 800;
            color: #0A0A0A;
            letter-spacing: -0.5px;
        }

        .edit-header h1 .highlight {
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .edit-header p {
            color: #606060;
            font-size: 1rem;
        }

        .edit-card {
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

        /* Tabs */
        .edit-tabs {
            display: flex;
            gap: 0.5rem;
            margin-bottom: 2rem;
            border-bottom: 2px solid #E5E5E5;
            padding-bottom: 0.5rem;
            overflow-x: auto;
            flex-wrap: nowrap;
        }

        .edit-tabs .tab-btn {
            padding: 0.6rem 1.2rem;
            border: none;
            background: transparent;
            color: #606060;
            cursor: pointer;
            font-size: 0.9rem;
            font-weight: 500;
            border-radius: 10px;
            transition: all 0.3s ease;
            white-space: nowrap;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .edit-tabs .tab-btn i {
            font-size: 0.9rem;
        }

        .edit-tabs .tab-btn:hover {
            background: #F8FFFC;
            color: var(--primary-dark);
        }

        .edit-tabs .tab-btn.active {
            background: var(--primary-gradient);
            color: #FFFFFF;
            box-shadow: 0 4px 15px rgba(0, 184, 148, 0.3);
        }

        .tab-content {
            display: none;
            animation: fadeIn 0.4s ease;
        }

        .tab-content.active {
            display: block;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* Video Preview */
        .video-preview-card {
            background: #F8FFFC;
            border-radius: 16px;
            padding: 1.5rem;
            border: 1px solid #E5E5E5;
            margin-bottom: 2rem;
        }

        .video-preview-card .preview-header {
            display: flex;
            gap: 1.5rem;
            align-items: flex-start;
            flex-wrap: wrap;
        }

        .video-preview-card .preview-thumbnail {
            width: 200px;
            height: 113px;
            border-radius: 8px;
            overflow: hidden;
            background: #F1F1F1;
            flex-shrink: 0;
        }

        .video-preview-card .preview-thumbnail img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .video-preview-card .preview-info {
            flex: 1;
            min-width: 0;
        }

        .video-preview-card .preview-info h3 {
            font-size: 1.1rem;
            font-weight: 600;
            color: #0A0A0A;
            margin-bottom: 0.3rem;
        }

        .video-preview-card .preview-info .meta {
            color: #888888;
            font-size: 0.85rem;
            display: flex;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .video-preview-card .preview-info .meta i {
            margin-right: 0.2rem;
            color: var(--primary);
        }

        .video-preview-card .preview-info .status-badge {
            display: inline-block;
            padding: 0.2rem 0.8rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            margin-top: 0.5rem;
        }

        .status-badge.published {
            background: #E6F9F1;
            color: var(--primary-dark);
        }

        .status-badge.draft {
            background: #FFF3E0;
            color: #E65100;
        }

        .status-badge.private {
            background: #E3F2FD;
            color: #1976D2;
        }

        .status-badge.blocked {
            background: #FFEBEE;
            color: #DC3545;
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

        /* Thumbnail Upload */
        .thumbnail-upload {
            display: flex;
            gap: 2rem;
            align-items: flex-start;
            flex-wrap: wrap;
        }

        .thumbnail-upload .current-thumbnail {
            width: 200px;
            height: 113px;
            border-radius: 8px;
            overflow: hidden;
            background: #F1F1F1;
            border: 2px solid #E5E5E5;
            flex-shrink: 0;
        }

        .thumbnail-upload .current-thumbnail img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .thumbnail-upload .upload-controls {
            flex: 1;
            min-width: 0;
        }

        .thumbnail-upload .upload-controls .file-input-wrapper {
            position: relative;
            overflow: hidden;
            display: inline-block;
        }

        .thumbnail-upload .upload-controls .file-input-wrapper input[type="file"] {
            position: absolute;
            left: 0;
            top: 0;
            opacity: 0;
            width: 100%;
            height: 100%;
            cursor: pointer;
        }

        .thumbnail-upload .upload-controls .file-input-wrapper .btn-upload {
            padding: 0.6rem 1.5rem;
            background: var(--primary-gradient);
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

        .thumbnail-upload .upload-controls .file-input-wrapper .btn-upload:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0, 184, 148, 0.3);
        }

        .thumbnail-upload .upload-controls .btn-generate {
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
            margin-top: 0.5rem;
        }

        .thumbnail-upload .upload-controls .btn-generate:hover {
            background: #1A1A1A;
            transform: translateY(-2px);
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

        .btn-save i {
            font-size: 1rem;
        }

        .btn-save:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(0, 184, 148, 0.3);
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

        .btn-secondary {
            padding: 0.8rem 2rem;
            background: #F1F1F1;
            color: #0A0A0A;
            border: 1px solid #E5E5E5;
            border-radius: 10px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            text-decoration: none;
        }

        .btn-secondary:hover {
            background: #E5E5E5;
            transform: translateY(-2px);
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

        /* Danger Zone */
        .danger-zone {
            border: 2px solid #DC3545;
            border-radius: 12px;
            padding: 1.5rem;
            margin-top: 1rem;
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

        .danger-zone .delete-confirm {
            display: flex;
            gap: 0.5rem;
            align-items: center;
            flex-wrap: wrap;
        }

        .danger-zone .delete-confirm input {
            padding: 0.6rem 1rem;
            border: 2px solid #E5E5E5;
            border-radius: 8px;
            font-size: 0.9rem;
            transition: all 0.3s ease;
        }

        .danger-zone .delete-confirm input:focus {
            outline: none;
            border-color: #DC3545;
            box-shadow: 0 0 0 4px rgba(220, 53, 69, 0.1);
        }

        /* Responsive */
        @media (max-width: 768px) {
            .edit-container {
                padding: 1rem;
            }

            .edit-card {
                padding: 1.5rem;
            }

            .edit-tabs .tab-btn {
                padding: 0.4rem 0.8rem;
                font-size: 0.8rem;
            }

            .form-row {
                grid-template-columns: 1fr;
            }

            .toggle-group {
                flex-direction: column;
                gap: 1rem;
            }

            .video-preview-card .preview-header {
                flex-direction: column;
                align-items: center;
                text-align: center;
            }

            .video-preview-card .preview-thumbnail {
                width: 100%;
                height: auto;
                aspect-ratio: 16/9;
            }

            .thumbnail-upload {
                flex-direction: column;
                align-items: center;
            }

            .thumbnail-upload .current-thumbnail {
                width: 100%;
                height: auto;
                aspect-ratio: 16/9;
            }

            .edit-header h1 {
                font-size: 1.8rem;
            }

            .edit-tabs {
                flex-wrap: nowrap;
                overflow-x: auto;
            }
        }

        @media (max-width: 480px) {
            .edit-header h1 {
                font-size: 1.5rem;
            }

            .edit-card {
                padding: 1rem;
            }

            .edit-tabs .tab-btn {
                font-size: 0.75rem;
                padding: 0.3rem 0.6rem;
            }

            .edit-tabs .tab-btn i {
                display: none;
            }

            .danger-zone .delete-confirm {
                flex-direction: column;
                width: 100%;
            }

            .danger-zone .delete-confirm input {
                width: 100%;
            }

            .danger-zone .delete-confirm .btn-danger {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <?php include 'includes/navbar.php'; ?>

    <div class="edit-container">
        <!-- Header -->
        <div class="edit-header">
            <div class="header-icon">
                <i class="fas fa-edit"></i>
            </div>
            <h1>Edit <span class="highlight">Video</span></h1>
            <p>Update your video details, thumbnail, and settings</p>
        </div>

        <!-- Video Preview Card -->
        <div class="video-preview-card">
            <div class="preview-header">
                <div class="preview-thumbnail">
                    <img src="<?= !empty($video['thumbnail_url']) ? 'assets/uploads/thumbnails/' . safeHtml($video['thumbnail_url']) : 'assets/images/placeholder.jpg' ?>" 
                         alt="<?= safeHtml($video['title']) ?>">
                </div>
                <div class="preview-info">
                    <h3><?= safeHtml($video['title']) ?></h3>
                    <div class="meta">
                        <span><i class="fas fa-eye"></i> <?= number_format($video['views'] ?? 0) ?> views</span>
                        <span><i class="fas fa-heart"></i> <?= number_format($video['likes'] ?? 0) ?> likes</span>
                        <span><i class="fas fa-comment"></i> <?= number_format($video['comments_count'] ?? 0) ?> comments</span>
                        <span><i class="far fa-calendar-alt"></i> <?= date('M d, Y', strtotime($video['created_at'])) ?></span>
                    </div>
                    <span class="status-badge <?= $video['status'] ?? 'draft' ?>">
                        <?= ucfirst($video['status'] ?? 'draft') ?>
                    </span>
                </div>
            </div>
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

        <!-- Edit Card -->
        <div class="edit-card">
            <!-- Tabs -->
            <div class="edit-tabs">
                <button class="tab-btn <?= $active_tab === 'details' ? 'active' : '' ?>" data-tab="details">
                    <i class="fas fa-info-circle"></i> Details
                </button>
                <button class="tab-btn <?= $active_tab === 'thumbnail' ? 'active' : '' ?>" data-tab="thumbnail">
                    <i class="fas fa-image"></i> Thumbnail
                </button>
                <button class="tab-btn <?= $active_tab === 'status' ? 'active' : '' ?>" data-tab="status">
                    <i class="fas fa-toggle-on"></i> Status
                </button>
                <button class="tab-btn <?= $active_tab === 'danger' ? 'active' : '' ?>" data-tab="danger">
                    <i class="fas fa-exclamation-triangle"></i> Danger
                </button>
            </div>

            <!-- Details Tab -->
            <div class="tab-content <?= $active_tab === 'details' ? 'active' : '' ?>" id="tab-details">
                <form method="POST" action="">
                    <input type="hidden" name="action" value="update_details">
                    
                    <div class="form-group">
                        <label for="title"><i class="fas fa-heading"></i> Title <span class="required">*</span></label>
                        <div class="input-wrapper">
                            <i class="fas fa-pencil-alt input-icon"></i>
                            <input type="text" id="title" name="title" 
                                   value="<?= safeHtml($video['title']) ?>"
                                   placeholder="Enter a catchy title for your video"
                                   required>
                        </div>
                        <div class="help-text">
                            <i class="fas fa-lightbulb"></i> A good title helps people find your video.
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="description"><i class="fas fa-align-left"></i> Description</label>
                        <textarea id="description" name="description" 
                                  placeholder="Describe your video in detail"><?= safeHtml($video['description'] ?? '') ?></textarea>
                        <div class="help-text">
                            <i class="fas fa-info-circle"></i> A detailed description helps viewers understand your content.
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="category"><i class="fas fa-folder-open"></i> Category <span class="required">*</span></label>
                            <div class="input-wrapper">
                                <i class="fas fa-tag input-icon"></i>
                                <select id="category" name="category" required>
                                    <option value="">Select a category</option>
                                    <?php foreach ($categories as $category): ?>
                                        <option value="<?= safeHtml($category['name']) ?>" 
                                                <?= $video['category'] === $category['name'] ? 'selected' : '' ?>>
                                            <?= safeHtml($category['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="privacy"><i class="fas fa-lock"></i> Privacy</label>
                            <div class="input-wrapper">
                                <i class="fas fa-globe input-icon"></i>
                                <select id="privacy" name="privacy">
                                    <option value="public" <?= $video['privacy'] === 'public' ? 'selected' : '' ?>>
                                        <i class="fas fa-globe"></i> Public
                                    </option>
                                    <option value="unlisted" <?= $video['privacy'] === 'unlisted' ? 'selected' : '' ?>>
                                        <i class="fas fa-link"></i> Unlisted
                                    </option>
                                    <option value="private" <?= $video['privacy'] === 'private' ? 'selected' : '' ?>>
                                        <i class="fas fa-lock"></i> Private
                                    </option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="tags"><i class="fas fa-tags"></i> Tags</label>
                        <div class="tag-input-container" id="tagContainer">
                            <div id="tagList">
                                <?php foreach ($tag_names as $tag): ?>
                                    <span class="tag"><?= safeHtml($tag) ?> <button class="remove-tag" onclick="removeTag('<?= safeHtml($tag) ?>')">×</button></span>
                                <?php endforeach; ?>
                            </div>
                            <input type="text" id="tagInput" placeholder="Add tags (press Enter or comma to add)" autocomplete="off">
                        </div>
                        <input type="hidden" name="tags" id="tagsHidden" value="<?= safeHtml($tags_string) ?>">
                        <div class="help-text">
                            <i class="fas fa-lightbulb"></i> Add relevant tags to help people discover your video.
                        </div>
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-cog"></i> Video Settings</label>
                        <div class="toggle-group">
                            <div class="toggle-switch">
                                <input type="checkbox" id="allow_comments" name="allow_comments" 
                                       <?= $video['allow_comments'] ? 'checked' : '' ?>>
                                <label for="allow_comments" class="toggle-track">
                                    <span class="toggle-thumb"></span>
                                </label>
                                <div>
                                    <div class="toggle-label"><i class="fas fa-comment"></i> Allow Comments</div>
                                    <div class="toggle-description">Let viewers comment on your video</div>
                                </div>
                            </div>
                            <div class="toggle-switch">
                                <input type="checkbox" id="allow_rating" name="allow_rating" 
                                       <?= $video['allow_rating'] ? 'checked' : '' ?>>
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

                    <button type="submit" class="btn-save">
                        <i class="fas fa-save"></i> Save Changes
                    </button>
                </form>
            </div>

            <!-- Thumbnail Tab -->
            <div class="tab-content <?= $active_tab === 'thumbnail' ? 'active' : '' ?>" id="tab-thumbnail">
                <h3 style="margin-bottom: 1rem;"><i class="fas fa-image" style="color: var(--primary);"></i> Update Thumbnail</h3>
                <p style="color: #606060; margin-bottom: 1.5rem;">Upload a custom thumbnail or generate one from your video.</p>

                <form method="POST" action="" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="update_thumbnail">
                    
                    <div class="thumbnail-upload">
                        <div class="current-thumbnail">
                            <img src="<?= !empty($video['thumbnail_url']) ? 'assets/uploads/thumbnails/' . safeHtml($video['thumbnail_url']) : 'assets/images/placeholder.jpg' ?>" 
                                 alt="Current Thumbnail" id="currentThumb">
                        </div>
                        <div class="upload-controls">
                            <div class="file-input-wrapper">
                                <button type="button" class="btn-upload">
                                    <i class="fas fa-upload"></i> Choose Image
                                </button>
                                <input type="file" name="thumbnail" accept="image/*" onchange="previewThumbnail(this)">
                            </div>
                            <p style="color: #888888; font-size: 0.85rem; margin-top: 0.5rem;">
                                <i class="fas fa-info-circle"></i> Recommended: 1280x720 pixels, max 2MB
                            </p>
                            <button type="submit" class="btn-save" style="margin-top: 0.5rem;">
                                <i class="fas fa-upload"></i> Upload Thumbnail
                            </button>
                        </div>
                    </div>
                </form>

                <form method="POST" action="" style="margin-top: 1.5rem; padding-top: 1.5rem; border-top: 1px solid #E5E5E5;">
                    <input type="hidden" name="action" value="generate_thumbnail">
                    <p style="color: #606060; margin-bottom: 0.5rem;">
                        <i class="fas fa-magic" style="color: var(--primary);"></i> 
                        Generate a thumbnail automatically from your video (requires FFmpeg)
                    </p>
                    <button type="submit" class="btn-secondary">
                        <i class="fas fa-magic"></i> Generate Thumbnail
                    </button>
                </form>
            </div>

            <!-- Status Tab -->
            <div class="tab-content <?= $active_tab === 'status' ? 'active' : '' ?>" id="tab-status">
                <h3 style="margin-bottom: 1rem;"><i class="fas fa-toggle-on" style="color: var(--primary);"></i> Video Status</h3>
                <p style="color: #606060; margin-bottom: 1.5rem;">Change the visibility and status of your video.</p>

                <form method="POST" action="">
                    <input type="hidden" name="action" value="update_status">
                    
                    <div class="form-group">
                        <label for="status"><i class="fas fa-flag"></i> Status</label>
                        <select id="status" name="status">
                            <option value="published" <?= ($video['status'] ?? 'draft') === 'published' ? 'selected' : '' ?>>
                                <i class="fas fa-globe"></i> Published - Visible to everyone
                            </option>
                            <option value="draft" <?= ($video['status'] ?? 'draft') === 'draft' ? 'selected' : '' ?>>
                                <i class="fas fa-pencil-alt"></i> Draft - Only you can see
                            </option>
                            <option value="private" <?= ($video['status'] ?? 'draft') === 'private' ? 'selected' : '' ?>>
                                <i class="fas fa-lock"></i> Private - Only you can see
                            </option>
                            <option value="unlisted" <?= ($video['status'] ?? 'draft') === 'unlisted' ? 'selected' : '' ?>>
                                <i class="fas fa-link"></i> Unlisted - Only people with link
                            </option>
                        </select>
                        <div class="help-text">
                            <i class="fas fa-info-circle"></i> Choose who can view your video.
                        </div>
                    </div>

                    <button type="submit" class="btn-save">
                        <i class="fas fa-save"></i> Update Status
                    </button>
                </form>
            </div>

            <!-- Danger Tab -->
            <div class="tab-content <?= $active_tab === 'danger' ? 'active' : '' ?>" id="tab-danger">
                <h3 style="margin-bottom: 1rem; color: #DC3545;"><i class="fas fa-exclamation-triangle"></i> Danger Zone</h3>
                <p style="color: #606060; margin-bottom: 1.5rem;">Permanently delete this video and all associated data.</p>

                <div class="danger-zone">
                    <h3><i class="fas fa-trash-alt"></i> Delete Video</h3>
                    <p>Once you delete this video, there is no going back. Please be certain.</p>
                    <p style="color: #DC3545; font-weight: 500;">
                        <i class="fas fa-exclamation-circle"></i> This action will permanently delete:
                    </p>
                    <ul style="color: #606060; margin: 0.5rem 0 1rem 1.5rem; padding: 0;">
                        <li>The video file and thumbnail</li>
                        <li>All comments and interactions</li>
                        <li>Views, likes, and engagement data</li>
                    </ul>
                    
                    <form method="POST" action="">
                        <input type="hidden" name="action" value="delete_video">
                        <div class="delete-confirm">
                            <input type="text" name="confirm" placeholder='Type "DELETE" to confirm' required>
                            <button type="submit" class="btn-danger">
                                <i class="fas fa-trash-alt"></i> Delete Video
                            </button>
                        </div>
                    </form>
                </div>

                <div style="margin-top: 1.5rem; display: flex; gap: 1rem; flex-wrap: wrap;">
                    <a href="video.php?id=<?= $video_id ?>" class="btn-secondary" target="_blank">
                        <i class="fas fa-eye"></i> View Video
                    </a>
                    <a href="dashboard.php" class="btn-secondary">
                        <i class="fas fa-arrow-left"></i> Back to Dashboard
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Tab switching
        document.querySelectorAll('.tab-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const tab = this.dataset.tab;
                document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
                this.classList.add('active');
                document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
                document.getElementById('tab-' + tab).classList.add('active');
            });
        });

        // Thumbnail preview
        function previewThumbnail(input) {
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    document.getElementById('currentThumb').src = e.target.result;
                };
                reader.readAsDataURL(input.files[0]);
            }
        }

        // Tags functionality
        const tagInput = document.getElementById('tagInput');
        const tagList = document.getElementById('tagList');
        const tagsHidden = document.getElementById('tagsHidden');
        let tags = <?= json_encode($tag_names) ?>;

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

        function addTag(tag) {
            if (tag && !tags.includes(tag) && tags.length < 10) {
                tags.push(tag);
                updateTags();
            }
        }

        function removeTag(tag) {
            tags = tags.filter(t => t !== tag);
            updateTags();
        }

        tagInput.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' || e.key === ',') {
                e.preventDefault();
                const tag = this.value.trim();
                if (tag) {
                    addTag(tag);
                    this.value = '';
                }
            }
        });

        tagInput.addEventListener('blur', function() {
            const tag = this.value.trim();
            if (tag) {
                addTag(tag);
                this.value = '';
            }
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

        console.log('✏️ Edit page loaded successfully!');
        console.log('💡 Features:');
        console.log('- Edit video details (title, description, category)');
        console.log('- Update thumbnail (upload or generate)');
        console.log('- Change privacy and status');
        console.log('- Manage tags');
        console.log('- Toggle comments and ratings');
        console.log('- Delete video with confirmation');
    </script>

    <?php include 'includes/footer.php'; ?>
</body>
</html>