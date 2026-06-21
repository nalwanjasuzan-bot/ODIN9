<?php
/**
 * ODIN9 - Multi-Sport Analytics Platform
 * API Keys Configuration
 * Version: 1.0.0
 * 
 * This file manages all external API keys and service configurations.
 * Keys should be set in the .env file for security.
 */

// ============================================================
// 1. THE ODDS API - Primary sports data provider
// ============================================================
define('ODDS_API_KEY', getenv('ODDS_API_KEY') ?: '');
define('ODDS_API_BASE_URL', 'https://api.the-odds-api.com/v4');
define('ODDS_API_VERSION', 'v4');
define('ODDS_API_DEFAULT_REGION', 'us'); // us, eu, au
define('ODDS_API_DEFAULT_MARKET', 'h2h'); // h2h, spreads, totals

// Supported sports for Odds API
define('ODDS_API_SPORTS', [
    'basketball_nba' => 'Basketball - NBA',
    'basketball_ncaab' => 'Basketball - NCAA',
    'baseball_mlb' => 'Baseball - MLB',
    'icehockey_nhl' => 'Ice Hockey - NHL',
    'americanfootball_nfl' => 'American Football - NFL',
    'americanfootball_ncaaf' => 'American Football - NCAAF',
    'soccer_epl' => 'Soccer - EPL',
    'soccer_spain_la_liga' => 'Soccer - La Liga',
    'soccer_germany_bundesliga' => 'Soccer - Bundesliga',
    'soccer_italy_serie_a' => 'Soccer - Serie A',
    'soccer_france_ligue_one' => 'Soccer - Ligue 1',
    'soccer_usa_mls' => 'Soccer - MLS',
    'tennis_atp' => 'Tennis - ATP',
    'tennis_wta' => 'Tennis - WTA'
]);

// ============================================================
// 2. WEATHER API - OpenWeatherMap
// ============================================================
define('WEATHER_API_KEY', getenv('WEATHER_API_KEY') ?: '');
define('WEATHER_API_BASE_URL', 'https://api.openweathermap.org/data/2.5');
define('WEATHER_API_UNITS', 'imperial'); // imperial, metric, standard
define('WEATHER_CACHE_TTL', 1800); // 30 minutes

// ============================================================
// 3. SPORTMONKS API - Alternative sports data provider
// ============================================================
define('SPORTMONKS_API_KEY', getenv('SPORTMONKS_API_KEY') ?: '');
define('SPORTMONKS_API_BASE_URL', 'https://soccer.sportmonks.com/api/v2.0');

// ============================================================
// 4. FOOTBALL DATA API - Soccer specific
// ============================================================
define('FOOTBALL_DATA_API_KEY', getenv('FOOTBALL_DATA_API_KEY') ?: '');
define('FOOTBALL_DATA_API_BASE_URL', 'https://api.football-data.org/v4');

// ============================================================
// 5. NBA API - Basketball specific
// ============================================================
define('NBA_API_KEY', getenv('NBA_API_KEY') ?: '');
define('NBA_API_BASE_URL', 'https://api.sportsdata.io/v3/nba');

// ============================================================
// 6. NFL API - Football specific
// ============================================================
define('NFL_API_KEY', getenv('NFL_API_KEY') ?: '');
define('NFL_API_BASE_URL', 'https://api.sportsdata.io/v3/nfl');

// ============================================================
// 7. MLB API - Baseball specific
// ============================================================
define('MLB_API_KEY', getenv('MLB_API_KEY') ?: '');
define('MLB_API_BASE_URL', 'https://api.sportsdata.io/v3/mlb');

// ============================================================
// 8. NHL API - Hockey specific
// ============================================================
define('NHL_API_KEY', getenv('NHL_API_KEY') ?: '');
define('NHL_API_BASE_URL', 'https://api.sportsdata.io/v3/nhl');

// ============================================================
// 9. TENNIS API - Tennis specific
// ============================================================
define('TENNIS_API_KEY', getenv('TENNIS_API_KEY') ?: '');
define('TENNIS_API_BASE_URL', 'https://api.sportsdata.io/v3/tennis');

// ============================================================
// 10. RAPIDAPI - Unified API provider
// ============================================================
define('RAPIDAPI_KEY', getenv('RAPIDAPI_KEY') ?: '');
define('RAPIDAPI_HOST', 'api-rapidapi-com.p.rapidapi.com');

// ============================================================
// 11. API USAGE & RATE LIMITING
// ============================================================
// Global API rate limits
define('API_MAX_REQUESTS_PER_DAY', 10000);
define('API_MAX_REQUESTS_PER_MINUTE', 60);
define('API_DAILY_USAGE_ALERT_THRESHOLD', 80); // Percentage

// Specific API rate limits
define('ODDS_API_MAX_REQUESTS_PER_DAY', 500);
define('ODDS_API_MAX_REQUESTS_PER_MINUTE', 10);
define('WEATHER_API_MAX_REQUESTS_PER_MINUTE', 60);

