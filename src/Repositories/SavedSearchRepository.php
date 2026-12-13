<?php
declare(strict_types=1);

namespace RealEstate\Repositories;

final class SavedSearchRepository
{
    /** Filters that may be stored; anything else in the query string is dropped. */
    public const KEYS = ['q', 'purpose', 'type', 'location', 'min_price', 'max_price', 'beds', 'min_area', 'max_area', 'elevator', 'verified', 'reduced', 'sort'];

    public static function cleanQuery(array $input): array
    {
        $clean = [];
        foreach (self::KEYS as $key) {
            $value = $input[$key] ?? '';
            if (is_string($value) && trim($value) !== '') {
                $clean[$key] = mb_substr(trim($value), 0, 80);
            }
        }
        return $clean;
    }

    public function forUser(int $userId): array
    {
        $stmt = db()->prepare('SELECT * FROM saved_searches WHERE user_id = ? ORDER BY created_at DESC');
        $stmt->execute([$userId]);
        $rows = $stmt->fetchAll();
        $listings = new ListingRepository();
        foreach ($rows as &$row) {
            parse_str($row['query'], $filters);
            $row['filters'] = $filters;
            $row['total'] = $listings->countPublic($filters);
            $row['new'] = $listings->countPublic($filters + ['since' => $row['last_seen_at']]);
        }
        return $rows;
    }

    public function count(int $userId): int
    {
        $stmt = db()->prepare('SELECT COUNT(*) FROM saved_searches WHERE user_id = ?');
        $stmt->execute([$userId]);
        return (int) $stmt->fetchColumn();
    }

    public function create(int $userId, string $name, array $filters): void
    {
        db()->prepare('INSERT INTO saved_searches (user_id, name, query) VALUES (?, ?, ?)')
            ->execute([$userId, $name, http_build_query($filters)]);
    }

    public function find(int $id, int $userId): ?array
    {
        $stmt = db()->prepare('SELECT * FROM saved_searches WHERE id = ? AND user_id = ?');
        $stmt->execute([$id, $userId]);
        return $stmt->fetch() ?: null;
    }

    public function touch(int $id): void
    {
        db()->prepare('UPDATE saved_searches SET last_seen_at = NOW() WHERE id = ?')->execute([$id]);
    }

    public function delete(int $id, int $userId): void
    {
        db()->prepare('DELETE FROM saved_searches WHERE id = ? AND user_id = ?')->execute([$id, $userId]);
    }
}
