<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="About CoffeeIT">
    <title>About us - CoffeeIT</title>
    <link rel="stylesheet" href="<?= base_url('css/design-system.css') ?>">
    <link rel="stylesheet" href="<?= base_url('css/components.css') ?>">
</head>
<body>
    <?= $this->include('partials/nav') ?>
    <div class="about-banner">
        <div class="container">
            <p class="about-eyebrow">Our Story</p>
            <h1>Coffee, roasted right.</h1>
        </div>
    </div>
    <main id="main-content" class="container about-page">
        <p class="about-lead">CoffeeIT was founded by <strong>Kenneth E. Rosell</strong> to move beyond stale, mass-market supermarket beans and bring fresh, roast-to-order specialty coffee straight to coffee lovers.</p>
        <p>Roasted in <strong>Cabancalan, Mandaue City, Cebu</strong>, every batch is crafted as an artisanal experience, celebrating single-origin flavors, tailored precisely to how each customer brews.</p>

        <div class="about-values">
            <div class="about-value-card">
                <h3>Roast to Order in Cebu</h3>
                <p>Roasted in Cabancalan, Mandaue City in small batches, packed right after roasting so aroma never sits on a shelf.</p>
            </div>
            <div class="about-value-card">
                <h3>Single Origin Craft</h3>
                <p>Kenneth founded CoffeeIT to celebrate single-origin flavor. Every lot lists its origin and tasting notes, from House Blend to G1 Ethiopian.</p>
            </div>
            <div class="about-value-card">
                <h3>Brewed Your Way</h3>
                <p>Whole beans, grounds, and drip bags tailored precisely to how you brew: pour-over, French press, or office drip.</p>
            </div>
        </div>

        <p class="about-lineup">Find your blend: Signature House Blend, Ethiopian Yirgacheffe G1, Highland Drip Bag Bundle.</p>
        <a href="/products" class="btn-view-all">Browse Products →</a>
    </main>
    <?= $this->include('partials/footer') ?>
    <script src="<?= base_url('js/nav.js') ?>" defer></script>
</body>
</html>
