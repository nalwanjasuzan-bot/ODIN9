<?php
/**
 * ODIN9 - Multi-Sport Analytics Platform
 * Sports Configuration
 * Version: 1.0.0
 * 
 * This file contains comprehensive configuration for all supported sports
 * including mapping, statistics fields, and sport-specific settings.
 */

// ============================================================
// 1. SPORTS MAPPING & CONFIGURATION
// ============================================================

/**
 * Complete sports configuration
 * Each sport includes:
 * - id: Database ID
 * - name: Unique identifier
 * - display_name: Human-readable name
 * - sport_type: team or individual
 * - api_sport_key: Key used in external APIs
 * - stats_fields: Available statistics fields
 * - position_mapping: Sport-specific positions
 * - default_order: Default sorting order
 */
define('SPORTS_CONFIG', [
    'nba' => [
        'id' => 1,
        'name' => 'NBA',
        'display_name' => 'Basketball',
        'sport_type' => 'team',
        'api_sport_key' => 'basketball_nba',
        'icon' => 'basketball.png',
        'color' => '#FDB927',
        'primary_color' => '#552A83',
        'stat_fields' => [
            'team' => [
                'points_for' => ['label' => 'Points For', 'decimal' => 0],
                'points_against' => ['label' => 'Points Against', 'decimal' => 0],
                'avg_points_for' => ['label' => 'Avg Points', 'decimal' => 1],
                'avg_points_against' => ['label' => 'Avg Allowed', 'decimal' => 1],
                'field_goal_pct' => ['label' => 'FG%', 'decimal' => 1, 'suffix' => '%'],
                'three_point_pct' => ['label' => '3PT%', 'decimal' => 1, 'suffix' => '%'],
                'free_throw_pct' => ['label' => 'FT%', 'decimal' => 1, 'suffix' => '%'],
                'rebounds' => ['label' => 'Rebounds', 'decimal' => 0],
                'assists' => ['label' => 'Assists', 'decimal' => 0],
                'steals' => ['label' => 'Steals', 'decimal' => 0],
                'blocks' => ['label' => 'Blocks', 'decimal' => 0]
            ],
            'player' => [
                'points' => ['label' => 'PPG', 'decimal' => 1],
                'rebounds' => ['label' => 'RPG', 'decimal' => 1],
                'assists' => ['label' => 'APG', 'decimal' => 1],
                'field_goal_pct' => ['label' => 'FG%', 'decimal' => 1, 'suffix' => '%'],
                'three_point_pct' => ['label' => '3PT%', 'decimal' => 1, 'suffix' => '%'],
                'free_throw_pct' => ['label' => 'FT%', 'decimal' => 1, 'suffix' => '%'],
                'steals' => ['label' => 'SPG', 'decimal' => 1],
                'blocks' => ['label' => 'BPG', 'decimal' => 1],
                'minutes_played' => ['label' => 'MPG', 'decimal' => 0]
            ]
        ],
        'positions' => [
            'PG' => 'Point Guard',
            'SG' => 'Shooting Guard',
            'SF' => 'Small Forward',
            'PF' => 'Power Forward',
            'C' => 'Center'
        ],
        'periods' => [
            'name' => 'Quarter',
            'count' => 4,
            'length_minutes' => 12
        ],
        'default_order' => 1,
        'is_active' => true
    ],
    
    'nfl' => [
        'id' => 2,
        'name' => 'NFL',
        'display_name' => 'Football',
        'sport_type' => 'team',
        'api_sport_key' => 'americanfootball_nfl',
        'icon' => 'football.png',
        'color' => '#FFB612',
        'primary_color' => '#013369',
        'stat_fields' => [
            'team' => [
                'points_for' => ['label' => 'Points For', 'decimal' => 0],
                'points_against' => ['label' => 'Points Against', 'decimal' => 0],
                'avg_points_for' => ['label' => 'Avg Points', 'decimal' => 1],
                'avg_points_against' => ['label' => 'Avg Allowed', 'decimal' => 1],
                'yards_for' => ['label' => 'Total Yards', 'decimal' => 0],
                'yards_against' => ['label' => 'Yards Allowed', 'decimal' => 0],
                'touchdowns' => ['label' => 'Touchdowns', 'decimal' => 0],
                'turnovers' => ['label' => 'Turnovers', 'decimal' => 0],
                'sacks' => ['label' => 'Sacks', 'decimal' => 0],
                'interceptions' => ['label' => 'Interceptions', 'decimal' => 0]
            ],
            'player' => [
                'touchdowns' => ['label' => 'TD', 'decimal' => 0],
                'interceptions' => ['label' => 'INT', 'decimal' => 0],
                'passing_yards' => ['label' => 'Pass YDS', 'decimal' => 0],
                'rushing_yards' => ['label' => 'Rush YDS', 'decimal' => 0],
                'receiving_yards' => ['label' => 'Rec YDS', 'decimal' => 0],
                'sacks' => ['label' => 'Sacks', 'decimal' => 0],
                'field_goal_pct' => ['label' => 'FG%', 'decimal' => 1, 'suffix' => '%']
            ]
        ],
        'positions' => [
            'QB' => 'Quarterback',
            'RB' => 'Running Back',
            'WR' => 'Wide Receiver',
            'TE' => 'Tight End',
            'OL' => 'Offensive Line',
            'DL' => 'Defensive Line',
            'LB' => 'Linebacker',
            'DB' => 'Defensive Back',
            'K' => 'Kicker',
            'P' => 'Punter'
        ],
        'periods' => [
            'name' => 'Quarter',
            'count' => 4,
            'length_minutes' => 15
        ],
        'default_order' => 2,
        'is_active' => true
    ],
    
    'mlb' => [
        'id' => 3,
        'name' => 'MLB',
        'display_name' => 'Baseball',
        'sport_type' => 'team',
        'api_sport_key' => 'baseball_mlb',
        'icon' => 'baseball.png',
        'color' => '#EF3E42',
        'primary_color' => '#002D72',
        'stat_fields' => [
            'team' => [
                'runs' => ['label' => 'Runs', 'decimal' => 0],
                'hits' => ['label' => 'Hits', 'decimal' => 0],
                'home_runs' => ['label' => 'Home Runs', 'decimal' => 0],
                'avg_runs' => ['label' => 'Avg Runs', 'decimal' => 1],
                'avg_hits' => ['label' => 'Avg Hits', 'decimal' => 1],
                'batting_avg' => ['label' => 'BA', 'decimal' => 3],
                'on_base_pct' => ['label' => 'OBP', 'decimal' => 3],
                'slugging_pct' => ['label' => 'SLG', 'decimal' => 3],
                'era' => ['label' => 'ERA', 'decimal' => 2]
            ],
            'player' => [
                'batting_avg' => ['label' => 'AVG', 'decimal' => 3],
                'home_runs' => ['label' => 'HR', 'decimal' => 0],
                'rbi' => ['label' => 'RBI', 'decimal' => 0],
                'stolen_bases' => ['label' => 'SB', 'decimal' => 0],
                'on_base_pct' => ['label' => 'OBP', 'decimal' => 3],
                'slugging_pct' => ['label' => 'SLG', 'decimal' => 3],
                'era' => ['label' => 'ERA', 'decimal' => 2],
                'wins' => ['label' => 'W', 'decimal' => 0],
                'losses' => ['label' => 'L', 'decimal' => 0],
                'saves' => ['label' => 'SV', 'decimal' => 0]
            ]
        ],
        'positions' => [
            'P' => 'Pitcher',
            'C' => 'Catcher',
            '1B' => 'First Base',
            '2B' => 'Second Base',
            '3B' => 'Third Base',
            'SS' => 'Shortstop',
            'LF' => 'Left Field',
            'CF' => 'Center Field',
            'RF' => 'Right Field',
            'DH' => 'Designated Hitter'
        ],
        'periods' => [
            'name' => 'Inning',
            'count' => 9,
            'length_minutes' => null // Variable length
        ],
        'default_order' => 3,
        'is_active' => true
    ],
    
    'nhl' => [
        'id' => 4,
        'name' => 'NHL',
        'display_name' => 'Hockey',
        'sport_type' => 'team',
        'api_sport_key' => 'icehockey_nhl',
        'icon' => 'hockey.png',
        'color' => '#236192',
        'primary_color' => '#6F263D',
        'stat_fields' => [
            'team' => [
                'goals_for' => ['label' => 'Goals For', 'decimal' => 0],
                'goals_against' => ['label' => 'Goals Against', 'decimal' => 0],
                'avg_goals_for' => ['label' => 'Avg Goals', 'decimal' => 1],
                'avg_goals_against' => ['label' => 'Avg Allowed', 'decimal' => 1],
                'shots_for' => ['label' => 'Shots For', 'decimal' => 0],
                'shots_against' => ['label' => 'Shots Against', 'decimal' => 0],
                'power_play_pct' => ['label' => 'PP%', 'decimal' => 1, 'suffix' => '%'],
                'penalty_kill_pct' => ['label' => 'PK%', 'decimal' => 1, 'suffix' => '%'],
                'faceoff_pct' => ['label' => 'FO%', 'decimal' => 1, 'suffix' => '%']
            ],
            'player' => [
                'goals' => ['label' => 'G', 'decimal' => 0],
                'assists' => ['label' => 'A', 'decimal' => 0],
                'points' => ['label' => 'PTS', 'decimal' => 0],
                'plus_minus' => ['label' => '+/-', 'decimal' => 0],
                'penalty_minutes' => ['label' => 'PIM', 'decimal' => 0],
                'shots' => ['label' => 'SOG', 'decimal' => 0],
                'shooting_pct' => ['label' => 'SH%', 'decimal' => 1, 'suffix' => '%'],
                'saves' => ['label' => 'SV', 'decimal' => 0],
                'save_pct' => ['label' => 'SV%', 'decimal' => 3],
                'goals_against_avg' => ['label' => 'GAA', 'decimal' => 2]
            ]
        ],
        'positions' => [
            'C' => 'Center',
            'LW' => 'Left Wing',
            'RW' => 'Right Wing',
            'D' => 'Defenseman',
            'G' => 'Goalie'
        ],
        'periods' => [
            'name' => 'Period',
            'count' => 3,
            'length_minutes' => 20
        ],
        'default_order' => 4,
        'is_active' => true
    ],
    
    'tennis' => [
        'id' => 5,
        'name' => 'Tennis',
        'display_name' => 'Tennis',
        'sport_type' => 'individual',
        'api_sport_key' => 'tennis_atp',
        'icon' => 'tennis.png',
        'color' => '#CFF03B',
        'primary_color' => '#2D7D46',
        'stat_fields' => [
            'player' => [
                'wins' => ['label' => 'Wins', 'decimal' => 0],
                'losses' => ['label' => 'Losses', 'decimal' => 0],
                'aces' => ['label' => 'Aces', 'decimal' => 0],
                'double_faults' => ['label' => 'Double Faults', 'decimal' => 0],
                'first_serve_pct' => ['label' => '1st Serve%', 'decimal' => 1, 'suffix' => '%'],
                'first_serve_won_pct' => ['label' => '1st Serve Won%', 'decimal' => 1, 'suffix' => '%'],
                'second_serve_won_pct' => ['label' => '2nd Serve Won%', 'decimal' => 1, 'suffix' => '%'],
                'break_points_saved_pct' => ['label' => 'BP Saved%', 'decimal' => 1, 'suffix' => '%'],
                'break_points_converted_pct' => ['label' => 'BP Converted%', 'decimal' => 1, 'suffix' => '%']
            ]
        ],
        'positions' => [],
        'periods' => [
            'name' => 'Set',
            'count' => null, // Variable
            'length_minutes' => null // Variable
        ],
        'default_order' => 5,
        'is_active' => true
    ],
    
    'soccer' => [
        'id' => 6,
        'name' => 'Soccer',
        'display_name' => 'Soccer',
        'sport_type' => 'team',
        'api_sport_key' => 'soccer_epl',
        'icon' => 'soccer.png',
        'color' => '#00B2A9',
        'primary_color' => '#C8102E',
        'stat_fields' => [
            'team' => [
                'goals_for' => ['label' => 'Goals For', 'decimal' => 0],
                'goals_against' => ['label' => 'Goals Against', 'decimal' => 0],
                'avg_goals_for' => ['label' => 'Avg Goals', 'decimal' => 1],
                'avg_goals_against' => ['label' => 'Avg Allowed', 'decimal' => 1],
                'shots' => ['label' => 'Shots', 'decimal' => 0],
                'shots_on_target' => ['label' => 'Shots on Target', 'decimal' => 0],
                'possession_pct' => ['label' => 'Possession%', 'decimal' => 1, 'suffix' => '%'],
                'pass_accuracy_pct' => ['label' => 'Pass Accuracy%', 'decimal' => 1, 'suffix' => '%'],
                'corners' => ['label' => 'Corners', 'decimal' => 0],
                'yellow_cards' => ['label' => 'Yellow Cards', 'decimal' => 0],
                'red_cards' => ['label' => 'Red Cards', 'decimal' => 0]
            ],
            'player' => [
                'goals' => ['label' => 'Goals', 'decimal' => 0],
                'assists' => ['label' => 'Assists', 'decimal' => 0],
                'shots' => ['label' => 'Shots', 'decimal' => 0],
                'shots_on_target' => ['label' => 'Shots on Target', 'decimal' => 0],
                'pass_accuracy_pct' => ['label' => 'Pass%', 'decimal' => 1, 'suffix' => '%'],
                'key_passes' => ['label' => 'Key Passes', 'decimal' => 0],
                'tackles' => ['label' => 'Tackles', 'decimal' => 0],
                'interceptions' => ['label' => 'Interceptions', 'decimal' => 0],
                'yellow_cards' => ['label' => 'Yellow Cards', 'decimal' => 0],
                'red_cards' => ['label' => 'Red Cards', 'decimal' => 0],
                'saves' => ['label' => 'Saves', 'decimal' => 0],
                'clean_sheets' => ['label' => 'Clean Sheets', 'decimal' => 0]
            ]
        ],
        'positions' => [
            'GK' => 'Goalkeeper',
            'DF' => 'Defender',
            'MF' => 'Midfielder',
            'FW' => 'Forward',
            'CB' => 'Center Back',
            'FB' => 'Full Back',
            'CM' => 'Center Midfielder',
            'DM' => 'Defensive Midfielder',
            'AM' => 'Attacking Midfielder',
            'CF' => 'Center Forward',
            'ST' => 'Striker',
            'LW' => 'Left Winger',
            'RW' => 'Right Winger'
        ],
        'periods' => [
            'name' => 'Half',
            'count' => 2,
            'length_minutes' => 45
        ],
        'default_order' => 6,
        'is_active' => true
    ]
]);

