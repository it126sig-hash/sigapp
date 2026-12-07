<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use RuntimeException;

/**
 * Fase A — Pemecahan Role Sales & Menu Calon Konsumen:
 * 1. Memperbarui label group id = 8 menjadi "Sales & Promotion" ("Sales Internal & Promotion").
 * 2. Menambahkan group baru "Sales External" (id = 12 jika kosong, atau auto-increment jika terpakai).
 * 3. Menambahkan menu top-level "Calon Konsumen" (url: calon-konsumen, slug: calon-konsumen, icon: user-plus)
 *    dengan akses menu_roles untuk Admin (1), MKDT (4), Sales & Promotion (8), dan Sales External.
 * 4. Memberikan akses menu_roles kepada Sales External untuk Home (/), Siteplan (siteplan),
 *    Calon Konsumen (calon-konsumen), dan Permohonan & Approval (permohonan).
 * 5. Menyediakan tombol siteplan khusus Sales External (Lihat Detail & Hapus Seleksi)
 *    agar tidak fallback ke grup Others (0) yang memiliki aksi Isi/ubah Data.
 */
class CreateSalesExternalGroupAndCalonKonsumenMenu extends Migration
{
    private const MENU_NAME = 'Calon Konsumen';
    private const MENU_URL  = 'calon-konsumen';
    private const MENU_SLUG = 'calon-konsumen';
    private const MENU_ICON = 'user-plus';

    private const PREFERRED_GROUP_ID   = 12;
    private const SALES_EXT_NAME       = 'Sales External';
    private const SALES_EXT_DESC       = 'Sales External (Calon Konsumen)';
    private const SALES_INT_NAME       = 'Sales & Promotion';
    private const SALES_INT_DESC       = 'Sales Internal & Promotion';
    private const LEGACY_SALES_INT_NAME = 'Sales';
    private const LEGACY_SALES_INT_DESC = 'Sales & Promotion';

    private const SITEPLAN_KEYS = [
        'sales_external_lihat_detail',
        'sales_external_hapus_seleksi',
    ];

    public function up()
    {
        $now = date('Y-m-d H:i:s');

        $this->db->transStart();

        try {
            $this->updateSalesInternalGroup();
            $salesExternalGroupId = $this->ensureSalesExternalGroup();
            $calonKonsumenMenuId  = $this->ensureCalonKonsumenMenu($now);

            $this->ensureMenuRoles($calonKonsumenMenuId, [1, 4, 8, $salesExternalGroupId], $now);
            $this->seedSalesExternalBaseMenus($salesExternalGroupId, $now);
            $this->seedSiteplanSalesExternalMenu($salesExternalGroupId, $now);

            $this->db->transComplete();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }

        if ($this->db->transStatus() === false) {
            throw new RuntimeException('Gagal menjalankan migrasi CreateSalesExternalGroupAndCalonKonsumenMenu::up().');
        }
    }

    public function down()
    {
        $this->db->transStart();

        try {
            $salesExternalGroupId = $this->findSalesExternalGroupId();

            $this->rollbackSiteplanSalesExternalMenu();
            $this->rollbackCalonKonsumenMenu();

            if ($salesExternalGroupId > 0) {
                if ($this->db->tableExists('menu_roles')) {
                    $this->db->table('menu_roles')->where('id_groups', $salesExternalGroupId)->delete();
                }
                if ($this->db->tableExists('auth_groups_users')) {
                    $this->db->table('auth_groups_users')->where('group_id', $salesExternalGroupId)->delete();
                }
                if ($this->db->tableExists('auth_groups')) {
                    $this->db->table('auth_groups')->where('id', $salesExternalGroupId)->delete();
                }
            }

            if ($this->db->tableExists('auth_groups')) {
                $this->db->table('auth_groups')
                    ->where('id', 8)
                    ->update([
                        'name'        => self::LEGACY_SALES_INT_NAME,
                        'description' => self::LEGACY_SALES_INT_DESC,
                    ]);
            }

            $this->db->transComplete();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }

        if ($this->db->transStatus() === false) {
            throw new RuntimeException('Gagal menjalankan migrasi CreateSalesExternalGroupAndCalonKonsumenMenu::down().');
        }
    }

