<?php
/** @var string $resource @var array $config @var ?array $record */
$errors = errors();
$action = $record ? url("/admin/{$resource}/" . (int) $record['id']) : url("/admin/{$resource}");
$hasOld = old('_present', null) !== null;
?>
<div class="form-head">
    <a class="back-link" href="<?= e(url("/admin/{$resource}")) ?>"><?= icon('arrow-left') ?><?= e($config['title']) ?></a>
    <?php if ($record && !empty($config['public']) && !empty($record['slug'])): ?>
        <a class="btn btn-ghost btn-sm" href="<?= e(url($config['public'] . $record['slug'])) ?>" target="_blank" rel="noopener"><?= icon('external-link') ?>Shiko në faqe</a>
    <?php endif; ?>
</div>
<form method="post" action="<?= e($action) ?>" class="panel form-narrow" novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="_present" value="1">
    <?php foreach ($config['fields'] as $name => $field):
        $type = $field['type'] ?? 'text';
        $value = old($name, $record[$name] ?? '');
        $invalid = isset($errors[$name]) ? ' aria-invalid="true"' : '';
        $required = str_contains($field['rules'], 'required');
        $options = $field['options'] ?? [];
        if (isset($field['options_sql'])) {
            $options = ['' => '— Asnjë —'] + array_column(db()->query($field['options_sql'])->fetchAll(), 'name', 'id');
        } ?>
        <?php if ($type === 'checkbox'):
            $checked = $hasOld ? old($name, null) !== null : (int) ($record[$name] ?? 0) === 1; ?>
            <label class="check-row">
                <input type="checkbox" name="<?= $name ?>" value="1"<?= $checked ? ' checked' : '' ?>>
                <span><?= e($field['label']) ?></span>
            </label>
        <?php else: ?>
        <label class="field">
            <span class="field-label"><?= e($field['label']) ?><?= $required ? '' : ' <em>opsionale</em>' ?></span>
            <?php if ($type === 'textarea'): ?>
                <textarea name="<?= $name ?>" rows="5"<?= $invalid ?>><?= e((string) $value) ?></textarea>
            <?php elseif ($type === 'select'): ?>
                <select name="<?= $name ?>"<?= $invalid ?>>
                    <?php foreach ($options as $optionValue => $optionLabel): ?>
                        <option value="<?= e((string) $optionValue) ?>"<?= (string) $value === (string) $optionValue ? ' selected' : '' ?>><?= e($optionLabel) ?></option>
                    <?php endforeach; ?>
                </select>
            <?php else: ?>
                <input type="<?= e($type) ?>" name="<?= $name ?>" value="<?= e((string) $value) ?>"<?= $type === 'number' ? ' step="1"' : '' ?><?= $invalid ?>>
            <?php endif; ?>
            <?php if (!empty($field['help'])): ?><span class="field-help"><?= e($field['help']) ?></span><?php endif; ?>
            <?= field_error($name) ?>
        </label>
        <?php endif; ?>
    <?php endforeach; ?>
    <div class="btn-row">
        <button class="btn btn-primary" type="submit"<?= is_admin() ? '' : ' disabled title="Llogari vetëm për shikim"' ?>><?= $record ? 'Ruaj ndryshimet' : 'Shto' ?></button>
        <a class="btn btn-ghost" href="<?= e(url("/admin/{$resource}")) ?>">Anulo</a>
    </div>
</form>
