<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Fase A — Tabel Modul Calon Konsumen:
 * 1. calon_konsumen
 * 2. calon_konsumen_catatan_log (append-only history catatan)
 * 3. calon_konsumen_requests (request tarik data ke NUP / Isi Data Konsumen)
 */
class CreateCalonKonsumenTables extends Migration
{
    public function up()
    {
        $this->createCalonKonsumenTable();
        $this->createCalonKonsumenCatatanLogTable();
        $this->createCalonKonsumenRequestsTable();
    }

    public function down()
    {
        $this->forge->dropTable('calon_konsumen_requests', true);
        $this->forge->dropTable('calon_konsumen_catatan_log', true);
        $this->forge->dropTable('calon_konsumen', true);
    }

    private function createCalonKonsumenTable(): void
    {
        if ($this->db->tableExists('calon_konsumen')) {
            return;
        }

        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'id_proyek' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'nama_konsumen' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
            ],
            'alamat' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'kontak' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'null'       => true,
            ],
            'id_kavling' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ],
            'id_sales' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ],
            'nama_sales' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
            ],
            'keterangan_sales' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'sumber_sales' => [
                'type'       => 'ENUM',
                'constraint' => ['internal', 'external'],
                'default'    => 'internal',
            ],
            'status' => [
                'type'       => 'ENUM',
                'constraint' => ['follow_up', 'confirm', 'batal'],
                'default'    => 'follow_up',
            ],
            'tarik_status' => [
                'type'       => 'ENUM',
                'constraint' => ['belum', 'diajukan', 'ditarik_nup', 'ditarik_konsumen'],
                'default'    => 'belum',
            ],
            'id_mkdt_terkait' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ],
            'ditarik_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'ditarik_by' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ],
            'created_by' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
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
        $this->forge->addKey('id_proyek', false, false, 'idx_ck_proyek');
        $this->forge->addKey('id_kavling', false, false, 'idx_ck_kavling');
        $this->forge->addKey('id_sales', false, false, 'idx_ck_sales');
        $this->forge->addKey('id_mkdt_terkait', false, false, 'idx_ck_mkdt_terkait');
        $this->forge->addKey(['status', 'tarik_status'], false, false, 'idx_ck_status_tarik');
        $this->forge->addKey(['sumber_sales', 'created_by'], false, false, 'idx_ck_sumber_created_by');
        $this->forge->addKey('deleted_at', false, false, 'idx_ck_deleted_at');
        $this->forge->createTable('calon_konsumen', true);
    }

    private function createCalonKonsumenCatatanLogTable(): void
    {
        if ($this->db->tableExists('calon_konsumen_catatan_log')) {
            return;
        }

        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'id_calon_konsumen' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'id_proyek' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'id_kavling' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ],
            'sumber_sales' => [
                'type'       => 'ENUM',
                'constraint' => ['internal', 'external'],
                'default'    => 'internal',
            ],
            'catatan' => [
                'type' => 'TEXT',
            ],
            'add_by' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'created_at' => [
                'type' => 'DATETIME',
            ],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addKey(['id_calon_konsumen', 'created_at'], false, false, 'idx_ckcl_calon_created');
        $this->forge->addKey('id_proyek', false, false, 'idx_ckcl_proyek');
        $this->forge->addKey('id_kavling', false, false, 'idx_ckcl_kavling');
        $this->forge->addKey('add_by', false, false, 'idx_ckcl_add_by');
        $this->forge->createTable('calon_konsumen_catatan_log', true);
    }

    private function createCalonKonsumenRequestsTable(): void
    {
        if ($this->db->tableExists('calon_konsumen_requests')) {
            return;
        }

        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'id_calon_konsumen' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'id_proyek' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'target_tujuan' => [
                'type'       => 'ENUM',
                'constraint' => ['nup', 'isi_data_konsumen'],
                'default'    => 'isi_data_konsumen',
            ],
            'id_kavling_tujuan' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ],
            'catatan_request' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'status' => [
                'type'       => 'ENUM',
                'constraint' => ['pending', 'approved', 'rejected'],
                'default'    => 'pending',
            ],
            'requested_by' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'responded_by' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ],
            'responded_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'catatan_respon' => [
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
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addKey(['id_calon_konsumen', 'status'], false, false, 'idx_ckr_calon_status');
        $this->forge->addKey(['id_proyek', 'status'], false, false, 'idx_ckr_proyek_status');
        $this->forge->addKey('requested_by', false, false, 'idx_ckr_requested_by');
        $this->forge->createTable('calon_konsumen_requests', true);
    }
}
