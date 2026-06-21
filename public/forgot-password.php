<?php
/**
 * ODIN9 - Multi-Sport Analytics Platform
 * Forgot Password Page
 * Version: 1.0.0
 * 
 * This page handles password reset requests.
 */

// Load configuration
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/sports_helper.php';

// Set page title
$pageTitle = 'Forgot Password';

// Redirect if already logged in
if (isLoggedIn()) {
    header('Location: /user-dashboard.php');
    exit;
}

$error = '';
$success = '';
$email = '';

// Handle forgot password form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!verifyCsrf()) {
        $error = 'Invalid security token. Please try again.';
    } else {
        $email = isset($_POST['email']) ? trim($_POST['email']) : '';
        
        if (empty($email)) {
            $error = 'Please enter your email address.';
        } elseif (!isValidEmail($email)) {
            $error = 'Please enter a valid email address.';
        } else {
            // Check rate limit
            $rateLimitKey = 'password_reset_' . $_SERVER['REMOTE_ADDR'];
            if (!checkRateLimit($rateLimitKey, 3, 3600)) { // 3 attempts per hour
                $error = 'Too many password reset attempts. Please try again later.';
            } else {
                // Check if user exists
                $user = User::getByEmail($email);
                
                if ($user) {
                    // Generate reset token
                    $token = $user->generateResetToken();
                    $user->save();
                    
                    // Send reset email (placeholder - would send actual email in production)
                    // sendPasswordResetEmail($user->email, $user->first_name, $token);
                    
                    $success = 'Password reset instructions have been sent to your email address.';
                    
                    // Log the reset request
                    logMessage("Password reset requested for: {$email}", 'info');
                    
                    // Clear form data
                    $email = '';
                    
                    // Redirect to login after 5 seconds
                    header('Refresh: 5; url=/login.php');
                } else {
                    // Don't reveal if email exists or not for security
                    $success = 'If an account exists with that email, password reset instructions have been sent.';
                }
            }
        }
    }
}

// Include header (without navbar for clean page)
require_once __DIR__ . '/../includes/header.php';
?>

<!-- ============================================================
FORGOT PASSWORD CONTENT
============================================================ -->
<div class="forgot-password-container">
    <div class="container">
        <div class="forgot-password-wrapper">
            
            <!-- Forgot Password Card -->
            <div class="forgot-password-card glass-panel">
                <div class="forgot-password-header">
                    <div class="forgot-password-logo">
                        <svg width="48" height="48" viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <circle cx="16" cy="16" r="14" stroke="#c8f064" stroke-width="2"/>
                            <path d="M16 2 L16 30 M2 16 L30 16 M8 8 L24 24 M24 8 L8 24" stroke="#c8f064" stroke-width="1.5" opacity="0.4"/>
                            <circle cx="16" cy="16" r="6" fill="#c8f064" opacity="0.2"/>
                            <circle cx="16" cy="16" r="3" fill="#c8f064"/>
                        </svg>
                        <span class="forgot-password-brand">ODIN<span>9</span></span>
                    </div>
                    <h1 class="forgot-password-title">Reset Password</h1>
                    <p class="forgot-password-subtitle">
                        Enter your email address and we'll send you a link to reset your password.
                    </p>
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
                
                <form method="POST" action="" class="forgot-password-form">
                    <?php echo csrfField(); ?>
                    
                    <div class="form-group">
                        <label for="email" class="form-label">
                            <i class="fas fa-envelope"></i>
                            Email Address
                        </label>
                        <input type="email" 
                               id="email" 
                               name="email" 
                               class="form-input" 
                               placeholder="Enter your email address"
                               value="<?php echo htmlspecialchars($email); ?>"
                               required 
                               autofocus>
                    </div>
                    
                    <button type="submit" class="btn btn-primary btn-block btn-lg">
                        <i class="fas fa-paper-plane"></i>
                        Send Reset Link
                    </button>
                </form>
                
                <div class="forgot-password-footer">
                    <p><a href="/login.php"><i class="fas fa-arrow-left"></i> Back to Login</a></p>
                    <p>Don't have an account? <a href="/register.php">Sign Up Free</a></p>
                </div>
            </div>
            
            <!-- Help Sidebar -->
            <div class="forgot-password-help">
                <div class="help-item">
                    <div class="help-icon" style="background: rgba(72, 187, 120, 0.15);">
                        <i class="fas fa-envelope" style="color: #48BB78;"></i>
                    </div>
                    <div class="help-content">
                        <h4>Check Your Email</h4>
                        <p>We'll send a password reset link to your email address.</p>
                    </div>
                </div>
                <div class="help-item">
                    <div class="help-icon" style="background: rgba(200, 240, 100, 0.15);">
                        <i class="fas fa-clock" style="color: #c8f064;"></i>
                    </div>
                    <div class="help-content">
                        <h4>Link Expires in 1 Hour</h4>
                        <p>For security, the reset link will expire after 1 hour.</p>
                    </div>
                </div>
                <div class="help-item">
                    <div class="help-icon" style="background: rgba(159, 122, 234, 0.15);">
                        <i class="fas fa-shield-alt" style="color: #9F7AEA;"></i>
                    </div>
                    <div class="help-content">
                        <h4>Secure & Private</h4>
                        <p>Your password is encrypted and never stored in plain text.</p>
                    </div>
                </div>
            </div>
            
        </div>
    </div>
