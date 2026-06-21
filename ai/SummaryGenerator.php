<?php
/**
 * ODIN9 - Multi-Sport Analytics Platform
 * AI Summary Generator
 * Version: 1.0.0
 * 
 * This file generates natural language summaries for predictions
 * across all sports based on extracted features and prediction results.
 */

class SummaryGenerator {
    
    /**
     * @var array Sport-specific summary templates
     */
    private $templates = [];
    
    /**
     * @var array Key phrases for different scenarios
     */
    private $phrases = [];
    
    /**
     * Constructor
     */
    public function __construct() {
        $this->initializeTemplates();
        $this->initializePhrases();
    }
    
    /**
     * Initialize sport-specific summary templates
     */
    private function initializeTemplates() {
        $this->templates = [
            'nba' => [
                'favorite' => '{team} enters as the favorite with {probability}% win probability. {advantage} and {strength} give them the edge.',
                'underdog' => '{team} is the underdog but has {advantage} going for them. {opportunity} could lead to an upset.',
                'close' => 'This is a close matchup between {home} and {away}. {home_factor} versus {away_factor} will be decisive.',
                'high_confidence' => '{team} is strongly favored with {probability}% win probability. The AI predicts {outcome} with high confidence.',
                'low_confidence' => 'This is a difficult match to predict. {team} has a slight edge at {probability}%. {uncertainty} makes this risky.',
                'key_player' => 'The status of {player} is crucial. {impact} could significantly affect the outcome.'
            ],
            'nfl' => [
                'favorite' => '{team} is the favorite at {probability}%. {strength} should be the difference maker.',
                'underdog' => '{team} faces an uphill battle at {probability}%. However, {advantage} could keep it close.',
                'close' => 'This is expected to be a competitive game. {home} and {away} are evenly matched with {stat} being key.',
                'high_confidence' => 'AI is confident in {team} winning with {probability}% certainty. {reason} supports this prediction.',
                'low_confidence' => 'This game is unpredictable. {team} has {probability}% chance, but {uncertainty} creates volatility.',
                'weather' => 'Weather conditions ({condition}) could impact the game. {adjustment} should be considered.'
            ],
            'mlb' => [
                'favorite' => '{team} is favored at {probability}%. {pitching} and {hitting} give them the advantage.',
                'underdog' => '{team} is the underdog but {pitching} could neutralize the favorites.',
                'close' => 'This is a pitchers duel in the making. {home} and {away} are closely matched.',
                'high_confidence' => 'Strong confidence in {team} winning. Their {strength} should dominate.',
                'low_confidence' => 'Tough call with {team} at {probability}%. Baseball\'s randomness makes this uncertain.'
            ],
            'nhl' => [
                'favorite' => '{team} is the favorite at {probability}%. {strength} should lead them to victory.',
                'underdog' => '{team} is the underdog but {goaltending} could steal the game.',
                'close' => 'This is a tight matchup. {home} and {away} are evenly matched with {stat} being critical.',
                'high_confidence' => 'AI is confident in {team} winning. Their {strength} is superior.',
                'low_confidence' => 'This is a coin flip. {team} at {probability}% but {uncertainty} makes it risky.'
            ],
            'tennis' => [
                'favorite' => '{player} is favored at {probability}%. {surface} and {strength} give them the edge.',
                'underdog' => '{player} is the underdog but {surface} could help level the playing field.',
                'close' => 'This is expected to be a competitive match. {player1} and {player2} are closely matched.',
                'high_confidence' => 'Strong confidence in {player} winning. Their {strength} should dominate.',
                'low_confidence' => 'This is a tough match to call. {player} has {probability}% but {uncertainty} exists.'
            ],
            'soccer' => [
                'favorite' => '{team} is the favorite at {probability}%. {strength} and {advantage} give them the edge.',
                'underdog' => '{team} is the underdog but {advantage} could lead to an upset.',
                'close' => 'This is a balanced matchup. {home} and {away} are evenly matched with {stat} being key.',
                'high_confidence' => 'AI is confident in {team} winning with {probability}% certainty.',
                'low_confidence' => 'This is a difficult match to predict. {uncertainty} makes this risky.'
            ]
        ];
    }
    
