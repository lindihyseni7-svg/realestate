<?php
declare(strict_types=1);

namespace RealEstate\Services;

use RealEstate\Core\ImageUploader;
use RealEstate\Core\Validator;
use RealEstate\Repositories\CatalogRepository;
use RealEstate\Repositories\ListingRepository;
use RuntimeException;

/**
 * Validation and photo handling shared by the owner's listing form (/account)
 * and the admin listing form (/admin). Admins also choose the agent and the flags.
 */
final class ListingForm
{
    public static function maxPhotos(): int
    {
        return max(1, min(30, (int) setting('max_photos', '12')));
    }

    public static function validate(string $returnTo, bool $admin): array
    {
        $catalog = new CatalogRepository();
        $rules = [
            'title' => 'required|min:10|max:160',
            'address' => 'required|max:190',
            'purpose' => 'required|in:' . implode(',', array_keys(ListingRepository::PURPOSES)),
            'status' => 'in:' . implode(',', array_keys(ListingRepository::STATUSES)),
            'type_id' => 'required|in:' . implode(',', $catalog->idsOf('property_types')),
            'location_id' => 'required|in:' . implode(',', $catalog->idsOf('locations')),
            'price' => 'required|numeric|between:1,99999999',
            'area_m2' => 'required|int|between:1,1000000',
            'bedrooms' => 'int|between:0,50',
            'bathrooms' => 'int|between:0,50',
            'floor' => 'int|between:-3,100',
            'year_built' => 'int|between:1800,' . ((int) date('Y') + 5),
            'latitude' => 'numeric|between:41.8,43.3',
            'longitude' => 'numeric|between:20,21.9',
            'description' => 'required|min:40|max:5000',
        ];
        if ($admin) {
            $rules['agent_id'] = 'in:' . implode(',', $catalog->agentIds());
        }
        $v = Validator::make($_POST, $rules, [
            'title' => 'Titulli', 'address' => 'Adresa', 'purpose' => 'Qëllimi', 'status' => 'Statusi',
            'type_id' => 'Kategoria', 'location_id' => 'Qyteti', 'price' => 'Çmimi', 'area_m2' => 'Sipërfaqja',
            'bedrooms' => 'Dhomat e gjumit', 'bathrooms' => 'Banjot', 'floor' => 'Kati', 'year_built' => 'Viti i ndërtimit',
            'latitude' => 'Gjerësia gjeografike', 'longitude' => 'Gjatësia gjeografike', 'description' => 'Përshkrimi', 'agent_id' => 'Agjenti',
        ]);
        if ($v->fails()) {
            with_input($v->errors());
            redirect($returnTo);
        }

        $data = $v->validated();
        foreach (['bedrooms', 'bathrooms', 'area_m2', 'floor', 'year_built'] as $key) {
            $data[$key] = $data[$key] === null ? null : (int) $data[$key];
        }
        foreach (['latitude', 'longitude'] as $key) {
            $data[$key] = $data[$key] === null ? null : round((float) $data[$key], 6);
        }
        if ($data['latitude'] === null || $data['longitude'] === null) {
            $data['latitude'] = $data['longitude'] = null;
        }
        $data['type_id'] = (int) $data['type_id'];
        $data['location_id'] = (int) $data['location_id'];
        $data['price'] = round((float) $data['price'], 2);
        $data['status'] ??= 'available';
        $data['has_elevator'] = isset($_POST['has_elevator']) ? 1 : 0;
        if ($admin) {
            $data['agent_id'] = $data['agent_id'] === null ? null : (int) $data['agent_id'];
            $data['is_featured'] = isset($_POST['is_featured']) ? 1 : 0;
            $data['is_verified'] = isset($_POST['is_verified']) ? 1 : 0;
        } else {
            unset($data['agent_id']);
        }
        return $data;
    }

    public static function amenityIds(): array
    {
        $ids = $_POST['amenities'] ?? [];
        $valid = (new CatalogRepository())->idsOf('amenities');
        return array_values(array_intersect(array_map('intval', is_array($ids) ? $ids : []), $valid));
    }

    /** Saves uploaded photos; returns an error message if any of them were rejected. */
    public static function storePhotos(int $listingId, ListingRepository $repo): ?string
    {
        $files = ImageUploader::filesFrom('photos');
        $max = self::maxPhotos();
        $room = $max - count($repo->images($listingId));
        if (count($files) > $room) {
            return "Një shpallje mund të ketë deri në {$max} foto.";
        }
        $errors = [];
        foreach ($files as $file) {
            try {
                $repo->addImage($listingId, ImageUploader::store($file));
            } catch (RuntimeException $e) {
                $errors[] = $file['name'] . ': ' . $e->getMessage();
            }
        }
        return $errors ? implode(' ', $errors) : null;
    }

    public static function formData(?array $listing): array
    {
        $repo = new ListingRepository();
        $catalog = new CatalogRepository();
        return [
            'listing' => $listing,
            'images' => $listing ? $repo->images((int) $listing['id']) : [],
            'selectedAmenities' => $listing ? array_column($repo->amenities((int) $listing['id']), 'id') : [],
            'types' => $catalog->types(),
            'locations' => $catalog->locations(),
            'amenities' => $catalog->amenities(),
            'maxPhotos' => self::maxPhotos(),
        ];
    }
}
