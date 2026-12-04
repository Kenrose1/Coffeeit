<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;
use DateTimeImmutable;
use DateTimeZone;

/**
 * First-party sales reporting for the admin Analytics page.
 *
 * Realized sales are attributed to the moment an order is marked delivered,
 * so the report reflects money earned rather than orders merely placed. All
 * calendar boundaries use Asia/Manila, while timestamps are stored in UTC.
 */
class AdminAnalytics
{
    private const REPORT_TIMEZONE = 'Asia/Manila';
    private const DB_TIMEZONE     = 'UTC';
    private const LOW_STOCK_DAYS  = 7;
    private const SALES_WINDOW    = 30;

    public function __construct(private BaseConnection $db)
    {
    }

    /**
     * Build the complete report payload for one range.
     *
     * @return array<string, mixed>
     */
    public function report(int $days): array
    {
        helper('catalog');

        [$start, $end]           = $this->period($days, false);
        [$previousStart, $previousEnd] = $this->period($days, true);

        $current  = $this->totals($start, $end);
        $previous = $this->totals($previousStart, $previousEnd);

        return [
            'range' => [
                'days'    => $days,
                'start'   => $start,
                'end'     => $end,
                'label'   => $this->rangeLabel($start, $end),
                'previous_label' => $this->rangeLabel($previousStart, $previousEnd),
            ],
            'kpis' => $this->kpis($current, $previous, $days),
            'trend' => $this->trend($start, $end),
            'status_mix' => $this->statusMix($start, $end),
            'top_products' => $this->topProducts($start, $end),
            'delivery_locations' => $this->deliveryLocations($start, $end),
            'low_stock' => $this->lowStock(),
        ];
    }

    /**
     * Inclusive current period, or the equal-length period immediately before
     * it, expressed as local calendar days with an exclusive end boundary.
     *
     * @return array{0: DateTimeImmutable, 1: DateTimeImmutable}
     */
    private function period(int $days, bool $previous): array
    {
        $local = new DateTimeZone(self::REPORT_TIMEZONE);
        $today = (new DateTimeImmutable('now', $local))->setTime(0, 0);
        $start = $today->modify(sprintf('-%d days', $days - 1));

        if ($previous) {
            $start = $start->modify(sprintf('-%d days', $days));
        }

        return [$start, $start->modify(sprintf('+%d days', $days))];
    }

    private function rangeLabel(DateTimeImmutable $start, DateTimeImmutable $end): string
    {
        return sprintf(
            '%s – %s',
            $start->format('M j'),
            $end->modify('-1 day')->format('M j, Y')
        );
    }

    private function utc(DateTimeImmutable $date): string
    {
        return $date->setTimezone(new DateTimeZone(self::DB_TIMEZONE))
            ->format('Y-m-d H:i:s');
    }

    /**
     * @return array{orders: int, revenue: float, units: int, aov: float}
     */
    private function totals(DateTimeImmutable $start, DateTimeImmutable $end): array
    {
        $startUtc = $this->utc($start);
        $endUtc   = $this->utc($end);

        $orderRow = $this->db->table('orders')
            ->select('COUNT(*) AS order_count, COALESCE(SUM(total), 0) AS revenue', false)
            ->where('status', 'delivered')
            ->where('delivered_at >=', $startUtc)
            ->where('delivered_at <', $endUtc)
            ->get()
            ->getRowArray();

        $unitRow = $this->db->table('order_items')
            ->select('COALESCE(SUM(order_items.qty), 0) AS units', false)
            ->join('orders', 'orders.id = order_items.order_id', 'inner')
            ->where('orders.status', 'delivered')
            ->where('orders.delivered_at >=', $startUtc)
            ->where('orders.delivered_at <', $endUtc)
            ->get()
            ->getRowArray();

        $orders  = (int) ($orderRow['order_count'] ?? 0);
        $revenue = (float) ($orderRow['revenue'] ?? 0);
        $units   = (int) ($unitRow['units'] ?? 0);

        return [
            'orders'  => $orders,
            'revenue' => $revenue,
            'units'   => $units,
            'aov'     => $orders > 0 ? $revenue / $orders : 0.0,
        ];
    }

    /**
     * @param array{orders: int, revenue: float, units: int, aov: float} $current
     * @param array{orders: int, revenue: float, units: int, aov: float} $previous
     * @return list<array<string, mixed>>
     */
    private function kpis(array $current, array $previous, int $days): array
    {
        return [
            [
                'key'    => 'revenue',
                'label'  => 'Delivered sales',
                'value'  => formatPrice($current['revenue']),
                'delta'  => $this->delta($current['revenue'], $previous['revenue']),
                'note'   => sprintf('vs previous %d days', $days),
            ],
            [
                'key'    => 'orders',
                'label'  => 'Delivered orders',
                'value'  => (string) $current['orders'],
                'delta'  => $this->delta((float) $current['orders'], (float) $previous['orders']),
                'note'   => sprintf('vs previous %d days', $days),
            ],
            [
                'key'    => 'aov',
                'label'  => 'Average order value',
                'value'  => formatPrice($current['aov']),
                'delta'  => $this->delta($current['aov'], $previous['aov']),
                'note'   => sprintf('vs previous %d days', $days),
            ],
            [
                'key'    => 'units',
                'label'  => 'Units sold',
                'value'  => (string) $current['units'],
                'delta'  => $this->delta((float) $current['units'], (float) $previous['units']),
                'note'   => sprintf('vs previous %d days', $days),
            ],
        ];
    }

