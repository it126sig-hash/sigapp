<?php

namespace App\Services\Keuangan\Cashout;

use App\Models\ChecklistSubItemModel;
use App\Models\ProyekModel;
use App\Repositories\Keuangan\Cashout\CashoutKavlingRepo;
use App\Services\FileAccessService;
use CodeIgniter\Database\BaseConnection;

class CashoutKavlingService
{
    protected CashoutKavlingRepo $repo;
    protected ?BaseConnection $db = null;
    protected ?ProyekModel $proyekModel = null;
    protected ?ChecklistSubItemModel $siModel = null;
    protected ?FileAccessService $fileAccessService = null;

    public function __construct(
        ?CashoutKavlingRepo $repo = null,
        ?BaseConnection $db = null,
        ?ProyekModel $proyekModel = null,
        ?ChecklistSubItemModel $siModel = null,
        ?FileAccessService $fileAccessService = null
    ) {
        $this->repo = $repo ?? new CashoutKavlingRepo();
        $this->db = $db;
        $this->proyekModel = $proyekModel;
        $this->siModel = $siModel;
        $this->fileAccessService = $fileAccessService;
    }

    public function getIndexData(?int $idProyek): array
    {
        return [
            'title' => 'Rekap Cashout per Kavling',
            'proyek' => $idProyek ? $this->getProyekModel()->find($idProyek) : null,
            'pph' => $this->getDb()->table('pph')->where('deleted_at', null)->get()->getResult(),
            'ppn' => $this->getDb()->table('ppn')->where('deleted_at', null)->get()->getResult(),
            'list' => $this->getChecklistSubitemsForCurrentUser(),
        ];
    }

    public function getMetaPayload(?int $idProyek): array
    {
        helper('auth');
        $canKeuangan = function_exists('in_groups') && in_groups(['1', '3']);
        $canProduksi = function_exists('in_groups') && in_groups(['1', '7']);
        $canPajak = function_exists('in_groups') && in_groups(['1', '3', '10']);

        $proyek = $idProyek ? $this->getProyekModel()->find($idProyek) : null;
        $locationOptions = $this->repo->getClusterJalanOptions($idProyek);

        return [
            'active_project' => $proyek ? [
                'id' => (int) $proyek->id_proyek,
                'name' => (string) ($proyek->nama_proyek ?? ''),
            ] : null,
            'cluster_options' => $locationOptions['clusters'],
            'jalan_options' => $locationOptions['jalan'],
            'pph' => $this->getDb()->table('pph')->where('deleted_at', null)->get()->getResult(),
            'ppn' => $this->getDb()->table('ppn')->where('deleted_at', null)->get()->getResult(),
            'checklist_subitems' => $this->getChecklistSubitemsForCurrentUser(),
            'permissions' => [
                'can_view' => true,
                'can_keuangan' => $canKeuangan,
                'can_produksi' => $canProduksi,
                'can_pajak' => $canPajak,
            ],
        ];
    }

