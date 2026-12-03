<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class DisableProgressJalanMenuButton extends Migration
{
    private const TARGET_ITEM_KEY = 'produksi_progress_jalan';

    public function up()
    {
        if (! $this->db->tableExists('siteplan_menu_items')) {
            return;
        }

        $this->db->table('siteplan_menu_items')
            ->where('item_key', self::TARGET_ITEM_KEY)
            ->update([
                'is_active'  => 0,
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
    }

    public function down()
    {
        if (! $this->db->tableExists('siteplan_menu_items')) {
            return;
        }

        $this->db->table('siteplan_menu_items')
            ->where('item_key', self::TARGET_ITEM_KEY)
            ->update([
                'is_active'  => 1,
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
    }
}
