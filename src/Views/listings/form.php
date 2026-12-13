<?php
/**
 * Listing form shared by owners (/account/listings) and admins (/admin/listings).
 * @var ?array $listing @var array $images @var array $selectedAmenities @var array $types @var array $locations
 * @var array $amenities @var int $maxPhotos @var string $base @var bool $admin @var ?array $agents
 */
use RealEstate\Repositories\ListingRepository;

$withMap = true;
$errors = errors();
$val = static fn (string $key, mixed $default = '') => old($key, $listing[$key] ?? $default);
$checkedAmenities = array_map('intval', (array) old('amenities', $selectedAmenities));
$action = $listing ? url($base . '/' . (int) $listing['id']) : url($base);
$readOnly = $admin && !is_admin();
$disabled = $readOnly ? ' disabled title="Llogari vetëm për shikim"' : '';
$invalid = static fn (string $key) => isset($errors[$key]) ? ' aria-invalid="true"' : '';
$price = $val('price');
$price = is_numeric($price) ? rtrim(rtrim(number_format((float) $price, 2, '.', ''), '0'), '.') : $price;
$locationCoords = array_column(array_map(static fn ($l) => [$l['id'], [(float) $l['latitude'], (float) $l['longitude']]], $locations), 1, 0);
?>
<div class="form-head">
    <a class="back-link" href="<?= e(url($base)) ?>"><?= icon('arrow-left') ?><?= $admin ? 'Të gjitha pronat' : 'Pronat e mia' ?></a>
    <?php if ($listing): ?>
        <div class="btn-row">
            <?php partial('moderation-pill', ['listing' => $listing]) ?>
            <a class="btn btn-ghost" href="<?= e(listing_url($listing)) ?>" target="_blank" rel="noopener"><?= icon('external-link') ?>Shiko në faqe</a>
        </div>
    <?php endif; ?>
</div>

<?php if ($listing && $listing['moderation'] === 'rejected' && $listing['moderation_note']): ?>
    <div class="notice notice-danger"><?= icon('circle-x') ?><div><strong>Prona u refuzua:</strong> <?= e($listing['moderation_note']) ?><?= $admin ? '' : ' Ndryshojeni dhe ruajeni që të shqyrtohet përsëri.' ?></div></div>
<?php elseif ($listing && $listing['moderation'] === 'pending' && !$admin): ?>
    <div class="notice notice-warn"><?= icon('clock') ?><div><strong>Në pritje të aprovimit.</strong> Prona do të shfaqet publikisht pasi ta aprovojë administratori. Mund ta ndryshoni ndërkohë.</div></div>
<?php endif; ?>

<?php if ($admin && $listing): ?>
    <section class="panel moderation-panel">
        <div>
            <h2>Moderimi</h2>
            <p class="muted">
                <?= $listing['owner_name'] ? 'Publikuar nga ' . e($listing['owner_name']) . ' (pronar privat)' : 'Prona e agjencisë' . ($listing['agency_name'] ? ' ' . e($listing['agency_name']) : '') ?>
                · <?= e(date_sq($listing['created_at'], true)) ?>
            </p>
        </div>
        <div class="moderation-actions">
            <?php if ($listing['moderation'] !== 'approved'): ?>
                <form method="post" action="<?= e(url('/admin/listings/' . (int) $listing['id'] . '/moderate')) ?>">
                    <?= csrf_field() ?><input type="hidden" name="decision" value="approved">
                    <button class="btn btn-primary" type="submit"<?= $disabled ?>><?= icon('check') ?>Aprovo</button>
                </form>
            <?php endif; ?>
            <?php if ($listing['moderation'] !== 'rejected'): ?>
                <form method="post" action="<?= e(url('/admin/listings/' . (int) $listing['id'] . '/moderate')) ?>" class="reject-form">
                    <?= csrf_field() ?><input type="hidden" name="decision" value="rejected">
                    <input name="note" placeholder="Arsyeja e refuzimit (e sheh pronari)" maxlength="300" aria-label="Arsyeja e refuzimit" required>
                    <button class="btn btn-danger" type="submit"<?= $disabled ?>><?= icon('x') ?>Refuzo</button>
                </form>
            <?php endif; ?>
        </div>
    </section>
