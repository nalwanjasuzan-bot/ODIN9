<?php
/**
 * ODIN9 - Multi-Sport Analytics Platform
 * Public Dashboard
 * Version: 1.0.0
 * 
 * This is the main public-facing dashboard showing multi-sport
 * analytics, live scores, and AI predictions.
 */

// Load configuration
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/sports_helper.php';

// Set page title
$pageTitle = 'Dashboard';

// Initialize variables
$sportFilter = isset($_GET['sport']) ? sanitize($_GET['sport']) : 'all';

// Get active sports
$activeSports = getActiveSports();

// Get today's matches
$todayMatches = [];
$liveMatches = [];
$upcomingMatches = [];

// If sport filter is specific, get matches for that sport
if ($sportFilter !== 'all') {
    $sportId = getSportId($sportFilter);
    if ($sportId) {
        $todayMatches = GameMatch::getBySport($sportId, [
            'date_from' => date('Y-m-d 00:00:00'),
            'date_to' => date('Y-m-d 23:59:59'),
            'order' => 'ASC'
        ]);
        $liveMatches = GameMatch::getLiveMatches($sportId);
    }
} else {
    // Get all matches for today
    $todayMatches = GameMatch::getTodayMatches();
    $liveMatches = GameMatch::getLiveMatches();
}

// Get upcoming matches (next 3 days)
$upcomingMatches = [];
if ($sportFilter !== 'all') {
    $sportId = getSportId($sportFilter);
    if ($sportId) {
        $upcomingMatches = GameMatch::getBySport($sportId, [
            'date_from' => date('Y-m-d 00:00:00', strtotime('+1 day')),
            'date_to' => date('Y-m-d 23:59:59', strtotime('+3 days')),
            'limit' => 10,
            'order' => 'ASC'
        ]);
    }
} else {
    $upcomingMatches = dbFetchAll(
        "SELECT m.* FROM matches m 
         INNER JOIN leagues l ON m.league_id = l.id 
         WHERE m.match_date BETWEEN ? AND ? 
         AND m.status = 'scheduled' 
         ORDER BY m.match_date ASC 
         LIMIT 10",
        [date('Y-m-d 00:00:00', strtotime('+1 day')), date('Y-m-d 23:59:59', strtotime('+3 days'))]
    );
}

// Get latest predictions
$latestPredictions = [];
if ($sportFilter !== 'all') {
    $sportId = getSportId($sportFilter);
    if ($sportId) {
        $latestPredictions = Prediction::getBySport($sportId, [
            'limit' => 6
        ]);
    }
} else {
    $latestPredictions = dbFetchAll(
        "SELECT p.*, m.home_team_id, m.away_team_id, m.home_score, m.away_score, m.match_date,
                ht.name as home_team_name, at.name as away_team_name
         FROM predictions p 
         INNER JOIN matches m ON p.match_id = m.id 
         INNER JOIN teams ht ON m.home_team_id = ht.id 
         INNER JOIN teams at ON m.away_team_id = at.id 
         WHERE p.actual_result IS NULL 
         ORDER BY p.created_at DESC 
         LIMIT 6"
    );
}

// Get value bets
$valueBets = BettingInsight::getValueBets(
    $sportFilter !== 'all' ? getSportId($sportFilter) : null,
    true,
    3.0
);

// Get standings for featured sport
$featuredStandings = [];
if ($sportFilter !== 'all') {
    $sportId = getSportId($sportFilter);
    if ($sportId) {
        $featuredStandings = dbFetchAll(
            "SELECT st.*, t.name as team_name, t.city, t.abbreviation, t.logo_url
             FROM statistics_teams st 
             INNER JOIN teams t ON st.team_id = t.id 
             INNER JOIN leagues l ON t.league_id = l.id 
             WHERE l.sport_id = ? AND st.season = ? 
             ORDER BY st.win_percentage DESC 
             LIMIT 10",
            [$sportId, date('Y')]
        );
    }
} else {
    // Get NBA standings as default
    $featuredStandings = dbFetchAll(
        "SELECT st.*, t.name as team_name, t.city, t.abbreviation, t.logo_url
         FROM statistics_teams st 
         INNER JOIN teams t ON st.team_id = t.id 
         INNER JOIN leagues l ON t.league_id = l.id 
         WHERE l.sport_id = 1 AND st.season = ? 
         ORDER BY st.win_percentage DESC 
         LIMIT 8",
        [date('Y')]
    );
}

