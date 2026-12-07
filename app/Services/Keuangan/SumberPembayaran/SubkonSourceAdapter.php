<?php

namespace App\Services\Keuangan\SumberPembayaran;

use App\Models\CashoutSubkonDetailModel;
use App\Models\CashoutSubkonModel;
use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Database\BaseConnection;

class SubkonSourceAdapter implements SourceAdapterInterface
{
    public const SOURCE_TYPE      = 'cashout_subkon_detail';
    public const DEPARTMENT_CODE  = 'subkon';
    public const DEPARTMENT_LABEL = 'Subkon / Kontraktor';

    private BaseConnection $db;
    private bool $suggestedItemLoaded = false;
    private ?int $suggestedItemCashoutId = null;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? \Config\Database::connect();
    }

    public function getSourceType(): string
    {
        return self::SOURCE_TYPE;
    }

    public function getDepartmentCode(): string
    {
        return self::DEPARTMENT_CODE;
    }

    public function getDepartmentLabel(): string
    {
        return self::DEPARTMENT_LABEL;
    }

    public function fetchList(array $filters = []): array
    {
        if (! $this->hasRequiredTables()) {
            return [];
        }

        $builder   = $this->buildBaseQuery();
        $dateExpr  = $this->buildDateExpression();
        $hasSource = $this->db->tableExists('cashout_source') && $this->db->tableExists('cashout');

        // Kecualikan kontrak Void / Selesai Sebagian serta termin Void
        $builder->whereNotIn('cs.status', [
            CashoutSubkonModel::STATUS_SELESAI_SEBAGIAN,
            CashoutSubkonModel::STATUS_VOID,
        ]);
        $builder->where('csd.status !=', CashoutSubkonDetailModel::STATUS_VOID);

        // Cut-off Opsi A:
        // 1) Kontrak Berjalan (0) & termin Diajukan ke Direksi (3) yang belum lunas (is_paid = 0/NULL), ATAU
        // 2) Termin Dibayar (4) yang memiliki link aktif di cashout_source (bukan historis legacy tanpa cashout_source)
        $eligibleStatusBerjalan = CashoutSubkonModel::STATUS_BERJALAN;
        $eligibleTerminDireksi  = CashoutSubkonDetailModel::STATUS_PENGAJUAN_DIREKSI;
        $eligibleTerminDibayar  = CashoutSubkonDetailModel::STATUS_DIBAYAR;

        if ($hasSource) {
            $escapedSourceType = $this->db->escape(self::SOURCE_TYPE);
            $builder->where(
                "(
                    (cs.status = {$eligibleStatusBerjalan} AND csd.status = {$eligibleTerminDireksi} AND COALESCE(csd.is_paid, 0) = 0)
                    OR (
                        csd.status = {$eligibleTerminDibayar}
                        AND EXISTS (
                            SELECT 1
                            FROM cashout_source src
                            INNER JOIN cashout co ON co.id = src.id_cashout
                            WHERE src.source_type = {$escapedSourceType}
                              AND src.source_id = csd.id_cashout_subkon_detail
                              AND co.is_deleted = 0
                              AND (co.status IS NULL OR co.status != 'void')
                        )
                    )
                )",
                null,
                false
            );
        } else {
            $builder->where(
                "(cs.status = {$eligibleStatusBerjalan} AND csd.status = {$eligibleTerminDireksi} AND COALESCE(csd.is_paid, 0) = 0)",
                null,
                false
            );
        }

        // Anti-Duplikasi Multi-Kavling: filter lokasi wajib via subquery EXISTS
        $idProyek  = isset($filters['id_proyek']) && $filters['id_proyek'] !== '' ? (int) $filters['id_proyek'] : 0;
        $idCluster = isset($filters['id_cluster']) && $filters['id_cluster'] !== '' ? (int) $filters['id_cluster'] : 0;
        $idJalan   = isset($filters['id_jalan']) && $filters['id_jalan'] !== '' ? (int) $filters['id_jalan'] : 0;
        $idKavling = isset($filters['id_kavling']) && $filters['id_kavling'] !== '' ? (int) $filters['id_kavling'] : 0;

        if ($idProyek > 0 || $idCluster > 0 || $idJalan > 0 || $idKavling > 0) {
            $locConditions = ['csk_f.id_cashout_subkon = cs.id_cashout_subkon'];
            if ($idProyek > 0) {
                $locConditions[] = 'cl_f.id_proyek = ' . $idProyek;
            }
            if ($idCluster > 0) {
                $locConditions[] = 'cl_f.id_cluster = ' . $idCluster;
            }
            if ($idJalan > 0) {
                $locConditions[] = 'j_f.id_jalan = ' . $idJalan;
            }
            if ($idKavling > 0) {
                $locConditions[] = 'k_f.id_kavling = ' . $idKavling;
            }

            $locWhere = implode(' AND ', $locConditions);
            $builder->where(
                "EXISTS (
                    SELECT 1
                    FROM cashout_subkon_kavling csk_f
                    INNER JOIN kavling k_f ON k_f.id_kavling = csk_f.id_kavling
                    INNER JOIN jalan j_f ON j_f.id_jalan = k_f.id_jalan
                    INNER JOIN cluster cl_f ON cl_f.id_cluster = j_f.id_cluster
                    WHERE {$locWhere}
                )",
                null,
                false
            );
        }

        $dateFrom = trim((string) ($filters['date_from'] ?? ''));
        if ($dateFrom !== '') {
            $builder->where("{$dateExpr} >= " . $this->db->escape($dateFrom), null, false);
        }

        $dateTo = trim((string) ($filters['date_to'] ?? ''));
        if ($dateTo !== '') {
            $builder->where("{$dateExpr} <= " . $this->db->escape($dateTo), null, false);
        }

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $escapedLike = $this->db->escape('%' . $this->db->escapeLikeString($search) . '%');
            $builder->groupStart()
                ->like('s.nama_subkon', $search)
                ->orLike('cs.nomor_surat', $search)
                ->orLike('csd.berita_acara', $search)
                ->orLike('csd.spp_no', $search)
                ->orLike('csd.keterangan', $search)
                ->orWhere(
                    "EXISTS (
                        SELECT 1
                        FROM cashout_subkon_kavling csk_s
                        INNER JOIN kavling k_s ON k_s.id_kavling = csk_s.id_kavling
                        LEFT JOIN jalan j_s ON j_s.id_jalan = k_s.id_jalan
                        LEFT JOIN cluster cl_s ON cl_s.id_cluster = j_s.id_cluster
                        WHERE csk_s.id_cashout_subkon = cs.id_cashout_subkon
                          AND (
                              k_s.no_kavling LIKE {$escapedLike}
                              OR j_s.nama_jalan LIKE {$escapedLike}
                              OR cl_s.nama_cluster LIKE {$escapedLike}
                          )
                    )",
                    null,
                    false
                )
                ->groupEnd();
        }

        $rows = $builder
            ->orderBy($dateExpr, 'DESC', false)
            ->orderBy('csd.id_cashout_subkon_detail', 'DESC')
            ->get()
            ->getResultArray();

        return $this->formatRows($rows);
    }

    public function findOne(int $sourceId): ?array
    {
        if ($sourceId <= 0 || ! $this->hasRequiredTables()) {
            return null;
        }

        $row = $this->buildBaseQuery()
            ->where('csd.id_cashout_subkon_detail', $sourceId)
            ->get()
            ->getRowArray();

        if (! $row) {
            return null;
        }

        $formatted = $this->formatRows([$row]);

        return $formatted[0] ?? null;
    }

    public function findMany(array $sourceIds): array
    {
        if (! $this->hasRequiredTables()) {
            return [];
        }

        $ids = array_values(array_unique(array_filter(
            array_map('intval', $sourceIds),
            static fn (int $id): bool => $id > 0
        )));
        if ($ids === []) {
            return [];
        }

        $rows = $this->buildBaseQuery()
            ->whereIn('csd.id_cashout_subkon_detail', $ids)
            ->get()
            ->getResultArray();

        $mapped = [];
        foreach ($this->formatRows($rows) as $formatted) {
            $mapped[$formatted['source_id']] = $formatted;
        }

        return $mapped;
    }

    private function buildBaseQuery(): BaseBuilder
    {
        $builder = $this->db->table('cashout_subkon_detail csd')
            ->select([
                'csd.id_cashout_subkon_detail AS source_id',
                'csd.id_cashout_subkon',
                'csd.berita_acara',
                'csd.persentase',
                'csd.nominal',
                'csd.tanggal_jatuh_tempo',
                'csd.status AS status_termin',
                'csd.spp_no',
                'csd.spp_tgl',
                'csd.pengajuan_cair_tgl',
                'csd.pengajuan_cari_tgl_rencana_cair',
                'csd.pengajuan_cair_created_at',
                'csd.cek_no',
                'csd.cek_tgl',
                'csd.is_paid',
                'csd.keterangan',
                'cs.id_subkon',
                'cs.nomor_surat',
                'cs.tanggal_surat',
                'cs.status AS status_kontrak',
                'cs.created_at AS contract_created_at',
                's.nama_subkon',
            ], false)
            ->join('cashout_subkon cs', 'cs.id_cashout_subkon = csd.id_cashout_subkon')
            ->join('subkon s', 's.id = cs.id_subkon', 'left');

        if ($this->db->tableExists('users')) {
            $builder
                ->select("COALESCE(NULLIF(u_dir.name, ''), u_dir.username, NULLIF(u_cs.name, ''), u_cs.username) AS created_by_name", false)
                ->join('users u_dir', 'u_dir.id = csd.pengajuan_cari_add_by', 'left')
                ->join('users u_cs', 'u_cs.id = cs.add_by', 'left');
        }

        return $builder;
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     * @return array<int, array<string, mixed>>
     */
    private function formatRows(array $rows): array
    {
        if ($rows === []) {
            return [];
        }

        $detailIds   = [];
        $contractIds = [];
        foreach ($rows as $row) {
            $did = (int) ($row['source_id'] ?? 0);
            $cid = (int) ($row['id_cashout_subkon'] ?? 0);
            if ($did > 0) {
                $detailIds[] = $did;
            }
            if ($cid > 0) {
                $contractIds[] = $cid;
            }
        }

        $detailIds   = array_values(array_unique($detailIds));
        $contractIds = array_values(array_unique($contractIds));

        $allocMapByDetail   = $this->loadDetailAllocationsMap($detailIds);
        $kavlingMapBySubkon = $this->loadContractKavlingsMap($contractIds);

        $formatted = [];
        foreach ($rows as $row) {
            $detailId   = (int) ($row['source_id'] ?? 0);
            $contractId = (int) ($row['id_cashout_subkon'] ?? 0);
            $nominal    = round((float) ($row['nominal'] ?? 0), 2);

            $allocations = $allocMapByDetail[$detailId] ?? [];
            if ($allocations === []) {
                $allocations = $this->buildFallbackEqualAllocations(
                    $kavlingMapBySubkon[$contractId] ?? [],
                    $nominal
                );
            }

            $formatted[] = $this->formatRow($row, $allocations);
        }

        return $formatted;
    }

    /**
     * @param array<string, mixed> $row
     * @param array<int, array<string, mixed>> $allocations
     * @return array<string, mixed>
     */
    private function formatRow(array $row, array $allocations): array
    {
        $kavlingCount   = count($allocations);
        $isMultiKavling = $kavlingCount > 1;
        $firstAlloc     = $allocations[0] ?? null;

        $idProyek   = $firstAlloc['id_proyek'] ?? null;
        $namaProyek = $firstAlloc['nama_proyek'] ?? null;

        $idKavling    = null;
        $kavlingLabel = '';
        $idCluster    = null;
        $namaCluster  = null;
        $idJalan      = null;
        $namaJalan    = null;
        $namaKonsumen = null;

        if ($kavlingCount === 1 && $firstAlloc !== null) {
            $idKavling    = (int) $firstAlloc['id_kavling'];
            $kavlingLabel = (string) $firstAlloc['kavling_label'];
            $idCluster    = $firstAlloc['id_cluster'];
            $namaCluster  = $firstAlloc['nama_cluster'];
            $idJalan      = $firstAlloc['id_jalan'];
            $namaJalan    = $firstAlloc['nama_jalan'];
            $namaKonsumen = $firstAlloc['nama_konsumen'];
        } elseif ($kavlingCount > 1 && $firstAlloc !== null) {
            $firstLabel   = (string) ($firstAlloc['kavling_label'] ?: ('Kavling #' . $firstAlloc['id_kavling']));
            $kavlingLabel = $firstLabel . ' (+ ' . ($kavlingCount - 1) . ' kavling)';

            $uniqueClusters = [];
            $uniqueJalans   = [];
            $uniqueKonsumen = [];

            foreach ($allocations as $alloc) {
                if ($alloc['id_cluster'] !== null) {
                    $uniqueClusters[$alloc['id_cluster']] = $alloc['nama_cluster'];
                }
                if ($alloc['id_jalan'] !== null) {
                    $uniqueJalans[$alloc['id_jalan']] = $alloc['nama_jalan'];
                }
                if (! empty($alloc['nama_konsumen'])) {
                    $uniqueKonsumen[$alloc['nama_konsumen']] = true;
                }
            }

            if (count($uniqueClusters) === 1) {
                $idCluster   = (int) array_key_first($uniqueClusters);
                $namaCluster = $uniqueClusters[$idCluster];
            } elseif ($uniqueClusters !== []) {
                $clusterNames = array_values(array_filter($uniqueClusters));
                $namaCluster  = $clusterNames !== [] ? implode(', ', $clusterNames) : null;
            }

            if (count($uniqueJalans) === 1) {
                $idJalan   = (int) array_key_first($uniqueJalans);
                $namaJalan = $uniqueJalans[$idJalan];
            } elseif ($uniqueJalans !== []) {
                $jalanNames = array_values(array_filter($uniqueJalans));
                $namaJalan  = $jalanNames !== [] ? implode(', ', $jalanNames) : null;
            }

            $konsumenNames = array_keys($uniqueKonsumen);
            if (count($konsumenNames) === 1) {
                $namaKonsumen = $konsumenNames[0];
            } elseif (count($konsumenNames) > 1) {
                $namaKonsumen = $konsumenNames[0] . ' (+ ' . (count($konsumenNames) - 1) . ' lainnya)';
            }
        }

        // Bersihkan field proyek internal pada tiap elemen allocations agar payload rapi sesuai kontrak
        $publicAllocations = array_map(static fn (array $alloc): array => [
            'id_kavling'      => (int) $alloc['id_kavling'],
            'kavling_label'   => (string) $alloc['kavling_label'],
            'id_cluster'      => $alloc['id_cluster'],
            'nama_cluster'    => $alloc['nama_cluster'],
            'id_jalan'        => $alloc['id_jalan'],
            'nama_jalan'      => $alloc['nama_jalan'],
            'nama_konsumen'   => $alloc['nama_konsumen'],
            'nominal_alokasi' => round((float) $alloc['nominal_alokasi'], 2),
        ], $allocations);

        $tanggalSumber = $this->firstNonEmptyDate([
            $row['pengajuan_cair_tgl'] ?? null,
            $row['spp_tgl'] ?? null,
            $row['tanggal_jatuh_tempo'] ?? null,
            $row['tanggal_surat'] ?? null,
        ]);

        $nominal     = round((float) ($row['nominal'] ?? 0), 2);
        $nomorSurat  = $this->nullableString($row['nomor_surat'] ?? null);
        $beritaAcara = $this->nullableString($row['berita_acara'] ?? null);
        $namaSubkon  = $this->nullableString($row['nama_subkon'] ?? null);

        $referensiParts = array_values(array_filter([$nomorSurat, $beritaAcara], static fn (?string $v): bool => $v !== null));
        $referensi      = implode(' - ', $referensiParts);
        $itemLabel      = $beritaAcara !== null
            ? 'Pembayaran Subkon - ' . $beritaAcara
            : 'Pembayaran Subkon';

        return [
            // Field standar SourceAdapterInterface (kompatibel ProduksiSourceAdapter / SumberPembayaranService / CashOutService)
            'source_type'               => self::SOURCE_TYPE,
            'source_id'                 => (int) ($row['source_id'] ?? 0),
            'departemen_code'           => self::DEPARTMENT_CODE,
            'departemen_label'          => self::DEPARTMENT_LABEL,
            'department_code'           => self::DEPARTMENT_CODE,
            'department_label'          => self::DEPARTMENT_LABEL,
            'id_proyek'                 => $idProyek,
            'nama_proyek'               => $namaProyek,
            'id_cluster'                => $idCluster,
            'nama_cluster'              => $namaCluster,
            'id_jalan'                  => $idJalan,
            'nama_jalan'                => $namaJalan,
            'id_kavling'                => $idKavling,
            'kavling_label'             => $kavlingLabel,
            'nama_konsumen'             => $namaKonsumen,
            'tanggal'                   => $tanggalSumber,
            'tanggal_sumber'            => $tanggalSumber,
            'item_label'                => $itemLabel,
            'referensi'                 => $referensi,
            'nominal'                   => $nominal,
            'nominal_sumber'            => $nominal,
            'keterangan'                => $this->nullableString($row['keterangan'] ?? null),
            'created_by_name'           => $this->nullableString($row['created_by_name'] ?? null),
            'created_at'                => $this->nullableString($row['pengajuan_cair_created_at'] ?? ($row['contract_created_at'] ?? null)),

            // Field terstruktur khusus Subkon & Multi-Kavling
            'is_multi_kavling'          => $isMultiKavling,
            'kavling_count'             => $kavlingCount,
            'allocations'               => $publicAllocations,
            'penerima'                  => $namaSubkon,
            'nama_subkon'               => $namaSubkon,
            'id_subkon'                 => isset($row['id_subkon']) && $row['id_subkon'] !== null ? (int) $row['id_subkon'] : null,
            'id_cashout_subkon'         => (int) ($row['id_cashout_subkon'] ?? 0),
            'nomor_surat'               => $nomorSurat,
            'berita_acara'              => $beritaAcara,
            'spp_no'                    => $this->nullableString($row['spp_no'] ?? null),
            'spp_tgl'                   => $this->nullableDate($row['spp_tgl'] ?? null),
            'tanggal_jatuh_tempo'       => $this->nullableDate($row['tanggal_jatuh_tempo'] ?? null),
            'pengajuan_cair_tgl'        => $this->nullableDate($row['pengajuan_cair_tgl'] ?? null),
            'status_termin'             => (int) ($row['status_termin'] ?? 0),
            'status_kontrak'            => (int) ($row['status_kontrak'] ?? 0),
            'is_paid'                   => (int) ($row['is_paid'] ?? 0),
            'suggested_item_cashout_id' => $this->resolveSuggestedItemCashoutId(),
            'can_select_single_kavling' => ! $isMultiKavling,
        ];
    }

    /**
     * @param int[] $detailIds
     * @return array<int, array<int, array<string, mixed>>>
     */
    private function loadDetailAllocationsMap(array $detailIds): array
    {
        if ($detailIds === [] || ! $this->db->tableExists('cashout_subkon_detail_allocation')) {
            return [];
        }

        $builder = $this->db->table('cashout_subkon_detail_allocation a')
            ->select([
                'a.id_cashout_subkon_detail',
                'a.id_kavling',
                'a.nominal AS nominal_alokasi',
                'k.no_kavling',
                'j.id_jalan',
                'j.nama_jalan',
                'cl.id_cluster',
                'cl.nama_cluster',
                'cl.id_proyek',
                'p.nama_proyek',
            ])
            ->join('kavling k', 'k.id_kavling = a.id_kavling', 'left')
            ->join('jalan j', 'j.id_jalan = k.id_jalan', 'left')
            ->join('cluster cl', 'cl.id_cluster = j.id_cluster', 'left')
            ->join('proyek p', 'p.id_proyek = cl.id_proyek', 'left')
            ->whereIn('a.id_cashout_subkon_detail', $detailIds);

        if ($this->db->tableExists('mkdt') && $this->db->tableExists('konsumen')) {
            $builder
                ->select('kon.nama_konsumen')
                ->join('mkdt m', 'm.id_mkdt = k.id_mkdt', 'left')
                ->join('konsumen kon', 'kon.id_konsumen = m.id_konsumen', 'left');
        }

        $rows = $builder
            ->orderBy('a.id_cashout_subkon_detail', 'ASC')
            ->orderBy('a.id_kavling', 'ASC')
            ->get()
            ->getResultArray();

        $map = [];
        foreach ($rows as $row) {
            $detailId = (int) ($row['id_cashout_subkon_detail'] ?? 0);
            if ($detailId <= 0) {
                continue;
            }
            $map[$detailId][] = $this->normalizeKavlingAllocationRow($row, (float) ($row['nominal_alokasi'] ?? 0));
        }

        return $map;
    }

    /**
     * @param int[] $contractIds
     * @return array<int, array<int, array<string, mixed>>>
     */
    private function loadContractKavlingsMap(array $contractIds): array
    {
        if ($contractIds === [] || ! $this->db->tableExists('cashout_subkon_kavling')) {
            return [];
        }

        $builder = $this->db->table('cashout_subkon_kavling csk')
            ->select([
                'csk.id_cashout_subkon',
                'csk.id_kavling',
                'k.no_kavling',
                'j.id_jalan',
                'j.nama_jalan',
                'cl.id_cluster',
                'cl.nama_cluster',
                'cl.id_proyek',
                'p.nama_proyek',
            ])
            ->join('kavling k', 'k.id_kavling = csk.id_kavling', 'left')
            ->join('jalan j', 'j.id_jalan = k.id_jalan', 'left')
            ->join('cluster cl', 'cl.id_cluster = j.id_cluster', 'left')
            ->join('proyek p', 'p.id_proyek = cl.id_proyek', 'left')
            ->whereIn('csk.id_cashout_subkon', $contractIds);

        if ($this->db->tableExists('mkdt') && $this->db->tableExists('konsumen')) {
            $builder
                ->select('kon.nama_konsumen')
                ->join('mkdt m', 'm.id_mkdt = k.id_mkdt', 'left')
                ->join('konsumen kon', 'kon.id_konsumen = m.id_konsumen', 'left');
        }

        $rows = $builder
            ->orderBy('csk.id_cashout_subkon', 'ASC')
            ->orderBy('csk.id_kavling', 'ASC')
            ->get()
            ->getResultArray();

        $map  = [];
        $seen = [];
        foreach ($rows as $row) {
            $contractId = (int) ($row['id_cashout_subkon'] ?? 0);
            $kavlingId  = (int) ($row['id_kavling'] ?? 0);
            if ($contractId <= 0 || $kavlingId <= 0) {
                continue;
            }
            if (isset($seen[$contractId][$kavlingId])) {
                continue;
            }
            $seen[$contractId][$kavlingId] = true;
            $map[$contractId][]            = $row;
        }

        return $map;
    }

    /**
     * @param array<int, array<string, mixed>> $kavlingRows
     * @return array<int, array<string, mixed>>
     */
    private function buildFallbackEqualAllocations(array $kavlingRows, float $nominal): array
    {
        $count = count($kavlingRows);
        if ($count === 0) {
            return [];
        }

        $baseNominal    = round(floor(round($nominal * 100) / $count) / 100, 2);
        $allocatedSoFar = 0.0;
        $result         = [];

        for ($i = 0; $i < $count; $i++) {
            if ($i === $count - 1) {
                $rowNominal = round($nominal - $allocatedSoFar, 2);
            } else {
                $rowNominal     = $baseNominal;
                $allocatedSoFar = round($allocatedSoFar + $rowNominal, 2);
            }

            $result[] = $this->normalizeKavlingAllocationRow($kavlingRows[$i], $rowNominal);
        }

        return $result;
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function normalizeKavlingAllocationRow(array $row, float $nominalAlokasi): array
    {
        $namaJalan = trim((string) ($row['nama_jalan'] ?? ''));
        $noKavling = trim((string) ($row['no_kavling'] ?? ''));

        if ($namaJalan !== '' && $noKavling !== '') {
            $kavlingLabel = "{$namaJalan} No {$noKavling}";
        } elseif ($namaJalan !== '') {
            $kavlingLabel = $namaJalan;
        } elseif ($noKavling !== '') {
            $kavlingLabel = "No {$noKavling}";
        } else {
            $kavlingLabel = '';
        }

        return [
            'id_kavling'      => (int) ($row['id_kavling'] ?? 0),
            'kavling_label'   => $kavlingLabel,
            'id_cluster'      => isset($row['id_cluster']) && $row['id_cluster'] !== null ? (int) $row['id_cluster'] : null,
            'nama_cluster'    => $this->nullableString($row['nama_cluster'] ?? null),
            'id_jalan'        => isset($row['id_jalan']) && $row['id_jalan'] !== null ? (int) $row['id_jalan'] : null,
            'nama_jalan'      => $this->nullableString($namaJalan),
            'id_proyek'       => isset($row['id_proyek']) && $row['id_proyek'] !== null ? (int) $row['id_proyek'] : null,
            'nama_proyek'     => $this->nullableString($row['nama_proyek'] ?? null),
            'nama_konsumen'   => $this->nullableString($row['nama_konsumen'] ?? null),
            'nominal_alokasi' => round($nominalAlokasi, 2),
        ];
    }

    private function resolveSuggestedItemCashoutId(): ?int
    {
        if ($this->suggestedItemLoaded) {
            return $this->suggestedItemCashoutId;
        }

        $this->suggestedItemLoaded = true;
        if (! $this->db->tableExists('list_cashout')) {
            return null;
        }

        $row = $this->db->table('list_cashout')
            ->select('id')
            ->where("LOWER(TRIM(item)) = 'pembayaran subkon'", null, false)
            ->where('deleted_at', null)
            ->orderBy('id', 'ASC')
            ->get()
            ->getRowArray();

        $this->suggestedItemCashoutId = $row && isset($row['id']) ? (int) $row['id'] : null;

        return $this->suggestedItemCashoutId;
    }

    private function buildDateExpression(): string
    {
        $isSqlite = strtolower((string) ($this->db->DBDriver ?? '')) === 'sqlite3';

        if ($isSqlite) {
            return "COALESCE(NULLIF(csd.pengajuan_cair_tgl, ''), NULLIF(csd.spp_tgl, ''), NULLIF(csd.tanggal_jatuh_tempo, ''), NULLIF(cs.tanggal_surat, ''))";
        }

        return 'COALESCE(csd.pengajuan_cair_tgl, csd.spp_tgl, csd.tanggal_jatuh_tempo, cs.tanggal_surat)';
    }

    private function hasRequiredTables(): bool
    {
        return $this->db->tableExists('cashout_subkon_detail')
            && $this->db->tableExists('cashout_subkon')
            && $this->db->tableExists('subkon')
            && $this->db->tableExists('cashout_subkon_kavling');
    }

    /**
     * @param array<int, mixed> $candidates
     */
    private function firstNonEmptyDate(array $candidates): ?string
    {
        foreach ($candidates as $candidate) {
            $normalized = $this->nullableDate($candidate);
            if ($normalized !== null) {
                return $normalized;
            }
        }

        return null;
    }

    private function nullableDate(mixed $value): ?string
    {
        $str = $this->nullableString($value);
        if ($str === null || $str === '0000-00-00') {
            return null;
        }

        return $str;
    }

    private function nullableString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $str = trim((string) $value);

        return $str === '' ? null : $str;
    }
}
