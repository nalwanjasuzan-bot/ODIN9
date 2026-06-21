<?php
/**
 * ODIN9 - Multi-Sport Analytics Platform
 * Reset Password Page
 * Version: 1.0.0
 * 
 * This page handles password reset using a token.
 */

// Load configuration
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/sports_helper.php';

// Set page title
$pageTitle = 'Reset Password';

// Redirect if already logged in
if (isLoggedIn()) {
    header('Location: /user-dashboard.php');
    exit;
}

$error = '';
$success = '';
$token = isset($_GET['token']) ? sanitize($_GET['token']) : '';
$user = null;

// Validate token
if (!empty($token)) {
    $user = User::getByResetToken($token);
    if (!$user) {
        $error = 'Invalid or expired password reset token. Please request a new one.';
    }
}

// Handle password reset form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $user) {
    // Verify CSRF token
    if (!verifyCsrf()) {
        $error = 'Invalid security token. Please try again.';
    } else {
        $password = isset($_POST['password']) ? $_POST['password'] : '';
        $passwordConfirm = isset($_POST['password_confirm']) ? $_POST['password_confirm'] : '';
        
        // Validate password
        if (empty($password) || empty($passwordConfirm)) {
            $error = 'Please enter and confirm your new password.';
        } elseif (strlen($password) < 8) {
            $error = 'Password must be at least 8 characters long.';
        } elseif (!preg_match('/[A-Z]/', $password)) {
            $error = 'Password must contain at least one uppercase letter.';
        } elseif (!preg_match('/[a-z]/', $password)) {
            $error = 'Password must contain at least one lowercase letter.';
        } elseif (!preg_match('/[0-9]/', $password)) {
            $error = 'Password must contain at least one number.';
        } elseif ($password !== $passwordConfirm) {
            $error = 'Passwords do not match.';
        } else {
            // Update password
            $user->setPassword($password);
            $user->clearResetToken();
            
            if ($user->save()) {
                $success = 'Your password has been successfully reset. You can now login with your new password.';
                
                // Log the password reset
                logMessage("Password reset successful for user: {$user->username}", 'info');
                
                // Redirect to login after 3 seconds
                header('Refresh: 3; url=/login.php');
            } else {
                $error = 'Failed to reset password. Please try again.';
            }
        }
    }
}

// Include header (without navbar for clean page)
require_once __DIR__ . '/../includes/header.php';
?>

