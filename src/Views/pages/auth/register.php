<?php $errors = errors(); $invalid = static fn (string $k) => isset($errors[$k]) ? ' aria-invalid="true"' : ''; ?>
<form class="auth-form" method="post" action="<?= e(url('/register')) ?>" novalidate data-merge-saved data-once>
    <h1>Krijo llogari</h1>
    <p class="muted">Falas. Ruani prona, shkruani pronarëve dhe publikoni shpalljen tuaj.</p>
    <?= csrf_field() ?><?= honeypot_field() ?>
    <input type="hidden" name="saved_ids" value="">
    <div class="field-pair">
        <label class="field"><span class="field-label">Emri</span><input name="first_name" value="<?= e(old('first_name')) ?>" autocomplete="given-name" maxlength="40" required<?= $invalid('first_name') ?>><?= field_error('first_name') ?></label>
        <label class="field"><span class="field-label">Mbiemri</span><input name="last_name" value="<?= e(old('last_name')) ?>" autocomplete="family-name" maxlength="40" required<?= $invalid('last_name') ?>><?= field_error('last_name') ?></label>
    </div>
    <label class="field"><span class="field-label">Email</span><input type="email" name="email" value="<?= e(old('email')) ?>" autocomplete="email" required<?= $invalid('email') ?>><?= field_error('email') ?></label>
    <label class="field"><span class="field-label">Telefoni <em>(opsional, u shfaqet vetëm përdoruesve të kyçur)</em></span><input type="tel" name="phone" value="<?= e(old('phone')) ?>" autocomplete="tel"<?= $invalid('phone') ?>><?= field_error('phone') ?></label>
    <div class="field-pair">
        <label class="field"><span class="field-label">Fjalëkalimi</span><input type="password" name="password" autocomplete="new-password" minlength="8" required<?= $invalid('password') ?> data-strength><?= field_error('password') ?></label>
        <label class="field"><span class="field-label">Përsërite</span><input type="password" name="password_confirmation" autocomplete="new-password" required<?= $invalid('password_confirmation') ?>><?= field_error('password_confirmation') ?></label>
    </div>
    <p class="field-help" data-strength-label>Të paktën 8 karaktere.</p>
    <label class="check check-top"><input type="checkbox" name="terms" value="1"<?= old('terms') ? ' checked' : '' ?>><span>Pranoj kushtet e përdorimit dhe që shpalljet e mia të shqyrtohen para publikimit.</span></label>
    <?= field_error('terms') ?>
    <button class="btn btn-primary btn-block btn-lg" type="submit">Krijo llogarinë</button>
    <p class="auth-switch">Keni llogari? <a href="<?= e(url('/login')) ?>">Kyçuni</a></p>
</form>