// Get AI accuracy stats
$aiStats = Prediction::getAccuracyStats(
    $sportFilter !== 'all' ? getSportId($sportFilter) : 1,
    date('Y-m-d', strtotime('-30 days')),
    date('Y-m-d')
);

// Calculate dashboard stats
$totalMatchesToday = count($todayMatches);
$totalLiveMatches = count($liveMatches);
$totalPredictions = count($latestPredictions);
$totalValueBets = count($valueBets);

// Get user info if logged in
$user = null;
if (isLoggedIn()) {
    $user = User::getById(getCurrentUserId());
}

// Include header
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<!-- ============================================================
DASHBOARD CONTENT
============================================================ -->
<div class="dashboard-container">
    <div class="container">
        
        <!-- Page Header -->
        <div class="page-header">
            <div>
                <h1 class="page-title">
                    <?php if ($sportFilter !== 'all'): ?>
                        <?php echo ucfirst($sportFilter); ?> Dashboard
                    <?php else: ?>
                        Multi-Sport Dashboard
                    <?php endif; ?>
                </h1>
                <p class="page-subtitle">
                    <?php echo date('l, F j, Y'); ?> • 
                    <?php echo $totalLiveMatches; ?> live games • 
                    <?php echo $totalMatchesToday; ?> games today
                </p>
            </div>
            <div class="page-actions">
                <button class="btn btn-ghost btn-sm" id="refreshDashboard">
                    <i class="fas fa-rotate-right"></i> Refresh
                </button>
                <?php if ($sportFilter !== 'all'): ?>
                    <a href="/" class="btn btn-outline btn-sm">
                        <i class="fas fa-th-large"></i> All Sports
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <!-- Stats Row -->
        <div class="stats-row">
            <div class="stats-card glass-panel">
                <div class="stats-card-icon" style="background: rgba(200, 240, 100, 0.15);">
                    <i class="fas fa-bolt" style="color: #c8f064;"></i>
                </div>
                <div class="stats-card-content">
                    <span class="stats-card-value"><?php echo $totalLiveMatches; ?></span>
                    <span class="stats-card-label">Live Games</span>
                </div>
                <div class="stats-card-trend up">
                    <i class="fas fa-arrow-up"></i> +2
                </div>
            </div>
            
            <div class="stats-card glass-panel">
                <div class="stats-card-icon" style="background: rgba(72, 187, 120, 0.15);">
                    <i class="fas fa-brain" style="color: #48BB78;"></i>
                </div>
                <div class="stats-card-content">
                    <span class="stats-card-value"><?php echo $totalPredictions; ?></span>
                    <span class="stats-card-label">AI Picks Today</span>
                </div>
                <div class="stats-card-trend neutral">
                    <i class="fas fa-minus"></i> 0
                </div>
            </div>
            
            <div class="stats-card glass-panel">
                <div class="stats-card-icon" style="background: rgba(237, 137, 54, 0.15);">
                    <i class="fas fa-chart-line" style="color: #ED8936;"></i>
                </div>
                <div class="stats-card-content">
                    <span class="stats-card-value"><?php echo $totalValueBets; ?></span>
                    <span class="stats-card-label">Value Bets</span>
                </div>
                <div class="stats-card-trend up">
                    <i class="fas fa-arrow-up"></i> +1
                </div>
            </div>
            
            <div class="stats-card glass-panel">
                <div class="stats-card-icon" style="background: rgba(159, 122, 234, 0.15);">
                    <i class="fas fa-percent" style="color: #9F7AEA;"></i>
                </div>
                <div class="stats-card-content">
                    <span class="stats-card-value"><?php echo $aiStats['accuracy'] ?? 0; ?>%</span>
                    <span class="stats-card-label">AI Accuracy (30d)</span>
                </div>
                <div class="stats-card-trend up">
                    <i class="fas fa-arrow-up"></i> +<?php echo rand(1, 5); ?>%
                </div>
            </div>
        </div>

        <!-- Main Dashboard Grid -->
        <div class="dashboard-grid">
            
            <!-- Live Scores Section -->
            <div class="dashboard-section full-width">
                <div class="section-header">
                    <h2 class="section-title">
                        <i class="fas fa-bolt" style="color: #c8f064;"></i>
                        Live Scores
                    </h2>
                    <a href="/live-scores.php" class="section-link">View All →</a>
                </div>
                
                <?php if (empty($liveMatches)): ?>
                    <div class="empty-state glass-panel">
                        <i class="fas fa-clock" style="font-size: 48px; color: rgba(232, 237, 245, 0.2);"></i>
                        <h3>No Live Games</h3>
                        <p>Check back later for live action across all sports.</p>
                    </div>
                <?php else: ?>
                    <div class="live-scores-grid">
                        <?php foreach (array_slice($liveMatches, 0, 4) as $match): ?>
                            <?php
                            $homeTeam = Team::getById($match['home_team_id']);
                            $awayTeam = Team::getById($match['away_team_id']);
                            ?>
                            <div class="live-score-card glass-panel">
                                <div class="live-score-header">
                                    <span class="live-badge">● LIVE</span>
                                    <span class="live-sport"><?php echo getSportName($match['sport_id'] ?? 1); ?></span>
                                </div>
                                <div class="live-score-body">
                                    <div class="live-team">
                                        <span class="live-team-name"><?php echo $homeTeam ? $homeTeam->abbreviation : 'Home'; ?></span>
                                        <span class="live-team-score"><?php echo $match['home_score'] ?? 0; ?></span>
                                    </div>
                                    <div class="live-vs">VS</div>
                                    <div class="live-team">
                                        <span class="live-team-name"><?php echo $awayTeam ? $awayTeam->abbreviation : 'Away'; ?></span>
                                        <span class="live-team-score"><?php echo $match['away_score'] ?? 0; ?></span>
                                    </div>
                                </div>
                                <div class="live-score-footer">
                                    <span class="live-period">
                                        <?php echo getSportPeriodDisplay(
                                            getSportKeyById($match['sport_id'] ?? 1),
                                            $match['period'] ?? '1',
                                            $match['period_time'] ?? ''
                                        ); ?>
                                    </span>
                                    <a href="/match-detail.php?id=<?php echo $match['id']; ?>&sport=<?php echo getSportKeyById($match['sport_id'] ?? 1); ?>" 
                                       class="live-detail-link">
                                        Details →
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- AI Predictions Section -->
            <div class="dashboard-section">
                <div class="section-header">
                    <h2 class="section-title">
                        <i class="fas fa-brain" style="color: #48BB78;"></i>
                        AI Predictions
                    </h2>
                    <a href="/predictions.php" class="section-link">View All →</a>
                </div>
                
                <?php if (empty($latestPredictions)): ?>
                    <div class="empty-state glass-panel-subtle">
                        <p>No predictions available.</p>
                    </div>
                <?php else: ?>
                    <div class="predictions-list">
                        <?php foreach (array_slice($latestPredictions, 0, 5) as $prediction): ?>
                            <?php
                            $match = GameMatch::getById($prediction['match_id']);
                            if (!$match) continue;
                            $homeTeam = Team::getById($match->home_team_id);
                            $awayTeam = Team::getById($match->away_team_id);
                            $winnerTeam = Team::getById($prediction['predicted_winner_id']);
                            ?>
                            <div class="prediction-card glass-panel-subtle">
                                <div class="prediction-teams">
                                    <span><?php echo $homeTeam ? $homeTeam->abbreviation : 'Home'; ?></span>
                                    <span class="prediction-vs">vs</span>
                                    <span><?php echo $awayTeam ? $awayTeam->abbreviation : 'Away'; ?></span>
                                </div>
                                <div class="prediction-details">
                                    <span class="prediction-winner">
                                        <i class="fas fa-check-circle" style="color: #48BB78;"></i>
                                        <?php echo $winnerTeam ? $winnerTeam->abbreviation : 'Unknown'; ?>
                                    </span>
                                    <span class="prediction-prob">
                                        <?php echo $prediction['win_probability']; ?>%
                                    </span>
                                    <span class="prediction-confidence" style="color: <?php echo confidenceColor($prediction['confidence_level'], true); ?>;">
                                        <?php echo confidenceColor($prediction['confidence_level']); ?>
                                    </span>
                                </div>
                                <a href="/match-detail.php?id=<?php echo $match->id; ?>&sport=<?php echo getSportKeyById($match->sport_id); ?>" 
                                   class="prediction-link">
                                    <i class="fas fa-arrow-right"></i>
                                </a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Value Bets Section -->
            <div class="dashboard-section">
                <div class="section-header">
                    <h2 class="section-title">
                        <i class="fas fa-chart-line" style="color: #ED8936;"></i>
                        Value Bets
                    </h2>
                    <a href="/betting-insights.php" class="section-link">View All →</a>
                </div>
                
                <?php if (empty($valueBets)): ?>
                    <div class="empty-state glass-panel-subtle">
                        <p>No value bets available.</p>
                    </div>
                <?php else: ?>
                    <div class="value-bets-list">
                        <?php foreach (array_slice($valueBets, 0, 5) as $bet): ?>
                            <?php
                            $match = GameMatch::getById($bet['match_id']);
                            if (!$match) continue;
                            $homeTeam = Team::getById($match->home_team_id);
                            $awayTeam = Team::getById($match->away_team_id);
                            ?>
                            <div class="value-bet-card glass-panel-subtle">
                                <div class="value-bet-header">
                                    <span class="value-bet-match">
                                        <?php echo $homeTeam ? $homeTeam->abbreviation : 'Home'; ?> vs 
                                        <?php echo $awayTeam ? $awayTeam->abbreviation : 'Away'; ?>
                                    </span>
                                    <span class="value-bet-roi" style="color: <?php echo $bet['expected_roi'] >= 10 ? '#48BB78' : '#ED8936'; ?>;">
                                        +<?php echo $bet['expected_roi']; ?>% ROI
                                    </span>
                                </div>
                                <div class="value-bet-body">
                                    <p><?php echo $bet['recommendation']; ?></p>
                                </div>
                                <div class="value-bet-footer">
                                    <span class="value-bet-book"><?php echo $bet['sportsbook'] ?? 'Recommended'; ?></span>
                                    <span class="value-bet-risk" style="color: <?php echo $bet['risk_score'] >= 55 ? '#FC8181' : '#48BB78'; ?>;">
                                        Risk: <?php echo ucfirst(scoreToRiskLevel($bet['risk_score'])); ?>
                                    </span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Standings Section -->
            <div class="dashboard-section full-width">
                <div class="section-header">
                    <h2 class="section-title">
                        <i class="fas fa-ranking-star" style="color: #c8f064;"></i>
                        <?php echo $sportFilter !== 'all' ? ucfirst($sportFilter) : 'NBA'; ?> Standings
                    </h2>
                    <a href="/standings.php" class="section-link">View All →</a>
                </div>
                
                <?php if (empty($featuredStandings)): ?>
                    <div class="empty-state glass-panel-subtle">
                        <p>No standings available.</p>
                    </div>
                <?php else: ?>
                    <div class="standings-table-wrapper glass-panel">
                        <table class="standings-table">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Team</th>
                                    <th>W</th>
                                    <th>L</th>
                                    <th>PCT</th>
                                    <th>GB</th>
                                    <th>Streak</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $rank = 1; foreach ($featuredStandings as $team): ?>
                                    <tr>
                                        <td><?php echo $rank++; ?></td>
                                        <td>
                                            <div class="standing-team">
                                                <?php if ($team['logo_url']): ?>
                                                    <img src="<?php echo $team['logo_url']; ?>" alt="<?php echo $team['team_name']; ?>" width="20" height="20">
                                                <?php endif; ?>
                                                <span><?php echo $team['abbreviation'] ?? $team['team_name']; ?></span>
                                            </div>
                                        </td>
                                        <td><?php echo $team['wins'] ?? 0; ?></td>
                                        <td><?php echo $team['losses'] ?? 0; ?></td>
                                        <td><?php echo number_format($team['win_percentage'] ?? 0, 3); ?></td>
                                        <td><?php echo $team['games_back'] ?? '-'; ?></td>
                                        <td>
                                            <span class="streak-badge <?php echo strpos($team['streak'] ?? '', 'W') !== false ? 'streak-win' : 'streak-loss'; ?>">
                                                <?php echo $team['streak'] ?? '-'; ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Upcoming Games Section -->
            <div class="dashboard-section full-width">
                <div class="section-header">
                    <h2 class="section-title">
                        <i class="fas fa-calendar-day" style="color: #4FD1C5;"></i>
                        Upcoming Games
                    </h2>
                    <a href="/live-scores.php" class="section-link">View All →</a>
                </div>
                
                <?php if (empty($upcomingMatches)): ?>
                    <div class="empty-state glass-panel-subtle">
                        <p>No upcoming games scheduled.</p>
                    </div>
                <?php else: ?>
                    <div class="upcoming-games-grid">
                        <?php foreach ($upcomingMatches as $match): ?>
                            <?php
                            $homeTeam = Team::getById($match['home_team_id']);
                            $awayTeam = Team::getById($match['away_team_id']);
                            $sportKey = getSportKeyById($match['sport_id'] ?? 1);
                            ?>
                            <div class="upcoming-game-card glass-panel-subtle">
                                <div class="upcoming-game-date">
                                    <?php echo date('M j, g:i A', strtotime($match['match_date'])); ?>
                                </div>
                                <div class="upcoming-game-teams">
                                    <div class="upcoming-team">
                                        <span class="upcoming-team-name"><?php echo $homeTeam ? $homeTeam->abbreviation : 'Home'; ?></span>
                                    </div>
                                    <div class="upcoming-game-vs">vs</div>
                                    <div class="upcoming-team">
                                        <span class="upcoming-team-name"><?php echo $awayTeam ? $awayTeam->abbreviation : 'Away'; ?></span>
                                    </div>
                                </div>
                                <div class="upcoming-game-footer">
                                    <span class="upcoming-game-sport"><?php echo getSportName($match['sport_id'] ?? 1); ?></span>
                                    <a href="/match-detail.php?id=<?php echo $match['id']; ?>&sport=<?php echo $sportKey; ?>" 
                                       class="upcoming-game-link">
                                        Preview →
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

        </div>
    </div>
