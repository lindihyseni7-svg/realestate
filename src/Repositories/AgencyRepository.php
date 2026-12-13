<?php
declare(strict_types=1);

namespace RealEstate\Repositories;

final class AgencyRepository
{
    private const SELECT = "SELECT ag.*, loc.name AS location_name,
            (SELECT COUNT(*) FROM agents a WHERE a.agency_id = ag.id) AS agent_count,
            (SELECT COUNT(*) FROM listings l JOIN agents a2 ON a2.id = l.agent_id
             WHERE a2.agency_id = ag.id AND l.status <> 'sold' AND l.moderation = 'approved') AS listing_count
        FROM agencies ag LEFT JOIN locations loc ON loc.id = ag.location_id";

    public function all(): array
    {
        return db()->query(self::SELECT . ' ORDER BY ag.is_verified DESC, listing_count DESC, ag.name')->fetchAll();
    }

    public function findBySlug(string $slug): ?array
    {
        $stmt = db()->prepare(self::SELECT . ' WHERE ag.slug = ?');
        $stmt->execute([$slug]);
        return $stmt->fetch() ?: null;
    }

    public function agents(int $agencyId): array
    {
        $stmt = db()->prepare("SELECT a.*, (SELECT COUNT(*) FROM listings l WHERE l.agent_id = a.id AND l.status <> 'sold' AND l.moderation = 'approved') AS active_listings
            FROM agents a WHERE a.agency_id = ? ORDER BY a.name");
        $stmt->execute([$agencyId]);
        return $stmt->fetchAll();
    }

    public function findAgent(string $slug): ?array
    {
        $stmt = db()->prepare("SELECT a.*, ag.name AS agency_name, ag.slug AS agency_slug, ag.phone AS agency_phone, ag.address AS agency_address,
                (SELECT COUNT(*) FROM listings l WHERE l.agent_id = a.id AND l.status <> 'sold' AND l.moderation = 'approved') AS active_listings
            FROM agents a LEFT JOIN agencies ag ON ag.id = a.agency_id WHERE a.slug = ?");
        $stmt->execute([$slug]);
        return $stmt->fetch() ?: null;
    }
}
