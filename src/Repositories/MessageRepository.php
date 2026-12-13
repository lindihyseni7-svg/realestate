<?php
declare(strict_types=1);

namespace RealEstate\Repositories;

use RealEstate\Core\Database;

/** Conversations between someone interested in a listing and its owner. */
final class MessageRepository
{
    public function inbox(int $userId): array
    {
        $stmt = db()->prepare("SELECT c.*, l.title AS listing_title, l.slug AS listing_slug, l.price, l.purpose,
                (SELECT li.path FROM listing_images li WHERE li.listing_id = l.id ORDER BY li.sort_order, li.id LIMIT 1) AS cover,
                CASE WHEN c.buyer_id = :me1 THEN CONCAT(o.first_name, ' ', o.last_name) ELSE CONCAT(b.first_name, ' ', b.last_name) END AS other_name,
                (c.buyer_id = :me2) AS i_am_buyer,
                (SELECT m.body FROM messages m WHERE m.conversation_id = c.id ORDER BY m.id DESC LIMIT 1) AS last_body,
                (SELECT m.sender_id FROM messages m WHERE m.conversation_id = c.id ORDER BY m.id DESC LIMIT 1) AS last_sender,
                (SELECT COUNT(*) FROM messages m WHERE m.conversation_id = c.id AND m.sender_id <> :me3 AND m.read_at IS NULL) AS unread
            FROM conversations c
            JOIN listings l ON l.id = c.listing_id
            JOIN users b ON b.id = c.buyer_id
            JOIN users o ON o.id = c.owner_id
            WHERE c.buyer_id = :me4 OR c.owner_id = :me5
            ORDER BY c.updated_at DESC");
        $stmt->execute(['me1' => $userId, 'me2' => $userId, 'me3' => $userId, 'me4' => $userId, 'me5' => $userId]);
        return $stmt->fetchAll();
    }

    public function unreadCount(int $userId): int
    {
        $stmt = db()->prepare('SELECT COUNT(*) FROM messages m JOIN conversations c ON c.id = m.conversation_id
            WHERE (c.buyer_id = ? OR c.owner_id = ?) AND m.sender_id <> ? AND m.read_at IS NULL');
        $stmt->execute([$userId, $userId, $userId]);
        return (int) $stmt->fetchColumn();
    }

    /** A conversation, only if the user takes part in it. */
    public function find(int $id, int $userId): ?array
    {
        $stmt = db()->prepare("SELECT c.*, l.title AS listing_title, l.slug AS listing_slug, l.price, l.purpose, l.address,
                (SELECT li.path FROM listing_images li WHERE li.listing_id = l.id ORDER BY li.sort_order, li.id LIMIT 1) AS cover,
                CONCAT(b.first_name, ' ', b.last_name) AS buyer_name, b.phone AS buyer_phone,
                CONCAT(o.first_name, ' ', o.last_name) AS owner_name, o.phone AS owner_phone
            FROM conversations c
            JOIN listings l ON l.id = c.listing_id
            JOIN users b ON b.id = c.buyer_id
            JOIN users o ON o.id = c.owner_id
            WHERE c.id = ? AND (c.buyer_id = ? OR c.owner_id = ?)");
        $stmt->execute([$id, $userId, $userId]);
        return $stmt->fetch() ?: null;
    }

    public function findFor(int $listingId, int $buyerId): ?int
    {
        $stmt = db()->prepare('SELECT id FROM conversations WHERE listing_id = ? AND buyer_id = ?');
        $stmt->execute([$listingId, $buyerId]);
        $id = $stmt->fetchColumn();
        return $id === false ? null : (int) $id;
    }

    public function messages(int $conversationId): array
    {
        $stmt = db()->prepare('SELECT * FROM messages WHERE conversation_id = ? ORDER BY id');
        $stmt->execute([$conversationId]);
        return $stmt->fetchAll();
    }

    /** Starts a conversation (or reuses the existing one) and adds the first message. */
    public function start(int $listingId, int $buyerId, int $ownerId, string $body): int
    {
        return Database::transaction(function (\PDO $pdo) use ($listingId, $buyerId, $ownerId, $body): int {
            $pdo->prepare('INSERT INTO conversations (listing_id, buyer_id, owner_id) VALUES (?, ?, ?)
                ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id)')->execute([$listingId, $buyerId, $ownerId]);
            $id = (int) $pdo->lastInsertId();
            $this->send($id, $buyerId, $body);
            return $id;
        });
    }

    public function send(int $conversationId, int $senderId, string $body): void
    {
        db()->prepare('INSERT INTO messages (conversation_id, sender_id, body) VALUES (?, ?, ?)')->execute([$conversationId, $senderId, $body]);
        db()->prepare('UPDATE conversations SET updated_at = NOW() WHERE id = ?')->execute([$conversationId]);
    }

    public function markRead(int $conversationId, int $readerId): void
    {
        db()->prepare('UPDATE messages SET read_at = NOW() WHERE conversation_id = ? AND sender_id <> ? AND read_at IS NULL')
            ->execute([$conversationId, $readerId]);
    }

    public function countForOwner(int $ownerId): int
    {
        $stmt = db()->prepare('SELECT COUNT(*) FROM conversations WHERE owner_id = ?');
        $stmt->execute([$ownerId]);
        return (int) $stmt->fetchColumn();
    }
}
