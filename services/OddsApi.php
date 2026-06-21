<?php
/**
 * ODIN9 - Multi-Sport Analytics Platform
 * The Odds API Wrapper
 * Version: 1.0.0
 * 
 * This file provides a wrapper for The Odds API service
 * supporting all sports (NBA, NFL, MLB, NHL, Tennis, Soccer).
 */

class OddsApi {
    
    /**
     * @var string API base URL
     */
    private $baseUrl;
    
    /**
     * @var string API key
     */
    private $apiKey;
    
    /**
     * @var string Default region
     */
    private $defaultRegion;
    
    /**
     * @var int Cache TTL in seconds
     */
    private $cacheTTL = 300; // 5 minutes
    
    /**
     * @var bool Enable caching
     */
    private $cachingEnabled = true;
    
    /**
     * @var array Rate limit tracking
     */
    private $rateLimit = [
        'remaining' => 500,
        'reset' => 0
    ];
    
    /**
     * @var array Supported sports mapping
     */
    private $sportMapping = [
        'nba' => 'basketball_nba',
        'nfl' => 'americanfootball_nfl',
        'mlb' => 'baseball_mlb',
        'nhl' => 'icehockey_nhl',
        'tennis' => 'tennis_atp',
        'tennis_wta' => 'tennis_wta',
        'soccer_epl' => 'soccer_epl',
        'soccer_la_liga' => 'soccer_spain_la_liga',
        'soccer_bundesliga' => 'soccer_germany_bundesliga',
        'soccer_serie_a' => 'soccer_italy_serie_a',
        'soccer_ligue_1' => 'soccer_france_ligue_one',
        'soccer_mls' => 'soccer_usa_mls'
    ];
    
    /**
     * Constructor
     */
    public function __construct() {
        // Load configuration
        $this->baseUrl = defined('ODDS_API_BASE_URL') 
            ? ODDS_API_BASE_URL 
            : 'https://api.the-odds-api.com/v4';
        
        $this->apiKey = defined('ODDS_API_KEY') 
            ? ODDS_API_KEY 
            : '';
        
        $this->defaultRegion = defined('ODDS_API_DEFAULT_REGION') 
            ? ODDS_API_DEFAULT_REGION 
            : 'us';
        
        // Set cache TTL from config
        if (defined('API_CACHE_ODDS_TTL')) {
            $this->cacheTTL = API_CACHE_ODDS_TTL;
        }
        
        // Disable caching if configured
        if (defined('API_CACHE_ENABLED')) {
            $this->cachingEnabled = API_CACHE_ENABLED;
        }
    }
    
    /**
     * Get available sports
     * 
     * @param bool $useCache Use cached data if available
     * @return array List of available sports
     */
    public function getSports($useCache = true) {
        $endpoint = '/sports';
        $cacheKey = 'odds_api_sports';
        
        // Check cache
        if ($useCache && $this->cachingEnabled) {
            $cached = $this->getCache($cacheKey);
            if ($cached !== null) {
                return $cached;
            }
        }
        
        // Make API request
        $params = ['all' => true];
        $response = $this->makeRequest($endpoint, $params);
        
        if ($response && isset($response['data'])) {
            // Cache result
            if ($this->cachingEnabled) {
                $this->setCache($cacheKey, $response['data']);
            }
            return $response['data'];
        }
        
        return [];
    }
    
    /**
     * Get upcoming odds for a sport
     * 
     * @param string $sport Sport key (e.g., 'nba', 'nfl')
     * @param array $options Additional options (region, markets, date)
     * @return array Odds data
     */
    public function getUpcomingOdds($sport, $options = []) {
        $sportKey = $this->mapSportKey($sport);
        if (!$sportKey) {
            return ['error' => 'Unsupported sport: ' . $sport];
        }
        
        $endpoint = '/sports/' . $sportKey . '/odds';
        $cacheKey = 'odds_api_odds_' . $sportKey . '_' . md5(serialize($options));
        
        // Check cache
        if (($options['use_cache'] ?? true) && $this->cachingEnabled) {
            $cached = $this->getCache($cacheKey);
            if ($cached !== null) {
                return $cached;
            }
        }
        
        // Prepare parameters
        $params = [
            'regions' => $options['region'] ?? $this->defaultRegion,
            'markets' => $options['markets'] ?? 'h2h,spreads,totals',
            'oddsFormat' => $options['odds_format'] ?? 'american',
            'dateFormat' => 'iso'
        ];
        
        // Add date filter if provided
        if (isset($options['date'])) {
            $params['commenceTimeFrom'] = $options['date'] . 'T00:00:00Z';
            $params['commenceTimeTo'] = $options['date'] . 'T23:59:59Z';
        }
        
        // Add bookmaker filter if provided
        if (isset($options['bookmakers'])) {
            $params['bookmakers'] = $options['bookmakers'];
        }
        
        // Make API request
        $response = $this->makeRequest($endpoint, $params);
        
        if ($response && isset($response['data'])) {
            // Process and format odds data
            $processedData = $this->processOddsData($response['data']);
            
            // Cache result
            if ($this->cachingEnabled) {
                $this->setCache($cacheKey, $processedData);
            }
            
            return $processedData;
        }
        
        return ['error' => 'Failed to fetch odds'];
    }
    
