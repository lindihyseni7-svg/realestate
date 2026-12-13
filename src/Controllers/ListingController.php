<?php
declare(strict_types=1);

namespace RealEstate\Controllers;

use RealEstate\Core\RateLimiter;
use RealEstate\Core\Validator;
use RealEstate\Repositories\CatalogRepository;
use RealEstate\Repositories\InquiryRepository;
use RealEstate\Repositories\ListingRepository;

final class ListingController
{
    private const PER_PAGE = 9;
    private const FILTERS = ['q', 'purpose', 'type', 'location', 'min_price', 'max_price', 'beds', 'agent'];

    public function index(): void
    {
        $filters = [];
        foreach (self::FILTERS as $key) {
            $value = input($key);
            if ($value !== '') {
                $filters[$key] = mb_substr($value, 0, 80);
            }
        }
        $sort = array_key_exists(input('sort'), ListingRepository::SORTS) ? input('sort') : 'newest';

        [$listings, $pager] = (new ListingRepository())->search($filters, $sort, self::PER_PAGE);
        $catalog = new CatalogRepository();

        view('pages/listings', [
            'pageTitle' => 'Properties',
            'listings' => $listings,
            'pager' => $pager,
            'filters' => $filters,
            'sort' => $sort,
            'types' => $catalog->types(),
            'locations' => $catalog->locations(),
            'agents' => $catalog->agents(),
        ]);
    }

    public function show(string $slug): void
    {
        $repo = new ListingRepository();
        $listing = $repo->findBySlug($slug) ?? abort(404);

        // Count one view per listing per browser session.
        $seen = $_SESSION['viewed'] ?? [];
        if (!in_array($listing['id'], $seen, true)) {
            $repo->recordView((int) $listing['id']);
            $_SESSION['viewed'] = array_slice([...$seen, $listing['id']], -50);
        }

        view('pages/listing', [
            'pageTitle' => $listing['title'],
            'listing' => $listing,
            'images' => $repo->images((int) $listing['id']),
            'amenities' => $repo->amenities((int) $listing['id']),
            'similar' => $repo->similar($listing),
        ]);
    }

    public function inquire(string $slug): void
    {
        $listing = (new ListingRepository())->findBySlug($slug) ?? abort(404);
        $target = '/listings/' . $listing['slug'] . '#inquiry';

        if (honeypot_filled()) {
            flash('inquiry', 'sent');
            redirect($target);
        }
        if (!RateLimiter::attempt('inquiry|' . client_ip(), 5, 3600)) {
            http_response_code(429);
            with_input(['form' => 'Too many requests from your connection. Please try again in an hour.']);
            redirect($target);
        }

        $v = Validator::make($_POST, [
            'name' => 'required|max:60',
            'email' => 'required|email|max:255',
            'phone' => 'phone',
            'preferred_date' => 'date|future',
            'message' => 'required|min:10|max:2000',
        ], ['preferred_date' => 'Viewing date']);

        if ($v->fails()) {
            with_input($v->errors());
            redirect($target);
        }

        $data = $v->validated();
        $parts = preg_split('/\s+/', $data['name'], 2);
        (new InquiryRepository())->create([
            'listing_id' => $listing['id'],
            'first_name' => mb_substr($parts[0], 0, 30),
            'last_name' => mb_substr($parts[1] ?? '', 0, 30),
            'email' => $data['email'],
            'phone' => $data['phone'],
            'preferred_date' => $data['preferred_date'],
            'department' => $data['preferred_date'] ? 'Viewing request' : 'Listing question',
            'message' => $data['message'],
        ]);

        flash('inquiry', 'sent');
        redirect($target);
    }
}
