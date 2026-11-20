<?php
/**
 * @var list<array<string, mixed>> $products
 */
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="CoffeeIT products">
    <title>Products - CoffeeIT</title>
    <link rel="stylesheet" href="<?= base_url('css/design-system.css') ?>">
    <link rel="stylesheet" href="<?= base_url('css/components.css') ?>">
</head>

<body class="products-body">
    <?= $this->include('partials/nav') ?>
    <div class="about-banner">
        <div class="container">
            <p class="about-eyebrow">Shop</p>
            <h1>Find your blend.</h1>
        </div>
    </div>
    <main id="main-content" class="container">
        <div class="products-toolbar">
            <div class="search-bar">
                <!-- Change in the future for Search Icon Image -->
                <svg class="search-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                <input type="search" id="search_input" placeholder="Search roasts, origins, brew methods…" aria-label="Search products" autocomplete="off">
                <button type="button" class="search-btn" id="search_btn">Search</button>
            </div>
        </div>

        <?php $counts = roastCount($products); ?>
        <div class="roast-filters" id="roast_filters" role="group" aria-label="Filter products by roast level">
            <button type="button" class="roast-chip is-active" data-roast="all" aria-pressed="true">
                All<span class="roast-chip-count"><?= count($products) ?></span>
            </button>
            <?php foreach (roastOptions() as $roast): ?>
                <button type="button" class="roast-chip" data-roast="<?= esc($roast) ?>" aria-pressed="false">
                    <?= esc(roastLabel($roast)) ?><span class="roast-chip-count"><?= (int) $counts[$roast] ?></span>
                </button>
            <?php endforeach; ?>
        </div>

        <p class="catalog-count" id="catalog_count" aria-hidden="true" hidden></p>

        <div class="product-grid product-grid--catalog" id="catalog_grid">
            <?php foreach ($products as $product): ?>
                <?php
                $haystack = strtolower(trim(
                    $product['name'] . ' '
                    . $product['description'] . ' '
                    . ($product['origin'] ?? '') . ' '
                    . ($product['brew'] ?? '') . ' '
                    . roastLabel($product['roast'])
                ));
                ?>
                <article class="product-card" data-roast="<?= esc($product['roast']) ?>" data-search="<?= esc($haystack) ?>">
                    <?php $pill = badgeClass($product['badge']); ?>
                    <?php if ($pill !== ''): ?>
                    <span class="best-seller-pill <?= esc($pill) ?>"><?= esc(strtoupper($product['badge'])) ?></span>
                    <?php endif; ?>
                    <div class="product-img-wrap">
                        <img src="<?= productImageUrl($product['image']) ?>" alt="<?= esc($product['name']) ?>" class="product-img">
                    </div>
                    <h3><?= esc($product['name']) ?></h3>
                    <p class="product-price"><?= esc(formatPrice($product['price'])) ?></p>
                    <p class="product-desc"><?= esc($product['description']) ?></p>
                    <?php if (roastLabel($product['roast']) !== ''): ?>
                    <p class="product-roast"><?= esc(roastLabel($product['roast'])) ?></p>
                    <?php endif; ?>

                    <form method="post" action="/cart/add" class="cart-add-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="product_id" value="<?= esc($product['id']) ?>">
                        <button type="submit" class="cart-add-btn">Add to cart</button>
                    </form>
                    </article>
            <?php endforeach; ?>
        </div>

        <div class="catalog-empty" id="catalog_empty" hidden>
            <h2>No roasts match that.</h2>
            <p>Try another roast level, or reset to see the full range.</p>
            <button type="button" class="catalog-reset" id="catalog_reset">Show all <?= count($products) ?> products</button>
        </div>
    </main>
    <?= $this->include('partials/footer') ?>
    <script src="<?= base_url('js/nav.js') ?>" defer></script>
    <script src="<?= base_url('js/products.js') ?>" defer></script>
</body>

</html>
