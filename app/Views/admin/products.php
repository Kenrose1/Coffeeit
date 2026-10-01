<?php

/**
 * @var string $title
 * @var list<array<string, mixed>> $products
 */

?>
<?= $this->extend('admin/layout') ?>

<?= $this->section('content') ?>
<?php
$liveCount = count(array_filter($products, static fn ($p) => (int) ($p['is_active'] ?? 1) === 1));
$totalCount = count($products);
$countLabel = $liveCount === $totalCount
    ? $totalCount . ' product' . ($totalCount === 1 ? '' : 's')
    : $liveCount . ' live, ' . ($totalCount - $liveCount) . ' retired';
?>
<div class="panel-head">
    <p class="panel-sub"><?= esc($countLabel) ?> · changes go live on the storefront immediately.</p>
    <a class="admin-btn" href="<?= base_url('admin/products/create') ?>">+ Add Product</a>
</div>

<div class="panel">
    <?php if (empty($products)): ?>
        <div class="empty-state">
            <div class="empty-icon" aria-hidden="true">&#9749;</div>
            <h2>No products yet</h2>
            <p>Add your first roast to start the catalog.</p>
        </div>
    <?php else: ?>
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Image</th>
                    <th>Product</th>
                    <th>Roast</th>
                    <th>Badge</th>
                    <th>Price</th>
                    <th>Stock</th>
                    <th><span class="sr-only">Actions</span></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($products as $product): ?>
                    <?php
                    $badge = (string) ($product['badge'] ?? '');
                    $badgeClass = badgeClass($badge, 'admin');
                    $meta = array_filter([
                        (string) ($product['origin'] ?? ''),
                        (string) ($product['brew'] ?? ''),
                    ]);
                    ?>
                    <?php $isActive = (int) ($product['is_active'] ?? 1) === 1; ?>
                    <tr<?= $isActive ? '' : ' class="admin-row--retired"' ?>>
                        <td>
                            <img class="admin-thumb" src="<?= productImageUrl($product['image']) ?>"
                                 alt="" width="44" height="44" loading="lazy">
                        </td>
                        <td>
                            <?= esc($product['name']) ?>
                            <?php if ($meta !== []): ?>
                                <span class="admin-meta"><?= esc(implode(' · ', $meta)) ?></span>
                            <?php endif; ?>
                        </td>
                        <td><span class="admin-tag"><?= esc(roastLabel($product['roast'])) ?></span></td>
                        <td>
                            <?php if ($badgeClass !== ''): ?>
                                <span class="<?= esc($badgeClass) ?>"><?= esc($badge) ?></span>
                            <?php else: ?>
                                <span class="admin-meta">&mdash;</span>
                            <?php endif; ?>
                        </td>
                        <td><?= esc(formatPrice($product['price'])) ?></td>
                        <td>
                            <?php if ((int) $product['stock'] === 0): ?>
                                <span class="admin-stock-out">Out of stock</span>
                            <?php else: ?>
                                <?= (int) $product['stock'] ?>
                            <?php endif; ?>
                        </td>
                        <td class="admin-actions">
                            <a class="admin-btn admin-btn--ghost" href="<?= base_url('admin/products/' . (int) $product['id'] . '/edit') ?>">Edit</a>
                            <?php if ($isActive): ?>
                                <form method="post" class="admin-inline-form" action="<?= base_url('admin/products/' . (int) $product['id'] . '/retire') ?>">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="admin-btn admin-btn--danger"
                                            data-confirm="Retire <?= esc($product['name']) ?>? This hides it from the store.">Retire</button>
                                </form>
                            <?php else: ?>
                                <form method="post" class="admin-inline-form" action="<?= base_url('admin/products/' . (int) $product['id'] . '/restore') ?>">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="admin-btn admin-btn--ghost">Restore</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>
