<?php
declare(strict_types=1);

namespace RealEstate\Repositories;

final class UserRepository
{
    public const ROLES = ['user' => 'Përdorues', 'admin' => 'Administrator', 'viewer' => 'Admin demo (vetëm shikim)'];

    public function find(int $id): ?array
    {
        $stmt = db()->prepare('SELECT * FROM users WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function findByEmail(string $email): ?array
    {
        $stmt = db()->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        return $stmt->fetch() ?: null;
    }

    public function emailTaken(string $email, int $ignoreId = 0): bool
    {
        $stmt = db()->prepare('SELECT COUNT(*) FROM users WHERE email = ? AND id <> ?');
        $stmt->execute([$email, $ignoreId]);
        return (int) $stmt->fetchColumn() > 0;
    }

    public function create(array $data): int
    {
        db()->prepare('INSERT INTO users (first_name, last_name, email, password, phone, city, role, status, created_at, updated_at)
            VALUES (?, ?, ?, ?, ?, ?, \'user\', 1, NOW(), NOW())')
            ->execute([$data['first_name'], $data['last_name'], $data['email'], password_hash($data['password'], PASSWORD_DEFAULT), $data['phone'] ?? null, $data['city'] ?? null]);
        return (int) db()->lastInsertId();
    }

    public function updateProfile(int $id, array $data): void
    {
        db()->prepare('UPDATE users SET first_name = ?, last_name = ?, email = ?, phone = ?, city = ?, bio = ?, updated_at = NOW() WHERE id = ?')
            ->execute([$data['first_name'], $data['last_name'], $data['email'], $data['phone'], $data['city'], $data['bio'], $id]);
    }

    public function updatePassword(int $id, string $password): void
    {
        db()->prepare('UPDATE users SET password = ?, updated_at = NOW() WHERE id = ?')
            ->execute([password_hash($password, PASSWORD_DEFAULT), $id]);
    }

    public function recordLogin(int $id, ?string $rehash): void
    {
        if ($rehash !== null) {
            db()->prepare('UPDATE users SET password = ?, last_login_at = NOW() WHERE id = ?')->execute([$rehash, $id]);
            return;
        }
        db()->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?')->execute([$id]);
    }

    public function delete(int $id): void
    {
        db()->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
    }

    public function setRole(int $id, string $role): void
    {
        db()->prepare('UPDATE users SET role = ?, updated_at = NOW() WHERE id = ?')->execute([$role, $id]);
    }

    public function setStatus(int $id, int $status): void
    {
        db()->prepare('UPDATE users SET status = ?, updated_at = NOW() WHERE id = ?')->execute([$status, $id]);
    }

    /** Admin list with how active each user is. */
    public function search(string $q, string $role, int $perPage): array
    {
        $where = [];
        $params = [];
        if ($q !== '') {
            $where[] = "(u.first_name LIKE :q1 OR u.last_name LIKE :q2 OR u.email LIKE :q3 OR CONCAT(u.first_name, ' ', u.last_name) LIKE :q4)";
            $params['q1'] = $params['q2'] = $params['q3'] = $params['q4'] = '%' . $q . '%';
        }
        if (isset(self::ROLES[$role])) {
            $where[] = 'u.role = :role';
            $params['role'] = $role;
        }
        $whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
        $count = db()->prepare('SELECT COUNT(*) FROM users u' . $whereSql);
        $count->execute($params);
        $pager = \RealEstate\Core\Paginator::fromRequest((int) $count->fetchColumn(), $perPage);
        $stmt = db()->prepare('SELECT u.*,
                (SELECT COUNT(*) FROM listings l WHERE l.owner_id = u.id) AS listing_count,
                (SELECT COUNT(*) FROM favorites f WHERE f.user_id = u.id) AS favorite_count
            FROM users u' . $whereSql . " ORDER BY u.created_at DESC, u.id DESC LIMIT {$pager->perPage} OFFSET {$pager->offset}");
        $stmt->execute($params);
        return [$stmt->fetchAll(), $pager];
    }

    /** Public profile facts shown next to an owner's listing. */
    public function ownerStats(int $id): array
    {
        $stmt = db()->prepare("SELECT COUNT(*) FROM listings WHERE owner_id = ? AND moderation = 'approved' AND status <> 'sold'");
        $stmt->execute([$id]);
        return ['listings' => (int) $stmt->fetchColumn()];
    }
}