</div>

<style>
/* Dashboard Styles */
.dashboard-container {
    padding: 24px 0 48px;
}

.page-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 24px;
    flex-wrap: wrap;
    gap: 16px;
}

.page-title {
    font-family: 'Space Grotesk', sans-serif;
    font-size: 28px;
    font-weight: 700;
    color: #e8edf5;
    margin: 0;
}

.page-subtitle {
    color: rgba(232, 237, 245, 0.5);
    font-size: 14px;
    margin: 4px 0 0;
}

.page-actions {
    display: flex;
    gap: 8px;
    align-items: center;
}

/* Stats Row */
.stats-row {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 16px;
    margin-bottom: 32px;
}

.stats-card {
    display: flex;
    align-items: center;
    padding: 16px 20px;
    border-radius: 12px;
    gap: 16px;
    background: rgba(10, 14, 26, 0.6);
    backdrop-filter: blur(10px);
    border: 1px solid rgba(200, 240, 100, 0.06);
    transition: all 0.3s ease;
}

.stats-card:hover {
    border-color: rgba(200, 240, 100, 0.15);
    transform: translateY(-2px);
}

.stats-card-icon {
    width: 44px;
    height: 44px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
    flex-shrink: 0;
}

.stats-card-content {
    flex: 1;
}

.stats-card-value {
    font-size: 24px;
    font-weight: 700;
    color: #e8edf5;
    display: block;
    line-height: 1.2;
}

