<?php
/**
 * ODIN9 - Multi-Sport Analytics Platform
 * Configuration File
 * Version: 1.0.0
 * 
 * This file contains all application-wide constants and configuration settings.
 * Environment variables are loaded from .env file.
 */

// ============================================================
// 1. ERROR REPORTING & DEBUGGING
// ============================================================
error_reporting(E_ALL);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../logs/php-error.log');

// ============================================================
// 2. APPLICATION CONSTANTS
// ============================================================

// Application Name
define('APP_NAME', 'ODIN9 Sports Analytics');

// Application Version
define('APP_VERSION', '1.0.0');

// Environment: development, staging, production
define('APP_ENV', getenv('APP_ENV') ?: 'development');

// Debug Mode
define('DEBUG_MODE', APP_ENV === 'development');

ini_set('display_errors', DEBUG_MODE ? 1 : 0);

// Base URL (set this to your domain)
define('BASE_URL', getenv('BASE_URL') ?: 'http://localhost/odin9/public');

// Base Path (filesystem path to project root)
define('BASE_PATH', dirname(__DIR__));

// Default Timezone
date_default_timezone_set(getenv('TIMEZONE') ?: 'America/New_York');

// ============================================================
// 3. DATABASE CONFIGURATION
// ============================================================
define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_NAME', getenv('DB_NAME') ?: 'odin9_sports_db');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');
define('DB_CHARSET', 'utf8mb4');
define('DB_COLLATION', 'utf8mb4_unicode_ci');

// Database connection options
define('DB_OPTIONS', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
    PDO::ATTR_PERSISTENT => false,
    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
]);

// ============================================================
// 4. SESSION CONFIGURATION
// ============================================================
define('SESSION_NAME', 'odin9_session');
define('SESSION_LIFETIME', 86400); // 24 hours in seconds
define('SESSION_PATH', '/');
define('SESSION_DOMAIN', ''); // Set to your domain for production
define('SESSION_SECURE', APP_ENV === 'production'); // HTTPS only in production
define('SESSION_HTTP_ONLY', true);
define('SESSION_SAME_SITE', 'Lax');

// ============================================================
// 5. SECURITY CONFIGURATION
// ============================================================
// Password hashing cost
define('PASSWORD_COST', 12);

// Encryption key (set in .env)
define('ENCRYPTION_KEY', getenv('ENCRYPTION_KEY') ?: 'dev-encryption-key-change-me');

// CSRF Token name
define('CSRF_TOKEN_NAME', 'csrf_token');

// Rate limiting
define('RATE_LIMIT_REQUESTS', 60); // Max requests per minute
define('RATE_LIMIT_WINDOW', 60); // Window in seconds

// Allowed CORS origins (for API)
define('CORS_ALLOWED_ORIGINS', [
    'http://localhost',
    'http://localhost:3000',
    'http://localhost:8080'
]);

// ============================================================
// 6. CACHE CONFIGURATION
// ============================================================
define('CACHE_DIR', BASE_PATH . '/cache/');
define('CACHE_ENABLED', true);
define('CACHE_DEFAULT_TTL', 3600); // 1 hour in seconds
define('CACHE_PREFIX', 'odin9_');

// ============================================================
// 7. API CONFIGURATION
// ============================================================
// API timeout in seconds
define('API_TIMEOUT', 30);

// API retry attempts
define('API_RETRY_ATTEMPTS', 3);

// API retry delay in seconds
define('API_RETRY_DELAY', 2);

// ============================================================
// 8. SPORTS CONFIGURATION
// ============================================================
// Supported sports
define('SUPPORTED_SPORTS', [
    'nba' => ['id' => 1, 'name' => 'NBA', 'display' => 'Basketball'],
    'nfl' => ['id' => 2, 'name' => 'NFL', 'display' => 'Football'],
    'mlb' => ['id' => 3, 'name' => 'MLB', 'display' => 'Baseball'],
    'nhl' => ['id' => 4, 'name' => 'NHL', 'display' => 'Hockey'],
    'tennis' => ['id' => 5, 'name' => 'Tennis', 'display' => 'Tennis'],
    'soccer' => ['id' => 6, 'name' => 'Soccer', 'display' => 'Soccer']
]);

// ============================================================
// 9. AI ENGINE CONFIGURATION
// ============================================================
define('AI_MODEL_VERSION', 'v2.3.1');
define('AI_MIN_CONFIDENCE', 40); // Minimum confidence to show prediction
define('AI_WEIGHT_RECENT_FORM', 0.30);
define('AI_WEIGHT_HEAD_TO_HEAD', 0.20);
define('AI_WEIGHT_HOME_ADVANTAGE', 0.15);
define('AI_WEIGHT_PLAYER_STATS', 0.20);
define('AI_WEIGHT_WEATHER', 0.05);
define('AI_WEIGHT_BETTING_MARKET', 0.10);

