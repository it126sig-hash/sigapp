<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use RuntimeException;

/**
 * Fase B — Modul Pajak:
 * 1. Mempromosikan menu sidebar "Kelola Pajak" (keuangan/pajak) menjadi menu
 *    top-level mandiri "Pajak" (url: pajak, slug: pajak, icon: percent, parent_id: 0).
 * 2. Memastikan akses menu_roles untuk Role 1 (Admin), 3 (Keuangan), dan 10 (Pajak).
 * 3. Menghapus akses Role 10 terhadap parent "Keuangan Cash Out" apabila Role 10
 *    tidak lagi memiliki submenu aktif lain di bawah parent tersebut agar tidak
 *    menampilkan dropdown kosong di sidebar.
 */
class PromotePajakTopLevelMenu extends Migration
{
    private const TOP_NAME         = 'Pajak';
    private const TOP_URL          = 'pajak';
    private const TOP_SLUG         = 'pajak';
    private const TOP_ICON         = 'percent';
    private const LEGACY_NAME      = 'Kelola Pajak';
    private const LEGACY_URL       = 'keuangan/pajak';
    private const LEGACY_SLUG      = 'keuangan-pajak';
    private const LEGACY_ICON      = 'circle';
    private const ALLOWED_GROUPS   = [1, 3, 10];
    private const ROLE_PAJAK_GROUP = 10;

    public function up()
    {
        if (! $this->db->tableExists('menus')) {
            return;
        }

        $now = date('Y-m-d H:i:s');

        $this->db->transStart();

        try {
            $cashOutParent = $this->findCashOutParent();
            $pajakMenu     = $this->findPajakMenu();

            $alreadyTopLevel = $pajakMenu !== null
                && (int) ($pajakMenu->parent_id ?? 0) === 0
                && (string) ($pajakMenu->url ?? '') === self::TOP_URL
                && (string) ($pajakMenu->slug ?? '') === self::TOP_SLUG;

            if ($alreadyTopLevel) {
                $pajakMenuId     = (int) $pajakMenu->id;
                $targetSortOrder = (int) ($pajakMenu->sort_order ?? 1);

                $this->db->table('menus')
                    ->where('id', $pajakMenuId)
                    ->update([
                        'parent_id' => 0,
                        'name'      => self::TOP_NAME,
                        'url'       => self::TOP_URL,
                        'slug'      => self::TOP_SLUG,
                        'icon'      => self::TOP_ICON,
                        'is_active' => 1,
                        'date_edit' => $now,
                    ]);
            } else {
                $pajakMenuId = $pajakMenu !== null ? (int) $pajakMenu->id : 0;

                if ($cashOutParent !== null) {
                    $targetSortOrder = ((int) ($cashOutParent->sort_order ?? 0)) + 1;

                    $shiftBuilder = $this->db->table('menus')
                        ->set('sort_order', 'sort_order + 1', false)
                        ->where('parent_id', 0)
                        ->where('sort_order >=', $targetSortOrder);

                    if ($pajakMenuId > 0) {
                        $shiftBuilder->where('id !=', $pajakMenuId);
                    }

                    $shiftBuilder->update();
                } else {
                    $maxRootRow = $this->db->table('menus')
                        ->selectMax('sort_order')
                        ->where('parent_id', 0)
                        ->get()
                        ->getRow();
                    $targetSortOrder = ((int) ($maxRootRow->sort_order ?? 0)) + 1;
                }

                if ($pajakMenuId > 0) {
                    $this->db->table('menus')
                        ->where('id', $pajakMenuId)
                        ->update([
                            'parent_id'  => 0,
                            'name'       => self::TOP_NAME,
                            'url'        => self::TOP_URL,
                            'slug'       => self::TOP_SLUG,
                            'icon'       => self::TOP_ICON,
                            'is_active'  => 1,
                            'sort_order' => $targetSortOrder,
                            'date_edit'  => $now,
                        ]);
                } else {
                    $this->db->table('menus')->insert([
                        'name'       => self::TOP_NAME,
                        'url'        => self::TOP_URL,
                        'icon'       => self::TOP_ICON,
                        'slug'       => self::TOP_SLUG,
                        'parent_id'  => 0,
                        'is_active'  => 1,
                        'sort_order' => $targetSortOrder,
                        'date_add'   => $now,
                        'date_edit'  => $now,
                    ]);
                    $pajakMenuId = (int) $this->db->insertID();
                }
            }

            $this->ensureMenuRoles($pajakMenuId, self::ALLOWED_GROUPS, $now);

            if ($cashOutParent !== null) {
                $this->pruneEmptyCashOutParentForPajakRole((int) $cashOutParent->id);
            }

            $this->db->transComplete();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }

        if ($this->db->transStatus() === false) {
            throw new RuntimeException('Gagal menjalankan migrasi PromotePajakTopLevelMenu::up().');
        }
    }

