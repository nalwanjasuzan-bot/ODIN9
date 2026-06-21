<?php
/**
 * ODIN9 - Multi-Sport Analytics Platform
 * Login Page
 * Version: 1.0.0
 * 
 * This page handles user authentication.
 */

// Load configuration
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/sports_helper.php';

// Set page title
$pageTitle = 'Login';

// Redirect if already logged in
if (isLoggedIn()) {
    header('Location: /user-dashboard.php');
    exit;
}

$error = '';
$success = '';

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!verifyCsrf()) {
        $error = 'Invalid security token. Please try again.';
    } else {
        $username = isset($_POST['username']) ? trim($_POST['username']) : '';
        $password = isset($_POST['password']) ? $_POST['password'] : '';
        $remember = isset($_POST['remember']) ? true : false;
        
        if (empty($username) || empty($password)) {
            $error = 'Please enter both username and password.';
        } else {
            // Check rate limit
            $rateLimitKey = 'login_' . $_SERVER['REMOTE_ADDR'];
            if (!checkRateLimit($rateLimitKey, 5, 300)) { // 5 attempts per 5 minutes
                $error = 'Too many login attempts. Please try again later.';
            } else {
                // Authenticate user
                $user = authenticateUser($username, $password);
                
                if ($user) {
                    // Check if user is active
                    if (!$user['is_active']) {
                        $error = 'Your account has been deactivated. Please contact support.';
                    } else {
                        // Login user
                        loginUser($user, $remember);
                        
                        // Redirect to intended URL or dashboard
                        $redirect = isset($_SESSION['intended_url']) ? $_SESSION['intended_url'] : '/user-dashboard.php';
                        unset($_SESSION['intended_url']);
                        
                        header('Location: ' . $redirect);
                        exit;
                    }
                } else {
                    $error = 'Invalid username or password.';
                }
            }
        }
    }
}

// Check for timeout message
$timeout = isset($_GET['timeout']) ? true : false;
if ($timeout) {
    $error = 'Your session has expired. Please login again.';
}

// Include header (without navbar for clean login page)
require_once __DIR__ . '/../includes/header.php';
?>

<!-- ============================================================
LOGIN CONTENT
============================================================ -->
<div class="login-container">
    <div class="container">
        <div class="login-wrapper">
            
            <!-- Login Card -->
            <div class="login-card glass-panel">
                <div class="login-header">
                    <div class="login-logo">
                        <svg width="48" height="48" viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <circle cx="16" cy="16" r="14" stroke="#c8f064" stroke-width="2"/>
                            <path d="M16 2 L16 30 M2 16 L30 16 M8 8 L24 24 M24 8 L8 24" stroke="#c8f064" stroke-width="1.5" opacity="0.4"/>
                            <circle cx="16" cy="16" r="6" fill="#c8f064" opacity="0.2"/>
                            <circle cx="16" cy="16" r="3" fill="#c8f064"/>
                        </svg>
                        <span class="login-brand">ODIN<span>9</span></span>
                    </div>
                    <h1 class="login-title">Welcome Back</h1>
                    <p class="login-subtitle">Sign in to access your AI sports analytics dashboard</p>
                </div>
                
                <?php if ($error): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-circle"></i>
                        <span><?php echo htmlspecialchars($error); ?></span>
                    </div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i>
                        <span><?php echo htmlspecialchars($success); ?></span>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="" class="login-form">
                    <?php echo csrfField(); ?>
                    
                    <div class="form-group">
                        <label for="username" class="form-label">
                            <i class="fas fa-user"></i>
                            Username or Email
                        </label>
                        <input type="text" 
                               id="username" 
                               name="username" 
                               class="form-input" 
                               placeholder="Enter your username or email"
                               value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>"
                               required 
                               autofocus>
                    </div>
                    
                    <div class="form-group">
                        <label for="password" class="form-label">
                            <i class="fas fa-lock"></i>
                            Password
                        </label>
                        <div class="password-input-wrapper">
                            <input type="password" 
                                   id="password" 
                                   name="password" 
                                   class="form-input" 
                                   placeholder="Enter your password"
                                   required>
                            <button type="button" class="password-toggle" id="togglePassword" aria-label="Toggle password visibility">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>
                    
                    <div class="form-options">
                        <label class="checkbox-label">
                            <input type="checkbox" name="remember" value="1" 
                                   <?php echo isset($_POST['remember']) ? 'checked' : ''; ?>>
                            <span class="checkbox-custom"></span>
                            Remember me
                        </label>
                        <a href="/reset-password.php" class="forgot-link">Forgot Password?</a>
                    </div>
                    
                    <button type="submit" class="btn btn-primary btn-block btn-lg">
                        <i class="fas fa-sign-in-alt"></i>
                        Sign In
                    </button>
                </form>
                
                <div class="login-footer">
                    <p>Don't have an account? <a href="/register.php">Sign Up Free</a></p>
                    <div class="login-divider">
                        <span>or</span>
                    </div>
                    <div class="social-login">
                        <button class="btn btn-outline btn-social" disabled>
                            <i class="fab fa-google"></i> Google
                        </button>
                        <button class="btn btn-outline btn-social" disabled>
                            <i class="fab fa-apple"></i> Apple
                        </button>
                    </div>
                    <p class="login-disclaimer">
                        <i class="fas fa-shield-alt"></i>
                        Your data is encrypted and secure
                    </p>
                </div>
            </div>
            
            <!-- Login Features -->
            <div class="login-features">
                <div class="feature-item">
                    <div class="feature-icon" style="background: rgba(72, 187, 120, 0.15);">
                        <i class="fas fa-brain" style="color: #48BB78;"></i>
                    </div>
                    <div class="feature-content">
                        <h4>AI-Powered Predictions</h4>
                        <p>Get accurate predictions powered by advanced machine learning</p>
                    </div>
                </div>
                <div class="feature-item">
                    <div class="feature-icon" style="background: rgba(200, 240, 100, 0.15);">
                        <i class="fas fa-chart-line" style="color: #c8f064;"></i>
                    </div>
                    <div class="feature-content">
                        <h4>Live Analytics</h4>
                        <p>Real-time sports data and betting insights across all major leagues</p>
                    </div>
                </div>
                <div class="feature-item">
                    <div class="feature-icon" style="background: rgba(159, 122, 234, 0.15);">
                        <i class="fas fa-shield-alt" style="color: #9F7AEA;"></i>
                    </div>
                    <div class="feature-content">
                        <h4>Secure & Private</h4>
                        <p>Your data is encrypted and never shared with third parties</p>
                    </div>
                </div>
            </div>
            
        </div>
    </div>