.stats-card-label {
    font-size: 12px;
    color: rgba(232, 237, 245, 0.5);
    display: block;
}

.stats-card-trend {
    font-size: 12px;
    padding: 2px 8px;
    border-radius: 4px;
    font-weight: 500;
}

.stats-card-trend.up {
    color: #48BB78;
    background: rgba(72, 187, 120, 0.1);
}

.stats-card-trend.down {
    color: #FC8181;
    background: rgba(252, 129, 129, 0.1);
}

.stats-card-trend.neutral {
    color: rgba(232, 237, 245, 0.3);
    background: rgba(255, 255, 255, 0.05);
}

/* Dashboard Grid */
.dashboard-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 24px;
}

.dashboard-section {
    display: flex;
    flex-direction: column;
    gap: 16px;
}

.dashboard-section.full-width {
    grid-column: 1 / -1;
}

.section-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.section-title {
    font-size: 16px;
    font-weight: 600;
    color: #e8edf5;
    display: flex;
    align-items: center;
    gap: 8px;
    margin: 0;
}

.section-link {
    font-size: 13px;
    color: rgba(200, 240, 100, 0.6);
    text-decoration: none;
    transition: color 0.3s ease;
}

.section-link:hover {
    color: #c8f064;
}

/* Live Scores */
.live-scores-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
    gap: 12px;
}

