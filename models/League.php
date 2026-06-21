<?php
/**
 * ODIN9 - Multi-Sport Analytics Platform
 * League Model
 * Version: 1.0.0
 * 
 * This file contains the League model class for database operations.
 */

class League {
    
    /**
     * @var PDO Database connection
     */
    private $db;
    
    /**
     * @var int League ID
     */
    public $id;
    
    /**
     * @var int Sport ID
     */
    public $sport_id;
    
    /**
     * @var string League name (e.g., "NBA")
     */
    public $name;
    
    /**
     * @var string Full name (e.g., "National Basketball Association")
     */
    public $full_name;
    
    /**
     * @var string API league ID
     */
    public $api_league_id;
    
    /**
     * @var string Country
     */
    public $country;
    
    /**
     * @var string Season start date
     */
    public $season_start;
    
    /**
     * @var string Season end date
     */
    public $season_end;
    
    /**
     * @var string Current season (e.g., "2024-2025")
     */
    public $current_season;
    
    /**
     * @var bool Is active
     */
    public $is_active;
    
    /**
     * @var string Logo URL
     */
    public $logo_url;
    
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
     * @var Sport|null Sport object
     */
    private $sport;
    
    /**
     * Constructor
     * 
     * @param int|null $id League ID to load
     */
    public function __construct($id = null) {
        $this->db = db();
        
        if ($id !== null) {
            $this->load($id);
        }
    }
    
    /**
     * Load league by ID
     * 
     * @param int $id League ID
     * @return bool Success
     */
    public function load($id) {
        $query = "SELECT * FROM leagues WHERE id = ?";
        $result = dbFetchOne($query, [$id]);
        
        if ($result) {
            $this->hydrate($result);
            return true;
        }
        
        return false;
    }
    
    /**
     * Load league by name and sport
     * 
     * @param string $name League name
     * @param int $sportId Sport ID
     * @return bool Success
     */
    public function loadByName($name, $sportId) {
        $query = "SELECT * FROM leagues WHERE name = ? AND sport_id = ?";
        $result = dbFetchOne($query, [$name, $sportId]);
        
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
        $this->sport_id = $data['sport_id'] ?? null;
        $this->name = $data['name'] ?? null;
        $this->full_name = $data['full_name'] ?? null;
        $this->api_league_id = $data['api_league_id'] ?? null;
        $this->country = $data['country'] ?? null;
        $this->season_start = $data['season_start'] ?? null;
        $this->season_end = $data['season_end'] ?? null;
        $this->current_season = $data['current_season'] ?? null;
        $this->is_active = isset($data['is_active']) ? (bool)$data['is_active'] : true;
        $this->logo_url = $data['logo_url'] ?? null;
        $this->created_at = $data['created_at'] ?? null;
        $this->updated_at = $data['updated_at'] ?? null;
        
        // Clear sport cache
        $this->sport = null;
    }
    
    /**
     * Save league to database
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
     * Insert new league
     * 
     * @return bool Success
     */
    private function insert() {
        $query = "INSERT INTO leagues (sport_id, name, full_name, api_league_id, country, 
                  season_start, season_end, current_season, is_active, logo_url) 
                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $params = [
            $this->sport_id,
            $this->name,
            $this->full_name,
            $this->api_league_id,
            $this->country,
            $this->season_start,
            $this->season_end,
            $this->current_season,
            $this->is_active ? 1 : 0,
            $this->logo_url
        ];
        
        $result = dbExecute($query, $params);
        
        if ($result) {
            $this->id = dbLastInsertId();
            return true;
        }
        
