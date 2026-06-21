<?php
/**
 * ODIN9 - Multi-Sport Analytics Platform
 * Statistic Model
 * Version: 1.0.0
 * 
 * This file contains the Statistic model class for database operations
 * handling both team and player statistics.
 */

class Statistic {
    
    /**
     * @var PDO Database connection
     */
    private $db;
    
    /**
     * @var int Statistic ID
     */
    public $id;
    
    /**
     * @var int Team ID (for team stats)
     */
    public $team_id;
    
    /**
     * @var int Player ID (for player stats)
     */
    public $player_id;
    
    /**
     * @var int Sport ID
     */
    public $sport_id;
    
    /**
     * @var string Season
     */
    public $season;
    
    // Team Statistics Fields
    /**
     * @var int Games played
     */
    public $games_played;
    
    /**
     * @var int Wins
     */
    public $wins;
    
    /**
     * @var int Losses
     */
    public $losses;
    
    /**
     * @var int Ties
     */
    public $ties;
    
    /**
     * @var float Win percentage
     */
    public $win_percentage;
    
    /**
     * @var int Points for
     */
    public $points_for;
    
    /**
     * @var int Points against
     */
    public $points_against;
    
    /**
     * @var float Average points for
     */
    public $avg_points_for;
    
    /**
     * @var float Average points against
     */
    public $avg_points_against;
    
    /**
     * @var int Home wins
     */
    public $home_wins;
    
    /**
     * @var int Home losses
     */
    public $home_losses;
    
    /**
     * @var int Away wins
     */
    public $away_wins;
    
    /**
     * @var int Away losses
     */
    public $away_losses;
    
    /**
     * @var string Streak
     */
    public $streak;
    
    /**
     * @var string Form
     */
    public $form;
    
    // Player Statistics Fields
    /**
     * @var int Games started
     */
    public $games_started;
    
    /**
     * @var int Minutes played
     */
    public $minutes_played;
    
    /**
     * @var float Points
     */
    public $points;
    
    /**
     * @var float Rebounds
     */
    public $rebounds;
    
    /**
     * @var float Assists
     */
    public $assists;
    
    /**
     * @var float Blocks
     */
    public $blocks;
    
    /**
     * @var float Steals
     */
    public $steals;
    
    /**
     * @var float Field goal percentage
     */
    public $field_goal_pct;
    
    /**
     * @var float Three point percentage
     */
    public $three_point_pct;
    
    /**
     * @var float Free throw percentage
     */
    public $free_throw_pct;
    
    // Football Specific
    /**
     * @var int Touchdowns
     */
    public $touchdowns;
    
    /**
     * @var int Interceptions
     */
    public $interceptions;
    
    /**
     * @var float Sacks
     */
    public $sacks;
    
    // Soccer Specific
    /**
     * @var int Goals
     */
    public $goals;
    
    /**
     * @var int Assists soccer
     */
    public $assists_soccer;
    
    /**
     * @var int Saves
     */
    public $saves;
    
    /**
     * @var int Yellow cards
     */
    public $yellow_cards;
    
    /**
     * @var int Red cards
     */
    public $red_cards;
    
    // Tennis Specific
    /**
     * @var int Aces
     */
    public $aces;
    
    /**
     * @var int Double faults
     */
    public $double_faults;
    
    /**
     * @var array Sport-specific stats (JSON)
     */
    public $sport_specific_stats;
    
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
     * @var Player|null Player object
     */
    private $player;
    
    /**
     * Constructor
     * 
     * @param int|null $id Statistic ID to load
     */
    public function __construct($id = null) {
        $this->db = db();
        
        if ($id !== null) {
            $this->load($id);
        }
    }
    
    /**
     * Load statistic by ID
     * 
     * @param int $id Statistic ID
     * @return bool Success
     */
    public function load($id) {
        $query = "SELECT * FROM statistics_teams WHERE id = ?";
        $result = dbFetchOne($query, [$id]);
        
        if ($result) {
            $this->hydrateTeam($result);
            return true;
        }
        
        // Try player stats
        $query = "SELECT * FROM statistics_players WHERE id = ?";
        $result = dbFetchOne($query, [$id]);
        
        if ($result) {
            $this->hydratePlayer($result);
            return true;
        }
        
        return false;
    }
    
