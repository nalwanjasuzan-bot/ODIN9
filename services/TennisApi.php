<?php
/**
 * ODIN9 - Multi-Sport Analytics Platform
 * Tennis API Wrapper
 * Version: 1.0.0
 * 
 * This file provides a wrapper for Tennis API services
 * supporting both ATP and WTA tours.
 */

class TennisApi {
    
    /**
     * @var string API base URL
     */
    private $baseUrl;
    
    /**
     * @var string API key
     */
    private $apiKey;
    
    /**
     * @var int Cache TTL in seconds
     */
    private $cacheTTL = 3600; // 1 hour
    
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
     * @var string Current season
     */
    private $currentSeason;
    
    /**
     * @var array Supported tours
     */
    private $tours = ['atp', 'wta'];
    
    /**
     * Constructor
     */
    public function __construct() {
        // Load configuration
        $this->baseUrl = defined('TENNIS_API_BASE_URL') 
            ? TENNIS_API_BASE_URL 
            : 'https://api.sportsdata.io/v3/tennis';
        
        $this->apiKey = defined('TENNIS_API_KEY') 
            ? TENNIS_API_KEY 
            : '';
        
        // Set current season
        $this->currentSeason = date('Y');
        
        // Set cache TTL from config
        if (defined('API_CACHE_FIXTURES_TTL')) {
            $this->cacheTTL = API_CACHE_FIXTURES_TTL;
        }
        
        // Disable caching if configured
        if (defined('API_CACHE_ENABLED')) {
            $this->cachingEnabled = API_CACHE_ENABLED;
        }
    }
    
    /**
     * Get all players
     * 
     * @param string $tour Tour (atp, wta)
     * @param array $options Additional options
     * @return array Players data
     */
    public function getPlayers($tour = 'atp', $options = []) {
        $tour = strtolower($tour);
        if (!in_array($tour, $this->tours)) {
            return ['error' => 'Invalid tour. Must be atp or wta'];
        }
        
        $cacheKey = 'tennis_players_' . $tour . '_' . md5(serialize($options));
        
        // Check cache
        if (($options['use_cache'] ?? true) && $this->cachingEnabled) {
            $cached = $this->getCache($cacheKey);
            if ($cached !== null) {
                return $cached;
            }
        }
        
        $endpoint = '/' . strtoupper($tour) . '/players';
        $response = $this->makeRequest($endpoint);
        
        if ($response && isset($response['data'])) {
            $processed = $this->processPlayers($response['data'], $tour);
            
            if ($this->cachingEnabled) {
                $this->setCache($cacheKey, $processed);
            }
            
            return $processed;
        }
        
        return ['error' => 'Failed to fetch players'];
    }
    
    /**
     * Get upcoming matches
     * 
     * @param string $tour Tour (atp, wta)
     * @param array $options Additional options
     * @return array Matches data
     */
    public function getUpcomingMatches($tour = 'atp', $options = []) {
        $tour = strtolower($tour);
        if (!in_array($tour, $this->tours)) {
            return ['error' => 'Invalid tour. Must be atp or wta'];
        }
        
        $cacheKey = 'tennis_upcoming_' . $tour . '_' . md5(serialize($options));
        
        // Check cache
        if (($options['use_cache'] ?? true) && $this->cachingEnabled) {
            $cached = $this->getCache($cacheKey);
            if ($cached !== null) {
                return $cached;
            }
        }
        
        $endpoint = '/' . strtoupper($tour) . '/schedules/' . $this->currentSeason;
        $params = [];
        
        if (isset($options['tournament_id'])) {
            $endpoint = '/' . strtoupper($tour) . '/tournaments/' . $options['tournament_id'] . '/schedules/' . $this->currentSeason;
        }
        
        if (isset($options['player_id'])) {
            $endpoint = '/' . strtoupper($tour) . '/player/' . $options['player_id'] . '/schedules/' . $this->currentSeason;
        }
        
        if (isset($options['date'])) {
            $params['date'] = $options['date'];
        }
        
        $response = $this->makeRequest($endpoint, $params);
        
        if ($response && isset($response['data'])) {
            $processed = $this->processMatches($response['data'], 'upcoming');
            
            if ($this->cachingEnabled) {
                $this->setCache($cacheKey, $processed);
            }
            
            return $processed;
        }
        
        return ['error' => 'Failed to fetch upcoming matches'];
    }
    
