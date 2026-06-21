<?php
/**
 * ODIN9 - Multi-Sport Analytics Platform
 * Live Scores Page
 * Version: 1.0.0
 * 
 * This page displays real-time live scores across all sports.
 */

// Load configuration
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/sports_helper.php';

// Set page title
$pageTitle = 'Live Scores';

// Get filters
$sportFilter = isset($_GET['sport']) ? sanitize($_GET['sport']) : 'all';
$statusFilter = isset($_GET['status']) ? sanitize($_GET['status']) : 'all';

// Get active sports
$activeSports = getActiveSports();

// Build query for matches
$query = "SELECT m.*, l.name as league_name, l.sport_id, 
          ht.name as home_team_name, ht.abbreviation as home_abbr, ht.logo_url as home_logo,
          at.name as away_team_name, at.abbreviation as away_abbr, at.logo_url as away_logo
          FROM matches m
          INNER JOIN leagues l ON m.league_id = l.id
          INNER JOIN teams ht ON m.home_team_id = ht.id
          INNER JOIN teams at ON m.away_team_id = at.id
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

// Apply status filter
if ($statusFilter === 'live') {
    $query .= " AND m.status = 'live'";
} elseif ($statusFilter === 'scheduled') {
    $query .= " AND m.status = 'scheduled'";
} elseif ($statusFilter === 'completed') {
    $query .= " AND m.status = 'completed'";
}

// Order by status (live first, then scheduled, then completed) and date
$query .= " ORDER BY 
            CASE m.status 
                WHEN 'live' THEN 0 
                WHEN 'scheduled' THEN 1 
                WHEN 'completed' THEN 2 
                ELSE 3 
            END,
            m.match_date ASC";

$matches = dbFetchAll($query, $params);

// Group matches by status
$liveMatches = array_filter($matches, function($m) {
    return $m['status'] === 'live';
});
$scheduledMatches = array_filter($matches, function($m) {
    return $m['status'] === 'scheduled';
});
$completedMatches = array_filter($matches, function($m) {
    return $m['status'] === 'completed';
});

// Calculate stats
$totalLive = count($liveMatches);
$totalScheduled = count($scheduledMatches);
$totalCompleted = count($completedMatches);

