<?php
/**
 * ODIN9 - Multi-Sport Analytics Platform
 * Registration Page
 * Version: 1.0.0
 * 
 * This page handles new user registration.
 */

// Load configuration
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/sports_helper.php';

// Set page title
$pageTitle = 'Register';

// Redirect if already logged in
if (isLoggedIn()) {
    header('Location: /user-dashboard.php');
    exit;
}

$error = '';
$success = '';
$formData = [];

// Handle registration form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!verifyCsrf()) {
        $error = 'Invalid security token. Please try again.';
    } else {
        // Get form data
        $username = isset($_POST['username']) ? trim($_POST['username']) : '';
        $email = isset($_POST['email']) ? trim($_POST['email']) : '';
        $password = isset($_POST['password']) ? $_POST['password'] : '';
        $passwordConfirm = isset($_POST['password_confirm']) ? $_POST['password_confirm'] : '';
        $firstName = isset($_POST['first_name']) ? trim($_POST['first_name']) : '';
        $lastName = isset($_POST['last_name']) ? trim($_POST['last_name']) : '';
        $terms = isset($_POST['terms']) ? true : false;
        
        // Store form data for repopulation
        $formData = [
            'username' => $username,
            'email' => $email,
            'first_name' => $firstName,
            'last_name' => $lastName
        ];
        
        // Validate inputs
        if (empty($username) || empty($email) || empty($password) || empty($passwordConfirm)) {
            $error = 'Please fill in all required fields.';
        } elseif (strlen($username) < 3) {
            $error = 'Username must be at least 3 characters long.';
        } elseif (strlen($username) > 50) {
            $error = 'Username must be less than 50 characters.';
        } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
            $error = 'Username can only contain letters, numbers, and underscores.';
        } elseif (!isValidEmail($email)) {
            $error = 'Please enter a valid email address.';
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
        } elseif (!$terms) {
            $error = 'You must agree to the Terms of Service.';
        } else {
            // Check if username already exists
            if (User::usernameExists($username)) {
                $error = 'Username already taken. Please choose another.';
            } elseif (User::emailExists($email)) {
                $error = 'Email already registered. Please use another email or login.';
            } else {
                // Create new user
                $user = new User();
                $user->username = $username;
                $user->email = $email;
                $user->setPassword($password);
                $user->first_name = $firstName;
                $user->last_name = $lastName;
                $user->role = 'user';
                $user->is_active = true;
                $user->is_verified = false;
                $user->verification_token = bin2hex(random_bytes(32));
                $user->preferences = [
                    'theme' => 'dark',
                    'notifications' => true,
                    'favorite_sports' => []
                ];
                
                if ($user->save()) {
                    // Send verification email (placeholder)
                    // In production, this would send an actual email
                    // sendVerificationEmail($user->email, $user->verification_token);
                    
                    $success = 'Registration successful! Please check your email to verify your account.';
                    
                    // Auto-login after registration (optional - uncomment to enable)
                    // loginUser($user->toArray(), false);
                    // header('Location: /user-dashboard.php');
                    // exit;
                    
                    // Clear form data
                    $formData = [];
                    
                    // Redirect to login after 3 seconds
                    header('Refresh: 3; url=/login.php');
                } else {
                    $error = 'Registration failed. Please try again later.';
                }
            }
        }
    }
}

// Include header (without navbar for clean registration page)
require_once __DIR__ . '/../includes/header.php';
?>

