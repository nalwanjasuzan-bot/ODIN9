<?php
/**
 * ODIN9 - Multi-Sport Analytics Platform
 * Navigation Bar Component
 * Version: 1.0.0
 * 
 * This file contains the secondary navigation components including
 * sport tabs, quick filters, and sub-navigation elements.
 * This is designed to be included after the header.
 */

// ============================================================
// 1. SPORT TABS NAVIGATION
// ============================================================
?>

<!-- ============================================================
SPORT TABS - Quick sport switching
============================================================ -->
<div class="sport-tabs-wrapper glass-panel-subtle">
    <div class="container">
        <nav class="sport-tabs" role="tablist" aria-label="Sports navigation">
            <button class="sport-tab <?php echo (!isset($_GET['sport']) || $_GET['sport'] === 'all') ? 'active' : ''; ?>" 
                    data-sport="all" 
                    role="tab" 
                    aria-selected="<?php echo (!isset($_GET['sport']) || $_GET['sport'] === 'all') ? 'true' : 'false'; ?>">
                <i class="fas fa-th-large"></i>
                <span>All Sports</span>
            </button>
            
            <?php foreach (getActiveSports() as $key => $sport): ?>
                <button class="sport-tab <?php echo (isset($_GET['sport']) && $_GET['sport'] === $key) ? 'active' : ''; ?>" 
                        data-sport="<?php echo $key; ?>" 
                        role="tab" 
                        aria-selected="<?php echo (isset($_GET['sport']) && $_GET['sport'] === $key) ? 'true' : 'false'; ?>">
                    <img src="<?php echo getSportIcon($key); ?>" alt="<?php echo $sport['display_name']; ?>" width="20" height="20" loading="lazy">
                    <span><?php echo $sport['display_name']; ?></span>
                    <span class="sport-badge <?php echo getSportStatusClass($key); ?>">Live</span>
                </button>
            <?php endforeach; ?>
        </nav>
    </div>
</div>

<!-- ============================================================
2. FILTER BAR - Quick filters for current view
============================================================ -->
<div class="filter-bar glass-panel-subtle">
    <div class="container filter-container">
        <div class="filter-group">
            <!-- Date Filter -->
            <div class="filter-item">
                <label for="dateFilter" class="filter-label">
                    <i class="fas fa-calendar-day"></i>
                </label>
                <select id="dateFilter" class="filter-select">
                    <option value="today">Today</option>
                    <option value="tomorrow">Tomorrow</option>
                    <option value="week">This Week</option>
                    <option value="weekend">This Weekend</option>
                    <option value="custom">Custom</option>
                </select>
            </div>
            
            <!-- Status Filter -->
            <div class="filter-item">
                <label for="statusFilter" class="filter-label">
                    <i class="fas fa-circle"></i>
                </label>
                <select id="statusFilter" class="filter-select">
                    <option value="all">All Status</option>
                    <option value="scheduled">Scheduled</option>
                    <option value="live">Live Now</option>
                    <option value="completed">Completed</option>
                </select>
            </div>
            
            <!-- League Filter -->
            <div class="filter-item">
                <label for="leagueFilter" class="filter-label">
                    <i class="fas fa-trophy"></i>
                </label>
                <select id="leagueFilter" class="filter-select">
                    <option value="all">All Leagues</option>
                    <!-- Leagues will be populated dynamically based on sport selection -->
                </select>
            </div>
        </div>
        
        <div class="filter-actions">
            <!-- View Toggle -->
            <div class="view-toggle" role="group" aria-label="View toggle">
                <button class="view-btn active" data-view="grid" aria-pressed="true">
                    <i class="fas fa-grid-2"></i>
                </button>
                <button class="view-btn" data-view="list" aria-pressed="false">
                    <i class="fas fa-list"></i>
                </button>
                <button class="view-btn" data-view="compact" aria-pressed="false">
                    <i class="fas fa-table-cells"></i>
                </button>
            </div>
            
            <!-- Refresh Button -->
            <button id="refreshData" class="btn btn-ghost btn-sm" aria-label="Refresh data">
                <i class="fas fa-rotate-right"></i>
                <span class="refresh-text">Refresh</span>
                <span class="refresh-time" id="lastRefreshTime"></span>
            </button>
        </div>
    </div>
