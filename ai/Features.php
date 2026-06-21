<?php
/**
 * ODIN9 - Multi-Sport Analytics Platform
 * Feature Extraction Engine
 * Version: 1.0.0
 * 
 * This file extracts and normalizes features from match data
 * for use in the prediction engine across all sports.
 */

class Features {
    
    /**
     * @var array Extracted features cache
     */
    private $cache = [];
    
    /**
     * @var array Sport-specific feature mappings
     */
    private $featureMappings = [];
    
    /**
     * Constructor
     */
    public function __construct() {
        $this->initializeMappings();
    }
    
    /**
     * Initialize sport-specific feature mappings
     */
    private function initializeMappings() {
        $this->featureMappings = [
            'nba' => [
                'team_stats' => [
                    'points_for' => 'avg_points',
                    'points_against' => 'avg_points_allowed',
                    'field_goal_pct' => 'fg_pct',
                    'three_point_pct' => 'three_pct',
                    'free_throw_pct' => 'ft_pct',
                    'rebounds' => 'avg_rebounds',
                    'assists' => 'avg_assists',
                    'steals' => 'avg_steals',
                    'blocks' => 'avg_blocks',
                    'turnovers' => 'avg_turnovers'
                ],
                'player_stats' => [
                    'points' => 'ppg',
                    'rebounds' => 'rpg',
                    'assists' => 'apg',
                    'field_goal_pct' => 'fg_pct',
                    'three_point_pct' => 'three_pct',
                    'free_throw_pct' => 'ft_pct',
                    'steals' => 'spg',
                    'blocks' => 'bpg'
                ]
            ],
            'nfl' => [
                'team_stats' => [
                    'points_for' => 'avg_points',
                    'points_against' => 'avg_points_allowed',
                    'yards_for' => 'avg_yards',
                    'yards_against' => 'avg_yards_allowed',
                    'touchdowns' => 'avg_tds',
                    'turnovers' => 'avg_turnovers',
                    'sacks' => 'avg_sacks',
                    'interceptions' => 'avg_interceptions'
                ],
                'player_stats' => [
                    'touchdowns' => 'tds',
                    'passing_yards' => 'pass_yds',
                    'rushing_yards' => 'rush_yds',
                    'receiving_yards' => 'rec_yds',
                    'interceptions' => 'ints',
                    'sacks' => 'sacks'
                ]
            ],
            'mlb' => [
                'team_stats' => [
                    'runs' => 'avg_runs',
                    'hits' => 'avg_hits',
                    'home_runs' => 'avg_hr',
                    'batting_avg' => 'ba',
                    'on_base_pct' => 'obp',
                    'slugging_pct' => 'slg',
                    'era' => 'era'
                ],
                'player_stats' => [
                    'batting_avg' => 'avg',
                    'home_runs' => 'hr',
                    'rbi' => 'rbi',
                    'stolen_bases' => 'sb',
                    'on_base_pct' => 'obp',
                    'slugging_pct' => 'slg',
                    'era' => 'era',
                    'wins' => 'wins',
                    'losses' => 'losses',
                    'saves' => 'saves'
                ]
            ],
            'nhl' => [
                'team_stats' => [
                    'goals_for' => 'avg_goals',
                    'goals_against' => 'avg_goals_allowed',
                    'shots_for' => 'avg_shots',
                    'shots_against' => 'avg_shots_allowed',
                    'power_play_pct' => 'pp_pct',
                    'penalty_kill_pct' => 'pk_pct',
                    'faceoff_pct' => 'fo_pct'
                ],
                'player_stats' => [
                    'goals' => 'goals',
                    'assists' => 'assists',
                    'points' => 'points',
                    'plus_minus' => 'plus_minus',
                    'penalty_minutes' => 'pim',
                    'shots' => 'shots',
                    'shooting_pct' => 'sh_pct',
                    'save_pct' => 'sv_pct'
                ]
            ],
            'tennis' => [
                'player_stats' => [
                    'wins' => 'wins',
                    'losses' => 'losses',
                    'aces' => 'aces',
                    'double_faults' => 'df',
                    'first_serve_pct' => 'first_serve_pct',
                    'first_serve_won_pct' => 'first_serve_won_pct',
                    'second_serve_won_pct' => 'second_serve_won_pct',
                    'break_points_converted_pct' => 'bp_converted_pct',
                    'break_points_saved_pct' => 'bp_saved_pct'
                ]
            ],
            'soccer' => [
                'team_stats' => [
                    'goals_for' => 'avg_goals',
                    'goals_against' => 'avg_goals_allowed',
                    'shots' => 'avg_shots',
                    'shots_on_target' => 'avg_sot',
                    'possession_pct' => 'possession',
                    'pass_accuracy_pct' => 'pass_accuracy',
                    'corners' => 'avg_corners',
                    'yellow_cards' => 'avg_yellow_cards',
                    'red_cards' => 'avg_red_cards'
                ],
                'player_stats' => [
                    'goals' => 'goals',
                    'assists' => 'assists',
                    'shots' => 'shots',
                    'shots_on_target' => 'sot',
                    'pass_accuracy_pct' => 'pass_accuracy',
                    'key_passes' => 'key_passes',
                    'tackles' => 'tackles',
                    'interceptions' => 'interceptions',
                    'yellow_cards' => 'yellow_cards',
                    'red_cards' => 'red_cards',
                    'saves' => 'saves',
                    'clean_sheets' => 'clean_sheets'
                ]
            ]
        ];
    }
    
