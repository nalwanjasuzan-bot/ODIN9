<?php
/**
 * ODIN9 - Multi-Sport Analytics Platform
 * User Dashboard
 * Version: 1.0.0
 * 
 * This page displays user-specific information including
 * saved bets, history, favorites, and account settings.
 */

// Load configuration
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/sports_helper.php';

// Load models
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Team.php';
require_once __DIR__ . '/../models/League.php';
require_once __DIR__ . '/../models/GameMatch.php';
require_once __DIR__ . '/../models/Player.php';
require_once __DIR__ . '/../models/Prediction.php';
require_once __DIR__ . '/../models/BettingInsight.php';

// Set page title
$pageTitle = 'My Dashboard';

// Require login
requireLogin();

// Get current user
$user = getCurrentUser();
if (!$user) {
    logoutUser();
    header('Location: /login.php');
    exit;
}

// Get user object
$userObj = User::getById($user['id']);

// Get active tab
$activeTab = isset($_GET['tab']) ? sanitize($_GET['tab']) : 'overview';

// Get user data
$bets = $userObj ? $userObj->getBets(['limit' => 20]) : [];
$favorites = $userObj ? $userObj->getFavorites() : [];
$notifications = $userObj ? $userObj->getNotifications(false, 10) : [];
$unreadCount = $userObj ? $userObj->getUnreadNotificationCount() : 0;

// Get betting statistics
$totalBets = count($bets);
$wonBets = count(array_filter($bets, function($bet) {
    return $bet['status'] === 'won';
}));
$lostBets = count(array_filter($bets, function($bet) {
    return $bet['status'] === 'lost';
}));
$pendingBets = count(array_filter($bets, function($bet) {
    return $bet['status'] === 'pending';
}));

$winRate = $totalBets > 0 ? round(($wonBets / $totalBets) * 100, 1) : 0;

// Get user preferences
$preferences = $userObj ? $userObj->getPreferences() : [];

