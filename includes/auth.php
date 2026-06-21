<?php
/**
 * ODIN9 - Multi-Sport Analytics Platform
 * Authentication Helpers
 * Version: 1.0.0
 * 
 * This file contains session management and authentication functions.
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    // Configure session settings
    if (defined('SESSION_NAME')) {
        session_name(SESSION_NAME);
    }
    
    // Set session cookie parameters
    $secure = defined('SESSION_SECURE') ? SESSION_SECURE : false;
    $httponly = defined('SESSION_HTTP_ONLY') ? SESSION_HTTP_ONLY : true;
    
    if (version_compare(PHP_VERSION, '7.3.0', '>=')) {
        session_set_cookie_params([
            'lifetime' => defined('SESSION_LIFETIME') ? SESSION_LIFETIME : 86400,
            'path' => defined('SESSION_PATH') ? SESSION_PATH : '/',
            'domain' => defined('SESSION_DOMAIN') ? SESSION_DOMAIN : '',
            'secure' => $secure,
            'httponly' => $httponly,
            'samesite' => defined('SESSION_SAME_SITE') ? SESSION_SAME_SITE : 'Lax'
        ]);
    } else {
        session_set_cookie_params(
            defined('SESSION_LIFETIME') ? SESSION_LIFETIME : 86400,
            defined('SESSION_PATH') ? SESSION_PATH : '/',
            defined('SESSION_DOMAIN') ? SESSION_DOMAIN : '',
            $secure,
            $httponly
        );
    }
    
    session_start();
}

// ============================================================
// 1. SESSION MANAGEMENT
// ============================================================

/**
 * Regenerate session ID for security
 * 
 * @param bool $deleteOld Delete old session data
 * @return void
 */
function regenerateSession($deleteOld = true) {
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id($deleteOld);
    }
}

/**
 * Set session variable
 * 
 * @param string $key Session key
 * @param mixed $value Value to store
 * @return void
 */
function setSession($key, $value) {
    $_SESSION[$key] = $value;
}

/**
 * Get session variable
 * 
 * @param string $key Session key
 * @param mixed $default Default value if key not found
 * @return mixed
 */
function getSession($key, $default = null) {
    return isset($_SESSION[$key]) ? $_SESSION[$key] : $default;
}

/**
 * Check if session variable exists
 * 
 * @param string $key Session key
 * @return bool
 */
function hasSession($key) {
    return isset($_SESSION[$key]);
}

/**
 * Delete session variable
 * 
 * @param string $key Session key
 * @return void
 */
function deleteSession($key) {
    unset($_SESSION[$key]);
}

/**
 * Destroy session completely
 * 
 * @return void
 */
function destroySession() {
    $_SESSION = [];
    
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params["path"],
            $params["domain"],
            $params["secure"],
            $params["httponly"]
        );
    }
    
    session_destroy();
}

// ============================================================
// 2. USER AUTHENTICATION
// ============================================================

/**
 * Authenticate user by credentials
 * 
 * @param string $username Username or email
 * @param string $password Plain password
 * @return array|false User data or false on failure
 */
function authenticateUser($username, $password) {
    global $db;
    
    try {
        // Check if username is email
        $field = filter_var($username, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';
        
        $stmt = $db->prepare("SELECT * FROM users WHERE {$field} = ? AND is_active = 1");
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        
        if (!$user) {
            logMessage("Login failed: User not found - {$username}", 'warning');
            return false;
        }
        
        // Verify password
        if (!password_verify($password, $user['password_hash'])) {
            logMessage("Login failed: Invalid password for user - {$username}", 'warning');
            return false;
        }
        
        // Check if password needs rehash
        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT, ['cost' => defined('PASSWORD_COST') ? PASSWORD_COST : 12])) {
            $newHash = password_hash($password, PASSWORD_DEFAULT, ['cost' => defined('PASSWORD_COST') ? PASSWORD_COST : 12]);
            $stmt = $db->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
            $stmt->execute([$newHash, $user['id']]);
        }
        
        // Update last login
        $stmt = $db->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
        $stmt->execute([$user['id']]);
        
        return $user;
        
    } catch (PDOException $e) {
        logMessage("Authentication error: " . $e->getMessage(), 'error');
        return false;
    }
}

/**
 * Login user and create session
 * 
 * @param array $user User data from database
 * @param bool $remember Remember user (extend session)
 * @return bool
 */
