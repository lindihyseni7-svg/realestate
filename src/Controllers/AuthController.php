<?php
declare(strict_types=1);

namespace RealEstate\Controllers;

use RealEstate\Core\RateLimiter;
use RealEstate\Core\Validator;
use RealEstate\Repositories\FavoriteRepository;
use RealEstate\Repositories\PasswordResetRepository;
use RealEstate\Repositories\UserRepository;

final class AuthController
{
    // A valid hash for a random string, used when the email is unknown so
    // both paths take the same time and don't reveal which emails exist.
    private const DUMMY_HASH = '$2y$10$A6XpIKIvMkwerr22vpwsaO660eJnAVBJ.SJg9nW4LTdQGvS9vXRQK';

    public function form(): void
    {
        if (auth_user()) {
            redirect(is_staff() ? '/admin' : '/account');
        }
        view('pages/auth/login', ['pageTitle' => 'Kyçu'], 'layouts/auth');
    }

    public function login(): void
    {
        $email = mb_strtolower(input('email'));
        $password = (string) ($_POST['password'] ?? '');
        $ipKey = 'login-ip|' . client_ip();
        $userKey = 'login|' . $email . '|' . client_ip();

        if (RateLimiter::tooManyAttempts($userKey, 5, 900) || RateLimiter::tooManyAttempts($ipKey, 20, 900)) {
            http_response_code(429);
            with_input(['email' => 'Shumë përpjekje të pasuksesshme. Prisni 15 minuta dhe provoni përsëri.']);
            redirect('/login');
        }

        $users = new UserRepository();
        $user = $email !== '' ? $users->findByEmail($email) : null;
        $valid = password_verify($password, $user['password'] ?? self::DUMMY_HASH);

        if (!$user || !$valid || (int) $user['status'] !== 1) {
            RateLimiter::hit($userKey, 900);
            RateLimiter::hit($ipKey, 900);
            http_response_code(422);
            $message = $user && $valid ? 'Kjo llogari është pezulluar. Kontaktoni administratorin.' : 'Email-i ose fjalëkalimi nuk është i saktë.';
            with_input(['email' => $message]);
            redirect('/login');
        }

        RateLimiter::clear($userKey);
        $rehash = password_needs_rehash($user['password'], PASSWORD_DEFAULT) ? password_hash($password, PASSWORD_DEFAULT) : null;
        $users->recordLogin((int) $user['id'], $rehash);
        self::startSession($user);

        $home = in_array($user['role'], ['admin', 'viewer'], true) ? '/admin' : '/account';
        $intended = $_SESSION['intended'] ?? $home;
        unset($_SESSION['intended']);
        if (str_starts_with($intended, '/admin') && $home !== '/admin') {
            $intended = $home;
        }
        flash('success', 'Mirë se erdhët, ' . $user['first_name'] . '!');
        redirect($intended);
    }

    public function registerForm(): void
    {
        if (auth_user()) {
            redirect('/account');
        }
        view('pages/auth/register', ['pageTitle' => 'Krijo llogari'], 'layouts/auth');
    }

    public function register(): void
    {
        if (honeypot_filled()) {
            redirect('/register');
        }
        $ipKey = 'register|' . client_ip();
        if (RateLimiter::tooManyAttempts($ipKey, 5, 3600)) {
            http_response_code(429);
            with_input(['email' => 'Janë krijuar shumë llogari nga kjo adresë. Provoni pas një ore.']);
            redirect('/register');
        }

        $v = Validator::make($_POST, [
            'first_name' => 'required|max:40',
            'last_name' => 'required|max:40',
            'email' => 'required|email|max:190',
            'phone' => 'phone|max:30',
            'password' => 'required|min:8|max:72',
        ], ['first_name' => 'Emri', 'last_name' => 'Mbiemri', 'email' => 'Email', 'phone' => 'Telefoni', 'password' => 'Fjalëkalimi']);

        $data = $v->validated();
        $users = new UserRepository();
        if ($data['email'] !== null && !isset($v->errors()['email']) && $users->emailTaken(mb_strtolower($data['email']))) {
            $v->addError('email', 'Ky email është i regjistruar. Kyçuni ose rivendosni fjalëkalimin.');
        }
        if (($data['password'] ?? null) !== null && ($_POST['password_confirmation'] ?? '') !== $_POST['password']) {
            $v->addError('password_confirmation', 'Fjalëkalimet nuk përputhen.');
        }
        if (empty($_POST['terms'])) {
            $v->addError('terms', 'Duhet të pranoni kushtet e përdorimit.');
        }
        if ($v->fails()) {
            with_input($v->errors());
            redirect('/register');
        }

        RateLimiter::hit($ipKey, 3600);
        $data['email'] = mb_strtolower($data['email']);
        $id = $users->create($data);
        $user = $users->find($id);
        self::startSession($user);

        flash('success', 'Llogaria u krijua. Tani mund të ruani prona, të shkruani pronarëve dhe të publikoni shpalljen tuaj.');
        $intended = $_SESSION['intended'] ?? '/account';
        unset($_SESSION['intended']);
        redirect(str_starts_with($intended, '/admin') ? '/account' : $intended);
    }

