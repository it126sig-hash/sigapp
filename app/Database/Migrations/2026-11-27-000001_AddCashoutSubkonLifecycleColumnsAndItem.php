<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddCashoutSubkonLifecycleColumnsAndItem extends Migration
{
    private const ITEM_PEMBAYARAN_SUBKON = 'Pembayaran Subkon';

    public function up()
    {
        $this->alterCashoutSubkonTable();
        $this->seedListCashoutItem();
    }

    public function down()
    {
        $this->rollbackCashoutSubkonTable();
        $this->rollbackListCashoutItem();
    }

    private function alterCashoutSubkonTable(): void
    {
        if (! $this->db->tableExists('cashout_subkon')) {
            return;
        }

        $columns = [
            'closed_reason' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'closed_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'closed_by' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ],
            'replaced_from_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ],
        ];

        $toAdd = [];
        foreach ($columns as $column => $definition) {
            if (! $this->db->fieldExists($column, 'cashout_subkon')) {
                $toAdd[$column] = $definition;
            }
        }

        if ($toAdd !== []) {
            $this->forge->addColumn('cashout_subkon', $toAdd);
            $this->db->resetDataCache();
        }

        $this->addIndexIfMissing('cashout_subkon', 'idx_cashout_subkon_status', ['status']);
        $this->addIndexIfMissing('cashout_subkon', 'idx_cashout_subkon_replaced_from', ['replaced_from_id']);
    }

    private function seedListCashoutItem(): void
    {
        if (! $this->db->tableExists('list_cashout')) {
            return;
        }

        $existing = $this->db->table('list_cashout')
            ->where("LOWER(TRIM(item)) = 'pembayaran subkon'", null, false)
            ->where('deleted_at', null)
            ->get()
            ->getRowArray();

        if ($existing !== null) {
            return;
        }

        $this->db->table('list_cashout')->insert([
            'item' => self::ITEM_PEMBAYARAN_SUBKON,
            'sort' => 0,
        ]);
    }

    private function rollbackCashoutSubkonTable(): void
    {
        if (! $this->db->tableExists('cashout_subkon')) {
            return;
        }

        $this->dropIndexIfExists('cashout_subkon', 'idx_cashout_subkon_replaced_from');
        $this->dropIndexIfExists('cashout_subkon', 'idx_cashout_subkon_status');

        $columns = [
            'replaced_from_id',
            'closed_by',
            'closed_at',
            'closed_reason',
        ];

        foreach ($columns as $column) {
            if ($this->db->fieldExists($column, 'cashout_subkon')) {
                $this->forge->dropColumn('cashout_subkon', $column);
                $this->db->resetDataCache();
            }
        }
    }

    private function rollbackListCashoutItem(): void
    {
        if (! $this->db->tableExists('list_cashout')) {
            return;
        }

        $rows = $this->db->table('list_cashout')
            ->select('id')
            ->where("LOWER(TRIM(item)) = 'pembayaran subkon'", null, false)
            ->where('deleted_at', null)
            ->get()
            ->getResultArray();

        foreach ($rows as $row) {
            $id = (int) ($row['id'] ?? 0);
            if ($id <= 0 || $this->isListCashoutItemReferenced($id)) {
                continue;
            }

            $this->db->table('list_cashout')->where('id', $id)->delete();
        }
    }

    private function isListCashoutItemReferenced(int $itemId): bool
    {
        if ($this->db->tableExists('cashout') && $this->db->fieldExists('id_item_cashout', 'cashout')) {
            $count = $this->db->table('cashout')
                ->where('id_item_cashout', $itemId)
                ->countAllResults();
            if ($count > 0) {
                return true;
            }
        }

        if ($this->db->tableExists('coa_item_default') && $this->db->fieldExists('id_item_cashout', 'coa_item_default')) {
            $count = $this->db->table('coa_item_default')
                ->where('id_item_cashout', $itemId)
                ->countAllResults();
            if ($count > 0) {
                return true;
            }
        }

        return false;
    }

    private function addIndexIfMissing(string $table, string $index, array $columns): void
    {
        if (! $this->tableHasColumns($table, $columns) || $this->indexExists($table, $index)) {
            return;
        }

        $columnList = implode(', ', array_map(
            fn (string $column): string => $this->db->escapeIdentifiers($column),
            $columns
        ));
        $tableName = $this->db->escapeIdentifiers($this->db->prefixTable($table));
        $indexName = $this->db->escapeIdentifiers($index);

        if ($this->db->DBDriver === 'SQLite3') {
            $this->db->query("CREATE INDEX IF NOT EXISTS {$indexName} ON {$tableName} ({$columnList})");
        } else {
            $this->db->query("ALTER TABLE {$tableName} ADD INDEX {$indexName} ({$columnList})");
        }

        $this->db->resetDataCache();
    }

    private function dropIndexIfExists(string $table, string $index): void
    {
        if (! $this->indexExists($table, $index)) {
            return;
        }

        $tableName = $this->db->escapeIdentifiers($this->db->prefixTable($table));
        $indexName = $this->db->escapeIdentifiers($index);

        if ($this->db->DBDriver === 'SQLite3') {
            $this->db->query("DROP INDEX IF EXISTS {$indexName}");
        } else {
            $this->db->query("ALTER TABLE {$tableName} DROP INDEX {$indexName}");
        }

        $this->db->resetDataCache();
    }

    private function tableHasColumns(string $table, array $columns): bool
    {
        if (! $this->db->tableExists($table)) {
            return false;
        }

        $fields = $this->db->getFieldNames($table);
        foreach ($columns as $column) {
            if (! in_array($column, $fields, true)) {
                return false;
            }
        }

        return true;
    }

    private function indexExists(string $table, string $index): bool
    {
        return isset($this->db->getIndexData($table)[$index]);
    }
}