<!-- ============================================================
REGISTER CONTENT
============================================================ -->
<div class="register-container">
    <div class="container">
        <div class="register-wrapper">
            
            <!-- Registration Card -->
            <div class="register-card glass-panel">
                <div class="register-header">
                    <div class="register-logo">
                        <svg width="48" height="48" viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <circle cx="16" cy="16" r="14" stroke="#c8f064" stroke-width="2"/>
                            <path d="M16 2 L16 30 M2 16 L30 16 M8 8 L24 24 M24 8 L8 24" stroke="#c8f064" stroke-width="1.5" opacity="0.4"/>
                            <circle cx="16" cy="16" r="6" fill="#c8f064" opacity="0.2"/>
                            <circle cx="16" cy="16" r="3" fill="#c8f064"/>
                        </svg>
                        <span class="register-brand">ODIN<span>9</span></span>
                    </div>
                    <h1 class="register-title">Create Account</h1>
                    <p class="register-subtitle">Start your AI sports analytics journey today</p>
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
                
                <form method="POST" action="" class="register-form" novalidate>
                    <?php echo csrfField(); ?>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="first_name" class="form-label">First Name</label>
                            <input type="text" 
                                   id="first_name" 
                                   name="first_name" 
                                   class="form-input" 
                                   placeholder="John"
                                   value="<?php echo htmlspecialchars($formData['first_name'] ?? ''); ?>">
                        </div>
                        <div class="form-group">
                            <label for="last_name" class="form-label">Last Name</label>
                            <input type="text" 
                                   id="last_name" 
                                   name="last_name" 
                                   class="form-input" 
                                   placeholder="Doe"
                                   value="<?php echo htmlspecialchars($formData['last_name'] ?? ''); ?>">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="username" class="form-label">
                            <i class="fas fa-user"></i>
                            Username
                        </label>
                        <input type="text" 
                               id="username" 
                               name="username" 
                               class="form-input" 
                               placeholder="Choose a unique username"
                               value="<?php echo htmlspecialchars($formData['username'] ?? ''); ?>"
                               required>
                        <small class="form-hint">3-50 characters, letters, numbers, and underscores only</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="email" class="form-label">
                            <i class="fas fa-envelope"></i>
                            Email Address
                        </label>
                        <input type="email" 
                               id="email" 
                               name="email" 
                               class="form-input" 
                               placeholder="you@example.com"
                               value="<?php echo htmlspecialchars($formData['email'] ?? ''); ?>"
                               required>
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
                                   placeholder="Confirm your password"
                                   required>
                            <button type="button" class="password-toggle" id="toggleConfirmPassword" aria-label="Toggle password visibility">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label class="checkbox-label">
                            <input type="checkbox" name="terms" value="1" 
                                   <?php echo isset($_POST['terms']) ? 'checked' : ''; ?>>
                            <span class="checkbox-custom"></span>
                            I agree to the <a href="/terms.php" target="_blank">Terms of Service</a> and 
                            <a href="/privacy.php" target="_blank">Privacy Policy</a>
                        </label>
                    </div>
                    
                    <button type="submit" class="btn btn-primary btn-block btn-lg">
                        <i class="fas fa-user-plus"></i>
                        Create Account
                    </button>
                </form>
                
                <div class="register-footer">
                    <p>Already have an account? <a href="/login.php">Sign In</a></p>
                    <p class="register-disclaimer">
                        <i class="fas fa-shield-alt"></i>
                        Your data is encrypted and secure
                    </p>
                </div>
            </div>
            
            <!-- Registration Benefits -->
            <div class="register-benefits">
                <h3>Why Join ODIN9?</h3>
                <div class="benefit-item">
                    <div class="benefit-icon" style="background: rgba(72, 187, 120, 0.15);">
                        <i class="fas fa-brain" style="color: #48BB78;"></i>
                    </div>
                    <div class="benefit-content">
                        <h4>AI-Powered Predictions</h4>
                        <p>Get accurate AI predictions across all major sports</p>
                    </div>
                </div>
                <div class="benefit-item">
                    <div class="benefit-icon" style="background: rgba(200, 240, 100, 0.15);">
                        <i class="fas fa-chart-line" style="color: #c8f064;"></i>
                    </div>
                    <div class="benefit-content">
                        <h4>Real-Time Analytics</h4>
                        <p>Live scores, stats, and betting insights</p>
                    </div>
                </div>
                <div class="benefit-item">
                    <div class="benefit-icon" style="background: rgba(159, 122, 234, 0.15);">
                        <i class="fas fa-wallet" style="color: #9F7AEA;"></i>
                    </div>
                    <div class="benefit-content">
                        <h4>Value Bets</h4>
                        <p>Identify profitable betting opportunities</p>
                    </div>
                </div>
                <div class="benefit-item">
                    <div class="benefit-icon" style="background: rgba(72, 187, 120, 0.15);">
                        <i class="fas fa-heart" style="color: #48BB78;"></i>
                    </div>
                    <div class="benefit-content">
                        <h4>Free to Start</h4>
                        <p>No credit card required. Upgrade anytime.</p>
                    </div>
                </div>
            </div>
            
        </div>
    </div>
</div>

<style>
/* Register Page Styles */
.register-container {
    min-height: calc(100vh - 64px);
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 40px 20px;
}

