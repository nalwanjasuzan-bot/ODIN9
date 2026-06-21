<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="ODIN9 - Multi-Sport Analytics Platform with AI-powered predictions">
    <meta name="robots" content="index, follow">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    
    <!-- CSRF Token for AJAX requests -->
    <meta name="csrf-token" content="<?php echo generateCsrfToken(); ?>">
    
    <title><?php echo isset($pageTitle) ? $pageTitle . ' - ' . APP_NAME : APP_NAME; ?></title>
    
    <!-- ============================================================
    FAVICON & APP ICONS
    ============================================================ -->
    <link rel="icon" type="image/png" sizes="32x32" href="<?php echo IMG_URL; ?>/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="<?php echo IMG_URL; ?>/favicon-16x16.png">
    <link rel="apple-touch-icon" href="<?php echo IMG_URL; ?>/apple-touch-icon.png">
    
    <!-- ============================================================
    PRELOAD CRITICAL RESOURCES
    ============================================================ -->
    <link rel="preload" href="<?php echo CSS_URL; ?>/style.css" as="style">
    <link rel="preload" href="<?php echo CSS_URL; ?>/sports.css" as="style">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    
    <!-- ============================================================
    GOOGLE FONTS - Inter & Space Grotesk
    ============================================================ -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- ============================================================
    FONT AWESOME 6 PRO (Free Icons)
    ============================================================ -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    
    <!-- ============================================================
    MAIN STYLESHEETS
    ============================================================ -->
    <link rel="stylesheet" href="<?php echo CSS_URL; ?>/style.css?v=<?php echo APP_VERSION; ?>">
    <link rel="stylesheet" href="<?php echo CSS_URL; ?>/sports.css?v=<?php echo APP_VERSION; ?>">
    
    <!-- ============================================================
    ADDITIONAL PAGE-SPECIFIC STYLES
    ============================================================ -->
    <?php if (isset($pageStyles) && is_array($pageStyles)): ?>
        <?php foreach ($pageStyles as $style): ?>
            <link rel="stylesheet" href="<?php echo CSS_URL; ?>/<?php echo $style; ?>.css?v=<?php echo APP_VERSION; ?>">
        <?php endforeach; ?>
    <?php endif; ?>
    
    <!-- ============================================================
    INLINE CRITICAL CSS (Above the fold)
    ============================================================ -->
    <style>
        /* Critical CSS to prevent layout shift */
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: #0a0e1a; color: #e8edf5; opacity: 0; animation: fadeIn 0.5s ease forwards; }
        @keyframes fadeIn { to { opacity: 1; } }
        
        /* Loading placeholder */
        .app-loading { display: flex; align-items: center; justify-content: center; min-height: 100vh; background: #0a0e1a; }
        .app-loading .loader { width: 48px; height: 48px; border: 3px solid rgba(200, 240, 100, 0.1); border-top-color: #c8f064; border-radius: 50%; animation: spin 0.8s linear infinite; }
        @keyframes spin { to { transform: rotate(360deg); } }
    </style>
</head>
<body>
    <!-- ============================================================
    APP LOADING SCREEN
    ============================================================ -->
    <div class="app-loading" id="appLoading">
        <div class="loader"></div>
    </div>
    
    <!-- ============================================================
    MAIN APP CONTAINER
    ============================================================ -->
    <div id="app" style="display: none;">
        
        <!-- ============================================================
        BACKGROUND EFFECTS - Animated Particles & Gradient
        ============================================================ -->
        <div class="app-background">
            <div class="gradient-orb gradient-orb-1"></div>
            <div class="gradient-orb gradient-orb-2"></div>
            <div class="gradient-orb gradient-orb-3"></div>
            <canvas id="particleCanvas"></canvas>
        </div>
        
        <!-- ============================================================
        TOP NAVIGATION BAR
        ============================================================ -->
        <header class="app-header glass-panel" role="banner">
            <div class="container header-container">
                
                <!-- Logo & Brand -->
                <div class="header-brand">
                    <a href="<?php echo BASE_URL; ?>/" class="brand-link">
                        <div class="brand-icon">
                            <svg width="32" height="32" viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <circle cx="16" cy="16" r="14" stroke="#c8f064" stroke-width="2"/>
                                <path d="M16 2 L16 30 M2 16 L30 16 M8 8 L24 24 M24 8 L8 24" stroke="#c8f064" stroke-width="1.5" opacity="0.4"/>
                                <circle cx="16" cy="16" r="6" fill="#c8f064" opacity="0.2"/>
                                <circle cx="16" cy="16" r="3" fill="#c8f064"/>
                            </svg>
                        </div>
                        <span class="brand-text">ODIN<span>9</span></span>
                        <span class="brand-badge">BETA</span>
                    </a>
                </div>
                
                <!-- Desktop Navigation -->
                <nav class="header-nav" role="navigation" aria-label="Main navigation">
                    <ul class="nav-list">
                        <li class="nav-item">
                            <a href="<?php echo BASE_URL; ?>/" class="nav-link <?php echo isCurrentPage('index') ? 'active' : ''; ?>">
                                <i class="fas fa-chart-simple"></i>
                                <span>Dashboard</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="<?php echo BASE_URL; ?>/live-scores.php" class="nav-link <?php echo isCurrentPage('live-scores') ? 'active' : ''; ?>">
                                <i class="fas fa-bolt"></i>
                                <span>Live</span>
                                <span class="nav-badge live-dot">●</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="<?php echo BASE_URL; ?>/predictions.php" class="nav-link <?php echo isCurrentPage('predictions') ? 'active' : ''; ?>">
                                <i class="fas fa-brain"></i>
                                <span>AI Picks</span>
                            </a>
                        </li>
                        <li class="nav-item dropdown">
                            <button class="nav-link dropdown-toggle" data-dropdown="sports-dropdown" aria-haspopup="true" aria-expanded="false">
                                <i class="fas fa-trophy"></i>
                                <span>Sports</span>
                                <i class="fas fa-chevron-down dropdown-arrow"></i>
                            </button>
                            <div class="dropdown-menu" id="sports-dropdown" role="menu">
                                <?php foreach (getActiveSports() as $key => $sport): ?>
                                    <a href="<?php echo BASE_URL; ?>/sport.php?type=<?php echo $key; ?>" class="dropdown-item" role="menuitem">
                                        <img src="<?php echo getSportIcon($key); ?>" alt="<?php echo $sport['display_name']; ?>" width="20" height="20">
                                        <span><?php echo $sport['display_name']; ?></span>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </li>
                        <li class="nav-item">
                            <a href="<?php echo BASE_URL; ?>/standings.php" class="nav-link <?php echo isCurrentPage('standings') ? 'active' : ''; ?>">
                                <i class="fas fa-ranking-star"></i>
                                <span>Standings</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="<?php echo BASE_URL; ?>/betting-insights.php" class="nav-link <?php echo isCurrentPage('betting-insights') ? 'active' : ''; ?>">
                                <i class="fas fa-chart-line"></i>
                                <span>Insights</span>
                            </a>
                        </li>
                    </ul>
                </nav>
                
                <!-- User Actions -->
                <div class="header-actions">
                    <?php if (isLoggedIn()): ?>
                        <!-- User Profile Dropdown -->
                        <div class="user-dropdown dropdown">
                            <button class="user-avatar-btn dropdown-toggle" data-dropdown="user-dropdown" aria-haspopup="true" aria-expanded="false">
                                <div class="avatar-wrapper">
                                    <div class="avatar-initials">
                                        <?php echo getInitials($_SESSION['user_first_name'] . ' ' . $_SESSION['user_last_name']); ?>
                                    </div>
                                    <span class="status-dot online"></span>
                                </div>
                                <span class="user-name"><?php echo htmlspecialchars($_SESSION['username']); ?></span>
                            </button>
                            <div class="dropdown-menu user-menu" id="user-dropdown" role="menu">
                                <div class="user-menu-header">
                                    <div class="user-menu-name"><?php echo htmlspecialchars($_SESSION['user_first_name'] . ' ' . $_SESSION['user_last_name']); ?></div>
                                    <div class="user-menu-email"><?php echo htmlspecialchars($_SESSION['email']); ?></div>
                                </div>
                                <div class="user-menu-divider"></div>
                                <a href="<?php echo BASE_URL; ?>/user-dashboard.php" class="dropdown-item" role="menuitem">
                                    <i class="fas fa-user"></i> Dashboard
                                </a>
                                <a href="<?php echo BASE_URL; ?>/user-dashboard.php?tab=betting" class="dropdown-item" role="menuitem">
                                    <i class="fas fa-wallet"></i> My Bets
                                </a>
                                <a href="<?php echo BASE_URL; ?>/user-dashboard.php?tab=favorites" class="dropdown-item" role="menuitem">
                                    <i class="fas fa-heart"></i> Favorites
                                </a>
                                <?php if (isAdmin()): ?>
                                    <div class="user-menu-divider"></div>
                                    <a href="<?php echo BASE_URL; ?>/admin/" class="dropdown-item admin-link" role="menuitem">
                                        <i class="fas fa-gauge-high"></i> Admin Panel
                                    </a>
                                <?php endif; ?>
                                <div class="user-menu-divider"></div>
                                <a href="<?php echo BASE_URL; ?>/logout.php" class="dropdown-item logout-link" role="menuitem">
                                    <i class="fas fa-sign-out-alt"></i> Sign Out
                                </a>
                            </div>
                        </div>
                    <?php else: ?>
                        <!-- Login/Register buttons -->
                        <div class="auth-buttons">
                            <a href="<?php echo BASE_URL; ?>/login.php" class="btn btn-ghost btn-sm">
                                <i class="fas fa-sign-in-alt"></i> Login
                            </a>
                            <a href="<?php echo BASE_URL; ?>/register.php" class="btn btn-primary btn-sm">
                                <i class="fas fa-user-plus"></i> Sign Up
                            </a>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Mobile Menu Toggle -->
                    <button class="mobile-menu-toggle" id="mobileMenuToggle" aria-label="Toggle menu">
                        <span class="hamburger-line"></span>
                        <span class="hamburger-line"></span>
                        <span class="hamburger-line"></span>
                    </button>
                </div>
            </div>
        </header>
        
        <!-- ============================================================
        MOBILE SIDEBAR NAVIGATION
        ============================================================ -->
        <div class="mobile-sidebar" id="mobileSidebar" role="navigation" aria-hidden="true">
            <div class="mobile-sidebar-inner">
                <div class="mobile-sidebar-header">
                    <a href="<?php echo BASE_URL; ?>/" class="brand-link">
                        <span class="brand-text">ODIN<span>9</span></span>
                    </a>
                    <button class="close-sidebar" id="closeSidebar" aria-label="Close menu">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                
                <nav class="mobile-nav">
                    <ul class="mobile-nav-list">
                        <li class="mobile-nav-item">
                            <a href="<?php echo BASE_URL; ?>/" class="mobile-nav-link <?php echo isCurrentPage('index') ? 'active' : ''; ?>">
                                <i class="fas fa-chart-simple"></i> Dashboard
                            </a>
                        </li>
                        <li class="mobile-nav-item">
                            <a href="<?php echo BASE_URL; ?>/live-scores.php" class="mobile-nav-link <?php echo isCurrentPage('live-scores') ? 'active' : ''; ?>">
                                <i class="fas fa-bolt"></i> Live Scores
                            </a>
                        </li>
                        <li class="mobile-nav-item">
                            <a href="<?php echo BASE_URL; ?>/predictions.php" class="mobile-nav-link <?php echo isCurrentPage('predictions') ? 'active' : ''; ?>">
                                <i class="fas fa-brain"></i> AI Predictions
                            </a>
                        </li>
                        <li class="mobile-nav-item">
                            <a href="<?php echo BASE_URL; ?>/standings.php" class="mobile-nav-link <?php echo isCurrentPage('standings') ? 'active' : ''; ?>">
                                <i class="fas fa-ranking-star"></i> Standings
                            </a>
                        </li>
                        <li class="mobile-nav-item">
                            <a href="<?php echo BASE_URL; ?>/betting-insights.php" class="mobile-nav-link <?php echo isCurrentPage('betting-insights') ? 'active' : ''; ?>">
                                <i class="fas fa-chart-line"></i> Betting Insights
                            </a>
                        </li>
                        <li class="mobile-nav-item">
                            <a href="<?php echo BASE_URL; ?>/statistics.php" class="mobile-nav-link <?php echo isCurrentPage('statistics') ? 'active' : ''; ?>">
                                <i class="fas fa-table"></i> Statistics
                            </a>
                        </li>
                        <li class="mobile-nav-item">
                            <a href="<?php echo BASE_URL; ?>/players.php" class="mobile-nav-link <?php echo isCurrentPage('players') ? 'active' : ''; ?>">
                                <i class="fas fa-user-group"></i> Players
                            </a>
                        </li>
                    </ul>
                </nav>
                
                <?php if (isLoggedIn()): ?>
                    <div class="mobile-user-section">
                        <div class="mobile-user-info">
                            <div class="avatar-wrapper small">
                                <div class="avatar-initials">
                                    <?php echo getInitials($_SESSION['user_first_name'] . ' ' . $_SESSION['user_last_name']); ?>
                                </div>
                            </div>
                            <div>
                                <div class="mobile-user-name"><?php echo htmlspecialchars($_SESSION['username']); ?></div>
                                <div class="mobile-user-email"><?php echo htmlspecialchars($_SESSION['email']); ?></div>
                            </div>
                        </div>
                        <a href="<?php echo BASE_URL; ?>/logout.php" class="btn btn-outline btn-sm" style="width:100%;">
                            <i class="fas fa-sign-out-alt"></i> Sign Out
                        </a>
                    </div>
                <?php else: ?>
                    <div class="mobile-auth-section">
                        <a href="<?php echo BASE_URL; ?>/login.php" class="btn btn-ghost btn-block">Login</a>
                        <a href="<?php echo BASE_URL; ?>/register.php" class="btn btn-primary btn-block">Sign Up Free</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Mobile Sidebar Overlay -->
        <div class="mobile-overlay" id="mobileOverlay"></div>

        <!-- ============================================================
        MAIN CONTENT WRAPPER
        ============================================================ -->
        <main class="app-main" role="main">
            
            <!-- ============================================================
            BREADCRUMBS (Optional)
            ============================================================ -->
            <?php if (isset($breadcrumbs) && is_array($breadcrumbs) && !empty($breadcrumbs)): ?>
                <div class="breadcrumb-wrapper glass-panel-subtle">
                    <div class="container">
                        <nav aria-label="Breadcrumb">
                            <ol class="breadcrumb">
                                <li class="breadcrumb-item">
                                    <a href="<?php echo BASE_URL; ?>/"><i class="fas fa-home"></i></a>
                                </li>
                                <?php foreach ($breadcrumbs as $key => $crumb): ?>
                                    <?php if ($key < count($breadcrumbs) - 1): ?>
                                        <li class="breadcrumb-item">
                                            <a href="<?php echo isset($crumb['url']) ? $crumb['url'] : '#'; ?>">
                                                <?php echo htmlspecialchars($crumb['label']); ?>
                                            </a>
                                        </li>
                                    <?php else: ?>
                                        <li class="breadcrumb-item active" aria-current="page">
                                            <?php echo htmlspecialchars($crumb['label']); ?>
                                        </li>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </ol>
                        </nav>
                    </div>
                </div>
            <?php endif; ?>
            
            <!-- ============================================================
            FLASH MESSAGES
            ============================================================ -->
            <?php 
            $flashMessage = getFlashMessage();
            if ($flashMessage): 
            ?>
                <div class="flash-messages container">
                    <div class="alert alert-<?php echo $flashMessage['type']; ?> flash-alert" role="alert">
                        <i class="fas fa-<?php 
                            echo $flashMessage['type'] === 'success' ? 'check-circle' : 
                                 ($flashMessage['type'] === 'error' ? 'exclamation-circle' : 
                                 ($flashMessage['type'] === 'warning' ? 'exclamation-triangle' : 'info-circle')); 
                        ?>"></i>
                        <span><?php echo htmlspecialchars($flashMessage['message']); ?></span>
                        <button class="alert-close" aria-label="Close alert">&times;</button>
                    </div>
                </div>
            <?php endif; ?>
            
            <!-- ============================================================
            PAGE CONTENT STARTS HERE
            ============================================================ -->