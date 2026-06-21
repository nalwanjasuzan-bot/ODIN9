<?php
/**
 * ODIN9 - Multi-Sport Analytics Platform
 * Player Model
 * Version: 1.0.0
 * 
 * This file contains the Player model class for database operations.
 */

class Player {
    
    /**
     * @var PDO Database connection
     */
    private $db;
    
    /**
     * @var int Player ID
     */
    public $id;
    
    /**
     * @var int Team ID
     */
    public $team_id;
    
    /**
     * @var int Sport ID
     */
    public $sport_id;
    
    /**
     * @var string First name
     */
    public $first_name;
    
    /**
     * @var string Last name
     */
    public $last_name;
    
    /**
     * @var string Full name (generated)
     */
    public $full_name;
    
    /**
     * @var string Jersey number
     */
    public $jersey_number;
    
    /**
     * @var string Position
     */
    public $position;
    
    /**
     * @var int Height in cm
     */
    public $height_cm;
    
    /**
     * @var float Weight in kg
     */
    public $weight_kg;
    
    /**
     * @var string Birth date
     */
    public $birth_date;
    
    /**
     * @var string Nationality
     */
    public $nationality;
    
    /**
     * @var string API player ID
     */
    public $api_player_id;
    
    /**
     * @var string Profile image URL
     */
    public $profile_image_url;
    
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
     * @var Team|null Team object
     */
    private $team;
    
    /**
     * Constructor
     * 
     * @param int|null $id Player ID to load
     */
    public function __construct($id = null) {
        $this->db = db();
        
        if ($id !== null) {
            $this->load($id);
        }
    }
    
    /**
     * Load player by ID
     * 
     * @param int $id Player ID
     * @return bool Success
     */
    public function load($id) {
        $query = "SELECT * FROM players WHERE id = ?";
        $result = dbFetchOne($query, [$id]);
        
        if ($result) {
            $this->hydrate($result);
            return true;
        }
        
        return false;
    }
    
    /**
     * Load player by API ID
     * 
     * @param string $apiPlayerId API player ID
     * @return bool Success
     */
    public function loadByApiId($apiPlayerId) {
        $query = "SELECT * FROM players WHERE api_player_id = ?";
        $result = dbFetchOne($query, [$apiPlayerId]);
        
        if ($result) {
            $this->hydrate($result);
            return true;
        }
        
        return false;
    }
    
    /**
     * Load player by name and team
     * 
     * @param string $firstName First name
     * @param string $lastName Last name
     * @param int $teamId Team ID
     * @return bool Success
     */
    public function loadByName($firstName, $lastName, $teamId) {
        $query = "SELECT * FROM players WHERE first_name = ? AND last_name = ? AND team_id = ?";
        $result = dbFetchOne($query, [$firstName, $lastName, $teamId]);
        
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
        $this->team_id = $data['team_id'] ?? null;
        $this->sport_id = $data['sport_id'] ?? null;
        $this->first_name = $data['first_name'] ?? null;
        $this->last_name = $data['last_name'] ?? null;
        $this->full_name = $data['full_name'] ?? null;
        $this->jersey_number = $data['jersey_number'] ?? null;
        $this->position = $data['position'] ?? null;
        $this->height_cm = $data['height_cm'] ?? null;
        $this->weight_kg = $data['weight_kg'] ?? null;
        $this->birth_date = $data['birth_date'] ?? null;
        $this->nationality = $data['nationality'] ?? null;
        $this->api_player_id = $data['api_player_id'] ?? null;
        $this->profile_image_url = $data['profile_image_url'] ?? null;
        $this->is_active = isset($data['is_active']) ? (bool)$data['is_active'] : true;
        $this->created_at = $data['created_at'] ?? null;
        $this->updated_at = $data['updated_at'] ?? null;
        
        // Clear cache
        $this->team = null;
    }
    
