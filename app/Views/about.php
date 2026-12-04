<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="About CoffeeIT — fresh, roast-to-order specialty coffee from Cabancalan, Mandaue City, Cebu.">
    <title>About us - CoffeeIT</title>
    <link rel="stylesheet" href="<?= base_url('css/design-system.css') ?>">
    <link rel="stylesheet" href="<?= base_url('css/components.css') ?>">
</head>
<body>
    <?= $this->include('partials/nav') ?>

    <!-- Everything lives inside <main> so the skip link lands on the page
         heading, not below it. No banner: the hero is an unboxed editorial
         band, matching the Profile direction. -->
    <main id="main-content" class="about-page">

        <!-- Asymmetric hero: serif display, founder credit beside it. -->
        <section class="about-hero about-banner">
            <div class="container">
                <p class="about-hero-eyebrow">Our Story</p>
                <h1>Coffee, roasted right.</h1>
                <p class="about-hero-meta">
                    Founded by Kenneth E. Rosell &middot; Cabancalan, Mandaue City, Cebu
                </p>
            </div>
        </section>

        <div class="about-page-inner">
            <!-- Founder story: quiet label left, prose right. -->
            <section class="about-story">
                <p class="about-story-label">Why CoffeeIT exists</p>
                <div class="about-story-body">
                    <p class="about-story-lead">
                        CoffeeIT was founded by <strong>Kenneth E. Rosell</strong> to move beyond
                        stale, mass-market supermarket beans and bring fresh, roast-to-order
                        specialty coffee straight to coffee lovers.
                    </p>
                    <p>
                        Roasted in Cabancalan, Mandaue City, every batch is crafted as an
                        artisanal experience &mdash; celebrating single-origin flavors, tailored
                        precisely to how each customer brews.
                    </p>
                </div>
            </section>

            <!-- Values continue the narrative as hairline rows, not cards. -->
            <section class="about-value-row">
                <h3>Roast to Order in Cebu</h3>
                <p>
                    Roasted in Cabancalan, Mandaue City in small batches, packed right after
                    roasting so aroma never sits on a shelf.
                </p>
            </section>
            <section class="about-value-row">
                <h3>Single Origin Craft</h3>
                <p>
                    Every lot lists its origin and tasting notes, from House Blend to
                    G1 Ethiopian.
                </p>
            </section>
            <section class="about-value-row">
                <h3>Brewed Your Way</h3>
                <p>
                    Whole beans, grounds, and drip bags tailored to how you brew &mdash;
                    pour-over, French press, or office drip.
                </p>
            </section>

            <!-- Product lineup: an editorial index; each name runs a catalog search. -->
            <section class="about-lineup">
                <p class="about-lineup-label">Find your blend</p>
                <ul class="about-lineup-list">
                    <li><a href="/products?q=Signature+House+Blend">Signature House Blend</a></li>
                    <li><a href="/products?q=Ethiopian+Yirgacheffe+G1">Ethiopian Yirgacheffe G1</a></li>
                    <li><a href="/products?q=Highland+Drip+Bag+Bundle">Highland Drip Bag Bundle</a></li>
                </ul>
            </section>

            <!-- Quiet closing CTA. -->
            <div class="about-cta">
                <a href="/products" class="btn-view-all">Browse Products &rarr;</a>
            </div>
        </div>

    </main>
    <?= $this->include('partials/footer') ?>
    <script src="<?= base_url('js/nav.js') ?>" defer></script>
</body>
</html>
