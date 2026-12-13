<?php
declare(strict_types=1);

namespace RealEstate\Repositories;

/** Lookup lists used by filters and forms. */
final class CatalogRepository
{
    public function types(): array
    {
        return db()->query('SELECT id, name, plural, slug, icon, has_rooms FROM property_types ORDER BY sort_order, name')->fetchAll();
    }

    public function locations(): array
    {
        return db()->query('SELECT id, name, slug, region, image, latitude, longitude FROM locations ORDER BY name')->fetchAll();
    }

    public function amenities(): array
    {
        return db()->query('SELECT id, name FROM amenities ORDER BY name')->fetchAll();
    }

    public function agents(): array
    {
        return db()->query("SELECT a.*, ag.name AS agency_name, ag.slug AS agency_slug,
                (SELECT COUNT(*) FROM listings l WHERE l.agent_id = a.id AND l.status <> 'sold' AND l.moderation = 'approved') AS active_listings
            FROM agents a LEFT JOIN agencies ag ON ag.id = a.agency_id
            ORDER BY a.name")->fetchAll();
    }

    public function agentIds(): array
    {
        return array_map('intval', db()->query('SELECT id FROM agents')->fetchAll(\PDO::FETCH_COLUMN));
    }

    public function idsOf(string $table): array
    {
        $allowed = ['property_types', 'locations', 'agents', 'agencies', 'amenities'];
        if (!in_array($table, $allowed, true)) {
            throw new \InvalidArgumentException('Unknown table');
        }
        return array_map('intval', db()->query("SELECT id FROM {$table}")->fetchAll(\PDO::FETCH_COLUMN));
    }
}
