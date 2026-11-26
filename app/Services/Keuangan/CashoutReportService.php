<?php

namespace App\Services\Keuangan;

use App\Repositories\Keuangan\CashoutReportRepository;
use App\Repositories\Keuangan\CashOutRepository;
use App\Repositories\Keuangan\CoaRepository;
use App\Services\FileAccessService;
use App\Services\Keuangan\SumberPembayaran\SumberPembayaranService;
use App\Services\Proyek\ActiveProyekService;
use App\Services\Settings\MenuAccessService;
use CodeIgniter\Database\BaseConnection;

class CashoutReportService
{
    private const MENU_URL = 'keuangan/laporan-cashout';

    private BaseConnection $db;
    private CashoutReportRepository $reportRepo;
    private CoaRepository $coaRepo;
    private CashOutRepository $cashoutRepo;
    private SumberPembayaranService $sumberService;
    private ?ActiveProyekService $activeProyekService;
    private ?FileAccessService $fileAccessService;
    private ?MenuAccessService $menuAccessService = null;

    public function __construct(
        ?CashoutReportRepository $reportRepo = null,
        ?CoaRepository $coaRepo = null,
        ?CashOutRepository $cashoutRepo = null,
        ?SumberPembayaranService $sumberService = null,
        ?ActiveProyekService $activeProyekService = null,
        ?BaseConnection $db = null,
        ?FileAccessService $fileAccessService = null
    ) {
        $this->db                  = $db ?? $reportRepo?->getDb() ?? \Config\Database::connect();
        $this->reportRepo          = $reportRepo ?? new CashoutReportRepository($this->db);
        $this->coaRepo             = $coaRepo ?? new CoaRepository($this->db);
        $this->cashoutRepo         = $cashoutRepo ?? new CashOutRepository($this->db);
        $this->sumberService       = $sumberService ?? new SumberPembayaranService([], null, $activeProyekService, $this->db);
        $this->activeProyekService = $activeProyekService;
        $this->fileAccessService   = $fileAccessService;
    }

    public function getMetaPayload(?int $idProyek = null): array
    {
        $proyekRows = $this->coaRepo->getProyekList();
        $proyekList = array_map(static fn (object $row): array => [
            'id_proyek'     => (int) $row->id_proyek,
            'nama_proyek'   => (string) ($row->nama_proyek ?? ''),
            'kode_keuangan' => (string) ($row->kode_keuangan ?? ''),
        ], $proyekRows);

        $activeProject = null;
        if ($idProyek !== null && $idProyek > 0) {
            foreach ($proyekList as $item) {
                if ($item['id_proyek'] === $idProyek) {
                    $activeProject = [
                        'id'   => $item['id_proyek'],
                        'name' => $item['nama_proyek'],
                    ];
                    break;
                }
            }
        }

        if ($activeProject === null) {
            $activeObj = $this->getActiveProyekService()->resolveAndGet();
            if ($activeObj) {
                $activeProject = [
                    'id'   => (int) $activeObj->id_proyek,
                    'name' => (string) ($activeObj->nama_proyek ?? ''),
                ];
            }
        }

        $effectiveProyekId = (int) ($activeProject['id'] ?? 0);

        $leafRows   = $effectiveProyekId > 0 ? $this->coaRepo->getActiveLeafOptions($effectiveProyekId) : [];
        $coaOptions = array_map(static fn (object $row): array => [
            'id'               => (int) $row->id,
            'id_proyek'        => (int) $row->id_proyek,
            'no_akun'          => (string) $row->no_akun,
            'nama_akun'        => (string) $row->nama_akun,
            'tipe_akun'        => $row->tipe_akun !== null ? (string) $row->tipe_akun : null,
            'parent_id'        => $row->parent_id !== null ? (int) $row->parent_id : null,
            'parent_no_akun'   => isset($row->parent_no_akun) && $row->parent_no_akun !== null ? (string) $row->parent_no_akun : null,
            'parent_nama_akun' => isset($row->parent_nama_akun) && $row->parent_nama_akun !== null ? (string) $row->parent_nama_akun : null,
            'level'            => (int) ($row->level ?? 0),
        ], $leafRows);

        $clusterJalan = $this->cashoutRepo->getClusterJalanOptions($effectiveProyekId);
        $sumberMeta   = $this->sumberService->getMetaPayload($effectiveProyekId > 0 ? $effectiveProyekId : null);

        $userId           = function_exists('user_id') ? (int) (user_id() ?? 0) : 0;
        $canView          = false;
        $canCreateCashout = false;
        if ($userId > 0) {
            $menuAccess       = $this->getMenuAccessService();
            $isAdmin          = in_array(1, $menuAccess->getUserGroupIds($userId), true);
            $canView          = $isAdmin || $menuAccess->canAccessUrl($userId, self::MENU_URL);
            $canCreateCashout = $isAdmin || $menuAccess->canAccessUrl($userId, 'keuangan/cashout');
        }

        return [
            'active_project'  => $activeProject,
            'proyek_list'     => $proyekList,
            'coa_options'     => $coaOptions,
            'cluster_options' => $clusterJalan['clusters'],
            'jalan_options'   => $clusterJalan['jalan'],
            'departemen_list' => $sumberMeta['departemen_list'] ?? [],
            'target_type_options' => [
                ['value' => 'all', 'label' => 'Semua Target'],
                ['value' => 'kavling', 'label' => 'Per Kavling'],
                ['value' => 'umum', 'label' => 'Biaya Umum Proyek'],
            ],
            'belum_dicashout_status_options' => [
                ['value' => 'belum_tuntas', 'label' => 'Belum Tuntas (Belum & Sebagian)'],
                ['value' => 'belum_dicashout', 'label' => 'Belum Dicashout'],
                ['value' => 'sebagian', 'label' => 'Sebagian'],
                ['value' => 'all', 'label' => 'Semua Status'],
            ],
            'permissions' => [
                'can_view'           => $canView,
                'can_create_cashout' => $canCreateCashout,
                'can_export'         => $canView,
            ],
        ];
    }

