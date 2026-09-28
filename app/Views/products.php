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

<body>
    <?= $this->include('partials/nav') ?>
    <div class="about-banner">
        <div class="container">
            <p class="about-eyebrow">Shop</p>
            <h1>Find your blend.</h1>
        </div>
    </div>
    <main class="container">
        <div class="products-toolbar">
            <div class="search-bar">
                <!-- Change in the future for Search Icon Image -->
                <svg class="search-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                <input type="text" id="search_input" placeholder="Search roasts, origins, brew methods…" aria-label="Search products">
                <button type="button" class="search-btn">Search</button>
            </div>
        </div>
        <h1>Products</h1>
        <p>Our products go here.</p>
    </main>
    <?= $this->include('partials/footer') ?>
    <script src="<?= base_url('js/nav.js') ?>" defer></script>
</body>

</html>