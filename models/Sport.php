<?php
/**
 * ODIN9 - Multi-Sport Analytics Platform
 * Sport Model
 * Version: 1.0.0
 * 
 * This file contains the Sport model class for database operations.
 */

class Sport {
    
    /**
     * @var PDO Database connection
     */
    private $db;
    
    /**
     * @var int Sport ID
     */
    public $id;
    
    /**
     * @var string Sport name (e.g., "NBA", "NFL")
     */
    public $name;
    
    /**
     * @var string Display name (e.g., "Basketball", "Football")
     */
    public $display_name;
    
    /**
     * @var string Sport type (team, individual)
     */
    public $sport_type;
    
    /**
     * @var string API endpoint
     */
    public $api_endpoint;
    
    /**
     * @var bool Is active
     */
    public $is_active;
    
    /**
     * @var int Sort order
     */
    public $sort_order;
    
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
     * Constructor
     * 
     * @param int|null $id Sport ID to load
     */
    public function __construct($id = null) {
        $this->db = db();
        
        if ($id !== null) {
            $this->load($id);
        }
    }
    
    /**
     * Load sport by ID
     * 
     * @param int $id Sport ID
     * @return bool Success
     */
    public function load($id) {
        $query = "SELECT * FROM sports WHERE id = ?";
        $result = dbFetchOne($query, [$id]);
        
        if ($result) {
            $this->hydrate($result);
            return true;
        }
        
        return false;
    }
    
    /**
     * Load sport by name
     * 
     * @param string $name Sport name
     * @return bool Success
     */
    public function loadByName($name) {
        $query = "SELECT * FROM sports WHERE name = ?";
        $result = dbFetchOne($query, [$name]);
        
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
        $this->name = $data['name'] ?? null;
        $this->display_name = $data['display_name'] ?? null;
        $this->sport_type = $data['sport_type'] ?? 'team';
        $this->api_endpoint = $data['api_endpoint'] ?? null;
        $this->is_active = isset($data['is_active']) ? (bool)$data['is_active'] : true;
        $this->sort_order = $data['sort_order'] ?? 0;
        $this->created_at = $data['created_at'] ?? null;
        $this->updated_at = $data['updated_at'] ?? null;
    }
    
    /**
     * Save sport to database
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
     * Insert new sport
     * 
     * @return bool Success
     */
    private function insert() {
        $query = "INSERT INTO sports (name, display_name, sport_type, api_endpoint, is_active, sort_order) 
                  VALUES (?, ?, ?, ?, ?, ?)";
        
        $params = [
            $this->name,
            $this->display_name,
            $this->sport_type,
            $this->api_endpoint,
            $this->is_active ? 1 : 0,
            $this->sort_order
        ];
        
        $result = dbExecute($query, $params);
        
        if ($result) {
            $this->id = dbLastInsertId();
            return true;
        }
        
        return false;
    }
    
    /**
     * Update existing sport
     * 
     * @return bool Success
     */
    private function update() {
        $query = "UPDATE sports SET 
                  name = ?, 
                  display_name = ?, 
                  sport_type = ?, 
                  api_endpoint = ?, 
                  is_active = ?, 
                  sort_order = ? 
                  WHERE id = ?";
        
        $params = [
            $this->name,
            $this->display_name,
            $this->sport_type,
            $this->api_endpoint,
            $this->is_active ? 1 : 0,
            $this->sort_order,
            $this->id
        ];
        
        return dbExecute($query, $params) !== false;
    }
    
    /**
     * Delete sport
     * 
     * @return bool Success
     */
    public function delete() {
        if (!$this->id) {
            return false;
        }
        
        // Check if sport has leagues
        $query = "SELECT COUNT(*) FROM leagues WHERE sport_id = ?";
        $count = dbFetchColumn($query, [$this->id]);
        
        if ($count > 0) {
            return false; // Cannot delete sport with leagues
        }
        
        $query = "DELETE FROM sports WHERE id = ?";
        return dbExecute($query, [$this->id]) !== false;
    }
    
    /**
     * Get leagues for this sport
     * 
     * @param bool $activeOnly Only active leagues
     * @return array Leagues
     */
    public function getLeagues($activeOnly = true) {
        if (!$this->id) {
            return [];
        }
        
        $cacheKey = 'leagues_' . $this->id . '_' . ($activeOnly ? 'active' : 'all');
        
        if (isset($this->cache[$cacheKey])) {
            return $this->cache[$cacheKey];
        }
        
        $query = "SELECT * FROM leagues WHERE sport_id = ?";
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
     * Get teams for this sport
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
        
        $query = "SELECT t.* FROM teams t 
                  INNER JOIN leagues l ON t.league_id = l.id 
                  WHERE l.sport_id = ?";
        $params = [$this->id];
        
        if ($activeOnly) {
            $query .= " AND t.is_active = 1";
        }
        
        $query .= " ORDER BY t.name";
        
        $result = dbFetchAll($query, $params);
        $this->cache[$cacheKey] = $result;
        
        return $result;
    }
    
    /**
     * Get matches for this sport
     * 
     * @param array $filters Additional filters
     * @return array Matches
     */
    public function getMatches($filters = []) {
        if (!$this->id) {
            return [];
        }
        
        $query = "SELECT m.* FROM matches m 
                  INNER JOIN leagues l ON m.league_id = l.id 
                  WHERE l.sport_id = ?";
        $params = [$this->id];
        
        // Apply filters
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
        
        // Order by date
        $query .= " ORDER BY m.match_date " . (isset($filters['order']) ? $filters['order'] : 'ASC');
        
        // Limit
        if (isset($filters['limit'])) {
            $query .= " LIMIT ?";
            $params[] = $filters['limit'];
        }
        
        return dbFetchAll($query, $params);
    }
    
