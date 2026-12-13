<?php
declare(strict_types=1);

namespace RealEstate\Controllers\Admin;

use RealEstate\Core\Paginator;
use RealEstate\Core\Validator;

/**
 * One CRUD controller for the simple tables. Each resource describes its table,
 * form fields (with validation rules) and list columns; the views are generic.
 */
final class ResourceController
{
    private const PER_PAGE = 25;

    private static function resources(): array
    {
        return [
            'agents' => [
                'table' => 'agents',
                'title' => 'Agents',
                'singular' => 'agent',
                'order' => 'name',
                'search' => ['name', 'email', 'agency'],
                'columns' => ['name' => 'Name', 'agency' => 'Agency', 'email' => 'Email', 'phone' => 'Phone', 'usage' => 'Listings'],
                'usage' => 'SELECT COUNT(*) FROM listings WHERE agent_id = ?',
                'fields' => [
                    'name' => ['label' => 'Full name', 'rules' => 'required|max:100'],
                    'email' => ['label' => 'Email', 'rules' => 'required|email|max:255', 'type' => 'email', 'unique' => true],
                    'phone' => ['label' => 'Phone', 'rules' => 'phone|max:30'],
                    'agency' => ['label' => 'Agency', 'rules' => 'max:100'],
                    'bio' => ['label' => 'Short bio', 'rules' => 'max:1000', 'type' => 'textarea'],
                ],
            ],
            'types' => [
                'table' => 'property_types',
                'title' => 'Property types',
                'singular' => 'property type',
                'order' => 'name',
                'search' => ['name'],
                'columns' => ['name' => 'Name', 'usage' => 'Listings'],
                'usage' => 'SELECT COUNT(*) FROM listings WHERE type_id = ?',
                'fields' => [
                    'name' => ['label' => 'Name', 'rules' => 'required|max:50', 'unique' => true],
                ],
            ],
            'locations' => [
                'table' => 'locations',
                'title' => 'Locations',
                'singular' => 'location',
                'order' => 'name',
                'search' => ['name'],
                'columns' => ['name' => 'Name', 'type' => 'Kind', 'usage' => 'Listings'],
                'usage' => 'SELECT COUNT(*) FROM listings WHERE location_id = ?',
                'fields' => [
                    'name' => ['label' => 'Name', 'rules' => 'required|max:100', 'unique' => true],
                    'type' => ['label' => 'Kind', 'rules' => 'required|in:City,Neighborhood,Village', 'type' => 'select',
                        'options' => ['City' => 'City', 'Neighborhood' => 'Neighborhood', 'Village' => 'Village']],
                ],
            ],
            'amenities' => [
                'table' => 'amenities',
                'title' => 'Amenities',
                'singular' => 'amenity',
                'order' => 'name',
                'search' => ['name'],
                'columns' => ['name' => 'Name', 'usage' => 'Listings'],
                'usage' => 'SELECT COUNT(*) FROM amenity_listing WHERE amenity_id = ?',
                'deletable_in_use' => true,
                'fields' => [
                    'name' => ['label' => 'Name', 'rules' => 'required|max:50', 'unique' => true],
                ],
            ],
            'users' => [
                'table' => 'users',
                'title' => 'Users',
                'singular' => 'user',
                'order' => 'first_name, last_name',
                'search' => ['first_name', 'last_name', 'email'],
                'columns' => ['first_name' => 'First name', 'last_name' => 'Last name', 'email' => 'Email', 'role' => 'Role', 'last_login_at' => 'Last sign-in'],
                'fields' => [
                    'first_name' => ['label' => 'First name', 'rules' => 'required|max:30'],
                    'last_name' => ['label' => 'Last name', 'rules' => 'required|max:30'],
                    'email' => ['label' => 'Email', 'rules' => 'required|email|max:255', 'type' => 'email', 'unique' => true],
                    'phone' => ['label' => 'Phone', 'rules' => 'phone|max:30'],
                    'role' => ['label' => 'Role', 'rules' => 'required|in:admin,viewer', 'type' => 'select',
                        'options' => ['admin' => 'Admin (full access)', 'viewer' => 'Viewer (read-only)']],
                    'status' => ['label' => 'Account', 'rules' => 'required|in:1,0', 'type' => 'select',
                        'options' => ['1' => 'Active', '0' => 'Disabled']],
                    'password' => ['label' => 'Password', 'rules' => 'min:10|max:72', 'type' => 'password',
                        'help' => 'At least 10 characters. Leave empty to keep the current password.'],
                ],
            ],
        ];
    }

    private function config(string $resource): array
    {
        return self::resources()[$resource] ?? abort(404);
    }

    public function index(string $resource): void
    {
        require_login();
        $c = $this->config($resource);
        $q = mb_substr(input('q'), 0, 80);

        $where = '';
        $params = [];
        if ($q !== '') {
            $parts = [];
            foreach ($c['search'] as $i => $column) {
                $parts[] = "{$column} LIKE :q{$i}";
                $params["q{$i}"] = '%' . $q . '%';
            }
            $where = ' WHERE ' . implode(' OR ', $parts);
        }

        $count = db()->prepare("SELECT COUNT(*) FROM {$c['table']}{$where}");
        $count->execute($params);
        $pager = Paginator::fromRequest((int) $count->fetchColumn(), self::PER_PAGE);

        $stmt = db()->prepare("SELECT * FROM {$c['table']}{$where} ORDER BY {$c['order']} LIMIT {$pager->perPage} OFFSET {$pager->offset}");
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        if (isset($c['usage'])) {
            $usage = db()->prepare($c['usage']);
            foreach ($rows as &$row) {
                $usage->execute([$row['id']]);
                $row['usage'] = (int) $usage->fetchColumn();
            }
            unset($row);
        }

        view('admin/resources/index', [
            'pageTitle' => $c['title'],
            'resource' => $resource,
            'config' => $c,
            'rows' => $rows,
            'pager' => $pager,
            'q' => $q,
        ], 'layouts/admin');
    }