    public function getDataTables(array $var): array
    {
        helper('auth');
        $var = $this->normalizeDataTablesParams($var);
        $canKeuangan = in_groups(['1', '3']);
        $canProduksi = in_groups(['1', '7']);
        $canPajak = in_groups(['1', '3', '10']);

        $result = $this->repo->getDataTables($var);
        $rows = [];
        $no = (int) ($var['start'] ?? 0);

        foreach ($result['rows'] as $row) {
            $no++;

            $payload = htmlspecialchars(json_encode([
                'id_kavling' => (int) $row->id_kavling,
                'id_mkdt' => $row->id_mkdt ? (int) $row->id_mkdt : null,
                'nama_jalan' => $row->nama_jalan,
                'no_kavling' => $row->no_kavling,
                'no_tipe_rumah' => $row->no_tipe_rumah,
                'tipe_rumah' => $row->tipe_rumah,
                'status_mkdt' => $row->status_mkdt,
            ]), ENT_QUOTES, 'UTF-8');

            $totalCashout = (float) $row->total_cashout_keu;
            $totalProduksi = (float) $row->total_produksi;
            $totalSubkon = (float) $row->total_subkon;
            $totalMgm = (float) $row->total_mgm;
            $totalPajak = (float) $row->total_pajak;
            $grandTotal = $totalCashout + $totalProduksi + $totalSubkon + $totalMgm;

            $detailCell = '<button type="button" class="btn btn-sm btn-outline-secondary btn-ck-detail" data-id-kavling="' . (int) $row->id_kavling . '"><i class="fa fa-chevron-down"></i></button>';
            if ($canKeuangan) {
                $detailCell .= $this->actionButton('ck-open-cashout', $payload, 'fa-money-bill-wave', 'primary', 'Bayar Keuangan');
            }
            if ($canProduksi && !empty($row->id_mkdt)) {
                $detailCell .= $this->actionButton('ck-open-produksi', $payload, 'fa-industry', 'warning', 'Bayar Produksi');
            }
            if ($canPajak && !empty($row->id_mkdt)) {
                $detailCell .= $this->actionButton('ck-open-pajak', $payload, 'fa-file-invoice-dollar', 'info', 'Bayar Pajak');
            }

            $rows[] = [
                $detailCell,
                $no,
                '<strong>' . $this->escape($row->nama_jalan) . ' No ' . $this->escape($row->no_kavling) . '</strong>',
                $this->escape($row->nama_konsumen ?: '-'),
                $this->nominalButton($totalCashout, 'ck-open-cashout', $payload),
                $this->nominalButton($totalProduksi, 'ck-open-produksi', $payload, empty($row->id_mkdt)),
                $this->formatNumber($totalSubkon) . ' <a href="' . base_url('cashout/subkon') . '" target="_blank" class="d-block small">Lihat SPK &rarr;</a>',
                $this->formatNumber($totalMgm),
                $this->nominalButton($totalPajak, 'ck-open-pajak', $payload, empty($row->id_mkdt)),
                '<strong>' . $this->formatNumber($grandTotal) . '</strong>',
            ];
        }

        return [
            'token' => csrf_hash(),
            'draw' => (int) ($var['draw'] ?? 1),
            'recordsTotal' => $result['recordsTotal'],
            'recordsFiltered' => $result['recordsFiltered'],
            'data' => $rows,
        ];
    }

    public function getDataTablesRaw(array $var): array
    {
        helper('auth');
        $var = $this->normalizeDataTablesParams($var);
        $canKeuangan = function_exists('in_groups') && in_groups(['1', '3']);
        $canProduksi = function_exists('in_groups') && in_groups(['1', '7']);
        $canPajak = function_exists('in_groups') && in_groups(['1', '3', '10']);

        $result = $this->repo->getDataTables($var);
        $items = [];

        foreach ($result['rows'] as $row) {
            $totalCashout = (float) $row->total_cashout_keu;
            $totalProduksi = (float) $row->total_produksi;
            $totalSubkon = (float) $row->total_subkon;
            $totalMgm = (float) $row->total_mgm;
            $totalPajak = (float) $row->total_pajak;
            $grandTotal = $totalCashout + $totalProduksi + $totalSubkon + $totalMgm;

            $namaJalan = trim((string) ($row->nama_jalan ?? ''));
            $noKavling = trim((string) ($row->no_kavling ?? ''));
            if ($namaJalan !== '' && $noKavling !== '') {
                $kavlingLabel = "{$namaJalan} No {$noKavling}";
            } elseif ($namaJalan !== '') {
                $kavlingLabel = $namaJalan;
            } elseif ($noKavling !== '') {
                $kavlingLabel = "No {$noKavling}";
            } else {
                $kavlingLabel = '';
            }

            $tipeRumah = (string) ($row->tipe_rumah ?? '');
            $namaTipe = trim((string) ($row->nama_tipe ?? $tipeRumah));

            $items[] = [
                'id_kavling' => (int) $row->id_kavling,
                'id_cluster' => isset($row->id_cluster) && $row->id_cluster !== null ? (int) $row->id_cluster : null,
                'nama_cluster' => (string) ($row->nama_cluster ?? ''),
                'id_jalan' => isset($row->id_jalan) && $row->id_jalan !== null ? (int) $row->id_jalan : null,
                'id_mkdt' => $row->id_mkdt ? (int) $row->id_mkdt : null,
                'nama_jalan' => $namaJalan,
                'no_kavling' => $noKavling,
                'kavling_label' => $kavlingLabel,
                'no_tipe_rumah' => (string) ($row->no_tipe_rumah ?? ''),
                'tipe_rumah' => $tipeRumah,
                'nama_tipe' => $namaTipe,
                'status_mkdt' => (string) ($row->status_mkdt ?? ''),
                'nama_konsumen' => (string) ($row->nama_konsumen ?? ''),
                'total_cashout_keu' => $totalCashout,
                'total_produksi' => $totalProduksi,
                'total_subkon' => $totalSubkon,
                'total_mgm' => $totalMgm,
                'total_pajak' => $totalPajak,
                'grand_total' => $grandTotal,
                'permissions' => [
                    'can_keuangan' => $canKeuangan,
                    'can_produksi' => $canProduksi && !empty($row->id_mkdt),
                    'can_pajak' => $canPajak && !empty($row->id_mkdt),
                ],
            ];
        }

        $total = (int) $result['recordsFiltered'];
        $perPage = (int) ($var['per_page'] ?? 25);
        $page = (int) ($var['page'] ?? 1);
        $totalPages = ($total > 0 && $perPage > 0) ? (int) ceil($total / $perPage) : 0;

        return [
            'items' => $items,
            'meta' => [
                'page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'total_pages' => $totalPages,
                'draw' => (int) ($var['draw'] ?? 1),
                'recordsTotal' => (int) $result['recordsTotal'],
                'recordsFiltered' => $total,
            ],
        ];
    }