// ============================================================
// 2. SPORT HELPER FUNCTIONS
// ============================================================

/**
 * Get all active sports
 * 
 * @return array
 */
function getActiveSports() {
    $sports = [];
    foreach (SPORTS_CONFIG as $key => $sport) {
        if ($sport['is_active']) {
            $sports[$key] = $sport;
        }
    }
    return $sports;
}

/**
 * Get sport configuration by key
 * 
 * @param string $key Sport identifier (e.g., 'nba', 'nfl')
 * @return array|null
 */
function getSportConfig($key) {
    $key = strtolower($key);
    return isset(SPORTS_CONFIG[$key]) ? SPORTS_CONFIG[$key] : null;
}

/**
 * Get sport configuration by database ID
 * 
 * @param int $id Sport database ID
 * @return array|null
 */
function getSportConfigById($id) {
    foreach (SPORTS_CONFIG as $key => $sport) {
        if ($sport['id'] == $id) {
            return $sport;
        }
    }
    return null;
}

/**
 * Get sport key by database ID
 * 
 * @param int $id Sport database ID
 * @return string|null
 */
function getSportKeyById($id) {
    foreach (SPORTS_CONFIG as $key => $sport) {
        if ($sport['id'] == $id) {
            return $key;
        }
    }
    return null;
}