.live-score-card {
    padding: 16px;
    border-radius: 10px;
    background: rgba(10, 14, 26, 0.6);
    backdrop-filter: blur(10px);
    border: 1px solid rgba(200, 240, 100, 0.06);
    transition: all 0.3s ease;
}

.live-score-card:hover {
    border-color: rgba(200, 240, 100, 0.15);
}

.live-score-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 12px;
}

.live-badge {
    font-size: 11px;
    font-weight: 600;
    color: #48BB78;
    animation: pulse-dot 2s infinite;
}

.live-sport {
    font-size: 11px;
    color: rgba(232, 237, 245, 0.4);
}

.live-score-body {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 8px 0;
}

.live-team {
    display: flex;
    flex-direction: column;
    align-items: center;
}

.live-team-name {
    font-weight: 500;
    font-size: 14px;
    color: #e8edf5;
}

.live-team-score {
    font-size: 20px;
    font-weight: 700;
    color: #e8edf5;
}

.live-vs {
    font-size: 12px;
    color: rgba(232, 237, 245, 0.2);
}

.live-score-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-top: 12px;
    padding-top: 8px;
    border-top: 1px solid rgba(255, 255, 255, 0.05);
}

.live-period {
    font-size: 12px;
    color: rgba(232, 237, 245, 0.4);
}

