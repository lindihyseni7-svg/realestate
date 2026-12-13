<?php
/** @var ?array $listing @var array $images @var array $selectedAmenities @var array $types @var array $locations @var array $agents @var array $amenities */
use RealEstate\Repositories\ListingRepository;
$errors = errors();
$val = static fn (string $key, mixed $default = '') => old($key, $listing[$key] ?? $default);
$checkedAmenities = array_map('intval', (array) old('amenities', $selectedAmenities));
$action = $listing ? url('/admin/listings/' . (int) $listing['id']) : url('/admin/listings');
$canEdit = is_admin();
$fieldAttrs = static fn (string $key) => isset($errors[$key]) ? ' aria-invalid="true"' : '';
?>
<div class="form-head">
    <a class="back-link" href="<?= e(url('/admin/listings')) ?>"><?= icon('arrow-left') ?>All listings</a>
    <?php if ($listing && $listing['status'] !== 'sold'): ?>
        <a class="btn btn-ghost" href="<?= e(url('/listings/' . $listing['slug'])) ?>" target="_blank" rel="noopener"><?= icon('external-link') ?>View on website</a>
    <?php endif; ?>
</div>

<?php if ($errors): ?><div class="flash flash-error" role="alert"><?= icon('alert-circle') ?><span>Some fields need attention.</span></div><?php endif; ?>

