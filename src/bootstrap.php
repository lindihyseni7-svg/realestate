<?php
declare(strict_types=1);

define('ROOT_PATH', dirname(__DIR__));
define('SRC_PATH', __DIR__);
define('VIEW_PATH', __DIR__ . '/Views');

spl_autoload_register(static function (string $class): void {
    $prefix = 'RealEstate\\';
    if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
        return;
    }
    $file = SRC_PATH . '/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

require SRC_PATH . '/helpers.php';

date_default_timezone_set('Europe/Belgrade');
mb_internal_encoding('UTF-8');

if (!app_debug()) {
    ini_set('display_errors', '0');
}

// Turn warnings and notices into exceptions so nothing fails silently.
set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
    if (!(error_reporting() & $severity) || in_array($severity, [E_DEPRECATED, E_USER_DEPRECATED], true)) {
        return false;
    }
    throw new ErrorException($message, 0, $severity, $file, $line);
});

set_exception_handler(static function (Throwable $e): void {
    log_exception($e);
    if (!headers_sent()) {
        http_response_code(500);
    }
    if (app_debug()) {
        echo '<pre style="padding:20px;white-space:pre-wrap">' . e((string) $e) . '</pre>';
        return;
    }
    render_error(500);
});

if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
}

session_name('re_session');
session_set_cookie_params([
    'lifetime' => 0,
    'path' => base_path() === '' ? '/' : base_path() . '/',
    'secure' => is_https(),
    'httponly' => true,
    'samesite' => 'Lax',
]);
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
session_start();
