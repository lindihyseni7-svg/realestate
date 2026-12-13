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
    ];

    public const STATUSES = ['available' => 'Available', 'reserved' => 'Reserved', 'sold' => 'Sold / Let'];
    public const PURPOSES = ['sale' => 'For sale', 'rent' => 'For rent'];

    private const SELECT = 'SELECT l.*, t.name AS type_name, loc.name AS location_name,
            a.name AS agent_name,
            (SELECT li.path FROM listing_images li WHERE li.listing_id = l.id ORDER BY li.sort_order, li.id LIMIT 1) AS cover,
            (SELECT COUNT(*) FROM listing_images li2 WHERE li2.listing_id = l.id) AS photo_count
        FROM listings l
        JOIN property_types t ON t.id = l.type_id
        JOIN agents a ON a.id = l.agent_id
        LEFT JOIN locations loc ON loc.id = l.location_id';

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
            $where[] = "l.status <> 'sold'";
        } elseif (!empty($f['status']) && isset(self::STATUSES[$f['status']])) {
            $where[] = 'l.status = :status';
            $params['status'] = $f['status'];
        }
        if (!empty($f['q'])) {
            $where[] = '(l.title LIKE :q1 OR l.address LIKE :q2)';
            $params['q1'] = $params['q2'] = '%' . $f['q'] . '%';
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
        if (!empty($f['agent'])) {
            $where[] = 'l.agent_id = :agent';
            $params['agent'] = (int) $f['agent'];
        }

        return [$where, $params];
    }

    public function featured(int $limit = 6): array
    {
        $sql = self::SELECT . " WHERE l.status = 'available'
            ORDER BY l.is_featured DESC, l.created_at DESC, l.id DESC LIMIT " . (int) $limit;
        return db()->query($sql)->fetchAll();
    }

    public function latest(int $limit = 5): array
    {
        return db()->query(self::SELECT . ' ORDER BY l.created_at DESC, l.id DESC LIMIT ' . (int) $limit)->fetchAll();
    }

    public function findBySlug(string $slug): ?array
    {
        $stmt = db()->prepare(str_replace('a.name AS agent_name', 'a.name AS agent_name, a.email AS agent_email,
            a.phone AS agent_phone, a.agency AS agent_agency, a.bio AS agent_bio, a.photo AS agent_photo', self::SELECT)
            . " WHERE l.slug = ? AND l.status <> 'sold'");
        $stmt->execute([$slug]);
        return $stmt->fetch() ?: null;
    }

    public function find(int $id): ?array
    {
        $stmt = db()->prepare(self::SELECT . ' WHERE l.id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function similar(array $listing, int $limit = 3): array
    {
        $sql = self::SELECT . " WHERE l.id <> :id AND l.status = 'available' AND l.purpose = :purpose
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
    }

    /** Listing counts per location, for the "browse by area" block. */
    public function locationCounts(): array
    {
        return db()->query("SELECT loc.id, loc.name, loc.type, COUNT(l.id) AS total, MIN(l.price) AS from_price
            FROM locations loc
            JOIN listings l ON l.location_id = loc.id AND l.status = 'available' AND l.purpose = 'sale'
            GROUP BY loc.id, loc.name, loc.type
            ORDER BY total DESC, loc.name")->fetchAll();
    }

    public function stats(): array
    {
        return db()->query("SELECT
                COUNT(*) AS total,
                SUM(status = 'available') AS available,
                SUM(status = 'reserved') AS reserved,
                SUM(status = 'sold') AS sold,
                COALESCE(SUM(views), 0) AS views,
                COALESCE(AVG(CASE WHEN purpose = 'sale' AND status <> 'sold' THEN price END), 0) AS avg_sale_price
            FROM listings")->fetch();
    }

    public function mostViewed(int $limit = 5): array
    {
        return db()->query('SELECT id, title, slug, views, status FROM listings ORDER BY views DESC, id DESC LIMIT ' . (int) $limit)->fetchAll();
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
        $insert = db()->prepare('INSERT INTO amenity_listing (amenity_id, listing_id, created_at, updated_at) VALUES (?, ?, NOW(), NOW())');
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
