<?php
/**
 * ODIN9 - Multi-Sport Analytics Platform
 * Confidence & Risk Scoring Engine
 * Version: 1.0.0
 * 
 * This file calculates confidence scores and risk levels
 * for predictions across all sports.
 */

class Confidence {
    
    /**
     * @var array Confidence thresholds
     */
    private $thresholds = [
        'very_high' => 80,
        'high' => 65,
        'medium' => 45,
        'low' => 0
    ];
    
    /**
     * @var array Risk thresholds
     */
    private $riskThresholds = [
        'extreme' => 75,
        'high' => 55,
        'medium' => 35,
        'low' => 0
    ];
    
    /**
     * @var array Sport-specific confidence factors
     */
    private $sportFactors = [];
    
    /**
     * Constructor
     */
    public function __construct() {
        $this->initializeSportFactors();
    }
    
    /**
     * Initialize sport-specific confidence factors
     */
    private function initializeSportFactors() {
        $this->sportFactors = [
            'nba' => [
                'sample_size' => 82, // Games per season
                'variance' => 0.15,
                'factor_weights' => [
                    'data_quality' => 0.20,
                    'prediction_strength' => 0.25,
                    'model_confidence' => 0.20,
                    'market_alignment' => 0.15,
                    'historical_accuracy' => 0.20
                ]
            ],
            'nfl' => [
                'sample_size' => 17,
                'variance' => 0.20,
                'factor_weights' => [
                    'data_quality' => 0.25,
                    'prediction_strength' => 0.25,
                    'model_confidence' => 0.20,
                    'market_alignment' => 0.15,
                    'historical_accuracy' => 0.15
                ]
            ],
            'mlb' => [
                'sample_size' => 162,
                'variance' => 0.12,
                'factor_weights' => [
                    'data_quality' => 0.20,
                    'prediction_strength' => 0.20,
                    'model_confidence' => 0.25,
                    'market_alignment' => 0.15,
                    'historical_accuracy' => 0.20
                ]
            ],
            'nhl' => [
                'sample_size' => 82,
                'variance' => 0.14,
                'factor_weights' => [
                    'data_quality' => 0.20,
                    'prediction_strength' => 0.25,
                    'model_confidence' => 0.20,
                    'market_alignment' => 0.15,
                    'historical_accuracy' => 0.20
                ]
            ],
            'tennis' => [
                'sample_size' => 50,
                'variance' => 0.18,
                'factor_weights' => [
                    'data_quality' => 0.25,
                    'prediction_strength' => 0.25,
                    'model_confidence' => 0.20,
                    'market_alignment' => 0.15,
                    'historical_accuracy' => 0.15
                ]
            ],
            'soccer' => [
                'sample_size' => 38,
                'variance' => 0.16,
                'factor_weights' => [
                    'data_quality' => 0.25,
                    'prediction_strength' => 0.25,
                    'model_confidence' => 0.20,
                    'market_alignment' => 0.15,
                    'historical_accuracy' => 0.15
                ]
            ]
        ];
    }
    
    /**
     * Calculate confidence for a prediction
     * 
     * @param float $winProbability Win probability (0-1)
     * @param array $features Extracted features
     * @param string $sport Sport key
     * @return array Confidence data
     */
    public function calculateConfidence($winProbability, $features, $sport) {
        $sport = strtolower($sport);
        
        // Calculate individual confidence factors
        $dataQuality = $this->calculateDataQuality($features, $sport);
        $predictionStrength = $this->calculatePredictionStrength($winProbability);
        $modelConfidence = $this->calculateModelConfidence($features, $sport);
        $marketAlignment = $this->calculateMarketAlignment($features, $sport);
        $historicalAccuracy = $this->getHistoricalAccuracy($sport);
        
        // Get sport-specific weights
        $weights = isset($this->sportFactors[$sport]['factor_weights']) 
            ? $this->sportFactors[$sport]['factor_weights']
            : $this->sportFactors['nba']['factor_weights'];
        
        // Calculate weighted confidence score
        $score = 0;
        $totalWeight = 0;
        
        $factors = [
            'data_quality' => $dataQuality,
            'prediction_strength' => $predictionStrength,
            'model_confidence' => $modelConfidence,
            'market_alignment' => $marketAlignment,
            'historical_accuracy' => $historicalAccuracy
        ];
        
        foreach ($weights as $factor => $weight) {
            if (isset($factors[$factor])) {
                $score += $factors[$factor] * $weight;
                $totalWeight += $weight;
            }
        }
        
        if ($totalWeight > 0) {
            $score = $score / $totalWeight;
        } else {
            $score = 0.5;
        }
        
        // Apply sport-specific variance
        $variance = isset($this->sportFactors[$sport]['variance']) 
            ? $this->sportFactors[$sport]['variance']
            : 0.15;
        
        // Adjust for sport variance
        $score = $score * (1 - $variance) + 0.5 * $variance;
        
        // Convert to percentage
        $score = $score * 100;
        
        // Determine confidence level
        $level = $this->getConfidenceLevel($score);
        
        return [
            'score' => round($score, 2),
            'level' => $level,
            'factors' => [
                'data_quality' => round($dataQuality * 100, 2),
                'prediction_strength' => round($predictionStrength * 100, 2),
                'model_confidence' => round($modelConfidence * 100, 2),
                'market_alignment' => round($marketAlignment * 100, 2),
                'historical_accuracy' => round($historicalAccuracy * 100, 2)
            ],
            'raw_factors' => $factors
        ];
    }
    
