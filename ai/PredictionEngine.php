<?php
/**
 * ODIN9 - Multi-Sport Analytics Platform
 * AI Prediction Engine
 * Version: 1.0.0
 * 
 * This file contains the core prediction engine that uses weighted
 * scoring models to generate predictions for all sports.
 */

// Load dependencies
require_once __DIR__ . '/Features.php';
require_once __DIR__ . '/Confidence.php';
require_once __DIR__ . '/SummaryGenerator.php';
require_once __DIR__ . '/SportAnalytics.php';

class PredictionEngine {
    
    /**
     * @var array Sport-specific configuration
     */
    private $sportConfig;
    
    /**
     * @var Features Feature extraction instance
     */
    private $features;
    
    /**
     * @var Confidence Confidence scoring instance
     */
    private $confidence;
    
    /**
     * @var SummaryGenerator Summary generation instance
     */
    private $summaryGenerator;
    
    /**
     * @var SportAnalytics Sport analytics instance
     */
    private $sportAnalytics;
    
    /**
     * @var array Weight configuration
     */
    private $weights = [
        'recent_form' => 0.30,
        'head_to_head' => 0.20,
        'home_advantage' => 0.15,
        'player_stats' => 0.20,
        'weather' => 0.05,
        'betting_market' => 0.10
    ];
    
    /**
     * @var array Cache for predictions
     */
    private $cache = [];
    
    /**
     * Constructor
     */
    public function __construct() {
        $this->features = new Features();
        $this->confidence = new Confidence();
        $this->summaryGenerator = new SummaryGenerator();
        $this->sportAnalytics = new SportAnalytics();
        
        // Load weights from config if defined
        if (defined('AI_WEIGHT_RECENT_FORM')) {
            $this->weights['recent_form'] = AI_WEIGHT_RECENT_FORM;
            $this->weights['head_to_head'] = AI_WEIGHT_HEAD_TO_HEAD;
            $this->weights['home_advantage'] = AI_WEIGHT_HOME_ADVANTAGE;
            $this->weights['player_stats'] = AI_WEIGHT_PLAYER_STATS;
            $this->weights['weather'] = AI_WEIGHT_WEATHER;
            $this->weights['betting_market'] = AI_WEIGHT_BETTING_MARKET;
        }
    }
    
    /**
     * Generate prediction for a match
     * 
     * @param int $matchId Match ID
     * @param string $sport Sport key
     * @param array $data Match data including teams, stats, odds
     * @return array Prediction result
     */
    public function generatePrediction($matchId, $sport, $data) {
        // Check cache
        $cacheKey = md5($matchId . '_' . $sport);
        if (isset($this->cache[$cacheKey]) && 
            (time() - $this->cache[$cacheKey]['timestamp'] < 300)) {
            return $this->cache[$cacheKey]['data'];
        }
        
        try {
            // Extract features
            $features = $this->features->extract($sport, $data);
            
            // Calculate scores
            $homeScore = $this->calculateTeamScore($features, 'home', $sport);
            $awayScore = $this->calculateTeamScore($features, 'away', $sport);
            
            // Calculate win probability
            $winProbability = $this->calculateWinProbability($homeScore, $awayScore);
            
            // Get sport-specific analytics
            $analytics = $this->sportAnalytics->analyze($sport, $features);
            
            // Determine predicted winner
            $predictedWinner = $winProbability >= 0.5 ? 'home' : 'away';
            $confidenceLevel = $this->confidence->calculateConfidence(
                $winProbability,
                $features,
                $sport
            );
            
            // Calculate risk level
            $riskLevel = $this->calculateRiskLevel($winProbability, $confidenceLevel);
            
            // Calculate expected value
            $expectedValue = $this->calculateExpectedValue(
                $winProbability,
                $features['odds'] ?? null,
                $predictedWinner
            );
            
            // Generate summary
            $summary = $this->summaryGenerator->generate(
                $sport,
                $features,
                $predictedWinner,
                $winProbability,
                $confidenceLevel
            );
            
            // Build prediction result
            $result = [
                'match_id' => $matchId,
                'sport' => $sport,
                'predicted_winner' => $predictedWinner,
                'win_probability' => round($winProbability * 100, 2),
                'home_score' => $analytics['predicted_score']['home'] ?? 0,
                'away_score' => $analytics['predicted_score']['away'] ?? 0,
                'confidence_score' => $confidenceLevel['score'],
                'confidence_level' => $confidenceLevel['level'],
                'risk_level' => $riskLevel,
                'expected_value' => $expectedValue,
                'ai_model_version' => defined('AI_MODEL_VERSION') ? AI_MODEL_VERSION : 'v1.0.0',
                'prediction_summary' => $summary,
                'key_factors' => $analytics['key_factors'] ?? [],
                'features' => $features,
                'timestamp' => time()
            ];
            
            // Cache result
            $this->cache[$cacheKey] = [
                'data' => $result,
                'timestamp' => time()
            ];
            
            return $result;
            
        } catch (Exception $e) {
            logMessage("Prediction engine error: " . $e->getMessage(), 'error');
            return $this->getFallbackPrediction($matchId, $sport);
        }
    }
    
