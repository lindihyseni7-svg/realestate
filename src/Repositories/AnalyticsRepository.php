<?php
declare(strict_types=1);

namespace RealEstate\Repositories;

/** Figures for the admin overview and analytics pages. */
final class AnalyticsRepository
{
    public function totals(): array
    {
        return db()->query("SELECT
                (SELECT COUNT(*) FROM users WHERE role = 'user') AS users,
                (SELECT COUNT(*) FROM users WHERE role = 'user' AND created_at >= NOW() - INTERVAL 30 DAY) AS new_users,
                (SELECT COUNT(*) FROM listings WHERE moderation = 'approved' AND status <> 'sold') AS live_listings,
                (SELECT COUNT(*) FROM listings WHERE moderation = 'pending') AS pending_listings,
                (SELECT COUNT(*) FROM listings WHERE is_verified = 1 AND moderation = 'approved') AS verified_listings,
                (SELECT COALESCE(SUM(views), 0) FROM listing_daily_views WHERE day >= CURDATE() - INTERVAL 29 DAY) AS views_30,
                (SELECT COUNT(*) FROM messages WHERE created_at >= NOW() - INTERVAL 30 DAY) AS messages_30,
                (SELECT COUNT(*) FROM contacts WHERE status = 'new') AS new_inquiries,
                (SELECT COUNT(*) FROM reports WHERE status = 'open') AS open_reports,
                (SELECT COUNT(*) FROM favorites) AS favorites,
                (SELECT COUNT(*) FROM agencies) AS agencies,
                (SELECT COUNT(*) FROM agents) AS agents")->fetch();
    }

    /** Zero-filled daily series for the last N days from a table's date column. */
    public function daily(string $metric, int $days = 30): array
    {
        $sql = match ($metric) {
            'views' => 'SELECT day AS d, SUM(views) AS n FROM listing_daily_views WHERE day >= CURDATE() - INTERVAL ? DAY GROUP BY day',
            'users' => "SELECT DATE(created_at) AS d, COUNT(*) AS n FROM users WHERE role = 'user' AND created_at >= CURDATE() - INTERVAL ? DAY GROUP BY d",
            'listings' => 'SELECT DATE(created_at) AS d, COUNT(*) AS n FROM listings WHERE created_at >= CURDATE() - INTERVAL ? DAY GROUP BY d',
            'messages' => 'SELECT DATE(created_at) AS d, COUNT(*) AS n FROM messages WHERE created_at >= CURDATE() - INTERVAL ? DAY GROUP BY d',
            'inquiries' => 'SELECT DATE(created_at) AS d, COUNT(*) AS n FROM contacts WHERE created_at >= CURDATE() - INTERVAL ? DAY GROUP BY d',
            default => throw new \InvalidArgumentException('Unknown metric'),
        };
        $stmt = db()->prepare($sql);
        $stmt->execute([$days - 1]);
        $rows = array_column($stmt->fetchAll(), 'n', 'd');
        $series = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $day = date('Y-m-d', strtotime("-{$i} days"));
            $series[$day] = (int) ($rows[$day] ?? 0);
        }
        return $series;
    }

    public function listingsByCity(): array
    {
        return db()->query("SELECT loc.name, COUNT(l.id) AS total,
                SUM(l.purpose = 'sale') AS sale, SUM(l.purpose = 'rent') AS rent,
                ROUND(AVG(CASE WHEN l.purpose = 'sale' AND l.area_m2 > 0 THEN l.price / l.area_m2 END)) AS avg_m2
            FROM locations loc LEFT JOIN listings l ON l.location_id = loc.id AND l.moderation = 'approved' AND l.status <> 'sold'
            GROUP BY loc.id, loc.name ORDER BY total DESC, loc.name")->fetchAll();
    }

    public function listingsByType(): array
    {
        return db()->query("SELECT t.plural AS name, COUNT(l.id) AS total
            FROM property_types t LEFT JOIN listings l ON l.type_id = t.id AND l.moderation = 'approved' AND l.status <> 'sold'
            GROUP BY t.id, t.plural ORDER BY total DESC")->fetchAll();
    }

    public function topListings(int $limit = 8): array
    {
        return db()->query("SELECT l.id, l.title, l.slug, l.price, l.purpose, l.views,
                (SELECT COALESCE(SUM(d.views), 0) FROM listing_daily_views d WHERE d.listing_id = l.id AND d.day >= CURDATE() - INTERVAL 6 DAY) AS views_7,
                (SELECT COUNT(*) FROM favorites f WHERE f.listing_id = l.id) AS favorites,
                (SELECT COUNT(*) FROM contacts c WHERE c.listing_id = l.id) + (SELECT COUNT(*) FROM conversations cv WHERE cv.listing_id = l.id) AS leads
            FROM listings l WHERE l.moderation = 'approved'
            ORDER BY views_7 DESC, l.views DESC LIMIT " . (int) $limit)->fetchAll();
    }

    public function owners(): array
    {
        return db()->query("SELECT
                SUM(owner_id IS NOT NULL) AS private_owners,
                SUM(agent_id IS NOT NULL) AS agents
            FROM listings WHERE moderation = 'approved' AND status <> 'sold'")->fetch();
    }
}