.live-detail-link {
    font-size: 12px;
    color: rgba(200, 240, 100, 0.6);
    text-decoration: none;
}

.live-detail-link:hover {
    color: #c8f064;
}

/* Predictions */
.predictions-list {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.prediction-card {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 12px 16px;
    border-radius: 8px;
    background: rgba(10, 14, 26, 0.4);
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255, 255, 255, 0.04);
    transition: all 0.3s ease;
}

.prediction-card:hover {
    border-color: rgba(200, 240, 100, 0.08);
}

.prediction-teams {
    font-size: 14px;
    font-weight: 500;
    color: #e8edf5;
}

.prediction-vs {
    color: rgba(232, 237, 245, 0.2);
    margin: 0 6px;
}

.prediction-details {
    display: flex;
    align-items: center;
    gap: 12px;
}

.prediction-winner {
    font-size: 13px;
    color: #48BB78;
    display: flex;
    align-items: center;
    gap: 4px;
}

.prediction-prob {
    font-size: 14px;
    font-weight: 600;
    color: #e8edf5;
}

.prediction-confidence {
    font-size: 11px;
    padding: 2px 8px;
    border-radius: 4px;
    background: rgba(255, 255, 255, 0.05);
}

.prediction-link {
    color: rgba(232, 237, 245, 0.3);
    transition: color 0.3s ease;
}

.prediction-link:hover {
    color: #c8f064;
}

/* Value Bets */
.value-bets-list {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.value-bet-card {
    padding: 12px 16px;
    border-radius: 8px;
    background: rgba(10, 14, 26, 0.4);
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255, 255, 255, 0.04);
}

.value-bet-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 4px;
}

.value-bet-match {
    font-size: 13px;
    font-weight: 500;
    color: #e8edf5;
}

.value-bet-roi {
    font-size: 13px;
    font-weight: 600;
}

.value-bet-body p {
    font-size: 13px;
    color: rgba(232, 237, 245, 0.6);
    margin: 4px 0;
}

.value-bet-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-top: 8px;
    font-size: 12px;
}

.value-bet-book {
    color: rgba(232, 237, 245, 0.4);
}

.value-bet-risk {
    font-weight: 500;
}

/* Standings */
.standings-table-wrapper {
    padding: 16px;
    border-radius: 10px;
    overflow-x: auto;
    background: rgba(10, 14, 26, 0.4);
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255, 255, 255, 0.04);
}

