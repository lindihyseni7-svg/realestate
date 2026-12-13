<?php /** @var float|int $price */ $compact ??= false; ?>
<div class="mortgage<?= $compact ? ' panel' : '' ?>" data-mortgage>
    <?php if ($compact): ?><h2><?= icon('calculator') ?>Kësti mujor i kredisë</h2><?php endif; ?>
    <div class="field-pair">
        <label class="field">
            <span class="field-label">Çmimi i pronës (€)</span>
            <input type="number" min="0" step="1000" value="<?= (int) $price ?>" data-m="price" inputmode="numeric">
        </label>
        <label class="field">
            <span class="field-label">Paradhënia (%)</span>
            <input type="number" min="0" max="100" step="5" value="20" data-m="down" inputmode="numeric">
        </label>
    </div>
    <div class="field-pair">
        <label class="field">
            <span class="field-label">Kamata vjetore (%)</span>
            <input type="number" min="0" max="30" step="0.1" value="5.9" data-m="rate" inputmode="decimal">
        </label>
        <label class="field">
            <span class="field-label">Afati (vite)</span>
            <select data-m="years">
                <?php foreach ([5, 10, 15, 20, 25, 30] as $y): ?>
                    <option value="<?= $y ?>"<?= $y === 20 ? ' selected' : '' ?>><?= $y ?> vjet</option>
                <?php endforeach; ?>
            </select>
        </label>
    </div>
    <div class="mortgage-result">
        <span>Kësti mujor i përafërt</span>
        <strong data-m="monthly">–</strong>
        <dl class="mortgage-breakdown">
            <div><dt>Shuma e kredisë</dt><dd data-m="loan">–</dd></div>
            <div><dt>Paradhënia</dt><dd data-m="downAmount">–</dd></div>
            <div><dt>Kamata gjithsej</dt><dd data-m="interest">–</dd></div>
            <div><dt>Pagesa gjithsej</dt><dd data-m="total">–</dd></div>
        </dl>
    </div>
    <p class="fine-print">Llogaritje e përafërt me këste të barabarta (anuitet). Banka cakton kamatën përfundimtare pas vlerësimit të të ardhurave.</p>
</div>
