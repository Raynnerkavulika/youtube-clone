<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

// Admin credentials
$username = 'admin';
$email = 'altoid@gmail.com';
$password = '1234';
$full_name = 'Administrator';
$role = 'super_admin';

echo "<h1>🔧 Admin Fix Tool</h1>";

try {
    // Check if user exists
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
    $stmt->execute([$username, $email]);
    $existing_user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($existing_user) {
        // User exists - update their info
        $user_id = $existing_user['id'];
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        
        $stmt = $pdo->prepare("
            UPDATE users 
            SET email = ?, password_hash = ?, full_name = ?, is_verified = 1, role = 'admin'
            WHERE id = ?
        ");
        $stmt->execute([$email, $password_hash, $full_name, $user_id]);
        
        echo "✅ User updated successfully!<br>";
        echo "User ID: <strong>$user_id</strong><br>";
    } else {
        // User doesn't exist - create new
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        
        $stmt = $pdo->prepare("
            INSERT INTO users (username, email, password_hash, full_name, channel_name, is_verified, role) 
            VALUES (?, ?, ?, ?, 'Admin Channel', 1, 'admin')
        ");
        $stmt->execute([$username, $email, $password_hash, $full_name]);
        $user_id = $pdo->lastInsertId();
        
        echo "✅ User created successfully!<br>";
        echo "User ID: <strong>$user_id</strong><br>";
    }
    
    // Check if user is in admin_users table
    $stmt = $pdo->prepare("SELECT id FROM admin_users WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $existing_admin = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($existing_admin) {
        // Update existing admin
        $stmt = $pdo->prepare("
            UPDATE admin_users 
            SET role = ?, permissions = ? 
            WHERE user_id = ?
        ");
        $permissions = json_encode([
            'all' => true,
            'manage_users' => true,
            'manage_videos' => true,
            'manage_comments' => true,
            'manage_reports' => true,
            'manage_settings' => true,
            'manage_payments' => true
        ]);
        $stmt->execute([$role, $permissions, $user_id]);
        echo "✅ Admin privileges updated!<br>";
    } else {
        // Insert into admin_users
        $permissions = json_encode([
            'all' => true,
            'manage_users' => true,
            'manage_videos' => true,
            'manage_comments' => true,
            'manage_reports' => true,
            'manage_settings' => true,
            'manage_payments' => true
        ]);
        
        $stmt = $pdo->prepare("
            INSERT INTO admin_users (user_id, role, permissions) 
            VALUES (?, ?, ?)
        ");
        $stmt->execute([$user_id, $role, $permissions]);
        echo "✅ Admin privileges added!<br>";
    }
    
    // Verify everything
    echo "<br>━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━<br>";
    echo "<h2>✅ Admin Account Ready!</h2>";
    echo "<br>";
    echo "<strong>Username:</strong> <code style='background: #f0f0f0; padding: 2px 8px; border-radius: 4px;'>$username</code><br>";
    echo "<strong>Email:</strong> <code style='background: #f0f0f0; padding: 2px 8px; border-radius: 4px;'>$email</code><br>";
    echo "<strong>Password:</strong> <code style='background: #f0f0f0; padding: 2px 8px; border-radius: 4px;'>$password</code><br>";
    echo "<strong>Role:</strong> <code style='background: #f0f0f0; padding: 2px 8px; border-radius: 4px;'>$role</code><br>";
    echo "<br>━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━<br>";
    echo "<br>";
    echo "<a href='admin/login.php' style='display: inline-block; padding: 12px 24px; background: #00b894; color: white; text-decoration: none; border-radius: 8px; font-weight: 600;'>▶ Go to Admin Login</a>";
    echo "<br><br>";
    echo "<a href='index.php' style='color: #666; text-decoration: none;'>← Back to Home</a>";
    
} catch (Exception $e) {
    echo "<h3 style='color: red;'>❌ Error:</h3>";
    echo "<p style='color: red;'>" . $e->getMessage() . "</p>";
}
?>