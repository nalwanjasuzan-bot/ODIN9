<?php
/**
 * ODIN9 - Multi-Sport Analytics Platform
 * Sport-Specific Helper Functions
 * Version: 1.0.0
 * 
 * This file contains helper functions for sport-specific operations
 * across all supported sports (NBA, NFL, MLB, NHL, Tennis, Soccer).
 */

// ============================================================
// 1. SPORT-SPECIFIC DATA FORMATTING
// ============================================================

/**
 * Format sport-specific score display
 * 
 * @param string $sport Sport key (nba, nfl, mlb, nhl, tennis, soccer)
 * @param int $homeScore Home/Player 1 score
 * @param int $awayScore Away/Player 2 score
 * @param string $period Current period/quarter
 * @param string $time Time remaining
 * @return string Formatted score display
 */
function formatSportScore($sport, $homeScore, $awayScore, $period = null, $time = null) {
    $sport = strtolower($sport);
    $scoreDisplay = '';
    
    switch ($sport) {
        case 'nba':
        case 'nfl':
            $scoreDisplay = "{$homeScore} - {$awayScore}";
            if ($period) {
                $scoreDisplay .= " (Q{$period})";
            }
            if ($time) {
                $scoreDisplay .= " {$time}";
            }
            break;
            
        case 'mlb':
            $scoreDisplay = "{$homeScore} - {$awayScore}";
            if ($period) {
                $scoreDisplay .= " ({$period})";
            }
            if ($time) {
                $scoreDisplay .= " {$time}";
            }
            break;
            
        case 'nhl':
            $scoreDisplay = "{$homeScore} - {$awayScore}";
            if ($period) {
                $periodNames = ['1st', '2nd', '3rd'];
                $periodIndex = (int)$period - 1;
                if (isset($periodNames[$periodIndex])) {
                    $scoreDisplay .= " ({$periodNames[$periodIndex]} Period)";
                }
            }
            if ($time) {
                $scoreDisplay .= " {$time}";
            }
            break;
            
        case 'tennis':
            $scoreDisplay = "{$homeScore} - {$awayScore}";
            if ($period) {
                $scoreDisplay .= " (Set {$period})";
            }
            break;
            
        case 'soccer':
            $scoreDisplay = "{$homeScore} - {$awayScore}";
            if ($period === '1') {
                $scoreDisplay .= " (1st Half)";
            } elseif ($period === '2') {
                $scoreDisplay .= " (2nd Half)";
            }
            if ($time) {
                $scoreDisplay .= " +{$time}'";
            }
            break;
            
        default:
            $scoreDisplay = "{$homeScore} - {$awayScore}";
    }
    
    return $scoreDisplay;
}

/**
 * Format player statistics based on sport
 * 
 * @param string $sport Sport key
 * @param array $stats Player statistics array
 * @return array Formatted statistics with labels
 */
