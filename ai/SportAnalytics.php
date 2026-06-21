<?php
/**
 * ODIN9 - Multi-Sport Analytics Platform
 * Sport Analytics Engine
 * Version: 1.0.0
 * 
 * This file provides sport-specific analytics including
 * predicted scores, key factors, and advanced metrics
 * for all supported sports.
 */

class SportAnalytics {
    
    /**
     * @var array Sport-specific analytics configuration
     */
    private $config = [];
    
    /**
     * Constructor
     */
    public function __construct() {
        $this->initializeConfig();
    }
    
    /**
     * Initialize sport-specific analytics configuration
     */
    private function initializeConfig() {
        $this->config = [
            'nba' => [
                'score_prediction' => [
                    'home_adjustment' => 3.5,
                    'away_adjustment' => -3.5,
                    'pace_factor' => 0.10,
                    'offensive_weight' => 0.45,
                    'defensive_weight' => 0.30,
                    'trend_weight' => 0.15,
                    'h2h_weight' => 0.10
                ],
                'key_metrics' => [
                    'pace' => 'Possessions per game',
                    'offensive_rating' => 'Points per 100 possessions',
                    'defensive_rating' => 'Points allowed per 100 possessions',
                    'net_rating' => 'Point differential per 100 possessions',
                    'true_shooting' => 'TS%',
                    'effective_fg' => 'eFG%'
                ]
            ],
            'nfl' => [
                'score_prediction' => [
                    'home_adjustment' => 3.0,
                    'away_adjustment' => -3.0,
                    'offensive_weight' => 0.40,
                    'defensive_weight' => 0.35,
                    'trend_weight' => 0.15,
                    'h2h_weight' => 0.10
                ],
                'key_metrics' => [
                    'yards_per_play' => 'Yards per play',
                    'time_of_possession' => 'Time of possession',
                    'third_down_pct' => '3rd down conversion %',
                    'red_zone_pct' => 'Red zone efficiency %',
                    'turnover_diff' => 'Turnover differential'
                ]
            ],
            'mlb' => [
                'score_prediction' => [
                    'home_adjustment' => 0.5,
                    'away_adjustment' => -0.5,
                    'offensive_weight' => 0.40,
                    'defensive_weight' => 0.40,
                    'trend_weight' => 0.10,
                    'h2h_weight' => 0.10
                ],
                'key_metrics' => [
                    'batting_avg' => 'Team batting average',
                    'on_base_pct' => 'On-base percentage',
                    'slugging_pct' => 'Slugging percentage',
                    'ops' => 'OPS',
                    'era' => 'Team ERA',
                    'whip' => 'WHIP'
                ]
            ],
            'nhl' => [
                'score_prediction' => [
                    'home_adjustment' => 0.5,
                    'away_adjustment' => -0.5,
                    'offensive_weight' => 0.40,
                    'defensive_weight' => 0.35,
                    'trend_weight' => 0.15,
                    'h2h_weight' => 0.10
                ],
                'key_metrics' => [
                    'goals_per_game' => 'Goals per game',
                    'goals_against_avg' => 'Goals against average',
                    'power_play_pct' => 'Power play %',
                    'penalty_kill_pct' => 'Penalty kill %',
                    'shots_per_game' => 'Shots per game'
                ]
            ],
            'tennis' => [
                'score_prediction' => [
                    'home_adjustment' => 0,
                    'away_adjustment' => 0,
                    'offensive_weight' => 0.40,
                    'defensive_weight' => 0.30,
                    'trend_weight' => 0.20,
                    'h2h_weight' => 0.10
                ],
                'key_metrics' => [
                    'first_serve_pct' => '1st serve %',
                    'first_serve_won' => '1st serve points won %',
                    'second_serve_won' => '2nd serve points won %',
                    'break_points_pct' => 'Break points converted %',
                    'aces_per_match' => 'Aces per match'
                ]
            ],
            'soccer' => [
                'score_prediction' => [
                    'home_adjustment' => 0.5,
                    'away_adjustment' => -0.5,
                    'offensive_weight' => 0.40,
                    'defensive_weight' => 0.35,
                    'trend_weight' => 0.15,
                    'h2h_weight' => 0.10
                ],
                'key_metrics' => [
                    'goals_per_game' => 'Goals per game',
                    'goals_against_avg' => 'Goals against average',
                    'possession_pct' => 'Possession %',
                    'pass_accuracy' => 'Pass accuracy %',
                    'shots_on_target' => 'Shots on target per game',
                    'xG' => 'Expected goals'
                ]
            ]
        ];
    }
    
