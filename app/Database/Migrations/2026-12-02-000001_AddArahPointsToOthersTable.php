<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddArahPointsToOthersTable extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('others')) {
            return;
        }

        if (! $this->db->fieldExists('arah_points', 'others')) {
            $this->forge->addColumn('others', [
                'arah_points' => [
                    'type'  => 'TEXT',
                    'null'  => true,
                    'after' => 'points',
                ],
            ]);
        }
    }

    public function down()
    {
        if (! $this->db->tableExists('others')) {
            return;
        }

        if ($this->db->fieldExists('arah_points', 'others')) {
            $this->forge->dropColumn('others', 'arah_points');
        }
    }
}