    public function getPerCoaReport(array $filters = []): array
    {
        $normalizedFilters = [
            'id_proyek'   => isset($filters['id_proyek']) && $filters['id_proyek'] !== '' ? (int) $filters['id_proyek'] : null,
            'date_from'   => trim((string) ($filters['date_from'] ?? '')),
            'date_to'     => trim((string) ($filters['date_to'] ?? '')),
            'id_cluster'  => isset($filters['id_cluster']) && $filters['id_cluster'] !== '' ? (int) $filters['id_cluster'] : null,
            'id_jalan'    => isset($filters['id_jalan']) && $filters['id_jalan'] !== '' ? (int) $filters['id_jalan'] : null,
            'target_type' => $this->normalizeTargetType($filters['target_type'] ?? 'all'),
            'id_coa'      => $filters['id_coa'] ?? null,
        ];

        $rows = $this->reportRepo->getSummaryPerCoa($normalizedFilters);

        $totalTransaksi = 0;
        $totalKavling   = 0.0;
        $totalUmum      = 0.0;
        $grandTotal     = 0.0;

        foreach ($rows as $row) {
            $totalTransaksi += (int) ($row['transaksi_count'] ?? 0);
            $totalKavling    = round($totalKavling + (float) ($row['kavling_nominal'] ?? 0), 2);
            $totalUmum       = round($totalUmum + (float) ($row['umum_nominal'] ?? 0), 2);
            $grandTotal      = round($grandTotal + (float) ($row['total_nominal'] ?? 0), 2);
        }

        return [
            'rows'    => $rows,
            'summary' => [
                'coa_count'       => count($rows),
                'total_transaksi' => $totalTransaksi,
                'total_kavling'   => $totalKavling,
                'total_umum'      => $totalUmum,
                'grand_total'     => $grandTotal,
            ],
        ];
    }

