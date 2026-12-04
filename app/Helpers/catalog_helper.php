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

        // The cast matters: a product with no badge has a null value here, and
        // a null array offset is deprecated as of PHP 8.1 and logged on every
        // render of a badgeless product.
        return $map[(string) $badge][$context] ?? '';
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

if (! function_exists('orderStatusOptions')) {
    /**
     * Canonical order lifecycle, in the order an order moves through it.
     * This is also the whitelist the admin status handler validates against,
     * so adding a state here is the only change needed to accept it.
     *
     * @return list<string>
     */
    function orderStatusOptions(): array
    {
        return ['pending', 'confirmed', 'delivered', 'cancelled'];
    }
}

if (! function_exists('orderStatusLabel')) {
    /**
     * Display label for a stored order status. Returns '' for anything
     * unrecognised so callers can skip rendering rather than print an
     * internal value to a customer.
     */
    function orderStatusLabel(?string $status): string
    {
        return match ($status) {
            'pending'   => 'Pending',
            'confirmed' => 'Confirmed',
            'delivered' => 'Delivered',
            'cancelled' => 'Cancelled',
            default     => '',
        };
    }
}

if (! function_exists('statusPillClass')) {
    /**
     * CSS classes for an order status pill, or '' when the status is unknown.
     * The storefront and the admin table share one definition so a status can
     * never render with two different colours.
     */
    function statusPillClass(?string $status): string
    {
        return in_array($status, orderStatusOptions(), true)
            ? 'status-pill status-' . $status
            : '';
    }
}

if (! function_exists('normalizeContactNumber')) {
    /**
     * Reduce a typed phone number to digits, converting the +63 country form
     * to the local 0 prefix so every stored number reads the same way.
     */
    function normalizeContactNumber(?string $value): string
    {
        $digits = preg_replace('/[^0-9+]/', '', (string) $value);

        if (str_starts_with($digits, '+63')) {
            $digits = '0' . substr($digits, 3);
        } elseif (str_starts_with($digits, '63') && strlen($digits) === 12) {
            $digits = '0' . substr($digits, 2);
        }

        return (string) $digits;
    }
}

if (! function_exists('isValidContactNumber')) {
    /**
     * Accept a local mobile or landline-style number: ten or eleven digits
     * starting with 0. Deliberately not stricter — a real stored number here
     * is 0991312323 (ten digits), and rejecting the numbers already on file
     * would be worse than accepting a slightly loose format.
     *
     * This lives here because both the profile save and checkout validate the
     * same field, and the rule must not drift between them.
     */
    function isValidContactNumber(?string $value): bool
    {
        return (bool) preg_match('/^0\d{9,10}$/', normalizeContactNumber($value));
    }
}

if (! function_exists('avatarFileExists')) {
    /**
     * True when a stored avatar filename still resolves to a file on disk.
     *
     * The filename alone (in the session or the users row) is not enough: a
     * restore, a manual cleanup or a lost upload can leave a dangling name,
     * and a broken <img> is worse than the initial fallback. Mirrors the
     * pattern Home::avatarFile() accepts so a traversal attempt never tests
     * as present.
     */
    function avatarFileExists(?string $filename): bool
    {
        if ($filename === null || $filename === ''
            || preg_match('/^avatar_[0-9]+_[a-f0-9]{32}\.(jpg|jpeg|png|webp)$/', $filename) !== 1
        ) {
            return false;
        }

        return is_file(WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . 'avatars'
            . DIRECTORY_SEPARATOR . $filename);
    }
}

if (! function_exists('deliveryFieldLimits')) {
    /**
     * Maximum length of each structured address column.
     *
     * One source of truth for checkout, the profile form and the admin
     * editor, so no path can hand MySQL a value it would silently truncate
     * (or reject with a raw SQL error under strict mode).
     *
     * @return array<string, int>
     */
    function deliveryFieldLimits(): array
    {
        return [
            'delivery_house'    => 30,
            'delivery_street'   => 150,
            'delivery_barangay' => 100,
            'delivery_city'     => 100,
            'delivery_landmark' => 150,
        ];
    }
}

if (! function_exists('deliveryFlatAddressLimit')) {
    /**
     * Width of the composed `delivery_address` column.
     *
     * The parts above join into at most 386 characters (30 + 150 + 100 + 100
     * plus three ", " separators), so this must stay comfortably above that
     * sum. Guarded by DeliveryLimitsTest.
     */
    function deliveryFlatAddressLimit(): int
    {
        return 512;
    }
}