    /**
     * Calculate data quality score
     * 
     * @param array $features Extracted features
     * @param string $sport Sport key
     * @return float Data quality score (0-1)
     */
    private function calculateDataQuality($features, $sport) {
        $score = 0;
        $totalChecks = 0;
        
        // Check team data completeness
        foreach (['home', 'away'] as $side) {
            if (isset($features[$side])) {
                $teamData = $features[$side];
                
                // Check if team has form data
                if (!empty($teamData['form'])) {
                    $score += 0.15;
                }
                $totalChecks += 0.15;
                
                // Check if team has stats
                if (isset($teamData['avg_points']) || isset($teamData['avg_goals'])) {
                    $score += 0.20;
                }
                $totalChecks += 0.20;
                
                // Check if team has player stats
                if (!empty($teamData['player_stats'])) {
                    $score += 0.15;
                }
                $totalChecks += 0.15;
            }
        }
        
        // Check head-to-head data
        if (isset($features['h2h']) && $features['h2h']['total_matches'] > 0) {
            $score += 0.15;
        }
        $totalChecks += 0.15;
        
        // Check odds data
        if (isset($features['odds']) && !empty($features['odds'])) {
            $score += 0.15;
        }
        $totalChecks += 0.15;
        
        // Check player data
        if (isset($features['players']) && !empty($features['players'])) {
            $score += 0.20;
        }
        $totalChecks += 0.20;
        
        // Normalize score
        if ($totalChecks > 0) {
            $score = $score / $totalChecks;
        } else {
            $score = 0.3; // Minimum baseline
        }
        
        return min(1, max(0.1, $score));
    }
    
    /**
     * Calculate prediction strength score
     * 
     * @param float $winProbability Win probability (0-1)
     * @return float Prediction strength (0-1)
     */
    private function calculatePredictionStrength($winProbability) {
        // The further from 0.5, the stronger the prediction
        $strength = abs($winProbability - 0.5) * 2; // 0-1
        
        // Apply non-linear scaling for better differentiation
        $strength = pow($strength, 1.5);
        
        // Minimum strength for close predictions
        if ($strength < 0.1) {
            $strength = 0.1;
        }
        
        return min(1, $strength);
    }
    
    /**
     * Calculate model confidence score
     * 
     * @param array $features Extracted features
     * @param string $sport Sport key
     * @return float Model confidence (0-1)
     */
    private function calculateModelConfidence($features, $sport) {
        $score = 0.5; // Base confidence
        
        // Check if we have recent form data
        if (isset($features['home']['form']) && isset($features['away']['form'])) {
            $score += 0.15;
        }
        
        // Check if we have player statistics
        if (isset($features['home']['player_stats']) && 
            isset($features['away']['player_stats']) &&
            !empty($features['home']['player_stats']) &&
            !empty($features['away']['player_stats'])) {
            $score += 0.15;
        }
        
        // Check if we have head-to-head data with sufficient matches
        if (isset($features['h2h']) && $features['h2h']['total_matches'] >= 5) {
            $score += 0.10;
        } elseif (isset($features['h2h']) && $features['h2h']['total_matches'] >= 3) {
            $score += 0.05;
        }
        
        // Check if we have weather data (outdoor sports)
        $outdoorSports = ['nfl', 'mlb', 'soccer'];
        if (in_array($sport, $outdoorSports) && isset($features['weather'])) {
            $score += 0.05;
        }
        
        // Check if odds data is available and consistent
        if (isset($features['odds']) && !empty($features['odds'])) {
            $score += 0.05;
        }
        
        return min(1, $score);
    }
    