</div>

<style>
/* Forgot Password Styles */
.forgot-password-container {
    min-height: calc(100vh - 64px);
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 40px 20px;
}

.forgot-password-wrapper {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 48px;
    max-width: 1000px;
    width: 100%;
    align-items: start;
}

.forgot-password-card {
    padding: 40px;
    border-radius: 16px;
    background: rgba(10, 14, 26, 0.8);
    backdrop-filter: blur(20px);
    border: 1px solid rgba(200, 240, 100, 0.06);
}

.forgot-password-header {
    text-align: center;
    margin-bottom: 32px;
}

.forgot-password-logo {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 12px;
    margin-bottom: 16px;
}

.forgot-password-brand {
    font-family: 'Space Grotesk', sans-serif;
    font-size: 28px;
    font-weight: 700;
    color: #e8edf5;
}

.forgot-password-brand span {
    color: #c8f064;
}

.forgot-password-title {
    font-family: 'Space Grotesk', sans-serif;
    font-size: 24px;
    font-weight: 700;
    color: #e8edf5;
    margin: 0 0 4px;
}

.forgot-password-subtitle {
    color: rgba(232, 237, 245, 0.4);
    font-size: 14px;
    margin: 0;
}

/* Form Styles */
.forgot-password-form {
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

/* Footer */
.forgot-password-footer {
    margin-top: 24px;
    text-align: center;
}

.forgot-password-footer p {
    font-size: 14px;
    color: rgba(232, 237, 245, 0.4);
    margin: 4px 0;
}

.forgot-password-footer a {
    color: #c8f064;
    text-decoration: none;
    font-weight: 500;
}

.forgot-password-footer a:hover {
    text-decoration: underline;
}

/* Help Sidebar */
.forgot-password-help {
    display: flex;
    flex-direction: column;
    gap: 20px;
    padding-top: 40px;
}

.help-item {
    display: flex;
    gap: 16px;
    padding: 16px;
    border-radius: 10px;
    background: rgba(255, 255, 255, 0.02);
    border: 1px solid rgba(255, 255, 255, 0.03);
    transition: all 0.3s ease;
}

.help-item:hover {
    border-color: rgba(200, 240, 100, 0.08);
    transform: translateX(4px);
}

.help-icon {
    width: 44px;
    height: 44px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
    flex-shrink: 0;
}

.help-content h4 {
    font-size: 14px;
    font-weight: 600;
    color: #e8edf5;
    margin: 0 0 2px;
}

.help-content p {
    font-size: 13px;
    color: rgba(232, 237, 245, 0.3);
    margin: 0;
}

/* Responsive */
@media (max-width: 1024px) {
    .forgot-password-wrapper {
        grid-template-columns: 1fr;
        gap: 32px;
    }
    
    .forgot-password-help {
        flex-direction: row;
        flex-wrap: wrap;
        justify-content: center;
        padding-top: 0;
    }
    
    .help-item {
        flex: 1;
        min-width: 200px;
    }
}

@media (max-width: 768px) {
    .forgot-password-card {
        padding: 24px;
    }
    
    .forgot-password-title {
        font-size: 20px;
    }
    
    .forgot-password-help {
        flex-direction: column;
    }
    
    .help-item {
        min-width: unset;
    }
}

@media (max-width: 480px) {
    .forgot-password-container {
        padding: 20px 12px;
    }
    
    .forgot-password-card {
        padding: 20px;
    }
}
</style>

<?php
// Include footer
require_once __DIR__ . '/../includes/footer.php';
?>