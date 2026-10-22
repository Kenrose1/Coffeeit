<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class RelaxOrderAddressNullable extends Migration
{
    public function up()
    {
        // users.delivery_address is nullable, so the snapshot on an order must
        // be nullable too or the two disagree on the same fact.
        // Raw SQL: the MySQLi forge in CI 4.7.4 has no alterColumn().
        $this->db->query('ALTER TABLE orders MODIFY delivery_address VARCHAR(255) NULL');
    }

    public function down()
    {
        $this->db->query('ALTER TABLE orders MODIFY delivery_address VARCHAR(255) NOT NULL');
    }
}