    /**
     * Extract features from match data
     * 
     * @param string $sport Sport key
     * @param array $data Match data
     * @return array Extracted features
     */
    public function extract($sport, $data) {
        $sport = strtolower($sport);
        $cacheKey = md5($sport . serialize($data));
        
        if (isset($this->cache[$cacheKey])) {
            return $this->cache[$cacheKey];
        }
        
        $features = [
            'sport' => $sport,
            'home' => [],
            'away' => [],
            'odds' => $data['odds'] ?? [],
            'weather' => $data['weather'] ?? null,
            'match_metadata' => $data['metadata'] ?? []
        ];
        
        // Extract team features
        if (isset($data['home'])) {
            $features['home'] = $this->extractTeamFeatures(
                $sport,
                $data['home'],
                'home'
            );
        }
        
        if (isset($data['away'])) {
            $features['away'] = $this->extractTeamFeatures(
                $sport,
                $data['away'],
                'away'
            );
        }
        
        // Extract head-to-head
        if (isset($data['h2h'])) {
            $features['h2h'] = $this->extractH2HFeatures(
                $sport,
                $data['h2h']
            );
        }
        
        // Extract player stats
        if (isset($data['players'])) {
            $features['players'] = $this->extractPlayerFeatures(
                $sport,
                $data['players']
            );
        }
        
        // Cache features
        $this->cache[$cacheKey] = $features;
        
        return $features;
    }
    
    /**
     * Extract team features
     * 
     * @param string $sport Sport key
     * @param array $teamData Team data
     * @param string $side Team side (home/away)
     * @return array Team features
     */
    private function extractTeamFeatures($sport, $teamData, $side) {
        $features = [
            'name' => $teamData['name'] ?? 'Unknown',
            'id' => $teamData['id'] ?? null,
            'form' => $teamData['form'] ?? '',
            'rank' => $teamData['rank'] ?? null,
            'home_wins' => $teamData['home_wins'] ?? 0,
            'home_losses' => $teamData['home_losses'] ?? 0,
            'away_wins' => $teamData['away_wins'] ?? 0,
            'away_losses' => $teamData['away_losses'] ?? 0,
            'injuries' => $teamData['injuries'] ?? [],
            'rest_days' => $teamData['rest_days'] ?? 3,
            'player_stats' => []
        ];
        
        // Map sport-specific stats
        if (isset($this->featureMappings[$sport]['team_stats'])) {
            $mapping = $this->featureMappings[$sport]['team_stats'];
            foreach ($mapping as $dbField => $featureField) {
                if (isset($teamData[$dbField])) {
                    $features[$featureField] = $teamData[$dbField];
                }
            }
        }
        
        // Map player stats
        if (isset($teamData['player_stats']) && 
            isset($this->featureMappings[$sport]['player_stats'])) {
            $mapping = $this->featureMappings[$sport]['player_stats'];
            foreach ($mapping as $dbField => $featureField) {
                if (isset($teamData['player_stats'][$dbField])) {
                    $features['player_stats'][$featureField] = 
                        $teamData['player_stats'][$dbField];
                }
            }
        }
        
        // Calculate aggregate stats
        $features['avg_points'] = $this->calculateAggregateStats(
            $sport,
            $teamData,
            $side
        );
        
        return $features;
    }
    