    /**
     * Get live scores
     * 
     * @param string $tour Tour (atp, wta)
     * @param array $options Additional options
     * @return array Live scores data
     */
    public function getLiveScores($tour = 'atp', $options = []) {
        $tour = strtolower($tour);
        if (!in_array($tour, $this->tours)) {
            return ['error' => 'Invalid tour. Must be atp or wta'];
        }
        
        $cacheKey = 'tennis_live_' . $tour;
        
        // Short cache for live scores
        if (($options['use_cache'] ?? true) && $this->cachingEnabled) {
            $cached = $this->getCache($cacheKey, 60);
            if ($cached !== null) {
                return $cached;
            }
        }
        
        $endpoint = '/' . strtoupper($tour) . '/scores/' . $this->currentSeason;
        $response = $this->makeRequest($endpoint);
        
        if ($response && isset($response['data'])) {
            $processed = $this->processMatches($response['data'], 'live');
            
            if ($this->cachingEnabled) {
                $this->setCache($cacheKey, $processed, 60);
            }
            
            return $processed;
        }
        
        return ['error' => 'Failed to fetch live scores'];
    }
    
    /**
     * Get match details by ID
     * 
     * @param string $matchId Match ID
     * @param string $tour Tour (atp, wta)
     * @return array Match details
     */
    public function getMatchDetails($matchId, $tour = 'atp') {
        $tour = strtolower($tour);
        if (!in_array($tour, $this->tours)) {
            return ['error' => 'Invalid tour. Must be atp or wta'];
        }
        
        $cacheKey = 'tennis_match_' . $tour . '_' . $matchId;
        
        // Check cache
        if ($this->cachingEnabled) {
            $cached = $this->getCache($cacheKey);
            if ($cached !== null) {
                return $cached;
            }
        }
        
        $endpoint = '/' . strtoupper($tour) . '/match/' . $matchId;
        $response = $this->makeRequest($endpoint);
        
        if ($response && isset($response['data'])) {
            $processed = $this->processMatchDetails($response['data']);
            
            if ($this->cachingEnabled) {
                $this->setCache($cacheKey, $processed);
            }
            
            return $processed;
        }
        
        return ['error' => 'Failed to fetch match details'];
    }
    
    /**
     * Get rankings
     * 
     * @param string $tour Tour (atp, wta)
     * @param array $options Additional options
     * @return array Rankings data
     */
    public function getRankings($tour = 'atp', $options = []) {
        $tour = strtolower($tour);
        if (!in_array($tour, $this->tours)) {
            return ['error' => 'Invalid tour. Must be atp or wta'];
        }
        
        $cacheKey = 'tennis_rankings_' . $tour . '_' . md5(serialize($options));
        
        // Check cache
        if (($options['use_cache'] ?? true) && $this->cachingEnabled) {
            $cached = $this->getCache($cacheKey);
            if ($cached !== null) {
                return $cached;
            }
        }
        
        $endpoint = '/' . strtoupper($tour) . '/rankings/' . $this->currentSeason;
        $response = $this->makeRequest($endpoint);
        
        if ($response && isset($response['data'])) {
            $processed = $this->processRankings($response['data']);
            
            if ($this->cachingEnabled) {
                $this->setCache($cacheKey, $processed);
            }
            
            return $processed;
        }
        
        return ['error' => 'Failed to fetch rankings'];
    }
    
    /**
     * Get player statistics
     * 
     * @param string $playerId Player ID
     * @param string $tour Tour (atp, wta)
     * @param array $options Additional options
     * @return array Player statistics
     */
    public function getPlayerStats($playerId, $tour = 'atp', $options = []) {
        $tour = strtolower($tour);
        if (!in_array($tour, $this->tours)) {
            return ['error' => 'Invalid tour. Must be atp or wta'];
        }
        
        $cacheKey = 'tennis_player_stats_' . $tour . '_' . $playerId . '_' . md5(serialize($options));
        
        // Check cache
        if (($options['use_cache'] ?? true) && $this->cachingEnabled) {
            $cached = $this->getCache($cacheKey);
            if ($cached !== null) {
                return $cached;
            }
        }
        
        $endpoint = '/' . strtoupper($tour) . '/player/' . $playerId . '/stats/' . $this->currentSeason;
        $response = $this->makeRequest($endpoint);
        
        if ($response && isset($response['data'])) {
            $processed = $this->processPlayerStats($response['data']);
            
            if ($this->cachingEnabled) {
                $this->setCache($cacheKey, $processed);
            }
            
            return $processed;
        }
        
        return ['error' => 'Failed to fetch player statistics'];
    }
    