    public function getDetailList(int $idKavling, ?int $actorId = null, ?bool $canAccessLampiran = null): array
    {
        if ($idKavling <= 0) {
            return [
                'status' => 'error',
                'message' => 'ID kavling tidak valid',
            ];
        }

        if (! function_exists('site_url')) {
            helper('url');
        }

        $allowLampiran = $canAccessLampiran ?? $this->canCurrentUserAccessLampiran($actorId);
        $rows = $this->repo->getDetailList($idKavling);

        return [
            'status' => 'success',
            'data' => array_map(function ($row) use ($allowLampiran, $actorId) {
                $idCashout    = isset($row->id_cashout) && (int) $row->id_cashout > 0 ? (int) $row->id_cashout : null;
                $lampiranPath = trim((string) ($row->lampiran_path ?? ''));
                $hasLampiran  = in_array($row->source_type ?? null, ['cashout_keuangan', 'cashout_subkon_v2', 'cashout_pajak_v2'], true)
                    && $lampiranPath !== ''
                    && $idCashout !== null;

                return [
                    'tanggal'               => $row->tanggal,
                    'nominal'               => (float) $row->nominal,
                    'keterangan'            => (string) ($row->keterangan ?? ''),
                    'departemen'            => $row->departemen,
                    'item'                  => (string) ($row->item ?? ''),
                    'source_type'           => $row->source_type ?? null,
                    'id_cashout'            => $idCashout,
                    'no_voucher'            => $row->no_voucher ?? null,
                    'coa_no_akun'           => $row->coa_no_akun ?? null,
                    'coa_nama_akun'         => $row->coa_nama_akun ?? null,
                    'coa_kas_no_akun'       => $row->coa_kas_no_akun ?? null,
                    'coa_kas_nama_akun'     => $row->coa_kas_nama_akun ?? null,
                    'penerima'              => $row->penerima ?? null,
                    'allocation_type'       => $row->allocation_type ?? null,
                    'total_header'          => isset($row->total_header) ? (float) $row->total_header : null,
                    'kavling_count'         => isset($row->kavling_count) ? (int) $row->kavling_count : null,
                    'has_lampiran'          => $hasLampiran,
                    'lampiran_path'         => $hasLampiran ? $lampiranPath : null,
                    'lampiran_name'         => $hasLampiran ? ($row->lampiran_name ?? null) : null,
                    'lampiran_access_url'   => ($allowLampiran && $hasLampiran)
                        ? $this->getFileAccessService()->signedUrl('cashout_lampiran', $idCashout, 3600, null, false, $actorId)
                        : null,
                    'lampiran_download_url' => ($allowLampiran && $hasLampiran)
                        ? $this->getFileAccessService()->signedUrl('cashout_lampiran', $idCashout, 3600, null, true, $actorId)
                        : null,
                ];
            }, $rows),
        ];
    }

    private function canCurrentUserAccessLampiran(?int $actorId = null): bool
    {
        if (! function_exists('in_groups')) {
            helper('auth');
        }

        if (function_exists('logged_in') && logged_in()) {
            return function_exists('in_groups') && in_groups(['1', '2', '3', '9']);
        }

        if (function_exists('in_groups') && in_groups(['1', '2', '3', '9'])) {
            return true;
        }

        if ($actorId !== null && $actorId > 0) {
            try {
                if ($this->getDb()->tableExists('auth_groups_users')) {
                    return $this->getFileAccessService()->canAccessForUser($actorId, [1, 2, 3, 9]);
                }
            } catch (\Throwable) {
                return false;
            }
        }

        return false;
    }