    /**
     * Initialize key phrases for different scenarios
     */
    private function initializePhrases() {
        $this->phrases = [
            'advantage' => [
                'home_advantage' => 'home court advantage',
                'recent_form' => 'superior recent form',
                'momentum' => 'strong momentum',
                'experience' => 'playoff experience',
                'depth' => 'superior depth',
                'offense' => 'high-powered offense',
                'defense' => 'stingy defense',
                'pitching' => 'elite pitching',
                'goaltending' => 'strong goaltending',
                'surface' => 'surface advantage'
            ],
            'strength' => [
                'offensive_power' => 'their offensive firepower',
                'defensive_strong' => 'their defensive prowess',
                'balanced' => 'their balanced attack',
                'star_power' => 'their star players',
                'chemistry' => 'their team chemistry',
                'experience' => 'their experience in big games'
            ],
            'opportunity' => [
                'upset' => 'This has the makings of an upset',
                'momentum_shift' => 'A momentum shift could change everything',
                'key_injury' => 'The opponent\'s key injury opens the door',
                'exploit' => 'They can exploit the opponent\'s weakness'
            ],
            'uncertainty' => [
                'injury' => 'key injuries',
                'form' => 'inconsistent form',
                'randomness' => 'the randomness of the sport',
                'weather' => 'weather conditions',
                'stakes' => 'the high stakes'
            ],
            'impact' => [
                'positive' => 'Their presence is a major boost',
                'negative' => 'Their absence is a significant loss',
                'crucial' => 'Their performance will be crucial'
            ]
        ];
    }
    
    /**
     * Generate prediction summary
     * 
     * @param string $sport Sport key
     * @param array $features Extracted features
     * @param string $winner Predicted winner side (home/away)
     * @param float $winProbability Win probability (0-1)
     * @param array $confidence Confidence data
     * @return string Generated summary
     */
    public function generate($sport, $features, $winner, $winProbability, $confidence) {
        $sport = strtolower($sport);
        $probability = round($winProbability * 100, 1);
        $confidenceLevel = $confidence['level'] ?? 'medium';
        $confidenceScore = $confidence['score'] ?? 50;
        
        // Get team/player names
        $homeName = $features['home']['name'] ?? 'Home Team';
        $awayName = $features['away']['name'] ?? 'Away Team';
        $winningTeam = $winner === 'home' ? $homeName : $awayName;
        $losingTeam = $winner === 'home' ? $awayName : $homeName;
        
        // Determine prediction type
        $isFavorite = $probability >= 55;
        $isHighConfidence = $confidenceLevel === 'very_high' || $confidenceLevel === 'high';
        $isCloseMatch = $probability >= 45 && $probability <= 55;
        
        // Select appropriate template
        $template = $this->selectTemplate($sport, $isFavorite, $isHighConfidence, $isCloseMatch);
        
        // Prepare template variables
        $variables = $this->prepareVariables(
            $sport,
            $features,
            $winningTeam,
            $losingTeam,
            $homeName,
            $awayName,
            $probability,
            $confidenceLevel,
            $confidenceScore
        );
        
        // Generate summary
        $summary = $this->fillTemplate($template, $variables);
        
        // Add key player mention if applicable
        $keyPlayerMention = $this->generateKeyPlayerMention($sport, $features, $winningTeam);
        if ($keyPlayerMention) {
            $summary .= ' ' . $keyPlayerMention;
        }
        
        // Add weather mention if applicable
        $weatherMention = $this->generateWeatherMention($sport, $features);
        if ($weatherMention) {
            $summary .= ' ' . $weatherMention;
        }
        
        // Add confidence note
        $confidenceNote = $this->generateConfidenceNote($confidenceLevel, $confidenceScore);
        if ($confidenceNote) {
            $summary .= ' ' . $confidenceNote;
        }
        
        return trim($summary);
    }
    
