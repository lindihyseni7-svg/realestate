<?php
/** @var array $settings */
$errors = errors();
$val = static fn (string $k): string => (string) old($k, $settings[$k] ?? '');
$field = static function (string $name, string $label, string $type = 'text', string $help = '', array $attrs = []) use ($errors, $val): void {
    $extra = '';
    foreach ($attrs as $k => $v) {
        $extra .= ' ' . $k . '="' . e((string) $v) . '"';
    } ?>
    <label class="field">
        <span class="field-label"><?= e($label) ?></span>
        <input type="<?= $type ?>" name="<?= $name ?>" value="<?= e($val($name)) ?>"<?= isset($errors[$name]) ? ' aria-invalid="true"' : '' ?><?= $extra ?>>
        <?php if ($help): ?><span class="field-help"><?= e($help) ?></span><?php endif; ?>
        <?= field_error($name) ?>
    </label>
<?php };
$moderate = old('moderate_new_listings', null) !== null ? true : ($errors ? false : ($settings['moderate_new_listings'] ?? '1') === '1');
?>
<form method="post" action="<?= e(url('/admin/settings')) ?>" class="settings-grid" novalidate>
    <?= csrf_field() ?>
    <section class="panel">
        <h2>Platforma</h2>
        <?php $field('site_name', 'Emri i platformës', 'text', 'Shfaqet në kokë, në titujt e faqeve dhe në email-a.') ?>
        <h2 class="mt">Kontakti</h2>
        <?php $field('contact_email', 'Email-i', 'email') ?>
        <?php $field('contact_phone', 'Telefoni', 'tel') ?>
        <?php $field('contact_address', 'Adresa') ?>
    </section>
    <section class="panel">
        <h2>Shpalljet</h2>
        <label class="check-row">
            <input type="checkbox" name="moderate_new_listings" value="1"<?= $moderate ? ' checked' : '' ?>>
            <span><strong>Shpalljet e reja kalojnë në aprovim</strong><span class="muted block">Pronat e publikuara nga përdoruesit shfaqen vetëm pasi t'i aprovojë një administrator. Një pronë e refuzuar, pasi pronari ta ndryshojë, rikthehet në radhën e aprovimit.</span></span>
        </label>
        <?php $field('listings_per_page', 'Prona për faqe', 'number', 'Sa prona shfaqen në faqen e kërkimit (6–48).', ['min' => 6, 'max' => 48]) ?>
        <?php $field('max_photos', 'Numri maksimal i fotove për pronë', 'number', 'Çdo foto mund të jetë deri në 5 MB.', ['min' => 1, 'max' => 30]) ?>
        <div class="btn-row">
            <button class="btn btn-primary" type="submit"<?= is_admin() ? '' : ' disabled title="Llogari vetëm për shikim"' ?>>Ruaj cilësimet</button>
        </div>
    </section>
</form>