    /**
     * Get tournaments
     * 
     * @param string $tour Tour (atp, wta)
     * @param array $options Additional options
     * @return array Tournaments data
     */
    public function getTournaments($tour = 'atp', $options = []) {
        $tour = strtolower($tour);
        if (!in_array($tour, $this->tours)) {
            return ['error' => 'Invalid tour. Must be atp or wta'];
        }
        
        $cacheKey = 'tennis_tournaments_' . $tour . '_' . md5(serialize($options));
        
        // Check cache
        if (($options['use_cache'] ?? true) && $this->cachingEnabled) {
            $cached = $this->getCache($cacheKey);
            if ($cached !== null) {
                return $cached;
            }
        }
        
        $endpoint = '/' . strtoupper($tour) . '/tournaments/' . $this->currentSeason;
        $response = $this->makeRequest($endpoint);
        
        if ($response && isset($response['data'])) {
            $processed = $this->processTournaments($response['data']);
            
            if ($this->cachingEnabled) {
                $this->setCache($cacheKey, $processed);
            }
            
            return $processed;
        }
        
        return ['error' => 'Failed to fetch tournaments'];
    }
    
    /**
     * Process players data
     */
    private function processPlayers($data, $tour) {
        $players = [];
        
        foreach ($data as $player) {
            $players[] = [
                'id' => $player['PlayerID'] ?? null,
                'name' => $player['Name'] ?? null,
                'first_name' => $player['FirstName'] ?? null,
                'last_name' => $player['LastName'] ?? null,
                'country' => $player['Country'] ?? null,
                'ranking' => $player['Ranking'] ?? null,
                'points' => $player['Points'] ?? null,
                'age' => $player['Age'] ?? null,
                'height_cm' => $player['Height'] ?? null,
                'weight_kg' => $player['Weight'] ?? null,
                'plays' => $player['Plays'] ?? null, // Right/Left handed
                'birth_date' => $player['BirthDate'] ?? null,
                'profile_image' => $player['ProfileImageUrl'] ?? null,
                'tour' => $tour
            ];
        }
        
        return $players;
    }
    
    /**
     * Process matches data
     */
    private function processMatches($data, $type = 'upcoming') {
        $matches = [];
        $now = time();
        
        foreach ($data as $match) {
            $status = $this->mapMatchStatus($match['Status'] ?? 'Scheduled');
            $matchTime = strtotime($match['DateTime'] ?? 'now');
            
            // Filter based on type
            if ($type === 'live' && $status !== 'live') {
                continue;
            }
            if ($type === 'upcoming' && $matchTime < $now && $status !== 'live') {
                continue;
            }
            
            $matches[] = [
                'id' => $match['MatchID'] ?? null,
                'tournament' => $match['Tournament'] ?? null,
                'tournament_id' => $match['TournamentID'] ?? null,
                'round' => $match['Round'] ?? null,
                'date' => $match['DateTime'] ?? null,
                'status' => $status,
                'surface' => $match['Surface'] ?? null,
                'player1_id' => $match['Player1ID'] ?? null,
                'player1' => $match['Player1'] ?? null,
                'player1_score' => $match['Player1Score'] ?? 0,
                'player2_id' => $match['Player2ID'] ?? null,
                'player2' => $match['Player2'] ?? null,
                'player2_score' => $match['Player2Score'] ?? 0,
                'sets' => $this->processSets($match['Sets'] ?? []),
                'venue' => $match['Venue'] ?? null,
                'attendance' => $match['Attendance'] ?? null,
                'broadcast' => $match['Broadcast'] ?? null
            ];
        }
        
        return $matches;
    }
    