<!-- ============================================================
RESET PASSWORD CONTENT
============================================================ -->
<div class="reset-password-container">
    <div class="container">
        <div class="reset-password-wrapper">
            
            <!-- Reset Password Card -->
            <div class="reset-password-card glass-panel">
                <div class="reset-password-header">
                    <div class="reset-password-logo">
                        <svg width="48" height="48" viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <circle cx="16" cy="16" r="14" stroke="#c8f064" stroke-width="2"/>
                            <path d="M16 2 L16 30 M2 16 L30 16 M8 8 L24 24 M24 8 L8 24" stroke="#c8f064" stroke-width="1.5" opacity="0.4"/>
                            <circle cx="16" cy="16" r="6" fill="#c8f064" opacity="0.2"/>
                            <circle cx="16" cy="16" r="3" fill="#c8f064"/>
                        </svg>
                        <span class="reset-password-brand">ODIN<span>9</span></span>
                    </div>
                    <h1 class="reset-password-title">Set New Password</h1>
                    <p class="reset-password-subtitle">
                        <?php if ($user): ?>
                            Enter your new password for <strong><?php echo htmlspecialchars($user->email); ?></strong>
                        <?php else: ?>
                            Please provide a valid reset token.
                        <?php endif; ?>
                    </p>
                </div>
                
                <?php if ($error && !$user): ?>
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
                
                <?php if ($user && !$success): ?>
                    <form method="POST" action="" class="reset-password-form">
                        <?php echo csrfField(); ?>
                        <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
                        
                        <?php if ($error): ?>
                            <div class="alert alert-error">
                                <i class="fas fa-exclamation-circle"></i>
                                <span><?php echo htmlspecialchars($error); ?></span>
                            </div>
                        <?php endif; ?>
                        
                        <div class="form-group">
                            <label for="password" class="form-label">
                                <i class="fas fa-lock"></i>
                                New Password
                            </label>
                            <div class="password-input-wrapper">
                                <input type="password" 
                                       id="password" 
                                       name="password" 
                                       class="form-input" 
                                       placeholder="Create a strong password"
                                       required>
                                <button type="button" class="password-toggle" id="togglePassword" aria-label="Toggle password visibility">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                            <div class="password-requirements">
                                <div class="password-requirement" id="req-length">
                                    <i class="fas fa-circle"></i> At least 8 characters
                                </div>
                                <div class="password-requirement" id="req-uppercase">
                                    <i class="fas fa-circle"></i> One uppercase letter
                                </div>
                                <div class="password-requirement" id="req-lowercase">
                                    <i class="fas fa-circle"></i> One lowercase letter
                                </div>
                                <div class="password-requirement" id="req-number">
                                    <i class="fas fa-circle"></i> One number
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="password_confirm" class="form-label">
                                <i class="fas fa-check-circle"></i>
                                Confirm Password
                            </label>
                            <div class="password-input-wrapper">
                                <input type="password" 
                                       id="password_confirm" 
                                       name="password_confirm" 
                                       class="form-input" 
                                       placeholder="Confirm your new password"
                                       required>
                                <button type="button" class="password-toggle" id="toggleConfirmPassword" aria-label="Toggle password visibility">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                        </div>
                        
                        <button type="submit" class="btn btn-primary btn-block btn-lg">
                            <i class="fas fa-key"></i>
                            Reset Password
                        </button>
                    </form>
                    
                    <div class="reset-password-footer">
                        <p><a href="/login.php"><i class="fas fa-arrow-left"></i> Back to Login</a></p>
                    </div>
                <?php elseif (!$user && !$error): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-circle"></i>
                        <span>Invalid or missing reset token. Please <a href="/forgot-password.php">request a new password reset</a>.</span>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Help Sidebar -->
            <div class="reset-password-help">
                <div class="help-item">
                    <div class="help-icon" style="background: rgba(72, 187, 120, 0.15);">
                        <i class="fas fa-shield-alt" style="color: #48BB78;"></i>
                    </div>
                    <div class="help-content">
                        <h4>Secure Password</h4>
                        <p>Use a strong, unique password that you don't use elsewhere.</p>
                    </div>
                </div>
                <div class="help-item">
                    <div class="help-icon" style="background: rgba(200, 240, 100, 0.15);">
                        <i class="fas fa-clock" style="color: #c8f064;"></i>
                    </div>
                    <div class="help-content">
                        <h4>Link Expired?</h4>
                        <p>If your link has expired, <a href="/forgot-password.php">request a new one</a>.</p>
                    </div>
                </div>
                <div class="help-item">
                    <div class="help-icon" style="background: rgba(159, 122, 234, 0.15);">
                        <i class="fas fa-key" style="color: #9F7AEA;"></i>
                    </div>
                    <div class="help-content">
                        <h4>Password Requirements</h4>
                        <p>Minimum 8 characters with uppercase, lowercase, and numbers.</p>
                    </div>
                </div>
            </div>
            
        </div>
    </div>
</div>

<style>
/* Reset Password Styles */
.reset-password-container {
    min-height: calc(100vh - 64px);
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 40px 20px;
}

.reset-password-wrapper {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 48px;
    max-width: 1000px;
    width: 100%;
    align-items: start;
}

.reset-password-card {
    padding: 40px;
    border-radius: 16px;
    background: rgba(10, 14, 26, 0.8);
    backdrop-filter: blur(20px);
    border: 1px solid rgba(200, 240, 100, 0.06);
}

.reset-password-header {
    text-align: center;
    margin-bottom: 32px;
}

.reset-password-logo {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 12px;
    margin-bottom: 16px;
}

.reset-password-brand {
    font-family: 'Space Grotesk', sans-serif;
    font-size: 28px;
    font-weight: 700;
    color: #e8edf5;
}