// Include header
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<!-- ============================================================
USER DASHBOARD CONTENT
============================================================ -->
<div class="user-dashboard-container">
    <div class="container">
        
        <!-- Page Header -->
        <div class="page-header">
            <div>
                <h1 class="page-title">
                    <i class="fas fa-user" style="color: #c8f064;"></i>
                    My Dashboard
                </h1>
                <p class="page-subtitle">
                    Welcome back, <?php echo htmlspecialchars($user['first_name'] ?: $user['username']); ?>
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
                <div class="stats-card-icon" style="background: rgba(72, 187, 120, 0.15);">
                    <i class="fas fa-wallet" style="color: #48BB78;"></i>
                </div>
                <div class="stats-card-content">
                    <span class="stats-card-value">$0.00</span>
                    <span class="stats-card-label">Bankroll</span>
                </div>
            </div>
            <div class="stats-card glass-panel">
                <div class="stats-card-icon" style="background: rgba(200, 240, 100, 0.15);">
                    <i class="fas fa-percent" style="color: #c8f064;"></i>
                </div>
                <div class="stats-card-content">
                    <span class="stats-card-value"><?php echo $winRate; ?>%</span>
                    <span class="stats-card-label">Win Rate</span>
                </div>
            </div>
            <div class="stats-card glass-panel">
                <div class="stats-card-icon" style="background: rgba(237, 137, 54, 0.15);">
                    <i class="fas fa-clock" style="color: #ED8936;"></i>
                </div>
                <div class="stats-card-content">
                    <span class="stats-card-value"><?php echo $pendingBets; ?></span>
                    <span class="stats-card-label">Pending Bets</span>
                </div>
            </div>
            <div class="stats-card glass-panel">
                <div class="stats-card-icon" style="background: rgba(159, 122, 234, 0.15);">
                    <i class="fas fa-heart" style="color: #9F7AEA;"></i>
                </div>
                <div class="stats-card-content">
                    <span class="stats-card-value"><?php echo count($favorites); ?></span>
                    <span class="stats-card-label">Favorites</span>
                </div>
            </div>
        </div>

        <!-- Tab Navigation -->
        <div class="tab-nav glass-panel-subtle">
            <a href="?tab=overview" class="tab-link <?php echo $activeTab === 'overview' ? 'active' : ''; ?>">
                <i class="fas fa-chart-simple"></i> Overview
            </a>
            <a href="?tab=bets" class="tab-link <?php echo $activeTab === 'bets' ? 'active' : ''; ?>">
                <i class="fas fa-wallet"></i> My Bets
            </a>
            <a href="?tab=favorites" class="tab-link <?php echo $activeTab === 'favorites' ? 'active' : ''; ?>">
                <i class="fas fa-heart"></i> Favorites
            </a>
            <a href="?tab=notifications" class="tab-link <?php echo $activeTab === 'notifications' ? 'active' : ''; ?>">
                <i class="fas fa-bell"></i> Notifications
                <?php if ($unreadCount > 0): ?>
                    <span class="notification-badge"><?php echo $unreadCount; ?></span>
                <?php endif; ?>
            </a>
            <a href="?tab=settings" class="tab-link <?php echo $activeTab === 'settings' ? 'active' : ''; ?>">
                <i class="fas fa-gear"></i> Settings
            </a>
        </div>

        <!-- Tab Content -->
        <div class="tab-content">
            
            <?php if ($activeTab === 'overview'): ?>
                <!-- Overview Tab -->
                <div class="overview-grid">
                    
                    <!-- User Info Card -->
                    <div class="user-info-card glass-panel">
                        <div class="user-avatar-large">
                            <div class="avatar-initials-large">
                                <?php echo getInitials($user['first_name'] . ' ' . $user['last_name'], 2); ?>
                            </div>
                        </div>
                        <div class="user-info-details">
                            <h3><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></h3>
                            <p class="user-email"><?php echo htmlspecialchars($user['email']); ?></p>
                            <p class="user-role"><?php echo ucfirst($user['role']); ?></p>
                            <div class="user-verified">
                                <span class="verified-badge <?php echo $user['is_verified'] ? 'verified' : 'unverified'; ?>">
                                    <i class="fas <?php echo $user['is_verified'] ? 'fa-check-circle' : 'fa-clock'; ?>"></i>
                                    <?php echo $user['is_verified'] ? 'Verified' : 'Pending Verification'; ?>
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Quick Stats -->
                    <div class="quick-stats-card glass-panel">
                        <h4>Account Summary</h4>
                        <div class="quick-stats-grid">
                            <div class="quick-stat">
                                <span class="quick-stat-value"><?php echo $totalBets; ?></span>
                                <span class="quick-stat-label">Total Bets</span>
                            </div>
                            <div class="quick-stat">
                                <span class="quick-stat-value" style="color: #48BB78;"><?php echo $wonBets; ?></span>
                                <span class="quick-stat-label">Won</span>
                            </div>
                            <div class="quick-stat">
                                <span class="quick-stat-value" style="color: #FC8181;"><?php echo $lostBets; ?></span>
                                <span class="quick-stat-label">Lost</span>
                            </div>
                            <div class="quick-stat">
                                <span class="quick-stat-value" style="color: #ED8936;"><?php echo $pendingBets; ?></span>
                                <span class="quick-stat-label">Pending</span>
                            </div>
                        </div>
                    </div>

                    <!-- Recent Activity -->
                    <div class="recent-activity-card glass-panel">
                        <h4>Recent Activity</h4>
                        <?php if (empty($bets)): ?>
                            <p class="empty-message">No recent activity. Start betting to see your history here!</p>
                        <?php else: ?>
                            <div class="activity-list">
                                <?php foreach (array_slice($bets, 0, 5) as $bet): ?>
                                    <div class="activity-item">
                                        <div class="activity-icon <?php echo $bet['status']; ?>">
                                            <i class="fas <?php echo $bet['status'] === 'won' ? 'fa-check' : ($bet['status'] === 'lost' ? 'fa-times' : 'fa-clock'); ?>"></i>
                                        </div>
                                        <div class="activity-details">
                                            <span class="activity-title"><?php echo htmlspecialchars($bet['selection'] ?? 'Bet'); ?></span>
                                            <span class="activity-date"><?php echo formatRelativeTime($bet['created_at']); ?></span>
                                        </div>
                                        <span class="activity-status status-<?php echo $bet['status']; ?>">
                                            <?php echo ucfirst($bet['status']); ?>
                                        </span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Favorites Preview -->
                    <div class="favorites-preview-card glass-panel">
                        <h4>Your Favorites</h4>
                        <?php if (empty($favorites)): ?>
                            <p class="empty-message">No favorites yet. Start following teams and players!</p>
                        <?php else: ?>
                            <div class="favorites-grid">
                                <?php foreach (array_slice($favorites, 0, 6) as $fav): ?>
                                    <div class="favorite-item">
                                        <span class="favorite-type"><?php echo ucfirst($fav['entity_type']); ?></span>
                                        <span class="favorite-name"><?php echo $fav['entity_id']; ?></span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                </div>

            <?php elseif ($activeTab === 'bets'): ?>
                <!-- Bets Tab -->
                <div class="bets-section glass-panel">
                    <div class="section-header">
                        <h3><i class="fas fa-wallet"></i> My Bets</h3>
                        <div class="bet-filters">
                            <button class="filter-btn active" data-filter="all">All</button>
                            <button class="filter-btn" data-filter="pending">Pending</button>
                            <button class="filter-btn" data-filter="won">Won</button>
                            <button class="filter-btn" data-filter="lost">Lost</button>
                        </div>
                    </div>
                    
                    <?php if (empty($bets)): ?>
                        <div class="empty-state">
                            <i class="fas fa-wallet" style="font-size: 48px; color: rgba(232, 237, 245, 0.1);"></i>
                            <h3>No Bets Yet</h3>
                            <p>Start placing bets to track your performance here.</p>
                            <a href="/predictions.php" class="btn btn-primary btn-sm">View Predictions</a>
                        </div>
                    <?php else: ?>
                        <div class="bets-table-wrapper">
                            <table class="bets-table">
                                <thead>
                                    <tr>
                                        <th>Match</th>
                                        <th>Selection</th>
                                        <th>Odds</th>
                                        <th>Stake</th>
                                        <th>Status</th>
                                        <th>Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($bets as $bet): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($bet['match_id'] ?? 'N/A'); ?></td>
                                            <td><?php echo htmlspecialchars($bet['selection'] ?? '—'); ?></td>
                                            <td><?php echo $bet['odds'] ? formatOdds($bet['odds']) : '—'; ?></td>
                                            <td>$<?php echo number_format($bet['stake'] ?? 0, 2); ?></td>
                                            <td>
                                                <span class="status-badge status-<?php echo $bet['status']; ?>">
                                                    <?php echo ucfirst($bet['status']); ?>
                                                </span>
                                            </td>
                                            <td><?php echo date('M j, Y', strtotime($bet['created_at'])); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>

            <?php elseif ($activeTab === 'favorites'): ?>
                <!-- Favorites Tab -->
                <div class="favorites-section glass-panel">
                    <div class="section-header">
                        <h3><i class="fas fa-heart"></i> Favorites</h3>
                        <span class="favorites-count"><?php echo count($favorites); ?> items</span>
                    </div>
                    
                    <?php if (empty($favorites)): ?>
                        <div class="empty-state">
                            <i class="fas fa-heart" style="font-size: 48px; color: rgba(232, 237, 245, 0.1);"></i>
                            <h3>No Favorites</h3>
                            <p>Follow teams, players, and leagues to get personalized updates.</p>
                            <a href="/" class="btn btn-primary btn-sm">Browse Sports</a>
                        </div>
                    <?php else: ?>
                        <div class="favorites-list">
                            <?php foreach ($favorites as $fav): ?>
                                <div class="favorite-card">
                                    <div class="favorite-card-content">
                                        <span class="fav-type-badge"><?php echo ucfirst($fav['entity_type']); ?></span>
                                        <span class="fav-entity-name"><?php echo $fav['entity_id']; ?></span>
                                    </div>
                                    <button class="fav-remove-btn" data-id="<?php echo $fav['id']; ?>">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

            <?php elseif ($activeTab === 'notifications'): ?>
                <!-- Notifications Tab -->
                <div class="notifications-section glass-panel">
                    <div class="section-header">
                        <h3><i class="fas fa-bell"></i> Notifications</h3>
                        <?php if ($unreadCount > 0): ?>
                            <button class="btn btn-ghost btn-sm" id="markAllRead">
                                <i class="fas fa-check-double"></i> Mark All Read
                            </button>
                        <?php endif; ?>
                    </div>
                    
                    <?php if (empty($notifications)): ?>
                        <div class="empty-state">
                            <i class="fas fa-bell" style="font-size: 48px; color: rgba(232, 237, 245, 0.1);"></i>
                            <h3>No Notifications</h3>
                            <p>You're all caught up! Check back later for updates.</p>
                        </div>
                    <?php else: ?>
                        <div class="notifications-list">
                            <?php foreach ($notifications as $notification): ?>
                                <div class="notification-item <?php echo $notification['is_read'] ? 'read' : 'unread'; ?>">
                                    <div class="notification-icon">
                                        <i class="fas <?php echo $notification['type'] === 'success' ? 'fa-check-circle' : ($notification['type'] === 'warning' ? 'fa-exclamation-triangle' : 'fa-info-circle'); ?>"></i>
                                    </div>
                                    <div class="notification-content">
                                        <h4><?php echo htmlspecialchars($notification['title']); ?></h4>
                                        <p><?php echo htmlspecialchars($notification['message']); ?></p>
                                        <span class="notification-time"><?php echo formatRelativeTime($notification['created_at']); ?></span>
                                    </div>
                                    <?php if (!$notification['is_read']): ?>
                                        <button class="notification-read-btn" data-id="<?php echo $notification['id']; ?>">
                                            <i class="fas fa-check"></i>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

            <?php elseif ($activeTab === 'settings'): ?>
                <!-- Settings Tab -->
                <div class="settings-section glass-panel">
                    <h3><i class="fas fa-gear"></i> Account Settings</h3>
                    
                    <form method="POST" action="/api/update-profile.php" class="settings-form">
                        <div class="form-group">
                            <label for="first_name" class="form-label">First Name</label>
                            <input type="text" id="first_name" name="first_name" class="form-input" 
                                   value="<?php echo htmlspecialchars($user['first_name'] ?? ''); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="last_name" class="form-label">Last Name</label>
                            <input type="text" id="last_name" name="last_name" class="form-input" 
                                   value="<?php echo htmlspecialchars($user['last_name'] ?? ''); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" id="email" name="email" class="form-input" 
                                   value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Preferences</label>
                            <div class="preferences-grid">
                                <label class="toggle-label">
                                    <span>Dark Mode</span>
                                    <input type="checkbox" name="dark_mode" <?php echo ($preferences['theme'] ?? 'dark') === 'dark' ? 'checked' : ''; ?>>
                                    <span class="toggle-switch"></span>
                                </label>
                                <label class="toggle-label">
                                    <span>Email Notifications</span>
                                    <input type="checkbox" name="email_notifications" <?php echo ($preferences['notifications'] ?? true) ? 'checked' : ''; ?>>
                                    <span class="toggle-switch"></span>
                                </label>
                                <label class="toggle-label">
                                    <span>Push Notifications</span>
                                    <input type="checkbox" name="push_notifications" <?php echo ($preferences['push_notifications'] ?? true) ? 'checked' : ''; ?>>
                                    <span class="toggle-switch"></span>
                                </label>
                            </div>
                        </div>
                        
                        <button type="submit" class="btn btn-primary">Save Settings</button>
                    </form>
                    
                    <hr class="settings-divider">
                    
                    <div class="settings-danger">
                        <h4>Danger Zone</h4>
                        <p>Permanently delete your account and all associated data.</p>
                        <button class="btn btn-danger" id="deleteAccount">Delete Account</button>
                    </div>
                </div>
            <?php endif; ?>

        </div>
    </div>