</div>

<style>
/* Login Page Styles */
.login-container {
    min-height: calc(100vh - 64px);
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 40px 20px;
}

.login-wrapper {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 48px;
    max-width: 1100px;
    width: 100%;
    align-items: start;
}

.login-card {
    padding: 40px;
    border-radius: 16px;
    background: rgba(10, 14, 26, 0.8);
    backdrop-filter: blur(20px);
    border: 1px solid rgba(200, 240, 100, 0.06);
}

.login-header {
    text-align: center;
    margin-bottom: 32px;
}

.login-logo {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 12px;
    margin-bottom: 16px;
}

.login-brand {
    font-family: 'Space Grotesk', sans-serif;
    font-size: 28px;
    font-weight: 700;
    color: #e8edf5;
}

.login-brand span {
    color: #c8f064;
}

.login-title {
    font-family: 'Space Grotesk', sans-serif;
    font-size: 24px;
    font-weight: 700;
    color: #e8edf5;
    margin: 0 0 4px;
}

.login-subtitle {
    color: rgba(232, 237, 245, 0.4);
    font-size: 14px;
    margin: 0;
}

/* Form Styles */
.login-form {
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.form-group {
    display: flex;
    flex-direction: column;
    gap: 6px;
}

.form-label {
    font-size: 13px;
    font-weight: 500;
    color: rgba(232, 237, 245, 0.6);
    display: flex;
    align-items: center;
    gap: 8px;
}

.form-label i {
    font-size: 14px;
    color: rgba(200, 240, 100, 0.4);
}

.form-input {
    padding: 12px 16px;
    border-radius: 8px;
    border: 1px solid rgba(255, 255, 255, 0.06);
    background: rgba(255, 255, 255, 0.04);
    color: #e8edf5;
    font-size: 14px;
    font-family: 'Inter', sans-serif;
    transition: all 0.3s ease;
    width: 100%;
}

.form-input:focus {
    outline: none;
    border-color: rgba(200, 240, 100, 0.3);
    box-shadow: 0 0 0 4px rgba(200, 240, 100, 0.05);
}

.form-input::placeholder {
    color: rgba(232, 237, 245, 0.2);
}

.password-input-wrapper {
    position: relative;
}

.password-input-wrapper .form-input {
    padding-right: 44px;
}

.password-toggle {
    position: absolute;
    right: 12px;
    top: 50%;
    transform: translateY(-50%);
    background: transparent;
    border: none;
    color: rgba(232, 237, 245, 0.3);
    cursor: pointer;
    padding: 4px;
    transition: color 0.3s ease;
}

.password-toggle:hover {
    color: rgba(232, 237, 245, 0.6);
}

.form-options {
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 13px;
}

.checkbox-label {
    display: flex;
    align-items: center;
    gap: 8px;
    color: rgba(232, 237, 245, 0.5);
    cursor: pointer;
}

.checkbox-label input[type="checkbox"] {
    display: none;
}

.checkbox-custom {
    width: 18px;
    height: 18px;
    border-radius: 4px;
    border: 1px solid rgba(255, 255, 255, 0.1);
    background: rgba(255, 255, 255, 0.03);
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.3s ease;
    flex-shrink: 0;
}

.checkbox-label input:checked + .checkbox-custom {
    background: rgba(200, 240, 100, 0.15);
    border-color: #c8f064;
}

.checkbox-label input:checked + .checkbox-custom::after {
    content: '✓';
    color: #c8f064;
    font-size: 12px;
}

.forgot-link {
    color: rgba(200, 240, 100, 0.5);
    text-decoration: none;
    transition: color 0.3s ease;
}

.forgot-link:hover {
    color: #c8f064;
}

/* Alerts */
.alert {
    padding: 12px 16px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 14px;
    margin-bottom: 16px;
}

.alert-error {
    background: rgba(252, 129, 129, 0.1);
    border: 1px solid rgba(252, 129, 129, 0.2);
    color: #FC8181;
}

.alert-success {
    background: rgba(72, 187, 120, 0.1);
    border: 1px solid rgba(72, 187, 120, 0.2);
    color: #48BB78;
}

/* Login Footer */
.login-footer {
    margin-top: 24px;
    text-align: center;
}

.login-footer p {
    font-size: 14px;
    color: rgba(232, 237, 245, 0.4);
    margin: 0;
}

.login-footer a {
    color: #c8f064;
    text-decoration: none;
    font-weight: 500;
}

.login-footer a:hover {
    text-decoration: underline;
}

.login-divider {
    display: flex;
    align-items: center;
    margin: 16px 0;
    color: rgba(232, 237, 245, 0.1);
    font-size: 12px;
}

.login-divider::before,
.login-divider::after {
    content: '';
    flex: 1;
    border-top: 1px solid rgba(255, 255, 255, 0.05);
}

.login-divider span {
    padding: 0 16px;
}

.social-login {
    display: flex;
    gap: 12px;
    justify-content: center;
}

.btn-social {
    flex: 1;
    justify-content: center;
}

.btn-social:disabled {
    opacity: 0.4;
    cursor: not-allowed;
}

.login-disclaimer {
    margin-top: 16px;
    font-size: 12px;
    color: rgba(232, 237, 245, 0.2);
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
}

/* Login Features */
.login-features {
    display: flex;
    flex-direction: column;
    gap: 24px;
    padding-top: 40px;
}

.feature-item {
    display: flex;
    gap: 16px;
    padding: 16px;
    border-radius: 10px;
    background: rgba(255, 255, 255, 0.02);
    border: 1px solid rgba(255, 255, 255, 0.03);
    transition: all 0.3s ease;
}

.feature-item:hover {
    border-color: rgba(200, 240, 100, 0.08);
    transform: translateX(4px);
}

.feature-icon {
    width: 44px;
    height: 44px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
    flex-shrink: 0;
}

.feature-content h4 {
    font-size: 14px;
    font-weight: 600;
    color: #e8edf5;
    margin: 0 0 2px;
}

.feature-content p {
    font-size: 13px;
    color: rgba(232, 237, 245, 0.3);
    margin: 0;
}

/* Responsive */
@media (max-width: 1024px) {
    .login-wrapper {
        grid-template-columns: 1fr;
        gap: 32px;
    }
    
    .login-features {
        flex-direction: row;
        flex-wrap: wrap;
        justify-content: center;
        padding-top: 0;
    }
    
    .feature-item {
        flex: 1;
        min-width: 200px;
    }
}

@media (max-width: 768px) {
    .login-card {
        padding: 24px;
    }
    
    .login-title {
        font-size: 20px;
    }
    
    .login-features {
        flex-direction: column;
    }
    
    .feature-item {
        min-width: unset;
    }
    
    .social-login {
        flex-direction: column;
    }
}

@media (max-width: 480px) {
    .login-container {
        padding: 20px 12px;
    }
    
    .login-card {
        padding: 20px;
    }
    
    .form-options {
        flex-direction: column;
        gap: 8px;
        align-items: flex-start;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Toggle password visibility
    const toggleBtn = document.getElementById('togglePassword');
    const passwordInput = document.getElementById('password');
    
    if (toggleBtn && passwordInput) {
        toggleBtn.addEventListener('click', function() {
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);
            this.querySelector('i').classList.toggle('fa-eye');
            this.querySelector('i').classList.toggle('fa-eye-slash');
        });
    }
    
    // Auto-focus username field
    const usernameInput = document.getElementById('username');
    if (usernameInput) {
        usernameInput.focus();
    }
});
</script>

<?php
// Include footer
require_once __DIR__ . '/../includes/footer.php';
?>