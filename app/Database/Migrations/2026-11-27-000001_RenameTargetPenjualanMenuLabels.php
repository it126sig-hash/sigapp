<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class RenameTargetPenjualanMenuLabels extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('siteplan_menu_items')) {
            return;
        }

        $now = date('Y-m-d H:i:s');
        $hasGroupLabel = $this->db->fieldExists('group_label', 'siteplan_menu_items');

        $this->db->table('siteplan_menu_items')
            ->where('item_key', 'mkdt_set_target')
            ->where('label', 'Set Target')
            ->update([
                'label'      => 'Set Target Penjualan',
                'updated_at' => $now,
            ]);

        $this->db->table('siteplan_menu_items')
            ->where('item_key', 'planning_target_request')
            ->where('label', 'Target Siteplan')
            ->update([
                'label'      => 'Target Penjualan',
                'updated_at' => $now,
            ]);

        if ($hasGroupLabel) {
            $this->db->table('siteplan_menu_items')
                ->where('group_label', 'Target')
                ->groupStart()
                    ->where('id_group', 11)
                    ->orWhereIn('item_key', ['mkdt_set_target', 'planning_target_request'])
                ->groupEnd()
                ->update([
                    'group_label' => 'Target Penjualan',
                    'updated_at'  => $now,
                ]);
        }
    }

    public function down()
    {
        if (! $this->db->tableExists('siteplan_menu_items')) {
            return;
        }

        $now = date('Y-m-d H:i:s');
        $hasGroupLabel = $this->db->fieldExists('group_label', 'siteplan_menu_items');

        $this->db->table('siteplan_menu_items')
            ->where('item_key', 'mkdt_set_target')
            ->where('label', 'Set Target Penjualan')
            ->update([
                'label'      => 'Set Target',
                'updated_at' => $now,
            ]);

        $this->db->table('siteplan_menu_items')
            ->where('item_key', 'planning_target_request')
            ->where('label', 'Target Penjualan')
            ->update([
                'label'      => 'Target Siteplan',
                'updated_at' => $now,
            ]);

        if ($hasGroupLabel) {
            $this->db->table('siteplan_menu_items')
                ->where('group_label', 'Target Penjualan')
                ->groupStart()
                    ->where('id_group', 11)
                    ->orWhereIn('item_key', ['mkdt_set_target', 'planning_target_request'])
                ->groupEnd()
                ->update([
                    'group_label' => 'Target',
                    'updated_at'  => $now,
                ]);
        }
    }
}
