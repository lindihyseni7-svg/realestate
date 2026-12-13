<?php
declare(strict_types=1);

namespace RealEstate\Controllers\Admin;

use RealEstate\Core\ImageUploader;
use RealEstate\Repositories\CatalogRepository;
use RealEstate\Repositories\ListingRepository;
use RealEstate\Services\ListingForm;

final class ListingController
{
    public function index(): void
    {
        require_staff();
        $filters = [
            'q' => mb_substr(input('q'), 0, 80),
            'status' => input('status'),
            'moderation' => input('moderation'),
            'location' => input('location'),
            'owner' => input('owner'),
        ];
        $repo = new ListingRepository();
        [$listings, $pager] = $repo->adminSearch($filters, 20);

        view('admin/listings/index', [
            'pageTitle' => 'Pronat',
            'listings' => $listings,
            'pager' => $pager,
            'filters' => $filters,
            'stats' => $repo->stats(),
            'locations' => (new CatalogRepository())->locations(),
        ], 'layouts/panel');
    }

    public function create(): void
    {
        require_staff();
        $this->form(null);
    }

    public function edit(string $id): void
    {
        require_staff();
        $this->form((new ListingRepository())->find((int) $id) ?? abort(404));
    }

    private function form(?array $listing): void
    {
        view('listings/form', ListingForm::formData($listing) + [
            'pageTitle' => $listing ? 'Ndrysho pronën' : 'Pronë e re',
            'base' => '/admin/listings',
            'admin' => true,
            'agents' => (new CatalogRepository())->agents(),
        ], 'layouts/panel');
    }

    public function store(): void
    {
        require_admin();
        $data = ListingForm::validate('/admin/listings/new', admin: true);
        $data['moderation'] = 'approved';
        $repo = new ListingRepository();
        $id = $repo->create($data, ListingForm::amenityIds());
        $failed = ListingForm::storePhotos($id, $repo);
        flash($failed ? 'error' : 'success', $failed ?: 'Prona u krijua dhe u publikua.');
        redirect('/admin/listings/' . $id);
    }

    public function update(string $id): void
    {
        require_admin();
        $repo = new ListingRepository();
        $repo->find((int) $id) ?? abort(404);
        $data = ListingForm::validate('/admin/listings/' . $id, admin: true);
        $repo->update((int) $id, $data, ListingForm::amenityIds());
        flash('success', 'Ndryshimet u ruajtën.');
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
        flash('success', 'Statusi u ndryshua.');
        back('/admin/listings');
    }

    /** Approve or reject a listing published by a user. A rejection carries a note the owner sees. */
    public function moderate(string $id): void
    {
        require_admin();
        $repo = new ListingRepository();
        $listing = $repo->find((int) $id) ?? abort(404);
        $decision = input('decision');
        if (!in_array($decision, ['approved', 'rejected', 'pending'], true)) {
            abort(422);
        }
        $note = null;
        if ($decision === 'rejected') {
            $note = mb_substr(trim((string) ($_POST['note'] ?? '')), 0, 300);
            if ($note === '') {
                flash('error', 'Shkruani arsyen e refuzimit, që pronari ta dijë çfarë të ndryshojë.');
                back('/admin/listings/' . $id);
            }
        }
        $repo->setModeration((int) $id, $decision, $note);
        flash('success', match ($decision) {
            'approved' => '"' . $listing['title'] . '" u aprovua dhe tani është publike.',
            'rejected' => '"' . $listing['title'] . '" u refuzua.',
            default => '"' . $listing['title'] . '" u kthye në pritje.',
        });
        back('/admin/listings?moderation=pending');
    }

    public function verify(string $id): void
    {
        require_admin();
        $repo = new ListingRepository();
        $listing = $repo->find((int) $id) ?? abort(404);
        $repo->setVerified((int) $id, !(bool) $listing['is_verified']);
        flash('success', $listing['is_verified'] ? 'Shenja "E verifikuar" u hoq.' : 'Prona u shënua si e verifikuar.');
        back('/admin/listings');
    }

    public function feature(string $id): void
    {
        require_admin();
        $repo = new ListingRepository();
        $listing = $repo->find((int) $id) ?? abort(404);
        $repo->setFeatured((int) $id, !(bool) $listing['is_featured']);
        flash('success', $listing['is_featured'] ? 'Prona u hoq nga të përzgjedhurat.' : 'Prona u shtua te të përzgjedhurat në faqen kryesore.');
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
        flash('success', '"' . $listing['title'] . '" u fshi.');
        redirect('/admin/listings');
    }

    public function uploadPhotos(string $id): void
    {
        require_admin();
        $repo = new ListingRepository();
        $repo->find((int) $id) ?? abort(404);
        $failed = ListingForm::storePhotos((int) $id, $repo);
        flash($failed ? 'error' : 'success', $failed ?: 'Fotot u ngarkuan.');
        redirect('/admin/listings/' . $id . '#photos');
    }

    public function coverPhoto(string $id, string $photo): void
    {
        require_admin();
        $repo = new ListingRepository();
        $repo->findImage((int) $id, (int) $photo) ?? abort(404);
        $repo->makeCover((int) $id, (int) $photo);
        flash('success', 'Fotoja kryesore u ndryshua.');
        redirect('/admin/listings/' . $id . '#photos');
    }

    public function deletePhoto(string $id, string $photo): void
    {
        require_admin();
        $repo = new ListingRepository();
        $image = $repo->findImage((int) $id, (int) $photo) ?? abort(404);
        $repo->deleteImage((int) $image['id']);
        ImageUploader::delete($image['path']);
        flash('success', 'Fotoja u hoq.');
        redirect('/admin/listings/' . $id . '#photos');
    }
}
