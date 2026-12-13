<?php
declare(strict_types=1);

namespace RealEstate\Controllers\Admin;

use RealEstate\Core\ImageUploader;
use RealEstate\Core\Validator;
use RealEstate\Repositories\CatalogRepository;
use RealEstate\Repositories\ListingRepository;
use RuntimeException;

final class ListingController
{
    private const MAX_PHOTOS = 12;

    public function index(): void
    {
        require_login();
        $filters = ['q' => mb_substr(input('q'), 0, 80), 'status' => input('status')];
        [$listings, $pager] = (new ListingRepository())->adminSearch($filters, 20);

        view('admin/listings/index', [
            'pageTitle' => 'Listings',
            'listings' => $listings,
            'pager' => $pager,
            'filters' => $filters,
        ], 'layouts/admin');
    }

    public function create(): void
    {
        require_login();
        $this->form(null);
    }

    public function edit(string $id): void
    {
        require_login();
        $listing = (new ListingRepository())->find((int) $id) ?? abort(404);
        $this->form($listing);
    }

    private function form(?array $listing): void
    {
        $repo = new ListingRepository();
        $catalog = new CatalogRepository();
        view('admin/listings/form', [
            'pageTitle' => $listing ? 'Edit listing' : 'New listing',
            'listing' => $listing,
            'images' => $listing ? $repo->images((int) $listing['id']) : [],
            'selectedAmenities' => $listing ? array_column($repo->amenities((int) $listing['id']), 'id') : [],
            'types' => $catalog->types(),
            'locations' => $catalog->locations(),
            'agents' => $catalog->agents(),
            'amenities' => $catalog->amenities(),
        ], 'layouts/admin');
    }

    public function store(): void
    {
        require_admin();
        $data = $this->validate('/admin/listings/new');
        $repo = new ListingRepository();
        $id = $repo->create($data, $this->amenityIds());

        $failed = $this->storePhotos($id, $repo);
        flash($failed ? 'error' : 'success', $failed ?: 'Listing created.');
        redirect('/admin/listings/' . $id);
    }

    public function update(string $id): void
    {
        require_admin();
        $repo = new ListingRepository();
        $repo->find((int) $id) ?? abort(404);
        $data = $this->validate('/admin/listings/' . $id);
        $repo->update((int) $id, $data, $this->amenityIds());

        flash('success', 'Changes saved.');
        redirect('/admin/listings/' . $id);
    }

    public function status(string $id): void
    {
        require_admin();
        $status = input('status');
        if (!isset(ListingRepository::STATUSES[$status])) {
            abort(422);
        }
        (new ListingRepository())->setStatus((int) $id, $status);
        flash('success', 'Status updated.');
        back('/admin/listings');
    }

    public function destroy(string $id): void
    {
        require_admin();
        $repo = new ListingRepository();
        $listing = $repo->find((int) $id) ?? abort(404);
        foreach ($repo->delete((int) $id) as $path) {
            ImageUploader::delete($path);
        }
        flash('success', '"' . $listing['title'] . '" was deleted.');
        redirect('/admin/listings');
    }

    public function uploadPhotos(string $id): void
    {
        require_admin();
        $repo = new ListingRepository();
        $repo->find((int) $id) ?? abort(404);
        $failed = $this->storePhotos((int) $id, $repo);
        flash($failed ? 'error' : 'success', $failed ?: 'Photos uploaded.');
        redirect('/admin/listings/' . $id . '#photos');
    }

    public function coverPhoto(string $id, string $photo): void
    {
        require_admin();
        $repo = new ListingRepository();
        $repo->findImage((int) $id, (int) $photo) ?? abort(404);
        $repo->makeCover((int) $id, (int) $photo);
        flash('success', 'Cover photo changed.');
        redirect('/admin/listings/' . $id . '#photos');
    }

    public function deletePhoto(string $id, string $photo): void
    {
        require_admin();
        $repo = new ListingRepository();
        $image = $repo->findImage((int) $id, (int) $photo) ?? abort(404);
        $repo->deleteImage((int) $image['id']);
        ImageUploader::delete($image['path']);
        flash('success', 'Photo removed.');
        redirect('/admin/listings/' . $id . '#photos');
    }

    /** Saves uploaded photos; returns an error message if any of them were rejected. */
    private function storePhotos(int $listingId, ListingRepository $repo): ?string
    {
        $files = ImageUploader::filesFrom('photos');
        $room = self::MAX_PHOTOS - count($repo->images($listingId));
        if (count($files) > $room) {
            return 'A listing can have at most ' . self::MAX_PHOTOS . ' photos.';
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

    private function amenityIds(): array
    {
        $ids = $_POST['amenities'] ?? [];
        $valid = array_column((new CatalogRepository())->amenities(), 'id');
        return array_values(array_intersect(array_map('intval', is_array($ids) ? $ids : []), array_map('intval', $valid)));
    }

    private function validate(string $returnTo): array
    {
        $catalog = new CatalogRepository();
        $v = Validator::make($_POST, [
            'title' => 'required|min:5|max:160',
            'address' => 'required|max:255',
            'purpose' => 'required|in:' . implode(',', array_keys(ListingRepository::PURPOSES)),
            'status' => 'required|in:' . implode(',', array_keys(ListingRepository::STATUSES)),
            'type_id' => 'required|in:' . implode(',', array_column($catalog->types(), 'id')),
            'location_id' => 'in:' . implode(',', array_column($catalog->locations(), 'id')),
            'agent_id' => 'required|in:' . implode(',', $catalog->agentIds()),
            'price' => 'required|numeric|between:1,99999999',
            'bedrooms' => 'int|between:0,50',
            'bathrooms' => 'int|between:0,50',
            'area_m2' => 'int|between:1,100000',
            'floor' => 'int|between:-5,200',
            'year_built' => 'int|between:1800,' . ((int) date('Y') + 5),
            'description' => 'required|min:30|max:5000',
        ], [
            'type_id' => 'property type', 'location_id' => 'location', 'agent_id' => 'agent',
            'area_m2' => 'Area', 'year_built' => 'Year built',
        ]);

        if ($v->fails()) {
            with_input($v->errors());
            redirect($returnTo);
        }

        $data = $v->validated();
        foreach (['location_id', 'bedrooms', 'bathrooms', 'area_m2', 'floor', 'year_built'] as $key) {
            $data[$key] = $data[$key] === null ? null : (int) $data[$key];
        }
        $data['type_id'] = (int) $data['type_id'];
        $data['agent_id'] = (int) $data['agent_id'];
        $data['price'] = round((float) $data['price'], 2);
        $data['is_featured'] = isset($_POST['is_featured']) ? 1 : 0;
        return $data;
    }
}
