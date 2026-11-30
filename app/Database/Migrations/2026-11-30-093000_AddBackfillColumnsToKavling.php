<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddBackfillColumnsToKavling extends Migration
{
    private const MENU_ITEM_KEY = 'mkdt_backfill_selesai';
    private const BACKFILL_INDEX = 'idx_kavling_backfill';

    public function up()
    {
        $this->addKavlingColumns();
        $this->addBackfillIndex();
        $this->seedSiteplanMenu();
    }

    public function down()
    {
        $this->rollbackSiteplanMenu();
        $this->dropBackfillIndex();
        $this->dropKavlingColumns();
    }

    private function addKavlingColumns(): void
    {
        if (! $this->db->tableExists('kavling')) {
            return;
        }

        $columns = [
            'is_selesai_backfill' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'null'       => false,
                'default'    => 0,
            ],
            'backfill_jenis_akad' => [
                'type'       => 'ENUM',
                'constraint' => ['subsidi', 'komersil'],
                'null'       => true,
                'default'    => null,
            ],
            'backfill_tahun' => [
                'type'       => 'SMALLINT',
                'constraint' => 4,
                'unsigned'   => true,
                'null'       => true,
                'default'    => null,
            ],
            'backfill_catatan' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
                'default'    => null,
            ],
            'backfill_by' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
                'default'    => null,
            ],
            'backfill_at' => [
                'type'    => 'DATETIME',
                'null'    => true,
                'default' => null,
            ],
        ];

        $toAdd = [];
        foreach ($columns as $field => $definition) {
            if (! $this->db->fieldExists($field, 'kavling')) {
                $toAdd[$field] = $definition;
            }
        }

        if ($toAdd !== []) {
            $this->forge->addColumn('kavling', $toAdd);
        }
    }

    private function dropKavlingColumns(): void
    {
        if (! $this->db->tableExists('kavling')) {
            return;
        }

        $columns = [
            'backfill_at',
            'backfill_by',
            'backfill_catatan',
            'backfill_tahun',
            'backfill_jenis_akad',
            'is_selesai_backfill',
        ];

        foreach ($columns as $field) {
            if ($this->db->fieldExists($field, 'kavling')) {
                $this->forge->dropColumn('kavling', $field);
            }
        }
    }

    private function addBackfillIndex(): void
    {
        if (! $this->db->tableExists('kavling')) {
            return;
        }

        $fields = $this->db->getFieldNames('kavling');
        if (
            ! in_array('is_selesai_backfill', $fields, true)
            || ! in_array('backfill_jenis_akad', $fields, true)
            || $this->indexExists('kavling', self::BACKFILL_INDEX)
        ) {
            return;
        }

        $this->db->query(
            'ALTER TABLE `kavling` ADD INDEX `' . self::BACKFILL_INDEX . '` (`is_selesai_backfill`, `backfill_jenis_akad`)'
        );
    }

    private function dropBackfillIndex(): void
    {
        if (! $this->db->tableExists('kavling') || ! $this->indexExists('kavling', self::BACKFILL_INDEX)) {
            return;
        }

        $this->db->query('ALTER TABLE `kavling` DROP INDEX `' . self::BACKFILL_INDEX . '`');
    }

    private function indexExists(string $table, string $index): bool
    {
        $rows = $this->db->query("SHOW INDEX FROM `{$table}` WHERE Key_name = ?", [$index])->getResult();

        return count($rows) > 0;
    }

    private function seedSiteplanMenu(): void
    {
        if (! $this->db->tableExists('siteplan_menu_items') || ! $this->db->tableExists('siteplan_menu_roles')) {
            return;
        }

        $now = date('Y-m-d H:i:s');
        $row = [
            'id_group'    => 4,
            'item_key'    => self::MENU_ITEM_KEY,
            'label'       => 'Tandai Selesai (Backfill)',
            'group_label' => 'Data Konsumen',
            'onclick'     => 'open_backfill_selesai()',
            'icon'        => 'fas fa-check-double',
            'btn_class'   => 'btn-success',
            'sort_order'  => 55,
            'is_active'   => 1,
            'extra_id'    => 'mkdt-backfill-selesai-btn',
            'extra_class' => '',
            'updated_at'  => $now,
        ];

        $existing = $this->db->table('siteplan_menu_items')
            ->select('id')
            ->where('item_key', self::MENU_ITEM_KEY)
            ->get()
            ->getRow();

        if ($existing) {
            $itemId = (int) $existing->id;
            $this->db->table('siteplan_menu_items')
                ->where('id', $itemId)
                ->update($row);
        } else {
            $row['created_at'] = $now;
            $this->db->table('siteplan_menu_items')->insert($row);
            $itemId = (int) $this->db->insertID();
        }

        foreach ([1, 4] as $groupId) {
            $roleExists = $this->db->table('siteplan_menu_roles')
                ->where('id_group', $groupId)
                ->where('id_siteplan_menu_item', $itemId)
                ->countAllResults();

            if ($roleExists === 0) {
                $this->db->table('siteplan_menu_roles')->insert([
                    'id_group'              => $groupId,
                    'id_siteplan_menu_item' => $itemId,
                    'created_at'            => $now,
                    'updated_at'            => $now,
                ]);
            }
        }
    }

    private function rollbackSiteplanMenu(): void
    {
        if (! $this->db->tableExists('siteplan_menu_items') || ! $this->db->tableExists('siteplan_menu_roles')) {
            return;
        }

        $item = $this->db->table('siteplan_menu_items')
            ->select('id')
            ->where('item_key', self::MENU_ITEM_KEY)
            ->get()
            ->getRow();

        if (! $item) {
            return;
        }

        $itemId = (int) $item->id;

        $this->db->table('siteplan_menu_roles')
            ->where('id_siteplan_menu_item', $itemId)
            ->delete();

        $this->db->table('siteplan_menu_items')
            ->where('id', $itemId)
            ->delete();
    }
}
