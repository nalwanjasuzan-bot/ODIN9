<?php
/**
 * ODIN9 - Multi-Sport Analytics Platform
 * Football (Soccer) API Wrapper
 * Version: 1.0.0
 * 
 * This file provides a wrapper for football/soccer API services
 * supporting multiple leagues (EPL, La Liga, Bundesliga, Serie A, Ligue 1, MLS).
 */

class FootballApi {
    
    /**
     * @var string API base URL
     */
    private $baseUrl;
    
    /**
     * @var string API key
     */
    private $apiKey;
    
    /**
     * @var string API provider (football_data, sportmonks)
     */
    private $provider;
    
    /**
     * @var int Cache TTL in seconds
     */
    private $cacheTTL = 3600; // 1 hour
    
    /**
     * @var bool Enable caching
     */
    private $cachingEnabled = true;
    
    /**
     * @var array Supported leagues mapping
     */
    private $leagueMapping = [
        'premier_league' => ['id' => 'PL', 'name' => 'Premier League'],
        'la_liga' => ['id' => 'PD', 'name' => 'La Liga'],
        'bundesliga' => ['id' => 'BL1', 'name' => 'Bundesliga'],
        'serie_a' => ['id' => 'SA', 'name' => 'Serie A'],
        'ligue_1' => ['id' => 'FL1', 'name' => 'Ligue 1'],
        'mls' => ['id' => 'MLS', 'name' => 'MLS']
    ];
    
    /**
     * @var array Rate limit tracking
     */
    private $rateLimit = [
        'remaining' => 500,
        'reset' => 0
    ];
    