// ============================================================
// 12. API TIMEOUTS & RETRIES
// ============================================================
define('API_CONNECTION_TIMEOUT', 10); // Seconds
define('API_READ_TIMEOUT', 30); // Seconds
define('API_MAX_RETRIES', 3);
define('API_RETRY_DELAY', 2); // Seconds between retries
define('API_BACKOFF_MULTIPLIER', 2); // Exponential backoff

// ============================================================
// 13. API CACHE CONFIGURATION
// ============================================================
define('API_CACHE_ENABLED', true);
define('API_CACHE_ODDS_TTL', 300); // 5 minutes
define('API_CACHE_FIXTURES_TTL', 3600); // 1 hour
define('API_CACHE_STATS_TTL', 86400); // 24 hours
define('API_CACHE_PLAYERS_TTL', 86400); // 24 hours
define('API_CACHE_WEATHER_TTL', 1800); // 30 minutes

// ============================================================
// 14. API ENDPOINT MAPPING
// ============================================================

/**
 * API endpoint configuration for each sport
 */
define('API_ENDPOINTS', [
    'odds' => [
        'sports' => ODDS_API_BASE_URL . '/sports',
        'odds' => ODDS_API_BASE_URL . '/sports/{sport}/odds',
        'scores' => ODDS_API_BASE_URL . '/sports/{sport}/scores',
        'events' => ODDS_API_BASE_URL . '/sports/{sport}/events'
    ],
    'weather' => [
        'current' => WEATHER_API_BASE_URL . '/weather',
        'forecast' => WEATHER_API_BASE_URL . '/forecast',
        'hourly' => WEATHER_API_BASE_URL . '/forecast/hourly'
    ],
    'sportsdata' => [
        'nba' => NBA_API_BASE_URL,
        'nfl' => NFL_API_BASE_URL,
        'mlb' => MLB_API_BASE_URL,
        'nhl' => NHL_API_BASE_URL,
        'tennis' => TENNIS_API_BASE_URL
    ]
]);

// ============================================================
// 15. API HELPER FUNCTIONS
// ============================================================

/**
 * Get API key for a specific service
 * 
 * @param string $service The service name (odds, weather, nba, nfl, mlb, nhl, tennis)
 * @return string|null
 */
function getApiKey($service) {
    $keys = [
        'odds' => ODDS_API_KEY,
        'weather' => WEATHER_API_KEY,
        'sportmonks' => SPORTMONKS_API_KEY,
        'football_data' => FOOTBALL_DATA_API_KEY,
        'nba' => NBA_API_KEY,
        'nfl' => NFL_API_KEY,
        'mlb' => MLB_API_KEY,
        'nhl' => NHL_API_KEY,
        'tennis' => TENNIS_API_KEY,
        'rapidapi' => RAPIDAPI_KEY
    ];
    
    return isset($keys[$service]) ? $keys[$service] : null;
}

/**
 * Get API base URL for a specific service
 * 
 * @param string $service The service name
 * @return string|null
 */
function getApiBaseUrl($service) {
    $urls = [
        'odds' => ODDS_API_BASE_URL,
        'weather' => WEATHER_API_BASE_URL,
        'sportmonks' => SPORTMONKS_API_BASE_URL,
        'football_data' => FOOTBALL_DATA_API_BASE_URL,
        'nba' => NBA_API_BASE_URL,
        'nfl' => NFL_API_BASE_URL,
        'mlb' => MLB_API_BASE_URL,
        'nhl' => NHL_API_BASE_URL,
        'tennis' => TENNIS_API_BASE_URL
    ];
    
    return isset($urls[$service]) ? $urls[$service] : null;
}

/**
 * Check if API key exists and is valid
 * 
 * @param string $service The service name
 * @return bool
 */
function hasApiKey($service) {
    $key = getApiKey($service);
    return !empty($key) && strlen($key) > 10;
}

/**
 * Get API usage limit for a service
 * 
 * @param string $service The service name
 * @return array [max_per_day, max_per_minute]
 */
function getApiRateLimits($service) {
    $limits = [
        'odds' => [500, 10],
        'weather' => [1000, 60],
        'sportmonks' => [5000, 30],
        'football_data' => [500, 10],
        'nba' => [500, 20],
        'nfl' => [500, 20],
        'mlb' => [500, 20],
        'nhl' => [500, 20],
        'tennis' => [500, 20]
    ];
    
    return isset($limits[$service]) ? $limits[$service] : [1000, 30];
}

/**
 * Get API endpoint URL
 * 
 * @param string $service The service name
 * @param string $endpoint The endpoint name
 * @param array $params URL parameters to replace
 * @return string|null
 */
