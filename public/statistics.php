<?php
/**
 * ODIN9 - Multi-Sport Analytics Platform
 * Statistics Page
 * Version: 1.0.0
 * 
 * This page displays sport-specific statistics including
 * team and player performance metrics.
 */

// Load configuration
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/sports_helper.php';

// Set page title
$pageTitle = 'Statistics';

// Get filters
$sportFilter = isset($_GET['sport']) ? sanitize($_GET['sport']) : 'all';
$statType = isset($_GET['stat_type']) ? sanitize($_GET['stat_type']) : 'team';
$season = isset($_GET['season']) ? sanitize($_GET['season']) : date('Y');

// Get active sports
$activeSports = getActiveSports();

// Get sport ID if specific sport selected
$sportId = null;
if ($sportFilter !== 'all') {
    $sportId = getSportId($sportFilter);
}

// Get statistics data
$teamStats = [];
$playerStats = [];
$statLabels = [];

// Determine which statistics to show based on sport
if ($statType === 'team' || $statType === 'all') {
    if ($sportId) {
        $teamStats = Statistic::getTeamsBySport($sportId, $season, [
            'order_by' => 'win_percentage',
            'limit' => 20
        ]);
        $statLabels = getSportStatFields($sportFilter, 'team');
    } else {
        // Get all sports team stats
        $teamStats = dbFetchAll(
            "SELECT st.*, t.name as team_name, t.abbreviation, t.logo_url, l.sport_id, s.display_name as sport_name
             FROM statistics_teams st 
             INNER JOIN teams t ON st.team_id = t.id 
             INNER JOIN leagues l ON t.league_id = l.id 
             INNER JOIN sports s ON l.sport_id = s.id 
             WHERE st.season = ? 
             ORDER BY st.win_percentage DESC 
             LIMIT 30",
            [$season]
        );
    }
}

if ($statType === 'player' || $statType === 'all') {
    if ($sportId) {
        $playerStats = Statistic::getPlayersBySport($sportId, $season, [
            'order_by' => 'points',
            'limit' => 20
        ]);
    } else {
        // Get all sports player stats (NBA default)
        $playerStats = Statistic::getPlayersBySport(1, $season, [
            'order_by' => 'points',
            'limit' => 20
        ]);
    }
}

// Get available seasons
$seasons = [];
for ($i = 0; $i < 5; $i++) {
    $year = date('Y') - $i;
    $seasons[] = $year;
}

