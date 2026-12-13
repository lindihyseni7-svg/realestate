<?php
/** @var array $topics */
$errors = errors();
$topic = old('topic', in_array($_GET['topic'] ?? '', $topics, true) ? $_GET['topic'] : '');
?>
<div class="container page">
    <div class="contact-layout">
        <div>
            <h1>Get in touch</h1>
            <p class="lead">Questions about a listing, a valuation, or renting out your flat. Write to us and the right agent will reply.</p>
            <dl class="contact-details">
                <div><dt><?= icon('map-pin') ?>Office</dt><dd>Rr. Nëna Terezë 12, 10000 Prishtinë</dd></div>
                <div><dt><?= icon('phone') ?>Phone</dt><dd><a href="tel:+38344100100">+383 44 100 100</a></dd></div>
                <div><dt><?= icon('mail') ?>Email</dt><dd><a href="mailto:hello@prona.test">hello@prona.test</a></dd></div>
                <div><dt><?= icon('clock') ?>Hours</dt><dd>Mon–Fri 9:00–18:00, Sat 10:00–14:00</dd></div>
            </dl>
        </div>
        <form class="panel" method="post" action="<?= e(url('/contact')) ?>" novalidate>
            <?= csrf_field() ?>
            <?= honeypot_field() ?>
            <div class="field-pair">
                <label class="field">
                    <span class="field-label">First name</span>
                    <input name="first_name" value="<?= e(old('first_name')) ?>" autocomplete="given-name" maxlength="30" required<?= isset($errors['first_name']) ? ' aria-invalid="true"' : '' ?>>
                    <?= field_error('first_name') ?>
                </label>
                <label class="field">
                    <span class="field-label">Last name</span>
                    <input name="last_name" value="<?= e(old('last_name')) ?>" autocomplete="family-name" maxlength="30" required<?= isset($errors['last_name']) ? ' aria-invalid="true"' : '' ?>>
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
                    <span class="field-label">Phone <em>optional</em></span>
                    <input type="tel" name="phone" value="<?= e(old('phone')) ?>" autocomplete="tel"<?= isset($errors['phone']) ? ' aria-invalid="true"' : '' ?>>
                    <?= field_error('phone') ?>
                </label>
            </div>
            <label class="field">
                <span class="field-label">What is it about?</span>
                <select name="topic" required<?= isset($errors['topic']) ? ' aria-invalid="true"' : '' ?>>
                    <option value="">Choose one</option>
                    <?php foreach ($topics as $t): ?>
                        <option<?= $t === $topic ? ' selected' : '' ?>><?= e($t) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= field_error('topic') ?>
            </label>
            <label class="field">
                <span class="field-label">Message</span>
                <textarea name="message" rows="6" maxlength="2000" required<?= isset($errors['message']) ? ' aria-invalid="true"' : '' ?>><?= e(old('message')) ?></textarea>
                <?= field_error('message') ?>
            </label>
            <button class="btn btn-primary" type="submit">Send message</button>
        </form>
    </div>
</div>
