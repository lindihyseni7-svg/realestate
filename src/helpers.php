<?php
declare(strict_types=1);

use RealEstate\Core\Database;

/* ---------- Environment ---------- */

/**
 * Debug mode shows full error details instead of the friendly error page.
 * Turn it on with APP_DEBUG=1, or temporarily on shared hosting by creating an
 * empty file config/debug (the config folder is not reachable from the web).
 */
function app_debug(): bool
{
    return getenv('APP_DEBUG') === '1' || is_file(ROOT_PATH . '/config/debug');
}

function is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
}

/**
 * Database settings. On hosting they live in config/database.php (or the older
 * App/database.php); both are git-ignored. Locally, environment variables or the
 * XAMPP defaults are used.
 */
function database_config(): array
{
    foreach ([ROOT_PATH . '/config/database.php', ROOT_PATH . '/App/database.php'] as $file) {
        if (is_file($file)) {
            return require $file;
        }
    }

    return [
        'host' => getenv('DB_HOST') ?: '127.0.0.1',
        'port' => (int) (getenv('DB_PORT') ?: 3306),
        'database' => getenv('DB_NAME') ?: 'realestate',
        'username' => getenv('DB_USER') ?: 'root',
        'password' => getenv('DB_PASS') ?: '',
        'charset' => 'utf8mb4',
    ];
}

function db(): PDO
{
    return Database::connection();
}

function log_exception(Throwable $e): void
{
    $dir = ROOT_PATH . '/storage/logs';
    $line = sprintf("[%s] %s: %s in %s:%d\n", date('c'), get_class($e), $e->getMessage(), $e->getFile(), $e->getLine());
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    if (is_dir($dir) && is_writable($dir)) {
        @file_put_contents($dir . '/app.log', $line, FILE_APPEND | LOCK_EX);
    } else {
        error_log(trim($line));
    }
}

/* ---------- URLs and requests ---------- */

function base_path(): string
{
    static $base = null;
    if ($base === null) {
        $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
        $base = rtrim($dir, '/');
    }
    return $base;
}

function url(string $path = ''): string
{
    return base_path() . '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    $file = ROOT_PATH . '/public/' . ltrim($path, '/');
    $version = is_file($file) ? '?v=' . filemtime($file) : '';
    return url('public/' . ltrim($path, '/')) . $version;
}

function upload_url(?string $path): string
{
    if ($path === null || $path === '' || !is_file(ROOT_PATH . '/public/' . ltrim($path, '/'))) {
        return url('public/images/placeholder.svg');
    }
    return url('public/' . ltrim($path, '/'));
}

