<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use RuntimeException;

/**
 * Fase A — Modul Pajak:
 * 1. Menambahkan menu sidebar "Kelola Pajak" (keuangan/pajak) di bawah parent
 *    "Keuangan Cash Out" (fallback ke parent Keuangan) untuk Role 1 (Admin),
 *    3 (Keuangan), dan 10 (Pajak).
 * 2. Menambahkan/menyinkronkan item tombol siteplan role 10 (pajak_menu):
 *    - Kelola Pajak (open_pajak())
 *    - Lihat Detail (lihat_detail())
 *    - Hapus Seleksi (hapus_seleksi())
 *    dan membersihkan duplikasi mapping others_lihat_detail / others_hapus_seleksi
 *    untuk role 10.
 * 3. Memastikan item master `list_cashout` untuk kategori Pajak ("PPh Final 4(2)"
 *    dan "PPN") tersedia secara idempoten.
 */
class AddKelolaPajakMenuAndSiteplanRole10 extends Migration
{
    private const MENU_URL         = 'keuangan/pajak';
    private const MENU_NAME        = 'Kelola Pajak';
    private const MENU_SLUG        = 'keuangan-pajak';
    private const MENU_ICON        = 'circle';
    private const ALLOWED_GROUPS   = [1, 3, 10];
    private const CASHOUT_ITEMS    = ['PPh Final 4(2)', 'PPN'];

    public function up()
    {
        $now = date('Y-m-d H:i:s');

        $this->db->transStart();

        try {
            $this->seedSidebarMenu($now);
            $this->seedSiteplanPajakMenu($now);
            $this->seedListCashoutTaxItems();

            $this->db->transComplete();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }

        if ($this->db->transStatus() === false) {
            throw new RuntimeException('Gagal menjalankan migrasi AddKelolaPajakMenuAndSiteplanRole10::up().');
        }
    }

    public function down()
    {
        $now = date('Y-m-d H:i:s');

        $this->db->transStart();

        try {
            $this->rollbackSidebarMenu();
            $this->rollbackSiteplanPajakMenu($now);
            $this->rollbackListCashoutTaxItems();

            $this->db->transComplete();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }

        if ($this->db->transStatus() === false) {
            throw new RuntimeException('Gagal menjalankan migrasi AddKelolaPajakMenuAndSiteplanRole10::down().');
        }
    }

    private function seedSidebarMenu(string $now): void
    {
        if (! $this->db->tableExists('menus')) {
            return;
        }

        $parentId = $this->resolveKeuanganParentId();

        $existing = $this->db->table('menus')
            ->select('id')
            ->where('url', self::MENU_URL)
            ->get()
            ->getRow();

        if ($existing) {
            $menuId = (int) $existing->id;
            $this->db->table('menus')
                ->where('id', $menuId)
                ->update([
                    'name'      => self::MENU_NAME,
                    'icon'      => self::MENU_ICON,
                    'slug'      => self::MENU_SLUG,
                    'parent_id' => $parentId,
                    'is_active' => 1,
                    'date_edit' => $now,
                ]);
        } else {
            $maxOrderRow = $this->db->table('menus')
                ->selectMax('sort_order')
                ->where('parent_id', $parentId)
                ->get()
                ->getRow();
            $nextOrder = ((int) ($maxOrderRow->sort_order ?? 0)) + 1;

            $this->db->table('menus')->insert([
                'name'       => self::MENU_NAME,
                'url'        => self::MENU_URL,
                'icon'       => self::MENU_ICON,
                'slug'       => self::MENU_SLUG,
                'parent_id'  => $parentId,
                'is_active'  => 1,
                'sort_order' => $nextOrder,
                'date_add'   => $now,
                'date_edit'  => $now,
            ]);
            $menuId = (int) $this->db->insertID();
        }

        $this->ensureMenuRoles($menuId, self::ALLOWED_GROUPS, $now);

        // Pastikan parent menu juga dapat diakses oleh grup yang diizinkan (khususnya Role 10 Pajak)
        if ($parentId > 0) {
            $this->ensureMenuRoles($parentId, self::ALLOWED_GROUPS, $now);
        }
    }

    private function rollbackSidebarMenu(): void
    {
        if (! $this->db->tableExists('menus')) {
            return;
        }

        $menuRow = $this->db->table('menus')
            ->select('id, parent_id')
            ->where('url', self::MENU_URL)
            ->get()
            ->getRow();

        if (! $menuRow) {
            return;
        }

        $menuId   = (int) $menuRow->id;
        $parentId = (int) ($menuRow->parent_id ?? 0);

        if ($this->db->tableExists('menu_roles')) {
            $this->db->table('menu_roles')->where('id_menu', $menuId)->delete();
        }

        if ($this->db->tableExists('menu_user_access')) {
            $this->db->table('menu_user_access')->where('id_menu', $menuId)->delete();
        }

        $this->db->table('menus')->where('id', $menuId)->delete();

        // Hapus akses role 10 pada parent jika tidak ada submenu aktif lain di bawah parent yang dimiliki role 10
        if ($parentId > 0 && $this->db->tableExists('menu_roles')) {
            $otherChildCount = $this->db->table('menu_roles mr')
                ->join('menus m', 'm.id = mr.id_menu')
                ->where('mr.id_groups', 10)
                ->where('m.parent_id', $parentId)
                ->countAllResults();

            if ($otherChildCount === 0) {
                $this->db->table('menu_roles')
                    ->where('id_groups', 10)
                    ->where('id_menu', $parentId)
                    ->delete();
            }
        }
    }