</div>

<style>
/* User Dashboard Styles */
.user-dashboard-container {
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

/* Tab Navigation */
.tab-nav {
    display: flex;
    gap: 4px;
    padding: 4px;
    border-radius: 10px;
    margin-bottom: 24px;
    background: rgba(10, 14, 26, 0.6);
    backdrop-filter: blur(10px);
    border: 1px solid rgba(200, 240, 100, 0.06);
    overflow-x: auto;
}

.tab-link {
    padding: 10px 20px;
    border-radius: 8px;
    color: rgba(232, 237, 245, 0.5);
    font-size: 14px;
    font-weight: 500;
    text-decoration: none;
    transition: all 0.3s ease;
    white-space: nowrap;
    display: flex;
    align-items: center;
    gap: 8px;
}

.tab-link:hover {
    color: #e8edf5;
    background: rgba(255, 255, 255, 0.05);
}

.tab-link.active {
    color: #c8f064;
    background: rgba(200, 240, 100, 0.1);
}

.notification-badge {
    background: #FC8181;
    color: #fff;
    font-size: 10px;
    font-weight: 600;
    padding: 2px 8px;
    border-radius: 10px;
    margin-left: 4px;
}

/* Tab Content */
.tab-content {
    min-height: 400px;
}

/* Overview Grid */
.overview-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
}