<?php endif; ?>

<?php if ($errors): ?><div class="flash flash-error" role="alert"><?= icon('circle-alert') ?><span>Disa fusha duhet të plotësohen ose të korrigjohen.</span></div><?php endif; ?>

<form method="post" action="<?= e($action) ?>" enctype="multipart/form-data" class="form-grid" id="listing-form" data-once>
    <?= csrf_field() ?>
    <div class="form-main">
        <section class="panel">
            <h2>Bazat</h2>
            <div class="field">
                <span class="field-label">Qëllimi</span>
                <div class="segmented segmented-lg">
                    <?php foreach (ListingRepository::PURPOSES as $key => $label): ?>
                        <label><input type="radio" name="purpose" value="<?= $key ?>"<?= $val('purpose', 'sale') === $key ? ' checked' : '' ?> data-purpose><span><?= $key === 'sale' ? 'Në shitje' : 'Me qira' ?></span></label>
                    <?php endforeach; ?>
                </div>
            </div>
            <label class="field">
                <span class="field-label">Titulli</span>
                <input name="title" value="<?= e($val('title')) ?>" maxlength="160" required placeholder="p.sh. Banesë 2+1 me ballkon në Ulpianë"<?= $invalid('title') ?>>
                <?= field_error('title') ?>
            </label>
            <div class="field-pair">
                <label class="field">
                    <span class="field-label">Kategoria</span>
                    <select name="type_id" required<?= $invalid('type_id') ?> data-type-select>
                        <option value="">Zgjidhni…</option>
                        <?php foreach ($types as $type): ?>
                            <option value="<?= (int) $type['id'] ?>" data-rooms="<?= (int) $type['has_rooms'] ?>"<?= (string) $val('type_id') === (string) $type['id'] ? ' selected' : '' ?>><?= e($type['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?= field_error('type_id') ?>
                </label>
                <label class="field">
                    <span class="field-label">Qyteti</span>
                    <select name="location_id" required<?= $invalid('location_id') ?> data-location-select>
                        <option value="">Zgjidhni…</option>
                        <?php foreach ($locations as $loc): ?>
                            <option value="<?= (int) $loc['id'] ?>"<?= (string) $val('location_id') === (string) $loc['id'] ? ' selected' : '' ?>><?= e($loc['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?= field_error('location_id') ?>
                </label>
            </div>
            <label class="field">
                <span class="field-label">Adresa</span>
                <input name="address" value="<?= e($val('address')) ?>" maxlength="190" required placeholder="Rruga, lagjja, qyteti"<?= $invalid('address') ?>>
                <?= field_error('address') ?>
            </label>
            <label class="field">
                <span class="field-label">Përshkrimi</span>
                <textarea name="description" rows="8" maxlength="5000" required placeholder="Gjendja, orientimi, çfarë ka përreth, kushtet e pagesës…"<?= $invalid('description') ?> data-counter="5000"><?= e($val('description')) ?></textarea>
                <span class="field-help">Të paktën 40 karaktere. Lini një rresht bosh mes paragrafëve. <span data-counter-label></span></span>
                <?= field_error('description') ?>
            </label>
        </section>

        <section class="panel">
            <h2>Madhësia dhe ndarja</h2>
            <div class="field-row">
                <label class="field">
                    <span class="field-label">Sipërfaqja (m²)</span>
                    <input type="number" name="area_m2" value="<?= e($val('area_m2')) ?>" min="1" step="1" required<?= $invalid('area_m2') ?>>
                    <?= field_error('area_m2') ?>
                </label>
                <?php foreach (['bedrooms' => 'Dhoma gjumi', 'bathrooms' => 'Banjo'] as $key => $label): ?>
                    <label class="field" data-rooms-field>
                        <span class="field-label"><?= e($label) ?></span>
                        <input type="number" name="<?= $key ?>" value="<?= e($val($key)) ?>" min="0" max="50" step="1"<?= $invalid($key) ?>>
                        <?= field_error($key) ?>
                    </label>
                <?php endforeach; ?>
                <label class="field">
                    <span class="field-label">Kati <em>(0 = përdhesë)</em></span>
                    <input type="number" name="floor" value="<?= e($val('floor')) ?>" min="-3" max="100" step="1"<?= $invalid('floor') ?>>
                    <?= field_error('floor') ?>
                </label>
                <label class="field">
                    <span class="field-label">Viti i ndërtimit</span>
                    <input type="number" name="year_built" value="<?= e($val('year_built')) ?>" min="1800" max="<?= (int) date('Y') + 5 ?>" step="1"<?= $invalid('year_built') ?>>
                    <?= field_error('year_built') ?>
                </label>
            </div>
            <label class="check"><input type="checkbox" name="has_elevator" value="1"<?= (int) $val('has_elevator', 0) === 1 ? ' checked' : '' ?>>Ndërtesa ka ashensor</label>
            <fieldset class="field mt">
                <legend class="field-label">Karakteristikat</legend>
                <div class="check-grid">
                    <?php foreach ($amenities as $amenity): ?>
                        <label class="check"><input type="checkbox" name="amenities[]" value="<?= (int) $amenity['id'] ?>"<?= in_array((int) $amenity['id'], $checkedAmenities, true) ? ' checked' : '' ?>><?= e($amenity['name']) ?></label>
                    <?php endforeach; ?>
                </div>
            </fieldset>
        </section>

        <section class="panel">
            <div class="panel-head">
                <h2>Vendi në hartë</h2>
                <button class="btn btn-small" type="button" data-pin-clear>Hiqe shenjën</button>
            </div>
            <p class="muted">Klikoni në hartë për të shënuar vendin e saktë të pronës. Nëse nuk e shënoni, në hartë shfaqet qendra e qytetit.</p>
            <div class="map-box map-box-sm" data-pin-map data-coords='<?= e(json_encode($locationCoords)) ?>'></div>
            <input type="hidden" name="latitude" value="<?= e($val('latitude')) ?>" data-pin-lat>
            <input type="hidden" name="longitude" value="<?= e($val('longitude')) ?>" data-pin-lng>
            <?= field_error('latitude') ?>
        </section>

        <?php if (!$listing): ?>
            <section class="panel">
                <h2>Fotot</h2>
                <label class="dropzone" data-dropzone>
                    <?= icon('image-plus') ?>
                    <span>Zgjidhni deri në <?= $maxPhotos ?> foto (JPG, PNG ose WebP, deri në 5 MB secila). E para bëhet foto kryesore.</span>
                    <input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple data-file-count>
                    <small class="muted" data-file-label></small>
                </label>
                <div class="photo-preview" data-photo-preview></div>
            </section>
        <?php endif; ?>
    </div>

    <aside class="form-side">
        <section class="panel">
            <h2>Çmimi dhe statusi</h2>
            <label class="field">
                <span class="field-label" data-price-label><?= $val('purpose', 'sale') === 'rent' ? 'Qiraja mujore (€)' : 'Çmimi (€)' ?></span>
                <input type="number" name="price" value="<?= e($price) ?>" min="1" step="any" required<?= $invalid('price') ?>>
                <?= field_error('price') ?>
            </label>
            <?php if ($listing): ?>
                <label class="field">
                    <span class="field-label">Statusi</span>
                    <select name="status">
                        <?php foreach (ListingRepository::STATUSES as $key => $label): ?>
                            <option value="<?= $key ?>"<?= $val('status', 'available') === $key ? ' selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <span class="field-help">Pronat e shitura ose të dhëna hiqen nga kërkimi.</span>
                </label>
            <?php endif; ?>
            <?php if ($admin): ?>
                <label class="field">
                    <span class="field-label">Agjenti</span>
                    <select name="agent_id"<?= $invalid('agent_id') ?>>
                        <option value=""><?= $listing && $listing['owner_id'] ? 'Pa agjent (pronar privat)' : 'Pa agjent' ?></option>
                        <?php foreach ($agents ?? [] as $agent): ?>
                            <option value="<?= (int) $agent['id'] ?>"<?= (string) $val('agent_id') === (string) $agent['id'] ? ' selected' : '' ?>><?= e($agent['name']) ?><?= $agent['agency_name'] ? ' · ' . e($agent['agency_name']) : '' ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?= field_error('agent_id') ?>
                </label>
                <label class="check"><input type="checkbox" name="is_featured" value="1"<?= (int) $val('is_featured', 0) === 1 ? ' checked' : '' ?>>E përzgjedhur në ballinë</label>
                <label class="check"><input type="checkbox" name="is_verified" value="1"<?= (int) $val('is_verified', 0) === 1 ? ' checked' : '' ?>>E verifikuar (dokumentet u kontrolluan)</label>
            <?php elseif (!$listing): ?>
                <p class="field-help"><?= setting('moderate_new_listings', '1') === '1' ? 'Pas ruajtjes, prona shqyrtohet nga administratori para se të publikohet.' : 'Prona publikohet menjëherë pas ruajtjes.' ?></p>
            <?php endif; ?>
        </section>
        <div class="form-actions">
            <button class="btn btn-primary btn-block btn-lg" type="submit"<?= $disabled ?>><?= $listing ? 'Ruaj ndryshimet' : ($admin ? 'Krijo pronën' : 'Publiko pronën') ?></button>
        </div>
    </aside>
</form>

<?php if ($listing): ?>
    <section class="panel" id="photos">
        <div class="panel-head">
            <h2>Fotot <span class="muted">(<?= count($images) ?>/<?= $maxPhotos ?>)</span></h2>
        </div>
        <?php if ($images): ?>
            <ul class="photo-grid">
                <?php foreach ($images as $i => $image): ?>
                    <li>
                        <img src="<?= e(upload_url($image['path'])) ?>" alt="" loading="lazy">
                        <?php if ($i === 0): ?><span class="photo-badge">Kryesore</span><?php endif; ?>
                        <div class="photo-actions">
                            <?php if ($i > 0): ?>
                                <form method="post" action="<?= e(url($base . '/' . (int) $listing['id'] . '/photos/' . (int) $image['id'] . '/cover')) ?>">
                                    <?= csrf_field() ?><button class="btn btn-small" type="submit"<?= $disabled ?>>Bëje kryesore</button>
                                </form>
                            <?php endif; ?>
                            <form method="post" action="<?= e(url($base . '/' . (int) $listing['id'] . '/photos/' . (int) $image['id'] . '/delete')) ?>" data-confirm="Ta heqim këtë foto?">
                                <?= csrf_field() ?><button class="btn btn-small btn-danger" type="submit"<?= $disabled ?>>Hiqe</button>
                            </form>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p class="muted">Ende pa foto. Pronat me foto marrin shumë më tepër interesim.</p>
        <?php endif; ?>
        <?php if (count($images) < $maxPhotos): ?>
            <form method="post" action="<?= e(url($base . '/' . (int) $listing['id'] . '/photos')) ?>" enctype="multipart/form-data" class="upload-row" data-once>
                <?= csrf_field() ?>
                <input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple required aria-label="Fotot">
                <button class="btn btn-ghost" type="submit"<?= $disabled ?>><?= icon('upload') ?>Ngarko</button>
            </form>
        <?php endif; ?>
    </section>

    <section class="panel danger-zone">
        <div>
            <h2>Fshi pronën</h2>
            <p class="muted">Heq pronën, fotot e saj dhe bisedat për të. Për ta hequr vetëm nga kërkimi, ndryshoni statusin në “E shitur / dhënë”.</p>
        </div>
        <form method="post" action="<?= e(url($base . '/' . (int) $listing['id'] . '/delete')) ?>" data-confirm="Ta fshijmë këtë pronë me të gjitha fotot? Ky veprim nuk kthehet.">
            <?= csrf_field() ?>
            <button class="btn btn-danger" type="submit"<?= $disabled ?>><?= icon('trash-2') ?>Fshi</button>
        </form>
    </section>
<?php endif; ?>
