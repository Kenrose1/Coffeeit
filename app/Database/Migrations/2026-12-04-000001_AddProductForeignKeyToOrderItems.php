<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Make "a product used in an order cannot be deleted" a database rule.
 *
 * Admin::productDelete() already enforces this in application code. The
 * constraint closes the gap for any other path — a stray query, a script or a
 * future endpoint — that could otherwise orphan an order line from the
 * catalog. RESTRICT matches the admin policy: retire instead of delete.
 */
class AddProductForeignKeyToOrderItems extends Migration
{
    private const FK_NAME = 'order_items_product_id_foreign';

    public function up()
    {
        // product_id is nullable, so historical lines for a deleted product
        // remain valid (NULL is exempt from the constraint).
        $this->forge->addForeignKey(
            'product_id',
            'products',
            'id',
            'RESTRICT',
            'RESTRICT',
            self::FK_NAME
        );

        // addForeignKey() only queues the definition; processIndexes() applies
        // it to the existing table.
        $this->forge->processIndexes('order_items');
    }

    public function down()
    {
        $this->forge->dropForeignKey('order_items', self::FK_NAME);
    }
}
