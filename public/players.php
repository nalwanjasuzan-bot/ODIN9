<?php
/**
 * ODIN9 - Multi-Sport Analytics Platform
 * Players Page
 * Version: 1.0.0
 * 
 * This page displays player information and statistics
 * across all sports with search and filtering.
 */

// Load configuration
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/sports_helper.php';

// Set page title
$pageTitle = 'Players';

// Get filters
$sportFilter = isset($_GET['sport']) ? sanitize($_GET['sport']) : 'all';
$searchQuery = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$positionFilter = isset($_GET['position']) ? sanitize($_GET['position']) : 'all';
$teamFilter = isset($_GET['team']) ? sanitize($_GET['team']) : 'all';

// Get active sports
$activeSports = getActiveSports();

// Get sport ID if specific sport selected
$sportId = null;
if ($sportFilter !== 'all') {
    $sportId = getSportId($sportFilter);
}

// Build player query
$query = "SELECT p.*, t.name as team_name, t.abbreviation as team_abbr, t.logo_url as team_logo,
          l.name as league_name, l.sport_id,
          s.display_name as sport_name
          FROM players p
          INNER JOIN teams t ON p.team_id = t.id
          INNER JOIN leagues l ON t.league_id = l.id
          INNER JOIN sports s ON l.sport_id = s.id
          WHERE p.is_active = 1";

$params = [];

// Apply sport filter
if ($sportId) {
    $query .= " AND l.sport_id = ?";
    $params[] = $sportId;
}

// Apply search query
if (!empty($searchQuery)) {
    $query .= " AND (p.first_name LIKE ? OR p.last_name LIKE ? OR p.full_name LIKE ?)";
    $searchTerm = '%' . $searchQuery . '%';
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}

// Apply position filter
if ($positionFilter !== 'all') {
    $query .= " AND p.position = ?";
    $params[] = $positionFilter;
}

// Apply team filter
if ($teamFilter !== 'all') {
    $query .= " AND t.id = ?";
    $params[] = $teamFilter;
}

// Order by relevance or name
if (!empty($searchQuery)) {
    $query .= " ORDER BY 
                CASE 
                    WHEN p.full_name LIKE ? THEN 1
                    WHEN p.first_name LIKE ? THEN 2
                    WHEN p.last_name LIKE ? THEN 3
                    ELSE 4
                END,
                p.last_name ASC";
    $params[] = $searchQuery . '%';
    $params[] = $searchQuery . '%';
    $params[] = $searchQuery . '%';
} else {
    $query .= " ORDER BY p.last_name ASC, p.first_name ASC";
}

// Limit results
$query .= " LIMIT 50";

$players = dbFetchAll($query, $params);

// Get available teams for filter
$teams = [];
if ($sportId) {
    $teams = Team::getByLeague($sportId, true);
} else {
    $teams = dbFetchAll("SELECT * FROM teams WHERE is_active = 1 ORDER BY name LIMIT 100");
}

// Get available positions based on sport
$positions = [];
if ($sportFilter !== 'all') {
    $positions = getSportPositions($sportFilter);
} else {
    // Get positions from all sports
    foreach (array_keys($activeSports) as $key) {
        $pos = getSportPositions($key);
        $positions = array_merge($positions, $pos);
    }
    $positions = array_unique($positions);
}

