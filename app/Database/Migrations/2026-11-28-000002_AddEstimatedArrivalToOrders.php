<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddEstimatedArrivalToOrders extends Migration
{
    public function up()
    {
        $this->forge->addColumn('orders', [
            'estimated_arrival_from' => [
                'type' => 'DATE',
                'null' => true,
                'after' => 'delivery_notes',
            ],
            'estimated_arrival_to' => [
                'type' => 'DATE',
                'null' => true,
                'after' => 'estimated_arrival_from',
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('orders', 'estimated_arrival_from');
        $this->forge->dropColumn('orders', 'estimated_arrival_to');
    }
}
