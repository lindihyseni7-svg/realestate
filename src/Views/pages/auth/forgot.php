<?php $errors = errors(); ?>
<form class="auth-form" method="post" action="<?= e(url('/forgot-password')) ?>" novalidate data-once>
    <h1>Keni harruar fjalëkalimin?</h1>
    <p class="muted">Shkruani email-in e llogarisë. Do t’ju dërgojmë një lidhje që vlen një orë.</p>
    <?= csrf_field() ?>
    <label class="field"><span class="field-label">Email</span><input type="email" name="email" value="<?= e(old('email')) ?>" autocomplete="email" required autofocus<?= isset($errors['email']) ? ' aria-invalid="true"' : '' ?>><?= field_error('email') ?></label>
    <button class="btn btn-primary btn-block btn-lg" type="submit">Dërgo lidhjen</button>
    <p class="auth-switch"><a href="<?= e(url('/login')) ?>">Kthehu te kyçja</a></p>
</form>
