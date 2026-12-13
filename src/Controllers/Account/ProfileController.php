<?php
declare(strict_types=1);

namespace RealEstate\Controllers\Account;

use RealEstate\Core\Validator;
use RealEstate\Repositories\UserRepository;

final class ProfileController
{
    private const PROTECTED_MESSAGE = 'Kjo është llogari demo e përbashkët, prandaj të dhënat e kyçjes nuk mund të ndryshohen. Krijoni llogarinë tuaj për ta provuar këtë.';

    public function edit(): void
    {
        $user = require_login();
        view('account/profile', [
            'pageTitle' => 'Profili im',
            'profile' => (new UserRepository())->find($user['id']),
        ], 'layouts/panel');
    }

    public function update(): void
    {
        $user = require_login();
        $users = new UserRepository();
        $current = $users->find($user['id']);
        $v = Validator::make($_POST, [
            'first_name' => 'required|max:40',
            'last_name' => 'required|max:40',
            'email' => 'required|email|max:190',
            'phone' => 'phone|max:30',
            'city' => 'max:60',
            'bio' => 'max:400',
        ], ['first_name' => 'Emri', 'last_name' => 'Mbiemri', 'email' => 'Email', 'phone' => 'Telefoni', 'city' => 'Qyteti', 'bio' => 'Rreth jush']);
        $data = $v->validated();
        if ($data['email'] !== null) {
            $data['email'] = mb_strtolower($data['email']);
            if (!isset($v->errors()['email']) && $users->emailTaken($data['email'], $user['id'])) {
                $v->addError('email', 'Ky email përdoret nga një llogari tjetër.');
            }
            if ((int) $current['is_protected'] === 1 && $data['email'] !== $current['email']) {
                $v->addError('email', self::PROTECTED_MESSAGE);
            }
        }
        if ($v->fails()) {
            with_input($v->errors());
            redirect('/account/profile');
        }
        $users->updateProfile($user['id'], $data);
        $_SESSION['user']['name'] = trim($data['first_name'] . ' ' . $data['last_name']);
        $_SESSION['user']['first_name'] = $data['first_name'];
        $_SESSION['user']['email'] = $data['email'];
        flash('success', 'Profili u përditësua.');
        redirect('/account/profile');
    }

    public function settings(): void
    {
        $user = require_login();
        view('account/settings', [
            'pageTitle' => 'Cilësimet e llogarisë',
            'profile' => (new UserRepository())->find($user['id']),
        ], 'layouts/panel');
    }

    public function password(): void
    {
        $user = require_login();
        $users = new UserRepository();
        $current = $users->find($user['id']);
        if ((int) $current['is_protected'] === 1) {
            flash('error', self::PROTECTED_MESSAGE);
            redirect('/account/settings');
        }
        $errors = [];
        if (!password_verify((string) ($_POST['current_password'] ?? ''), $current['password'])) {
            $errors['current_password'] = 'Fjalëkalimi aktual nuk është i saktë.';
        }
        $new = (string) ($_POST['password'] ?? '');
        if (mb_strlen($new) < 8 || mb_strlen($new) > 72) {
            $errors['password'] = 'Fjalëkalimi i ri duhet të ketë 8 deri në 72 karaktere.';
        } elseif (($_POST['password_confirmation'] ?? '') !== $new) {
            $errors['password_confirmation'] = 'Fjalëkalimet nuk përputhen.';
        }
        if ($errors) {
            with_input($errors);
            redirect('/account/settings');
        }
        $users->updatePassword($user['id'], $new);
        session_regenerate_id(true);
        flash('success', 'Fjalëkalimi u ndryshua.');
        redirect('/account/settings');
    }

    public function destroy(): void
    {
        $user = require_login();
        $users = new UserRepository();
        $current = $users->find($user['id']);
        if ((int) $current['is_protected'] === 1 || $current['role'] === 'admin') {
            flash('error', $current['role'] === 'admin' ? 'Llogaria e administratorit nuk mund të fshihet nga këtu.' : self::PROTECTED_MESSAGE);
            redirect('/account/settings');
        }
        if (!password_verify((string) ($_POST['password'] ?? ''), $current['password'])) {
            with_input(['delete_password' => 'Fjalëkalimi nuk është i saktë.']);
            redirect('/account/settings');
        }
        // Listings, photos rows, favorites, searches and conversations go with the account (foreign keys cascade).
        $stmt = db()->prepare('SELECT li.path FROM listing_images li JOIN listings l ON l.id = li.listing_id WHERE l.owner_id = ?');
        $stmt->execute([$user['id']]);
        $paths = $stmt->fetchAll(\PDO::FETCH_COLUMN);
        $users->delete($user['id']);
        foreach ($paths as $path) {
            \RealEstate\Core\ImageUploader::delete($path);
        }
        $_SESSION = [];
        session_regenerate_id(true);
        flash('success', 'Llogaria dhe të gjitha shpalljet tuaja u fshinë.');
        redirect('/');
    }
}
