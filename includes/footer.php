<?php
/**
 * ODIN9 - Multi-Sport Analytics Platform
 * Footer Component
 * Version: 1.0.0
 * 
 * This file contains the global footer for the application.
 */

// ============================================================
// CLOSE MAIN CONTENT AND RENDER FOOTER
// ============================================================
?>

        </main>
        <!-- ============================================================
        END MAIN CONTENT
        ============================================================ -->

        <!-- ============================================================
        FOOTER
        ============================================================ -->
        <footer class="app-footer glass-panel" role="contentinfo">
            <div class="container">
                <div class="footer-grid">
                    
                    <!-- Brand Column -->
                    <div class="footer-column footer-brand">
                        <div class="footer-logo">
                            <a href="<?php echo BASE_URL; ?>/" class="brand-link">
                                <span class="brand-text">ODIN<span>9</span></span>
                            </a>
                            <span class="footer-tagline">AI-Powered Sports Analytics</span>
                        </div>
                        <p class="footer-description">
                            Predictive analytics platform for sports betting and 
                            performance analysis. Real-time AI insights across 
                            NBA, NFL, MLB, NHL, Tennis, and Soccer.
                        </p>
                        <div class="footer-social">
                            <a href="#" class="social-link" aria-label="Twitter/X">
                                <i class="fab fa-x-twitter"></i>
                            </a>
                            <a href="#" class="social-link" aria-label="Discord">
                                <i class="fab fa-discord"></i>
                            </a>
                            <a href="#" class="social-link" aria-label="GitHub">
                                <i class="fab fa-github"></i>
                            </a>
                            <a href="#" class="social-link" aria-label="YouTube">
                                <i class="fab fa-youtube"></i>
                            </a>
                            <a href="#" class="social-link" aria-label="Reddit">
                                <i class="fab fa-reddit-alien"></i>
                            </a>
                        </div>
                    </div>

                    <!-- Quick Links -->
                    <div class="footer-column">
                        <h4 class="footer-heading">Platform</h4>
                        <ul class="footer-links">
                            <li><a href="<?php echo BASE_URL; ?>/">Dashboard</a></li>
                            <li><a href="<?php echo BASE_URL; ?>/live-scores.php">Live Scores</a></li>
                            <li><a href="<?php echo BASE_URL; ?>/predictions.php">AI Predictions</a></li>
                            <li><a href="<?php echo BASE_URL; ?>/standings.php">Standings</a></li>
                            <li><a href="<?php echo BASE_URL; ?>/betting-insights.php">Betting Insights</a></li>
                        </ul>
                    </div>

                    <!-- Sports -->
                    <div class="footer-column">
                        <h4 class="footer-heading">Sports</h4>
                        <ul class="footer-links">
                            <?php foreach (getActiveSports() as $key => $sport): ?>
                                <li>
                                    <a href="<?php echo BASE_URL; ?>/sport.php?type=<?php echo $key; ?>">
                                        <?php echo htmlspecialchars($sport['display_name']); ?>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>

                    <!-- Resources -->
                    <div class="footer-column">
                        <h4 class="footer-heading">Resources</h4>
                        <ul class="footer-links">
                            <li><a href="<?php echo BASE_URL; ?>/about.php">About Us</a></li>
                            <li><a href="<?php echo BASE_URL; ?>/blog.php">Blog</a></li>
                            <li><a href="<?php echo BASE_URL; ?>/faq.php">FAQ</a></li>
                            <li><a href="<?php echo BASE_URL; ?>/api-docs.php">API Docs</a></li>
                            <li><a href="<?php echo BASE_URL; ?>/contact.php">Contact</a></li>
                        </ul>
                    </div>

                    <!-- Legal & Support -->
                    <div class="footer-column">
                        <h4 class="footer-heading">Support</h4>
                        <ul class="footer-links">
                            <li><a href="<?php echo BASE_URL; ?>/privacy.php">Privacy Policy</a></li>
                            <li><a href="<?php echo BASE_URL; ?>/terms.php">Terms of Service</a></li>
                            <li><a href="<?php echo BASE_URL; ?>/cookies.php">Cookie Policy</a></li>
                            <li><a href="<?php echo BASE_URL; ?>/responsible-gambling.php">Responsible Gambling</a></li>
                            <li><a href="mailto:support@odin9.com">support@odin9.com</a></li>
                        </ul>
                    </div>
                </div>

                <!-- Footer Bottom -->
                <div class="footer-bottom">
                    <div class="footer-copyright">
                        <p>&copy; <?php echo date('Y'); ?> <?php echo APP_NAME; ?>. All rights reserved.</p>
                        <span class="footer-version">v<?php echo APP_VERSION; ?></span>
                    </div>
                    <div class="footer-legal">
                        <span class="disclaimer">
                            <i class="fas fa-triangle-exclamation" style="color: #ED8936; font-size: 12px;"></i>
                            For entertainment purposes only. Please gamble responsibly.
                        </span>
                        <div class="footer-badges">
                            <span class="badge-18">18+</span>
                            <span class="badge-ssl"><i class="fas fa-lock"></i> SSL Secure</span>
                            <span class="badge-ai"><i class="fas fa-brain"></i> AI-Powered</span>
                        </div>
                    </div>
                </div>
            </div>
        </footer>

        <!-- ============================================================
        SCROLL TO TOP BUTTON
        ============================================================ -->
        <button id="scrollToTop" class="scroll-top-btn" aria-label="Scroll to top">
            <i class="fas fa-arrow-up"></i>
        </button>

        <!-- ============================================================
        COOKIE CONSENT BANNER
        ============================================================ -->
        <div id="cookieConsent" class="cookie-consent glass-panel" style="display: none;">
            <div class="cookie-content">
                <div class="cookie-text">
                    <i class="fas fa-cookie-bite" style="color: #c8f064;"></i>
                    <span>We use cookies to enhance your experience. By continuing, you agree to our 
                    <a href="<?php echo BASE_URL; ?>/cookies.php">Cookie Policy</a>.</span>
                </div>
                <div class="cookie-actions">
                    <button id="cookieAccept" class="btn btn-primary btn-sm">Accept</button>
                    <button id="cookieSettings" class="btn btn-ghost btn-sm">Settings</button>
                </div>
            </div>
        </div>

        <!-- ============================================================
        JAVASCRIPT LOADING
        ============================================================ -->

        <!-- Core JS Libraries -->
        <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
        
        <!-- Application Scripts -->
        <script src="<?php echo JS_URL; ?>/sports-tabs.js?v=<?php echo APP_VERSION; ?>"></script>
        <script src="<?php echo JS_URL; ?>/live-updates.js?v=<?php echo APP_VERSION; ?>"></script>
        <script src="<?php echo JS_URL; ?>/charts.js?v=<?php echo APP_VERSION; ?>"></script>
        
        <?php if (isset($pageScripts) && is_array($pageScripts)): ?>
            <?php foreach ($pageScripts as $script): ?>
                <script src="<?php echo JS_URL; ?>/<?php echo $script; ?>.js?v=<?php echo APP_VERSION; ?>"></script>
            <?php endforeach; ?>
        <?php endif; ?>

        <!-- ============================================================
        FOOTER JAVASCRIPT - Enhanced functionality
        ============================================================ -->
        <script>
        (function() {
            'use strict';

            // ============================================================
            // SCROLL TO TOP
            // ============================================================
            const scrollBtn = document.getElementById('scrollToTop');
            
            if (scrollBtn) {
                window.addEventListener('scroll', function() {
                    if (window.scrollY > 500) {
                        scrollBtn.classList.add('visible');
                    } else {
                        scrollBtn.classList.remove('visible');
                    }
                });

                scrollBtn.addEventListener('click', function() {
                    window.scrollTo({
                        top: 0,
                        behavior: 'smooth'
                    });
                });
            }

            // ============================================================
            // COOKIE CONSENT
            // ============================================================
            const cookieConsent = document.getElementById('cookieConsent');
            
            if (cookieConsent) {
                // Check if consent is already given
                if (!localStorage.getItem('odin9_cookie_consent')) {
                    cookieConsent.style.display = 'block';
                }

                document.getElementById('cookieAccept')?.addEventListener('click', function() {
                    localStorage.setItem('odin9_cookie_consent', 'accepted');
                    cookieConsent.style.display = 'none';
                });

                document.getElementById('cookieSettings')?.addEventListener('click', function() {
                    // Open cookie settings modal or redirect
                    window.location.href = '<?php echo BASE_URL; ?>/cookies.php';
                });
            }

            // ============================================================
            // HIDE LOADING SCREEN
            // ============================================================
            const loadingScreen = document.getElementById('appLoading');
            const appContainer = document.getElementById('app');

            if (loadingScreen && appContainer) {
                // Hide loading screen after page is fully loaded
                window.addEventListener('load', function() {
                    setTimeout(function() {
                        loadingScreen.style.opacity = '0';
                        loadingScreen.style.transition = 'opacity 0.5s ease';
                        
                        setTimeout(function() {
                            loadingScreen.style.display = 'none';
                            appContainer.style.display = 'block';
                            appContainer.style.opacity = '1';
                            appContainer.style.animation = 'fadeIn 0.5s ease';
                        }, 500);
                    }, 300);
                });

                // Fallback: hide after 3 seconds if load event doesn't fire
                setTimeout(function() {
                    if (loadingScreen.style.display !== 'none') {
                        loadingScreen.style.display = 'none';
                        appContainer.style.display = 'block';
                    }
                }, 3000);
            }

            // ============================================================
            // KEYBOARD SHORTCUTS
            // ============================================================
            document.addEventListener('keydown', function(e) {
                // Ctrl+Shift+R - Refresh data
                if (e.ctrlKey && e.shiftKey && e.key === 'R') {
                    e.preventDefault();
                    const refreshBtn = document.getElementById('refreshData');
                    if (refreshBtn) refreshBtn.click();
                }

                // Escape key - Close modals/dropdowns
                if (e.key === 'Escape') {
                    // Close any open dropdowns
                    document.querySelectorAll('.dropdown-menu.open').forEach(function(menu) {
                        menu.classList.remove('open');
                    });
                    
                    // Close mobile sidebar
                    closeMobileSidebar();
                }

                // Ctrl+K - Quick search (placeholder)
                if (e.ctrlKey && e.key === 'k') {
                    e.preventDefault();
                    // Focus search input if exists
                    const searchInput = document.getElementById('searchInput');
                    if (searchInput) {
                        searchInput.focus();
                    }
                }
            });

            // ============================================================
            // MOBILE SIDEBAR FUNCTIONS
            // ============================================================
            const mobileToggle = document.getElementById('mobileMenuToggle');
            const mobileSidebar = document.getElementById('mobileSidebar');
            const mobileOverlay = document.getElementById('mobileOverlay');
            const closeSidebar = document.getElementById('closeSidebar');

            function openMobileSidebar() {
                if (mobileSidebar) {
                    mobileSidebar.classList.add('open');
                    document.body.style.overflow = 'hidden';
                }
                if (mobileOverlay) {
                    mobileOverlay.classList.add('active');
                }
            }

            function closeMobileSidebar() {
                if (mobileSidebar) {
                    mobileSidebar.classList.remove('open');
                    document.body.style.overflow = '';
                }
                if (mobileOverlay) {
                    mobileOverlay.classList.remove('active');
                }
            }

            // Toggle mobile sidebar
            if (mobileToggle) {
                mobileToggle.addEventListener('click', function(e) {
                    e.stopPropagation();
                    if (mobileSidebar?.classList.contains('open')) {
                        closeMobileSidebar();
                    } else {
                        openMobileSidebar();
                    }
                });
            }

            // Close sidebar with close button
            if (closeSidebar) {
                closeSidebar.addEventListener('click', closeMobileSidebar);
            }

            // Close sidebar with overlay click
            if (mobileOverlay) {
                mobileOverlay.addEventListener('click', closeMobileSidebar);
            }

            // Close sidebar on escape key
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    closeMobileSidebar();
                }
            });

            // ============================================================
            // DROPDOWN TOGGLE
            // ============================================================
            document.querySelectorAll('.dropdown-toggle').forEach(function(toggle) {
                toggle.addEventListener('click', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    
                    const dropdownId = this.dataset.dropdown;
                    const menu = document.getElementById(dropdownId);
                    
                    if (menu) {
                        // Toggle current dropdown
                        menu.classList.toggle('open');
                        const isOpen = menu.classList.contains('open');
                        this.setAttribute('aria-expanded', isOpen);
                        
                        // Close other dropdowns
                        document.querySelectorAll('.dropdown-menu.open').forEach(function(otherMenu) {
                            if (otherMenu.id !== dropdownId) {
                                otherMenu.classList.remove('open');
                                const otherToggle = document.querySelector(
                                    `[data-dropdown="${otherMenu.id}"]`
                                );
                                if (otherToggle) {
                                    otherToggle.setAttribute('aria-expanded', 'false');
                                }
                            }
                        });
                    }
                });
            });

            // Close dropdowns when clicking outside
            document.addEventListener('click', function(e) {
                if (!e.target.closest('.dropdown')) {
                    document.querySelectorAll('.dropdown-menu.open').forEach(function(menu) {
                        menu.classList.remove('open');
                        const toggle = document.querySelector(
                            `[data-dropdown="${menu.id}"]`
                        );
                        if (toggle) {
                            toggle.setAttribute('aria-expanded', 'false');
                        }
                    });
                }
            });

            // Close dropdowns with escape key
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    document.querySelectorAll('.dropdown-menu.open').forEach(function(menu) {
                        menu.classList.remove('open');
                        const toggle = document.querySelector(
                            `[data-dropdown="${menu.id}"]`
                        );
                        if (toggle) {
                            toggle.setAttribute('aria-expanded', 'false');
                        }
                    });
                }
            });

            // ============================================================
            // ALERT CLOSE
            // ============================================================
            document.querySelectorAll('.alert-close').forEach(function(btn) {
                btn.addEventListener('click', function() {
                    const alert = this.closest('.flash-alert');
                    if (alert) {
                        alert.style.opacity = '0';
                        alert.style.transform = 'translateY(-10px)';
                        alert.style.transition = 'all 0.3s ease';
                        setTimeout(function() {
                            alert.style.display = 'none';
                        }, 300);
                    }
                });
            });

            // Auto-hide flash messages after 5 seconds
            document.querySelectorAll('.flash-alert').forEach(function(alert) {
                setTimeout(function() {
                    if (alert) {
                        alert.style.opacity = '0';
                        alert.style.transform = 'translateY(-10px)';
                        alert.style.transition = 'all 0.3s ease';
                        setTimeout(function() {
                            alert.style.display = 'none';
                        }, 300);
                    }
                }, 5000);
            });

            // ============================================================
            // SMOOTH ANCHOR SCROLL
            // ============================================================
            document.querySelectorAll('a[href^="#"]:not([href="#"])').forEach(function(anchor) {
                anchor.addEventListener('click', function(e) {
                    const targetId = this.getAttribute('href');
                    const target = document.querySelector(targetId);
                    if (target) {
                        e.preventDefault();
                        target.scrollIntoView({
                            behavior: 'smooth',
                            block: 'start'
                        });
                    }
                });
            });

            // ============================================================
            // PERFORMANCE: Intersection Observer for lazy loading
            // ============================================================
            if ('IntersectionObserver' in window) {
                const lazyImages = document.querySelectorAll('img[data-src]');
                const imageObserver = new IntersectionObserver(function(entries, observer) {
                    entries.forEach(function(entry) {
                        if (entry.isIntersecting) {
                            const img = entry.target;
                            img.src = img.dataset.src;
                            img.removeAttribute('data-src');
                            imageObserver.unobserve(img);
                        }
                    });
                });

                lazyImages.forEach(function(img) {
                    imageObserver.observe(img);
                });
            }

            // ============================================================
            // EXPOSE GLOBAL FUNCTIONS
            // ============================================================
            window.odin9 = window.odin9 || {};
            window.odin9.utils = {
                closeMobileSidebar: closeMobileSidebar,
                openMobileSidebar: openMobileSidebar,
                scrollToTop: function() {
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                }
            };

        })();
        </script>

        <!-- ============================================================
        ADDITIONAL STYLES
        ============================================================ -->
        <style>
        /* Footer Styles */
        .app-footer {
            margin-top: auto;
            padding: 48px 0 24px;
            border-top: 1px solid rgba(200, 240, 100, 0.06);
            background: rgba(10, 14, 26, 0.8);
            backdrop-filter: blur(20px);
        }

        .footer-grid {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr 1fr 1fr;
            gap: 40px;
            margin-bottom: 40px;
        }

        .footer-brand .footer-tagline {
            display: block;
            font-size: 12px;
            color: rgba(200, 240, 100, 0.6);
            font-weight: 400;
            margin-top: 4px;
            letter-spacing: 2px;
            text-transform: uppercase;
        }

        .footer-description {
            font-size: 14px;
            line-height: 1.6;
            color: rgba(232, 237, 245, 0.6);
            margin: 16px 0;
            max-width: 320px;
        }

        .footer-social {
            display: flex;
            gap: 8px;
        }

        .social-link {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.05);
            color: rgba(232, 237, 245, 0.5);
            transition: all 0.3s ease;
            border: 1px solid rgba(255, 255, 255, 0.05);
        }

        .social-link:hover {
            background: rgba(200, 240, 100, 0.1);
            color: #c8f064;
            border-color: rgba(200, 240, 100, 0.2);
            transform: translateY(-2px);
        }

        .footer-heading {
            font-family: 'Space Grotesk', sans-serif;
            font-size: 14px;
            font-weight: 600;
            color: #e8edf5;
            margin-bottom: 16px;
            letter-spacing: 0.5px;
        }

        .footer-links {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .footer-links li {
            margin-bottom: 8px;
        }

        .footer-links a {
            color: rgba(232, 237, 245, 0.5);
            text-decoration: none;
            font-size: 14px;
            transition: all 0.3s ease;
            display: inline-block;
        }

        .footer-links a:hover {
            color: #c8f064;
            transform: translateX(4px);
        }

        .footer-bottom {
            padding-top: 24px;
            border-top: 1px solid rgba(255, 255, 255, 0.05);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
        }

        .footer-copyright {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .footer-copyright p {
            font-size: 13px;
            color: rgba(232, 237, 245, 0.35);
        }

        .footer-version {
            font-size: 11px;
            color: rgba(200, 240, 100, 0.3);
            font-family: monospace;
            padding: 2px 8px;
            border-radius: 4px;
            background: rgba(200, 240, 100, 0.05);
            border: 1px solid rgba(200, 240, 100, 0.05);
        }

        .footer-legal {
            display: flex;
            align-items: center;
            gap: 16px;
            flex-wrap: wrap;
        }

        .disclaimer {
            font-size: 12px;
            color: rgba(232, 237, 245, 0.3);
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .footer-badges {
            display: flex;
            gap: 8px;
        }

        .badge-18,
        .badge-ssl,
        .badge-ai {
            font-size: 10px;
            font-weight: 600;
            padding: 2px 8px;
            border-radius: 4px;
            text-transform: uppercase;
        }

        .badge-18 {
            background: rgba(237, 137, 54, 0.15);
            color: #ED8936;
        }

        .badge-ssl {
            background: rgba(72, 187, 120, 0.15);
            color: #48BB78;
        }

        .badge-ai {
            background: rgba(200, 240, 100, 0.1);
            color: #c8f064;
        }

        /* Scroll to top button */
        .scroll-top-btn {
            position: fixed;
            bottom: 24px;
            right: 24px;
            width: 44px;
            height: 44px;
            border-radius: 50%;
            border: none;
            background: rgba(200, 240, 100, 0.15);
            color: #c8f064;
            font-size: 18px;
            cursor: pointer;
            opacity: 0;
            transform: translateY(20px);
            transition: all 0.3s ease;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(200, 240, 100, 0.1);
            z-index: 1000;
        }

        .scroll-top-btn.visible {
            opacity: 1;
            transform: translateY(0);
        }

        .scroll-top-btn:hover {
            background: rgba(200, 240, 100, 0.25);
            transform: translateY(-2px);
            box-shadow: 0 8px 32px rgba(200, 240, 100, 0.15);
        }

        /* Cookie consent */
        .cookie-consent {
            position: fixed;
            bottom: 24px;
            left: 50%;
            transform: translateX(-50%);
            max-width: 700px;
            width: 90%;
            padding: 16px 24px;
            z-index: 9999;
            background: rgba(10, 14, 26, 0.92);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(200, 240, 100, 0.08);
            border-radius: 12px;
        }

        .cookie-content {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
        }

        .cookie-text {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 13px;
            color: rgba(232, 237, 245, 0.7);
        }

        .cookie-text a {
            color: #c8f064;
            text-decoration: none;
        }

        .cookie-text a:hover {
            text-decoration: underline;
        }

        .cookie-actions {
            display: flex;
            gap: 8px;
            flex-shrink: 0;
        }

        /* Responsive footer */
        @media (max-width: 1024px) {
            .footer-grid {
                grid-template-columns: 1fr 1fr;
                gap: 32px;
            }
        }

        @media (max-width: 768px) {
            .footer-grid {
                grid-template-columns: 1fr;
                gap: 24px;
            }

            .footer-description {
                max-width: 100%;
            }

            .footer-bottom {
                flex-direction: column;
                align-items: flex-start;
            }

            .footer-legal {
                flex-direction: column;
                align-items: flex-start;
                gap: 8px;
            }

            .cookie-content {
                flex-direction: column;
                align-items: stretch;
                text-align: center;
            }

            .cookie-actions {
                justify-content: center;
            }

            .scroll-top-btn {
                bottom: 16px;
                right: 16px;
                width: 38px;
                height: 38px;
                font-size: 16px;
            }
        }

        @media (max-width: 480px) {
            .footer-badges {
                flex-wrap: wrap;
            }
        }

        /* Loading screen fade */
        #app {
            opacity: 0;
            display: none;
        }

        #app.show {
            opacity: 1;
            display: block;
        }
        </style>

    </div>
    <!-- ============================================================
    END APP CONTAINER
    ============================================================ -->

</body>
</html>