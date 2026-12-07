<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Memastikan kolom kontak / No. HP pada calon_konsumen dan konsumen
 * cukup panjang (VARCHAR(255) NULL) untuk menampung hingga 2 nomor HP.
 */
class ExtendPhoneColumnsLength extends Migration
{
    public function up()
    {
        $this->ensureVarcharLength('calon_konsumen', 'kontak', 255);
        $this->ensureVarcharLength('konsumen', 'hp_konsumen', 255);
    }

    public function down()
    {
        // Hanya kembalikan calon_konsumen.kontak bila panjang data saat ini <= 50 karakter.
        if (! $this->db->tableExists('calon_konsumen') || ! $this->db->fieldExists('kontak', 'calon_konsumen')) {
            return;
        }

        $maxLenRow = $this->db->query('SELECT MAX(CHAR_LENGTH(kontak)) AS max_len FROM calon_konsumen')->getRowArray();
        $maxLen    = (int) ($maxLenRow['max_len'] ?? 0);

        if ($maxLen <= 50) {
            $this->forge->modifyColumn('calon_konsumen', [
                'kontak' => [
                    'name'       => 'kontak',
                    'type'       => 'VARCHAR',
                    'constraint' => 50,
                    'null'       => true,
                ],
            ]);
        }
    }

    private function ensureVarcharLength(string $table, string $column, int $minLength): void
    {
        if (! $this->db->tableExists($table) || ! $this->db->fieldExists($column, $table)) {
            return;
        }

        $escapedCol = $this->db->escape($column);
        $colInfo    = $this->db->query("SHOW COLUMNS FROM `{$table}` LIKE {$escapedCol}")->getRowArray();
        if (! $colInfo) {
            return;
        }

        $type   = (string) ($colInfo['Type'] ?? '');
        $isNull = strtoupper((string) ($colInfo['Null'] ?? '')) === 'YES';

        if (preg_match('/^varchar\((\d+)\)$/i', $type, $matches) && (int) $matches[1] >= $minLength && $isNull) {
            return;
        }

        $this->forge->modifyColumn($table, [
            $column => [
                'name'       => $column,
                'type'       => 'VARCHAR',
                'constraint' => $minLength,
                'null'       => true,
            ],
        ]);
    }
}