// ============================================================
// 10. BETTING CONFIGURATION
// ============================================================
define('DEFAULT_STAKE_PERCENTAGE', 2.00); // 2% of bankroll
define('MIN_VALUE_BET_ROI', 3.00); // Minimum ROI % for value bet
define('MAX_RISK_SCORE', 70); // Maximum risk score for recommended bets

// ============================================================
// 11. EMAIL CONFIGURATION
// ============================================================
define('SMTP_HOST', getenv('SMTP_HOST') ?: 'smtp.gmail.com');
define('SMTP_PORT', getenv('SMTP_PORT') ?: 587);
define('SMTP_USER', getenv('SMTP_USER') ?: '');
define('SMTP_PASS', getenv('SMTP_PASS') ?: '');
define('SMTP_SECURE', getenv('SMTP_SECURE') ?: 'tls');
define('MAIL_FROM', getenv('MAIL_FROM') ?: 'noreply@odin9.com');
define('MAIL_FROM_NAME', APP_NAME);

// ============================================================
// 12. LOGGING CONFIGURATION
// ============================================================
define('LOG_DIR', BASE_PATH . '/logs/');
define('LOG_LEVEL', APP_ENV === 'production' ? 'error' : 'debug');
define('LOG_MAX_FILES', 30); // Keep 30 days of logs
define('LOG_MAX_SIZE', 10485760); // 10MB per log file

// ============================================================
// 13. FILE UPLOAD CONFIGURATION
// ============================================================
define('MAX_UPLOAD_SIZE', 5242880); // 5MB
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/webp', 'image/svg+xml']);
define('UPLOAD_DIR', BASE_PATH . '/public/uploads/');

// ============================================================
// 14. ADMIN CONFIGURATION
// ============================================================
define('ADMIN_EMAIL', getenv('ADMIN_EMAIL') ?: 'admin@odin9.com');
define('ADMIN_PANEL_PATH', '/admin');

// ============================================================
// 15. CRON JOB CONFIGURATION
// ============================================================
define('CRON_SYNC_INTERVAL', 300); // Sync every 5 minutes
define('CRON_PREDICTION_INTERVAL', 1800); // Refresh predictions every 30 minutes
define('CRON_CLEANUP_INTERVAL', 86400); // Cleanup logs daily

// ============================================================
// 16. JWT CONFIGURATION (for API authentication)
// ============================================================
define('JWT_SECRET', getenv('JWT_SECRET') ?: 'dev-jwt-secret-change-me');
define('JWT_ALGORITHM', 'HS256');
define('JWT_EXPIRY', 3600); // 1 hour

// ============================================================
// 17. SOCIAL LOGIN CONFIGURATION (optional)
// ============================================================
define('OAUTH_GOOGLE_CLIENT_ID', getenv('OAUTH_GOOGLE_CLIENT_ID') ?: '');
define('OAUTH_GOOGLE_CLIENT_SECRET', getenv('OAUTH_GOOGLE_CLIENT_SECRET') ?: '');

// ============================================================
// 18. ASSETS URLS
// ============================================================
define('ASSETS_URL', BASE_URL . '/assets');
define('CSS_URL', ASSETS_URL . '/css');
define('JS_URL', ASSETS_URL . '/js');
define('IMG_URL', ASSETS_URL . '/img');
define('SPORT_IMAGES_URL', IMG_URL . '/sports');
define('LOGO_URL', IMG_URL . '/logos');

// ============================================================
// 19. ROUTE PATHS
// ============================================================
define('ROUTE_INDEX', '/');
define('ROUTE_LIVE_SCORES', '/live-scores');
define('ROUTE_PREDICTIONS', '/predictions');
define('ROUTE_MATCH_DETAIL', '/match-detail');
define('ROUTE_AI_ANALYZER', '/ai-analyzer');
define('ROUTE_STATISTICS', '/statistics');
define('ROUTE_BETTING_INSIGHTS', '/betting-insights');
define('ROUTE_STANDINGS', '/standings');
define('ROUTE_PLAYERS', '/players');
define('ROUTE_LOGIN', '/login');
define('ROUTE_REGISTER', '/register');
define('ROUTE_LOGOUT', '/logout');
define('ROUTE_USER_DASHBOARD', '/user-dashboard');

// ============================================================
// 20. FEATURE FLAGS
// ============================================================
define('FEATURE_LIVE_SCORES', true);
define('FEATURE_AI_PREDICTIONS', true);
define('FEATURE_BETTING_INSIGHTS', true);
define('FEATURE_PLAYER_STATS', true);
define('FEATURE_SOCIAL_LOGIN', false);
define('FEATURE_WEATHER', true);

