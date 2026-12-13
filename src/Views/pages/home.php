<?php
/** @var array $featured @var array $areas @var array $agents @var array $types @var array $locations @var array $stats */
use RealEstate\Core\Str;
?>
<section class="hero">
    <div class="container hero-inner">
        <h1>Find a place to live or work in Kosovo</h1>
        <p class="hero-sub"><?= (int) $stats['available'] ?> properties on the market right now, from studios in Peja to family houses in Prishtina.</p>

        <form class="search-panel" action="<?= e(url('/listings')) ?>" method="get">
            <div class="segmented" role="radiogroup" aria-label="Buy or rent">
                <label><input type="radio" name="purpose" value="sale" checked><span>Buy</span></label>
                <label><input type="radio" name="purpose" value="rent"><span>Rent</span></label>
            </div>
            <div class="search-fields">
                <label class="field">
                    <span class="field-label">Location</span>
                    <select name="location">
                        <option value="">Anywhere</option>
                        <?php foreach ($locations as $location): ?>
                            <option value="<?= (int) $location['id'] ?>"><?= e($location['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label class="field">
                    <span class="field-label">Property type</span>
                    <select name="type">
                        <option value="">Any type</option>
                        <?php foreach ($types as $type): ?>
                            <option value="<?= (int) $type['id'] ?>"><?= e($type['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label class="field">
                    <span class="field-label">Max price (€)</span>
                    <input type="number" name="max_price" min="0" step="1000" inputmode="numeric" placeholder="No limit">
                </label>
                <button class="btn btn-primary" type="submit"><?= icon('search') ?>Search</button>
            </div>
        </form>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-head">
            <h2>Featured properties</h2>
            <a class="link-arrow" href="<?= e(url('/listings')) ?>">See all listings<?= icon('arrow-right') ?></a>
        </div>
        <?php if ($featured): ?>
            <div class="grid-cards">
                <?php foreach ($featured as $listing) partial('listing-card', ['listing' => $listing]); ?>
            </div>
        <?php else: ?>
            <p class="empty">No properties are listed yet.</p>
        <?php endif; ?>
    </div>
</section>

<?php if ($areas): ?>
<section class="section section-alt">
    <div class="container">
        <div class="section-head">
            <h2>Browse by area</h2>
        </div>
        <ul class="area-list">
            <?php foreach ($areas as $area): ?>
                <li>
                    <a href="<?= e(url('/listings?purpose=sale&location=' . (int) $area['id'])) ?>">
                        <span class="area-name"><?= e($area['name']) ?></span>
                        <span class="area-meta"><?= plural((int) $area['total'], 'home', 'homes') ?> · from <?= e(money($area['from_price'])) ?></span>
                        <?= icon('arrow-right') ?>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
</section>
<?php endif; ?>

<section class="section">
    <div class="container split">
        <div>
            <h2>Selling or letting a property?</h2>
            <p class="lead">Tell us the address and what you have in mind. An agent who works that area will call you back, usually the same day, with a realistic price based on recent sales nearby.</p>
            <ul class="checklist">
                <li><?= icon('check') ?>Free valuation, no contract needed</li>
                <li><?= icon('check') ?>Professional photos and a floor plan</li>
                <li><?= icon('check') ?>Viewings arranged and attended by your agent</li>
            </ul>
            <a class="btn btn-dark" href="<?= e(url('/contact?topic=' . rawurlencode('Selling my property'))) ?>">Request a valuation</a>
        </div>
        <div class="agent-stack">
            <?php foreach ($agents as $agent): ?>
                <div class="agent-row">
                    <span class="avatar" aria-hidden="true"><?= e(mb_substr($agent['name'], 0, 1) . mb_substr(strrchr($agent['name'], ' ') ?: '', 1, 1)) ?></span>
                    <div>
                        <strong><?= e($agent['name']) ?></strong>
                        <span class="muted"><?= e($agent['agency']) ?> · <?= plural((int) $agent['active_listings'], 'listing', 'listings') ?></span>
                    </div>
                </div>
            <?php endforeach; ?>
            <a class="link-arrow" href="<?= e(url('/agents')) ?>">Meet the team<?= icon('arrow-right') ?></a>
        </div>
    </div>
</section>
