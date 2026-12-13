<?php
declare(strict_types=1);

namespace RealEstate\Controllers\Account;

use RealEstate\Repositories\CatalogRepository;
use RealEstate\Repositories\SavedSearchRepository;

/** Saved searches: a filter set the user can reopen, with a count of listings added since the last visit. */
final class SearchController
{
    public function index(): void
    {
        $user = require_login();
        $catalog = new CatalogRepository();
        view('account/searches', [
            'pageTitle' => 'Kërkimet e ruajtura',
            'searches' => (new SavedSearchRepository())->forUser($user['id']),
            'types' => array_column($catalog->types(), 'plural', 'id'),
            'locations' => array_column($catalog->locations(), 'name', 'id'),
        ], 'layouts/panel');
    }

    public function store(): void
    {
        $user = require_login();
        $repo = new SavedSearchRepository();
        $filters = SavedSearchRepository::cleanQuery($_POST);
        unset($filters['sort']);
        if ($filters === []) {
            flash('error', 'Zgjidhni të paktën një filtër para se ta ruani kërkimin.');
            back('/properties');
        }
        if ($repo->count($user['id']) >= 20) {
            flash('error', 'Mund të ruani deri në 20 kërkime. Fshini një të vjetër.');
            redirect('/account/searches');
        }
        $name = trim(mb_substr((string) ($_POST['name'] ?? ''), 0, 120));
        $repo->create($user['id'], $name !== '' ? $name : 'Kërkim i ruajtur më ' . date('d.m.Y'), $filters);
        flash('success', 'Kërkimi u ruajt. Pronat e reja që përputhen do t’i shihni te paneli juaj.');
        redirect('/account/searches');
    }

    public function open(string $id): void
    {
        $user = require_login();
        $repo = new SavedSearchRepository();
        $search = $repo->find((int) $id, $user['id']) ?? abort(404);
        $repo->touch((int) $id);
        redirect('/properties?' . $search['query']);
    }

    public function destroy(string $id): void
    {
        $user = require_login();
        (new SavedSearchRepository())->delete((int) $id, $user['id']);
        flash('success', 'Kërkimi u fshi.');
        redirect('/account/searches');
    }
}
