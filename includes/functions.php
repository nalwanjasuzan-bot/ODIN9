<?php
/**
 * ODIN9 - Multi-Sport Analytics Platform
 * Shared Functions
 * Version: 1.0.0
 * 
 * This file contains common helper functions used across the application.
 */

// ============================================================
// 1. FORMATTING FUNCTIONS
// ============================================================

/**
 * Format odds for display (American odds)
 * 
 * @param float|null $odds American odds value
 * @param bool $include_sign Include + sign for positive odds
 * @return string Formatted odds
 */
function formatOdds($odds, $include_sign = true) {
    if ($odds === null) {
        return '—';
    }
    
    $odds = (float)$odds;
    
    if ($odds > 0) {
        return $include_sign ? '+' . number_format($odds, 0) : number_format($odds, 0);
    } elseif ($odds < 0) {
        return number_format($odds, 0);
    }
    
    return 'EVEN';
}

/**
 * Format decimal odds to American odds
 * 
 * @param float $decimal Decimal odds
 * @return int American odds
 */
function decimalToAmerican($decimal) {
    if ($decimal < 2.0) {
        // Favorite: -100 / (decimal - 1)
        return round(-100 / ($decimal - 1));
    } else {
        // Underdog: (decimal - 1) * 100
        return round(($decimal - 1) * 100);
    }
}

/**
 * Format American odds to decimal odds
 * 
 * @param float $american American odds
 * @return float Decimal odds
 */
function americanToDecimal($american) {
    if ($american > 0) {
        return ($american / 100) + 1;
    } else {
        return (100 / abs($american)) + 1;
    }
}

/**
 * Format probability as percentage
 * 
 * @param float $probability Value between 0 and 1
 * @param int $decimals Number of decimal places
 * @return string Formatted percentage
 */
function formatProbability($probability, $decimals = 0) {
    if ($probability === null) {
        return '—';
    }
    return number_format($probability * 100, $decimals) . '%';
}

/**
 * Format currency
 * 
 * @param float $amount Amount
 * @param string $currency Currency symbol
 * @return string Formatted currency
 */
function formatCurrency($amount, $currency = '$') {
    if ($amount === null) {
        return '—';
    }
    return $currency . number_format($amount, 2);
}

/**
 * Format a number with K/M suffixes
 * 
 * @param float $number Number to format
 * @param int $decimals Decimal places
 * @return string Formatted number
 */
function formatCompactNumber($number, $decimals = 1) {
    if ($number === null) {
        return '—';
    }
    
    $number = (float)$number;
    $suffix = '';
    
    if ($number >= 1000000000) {
        $number = $number / 1000000000;
        $suffix = 'B';
    } elseif ($number >= 1000000) {
        $number = $number / 1000000;
        $suffix = 'M';
    } elseif ($number >= 1000) {
        $number = $number / 1000;
        $suffix = 'K';
    }
    
    return number_format($number, $decimals) . $suffix;
}

/**
 * Format time duration (minutes to readable string)
 * 
 * @param int $minutes Minutes
 * @return string Formatted duration
 */
function formatDuration($minutes) {
    if ($minutes === null) {
        return '—';
    }
    
    $hours = floor($minutes / 60);
    $mins = $minutes % 60;
    
    if ($hours > 0) {
        return $hours . 'h ' . $mins . 'm';
    }
    return $mins . 'm';
}

/**
 * Format date with relative time
 * 
 * @param string $datetime Datetime string
 * @param string $format Date format
 * @return string Formatted date
 */
function formatRelativeTime($datetime, $format = 'M j, Y g:i A') {
    if ($datetime === null) {
        return '—';
    }
    
    $timestamp = strtotime($datetime);
    $now = time();
    $diff = $now - $timestamp;
    
    if ($diff < 60) {
        return 'Just now';
    } elseif ($diff < 3600) {
        $minutes = floor($diff / 60);
        return $minutes . ' minute' . ($minutes > 1 ? 's' : '') . ' ago';
    } elseif ($diff < 86400) {
        $hours = floor($diff / 3600);
        return $hours . ' hour' . ($hours > 1 ? 's' : '') . ' ago';
    } elseif ($diff < 604800) {
        $days = floor($diff / 86400);
        return $days . ' day' . ($days > 1 ? 's' : '') . ' ago';
    }
    
    return date($format, $timestamp);
}

