<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use RuntimeException;

/**
 * Memisahkan parent menu Keuangan menjadi dua parent terpisah:
 * 1. Keuangan Cash In (rename dari parent Keuangan lama)
 * 2. Keuangan Cash Out (parent baru tepat di bawah Keuangan Cash In)
 *
 * Memindahkan seluruh submenu Cash Out ke bawah Keuangan Cash Out serta
 * menyinkronkan hak akses menu_roles dan override menu_user_access secara idempotent.
 */
class SplitKeuanganMenuCashInOut extends Migration
{
    private const CASHOUT_URLS = [
        'cashout/kavling',
        'cashout/subkon',
        'keuangan/cashout',
        'keuangan/sumber-pembayaran',
        'keuangan/coa',
        'keuangan/laporan-cashout',
    ];

    private const CASHIN_FALLBACK_URLS = [
        'tagihan/list',
        'keuangan/hasil-akad/list',
        'riwayat-bayar',
    ];

    private const FALLBACK_CASHOUT_GROUPS = [1, 3];

    public function up()
    {
        if (! $this->db->tableExists('menus')) {
            return;
        }

        $cashInParent = $this->resolveCashInParent();
        if (! $cashInParent) {
            return;
        }

        $now = date('Y-m-d H:i:s');
        $cashInParentId = (int) $cashInParent->id;

        $this->db->transStart();

        try {
            // 1. Rename parent Keuangan lama menjadi Keuangan Cash In
            $this->db->table('menus')
                ->where('id', $cashInParentId)
                ->update([
                    'name'      => 'Keuangan Cash In',
                    'slug'      => 'keuangan-cash-in',
                    'icon'      => 'arrow-down-circle',
                    'date_edit' => $now,
                ]);

            // 2. Buat atau pastikan parent Keuangan Cash Out ada (idempotent)
            $cashOutParent = $this->findCashOutParent();
            if (! $cashOutParent) {
                $cashInSortOrder = (int) ($cashInParent->sort_order ?? 20);

                $this->db->table('menus')
                    ->set('sort_order', 'sort_order + 1', false)
                    ->where('parent_id', 0)
                    ->where('sort_order >', $cashInSortOrder)
                    ->update();

                $this->db->table('menus')->insert([
                    'name'       => 'Keuangan Cash Out',
                    'url'        => '#',
                    'icon'       => 'arrow-up-circle',
                    'slug'       => 'keuangan-cash-out',
                    'parent_id'  => 0,
                    'is_active'  => 1,
                    'sort_order' => $cashInSortOrder + 1,
                    'date_add'   => $now,
                    'date_edit'  => $now,
                ]);
                $cashOutParentId = (int) $this->db->insertID();
            } else {
                $cashOutParentId = (int) $cashOutParent->id;

                $this->db->table('menus')
                    ->where('id', $cashOutParentId)
                    ->update([
                        'name'      => 'Keuangan Cash Out',
                        'slug'      => 'keuangan-cash-out',
                        'icon'      => 'arrow-up-circle',
                        'url'       => '#',
                        'parent_id' => 0,
                        'is_active' => 1,
                        'date_edit' => $now,
                    ]);
            }

            // 3. Pindahkan seluruh submenu Cash Out ke parent Keuangan Cash Out
            $cashOutChildIds = $this->getCashOutChildIds();
            if ($cashOutChildIds !== []) {
                $this->db->table('menus')
                    ->whereIn('id', $cashOutChildIds)
                    ->update([
                        'parent_id' => $cashOutParentId,
                        'date_edit' => $now,
                    ]);
            }

            // 4. Sinkronisasi menu_roles untuk parent Keuangan Cash Out
            $this->syncMenuRoles($cashOutParentId, $cashOutChildIds, $now);

            // 5. Sinkronisasi menu_user_access untuk parent Keuangan Cash Out
            $this->syncMenuUserAccess($cashInParentId, $cashOutParentId, $cashOutChildIds, $now);

            $this->db->transComplete();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }

        if ($this->db->transStatus() === false) {
            throw new RuntimeException('Gagal menjalankan migrasi SplitKeuanganMenuCashInOut::up().');
        }
    }

