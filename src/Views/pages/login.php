<?php $errors = errors(); ?>
<div class="auth-wrap">
    <a class="logo" href="<?= e(url('/')) ?>"><span class="logo-mark" aria-hidden="true"></span>Prona</a>
    <form class="panel auth-form" method="post" action="<?= e(url('/login')) ?>" novalidate>
        <h1>Sign in to the dashboard</h1>
        <?php partial('flash') ?>
        <?= csrf_field() ?>
        <label class="field">
            <span class="field-label">Email</span>
            <input type="email" name="email" value="<?= e(old('email')) ?>" autocomplete="username" required autofocus<?= isset($errors['email']) ? ' aria-invalid="true"' : '' ?>>
            <?= field_error('email') ?>
        </label>
        <label class="field">
            <span class="field-label">Password</span>
            <input type="password" name="password" autocomplete="current-password" required>
        </label>
        <button class="btn btn-primary btn-block" type="submit">Sign in</button>
    </form>
    <div class="demo-note">
        <strong>Want to look around?</strong>
        <p>Use the read-only demo account. You can open every screen, but saving is disabled.</p>
        <p><code>demo@realestate.test</code> / <code>DemoViewer2026!</code></p>
    </div>
    <a class="muted back-link" href="<?= e(url('/')) ?>"><?= icon('arrow-left') ?>Back to the website</a>
</div>
