<?php
declare(strict_types=1);

namespace RealEstate\Controllers;

use RealEstate\Core\RateLimiter;
use RealEstate\Core\Validator;
use RealEstate\Repositories\AgencyRepository;
use RealEstate\Repositories\AnalyticsRepository;
use RealEstate\Repositories\CatalogRepository;
use RealEstate\Repositories\FavoriteRepository;
use RealEstate\Repositories\InquiryRepository;
use RealEstate\Repositories\ListingRepository;

final class SiteController
{
    public const TOPICS = ['Dua të blej', 'Dua të marr me qira', 'Dua të shes ose jap me qira', 'Bashkëpunim për agjenci', 'Tjetër'];

    public function home(): void
    {
        $listings = new ListingRepository();
        $catalog = new CatalogRepository();
        $featured = $listings->featured(6);
        $latest = $listings->latest(8, publicOnly: true);

        view('pages/home', [
            'featured' => $featured,
            'latest' => $latest,
            'reduced' => $listings->reducedIds(array_merge(array_column($featured, 'id'), array_column($latest, 'id'))),
            'favorites' => auth_id() ? (new FavoriteRepository())->ids(auth_id()) : [],
            'cities' => $listings->locationCounts(),
            'typeTiles' => $listings->typeTiles(),
            'agencies' => array_slice((new AgencyRepository())->all(), 0, 4),
            'types' => $catalog->types(),
            'locations' => $catalog->locations(),
            'points' => $listings->mapPoints(),
            'totals' => (new AnalyticsRepository())->totals(),
        ]);
    }

    public function mortgage(): void
    {
        $price = (int) input('price');
        view('pages/mortgage', [
            'pageTitle' => 'Kalkulatori i kredisë',
            'price' => $price >= 5000 && $price <= 5000000 ? $price : 120000,
            'pricePerM2' => (new ListingRepository())->pricePerSquareMetre(),
        ]);
    }

    public function about(): void
    {
        view('pages/about', [
            'pageTitle' => 'Rreth nesh',
            'totals' => (new AnalyticsRepository())->totals(),
            'cities' => (new ListingRepository())->locationCounts(),
        ]);
    }

    public function contact(): void
    {
        view('pages/contact', ['pageTitle' => 'Kontakt', 'topics' => self::TOPICS]);
    }

    public function sendContact(): void
    {
        if (honeypot_filled()) {
            flash('success', 'Faleminderit, mesazhi u dërgua.');
            redirect('/contact');
        }
        if (!RateLimiter::attempt('contact|' . client_ip(), 5, 3600)) {
            http_response_code(429);
            flash('error', 'Shumë mesazhe nga lidhja juaj. Provoni përsëri pas një ore.');
            with_input([]);
            redirect('/contact');
        }

        $v = Validator::make($_POST, [
            'first_name' => 'required|max:40',
            'last_name' => 'required|max:40',
            'email' => 'required|email|max:190',
            'phone' => 'phone',
            'topic' => 'required|in:' . implode(',', self::TOPICS),
            'message' => 'required|min:10|max:2000',
        ], ['first_name' => 'Emri', 'last_name' => 'Mbiemri', 'email' => 'Email', 'phone' => 'Telefoni', 'topic' => 'Tema', 'message' => 'Mesazhi']);

        if ($v->fails()) {
            with_input($v->errors());
            redirect('/contact');
        }

        $data = $v->validated();
        (new InquiryRepository())->create([
            'listing_id' => null,
            'agency_id' => null,
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'],
            'email' => mb_strtolower($data['email']),
            'phone' => $data['phone'],
            'preferred_date' => null,
            'department' => $data['topic'],
            'message' => $data['message'],
        ]);

        flash('success', 'Faleminderit, ' . $data['first_name'] . '. Zakonisht përgjigjemi brenda një dite pune.');
        redirect('/contact');
    }

    public function legacyListings(): void
    {
        redirect('/properties' . (($_SERVER['QUERY_STRING'] ?? '') !== '' ? '?' . $_SERVER['QUERY_STRING'] : ''), 301);
    }

    public function legacyListing(string $slug): void
    {
        redirect('/properties/' . $slug, 301);
    }

    public function legacyAgents(): void
    {
        redirect('/agencies', 301);
    }

    public function legacyDashboard(): void
    {
        redirect('/account', 301);
    }
}
