<?php
/**
 * @var array<string, mixed> $report
 * @var list<array<string, mixed>> $tableDays
 * @var int $tablePage
 * @var int $tablePages
 * @var bool $includeZeroDays
 * @var bool $tableOpen
 */
$rangeDays = (int) $report['range']['days'];
$rangeOptions = [7, 30, 90];
$trend = $report['trend'];
$statusMix = $report['status_mix'];
$tablePage = max(1, $tablePage);
$tableSize = 10;
$tablePages = max(1, $tablePages);
$tablePage = min($tablePage, $tablePages);
$tableOffset = ($tablePage - 1) * $tableSize;
$tableRows = array_slice($tableDays, $tableOffset, $tableSize);
$tableTotal = count($tableDays);
$tableFirstRow = $tableRows === [] ? 0 : $tableOffset + 1;
$tableLastRow = $tableOffset + count($tableRows);
$calendarDayCount = count($trend['days']);
$activeDayCount = count(array_filter(
    $trend['days'],
    static fn (array $day): bool => (int) $day['orders'] > 0
));

$tablePageUrl = static function (int $page) use ($rangeDays, $includeZeroDays): string {
    $query = ['range' => $rangeDays, 'page' => $page];
    if ($includeZeroDays) {
        $query['include_zero'] = 1;
    }

    return base_url('admin/analytics') . '?' . http_build_query($query) . '#daily-trend-table';
};

$tableModeUrl = static function (bool $showZeroDays) use ($rangeDays): string {
    $query = ['range' => $rangeDays, 'page' => 1];
    if ($showZeroDays) {
        $query['include_zero'] = 1;
    }

    return base_url('admin/analytics') . '?' . http_build_query($query) . '#daily-trend-table';
};

$tableRangeUrl = static function (int $range) use ($includeZeroDays, $tableOpen): string {
    $query = ['range' => $range];
    if ($tableOpen) {
        $query['page'] = 1;
        if ($includeZeroDays) {
            $query['include_zero'] = 1;
        }
    }

    return base_url('admin/analytics') . '?' . http_build_query($query);
};

$barCount = max(1, (int) $trend['bar_count']);
$axisLabels = [];
if ($trend['has_data'] && count($trend['days']) > 1) {
    $lastIndex = count($trend['days']) - 1;
    $axisLabels = [
        $trend['days'][0]['label'],
        $trend['days'][intdiv($lastIndex, 2)]['label'],
        $trend['days'][$lastIndex]['label'],
    ];
}
$peakLabel = formatPrice((float) $trend['peak']);
$chartSummary = $trend['has_data']
    ? sprintf(
        'Delivered sales from %s. %d of %d days had deliveries. Peak daily sales %s. %d delivered orders totaling %s.',
        $report['range']['label'],
        $activeDayCount,
        $calendarDayCount,
        $peakLabel,
        (int) $trend['total_orders'],
        formatPrice((float) $trend['total_revenue'])
    )
    : 'No delivered orders in the selected period.';
?>
<?= $this->extend('admin/layout') ?>

<?= $this->section('content') ?>
<nav class="analytics-range" aria-label="Analytics date range">
    <div class="analytics-period">
        <span class="analytics-period-label">Reporting period</span>
        <strong><?= esc($report['range']['label']) ?></strong>
        <span class="analytics-comparison">Compared with <?= esc($report['range']['previous_label']) ?></span>
    </div>
    <ul class="analytics-range-list">
        <?php foreach ($rangeOptions as $option): ?>
            <li>
                <a
                    href="<?= esc($tableRangeUrl($option), 'attr') ?>"
                    <?= $option === $rangeDays ? 'aria-current="true"' : '' ?>
                ><?= $option ?> days</a>
            </li>
        <?php endforeach; ?>
    </ul>
</nav>

