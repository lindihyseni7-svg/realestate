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
        $icons = ['building' => 'Ndërtesë', 'house' => 'Shtëpi', 'castle' => 'Vilë', 'trees' => 'Tokë', 'store' => 'Lokal', 'briefcase-business' => 'Zyrë', 'warehouse' => 'Depo', 'car' => 'Garazh'];
        return [
            'agencies' => [
                'table' => 'agencies',
                'title' => 'Agjencitë',
                'singular' => 'agjenci',
                'new' => 'Agjenci e re',
                'order' => 'name',
                'search' => ['name', 'email', 'address'],
                'slug' => 'name',
                'columns' => ['name' => 'Emri', 'phone' => 'Telefoni', 'email' => 'Email', 'is_verified' => 'E verifikuar', 'usage' => 'Agjentë'],
                'usage' => 'SELECT COUNT(*) FROM agents WHERE agency_id = ?',
                'deletable_in_use' => true,
                'public' => '/agencies/',
                'fields' => [
                    'name' => ['label' => 'Emri i agjencisë', 'rules' => 'required|max:120', 'unique' => true],
                    'location_id' => ['label' => 'Qyteti', 'rules' => 'int', 'type' => 'select', 'options_sql' => 'SELECT id, name FROM locations ORDER BY name'],
                    'address' => ['label' => 'Adresa', 'rules' => 'max:190'],
                    'phone' => ['label' => 'Telefoni', 'rules' => 'phone|max:30'],
                    'email' => ['label' => 'Email', 'rules' => 'email|max:190', 'type' => 'email'],
                    'website' => ['label' => 'Faqja e internetit', 'rules' => 'max:190'],
                    'founded_year' => ['label' => 'Viti i themelimit', 'rules' => 'int|between:1950,' . date('Y'), 'type' => 'number'],
                    'is_verified' => ['label' => 'Agjenci e verifikuar', 'rules' => 'in:0,1', 'type' => 'checkbox'],
                    'description' => ['label' => 'Përshkrimi', 'rules' => 'max:2000', 'type' => 'textarea'],
                ],
            ],
            'agents' => [
                'table' => 'agents',
                'title' => 'Agjentët',
                'singular' => 'agjent',
                'new' => 'Agjent i ri',
                'order' => 'name',
                'search' => ['name', 'email'],
                'slug' => 'name',
                'columns' => ['name' => 'Emri', 'title' => 'Pozita', 'email' => 'Email', 'phone' => 'Telefoni', 'usage' => 'Prona'],
                'usage' => 'SELECT COUNT(*) FROM listings WHERE agent_id = ?',
                'public' => '/agents/',
                'fields' => [
                    'name' => ['label' => 'Emri dhe mbiemri', 'rules' => 'required|max:100'],
                    'agency_id' => ['label' => 'Agjencia', 'rules' => 'int', 'type' => 'select', 'options_sql' => 'SELECT id, name FROM agencies ORDER BY name'],
                    'title' => ['label' => 'Pozita', 'rules' => 'max:80'],
                    'email' => ['label' => 'Email', 'rules' => 'required|email|max:190', 'type' => 'email', 'unique' => true],
                    'phone' => ['label' => 'Telefoni', 'rules' => 'phone|max:30'],
                    'languages' => ['label' => 'Gjuhët', 'rules' => 'max:120'],
                    'bio' => ['label' => 'Biografia e shkurtër', 'rules' => 'max:1000', 'type' => 'textarea'],
                ],
            ],
            'types' => [
                'table' => 'property_types',
                'title' => 'Kategoritë',
                'singular' => 'kategori',
                'new' => 'Kategori e re',
                'order' => 'sort_order, name',
                'search' => ['name', 'plural'],
                'slug' => 'plural',
                'columns' => ['name' => 'Emri', 'plural' => 'Shumësi', 'has_rooms' => 'Ka dhoma', 'usage' => 'Prona'],
                'usage' => 'SELECT COUNT(*) FROM listings WHERE type_id = ?',
                'fields' => [
                    'name' => ['label' => 'Emri (njëjës)', 'rules' => 'required|max:50', 'unique' => true],
                    'plural' => ['label' => 'Emri (shumës)', 'rules' => 'required|max:50'],
                    'icon' => ['label' => 'Ikona', 'rules' => 'required|in:' . implode(',', array_keys($icons)), 'type' => 'select', 'options' => $icons],
                    'sort_order' => ['label' => 'Renditja', 'rules' => 'int|between:0,100', 'type' => 'number'],
                    'has_rooms' => ['label' => 'Ka dhoma gjumi (banesa, shtëpi)', 'rules' => 'in:0,1', 'type' => 'checkbox'],
                ],
            ],
            'locations' => [
                'table' => 'locations',
                'title' => 'Qytetet',
                'singular' => 'qytet',
                'new' => 'Qytet i ri',
                'order' => 'name',
                'search' => ['name', 'region'],
                'slug' => 'name',
                'columns' => ['name' => 'Emri', 'region' => 'Rajoni', 'latitude' => 'Gjerësia', 'longitude' => 'Gjatësia', 'usage' => 'Prona'],
                'usage' => 'SELECT COUNT(*) FROM listings WHERE location_id = ?',
                'fields' => [
                    'name' => ['label' => 'Emri', 'rules' => 'required|max:80', 'unique' => true],
                    'region' => ['label' => 'Rajoni', 'rules' => 'max:80'],
                    'latitude' => ['label' => 'Gjerësia gjeografike', 'rules' => 'numeric|between:41.8,43.3', 'help' => 'P.sh. 42.6629 për Prishtinën. Përdoret për hartën.'],
                    'longitude' => ['label' => 'Gjatësia gjeografike', 'rules' => 'numeric|between:20,21.9', 'help' => 'P.sh. 21.1655.'],
                ],
            ],
            'amenities' => [
                'table' => 'amenities',
                'title' => 'Karakteristikat',
                'singular' => 'karakteristikë',
                'new' => 'Karakteristikë e re',
                'order' => 'name',
                'search' => ['name'],
                'columns' => ['name' => 'Emri', 'usage' => 'Prona'],
                'usage' => 'SELECT COUNT(*) FROM amenity_listing WHERE amenity_id = ?',
                'deletable_in_use' => true,
                'fields' => [
                    'name' => ['label' => 'Emri', 'rules' => 'required|max:60', 'unique' => true],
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
        require_staff();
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
        ], 'layouts/panel');
    }

    public function create(string $resource): void
    {
        require_staff();
        $c = $this->config($resource);
        view('admin/resources/form', [
            'pageTitle' => $c['new'],
            'resource' => $resource,
            'config' => $c,
            'record' => null,
        ], 'layouts/panel');
    }

    public function edit(string $resource, string $id): void
    {
        require_staff();
        $c = $this->config($resource);
        $record = $this->find($c, (int) $id) ?? abort(404);
        unset($record['password']);
        view('admin/resources/form', [
            'pageTitle' => 'Ndrysho: ' . ($record['name'] ?? $c['singular']),
            'resource' => $resource,
            'config' => $c,
            'record' => $record,
        ], 'layouts/panel');
    }

    public function store(string $resource): void
    {
        require_admin();
        $c = $this->config($resource);
        $data = $this->validate($c, null, "/admin/{$resource}/new");

        if (isset($c['slug'])) {
            $data['slug'] = $this->uniqueSlug($c, (string) $data[$c['slug']], null);
        }
        $columns = array_keys($data);
        db()->prepare("INSERT INTO {$c['table']} (" . implode(', ', $columns) . ', created_at, updated_at)
            VALUES (:' . implode(', :', $columns) . ', NOW(), NOW())')->execute($data);

        flash('success', 'U shtua me sukses.');
        redirect("/admin/{$resource}");
    }

    public function update(string $resource, string $id): void
    {
        require_admin();
        $c = $this->config($resource);
        $this->find($c, (int) $id) ?? abort(404);
        $data = $this->validate($c, (int) $id, "/admin/{$resource}/{$id}");
        if (isset($c['slug'])) {
            $data['slug'] = $this->uniqueSlug($c, (string) $data[$c['slug']], (int) $id);
        }

        $sets = implode(', ', array_map(static fn ($col) => "{$col} = :{$col}", array_keys($data)));
        $data['id'] = (int) $id;
        db()->prepare("UPDATE {$c['table']} SET {$sets}, updated_at = NOW() WHERE id = :id")->execute($data);

        flash('success', 'Ndryshimet u ruajtën.');
        redirect("/admin/{$resource}");
    }

    public function destroy(string $resource, string $id): void
    {
        require_admin();
        $c = $this->config($resource);
        $record = $this->find($c, (int) $id) ?? abort(404);

        // Categories and cities are referenced by listings, so deleting one that is
        // in use is blocked; agents in use would leave listings without a contact.
        if (isset($c['usage']) && empty($c['deletable_in_use'])) {
            $usage = db()->prepare($c['usage']);
            $usage->execute([(int) $id]);
            $count = (int) $usage->fetchColumn();
            if ($count > 0) {
                flash('error', sprintf('"%s" përdoret nga %d prona. Zhvendosini ato më parë.', $record['name'] ?? '', $count));
                redirect("/admin/{$resource}");
            }
        }

        db()->prepare("DELETE FROM {$c['table']} WHERE id = ?")->execute([(int) $id]);
        flash('success', 'U fshi me sukses.');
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

        $v = Validator::make($_POST, $rules, $labels);
        $data = $v->validated();

        foreach ($c['fields'] as $name => $field) {
            if (!empty($field['unique']) && $data[$name] !== null && !isset($v->errors()[$name])) {
                $stmt = db()->prepare("SELECT COUNT(*) FROM {$c['table']} WHERE {$name} = ? AND id <> ?");
                $stmt->execute([$data[$name], $id ?? 0]);
                if ((int) $stmt->fetchColumn() > 0) {
                    $v->addError($name, 'Vlera "' . $data[$name] . '" ekziston tashmë.');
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
        foreach ($c['fields'] as $name => $field) {
            $type = $field['type'] ?? 'text';
            if ($type === 'checkbox') {
                $data[$name] = isset($_POST[$name]) ? 1 : 0;
            } elseif ($type === 'select' && isset($field['options_sql'])) {
                $data[$name] = $data[$name] === null ? null : (int) $data[$name];
            }
        }
        return $data;
    }

    private function uniqueSlug(array $c, string $source, ?int $id): string
    {
        $base = \RealEstate\Core\Str::slug($source) ?: 'item';
        $slug = $base;
        $stmt = db()->prepare("SELECT COUNT(*) FROM {$c['table']} WHERE slug = ? AND id <> ?");
        for ($i = 2; ; $i++) {
            $stmt->execute([$slug, $id ?? 0]);
            if ((int) $stmt->fetchColumn() === 0) {
                return $slug;
            }
            $slug = $base . '-' . $i;
        }
    }
}
