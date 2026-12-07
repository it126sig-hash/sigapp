<?php

namespace App\Services\Keuangan\SumberPembayaran;

use App\Repositories\Keuangan\CashoutSourceRepository;
use App\Services\Proyek\ActiveProyekService;
use App\Services\Settings\MenuAccessService;
use CodeIgniter\Database\BaseConnection;
use InvalidArgumentException;

class SumberPembayaranService
{
    private const EPSILON_COVERED  = 0.004;
    private const EPSILON_MISMATCH = 0.009;

    /** @var array<string, SourceAdapterInterface> */
    private array $adapters = [];

    private CashoutSourceRepository $sourceRepo;
    private ?ActiveProyekService $activeProyekService;
    private BaseConnection $db;
    private ?MenuAccessService $menuAccessService = null;

    /**
     * @param SourceAdapterInterface[] $adapters
     */
    public function __construct(
        array $adapters = [],
        ?CashoutSourceRepository $sourceRepo = null,
        ?ActiveProyekService $activeProyekService = null,
        ?BaseConnection $db = null
    ) {
        $this->db                  = $db ?? $sourceRepo?->getDb() ?? \Config\Database::connect();
        $this->sourceRepo          = $sourceRepo ?? new CashoutSourceRepository($this->db);
        $this->activeProyekService = $activeProyekService;

        if ($adapters === []) {
            $adapters = [
                new ProduksiSourceAdapter($this->db),
                new SubkonSourceAdapter($this->db),
                new PajakSourceAdapter($this->db, PajakSourceAdapter::SOURCE_TYPE_PPH42),
                new PajakSourceAdapter($this->db, PajakSourceAdapter::SOURCE_TYPE_PPN),
            ];
        }

        foreach ($adapters as $adapter) {
            if (! $adapter instanceof SourceAdapterInterface) {
                throw new InvalidArgumentException('Adapter harus mengimplementasikan SourceAdapterInterface.');
            }
            $this->adapters[$adapter->getSourceType()] = $adapter;
        }
    }

    public function getAdapter(string $sourceType): ?SourceAdapterInterface
    {
        return $this->adapters[trim($sourceType)] ?? null;
    }

    public function getMetaPayload(?int $idProyek = null): array
    {
        $proyekRows = $this->db->table('proyek')
            ->select('id_proyek, nama_proyek, kode_keuangan')
            ->where('deleted_at', null)
            ->orderBy('order_by', 'ASC')
            ->orderBy('id_proyek', 'ASC')
            ->get()
            ->getResult();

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
        $clusterOptions    = [];
        $jalanOptions      = [];

        if ($effectiveProyekId > 0) {
            $clusters = $this->db->table('cluster')
                ->select('id_cluster, nama_cluster, id_proyek')
                ->where('id_proyek', $effectiveProyekId)
                ->where('deleted_at', null)
                ->orderBy('nama_cluster', 'ASC')
                ->get()
                ->getResultArray();

            $jalan = $this->db->table('jalan j')
                ->select('j.id_jalan, j.id_cluster, j.nama_jalan')
                ->join('cluster cl', 'cl.id_cluster = j.id_cluster')
                ->where('cl.id_proyek', $effectiveProyekId)
                ->where('cl.deleted_at', null)
                ->where('j.deleted_at', null)
                ->orderBy('j.nama_jalan', 'ASC')
                ->get()
                ->getResultArray();

            $clusterOptions = array_map(static fn (array $r): array => [
                'id_cluster'   => (int) $r['id_cluster'],
                'nama_cluster' => (string) ($r['nama_cluster'] ?? ''),
                'id_proyek'    => (int) $r['id_proyek'],
            ], $clusters);

            $jalanOptions = array_map(static fn (array $r): array => [
                'id_jalan'   => (int) $r['id_jalan'],
                'id_cluster' => (int) $r['id_cluster'],
                'nama_jalan' => (string) ($r['nama_jalan'] ?? ''),
            ], $jalan);
        }

        $departemenMap  = [];
        $sourceTypeList = [];
        foreach ($this->adapters as $adapter) {
            $deptCode   = $adapter->getDepartmentCode();
            $deptLabel  = $adapter->getDepartmentLabel();
            $sourceType = $adapter->getSourceType();

            if (! isset($departemenMap[$deptCode])) {
                $departemenMap[$deptCode] = [
                    'code'         => $deptCode,
                    'label'        => $deptLabel,
                    'source_type'  => $sourceType,
                    'source_types' => [$sourceType],
                ];
            } else {
                $departemenMap[$deptCode]['source_types'][] = $sourceType;
            }

            $sourceLabel = method_exists($adapter, 'getSourceLabel')
                ? (string) $adapter->getSourceLabel()
                : $deptLabel;

            $sourceTypeList[] = [
                'source_type'      => $sourceType,
                'label'            => $sourceLabel,
                'departemen_code'  => $deptCode,
                'departemen_label' => $deptLabel,
            ];
        }
        $departemenList = array_values($departemenMap);

        $statusOptions = [
            ['value' => 'belum_dicashout', 'label' => 'Belum Dicashout'],
            ['value' => 'sebagian', 'label' => 'Sebagian'],
            ['value' => 'sudah_dicashout', 'label' => 'Sudah Dicashout'],
        ];

        $userId = function_exists('user_id') ? (int) (user_id() ?? 0) : 0;
        $canView = false;
        $canCreateCashout = false;
        if ($userId > 0) {
            $menuAccess = $this->getMenuAccessService();
            $isAdmin    = in_array(1, $menuAccess->getUserGroupIds($userId), true);
            $canView    = $isAdmin
                || $menuAccess->canAccessUrl($userId, 'keuangan/sumber-pembayaran')
                || $menuAccess->canAccessUrl($userId, 'keuangan/cashout')
                || $menuAccess->canAccessUrl($userId, 'keuangan/laporan-cashout');
            $canCreateCashout = $isAdmin || $menuAccess->canAccessUrl($userId, 'keuangan/cashout');
        }

        return [
            'active_project'   => $activeProject,
            'proyek_list'      => $proyekList,
            'cluster_options'  => $clusterOptions,
            'jalan_options'    => $jalanOptions,
            'departemen_list'  => $departemenList,
            'source_type_list' => $sourceTypeList,
            'status_options'   => $statusOptions,
            'permissions'      => [
                'can_view'           => $canView,
                'can_create_cashout' => $canCreateCashout,
            ],
        ];
    }

