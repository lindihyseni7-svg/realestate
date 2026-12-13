<?php
declare(strict_types=1);

namespace RealEstate\Controllers\Admin;

use RealEstate\Repositories\InquiryRepository;
use RealEstate\Repositories\ListingRepository;

final class DashboardController
{
    public function index(): void
    {
        require_login();
        $listings = new ListingRepository();
        $inquiries = new InquiryRepository();

        view('admin/dashboard', [
            'pageTitle' => 'Overview',
            'stats' => $listings->stats(),
            'inquiryCounts' => $inquiries->countsByStatus(),
            'latestInquiries' => $inquiries->latest(6),
            'perDay' => $inquiries->perDay(14),
            'mostViewed' => $listings->mostViewed(5),
        ], 'layouts/admin');
    }
}
