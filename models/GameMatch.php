<?php
/**
 * ODIN9 - Multi-Sport Analytics Platform
 * Match Model
 * Version: 1.0.0
 * 
 * This file contains the GameMatch model class for database operations.
 * Named GameMatch because "Match" is a reserved keyword in PHP 8+.
 */

class GameMatch {
    
    /**
     * @var PDO Database connection
     */
    private $db;
    
    /**
     * @var int Match ID
     */
    public $id;
    
    /**
     * @var int League ID
     */
    public $league_id;
    
    /**
     * @var int Sport ID
     */
    public $sport_id;
    
    /**
     * @var int Home team ID
     */
    public $home_team_id;
    
    /**
     * @var int Away team ID
     */
    public $away_team_id;
    
    /**
     * @var string Match date/time
     */
    public $match_date;
    
    /**
     * @var string Status (scheduled, live, completed, cancelled, postponed)
     */
    public $status;
    
    /**
     * @var int Home team score
     */
    public $home_score;
    
    /**
     * @var int Away team score
     */
    public $away_score;
    
    /**
     * @var string Current period (quarter, half, inning, etc.)
     */
    public $period;
    
    /**
     * @var string Time remaining in current period
     */
    public $period_time;
    
    /**
     * @var string Venue name
     */
    public $venue;
    
    /**
     * @var string API match ID
     */
    public $api_match_id;
    
    /**
     * @var array Sport-specific data (JSON)
     */
    public $sport_specific_data;
    
    /**
     * @var bool Is finished
     */
    public $is_finished;
    
    /**
     * @var string Created at timestamp
     */
    public $created_at;
    
    /**
     * @var string Updated at timestamp
     */
    public $updated_at;
    
    /**
     * @var array Cache for related data
     */
    private $cache = [];
    
    /**
     * @var Team|null Home team object
     */
    private $homeTeam;
    
    /**
     * @var Team|null Away team object
     */
    private $awayTeam;
    
    /**
     * @var League|null League object
     */
    private $league;
    
    /**
     * Constructor
     * 
     * @param int|null $id Match ID to load
     */
    public function __construct($id = null) {
        $this->db = db();
        
        if ($id !== null) {
            $this->load($id);
        }
    }
    
    /**
     * Load match by ID
     * 
     * @param int $id Match ID
     * @return bool Success
     */
    public function load($id) {
        $query = "SELECT * FROM matches WHERE id = ?";
        $result = dbFetchOne($query, [$id]);
        
        if ($result) {
            $this->hydrate($result);
            return true;
        }
        
        return false;
    }
    
    /**
     * Load match by API ID
     * 
     * @param string $apiMatchId API match ID
     * @return bool Success
     */
    public function loadByApiId($apiMatchId) {
        $query = "SELECT * FROM matches WHERE api_match_id = ?";
        $result = dbFetchOne($query, [$apiMatchId]);
        
        if ($result) {
            $this->hydrate($result);
            return true;
        }
        
        return false;
    }
    
    /**
     * Hydrate object from array
     * 
     * @param array $data Data array
     * @return void
     */
    public function hydrate($data) {
        $this->id = $data['id'] ?? null;
        $this->league_id = $data['league_id'] ?? null;
        $this->sport_id = $data['sport_id'] ?? null;
        $this->home_team_id = $data['home_team_id'] ?? null;
        $this->away_team_id = $data['away_team_id'] ?? null;
        $this->match_date = $data['match_date'] ?? null;
        $this->status = $data['status'] ?? 'scheduled';
        $this->home_score = $data['home_score'] ?? 0;
        $this->away_score = $data['away_score'] ?? 0;
        $this->period = $data['period'] ?? null;
        $this->period_time = $data['period_time'] ?? null;
        $this->venue = $data['venue'] ?? null;
        $this->api_match_id = $data['api_match_id'] ?? null;
        $this->sport_specific_data = $data['sport_specific_data'] ?? null;
        $this->is_finished = isset($data['is_finished']) ? (bool)$data['is_finished'] : false;
        $this->created_at = $data['created_at'] ?? null;
        $this->updated_at = $data['updated_at'] ?? null;
        
        // Clear cache
        $this->homeTeam = null;
        $this->awayTeam = null;
        $this->league = null;
    }
    