</div>

<!-- ============================================================
3. SUB-NAVIGATION (Contextual)
============================================================ -->
<?php if (isset($subNavItems) && is_array($subNavItems) && !empty($subNavItems)): ?>
    <div class="sub-nav-wrapper glass-panel-subtle">
        <div class="container">
            <nav class="sub-nav" aria-label="Sub-navigation">
                <ul class="sub-nav-list">
                    <?php foreach ($subNavItems as $item): ?>
                        <li class="sub-nav-item">
                            <a href="<?php echo htmlspecialchars($item['url']); ?>" 
                               class="sub-nav-link <?php echo (isset($item['active']) && $item['active']) ? 'active' : ''; ?>"
                               <?php echo (isset($item['target']) && $item['target']) ? 'target="' . $item['target'] . '"' : ''; ?>>
                                <?php if (isset($item['icon'])): ?>
                                    <i class="fas fa-<?php echo $item['icon']; ?>"></i>
                                <?php endif; ?>
                                <span><?php echo htmlspecialchars($item['label']); ?></span>
                                <?php if (isset($item['badge'])): ?>
                                    <span class="sub-nav-badge"><?php echo $item['badge']; ?></span>
                                <?php endif; ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </nav>
        </div>
    </div>
<?php endif; ?>

<!-- ============================================================
4. QUICK STATS BAR
============================================================ -->
<div class="quick-stats glass-panel-subtle">
    <div class="container">
        <div class="stats-grid">
            <div class="stat-item">
                <span class="stat-label">
                    <i class="fas fa-bolt" style="color: #FFD700;"></i>
                    Live Games
                </span>
                <span class="stat-value" id="liveGamesCount">0</span>
            </div>
            <div class="stat-divider"></div>
            <div class="stat-item">
                <span class="stat-label">
                    <i class="fas fa-brain" style="color: #c8f064;"></i>
                    Today's Picks
                </span>
                <span class="stat-value" id="todayPicksCount">0</span>
            </div>
            <div class="stat-divider"></div>
            <div class="stat-item">
                <span class="stat-label">
                    <i class="fas fa-chart-line" style="color: #4FD1C5;"></i>
                    Value Bets
                </span>
                <span class="stat-value" id="valueBetsCount">0</span>
            </div>
            <div class="stat-divider"></div>
            <div class="stat-item">
                <span class="stat-label">
                    <i class="fas fa-percent" style="color: #9F7AEA;"></i>
                    AI Accuracy
                </span>
                <span class="stat-value" id="aiAccuracy">0%</span>
            </div>
        </div>
    </div>
</div>

