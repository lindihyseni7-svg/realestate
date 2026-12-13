<?php
declare(strict_types=1);

namespace RealEstate\Repositories;

use RealEstate\Core\Database;
use RealEstate\Core\Paginator;
use RealEstate\Core\Str;

final class ListingRepository
{
    public const SORTS = [
        'newest' => 'l.created_at DESC, l.id DESC',
        'price_asc' => 'l.price ASC, l.id DESC',
        'price_desc' => 'l.price DESC, l.id DESC',
        'area_desc' => 'l.area_m2 DESC, l.id DESC',
        'popular' => 'l.views DESC, l.id DESC',
    ];

    public const SORT_LABELS = [
        'newest' => 'Më të rejat',
        'price_asc' => 'Çmimi: nga më i ulëti',
        'price_desc' => 'Çmimi: nga më i larti',
        'area_desc' => 'Sipërfaqja më e madhe',
        'popular' => 'Më të shikuarat',
    ];

    public const STATUSES = ['available' => 'Në dispozicion', 'reserved' => 'E rezervuar', 'sold' => 'E shitur / dhënë'];
    public const PURPOSES = ['sale' => 'Shitje', 'rent' => 'Qira'];
    public const MODERATION = ['approved' => 'E aprovuar', 'pending' => 'Në pritje', 'rejected' => 'E refuzuar'];

