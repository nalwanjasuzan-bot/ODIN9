<?php
/**
 * ODIN9 - Multi-Sport Analytics Platform
 * AI Predictions Page
 * Version: 1.0.0
 * 
 * This page displays AI predictions across all sports with filtering.
 */

// Load configuration
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/sports_helper.php';

// Set page title
$pageTitle = 'AI Predictions';

// Get filters
$sportFilter = isset($_GET['sport']) ? sanitize($_GET['sport']) : 'all';
$confidenceFilter = isset($_GET['confidence']) ? sanitize($_GET['confidence']) : 'all';
$statusFilter = isset($_GET['status']) ? sanitize($_GET['status']) : 'pending';
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$perPage = 20;

// Get active sports
$activeSports = getActiveSports();

// Build query for predictions
$query = "SELECT p.*, 
          m.home_team_id, m.away_team_id, m.home_score, m.away_score, m.match_date, m.status as match_status,
          ht.name as home_team_name, ht.abbreviation as home_abbr, ht.logo_url as home_logo,
          at.name as away_team_name, at.abbreviation as away_abbr, at.logo_url as away_logo,
          wt.name as winner_name, wt.abbreviation as winner_abbr,
          l.name as league_name, l.sport_id,
          s.display_name as sport_name
          FROM predictions p
          INNER JOIN matches m ON p.match_id = m.id
          INNER JOIN leagues l ON m.league_id = l.id
          INNER JOIN sports s ON l.sport_id = s.id
          INNER JOIN teams ht ON m.home_team_id = ht.id
          INNER JOIN teams at ON m.away_team_id = at.id
          LEFT JOIN teams wt ON p.predicted_winner_id = wt.id
          WHERE 1=1";

$params = [];

// Apply sport filter
if ($sportFilter !== 'all') {
    $sportId = getSportId($sportFilter);
    if ($sportId) {
        $query .= " AND l.sport_id = ?";
        $params[] = $sportId;
    }
}

// Apply confidence filter
if ($confidenceFilter !== 'all') {
    $query .= " AND p.confidence_level = ?";
    $params[] = $confidenceFilter;
}

// Apply status filter
if ($statusFilter === 'pending') {
    $query .= " AND p.actual_result IS NULL";
} elseif ($statusFilter === 'correct') {
    $query .= " AND p.actual_result = 1";
} elseif ($statusFilter === 'incorrect') {
    $query .= " AND p.actual_result = 0";
}

// Order by date
$query .= " ORDER BY m.match_date DESC";

// Get total count for pagination
$countQuery = preg_replace('/SELECT.*?FROM/', 'SELECT COUNT(*) FROM', $query);
$total = (int)dbFetchColumn($countQuery, $params);

// Apply pagination
$offset = ($page - 1) * $perPage;
$query .= " LIMIT ? OFFSET ?";
$params[] = $perPage;
$params[] = $offset;

$predictions = dbFetchAll($query, $params);

// Calculate stats
$pendingQuery = "SELECT COUNT(*) FROM predictions WHERE actual_result IS NULL";
$totalPending = (int)dbFetchColumn($pendingQuery);

$correctQuery = "SELECT COUNT(*) FROM predictions WHERE actual_result = 1";
$totalCorrect = (int)dbFetchColumn($correctQuery);

$totalPredictions = (int)dbFetchColumn("SELECT COUNT(*) FROM predictions");
$accuracyRate = $totalPredictions > 0 ? round(($totalCorrect / $totalPredictions) * 100, 1) : 0;

