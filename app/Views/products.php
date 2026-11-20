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
    <meta name="description" content="Browse CoffeeIT freshly roasted coffee by roast level, origin, tasting notes, and brew method. Delivery available in Cebu.">
    <meta property="og:type" content="website">
    <meta property="og:title" content="Shop Coffee | CoffeeIT">
    <meta property="og:description" content="Choose freshly roasted CoffeeIT coffee by roast level, origin, tasting notes, and brew method.">
    <meta property="og:url" content="<?= esc(base_url('products')) ?>">
    <meta property="og:image" content="<?= esc(base_url('images/Coffee.png')) ?>">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="Shop Coffee | CoffeeIT">
    <meta name="twitter:description" content="Choose freshly roasted CoffeeIT coffee by roast level, origin, tasting notes, and brew method.">
    <meta name="twitter:image" content="<?= esc(base_url('images/Coffee.png')) ?>">
    <title>Shop Coffee | CoffeeIT</title>
    <link rel="stylesheet" href="<?= base_url('css/design-system.css') ?>">
    <link rel="stylesheet" href="<?= base_url('css/components.css') ?>">
</head>

<body class="products-body">
    <?= $this->include('partials/nav') ?>
    <div class="about-banner products-catalog-banner">
        <div class="container">
            <p class="about-eyebrow">Shop</p>
            <h1>Find your next roast.</h1>
            <p class="products-banner-lead">Browse by roast, origin, or the way you brew.</p>
        </div>
    </div>
    <main id="main-content" class="container">
        <section class="catalog-controls" aria-labelledby="catalog-controls-title">
            <div class="catalog-controls-heading">
                <p class="catalog-kicker">The collection</p>
                <h2 id="catalog-controls-title">Choose your coffee</h2>
            </div>
            <div class="search-bar">
                <label class="sr-only" for="search_input">Search the coffee collection</label>
                <svg class="search-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                <input type="search" id="search_input" placeholder="Search roasts, origins, brew methods…" aria-label="Search products" autocomplete="off">
                <button type="button" class="search-btn" id="search_btn">Search</button>
            </div>
        </section>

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

        <p class="catalog-count" id="catalog_count" aria-live="polite" hidden></p>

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
                    <div class="product-card-copy">
                        <div class="product-card-heading">
                            <h3><?= esc($product['name']) ?></h3>
                            <p class="product-price"><?= esc(formatPrice($product['price'])) ?></p>
                        </div>
                        <p class="product-desc"><?= esc($product['description']) ?></p>
                        <div class="product-card-meta">
                            <?php if (roastLabel($product['roast']) !== ''): ?>
                                <span><?= esc(roastLabel($product['roast'])) ?></span>
                            <?php endif; ?>
                            <?php if (! empty($product['origin'])): ?>
                                <span><?= esc($product['origin']) ?></span>
                            <?php endif; ?>
                            <?php if (! empty($product['brew'])): ?>
                                <span><?= esc($product['brew']) ?></span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <form method="post" action="/cart/add" class="cart-add-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="product_id" value="<?= esc($product['id']) ?>">
                        <button type="submit" class="cart-add-btn">Add to cart <span aria-hidden="true">&rarr;</span></button>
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