    /**
     * Perform sport-specific analytics
     * 
     * @param string $sport Sport key
     * @param array $features Extracted features
     * @return array Analytics results
     */
    public function analyze($sport, $features) {
        $sport = strtolower($sport);
        
        // Get sport-specific config
        $config = $this->config[$sport] ?? $this->config['nba'];
        
        // Predict scores
        $predictedScores = $this->predictScores($sport, $features, $config);
        
        // Extract key factors
        $keyFactors = $this->extractKeyFactors($sport, $features);
        
        // Calculate advanced metrics
        $advancedMetrics = $this->calculateAdvancedMetrics($sport, $features);
        
        // Get sport-specific insights
        $insights = $this->getSportInsights($sport, $features, $predictedScores);
        
        return [
            'predicted_score' => $predictedScores,
            'key_factors' => $keyFactors,
            'advanced_metrics' => $advancedMetrics,
            'insights' => $insights,
            'recommendations' => $this->generateRecommendations($sport, $features, $predictedScores)
        ];
    }
    
    /**
     * Predict scores for a match
     * 
     * @param string $sport Sport key
     * @param array $features Extracted features
     * @param array $config Sport configuration
     * @return array Predicted scores [home, away]
     */
    private function predictScores($sport, $features, $config) {
        $homeFeatures = $features['home'] ?? [];
        $awayFeatures = $features['away'] ?? [];
        
        // Get base scoring averages
        $homeAvg = $this->getAvgScore($sport, $homeFeatures);
        $awayAvg = $this->getAvgScore($sport, $awayFeatures);
        
        // Apply adjustments
        $homeAdjustment = $config['score_prediction']['home_adjustment'];
        $awayAdjustment = $config['score_prediction']['away_adjustment'];
        
        // Calculate predicted scores
        $homeScore = $this->calculatePredictedScore(
            $homeAvg,
            $awayAvg,
            $homeAdjustment,
            $config['score_prediction'],
            'home',
            $sport
        );
        
        $awayScore = $this->calculatePredictedScore(
            $awayAvg,
            $homeAvg,
            $awayAdjustment,
            $config['score_prediction'],
            'away',
            $sport
        );
        
        // Round to appropriate precision
        $homeScore = $this->roundScore($sport, $homeScore);
        $awayScore = $this->roundScore($sport, $awayScore);
        
        // Ensure no negative scores
        $homeScore = max(0, $homeScore);
        $awayScore = max(0, $awayScore);
        
        return [
            'home' => round($homeScore, 1),
            'away' => round($awayScore, 1),
            'total' => round($homeScore + $awayScore, 1)
        ];
    }
    
    /**
     * Get average score for a team
     * 
     * @param string $sport Sport key
     * @param array $team Features
     * @return float Average score
     */
    private function getAvgScore($sport, $team) {
        switch ($sport) {
            case 'nba':
                return $team['avg_points'] ?? 105.0;
            case 'nfl':
                return $team['avg_points'] ?? 21.0;
            case 'mlb':
                return $team['avg_runs'] ?? 4.5;
            case 'nhl':
                return $team['avg_goals'] ?? 3.0;
            case 'tennis':
                return $team['avg_games'] ?? 6.0;
            case 'soccer':
                return $team['avg_goals'] ?? 1.5;
            default:
                return 2.0;
        }
    }
    
    /**
     * Calculate predicted score for a team
     * 
     * @param float $teamAvg Team average score
     * @param float $opponentAvg Opponent average score
     * @param float $adjustment Home/away adjustment
     * @param array $weights Score prediction weights
     * @param string $side Team side
     * @param string $sport Sport key
     * @return float Predicted score
     */
    private function calculatePredictedScore($teamAvg, $opponentAvg, $adjustment, $weights, $side, $sport) {
        // Base prediction is team average
        $predicted = $teamAvg + $adjustment;
        
        // Adjust based on opponent's defensive strength
        $defensiveFactor = $opponentAvg / 100;
        $predicted = $predicted * (1 - $defensiveFactor * 0.2);
        
        // Apply sport-specific adjustments
        switch ($sport) {
            case 'nba':
                // Pace adjustment
                $pace = $this->getPaceFactor($sport, $side);
                $predicted = $predicted * (1 + ($pace - 0.5) * 0.1);
                break;
            case 'nfl':
                // Weather adjustment
                $weather = $this->getWeatherFactor($sport, $side);
                $predicted = $predicted * (1 - $weather * 0.15);
                break;
        }
        
        return max(0, $predicted);
    }
    