    /**
     * Comparison text always carries direction in words, so trend is never
     * communicated by color alone.
     *
     * @return array{text: string, tone: string, direction: string}
     */
    private function delta(float $current, float $previous): array
    {
        if ($previous == 0.0 && $current == 0.0) {
            return ['text' => 'No change', 'tone' => 'flat', 'direction' => 'flat'];
        }

        if ($previous == 0.0) {
            return ['text' => 'No prior-period data', 'tone' => 'flat', 'direction' => 'flat'];
        }

        $percent = (($current - $previous) / $previous) * 100;

        if (abs($percent) < 0.05) {
            return ['text' => 'No change', 'tone' => 'flat', 'direction' => 'flat'];
        }

        return [
            'text'      => sprintf('%s %.1f%%', $percent > 0 ? 'Up' : 'Down', abs($percent)),
            'tone'      => $percent > 0 ? 'positive' : 'negative',
            'direction' => $percent > 0 ? 'up' : 'down',
        ];
    }

    /**
     * Daily delivered-sales series. Missing days are emitted as zero so the
     * chart has a complete x-axis and the data table always matches it.
     *
     * @return array<string, mixed>
     */
    private function trend(DateTimeImmutable $start, DateTimeImmutable $end): array
    {
        $rows = $this->db->table('orders')
            ->select(
                "DATE(CONVERT_TZ(delivered_at, '+00:00', '+08:00')) AS report_day,
                 COUNT(*) AS order_count,
                 COALESCE(SUM(total), 0) AS revenue",
                false
            )
            ->where('status', 'delivered')
            ->where('delivered_at >=', $this->utc($start))
            ->where('delivered_at <', $this->utc($end))
            ->groupBy('report_day', false)
            ->get()
            ->getResultArray();

        $byDay = [];
        foreach ($rows as $row) {
            $byDay[(string) $row['report_day']] = [
                'orders'  => (int) $row['order_count'],
                'revenue' => (float) $row['revenue'],
            ];
        }

        $days = [];
        for ($day = $start; $day < $end; $day = $day->modify('+1 day')) {
            $key = $day->format('Y-m-d');
            $data = $byDay[$key] ?? ['orders' => 0, 'revenue' => 0.0];

            $days[] = [
                'date'    => $key,
                'label'   => $day->format('M j'),
                'orders'  => $data['orders'],
                'revenue' => $data['revenue'],
                'height'  => 0.0,
            ];
        }

        $peak = 0.0;
        foreach ($days as $day) {
            $peak = max($peak, $day['revenue']);
        }

        foreach ($days as &$day) {
            if ($peak > 0 && $day['revenue'] > 0) {
                // A positive but tiny bar must remain visible on a 90-day range.
                $day['height'] = max(1.0, round(($day['revenue'] / $peak) * 100, 1));
            }
        }
        unset($day);

        $totalOrders  = array_sum(array_column($days, 'orders'));
        $totalRevenue = array_sum(array_column($days, 'revenue'));

        return [
            'days'          => $days,
            'peak'          => $peak,
            'total_orders'  => (int) $totalOrders,
            'total_revenue' => (float) $totalRevenue,
            'has_data'      => $totalOrders > 0,
            'bar_count'     => count($days),
        ];
    }

