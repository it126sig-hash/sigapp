<?php

namespace App\Repositories\Keuangan;

use CodeIgniter\Database\BaseConnection;
use RuntimeException;

class CashoutAlokasiRepository
{
    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? \Config\Database::connect();
    }

    public function getDb(): BaseConnection
    {
        return $this->db;
    }

    /**
     * Insert baris alokasi untuk suatu cashout dan kembalikan baris lengkap beserta id-nya.
     *
     * @param array<int, array<string, mixed>> $allocations
     * @return array<int, array<string, mixed>>
     */
    public function insertAllocations(int $idCashout, array $allocations): array
    {
        if ($idCashout <= 0) {
            throw new RuntimeException('ID cashout tidak valid untuk alokasi.');
        }

        if ($allocations === []) {
            return [];
        }

        $now      = date('Y-m-d H:i:s');
        $inserted = [];

        foreach ($allocations as $row) {
            $targetType     = (($row['target_type'] ?? 'kavling') === 'umum') ? 'umum' : 'kavling';
            $idKavling      = ($targetType === 'kavling' && ! empty($row['id_kavling'])) ? (int) $row['id_kavling'] : null;
            $nominal        = round((float) ($row['nominal'] ?? 0), 2);
            $allocationType = trim((string) ($row['allocation_type'] ?? ($targetType === 'umum' ? 'umum' : 'direct')));

            $payload = [
                'id_cashout'      => $idCashout,
                'target_type'     => $targetType,
                'id_kavling'      => $idKavling,
                'nominal'         => $nominal,
                'allocation_type' => $allocationType !== '' ? $allocationType : ($targetType === 'umum' ? 'umum' : 'direct'),
                'created_at'      => $row['created_at'] ?? $now,
                'updated_at'      => $row['updated_at'] ?? $now,
            ];

            if (! $this->db->table('cashout_alokasi')->insert($payload)) {
                throw new RuntimeException('Gagal menyimpan alokasi cashout.');
            }

            $payload['id'] = (int) $this->db->insertID();
            $inserted[]    = $payload;
        }

        return $inserted;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getByCashoutId(int $idCashout): array
    {
        if ($idCashout <= 0) {
            return [];
        }

        $rows = $this->baseSelectBuilder()
            ->where('ca.id_cashout', $idCashout)
            ->orderBy('ca.id', 'ASC')
            ->get()
            ->getResultArray();

        return array_map([$this, 'formatRow'], $rows);
    }

    /**
     * @param int[] $idCashouts
     * @return array<int, array<int, array<string, mixed>>>
     */
    public function getByCashoutIds(array $idCashouts): array
    {
        $ids = array_values(array_unique(array_filter(
            array_map('intval', $idCashouts),
            static fn (int $id): bool => $id > 0
        )));

        if ($ids === []) {
            return [];
        }

        $rows = $this->baseSelectBuilder()
            ->whereIn('ca.id_cashout', $ids)
            ->orderBy('ca.id_cashout', 'ASC')
            ->orderBy('ca.id', 'ASC')
            ->get()
            ->getResultArray();

        $grouped = [];
        foreach ($rows as $row) {
            $formatted                  = $this->formatRow($row);
            $cashoutId                  = (int) $formatted['id_cashout'];
            $grouped[$cashoutId][]      = $formatted;
        }

        return $grouped;
    }

    /**
     * @return int[]
     */
    public function getAllocationIdsByCashoutId(int $idCashout): array
    {
        if ($idCashout <= 0) {
            return [];
        }

        $rows = $this->db->table('cashout_alokasi')
            ->select('id')
            ->where('id_cashout', $idCashout)
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        return array_map(static fn (array $row): int => (int) $row['id'], $rows);
    }

    private function baseSelectBuilder()
    {
        return $this->db->table('cashout_alokasi ca')
            ->select([
                'ca.id',
                'ca.id_cashout',
                'ca.target_type',
                'ca.id_kavling',
                'ca.nominal',
                'ca.allocation_type',
                'ca.created_at',
                'ca.updated_at',
                'k.no_kavling',
                'k.id_mkdt',
                'j.id_jalan',
                'j.nama_jalan',
                'cl.id_cluster',
                'cl.nama_cluster',
                'kon.nama_konsumen',
            ])
            ->join('kavling k', 'k.id_kavling = ca.id_kavling', 'left')
            ->join('jalan j', 'j.id_jalan = k.id_jalan', 'left')
            ->join('cluster cl', 'cl.id_cluster = j.id_cluster', 'left')
            ->join('mkdt m', 'm.id_mkdt = k.id_mkdt', 'left')
            ->join('konsumen kon', 'kon.id_konsumen = m.id_konsumen', 'left');
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function formatRow(array $row): array
    {
        $targetType = (($row['target_type'] ?? 'kavling') === 'umum') ? 'umum' : 'kavling';
        $namaJalan  = trim((string) ($row['nama_jalan'] ?? ''));
        $noKavling  = trim((string) ($row['no_kavling'] ?? ''));

        if ($targetType === 'umum') {
            $kavlingLabel = 'Biaya Umum Proyek';
        } elseif ($namaJalan !== '' && $noKavling !== '') {
            $kavlingLabel = "{$namaJalan} No {$noKavling}";
        } elseif ($namaJalan !== '') {
            $kavlingLabel = $namaJalan;
        } elseif ($noKavling !== '') {
            $kavlingLabel = "No {$noKavling}";
        } else {
            $kavlingLabel = '';
        }

        return [
            'id'              => (int) ($row['id'] ?? 0),
            'id_cashout'      => (int) ($row['id_cashout'] ?? 0),
            'target_type'     => $targetType,
            'id_kavling'      => isset($row['id_kavling']) && $row['id_kavling'] !== null && (int) $row['id_kavling'] > 0
                ? (int) $row['id_kavling']
                : null,
            'nominal'         => round((float) ($row['nominal'] ?? 0), 2),
            'allocation_type' => (string) ($row['allocation_type'] ?? ($targetType === 'umum' ? 'umum' : 'direct')),
            'id_cluster'      => isset($row['id_cluster']) && $row['id_cluster'] !== null ? (int) $row['id_cluster'] : null,
            'nama_cluster'    => isset($row['nama_cluster']) && $row['nama_cluster'] !== '' ? (string) $row['nama_cluster'] : null,
            'id_jalan'        => isset($row['id_jalan']) && $row['id_jalan'] !== null ? (int) $row['id_jalan'] : null,
            'nama_jalan'      => $namaJalan !== '' ? $namaJalan : null,
            'no_kavling'      => $noKavling !== '' ? $noKavling : null,
            'kavling_label'   => $kavlingLabel,
            'id_mkdt'         => isset($row['id_mkdt']) && $row['id_mkdt'] !== null && (int) $row['id_mkdt'] > 0
                ? (int) $row['id_mkdt']
                : null,
            'nama_konsumen'   => isset($row['nama_konsumen']) && $row['nama_konsumen'] !== ''
                ? (string) $row['nama_konsumen']
                : null,
            'created_at'      => isset($row['created_at']) && $row['created_at'] !== '' ? (string) $row['created_at'] : null,
            'updated_at'      => isset($row['updated_at']) && $row['updated_at'] !== '' ? (string) $row['updated_at'] : null,
        ];
    }
}
