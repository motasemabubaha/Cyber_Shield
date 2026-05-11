<?php
declare(strict_types=1);

/**
 * CyberShield Academy - Application Configuration
 * 
 * Central configuration file containing database credentials,
 * application settings, and security parameters.
 * 
 * @package CyberShield
 * @version 1.0.0
 */

// ─── Database Configuration ─────────────────────────────────────────
define('DB_HOST', 'localhost');
define('DB_NAME', 'cybershield_db');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// ─── Application Settings ───────────────────────────────────────────
define('APP_NAME', 'CyberShield Academy');
define('APP_URL', 'http://localhost/cybershield/public');
define('APP_VERSION', '1.0.0');
define('APP_ROOT', dirname(__DIR__));

// ─── File Upload Settings ───────────────────────────────────────────
define('UPLOAD_PATH', dirname(__DIR__) . '/uploads/');
define('MAX_LOG_SIZE', 2 * 1024 * 1024);   // 2MB
define('MAX_IMAGE_SIZE', 5 * 1024 * 1024); // 5MB

// ─── Session & Security Settings ────────────────────────────────────
define('SESSION_LIFETIME', 3600);       // 1 hour
define('LOGIN_LOCK_MINUTES', 15);
define('MAX_LOGIN_ATTEMPTS', 5);
define('MIN_QUIZ_PASS_SCORE', 70);

// ─── Error Logging ──────────────────────────────────────────────────
define('LOG_FILE', dirname(__DIR__) . '/logs/app.log');

// Create log directory if it doesn't exist
if (!is_dir(dirname(LOG_FILE))) {
    mkdir(dirname(LOG_FILE), 0755, true);
}

// Set error handling
ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('error_log', LOG_FILE);
error_reporting(E_ALL);

// ─── Security Headers ──────────────────────────────────────────────
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('X-XSS-Protection: 1; mode=block');
header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; script-src 'self' 'unsafe-inline'; img-src 'self' data:;");

// ─── Session Configuration ─────────────────────────────────────────
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', '1');
    ini_set('session.use_strict_mode', '1');
    ini_set('session.cookie_samesite', 'Strict');
    ini_set('session.gc_maxlifetime', (string) SESSION_LIFETIME);
    session_start();
}

// ─── Timezone ───────────────────────────────────────────────────────
date_default_timezone_set('UTC');
