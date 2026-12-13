<?php /** @var string $token @var string $email */ $errors = errors(); ?>
<form class="auth-form" method="post" action="<?= e(url('/reset-password/' . $token)) ?>" novalidate data-once>
    <h1>Fjalëkalim i ri</h1>
    <p class="muted">Për llogarinë <strong><?= e($email) ?></strong>.</p>
    <?= csrf_field() ?>
    <label class="field"><span class="field-label">Fjalëkalimi i ri</span><input type="password" name="password" autocomplete="new-password" minlength="8" required autofocus<?= isset($errors['password']) ? ' aria-invalid="true"' : '' ?>><?= field_error('password') ?></label>
    <label class="field"><span class="field-label">Përsërite</span><input type="password" name="password_confirmation" autocomplete="new-password" required<?= isset($errors['password_confirmation']) ? ' aria-invalid="true"' : '' ?>><?= field_error('password_confirmation') ?></label>
    <button class="btn btn-primary btn-block btn-lg" type="submit">Ruaj fjalëkalimin</button>
</form>