    /**
     * Select appropriate template based on prediction characteristics
     * 
     * @param string $sport Sport key
     * @param bool $isFavorite Is the predicted winner the favorite
     * @param bool $isHighConfidence Is the prediction high confidence
     * @param bool $isCloseMatch Is the match predicted to be close
     * @return string Template
     */
    private function selectTemplate($sport, $isFavorite, $isHighConfidence, $isCloseMatch) {
        $templates = $this->templates[$sport] ?? $this->templates['nba'];
        
        if ($isCloseMatch) {
            return $templates['close'];
        } elseif ($isHighConfidence && $isFavorite) {
            return $templates['high_confidence'];
        } elseif (!$isFavorite) {
            return $templates['underdog'];
        } elseif ($isFavorite && !$isHighConfidence) {
            return $templates['favorite'];
        } else {
            return $templates['favorite'];
        }
    }
    
    /**
     * Prepare template variables
     * 
     * @param string $sport Sport key
     * @param array $features Extracted features
     * @param string $winningTeam Winning team name
     * @param string $losingTeam Losing team name
     * @param string $homeName Home team name
     * @param string $awayName Away team name
     * @param float $probability Win probability percentage
     * @param string $confidenceLevel Confidence level
     * @param float $confidenceScore Confidence score
     * @return array Template variables
     */
    private function prepareVariables($sport, $features, $winningTeam, $losingTeam, 
                                     $homeName, $awayName, $probability, $confidenceLevel, $confidenceScore) {
        // Base variables
        $variables = [
            '{team}' => $winningTeam,
            '{home}' => $homeName,
            '{away}' => $awayName,
            '{probability}' => $probability,
            '{confidence}' => $confidenceLevel,
            '{confidence_score}' => round($confidenceScore, 1)
        ];
        
        // Sport-specific variables
        switch ($sport) {
            case 'nba':
                $variables['{advantage}'] = $this->getBasketballAdvantage($features);
                $variables['{strength}'] = $this->getBasketballStrength($features, $winningTeam);
                $variables['{home_factor}'] = $this->getHomeFactor($features['home'] ?? []);
                $variables['{away_factor}'] = $this->getAwayFactor($features['away'] ?? []);
                $variables['{outcome}'] = $this->getOutcome($probability);
                $variables['{uncertainty}'] = $this->getUncertainty($features);
                break;
                
            case 'nfl':
                $variables['{advantage}'] = $this->getFootballAdvantage($features);
                $variables['{strength}'] = $this->getFootballStrength($features, $winningTeam);
                $variables['{stat}'] = $this->getKeyStat($features, 'nfl');
                $variables['{reason}'] = $this->getReason($features, $winningTeam);
                $variables['{uncertainty}'] = $this->getUncertainty($features);
                $variables['{condition}'] = $this->getWeatherCondition($features);
                $variables['{adjustment}'] = $this->getWeatherAdjustment($features);
                break;
                
            case 'mlb':
                $variables['{pitching}'] = $this->getPitchingAdvantage($features);
                $variables['{hitting}'] = $this->getHittingAdvantage($features);
                $variables['{strength}'] = $this->getBaseballStrength($features, $winningTeam);
                break;
                
            case 'nhl':
                $variables['{advantage}'] = $this->getHockeyAdvantage($features);
                $variables['{strength}'] = $this->getHockeyStrength($features, $winningTeam);
                $variables['{goaltending}'] = $this->getGoaltendingAdvantage($features);
                $variables['{stat}'] = $this->getKeyStat($features, 'nhl');
                $variables['{uncertainty}'] = $this->getUncertainty($features);
                break;
                
            case 'tennis':
                $variables['{player}'] = $winningTeam;
                $variables['{player1}'] = $homeName;
                $variables['{player2}'] = $awayName;
                $variables['{surface}'] = $this->getSurfaceAdvantage($features);
                $variables['{strength}'] = $this->getTennisStrength($features, $winningTeam);
                $variables['{uncertainty}'] = $this->getUncertainty($features);
                break;
                
            case 'soccer':
                $variables['{advantage}'] = $this->getSoccerAdvantage($features);
                $variables['{strength}'] = $this->getSoccerStrength($features, $winningTeam);
                $variables['{stat}'] = $this->getKeyStat($features, 'soccer');
                $variables['{uncertainty}'] = $this->getUncertainty($features);
                break;
        }
        
        // Add common variables for all sports
        $variables['{home}'] = $homeName;
        $variables['{away}'] = $awayName;
        $variables['{team}'] = $winningTeam;
        
        return $variables;
    }
    