// ============================================================
// 2. RISK & CONFIDENCE LABELING
// ============================================================

/**
 * Get risk level label with color
 * 
 * @param string $riskLevel Risk level (low, medium, high, extreme)
 * @param bool $getColor Return color only
 * @return string Label or color code
 */
function riskLabel($riskLevel, $getColor = false) {
    $riskMap = [
        'low' => [
            'label' => 'Low Risk',
            'color' => '#48BB78',
            'bg' => '#C6F6D5',
            'icon' => '🟢'
        ],
        'medium' => [
            'label' => 'Medium Risk',
            'color' => '#ED8936',
            'bg' => '#FEEBC8',
            'icon' => '🟠'
        ],
        'high' => [
            'label' => 'High Risk',
            'color' => '#FC8181',
            'bg' => '#FED7D7',
            'icon' => '🔴'
        ],
        'extreme' => [
            'label' => 'Extreme Risk',
            'color' => '#9B2C2C',
            'bg' => '#FEB2B2',
            'icon' => '⛔'
        ]
    ];
    
    $riskLevel = strtolower($riskLevel);
    if (!isset($riskMap[$riskLevel])) {
        $riskLevel = 'medium';
    }
    
    if ($getColor) {
        return $riskMap[$riskLevel]['color'];
    }
    
    return $riskMap[$riskLevel]['label'];
}

/**
 * Get confidence level label with color
 * 
 * @param string $level Confidence level (low, medium, high, very_high)
 * @param bool $getColor Return color only
 * @return string Label or color code
 */
function confidenceColor($level, $getColor = false) {
    $confidenceMap = [
        'low' => [
            'label' => 'Low Confidence',
            'color' => '#FC8181',
            'bg' => '#FED7D7',
            'width' => '25%',
            'score' => 40
        ],
        'medium' => [
            'label' => 'Medium Confidence',
            'color' => '#ED8936',
            'bg' => '#FEEBC8',
            'width' => '50%',
            'score' => 60
        ],
        'high' => [
            'label' => 'High Confidence',
            'color' => '#48BB78',
            'bg' => '#C6F6D5',
            'width' => '75%',
            'score' => 75
        ],
        'very_high' => [
            'label' => 'Very High Confidence',
            'color' => '#2F855A',
            'bg' => '#9AE6B4',
            'width' => '90%',
            'score' => 88
        ]
    ];
    
    $level = strtolower($level);
    if (!isset($confidenceMap[$level])) {
        $level = 'medium';
    }
    
    if ($getColor) {
        return $confidenceMap[$level]['color'];
    }
    
    return $confidenceMap[$level]['label'];
}

/**
 * Get confidence score from level
 * 
 * @param string $level Confidence level
 * @return int Score (0-100)
 */
function confidenceScore($level) {
    $map = [
        'low' => 40,
        'medium' => 60,
        'high' => 75,
        'very_high' => 88
    ];
    
    $level = strtolower($level);
    return isset($map[$level]) ? $map[$level] : 50;
}

/**
 * Get confidence level from score
 * 
 * @param float $score Confidence score (0-100)
 * @return string Confidence level
 */
function scoreToConfidenceLevel($score) {
    if ($score >= 80) return 'very_high';
    if ($score >= 65) return 'high';
    if ($score >= 45) return 'medium';
    return 'low';
}

/**
 * Get risk level from score
 * 
 * @param float $score Risk score (0-100)
 * @return string Risk level
 */
function scoreToRiskLevel($score) {
    if ($score >= 75) return 'extreme';
    if ($score >= 55) return 'high';
    if ($score >= 35) return 'medium';
    return 'low';
}

// ============================================================
// 3. BETTING INSIGHTS
// ============================================================

/**
 * Determine if a bet is a value bet
 * 
 * @param float $impliedProbability From odds
 * @param float $estimatedProbability AI estimate
 * @param float $threshold Minimum edge percentage
 * @return bool
 */
