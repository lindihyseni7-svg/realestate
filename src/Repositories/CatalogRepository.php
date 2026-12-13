<?php
declare(strict_types=1);

namespace RealEstate\Repositories;

/** Lookup lists used by filters and forms. */
final class CatalogRepository
{
    public function types(): array
    {
        return db()->query('SELECT id, name FROM property_types ORDER BY name')->fetchAll();
    }

    public function locations(): array
    {
        return db()->query('SELECT id, name, type FROM locations ORDER BY name')->fetchAll();
    }

    public function amenities(): array
    {
        return db()->query('SELECT id, name FROM amenities ORDER BY name')->fetchAll();
    }

    public function agents(): array
    {
        return db()->query('SELECT a.*, (SELECT COUNT(*) FROM listings l WHERE l.agent_id = a.id AND l.status <> \'sold\') AS active_listings
            FROM agents a ORDER BY a.name')->fetchAll();
    }

    public function agentIds(): array
    {
        return array_map('intval', db()->query('SELECT id FROM agents')->fetchAll(\PDO::FETCH_COLUMN));
    }
}