// Include header
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<!-- ============================================================
PLAYERS CONTENT
============================================================ -->
<div class="players-container">
    <div class="container">
        
        <!-- Page Header -->
        <div class="page-header">
            <div>
                <h1 class="page-title">
                    <i class="fas fa-user-group" style="color: #9F7AEA;"></i>
                    Players
                </h1>
                <p class="page-subtitle">
                    Player profiles and statistics across all sports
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
                <a href="?sport=all&search=<?php echo urlencode($searchQuery); ?>&position=<?php echo $positionFilter; ?>&team=<?php echo $teamFilter; ?>" 
                   class="filter-btn <?php echo $sportFilter === 'all' ? 'active' : ''; ?>">
                    All
                </a>
                <?php foreach ($activeSports as $key => $sport): ?>
                    <a href="?sport=<?php echo $key; ?>&search=<?php echo urlencode($searchQuery); ?>&position=<?php echo $positionFilter; ?>&team=<?php echo $teamFilter; ?>" 
                       class="filter-btn <?php echo $sportFilter === $key ? 'active' : ''; ?>">
                        <?php echo $sport['display_name']; ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Search and Additional Filters -->
        <div class="search-bar glass-panel-subtle">
            <form method="GET" action="" class="search-form">
                <input type="hidden" name="sport" value="<?php echo $sportFilter; ?>">
                <input type="hidden" name="position" value="<?php echo $positionFilter; ?>">
                <input type="hidden" name="team" value="<?php echo $teamFilter; ?>">
                
                <div class="search-input-wrapper">
                    <i class="fas fa-search"></i>
                    <input type="text" 
                           name="search" 
                           class="search-input" 
                           placeholder="Search players by name..."
                           value="<?php echo htmlspecialchars($searchQuery); ?>">
                    <button type="submit" class="btn btn-primary btn-sm">Search</button>
                    <?php if (!empty($searchQuery)): ?>
                        <a href="?sport=<?php echo $sportFilter; ?>&position=<?php echo $positionFilter; ?>&team=<?php echo $teamFilter; ?>" 
                           class="btn btn-ghost btn-sm">
                            <i class="fas fa-times"></i> Clear
                        </a>
                    <?php endif; ?>
                </div>
            </form>
            
            <div class="filter-group">
                <span class="filter-label">Position:</span>
                <a href="?sport=<?php echo $sportFilter; ?>&search=<?php echo urlencode($searchQuery); ?>&position=all&team=<?php echo $teamFilter; ?>" 
                   class="filter-btn <?php echo $positionFilter === 'all' ? 'active' : ''; ?>">
                    All
                </a>
                <?php foreach ($positions as $posCode => $posName): ?>
                    <a href="?sport=<?php echo $sportFilter; ?>&search=<?php echo urlencode($searchQuery); ?>&position=<?php echo $posCode; ?>&team=<?php echo $teamFilter; ?>" 
                       class="filter-btn <?php echo $positionFilter === $posCode ? 'active' : ''; ?>">
                        <?php echo $posCode; ?>
                    </a>
                <?php endforeach; ?>
            </div>
            
            <?php if (!empty($teams)): ?>
                <div class="filter-group">
                    <span class="filter-label">Team:</span>
                    <a href="?sport=<?php echo $sportFilter; ?>&search=<?php echo urlencode($searchQuery); ?>&position=<?php echo $positionFilter; ?>&team=all" 
                       class="filter-btn <?php echo $teamFilter === 'all' ? 'active' : ''; ?>">
                        All
                    </a>
                    <?php foreach (array_slice($teams, 0, 10) as $team): ?>
                        <a href="?sport=<?php echo $sportFilter; ?>&search=<?php echo urlencode($searchQuery); ?>&position=<?php echo $positionFilter; ?>&team=<?php echo $team['id']; ?>" 
                           class="filter-btn <?php echo $teamFilter == $team['id'] ? 'active' : ''; ?>">
                            <?php echo $team['abbreviation'] ?? $team['name']; ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Results Count -->
        <div class="results-count">
            <span><?php echo count($players); ?> players found</span>
        </div>

        <!-- Players Grid -->
        <?php if (empty($players)): ?>
            <div class="empty-state glass-panel">
                <i class="fas fa-user-group" style="font-size: 48px; color: rgba(232, 237, 245, 0.2);"></i>
                <h3>No Players Found</h3>
                <p>Try adjusting your search or filters to find players.</p>
            </div>
        <?php else: ?>
            <div class="players-grid">
                <?php foreach ($players as $player): ?>
                    <div class="player-card glass-panel">
                        <div class="player-card-header">
                            <div class="player-avatar">
                                <?php if ($player['profile_image_url']): ?>
                                    <img src="<?php echo $player['profile_image_url']; ?>" alt="<?php echo $player['full_name']; ?>" width="56" height="56">
                                <?php else: ?>
                                    <div class="player-avatar-placeholder">
                                        <?php echo getInitials($player['full_name']); ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="player-card-info">
                                <h3 class="player-name"><?php echo htmlspecialchars($player['full_name']); ?></h3>
                                <div class="player-meta">
                                    <span class="player-team">
                                        <?php if ($player['team_logo']): ?>
                                            <img src="<?php echo $player['team_logo']; ?>" alt="<?php echo $player['team_name']; ?>" width="16" height="16">
                                        <?php endif; ?>
                                        <?php echo $player['team_abbr'] ?? $player['team_name']; ?>
                                    </span>
                                    <span class="player-sport"><?php echo $player['sport_name']; ?></span>
                                </div>
                            </div>
                        </div>
                        
                        <div class="player-card-body">
                            <div class="player-details">
                                <div class="player-detail">
                                    <span class="detail-label">Position</span>
                                    <span class="detail-value"><?php echo $player['position'] ?? '—'; ?></span>
                                </div>
                                <div class="player-detail">
                                    <span class="detail-label">Jersey</span>
                                    <span class="detail-value">#<?php echo $player['jersey_number'] ?? '—'; ?></span>
                                </div>
                                <div class="player-detail">
                                    <span class="detail-label">Height</span>
                                    <span class="detail-value"><?php echo $player['height_cm'] ? $player['height_cm'] . ' cm' : '—'; ?></span>
                                </div>
                                <div class="player-detail">
                                    <span class="detail-label">Weight</span>
                                    <span class="detail-value"><?php echo $player['weight_kg'] ? $player['weight_kg'] . ' kg' : '—'; ?></span>
                                </div>
                                <div class="player-detail">
                                    <span class="detail-label">Nationality</span>
                                    <span class="detail-value"><?php echo $player['nationality'] ?? '—'; ?></span>
                                </div>
                                <div class="player-detail">
                                    <span class="detail-label">Age</span>
                                    <span class="detail-value">
                                        <?php 
                                        if ($player['birth_date']) {
                                            $age = date_diff(date_create($player['birth_date']), date_create('now'))->y;
                                            echo $age . ' years';
                                        } else {
                                            echo '—';
                                        }
                                        ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                        
                        <div class="player-card-footer">
                            <a href="/player-detail.php?id=<?php echo $player['id']; ?>&sport=<?php echo getSportKeyById($player['sport_id']); ?>" 
                               class="player-detail-link">
                                View Profile <i class="fas fa-arrow-right"></i>
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

    </div>
