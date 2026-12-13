<?php
declare(strict_types=1);

namespace RealEstate\Repositories;

final class ReportRepository
{
    public const REASONS = [
        'fake' => 'Shpallje e rreme ose mashtrim',
        'sold' => 'Prona është shitur ose dhënë',
        'wrong_info' => 'Çmim ose të dhëna të gabuara',
        'duplicate' => 'Shpallje e dyfishtë',
        'offensive' => 'Përmbajtje ofenduese',
        'other' => 'Tjetër',
    ];
    public const STATUSES = ['open' => 'E hapur', 'resolved' => 'E zgjidhur', 'dismissed' => 'E hedhur poshtë'];

    public function create(int $listingId, ?int $userId, string $reason, ?string $message): void
    {
        db()->prepare('INSERT INTO reports (listing_id, user_id, reason, message) VALUES (?, ?, ?, ?)')
            ->execute([$listingId, $userId, $reason, $message]);
    }

    public function list(string $status): array
    {
        $where = isset(self::STATUSES[$status]) ? 'WHERE r.status = ?' : '';
        $stmt = db()->prepare("SELECT r.*, l.title AS listing_title, l.slug AS listing_slug, l.moderation, l.status AS listing_status,
                CONCAT(u.first_name, ' ', u.last_name) AS reporter
            FROM reports r JOIN listings l ON l.id = r.listing_id LEFT JOIN users u ON u.id = r.user_id
            {$where} ORDER BY r.status = 'open' DESC, r.created_at DESC LIMIT 200");
        $stmt->execute($where ? [$status] : []);
        return $stmt->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = db()->prepare('SELECT * FROM reports WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function setStatus(int $id, string $status): void
    {
        db()->prepare('UPDATE reports SET status = ?, resolved_at = IF(? = \'open\', NULL, NOW()) WHERE id = ?')->execute([$status, $status, $id]);
    }

    public function openCount(): int
    {
        return (int) db()->query("SELECT COUNT(*) FROM reports WHERE status = 'open'")->fetchColumn();
    }
}