<!-- ============================================================
5. JAVASCRIPT FOR NAVBAR FUNCTIONALITY
============================================================ -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    'use strict';
    
    // ============================================================
    // SPORT TABS
    // ============================================================
    const sportTabs = document.querySelectorAll('.sport-tab');
    const currentSport = new URLSearchParams(window.location.search).get('sport') || 'all';
    
    sportTabs.forEach(tab => {
        tab.addEventListener('click', function(e) {
            const sport = this.dataset.sport;
            const currentUrl = new URL(window.location.href);
            const params = new URLSearchParams(currentUrl.search);
            
            // Update sport parameter
            if (sport === 'all') {
                params.delete('sport');
            } else {
                params.set('sport', sport);
            }
            
            // Keep other parameters
            params.delete('page'); // Reset page on sport change
            
            // Build new URL
            const newUrl = currentUrl.pathname + '?' + params.toString();
            
            // Navigate
            window.location.href = newUrl;
        });
        
        // Keyboard support
        tab.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                this.click();
            }
        });
    });
    
    // ============================================================
    // FILTERS
    // ============================================================
    const dateFilter = document.getElementById('dateFilter');
    const statusFilter = document.getElementById('statusFilter');
    const leagueFilter = document.getElementById('leagueFilter');
    
    if (dateFilter) {
        dateFilter.addEventListener('change', function() {
            applyFilters();
        });
    }
    
    if (statusFilter) {
        statusFilter.addEventListener('change', function() {
            applyFilters();
        });
    }
    
    if (leagueFilter) {
        leagueFilter.addEventListener('change', function() {
            applyFilters();
        });
    }
    
    function applyFilters() {
        const params = new URLSearchParams(window.location.search);
        
        if (dateFilter && dateFilter.value !== 'today') {
            params.set('date', dateFilter.value);
        } else {
            params.delete('date');
        }
        
        if (statusFilter && statusFilter.value !== 'all') {
            params.set('status', statusFilter.value);
        } else {
            params.delete('status');
        }
        
        if (leagueFilter && leagueFilter.value !== 'all') {
            params.set('league', leagueFilter.value);
        } else {
            params.delete('league');
        }
        
        params.delete('page');
        
        const newUrl = window.location.pathname + '?' + params.toString();
        window.location.href = newUrl;
    }
    
    // ============================================================
    // VIEW TOGGLE
    // ============================================================
    const viewBtns = document.querySelectorAll('.view-btn');
    const currentView = localStorage.getItem('odin9_view') || 'grid';
    
    viewBtns.forEach(btn => {
        const view = btn.dataset.view;
        if (view === currentView) {
            btn.classList.add('active');
            btn.setAttribute('aria-pressed', 'true');
        } else {
            btn.classList.remove('active');
            btn.setAttribute('aria-pressed', 'false');
        }
        
        btn.addEventListener('click', function() {
            const view = this.dataset.view;
            
            // Update active state
            viewBtns.forEach(b => {
                b.classList.remove('active');
                b.setAttribute('aria-pressed', 'false');
            });
            this.classList.add('active');
            this.setAttribute('aria-pressed', 'true');
            
            // Save preference
            localStorage.setItem('odin9_view', view);
            
            // Apply view to content
            const content = document.querySelector('.content-grid');
            if (content) {
                content.dataset.view = view;
            }
            
            // Dispatch custom event
            document.dispatchEvent(new CustomEvent('viewChange', { detail: { view: view } }));
        });
    });
    
    // ============================================================
    // REFRESH
    // ============================================================
    const refreshBtn = document.getElementById('refreshData');
    if (refreshBtn) {
        refreshBtn.addEventListener('click', function(e) {
            e.preventDefault();
            
            const icon = this.querySelector('i');
            const text = this.querySelector('.refresh-text');
            
            // Show loading state
            icon.classList.add('fa-spin');
            text.textContent = 'Updating...';
            this.disabled = true;
            
            // Simulate refresh (replace with actual data fetch)
            setTimeout(() => {
                icon.classList.remove('fa-spin');
                text.textContent = 'Refreshed';
                this.disabled = false;
                
                // Update timestamp
                const timeEl = document.getElementById('lastRefreshTime');
                if (timeEl) {
                    const now = new Date();
                    timeEl.textContent = now.toLocaleTimeString();
                }
                
                // Reset text after delay
                setTimeout(() => {
                    text.textContent = 'Refresh';
                }, 2000);
            }, 1500);
        });
    }
    
    // ============================================================
    // UPDATE STATS (AJAX)
    // ============================================================
    function updateQuickStats() {
        // Fetch live game count
        fetch('/api/live-scores.php?count=1')
            .then(response => response.json())
            .then(data => {
                const liveEl = document.getElementById('liveGamesCount');
                if (liveEl && data.live_count !== undefined) {
                    animateNumber(liveEl, parseInt(liveEl.textContent) || 0, data.live_count);
                }
            })
            .catch(() => {});
        
        // Fetch today's picks count
        fetch('/api/get-prediction.php?today=1&count=1')
            .then(response => response.json())
            .then(data => {
                const picksEl = document.getElementById('todayPicksCount');
                if (picksEl && data.total !== undefined) {
                    animateNumber(picksEl, parseInt(picksEl.textContent) || 0, data.total);
                }
            })
            .catch(() => {});
    }
    
    function animateNumber(element, start, end) {
        if (start === end) return;
        
        const duration = 600;
        const startTime = performance.now();
        
        function update(currentTime) {
            const elapsed = currentTime - startTime;
            const progress = Math.min(elapsed / duration, 1);
            const current = Math.round(start + (end - start) * easeOutQuart(progress));
            
            element.textContent = current;
            
            if (progress < 1) {
                requestAnimationFrame(update);
            } else {
                element.textContent = end;
            }
        }
        
        function easeOutQuart(t) {
            return 1 - Math.pow(1 - t, 4);
        }
        
        requestAnimationFrame(update);
    }
    
    // Initial stats update
    updateQuickStats();
    
    // Update stats every 30 seconds
    setInterval(updateQuickStats, 30000);
    
    // ============================================================
    // SPORT TAB ACTIVE STATE INDICATOR
    // ============================================================
    function updateSportTabBadges() {
        // This would fetch live counts for each sport
        // and update the badges accordingly
        const tabs = document.querySelectorAll('.sport-tab');
        tabs.forEach(tab => {
            const sport = tab.dataset.sport;
            if (sport !== 'all') {
                // Fetch live games count for this sport
                fetch(`/api/live-scores.php?sport=${sport}&count=1`)
                    .then(response => response.json())
                    .then(data => {
                        const badge = tab.querySelector('.sport-badge');
                        if (badge) {
                            if (data.live_count && data.live_count > 0) {
                                badge.textContent = '● Live';
                                badge.classList.add('live');
                            } else {
                                badge.textContent = '';
                                badge.classList.remove('live');
                            }
                        }
                    })
                    .catch(() => {});
            }
        });
    }
    
    // Update sport badges
    updateSportTabBadges();
    setInterval(updateSportTabBadges, 60000);
});