<form method="post" action="<?= e($action) ?>" enctype="multipart/form-data" class="form-grid" id="listing-form">
    <?= csrf_field() ?>
    <div class="form-main">
        <section class="panel">
            <h2>Basics</h2>
            <label class="field">
                <span class="field-label">Title</span>
                <input name="title" value="<?= e($val('title')) ?>" maxlength="160" required<?= $fieldAttrs('title') ?>>
                <?= field_error('title') ?>
            </label>
            <label class="field">
                <span class="field-label">Address</span>
                <input name="address" value="<?= e($val('address')) ?>" maxlength="255" required<?= $fieldAttrs('address') ?>>
                <?= field_error('address') ?>
            </label>
            <label class="field">
                <span class="field-label">Description</span>
                <textarea name="description" rows="8" maxlength="5000" required<?= $fieldAttrs('description') ?>><?= e($val('description')) ?></textarea>
                <span class="field-help">Leave an empty line between paragraphs.</span>
                <?= field_error('description') ?>
            </label>
        </section>

        <section class="panel">
            <h2>Size and layout</h2>
            <div class="field-row">
                <?php foreach (['area_m2' => 'Area (m²)', 'bedrooms' => 'Bedrooms', 'bathrooms' => 'Bathrooms', 'floor' => 'Floor', 'year_built' => 'Year built'] as $key => $label): ?>
                    <label class="field">
                        <span class="field-label"><?= e($label) ?></span>
                        <input type="number" name="<?= $key ?>" value="<?= e($val($key)) ?>" step="1"<?= $fieldAttrs($key) ?>>
                        <?= field_error($key) ?>
                    </label>
                <?php endforeach; ?>
            </div>
            <fieldset class="field">
                <legend class="field-label">Features</legend>
                <div class="check-grid">
                    <?php foreach ($amenities as $amenity): ?>
                        <label class="check"><input type="checkbox" name="amenities[]" value="<?= (int) $amenity['id'] ?>"<?= in_array((int) $amenity['id'], $checkedAmenities, true) ? ' checked' : '' ?>><?= e($amenity['name']) ?></label>
                    <?php endforeach; ?>
                </div>
            </fieldset>
        </section>

        <?php if (!$listing): ?>
            <section class="panel">
                <h2>Photos</h2>
                <label class="dropzone">
                    <?= icon('image-plus') ?>
                    <span>Choose up to 12 photos (JPG, PNG or WebP, max 5 MB each). The first one becomes the cover.</span>
                    <input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple data-file-count>
                    <small class="muted" data-file-label></small>
                </label>
            </section>
        <?php endif; ?>
    </div>

    <aside class="form-side">
        <section class="panel">
            <h2>Publishing</h2>
            <label class="field">
                <span class="field-label">Listed for</span>
                <select name="purpose"<?= $fieldAttrs('purpose') ?>>
                    <?php foreach (ListingRepository::PURPOSES as $key => $label): ?>
                        <option value="<?= $key ?>"<?= $val('purpose', 'sale') === $key ? ' selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="field">
                <span class="field-label">Price (€)</span>
                <input type="number" name="price" value="<?= e(is_numeric($val('price')) ? rtrim(rtrim(number_format((float) $val('price'), 2, '.', ''), '0'), '.') : $val('price')) ?>" min="1" step="any" required<?= $fieldAttrs('price') ?>>
                <span class="field-help">Monthly rent for rentals.</span>
                <?= field_error('price') ?>
            </label>
            <label class="field">
                <span class="field-label">Status</span>
                <select name="status">
                    <?php foreach (ListingRepository::STATUSES as $key => $label): ?>
                        <option value="<?= $key ?>"<?= $val('status', 'available') === $key ? ' selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
                <span class="field-help">Sold or let listings are hidden from the website.</span>
            </label>
            <label class="check"><input type="checkbox" name="is_featured" value="1"<?= (int) $val('is_featured', 0) === 1 || old('is_featured') === '1' ? ' checked' : '' ?>>Show on the home page</label>
        </section>
        <section class="panel">
            <h2>Classification</h2>
            <?php foreach ([['type_id', 'Property type', $types, true], ['location_id', 'Location', $locations, false], ['agent_id', 'Agent', $agents, true]] as [$key, $label, $options, $required]): ?>
                <label class="field">
                    <span class="field-label"><?= e($label) ?></span>
                    <select name="<?= $key ?>"<?= $required ? ' required' : '' ?><?= $fieldAttrs($key) ?>>
                        <option value=""><?= $required ? 'Choose…' : 'Not set' ?></option>
                        <?php foreach ($options as $option): ?>
                            <option value="<?= (int) $option['id'] ?>"<?= (string) $val($key) === (string) $option['id'] ? ' selected' : '' ?>><?= e($option['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?= field_error($key) ?>
                </label>
            <?php endforeach; ?>
        </section>
        <div class="form-actions">
            <button class="btn btn-primary btn-block" type="submit"<?= $canEdit ? '' : ' disabled title="Read-only account"' ?>><?= $listing ? 'Save changes' : 'Create listing' ?></button>
        </div>
    </aside>
</form>

<?php if ($listing): ?>
    <section class="panel" id="photos">
        <div class="panel-head">
            <h2>Photos <span class="muted">(<?= count($images) ?>/12)</span></h2>
        </div>
        <?php if ($images): ?>
            <ul class="photo-grid">
                <?php foreach ($images as $i => $image): ?>
                    <li>
                        <img src="<?= e(upload_url($image['path'])) ?>" alt="" loading="lazy">
                        <?php if ($i === 0): ?><span class="photo-badge">Cover</span><?php endif; ?>
                        <div class="photo-actions">
                            <?php if ($i > 0): ?>
                                <form method="post" action="<?= e(url('/admin/listings/' . (int) $listing['id'] . '/photos/' . (int) $image['id'] . '/cover')) ?>">
                                    <?= csrf_field() ?><button class="btn btn-small" type="submit"<?= $canEdit ? '' : ' disabled' ?>>Make cover</button>
                                </form>
                            <?php endif; ?>
                            <form method="post" action="<?= e(url('/admin/listings/' . (int) $listing['id'] . '/photos/' . (int) $image['id'] . '/delete')) ?>" data-confirm="Remove this photo?">
                                <?= csrf_field() ?><button class="btn btn-small btn-danger" type="submit"<?= $canEdit ? '' : ' disabled' ?>>Remove</button>
                            </form>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p class="muted">No photos yet. Listings with photos get far more inquiries.</p>
        <?php endif; ?>
        <?php if (count($images) < 12): ?>
            <form method="post" action="<?= e(url('/admin/listings/' . (int) $listing['id'] . '/photos')) ?>" enctype="multipart/form-data" class="upload-row">
                <?= csrf_field() ?>
                <input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple required aria-label="Photos">
                <button class="btn btn-ghost" type="submit"<?= $canEdit ? '' : ' disabled' ?>><?= icon('upload') ?>Upload</button>
            </form>
        <?php endif; ?>
    </section>

    <section class="panel danger-zone">
        <div>
            <h2>Delete listing</h2>
            <p class="muted">Removes the listing and its photos. Inquiries are kept. To take it off the website without deleting, set the status to Sold / Let.</p>
        </div>
        <form method="post" action="<?= e(url('/admin/listings/' . (int) $listing['id'] . '/delete')) ?>" data-confirm="Delete this listing and all of its photos? This can't be undone.">
            <?= csrf_field() ?>
            <button class="btn btn-danger" type="submit"<?= $canEdit ? '' : ' disabled' ?>><?= icon('trash-2') ?>Delete</button>
        </form>
    </section>
<?php endif; ?>
