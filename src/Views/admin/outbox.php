<?php
/** @var array $emails */
$canSee = is_admin();
$mask = static fn (string $body): string => $canSee ? $body : preg_replace('#(/reset-password/)[a-f0-9]+#i', '$1••••••••', $body);
?>
<p class="notice"><?= icon('info') ?>Çdo email që dërgon platforma ruhet këtu. Në hostim falas funksioni <code>mail()</code> shpesh është i bllokuar, ndaj lidhjet për rivendosjen e fjalëkalimit mund të merren edhe nga kjo listë.<?= $canSee ? '' : ' Lidhjet janë të fshehura për llogarinë demo.' ?></p>

<?php if ($emails): ?>
    <div class="outbox">
        <?php foreach ($emails as $m): ?>
            <details class="panel outbox-item">
                <summary>
                    <span class="mini-icon"><?= icon('mail') ?></span>
                    <span><strong><?= e($m['subject']) ?></strong><span class="muted block">Për: <?= e($m['recipient']) ?></span></span>
                    <span class="pill <?= $m['sent'] ? '' : 'pill-muted' ?>"><?= $m['sent'] ? 'U dërgua' : 'Vetëm në arkiv' ?></span>
                    <small class="muted"><?= e(time_ago($m['created_at'])) ?></small>
                </summary>
                <pre class="mail-body"><?= e($mask($m['body'])) ?></pre>
            </details>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <div class="panel"><?php partial('empty', ['icon' => 'mail', 'title' => 'Asnjë email ende', 'text' => 'Kur dikush kërkon rivendosjen e fjalëkalimit, email-i shfaqet këtu.']) ?></div>
<?php endif; ?>
