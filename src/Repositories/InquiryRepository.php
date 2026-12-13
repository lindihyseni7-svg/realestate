<?php
declare(strict_types=1);

namespace RealEstate\Repositories;

use RealEstate\Core\Paginator;

/** Messages sent from the contact page and from listing pages ("request a viewing"). */
final class InquiryRepository
{
    public const STATUSES = [
        'new' => 'E re',
        'contacted' => 'U kontaktua',
        'viewing' => 'Vizitë e caktuar',
        'closed' => 'E mbyllur',
    ];

    public function create(array $data): int
    {
        $sql = 'INSERT INTO contacts (listing_id, agency_id, first_name, last_name, email, phone, preferred_date, department, message, status, created_at, updated_at)
            VALUES (:listing_id, :agency_id, :first_name, :last_name, :email, :phone, :preferred_date, :department, :message, \'new\', NOW(), NOW())';
        db()->prepare($sql)->execute($data);
        return (int) db()->lastInsertId();
    }

    public function page(?string $status, string $q, int $perPage): array
    {
        $where = [];
        $params = [];
        if ($status !== null && isset(self::STATUSES[$status])) {
            $where[] = 'c.status = :status';
            $params['status'] = $status;
        }
        if ($q !== '') {
            $where[] = '(c.email LIKE :q1 OR CONCAT(c.first_name, \' \', c.last_name) LIKE :q2)';
            $params['q1'] = $params['q2'] = '%' . $q . '%';
        }
        $whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

        $count = db()->prepare('SELECT COUNT(*) FROM contacts c' . $whereSql);
        $count->execute($params);
        $pager = Paginator::fromRequest((int) $count->fetchColumn(), $perPage);

        $stmt = db()->prepare('SELECT c.*, l.title AS listing_title, l.slug AS listing_slug, ag.name AS agency_name
            FROM contacts c LEFT JOIN listings l ON l.id = c.listing_id LEFT JOIN agencies ag ON ag.id = c.agency_id' . $whereSql
            . " ORDER BY c.status = 'new' DESC, c.created_at DESC, c.id DESC LIMIT {$pager->perPage} OFFSET {$pager->offset}");
        $stmt->execute($params);

        return [$stmt->fetchAll(), $pager];
    }

    public function find(int $id): ?array
    {
        $stmt = db()->prepare('SELECT c.*, l.title AS listing_title, l.slug AS listing_slug, l.price AS listing_price,
                l.purpose AS listing_purpose, a.name AS agent_name, a.email AS agent_email, ag.name AS agency_name
            FROM contacts c
            LEFT JOIN listings l ON l.id = c.listing_id
            LEFT JOIN agents a ON a.id = l.agent_id
            LEFT JOIN agencies ag ON ag.id = c.agency_id
            WHERE c.id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function updateStatus(int $id, string $status): void
    {
        db()->prepare('UPDATE contacts SET status = ?, updated_at = NOW() WHERE id = ?')->execute([$status, $id]);
    }

    public function delete(int $id): void
    {
        db()->prepare('DELETE FROM contacts WHERE id = ?')->execute([$id]);
    }

    public function countsByStatus(): array
    {
        $counts = array_fill_keys(array_keys(self::STATUSES), 0);
        foreach (db()->query('SELECT status, COUNT(*) AS total FROM contacts GROUP BY status') as $row) {
            $counts[$row['status']] = (int) $row['total'];
        }
        return $counts;
    }

    public function latest(int $limit = 6): array
    {
        return db()->query('SELECT c.id, c.first_name, c.last_name, c.status, c.created_at, l.title AS listing_title
            FROM contacts c LEFT JOIN listings l ON l.id = c.listing_id
            ORDER BY c.created_at DESC, c.id DESC LIMIT ' . (int) $limit)->fetchAll();
    }

    /** Inquiries per day for the last N days, zero-filled, for the dashboard chart. */
    public function perDay(int $days = 14): array
    {
        $stmt = db()->prepare('SELECT DATE(created_at) AS day, COUNT(*) AS total FROM contacts
            WHERE created_at >= CURDATE() - INTERVAL ? DAY GROUP BY DATE(created_at)');
        $stmt->execute([$days - 1]);
        $rows = array_column($stmt->fetchAll(), 'total', 'day');

        $series = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $day = date('Y-m-d', strtotime("-{$i} days"));
            $series[$day] = (int) ($rows[$day] ?? 0);
        }
        return $series;
    }
}
