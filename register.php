<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$errors = [];
$success = false;
$form_data = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $channel_name = trim($_POST['channel_name'] ?? '');
    $full_name = trim($_POST['full_name'] ?? '');
    $agree_terms = isset($_POST['agree_terms']);
    
    $form_data = [
        'username' => $username,
        'email' => $email,
        'channel_name' => $channel_name,
        'full_name' => $full_name
    ];
    
    // Validation
    if (empty($username)) {
        $errors['username'] = 'Username is required';
    } elseif (strlen($username) < 3) {
        $errors['username'] = 'Username must be at least 3 characters';
    } elseif (strlen($username) > 50) {
        $errors['username'] = 'Username must be less than 50 characters';
    } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
        $errors['username'] = 'Username can only contain letters, numbers, and underscores';
    } else {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->execute([$username]);
        if ($stmt->rowCount() > 0) {
            $errors['username'] = 'Username is already taken';
        }
    }
    
    if (empty($email)) {
        $errors['email'] = 'Email is required';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Please enter a valid email address';
    } else {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->rowCount() > 0) {
            $errors['email'] = 'Email is already registered';
        }
    }
    
    if (empty($password)) {
        $errors['password'] = 'Password is required';
    } elseif (strlen($password) < 8) {
        $errors['password'] = 'Password must be at least 8 characters';
    } elseif (!preg_match('/[A-Z]/', $password)) {
        $errors['password'] = 'Password must contain at least one uppercase letter';
    } elseif (!preg_match('/[a-z]/', $password)) {
        $errors['password'] = 'Password must contain at least one lowercase letter';
    } elseif (!preg_match('/[0-9]/', $password)) {
        $errors['password'] = 'Password must contain at least one number';
    } elseif (!preg_match('/[^a-zA-Z0-9]/', $password)) {
        $errors['password'] = 'Password must contain at least one special character';
    }
    
    if (empty($confirm_password)) {
        $errors['confirm_password'] = 'Please confirm your password';
    } elseif ($password !== $confirm_password) {
        $errors['confirm_password'] = 'Passwords do not match';
    }
    
    if (empty($channel_name)) {
        $errors['channel_name'] = 'Channel name is required';
    } elseif (strlen($channel_name) < 3) {
        $errors['channel_name'] = 'Channel name must be at least 3 characters';
    }
    
    if (!$agree_terms) {
        $errors['agree_terms'] = 'You must agree to the Terms of Service';
    }
    
    if (empty($errors)) {
        try {
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("
                INSERT INTO users (username, email, password_hash, full_name, channel_name, created_at) 
                VALUES (?, ?, ?, ?, ?, NOW())
            ");
            if ($stmt->execute([$username, $email, $password_hash, $full_name, $channel_name])) {
                $user_id = $pdo->lastInsertId();
                $_SESSION['user_id'] = $user_id;
                $_SESSION['username'] = $username;
                $success = true;
                echo "<script>
                    setTimeout(function() {
                        window.location.href = 'index.php?welcome=1';
                    }, 2000);
                </script>";
            }
        } catch (PDOException $e) {
            $errors['general'] = 'Registration failed. Please try again.';
            error_log("Registration error: " . $e->getMessage());
        }
    }
}

function old($field, $default = '') {
    global $form_data;
    return $form_data[$field] ?? $default;
}

function showError($field) {
    global $errors;
    if (isset($errors[$field])) {
        return '<span class="error-message"><i class="fas fa-exclamation-circle"></i> ' . htmlspecialchars($errors[$field]) . '</span>';
    }
    return '';
}

