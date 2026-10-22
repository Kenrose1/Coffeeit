<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateOrdersTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => [
                'type' => 'INT',
                'unsigned' => true,
                'auto_increment' => true,
            ],
            'reference' => [
                'type' => 'VARCHAR',
                'constraint' => 20,
            ],
            'user_id' => [
                'type' => 'INT',
                'unsigned' => true,
            ],
            'subtotal' => [
                'type' => 'DECIMAL',
                'constraint' => [10, 2],
            ],
            'delivery_fee' => [
                'type' => 'DECIMAL',
                'constraint' => [10, 2],
            ],
            'total' => [
                'type' => 'DECIMAL',
                'constraint' => [10, 2],
            ],
            'payment_method' => [
                'type' => 'VARCHAR',
                'constraint' => 30,
                'default' => 'cod',
            ],
            'status' => [
                'type' => 'VARCHAR',
                'constraint' => 20,
                'default' => 'pending',
            ],
            'delivery_address' => [
                'type' => 'VARCHAR',
                'constraint' => 255,
            ],
            'contact_number' => [
                'type' => 'VARCHAR',
                'constraint' => 30,
            ],
            'delivery_notes' => [
                'type' => 'VARCHAR',
                'constraint' => 255,
                'null' => true,
            ],
            'created_at' => [
                'type' => 'DATETIME',
            ],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('reference');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'CASCADE', 'orders_user_id_foreign');
        $this->forge->createTable('orders');

        $this->forge->addField([
            'id' => [
                'type' => 'INT',
                'unsigned' => true,
                'auto_increment' => true,
            ],
            'order_id' => [
                'type' => 'INT',
                'unsigned' => true,
            ],
            'product_id' => [
                'type' => 'INT',
                'unsigned' => true,
                'null' => true,
            ],
            'name' => [
                'type' => 'VARCHAR',
                'constraint' => 100,
            ],
            'price' => [
                'type' => 'DECIMAL',
                'constraint' => [10, 2],
            ],
            'qty' => [
                'type' => 'INT',
                'unsigned' => true,
            ],
            'created_at' => [
                'type' => 'DATETIME',
            ],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('order_id', 'orders', 'id', 'CASCADE', 'CASCADE', 'order_items_order_id_foreign');
        // Product may later be hard-deleted; keep the order line regardless.
        $this->forge->createTable('order_items');
    }

    public function down()
    {
        $this->forge->dropTable('order_items');
        $this->forge->dropTable('orders');
    }
}
