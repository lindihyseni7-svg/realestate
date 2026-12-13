<?php
declare(strict_types=1);

namespace RealEstate\Controllers;

use RealEstate\Core\RateLimiter;
use RealEstate\Core\Validator;
use RealEstate\Repositories\AgencyRepository;
use RealEstate\Repositories\CatalogRepository;
use RealEstate\Repositories\FavoriteRepository;
use RealEstate\Repositories\InquiryRepository;
use RealEstate\Repositories\ListingRepository;

final class AgencyController
{
    public function index(): void
    {
        view('pages/agencies', [
            'pageTitle' => 'Agjencitë dhe agjentët',
            'agencies' => (new AgencyRepository())->all(),
            'agents' => (new CatalogRepository())->agents(),
        ]);
    }

    public function show(string $slug): void
    {
        $repo = new AgencyRepository();
        $agency = $repo->findBySlug($slug) ?? abort(404);
        [$listings] = (new ListingRepository())->search(['agency' => $agency['id']], 'newest', 12);

        view('pages/agency', [
            'pageTitle' => $agency['name'],
            'agency' => $agency,
            'agents' => $repo->agents((int) $agency['id']),
            'listings' => $listings,
            'favorites' => auth_id() ? (new FavoriteRepository())->ids(auth_id()) : [],
        ]);
    }

    public function agent(string $slug): void
    {
        $agent = (new AgencyRepository())->findAgent($slug) ?? abort(404);
        view('pages/agent', [
            'pageTitle' => $agent['name'],
            'agent' => $agent,
            'listings' => (new ListingRepository())->forAgent((int) $agent['id'], 12),
            'favorites' => auth_id() ? (new FavoriteRepository())->ids(auth_id()) : [],
        ]);
    }

    public function contact(string $slug): void
    {
        $agency = (new AgencyRepository())->findBySlug($slug) ?? abort(404);
        $target = '/agencies/' . $agency['slug'] . '#contact';
        if (honeypot_filled()) {
            flash('success', 'Mesazhi u dërgua.');
            redirect($target);
        }
        if (!RateLimiter::attempt('agency|' . client_ip(), 5, 3600)) {
            flash('error', 'Shumë mesazhe nga lidhja juaj. Provoni përsëri pas një ore.');
            redirect($target);
        }
        $v = Validator::make($_POST, [
            'name' => 'required|max:80',
            'email' => 'required|email|max:190',
            'phone' => 'phone',
            'message' => 'required|min:10|max:2000',
        ], ['name' => 'Emri', 'email' => 'Email', 'phone' => 'Telefoni', 'message' => 'Mesazhi']);
        if ($v->fails()) {
            with_input($v->errors());
            redirect($target);
        }
        $data = $v->validated();
        $parts = preg_split('/\s+/', $data['name'], 2);
        (new InquiryRepository())->create([
            'listing_id' => null,
            'agency_id' => $agency['id'],
            'first_name' => mb_substr($parts[0], 0, 40),
            'last_name' => mb_substr($parts[1] ?? '', 0, 40),
            'email' => mb_strtolower($data['email']),
            'phone' => $data['phone'],
            'preferred_date' => null,
            'department' => 'Mesazh për agjencinë',
            'message' => $data['message'],
        ]);
        flash('success', 'Mesazhi u dërgua te ' . $agency['name'] . '.');
        redirect($target);
    }
}