// Include header
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<!-- ============================================================
PREDICTIONS CONTENT
============================================================ -->
<div class="predictions-container">
    <div class="container">
        
        <!-- Page Header -->
        <div class="page-header">
            <div>
                <h1 class="page-title">
                    <i class="fas fa-brain" style="color: #48BB78;"></i>
                    AI Predictions
                </h1>
                <p class="page-subtitle">
                    <?php echo $totalPending; ?> pending • 
                    <?php echo $totalCorrect; ?> correct • 
                    <?php echo $accuracyRate; ?>% accuracy
                </p>
            </div>
            <div class="page-actions">
                <button class="btn btn-primary btn-sm" onclick="location.reload()">
                    <i class="fas fa-rotate-right"></i> Refresh
                </button>
            </div>
        </div>

        <!-- Stats Row -->
        <div class="stats-row">
            <div class="stats-card glass-panel">
                <div class="stats-card-icon" style="background: rgba(72, 187, 120, 0.15);">
                    <i class="fas fa-clock" style="color: #48BB78;"></i>
                </div>
                <div class="stats-card-content">
                    <span class="stats-card-value"><?php echo $totalPending; ?></span>
                    <span class="stats-card-label">Pending</span>
                </div>
            </div>
            <div class="stats-card glass-panel">
                <div class="stats-card-icon" style="background: rgba(72, 187, 120, 0.15);">
                    <i class="fas fa-check-circle" style="color: #48BB78;"></i>
                </div>
                <div class="stats-card-content">
                    <span class="stats-card-value"><?php echo $totalCorrect; ?></span>
                    <span class="stats-card-label">Correct</span>
                </div>
            </div>
            <div class="stats-card glass-panel">
                <div class="stats-card-icon" style="background: rgba(252, 129, 129, 0.15);">
                    <i class="fas fa-times-circle" style="color: #FC8181;"></i>
                </div>
                <div class="stats-card-content">
                    <span class="stats-card-value"><?php echo $totalPredictions - $totalCorrect; ?></span>
                    <span class="stats-card-label">Incorrect</span>
                </div>
            </div>
            <div class="stats-card glass-panel">
                <div class="stats-card-icon" style="background: rgba(200, 240, 100, 0.15);">
                    <i class="fas fa-percent" style="color: #c8f064;"></i>
                </div>
                <div class="stats-card-content">
                    <span class="stats-card-value"><?php echo $accuracyRate; ?>%</span>
                    <span class="stats-card-label">Accuracy Rate</span>
                </div>
            </div>
        </div>

        <!-- Filter Bar -->
        <div class="filter-bar glass-panel-subtle">
            <div class="filter-group">
                <span class="filter-label">Sport:</span>
                <a href="?sport=all&confidence=<?php echo $confidenceFilter; ?>&status=<?php echo $statusFilter; ?>" 
                   class="filter-btn <?php echo $sportFilter === 'all' ? 'active' : ''; ?>">
                    All
                </a>
                <?php foreach ($activeSports as $key => $sport): ?>
                    <a href="?sport=<?php echo $key; ?>&confidence=<?php echo $confidenceFilter; ?>&status=<?php echo $statusFilter; ?>" 
                       class="filter-btn <?php echo $sportFilter === $key ? 'active' : ''; ?>">
                        <?php echo $sport['display_name']; ?>
                    </a>
                <?php endforeach; ?>
            </div>
            <div class="filter-group">
                <span class="filter-label">Confidence:</span>
                <a href="?sport=<?php echo $sportFilter; ?>&confidence=all&status=<?php echo $statusFilter; ?>" 
                   class="filter-btn <?php echo $confidenceFilter === 'all' ? 'active' : ''; ?>">
                    All
                </a>
                <a href="?sport=<?php echo $sportFilter; ?>&confidence=very_high&status=<?php echo $statusFilter; ?>" 
                   class="filter-btn <?php echo $confidenceFilter === 'very_high' ? 'active' : ''; ?>">
                    Very High
                </a>
                <a href="?sport=<?php echo $sportFilter; ?>&confidence=high&status=<?php echo $statusFilter; ?>" 
                   class="filter-btn <?php echo $confidenceFilter === 'high' ? 'active' : ''; ?>">
                    High
                </a>
                <a href="?sport=<?php echo $sportFilter; ?>&confidence=medium&status=<?php echo $statusFilter; ?>" 
                   class="filter-btn <?php echo $confidenceFilter === 'medium' ? 'active' : ''; ?>">
                    Medium
                </a>
                <a href="?sport=<?php echo $sportFilter; ?>&confidence=low&status=<?php echo $statusFilter; ?>" 
                   class="filter-btn <?php echo $confidenceFilter === 'low' ? 'active' : ''; ?>">
                    Low
                </a>
            </div>
            <div class="filter-group">
                <span class="filter-label">Status:</span>
                <a href="?sport=<?php echo $sportFilter; ?>&confidence=<?php echo $confidenceFilter; ?>&status=pending" 
                   class="filter-btn <?php echo $statusFilter === 'pending' ? 'active' : ''; ?>">
                    Pending
                </a>
                <a href="?sport=<?php echo $sportFilter; ?>&confidence=<?php echo $confidenceFilter; ?>&status=correct" 
                   class="filter-btn <?php echo $statusFilter === 'correct' ? 'active' : ''; ?>">
                    Correct
                </a>
                <a href="?sport=<?php echo $sportFilter; ?>&confidence=<?php echo $confidenceFilter; ?>&status=incorrect" 
                   class="filter-btn <?php echo $statusFilter === 'incorrect' ? 'active' : ''; ?>">
                    Incorrect
                </a>
            </div>
        </div>

        <!-- Predictions Grid -->
        <?php if (empty($predictions)): ?>
            <div class="empty-state glass-panel">
                <i class="fas fa-brain" style="font-size: 48px; color: rgba(232, 237, 245, 0.2);"></i>
                <h3>No Predictions Found</h3>
                <p>Try adjusting your filters to see more predictions.</p>
            </div>
        <?php else: ?>
            <div class="predictions-grid">
                <?php foreach ($predictions as $prediction): ?>
                    <div class="prediction-card glass-panel">
                        <div class="prediction-card-header">
                            <div class="prediction-sport">
                                <?php echo $prediction['sport_name']; ?>
                            </div>
                            <div class="prediction-status">
                                <?php if ($prediction['actual_result'] === null): ?>
                                    <span class="status-badge pending">Pending</span>
                                <?php elseif ($prediction['actual_result'] == 1): ?>
                                    <span class="status-badge correct">✓ Correct</span>
                                <?php else: ?>
                                    <span class="status-badge incorrect">✗ Incorrect</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="prediction-card-body">
                            <div class="prediction-teams">
                                <div class="prediction-team home">
                                    <?php if ($prediction['home_logo']): ?>
                                        <img src="<?php echo $prediction['home_logo']; ?>" alt="<?php echo $prediction['home_team_name']; ?>" width="32" height="32">
                                    <?php endif; ?>
                                    <span class="prediction-team-name"><?php echo $prediction['home_abbr'] ?? $prediction['home_team_name']; ?></span>
                                    <?php if ($prediction['match_status'] === 'completed'): ?>
                                        <span class="prediction-team-score"><?php echo $prediction['home_score']; ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="prediction-vs">
                                    <span class="prediction-vs-text">VS</span>
                                    <span class="prediction-date"><?php echo date('M j, g:i A', strtotime($prediction['match_date'])); ?></span>
                                </div>
                                <div class="prediction-team away">
                                    <?php if ($prediction['away_logo']): ?>
                                        <img src="<?php echo $prediction['away_logo']; ?>" alt="<?php echo $prediction['away_team_name']; ?>" width="32" height="32">
                                    <?php endif; ?>
                                    <span class="prediction-team-name"><?php echo $prediction['away_abbr'] ?? $prediction['away_team_name']; ?></span>
                                    <?php if ($prediction['match_status'] === 'completed'): ?>
                                        <span class="prediction-team-score"><?php echo $prediction['away_score']; ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <div class="prediction-details">
                                <div class="prediction-winner">
                                    <i class="fas fa-trophy" style="color: #FFD700;"></i>
                                    <span>Predicted: <strong><?php echo $prediction['winner_abbr'] ?? $prediction['winner_name'] ?? 'Unknown'; ?></strong></span>
                                </div>
                                <div class="prediction-probability">
                                    <span class="prob-value"><?php echo $prediction['win_probability']; ?>%</span>
                                    <span class="prob-label">Win Probability</span>
                                </div>
                                <div class="prediction-confidence">
                                    <span class="confidence-dot" style="background: <?php echo confidenceColor($prediction['confidence_level'], true); ?>;"></span>
                                    <span><?php echo confidenceColor($prediction['confidence_level']); ?></span>
                                </div>
                                <?php if ($prediction['expected_value'] > 0): ?>
                                    <div class="prediction-ev">
                                        <span class="ev-value" style="color: <?php echo $prediction['expected_value'] >= 5 ? '#48BB78' : '#ED8936'; ?>;">
                                            +<?php echo $prediction['expected_value']; ?>%
                                        </span>
                                        <span class="ev-label">EV</span>
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <?php if ($prediction['prediction_summary']): ?>
                                <div class="prediction-summary">
                                    <p><?php echo truncateText($prediction['prediction_summary'], 120); ?></p>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="prediction-card-footer">
                            <a href="/match-detail.php?id=<?php echo $prediction['match_id']; ?>&sport=<?php echo getSportKeyById($prediction['sport_id']); ?>" 
                               class="prediction-detail-link">
                                View Match Details <i class="fas fa-arrow-right"></i>
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Pagination -->
            <?php if ($total > $perPage): ?>
                <div class="pagination-wrapper">
                    <?php
                    $totalPages = ceil($total / $perPage);
                    $baseUrl = "?sport=$sportFilter&confidence=$confidenceFilter&status=$statusFilter";
                    ?>
                    <div class="pagination">
                        <?php if ($page > 1): ?>
                            <a href="<?php echo $baseUrl; ?>&page=<?php echo $page - 1; ?>" class="pagination-btn">
                                <i class="fas fa-chevron-left"></i>
                            </a>
                        <?php endif; ?>
                        
                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <?php if ($i == $page): ?>
                                <span class="pagination-btn active"><?php echo $i; ?></span>
                            <?php elseif ($i <= 3 || $i > $totalPages - 3 || abs($i - $page) <= 2): ?>
                                <a href="<?php echo $baseUrl; ?>&page=<?php echo $i; ?>" class="pagination-btn"><?php echo $i; ?></a>
                            <?php elseif ($i == 4 && $page > 5): ?>
                                <span class="pagination-ellipsis">…</span>
                            <?php elseif ($i == $totalPages - 3 && $page < $totalPages - 4): ?>
                                <span class="pagination-ellipsis">…</span>
                            <?php endif; ?>
                        <?php endfor; ?>
                        
                        <?php if ($page < $totalPages): ?>
                            <a href="<?php echo $baseUrl; ?>&page=<?php echo $page + 1; ?>" class="pagination-btn">
                                <i class="fas fa-chevron-right"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        <?php endif; ?>

    </div>