    private function updateSalesInternalGroup(): void
    {
        if (! $this->db->tableExists('auth_groups')) {
            return;
        }

        $exists = $this->db->table('auth_groups')->where('id', 8)->countAllResults() > 0;
        if ($exists) {
            $this->db->table('auth_groups')
                ->where('id', 8)
                ->update([
                    'name'        => self::SALES_INT_NAME,
                    'description' => self::SALES_INT_DESC,
                ]);
        }
    }

    private function ensureSalesExternalGroup(): int
    {
        if (! $this->db->tableExists('auth_groups')) {
            return self::PREFERRED_GROUP_ID;
        }

        $existingByName = $this->db->table('auth_groups')
            ->select('id')
            ->where('name', self::SALES_EXT_NAME)
            ->get()
            ->getRow();

        if ($existingByName) {
            $groupId = (int) $existingByName->id;
            $this->db->table('auth_groups')
                ->where('id', $groupId)
                ->update(['description' => self::SALES_EXT_DESC]);

            return $groupId;
        }

        $preferredTaken = $this->db->table('auth_groups')
            ->where('id', self::PREFERRED_GROUP_ID)
            ->countAllResults() > 0;

        if (! $preferredTaken) {
            $this->db->table('auth_groups')->insert([
                'id'          => self::PREFERRED_GROUP_ID,
                'name'        => self::SALES_EXT_NAME,
                'description' => self::SALES_EXT_DESC,
            ]);

            return self::PREFERRED_GROUP_ID;
        }

        $this->db->table('auth_groups')->insert([
            'name'        => self::SALES_EXT_NAME,
            'description' => self::SALES_EXT_DESC,
        ]);

        return (int) $this->db->insertID();
    }

    private function findSalesExternalGroupId(): int
    {
        if (! $this->db->tableExists('auth_groups')) {
            return 0;
        }

        $row = $this->db->table('auth_groups')
            ->select('id')
            ->where('name', self::SALES_EXT_NAME)
            ->get()
            ->getRow();

        return $row ? (int) $row->id : 0;
    }

    private function ensureCalonKonsumenMenu(string $now): int
    {
        if (! $this->db->tableExists('menus')) {
            return 0;
        }

        $existing = $this->db->table('menus')
            ->select('id')
            ->groupStart()
                ->where('url', self::MENU_URL)
                ->orWhere('slug', self::MENU_SLUG)
            ->groupEnd()
            ->get()
            ->getRow();

        if ($existing) {
            $menuId = (int) $existing->id;
            $this->db->table('menus')
                ->where('id', $menuId)
                ->update([
                    'name'      => self::MENU_NAME,
                    'url'       => self::MENU_URL,
                    'slug'      => self::MENU_SLUG,
                    'icon'      => self::MENU_ICON,
                    'parent_id' => 0,
                    'is_active' => 1,
                    'date_edit' => $now,
                ]);

            return $menuId;
        }

        $this->db->table('menus')->insert([
            'name'       => self::MENU_NAME,
            'url'        => self::MENU_URL,
            'icon'       => self::MENU_ICON,
            'slug'       => self::MENU_SLUG,
            'parent_id'  => 0,
            'is_active'  => 1,
            'sort_order' => 25,
            'date_add'   => $now,
            'date_edit'  => $now,
        ]);

        return (int) $this->db->insertID();
    }

    private function seedSalesExternalBaseMenus(int $salesExternalGroupId, string $now): void
    {
        if ($salesExternalGroupId <= 0 || ! $this->db->tableExists('menus')) {
            return;
        }

        $urls = ['/', 'siteplan', self::MENU_URL, 'permohonan'];
        $rows = $this->db->table('menus')
            ->select('id, parent_id')
            ->whereIn('url', $urls)
            ->get()
            ->getResult();

        foreach ($rows as $row) {
            $menuId   = (int) $row->id;
            $parentId = (int) ($row->parent_id ?? 0);

            $this->ensureMenuRoles($menuId, [$salesExternalGroupId], $now);
            if ($parentId > 0) {
                $this->ensureMenuRoles($parentId, [$salesExternalGroupId], $now);
            }
        }
    }

