<?php
/**
 * ODIN9 - Multi-Sport Analytics Platform
 * Match Detail Page
 * Version: 1.0.0
 * 
 * This page displays detailed information about a specific match
 * including teams, scores, predictions, odds, and statistics.
 */

// Load configuration
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/sports_helper.php';

// Get match ID and sport
$matchId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$sportKey = isset($_GET['sport']) ? sanitize($_GET['sport']) : '';

if (!$matchId) {
    header('Location: /');
    exit;
}

// Load match data
$match = GameMatch::getById($matchId);

if (!$match) {
    header('Location: /');
    exit;
}

// Get sport ID from match if not provided
if (!$sportKey) {
    $sportKey = getSportKeyById($match->sport_id);
}

// Get related data
$homeTeam = $match->getHomeTeam();
$awayTeam = $match->getAwayTeam();
$league = $match->getLeague();
$sport = Sport::getById($match->sport_id);

// Get predictions
$predictions = $match->getPredictions();
$latestPrediction = $match->getLatestPrediction();

// Get odds
$odds = $match->getOdds();

// Get betting insights
$insights = $match->getBettingInsights();

// Get team statistics
$homeStats = $homeTeam ? $homeTeam->getStats() : null;
$awayStats = $awayTeam ? $awayTeam->getStats() : null;

// Get head-to-head
$h2h = null;
if ($homeTeam && $awayTeam) {
    $h2h = $homeTeam->getHeadToHead($awayTeam->id, 5);
}

// Get team form
$homeForm = $homeTeam ? $homeTeam->getForm(5) : [];
$awayForm = $awayTeam ? $awayTeam->getForm(5) : [];

// Set page title
$pageTitle = $homeTeam ? $homeTeam->name . ' vs ' . $awayTeam->name : 'Match Details';