    /**
     * Calculate aggregate statistics
     * 
     * @param string $sport Sport key
     * @param array $teamData Team data
     * @param string $side Team side
     * @return array Aggregate stats
     */
    private function calculateAggregateStats($sport, $teamData, $side) {
        $stats = [];
        
        switch ($sport) {
            case 'nba':
                $stats['offensive_rating'] = $teamData['points_for'] ?? 0;
                $stats['defensive_rating'] = $teamData['points_against'] ?? 0;
                $stats['pace'] = $teamData['pace'] ?? 98;
                $stats['net_rating'] = $stats['offensive_rating'] - $stats['defensive_rating'];
                break;
                
            case 'nfl':
                $stats['offensive_yards'] = $teamData['yards_for'] ?? 0;
                $stats['defensive_yards'] = $teamData['yards_against'] ?? 0;
                $stats['turnover_diff'] = ($teamData['takeaways'] ?? 0) - ($teamData['turnovers'] ?? 0);
                break;
                
            case 'mlb':
                $stats['run_differential'] = ($teamData['runs'] ?? 0) - ($teamData['runs_against'] ?? 0);
                $stats['ops'] = ($teamData['on_base_pct'] ?? 0) + ($teamData['slugging_pct'] ?? 0);
                break;
                
            case 'nhl':
                $stats['goal_differential'] = ($teamData['goals_for'] ?? 0) - ($teamData['goals_against'] ?? 0);
                $stats['shot_differential'] = ($teamData['shots_for'] ?? 0) - ($teamData['shots_against'] ?? 0);
                break;
                
            case 'soccer':
                $stats['goal_differential'] = ($teamData['goals_for'] ?? 0) - ($teamData['goals_against'] ?? 0);
                $stats['xG'] = $teamData['expected_goals'] ?? 0;
                $stats['xGA'] = $teamData['expected_goals_against'] ?? 0;
                break;
        }
        
        return $stats;
    }
    
    /**
     * Extract head-to-head features
     * 
     * @param string $sport Sport key
     * @param array $h2hData Head-to-head data
     * @return array H2H features
     */
    private function extractH2HFeatures($sport, $h2hData) {
        $features = [
            'total_matches' => $h2hData['total'] ?? 0,
            'home_wins' => $h2hData['home_wins'] ?? 0,
            'away_wins' => $h2hData['away_wins'] ?? 0,
            'draws' => $h2hData['draws'] ?? 0,
            'recent_meetings' => []
        ];
        
        // Recent meetings (last 5)
        if (isset($h2hData['recent']) && is_array($h2hData['recent'])) {
            $recent = array_slice($h2hData['recent'], 0, 5);
            foreach ($recent as $meeting) {
                $features['recent_meetings'][] = [
                    'date' => $meeting['date'] ?? null,
                    'home_score' => $meeting['home_score'] ?? 0,
                    'away_score' => $meeting['away_score'] ?? 0,
                    'winner' => $meeting['winner'] ?? null
                ];
            }
        }
        
        // Calculate trend
        if ($features['total_matches'] > 0) {
            $features['home_win_rate'] = $features['home_wins'] / $features['total_matches'];
            $features['away_win_rate'] = $features['away_wins'] / $features['total_matches'];
            $features['draw_rate'] = $features['draws'] / $features['total_matches'];
        } else {
            $features['home_win_rate'] = 0.5;
            $features['away_win_rate'] = 0.5;
            $features['draw_rate'] = 0;
        }
        
        return $features;
    }
    
