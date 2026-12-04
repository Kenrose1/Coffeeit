<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Persistent in-app notifications.
 *
 * notifications.user_id is NULL for broadcasts (a roast joining Popular
 * Picks), and set for personal alerts (order progress, admin new-order
 * alerts). notification_reads stores one read receipt per user per
 * notification, so a broadcast stays unread for everyone until each
 * customer opens it, without duplicating the broadcast row per account.
 */
class CreateNotificationsTables extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => [
                'type' => 'INT',
                'unsigned' => true,
                'auto_increment' => true,
            ],
            'user_id' => [
                'type' => 'INT',
                'unsigned' => true,
                'null' => true,
            ],
            'type' => [
                'type' => 'VARCHAR',
                'constraint' => 40,
            ],
            'title' => [
                'type' => 'VARCHAR',
                'constraint' => 120,
            ],
            'body' => [
                'type' => 'VARCHAR',
                'constraint' => 255,
            ],
            'url' => [
                'type' => 'VARCHAR',
                'constraint' => 255,
            ],
            'created_at' => [
                'type' => 'DATETIME',
            ],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addKey(['user_id', 'created_at']);
        $this->forge->addKey(['type', 'created_at']);
        $this->forge->addForeignKey(
            'user_id',
            'users',
            'id',
            'CASCADE',
            'CASCADE',
            'notifications_user_id_foreign'
        );
        $this->forge->createTable('notifications', true);

        $this->forge->addField([
            'notification_id' => [
                'type' => 'INT',
                'unsigned' => true,
            ],
            'user_id' => [
                'type' => 'INT',
                'unsigned' => true,
            ],
            'read_at' => [
                'type' => 'DATETIME',
            ],
        ]);
        $this->forge->addPrimaryKey(['notification_id', 'user_id']);
        $this->forge->addForeignKey(
            'notification_id',
            'notifications',
            'id',
            'CASCADE',
            'CASCADE',
            'notification_reads_notification_id_foreign'
        );
        $this->forge->addForeignKey(
            'user_id',
            'users',
            'id',
            'CASCADE',
            'CASCADE',
            'notification_reads_user_id_foreign'
        );
        $this->forge->createTable('notification_reads', true);
    }

    public function down()
    {
        // Children first: notification_reads references notifications.
        $this->forge->dropTable('notification_reads', true);
        $this->forge->dropTable('notifications', true);
    }
}