/**
 * Get sport display name by key
 * 
 * @param string $key Sport identifier
 * @return string|null
 */
function getSportDisplayName($key) {
    $config = getSportConfig($key);
    return $config ? $config['display_name'] : null;
}

/**
 * Get sport icon path
 * 
 * @param string $key Sport identifier
 * @return string|null
 */
function getSportIcon($key) {
    $config = getSportConfig($key);
    return $config ? SPORT_IMAGES_URL . '/' . $config['icon'] : null;
}

/**
 * Get sport primary color
 * 
 * @param string $key Sport identifier
 * @return string|null
 */
function getSportColor($key) {
    $config = getSportConfig($key);
    return $config ? $config['primary_color'] : null;
}

/**
 * Get sport statistics fields
 * 
 * @param string $key Sport identifier
 * @param string $type 'team' or 'player'
 * @return array
 */
function getSportStatFields($key, $type = 'team') {
    $config = getSportConfig($key);
    if (!$config || !isset($config['stat_fields'][$type])) {
        return [];
    }
    return $config['stat_fields'][$type];
}

/**
 * Get sport positions
 * 
 * @param string $key Sport identifier
 * @return array
 */
function getSportPositions($key) {
    $config = getSportConfig($key);
    return $config ? $config['positions'] : [];
}