    public function logout(): void
    {
        $_SESSION = [];
        session_regenerate_id(true);
        flash('success', 'U çkyçët me sukses.');
        redirect('/');
    }

    public function forgotForm(): void
    {
        view('pages/auth/forgot', ['pageTitle' => 'Rivendos fjalëkalimin'], 'layouts/auth');
    }

    public function forgot(): void
    {
        $email = mb_strtolower(input('email'));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            with_input(['email' => 'Shkruani një adresë email të vlefshme.']);
            redirect('/forgot-password');
        }
        $key = 'forgot|' . client_ip();
        if (RateLimiter::tooManyAttempts($key, 5, 3600)) {
            http_response_code(429);
            with_input(['email' => 'Shumë kërkesa. Provoni përsëri pas një ore.']);
            redirect('/forgot-password');
        }
        RateLimiter::hit($key, 3600);

        $user = (new UserRepository())->findByEmail($email);
        // Shared demo accounts can't be reset, so nobody can lock reviewers out of them.
        if ($user && (int) $user['status'] === 1 && (int) $user['is_protected'] === 0) {
            $token = (new PasswordResetRepository())->create((int) $user['id']);
            send_mail($user['email'], 'Rivendosja e fjalëkalimit · ' . site_name(),
                "Përshëndetje {$user['first_name']},\n\n"
                . "Kemi marrë një kërkesë për të rivendosur fjalëkalimin e llogarisë suaj. Hapeni këtë lidhje brenda një ore:\n\n"
                . absolute_url('/reset-password/' . $token) . "\n\n"
                . "Nëse nuk e keni kërkuar ju, injorojeni këtë email; fjalëkalimi mbetet i njëjtë.\n\n" . site_name());
        }

        // Same answer whether or not the account exists.
        flash('success', 'Nëse ky email ka një llogari, do të merrni një lidhje për rivendosjen e fjalëkalimit. Lidhja vlen një orë.');
        redirect('/login');
    }

    public function resetForm(string $token): void
    {
        $reset = (new PasswordResetRepository())->findValid($token);
        if (!$reset) {
            flash('error', 'Lidhja për rivendosje është e pavlefshme ose ka skaduar. Kërkoni një të re.');
            redirect('/forgot-password');
        }
        view('pages/auth/reset', ['pageTitle' => 'Fjalëkalim i ri', 'token' => $token, 'email' => $reset['email']], 'layouts/auth');
    }

    public function reset(string $token): void
    {
        $resets = new PasswordResetRepository();
        $reset = $resets->findValid($token);
        if (!$reset) {
            flash('error', 'Lidhja për rivendosje është e pavlefshme ose ka skaduar. Kërkoni një të re.');
            redirect('/forgot-password');
        }
        $password = (string) ($_POST['password'] ?? '');
        if (mb_strlen($password) < 8 || mb_strlen($password) > 72) {
            with_input(['password' => 'Fjalëkalimi duhet të ketë 8 deri në 72 karaktere.']);
            redirect('/reset-password/' . $token);
        }
        if (($_POST['password_confirmation'] ?? '') !== $password) {
            with_input(['password_confirmation' => 'Fjalëkalimet nuk përputhen.']);
            redirect('/reset-password/' . $token);
        }
        (new UserRepository())->updatePassword((int) $reset['user_id'], $password);
        $resets->markUsed((int) $reset['id']);

        flash('success', 'Fjalëkalimi u ndryshua. Kyçuni me fjalëkalimin e ri.');
        redirect('/login');
    }

    /** Signs a user in: new session id, fresh CSRF token, and favorites saved in the browser are kept. */
    private static function startSession(array $user): void
    {
        session_regenerate_id(true);
        unset($_SESSION['_token']);
        $_SESSION['user'] = [
            'id' => (int) $user['id'],
            'name' => trim($user['first_name'] . ' ' . $user['last_name']),
            'first_name' => $user['first_name'],
            'email' => $user['email'],
            'role' => $user['role'],
            'protected' => (int) $user['is_protected'] === 1,
        ];
        $saved = array_filter(explode(',', (string) ($_POST['saved_ids'] ?? '')), 'ctype_digit');
        if ($saved) {
            (new FavoriteRepository())->merge((int) $user['id'], $saved);
        }
    }
}
