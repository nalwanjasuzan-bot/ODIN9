<?php
/**
 * ODIN9 - Multi-Sport Analytics Platform
 * Betting Insights Page
 * Version: 1.0.0
 * 
 * This page displays betting insights including value bets,
 * parlays, and bankroll management recommendations.
 */

// Load configuration
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/sports_helper.php';

// Set page title
$pageTitle = 'Betting Insights';

// Get filters
$sportFilter = isset($_GET['sport']) ? sanitize($_GET['sport']) : 'all';
$typeFilter = isset($_GET['type']) ? sanitize($_GET['type']) : 'all';

// Get active sports
$activeSports = getActiveSports();

// Get insights based on filters
$insights = [];

if ($typeFilter === 'all' || $typeFilter === 'value_bet') {
    $valueBets = BettingInsight::getValueBets(
        $sportFilter !== 'all' ? getSportId($sportFilter) : null,
        true,
        3.0
    );
    $insights = array_merge($insights, $valueBets);
}

if ($typeFilter === 'all' || $typeFilter === 'parlay') {
    $parlays = BettingInsight::getParlays(true);
    // Filter by sport if needed
    if ($sportFilter !== 'all') {
        $sportId = getSportId($sportFilter);
        $parlays = array_filter($parlays, function($p) use ($sportId) {
            // Check if parlay is for the selected sport
            return isset($p['match_id']) && $p['match_id'] > 0;
        });
    }
    $insights = array_merge($insights, $parlays);
}

if ($typeFilter === 'all' || $typeFilter === 'bankroll') {
    $bankroll = BettingInsight::getBankrollInsights(true);
    $insights = array_merge($insights, $bankroll);
}

if ($typeFilter === 'all' || $typeFilter === 'alert') {
    $alerts = BettingInsight::getSystemAlerts(true);
    $insights = array_merge($insights, $alerts);
}

// Sort by expected ROI (highest first)
usort($insights, function($a, $b) {
    return ($b['expected_roi'] ?? 0) - ($a['expected_roi'] ?? 0);
});

// Get insight statistics
$stats = BettingInsight::getStats(
    $sportFilter !== 'all' ? getSportId($sportFilter) : null
);