// ============================================================
// HELPER FUNCTIONS
// ============================================================

/**
 * Get sport status class for badge
 */
function getSportStatusClass($sportKey) {
    // This would check if there are live games for this sport
    // For now, return empty string
    return '';
}

// ============================================================
// EXPOSE FUNCTIONS TO GLOBAL SCOPE
// ============================================================
window.odin9 = window.odin9 || {};
window.odin9.navbar = {
    refreshStats: function() {
        // Manual refresh trigger
    },
    switchSport: function(sport) {
        // Programmatic sport switch
        const tabs = document.querySelectorAll('.sport-tab');
        tabs.forEach(tab => {
            if (tab.dataset.sport === sport) {
                tab.click();
            }
        });
    }
};
</script>

<!-- ============================================================
STYLES FOR NAVBAR COMPONENTS
============================================================ -->
<style>
/* Sport Tabs */
.sport-tabs-wrapper {
    padding: 8px 0;
    border-bottom: 1px solid rgba(200, 240, 100, 0.08);
    background: rgba(10, 14, 26, 0.6);
    backdrop-filter: blur(10px);
}

.sport-tabs {
    display: flex;
    gap: 4px;
    overflow-x: auto;
    padding: 4px 0;
    scrollbar-width: none;
    -ms-overflow-style: none;
}

.sport-tabs::-webkit-scrollbar {
    display: none;
}

.sport-tab {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 8px 16px;
    border: none;
    border-radius: 10px;
    background: transparent;
    color: rgba(232, 237, 245, 0.6);
    font-family: 'Inter', sans-serif;
    font-size: 14px;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    white-space: nowrap;
    position: relative;
}

.sport-tab:hover {
    background: rgba(200, 240, 100, 0.08);
    color: #e8edf5;
}

.sport-tab.active {
    background: rgba(200, 240, 100, 0.12);
    color: #c8f064;
    box-shadow: 0 0 20px rgba(200, 240, 100, 0.05);
}

.sport-tab img {
    width: 20px;
    height: 20px;
    object-fit: contain;
}

