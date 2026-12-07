<?php

namespace App\Services\Keuangan;

use App\Models\CashoutSubkonDetailModel;
use App\Models\CashoutSubkonModel;
use App\Repositories\Keuangan\CashoutAlokasiRepository;
use App\Repositories\Keuangan\CashOutRepository;
use App\Repositories\Keuangan\CashoutSourceRepository;
use App\Repositories\Keuangan\CoaRepository;
use App\Services\FileAccessService;
use App\Services\Keuangan\Cashout\CashoutSubkonService;
use App\Services\Keuangan\SumberPembayaran\PajakSourceAdapter;
use App\Services\Keuangan\SumberPembayaran\SubkonSourceAdapter;
use App\Services\Keuangan\SumberPembayaran\SumberPembayaranService;
use App\Services\Mkdt\KonsumenService;
use App\Services\Notifikasi\NotifikasiService;
use App\Services\Proyek\ActiveProyekService;
use App\Services\Settings\MenuAccessService;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\HTTP\Files\UploadedFile;
use Throwable;

class CashOutService
{
    private const MAX_LAMPIRAN_BYTES = 10485760; // 10 MB
    private const ALLOWED_LAMPIRAN_EXTS = ['pdf', 'jpg', 'jpeg', 'png', 'webp'];
    private const FLOAT_EPSILON = 0.005;

    protected CashOutRepository $repo;
    protected ?KonsumenService $konsumenService;
    protected BaseConnection $db;
    protected ?NotifikasiService $notif;
    protected CashoutAlokasiRepository $alokasiRepo;
    protected CashoutSourceRepository $sourceRepo;
    protected CoaRepository $coaRepo;
    protected FinanceLedgerService $ledgerService;
    protected SumberPembayaranService $sumberService;
    protected ?FileAccessService $fileAccessService;
    protected ?ActiveProyekService $activeProyekService;
    protected ?MenuAccessService $menuAccessService = null;
    protected ?CashoutSubkonService $cashoutSubkonService = null;
    private bool $hasCustomKonsumenService;

    public function __construct(
        ?CashOutRepository $repo = null,
        ?KonsumenService $konsumenService = null,
        ?BaseConnection $db = null,
        ?NotifikasiService $notif = null,
        ?CashoutAlokasiRepository $alokasiRepo = null,
        ?CashoutSourceRepository $sourceRepo = null,
        ?CoaRepository $coaRepo = null,
        ?FinanceLedgerService $ledgerService = null,
        ?SumberPembayaranService $sumberService = null,
        ?FileAccessService $fileAccessService = null,
        ?ActiveProyekService $activeProyekService = null,
        ?CashoutSubkonService $cashoutSubkonService = null
    ) {
        $this->db                       = $db ?? $repo?->getDb() ?? \Config\Database::connect();
        $this->repo                     = $repo ?? new CashOutRepository($this->db);
        $this->hasCustomKonsumenService = $konsumenService !== null;
        $this->konsumenService          = $konsumenService;
        $this->notif                    = $notif;
        $this->alokasiRepo              = $alokasiRepo ?? new CashoutAlokasiRepository($this->db);
        $this->sourceRepo               = $sourceRepo ?? new CashoutSourceRepository($this->db);
        $this->coaRepo                  = $coaRepo ?? new CoaRepository($this->db);
        $this->ledgerService            = $ledgerService ?? new FinanceLedgerService($this->db);
        $this->sumberService            = $sumberService ?? new SumberPembayaranService([], $this->sourceRepo, $activeProyekService, $this->db);
        $this->fileAccessService        = $fileAccessService;
        $this->activeProyekService      = $activeProyekService;
        $this->cashoutSubkonService     = $cashoutSubkonService;
    }

    /**
     * @deprecated Shim V1 — dipertahankan untuk Zero-Downtime backward-compatibility menuju API V2 (getMetaV2()).
     */
    public function getListItem(string $search = ''): array
    {
        return $this->repo->getListItem($search);
    }

    /**
     * @deprecated Shim V1 — dipertahankan untuk Zero-Downtime backward-compatibility menuju API V2 (getMetaV2()).
     */
    public function getListItemSelect2(string $search = ''): array
    {
        return $this->repo->getListItemSelect2($search);
    }

    /**
     * @deprecated Shim V1 — dipertahankan untuk Zero-Downtime backward-compatibility menuju API V2 (getMetaV2()).
     */
    public function getMetaPayload(): array
    {
        $items = $this->repo->getListItemSelect2('');

        return [
            'list_item' => $items,
            'items'     => $items,
        ];
    }

    public function getMetaV2(?int $idProyek = null): array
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

        $itemDefaults = array_map(static fn (object $row): array => [
            'id_item_cashout' => (int) $row->id_item_cashout,
            'nama_item'       => (string) ($row->nama_item ?? ''),
            'sort'            => isset($row->sort) ? (int) $row->sort : null,
            'id_default'      => isset($row->id_default) && $row->id_default !== null ? (int) $row->id_default : null,
            'id_coa'          => isset($row->id_coa) && $row->id_coa !== null ? (int) $row->id_coa : null,
            'no_akun'         => isset($row->no_akun) && $row->no_akun !== null ? (string) $row->no_akun : null,
            'nama_akun'       => isset($row->nama_akun) && $row->nama_akun !== null ? (string) $row->nama_akun : null,
            'tipe_akun'       => isset($row->tipe_akun) && $row->tipe_akun !== null ? (string) $row->tipe_akun : null,
            'coa_is_active'   => isset($row->coa_is_active) && $row->coa_is_active !== null ? (int) $row->coa_is_active : null,
        ], $this->coaRepo->getItemDefaults($effectiveProyekId));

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

        $coaKasOptions = array_values(array_filter($coaOptions, static function (array $coa): bool {
            $haystack = strtolower((string) ($coa['tipe_akun'] ?? '') . ' ' . (string) ($coa['nama_akun'] ?? ''));

            return str_contains($haystack, 'kas') || str_contains($haystack, 'bank');
        }));
        if ($coaKasOptions === []) {
            $coaKasOptions = $coaOptions;
        }

        $clusterJalan = $this->repo->getClusterJalanOptions($effectiveProyekId);

        $userId     = function_exists('user_id') ? (int) (user_id() ?? 0) : 0;
        $canView    = false;
        $canManage  = false;
        if ($userId > 0) {
            $menuAccess = $this->getMenuAccessService();
            $isAdmin    = in_array(1, $menuAccess->getUserGroupIds($userId), true);
            $canView    = $isAdmin
                || $menuAccess->canAccessUrl($userId, 'keuangan/cashout')
                || $menuAccess->canAccessUrl($userId, 'keuangan/laporan-cashout');
            $canManage = $isAdmin || $menuAccess->canAccessUrl($userId, 'keuangan/cashout');
        }