function formatPlayerStats($sport, $stats) {
    $sport = strtolower($sport);
    $formatted = [];
    
    switch ($sport) {
        case 'nba':
            $mapping = [
                'points' => 'PTS',
                'rebounds' => 'REB',
                'assists' => 'AST',
                'steals' => 'STL',
                'blocks' => 'BLK',
                'field_goal_pct' => 'FG%',
                'three_point_pct' => '3PT%',
                'free_throw_pct' => 'FT%',
                'minutes_played' => 'MIN'
            ];
            foreach ($mapping as $key => $label) {
                if (isset($stats[$key])) {
                    $formatted[$label] = $stats[$key];
                }
            }
            break;
            
        case 'nfl':
            $mapping = [
                'touchdowns' => 'TD',
                'interceptions' => 'INT',
                'passing_yards' => 'YDS',
                'rushing_yards' => 'RUSH',
                'receiving_yards' => 'REC',
                'sacks' => 'SACK',
                'field_goal_pct' => 'FG%'
            ];
            foreach ($mapping as $key => $label) {
                if (isset($stats[$key])) {
                    $formatted[$label] = $stats[$key];
                }
            }
            break;
            
        case 'mlb':
            $mapping = [
                'batting_avg' => 'AVG',
                'home_runs' => 'HR',
                'rbi' => 'RBI',
                'stolen_bases' => 'SB',
                'on_base_pct' => 'OBP',
                'slugging_pct' => 'SLG',
                'era' => 'ERA',
                'wins' => 'W',
                'losses' => 'L',
                'saves' => 'SV'
            ];
            foreach ($mapping as $key => $label) {
                if (isset($stats[$key])) {
                    $formatted[$label] = $stats[$key];
                }
            }
            break;
            
        case 'nhl':
            $mapping = [
                'goals' => 'G',
                'assists' => 'A',
                'points' => 'PTS',
                'plus_minus' => '+/-',
                'penalty_minutes' => 'PIM',
                'shots' => 'SOG',
                'shooting_pct' => 'SH%',
                'saves' => 'SV',
                'save_pct' => 'SV%',
                'goals_against_avg' => 'GAA'
            ];
            foreach ($mapping as $key => $label) {
                if (isset($stats[$key])) {
                    $formatted[$label] = $stats[$key];
                }
            }
            break;
            
        case 'tennis':
            $mapping = [
                'wins' => 'W',
                'losses' => 'L',
                'aces' => 'ACES',
                'double_faults' => 'DF',
                'first_serve_pct' => '1st%',
                'first_serve_won_pct' => '1stW%',
                'second_serve_won_pct' => '2ndW%',
                'break_points_saved_pct' => 'BPS%',
                'break_points_converted_pct' => 'BPC%'
            ];
            foreach ($mapping as $key => $label) {
                if (isset($stats[$key])) {
                    $formatted[$label] = $stats[$key];
                }
            }
            break;
            
        case 'soccer':
            $mapping = [
                'goals' => 'G',
                'assists' => 'A',
                'shots' => 'SH',
                'shots_on_target' => 'SoT',
                'pass_accuracy_pct' => 'PASS%',
                'key_passes' => 'KP',
                'tackles' => 'TAC',
                'interceptions' => 'INT',
                'yellow_cards' => 'YC',
                'red_cards' => 'RC',
                'saves' => 'SV',
                'clean_sheets' => 'CS'
            ];
            foreach ($mapping as $key => $label) {
                if (isset($stats[$key])) {
                    $formatted[$label] = $stats[$key];
                }
            }
            break;
    }
    
    return $formatted;
}

/**
 * Format team statistics based on sport
 * 
 * @param string $sport Sport key
 * @param array $stats Team statistics array
 * @return array Formatted statistics with labels
 */
