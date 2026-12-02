<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateProduksiJalanSegmenTable extends Migration
{
    private const HISTORY_INDEX_NAME = 'idx_produksi_jalan_history_segmen';

    public function up()
    {
        $this->createSegmenTable();
        $this->alterHistoryTable();
    }

    public function down()
    {
        $this->rollbackHistoryTable();
        $this->forge->dropTable('produksi_jalan_segmen', true);
    }

    private function createSegmenTable(): void
    {
        if ($this->db->tableExists('produksi_jalan_segmen')) {
            return;
        }

        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'id_others' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => false,
            ],
            'nama_segmen' => [
                'type'       => 'VARCHAR',
                'constraint' => 120,
                'null'       => false,
            ],
            'titik_awal' => [
                'type'       => 'TINYINT',
                'constraint' => 3,
                'unsigned'   => true,
                'null'       => false,
            ],
            'titik_akhir' => [
                'type'       => 'TINYINT',
                'constraint' => 3,
                'unsigned'   => true,
                'null'       => false,
            ],
            'progres' => [
                'type'       => 'TINYINT',
                'constraint' => 3,
                'unsigned'   => true,
                'default'    => 0,
            ],
            'jenis_pekerjaan' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'default'    => 'Basecourse',
            ],
            'produksi_luas' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
            ],
            'keterangan' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'add_by' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'edit_by' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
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
        $this->forge->addKey('id_others', false, false, 'idx_produksi_jalan_segmen_others');
        $this->forge->addKey('deleted_at', false, false, 'idx_produksi_jalan_segmen_deleted');
        $this->forge->createTable('produksi_jalan_segmen', true);
    }

    private function alterHistoryTable(): void
    {
        if (! $this->db->tableExists('produksi_jalan_progress_history')) {
            return;
        }

        $columnsToAdd = [];

        if (! $this->db->fieldExists('id_segmen', 'produksi_jalan_progress_history')) {
            $columnsToAdd['id_segmen'] = [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
                'after'      => 'id_others',
            ];
        }

        if (! $this->db->fieldExists('titik_awal', 'produksi_jalan_progress_history')) {
            $columnsToAdd['titik_awal'] = [
                'type'       => 'TINYINT',
                'constraint' => 3,
                'unsigned'   => true,
                'null'       => true,
                'after'      => 'id_segmen',
            ];
        }

        if (! $this->db->fieldExists('titik_akhir', 'produksi_jalan_progress_history')) {
            $columnsToAdd['titik_akhir'] = [
                'type'       => 'TINYINT',
                'constraint' => 3,
                'unsigned'   => true,
                'null'       => true,
                'after'      => 'titik_awal',
            ];
        }

        if (! $this->db->fieldExists('jenis_pekerjaan', 'produksi_jalan_progress_history')) {
            $columnsToAdd['jenis_pekerjaan'] = [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'null'       => true,
                'after'      => 'titik_akhir',
            ];
        }

        if ($columnsToAdd !== []) {
            $this->forge->addColumn('produksi_jalan_progress_history', $columnsToAdd);
            $this->db->resetDataCache();
        }

        if ($this->db->fieldExists('id_segmen', 'produksi_jalan_progress_history') && ! $this->hasHistorySegmenIndex()) {
            $this->db->query(
                'CREATE INDEX `' . self::HISTORY_INDEX_NAME . '` ON `produksi_jalan_progress_history` (`id_segmen`)'
            );
        }
    }

    private function rollbackHistoryTable(): void
    {
        if (! $this->db->tableExists('produksi_jalan_progress_history')) {
            return;
        }

        if ($this->hasHistorySegmenIndex()) {
            $this->db->query(
                'DROP INDEX `' . self::HISTORY_INDEX_NAME . '` ON `produksi_jalan_progress_history`'
            );
        }

        $columnsToDrop = [];
        foreach (['jenis_pekerjaan', 'titik_akhir', 'titik_awal', 'id_segmen'] as $column) {
            if ($this->db->fieldExists($column, 'produksi_jalan_progress_history')) {
                $columnsToDrop[] = $column;
            }
        }

        if ($columnsToDrop !== []) {
            $this->forge->dropColumn('produksi_jalan_progress_history', $columnsToDrop);
        }
    }

    private function hasHistorySegmenIndex(): bool
    {
        $row = $this->db->query(
            "SHOW INDEX FROM `produksi_jalan_progress_history` WHERE Key_name = '" . self::HISTORY_INDEX_NAME . "'"
        )->getRow();

        return $row !== null;
    }
}
