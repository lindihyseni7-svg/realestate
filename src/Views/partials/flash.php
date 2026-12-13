<?php foreach (['success' => 'check', 'error' => 'circle-alert'] as $type => $iconName):
    $message = flash($type);
    if ($message === null) continue; ?>
    <div class="flash flash-<?= $type ?>" role="<?= $type === 'error' ? 'alert' : 'status' ?>">
        <?= icon($iconName) ?><span><?= e($message) ?></span>
    </div>
<?php endforeach; ?>
