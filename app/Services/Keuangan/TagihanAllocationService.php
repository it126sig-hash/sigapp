<?php

namespace App\Services\Keuangan;

use App\Repositories\Keuangan\LogPembayaranTagihanRepository;
use CodeIgniter\Database\BaseConnection;
use DomainException;

class TagihanAllocationService
{
    private BaseConnection $db;
    private LogPembayaranTagihanRepository $repo;

    public function __construct(
        ?BaseConnection $db = null,
        ?LogPembayaranTagihanRepository $repo = null
    ) {
        $this->db = $db ?? $repo?->getDb() ?? \Config\Database::connect();
        $this->repo = $repo ?? new LogPembayaranTagihanRepository($this->db);
    }

    public function cleanNumeric(mixed $value): float
    {
        if ($value === null || $value === '') {
            return 0.0;
        }
        if (is_numeric($value)) {
            return (float) $value;
        }
        if (! is_string($value)) {
            return 0.0;
        }

        $cleaned = preg_replace('/[^\d.,-]/', '', trim($value));
        if ($cleaned === null || $cleaned === '') {
            return 0.0;
        }

        if (str_contains($cleaned, ',') && str_contains($cleaned, '.')) {
            if (strrpos($cleaned, ',') > strrpos($cleaned, '.')) {
                $cleaned = str_replace('.', '', $cleaned);
                $cleaned = str_replace(',', '.', $cleaned);
            } else {
                $cleaned = str_replace(',', '', $cleaned);
            }
        } else {
            $cleaned = str_replace(',', '', $cleaned);
        }

        return is_numeric($cleaned) ? (float) $cleaned : 0.0;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getTagihanWithBalances(int $idMkdt): array
    {
        if ($idMkdt <= 0) {
            return [];
        }

        $rows = $this->repo->getAllTagihanByMkdt($idMkdt);

        return array_map(static function (array $row): array {
            $isVoid = (int) ($row['is_void'] ?? 0) === 1;
            $nominal = round((float) ($row['nominal'] ?? 0), 2);
            $paid = round((float) ($row['nominal_terbayar'] ?? 0), 2);
            $sisa = round((float) ($row['sisa_tagihan'] ?? 0), 2);

            if ($isVoid) {
                $statusBayar = 'void';
            } elseif ($sisa <= 0.01 || $paid >= $nominal - 0.01) {
                $statusBayar = 'lunas';
            } elseif ($paid > 0.009) {
                $statusBayar = 'parsial';
            } else {
                $statusBayar = 'belum';
            }

            $row['status_bayar'] = $statusBayar;

            return $row;
        }, $rows);
    }

    /**
     * @param array<int, array<string, mixed>> $manualAllocations
     * @param int[] $preferredIds
     * @return array<int, array{id_keuangan:int, berita_acara:string, nominal_alokasi:float, is_auto:int, urutan:int}>
     */
    public function resolveAllocations(
        int $idMkdt,
        float $nominalBayar,
        array $manualAllocations = [],
        array $preferredIds = [],
        string $mode = 'auto'
    ): array {
        if ($idMkdt <= 0) {
            throw new DomainException('ID MKDT tidak valid.');
        }

        $nominalBayar = round($nominalBayar, 2);
        if ($nominalBayar <= 0.009) {
            throw new DomainException('Nominal pembayaran harus lebih dari 0.');
        }

        $activeBills = $this->repo->getActiveTagihanByMkdt($idMkdt);
        if ($activeBills === []) {
            throw new DomainException('Tidak ada tagihan aktif untuk transaksi ini.');
        }

        $billsById = [];
        $totalSisaAktif = 0.0;
        foreach ($activeBills as $bill) {
            $idKeu = (int) $bill['id_keuangan'];
            $billsById[$idKeu] = $bill;
            $totalSisaAktif = round($totalSisaAktif + (float) $bill['sisa_tagihan'], 2);
        }

        if ($nominalBayar > $totalSisaAktif + 0.01) {
            throw new DomainException('Nominal pembayaran melebihi total sisa tagihan.');
        }

        $normalizedMode = strtolower(trim($mode));
        if ($normalizedMode === 'manual' || ! empty($manualAllocations)) {
            return $this->resolveManualAllocations($nominalBayar, $totalSisaAktif, $manualAllocations, $billsById);
        }

        return $this->resolveAutoAllocations($nominalBayar, $activeBills, $billsById, $preferredIds);
    }

    /**
     * @param array<int, array{id_keuangan:int, berita_acara?:string, nominal_alokasi:float, is_auto?:int, urutan?:int}> $allocations
     */
    public function persistAllocations(int $idPembayaran, int $idMkdt, array $allocations, ?int $actorId = null): void
    {
        if ($idPembayaran <= 0 || $idMkdt <= 0) {
            throw new DomainException('ID pembayaran dan ID MKDT wajib valid untuk menyimpan alokasi.');
        }

        $this->repo->deleteByPembayaran($idPembayaran);

        if ($allocations !== []) {
            $now = date('Y-m-d H:i:s');
            $rows = [];
            $urutan = 1;

            foreach ($allocations as $alloc) {
                $idKeuangan = (int) ($alloc['id_keuangan'] ?? 0);
                $nominal = round($this->cleanNumeric($alloc['nominal_alokasi'] ?? 0), 2);
                if ($idKeuangan <= 0 || $nominal <= 0.0) {
                    continue;
                }

                $rows[] = [
                    'id_pembayaran'   => $idPembayaran,
                    'id_keuangan'     => $idKeuangan,
                    'id_mkdt'         => $idMkdt,
                    'nominal_alokasi' => $nominal,
                    'is_auto'         => (int) ($alloc['is_auto'] ?? 1),
                    'urutan'          => (int) ($alloc['urutan'] ?? $urutan),
                    'add_by'          => $actorId,
                    'created_at'      => $now,
                    'updated_at'      => $now,
                ];
                $urutan++;
            }

            $this->repo->insertBatchAllocations($rows);
        }

        $this->syncSudahDibayar($idMkdt);
    }

    public function removeAllocationsByPembayaran(int $idPembayaran, int $idMkdt): void
    {
        if ($idPembayaran <= 0) {
            return;
        }

        $this->repo->deleteByPembayaran($idPembayaran);

        if ($idMkdt > 0) {
            $this->syncSudahDibayar($idMkdt);
        }
    }

    /**
     * @return array{updated:int, paid_count:int, unpaid_count:int}
     */
    public function syncSudahDibayar(int $idMkdt): array
    {
        return $this->repo->recalculateSudahDibayarByMkdt($idMkdt);
    }

    public function assertKeuanganMutable(int $idKeuangan): void
    {
        if ($idKeuangan <= 0) {
            throw new DomainException('ID tagihan tidak valid.');
        }

        if ($this->repo->hasAllocationsForKeuangan($idKeuangan)) {
            throw new DomainException('Tagihan tidak dapat diubah atau di-void karena sudah memiliki alokasi pembayaran aktif.');
        }
    }

    /**
     * @param array<int, array<string, mixed>> $manualAllocations
     * @param array<int, array<string, mixed>> $billsById
     * @return array<int, array{id_keuangan:int, berita_acara:string, nominal_alokasi:float, is_auto:int, urutan:int}>
     */
    private function resolveManualAllocations(
        float $nominalBayar,
        float $totalSisaAktif,
        array $manualAllocations,
        array $billsById
    ): array {
        if ($manualAllocations === []) {
            throw new DomainException('Rincian alokasi manual tidak boleh kosong.');
        }

        $resolved = [];
        $seenIds = [];
        $sumAlloc = 0.0;
        $urutan = 1;

        foreach ($manualAllocations as $item) {
            $idKeuangan = (int) ($item['id_keuangan'] ?? 0);
            if ($idKeuangan <= 0) {
                throw new DomainException('ID tagihan alokasi tidak valid.');
            }
            if (isset($seenIds[$idKeuangan])) {
                throw new DomainException("Tagihan ID {$idKeuangan} tidak boleh dipilih lebih dari sekali.");
            }
            $seenIds[$idKeuangan] = true;

            if (! isset($billsById[$idKeuangan])) {
                throw new DomainException("Tagihan ID {$idKeuangan} tidak ditemukan, sudah void, atau bukan milik transaksi ini.");
            }

            $bill = $billsById[$idKeuangan];
            $nominalAlokasi = round($this->cleanNumeric($item['nominal_alokasi'] ?? $item['nominal'] ?? 0), 2);
            if ($nominalAlokasi <= 0.009) {
                throw new DomainException("Nominal alokasi untuk tagihan {$bill['berita_acara']} harus lebih dari 0.");
            }

            $sisaTagihan = round((float) $bill['sisa_tagihan'], 2);
            if ($nominalAlokasi > $sisaTagihan + 0.01) {
                throw new DomainException("Nominal alokasi untuk tagihan {$bill['berita_acara']} melebihi sisa tagihan.");
            }

            $sumAlloc = round($sumAlloc + $nominalAlokasi, 2);
            $resolved[] = [
                'id_keuangan'     => $idKeuangan,
                'berita_acara'    => (string) ($bill['berita_acara'] ?? ''),
                'nominal_alokasi' => $nominalAlokasi,
                'is_auto'         => 0,
                'urutan'          => $urutan++,
            ];
        }

        if ($totalSisaAktif >= $nominalBayar - 0.01 && abs($sumAlloc - $nominalBayar) > 0.01) {
            throw new DomainException('Total alokasi tagihan harus sama dengan nominal pembayaran.');
        }

        return $resolved;
    }

    /**
     * @param array<int, array<string, mixed>> $activeBills
     * @param array<int, array<string, mixed>> $billsById
     * @param int[] $preferredIds
     * @return array<int, array{id_keuangan:int, berita_acara:string, nominal_alokasi:float, is_auto:int, urutan:int}>
     */
    private function resolveAutoAllocations(
        float $nominalBayar,
        array $activeBills,
        array $billsById,
        array $preferredIds
    ): array {
        $orderedBills = [];
        $addedIds = [];

        foreach ($preferredIds as $prefId) {
            $idKeu = (int) $prefId;
            if ($idKeu <= 0 || isset($addedIds[$idKeu]) || ! isset($billsById[$idKeu])) {
                continue;
            }
            if ((float) $billsById[$idKeu]['sisa_tagihan'] > 0.009) {
                $orderedBills[] = $billsById[$idKeu];
                $addedIds[$idKeu] = true;
            }
        }

        foreach ($activeBills as $bill) {
            $idKeu = (int) $bill['id_keuangan'];
            if (isset($addedIds[$idKeu])) {
                continue;
            }
            if ((float) $bill['sisa_tagihan'] > 0.009) {
                $orderedBills[] = $bill;
                $addedIds[$idKeu] = true;
            }
        }

        $remaining = $nominalBayar;
        $resolved = [];
        $urutan = 1;

        foreach ($orderedBills as $bill) {
            if ($remaining <= 0.009) {
                break;
            }

            $sisa = round((float) $bill['sisa_tagihan'], 2);
            if ($sisa <= 0.009) {
                continue;
            }

            $take = round(min($remaining, $sisa), 2);
            if ($take <= 0.0) {
                continue;
            }

            $resolved[] = [
                'id_keuangan'     => (int) $bill['id_keuangan'],
                'berita_acara'    => (string) ($bill['berita_acara'] ?? ''),
                'nominal_alokasi' => $take,
                'is_auto'         => 1,
                'urutan'          => $urutan++,
            ];

            $remaining = round($remaining - $take, 2);
        }

        if ($remaining > 0.01) {
            throw new DomainException('Nominal pembayaran melebihi total sisa tagihan.');
        }

        return $resolved;
    }
}
