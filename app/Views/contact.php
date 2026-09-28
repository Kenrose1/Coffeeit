<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="CoffeeIT contact page">
    <title>Contact - CoffeeIT</title>
    <link rel="stylesheet" href="<?= base_url('css/design-system.css') ?>">
    <link rel="stylesheet" href="<?= base_url('css/components.css') ?>">
</head>
<body>
    <?= $this->include('partials/nav') ?>
    <div class="about-banner">
        <div class="container">
            <p class="about-eyebrow">Contact</p>
            <h1>Let's talk coffee.</h1>
        </div>
    </div>
    <main class="container about-page">
        <p class="about-lead">Questions about beans, brewing, or your order? Reach us on any channel below.</p>

        <div class="about-values">
            <div class="about-value-card">
                <h3>Email</h3>
                <p>kenneth@coffeeit.ph</p>
            </div>
            <div class="about-value-card">
                <h3>Phone</h3>
                <p>+63 991 343 2768</p>
            </div>
            <div class="about-value-card">
                <h3>Roastery</h3>
                <p>Cabancalan, Mandaue City, Cebu. Delivery only.</p>
            </div>
        </div>

        <p class="about-lineup">Follow us: <a href="#">Facebook</a> · <a href="#">Instagram</a> <em>(links coming soon)</em>.</p>
    </main>
    <?= $this->include('partials/footer') ?>
    <script src="<?= base_url('js/nav.js') ?>" defer></script>
</body>
</html>