.user-info-card {
    padding: 24px;
    border-radius: 10px;
    background: rgba(10, 14, 26, 0.6);
    backdrop-filter: blur(10px);
    border: 1px solid rgba(200, 240, 100, 0.06);
    display: flex;
    gap: 20px;
    align-items: flex-start;
}

.user-avatar-large {
    flex-shrink: 0;
}

.avatar-initials-large {
    width: 72px;
    height: 72px;
    border-radius: 50%;
    background: rgba(200, 240, 100, 0.15);
    color: #c8f064;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 28px;
    font-weight: 700;
    border: 2px solid rgba(200, 240, 100, 0.2);
}

.user-info-details h3 {
    font-size: 18px;
    font-weight: 600;
    color: #e8edf5;
    margin: 0 0 4px;
}

.user-email {
    font-size: 14px;
    color: rgba(232, 237, 245, 0.4);
    margin: 0 0 2px;
}

.user-role {
    font-size: 13px;
    color: rgba(232, 237, 245, 0.3);
    margin: 0 0 8px;
}

.verified-badge {
    font-size: 12px;
    padding: 4px 12px;
    border-radius: 12px;
}

.verified-badge.verified {
    color: #48BB78;
    background: rgba(72, 187, 120, 0.1);
}

.verified-badge.unverified {
    color: #ED8936;
    background: rgba(237, 137, 54, 0.1);
}

