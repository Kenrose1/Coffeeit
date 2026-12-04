<?php

declare(strict_types=1);

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;
use DateTimeImmutable;

/**
 * Creates and reads persistent in-app notifications.
 *
 * All writes go through this one service so every alert has the same shape.
 * The service reuses the caller's shared database connection, so calls made
 * inside a checkout or status-change transaction commit or roll back with
 * that transaction.
 */
class NotificationService
{
    public const SCOPE_STOREFRONT = 'storefront';
    public const SCOPE_ADMIN = 'admin';

    /** Broadcasts (Popular Picks) stop appearing after this many days. */
    private const BROADCAST_DAYS = 30;

    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
        helper('catalog');
    }

    /**
     * Store a personal notification for one account.
     */
    public function notifyUser(int $userId, string $type, string $title, string $body, string $url): void
    {
        if ($userId <= 0) {
            return;
        }

        $this->insertNotification($userId, $type, $title, $body, $url);
    }

    /**
     * Store the same personal notification for every administrator.
     */
    public function notifyAdmins(string $type, string $title, string $body, string $url): void
    {
        $admins = $this->db->table('users')
            ->select('id')
            ->where('is_admin', 1)
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        foreach ($admins as $admin) {
            $this->insertNotification((int) $admin['id'], $type, $title, $body, $url);
        }
    }

    /**
     * Store a broadcast every signed-in customer can see, such as a roast
     * joining Popular Picks.
     */
    public function broadcast(string $type, string $title, string $body, string $url): void
    {
        $this->insertNotification(null, $type, $title, $body, $url);
    }

    /**
     * Store a personal notification for every customer who previously bought
     * a product. Cancelled orders are excluded: those bags went back to the
     * shelf rather than to the customer.
     */
    public function notifyPreviousBuyers(int $productId, string $type, string $title, string $body, string $url): void
    {
        if ($productId <= 0) {
            return;
        }

        $buyers = $this->db->table('orders o')
            ->distinct()
            ->select('o.user_id')
            ->join('order_items i', 'i.order_id = o.id')
            ->where('i.product_id', $productId)
            ->where('o.status !=', 'cancelled')
            ->get()
            ->getResultArray();

        foreach ($buyers as $buyer) {
            $this->insertNotification((int) $buyer['user_id'], $type, $title, $body, $url);
        }
    }

    /**
     * Customer-facing order progress. "Arrived" follows the admin's delivered
     * action, never the estimated arrival date.
     */
    public function notifyOrderStatus(int $userId, string $reference, string $status): void
    {
        $copy = match ($status) {
            'confirmed' => [
                'order_confirmed',
                'Order approved',
                'Order ' . $reference . ' is confirmed and being prepared.',
            ],
            'delivered' => [
                'order_delivered',
                'Order arrived',
                'Order ' . $reference . ' was delivered. Thank you for ordering.',
            ],
            'cancelled' => [
                'order_cancelled',
                'Order cancelled',
                'Order ' . $reference . ' was cancelled. The bags went back to the catalog.',
            ],
            default => null,
        };

        if ($copy === null) {
            return;
        }

        $this->notifyUser($userId, $copy[0], $copy[1], $copy[2], '/order/' . rawurlencode($reference));
    }

    /**
     * Admin-facing checkout alert, one row per administrator.
     */
    public function notifyAdminOrder(string $reference, string $customerName, float $total): void
    {
        $name = $customerName === '' ? 'A customer' : $customerName;

        $this->notifyAdmins(
            'admin_order',
            'New order ' . $reference,
            $name . ' placed a ' . formatPrice($total) . ' cash order.',
            '/admin/orders/' . rawurlencode($reference)
        );
    }

    /**
     * A product joined Popular Picks by gaining its first badge. Retiring or
     * editing an already-badged product does not fire this again.
     */
    public function notifyPopularPick(array $product): void
    {
        $badge = (string) ($product['badge'] ?? '');
        if ($badge === '' || (int) ($product['is_active'] ?? 0) !== 1) {
            return;
        }

        $this->broadcast(
            'popular_pick',
            'Popular Picks updated',
            ($product['name'] ?? 'A roast') . ' is now a ' . $badge . '.',
            $this->productUrl($product)
        );
    }

    /**
     * A previously purchased roast is purchasable again: active, in stock,
     * and no longer retired.
     */
    public function notifyBackInStock(array $product): void
    {
        if ((int) ($product['is_active'] ?? 0) !== 1 || (int) ($product['stock'] ?? 0) <= 0) {
            return;
        }

        $this->notifyPreviousBuyers(
            (int) ($product['id'] ?? 0),
            'back_in_stock',
            'Back in stock',
            ($product['name'] ?? 'A roast') . ' is available again.',
            $this->productUrl($product)
        );
    }

    /**
     * A price decrease on a roast the customer already bought.
     */
    public function notifyPriceDrop(array $product, string $oldPrice): void
    {
        if ((int) ($product['is_active'] ?? 0) !== 1) {
            return;
        }

        $new = (float) ($product['price'] ?? 0);
        $old = (float) $oldPrice;
        if ($new <= 0 || $old <= 0 || $new >= $old) {
            return;
        }

        $this->notifyPreviousBuyers(
            (int) ($product['id'] ?? 0),
            'price_drop',
            'Price drop',
            ($product['name'] ?? 'A roast') . ' is now ' . formatPrice($new)
                . ', down from ' . formatPrice($old) . '.',
            $this->productUrl($product)
        );
    }

    /**
     * Unread count, the latest eight notifications, and a signature that
     * changes whenever the visible bell content changes.
     *
     * @return array{scope: string, unread: int, signature: string, notifications: list<array<string, mixed>>}
     */
    public function summary(int $userId, string $scope): array
    {
        $this->assertScope($scope);

        $counts = $this->scopeBuilder($userId, $scope, 'COUNT(n.id) AS total, SUM(r.read_at IS NULL) AS unread')
            ->get()
            ->getRowArray();

        $rows = $this->scopeBuilder($userId, $scope)
            ->orderBy('n.created_at', 'DESC')
            ->orderBy('n.id', 'DESC')
            ->limit(8)
            ->get()
            ->getResultArray();

        $unread = (int) ($counts['unread'] ?? 0);

        return [
            'scope'         => $scope,
            'unread'        => $unread,
            'signature'     => $this->signature($unread, $rows),
            'notifications' => $rows,
        ];
    }

    /**
     * Fetch one visible notification, or null when it belongs to someone
     * else, is outside the requested scope, or is an expired broadcast.
     *
     * @return array<string, mixed>|null
     */
    public function findForScope(int $userId, int $notificationId, string $scope): ?array
    {
        $this->assertScope($scope);

        return $this->scopeBuilder($userId, $scope)
            ->where('n.id', $notificationId)
            ->get()
            ->getRowArray();
    }

    /**
     * Record one read receipt. INSERT IGNORE makes a double submit harmless.
     */
    public function markRead(int $userId, int $notificationId, string $scope): bool
    {
        $notification = $this->findForScope($userId, $notificationId, $scope);
        if ($notification === null) {
            return false;
        }

        $this->db->query(
            'INSERT IGNORE INTO notification_reads (notification_id, user_id, read_at) VALUES (?, ?, ?)',
            [$notificationId, $userId, date('Y-m-d H:i:s')]
        );

        return true;
    }

    /**
     * Mark every visible unread notification read, and return how many were
     * changed.
     */
    public function markAllRead(int $userId, string $scope): int
    {
        $this->assertScope($scope);

        $ids = $this->scopeBuilder($userId, $scope, 'n.id')
            ->where('r.read_at IS NULL', null, false)
            ->get()
            ->getResultArray();

        foreach ($ids as $row) {
            $this->db->query(
                'INSERT IGNORE INTO notification_reads (notification_id, user_id, read_at) VALUES (?, ?, ?)',
                [(int) $row['id'], $userId, date('Y-m-d H:i:s')]
            );
        }

        return count($ids);
    }

    /**
     * Build the visibility rule shared by counts, lists and read actions.
     */
    private function scopeBuilder(int $userId, string $scope, string $select = 'n.*, r.read_at')
    {
        $builder = $this->db->table('notifications n')
            ->select($select)
            ->join('notification_reads r', 'r.notification_id = n.id AND r.user_id = ' . (int) $userId, 'left');

        // Personal rows stay visible forever; broadcasts expire so an old
        // Popular Pick does not follow every new customer.
        $builder->groupStart()
            ->where('n.user_id', $userId)
            ->orGroupStart()
            ->where('n.user_id IS NULL', null, false)
            ->where('n.created_at >=', $this->broadcastCutoff())
            ->groupEnd()
            ->groupEnd();

        if ($scope === self::SCOPE_ADMIN) {
            $builder->where('n.type', 'admin_order');
        } else {
            $builder->where('n.type !=', 'admin_order');
        }

        return $builder;
    }

    private function broadcastCutoff(): string
    {
        return (new DateTimeImmutable('-' . self::BROADCAST_DAYS . ' days'))->format('Y-m-d H:i:s');
    }

    /**
     * Compact representation of the visible bell state. The browser compares
     * this between polls and only rewrites the dropdown when it differs, so
     * an open menu is never rebuilt underneath the user without a change.
     *
     * @param list<array<string, mixed>> $rows
     */
    private function signature(int $unread, array $rows): string
    {
        $parts = [(string) $unread];

        foreach ($rows as $row) {
            $parts[] = $row['id'] . ':' . (empty($row['read_at']) ? 'u' : 'r');
        }

        return implode('|', $parts);
    }

    private function productUrl(array $product): string
    {
        return '/products?q=' . rawurlencode((string) ($product['name'] ?? ''));
    }

    private function insertNotification(?int $userId, string $type, string $title, string $body, string $url): void
    {
        $this->db->table('notifications')->insert([
            'user_id' => $userId,
            'type' => $type,
            'title' => $title,
            'body' => $body,
            'url' => $url,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    private function assertScope(string $scope): void
    {
        if (! in_array($scope, [self::SCOPE_STOREFRONT, self::SCOPE_ADMIN], true)) {
            throw new \InvalidArgumentException('Unknown notification scope: ' . $scope);
        }
    }
}