function isValueBet($impliedProbability, $estimatedProbability, $threshold = 3.0) {
    $edge = ($estimatedProbability - $impliedProbability) * 100;
    return $edge >= $threshold;
}

/**
 * Calculate expected value
 * 
 * @param float $odds American odds
 * @param float $winProbability Win probability (0-1)
 * @return float Expected value percentage
 */
function calculateExpectedValue($odds, $winProbability) {
    if ($odds > 0) {
        $payout = ($odds / 100) + 1;
    } else {
        $payout = (100 / abs($odds)) + 1;
    }
    
    $expectedValue = ($winProbability * $payout) - 1;
    return $expectedValue * 100;
}

/**
 * Calculate Kelly Criterion stake percentage
 * 
 * @param float $winProbability Win probability (0-1)
 * @param float $odds Decimal odds
 * @param float $bankroll Current bankroll
 * @param float $fraction Kelly fraction (0-1)
 * @return float Recommended stake amount
 */
function kellyCriterion($winProbability, $odds, $bankroll, $fraction = 0.25) {
    // b = decimal odds - 1
    $b = $odds - 1;
    // p = win probability
    $p = $winProbability;
    // q = loss probability
    $q = 1 - $p;
    
    // f = (bp - q) / b
    $f = ($b * $p - $q) / $b;
    
    // Apply fraction of Kelly for safety
    $f = $f * $fraction;
    
    // Ensure stake is between 0 and 100% of bankroll
    $f = max(0, min(1, $f));
    
    return $bankroll * $f;
}

// ============================================================
// 4. STRING & DATA UTILITIES
// ============================================================

/**
 * Truncate text with ellipsis
 * 
 * @param string $text Text to truncate
 * @param int $length Maximum length
 * @param string $suffix Suffix to append
 * @return string Truncated text
 */
function truncateText($text, $length = 100, $suffix = '...') {
    if (strlen($text) <= $length) {
        return $text;
    }
    return substr($text, 0, $length) . $suffix;
}

/**
 * Generate a random color
 * 
 * @param string $type 'hex' or 'rgb'
 * @return string Color code
 */
function randomColor($type = 'hex') {
    $r = mt_rand(0, 255);
    $g = mt_rand(0, 255);
    $b = mt_rand(0, 255);
    
    if ($type === 'rgb') {
        return "rgb({$r}, {$g}, {$b})";
    }
    
    return sprintf('#%02x%02x%02x', $r, $g, $b);
}

/**
 * Generate a slug from string
 * 
 * @param string $text Input text
 * @return string URL-friendly slug
 */
function slugify($text) {
    // Replace non-alphanumeric with hyphens
    $text = preg_replace('/[^a-zA-Z0-9]/', '-', $text);
    // Remove duplicate hyphens
    $text = preg_replace('/-+/', '-', $text);
    // Trim hyphens
    $text = trim($text, '-');
    // Lowercase
    $text = strtolower($text);
    return $text;
}

/**
 * Extract initials from name
 * 
 * @param string $name Full name
 * @param int $max Max initials
 * @return string Initials
 */
function getInitials($name, $max = 2) {
    $words = explode(' ', trim($name));
    $initials = '';
    
    foreach ($words as $word) {
        if (!empty($word)) {
            $initials .= strtoupper($word[0]);
        }
        if (strlen($initials) >= $max) {
            break;
        }
    }
    
    return $initials;
}

// ============================================================
// 5. AUTHENTICATION HELPERS
// ============================================================

/**
 * Get sport status class for badge styling
 *
 * @param string $sportKey Sport key
 * @return string CSS class name
 */
function getSportStatusClass($sportKey) {
    return '';
}

/**
 * Check if the current page matches a nav key
 *
 * @param string $page Page key (e.g. index, live-scores)
 * @return bool
 */
function isCurrentPage($page) {
    $script = basename($_SERVER['SCRIPT_NAME'] ?? 'index.php', '.php');
    if ($page === 'index') {
        return $script === 'index' || $script === '';
    }
    return $script === $page;
}

