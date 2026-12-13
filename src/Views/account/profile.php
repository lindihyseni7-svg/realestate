<?php /** @var array $profile */ $errors = errors(); $val = static fn (string $k) => old($k, $profile[$k] ?? ''); $invalid = static fn (string $k) => isset($errors[$k]) ? ' aria-invalid="true"' : ''; ?>
<div class="form-narrow">
    <section class="panel profile-card">
        <?= avatar($profile['first_name'] . ' ' . $profile['last_name'], null, 'avatar avatar-xl') ?>
        <div>
            <h2><?= e($profile['first_name'] . ' ' . $profile['last_name']) ?></h2>
            <p class="muted">Anëtar që nga <?= e(date_sq($profile['created_at'])) ?> · <?= e(RealEstate\Repositories\UserRepository::ROLES[$profile['role']] ?? $profile['role']) ?></p>
        </div>
    </section>
    <form class="panel" method="post" action="<?= e(url('/account/profile')) ?>" novalidate data-once>
        <?= csrf_field() ?>
        <h2>Të dhënat personale</h2>
        <div class="field-pair">
            <label class="field"><span class="field-label">Emri</span><input name="first_name" value="<?= e($val('first_name')) ?>" maxlength="40" required<?= $invalid('first_name') ?>><?= field_error('first_name') ?></label>
            <label class="field"><span class="field-label">Mbiemri</span><input name="last_name" value="<?= e($val('last_name')) ?>" maxlength="40" required<?= $invalid('last_name') ?>><?= field_error('last_name') ?></label>
        </div>
        <label class="field"><span class="field-label">Email</span><input type="email" name="email" value="<?= e($val('email')) ?>" required<?= $invalid('email') ?><?= (int) $profile['is_protected'] === 1 ? ' readonly' : '' ?>><?= field_error('email') ?></label>
        <div class="field-pair">
            <label class="field"><span class="field-label">Telefoni</span><input type="tel" name="phone" value="<?= e($val('phone')) ?>"<?= $invalid('phone') ?>><span class="field-help">U shfaqet vetëm përdoruesve të kyçur te pronat tuaja.</span><?= field_error('phone') ?></label>
            <label class="field"><span class="field-label">Qyteti</span><input name="city" value="<?= e($val('city')) ?>" maxlength="60"><?= field_error('city') ?></label>
        </div>
        <label class="field"><span class="field-label">Rreth jush <em>(opsionale)</em></span><textarea name="bio" rows="3" maxlength="400"><?= e($val('bio')) ?></textarea><?= field_error('bio') ?></label>
        <button class="btn btn-primary" type="submit">Ruaj profilin</button>
    </form>
</div>
