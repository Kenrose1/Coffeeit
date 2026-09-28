<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateProductsTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => [
                'type' => 'INT',
                'unsigned' => true,
                'auto_increment' => true,
            ],
            'name' => [
                'type' => 'VARCHAR',
                'constraint' => 100,
            ],
            'slug' => [
                'type' => 'VARCHAR',
                'constraint' => 100,
            ],
            'description' => [
                'type' => 'VARCHAR',
                'constraint' => 255,
            ],
            'price' => [
                'type' => 'DECIMAL',
                'constraint' => [10, 2],
            ],
            'image' => [
                'type' => 'VARCHAR',
                'constraint' => 255,
            ],
            'roast' => [
                'type' => 'VARCHAR',
                'constraint' => 20,
            ],
            'badge' => [
                'type' => 'VARCHAR',
                'constraint' => 50,
                'null' => true,
            ],
            'origin' => [
                'type' => 'VARCHAR',
                'constraint' => 100,
                'null' => true,
            ],
            'brew' => [
                'type' => 'VARCHAR',
                'constraint' => 50,
                'null' => true,
            ],
            'stock' => [
                'type' => 'INT',
                'unsigned' => true,
                'default' => 0,
            ],
            'created_at' => [
                'type' => 'DATETIME',
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('slug');
        $this->forge->createTable('products');
    }

    public function down()
    {
        $this->forge->dropTable('products');
    }
}