</div>

<style>
/* Players Styles */
.players-container {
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
    margin-bottom: 12px;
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

/* Search Bar */
.search-bar {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    padding: 12px 16px;
    border-radius: 10px;
    margin-bottom: 16px;
    align-items: center;
    background: rgba(10, 14, 26, 0.6);
    backdrop-filter: blur(10px);
    border: 1px solid rgba(200, 240, 100, 0.06);
}

.search-form {
    flex: 1;
    min-width: 200px;
}

.search-input-wrapper {
    display: flex;
    align-items: center;
    gap: 8px;
    background: rgba(255, 255, 255, 0.04);
    border-radius: 8px;
    padding: 2px 4px 2px 12px;
    border: 1px solid rgba(255, 255, 255, 0.06);
    transition: border-color 0.3s ease;
}

.search-input-wrapper:focus-within {
    border-color: rgba(200, 240, 100, 0.2);
}

.search-input-wrapper i {
    color: rgba(232, 237, 245, 0.2);
}

.search-input {
    flex: 1;
    padding: 8px 0;
    border: none;
    background: transparent;
    color: #e8edf5;
    font-size: 14px;
    font-family: 'Inter', sans-serif;
}

.search-input:focus {
    outline: none;
}

.search-input::placeholder {
    color: rgba(232, 237, 245, 0.2);
}

/* Results Count */
.results-count {
    font-size: 13px;
    color: rgba(232, 237, 245, 0.3);
    margin-bottom: 16px;
}

/* Players Grid */
.players-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
    gap: 16px;
}

.player-card {
    padding: 20px;
    border-radius: 10px;
    background: rgba(10, 14, 26, 0.6);
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255, 255, 255, 0.04);
    transition: all 0.3s ease;
}

.player-card:hover {
    border-color: rgba(200, 240, 100, 0.08);
    transform: translateY(-2px);
}

.player-card-header {
    display: flex;
    gap: 16px;
    align-items: flex-start;
    margin-bottom: 12px;
}

.player-avatar {
    flex-shrink: 0;
}

.player-avatar img {
    border-radius: 50%;
    object-fit: cover;
    border: 2px solid rgba(200, 240, 100, 0.1);
}

.player-avatar-placeholder {
    width: 56px;
    height: 56px;
    border-radius: 50%;
    background: rgba(200, 240, 100, 0.1);
    color: #c8f064;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
    font-weight: 700;
    border: 2px solid rgba(200, 240, 100, 0.1);
}

.player-card-info {
    flex: 1;
    min-width: 0;
}

.player-name {
    font-size: 16px;
    font-weight: 600;
    color: #e8edf5;
    margin: 0 0 4px;
}

.player-meta {
    display: flex;
    align-items: center;
    gap: 12px;
    font-size: 13px;
    color: rgba(232, 237, 245, 0.4);
}

.player-team {
    display: flex;
    align-items: center;
    gap: 4px;
}

.player-team img {
    border-radius: 2px;
}

.player-sport {
    color: rgba(232, 237, 245, 0.2);
}

/* Player Details */
.player-card-body {
    margin-bottom: 12px;
}

.player-details {
    display: grid;
    grid-template-columns: 1fr 1fr 1fr;
    gap: 4px 16px;
    padding: 12px 0;
    border-top: 1px solid rgba(255, 255, 255, 0.04);
    border-bottom: 1px solid rgba(255, 255, 255, 0.04);
}

.player-detail {
    display: flex;
    flex-direction: column;
}

.detail-label {
    font-size: 10px;
    color: rgba(232, 237, 245, 0.2);
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.detail-value {
    font-size: 13px;
    font-weight: 500;
    color: rgba(232, 237, 245, 0.6);
}

.player-card-footer {
    display: flex;
    justify-content: flex-end;
}

.player-detail-link {
    font-size: 13px;
    color: rgba(200, 240, 100, 0.6);
    text-decoration: none;
    display: flex;
    align-items: center;
    gap: 6px;
    transition: color 0.3s ease;
}

.player-detail-link:hover {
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
    
    .search-bar {
        flex-direction: column;
        align-items: stretch;
    }
    
    .search-form {
        min-width: unset;
    }
    
    .players-grid {
        grid-template-columns: 1fr;
    }
    
    .player-details {
        grid-template-columns: 1fr 1fr;
    }
}

@media (max-width: 480px) {
    .player-details {
        grid-template-columns: 1fr;
    }
    
    .player-card-header {
        flex-direction: column;
        align-items: center;
        text-align: center;
    }
    
    .player-meta {
        justify-content: center;
    }
}
</style>

<?php
// Include footer
require_once __DIR__ . '/../includes/footer.php';
?>