    public function create(string $resource): void
    {
        require_login();
        $c = $this->config($resource);
        view('admin/resources/form', [
            'pageTitle' => 'New ' . $c['singular'],
            'resource' => $resource,
            'config' => $c,
            'record' => null,
        ], 'layouts/admin');
    }

    public function edit(string $resource, string $id): void
    {
        require_login();
        $c = $this->config($resource);
        $record = $this->find($c, (int) $id) ?? abort(404);
        unset($record['password']);
        view('admin/resources/form', [
            'pageTitle' => 'Edit ' . $c['singular'],
            'resource' => $resource,
            'config' => $c,
            'record' => $record,
        ], 'layouts/admin');
    }

    public function store(string $resource): void
    {
        require_admin();
        $c = $this->config($resource);
        $data = $this->validate($c, null, "/admin/{$resource}/new");

        $columns = array_keys($data);
        db()->prepare("INSERT INTO {$c['table']} (" . implode(', ', $columns) . ', created_at, updated_at)
            VALUES (:' . implode(', :', $columns) . ', NOW(), NOW())')->execute($data);

        flash('success', ucfirst($c['singular']) . ' added.');
        redirect("/admin/{$resource}");
    }

    public function update(string $resource, string $id): void
    {
        $user = require_admin();
        $c = $this->config($resource);
        $this->find($c, (int) $id) ?? abort(404);
        $data = $this->validate($c, (int) $id, "/admin/{$resource}/{$id}");

        if ($resource === 'users' && (int) $id === $user['id'] && ($data['role'] !== 'admin' || $data['status'] !== '1')) {
            with_input(['role' => 'You can\'t remove your own admin access or disable your own account.']);
            redirect("/admin/{$resource}/{$id}");
        }

        $sets = implode(', ', array_map(static fn ($col) => "{$col} = :{$col}", array_keys($data)));
        $data['id'] = (int) $id;
        db()->prepare("UPDATE {$c['table']} SET {$sets}, updated_at = NOW() WHERE id = :id")->execute($data);

        if ($resource === 'users' && (int) $id === $user['id']) {
            $_SESSION['user']['name'] = trim($data['first_name'] . ' ' . $data['last_name']);
            $_SESSION['user']['email'] = $data['email'];
        }

        flash('success', 'Changes saved.');
        redirect("/admin/{$resource}");
    }

    public function destroy(string $resource, string $id): void
    {
        $user = require_admin();
        $c = $this->config($resource);
        $record = $this->find($c, (int) $id) ?? abort(404);

        if ($resource === 'users' && (int) $id === $user['id']) {
            flash('error', 'You can\'t delete your own account.');
            redirect("/admin/{$resource}");
        }

        // Types, locations and agents are referenced by listings; deleting them
        // would cascade and silently remove listings, so it is blocked instead.
        if (isset($c['usage']) && empty($c['deletable_in_use'])) {
            $usage = db()->prepare($c['usage']);
            $usage->execute([(int) $id]);
            $count = (int) $usage->fetchColumn();
            if ($count > 0) {
                flash('error', sprintf('"%s" is used by %s. Move those listings first.', $record['name'] ?? '', plural($count, 'listing', 'listings')));
                redirect("/admin/{$resource}");
            }
        }

        db()->prepare("DELETE FROM {$c['table']} WHERE id = ?")->execute([(int) $id]);
        flash('success', ucfirst($c['singular']) . ' deleted.');
        redirect("/admin/{$resource}");
    }

    private function find(array $c, int $id): ?array
    {
        $stmt = db()->prepare("SELECT * FROM {$c['table']} WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    private function validate(array $c, ?int $id, string $returnTo): array
    {
        $rules = [];
        $labels = [];
        foreach ($c['fields'] as $name => $field) {
            $rules[$name] = $field['rules'];
            $labels[$name] = $field['label'];
        }
        if ($c['table'] === 'users' && $id === null) {
            $rules['password'] = 'required|' . $rules['password'];
        }

        $v = Validator::make($_POST, $rules, $labels);
        $data = $v->validated();

        foreach ($c['fields'] as $name => $field) {
            if (!empty($field['unique']) && $data[$name] !== null && !isset($v->errors()[$name])) {
                $stmt = db()->prepare("SELECT COUNT(*) FROM {$c['table']} WHERE {$name} = ? AND id <> ?");
                $stmt->execute([$data[$name], $id ?? 0]);
                if ((int) $stmt->fetchColumn() > 0) {
                    $v->addError($name, $field['label'] . ' is already in use.');
                }
            }
        }

        if ($v->fails()) {
            with_input($v->errors());
            redirect($returnTo);
        }

        if (array_key_exists('email', $data) && $data['email'] !== null) {
            $data['email'] = mb_strtolower($data['email']);
        }
        if ($c['table'] === 'users') {
            if ($data['password'] === null) {
                unset($data['password']);
            } else {
                $data['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
            }
        }
        return $data;
    }
}
