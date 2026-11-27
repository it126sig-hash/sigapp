<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateTargetKerjaTables extends Migration
{
    private const URGENSI_SHAPE_CONFIGS = [
        [
            'config_name' => 'Target Kerja Rendah',
            'fill'        => '#10b981',
            'stroke'      => '#10b981',
            'strokeWidth' => 3,
            'dashed'      => '',
            'keterangan'  => 'Outline kanvas Target Kerja urgensi Rendah',
        ],
        [
            'config_name' => 'Target Kerja Normal',
            'fill'        => '#2563eb',
            'stroke'      => '#2563eb',
            'strokeWidth' => 3,
            'dashed'      => '',
            'keterangan'  => 'Outline kanvas Target Kerja urgensi Normal',
        ],
        [
            'config_name' => 'Target Kerja Tinggi',
            'fill'        => '#f97316',
            'stroke'      => '#f97316',
            'strokeWidth' => 3,
            'dashed'      => '',
            'keterangan'  => 'Outline kanvas Target Kerja urgensi Tinggi',
        ],
        [
            'config_name' => 'Target Kerja Urgent',
            'fill'        => '#ea5455',
            'stroke'      => '#ea5455',
            'strokeWidth' => 3,
            'dashed'      => '',
            'keterangan'  => 'Outline kanvas Target Kerja urgensi Urgent',
        ],
    ];

    public function up()
    {
        $this->createTargetKerjaTable();
        $this->createTargetKerjaKavlingTable();
        $this->createTargetKerjaPicTable();
        $this->createTargetKerjaKomentarTable();
        $this->seedUrgensiConfigShape();
    }

    public function down()
    {
        if ($this->db->tableExists('config_shape')) {
            $configNames = array_column(self::URGENSI_SHAPE_CONFIGS, 'config_name');
            $this->db->table('config_shape')
                ->whereIn('config_name', $configNames)
                ->delete();
        }

        $this->forge->dropTable('target_kerja_komentar', true);
        $this->forge->dropTable('target_kerja_pic', true);
        $this->forge->dropTable('target_kerja_kavling', true);
        $this->forge->dropTable('target_kerja', true);
    }

    private function createTargetKerjaTable(): void
    {
        if ($this->db->tableExists('target_kerja')) {
            return;
        }

        $this->forge->addField([
            'id' => [
                'type'           => 'BIGINT',
                'constraint'     => 20,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'id_proyek' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'nama_target' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
            ],
            'deskripsi' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'tanggal_target' => [
                'type' => 'DATE',
            ],
            'urgensi' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'default'    => 'normal',
            ],
            'status' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'default'    => 'aktif',
            ],
            'created_by' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'updated_by' => [
                'type'       => 'INT',
                'constraint' => 11,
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
            'deleted_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addKey('id_proyek', false, false, 'idx_target_kerja_proyek');
        $this->forge->addKey('tanggal_target', false, false, 'idx_target_kerja_tanggal');
        $this->forge->addKey('status', false, false, 'idx_target_kerja_status');
        $this->forge->addKey('created_by', false, false, 'idx_target_kerja_created_by');
        $this->forge->createTable('target_kerja', true);
    }

    private function createTargetKerjaKavlingTable(): void
    {
        if ($this->db->tableExists('target_kerja_kavling')) {
            return;
        }

        $this->forge->addField([
            'id' => [
                'type'           => 'BIGINT',
                'constraint'     => 20,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'id_target_kerja' => [
                'type'       => 'BIGINT',
                'constraint' => 20,
                'unsigned'   => true,
            ],
            'id_kavling' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['id_target_kerja', 'id_kavling'], 'uniq_target_kerja_kavling');
        $this->forge->addKey('id_target_kerja', false, false, 'idx_target_kerja_kavling_target');
        $this->forge->addKey('id_kavling', false, false, 'idx_target_kerja_kavling_kavling');
        $this->forge->createTable('target_kerja_kavling', true);
    }

    private function createTargetKerjaPicTable(): void
    {
        if ($this->db->tableExists('target_kerja_pic')) {
            return;
        }

        $this->forge->addField([
            'id' => [
                'type'           => 'BIGINT',
                'constraint'     => 20,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'id_target_kerja' => [
                'type'       => 'BIGINT',
                'constraint' => 20,
                'unsigned'   => true,
            ],
            'user_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['id_target_kerja', 'user_id'], 'uniq_target_kerja_pic');
        $this->forge->addKey('id_target_kerja', false, false, 'idx_target_kerja_pic_target');
        $this->forge->addKey('user_id', false, false, 'idx_target_kerja_pic_user');
        $this->forge->createTable('target_kerja_pic', true);
    }

    private function createTargetKerjaKomentarTable(): void
    {
        if ($this->db->tableExists('target_kerja_komentar')) {
            return;
        }

        $this->forge->addField([
            'id' => [
                'type'           => 'BIGINT',
                'constraint'     => 20,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'id_target_kerja' => [
                'type'       => 'BIGINT',
                'constraint' => 20,
                'unsigned'   => true,
            ],
            'parent_id' => [
                'type'       => 'BIGINT',
                'constraint' => 20,
                'unsigned'   => true,
                'null'       => true,
            ],
            'user_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'komentar' => [
                'type' => 'TEXT',
            ],
            'tagged_user_ids' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'deleted_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addKey('id_target_kerja', false, false, 'idx_target_kerja_komentar_target');
        $this->forge->addKey('parent_id', false, false, 'idx_target_kerja_komentar_parent');
        $this->forge->addKey('user_id', false, false, 'idx_target_kerja_komentar_user');
        $this->forge->createTable('target_kerja_komentar', true);
    }

    private function seedUrgensiConfigShape(): void
    {
        if (! $this->db->tableExists('config_shape')) {
            return;
        }

        $now = date('Y-m-d H:i:s');
        foreach (self::URGENSI_SHAPE_CONFIGS as $config) {
            $exists = $this->db->table('config_shape')
                ->where('config_name', $config['config_name'])
                ->countAllResults();

            if ($exists === 0) {
                $this->db->table('config_shape')->insert([
                    'config_name' => $config['config_name'],
                    'fill'        => $config['fill'],
                    'stroke'      => $config['stroke'],
                    'strokeWidth' => $config['strokeWidth'],
                    'dashed'      => $config['dashed'],
                    'keterangan'  => $config['keterangan'],
                    'add_by'      => 'system',
                    'date_add'    => $now,
                ]);
            }
        }
    }
}
