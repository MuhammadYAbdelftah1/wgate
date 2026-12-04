<?php
/**
 * WGATE Real Estate Portal — config
 * Local: create config.local.php (see config.local.php.example)
 * Hostinger: set DB_* below or in config.local.php on the server
 */
declare(strict_types=1);

define('WGATE_ROOT', __DIR__);

// Defaults (override in config.local.php)
if (!defined('WGATE_URL')) {
    // filled after local file load
}
$__wgate_defaults = [
    'WGATE_URL' => '',
    'DB_HOST' => 'localhost',
    'DB_NAME' => 'uXXXXXX_wgate',
    'DB_USER' => 'uXXXXXX_wgate',
    'DB_PASS' => 'CHANGE_ME',
    'DB_CHARSET' => 'utf8mb4',
    'WGATE_ENV' => 'production',
];

$local = __DIR__ . '/config.local.php';
if (is_file($local)) {
    require $local;
}

foreach ($__wgate_defaults as $key => $value) {
    if (!defined($key)) {
        define($key, $value);
    }
}

define('SITE_NAME_AR', 'بوابة الزقازيق العقارية');
define('SITE_NAME_EN', 'WGATE Real Estate');
define('SITE_TAGLINE_AR', 'اعرف قبل ما تقرر');
define('SITE_TAGLINE_EN', 'Know before you decide');

define('UPLOAD_DIR', WGATE_ROOT . '/assets/uploads');
define('UPLOAD_URL', WGATE_URL . '/assets/uploads');
define('MAX_UPLOAD_MB', 5);

define('SESSION_NAME', 'wgate_session');
define('DEFAULT_LANG', 'ar');

date_default_timezone_set('Africa/Cairo');

if (session_status() === PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

// Block install.php outside local after first setup (soft guard via flag file)
define('WGATE_INSTALLED_FLAG', WGATE_ROOT . '/storage/.installed');
