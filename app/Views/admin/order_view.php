<?php
/**
 * Single-order detail: receipt-style items on the left, dispatch facts and
 * status actions on the right. Legacy orders fall back to the flat address
 * snapshot via formatDeliveryAddress().
 *
 * @var array<string, mixed> $order
 * @var list<array<string, mixed>> $items
 * @var array{0: string, 1: string}|null $next
 */
?>
<?= $this->extend('admin/layout') ?>

<?= $this->section('content') ?>
<?php
$status   = (string) $order['status'];
$address  = formatDeliveryAddress($order);
$landmark = trim((string) ($order['delivery_landmark'] ?? ''));
$notes    = trim((string) ($order['delivery_notes'] ?? ''));
$email    = trim((string) ($order['customer_email'] ?? ''));
$phone    = normalizeContactNumber((string) ($order['contact_number'] ?? ''));
$fee      = (float) $order['delivery_fee'];
$from     = $order['estimated_arrival_from'] ?? null;
$to       = $order['estimated_arrival_to'] ?? null;

// The arrival window is two dates; collapse to one label when they match.
if ($from !== null && $to !== null) {
    $arrival = $from === $to
        ? date('M j, Y', strtotime((string) $from))
        : date('M j, Y', strtotime((string) $from)) . ' to ' . date('M j, Y', strtotime((string) $to));
} elseif ($from !== null) {
    $arrival = 'From ' . date('M j, Y', strtotime((string) $from));
} elseif ($to !== null) {
    $arrival = 'By ' . date('M j, Y', strtotime((string) $to));
} else {
    $arrival = '';
}
?>
<div class="panel-head">
    <a class="panel-link" href="<?= base_url('admin/orders') ?>">← Orders</a>
    <span class="<?= esc(statusPillClass($status)) ?>"><?= esc(orderStatusLabel($status)) ?></span>
</div>

<div class="order-detail-grid">
    <article class="receipt" aria-labelledby="receipt-ref">
        <header class="receipt-head">
            <p class="receipt-brand">CoffeeIT Roastery</p>
            <h2 id="receipt-ref" class="receipt-ref"><?= esc($order['reference']) ?></h2>
            <p class="receipt-meta">
                <?= esc(date('M j, Y H:i', strtotime($order['created_at']))) ?>
                &middot; <?= count($items) ?> line<?= count($items) === 1 ? '' : 's' ?>
            </p>
        </header>

        <hr class="receipt-rule">

        <?php if ($items === []): ?>
            <p class="receipt-empty">No items were recorded for this order.</p>
        <?php else: ?>
            <ul class="receipt-lines">
                <?php foreach ($items as $item): ?>
                    <li class="receipt-line">
                        <span class="receipt-line-info">
                            <span class="receipt-line-name"><?= esc((string) $item['name']) ?></span>
                            <span class="receipt-line-qty"><?= (int) $item['qty'] ?> &times; <?= esc(formatPrice($item['price'])) ?></span>
                        </span>
                        <span class="receipt-line-total"><?= esc(formatPrice((float) $item['price'] * (int) $item['qty'])) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <hr class="receipt-rule">

        <dl class="receipt-money">
            <div class="receipt-money-row">
                <dt>Subtotal</dt>
                <dd><?= esc(formatPrice($order['subtotal'])) ?></dd>
            </div>
            <div class="receipt-money-row">
                <dt>Delivery</dt>
                <dd><?= $fee === 0.0 ? 'Free' : esc(formatPrice($fee)) ?></dd>
            </div>
            <div class="receipt-money-row receipt-money-row--total">
                <dt>Total</dt>
                <dd><?= esc(formatPrice($order['total'])) ?></dd>
            </div>
        </dl>

        <hr class="receipt-rule">

        <footer class="receipt-foot">
            <p class="receipt-cod">
                Cash on delivery
                <span>Collected on handoff</span>
            </p>
            <p class="receipt-stamp receipt-stamp--<?= esc($status) ?>"><?= esc(orderStatusLabel($status)) ?></p>
        </footer>

        <hr class="receipt-rule receipt-rule--cut">
    </article>

    <div class="order-detail-side">
        <section class="panel" aria-labelledby="detail-delivery-title">
            <div class="panel-head">
                <div>
                    <p class="panel-kicker">Dispatch</p>
                    <h2 id="detail-delivery-title">Deliver to</h2>
                </div>
            </div>
            <div class="detail-address">
                <?php if ($address === ''): ?>
                    <span class="admin-meta">No address on file.</span>
                <?php else: ?>
                    <span><?= esc($address) ?></span>
                <?php endif; ?>
                <?php if ($landmark !== ''): ?>
                    <span class="admin-meta">Near <?= esc($landmark) ?></span>
                <?php endif; ?>
            </div>

            <?php if ($notes !== ''): ?>
                <div class="detail-block">
                    <p class="detail-label">Delivery notes</p>
                    <p class="detail-text"><?= esc($notes) ?></p>
                </div>
            <?php endif; ?>

            <?php if ($arrival !== ''): ?>
                <div class="detail-block">
                    <p class="detail-label">Estimated arrival</p>
                    <p class="detail-text"><?= esc($arrival) ?></p>
                </div>
            <?php endif; ?>
        </section>

        <section class="panel" aria-labelledby="detail-customer-title">
            <div class="panel-head">
                <div>
                    <p class="panel-kicker">Customer</p>
                    <h2 id="detail-customer-title">Contact</h2>
                </div>
            </div>
            <div class="detail-customer">
                <strong><?= esc((string) ($order['customer_name'] ?? 'Unknown customer')) ?></strong>
                <?php if ($email !== ''): ?>
                    <span class="admin-meta"><?= esc($email) ?></span>
                <?php endif; ?>
                <?php if ($phone !== ''): ?>
                    <a class="detail-contact" href="tel:<?= esc($phone) ?>"><?= esc($phone) ?></a>
                <?php else: ?>
                    <span class="admin-meta">No contact number saved.</span>
                <?php endif; ?>
            </div>
        </section>

        <section class="panel" aria-labelledby="detail-status-title">
            <div class="panel-head">
                <div>
                    <p class="panel-kicker">Actions</p>
                    <h2 id="detail-status-title">Order status</h2>
                </div>
            </div>
            <div class="detail-actions">
                <button type="button" class="admin-btn admin-btn--ghost" onclick="window.print()">Print receipt</button>
                <?php if ($next !== null): ?>
                    <form method="post" action="<?= base_url('admin/orders/' . (int) $order['id'] . '/status') ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="status" value="<?= esc($next[0]) ?>">
                        <input type="hidden" name="return" value="detail">
                        <button type="submit" class="admin-btn"><?= esc($next[1]) ?></button>
                    </form>
                    <form method="post" action="<?= base_url('admin/orders/' . (int) $order['id'] . '/status') ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="status" value="cancelled">
                        <input type="hidden" name="return" value="detail">
                        <button type="submit" class="admin-btn admin-btn--danger"
                                data-confirm="Cancel <?= esc($order['reference']) ?>? Stock will be returned to the catalog.">Cancel</button>
                    </form>
                <?php endif; ?>
            </div>
            <?php if ($next === null): ?>
                <p class="admin-meta">This order is <?= esc(orderStatusLabel($status)) ?>. No further actions.</p>
            <?php endif; ?>
        </section>
    </div>
</div>
<?= $this->endSection() ?>