// Include header
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<!-- ============================================================
BETTING INSIGHTS CONTENT
============================================================ -->
<div class="insights-container">
    <div class="container">
        
        <!-- Page Header -->
        <div class="page-header">
            <div>
                <h1 class="page-title">
                    <i class="fas fa-chart-line" style="color: #ED8936;"></i>
                    Betting Insights
                </h1>
                <p class="page-subtitle">
                    AI-powered betting recommendations and value opportunities
                </p>
            </div>
            <div class="page-actions">
                <button class="btn btn-ghost btn-sm" onclick="location.reload()">
                    <i class="fas fa-rotate-right"></i> Refresh
                </button>
            </div>
        </div>

        <!-- Stats Row -->
        <div class="stats-row">
            <div class="stats-card glass-panel">
                <div class="stats-card-icon" style="background: rgba(200, 240, 100, 0.15);">
                    <i class="fas fa-bolt" style="color: #c8f064;"></i>
                </div>
                <div class="stats-card-content">
                    <span class="stats-card-value"><?php echo $stats['total'] ?? 0; ?></span>
                    <span class="stats-card-label">Total Insights</span>
                </div>
            </div>
            <div class="stats-card glass-panel">
                <div class="stats-card-icon" style="background: rgba(72, 187, 120, 0.15);">
                    <i class="fas fa-trophy" style="color: #48BB78;"></i>
                </div>
                <div class="stats-card-content">
                    <span class="stats-card-value"><?php echo $stats['value_bets'] ?? 0; ?></span>
                    <span class="stats-card-label">Value Bets</span>
                </div>
            </div>
            <div class="stats-card glass-panel">
                <div class="stats-card-icon" style="background: rgba(237, 137, 54, 0.15);">
                    <i class="fas fa-percent" style="color: #ED8936;"></i>
                </div>
                <div class="stats-card-content">
                    <span class="stats-card-value"><?php echo number_format($stats['avg_roi'] ?? 0, 1); ?>%</span>
                    <span class="stats-card-label">Avg ROI</span>
                </div>
            </div>
            <div class="stats-card glass-panel">
                <div class="stats-card-icon" style="background: rgba(159, 122, 234, 0.15);">
                    <i class="fas fa-brain" style="color: #9F7AEA;"></i>
                </div>
                <div class="stats-card-content">
                    <span class="stats-card-value"><?php echo number_format($stats['avg_confidence'] ?? 0, 0); ?>%</span>
                    <span class="stats-card-label">Avg Confidence</span>
                </div>
            </div>
        </div>

        <!-- Filter Bar -->
        <div class="filter-bar glass-panel-subtle">
            <div class="filter-group">
                <span class="filter-label">Sport:</span>
                <a href="?sport=all&type=<?php echo $typeFilter; ?>" 
                   class="filter-btn <?php echo $sportFilter === 'all' ? 'active' : ''; ?>">
                    All
                </a>
                <?php foreach ($activeSports as $key => $sport): ?>
                    <a href="?sport=<?php echo $key; ?>&type=<?php echo $typeFilter; ?>" 
                       class="filter-btn <?php echo $sportFilter === $key ? 'active' : ''; ?>">
                        <?php echo $sport['display_name']; ?>
                    </a>
                <?php endforeach; ?>
            </div>
            <div class="filter-group">
                <span class="filter-label">Type:</span>
                <a href="?sport=<?php echo $sportFilter; ?>&type=all" 
                   class="filter-btn <?php echo $typeFilter === 'all' ? 'active' : ''; ?>">
                    All
                </a>
                <a href="?sport=<?php echo $sportFilter; ?>&type=value_bet" 
                   class="filter-btn <?php echo $typeFilter === 'value_bet' ? 'active' : ''; ?>">
                    <i class="fas fa-bolt" style="color: #48BB78;"></i> Value Bets
                </a>
                <a href="?sport=<?php echo $sportFilter; ?>&type=parlay" 
                   class="filter-btn <?php echo $typeFilter === 'parlay' ? 'active' : ''; ?>">
                    <i class="fas fa-link" style="color: #ED8936;"></i> Parlays
                </a>
                <a href="?sport=<?php echo $sportFilter; ?>&type=bankroll" 
                   class="filter-btn <?php echo $typeFilter === 'bankroll' ? 'active' : ''; ?>">
                    <i class="fas fa-wallet" style="color: #4FD1C5;"></i> Bankroll
                </a>
                <a href="?sport=<?php echo $sportFilter; ?>&type=alert" 
                   class="filter-btn <?php echo $typeFilter === 'alert' ? 'active' : ''; ?>">
                    <i class="fas fa-bell" style="color: #FC8181;"></i> Alerts
                </a>
            </div>
        </div>

        <!-- Insights Grid -->
        <?php if (empty($insights)): ?>
            <div class="empty-state glass-panel">
                <i class="fas fa-chart-line" style="font-size: 48px; color: rgba(232, 237, 245, 0.2);"></i>
                <h3>No Insights Available</h3>
                <p>No betting insights available for the selected filters.</p>
            </div>
        <?php else: ?>
            <div class="insights-grid">
                <?php foreach ($insights as $insight): ?>
                    <?php
                    $typeLabel = ucfirst(str_replace('_', ' ', $insight['insight_type']));
                    $typeIcon = [
                        'value_bet' => 'fa-bolt',
                        'parlay' => 'fa-link',
                        'bankroll' => 'fa-wallet',
                        'alert' => 'fa-bell',
                        'system' => 'fa-gear'
                    ][$insight['insight_type']] ?? 'fa-info-circle';
                    
                    $typeColor = [
                        'value_bet' => '#48BB78',
                        'parlay' => '#ED8936',
                        'bankroll' => '#4FD1C5',
                        'alert' => '#FC8181',
                        'system' => '#9F7AEA'
                    ][$insight['insight_type']] ?? '#c8f064';
                    
                    $roi = $insight['expected_roi'] ?? 0;
                    $riskScore = $insight['risk_score'] ?? 50;
                    $confidenceScore = $insight['confidence_score'] ?? 50;
                    $riskLevel = scoreToRiskLevel($riskScore);
                    $confidenceLevel = $confidenceScore >= 70 ? 'high' : ($confidenceScore >= 50 ? 'medium' : 'low');
                    
                    $match = null;
                    if ($insight['match_id']) {
                        $match = GameMatch::getById($insight['match_id']);
                    }
                    ?>
                    <div class="insight-card glass-panel">
                        <div class="insight-card-header">
                            <div class="insight-type-badge" style="border-color: <?php echo $typeColor; ?>;">
                                <i class="fas <?php echo $typeIcon; ?>" style="color: <?php echo $typeColor; ?>;"></i>
                                <?php echo $typeLabel; ?>
                            </div>
                            <div class="insight-roi">
                                <span class="roi-value" style="color: <?php echo $roi >= 10 ? '#48BB78' : ($roi >= 5 ? '#ED8936' : '#FC8181'); ?>;">
                                    <?php echo $roi > 0 ? '+' : ''; ?><?php echo number_format($roi, 1); ?>%
                                </span>
                                <span class="roi-label">Expected ROI</span>
                            </div>
                        </div>
                        
                        <div class="insight-card-body">
                            <?php if ($match): ?>
                                <?php $homeTeam = $match->getHomeTeam(); ?>
                                <?php $awayTeam = $match->getAwayTeam(); ?>
                                <div class="insight-match">
                                    <span class="match-teams">
                                        <?php echo $homeTeam ? $homeTeam->abbreviation : 'Home'; ?>
                                        <span class="match-vs">vs</span>
                                        <?php echo $awayTeam ? $awayTeam->abbreviation : 'Away'; ?>
                                    </span>
                                    <span class="match-date"><?php echo date('M j, g:i A', strtotime($match->match_date)); ?></span>
                                </div>
                            <?php endif; ?>
                            
                            <p class="insight-recommendation"><?php echo htmlspecialchars($insight['recommendation']); ?></p>
                            
                            <div class="insight-metrics">
                                <div class="metric-item">
                                    <span class="metric-value" style="color: <?php echo $riskLevel === 'low' ? '#48BB78' : ($riskLevel === 'medium' ? '#ED8936' : '#FC8181'); ?>;">
                                        <?php echo ucfirst($riskLevel); ?>
                                    </span>
                                    <span class="metric-label">Risk</span>
                                </div>
                                <div class="metric-item">
                                    <span class="metric-value" style="color: <?php echo $confidenceLevel === 'high' ? '#48BB78' : ($confidenceLevel === 'medium' ? '#ED8936' : '#FC8181'); ?>;">
                                        <?php echo number_format($confidenceScore, 0); ?>%
                                    </span>
                                    <span class="metric-label">Confidence</span>
                                </div>
                                <?php if ($insight['stake_percentage']): ?>
                                    <div class="metric-item">
                                        <span class="metric-value" style="color: #c8f064;">
                                            <?php echo number_format($insight['stake_percentage'], 1); ?>%
                                        </span>
                                        <span class="metric-label">Stake</span>
                                    </div>
                                <?php endif; ?>
                                <?php if ($insight['sportsbook']): ?>
                                    <div class="metric-item">
                                        <span class="metric-value" style="color: #4FD1C5;">
                                            <?php echo htmlspecialchars($insight['sportsbook']); ?>
                                        </span>
                                        <span class="metric-label">Bookmaker</span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="insight-card-footer">
                            <?php if ($match): ?>
                                <a href="/match-detail.php?id=<?php echo $match->id; ?>&sport=<?php echo getSportKeyById($match->sport_id); ?>" 
                                   class="insight-detail-link">
                                    View Match <i class="fas fa-arrow-right"></i>
                                </a>
                            <?php else: ?>
                                <span class="insight-general">General Recommendation</span>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <!-- Bankroll Management Section -->
        <div class="bankroll-section glass-panel">
            <h2 class="section-title">
                <i class="fas fa-wallet" style="color: #4FD1C5;"></i>
                Bankroll Management
            </h2>
            <div class="bankroll-grid">
                <div class="bankroll-card">
                    <h4>Recommended Bankroll</h4>
                    <p class="bankroll-amount">$1,000</p>
                    <span class="bankroll-hint">Starting bankroll for optimal staking</span>
                </div>
                <div class="bankroll-card">
                    <h4>Unit Size</h4>
                    <p class="bankroll-amount">1%</p>
                    <span class="bankroll-hint">Recommended unit size per bet</span>
                </div>
                <div class="bankroll-card">
                    <h4>Max Stake</h4>
                    <p class="bankroll-amount">5%</p>
                    <span class="bankroll-hint">Maximum stake per bet (5 units)</span>
                </div>
                <div class="bankroll-card">
                    <h4>Monthly Target</h4>
                    <p class="bankroll-amount">10%</p>
                    <span class="bankroll-hint">Target monthly ROI</span>
                </div>
            </div>
            <div class="bankroll-tips">
                <h4>Bankroll Tips</h4>
                <ul>
                    <li><i class="fas fa-check-circle" style="color: #48BB78;"></i> Never bet more than you can afford to lose</li>
                    <li><i class="fas fa-check-circle" style="color: #48BB78;"></i> Use consistent unit sizes (1-2% per bet)</li>
                    <li><i class="fas fa-check-circle" style="color: #48BB78;"></i> Track all bets to analyze performance</li>
                    <li><i class="fas fa-check-circle" style="color: #48BB78;"></i> Avoid chasing losses - stick to the system</li>
                    <li><i class="fas fa-check-circle" style="color: #48BB78;"></i> Review and adjust strategy monthly</li>
                </ul>
            </div>
        </div>

    </div>