</div>

<style>
/* Predictions Styles */
.predictions-container {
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

.page-actions {
    display: flex;
    gap: 12px;
    align-items: center;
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
}

.filter-btn:hover {
    color: #e8edf5;
    background: rgba(255, 255, 255, 0.05);
}

.filter-btn.active {
    color: #c8f064;
    background: rgba(200, 240, 100, 0.1);
}

/* Predictions Grid */
.predictions-grid {
    display: flex;
    flex-direction: column;
    gap: 16px;
}

.prediction-card {
    border-radius: 10px;
    overflow: hidden;
    background: rgba(10, 14, 26, 0.6);
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255, 255, 255, 0.04);
    transition: all 0.3s ease;
}

.prediction-card:hover {
    border-color: rgba(200, 240, 100, 0.08);
}

.prediction-card-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 12px 20px;
    background: rgba(255, 255, 255, 0.02);
    border-bottom: 1px solid rgba(255, 255, 255, 0.04);
}

.prediction-sport {
    font-size: 12px;
    color: rgba(232, 237, 245, 0.4);
}

.prediction-status {
    display: flex;
    gap: 8px;
}

.status-badge {
    font-size: 11px;
    padding: 2px 10px;
    border-radius: 10px;
    font-weight: 500;
}

.status-badge.pending {
    color: #ED8936;
    background: rgba(237, 137, 54, 0.1);
}

