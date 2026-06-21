<?php
/**
 * ODIN9 - Multi-Sport Analytics Platform
 * AI Analyzer Page
 * Version: 1.0.0
 * 
 * This page provides on-demand AI analysis for sports matches
 * with interactive predictions and insights.
 */

// Load configuration
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/sports_helper.php';

// Load AI components
require_once __DIR__ . '/../ai/PredictionEngine.php';
require_once __DIR__ . '/../ai/Features.php';
require_once __DIR__ . '/../ai/Confidence.php';
require_once __DIR__ . '/../ai/SummaryGenerator.php';
require_once __DIR__ . '/../ai/SportAnalytics.php';

// Set page title
$pageTitle = 'AI Analyzer';

// Get parameters
$sportFilter = isset($_GET['sport']) ? sanitize($_GET['sport']) : 'all';
$matchId = isset($_GET['match_id']) ? (int)$_GET['match_id'] : 0;

// Get active sports
$activeSports = getActiveSports();

// Get available matches for analysis
$availableMatches = [];

if ($sportFilter !== 'all') {
    $sportId = getSportId($sportFilter);
    if ($sportId) {
        $availableMatches = GameMatch::getBySport($sportId, [
            'status' => 'scheduled',
            'date_from' => date('Y-m-d 00:00:00'),
            'date_to' => date('Y-m-d 23:59:59', strtotime('+7 days')),
            'order' => 'ASC',
            'limit' => 20
        ]);
    }
} else {
    $availableMatches = dbFetchAll(
        "SELECT m.*, l.name as league_name, s.display_name as sport_name,
         ht.name as home_team_name, at.name as away_team_name,
         ht.abbreviation as home_abbr, at.abbreviation as away_abbr
         FROM matches m
         INNER JOIN leagues l ON m.league_id = l.id
         INNER JOIN sports s ON l.sport_id = s.id
         INNER JOIN teams ht ON m.home_team_id = ht.id
         INNER JOIN teams at ON m.away_team_id = at.id
         WHERE m.status = 'scheduled'
         AND m.match_date BETWEEN ? AND ?
         ORDER BY m.match_date ASC
         LIMIT 20",
        [date('Y-m-d 00:00:00'), date('Y-m-d 23:59:59', strtotime('+7 days'))]
    );
}

// If a match is selected, generate AI analysis
$analysisResult = null;
$selectedMatch = null;

