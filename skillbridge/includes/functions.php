<?php
/**
 * SkillBridge - Core Helper & Utility Functions
 * Contains data sanitization, flash messaging, notifications, formatting, and security utilities.
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

/**
 * Escape HTML output to prevent Cross-Site Scripting (XSS)
 * @param mixed $value
 * @return string
 */
function e($value): string {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/**
 * Build an absolute URL relative to application root
 * @param string $path
 * @return string
 */
function url(string $path = ''): string {
    $trimmed = ltrim($path, '/');
    return rtrim(BASE_URL, '/') . ($trimmed !== '' ? '/' . $trimmed : '');
}

/**
 * Safe local redirection
 * @param string $path
 * @return void
 */
function redirect(string $path): void {
    if (strpos($path, 'http://') === 0 || strpos($path, 'https://') === 0) {
        $target = $path;
    } else {
        $target = url($path);
    }
    header("Location: " . $target);
    exit;
}

/**
 * Set a flash message for display on the next rendered page
 * @param string $type success | danger | warning | info
 * @param string $message
 */
function setFlash(string $type, string $message): void {
    if (!isset($_SESSION['flash_messages'])) {
        $_SESSION['flash_messages'] = [];
    }
    $_SESSION['flash_messages'][] = [
        'type' => in_array($type, ['success', 'danger', 'warning', 'info']) ? $type : 'info',
        'message' => $message
    ];
}

/**
 * Render and clear all stored flash messages
 * @return string HTML
 */
function renderFlash(): string {
    if (empty($_SESSION['flash_messages'])) {
        return '';
    }

    $html = '<div class="flash-messages-container mb-4">';
    foreach ($_SESSION['flash_messages'] as $msg) {
        $type = e($msg['type']);
        $text = e($msg['message']);
        
        $icon = 'info-circle';
        if ($type === 'success') $icon = 'check-circle';
        if ($type === 'danger') $icon = 'exclamation-octagon';
        if ($type === 'warning') $icon = 'exclamation-triangle';

        $html .= '
        <div class="alert alert-' . $type . ' alert-dismissible fade show d-flex align-items-center shadow-sm" role="alert">
            <i class="bi bi-' . $icon . ' me-2 flex-shrink-0 fs-5"></i>
            <div>' . $text . '</div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>';
    }
    $html .= '</div>';

    unset($_SESSION['flash_messages']);
    return $html;
}

/**
 * Format a SQL date/datetime string nicely
 * @param string|null $dateStr
 * @param string $format
 * @return string
 */
function formatDate(?string $dateStr, string $format = 'M d, Y'): string {
    if (empty($dateStr) || $dateStr === '0000-00-00' || $dateStr === '0000-00-00 00:00:00') {
        return 'N/A';
    }
    try {
        $dt = new DateTime($dateStr);
        return $dt->format($format);
    } catch (Exception $e) {
        return 'N/A';
    }
}

/**
 * Human friendly relative time calculation
 * @param string|null $datetime
 * @return string
 */
function timeAgo(?string $datetime): string {
    if (empty($datetime)) return 'N/A';
    $time = strtotime($datetime);
    if (!$time) return 'N/A';

    $diff = time() - $time;
    if ($diff < 60) return 'Just now';
    if ($diff < 3600) return floor($diff / 60) . 'm ago';
    if ($diff < 86400) return floor($diff / 3600) . 'h ago';
    if ($diff < 2592000) return floor($diff / 86400) . 'd ago';
    return date('M d, Y', $time);
}

/**
 * Return Bootstrap badge class according to application status
 * @param string $status
 * @return string
 */
function getStatusBadge(string $status): string {
    $status = trim($status);
    switch ($status) {
        case 'Pending':
            return '<span class="badge bg-warning-subtle text-warning border border-warning-subtle px-2 py-1"><i class="bi bi-clock me-1"></i>Pending</span>';
        case 'Under Review':
            return '<span class="badge bg-info-subtle text-info border border-info-subtle px-2 py-1"><i class="bi bi-search me-1"></i>Under Review</span>';
        case 'Accepted':
            return '<span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1"><i class="bi bi-check-circle me-1"></i>Accepted</span>';
        case 'Rejected':
            return '<span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1"><i class="bi bi-x-circle me-1"></i>Rejected</span>';
        case 'Withdrawn':
            return '<span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle px-2 py-1"><i class="bi bi-dash-circle me-1"></i>Withdrawn</span>';
        default:
            return '<span class="badge bg-light text-dark px-2 py-1">' . e($status) . '</span>';
    }
}

/**
 * Calculate dynamic student profile completion percentage (0 - 100%)
 * @param int $userId
 * @return int
 */
function calculateProfileCompletion(int $userId): int {
    $db = getDB();
    $score = 0;

    // 1. Basic user record check (full_name, phone) - 20 pts
    $uStmt = $db->prepare("SELECT full_name, phone FROM users WHERE id = ?");
    $uStmt->execute([$userId]);
    $user = $uStmt->fetch();
    if ($user) {
        if (!empty($user['full_name'])) $score += 10;
        if (!empty($user['phone'])) $score += 10;
    }

    // 2. Profile record check - 50 pts
    $pStmt = $db->prepare("SELECT institution, degree, graduation_year, location, bio, portfolio_url, linkedin_url FROM student_profiles WHERE user_id = ?");
    $pStmt->execute([$userId]);
    $profile = $pStmt->fetch();
    if ($profile) {
        if (!empty($profile['institution'])) $score += 10;
        if (!empty($profile['degree'])) $score += 10;
        if (!empty($profile['graduation_year'])) $score += 10;
        if (!empty($profile['location'])) $score += 10;
        if (!empty($profile['bio'])) $score += 5;
        if (!empty($profile['portfolio_url']) || !empty($profile['linkedin_url'])) $score += 5;
    }

    // 3. Skills check (at least 1 skill) - 30 pts
    $sStmt = $db->prepare("SELECT COUNT(*) AS total FROM student_skills WHERE student_id = ?");
    $sStmt->execute([$userId]);
    $skillsCount = (int)$sStmt->fetchColumn();
    if ($skillsCount >= 3) {
        $score += 30;
    } elseif ($skillsCount > 0) {
        $score += ($skillsCount * 10);
    }

    return min(100, $score);
}

/**
 * Create an in-app notification for a user
 * @param int $userId
 * @param string $title
 * @param string $message
 * @param string|null $link
 * @return bool
 */
function createNotification(int $userId, string $title, string $message, ?string $link = null): bool {
    try {
        $db = getDB();
        $stmt = $db->prepare("INSERT INTO notifications (user_id, title, message, link, is_read, created_at) VALUES (?, ?, ?, ?, 0, NOW())");
        return $stmt->execute([$userId, $title, $message, $link]);
    } catch (Exception $e) {
        return false;
    }
}

/**
 * Count unread notifications for a user
 * @param int $userId
 * @return int
 */
function getUnreadNotificationCount(int $userId): int {
    try {
        $db = getDB();
        $stmt = $db->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
        $stmt->execute([$userId]);
        return (int)$stmt->fetchColumn();
    } catch (Exception $e) {
        return 0;
    }
}

/**
 * Retrieve a setting from the settings table
 * @param string $key
 * @param string $default
 * @return string
 */
function getPortalSetting(string $key, string $default = ''): string {
    static $cachedSettings = null;
    if ($cachedSettings === null) {
        try {
            $db = getDB();
            $stmt = $db->query("SELECT setting_key, setting_value FROM settings");
            $cachedSettings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
        } catch (Exception $e) {
            $cachedSettings = [];
        }
    }
    return $cachedSettings[$key] ?? $default;
}

/**
 * Check brute-force login throttling
 * Returns true if throttled (blocked), false if allowed
 * @param string $ip
 * @param string $email
 * @return bool
 */
function checkLoginThrottle(string $ip, string $email): bool {
    try {
        $db = getDB();
        $stmt = $db->prepare("SELECT COUNT(*) FROM login_attempts WHERE (ip_address = ? OR email = ?) AND attempted_at > (NOW() - INTERVAL ? MINUTE)");
        $stmt->execute([$ip, $email, LOGIN_THROTTLE_MINUTES]);
        $count = (int)$stmt->fetchColumn();
        return ($count >= MAX_LOGIN_ATTEMPTS);
    } catch (Exception $e) {
        return false;
    }
}

/**
 * Record a failed login attempt
 * @param string $ip
 * @param string $email
 */
function recordLoginAttempt(string $ip, string $email): void {
    try {
        $db = getDB();
        $stmt = $db->prepare("INSERT INTO login_attempts (ip_address, email, attempted_at) VALUES (?, ?, NOW())");
        $stmt->execute([$ip, $email]);
    } catch (Exception $e) {
        // Silently continue
    }
}

/**
 * Clear failed login attempts after a successful login
 * @param string $ip
 * @param string $email
 */
function clearLoginAttempts(string $ip, string $email): void {
    try {
        $db = getDB();
        $stmt = $db->prepare("DELETE FROM login_attempts WHERE ip_address = ? OR email = ?");
        $stmt->execute([$ip, $email]);
    } catch (Exception $e) {
        // Silently continue
    }
}

/**
 * Escape values for safe CSV export (prevents Formula/CSV Injection in Excel)
 * Prefixes cells starting with '=', '+', '-', '@' with a single apostrophe
 * @param mixed $value
 * @return string
 */
function escapeCsvValue($value): string {
    $str = (string)($value ?? '');
    if (in_array(substr($str, 0, 1), ['=', '+', '-', '@', "\t", "\r"])) {
        $str = "'" . $str;
    }
    return $str;
}