    public function down()
    {
        if (! $this->db->tableExists('menus')) {
            return;
        }

        $cashInParent = $this->findRenamedCashInParent();
        $cashOutParent = $this->findCashOutParent();

        if (! $cashInParent && ! $cashOutParent) {
            return;
        }

        $now = date('Y-m-d H:i:s');

        $this->db->transStart();

        try {
            if ($cashInParent) {
                $cashInParentId = (int) $cashInParent->id;

                // Kembalikan seluruh child Cash Out ke parent Keuangan lama
                $restoreBuilder = $this->db->table('menus')
                    ->groupStart()
                        ->whereIn('url', self::CASHOUT_URLS);

                if ($cashOutParent) {
                    $restoreBuilder->orWhere('parent_id', (int) $cashOutParent->id);
                }

                $restoreBuilder->groupEnd()->update([
                    'parent_id' => $cashInParentId,
                    'date_edit' => $now,
                ]);

                // Kembalikan atribut parent Keuangan lama
                $this->db->table('menus')
                    ->where('id', $cashInParentId)
                    ->update([
                        'name'      => 'Keuangan',
                        'slug'      => null,
                        'icon'      => 'dollar-sign',
                        'date_edit' => $now,
                    ]);
            }

            if ($cashOutParent) {
                $cashOutParentId = (int) $cashOutParent->id;
                $cashOutSortOrder = (int) $cashOutParent->sort_order;
                $cashInSortOrder = $cashInParent ? (int) $cashInParent->sort_order : null;

                if ($this->db->tableExists('menu_roles')) {
                    $this->db->table('menu_roles')
                        ->where('id_menu', $cashOutParentId)
                        ->delete();
                }

                if ($this->db->tableExists('menu_user_access')) {
                    $this->db->table('menu_user_access')
                        ->where('id_menu', $cashOutParentId)
                        ->delete();
                }

                $this->db->table('menus')
                    ->where('id', $cashOutParentId)
                    ->delete();

                if ($cashInSortOrder !== null && $cashOutSortOrder === $cashInSortOrder + 1) {
                    $this->db->table('menus')
                        ->set('sort_order', 'sort_order - 1', false)
                        ->where('parent_id', 0)
                        ->where('sort_order >', $cashOutSortOrder)
                        ->update();
                }
            }

            $this->db->transComplete();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }

        if ($this->db->transStatus() === false) {
            throw new RuntimeException('Gagal menjalankan migrasi SplitKeuanganMenuCashInOut::down().');
        }
    }

    private function resolveCashInParent(): ?object
    {
        // 1. Sudah pernah di-rename menjadi Keuangan Cash In
        $renamed = $this->findRenamedCashInParent();
        if ($renamed) {
            return $renamed;
        }

        // 2. Parent Keuangan lama standar (parent_id = 0, name = 'Keuangan', url = '#')
        $legacy = $this->db->table('menus')
            ->where('parent_id', 0)
            ->where('name', 'Keuangan')
            ->where('url', '#')
            ->orderBy('id', 'ASC')
            ->get()
            ->getRow();

        if ($legacy) {
            return $legacy;
        }

        // 3. Fallback via parent_id dari salah satu submenu Cash In
        $sibling = $this->db->table('menus')
            ->select('parent_id')
            ->whereIn('url', self::CASHIN_FALLBACK_URLS)
            ->where('parent_id >', 0)
            ->orderBy('id', 'ASC')
            ->get()
            ->getRow();

        if ($sibling) {
            $fallbackParent = $this->db->table('menus')
                ->where('id', (int) $sibling->parent_id)
                ->get()
                ->getRow();

            if ($fallbackParent) {
                return $fallbackParent;
            }
        }

        return null;
    }