if ($matchId > 0) {
    $selectedMatch = GameMatch::getById($matchId);
    
    if ($selectedMatch) {
        // Gather match data for AI analysis
        $homeTeam = $selectedMatch->getHomeTeam();
        $awayTeam = $selectedMatch->getAwayTeam();
        $league = $selectedMatch->getLeague();
        $sportKey = getSportKeyById($selectedMatch->sport_id);
        
        // Get team statistics
        $homeStats = $homeTeam ? $homeTeam->getStats() : null;
        $awayStats = $awayTeam ? $awayTeam->getStats() : null;
        
        // Get team form
        $homeForm = $homeTeam ? $homeTeam->getForm(5) : [];
        $awayForm = $awayTeam ? $awayTeam->getForm(5) : [];
        
        // Get head-to-head
        $h2h = null;
        if ($homeTeam && $awayTeam) {
            $h2h = $homeTeam->getHeadToHead($awayTeam->id, 5);
        }
        
        // Prepare features for AI engine
        $features = [
            'home' => [
                'name' => $homeTeam ? $homeTeam->name : 'Home Team',
                'id' => $homeTeam ? $homeTeam->id : null,
                'form' => $homeForm ? implode(' ', array_column($homeForm, 'result')) : '',
                'avg_points' => $homeStats['avg_points_for'] ?? 0,
                'avg_points_allowed' => $homeStats['avg_points_against'] ?? 0,
                'home_wins' => $homeStats['home_wins'] ?? 0,
                'home_losses' => $homeStats['home_losses'] ?? 0,
                'away_wins' => $homeStats['away_wins'] ?? 0,
                'away_losses' => $homeStats['away_losses'] ?? 0,
                'player_stats' => []
            ],
            'away' => [
                'name' => $awayTeam ? $awayTeam->name : 'Away Team',
                'id' => $awayTeam ? $awayTeam->id : null,
                'form' => $awayForm ? implode(' ', array_column($awayForm, 'result')) : '',
                'avg_points' => $awayStats['avg_points_for'] ?? 0,
                'avg_points_allowed' => $awayStats['avg_points_against'] ?? 0,
                'home_wins' => $awayStats['home_wins'] ?? 0,
                'home_losses' => $awayStats['home_losses'] ?? 0,
                'away_wins' => $awayStats['away_wins'] ?? 0,
                'away_losses' => $awayStats['away_losses'] ?? 0,
                'player_stats' => []
            ],
            'h2h' => [
                'total' => $h2h ? $h2h['wins'] + $h2h['losses'] + $h2h['draws'] : 0,
                'home_wins' => $h2h ? $h2h['wins'] : 0,
                'away_wins' => $h2h ? $h2h['losses'] : 0,
                'draws' => $h2h ? $h2h['draws'] : 0,
                'recent' => $h2h ? $h2h['matches'] : []
            ],
            'odds' => [],
            'weather' => null,
            'metadata' => [
                'venue' => $selectedMatch->venue,
                'date' => $selectedMatch->match_date
            ]
        ];
        
        // Run AI analysis
        try {
            $predictionEngine = new PredictionEngine();
            $analysisResult = $predictionEngine->generatePrediction(
                $selectedMatch->id,
                $sportKey,
                $features
            );
            
            // Get sport analytics
            $sportAnalytics = new SportAnalytics();
            $analytics = $sportAnalytics->analyze($sportKey, $features);
            
            // Merge analytics with prediction
            $analysisResult['analytics'] = $analytics;
            
        } catch (Exception $e) {
            $error = 'AI analysis failed: ' . $e->getMessage();
        }
    }
}

