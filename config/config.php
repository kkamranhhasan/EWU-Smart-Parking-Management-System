<?php
/**
 * Application Configuration
 * EWU Smart Parking Management System
 */

declare(strict_types=1);

// Prevent direct access
if (basename($_SERVER['PHP_SELF']) === 'config.php') {
    http_response_code(403);
    exit('Direct access not allowed.');
}

// Environment
define('APP_NAME', 'EWU Smart Parking');
define('APP_FULL_NAME', 'EWU Smart Parking Management System');
define('APP_VERSION', '1.0.0');
define('APP_UNIVERSITY', 'East West University');

// Paths
define('BASE_PATH', dirname(__DIR__));
define('BASE_URL', '/EWU-Smart-Parking-Management-System-main');

// Database (XAMPP defaults — adjust port if needed: 3306 or 3307)
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'ewu_parking_management');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Session & Security
define('SESSION_NAME', 'EWU_PARKING_SESS');
define('SESSION_TIMEOUT', 1800); // 30 minutes
define('CSRF_TOKEN_NAME', 'csrf_token');
define('REMEMBER_COOKIE', 'ewu_parking_remember');
define('REMEMBER_DAYS', 14);

// Uploads
define('UPLOAD_PATH', BASE_PATH . '/assets/uploads');
define('UPLOAD_MAX_SIZE', 2 * 1024 * 1024); // 2MB

// Timezone
date_default_timezone_set('Asia/Dhaka');

// Error reporting
error_reporting(E_ALL);
ini_set('display_errors', '1');
