<?php
/**
 * ODIN9 - Multi-Sport Analytics Platform
 * Team Model
 * Version: 1.0.0
 * 
 * This file contains the Team model class for database operations.
 */

class Team {
    
    /**
     * @var PDO Database connection
     */
    private $db;
    
    /**
     * @var int Team ID
     */
    public $id;
    
    /**
     * @var int League ID
     */
    public $league_id;
    
    /**
     * @var string Team name (e.g., "Lakers")
     */
    public $name;
    
    /**
     * @var string Full name (e.g., "Los Angeles Lakers")
     */
    public $full_name;
    
    /**
     * @var string Abbreviation (e.g., "LAL")
     */
    public $abbreviation;
    
    /**
     * @var string City
     */
    public $city;
    
    /**
     * @var string State/Province
     */
    public $state;
    
    /**
     * @var string Country
     */
    public $country;
    
    /**
     * @var string API team ID
     */
    public $api_team_id;
    
    /**
     * @var string Venue name
     */
    public $venue_name;
    
    /**
     * @var int Venue capacity
     */
    public $venue_capacity;
    
    /**
     * @var int Founded year
     */
    public $founded_year;
    
    /**
     * @var array Colors (JSON)
     */
    public $colors;
    
    /**
     * @var string Logo URL
     */
    public $logo_url;
    
    /**
     * @var bool Is active
     */
    public $is_active;
    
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
     * @var League|null League object
     */
    private $league;
    
    /**
     * Constructor
     * 
     * @param int|null $id Team ID to load
     */
    public function __construct($id = null) {
        $this->db = db();
        
        if ($id !== null) {
            $this->load($id);
        }
    }
    
    /**
     * Load team by ID
     * 
     * @param int $id Team ID
     * @return bool Success
     */
    public function load($id) {
        $query = "SELECT * FROM teams WHERE id = ?";
        $result = dbFetchOne($query, [$id]);
        
        if ($result) {
            $this->hydrate($result);
            return true;
        }
        
        return false;
    }
    
    /**
     * Load team by API ID
     * 
     * @param string $apiTeamId API team ID
     * @return bool Success
     */
    public function loadByApiId($apiTeamId) {
        $query = "SELECT * FROM teams WHERE api_team_id = ?";
        $result = dbFetchOne($query, [$apiTeamId]);
        
        if ($result) {
            $this->hydrate($result);
            return true;
        }
        
        return false;
    }
    
    /**
     * Load team by name and league
     * 
     * @param string $name Team name
     * @param int $leagueId League ID
     * @return bool Success
     */
    public function loadByName($name, $leagueId) {
        $query = "SELECT * FROM teams WHERE name = ? AND league_id = ?";
        $result = dbFetchOne($query, [$name, $leagueId]);
        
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
        $this->name = $data['name'] ?? null;
        $this->full_name = $data['full_name'] ?? null;
        $this->abbreviation = $data['abbreviation'] ?? null;
        $this->city = $data['city'] ?? null;
        $this->state = $data['state'] ?? null;
        $this->country = $data['country'] ?? null;
        $this->api_team_id = $data['api_team_id'] ?? null;
        $this->venue_name = $data['venue_name'] ?? null;
        $this->venue_capacity = $data['venue_capacity'] ?? null;
        $this->founded_year = $data['founded_year'] ?? null;
        $this->colors = $data['colors'] ?? null;
        $this->logo_url = $data['logo_url'] ?? null;
        $this->is_active = isset($data['is_active']) ? (bool)$data['is_active'] : true;
        $this->created_at = $data['created_at'] ?? null;
        $this->updated_at = $data['updated_at'] ?? null;
        
        // Clear cache
        $this->league = null;
    }
    