    /**
     * Get live scores for a sport
     * 
     * @param string $sport Sport key
     * @param array $options Additional options
     * @return array Live scores
     */
    public function getLiveScores($sport, $options = []) {
        $sportKey = $this->mapSportKey($sport);
        if (!$sportKey) {
            return ['error' => 'Unsupported sport: ' . $sport];
        }
        
        $endpoint = '/sports/' . $sportKey . '/scores';
        $cacheKey = 'odds_api_scores_' . $sportKey . '_' . md5(serialize($options));
        
        // Check cache (shorter TTL for live scores)
        if (($options['use_cache'] ?? true) && $this->cachingEnabled) {
            $cached = $this->getCache($cacheKey, 60); // 1 minute TTL
            if ($cached !== null) {
                return $cached;
            }
        }
        
        // Prepare parameters
        $params = [
            'daysFrom' => $options['days_from'] ?? 0,
            'dateFormat' => 'iso'
        ];
        
        // Make API request
        $response = $this->makeRequest($endpoint, $params);
        
        if ($response && isset($response['data'])) {
            // Process score data
            $processedData = $this->processScoreData($response['data']);
            
            // Cache result (short TTL)
            if ($this->cachingEnabled) {
                $this->setCache($cacheKey, $processedData, 60);
            }
            
            return $processedData;
        }
        
        return ['error' => 'Failed to fetch live scores'];
    }
    
    /**
     * Get event details for a specific match
     * 
     * @param string $eventId Event ID
     * @return array Event details
     */
    public function getEventDetails($eventId) {
        $endpoint = '/events/' . $eventId . '/odds';
        $cacheKey = 'odds_api_event_' . $eventId;
        
        // Check cache
        if ($this->cachingEnabled) {
            $cached = $this->getCache($cacheKey);
            if ($cached !== null) {
                return $cached;
            }
        }
        
        $params = [
            'regions' => $this->defaultRegion,
            'markets' => 'h2h,spreads,totals',
            'oddsFormat' => 'american'
        ];
        
        $response = $this->makeRequest($endpoint, $params);
        
        if ($response && isset($response['data'])) {
            $processedData = $this->processEventData($response['data']);
            
            if ($this->cachingEnabled) {
                $this->setCache($cacheKey, $processedData);
            }
            
            return $processedData;
        }
        
        return ['error' => 'Event not found'];
    }
    
    /**
     * Get historical odds for a match
     * 
     * @param string $eventId Event ID
     * @param array $options Additional options
     * @return array Historical odds data
     */
    public function getHistoricalOdds($eventId, $options = []) {
        // The Odds API doesn't directly support historical odds
        // This would need to be implemented with a different service
        return ['error' => 'Historical odds not available through The Odds API'];
    }
    
    /**
     * Get sport-specific odds
     * 
     * @param string $sport Sport key
     * @param string $marketType Market type (moneyline, spread, total)
     * @param array $options Additional options
     * @return array Sport-specific odds
     */
    public function getSportOdds($sport, $marketType = 'moneyline', $options = []) {
        $validMarkets = ['h2h', 'spreads', 'totals'];
        $marketMap = [
            'moneyline' => 'h2h',
            'spread' => 'spreads',
            'total' => 'totals'
        ];
        
        $market = $marketMap[$marketType] ?? 'h2h';
        if (!in_array($market, $validMarkets)) {
            $market = 'h2h';
        }
        
        $options['markets'] = $market;
        return $this->getUpcomingOdds($sport, $options);
    }
    