    /**
     * Process match details
     */
    private function processMatchDetails($data) {
        return [
            'id' => $data['MatchID'] ?? null,
            'tournament' => $data['Tournament'] ?? null,
            'tournament_id' => $data['TournamentID'] ?? null,
            'round' => $data['Round'] ?? null,
            'date' => $data['DateTime'] ?? null,
            'status' => $this->mapMatchStatus($data['Status'] ?? 'Scheduled'),
            'surface' => $data['Surface'] ?? null,
            'player1_id' => $data['Player1ID'] ?? null,
            'player1' => $data['Player1'] ?? null,
            'player1_score' => $data['Player1Score'] ?? 0,
            'player1_stats' => $data['Player1Stats'] ?? [],
            'player2_id' => $data['Player2ID'] ?? null,
            'player2' => $data['Player2'] ?? null,
            'player2_score' => $data['Player2Score'] ?? 0,
            'player2_stats' => $data['Player2Stats'] ?? [],
            'sets' => $this->processSets($data['Sets'] ?? []),
            'venue' => $data['Venue'] ?? null,
            'attendance' => $data['Attendance'] ?? null,
            'broadcast' => $data['Broadcast'] ?? null,
            'head_to_head' => $data['HeadToHead'] ?? null
        ];
    }
    
    /**
     * Process sets data
     */
    private function processSets($sets) {
        $processedSets = [];
        
        foreach ($sets as $set) {
            $processedSets[] = [
                'set_number' => $set['SetNumber'] ?? 1,
                'player1_games' => $set['Player1Games'] ?? 0,
                'player2_games' => $set['Player2Games'] ?? 0,
                'is_completed' => $set['IsCompleted'] ?? false,
                'tiebreak' => $set['Tiebreak'] ?? false
            ];
        }
        
        return $processedSets;
    }
    
    /**
     * Process rankings data
     */
    private function processRankings($data) {
        $rankings = [];
        
        foreach ($data as $rank) {
            $rankings[] = [
                'rank' => $rank['Rank'] ?? 0,
                'player_id' => $rank['PlayerID'] ?? null,
                'player' => $rank['Name'] ?? null,
                'country' => $rank['Country'] ?? null,
                'points' => $rank['Points'] ?? 0,
                'points_change' => $rank['PointsChange'] ?? 0,
                'rank_change' => $rank['RankChange'] ?? 0,
                'tournaments_played' => $rank['TournamentsPlayed'] ?? 0,
                'titles' => $rank['Titles'] ?? 0,
                'prize_money' => $rank['PrizeMoney'] ?? 0,
                'win_loss_record' => [
                    'wins' => $rank['Wins'] ?? 0,
                    'losses' => $rank['Losses'] ?? 0
                ]
            ];
        }
        
        return $rankings;
    }
    
    /**
     * Process player statistics
     */
    private function processPlayerStats($data) {
        return [
            'player_id' => $data['PlayerID'] ?? null,
            'player' => $data['Name'] ?? null,
            'country' => $data['Country'] ?? null,
            'tournaments_played' => $data['TournamentsPlayed'] ?? 0,
            'matches_played' => $data['MatchesPlayed'] ?? 0,
            'wins' => $data['Wins'] ?? 0,
            'losses' => $data['Losses'] ?? 0,
            'win_percentage' => $data['WinPercentage'] ?? 0,
            'titles' => $data['Titles'] ?? 0,
            'aces' => $data['Aces'] ?? 0,
            'double_faults' => $data['DoubleFaults'] ?? 0,
            'first_serve_pct' => $data['FirstServePercentage'] ?? 0,
            'first_serve_won_pct' => $data['FirstServeWonPercentage'] ?? 0,
            'second_serve_won_pct' => $data['SecondServeWonPercentage'] ?? 0,
            'break_points_faced' => $data['BreakPointsFaced'] ?? 0,
            'break_points_saved' => $data['BreakPointsSaved'] ?? 0,
            'break_points_saved_pct' => $data['BreakPointsSavedPercentage'] ?? 0,
            'break_points_created' => $data['BreakPointsCreated'] ?? 0,
            'break_points_converted' => $data['BreakPointsConverted'] ?? 0,
            'break_points_converted_pct' => $data['BreakPointsConvertedPercentage'] ?? 0,
            'total_points_won' => $data['TotalPointsWon'] ?? 0,
            'total_points_played' => $data['TotalPointsPlayed'] ?? 0,
            'points_won_pct' => $data['PointsWonPercentage'] ?? 0,
            'service_games_won' => $data['ServiceGamesWon'] ?? 0,
            'return_games_won' => $data['ReturnGamesWon'] ?? 0,
            'surface_stats' => $data['SurfaceStats'] ?? []
        ];
    }
    