.register-wrapper {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 48px;
    max-width: 1100px;
    width: 100%;
    align-items: start;
}

.register-card {
    padding: 40px;
    border-radius: 16px;
    background: rgba(10, 14, 26, 0.8);
    backdrop-filter: blur(20px);
    border: 1px solid rgba(200, 240, 100, 0.06);
}

.register-header {
    text-align: center;
    margin-bottom: 32px;
}

.register-logo {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 12px;
    margin-bottom: 16px;
}

.register-brand {
    font-family: 'Space Grotesk', sans-serif;
    font-size: 28px;
    font-weight: 700;
    color: #e8edf5;
}

.register-brand span {
    color: #c8f064;
}

.register-title {
    font-family: 'Space Grotesk', sans-serif;
    font-size: 24px;
    font-weight: 700;
    color: #e8edf5;
    margin: 0 0 4px;
}

.register-subtitle {
    color: rgba(232, 237, 245, 0.4);
    font-size: 14px;
    margin: 0;
}

/* Form Styles */
.register-form {
    display: flex;
    flex-direction: column;
    gap: 16px;
}

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 16px;
}

.form-group {
    display: flex;
    flex-direction: column;
    gap: 4px;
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
    padding: 10px 14px;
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

.form-hint {
    font-size: 12px;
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

.alert-success {
    background: rgba(72, 187, 120, 0.1);
    border: 1px solid rgba(72, 187, 120, 0.2);
    color: #48BB78;
}

/* Checkbox */
.checkbox-label {
    display: flex;
    align-items: center;
    gap: 8px;
    color: rgba(232, 237, 245, 0.5);
    font-size: 13px;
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

.checkbox-label a {
    color: #c8f064;
    text-decoration: none;
}

.checkbox-label a:hover {
    text-decoration: underline;
}

/* Register Footer */
.register-footer {
    margin-top: 24px;
    text-align: center;
}

.register-footer p {
    font-size: 14px;
    color: rgba(232, 237, 245, 0.4);
    margin: 4px 0;
}

.register-footer a {
    color: #c8f064;
    text-decoration: none;
    font-weight: 500;
}

.register-footer a:hover {
    text-decoration: underline;
}

.register-disclaimer {
    margin-top: 12px;
    font-size: 12px;
    color: rgba(232, 237, 245, 0.2);
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
}

/* Register Benefits */
.register-benefits {
    display: flex;
    flex-direction: column;
    gap: 16px;
    padding-top: 60px;
}

.register-benefits h3 {
    font-size: 18px;
    font-weight: 600;
    color: #e8edf5;
    margin: 0 0 8px;
}

.benefit-item {
    display: flex;
    gap: 16px;
    padding: 14px 16px;
    border-radius: 10px;
    background: rgba(255, 255, 255, 0.02);
    border: 1px solid rgba(255, 255, 255, 0.03);
    transition: all 0.3s ease;
}

.benefit-item:hover {
    border-color: rgba(200, 240, 100, 0.08);
    transform: translateX(4px);
}

.benefit-icon {
    width: 40px;
    height: 40px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 16px;
    flex-shrink: 0;
}

.benefit-content h4 {
    font-size: 14px;
    font-weight: 600;
    color: #e8edf5;
    margin: 0 0 2px;
}

.benefit-content p {
    font-size: 13px;
    color: rgba(232, 237, 245, 0.3);
    margin: 0;
}

/* Responsive */
@media (max-width: 1024px) {
    .register-wrapper {
        grid-template-columns: 1fr;
        gap: 32px;
    }
    
    .register-benefits {
        flex-direction: row;
        flex-wrap: wrap;
        justify-content: center;
        padding-top: 0;
    }
    
    .benefit-item {
        flex: 1;
        min-width: 200px;
    }
}

@media (max-width: 768px) {
    .register-card {
        padding: 24px;
    }
    
    .register-title {
        font-size: 20px;
    }
    
    .form-row {
        grid-template-columns: 1fr;
    }
    
    .password-requirements {
        grid-template-columns: 1fr;
    }
    
    .register-benefits {
        flex-direction: column;
    }
    
    .benefit-item {
        min-width: unset;
    }
}

@media (max-width: 480px) {
    .register-container {
        padding: 20px 12px;
    }
    
    .register-card {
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