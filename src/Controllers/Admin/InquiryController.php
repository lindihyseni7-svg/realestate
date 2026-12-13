<?php
declare(strict_types=1);

namespace RealEstate\Controllers\Admin;

use RealEstate\Repositories\InquiryRepository;

final class InquiryController
{
    public function index(): void
    {
        require_staff();
        $repo = new InquiryRepository();
        $status = input('status') ?: null;
        $q = mb_substr(input('q'), 0, 80);
        [$inquiries, $pager] = $repo->page($status, $q, 20);

        view('admin/inquiries/index', [
            'pageTitle' => 'Kërkesat',
            'inquiries' => $inquiries,
            'pager' => $pager,
            'status' => $status,
            'q' => $q,
            'counts' => $repo->countsByStatus(),
        ], 'layouts/panel');
    }

    public function show(string $id): void
    {
        require_staff();
        $inquiry = (new InquiryRepository())->find((int) $id) ?? abort(404);
        view('admin/inquiries/show', ['pageTitle' => 'Kërkesa', 'inquiry' => $inquiry], 'layouts/panel');
    }

    public function status(string $id): void
    {
        require_admin();
        $status = input('status');
        if (!isset(InquiryRepository::STATUSES[$status])) {
            abort(422);
        }
        $repo = new InquiryRepository();
        $repo->find((int) $id) ?? abort(404);
        $repo->updateStatus((int) $id, $status);
        flash('success', 'Statusi u ndryshua në "' . InquiryRepository::STATUSES[$status] . '".');
        back('/admin/inquiries/' . $id);
    }

    public function destroy(string $id): void
    {
        require_admin();
        (new InquiryRepository())->delete((int) $id);
        flash('success', 'Kërkesa u fshi.');
        redirect('/admin/inquiries');
    }
}