// Include header
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<!-- ============================================================
MATCH DETAIL CONTENT
============================================================ -->
<div class="match-detail-container">
    <div class="container">
        
        <!-- Back Navigation -->
        <div class="back-nav">
            <a href="javascript:history.back()" class="back-link">
                <i class="fas fa-arrow-left"></i> Back
            </a>
        </div>

        <!-- Match Header -->
        <div class="match-header glass-panel">
            <div class="match-header-top">
                <span class="match-league"><?php echo $league ? $league->name : 'League'; ?></span>
                <span class="match-sport"><?php echo $sport ? $sport->display_name : 'Sport'; ?></span>
                <span class="match-status status-<?php echo $match->status; ?>">
                    <?php echo ucfirst($match->status); ?>
                </span>
            </div>
            
            <div class="match-teams">
                <div class="match-team home">
                    <div class="match-team-logo">
                        <?php if ($homeTeam && $homeTeam->logo_url): ?>
                            <img src="<?php echo $homeTeam->logo_url; ?>" alt="<?php echo $homeTeam->name; ?>" width="64" height="64">
                        <?php else: ?>
                            <div class="match-team-placeholder"><?php echo $homeTeam ? substr($homeTeam->name, 0, 2) : 'H'; ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="match-team-info">
                        <span class="match-team-name"><?php echo $homeTeam ? $homeTeam->full_name : 'Home Team'; ?></span>
                        <span class="match-team-abbr"><?php echo $homeTeam ? $homeTeam->abbreviation : 'H'; ?></span>
                        <?php if ($homeTeam && $homeTeam->city): ?>
                            <span class="match-team-city"><?php echo $homeTeam->city; ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="match-team-score">
                        <?php if ($match->status === 'completed' || $match->status === 'live'): ?>
                            <span class="score-number"><?php echo $match->home_score; ?></span>
                        <?php else: ?>
                            <span class="score-number scheduled">—</span>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="match-vs">
                    <span class="match-vs-text">VS</span>
                    <span class="match-date"><?php echo date('M j, Y', strtotime($match->match_date)); ?></span>
                    <span class="match-time"><?php echo date('g:i A', strtotime($match->match_date)); ?></span>
                    <?php if ($match->venue): ?>
                        <span class="match-venue"><?php echo $match->venue; ?></span>
                    <?php endif; ?>
                </div>
                
                <div class="match-team away">
                    <div class="match-team-score">
                        <?php if ($match->status === 'completed' || $match->status === 'live'): ?>
                            <span class="score-number"><?php echo $match->away_score; ?></span>
                        <?php else: ?>
                            <span class="score-number scheduled">—</span>
                        <?php endif; ?>
                    </div>
                    <div class="match-team-info">
                        <span class="match-team-name"><?php echo $awayTeam ? $awayTeam->full_name : 'Away Team'; ?></span>
                        <span class="match-team-abbr"><?php echo $awayTeam ? $awayTeam->abbreviation : 'A'; ?></span>
                        <?php if ($awayTeam && $awayTeam->city): ?>
                            <span class="match-team-city"><?php echo $awayTeam->city; ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="match-team-logo">
                        <?php if ($awayTeam && $awayTeam->logo_url): ?>
                            <img src="<?php echo $awayTeam->logo_url; ?>" alt="<?php echo $awayTeam->name; ?>" width="64" height="64">
                        <?php else: ?>
                            <div class="match-team-placeholder"><?php echo $awayTeam ? substr($awayTeam->name, 0, 2) : 'A'; ?></div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <?php if ($match->status === 'live' && $match->period): ?>
                <div class="match-period">
                    <span class="period-label">
                        <?php echo getSportPeriodDisplay(
                            $sportKey,
                            $match->period,
                            $match->period_time
                        ); ?>
                    </span>
                </div>
            <?php endif; ?>
        </div>

        <!-- Match Content Grid -->
        <div class="match-content-grid">
            
            <!-- AI Prediction Section -->
            <div class="match-section prediction-section glass-panel">
                <h2 class="section-title">
                    <i class="fas fa-brain" style="color: #48BB78;"></i>
                    AI Prediction
                </h2>
                
                <?php if ($latestPrediction): ?>
                    <?php
                    $prediction = $latestPrediction;
                    $winnerTeam = $prediction->getWinnerTeam();
                    ?>
                    <div class="prediction-result">
                        <div class="prediction-winner-display">
                            <span class="prediction-winner-label">Predicted Winner</span>
                            <span class="prediction-winner-team">
                                <?php if ($winnerTeam && $winnerTeam->logo_url): ?>
                                    <img src="<?php echo $winnerTeam->logo_url; ?>" alt="<?php echo $winnerTeam->name; ?>" width="24" height="24">
                                <?php endif; ?>
                                <?php echo $winnerTeam ? $winnerTeam->name : 'Unknown'; ?>
                            </span>
                        </div>
                        <div class="prediction-metrics">
                            <div class="metric-item">
                                <span class="metric-value"><?php echo $prediction->win_probability; ?>%</span>
                                <span class="metric-label">Win Probability</span>
                            </div>
                            <div class="metric-item">
                                <span class="metric-value" style="color: <?php echo confidenceColor($prediction->confidence_level, true); ?>;">
                                    <?php echo $prediction->confidence_score; ?>%
                                </span>
                                <span class="metric-label">Confidence</span>
                            </div>
                            <div class="metric-item">
                                <span class="metric-value" style="color: <?php echo $prediction->expected_value >= 5 ? '#48BB78' : '#ED8936'; ?>;">
                                    <?php echo $prediction->expected_value > 0 ? '+' : ''; ?><?php echo $prediction->expected_value; ?>%
                                </span>
                                <span class="metric-label">Expected Value</span>
                            </div>
                            <div class="metric-item">
                                <span class="metric-value" style="color: <?php echo $prediction->risk_level === 'low' ? '#48BB78' : ($prediction->risk_level === 'medium' ? '#ED8936' : '#FC8181'); ?>;">
                                    <?php echo ucfirst($prediction->risk_level); ?>
                                </span>
                                <span class="metric-label">Risk Level</span>
                            </div>
                        </div>
                        <div class="prediction-score">
                            <span class="score-label">Predicted Score</span>
                            <span class="score-value">
                                <?php echo $homeTeam ? $homeTeam->abbreviation : 'H'; ?> 
                                <?php echo $prediction->predicted_score_home; ?> - 
                                <?php echo $prediction->predicted_score_away; ?> 
                                <?php echo $awayTeam ? $awayTeam->abbreviation : 'A'; ?>
                            </span>
                        </div>
                        <?php if ($prediction->prediction_summary): ?>
                            <div class="prediction-summary">
                                <p><?php echo $prediction->prediction_summary; ?></p>
                            </div>
                        <?php endif; ?>
                        <?php if ($prediction->actual_result !== null): ?>
                            <div class="prediction-actual-result">
                                <span class="result-badge <?php echo $prediction->actual_result ? 'correct' : 'incorrect'; ?>">
                                    <?php echo $prediction->actual_result ? '✓ Correct Prediction' : '✗ Incorrect Prediction'; ?>
                                </span>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="no-prediction">
                        <p>No AI prediction available for this match.</p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Odds Section -->
            <div class="match-section odds-section glass-panel">
                <h2 class="section-title">
                    <i class="fas fa-coins" style="color: #FFD700;"></i>
                    Betting Odds
                </h2>
                
                <?php if (!empty($odds)): ?>
                    <div class="odds-table-wrapper">
                        <table class="odds-table">
                            <thead>
                                <tr>
                                    <th>Bookmaker</th>
                                    <th><?php echo $homeTeam ? $homeTeam->abbreviation : 'Home'; ?></th>
                                    <th><?php echo $awayTeam ? $awayTeam->abbreviation : 'Away'; ?></th>
                                    <th>Spread</th>
                                    <th>Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($odds as $odd): ?>
                                    <?php
                                    $homeOdds = $odd['home_odds'] ?? null;
                                    $awayOdds = $odd['away_odds'] ?? null;
                                    $spread = $odd['spread_value'] ?? null;
                                    $total = $odd['total_value'] ?? null;
                                    ?>
                                    <tr>
                                        <td class="bookmaker-name"><?php echo $odd['bookmaker']; ?></td>
                                        <td class="odds-value <?php echo $homeOdds < 0 ? 'favorite' : 'underdog'; ?>">
                                            <?php echo $homeOdds ? formatOdds($homeOdds) : '—'; ?>
                                        </td>
                                        <td class="odds-value <?php echo $awayOdds < 0 ? 'favorite' : 'underdog'; ?>">
                                            <?php echo $awayOdds ? formatOdds($awayOdds) : '—'; ?>
                                        </td>
                                        <td class="odds-value"><?php echo $spread ? ($spread > 0 ? '+' : '') . $spread : '—'; ?></td>
                                        <td class="odds-value"><?php echo $total ? 'O/U ' . $total : '—'; ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="no-odds">
                        <p>No odds available for this match.</p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Betting Insights Section -->
            <?php if (!empty($insights)): ?>
                <div class="match-section insights-section glass-panel">
                    <h2 class="section-title">
                        <i class="fas fa-chart-line" style="color: #ED8936;"></i>
                        Betting Insights
                    </h2>
                    <div class="insights-list">
                        <?php foreach ($insights as $insight): ?>
                            <div class="insight-item">
                                <div class="insight-header">
                                    <span class="insight-type"><?php echo ucfirst(str_replace('_', ' ', $insight['insight_type'])); ?></span>
                                    <span class="insight-roi" style="color: <?php echo $insight['expected_roi'] >= 10 ? '#48BB78' : '#ED8936'; ?>;">
                                        +<?php echo $insight['expected_roi']; ?>% ROI
                                    </span>
                                </div>
                                <p class="insight-recommendation"><?php echo $insight['recommendation']; ?></p>
                                <div class="insight-footer">
                                    <span class="insight-book"><?php echo $insight['sportsbook'] ?? 'Recommended'; ?></span>
                                    <span class="insight-stake">Stake: <?php echo $insight['stake_percentage']; ?>%</span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Team Statistics Section -->
            <div class="match-section stats-section glass-panel">
                <h2 class="section-title">
                    <i class="fas fa-table" style="color: #4FD1C5;"></i>
                    Team Statistics
                </h2>
                
                <?php if ($homeStats && $awayStats): ?>
                    <div class="stats-comparison">
                        <div class="stat-column home">
                            <h4 class="stat-column-title"><?php echo $homeTeam ? $homeTeam->name : 'Home'; ?></h4>
                            <div class="stat-items">
                                <div class="stat-item">
                                    <span class="stat-label">Record</span>
                                    <span class="stat-value"><?php echo $homeStats['wins'] ?? 0; ?>-<?php echo $homeStats['losses'] ?? 0; ?></span>
                                </div>
                                <div class="stat-item">
                                    <span class="stat-label">Win %</span>
                                    <span class="stat-value"><?php echo number_format($homeStats['win_percentage'] ?? 0, 3); ?></span>
                                </div>
                                <div class="stat-item">
                                    <span class="stat-label">Points For</span>
                                    <span class="stat-value"><?php echo $homeStats['avg_points_for'] ?? 0; ?></span>
                                </div>
                                <div class="stat-item">
                                    <span class="stat-label">Points Against</span>
                                    <span class="stat-value"><?php echo $homeStats['avg_points_against'] ?? 0; ?></span>
                                </div>
                                <div class="stat-item">
                                    <span class="stat-label">Home Record</span>
                                    <span class="stat-value"><?php echo $homeStats['home_wins'] ?? 0; ?>-<?php echo $homeStats['home_losses'] ?? 0; ?></span>
                                </div>
                            </div>
                        </div>
                        <div class="stat-divider">VS</div>
                        <div class="stat-column away">
                            <h4 class="stat-column-title"><?php echo $awayTeam ? $awayTeam->name : 'Away'; ?></h4>
                            <div class="stat-items">
                                <div class="stat-item">
                                    <span class="stat-label">Record</span>
                                    <span class="stat-value"><?php echo $awayStats['wins'] ?? 0; ?>-<?php echo $awayStats['losses'] ?? 0; ?></span>
                                </div>
                                <div class="stat-item">
                                    <span class="stat-label">Win %</span>
                                    <span class="stat-value"><?php echo number_format($awayStats['win_percentage'] ?? 0, 3); ?></span>
                                </div>
                                <div class="stat-item">
                                    <span class="stat-label">Points For</span>
                                    <span class="stat-value"><?php echo $awayStats['avg_points_for'] ?? 0; ?></span>
                                </div>
                                <div class="stat-item">
                                    <span class="stat-label">Points Against</span>
                                    <span class="stat-value"><?php echo $awayStats['avg_points_against'] ?? 0; ?></span>
                                </div>
                                <div class="stat-item">
                                    <span class="stat-label">Away Record</span>
                                    <span class="stat-value"><?php echo $awayStats['away_wins'] ?? 0; ?>-<?php echo $awayStats['away_losses'] ?? 0; ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="no-stats">
                        <p>Team statistics not available.</p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Form & Head-to-Head Section -->
            <div class="match-section form-section glass-panel">
                <h2 class="section-title">
                    <i class="fas fa-chart-simple" style="color: #c8f064;"></i>
                    Form & Head-to-Head
                </h2>
                
                <div class="form-comparison">
                    <div class="form-column home">
                        <h4 class="form-column-title"><?php echo $homeTeam ? $homeTeam->name : 'Home'; ?> Form</h4>
                        <div class="form-results">
                            <?php if (!empty($homeForm)): ?>
                                <?php foreach ($homeForm as $result): ?>
                                    <span class="form-result <?php echo strtolower($result['result']); ?>">
                                        <?php echo $result['result']; ?>
                                    </span>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <span class="form-empty">No recent games</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="form-column away">
                        <h4 class="form-column-title"><?php echo $awayTeam ? $awayTeam->name : 'Away'; ?> Form</h4>
                        <div class="form-results">
                            <?php if (!empty($awayForm)): ?>
                                <?php foreach ($awayForm as $result): ?>
                                    <span class="form-result <?php echo strtolower($result['result']); ?>">
                                        <?php echo $result['result']; ?>
                                    </span>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <span class="form-empty">No recent games</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <?php if ($h2h && $h2h['matches']): ?>
                    <div class="h2h-section">
                        <h4 class="h2h-title">Head-to-Head Record</h4>
                        <div class="h2h-record">
                            <span class="h2h-wins"><?php echo $h2h['wins']; ?> Wins</span>
                            <span class="h2h-draws"><?php echo $h2h['draws']; ?> Draws</span>
                            <span class="h2h-losses"><?php echo $h2h['losses']; ?> Losses</span>
                        </div>
                        <div class="h2h-matches">
                            <?php foreach (array_slice($h2h['matches'], 0, 5) as $h2hMatch): ?>
                                <div class="h2h-match">
                                    <span class="h2h-date"><?php echo date('M j, Y', strtotime($h2hMatch['date'])); ?></span>
                                    <span class="h2h-result <?php echo strtolower($h2hMatch['result']); ?>">
                                        <?php echo $h2hMatch['result'] === 'W' ? 'Win' : ($h2hMatch['result'] === 'L' ? 'Loss' : 'Draw'); ?>
                                    </span>
                                    <span class="h2h-score"><?php echo $h2hMatch['score']; ?>-<?php echo $h2hMatch['opponent_score']; ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

        </div>
    </div>
