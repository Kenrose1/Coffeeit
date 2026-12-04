<?= $this->extend('admin/layout') ?>

<?= $this->section('content') ?>
<?php
/** @var list<array<string, mixed>> $orders */
/** @var list<string> $barangays */
/** @var string $activeBarangay */
/** @var int $totalOrders */
/** @var int $page */
/** @var int $totalPages */
/** @var int $pageSize */
$orderCount = (int) $totalOrders;
$page = max(1, $page);
$totalPages = max(1, $totalPages);
$page = min($page, $totalPages);
$firstOrder = $orders === [] ? 0 : (($page - 1) * $pageSize) + 1;
$lastOrder = (($page - 1) * $pageSize) + count($orders);

$orderPageUrl = static function (int $targetPage) use ($activeBarangay): string {
    $query = ['page' => $targetPage];
    if ($activeBarangay !== '') {
        $query['barangay'] = $activeBarangay;
    }

    return base_url('admin/orders') . '?' . http_build_query($query);
};

$countLabel = $activeBarangay === ''
    ? $orderCount . ' order' . ($orderCount === 1 ? '' : 's')
    : $orderCount . ' in ' . $activeBarangay;
?>
<div class="panel-head">
    <p class="panel-sub"><?= esc($countLabel) ?> · newest first</p>
    <?php if ($barangays !== []): ?>
        <form method="get" action="<?= base_url('admin/orders') ?>" class="admin-filter">
            <label class="sr-only" for="filter-barangay">Filter orders by barangay</label>
            <select id="filter-barangay" name="barangay" class="admin-select">
                <option value="">All barangays</option>
                <?php foreach ($barangays as $option): ?>
                    <option value="<?= esc($option) ?>"<?= $option === $activeBarangay ? ' selected' : '' ?>><?= esc($option) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="admin-btn">Filter</button>
        </form>
    <?php endif; ?>