    /**
     * Get pace factor for sport
     * 
     * @param string $sport Sport key
     * @param string $side Team side
     * @return float Pace factor
     */
    private function getPaceFactor($sport, $side) {
        // This would normally come from team stats
        // Return default pace factor
        return 0.5;
    }
    
    /**
     * Get weather factor for sport
     * 
     * @param string $sport Sport key
     * @param string $side Team side
     * @return float Weather factor
     */
    private function getWeatherFactor($sport, $side) {
        // This would normally come from weather data
        // Return default weather factor
        return 0;
    }
    
    /**
     * Round score based on sport
     * 
     * @param string $sport Sport key
     * @param float $score Score to round
     * @return float Rounded score
     */
    private function roundScore($sport, $score) {
        switch ($sport) {
            case 'nba':
            case 'nfl':
                return round($score);
            case 'mlb':
            case 'nhl':
                return round($score, 1);
            case 'tennis':
            case 'soccer':
                return round($score, 1);
            default:
                return round($score, 1);
        }
    }
    
    /**
     * Extract key factors for the match
     * 
     * @param string $sport Sport key
     * @param array $features Extracted features
     * @return array Key factors
     */
    private function extractKeyFactors($sport, $features) {
        $factors = [];
        
        // Home advantage
        if (isset($features['home']['home_wins'])) {
            $homeWinRate = $features['home']['home_wins'] / 
                ($features['home']['home_wins'] + $features['home']['home_losses'] + 1);
            if ($homeWinRate > 0.6) {
                $factors[] = 'Strong home advantage';
            }
        }
        
        // Recent form
        foreach (['home', 'away'] as $side) {
            if (isset($features[$side]['form'])) {
                $form = explode(' ', trim($features[$side]['form']));
                $recent = array_slice($form, 0, 3);
                $wins = count(array_filter($recent, function($r) { return $r === 'W'; }));
                
                if ($wins >= 2) {
                    $factors[] = ucfirst($side) . ' team in good form';
                } elseif ($wins === 0) {
                    $factors[] = ucfirst($side) . ' team struggling recently';
                }
            }
        }
        
        // Head-to-head
        if (isset($features['h2h']) && $features['h2h']['total_matches'] > 0) {
            $h2h = $features['h2h'];
            if ($h2h['home_win_rate'] > 0.6) {
                $factors[] = 'Home team dominates head-to-head';
            } elseif ($h2h['away_win_rate'] > 0.6) {
                $factors[] = 'Away team has historical advantage';
            }
        }
        
        // Key injuries
        foreach (['home', 'away'] as $side) {
            if (isset($features[$side]['injuries']) && !empty($features[$side]['injuries'])) {
                $factors[] = ucfirst($side) . ' team dealing with injuries';
            }
        }
        
        // Weather impact (outdoor sports)
        $outdoorSports = ['nfl', 'mlb', 'soccer'];
        if (in_array($sport, $outdoorSports) && isset($features['weather'])) {
            $weather = $features['weather'];
            if (isset($weather['wind_speed']) && $weather['wind_speed'] > 20) {
                $factors[] = 'Strong winds may impact the game';
            }
            if (isset($weather['precipitation']) && $weather['precipitation'] > 5) {
                $factors[] = 'Rain/conditions may affect play';
            }
        }
        
        // Limit to top 5 factors
        return array_slice($factors, 0, 5);
    }
    
    /**
     * Calculate advanced metrics
     * 
     * @param string $sport Sport key
     * @param array $features Extracted features
     * @return array Advanced metrics
     */
    private function calculateAdvancedMetrics($sport, $features) {
        $metrics = [];
        $config = $this->config[$sport] ?? $this->config['nba'];
        
        foreach ($config['key_metrics'] as $key => $label) {
            $value = $this->getMetricValue($sport, $key, $features);
            if ($value !== null) {
                $metrics[$label] = $this->formatMetricValue($sport, $key, $value);
            }
        }
        
        return $metrics;
    }
    
