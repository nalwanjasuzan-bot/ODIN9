<?php
/**
 * ODIN9 - Multi-Sport Analytics Platform
 * Standings Page
 * Version: 1.0.0
 * 
 * This page displays league standings across all sports.
 */

// Load configuration
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/sports_helper.php';

// Set page title
$pageTitle = 'Standings';

// Get filters
$sportFilter = isset($_GET['sport']) ? sanitize($_GET['sport']) : 'all';
$leagueFilter = isset($_GET['league']) ? sanitize($_GET['league']) : 'all';

// Get active sports
$activeSports = getActiveSports();

// Get leagues based on sport filter
$leagues = [];
if ($sportFilter !== 'all') {
    $sportId = getSportId($sportFilter);
    if ($sportId) {
        $leagues = League::getBySport($sportId, true);
    }
} else {
    $leagues = League::getActiveLeagues();
}

// Filter leagues if specific league selected
if ($leagueFilter !== 'all') {
    $leagues = array_filter($leagues, function($l) use ($leagueFilter) {
        return $l['name'] === $leagueFilter || $l['id'] == $leagueFilter;
    });
}

// Get standings for each league
$standingsData = [];
$currentSeason = date('Y');

foreach ($leagues as $league) {
    $standings = dbFetchAll(
        "SELECT st.*, t.name as team_name, t.abbreviation, t.city, t.logo_url,
                t.league_id
         FROM statistics_teams st 
         INNER JOIN teams t ON st.team_id = t.id 
         WHERE t.league_id = ? AND st.season = ? 
         ORDER BY st.win_percentage DESC, st.points DESC, st.wins DESC",
        [$league['id'], $league['current_season'] ?? $currentSeason]
    );
    
    if (!empty($standings)) {
        $standingsData[] = [
            'league' => $league,
            'standings' => $standings
        ];
    }
}

// Include header
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<!-- ============================================================
STANDINGS CONTENT
============================================================ -->
<div class="standings-container">
    <div class="container">
        
        <!-- Page Header -->
        <div class="page-header">
            <div>
                <h1 class="page-title">
                    <i class="fas fa-ranking-star" style="color: #c8f064;"></i>
                    Standings
                </h1>
                <p class="page-subtitle">
                    League standings across all sports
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
                <a href="?sport=all&league=all" 
                   class="filter-btn <?php echo $sportFilter === 'all' ? 'active' : ''; ?>">
                    All
                </a>
                <?php foreach ($activeSports as $key => $sport): ?>
                    <a href="?sport=<?php echo $key; ?>&league=all" 
                       class="filter-btn <?php echo $sportFilter === $key ? 'active' : ''; ?>">
                        <?php echo $sport['display_name']; ?>
                    </a>
                <?php endforeach; ?>
            </div>
            <?php if (!empty($leagues)): ?>
                <div class="filter-group">
                    <span class="filter-label">League:</span>
                    <a href="?sport=<?php echo $sportFilter; ?>&league=all" 
                       class="filter-btn <?php echo $leagueFilter === 'all' ? 'active' : ''; ?>">
                        All
                    </a>
                    <?php foreach ($leagues as $league): ?>
                        <a href="?sport=<?php echo $sportFilter; ?>&league=<?php echo $league['name']; ?>" 
                           class="filter-btn <?php echo $leagueFilter === $league['name'] ? 'active' : ''; ?>">
                            <?php echo $league['name']; ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Standings Display -->
        <?php if (empty($standingsData)): ?>
            <div class="empty-state glass-panel">
                <i class="fas fa-ranking-star" style="font-size: 48px; color: rgba(232, 237, 245, 0.2);"></i>
                <h3>No Standings Available</h3>
                <p>No standings data available for the selected filters.</p>
            </div>
        <?php else: ?>
            <?php foreach ($standingsData as $data): ?>
                <?php $league = $data['league']; ?>
                <?php $standings = $data['standings']; ?>
                
                <div class="standings-section">
                    <div class="standings-header">
                        <h2 class="standings-title">
                            <?php echo htmlspecialchars($league['name']); ?>
                            <span class="standings-season"><?php echo $league['current_season'] ?? $currentSeason; ?></span>
                        </h2>
                        <span class="standings-country"><?php echo htmlspecialchars($league['country'] ?? ''); ?></span>
                    </div>
                    
                    <div class="standings-table-wrapper glass-panel">
                        <table class="standings-table">
                            <thead>
                                <tr>
                                    <th class="rank-col">#</th>
                                    <th class="team-col">Team</th>
                                    <th class="stat-col">GP</th>
                                    <th class="stat-col">W</th>
                                    <th class="stat-col">L</th>
                                    <?php if (isset($standings[0]['ties'])): ?>
                                        <th class="stat-col">T</th>
                                    <?php endif; ?>
                                    <th class="stat-col">PCT</th>
                                    <th class="stat-col">GB</th>
                                    <?php if (isset($standings[0]['points'])): ?>
                                        <th class="stat-col">PTS</th>
                                    <?php endif; ?>
                                    <th class="stat-col">Home</th>
                                    <th class="stat-col">Away</th>
                                    <th class="stat-col">Streak</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $rank = 1;
                                foreach ($standings as $team): 
                                    $winPct = $team['win_percentage'] ?? 0;
                                    $homeRecord = ($team['home_wins'] ?? 0) . '-' . ($team['home_losses'] ?? 0);
                                    $awayRecord = ($team['away_wins'] ?? 0) . '-' . ($team['away_losses'] ?? 0);
                                    $streak = $team['streak'] ?? '-';
                                    $isStreakWin = strpos($streak, 'W') !== false;
                                ?>
                                    <tr class="standings-row">
                                        <td class="rank-col">
                                            <span class="rank-number"><?php echo $rank++; ?></span>
                                        </td>
                                        <td class="team-col">
                                            <div class="team-info">
                                                <?php if ($team['logo_url']): ?>
                                                    <img src="<?php echo $team['logo_url']; ?>" alt="<?php echo $team['team_name']; ?>" width="24" height="24" class="team-logo">
                                                <?php endif; ?>
                                                <span class="team-name"><?php echo $team['abbreviation'] ?? $team['team_name']; ?></span>
                                                <span class="team-city"><?php echo $team['city'] ?? ''; ?></span>
                                            </div>
                                        </td>
                                        <td class="stat-col"><?php echo $team['games_played'] ?? 0; ?></td>
                                        <td class="stat-col wins"><?php echo $team['wins'] ?? 0; ?></td>
                                        <td class="stat-col losses"><?php echo $team['losses'] ?? 0; ?></td>
                                        <?php if (isset($team['ties'])): ?>
                                            <td class="stat-col"><?php echo $team['ties'] ?? 0; ?></td>
                                        <?php endif; ?>
                                        <td class="stat-col"><?php echo number_format($winPct, 3); ?></td>
                                        <td class="stat-col"><?php echo $team['games_back'] ?? '-'; ?></td>
                                        <?php if (isset($team['points'])): ?>
                                            <td class="stat-col points"><?php echo $team['points'] ?? 0; ?></td>
                                        <?php endif; ?>
                                        <td class="stat-col"><?php echo $homeRecord; ?></td>
                                        <td class="stat-col"><?php echo $awayRecord; ?></td>
                                        <td class="stat-col">
                                            <span class="streak-badge <?php echo $isStreakWin ? 'streak-win' : 'streak-loss'; ?>">
                                                <?php echo $streak; ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>

    </div>