    public function getKavlingVsUmumReport(array $filters = []): array
    {
        $normalizedFilters = [
            'id_proyek'  => isset($filters['id_proyek']) && $filters['id_proyek'] !== '' ? (int) $filters['id_proyek'] : null,
            'date_from'  => trim((string) ($filters['date_from'] ?? '')),
            'date_to'    => trim((string) ($filters['date_to'] ?? '')),
            'id_cluster' => isset($filters['id_cluster']) && $filters['id_cluster'] !== '' ? (int) $filters['id_cluster'] : null,
            'id_jalan'   => isset($filters['id_jalan']) && $filters['id_jalan'] !== '' ? (int) $filters['id_jalan'] : null,
            'search'     => trim((string) ($filters['search'] ?? '')),
        ];

        $kavlingRows = $this->reportRepo->getKavlingRecap($normalizedFilters);
        $umumRows    = $this->reportRepo->getUmumList($normalizedFilters);
        $ledgerTotal = $this->reportRepo->getLedgerCashoutTotal($normalizedFilters);

        $totalKavling = 0.0;
        foreach ($kavlingRows as $row) {
            $totalKavling = round($totalKavling + (float) ($row['total_nominal'] ?? 0), 2);
        }

        $totalUmum = 0.0;
        foreach ($umumRows as $row) {
            $totalUmum = round($totalUmum + (float) ($row['nominal'] ?? 0), 2);
        }

        $grandTotal    = round($totalKavling + $totalUmum, 2);
        $ledgerSelisih = round($grandTotal - $ledgerTotal, 2);

        $persenKavling = $grandTotal > 0 ? round(($totalKavling / $grandTotal) * 100, 2) : 0.0;
        $persenUmum    = $grandTotal > 0 ? round(($totalUmum / $grandTotal) * 100, 2) : 0.0;

        return [
            'kavling_rows' => $kavlingRows,
            'umum_rows'    => $umumRows,
            'summary'      => [
                'kavling_count'        => count($kavlingRows),
                'total_kavling'        => $totalKavling,
                'umum_count'           => count($umumRows),
                'total_umum'           => $totalUmum,
                'grand_total'          => $grandTotal,
                'ledger_cashout_total' => $ledgerTotal,
                'ledger_selisih'       => $ledgerSelisih,
                'persen_kavling'       => $persenKavling,
                'persen_umum'          => $persenUmum,
            ],
        ];
    }

    public function getBelumDicashoutReport(array $filters = []): array
    {
        $rawMode = strtolower(trim((string) (
            $filters['status_mode']
            ?? $filters['status_cashout']
            ?? $filters['status']
            ?? 'belum_tuntas'
        )));

        $mode = in_array($rawMode, ['belum_tuntas', 'belum_dicashout', 'sebagian', 'all'], true)
            ? $rawMode
            : 'belum_tuntas';

        $delegateFilters = [
            'id_proyek'   => isset($filters['id_proyek']) && $filters['id_proyek'] !== '' ? (int) $filters['id_proyek'] : null,
            'id_cluster'  => isset($filters['id_cluster']) && $filters['id_cluster'] !== '' ? (int) $filters['id_cluster'] : null,
            'id_jalan'    => isset($filters['id_jalan']) && $filters['id_jalan'] !== '' ? (int) $filters['id_jalan'] : null,
            'departemen'  => trim((string) ($filters['departemen'] ?? '')),
            'source_type' => trim((string) ($filters['source_type'] ?? '')),
            'date_from'   => trim((string) ($filters['date_from'] ?? '')),
            'date_to'     => trim((string) ($filters['date_to'] ?? '')),
            'search'      => trim((string) ($filters['search'] ?? '')),
        ];

        if ($mode === 'belum_dicashout' || $mode === 'sebagian') {
            $delegateFilters['status_cashout'] = $mode;
        }

        $result = $this->sumberService->listSources($delegateFilters);
        $rows   = $result['rows'] ?? [];

        if ($mode === 'belum_tuntas') {
            $rows = array_values(array_filter(
                $rows,
                static fn (array $row): bool => in_array(
                    (string) ($row['status_cashout'] ?? ''),
                    ['belum_dicashout', 'sebagian'],
                    true
                )
            ));
        }

        $totalNominal  = 0.0;
        $totalCovered  = 0.0;
        $totalSisa     = 0.0;
        $belumCount    = 0;
        $sebagianCount = 0;
        $sudahCount    = 0;

        foreach ($rows as $row) {
            $totalNominal = round($totalNominal + (float) ($row['nominal'] ?? 0), 2);
            $totalCovered = round($totalCovered + (float) ($row['nominal_covered'] ?? 0), 2);
            $totalSisa    = round($totalSisa + (float) ($row['nominal_sisa'] ?? 0), 2);

            switch ((string) ($row['status_cashout'] ?? '')) {
                case 'belum_dicashout':
                    $belumCount++;
                    break;
                case 'sebagian':
                    $sebagianCount++;
                    break;
                case 'sudah_dicashout':
                    $sudahCount++;
                    break;
            }
        }

        return [
            'rows'    => $rows,
            'summary' => [
                'status_mode'    => $mode,
                'total_count'    => count($rows),
                'total_nominal'  => $totalNominal,
                'total_covered'  => $totalCovered,
                'total_sisa'     => $totalSisa,
                'belum_count'    => $belumCount,
                'sebagian_count' => $sebagianCount,
                'sudah_count'    => $sudahCount,
            ],
        ];
    }

