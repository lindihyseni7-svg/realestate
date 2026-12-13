<?php
declare(strict_types=1);

namespace RealEstate\Controllers\Account;

use RealEstate\Repositories\FavoriteRepository;
use RealEstate\Repositories\ListingRepository;
use RealEstate\Repositories\MessageRepository;
use RealEstate\Repositories\SavedSearchRepository;

final class OverviewController
{
    public function index(): void
    {
        $user = require_login();
        $listings = new ListingRepository();
        $messages = new MessageRepository();
        $mine = $listings->forOwner($user['id']);
        $favoriteIds = (new FavoriteRepository())->ids($user['id']);
        $searches = (new SavedSearchRepository())->forUser($user['id']);

        view('account/overview', [
            'pageTitle' => 'Përmbledhje',
            'myListings' => $mine,
            'stats' => [
                'listings' => count($mine),
                'live' => count(array_filter($mine, static fn ($l) => ListingRepository::isPublic($l))),
                'views' => array_sum(array_column($mine, 'views')),
                'saves' => array_sum(array_column($mine, 'favorite_count')),
                'unread' => $messages->unreadCount($user['id']),
                'favorites' => count($favoriteIds),
                'searches' => count($searches),
                'new_matches' => array_sum(array_column($searches, 'new')),
            ],
            'views' => $listings->viewsPerDay(14, null, $user['id']),
            'conversations' => array_slice($messages->inbox($user['id']), 0, 4),
            'favorites' => array_slice($listings->byIds($favoriteIds), 0, 3),
            'searches' => array_slice($searches, 0, 3),
        ], 'layouts/panel');
    }
}
