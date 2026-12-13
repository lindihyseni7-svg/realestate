<?php
declare(strict_types=1);

namespace RealEstate\Controllers;

use RealEstate\Core\RateLimiter;
use RealEstate\Core\Validator;
use RealEstate\Repositories\CatalogRepository;
use RealEstate\Repositories\InquiryRepository;
use RealEstate\Repositories\ListingRepository;

final class SiteController
{
    public const TOPICS = ['Buying', 'Renting', 'Selling my property', 'Something else'];

    public function home(): void
    {
        $listings = new ListingRepository();
        $catalog = new CatalogRepository();

        view('pages/home', [
            'featured' => $listings->featured(6),
            'areas' => $listings->locationCounts(),
            'agents' => array_slice($catalog->agents(), 0, 4),
            'types' => $catalog->types(),
            'locations' => $catalog->locations(),
            'stats' => $listings->stats(),
        ]);
    }

    public function agents(): void
    {
        view('pages/agents', [
            'pageTitle' => 'Agents',
            'agents' => (new CatalogRepository())->agents(),
        ]);
    }

    public function contact(): void
    {
        view('pages/contact', ['pageTitle' => 'Contact', 'topics' => self::TOPICS]);
    }

    public function sendContact(): void
    {
        if (honeypot_filled()) {
            flash('success', 'Thanks, your message has been sent.');
            redirect('/contact');
        }
        if (!RateLimiter::attempt('contact|' . client_ip(), 5, 3600)) {
            http_response_code(429);
            flash('error', 'Too many messages from your connection. Please try again in an hour.');
            with_input([]);
            redirect('/contact');
        }

        $v = Validator::make($_POST, [
            'first_name' => 'required|max:30',
            'last_name' => 'required|max:30',
            'email' => 'required|email|max:255',
            'phone' => 'phone',
            'topic' => 'required|in:' . implode(',', self::TOPICS),
            'message' => 'required|min:10|max:2000',
        ], ['first_name' => 'First name', 'last_name' => 'Last name', 'topic' => 'topic']);

        if ($v->fails()) {
            with_input($v->errors());
            redirect('/contact');
        }

        $data = $v->validated();
        (new InquiryRepository())->create([
            'listing_id' => null,
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'preferred_date' => null,
            'department' => $data['topic'],
            'message' => $data['message'],
        ]);

        flash('success', 'Thanks, ' . $data['first_name'] . '. We usually reply within one working day.');
        redirect('/contact');
    }

    public function legacyListings(): void
    {
        redirect('/listings', 301);
    }

    public function legacyDashboard(): void
    {
        redirect('/admin', 301);
    }
}