function formatTeamStats($sport, $stats) {
    $sport = strtolower($sport);
    $formatted = [];
    
    switch ($sport) {
        case 'nba':
            $mapping = [
                'points_for' => 'PTS',
                'points_against' => 'PA',
                'avg_points_for' => 'PPG',
                'avg_points_against' => 'OPPG',
                'field_goal_pct' => 'FG%',
                'three_point_pct' => '3PT%',
                'free_throw_pct' => 'FT%',
                'rebounds' => 'REB',
                'assists' => 'AST',
                'steals' => 'STL',
                'blocks' => 'BLK'
            ];
            foreach ($mapping as $key => $label) {
                if (isset($stats[$key])) {
                    $formatted[$label] = $stats[$key];
                }
            }
            break;
            
        case 'nfl':
            $mapping = [
                'points_for' => 'PTS',
                'points_against' => 'PA',
                'avg_points_for' => 'PPG',
                'avg_points_against' => 'OPPG',
                'yards_for' => 'YDS',
                'yards_against' => 'OYD',
                'touchdowns' => 'TD',
                'turnovers' => 'TO',
                'sacks' => 'SACK',
                'interceptions' => 'INT'
            ];
            foreach ($mapping as $key => $label) {
                if (isset($stats[$key])) {
                    $formatted[$label] = $stats[$key];
                }
            }
            break;
            
        case 'mlb':
            $mapping = [
                'runs' => 'R',
                'hits' => 'H',
                'home_runs' => 'HR',
                'avg_runs' => 'RPG',
                'avg_hits' => 'HPG',
                'batting_avg' => 'BA',
                'on_base_pct' => 'OBP',
                'slugging_pct' => 'SLG',
                'era' => 'ERA'
            ];
            foreach ($mapping as $key => $label) {
                if (isset($stats[$key])) {
                    $formatted[$label] = $stats[$key];
                }
            }
            break;
            
        case 'nhl':
            $mapping = [
                'goals_for' => 'GF',
                'goals_against' => 'GA',
                'avg_goals_for' => 'GPG',
                'avg_goals_against' => 'OGPG',
                'shots_for' => 'SOG',
                'shots_against' => 'OSOG',
                'power_play_pct' => 'PP%',
                'penalty_kill_pct' => 'PK%',
                'faceoff_pct' => 'FO%'
            ];
            foreach ($mapping as $key => $label) {
                if (isset($stats[$key])) {
                    $formatted[$label] = $stats[$key];
                }
            }
            break;
            
        case 'soccer':
            $mapping = [
                'goals_for' => 'GF',
                'goals_against' => 'GA',
                'avg_goals_for' => 'GPG',
                'avg_goals_against' => 'OGPG',
                'shots' => 'SH',
                'shots_on_target' => 'SoT',
                'possession_pct' => 'POS%',
                'pass_accuracy_pct' => 'PASS%',
                'corners' => 'COR',
                'yellow_cards' => 'YC',
                'red_cards' => 'RC'
            ];
            foreach ($mapping as $key => $label) {
                if (isset($stats[$key])) {
                    $formatted[$label] = $stats[$key];
                }
            }
            break;
    }
    
    return $formatted;
}

// ============================================================
// 2. SPORT-SPECIFIC PREDICTION HELPERS
// ============================================================

/**
 * Get sport-specific prediction factors
 * 
 * @param string $sport Sport key
 * @param array $matchData Match data
 * @return array Prediction factors
 */
