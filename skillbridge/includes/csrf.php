<?php
/**
 * SkillBridge - CSRF Protection Utilities
 * Generates and validates cryptographically secure anti-CSRF tokens for forms.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Generate or retrieve the current active CSRF token for the session
 * @return string
 */
function getCsrfToken(): string {
    if (empty($_SESSION['csrf_token']) || empty($_SESSION['csrf_token_time']) || (time() - $_SESSION['csrf_token_time'] > 7200)) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        $_SESSION['csrf_token_time'] = time();
    }
    return $_SESSION['csrf_token'];
}

/**
 * Generate a hidden HTML input field containing the CSRF token
 * @return string
 */
function csrfField(): string {
    $token = htmlspecialchars(getCsrfToken(), ENT_QUOTES, 'UTF-8');
    return '<input type="hidden" name="csrf_token" value="' . $token . '">';
}

/**
 * Validate submitted CSRF token against session token using timing-safe comparison
 * @param string|null $submittedToken If null, attempts to read from $_POST['csrf_token'] or header
 * @return bool
 */
function validateCsrfToken(?string $submittedToken = null): bool {
    if ($submittedToken === null) {
        $submittedToken = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    }

    $sessionToken = $_SESSION['csrf_token'] ?? '';

    if (empty($submittedToken) || empty($sessionToken)) {
        return false;
    }

    return hash_equals($sessionToken, $submittedToken);
}

/**
 * Enforce CSRF check on POST requests. Terminates with friendly 403 if invalid.
 */
function requireValidCsrf(): void {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!validateCsrfToken()) {
            http_response_code(403);
            die('
            <!DOCTYPE html>
            <html lang="en">
            <head>
                <meta charset="UTF-8">
                <title>Security Check Failed - 403 Forbidden</title>
                <style>
                    body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; background: #0f172a; color: #f8fafc; display: flex; align-items: center; justify-content: center; min-height: 100vh; margin: 0; }
                    .box { background: #1e293b; border: 1px solid #334155; padding: 30px; border-radius: 10px; max-width: 480px; text-align: center; }
                    h2 { color: #f87171; margin-top: 0; }
                    a { color: #38bdf8; text-decoration: none; font-weight: 500; }
                </style>
            </head>
            <body>
                <div class="box">
                    <h2>Session Security Verification Failed</h2>
                    <p>Your security token has expired or is invalid. Please return to the previous page, refresh, and submit again.</p>
                    <p><a href="javascript:history.back()">Back to previous page</a></p>
                </div>
            </body>
            </html>');
        }
    }
}