    /**
     * Constructor
     */
    public function __construct() {
        // Load configuration - try Football Data API first
        $this->provider = 'football_data';
        $this->baseUrl = defined('FOOTBALL_DATA_API_BASE_URL') 
            ? FOOTBALL_DATA_API_BASE_URL 
            : 'https://api.football-data.org/v4';
        
        $this->apiKey = defined('FOOTBALL_DATA_API_KEY') 
            ? FOOTBALL_DATA_API_KEY 
            : '';
        
        // Fallback to Sportmonks if no Football Data key
        if (empty($this->apiKey)) {
            $this->provider = 'sportmonks';
            $this->baseUrl = defined('SPORTMONKS_API_BASE_URL') 
                ? SPORTMONKS_API_BASE_URL 
                : 'https://soccer.sportmonks.com/api/v2.0';
            
            $this->apiKey = defined('SPORTMONKS_API_KEY') 
                ? SPORTMONKS_API_KEY 
                : '';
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
     * Get competitions/leagues
     * 
     * @param array $options Additional options
     * @return array List of competitions
     */
    public function getCompetitions($options = []) {
        $cacheKey = 'football_competitions';
        
        // Check cache
        if (($options['use_cache'] ?? true) && $this->cachingEnabled) {
            $cached = $this->getCache($cacheKey);
            if ($cached !== null) {
                return $cached;
            }
        }
        
        $endpoint = $this->getEndpoint('/competitions');
        $params = [];
        
        $response = $this->makeRequest($endpoint, $params);
        
        if ($response && isset($response['data'])) {
            $processed = $this->processCompetitions($response['data']);
            
            if ($this->cachingEnabled) {
                $this->setCache($cacheKey, $processed);
            }
            
            return $processed;
        }
        
        return ['error' => 'Failed to fetch competitions'];
    }
    
    /**
     * Get matches for a specific league
     * 
     * @param string $league League key (premier_league, la_liga, etc.)
     * @param array $options Additional options (date, status, etc.)
     * @return array Match data
     */
    public function getMatches($league, $options = []) {
        $leagueId = $this->getLeagueId($league);
        if (!$leagueId) {
            return ['error' => 'Unsupported league: ' . $league];
        }
        
        $cacheKey = 'football_matches_' . $league . '_' . md5(serialize($options));
        
        // Check cache
        if (($options['use_cache'] ?? true) && $this->cachingEnabled) {
            $cached = $this->getCache($cacheKey);
            if ($cached !== null) {
                return $cached;
            }
        }
        
        // Build endpoint based on provider
        $endpoint = $this->getMatchEndpoint($leagueId, $options);
        $params = $this->getMatchParams($options);
        
        $response = $this->makeRequest($endpoint, $params);
        
        if ($response && isset($response['data'])) {
            $processed = $this->processMatches($response['data'], $league);
            
            if ($this->cachingEnabled) {
                $this->setCache($cacheKey, $processed);
            }
            
            return $processed;
        }
        
        return ['error' => 'Failed to fetch matches'];
    }
    
    /**
     * Get live matches
     * 
     * @param array $options Additional options
     * @return array Live match data
     */
    public function getLiveMatches($options = []) {
        $cacheKey = 'football_live_matches';
        
        // Short cache for live matches
        if (($options['use_cache'] ?? true) && $this->cachingEnabled) {
            $cached = $this->getCache($cacheKey, 60); // 1 minute
            if ($cached !== null) {
                return $cached;
            }
        }
        
        // Get matches with status = LIVE
        $options['status'] = 'LIVE';
        $allMatches = [];
        
        // Fetch from all supported leagues
        foreach (array_keys($this->leagueMapping) as $league) {
            $matches = $this->getMatches($league, $options);
            if (!isset($matches['error']) && !empty($matches)) {
                $allMatches = array_merge($allMatches, $matches);
            }
        }
        
        $processed = ['live' => $allMatches];
        
        if ($this->cachingEnabled) {
            $this->setCache($cacheKey, $processed, 60);
        }
        
        return $processed;
    }
    
    /**
     * Get match details by ID
     * 
     * @param string $matchId Match ID
     * @return array Match details
     */
    public function getMatchDetails($matchId) {
        $cacheKey = 'football_match_' . $matchId;
        
        // Check cache
        if ($this->cachingEnabled) {
            $cached = $this->getCache($cacheKey);
            if ($cached !== null) {
                return $cached;
            }
        }
        
        $endpoint = $this->getMatchDetailsEndpoint($matchId);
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
     * Get team standings for a league
     * 
     * @param string $league League key
     * @param array $options Additional options
     * @return array Standings data
     */
    public function getStandings($league, $options = []) {
        $leagueId = $this->getLeagueId($league);
        if (!$leagueId) {
            return ['error' => 'Unsupported league: ' . $league];
        }
        
        $cacheKey = 'football_standings_' . $league . '_' . md5(serialize($options));
        
        // Check cache
        if (($options['use_cache'] ?? true) && $this->cachingEnabled) {
            $cached = $this->getCache($cacheKey);
            if ($cached !== null) {
                return $cached;
            }
        }
        
        $endpoint = $this->getStandingsEndpoint($leagueId);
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
     * Get team details by ID or name
     * 
     * @param string $team Team identifier
     * @return array Team details
     */
    public function getTeamDetails($team) {
        $cacheKey = 'football_team_' . md5($team);
        
        // Check cache
        if ($this->cachingEnabled) {
            $cached = $this->getCache($cacheKey);
            if ($cached !== null) {
                return $cached;
            }
        }
        
        $endpoint = $this->getTeamEndpoint($team);
        $response = $this->makeRequest($endpoint);
        
        if ($response && isset($response['data'])) {
            $processed = $this->processTeamDetails($response['data']);
            
            if ($this->cachingEnabled) {
                $this->setCache($cacheKey, $processed);
            }
            
            return $processed;
        }
        
        return ['error' => 'Failed to fetch team details'];
    }
    
    /**
     * Get player statistics
     * 
     * @param string $league League key
     * @param array $options Additional options
     * @return array Player statistics
     */
    public function getPlayerStats($league, $options = []) {
        $leagueId = $this->getLeagueId($league);
        if (!$leagueId) {
            return ['error' => 'Unsupported league: ' . $league];
        }
        
        $cacheKey = 'football_players_' . $league . '_' . md5(serialize($options));
        
        // Check cache
        if (($options['use_cache'] ?? true) && $this->cachingEnabled) {
            $cached = $this->getCache($cacheKey);
            if ($cached !== null) {
                return $cached;
            }
        }
        
        $endpoint = $this->getPlayerStatsEndpoint($leagueId, $options);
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
     * Get league ID from key
     * 
     * @param string $league League key
     * @return string|null League ID
     */
    private function getLeagueId($league) {
        $league = strtolower($league);
        return $this->leagueMapping[$league]['id'] ?? null;
    }
    
    /**
     * Get endpoint URL based on provider
     * 
     * @param string $path API path
     * @return string Full endpoint URL
     */
    private function getEndpoint($path) {
        if ($this->provider === 'sportmonks') {
            return $this->baseUrl . $path . '.json';
        }
        return $this->baseUrl . $path;
    }
    
    /**
     * Get match endpoint
     * 
     * @param string $leagueId League ID
     * @param array $options Options
     * @return string Endpoint URL
     */
    private function getMatchEndpoint($leagueId, $options) {
        if ($this->provider === 'sportmonks') {
            return $this->getEndpoint('/fixtures/between/' . $leagueId);
        }
        
        // Football Data API
        $endpoint = '/competitions/' . $leagueId . '/matches';
        return $this->getEndpoint($endpoint);
    }
    
    /**
     * Get match parameters
     * 
     * @param array $options Options
     * @return array Query parameters
     */
    private function getMatchParams($options) {
        $params = [];
        
        if ($this->provider === 'sportmonks') {
            // Sportmonks parameters
            if (isset($options['date'])) {
                $params['date'] = $options['date'];
            }
            if (isset($options['status'])) {
                $params['status'] = $options['status'];
            }
            $params['api_token'] = $this->apiKey;
            $params['include'] = 'localTeam,visitorTeam,stats,events';
            
        } else {
            // Football Data parameters
            if (isset($options['date'])) {
                $params['dateFrom'] = $options['date'];
                $params['dateTo'] = $options['date'];
            }
            if (isset($options['status'])) {
                $params['status'] = $options['status'];
            }
            if (isset($options['stage'])) {
                $params['stage'] = $options['stage'];
            }
        }
        
        return $params;
    }
    
    /**
     * Get match details endpoint
     * 
     * @param string $matchId Match ID
     * @return string Endpoint URL
     */
    private function getMatchDetailsEndpoint($matchId) {
        if ($this->provider === 'sportmonks') {
            return $this->getEndpoint('/fixtures/' . $matchId) . '?include=localTeam,visitorTeam,stats,events,lineups';
        }
        return $this->getEndpoint('/matches/' . $matchId);
    }
    
    /**
     * Get standings endpoint
     * 
     * @param string $leagueId League ID
     * @return string Endpoint URL
     */
    private function getStandingsEndpoint($leagueId) {
        if ($this->provider === 'sportmonks') {
            return $this->getEndpoint('/standings/' . $leagueId) . '?include=team,league';
        }
        return $this->getEndpoint('/competitions/' . $leagueId . '/standings');
    }
    
    /**
     * Get team endpoint
     * 
     * @param string $team Team identifier
     * @return string Endpoint URL
     */
    private function getTeamEndpoint($team) {
        if ($this->provider === 'sportmonks') {
            if (is_numeric($team)) {
                return $this->getEndpoint('/teams/' . $team) . '?include=players,coach';
            }
            return $this->getEndpoint('/teams/search/' . urlencode($team)) . '?include=players,coach';
        }
        
        if (is_numeric($team)) {
            return $this->getEndpoint('/teams/' . $team);
        }
        return $this->getEndpoint('/teams?name=' . urlencode($team));
    }
    
    /**
     * Get player stats endpoint
     * 
     * @param string $leagueId League ID
     * @param array $options Options
     * @return string Endpoint URL
     */
    private function getPlayerStatsEndpoint($leagueId, $options) {
        if ($this->provider === 'sportmonks') {
            return $this->getEndpoint('/players') . '?include=team,statistics&filter[league_id]=' . $leagueId;
        }
        return $this->getEndpoint('/competitions/' . $leagueId . '/scorers');
    }
    
    /**
     * Process competitions data
     * 
     * @param array $data Raw data
     * @return array Processed competitions
     */
    private function processCompetitions($data) {
        $competitions = [];
        
        if ($this->provider === 'sportmonks') {
            // Sportmonks format
            if (isset($data['data'])) {
                foreach ($data['data'] as $comp) {
                    $competitions[] = [
                        'id' => $comp['id'] ?? null,
                        'name' => $comp['name'] ?? null,
                        'country' => $comp['country']['name'] ?? null,
                        'season' => $comp['season']['name'] ?? null,
                        'type' => $comp['type'] ?? null
                    ];
                }
            }
        } else {
            // Football Data format
            if (isset($data['competitions'])) {
                foreach ($data['competitions'] as $comp) {
                    $competitions[] = [
                        'id' => $comp['id'] ?? null,
                        'name' => $comp['name'] ?? null,
                        'code' => $comp['code'] ?? null,
                        'area' => $comp['area']['name'] ?? null,
                        'season' => $comp['currentSeason']['startDate'] ?? null,
                        'type' => $comp['type'] ?? null
                    ];
                }
            }
        }
        
        return $competitions;
    }
    
    /**
     * Process matches data
     * 
     * @param array $data Raw data
     * @param string $league League key
     * @return array Processed matches
     */
    private function processMatches($data, $league) {
        $matches = [];
        
        if ($this->provider === 'sportmonks') {
            // Sportmonks format
            $fixtures = $data['data'] ?? [];
            foreach ($fixtures as $match) {
                $matches[] = $this->processSportmonksMatch($match, $league);
            }
        } else {
            // Football Data format
            $fixtures = $data['matches'] ?? [];
            foreach ($fixtures as $match) {
                $matches[] = $this->processFootballDataMatch($match, $league);
            }
        }
        
        return $matches;
    }
    
    /**
     * Process Sportmonks match
     */
    private function processSportmonksMatch($match, $league) {
        return [
            'id' => $match['id'] ?? null,
            'league' => $league,
            'home_team' => $match['localTeam']['name'] ?? null,
            'home_id' => $match['localTeam']['id'] ?? null,
            'away_team' => $match['visitorTeam']['name'] ?? null,
            'away_id' => $match['visitorTeam']['id'] ?? null,
            'status' => $this->mapMatchStatus($match['status'] ?? 'scheduled'),
            'date' => $match['date'] ?? null,
            'time' => $match['time'] ?? null,
            'home_score' => $match['scores']['localteam_score'] ?? 0,
            'away_score' => $match['scores']['visitorteam_score'] ?? 0,
            'venue' => $match['venue']['name'] ?? null,
            'round' => $match['round']['name'] ?? null,
            'stats' => $match['stats'] ?? [],
            'events' => $match['events'] ?? []
        ];
    }
    
    /**
     * Process Football Data match
     */
    private function processFootballDataMatch($match, $league) {
        return [
            'id' => $match['id'] ?? null,
            'league' => $league,
            'home_team' => $match['homeTeam']['name'] ?? null,
            'home_id' => $match['homeTeam']['id'] ?? null,
            'away_team' => $match['awayTeam']['name'] ?? null,
            'away_id' => $match['awayTeam']['id'] ?? null,
            'status' => $this->mapMatchStatus($match['status'] ?? 'SCHEDULED'),
            'date' => $match['utcDate'] ?? null,
            'time' => date('H:i', strtotime($match['utcDate'] ?? 'now')),
            'home_score' => $match['score']['fullTime']['home'] ?? 0,
            'away_score' => $match['score']['fullTime']['away'] ?? 0,
            'venue' => $match['venue'] ?? null,
            'round' => $match['round'] ?? null,
            'stats' => $match['statistics'] ?? [],
            'events' => $match['events'] ?? []
        ];
    }
    
    /**
     * Process match details
     */
    private function processMatchDetails($data) {
        if ($this->provider === 'sportmonks') {
            $match = $data['data'] ?? [];
            return $this->processSportmonksMatch($match, '');
        }
        
        $match = $data['match'] ?? $data;
        return $this->processFootballDataMatch($match, '');
    }
    
    /**
     * Process standings data
     * 
     * @param array $data Raw data
     * @return array Processed standings
     */
    private function processStandings($data) {
        $standings = [];
        
        if ($this->provider === 'sportmonks') {
            $items = $data['data'] ?? [];
            foreach ($items as $item) {
                $standings[] = [
                    'position' => $item['position'] ?? 0,
                    'team' => $item['team']['name'] ?? null,
                    'team_id' => $item['team']['id'] ?? null,
                    'played' => $item['played'] ?? 0,
                    'wins' => $item['win'] ?? 0,
                    'draws' => $item['draw'] ?? 0,
                    'losses' => $item['loss'] ?? 0,
                    'goals_for' => $item['goals']['scored'] ?? 0,
                    'goals_against' => $item['goals']['conceded'] ?? 0,
                    'goal_diff' => ($item['goals']['scored'] ?? 0) - ($item['goals']['conceded'] ?? 0),
                    'points' => $item['points'] ?? 0,
                    'form' => $item['form'] ?? null
                ];
            }
        } else {
            // Football Data format
            $standingsData = $data['standings'][0]['table'] ?? [];
            foreach ($standingsData as $item) {
                $standings[] = [
                    'position' => $item['position'] ?? 0,
                    'team' => $item['team']['name'] ?? null,
                    'team_id' => $item['team']['id'] ?? null,
                    'played' => $item['playedGames'] ?? 0,
                    'wins' => $item['won'] ?? 0,
                    'draws' => $item['draw'] ?? 0,
                    'losses' => $item['lost'] ?? 0,
                    'goals_for' => $item['goalsFor'] ?? 0,
                    'goals_against' => $item['goalsAgainst'] ?? 0,
                    'goal_diff' => $item['goalDifference'] ?? 0,
                    'points' => $item['points'] ?? 0,
                    'form' => $item['form'] ?? null
                ];
            }
        }
        
        return $standings;
    }
    
    /**
     * Process team details
     */
    private function processTeamDetails($data) {
        if ($this->provider === 'sportmonks') {
            $team = $data['data'] ?? [];
            return [
                'id' => $team['id'] ?? null,
                'name' => $team['name'] ?? null,
                'short_name' => $team['shortName'] ?? null,
                'country' => $team['country']['name'] ?? null,
                'venue' => $team['venue']['name'] ?? null,
                'coach' => $team['coach']['name'] ?? null,
                'players' => $team['players'] ?? []
            ];
        }
        
        $team = $data['team'] ?? $data;
        return [
            'id' => $team['id'] ?? null,
            'name' => $team['name'] ?? null,
            'short_name' => $team['shortName'] ?? null,
            'tla' => $team['tla'] ?? null,
            'venue' => $team['venue'] ?? null,
            'coach' => $team['coach']['name'] ?? null,
            'players' => $team['squad'] ?? []
        ];
    }
    
    /**
     * Process player statistics
     */
    private function processPlayerStats($data) {
        $players = [];
        
        if ($this->provider === 'sportmonks') {
            $items = $data['data'] ?? [];
            foreach ($items as $player) {
                $players[] = [
                    'id' => $player['id'] ?? null,
                    'name' => $player['full_name'] ?? null,
                    'team' => $player['team']['name'] ?? null,
                    'goals' => $player['statistics']['goals']['total'] ?? 0,
                    'assists' => $player['statistics']['goals']['assists'] ?? 0,
                    'appearances' => $player['statistics']['appearances'] ?? 0,
                    'minutes' => $player['statistics']['minutes'] ?? 0,
                    'yellow_cards' => $player['statistics']['cards']['yellow'] ?? 0,
                    'red_cards' => $player['statistics']['cards']['red'] ?? 0
                ];
            }
        } else {
            // Football Data format
            $items = $data['scorers'] ?? [];
            foreach ($items as $player) {
                $players[] = [
                    'id' => $player['player']['id'] ?? null,
                    'name' => $player['player']['name'] ?? null,
                    'team' => $player['team']['name'] ?? null,
                    'goals' => $player['goals'] ?? 0,
                    'assists' => $player['assists'] ?? 0,
                    'appearances' => $player['playedMatches'] ?? 0,
                    'penalties' => $player['penalties'] ?? 0
                ];
            }
        }
        
        return $players;
    }
    
    /**
     * Map match status
     */
    private function mapMatchStatus($status) {
        $statusMap = [
            'SCHEDULED' => 'scheduled',
            'LIVE' => 'live',
            'IN_PLAY' => 'live',
            'PAUSED' => 'live',
            'FINISHED' => 'completed',
            'FULLTIME' => 'completed',
            'AET' => 'completed',
            'PENALTY_SHOOTOUT' => 'completed',
            'CANCELLED' => 'cancelled',
            'POSTPONED' => 'postponed',
            'SUSPENDED' => 'postponed'
        ];
        
        return $statusMap[$status] ?? 'scheduled';
    }
    
    /**
     * Make API request
     */
    private function makeRequest($endpoint, $params = []) {
        if (empty($this->apiKey)) {
            logMessage('Football API key is not set', 'error');
            return ['error' => 'API key is not configured'];
        }
        
        // Add API key to params
        if ($this->provider === 'sportmonks') {
            $params['api_token'] = $this->apiKey;
        }
        
        // Build URL
        $url = $endpoint . (strpos($endpoint, '?') === false ? '?' : '&') . http_build_query($params);
        
        // Make request
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Accept: application/json',
            'X-Auth-Token: ' . ($this->provider === 'football_data' ? $this->apiKey : '')
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        
        // Log API usage
        $this->logApiUsage($endpoint, $httpCode, $error);
        
        if ($error) {
            logMessage('Football API error: ' . $error, 'error');
            return ['error' => 'Request failed: ' . $error];
        }
        
        if ($httpCode !== 200) {
            $errorMsg = 'HTTP ' . $httpCode;
            if ($httpCode === 401) {
                $errorMsg = 'Invalid API key';
            } elseif ($httpCode === 429) {
                $errorMsg = 'Rate limit exceeded';
            }
            logMessage('Football API error: ' . $errorMsg, 'error');
            return ['error' => $errorMsg];
        }
        
        $data = json_decode($response, true);
        
        if ($data === null) {
            logMessage('Football API invalid response', 'error');
            return ['error' => 'Invalid response format'];
        }
        
        return ['data' => $data];
    }
    
    /**
     * Log API usage
     */
    private function logApiUsage($endpoint, $httpCode, $error = '') {
        $status = ($httpCode >= 200 && $httpCode < 300) ? 'success' : 'error';
        
        if (function_exists('logApiUsage')) {
            logApiUsage(
                'football',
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
        $filename = 'football_' . md5($key) . '.json';
        return $cacheDir . $filename;
    }
    
    /**
     * Get supported leagues
     */
    public function getSupportedLeagues() {
        return array_keys($this->leagueMapping);
    }
}

// ============================================================
// USAGE EXAMPLE (COMMENTED OUT)
// ============================================================
/*
$footballApi = new FootballApi();

// Get Premier League matches
$matches = $footballApi->getMatches('premier_league', [
    'date' => date('Y-m-d')
]);

print_r($matches);

// Get La Liga standings
$standings = $footballApi->getStandings('la_liga');
print_r($standings);

// Get live matches
$live = $footballApi->getLiveMatches();
print_r($live);
*/