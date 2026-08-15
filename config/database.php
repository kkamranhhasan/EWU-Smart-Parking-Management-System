<?php
/**
 * PDO Database Connection
 * EWU Smart Parking Management System
 */

declare(strict_types=1);

require_once __DIR__ . '/config.php';

if (basename($_SERVER['PHP_SELF']) === 'database.php') {
    http_response_code(403);
    exit('Direct access not allowed.');
}

/**
 * Returns a shared PDO instance (singleton).
 */
function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    if (defined('DB_PORT') && !empty(DB_PORT) && DB_PORT !== '3306') {
        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=%s', DB_HOST, DB_PORT, DB_NAME, DB_CHARSET);
    } else {
        $dsn = sprintf('mysql:host=%s;dbname=%s;charset=%s', DB_HOST, DB_NAME, DB_CHARSET);
    }

    try {
        $initCmd = defined('PDO::MYSQL_ATTR_INIT_COMMAND') ? PDO::MYSQL_ATTR_INIT_COMMAND : 1002;
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            $initCmd                     => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
        ]);
    } catch (PDOException $e) {
        error_log('DB Connection Error: ' . $e->getMessage());
        die('<div style="font-family:sans-serif;padding:2rem;color:#b91c1c;background:#fff;border:1px solid #f87171;border-radius:8px;margin:2rem;">
            <h2>Database Connection Failed</h2>
            <p>Please ensure MySQL credentials are correct in <code>config/config.php</code>.</p>
            <p><small>' . htmlspecialchars($e->getMessage()) . '</small></p>
        </div>');
    }

    return $pdo;
}
