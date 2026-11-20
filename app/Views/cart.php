<?php

/**
 * @var list<array<string, mixed>> $lines
 * @var array{subtotal: float, bagCount: int, delivery: float, total: float, free: bool, bagsToFree: int} $totals
 * @var array<string, mixed>|null $user
 * @var array<string, string> $checkoutErrors
 * @var array<string, string> $checkoutFormData
 */

?>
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
    <main id="main-content" class="container cart-page">
        <?php if (session()->getFlashdata('success')): ?>
            <div class="flash-success"><?= esc(session()->getFlashdata('success')) ?></div>
        <?php endif; ?>
        <?php if (session()->getFlashdata('error')): ?>
            <div class="flash-error"><p><?= esc(session()->getFlashdata('error')) ?></p></div>
        <?php endif; ?>

        <?php if ($lines === []): ?>
            <div class="cart-empty">
                <p class="cart-empty-icon" aria-hidden="true">
                    <svg width="44" height="44" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="9.5" cy="20" r="1.5"/><circle cx="18.5" cy="20" r="1.5"/><path d="M2 3h3l2.2 11.4a2 2 0 0 0 2 1.6h8.6a2 2 0 0 0 2-1.6L21.5 7H6"/></svg>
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

                    <button type="button" class="btn-view-all cart-checkout" id="checkout-open">Proceed to checkout</button>
                    <p class="cart-note">Cash on delivery. Settle when your bags arrive.</p>
                </aside>
            </div>
        <?php endif; ?>
    </main>
    <?= $this->include('partials/footer') ?>
    <dialog class="checkout-dialog" id="checkout-dialog" aria-labelledby="checkout-title">
        <form method="dialog">
            <button type="submit" class="dialog-close" value="close" aria-label="Close">×</button>
        </form>
        <form method="post" action="<?= base_url('checkout/place') ?>" id="checkout-form">
            <?= csrf_field() ?>
            <p class="checkout-eyebrow">Checkout</p>
            <h2 class="checkout-title" id="checkout-title">Review and place your order</h2>

            <?php if (! empty($checkoutErrors ?? [])): ?>
                <div class="flash-error">
                    <?php foreach ($checkoutErrors as $err): ?>
                        <p><?= esc($err) ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div class="checkout-lines">
                <?php foreach ($lines as $line): // no cards, only dividers ?>
                    <div class="checkout-line">
                        <span class="checkout-line-name"><?= esc($line['name']) ?></span>
                        <span class="checkout-line-qty">×<?= (int) $line['qty'] ?></span>
                        <span class="checkout-line-total"><?= esc(formatPrice($line['line_total'])) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>

            <dl class="checkout-totals">
                <div><dt>Subtotal</dt><dd><?= esc(formatPrice($totals['subtotal'])) ?></dd></div>
                <div>
                    <dt>Delivery<?= $totals['free'] ? '' : ' (' . $totals['bagCount'] . ' bags)' ?></dt>
                    <dd><?= $totals['free'] ? 'Free delivery' : esc(formatPrice($totals['delivery'])) ?></dd>
                </div>
                <div class="checkout-grand">
                    <dt>Total</dt>
                    <dd><?= esc(formatPrice($totals['total'])) ?></dd>
                </div>
            </dl>

            <?php
            $coUser = is_array($user ?? null) ? $user : [];
            $coAddress = [
                'delivery_house'    => (string) ($coUser['delivery_house'] ?? ''),
                'delivery_street'   => (string) ($coUser['delivery_street'] ?? ''),
                'delivery_barangay' => (string) ($coUser['delivery_barangay'] ?? ''),
                'delivery_city'     => (string) ($coUser['delivery_city'] ?? ''),
                'delivery_landmark' => (string) ($coUser['delivery_landmark'] ?? ''),
            ];
            $coLegacy  = trim((string) ($coUser['delivery_address'] ?? ''));
            $coSummary = formatDeliveryAddress($coAddress) ?: $coLegacy;
            // Flat address only: seed Street so the fields open populated.
            if (! hasStructuredAddress($coAddress) && $coLegacy !== '') {
                $coAddress['delivery_street'] = $coLegacy;
            }
            $coContact  = (string) ($checkoutFormData['contact_number'] ?? $coUser['contact_number'] ?? '');
            $coNotes    = (string) ($checkoutFormData['delivery_notes'] ?? '');
            // A returning customer with an address gets the summary; anyone else
            // gets the fields, because there is nothing to confirm yet. A failed
            // submit always shows the fields, so the field behind the error is
            // never hidden behind the Change toggle.
            $coShowForm = $coSummary === '' || ! empty($checkoutErrors ?? []);
            ?>
            <div class="checkout-fields">
                <div class="checkout-delivery" id="delivery-summary" <?= $coShowForm ? 'hidden' : '' ?>>
                    <div>
                        <span class="checkout-delivery-label">Delivering to</span>
                        <p class="checkout-delivery-line"><?= esc($coSummary) ?></p>
                        <?php if ($coContact !== ''): ?>
                            <p class="checkout-delivery-line checkout-delivery-phone"><?= esc($coContact) ?></p>
                        <?php endif; ?>
                    </div>
                    <button type="button" class="checkout-change" id="checkout-change"
                            aria-expanded="false" aria-controls="delivery-detail">Change</button>
                </div>

                <div class="checkout-address" id="delivery-detail" <?= $coShowForm ? '' : 'hidden' ?>>
                    <div class="address-grid">
                        <div class="field">
                            <label for="co_house">House / Unit no.</label>
                            <input id="co_house" name="delivery_house" type="text" autocomplete="address-line2"
                                   value="<?= esc($coAddress['delivery_house']) ?>">
                        </div>
                        <div class="field">
                            <label for="co_barangay">Barangay</label>
                            <input id="co_barangay" name="delivery_barangay" type="text" autocomplete="address-line3"
                                   value="<?= esc($coAddress['delivery_barangay']) ?>">
                        </div>
                        <div class="field field--wide">
                            <label for="co_street">Street / Sitio</label>
                            <input id="co_street" name="delivery_street" type="text" autocomplete="address-line1"
                                   value="<?= esc($coAddress['delivery_street']) ?>">
                        </div>
                        <div class="field">
                            <label for="co_city">City / Municipality</label>
                            <input id="co_city" name="delivery_city" type="text" autocomplete="address-level2"
                                   value="<?= esc($coAddress['delivery_city']) ?>">
                        </div>
                        <div class="field">
                            <label for="co_landmark">Landmark <span class="field-optional">(optional)</span></label>
                            <input id="co_landmark" name="delivery_landmark" type="text"
                                   placeholder="e.g. beside the chapel"
                                   value="<?= esc($coAddress['delivery_landmark']) ?>">
                        </div>
                    </div>

                    <label for="co_contact">Contact number</label>
                    <input id="co_contact" name="contact_number" type="tel" placeholder="0917 555 9999"
                           <?= $coShowForm ? 'required' : '' ?>
                           value="<?= esc($coContact) ?>">

                    <label for="co_notes">Delivery notes (optional)</label>
                    <textarea id="co_notes" name="delivery_notes" rows="1"><?= esc($coNotes) ?></textarea>
                </div>
            </div>

            <p class="checkout-pay">Payment: cash on delivery only. Every order is confirmed before dispatch.</p>

            <div class="checkout-actions">
                <button type="submit" class="btn-view-all">Place order</button>
                <button type="button" class="checkout-cancel" id="checkout-close">Back to cart</button>
            </div>
        </form>
    </dialog>
    <script src="<?= base_url('js/checkout.js') ?>" defer></script>
    <script src="<?= base_url('js/nav.js') ?>" defer></script>
</body>
</html>