    /**
     * Get metric value from features
     * 
     * @param string $sport Sport key
     * @param string $metric Metric key
     * @param array $features Extracted features
     * @return float|null Metric value
     */
    private function getMetricValue($sport, $metric, $features) {
        $mapping = [
            'nba' => [
                'pace' => 'home_pace',
                'offensive_rating' => 'home_offensive_rating',
                'defensive_rating' => 'home_defensive_rating',
                'net_rating' => 'home_net_rating',
                'true_shooting' => 'home_ts_pct',
                'effective_fg' => 'home_efg_pct'
            ],
            'nfl' => [
                'yards_per_play' => 'home_yards_per_play',
                'time_of_possession' => 'home_time_of_possession',
                'third_down_pct' => 'home_third_down_pct',
                'red_zone_pct' => 'home_red_zone_pct',
                'turnover_diff' => 'turnover_differential'
            ]
        ];
        
        // Check if metric exists in mapping
        if (isset($mapping[$sport][$metric])) {
            $key = $mapping[$sport][$metric];
            $parts = explode('_', $key);
            
            if (count($parts) >= 2 && in_array($parts[0], ['home', 'away'])) {
                $side = $parts[0];
                if (isset($features[$side][$key])) {
                    return $features[$side][$key];
                }
            } elseif (isset($features[$key])) {
                return $features[$key];
            }
        }
        
        // Try to find metric in features
        if (isset($features['home'][$metric])) {
            return $features['home'][$metric];
        } elseif (isset($features['away'][$metric])) {
            return $features['away'][$metric];
        }
        
        return null;
    }
    
    /**
     * Format metric value for display
     * 
     * @param string $sport Sport key
     * @param string $metric Metric key
     * @param float $value Metric value
     * @return string Formatted value
     */
    private function formatMetricValue($sport, $metric, $value) {
        // Handle percentage metrics
        if (strpos($metric, '_pct') !== false || 
            strpos($metric, '_rate') !== false ||
            $metric === 'true_shooting' ||
            $metric === 'effective_fg' ||
            $metric === 'third_down_pct' ||
            $metric === 'red_zone_pct') {
            return number_format($value * 100, 1) . '%';
        }
        
        // Handle per-game metrics
        if (strpos($metric, '_per_game') !== false) {
            return number_format($value, 1);
        }
        
        // Default formatting
        return number_format($value, 1);
    }
    
    /**
     * Get sport-specific insights
     * 
     * @param string $sport Sport key
     * @param array $features Extracted features
     * @param array $scores Predicted scores
     * @return array Sport insights
     */
    private function getSportInsights($sport, $features, $scores) {
        $insights = [];
        
        switch ($sport) {
            case 'nba':
                $insights = $this->getBasketballInsights($features, $scores);
                break;
            case 'nfl':
                $insights = $this->getFootballInsights($features, $scores);
                break;
            case 'mlb':
                $insights = $this->getBaseballInsights($features, $scores);
                break;
            case 'nhl':
                $insights = $this->getHockeyInsights($features, $scores);
                break;
            case 'tennis':
                $insights = $this->getTennisInsights($features, $scores);
                break;
            case 'soccer':
                $insights = $this->getSoccerInsights($features, $scores);
                break;
        }
        
        return $insights;
    }
    
    /**
     * Get basketball-specific insights
     */
    private function getBasketballInsights($features, $scores) {
        $insights = [];
        
        if ($scores['home'] > 110) {
            $insights[] = 'High-scoring game expected';
        } elseif ($scores['home'] < 95) {
            $insights[] = 'Defensive battle expected';
        }
        
        if (abs($scores['home'] - $scores['away']) > 15) {
            $insights[] = 'Potential blowout scenario';
        } elseif (abs($scores['home'] - $scores['away']) < 5) {
            $insights[] = 'Game likely to come down to the wire';
        }
        
        return $insights;
    }
    
    /**
     * Get football-specific insights
     */
    private function getFootballInsights($features, $scores) {
        $insights = [];
        
        if ($scores['total'] > 50) {
            $insights[] = 'High-scoring shootout expected';
        } elseif ($scores['total'] < 40) {
            $insights[] = 'Low-scoring defensive game expected';
        }
        
        if (isset($features['weather']) && isset($features['weather']['wind_speed'])) {
            if ($features['weather']['wind_speed'] > 20) {
                $insights[] = 'Wind may limit passing game';
            }
        }
        
        return $insights;
    }
    
    /**
     * Get baseball-specific insights
     */
    private function getBaseballInsights($features, $scores) {
        $insights = [];
        
        if ($scores['total'] > 9) {
            $insights[] = 'High scoring expected';
        } elseif ($scores['total'] < 5) {
            $insights[] = 'Pitchers duel expected';
        }
        
        return $insights;
    }
    
    /**
     * Get hockey-specific insights
     */
    private function getHockeyInsights($features, $scores) {
        $insights = [];
        
        if ($scores['total'] > 6) {
            $insights[] = 'High-scoring game expected';
        } elseif ($scores['total'] < 4) {
            $insights[] = 'Goaltenders likely to dominate';
        }
        
        return $insights;
    }
    