// Include header
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<!-- ============================================================
LIVE SCORES CONTENT
============================================================ -->
<div class="live-scores-container">
    <div class="container">
        
        <!-- Page Header -->
        <div class="page-header">
            <div>
                <h1 class="page-title">
                    <i class="fas fa-bolt" style="color: #c8f064;"></i>
                    Live Scores
                </h1>
                <p class="page-subtitle">
                    <?php echo $totalLive; ?> live games • 
                    <?php echo $totalScheduled; ?> scheduled • 
                    <?php echo $totalCompleted; ?> completed today
                </p>
            </div>
            <div class="page-actions">
                <button class="btn btn-ghost btn-sm" id="refreshScores">
                    <i class="fas fa-rotate-right"></i> Refresh
                </button>
                <span class="last-updated" id="lastUpdated">Updated: <?php echo date('h:i:s A'); ?></span>
            </div>
        </div>

        <!-- Filter Bar -->
        <div class="filter-bar glass-panel-subtle">
            <div class="filter-group">
                <a href="?sport=all&status=<?php echo $statusFilter; ?>" 
                   class="filter-btn <?php echo $sportFilter === 'all' ? 'active' : ''; ?>">
                    All Sports
                </a>
                <?php foreach ($activeSports as $key => $sport): ?>
                    <a href="?sport=<?php echo $key; ?>&status=<?php echo $statusFilter; ?>" 
                       class="filter-btn <?php echo $sportFilter === $key ? 'active' : ''; ?>">
                        <img src="<?php echo getSportIcon($key); ?>" alt="<?php echo $sport['display_name']; ?>" width="16" height="16">
                        <?php echo $sport['display_name']; ?>
                    </a>
                <?php endforeach; ?>
            </div>
            <div class="filter-group">
                <a href="?sport=<?php echo $sportFilter; ?>&status=all" 
                   class="filter-btn <?php echo $statusFilter === 'all' ? 'active' : ''; ?>">
                    All
                </a>
                <a href="?sport=<?php echo $sportFilter; ?>&status=live" 
                   class="filter-btn <?php echo $statusFilter === 'live' ? 'active' : ''; ?>">
                    <span class="live-dot"></span> Live
                </a>
                <a href="?sport=<?php echo $sportFilter; ?>&status=scheduled" 
                   class="filter-btn <?php echo $statusFilter === 'scheduled' ? 'active' : ''; ?>">
                    Scheduled
                </a>
                <a href="?sport=<?php echo $sportFilter; ?>&status=completed" 
                   class="filter-btn <?php echo $statusFilter === 'completed' ? 'active' : ''; ?>">
                    Completed
                </a>
            </div>
        </div>

        <!-- Live Games Section -->
        <?php if (!empty($liveMatches)): ?>
            <div class="scores-section">
                <h2 class="section-title">
                    <span class="live-badge-large">● LIVE</span>
                    <span class="section-count"><?php echo count($liveMatches); ?> games in progress</span>
                </h2>
                <div class="scores-grid">
                    <?php foreach ($liveMatches as $match): ?>
                        <div class="score-card live glass-panel" data-match-id="<?php echo $match['id']; ?>">
                            <div class="score-card-header">
                                <span class="score-league"><?php echo $match['league_name']; ?></span>
                                <span class="score-sport">
                                    <?php echo getSportName($match['sport_id']); ?>
                                </span>
                            </div>
                            <div class="score-card-body">
                                <div class="score-team home">
                                    <div class="score-team-info">
                                        <?php if ($match['home_logo']): ?>
                                            <img src="<?php echo $match['home_logo']; ?>" alt="<?php echo $match['home_team_name']; ?>" width="28" height="28">
                                        <?php endif; ?>
                                        <span class="score-team-name"><?php echo $match['home_abbr'] ?? $match['home_team_name']; ?></span>
                                    </div>
                                    <span class="score-team-score"><?php echo $match['home_score']; ?></span>
                                </div>
                                <div class="score-vs">
                                    <span class="score-vs-text">VS</span>
                                    <span class="score-period">
                                        <?php echo getSportPeriodDisplay(
                                            getSportKeyById($match['sport_id']),
                                            $match['period'] ?? '1',
                                            $match['period_time'] ?? ''
                                        ); ?>
                                    </span>
                                </div>
                                <div class="score-team away">
                                    <div class="score-team-info">
                                        <?php if ($match['away_logo']): ?>
                                            <img src="<?php echo $match['away_logo']; ?>" alt="<?php echo $match['away_team_name']; ?>" width="28" height="28">
                                        <?php endif; ?>
                                        <span class="score-team-name"><?php echo $match['away_abbr'] ?? $match['away_team_name']; ?></span>
                                    </div>
                                    <span class="score-team-score"><?php echo $match['away_score']; ?></span>
                                </div>
                            </div>
                            <div class="score-card-footer">
                                <a href="/match-detail.php?id=<?php echo $match['id']; ?>&sport=<?php echo getSportKeyById($match['sport_id']); ?>" 
                                   class="score-detail-link">
                                    View Details <i class="fas fa-arrow-right"></i>
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php elseif ($statusFilter === 'all' || $statusFilter === 'live'): ?>
            <div class="empty-state glass-panel">
                <i class="fas fa-clock" style="font-size: 48px; color: rgba(232, 237, 245, 0.2);"></i>
                <h3>No Live Games</h3>
                <p>There are currently no live games. Check back soon!</p>
            </div>
        <?php endif; ?>

        <!-- Scheduled Games Section -->
        <?php if (!empty($scheduledMatches) && ($statusFilter === 'all' || $statusFilter === 'scheduled')): ?>
            <div class="scores-section">
                <h2 class="section-title">
                    <i class="fas fa-calendar-day" style="color: #4FD1C5;"></i>
                    Scheduled Games
                    <span class="section-count"><?php echo count($scheduledMatches); ?> upcoming</span>
                </h2>
                <div class="scores-grid scheduled">
                    <?php foreach ($scheduledMatches as $match): ?>
                        <div class="score-card scheduled glass-panel-subtle">
                            <div class="score-card-header">
                                <span class="score-league"><?php echo $match['league_name']; ?></span>
                                <span class="score-time">
                                    <?php echo date('g:i A', strtotime($match['match_date'])); ?>
                                </span>
                            </div>
                            <div class="score-card-body">
                                <div class="score-team home">
                                    <div class="score-team-info">
                                        <?php if ($match['home_logo']): ?>
                                            <img src="<?php echo $match['home_logo']; ?>" alt="<?php echo $match['home_team_name']; ?>" width="24" height="24">
                                        <?php endif; ?>
                                        <span class="score-team-name"><?php echo $match['home_abbr'] ?? $match['home_team_name']; ?></span>
                                    </div>
                                </div>
                                <div class="score-vs">
                                    <span class="score-vs-text">VS</span>
                                    <span class="score-date">
                                        <?php echo date('M j', strtotime($match['match_date'])); ?>
                                    </span>
                                </div>
                                <div class="score-team away">
                                    <div class="score-team-info">
                                        <?php if ($match['away_logo']): ?>
                                            <img src="<?php echo $match['away_logo']; ?>" alt="<?php echo $match['away_team_name']; ?>" width="24" height="24">
                                        <?php endif; ?>
                                        <span class="score-team-name"><?php echo $match['away_abbr'] ?? $match['away_team_name']; ?></span>
                                    </div>
                                </div>
                            </div>
                            <div class="score-card-footer">
                                <a href="/match-detail.php?id=<?php echo $match['id']; ?>&sport=<?php echo getSportKeyById($match['sport_id']); ?>" 
                                   class="score-detail-link">
                                    Preview <i class="fas fa-arrow-right"></i>
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- Completed Games Section -->
        <?php if (!empty($completedMatches) && ($statusFilter === 'all' || $statusFilter === 'completed')): ?>
            <div class="scores-section">
                <h2 class="section-title">
                    <i class="fas fa-check-circle" style="color: #718096;"></i>
                    Completed Games
                    <span class="section-count"><?php echo count($completedMatches); ?> finished</span>
                </h2>
                <div class="scores-grid completed">
                    <?php foreach ($completedMatches as $match): ?>
                        <div class="score-card completed glass-panel-subtle">
                            <div class="score-card-header">
                                <span class="score-league"><?php echo $match['league_name']; ?></span>
                                <span class="score-status">Final</span>
                            </div>
                            <div class="score-card-body">
                                <div class="score-team home">
                                    <div class="score-team-info">
                                        <?php if ($match['home_logo']): ?>
                                            <img src="<?php echo $match['home_logo']; ?>" alt="<?php echo $match['home_team_name']; ?>" width="24" height="24">
                                        <?php endif; ?>
                                        <span class="score-team-name"><?php echo $match['home_abbr'] ?? $match['home_team_name']; ?></span>
                                    </div>
                                    <span class="score-team-score final"><?php echo $match['home_score']; ?></span>
                                </div>
                                <div class="score-vs">
                                    <span class="score-vs-text">VS</span>
                                    <span class="score-date">
                                        <?php echo date('M j', strtotime($match['match_date'])); ?>
                                    </span>
                                </div>
                                <div class="score-team away">
                                    <div class="score-team-info">
                                        <?php if ($match['away_logo']): ?>
                                            <img src="<?php echo $match['away_logo']; ?>" alt="<?php echo $match['away_team_name']; ?>" width="24" height="24">
                                        <?php endif; ?>
                                        <span class="score-team-name"><?php echo $match['away_abbr'] ?? $match['away_team_name']; ?></span>
                                    </div>
                                    <span class="score-team-score final"><?php echo $match['away_score']; ?></span>
                                </div>
                            </div>
                            <div class="score-card-footer">
                                <a href="/match-detail.php?id=<?php echo $match['id']; ?>&sport=<?php echo getSportKeyById($match['sport_id']); ?>" 
                                   class="score-detail-link">
                                    Recap <i class="fas fa-arrow-right"></i>
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

    </div>