    /**
     * Save match to database
     * 
     * @return bool Success
     */
    public function save() {
        if ($this->id) {
            return $this->update();
        } else {
            return $this->insert();
        }
    }
    
    /**
     * Insert new match
     * 
     * @return bool Success
     */
    private function insert() {
        $query = "INSERT INTO matches (league_id, sport_id, home_team_id, away_team_id, 
                  match_date, status, home_score, away_score, period, period_time, 
                  venue, api_match_id, sport_specific_data, is_finished) 
                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $params = [
            $this->league_id,
            $this->sport_id,
            $this->home_team_id,
            $this->away_team_id,
            $this->match_date,
            $this->status,
            $this->home_score,
            $this->away_score,
            $this->period,
            $this->period_time,
            $this->venue,
            $this->api_match_id,
            is_array($this->sport_specific_data) ? json_encode($this->sport_specific_data) : $this->sport_specific_data,
            $this->is_finished ? 1 : 0
        ];
        
        $result = dbExecute($query, $params);
        
        if ($result) {
            $this->id = dbLastInsertId();
            return true;
        }
        
        return false;
    }
    
    /**
     * Update existing match
     * 
     * @return bool Success
     */
    private function update() {
        $query = "UPDATE matches SET 
                  league_id = ?, 
                  sport_id = ?, 
                  home_team_id = ?, 
                  away_team_id = ?, 
                  match_date = ?, 
                  status = ?, 
                  home_score = ?, 
                  away_score = ?, 
                  period = ?, 
                  period_time = ?, 
                  venue = ?, 
                  api_match_id = ?, 
                  sport_specific_data = ?, 
                  is_finished = ? 
                  WHERE id = ?";
        
        $params = [
            $this->league_id,
            $this->sport_id,
            $this->home_team_id,
            $this->away_team_id,
            $this->match_date,
            $this->status,
            $this->home_score,
            $this->away_score,
            $this->period,
            $this->period_time,
            $this->venue,
            $this->api_match_id,
            is_array($this->sport_specific_data) ? json_encode($this->sport_specific_data) : $this->sport_specific_data,
            $this->is_finished ? 1 : 0,
            $this->id
        ];
        
        return dbExecute($query, $params) !== false;
    }
    
    /**
     * Delete match
     * 
     * @return bool Success
     */
    public function delete() {
        if (!$this->id) {
            return false;
        }
        
        // Check if match has predictions
        $query = "SELECT COUNT(*) FROM predictions WHERE match_id = ?";
        $count = dbFetchColumn($query, [$this->id]);
        
        if ($count > 0) {
            return false; // Cannot delete match with predictions
        }
        
        // Check if match has odds
        $query = "SELECT COUNT(*) FROM odds WHERE match_id = ?";
        $count = dbFetchColumn($query, [$this->id]);
        
        if ($count > 0) {
            return false; // Cannot delete match with odds
        }
        
        $query = "DELETE FROM matches WHERE id = ?";
        return dbExecute($query, [$this->id]) !== false;
    }
    
    /**
     * Get home team
     * 
     * @return Team|null Home team object
     */
    public function getHomeTeam() {
        if ($this->homeTeam === null && $this->home_team_id) {
            $this->homeTeam = Team::getById($this->home_team_id);
        }
        return $this->homeTeam;
    }
    
    /**
     * Get away team
     * 
     * @return Team|null Away team object
     */
    public function getAwayTeam() {
        if ($this->awayTeam === null && $this->away_team_id) {
            $this->awayTeam = Team::getById($this->away_team_id);
        }
        return $this->awayTeam;
    }
    
    /**
     * Get league
     * 
     * @return League|null League object
     */
    public function getLeague() {
        if ($this->league === null && $this->league_id) {
            $this->league = League::getById($this->league_id);
        }
        return $this->league;
    }
    
    /**
     * Get predictions for this match
     * 
     * @return array Predictions
     */
    public function getPredictions() {
        if (!$this->id) {
            return [];
        }
        
        $cacheKey = 'predictions_' . $this->id;
        
        if (isset($this->cache[$cacheKey])) {
            return $this->cache[$cacheKey];
        }
        
        $query = "SELECT * FROM predictions WHERE match_id = ? ORDER BY created_at DESC";
        $result = dbFetchAll($query, [$this->id]);
        $this->cache[$cacheKey] = $result;
        
        return $result;
    }
    
    /**
     * Get latest prediction
     * 
     * @return array|null Latest prediction
     */
    public function getLatestPrediction() {
        if (!$this->id) {
            return null;
        }
        
        $query = "SELECT * FROM predictions WHERE match_id = ? ORDER BY created_at DESC LIMIT 1";
        return dbFetchOne($query, [$this->id]);
    }
    
    /**
     * Get odds for this match
     * 
     * @param string $bookmaker Optional bookmaker filter
     * @return array Odds
     */
    public function getOdds($bookmaker = null) {
        if (!$this->id) {
            return [];
        }
        
        $cacheKey = 'odds_' . $this->id . ($bookmaker ? '_' . $bookmaker : '');
        
        if (isset($this->cache[$cacheKey])) {
            return $this->cache[$cacheKey];
        }
        
        $query = "SELECT * FROM odds WHERE match_id = ? AND is_active = 1";
        $params = [$this->id];
        
        if ($bookmaker) {
            $query .= " AND bookmaker = ?";
            $params[] = $bookmaker;
        }
        
        $query .= " ORDER BY last_updated DESC";
        
        $result = dbFetchAll($query, $params);
        $this->cache[$cacheKey] = $result;
        
        return $result;
    }
    
    /**
     * Get betting insights for this match
     * 
     * @return array Betting insights
     */
    public function getBettingInsights() {
        if (!$this->id) {
            return [];
        }
        
        $cacheKey = 'insights_' . $this->id;
        
        if (isset($this->cache[$cacheKey])) {
            return $this->cache[$cacheKey];
        }
        
        $query = "SELECT * FROM betting_insights WHERE match_id = ? AND is_active = 1 ORDER BY created_at DESC";
        $result = dbFetchAll($query, [$this->id]);
        $this->cache[$cacheKey] = $result;
        
        return $result;
    }
    
    /**
     * Update score
     * 
     * @param int $homeScore Home team score
     * @param int $awayScore Away team score
     * @param string|null $period Current period
     * @param string|null $periodTime Time remaining
     * @return bool Success
     */
    public function updateScore($homeScore, $awayScore, $period = null, $periodTime = null) {
        $this->home_score = $homeScore;
        $this->away_score = $awayScore;
        
        if ($period !== null) {
            $this->period = $period;
        }
        
        if ($periodTime !== null) {
            $this->period_time = $periodTime;
        }
        
        // If both scores are set and match is complete, mark as finished
        if ($homeScore > 0 || $awayScore > 0) {
            // Don't auto-mark as finished - let the API status determine
        }
        
        return $this->update();
    }
    
    /**
     * Mark match as finished
     * 
     * @return bool Success
     */
    public function markFinished() {
        $this->status = 'completed';
        $this->is_finished = true;
        return $this->update();
    }
    
    /**
     * Get matches by sport
     * 
     * @param int $sportId Sport ID
     * @param array $filters Additional filters
     * @return array Matches
     */
    public static function getBySport($sportId, $filters = []) {
        $query = "SELECT m.* FROM matches m 
                  INNER JOIN leagues l ON m.league_id = l.id 
                  WHERE l.sport_id = ?";
        $params = [$sportId];
        
        if (isset($filters['status'])) {
            $query .= " AND m.status = ?";
            $params[] = $filters['status'];
        }
        
        if (isset($filters['date_from'])) {
            $query .= " AND m.match_date >= ?";
            $params[] = $filters['date_from'];
        }
        
        if (isset($filters['date_to'])) {
            $query .= " AND m.match_date <= ?";
            $params[] = $filters['date_to'];
        }
        
        if (isset($filters['team_id'])) {
            $query .= " AND (m.home_team_id = ? OR m.away_team_id = ?)";
            $params[] = $filters['team_id'];
            $params[] = $filters['team_id'];
        }
        
        $query .= " ORDER BY m.match_date " . (isset($filters['order']) ? $filters['order'] : 'ASC');
        
        if (isset($filters['limit'])) {
            $query .= " LIMIT ?";
            $params[] = $filters['limit'];
        }
        
        return dbFetchAll($query, $params);
    }
    
    /**
     * Get live matches
     * 
     * @param int|null $sportId Optional sport filter
     * @return array Live matches
     */
    public static function getLiveMatches($sportId = null) {
        $query = "SELECT m.* FROM matches m 
                  INNER JOIN leagues l ON m.league_id = l.id 
                  WHERE m.status = 'live'";
        $params = [];
        
        if ($sportId) {
            $query .= " AND l.sport_id = ?";
            $params[] = $sportId;
        }
        
        $query .= " ORDER BY m.match_date ASC";
        
        return dbFetchAll($query, $params);
    }
    
    /**
     * Get matches for today
     * 
     * @param int|null $sportId Optional sport filter
     * @return array Today's matches
     */
    public static function getTodayMatches($sportId = null) {
        $query = "SELECT m.* FROM matches m 
                  INNER JOIN leagues l ON m.league_id = l.id 
                  WHERE DATE(m.match_date) = CURDATE()";
        $params = [];
        
        if ($sportId) {
            $query .= " AND l.sport_id = ?";
            $params[] = $sportId;
        }
        
        $query .= " ORDER BY m.match_date ASC";
        
        return dbFetchAll($query, $params);
    }
    
    /**
     * Get match by ID
     * 
     * @param int $id Match ID
     * @return GameMatch|null GameMatch object or null
     */
    public static function getById($id) {
        $match = new self();
        if ($match->load($id)) {
            return $match;
        }
        return null;
    }
    
    /**
     * Get match by API ID
     * 
     * @param string $apiMatchId API match ID
     * @return GameMatch|null GameMatch object or null
     */
    public static function getByApiId($apiMatchId) {
        $match = new self();
        if ($match->loadByApiId($apiMatchId)) {
            return $match;
        }
        return null;
    }
    
    /**
     * Check if match exists
     * 
     * @param int $id Match ID
     * @return bool
     */
    public static function exists($id) {
        $query = "SELECT COUNT(*) FROM matches WHERE id = ?";
        return dbFetchColumn($query, [$id]) > 0;
    }
    
    /**
     * Get match count by status
     * 
     * @param string $status Status filter
     * @param int|null $sportId Optional sport filter
     * @return int Count
     */
    public static function countByStatus($status, $sportId = null) {
        $query = "SELECT COUNT(*) FROM matches m 
                  INNER JOIN leagues l ON m.league_id = l.id 
                  WHERE m.status = ?";
        $params = [$status];
        
        if ($sportId) {
            $query .= " AND l.sport_id = ?";
            $params[] = $sportId;
        }
        
        return (int)dbFetchColumn($query, $params);
    }
    
    /**
     * Clear cache
     * 
     * @return void
     */
    public function clearCache() {
        $this->cache = [];
        $this->homeTeam = null;
        $this->awayTeam = null;
        $this->league = null;
    }
    
    /**
     * To array
     * 
     * @return array Match data
     */
    public function toArray() {
        return [
            'id' => $this->id,
            'league_id' => $this->league_id,
            'sport_id' => $this->sport_id,
            'home_team_id' => $this->home_team_id,
            'away_team_id' => $this->away_team_id,
            'match_date' => $this->match_date,
            'status' => $this->status,
            'home_score' => $this->home_score,
            'away_score' => $this->away_score,
            'period' => $this->period,
            'period_time' => $this->period_time,
            'venue' => $this->venue,
            'api_match_id' => $this->api_match_id,
            'sport_specific_data' => $this->sport_specific_data,
            'is_finished' => $this->is_finished,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at
        ];
    }
}

// ============================================================
// USAGE EXAMPLE (COMMENTED OUT)
// ============================================================
/*
// Get a match by ID
$match = GameMatch::getById(1);
if ($match) {
    echo "Match: " . $match->getHomeTeam()->name . " vs " . $match->getAwayTeam()->name . "\n";
    echo "Status: " . $match->status . "\n";
    echo "Score: " . $match->home_score . " - " . $match->away_score . "\n";
    
    // Get predictions
    $predictions = $match->getPredictions();
    print_r($predictions);
}

// Get live matches
$liveMatches = GameMatch::getLiveMatches();
foreach ($liveMatches as $m) {
    echo "Live: " . $m['home_team_id'] . " vs " . $m['away_team_id'] . "\n";
}

// Get today's matches
$todayMatches = GameMatch::getTodayMatches();
foreach ($todayMatches as $m) {
    echo $m['match_date'] . " - " . $m['home_team_id'] . " vs " . $m['away_team_id'] . "\n";
}
*/