    /**
     * Process odds data for storage
     * 
     * @param array $data Raw odds data
     * @return array Processed odds
     */
    private function processOddsData($data) {
        $processed = [];
        
        foreach ($data as $match) {
            $processedMatch = [
                'id' => $match['id'] ?? null,
                'sport_key' => $match['sport_key'] ?? null,
                'sport_title' => $match['sport_title'] ?? null,
                'commence_time' => $match['commence_time'] ?? null,
                'home_team' => $match['home_team'] ?? null,
                'away_team' => $match['away_team'] ?? null,
                'bookmakers' => []
            ];
            
            // Process bookmakers
            if (isset($match['bookmakers']) && is_array($match['bookmakers'])) {
                foreach ($match['bookmakers'] as $bookmaker) {
                    $processedBookmaker = [
                        'key' => $bookmaker['key'] ?? null,
                        'title' => $bookmaker['title'] ?? null,
                        'last_update' => $bookmaker['last_update'] ?? null,
                        'markets' => []
                    ];
                    
                    // Process markets
                    if (isset($bookmaker['markets']) && is_array($bookmaker['markets'])) {
                        foreach ($bookmaker['markets'] as $market) {
                            $processedMarket = [
                                'key' => $market['key'] ?? null,
                                'last_update' => $market['last_update'] ?? null,
                                'outcomes' => []
                            ];
                            
                            // Process outcomes
                            if (isset($market['outcomes']) && is_array($market['outcomes'])) {
                                foreach ($market['outcomes'] as $outcome) {
                                    $processedOutcome = [
                                        'name' => $outcome['name'] ?? null,
                                        'price' => $outcome['price'] ?? null,
                                        'point' => $outcome['point'] ?? null
                                    ];
                                    $processedMarket['outcomes'][] = $processedOutcome;
                                }
                            }
                            
                            $processedBookmaker['markets'][] = $processedMarket;
                        }
                    }
                    
                    $processedMatch['bookmakers'][] = $processedBookmaker;
                }
            }
            
            $processed[] = $processedMatch;
        }
        
        return $processed;
    }
    
    /**
     * Process score data
     * 
     * @param array $data Raw score data
     * @return array Processed scores
     */
    private function processScoreData($data) {
        $processed = [];
        
        foreach ($data as $match) {
            $processedMatch = [
                'id' => $match['id'] ?? null,
                'sport_key' => $match['sport_key'] ?? null,
                'sport_title' => $match['sport_title'] ?? null,
                'commence_time' => $match['commence_time'] ?? null,
                'completed' => $match['completed'] ?? false,
                'home_team' => $match['home_team'] ?? null,
                'away_team' => $match['away_team'] ?? null,
                'scores' => []
            ];
            
            // Process scores
            if (isset($match['scores']) && is_array($match['scores'])) {
                foreach ($match['scores'] as $score) {
                    $processedScore = [
                        'name' => $score['name'] ?? null,
                        'score' => $score['score'] ?? null
                    ];
                    $processedMatch['scores'][] = $processedScore;
                }
            }
            
            $processed[] = $processedMatch;
        }
        
        return $processed;
    }
    
    /**
     * Process event data
     * 
     * @param array $data Raw event data
     * @return array Processed event
     */
    private function processEventData($data) {
        // Similar to processOddsData but for a single event
        return $this->processOddsData([$data])[0] ?? [];
    }
    
    /**
     * Map sport key to API sport key
     * 
     * @param string $sport Sport key
     * @return string|null API sport key
     */
    private function mapSportKey($sport) {
        $sport = strtolower($sport);
        return $this->sportMapping[$sport] ?? null;
    }
    
    /**
     * Make API request
     * 
     * @param string $endpoint API endpoint
     * @param array $params Query parameters
     * @return array Response data
     */
    private function makeRequest($endpoint, $params = []) {
        // Check API key
        if (empty($this->apiKey)) {
            logMessage('Odds API key is not set', 'error');
            return ['error' => 'API key is not configured'];
        }
        
        // Check rate limit
        if (!$this->checkRateLimit()) {
            return ['error' => 'Rate limit exceeded'];
        }
        
        // Build URL
        $params['apiKey'] = $this->apiKey;
        $url = $this->baseUrl . $endpoint . '?' . http_build_query($params);
        
        // Make request
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Accept: application/json'
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        
        // Update rate limit tracking
        $this->updateRateLimit($httpCode);
        
        // Log API usage
        $this->logApiUsage($endpoint, $httpCode, $error);
        
        // Handle response
        if ($error) {
            logMessage('Odds API error: ' . $error, 'error');
            return ['error' => 'Request failed: ' . $error];
        }
        
        if ($httpCode !== 200) {
            $errorMsg = 'HTTP ' . $httpCode;
            if ($httpCode === 401) {
                $errorMsg = 'Invalid API key';
            } elseif ($httpCode === 429) {
                $errorMsg = 'Rate limit exceeded';
            }
            logMessage('Odds API error: ' . $errorMsg, 'error');
            return ['error' => $errorMsg];
        }
        
        $data = json_decode($response, true);
        
        if ($data === null) {
            logMessage('Odds API invalid response', 'error');
            return ['error' => 'Invalid response format'];
        }
        
        return ['data' => $data];
    }
    
    /**
     * Check rate limit
     * 
     * @return bool Whether request is allowed
     */
    private function checkRateLimit() {
        if ($this->rateLimit['remaining'] <= 0) {
            $resetTime = $this->rateLimit['reset'];
            if (time() < $resetTime) {
                return false;
            }
            // Reset rate limit
            $this->rateLimit['remaining'] = 500;
            $this->rateLimit['reset'] = time() + 3600;
        }
        return true;
    }
    