.quick-stats-card,
.recent-activity-card,
.favorites-preview-card {
    padding: 20px;
    border-radius: 10px;
    background: rgba(10, 14, 26, 0.6);
    backdrop-filter: blur(10px);
    border: 1px solid rgba(200, 240, 100, 0.06);
}

.quick-stats-card h4,
.recent-activity-card h4,
.favorites-preview-card h4 {
    font-size: 14px;
    font-weight: 600;
    color: rgba(232, 237, 245, 0.6);
    margin: 0 0 12px;
}

.quick-stats-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 8px;
}

.quick-stat {
    text-align: center;
}

.quick-stat-value {
    font-size: 20px;
    font-weight: 700;
    color: #e8edf5;
    display: block;
}

.quick-stat-label {
    font-size: 11px;
    color: rgba(232, 237, 245, 0.3);
}

/* Activity List */
.activity-list {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.activity-item {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 8px 12px;
    border-radius: 6px;
    background: rgba(255, 255, 255, 0.02);
}

.activity-icon {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 12px;
}

.activity-icon.won {
    background: rgba(72, 187, 120, 0.15);
    color: #48BB78;
}

.activity-icon.lost {
    background: rgba(252, 129, 129, 0.15);
    color: #FC8181;
}

.activity-icon.pending {
    background: rgba(237, 137, 54, 0.15);
    color: #ED8936;
}

.activity-details {
    flex: 1;
}

.activity-title {
    font-size: 13px;
    color: #e8edf5;
    display: block;
}

.activity-date {
    font-size: 11px;
    color: rgba(232, 237, 245, 0.3);
}

.activity-status {
    font-size: 12px;
    font-weight: 500;
}

.activity-status.status-won {
    color: #48BB78;
}

.activity-status.status-lost {
    color: #FC8181;
}

.activity-status.status-pending {
    color: #ED8936;
}

/* Favorites Grid */
.favorites-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 8px;
}

