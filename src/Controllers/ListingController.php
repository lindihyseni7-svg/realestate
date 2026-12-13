<?php
declare(strict_types=1);

namespace RealEstate\Controllers;

use RealEstate\Core\RateLimiter;
use RealEstate\Core\Validator;
use RealEstate\Repositories\CatalogRepository;
use RealEstate\Repositories\FavoriteRepository;
use RealEstate\Repositories\InquiryRepository;
use RealEstate\Repositories\ListingRepository;
use RealEstate\Repositories\MessageRepository;
use RealEstate\Repositories\ReportRepository;
use RealEstate\Repositories\SavedSearchRepository;
use RealEstate\Repositories\UserRepository;

final class ListingController
{
    public function index(): void
    {
        $filters = SavedSearchRepository::cleanQuery($_GET);
        $sort = $filters['sort'] ?? 'newest';
        unset($filters['sort']);
        if (!isset(ListingRepository::SORTS[$sort])) {
            $sort = 'newest';
        }

        $repo = new ListingRepository();
        $perPage = max(6, min(48, (int) setting('listings_per_page', '12')));
        [$listings, $pager] = $repo->search($filters, $sort, $perPage);
        $catalog = new CatalogRepository();

        view('pages/listings', [
            'pageTitle' => 'Kërko prona',
            'listings' => $listings,
            'reduced' => $repo->reducedIds(array_column($listings, 'id')),
            'favorites' => $this->favoriteIds(),
            'pager' => $pager,
            'filters' => $filters,
            'sort' => $sort,
            'types' => $catalog->types(),
            'locations' => $catalog->locations(),
            'mapPoints' => $repo->mapPoints($filters),
        ]);
    }

    public function map(): void
    {
        $filters = SavedSearchRepository::cleanQuery($_GET);
        unset($filters['sort']);
        $catalog = new CatalogRepository();
        view('pages/map', [
            'pageTitle' => 'Harta e pronave',
            'filters' => $filters,
            'points' => (new ListingRepository())->mapPoints($filters),
            'types' => $catalog->types(),
            'locations' => $catalog->locations(),
        ]);
    }

    public function show(string $slug): void
    {
        $repo = new ListingRepository();
        $listing = $repo->findBySlug($slug) ?? abort(404);
        $isOwner = auth_id() !== null && (int) $listing['owner_id'] === auth_id();

        // Pending, rejected and sold listings are only visible to their owner and to staff.
        if (!ListingRepository::isPublic($listing) && !$isOwner && !is_staff()) {
            abort(404);
        }

        // Count one view per listing per browser session, and never the owner's own visits.
        $seen = $_SESSION['viewed'] ?? [];
        if (!$isOwner && ListingRepository::isPublic($listing) && !in_array($listing['id'], $seen, true)) {
            $repo->recordView((int) $listing['id']);
            $_SESSION['viewed'] = array_slice([...$seen, $listing['id']], -50);
        }

        $conversationId = null;
        if (auth_id() && $listing['owner_id'] && !$isOwner) {
            $conversationId = (new MessageRepository())->findFor((int) $listing['id'], auth_id());
        }

        view('pages/listing', [
            'pageTitle' => $listing['title'],
            'listing' => $listing,
            'isOwner' => $isOwner,
            'images' => $repo->images((int) $listing['id']),
            'amenities' => $repo->amenities((int) $listing['id']),
            'priceHistory' => $repo->priceHistory((int) $listing['id']),
            'similar' => $repo->similar($listing, 3),
            'favorites' => $this->favoriteIds(),
            'conversationId' => $conversationId,
            'ownerStats' => $listing['owner_id'] ? (new UserRepository())->ownerStats((int) $listing['owner_id']) : null,
        ]);
    }

    /** Request to the agent of an agency listing. */
    public function inquire(string $slug): void
    {
        $listing = $this->publicListing($slug);
        $target = '/properties/' . $listing['slug'] . '#contact';

        if (honeypot_filled()) {
            flash('inquiry', 'sent');
            redirect($target);
        }
        if (!RateLimiter::attempt('inquiry|' . client_ip(), 5, 3600)) {
            http_response_code(429);
            with_input(['form' => 'Shumë kërkesa nga lidhja juaj. Provoni përsëri pas një ore.']);
            redirect($target);
        }

        $v = Validator::make($_POST, [
            'name' => 'required|max:80',
            'email' => 'required|email|max:190',
            'phone' => 'phone',
            'preferred_date' => 'date|future',
            'message' => 'required|min:10|max:2000',
        ], ['name' => 'Emri', 'email' => 'Email', 'phone' => 'Telefoni', 'preferred_date' => 'Data e vizitës', 'message' => 'Mesazhi']);

        if ($v->fails()) {
            with_input($v->errors());
            redirect($target);
        }

        $data = $v->validated();
        $parts = preg_split('/\s+/', $data['name'], 2);
        $agencyId = null;
        if ($listing['agent_id']) {
            $stmt = db()->prepare('SELECT agency_id FROM agents WHERE id = ?');
            $stmt->execute([$listing['agent_id']]);
            $agencyId = $stmt->fetchColumn() ?: null;
        }
        (new InquiryRepository())->create([
            'listing_id' => $listing['id'],
            'agency_id' => $agencyId,
            'first_name' => mb_substr($parts[0], 0, 40),
            'last_name' => mb_substr($parts[1] ?? '', 0, 40),
            'email' => mb_strtolower($data['email']),
            'phone' => $data['phone'],
            'preferred_date' => $data['preferred_date'],
            'department' => $data['preferred_date'] ? 'Kërkesë për vizitë' : 'Pyetje për pronën',
            'message' => $data['message'],
        ]);

        flash('inquiry', 'sent');
        redirect($target);
    }

