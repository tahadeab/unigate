<?php
/**
 * Central Configuration Loader
 * Loads environment variables and defines application constants
 */

declare(strict_types=1);

// Load environment variables from .env file when present.
// Real environment variables take precedence over .env values.
$envPath = __DIR__ . '/../../.env';
$env = [];
if (file_exists($envPath)) {
    $parsedEnv = parse_ini_file($envPath, false, INI_SCANNER_TYPED);
    if ($parsedEnv === false) {
        die('ERROR: Failed to parse .env file. Please check syntax.');
    }
    $env = $parsedEnv;
}

// Helper function to get environment variable with default
function env(string $key, $default = null) {
    global $env;
    if (array_key_exists($key, $env)) {
        return $env[$key];
    }
    $value = getenv($key);
    return $value === false ? $default : $value;
}

// Define application constants
define('APP_NAME', env('APP_NAME', 'UniGate'));
define('APP_URL', env('APP_URL', 'http://localhost/UniGate'));
define('APP_ENV', env('APP_ENV', 'local'));
define('APP_DEBUG', filter_var(env('APP_DEBUG', false), FILTER_VALIDATE_BOOLEAN));

// Define paths
define('ROOT_PATH', dirname(__DIR__, 2));
define('APP_PATH', ROOT_PATH . '/app');
define('VIEWS_PATH', ROOT_PATH . '/views');
define('PUBLIC_PATH', ROOT_PATH . '/public');
define('UPLOAD_PATH', ROOT_PATH . '/' . env('UPLOAD_DIR', 'uploads'));
define('LOGS_PATH', ROOT_PATH . '/logs');

// Database configuration
define('DB_HOST', env('DB_HOST', '127.0.0.1'));
define('DB_PORT', env('DB_PORT', 3306));
define('DB_NAME', env('DB_NAME', 'unigate'));
define('DB_USER', env('DB_USER', 'root'));
define('DB_PASS', env('DB_PASS', ''));

// Security
define('BCRYPT_COST', (int)env('BCRYPT_COST', 12));
define('JWT_SECRET', env('JWT_SECRET', 'change-this-secret'));

// Session
define('SESSION_LIFETIME', (int)env('SESSION_LIFETIME', 7200));
define('SESSION_SECURE', env('SESSION_SECURE', false));

// File upload
define('MAX_FILE_SIZE', (int)env('MAX_FILE_SIZE', 10485760)); // 10MB

// Mail configuration
define('MAIL_HOST', env('MAIL_HOST', 'localhost'));
define('MAIL_PORT', (int)env('MAIL_PORT', 1025));
define('MAIL_USER', env('MAIL_USER', ''));
define('MAIL_PASS', env('MAIL_PASS', ''));
define('MAIL_FROM', env('MAIL_FROM', 'no-reply@unigate.local'));

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => SESSION_LIFETIME,
        'path' => '/',
        'domain' => '',
        'secure' => SESSION_SECURE,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

// Set timezone
date_default_timezone_set('Asia/Riyadh');

// Error reporting based on environment
if (APP_DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(0);
    ini_set('display_errors', '0');
}
