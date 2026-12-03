<?php

namespace App\Repositories\Keuangan;

use CodeIgniter\Database\BaseConnection;

class CashoutSourceRepository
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
     * Ringkasan coverage cashout aktif (tidak deleted & tidak void) per source_id.
     *
     * @param int[] $sourceIds
     * @return array<int, array{
     *   total_covered: float,
     *   cashout_count: int,
     *   snapshots: float[],
     *   linked_cashouts: array<int, array{
     *     id_cashout: int,
     *     no_voucher: ?string,
     *     tanggal_bayar: ?string,
     *     nominal_covered: float,
     *     nominal_snapshot: float
     *   }>
     * }>
     */
    public function getCoveredSummaryBySources(string $sourceType, array $sourceIds): array
    {
        $sourceType = trim($sourceType);
        $ids        = array_values(array_unique(array_filter(array_map('intval', $sourceIds), static fn (int $id): bool => $id > 0)));
        if ($sourceType === '' || $ids === []) {
            return [];
        }

        $rows = $this->db->table('cashout_source cs')
            ->select([
                'cs.id_cashout',
                'cs.source_id',
                'cs.nominal_covered',
                'cs.nominal_snapshot',
                'c.no_voucher',
                'c.tanggal_bayar',
            ])
            ->join('cashout c', 'c.id = cs.id_cashout')
            ->where('cs.source_type', $sourceType)
            ->whereIn('cs.source_id', $ids)
            ->where('c.is_deleted', 0)
            ->groupStart()
                ->where('c.status', null)
                ->orWhere('c.status !=', 'void')
            ->groupEnd()
            ->orderBy('c.tanggal_bayar', 'DESC')
            ->orderBy('cs.id_cashout', 'DESC')
            ->orderBy('cs.id', 'DESC')
            ->get()
            ->getResultArray();

        $summary = [];
        $seenCashoutIds = [];

        foreach ($rows as $row) {
            $sourceId        = (int) $row['source_id'];
            $idCashout       = (int) $row['id_cashout'];
            $nominalCovered  = round((float) ($row['nominal_covered'] ?? 0), 2);
            $nominalSnapshot = round((float) ($row['nominal_snapshot'] ?? 0), 2);

            if (! isset($summary[$sourceId])) {
                $summary[$sourceId] = [
                    'total_covered'   => 0.0,
                    'cashout_count'   => 0,
                    'snapshots'       => [],
                    'linked_cashouts' => [],
                ];
                $seenCashoutIds[$sourceId] = [];
            }

            $summary[$sourceId]['total_covered'] = round($summary[$sourceId]['total_covered'] + $nominalCovered, 2);
            $summary[$sourceId]['snapshots'][]   = $nominalSnapshot;
            $summary[$sourceId]['linked_cashouts'][] = [
                'id_cashout'       => $idCashout,
                'no_voucher'       => isset($row['no_voucher']) && $row['no_voucher'] !== '' ? (string) $row['no_voucher'] : null,
                'tanggal_bayar'    => isset($row['tanggal_bayar']) && $row['tanggal_bayar'] !== '' ? (string) $row['tanggal_bayar'] : null,
                'nominal_covered'  => $nominalCovered,
                'nominal_snapshot' => $nominalSnapshot,
            ];

            if (! isset($seenCashoutIds[$sourceId][$idCashout])) {
                $seenCashoutIds[$sourceId][$idCashout] = true;
                $summary[$sourceId]['cashout_count']++;
            }
        }

        return $summary;
    }

    public function getByCashoutId(int $idCashout): array
    {
        if ($idCashout <= 0) {
            return [];
        }

        return $this->db->table('cashout_source cs')
            ->select('cs.*')
            ->where('cs.id_cashout', $idCashout)
            ->orderBy('cs.id', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function getByCashoutIdAndSourceType(int $idCashout, string $sourceType): array
    {
        $sourceType = trim($sourceType);
        if ($idCashout <= 0 || $sourceType === '') {
            return [];
        }

        return $this->db->table('cashout_source cs')
            ->select('cs.*')
            ->where('cs.id_cashout', $idCashout)
            ->where('cs.source_type', $sourceType)
            ->orderBy('cs.id', 'ASC')
            ->get()
            ->getResultArray();
    }

    /**
     * Ambil daftar id_cashout (unik) yang tertaut dengan source_type tertentu.
     *
     * @param int[] $cashoutIds
     * @return int[]
     */
    public function getCashoutIdsBySourceType(string $sourceType, array $cashoutIds): array
    {
        $sourceType = trim($sourceType);
        $ids        = array_values(array_unique(array_filter(
            array_map('intval', $cashoutIds),
            static fn (int $id): bool => $id > 0
        )));
        if ($sourceType === '' || $ids === []) {
            return [];
        }

        $rows = $this->db->table('cashout_source')
            ->select('id_cashout')
            ->distinct()
            ->where('source_type', $sourceType)
            ->whereIn('id_cashout', $ids)
            ->get()
            ->getResultArray();

        return array_values(array_map(static fn (array $r): int => (int) ($r['id_cashout'] ?? 0), $rows));
    }

    public function getActiveLinksForSource(string $sourceType, int $sourceId): array
    {
        $sourceType = trim($sourceType);
        if ($sourceType === '' || $sourceId <= 0) {
            return [];
        }

        return $this->db->table('cashout_source cs')
            ->select([
                'cs.id',
                'cs.id_cashout',
                'cs.source_type',
                'cs.source_id',
                'cs.nominal_covered',
                'cs.nominal_snapshot',
                'cs.id_spp',
                'cs.add_by',
                'cs.created_at',
                'c.no_voucher',
                'c.tanggal_bayar',
                'c.status AS cashout_status',
            ])
            ->join('cashout c', 'c.id = cs.id_cashout')
            ->where('cs.source_type', $sourceType)
            ->where('cs.source_id', $sourceId)
            ->where('c.is_deleted', 0)
            ->groupStart()
                ->where('c.status', null)
                ->orWhere('c.status !=', 'void')
            ->groupEnd()
            ->orderBy('c.tanggal_bayar', 'DESC')
            ->orderBy('cs.id', 'DESC')
            ->get()
            ->getResultArray();
    }

    public function hasActiveLinks(string $sourceType, int $sourceId): bool
    {
        $sourceType = trim($sourceType);
        if ($sourceType === '' || $sourceId <= 0) {
            return false;
        }

        return $this->db->table('cashout_source cs')
            ->join('cashout c', 'c.id = cs.id_cashout')
            ->where('cs.source_type', $sourceType)
            ->where('cs.source_id', $sourceId)
            ->where('c.is_deleted', 0)
            ->groupStart()
                ->where('c.status', null)
                ->orWhere('c.status !=', 'void')
            ->groupEnd()
            ->countAllResults() > 0;
    }

    public function insertLinks(int $idCashout, array $links, ?int $actorId = null): bool
    {
        if ($idCashout <= 0) {
            return false;
        }

        if ($links === []) {
            return true;
        }

        $now  = date('Y-m-d H:i:s');
        $rows = [];

        foreach ($links as $link) {
            $sourceType = trim((string) ($link['source_type'] ?? ''));
            $sourceId   = (int) ($link['source_id'] ?? 0);
            if ($sourceType === '' || $sourceId <= 0) {
                continue;
            }

            $nominalCovered  = round((float) ($link['nominal_covered'] ?? 0), 2);
            $nominalSnapshot = round((float) ($link['nominal_snapshot'] ?? $nominalCovered), 2);
            $idSppRaw        = $link['id_spp'] ?? null;

            $rows[] = [
                'id_cashout'       => $idCashout,
                'source_type'      => $sourceType,
                'source_id'        => $sourceId,
                'nominal_covered'  => $nominalCovered,
                'nominal_snapshot' => $nominalSnapshot,
                'id_spp'           => ($idSppRaw !== null && $idSppRaw !== '' && (int) $idSppRaw > 0) ? (int) $idSppRaw : null,
                'add_by'           => $actorId ?? (isset($link['add_by']) ? (int) $link['add_by'] : null),
                'created_at'       => $link['created_at'] ?? $now,
            ];
        }

        if ($rows === []) {
            return false;
        }

        return (bool) $this->db->table('cashout_source')->insertBatch($rows);
    }
}