</div>

<style>
/* Match Detail Styles */
.match-detail-container {
    padding: 24px 0 48px;
}

.back-nav {
    margin-bottom: 16px;
}

.back-link {
    color: rgba(232, 237, 245, 0.5);
    text-decoration: none;
    font-size: 14px;
    transition: color 0.3s ease;
}

.back-link:hover {
    color: #c8f064;
}

/* Match Header */
.match-header {
    padding: 24px;
    border-radius: 12px;
    margin-bottom: 24px;
    background: rgba(10, 14, 26, 0.6);
    backdrop-filter: blur(10px);
    border: 1px solid rgba(200, 240, 100, 0.06);
}

.match-header-top {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 16px;
    margin-bottom: 20px;
    flex-wrap: wrap;
}

.match-league {
    font-size: 13px;
    color: rgba(232, 237, 245, 0.4);
}

.match-sport {
    font-size: 13px;
    color: rgba(232, 237, 245, 0.3);
}

.match-status {
    font-size: 12px;
    padding: 2px 12px;
    border-radius: 10px;
    font-weight: 500;
}

.match-status.status-scheduled {
    color: #ED8936;
    background: rgba(237, 137, 54, 0.1);
}

.match-status.status-live {
    color: #48BB78;
    background: rgba(72, 187, 120, 0.1);
    animation: pulse-dot 2s infinite;
}

