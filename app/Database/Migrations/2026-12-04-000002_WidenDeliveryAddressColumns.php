<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Widen the composed address snapshot.
 *
 * users.delivery_address and orders.delivery_address hold the parts joined by
 * formatDeliveryAddress(). The parts alone allow 30 + 150 + 100 + 100 = 380
 * characters before separators, so a 255-character column could not hold a
 * maximal valid address. The components were already validated individually;
 * the composed string is what overflowed.
 */
class WidenDeliveryAddressColumns extends Migration
{
    public function up()
    {
        foreach (['users', 'orders'] as $table) {
            $this->forge->modifyColumn($table, [
                'delivery_address' => [
                    'type' => 'VARCHAR',
                    'constraint' => 512,
                    'null' => true,
                ],
            ]);
        }
    }

    public function down()
    {
        foreach (['users', 'orders'] as $table) {
            $this->forge->modifyColumn($table, [
                'delivery_address' => [
                    'type' => 'VARCHAR',
                    'constraint' => 255,
                    'null' => true,
                ],
            ]);
        }
    }
}