    /**
     * Save team to database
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
     * Insert new team
     * 
     * @return bool Success
     */
    private function insert() {
        $query = "INSERT INTO teams (league_id, name, full_name, abbreviation, city, state, 
                  country, api_team_id, venue_name, venue_capacity, founded_year, colors, logo_url, is_active) 
                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $params = [
            $this->league_id,
            $this->name,
            $this->full_name,
            $this->abbreviation,
            $this->city,
            $this->state,
            $this->country,
            $this->api_team_id,
            $this->venue_name,
            $this->venue_capacity,
            $this->founded_year,
            is_array($this->colors) ? json_encode($this->colors) : $this->colors,
            $this->logo_url,
            $this->is_active ? 1 : 0
        ];
        
        $result = dbExecute($query, $params);
        
        if ($result) {
            $this->id = dbLastInsertId();
            return true;
        }
        
        return false;
    }
    
    /**
     * Update existing team
     * 
     * @return bool Success
     */
    private function update() {
        $query = "UPDATE teams SET 
                  league_id = ?, 
                  name = ?, 
                  full_name = ?, 
                  abbreviation = ?, 
                  city = ?, 
                  state = ?, 
                  country = ?, 
                  api_team_id = ?, 
                  venue_name = ?, 
                  venue_capacity = ?, 
                  founded_year = ?, 
                  colors = ?, 
                  logo_url = ?, 
                  is_active = ? 
                  WHERE id = ?";
        
        $params = [
            $this->league_id,
            $this->name,
            $this->full_name,
            $this->abbreviation,
            $this->city,
            $this->state,
            $this->country,
            $this->api_team_id,
            $this->venue_name,
            $this->venue_capacity,
            $this->founded_year,
            is_array($this->colors) ? json_encode($this->colors) : $this->colors,
            $this->logo_url,
            $this->is_active ? 1 : 0,
            $this->id
        ];
        
        return dbExecute($query, $params) !== false;
    }
    
    /**
     * Delete team
     * 
     * @return bool Success
     */
    public function delete() {
        if (!$this->id) {
            return false;
        }
        
        // Check if team has matches
        $query = "SELECT COUNT(*) FROM matches WHERE home_team_id = ? OR away_team_id = ?";
        $count = dbFetchColumn($query, [$this->id, $this->id]);
        
        if ($count > 0) {
            return false; // Cannot delete team with matches
        }
        
        // Check if team has players
        $query = "SELECT COUNT(*) FROM players WHERE team_id = ?";
        $count = dbFetchColumn($query, [$this->id]);
        
        if ($count > 0) {
            return false; // Cannot delete team with players
        }
        
        $query = "DELETE FROM teams WHERE id = ?";
        return dbExecute($query, [$this->id]) !== false;
    }
    
    /**
     * Get league for this team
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
     * Get players for this team
     * 
     * @param bool $activeOnly Only active players
     * @return array Players
     */
    public function getPlayers($activeOnly = true) {
        if (!$this->id) {
            return [];
        }
        
        $cacheKey = 'players_' . $this->id . '_' . ($activeOnly ? 'active' : 'all');
        
        if (isset($this->cache[$cacheKey])) {
            return $this->cache[$cacheKey];
        }
        
        $query = "SELECT * FROM players WHERE team_id = ?";
        $params = [$this->id];
        
        if ($activeOnly) {
            $query .= " AND is_active = 1";
        }
        
        $query .= " ORDER BY jersey_number, last_name";
        
        $result = dbFetchAll($query, $params);
        $this->cache[$cacheKey] = $result;
        
        return $result;
    }
    
    /**
     * Get matches for this team
     * 
     * @param array $filters Additional filters
     * @return array Matches
     */
    public function getMatches($filters = []) {
        if (!$this->id) {
            return [];
        }
        
        $query = "SELECT * FROM matches WHERE home_team_id = ? OR away_team_id = ?";
        $params = [$this->id, $this->id];
        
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
        
        $query .= " ORDER BY match_date " . (isset($filters['order']) ? $filters['order'] : 'DESC');
        
        if (isset($filters['limit'])) {
            $query .= " LIMIT ?";
            $params[] = $filters['limit'];
        }
        
        return dbFetchAll($query, $params);
    }
    
    /**
     * Get team statistics
     * 
     * @return array Team statistics
     */
    public function getStats() {
        if (!$this->id) {
            return [];
        }
        
        $cacheKey = 'stats_' . $this->id;
        
        if (isset($this->cache[$cacheKey])) {
            return $this->cache[$cacheKey];
        }
        
        $league = $this->getLeague();
        $season = $league ? $league->current_season : date('Y');
        
        $query = "SELECT * FROM statistics_teams WHERE team_id = ? AND season = ?";
        $result = dbFetchOne($query, [$this->id, $season]);
        
        $this->cache[$cacheKey] = $result;
        return $result;
    }
    
    /**
     * Get team form (recent results)
     * 
     * @param int $limit Number of games to include
     * @return array Form data
     */
    public function getForm($limit = 5) {
        if (!$this->id) {
            return [];
        }
        
        $cacheKey = 'form_' . $this->id . '_' . $limit;
        
        if (isset($this->cache[$cacheKey])) {
            return $this->cache[$cacheKey];
        }
        
        $query = "SELECT * FROM matches 
                  WHERE (home_team_id = ? OR away_team_id = ?) 
                  AND status = 'completed' 
                  ORDER BY match_date DESC 
                  LIMIT ?";
        
        $matches = dbFetchAll($query, [$this->id, $this->id, $limit]);
        
        $form = [];
        foreach ($matches as $match) {
            $isHome = $match['home_team_id'] == $this->id;
            $score = $isHome ? $match['home_score'] : $match['away_score'];
            $opponentScore = $isHome ? $match['away_score'] : $match['home_score'];
            $opponentId = $isHome ? $match['away_team_id'] : $match['home_team_id'];
            
            $form[] = [
                'match_id' => $match['id'],
                'date' => $match['match_date'],
                'is_home' => $isHome,
                'score' => $score,
                'opponent_score' => $opponentScore,
                'opponent_id' => $opponentId,
                'result' => $score > $opponentScore ? 'W' : ($score < $opponentScore ? 'L' : 'D')
            ];
        }
        
        $this->cache[$cacheKey] = $form;
        return $form;
    }
    
    /**
     * Get head-to-head record against another team
     * 
     * @param int $opponentId Opponent team ID
     * @param int $limit Number of games to include
     * @return array Head-to-head data
     */
    public function getHeadToHead($opponentId, $limit = 10) {
        if (!$this->id || !$opponentId) {
            return [];
        }
        
        $cacheKey = 'h2h_' . $this->id . '_' . $opponentId . '_' . $limit;
        
        if (isset($this->cache[$cacheKey])) {
            return $this->cache[$cacheKey];
        }
        
        $query = "SELECT * FROM matches 
                  WHERE ((home_team_id = ? AND away_team_id = ?) 
                  OR (home_team_id = ? AND away_team_id = ?)) 
                  AND status = 'completed' 
                  ORDER BY match_date DESC 
                  LIMIT ?";
        
        $matches = dbFetchAll($query, [$this->id, $opponentId, $opponentId, $this->id, $limit]);
        
        $results = [
            'wins' => 0,
            'losses' => 0,
            'draws' => 0,
            'matches' => []
        ];
        
        foreach ($matches as $match) {
            $isHome = $match['home_team_id'] == $this->id;
            $score = $isHome ? $match['home_score'] : $match['away_score'];
            $opponentScore = $isHome ? $match['away_score'] : $match['home_score'];
            
            if ($score > $opponentScore) {
                $results['wins']++;
            } elseif ($score < $opponentScore) {
                $results['losses']++;
            } else {
                $results['draws']++;
            }
            
            $results['matches'][] = [
                'match_id' => $match['id'],
                'date' => $match['match_date'],
                'is_home' => $isHome,
                'score' => $score,
                'opponent_score' => $opponentScore,
                'result' => $score > $opponentScore ? 'W' : ($score < $opponentScore ? 'L' : 'D')
            ];
        }
        
        $this->cache[$cacheKey] = $results;
        return $results;
    }
    
    /**
     * Get teams by league
     * 
     * @param int $leagueId League ID
     * @param bool $activeOnly Only active teams
     * @return array Teams
     */
    public static function getByLeague($leagueId, $activeOnly = true) {
        $query = "SELECT * FROM teams WHERE league_id = ?";
        $params = [$leagueId];
        
        if ($activeOnly) {
            $query .= " AND is_active = 1";
        }
        
        $query .= " ORDER BY name";
        
        return dbFetchAll($query, $params);
    }
    
    /**
     * Get team by ID
     * 
     * @param int $id Team ID
     * @return Team|null Team object or null
     */
    public static function getById($id) {
        $team = new self();
        if ($team->load($id)) {
            return $team;
        }
        return null;
    }
    
    /**
     * Get team by API ID
     * 
     * @param string $apiTeamId API team ID
     * @return Team|null Team object or null
     */
    public static function getByApiId($apiTeamId) {
        $team = new self();
        if ($team->loadByApiId($apiTeamId)) {
            return $team;
        }
        return null;
    }
    
    /**
     * Get team by name and league
     * 
     * @param string $name Team name
     * @param int $leagueId League ID
     * @return Team|null Team object or null
     */
    public static function getByName($name, $leagueId) {
        $team = new self();
        if ($team->loadByName($name, $leagueId)) {
            return $team;
        }
        return null;
    }
    
    /**
     * Search teams by name
     * 
     * @param string $query Search query
     * @param int $limit Result limit
     * @return array Teams
     */
    public static function search($query, $limit = 20) {
        $searchTerm = '%' . $query . '%';
        $sql = "SELECT * FROM teams 
                WHERE name LIKE ? OR full_name LIKE ? OR city LIKE ? 
                AND is_active = 1 
                LIMIT ?";
        
        return dbFetchAll($sql, [$searchTerm, $searchTerm, $searchTerm, $limit]);
    }
    
    /**
     * Check if team exists
     * 
     * @param int $id Team ID
     * @return bool
     */
    public static function exists($id) {
        $query = "SELECT COUNT(*) FROM teams WHERE id = ?";
        return dbFetchColumn($query, [$id]) > 0;
    }
    
    /**
     * Clear cache
     * 
     * @return void
     */
    public function clearCache() {
        $this->cache = [];
        $this->league = null;
    }
    
    /**
     * To array
     * 
     * @return array Team data
     */
    public function toArray() {
        return [
            'id' => $this->id,
            'league_id' => $this->league_id,
            'name' => $this->name,
            'full_name' => $this->full_name,
            'abbreviation' => $this->abbreviation,
            'city' => $this->city,
            'state' => $this->state,
            'country' => $this->country,
            'api_team_id' => $this->api_team_id,
            'venue_name' => $this->venue_name,
            'venue_capacity' => $this->venue_capacity,
            'founded_year' => $this->founded_year,
            'colors' => $this->colors,
            'logo_url' => $this->logo_url,
            'is_active' => $this->is_active,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at
        ];
    }
}

// ============================================================
// USAGE EXAMPLE (COMMENTED OUT)
// ============================================================
/*
// Get a team by ID
$team = Team::getById(1);
if ($team) {
    echo "Team: " . $team->full_name . "\n";
    echo "League: " . $team->getLeague()->name . "\n";
    
    // Get players
    $players = $team->getPlayers();
    print_r($players);
    
    // Get form
    $form = $team->getForm(5);
    print_r($form);
}

// Get teams by league
$teams = Team::getByLeague(1);
foreach ($teams as $t) {
    echo $t['full_name'] . "\n";
}
*/