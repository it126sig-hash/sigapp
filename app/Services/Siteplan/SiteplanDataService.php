<?php

namespace App\Services\Siteplan;

use App\Repositories\Siteplan\OthersRepository;
use App\Repositories\Transaksi\KavlingRepository;
use App\Services\FileAccessService;

class SiteplanDataService
{
    private KavlingRepository $kavlingRepository;
    private OthersRepository $othersRepository;
    private SiteplanVisualStatusService $visualStatusService;
    private TargetSiteplanService $targetSiteplanService;
    private FileAccessService $fileAccessService;

    public function __construct(
        ?KavlingRepository $kavlingRepository = null,
        ?OthersRepository $othersRepository = null,
        ?SiteplanVisualStatusService $visualStatusService = null,
        ?TargetSiteplanService $targetSiteplanService = null,
        ?FileAccessService $fileAccessService = null
    ) {
        $this->kavlingRepository = $kavlingRepository ?? new KavlingRepository();
        $this->othersRepository = $othersRepository ?? new OthersRepository();
        $this->visualStatusService = $visualStatusService ?? new SiteplanVisualStatusService();
        $this->targetSiteplanService = $targetSiteplanService ?? new TargetSiteplanService();
        $this->fileAccessService = $fileAccessService ?? new FileAccessService();
    }

    public function getKavlings(array $params): array
    {
        $idProyek = (int) ($params['id_proyek'] ?? 0);
        $idRole = (int) ($params['id_role'] ?? 0);
        $tahunTarget = !empty($params['tahun_target']) && (int) $params['tahun_target'] > 0
            ? (int) $params['tahun_target']
            : null;
        $clusterIds = self::normalizeIdList($params['id_cluster'] ?? null);
        $jalanIds = self::normalizeIdList($params['id_jalan'] ?? null);
        $filters = $this->categoryFilters($params);

        $data = $this->kavlingRepository->getAll($idProyek, $clusterIds ?: null, $jalanIds ?: null, $idRole, $filters);
        if ($idRole === 0) {
            $data = $this->visualStatusService->appendVisualRows($data);
        }

        return [
            'data' => $data,
            'target_kavling' => $this->targetSiteplanService->getKavlingTargetMap($idProyek, $tahunTarget),
            'target_years' => $this->targetSiteplanService->getAvailableYears($idProyek),
        ];
    }

    public function getOthers(array $params): array
    {
        $id = self::normalizeOptionalId($params['id_kavling'] ?? null);
        $idProyek = (int) ($params['id_proyek'] ?? 0);
        $clusterIds = self::normalizeIdList($params['id_cluster'] ?? null);
        $othersRows = $this->othersRepository->getAll($id, $idProyek, $clusterIds, $this->categoryFilters($params));

        $othersIds = [];
        foreach ($othersRows as $row) {
            $rowId = is_object($row)
                ? (int) ($row->id ?? 0)
                : (is_array($row) ? (int) ($row['id'] ?? 0) : 0);
            if ($rowId > 0) {
                $othersIds[] = $rowId;
            }
        }

        $segmentsMap = $othersIds !== []
            ? $this->othersRepository->getSegmentsByOthersIds($othersIds)
            : [];

        foreach ($othersRows as $index => $row) {
            if (is_object($row)) {
                $rowId = (int) ($row->id ?? 0);
                $row->segments = $rowId > 0 ? ($segmentsMap[$rowId] ?? []) : [];
            } elseif (is_array($row)) {
                $rowId = (int) ($row['id'] ?? 0);
                $othersRows[$index]['segments'] = $rowId > 0 ? ($segmentsMap[$rowId] ?? []) : [];
            }
        }

        $result = [
            'data' => $othersRows,
            'history' => [],
            'history_total' => 0,
            'history_limit' => 0,
            'history_offset' => 0,
            'history_next_offset' => 0,
            'history_has_more' => false,
        ];

        if ($id === null || !$this->othersRepository->hasProgressHistory()) {
            return $result;
        }

        $limit = max(1, min(200, (int) ($params['history_limit'] ?? 10)));
        $offset = max(0, (int) ($params['history_offset'] ?? 0));
        $total = $this->othersRepository->countProgressHistory($id);
        $history = $this->othersRepository->getProgressHistory($id, $limit, $offset);

        $signedUserId = isset($params['user_id']) && (int) $params['user_id'] > 0
            ? (int) $params['user_id']
            : null;

        foreach ($history as $item) {
            $item->foto_urls = $this->fileAccessService->pathUrlsFromDelimitedString(
                $item->foto ?? '',
                'produksi_jalan_progress',
                true,
                $signedUserId
            );
        }

        $result['history'] = $history;
        $result['history_total'] = $total;
        $result['history_limit'] = $limit;
        $result['history_offset'] = $offset;
        $result['history_next_offset'] = $offset + count($history);
        $result['history_has_more'] = $result['history_next_offset'] < $total;

        return $result;
    }

    public static function normalizeIdList($value): array
    {
        $values = is_array($value) ? $value : (($value === null || $value === '') ? [] : [$value]);
        $ids = [];

        foreach ($values as $item) {
            $id = filter_var($item, FILTER_VALIDATE_INT);
            if ($id !== false && $id > 0) {
                $ids[(int) $id] = (int) $id;
            }
        }

        return array_values($ids);
    }

    private static function normalizeOptionalId($value): ?int
    {
        $id = filter_var($value, FILTER_VALIDATE_INT);
        return ($id !== false && $id > 0) ? (int) $id : null;
    }

    private function categoryFilters(array $params): array
    {
        return [
            'kategori' => is_array($params['kategori'] ?? null) ? $params['kategori'] : [],
            'periode_mulai' => $params['periode_mulai'] ?? null,
            'periode_selesai' => $params['periode_selesai'] ?? null,
            'status_masalah' => $params['status_masalah'] ?? null,
            'periode_masalah_jenis' => $params['periode_masalah_jenis'] ?? null,
        ];
    }
}