    /**
     * Calculate team score based on features
     * 
     * @param array $features Extracted features
     * @param string $team Team side (home/away)
     * @param string $sport Sport key
     * @return float Team score (0-100)
     */
    private function calculateTeamScore($features, $team, $sport) {
        $score = 0;
        $totalWeight = 0;
        
        // Get team-specific features
        $teamStats = $features[$team] ?? [];
        $opponentStats = $features[$team === 'home' ? 'away' : 'home'] ?? [];
        
        // 1. Recent form (30%)
        $formWeight = $this->weights['recent_form'];
        $formScore = $this->calculateFormScore($teamStats['form'] ?? '');
        $score += $formScore * $formWeight;
        $totalWeight += $formWeight;
        
        // 2. Head-to-head (20%)
        $h2hWeight = $this->weights['head_to_head'];
        $h2hScore = $this->calculateH2HScore(
            $teamStats['h2h'] ?? [],
            $team === 'home' ? 'home' : 'away'
        );
        $score += $h2hScore * $h2hWeight;
        $totalWeight += $h2hWeight;
        
        // 3. Home advantage (15%)
        $homeWeight = $this->weights['home_advantage'];
        if ($team === 'home') {
            $homeScore = $this->calculateHomeAdvantageScore($teamStats);
            $score += $homeScore * $homeWeight;
        } else {
            $awayScore = $this->calculateAwayAdvantageScore($teamStats);
            $score += $awayScore * $homeWeight;
        }
        $totalWeight += $homeWeight;
        
        // 4. Player statistics (20%)
        $playerWeight = $this->weights['player_stats'];
        $playerScore = $this->calculatePlayerStatsScore($teamStats, $sport);
        $score += $playerScore * $playerWeight;
        $totalWeight += $playerWeight;
        
        // 5. Weather (5%)
        $weatherWeight = $this->weights['weather'];
        $weatherScore = $this->calculateWeatherScore(
            $features['weather'] ?? null,
            $team === 'home' ? 'home' : 'away',
            $sport
        );
        $score += $weatherScore * $weatherWeight;
        $totalWeight += $weatherWeight;
        
        // 6. Betting market (10%)
        $bettingWeight = $this->weights['betting_market'];
        $bettingScore = $this->calculateBettingScore(
            $features['odds'] ?? null,
            $team === 'home' ? 'home' : 'away'
        );
        $score += $bettingScore * $bettingWeight;
        $totalWeight += $bettingWeight;
        
        // Normalize score
        if ($totalWeight > 0) {
            $score = $score / $totalWeight;
        }
        
        // Apply sport-specific adjustments
        $score = $this->applySportAdjustments($score, $sport, $team, $teamStats);
        
        // Ensure score is between 0 and 100
        return max(0, min(100, $score * 100));
    }
    
