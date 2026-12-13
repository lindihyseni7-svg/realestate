<?php /** @var array $profile */ $errors = errors(); $protected = (int) $profile['is_protected'] === 1; ?>
<div class="form-narrow">
    <?php if ($protected): ?>
        <div class="notice notice-warn"><?= icon('info') ?><div>Kjo është llogari demo e përbashkët. Fjalëkalimi dhe fshirja janë të bllokuara që llogaria të funksionojë për çdo vizitor. <a href="<?= e(url('/register')) ?>">Krijoni llogarinë tuaj</a> për t’i provuar.</div></div>
    <?php endif; ?>
    <form class="panel" method="post" action="<?= e(url('/account/password')) ?>" novalidate data-once>
        <?= csrf_field() ?>
        <h2>Ndrysho fjalëkalimin</h2>
        <label class="field"><span class="field-label">Fjalëkalimi aktual</span><input type="password" name="current_password" autocomplete="current-password" required<?= isset($errors['current_password']) ? ' aria-invalid="true"' : '' ?>><?= field_error('current_password') ?></label>
        <div class="field-pair">
            <label class="field"><span class="field-label">Fjalëkalimi i ri</span><input type="password" name="password" autocomplete="new-password" minlength="8" required<?= isset($errors['password']) ? ' aria-invalid="true"' : '' ?>><?= field_error('password') ?></label>
            <label class="field"><span class="field-label">Përsërite</span><input type="password" name="password_confirmation" autocomplete="new-password" required<?= isset($errors['password_confirmation']) ? ' aria-invalid="true"' : '' ?>><?= field_error('password_confirmation') ?></label>
        </div>
        <button class="btn btn-primary" type="submit"<?= $protected ? ' disabled' : '' ?>>Ndrysho fjalëkalimin</button>
    </form>
    <section class="panel">
        <h2>Sesioni</h2>
        <p class="muted">Kyçja e fundit: <?= $profile['last_login_at'] ? e(date_sq($profile['last_login_at'], true)) : '–' ?></p>
        <form method="post" action="<?= e(url('/logout')) ?>"><?= csrf_field() ?><button class="btn btn-ghost" type="submit"><?= icon('log-out') ?>Dil nga llogaria</button></form>
    </section>
    <form class="panel danger-zone danger-zone-col" method="post" action="<?= e(url('/account/delete')) ?>" data-confirm="Llogaria, pronat, fotot, të preferuarat dhe mesazhet do të fshihen përgjithmonë. Vazhdojmë?">
        <?= csrf_field() ?>
        <div>
            <h2>Fshi llogarinë</h2>
            <p class="muted">Fshihen përgjithmonë llogaria, të gjitha pronat tuaja me foto, të preferuarat, kërkimet dhe bisedat.</p>
        </div>
        <label class="field"><span class="field-label">Shkruani fjalëkalimin për konfirmim</span><input type="password" name="password" autocomplete="current-password" required<?= isset($errors['delete_password']) ? ' aria-invalid="true"' : '' ?>><?= field_error('delete_password') ?></label>
        <button class="btn btn-danger" type="submit"<?= $protected || $profile['role'] === 'admin' ? ' disabled' : '' ?>><?= icon('trash-2') ?>Fshi llogarinë përgjithmonë</button>
    </form>
</div>