    private const SELECT = 'SELECT l.*, t.name AS type_name, t.plural AS type_plural, t.slug AS type_slug, t.has_rooms,
            loc.name AS location_name, loc.slug AS location_slug, loc.latitude AS location_lat, loc.longitude AS location_lng,
            a.name AS agent_name, a.slug AS agent_slug, ag.name AS agency_name, ag.slug AS agency_slug,
            CONCAT(o.first_name, \' \', o.last_name) AS owner_name,
            (SELECT li.path FROM listing_images li WHERE li.listing_id = l.id ORDER BY li.sort_order, li.id LIMIT 1) AS cover,
            (SELECT COUNT(*) FROM listing_images li2 WHERE li2.listing_id = l.id) AS photo_count
        FROM listings l
        JOIN property_types t ON t.id = l.type_id
        LEFT JOIN agents a ON a.id = l.agent_id
        LEFT JOIN agencies ag ON ag.id = a.agency_id
        LEFT JOIN users o ON o.id = l.owner_id
        LEFT JOIN locations loc ON loc.id = l.location_id';

    /** Conditions every public page applies: published, approved and not sold. */
    private const PUBLIC = "l.status <> 'sold' AND l.moderation = 'approved'";

    /**
     * Public search. Sold listings are hidden; reserved ones stay visible with a badge.
     *
     * @return array{0: array, 1: Paginator}
     */
    public function search(array $filters, string $sort, int $perPage): array
    {
        [$where, $params] = $this->filters($filters, publicOnly: true);
        return $this->paginate($where, $params, self::SORTS[$sort] ?? self::SORTS['newest'], $perPage);
    }

    /** Dashboard list: every status, optional text and status filters. */
    public function adminSearch(array $filters, int $perPage): array
    {
        [$where, $params] = $this->filters($filters, publicOnly: false);
        return $this->paginate($where, $params, 'l.updated_at DESC, l.id DESC', $perPage);
    }

    private function paginate(array $where, array $params, string $order, int $perPage): array
    {
        $whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

        $count = db()->prepare('SELECT COUNT(*) FROM listings l' . $whereSql);
        $count->execute($params);
        $pager = Paginator::fromRequest((int) $count->fetchColumn(), $perPage);

        $stmt = db()->prepare(self::SELECT . $whereSql . " ORDER BY {$order} LIMIT {$pager->perPage} OFFSET {$pager->offset}");
        $stmt->execute($params);

        return [$stmt->fetchAll(), $pager];
    }

    private function filters(array $f, bool $publicOnly): array
    {
        $where = [];
        $params = [];

        if ($publicOnly) {
            $where[] = self::PUBLIC;
        } elseif (!empty($f['status']) && isset(self::STATUSES[$f['status']])) {
            $where[] = 'l.status = :status';
            $params['status'] = $f['status'];
        }
        if (!empty($f['q'])) {
            $where[] = '(l.title LIKE :q1 OR l.address LIKE :q2 OR l.description LIKE :q3)';
            $params['q1'] = $params['q2'] = $params['q3'] = '%' . $f['q'] . '%';
        }
        if (!empty($f['purpose']) && isset(self::PURPOSES[$f['purpose']])) {
            $where[] = 'l.purpose = :purpose';
            $params['purpose'] = $f['purpose'];
        }
        if (!empty($f['type'])) {
            $where[] = 'l.type_id = :type';
            $params['type'] = (int) $f['type'];
        }
        if (!empty($f['location'])) {
            $where[] = 'l.location_id = :location';
            $params['location'] = (int) $f['location'];
        }
        if (!empty($f['min_price'])) {
            $where[] = 'l.price >= :min_price';
            $params['min_price'] = (float) $f['min_price'];
        }
        if (!empty($f['max_price'])) {
            $where[] = 'l.price <= :max_price';
            $params['max_price'] = (float) $f['max_price'];
        }
        if (!empty($f['beds'])) {
            $where[] = 'l.bedrooms >= :beds';
            $params['beds'] = (int) $f['beds'];
        }
        if (!empty($f['min_area'])) {
            $where[] = 'l.area_m2 >= :min_area';
            $params['min_area'] = (int) $f['min_area'];
        }
        if (!empty($f['max_area'])) {
            $where[] = 'l.area_m2 <= :max_area';
            $params['max_area'] = (int) $f['max_area'];
        }
        if (!empty($f['elevator'])) {
            $where[] = 'l.has_elevator = 1';
        }
        if (!empty($f['verified'])) {
            $where[] = 'l.is_verified = 1';
        }
        if (!empty($f['moderation']) && in_array($f['moderation'], ['approved', 'pending', 'rejected'], true)) {
            $where[] = 'l.moderation = :moderation';
            $params['moderation'] = $f['moderation'];
        }
        if (!empty($f['agent'])) {
            $where[] = 'l.agent_id = :agent';
            $params['agent'] = (int) $f['agent'];
        }
        if (!empty($f['agency'])) {
            $where[] = 'l.agent_id IN (SELECT id FROM agents WHERE agency_id = :agency)';
            $params['agency'] = (int) $f['agency'];
        }
        if (!empty($f['owner'])) {
            $where[] = 'l.owner_id = :owner';
            $params['owner'] = (int) $f['owner'];
        }
        if (!empty($f['since'])) {
            $where[] = 'l.created_at > :since';
            $params['since'] = $f['since'];
        }
        if (!empty($f['reduced'])) {
            $where[] = 'EXISTS (SELECT 1 FROM price_history ph WHERE ph.listing_id = l.id AND ph.price > l.price)';
        }

        return [$where, $params];
    }

    public function featured(int $limit = 6): array
    {
        $sql = self::SELECT . " WHERE l.status = 'available' AND l.moderation = 'approved'
            ORDER BY l.is_featured DESC, l.created_at DESC, l.id DESC LIMIT " . (int) $limit;
        return db()->query($sql)->fetchAll();
    }

    public function latest(int $limit = 5, bool $publicOnly = false): array
    {
        $where = $publicOnly ? ' WHERE ' . self::PUBLIC : '';
        return db()->query(self::SELECT . $where . ' ORDER BY l.created_at DESC, l.id DESC LIMIT ' . (int) $limit)->fetchAll();
    }

    public function countPublic(array $filters = []): int
    {
        [$where, $params] = $this->filters($filters, publicOnly: true);
        $stmt = db()->prepare('SELECT COUNT(*) FROM listings l WHERE ' . implode(' AND ', $where));
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    /** A listing page. Hidden listings (pending, rejected, sold) are returned too; the controller decides who may see them. */
    public function findBySlug(string $slug): ?array
    {
        $stmt = db()->prepare(str_replace('a.name AS agent_name', 'a.name AS agent_name, a.email AS agent_email,
            a.phone AS agent_phone, a.title AS agent_title, a.photo AS agent_photo, ag.phone AS agency_phone,
            o.phone AS owner_phone, o.email AS owner_email, o.created_at AS owner_since', self::SELECT)
            . ' WHERE l.slug = ?');
        $stmt->execute([$slug]);
        return $stmt->fetch() ?: null;
    }

    public static function isPublic(array $listing): bool
    {
        return $listing['moderation'] === 'approved' && $listing['status'] !== 'sold';
    }

    /** Asking prices over time, oldest first. */
    public function priceHistory(int $listingId): array
    {
        $stmt = db()->prepare('SELECT price, recorded_at FROM price_history WHERE listing_id = ? ORDER BY recorded_at, id');
        $stmt->execute([$listingId]);
        return $stmt->fetchAll();
    }

    /** Listings whose current price is below the first asking price, for the "price reduced" badge. */
    public function reducedIds(array $ids): array
    {
        $ids = array_values(array_filter(array_map('intval', $ids)));
        if (!$ids) {
            return [];
        }
        $in = implode(',', array_fill(0, count($ids), '?'));
        $stmt = db()->prepare("SELECT l.id FROM listings l WHERE l.id IN ({$in})
            AND EXISTS (SELECT 1 FROM price_history ph WHERE ph.listing_id = l.id AND ph.price > l.price)");
        $stmt->execute($ids);
        return array_map('intval', $stmt->fetchAll(\PDO::FETCH_COLUMN));
    }

    public function find(int $id): ?array
    {
        $stmt = db()->prepare(self::SELECT . ' WHERE l.id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function similar(array $listing, int $limit = 3): array
    {
        $sql = self::SELECT . " WHERE l.id <> :id AND l.status = 'available' AND l.moderation = 'approved' AND l.purpose = :purpose
            ORDER BY (l.type_id = :type) DESC, (l.location_id <=> :location) DESC, ABS(l.price - :price) ASC
            LIMIT " . (int) $limit;
        $stmt = db()->prepare($sql);
        $stmt->execute([
            'id' => $listing['id'],
            'purpose' => $listing['purpose'],
            'type' => $listing['type_id'],
            'location' => $listing['location_id'],
            'price' => $listing['price'],
        ]);
        return $stmt->fetchAll();
    }

    public function images(int $listingId): array
    {
        $stmt = db()->prepare('SELECT id, path FROM listing_images WHERE listing_id = ? ORDER BY sort_order, id');
        $stmt->execute([$listingId]);
        return $stmt->fetchAll();
    }

    public function amenities(int $listingId): array
    {
        $stmt = db()->prepare('SELECT a.id, a.name FROM amenities a
            JOIN amenity_listing al ON al.amenity_id = a.id WHERE al.listing_id = ? ORDER BY a.name');
        $stmt->execute([$listingId]);
        return $stmt->fetchAll();
    }

    public function recordView(int $id): void
    {
        db()->prepare('UPDATE listings SET views = views + 1 WHERE id = ?')->execute([$id]);
        db()->prepare('INSERT INTO listing_daily_views (listing_id, day, views) VALUES (?, CURDATE(), 1)
            ON DUPLICATE KEY UPDATE views = views + 1')->execute([$id]);
    }

    /** Points for the map: every public listing that has coordinates (its own or its area's). */
    public function mapPoints(array $filters = []): array
    {
        [$where, $params] = $this->filters($filters, publicOnly: true);
        $where[] = 'COALESCE(l.latitude, loc.latitude) IS NOT NULL';
        $sql = 'SELECT l.id, l.slug, l.title, l.price, l.purpose, l.area_m2, l.bedrooms, t.name AS type_name, t.slug AS type_slug, loc.name AS location_name,
                COALESCE(l.latitude, loc.latitude) AS lat, COALESCE(l.longitude, loc.longitude) AS lng,
                (SELECT li.path FROM listing_images li WHERE li.listing_id = l.id ORDER BY li.sort_order, li.id LIMIT 1) AS cover
            FROM listings l
            JOIN property_types t ON t.id = l.type_id
            LEFT JOIN locations loc ON loc.id = l.location_id
            WHERE ' . implode(' AND ', $where) . ' LIMIT 500';
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** A user's own listings with the interest each one gets. */
    public function forOwner(int $ownerId): array
    {
        $sql = str_replace(' AS photo_count', ' AS photo_count,
                (SELECT COUNT(*) FROM favorites f WHERE f.listing_id = l.id) AS favorite_count,
                (SELECT COUNT(*) FROM conversations c WHERE c.listing_id = l.id) AS conversation_count', self::SELECT)
            . ' WHERE l.owner_id = ? ORDER BY l.created_at DESC, l.id DESC';
        $stmt = db()->prepare($sql);
        $stmt->execute([$ownerId]);
        return $stmt->fetchAll();
    }

    public function findOwned(int $id, int $ownerId): ?array
    {
        $stmt = db()->prepare(self::SELECT . ' WHERE l.id = ? AND l.owner_id = ?');
        $stmt->execute([$id, $ownerId]);
        return $stmt->fetch() ?: null;
    }

    /** Views per day for one listing (or all listings) over the last N days, zero-filled. */
    public function viewsPerDay(int $days = 14, ?int $listingId = null, ?int $ownerId = null): array
    {
        $sql = 'SELECT d.day, SUM(d.views) AS views FROM listing_daily_views d';
        $params = [$days - 1];
        $where = ' WHERE d.day >= CURDATE() - INTERVAL ? DAY';
        if ($ownerId !== null) {
            $sql .= ' JOIN listings l ON l.id = d.listing_id';
            $where .= ' AND l.owner_id = ?';
            $params[] = $ownerId;
        }
        if ($listingId !== null) {
            $where .= ' AND d.listing_id = ?';
            $params[] = $listingId;
        }
        $stmt = db()->prepare($sql . $where . ' GROUP BY d.day');
        $stmt->execute($params);
        $rows = array_column($stmt->fetchAll(), 'views', 'day');
        $series = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $day = date('Y-m-d', strtotime("-{$i} days"));
            $series[$day] = (int) ($rows[$day] ?? 0);
        }
        return $series;
    }

    public function setModeration(int $id, string $moderation, ?string $note = null): void
    {
        db()->prepare('UPDATE listings SET moderation = ?, moderation_note = ?, updated_at = NOW() WHERE id = ?')
            ->execute([$moderation, $note, $id]);
    }

    public function setFeatured(int $id, bool $featured): void
    {
        db()->prepare('UPDATE listings SET is_featured = ?, updated_at = NOW() WHERE id = ?')->execute([(int) $featured, $id]);
    }

    public function setVerified(int $id, bool $verified): void
    {
        db()->prepare('UPDATE listings SET is_verified = ?, updated_at = NOW() WHERE id = ?')->execute([(int) $verified, $id]);
    }

    /** Every city with its photo, the number of public listings and the cheapest price. */
    public function locationCounts(): array
    {
        return db()->query("SELECT loc.id, loc.name, loc.slug, loc.image, loc.latitude, loc.longitude,
                COUNT(l.id) AS total, SUM(l.purpose = 'sale') AS for_sale, SUM(l.purpose = 'rent') AS for_rent
            FROM locations loc
            LEFT JOIN listings l ON l.location_id = loc.id AND " . self::PUBLIC . "
            GROUP BY loc.id, loc.name, loc.slug, loc.image, loc.latitude, loc.longitude
            ORDER BY total DESC, loc.name")->fetchAll();
    }

    /** Every property type with its public listing count and a photo. */
    public function typeTiles(): array
    {
        return db()->query("SELECT t.id, t.name, t.plural, t.slug, t.icon, COUNT(l.id) AS total,
                (SELECT li.path FROM listing_images li JOIN listings l2 ON l2.id = li.listing_id
                 WHERE l2.type_id = t.id AND l2.status <> 'sold' AND l2.moderation = 'approved'
                 ORDER BY l2.is_featured DESC, l2.views DESC, li.sort_order, li.id LIMIT 1) AS cover
            FROM property_types t
            LEFT JOIN listings l ON l.type_id = t.id AND " . str_replace('l.', 'l.', self::PUBLIC) . "
            GROUP BY t.id, t.name, t.plural, t.slug, t.icon
            ORDER BY t.sort_order, t.name")->fetchAll();
    }

    /** Average asking price per m² by location (sale listings with a known area). */
    public function pricePerSquareMetre(): array
    {
        return db()->query("SELECT loc.id, loc.name, COUNT(*) AS total,
                ROUND(AVG(l.price / l.area_m2)) AS avg_m2, MIN(l.price) AS min_price, MAX(l.price) AS max_price
            FROM listings l JOIN locations loc ON loc.id = l.location_id
            WHERE l.purpose = 'sale' AND l.status <> 'sold' AND l.moderation = 'approved' AND l.area_m2 > 0
            GROUP BY loc.id, loc.name
            ORDER BY avg_m2 DESC")->fetchAll();
    }

    /** Listings by id, in the order given, for the saved-properties page. */
    public function byIds(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), static fn ($id) => $id > 0)));
        if ($ids === []) {
            return [];
        }
        $ids = array_slice($ids, 0, 50);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = db()->prepare(self::SELECT . " WHERE l.id IN ({$placeholders}) AND " . self::PUBLIC);
        $stmt->execute($ids);
        $rows = array_column($stmt->fetchAll(), null, 'id');
        return array_values(array_filter(array_map(static fn ($id) => $rows[$id] ?? null, $ids)));
    }

    public function stats(): array
    {
        return db()->query("SELECT
                COUNT(*) AS total,
                SUM(status = 'available' AND moderation = 'approved') AS available,
                SUM(moderation = 'pending') AS pending,
                SUM(is_verified = 1) AS verified,
                SUM(status = 'reserved') AS reserved,
                SUM(status = 'sold') AS sold,
                COALESCE(SUM(views), 0) AS views,
                COALESCE(AVG(CASE WHEN purpose = 'sale' AND status <> 'sold' THEN price END), 0) AS avg_sale_price
            FROM listings")->fetch();
    }

    public function mostViewed(int $limit = 5): array
    {
        return db()->query(self::SELECT . ' ORDER BY l.views DESC, l.id DESC LIMIT ' . (int) $limit)->fetchAll();
    }

    public function pending(int $limit = 20): array
    {
        return db()->query(self::SELECT . " WHERE l.moderation = 'pending' ORDER BY l.created_at ASC LIMIT " . (int) $limit)->fetchAll();
    }

    public function forAgent(int $agentId, int $limit = 12): array
    {
        $stmt = db()->prepare(self::SELECT . ' WHERE l.agent_id = ? AND ' . self::PUBLIC . ' ORDER BY l.is_featured DESC, l.created_at DESC LIMIT ' . (int) $limit);
        $stmt->execute([$agentId]);
        return $stmt->fetchAll();
    }

    /* ---------- Writes ---------- */

    public function create(array $data, array $amenityIds): int
    {
        return Database::transaction(function (\PDO $pdo) use ($data, $amenityIds): int {
            $data['slug'] = $this->uniqueSlug($data['title']);
            $columns = array_keys($data);
            $sql = 'INSERT INTO listings (' . implode(', ', $columns) . ', created_at, updated_at)
                VALUES (:' . implode(', :', $columns) . ', NOW(), NOW())';
            $pdo->prepare($sql)->execute($data);
            $id = (int) $pdo->lastInsertId();
            $this->syncAmenities($id, $amenityIds);
            $pdo->prepare('INSERT INTO price_history (listing_id, price) VALUES (?, ?)')->execute([$id, $data['price']]);
            return $id;
        });
    }

    public function update(int $id, array $data, array $amenityIds): void
    {
        Database::transaction(function (\PDO $pdo) use ($id, $data, $amenityIds): void {
            $current = $this->find($id);
            if ($current && $current['title'] !== $data['title']) {
                $data['slug'] = $this->uniqueSlug($data['title'], $id);
            }
            $sets = implode(', ', array_map(static fn ($c) => "{$c} = :{$c}", array_keys($data)));
            $data['id'] = $id;
            $pdo->prepare("UPDATE listings SET {$sets}, updated_at = NOW() WHERE id = :id")->execute($data);
            $this->syncAmenities($id, $amenityIds);
            if ($current && isset($data['price']) && (float) $current['price'] !== (float) $data['price']) {
                $pdo->prepare('INSERT INTO price_history (listing_id, price) VALUES (?, ?)')->execute([$id, $data['price']]);
            }
        });
    }

    /** @return string[] image paths that belonged to the listing, so the caller can remove the files */
    public function delete(int $id): array
    {
        $paths = array_column($this->images($id), 'path');
        db()->prepare('DELETE FROM listings WHERE id = ?')->execute([$id]);
        return $paths;
    }

    public function setStatus(int $id, string $status): void
    {
        db()->prepare('UPDATE listings SET status = ?, updated_at = NOW() WHERE id = ?')->execute([$status, $id]);
    }

    public function syncAmenities(int $listingId, array $amenityIds): void
    {
        db()->prepare('DELETE FROM amenity_listing WHERE listing_id = ?')->execute([$listingId]);
        $insert = db()->prepare('INSERT INTO amenity_listing (amenity_id, listing_id) VALUES (?, ?)');
        foreach (array_unique(array_map('intval', $amenityIds)) as $amenityId) {
            if ($amenityId > 0) {
                $insert->execute([$amenityId, $listingId]);
            }
        }
    }

    public function addImage(int $listingId, string $path): void
    {
        $stmt = db()->prepare('SELECT COALESCE(MAX(sort_order), -1) + 1 FROM listing_images WHERE listing_id = ?');
        $stmt->execute([$listingId]);
        db()->prepare('INSERT INTO listing_images (listing_id, path, sort_order) VALUES (?, ?, ?)')
            ->execute([$listingId, $path, (int) $stmt->fetchColumn()]);
    }

    public function findImage(int $listingId, int $imageId): ?array
    {
        $stmt = db()->prepare('SELECT * FROM listing_images WHERE id = ? AND listing_id = ?');
        $stmt->execute([$imageId, $listingId]);
        return $stmt->fetch() ?: null;
    }

    public function deleteImage(int $imageId): void
    {
        db()->prepare('DELETE FROM listing_images WHERE id = ?')->execute([$imageId]);
    }

    /** Moves one photo to the front; the others keep their relative order. */
    public function makeCover(int $listingId, int $imageId): void
    {
        Database::transaction(function (\PDO $pdo) use ($listingId, $imageId): void {
            $ids = array_column($this->images($listingId), 'id');
            $ids = array_merge([$imageId], array_values(array_diff($ids, [$imageId])));
            $stmt = $pdo->prepare('UPDATE listing_images SET sort_order = ? WHERE id = ? AND listing_id = ?');
            foreach ($ids as $position => $id) {
                $stmt->execute([$position, $id, $listingId]);
            }
        });
    }

    private function uniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title);
        $slug = $base;
        $stmt = db()->prepare('SELECT COUNT(*) FROM listings WHERE slug = ? AND id <> ?');
        for ($i = 2; ; $i++) {
            $stmt->execute([$slug, $ignoreId ?? 0]);
            if ((int) $stmt->fetchColumn() === 0) {
                return $slug;
            }
            $slug = $base . '-' . $i;
        }
    }
}
