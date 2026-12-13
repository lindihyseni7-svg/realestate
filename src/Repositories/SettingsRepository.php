<?php
declare(strict_types=1);

namespace RealEstate\Repositories;

final class SettingsRepository
{
    public function all(): array
    {
        return array_column(db()->query('SELECT name, value FROM settings')->fetchAll(), 'value', 'name');
    }

    public function save(array $values): void
    {
        $stmt = db()->prepare('INSERT INTO settings (name, value) VALUES (?, ?) ON DUPLICATE KEY UPDATE value = VALUES(value)');
        foreach ($values as $name => $value) {
            $stmt->execute([$name, (string) $value]);
        }
    }

    public function outbox(int $limit = 50): array
    {
        return db()->query('SELECT * FROM email_outbox ORDER BY id DESC LIMIT ' . (int) $limit)->fetchAll();
    }
}