    private function getFileAccessService(): FileAccessService
    {
        return $this->fileAccessService ??= new FileAccessService($this->db);
    }

    private function normalizeDataTablesParams(array $var): array
    {
        $search = $var['search'] ?? '';
        if (! is_array($search)) {
            $search = ['value' => trim((string) $search)];
        } elseif (! array_key_exists('value', $search)) {
            $search['value'] = '';
        } else {
            $search['value'] = trim((string) $search['value']);
        }

        $hasPage = array_key_exists('page', $var) && $var['page'] !== '' && $var['page'] !== null;
        $hasPerPage = array_key_exists('per_page', $var) && $var['per_page'] !== '' && $var['per_page'] !== null;

        if ($hasPage || $hasPerPage) {
            $fallbackLength = isset($var['length']) && (int) $var['length'] > 0 ? (int) $var['length'] : 25;
            $perPage = $hasPerPage ? (int) $var['per_page'] : $fallbackLength;
            $perPage = max(1, min(200, $perPage));
            $page = $hasPage ? max(1, (int) $var['page']) : 1;
            $start = ($page - 1) * $perPage;
            $length = $perPage;
        } else {
            $start = max(0, (int) ($var['start'] ?? 0));
            $length = isset($var['length']) ? (int) $var['length'] : 25;
            $perPage = $length > 0 ? $length : 25;
            $page = (int) floor($start / $perPage) + 1;
        }

        $idCluster = isset($var['id_cluster']) && $var['id_cluster'] !== '' && (int) $var['id_cluster'] > 0
            ? (int) $var['id_cluster']
            : null;
        $idJalan = isset($var['id_jalan']) && $var['id_jalan'] !== '' && (int) $var['id_jalan'] > 0
            ? (int) $var['id_jalan']
            : null;

        return array_merge($var, [
            'draw' => (int) ($var['draw'] ?? 1),
            'start' => $start,
            'length' => $length,
            'page' => $page,
            'per_page' => $perPage,
            'id_cluster' => $idCluster,
            'id_jalan' => $idJalan,
            'search' => $search,
            'order' => is_array($var['order'] ?? null) ? $var['order'] : [],
            'columns' => is_array($var['columns'] ?? null) ? $var['columns'] : [],
        ]);
    }

    private function getChecklistSubitemsForCurrentUser(): array
    {
        helper('auth');
        if (! function_exists('in_groups') || ! in_groups(['1', '7', '8'])) {
            return [];
        }

        return $this->getSiModel()
            ->select('
                checklist_group.nama_group,
                checklist_item.nama_item,
                checklist_subitem.id_subitem,
                checklist_subitem.nama_subitem,
            ')
            ->join('checklist_item', 'checklist_item.id_item = checklist_subitem.id_item')
            ->join('checklist_group', 'checklist_item.id_group = checklist_group.id_group')
            ->where('checklist_item.is_active = 1')
            ->where('checklist_group.is_active = 1')
            ->where('checklist_subitem.is_active = 1')
            ->orderBy('checklist_item.id_group', 'asc')
            ->orderBy('checklist_item.id_item', 'asc')
            ->findAll();
    }

    private function getDb(): BaseConnection
    {
        return $this->db ??= \Config\Database::connect();
    }

    private function getProyekModel(): ProyekModel
    {
        return $this->proyekModel ??= new ProyekModel();
    }

    private function getSiModel(): ChecklistSubItemModel
    {
        return $this->siModel ??= new ChecklistSubItemModel();
    }

    private function nominalButton(float $value, string $class, string $payload, bool $disabled = false): string
    {
        if ($disabled) {
            return $this->formatNumber($value) . '<br><small class="text-muted">Belum ada konsumen</small>';
        }

        return '<button type="button" class="btn btn-link p-0 ' . $class . '" data-payload="' . $payload . '">'
            . $this->formatNumber($value)
            . '</button>';
    }

    private function actionButton(string $class, string $payload, string $icon, string $color, string $title): string
    {
        return '<button type="button" class="btn btn-sm btn-outline-' . $color . ' ' . $class . ' ml-1" data-payload="' . $payload . '" title="' . $title . '"><i class="fa ' . $icon . '"></i></button>';
    }

    private function formatNumber(float $value): string
    {
        return number_format($value, 0, '.', ',');
    }

    private function escape(?string $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}