.status-badge.correct {
    color: #48BB78;
    background: rgba(72, 187, 120, 0.1);
}

.status-badge.incorrect {
    color: #FC8181;
    background: rgba(252, 129, 129, 0.1);
}

.prediction-card-body {
    padding: 16px 20px;
}

.prediction-teams {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 16px;
}

.prediction-team {
    display: flex;
    align-items: center;
    gap: 10px;
}

.prediction-team img {
    border-radius: 4px;
}

.prediction-team-name {
    font-weight: 500;
    color: #e8edf5;
}

.prediction-team-score {
    font-weight: 700;
    color: rgba(232, 237, 245, 0.4);
    margin-left: 8px;
}

.prediction-vs {
    display: flex;
    flex-direction: column;
    align-items: center;
}

.prediction-vs-text {
    font-size: 11px;
    color: rgba(232, 237, 245, 0.2);
}

.prediction-date {
    font-size: 11px;
    color: rgba(232, 237, 245, 0.3);
}

.prediction-details {
    display: flex;
    align-items: center;
    gap: 24px;
    padding: 10px 0;
    border-top: 1px solid rgba(255, 255, 255, 0.04);
    border-bottom: 1px solid rgba(255, 255, 255, 0.04);
}

.prediction-winner {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 13px;
    color: rgba(232, 237, 245, 0.6);
}

