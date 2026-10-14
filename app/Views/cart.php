<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="CoffeeIT cart">
    <title>Cart - CoffeeIT</title>
    <link rel="stylesheet" href="<?= base_url('css/design-system.css') ?>">
    <link rel="stylesheet" href="<?= base_url('css/components.css') ?>">
</head>
<body>
    <?= $this->include('partials/nav') ?>
    <main class="container cart-page">
        <?php if (session()->getFlashdata('success')): ?>
            <div class="flash-success"><?= esc(session()->getFlashdata('success')) ?></div>
        <?php endif; ?>
        <?php if (session()->getFlashdata('error')): ?>
            <div class="flash-error"><p><?= esc(session()->getFlashdata('error')) ?></p></div>
        <?php endif; ?>

        <?php if ($lines === []): ?>
            <div class="cart-empty">
                <p class="cart-empty-icon" aria-hidden="true">
                    <svg width="44" height="44" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
                </p>
                <h1>Your cart is empty</h1>
                <p>Pick a roast and it will show up here.</p>
                <a href="<?= base_url('products') ?>" class="btn-view-all">Browse Coffee</a>
            </div>
        <?php else: ?>
            <div class="cart-head">
                <h1>Your cart (<?= count($lines) ?>)</h1>
            </div>

            <div class="cart-layout">
                <div class="cart-lines">
                    <?php foreach ($lines as $line): ?>
                        <?php
                        $isLive = (int) $line['is_active'] === 1;
                        $stock  = (int) $line['stock'];
                        $qty    = (int) $line['qty'];
                        ?>
                        <article class="cart-line">
                            <img src="<?= esc(productImageUrl($line['image'])) ?>" alt="<?= esc($line['name']) ?>" class="cart-line-img">

                            <div class="cart-line-body">
                                <h2><?= esc($line['name']) ?></h2>

                                <?php if (roastLabel($line['roast']) !== ''): ?>
                                    <p class="product-roast"><?= esc(roastLabel($line['roast'])) ?></p>
                                <?php endif; ?>

                                <p class="cart-line-note"><?= esc($line['description']) ?></p>

                                <?php if (! $isLive): ?>
                                    <p class="cart-line-stock">No longer available</p>
                                <?php elseif ($stock === 0): ?>
                                    <p class="cart-line-stock">Out of stock</p>
                                <?php else: ?>
                                    <p class="cart-line-stock"><?= $stock ?> in stock</p>
                                <?php endif; ?>

                                <div class="cart-line-actions">
                                    <form method="post" action="<?= base_url('cart/update') ?>" class="qty-stepper">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="product_id" value="<?= esc($line['id']) ?>">
                                        <button type="submit" name="qty" value="<?= max(0, $qty - 1) ?>" aria-label="Decrease quantity">&minus;</button>
                                        <span class="qty-value"><?= $qty ?></span>
                                        <button type="submit" name="qty" value="<?= $qty + 1 ?>" aria-label="Increase quantity"
                                                <?= (! $isLive || $stock === 0 || $qty >= $stock) ? 'disabled' : '' ?>>+</button>
                                    </form>

                                    <form method="post" action="<?= base_url('cart/remove') ?>">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="product_id" value="<?= esc($line['id']) ?>">
                                        <button type="submit" class="cart-remove">Remove</button>
                                    </form>
                                </div>
                            </div>

                            <p class="cart-line-total"><?= esc(formatPrice($line['line_total'])) ?></p>
                        </article>
                    <?php endforeach; ?>
                </div>

                <aside class="cart-summary" aria-label="Order summary">
                    <h2>Order summary</h2>

                    <dl>
                        <div>
                            <dt>Subtotal</dt>
                            <dd><?= esc(formatPrice($totals['subtotal'])) ?></dd>
                        </div>
                        <div>
                            <dt>
                                Delivery<?= $totals['free'] ? '' : ' (' . $totals['bagCount'] . ' bags × ' . esc(formatPrice(deliveryFeePerBag())) . ')' ?>
                            </dt>
                            <dd><?= $totals['free'] ? 'Free delivery' : esc(formatPrice($totals['delivery'])) ?></dd>
                        </div>
                    </dl>

                    <p class="cart-summary-total">
                        <span>Total</span>
                        <span><?= esc(formatPrice($totals['total'])) ?></span>
                    </p>

                    <?php if ($totals['free']): ?>
                        <p class="cart-nudge cart-nudge--done">Free delivery unlocked.</p>
                    <?php elseif ($totals['bagsToFree'] === 1): ?>
                        <p class="cart-nudge">Add 1 more bag for free delivery.</p>
                    <?php else: ?>
                        <p class="cart-nudge">Add <?= (int) $totals['bagsToFree'] ?> more bags for free delivery.</p>
                    <?php endif; ?>

                    <button type="button" class="btn-view-all cart-checkout" disabled>Proceed to checkout</button>
                    <p class="cart-note">Checkout is not live yet.</p>
                </aside>
            </div>
        <?php endif; ?>
    </main>
    <?= $this->include('partials/footer') ?>
    <script src="<?= base_url('js/nav.js') ?>" defer></script>
</body>
</html>