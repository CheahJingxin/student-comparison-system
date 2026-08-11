<?php
/**
 * config.php
 * Central configuration for Student Data Comparison System.
 * Edit the DB_* constants and PATH constants for your environment.
 */

// ---------------------------------------------------------------------
// Error reporting (turn off display_errors in production, keep logging)
// ---------------------------------------------------------------------
error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('error_log', __DIR__ . '/../logs/php_errors.log');

// ---------------------------------------------------------------------
// Session
// ---------------------------------------------------------------------
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', '1');
    ini_set('session.use_strict_mode', '1');
    session_start();
}

// ---------------------------------------------------------------------
// Database
// ---------------------------------------------------------------------
define('DB_DRIVER', 'mysql');       // mysql
define('DB_HOST', getenv('SDCS_DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('SDCS_DB_PORT') ?: '3306');
define('DB_NAME', getenv('SDCS_DB_NAME') ?: 'student_comparison');
define('DB_USER', getenv('SDCS_DB_USER') ?: 'root');
define('DB_PASS', getenv('SDCS_DB_PASS') ?: '');
define('DB_CHARSET', 'utf8mb4');

// ---------------------------------------------------------------------
// Paths
// ---------------------------------------------------------------------
define('BASE_PATH', dirname(__DIR__));
define('UPLOAD_PATH', BASE_PATH . '/uploads');
define('EXPORT_PATH', BASE_PATH . '/exports');
define('LOG_PATH', BASE_PATH . '/logs');
define('LANG_PATH', BASE_PATH . '/languages');
define('BASE_URL', rtrim((isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? 'localhost') . dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/'));

// ---------------------------------------------------------------------
// Upload rules
// ---------------------------------------------------------------------
define('MAX_UPLOAD_SIZE', 100 * 1024 * 1024); // 100 MB
define('ALLOWED_EXTENSIONS', ['xlsx', 'xls', 'csv']);
define('ALLOWED_MIME_TYPES', [
    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    'application/vnd.ms-excel',
    'text/csv',
    'text/plain',
    'application/csv',
]);

// Chunk size used when reading large spreadsheets (rows per chunk)
define('READ_CHUNK_SIZE', 2000);

// ---------------------------------------------------------------------
// App defaults (overridable via settings table, see Settings::get())
// ---------------------------------------------------------------------
define('APP_NAME', 'Student Data Comparison System');
define('DEFAULT_LANGUAGE', 'en');
define('DEFAULT_THEME', 'light');
define('DEFAULT_TIMEZONE', 'Asia/Kuala_Lumpur');
define('DEFAULT_MATCH_MODE', 'smart'); // exact | smart

date_default_timezone_set(DEFAULT_TIMEZONE);

// ---------------------------------------------------------------------
// Composer autoload (PhpSpreadsheet, etc.)
// ---------------------------------------------------------------------
if (file_exists(BASE_PATH . '/vendor/autoload.php')) {
    require_once BASE_PATH . '/vendor/autoload.php';
}

// ---------------------------------------------------------------------
// CSRF token helper bootstrap
// ---------------------------------------------------------------------
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
