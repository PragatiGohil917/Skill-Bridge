<?php
/**
 * SkillBridge - Authentication & Authorization Management
 * Handles session protection, role enforcement, and login/logout lifecycles.
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';

/**
 * Check if a user is currently authenticated
 * @return bool
 */
function isLoggedIn(): bool {
    return !empty($_SESSION['user_id']) && !empty($_SESSION['user_role']);
}

/**
 * Retrieve current logged-in user array from DB
 * @return array|null
 */
function currentUser(): ?array {
    static $currentUserCache = null;
    if ($currentUserCache !== null) {
        return $currentUserCache;
    }

    if (!isLoggedIn()) {
        return null;
    }

    $db = getDB();
    $stmt = $db->prepare("SELECT id, full_name, email, phone, role, is_active, created_at FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();

    if (!$user || (int)$user['is_active'] !== 1) {
        // User account disabled or deleted; invalidate session
        logoutUser();
        return null;
    }

    $currentUserCache = $user;
    return $user;
}

/**
 * Check if the authenticated user is an administrator
 * @return bool
 */
function isAdmin(): bool {
    return isLoggedIn() && ($_SESSION['user_role'] === 'admin');
}

/**
 * Check if the authenticated user is a student
 * @return bool
 */
function isStudent(): bool {
    return isLoggedIn() && ($_SESSION['user_role'] === 'student');
}

/**
 * Enforce that the request is made by an authenticated user
 */
function requireLogin(): void {
    if (!isLoggedIn()) {
        setFlash('warning', 'Please sign in to access this page.');
        redirect('login.php');
    }

    // Verify active status in database
    $user = currentUser();
    if (!$user) {
        setFlash('danger', 'Your account has been deactivated. Please contact the administrator.');
        redirect('login.php');
    }
}

/**
 * Enforce that the user is an Administrator
 */
function requireAdmin(): void {
    requireLogin();
    if (!isAdmin()) {
        http_response_code(403);
        setFlash('danger', 'Access denied. Administrator privileges are required.');
        redirect('student/dashboard.php');
    }
}

/**
 * Enforce that the user is a Student
 */
function requireStudent(): void {
    requireLogin();
    if (!isStudent()) {
        http_response_code(403);
        setFlash('danger', 'This section is reserved for students.');
        redirect('admin/dashboard.php');
    }
}

/**
 * Sign in a user, regenerate session ID to prevent fixation, and store credentials in session
 * @param array $user
 */
function loginUser(array $user): void {
    // Regenerate session ID to mitigate session fixation attacks
    session_regenerate_id(true);

    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['user_name'] = $user['full_name'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['user_role'] = $user['role'];
    $_SESSION['logged_in_time'] = time();

    // Reset login throttling counters
    clearLoginAttempts($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1', $user['email']);
}

/**
 * Destroy the session completely and delete the session cookie
 */
function logoutUser(): void {
    $_SESSION = [];

    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params["path"],
            $params["domain"],
            $params["secure"],
            $params["httponly"]
        );
    }

    session_destroy();
}