function getSportPredictionFactors($sport, $matchData) {
    $sport = strtolower($sport);
    $factors = [];
    
    switch ($sport) {
        case 'nba':
            $factors = [
                'home_advantage' => isset($matchData['home_win_pct']) ? $matchData['home_win_pct'] : 0.55,
                'recent_form' => isset($matchData['form']) ? calculateFormScore($matchData['form']) : 0.5,
                'head_to_head' => isset($matchData['h2h']) ? $matchData['h2h'] : 0.5,
                'key_player_status' => isset($matchData['injuries']) ? 0.8 : 1.0,
                'rest_days' => isset($matchData['rest_days']) ? $matchData['rest_days'] : 1,
                'offensive_rating' => isset($matchData['off_rating']) ? $matchData['off_rating'] : 0.5,
                'defensive_rating' => isset($matchData['def_rating']) ? $matchData['def_rating'] : 0.5
            ];
            break;
            
        case 'nfl':
            $factors = [
                'home_advantage' => isset($matchData['home_win_pct']) ? $matchData['home_win_pct'] : 0.57,
                'recent_form' => isset($matchData['form']) ? calculateFormScore($matchData['form']) : 0.5,
                'head_to_head' => isset($matchData['h2h']) ? $matchData['h2h'] : 0.5,
                'key_player_status' => isset($matchData['injuries']) ? 0.8 : 1.0,
                'weather' => isset($matchData['weather']) ? $matchData['weather'] : 1.0,
                'offensive_ranking' => isset($matchData['off_rank']) ? $matchData['off_rank'] : 16,
                'defensive_ranking' => isset($matchData['def_rank']) ? $matchData['def_rank'] : 16
            ];
            break;
            
        case 'mlb':
            $factors = [
                'home_advantage' => isset($matchData['home_win_pct']) ? $matchData['home_win_pct'] : 0.54,
                'recent_form' => isset($matchData['form']) ? calculateFormScore($matchData['form']) : 0.5,
                'head_to_head' => isset($matchData['h2h']) ? $matchData['h2h'] : 0.5,
                'starting_pitcher' => isset($matchData['pitcher_era']) ? 1 - ($matchData['pitcher_era'] / 6) : 0.5,
                'bullpen_era' => isset($matchData['bullpen_era']) ? 1 - ($matchData['bullpen_era'] / 5) : 0.5,
                'team_batting_avg' => isset($matchData['batting_avg']) ? $matchData['batting_avg'] : 0.250
            ];
            break;
            
        case 'nhl':
            $factors = [
                'home_advantage' => isset($matchData['home_win_pct']) ? $matchData['home_win_pct'] : 0.55,
                'recent_form' => isset($matchData['form']) ? calculateFormScore($matchData['form']) : 0.5,
                'head_to_head' => isset($matchData['h2h']) ? $matchData['h2h'] : 0.5,
                'power_play_pct' => isset($matchData['pp_pct']) ? $matchData['pp_pct'] : 0.2,
                'penalty_kill_pct' => isset($matchData['pk_pct']) ? $matchData['pk_pct'] : 0.8,
                'goaltender_sv_pct' => isset($matchData['sv_pct']) ? $matchData['sv_pct'] : 0.9
            ];
            break;
            
        case 'tennis':
            $factors = [
                'surface_advantage' => isset($matchData['surface']) ? getSurfaceAdvantage($matchData['surface']) : 0.5,
                'recent_form' => isset($matchData['form']) ? calculateFormScore($matchData['form']) : 0.5,
                'head_to_head' => isset($matchData['h2h']) ? $matchData['h2h'] : 0.5,
                'ranking' => isset($matchData['rank']) ? calculateRankingScore($matchData['rank']) : 0.5,
                'surface_win_pct' => isset($matchData['surface_win_pct']) ? $matchData['surface_win_pct'] : 0.5
            ];
            break;
            
        case 'soccer':
            $factors = [
                'home_advantage' => isset($matchData['home_win_pct']) ? $matchData['home_win_pct'] : 0.55,
                'recent_form' => isset($matchData['form']) ? calculateFormScore($matchData['form']) : 0.5,
                'head_to_head' => isset($matchData['h2h']) ? $matchData['h2h'] : 0.5,
                'key_player_status' => isset($matchData['injuries']) ? 0.8 : 1.0,
                'goals_scored_avg' => isset($matchData['goals_scored']) ? $matchData['goals_scored'] / 2 : 0.5,
                'goals_conceded_avg' => isset($matchData['goals_conceded']) ? 1 - ($matchData['goals_conceded'] / 2) : 0.5,
                'possession_avg' => isset($matchData['possession']) ? $matchData['possession'] / 100 : 0.5
            ];
            break;
    }
    
    return $factors;
}

// ============================================================
// 3. SPORT-SPECIFIC STATISTICS HELPERS
// ============================================================

/**
 * Calculate form score from win/loss string
 * 
 * @param string $form Form string (e.g., "W W L W W")
 * @return float Score between 0 and 1
 */
function calculateFormScore($form) {
    if (empty($form)) {
        return 0.5;
    }
    
    $results = preg_split('/\s+/', $form);
    $total = count($results);
    if ($total === 0) {
        return 0.5;
    }
    
    $weightedScore = 0;
    $weight = 1.0;
    $decay = 0.9;
    
    // Process from most recent to oldest
    foreach (array_reverse($results) as $result) {
        if (strtoupper($result) === 'W') {
            $weightedScore += $weight;
        } elseif (strtoupper($result) === 'D') {
            $weightedScore += $weight * 0.5;
        }
        $weight *= $decay;
    }
    
    $maxPossible = array_sum(array_map(function($i) use ($decay) {
        return pow($decay, $i);
    }, range(0, $total - 1)));
    
    return $weightedScore / $maxPossible;
}

/**
 * Calculate ranking score (higher rank = better score)
 * 
 * @param int $rank Ranking position
 * @param int $total Total ranked entities
 * @return float Score between 0 and 1
 */
function calculateRankingScore($rank, $total = 100) {
    if ($rank <= 0) {
        return 1.0;
    }
    return 1 - (($rank - 1) / $total);
}