</div>

<style>
/* Betting Insights Styles */
.insights-container {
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

/* Stats Row */
.stats-row {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 16px;
    margin-bottom: 24px;
}

.stats-card {
    display: flex;
    align-items: center;
    padding: 16px 20px;
    border-radius: 10px;
    gap: 16px;
    background: rgba(10, 14, 26, 0.6);
    backdrop-filter: blur(10px);
    border: 1px solid rgba(200, 240, 100, 0.06);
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

/* Filter Bar */
.filter-bar {
    display: flex;
    flex-wrap: wrap;
    gap: 16px;
    padding: 12px 16px;
    border-radius: 10px;
    margin-bottom: 24px;
    background: rgba(10, 14, 26, 0.6);
    backdrop-filter: blur(10px);
    border: 1px solid rgba(200, 240, 100, 0.06);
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
    display: flex;
    align-items: center;
    gap: 4px;
}

.filter-btn:hover {
    color: #e8edf5;
    background: rgba(255, 255, 255, 0.05);
}

.filter-btn.active {
    color: #c8f064;
    background: rgba(200, 240, 100, 0.1);
}

/* Insights Grid */
.insights-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(340px, 1fr));
    gap: 16px;
    margin-bottom: 32px;
}

.insight-card {
    padding: 20px;
    border-radius: 10px;
    background: rgba(10, 14, 26, 0.6);
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255, 255, 255, 0.04);
    transition: all 0.3s ease;
}