    /**
     * Hydrate team statistics from array
     * 
     * @param array $data Data array
     * @return void
     */
    public function hydrateTeam($data) {
        $this->id = $data['id'] ?? null;
        $this->team_id = $data['team_id'] ?? null;
        $this->sport_id = $data['sport_id'] ?? null;
        $this->season = $data['season'] ?? null;
        $this->games_played = $data['games_played'] ?? 0;
        $this->wins = $data['wins'] ?? 0;
        $this->losses = $data['losses'] ?? 0;
        $this->ties = $data['ties'] ?? 0;
        $this->win_percentage = $data['win_percentage'] ?? 0;
        $this->points_for = $data['points_for'] ?? 0;
        $this->points_against = $data['points_against'] ?? 0;
        $this->avg_points_for = $data['avg_points_for'] ?? 0;
        $this->avg_points_against = $data['avg_points_against'] ?? 0;
        $this->home_wins = $data['home_wins'] ?? 0;
        $this->home_losses = $data['home_losses'] ?? 0;
        $this->away_wins = $data['away_wins'] ?? 0;
        $this->away_losses = $data['away_losses'] ?? 0;
        $this->streak = $data['streak'] ?? null;
        $this->form = $data['form'] ?? null;
        $this->sport_specific_stats = $data['sport_specific_stats'] ?? null;
        $this->created_at = $data['created_at'] ?? null;
        $this->updated_at = $data['updated_at'] ?? null;
        
        // Clear cache
        $this->team = null;
        $this->player = null;
    }
    
    /**
     * Hydrate player statistics from array
     * 
     * @param array $data Data array
     * @return void
     */
    public function hydratePlayer($data) {
        $this->id = $data['id'] ?? null;
        $this->player_id = $data['player_id'] ?? null;
        $this->team_id = $data['team_id'] ?? null;
        $this->sport_id = $data['sport_id'] ?? null;
        $this->season = $data['season'] ?? null;
        $this->games_played = $data['games_played'] ?? 0;
        $this->games_started = $data['games_started'] ?? 0;
        $this->minutes_played = $data['minutes_played'] ?? 0;
        $this->points = $data['points'] ?? 0;
        $this->rebounds = $data['rebounds'] ?? 0;
        $this->assists = $data['assists'] ?? 0;
        $this->blocks = $data['blocks'] ?? 0;
        $this->steals = $data['steals'] ?? 0;
        $this->field_goal_pct = $data['field_goal_pct'] ?? 0;
        $this->three_point_pct = $data['three_point_pct'] ?? 0;
        $this->free_throw_pct = $data['free_throw_pct'] ?? 0;
        $this->touchdowns = $data['touchdowns'] ?? 0;
        $this->interceptions = $data['interceptions'] ?? 0;
        $this->sacks = $data['sacks'] ?? 0;
        $this->goals = $data['goals'] ?? 0;
        $this->assists_soccer = $data['assists_soccer'] ?? 0;
        $this->saves = $data['saves'] ?? 0;
        $this->yellow_cards = $data['yellow_cards'] ?? 0;
        $this->red_cards = $data['red_cards'] ?? 0;
        $this->aces = $data['aces'] ?? 0;
        $this->double_faults = $data['double_faults'] ?? 0;
        $this->sport_specific_stats = $data['sport_specific_stats'] ?? null;
        $this->created_at = $data['created_at'] ?? null;
        $this->updated_at = $data['updated_at'] ?? null;
        
        // Clear cache
        $this->team = null;
        $this->player = null;
    }
    
    /**
     * Save team statistic to database
     * 
     * @return bool Success
     */
    public function saveTeam() {
        if ($this->id) {
            return $this->updateTeam();
        } else {
            return $this->insertTeam();
        }
    }
    
    /**
     * Insert new team statistic
     * 
     * @return bool Success
     */
    private function insertTeam() {
        $query = "INSERT INTO statistics_teams (team_id, sport_id, season, games_played, 
                  wins, losses, ties, win_percentage, points_for, points_against, 
                  avg_points_for, avg_points_against, home_wins, home_losses, 
                  away_wins, away_losses, streak, form, sport_specific_stats) 
                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $params = [
            $this->team_id,
            $this->sport_id,
            $this->season,
            $this->games_played,
            $this->wins,
            $this->losses,
            $this->ties,
            $this->win_percentage,
            $this->points_for,
            $this->points_against,
            $this->avg_points_for,
            $this->avg_points_against,
            $this->home_wins,
            $this->home_losses,
            $this->away_wins,
            $this->away_losses,
            $this->streak,
            $this->form,
            is_array($this->sport_specific_stats) ? json_encode($this->sport_specific_stats) : $this->sport_specific_stats
        ];
        
