<?php
/** @var array $topics */
$errors = errors();
$topic = old('topic', in_array($_GET['topic'] ?? '', $topics, true) ? $_GET['topic'] : '');
?>
<div class="container page">
    <div class="contact-layout">
        <div>
            <p class="eyebrow">Kontakt</p>
            <h1>Na shkruani</h1>
            <p class="lead">Pyetje për një pronë, për publikimin e shpalljes ose për bashkëpunim si agjenci. Ju përgjigjemi brenda një dite pune.</p>
            <dl class="contact-details">
                <div><dt><?= icon('map-pin') ?>Zyra</dt><dd><?= e(setting('contact_address')) ?></dd></div>
                <div><dt><?= icon('phone') ?>Telefoni</dt><dd><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', setting('contact_phone'))) ?>"><?= e(setting('contact_phone')) ?></a></dd></div>
                <div><dt><?= icon('mail') ?>Email</dt><dd><a href="mailto:<?= e(setting('contact_email')) ?>"><?= e(setting('contact_email')) ?></a></dd></div>
                <div><dt><?= icon('clock') ?>Orari</dt><dd>E hënë–e premte 9:00–18:00, e shtunë 10:00–14:00</dd></div>
            </dl>
        </div>
        <form class="panel panel-pad" method="post" data-once action="<?= e(url('/contact')) ?>" novalidate>
            <?= csrf_field() ?>
            <?= honeypot_field() ?>
            <div class="field-pair">
                <label class="field">
                    <span class="field-label">Emri</span>
                    <input name="first_name" value="<?= e(old('first_name')) ?>" autocomplete="given-name" maxlength="40" required<?= isset($errors['first_name']) ? ' aria-invalid="true"' : '' ?>>
                    <?= field_error('first_name') ?>
                </label>
                <label class="field">
                    <span class="field-label">Mbiemri</span>
                    <input name="last_name" value="<?= e(old('last_name')) ?>" autocomplete="family-name" maxlength="40" required<?= isset($errors['last_name']) ? ' aria-invalid="true"' : '' ?>>
                    <?= field_error('last_name') ?>
                </label>
            </div>
            <div class="field-pair">
                <label class="field">
                    <span class="field-label">Email</span>
                    <input type="email" name="email" value="<?= e(old('email')) ?>" autocomplete="email" required<?= isset($errors['email']) ? ' aria-invalid="true"' : '' ?>>
                    <?= field_error('email') ?>
                </label>
                <label class="field">
                    <span class="field-label">Telefoni <em>(opsional)</em></span>
                    <input type="tel" name="phone" value="<?= e(old('phone')) ?>" autocomplete="tel"<?= isset($errors['phone']) ? ' aria-invalid="true"' : '' ?>>
                    <?= field_error('phone') ?>
                </label>
            </div>
            <label class="field">
                <span class="field-label">Tema</span>
                <select name="topic" required<?= isset($errors['topic']) ? ' aria-invalid="true"' : '' ?>>
                    <option value="">Zgjidhni</option>
                    <?php foreach ($topics as $t): ?>
                        <option<?= $t === $topic ? ' selected' : '' ?>><?= e($t) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= field_error('topic') ?>
            </label>
            <label class="field">
                <span class="field-label">Mesazhi</span>
                <textarea name="message" rows="6" maxlength="2000" required<?= isset($errors['message']) ? ' aria-invalid="true"' : '' ?>><?= e(old('message')) ?></textarea>
                <?= field_error('message') ?>
            </label>
            <button class="btn btn-primary" type="submit"><?= icon('send') ?>Dërgo mesazhin</button>
        </form>
    </div>
</div>