</div>

<style>
/* Live Scores Styles */
.live-scores-container {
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

.last-updated {
    font-size: 12px;
    color: rgba(232, 237, 245, 0.3);
}

/* Filter Bar */
.filter-bar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 12px 16px;
    border-radius: 10px;
    margin-bottom: 32px;
    flex-wrap: wrap;
    gap: 12px;
    background: rgba(10, 14, 26, 0.6);
    backdrop-filter: blur(10px);
    border: 1px solid rgba(200, 240, 100, 0.06);
}

.filter-group {
    display: flex;
    gap: 4px;
    flex-wrap: wrap;
}

.filter-btn {
    display: flex;
    align-items: center;
    gap: 6px;
    padding: 6px 14px;
    border-radius: 6px;
    border: none;
    background: transparent;
    color: rgba(232, 237, 245, 0.5);
    font-size: 13px;
    font-weight: 500;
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

.filter-btn img {
    border-radius: 2px;
}

.live-dot {
    display: inline-block;
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #48BB78;
    animation: pulse-dot 2s infinite;
}

/* Scores Section */
.scores-section {
    margin-bottom: 32px;
}

.section-title {
    font-size: 18px;
    font-weight: 600;
    color: #e8edf5;
    margin-bottom: 16px;
    display: flex;
    align-items: center;
    gap: 12px;
}

.section-count {
    font-size: 13px;
    font-weight: 400;
    color: rgba(232, 237, 245, 0.3);
}

.live-badge-large {
    font-size: 12px;
    font-weight: 600;
    color: #48BB78;
    animation: pulse-dot 2s infinite;
}

/* Scores Grid */
.scores-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
    gap: 16px;
}

.scores-grid.scheduled {
    grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
}