        $result = dbExecute($query, $params);
        
        if ($result) {
            $this->id = dbLastInsertId();
            return true;
        }
        
        return false;
    }
    
    /**
     * Update existing team statistic
     * 
     * @return bool Success
     */
    private function updateTeam() {
        $query = "UPDATE statistics_teams SET 
                  team_id = ?, sport_id = ?, season = ?, games_played = ?, 
                  wins = ?, losses = ?, ties = ?, win_percentage = ?, 
                  points_for = ?, points_against = ?, avg_points_for = ?, 
                  avg_points_against = ?, home_wins = ?, home_losses = ?, 
                  away_wins = ?, away_losses = ?, streak = ?, form = ?, 
                  sport_specific_stats = ? 
                  WHERE id = ?";
        
        $params = [
            $this->team_id,
            $this->sport_id,
            $this->season,
            $this->games_played,
            $this->wins,
            $this->losses,
            $this->ties,
            $this->win_percentage,
            $this->points_for,
            $this->points_against,
            $this->avg_points_for,
            $this->avg_points_against,
            $this->home_wins,
            $this->home_losses,
            $this->away_wins,
            $this->away_losses,
            $this->streak,
            $this->form,
            is_array($this->sport_specific_stats) ? json_encode($this->sport_specific_stats) : $this->sport_specific_stats,
            $this->id
        ];
        
        return dbExecute($query, $params) !== false;
    }
    
    /**
     * Save player statistic to database
     * 
     * @return bool Success
     */
    public function savePlayer() {
        if ($this->id) {
            return $this->updatePlayer();
        } else {
            return $this->insertPlayer();
        }
    }
    
    /**
     * Insert new player statistic
     * 
     * @return bool Success
     */
    private function insertPlayer() {
        $query = "INSERT INTO statistics_players (player_id, sport_id, season, team_id, 
                  games_played, games_started, minutes_played, points, rebounds, 
                  assists, blocks, steals, field_goal_pct, three_point_pct, 
                  free_throw_pct, touchdowns, interceptions, sacks, goals, 
                  assists_soccer, saves, yellow_cards, red_cards, aces, 
                  double_faults, sport_specific_stats) 
                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $params = [
            $this->player_id,
            $this->sport_id,
            $this->season,
            $this->team_id,
            $this->games_played,
            $this->games_started,
            $this->minutes_played,
            $this->points,
            $this->rebounds,
            $this->assists,
            $this->blocks,
            $this->steals,
            $this->field_goal_pct,
            $this->three_point_pct,
            $this->free_throw_pct,
            $this->touchdowns,
            $this->interceptions,
            $this->sacks,
            $this->goals,
            $this->assists_soccer,
            $this->saves,
            $this->yellow_cards,
            $this->red_cards,
            $this->aces,
            $this->double_faults,
            is_array($this->sport_specific_stats) ? json_encode($this->sport_specific_stats) : $this->sport_specific_stats
        ];
        
        $result = dbExecute($query, $params);
        
        if ($result) {
            $this->id = dbLastInsertId();
            return true;
        }
        
        return false;
    }
    
    /**
     * Update existing player statistic
     * 
     * @return bool Success
     */
    private function updatePlayer() {
        $query = "UPDATE statistics_players SET 
                  player_id = ?, sport_id = ?, season = ?, team_id = ?, 
                  games_played = ?, games_started = ?, minutes_played = ?, 
                  points = ?, rebounds = ?, assists = ?, blocks = ?, 
                  steals = ?, field_goal_pct = ?, three_point_pct = ?, 
                  free_throw_pct = ?, touchdowns = ?, interceptions = ?, 
                  sacks = ?, goals = ?, assists_soccer = ?, saves = ?, 
                  yellow_cards = ?, red_cards = ?, aces = ?, double_faults = ?, 
                  sport_specific_stats = ? 
                  WHERE id = ?";
        
        $params = [
            $this->player_id,
            $this->sport_id,
            $this->season,
            $this->team_id,
            $this->games_played,
            $this->games_started,
            $this->minutes_played,
            $this->points,
            $this->rebounds,
            $this->assists,
            $this->blocks,
            $this->steals,
            $this->field_goal_pct,
            $this->three_point_pct,
            $this->free_throw_pct,
            $this->touchdowns,
            $this->interceptions,
            $this->sacks,
            $this->goals,
            $this->assists_soccer,
            $this->saves,
            $this->yellow_cards,
            $this->red_cards,
            $this->aces,
            $this->double_faults,
            is_array($this->sport_specific_stats) ? json_encode($this->sport_specific_stats) : $this->sport_specific_stats,
            $this->id
        ];
        
        return dbExecute($query, $params) !== false;
    }
    
    /**
     * Delete statistic
     * 
     * @return bool Success
     */
    public function delete() {
        if (!$this->id) {
            return false;
        }
        
        // Try both tables
        $query = "DELETE FROM statistics_teams WHERE id = ?";
        $result = dbExecute($query, [$this->id]);
        if ($result) {
            return true;
        }
        
        $query = "DELETE FROM statistics_players WHERE id = ?";
        return dbExecute($query, [$this->id]) !== false;
    }
    
    /**
     * Get team for this statistic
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
     * Get player for this statistic
     * 
     * @return Player|null Player object
     */
    public function getPlayer() {
        if ($this->player === null && $this->player_id) {
            $this->player = Player::getById($this->player_id);
        }
        return $this->player;
    }
    
    /**
     * Get team statistics by season
     * 
     * @param int $teamId Team ID
     * @param string $season Season
     * @return array Team statistics
     */
    public static function getTeamBySeason($teamId, $season) {
        $query = "SELECT * FROM statistics_teams WHERE team_id = ? AND season = ?";
        return dbFetchOne($query, [$teamId, $season]);
    }
    
    /**
     * Get player statistics by season
     * 
     * @param int $playerId Player ID
     * @param string $season Season
     * @return array Player statistics
     */
    public static function getPlayerBySeason($playerId, $season) {
        $query = "SELECT * FROM statistics_players WHERE player_id = ? AND season = ?";
        return dbFetchOne($query, [$playerId, $season]);
    }
    
    /**
     * Get team statistics by sport
     * 
     * @param int $sportId Sport ID
     * @param string $season Season
     * @param array $filters Additional filters
     * @return array Team statistics
     */
    public static function getTeamsBySport($sportId, $season, $filters = []) {
        $query = "SELECT * FROM statistics_teams WHERE sport_id = ? AND season = ?";
        $params = [$sportId, $season];
        
        if (isset($filters['order_by'])) {
            $query .= " ORDER BY " . $filters['order_by'] . " DESC";
        } else {
            $query .= " ORDER BY win_percentage DESC";
        }
        
        if (isset($filters['limit'])) {
            $query .= " LIMIT ?";
            $params[] = $filters['limit'];
        }
        
        return dbFetchAll($query, $params);
    }
    
    /**
     * Get player statistics by sport
     * 
     * @param int $sportId Sport ID
     * @param string $season Season
     * @param array $filters Additional filters
     * @return array Player statistics
     */
    public static function getPlayersBySport($sportId, $season, $filters = []) {
        $query = "SELECT * FROM statistics_players WHERE sport_id = ? AND season = ?";
        $params = [$sportId, $season];
        
        if (isset($filters['order_by'])) {
            $query .= " ORDER BY " . $filters['order_by'] . " DESC";
        } elseif (isset($filters['stat'])) {
            $query .= " ORDER BY " . $filters['stat'] . " DESC";
        } else {
            $query .= " ORDER BY points DESC";
        }
        
        if (isset($filters['min_games'])) {
            $query .= " AND games_played >= ?";
            $params[] = $filters['min_games'];
        }
        
        if (isset($filters['limit'])) {
            $query .= " LIMIT ?";
            $params[] = $filters['limit'];
        }
        
        return dbFetchAll($query, $params);
    }
    
    /**
     * Calculate win percentage
     * 
     * @param int $wins Wins
     * @param int $losses Losses
     * @param int $ties Ties
     * @return float Win percentage
     */
    public static function calculateWinPercentage($wins, $losses, $ties = 0) {
        $total = $wins + $losses + $ties;
        if ($total == 0) {
            return 0;
        }
        return round(($wins + ($ties * 0.5)) / $total, 3);
    }
    
    /**
     * Update team form based on recent matches
     * 
     * @param int $teamId Team ID
     * @param string $season Season
     * @param array $matches Recent matches
     * @return string Form string
     */
    public static function updateForm($teamId, $season, $matches) {
        $form = '';
        foreach ($matches as $match) {
            $isHome = $match['home_team_id'] == $teamId;
            $score = $isHome ? $match['home_score'] : $match['away_score'];
            $opponentScore = $isHome ? $match['away_score'] : $match['home_score'];
            
            if ($score > $opponentScore) {
                $form .= 'W ';
            } elseif ($score < $opponentScore) {
                $form .= 'L ';
            } else {
                $form .= 'D ';
            }
        }
        
        return trim($form);
    }
    
    /**
     * Get stat value based on sport and stat name
     * 
     * @param string $statName Stat name
     * @return mixed Stat value
     */
    public function getStatValue($statName) {
        $properties = [
            'games_played', 'wins', 'losses', 'ties', 'win_percentage',
            'points_for', 'points_against', 'avg_points_for', 'avg_points_against',
            'home_wins', 'home_losses', 'away_wins', 'away_losses',
            'games_started', 'minutes_played', 'points', 'rebounds',
            'assists', 'blocks', 'steals', 'field_goal_pct',
            'three_point_pct', 'free_throw_pct', 'touchdowns',
            'interceptions', 'sacks', 'goals', 'assists_soccer',
            'saves', 'yellow_cards', 'red_cards', 'aces', 'double_faults'
        ];
        
        if (in_array($statName, $properties) && isset($this->$statName)) {
            return $this->$statName;
        }
        
        return null;
    }
    
    /**
     * Clear cache
     * 
     * @return void
     */
    public function clearCache() {
        $this->cache = [];
        $this->team = null;
        $this->player = null;
    }
    
    /**
     * To array (team)
     * 
     * @return array Team statistic data
     */
    public function toTeamArray() {
        return [
            'id' => $this->id,
            'team_id' => $this->team_id,
            'sport_id' => $this->sport_id,
            'season' => $this->season,
            'games_played' => $this->games_played,
            'wins' => $this->wins,
            'losses' => $this->losses,
            'ties' => $this->ties,
            'win_percentage' => $this->win_percentage,
            'points_for' => $this->points_for,
            'points_against' => $this->points_against,
            'avg_points_for' => $this->avg_points_for,
            'avg_points_against' => $this->avg_points_against,
            'home_wins' => $this->home_wins,
            'home_losses' => $this->home_losses,
            'away_wins' => $this->away_wins,
            'away_losses' => $this->away_losses,
            'streak' => $this->streak,
            'form' => $this->form,
            'sport_specific_stats' => $this->sport_specific_stats,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at
        ];
    }
    
    /**
     * To array (player)
     * 
     * @return array Player statistic data
     */
    public function toPlayerArray() {
        return [
            'id' => $this->id,
            'player_id' => $this->player_id,
            'team_id' => $this->team_id,
            'sport_id' => $this->sport_id,
            'season' => $this->season,
            'games_played' => $this->games_played,
            'games_started' => $this->games_started,
            'minutes_played' => $this->minutes_played,
            'points' => $this->points,
            'rebounds' => $this->rebounds,
            'assists' => $this->assists,
            'blocks' => $this->blocks,
            'steals' => $this->steals,
            'field_goal_pct' => $this->field_goal_pct,
            'three_point_pct' => $this->three_point_pct,
            'free_throw_pct' => $this->free_throw_pct,
            'touchdowns' => $this->touchdowns,
            'interceptions' => $this->interceptions,
            'sacks' => $this->sacks,
            'goals' => $this->goals,
            'assists_soccer' => $this->assists_soccer,
            'saves' => $this->saves,
            'yellow_cards' => $this->yellow_cards,
            'red_cards' => $this->red_cards,
            'aces' => $this->aces,
            'double_faults' => $this->double_faults,
            'sport_specific_stats' => $this->sport_specific_stats,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at
        ];
    }
}

// ============================================================
// USAGE EXAMPLE (COMMENTED OUT)
// ============================================================
/*
// Get team statistics
$teamStats = Statistic::getTeamBySeason(1, '2024-2025');
if ($teamStats) {
    echo "Team: " . $teamStats['team_id'] . "\n";
    echo "Record: " . $teamStats['wins'] . "-" . $teamStats['losses'] . "\n";
    echo "Win %: " . $teamStats['win_percentage'] . "\n";
}

// Get player statistics
$playerStats = Statistic::getPlayerBySeason(1, '2024-2025');
if ($playerStats) {
    echo "Player: " . $playerStats['player_id'] . "\n";
    echo "Points: " . $playerStats['points'] . "\n";
}

// Get top scorers
$topScorers = Statistic::getPlayersBySport(1, '2024-2025', [
    'order_by' => 'points',
    'limit' => 10
]);
foreach ($topScorers as $s) {
    echo $s['player_id'] . ": " . $s['points'] . " points\n";
}
*/