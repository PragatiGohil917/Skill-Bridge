<?php
/**
 * SkillBridge - Centralized Database Connection (PDO)
 * Provides a resilient, secured singleton connection handler with graceful error reporting.
 */

require_once __DIR__ . '/config.php';

class Database {
    private static ?PDO $instance = null;

    /**
     * Get or initialize the PDO database connection
     * @return PDO
     */
    public static function getConnection(): PDO {
        if (self::$instance === null) {
            $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES " . DB_CHARSET . " COLLATE utf8mb4_unicode_ci"
            ];

            try {
                self::$instance = new PDO($dsn, DB_USER, DB_PASS, $options);
            } catch (PDOException $e) {
                // Check if running in CLI vs Web
                if (php_sapi_name() === 'cli') {
                    fwrite(STDERR, "[SkillBridge DB Error] Could not connect to database: " . $e->getMessage() . PHP_EOL);
                    exit(1);
                }

                // Render user-friendly diagnostic page without exposing raw credentials
                http_response_code(503);
                $errorCode = $e->getCode();
                $isDbMissing = ($errorCode == 1049); // Unknown database
                $isConnectionRefused = ($errorCode == 2002); // Server down

                echo '<!DOCTYPE html>
                <html lang="en">
                <head>
                    <meta charset="UTF-8">
                    <meta name="viewport" content="width=device-width, initial-scale=1.0">
                    <title>Database Connection Notice - ' . htmlspecialchars(APP_NAME) . '</title>
                    <style>
                        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; background-color: #0f172a; color: #f8fafc; display: flex; align-items: center; justify-content: center; min-height: 100vh; margin: 0; padding: 20px; }
                        .card { background: #1e293b; border: 1px solid #334155; border-radius: 12px; padding: 32px; max-width: 580px; width: 100%; box-shadow: 0 10px 25px rgba(0,0,0,0.3); }
                        h2 { color: #f87171; margin-top: 0; display: flex; align-items: center; gap: 10px; font-size: 1.5rem; }
                        p { line-height: 1.6; color: #cbd5e1; font-size: 0.95rem; }
                        .alert-box { background: #0f172a; border-left: 4px solid #38bdf8; padding: 14px 18px; border-radius: 4px; margin: 20px 0; font-family: monospace; font-size: 0.88rem; color: #7dd3fc; }
                        .btn { display: inline-block; background: #2563eb; color: #ffffff; padding: 10px 20px; border-radius: 6px; text-decoration: none; font-weight: 500; margin-top: 10px; }
                        .btn:hover { background: #1d4ed8; }
                    </style>
                </head>
                <body>
                    <div class="card">
                        <h2>
                            <svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                            Database Offline or Not Configured
                        </h2>
                        <p>SkillBridge is unable to connect to the MySQL database server. This is typical if the XAMPP MySQL service is stopped or if the database schema has not yet been imported.</p>';

                if ($isDbMissing) {
                    echo '<div class="alert-box">Database "<strong>' . htmlspecialchars(DB_NAME) . '</strong>" does not exist yet. Please import <code>database/schema.sql</code> and <code>database/seed.sql</code> in phpMyAdmin or MySQL CLI.</div>';
                } elseif ($isConnectionRefused) {
                    echo '<div class="alert-box">Connection Refused (Port ' . htmlspecialchars(DB_PORT) . '). Please open the XAMPP Control Panel and verify that <strong>MySQL</strong> is started.</div>';
                } else {
                    echo '<div class="alert-box">Server Host: ' . htmlspecialchars(DB_HOST) . '<br>Database: ' . htmlspecialchars(DB_NAME) . '<br>Verify credentials in <code>config/config.php</code>.</div>';
                }

                echo '  <p>For setup instructions, please refer to <strong>README.md</strong> in the project root directory.</p>
                        <a href="javascript:location.reload();" class="btn">Retry Connection</a>
                    </div>
                </body>
                </html>';
                exit;
            }
        }
        return self::$instance;
    }

    /**
     * Helper to test if database is active without terminating execution
     */
    public static function checkHealth(): bool {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            new PDO($dsn, DB_USER, DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_SILENT]);
            return true;
        } catch (Exception $e) {
            return false;
        }
    }
}

/**
 * Functional wrapper to get PDO connection
 */
function getDB(): PDO {
    return Database::getConnection();
}
