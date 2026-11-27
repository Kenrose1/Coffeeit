<?php
/**
 * @var list<array<string, mixed>> $products
 * @var string $searchTerm
 * @var string $activeRoast
 * @var array<string, int> $roastCounts
 * @var int $totalProducts
 */
$searchTerm    = $searchTerm ?? '';
$activeRoast   = $activeRoast ?? '';
$roastCounts   = $roastCounts ?? roastCount($products);
$totalProducts = $totalProducts ?? count($products);

$filterUrl = static function (string $roast) use ($searchTerm): string {
    $params = [];
    if ($searchTerm !== '') {
        $params['q'] = $searchTerm;
    }
    if ($roast !== 'all') {
        $params['roast'] = $roast;
    }

    return base_url('products') . ($params === [] ? '' : '?' . http_build_query($params));
};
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
            <form class="search-bar" method="get" action="<?= esc(base_url('products')) ?>" role="search">
                <svg class="search-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                <input type="search" id="search_input" name="q" value="<?= esc($searchTerm) ?>" placeholder="Search roasts, origins, brew methods…" aria-label="Search products" autocomplete="off">
                <?php if ($activeRoast !== ''): ?>
                    <input type="hidden" name="roast" value="<?= esc($activeRoast) ?>">
                <?php endif; ?>
                <button type="submit" class="search-btn" id="search_btn">Search</button>
            </form>
        </section>

        <div class="roast-filters" id="roast_filters" role="group" aria-label="Filter products by roast level">
            <a href="<?= esc($filterUrl('all')) ?>" class="roast-chip <?= $activeRoast === '' ? 'is-active' : '' ?>" <?= $activeRoast === '' ? 'aria-current="page"' : '' ?>>
                All<span class="roast-chip-count"><?= $totalProducts ?></span>
            </a>
            <?php foreach (roastOptions() as $roast): ?>
                <a href="<?= esc($filterUrl($roast)) ?>" class="roast-chip <?= $activeRoast === $roast ? 'is-active' : '' ?>" <?= $activeRoast === $roast ? 'aria-current="page"' : '' ?>>
                    <?= esc(roastLabel($roast)) ?><span class="roast-chip-count"><?= (int) ($roastCounts[$roast] ?? 0) ?></span>
                </a>
            <?php endforeach; ?>
        </div>

        <?php $isFiltered = $searchTerm !== '' || $activeRoast !== ''; ?>
        <p class="catalog-count" id="catalog_count" aria-live="polite" <?= $isFiltered ? '' : 'hidden' ?>>
            <?php if ($isFiltered): ?>Showing <?= count($products) ?> of <?= $totalProducts ?> products<?php endif; ?>
        </p>

        <div class="product-grid product-grid--catalog" id="catalog_grid">
            <?php foreach ($products as $product): ?>
                <article class="product-card" data-roast="<?= esc($product['roast']) ?>">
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

        <?php if ($products === []): ?>
        <div class="catalog-empty" id="catalog_empty">
            <h2>No roasts match that.</h2>
            <p>Try another roast level, or reset to see the full range.</p>
            <a href="<?= esc(base_url('products')) ?>" class="catalog-reset" id="catalog_reset">Show all <?= $totalProducts ?> products</a>
        </div>
        <?php endif; ?>
    </main>
    <?= $this->include('partials/footer') ?>
    <script src="<?= base_url('js/nav.js') ?>" defer></script>
</body>

</html>