// ============================================================
// 21. RESPONSE CODES
// ============================================================
define('HTTP_OK', 200);
define('HTTP_CREATED', 201);
define('HTTP_BAD_REQUEST', 400);
define('HTTP_UNAUTHORIZED', 401);
define('HTTP_FORBIDDEN', 403);
define('HTTP_NOT_FOUND', 404);
define('HTTP_METHOD_NOT_ALLOWED', 405);
define('HTTP_UNPROCESSABLE_ENTITY', 422);
define('HTTP_INTERNAL_SERVER_ERROR', 500);
define('HTTP_SERVICE_UNAVAILABLE', 503);

// ============================================================
// 22. DEFAULT VALUES
// ============================================================
define('DEFAULT_PAGE_LIMIT', 20);
define('DEFAULT_SPORT_FILTER', 'all');
define('DEFAULT_DATE_RANGE', 30); // Days

// ============================================================
// 23. ENVIRONMENT CHECK
// ============================================================

// Ensure required directories exist
$requiredDirs = [
    CACHE_DIR,
    LOG_DIR,
    UPLOAD_DIR
];

foreach ($requiredDirs as $dir) {
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
}

// Set timezone
if (function_exists('date_default_timezone_set')) {
    date_default_timezone_set('America/New_York');
}

// ============================================================
// 24. HELPER FUNCTIONS
// ============================================================

/**
 * Get environment variable with fallback
 * 
 * @param string $key
 * @param mixed $default
 * @return mixed
 */
function env($key, $default = null) {
    $value = getenv($key);
    if ($value === false) {
        return $default;
    }
    return $value;
}

/**
 * Check if running in development environment
 * 
 * @return bool
 */
function isDevelopment() {
    return APP_ENV === 'development';
}

/**
 * Check if running in production environment
 * 
 * @return bool
 */
function isProduction() {
    return APP_ENV === 'production';
}

/**
 * Get full URL for a path
 * 
 * @param string $path
 * @return string
 */
function url($path = '') {
    return BASE_URL . '/' . ltrim($path, '/');
}

/**
 * Get asset URL
 * 
 * @param string $path
 * @return string
 */
function asset($path = '') {
    return ASSETS_URL . '/' . ltrim($path, '/');
}

/**
 * Get image URL
 * 
 * @param string $path
 * @return string
 */
function image($path = '') {
    return IMG_URL . '/' . ltrim($path, '/');
}

/**
 * Get sport image URL
 * 
 * @param string $sport
 * @return string
 */
function sportImage($sport) {
    return SPORT_IMAGES_URL . '/' . strtolower($sport) . '.png';
}

/**
 * Dump and die (debugging)
 * 
 * @param mixed $data
 * @return void
 */
function dd($data) {
    echo '<pre>';
    var_dump($data);
    echo '</pre>';
    die();
}

/**
 * Log message to file
 * 
 * @param string $message
 * @param string $level (info, warning, error, debug)
 * @return void
 */
function logMessage($message, $level = 'info') {
    $logFile = LOG_DIR . date('Y-m-d') . '.log';
    $timestamp = date('Y-m-d H:i:s');
    $logEntry = "[{$timestamp}] [{$level}] {$message}" . PHP_EOL;
    file_put_contents($logFile, $logEntry, FILE_APPEND);
}

/**
 * Generate a secure random token
 * 
 * @param int $length
 * @return string
 */
function generateToken($length = 32) {
    return bin2hex(random_bytes($length));
}

/**
 * Sanitize input string
 * 
 * @param string $input
 * @return string
 */
function sanitize($input) {
    return htmlspecialchars(strip_tags(trim($input)), ENT_QUOTES, 'UTF-8');
}

/**
 * Validate email address
 * 
 * @param string $email
 * @return bool
 */
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Get current timestamp
 * 
 * @return string
 */
function now() {
    return date('Y-m-d H:i:s');
}

/**
 * Format date
 * 
 * @param string $date
 * @param string $format
 * @return string
 */
function formatDate($date, $format = 'M d, Y') {
    return date($format, strtotime($date));
}

/**
 * Format time
 * 
 * @param string $time
 * @param string $format
 * @return string
 */
function formatTime($time, $format = 'g:i A') {
    return date($format, strtotime($time));
}

/**
 * Get sport name by ID
 * 
 * @param int $id
 * @return string|null
 */
function getSportName($id) {
    foreach (SUPPORTED_SPORTS as $sport) {
        if ($sport['id'] == $id) {
            return $sport['display'];
        }
    }
    return null;
}

/**
 * Get sport ID by name
 * 
 * @param string $name
 * @return int|null
 */
function getSportId($name) {
    $name = strtolower($name);
    if (isset(SUPPORTED_SPORTS[$name])) {
        return SUPPORTED_SPORTS[$name]['id'];
    }
    return null;
}

// ============================================================
// 25. INITIALIZATION
// ============================================================

// Set internal encoding
mb_internal_encoding('UTF-8');

// Set default locale
setlocale(LC_ALL, 'en_US.UTF-8');

require_once __DIR__ . '/sports.php';

// ============================================================
// END OF CONFIGURATION
// ============================================================