<div class="analytics-kpis">
    <?php foreach ($report['kpis'] as $kpi): ?>
        <article class="stat-card">
            <p class="stat-label"><?= esc($kpi['label']) ?></p>
            <p class="stat-value"><?= esc($kpi['value']) ?></p>
            <p class="analytics-delta analytics-delta--<?= esc($kpi['delta']['tone']) ?>">
                <span aria-hidden="true">
                    <?= $kpi['delta']['direction'] === 'up' ? '▲' : ($kpi['delta']['direction'] === 'down' ? '▼' : '—') ?>
                </span>
                <?= esc($kpi['delta']['text']) ?>
            </p>
            <p class="stat-note"><?= esc($kpi['note']) ?></p>
        </article>
    <?php endforeach; ?>
</div>

<section class="panel analytics-trend" aria-labelledby="analytics-trend-title">
    <div class="panel-head">
        <div>
            <p class="panel-kicker">Performance</p>
            <h2 id="analytics-trend-title">Delivered sales trend</h2>
            <p class="panel-sub"><?= esc($report['range']['label']) ?> · Sales counted on delivery date</p>
        </div>
    </div>

    <?php if (! $trend['has_data']): ?>
        <p class="analytics-empty">No delivered orders in this period. The chart will fill as orders are marked delivered.</p>
    <?php else: ?>
        <figure class="analytics-figure">
            <figcaption class="analytics-caption"><?= esc($chartSummary) ?></figcaption>
            <div class="analytics-chart-scroll">
                <div class="analytics-plot" style="min-width: max(100%, <?= $barCount * 7 ?>px)">
                    <div
                        class="analytics-bars"
                        role="img"
                        aria-label="<?= esc($chartSummary, 'attr') ?>"
                    >
                        <?php foreach ($trend['days'] as $day): ?>
                            <div
                                class="analytics-bar-column"
                                title="<?= esc(sprintf('%s: %s, %d delivered orders', $day['label'], formatPrice($day['revenue']), $day['orders']), 'attr') ?>"
                            >
                                <div
                                    class="analytics-bar<?= $day['orders'] > 0 ? '' : ' analytics-bar--zero' ?>"
                                    style="height: <?= esc((string) $day['height'], 'attr') ?>%"
                                ></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <?php if ($axisLabels !== []): ?>
                        <p class="analytics-axis" aria-hidden="true">
                            <span><?= esc($axisLabels[0]) ?></span>
                            <span><?= esc($axisLabels[1]) ?></span>
                            <span><?= esc($axisLabels[2]) ?></span>
                        </p>
                    <?php endif; ?>
                </div>
            </div>
        </figure>
    <?php endif; ?>

    <details id="daily-trend-table" class="analytics-data" <?= $tableOpen ? 'open' : '' ?>>
        <summary>View daily trend as a table</summary>

        <?php if ($activeDayCount < $calendarDayCount): ?>
            <nav class="analytics-table-mode" aria-label="Daily trend table dates">
                <ul>
                    <li>
                        <?php if (! $includeZeroDays): ?>
                            <span aria-current="true">Days with deliveries (<?= $activeDayCount ?>)</span>
                        <?php else: ?>
                            <a href="<?= esc($tableModeUrl(false), 'attr') ?>">Days with deliveries (<?= $activeDayCount ?>)</a>
                        <?php endif; ?>
                    </li>
                    <li>
                        <?php if ($includeZeroDays): ?>
                            <span aria-current="true">All dates (<?= $calendarDayCount ?>)</span>
                        <?php else: ?>
                            <a href="<?= esc($tableModeUrl(true), 'attr') ?>">Show zero-delivery days (<?= $calendarDayCount ?>)</a>
                        <?php endif; ?>
                    </li>
                </ul>
            </nav>
        <?php endif; ?>

        <?php if ($tableTotal === 0): ?>
            <p class="analytics-empty analytics-table-empty">
                No delivered orders in this period. Use “Show zero-delivery days” to view every date in the selected range.
            </p>
        <?php else: ?>
            <div class="table-wrap">
                <table class="admin-table analytics-table">
                    <caption class="sr-only">
                        Daily delivered sales and orders, rows <?= $tableFirstRow ?> to <?= $tableLastRow ?> of <?= $tableTotal ?> <?= $includeZeroDays ? 'calendar days' : 'days with deliveries' ?>
                    </caption>
                    <thead>
                        <tr>
                            <th scope="col">Date</th>
                            <th scope="col">Delivered orders</th>
                            <th scope="col">Delivered sales</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($tableRows as $day): ?>
                            <tr>
                                <td><?= esc($day['label']) ?></td>
                                <td class="admin-num"><?= (int) $day['orders'] ?></td>
                                <td class="admin-num"><?= esc(formatPrice($day['revenue'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($tablePages > 1): ?>
                <div class="analytics-pagination-wrap">
                    <p class="analytics-pagination-summary">
                        Showing <?= $tableFirstRow ?>–<?= $tableLastRow ?> of <?= $tableTotal ?> <?= $includeZeroDays ? 'calendar days' : 'days with deliveries' ?> · Page <?= $tablePage ?> of <?= $tablePages ?>
                    </p>
                    <nav class="analytics-pagination" aria-label="Daily trend table pages">
                        <ul>
                            <?php if ($tablePage > 1): ?>
                                <li><a href="<?= esc($tablePageUrl($tablePage - 1), 'attr') ?>">Previous</a></li>
                            <?php else: ?>
                                <li><span aria-disabled="true">Previous</span></li>
                            <?php endif; ?>

                            <?php for ($page = 1; $page <= $tablePages; $page++): ?>
                                <li>
                                    <?php if ($page === $tablePage): ?>
                                        <span aria-current="page" aria-label="Page <?= $page ?>, current page"><?= $page ?></span>
                                    <?php else: ?>
                                        <a href="<?= esc($tablePageUrl($page), 'attr') ?>" aria-label="Page <?= $page ?>"><?= $page ?></a>
                                    <?php endif; ?>
                                </li>
                            <?php endfor; ?>

                            <?php if ($tablePage < $tablePages): ?>
                                <li><a href="<?= esc($tablePageUrl($tablePage + 1), 'attr') ?>">Next</a></li>
                            <?php else: ?>
                                <li><span aria-disabled="true">Next</span></li>
                            <?php endif; ?>
                        </ul>
                    </nav>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </details>
</section>

<div class="analytics-grid">
    <section class="panel analytics-status" aria-labelledby="analytics-status-title">
        <div class="panel-head">
            <div>
                <p class="panel-kicker">Pipeline</p>
                <h2 id="analytics-status-title">Order status mix</h2>
                <p class="panel-sub"><?= esc($report['range']['label']) ?> · Orders placed</p>
            </div>
        </div>

        <?php if (! $statusMix['has_data']): ?>
            <p class="analytics-empty">No orders were placed in this period.</p>
        <?php else: ?>
            <div class="analytics-status-bar" aria-hidden="true">
                <?php foreach ($statusMix['items'] as $item): ?>
                    <?php if ($item['count'] > 0): ?>
                        <span
                            class="analytics-status-segment analytics-status-segment--<?= esc($item['status']) ?>"
                            style="width: <?= esc((string) $item['percentage'], 'attr') ?>%"
                        ></span>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>

            <ul class="analytics-status-list">
                <?php foreach ($statusMix['items'] as $item): ?>
                    <li>
                        <span class="<?= esc(statusPillClass($item['status'])) ?>"><?= esc($item['label']) ?></span>
                        <strong><?= (int) $item['count'] ?></strong>
                        <span><?= number_format((float) $item['percentage'], 1) ?>%</span>
                    </li>
                <?php endforeach; ?>
            </ul>

            <p class="analytics-footnote">
                Cancellation rate: <strong><?= number_format((float) $statusMix['cancellation_rate'], 1) ?>%</strong>
                of <?= (int) $statusMix['total'] ?> orders placed.
            </p>
        <?php endif; ?>
    </section>

    <section class="panel analytics-stock" aria-labelledby="analytics-stock-title">
        <div class="panel-head">
            <div>
                <p class="panel-kicker">Inventory</p>
                <h2 id="analytics-stock-title">Low-stock impact</h2>
                <p class="panel-sub">Out of stock, or under 7 days of cover</p>
            </div>
        </div>

        <?php if (! $report['low_stock']['has_data']): ?>
            <p class="analytics-empty">No active product is out of stock or below seven days of stock cover.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table class="admin-table analytics-table">
                    <caption class="sr-only">Active products that are out of stock or have less than seven days of stock cover</caption>
                    <thead>
                        <tr>
                            <th scope="col">Product</th>
                            <th scope="col">Stock</th>
                            <th scope="col">Units sold</th>
                            <th scope="col">Stock cover</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($report['low_stock']['items'] as $item): ?>
                            <tr>
                                <td>
                                    <?= esc($item['name']) ?>
                                    <?php if ($item['out_of_stock']): ?>
                                        <span class="admin-stock-out">Out of stock</span>
                                    <?php endif; ?>
                                </td>
                                <td class="admin-num"><?= (int) $item['stock'] ?></td>
                                <td class="admin-num"><?= (int) $item['units_sold'] ?></td>
                                <td class="admin-num">
                                    <?php if ($item['out_of_stock']): ?>
                                        —
                                    <?php else: ?>
                                        <?= esc(number_format((float) $item['days_cover'], 1)) ?> days
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <p class="analytics-footnote">
                Units sold uses the fixed last-30-days delivered-sales window, independent of the range selected above.
            </p>
        <?php endif; ?>
    </section>
</div>

<section class="panel analytics-products" aria-labelledby="analytics-products-title">
    <div class="panel-head">
        <div>
            <p class="panel-kicker">Catalog</p>
            <h2 id="analytics-products-title">Top products</h2>
            <p class="panel-sub"><?= esc($report['range']['label']) ?> · Ranked by units sold</p>
        </div>
    </div>

    <?php if ($report['top_products'] === []): ?>
        <p class="analytics-empty">No products were delivered in this period.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="admin-table analytics-table">
                <caption class="sr-only">Top products by units sold during the selected period</caption>
                <thead>
                    <tr>
                        <th scope="col">Product</th>
                        <th scope="col">Units sold</th>
                        <th scope="col">Delivered orders</th>
                        <th scope="col">Delivered sales</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($report['top_products'] as $product): ?>
                        <tr>
                            <td><?= esc($product['product_name']) ?></td>
                            <td class="admin-num"><?= (int) $product['units'] ?></td>
                            <td class="admin-num"><?= (int) $product['order_count'] ?></td>
                            <td class="admin-num"><?= esc(formatPrice($product['revenue'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<section class="panel analytics-delivery" aria-labelledby="analytics-delivery-title">
    <div class="panel-head">
        <div>
            <p class="panel-kicker">Delivery</p>
            <h2 id="analytics-delivery-title">Delivery locations</h2>
            <p class="panel-sub"><?= esc($report['range']['label']) ?> · Delivered orders by barangay</p>
        </div>
    </div>

    <?php if ($report['delivery_locations'] === []): ?>
        <p class="analytics-empty">No deliveries were recorded in this period.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="admin-table analytics-table">
                <caption class="sr-only">Delivered orders and sales grouped by barangay</caption>
                <thead>
                    <tr>
                        <th scope="col">Barangay</th>
                        <th scope="col">Delivered orders</th>
                        <th scope="col">Delivered sales</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($report['delivery_locations'] as $location): ?>
                        <tr>
                            <td><?= esc($location['location']) ?></td>
                            <td class="admin-num"><?= (int) $location['order_count'] ?></td>
                            <td class="admin-num"><?= esc(formatPrice($location['revenue'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<p class="analytics-method">
    Reporting days use Asia/Manila. Delivered sales count an order when it is marked delivered;
    pending and confirmed cash-on-delivery orders are excluded.
</p>
<?= $this->endSection() ?>