.match-status.status-completed {
    color: rgba(232, 237, 245, 0.4);
    background: rgba(255, 255, 255, 0.05);
}

.match-teams {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 16px;
}

.match-team {
    display: flex;
    align-items: center;
    gap: 16px;
    flex: 1;
}

.match-team.home {
    justify-content: flex-start;
}

.match-team.away {
    justify-content: flex-end;
}

.match-team-logo {
    flex-shrink: 0;
}

.match-team-logo img {
    border-radius: 8px;
    object-fit: contain;
}

.match-team-placeholder {
    width: 64px;
    height: 64px;
    border-radius: 8px;
    background: rgba(255, 255, 255, 0.05);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
    font-weight: 700;
    color: rgba(232, 237, 245, 0.2);
}

.match-team-info {
    display: flex;
    flex-direction: column;
}

.match-team-name {
    font-size: 16px;
    font-weight: 600;
    color: #e8edf5;
}

.match-team-abbr {
    font-size: 12px;
    color: rgba(232, 237, 245, 0.3);
}

.match-team-city {
    font-size: 12px;
    color: rgba(232, 237, 245, 0.2);
}

.match-team-score {
    font-size: 32px;
    font-weight: 700;
    color: #e8edf5;
}

.match-team-score .scheduled {
    color: rgba(232, 237, 245, 0.2);
}

