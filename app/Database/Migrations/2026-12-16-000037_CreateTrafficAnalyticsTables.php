<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

final class CreateTrafficAnalyticsTables extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('traffic_analytics_sessions')) {
            $this->forge->addField([
                'session_id' => ['type' => 'CHAR', 'constraint' => 32, 'null' => false],
                'visitor_hash' => ['type' => 'CHAR', 'constraint' => 64, 'null' => false],
                'ip' => ['type' => 'VARCHAR', 'constraint' => 45, 'null' => false],
                'source' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => false, 'default' => 'Direct'],
                'device' => ['type' => 'VARCHAR', 'constraint' => 16, 'null' => false, 'default' => 'unknown'],
                'first_seen' => ['type' => 'DATETIME', 'null' => false],
                'last_seen' => ['type' => 'DATETIME', 'null' => false],
                'pageviews' => ['type' => 'INT', 'unsigned' => true, 'null' => false, 'default' => 0],
                'total_duration_seconds' => ['type' => 'INT', 'unsigned' => true, 'null' => false, 'default' => 0],
                'is_engaged' => ['type' => 'TINYINT', 'constraint' => 1, 'unsigned' => true, 'null' => false, 'default' => 0],
            ]);
            $this->forge->addKey('session_id', true);
            $this->forge->addKey('first_seen');
            $this->forge->addKey('last_seen');
            $this->forge->addKey('visitor_hash');
            $this->forge->addKey('ip');
            $this->forge->createTable('traffic_analytics_sessions', true, ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']);
        }

        if (! $this->db->tableExists('traffic_analytics_events')) {
            $this->forge->addField([
                'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
                'event_key' => ['type' => 'CHAR', 'constraint' => 32, 'null' => true],
                'session_id' => ['type' => 'CHAR', 'constraint' => 32, 'null' => false],
                'visitor_hash' => ['type' => 'CHAR', 'constraint' => 64, 'null' => false],
                'event_type' => ['type' => 'VARCHAR', 'constraint' => 24, 'null' => false],
                'path' => ['type' => 'VARCHAR', 'constraint' => 300, 'null' => false, 'default' => '/'],
                'destination' => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => false, 'default' => ''],
                'device' => ['type' => 'VARCHAR', 'constraint' => 16, 'null' => false, 'default' => 'unknown'],
                'ip' => ['type' => 'VARCHAR', 'constraint' => 45, 'null' => false],
                'occurred_at' => ['type' => 'DATETIME', 'null' => false],
                'duration_seconds' => ['type' => 'INT', 'unsigned' => true, 'null' => false, 'default' => 0],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey('event_key');
            $this->forge->addKey(['occurred_at', 'event_type']);
            $this->forge->addKey(['session_id', 'occurred_at']);
            $this->forge->addKey(['visitor_hash', 'occurred_at']);
            $this->forge->addKey(['path', 'occurred_at']);
            $this->forge->createTable('traffic_analytics_events', true, ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']);
        }
    }

    public function down()
    {
        // Analytics records are retained on rollback; older application versions ignore these tables.
    }
}