    /**
     * Fill template with variables
     * 
     * @param string $template Template string
     * @param array $variables Variables to replace
     * @return string Filled template
     */
    private function fillTemplate($template, $variables) {
        // Replace placeholders
        $summary = $template;
        foreach ($variables as $key => $value) {
            $summary = str_replace($key, $value, $summary);
        }
        
        // Clean up any remaining placeholders
        $summary = preg_replace('/\{[^}]+\}/', '', $summary);
        
        return $summary;
    }
    
    /**
     * Get advantage description for basketball
     */
    private function getBasketballAdvantage($features) {
        $home = $features['home'] ?? [];
        $away = $features['away'] ?? [];
        
        if (isset($home['home_wins']) && $home['home_wins'] > 0.6) {
            return 'their strong home record';
        } elseif (isset($home['avg_points']) && $home['avg_points'] > 110) {
            return 'their high-powered offense';
        } elseif (isset($home['avg_assists']) && $home['avg_assists'] > 25) {
            return 'their excellent ball movement';
        }
        return 'their overall strength';
    }
    
    /**
     * Get strength description for basketball
     */
    private function getBasketballStrength($features, $winner) {
        $team = $features[$winner] ?? [];
        
        if (isset($team['avg_points']) && $team['avg_points'] > 110) {
            return 'offensive firepower';
        } elseif (isset($team['avg_points_allowed']) && $team['avg_points_allowed'] < 105) {
            return 'defensive prowess';
        } elseif (isset($team['avg_rebounds']) && $team['avg_rebounds'] > 45) {
            return 'dominant rebounding';
        }
        return 'overall balance';
    }
    
    /**
     * Get home factor description
     */
    private function getHomeFactor($homeStats) {
        if (isset($homeStats['home_wins'])) {
            $winRate = $homeStats['home_wins'] / ($homeStats['home_wins'] + $homeStats['home_losses'] + 1);
            if ($winRate > 0.6) {
                return 'strong home performance';
            }
        }
        return 'home court advantage';
    }
    
    /**
     * Get away factor description
     */
    private function getAwayFactor($awayStats) {
        if (isset($awayStats['away_wins'])) {
            $winRate = $awayStats['away_wins'] / ($awayStats['away_wins'] + $awayStats['away_losses'] + 1);
            if ($winRate > 0.5) {
                return 'solid road record';
            }
        }
        return 'road resilience';
    }
    
    /**
     * Get advantage description for football
     */
    private function getFootballAdvantage($features) {
        $home = $features['home'] ?? [];
        
        if (isset($home['avg_points']) && $home['avg_points'] > 28) {
            return 'their explosive offense';
        } elseif (isset($home['avg_yards_allowed']) && $home['avg_yards_allowed'] < 300) {
            return 'their stingy defense';
        }
        return 'home field advantage';
    }
    
    /**
     * Get strength description for football
     */
    private function getFootballStrength($features, $winner) {
        $team = $features[$winner] ?? [];
        
        if (isset($team['avg_points']) && $team['avg_points'] > 28) {
            return 'offensive firepower';
        } elseif (isset($team['avg_yards_allowed']) && $team['avg_yards_allowed'] < 300) {
            return 'defensive strength';
        }
        return 'balanced attack';
    }
    