    private function resolveKeuanganParentId(): int
    {
        // 1. Prioritaskan parent "Keuangan Cash Out" (pasca SplitKeuanganMenuCashInOut)
        $cashOutParent = $this->db->table('menus')
            ->select('id')
            ->where('parent_id', 0)
            ->groupStart()
                ->where('slug', 'keuangan-cash-out')
                ->orWhere('name', 'Keuangan Cash Out')
            ->groupEnd()
            ->orderBy('id', 'ASC')
            ->get()
            ->getRow();

        if ($cashOutParent) {
            return (int) $cashOutParent->id;
        }

        // 2. Fallback ke parent "Keuangan" legacy
        $keuanganParent = $this->db->table('menus')
            ->select('id')
            ->where('name', 'Keuangan')
            ->where('parent_id', 0)
            ->where('url', '#')
            ->orderBy('id', 'ASC')
            ->get()
            ->getRow();

        if ($keuanganParent) {
            return (int) $keuanganParent->id;
        }

        // 3. Fallback via sibling submenu Keuangan Cash Out / Keuangan
        $sibling = $this->db->table('menus')
            ->select('parent_id')
            ->whereIn('url', ['keuangan/cashout', 'keuangan/sumber-pembayaran', 'cashout/kavling'])
            ->where('parent_id >', 0)
            ->orderBy('id', 'ASC')
            ->get()
            ->getRow();

        if ($sibling) {
            return (int) $sibling->parent_id;
        }

        return 0;
    }

    /**
     * @param int[] $groupIds
     */
    private function ensureMenuRoles(int $menuId, array $groupIds, string $now): void
    {
        if ($menuId <= 0 || ! $this->db->tableExists('menu_roles')) {
            return;
        }

        foreach ($groupIds as $groupId) {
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

    private function seedSiteplanPajakMenu(string $now): void
    {
        if (! $this->db->tableExists('siteplan_menu_items') || ! $this->db->tableExists('siteplan_menu_roles')) {
            return;
        }

        $items = [
            [10, 'pajak_isi_ubah_data', '', 'Kelola Pajak', 'open_pajak()', 'fas fa-file-invoice-dollar', 'btn-primary', 10, '', '', [10]],
            [10, 'pajak_lihat_detail', '', 'Lihat Detail', 'lihat_detail()', 'fas fa-eye', 'btn-info', 20, '', '', [10]],
            [10, 'pajak_hapus_seleksi', '', 'Hapus Seleksi', 'hapus_seleksi()', 'fas fa-eraser', 'btn-outline-warning', 30, '', '', [10]],
        ];

        foreach ($items as $item) {
            $this->upsertSiteplanItem($item, $now);
        }

        // Hapus mapping lama dari grup others untuk role 10 agar tidak duplikat tombol Lihat Detail & Hapus Seleksi
        foreach (['others_lihat_detail', 'others_hapus_seleksi'] as $legacyKey) {
            $legacyId = $this->findSiteplanItemIdByKey($legacyKey);
            if ($legacyId > 0) {
                $this->db->table('siteplan_menu_roles')
                    ->where('id_group', 10)
                    ->where('id_siteplan_menu_item', $legacyId)
                    ->delete();
            }
        }
    }

    private function rollbackSiteplanPajakMenu(string $now): void
    {
        if (! $this->db->tableExists('siteplan_menu_items') || ! $this->db->tableExists('siteplan_menu_roles')) {
            return;
        }

        foreach (['pajak_lihat_detail', 'pajak_hapus_seleksi'] as $key) {
            $itemId = $this->findSiteplanItemIdByKey($key);
            if ($itemId > 0) {
                $this->db->table('siteplan_menu_roles')
                    ->where('id_siteplan_menu_item', $itemId)
                    ->delete();
                $this->db->table('siteplan_menu_items')
                    ->where('id', $itemId)
                    ->delete();
            }
        }

        $pajakEditId = $this->findSiteplanItemIdByKey('pajak_isi_ubah_data');
        if ($pajakEditId > 0) {
            $this->db->table('siteplan_menu_items')
                ->where('id', $pajakEditId)
                ->update([
                    'label'      => 'Isi/Ubah Data',
                    'icon'       => 'fas fa-edit',
                    'updated_at' => $now,
                ]);
        }

        // Pulihkan mapping shared others untuk role 10
        foreach (['others_lihat_detail', 'others_hapus_seleksi'] as $legacyKey) {
            $legacyId = $this->findSiteplanItemIdByKey($legacyKey);
            if ($legacyId > 0) {
                $this->ensureSiteplanRoleMapping(10, $legacyId, $now);
            }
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

    private function findSiteplanItemIdByKey(string $itemKey): int
    {
        $row = $this->db->table('siteplan_menu_items')
            ->select('id')
            ->where('item_key', $itemKey)
            ->get()
            ->getRow();

        return $row ? (int) $row->id : 0;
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

    private function seedListCashoutTaxItems(): void
    {
        if (! $this->db->tableExists('list_cashout')) {
            return;
        }

        foreach (self::CASHOUT_ITEMS as $itemLabel) {
            $lowerLabel = strtolower(trim($itemLabel));
            $existing   = $this->db->table('list_cashout')
                ->where('LOWER(TRIM(item))', $lowerLabel)
                ->where('deleted_at', null)
                ->get()
                ->getRowArray();

            if ($existing !== null) {
                continue;
            }

            $this->db->table('list_cashout')->insert([
                'item' => $itemLabel,
                'sort' => 0,
            ]);
        }
    }

    private function rollbackListCashoutTaxItems(): void
    {
        if (! $this->db->tableExists('list_cashout')) {
            return;
        }

        foreach (self::CASHOUT_ITEMS as $itemLabel) {
            $lowerLabel = strtolower(trim($itemLabel));
            $rows       = $this->db->table('list_cashout')
                ->select('id')
                ->where('LOWER(TRIM(item))', $lowerLabel)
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
}