    /**
     * Current status of every order placed in the selected period.
     *
     * @return array<string, mixed>
     */
    private function statusMix(DateTimeImmutable $start, DateTimeImmutable $end): array
    {
        $rows = $this->db->table('orders')
            ->select('status, COUNT(*) AS order_count', false)
            ->where('created_at >=', $this->utc($start))
            ->where('created_at <', $this->utc($end))
            ->groupBy('status')
            ->get()
            ->getResultArray();

        $counts = array_fill_keys(orderStatusOptions(), 0);
        foreach ($rows as $row) {
            $status = (string) $row['status'];
            if (array_key_exists($status, $counts)) {
                $counts[$status] = (int) $row['order_count'];
            }
        }

        $total = array_sum($counts);
        $items = [];

        foreach ($counts as $status => $count) {
            $items[] = [
                'status'      => $status,
                'label'       => orderStatusLabel($status),
                'count'       => (int) $count,
                'percentage'  => $total > 0 ? round(($count / $total) * 100, 1) : 0.0,
            ];
        }

        return [
            'items'            => $items,
            'total'            => (int) $total,
            'cancellation_rate' => $total > 0
                ? round(($counts['cancelled'] / $total) * 100, 1)
                : 0.0,
            'has_data' => $total > 0,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function topProducts(DateTimeImmutable $start, DateTimeImmutable $end): array
    {
        $rows = $this->db->table('order_items')
            ->select(
                'order_items.name AS product_name,
                 SUM(order_items.qty) AS units,
                 SUM(order_items.price * order_items.qty) AS revenue,
                 COUNT(DISTINCT order_items.order_id) AS order_count',
                false
            )
            ->join('orders', 'orders.id = order_items.order_id', 'inner')
            ->where('orders.status', 'delivered')
            ->where('orders.delivered_at >=', $this->utc($start))
            ->where('orders.delivered_at <', $this->utc($end))
            ->groupBy('order_items.product_id, order_items.name')
            ->orderBy('units', 'DESC')
            ->orderBy('revenue', 'DESC')
            ->limit(8)
            ->get()
            ->getResultArray();

        $products = [];
        foreach ($rows as $row) {
            $products[] = [
                'product_name' => (string) $row['product_name'],
                'units'        => (int) $row['units'],
                'revenue'      => (float) $row['revenue'],
                'order_count'  => (int) $row['order_count'],
            ];
        }

        return $products;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function deliveryLocations(DateTimeImmutable $start, DateTimeImmutable $end): array
    {
        $rows = $this->db->table('orders')
            ->select(
                "COALESCE(NULLIF(TRIM(delivery_barangay), ''), 'Unspecified') AS location,
                 COUNT(*) AS order_count,
                 COALESCE(SUM(total), 0) AS revenue",
                false
            )
            ->where('status', 'delivered')
            ->where('delivered_at >=', $this->utc($start))
            ->where('delivered_at <', $this->utc($end))
            ->groupBy('location', false)
            ->orderBy('order_count', 'DESC')
            ->orderBy('revenue', 'DESC')
            ->limit(10)
            ->get()
            ->getResultArray();

        $locations = [];
        foreach ($rows as $row) {
            $locations[] = [
                'location'    => (string) $row['location'],
                'order_count' => (int) $row['order_count'],
                'revenue'     => (float) $row['revenue'],
            ];
        }

        return $locations;
    }

    /**
     * Active products already out of stock, or with less than a week of
     * stock cover based on units delivered during the fixed 30-day window.
     *
     * @return array{items: list<array<string, mixed>>, has_data: bool}
     */
    private function lowStock(): array
    {
        $products = $this->db->table('products')
            ->select('id, name, stock')
            ->where('is_active', 1)
            ->orderBy('name', 'ASC')
            ->get()
            ->getResultArray();

        if ($products === []) {
            return ['items' => [], 'has_data' => false];
        }

        $local = new DateTimeZone(self::REPORT_TIMEZONE);
        $today = (new DateTimeImmutable('now', $local))->setTime(0, 0);
        $start = $today->modify(sprintf('-%d days', self::SALES_WINDOW - 1));
        $end   = $today->modify('+1 day');

        $salesRows = $this->db->table('order_items')
            ->select('order_items.product_id AS product_id, SUM(order_items.qty) AS units', false)
            ->join('orders', 'orders.id = order_items.order_id', 'inner')
            ->where('orders.status', 'delivered')
            ->where('orders.delivered_at >=', $this->utc($start))
            ->where('orders.delivered_at <', $this->utc($end))
            ->where('order_items.product_id IS NOT NULL', null, false)
            ->groupBy('order_items.product_id')
            ->get()
            ->getResultArray();

        $unitsByProduct = [];
        foreach ($salesRows as $row) {
            $unitsByProduct[(int) $row['product_id']] = (int) $row['units'];
        }

        $items = [];
        foreach ($products as $product) {
            $stock = (int) $product['stock'];
            $units = $unitsByProduct[(int) $product['id']] ?? 0;
            $dailyRate = $units / self::SALES_WINDOW;
            $cover = $dailyRate > 0 ? $stock / $dailyRate : null;
            $outOfStock = $stock <= 0;
            $isLow = $outOfStock || ($cover !== null && $cover < self::LOW_STOCK_DAYS);

            if (! $isLow) {
                continue;
            }

            $items[] = [
                'name'         => (string) $product['name'],
                'stock'        => $stock,
                'units_sold'   => $units,
                'days_cover'   => $cover,
                'out_of_stock' => $outOfStock,
                'sort_cover'   => $outOfStock ? 0.0 : (float) $cover,
            ];
        }

        usort($items, static function (array $left, array $right): int {
            if ($left['out_of_stock'] !== $right['out_of_stock']) {
                return $left['out_of_stock'] ? -1 : 1;
            }

            $coverOrder = $left['sort_cover'] <=> $right['sort_cover'];
            if ($coverOrder !== 0) {
                return $coverOrder;
            }

            return $right['units_sold'] <=> $left['units_sold'];
        });

        foreach ($items as &$item) {
            unset($item['sort_cover']);
            if ($item['days_cover'] !== null) {
                $item['days_cover'] = round((float) $item['days_cover'], 1);
            }
        }
        unset($item);

        return [
            'items'    => array_slice($items, 0, 10),
            'has_data' => $items !== [],
        ];
    }
}