.insight-card:hover {
    border-color: rgba(200, 240, 100, 0.08);
    transform: translateY(-2px);
}

.insight-card-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 12px;
}

.insight-type-badge {
    display: flex;
    align-items: center;
    gap: 6px;
    padding: 4px 12px;
    border-radius: 12px;
    font-size: 12px;
    font-weight: 500;
    border: 1px solid rgba(200, 240, 100, 0.2);
    background: rgba(255, 255, 255, 0.02);
    color: rgba(232, 237, 245, 0.6);
}

.insight-roi {
    text-align: right;
}

.roi-value {
    font-size: 18px;
    font-weight: 700;
    display: block;
}

.roi-label {
    font-size: 10px;
    color: rgba(232, 237, 245, 0.3);
}

.insight-card-body {
    margin-bottom: 12px;
}

.insight-match {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 8px;
    font-size: 13px;
}

.match-teams {
    color: rgba(232, 237, 245, 0.6);
}

.match-vs {
    color: rgba(232, 237, 245, 0.2);
    margin: 0 6px;
}

.match-date {
    color: rgba(232, 237, 245, 0.3);
    font-size: 12px;
}

.insight-recommendation {
    font-size: 14px;
    color: rgba(232, 237, 245, 0.6);
    margin: 8px 0;
    line-height: 1.5;
}

