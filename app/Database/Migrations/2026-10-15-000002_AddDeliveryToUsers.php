<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddDeliveryToUsers extends Migration
{
    public function up()
    {
        $fields = [
            'delivery_address' => [
                'type' => 'VARCHAR',
                'constraint' => 255,
                'null' => true,
                'after' => 'email',
            ],
            'contact_number' => [
                'type' => 'VARCHAR',
                'constraint' => 30,
                'null' => true,
                'after' => 'delivery_address',
            ],
        ];

        $this->forge->addColumn('users', $fields);
    }

    public function down()
    {
        $this->forge->dropColumn('users', 'delivery_address');
        $this->forge->dropColumn('users', 'contact_number');
    }
}