// Include header
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<!-- ============================================================
STATISTICS CONTENT
============================================================ -->
<div class="statistics-container">
    <div class="container">
        
        <!-- Page Header -->
        <div class="page-header">
            <div>
                <h1 class="page-title">
                    <i class="fas fa-table" style="color: #4FD1C5;"></i>
                    Statistics
                </h1>
                <p class="page-subtitle">
                    Team and player performance metrics across all sports
                </p>
            </div>
            <div class="page-actions">
                <button class="btn btn-ghost btn-sm" onclick="location.reload()">
                    <i class="fas fa-rotate-right"></i> Refresh
                </button>
            </div>
        </div>

        <!-- Filter Bar -->
        <div class="filter-bar glass-panel-subtle">
            <div class="filter-group">
                <span class="filter-label">Sport:</span>
                <a href="?sport=all&stat_type=<?php echo $statType; ?>&season=<?php echo $season; ?>" 
                   class="filter-btn <?php echo $sportFilter === 'all' ? 'active' : ''; ?>">
                    All
                </a>
                <?php foreach ($activeSports as $key => $sport): ?>
                    <a href="?sport=<?php echo $key; ?>&stat_type=<?php echo $statType; ?>&season=<?php echo $season; ?>" 
                       class="filter-btn <?php echo $sportFilter === $key ? 'active' : ''; ?>">
                        <?php echo $sport['display_name']; ?>
                    </a>
                <?php endforeach; ?>
            </div>
            <div class="filter-group">
                <span class="filter-label">Type:</span>
                <a href="?sport=<?php echo $sportFilter; ?>&stat_type=team&season=<?php echo $season; ?>" 
                   class="filter-btn <?php echo $statType === 'team' ? 'active' : ''; ?>">
                    <i class="fas fa-users"></i> Team
                </a>
                <a href="?sport=<?php echo $sportFilter; ?>&stat_type=player&season=<?php echo $season; ?>" 
                   class="filter-btn <?php echo $statType === 'player' ? 'active' : ''; ?>">
                    <i class="fas fa-user"></i> Player
                </a>
                <a href="?sport=<?php echo $sportFilter; ?>&stat_type=all&season=<?php echo $season; ?>" 
                   class="filter-btn <?php echo $statType === 'all' ? 'active' : ''; ?>">
                    <i class="fas fa-layer-group"></i> All
                </a>
            </div>
            <div class="filter-group">
                <span class="filter-label">Season:</span>
                <select id="seasonSelect" class="filter-select">
                    <?php foreach ($seasons as $s): ?>
                        <option value="<?php echo $s; ?>" <?php echo $s == $season ? 'selected' : ''; ?>>
                            <?php echo $s . '-' . ($s + 1); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <!-- Team Statistics -->
        <?php if ($statType === 'team' || $statType === 'all'): ?>
            <div class="stats-section">
                <div class="stats-section-header">
                    <h2 class="stats-section-title">
                        <i class="fas fa-users" style="color: #4FD1C5;"></i>
                        Team Statistics
                        <span class="stats-count"><?php echo count($teamStats); ?> teams</span>
                    </h2>
                </div>
                
                <?php if (empty($teamStats)): ?>
                    <div class="empty-state glass-panel-subtle">
                        <p>No team statistics available.</p>
                    </div>
                <?php else: ?>
                    <div class="stats-table-wrapper glass-panel">
                        <table class="stats-table">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Team</th>
                                    <th>GP</th>
                                    <th>W</th>
                                    <th>L</th>
                                    <?php if (isset($teamStats[0]['ties'])): ?>
                                        <th>T</th>
                                    <?php endif; ?>
                                    <th>PCT</th>
                                    <th>PF</th>
                                    <th>PA</th>
                                    <th>Diff</th>
                                    <?php if (isset($teamStats[0]['avg_points_for'])): ?>
                                        <th>PPG</th>
                                    <?php endif; ?>
                                    <th>Streak</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $rank = 1;
                                foreach ($teamStats as $stat): 
                                    $diff = ($stat['points_for'] ?? 0) - ($stat['points_against'] ?? 0);
                                    $diffClass = $diff > 0 ? 'positive' : ($diff < 0 ? 'negative' : '');
                                ?>
                                    <tr>
                                        <td><?php echo $rank++; ?></td>
                                        <td>
                                            <div class="team-cell">
                                                <?php if ($stat['logo_url']): ?>
                                                    <img src="<?php echo $stat['logo_url']; ?>" alt="<?php echo $stat['team_name']; ?>" width="20" height="20">
                                                <?php endif; ?>
                                                <span class="team-name"><?php echo $stat['abbreviation'] ?? $stat['team_name']; ?></span>
                                                <?php if (isset($stat['sport_name'])): ?>
                                                    <span class="team-sport"><?php echo $stat['sport_name']; ?></span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td><?php echo $stat['games_played'] ?? 0; ?></td>
                                        <td class="wins"><?php echo $stat['wins'] ?? 0; ?></td>
                                        <td class="losses"><?php echo $stat['losses'] ?? 0; ?></td>
                                        <?php if (isset($stat['ties'])): ?>
                                            <td><?php echo $stat['ties'] ?? 0; ?></td>
                                        <?php endif; ?>
                                        <td><?php echo number_format($stat['win_percentage'] ?? 0, 3); ?></td>
                                        <td><?php echo $stat['points_for'] ?? 0; ?></td>
                                        <td><?php echo $stat['points_against'] ?? 0; ?></td>
                                        <td class="<?php echo $diffClass; ?>">
                                            <?php echo $diff > 0 ? '+' : ''; ?><?php echo $diff; ?>
                                        </td>
                                        <?php if (isset($stat['avg_points_for'])): ?>
                                            <td><?php echo number_format($stat['avg_points_for'] ?? 0, 1); ?></td>
                                        <?php endif; ?>
                                        <td>
                                            <span class="streak-badge <?php echo strpos($stat['streak'] ?? '', 'W') !== false ? 'streak-win' : 'streak-loss'; ?>">
                                                <?php echo $stat['streak'] ?? '-'; ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <!-- Player Statistics -->
        <?php if ($statType === 'player' || $statType === 'all'): ?>
            <div class="stats-section">
                <div class="stats-section-header">
                    <h2 class="stats-section-title">
                        <i class="fas fa-user" style="color: #9F7AEA;"></i>
                        Player Statistics
                        <span class="stats-count"><?php echo count($playerStats); ?> players</span>
                    </h2>
                </div>
                
                <?php if (empty($playerStats)): ?>
                    <div class="empty-state glass-panel-subtle">
                        <p>No player statistics available.</p>
                    </div>
                <?php else: ?>
                    <div class="stats-table-wrapper glass-panel">
                        <table class="stats-table">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Player</th>
                                    <th>Team</th>
                                    <th>GP</th>
                                    <th>PTS</th>
                                    <th>REB</th>
                                    <th>AST</th>
                                    <th>STL</th>
                                    <th>BLK</th>
                                    <th>FG%</th>
                                    <th>3PT%</th>
                                    <th>FT%</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $rank = 1;
                                foreach ($playerStats as $stat):
                                    // Get player name
                                    $player = Player::getById($stat['player_id']);
                                    $team = $stat['team_id'] ? Team::getById($stat['team_id']) : null;
                                ?>
                                    <tr>
                                        <td><?php echo $rank++; ?></td>
                                        <td>
                                            <span class="player-name"><?php echo $player ? $player->full_name : 'Unknown'; ?></span>
                                            <?php if ($player && $player->position): ?>
                                                <span class="player-position"><?php echo $player->position; ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo $team ? $team->abbreviation : '-'; ?></td>
                                        <td><?php echo $stat['games_played'] ?? 0; ?></td>
                                        <td class="points"><?php echo number_format($stat['points'] ?? 0, 1); ?></td>
                                        <td><?php echo number_format($stat['rebounds'] ?? 0, 1); ?></td>
                                        <td><?php echo number_format($stat['assists'] ?? 0, 1); ?></td>
                                        <td><?php echo number_format($stat['steals'] ?? 0, 1); ?></td>
                                        <td><?php echo number_format($stat['blocks'] ?? 0, 1); ?></td>
                                        <td><?php echo number_format(($stat['field_goal_pct'] ?? 0) * 100, 1); ?>%</td>
                                        <td><?php echo number_format(($stat['three_point_pct'] ?? 0) * 100, 1); ?>%</td>
                                        <td><?php echo number_format(($stat['free_throw_pct'] ?? 0) * 100, 1); ?>%</td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <!-- Advanced Stats Section (if sport-specific) -->
        <?php if ($sportId): ?>
            <?php $sportConfig = getSportConfig($sportFilter); ?>
            <div class="advanced-stats glass-panel">
                <h2 class="section-title">
                    <i class="fas fa-chart-bar" style="color: #c8f064;"></i>
                    Advanced Metrics - <?php echo $sportConfig['display_name'] ?? 'Sport'; ?>
                </h2>
                <div class="advanced-stats-grid">
                    <?php if ($sportFilter === 'nba'): ?>
                        <div class="advanced-stat-card">
                            <span class="advanced-stat-label">Offensive Rating</span>
                            <span class="advanced-stat-value">110.5</span>
                            <span class="advanced-stat-desc">Points per 100 possessions</span>
                        </div>
                        <div class="advanced-stat-card">
                            <span class="advanced-stat-label">Defensive Rating</span>
                            <span class="advanced-stat-value">106.2</span>
                            <span class="advanced-stat-desc">Points allowed per 100 possessions</span>
                        </div>
                        <div class="advanced-stat-card">
                            <span class="advanced-stat-label">Pace</span>
                            <span class="advanced-stat-value">98.5</span>
                            <span class="advanced-stat-desc">Possessions per game</span>
                        </div>
                        <div class="advanced-stat-card">
                            <span class="advanced-stat-label">Net Rating</span>
                            <span class="advanced-stat-value" style="color: #48BB78;">+4.3</span>
                            <span class="advanced-stat-desc">Offensive - Defensive Rating</span>
                        </div>
                    <?php elseif ($sportFilter === 'nfl'): ?>
                        <div class="advanced-stat-card">
                            <span class="advanced-stat-label">Yards Per Play</span>
                            <span class="advanced-stat-value">5.8</span>
                            <span class="advanced-stat-desc">Offensive efficiency</span>
                        </div>
                        <div class="advanced-stat-card">
                            <span class="advanced-stat-label">3rd Down %</span>
                            <span class="advanced-stat-value">42.3%</span>
                            <span class="advanced-stat-desc">Third down conversion rate</span>
                        </div>
                        <div class="advanced-stat-card">
                            <span class="advanced-stat-label">Red Zone %</span>
                            <span class="advanced-stat-value">58.7%</span>
                            <span class="advanced-stat-desc">Red zone efficiency</span>
                        </div>
                        <div class="advanced-stat-card">
                            <span class="advanced-stat-label">Turnover Diff</span>
                            <span class="advanced-stat-value" style="color: #48BB78;">+8</span>
                            <span class="advanced-stat-desc">Takeaways - Giveaways</span>
                        </div>
                    <?php elseif ($sportFilter === 'soccer'): ?>
                        <div class="advanced-stat-card">
                            <span class="advanced-stat-label">Possession %</span>
                            <span class="advanced-stat-value">58.5%</span>
                            <span class="advanced-stat-desc">Average possession</span>
                        </div>
                        <div class="advanced-stat-card">
                            <span class="advanced-stat-label">Pass Accuracy</span>
                            <span class="advanced-stat-value">84.2%</span>
                            <span class="advanced-stat-desc">Completion percentage</span>
                        </div>
                        <div class="advanced-stat-card">
                            <span class="advanced-stat-label">xG</span>
                            <span class="advanced-stat-value">1.85</span>
                            <span class="advanced-stat-desc">Expected goals per game</span>
                        </div>
                        <div class="advanced-stat-card">
                            <span class="advanced-stat-label">Clean Sheets</span>
                            <span class="advanced-stat-value">12</span>
                            <span class="advanced-stat-desc">Games without conceding</span>
                        </div>
                    <?php else: ?>
                        <div class="advanced-stat-card">
                            <span class="advanced-stat-label">Advanced Metrics</span>
                            <span class="advanced-stat-value" style="font-size: 16px;">Coming Soon</span>
                            <span class="advanced-stat-desc">Detailed analytics for this sport</span>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

    </div>
