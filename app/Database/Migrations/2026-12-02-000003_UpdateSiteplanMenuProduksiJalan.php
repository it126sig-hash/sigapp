<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use RuntimeException;

class UpdateSiteplanMenuProduksiJalan extends Migration
{
    private const LEGACY_ITEM_KEYS = [
        'produksi_tambah_jalan_state',
        'produksi_tambah_jalan',
        'produksi_tambah_jalan_ok',
        'produksi_tambah_jalan_undo',
        'produksi_tambah_jalan_batal',
        'produksi_tambah_jalan_hint',
    ];

    private const NEW_ITEM_KEY = 'produksi_progress_jalan';

    public function up()
    {
        if (! $this->db->tableExists('siteplan_menu_items') || ! $this->db->tableExists('siteplan_menu_roles')) {
            return;
        }

        $now = date('Y-m-d H:i:s');

        $this->db->transStart();

        try {
            // 1. Nonaktifkan item menu manual tambah jalan Produksi yang lama
            $this->db->table('siteplan_menu_items')
                ->whereIn('item_key', self::LEGACY_ITEM_KEYS)
                ->update([
                    'is_active'  => 0,
                    'updated_at' => $now,
                ]);

            // 2. Tambahkan atau perbarui item menu baru Progress Jalan (group 7)
            $row = [
                'id_group'    => 7,
                'item_key'    => self::NEW_ITEM_KEY,
                'label'       => 'Progress Jalan',
                'group_label' => 'Pengawasan',
                'onclick'     => 'open_jalan_produksi_picker()',
                'icon'        => 'fas fa-road',
                'btn_class'   => 'btn-primary',
                'sort_order'  => 85,
                'is_active'   => 1,
                'extra_id'    => 'produksi_progress_jalan_btn',
                'extra_class' => '',
                'updated_at'  => $now,
            ];

            $existing = $this->db->table('siteplan_menu_items')
                ->select('id')
                ->where('item_key', self::NEW_ITEM_KEY)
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

            // 3. Hubungkan ke siteplan_menu_roles untuk group 7
            $roleExists = $this->db->table('siteplan_menu_roles')
                ->where('id_group', 7)
                ->where('id_siteplan_menu_item', $itemId)
                ->countAllResults();

            if ($roleExists === 0) {
                $this->db->table('siteplan_menu_roles')->insert([
                    'id_group'              => 7,
                    'id_siteplan_menu_item' => $itemId,
                    'created_at'            => $now,
                    'updated_at'            => $now,
                ]);
            }

            $this->db->transComplete();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }

        if ($this->db->transStatus() === false) {
            throw new RuntimeException('Gagal menjalankan migrasi UpdateSiteplanMenuProduksiJalan::up().');
        }
    }

    public function down()
    {
        if (! $this->db->tableExists('siteplan_menu_items') || ! $this->db->tableExists('siteplan_menu_roles')) {
            return;
        }

        $now = date('Y-m-d H:i:s');

        $this->db->transStart();

        try {
            $item = $this->db->table('siteplan_menu_items')
                ->select('id')
                ->where('item_key', self::NEW_ITEM_KEY)
                ->get()
                ->getRow();

            if ($item) {
                $this->db->table('siteplan_menu_roles')
                    ->where('id_siteplan_menu_item', (int) $item->id)
                    ->delete();

                $this->db->table('siteplan_menu_items')
                    ->where('id', (int) $item->id)
                    ->delete();
            }

            $this->db->table('siteplan_menu_items')
                ->whereIn('item_key', self::LEGACY_ITEM_KEYS)
                ->update([
                    'is_active'  => 1,
                    'updated_at' => $now,
                ]);

            $this->db->transComplete();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }

        if ($this->db->transStatus() === false) {
            throw new RuntimeException('Gagal menjalankan migrasi UpdateSiteplanMenuProduksiJalan::down().');
        }
    }
}
