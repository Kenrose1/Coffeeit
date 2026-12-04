<?php
/**
 * @var list<array<string, mixed>> $products
 */
// One promise for the whole catalog, shared with the products page.
[$arrivalEarliest, $arrivalLatest] = estimatedArrivalRange();
$arrivalLabel = estimatedArrivalLabel($arrivalEarliest, $arrivalLatest);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Coffeeit homepage">
    <title>CoffeeIT</title>
    <link rel="stylesheet" href="<?= base_url('css/design-system.css') ?>">
    <link rel="stylesheet" href="<?= base_url('css/components.css') ?>">
</head>

<body class="home-body">
    <?= $this->include('partials/nav') ?>
    <main id="main-content" class="container">
        <?php if (session()->getFlashdata('success')): ?>
            <div class="flash-success">
                <?= session()->getFlashdata('success') ?>
            </div>
        <?php endif; ?>
        <section class="homepage-hero">
            <div class="hero-content">
                <h1>Welcome to CoffeeIT</h1>
                <p>Ditch the grocery store shelf. Upgrade to premium, freshly roasted coffee tailored to how you brew.</p>
                <a href="/products" class="btn-primary">Discover Our Coffee</a>
            </div>
            <div class="hero-image-wrap">
                <img
                    src="<?= base_url('images/Coffee.png') ?>"
                    alt="Freshly roasted coffee"
                    class="hero-image">
            </div>
        </section>

        <section class="popular-picks">
            <div class="section-inner">
            <h2 class="section-title">Popular Picks</h2>
            <p class="card-arrival picks-arrival">Roasted to order · arrives <?= esc($arrivalLabel) ?></p>
            <div class="popular-picks-grid">
                <?php foreach ($products as $product): ?>
                    <article class="product-card popular-pick">
                        <?php $pill = badgeClass($product['badge']); ?>
                        <?php if ($pill !== ''): ?>
                        <span class="best-seller-pill <?= esc($pill) ?>"><?= esc(strtoupper((string) $product['badge'])) ?></span>
                        <?php endif; ?>
                        <div class="product-img-wrap">
                            <img src="<?= productImageUrl($product['image']) ?>" alt="<?= esc($product['name']) ?>" class="product-img">
                        </div>
                        <h3><?= esc($product['name']) ?></h3>
                        <p class="product-price"><?= esc(formatPrice($product['price'])) ?></p>
                        <p class="product-desc"><?= esc($product['description']) ?></p>
                    </article>
                <?php endforeach; ?>
            </div>
            <a href="/products" class="btn-view-all">View All Products →</a>
            </div>
        </section>

        <section class="why-coffeeit">
            <div class="section-inner">
            <h2 class="section-title">Why CoffeeIT</h2>
            <div class="why-grid">
                <div class="why-row">
                    <span class="why-num">FRESHNESS</span>
                    <div class="why-row-body">
                        <h3>Freshly Roasted</h3>
                        <p>Small-batch roasts packed fast to preserve aroma, with no stale grocery-shelf beans.</p>
                    </div>
                </div>
                <div class="why-row">
                    <span class="why-num">ORIGIN</span>
                    <div class="why-row-body">
                        <h3>Traceable Beans</h3>
                        <p>From Signature House Blend to G1 Ethiopian, every lot lists origin and tasting notes.</p>
                    </div>
                </div>
                <div class="why-row">
                    <span class="why-num">FORMATS</span>
                    <div class="why-row-body">
                        <h3>Made for Filipino Brewing</h3>
                        <p>Whole beans, grounds, and drip bags that work for pour-over, French press, or office drip.</p>
                    </div>
                </div>
            </div>
            </div>
        </section>
    </main>
    <?= $this->include('partials/footer') ?>
    <script src="<?= base_url('js/nav.js') ?>" defer></script>
</body>

</html>