// Include header
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<!-- ============================================================
AI ANALYZER CONTENT
============================================================ -->
<div class="ai-analyzer-container">
    <div class="container">
        
        <!-- Page Header -->
        <div class="page-header">
            <div>
                <h1 class="page-title">
                    <i class="fas fa-robot" style="color: #c8f064;"></i>
                    AI Analyzer
                </h1>
                <p class="page-subtitle">
                    On-demand AI analysis for sports matches
                </p>
            </div>
        </div>

        <!-- Match Selector -->
        <div class="match-selector glass-panel">
            <div class="selector-header">
                <span class="selector-label">
                    <i class="fas fa-search"></i> Select a match to analyze
                </span>
            </div>
            
            <div class="selector-filters">
                <div class="filter-group">
                    <span class="filter-label">Sport:</span>
                    <a href="?sport=all&match_id=0" 
                       class="filter-btn <?php echo $sportFilter === 'all' ? 'active' : ''; ?>">
                        All
                    </a>
                    <?php foreach ($activeSports as $key => $sport): ?>
                        <a href="?sport=<?php echo $key; ?>&match_id=0" 
                           class="filter-btn <?php echo $sportFilter === $key ? 'active' : ''; ?>">
                            <?php echo $sport['display_name']; ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <?php if (empty($availableMatches)): ?>
                <div class="no-matches">
                    <p>No upcoming matches available for analysis.</p>
                </div>
            <?php else: ?>
                <div class="match-list">
                    <?php foreach ($availableMatches as $match): ?>
                        <a href="?sport=<?php echo $sportFilter; ?>&match_id=<?php echo $match['id']; ?>" 
                           class="match-item <?php echo $matchId == $match['id'] ? 'selected' : ''; ?>">
                            <div class="match-item-teams">
                                <span class="match-home"><?php echo $match['home_abbr'] ?? $match['home_team_name']; ?></span>
                                <span class="match-vs">vs</span>
                                <span class="match-away"><?php echo $match['away_abbr'] ?? $match['away_team_name']; ?></span>
                            </div>
                            <div class="match-item-meta">
                                <span class="match-sport"><?php echo $match['sport_name'] ?? 'Sport'; ?></span>
                                <span class="match-date"><?php echo date('M j, g:i A', strtotime($match['match_date'])); ?></span>
                            </div>
                            <?php if ($matchId == $match['id']): ?>
                                <span class="match-selected-badge">
                                    <i class="fas fa-check-circle"></i> Selected
                                </span>
                            <?php endif; ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Analysis Results -->
        <?php if ($analysisResult && $selectedMatch): ?>
            <div class="analysis-results">
                
                <!-- Match Header -->
                <div class="analysis-match-header glass-panel">
                    <div class="analysis-teams">
                        <div class="analysis-team home">
                            <span class="analysis-team-name"><?php echo $selectedMatch->getHomeTeam() ? $selectedMatch->getHomeTeam()->name : 'Home'; ?></span>
                            <span class="analysis-team-score"><?php echo $analysisResult['home_score'] ?? 0; ?></span>
                        </div>
                        <div class="analysis-vs">
                            <span>VS</span>
                            <span class="analysis-date"><?php echo date('M j, Y', strtotime($selectedMatch->match_date)); ?></span>
                        </div>
                        <div class="analysis-team away">
                            <span class="analysis-team-score"><?php echo $analysisResult['away_score'] ?? 0; ?></span>
                            <span class="analysis-team-name"><?php echo $selectedMatch->getAwayTeam() ? $selectedMatch->getAwayTeam()->name : 'Away'; ?></span>
                        </div>
                    </div>
                </div>

                <!-- Prediction Card -->
                <div class="analysis-prediction glass-panel">
                    <h2 class="analysis-section-title">
                        <i class="fas fa-brain" style="color: #48BB78;"></i>
                        AI Prediction
                    </h2>
                    
                    <div class="prediction-main">
                        <div class="prediction-winner">
                            <span class="prediction-label">Predicted Winner</span>
                            <span class="prediction-team-name" style="color: #c8f064;">
                                <?php 
                                $winner = $analysisResult['predicted_winner'] === 'home' 
                                    ? ($selectedMatch->getHomeTeam() ? $selectedMatch->getHomeTeam()->name : 'Home')
                                    : ($selectedMatch->getAwayTeam() ? $selectedMatch->getAwayTeam()->name : 'Away');
                                echo $winner;
                                ?>
                            </span>
                            <span class="prediction-prob"><?php echo $analysisResult['win_probability']; ?>%</span>
                        </div>
                    </div>
                    
                    <div class="prediction-metrics">
                        <div class="metric-item">
                            <span class="metric-value" style="color: <?php echo confidenceColor($analysisResult['confidence_level'], true); ?>;">
                                <?php echo $analysisResult['confidence_score']; ?>%
                            </span>
                            <span class="metric-label">Confidence</span>
                        </div>
                        <div class="metric-item">
                            <span class="metric-value" style="color: <?php echo $analysisResult['expected_value'] >= 5 ? '#48BB78' : '#ED8936'; ?>;">
                                <?php echo $analysisResult['expected_value'] > 0 ? '+' : ''; ?><?php echo $analysisResult['expected_value']; ?>%
                            </span>
                            <span class="metric-label">Expected Value</span>
                        </div>
                        <div class="metric-item">
                            <span class="metric-value" style="color: <?php echo $analysisResult['risk_level'] === 'low' ? '#48BB78' : ($analysisResult['risk_level'] === 'medium' ? '#ED8936' : '#FC8181'); ?>;">
                                <?php echo ucfirst($analysisResult['risk_level']); ?>
                            </span>
                            <span class="metric-label">Risk Level</span>
                        </div>
                        <div class="metric-item">
                            <span class="metric-value" style="color: #9F7AEA;">
                                <?php echo $analysisResult['ai_model_version'] ?? 'v1.0.0'; ?>
                            </span>
                            <span class="metric-label">AI Model</span>
                        </div>
                    </div>
                    
                    <div class="prediction-summary">
                        <p><?php echo $analysisResult['prediction_summary'] ?? 'No summary available.'; ?></p>
                    </div>
                </div>

                <!-- Key Factors -->
                <?php if (isset($analysisResult['key_factors']) && !empty($analysisResult['key_factors'])): ?>
                    <div class="analysis-factors glass-panel">
                        <h2 class="analysis-section-title">
                            <i class="fas fa-list" style="color: #4FD1C5;"></i>
                            Key Factors
                        </h2>
                        <div class="factors-grid">
                            <?php foreach ($analysisResult['key_factors'] as $factor): ?>
                                <div class="factor-item">
                                    <i class="fas fa-circle" style="color: #c8f064; font-size: 8px;"></i>
                                    <span><?php echo $factor; ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Advanced Analytics -->
                <?php if (isset($analysisResult['analytics'])): ?>
                    <div class="analysis-analytics glass-panel">
                        <h2 class="analysis-section-title">
                            <i class="fas fa-chart-bar" style="color: #ED8936;"></i>
                            Advanced Analytics
                        </h2>
                        
                        <?php if (isset($analysisResult['analytics']['insights']) && !empty($analysisResult['analytics']['insights'])): ?>
                            <div class="analytics-insights">
                                <?php foreach ($analysisResult['analytics']['insights'] as $insight): ?>
                                    <div class="analytics-insight">
                                        <i class="fas fa-lightbulb" style="color: #FFD700;"></i>
                                        <span><?php echo $insight; ?></span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (isset($analysisResult['analytics']['advanced_metrics']) && !empty($analysisResult['analytics']['advanced_metrics'])): ?>
                            <div class="analytics-metrics">
                                <?php foreach ($analysisResult['analytics']['advanced_metrics'] as $label => $value): ?>
                                    <div class="analytics-metric">
                                        <span class="metric-label"><?php echo $label; ?></span>
                                        <span class="metric-value"><?php echo $value; ?></span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (isset($analysisResult['analytics']['recommendations']) && !empty($analysisResult['analytics']['recommendations'])): ?>
                            <div class="analytics-recommendations">
                                <h4>Recommendations</h4>
                                <?php foreach ($analysisResult['analytics']['recommendations'] as $rec): ?>
                                    <div class="recommendation-item">
                                        <i class="fas fa-arrow-right" style="color: #c8f064;"></i>
                                        <span><?php echo $rec; ?></span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <!-- Action Buttons -->
                <div class="analysis-actions">
                    <a href="/match-detail.php?id=<?php echo $selectedMatch->id; ?>&sport=<?php echo getSportKeyById($selectedMatch->sport_id); ?>" 
                       class="btn btn-primary">
                        <i class="fas fa-arrow-right"></i> View Full Match
                    </a>
                    <button class="btn btn-ghost" onclick="window.print()">
                        <i class="fas fa-print"></i> Print Analysis
                    </button>
                    <button class="btn btn-ghost" onclick="location.reload()">
                        <i class="fas fa-rotate-right"></i> Refresh Analysis
                    </button>
                </div>

            </div>
        <?php elseif ($matchId > 0 && !$selectedMatch): ?>
            <div class="empty-state glass-panel">
                <i class="fas fa-exclamation-circle" style="font-size: 48px; color: rgba(232, 237, 245, 0.2);"></i>
                <h3>Match Not Found</h3>
                <p>The selected match could not be found. Please select another match.</p>
            </div>
        <?php else: ?>
            <div class="empty-state glass-panel">
                <i class="fas fa-robot" style="font-size: 48px; color: rgba(232, 237, 245, 0.2);"></i>
                <h3>Select a Match</h3>
                <p>Choose a match from the list above to run AI analysis.</p>
            </div>
        <?php endif; ?>

    </div>
