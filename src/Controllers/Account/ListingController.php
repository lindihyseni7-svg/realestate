<?php
declare(strict_types=1);

namespace RealEstate\Controllers\Account;

use RealEstate\Core\ImageUploader;
use RealEstate\Repositories\ListingRepository;
use RealEstate\Services\ListingForm;

/** A user's own listings: publish, edit, photos, status and delete. */
final class ListingController
{
    public function index(): void
    {
        $user = require_login();
        $repo = new ListingRepository();
        view('account/listings', [
            'pageTitle' => 'Pronat e mia',
            'listings' => $repo->forOwner($user['id']),
        ], 'layouts/panel');
    }

    public function create(): void
    {
        require_login();
        view('listings/form', ListingForm::formData(null) + ['pageTitle' => 'Publiko pronë', 'base' => '/account/listings', 'admin' => false], 'layouts/panel');
    }

    public function edit(string $id): void
    {
        $listing = $this->owned((int) $id);
        view('listings/form', ListingForm::formData($listing) + ['pageTitle' => 'Ndrysho pronën', 'base' => '/account/listings', 'admin' => false], 'layouts/panel');
    }

    public function store(): void
    {
        $user = require_login();
        $data = ListingForm::validate('/account/listings/new', admin: false);
        $data['owner_id'] = $user['id'];
        $data['moderation'] = setting('moderate_new_listings', '1') === '1' && !is_admin() ? 'pending' : 'approved';

        $repo = new ListingRepository();
        $id = $repo->create($data, ListingForm::amenityIds());
        $failed = ListingForm::storePhotos($id, $repo);

        if ($failed) {
            flash('error', $failed);
        } else {
            flash('success', $data['moderation'] === 'pending'
                ? 'Prona u ruajt dhe pret aprovimin e administratorit. Do të shfaqet publikisht sapo të aprovohet.'
                : 'Prona u publikua.');
        }
        redirect('/account/listings/' . $id);
    }

    public function update(string $id): void
    {
        $listing = $this->owned((int) $id);
        $data = ListingForm::validate('/account/listings/' . $id, admin: false);
        // A rejected listing goes back to the queue once the owner fixes it.
        if ($listing['moderation'] === 'rejected') {
            $data['moderation'] = 'pending';
            $data['moderation_note'] = null;
        }
        (new ListingRepository())->update((int) $id, $data, ListingForm::amenityIds());
        flash('success', $listing['moderation'] === 'rejected' ? 'Ndryshimet u ruajtën dhe prona u dërgua përsëri për aprovim.' : 'Ndryshimet u ruajtën.');
        redirect('/account/listings/' . $id);
    }

    public function status(string $id): void
    {
        $this->owned((int) $id);
        $status = input('status');
        if (!isset(ListingRepository::STATUSES[$status])) {
            abort(422);
        }
        (new ListingRepository())->setStatus((int) $id, $status);
        flash('success', 'Statusi u ndryshua në "' . ListingRepository::STATUSES[$status] . '".');
        back('/account/listings');
    }

    public function destroy(string $id): void
    {
        $listing = $this->owned((int) $id);
        foreach ((new ListingRepository())->delete((int) $id) as $path) {
            ImageUploader::delete($path);
        }
        flash('success', '"' . $listing['title'] . '" u fshi.');
        redirect('/account/listings');
    }

    public function uploadPhotos(string $id): void
    {
        $this->owned((int) $id);
        $failed = ListingForm::storePhotos((int) $id, new ListingRepository());
        flash($failed ? 'error' : 'success', $failed ?: 'Fotot u ngarkuan.');
        redirect('/account/listings/' . $id . '#photos');
    }

    public function coverPhoto(string $id, string $photo): void
    {
        $this->owned((int) $id);
        $repo = new ListingRepository();
        $repo->findImage((int) $id, (int) $photo) ?? abort(404);
        $repo->makeCover((int) $id, (int) $photo);
        flash('success', 'Fotoja kryesore u ndryshua.');
        redirect('/account/listings/' . $id . '#photos');
    }

    public function deletePhoto(string $id, string $photo): void
    {
        $this->owned((int) $id);
        $repo = new ListingRepository();
        $image = $repo->findImage((int) $id, (int) $photo) ?? abort(404);
        $repo->deleteImage((int) $image['id']);
        ImageUploader::delete($image['path']);
        flash('success', 'Fotoja u hoq.');
        redirect('/account/listings/' . $id . '#photos');
    }

    /** The listing, if it belongs to the signed-in user; 404 otherwise, so ids of other people's listings reveal nothing. */
    private function owned(int $id): array
    {
        $user = require_login();
        return (new ListingRepository())->findOwned($id, $user['id']) ?? abort(404);
    }
}
