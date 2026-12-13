<?php
declare(strict_types=1);

namespace RealEstate\Controllers;

use PDO;
use Throwable;

/**
 * Deployment check at /_health. Only reachable while debug mode is on
 * (APP_DEBUG=1 or an empty config/debug file), otherwise it is a normal 404.
 * It reads and reports; it never writes to the database and never prints credentials.
 */
final class HealthController
{
    private const TABLES = [
        'users' => ['role', 'status', 'is_protected', 'last_login_at'],
        'locations' => ['slug', 'image', 'latitude', 'longitude'],
        'property_types' => ['plural', 'slug', 'icon', 'has_rooms'],
        'amenities' => [],
        'agencies' => ['slug', 'is_verified'],
        'agents' => ['agency_id', 'slug', 'photo'],
        'listings' => ['slug', 'purpose', 'status', 'moderation', 'moderation_note', 'owner_id', 'agent_id', 'is_verified', 'has_elevator', 'latitude', 'views'],
        'listing_images' => [],
        'amenity_listing' => [],
        'price_history' => [],
        'listing_daily_views' => [],
        'favorites' => [],
        'saved_searches' => [],
        'conversations' => [],
        'messages' => ['read_at'],
        'contacts' => ['agency_id', 'preferred_date', 'status'],
        'reports' => [],
        'password_resets' => [],
        'email_outbox' => [],
        'settings' => [],
        'rate_limits' => ['bucket', 'hits', 'window_started_at'],
    ];

    public function index(): void
    {
        if (!app_debug()) {
            abort(404);
        }

        $checks = [];
        $add = static function (string $label, bool $ok, string $detail = '') use (&$checks): void {
            $checks[] = [$label, $ok, $detail];
        };

        $add('PHP 8.1 or newer', PHP_VERSION_ID >= 80100, PHP_VERSION);
        $add('pdo_mysql extension', extension_loaded('pdo_mysql'));
        $add('Image type detection for uploads', function_exists('getimagesize'));

        $configFile = null;
        foreach (['config/database.php', 'App/database.php'] as $candidate) {
            if (is_file(ROOT_PATH . '/' . $candidate)) {
                $configFile = $candidate;
                break;
            }
        }
        $add('Database config file', $configFile !== null, $configFile ?? 'not found, using local defaults (127.0.0.1 / root)');

        $config = database_config();
        $missingKeys = array_diff(['host', 'database', 'username', 'password'], array_keys($config));
        $add('Config has host, database, username, password', $missingKeys === [], $missingKeys ? 'missing: ' . implode(', ', $missingKeys) : 'host: ' . ($config['host'] ?? '?') . ', database: ' . ($config['database'] ?? '?'));

        $pdo = null;
        try {
            $pdo = db();
            $add('Database connection', true, (string) $pdo->query('SELECT VERSION()')->fetchColumn());
        } catch (Throwable $e) {
            $add('Database connection', false, $e->getMessage());
        }

        if ($pdo) {
            $existing = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
            foreach (self::TABLES as $table => $columns) {
                if (!in_array($table, $existing, true)) {
                    $add("Table {$table}", false, 'missing: import database/install.sql');
                    continue;
                }
                $have = $pdo->query("SHOW COLUMNS FROM `{$table}`")->fetchAll(PDO::FETCH_COLUMN);
                $missing = array_diff($columns, $have);
                $rows = (int) $pdo->query("SELECT COUNT(*) FROM `{$table}`")->fetchColumn();
                $add("Table {$table}", $missing === [], $missing ? 'missing columns: ' . implode(', ', $missing) . ' (import database/install.sql)' : $rows . ' rows');
            }
        }

        foreach (['storage/logs', 'public/uploads/listings'] as $dir) {
            $path = ROOT_PATH . '/' . $dir;
            $add("Writable: {$dir}", is_dir($path) && is_writable($path), is_dir($path) ? '' : 'folder missing');
        }
        $add('Map library (public/vendor/leaflet)', is_file(ROOT_PATH . '/public/vendor/leaflet/leaflet.js'));
        $add('mail() available', function_exists('mail'), 'emails are kept in Email-at in the admin panel either way');
        $add('Listing photos present', count(glob(ROOT_PATH . '/public/images/listings/*.jpg') ?: []) > 0, count(glob(ROOT_PATH . '/public/images/listings/*.jpg') ?: []) . ' files');

        $log = ROOT_PATH . '/storage/logs/app.log';
        $lastError = is_file($log) ? trim((string) tail_lines($log)) : '';

        header('Content-Type: text/html; charset=utf-8');
        echo '<!doctype html><meta charset="utf-8"><meta name="robots" content="noindex"><title>Health check</title>';
        echo '<style>body{font:15px/1.5 system-ui,sans-serif;max-width:900px;margin:40px auto;padding:0 20px;color:#1d1f1e}table{border-collapse:collapse;width:100%}td{padding:8px 10px;border-bottom:1px solid #e4e2dc;vertical-align:top}.ok{color:#1e5b47;font-weight:600}.fail{color:#a3302a;font-weight:600}pre{background:#f5f4f0;padding:12px;white-space:pre-wrap;word-break:break-word}</style>';
        echo '<h1>Health check</h1><p>Delete <code>config/debug</code> when you are done; this page then disappears.</p><table>';
        foreach ($checks as [$label, $ok, $detail]) {
            echo '<tr><td class="' . ($ok ? 'ok">OK' : 'fail">FAIL') . '</td><td>' . e($label) . '</td><td>' . e($detail) . '</td></tr>';
        }
        echo '</table>';
        if ($lastError !== '') {
            echo '<h2>Last errors in storage/logs/app.log</h2><pre>' . e($lastError) . '</pre>';
        }
    }
}

/** Last few lines of a small log file, without shell access. */
function tail_lines(string $file, int $lines = 8): string
{
    $content = @file_get_contents($file, false, null, max(0, (int) filesize($file) - 8000));
    return implode("\n", array_slice(explode("\n", trim((string) $content)), -$lines));
}