    /**
     * Calculate form score from recent results
     * 
     * @param string $form Form string (e.g., "W W L W W")
     * @return float Score (0-1)
     */
    private function calculateFormScore($form) {
        if (empty($form)) {
            return 0.5;
        }
        
        $results = preg_split('/\s+/', trim($form));
        $score = 0;
        $weight = 1.0;
        $decay = 0.9;
        $count = 0;
        
        foreach (array_reverse($results) as $result) {
            $result = strtoupper($result);
            if ($result === 'W') {
                $score += $weight;
            } elseif ($result === 'D') {
                $score += $weight * 0.5;
            }
            $weight *= $decay;
            $count++;
        }
        
        if ($count === 0) {
            return 0.5;
        }
        
        $maxPossible = (1 - pow($decay, $count)) / (1 - $decay);
        return $score / $maxPossible;
    }
    
    /**
     * Calculate head-to-head score
     * 
     * @param array $h2h Head-to-head data
     * @param string $side Team side (home/away)
     * @return float Score (0-1)
     */
    private function calculateH2HScore($h2h, $side) {
        if (empty($h2h)) {
            return 0.5;
        }
        
        $wins = isset($h2h[$side]['wins']) ? $h2h[$side]['wins'] : 0;
        $losses = isset($h2h[$side]['losses']) ? $h2h[$side]['losses'] : 0;
        $total = $wins + $losses;
        
        if ($total === 0) {
            return 0.5;
        }
        
        return $wins / $total;
    }
    
    /**
     * Calculate home advantage score
     * 
     * @param array $teamStats Team statistics
     * @return float Score (0-1)
     */
    private function calculateHomeAdvantageScore($teamStats) {
        $homeWins = $teamStats['home_wins'] ?? 0;
        $homeLosses = $teamStats['home_losses'] ?? 0;
        $homeTotal = $homeWins + $homeLosses;
        
        if ($homeTotal === 0) {
            return 0.55; // Default home advantage
        }
        
        return $homeWins / $homeTotal;
    }
    
    /**
     * Calculate away advantage score
     * 
     * @param array $teamStats Team statistics
     * @return float Score (0-1)
     */
    private function calculateAwayAdvantageScore($teamStats) {
        $awayWins = $teamStats['away_wins'] ?? 0;
        $awayLosses = $teamStats['away_losses'] ?? 0;
        $awayTotal = $awayWins + $awayLosses;
        
        if ($awayTotal === 0) {
            return 0.45; // Default away disadvantage
        }
        
        return $awayWins / $awayTotal;
    }
    
    /**
     * Calculate player statistics score
     * 
     * @param array $teamStats Team statistics
     * @param string $sport Sport key
     * @return float Score (0-1)
     */
    private function calculatePlayerStatsScore($teamStats, $sport) {
        $sport = strtolower($sport);
        $score = 0;
        $count = 0;
        
        $keyStats = $this->getKeyPlayerStats($sport);
        
        foreach ($keyStats as $stat => $weight) {
            if (isset($teamStats['player_stats'][$stat])) {
                $value = $teamStats['player_stats'][$stat];
                $normalized = $this->normalizePlayerStat($value, $stat, $sport);
                $score += $normalized * $weight;
                $count += $weight;
            }
        }
        
        if ($count === 0) {
            return 0.5;
        }
        
        return $score / $count;
    }
    
    /**
     * Get key player stats for each sport
     * 
     * @param string $sport Sport key
     * @return array Key stats with weights
     */
    private function getKeyPlayerStats($sport) {
        $stats = [
            'nba' => [
                'points' => 0.35,
                'rebounds' => 0.20,
                'assists' => 0.25,
                'field_goal_pct' => 0.10,
                'steals' => 0.05,
                'blocks' => 0.05
            ],
            'nfl' => [
                'touchdowns' => 0.30,
                'passing_yards' => 0.25,
                'rushing_yards' => 0.20,
                'interceptions' => 0.15,
                'sacks' => 0.10
            ],
            'mlb' => [
                'batting_avg' => 0.25,
                'home_runs' => 0.25,
                'rbi' => 0.20,
                'era' => 0.20,
                'wins' => 0.10
            ],
            'nhl' => [
                'goals' => 0.30,
                'assists' => 0.25,
                'points' => 0.20,
                'plus_minus' => 0.15,
                'save_pct' => 0.10
            ],
            'tennis' => [
                'wins' => 0.30,
                'aces' => 0.20,
                'first_serve_pct' => 0.20,
                'break_points_converted_pct' => 0.30
            ],
            'soccer' => [
                'goals' => 0.30,
                'assists' => 0.20,
                'shots_on_target' => 0.15,
                'pass_accuracy_pct' => 0.15,
                'tackles' => 0.10,
                'saves' => 0.10
            ]
        ];
        
        return isset($stats[$sport]) ? $stats[$sport] : [];
    }
    