.match-vs {
    display: flex;
    flex-direction: column;
    align-items: center;
    padding: 0 16px;
}

.match-vs-text {
    font-size: 18px;
    font-weight: 700;
    color: rgba(232, 237, 245, 0.2);
}

.match-date {
    font-size: 13px;
    color: rgba(232, 237, 245, 0.4);
}

.match-time {
    font-size: 13px;
    color: rgba(232, 237, 245, 0.3);
}

.match-venue {
    font-size: 12px;
    color: rgba(232, 237, 245, 0.2);
}

.match-period {
    text-align: center;
    margin-top: 16px;
    padding-top: 16px;
    border-top: 1px solid rgba(255, 255, 255, 0.05);
}

.period-label {
    font-size: 14px;
    color: rgba(232, 237, 245, 0.4);
}

/* Match Content Grid */
.match-content-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
}

.match-section {
    padding: 20px;
    border-radius: 10px;
    background: rgba(10, 14, 26, 0.6);
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255, 255, 255, 0.04);
}

.match-section.full-width {
    grid-column: 1 / -1;
}

.section-title {
    font-size: 16px;
    font-weight: 600;
    color: #e8edf5;
    margin: 0 0 16px;
    display: flex;
    align-items: center;
    gap: 8px;
}

/* Prediction Section */
.prediction-result {
    display: flex;
    flex-direction: column;
    gap: 16px;
}