/**
 * Get sport period configuration
 * 
 * @param string $key Sport identifier
 * @return array|null
 */
function getSportPeriods($key) {
    $config = getSportConfig($key);
    return $config ? $config['periods'] : null;
}

/**
 * Get sport API key for external API
 * 
 * @param string $key Sport identifier
 * @return string|null
 */
function getSportApiKey($key) {
    $config = getSportConfig($key);
    return $config ? $config['api_sport_key'] : null;
}

/**
 * Format sport-specific stat value
 * 
 * @param string $key Sport identifier
 * @param string $stat_name Stat field name
 * @param float $value Stat value
 * @param string $type 'team' or 'player'
 * @return string
 */
function formatSportStat($key, $stat_name, $value, $type = 'team') {
    $fields = getSportStatFields($key, $type);
    
    if (!isset($fields[$stat_name])) {
        return (string)$value;
    }
    
    $field = $fields[$stat_name];
    $formatted = number_format($value, $field['decimal']);
    
    if (isset($field['suffix'])) {
        $formatted .= $field['suffix'];
    }
    
    return $formatted;
}

/**
 * Get sport stat label
 * 
 * @param string $key Sport identifier
 * @param string $stat_name Stat field name
 * @param string $type 'team' or 'player'
 * @return string
 */
function getSportStatLabel($key, $stat_name, $type = 'team') {
    $fields = getSportStatFields($key, $type);
    
    if (!isset($fields[$stat_name])) {
        return ucwords(str_replace('_', ' ', $stat_name));
    }
    
    return $fields[$stat_name]['label'];
}

