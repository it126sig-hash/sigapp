<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class DropSerahTerimaChecklistKomplain extends Migration
{
    private const SITEPLAN_MENU_KEYS = [
        'produksi_komplain',
        'sales_checklist',
        'sales_serah_terima',
        'sales_komplain',
    ];

    private const SIDEBAR_MENU_SLUGS = [
        'checklistgroup',
        'checklist-group',
        'checklistitem',
        'checklist-item',
        'checklistsubitem',
        'checklist-sub-item',
    ];

    private const KAVLING_COLUMNS = [
        'is_checked',
        'is_serah_terima',
        'id_serah_terima',
        'id_komplain',
        'status_komplain',
    ];

    private const DROP_TABLES_ORDER = [
        'checklist_work',
        'checklist_subitem',
        'checklist_item',
        'checklist_group',
        'serah_terima',
        'komplain',
    ];

    public function up()
    {
        $this->cleanupSiteplanMenus();
        $this->cleanupSidebarMenus();
        $this->dropKavlingColumns();
        $this->dropLegacyTables();
    }

    public function down()
    {
        // Penghapusan modul legacy (Serah Terima, Checklist, & Komplain) bersifat permanen.
        // Tabel dan kolom lama sengaja tidak dibuat ulang pada rollback.
    }

    private function cleanupSiteplanMenus(): void
    {
        if (! $this->db->tableExists('siteplan_menu_items')) {
            return;
        }

        $items = $this->db->table('siteplan_menu_items')
            ->select('id')
            ->groupStart()
                ->whereIn('item_key', self::SITEPLAN_MENU_KEYS)
                ->orLike('onclick', 'open_serah_terima')
                ->orLike('onclick', 'open_checklist_sales')
                ->orLike('onclick', 'open_komplain_')
            ->groupEnd()
            ->get()
            ->getResultArray();

        $itemIds = array_values(array_filter(array_map(
            static fn (array $row): int => (int) ($row['id'] ?? 0),
            $items
        )));

        if ($itemIds === []) {
            return;
        }

        if ($this->db->tableExists('siteplan_menu_roles')) {
            $this->db->table('siteplan_menu_roles')
                ->whereIn('id_siteplan_menu_item', $itemIds)
                ->delete();
        }

        $this->db->table('siteplan_menu_items')
            ->whereIn('id', $itemIds)
            ->delete();
    }

    private function cleanupSidebarMenus(): void
    {
        if (! $this->db->tableExists('menus')) {
            return;
        }

        $rows = $this->db->table('menus')
            ->select('id, url, slug, parent_id')
            ->get()
            ->getResultArray();

        $menuIds   = [];
        $parentIds = [];

        foreach ($rows as $row) {
            $url  = $this->normalizeMenuPath($row['url'] ?? null);
            $slug = $this->normalizeMenuPath($row['slug'] ?? null);

            if (in_array($url, self::SIDEBAR_MENU_SLUGS, true) || in_array($slug, self::SIDEBAR_MENU_SLUGS, true)) {
                $menuId = (int) ($row['id'] ?? 0);
                if ($menuId > 0) {
                    $menuIds[] = $menuId;
                    $parentId  = (int) ($row['parent_id'] ?? 0);
                    if ($parentId > 0) {
                        $parentIds[$parentId] = true;
                    }
                }
            }
        }

        if ($menuIds === []) {
            return;
        }

        $this->deleteMenuAccessRows($menuIds);
        $this->db->table('menus')->whereIn('id', $menuIds)->delete();

        // Hapus parent menu (mis. "Checklist" dengan url='#') bila tidak punya child tersisa.
        foreach (array_keys($parentIds) as $parentId) {
            $parent = $this->db->table('menus')
                ->select('id, url')
                ->where('id', $parentId)
                ->get()
                ->getRowArray();

            if ($parent === null || trim((string) ($parent['url'] ?? '')) !== '#') {
                continue;
            }

            $remainingChildren = $this->db->table('menus')
                ->where('parent_id', $parentId)
                ->countAllResults();

            if ($remainingChildren === 0) {
                $this->deleteMenuAccessRows([$parentId]);
                $this->db->table('menus')->where('id', $parentId)->delete();
            }
        }
    }

    private function normalizeMenuPath(?string $value): string
    {
        return strtolower(ltrim(trim((string) $value), '/'));
    }

    /**
     * @param list<int> $menuIds
     */
    private function deleteMenuAccessRows(array $menuIds): void
    {
        if ($menuIds === []) {
            return;
        }

        if ($this->db->tableExists('menu_roles')) {
            $this->db->table('menu_roles')->whereIn('id_menu', $menuIds)->delete();
        }

        if ($this->db->tableExists('menu_user_access')) {
            $this->db->table('menu_user_access')->whereIn('id_menu', $menuIds)->delete();
        }
    }

    private function dropKavlingColumns(): void
    {
        if (! $this->db->tableExists('kavling')) {
            return;
        }

        $placeholders = implode(', ', array_fill(0, count(self::KAVLING_COLUMNS), '?'));
        $fkRows       = $this->db->query(
            "SELECT DISTINCT CONSTRAINT_NAME
             FROM information_schema.KEY_COLUMN_USAGE
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = 'kavling'
               AND REFERENCED_TABLE_NAME IS NOT NULL
               AND COLUMN_NAME IN ({$placeholders})",
            self::KAVLING_COLUMNS
        )->getResultArray();

        foreach ($fkRows as $fkRow) {
            $constraint = (string) ($fkRow['CONSTRAINT_NAME'] ?? '');
            if ($constraint !== '') {
                $safeConstraint = str_replace('`', '', $constraint);
                $this->db->query("ALTER TABLE `kavling` DROP FOREIGN KEY `{$safeConstraint}`");
            }
        }

        foreach (self::KAVLING_COLUMNS as $column) {
            if ($this->db->fieldExists($column, 'kavling')) {
                $this->forge->dropColumn('kavling', $column);
            }
        }
    }

    private function dropLegacyTables(): void
    {
        foreach (self::DROP_TABLES_ORDER as $table) {
            if ($this->db->tableExists($table)) {
                $this->forge->dropTable($table, true);
            }
        }
    }
}
