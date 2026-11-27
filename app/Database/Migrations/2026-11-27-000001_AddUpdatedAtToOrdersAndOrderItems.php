<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddUpdatedAtToOrdersAndOrderItems extends Migration
{
    public function up()
    {
        $this->forge->addColumn('orders', [
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
                'after' => 'created_at',
            ],
        ]);

        $this->forge->addColumn('order_items', [
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
                'after' => 'created_at',
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('orders', 'updated_at');
        $this->forge->dropColumn('order_items', 'updated_at');
    }
}