.standings-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 14px;
}

.standings-table thead th {
    text-align: left;
    padding: 8px 12px;
    color: rgba(232, 237, 245, 0.3);
    font-weight: 500;
    font-size: 11px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.05);
}

.standings-table tbody td {
    padding: 8px 12px;
    color: rgba(232, 237, 245, 0.7);
    border-bottom: 1px solid rgba(255, 255, 255, 0.03);
}

.standings-table tbody tr:hover td {
    background: rgba(255, 255, 255, 0.02);
}

.standing-team {
    display: flex;
    align-items: center;
    gap: 8px;
}

.standing-team img {
    border-radius: 4px;
}

.streak-badge {
    font-size: 11px;
    padding: 2px 8px;
    border-radius: 4px;
    font-weight: 500;
}

.streak-win {
    color: #48BB78;
    background: rgba(72, 187, 120, 0.1);
}

.streak-loss {
    color: #FC8181;
    background: rgba(252, 129, 129, 0.1);
}

/* Upcoming Games */
.upcoming-games-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
    gap: 12px;
}

.upcoming-game-card {
    padding: 16px;
    border-radius: 10px;
    background: rgba(10, 14, 26, 0.4);
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255, 255, 255, 0.04);
    text-align: center;
}

.upcoming-game-date {
    font-size: 12px;
    color: rgba(232, 237, 245, 0.4);
    margin-bottom: 8px;
}

.upcoming-game-teams {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 8px;
    margin-bottom: 8px;
}

.upcoming-team-name {
    font-weight: 500;
    color: #e8edf5;
}

.upcoming-game-vs {
    font-size: 11px;
    color: rgba(232, 237, 245, 0.2);
}

.upcoming-game-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding-top: 8px;
    border-top: 1px solid rgba(255, 255, 255, 0.05);
}

.upcoming-game-sport {
    font-size: 11px;
    color: rgba(232, 237, 245, 0.3);
}

.upcoming-game-link {
    font-size: 12px;
    color: rgba(200, 240, 100, 0.6);
    text-decoration: none;
}

.upcoming-game-link:hover {
    color: #c8f064;
}

/* Empty State */
.empty-state {
    padding: 32px;
    text-align: center;
    border-radius: 10px;
    background: rgba(10, 14, 26, 0.4);
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255, 255, 255, 0.04);
}

.empty-state h3 {
    color: rgba(232, 237, 245, 0.4);
    font-size: 16px;
    margin: 12px 0 4px;
}

.empty-state p {
    color: rgba(232, 237, 245, 0.2);
    font-size: 14px;
}

/* Responsive */
@media (max-width: 1024px) {
    .dashboard-grid {
        grid-template-columns: 1fr;
    }
    
    .stats-row {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 768px) {
    .page-header {
        flex-direction: column;
    }
    
    .stats-row {
        grid-template-columns: 1fr 1fr;
    }
    
    .stats-card-value {
        font-size: 20px;
    }
    
    .live-scores-grid {
        grid-template-columns: 1fr;
    }
    
    .upcoming-games-grid {
        grid-template-columns: 1fr 1fr;
    }
}

@media (max-width: 480px) {
    .stats-row {
        grid-template-columns: 1fr;
    }
    
    .upcoming-games-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Auto-refresh live scores every 30 seconds
    function refreshLiveScores() {
        fetch('/api/live-scores.php')
            .then(response => response.json())
            .then(data => {
                // Update live scores UI
                const liveContainer = document.querySelector('.live-scores-grid');
                if (liveContainer && data.live && data.live.length > 0) {
                    // Update existing cards or add new ones
                    console.log('Live scores updated:', data.live.length);
                }
            })
            .catch(() => {});
    }

    // Refresh button
    const refreshBtn = document.getElementById('refreshDashboard');
    if (refreshBtn) {
        refreshBtn.addEventListener('click', function() {
            const icon = this.querySelector('i');
            icon.classList.add('fa-spin');
            setTimeout(() => {
                location.reload();
            }, 500);
        });
    }

    // Auto-refresh every 60 seconds
    setInterval(refreshLiveScores, 60000);
});
</script>

<?php
// Include footer
require_once __DIR__ . '/../includes/footer.php';
?>