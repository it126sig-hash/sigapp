<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddTipeManualToKavling extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('kavling')) {
            return;
        }

        if (! $this->db->fieldExists('tipe_manual', 'kavling')) {
            $this->forge->addColumn('kavling', [
                'tipe_manual' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => true,
                    'default'    => null,
                    'after'      => 'id_tipe',
                ],
            ]);
        }
    }

    public function down()
    {
        if (! $this->db->tableExists('kavling')) {
            return;
        }

        if ($this->db->fieldExists('tipe_manual', 'kavling')) {
            $this->forge->dropColumn('kavling', 'tipe_manual');
        }
    }
}
