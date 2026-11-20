<?php

/**
 * @var string $title
 * @var array<string, mixed>|null $product
 * @var array<string, string> $errors
 * @var array<string, mixed> $old
 * @var string $action
 */

$isEdit = $product !== null;

/** Prefer re-submitted input, then the stored row, then a default. */
$value = static function (string $key, $fallback = '') use ($old, $product) {
    if (array_key_exists($key, $old)) {
        return (string) $old[$key];
    }
    if ($product !== null && array_key_exists($key, $product)) {
        return (string) $product[$key];
    }
    return (string) $fallback;
};

?>
<?= $this->extend('admin/layout') ?>

<?= $this->section('content') ?>
<div class="panel-head">
    <p class="panel-sub">
        <?php if ($isEdit): ?>
            The slug and image filename are fixed after creation, so renaming never breaks the product image.
        <?php else: ?>
            An image is required. It is re-encoded to WebP on upload.
        <?php endif; ?>
    </p>
    <a class="admin-btn admin-btn--ghost" href="<?= base_url('admin/products') ?>">&larr; Back to products</a>
</div>

<?php if (! empty($errors)): ?>
    <div class="flash-error">
        <?php foreach ($errors as $error): ?>
            <p><?= esc($error) ?></p>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="panel">
    <form method="post" action="<?= esc($action) ?>" enctype="multipart/form-data">
        <?= csrf_field() ?>

        <div class="form-grid">
            <div class="form-field form-field--full">
                <label class="form-label" for="p_name">Name</label>
                <input class="form-input" type="text" id="p_name" name="name" required maxlength="100"
                       value="<?= esc($value('name')) ?>">
            </div>

            <div class="form-field form-field--full">
                <label class="form-label" for="p_description">Tasting notes</label>
                <input class="form-input" type="text" id="p_description" name="description" maxlength="255"
                       value="<?= esc($value('description')) ?>">
                <p class="form-hint">Short line shown on the product card, e.g. &ldquo;Cocoa Nibs, Spiced Plum &amp; Brown Butter&rdquo;.</p>
            </div>

            <div class="form-field">
                <label class="form-label" for="p_price">Price (&#8369;)</label>
                <input class="form-input" type="text" inputmode="decimal" id="p_price" name="price" required
                       value="<?= esc($value('price')) ?>">
            </div>

            <div class="form-field">
                <label class="form-label" for="p_stock">Stock</label>
                <input class="form-input" type="number" id="p_stock" name="stock" min="0" step="1" required
                       value="<?= esc($value('stock', '0')) ?>">
                <p class="form-hint">Zero shows as &ldquo;Out of stock&rdquo;.</p>
            </div>  

            <div class="form-field">
                <label class="form-label" for="p_roast">Roast</label>
                <select class="form-select" id="p_roast" name="roast" required>
                    <option value="">Choose&hellip;</option>
                    <?php foreach (roastOptions() as $roast): ?>
                        <option value="<?= esc($roast) ?>" <?= $value('roast') === $roast ? 'selected' : '' ?>>
                            <?= esc(roastLabel($roast)) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-field">
                <label class="form-label" for="p_badge">Badge</label>
                <select class="form-select" id="p_badge" name="badge">
                    <?php foreach (badgeOptions() as $value2 => $label): ?>
                        <option value="<?= esc($value2) ?>" <?= $value('badge') === $value2 ? 'selected' : '' ?>>
                            <?= esc($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <p class="form-hint">The badge also decides what the homepage &ldquo;Popular Picks&rdquo; shows.</p>
            </div>

            <div class="form-field">
                <label class="form-label" for="p_origin">Origin</label>
                <input class="form-input" type="text" id="p_origin" name="origin" maxlength="100"
                       value="<?= esc($value('origin')) ?>">
            </div>

            <div class="form-field">
                <label class="form-label" for="p_brew">Brew method</label>
                <input class="form-input" type="text" id="p_brew" name="brew" maxlength="50"
                       value="<?= esc($value('brew')) ?>">
            </div>

            <div class="form-field form-field--full">
                <label class="form-label" for="p_image">Image</label>
                <?php if ($isEdit && ! empty($product['image'])): ?>
                    <div class="form-current">
                        <img class="admin-thumb" src="<?= productImageUrl($product['image']) ?>" alt="" width="44" height="44">
                        <span class="form-hint">Leave empty to keep the current image.</span>
                    </div>
                <?php endif; ?>
                <input class="form-input" type="file" id="p_image" name="image" accept="image/jpeg,image/png,image/webp"
                       <?= $isEdit ? '' : 'required' ?>>
                <p class="form-hint">JPG, PNG or WebP up to 5&nbsp;MB. Re-encoded to WebP on upload.</p>
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="admin-btn"><?= $isEdit ? 'Save changes' : 'Add product' ?></button>
            <a class="admin-btn admin-btn--ghost" href="<?= base_url('admin/products') ?>">Cancel</a>
        </div>
    </form>
</div>
<?php if ($isEdit): ?>
    <section class="admin-danger-zone" aria-labelledby="danger-zone-title">
        <div>
            <h2 id="danger-zone-title">Danger zone</h2>
            <p>Permanently delete this product only if it has never appeared in an order. Use Retire to hide a product while keeping it restorable.</p>
        </div>
        <form method="post" action="<?= base_url('admin/products/' . (int) $product['id'] . '/delete') ?>">
            <?= csrf_field() ?>
            <button type="submit" class="admin-btn admin-btn--danger"
                    data-confirm="Permanently delete <?= esc($product['name']) ?>? This cannot be undone.">Delete permanently</button>
        </form>
    </section>
<?php endif; ?>
<?= $this->endSection() ?>