    public function getTransaksiListPaginated(array $filters = [], int $page = 1, int $perPage = 10, ?int $actorId = null): array
    {
        $normalizedFilters = [
            'id_proyek'   => isset($filters['id_proyek']) && $filters['id_proyek'] !== '' ? (int) $filters['id_proyek'] : null,
            'date_from'   => trim((string) ($filters['date_from'] ?? '')),
            'date_to'     => trim((string) ($filters['date_to'] ?? '')),
            'id_cluster'  => isset($filters['id_cluster']) && $filters['id_cluster'] !== '' ? (int) $filters['id_cluster'] : null,
            'id_jalan'    => isset($filters['id_jalan']) && $filters['id_jalan'] !== '' ? (int) $filters['id_jalan'] : null,
            'target_type' => $this->normalizeTargetType($filters['target_type'] ?? 'all'),
            'id_coa'      => $filters['id_coa'] ?? null,
            'id_kavling'  => isset($filters['id_kavling']) && $filters['id_kavling'] !== '' ? (int) $filters['id_kavling'] : null,
            'search'      => trim((string) ($filters['search'] ?? '')),
        ];

        $result = $this->reportRepo->getTransaksiListPaginated($normalizedFilters, $page, $perPage);
        $rows   = $result['rows'] ?? [];

        if ($rows !== []) {
            foreach ($rows as &$row) {
                $idCashout = (int) ($row['id_cashout'] ?? 0);
                if (! empty($row['has_lampiran']) && $idCashout > 0) {
                    $row['lampiran_access_url'] = $this->buildSignedLampiranUrl($idCashout, false, $actorId);
                } else {
                    $row['lampiran_access_url'] = null;
                }
            }
            unset($row);
            $result['rows'] = $rows;
        }

        return $result;
    }

    private function buildSignedLampiranUrl(int $idCashout, bool $download = false, ?int $actorId = null): string
    {
        if (! function_exists('site_url')) {
            helper('url');
        }

        return $this->getFileAccessService()->signedUrl('cashout_lampiran', $idCashout, 3600, null, $download, $actorId);
    }

    private function normalizeTargetType(mixed $value): string
    {
        $val = strtolower(trim((string) $value));

        return in_array($val, ['all', 'kavling', 'umum'], true) ? $val : 'all';
    }

    private function getActiveProyekService(): ActiveProyekService
    {
        if ($this->activeProyekService === null) {
            $this->activeProyekService = new ActiveProyekService();
        }

        return $this->activeProyekService;
    }

    private function getFileAccessService(): FileAccessService
    {
        if ($this->fileAccessService === null) {
            $this->fileAccessService = new FileAccessService();
        }

        return $this->fileAccessService;
    }

    private function getMenuAccessService(): MenuAccessService
    {
        if ($this->menuAccessService === null) {
            $this->menuAccessService = new MenuAccessService();
        }

        return $this->menuAccessService;
    }
}