function request_path(): string
{
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $base = base_path();
    if ($base !== '' && str_starts_with($path, $base)) {
        $path = substr($path, strlen($base));
    }
    $path = '/' . trim(rawurldecode($path), '/');
    return $path === '/index.php' ? '/' : $path;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function redirect(string $path, int $status = 303): never
{
    header('Location: ' . (preg_match('#^https?://#', $path) ? $path : url($path)), true, $status);
    exit;
}

function back(string $fallback = '/'): never
{
    $ref = $_SERVER['HTTP_REFERER'] ?? '';
    $host = $_SERVER['HTTP_HOST'] ?? '';
    if ($ref !== '' && parse_url($ref, PHP_URL_HOST) === $host) {
        header('Location: ' . $ref, true, 303);
        exit;
    }
    redirect($fallback);
}

function client_ip(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

function input(string $key, string $default = ''): string
{
    $value = $_POST[$key] ?? $_GET[$key] ?? $default;
    return is_string($value) ? trim($value) : $default;
}

/* ---------- Output ---------- */

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function view(string $template, array $data = [], ?string $layout = 'layouts/site'): void
{
    extract($data, EXTR_SKIP);
    ob_start();
    require VIEW_PATH . '/' . $template . '.php';
    $content = ob_get_clean();

    if ($layout === null) {
        echo $content;
        return;
    }
    require VIEW_PATH . '/' . $layout . '.php';
}

function partial(string $template, array $data = []): void
{
    extract($data, EXTR_SKIP);
    require VIEW_PATH . '/partials/' . $template . '.php';
}

function render_error(int $status): void
{
    http_response_code($status);
    $title = match ($status) {
        404 => 'Faqja nuk u gjet',
        403 => 'Nuk keni qasje',
        429 => 'Shumë kërkesa',
        default => 'Diçka shkoi keq',
    };
    try {
        view('errors/error', ['status' => $status, 'title' => $title, 'pageTitle' => $title]);
    } catch (Throwable) {
        echo '<h1>' . e($title) . '</h1>';
    }
}

function abort(int $status): never
{
    render_error($status);
    exit;
}

function money(float|string|null $amount, string $purpose = 'sale'): string
{
    $formatted = number_format((float) $amount, 0, ',', '.') . ' €';
    return $purpose === 'rent' ? $formatted . ' / muaj' : $formatted;
}

function number(int|float|string|null $value): string
{
    return number_format((float) $value, 0, ',', '.');
}

function purpose_label(string $purpose): string
{
    return $purpose === 'rent' ? 'Me qira' : 'Në shitje';
}

/** "3 ditë më parë" style relative dates. */
function time_ago(?string $datetime): string
{
    if (!$datetime) {
        return '';
    }
    $seconds = time() - strtotime($datetime);
    return match (true) {
        $seconds < 60 => 'tani',
        $seconds < 3600 => intdiv($seconds, 60) . ' min më parë',
        $seconds < 86400 => intdiv($seconds, 3600) . ' orë më parë',
        $seconds < 172800 => 'dje',
        $seconds < 2592000 => intdiv($seconds, 86400) . ' ditë më parë',
        $seconds < 31536000 => (intdiv($seconds, 2592000) === 1 ? '1 muaj' : intdiv($seconds, 2592000) . ' muaj') . ' më parë',
        default => date('d.m.Y', strtotime($datetime)),
    };
}

function date_sq(?string $datetime, bool $withTime = false): string
{
    if (!$datetime) {
        return '';
    }
    $months = ['jan', 'shk', 'mar', 'pri', 'maj', 'qer', 'kor', 'gus', 'sht', 'tet', 'nën', 'dhj'];
    $ts = strtotime($datetime);
    $out = date('j', $ts) . ' ' . $months[(int) date('n', $ts) - 1] . ' ' . date('Y', $ts);
    return $withTime ? $out . ', ' . date('H:i', $ts) : $out;
}

function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $letters = array_map(static fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)), array_slice($parts, 0, 2));
    return implode('', $letters) ?: '?';
}

/** A person's photo, or their initials when there is no photo file. */
function avatar(string $name, ?string $photo = null, string $class = 'avatar'): string
{
    if ($photo && is_file(ROOT_PATH . '/public/' . ltrim($photo, '/'))) {
        return '<img class="' . e($class) . '" src="' . e(upload_url($photo)) . '" alt="" loading="lazy" width="96" height="96">';
    }
    return '<span class="' . e($class) . '" aria-hidden="true">' . e(initials($name)) . '</span>';
}

function listing_url(array $listing): string
{
    return url('/properties/' . $listing['slug']);
}

/* ---------- Settings and mail ---------- */

function setting(string $name, string $default = ''): string
{
    static $settings = null;
    if ($settings === null) {
        try {
            $settings = array_column(db()->query('SELECT name, value FROM settings')->fetchAll(), 'value', 'name');
        } catch (Throwable) {
            $settings = [];
        }
    }
    return $settings[$name] ?? $default;
}

function site_name(): string
{
    return setting('site_name', 'RealEstate KS');
}

/**
 * Every email the app sends is stored in email_outbox first, then handed to mail().
 * Free hosting often blocks outgoing mail, so the outbox is the record of what was sent.
 */
function send_mail(string $to, string $subject, string $body): bool
{
    $headers = 'From: ' . site_name() . ' <no-reply@' . preg_replace('/[^a-z0-9.\-]/i', '', $_SERVER['HTTP_HOST'] ?? 'localhost') . ">\r\n"
        . "Content-Type: text/plain; charset=UTF-8\r\n";
    $sent = function_exists('mail') && @mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $body, $headers);
    db()->prepare('INSERT INTO email_outbox (recipient, subject, body, sent) VALUES (?, ?, ?, ?)')
        ->execute([$to, $subject, $body, (int) $sent]);
    return $sent;
}

