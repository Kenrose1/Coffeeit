<?php
/**
 * @var array<string, mixed> $order
 * @var list<array<string, mixed>> $items
 */
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="CoffeeIT order <?= esc($order['reference']) ?>">
    <title>Order <?= esc($order['reference']) ?> - CoffeeIT</title>
    <link rel="stylesheet" href="<?= base_url('css/design-system.css') ?>">
    <link rel="stylesheet" href="<?= base_url('css/components.css') ?>">
</head>
<body>
    <?php
    $status = (string) $order['status'];

    // The page is reached again after checkout, so every headline and line of
    // copy keys off the live status. Hardcoded copy would keep promising a
    // courier to a customer whose order was cancelled.
    $eyebrow = match ($status) {
        'pending'   => 'Order placed',
        'confirmed' => 'Order confirmed',
        'delivered' => 'Order delivered',
        'cancelled' => 'Order cancelled',
        default     => 'Your order',
    };

    $contact = (string) $order['contact_number'];

    $copy = match ($status) {
        'pending'   => "We're confirming your order. We'll message you on {$contact} before it leaves the shop.",
        'confirmed' => "Your order is packed and waiting for a courier. We'll message you on {$contact} when it's on the way.",
        'delivered' => 'Delivered. Thanks for ordering from CoffeeIT.',
        'cancelled' => 'This order was cancelled and the bags went back into stock. Nothing was charged.',
        default     => 'This order is on file. Contact us if anything looks wrong.',
    };

    $pillClass = statusPillClass($status);

    // Cash on delivery is meaningless once the order is done either way.
    $showCod = in_array($status, ['pending', 'confirmed'], true);

    // The window snapshotted at checkout; '' for orders that predate the
    // promise columns or for a cancelled order that will never arrive.
    $arrival = $status === 'cancelled' ? '' : arrivalRangeFromRow($order);
    ?>
    <?= $this->include('partials/nav') ?>
    <main id="main-content" class="container order-page">
        <div class="order-confirmed">
            <div class="status-bezel">
                <div class="status-bezel__core">
                    <div class="status-bezel__head">
                        <p class="eyebrow"><?= esc($eyebrow) ?></p>
                        <?php if ($pillClass !== ''): ?>
                            <span class="<?= esc($pillClass) ?>"><?= esc(orderStatusLabel($status)) ?></span>
                        <?php endif; ?>
                    </div>
                    <h1><?= esc($order['reference']) ?></h1>
                    <p class="order-body"><?= esc($copy) ?></p>
                </div>
            </div>

            <div class="order-summary">
                <?php foreach ($items as $item): ?>
                    <div class="order-line">
                        <span class="order-line-name"><?= esc($item['name']) ?></span>
                        <span class="order-line-qty">× <?= (int) $item['qty'] ?></span>
                        <span class="order-line-total"><?= esc(formatPrice((float) $item['price'] * (int) $item['qty'])) ?></span>
                    </div>
                <?php endforeach; ?>
                <div class="order-total">
                    <span>Total</span>
                    <span><?= esc(formatPrice($order['total'])) ?></span>
                </div>
            </div>

            <?php if ($showCod): ?>
                <p class="order-cod">Cash on delivery. Settle when your bags arrive.</p>
            <?php endif; ?>

            <p class="order-address"><span>Delivery to</span> <?= esc(formatDeliveryAddress($order)) ?><?php if (! empty($order['delivery_landmark'])): ?><span class="order-landmark">Near <?= esc($order['delivery_landmark']) ?></span><?php endif; ?></p>

            <?php if ($arrival !== ''): ?>
                <p class="order-arrival">Estimated arrival <strong><?= esc($arrival) ?></strong></p>
            <?php endif; ?>

            <a href="<?= base_url('products') ?>" class="btn-view-all order-back">
                <span>Continue shopping</span>
                <span class="order-back__icon" aria-hidden="true">
                    <svg width="14" height="14" viewBox="0 0 16 16" fill="none" stroke="currentColor"
                         stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M2 8h11M9 4l4 4-4 4"/>
                    </svg>
                </span>
            </a>
        </div>
    </main>
    <?= $this->include('partials/footer') ?>
    <script src="<?= base_url('js/nav.js') ?>" defer></script>
</body>
</html>
