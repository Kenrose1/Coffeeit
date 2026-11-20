<?php
/**
 * @var list<array<string, string>> $stats
 * @var list<array{ text: string, time: string }> $activity
 * @var list<array<string, mixed>> $recentOrders
 * @var list<array{ label: string, title: string, detail: string, href: string, tone: string }> $attention
 */
?>
<?= $this->extend('admin/layout') ?>

<?= $this->section('content') ?>
<div class="overview-actions" aria-label="Admin shortcuts">
    <a class="admin-btn" href="<?= base_url('admin/products/create') ?>">Add product</a>
    <a class="admin-btn admin-btn--ghost" href="<?= base_url('admin/orders') ?>">View orders</a>
    <a class="admin-btn admin-btn--ghost" href="<?= base_url('admin/users') ?>">View users</a>
</div>

<div class="stat-grid">
    <?php foreach ($stats as $index => $stat): ?>
        <div class="stat-card<?= $index === 0 ? ' stat-card--featured' : '' ?>">
            <p class="stat-label"><?= esc($stat['label']) ?></p>
            <p class="stat-value"><?= esc($stat['value']) ?></p>
            <p class="stat-note"><?= esc($stat['note']) ?></p>
        </div>
    <?php endforeach; ?>
</div>

<div class="overview-grid">
    <section class="panel overview-orders" aria-labelledby="recent-orders-title">
        <div class="panel-head">
            <div>
                <p class="panel-kicker">Order flow</p>
                <h2 id="recent-orders-title">Recent orders</h2>
            </div>
            <a class="panel-link" href="<?= base_url('admin/orders') ?>">View all</a>
        </div>
        <?php if ($recentOrders === []): ?>
            <p class="overview-empty">Orders will appear here after the first checkout.</p>
        <?php else: ?>
            <div class="overview-order-list">
                <?php foreach ($recentOrders as $order): ?>
                    <a class="overview-order-row" href="<?= base_url('admin/orders') ?>">
                        <span class="overview-order-main">
                            <strong><?= esc($order['reference']) ?></strong>
                            <span><?= esc($order['customer_name'] ?? 'Unknown customer') ?></span>
                        </span>
                        <span class="<?= esc(statusPillClass((string) $order['status'])) ?>"><?= esc(orderStatusLabel((string) $order['status'])) ?></span>
                        <span class="overview-order-total"><?= esc(formatPrice($order['total'])) ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <section class="panel overview-attention" aria-labelledby="attention-title">
        <div class="panel-head">
            <div>
                <p class="panel-kicker">Operations</p>
                <h2 id="attention-title">Needs attention</h2>
            </div>
        </div>
        <div class="attention-list">
            <?php foreach ($attention as $item): ?>
                <a class="attention-item attention-item--<?= esc($item['tone']) ?>" href="<?= esc($item['href']) ?>">
                    <span class="attention-label"><?= esc($item['label']) ?></span>
                    <strong><?= esc($item['title']) ?></strong>
                    <span><?= esc($item['detail']) ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    </section>
</div>

<section class="panel overview-activity" aria-labelledby="activity-title">
    <div class="panel-head">
        <div>
            <p class="panel-kicker">Readout</p>
            <h2 id="activity-title">Store activity</h2>
        </div>
    </div>
    <ul class="activity-list">
        <?php foreach ($activity as $item): ?>
            <li>
                <span><?= esc($item['text']) ?></span>
                <span class="activity-time"><?= esc($item['time']) ?></span>
            </li>
        <?php endforeach; ?>
    </ul>
</section>
<?= $this->endSection() ?>