    public function down()
    {
        if (! $this->db->tableExists('menus')) {
            return;
        }

        $pajakMenu = $this->findPajakMenu();
        if ($pajakMenu === null) {
            return;
        }

        $now = date('Y-m-d H:i:s');

        $this->db->transStart();

        try {
            $pajakMenuId    = (int) $pajakMenu->id;
            $wasTopLevel    = ((int) ($pajakMenu->parent_id ?? 0) === 0);
            $pajakSortOrder = (int) ($pajakMenu->sort_order ?? 0);

            $cashOutParent   = $this->findCashOutParent();
            $cashOutParentId = $cashOutParent !== null ? (int) $cashOutParent->id : $this->resolveLegacyKeuanganParentId();

            $maxChildRow = $this->db->table('menus')
                ->selectMax('sort_order')
                ->where('parent_id', $cashOutParentId)
                ->where('id !=', $pajakMenuId)
                ->get()
                ->getRow();
            $restoredSortOrder = ((int) ($maxChildRow->sort_order ?? 0)) + 1;

            $this->db->table('menus')
                ->where('id', $pajakMenuId)
                ->update([
                    'parent_id'  => $cashOutParentId,
                    'name'       => self::LEGACY_NAME,
                    'url'        => self::LEGACY_URL,
                    'slug'       => self::LEGACY_SLUG,
                    'icon'       => self::LEGACY_ICON,
                    'is_active'  => 1,
                    'sort_order' => $restoredSortOrder,
                    'date_edit'  => $now,
                ]);

            if (
                $wasTopLevel
                && $cashOutParent !== null
                && $pajakSortOrder === ((int) ($cashOutParent->sort_order ?? 0) + 1)
            ) {
                $this->db->table('menus')
                    ->set('sort_order', 'sort_order - 1', false)
                    ->where('parent_id', 0)
                    ->where('sort_order >', $pajakSortOrder)
                    ->update();
            }

            if ($cashOutParentId > 0) {
                $this->ensureMenuRoles($cashOutParentId, self::ALLOWED_GROUPS, $now);
            }

            $this->db->transComplete();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }

        if ($this->db->transStatus() === false) {
            throw new RuntimeException('Gagal menjalankan migrasi PromotePajakTopLevelMenu::down().');
        }
    }

    private function findPajakMenu(): ?object
    {
        $row = $this->db->table('menus')
            ->groupStart()
                ->whereIn('url', [self::TOP_URL, self::LEGACY_URL])
                ->orWhereIn('slug', [self::TOP_SLUG, self::LEGACY_SLUG])
            ->groupEnd()
            ->orderBy('id', 'ASC')
            ->get()
            ->getRow();

        return $row ?: null;
    }

    private function findCashOutParent(): ?object
    {
        $row = $this->db->table('menus')
            ->where('parent_id', 0)
            ->groupStart()
                ->where('slug', 'keuangan-cash-out')
                ->orWhere('name', 'Keuangan Cash Out')
            ->groupEnd()
            ->orderBy('id', 'ASC')
            ->get()
            ->getRow();

        return $row ?: null;
    }

    private function resolveLegacyKeuanganParentId(): int
    {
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

        $sibling = $this->db->table('menus')
            ->select('parent_id')
            ->whereIn('url', ['keuangan/cashout', 'keuangan/sumber-pembayaran', 'cashout/kavling'])
            ->where('parent_id >', 0)
            ->orderBy('id', 'ASC')
            ->get()
            ->getRow();

        return $sibling ? (int) $sibling->parent_id : 0;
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

    private function pruneEmptyCashOutParentForPajakRole(int $cashOutParentId): void
    {
        if ($cashOutParentId <= 0 || ! $this->db->tableExists('menu_roles')) {
            return;
        }

        $remainingActiveChildren = $this->db->table('menu_roles mr')
            ->join('menus m', 'm.id = mr.id_menu')
            ->where('mr.id_groups', self::ROLE_PAJAK_GROUP)
            ->where('m.parent_id', $cashOutParentId)
            ->where('m.is_active', 1)
            ->countAllResults();

        if ($remainingActiveChildren === 0) {
            $this->db->table('menu_roles')
                ->where('id_groups', self::ROLE_PAJAK_GROUP)
                ->where('id_menu', $cashOutParentId)
                ->delete();
        }
    }
}
