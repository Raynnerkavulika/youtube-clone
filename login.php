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

$error = '';
$email = '';
$success_message = '';

if (isset($_GET['logout']) && $_GET['logout'] === 'success') {
    $success_message = 'You have been successfully logged out.';
}
if (isset($_GET['registered']) && $_GET['registered'] === 'success') {
    $success_message = 'Account created successfully! Please login.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);
    
    if (empty($email)) {
        $error = 'Please enter your email or username';
    } elseif (empty($password)) {
        $error = 'Please enter your password';
    } else {
        $user = verifyUserLogin($email, $password);
        if ($user) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['channel_name'] = $user['channel_name'];
            
            if ($remember) {
                setcookie('remember_token', $user['id'] . '|' . hash('sha256', $user['password_hash']), time() + 86400 * 30, '/');
            }
            
            header('Location: index.php');
            exit;
        } else {
            $error = 'Invalid email or password';
        }
    }
}

function safeHtml($string) {
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In - RayTube</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        /* ===== TEAL ACCENTS + LIGHT BACKGROUND ===== */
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

        .login-container {
            background: var(--white);
            border-radius: var(--radius);
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.06);
            padding: 3rem;
            max-width: 460px;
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

        .login-header {
            text-align: center;
            margin-bottom: 2.5rem;
        }

        .login-header .logo-wrapper {
            display: inline-block;
            background: var(--primary-gradient);
            padding: 1rem 1.2rem;
            border-radius: 16px;
            margin-bottom: 1rem;
            box-shadow: 0 10px 30px var(--primary-shadow);
        }

        .login-header .logo-icon {
            font-size: 2.5rem;
            color: var(--white);
        }

        .login-header h1 {
            font-size: 2.2rem;
            font-weight: 800;
            color: var(--dark);
            margin-bottom: 0.3rem;
        }

        .login-header h1 .highlight {
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .login-header p {
            color: var(--gray-600);
            font-size: 1rem;
        }

        .login-header p a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 600;
        }

        .login-header p a:hover {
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

        .form-group label i {
            color: var(--primary);
            margin-right: 0.3rem;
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

        .form-group input {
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

        .form-group input:focus {
            outline: none;
            border-color: var(--primary);
            background: var(--white);
            box-shadow: 0 0 0 4px rgba(0, 184, 148, 0.08);
        }

        .form-group input.error {
            border-color: #DC3545;
            background: #FFF5F5;
        }

        .form-group input.error:focus {
            border-color: #DC3545;
            box-shadow: 0 0 0 4px rgba(220, 53, 69, 0.1);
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

        .form-options {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
            gap: 0.5rem;
        }

        .form-options .remember-me {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            cursor: pointer;
        }

        .form-options .remember-me input[type="checkbox"] {
            width: 18px;
            height: 18px;
            accent-color: var(--primary);
            cursor: pointer;
        }

        .form-options .remember-me label {
            font-size: 0.9rem;
            color: var(--gray-600);
            cursor: pointer;
        }

        .form-options .forgot-password {
            color: var(--gray-600);
            text-decoration: none;
            font-size: 0.9rem;
            transition: color 0.3s ease;
        }

        .form-options .forgot-password i {
            margin-right: 0.3rem;
        }

        .form-options .forgot-password:hover {
            color: var(--primary);
            text-decoration: underline;
        }

        .btn-login {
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
            position: relative;
            overflow: hidden;
            font-family: 'Inter', sans-serif;
        }

        .btn-login i {
            font-size: 1.2rem;
        }

        .btn-login::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: left 0.5s ease;
        }

        .btn-login:hover::before {
            left: 100%;
        }

        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 30px var(--primary-shadow);
        }

        .btn-login:active {
            transform: translateY(0);
        }

        .btn-login:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }

        .btn-login .spinner {
            display: none;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(255,255,255,0.3);
            border-radius: 50%;
            border-top-color: #FFFFFF;
            animation: spin 0.8s ease-in-out infinite;
        }

        .btn-login.loading .spinner {
            display: inline-block;
        }

        .btn-login.loading .btn-text {
            display: none;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        .login-divider {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin: 2rem 0;
        }

        .login-divider::before,
        .login-divider::after {
            content: '';
            flex: 1;
            height: 1px;
            background: var(--gray-200);
        }

        .login-divider span {
            color: var(--gray-400);
            font-size: 0.9rem;
            white-space: nowrap;
        }

        .social-login {
            display: flex;
            gap: 1rem;
        }

        .social-login button {
            flex: 1;
            padding: 0.8rem;
            border: 2px solid var(--gray-200);
            border-radius: var(--radius-sm);
            background: var(--white);
            cursor: pointer;
            font-size: 0.95rem;
            font-weight: 500;
            color: var(--dark);
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            font-family: 'Inter', sans-serif;
        }

        .social-login button i {
            font-size: 1.2rem;
        }

        .social-login button:hover {
            background: var(--gray-100);
            border-color: var(--gray-400);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        }

        .social-login button.google:hover {
            background: #FFF5F5;
            border-color: #DB4437;
        }

        .social-login button.google i {
            color: #DB4437;
        }

        .social-login button.github:hover {
            background: #F0F0F0;
            border-color: #333333;
        }

        .social-login button.github i {
            color: #333333;
        }

        .login-footer {
            text-align: center;
            margin-top: 2rem;
            color: var(--gray-600);
            font-size: 0.9rem;
        }

        .login-footer a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 600;
        }

        .login-footer a i {
            margin-right: 0.3rem;
        }

        .login-footer a:hover {
            text-decoration: underline;
        }

        /* Alerts */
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

        .password-hint {
            font-size: 0.8rem;
            color: var(--gray-400);
            margin-top: 0.3rem;
        }

        .password-hint i {
            margin-right: 0.3rem;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .login-container {
                padding: 2rem;
                border-radius: var(--radius);
            }
            .login-header h1 {
                font-size: 1.8rem;
            }
            .social-login {
                flex-direction: column;
            }
            .form-group input {
                padding: 0.8rem 1rem 0.8rem 2.8rem;
                font-size: 0.95rem;
            }
            body {
                padding: 1rem;
            }
        }

        @media (max-width: 480px) {
            .login-container {
                padding: 1.5rem;
                border-radius: 16px;
            }
            .login-header .logo-wrapper {
                padding: 0.8rem;
            }
            .login-header .logo-icon {
                font-size: 2rem;
            }
            .login-header h1 {
                font-size: 1.5rem;
            }
            body {
                padding: 0.5rem;
            }
            .btn-login {
                font-size: 1rem;
                padding: 0.9rem;
            }
            .form-options {
                flex-direction: column;
                align-items: stretch;
                gap: 0.8rem;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <!-- Header -->
        <div class="login-header">
            <div class="logo-wrapper">
                <i class="fas fa-play logo-icon"></i>
            </div>
            <h1>Welcome <span class="highlight">Back</span></h1>
            <p>Sign in to continue to <a href="index.php">RayTube</a></p>
        </div>

        <!-- Success Messages -->
        <?php if ($success_message): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle alert-icon"></i>
                <div class="alert-text">
                    <strong>Success!</strong>
                    <?= safeHtml($success_message) ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- Error Messages -->
        <?php if ($error): ?>
            <div class="alert alert-danger">
                <i class="fas fa-times-circle alert-icon"></i>
                <div class="alert-text">
                    <strong>Login Failed</strong>
                    <?= safeHtml($error) ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- Login Form -->
        <form method="POST" action="" id="loginForm" novalidate>
            <!-- Email/Username -->
            <div class="form-group">
                <label for="email">
                    <i class="fas fa-envelope"></i> Email or Username
                </label>
                <div class="input-wrapper">
                    <i class="fas fa-user input-icon"></i>
                    <input 
                        type="text" 
                        id="email" 
                        name="email" 
                        placeholder="Enter your email or username"
                        value="<?= safeHtml($email) ?>"
                        required
                        autofocus
                        class="<?= $error ? 'error' : '' ?>"
                    >
                </div>
            </div>

            <!-- Password -->
            <div class="form-group">
                <label for="password">
                    <i class="fas fa-lock"></i> Password
                </label>
                <div class="input-wrapper">
                    <i class="fas fa-lock input-icon"></i>
                    <input 
                        type="password" 
                        id="password" 
                        name="password" 
                        placeholder="Enter your password"
                        required
                        class="<?= $error ? 'error' : '' ?>"
                    >
                    <button type="button" class="toggle-password" onclick="togglePassword()">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>
                <div class="password-hint">
                    <i class="fas fa-info-circle"></i> Password must be at least 8 characters
                </div>
            </div>

            <!-- Options -->
            <div class="form-options">
                <label class="remember-me">
                    <input type="checkbox" name="remember" id="remember">
                    <label for="remember">Remember me</label>
                </label>
                <a href="#" class="forgot-password">
                    <i class="fas fa-key"></i> Forgot password?
                </a>
            </div>

            <!-- Submit Button -->
            <button type="submit" class="btn-login" id="loginBtn">
                <span class="spinner"></span>
                <span class="btn-text"><i class="fas fa-sign-in-alt"></i> Sign In</span>
            </button>

            <!-- Divider -->
            <div class="login-divider">
                <span>or continue with</span>
            </div>

            <!-- Social Login -->
            <div class="social-login">
                <button type="button" class="google" onclick="alert('Google login coming soon!')">
                    <i class="fab fa-google"></i> Google
                </button>
                <button type="button" class="github" onclick="alert('GitHub login coming soon!')">
                    <i class="fab fa-github"></i> GitHub
                </button>
            </div>

            <!-- Footer -->
            <div class="login-footer">
                <div>Don't have an account? <a href="register.php"><i class="fas fa-user-plus"></i> Create one now</a></div>
                <div style="margin-top: 0.8rem;">
                    <a href="home.php"><i class="fas fa-arrow-left"></i> Back to Home</a>
                </div>
            </div>
        </form>
    </div>

    <script>
        // Toggle password visibility
        function togglePassword() {
            const field = document.getElementById('password');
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

        // Form validation on submit
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            const email = document.getElementById('email').value.trim();
            const password = document.getElementById('password').value;
            
            if (!email) {
                e.preventDefault();
                alert('Please enter your email or username');
                document.getElementById('email').focus();
                return false;
            }
            
            if (!password) {
                e.preventDefault();
                alert('Please enter your password');
                document.getElementById('password').focus();
                return false;
            }
            
            if (password.length < 8) {
                e.preventDefault();
                alert('Password must be at least 8 characters');
                document.getElementById('password').focus();
                return false;
            }
            
            // Show loading state
            const btn = document.getElementById('loginBtn');
            btn.classList.add('loading');
            btn.disabled = true;
        });

        // Password validation on input
        document.getElementById('password').addEventListener('input', function() {
            const password = this.value;
            const hint = this.parentElement.parentElement.querySelector('.password-hint');
            
            if (password.length > 0 && password.length < 8) {
                hint.style.color = '#DC3545';
                hint.innerHTML = '<i class="fas fa-exclamation-circle"></i> Password must be at least 8 characters';
            } else if (password.length >= 8) {
                hint.style.color = '#2E7D32';
                hint.innerHTML = '<i class="fas fa-check-circle"></i> Password meets requirements';
            } else {
                hint.style.color = '#888888';
                hint.innerHTML = '<i class="fas fa-info-circle"></i> Password must be at least 8 characters';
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

        // Keyboard shortcut: Enter to submit
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') {
                const form = document.getElementById('loginForm');
                if (document.activeElement && document.activeElement.closest('form') === form) {
                    form.dispatchEvent(new Event('submit'));
                }
            }
        });

        console.log('🔐 Login page loaded – light theme with teal accents');
    </script>
</body>
</html>