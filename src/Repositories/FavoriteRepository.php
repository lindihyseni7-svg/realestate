<?php
declare(strict_types=1);

namespace RealEstate\Repositories;

final class FavoriteRepository
{
    /** @return bool true when the listing is now saved, false when it was removed */
    public function toggle(int $userId, int $listingId): bool
    {
        $stmt = db()->prepare('DELETE FROM favorites WHERE user_id = ? AND listing_id = ?');
        $stmt->execute([$userId, $listingId]);
        if ($stmt->rowCount() > 0) {
            return false;
        }
        db()->prepare('INSERT IGNORE INTO favorites (user_id, listing_id) VALUES (?, ?)')->execute([$userId, $listingId]);
        return true;
    }

    /** Adds listings saved in the browser before the user signed in. */
    public function merge(int $userId, array $listingIds): void
    {
        $insert = db()->prepare("INSERT IGNORE INTO favorites (user_id, listing_id)
            SELECT ?, id FROM listings WHERE id = ? AND moderation = 'approved'");
        foreach (array_slice(array_unique(array_map('intval', $listingIds)), 0, 50) as $id) {
            if ($id > 0) {
                $insert->execute([$userId, $id]);
            }
        }
    }

    public function ids(int $userId): array
    {
        $stmt = db()->prepare('SELECT listing_id FROM favorites WHERE user_id = ? ORDER BY created_at DESC');
        $stmt->execute([$userId]);
        return array_map('intval', $stmt->fetchAll(\PDO::FETCH_COLUMN));
    }

    public function count(int $userId): int
    {
        $stmt = db()->prepare('SELECT COUNT(*) FROM favorites WHERE user_id = ?');
        $stmt->execute([$userId]);
        return (int) $stmt->fetchColumn();
    }

    /** How many people saved the listings of one owner, for the owner's overview. */
    public function countForOwner(int $ownerId): int
    {
        $stmt = db()->prepare('SELECT COUNT(*) FROM favorites f JOIN listings l ON l.id = f.listing_id WHERE l.owner_id = ?');
        $stmt->execute([$ownerId]);
        return (int) $stmt->fetchColumn();
    }
}
