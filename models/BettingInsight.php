<?php
/**
 * ODIN9 - Multi-Sport Analytics Platform
 * Betting Insight Model
 * Version: 1.0.0
 * 
 * This file contains the BettingInsight model class for database operations.
 */

class BettingInsight {
    
    /**
     * @var PDO Database connection
     */
    private $db;
    
    /**
     * @var int Insight ID
     */
    public $id;
    
    /**
     * @var int Match ID
     */
    public $match_id;
    
    /**
     * @var int Prediction ID
     */
    public $prediction_id;
    
    /**
     * @var string Insight type (value_bet, parlay, bankroll, trend, alert, system)
     */
    public $insight_type;
    
    /**
     * @var string Recommendation text
     */
    public $recommendation;
    
    /**
     * @var float Expected ROI percentage
     */
    public $expected_roi;
    
    /**
     * @var float Risk score (0-100)
     */
    public $risk_score;
    
    /**
     * @var float Confidence score (0-100)
     */
    public $confidence_score;
    
    /**
     * @var string Recommended sportsbook
     */
    public $sportsbook;
    
    /**
     * @var float Recommended stake percentage
     */
    public $stake_percentage;
    
    /**
     * @var string Expiry date/time
     */
    public $expiry_date;
    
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
     * @var GameMatch|null GameMatch object
     */
    private $match;
    
    /**
     * @var Prediction|null Prediction object
     */
    private $prediction;
    
    /**
     * Constructor
     * 
     * @param int|null $id Insight ID to load
     */
    public function __construct($id = null) {
        $this->db = db();
        
        if ($id !== null) {
            $this->load($id);
        }
    }
    
    /**
     * Load insight by ID
     * 
     * @param int $id Insight ID
     * @return bool Success
     */
    public function load($id) {
        $query = "SELECT * FROM betting_insights WHERE id = ?";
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
        $this->prediction_id = $data['prediction_id'] ?? null;
        $this->insight_type = $data['insight_type'] ?? 'value_bet';
        $this->recommendation = $data['recommendation'] ?? null;
        $this->expected_roi = $data['expected_roi'] ?? 0;
        $this->risk_score = $data['risk_score'] ?? 0;
        $this->confidence_score = $data['confidence_score'] ?? 0;
        $this->sportsbook = $data['sportsbook'] ?? null;
        $this->stake_percentage = $data['stake_percentage'] ?? 0;
        $this->expiry_date = $data['expiry_date'] ?? null;
        $this->is_active = isset($data['is_active']) ? (bool)$data['is_active'] : true;
        $this->created_at = $data['created_at'] ?? null;
        $this->updated_at = $data['updated_at'] ?? null;
        
        // Clear cache
        $this->match = null;
        $this->prediction = null;
    }
    