.insight-metrics {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(60px, 1fr));
    gap: 8px;
    margin-top: 12px;
    padding-top: 12px;
    border-top: 1px solid rgba(255, 255, 255, 0.04);
}

.metric-item {
    text-align: center;
}

.metric-value {
    font-size: 14px;
    font-weight: 600;
    display: block;
}

.metric-label {
    font-size: 10px;
    color: rgba(232, 237, 245, 0.3);
}

.insight-card-footer {
    padding-top: 12px;
    border-top: 1px solid rgba(255, 255, 255, 0.04);
    display: flex;
    justify-content: flex-end;
}

.insight-detail-link {
    font-size: 13px;
    color: rgba(200, 240, 100, 0.6);
    text-decoration: none;
    display: flex;
    align-items: center;
    gap: 6px;
    transition: color 0.3s ease;
}

.insight-detail-link:hover {
    color: #c8f064;
}

.insight-general {
    font-size: 12px;
    color: rgba(232, 237, 245, 0.2);
}

/* Bankroll Section */
.bankroll-section {
    padding: 24px;
    border-radius: 10px;
    background: rgba(10, 14, 26, 0.6);
    backdrop-filter: blur(10px);
    border: 1px solid rgba(200, 240, 100, 0.06);
}

.section-title {
    font-size: 18px;
    font-weight: 600;
    color: #e8edf5;
    margin: 0 0 16px;
    display: flex;
    align-items: center;
    gap: 10px;
}

.bankroll-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 16px;
    margin-bottom: 20px;
}

.bankroll-card {
    padding: 16px;
    border-radius: 8px;
    background: rgba(255, 255, 255, 0.02);
    border: 1px solid rgba(255, 255, 255, 0.04);
    text-align: center;
}

.bankroll-card h4 {
    font-size: 13px;
    font-weight: 500;
    color: rgba(232, 237, 245, 0.4);
    margin: 0 0 4px;
}

.bankroll-amount {
    font-size: 24px;
    font-weight: 700;
    color: #c8f064;
    margin: 4px 0;
}

.bankroll-hint {
    font-size: 11px;
    color: rgba(232, 237, 245, 0.2);
}

.bankroll-tips h4 {
    font-size: 14px;
    font-weight: 600;
    color: #e8edf5;
    margin: 0 0 8px;
}

.bankroll-tips ul {
    list-style: none;
    padding: 0;
    margin: 0;
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 4px 20px;
}

.bankroll-tips li {
    font-size: 13px;
    color: rgba(232, 237, 245, 0.4);
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 4px 0;
}

.bankroll-tips li i {
    font-size: 14px;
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
@media (max-width: 1024px) {
    .stats-row {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .insights-grid {
        grid-template-columns: 1fr 1fr;
    }
    
    .bankroll-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 768px) {
    .page-header {
        flex-direction: column;
        align-items: flex-start;
    }
    
    .filter-bar {
        flex-direction: column;
        align-items: stretch;
    }
    
    .filter-group {
        justify-content: center;
    }
    
    .insights-grid {
        grid-template-columns: 1fr;
    }
    
    .bankroll-grid {
        grid-template-columns: 1fr 1fr;
    }
    
    .bankroll-tips ul {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 480px) {
    .stats-row {
        grid-template-columns: 1fr 1fr;
    }
    
    .bankroll-grid {
        grid-template-columns: 1fr;
    }
    
    .insight-metrics {
        grid-template-columns: repeat(2, 1fr);
    }
}
</style>

<?php
// Include footer
require_once __DIR__ . '/../includes/footer.php';
?>