function hasError($field) {
    global $errors;
    return isset($errors[$field]) ? 'has-error' : '';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Account - RayTube</title>
    <!-- ✅ No external stylesheets – all styles inline to match theme -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        /* ===== TEAL ACCENTS + LIGHT BACKGROUND (matches login) ===== */
        :root {
            --primary: #00b894;
            --primary-dark: #00a67e;
            --primary-light: #00d2a0;
            --primary-gradient: linear-gradient(135deg, #00b894, #00a67e);
            --primary-shadow: rgba(0, 184, 148, 0.35);
            --dark: #0a0a0a;
            --gray-600: #606060;
            --gray-400: #888888;
            --gray-200: #e5e5e5;
            --gray-100: #f5f7fa;
            --white: #ffffff;
            --radius: 20px;
            --radius-sm: 12px;
            --shadow-hover: 0 30px 80px rgba(0, 184, 148, 0.18);
            --transition: all 0.4s cubic-bezier(0.25, 0.46, 0.45, 0.94);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #f5f7fa 0%, #e8ecf1 100%);
            padding: 2rem;
            position: relative;
        }

        body::before {
            content: '';
            position: fixed;
            top: -50%;
            left: -20%;
            width: 60%;
            height: 200%;
            background: radial-gradient(circle, rgba(0, 184, 148, 0.04) 0%, transparent 70%);
            pointer-events: none;
            z-index: 0;
        }

        .register-container {
            background: var(--white);
            border-radius: var(--radius);
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.06);
            padding: 3rem;
            max-width: 560px;
            width: 100%;
            position: relative;
            z-index: 1;
            animation: slideUp 0.6s ease-out;
            border: 1px solid rgba(0, 184, 148, 0.06);
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(40px) scale(0.98);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        .register-header {
            text-align: center;
            margin-bottom: 2.5rem;
        }

        .register-header .logo-wrapper {
            display: inline-block;
            background: var(--primary-gradient);
            padding: 1rem 1.2rem;
            border-radius: 16px;
            margin-bottom: 1rem;
            box-shadow: 0 10px 30px var(--primary-shadow);
        }

        .register-header .logo-icon {
            font-size: 2.5rem;
            color: var(--white);
        }

        .register-header h1 {
            font-size: 2.2rem;
            font-weight: 800;
            color: var(--dark);
            margin-bottom: 0.3rem;
        }

        .register-header h1 .highlight {
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .register-header p {
            color: var(--gray-600);
            font-size: 1rem;
        }

        .register-header p a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 600;
        }

        .register-header p a:hover {
            text-decoration: underline;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 0.5rem;
            font-size: 0.9rem;
        }

        .form-group label .required {
            color: #DC3545;
            margin-left: 2px;
        }

        .form-group .input-wrapper {
            position: relative;
        }

        .form-group .input-wrapper .input-icon {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--gray-400);
            font-size: 1.1rem;
            pointer-events: none;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 0.9rem 1rem 0.9rem 3rem;
            border: 2px solid var(--gray-200);
            border-radius: var(--radius-sm);
            font-size: 1rem;
            transition: var(--transition);
            background: var(--gray-100);
            color: var(--dark);
            font-family: 'Inter', sans-serif;
        }

        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: var(--primary);
            background: var(--white);
            box-shadow: 0 0 0 4px rgba(0, 184, 148, 0.08);
        }

        .form-group.has-error input,
        .form-group.has-error select {
            border-color: #DC3545;
            background: #FFF5F5;
        }

        .form-group.has-error input:focus,
        .form-group.has-error select:focus {
            border-color: #DC3545;
            box-shadow: 0 0 0 4px rgba(220, 53, 69, 0.1);
        }

        .error-message {
            display: block;
            color: #DC3545;
            font-size: 0.8rem;
            margin-top: 0.3rem;
            font-weight: 500;
        }

        .error-message i {
            margin-right: 0.3rem;
        }

        .password-strength {
            margin-top: 0.5rem;
        }

        .password-strength .strength-bar {
            height: 4px;
            background: var(--gray-200);
            border-radius: 2px;
            overflow: hidden;
        }

        .password-strength .strength-bar .strength-fill {
            height: 100%;
            width: 0%;
            transition: width 0.3s ease;
            border-radius: 2px;
        }

        .password-strength .strength-text {
            font-size: 0.8rem;
            color: var(--gray-400);
            margin-top: 0.3rem;
            display: block;
        }

        .password-strength .strength-text i {
            margin-right: 0.3rem;
        }

        .toggle-password {
            position: absolute;
            right: 14px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            cursor: pointer;
            color: var(--gray-400);
            font-size: 1.1rem;
            padding: 0;
            transition: color 0.3s ease;
        }

        .toggle-password:hover {
            color: var(--primary);
        }

        .form-group .checkbox-group {
            display: flex;
            align-items: flex-start;
            gap: 0.8rem;
            margin-top: 0.5rem;
        }

        .form-group .checkbox-group input[type="checkbox"] {
            width: 20px;
            height: 20px;
            min-width: 20px;
            padding: 0;
            margin-top: 2px;
            cursor: pointer;
            accent-color: var(--primary);
        }

        .form-group .checkbox-group label {
            font-weight: 400;
            font-size: 0.9rem;
            color: var(--gray-600);
            cursor: pointer;
            margin-bottom: 0;
        }

        .form-group .checkbox-group label a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 500;
        }

        .form-group .checkbox-group label a:hover {
            text-decoration: underline;
        }

        .btn-register {
            width: 100%;
            padding: 1rem;
            background: var(--primary-gradient);
            color: var(--white);
            border: none;
            border-radius: var(--radius-sm);
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.8rem;
            font-family: 'Inter', sans-serif;
            position: relative;
            overflow: hidden;
        }

        .btn-register i {
            font-size: 1.2rem;
        }

        .btn-register::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: left 0.5s ease;
        }

        .btn-register:hover::before {
            left: 100%;
        }

        .btn-register:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 30px var(--primary-shadow);
        }

        .btn-register:active {
            transform: translateY(0);
        }

        .btn-register:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }

        .btn-register .spinner {
            display: none;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(255,255,255,0.3);
            border-radius: 50%;
            border-top-color: #FFFFFF;
            animation: spin 0.8s ease-in-out infinite;
        }

        .btn-register.loading .spinner {
            display: inline-block;
        }

        .btn-register.loading .btn-text {
            display: none;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        .register-divider {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin: 2rem 0;
        }

        .register-divider::before,
        .register-divider::after {
            content: '';
            flex: 1;
            height: 1px;
            background: var(--gray-200);
        }

        .register-divider span {
            color: var(--gray-400);
            font-size: 0.9rem;
            white-space: nowrap;
        }

        .register-footer {
            text-align: center;
            margin-top: 2rem;
            color: var(--gray-600);
            font-size: 0.9rem;
        }

        .register-footer a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 600;
        }

        .register-footer a i {
            margin-right: 0.3rem;
        }

        .register-footer a:hover {
            text-decoration: underline;
        }

        .register-footer .home-link {
            display: block;
            margin-top: 0.8rem;
            color: var(--gray-600);
        }

        .register-footer .home-link a {
            color: var(--primary);
            font-weight: 500;
        }

        .register-footer .home-link a i {
            margin-right: 0.3rem;
        }

        .alert {
            padding: 1rem;
            border-radius: var(--radius-sm);
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.8rem;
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

        .username-suggestion {
            font-size: 0.8rem;
            color: var(--gray-400);
            margin-top: 0.3rem;
        }

        .username-suggestion i {
            margin-right: 0.3rem;
        }

        .username-suggestion span {
            color: var(--primary);
            cursor: pointer;
            font-weight: 500;
        }

        .username-suggestion span:hover {
            text-decoration: underline;
        }

        /* Success animation */
        .success-animation {
            text-align: center;
            padding: 2rem 0;
        }

        .success-animation .checkmark-wrapper {
            display: inline-block;
            background: var(--primary-gradient);
            padding: 1.5rem;
            border-radius: 50%;
            margin-bottom: 1rem;
            animation: bounceIn 0.6s ease-out;
            box-shadow: 0 10px 30px var(--primary-shadow);
        }

        .success-animation .checkmark {
            font-size: 3rem;
            display: block;
            color: var(--white);
        }

        @keyframes bounceIn {
            0% {
                transform: scale(0) rotate(-10deg);
                opacity: 0;
            }
            50% {
                transform: scale(1.2) rotate(5deg);
            }
            100% {
                transform: scale(1) rotate(0);
                opacity: 1;
            }
        }

        .success-animation h2 {
            margin-top: 1rem;
            color: #2E7D32;
            font-weight: 700;
        }

        .success-animation p {
            color: var(--gray-600);
        }

        .success-animation .redirect-timer {
            margin-top: 1rem;
            color: var(--gray-400);
            font-size: 0.9rem;
        }

        .success-animation .redirect-timer i {
            margin-right: 0.3rem;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .register-container {
                padding: 2rem;
                border-radius: var(--radius);
            }
            .register-header h1 {
                font-size: 1.8rem;
            }
            .form-group input,
            .form-group select {
                padding: 0.8rem 1rem 0.8rem 2.8rem;
                font-size: 0.95rem;
            }
            body {
                padding: 1rem;
            }
        }

        @media (max-width: 480px) {
            .register-container {
                padding: 1.5rem;
                border-radius: 16px;
            }
            .register-header .logo-wrapper {
                padding: 0.8rem;
            }
            .register-header .logo-icon {
                font-size: 2rem;
            }
            .register-header h1 {
                font-size: 1.5rem;
            }
            body {
                padding: 0.5rem;
            }
            .btn-register {
                font-size: 1rem;
                padding: 0.9rem;
            }
        }
    </style>
</head>
<body>
    <div class="register-container">
        <?php if ($success): ?>
            <!-- Success Message -->
            <div class="success-animation">
                <div class="checkmark-wrapper">
                    <i class="fas fa-check checkmark"></i>
                </div>
                <h2>Account Created Successfully!</h2>
                <p>Welcome to RayTube! Your account has been created and you're now logged in.</p>
                <div class="redirect-timer">
                    <i class="fas fa-spinner fa-spin"></i> Redirecting to homepage...
                </div>
            </div>
            <script>
                let countdown = 2;
                const timer = setInterval(() => {
                    countdown--;
                    if (countdown <= 0) {
                        clearInterval(timer);
                        window.location.href = 'index.php?welcome=1';
                    }
                }, 1000);
            </script>
        <?php else: ?>
            <!-- Registration Form -->
            <div class="register-header">
                <div class="logo-wrapper">
                    <i class="fas fa-play logo-icon"></i>
                </div>
                <h1>Create <span class="highlight">Account</span></h1>
                <p>Join RayTube and start sharing your amazing videos with the world</p>
            </div>

            <?php if (isset($errors['general'])): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-times-circle alert-icon"></i>
                    <div class="alert-text">
                        <strong>Registration Failed</strong>
                        <?= htmlspecialchars($errors['general']) ?>
                    </div>
                </div>
            <?php endif; ?>

            <form method="POST" action="" id="registerForm" novalidate>
                <!-- Username -->
                <div class="form-group <?= hasError('username') ?>">
                    <label for="username">
                        <i class="fas fa-user"></i> Username <span class="required">*</span>
                    </label>
                    <div class="input-wrapper">
                        <i class="fas fa-user input-icon"></i>
                        <input 
                            type="text" 
                            id="username" 
                            name="username" 
                            placeholder="Choose a unique username"
                            value="<?= htmlspecialchars(old('username')) ?>"
                            required
                            minlength="3"
                            maxlength="50"
                            pattern="[a-zA-Z0-9_]+"
                            autofocus
                        >
                    </div>
                    <div class="username-suggestion" id="usernameSuggestion"></div>
                    <?= showError('username') ?>
                </div>

                <!-- Email -->
                <div class="form-group <?= hasError('email') ?>">
                    <label for="email">
                        <i class="fas fa-envelope"></i> Email Address <span class="required">*</span>
                    </label>
                    <div class="input-wrapper">
                        <i class="fas fa-envelope input-icon"></i>
                        <input 
                            type="email" 
                            id="email" 
                            name="email" 
                            placeholder="Enter your email address"
                            value="<?= htmlspecialchars(old('email')) ?>"
                            required
                        >
                    </div>
                    <?= showError('email') ?>
                </div>

                <!-- Full Name -->
                <div class="form-group">
                    <label for="full_name">
                        <i class="fas fa-id-card"></i> Full Name
                    </label>
                    <div class="input-wrapper">
                        <i class="fas fa-id-card input-icon"></i>
                        <input 
                            type="text" 
                            id="full_name" 
                            name="full_name" 
                            placeholder="Enter your full name (optional)"
                            value="<?= htmlspecialchars(old('full_name')) ?>"
                        >
                    </div>
                </div>

                <!-- Channel Name -->
                <div class="form-group <?= hasError('channel_name') ?>">
                    <label for="channel_name">
                        <i class="fas fa-tv"></i> Channel Name <span class="required">*</span>
                    </label>
                    <div class="input-wrapper">
                        <i class="fas fa-tv input-icon"></i>
                        <input 
                            type="text" 
                            id="channel_name" 
                            name="channel_name" 
                            placeholder="Your channel name"
                            value="<?= htmlspecialchars(old('channel_name')) ?>"
                            required
                            minlength="3"
                        >
                    </div>
                    <?= showError('channel_name') ?>
                </div>

                <!-- Password -->
                <div class="form-group <?= hasError('password') ?>">
                    <label for="password">
                        <i class="fas fa-lock"></i> Password <span class="required">*</span>
                    </label>
                    <div class="input-wrapper">
                        <i class="fas fa-lock input-icon"></i>
                        <input 
                            type="password" 
                            id="password" 
                            name="password" 
                            placeholder="Create a strong password"
                            required
                            minlength="8"
                        >
                        <button type="button" class="toggle-password" onclick="togglePassword('password')">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                    <div class="password-strength" id="passwordStrength">
                        <div class="strength-bar">
                            <div class="strength-fill" id="strengthFill"></div>
                        </div>
                        <span class="strength-text" id="strengthText">
                            <i class="fas fa-info-circle"></i> Enter a strong password (8+ characters)
                        </span>
                    </div>
                    <?= showError('password') ?>
                </div>

                <!-- Confirm Password -->
                <div class="form-group <?= hasError('confirm_password') ?>">
                    <label for="confirm_password">
                        <i class="fas fa-check-circle"></i> Confirm Password <span class="required">*</span>
                    </label>
                    <div class="input-wrapper">
                        <i class="fas fa-check-circle input-icon"></i>
                        <input 
                            type="password" 
                            id="confirm_password" 
                            name="confirm_password" 
                            placeholder="Confirm your password"
                            required
                        >
                        <button type="button" class="toggle-password" onclick="togglePassword('confirm_password')">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                    <?= showError('confirm_password') ?>
                </div>

                <!-- Terms -->
                <div class="form-group <?= hasError('agree_terms') ?>">
                    <div class="checkbox-group">
                        <input type="checkbox" id="agree_terms" name="agree_terms" required>
                        <label for="agree_terms">
                            I agree to the 
                            <a href="#" onclick="return false;">Terms of Service</a> 
                            and 
                            <a href="#" onclick="return false;">Privacy Policy</a>
                        </label>
                    </div>
                    <?= showError('agree_terms') ?>
                </div>

                <!-- Submit Button -->
                <button type="submit" class="btn-register" id="registerBtn">
                    <span class="spinner"></span>
                    <span class="btn-text"><i class="fas fa-user-plus"></i> Create Account</span>
                </button>

                <!-- Divider -->
                <div class="register-divider">
                    <span>or continue with</span>
                </div>

                <div class="register-footer">
                    <div>Already have an account? <a href="login.php"><i class="fas fa-sign-in-alt"></i> Sign In</a></div>
                    <div class="home-link">
                        <a href="home.php"><i class="fas fa-arrow-left"></i> Back to Home</a>
                    </div>
                </div>
            </form>
        <?php endif; ?>
    </div>

    <script>
        // Toggle password visibility
        function togglePassword(fieldId) {
            const field = document.getElementById(fieldId);
            const toggleBtn = field.parentElement.querySelector('.toggle-password');
            const icon = toggleBtn.querySelector('i');
            
            if (field.type === 'password') {
                field.type = 'text';
                icon.className = 'fas fa-eye-slash';
            } else {
                field.type = 'password';
                icon.className = 'fas fa-eye';
            }
        }

        // Password strength checker
        function checkPasswordStrength(password) {
            const strengthBar = document.getElementById('strengthFill');
            const strengthText = document.getElementById('strengthText');
            
            let strength = 0;
            let message = '';
            let color = '';
            let icon = '';
            
            if (password.length >= 8) strength += 1;
            if (password.length >= 12) strength += 1;
            if (/[A-Z]/.test(password)) strength += 1;
            if (/[a-z]/.test(password)) strength += 1;
            if (/[0-9]/.test(password)) strength += 1;
            if (/[^a-zA-Z0-9]/.test(password)) strength += 1;
            
            if (password.length === 0) {
                message = 'Enter a strong password (8+ characters)';
                color = '#E5E5E5';
                strength = 0;
                icon = 'fa-info-circle';
            } else if (strength <= 2) {
                message = 'Weak password';
                color = '#DC3545';
                icon = 'fa-exclamation-circle';
            } else if (strength <= 4) {
                message = 'Fair password';
                color = '#FFA500';
                icon = 'fa-exclamation-triangle';
            } else if (strength <= 6) {
                message = 'Good password';
                color = '#4CAF50';
                icon = 'fa-check-circle';
            } else {
                message = 'Strong password';
                color = '#00b894';
                icon = 'fa-shield-alt';
            }
            
            const percentage = (strength / 7) * 100;
            strengthBar.style.width = percentage + '%';
            strengthBar.style.background = color;
            strengthText.innerHTML = `<i class="fas ${icon}"></i> ${message}`;
            strengthText.style.color = color;
        }

        // Username availability checker with suggestions
        document.getElementById('username').addEventListener('input', function() {
            const username = this.value;
            const suggestionBox = document.getElementById('usernameSuggestion');
            
            if (username.length >= 3) {
                fetch('api/check-username.php?username=' + encodeURIComponent(username))
                    .then(response => response.json())
                    .then(data => {
                        if (data.available) {
                            suggestionBox.innerHTML = '<i class="fas fa-check-circle" style="color: #2E7D32;"></i> Username is available';
                            suggestionBox.style.color = '#2E7D32';
                        } else {
                            suggestionBox.innerHTML = '<i class="fas fa-times-circle" style="color: #DC3545;"></i> Username is taken. Try: ' + 
                                data.suggestions.map(s => `<span onclick="document.getElementById('username').value='${s}'">${s}</span>`).join(', ');
                            suggestionBox.style.color = '#DC3545';
                        }
                    })
                    .catch(() => {});
            } else {
                suggestionBox.innerHTML = '';
            }
        });

        // Auto-generate channel name from username
        document.getElementById('username').addEventListener('blur', function() {
            const channelName = document.getElementById('channel_name');
            if (!channelName.value && this.value) {
                channelName.value = this.value + "'s Channel";
            }
        });

        // Form validation on submit
        document.getElementById('registerForm').addEventListener('submit', function(e) {
            const password = document.getElementById('password').value;
            const confirm = document.getElementById('confirm_password').value;
            
            if (password !== confirm) {
                e.preventDefault();
                alert('Passwords do not match!');
                return false;
            }
            
            const terms = document.getElementById('agree_terms');
            if (!terms.checked) {
                e.preventDefault();
                alert('Please agree to the Terms of Service');
                return false;
            }
            
            const btn = document.getElementById('registerBtn');
            btn.classList.add('loading');
            btn.disabled = true;
        });

        // Password match validation on confirm password field
        document.getElementById('confirm_password').addEventListener('input', function() {
            const password = document.getElementById('password').value;
            const confirm = this.value;
            const errorDiv = this.parentElement.parentElement.querySelector('.error-message');
            
            if (confirm && password !== confirm) {
                if (!errorDiv) {
                    const span = document.createElement('span');
                    span.className = 'error-message';
                    span.innerHTML = '<i class="fas fa-exclamation-circle"></i> Passwords do not match';
                    this.parentElement.parentElement.appendChild(span);
                }
                this.style.borderColor = '#DC3545';
            } else {
                if (errorDiv) errorDiv.remove();
                this.style.borderColor = '';
            }
        });

        // Real-time password strength
        document.getElementById('password').addEventListener('input', function() {
            checkPasswordStrength(this.value);
            const confirm = document.getElementById('confirm_password').value;
            if (confirm) {
                const event = new Event('input');
                document.getElementById('confirm_password').dispatchEvent(event);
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
    </script>
</body>
</html>