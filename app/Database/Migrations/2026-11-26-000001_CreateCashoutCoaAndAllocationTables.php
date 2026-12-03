<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateCashoutCoaAndAllocationTables extends Migration
{
    public function up()
    {
        $this->createCoaTable();
        $this->createCoaItemDefaultTable();
        $this->createCashoutAlokasiTable();
        $this->createCashoutSourceTable();
        $this->alterCashoutTable();
        $this->alterFinanceLedgerTable();
    }

    public function down()
    {
        if ($this->db->tableExists('finance_ledger')) {
            if ($this->indexExists('finance_ledger', 'idx_finance_ledger_proyek_dir_tgl')) {
                $this->db->query('ALTER TABLE `finance_ledger` DROP INDEX `idx_finance_ledger_proyek_dir_tgl`');
            }
            if ($this->db->fieldExists('id_proyek', 'finance_ledger')) {
                $this->forge->dropColumn('finance_ledger', 'id_proyek');
            }
        }

        if ($this->db->tableExists('cashout')) {
            $cashoutIndexes = [
                'uniq_cashout_no_voucher',
                'idx_cashout_coa',
                'idx_cashout_status',
                'idx_cashout_proyek_tgl',
            ];
            foreach ($cashoutIndexes as $indexName) {
                if ($this->indexExists('cashout', $indexName)) {
                    $this->db->query("ALTER TABLE `cashout` DROP INDEX `{$indexName}`");
                }
            }

            $cashoutColumns = [
                'void_by',
                'void_at',
                'void_reason',
                'status',
                'lampiran_name',
                'lampiran_path',
                'penerima',
                'id_coa_kas',
                'coa_nama_akun',
                'coa_no_akun',
                'id_coa',
                'total',
                'id_proyek',
                'no_voucher',
            ];
            foreach ($cashoutColumns as $column) {
                if ($this->db->fieldExists($column, 'cashout')) {
                    $this->forge->dropColumn('cashout', $column);
                }
            }
        }

        if ($this->db->tableExists('cashout_source')) {
            $this->forge->dropTable('cashout_source', true);
        }
        if ($this->db->tableExists('cashout_alokasi')) {
            $this->forge->dropTable('cashout_alokasi', true);
        }
        if ($this->db->tableExists('coa_item_default')) {
            $this->forge->dropTable('coa_item_default', true);
        }
        if ($this->db->tableExists('coa')) {
            $this->forge->dropTable('coa', true);
        }
    }

    private function createCoaTable(): void
    {
        if ($this->db->tableExists('coa')) {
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
            'no_akun' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
            ],
            'nama_akun' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
            ],
            'tipe_akun' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
            ],
            'parent_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ],
            'level' => [
                'type'       => 'TINYINT',
                'constraint' => 4,
                'default'    => 0,
            ],
            'is_header' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 0,
            ],
            'is_active' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 1,
            ],
            'sort_order' => [
                'type'       => 'INT',
                'constraint' => 11,
                'default'    => 0,
            ],
            'add_by' => [
                'type'       => 'INT',
                'constraint' => 11,
                'null'       => true,
            ],
            'edit_by' => [
                'type'       => 'INT',
                'constraint' => 11,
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
        $this->forge->addUniqueKey(['id_proyek', 'no_akun'], 'uniq_coa_proyek_no_akun');
        $this->forge->addKey('id_proyek', false, false, 'idx_coa_proyek');
        $this->forge->addKey('parent_id', false, false, 'idx_coa_parent');
        $this->forge->addKey('is_active', false, false, 'idx_coa_active');
        $this->forge->createTable('coa', true);
    }

    private function createCoaItemDefaultTable(): void
    {
        if ($this->db->tableExists('coa_item_default')) {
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
            'id_item_cashout' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'id_coa' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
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
        $this->forge->addUniqueKey(['id_proyek', 'id_item_cashout'], 'uniq_coa_item_default_proyek_item');
        $this->forge->addKey('id_coa', false, false, 'idx_coa_item_default_coa');
        $this->forge->createTable('coa_item_default', true);
    }

    private function createCashoutAlokasiTable(): void
    {
        if ($this->db->tableExists('cashout_alokasi')) {
            return;
        }

        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'id_cashout' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'target_type' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'default'    => 'kavling',
            ],
            'id_kavling' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ],
            'nominal' => [
                'type'       => 'DECIMAL',
                'constraint' => '15,2',
                'default'    => 0,
            ],
            'allocation_type' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'default'    => 'direct',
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
        $this->forge->addKey('id_cashout', false, false, 'idx_cashout_alokasi_cashout');
        $this->forge->addKey('id_kavling', false, false, 'idx_cashout_alokasi_kavling');
        $this->forge->addKey(['target_type', 'id_kavling'], false, false, 'idx_cashout_alokasi_target_kavling');
        $this->forge->createTable('cashout_alokasi', true);
    }

    private function createCashoutSourceTable(): void
    {
        if ($this->db->tableExists('cashout_source')) {
            return;
        }

        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'id_cashout' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'source_type' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
            ],
            'source_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'nominal_covered' => [
                'type'       => 'DECIMAL',
                'constraint' => '15,2',
                'default'    => 0,
            ],
            'nominal_snapshot' => [
                'type'       => 'DECIMAL',
                'constraint' => '15,2',
                'default'    => 0,
            ],
            'id_spp' => [
                'type'       => 'BIGINT',
                'constraint' => 20,
                'unsigned'   => true,
                'null'       => true,
            ],
            'add_by' => [
                'type'       => 'INT',
                'constraint' => 11,
                'null'       => true,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addKey('id_cashout', false, false, 'idx_cashout_source_cashout');
        $this->forge->addKey(['source_type', 'source_id'], false, false, 'idx_cashout_source_ref');
        $this->forge->addKey('id_spp', false, false, 'idx_cashout_source_spp');
        $this->forge->createTable('cashout_source', true);
    }

    private function alterCashoutTable(): void
    {
        if (! $this->db->tableExists('cashout')) {
            return;
        }

        $columns = [
            'no_voucher' => [
                'type'       => 'VARCHAR',
                'constraint' => 40,
                'null'       => true,
            ],
            'id_proyek' => [
                'type'       => 'INT',
                'constraint' => 11,
                'null'       => true,
            ],
            'total' => [
                'type'       => 'DECIMAL',
                'constraint' => '15,2',
                'default'    => 0,
            ],
            'id_coa' => [
                'type'       => 'INT',
                'constraint' => 11,
                'null'       => true,
            ],
            'coa_no_akun' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'null'       => true,
            ],
            'coa_nama_akun' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'id_coa_kas' => [
                'type'       => 'INT',
                'constraint' => 11,
                'null'       => true,
            ],
            'penerima' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
                'null'       => true,
            ],
            'lampiran_path' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'lampiran_name' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'status' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'default'    => 'paid',
            ],
            'void_reason' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'void_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'void_by' => [
                'type'       => 'INT',
                'constraint' => 11,
                'null'       => true,
            ],
        ];

        $toAdd = [];
        foreach ($columns as $name => $definition) {
            if (! $this->db->fieldExists($name, 'cashout')) {
                $toAdd[$name] = $definition;
            }
        }

        if ($toAdd !== []) {
            $this->forge->addColumn('cashout', $toAdd);
        }

        if (! $this->indexExists('cashout', 'idx_cashout_proyek_tgl')) {
            $this->db->query('ALTER TABLE `cashout` ADD INDEX `idx_cashout_proyek_tgl` (`id_proyek`, `tanggal_bayar`)');
        }
        if (! $this->indexExists('cashout', 'idx_cashout_status')) {
            $this->db->query('ALTER TABLE `cashout` ADD INDEX `idx_cashout_status` (`status`)');
        }
        if (! $this->indexExists('cashout', 'idx_cashout_coa')) {
            $this->db->query('ALTER TABLE `cashout` ADD INDEX `idx_cashout_coa` (`id_coa`)');
        }
        if (! $this->indexExists('cashout', 'uniq_cashout_no_voucher')) {
            $this->db->query('ALTER TABLE `cashout` ADD UNIQUE INDEX `uniq_cashout_no_voucher` (`no_voucher`)');
        }
    }

    private function alterFinanceLedgerTable(): void
    {
        if (! $this->db->tableExists('finance_ledger')) {
            return;
        }

        if (! $this->db->fieldExists('id_proyek', 'finance_ledger')) {
            $this->forge->addColumn('finance_ledger', [
                'id_proyek' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'null'       => true,
                    'after'      => 'id_kavling',
                ],
            ]);
        }

        if (! $this->indexExists('finance_ledger', 'idx_finance_ledger_proyek_dir_tgl')) {
            $this->db->query('ALTER TABLE `finance_ledger` ADD INDEX `idx_finance_ledger_proyek_dir_tgl` (`id_proyek`, `direction`, `tanggal_transaksi`)');
        }
    }

    private function indexExists(string $table, string $indexName): bool
    {
        $result = $this->db->query(
            "SHOW INDEX FROM `{$table}` WHERE Key_name = ?",
            [$indexName]
        )->getResultArray();

        return $result !== [];
    }
}