    /**
     * Save player to database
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
     * Insert new player
     * 
     * @return bool Success
     */
    private function insert() {
        $query = "INSERT INTO players (team_id, sport_id, first_name, last_name, 
                  jersey_number, position, height_cm, weight_kg, birth_date, 
                  nationality, api_player_id, profile_image_url, is_active) 
                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $params = [
            $this->team_id,
            $this->sport_id,
            $this->first_name,
            $this->last_name,
            $this->jersey_number,
            $this->position,
            $this->height_cm,
            $this->weight_kg,
            $this->birth_date,
            $this->nationality,
            $this->api_player_id,
            $this->profile_image_url,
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
     * Update existing player
     * 
     * @return bool Success
     */
    private function update() {
        $query = "UPDATE players SET 
                  team_id = ?, 
                  sport_id = ?, 
                  first_name = ?, 
                  last_name = ?, 
                  jersey_number = ?, 
                  position = ?, 
                  height_cm = ?, 
                  weight_kg = ?, 
                  birth_date = ?, 
                  nationality = ?, 
                  api_player_id = ?, 
                  profile_image_url = ?, 
                  is_active = ? 
                  WHERE id = ?";
        
        $params = [
            $this->team_id,
            $this->sport_id,
            $this->first_name,
            $this->last_name,
            $this->jersey_number,
            $this->position,
            $this->height_cm,
            $this->weight_kg,
            $this->birth_date,
            $this->nationality,
            $this->api_player_id,
            $this->profile_image_url,
            $this->is_active ? 1 : 0,
            $this->id
        ];
        
        return dbExecute($query, $params) !== false;
    }
    
    /**
     * Delete player
     * 
     * @return bool Success
     */
    public function delete() {
        if (!$this->id) {
            return false;
        }
        
        // Check if player has statistics
        $query = "SELECT COUNT(*) FROM statistics_players WHERE player_id = ?";
        $count = dbFetchColumn($query, [$this->id]);
        
        if ($count > 0) {
            return false; // Cannot delete player with statistics
        }
        
        $query = "DELETE FROM players WHERE id = ?";
        return dbExecute($query, [$this->id]) !== false;
    }
    
    /**
     * Get team for this player
     * 
     * @return Team|null Team object
     */
    public function getTeam() {
        if ($this->team === null && $this->team_id) {
            $this->team = Team::getById($this->team_id);
        }
        return $this->team;
    }
    
    /**
     * Get player statistics
     * 
     * @param string|null $season Season filter
     * @return array Player statistics
     */
    public function getStats($season = null) {
        if (!$this->id) {
            return [];
        }
        
        $cacheKey = 'stats_' . $this->id . ($season ? '_' . $season : '');
        
        if (isset($this->cache[$cacheKey])) {
            return $this->cache[$cacheKey];
        }
        
        $query = "SELECT * FROM statistics_players WHERE player_id = ?";
        $params = [$this->id];
        
        if ($season) {
            $query .= " AND season = ?";
            $params[] = $season;
        } else {
            // Get latest season
            $query .= " ORDER BY season DESC LIMIT 1";
        }
        
        $result = dbFetchOne($query, $params);
        $this->cache[$cacheKey] = $result;
        
        return $result;
    }
    
    /**
     * Get player statistics by season
     * 
     * @return array All seasons statistics
     */
    public function getSeasonStats() {
        if (!$this->id) {
            return [];
        }
        
        $cacheKey = 'season_stats_' . $this->id;
        
        if (isset($this->cache[$cacheKey])) {
            return $this->cache[$cacheKey];
        }
        
        $query = "SELECT * FROM statistics_players WHERE player_id = ? ORDER BY season DESC";
        $result = dbFetchAll($query, [$this->id]);
        $this->cache[$cacheKey] = $result;
        
        return $result;
    }
    
    /**
     * Get players by team
     * 
     * @param int $teamId Team ID
     * @param bool $activeOnly Only active players
     * @return array Players
     */
    public static function getByTeam($teamId, $activeOnly = true) {
        $query = "SELECT * FROM players WHERE team_id = ?";
        $params = [$teamId];
        
        if ($activeOnly) {
            $query .= " AND is_active = 1";
        }
        
        $query .= " ORDER BY jersey_number, last_name";
        
        return dbFetchAll($query, $params);
    }
    
    /**
     * Get players by sport
     * 
     * @param int $sportId Sport ID
     * @param bool $activeOnly Only active players
     * @return array Players
     */
    public static function getBySport($sportId, $activeOnly = true) {
        $query = "SELECT * FROM players WHERE sport_id = ?";
        $params = [$sportId];
        
        if ($activeOnly) {
            $query .= " AND is_active = 1";
        }
        
        $query .= " ORDER BY last_name, first_name";
        
        return dbFetchAll($query, $params);
    }
    
    /**
     * Get player by ID
     * 
     * @param int $id Player ID
     * @return Player|null Player object or null
     */
    public static function getById($id) {
        $player = new self();
        if ($player->load($id)) {
            return $player;
        }
        return null;
    }
    
    /**
     * Get player by API ID
     * 
     * @param string $apiPlayerId API player ID
     * @return Player|null Player object or null
     */
    public static function getByApiId($apiPlayerId) {
        $player = new self();
        if ($player->loadByApiId($apiPlayerId)) {
            return $player;
        }
        return null;
    }
    
    /**
     * Search players by name
     * 
     * @param string $query Search query
     * @param int $limit Result limit
     * @return array Players
     */
    public static function search($query, $limit = 20) {
        $searchTerm = '%' . $query . '%';
        $sql = "SELECT * FROM players 
                WHERE first_name LIKE ? OR last_name LIKE ? OR full_name LIKE ? 
                AND is_active = 1 
                LIMIT ?";
        
        return dbFetchAll($sql, [$searchTerm, $searchTerm, $searchTerm, $limit]);
    }
    
    /**
     * Get top players by stat
     * 
     * @param int $sportId Sport ID
     * @param string $stat Stat field name
     * @param string $season Season
     * @param int $limit Result limit
     * @return array Top players
     */
    public static function getTopByStat($sportId, $stat, $season, $limit = 10) {
        $query = "SELECT p.*, sp.{$stat} as stat_value 
                  FROM statistics_players sp 
                  INNER JOIN players p ON sp.player_id = p.id 
                  WHERE p.sport_id = ? AND sp.season = ? AND sp.{$stat} IS NOT NULL 
                  ORDER BY sp.{$stat} DESC 
                  LIMIT ?";
        
        return dbFetchAll($query, [$sportId, $season, $limit]);
    }
    
    /**
     * Get player age
     * 
     * @return int|null Age in years
     */
    public function getAge() {
        if (!$this->birth_date) {
            return null;
        }
        
        $birthDate = new DateTime($this->birth_date);
        $now = new DateTime();
        $age = $now->diff($birthDate);
        
        return $age->y;
    }
    
    /**
     * Get player height formatted
     * 
     * @param string $format Format (imperial or metric)
     * @return string Formatted height
     */
    public function getHeight($format = 'metric') {
        if (!$this->height_cm) {
            return '—';
        }
        
        if ($format === 'imperial') {
            $inches = round($this->height_cm / 2.54);
            $feet = floor($inches / 12);
            $remainder = $inches % 12;
            return $feet . "'" . $remainder . '"';
        }
        
        return $this->height_cm . ' cm';
    }
    
    /**
     * Get player weight formatted
     * 
     * @param string $format Format (imperial or metric)
     * @return string Formatted weight
     */
    public function getWeight($format = 'metric') {
        if (!$this->weight_kg) {
            return '—';
        }
        
        if ($format === 'imperial') {
            $lbs = round($this->weight_kg * 2.20462);
            return $lbs . ' lbs';
        }
        
        return $this->weight_kg . ' kg';
    }
    
    /**
     * Check if player exists
     * 
     * @param int $id Player ID
     * @return bool
     */
    public static function exists($id) {
        $query = "SELECT COUNT(*) FROM players WHERE id = ?";
        return dbFetchColumn($query, [$id]) > 0;
    }
    
    /**
     * Clear cache
     * 
     * @return void
     */
    public function clearCache() {
        $this->cache = [];
        $this->team = null;
    }
    
    /**
     * To array
     * 
     * @return array Player data
     */
    public function toArray() {
        return [
            'id' => $this->id,
            'team_id' => $this->team_id,
            'sport_id' => $this->sport_id,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'full_name' => $this->full_name,
            'jersey_number' => $this->jersey_number,
            'position' => $this->position,
            'height_cm' => $this->height_cm,
            'weight_kg' => $this->weight_kg,
            'birth_date' => $this->birth_date,
            'nationality' => $this->nationality,
            'api_player_id' => $this->api_player_id,
            'profile_image_url' => $this->profile_image_url,
            'is_active' => $this->is_active,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'age' => $this->getAge(),
            'height' => $this->getHeight(),
            'weight' => $this->getWeight()
        ];
    }
}

// ============================================================
// USAGE EXAMPLE (COMMENTED OUT)
// ============================================================
/*
// Get a player by ID
$player = Player::getById(1);
if ($player) {
    echo "Player: " . $player->full_name . "\n";
    echo "Team: " . $player->getTeam()->name . "\n";
    echo "Position: " . $player->position . "\n";
    echo "Age: " . $player->getAge() . "\n";
    echo "Height: " . $player->getHeight('imperial') . "\n";
    
    // Get statistics
    $stats = $player->getStats();
    print_r($stats);
}

// Get players by team
$players = Player::getByTeam(1);
foreach ($players as $p) {
    echo $p['full_name'] . " (#" . $p['jersey_number'] . ")\n";
}

// Get top scorers
$topScorers = Player::getTopByStat(1, 'points', '2024-2025', 10);
foreach ($topScorers as $p) {
    echo $p['full_name'] . ": " . $p['stat_value'] . " points\n";
}
*/