        return [
            'active_project'  => $activeProject,
            'proyek_list'     => $proyekList,
            'list_item_cashout' => $itemDefaults,
            'coa_options'     => $coaOptions,
            'coa_kas_options' => $coaKasOptions,
            'cluster_options' => $clusterJalan['clusters'],
            'jalan_options'   => $clusterJalan['jalan'],
            'target_type_options' => [
                ['value' => 'kavling', 'label' => 'Per Kavling'],
                ['value' => 'umum', 'label' => 'Biaya Umum Proyek'],
            ],
            'allocation_mode_options' => [
                ['value' => 'auto_equal', 'label' => 'Bagi Rata Otomatis'],
                ['value' => 'manual', 'label' => 'Manual per Kavling'],
            ],
            'status_options' => [
                ['value' => 'paid', 'label' => 'Paid (Aktif)'],
                ['value' => 'void', 'label' => 'Void (Dibatalkan)'],
                ['value' => 'all', 'label' => 'Semua Status'],
            ],
            'permissions' => [
                'can_view'     => $canView,
                'can_create'   => $canManage,
                'can_edit_coa' => $canManage,
                'can_void'     => $canManage,
                'can_manage'   => $canManage,
            ],
        ];
    }

    public function getListV2(array $filters = [], ?int $actorId = null): array
    {
        if (array_key_exists('id_cluster', $filters)) {
            $idCluster             = (int) ($filters['id_cluster'] ?? 0);
            $filters['id_cluster'] = $idCluster > 0 ? $idCluster : null;
        }
        if (array_key_exists('id_jalan', $filters)) {
            $idJalan             = (int) ($filters['id_jalan'] ?? 0);
            $filters['id_jalan'] = $idJalan > 0 ? $idJalan : null;
        }

        $result = $this->repo->getListV2($filters);
        $rows   = $result['rows'] ?? [];
        if ($rows === []) {
            if (isset($result['pagination'])) {
                $result['meta'] = $result['pagination'];
            }

            return $result;
        }

        $cashoutIds     = array_map(static fn (array $row): int => (int) $row['id'], $rows);
        $allocMap       = $this->alokasiRepo->getByCashoutIds($cashoutIds);
        $sourcesSummary = $this->repo->getSourcesSummaryByCashoutIds($cashoutIds);
        $kavlingMetaMap = $this->loadKavlingMetaMapForAllocationMap($allocMap, $rows);

        $formatted = [];
        foreach ($rows as $row) {
            $id          = (int) $row['id'];
            $allocations = $this->enrichAllocationsWithKavlingMeta($allocMap[$id] ?? [], $kavlingMetaMap);
            $sourceInfo  = $sourcesSummary[$id] ?? ['source_count' => 0, 'total_covered' => 0.0];
            $targetMeta  = $this->summarizeTargets($allocations, $row['id_kavling'] ?? null, $kavlingMetaMap);
            $isVoid      = (int) ($row['is_deleted'] ?? 0) === 1 || (($row['status'] ?? '') === 'void');
            $total       = round((float) (($row['total'] ?? 0) > 0 ? $row['total'] : ($row['nominal'] ?? 0)), 2);
            $lampiranPath = trim((string) ($row['lampiran_path'] ?? ''));
            $idCoa       = (isset($row['id_coa']) && $row['id_coa'] !== null && (int) $row['id_coa'] > 0) ? (int) $row['id_coa'] : null;
            $coaNoAkun   = $this->nullableString($row['coa_no_akun'] ?? null) ?? $this->nullableString($row['master_coa_no_akun'] ?? null);
            $coaNamaAkun = $this->nullableString($row['coa_nama_akun'] ?? null) ?? $this->nullableString($row['master_coa_nama_akun'] ?? null);

            $formatted[] = [
                'id'                   => $id,
                'no_voucher'           => $this->nullableString($row['no_voucher'] ?? null),
                'id_proyek'            => isset($row['id_proyek']) && $row['id_proyek'] !== null ? (int) $row['id_proyek'] : null,
                'nama_proyek'          => $this->nullableString($row['nama_proyek'] ?? null),
                'id_kavling'           => isset($row['id_kavling']) && $row['id_kavling'] !== null ? (int) $row['id_kavling'] : null,
                'id_item_cashout'      => isset($row['id_item_cashout']) && $row['id_item_cashout'] !== null ? (int) $row['id_item_cashout'] : null,
                'item'                 => $this->nullableString($row['item'] ?? null),
                'nama_item'            => $this->nullableString($row['nama_item'] ?? ($row['item'] ?? null)),
                'tanggal_bayar'        => $this->nullableString($row['tanggal_bayar'] ?? null),
                'nominal'              => round((float) ($row['nominal'] ?? $total), 2),
                'total'                => $total,
                'id_coa'               => $idCoa,
                'has_coa'              => $idCoa !== null,
                'coa_no_akun'          => $coaNoAkun,
                'coa_nama_akun'        => $coaNamaAkun,
                'id_coa_kas'           => isset($row['id_coa_kas']) && $row['id_coa_kas'] !== null ? (int) $row['id_coa_kas'] : null,
                'coa_kas_no_akun'      => $this->nullableString($row['coa_kas_no_akun'] ?? null),
                'coa_kas_nama_akun'    => $this->nullableString($row['coa_kas_nama_akun'] ?? null),
                'penerima'             => $this->nullableString($row['penerima'] ?? null),
                'keterangan'           => $this->nullableString($row['keterangan'] ?? null),
                'target_type'          => $targetMeta['target_type'],
                'allocation_type'      => $targetMeta['allocation_type'],
                'kavling_count'        => $targetMeta['kavling_count'],
                'kavling_summary'      => $targetMeta['kavling_summary'],
                'allocations'          => $allocations,
                'source_count'         => (int) $sourceInfo['source_count'],
                'total_source_covered' => (float) $sourceInfo['total_covered'],
                'has_sources'          => $sourceInfo['source_count'] > 0,
                'has_lampiran'         => $lampiranPath !== '',
                'lampiran_name'        => $this->nullableString($row['lampiran_name'] ?? null),
                'lampiran_access_url'  => $lampiranPath !== '' ? $this->buildSignedLampiranUrl($id, false, $actorId) : null,
                'lampiran_download_url' => $lampiranPath !== '' ? $this->buildSignedLampiranUrl($id, true, $actorId) : null,
                'status'               => $isVoid ? 'void' : 'paid',
                'is_deleted'           => $isVoid ? 1 : 0,
                'void_reason'          => $this->nullableString($row['void_reason'] ?? null),
                'void_at'              => $this->nullableString($row['void_at'] ?? null),
                'void_by'              => isset($row['void_by']) && $row['void_by'] !== null ? (int) $row['void_by'] : null,
                'void_by_name'         => $this->nullableString($row['void_by_name'] ?? null),
                'add_by'               => isset($row['add_by']) && $row['add_by'] !== null ? (int) $row['add_by'] : null,
                'add_by_name'          => $this->nullableString($row['add_by_name'] ?? ($row['uadd_by'] ?? null)),
                'created_at'           => $this->nullableString($row['created_at'] ?? null),
                'updated_at'           => $this->nullableString($row['updated_at'] ?? null),
            ];
        }

        $response = [
            'rows'    => $formatted,
            'summary' => $result['summary'],
        ];
        if (isset($result['pagination'])) {
            $response['pagination'] = $result['pagination'];
            $response['meta']       = $result['pagination'];
        }

        return $response;
    }

    public function getDetailV2(int $id, ?int $actorId = null): ?array
    {
        $header = $this->repo->findHeaderDetail($id);
        if (! $header) {
            return null;
        }

        $allocations    = $this->alokasiRepo->getByCashoutId($id);
        $kavlingMetaMap = [];
        if ($allocations !== []) {
            $kavlingMetaMap = $this->loadKavlingMetaMapForAllocationMap([$id => $allocations]);
            $allocations    = $this->enrichAllocationsWithKavlingMeta($allocations, $kavlingMetaMap);
        } elseif (! empty($header->id_kavling) && (int) $header->id_kavling > 0) {
            $kavlingMetaMap = $this->repo->getKavlingMetaMapByIds([(int) $header->id_kavling]);
        }
        $rawSources   = $this->sourceRepo->getByCashoutId($id);
        $sources      = [];
        $totalCovered = 0.0;

        foreach ($rawSources as $src) {
            $sourceType      = (string) ($src['source_type'] ?? '');
            $sourceId        = (int) ($src['source_id'] ?? 0);
            $nominalCovered  = round((float) ($src['nominal_covered'] ?? 0), 2);
            $nominalSnapshot = round((float) ($src['nominal_snapshot'] ?? 0), 2);
            $totalCovered    = round($totalCovered + $nominalCovered, 2);
            $liveDetail      = $this->sumberService->getSourceDetail($sourceType, $sourceId);

            $sources[] = [
                'id'                    => (int) ($src['id'] ?? 0),
                'id_cashout'            => $id,
                'source_type'           => $sourceType,
                'source_id'             => $sourceId,
                'nominal_covered'       => $nominalCovered,
                'nominal_snapshot'      => $nominalSnapshot,
                'nominal_terkini'       => $liveDetail ? (float) $liveDetail['nominal'] : null,
                'nominal_sisa'          => $liveDetail ? (float) $liveDetail['nominal_sisa'] : null,
                'status_cashout'        => $liveDetail['status_cashout'] ?? null,
                'has_snapshot_mismatch' => $liveDetail ? (bool) $liveDetail['has_snapshot_mismatch'] : false,
                'departemen_label'      => $liveDetail['departemen_label'] ?? null,
                'item_label'            => $liveDetail['item_label'] ?? null,
                'kavling_label'         => $liveDetail['kavling_label'] ?? null,
                'nama_konsumen'         => $liveDetail['nama_konsumen'] ?? null,
                'tanggal'               => $liveDetail['tanggal'] ?? null,
                'keterangan'            => $liveDetail['keterangan'] ?? null,
                'penerima'              => $liveDetail['penerima'] ?? null,
                'nomor_surat'           => $liveDetail['nomor_surat'] ?? null,
                'berita_acara'          => $liveDetail['berita_acara'] ?? null,
                'is_multi_kavling'      => $liveDetail ? (bool) ($liveDetail['is_multi_kavling'] ?? false) : false,
                'kavling_count'         => $liveDetail && isset($liveDetail['kavling_count']) ? (int) $liveDetail['kavling_count'] : null,
                'status_termin'         => $liveDetail && isset($liveDetail['status_termin']) ? (int) $liveDetail['status_termin'] : null,
                'status_kontrak'        => $liveDetail && isset($liveDetail['status_kontrak']) ? (int) $liveDetail['status_kontrak'] : null,
                'prefill_url'           => $liveDetail['prefill_url'] ?? null,
                'created_at'            => $this->nullableString($src['created_at'] ?? null),
            ];
        }

        $targetMeta   = $this->summarizeTargets($allocations, $header->id_kavling ?? null, $kavlingMetaMap);
        $isVoid       = (int) ($header->is_deleted ?? 0) === 1 || (($header->status ?? '') === 'void');
        $total        = round((float) (($header->total ?? 0) > 0 ? $header->total : ($header->nominal ?? 0)), 2);
        $lampiranPath = trim((string) ($header->lampiran_path ?? ''));
        $idCoa        = (isset($header->id_coa) && $header->id_coa !== null && (int) $header->id_coa > 0) ? (int) $header->id_coa : null;
        $coaNoAkun    = $this->nullableString($header->coa_no_akun ?? null) ?? $this->nullableString($header->master_coa_no_akun ?? null);
        $coaNamaAkun  = $this->nullableString($header->coa_nama_akun ?? null) ?? $this->nullableString($header->master_coa_nama_akun ?? null);

        return [
            'id'                   => (int) $header->id,
            'no_voucher'           => $this->nullableString($header->no_voucher ?? null),
            'id_proyek'            => isset($header->id_proyek) && $header->id_proyek !== null ? (int) $header->id_proyek : null,
            'nama_proyek'          => $this->nullableString($header->nama_proyek ?? null),
            'kode_keuangan'        => $this->nullableString($header->kode_keuangan ?? null),
            'id_kavling'           => isset($header->id_kavling) && $header->id_kavling !== null ? (int) $header->id_kavling : null,
            'id_item_cashout'      => isset($header->id_item_cashout) && $header->id_item_cashout !== null ? (int) $header->id_item_cashout : null,
            'item'                 => $this->nullableString($header->item ?? null),
            'nama_item'            => $this->nullableString($header->nama_item ?? ($header->item ?? null)),
            'tanggal_bayar'        => $this->nullableString($header->tanggal_bayar ?? null),
            'nominal'              => round((float) ($header->nominal ?? $total), 2),
            'total'                => $total,
            'id_coa'               => $idCoa,
            'has_coa'              => $idCoa !== null,
            'coa_no_akun'          => $coaNoAkun,
            'coa_nama_akun'        => $coaNamaAkun,
            'coa_tipe_akun'        => $this->nullableString($header->coa_tipe_akun ?? null),
            'id_coa_kas'           => isset($header->id_coa_kas) && $header->id_coa_kas !== null ? (int) $header->id_coa_kas : null,
            'coa_kas_no_akun'      => $this->nullableString($header->coa_kas_no_akun ?? null),
            'coa_kas_nama_akun'    => $this->nullableString($header->coa_kas_nama_akun ?? null),
            'penerima'             => $this->nullableString($header->penerima ?? null),
            'keterangan'           => $this->nullableString($header->keterangan ?? null),
            'target_type'          => $targetMeta['target_type'],
            'allocation_type'      => $targetMeta['allocation_type'],
            'kavling_count'        => $targetMeta['kavling_count'],
            'kavling_summary'      => $targetMeta['kavling_summary'],
            'allocations'          => $allocations,
            'sources'              => $sources,
            'source_count'         => count($sources),
            'total_source_covered' => $totalCovered,
            'has_lampiran'         => $lampiranPath !== '',
            'lampiran_path'        => $lampiranPath !== '' ? $lampiranPath : null,
            'lampiran_name'        => $this->nullableString($header->lampiran_name ?? null),
            'lampiran_access_url'  => $lampiranPath !== '' ? $this->buildSignedLampiranUrl($id, false, $actorId) : null,
            'lampiran_download_url' => $lampiranPath !== '' ? $this->buildSignedLampiranUrl($id, true, $actorId) : null,
            'status'               => $isVoid ? 'void' : 'paid',
            'is_deleted'           => $isVoid ? 1 : 0,
            'void_reason'          => $this->nullableString($header->void_reason ?? null),
            'void_at'              => $this->nullableString($header->void_at ?? null),
            'void_by'              => isset($header->void_by) && $header->void_by !== null ? (int) $header->void_by : null,
            'void_by_name'         => $this->nullableString($header->void_by_name ?? ($header->uvoid_by ?? null)),
            'add_by'               => isset($header->add_by) && $header->add_by !== null ? (int) $header->add_by : null,
            'add_by_name'          => $this->nullableString($header->add_by_name ?? ($header->uadd_by ?? null)),
            'edit_by'              => isset($header->edit_by) && $header->edit_by !== null ? (int) $header->edit_by : null,
            'edit_by_name'         => $this->nullableString($header->edit_by_name ?? ($header->uedit_by ?? null)),
            'created_at'           => $this->nullableString($header->created_at ?? null),
            'updated_at'           => $this->nullableString($header->updated_at ?? null),
        ];
    }

    public function getKavlingOptions(int $idProyek, array $filters = []): array
    {
        if ($idProyek <= 0) {
            return [
                'kavlings' => [],
                'clusters' => [],
                'jalan'    => [],
            ];
        }

        $kavlings     = $this->repo->getKavlingOptions($idProyek, $filters);
        $clusterJalan = $this->repo->getClusterJalanOptions($idProyek);

        return [
            'kavlings' => $kavlings,
            'clusters' => $clusterJalan['clusters'],
            'jalan'    => $clusterJalan['jalan'],
        ];
    }

    public function getKavlingContext(int $idKavling, ?int $actorId = null, ?bool $canAccessLampiran = null): ?array
    {
        if ($idKavling <= 0) {
            return null;
        }

        $kavling = $this->repo->getKavlingDetail($idKavling);
        if (! $kavling) {
            return null;
        }

        $mkdt = ! empty($kavling->id_mkdt)
            ? $this->getKonsumenService()->getKonsumenTransaksi((int) $kavling->id_mkdt)
            : null;
        $konsumen  = $mkdt ?: ($this->hasCustomKonsumenService ? $this->getKonsumenService()->getByIDKavling($idKavling) : null);
        $biayaMkdt = $this->formatBiayaMkdt($mkdt);

        $allowLampiran = $canAccessLampiran ?? $this->canCurrentUserAccessLampiran($actorId);
        $riwayatBayar  = $this->repo->getRiwayatBayarCashOutByIDKavling($idKavling);

        foreach ($riwayatBayar as $row) {
            $idCashout    = (int) ($row->id ?? 0);
            $lampiranPath = trim((string) ($row->lampiran_path ?? ''));
            $hasLampiran  = $lampiranPath !== '' && $idCashout > 0;

            $row->has_lampiran          = $hasLampiran;
            $row->lampiran_access_url   = ($allowLampiran && $hasLampiran)
                ? $this->buildSignedLampiranUrl($idCashout, false, $actorId)
                : null;
            $row->lampiran_download_url = ($allowLampiran && $hasLampiran)
                ? $this->buildSignedLampiranUrl($idCashout, true, $actorId)
                : null;
        }

        $sumberTersedia = [];
        if (! empty($kavling->id_proyek)) {
            try {
                $sumberResult = $this->sumberService->listSources([
                    'id_proyek'  => (int) $kavling->id_proyek,
                    'id_kavling' => $idKavling,
                ]);

                $sumberRows     = is_array($sumberResult['rows'] ?? null) ? $sumberResult['rows'] : [];
                $sumberTersedia = array_values(array_filter(
                    $sumberRows,
                    static fn (array $src): bool => round((float) ($src['nominal_sisa'] ?? 0), 2) > 0
                        && ($src['status_cashout'] ?? '') !== 'sudah_dicashout'
                ));
            } catch (Throwable $e) {
                log_message('warning', 'CashOutService::getKavlingContext sumberService error: ' . $e->getMessage());
                $sumberTersedia = [];
            }
        }

        $canManage = false;
        if (function_exists('logged_in') && logged_in()) {
            $canManage = function_exists('in_groups') && in_groups(['1', '3']);
        } elseif (function_exists('in_groups') && in_groups(['1', '3'])) {
            $canManage = true;
        } elseif ($actorId !== null && $actorId > 0) {
            try {
                if ($this->db->tableExists('auth_groups_users')) {
                    $canManage = $this->getFileAccessService()->canAccessForUser($actorId, [1, 3]);
                }
            } catch (Throwable) {
                $canManage = false;
            }
        }

        return [
            'kavling'         => $kavling,
            'konsumen'        => $konsumen,
            'biaya_mkdt'      => $biayaMkdt,
            'riwayat_bayar'   => $riwayatBayar,
            'sumber_tersedia' => $sumberTersedia,
            'can_manage'      => $canManage,
        ];
    }

    /**
     * @deprecated Shim V1 — dipertahankan untuk Zero-Downtime backward-compatibility menuju API V2 (getListV2() / getDetailV2()).
     */
    public function getByIDKavling(int $idKavling): array
    {
        if ($idKavling <= 0) {
            return [
                'success'  => false,
                'messages' => 'data tidak ditemukan',
            ];
        }

        $kavling = $this->repo->getKavlingDetail($idKavling);
        $mkdt    = $kavling && ! empty($kavling->id_mkdt)
            ? $this->getKonsumenService()->getKonsumenTransaksi((int) $kavling->id_mkdt)
            : null;

        return [
            'success'       => true,
            'konsumen'      => $mkdt ?: $this->getKonsumenService()->getByIDKavling($idKavling),
            'biaya_mkdt'    => $this->formatBiayaMkdt($mkdt),
            'riwayat_bayar' => $this->repo->getRiwayatBayarCashOutByIDKavling($idKavling),
        ];
    }

    /**
     * @deprecated Shim V1 — dipertahankan untuk Zero-Downtime backward-compatibility menuju API V2.
     */
    public function konsumenExistsForKavling(int|string $idKavling): bool
    {
        $idKavlingInt = (int) $idKavling;
        if ($idKavlingInt <= 0) {
            return false;
        }

        if ($this->hasCustomKonsumenService && $this->konsumenService !== null) {
            $kavling = $this->repo->getKavlingDetail($idKavlingInt);
            if ($kavling && ! empty($kavling->id_mkdt) && $this->konsumenService->getKonsumenTransaksi((int) $kavling->id_mkdt)) {
                return true;
            }

            if ($this->konsumenService->getByIDKavling($idKavlingInt)) {
                return true;
            }
        }

        return $this->repo->hasKonsumenForKavling($idKavlingInt);
    }

    public function formatBiayaMkdt(?object $mkdt): array
    {
        $num = static function ($value): float {
            return (float) ($value ?? 0);
        };

        if (! $mkdt) {
            return [];
        }

        $hargaUangMuka   = $num($mkdt->harga_uang_muka ?? 0);
        $diskonUangMuka  = $num($mkdt->harga_diskon_uang_muka ?? 0);
        $sbum            = $num($mkdt->harga_sbum ?? 0);
        $administrasi    = $num($mkdt->harga_administrasi ?? 0);
        $bphtb           = $num($mkdt->harga_bphtb ?? 0);
        $biayaProses     = $num($mkdt->harga_biaya_proses ?? 0);
        $ppn             = $num($mkdt->harga_ppn ?? 0);
        $penambahanUm    = $num($mkdt->harga_penambahan_um ?? 0);
        $penambahan      = $num($mkdt->harga_penambahan ?? 0);
        $penambahanTanah = $num($mkdt->harga_penambahan_tanah ?? 0);

        $totalUm        = $hargaUangMuka - $diskonUangMuka - $sbum;
        $totalBiayaLain = $administrasi + $bphtb + $biayaProses + $ppn + $penambahanUm + $penambahan + $penambahanTanah;

        return [
            'harga_jual'             => $num($mkdt->harga_jual ?? 0),
            'harga_jual_net'         => $num($mkdt->harga_jual_net ?? 0),
            'harga_kpr'              => $num($mkdt->harga_kpr ?? 0),
            'harga_kpr_acc'          => $num($mkdt->harga_kpr_acc ?? 0),
            'harga_uang_muka'        => $hargaUangMuka,
            'harga_diskon_uang_muka' => $diskonUangMuka,
            'harga_sbum'             => $sbum,
            'harga_administrasi'     => $administrasi,
            'harga_bphtb'            => $bphtb,
            'harga_biaya_proses'     => $biayaProses,
            'harga_ppn'              => $ppn,
            'harga_penambahan_um'    => $penambahanUm,
            'harga_penambahan'       => $penambahan,
            'harga_penambahan_tanah' => $penambahanTanah,
            'total_um'               => $totalUm,
            'total_biaya_lain'       => $totalBiayaLain,
            'total_tercatat'         => $totalUm + $totalBiayaLain,
        ];
    }

    public function saveCashOutV2(array $input, ?UploadedFile $lampiranFile = null, ?int $userId = null): array
    {
        $idProyek      = (int) ($input['id_proyek'] ?? 0);
        $idItemCashout = (int) ($input['id_item_cashout'] ?? 0);
        $tanggalBayar  = trim((string) ($input['tanggal_bayar'] ?? ''));
        $total         = round($this->cleanNumeric($input['total'] ?? $input['nominal'] ?? null), 2);
        $idCoa         = (int) ($input['id_coa'] ?? 0);
        $idCoaKasRaw   = $input['id_coa_kas'] ?? null;
        $idCoaKas      = ($idCoaKasRaw !== null && $idCoaKasRaw !== '' && (int) $idCoaKasRaw > 0) ? (int) $idCoaKasRaw : null;
        $penerima      = trim((string) ($input['penerima'] ?? ''));
        $keterangan    = trim((string) ($input['keterangan'] ?? ''));
        $customVoucher = trim((string) ($input['no_voucher'] ?? ''));

        if ($customVoucher !== '' && mb_strlen($customVoucher) > 50) {
            return $this->failResult('Nomor voucher maksimal 50 karakter.');
        }

        if ($customVoucher !== '' && $this->voucherNumberExists($customVoucher)) {
            return $this->failResult("Nomor voucher {$customVoucher} sudah digunakan.");
        }

        if ($idProyek <= 0 || ! $this->coaRepo->proyekExists($idProyek)) {
            return $this->failResult('Proyek wajib dipilih dan valid.');
        }

        if ($idItemCashout <= 0 || ! $this->coaRepo->itemCashoutExists($idItemCashout)) {
            return $this->failResult('Item cashout wajib dipilih atau tidak ditemukan.');
        }

        if (! $this->isValidDate($tanggalBayar)) {
            return $this->failResult('Tanggal pembayaran wajib berformat YYYY-MM-DD yang valid.');
        }

        if ($total <= 0) {
            return $this->failResult('Total nominal cashout harus lebih dari 0.');
        }

        if (mb_strlen($penerima) > 150) {
            return $this->failResult('Nama penerima maksimal 150 karakter.');
        }

        if ($idCoa <= 0) {
            return $this->failResult('Akun COA biaya wajib dipilih.');
        }

        $coa = $this->coaRepo->findById($idCoa);
        if (! $coa) {
            return $this->failResult('Akun COA biaya tidak ditemukan.');
        }
        if ((int) $coa->id_proyek !== $idProyek) {
            return $this->failResult('Akun COA biaya bukan milik proyek yang dipilih.');
        }
        if ((int) $coa->is_active !== 1) {
            return $this->failResult('Akun COA biaya yang dipilih sedang nonaktif.');
        }
        if ((int) $coa->is_header === 1) {
            return $this->failResult('Akun COA header tidak boleh dipilih. Pilih akun detail (leaf).');
        }

        if ($idCoaKas !== null) {
            $coaKas = $this->coaRepo->findById($idCoaKas);
            if (! $coaKas) {
                return $this->failResult('Akun COA kas/bank tidak ditemukan.');
            }
            if ((int) $coaKas->id_proyek !== $idProyek) {
                return $this->failResult('Akun COA kas/bank bukan milik proyek yang dipilih.');
            }
            if ((int) $coaKas->is_active !== 1) {
                return $this->failResult('Akun COA kas/bank yang dipilih sedang nonaktif.');
            }
            if ((int) $coaKas->is_header === 1) {
                return $this->failResult('Akun COA kas/bank tidak boleh berupa akun header.');
            }
        }

        // Validasi target & alokasi
        $targetValidation = $this->prepareTargetAllocations($input, $idProyek, $total);
        if (! ($targetValidation['success'] ?? false)) {
            return $targetValidation;
        }
        $headerIdKavling     = $targetValidation['header_id_kavling'];
        $allocationsToInsert = $targetValidation['allocations'];

        // Validasi sumber pembayaran opsional
        $sourcesValidation = $this->prepareSourceLinks($input, $idProyek, $total, $allocationsToInsert);
        if (! ($sourcesValidation['success'] ?? false)) {
            return $sourcesValidation;
        }
        $linksToInsert = $sourcesValidation['links'];

        // Validasi file lampiran opsional sebelum menyentuh DB / disk
        $lampiranPath = null;
        $lampiranName = null;
        $storedAbsPath = null;

        if ($lampiranFile !== null && $lampiranFile->getError() !== UPLOAD_ERR_NO_FILE) {
            if (! $lampiranFile->isValid() || $lampiranFile->hasMoved()) {
                return $this->failResult('File lampiran gagal diunggah atau tidak valid.');
            }

            if ($lampiranFile->getSize() > self::MAX_LAMPIRAN_BYTES) {
                return $this->failResult('Ukuran file lampiran maksimal 10 MB.');
            }

            $ext = strtolower((string) ($lampiranFile->getClientExtension() ?: $lampiranFile->guessExtension()));
            if (! in_array($ext, self::ALLOWED_LAMPIRAN_EXTS, true)) {
                return $this->failResult('Format lampiran harus PDF, JPG, JPEG, PNG, atau WEBP.');
            }

            $lampiranName = mb_substr(trim((string) $lampiranFile->getClientName()), 0, 255) ?: ($lampiranFile->getRandomName());
            $logicalDir   = 'uploads/cashout/' . date('Ymd') . '/';
            $randomName   = $lampiranFile->getRandomName();
            $fileService  = $this->getFileAccessService();
            $lampiranPath = $fileService->storeAs($lampiranFile, $logicalDir, $randomName);
            $storedAbsPath = $fileService->privatePath($lampiranPath);
        }

        $actorId = ($userId !== null && $userId > 0) ? $userId : null;
        $now     = date('Y-m-d H:i:s');

        try {
            $this->db->transBegin();

            $noVoucher     = $customVoucher !== '' ? $customVoucher : $this->repo->generateNextVoucherNumber($tanggalBayar);
            $headerPayload = [
                'id_kavling'      => $headerIdKavling,
                'id_item_cashout' => $idItemCashout,
                'nominal'         => $total,
                'total'           => $total,
                'tanggal_bayar'   => $tanggalBayar,
                'keterangan'      => $keterangan !== '' ? $keterangan : null,
                'no_voucher'      => $noVoucher,
                'id_proyek'       => $idProyek,
                'id_coa'          => $idCoa,
                'coa_no_akun'     => (string) $coa->no_akun,
                'coa_nama_akun'   => (string) $coa->nama_akun,
                'id_coa_kas'      => $idCoaKas,
                'penerima'        => $penerima !== '' ? $penerima : null,
                'lampiran_path'   => $lampiranPath,
                'lampiran_name'   => $lampiranName,
                'status'          => 'paid',
                'is_deleted'      => 0,
                'add_by'          => $actorId,
                'created_at'      => $now,
                'edit_by'         => $actorId,
                'updated_at'      => $now,
            ];

            $idCashout = $this->repo->insertHeader($headerPayload);
            $this->alokasiRepo->insertAllocations($idCashout, $allocationsToInsert);

            if ($linksToInsert !== []) {
                if (! $this->sourceRepo->insertLinks($idCashout, $linksToInsert, $actorId)) {
                    throw new \RuntimeException('Gagal menyimpan tautan sumber pembayaran.');
                }
            }

            $this->ledgerService->recordExpenseFromCashout($idCashout, $actorId);

            if ($linksToInsert !== []) {
                $cashoutHeaderForSync = array_merge($headerPayload, ['id' => $idCashout]);
                foreach ($linksToInsert as $link) {
                    if (($link['source_type'] ?? '') === SubkonSourceAdapter::SOURCE_TYPE) {
                        $this->getCashoutSubkonService()->syncDetailPaymentFromCashout(
                            (int) ($link['source_id'] ?? 0),
                            $cashoutHeaderForSync,
                            $actorId
                        );
                    }
                }

                $this->syncPajakLedgerFromLinks($linksToInsert, $actorId);
            }

            if ($this->db->transStatus() === false) {
                throw new \RuntimeException('Transaksi penyimpanan cashout gagal.');
            }

            $this->db->transCommit();
        } catch (Throwable $e) {
            $this->db->transRollback();
            if ($storedAbsPath !== null && is_file($storedAbsPath)) {
                @unlink($storedAbsPath);
            }
            log_message('error', 'CashOutService::saveCashOutV2 error: ' . $e->getMessage());

            return [
                'success'     => false,
                'messages'    => 'Gagal menyimpan cashout: ' . $e->getMessage(),
                'status_code' => 500,
            ];
        }

        return [
            'success'     => true,
            'messages'    => 'Cashout berhasil disimpan',
            'status_code' => 201,
            'data'        => $this->getDetailV2($idCashout, $actorId),
        ];
    }

    /**
     * @deprecated Shim V1 — dipertahankan untuk Zero-Downtime backward-compatibility menuju API V2 (saveCashOutV2()).
     */
    public function saveCashOut(array $input, ?int $userId = null): array
    {
        $idKavling     = trim((string) ($input['id_kavling'] ?? ''));
        $idItemCashout = trim((string) ($input['co-untuk_pembayaran'] ?? $input['id_item_cashout'] ?? ''));
        $tanggalBayar  = trim((string) ($input['co-tanggal_bayar'] ?? $input['tanggal_bayar'] ?? ''));
        $nominalRaw    = $input['co-nominal'] ?? $input['nominal'] ?? null;
        $nominal       = round($this->cleanNumeric($nominalRaw), 2);
        $keterangan    = $input['co-keterangan'] ?? $input['keterangan'] ?? null;

        if ($idKavling === '' || (int) $idKavling <= 0 || $idItemCashout === '' || (int) $idItemCashout <= 0 || $tanggalBayar === '' || $nominal <= 0) {
            return [
                'success'     => false,
                'messages'    => 'data tidak lengkap',
                'status_code' => 422,
            ];
        }

        $idKavlingInt     = (int) $idKavling;
        $idItemCashoutInt = (int) $idItemCashout;

        if (! $this->repo->getKavlingDetail($idKavlingInt)) {
            return [
                'success'     => false,
                'messages'    => 'Kavling tidak ditemukan',
                'status_code' => 422,
            ];
        }

        $idProyek    = $this->repo->resolveProjectIdByKavling($idKavlingInt);
        $idCoa       = null;
        $coaNoAkun   = null;
        $coaNamaAkun = null;

        $inputCoaId = isset($input['id_coa']) && (int) $input['id_coa'] > 0 ? (int) $input['id_coa'] : 0;
        if ($inputCoaId > 0) {
            $coa = $this->coaRepo->findById($inputCoaId);
            if ($coa && (int) $coa->is_active === 1 && (int) $coa->is_header === 0 && ($idProyek === null || (int) $coa->id_proyek === $idProyek)) {
                $idCoa       = (int) $coa->id;
                $coaNoAkun   = (string) $coa->no_akun;
                $coaNamaAkun = (string) $coa->nama_akun;
            }
        } elseif ($idProyek !== null && $idProyek > 0) {
            $defaultCoa = $this->coaRepo->getDefaultCoaForItem($idProyek, $idItemCashoutInt);
            if ($defaultCoa) {
                $idCoa       = (int) $defaultCoa->id;
                $coaNoAkun   = (string) $defaultCoa->no_akun;
                $coaNamaAkun = (string) $defaultCoa->nama_akun;
            }
        }

        $actorId = ($userId !== null && $userId > 0) ? $userId : null;
        $now     = date('Y-m-d H:i:s');

        try {
            $this->db->transBegin();

            $noVoucher = $this->repo->generateNextVoucherNumber($tanggalBayar);
            $payload   = [
                'id_kavling'      => $idKavlingInt,
                'id_item_cashout' => $idItemCashoutInt,
                'nominal'         => $nominal,
                'total'           => $nominal,
                'tanggal_bayar'   => $tanggalBayar,
                'keterangan'      => $keterangan !== null ? trim((string) $keterangan) : null,
                'no_voucher'      => $noVoucher,
                'id_proyek'       => $idProyek,
                'id_coa'          => $idCoa,
                'coa_no_akun'     => $coaNoAkun,
                'coa_nama_akun'   => $coaNamaAkun,
                'status'          => 'paid',
                'is_deleted'      => 0,
                'add_by'          => $actorId,
                'created_at'      => $now,
                'edit_by'         => $actorId,
                'updated_at'      => $now,
            ];

            $idCashout = $this->repo->insertHeader($payload);
            $this->alokasiRepo->insertAllocations($idCashout, [[
                'target_type'     => 'kavling',
                'id_kavling'      => $idKavlingInt,
                'nominal'         => $nominal,
                'allocation_type' => 'direct',
            ]]);

            $this->ledgerService->recordExpenseFromCashout($idCashout, $actorId);

            if ($this->db->transStatus() === false) {
                throw new \RuntimeException('Transaksi penyimpanan cashout gagal.');
            }

            $this->db->transCommit();
        } catch (Throwable $e) {
            $this->db->transRollback();
            log_message('error', 'CashOutService::saveCashOut error: ' . $e->getMessage());

            return [
                'success'     => false,
                'messages'    => 'data gagal disimpan',
                'status_code' => 500,
            ];
        }

        return [
            'success'    => true,
            'id_kavling' => $idKavling,
            'id_cashout' => $idCashout,
            'no_voucher' => $noVoucher,
            'messages'   => 'data berhasil disimpan',
        ];
    }

    public function updateCashOutCoa(int $id, array $input, ?int $userId = null): array
    {
        if ($id <= 0) {
            return $this->failResult('Data cashout tidak ditemukan.', 404);
        }

        $existing = $this->repo->findRawById($id);
        if (! $existing) {
            return $this->failResult('Data cashout tidak ditemukan.', 404);
        }

        if ((string) ($existing->status ?? '') === 'void' || (int) ($existing->is_deleted ?? 0) === 1) {
            return $this->failResult('Transaksi cashout yang sudah di-void tidak dapat diubah COA-nya.', 422);
        }

        $resolvedIdProyek = $this->repo->resolveProjectIdForCashout($id);
        $inputIdProyek    = (int) ($input['id_proyek'] ?? 0);
        if ($resolvedIdProyek === null || $resolvedIdProyek <= 0) {
            if ($inputIdProyek <= 0 || ! $this->coaRepo->proyekExists($inputIdProyek)) {
                return $this->failResult(
                    'Proyek wajib dipilih untuk transaksi lama yang belum memiliki proyek.',
                    422,
                    ['id_proyek' => 'Proyek wajib dipilih dan valid.']
                );
            }
            $resolvedIdProyek = $inputIdProyek;
        }

        $idCoa = (int) ($input['id_coa'] ?? 0);
        if ($idCoa <= 0) {
            return $this->failResult('Akun COA biaya wajib dipilih.', 422, [
                'id_coa' => 'Akun COA biaya wajib dipilih.',
            ]);
        }

        $coaCheck = $this->validateCoaSelection($idCoa, $resolvedIdProyek, 'Akun COA biaya', 'id_coa');
        if (isset($coaCheck['error'])) {
            return $coaCheck['error'];
        }
        $coa = $coaCheck['coa'];

        $idCoaKasRaw = $input['id_coa_kas'] ?? null;
        $idCoaKas    = ($idCoaKasRaw !== null && $idCoaKasRaw !== '' && (int) $idCoaKasRaw > 0)
            ? (int) $idCoaKasRaw
            : null;
        if ($idCoaKas !== null) {
            $coaKasCheck = $this->validateCoaSelection($idCoaKas, $resolvedIdProyek, 'Akun COA kas/bank', 'id_coa_kas');
            if (isset($coaKasCheck['error'])) {
                return $coaKasCheck['error'];
            }
        }

        $actorId       = ($userId !== null && $userId > 0) ? $userId : null;
        $now           = date('Y-m-d H:i:s');
        $updatePayload = [
            'id_coa'        => $idCoa,
            'coa_no_akun'   => (string) $coa->no_akun,
            'coa_nama_akun' => (string) $coa->nama_akun,
            'id_coa_kas'    => $idCoaKas,
            'edit_by'       => $actorId,
            'updated_at'    => $now,
        ];
        if (empty($existing->id_proyek)) {
            $updatePayload['id_proyek'] = $resolvedIdProyek;
        }

        try {
            $this->db->transBegin();

            if (! $this->repo->updateCoaFields($id, $updatePayload)) {
                throw new \RuntimeException('Gagal memperbarui akun COA cashout.');
            }

            $this->repo->syncLedgerProyekIfNull($id, $resolvedIdProyek, $actorId, $now);

            if ($this->db->transStatus() === false) {
                throw new \RuntimeException('Transaksi pembaruan COA cashout gagal.');
            }

            $this->db->transCommit();
        } catch (Throwable $e) {
            $this->db->transRollback();
            log_message('error', 'CashOutService::updateCashOutCoa error: ' . $e->getMessage());

            return $this->failResult('Gagal memperbarui akun COA cashout.', 500);
        }

        return [
            'success'     => true,
            'messages'    => 'Akun COA cashout berhasil diperbarui.',
            'status_code' => 200,
            'data'        => $this->getDetailV2($id, $actorId),
        ];
    }

    public function voidCashOut(int $id, string $reason, ?int $userId = null): array
    {
        if ($id <= 0) {
            return [
                'success'     => false,
                'messages'    => 'Data cashout tidak ditemukan.',
                'status_code' => 404,
            ];
        }

        $existing = $this->repo->findRawById($id);
        if (! $existing) {
            return [
                'success'     => false,
                'messages'    => 'Data cashout tidak ditemukan.',
                'status_code' => 404,
            ];
        }

        if ((string) ($existing->status ?? '') === 'void' || (int) ($existing->is_deleted ?? 0) === 1) {
            return [
                'success'     => false,
                'messages'    => 'Transaksi cashout sudah di-void sebelumnya.',
                'status_code' => 422,
            ];
        }

        $actorId     = ($userId !== null && $userId > 0) ? $userId : null;
        $cleanReason = trim($reason);
        $now         = date('Y-m-d H:i:s');

        try {
            $this->db->transBegin();

            $updated = $this->repo->markVoid($id, [
                'status'      => 'void',
                'is_deleted'  => 1,
                'void_reason' => $cleanReason !== '' ? $cleanReason : null,
                'void_at'     => $now,
                'void_by'     => $actorId,
                'deleted_at'  => $now,
                'deleted_by'  => $actorId,
                'edit_by'     => $actorId,
                'updated_at'  => $now,
            ]);

            if (! $updated) {
                throw new \RuntimeException('Gagal memperbarui status void cashout.');
            }

            $this->ledgerService->voidByCashout($id, $actorId);

            if ($this->db->tableExists('cashout_source')) {
                $subkonLinks = $this->sourceRepo->getByCashoutIdAndSourceType($id, SubkonSourceAdapter::SOURCE_TYPE);
                if ($subkonLinks !== []) {
                    $cashoutHeaderForSync = [
                        'id'            => $id,
                        'no_voucher'    => $existing->no_voucher ?? null,
                        'tanggal_bayar' => $existing->tanggal_bayar ?? null,
                    ];
                    foreach ($subkonLinks as $subkonSrc) {
                        $this->getCashoutSubkonService()->syncDetailRevertFromVoidCashout(
                            (int) ($subkonSrc['source_id'] ?? 0),
                            $cashoutHeaderForSync,
                            $cleanReason,
                            $actorId
                        );
                    }
                }

                $pajakLinks = array_merge(
                    $this->sourceRepo->getByCashoutIdAndSourceType($id, PajakSourceAdapter::SOURCE_TYPE_PPH42),
                    $this->sourceRepo->getByCashoutIdAndSourceType($id, PajakSourceAdapter::SOURCE_TYPE_PPN)
                );
                if ($pajakLinks !== []) {
                    $this->syncPajakLedgerFromLinks($pajakLinks, $actorId);
                }
            }

            if ($this->db->transStatus() === false) {
                throw new \RuntimeException('Transaksi void cashout gagal.');
            }

            $this->db->transCommit();
        } catch (Throwable $e) {
            $this->db->transRollback();
            log_message('error', 'CashOutService::voidCashOut error: ' . $e->getMessage());

            return [
                'success'     => false,
                'messages'    => 'Gagal membatalkan transaksi cashout.',
                'status_code' => 500,
            ];
        }

        return [
            'success'    => true,
            'id_kavling' => $existing->id_kavling ?? null,
            'messages'   => 'Transaksi cashout berhasil di-void.',
            'data'       => $this->getDetailV2($id, $actorId),
        ];
    }

    /**
     * @deprecated Shim V1 — dipertahankan untuk Zero-Downtime backward-compatibility menuju API V2 (voidCashOut()).
     */
    public function deleteCashOut(int $id, ?int $userId = null, string $reason = 'Dihapus melalui modal Cashout'): array
    {
        if ($id <= 0) {
            return [
                'success'     => false,
                'messages'    => 'data tidak ditemukan',
                'status_code' => 404,
            ];
        }

        $effectiveReason = trim($reason) !== '' ? trim($reason) : 'Dihapus melalui modal Cashout';
        $result          = $this->voidCashOut($id, $effectiveReason, $userId);

        if (! ($result['success'] ?? false)) {
            return [
                'success'     => false,
                'messages'    => $result['messages'] ?? 'data gagal dihapus',
                'status_code' => $result['status_code'] ?? 422,
            ];
        }

        return [
            'success'    => true,
            'id_kavling' => $result['id_kavling'] ?? null,
            'messages'   => 'data berhasil dihapus',
        ];
    }

    private function prepareTargetAllocations(array $input, int $idProyek, float $total): array
    {
        $rawTargetType = strtolower(trim((string) ($input['target_type'] ?? '')));
        if ($rawTargetType !== '' && ! in_array($rawTargetType, ['kavling', 'umum'], true)) {
            return $this->failResult('Target cashout tidak valid (gunakan kavling atau umum).');
        }

        $kavlingIdsDecoded = $this->decodeListInput($input['kavling_ids'] ?? null, 'kavling_ids');
        if ($kavlingIdsDecoded === null) {
            return $this->failResult('Format daftar kavling_ids tidak valid.');
        }

        $allocationsDecoded = $this->decodeListInput($input['allocations'] ?? null, 'allocations');
        if ($allocationsDecoded === null) {
            return $this->failResult('Format daftar alokasi tidak valid.');
        }

        $singleIdKavling = isset($input['id_kavling']) && $input['id_kavling'] !== '' && $input['id_kavling'] !== null
            ? (int) $input['id_kavling']
            : 0;

        if ($rawTargetType === 'umum') {
            if ($kavlingIdsDecoded !== [] || $allocationsDecoded !== [] || $singleIdKavling > 0) {
                return $this->failResult('Cashout Umum tidak boleh dicampur dengan pilihan kavling.');
            }

            return [
                'success'           => true,
                'header_id_kavling' => null,
                'allocations'       => [[
                    'target_type'     => 'umum',
                    'id_kavling'      => null,
                    'nominal'         => $total,
                    'allocation_type' => 'umum',
                ]],
            ];
        }

        $hasAnyKavlingInput = $kavlingIdsDecoded !== [] || $allocationsDecoded !== [] || $singleIdKavling > 0;
        if ($rawTargetType === '' && ! $hasAnyKavlingInput) {
            return [
                'success'           => true,
                'header_id_kavling' => null,
                'allocations'       => [[
                    'target_type'     => 'umum',
                    'id_kavling'      => null,
                    'nominal'         => $total,
                    'allocation_type' => 'umum',
                ]],
            ];
        }

        if (! $hasAnyKavlingInput) {
            return $this->failResult('Pilih minimal 1 kavling untuk cashout per kavling.');
        }

        $kavlingIdsFromList = [];
        $seenFromList       = [];
        foreach ($kavlingIdsDecoded as $rawKid) {
            $kid = is_numeric($rawKid) ? (int) $rawKid : 0;
            if ($kid <= 0) {
                return $this->failResult('Terdapat ID kavling yang tidak valid pada kavling_ids.');
            }
            if (isset($seenFromList[$kid])) {
                return $this->failResult("Kavling ID {$kid} tidak boleh dipilih lebih dari satu kali.");
            }
            $seenFromList[$kid]   = true;
            $kavlingIdsFromList[] = $kid;
        }

        $kavlingIdsFromAlloc = [];
        $manualNominals      = [];
        $seenFromAlloc       = [];
        foreach ($allocationsDecoded as $allocRow) {
            if (! is_array($allocRow)) {
                return $this->failResult('Format baris alokasi tidak valid.');
            }

            $rowTarget = strtolower(trim((string) ($allocRow['target_type'] ?? 'kavling')));
            if ($rowTarget === 'umum') {
                return $this->failResult('Tidak boleh mencampur target kavling dan umum dalam satu transaksi.');
            }

            $kid = isset($allocRow['id_kavling']) && is_numeric($allocRow['id_kavling']) ? (int) $allocRow['id_kavling'] : 0;
            if ($kid <= 0) {
                return $this->failResult('Setiap baris alokasi kavling wajib memiliki id_kavling yang valid.');
            }
            if (isset($seenFromAlloc[$kid])) {
                return $this->failResult("Kavling ID {$kid} duplikat pada daftar alokasi.");
            }
            $seenFromAlloc[$kid]   = true;
            $kavlingIdsFromAlloc[] = $kid;

            if (array_key_exists('nominal', $allocRow) && $allocRow['nominal'] !== '' && $allocRow['nominal'] !== null) {
                $manualNominals[$kid] = round($this->cleanNumeric($allocRow['nominal']), 2);
            }
        }

        if ($kavlingIdsFromList !== [] && $kavlingIdsFromAlloc !== []) {
            $sortedList  = $kavlingIdsFromList;
            $sortedAlloc = $kavlingIdsFromAlloc;
            sort($sortedList);
            sort($sortedAlloc);
            if ($sortedList !== $sortedAlloc) {
                return $this->failResult('Daftar kavling_ids dan allocations tidak konsisten.');
            }
        }

        $kavlingIds = $kavlingIdsFromAlloc !== []
            ? $kavlingIdsFromAlloc
            : ($kavlingIdsFromList !== [] ? $kavlingIdsFromList : [$singleIdKavling]);

        // Validasi semua kavling ada dan berasal dari proyek yang sama
        $projectMap = $this->repo->resolveProjectIdsByKavlings($kavlingIds);
        foreach ($kavlingIds as $kid) {
            if (! isset($projectMap[$kid])) {
                return $this->failResult("Kavling ID {$kid} tidak ditemukan.");
            }
            if ((int) $projectMap[$kid] !== $idProyek) {
                return $this->failResult("Kavling ID {$kid} bukan milik proyek yang dipilih.");
            }
        }

        $count          = count($kavlingIds);
        $allocationMode = strtolower(trim((string) ($input['allocation_mode'] ?? '')));

        if ($count === 1) {
            $singleKid = $kavlingIds[0];
            if ($allocationMode !== '' && ! in_array($allocationMode, ['direct', 'auto_equal', 'manual'], true)) {
                return $this->failResult('Mode alokasi tidak valid.');
            }

            if ($allocationMode === 'manual' || isset($manualNominals[$singleKid])) {
                if (! isset($manualNominals[$singleKid]) || $manualNominals[$singleKid] <= 0) {
                    return $this->failResult('Nominal alokasi manual harus lebih dari 0.');
                }
                if (abs($manualNominals[$singleKid] - $total) >= self::FLOAT_EPSILON) {
                    $diff = round(abs($total - $manualNominals[$singleKid]), 2);
                    return $this->failResult(
                        'Nominal alokasi manual (' . $this->formatRp($manualNominals[$singleKid]) . ') tidak sama dengan total cashout (' . $this->formatRp($total) . '), selisih ' . $this->formatRp($diff) . '.'
                    );
                }
            }

            return [
                'success'           => true,
                'header_id_kavling' => $singleKid,
                'allocations'       => [[
                    'target_type'     => 'kavling',
                    'id_kavling'      => $singleKid,
                    'nominal'         => $total,
                    'allocation_type' => 'direct',
                ]],
            ];
        }

        // Multi-kavling (> 1)
        if ($allocationMode === '') {
            $allocationMode = (count($manualNominals) === $count) ? 'manual' : 'auto_equal';
        }

        if (! in_array($allocationMode, ['auto_equal', 'manual'], true)) {
            return $this->failResult('Mode alokasi multi-kavling harus auto_equal atau manual.');
        }

        $allocations = [];

        if ($allocationMode === 'auto_equal') {
            $baseNominal = round(floor(round($total * 100) / $count) / 100, 2);
            if ($baseNominal <= 0) {
                return $this->failResult('Total nominal cashout terlalu kecil untuk dibagi rata ke ' . $count . ' kavling.');
            }

            $allocatedSoFar = 0.0;
            for ($i = 0; $i < $count; $i++) {
                if ($i === $count - 1) {
                    $rowNominal = round($total - $allocatedSoFar, 2);
                } else {
                    $rowNominal     = $baseNominal;
                    $allocatedSoFar = round($allocatedSoFar + $rowNominal, 2);
                }

                $allocations[] = [
                    'target_type'     => 'kavling',
                    'id_kavling'      => $kavlingIds[$i],
                    'nominal'         => $rowNominal,
                    'allocation_type' => 'auto_equal',
                ];
            }
        } else {
            $sum = 0.0;
            foreach ($kavlingIds as $kid) {
                if (! isset($manualNominals[$kid]) || $manualNominals[$kid] <= 0) {
                    return $this->failResult("Kavling ID {$kid} wajib memiliki nominal alokasi lebih dari 0 pada mode manual.");
                }
                $rowNominal = round($manualNominals[$kid], 2);
                $sum        = round($sum + $rowNominal, 2);

                $allocations[] = [
                    'target_type'     => 'kavling',
                    'id_kavling'      => $kid,
                    'nominal'         => $rowNominal,
                    'allocation_type' => 'manual',
                ];
            }

            if (abs($sum - $total) >= self::FLOAT_EPSILON) {
                $diff = round(abs($total - $sum), 2);
                return $this->failResult(
                    'Total alokasi manual (' . $this->formatRp($sum) . ') tidak sama dengan total cashout (' . $this->formatRp($total) . '), selisih ' . $this->formatRp($diff) . '.'
                );
            }
        }

        return [
            'success'           => true,
            'header_id_kavling' => null,
            'allocations'       => $allocations,
        ];
    }

    private function prepareSourceLinks(array $input, int $idProyek, float $total, array $allocationsToInsert = []): array
    {
        $sourcesDecoded = $this->decodeListInput($input['sources'] ?? null, 'sources');
        if ($sourcesDecoded === null) {
            return $this->failResult('Format data sumber pembayaran (sources) tidak valid.');
        }

        if ($sourcesDecoded === []) {
            return [
                'success' => true,
                'links'   => [],
            ];
        }

        $isDirectSingleKavling = count($allocationsToInsert) === 1
            && ($allocationsToInsert[0]['target_type'] ?? '') === 'kavling'
            && ($allocationsToInsert[0]['allocation_type'] ?? '') === 'direct';

        $links        = [];
        $seen         = [];
        $totalCovered = 0.0;

        foreach ($sourcesDecoded as $src) {
            if (! is_array($src)) {
                return $this->failResult('Setiap item sumber pembayaran harus berupa objek.');
            }

            $sourceType     = trim((string) ($src['source_type'] ?? ''));
            $sourceId       = isset($src['source_id']) && is_numeric($src['source_id']) ? (int) $src['source_id'] : 0;
            $nominalCovered = round($this->cleanNumeric($src['nominal_covered'] ?? 0), 2);

            if ($sourceType === '' || $sourceId <= 0) {
                return $this->failResult('Setiap sumber pembayaran wajib memiliki source_type dan source_id yang valid.');
            }

            $key = $sourceType . ':' . $sourceId;
            if (isset($seen[$key])) {
                return $this->failResult("Sumber pembayaran {$sourceType} #{$sourceId} tidak boleh duplikat dalam satu cashout.");
            }
            $seen[$key] = true;

            $detail = $this->sumberService->getSourceDetail($sourceType, $sourceId);
            if ($detail === null) {
                return $this->failResult("Sumber pembayaran {$sourceType} #{$sourceId} tidak ditemukan.");
            }

            if ($sourceType === SubkonSourceAdapter::SOURCE_TYPE) {
                $statusKontrak = (int) ($detail['status_kontrak'] ?? -1);
                if ($statusKontrak !== CashoutSubkonModel::STATUS_BERJALAN) {
                    return $this->failResult(
                        "Kontrak SPK Subkon untuk termin #{$sourceId} sudah tidak berstatus Berjalan (Void / Selesai / Ditutup) sehingga tidak dapat dicairkan."
                    );
                }

                $statusTermin = (int) ($detail['status_termin'] ?? -1);
                $isPaid       = (int) ($detail['is_paid'] ?? 0);
                if ($statusTermin !== CashoutSubkonDetailModel::STATUS_PENGAJUAN_DIREKSI || $isPaid === 1) {
                    return $this->failResult(
                        "Termin Subkon #{$sourceId} belum berstatus Diajukan ke Direksi (Siap Cair) atau sudah lunas dibayar."
                    );
                }

                $kavlingCount   = (int) ($detail['kavling_count'] ?? 0);
                $isMultiKavling = ! empty($detail['is_multi_kavling']) || $kavlingCount > 1;
                if ($isDirectSingleKavling && $isMultiKavling) {
                    return $this->failResult(
                        "Termin Subkon #{$sourceId} mencakup {$kavlingCount} kavling (multi-kavling). Pencairan wajib dilakukan melalui menu Cashout V2 (/keuangan/cashout) agar alokasi seluruh kavling tercatat akurat."
                    );
                }
            }

            if (in_array($sourceType, [PajakSourceAdapter::SOURCE_TYPE_PPH42, PajakSourceAdapter::SOURCE_TYPE_PPN], true)) {
                $nominalPajak = round((float) ($detail['nominal'] ?? 0), 2);
                if ($nominalPajak <= 0) {
                    return $this->failResult(
                        "Nominal pajak untuk sumber {$sourceType} #{$sourceId} belum diisi atau bernilai 0."
                    );
                }
            }

            if (! empty($detail['id_proyek']) && (int) $detail['id_proyek'] !== $idProyek) {
                return $this->failResult("Sumber pembayaran {$sourceType} #{$sourceId} bukan milik proyek yang dipilih.");
            }

            if ($nominalCovered <= 0) {
                return $this->failResult("Nominal covered untuk sumber {$sourceType} #{$sourceId} harus lebih dari 0.");
            }

            $nominalSisa = round((float) ($detail['nominal_sisa'] ?? 0), 2);
            if ($nominalCovered > $nominalSisa + self::FLOAT_EPSILON) {
                return $this->failResult(
                    "Nominal covered ({$this->formatRp($nominalCovered)}) melebihi sisa belum dicashout ({$this->formatRp($nominalSisa)}) untuk sumber {$sourceType} #{$sourceId}."
                );
            }

            $totalCovered = round($totalCovered + $nominalCovered, 2);
            $links[]      = [
                'source_type'      => $sourceType,
                'source_id'        => $sourceId,
                'nominal_covered'  => $nominalCovered,
                'nominal_snapshot' => round((float) ($detail['nominal'] ?? 0), 2),
                'id_spp'           => null,
            ];
        }

        if ($totalCovered > $total + self::FLOAT_EPSILON) {
            return $this->failResult(
                'Total nominal sumber pembayaran (' . $this->formatRp($totalCovered) . ') melebihi total cashout (' . $this->formatRp($total) . ').'
            );
        }

        return [
            'success' => true,
            'links'   => $links,
        ];
    }

    /**
     * @return array<int|string, mixed>|null null bila string JSON invalid
     */
    private function decodeListInput(mixed $raw, string $fieldName): ?array
    {
        if ($raw === null || $raw === '') {
            return [];
        }

        if (is_array($raw)) {
            return array_values($raw);
        }

        if (is_string($raw)) {
            $trimmed = trim($raw);
            if ($trimmed === '') {
                return [];
            }

            $decoded = json_decode($trimmed, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                return array_values($decoded);
            }

            if ($fieldName === 'kavling_ids' && ! str_starts_with($trimmed, '[') && ! str_starts_with($trimmed, '{')) {
                $parts = array_filter(array_map('trim', explode(',', $trimmed)), static fn (string $v): bool => $v !== '');
                return array_values($parts);
            }

            return null;
        }

        return null;
    }

    /**
     * @param array<int, array<string, mixed>> $allocations
     * @param array<int, array<string, mixed>> $kavlingMetaMap
     * @return array{target_type: string, allocation_type: string, kavling_count: int, kavling_summary: string}
     */
    private function summarizeTargets(array $allocations, mixed $legacyKavlingId = null, array $kavlingMetaMap = []): array
    {
        if ($allocations === []) {
            $legacyId  = ! empty($legacyKavlingId) ? (int) $legacyKavlingId : 0;
            $isKavling = $legacyId > 0;
            $summary   = 'Biaya Umum Proyek';
            if ($isKavling) {
                $resolvedLabel = trim((string) ($kavlingMetaMap[$legacyId]['kavling_label'] ?? ''));
                $summary       = $resolvedLabel !== '' ? $resolvedLabel : "Kavling #{$legacyId}";
            }

            return [
                'target_type'     => $isKavling ? 'kavling' : 'umum',
                'allocation_type' => $isKavling ? 'direct' : 'umum',
                'kavling_count'   => $isKavling ? 1 : 0,
                'kavling_summary' => $summary,
            ];
        }

        $first           = $allocations[0];
        $targetType      = (($first['target_type'] ?? 'kavling') === 'umum') ? 'umum' : 'kavling';
        $allocationType  = (string) ($first['allocation_type'] ?? ($targetType === 'umum' ? 'umum' : 'direct'));

        if ($targetType === 'umum') {
            return [
                'target_type'     => 'umum',
                'allocation_type' => 'umum',
                'kavling_count'   => 0,
                'kavling_summary' => 'Biaya Umum Proyek',
            ];
        }

        $labels = [];
        foreach ($allocations as $alloc) {
            $label = trim((string) ($alloc['kavling_label'] ?? ''));
            if ($label === '' && ! empty($alloc['id_kavling'])) {
                $label = 'Kavling #' . (int) $alloc['id_kavling'];
            }
            if ($label !== '') {
                $labels[] = $label;
            }
        }

        $count = count($allocations);
        if ($count === 1) {
            $summary = $labels[0] ?? 'Kavling';
        } elseif ($count === 2) {
            $summary = implode(', ', $labels);
        } else {
            $firstLabel = $labels[0] ?? 'Kavling';
            $summary    = "{$firstLabel} (+ " . ($count - 1) . ' kavling lainnya)';
        }

        return [
            'target_type'     => 'kavling',
            'allocation_type' => $allocationType,
            'kavling_count'   => $count,
            'kavling_summary' => $summary,
        ];
    }

    /**
     * @param array<int|string, array<int, array<string, mixed>>> $allocMap
     * @param array<int, array<string, mixed>> $rows
     * @return array<int, array<string, mixed>>
     */
    private function loadKavlingMetaMapForAllocationMap(array $allocMap, array $rows = []): array
    {
        $kavlingIds = [];
        foreach ($allocMap as $allocations) {
            foreach ($allocations as $alloc) {
                if (($alloc['target_type'] ?? 'kavling') !== 'kavling') {
                    continue;
                }
                $idKavling = (int) ($alloc['id_kavling'] ?? 0);
                if ($idKavling > 0) {
                    $kavlingIds[$idKavling] = $idKavling;
                }
            }
        }
        foreach ($rows as $row) {
            $idKavling = (int) ($row['id_kavling'] ?? 0);
            if ($idKavling > 0) {
                $kavlingIds[$idKavling] = $idKavling;
            }
        }

        if ($kavlingIds === []) {
            return [];
        }

        return $this->repo->getKavlingMetaMapByIds(array_values($kavlingIds));
    }

    /**
     * @param array<int, array<string, mixed>> $allocations
     * @param array<int, array<string, mixed>> $kavlingMetaMap
     * @return array<int, array<string, mixed>>
     */
    private function enrichAllocationsWithKavlingMeta(array $allocations, array $kavlingMetaMap): array
    {
        foreach ($allocations as &$alloc) {
            if (($alloc['target_type'] ?? 'kavling') !== 'kavling') {
                $alloc['nama_tipe']     = null;
                $alloc['tipe_rumah']    = null;
                $alloc['no_tipe_rumah'] = null;
                continue;
            }

            $idKavling = (int) ($alloc['id_kavling'] ?? 0);
            $meta      = $idKavling > 0 ? ($kavlingMetaMap[$idKavling] ?? null) : null;

            if ($meta !== null) {
                if (($meta['kavling_label'] ?? '') !== '') {
                    $alloc['kavling_label'] = $meta['kavling_label'];
                }
                $namaTipe               = $this->nullableString($meta['nama_tipe'] ?? null);
                $noTipeRumah            = $this->nullableString($meta['no_tipe_rumah'] ?? null);
                $alloc['nama_tipe']     = $namaTipe;
                $alloc['tipe_rumah']    = $namaTipe;
                $alloc['no_tipe_rumah'] = $noTipeRumah;
            } else {
                $alloc['nama_tipe']     = $this->nullableString($alloc['nama_tipe'] ?? ($alloc['tipe_rumah'] ?? null));
                $alloc['tipe_rumah']    = $alloc['nama_tipe'];
                $alloc['no_tipe_rumah'] = $this->nullableString($alloc['no_tipe_rumah'] ?? null);
            }
        }
        unset($alloc);

        return $allocations;
    }

    private function canCurrentUserAccessLampiran(?int $actorId = null): bool
    {
        if (function_exists('logged_in') && logged_in()) {
            return function_exists('in_groups') && in_groups(['1', '2', '3', '9']);
        }

        if (function_exists('in_groups') && in_groups(['1', '2', '3', '9'])) {
            return true;
        }

        if ($actorId !== null && $actorId > 0) {
            try {
                if ($this->db->tableExists('auth_groups_users')) {
                    return $this->getFileAccessService()->canAccessForUser($actorId, [1, 2, 3, 9]);
                }
            } catch (Throwable) {
                return false;
            }
        }

        return false;
    }

    private function buildSignedLampiranUrl(int $idCashout, bool $download = false, ?int $actorId = null): string
    {
        if (! function_exists('site_url')) {
            helper('url');
        }

        return $this->getFileAccessService()->signedUrl('cashout_lampiran', $idCashout, 3600, null, $download, $actorId);
    }

    private function isValidDate(string $value): bool
    {
        $value = trim($value);
        if ($value === '' || strlen($value) !== 10) {
            return false;
        }

        $date = \DateTime::createFromFormat('Y-m-d', $value);

        return $date !== false && $date->format('Y-m-d') === $value;
    }

    private function validateCoaSelection(int $idCoa, int $idProyek, string $label, string $field): array
    {
        $coa = $this->coaRepo->findById($idCoa);
        if (! $coa) {
            return ['error' => $this->failResult("{$label} tidak ditemukan.", 422, [$field => "{$label} tidak ditemukan."])];
        }
        if ((int) $coa->id_proyek !== $idProyek) {
            return ['error' => $this->failResult("{$label} bukan milik proyek transaksi ini.", 422, [$field => "{$label} bukan milik proyek transaksi ini."])];
        }
        if ((int) $coa->is_active !== 1) {
            return ['error' => $this->failResult("{$label} yang dipilih sedang nonaktif.", 422, [$field => "{$label} yang dipilih sedang nonaktif."])];
        }
        if ((int) $coa->is_header === 1) {
            $msg = $field === 'id_coa'
                ? 'Akun COA header tidak boleh dipilih. Pilih akun detail (leaf).'
                : 'Akun COA kas/bank tidak boleh berupa akun header.';

            return ['error' => $this->failResult($msg, 422, [$field => $msg])];
        }

        return ['coa' => $coa];
    }

    private function failResult(string $message, int $statusCode = 422, array $errors = []): array
    {
        $result = [
            'success'     => false,
            'messages'    => $message,
            'status_code' => $statusCode,
        ];
        if ($errors !== []) {
            $result['errors'] = $errors;
        }

        return $result;
    }

    private function formatRp(float $amount): string
    {
        return 'Rp ' . number_format($amount, 2, '.', ',');
    }

    private function nullableString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $str = trim((string) $value);

        return $str === '' ? null : $str;
    }

    private function cleanNumeric(mixed $value): float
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

    private function getKonsumenService(): KonsumenService
    {
        if ($this->konsumenService === null) {
            $this->konsumenService = new KonsumenService();
        }

        return $this->konsumenService;
    }

    private function getFileAccessService(): FileAccessService
    {
        if ($this->fileAccessService === null) {
            $this->fileAccessService = new FileAccessService($this->db);
        }

        return $this->fileAccessService;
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

    private function syncPajakLedgerFromLinks(array $links, ?int $actorId = null): void
    {
        $pajakIds = [];
        foreach ($links as $link) {
            $sourceType = (string) ($link['source_type'] ?? '');
            if (! in_array($sourceType, [PajakSourceAdapter::SOURCE_TYPE_PPH42, PajakSourceAdapter::SOURCE_TYPE_PPN], true)) {
                continue;
            }
            $sourceId = (int) ($link['source_id'] ?? 0);
            if ($sourceId > 0) {
                $pajakIds[$sourceId] = true;
            }
        }

        foreach (array_keys($pajakIds) as $pajakId) {
            $this->ledgerService->syncExpensesFromPajak((int) $pajakId, $actorId);
        }
    }

    private function voucherNumberExists(string $noVoucher): bool
    {
        return $this->db->table('cashout')
            ->where('no_voucher', $noVoucher)
            ->countAllResults() > 0;
    }

    private function getCashoutSubkonService(): CashoutSubkonService
    {
        if ($this->cashoutSubkonService === null) {
            $this->cashoutSubkonService = new CashoutSubkonService(
                $this->notif,
                null,
                null,
                $this->db,
                $this->sourceRepo
            );
        }

        return $this->cashoutSubkonService;
    }
}
