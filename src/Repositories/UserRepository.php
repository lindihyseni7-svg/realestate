<?php
declare(strict_types=1);

namespace RealEstate\Repositories;

final class UserRepository
{
    public function findByEmail(string $email): ?array
    {
        $stmt = db()->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        return $stmt->fetch() ?: null;
    }

    public function recordLogin(int $id, ?string $rehash): void
    {
        if ($rehash !== null) {
            db()->prepare('UPDATE users SET password = ?, last_login_at = NOW() WHERE id = ?')->execute([$rehash, $id]);
            return;
        }
        db()->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?')->execute([$id]);
    }
}