/**
 * Validate sport key
 * 
 * @param string $key Sport identifier
 * @return bool
 */
function isValidSport($key) {
    return isset(SPORTS_CONFIG[strtolower($key)]);
}

/**
 * Get sport options for dropdown/select
 * 
 * @param bool $include_all Include 'All Sports' option
 * @return array
 */
function getSportOptions($include_all = true) {
    $options = [];
    
    if ($include_all) {
        $options['all'] = 'All Sports';
    }
    
    foreach (getActiveSports() as $key => $sport) {
        $options[$key] = $sport['display_name'];
    }
    
    return $options;
}

/**
 * Get sport by API key
 * 
 * @param string $apiKey API sport key
 * @return array|null
 */
function getSportByApiKey($apiKey) {
    foreach (SPORTS_CONFIG as $key => $sport) {
        if ($sport['api_sport_key'] == $apiKey) {
            return $sport;
        }
    }
    return null;
}

/**
 * Get all sport keys
 * 
 * @param bool $active_only Only active sports
 * @return array
 */
function getSportKeys($active_only = true) {
    if ($active_only) {
        return array_keys(getActiveSports());
    }
    return array_keys(SPORTS_CONFIG);
}

/**
 * Map sport key to team sport type
 * 
 * @param string $key Sport identifier
 * @return string 'team' or 'individual'
 */
function getSportType($key) {
    $config = getSportConfig($key);
    return $config ? $config['sport_type'] : 'team';
}

// ============================================================
// END OF SPORTS CONFIGURATION
// ============================================================