</div>

<style>
/* Standings Styles */
.standings-container {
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

/* Standings Section */
.standings-section {
    margin-bottom: 32px;
}

.standings-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 12px;
}

.standings-title {
    font-size: 18px;
    font-weight: 600;
    color: #e8edf5;
    margin: 0;
    display: flex;
    align-items: center;
    gap: 12px;
}

.standings-season {
    font-size: 13px;
    font-weight: 400;
    color: rgba(232, 237, 245, 0.3);
}

.standings-country {
    font-size: 13px;
    color: rgba(232, 237, 245, 0.3);
}

/* Standings Table */
.standings-table-wrapper {
    padding: 0;
    border-radius: 10px;
    overflow: hidden;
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
    padding: 12px 16px;
    color: rgba(232, 237, 245, 0.3);
    font-weight: 500;
    font-size: 11px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.05);
    background: rgba(10, 14, 26, 0.8);
}

.standings-table tbody td {
    padding: 10px 16px;
    color: rgba(232, 237, 245, 0.7);
    border-bottom: 1px solid rgba(255, 255, 255, 0.03);
}

.standings-table tbody tr:hover td {
    background: rgba(255, 255, 255, 0.02);
}

.rank-col {
    width: 40px;
    text-align: center !important;
}

.team-col {
    min-width: 180px;
}

.stat-col {
    text-align: center !important;
    width: 50px;
}

/* Column Headers */
.rank-col,
.stat-col {
    text-align: center !important;
}

/* Rank */
.rank-number {
    font-weight: 600;
    color: rgba(232, 237, 245, 0.3);
}

.standings-row:nth-child(1) .rank-number {
    color: #FFD700;
}

.standings-row:nth-child(2) .rank-number {
    color: #C0C0C0;
}

.standings-row:nth-child(3) .rank-number {
    color: #CD7F32;
}

/* Team Info */
.team-info {
    display: flex;
    align-items: center;
    gap: 10px;
}

.team-logo {
    border-radius: 4px;
    flex-shrink: 0;
}

.team-name {
    font-weight: 500;
    color: #e8edf5;
}

.team-city {
    font-size: 12px;
    color: rgba(232, 237, 245, 0.3);
    margin-left: 4px;
}

/* Stats */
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
    .standings-table {
        font-size: 13px;
    }
    
    .stat-col {
        width: 40px;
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
    
    .standings-table-wrapper {
        overflow-x: auto;
    }
    
    .standings-table {
        font-size: 12px;
        min-width: 700px;
    }
    
    .standings-table thead th,
    .standings-table tbody td {
        padding: 8px 12px;
    }
    
    .team-city {
        display: none;
    }
    
    .stat-col {
        width: 30px;
    }
}

@media (max-width: 480px) {
    .standings-title {
        font-size: 16px;
    }
    
    .standings-season {
        font-size: 11px;
    }
    
    .standings-table thead th,
    .standings-table tbody td {
        padding: 6px 8px;
        font-size: 11px;
    }
    
    .team-logo {
        width: 18px;
        height: 18px;
    }
}
</style>

<?php
// Include footer
require_once __DIR__ . '/../includes/footer.php';
?>