function loginUser($user, $remember = false) {
    // Regenerate session for security
    regenerateSession(true);
    
    // Set session variables
    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['user_role'] = $user['role'];
    $_SESSION['user_first_name'] = $user['first_name'];
    $_SESSION['user_last_name'] = $user['last_name'];
    $_SESSION['is_verified'] = (bool)$user['is_verified'];
    $_SESSION['login_time'] = time();
    $_SESSION['ip_address'] = getUserIP();
    $_SESSION['user_agent'] = $_SERVER['HTTP_USER_AGENT'] ?? '';
    
    // Remember me cookie
    if ($remember) {
        $token = generateRememberToken($user['id']);
        setRememberCookie($token);
    }
    
    logMessage("User logged in: {$user['username']} (ID: {$user['id']})", 'info');
    return true;
}

/**
 * Logout user and clear session
 * 
 * @return void
 */
function logoutUser() {
    // Clear remember me cookie
    clearRememberCookie();
    
    // Log logout
    if (isset($_SESSION['user_id'])) {
        logMessage("User logged out: {$_SESSION['username']} (ID: {$_SESSION['user_id']})", 'info');
    }
    
    // Destroy session
    destroySession();
}

/**
 * Check if user is logged in
 * 
 * @return bool
 */
function isLoggedIn() {
    if (!isset($_SESSION['user_id'])) {
        return false;
    }
    
    // Verify session integrity
    return verifySession();
}

/**
 * Verify session integrity
 * 
 * @return bool
 */
function verifySession() {
    // Check IP address (optional, can be disabled for mobile users)
    if (defined('VERIFY_SESSION_IP') && VERIFY_SESSION_IP) {
        $currentIP = getUserIP();
        if (isset($_SESSION['ip_address']) && $_SESSION['ip_address'] !== $currentIP) {
            logMessage("Session IP mismatch: {$_SESSION['ip_address']} vs {$currentIP}", 'warning');
            return false;
        }
    }
    
    // Check user agent (optional)
    if (defined('VERIFY_SESSION_USER_AGENT') && VERIFY_SESSION_USER_AGENT) {
        $currentUA = $_SERVER['HTTP_USER_AGENT'] ?? '';
        if (isset($_SESSION['user_agent']) && $_SESSION['user_agent'] !== $currentUA) {
            logMessage("Session User-Agent mismatch", 'warning');
            return false;
        }
    }
    
    // Check session timeout (optional)
    if (defined('SESSION_TIMEOUT') && SESSION_TIMEOUT > 0) {
        if (isset($_SESSION['login_time'])) {
            $elapsed = time() - $_SESSION['login_time'];
            if ($elapsed > SESSION_TIMEOUT) {
                logMessage("Session timeout for user {$_SESSION['user_id']}", 'warning');
                return false;
            }
        }
    }
    
    return true;
}

// ============================================================
// 3. REMEMBER ME COOKIE
// ============================================================

/**
 * Generate remember token
 * 
 * @param int $userId User ID
 * @return string Token
 */
function generateRememberToken($userId) {
    $token = bin2hex(random_bytes(32));
    $expiry = time() + (86400 * 30); // 30 days
    
    try {
        global $db;
        $stmt = $db->prepare("INSERT INTO remember_tokens (user_id, token, expiry) VALUES (?, ?, FROM_UNIXTIME(?))");
        $stmt->execute([$userId, $token, $expiry]);
        return $token;
    } catch (PDOException $e) {
        logMessage("Remember token generation error: " . $e->getMessage(), 'error');
        return false;
    }
}

/**
 * Set remember me cookie
 * 
 * @param string $token Remember token
 * @return void
 */
function setRememberCookie($token) {
    $expiry = time() + (86400 * 30);
    $secure = defined('SESSION_SECURE') ? SESSION_SECURE : false;
    
    setcookie(
        'remember_token',
        $token,
        [
            'expires' => $expiry,
            'path' => '/',
            'secure' => $secure,
            'httponly' => true,
            'samesite' => 'Lax'
        ]
    );
}

/**
 * Clear remember me cookie
 * 
 * @return void
 */
function clearRememberCookie() {
    if (isset($_COOKIE['remember_token'])) {
        try {
            global $db;
            $stmt = $db->prepare("DELETE FROM remember_tokens WHERE token = ?");
            $stmt->execute([$_COOKIE['remember_token']]);
        } catch (PDOException $e) {
            // Silently fail
        }
    }
    
    setcookie('remember_token', '', time() - 3600, '/');
}

/**
 * Check remember me cookie
 * 
 * @return int|false User ID or false
 */
function checkRememberCookie() {
    if (!isset($_COOKIE['remember_token'])) {
        return false;
    }
    
    try {
        global $db;
        $stmt = $db->prepare("SELECT user_id FROM remember_tokens WHERE token = ? AND expiry > NOW()");
        $stmt->execute([$_COOKIE['remember_token']]);
        $result = $stmt->fetch();
        
        if ($result) {
            return (int)$result['user_id'];
        }
        
        // Delete expired token
        $stmt = $db->prepare("DELETE FROM remember_tokens WHERE token = ?");
        $stmt->execute([$_COOKIE['remember_token']]);
        
        return false;
        
    } catch (PDOException $e) {
        logMessage("Remember cookie check error: " . $e->getMessage(), 'error');
        return false;
    }
}