    /**
     * Get pitching advantage for baseball
     */
    private function getPitchingAdvantage($features) {
        $home = $features['home'] ?? [];
        
        if (isset($home['era']) && $home['era'] < 3.5) {
            return 'elite starting pitching';
        } elseif (isset($home['era']) && $home['era'] < 4.0) {
            return 'solid pitching rotation';
        }
        return 'pitching depth';
    }
    
    /**
     * Get hitting advantage for baseball
     */
    private function getHittingAdvantage($features) {
        $home = $features['home'] ?? [];
        
        if (isset($home['batting_avg']) && $home['batting_avg'] > 0.270) {
            return 'hot bats';
        } elseif (isset($home['home_runs']) && $home['home_runs'] > 1.2) {
            return 'power hitting';
        }
        return 'consistent hitting';
    }
    
    /**
     * Get hockey advantage description
     */
    private function getHockeyAdvantage($features) {
        $home = $features['home'] ?? [];
        
        if (isset($home['goaltender_sv_pct']) && $home['goaltender_sv_pct'] > 0.920) {
            return 'elite goaltending';
        } elseif (isset($home['power_play_pct']) && $home['power_play_pct'] > 0.25) {
            return 'strong power play';
        }
        return 'home ice advantage';
    }
    
    /**
     * Get hockey strength description
     */
    private function getHockeyStrength($features, $winner) {
        $team = $features[$winner] ?? [];
        
        if (isset($team['goaltender_sv_pct']) && $team['goaltender_sv_pct'] > 0.920) {
            return 'goaltending excellence';
        } elseif (isset($team['power_play_pct']) && $team['power_play_pct'] > 0.25) {
            return 'power play efficiency';
        }
        return 'overall team play';
    }
    
    /**
     * Get goaltending advantage description
     */
    private function getGoaltendingAdvantage($features) {
        $home = $features['home'] ?? [];
        $away = $features['away'] ?? [];
        
        if (isset($home['goaltender_sv_pct']) && isset($away['goaltender_sv_pct'])) {
            if ($home['goaltender_sv_pct'] > $away['goaltender_sv_pct']) {
                return 'superior goaltending could be decisive';
            }
        }
        return 'solid goaltending';
    }
    
    /**
     * Get surface advantage for tennis
     */
    private function getSurfaceAdvantage($features) {
        $surface = $features['match_metadata']['surface'] ?? 'hard';
        
        $surfaces = [
            'clay' => 'clay court',
            'grass' => 'grass court',
            'hard' => 'hard court'
        ];
        
        return $surfaces[$surface] ?? 'this surface';
    }
    
    /**
     * Get tennis strength description
     */
    private function getTennisStrength($features, $winner) {
        $team = $features[$winner] ?? [];
        
        if (isset($team['first_serve_won_pct']) && $team['first_serve_won_pct'] > 0.75) {
            return 'dominant serve';
        } elseif (isset($team['bp_converted_pct']) && $team['bp_converted_pct'] > 0.45) {
            return 'clutch break point conversion';
        }
        return 'solid all-around game';
    }
    
    /**
     * Get soccer advantage description
     */
    private function getSoccerAdvantage($features) {
        $home = $features['home'] ?? [];
        
        if (isset($home['possession']) && $home['possession'] > 58) {
            return 'dominant possession';
        } elseif (isset($home['pass_accuracy']) && $home['pass_accuracy'] > 0.85) {
            return 'excellent passing accuracy';
        }
        return 'home advantage';
    }
    
    /**
     * Get soccer strength description
     */
    private function getSoccerStrength($features, $winner) {
        $team = $features[$winner] ?? [];
        
        if (isset($team['goals_for']) && $team['goals_for'] > 2.0) {
            return 'prolific scoring';
        } elseif (isset($team['goals_against']) && $team['goals_against'] < 0.8) {
            return 'solid defense';
        }
        return 'overall quality';
    }
    