    /**
     * Get active sports
     * 
     * @return array Active sports
     */
    public static function getActiveSports() {
        $query = "SELECT * FROM sports WHERE is_active = 1 ORDER BY sort_order, name";
        return dbFetchAll($query);
    }
    
    /**
     * Get all sports
     * 
     * @return array All sports
     */
    public static function getAllSports() {
        $query = "SELECT * FROM sports ORDER BY sort_order, name";
        return dbFetchAll($query);
    }
    
    /**
     * Get sport by ID
     * 
     * @param int $id Sport ID
     * @return Sport|null Sport object or null
     */
    public static function getById($id) {
        $sport = new self();
        if ($sport->load($id)) {
            return $sport;
        }
        return null;
    }
    
    /**
     * Get sport by name
     * 
     * @param string $name Sport name
     * @return Sport|null Sport object or null
     */
    public static function getByName($name) {
        $sport = new self();
        if ($sport->loadByName($name)) {
            return $sport;
        }
        return null;
    }
    
    /**
     * Get sport ID by name
     * 
     * @param string $name Sport name
     * @return int|null Sport ID or null
     */
    public static function getIdByName($name) {
        $query = "SELECT id FROM sports WHERE name = ?";
        return dbFetchColumn($query, [$name]);
    }
    
    /**
     * Get sport name by ID
     * 
     * @param int $id Sport ID
     * @return string|null Sport name or null
     */
    public static function getNameById($id) {
        $query = "SELECT name FROM sports WHERE id = ?";
        return dbFetchColumn($query, [$id]);
    }
    
    /**
     * Get sport display name by ID
     * 
     * @param int $id Sport ID
     * @return string|null Display name or null
     */
    public static function getDisplayNameById($id) {
        $query = "SELECT display_name FROM sports WHERE id = ?";
        return dbFetchColumn($query, [$id]);
    }
    
    /**
     * Check if sport exists
     * 
     * @param int $id Sport ID
     * @return bool
     */
    public static function exists($id) {
        $query = "SELECT COUNT(*) FROM sports WHERE id = ?";
        return dbFetchColumn($query, [$id]) > 0;
    }
    
    /**
     * Get sport statistics
     * 
     * @return array Statistics
     */
    public function getStats() {
        if (!$this->id) {
            return [];
        }
        
        $stats = [];
        
        // Count leagues
        $query = "SELECT COUNT(*) FROM leagues WHERE sport_id = ? AND is_active = 1";
        $stats['leagues'] = (int)dbFetchColumn($query, [$this->id]);
        
        // Count teams
        $query = "SELECT COUNT(*) FROM teams t 
                  INNER JOIN leagues l ON t.league_id = l.id 
                  WHERE l.sport_id = ? AND t.is_active = 1";
        $stats['teams'] = (int)dbFetchColumn($query, [$this->id]);
        
        // Count matches (today)
        $query = "SELECT COUNT(*) FROM matches m 
                  INNER JOIN leagues l ON m.league_id = l.id 
                  WHERE l.sport_id = ? AND DATE(m.match_date) = CURDATE()";
        $stats['matches_today'] = (int)dbFetchColumn($query, [$this->id]);
        
        // Count live matches
        $query = "SELECT COUNT(*) FROM matches m 
                  INNER JOIN leagues l ON m.league_id = l.id 
                  WHERE l.sport_id = ? AND m.status = 'live'";
        $stats['live_matches'] = (int)dbFetchColumn($query, [$this->id]);
        
        // Count predictions
        $query = "SELECT COUNT(*) FROM predictions p 
                  INNER JOIN matches m ON p.match_id = m.id 
                  INNER JOIN leagues l ON m.league_id = l.id 
                  WHERE l.sport_id = ? AND p.actual_result IS NULL";
        $stats['pending_predictions'] = (int)dbFetchColumn($query, [$this->id]);
        
        return $stats;
    }
    
    /**
     * Clear cache
     * 
     * @return void
     */
    public function clearCache() {
        $this->cache = [];
    }
    
    /**
     * To array
     * 
     * @return array Sport data
     */
    public function toArray() {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'display_name' => $this->display_name,
            'sport_type' => $this->sport_type,
            'api_endpoint' => $this->api_endpoint,
            'is_active' => $this->is_active,
            'sort_order' => $this->sort_order,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at
        ];
    }
}

// ============================================================
// USAGE EXAMPLE (COMMENTED OUT)
// ============================================================
/*
// Get a sport by ID
$sport = Sport::getById(1);
if ($sport) {
    echo "Sport: " . $sport->display_name . "\n";
    
    // Get leagues
    $leagues = $sport->getLeagues();
    print_r($leagues);
    
    // Get statistics
    $stats = $sport->getStats();
    print_r($stats);
}

// Get all active sports
$sports = Sport::getActiveSports();
foreach ($sports as $s) {
    echo $s['display_name'] . "\n";
}

// Create a new sport
$newSport = new Sport();
$newSport->name = 'NEW';
$newSport->display_name = 'New Sport';
$newSport->sport_type = 'team';
$newSport->sort_order = 10;
$newSport->save();
*/