    /**
     * Process tournaments data
     */
    private function processTournaments($data) {
        $tournaments = [];
        
        foreach ($data as $tournament) {
            $tournaments[] = [
                'id' => $tournament['TournamentID'] ?? null,
                'name' => $tournament['Name'] ?? null,
                'category' => $tournament['Category'] ?? null, // Grand Slam, Masters, ATP 500, etc.
                'surface' => $tournament['Surface'] ?? null,
                'venue' => $tournament['Venue'] ?? null,
                'city' => $tournament['City'] ?? null,
                'country' => $tournament['Country'] ?? null,
                'start_date' => $tournament['StartDate'] ?? null,
                'end_date' => $tournament['EndDate'] ?? null,
                'prize_money' => $tournament['PrizeMoney'] ?? null,
                'draw_size' => $tournament['DrawSize'] ?? 0,
                'defending_champion' => $tournament['DefendingChampion'] ?? null,
                'logo_url' => $tournament['LogoUrl'] ?? null
            ];
        }
        
        return $tournaments;
    }
    
    /**
     * Map match status
     */
    private function mapMatchStatus($status) {
        $statusMap = [
            'Scheduled' => 'scheduled',
            'InProgress' => 'live',
            'Completed' => 'completed',
            'Cancelled' => 'cancelled',
            'Postponed' => 'postponed',
            'Suspended' => 'suspended',
            'Warmup' => 'scheduled',
            'BetweenSets' => 'live'
        ];
        
        return $statusMap[$status] ?? 'scheduled';
    }
    
    /**
     * Make API request
     */
    private function makeRequest($endpoint, $params = []) {
        if (empty($this->apiKey)) {
            logMessage('Tennis API key is not set', 'error');
            return ['error' => 'API key is not configured'];
        }
        
        // Check rate limit
        if (!$this->checkRateLimit()) {
            return ['error' => 'Rate limit exceeded'];
        }
        
        // Build URL
        $params['key'] = $this->apiKey;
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
        
        if ($error) {
            logMessage('Tennis API error: ' . $error, 'error');
            return ['error' => 'Request failed: ' . $error];
        }
        
        if ($httpCode !== 200) {
            $errorMsg = 'HTTP ' . $httpCode;
            if ($httpCode === 401) {
                $errorMsg = 'Invalid API key';
            } elseif ($httpCode === 429) {
                $errorMsg = 'Rate limit exceeded';
            }
            logMessage('Tennis API error: ' . $errorMsg, 'error');
            return ['error' => $errorMsg];
        }
        
        $data = json_decode($response, true);
        
        if ($data === null) {
            logMessage('Tennis API invalid response', 'error');
            return ['error' => 'Invalid response format'];
        }
        
        return ['data' => $data];
    }
    
    /**
     * Check rate limit
     */
    private function checkRateLimit() {
        if ($this->rateLimit['remaining'] <= 0) {
            $resetTime = $this->rateLimit['reset'];
            if (time() < $resetTime) {
                return false;
            }
            $this->rateLimit['remaining'] = 500;
            $this->rateLimit['reset'] = time() + 3600;
        }
        return true;
    }
    
    /**
     * Update rate limit tracking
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
     */
    private function logApiUsage($endpoint, $httpCode, $error = '') {
        $status = ($httpCode >= 200 && $httpCode < 300) ? 'success' : 'error';
        
        if (function_exists('logApiUsage')) {
            logApiUsage(
                'tennis',
                $endpoint,
                $httpCode,
                0,
                $status,
                $error ?: null
            );
        }
    }
    
    /**
     * Get cache data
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
            return null;
        }
        
        return $cached['data'];
    }
    
    /**
     * Set cache data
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
     */
    private function getCacheFilePath($key) {
        $cacheDir = defined('CACHE_DIR') ? CACHE_DIR : __DIR__ . '/../cache/';
        $filename = 'tennis_' . md5($key) . '.json';
        return $cacheDir . $filename;
    }
    
    /**
     * Get supported tours
     */
    public function getSupportedTours() {
        return $this->tours;
    }
}

// ============================================================
// USAGE EXAMPLE (COMMENTED OUT)
// ============================================================
/*
$tennisApi = new TennisApi();

// Get ATP players
$players = $tennisApi->getPlayers('atp');
print_r($players);

// Get upcoming WTA matches
$matches = $tennisApi->getUpcomingMatches('wta');
print_r($matches);

// Get ATP rankings
$rankings = $tennisApi->getRankings('atp');
print_r($rankings);
*/