        return false;
    }
    
    /**
     * Update existing league
     * 
     * @return bool Success
     */
    private function update() {
        $query = "UPDATE leagues SET 
                  sport_id = ?, 
                  name = ?, 
                  full_name = ?, 
                  api_league_id = ?, 
                  country = ?, 
                  season_start = ?, 
                  season_end = ?, 
                  current_season = ?, 
                  is_active = ?, 
                  logo_url = ? 
                  WHERE id = ?";
        
        $params = [
            $this->sport_id,
            $this->name,
            $this->full_name,
            $this->api_league_id,
            $this->country,
            $this->season_start,
            $this->season_end,
            $this->current_season,
            $this->is_active ? 1 : 0,
            $this->logo_url,
            $this->id
        ];
        
        return dbExecute($query, $params) !== false;
    }
    
    /**
     * Delete league
     * 
     * @return bool Success
     */
    public function delete() {
        if (!$this->id) {
            return false;
        }
        
        // Check if league has teams
        $query = "SELECT COUNT(*) FROM teams WHERE league_id = ?";
        $count = dbFetchColumn($query, [$this->id]);
        
        if ($count > 0) {
            return false; // Cannot delete league with teams
        }
        
        // Check if league has matches
        $query = "SELECT COUNT(*) FROM matches WHERE league_id = ?";
        $count = dbFetchColumn($query, [$this->id]);
        
        if ($count > 0) {
            return false; // Cannot delete league with matches
        }
        
        $query = "DELETE FROM leagues WHERE id = ?";
        return dbExecute($query, [$this->id]) !== false;
    }
    
    /**
     * Get sport for this league
     * 
     * @return Sport|null Sport object
     */
    public function getSport() {
        if ($this->sport === null && $this->sport_id) {
            $this->sport = Sport::getById($this->sport_id);
        }
        return $this->sport;
    }
    
    /**
     * Get teams for this league
     * 
     * @param bool $activeOnly Only active teams
     * @return array Teams
     */
    public function getTeams($activeOnly = true) {
        if (!$this->id) {
            return [];
        }
        
        $cacheKey = 'teams_' . $this->id . '_' . ($activeOnly ? 'active' : 'all');
        
        if (isset($this->cache[$cacheKey])) {
            return $this->cache[$cacheKey];
        }
        
        $query = "SELECT * FROM teams WHERE league_id = ?";
        $params = [$this->id];
        
        if ($activeOnly) {
            $query .= " AND is_active = 1";
        }
        
        $query .= " ORDER BY name";
        
        $result = dbFetchAll($query, $params);
        $this->cache[$cacheKey] = $result;
        
        return $result;
    }
    
    /**
     * Get matches for this league
     * 
     * @param array $filters Additional filters
     * @return array Matches
     */
    public function getMatches($filters = []) {
        if (!$this->id) {
            return [];
        }
        
        $query = "SELECT * FROM matches WHERE league_id = ?";
        $params = [$this->id];
        
        // Apply filters
        if (isset($filters['status'])) {
            $query .= " AND status = ?";
            $params[] = $filters['status'];
        }
        
        if (isset($filters['date_from'])) {
            $query .= " AND match_date >= ?";
            $params[] = $filters['date_from'];
        }
        
        if (isset($filters['date_to'])) {
            $query .= " AND match_date <= ?";
            $params[] = $filters['date_to'];
        }
        
        if (isset($filters['team_id'])) {
            $query .= " AND (home_team_id = ? OR away_team_id = ?)";
            $params[] = $filters['team_id'];
            $params[] = $filters['team_id'];
        }
        
        // Order by date
        $query .= " ORDER BY match_date " . (isset($filters['order']) ? $filters['order'] : 'ASC');
        
        // Limit
        if (isset($filters['limit'])) {
            $query .= " LIMIT ?";
            $params[] = $filters['limit'];
        }
        
        return dbFetchAll($query, $params);
    }
    
    /**
     * Get standings for this league
     * 
     * @return array Standings
     */
    public function getStandings() {
        if (!$this->id) {
            return [];
        }
        
        $cacheKey = 'standings_' . $this->id;
        
        if (isset($this->cache[$cacheKey])) {
            return $this->cache[$cacheKey];
        }
        
        $query = "SELECT * FROM statistics_teams 
                  WHERE team_id IN (SELECT id FROM teams WHERE league_id = ?) 
                  AND season = ? 
                  ORDER BY points DESC, win_percentage DESC";
        
        $params = [$this->id, $this->current_season];
        
        $result = dbFetchAll($query, $params);
        $this->cache[$cacheKey] = $result;
        
        return $result;
    }
    
    /**
     * Get league statistics
     * 
     * @return array Statistics
     */
    public function getStats() {
        if (!$this->id) {
            return [];
        }
        
        $stats = [];
        
        // Count teams
        $query = "SELECT COUNT(*) FROM teams WHERE league_id = ? AND is_active = 1";
        $stats['teams'] = (int)dbFetchColumn($query, [$this->id]);
        
        // Count matches (today)
        $query = "SELECT COUNT(*) FROM matches WHERE league_id = ? AND DATE(match_date) = CURDATE()";
        $stats['matches_today'] = (int)dbFetchColumn($query, [$this->id]);
        
        // Count live matches
        $query = "SELECT COUNT(*) FROM matches WHERE league_id = ? AND status = 'live'";
        $stats['live_matches'] = (int)dbFetchColumn($query, [$this->id]);
        
        // Count completed matches
        $query = "SELECT COUNT(*) FROM matches WHERE league_id = ? AND status = 'completed'";
        $stats['completed_matches'] = (int)dbFetchColumn($query, [$this->id]);
        
        // Get top scorer (if applicable)
        $query = "SELECT player_id, SUM(points) as total_points 
                  FROM statistics_players 
                  WHERE team_id IN (SELECT id FROM teams WHERE league_id = ?) 
                  AND season = ? 
                  GROUP BY player_id 
                  ORDER BY total_points DESC 
                  LIMIT 1";
        $topScorer = dbFetchOne($query, [$this->id, $this->current_season]);
        
        if ($topScorer) {
            $playerQuery = "SELECT name FROM players WHERE id = ?";
            $playerName = dbFetchColumn($playerQuery, [$topScorer['player_id']]);
            $stats['top_scorer'] = [
                'player' => $playerName,
                'points' => $topScorer['total_points']
            ];
        }
        
        return $stats;
    }
    
    /**
     * Get leagues by sport
     * 
     * @param int $sportId Sport ID
     * @param bool $activeOnly Only active leagues
     * @return array Leagues
     */
    public static function getBySport($sportId, $activeOnly = true) {
        $query = "SELECT * FROM leagues WHERE sport_id = ?";
        $params = [$sportId];
        
        if ($activeOnly) {
            $query .= " AND is_active = 1";
        }
        
        $query .= " ORDER BY name";
        
        return dbFetchAll($query, $params);
    }
    
    /**
     * Get league by ID
     * 
     * @param int $id League ID
     * @return League|null League object or null
     */
    public static function getById($id) {
        $league = new self();
        if ($league->load($id)) {
            return $league;
        }
        return null;
    }
    
    /**
     * Get league by name and sport
     * 
     * @param string $name League name
     * @param int $sportId Sport ID
     * @return League|null League object or null
     */
    public static function getByName($name, $sportId) {
        $league = new self();
        if ($league->loadByName($name, $sportId)) {
            return $league;
        }
        return null;
    }
    
    /**
     * Get all active leagues
     * 
     * @return array Active leagues
     */
    public static function getActiveLeagues() {
        $query = "SELECT * FROM leagues WHERE is_active = 1 ORDER BY name";
        return dbFetchAll($query);
    }
    
    /**
     * Get all leagues
     * 
     * @return array All leagues
     */
    public static function getAllLeagues() {
        $query = "SELECT * FROM leagues ORDER BY name";
        return dbFetchAll($query);
    }
    
    /**
     * Get league ID by name
     * 
     * @param string $name League name
     * @param int $sportId Sport ID
     * @return int|null League ID or null
     */
    public static function getIdByName($name, $sportId) {
        $query = "SELECT id FROM leagues WHERE name = ? AND sport_id = ?";
        return dbFetchColumn($query, [$name, $sportId]);
    }
    
    /**
     * Check if league exists
     * 
     * @param int $id League ID
     * @return bool
     */
    public static function exists($id) {
        $query = "SELECT COUNT(*) FROM leagues WHERE id = ?";
        return dbFetchColumn($query, [$id]) > 0;
    }
    
    /**
     * Clear cache
     * 
     * @return void
     */
    public function clearCache() {
        $this->cache = [];
        $this->sport = null;
    }
    
    /**
     * To array
     * 
     * @return array League data
     */
    public function toArray() {
        return [
            'id' => $this->id,
            'sport_id' => $this->sport_id,
            'name' => $this->name,
            'full_name' => $this->full_name,
            'api_league_id' => $this->api_league_id,
            'country' => $this->country,
            'season_start' => $this->season_start,
            'season_end' => $this->season_end,
            'current_season' => $this->current_season,
            'is_active' => $this->is_active,
            'logo_url' => $this->logo_url,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at
        ];
    }
}

// ============================================================
// USAGE EXAMPLE (COMMENTED OUT)
// ============================================================
/*
// Get a league by ID
$league = League::getById(1);
if ($league) {
    echo "League: " . $league->name . "\n";
    echo "Sport: " . $league->getSport()->display_name . "\n";
    
    // Get teams
    $teams = $league->getTeams();
    print_r($teams);
    
    // Get standings
    $standings = $league->getStandings();
    print_r($standings);
}

// Get leagues by sport
$leagues = League::getBySport(1);
foreach ($leagues as $l) {
    echo $l['name'] . "\n";
}

// Create a new league
$newLeague = new League();
$newLeague->sport_id = 1;
$newLeague->name = 'New League';
$newLeague->full_name = 'New Basketball League';
$newLeague->country = 'USA';
$newLeague->current_season = '2024-2025';
$newLeague->save();
*/