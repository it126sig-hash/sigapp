<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class UpdateSiteplanMenuDirectOpenHandlers extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('siteplan_menu_items') || ! $this->db->tableExists('siteplan_menu_roles')) {
            return;
        }

        $now = date('Y-m-d H:i:s');

        // a) Update onclick langsung ke fungsi departemen
        $this->db->table('siteplan_menu_items')
            ->where('item_key', 'keuangan_bayar_tagihan')
            ->update([
                'onclick'    => 'open_keuangan()',
                'is_active'  => 1,
                'updated_at' => $now,
            ]);

        $this->db->table('siteplan_menu_items')
            ->where('item_key', 'mkdt_ubah_status_kavling')
            ->update([
                'onclick'    => 'open_mkdt()',
                'updated_at' => $now,
            ]);

        $this->db->table('siteplan_menu_items')
            ->where('item_key', 'produksi_isi_ubah_data')
            ->update([
                'onclick'    => 'open_produksi()',
                'updated_at' => $now,
            ]);

        // b) Upsert item Legal (legal_modal)
        $legalItemId = $this->upsertItem([
            'id_group'    => 5,
            'item_key'    => 'legal_modal',
            'group_label' => '',
            'label'       => 'Isi/Ubah Data',
            'onclick'     => 'open_legal()',
            'icon'        => 'fas fa-edit',
            'btn_class'   => 'btn-primary',
            'sort_order'  => 10,
            'is_active'   => 1,
            'extra_id'    => 'edit_kavling_batch',
            'extra_class' => '',
            'updated_at'  => $now,
        ], $now);

        $this->ensureRoleMapping(5, $legalItemId, $now);

        // c) Upsert item Pajak (pajak_isi_ubah_data)
        $pajakItemId = $this->upsertItem([
            'id_group'    => 10,
            'item_key'    => 'pajak_isi_ubah_data',
            'group_label' => '',
            'label'       => 'Isi/Ubah Data',
            'onclick'     => 'open_pajak()',
            'icon'        => 'fas fa-edit',
            'btn_class'   => 'btn-primary',
            'sort_order'  => 10,
            'is_active'   => 1,
            'extra_id'    => '',
            'extra_class' => '',
            'updated_at'  => $now,
        ], $now);

        $this->ensureRoleMapping(10, $pajakItemId, $now);

        // Pastikan tombol Lihat Detail & Hapus Seleksi tersedia untuk Legal (5) & Pajak (10)
        foreach (['others_lihat_detail', 'others_hapus_seleksi'] as $sharedKey) {
            $sharedItemId = $this->findItemIdByKey($sharedKey);
            if ($sharedItemId > 0) {
                $this->ensureRoleMapping(5, $sharedItemId, $now);
                $this->ensureRoleMapping(10, $sharedItemId, $now);
            }
        }

        // d) Nonaktifkan others_isi_ubah_data agar tidak ada menu aktif yang memanggil isi_data()
        $this->db->table('siteplan_menu_items')
            ->where('item_key', 'others_isi_ubah_data')
            ->update([
                'is_active'  => 0,
                'updated_at' => $now,
            ]);
    }

    public function down()
    {
        if (! $this->db->tableExists('siteplan_menu_items') || ! $this->db->tableExists('siteplan_menu_roles')) {
            return;
        }

        $now = date('Y-m-d H:i:s');

        foreach (['keuangan_bayar_tagihan', 'mkdt_ubah_status_kavling', 'produksi_isi_ubah_data'] as $key) {
            $this->db->table('siteplan_menu_items')
                ->where('item_key', $key)
                ->update([
                    'onclick'    => 'isi_data()',
                    'updated_at' => $now,
                ]);
        }

        $this->db->table('siteplan_menu_items')
            ->where('item_key', 'others_isi_ubah_data')
            ->update([
                'is_active'  => 1,
                'updated_at' => $now,
            ]);

        foreach (['legal_modal', 'pajak_isi_ubah_data'] as $key) {
            $itemId = $this->findItemIdByKey($key);
            if ($itemId > 0) {
                $this->db->table('siteplan_menu_roles')
                    ->where('id_siteplan_menu_item', $itemId)
                    ->delete();

                $this->db->table('siteplan_menu_items')
                    ->where('id', $itemId)
                    ->delete();
            }
        }

        $lihatDetailId = $this->findItemIdByKey('others_lihat_detail');
        if ($lihatDetailId > 0) {
            $this->db->table('siteplan_menu_roles')
                ->where('id_siteplan_menu_item', $lihatDetailId)
                ->where('id_group', 10)
                ->delete();
        }

        $hapusSeleksiId = $this->findItemIdByKey('others_hapus_seleksi');
        if ($hapusSeleksiId > 0) {
            $this->db->table('siteplan_menu_roles')
                ->where('id_siteplan_menu_item', $hapusSeleksiId)
                ->whereIn('id_group', [5, 10])
                ->delete();
        }
    }

    private function upsertItem(array $row, string $now): int
    {
        $existing = $this->db->table('siteplan_menu_items')
            ->select('id')
            ->where('item_key', $row['item_key'])
            ->get()
            ->getRow();

        if ($existing) {
            $itemId = (int) $existing->id;
            $this->db->table('siteplan_menu_items')
                ->where('id', $itemId)
                ->update($row);

            return $itemId;
        }

        $row['created_at'] = $now;
        $this->db->table('siteplan_menu_items')->insert($row);

        return (int) $this->db->insertID();
    }

    private function findItemIdByKey(string $itemKey): int
    {
        $row = $this->db->table('siteplan_menu_items')
            ->select('id')
            ->where('item_key', $itemKey)
            ->get()
            ->getRow();

        return $row ? (int) $row->id : 0;
    }

    private function ensureRoleMapping(int $groupId, int $itemId, string $now): void
    {
        if ($itemId <= 0) {
            return;
        }

        $exists = $this->db->table('siteplan_menu_roles')
            ->where('id_group', $groupId)
            ->where('id_siteplan_menu_item', $itemId)
            ->countAllResults();

        if ($exists === 0) {
            $this->db->table('siteplan_menu_roles')->insert([
                'id_group'              => $groupId,
                'id_siteplan_menu_item' => $itemId,
                'created_at'            => $now,
                'updated_at'            => $now,
            ]);
        }
    }
}