.reset-password-brand span {
    color: #c8f064;
}

.reset-password-title {
    font-family: 'Space Grotesk', sans-serif;
    font-size: 24px;
    font-weight: 700;
    color: #e8edf5;
    margin: 0 0 4px;
}

.reset-password-subtitle {
    color: rgba(232, 237, 245, 0.4);
    font-size: 14px;
    margin: 0;
}

.reset-password-subtitle strong {
    color: #c8f064;
}

/* Form Styles */
.reset-password-form {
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

.password-requirements {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 4px 16px;
    font-size: 12px;
    color: rgba(232, 237, 245, 0.3);
    margin-top: 4px;
}

.password-requirement {
    display: flex;
    align-items: center;
    gap: 6px;
    transition: color 0.3s ease;
}

.password-requirement.valid {
    color: #48BB78;
}

.password-requirement.valid i {
    color: #48BB78;
}

.password-requirement i {
    font-size: 6px;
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

.alert-error a {
    color: #c8f064;
}

.alert-success {
    background: rgba(72, 187, 120, 0.1);
    border: 1px solid rgba(72, 187, 120, 0.2);
    color: #48BB78;
}

/* Footer */
.reset-password-footer {
    margin-top: 24px;
    text-align: center;
}

.reset-password-footer p {
    font-size: 14px;
    color: rgba(232, 237, 245, 0.4);
    margin: 4px 0;
}

.reset-password-footer a {
    color: #c8f064;
    text-decoration: none;
    font-weight: 500;
}

.reset-password-footer a:hover {
    text-decoration: underline;
}

/* Help Sidebar */
.reset-password-help {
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

.help-item a {
    color: #c8f064;
    text-decoration: none;
}

.help-item a:hover {
    text-decoration: underline;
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
    .reset-password-wrapper {
        grid-template-columns: 1fr;
        gap: 32px;
    }
    
    .reset-password-help {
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
    .reset-password-card {
        padding: 24px;
    }
    
    .reset-password-title {
        font-size: 20px;
    }
    
    .password-requirements {
        grid-template-columns: 1fr;
    }
    
    .reset-password-help {
        flex-direction: column;
    }
    
    .help-item {
        min-width: unset;
    }
}

@media (max-width: 480px) {
    .reset-password-container {
        padding: 20px 12px;
    }
    
    .reset-password-card {
        padding: 20px;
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
    
    // Toggle confirm password visibility
    const toggleConfirmBtn = document.getElementById('toggleConfirmPassword');
    const confirmInput = document.getElementById('password_confirm');
    
    if (toggleConfirmBtn && confirmInput) {
        toggleConfirmBtn.addEventListener('click', function() {
            const type = confirmInput.getAttribute('type') === 'password' ? 'text' : 'password';
            confirmInput.setAttribute('type', type);
            this.querySelector('i').classList.toggle('fa-eye');
            this.querySelector('i').classList.toggle('fa-eye-slash');
        });
    }
    
    // Password strength validation
    const password = document.getElementById('password');
    const requirements = {
        length: document.getElementById('req-length'),
        uppercase: document.getElementById('req-uppercase'),
        lowercase: document.getElementById('req-lowercase'),
        number: document.getElementById('req-number')
    };
    
    if (password) {
        password.addEventListener('input', function() {
            const val = this.value;
            
            // Length check
            if (val.length >= 8) {
                requirements.length.classList.add('valid');
            } else {
                requirements.length.classList.remove('valid');
            }
            
            // Uppercase check
            if (/[A-Z]/.test(val)) {
                requirements.uppercase.classList.add('valid');
            } else {
                requirements.uppercase.classList.remove('valid');
            }
            
            // Lowercase check
            if (/[a-z]/.test(val)) {
                requirements.lowercase.classList.add('valid');
            } else {
                requirements.lowercase.classList.remove('valid');
            }
            
            // Number check
            if (/[0-9]/.test(val)) {
                requirements.number.classList.add('valid');
            } else {
                requirements.number.classList.remove('valid');
            }
        });
    }
});
</script>

<?php
// Include footer
require_once __DIR__ . '/../includes/footer.php';
?>