.scores-grid.completed {
    grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
}

/* Score Card */
.score-card {
    padding: 16px;
    border-radius: 10px;
    background: rgba(10, 14, 26, 0.6);
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255, 255, 255, 0.04);
    transition: all 0.3s ease;
}

.score-card:hover {
    border-color: rgba(200, 240, 100, 0.08);
    transform: translateY(-2px);
}

.score-card.live {
    border-color: rgba(72, 187, 120, 0.3);
    background: rgba(72, 187, 120, 0.05);
}

.score-card-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 12px;
    font-size: 12px;
}

.score-league {
    color: rgba(232, 237, 245, 0.4);
}

.score-sport {
    color: rgba(232, 237, 245, 0.3);
}

.score-time {
    color: rgba(200, 240, 100, 0.5);
    font-weight: 500;
}

.score-status {
    color: rgba(232, 237, 245, 0.3);
    font-weight: 500;
}

.score-card-body {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 8px 0;
}

.score-team {
    display: flex;
    flex-direction: column;
    align-items: center;
    flex: 1;
    gap: 4px;
}

.score-team.home {
    align-items: flex-start;
}

.score-team.away {
    align-items: flex-end;
}

.score-team-info {
    display: flex;
    align-items: center;
    gap: 8px;
}

.score-team-name {
    font-size: 14px;
    font-weight: 500;
    color: #e8edf5;
}

.score-team-score {
    font-size: 22px;
    font-weight: 700;
    color: #e8edf5;
}

.score-team-score.final {
    color: rgba(232, 237, 245, 0.6);
}

.score-vs {
    display: flex;
    flex-direction: column;
    align-items: center;
    padding: 0 12px;
}

.score-vs-text {
    font-size: 11px;
    color: rgba(232, 237, 245, 0.2);
}

.score-period {
    font-size: 11px;
    color: rgba(232, 237, 245, 0.3);
}

.score-date {
    font-size: 11px;
    color: rgba(232, 237, 245, 0.3);
}

.score-card-footer {
    margin-top: 12px;
    padding-top: 10px;
    border-top: 1px solid rgba(255, 255, 255, 0.05);
    display: flex;
    justify-content: flex-end;
}

.score-detail-link {
    font-size: 13px;
    color: rgba(200, 240, 100, 0.6);
    text-decoration: none;
    display: flex;
    align-items: center;
    gap: 6px;
    transition: color 0.3s ease;
}

.score-detail-link:hover {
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

/* Animations */
@keyframes pulse-dot {
    0%, 100% { opacity: 1; }
    50% { opacity: 0.4; }
}

/* Responsive */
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
    
    .scores-grid {
        grid-template-columns: 1fr;
    }
    
    .scores-grid.scheduled,
    .scores-grid.completed {
        grid-template-columns: 1fr;
    }
    
    .score-team-score {
        font-size: 18px;
    }
}

@media (max-width: 480px) {
    .filter-group {
        gap: 2px;
    }
    
    .filter-btn {
        padding: 4px 10px;
        font-size: 12px;
    }
    
    .score-card-body {
        flex-direction: column;
        gap: 8px;
    }
    
    .score-team.home,
    .score-team.away {
        align-items: center;
        width: 100%;
        flex-direction: row;
        justify-content: space-between;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Auto-refresh live scores every 30 seconds
    function refreshLiveScores() {
        const sport = '<?php echo $sportFilter; ?>';
        const status = '<?php echo $statusFilter; ?>';
        
        fetch(`/api/live-scores.php?sport=${sport}&status=${status}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Update last updated time
                    const lastUpdated = document.getElementById('lastUpdated');
                    if (lastUpdated) {
                        const now = new Date();
                        lastUpdated.textContent = 'Updated: ' + now.toLocaleTimeString();
                    }
                    
                    // Update live scores count
                    if (data.live_count !== undefined) {
                        const liveBadge = document.querySelector('.live-badge-large');
                        if (liveBadge) {
                            liveBadge.textContent = '● LIVE (' + data.live_count + ')';
                        }
                    }
                }
            })
            .catch(() => {});
    }

    // Refresh button
    const refreshBtn = document.getElementById('refreshScores');
    if (refreshBtn) {
        refreshBtn.addEventListener('click', function() {
            const icon = this.querySelector('i');
            icon.classList.add('fa-spin');
            refreshLiveScores();
            setTimeout(() => {
                icon.classList.remove('fa-spin');
            }, 1000);
        });
    }

    // Auto-refresh every 30 seconds
    setInterval(refreshLiveScores, 30000);
});
</script>

<?php
// Include footer
require_once __DIR__ . '/../includes/footer.php';
?>