</div>

<style>
/* AI Analyzer Styles */
.ai-analyzer-container {
    padding: 24px 0 48px;
}

.page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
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
    display: flex;
    align-items: center;
    gap: 12px;
}

.page-subtitle {
    color: rgba(232, 237, 245, 0.5);
    font-size: 14px;
    margin: 4px 0 0;
}

/* Match Selector */
.match-selector {
    padding: 20px;
    border-radius: 10px;
    margin-bottom: 24px;
    background: rgba(10, 14, 26, 0.6);
    backdrop-filter: blur(10px);
    border: 1px solid rgba(200, 240, 100, 0.06);
}

.selector-header {
    margin-bottom: 12px;
}

.selector-label {
    font-size: 14px;
    font-weight: 500;
    color: rgba(232, 237, 245, 0.6);
}

.selector-filters {
    display: flex;
    flex-wrap: wrap;
    gap: 16px;
    margin-bottom: 12px;
}

.filter-group {
    display: flex;
    align-items: center;
    gap: 4px;
    flex-wrap: wrap;
}

.filter-label {
    font-size: 12px;
    color: rgba(232, 237, 245, 0.3);
    margin-right: 4px;
}

.filter-btn {
    padding: 4px 12px;
    border-radius: 4px;
    border: none;
    background: transparent;
    color: rgba(232, 237, 245, 0.5);
    font-size: 12px;
    cursor: pointer;
    transition: all 0.3s ease;
    text-decoration: none;
}