/**
 * Get surface advantage for tennis
 * 
 * @param string $surface Surface type (clay, grass, hard)
 * @return float Advantage factor
 */
function getSurfaceAdvantage($surface) {
    $surfaceFactors = [
        'clay' => [
            'clay' => 0.55,
            'grass' => 0.35,
            'hard' => 0.45
        ],
        'grass' => [
            'clay' => 0.30,
            'grass' => 0.55,
            'hard' => 0.45
        ],
        'hard' => [
            'clay' => 0.40,
            'grass' => 0.40,
            'hard' => 0.55
        ]
    ];
    
    $surface = strtolower($surface);
    if (isset($surfaceFactors[$surface])) {
        return $surfaceFactors[$surface];
    }
    
    return ['clay' => 0.5, 'grass' => 0.5, 'hard' => 0.5];
}

// ============================================================
// 4. SPORT-SPECIFIC LEAGUE HELPERS
// ============================================================

/**
 * Get sport-specific league ID
 * 
 * @param string $sport Sport key
 * @param string $league League name (optional)
 * @return int|null League ID
 */
function getSportLeagueId($sport, $league = null) {
    $sport = strtolower($sport);
    $leagues = [
        'nba' => 1,
        'nfl' => 2,
        'mlb' => 3,
        'nhl' => 4,
        'tennis' => 5, // ATP
        'tennis_wta' => 6, // WTA
        'soccer' => 7, // Premier League
        'soccer_la_liga' => 8,
        'soccer_bundesliga' => 9,
        'soccer_serie_a' => 10,
        'soccer_ligue_1' => 11,
        'soccer_mls' => 12
    ];
    
    if ($league && isset($leagues[$sport . '_' . $league])) {
        return $leagues[$sport . '_' . $league];
    }
    
    return isset($leagues[$sport]) ? $leagues[$sport] : null;
}

// ============================================================
// 5. SPORT-SPECIFIC ICON HELPERS
// ============================================================

/**
 * Get sport icon class for Font Awesome
 * 
 * @param string $sport Sport key
 * @return string Font Awesome icon class
 */
function getSportIconClass($sport) {
    $sport = strtolower($sport);
    $icons = [
        'nba' => 'fa-basketball',
        'nfl' => 'fa-football',
        'mlb' => 'fa-baseball',
        'nhl' => 'fa-hockey-puck',
        'tennis' => 'fa-tennis-ball',
        'soccer' => 'fa-futbol'
    ];
    
    return isset($icons[$sport]) ? 'fas ' . $icons[$sport] : 'fas fa-trophy';
}

/**
 * Get sport color scheme
 * 
 * @param string $sport Sport key
 * @return array Color scheme [primary, secondary, accent]
 */
function getSportColors($sport) {
    $sport = strtolower($sport);
    $colors = [
        'nba' => ['#552A83', '#FDB927', '#c8f064'],
        'nfl' => ['#013369', '#FFB612', '#c8f064'],
        'mlb' => ['#002D72', '#EF3E42', '#c8f064'],
        'nhl' => ['#6F263D', '#236192', '#c8f064'],
        'tennis' => ['#2D7D46', '#CFF03B', '#c8f064'],
        'soccer' => ['#C8102E', '#00B2A9', '#c8f064']
    ];
    
    return isset($colors[$sport]) ? $colors[$sport] : ['#2D3748', '#4A5568', '#c8f064'];
}

// ============================================================
// 6. SPORT-SPECIFIC BETTING HELPERS
// ============================================================

/**
 * Get sport-specific betting markets
 * 
 * @param string $sport Sport key
 * @return array Available betting markets
 */
function getSportBettingMarkets($sport) {
    $sport = strtolower($sport);
    $markets = [
        'nba' => ['moneyline', 'spread', 'total', 'player_props', 'team_props'],
        'nfl' => ['moneyline', 'spread', 'total', 'player_props', 'team_props', 'futures'],
        'mlb' => ['moneyline', 'run_line', 'total', 'player_props', 'team_props'],
        'nhl' => ['moneyline', 'puck_line', 'total', 'player_props', 'team_props'],
        'tennis' => ['moneyline', 'set_handicap', 'total_games', 'player_props'],
        'soccer' => ['moneyline', 'spread', 'total', 'draw_no_bet', 'double_chance', 'both_teams_to_score']
    ];
    
    return isset($markets[$sport]) ? $markets[$sport] : ['moneyline'];
}