    /**
     * Extract player features
     * 
     * @param string $sport Sport key
     * @param array $playersData Player data
     * @return array Player features
     */
    private function extractPlayerFeatures($sport, $playersData) {
        $features = [
            'home_players' => [],
            'away_players' => [],
            'key_players' => []
        ];
        
        $sport = strtolower($sport);
        
        // Process home team players
        if (isset($playersData['home']) && is_array($playersData['home'])) {
            $features['home_players'] = $this->processPlayers(
                $sport,
                $playersData['home']
            );
        }
        
        // Process away team players
        if (isset($playersData['away']) && is_array($playersData['away'])) {
            $features['away_players'] = $this->processPlayers(
                $sport,
                $playersData['away']
            );
        }
        
        // Identify key players
        $features['key_players'] = $this->identifyKeyPlayers(
            $sport,
            $features['home_players'],
            $features['away_players']
        );
        
        return $features;
    }
    
    /**
     * Process players data
     * 
     * @param string $sport Sport key
     * @param array $players Array of players
     * @return array Processed players
     */
    private function processPlayers($sport, $players) {
        $processed = [];
        
        foreach ($players as $player) {
            $processedPlayer = [
                'id' => $player['id'] ?? null,
                'name' => $player['name'] ?? 'Unknown',
                'position' => $player['position'] ?? null,
                'jersey_number' => $player['jersey_number'] ?? null,
                'is_injured' => $player['is_injured'] ?? false,
                'is_suspended' => $player['is_suspended'] ?? false,
                'rating' => 50,
                'stats' => []
            ];
            
            // Map player stats
            if (isset($this->featureMappings[$sport]['player_stats'])) {
                $mapping = $this->featureMappings[$sport]['player_stats'];
                foreach ($mapping as $dbField => $featureField) {
                    if (isset($player[$dbField])) {
                        $processedPlayer['stats'][$featureField] = $player[$dbField];
                    }
                }
            }
            
            // Calculate player rating
            $processedPlayer['rating'] = $this->calculatePlayerRating(
                $sport,
                $processedPlayer['stats'],
                $processedPlayer['position']
            );
            
            $processed[] = $processedPlayer;
        }
        
        return $processed;
    }
    
    /**
     * Calculate player rating
     * 
     * @param string $sport Sport key
     * @param array $stats Player stats
     * @param string $position Player position
     * @return float Player rating (0-100)
     */
    private function calculatePlayerRating($sport, $stats, $position) {
        $rating = 50;
        $weights = [];
        
        switch ($sport) {
            case 'nba':
                $weights = [
                    'ppg' => 0.30,
                    'rpg' => 0.20,
                    'apg' => 0.20,
                    'fg_pct' => 0.10,
                    'three_pct' => 0.10,
                    'spg' => 0.05,
                    'bpg' => 0.05
                ];
                $maxValues = [
                    'ppg' => 30,
                    'rpg' => 13,
                    'apg' => 10,
                    'fg_pct' => 0.55,
                    'three_pct' => 0.40,
                    'spg' => 2.5,
                    'bpg' => 2.5
                ];
                break;
                
            case 'nfl':
                if (in_array($position, ['QB'])) {
                    $weights = [
                        'tds' => 0.30,
                        'pass_yds' => 0.30,
                        'ints' => 0.20,
                        'completion_pct' => 0.20
                    ];
                } elseif (in_array($position, ['RB', 'WR'])) {
                    $weights = [
                        'tds' => 0.30,
                        'rush_yds' => 0.30,
                        'rec_yds' => 0.20,
                        'yards_per_carry' => 0.20
                    ];
                } else {
                    $weights = ['sacks' => 0.50, 'tackles' => 0.50];
                }
                $maxValues = [
                    'tds' => 3,
                    'pass_yds' => 350,
                    'ints' => 2,
                    'rush_yds' => 120,
                    'rec_yds' => 100,
                    'sacks' => 3,
                    'tackles' => 10
                ];
                break;
                
            case 'soccer':
                if (in_array($position, ['FW', 'ST'])) {
                    $weights = [
                        'goals' => 0.40,
                        'shots' => 0.20,
                        'sot' => 0.20,
                        'key_passes' => 0.20
                    ];
                    $maxValues = ['goals' => 20, 'shots' => 60, 'sot' => 30, 'key_passes' => 40];
                } elseif (in_array($position, ['MF', 'CM', 'AM'])) {
                    $weights = [
                        'assists' => 0.30,
                        'key_passes' => 0.25,
                        'pass_accuracy' => 0.25,
                        'tackles' => 0.20
                    ];
                    $maxValues = ['assists' => 15, 'key_passes' => 40, 'pass_accuracy' => 0.88, 'tackles' => 60];
                } else {
                    $weights = ['tackles' => 0.40, 'interceptions' => 0.30, 'clean_sheets' => 0.30];
                    $maxValues = ['tackles' => 80, 'interceptions' => 40, 'clean_sheets' => 15];
                }
                break;
                
            default:
                return $rating;
        }
        
        // Calculate weighted rating
        $totalWeight = 0;
        $weightedScore = 0;
        
        foreach ($weights as $stat => $weight) {
            if (isset($stats[$stat]) && isset($maxValues[$stat])) {
                $value = $stats[$stat];
                $max = $maxValues[$stat];
                
                if ($max > 0) {
                    // Handle percentage stats
                    if (strpos($stat, '_pct') !== false || $stat === 'fg_pct' || 
                        $stat === 'three_pct' || $stat === 'completion_pct') {
                        $normalized = min(1, $value / $max);
                    } else {
                        $normalized = min(1, $value / $max);
                    }
                    
                    $weightedScore += $normalized * $weight;
                    $totalWeight += $weight;
                }
            }
        }
        
        if ($totalWeight > 0) {
            $rating = 50 + ($weightedScore / $totalWeight) * 50;
        }
        
        return min(100, max(0, $rating));
    }
    