.filter-btn:hover {
    color: #e8edf5;
    background: rgba(255, 255, 255, 0.05);
}

.filter-btn.active {
    color: #c8f064;
    background: rgba(200, 240, 100, 0.1);
}

.match-list {
    display: flex;
    flex-direction: column;
    gap: 8px;
    max-height: 300px;
    overflow-y: auto;
}

.match-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 10px 16px;
    border-radius: 8px;
    background: rgba(255, 255, 255, 0.02);
    border: 1px solid rgba(255, 255, 255, 0.04);
    text-decoration: none;
    transition: all 0.3s ease;
    cursor: pointer;
}

.match-item:hover {
    border-color: rgba(200, 240, 100, 0.1);
    background: rgba(255, 255, 255, 0.04);
}

.match-item.selected {
    border-color: rgba(200, 240, 100, 0.2);
    background: rgba(200, 240, 100, 0.05);
}

.match-item-teams {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 14px;
    font-weight: 500;
    color: #e8edf5;
}

.match-vs {
    color: rgba(232, 237, 245, 0.2);
    font-size: 12px;
}

.match-item-meta {
    display: flex;
    align-items: center;
    gap: 12px;
    font-size: 12px;
    color: rgba(232, 237, 245, 0.3);
}

.match-selected-badge {
    font-size: 12px;
    color: #48BB78;
    display: flex;
    align-items: center;
    gap: 4px;
}

.no-matches {
    padding: 16px;
    text-align: center;
    color: rgba(232, 237, 245, 0.3);
    font-size: 14px;
}

