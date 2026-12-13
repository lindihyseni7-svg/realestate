<?php $errors = errors(); ?>
<form class="auth-form" method="post" action="<?= e(url('/login')) ?>" novalidate data-merge-saved data-once>
    <h1>Mirë se u kthyet</h1>
    <p class="muted">Kyçuni për të parë pronat, mesazhet dhe kërkimet tuaja.</p>
    <?= csrf_field() ?>
    <input type="hidden" name="saved_ids" value="">
    <?php if (isset($errors['email'])): ?><div class="flash flash-error" role="alert"><?= icon('circle-alert') ?><span><?= e($errors['email']) ?></span></div><?php endif; ?>
    <label class="field">
        <span class="field-label">Email</span>
        <input type="email" name="email" value="<?= e(old('email')) ?>" autocomplete="username" required autofocus>
    </label>
    <label class="field">
        <span class="field-label field-label-row">Fjalëkalimi <a href="<?= e(url('/forgot-password')) ?>">Keni harruar fjalëkalimin?</a></span>
        <input type="password" name="password" autocomplete="current-password" required>
    </label>
    <button class="btn btn-primary btn-block btn-lg" type="submit">Kyçu</button>
    <p class="auth-switch">Nuk keni llogari? <a href="<?= e(url('/register')) ?>">Regjistrohuni falas</a></p>
</form>

<div class="demo-note">
    <strong><?= icon('info') ?>Llogari demo për testim</strong>
    <dl>
        <div><dt>Përdorues</dt><dd><code>perdorues@realestate.test</code> / <code>Demo2026!</code></dd></div>
        <div><dt>Admin (vetëm shikim)</dt><dd><code>demo@realestate.test</code> / <code>DemoViewer2026!</code></dd></div>
    </dl>
    <p>Ose krijoni llogarinë tuaj për të publikuar një pronë dhe për ta parë si kalon në aprovim.</p>
</div>