function getApiEndpoint($service, $endpoint, $params = []) {
    $endpoints = [
        'odds' => [
            'sports' => '/sports',
            'odds' => '/sports/{sport}/odds',
            'scores' => '/sports/{sport}/scores',
            'events' => '/sports/{sport}/events'
        ],
        'weather' => [
            'current' => '/weather',
            'forecast' => '/forecast',
            'hourly' => '/forecast/hourly'
        ]
    ];
    
    if (!isset($endpoints[$service]) || !isset($endpoints[$service][$endpoint])) {
        return null;
    }
    
    $url = $endpoints[$service][$endpoint];
    $baseUrl = getApiBaseUrl($service);
    
    if (!$baseUrl) {
        return null;
    }
    
    // Replace parameters in URL
    foreach ($params as $key => $value) {
        $url = str_replace('{' . $key . '}', $value, $url);
    }
    
    return $baseUrl . $url;
}

/**
 * Get API headers for authentication
 * 
 * @param string $service The service name
 * @return array
 */
function getApiHeaders($service) {
    $headers = [
        'User-Agent' => 'ODIN9-Sports-Analytics/1.0',
        'Accept' => 'application/json'
    ];
    
    switch ($service) {
        case 'odds':
            // The Odds API uses query parameter for API key
            break;
            
        case 'weather':
            // OpenWeather uses query parameter for API key
            break;
            
        case 'sportmonks':
            $headers['Authorization'] = 'Bearer ' . getApiKey($service);
            break;
            
        case 'football_data':
            $headers['X-Auth-Token'] = getApiKey($service);
            break;
            
        case 'nba':
        case 'nfl':
        case 'mlb':
        case 'nhl':
        case 'tennis':
            $headers['Ocp-Apim-Subscription-Key'] = getApiKey($service);
            break;
            
        case 'rapidapi':
            $headers['x-rapidapi-key'] = getApiKey($service);
            $headers['x-rapidapi-host'] = RAPIDAPI_HOST;
            break;
    }
    
    return $headers;
}

/**
 * Log API usage
 * 
 * @param string $service The service name
 * @param string $endpoint The endpoint called
 * @param int $responseCode HTTP response code
 * @param int $responseTime Response time in milliseconds
 * @param string $status 'success' or 'error'
 * @param string|null $errorMessage Error message if any
 * @return void
 */
function logApiUsage($service, $endpoint, $responseCode, $responseTime, $status = 'success', $errorMessage = null) {
    if (!defined('BASE_PATH')) {
        return;
    }
    
    $logData = [
        'api_name' => $service,
        'endpoint' => $endpoint,
        'response_code' => $responseCode,
        'response_time_ms' => $responseTime,
        'status' => $status,
        'error_message' => $errorMessage,
        'created_at' => date('Y-m-d H:i:s')
    ];
    
    // Log to file
    $logFile = LOG_DIR . 'api-usage-' . date('Y-m-d') . '.log';
    $logEntry = json_encode($logData) . PHP_EOL;
    file_put_contents($logFile, $logEntry, FILE_APPEND);
    
    // Also log to database if available
    try {
        if (class_exists('Database') && Database::getInstance()) {
            $query = "INSERT INTO api_usage_logs (api_name, endpoint, response_code, response_time_ms, status, error_message, created_at) 
                      VALUES (?, ?, ?, ?, ?, ?, ?)";
            Database::execute($query, [
                $service, $endpoint, $responseCode, $responseTime, $status, $errorMessage, date('Y-m-d H:i:s')
            ]);
        }
    } catch (Exception $e) {
        // Silently fail - don't break API calls if logging fails
    }
}

/**
 * Validate API key for a service
 * 
 * @param string $service The service name
 * @return bool
 */
function validateApiKey($service) {
    $key = getApiKey($service);
    
    if (empty($key)) {
        logMessage("API key missing for service: {$service}", 'warning');
        return false;
    }
    
    // Check if key looks valid (basic validation)
    if (strlen($key) < 10) {
        logMessage("API key too short for service: {$service}", 'warning');
        return false;
    }
    
    return true;
}

/**
 * Get API key status
 * 
 * @param string $service The service name
 * @return array Status information
 */
function getApiKeyStatus($service) {
    $key = getApiKey($service);
    
    return [
        'service' => $service,
        'has_key' => !empty($key),
        'key_length' => $key ? strlen($key) : 0,
        'is_valid_format' => $key ? (strlen($key) >= 10) : false,
        'base_url' => getApiBaseUrl($service),
        'rate_limits' => getApiRateLimits($service)
    ];
}

// ============================================================
// 16. API KEY VALIDATION ON LOAD
// ============================================================

// Check if critical API keys are set (development only)
if (isDevelopment()) {
    $criticalServices = ['odds', 'weather'];
    $missingKeys = [];
    
    foreach ($criticalServices as $service) {
        if (!hasApiKey($service)) {
            $missingKeys[] = $service;
        }
    }
    
    if (!empty($missingKeys)) {
        logMessage(
            'Missing API keys for: ' . implode(', ', $missingKeys) . 
            '. Please add them to your .env file.',
            'warning'
        );
        
        // Only display warning if we're in a web context
        if (php_sapi_name() !== 'cli') {
            // Don't die, just warn
        }
    }
}

// ============================================================
// END OF API KEYS CONFIGURATION
// ============================================================