.favorite-item {
    padding: 8px 12px;
    border-radius: 6px;
    background: rgba(255, 255, 255, 0.02);
    display: flex;
    flex-direction: column;
}

.favorite-type {
    font-size: 10px;
    color: rgba(232, 237, 245, 0.3);
    text-transform: uppercase;
}

.favorite-name {
    font-size: 13px;
    color: #e8edf5;
}

/* Empty State */
.empty-message {
    color: rgba(232, 237, 245, 0.3);
    font-size: 14px;
    margin: 0;
}

.empty-state {
    padding: 48px;
    text-align: center;
}

.empty-state h3 {
    color: rgba(232, 237, 245, 0.4);
    font-size: 18px;
    margin: 12px 0 4px;
}

.empty-state p {
    color: rgba(232, 237, 245, 0.2);
    font-size: 14px;
    margin: 0 0 16px;
}

/* Bets Table */
.bets-section {
    padding: 20px;
    border-radius: 10px;
    background: rgba(10, 14, 26, 0.6);
    backdrop-filter: blur(10px);
    border: 1px solid rgba(200, 240, 100, 0.06);
}

.section-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 16px;
}

.section-header h3 {
    font-size: 16px;
    font-weight: 600;
    color: #e8edf5;
    margin: 0;
    display: flex;
    align-items: center;
    gap: 8px;
}

.bet-filters {
    display: flex;
    gap: 4px;
}

.bet-filters .filter-btn {
    padding: 4px 12px;
    border-radius: 4px;
    border: none;
    background: transparent;
    color: rgba(232, 237, 245, 0.4);
    font-size: 12px;
    cursor: pointer;
    transition: all 0.3s ease;
}

.bet-filters .filter-btn:hover {
    color: #e8edf5;
}

.bet-filters .filter-btn.active {
    color: #c8f064;
    background: rgba(200, 240, 100, 0.1);
}

.bets-table-wrapper {
    overflow-x: auto;
}

.bets-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 14px;
}

.bets-table thead th {
    text-align: left;
    padding: 8px 12px;
    color: rgba(232, 237, 245, 0.3);
    font-weight: 500;
    font-size: 11px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.05);
}

.bets-table tbody td {
    padding: 8px 12px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.03);
    color: rgba(232, 237, 245, 0.7);
}

.status-badge {
    font-size: 11px;
    padding: 2px 10px;
    border-radius: 10px;
    font-weight: 500;
}

.status-badge.status-won {
    color: #48BB78;
    background: rgba(72, 187, 120, 0.1);
}

.status-badge.status-lost {
    color: #FC8181;
    background: rgba(252, 129, 129, 0.1);
}

.status-badge.status-pending {
    color: #ED8936;
    background: rgba(237, 137, 54, 0.1);
}

/* Favorites Section */
.favorites-section {
    padding: 20px;
    border-radius: 10px;
    background: rgba(10, 14, 26, 0.6);
    backdrop-filter: blur(10px);
    border: 1px solid rgba(200, 240, 100, 0.06);
}

.favorites-count {
    font-size: 13px;
    color: rgba(232, 237, 245, 0.3);
}

.favorites-list {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
    gap: 12px;
}

.favorite-card {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 12px 16px;
    border-radius: 8px;
    background: rgba(255, 255, 255, 0.02);
    border: 1px solid rgba(255, 255, 255, 0.04);
}

.fav-type-badge {
    font-size: 10px;
    color: rgba(232, 237, 245, 0.3);
    text-transform: uppercase;
    background: rgba(255, 255, 255, 0.05);
    padding: 2px 8px;
    border-radius: 4px;
}

.fav-entity-name {
    font-size: 14px;
    color: #e8edf5;
}

