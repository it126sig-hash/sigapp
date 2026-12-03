<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class BackfillMkdtCatatanLog extends Migration
{
    public function up()
    {
        if (
            ! $this->db->tableExists('kavling_catatan_log')
            || ! $this->db->tableExists('mkdt')
            || ! $this->db->tableExists('kavling')
        ) {
            return;
        }

        $sql = "
            SELECT
                m.id_mkdt,
                m.id_kavling,
                m.id_proyek AS mkdt_id_proyek,
                m.keterangan_status,
                m.keterangan,
                m.add_by,
                m.edit_by,
                m.created_at,
                m.updated_at,
                c.id_proyek AS kavling_id_proyek
            FROM mkdt m
            INNER JOIN kavling k ON k.id_kavling = m.id_kavling
            LEFT JOIN jalan j ON j.id_jalan = k.id_jalan
            LEFT JOIN cluster c ON c.id_cluster = j.id_cluster
            WHERE COALESCE(m.is_batal, 0) = 0
              AND COALESCE(m.status_mkdt, '') != 'Batal'
              AND m.id_mkdt = COALESCE(
                  (
                      SELECT m1.id_mkdt
                      FROM mkdt m1
                      WHERE m1.id_mkdt = CAST(NULLIF(k.id_mkdt, '') AS UNSIGNED)
                        AND COALESCE(m1.is_batal, 0) = 0
                        AND COALESCE(m1.status_mkdt, '') != 'Batal'
                      LIMIT 1
                  ),
                  (
                      SELECT MAX(m2.id_mkdt)
                      FROM mkdt m2
                      WHERE m2.id_kavling = k.id_kavling
                        AND COALESCE(m2.is_batal, 0) = 0
                        AND COALESCE(m2.status_mkdt, '') != 'Batal'
                  )
              )
              AND NOT EXISTS (
                  SELECT 1
                  FROM kavling_catatan_log l
                  WHERE l.id_kavling = k.id_kavling
                    AND l.departemen = 'mkdt'
              )
            ORDER BY m.id_mkdt ASC
        ";

        $rows = $this->db->query($sql)->getResultArray();
        if ($rows === []) {
            return;
        }

        $now     = date('Y-m-d H:i:s');
        $payload = [];

        foreach ($rows as $row) {
            $idKavling = (int) ($row['id_kavling'] ?? 0);
            $idMkdt    = (int) ($row['id_mkdt'] ?? 0);
            if ($idKavling <= 0 || $idMkdt <= 0) {
                continue;
            }

            $primary      = $this->normalizePlainTextCatatan((string) ($row['keterangan_status'] ?? ''));
            $cleanCatatan = $primary !== ''
                ? $primary
                : $this->normalizePlainTextCatatan((string) ($row['keterangan'] ?? ''));

            if ($cleanCatatan === '') {
                continue;
            }

            $rawAddBy = $row['edit_by'] ?? $row['add_by'] ?? null;
            $addBy    = (is_numeric($rawAddBy) && (int) $rawAddBy > 0) ? (int) $rawAddBy : 1;

            $rawCreatedAt = trim((string) ($row['updated_at'] ?? ''));
            if ($rawCreatedAt === '' || $rawCreatedAt === '0000-00-00 00:00:00') {
                $rawCreatedAt = trim((string) ($row['created_at'] ?? ''));
            }
            if ($rawCreatedAt === '' || $rawCreatedAt === '0000-00-00 00:00:00') {
                $rawCreatedAt = $now;
            }

            $idProyek = (int) ($row['kavling_id_proyek'] ?? 0);
            if ($idProyek <= 0) {
                $idProyek = (int) ($row['mkdt_id_proyek'] ?? 0);
            }

            $payload[] = [
                'id_proyek'  => $idProyek,
                'id_kavling' => $idKavling,
                'id_mkdt'    => $idMkdt,
                'departemen' => 'mkdt',
                'konteks'    => 'status',
                'catatan'    => $cleanCatatan,
                'batch_uuid' => null,
                'add_by'     => $addBy,
                'created_at' => $rawCreatedAt,
            ];
        }

        if ($payload !== []) {
            foreach (array_chunk($payload, 100) as $chunk) {
                $this->db->table('kavling_catatan_log')->insertBatch($chunk);
            }
        }
    }

    public function down()
    {
        // Data backfill bersifat idempoten dan non-destruktif; tidak menghapus catatan MKDT saat rollback agar catatan baru tidak hilang.
    }

    private function normalizePlainTextCatatan(string $raw): string
    {
        if (trim($raw) === '') {
            return '';
        }

        $text = preg_replace('/<br\s*\/?>/i', "\n", $raw) ?? $raw;
        $text = preg_replace('/<\/(p|div|li|h[1-6]|tr|blockquote)>/i', "\n", $text) ?? $text;
        $text = strip_tags($text);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = str_replace("\xC2\xA0", ' ', $text);
        $text = str_replace(["\r\n", "\r"], "\n", $text);

        $lines = array_map(static function (string $line): string {
            return trim((string) preg_replace('/[ \t]+/', ' ', $line));
        }, explode("\n", $text));

        $joined = implode("\n", $lines);
        $joined = preg_replace("/\n{3,}/", "\n\n", $joined) ?? $joined;

        return trim($joined);
    }
}