/**
 * Get current user ID
 * 
 * @return int|null
 */
function getCurrentUserId() {
    return isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
}

/**
 * Get current user role
 * 
 * @return string|null
 */
function getCurrentUserRole() {
    return isset($_SESSION['user_role']) ? $_SESSION['user_role'] : null;
}

/**
 * Check if user is admin
 * 
 * @return bool
 */
function isAdmin() {
    $role = getCurrentUserRole();
    return in_array($role, ['admin', 'super_admin']);
}

/**
 * Check if user is super admin
 * 
 * @return bool
 */
function isSuperAdmin() {
    return getCurrentUserRole() === 'super_admin';
}

// ============================================================
// 6. CSV & JSON HELPERS
// ============================================================

/**
 * Convert array to CSV string
 * 
 * @param array $data Data to convert
 * @param bool $includeHeaders Include headers
 * @return string CSV data
 */
function arrayToCsv($data, $includeHeaders = true) {
    if (empty($data)) {
        return '';
    }
    
    $output = fopen('php://temp', 'r+');
    
    if ($includeHeaders) {
        fputcsv($output, array_keys($data[0]));
    }
    
    foreach ($data as $row) {
        fputcsv($output, $row);
    }
    
    rewind($output);
    $csv = stream_get_contents($output);
    fclose($output);
    
    return $csv;
}

/**
 * Safe JSON encode with error handling
 * 
 * @param mixed $data Data to encode
 * @param int $flags JSON flags
 * @return string JSON string
 */
function safeJsonEncode($data, $flags = JSON_UNESCAPED_SLASHES) {
    $json = json_encode($data, $flags);
    
    if ($json === false) {
        logMessage('JSON encoding error: ' . json_last_error_msg(), 'error');
        return '{}';
    }
    
    return $json;
}

/**
 * Safe JSON decode with error handling
 * 
 * @param string $json JSON string
 * @param bool $assoc Return as associative array
 * @return mixed Decoded data
 */
function safeJsonDecode($json, $assoc = true) {
    $data = json_decode($json, $assoc);
    
    if ($data === null && json_last_error() !== JSON_ERROR_NONE) {
        logMessage('JSON decoding error: ' . json_last_error_msg(), 'error');
        return null;
    }
    
    return $data;
}

// ============================================================
// 7. SPORT-SPECIFIC HELPERS
// ============================================================

/**
 * Get sport-specific status label
 * 
 * @param string $sport Sport key (nba, nfl, etc.)
 * @param string $status Match status
 * @return string Human-readable status
 */
function getSportStatusLabel($sport, $status) {
    $labels = [
        'nba' => [
            'scheduled' => 'Scheduled',
            'live' => 'Live',
            'completed' => 'Final',
            'cancelled' => 'Cancelled',
            'postponed' => 'Postponed',
            'half' => 'Half',
            'quarter' => 'Quarter'
        ],
        'nfl' => [
            'scheduled' => 'Scheduled',
            'live' => 'Live',
            'completed' => 'Final',
            'cancelled' => 'Cancelled',
            'postponed' => 'Postponed',
            'half' => 'Half',
            'quarter' => 'Quarter'
        ],
        'mlb' => [
            'scheduled' => 'Scheduled',
            'live' => 'Live',
            'completed' => 'Final',
            'cancelled' => 'Cancelled',
            'postponed' => 'Postponed',
            'inning' => 'Inning',
            'top' => 'Top',
            'bottom' => 'Bottom'
        ],
        'nhl' => [
            'scheduled' => 'Scheduled',
            'live' => 'Live',
            'completed' => 'Final',
            'cancelled' => 'Cancelled',
            'postponed' => 'Postponed',
            'period' => 'Period',
            'intermission' => 'Intermission'
        ],
        'tennis' => [
            'scheduled' => 'Scheduled',
            'live' => 'Live',
            'completed' => 'Completed',
            'cancelled' => 'Cancelled',
            'postponed' => 'Postponed',
            'set' => 'Set'
        ],
        'soccer' => [
            'scheduled' => 'Scheduled',
            'live' => 'Live',
            'completed' => 'Final',
            'cancelled' => 'Cancelled',
            'postponed' => 'Postponed',
            'half' => 'Half',
            'halftime' => 'Half Time',
            'extra_time' => 'Extra Time',
            'penalties' => 'Penalties'
        ]
    ];
    
    $sport = strtolower($sport);
    if (!isset($labels[$sport])) {
        return ucfirst($status);
    }
    
    return isset($labels[$sport][$status]) ? $labels[$sport][$status] : ucfirst($status);
}

