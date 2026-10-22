<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddStructuredDeliveryAddress extends Migration
{

    private array $fields = [
        'delivery_house' => [
            'type' => 'VARCHAR',
            'constraint' => 30,
            'null' => true,
        ],
        'delivery_street' => [
            'type' => 'VARCHAR',
            'constraint' => 150,
            'null' => true,
        ],
        'delivery_barangay' => [
            'type' => 'VARCHAR',
            'constraint' => 100,
            'null' => true,
        ],
        'delivery_city' => [
            'type' => 'VARCHAR',
            'constraint' => 100,
            'null' => true,
        ],
        'delivery_landmark' => [
            'type' => 'VARCHAR',
            'constraint' => 150,
            'null' => true,
        ],
    ];

    public function up()
    {
        $this->forge->addColumn('users', $this->fields);
        $this->forge->addColumn('orders', $this->fields);

        // Barangay is the grouping the admin actually routes by.
        $this->db->query('ALTER TABLE orders ADD INDEX orders_delivery_barangay_index (delivery_barangay)');
    }

    public function down()
    {
        $this->db->query('ALTER TABLE orders DROP INDEX orders_delivery_barangay_index');

        foreach (array_keys($this->fields) as $field) {
            $this->forge->dropColumn('orders', $field);
            $this->forge->dropColumn('users', $field);
        }
    }
}
