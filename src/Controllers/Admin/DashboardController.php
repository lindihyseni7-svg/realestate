<?php
declare(strict_types=1);

namespace RealEstate\Controllers\Admin;

use RealEstate\Repositories\AnalyticsRepository;
use RealEstate\Repositories\InquiryRepository;
use RealEstate\Repositories\ListingRepository;
use RealEstate\Repositories\ReportRepository;

final class DashboardController
{
    public function index(): void
    {
        require_staff();
        $analytics = new AnalyticsRepository();

        view('admin/dashboard', [
            'pageTitle' => 'Paneli i administratorit',
            'totals' => $analytics->totals(),
            'views' => $analytics->daily('views', 14),
            'pending' => (new ListingRepository())->pending(6),
            'reports' => array_slice((new ReportRepository())->list('open'), 0, 5),
            'latestInquiries' => (new InquiryRepository())->latest(5),
            'topListings' => $analytics->topListings(5),
        ], 'layouts/panel');
    }

    public function analytics(): void
    {
        require_staff();
        $analytics = new AnalyticsRepository();
        $days = in_array((int) input('days'), [7, 30, 90], true) ? (int) input('days') : 30;

        view('admin/analytics', [
            'pageTitle' => 'Analitika',
            'days' => $days,
            'totals' => $analytics->totals(),
            'series' => [
                'views' => $analytics->daily('views', $days),
                'users' => $analytics->daily('users', $days),
                'listings' => $analytics->daily('listings', $days),
                'messages' => $analytics->daily('messages', $days),
                'inquiries' => $analytics->daily('inquiries', $days),
            ],
            'byCity' => $analytics->listingsByCity(),
            'byType' => $analytics->listingsByType(),
            'topListings' => $analytics->topListings(10),
            'owners' => $analytics->owners(),
        ], 'layouts/panel');
    }
}