// ============================================================
// 4. CSRF PROTECTION
// ============================================================

/**
 * Generate CSRF token
 * 
 * @return string Token
 */
function generateCsrfToken() {
    if (empty($_SESSION[CSRF_TOKEN_NAME])) {
        $_SESSION[CSRF_TOKEN_NAME] = bin2hex(random_bytes(32));
    }
    return $_SESSION[CSRF_TOKEN_NAME];
}

/**
 * Get current CSRF token
 * 
 * @return string|null
 */
function getCsrfToken() {
    return isset($_SESSION[CSRF_TOKEN_NAME]) ? $_SESSION[CSRF_TOKEN_NAME] : null;
}

/**
 * Validate CSRF token
 * 
 * @param string $token Token to validate
 * @return bool
 */
function validateCsrfToken($token) {
    if (empty($token) || empty($_SESSION[CSRF_TOKEN_NAME])) {
        return false;
    }
    return hash_equals($_SESSION[CSRF_TOKEN_NAME], $token);
}

/**
 * Generate CSRF input field
 * 
 * @return string HTML input
 */
function csrfField() {
    $token = generateCsrfToken();
    return '<input type="hidden" name="' . CSRF_TOKEN_NAME . '" value="' . $token . '">';
}

/**
 * Verify CSRF token from POST/GET
 * 
 * @return bool
 */
function verifyCsrf() {
    $token = $_POST[CSRF_TOKEN_NAME] ?? $_GET[CSRF_TOKEN_NAME] ?? null;
    return validateCsrfToken($token);
}

// ============================================================
// 5. PERMISSION CHECKS
// ============================================================

/**
 * Check if user has permission
 * 
 * @param string $permission Permission name
 * @return bool
 */
function hasPermission($permission) {
    if (!isLoggedIn()) {
        return false;
    }
    
    $role = getCurrentUserRole();
    
    // Super admin has all permissions
    if ($role === 'super_admin') {
        return true;
    }
    
    // Define role permissions
    $permissions = [
        'admin' => [
            'view_admin', 'manage_sports', 'manage_leagues', 'manage_teams',
            'manage_matches', 'manage_players', 'view_predictions', 'view_stats',
            'manage_users', 'view_api_usage', 'view_logs'
        ],
        'user' => [
            'view_dashboard', 'view_predictions', 'view_live_scores',
            'view_statistics', 'view_standings', 'view_players',
            'save_bets', 'view_user_dashboard', 'manage_favorites'
        ]
    ];
    
    if (!isset($permissions[$role])) {
        return false;
    }
    
    return in_array($permission, $permissions[$role]);
}

/**
 * Require authentication
 * 
 * @param string $redirect URL to redirect if not logged in
 * @return void
 */
function requireLogin($redirect = null) {
    if (!isLoggedIn()) {
        if ($redirect === null) {
            $redirect = ROUTE_LOGIN;
        }
        
        // Store intended URL for redirect after login
        if (!isset($_SESSION['intended_url'])) {
            $_SESSION['intended_url'] = $_SERVER['REQUEST_URI'] ?? '/';
        }
        
        redirect($redirect);
    }
}

/**
 * Require specific role
 * 
 * @param string|array $roles Required role(s)
 * @param string $redirect URL to redirect on failure
 * @return void
 */
function requireRole($roles, $redirect = null) {
    if (!isLoggedIn()) {
        requireLogin($redirect);
        return;
    }
    
    if (!is_array($roles)) {
        $roles = [$roles];
    }
    
    $userRole = getCurrentUserRole();
    if (!in_array($userRole, $roles) && !in_array('super_admin', $roles)) {
        // Check if user is super admin (has all access)
        if ($userRole !== 'super_admin') {
            if ($redirect === null) {
                $redirect = '/';
            }
            redirect($redirect);
        }
    }
}

// ============================================================
// 6. USER MANAGEMENT FUNCTIONS
// ============================================================

/**
 * Get current user data from database
 * 
 * @return array|false User data or false
 */
function getCurrentUser() {
    if (!isLoggedIn()) {
        return false;
    }
    
    try {
        global $db;
        $stmt = $db->prepare("SELECT * FROM users WHERE id = ? AND is_active = 1");
        $stmt->execute([$_SESSION['user_id']]);
        return $stmt->fetch();
    } catch (PDOException $e) {
        logMessage("Error getting current user: " . $e->getMessage(), 'error');
        return false;
    }
}

/**
 * Update user last activity
 * 
 * @return void
 */