    private function findRenamedCashInParent(): ?object
    {
        $row = $this->db->table('menus')
            ->where('parent_id', 0)
            ->groupStart()
                ->where('slug', 'keuangan-cash-in')
                ->orWhere('name', 'Keuangan Cash In')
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

    /**
     * @return int[]
     */
    private function getCashOutChildIds(): array
    {
        $rows = $this->db->table('menus')
            ->select('id')
            ->whereIn('url', self::CASHOUT_URLS)
            ->get()
            ->getResult();

        return array_values(array_unique(array_map(
            static fn ($row): int => (int) $row->id,
            $rows
        )));
    }

    /**
     * @param int[] $cashOutChildIds
     */
    private function syncMenuRoles(int $cashOutParentId, array $cashOutChildIds, string $now): void
    {
        if ($cashOutParentId <= 0 || ! $this->db->tableExists('menu_roles')) {
            return;
        }

        $groupIds = [];
        if ($cashOutChildIds !== []) {
            $rows = $this->db->table('menu_roles')
                ->distinct()
                ->select('id_groups')
                ->whereIn('id_menu', $cashOutChildIds)
                ->get()
                ->getResult();

            $groupIds = array_values(array_unique(array_map(
                static fn ($row): int => (int) $row->id_groups,
                $rows
            )));
        }

        if ($groupIds === []) {
            $groupIds = self::FALLBACK_CASHOUT_GROUPS;
        }

        foreach ($groupIds as $groupId) {
            $exists = $this->db->table('menu_roles')
                ->where('id_groups', $groupId)
                ->where('id_menu', $cashOutParentId)
                ->countAllResults();

            if ($exists > 0) {
                continue;
            }

            $this->db->table('menu_roles')->insert([
                'id_groups'  => $groupId,
                'id_menu'    => $cashOutParentId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    /**
     * @param int[] $cashOutChildIds
     */
    private function syncMenuUserAccess(
        int $cashInParentId,
        int $cashOutParentId,
        array $cashOutChildIds,
        string $now
    ): void {
        if ($cashOutParentId <= 0 || ! $this->db->tableExists('menu_user_access')) {
            return;
        }

        $parentOverrides = $this->db->table('menu_user_access')
            ->select('id_user, access_type')
            ->where('id_menu', $cashInParentId)
            ->get()
            ->getResult();

        foreach ($parentOverrides as $override) {
            $userId = (int) $override->id_user;
            $accessType = (string) $override->access_type;

            $alreadyExists = $this->db->table('menu_user_access')
                ->where('id_user', $userId)
                ->where('id_menu', $cashOutParentId)
                ->countAllResults();

            if ($alreadyExists > 0) {
                continue;
            }

            if ($accessType === 'deny') {
                if (! $this->userHasExplicitChildAllow($userId, $cashOutChildIds)) {
                    $this->insertUserAccess($userId, $cashOutParentId, 'deny', $now);
                }
                continue;
            }

            if ($accessType === 'allow') {
                if ($this->userHasAccessToAnyCashOutChild($userId, $cashOutChildIds)) {
                    $this->insertUserAccess($userId, $cashOutParentId, 'allow', $now);
                }
            }
        }
    }

    /**
     * @param int[] $cashOutChildIds
     */
    private function userHasExplicitChildAllow(int $userId, array $cashOutChildIds): bool
    {
        if ($cashOutChildIds === []) {
            return false;
        }

        return $this->db->table('menu_user_access')
            ->where('id_user', $userId)
            ->where('access_type', 'allow')
            ->whereIn('id_menu', $cashOutChildIds)
            ->countAllResults() > 0;
    }

    /**
     * @param int[] $cashOutChildIds
     */
    private function userHasAccessToAnyCashOutChild(int $userId, array $cashOutChildIds): bool
    {
        if ($cashOutChildIds === []) {
            return false;
        }

        if ($this->userHasExplicitChildAllow($userId, $cashOutChildIds)) {
            return true;
        }

        if (! $this->db->tableExists('auth_groups_users') || ! $this->db->tableExists('menu_roles')) {
            return false;
        }

        $groupRows = $this->db->table('auth_groups_users')
            ->select('group_id')
            ->where('user_id', $userId)
            ->get()
            ->getResult();

        $groupIds = array_values(array_unique(array_map(
            static fn ($row): int => (int) $row->group_id,
            $groupRows
        )));

        if ($groupIds === []) {
            return false;
        }

        if (in_array(1, $groupIds, true)) {
            return true;
        }

        return $this->db->table('menu_roles')
            ->whereIn('id_groups', $groupIds)
            ->whereIn('id_menu', $cashOutChildIds)
            ->countAllResults() > 0;
    }

    private function insertUserAccess(int $userId, int $menuId, string $accessType, string $now): void
    {
        $this->db->table('menu_user_access')->insert([
            'id_user'     => $userId,
            'id_menu'     => $menuId,
            'access_type' => $accessType,
            'created_at'  => $now,
            'updated_at'  => $now,
        ]);
    }
}
