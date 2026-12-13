<?php
/** Simple bar chart from a [date => count] series. @var array $series */
$max = max(1, max($series ?: [0]));
$count = count($series);
$step = $count > 16 ? (int) ceil($count / 8) : ($count > 10 ? 2 : 1);
$i = 0;
?>
<div class="bars" role="img" aria-label="<?= e($label ?? 'Grafik') ?>">
    <?php foreach ($series as $day => $value): ?>
        <div class="bar" title="<?= e(date('d.m', strtotime($day)) . ': ' . $value) ?>">
            <span style="height: <?= round($value / $max * 100, 1) ?>%"></span>
            <small><?= $i++ % $step === 0 ? e(date('j.n', strtotime($day))) : '&nbsp;' ?></small>
        </div>
    <?php endforeach; ?>
</div>
