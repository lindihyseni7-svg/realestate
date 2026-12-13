<?php
/** @var string $resource @var array $config @var ?array $record */
$errors = errors();
$action = $record ? url("/admin/{$resource}/" . (int) $record['id']) : url("/admin/{$resource}");
?>
<div class="form-head">
    <a class="back-link" href="<?= e(url("/admin/{$resource}")) ?>"><?= icon('arrow-left') ?><?= e($config['title']) ?></a>
</div>
<form method="post" action="<?= e($action) ?>" class="panel form-narrow" novalidate>
    <?= csrf_field() ?>
    <?php foreach ($config['fields'] as $name => $field):
        $type = $field['type'] ?? 'text';
        $value = old($name, $record[$name] ?? '');
        $invalid = isset($errors[$name]) ? ' aria-invalid="true"' : '';
        $required = str_contains($field['rules'], 'required') || ($type === 'password' && !$record); ?>
        <label class="field">
            <span class="field-label"><?= e($field['label']) ?><?= $required ? '' : ' <em>optional</em>' ?></span>
            <?php if ($type === 'textarea'): ?>
                <textarea name="<?= $name ?>" rows="4"<?= $invalid ?>><?= e($value) ?></textarea>
            <?php elseif ($type === 'select'): ?>
                <select name="<?= $name ?>"<?= $invalid ?>>
                    <?php foreach ($field['options'] as $optionValue => $optionLabel): ?>
                        <option value="<?= e($optionValue) ?>"<?= (string) $value === (string) $optionValue ? ' selected' : '' ?>><?= e($optionLabel) ?></option>
                    <?php endforeach; ?>
                </select>
            <?php elseif ($type === 'password'): ?>
                <input type="password" name="<?= $name ?>" autocomplete="new-password"<?= $invalid ?>>
            <?php else: ?>
                <input type="<?= e($type) ?>" name="<?= $name ?>" value="<?= e($value) ?>"<?= $invalid ?>>
            <?php endif; ?>
            <?php if (!empty($field['help']) && ($record || $type !== 'password')): ?><span class="field-help"><?= e($field['help']) ?></span><?php endif; ?>
            <?= field_error($name) ?>
        </label>
    <?php endforeach; ?>
    <div class="btn-row">
        <button class="btn btn-primary" type="submit"<?= is_admin() ? '' : ' disabled title="Read-only account"' ?>><?= $record ? 'Save changes' : 'Create' ?></button>
        <a class="btn btn-ghost" href="<?= e(url("/admin/{$resource}")) ?>">Cancel</a>
    </div>
</form>