.fav-remove-btn {
    background: transparent;
    border: none;
    color: rgba(232, 237, 245, 0.2);
    cursor: pointer;
    padding: 4px;
    transition: color 0.3s ease;
}

.fav-remove-btn:hover {
    color: #FC8181;
}

/* Notifications Section */
.notifications-section {
    padding: 20px;
    border-radius: 10px;
    background: rgba(10, 14, 26, 0.6);
    backdrop-filter: blur(10px);
    border: 1px solid rgba(200, 240, 100, 0.06);
}

.notifications-list {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.notification-item {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    padding: 12px 16px;
    border-radius: 8px;
    background: rgba(255, 255, 255, 0.02);
    border-left: 3px solid transparent;
}

.notification-item.unread {
    border-left-color: #c8f064;
    background: rgba(200, 240, 100, 0.03);
}

.notification-item.read {
    border-left-color: transparent;
    opacity: 0.6;
}

.notification-icon {
    font-size: 18px;
    color: rgba(232, 237, 245, 0.3);
}

.notification-content {
    flex: 1;
}

.notification-content h4 {
    font-size: 14px;
    font-weight: 500;
    color: #e8edf5;
    margin: 0 0 2px;
}

.notification-content p {
    font-size: 13px;
    color: rgba(232, 237, 245, 0.5);
    margin: 0 0 4px;
}

.notification-time {
    font-size: 11px;
    color: rgba(232, 237, 245, 0.2);
}

.notification-read-btn {
    background: transparent;
    border: none;
    color: rgba(232, 237, 245, 0.2);
    cursor: pointer;
    padding: 4px;
    transition: color 0.3s ease;
}

.notification-read-btn:hover {
    color: #48BB78;
}

/* Settings Section */
.settings-section {
    padding: 24px;
    border-radius: 10px;
    background: rgba(10, 14, 26, 0.6);
    backdrop-filter: blur(10px);
    border: 1px solid rgba(200, 240, 100, 0.06);
}

.settings-section h3 {
    font-size: 18px;
    font-weight: 600;
    color: #e8edf5;
    margin: 0 0 20px;
    display: flex;
    align-items: center;
    gap: 8px;
}

.settings-form {
    display: flex;
    flex-direction: column;
    gap: 16px;
    max-width: 500px;
}

.form-group {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.form-label {
    font-size: 13px;
    font-weight: 500;
    color: rgba(232, 237, 245, 0.6);
}

.form-input {
    padding: 10px 14px;
    border-radius: 8px;
    border: 1px solid rgba(255, 255, 255, 0.06);
    background: rgba(255, 255, 255, 0.04);
    color: #e8edf5;
    font-size: 14px;
    font-family: 'Inter', sans-serif;
    transition: all 0.3s ease;
    width: 100%;
}

.form-input:focus {
    outline: none;
    border-color: rgba(200, 240, 100, 0.3);
    box-shadow: 0 0 0 4px rgba(200, 240, 100, 0.05);
}

.preferences-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 12px;
}

.toggle-label {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 8px 12px;
    border-radius: 6px;
    background: rgba(255, 255, 255, 0.02);
    cursor: pointer;
    font-size: 13px;
    color: rgba(232, 237, 245, 0.6);
}

.toggle-label input {
    display: none;
}

.toggle-switch {
    width: 40px;
    height: 22px;
    border-radius: 11px;
    background: rgba(255, 255, 255, 0.1);
    position: relative;
    transition: background 0.3s ease;
    flex-shrink: 0;
}

.toggle-switch::after {
    content: '';
    width: 18px;
    height: 18px;
    border-radius: 50%;
    background: rgba(232, 237, 245, 0.3);
    position: absolute;
    top: 2px;
    left: 2px;
    transition: all 0.3s ease;
}

.toggle-label input:checked + .toggle-switch {
    background: rgba(200, 240, 100, 0.3);
}

.toggle-label input:checked + .toggle-switch::after {
    left: 20px;
    background: #c8f064;
}

.settings-divider {
    border: none;
    border-top: 1px solid rgba(255, 255, 255, 0.05);
    margin: 20px 0;
}

.settings-danger h4 {
    color: #FC8181;
    font-size: 14px;
    margin: 0 0 4px;
}

.settings-danger p {
    font-size: 13px;
    color: rgba(232, 237, 245, 0.3);
    margin: 0 0 12px;
}

.btn-danger {
    background: rgba(252, 129, 129, 0.1);
    color: #FC8181;
    border: 1px solid rgba(252, 129, 129, 0.2);
    padding: 8px 16px;
    border-radius: 6px;
    cursor: pointer;
    transition: all 0.3s ease;
}

.btn-danger:hover {
    background: rgba(252, 129, 129, 0.2);
}

/* Responsive */
@media (max-width: 1024px) {
    .overview-grid {
        grid-template-columns: 1fr;
    }
    
    .stats-row {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 768px) {
    .stats-row {
        grid-template-columns: 1fr 1fr;
    }
    
    .tab-nav {
        flex-wrap: nowrap;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }
    
    .tab-link {
        padding: 8px 16px;
        font-size: 13px;
    }
    
    .quick-stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .favorites-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .preferences-grid {
        grid-template-columns: 1fr;
    }
    
    .favorites-list {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 480px) {
    .stats-row {
        grid-template-columns: 1fr;
    }
    
    .user-info-card {
        flex-direction: column;
        align-items: center;
        text-align: center;
    }
    
    .bets-table {
        font-size: 12px;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Mark notification as read
    document.querySelectorAll('.notification-read-btn').forEach(function(btn) {
        btn.addEventListener('click', function() {
            const id = this.dataset.id;
            fetch('/api/mark-notification-read.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ id: id })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const item = this.closest('.notification-item');
                    item.classList.remove('unread');
                    item.classList.add('read');
                    this.remove();
                    
                    // Update badge count
                    const badge = document.querySelector('.notification-badge');
                    if (badge) {
                        const count = parseInt(badge.textContent) - 1;
                        if (count > 0) {
                            badge.textContent = count;
                        } else {
                            badge.remove();
                        }
                    }
                }
            })
            .catch(() => {});
        });
    });
    
    // Mark all notifications as read
    const markAllBtn = document.getElementById('markAllRead');
    if (markAllBtn) {
        markAllBtn.addEventListener('click', function() {
            fetch('/api/mark-all-notifications-read.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    document.querySelectorAll('.notification-item.unread').forEach(function(item) {
                        item.classList.remove('unread');
                        item.classList.add('read');
                        const btn = item.querySelector('.notification-read-btn');
                        if (btn) btn.remove();
                    });
                    const badge = document.querySelector('.notification-badge');
                    if (badge) badge.remove();
                }
            })
            .catch(() => {});
        });
    }
    
    // Delete account confirmation
    const deleteBtn = document.getElementById('deleteAccount');
    if (deleteBtn) {
        deleteBtn.addEventListener('click', function() {
            if (confirm('Are you sure you want to delete your account? This action cannot be undone.')) {
                if (confirm('All your data will be permanently deleted. Are you absolutely sure?')) {
                    fetch('/api/delete-account.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        }
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            window.location.href = '/logout.php';
                        }
                    })
                    .catch(() => {});
                }
            }
        });
    }
    
    // Bet filters
    document.querySelectorAll('.bet-filters .filter-btn').forEach(function(btn) {
        btn.addEventListener('click', function() {
            // Update active state
            document.querySelectorAll('.bet-filters .filter-btn').forEach(function(b) {
                b.classList.remove('active');
            });
            this.classList.add('active');
            
            // Filter table rows
            const filter = this.dataset.filter;
            const rows = document.querySelectorAll('.bets-table tbody tr');
            rows.forEach(function(row) {
                if (filter === 'all') {
                    row.style.display = '';
                } else {
                    const status = row.querySelector('.status-badge')?.textContent?.toLowerCase() || '';
                    if (status === filter) {
                        row.style.display = '';
                    } else {
                        row.style.display = 'none';
                    }
                }
            });
        });
    });
});
</script>

<?php
// Include footer
require_once __DIR__ . '/../includes/footer.php';
?>