if (! function_exists('formatDeliveryAddress')) {
    /**
     * Compose a human-readable address from the structured columns, falling
     * back to the flat column for rows saved before the split.
     *
     * @param array<string, mixed> $row
     */
    function formatDeliveryAddress(array $row): string
    {
        $parts = array_values(array_filter([
            trim((string) ($row['delivery_house'] ?? '')),
            trim((string) ($row['delivery_street'] ?? '')),
            trim((string) ($row['delivery_barangay'] ?? '')),
            trim((string) ($row['delivery_city'] ?? '')),
        ], static fn (string $part): bool => $part !== ''));

        if ($parts === []) {
            return trim((string) ($row['delivery_address'] ?? ''));
        }

        return implode(', ', $parts);
    }
}

if (! function_exists('hasStructuredAddress')) {
    /**
     * True when any structured address column holds a value. Used to decide
     * whether the form shows the grid or first offers to split the flat text.
     *
     * @param array<string, mixed>|object|null $row
     */
    function hasStructuredAddress(array|object|null $row): bool
    {
        if ($row === null) {
            return false;
        }

        $row = (array) $row;

        foreach (['delivery_house', 'delivery_street', 'delivery_barangay', 'delivery_city'] as $field) {
            if (trim((string) ($row[$field] ?? '')) !== '') {
                return true;
            }
        }

        return false;
    }
}

if (! function_exists('estimatedArrivalRange')) {
    /**
     * Flat, Cebu-wide arrival promise for an order placed at $from.
     *
     * The roastery roasts to order and hands batches to a courier, so the
     * window counts delivery days forward from the order and skips Sundays —
     * the one day nothing moves. Earliest is two delivery days out,
     * latest four.
     *
     * Dates resolve in Asia/Manila regardless of the server timezone,
     * because that is the calendar the customer and the courier live in.
     *
     * @return array{0: DateTimeImmutable, 1: DateTimeImmutable} [earliest, latest]
     */
    function estimatedArrivalRange(?DateTimeImmutable $from = null): array
    {
        $tz = new DateTimeZone('Asia/Manila');

        $start = $from !== null
            ? $from->setTimezone($tz)
            : new DateTimeImmutable('now', $tz);

        $addDeliveryDays = static function (DateTimeImmutable $base, int $days): DateTimeImmutable {
            $date  = $base;
            $added = 0;
            while ($added < $days) {
                $date = $date->modify('+1 day');
                // format('N') === 7 is Sunday.
                if ((int) $date->format('N') !== 7) {
                    $added++;
                }
            }

            return $date;
        };

        return [$addDeliveryDays($start, 2), $addDeliveryDays($start, 4)];
    }
}

if (! function_exists('estimatedArrivalLabel')) {
    /**
     * Short customer-facing range: "Nov 27–30", "Nov 30 – Dec 1",
     * "Dec 30 – Jan 2". Handles the same-month, cross-month and
     * cross-year cases without repeating the year unless needed.
     */
    function estimatedArrivalLabel(DateTimeImmutable $earliest, DateTimeImmutable $latest): string
    {
        if ($earliest->format('Y-m-d') === $latest->format('Y-m-d')) {
            return $earliest->format('M j');
        }

        if ($earliest->format('Y-m') === $latest->format('Y-m')) {
            return $earliest->format('M j') . '–' . $latest->format('j');
        }

        // Cross-year spans get the years spelled out so the promise cannot
        // be read as last year's window.
        if ($earliest->format('Y') !== $latest->format('Y')) {
            return $earliest->format('M j, Y') . ' – ' . $latest->format('M j, Y');
        }

        return $earliest->format('M j') . ' – ' . $latest->format('M j');
    }
}

if (! function_exists('arrivalRangeFromRow')) {
    /**
     * Label for the range snapshotted onto an order row, or '' when absent —
     * orders placed before the promise columns existed render nothing
     * rather than a guess.
     *
     * @param array<string, mixed> $row
     */
    function arrivalRangeFromRow(array $row): string
    {
        $from = (string) ($row['estimated_arrival_from'] ?? '');
        $to   = (string) ($row['estimated_arrival_to'] ?? '');

        if ($from === '' || $to === '') {
            return '';
        }

        return estimatedArrivalLabel(
            new DateTimeImmutable($from),
            new DateTimeImmutable($to),
        );
    }
}