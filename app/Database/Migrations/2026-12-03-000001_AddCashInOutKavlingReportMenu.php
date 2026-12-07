<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddCashInOutKavlingReportMenu extends Migration
{
    private const PARENT_SLUG = 'laporan';
    private const CHILD_NAME  = 'Summary Cash In & Out Kavling';
    private const CHILD_URL   = 'laporan/cash-in-out-kavling';
    private const CHILD_SLUG  = 'laporan-cash-in-out-kavling';
    private const GROUPS      = [1, 3, 9];

    public function up()
    {
        if (! $this->db->tableExists('menus')) {
            return;
        }

        $parentId = $this->ensureParentMenu();
        $childId  = $this->ensureChildMenu($parentId);

        $this->ensureRoleAccess($parentId);
        $this->ensureRoleAccess($childId);
    }

    public function down()
    {
        if (! $this->db->tableExists('menus')) {
            return;
        }

        $child = $this->db->table('menus')
            ->select('id')
            ->groupStart()
                ->where('url', self::CHILD_URL)
                ->orWhere('slug', self::CHILD_SLUG)
            ->groupEnd()
            ->get()
            ->getRow();

        if (! $child) {
            return;
        }

        $this->deleteAccessRows((int) $child->id);
        $this->db->table('menus')->where('id', (int) $child->id)->delete();
    }

    private function ensureParentMenu(): int
    {
        $parent = $this->db->table('menus')
            ->select('id')
            ->groupStart()
                ->where('slug', self::PARENT_SLUG)
                ->orGroupStart()
                    ->where('name', 'Laporan')
                    ->where('parent_id', 0)
                ->groupEnd()
            ->groupEnd()
            ->get()
            ->getRow();

        if ($parent) {
            return (int) $parent->id;
        }

        $maxOrder = $this->db->table('menus')
            ->selectMax('sort_order')
            ->where('parent_id', 0)
            ->get()
            ->getRow();

        $now = date('Y-m-d H:i:s');
        $this->db->table('menus')->insert([
            'name'       => 'Laporan',
            'url'        => '#',
            'icon'       => 'bar-chart-2',
            'slug'       => self::PARENT_SLUG,
            'parent_id'  => 0,
            'is_active'  => 1,
            'sort_order' => ((int) ($maxOrder->sort_order ?? 0)) + 1,
            'date_add'   => $now,
            'date_edit'  => $now,
        ]);

        return (int) $this->db->insertID();
    }

    private function ensureChildMenu(int $parentId): int
    {
        $child = $this->db->table('menus')
            ->select('id')
            ->groupStart()
                ->where('url', self::CHILD_URL)
                ->orWhere('slug', self::CHILD_SLUG)
            ->groupEnd()
            ->get()
            ->getRow();

        if ($child) {
            return (int) $child->id;
        }

        $maxOrder = $this->db->table('menus')
            ->selectMax('sort_order')
            ->where('parent_id', $parentId)
            ->get()
            ->getRow();

        $now = date('Y-m-d H:i:s');
        $this->db->table('menus')->insert([
            'name'       => self::CHILD_NAME,
            'url'        => self::CHILD_URL,
            'icon'       => 'circle',
            'slug'       => self::CHILD_SLUG,
            'parent_id'  => $parentId,
            'is_active'  => 1,
            'sort_order' => ((int) ($maxOrder->sort_order ?? 0)) + 1,
            'date_add'   => $now,
            'date_edit'  => $now,
        ]);

        return (int) $this->db->insertID();
    }

    private function ensureRoleAccess(int $menuId): void
    {
        if ($menuId <= 0 || ! $this->db->tableExists('menu_roles')) {
            return;
        }

        $now = date('Y-m-d H:i:s');
        foreach (self::GROUPS as $groupId) {
            $exists = $this->db->table('menu_roles')
                ->where('id_groups', $groupId)
                ->where('id_menu', $menuId)
                ->countAllResults() > 0;

            if (! $exists) {
                $this->db->table('menu_roles')->insert([
                    'id_groups'  => $groupId,
                    'id_menu'    => $menuId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    private function deleteAccessRows(int $menuId): void
    {
        if ($this->db->tableExists('menu_roles')) {
            $this->db->table('menu_roles')->where('id_menu', $menuId)->delete();
        }

        if ($this->db->tableExists('menu_user_access')) {
            $this->db->table('menu_user_access')->where('id_menu', $menuId)->delete();
        }
    }
}
