<?php

namespace App\Repositories\Keuangan;

use CodeIgniter\Database\BaseConnection;
use RuntimeException;

class LogPembayaranTagihanRepository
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

    private function tableReady(): bool
    {
        return $this->db->tableExists('log_pembayaran_tagihan');
    }

    /**
     * @return array<int, float> [id_keuangan => total_terbayar]
     */
    public function getPaidByKeuanganMapByMkdt(int $idMkdt): array
    {
        if ($idMkdt <= 0 || ! $this->tableReady()) {
            return [];
        }

        $rows = $this->db->table('log_pembayaran_tagihan lpt')
            ->select('lpt.id_keuangan, COALESCE(SUM(lpt.nominal_alokasi), 0) AS total_terbayar', false)
            ->join('log_pembayaran lp', 'lp.id_pembayaran = lpt.id_pembayaran')
            ->where('lpt.id_mkdt', $idMkdt)
            ->where('lp.is_deleted', 0)
            ->groupBy('lpt.id_keuangan')
            ->get()
            ->getResultArray();

        $map = [];
        foreach ($rows as $row) {
            $idKeu = (int) ($row['id_keuangan'] ?? 0);
            if ($idKeu > 0) {
                $map[$idKeu] = round((float) ($row['total_terbayar'] ?? 0), 2);
            }
        }

        return $map;
    }

    /**
     * @param int[] $keuanganIds
     * @return array<int, float> [id_keuangan => total_terbayar]
     */
    public function getPaidByKeuanganIds(array $keuanganIds): array
    {
        $ids = array_values(array_unique(array_filter(
            array_map('intval', $keuanganIds),
            static fn (int $id): bool => $id > 0
        )));

        if ($ids === [] || ! $this->tableReady()) {
            return [];
        }

        $rows = $this->db->table('log_pembayaran_tagihan lpt')
            ->select('lpt.id_keuangan, COALESCE(SUM(lpt.nominal_alokasi), 0) AS total_terbayar', false)
            ->join('log_pembayaran lp', 'lp.id_pembayaran = lpt.id_pembayaran')
            ->whereIn('lpt.id_keuangan', $ids)
            ->where('lp.is_deleted', 0)
            ->groupBy('lpt.id_keuangan')
            ->get()
            ->getResultArray();

        $map = [];
        foreach ($rows as $row) {
            $idKeu = (int) ($row['id_keuangan'] ?? 0);
            if ($idKeu > 0) {
                $map[$idKeu] = round((float) ($row['total_terbayar'] ?? 0), 2);
            }
        }

        return $map;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getActiveTagihanByMkdt(int $idMkdt): array
    {
        return $this->getTagihanByMkdt($idMkdt, true);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getAllTagihanByMkdt(int $idMkdt): array
    {
        return $this->getTagihanByMkdt($idMkdt, false);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function getTagihanByMkdt(int $idMkdt, bool $activeOnly): array
    {
        if ($idMkdt <= 0) {
            return [];
        }

        $builder = $this->db->table('keuangan')
            ->where('id_mkdt', $idMkdt);

        if ($activeOnly) {
            $builder->where('is_void', 0);
        }

        $rows = $builder
            ->orderBy('jatuh_tempo_tgl', 'ASC')
            ->orderBy('id_keuangan', 'ASC')
            ->get()
            ->getResultArray();

        if ($rows === []) {
            return [];
        }

        $paidMap = $this->getPaidByKeuanganMapByMkdt($idMkdt);

        $result = [];
        foreach ($rows as $row) {
            $idKeuangan = (int) ($row['id_keuangan'] ?? 0);
            $nominal = round((float) ($row['nominal'] ?? 0), 2);
            $isVoid = (int) ($row['is_void'] ?? 0);
            $paid = $isVoid === 1 ? 0.0 : round((float) ($paidMap[$idKeuangan] ?? 0.0), 2);
            $sisa = $isVoid === 1 ? 0.0 : round(max(0.0, $nominal - $paid), 2);

            $row['id_keuangan'] = $idKeuangan;
            $row['id_mkdt'] = (int) ($row['id_mkdt'] ?? 0);
            $row['nominal'] = $nominal;
            $row['is_void'] = $isVoid;
            $row['sudah_dibayar'] = (int) ($row['sudah_dibayar'] ?? 0);
            $row['nominal_terbayar'] = $paid;
            $row['sisa_tagihan'] = $sisa;
            $result[] = $row;
        }

        return $result;
    }

    /**
     * @param int[] $paymentIds
     * @return array<int, array<int, array{id_keuangan:int, berita_acara:string, nominal_alokasi:float, is_auto:int, urutan:int}>>
     */
    public function getAllocationsByPaymentIds(array $paymentIds): array
    {
        $ids = array_values(array_unique(array_filter(
            array_map('intval', $paymentIds),
            static fn (int $id): bool => $id > 0
        )));

        if ($ids === [] || ! $this->tableReady()) {
            return [];
        }

        $rows = $this->db->table('log_pembayaran_tagihan lpt')
            ->select("lpt.id_pembayaran, lpt.id_keuangan, COALESCE(k.berita_acara, '') AS berita_acara, lpt.nominal_alokasi, lpt.is_auto, lpt.urutan", false)
            ->join('keuangan k', 'k.id_keuangan = lpt.id_keuangan', 'left')
            ->whereIn('lpt.id_pembayaran', $ids)
            ->orderBy('lpt.id_pembayaran', 'ASC')
            ->orderBy('lpt.urutan', 'ASC')
            ->orderBy('lpt.id', 'ASC')
            ->get()
            ->getResultArray();

        $grouped = [];
        foreach ($rows as $row) {
            $idPembayaran = (int) ($row['id_pembayaran'] ?? 0);
            if ($idPembayaran <= 0) {
                continue;
            }

            $grouped[$idPembayaran][] = [
                'id_keuangan'     => (int) ($row['id_keuangan'] ?? 0),
                'berita_acara'    => (string) ($row['berita_acara'] ?? ''),
                'nominal_alokasi' => round((float) ($row['nominal_alokasi'] ?? 0), 2),
                'is_auto'         => (int) ($row['is_auto'] ?? 1),
                'urutan'          => (int) ($row['urutan'] ?? 1),
            ];
        }

        return $grouped;
    }

    public function hasAllocationsForKeuangan(int $idKeuangan): bool
    {
        if ($idKeuangan <= 0 || ! $this->tableReady()) {
            return false;
        }

        $count = $this->db->table('log_pembayaran_tagihan lpt')
            ->join('log_pembayaran lp', 'lp.id_pembayaran = lpt.id_pembayaran')
            ->where('lpt.id_keuangan', $idKeuangan)
            ->where('lp.is_deleted', 0)
            ->countAllResults();

        return $count > 0;
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     */
    public function insertBatchAllocations(array $rows): void
    {
        if ($rows === []) {
            return;
        }

        if (! $this->tableReady()) {
            throw new RuntimeException('Tabel log_pembayaran_tagihan belum tersedia.');
        }

        $now = date('Y-m-d H:i:s');
        $payload = [];
        $seq = 1;

        foreach ($rows as $row) {
            $payload[] = [
                'id_pembayaran'   => (int) ($row['id_pembayaran'] ?? 0),
                'id_keuangan'     => (int) ($row['id_keuangan'] ?? 0),
                'id_mkdt'         => (int) ($row['id_mkdt'] ?? 0),
                'nominal_alokasi' => round((float) ($row['nominal_alokasi'] ?? 0), 2),
                'is_auto'         => (int) ($row['is_auto'] ?? 1),
                'urutan'          => (int) ($row['urutan'] ?? $seq),
                'add_by'          => isset($row['add_by']) ? (int) $row['add_by'] : null,
                'created_at'      => $row['created_at'] ?? $now,
                'updated_at'      => $row['updated_at'] ?? $now,
            ];
            $seq++;
        }

        if (! $this->db->table('log_pembayaran_tagihan')->insertBatch($payload)) {
            throw new RuntimeException('Gagal menyimpan alokasi pembayaran tagihan.');
        }
    }

    public function deleteByPembayaran(int $idPembayaran): void
    {
        if ($idPembayaran <= 0 || ! $this->tableReady()) {
            return;
        }

        $this->db->table('log_pembayaran_tagihan')
            ->where('id_pembayaran', $idPembayaran)
            ->delete();
    }

    /**
     * @return array{updated:int, paid_count:int, unpaid_count:int}
     */
    public function recalculateSudahDibayarByMkdt(int $idMkdt): array
    {
        if ($idMkdt <= 0) {
            return [
                'updated'      => 0,
                'paid_count'   => 0,
                'unpaid_count' => 0,
            ];
        }

        $rows = $this->db->table('keuangan')
            ->select('id_keuangan, nominal, sudah_dibayar')
            ->where('id_mkdt', $idMkdt)
            ->where('is_void', 0)
            ->get()
            ->getResultArray();

        $paidMap = $this->getPaidByKeuanganMapByMkdt($idMkdt);

        $updated = 0;
        $paidCount = 0;
        $unpaidCount = 0;

        foreach ($rows as $row) {
            $idKeuangan = (int) ($row['id_keuangan'] ?? 0);
            $nominal = round((float) ($row['nominal'] ?? 0), 2);
            $currentStatus = (int) ($row['sudah_dibayar'] ?? 0);
            $paid = (float) ($paidMap[$idKeuangan] ?? 0.0);

            $targetStatus = ($paid >= $nominal - 0.01) ? 1 : 0;
            if ($targetStatus === 1) {
                $paidCount++;
            } else {
                $unpaidCount++;
            }

            if ($currentStatus !== $targetStatus) {
                $this->db->table('keuangan')
                    ->where('id_keuangan', $idKeuangan)
                    ->update(['sudah_dibayar' => $targetStatus]);
                $updated++;
            }
        }

        return [
            'updated'      => $updated,
            'paid_count'   => $paidCount,
            'unpaid_count' => $unpaidCount,
        ];
    }
}
