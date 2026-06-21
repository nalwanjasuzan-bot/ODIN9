<?php
/**
 * ODIN9 - Multi-Sport Analytics Platform
 * NFL API Wrapper
 * Version: 1.0.0
 * 
 * This file provides a wrapper for NFL API services.
 */

class NFLApi {
    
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
     * Constructor
     */
    public function __construct() {
        // Load configuration
        $this->baseUrl = defined('NFL_API_BASE_URL') 
            ? NFL_API_BASE_URL 
            : 'https://api.sportsdata.io/v3/nfl';
        
        $this->apiKey = defined('NFL_API_KEY') 
            ? NFL_API_KEY 
            : '';
        
        // Set current season
        $year = date('Y');
        $month = date('n');
        // NFL season runs September to February
        if ($month >= 9 || $month <= 2) {
            $this->currentSeason = $year;
        } else {
            $this->currentSeason = $year - 1;
        }
        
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
     * Get all teams
     * 
     * @param array $options Additional options
     * @return array Teams data
     */
    public function getTeams($options = []) {
        $cacheKey = 'nfl_teams';
        
        // Check cache
        if (($options['use_cache'] ?? true) && $this->cachingEnabled) {
            $cached = $this->getCache($cacheKey);
            if ($cached !== null) {
                return $cached;
            }
        }
        
        $endpoint = '/teams';
        $response = $this->makeRequest($endpoint);
        
        if ($response && isset($response['data'])) {
            $processed = $this->processTeams($response['data']);
            
            if ($this->cachingEnabled) {
                $this->setCache($cacheKey, $processed);
            }
            
            return $processed;
        }
        
        return ['error' => 'Failed to fetch teams'];
    }
    
    /**
     * Get upcoming games/schedule
     * 
     * @param array $options Additional options
     * @return array Games data
     */
    public function getUpcomingGames($options = []) {
        $cacheKey = 'nfl_upcoming_' . md5(serialize($options));
        
        // Check cache
        if (($options['use_cache'] ?? true) && $this->cachingEnabled) {
            $cached = $this->getCache($cacheKey);
            if ($cached !== null) {
                return $cached;
            }
        }
        
        $endpoint = '/schedules/' . $this->currentSeason;
        $params = [];
        
        if (isset($options['week'])) {
            $endpoint = '/schedules/' . $this->currentSeason . '/' . $options['week'];
        }
        
        if (isset($options['team_id'])) {
            $endpoint = '/team/' . $options['team_id'] . '/schedules/' . $this->currentSeason;
        }
        
        $response = $this->makeRequest($endpoint, $params);
        
        if ($response && isset($response['data'])) {
            $processed = $this->processGames($response['data'], 'upcoming');
            
            if ($this->cachingEnabled) {
                $this->setCache($cacheKey, $processed);
            }
            
            return $processed;
        }
        
        return ['error' => 'Failed to fetch upcoming games'];
    }
    
    /**
     * Get live scores
     * 
     * @param array $options Additional options
     * @return array Live scores data
     */
    public function getLiveScores($options = []) {
        $cacheKey = 'nfl_live_scores';
        
        // Short cache for live scores
        if (($options['use_cache'] ?? true) && $this->cachingEnabled) {
            $cached = $this->getCache($cacheKey, 60);
            if ($cached !== null) {
                return $cached;
            }
        }
        
        $endpoint = '/scores/' . $this->currentSeason;
        $response = $this->makeRequest($endpoint);
        
        if ($response && isset($response['data'])) {
            $processed = $this->processGames($response['data'], 'live');
            
            if ($this->cachingEnabled) {
                $this->setCache($cacheKey, $processed, 60);
            }
            
            return $processed;
        }
        
        return ['error' => 'Failed to fetch live scores'];
    }
    
    /**
     * Get game details by ID
     * 
     * @param string $gameId Game ID
     * @return array Game details
     */
    public function getGameDetails($gameId) {
        $cacheKey = 'nfl_game_' . $gameId;
        
        // Check cache
        if ($this->cachingEnabled) {
            $cached = $this->getCache($cacheKey);
            if ($cached !== null) {
                return $cached;
            }
        }
        
        $endpoint = '/game/' . $gameId;
        $response = $this->makeRequest($endpoint);
        
        if ($response && isset($response['data'])) {
            $processed = $this->processGameDetails($response['data']);
            
            if ($this->cachingEnabled) {
                $this->setCache($cacheKey, $processed);
            }
            
            return $processed;
        }
        
        return ['error' => 'Failed to fetch game details'];
    }
    
    /**
     * Get standings
     * 
     * @param array $options Additional options
     * @return array Standings data
     */
    public function getStandings($options = []) {
        $cacheKey = 'nfl_standings_' . md5(serialize($options));
        
        // Check cache
        if (($options['use_cache'] ?? true) && $this->cachingEnabled) {
            $cached = $this->getCache($cacheKey);
            if ($cached !== null) {
                return $cached;
            }
        }
        
        $endpoint = '/standings/' . $this->currentSeason;
        $response = $this->makeRequest($endpoint);
        
        if ($response && isset($response['data'])) {
            $processed = $this->processStandings($response['data']);
            
            if ($this->cachingEnabled) {
                $this->setCache($cacheKey, $processed);
            }
            
            return $processed;
        }
        
        return ['error' => 'Failed to fetch standings'];
    }
    
    /**
     * Get player statistics
     * 
     * @param array $options Additional options
     * @return array Player statistics
     */
    public function getPlayerStats($options = []) {
        $cacheKey = 'nfl_player_stats_' . md5(serialize($options));
        
        // Check cache
        if (($options['use_cache'] ?? true) && $this->cachingEnabled) {
            $cached = $this->getCache($cacheKey);
            if ($cached !== null) {
                return $cached;
            }
        }
        
        $endpoint = '/player_game_stats/' . $this->currentSeason;
        $params = [];
        
        if (isset($options['team_id'])) {
            $endpoint = '/team/' . $options['team_id'] . '/player_stats/' . $this->currentSeason;
        }
        
        if (isset($options['player_id'])) {
            $endpoint = '/player/' . $options['player_id'] . '/stats/' . $this->currentSeason;
        }
        
        if (isset($options['week'])) {
            $params['week'] = $options['week'];
        }
        
        $response = $this->makeRequest($endpoint, $params);
        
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
     * Get team statistics
     * 
     * @param string $teamId Team ID
     * @param array $options Additional options
     * @return array Team statistics
     */
    public function getTeamStats($teamId, $options = []) {
        $cacheKey = 'nfl_team_stats_' . $teamId . '_' . md5(serialize($options));
        
        // Check cache
        if (($options['use_cache'] ?? true) && $this->cachingEnabled) {
            $cached = $this->getCache($cacheKey);
            if ($cached !== null) {
                return $cached;
            }
        }
        
        $endpoint = '/team/' . $teamId . '/stats/' . $this->currentSeason;
        $response = $this->makeRequest($endpoint);
        
        if ($response && isset($response['data'])) {
            $processed = $this->processTeamStats($response['data']);
            
            if ($this->cachingEnabled) {
                $this->setCache($cacheKey, $processed);
            }
            
            return $processed;
        }
        
        return ['error' => 'Failed to fetch team statistics'];
    }
    
    /**
     * Process teams data
     */
    private function processTeams($data) {
        $teams = [];
        
        foreach ($data as $team) {
            $teams[] = [
                'id' => $team['TeamID'] ?? null,
                'name' => $team['Name'] ?? null,
                'city' => $team['City'] ?? null,
                'abbreviation' => $team['Abbreviation'] ?? null,
                'conference' => $team['Conference'] ?? null,
                'division' => $team['Division'] ?? null,
                'venue' => $team['StadiumName'] ?? null,
                'venue_capacity' => $team['StadiumCapacity'] ?? null,
                'established' => $team['YearFounded'] ?? null,
                'primary_color' => $team['PrimaryColor'] ?? null,
                'secondary_color' => $team['SecondaryColor'] ?? null,
                'logo_url' => $team['LogoUrl'] ?? null
            ];
        }
        
        return $teams;
    }
    
    /**
     * Process games data
     */
    private function processGames($data, $type = 'upcoming') {
        $games = [];
        $now = time();
        
        foreach ($data as $game) {
            $status = $this->mapGameStatus($game['Status'] ?? 'Scheduled');
            $gameTime = strtotime($game['DateTime'] ?? 'now');
            
            // Filter based on type
            if ($type === 'live' && $status !== 'live') {
                continue;
            }
            if ($type === 'upcoming' && $gameTime < $now && $status !== 'live') {
                continue;
            }
            
            $games[] = [
                'id' => $game['GameID'] ?? null,
                'season' => $game['Season'] ?? null,
                'week' => $game['Week'] ?? null,
                'date' => $game['DateTime'] ?? null,
                'status' => $status,
                'quarter' => $game['Quarter'] ?? null,
                'time_remaining' => $game['TimeRemaining'] ?? null,
                'home_team_id' => $game['HomeTeamID'] ?? null,
                'home_team' => $game['HomeTeam'] ?? null,
                'home_score' => $game['HomeTeamScore'] ?? 0,
                'away_team_id' => $game['AwayTeamID'] ?? null,
                'away_team' => $game['AwayTeam'] ?? null,
                'away_score' => $game['AwayTeamScore'] ?? 0,
                'venue' => $game['Stadium'] ?? null,
                'attendance' => $game['Attendance'] ?? null,
                'broadcast' => $game['Broadcast'] ?? null,
                'weather' => $game['Weather'] ?? null,
                'temperature' => $game['Temperature'] ?? null,
                'wind' => $game['Wind'] ?? null
            ];
        }
        
        return $games;
    }
    
    /**
     * Process game details
     */
    private function processGameDetails($data) {
        return [
            'id' => $data['GameID'] ?? null,
            'season' => $data['Season'] ?? null,
            'week' => $data['Week'] ?? null,
            'date' => $data['DateTime'] ?? null,
            'status' => $this->mapGameStatus($data['Status'] ?? 'Scheduled'),
            'quarter' => $data['Quarter'] ?? null,
            'time_remaining' => $data['TimeRemaining'] ?? null,
            'home_team_id' => $data['HomeTeamID'] ?? null,
            'home_team' => $data['HomeTeam'] ?? null,
            'home_score' => $data['HomeTeamScore'] ?? 0,
            'home_stats' => $data['HomeTeamStats'] ?? [],
            'away_team_id' => $data['AwayTeamID'] ?? null,
            'away_team' => $data['AwayTeam'] ?? null,
            'away_score' => $data['AwayTeamScore'] ?? 0,
            'away_stats' => $data['AwayTeamStats'] ?? [],
            'venue' => $data['Stadium'] ?? null,
            'attendance' => $data['Attendance'] ?? null,
            'broadcast' => $data['Broadcast'] ?? null,
            'weather' => $data['Weather'] ?? null,
            'temperature' => $data['Temperature'] ?? null,
            'wind' => $data['Wind'] ?? null,
            'plays' => $data['Plays'] ?? []
        ];
    }
    
    /**
     * Process standings data
     */
    private function processStandings($data) {
        $standings = [];
        
        foreach ($data as $team) {
            $standings[] = [
                'team_id' => $team['TeamID'] ?? null,
                'team' => $team['Name'] ?? null,
                'conference' => $team['Conference'] ?? null,
                'division' => $team['Division'] ?? null,
                'wins' => $team['Wins'] ?? 0,
                'losses' => $team['Losses'] ?? 0,
                'ties' => $team['Ties'] ?? 0,
                'win_percentage' => $team['WinPercentage'] ?? 0,
                'games_back' => $team['GamesBack'] ?? 0,
                'home_wins' => $team['HomeWins'] ?? 0,
                'home_losses' => $team['HomeLosses'] ?? 0,
                'away_wins' => $team['AwayWins'] ?? 0,
                'away_losses' => $team['AwayLosses'] ?? 0,
                'division_wins' => $team['DivisionWins'] ?? 0,
                'division_losses' => $team['DivisionLosses'] ?? 0,
                'conference_wins' => $team['ConferenceWins'] ?? 0,
                'conference_losses' => $team['ConferenceLosses'] ?? 0,
                'streak' => $team['Streak'] ?? null,
                'points_for' => $team['PointsFor'] ?? 0,
                'points_against' => $team['PointsAgainst'] ?? 0
            ];
        }
        
        return $standings;
    }
    
    /**
     * Process player statistics
     */
    private function processPlayerStats($data) {
        $stats = [];
        
        foreach ($data as $stat) {
            $stats[] = [
                'player_id' => $stat['PlayerID'] ?? null,
                'player' => $stat['Name'] ?? null,
                'team_id' => $stat['TeamID'] ?? null,
                'team' => $stat['Team'] ?? null,
                'position' => $stat['Position'] ?? null,
                'games_played' => $stat['Games'] ?? 0,
                'games_started' => $stat['GamesStarted'] ?? 0,
                'passing_attempts' => $stat['PassingAttempts'] ?? 0,
                'passing_completions' => $stat['PassingCompletions'] ?? 0,
                'passing_yards' => $stat['PassingYards'] ?? 0,
                'passing_tds' => $stat['PassingTouchdowns'] ?? 0,
                'interceptions' => $stat['Interceptions'] ?? 0,
                'passing_rating' => $stat['PasserRating'] ?? 0,
                'rushing_attempts' => $stat['RushingAttempts'] ?? 0,
                'rushing_yards' => $stat['RushingYards'] ?? 0,
                'rushing_tds' => $stat['RushingTouchdowns'] ?? 0,
                'receptions' => $stat['Receptions'] ?? 0,
                'receiving_yards' => $stat['ReceivingYards'] ?? 0,
                'receiving_tds' => $stat['ReceivingTouchdowns'] ?? 0,
                'targets' => $stat['Targets'] ?? 0,
                'tackles' => $stat['Tackles'] ?? 0,
                'sacks' => $stat['Sacks'] ?? 0,
                'forced_fumbles' => $stat['ForcedFumbles'] ?? 0,
                'fumble_recoveries' => $stat['FumbleRecoveries'] ?? 0,
                'field_goals_made' => $stat['FieldGoalsMade'] ?? 0,
                'field_goals_attempted' => $stat['FieldGoalsAttempted'] ?? 0,
                'extra_points_made' => $stat['ExtraPointsMade'] ?? 0,
                'punts' => $stat['Punts'] ?? 0,
                'punt_yards' => $stat['PuntYards'] ?? 0
            ];
        }
        
        return $stats;
    }
    
    /**
     * Process team statistics
     */
    private function processTeamStats($data) {
        return [
            'team_id' => $data['TeamID'] ?? null,
            'team' => $data['Name'] ?? null,
            'games_played' => $data['Games'] ?? 0,
            'points_for' => $data['PointsFor'] ?? 0,
            'points_against' => $data['PointsAgainst'] ?? 0,
            'avg_points_for' => $data['AveragePointsFor'] ?? 0,
            'avg_points_against' => $data['AveragePointsAgainst'] ?? 0,
            'total_yards' => $data['TotalYards'] ?? 0,
            'yards_per_game' => $data['YardsPerGame'] ?? 0,
            'passing_yards' => $data['PassingYards'] ?? 0,
            'rushing_yards' => $data['RushingYards'] ?? 0,
            'touchdowns' => $data['Touchdowns'] ?? 0,
            'turnovers' => $data['Turnovers'] ?? 0,
            'sacks' => $data['Sacks'] ?? 0,
            'interceptions' => $data['Interceptions'] ?? 0,
            'third_down_pct' => $data['ThirdDownPercentage'] ?? 0,
            'red_zone_pct' => $data['RedZonePercentage'] ?? 0,
            'time_of_possession' => $data['TimeOfPossession'] ?? 0
        ];
    }
    
    /**
     * Map game status
     */
    private function mapGameStatus($status) {
        $statusMap = [
            'Scheduled' => 'scheduled',
            'InProgress' => 'live',
            'Final' => 'completed',
            'Cancelled' => 'cancelled',
            'Postponed' => 'postponed',
            'Halftime' => 'live',
            'EndOfQuarter' => 'live',
            'TwoMinuteWarning' => 'live',
            'Overtime' => 'live'
        ];
        
        return $statusMap[$status] ?? 'scheduled';
    }
    
    /**
     * Make API request
     */
    private function makeRequest($endpoint, $params = []) {
        if (empty($this->apiKey)) {
            logMessage('NFL API key is not set', 'error');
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
            logMessage('NFL API error: ' . $error, 'error');
            return ['error' => 'Request failed: ' . $error];
        }
        
        if ($httpCode !== 200) {
            $errorMsg = 'HTTP ' . $httpCode;
            if ($httpCode === 401) {
                $errorMsg = 'Invalid API key';
            } elseif ($httpCode === 429) {
                $errorMsg = 'Rate limit exceeded';
            }
            logMessage('NFL API error: ' . $errorMsg, 'error');
            return ['error' => $errorMsg];
        }
        
        $data = json_decode($response, true);
        
        if ($data === null) {
            logMessage('NFL API invalid response', 'error');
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
                'nfl',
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
        $filename = 'nfl_' . md5($key) . '.json';
        return $cacheDir . $filename;
    }
    
    /**
     * Get current season
     */
    public function getCurrentSeason() {
        return $this->currentSeason;
    }
}

// ============================================================
// USAGE EXAMPLE (COMMENTED OUT)
// ============================================================
/*
$nflApi = new NFLApi();

// Get all teams
$teams = $nflApi->getTeams();
print_r($teams);

// Get upcoming games
$games = $nflApi->getUpcomingGames(['week' => 8]);
print_r($games);

// Get standings
$standings = $nflApi->getStandings();
print_r($standings);
*/