function updateUserActivity() {
    if (isLoggedIn()) {
        try {
            global $db;
            $stmt = $db->prepare("UPDATE users SET last_activity = NOW() WHERE id = ?");
            $stmt->execute([$_SESSION['user_id']]);
        } catch (PDOException $e) {
            // Silently fail
        }
    }
}

/**
 * Get user IP address
 * 
 * @return string IP address
 */
function getUserIP() {
    $ip = '';
    
    // Check various headers for client IP (for proxy/load balancer support)
    $headers = [
        'HTTP_CF_CONNECTING_IP', // Cloudflare
        'HTTP_X_FORWARDED_FOR',
        'HTTP_X_FORWARDED',
        'HTTP_FORWARDED_FOR',
        'HTTP_FORWARDED',
        'HTTP_X_CLUSTER_CLIENT_IP',
        'HTTP_CLIENT_IP',
        'REMOTE_ADDR'
    ];
    
    foreach ($headers as $header) {
        if (!empty($_SERVER[$header])) {
            $ips = explode(',', $_SERVER[$header]);
            $ip = trim($ips[0]);
            if (filter_var($ip, FILTER_VALIDATE_IP)) {
                break;
            }
        }
    }
    
    if (!$ip) {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    }
    
    return $ip;
}

// ============================================================
// 7. PASSWORD FUNCTIONS
// ============================================================

/**
 * Hash a password
 * 
 * @param string $password Plain password
 * @return string Hashed password
 */
function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT, [
        'cost' => defined('PASSWORD_COST') ? PASSWORD_COST : 12
    ]);
}

/**
 * Verify password
 * 
 * @param string $password Plain password
 * @param string $hash Stored hash
 * @return bool
 */
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

/**
 * Generate secure random password
 * 
 * @param int $length Password length
 * @return string Random password
 */
function generatePassword($length = 12) {
    $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*()-_=+';
    return substr(str_shuffle(str_repeat($chars, $length)), 0, $length);
}

// ============================================================
// 8. RATE LIMITING
// ============================================================

/**
 * Check rate limit for an action
 * 
 * @param string $key Unique identifier for the action
 * @param int $maxAttempts Maximum attempts
 * @param int $timeWindow Time window in seconds
 * @return bool True if under limit
 */
function checkRateLimit($key, $maxAttempts = 60, $timeWindow = 60) {
    $storageKey = 'rate_limit_' . md5($key);
    $data = getSession($storageKey, ['count' => 0, 'first_attempt' => time()]);
    
    $elapsed = time() - $data['first_attempt'];
    
    // Reset window
    if ($elapsed > $timeWindow) {
        $data = ['count' => 0, 'first_attempt' => time()];
    }
    
    // Check limit
    if ($data['count'] >= $maxAttempts) {
        logMessage("Rate limit exceeded for: {$key}", 'warning');
        return false;
    }
    
    // Increment and save
    $data['count']++;
    setSession($storageKey, $data);
    
    return true;
}

/**
 * Get remaining rate limit attempts
 * 
 * @param string $key Unique identifier
 * @param int $maxAttempts Maximum attempts
 * @param int $timeWindow Time window in seconds
 * @return int Remaining attempts
 */
function getRateLimitRemaining($key, $maxAttempts = 60, $timeWindow = 60) {
    $storageKey = 'rate_limit_' . md5($key);
    $data = getSession($storageKey, ['count' => 0, 'first_attempt' => time()]);
    
    $elapsed = time() - $data['first_attempt'];
    if ($elapsed > $timeWindow) {
        return $maxAttempts;
    }
    
    return max(0, $maxAttempts - $data['count']);
}

// ============================================================
// INITIALIZATION
// ============================================================

// Set session timeout if defined
if (defined('SESSION_TIMEOUT') && SESSION_TIMEOUT > 0 && isLoggedIn()) {
    if (isset($_SESSION['login_time'])) {
        $elapsed = time() - $_SESSION['login_time'];
        if ($elapsed > SESSION_TIMEOUT) {
            logoutUser();
            redirect(ROUTE_LOGIN . '?timeout=1');
        }
    }
}

// Check remember me cookie if no session
if (!isLoggedIn() && isset($_COOKIE['remember_token'])) {
    $userId = checkRememberCookie();
    if ($userId) {
        try {
            global $db;
            $stmt = $db->prepare("SELECT * FROM users WHERE id = ? AND is_active = 1");
            $stmt->execute([$userId]);
            $user = $stmt->fetch();
            
            if ($user) {
                loginUser($user, true);
            }
        } catch (PDOException $e) {
            logMessage("Remember me auto-login error: " . $e->getMessage(), 'error');
        }
    }
}

// Update user activity
if (isLoggedIn()) {
    updateUserActivity();
}

// ============================================================
// END OF AUTH FILE
// ============================================================