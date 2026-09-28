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
    <main class="container">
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
            <div class="product-grid">
                <div class="product-card product-card--feature">
                    <span class="best-seller-pill">BEST SELLER</span>
                    <div class="product-img-wrap">
                        <img src="<?= base_url('uploads/products/signature-house-blend.webp') ?>" alt="Signature House Blend" class="product-img">
                    </div>
                    <h3>Signature House Blend</h3>
                    <p class="product-price">₱430.00</p>
                    <p class="product-desc">Dark Chocolate & Almond - Medium Dark</p>
                </div>
                <div class="product-card">
                    <span class="best-seller-pill top-pick-pill">TOP PICK</span>
                    <div class="product-img-wrap">
                        <img src="<?= base_url('uploads/products/ethiopian-yirgacheffe-g1.webp') ?>" alt="Ethiopian Yirgacheffe G1" class="product-img">
                    </div>
                    <h3>Ethiopian Yirgacheffe G1</h3>
                    <p class="product-price">₱520.00</p>
                    <p class="product-desc">Jasmine, Wild Strawberry & Bergamot</p>
                </div>
                <div class="product-card">
                    <span class="best-seller-pill new-arrival-pill">NEW ARRIVAL</span>
                    <div class="product-img-wrap">
                        <img src="<?= base_url('uploads/products/highland-drip-bag-bundle.webp') ?>" alt="Highland Drip Bag Bundle" class="product-img">
                    </div>
                    <h3>Highland Drip Bag Bundle</h3>
                    <p class="product-price">₱380.00</p>
                    <p class="product-desc">Caramel, Milk Chocolate & Dried Raisins</p>
                </div>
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