.sport-tab .sport-badge {
    font-size: 10px;
    font-weight: 600;
    padding: 2px 8px;
    border-radius: 12px;
    background: rgba(72, 187, 120, 0.2);
    color: #48BB78;
    opacity: 0;
    transition: opacity 0.3s ease;
}

.sport-tab .sport-badge.live {
    opacity: 1;
    animation: pulse-dot 2s infinite;
}

@keyframes pulse-dot {
    0%, 100% { opacity: 1; }
    50% { opacity: 0.5; }
}

/* Filter Bar */
.filter-bar {
    padding: 12px 0;
    border-bottom: 1px solid rgba(200, 240, 100, 0.05);
}

.filter-container {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
}

.filter-group {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
}

.filter-item {
    display: flex;
    align-items: center;
    gap: 6px;
}

.filter-label {
    color: rgba(232, 237, 245, 0.5);
    font-size: 14px;
}

.filter-select {
    background: rgba(255, 255, 255, 0.05);
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 8px;
    padding: 6px 12px;
    color: #e8edf5;
    font-size: 13px;
    font-family: 'Inter', sans-serif;
    cursor: pointer;
    transition: all 0.3s ease;
    appearance: none;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='10' height='6'%3E%3Cpath d='M0 0l5 6 5-6z' fill='%23c8f064'/%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: right 10px center;
    padding-right: 30px;
}

.filter-select:hover {
    border-color: rgba(200, 240, 100, 0.3);
}

.filter-select:focus {
    outline: none;
    border-color: #c8f064;
    box-shadow: 0 0 0 3px rgba(200, 240, 100, 0.1);
}

.filter-select option {
    background: #1a1f33;
}

.filter-actions {
    display: flex;
    align-items: center;
    gap: 12px;
}

.view-toggle {
    display: flex;
    background: rgba(255, 255, 255, 0.05);
    border-radius: 8px;
    padding: 3px;
    border: 1px solid rgba(255, 255, 255, 0.05);
}

.view-btn {
    background: transparent;
    border: none;
    padding: 6px 10px;
    border-radius: 6px;
    color: rgba(232, 237, 245, 0.4);
    font-size: 14px;
    cursor: pointer;
    transition: all 0.3s ease;
}

.view-btn:hover {
    color: rgba(232, 237, 245, 0.8);
}

.view-btn.active {
    background: rgba(200, 240, 100, 0.15);
    color: #c8f064;
}

.refresh-time {
    font-size: 11px;
    color: rgba(232, 237, 245, 0.3);
    margin-left: 6px;
}

/* Quick Stats */
.quick-stats {
    padding: 12px 0;
    border-bottom: 1px solid rgba(200, 240, 100, 0.05);
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
    gap: 8px;
    align-items: center;
}

.stat-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 4px 12px;
}

.stat-label {
    font-size: 12px;
    font-weight: 500;
    color: rgba(232, 237, 245, 0.5);
    display: flex;
    align-items: center;
    gap: 6px;
}

.stat-label i {
    font-size: 13px;
}

.stat-value {
    font-size: 16px;
    font-weight: 700;
    color: #e8edf5;
    font-feature-settings: "tnum";
}

.stat-divider {
    width: 1px;
    height: 24px;
    background: rgba(255, 255, 255, 0.06);
}

/* Mobile Responsive */
@media (max-width: 768px) {
    .sport-tab span:not(.sport-badge) {
        display: none;
    }
    
    .sport-tab {
        padding: 8px 12px;
    }
    
    .filter-container {
        flex-direction: column;
        align-items: stretch;
    }
    
    .filter-group {
        flex-wrap: wrap;
    }
    
    .filter-actions {
        justify-content: space-between;
    }
    
    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
        gap: 4px;
    }
    
    .stat-divider {
        display: none;
    }
    
    .stat-item {
        padding: 4px 8px;
    }
}

/* Dark mode support */
@media (prefers-color-scheme: dark) {
    .filter-select {
        background: rgba(255, 255, 255, 0.05);
        color: #e8edf5;
    }
}
</style>