    /**
     * Identify key players
     * 
     * @param string $sport Sport key
     * @param array $homePlayers Home team players
     * @param array $awayPlayers Away team players
     * @return array Key players
     */
    private function identifyKeyPlayers($sport, $homePlayers, $awayPlayers) {
        $keyPlayers = [];
        
        // Combine all players
        $allPlayers = array_merge($homePlayers, $awayPlayers);
        
        // Sort by rating
        usort($allPlayers, function($a, $b) {
            return $b['rating'] - $a['rating'];
        });
        
        // Get top players by position
        $positions = $this->getKeyPositions($sport);
        $positionPlayers = [];
        
        foreach ($positions as $pos) {
            $positionPlayers[$pos] = [];
        }
        
        foreach ($allPlayers as $player) {
            $pos = $player['position'];
            if (isset($positionPlayers[$pos]) && count($positionPlayers[$pos]) < 3) {
                $positionPlayers[$pos][] = $player;
            }
        }
        
        // Build key players list
        foreach ($positions as $pos) {
            if (!empty($positionPlayers[$pos])) {
                $keyPlayers[$pos] = $positionPlayers[$pos];
            }
        }
        
        // Add top overall players
        $keyPlayers['top_overall'] = array_slice($allPlayers, 0, 5);
        
        return $keyPlayers;
    }
    
    /**
     * Get key positions for each sport
     * 
     * @param string $sport Sport key
     * @return array Key positions
     */
    private function getKeyPositions($sport) {
        $positions = [
            'nba' => ['PG', 'SG', 'SF', 'PF', 'C'],
            'nfl' => ['QB', 'RB', 'WR', 'TE', 'DL', 'LB', 'DB'],
            'mlb' => ['P', 'C', '1B', '2B', '3B', 'SS', 'OF', 'DH'],
            'nhl' => ['C', 'LW', 'RW', 'D', 'G'],
            'tennis' => ['Singles'],
            'soccer' => ['GK', 'DF', 'MF', 'FW']
        ];
        
        return isset($positions[$sport]) ? $positions[$sport] : [];
    }
    
    /**
     * Normalize feature values
     * 
     * @param array $features Extracted features
     * @return array Normalized features
     */
    public function normalizeFeatures($features) {
        $normalized = $features;
        
        // Normalize team stats
        foreach (['home', 'away'] as $side) {
            if (isset($features[$side])) {
                $normalized[$side] = $this->normalizeTeamStats(
                    $features[$side]
                );
            }
        }
        
        return $normalized;
    }
    
    /**
     * Normalize team statistics
     * 
     * @param array $teamStats Team statistics
     * @return array Normalized stats
     */
    private function normalizeTeamStats($teamStats) {
        $normalized = $teamStats;
        
        // Normalize numeric values to 0-1 range where appropriate
        $fields = ['avg_points', 'avg_points_allowed', 'avg_yards', 'avg_yards_allowed'];
        
        foreach ($fields as $field) {
            if (isset($normalized[$field])) {
                // For points, typical range is 80-120
                if (strpos($field, 'points') !== false) {
                    $normalized[$field] = ($normalized[$field] - 80) / 40;
                }
                // For yards, typical range is 250-450
                elseif (strpos($field, 'yards') !== false) {
                    $normalized[$field] = ($normalized[$field] - 250) / 200;
                }
                
                $normalized[$field] = max(0, min(1, $normalized[$field]));
            }
        }
        
        return $normalized;
    }
    