    /**
     * Normalize player statistic
     * 
     * @param float $value Stat value
     * @param string $stat Stat name
     * @param string $sport Sport key
     * @return float Normalized value (0-1)
     */
    private function normalizePlayerStat($value, $stat, $sport) {
        // Define max values for each stat
        $maxValues = [
            'nba' => [
                'points' => 30,
                'rebounds' => 13,
                'assists' => 10,
                'field_goal_pct' => 0.55,
                'steals' => 2.5,
                'blocks' => 2.5
            ],
            'nfl' => [
                'touchdowns' => 3,
                'passing_yards' => 350,
                'rushing_yards' => 120,
                'interceptions' => 2,
                'sacks' => 3
            ],
            'mlb' => [
                'batting_avg' => 0.320,
                'home_runs' => 40,
                'rbi' => 100,
                'era' => 2.50,
                'wins' => 18
            ],
            'nhl' => [
                'goals' => 40,
                'assists' => 50,
                'points' => 80,
                'plus_minus' => 20,
                'save_pct' => 0.920
            ],
            'tennis' => [
                'wins' => 60,
                'aces' => 500,
                'first_serve_pct' => 0.70,
                'break_points_converted_pct' => 0.45
            ],
            'soccer' => [
                'goals' => 20,
                'assists' => 15,
                'shots_on_target' => 60,
                'pass_accuracy_pct' => 0.88,
                'tackles' => 80,
                'saves' => 100
            ]
        ];
        
        $max = isset($maxValues[$sport][$stat]) ? $maxValues[$sport][$stat] : 1;
        
        if ($max <= 0) {
            return 0.5;
        }
        
        // Handle percentage stats
        if (strpos($stat, '_pct') !== false || $stat === 'field_goal_pct' || 
            $stat === 'batting_avg' || $stat === 'save_pct') {
            return min(1, $value / $max);
        }
        
        // Handle negative stats (lower is better)
        if ($stat === 'era' || $stat === 'interceptions') {
            return max(0, 1 - ($value / $max));
        }
        
        return min(1, $value / $max);
    }
    
    /**
     * Calculate weather score
     * 
     * @param array|null $weather Weather data
     * @param string $side Team side
     * @param string $sport Sport key
     * @return float Score (0-1)
     */
    private function calculateWeatherScore($weather, $side, $sport) {
        if (empty($weather)) {
            return 0.5;
        }
        
        // For indoor sports (NBA, NHL), weather has minimal impact
        $indoorSports = ['nba', 'nhl', 'tennis'];
        if (in_array($sport, $indoorSports)) {
            return 0.5;
        }
        
        // For outdoor sports, factor in weather conditions
        $score = 0.5;
        
        // Temperature impact
        if (isset($weather['temperature'])) {
            $temp = $weather['temperature'];
            if ($temp < -5 || $temp > 35) {
                $score -= 0.1; // Extreme temperature affects performance
            } elseif ($temp < 0 || $temp > 30) {
                $score -= 0.05;
            }
        }
        
        // Precipitation impact
        if (isset($weather['precipitation'])) {
            $precip = $weather['precipitation'];
            if ($precip > 10) {
                $score -= 0.15;
            } elseif ($precip > 5) {
                $score -= 0.08;
            } elseif ($precip > 0) {
                $score -= 0.03;
            }
        }
        
        // Wind impact (especially for NFL, MLB)
        if (isset($weather['wind_speed'])) {
            $wind = $weather['wind_speed'];
            if ($wind > 30) {
                $score -= 0.15;
            } elseif ($wind > 20) {
                $score -= 0.08;
            } elseif ($wind > 15) {
                $score -= 0.03;
            }
        }
        
        return max(0, min(1, $score));
    }
    