</div>

<style>
/* Statistics Styles */
.statistics-container {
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

.filter-select {
    padding: 4px 12px;
    border-radius: 4px;
    border: 1px solid rgba(255, 255, 255, 0.06);
    background: rgba(255, 255, 255, 0.04);
    color: rgba(232, 237, 245, 0.6);
    font-size: 12px;
    font-family: 'Inter', sans-serif;
    cursor: pointer;
}

.filter-select:focus {
    outline: none;
    border-color: rgba(200, 240, 100, 0.2);
}

/* Stats Section */
.stats-section {
    margin-bottom: 32px;
}

.stats-section-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 12px;
}

.stats-section-title {
    font-size: 18px;
    font-weight: 600;
    color: #e8edf5;
    margin: 0;
    display: flex;
    align-items: center;
    gap: 10px;
}

.stats-count {
    font-size: 13px;
    font-weight: 400;
    color: rgba(232, 237, 245, 0.3);
}

/* Stats Table */
.stats-table-wrapper {
    padding: 0;
    border-radius: 10px;
    overflow: hidden;
    background: rgba(10, 14, 26, 0.4);
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255, 255, 255, 0.04);
}

.stats-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 13px;
}

.stats-table thead th {
    text-align: left;
    padding: 10px 14px;
    color: rgba(232, 237, 245, 0.3);
    font-weight: 500;
    font-size: 10px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.05);
    background: rgba(10, 14, 26, 0.8);
}

