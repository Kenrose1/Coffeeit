<nav class="site-nav" aria-label="Primary">
    <a class="brand" href="/">
        <img src="<?= base_url('images/logo.jpg') ?>" alt="CoffeeIT logo" width="40" height="40">
        <span class="brand-name">CoffeeIT</span>
    </a>
    <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="primary-menu" aria-label="Menu">
        <span></span>
        <span></span>
    </button>
    <ul class="links" id="primary-menu">
        <?php $seg = strtolower(service('request')->getUri()->getSegment(1) ?? ''); ?>
        <li><a href="/" <?= $seg === '' ? 'aria-current="page"' : '' ?>>Home</a></li>
        <li><a href="/about" <?= $seg === 'about' ? 'aria-current="page"' : '' ?>>About us</a></li>
        <li><a href="/products" <?= $seg === 'products' ? 'aria-current="page"' : '' ?>>Products</a></li>
        <li><a href="/contact" <?= $seg === 'contact' ? 'aria-current="page"' : '' ?>>Contact</a></li>
    </ul>
    <div class="actions">
        <!-- TODO: icons later — replace text with Phosphor user/cart SVGs, keep 44px .icon-btn + aria-label -->
        <div class="user-dropdown" data-dropdown>
            <button type="button" class="icon-btn" aria-label="Account" aria-expanded="false">
                <img src="<?= base_url('images/user1.png') ?>" alt="" width="20" height="20">
            </button>
            <ul class="dropdown-menu">
                <?php if (session()->get('logged_in')): ?>
                    <li><a href="/profile">My Profile</a></li>
                    <?php if (session()->get('is_admin')): ?>
                        <li><a href="/admin/overview">Admin Dashboard</a></li>
                    <?php endif; ?>
                    <li><a href="/logout">Log Out</a></li>
                <?php else: ?>
                    <li><a href="/login">Log In</a></li>
                <?php endif; ?>
            </ul>
        </div>
        <a href="/cart" aria-label="Cart" class="icon-btn"><span aria-hidden="true">Cart</span></a>
    </div>
</nav>