    /**
     * Calculate betting market score
     * 
     * @param array|null $odds Odds data
     * @param string $side Team side
     * @return float Score (0-1)
     */
    private function calculateBettingScore($odds, $side) {
        if (empty($odds)) {
            return 0.5;
        }
        
        $key = $side === 'home' ? 'home_odds' : 'away_odds';
        
        if (!isset($odds[$key]) || $odds[$key] === 0) {
            return 0.5;
        }
        
        // Convert American odds to implied probability
        $oddsValue = $odds[$key];
        if ($oddsValue > 0) {
            $impliedProb = 100 / ($oddsValue + 100);
        } else {
            $impliedProb = abs($oddsValue) / (abs($oddsValue) + 100);
        }
        
        // Betting market tends to be sharp, but not perfect
        // Adjust toward 0.5 to account for market inefficiency
        $adjustment = 0.2;
        return $impliedProb * (1 - $adjustment) + 0.5 * $adjustment;
    }
    
    /**
     * Apply sport-specific adjustments to team score
     * 
     * @param float $score Base score
     * @param string $sport Sport key
     * @param string $team Team side
     * @param array $teamStats Team statistics
     * @return float Adjusted score
     */
    private function applySportAdjustments($score, $sport, $team, $teamStats) {
        $sport = strtolower($sport);
        
        switch ($sport) {
            case 'nba':
                // Adjust for pace of play
                if (isset($teamStats['pace'])) {
                    $pace = $teamStats['pace'];
                    if ($pace > 100) {
                        $score *= 1.05; // Fast pace increases scoring
                    } elseif ($pace < 95) {
                        $score *= 0.95;
                    }
                }
                break;
                
            case 'nfl':
                // Adjust for offensive/defensive ranking
                if (isset($teamStats['off_rank']) && isset($teamStats['def_rank'])) {
                    $offRank = $teamStats['off_rank'];
                    $defRank = $teamStats['def_rank'];
                    // Top 10 offense and defense = strong team
                    if ($offRank <= 10 && $defRank <= 10) {
                        $score *= 1.05;
                    }
                }
                break;
                
            case 'mlb':
                // Adjust for starting pitcher
                if (isset($teamStats['pitcher_era'])) {
                    $era = $teamStats['pitcher_era'];
                    if ($era < 3.00) {
                        $score *= 1.08; // Elite pitching
                    } elseif ($era < 3.50) {
                        $score *= 1.04;
                    } elseif ($era > 4.50) {
                        $score *= 0.95;
                    }
                }
                break;
                
            case 'nhl':
                // Adjust for goaltender
                if (isset($teamStats['goaltender_sv_pct'])) {
                    $svPct = $teamStats['goaltender_sv_pct'];
                    if ($svPct > 0.920) {
                        $score *= 1.08; // Elite goaltending
                    } elseif ($svPct > 0.910) {
                        $score *= 1.04;
                    } elseif ($svPct < 0.890) {
                        $score *= 0.95;
                    }
                }
                break;
                
            case 'soccer':
                // Adjust for possession style
                if (isset($teamStats['possession_avg'])) {
                    $possession = $teamStats['possession_avg'];
                    // High possession teams tend to control games
                    if ($possession > 60) {
                        $score *= 1.03;
                    }
                }
                break;
        }
        
        return max(0, min(1, $score));
    }
    
    /**
     * Calculate win probability from team scores
     * 
     * @param float $homeScore Home team score (0-100)
     * @param float $awayScore Away team score (0-100)
     * @return float Win probability (0-1)
     */
    private function calculateWinProbability($homeScore, $awayScore) {
        // Use logistic function to convert score difference to probability
        $diff = $homeScore - $awayScore;
        $k = 0.05; // Steepness factor
        
        // Probability = 1 / (1 + exp(-k * diff))
        $probability = 1 / (1 + exp(-$k * $diff));
        
        return $probability;
    }
    
    /**
     * Calculate risk level
     * 
     * @param float $winProbability Win probability (0-1)
     * @param array $confidence Confidence data
     * @return string Risk level
     */
    private function calculateRiskLevel($winProbability, $confidence) {
        $score = $confidence['score'] ?? 50;
        
        // Higher confidence = lower risk
        // Close to 50% probability = higher risk
        $probDistance = abs($winProbability - 0.5) * 2; // 0-1, 1 = very decisive
        
        // Combine confidence and probability distance
        $riskScore = (1 - $score / 100) * 0.6 + (1 - $probDistance) * 0.4;
        $riskScore = $riskScore * 100;
        
        if ($riskScore >= 75) return 'extreme';
        if ($riskScore >= 55) return 'high';
        if ($riskScore >= 35) return 'medium';
        return 'low';
    }
    
