<?php
declare(strict_types=1);

namespace RealEstate\Controllers\Admin;

use RealEstate\Repositories\UserRepository;

final class UserController
{
    public function index(): void
    {
        require_staff();
        $q = mb_substr(input('q'), 0, 80);
        $role = input('role');
        [$users, $pager] = (new UserRepository())->search($q, $role, 25);
        view('admin/users', [
            'pageTitle' => 'Përdoruesit',
            'users' => $users,
            'pager' => $pager,
            'q' => $q,
            'role' => $role,
        ], 'layouts/panel');
    }

    public function role(string $id): void
    {
        $target = $this->target((int) $id);
        $role = input('role');
        if (!isset(UserRepository::ROLES[$role])) {
            abort(422);
        }
        (new UserRepository())->setRole((int) $id, $role);
        flash('success', $target['first_name'] . ' tani është "' . UserRepository::ROLES[$role] . '".');
        back('/admin/users');
    }

    public function status(string $id): void
    {
        $target = $this->target((int) $id);
        $status = input('status') === '1' ? 1 : 0;
        (new UserRepository())->setStatus((int) $id, $status);
        flash('success', $target['first_name'] . ' ' . $target['last_name'] . ($status ? ' u aktivizua.' : ' u pezullua. Shpalljet e tij/saj mbeten, por nuk mund të kyçet.'));
        back('/admin/users');
    }

    public function destroy(string $id): void
    {
        $target = $this->target((int) $id);
        (new UserRepository())->delete((int) $id);
        flash('success', 'Llogaria e ' . $target['first_name'] . ' ' . $target['last_name'] . ' dhe shpalljet e saj u fshinë.');
        redirect('/admin/users');
    }

    /** Admins can't change their own access or the shared demo accounts. */
    private function target(int $id): array
    {
        $me = require_admin();
        $user = (new UserRepository())->find($id) ?? abort(404);
        if ($id === $me['id']) {
            flash('error', 'Nuk mund ta ndryshoni ose fshini llogarinë tuaj nga kjo listë.');
            back('/admin/users');
        }
        if ((int) $user['is_protected'] === 1) {
            flash('error', 'Llogaritë demo janë të mbrojtura që të funksionojnë për çdo vizitor.');
            back('/admin/users');
        }
        return $user;
    }
}