.prediction-winner strong {
    color: #e8edf5;
}

.prediction-probability {
    display: flex;
    align-items: center;
    gap: 6px;
}

.prob-value {
    font-size: 16px;
    font-weight: 700;
    color: #c8f064;
}

.prob-label {
    font-size: 11px;
    color: rgba(232, 237, 245, 0.3);
}

.prediction-confidence {
    display: flex;
    align-items: center;
    gap: 6px;
    font-size: 13px;
    color: rgba(232, 237, 245, 0.6);
}

.confidence-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    display: inline-block;
}

.prediction-ev {
    display: flex;
    align-items: center;
    gap: 4px;
}

.ev-value {
    font-size: 14px;
    font-weight: 600;
}

.ev-label {
    font-size: 10px;
    color: rgba(232, 237, 245, 0.3);
}

.prediction-summary {
    margin-top: 12px;
    padding-top: 12px;
    border-top: 1px solid rgba(255, 255, 255, 0.04);
}

.prediction-summary p {
    font-size: 13px;
    color: rgba(232, 237, 245, 0.5);
    margin: 0;
    line-height: 1.5;
}

.prediction-card-footer {
    padding: 10px 20px;
    border-top: 1px solid rgba(255, 255, 255, 0.04);
    display: flex;
    justify-content: flex-end;
}

.prediction-detail-link {
    font-size: 13px;
    color: rgba(200, 240, 100, 0.6);
    text-decoration: none;
    display: flex;
    align-items: center;
    gap: 6px;
    transition: color 0.3s ease;
}

.prediction-detail-link:hover {
    color: #c8f064;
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

/* Pagination */
.pagination-wrapper {
    margin-top: 24px;
    display: flex;
    justify-content: center;
}

.pagination {
    display: flex;
    gap: 4px;
    align-items: center;
}

.pagination-btn {
    padding: 6px 14px;
    border-radius: 6px;
    border: 1px solid rgba(255, 255, 255, 0.05);
    background: transparent;
    color: rgba(232, 237, 245, 0.5);
    font-size: 13px;
    text-decoration: none;
    transition: all 0.3s ease;
}

.pagination-btn:hover {
    border-color: rgba(200, 240, 100, 0.2);
    color: #e8edf5;
}

.pagination-btn.active {
    background: rgba(200, 240, 100, 0.1);
    border-color: rgba(200, 240, 100, 0.2);
    color: #c8f064;
}

.pagination-ellipsis {
    padding: 6px 8px;
    color: rgba(232, 237, 245, 0.2);
}

/* Responsive */
@media (max-width: 768px) {
    .page-header {
        flex-direction: column;
        align-items: flex-start;
    }
    
    .stats-row {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .filter-bar {
        flex-direction: column;
        align-items: stretch;
    }
    
    .filter-group {
        justify-content: center;
    }
    
    .prediction-teams {
        flex-wrap: wrap;
        justify-content: center;
        gap: 8px;
    }
    
    .prediction-details {
        flex-wrap: wrap;
        gap: 12px;
        justify-content: center;
    }
    
    .prediction-vs {
        order: 2;
    }
}

@media (max-width: 480px) {
    .stats-row {
        grid-template-columns: 1fr 1fr;
    }
    
    .prediction-team {
        flex-direction: column;
        gap: 4px;
    }
    
    .prediction-team img {
        width: 24px;
        height: 24px;
    }
}
</style>

<?php
// Include footer
require_once __DIR__ . '/../includes/footer.php';
?>