.prediction-winner-display {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px;
    border-radius: 8px;
    background: rgba(200, 240, 100, 0.05);
    border: 1px solid rgba(200, 240, 100, 0.08);
}

.prediction-winner-label {
    font-size: 13px;
    color: rgba(232, 237, 245, 0.4);
}

.prediction-winner-team {
    font-size: 16px;
    font-weight: 600;
    color: #c8f064;
    display: flex;
    align-items: center;
    gap: 8px;
}

.prediction-winner-team img {
    border-radius: 4px;
}

.prediction-metrics {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 12px;
}

.metric-item {
    text-align: center;
    padding: 8px;
    border-radius: 6px;
    background: rgba(255, 255, 255, 0.02);
}

.metric-value {
    font-size: 18px;
    font-weight: 700;
    display: block;
}

.metric-label {
    font-size: 11px;
    color: rgba(232, 237, 245, 0.3);
}

.prediction-score {
    text-align: center;
    padding: 8px;
    border-radius: 6px;
    background: rgba(255, 255, 255, 0.02);
}

.score-label {
    font-size: 12px;
    color: rgba(232, 237, 245, 0.3);
    display: block;
}

.score-value {
    font-size: 20px;
    font-weight: 700;
    color: #e8edf5;
}

.prediction-summary p {
    font-size: 14px;
    color: rgba(232, 237, 245, 0.5);
    margin: 0;
    line-height: 1.6;
}

.prediction-actual-result {
    text-align: center;
}

.result-badge {
    padding: 4px 16px;
    border-radius: 12px;
    font-size: 13px;
    font-weight: 500;
}

.result-badge.correct {
    color: #48BB78;
    background: rgba(72, 187, 120, 0.1);
}

.result-badge.incorrect {
    color: #FC8181;
    background: rgba(252, 129, 129, 0.1);
}

/* Odds Section */
.odds-table-wrapper {
    overflow-x: auto;
}

.odds-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 14px;
}

.odds-table thead th {
    text-align: left;
    padding: 8px 12px;
    color: rgba(232, 237, 245, 0.3);
    font-weight: 500;
    font-size: 11px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.05);
}

.odds-table tbody td {
    padding: 8px 12px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.03);
}

.bookmaker-name {
    font-weight: 500;
    color: rgba(232, 237, 245, 0.6);
}

.odds-value {
    font-weight: 500;
}

.odds-value.favorite {
    color: #48BB78;
}

.odds-value.underdog {
    color: #FC8181;
}

/* Insights Section */
.insights-list {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.insight-item {
    padding: 12px;
    border-radius: 8px;
    background: rgba(255, 255, 255, 0.02);
    border-left: 3px solid rgba(200, 240, 100, 0.2);
}

.insight-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 4px;
}

.insight-type {
    font-size: 12px;
    font-weight: 500;
    color: rgba(232, 237, 245, 0.4);
    text-transform: uppercase;
}

.insight-roi {
    font-size: 14px;
    font-weight: 600;
}

.insight-recommendation {
    font-size: 14px;
    color: rgba(232, 237, 245, 0.6);
    margin: 4px 0;
}