    /**
     * Get key stat for sport
     */
    private function getKeyStat($features, $sport) {
        $home = $features['home'] ?? [];
        $away = $features['away'] ?? [];
        
        switch ($sport) {
            case 'nfl':
                if (isset($home['avg_points']) && isset($away['avg_points'])) {
                    return 'scoring differential';
                }
                return 'turnover battle';
            case 'nhl':
                if (isset($home['power_play_pct']) && isset($away['penalty_kill_pct'])) {
                    return 'special teams battle';
                }
                return 'goaltending duel';
            case 'soccer':
                if (isset($home['possession']) && isset($away['possession'])) {
                    return 'possession battle';
                }
                return 'midfield control';
            default:
                return 'performance on the day';
        }
    }
    
    /**
     * Get reason for prediction
     */
    private function getReason($features, $winner) {
        $team = $features[$winner] ?? [];
        
        if (isset($team['form'])) {
            $form = preg_split('/\s+/', trim($team['form']));
            $recent = array_slice($form, 0, 3);
            if (count(array_filter($recent, function($r) { return $r === 'W'; })) >= 2) {
                return 'Their strong recent form';
            }
        }
        return 'Their superior quality';
    }
    
    /**
     * Get outcome description
     */
    private function getOutcome($probability) {
        if ($probability >= 70) {
            return 'a comfortable victory';
        } elseif ($probability >= 60) {
            return 'a controlled victory';
        } else {
            return 'a close victory';
        }
    }
    
    /**
     * Get uncertainty description
     */
    private function getUncertainty($features) {
        $uncertainties = [];
        
        // Check for injuries
        if (isset($features['home']['injuries']) && !empty($features['home']['injuries'])) {
            $uncertainties[] = 'key injuries';
        }
        if (isset($features['away']['injuries']) && !empty($features['away']['injuries'])) {
            $uncertainties[] = 'opponent injuries';
        }
        
        // Check for form inconsistency
        if (isset($features['home']['form']) && isset($features['away']['form'])) {
            $homeForm = explode(' ', trim($features['home']['form']));
            $awayForm = explode(' ', trim($features['away']['form']));
            
            $homeRecent = array_slice($homeForm, 0, 3);
            $awayRecent = array_slice($awayForm, 0, 3);
            
            $homeWins = count(array_filter($homeRecent, function($r) { return $r === 'W'; }));
            $awayWins = count(array_filter($awayRecent, function($r) { return $r === 'W'; }));
            
            if ($homeWins >= 2 && $awayWins >= 2) {
                $uncertainties[] = 'both teams in good form';
            } elseif ($homeWins === 0 && $awayWins === 0) {
                $uncertainties[] = 'both teams in poor form';
            }
        }
        
        if (empty($uncertainties)) {
            return 'the unpredictable nature of the sport';
        }
        
        return implode(' and ', $uncertainties);
    }
    
    /**
     * Get weather condition description
     */
    private function getWeatherCondition($features) {
        $weather = $features['weather'] ?? [];
        
        if (empty($weather)) {
            return 'unknown';
        }
        
        $conditions = [];
        if (isset($weather['temperature'])) {
            $temp = $weather['temperature'];
            if ($temp < 0) {
                $conditions[] = 'freezing temperatures';
            } elseif ($temp < 5) {
                $conditions[] = 'cold conditions';
            } elseif ($temp > 30) {
                $conditions[] = 'hot conditions';
            }
        }
        
        if (isset($weather['precipitation']) && $weather['precipitation'] > 0) {
            $conditions[] = 'rain possible';
        }
        
        if (isset($weather['wind_speed']) && $weather['wind_speed'] > 20) {
            $conditions[] = 'strong winds';
        }
        
        return empty($conditions) ? 'clear conditions' : implode(' with ', $conditions);
    }
    
