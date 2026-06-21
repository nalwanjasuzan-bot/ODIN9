<?php
/**
 * ODIN9 - Multi-Sport Analytics Platform
 * Prediction Model
 * Version: 1.0.0
 * 
 * This file contains the Prediction model class for database operations.
 */

class Prediction {
    
    /**
     * @var PDO Database connection
     */
    private $db;
    
    /**
     * @var int Prediction ID
     */
    public $id;
    
    /**
     * @var int Match ID
     */
    public $match_id;
    
    /**
     * @var int Sport ID
     */
    public $sport_id;
    
    /**
     * @var int Predicted winner team ID
     */
    public $predicted_winner_id;
    
    /**
     * @var float Win probability (0-100)
     */
    public $win_probability;
    
    /**
     * @var int Predicted home score
     */
    public $predicted_score_home;
    
    /**
     * @var int Predicted away score
     */
    public $predicted_score_away;
    
    /**
     * @var float Confidence score (0-100)
     */
    public $confidence_score;
    
    /**
     * @var string Confidence level (low, medium, high, very_high)
     */
    public $confidence_level;
    
    /**
     * @var string Risk level (low, medium, high, extreme)
     */
    public $risk_level;
    
    /**
     * @var float Expected value percentage
     */
    public $expected_value;
    
    /**
     * @var string AI model version
     */
    public $ai_model_version;
    
    /**
     * @var string Prediction summary text
     */
    public $prediction_summary;
    
    /**
     * @var array Key factors (JSON)
     */
    public $key_factors;
    
    /**
     * @var bool|null Actual result (true=correct, false=incorrect)
     */
    public $actual_result;
    
    /**
     * @var int Actual home score
     */
    public $actual_score_home;
    
    /**
     * @var int Actual away score
     */
    public $actual_score_away;
    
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
     * @var GameMatch|null GameMatch object
     */
    private $match;
    
    /**
     * @var Team|null Predicted winner team
     */
    private $winnerTeam;
    
    /**
     * Constructor
     * 
     * @param int|null $id Prediction ID to load
     */
    public function __construct($id = null) {
        $this->db = db();
        
        if ($id !== null) {
            $this->load($id);
        }
    }
    
    /**
     * Load prediction by ID
     * 
     * @param int $id Prediction ID
     * @return bool Success
     */
    public function load($id) {
        $query = "SELECT * FROM predictions WHERE id = ?";
        $result = dbFetchOne($query, [$id]);
        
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
        $this->match_id = $data['match_id'] ?? null;
        $this->sport_id = $data['sport_id'] ?? null;
        $this->predicted_winner_id = $data['predicted_winner_id'] ?? null;
        $this->win_probability = $data['win_probability'] ?? 0;
        $this->predicted_score_home = $data['predicted_score_home'] ?? 0;
        $this->predicted_score_away = $data['predicted_score_away'] ?? 0;
        $this->confidence_score = $data['confidence_score'] ?? 0;
        $this->confidence_level = $data['confidence_level'] ?? 'medium';
        $this->risk_level = $data['risk_level'] ?? 'medium';
        $this->expected_value = $data['expected_value'] ?? 0;
        $this->ai_model_version = $data['ai_model_version'] ?? null;
        $this->prediction_summary = $data['prediction_summary'] ?? null;
        $this->key_factors = $data['key_factors'] ?? null;
        $this->actual_result = isset($data['actual_result']) ? (bool)$data['actual_result'] : null;
        $this->actual_score_home = $data['actual_score_home'] ?? null;
        $this->actual_score_away = $data['actual_score_away'] ?? null;
        $this->created_at = $data['created_at'] ?? null;
        $this->updated_at = $data['updated_at'] ?? null;
        
        // Clear cache
        $this->match = null;
        $this->winnerTeam = null;
    }
    
    /**
     * Save prediction to database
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
     * Insert new prediction
     * 
     * @return bool Success
     */
    private function insert() {
        $query = "INSERT INTO predictions (match_id, sport_id, predicted_winner_id, 
                  win_probability, predicted_score_home, predicted_score_away, 
                  confidence_score, confidence_level, risk_level, expected_value, 
                  ai_model_version, prediction_summary, key_factors) 
                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $params = [
            $this->match_id,
            $this->sport_id,
            $this->predicted_winner_id,
            $this->win_probability,
            $this->predicted_score_home,
            $this->predicted_score_away,
            $this->confidence_score,
            $this->confidence_level,
            $this->risk_level,
            $this->expected_value,
            $this->ai_model_version,
            $this->prediction_summary,
            is_array($this->key_factors) ? json_encode($this->key_factors) : $this->key_factors
        ];
        
        $result = dbExecute($query, $params);
        
        if ($result) {
            $this->id = dbLastInsertId();
            return true;
        }
        
