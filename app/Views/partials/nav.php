<a class="skip-link" href="#main-content">Skip to main content</a>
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
        <li><a href="/products" <?= $seg === 'products' ? 'aria-current="page"' : '' ?>>Products</a></li>
        <li><a href="/contact" <?= $seg === 'contact' ? 'aria-current="page"' : '' ?>>Contact</a></li>
        <li><a href="/about" <?= $seg === 'about' ? 'aria-current="page"' : '' ?>>About us</a></li>
    </ul>
    <div class="actions">
        
        <!-- Account button still uses a raster icon; see assets-src for the original art. -->
        <div class="user-dropdown" data-dropdown>
            <?php $navUser = (bool) session()->get('logged_in'); ?>
            <button type="button" class="icon-btn<?= $navUser ? ' icon-btn--account' : '' ?>" aria-label="Account" aria-expanded="false">
                <?php $navAvatar = session()->get('user_avatar'); ?>
                <?php if ($navAvatar && avatarFileExists($navAvatar)): ?>
                    <!-- Decorative: the button already carries aria-label="Account". -->
                    <img class="nav-avatar" src="<?= esc(base_url('avatar/' . $navAvatar), 'attr') ?>"
                         alt="" width="28" height="28">
                <?php elseif ($navUser): ?>
                    <span class="nav-avatar nav-avatar--letter" aria-hidden="true"><?= esc(strtoupper(substr(trim((string) session()->get('user_name')), 0, 1))) ?></span>
                <?php else: ?>
                    <img src="<?= base_url('images/user1.png') ?>" alt="" width="28" height="28">
                <?php endif; ?>
                <?php if ($navUser): ?>
                    <span class="nav-user-name"><?= esc(session()->get('user_name')) ?></span>
                    <svg class="nav-user-caret" width="12" height="12" viewBox="0 0 24 24" fill="none"
                         stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                         aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                <?php endif; ?>
            </button>
            <ul class="dropdown-menu">
                <?php if (session()->get('logged_in')): ?>
                    <li><a href="/profile">My Profile</a></li>
                    <?php if (session()->get('is_admin')): ?>
                        <li><a href="/admin/overview">Admin Dashboard</a></li>
                    <?php endif; ?>sd
                    <li><a href="/logout">Log Out</a></li>
                <?php else: ?>
                    <li><a href="/login">Log In</a></li>
                <?php endif; ?>
            </ul>
        </div>
        <?= view_cell('NotificationBellCell::storefront') ?>
        <?php
        $cart = (array) session()->get('cart', []);
        $cartCount = array_sum(array_map('intval', $cart));
        $cartLabel = $cartCount === 1 ? 'Cart, 1 item' : 'Cart, ' . $cartCount . ' items';
        ?>
        <span class="cart-link">
            <a href="/cart" aria-label="<?= esc($cartLabel) ?>" class="icon-btn">
                <img src="<?= base_url('images/cart.webp') ?>" alt="" width="32" height="32">
                <?php if ($cartCount > 0): ?>
                    <span class="cart-count" aria-hidden="true"><?= esc((string) $cartCount) ?></span>
                <?php endif; ?>
            </a>
        </span>
    </div>
</nav>
