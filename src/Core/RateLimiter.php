<?php
declare(strict_types=1);

namespace RealEstate\Core;

/**
 * Fixed-window rate limiter stored in MySQL, so it works on shared hosting
 * without Redis. Buckets are hashed so no raw IPs or emails are stored.
 */
final class RateLimiter
{
    public static function tooManyAttempts(string $key, int $max, int $windowSeconds): bool
    {
        // The window is compared in SQL so PHP and MySQL time zones can't disagree.
        $stmt = db()->prepare('SELECT hits FROM rate_limits WHERE bucket = ? AND window_started_at >= NOW() - INTERVAL ? SECOND');
        $stmt->execute([self::bucket($key), $windowSeconds]);
        $row = $stmt->fetch();
        if (!$row) {
            return false;
        }
        return (int) $row['hits'] >= $max;
    }

    public static function hit(string $key, int $windowSeconds): void
    {
        $sql = 'INSERT INTO rate_limits (bucket, hits, window_started_at) VALUES (:b, 1, NOW())
                ON DUPLICATE KEY UPDATE
                    hits = IF(window_started_at < NOW() - INTERVAL :w SECOND, 1, hits + 1),
                    window_started_at = IF(window_started_at < NOW() - INTERVAL :w2 SECOND, NOW(), window_started_at)';
        db()->prepare($sql)->execute(['b' => self::bucket($key), 'w' => $windowSeconds, 'w2' => $windowSeconds]);
    }

    public static function clear(string $key): void
    {
        db()->prepare('DELETE FROM rate_limits WHERE bucket = ?')->execute([self::bucket($key)]);
    }

    /** Counts one attempt and reports whether the caller is still within the limit. */
    public static function attempt(string $key, int $max, int $windowSeconds): bool
    {
        if (self::tooManyAttempts($key, $max, $windowSeconds)) {
            return false;
        }
        self::hit($key, $windowSeconds);
        return true;
    }

    private static function bucket(string $key): string
    {
        return hash('sha256', $key);
    }
}