    /**
     * Save insight to database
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
     * Insert new insight
     * 
     * @return bool Success
     */
    private function insert() {
        $query = "INSERT INTO betting_insights (match_id, prediction_id, insight_type, 
                  recommendation, expected_roi, risk_score, confidence_score, 
                  sportsbook, stake_percentage, expiry_date, is_active) 
                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $params = [
            $this->match_id,
            $this->prediction_id,
            $this->insight_type,
            $this->recommendation,
            $this->expected_roi,
            $this->risk_score,
            $this->confidence_score,
            $this->sportsbook,
            $this->stake_percentage,
            $this->expiry_date,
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
     * Update existing insight
     * 
     * @return bool Success
     */
    private function update() {
        $query = "UPDATE betting_insights SET 
                  match_id = ?, 
                  prediction_id = ?, 
                  insight_type = ?, 
                  recommendation = ?, 
                  expected_roi = ?, 
                  risk_score = ?, 
                  confidence_score = ?, 
                  sportsbook = ?, 
                  stake_percentage = ?, 
                  expiry_date = ?, 
                  is_active = ? 
                  WHERE id = ?";
        
        $params = [
            $this->match_id,
            $this->prediction_id,
            $this->insight_type,
            $this->recommendation,
            $this->expected_roi,
            $this->risk_score,
            $this->confidence_score,
            $this->sportsbook,
            $this->stake_percentage,
            $this->expiry_date,
            $this->is_active ? 1 : 0,
            $this->id
        ];
        
        return dbExecute($query, $params) !== false;
    }
    
    /**
     * Delete insight
     * 
     * @return bool Success
     */
    public function delete() {
        if (!$this->id) {
            return false;
        }
        
        $query = "DELETE FROM betting_insights WHERE id = ?";
        return dbExecute($query, [$this->id]) !== false;
    }
    
    /**
     * Get match for this insight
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
     * Get prediction for this insight
     * 
     * @return Prediction|null Prediction object
     */
    public function getPrediction() {
        if ($this->prediction === null && $this->prediction_id) {
            $this->prediction = Prediction::getById($this->prediction_id);
        }
        return $this->prediction;
    }
    
    /**
     * Get risk level label
     * 
     * @return string Risk level
     */
    public function getRiskLevel() {
        if ($this->risk_score >= 75) return 'extreme';
        if ($this->risk_score >= 55) return 'high';
        if ($this->risk_score >= 35) return 'medium';
        return 'low';
    }
    
    /**
     * Get confidence level label
     * 
     * @return string Confidence level
     */
    public function getConfidenceLevel() {
        if ($this->confidence_score >= 80) return 'very_high';
        if ($this->confidence_score >= 65) return 'high';
        if ($this->confidence_score >= 45) return 'medium';
        return 'low';
    }
    
    /**
     * Check if insight is expired
     * 
     * @return bool
     */
    public function isExpired() {
        if (!$this->expiry_date) {
            return false;
        }
        return strtotime($this->expiry_date) < time();
    }
    
    /**
     * Get insights by match
     * 
     * @param int $matchId Match ID
     * @param bool $activeOnly Only active insights
     * @return array Insights
     */
    public static function getByMatch($matchId, $activeOnly = true) {
        $query = "SELECT * FROM betting_insights WHERE match_id = ?";
        $params = [$matchId];
        
        if ($activeOnly) {
            $query .= " AND is_active = 1";
        }
        
        $query .= " ORDER BY expected_roi DESC";
        
        return dbFetchAll($query, $params);
    }
    
    /**
     * Get value bets
     * 
     * @param int|null $sportId Optional sport filter
     * @param bool $activeOnly Only active insights
     * @param int $minRoi Minimum ROI percentage
     * @return array Value bets
     */
    public static function getValueBets($sportId = null, $activeOnly = true, $minRoi = 3.0) {
        $query = "SELECT bi.* FROM betting_insights bi 
                  INNER JOIN matches m ON bi.match_id = m.id 
                  INNER JOIN leagues l ON m.league_id = l.id 
                  WHERE bi.insight_type = 'value_bet' 
                  AND bi.expected_roi >= ? 
                  AND bi.is_active = ?";
        $params = [$minRoi, $activeOnly ? 1 : 0];
        
        if ($sportId) {
            $query .= " AND l.sport_id = ?";
            $params[] = $sportId;
        }
        
        $query .= " AND (bi.expiry_date IS NULL OR bi.expiry_date > NOW())";
        $query .= " ORDER BY bi.expected_roi DESC";
        
        return dbFetchAll($query, $params);
    }
    
    /**
     * Get parlays
     * 
     * @param bool $activeOnly Only active insights
     * @return array Parlays
     */
    public static function getParlays($activeOnly = true) {
        $query = "SELECT * FROM betting_insights 
                  WHERE insight_type = 'parlay' 
                  AND is_active = ?";
        $params = [$activeOnly ? 1 : 0];
        
        $query .= " AND (expiry_date IS NULL OR expiry_date > NOW())";
        $query .= " ORDER BY expected_roi DESC";
        
        return dbFetchAll($query, $params);
    }
    
    /**
     * Get bankroll management insights
     * 
     * @param bool $activeOnly Only active insights
     * @return array Bankroll insights
     */
    public static function getBankrollInsights($activeOnly = true) {
        $query = "SELECT * FROM betting_insights 
                  WHERE insight_type = 'bankroll' 
                  AND is_active = ?";
        $params = [$activeOnly ? 1 : 0];
        
        $query .= " AND (expiry_date IS NULL OR expiry_date > NOW())";
        $query .= " ORDER BY created_at DESC";
        
        return dbFetchAll($query, $params);
    }
    
    /**
     * Get system alerts
     * 
     * @param bool $activeOnly Only active insights
     * @return array System alerts
     */
    public static function getSystemAlerts($activeOnly = true) {
        $query = "SELECT * FROM betting_insights 
                  WHERE insight_type = 'alert' OR insight_type = 'system' 
                  AND is_active = ?";
        $params = [$activeOnly ? 1 : 0];
        
        $query .= " AND (expiry_date IS NULL OR expiry_date > NOW())";
        $query .= " ORDER BY created_at DESC";
        
        return dbFetchAll($query, $params);
    }
    
    /**
     * Get insights by type
     * 
     * @param string $type Insight type
     * @param bool $activeOnly Only active insights
     * @return array Insights
     */
    public static function getByType($type, $activeOnly = true) {
        $query = "SELECT * FROM betting_insights 
                  WHERE insight_type = ? 
                  AND is_active = ?";
        $params = [$type, $activeOnly ? 1 : 0];
        
        $query .= " AND (expiry_date IS NULL OR expiry_date > NOW())";
        $query .= " ORDER BY expected_roi DESC";
        
        return dbFetchAll($query, $params);
    }
    
    /**
     * Get insight statistics
     * 
     * @param int|null $sportId Optional sport filter
     * @return array Statistics
     */
    public static function getStats($sportId = null) {
        $query = "SELECT 
                    COUNT(*) as total,
                    SUM(CASE WHEN insight_type = 'value_bet' THEN 1 ELSE 0 END) as value_bets,
                    SUM(CASE WHEN insight_type = 'parlay' THEN 1 ELSE 0 END) as parlays,
                    SUM(CASE WHEN insight_type = 'bankroll' THEN 1 ELSE 0 END) as bankroll,
                    AVG(expected_roi) as avg_roi,
                    AVG(confidence_score) as avg_confidence,
                    AVG(risk_score) as avg_risk
                  FROM betting_insights
                  WHERE is_active = 1";
        $params = [];
        
        if ($sportId) {
            $query .= " AND match_id IN (SELECT id FROM matches WHERE league_id IN (SELECT id FROM leagues WHERE sport_id = ?))";
            $params[] = $sportId;
        }
        
        $result = dbFetchOne($query, $params);
        
        if (!$result) {
            return [
                'total' => 0,
                'value_bets' => 0,
                'parlays' => 0,
                'bankroll' => 0,
                'avg_roi' => 0,
                'avg_confidence' => 0,
                'avg_risk' => 0
            ];
        }
        
        return $result;
    }
    
    /**
     * Get insight by ID
     * 
     * @param int $id Insight ID
     * @return BettingInsight|null Insight object or null
     */
    public static function getById($id) {
        $insight = new self();
        if ($insight->load($id)) {
            return $insight;
        }
        return null;
    }
    
    /**
     * Check if insight exists
     * 
     * @param int $id Insight ID
     * @return bool
     */
    public static function exists($id) {
        $query = "SELECT COUNT(*) FROM betting_insights WHERE id = ?";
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
        $this->prediction = null;
    }
    
    /**
     * To array
     * 
     * @return array Insight data
     */
    public function toArray() {
        return [
            'id' => $this->id,
            'match_id' => $this->match_id,
            'prediction_id' => $this->prediction_id,
            'insight_type' => $this->insight_type,
            'recommendation' => $this->recommendation,
            'expected_roi' => $this->expected_roi,
            'risk_score' => $this->risk_score,
            'risk_level' => $this->getRiskLevel(),
            'confidence_score' => $this->confidence_score,
            'confidence_level' => $this->getConfidenceLevel(),
            'sportsbook' => $this->sportsbook,
            'stake_percentage' => $this->stake_percentage,
            'expiry_date' => $this->expiry_date,
            'is_active' => $this->is_active,
            'is_expired' => $this->isExpired(),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at
        ];
    }
}

// ============================================================
// USAGE EXAMPLE (COMMENTED OUT)
// ============================================================
/*
// Get value bets
$valueBets = BettingInsight::getValueBets(null, true, 5.0);
foreach ($valueBets as $bet) {
    echo "Value Bet: " . $bet['recommendation'] . "\n";
    echo "ROI: " . $bet['expected_roi'] . "%\n";
}

// Get insights by match
$insights = BettingInsight::getByMatch(1);
foreach ($insights as $insight) {
    echo $insight['insight_type'] . ": " . $insight['recommendation'] . "\n";
}

// Get insight statistics
$stats = BettingInsight::getStats(1);
print_r($stats);
*/