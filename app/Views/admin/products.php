<?= $this->extend('admin/layout') ?>

<?= $this->section('content') ?>
<div class="panel-head">
    <p class="panel-sub">Static preview. Editing arrives with the functional build.</p>
    <button type="button" class="admin-btn" disabled title="Coming soon">+ Add Product</button>
</div>

<div class="panel">
    <table class="admin-table">
        <thead>
            <tr>
                <th>Product</th>
                <th>Badge</th>
                <th>Price</th>
                <th>Stock</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($products as $product): ?>
                <tr>
                    <td><?= esc($product['name']) ?></td>
                    <td><span class="admin-badge <?= esc($product['badge_class']) ?>"><?= esc($product['badge']) ?></span></td>
                    <td><?= esc($product['price']) ?></td>
                    <td><?= esc($product['stock']) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?= $this->endSection() ?>