    /**
     * Get weather adjustment description
     */
    private function getWeatherAdjustment($features) {
        $weather = $features['weather'] ?? [];
        
        if (empty($weather)) {
            return '';
        }
        
        $adjustments = [];
        if (isset($weather['wind_speed']) && $weather['wind_speed'] > 25) {
            $adjustments[] = 'passing games may be affected';
        }
        if (isset($weather['precipitation']) && $weather['precipitation'] > 5) {
            $adjustments[] = 'field conditions could slow the game';
        }
        
        return empty($adjustments) ? '' : '(' . implode(', ', $adjustments) . ')';
    }
    
    /**
     * Generate key player mention
     */
    private function generateKeyPlayerMention($sport, $features, $winningTeam) {
        $team = $features[$winner === 'home' ? 'home' : 'away'] ?? [];
        $players = $features['players'] ?? [];
        
        // Check for key player impact
        $side = $winner === 'home' ? 'home_players' : 'away_players';
        if (isset($players[$side]) && !empty($players[$side])) {
            $keyPlayer = $players[$side][0] ?? null;
            if ($keyPlayer && $keyPlayer['rating'] > 75) {
                $phrases = $this->phrases['impact'];
                $impact = $keyPlayer['is_injured'] ? $phrases['negative'] : $phrases['positive'];
                return "{$keyPlayer['name']} is the key player to watch. {$impact}.";
            }
        }
        
        return '';
    }
    
    /**
     * Generate weather mention
     */
    private function generateWeatherMention($sport, $features) {
        $outdoorSports = ['nfl', 'mlb', 'soccer'];
        if (!in_array($sport, $outdoorSports)) {
            return '';
        }
        
        $weather = $features['weather'] ?? [];
        if (empty($weather)) {
            return '';
        }
        
        $conditions = [];
        if (isset($weather['temperature']) && ($weather['temperature'] < 0 || $weather['temperature'] > 30)) {
            $conditions[] = 'extreme temperatures';
        }
        if (isset($weather['precipitation']) && $weather['precipitation'] > 5) {
            $conditions[] = 'significant precipitation';
        }
        if (isset($weather['wind_speed']) && $weather['wind_speed'] > 20) {
            $conditions[] = 'strong winds';
        }
        
        if (empty($conditions)) {
            return '';
        }
        
        return "Weather conditions ({$conditions[0]}) may impact the game.";
    }
    
    /**
     * Generate confidence note
     */
    private function generateConfidenceNote($level, $score) {
        $notes = [
            'very_high' => "The AI is very confident in this prediction.",
            'high' => "The AI has high confidence in this prediction.",
            'medium' => "The AI has moderate confidence in this prediction.",
            'low' => "The AI has low confidence in this prediction."
        ];
        
        return $notes[$level] ?? '';
    }
    
    /**
     * Generate a concise summary for quick display
     */
    public function generateQuickSummary($sport, $winner, $probability, $confidenceLevel) {
        $direction = $probability >= 55 ? 'favors' : 'is slightly leaning toward';
        $formattedProb = round($probability, 1);
        
        $summary = "{$winner} {$direction} with {$formattedProb}% win probability";
        
        if ($confidenceLevel === 'very_high' || $confidenceLevel === 'high') {
            $summary .= " (High confidence)";
        } elseif ($confidenceLevel === 'low') {
            $summary .= " (Low confidence - proceed with caution)";
        }
        
        return $summary;
    }
}

// ============================================================
// USAGE EXAMPLE (COMMENTED OUT)
// ============================================================
/*
$summaryGenerator = new SummaryGenerator();

$features = [
    'home' => [
        'name' => 'Lakers',
        'form' => 'W W L W W',
        'avg_points' => 112.5,
        'home_wins' => 12,
        'home_losses' => 3
    ],
    'away' => [
        'name' => 'Celtics',
        'form' => 'W L W W L',
        'avg_points' => 110.8
    ],
    'players' => [
        'home_players' => [
            ['name' => 'LeBron James', 'rating' => 85, 'is_injured' => false]
        ]
    ]
];

$confidence = ['level' => 'high', 'score' => 78];

$summary = $summaryGenerator->generate('nba', $features, 'home', 0.65, $confidence);

echo $summary;
*/