/* Analysis Results */
.analysis-results {
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.analysis-match-header {
    padding: 20px;
    border-radius: 10px;
    background: rgba(10, 14, 26, 0.6);
    backdrop-filter: blur(10px);
    border: 1px solid rgba(200, 240, 100, 0.06);
}

.analysis-teams {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.analysis-team {
    display: flex;
    align-items: center;
    gap: 16px;
    flex: 1;
}

.analysis-team.home {
    justify-content: flex-start;
}

.analysis-team.away {
    justify-content: flex-end;
}

.analysis-team-name {
    font-size: 16px;
    font-weight: 600;
    color: #e8edf5;
}

.analysis-team-score {
    font-size: 28px;
    font-weight: 700;
    color: #c8f064;
}

.analysis-vs {
    display: flex;
    flex-direction: column;
    align-items: center;
    padding: 0 16px;
    font-size: 14px;
    color: rgba(232, 237, 245, 0.2);
}

.analysis-date {
    font-size: 12px;
    color: rgba(232, 237, 245, 0.2);
}

/* Prediction Card */
.analysis-prediction {
    padding: 20px;
    border-radius: 10px;
    background: rgba(10, 14, 26, 0.6);
    backdrop-filter: blur(10px);
    border: 1px solid rgba(200, 240, 100, 0.06);
}

.analysis-section-title {
    font-size: 18px;
    font-weight: 600;
    color: #e8edf5;
    margin: 0 0 16px;
    display: flex;
    align-items: center;
    gap: 10px;
}

.prediction-main {
    text-align: center;
    padding: 16px;
    border-radius: 8px;
    background: rgba(200, 240, 100, 0.05);
    border: 1px solid rgba(200, 240, 100, 0.08);
    margin-bottom: 16px;
}

.prediction-winner {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 4px;
}

.prediction-label {
    font-size: 12px;
    color: rgba(232, 237, 245, 0.3);
    text-transform: uppercase;
    letter-spacing: 1px;
}

.prediction-team-name {
    font-size: 24px;
    font-weight: 700;
}

.prediction-prob {
    font-size: 14px;
    color: rgba(232, 237, 245, 0.4);
}

.prediction-metrics {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 12px;
    margin-bottom: 16px;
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

.prediction-summary p {
    font-size: 14px;
    color: rgba(232, 237, 245, 0.5);
    margin: 0;
    line-height: 1.6;
    padding: 12px;
    border-radius: 6px;
    background: rgba(255, 255, 255, 0.02);
}

/* Factors */
.analysis-factors {
    padding: 20px;
    border-radius: 10px;
    background: rgba(10, 14, 26, 0.6);
    backdrop-filter: blur(10px);
    border: 1px solid rgba(200, 240, 100, 0.06);
}

.factors-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 8px;
}

.factor-item {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 8px 12px;
    border-radius: 6px;
    background: rgba(255, 255, 255, 0.02);
    font-size: 14px;
    color: rgba(232, 237, 245, 0.6);
}

/* Analytics */
.analysis-analytics {
    padding: 20px;
    border-radius: 10px;
    background: rgba(10, 14, 26, 0.6);
    backdrop-filter: blur(10px);
    border: 1px solid rgba(200, 240, 100, 0.06);
}

.analytics-insights {
    display: flex;
    flex-direction: column;
    gap: 8px;
    margin-bottom: 16px;
}

.analytics-insight {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 8px 12px;
    border-radius: 6px;
    background: rgba(255, 255, 255, 0.02);
    font-size: 14px;
    color: rgba(232, 237, 245, 0.6);
}

.analytics-metrics {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
    gap: 12px;
    margin-bottom: 16px;
}

.analytics-metric {
    padding: 12px;
    border-radius: 6px;
    background: rgba(255, 255, 255, 0.02);
    text-align: center;
}

.analytics-metric .metric-label {
    font-size: 11px;
    color: rgba(232, 237, 245, 0.3);
    display: block;
}

.analytics-metric .metric-value {
    font-size: 18px;
    font-weight: 700;
    color: #c8f064;
    display: block;
}

.analytics-recommendations {
    padding-top: 16px;
    border-top: 1px solid rgba(255, 255, 255, 0.04);
}

.analytics-recommendations h4 {
    font-size: 14px;
    font-weight: 600;
    color: #e8edf5;
    margin: 0 0 8px;
}

.recommendation-item {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 6px 0;
    font-size: 14px;
    color: rgba(232, 237, 245, 0.5);
}

/* Analysis Actions */
.analysis-actions {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
}

/* Empty State */
.empty-state {
    padding: 48px;
    text-align: center;
    border-radius: 10px;
    background: rgba(10, 14, 26, 0.4);
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255, 255, 255, 0.04);
}

.empty-state h3 {
    color: rgba(232, 237, 245, 0.4);
    font-size: 18px;
    margin: 12px 0 4px;
}

.empty-state p {
    color: rgba(232, 237, 245, 0.2);
    font-size: 14px;
}

/* Responsive */
@media (max-width: 768px) {
    .page-header {
        flex-direction: column;
        align-items: flex-start;
    }
    
    .analysis-teams {
        flex-direction: column;
        gap: 12px;
    }
    
    .analysis-team.home,
    .analysis-team.away {
        justify-content: center;
        flex-direction: column;
    }
    
    .prediction-metrics {
        grid-template-columns: 1fr 1fr;
    }
    
    .factors-grid {
        grid-template-columns: 1fr;
    }
    
    .analytics-metrics {
        grid-template-columns: 1fr 1fr;
    }
    
    .match-item {
        flex-direction: column;
        align-items: flex-start;
        gap: 4px;
    }
}

@media (max-width: 480px) {
    .prediction-metrics {
        grid-template-columns: 1fr;
    }
    
    .analytics-metrics {
        grid-template-columns: 1fr;
    }
    
    .analysis-actions {
        flex-direction: column;
    }
}
</style>

<?php
// Include footer
require_once __DIR__ . '/../includes/footer.php';
?>