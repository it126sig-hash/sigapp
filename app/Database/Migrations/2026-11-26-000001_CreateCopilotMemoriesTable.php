<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateCopilotMemoriesTable extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('copilot_memories')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'BIGINT',
                    'constraint'     => 20,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'scope' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 20,
                    'null'       => false,
                ],
                'category' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 30,
                    'null'       => false,
                ],
                'owner_user_id' => [
                    'type'       => 'INT',
                    'constraint' => 10,
                    'unsigned'   => true,
                    'null'       => true,
                ],
                'target_group_id' => [
                    'type'       => 'INT',
                    'constraint' => 10,
                    'unsigned'   => true,
                    'null'       => true,
                ],
                'id_proyek' => [
                    'type'       => 'INT',
                    'constraint' => 10,
                    'unsigned'   => true,
                    'null'       => true,
                ],
                'required_tool' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 64,
                    'null'       => true,
                ],
                'title' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 100,
                    'null'       => false,
                ],
                'content' => [
                    'type' => 'TEXT',
                    'null' => false,
                ],
                'importance' => [
                    'type'       => 'TINYINT',
                    'constraint' => 3,
                    'unsigned'   => true,
                    'default'    => 3,
                    'null'       => false,
                ],
                'source' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 20,
                    'default'    => 'manual',
                    'null'       => false,
                ],
                'is_active' => [
                    'type'       => 'TINYINT',
                    'constraint' => 1,
                    'default'    => 1,
                    'null'       => false,
                ],
                'last_recalled_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
                'created_by' => [
                    'type'       => 'INT',
                    'constraint' => 10,
                    'unsigned'   => true,
                    'null'       => true,
                ],
                'updated_by' => [
                    'type'       => 'INT',
                    'constraint' => 10,
                    'unsigned'   => true,
                    'null'       => true,
                ],
                'created_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
                'updated_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
            ]);

            $this->forge->addKey('id', true);
            $this->forge->addKey(['scope', 'is_active', 'importance']);
            $this->forge->addKey(['owner_user_id', 'is_active']);
            $this->forge->addKey(['target_group_id', 'is_active']);
            $this->forge->addKey(['id_proyek', 'is_active']);
            $this->forge->createTable('copilot_memories', true);
        }
    }

    public function down()
    {
        $this->forge->dropTable('copilot_memories', true);
    }
}