function absolute_url(string $path): string
{
    return (is_https() ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? 'localhost') . url($path);
}

function icon(string $name, string $class = 'icon'): string
{
    static $icons = null;
    $icons ??= require SRC_PATH . '/icons.php';
    if (!isset($icons[$name])) {
        return '';
    }
    return '<svg class="' . e($class) . '" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $icons[$name] . '</svg>';
}

function plural(int $count, string $one, string $many): string
{
    return $count . ' ' . ($count === 1 ? $one : $many);
}

function query_with(array $changes): string
{
    $query = array_filter(array_merge($_GET, $changes), static fn ($v) => $v !== null && $v !== '');
    return $query ? '?' . http_build_query($query) : '';
}

/* ---------- Session: flash, old input, CSRF ---------- */

function flash(string $key, ?string $message = null): ?string
{
    if ($message !== null) {
        $_SESSION['_flash'][$key] = $message;
        return null;
    }
    $value = $_SESSION['_flash'][$key] ?? null;
    unset($_SESSION['_flash'][$key]);
    return $value;
}

function with_input(array $errors): void
{
    $_SESSION['_errors'] = $errors;
    $_SESSION['_old'] = array_map(static fn ($v) => is_string($v) ? $v : $v, $_POST);
    unset($_SESSION['_old']['_token'], $_SESSION['_old']['password']);
}

function errors(): array
{
    static $errors = null;
    if ($errors === null) {
        $errors = $_SESSION['_errors'] ?? [];
        unset($_SESSION['_errors']);
    }
    return $errors;
}

function old(string $key, mixed $default = ''): mixed
{
    static $old = null;
    if ($old === null) {
        $old = $_SESSION['_old'] ?? [];
        unset($_SESSION['_old']);
    }
    return $old[$key] ?? $default;
}

function field_error(string $key): string
{
    $errors = errors();
    return isset($errors[$key]) ? '<p class="field-error">' . e($errors[$key]) . '</p>' : '';
}

function csrf_token(): string
{
    if (empty($_SESSION['_token'])) {
        $_SESSION['_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $token = $_POST['_token'] ?? '';
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        http_response_code(419);
        flash('error', 'Sesioni skadoi. Provoni përsëri.');
        back();
    }
}

/** Hidden field that people never see; bots that fill it are dropped. */
function honeypot_field(): string
{
    return '<div class="hp-field" aria-hidden="true"><label>Website<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>';
}

function honeypot_filled(): bool
{
    return trim((string) ($_POST['website'] ?? '')) !== '';
}

/* ---------- Auth ---------- */

function auth_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function auth_id(): ?int
{
    return isset($_SESSION['user']['id']) ? (int) $_SESSION['user']['id'] : null;
}

function is_admin(): bool
{
    return (auth_user()['role'] ?? null) === 'admin';
}

/** Admins and the read-only demo admin can open the admin panel. */
function is_staff(): bool
{
    return in_array(auth_user()['role'] ?? null, ['admin', 'viewer'], true);
}

function require_login(): array
{
    $user = auth_user();
    if ($user === null) {
        if (!is_post()) {
            $_SESSION['intended'] = request_path() . (($_SERVER['QUERY_STRING'] ?? '') !== '' ? '?' . $_SERVER['QUERY_STRING'] : '');
        }
        flash('error', 'Kyçuni për të vazhduar.');
        redirect('/login');
    }
    return $user;
}

function require_staff(): array
{
    $user = require_login();
    if (!is_staff()) {
        abort(403);
    }
    return $user;
}

/** Write actions in the admin panel need the admin role; the demo admin can only look. */
function require_admin(): array
{
    $user = require_staff();
    if ($user['role'] !== 'admin') {
        flash('error', 'Llogaria demo e administratorit është vetëm për shikim. Ndryshimet janë të çaktivizuara.');
        back('/admin');
    }
    return $user;
}

/** Wraps a fetch() call so it returns JSON instead of a redirect. */
function wants_json(): bool
{
    return str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
}

function json_response(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}
