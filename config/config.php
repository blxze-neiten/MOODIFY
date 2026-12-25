<?php
declare(strict_types=1);

/**
 * ==========================================================
 * MOODIFY - MAIN APPLICATION CONFIGURATION
 * The Right Words. The Right Moment. Every Day.
 * ==========================================================
 */

// ==========================================================
// APPLICATION INFORMATION
// ==========================================================

define('APP_NAME', 'MOODIFY');

define(
    'APP_TAGLINE',
    'The Right Words. The Right Moment. Every Day.'
);

define('APP_VERSION', '1.0.0');

define('APP_ENV', 'development');

// ==========================================================
// WEBSITE CONFIGURATION
// ==========================================================

define('BASE_URL', 'http://localhost/moodify');

define('ROOT_PATH', dirname(__DIR__));

// ==========================================================
// TIMEZONE CONFIGURATION
// ==========================================================

date_default_timezone_set('Africa/Nairobi');

// ==========================================================
// ERROR REPORTING
// ==========================================================

if (APP_ENV === 'development') {
    error_reporting(E_ALL);

    ini_set('display_errors', '1');

    ini_set('log_errors', '1');
} else {
    error_reporting(0);

    ini_set('display_errors', '0');

    ini_set('log_errors', '1');
}

// ==========================================================
// SESSION SECURITY
// ==========================================================

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_only_cookies', '1');

    ini_set('session.use_strict_mode', '1');

    ini_set('session.use_trans_sid', '0');

    ini_set('session.cookie_httponly', '1');

    $isSecure = (
        !empty($_SERVER['HTTPS']) &&
        $_SERVER['HTTPS'] !== 'off'
    );

    ini_set(
        'session.cookie_secure',
        $isSecure ? '1' : '0'
    );

    ini_set('session.cookie_samesite', 'Lax');

    session_name('MOODIFY_SESSION');

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/moodify/',
        'domain' => '',
        'secure' => $isSecure,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);

    session_start();
}

// ==========================================================
// APPLICATION CONSTANTS
// ==========================================================

define('MAX_LOGIN_ATTEMPTS', 5);

define('SESSION_TIMEOUT', 1800);

define('PASSWORD_MIN_LENGTH', 8);

define('DEFAULT_THEME', 'light');

define('DEFAULT_LANGUAGE', 'en');

// ==========================================================
// SECURITY HEADERS
// ==========================================================

if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');

    header('X-Frame-Options: SAMEORIGIN');

    header('Referrer-Policy: strict-origin-when-cross-origin');

    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
}

// ==========================================================
// DATABASE CONNECTION
// ==========================================================

require_once __DIR__ . '/database.php';

// ==========================================================
// APPLICATION READY
// ==========================================================