.stats-table tbody td {
    padding: 8px 14px;
    color: rgba(232, 237, 245, 0.7);
    border-bottom: 1px solid rgba(255, 255, 255, 0.03);
}

.stats-table tbody tr:hover td {
    background: rgba(255, 255, 255, 0.02);
}

/* Team Cell */
.team-cell {
    display: flex;
    align-items: center;
    gap: 8px;
}

.team-cell img {
    border-radius: 3px;
}

.team-name {
    font-weight: 500;
    color: #e8edf5;
}

.team-sport {
    font-size: 11px;
    color: rgba(232, 237, 245, 0.2);
    margin-left: 4px;
}

/* Player Name */
.player-name {
    font-weight: 500;
    color: #e8edf5;
}

.player-position {
    font-size: 10px;
    color: rgba(232, 237, 245, 0.2);
    margin-left: 4px;
}

/* Stat Colors */
.wins {
    color: #48BB78;
}

.losses {
    color: #FC8181;
}

.points {
    color: #FFD700;
    font-weight: 600;
}

.positive {
    color: #48BB78;
}

.negative {
    color: #FC8181;
}

/* Streak Badge */
.streak-badge {
    font-size: 11px;
    padding: 2px 10px;
    border-radius: 10px;
    font-weight: 500;
    display: inline-block;
}

