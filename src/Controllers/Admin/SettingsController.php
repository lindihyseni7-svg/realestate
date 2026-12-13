<?php
declare(strict_types=1);

namespace RealEstate\Controllers\Admin;

use RealEstate\Core\Validator;
use RealEstate\Repositories\SettingsRepository;

final class SettingsController
{
    public function edit(): void
    {
        require_staff();
        view('admin/settings', [
            'pageTitle' => 'Cilësimet',
            'settings' => (new SettingsRepository())->all(),
        ], 'layouts/panel');
    }

    public function update(): void
    {
        require_admin();
        $v = Validator::make($_POST, [
            'site_name' => 'required|max:60',
            'contact_email' => 'required|email|max:190',
            'contact_phone' => 'required|phone',
            'contact_address' => 'required|max:190',
            'listings_per_page' => 'required|int|between:6,48',
            'max_photos' => 'required|int|between:1,30',
        ], ['site_name' => 'Emri i platformës', 'contact_email' => 'Email-i', 'contact_phone' => 'Telefoni', 'contact_address' => 'Adresa',
            'listings_per_page' => 'Prona për faqe', 'max_photos' => 'Fotot për pronë']);
        if ($v->fails()) {
            with_input($v->errors());
            redirect('/admin/settings');
        }
        $data = $v->validated();
        $data['moderate_new_listings'] = isset($_POST['moderate_new_listings']) ? '1' : '0';
        (new SettingsRepository())->save($data);
        flash('success', 'Cilësimet u ruajtën.');
        redirect('/admin/settings');
    }

    /** Emails the platform has sent (password resets). Links are hidden from the read-only demo admin. */
    public function outbox(): void
    {
        require_staff();
        view('admin/outbox', [
            'pageTitle' => 'Email-at e dërguar',
            'emails' => (new SettingsRepository())->outbox(),
        ], 'layouts/panel');
    }
}
