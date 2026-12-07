<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Tambah 4 submenu Cashout & COA di bawah parent menu Keuangan:
 * 1. Cashout (keuangan/cashout)
 * 2. Pembayaran Departemen (keuangan/sumber-pembayaran)
 * 3. Master COA (keuangan/coa)
 * 4. Laporan Cashout (keuangan/laporan-cashout)
 *
 * Role akses diberikan ke grup 1 (Admin) dan 3 (Keuangan).
 */
class AddCashoutCoaMenus extends Migration
{
    private const ALLOWED_GROUPS = [1, 3];

    private const MENUS = [
        [
            'name' => 'Cashout',
            'url'  => 'keuangan/cashout',
            'icon' => 'circle',
            'slug' => 'keuangan-cashout',
        ],
        [
            'name' => 'Pembayaran Departemen',
            'url'  => 'keuangan/sumber-pembayaran',
            'icon' => 'circle',
            'slug' => 'keuangan-sumber-pembayaran',
        ],
        [
            'name' => 'Master COA',
            'url'  => 'keuangan/coa',
            'icon' => 'circle',
            'slug' => 'keuangan-coa',
        ],
        [
            'name' => 'Laporan Cashout',
            'url'  => 'keuangan/laporan-cashout',
            'icon' => 'circle',
            'slug' => 'keuangan-laporan-cashout',
        ],
    ];

    public function up()
    {
        if (! $this->db->tableExists('menus')) {
            return;
        }

        $parentId = $this->resolveKeuanganParentId();
        $maxOrderRow = $this->db->table('menus')
            ->selectMax('sort_order')
            ->where('parent_id', $parentId)
            ->get()
            ->getRow();
        $nextOrder = (int) ($maxOrderRow->sort_order ?? 0);
        $now = date('Y-m-d H:i:s');

        foreach (self::MENUS as $item) {
            $existing = $this->db->table('menus')
                ->select('id')
                ->where('url', $item['url'])
                ->get()
                ->getRow();

            if ($existing) {
                $menuId = (int) $existing->id;
            } else {
                $nextOrder++;
                $this->db->table('menus')->insert([
                    'name'       => $item['name'],
                    'url'        => $item['url'],
                    'icon'       => $item['icon'],
                    'slug'       => $item['slug'],
                    'parent_id'  => $parentId,
                    'is_active'  => 1,
                    'sort_order' => $nextOrder,
                    'date_add'   => $now,
                    'date_edit'  => $now,
                ]);
                $menuId = (int) $this->db->insertID();
            }

            $this->ensureMenuRoles($menuId, $now);
        }
    }

    public function down()
    {
        if (! $this->db->tableExists('menus')) {
            return;
        }

        $urls = array_column(self::MENUS, 'url');
        $rows = $this->db->table('menus')
            ->select('id')
            ->whereIn('url', $urls)
            ->get()
            ->getResult();

        if ($rows === []) {
            return;
        }

        $menuIds = array_map(static fn ($row): int => (int) $row->id, $rows);

        if ($this->db->tableExists('menu_roles')) {
            $this->db->table('menu_roles')->whereIn('id_menu', $menuIds)->delete();
        }
        if ($this->db->tableExists('menu_user_access')) {
            $this->db->table('menu_user_access')->whereIn('id_menu', $menuIds)->delete();
        }

        $this->db->table('menus')->whereIn('id', $menuIds)->delete();
    }

    private function resolveKeuanganParentId(): int
    {
        $parent = $this->db->table('menus')
            ->select('id')
            ->where('name', 'Keuangan')
            ->where('parent_id', 0)
            ->where('url', '#')
            ->get()
            ->getRow();

        if ($parent) {
            return (int) $parent->id;
        }

        // Fallback via existing keuangan/cashout submenu parent
        $sibling = $this->db->table('menus')
            ->select('parent_id')
            ->whereIn('url', ['cashout/kavling', 'cashout/subkon', 'keuangan/hasil-akad/list'])
            ->where('parent_id >', 0)
            ->get()
            ->getRow();

        if ($sibling) {
            return (int) $sibling->parent_id;
        }

        return 0;
    }

    private function ensureMenuRoles(int $menuId, string $now): void
    {
        if ($menuId <= 0 || ! $this->db->tableExists('menu_roles')) {
            return;
        }

        foreach (self::ALLOWED_GROUPS as $groupId) {
            $exists = $this->db->table('menu_roles')
                ->where('id_groups', $groupId)
                ->where('id_menu', $menuId)
                ->countAllResults();

            if ($exists > 0) {
                continue;
            }

            $this->db->table('menu_roles')->insert([
                'id_groups'  => $groupId,
                'id_menu'    => $menuId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }
}