    /**
     * Get feature importance weights
     * 
     * @param string $sport Sport key
     * @return array Feature weights
     */
    public function getFeatureWeights($sport) {
        $sport = strtolower($sport);
        
        $weights = [
            'nba' => [
                'avg_points' => 0.25,
                'avg_points_allowed' => 0.20,
                'fg_pct' => 0.15,
                'three_pct' => 0.10,
                'avg_rebounds' => 0.10,
                'avg_assists' => 0.10,
                'avg_steals' => 0.05,
                'avg_blocks' => 0.05
            ],
            'nfl' => [
                'avg_points' => 0.25,
                'avg_points_allowed' => 0.20,
                'avg_yards' => 0.15,
                'avg_yards_allowed' => 0.15,
                'avg_tds' => 0.10,
                'avg_turnovers' => 0.10,
                'avg_sacks' => 0.05
            ],
            'mlb' => [
                'avg_runs' => 0.25,
                'ba' => 0.20,
                'obp' => 0.15,
                'slg' => 0.15,
                'era' => 0.15,
                'avg_hr' => 0.10
            ],
            'nhl' => [
                'avg_goals' => 0.25,
                'avg_goals_allowed' => 0.20,
                'pp_pct' => 0.15,
                'pk_pct' => 0.15,
                'avg_shots' => 0.10,
                'fo_pct' => 0.10,
                'sv_pct' => 0.05
            ],
            'tennis' => [
                'wins' => 0.25,
                'aces' => 0.15,
                'first_serve_pct' => 0.20,
                'first_serve_won_pct' => 0.20,
                'bp_converted_pct' => 0.20
            ],
            'soccer' => [
                'avg_goals' => 0.25,
                'avg_goals_allowed' => 0.20,
                'possession' => 0.15,
                'pass_accuracy' => 0.15,
                'avg_shots' => 0.10,
                'avg_sot' => 0.10,
                'avg_corners' => 0.05
            ]
        ];
        
        return isset($weights[$sport]) ? $weights[$sport] : [];
    }
    
    /**
     * Clear feature cache
     * 
     * @return void
     */
    public function clearCache() {
        $this->cache = [];
    }
}

// ============================================================
// USAGE EXAMPLE (COMMENTED OUT)
// ============================================================
/*
$features = new Features();

$matchData = [
    'home' => [
        'name' => 'Lakers',
        'form' => 'W W L W W',
        'points_for' => 112.5,
        'points_against' => 106.2,
        'field_goal_pct' => 0.482,
        'three_point_pct' => 0.375,
        'rebounds' => 44.2,
        'assists' => 26.8,
        'player_stats' => [
            'points' => 28.5,
            'rebounds' => 10.2,
            'assists' => 8.7,
            'field_goal_pct' => 0.505,
            'three_point_pct' => 0.385
        ]
    ],
    'away' => [
        'name' => 'Celtics',
        'form' => 'W L W W L',
        'points_for' => 110.8,
        'points_against' => 105.5,
        'field_goal_pct' => 0.475,
        'three_point_pct' => 0.365,
        'rebounds' => 43.1,
        'assists' => 25.2,
        'player_stats' => [
            'points' => 26.1,
            'rebounds' => 9.8,
            'assists' => 7.2,
            'field_goal_pct' => 0.485,
            'three_point_pct' => 0.360
        ]
    ],
    'h2h' => [
        'total' => 10,
        'home_wins' => 6,
        'away_wins' => 4,
        'recent' => [
            ['date' => '2024-01-15', 'home_score' => 115, 'away_score' => 108, 'winner' => 'home']
        ]
    ],
    'odds' => [
        'home_odds' => -150,
        'away_odds' => 130
    ]
];

$extractedFeatures = $features->extract('nba', $matchData);
print_r($extractedFeatures);
*/