</div>
<div class="table-wrap">
    <?php if (empty($orders)): ?>
        <div class="panel empty-state">
            <?php if ($activeBarangay !== ''): ?>
                <h2>No orders in <?= esc($activeBarangay) ?></h2>
                <p>Clear the filter to see every order.</p>
            <?php else: ?>
                <h2>No orders yet</h2>
                <p>Orders appear here the moment a customer checks out.</p>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <table class="admin-table admin-table--orders">
            <thead>
                <tr>
                    <th>Ref</th>
                    <th>Customer</th>
                    <th>Deliver to</th>
                    <th class="col-num">Total</th>
                    <th>Payment</th>
                    <th>Status</th>
                    <th class="col-num">Date</th>
                    <th class="col-actions"><span class="sr-only">Actions</span></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($orders as $order): ?>
                    <?php
                    $status = (string) $order['status'];
                    // Only the next legal step is offered, so an invalid
                    // transition is unreachable rather than merely discouraged.
                    $next = match ($status) {
                        'pending'   => ['confirmed', 'Confirm'],
                        'confirmed' => ['delivered', 'Mark delivered'],
                        default     => null,
                    };
                    ?>
                    <tr>
                        <td><a class="admin-ref" href="<?= base_url('admin/orders/' . rawurlencode((string) $order['reference'])) ?>"><code><?= esc($order['reference']) ?></code></a></td>
                        <td class="admin-customer"><?= esc($order['customer_name'] ?? '—') ?></td>
                        <td>
                            <?php $deliverTo = formatDeliveryAddress($order); ?>
                            <?php if ($deliverTo === ''): ?>
                                <span class="admin-meta">&mdash;</span>
                            <?php else: ?>
                                <span class="admin-address"><?= esc($deliverTo) ?></span>
                                <?php if (! empty($order['delivery_landmark'])): ?>
                                    <span class="admin-meta">Near <?= esc($order['delivery_landmark']) ?></span>
                                <?php endif; ?>
                            <?php endif; ?>
                        </td>
                        <td class="admin-num"><?= esc(formatPrice($order['total'])) ?></td>
                        <td><span class="admin-tag"><?= esc($order['payment_method']) ?></span></td>
                        <td><span class="<?= esc(statusPillClass($status)) ?>"><?= esc(orderStatusLabel($status)) ?></span></td>
                        <td class="admin-date"><?= esc(date('M j, Y H:i', strtotime($order['created_at']))) ?></td>
                        <td class="admin-actions">
                            <?php if ($next !== null): ?>
                                <form method="post" class="admin-inline-form"
                                      action="<?= base_url('admin/orders/' . (int) $order['id'] . '/status') ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="list_page" value="<?= $page ?>">
                                    <input type="hidden" name="list_barangay" value="<?= esc($activeBarangay, 'attr') ?>">
                                    <input type="hidden" name="status" value="<?= esc($next[0]) ?>">
                                    <button type="submit" class="admin-btn"><?= esc($next[1]) ?></button>
                                </form>
                                <form method="post" class="admin-inline-form"
                                      action="<?= base_url('admin/orders/' . (int) $order['id'] . '/status') ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="list_page" value="<?= $page ?>">
                                    <input type="hidden" name="list_barangay" value="<?= esc($activeBarangay, 'attr') ?>">
                                    <input type="hidden" name="status" value="cancelled">
                                    <button type="submit" class="admin-btn admin-btn--danger"
                                            data-confirm="Cancel <?= esc($order['reference']) ?>? Stock will be returned to the catalog.">Cancel</button>
                                </form>
                            <?php else: ?>
                                <span class="admin-meta">&mdash;</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php if ($totalPages > 1): ?>
    <?php
    $windowStart = max(1, $page - 2);
    $windowEnd = min($totalPages, $page + 2);
    ?>
    <div class="orders-pagination-wrap">
        <p class="orders-pagination-summary">
            Showing <?= $firstOrder ?>–<?= $lastOrder ?> of <?= $orderCount ?> orders<?= $activeBarangay !== '' ? ' in ' . esc($activeBarangay) : '' ?>
        </p>
        <nav class="orders-pagination" aria-label="Order pages">
            <ul>
                <?php if ($page > 1): ?>
                    <li><a href="<?= esc($orderPageUrl($page - 1), 'attr') ?>">Previous</a></li>
                <?php else: ?>
                    <li><span aria-disabled="true">Previous</span></li>
                <?php endif; ?>

                <?php if ($windowStart > 1): ?>
                    <li><a href="<?= esc($orderPageUrl(1), 'attr') ?>" aria-label="Page 1">1</a></li>
                    <?php if ($windowStart > 2): ?>
                        <li><span class="orders-pagination-ellipsis" aria-hidden="true">…</span></li>
                    <?php endif; ?>
                <?php endif; ?>

                <?php for ($targetPage = $windowStart; $targetPage <= $windowEnd; $targetPage++): ?>
                    <?php if ($targetPage === $page): ?>
                        <li><span aria-current="page" aria-label="Page <?= $targetPage ?>, current page"><?= $targetPage ?></span></li>
                    <?php else: ?>
                        <li><a href="<?= esc($orderPageUrl($targetPage), 'attr') ?>" aria-label="Page <?= $targetPage ?>"><?= $targetPage ?></a></li>
                    <?php endif; ?>
                <?php endfor; ?>

                <?php if ($windowEnd < $totalPages): ?>
                    <?php if ($windowEnd < $totalPages - 1): ?>
                        <li><span class="orders-pagination-ellipsis" aria-hidden="true">…</span></li>
                    <?php endif; ?>
                    <li><a href="<?= esc($orderPageUrl($totalPages), 'attr') ?>" aria-label="Page <?= $totalPages ?>"><?= $totalPages ?></a></li>
                <?php endif; ?>

                <?php if ($page < $totalPages): ?>
                    <li><a href="<?= esc($orderPageUrl($page + 1), 'attr') ?>">Next</a></li>
                <?php else: ?>
                    <li><span aria-disabled="true">Next</span></li>
                <?php endif; ?>
            </ul>
        </nav>
    </div>
<?php endif; ?>
<?= $this->endSection() ?>