    /**
     * Calculate market alignment score
     * 
     * @param array $features Extracted features
     * @param string $sport Sport key
     * @return float Market alignment (0-1)
     */
    private function calculateMarketAlignment($features, $sport) {
        if (!isset($features['odds']) || empty($features['odds'])) {
            return 0.5; // Neutral if no odds data
        }
        
        $odds = $features['odds'];
        
        // Check if we have both home and away odds
        if (!isset($odds['home_odds']) || !isset($odds['away_odds'])) {
            return 0.5;
        }
        
        // Calculate implied probability from odds
        $homeOdds = $odds['home_odds'];
        $awayOdds = $odds['away_odds'];
        
        $impliedHomeProb = $this->oddsToProbability($homeOdds);
        $impliedAwayProb = $this->oddsToProbability($awayOdds);
        
        // Check if odds are reasonable (not too extreme)
        if ($impliedHomeProb > 0.85 || $impliedAwayProb > 0.85) {
            return 0.7; // Heavy favorite, less confidence
        }
        
        // Check if implied probabilities sum to ~100% (market efficiency)
        $sum = $impliedHomeProb + $impliedAwayProb;
        if ($sum > 0.95 && $sum < 1.05) {
            return 0.9; // Efficient market
        } elseif ($sum > 0.90 && $sum < 1.10) {
            return 0.8;
        } else {
            return 0.6; // Less efficient market
        }
    }
    
    /**
     * Convert American odds to probability
     * 
     * @param float $odds American odds
     * @return float Probability (0-1)
     */
    private function oddsToProbability($odds) {
        if ($odds > 0) {
            // Positive odds (underdog)
            return 100 / ($odds + 100);
        } else {
            // Negative odds (favorite)
            return abs($odds) / (abs($odds) + 100);
        }
    }
    
    /**
     * Get historical accuracy for sport
     * 
     * @param string $sport Sport key
     * @return float Historical accuracy (0-1)
     */
    private function getHistoricalAccuracy($sport) {
        // This would normally come from a database
        // For now, return sport-specific baseline accuracy
        $accuracy = [
            'nba' => 0.72,
            'nfl' => 0.68,
            'mlb' => 0.65,
            'nhl' => 0.70,
            'tennis' => 0.66,
            'soccer' => 0.64
        ];
        
        return isset($accuracy[$sport]) ? $accuracy[$sport] : 0.65;
    }
    
    /**
     * Get confidence level from score
     * 
     * @param float $score Confidence score (0-100)
     * @return string Confidence level
     */
    public function getConfidenceLevel($score) {
        if ($score >= $this->thresholds['very_high']) {
            return 'very_high';
        } elseif ($score >= $this->thresholds['high']) {
            return 'high';
        } elseif ($score >= $this->thresholds['medium']) {
            return 'medium';
        } else {
            return 'low';
        }
    }
    
    /**
     * Get risk level from confidence score and win probability
     * 
     * @param float $confidenceScore Confidence score (0-100)
     * @param float $winProbability Win probability (0-1)
     * @return string Risk level
     */
    public function getRiskLevel($confidenceScore, $winProbability) {
        // Higher confidence = lower risk
        // Close to 0.5 win probability = higher risk
        $probDistance = abs($winProbability - 0.5) * 2; // 0-1, 1 = very decisive
        
        // Combine factors
        $riskScore = (1 - $confidenceScore / 100) * 0.6 + (1 - $probDistance) * 0.4;
        $riskScore = $riskScore * 100;
        
        if ($riskScore >= $this->riskThresholds['extreme']) {
            return 'extreme';
        } elseif ($riskScore >= $this->riskThresholds['high']) {
            return 'high';
        } elseif ($riskScore >= $this->riskThresholds['medium']) {
            return 'medium';
        } else {
            return 'low';
        }
    }
    