        return false;
    }
    
    /**
     * Update existing prediction
     * 
     * @return bool Success
     */
    private function update() {
        $query = "UPDATE predictions SET 
                  match_id = ?, 
                  sport_id = ?, 
                  predicted_winner_id = ?, 
                  win_probability = ?, 
                  predicted_score_home = ?, 
                  predicted_score_away = ?, 
                  confidence_score = ?, 
                  confidence_level = ?, 
                  risk_level = ?, 
                  expected_value = ?, 
                  ai_model_version = ?, 
                  prediction_summary = ?, 
                  key_factors = ?, 
                  actual_result = ?, 
                  actual_score_home = ?, 
                  actual_score_away = ? 
                  WHERE id = ?";
        
        $params = [
            $this->match_id,
            $this->sport_id,
            $this->predicted_winner_id,
            $this->win_probability,
            $this->predicted_score_home,
            $this->predicted_score_away,
            $this->confidence_score,
            $this->confidence_level,
            $this->risk_level,
            $this->expected_value,
            $this->ai_model_version,
            $this->prediction_summary,
            is_array($this->key_factors) ? json_encode($this->key_factors) : $this->key_factors,
            $this->actual_result !== null ? ($this->actual_result ? 1 : 0) : null,
            $this->actual_score_home,
            $this->actual_score_away,
            $this->id
        ];
        
        return dbExecute($query, $params) !== false;
    }
    
    /**
     * Delete prediction
     * 
     * @return bool Success
     */
    public function delete() {
        if (!$this->id) {
            return false;
        }
        
        $query = "DELETE FROM predictions WHERE id = ?";
        return dbExecute($query, [$this->id]) !== false;
    }
    
    /**
     * Get match for this prediction
     * 
     * @return GameMatch|null GameMatch object
     */
    public function getMatch() {
        if ($this->match === null && $this->match_id) {
            $this->match = GameMatch::getById($this->match_id);
        }
        return $this->match;
    }
    
    /**
     * Get predicted winner team
     * 
     * @return Team|null Team object
     */
    public function getWinnerTeam() {
        if ($this->winnerTeam === null && $this->predicted_winner_id) {
            $this->winnerTeam = Team::getById($this->predicted_winner_id);
        }
        return $this->winnerTeam;
    }
    
    /**
     * Get key factors as array
     * 
     * @return array Key factors
     */
    public function getKeyFactors() {
        if (is_array($this->key_factors)) {
            return $this->key_factors;
        }
        
        if ($this->key_factors) {
            return json_decode($this->key_factors, true) ?: [];
        }
        
        return [];
    }
    
    /**
     * Mark prediction result
     * 
     * @param bool $correct Was the prediction correct?
     * @param int $homeScore Actual home score
     * @param int $awayScore Actual away score
     * @return bool Success
     */
    public function markResult($correct, $homeScore, $awayScore) {
        $this->actual_result = $correct;
        $this->actual_score_home = $homeScore;
        $this->actual_score_away = $awayScore;
        
        return $this->update();
    }
    
    /**
     * Check if prediction is correct
     * 
     * @return bool|null True if correct, false if incorrect, null if not determined
     */
    public function isCorrect() {
        return $this->actual_result;
    }
    
    /**
     * Get predictions by match
     * 
     * @param int $matchId Match ID
     * @return array Predictions
     */
    public static function getByMatch($matchId) {
        $query = "SELECT * FROM predictions WHERE match_id = ? ORDER BY created_at DESC";
        return dbFetchAll($query, [$matchId]);
    }
    
    /**
     * Get latest prediction for match
     * 
     * @param int $matchId Match ID
     * @return Prediction|null Prediction object
     */
    public static function getLatestByMatch($matchId) {
        $query = "SELECT * FROM predictions WHERE match_id = ? ORDER BY created_at DESC LIMIT 1";
        $result = dbFetchOne($query, [$matchId]);
        
        if ($result) {
            $prediction = new self();
            $prediction->hydrate($result);
            return $prediction;
        }
        
        return null;
    }
    
    /**
     * Get predictions by sport
     * 
     * @param int $sportId Sport ID
     * @param array $filters Additional filters
     * @return array Predictions
     */
    public static function getBySport($sportId, $filters = []) {
        $query = "SELECT p.* FROM predictions p 
                  WHERE p.sport_id = ?";
        $params = [$sportId];
        
        if (isset($filters['confidence_level'])) {
            $query .= " AND p.confidence_level = ?";
            $params[] = $filters['confidence_level'];
        }
        
        if (isset($filters['actual_result'])) {
            $query .= " AND p.actual_result = ?";
            $params[] = $filters['actual_result'] ? 1 : 0;
        }
        
        if (isset($filters['date_from'])) {
            $query .= " AND p.created_at >= ?";
            $params[] = $filters['date_from'];
        }
        
        if (isset($filters['date_to'])) {
            $query .= " AND p.created_at <= ?";
            $params[] = $filters['date_to'];
        }
        
        $query .= " ORDER BY p.created_at DESC";
        
        if (isset($filters['limit'])) {
            $query .= " LIMIT ?";
            $params[] = $filters['limit'];
        }
        
        return dbFetchAll($query, $params);
    }
    
    /**
     * Get pending predictions (not yet verified)
     * 
     * @param int|null $sportId Optional sport filter
     * @return array Pending predictions
     */
    public static function getPending($sportId = null) {
        $query = "SELECT p.* FROM predictions p 
                  INNER JOIN matches m ON p.match_id = m.id 
                  WHERE p.actual_result IS NULL AND m.status = 'completed'";
        $params = [];
        
        if ($sportId) {
            $query .= " AND p.sport_id = ?";
            $params[] = $sportId;
        }
        
        $query .= " ORDER BY m.match_date DESC";
        
        return dbFetchAll($query, $params);
    }
    
    /**
     * Get prediction accuracy statistics
     * 
     * @param int $sportId Sport ID
     * @param string|null $dateFrom Start date
     * @param string|null $dateTo End date
     * @return array Accuracy statistics
     */
    public static function getAccuracyStats($sportId, $dateFrom = null, $dateTo = null) {
        $query = "SELECT 
                    COUNT(*) as total,
                    SUM(CASE WHEN actual_result = 1 THEN 1 ELSE 0 END) as correct,
                    SUM(CASE WHEN actual_result = 0 THEN 1 ELSE 0 END) as incorrect,
                    AVG(confidence_score) as avg_confidence,
                    AVG(win_probability) as avg_probability
                  FROM predictions p
                  WHERE sport_id = ? AND actual_result IS NOT NULL";
        $params = [$sportId];
        
        if ($dateFrom) {
            $query .= " AND p.created_at >= ?";
            $params[] = $dateFrom;
        }
        
        if ($dateTo) {
            $query .= " AND p.created_at <= ?";
            $params[] = $dateTo;
        }
        
        $result = dbFetchOne($query, $params);
        
        if ($result) {
            $result['accuracy'] = $result['total'] > 0 ? 
                round(($result['correct'] / $result['total']) * 100, 2) : 0;
        }
        
        return $result ?: [
            'total' => 0,
            'correct' => 0,
            'incorrect' => 0,
            'accuracy' => 0,
            'avg_confidence' => 0,
            'avg_probability' => 0
        ];
    }
    
    /**
     * Get prediction by ID
     * 
     * @param int $id Prediction ID
     * @return Prediction|null Prediction object or null
     */
    public static function getById($id) {
        $prediction = new self();
        if ($prediction->load($id)) {
            return $prediction;
        }
        return null;
    }
    
    /**
     * Check if prediction exists
     * 
     * @param int $id Prediction ID
     * @return bool
     */
    public static function exists($id) {
        $query = "SELECT COUNT(*) FROM predictions WHERE id = ?";
        return dbFetchColumn($query, [$id]) > 0;
    }
    
    /**
     * Clear cache
     * 
     * @return void
     */
    public function clearCache() {
        $this->cache = [];
        $this->match = null;
        $this->winnerTeam = null;
    }
    
    /**
     * To array
     * 
     * @return array Prediction data
     */
    public function toArray() {
        return [
            'id' => $this->id,
            'match_id' => $this->match_id,
            'sport_id' => $this->sport_id,
            'predicted_winner_id' => $this->predicted_winner_id,
            'win_probability' => $this->win_probability,
            'predicted_score_home' => $this->predicted_score_home,
            'predicted_score_away' => $this->predicted_score_away,
            'confidence_score' => $this->confidence_score,
            'confidence_level' => $this->confidence_level,
            'risk_level' => $this->risk_level,
            'expected_value' => $this->expected_value,
            'ai_model_version' => $this->ai_model_version,
            'prediction_summary' => $this->prediction_summary,
            'key_factors' => $this->getKeyFactors(),
            'actual_result' => $this->actual_result,
            'actual_score_home' => $this->actual_score_home,
            'actual_score_away' => $this->actual_score_away,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at
        ];
    }
}

// ============================================================
// USAGE EXAMPLE (COMMENTED OUT)
// ============================================================
/*
// Get a prediction by ID
$prediction = Prediction::getById(1);
if ($prediction) {
    echo "Prediction ID: " . $prediction->id . "\n";
    echo "Confidence: " . $prediction->confidence_level . " (" . $prediction->confidence_score . "%)\n";
    echo "Summary: " . $prediction->prediction_summary . "\n";
    
    // Get match
    $match = $prediction->getMatch();
    if ($match) {
        echo "Match: " . $match->getHomeTeam()->name . " vs " . $match->getAwayTeam()->name . "\n";
    }
}

// Get pending predictions
$pending = Prediction::getPending();
foreach ($pending as $p) {
    echo "Pending: " . $p['id'] . "\n";
}

// Get accuracy stats
$stats = Prediction::getAccuracyStats(1);
echo "Accuracy: " . $stats['accuracy'] . "%\n";
*/