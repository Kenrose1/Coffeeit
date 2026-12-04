<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Record when an order actually became delivered.
 *
 * Admin analytics report realized sales from the delivery moment, not the
 * mutable updated_at timestamp or the order date. Existing delivered orders
 * are backfilled from updated_at when available, otherwise created_at: that
 * history is approximate, but it gives reporting a stable starting point.
 */
class AddDeliveredAtToOrders extends Migration
{
    public function up()
    {
        $this->forge->addColumn('orders', [
            'delivered_at' => [
                'type' => 'DATETIME',
                'null' => true,
                'after' => 'updated_at',
            ],
        ]);

        $this->db->query(
            "UPDATE orders
                SET delivered_at = COALESCE(updated_at, created_at)
              WHERE status = 'delivered'"
        );

        // Delivered-sales reports filter by status equality first, then a
        // delivered_at range. Placed-order status reports need created_at
        // before status. Both are range-sargable and keep the small order
        // table from doing a full scan as history grows.
        $this->db->query(
            'ALTER TABLE orders
                ADD INDEX orders_status_delivered_at_index (status, delivered_at),
                ADD INDEX orders_created_at_status_index (created_at, status)'
        );
    }

    public function down()
    {
        $this->db->query(
            'ALTER TABLE orders
                DROP INDEX orders_status_delivered_at_index,
                DROP INDEX orders_created_at_status_index'
        );

        $this->forge->dropColumn('orders', 'delivered_at');
    }
}
