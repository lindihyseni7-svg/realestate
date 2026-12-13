<?php
declare(strict_types=1);

namespace RealEstate\Controllers\Account;

use RealEstate\Core\RateLimiter;
use RealEstate\Repositories\MessageRepository;

final class MessageController
{
    public function index(): void
    {
        $user = require_login();
        view('account/messages', [
            'pageTitle' => 'Mesazhet',
            'conversations' => (new MessageRepository())->inbox($user['id']),
            'current' => null,
            'messages' => [],
        ], 'layouts/panel');
    }

    public function show(string $id): void
    {
        $user = require_login();
        $repo = new MessageRepository();
        $conversation = $repo->find((int) $id, $user['id']) ?? abort(404);
        $repo->markRead((int) $id, $user['id']);
        view('account/messages', [
            'pageTitle' => 'Mesazhet',
            'conversations' => $repo->inbox($user['id']),
            'current' => $conversation,
            'messages' => $repo->messages((int) $id),
        ], 'layouts/panel');
    }

    public function reply(string $id): void
    {
        $user = require_login();
        $repo = new MessageRepository();
        $repo->find((int) $id, $user['id']) ?? abort(404);
        $body = trim((string) ($_POST['body'] ?? ''));
        if (mb_strlen($body) < 1 || mb_strlen($body) > 2000) {
            with_input(['body' => 'Mesazhi duhet të ketë 1 deri në 2000 karaktere.']);
            redirect('/account/messages/' . $id);
        }
        if (!RateLimiter::attempt('message|' . $user['id'], 60, 3600)) {
            with_input(['body' => 'Keni dërguar shumë mesazhe. Provoni përsëri pas pak.']);
            redirect('/account/messages/' . $id);
        }
        $repo->send((int) $id, $user['id'], $body);
        redirect('/account/messages/' . $id . '#latest');
    }
}
