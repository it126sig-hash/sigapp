<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateKavlingCatatanLog extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('kavling_catatan_log')) {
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
                'id_kavling' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                ],
                'id_mkdt' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                ],
                'departemen' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 30,
                ],
                'konteks' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 50,
                    'null'       => true,
                ],
                'catatan' => [
                    'type' => 'TEXT',
                ],
                'batch_uuid' => [
                    'type'       => 'CHAR',
                    'constraint' => 36,
                    'null'       => true,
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
            $this->forge->addKey('id_proyek', false, false, 'idx_kcl_proyek');
            $this->forge->addKey('id_kavling', false, false, 'idx_kcl_kavling');
            $this->forge->addKey('id_mkdt', false, false, 'idx_kcl_mkdt');
            $this->forge->addKey('add_by', false, false, 'idx_kcl_add_by');
            $this->forge->addKey(['id_kavling', 'departemen', 'created_at'], false, false, 'idx_kcl_kavling_dept_created');
            $this->forge->createTable('kavling_catatan_log', true);
        }

        $this->backfillProduksiKeterangan();
    }

    public function down()
    {
        $this->forge->dropTable('kavling_catatan_log', true);
    }

    private function backfillProduksiKeterangan(): void
    {
        if (
            ! $this->db->tableExists('kavling_catatan_log')
            || ! $this->db->tableExists('produksi')
            || ! $this->db->tableExists('kavling')
        ) {
            return;
        }

        if ($this->db->table('kavling_catatan_log')->countAllResults() > 0) {
            return;
        }

        $rows = $this->db->table('produksi p')
            ->select('p.keterangan, p.add_by, p.edit_by, p.created_at, p.updated_at, k.id_kavling, k.id_mkdt, c.id_proyek')
            ->join('kavling k', 'k.id_produksi = p.id_produksi', 'inner')
            ->join('jalan j', 'j.id_jalan = k.id_jalan', 'left')
            ->join('cluster c', 'c.id_cluster = j.id_cluster', 'left')
            ->where('p.keterangan IS NOT NULL', null, false)
            ->where("TRIM(p.keterangan) !=", '')
            ->orderBy('p.id_produksi', 'ASC')
            ->get()
            ->getResultArray();

        if ($rows === []) {
            return;
        }

        $now     = date('Y-m-d H:i:s');
        $payload = [];

        foreach ($rows as $row) {
            $catatan   = trim((string) ($row['keterangan'] ?? ''));
            $idKavling = (int) ($row['id_kavling'] ?? 0);
            if ($catatan === '' || $idKavling <= 0) {
                continue;
            }

            $rawAddBy = $row['edit_by'] ?? $row['add_by'] ?? null;
            $addBy    = (is_numeric($rawAddBy) && (int) $rawAddBy > 0) ? (int) $rawAddBy : 1;

            $rawCreatedAt = trim((string) ($row['updated_at'] ?? ''));
            if ($rawCreatedAt === '' || $rawCreatedAt === '0000-00-00 00:00:00') {
                $rawCreatedAt = trim((string) ($row['created_at'] ?? ''));
            }
            if ($rawCreatedAt === '' || $rawCreatedAt === '0000-00-00 00:00:00') {
                $rawCreatedAt = $now;
            }

            $idMkdt = isset($row['id_mkdt']) && is_numeric($row['id_mkdt']) && (int) $row['id_mkdt'] > 0
                ? (int) $row['id_mkdt']
                : null;

            $payload[] = [
                'id_proyek'  => (int) ($row['id_proyek'] ?? 0),
                'id_kavling' => $idKavling,
                'id_mkdt'    => $idMkdt,
                'departemen' => 'produksi',
                'konteks'    => 'progress',
                'catatan'    => $catatan,
                'batch_uuid' => null,
                'add_by'     => $addBy,
                'created_at' => $rawCreatedAt,
            ];
        }

        if ($payload !== []) {
            $this->db->table('kavling_catatan_log')->insertBatch($payload);
        }
    }
}