    /**
     * Calculate expected value
     * 
     * @param float $winProbability Win probability (0-1)
     * @param array|null $odds Odds data
     * @param string $predictedWinner Predicted winner side
     * @return float Expected value percentage
     */
    private function calculateExpectedValue($winProbability, $odds, $predictedWinner) {
        if (empty($odds)) {
            return 0;
        }
        
        $key = $predictedWinner === 'home' ? 'home_odds' : 'away_odds';
        
        if (!isset($odds[$key]) || $odds[$key] === 0) {
            return 0;
        }
        
        // Convert American odds to decimal
        $americanOdds = $odds[$key];
        if ($americanOdds > 0) {
            $decimalOdds = ($americanOdds / 100) + 1;
        } else {
            $decimalOdds = (100 / abs($americanOdds)) + 1;
        }
        
        // Calculate expected value
        $expectedValue = ($winProbability * $decimalOdds) - 1;
        
        return round($expectedValue * 100, 2);
    }
    
    /**
     * Get fallback prediction when engine fails
     * 
     * @param int $matchId Match ID
     * @param string $sport Sport key
     * @return array Fallback prediction
     */
    private function getFallbackPrediction($matchId, $sport) {
        return [
            'match_id' => $matchId,
            'sport' => $sport,
            'predicted_winner' => 'unknown',
            'win_probability' => 50.00,
            'home_score' => 0,
            'away_score' => 0,
            'confidence_score' => 0,
            'confidence_level' => 'low',
            'risk_level' => 'extreme',
            'expected_value' => 0,
            'ai_model_version' => 'v1.0.0',
            'prediction_summary' => 'Unable to generate prediction. Insufficient data.',
            'key_factors' => [],
            'error' => true,
            'timestamp' => time()
        ];
    }
    
    /**
     * Set custom weights
     * 
     * @param array $weights Custom weight configuration
     * @return void
     */
    public function setWeights($weights) {
        foreach ($weights as $key => $value) {
            if (isset($this->weights[$key])) {
                $this->weights[$key] = $value;
            }
        }
    }
    
    /**
     * Get current weights
     * 
     * @return array Current weight configuration
     */
    public function getWeights() {
        return $this->weights;
    }
    
    /**
     * Clear prediction cache
     * 
     * @return void
     */
    public function clearCache() {
        $this->cache = [];
    }
    
    /**
     * Batch generate predictions
     * 
     * @param array $matches Array of match data
     * @param string $sport Sport key
     * @return array Array of predictions
     */
    public function batchGeneratePredictions($matches, $sport) {
        $predictions = [];
        
        foreach ($matches as $match) {
            $prediction = $this->generatePrediction(
                $match['id'],
                $sport,
                $match
            );
            $predictions[] = $prediction;
        }
        
        return $predictions;
    }
}

// ============================================================
// USAGE EXAMPLE (COMMENTED OUT)
// ============================================================
/*
$engine = new PredictionEngine();

// Sample match data
$matchData = [
    'home' => [
        'name' => 'Lakers',
        'form' => 'W W L W W',
        'home_wins' => 12,
        'home_losses' => 3,
        'player_stats' => [
            'points' => 28.5,
            'rebounds' => 10.2,
            'assists' => 8.7
        ]
    ],
    'away' => [
        'name' => 'Celtics',
        'form' => 'W L W W L',
        'away_wins' => 8,
        'away_losses' => 6,
        'player_stats' => [
            'points' => 26.1,
            'rebounds' => 9.8,
            'assists' => 7.2
        ]
    ],
    'odds' => [
        'home_odds' => -150,
        'away_odds' => 130
    ],
    'weather' => [
        'temperature' => 22,
        'precipitation' => 0,
        'wind_speed' => 5
    ]
];

$prediction = $engine->generatePrediction(1, 'nba', $matchData);

print_r($prediction);
*/