/**
 * Validate betting market for sport
 * 
 * @param string $sport Sport key
 * @param string $market Betting market
 * @return bool
 */
function isValidBettingMarket($sport, $market) {
    $validMarkets = getSportBettingMarkets($sport);
    return in_array($market, $validMarkets);
}

// ============================================================
// 7. SPORT-SPECIFIC TIME HELPERS
// ============================================================

/**
 * Format sport-specific time
 * 
 * @param string $sport Sport key
 * @param int $minutes Minutes remaining
 * @param string $period Current period
 * @return string Formatted time
 */
function formatSportTime($sport, $minutes, $period = null) {
    $sport = strtolower($sport);
    
    if ($minutes === null || $minutes < 0) {
        return '--:--';
    }
    
    $mins = floor($minutes);
    $secs = round(($minutes - $mins) * 60);
    
    $time = sprintf('%02d:%02d', $mins, $secs);
    
    switch ($sport) {
        case 'nba':
        case 'nfl':
            if ($period === 'Q4' && $mins < 1) {
                return $time . ' ⏱';
            }
            return $time;
            
        case 'mlb':
            return $time;
            
        case 'nhl':
            if ($period && $mins < 1) {
                return $time . ' 🔥';
            }
            return $time;
            
        case 'soccer':
            if ($mins > 0) {
                return $mins . "'+" . $secs;
            }
            return $time;
            
        case 'tennis':
            return $time;
            
        default:
            return $time;
    }
}

// ============================================================
// 8. SPORT-SPECIFIC VALIDATION
// ============================================================

/**
 * Validate sport-specific data
 * 
 * @param string $sport Sport key
 * @param string $field Field name
 * @param mixed $value Field value
 * @return bool
 */
function validateSportData($sport, $field, $value) {
    $sport = strtolower($sport);
    $validators = [
        'nba' => [
            'jersey_number' => function($v) { return is_numeric($v) && $v >= 0 && $v <= 99; },
            'height_cm' => function($v) { return is_numeric($v) && $v >= 150 && $v <= 240; },
            'weight_kg' => function($v) { return is_numeric($v) && $v >= 60 && $v <= 160; }
        ],
        'nfl' => [
            'jersey_number' => function($v) { return is_numeric($v) && $v >= 0 && $v <= 99; },
            'height_cm' => function($v) { return is_numeric($v) && $v >= 160 && $v <= 210; },
            'weight_kg' => function($v) { return is_numeric($v) && $v >= 70 && $v <= 170; }
        ],
        'mlb' => [
            'jersey_number' => function($v) { return is_numeric($v) && $v >= 0 && $v <= 99; },
            'height_cm' => function($v) { return is_numeric($v) && $v >= 160 && $v <= 210; },
            'weight_kg' => function($v) { return is_numeric($v) && $v >= 65 && $v <= 140; }
        ],
        'nhl' => [
            'jersey_number' => function($v) { return is_numeric($v) && $v >= 0 && $v <= 99; },
            'height_cm' => function($v) { return is_numeric($v) && $v >= 160 && $v <= 210; },
            'weight_kg' => function($v) { return is_numeric($v) && $v >= 65 && $v <= 120; }
        ],
        'soccer' => [
            'jersey_number' => function($v) { return is_numeric($v) && $v >= 0 && $v <= 99; },
            'height_cm' => function($v) { return is_numeric($v) && $v >= 150 && $v <= 210; },
            'weight_kg' => function($v) { return is_numeric($v) && $v >= 55 && $v <= 100; }
        ]
    ];
    
    if (!isset($validators[$sport]) || !isset($validators[$sport][$field])) {
        return true; // No validation for this field
    }
    
    return $validators[$sport][$field]($value);
}

// ============================================================
// END OF SPORTS HELPER
// ============================================================