    /**
     * Calculate confidence interval for prediction
     * 
     * @param float $winProbability Win probability (0-1)
     * @param float $confidenceScore Confidence score (0-100)
     * @param string $sport Sport key
     * @return array Confidence interval
     */
    public function calculateConfidenceInterval($winProbability, $confidenceScore, $sport) {
        $sport = strtolower($sport);
        
        // Get sport-specific variance
        $variance = isset($this->sportFactors[$sport]['variance']) 
            ? $this->sportFactors[$sport]['variance']
            : 0.15;
        
        // Adjust variance based on confidence
        $adjustedVariance = $variance * (1 - $confidenceScore / 100);
        
        // Calculate standard error
        $sampleSize = isset($this->sportFactors[$sport]['sample_size'])
            ? $this->sportFactors[$sport]['sample_size']
            : 50;
        
        $standardError = sqrt($winProbability * (1 - $winProbability) / $sampleSize);
        
        // 95% confidence interval (z-score = 1.96)
        $zScore = 1.96;
        $margin = $zScore * $standardError * (1 + $adjustedVariance);
        
        $lower = max(0, $winProbability - $margin);
        $upper = min(1, $winProbability + $margin);
        
        return [
            'lower' => round($lower * 100, 2),
            'upper' => round($upper * 100, 2),
            'margin' => round($margin * 100, 2),
            'confidence_level' => 95
        ];
    }
    
    /**
     * Get confidence label for display
     * 
     * @param string $level Confidence level
     * @return string Display label
     */
    public function getConfidenceLabel($level) {
        $labels = [
            'very_high' => 'Very High',
            'high' => 'High',
            'medium' => 'Medium',
            'low' => 'Low'
        ];
        
        return isset($labels[$level]) ? $labels[$level] : $level;
    }
    
    /**
     * Get confidence color for display
     * 
     * @param string $level Confidence level
     * @return string Color code
     */
    public function getConfidenceColor($level) {
        $colors = [
            'very_high' => '#2F855A',
            'high' => '#48BB78',
            'medium' => '#ED8936',
            'low' => '#FC8181'
        ];
        
        return isset($colors[$level]) ? $colors[$level] : '#A0AEC0';
    }
    
    /**
     * Get risk label for display
     * 
     * @param string $level Risk level
     * @return string Display label
     */
    public function getRiskLabel($level) {
        $labels = [
            'extreme' => 'Extreme Risk',
            'high' => 'High Risk',
            'medium' => 'Medium Risk',
            'low' => 'Low Risk'
        ];
        
        return isset($labels[$level]) ? $labels[$level] : $level;
    }
    
    /**
     * Get risk color for display
     * 
     * @param string $level Risk level
     * @return string Color code
     */
    public function getRiskColor($level) {
        $colors = [
            'extreme' => '#9B2C2C',
            'high' => '#FC8181',
            'medium' => '#ED8936',
            'low' => '#48BB78'
        ];
        
        return isset($colors[$level]) ? $colors[$level] : '#A0AEC0';
    }
    
    /**
     * Set custom confidence thresholds
     * 
     * @param array $thresholds Custom thresholds
     * @return void
     */
    public function setThresholds($thresholds) {
        foreach ($thresholds as $key => $value) {
            if (isset($this->thresholds[$key])) {
                $this->thresholds[$key] = $value;
            }
        }
    }
    
    /**
     * Set custom risk thresholds
     * 
     * @param array $thresholds Custom thresholds
     * @return void
     */
    public function setRiskThresholds($thresholds) {
        foreach ($thresholds as $key => $value) {
            if (isset($this->riskThresholds[$key])) {
                $this->riskThresholds[$key] = $value;
            }
        }
    }
}

// ============================================================
// USAGE EXAMPLE (COMMENTED OUT)
// ============================================================
/*
$confidence = new Confidence();

// Sample data
$winProbability = 0.65;
$features = [
    'home' => ['form' => 'W W L W W', 'player_stats' => ['points' => 28.5]],
    'away' => ['form' => 'W L W W L', 'player_stats' => ['points' => 26.1]],
    'h2h' => ['total_matches' => 10],
    'odds' => ['home_odds' => -150, 'away_odds' => 130]
];

$result = $confidence->calculateConfidence($winProbability, $features, 'nba');

echo "Confidence Score: {$result['score']}%\n";
echo "Confidence Level: {$result['level']}\n";
echo "Risk Level: " . $confidence->getRiskLevel($result['score'], $winProbability) . "\n";

print_r($result['factors']);
*/