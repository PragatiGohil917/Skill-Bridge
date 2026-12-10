<?php
/**
 * SkillBridge - System Configuration
 * Defines global constants, paths, database credentials, and security settings.
 */

// Prevent direct execution if required
defined('SKILLBRIDGE_EXEC') or define('SKILLBRIDGE_EXEC', true);

// Set default timezone
date_default_timezone_set('Asia/Kolkata');

// Portal Information
define('APP_NAME', 'SkillBridge');
define('APP_TAGLINE', 'Connect Skills with Opportunities.');
define('APP_VERSION', '1.0.0');

// Base URL calculation (supports localhost subfolder or virtual host)
if (!defined('BASE_URL')) {
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443)) ? "https://" : "http://";
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    
    // Auto-detect project base folder relative to DocumentRoot
    $docRoot = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? 'C:/xampp/htdocs'));
    $projectDir = str_replace('\\', '/', realpath(__DIR__ . '/..'));
    $relativeDir = trim(str_replace($docRoot, '', $projectDir), '/');
    
    $basePath = !empty($relativeDir) ? '/' . $relativeDir : '/skillbridge';
    define('BASE_URL', $protocol . $host . $basePath);
}

// Database Credentials (with environment variable override support)
define('DB_HOST', getenv('SKILLBRIDGE_DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('SKILLBRIDGE_DB_PORT') ?: '3306');
define('DB_NAME', getenv('SKILLBRIDGE_DB_NAME') ?: 'skillbridge_db');
define('DB_USER', getenv('SKILLBRIDGE_DB_USER') ?: 'root');
define('DB_PASS', getenv('SKILLBRIDGE_DB_PASS') !== false ? getenv('SKILLBRIDGE_DB_PASS') : '');
define('DB_CHARSET', 'utf8mb4');

// Upload Paths and File Security Limits
define('UPLOAD_DIR', __DIR__ . '/../uploads/resumes/');
define('MAX_RESUME_SIZE_BYTES', 5 * 1024 * 1024); // 5 MB
define('ALLOWED_RESUME_EXTENSIONS', ['pdf']);
define('ALLOWED_RESUME_MIME_TYPES', ['application/pdf', 'application/x-pdf']);

// Security Throttling Settings
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOGIN_THROTTLE_MINUTES', 10);

// Session Configuration (Strict security settings for localhost)
if (session_status() === PHP_SESSION_NONE) {
    // Enforce cookies-only session and prevent JavaScript access to session cookie
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.use_trans_sid', '0');
    
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_set_cookie_params([
        'lifetime' => 86400, // 24 hours
        'path' => '/',
        'domain' => '',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    
    session_start();
}

// Security HTTP Headers
if (!headers_sent()) {
    header("X-Content-Type-Options: nosniff");
    header("X-Frame-Options: SAMEORIGIN");
    header("X-XSS-Protection: 1; mode=block");
    header("Referrer-Policy: strict-origin-when-cross-origin");
}
