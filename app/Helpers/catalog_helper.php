<?php

// Catalog presentation helpers.
//
// Every mapping from a stored value to a display label or CSS class lives here.
// The storefront and the admin panel both call these, so adding a roast level
// or a badge variant is a one-line change and renaming a class in the
// stylesheet can never orphan a seeded row.

if (! function_exists('roastOptions')) {
    /**
     * Canonical roast vocabulary, in the order the filter presents them.
     * Store lowercase slugs; the display label is derived here.
     */
    function roastOptions(): array
    {
        return ['light', 'medium', 'medium-dark', 'dark'];
    }
}

if (! function_exists('roastLabel')) {
    function roastLabel(?string $roast): string
    {
        return match ($roast) {
            'light'       => 'Light',
            'medium'      => 'Medium',
            'medium-dark' => 'Medium Dark',
            'dark'        => 'Dark',
            default       => '',
        };
    }
}

if (! function_exists('roastCount')) {
    /**
     * Products per roast level, for the filter chip counts.
     *
     * @param list<array<string, mixed>> $products
     *
     * @return array<string, int>
     */
    function roastCount(array $products): array
    {
        $counts = array_fill_keys(roastOptions(), 0);

        foreach ($products as $product) {
            $roast = (string) ($product['roast'] ?? '');
            if (array_key_exists($roast, $counts)) {
                $counts[$roast]++;
            }
        }

        return $counts;
    }
}

if (! function_exists('badgeClass')) {
    /**
     * CSS class for a badge, in the requested context.
     *
     * The storefront and the admin table use separate class families, so the
     * context picks the vocabulary. Returns '' for an unset or unrecognised
     * badge — callers must skip rendering entirely rather than emit an empty
     * element, because the storefront pill is absolutely positioned.
     */
    function badgeClass(?string $badge, string $context = 'storefront'): string
    {
        $map = [
            'Best Seller' => [
                'storefront' => 'best-seller-pill',
                'admin'      => 'admin-badge admin-badge-gold',
            ],
            'Top Pick' => [
                'storefront' => 'top-pick-pill',
                'admin'      => 'admin-badge admin-badge-light',
            ],
            'New Arrival' => [
                'storefront' => 'new-arrival-pill',
                'admin'      => 'admin-badge admin-badge-green',
            ],
        ];

        return $map[$badge][$context] ?? '';
    }
}

if (! function_exists('badgeOptions')) {
    /**
     * Badge values an admin can assign, in display order. The empty key is the
     * "no badge" choice, which stores NULL.
     *
     * @return array<string, string>
     */
    function badgeOptions(): array
    {
        return [
            ''             => 'None',
            'Best Seller'  => 'Best Seller',
            'Top Pick'     => 'Top Pick',
            'New Arrival'  => 'New Arrival',
        ];
    }
}

if (! function_exists('formatPrice')) {
    /**
     * Format a stored DECIMAL as a peso amount. The currency symbol belongs
     * here in the view layer, never in the database.
     */
    function formatPrice(int|float|string|null $price): string
    {
        return '₱' . number_format((float) $price, 2);
    }
}

if (! function_exists('productImageUrl')) {
    /**
     * Build the public URL for a product image.
     *
     * The database stores only the filename. If the uploads directory ever
     * moves, this is the single place that changes.
     */
    function productImageUrl(?string $image): string
    {
        if ($image === null || $image === '') {
            return base_url('images/Coffee.png');
        }

        return base_url('uploads/products/' . $image);
    }
}

if (! function_exists('deliveryFeePerBag')) {
    /**
     * Flat courier subsidy charged per bag. Kept here so the rule is one
     * edit rather than a literal repeated in the cart view and the summary.
     */
    function deliveryFeePerBag(): float
    {
        return 15.00;
    }
}

if (! function_exists('freeDeliveryThreshold')) {
    /**
     * Bag count at which delivery becomes free. Chosen to sit near the point
     * where a 3-bag order clears the courier cost.
     */
    function freeDeliveryThreshold(): int
    {
        return 3;
    }
}

if (! function_exists('bagsToFreeDelivery')) {
    /**
     * Bags still needed to unlock free delivery. 0 once the threshold is met.
     */
    function bagsToFreeDelivery(int $bagCount): int
    {
        return max(0, freeDeliveryThreshold() - $bagCount);
    }
}

if (! function_exists('cartTotals')) {
    /**
     * Money summary for the cart. The view never does arithmetic, so the
     * delivery rule cannot drift between the line items and the summary.
     *
     * @param array<int, int> $quantities product id => qty
     *
     * @return array{subtotal: float, bagCount: int, delivery: float, total: float, free: bool, bagsToFree: int}
     */
    function cartTotals(array $quantities): array
    {
        $subtotal = 0.0;
        $bagCount = 0;

        if ($quantities !== []) {
            $rows = \Config\Database::connect()->table('products')
                ->select('id, price')
                ->where('is_active', 1)
                ->whereIn('id', array_keys($quantities))
                ->get()
                ->getResultArray();

            foreach ($rows as $row) {
                $qty = max(1, (int) $quantities[$row['id']]);
                $subtotal += (float) $row['price'] * $qty;
                $bagCount += $qty;
            }
        }

        $subtotal = round($subtotal, 2);
        $free = $bagCount >= freeDeliveryThreshold();
        $delivery = $free ? 0.0 : round(deliveryFeePerBag() * $bagCount, 2);

        return [
            'subtotal' => $subtotal,
            'bagCount' => $bagCount,
            'delivery' => $delivery,
            'total'    => round($subtotal + $delivery, 2),
            'free'     => $free,
            'bagsToFree' => bagsToFreeDelivery($bagCount),
        ];
    }
}