    /**
     * @param int[] $groupIds
     */
    private function ensureMenuRoles(int $menuId, array $groupIds, string $now): void
    {
        if ($menuId <= 0 || ! $this->db->tableExists('menu_roles')) {
            return;
        }

        foreach (array_unique(array_map('intval', $groupIds)) as $groupId) {
            if ($groupId <= 0) {
                continue;
            }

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

    private function seedSiteplanSalesExternalMenu(int $salesExternalGroupId, string $now): void
    {
        if (
            $salesExternalGroupId <= 0
            || ! $this->db->tableExists('siteplan_menu_items')
            || ! $this->db->tableExists('siteplan_menu_roles')
        ) {
            return;
        }

        $items = [
            [
                $salesExternalGroupId,
                'sales_external_lihat_detail',
                '',
                'Lihat Detail',
                'lihat_detail()',
                'fas fa-eye',
                'btn-success',
                1,
                '',
                '',
                [$salesExternalGroupId],
            ],
            [
                $salesExternalGroupId,
                'sales_external_hapus_seleksi',
                '',
                'Hapus Seleksi',
                'hapus_seleksi()',
                'fas fa-eraser',
                'btn-outline-warning',
                30,
                '',
                '',
                [$salesExternalGroupId],
            ],
        ];

        foreach ($items as $item) {
            $this->upsertSiteplanItem($item, $now);
        }
    }

    private function upsertSiteplanItem(array $item, string $now): void
    {
        [$groupId, $key, $groupLabel, $label, $onclick, $icon, $btnClass, $sortOrder, $extraId, $extraClass, $roles] = $item;

        $row = [
            'id_group'    => $groupId,
            'item_key'    => $key,
            'label'       => $label,
            'group_label' => $groupLabel,
            'onclick'     => $onclick,
            'icon'        => $icon,
            'btn_class'   => $btnClass ?: 'btn-primary',
            'sort_order'  => $sortOrder,
            'is_active'   => 1,
            'extra_id'    => $extraId,
            'extra_class' => $extraClass,
            'updated_at'  => $now,
        ];

        $existing = $this->db->table('siteplan_menu_items')
            ->select('id')
            ->where('item_key', $key)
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

        foreach ($roles as $roleId) {
            $this->ensureSiteplanRoleMapping((int) $roleId, $itemId, $now);
        }
    }

    private function ensureSiteplanRoleMapping(int $groupId, int $itemId, string $now): void
    {
        if ($itemId <= 0) {
            return;
        }

        $exists = $this->db->table('siteplan_menu_roles')
            ->where('id_group', $groupId)
            ->where('id_siteplan_menu_item', $itemId)
            ->countAllResults();

        if ($exists > 0) {
            return;
        }

        $this->db->table('siteplan_menu_roles')->insert([
            'id_group'              => $groupId,
            'id_siteplan_menu_item' => $itemId,
            'created_at'            => $now,
            'updated_at'            => $now,
        ]);
    }

    private function rollbackSiteplanSalesExternalMenu(): void
    {
        if (! $this->db->tableExists('siteplan_menu_items') || ! $this->db->tableExists('siteplan_menu_roles')) {
            return;
        }

        foreach (self::SITEPLAN_KEYS as $key) {
            $row = $this->db->table('siteplan_menu_items')
                ->select('id')
                ->where('item_key', $key)
                ->get()
                ->getRow();

            if (! $row) {
                continue;
            }

            $itemId = (int) $row->id;
            $this->db->table('siteplan_menu_roles')->where('id_siteplan_menu_item', $itemId)->delete();
            $this->db->table('siteplan_menu_items')->where('id', $itemId)->delete();
        }
    }

    private function rollbackCalonKonsumenMenu(): void
    {
        if (! $this->db->tableExists('menus')) {
            return;
        }

        $menu = $this->db->table('menus')
            ->select('id')
            ->groupStart()
                ->where('url', self::MENU_URL)
                ->orWhere('slug', self::MENU_SLUG)
            ->groupEnd()
            ->get()
            ->getRow();

        if (! $menu) {
            return;
        }

        $menuId = (int) $menu->id;
        if ($this->db->tableExists('menu_roles')) {
            $this->db->table('menu_roles')->where('id_menu', $menuId)->delete();
        }
        if ($this->db->tableExists('menu_user_access')) {
            $this->db->table('menu_user_access')->where('id_menu', $menuId)->delete();
        }
        $this->db->table('menus')->where('id', $menuId)->delete();
    }
}
