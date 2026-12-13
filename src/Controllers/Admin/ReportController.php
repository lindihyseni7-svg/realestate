<?php
declare(strict_types=1);

namespace RealEstate\Controllers\Admin;

use RealEstate\Repositories\ListingRepository;
use RealEstate\Repositories\ReportRepository;

final class ReportController
{
    public function index(): void
    {
        require_staff();
        $status = input('status', 'open');
        view('admin/reports', [
            'pageTitle' => 'Raportimet',
            'reports' => (new ReportRepository())->list($status),
            'status' => $status,
        ], 'layouts/panel');
    }

    /** Resolve or dismiss a report; resolving can also take the listing off the site. */
    public function status(string $id): void
    {
        require_admin();
        $repo = new ReportRepository();
        $report = $repo->find((int) $id) ?? abort(404);
        $status = input('status');
        if (!isset(ReportRepository::STATUSES[$status])) {
            abort(422);
        }
        $repo->setStatus((int) $id, $status);
        if ($status === 'resolved' && input('hide') === '1') {
            (new ListingRepository())->setModeration((int) $report['listing_id'], 'rejected', 'U hoq pas një raportimi: ' . (ReportRepository::REASONS[$report['reason']] ?? ''));
            flash('success', 'Raportimi u zgjidh dhe shpallja u hoq nga faqja.');
        } else {
            flash('success', 'Raportimi u shënua "' . ReportRepository::STATUSES[$status] . '".');
        }
        back('/admin/reports');
    }
}