    /** First message to the private owner of a listing; opens a conversation in both inboxes. */
    public function message(string $slug): void
    {
        $user = require_login();
        $listing = $this->publicListing($slug);
        $target = '/properties/' . $listing['slug'] . '#contact';

        if (!$listing['owner_id'] || (int) $listing['owner_id'] === $user['id']) {
            abort(422);
        }
        if (!RateLimiter::attempt('message|' . $user['id'], 20, 3600)) {
            http_response_code(429);
            with_input(['body' => 'Keni dërguar shumë mesazhe. Provoni përsëri pas pak.']);
            redirect($target);
        }
        $body = trim((string) ($_POST['body'] ?? ''));
        if (mb_strlen($body) < 5 || mb_strlen($body) > 2000) {
            with_input(['body' => 'Mesazhi duhet të ketë 5 deri në 2000 karaktere.']);
            redirect($target);
        }

        $id = (new MessageRepository())->start((int) $listing['id'], $user['id'], (int) $listing['owner_id'], $body);
        flash('success', 'Mesazhi u dërgua. Përgjigjen do ta gjeni këtu.');
        redirect('/account/messages/' . $id);
    }

    public function report(string $slug): void
    {
        $listing = $this->publicListing($slug);
        $target = '/properties/' . $listing['slug'];
        if (honeypot_filled()) {
            redirect($target);
        }
        if (!RateLimiter::attempt('report|' . client_ip(), 5, 3600)) {
            flash('error', 'Shumë raportime nga lidhja juaj. Provoni përsëri më vonë.');
            redirect($target);
        }
        $reason = input('reason');
        if (!isset(ReportRepository::REASONS[$reason])) {
            flash('error', 'Zgjidhni arsyen e raportimit.');
            redirect($target . '#report');
        }
        $message = mb_substr(trim((string) ($_POST['message'] ?? '')), 0, 1000);
        (new ReportRepository())->create((int) $listing['id'], auth_id(), $reason, $message !== '' ? $message : null);
        flash('success', 'Faleminderit. Raportimi u dërgua te administratori dhe do të shqyrtohet.');
        redirect($target);
    }

    /** Save or unsave a listing. Answers JSON for fetch() and redirects for plain forms. */
    public function favorite(string $id): void
    {
        if (!auth_id()) {
            if (wants_json()) {
                json_response(['login' => true], 401);
            }
            require_login();
        }
        $listing = (new ListingRepository())->find((int) $id);
        if (!$listing || !ListingRepository::isPublic($listing)) {
            wants_json() ? json_response(['error' => 'not_found'], 404) : abort(404);
        }
        $repo = new FavoriteRepository();
        $saved = $repo->toggle(auth_id(), (int) $id);
        if (wants_json()) {
            json_response(['saved' => $saved, 'count' => $repo->count(auth_id())]);
        }
        flash('success', $saved ? 'Prona u ruajt te të preferuarat.' : 'Prona u hoq nga të preferuarat.');
        back('/properties');
    }

    /** Guests keep favorites in their browser; the page receives the ids in the query string. */
    public function saved(): void
    {
        if (auth_id()) {
            redirect('/account/favorites');
        }
        $ids = array_slice(explode(',', input('ids')), 0, 50);
        view('pages/saved', [
            'pageTitle' => 'Pronat e ruajtura',
            'listings' => (new ListingRepository())->byIds($ids),
            'favorites' => [],
        ]);
    }

    public function compare(): void
    {
        $ids = array_slice(array_filter(explode(',', input('ids')), 'ctype_digit'), 0, 4);
        $repo = new ListingRepository();
        $listings = $repo->byIds($ids);
        $amenities = [];
        foreach ($listings as $l) {
            $amenities[$l['id']] = array_column($repo->amenities((int) $l['id']), 'name');
        }
        view('pages/compare', [
            'pageTitle' => 'Krahaso pronat',
            'listings' => $listings,
            'amenities' => $amenities,
            'allAmenities' => array_values(array_unique(array_merge([], ...array_values($amenities)))),
        ]);
    }

    private function publicListing(string $slug): array
    {
        $listing = (new ListingRepository())->findBySlug($slug);
        if (!$listing || !ListingRepository::isPublic($listing)) {
            abort(404);
        }
        return $listing;
    }

    private function favoriteIds(): array
    {
        return auth_id() ? (new FavoriteRepository())->ids(auth_id()) : [];
    }
}
