<?php $seg = strtolower(service('request')->getUri()->getSegment(2) ?? 'overview'); ?>
<aside class="admin-sidebar" aria-label="Admin">
    <a class="admin-brand" href="/admin/overview">
        <img src="<?= base_url('images/logo.jpg') ?>" alt="CoffeeIT logo" width="32" height="32">
        <span>CoffeeIt</span>
    </a>
    <ul class="admin-links">
        <li><a href="/admin/overview" <?= $seg === 'overview' ? 'aria-current="page"' : '' ?>>Overview</a></li>
        <li><a href="/admin/analytics" <?= $seg === 'analytics' ? 'aria-current="page"' : '' ?>>Analytics</a></li>
        <li><a href="/admin/products" <?= $seg === 'products' ? 'aria-current="page"' : '' ?>>Product List</a></li>
        <li><a href="/admin/orders" <?= $seg === 'orders' ? 'aria-current="page"' : '' ?>>Orders</a></li>
        <li><a href="/admin/users" <?= $seg === 'users' ? 'aria-current="page"' : '' ?>>Users</a></li>
    </ul>
    <a class="admin-view-site" href="/">&larr; View site</a>
</aside>
