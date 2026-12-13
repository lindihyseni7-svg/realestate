<?php
declare(strict_types=1);

namespace RealEstate\Controllers;

use RealEstate\Core\RateLimiter;
use RealEstate\Repositories\UserRepository;

final class AuthController
{
    // A valid hash for a random string, used when the email is unknown so
    // both paths take the same time and don't reveal which emails exist.
    private const DUMMY_HASH = '$2y$10$A6XpIKIvMkwerr22vpwsaO660eJnAVBJ.SJg9nW4LTdQGvS9vXRQK';

    public function form(): void
    {
        if (auth_user()) {
            redirect('/admin');
        }
        view('pages/login', ['pageTitle' => 'Sign in'], 'layouts/auth');
    }

    public function login(): void
    {
        $email = mb_strtolower(input('email'));
        $password = (string) ($_POST['password'] ?? '');
        $ipKey = 'login-ip|' . client_ip();
        $userKey = 'login|' . $email . '|' . client_ip();

        if (RateLimiter::tooManyAttempts($userKey, 5, 900) || RateLimiter::tooManyAttempts($ipKey, 20, 900)) {
            http_response_code(429);
            with_input(['email' => 'Too many sign-in attempts. Wait 15 minutes and try again.']);
            redirect('/login');
        }

        $users = new UserRepository();
        $user = $email !== '' ? $users->findByEmail($email) : null;
        $valid = password_verify($password, $user['password'] ?? self::DUMMY_HASH);

        if (!$user || !$valid || (int) $user['status'] !== 1) {
            RateLimiter::hit($userKey, 900);
            RateLimiter::hit($ipKey, 900);
            http_response_code(422);
            with_input(['email' => 'These details don\'t match an active account.']);
            redirect('/login');
        }

        RateLimiter::clear($userKey);
        $rehash = password_needs_rehash($user['password'], PASSWORD_DEFAULT) ? password_hash($password, PASSWORD_DEFAULT) : null;
        $users->recordLogin((int) $user['id'], $rehash);

        session_regenerate_id(true);
        unset($_SESSION['_token']);
        $_SESSION['user'] = [
            'id' => (int) $user['id'],
            'name' => trim($user['first_name'] . ' ' . $user['last_name']),
            'email' => $user['email'],
            'role' => $user['role'] ?? 'viewer',
        ];

        $intended = $_SESSION['intended'] ?? '/admin';
        unset($_SESSION['intended']);
        redirect(str_starts_with($intended, '/admin') ? $intended : '/admin');
    }

    public function logout(): void
    {
        $_SESSION = [];
        session_regenerate_id(true);
        redirect('/login');
    }
}
