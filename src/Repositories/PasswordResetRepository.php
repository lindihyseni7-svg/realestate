<?php
declare(strict_types=1);

namespace RealEstate\Repositories;

/** Reset tokens are stored only as SHA-256 hashes and expire after an hour. */
final class PasswordResetRepository
{
    public function create(int $userId): string
    {
        $token = bin2hex(random_bytes(32));
        db()->prepare('DELETE FROM password_resets WHERE user_id = ? OR expires_at < NOW()')->execute([$userId]);
        db()->prepare('INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?, ?, NOW() + INTERVAL 1 HOUR)')
            ->execute([$userId, hash('sha256', $token)]);
        return $token;
    }

    public function findValid(string $token): ?array
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }
        $stmt = db()->prepare('SELECT pr.*, u.email FROM password_resets pr JOIN users u ON u.id = pr.user_id
            WHERE pr.token_hash = ? AND pr.used_at IS NULL AND pr.expires_at > NOW() AND u.status = 1');
        $stmt->execute([hash('sha256', $token)]);
        return $stmt->fetch() ?: null;
    }

    public function markUsed(int $id): void
    {
        db()->prepare('UPDATE password_resets SET used_at = NOW() WHERE id = ?')->execute([$id]);
    }
}