    public function listSources(array $filters = []): array
    {
        $filterSourceType = trim((string) ($filters['source_type'] ?? ''));
        $filterDepartemen = strtolower(trim((string) ($filters['departemen'] ?? '')));
        $filterStatus     = trim((string) ($filters['status_cashout'] ?? ''));

        $rows = [];

        foreach ($this->adapters as $adapter) {
            if ($filterSourceType !== '' && $adapter->getSourceType() !== $filterSourceType) {
                continue;
            }
            if ($filterDepartemen !== ''
                && strtolower($adapter->getDepartmentCode()) !== $filterDepartemen
                && strtolower($adapter->getSourceType()) !== $filterDepartemen
            ) {
                continue;
            }

            $rawRows = $adapter->fetchList($filters);
            if ($rawRows === []) {
                continue;
            }

            $sourceIds  = array_map(static fn (array $item): int => (int) ($item['source_id'] ?? 0), $rawRows);
            $coveredMap = $this->sourceRepo->getCoveredSummaryBySources($adapter->getSourceType(), $sourceIds);

            foreach ($rawRows as $rawRow) {
                $sourceId = (int) ($rawRow['source_id'] ?? 0);
                $enriched = $this->enrichRow($rawRow, $coveredMap[$sourceId] ?? null);

                if ($filterStatus !== '' && $enriched['status_cashout'] !== $filterStatus) {
                    continue;
                }

                $rows[] = $enriched;
            }
        }

        usort($rows, static function (array $a, array $b): int {
            $tglA = (string) ($a['tanggal'] ?? '');
            $tglB = (string) ($b['tanggal'] ?? '');
            if ($tglA !== $tglB) {
                return strcmp($tglB, $tglA);
            }

            return ((int) ($b['source_id'] ?? 0)) <=> ((int) ($a['source_id'] ?? 0));
        });

        $totalNominal = 0.0;
        $totalCovered = 0.0;
        $totalSisa    = 0.0;
        $belumCount   = 0;
        $sebagianCount = 0;
        $sudahCount   = 0;

        foreach ($rows as $row) {
            $totalNominal = round($totalNominal + (float) $row['nominal'], 2);
            $totalCovered = round($totalCovered + (float) $row['nominal_covered'], 2);
            $totalSisa    = round($totalSisa + (float) $row['nominal_sisa'], 2);

            switch ($row['status_cashout']) {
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

        $summary = [
            'total_count'    => count($rows),
            'total_nominal'  => $totalNominal,
            'total_covered'  => $totalCovered,
            'total_sisa'     => $totalSisa,
            'belum_count'    => $belumCount,
            'sebagian_count' => $sebagianCount,
            'sudah_count'    => $sudahCount,
        ];

        $hasPage     = array_key_exists('page', $filters) && $filters['page'] !== '' && $filters['page'] !== null;
        $hasPerPage  = array_key_exists('per_page', $filters) && $filters['per_page'] !== '' && $filters['per_page'] !== null;
        $isPaginated = $hasPage || $hasPerPage;

        if (! $isPaginated) {
            return [
                'rows'    => $rows,
                'summary' => $summary,
            ];
        }

        $totalItems  = count($rows);
        $page        = $hasPage ? max(1, (int) $filters['page']) : 1;
        $perPage     = $hasPerPage ? max(1, min(200, (int) $filters['per_page'])) : 25;
        $totalPages  = $totalItems > 0 ? (int) ceil($totalItems / $perPage) : 0;
        $offset      = ($page - 1) * $perPage;
        $pagedRows   = array_slice($rows, $offset, $perPage);
        $countOnPage = count($pagedRows);
        $from        = $countOnPage > 0 ? ($offset + 1) : 0;
        $to          = $countOnPage > 0 ? ($offset + $countOnPage) : 0;

        $pagination = [
            'page'        => $page,
            'per_page'    => $perPage,
            'total'       => $totalItems,
            'total_items' => $totalItems,
            'total_pages' => $totalPages,
            'from'        => $from,
            'to'          => $to,
        ];

        return [
            'rows'       => $pagedRows,
            'summary'    => $summary,
            'pagination' => $pagination,
            'meta'       => $pagination,
        ];
    }

    public function getSourceDetail(string $sourceType, int $sourceId): ?array
    {
        $adapter = $this->getAdapter($sourceType);
        if (! $adapter || $sourceId <= 0) {
            return null;
        }

        $row = $adapter->findOne($sourceId);
        if (! $row) {
            return null;
        }

        $coveredMap = $this->sourceRepo->getCoveredSummaryBySources($adapter->getSourceType(), [$sourceId]);

        return $this->enrichRow($row, $coveredMap[$sourceId] ?? null);
    }

    public function hasActiveCashoutLink(string $sourceType, int $sourceId): bool
    {
        return $this->sourceRepo->hasActiveLinks($sourceType, $sourceId);
    }

    private function enrichRow(array $row, ?array $coveredSummary): array
    {
        $nominal        = round((float) ($row['nominal'] ?? 0), 2);
        $nominalCovered = round((float) ($coveredSummary['total_covered'] ?? 0), 2);
        $nominalSisa    = max(0.0, round($nominal - $nominalCovered, 2));

        if ($nominalCovered <= self::EPSILON_COVERED) {
            $statusCashout = 'belum_dicashout';
        } elseif ($nominalSisa > self::EPSILON_COVERED) {
            $statusCashout = 'sebagian';
        } else {
            $statusCashout = 'sudah_dicashout';
        }

        $linkedCashouts      = $coveredSummary['linked_cashouts'] ?? [];
        $hasSnapshotMismatch = false;
        foreach ($linkedCashouts as $link) {
            if (abs((float) ($link['nominal_snapshot'] ?? 0) - $nominal) > self::EPSILON_MISMATCH) {
                $hasSnapshotMismatch = true;
                break;
            }
        }

        $row['nominal']               = $nominal;
        $row['nominal_covered']       = $nominalCovered;
        $row['nominal_sisa']          = $nominalSisa;
        $row['status_cashout']        = $statusCashout;
        $row['has_snapshot_mismatch'] = $hasSnapshotMismatch;
        $row['linked_cashouts']       = $linkedCashouts;

        $isMultiKavling = (bool) ($row['is_multi_kavling'] ?? false);
        $row['is_multi_kavling'] = $isMultiKavling;
        $row['can_select_single_kavling'] = array_key_exists('can_select_single_kavling', $row)
            ? (bool) $row['can_select_single_kavling']
            : ! $isMultiKavling;

        if (! isset($row['prefill_url']) || $row['prefill_url'] === '') {
            $row['prefill_url'] = $this->buildPrefillUrl(
                (string) ($row['source_type'] ?? ''),
                (int) ($row['source_id'] ?? 0),
                isset($row['id_proyek']) && $row['id_proyek'] !== null ? (int) $row['id_proyek'] : null
            );
        }

        return $row;
    }

    private function buildPrefillUrl(string $sourceType, int $sourceId, ?int $idProyek = null): ?string
    {
        $sourceType = trim($sourceType);
        if ($sourceType === '' || $sourceId <= 0) {
            return null;
        }

        if (! function_exists('site_url')) {
            helper('url');
        }

        $url = site_url('keuangan/cashout') . '?prefill_sources=' . rawurlencode($sourceType . ':' . $sourceId);
        if ($idProyek !== null && $idProyek > 0) {
            $url .= '&id_proyek=' . $idProyek;
        }

        return $url;
    }

    private function getActiveProyekService(): ActiveProyekService
    {
        if ($this->activeProyekService === null) {
            $this->activeProyekService = new ActiveProyekService();
        }

        return $this->activeProyekService;
    }

    private function getMenuAccessService(): MenuAccessService
    {
        if ($this->menuAccessService === null) {
            $this->menuAccessService = new MenuAccessService();
        }

        return $this->menuAccessService;
    }
}