.insight-footer {
    display: flex;
    justify-content: space-between;
    font-size: 12px;
    color: rgba(232, 237, 245, 0.3);
}

/* Statistics Section */
.stats-comparison {
    display: grid;
    grid-template-columns: 1fr auto 1fr;
    gap: 16px;
    align-items: start;
}

.stat-column {
    display: flex;
    flex-direction: column;
}

.stat-column-title {
    font-size: 14px;
    font-weight: 600;
    color: #e8edf5;
    margin: 0 0 8px;
    text-align: center;
}

.stat-items {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.stat-item {
    display: flex;
    justify-content: space-between;
    padding: 4px 8px;
    border-radius: 4px;
    background: rgba(255, 255, 255, 0.02);
}

.stat-label {
    font-size: 13px;
    color: rgba(232, 237, 245, 0.4);
}

.stat-value {
    font-size: 13px;
    font-weight: 500;
    color: #e8edf5;
}

.stat-divider {
    font-size: 14px;
    font-weight: 700;
    color: rgba(232, 237, 245, 0.1);
    padding: 8px 0;
    align-self: center;
}

/* Form Section */
.form-comparison {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 24px;
    margin-bottom: 20px;
}

.form-column-title {
    font-size: 14px;
    font-weight: 600;
    color: #e8edf5;
    margin: 0 0 8px;
}

.form-results {
    display: flex;
    gap: 6px;
}

.form-result {
    width: 32px;
    height: 32px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 6px;
    font-size: 13px;
    font-weight: 700;
}

.form-result.w {
    color: #48BB78;
    background: rgba(72, 187, 120, 0.15);
}

.form-result.l {
    color: #FC8181;
    background: rgba(252, 129, 129, 0.15);
}

.form-result.d {
    color: #ED8936;
    background: rgba(237, 137, 54, 0.15);
}

.form-empty {
    font-size: 13px;
    color: rgba(232, 237, 245, 0.2);
}

/* H2H Section */
.h2h-section {
    margin-top: 16px;
    padding-top: 16px;
    border-top: 1px solid rgba(255, 255, 255, 0.05);
}

.h2h-title {
    font-size: 14px;
    font-weight: 600;
    color: #e8edf5;
    margin: 0 0 8px;
}

.h2h-record {
    display: flex;
    gap: 16px;
    margin-bottom: 12px;
}

.h2h-wins {
    color: #48BB78;
}

.h2h-draws {
    color: #ED8936;
}

.h2h-losses {
    color: #FC8181;
}

.h2h-matches {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.h2h-match {
    display: flex;
    gap: 16px;
    font-size: 13px;
    padding: 4px 8px;
    border-radius: 4px;
    background: rgba(255, 255, 255, 0.02);
}

.h2h-date {
    color: rgba(232, 237, 245, 0.3);
}

.h2h-result {
    font-weight: 500;
}

.h2h-result.win {
    color: #48BB78;
}

.h2h-result.loss {
    color: #FC8181;
}

.h2h-result.draw {
    color: #ED8936;
}

.h2h-score {
    color: rgba(232, 237, 245, 0.5);
}

/* Responsive */
@media (max-width: 1024px) {
    .match-content-grid {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 768px) {
    .match-teams {
        flex-direction: column;
        gap: 12px;
    }
    
    .match-team {
        width: 100%;
        justify-content: center;
    }
    
    .match-team.away {
        flex-direction: row-reverse;
    }
    
    .match-vs {
        padding: 8px 0;
    }
    
    .prediction-metrics {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .stats-comparison {
        grid-template-columns: 1fr;
    }
    
    .stat-divider {
        padding: 8px 0;
    }
    
    .form-comparison {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 480px) {
    .match-team-score {
        font-size: 24px;
    }
    
    .match-team-logo img {
        width: 40px;
        height: 40px;
    }
    
    .match-team-placeholder {
        width: 40px;
        height: 40px;
        font-size: 14px;
    }
    
    .prediction-metrics {
        grid-template-columns: 1fr 1fr;
    }
}
</style>

<?php
// Include footer
require_once __DIR__ . '/../includes/footer.php';
?>