<?php
declare(strict_types=1);

namespace RealEstate\Controllers\Account;

use RealEstate\Repositories\FavoriteRepository;
use RealEstate\Repositories\ListingRepository;

final class FavoriteController
{
    public function index(): void
    {
        $user = require_login();
        $ids = (new FavoriteRepository())->ids($user['id']);
        $repo = new ListingRepository();
        $listings = $repo->byIds($ids);
        view('account/favorites', [
            'pageTitle' => 'Të preferuarat',
            'listings' => $listings,
            'favorites' => $ids,
            'reduced' => $repo->reducedIds($ids),
        ], 'layouts/panel');
    }
}