    /**
     * Get tennis-specific insights
     */
    private function getTennisInsights($features, $scores) {
        $insights = [];
        
        $surface = $features['match_metadata']['surface'] ?? 'hard';
        $insights[] = "Match played on {$surface} court";
        
        if (abs($scores['home'] - $scores['away']) < 1) {
            $insights[] = 'Expected to be a tight match';
        }
        
        return $insights;
    }
    
    /**
     * Get soccer-specific insights
     */
    private function getSoccerInsights($features, $scores) {
        $insights = [];
        
        if ($scores['total'] > 3) {
            $insights[] = 'Goal-heavy game expected';
        } elseif ($scores['total'] < 1.5) {
            $insights[] = 'Low-scoring game expected';
        }
        
        if (isset($features['home']['possession']) && $features['home']['possession'] > 58) {
            $insights[] = 'Home team likely to dominate possession';
        }
        
        return $insights;
    }
    
    /**
     * Generate recommendations based on analytics
     * 
     * @param string $sport Sport key
     * @param array $features Extracted features
     * @param array $scores Predicted scores
     * @return array Recommendations
     */
    private function generateRecommendations($sport, $features, $scores) {
        $recommendations = [];
        
        // Score-based recommendations
        $spread = abs($scores['home'] - $scores['away']);
        
        if ($spread > 10) {
            $recommendations[] = 'Consider the favorite to cover the spread';
        } elseif ($spread > 5) {
            $recommendations[] = 'Moderate confidence in the favorite';
        } else {
            $recommendations[] = 'Close game expected - consider playing the underdog';
        }
        
        // Over/under recommendations
        $total = $scores['total'];
        $leagueAvg = $this->getLeagueAverageTotal($sport);
        
        if ($total > $leagueAvg + 5) {
            $recommendations[] = 'Consider the over on total points';
        } elseif ($total < $leagueAvg - 5) {
            $recommendations[] = 'Consider the under on total points';
        } else {
            $recommendations[] = 'Total points expected to be around league average';
        }
        
        // Sport-specific recommendations
        switch ($sport) {
            case 'nba':
                if (isset($features['home']['avg_assists']) && $features['home']['avg_assists'] > 25) {
                    $recommendations[] = 'Home team\'s ball movement could create efficient offense';
                }
                break;
            case 'nfl':
                if (isset($features['weather']) && isset($features['weather']['wind_speed'])) {
                    if ($features['weather']['wind_speed'] > 20) {
                        $recommendations[] = 'Weather favors the running game';
                    }
                }
                break;
            case 'soccer':
                if (isset($features['home']['possession']) && $features['home']['possession'] > 58) {
                    $recommendations[] = 'Possession-based approach may favor home team';
                }
                break;
        }
        
        return array_slice($recommendations, 0, 4);
    }
    
    /**
     * Get league average total for sport
     * 
     * @param string $sport Sport key
     * @return float League average total
     */
    private function getLeagueAverageTotal($sport) {
        $averages = [
            'nba' => 220,
            'nfl' => 45,
            'mlb' => 8.5,
            'nhl' => 5.5,
            'tennis' => 22,
            'soccer' => 2.5
        ];
        
        return $averages[$sport] ?? 2.0;
    }
    
    /**
     * Get key metric labels for display
     * 
     * @param string $sport Sport key
     * @return array Key metric labels
     */
    public function getKeyMetricLabels($sport) {
        $sport = strtolower($sport);
        $config = $this->config[$sport] ?? $this->config['nba'];
        return $config['key_metrics'] ?? [];
    }
}

// ============================================================
// USAGE EXAMPLE (COMMENTED OUT)
// ============================================================
/*
$analytics = new SportAnalytics();

$features = [
    'home' => [
        'name' => 'Lakers',
        'avg_points' => 112.5,
        'avg_points_allowed' => 106.2,
        'home_wins' => 12,
        'home_losses' => 3,
        'form' => 'W W L W W'
    ],
    'away' => [
        'name' => 'Celtics',
        'avg_points' => 110.8,
        'avg_points_allowed' => 105.5,
        'away_wins' => 8,
        'away_losses' => 6,
        'form' => 'W L W W L'
    ],
    'h2h' => [
        'total_matches' => 10,
        'home_wins' => 6,
        'away_wins' => 4
    ],
    'weather' => [
        'temperature' => 22,
        'wind_speed' => 5,
        'precipitation' => 0
    ]
];

$result = $analytics->analyze('nba', $features);

print_r($result);
*/