    /**
     * Update rate limit tracking
     * 
     * @param int $httpCode HTTP response code
     * @return void
     */
    private function updateRateLimit($httpCode) {
        if ($httpCode === 429) {
            $this->rateLimit['remaining'] = 0;
            $this->rateLimit['reset'] = time() + 3600;
        } elseif ($httpCode < 400) {
            $this->rateLimit['remaining']--;
        }
    }
    
    /**
     * Log API usage
     * 
     * @param string $endpoint API endpoint
     * @param int $httpCode HTTP response code
     * @param string $error Error message
     * @return void
     */
    private function logApiUsage($endpoint, $httpCode, $error = '') {
        $status = ($httpCode >= 200 && $httpCode < 300) ? 'success' : 'error';
        
        // Log using the global function if available
        if (function_exists('logApiUsage')) {
            logApiUsage(
                'odds',
                $endpoint,
                $httpCode,
                0, // Response time would need to be tracked
                $status,
                $error ?: null
            );
        } else {
            // Fallback logging
            $logEntry = date('Y-m-d H:i:s') . " | odds | {$endpoint} | {$httpCode} | {$status}\n";
            error_log($logEntry, 3, __DIR__ . '/../logs/api-usage.log');
        }
    }
    
    /**
     * Get cache data
     * 
     * @param string $key Cache key
     * @param int $ttl Optional TTL override
     * @return mixed|null Cached data
     */
    private function getCache($key, $ttl = null) {
        $cacheFile = $this->getCacheFilePath($key);
        
        if (!file_exists($cacheFile)) {
            return null;
        }
        
        $data = file_get_contents($cacheFile);
        $cached = json_decode($data, true);
        
        if (!$cached) {
            return null;
        }
        
        $cacheTTL = $ttl ?? $this->cacheTTL;
        if (time() - $cached['timestamp'] > $cacheTTL) {
            // Cache expired
            return null;
        }
        
        return $cached['data'];
    }
    
    /**
     * Set cache data
     * 
     * @param string $key Cache key
     * @param mixed $data Data to cache
     * @param int $ttl Optional TTL override
     * @return bool Success
     */
    private function setCache($key, $data, $ttl = null) {
        $cacheFile = $this->getCacheFilePath($key);
        $cacheData = [
            'data' => $data,
            'timestamp' => time(),
            'ttl' => $ttl ?? $this->cacheTTL
        ];
        
        return file_put_contents($cacheFile, json_encode($cacheData)) !== false;
    }
    
    /**
     * Get cache file path
     * 
     * @param string $key Cache key
     * @return string Cache file path
     */
    private function getCacheFilePath($key) {
        $cacheDir = defined('CACHE_DIR') ? CACHE_DIR : __DIR__ . '/../cache/';
        $filename = 'odds_' . md5($key) . '.json';
        return $cacheDir . $filename;
    }
    
    /**
     * Clear cache for a specific key or all
     * 
     * @param string|null $key Specific cache key or null for all
     * @return bool Success
     */
    public function clearCache($key = null) {
        if ($key === null) {
            // Clear all Odds API cache
            $cacheDir = defined('CACHE_DIR') ? CACHE_DIR : __DIR__ . '/../cache/';
            $pattern = $cacheDir . 'odds_*.json';
            $files = glob($pattern);
            foreach ($files as $file) {
                unlink($file);
            }
            return true;
        }
        
        $cacheFile = $this->getCacheFilePath($key);
        if (file_exists($cacheFile)) {
            return unlink($cacheFile);
        }
        return false;
    }
    
    /**
     * Get rate limit status
     * 
     * @return array Rate limit information
     */
    public function getRateLimitStatus() {
        return [
            'remaining' => $this->rateLimit['remaining'],
            'reset' => date('Y-m-d H:i:s', $this->rateLimit['reset']),
            'reset_timestamp' => $this->rateLimit['reset']
        ];
    }
    
    /**
     * Get supported sports list
     * 
     * @return array Supported sports mapping
     */
    public function getSupportedSports() {
        return array_keys($this->sportMapping);
    }
}

// ============================================================
// USAGE EXAMPLE (COMMENTED OUT)
// ============================================================
/*
$oddsApi = new OddsApi();

// Get upcoming NBA odds
$nbaOdds = $oddsApi->getUpcomingOdds('nba', [
    'region' => 'us',
    'markets' => 'h2h,spreads,totals',
    'date' => date('Y-m-d')
]);

print_r($nbaOdds);

// Get live NFL scores
$nflScores = $oddsApi->getLiveScores('nfl', [
    'days_from' => 1
]);

print_r($nflScores);
*/