.streak-win {
    color: #48BB78;
    background: rgba(72, 187, 120, 0.1);
}

.streak-loss {
    color: #FC8181;
    background: rgba(252, 129, 129, 0.1);
}

/* Advanced Stats */
.advanced-stats {
    padding: 24px;
    border-radius: 10px;
    margin-top: 16px;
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

.advanced-stats-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 16px;
}

.advanced-stat-card {
    padding: 16px;
    border-radius: 8px;
    background: rgba(255, 255, 255, 0.02);
    border: 1px solid rgba(255, 255, 255, 0.04);
    text-align: center;
}

.advanced-stat-label {
    font-size: 12px;
    color: rgba(232, 237, 245, 0.3);
    display: block;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.advanced-stat-value {
    font-size: 24px;
    font-weight: 700;
    color: #c8f064;
    display: block;
    margin: 4px 0;
}

.advanced-stat-desc {
    font-size: 11px;
    color: rgba(232, 237, 245, 0.2);
}

/* Empty State */
.empty-state {
    padding: 32px;
    text-align: center;
    border-radius: 8px;
    background: rgba(10, 14, 26, 0.4);
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255, 255, 255, 0.04);
}

.empty-state p {
    color: rgba(232, 237, 245, 0.2);
    font-size: 14px;
    margin: 0;
}

/* Responsive */
@media (max-width: 1024px) {
    .advanced-stats-grid {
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
    
    .stats-table-wrapper {
        overflow-x: auto;
    }
    
    .stats-table {
        font-size: 12px;
        min-width: 700px;
    }
    
    .stats-table thead th,
    .stats-table tbody td {
        padding: 6px 10px;
    }
    
    .advanced-stats-grid {
        grid-template-columns: 1fr 1fr;
    }
}

@media (max-width: 480px) {
    .advanced-stats-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Season select change
    const seasonSelect = document.getElementById('seasonSelect');
    if (seasonSelect) {
        seasonSelect.addEventListener('change', function() {
            const url = new URL(window.location.href);
            url.searchParams.set('season', this.value);
            window.location.href = url.toString();
        });
    }
});
</script>

<?php
// Include footer
require_once __DIR__ . '/../includes/footer.php';
?>