/**
 * Get sport period display
 * 
 * @param string $sport Sport key
 * @param string $period Period identifier
 * @param string $time Time display
 * @return string Formatted period display
 */
function getSportPeriodDisplay($sport, $period, $time = null) {
    $display = '';
    
    switch (strtolower($sport)) {
        case 'nba':
        case 'nfl':
            $display = 'Q' . $period;
            break;
        case 'mlb':
            $display = $period;
            break;
        case 'nhl':
            $display = 'P' . $period;
            break;
        case 'soccer':
            $display = $period === '1' ? '1st Half' : '2nd Half';
            break;
        case 'tennis':
            $display = 'Set ' . $period;
            break;
        default:
            $display = $period;
    }
    
    if ($time !== null) {
        $display .= ' ' . $time;
    }
    
    return $display;
}

// ============================================================
// 8. NUMBER UTILITIES
// ============================================================

/**
 * Get ordinal number suffix
 * 
 * @param int $number Number
 * @return string Ordinal suffix (st, nd, rd, th)
 */
function ordinalSuffix($number) {
    if (!in_array(($number % 100), [11, 12, 13])) {
        switch ($number % 10) {
            case 1: return 'st';
            case 2: return 'nd';
            case 3: return 'rd';
        }
    }
    return 'th';
}

/**
 * Format number with ordinal suffix
 * 
 * @param int $number Number
 * @return string Formatted number with suffix
 */
function formatOrdinal($number) {
    return $number . ordinalSuffix($number);
}

/**
 * Calculate percentage change
 * 
 * @param float $oldValue Old value
 * @param float $newValue New value
 * @param int $decimals Decimal places
 * @return string Percentage change
 */
function percentageChange($oldValue, $newValue, $decimals = 1) {
    if ($oldValue == 0) {
        return $newValue > 0 ? '+' . number_format($newValue * 100, $decimals) . '%' : '0%';
    }
    
    $change = (($newValue - $oldValue) / abs($oldValue)) * 100;
    $sign = $change > 0 ? '+' : '';
    
    return $sign . number_format($change, $decimals) . '%';
}

// ============================================================
// 9. MISC UTILITIES
// ============================================================

/**
 * Generate a random string
 * 
 * @param int $length Length of string
 * @param string $charset Character set
 * @return string Random string
 */
function randomString($length = 10, $charset = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ') {
    return substr(str_shuffle(str_repeat($charset, $length)), 0, $length);
}

/**
 * Check if request is AJAX
 * 
 * @return bool
 */
function isAjax() {
    return isset($_SERVER['HTTP_X_REQUESTED_WITH']) && 
           strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
}

/**
 * Redirect to URL
 * 
 * @param string $url URL to redirect to
 * @param int $statusCode HTTP status code
 * @return void
 */
function redirect($url, $statusCode = 302) {
    if (headers_sent()) {
        echo '<script>window.location.href="' . $url . '";</script>';
        echo '<noscript><meta http-equiv="refresh" content="0;url=' . $url . '"></noscript>';
        exit;
    }
    
    http_response_code($statusCode);
    header('Location: ' . $url);
    exit;
}

/**
 * Set flash message
 * 
 * @param string $type Message type (success, error, warning, info)
 * @param string $message Message content
 * @return void
 */
function setFlashMessage($type, $message) {
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message,
        'timestamp' => time()
    ];
}

/**
 * Get and clear flash message
 * 
 * @return array|null Flash message
 */
function getFlashMessage() {
    if (isset($_SESSION['flash'])) {
        $message = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $message;
    }
    return null;
}

// ============================================================
// END OF FUNCTIONS
// ============================================================