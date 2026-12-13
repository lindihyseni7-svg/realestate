<?php
/** @var array $conversations @var ?array $current @var array $messages */
$me = auth_id();
$errors = errors();
?>
<div class="inbox<?= $current ? ' has-thread' : '' ?>">
    <aside class="inbox-list panel panel-flush">
        <?php if ($conversations): ?>
            <ul>
                <?php foreach ($conversations as $c): ?>
                    <li>
                        <a href="<?= e(url('/account/messages/' . (int) $c['id'])) ?>" class="inbox-item<?= $current && (int) $current['id'] === (int) $c['id'] ? ' is-active' : '' ?><?= (int) $c['unread'] > 0 ? ' is-unread' : '' ?>">
                            <img src="<?= e(upload_url($c['cover'])) ?>" alt="" loading="lazy">
                            <span class="inbox-item-text">
                                <strong><?= e($c['other_name']) ?></strong>
                                <span class="inbox-listing"><?= e($c['listing_title']) ?></span>
                                <span class="muted"><?= (int) $c['last_sender'] === $me ? 'Ju: ' : '' ?><?= e(mb_strimwidth((string) $c['last_body'], 0, 70, '…')) ?></span>
                            </span>
                            <span class="inbox-meta"><small><?= e(time_ago($c['updated_at'])) ?></small><?php if ((int) $c['unread'] > 0): ?><span class="nav-badge"><?= (int) $c['unread'] ?></span><?php endif; ?></span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <?php partial('empty', ['icon' => 'message-square', 'title' => 'Ende pa mesazhe', 'text' => 'Te çdo pronë e pronarëve privatë mund t’i shkruani direkt pronarit.', 'action' => ['/properties', 'Shfleto pronat']]) ?>
        <?php endif; ?>
    </aside>

    <section class="thread panel panel-flush">
        <?php if ($current):
            $iAmBuyer = (int) $current['buyer_id'] === $me;
            $other = $iAmBuyer ? $current['owner_name'] : $current['buyer_name'];
            $otherPhone = $iAmBuyer ? $current['owner_phone'] : $current['buyer_phone']; ?>
            <header class="thread-head">
                <a class="back-link inbox-back" href="<?= e(url('/account/messages')) ?>"><?= icon('arrow-left') ?><span class="sr-only">Kthehu</span></a>
                <?= avatar($other) ?>
                <div>
                    <strong><?= e($other) ?></strong>
                    <span class="muted"><?= $iAmBuyer ? 'Pronari' : 'I interesuar' ?><?= $otherPhone ? ' · ' . e($otherPhone) : '' ?></span>
                </div>
                <a class="thread-listing" href="<?= e(url('/properties/' . $current['listing_slug'])) ?>">
                    <img src="<?= e(upload_url($current['cover'])) ?>" alt="" loading="lazy">
                    <span><strong><?= e($current['listing_title']) ?></strong><span class="muted"><?= e(money($current['price'], $current['purpose'])) ?></span></span>
                </a>
            </header>
            <ol class="thread-messages" data-thread>
                <?php $lastDay = null; foreach ($messages as $i => $m):
                    $day = date('Y-m-d', strtotime($m['created_at']));
                    if ($day !== $lastDay): $lastDay = $day; ?>
                        <li class="thread-day"><span><?= e(date_sq($m['created_at'])) ?></span></li>
                    <?php endif; ?>
                    <li class="bubble<?= (int) $m['sender_id'] === $me ? ' bubble-mine' : '' ?>"<?= $i === count($messages) - 1 ? ' id="latest"' : '' ?>>
                        <p><?= nl2br(e($m['body'])) ?></p>
                        <small><?= e(date('H:i', strtotime($m['created_at']))) ?><?php if ((int) $m['sender_id'] === $me): ?> · <?= $m['read_at'] ? 'Lexuar' : 'Dërguar' ?><?php endif; ?></small>
                    </li>
                <?php endforeach; ?>
            </ol>
            <form class="thread-reply" method="post" action="<?= e(url('/account/messages/' . (int) $current['id'])) ?>" data-once>
                <?= csrf_field() ?>
                <label class="sr-only" for="reply-body">Mesazhi</label>
                <textarea id="reply-body" name="body" rows="2" maxlength="2000" required placeholder="Shkruani një përgjigje…" data-enter-submit><?= e(old('body')) ?></textarea>
                <button class="btn btn-primary" type="submit"><?= icon('send') ?><span class="hide-sm">Dërgo</span></button>
                <?php if (isset($errors['body'])): ?><p class="field-error"><?= e($errors['body']) ?></p><?php endif; ?>
            </form>
        <?php else: ?>
            <div class="thread-empty">
                <?= icon('messages-square') ?>
                <p>Zgjidhni një bisedë nga lista.</p>
            </div>
        <?php endif; ?>
    </section>
</div>
