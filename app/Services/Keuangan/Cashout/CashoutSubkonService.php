<?php

namespace App\Services\Keuangan\Cashout;

use App\Enums\NotificationEvent;
use App\Models\CashoutSubkonDetailModel;
use App\Models\CashoutSubkonModel;
use App\Repositories\Keuangan\Cashout\CashoutSubkonRepo;
use App\Repositories\Keuangan\CashoutSourceRepository;
use App\Repositories\Transaksi\KavlingRepository;
use App\Services\FileAccessService;
use App\Services\Notifikasi\NotifikasiService;
use App\Services\StorageService;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\HTTP\IncomingRequest;

class CashoutSubkonService
{
    protected CashoutSubkonRepo $repo;
    protected KavlingRepository $kavlingRepo;
    protected BaseConnection $db;
    protected CashoutSourceRepository $cashoutSourceRepo;
    protected $storageService;
    protected $fileAccessService;
    protected NotifikasiService $notifikasiService;

    public function __construct(
        ?NotifikasiService $notifikasiService = null,
        ?CashoutSubkonRepo $repo = null,
        ?KavlingRepository $kavlingRepo = null,
        ?BaseConnection $db = null,
        ?CashoutSourceRepository $cashoutSourceRepo = null
    ) {
        $this->db = $db ?? \Config\Database::connect();
        $this->cashoutSourceRepo = $cashoutSourceRepo ?? new CashoutSourceRepository($this->db);
        $this->repo = $repo ?? new CashoutSubkonRepo($this->db, null, $this->cashoutSourceRepo);
        $this->kavlingRepo = $kavlingRepo ?? new KavlingRepository($this->db);
        $this->storageService = new StorageService();
        $this->fileAccessService = new FileAccessService();
        $this->notifikasiService = $notifikasiService ?? new NotifikasiService();
    }

    public function getIndexData(): array
    {
        return [
            'title' => 'Cashout Subkon',
        ];
    }

    public function getMetaPayload(?int $idProyek = null): array
    {
        helper('auth');
        $isAdmin = function_exists('in_groups') && in_groups(['1']);
        $isKeuangan = $isAdmin || (function_exists('in_groups') && in_groups(['3']));
        $isProduksi = $isAdmin || (function_exists('in_groups') && in_groups(['7']));
        $canView = $isAdmin || $isKeuangan || $isProduksi;

        $contractStatuses = [
            ['value' => CashoutSubkonModel::STATUS_BERJALAN, 'label' => 'Berjalan'],
            ['value' => CashoutSubkonModel::STATUS_SELESAI, 'label' => 'Selesai Penuh'],
            ['value' => CashoutSubkonModel::STATUS_SELESAI_SEBAGIAN, 'label' => 'Selesai Sebagian / Ganti Subkon'],
            ['value' => CashoutSubkonModel::STATUS_VOID, 'label' => 'Void / Dibatalkan'],
        ];

        $detailStatuses = [
            ['value' => CashoutSubkonDetailModel::STATUS_TERBIT_SPK, 'label' => 'SPK Terbit / Menunggu Kontrabon'],
            ['value' => CashoutSubkonDetailModel::STATUS_KONTRABON, 'label' => 'Kontrabon / Jatuh Tempo'],
            ['value' => CashoutSubkonDetailModel::STATUS_SPP, 'label' => 'SPP Diajukan'],
            ['value' => CashoutSubkonDetailModel::STATUS_PENGAJUAN_DIREKSI, 'label' => 'Diajukan ke Direksi / Siap Cair'],
            ['value' => CashoutSubkonDetailModel::STATUS_DIBAYAR, 'label' => 'Lunas / Dibayar'],
            ['value' => CashoutSubkonDetailModel::STATUS_VOID, 'label' => 'Dibatalkan / Void'],
        ];

        $legacyStatuses = array_map(
            static fn (array $item): array => [
                'value' => (string) $item['value'],
                'label' => $item['label'],
            ],
            $contractStatuses
        );

        $locationOptions = $this->repo->getClusterJalanOptions($idProyek);
        $subkonOptions = $this->repo->getSubkonOptions();

        return [
            'contract_statuses' => $contractStatuses,
            'detail_statuses' => $detailStatuses,
            'statuses' => $legacyStatuses,
            'termin_statuses' => $detailStatuses,
            'cluster_options' => $locationOptions['clusters'],
            'jalan_options' => $locationOptions['jalan'],
            'subkon_options' => $subkonOptions,
            'queue_counts' => $this->repo->getQueueCounts($idProyek),
            'permissions' => [
                'can_view' => $canView,
                'can_manage' => $isKeuangan || $isProduksi,
                'can_create_spk' => $isProduksi,
                'can_catat_kontrabon' => $isKeuangan,
                'can_turun_jatuh_tempo' => $isKeuangan,
                'can_ajukan_spp' => $isProduksi,
                'can_ajukan_direksi' => $isKeuangan,
                'can_ajukan_pencairan' => $isKeuangan,
                'can_cairkan_cashout' => $isKeuangan,
                'can_pembayaran' => $isKeuangan,
                'can_revert_kontrabon' => $isKeuangan,
                'can_revert_spp' => $isProduksi,
                'can_revert_direksi' => $isKeuangan,
                'can_close_or_replace' => $isKeuangan || $isProduksi,
            ],
            'cashout_v2_url' => site_url('keuangan/cashout'),
            'sumber_pembayaran_url' => site_url('keuangan/sumber-pembayaran'),
        ];
    }

    public function getDataTables(array $var): array
    {
        $var = $this->normalizeDataTablesParams($var);
        $result = $this->repo->getDataTables($var);
        $rows = [];
        $no = (int) ($var['start'] ?? 0);

        foreach ($result['rows'] as $row) {
            $no++;
            $idKavlings = $this->decodeCsv($row->id_kavlings);
            $selectedKavlings = $this->decodeKavlings($row->kavling_options);
            $idCashoutSubkon = (int) $row->id_cashout_subkon;

            $payload = htmlspecialchars(json_encode([
                'id_cashout_subkon' => $idCashoutSubkon,
                'id_proyek' => $row->id_proyek,
                'id_kavlings' => $idKavlings,
                'selected_kavlings' => $selectedKavlings,
            ]), ENT_QUOTES, 'UTF-8');

            $rows[] = [
                '<div class="d-flex align-items-center" style="gap: 0.5rem;">'
                    . '<button type="button" class="btn btn-sm btn-outline-secondary btn-cashout-subkon-detail" data-id-cashout-subkon="' . $idCashoutSubkon . '"><i class="fa fa-chevron-down"></i></button>'
                    . '<button type="button" class="btn btn-primary btn-sm text-uppercase text-nowrap btn-edit-cashout-subkon" data-payload="' . $payload . '"><i class="fa fa-edit mr-1"></i> Isi Data</button>'
                    . '</div>',
                $no,
                '<strong>' . $this->escape($row->nomor_surat ?: '-') . '</strong><br><small class="text-muted">' . $this->formatDate($row->tanggal_surat) . '</small>',
                $this->escape($row->nama_subkon ?: '-'),
                $this->formatKavlingList($selectedKavlings),
                number_format((float) $row->total_nominal, 0, '.', ','),
                number_format((float) ($row->total_sudah_cair ?? 0), 0, '.', ','),
                $this->formatHutang((float) ($row->total_hutang ?? 0), $row->tanggal_hutang_list ?? ''),
                $this->formatDateList($row->tanggal_jatuh_tempo_list),
                $this->formatDateTime($row->created_at),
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

    public function getDataTablesRaw(array $var, ?int $actorId = null): array
    {
        $var = $this->normalizeDataTablesParams($var);
        $result = $this->repo->getDataTables($var);
        $rows = $result['rows'] ?? [];

        $allKavlingIds = [];
        foreach ($rows as $row) {
            foreach ($this->decodeCsv($row->id_kavlings ?? null) as $kid) {
                $intKid = (int) $kid;
                if ($intKid > 0) {
                    $allKavlingIds[$intKid] = $intKid;
                }
            }
        }
        $kavlingMetaMap = $allKavlingIds !== []
            ? $this->repo->getKavlingMetaMapByIds(array_values($allKavlingIds))
            : [];

        $effectiveActorId = ($actorId !== null && $actorId > 0) ? $actorId : $this->currentUserId();
        $items = [];

        foreach ($rows as $row) {
            $idKavlings = $this->decodeCsv($row->id_kavlings ?? null);
            $selectedKavlings = array_map(static function (array $kav) use ($kavlingMetaMap): array {
                $kid = (int) ($kav['id_kavling'] ?? 0);
                $meta = $kavlingMetaMap[$kid] ?? null;
                $namaJalan = trim((string) ($meta['nama_jalan'] ?? ($kav['nama_jalan'] ?? '')));
                $noKavling = trim((string) ($meta['no_kavling'] ?? ($kav['no_kavling'] ?? '')));
                $kavlingLabel = $meta['kavling_label'] ?? trim(($namaJalan !== '' ? $namaJalan . ' No ' : '') . $noKavling);
                $namaTipe = (string) ($meta['nama_tipe'] ?? '');

                return [
                    'id_kavling' => (string) ($kav['id_kavling'] ?? $kid),
                    'nama_jalan' => $namaJalan,
                    'no_kavling' => $noKavling,
                    'kavling_label' => $kavlingLabel,
                    'tipe_rumah' => $namaTipe,
                    'nama_tipe' => $namaTipe,
                    'no_tipe_rumah' => (string) ($meta['no_tipe_rumah'] ?? ''),
                    'id_cluster' => $meta['id_cluster'] ?? null,
                    'nama_cluster' => (string) ($meta['nama_cluster'] ?? ''),
                    'id_jalan' => $meta['id_jalan'] ?? null,
                ];
            }, $this->decodeKavlings($row->kavling_options ?? null));

            $contractStatus = isset($row->status) ? (int) $row->status : 0;
            $idCashoutSubkon = (int) $row->id_cashout_subkon;
            $hasFileSurat = !empty($row->file_surat);
            $fileAccessUrl = null;
            $fileDownloadUrl = null;
            if ($hasFileSurat) {
                if (! function_exists('site_url')) {
                    helper('url');
                }
                if ($effectiveActorId !== null && $effectiveActorId > 0) {
                    $fileAccessUrl = $this->fileAccessService->signedUrl('cashout_subkon', $idCashoutSubkon, 3600, null, false, $effectiveActorId);
                    $fileDownloadUrl = $this->fileAccessService->signedUrl('cashout_subkon', $idCashoutSubkon, 3600, null, true, $effectiveActorId);
                } else {
                    $fileAccessUrl = $this->fileAccessService->accessUrl('cashout_subkon', $idCashoutSubkon);
                    $fileDownloadUrl = $this->fileAccessService->accessUrl('cashout_subkon', $idCashoutSubkon, true);
                }
            }

            $items[] = [
                'id_cashout_subkon' => $idCashoutSubkon,
                'id_subkon' => isset($row->id_subkon) && $row->id_subkon !== null ? (int) $row->id_subkon : null,
                'id_proyek' => isset($row->id_proyek) && $row->id_proyek !== null ? (int) $row->id_proyek : null,
                'nama_proyek' => (string) ($row->nama_proyek ?? ''),
                'nomor_surat' => (string) ($row->nomor_surat ?? ''),
                'tanggal_surat' => $row->tanggal_surat ?? null,
                'nama_subkon' => (string) ($row->nama_subkon ?? ''),
                'id_kavlings' => $idKavlings,
                'selected_kavlings' => $selectedKavlings,
                'has_file_surat' => $hasFileSurat,
                'file_surat_access_url' => $fileAccessUrl,
                'file_surat_download_url' => $fileDownloadUrl,
                'total_nominal' => (float) ($row->total_nominal ?? 0),
                'total_sudah_cair' => (float) ($row->total_sudah_cair ?? 0),
                'total_hutang' => (float) ($row->total_hutang ?? 0),
                'tanggal_hutang_list' => $this->decodeCsv($row->tanggal_hutang_list ?? null),
                'tanggal_jatuh_tempo_list' => $this->decodeCsv($row->tanggal_jatuh_tempo_list ?? null),
                'max_detail_status' => isset($row->max_detail_status) && $row->max_detail_status !== null ? (int) $row->max_detail_status : null,
                'total_termin_aktif' => (int) ($row->total_termin_aktif ?? 0),
                'total_termin_lunas' => (int) ($row->total_termin_lunas ?? 0),
                'status' => $contractStatus,
                'status_label' => $this->contractStatusLabel($contractStatus),
                'closed_reason' => $row->closed_reason ?? null,
                'closed_at' => $row->closed_at ?? null,
                'replaced_from_id' => !empty($row->replaced_from_id) ? (int) $row->replaced_from_id : null,
                'replaced_from' => !empty($row->replaced_from_id) ? [
                    'id_cashout_subkon' => (int) $row->replaced_from_id,
                    'nomor_surat' => (string) ($row->replaced_from_nomor_surat ?? ''),
                    'nama_subkon' => (string) ($row->replaced_from_nama_subkon ?? ''),
                ] : null,
                'replaced_by' => !empty($row->replaced_by_id) ? [
                    'id_cashout_subkon' => (int) $row->replaced_by_id,
                    'nomor_surat' => (string) ($row->replaced_by_nomor_surat ?? ''),
                    'nama_subkon' => (string) ($row->replaced_by_nama_subkon ?? ''),
                ] : null,
                'created_at' => $row->created_at ?? null,
            ];
        }

        $total = (int) ($result['recordsFiltered'] ?? 0);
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
                'recordsTotal' => (int) ($result['recordsTotal'] ?? 0),
                'recordsFiltered' => $total,
            ],
        ];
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
        $idSubkon = isset($var['id_subkon']) && $var['id_subkon'] !== '' && (int) $var['id_subkon'] > 0
            ? (int) $var['id_subkon']
            : null;
        $openKavling = isset($var['open_kavling']) && $var['open_kavling'] !== '' && (int) $var['open_kavling'] > 0
            ? (int) $var['open_kavling']
            : (isset($var['id_kavling']) && $var['id_kavling'] !== '' && (int) $var['id_kavling'] > 0
                ? (int) $var['id_kavling']
                : null);

        return array_merge($var, [
            'draw' => (int) ($var['draw'] ?? 1),
            'start' => $start,
            'length' => $length,
            'page' => $page,
            'per_page' => $perPage,
            'id_cluster' => $idCluster,
            'id_jalan' => $idJalan,
            'id_subkon' => $idSubkon,
            'open_kavling' => $openKavling,
            'queue_filter' => $var['queue_filter'] ?? ($var['queue'] ?? ($var['termin_status'] ?? null)),
            'search' => $search,
            'order' => is_array($var['order'] ?? null) ? $var['order'] : [],
            'columns' => is_array($var['columns'] ?? null) ? $var['columns'] : [],
        ]);
    }

    public function getDetailList(int $id_cashout_subkon, ?int $actorId = null): array
    {
        if ($id_cashout_subkon <= 0) {
            return $this->errorResponse('ID cashout subkon tidak valid');
        }

        $details = $this->repo->getDetailsByCashoutSubkonIds([$id_cashout_subkon]);

        return [
            'status' => 'success',
            'data' => $this->normalizeTerminRows($details[$id_cashout_subkon] ?? []),
        ];
    }

    public function getCashoutSubkon(array $id_kavlings, ?int $id_cashout_subkon = null, ?int $actorId = null)
    {
        if (!empty($id_cashout_subkon)) {
            return $this->cashoutSubkonResponse($id_cashout_subkon, $actorId);
        }

        $id_kavlings = $this->normalizeIdList($id_kavlings);
        if (empty($id_kavlings)) {
            return $this->errorResponse('Data tidak ditemukan');
        }

        $contracts = $this->repo->getListCashoutKavling($id_kavlings);
        $activeContracts = array_values(array_filter(
            $contracts,
            static fn ($row): bool => (int) ($row->status ?? 0) === CashoutSubkonModel::STATUS_BERJALAN
        ));

        if (count($activeContracts) > 1) {
            return [
                'status' => 'error',
                'message' => 'Tidak bisa memanggil SPK Subkon lebih dari 1 SPK aktif',
            ];
        }

        if (count($activeContracts) === 1) {
            return $this->cashoutSubkonResponse((int) $activeContracts[0]->id_cashout_subkon, $actorId);
        }

        if (count($contracts) === 0) {
            return [
                'status' => 'success',
                'kavling_subkon' => [],
                'cashout_subkon_detail' => [],
                'detail_kavling' => [],
                'cashout_subkon' => [],
                'subkon' => [],
                'related_contracts' => [],
                'replaced_from' => null,
                'replaced_by' => null,
            ];
        }

        // Tidak ada kontrak aktif: kembalikan kontrak terbaru (sudah diurutkan id_cashout_subkon DESC)
        return $this->cashoutSubkonResponse((int) $contracts[0]->id_cashout_subkon, $actorId);
    }

    private function cashoutSubkonResponse(int $id_cashout_subkon, ?int $actorId = null): array
    {
        $cashout_subkon = $this->repo->getCashoutSubkonByID($id_cashout_subkon);
        if (empty($cashout_subkon)) {
            return $this->errorResponse('Data cashout subkon tidak ditemukan');
        }

        $kavling_subkon = $this->repo->getKavlingSubkonByID($id_cashout_subkon);
        $detail_kavling = !empty($kavling_subkon) ? ($this->kavlingRepo->getKavlingByIds($kavling_subkon) ?? []) : [];
        if ($detail_kavling !== []) {
            $kavlingMetaMap = $this->repo->getKavlingMetaMapByIds($kavling_subkon);
            foreach ($detail_kavling as $kav) {
                $kid = (int) (is_object($kav) ? ($kav->id_kavling ?? 0) : ($kav['id_kavling'] ?? 0));
                $meta = $kavlingMetaMap[$kid] ?? null;
                if ($meta === null) {
                    continue;
                }
                if (is_object($kav)) {
                    $kav->kavling_label = $meta['kavling_label'];
                    $kav->nama_tipe = $meta['nama_tipe'];
                    if ($meta['nama_tipe'] !== '') {
                        $kav->tipe_rumah = $meta['nama_tipe'];
                    }
                    $kav->no_tipe_rumah = $meta['no_tipe_rumah'];
                    $kav->id_cluster = $meta['id_cluster'];
                    $kav->nama_cluster = $meta['nama_cluster'];
                    $kav->id_jalan = $meta['id_jalan'];
                } elseif (is_array($kav)) {
                    $kav['kavling_label'] = $meta['kavling_label'];
                    $kav['nama_tipe'] = $meta['nama_tipe'];
                    if ($meta['nama_tipe'] !== '') {
                        $kav['tipe_rumah'] = $meta['nama_tipe'];
                    }
                    $kav['no_tipe_rumah'] = $meta['no_tipe_rumah'];
                    $kav['id_cluster'] = $meta['id_cluster'];
                    $kav['nama_cluster'] = $meta['nama_cluster'];
                    $kav['id_jalan'] = $meta['id_jalan'];
                }
            }
        }
        $cashout_subkon_detail = $this->repo->getListItemDetailByIDCashoutsubkon($id_cashout_subkon);
        $contractStatus = (int) ($cashout_subkon['status'] ?? 0);
        $cashout_subkon['status'] = $contractStatus;
        $cashout_subkon['status_label'] = $this->contractStatusLabel($contractStatus);

        $detailIds = array_values(array_unique(array_filter(array_map(
            static fn ($row): int => (int) (is_array($row) ? ($row['id_cashout_subkon_detail'] ?? 0) : ($row->id_cashout_subkon_detail ?? 0)),
            $cashout_subkon_detail
        ))));

        $coverageMap = [];
        if ($detailIds !== [] && $this->db->tableExists('cashout_source') && $this->db->tableExists('cashout')) {
            $coverageMap = $this->cashoutSourceRepo->getCoveredSummaryBySources('cashout_subkon_detail', $detailIds);
        }

        $totalSudahCair = 0.0;
        foreach ($cashout_subkon_detail as $detail) {
            $isObject = is_object($detail);
            $detailId = (int) ($isObject ? ($detail->id_cashout_subkon_detail ?? 0) : ($detail['id_cashout_subkon_detail'] ?? 0));
            $nominal = round((float) ($isObject ? ($detail->nominal ?? 0) : ($detail['nominal'] ?? 0)), 2);
            $status = (int) ($isObject ? ($detail->status ?? 0) : ($detail['status'] ?? 0));
            $isPaid = (int) ($isObject ? ($detail->is_paid ?? 0) : ($detail['is_paid'] ?? 0));

            $coverage = $coverageMap[$detailId] ?? null;
            $hasActiveLink = $coverage !== null && ((int) ($coverage['cashout_count'] ?? 0) > 0);
            $nominalCovered = round((float) ($coverage['total_covered'] ?? 0.0), 2);
            $linkedCashouts = array_values((array) ($coverage['linked_cashouts'] ?? []));

            $vouchers = [];
            foreach ($linkedCashouts as $linked) {
                $voucher = trim((string) ($linked['no_voucher'] ?? ''));
                if ($voucher !== '' && !in_array($voucher, $vouchers, true)) {
                    $vouchers[] = $voucher;
                }
            }

            if (
                $status === CashoutSubkonDetailModel::STATUS_VOID
                || $status === CashoutSubkonDetailModel::STATUS_DIBAYAR
                || $isPaid === 1
            ) {
                $nominalSisa = 0.0;
            } else {
                $nominalSisa = max(0.0, round($nominal - $nominalCovered, 2));
            }

            if ($status !== CashoutSubkonDetailModel::STATUS_VOID) {
                if ($status === CashoutSubkonDetailModel::STATUS_DIBAYAR || $isPaid === 1) {
                    $totalSudahCair = round($totalSudahCair + $nominal, 2);
                } else {
                    $paidPortion = round(min($nominal, max(0.0, $nominalCovered)), 2);
                    $totalSudahCair = round($totalSudahCair + $paidPortion, 2);
                }
            }

            if ($isObject) {
                $detail->nominal_covered = $nominalCovered;
                $detail->nominal_sisa = $nominalSisa;
                $detail->has_active_cashout_link = $hasActiveLink;
                $detail->cashout_vouchers = $vouchers;
                $detail->linked_cashouts = $linkedCashouts;
            }
        }

        $totalNominalKontrak = round((float) ($cashout_subkon['total_nominal'] ?? 0), 2);
        $totalSisaKontrak = round(max(0.0, $totalNominalKontrak - $totalSudahCair), 2);
        $totalSisaBelumBayar = $contractStatus === CashoutSubkonModel::STATUS_BERJALAN
            ? $totalSisaKontrak
            : 0.0;

        $cashout_subkon['total_sudah_cair'] = $totalSudahCair;
        $cashout_subkon['total_sisa_belum_bayar'] = $totalSisaBelumBayar;
        $cashout_subkon['total_sisa_kontrak'] = $totalSisaKontrak;

        if (!empty($cashout_subkon['file_surat'])) {
            if (! function_exists('site_url')) {
                helper('url');
            }
            $idCashoutSubkon = (int) $cashout_subkon['id_cashout_subkon'];
            $effectiveActorId = ($actorId !== null && $actorId > 0) ? $actorId : $this->currentUserId();
            if ($effectiveActorId !== null && $effectiveActorId > 0) {
                $cashout_subkon['file_surat_access_url'] = $this->fileAccessService->signedUrl('cashout_subkon', $idCashoutSubkon, 3600, null, false, $effectiveActorId);
                $cashout_subkon['file_surat_download_url'] = $this->fileAccessService->signedUrl('cashout_subkon', $idCashoutSubkon, 3600, null, true, $effectiveActorId);
            } else {
                $cashout_subkon['file_surat_access_url'] = $this->fileAccessService->accessUrl('cashout_subkon', $idCashoutSubkon);
                $cashout_subkon['file_surat_download_url'] = $this->fileAccessService->accessUrl('cashout_subkon', $idCashoutSubkon, true);
            }
        }
        $subkon = !empty($cashout_subkon['id_subkon']) ? $this->repo->getSubkonByID((int) $cashout_subkon['id_subkon']) : [];

        $relatedRaw = $this->repo->getRelatedContractsByKavlings($kavling_subkon);
        $relatedContracts = array_map(function (array $item): array {
            $st = (int) ($item['status'] ?? 0);

            return [
                'id_cashout_subkon' => (int) ($item['id_cashout_subkon'] ?? 0),
                'nomor_surat' => (string) ($item['nomor_surat'] ?? ''),
                'nama_subkon' => (string) ($item['nama_subkon'] ?? ''),
                'status' => $st,
                'status_label' => $this->contractStatusLabel($st),
                'total_nominal' => round((float) ($item['total_nominal'] ?? 0), 2),
                'replaced_from_id' => !empty($item['replaced_from_id']) ? (int) $item['replaced_from_id'] : null,
                'created_at' => $item['created_at'] ?? null,
            ];
        }, $relatedRaw);

        $replacedFromId = !empty($cashout_subkon['replaced_from_id']) ? (int) $cashout_subkon['replaced_from_id'] : null;
        $chain = $this->repo->getContractChainInfo($id_cashout_subkon, $replacedFromId);
        $replacedFrom = $this->formatContractChainItem($chain['replaced_from'] ?? null);
        $replacedBy = $this->formatContractChainItem($chain['replaced_by'] ?? null);

        return [
            'status' => 'success',
            'kavling_subkon' => $kavling_subkon,
            'cashout_subkon_detail' => $cashout_subkon_detail,
            'detail_kavling' => $detail_kavling,
            'cashout_subkon' => $cashout_subkon,
            'subkon' => $subkon,
            'related_contracts' => $relatedContracts,
            'replaced_from' => $replacedFrom,
            'replaced_by' => $replacedBy,
        ];
    }

    public function saveCashoutSubkon($post, bool $requireFile = true, ?int $actorId = null)
    {
        if ($post instanceof IncomingRequest) {
            $data = $post->getPost();
            $data = is_array($data) ? $data : [];
            $contentType = strtolower((string) $post->getHeaderLine('Content-Type'));
            if (str_contains($contentType, 'application/json')) {
                try {
                    $json = $post->getJSON(true);
                    if (is_array($json)) {
                        $data = array_merge($data, $json);
                    }
                } catch (\Throwable) {
                    $json = json_decode((string) $post->getBody(), true);
                    if (is_array($json)) {
                        $data = array_merge($data, $json);
                    }
                }
            }
            $file = $post->getFile('file_surat');
        } elseif (is_array($post)) {
            $data = $post;
            $file = ($post['file_surat'] ?? null) instanceof \CodeIgniter\HTTP\Files\UploadedFile
                ? $post['file_surat']
                : null;
        } else {
            $data = method_exists($post, 'getPost') ? (array) $post->getPost() : [];
            $file = method_exists($post, 'getFile') ? $post->getFile('file_surat') : null;
        }

        if (empty($data['id_kavling']) && ! empty($data['id_kavlings']) && is_array($data['id_kavlings'])) {
            $data['id_kavling'] = $data['id_kavlings'];
        }

        $validation = $this->validateCashoutSubkonData($data, $file, $requireFile);
        if ($validation['status'] === 'error') {
            return $validation;
        }

        $isNew = empty($data['id_cashout_subkon']);
        $effectiveActorId = ($actorId !== null && $actorId > 0) ? $actorId : $this->currentUserId();

        try {
            $this->db->transStart();

            $saved = $this->executeSaveCashoutSubkon($data, $file, $effectiveActorId);
            if ($saved['status'] !== 'success') {
                $this->db->transRollback();
                return $saved;
            }

            $this->db->transComplete();
            if ($this->db->transStatus() === false) {
                return $this->errorResponse('Gagal menyimpan data');
            }

            $id_cashout_subkon = (int) $saved['id_cashout_subkon'];
            $this->notifyCashoutSubkon(
                $id_cashout_subkon,
                [3],
                $isNew ? 'Cashout Subkon baru perlu dicatat kontrabon / jatuh tempo' : 'Cashout Subkon diperbarui dan perlu diperiksa Keuangan',
                $effectiveActorId
            );

            return $saved;
        } catch (\Throwable $th) {
            $this->db->transRollback();
            return [
                'status' => 'error',
                'message' => 'Terjadi kesalahan saat menyimpan data',
                'error' => $th->getMessage(),
                'file' => $th->getFile(),
                'line' => $th->getLine(),
                'trace' => $th->getTraceAsString(),
            ];
        }
    }

    /**
     * Eksekusi penyimpanan SPK Subkon tanpa membuka transaksi baru (dipakai oleh saveCashoutSubkon & replaceSubkon).
     */
    private function executeSaveCashoutSubkon(array $data, $file = null, ?int $actorId = null): array
    {
        $effectiveActorId = $actorId ?? $this->currentUserId();
        $id_subkon = !empty($data['id_subkon']) ? (int) $data['id_subkon'] : null;
        $totalNominal = round($this->cleanNumeric($data['total_nominal']), 2);

        $data_subkon = [
            'nama_subkon' => ucwords(trim((string) $data['nama_subkon'])),
            'hp1_subkon' => trim((string) $data['hp1_subkon']),
            'alamat_subkon' => trim((string) $data['alamat_subkon']),
        ];

        $id_cashout_subkon = !empty($data['id_cashout_subkon']) ? (int) $data['id_cashout_subkon'] : null;
        $isNew = empty($id_cashout_subkon);

        $data_cashout_subkon = [
            'id_cashout_subkon' => $id_cashout_subkon,
            'id_subkon' => '',
            'nomor_surat' => trim((string) $data['nomor_surat']),
            'tanggal_surat' => trim((string) $data['tanggal_surat']),
            'keterangan' => trim((string) ($data['keterangan_cashout_subkon'] ?? ($data['keterangan'] ?? ''))),
            'total_nominal' => $totalNominal,
            'status' => CashoutSubkonModel::STATUS_BERJALAN,
        ];

        if (!empty($data['replaced_from_id']) && (int) $data['replaced_from_id'] > 0) {
            $data_cashout_subkon['replaced_from_id'] = (int) $data['replaced_from_id'];
        }

        if ($isNew) {
            $data_cashout_subkon['created_at'] = date('Y-m-d H:i:s');
            $data_cashout_subkon['add_by'] = $effectiveActorId;
        } else {
            $data_cashout_subkon['updated_at'] = date('Y-m-d H:i:s');
            $data_cashout_subkon['edit_by'] = $effectiveActorId;
        }

        $beritaAcaraList = array_values((array) ($data['berita_acara'] ?? []));
        $persentaseList = array_values((array) ($data['persentase'] ?? []));
        $detailIdList = isset($data['id_cashout_subkon_detail']) && is_array($data['id_cashout_subkon_detail'])
            ? array_values($data['id_cashout_subkon_detail'])
            : array_fill(0, count($beritaAcaraList), '');
        $submittedNominalList = isset($data['nominal']) && is_array($data['nominal'])
            ? array_values($data['nominal'])
            : [];

        $kavlingIds = $this->normalizeIdList((array) ($data['id_kavling'] ?? []));

        if ($file && $file->isValid() && !$file->hasMoved()) {
            $pathFile = $this->storageService->store($file, 'uploads/cashout/subkon/' . date('Ymd'));
            $data_cashout_subkon['file_surat'] = $pathFile;
        } elseif (!empty($data['file_surat']) && is_string($data['file_surat'])) {
            $data_cashout_subkon['file_surat'] = $data['file_surat'];
        }

        $id_subkon = $this->repo->upsertSubkon($id_subkon, $data_subkon);
        $data_cashout_subkon['id_subkon'] = $id_subkon;

        $id_cashout_subkon = (int) $this->repo->saveCashoutSubkon($data_cashout_subkon);

        $data_cashout_subkon_detail = [];
        $terminCount = count($beritaAcaraList);
        $lastIndex = $terminCount - 1;
        $accumulatedNominal = 0.0;
        $hasSubmittedNominal = count($submittedNominalList) === $terminCount;

        for ($key = 0; $key < $terminCount; $key++) {
            $percentage = round($this->cleanNumeric($persentaseList[$key]), 4);
            if ($hasSubmittedNominal) {
                $nominal = round($this->cleanNumeric($submittedNominalList[$key]), 2);
            } else {
                $nominal = round(($totalNominal * $percentage) / 100, 2);
                if ($key === $lastIndex) {
                    $nominal = round($totalNominal - $accumulatedNominal, 2);
                }
            }
            $accumulatedNominal = round($accumulatedNominal + $nominal, 2);

            $data_cashout_subkon_detail[] = [
                'id_cashout_subkon' => $id_cashout_subkon,
                'id_cashout_subkon_detail' => $detailIdList[$key] ?? '',
                'berita_acara' => trim((string) $beritaAcaraList[$key]),
                'persentase' => $percentage,
                'nominal' => $nominal,
            ];
        }

        if (abs($accumulatedNominal - $totalNominal) > 0.01) {
            return $this->errorResponse('Total nominal termin harus sama dengan total nominal kontrak');
        }

        $this->repo->saveCashoutSubkonDetail(
            $data_cashout_subkon_detail,
            $isNew ? null : $id_cashout_subkon
        );

        $data_cashout_subkon_kavling = [];
        foreach ($kavlingIds as $kavlingId) {
            $data_cashout_subkon_kavling[] = [
                'id_kavling' => $kavlingId,
                'id_cashout_subkon' => $id_cashout_subkon,
            ];
        }
        $this->repo->saveCashoutSubkonKavling($data_cashout_subkon_kavling);
        $this->repo->saveHistory(
            $id_cashout_subkon,
            $isNew ? 'Terbit SPK' : 'Melakukan Perubahan pada SPK',
            CashoutSubkonDetailModel::STATUS_TERBIT_SPK,
            null,
            [],
            $effectiveActorId
        );
        $this->repo->syncAutomaticDetailAllocations($id_cashout_subkon, $kavlingIds);

        return [
            'status' => 'success',
            'message' => 'Data berhasil disimpan',
            'id_cashout_subkon' => $id_cashout_subkon,
            'id_kavling' => $kavlingIds,
        ];
    }

    /**
     * Workflow 0 -> 1: Catat Kontrabon / Jatuh Tempo (single atau batch).
     */
    public function catatKontrabon(
        array $detailIds,
        ?string $tanggalJatuhTempo,
        ?string $beritaAcara = null,
        ?string $keterangan = null
    ): array {
        $ids = $this->normalizeIdList($detailIds);
        if ($ids === []) {
            return $this->errorResponse('Pilih minimal 1 termin untuk dicatat kontrabon');
        }

        $tanggalJatuhTempo = trim((string) ($tanggalJatuhTempo ?? ''));
        if ($tanggalJatuhTempo === '' || ! $this->isValidDate($tanggalJatuhTempo)) {
            return $this->errorResponse('Tanggal Jatuh Tempo harus diisi dengan format YYYY-MM-DD');
        }

        $beritaAcaraTrim = $beritaAcara !== null ? trim($beritaAcara) : '';
        $keteranganTrim = $keterangan !== null ? trim($keterangan) : '';

        $details = $this->repo->getDetailsByIds($ids);
        if (count($details) !== count($ids)) {
            return $this->errorResponse('Sebagian atau seluruh detail termin cashout subkon tidak ditemukan');
        }

        foreach ($details as $detail) {
            if ((int) ($detail['status_kontrak'] ?? 0) !== CashoutSubkonModel::STATUS_BERJALAN) {
                return $this->errorResponse('Kontrak tidak berstatus Berjalan sehingga kontrabon tidak dapat dicatat');
            }
            if ((int) ($detail['status'] ?? -1) !== CashoutSubkonDetailModel::STATUS_TERBIT_SPK) {
                return $this->errorResponse(
                    'Termin "' . ($detail['berita_acara'] ?: ('#' . $detail['id_cashout_subkon_detail'])) . '" harus berstatus SPK Terbit (0) untuk dicatat kontrabon'
                );
            }
        }

        $groupedByContract = [];

        try {
            $this->db->transStart();

            foreach ($details as $detail) {
                $detailId = (int) $detail['id_cashout_subkon_detail'];
                $contractId = (int) $detail['id_cashout_subkon'];
                $effectiveBeritaAcara = $beritaAcaraTrim !== '' ? $beritaAcaraTrim : (string) ($detail['berita_acara'] ?? '-');

                $updateData = [
                    'tanggal_jatuh_tempo' => $tanggalJatuhTempo,
                    'status' => CashoutSubkonDetailModel::STATUS_KONTRABON,
                ];
                if ($beritaAcaraTrim !== '') {
                    $updateData['berita_acara'] = $beritaAcaraTrim;
                }
                if ($keteranganTrim !== '') {
                    $updateData['keterangan'] = $keteranganTrim;
                }

                $this->repo->updateDetail($detailId, $updateData);
                $groupedByContract[$contractId][] = [
                    'id_detail' => $detailId,
                    'berita_acara' => $effectiveBeritaAcara,
                ];
            }

            foreach ($groupedByContract as $contractId => $items) {
                $labels = implode(', ', array_column($items, 'berita_acara'));
                $this->repo->saveHistory(
                    (int) $contractId,
                    'Catat Kontrabon / Jatuh Tempo untuk: ' . $labels . ' (Jatuh Tempo ' . date('d F Y', strtotime($tanggalJatuhTempo)) . ')',
                    CashoutSubkonDetailModel::STATUS_KONTRABON,
                    'catat_kontrabon',
                    [
                        'detail_ids' => array_column($items, 'id_detail'),
                        'tanggal_jatuh_tempo' => $tanggalJatuhTempo,
                    ]
                );
            }

            $this->db->transComplete();
            if ($this->db->transStatus() === false) {
                return $this->errorResponse('Gagal menyimpan data kontrabon');
            }

            foreach ($groupedByContract as $contractId => $items) {
                $labels = implode(', ', array_column($items, 'berita_acara'));
                $this->notifyCashoutSubkon(
                    (int) $contractId,
                    [7],
                    'Kontrabon / Jatuh Tempo Cashout Subkon telah dicatat untuk: ' . $labels
                );
            }

            return [
                'status' => 'success',
                'message' => count($ids) > 1
                    ? count($ids) . ' termin berhasil dicatat kontrabon / jatuh tempo'
                    : 'Tanggal Jatuh Tempo berhasil disimpan',
                'updated_ids' => $ids,
                'updated_count' => count($ids),
            ];
        } catch (\Throwable $th) {
            $this->db->transRollback();
            return [
                'status' => 'error',
                'message' => 'Terjadi kesalahan saat menyimpan kontrabon',
                'error' => $th->getMessage(),
            ];
        }
    }

    /**
     * Legacy delegator untuk /cashout/subkon/turun-jatuh-tempo.
     */
    public function turunJatuhTempo($id_detail, $tanggal_jatuh_tempo, $berita_acara = null)
    {
        if (empty($id_detail)) {
            return $this->errorResponse('ID Detail tidak ditemukan');
        }

        return $this->catatKontrabon(
            [(int) $id_detail],
            $tanggal_jatuh_tempo !== null ? (string) $tanggal_jatuh_tempo : null,
            $berita_acara !== null ? (string) $berita_acara : null
        );
    }

    /**
     * Workflow 1 -> 2: Ajukan SPP (single atau batch).
     */
    public function ajukanSppBatch(array $detailIds, ?string $sppNo, ?string $sppTgl = null): array
    {
        $ids = $this->normalizeIdList($detailIds);
        if ($ids === []) {
            return $this->errorResponse('Pilih minimal 1 termin untuk diajukan SPP');
        }

        $sppNo = trim((string) ($sppNo ?? ''));
        if ($sppNo === '') {
            return $this->errorResponse('No SPP harus diisi');
        }

        $sppTgl = trim((string) ($sppTgl ?? ''));
        if ($sppTgl === '') {
            $sppTgl = date('Y-m-d');
        }
        if (! $this->isValidDate($sppTgl)) {
            return $this->errorResponse('Tanggal SPP harus berformat YYYY-MM-DD');
        }

        $details = $this->repo->getDetailsByIds($ids);
        if (count($details) !== count($ids)) {
            return $this->errorResponse('Sebagian atau seluruh detail termin cashout subkon tidak ditemukan');
        }

        foreach ($details as $detail) {
            if ((int) ($detail['status_kontrak'] ?? 0) !== CashoutSubkonModel::STATUS_BERJALAN) {
                return $this->errorResponse('Kontrak tidak berstatus Berjalan sehingga SPP tidak dapat diajukan');
            }
            if ((int) ($detail['status'] ?? -1) !== CashoutSubkonDetailModel::STATUS_KONTRABON) {
                return $this->errorResponse(
                    'Termin "' . ($detail['berita_acara'] ?: ('#' . $detail['id_cashout_subkon_detail'])) . '" harus berstatus Kontrabon / Jatuh Tempo (1) untuk diajukan SPP'
                );
            }
        }

        $groupedByContract = [];
        $now = date('Y-m-d H:i:s');
        $actorId = $this->currentUserId();

        try {
            $this->db->transStart();

            foreach ($details as $detail) {
                $detailId = (int) $detail['id_cashout_subkon_detail'];
                $contractId = (int) $detail['id_cashout_subkon'];

                $this->repo->updateDetail($detailId, [
                    'spp_no' => $sppNo,
                    'spp_tgl' => $sppTgl,
                    'spp_add_by' => $actorId,
                    'spp_created_at' => $now,
                    'status' => CashoutSubkonDetailModel::STATUS_SPP,
                ]);

                $groupedByContract[$contractId][] = [
                    'id_detail' => $detailId,
                    'berita_acara' => (string) ($detail['berita_acara'] ?? '-'),
                ];
            }

            foreach ($groupedByContract as $contractId => $items) {
                $labels = implode(', ', array_column($items, 'berita_acara'));
                $this->repo->saveHistory(
                    (int) $contractId,
                    'Pengajuan SPP: No ' . $sppNo . ' Pada Tanggal ' . date('d F Y', strtotime($sppTgl)) . ' untuk: ' . $labels,
                    CashoutSubkonDetailModel::STATUS_SPP,
                    'pengajuan_spp',
                    [
                        'detail_ids' => array_column($items, 'id_detail'),
                        'spp_no' => $sppNo,
                        'spp_tgl' => $sppTgl,
                    ]
                );
            }

            $this->db->transComplete();
            if ($this->db->transStatus() === false) {
                return $this->errorResponse('Gagal menyimpan pengajuan SPP');
            }

            foreach ($groupedByContract as $contractId => $items) {
                $labels = implode(', ', array_column($items, 'berita_acara'));
                $this->notifyCashoutSubkon(
                    (int) $contractId,
                    [3],
                    'SPP Cashout Subkon No ' . $sppNo . ' telah diajukan untuk: ' . $labels
                );
            }

            return [
                'status' => 'success',
                'message' => count($ids) > 1
                    ? count($ids) . ' termin berhasil diajukan SPP'
                    : 'Pengajuan SPP berhasil disimpan',
                'updated_ids' => $ids,
                'updated_count' => count($ids),
            ];
        } catch (\Throwable $th) {
            $this->db->transRollback();
            return [
                'status' => 'error',
                'message' => 'Terjadi kesalahan saat menyimpan pengajuan SPP',
                'error' => $th->getMessage(),
            ];
        }
    }

    /**
     * Legacy delegator untuk /cashout/subkon/ajukan-spp.
     */
    public function ajukanSPP($id_detail, $spp_no, $spp_tgl = null)
    {
        if (empty($id_detail)) {
            return $this->errorResponse('ID Detail tidak ditemukan');
        }

        return $this->ajukanSppBatch(
            [(int) $id_detail],
            $spp_no !== null ? (string) $spp_no : null,
            $spp_tgl !== null ? (string) $spp_tgl : null
        );
    }

    /**
     * Workflow 2 -> 3: Ajukan ke Direksi / Siap Cair (single atau batch, ZERO RE-TYPING).
     * Field spp_no & spp_tgl opsional: bila kosong, pertahankan nilai eksisting dari tahap 2.
     */
    public function ajukanDireksi(
        array $detailIds,
        ?string $pengajuanCairTgl = null,
        ?string $tglRencanaCair = null,
        ?string $sppNo = null,
        ?string $sppTgl = null
    ): array {
        $ids = $this->normalizeIdList($detailIds);
        if ($ids === []) {
            return $this->errorResponse('Pilih minimal 1 termin untuk diajukan ke Direksi');
        }

        $pengajuanCairTgl = trim((string) ($pengajuanCairTgl ?? ''));
        if ($pengajuanCairTgl === '') {
            $pengajuanCairTgl = date('Y-m-d');
        }
        if (! $this->isValidDate($pengajuanCairTgl)) {
            return $this->errorResponse('Tanggal Pengajuan Cair harus berformat YYYY-MM-DD');
        }

        $tglRencanaCairTrim = trim((string) ($tglRencanaCair ?? ''));
        if ($tglRencanaCairTrim !== '' && ! $this->isValidDate($tglRencanaCairTrim)) {
            return $this->errorResponse('Tanggal Rencana Cair harus berformat YYYY-MM-DD');
        }

        $sppNoTrim = trim((string) ($sppNo ?? ''));
        $sppTglTrim = trim((string) ($sppTgl ?? ''));
        if ($sppTglTrim !== '' && ! $this->isValidDate($sppTglTrim)) {
            return $this->errorResponse('Tanggal SPP harus berformat YYYY-MM-DD');
        }

        $details = $this->repo->getDetailsByIds($ids);
        if (count($details) !== count($ids)) {
            return $this->errorResponse('Sebagian atau seluruh detail termin cashout subkon tidak ditemukan');
        }

        foreach ($details as $detail) {
            if ((int) ($detail['status_kontrak'] ?? 0) !== CashoutSubkonModel::STATUS_BERJALAN) {
                return $this->errorResponse('Kontrak tidak berstatus Berjalan sehingga pengajuan ke Direksi tidak dapat dilakukan');
            }
            if ((int) ($detail['status'] ?? -1) !== CashoutSubkonDetailModel::STATUS_SPP) {
                return $this->errorResponse(
                    'Termin "' . ($detail['berita_acara'] ?: ('#' . $detail['id_cashout_subkon_detail'])) . '" harus berstatus SPP Diajukan (2) untuk diajukan ke Direksi'
                );
            }
        }

        $groupedByContract = [];
        $now = date('Y-m-d H:i:s');
        $actorId = $this->currentUserId();

        try {
            $this->db->transStart();

            foreach ($details as $detail) {
                $detailId = (int) $detail['id_cashout_subkon_detail'];
                $contractId = (int) $detail['id_cashout_subkon'];

                $updateData = [
                    'pengajuan_cair_tgl' => $pengajuanCairTgl,
                    'pengajuan_cari_add_by' => $actorId,
                    'pengajuan_cair_created_at' => $now,
                    'status' => CashoutSubkonDetailModel::STATUS_PENGAJUAN_DIREKSI,
                ];

                if ($tglRencanaCairTrim !== '') {
                    $updateData['pengajuan_cari_tgl_rencana_cair'] = $tglRencanaCairTrim;
                }

                // Zero Re-Typing: pertahankan spp_no & spp_tgl eksisting bila tidak dikirim / kosong
                if ($sppNoTrim !== '') {
                    $updateData['spp_no'] = $sppNoTrim;
                }
                if ($sppTglTrim !== '') {
                    $updateData['spp_tgl'] = $sppTglTrim;
                }

                $this->repo->updateDetail($detailId, $updateData);
                $groupedByContract[$contractId][] = [
                    'id_detail' => $detailId,
                    'berita_acara' => (string) ($detail['berita_acara'] ?? '-'),
                ];
            }

            foreach ($groupedByContract as $contractId => $items) {
                $labels = implode(', ', array_column($items, 'berita_acara'));
                $summary = 'Pengajuan ke Direksi: Pada Tanggal ' . date('d F Y', strtotime($pengajuanCairTgl)) . ' untuk: ' . $labels;
                if ($tglRencanaCairTrim !== '') {
                    $summary .= ' (Rencana Cair ' . date('d F Y', strtotime($tglRencanaCairTrim)) . ')';
                }

                $this->repo->saveHistory(
                    (int) $contractId,
                    $summary,
                    CashoutSubkonDetailModel::STATUS_PENGAJUAN_DIREKSI,
                    'ajukan_direksi',
                    [
                        'detail_ids' => array_column($items, 'id_detail'),
                        'pengajuan_cair_tgl' => $pengajuanCairTgl,
                        'tgl_rencana_cair' => $tglRencanaCairTrim !== '' ? $tglRencanaCairTrim : null,
                    ]
                );
            }

            $this->db->transComplete();
            if ($this->db->transStatus() === false) {
                return $this->errorResponse('Gagal menyimpan pengajuan ke Direksi');
            }

            foreach ($groupedByContract as $contractId => $items) {
                $labels = implode(', ', array_column($items, 'berita_acara'));
                $this->notifyCashoutSubkon(
                    (int) $contractId,
                    [3],
                    'Pengajuan ke Direksi Cashout Subkon (Siap Cair) telah dibuat untuk: ' . $labels
                );
            }

            return [
                'status' => 'success',
                'message' => count($ids) > 1
                    ? count($ids) . ' termin berhasil diajukan ke Direksi'
                    : 'Pengajuan ke Direksi berhasil disimpan',
                'updated_ids' => $ids,
                'updated_count' => count($ids),
            ];
        } catch (\Throwable $th) {
            $this->db->transRollback();
            return [
                'status' => 'error',
                'message' => 'Terjadi kesalahan saat menyimpan pengajuan ke Direksi',
                'error' => $th->getMessage(),
            ];
        }
    }

    /**
     * Legacy delegator untuk /cashout/subkon/ajukan-pencairan.
     * Tidak lagi menimpa spp_no / spp_tgl eksisting jika kosong.
     */
    public function ajukanPencairan($id_detail, $spp_no = null, $spp_tgl = null, $pencairan_tgl = null, $tgl_rencana_cair = null)
    {
        if (empty($id_detail)) {
            return $this->errorResponse('ID Detail tidak ditemukan');
        }

        return $this->ajukanDireksi(
            [(int) $id_detail],
            $pencairan_tgl !== null ? (string) $pencairan_tgl : null,
            $tgl_rencana_cair !== null ? (string) $tgl_rencana_cair : null,
            $spp_no !== null ? (string) $spp_no : null,
            $spp_tgl !== null ? (string) $spp_tgl : null
        );
    }

    /**
     * Undo / Revert 1 langkah: 1->0 (Keuangan/Admin), 2->1 (Produksi/Admin), 3->2 (Keuangan/Admin).
     * Khusus 3->2 wajib bebas dari link aktif di cashout_source.
     */
    public function revertStatus(array $detailIds, ?string $alasan = null, ?array $userGroupIds = null): array
    {
        $ids = $this->normalizeIdList($detailIds);
        if ($ids === []) {
            return $this->errorResponse('Pilih minimal 1 termin untuk dibatalkan tahapnya');
        }

        $details = $this->repo->getDetailsByIds($ids);
        if (count($details) !== count($ids)) {
            return $this->errorResponse('Sebagian atau seluruh detail termin cashout subkon tidak ditemukan');
        }

        $statuses = [];
        foreach ($details as $detail) {
            if ((int) ($detail['status_kontrak'] ?? 0) !== CashoutSubkonModel::STATUS_BERJALAN) {
                return $this->errorResponse('Kontrak tidak berstatus Berjalan sehingga status termin tidak dapat dikembalikan');
            }
            $st = (int) ($detail['status'] ?? 0);
            if (! in_array($st, [
                CashoutSubkonDetailModel::STATUS_KONTRABON,
                CashoutSubkonDetailModel::STATUS_SPP,
                CashoutSubkonDetailModel::STATUS_PENGAJUAN_DIREKSI,
            ], true)) {
                return $this->errorResponse(
                    'Termin "' . ($detail['berita_acara'] ?: ('#' . $detail['id_cashout_subkon_detail'])) . '" tidak berada pada tahap yang bisa dikembalikan (hanya tahap 1, 2, atau 3)'
                );
            }
            $statuses[$st] = true;
        }

        if (count($statuses) > 1) {
            return $this->errorResponse('Semua termin dalam 1 batch revert harus berada pada status tahap yang sama');
        }

        $fromStatus = (int) array_key_first($statuses);
        $toStatus = $fromStatus - 1;

        if ($userGroupIds !== null) {
            $normalizedGroups = array_map('intval', $userGroupIds);
            $allowedGroups = $fromStatus === CashoutSubkonDetailModel::STATUS_SPP ? [1, 7] : [1, 3];
            if (array_intersect($normalizedGroups, $allowedGroups) === []) {
                $roleLabel = $fromStatus === CashoutSubkonDetailModel::STATUS_SPP ? 'Admin atau Produksi' : 'Admin atau Keuangan';
                return [
                    'status' => 'error',
                    'status_code' => 403,
                    'message' => 'Hanya ' . $roleLabel . ' yang berhak membatalkan tahap ini',
                ];
            }
        }

        if ($fromStatus === CashoutSubkonDetailModel::STATUS_PENGAJUAN_DIREKSI) {
            foreach ($details as $detail) {
                $detailId = (int) $detail['id_cashout_subkon_detail'];
                if ($this->cashoutSourceRepo->hasActiveLinks('cashout_subkon_detail', $detailId)) {
                    $label = (string) ($detail['berita_acara'] ?: ('#' . $detailId));
                    return $this->errorResponse(
                        'Termin "' . $label . '" sudah tertaut dengan transaksi Cashout V2 aktif. Void transaksi Cashout terlebih dahulu sebelum membatalkan status.'
                    );
                }
            }
        }

        $alasanTrim = trim((string) ($alasan ?? ''));
        $groupedByContract = [];

        try {
            $this->db->transStart();

            foreach ($details as $detail) {
                $detailId = (int) $detail['id_cashout_subkon_detail'];
                $contractId = (int) $detail['id_cashout_subkon'];

                if ($fromStatus === CashoutSubkonDetailModel::STATUS_KONTRABON) {
                    $updateData = [
                        'tanggal_jatuh_tempo' => null,
                        'status' => CashoutSubkonDetailModel::STATUS_TERBIT_SPK,
                    ];
                } elseif ($fromStatus === CashoutSubkonDetailModel::STATUS_SPP) {
                    $updateData = [
                        'spp_no' => null,
                        'spp_tgl' => null,
                        'spp_add_by' => null,
                        'spp_created_at' => null,
                        'status' => CashoutSubkonDetailModel::STATUS_KONTRABON,
                    ];
                } else {
                    $updateData = [
                        'pengajuan_cair_tgl' => null,
                        'pengajuan_cari_add_by' => null,
                        'pengajuan_cari_tgl_rencana_cair' => null,
                        'pengajuan_cair_created_at' => null,
                        'status' => CashoutSubkonDetailModel::STATUS_SPP,
                    ];
                }

                $this->repo->updateDetail($detailId, $updateData);
                $groupedByContract[$contractId][] = [
                    'id_detail' => $detailId,
                    'berita_acara' => (string) ($detail['berita_acara'] ?? '-'),
                ];
            }

            $stepLabel = match ($fromStatus) {
                CashoutSubkonDetailModel::STATUS_KONTRABON => 'Kontrabon (1 -> 0)',
                CashoutSubkonDetailModel::STATUS_SPP => 'Pengajuan SPP (2 -> 1)',
                default => 'Pengajuan Direksi (3 -> 2)',
            };

            foreach ($groupedByContract as $contractId => $items) {
                $labels = implode(', ', array_column($items, 'berita_acara'));
                $summary = 'Undo ' . $stepLabel . ' untuk: ' . $labels;
                if ($alasanTrim !== '') {
                    $summary .= ' | Alasan: ' . $alasanTrim;
                }

                $this->repo->saveHistory(
                    (int) $contractId,
                    $summary,
                    $toStatus,
                    'revert_status',
                    [
                        'from_status' => $fromStatus,
                        'to_status' => $toStatus,
                        'detail_ids' => array_column($items, 'id_detail'),
                        'alasan' => $alasanTrim !== '' ? $alasanTrim : null,
                    ]
                );
            }

            $this->db->transComplete();
            if ($this->db->transStatus() === false) {
                return $this->errorResponse('Gagal membatalkan tahap termin');
            }

            return [
                'status' => 'success',
                'message' => 'Status ' . count($ids) . ' termin berhasil dikembalikan (' . $fromStatus . ' -> ' . $toStatus . ')',
                'from_status' => $fromStatus,
                'to_status' => $toStatus,
                'reverted_ids' => $ids,
                'reverted_count' => count($ids),
            ];
        } catch (\Throwable $th) {
            $this->db->transRollback();
            return [
                'status' => 'error',
                'message' => 'Terjadi kesalahan saat membatalkan tahap termin',
                'error' => $th->getMessage(),
            ];
        }
    }

    /**
     * @deprecated Pembayaran langsung termin subkon telah dinonaktifkan (Cut-off Opsi A).
     * Pencairan wajib dilakukan melalui menu Cashout V2 (/keuangan/cashout) agar tidak terjadi double-posting ledger.
     */
    public function pembayaran($id_detail, $cek_no = null, $cek_tgl = null)
    {
        if (! function_exists('site_url')) {
            helper('url');
        }

        $detailId    = (int) ($id_detail ?? 0);
        $redirectUrl = site_url('keuangan/cashout');

        if ($detailId > 0) {
            $idProyek = $this->resolveProyekIdByDetailId($detailId);
            $redirectUrl .= '?prefill_sources=' . rawurlencode('cashout_subkon_detail:' . $detailId);
            if ($idProyek !== null && $idProyek > 0) {
                $redirectUrl .= '&id_proyek=' . $idProyek;
            }
        }

        return [
            'status'       => 'error',
            'success'      => false,
            'status_code'  => 422,
            'message'      => 'Pembayaran langsung termin subkon telah dinonaktifkan. Pencairan termin subkon kini wajib dilakukan melalui menu Cashout V2 (/keuangan/cashout).',
            'redirect_url' => $redirectUrl,
            'errors'       => [
                'redirect_url' => $redirectUrl,
            ],
        ];
    }

    /**
     * Sinkronisasi balik dari CashOutService::saveCashOutV2() (dijalankan di dalam transaksi CashOutService).
     * Menghitung ulang coverage aktif dari DB, menandai termin lunas (status=4, is_paid=1) bila lunas,
     * serta menandai kontrak Selesai (status=1) bila seluruh termin non-void sudah lunas.
     */
    public function syncDetailPaymentFromCashout(int $detailId, array $cashoutHeader, ?int $actorId = null): array
    {
        if ($detailId <= 0) {
            return ['synced' => false];
        }

        $detail = $this->repo->getDetailByID($detailId);
        if (! $detail) {
            return ['synced' => false];
        }

        $contractId       = (int) ($detail['id_cashout_subkon'] ?? 0);
        $nominal          = round((float) ($detail['nominal'] ?? 0), 2);
        $coverageMap      = $this->cashoutSourceRepo->getCoveredSummaryBySources('cashout_subkon_detail', [$detailId]);
        $totalCovered     = round((float) ($coverageMap[$detailId]['total_covered'] ?? 0.0), 2);
        $noVoucher        = trim((string) ($cashoutHeader['no_voucher'] ?? ''));
        $tanggalBayar     = trim((string) ($cashoutHeader['tanggal_bayar'] ?? date('Y-m-d')));
        $idCashout        = (int) ($cashoutHeader['id'] ?? 0);
        $voucherLabel     = $noVoucher !== '' ? $noVoucher : ('#' . $idCashout);
        $beritaAcara      = (string) ($detail['berita_acara'] ?: ('#' . $detailId));
        $now              = date('Y-m-d H:i:s');
        $effectiveActorId = $actorId ?? $this->currentUserId();
        $hasHistoryTable  = $this->db->tableExists('history_log');

        if ($totalCovered >= $nominal - 0.005) {
            $this->repo->updateDetail($detailId, [
                'status'         => CashoutSubkonDetailModel::STATUS_DIBAYAR,
                'is_paid'        => 1,
                'paid_by'        => $effectiveActorId,
                'paid_at'        => $now,
                'cek_no'         => $noVoucher !== '' ? $noVoucher : null,
                'cek_tgl'        => $tanggalBayar !== '' ? $tanggalBayar : null,
                'cek_add_by'     => $effectiveActorId,
                'cek_created_at' => $now,
            ]);

            if ($hasHistoryTable) {
                $this->repo->saveHistory(
                    $contractId,
                    'Pembayaran lunas via Cashout V2 ' . $voucherLabel
                        . ' pada ' . $tanggalBayar
                        . ' untuk: ' . $beritaAcara
                        . ' (Total terbayar Rp ' . number_format($totalCovered, 0, ',', '.') . ')',
                    CashoutSubkonDetailModel::STATUS_DIBAYAR,
                    'pembayaran_cashout_v2',
                    [
                        'id_cashout'      => $idCashout,
                        'no_voucher'      => $noVoucher !== '' ? $noVoucher : null,
                        'tanggal_bayar'   => $tanggalBayar !== '' ? $tanggalBayar : null,
                        'id_detail'       => $detailId,
                        'total_covered'   => $totalCovered,
                        'nominal_termin'  => $nominal,
                        'is_full_payment' => true,
                    ],
                    $effectiveActorId
                );
            }

            $contractCompleted = false;
            $contract = $this->repo->getCashoutSubkonByID($contractId);
            if (
                $contract
                && (int) ($contract['status'] ?? 0) === CashoutSubkonModel::STATUS_BERJALAN
                && $this->allTerminPaid($contractId)
            ) {
                $this->repo->updateCashoutSubkonStatus($contractId, CashoutSubkonModel::STATUS_SELESAI);
                $contractCompleted = true;
            }

            return [
                'synced'             => true,
                'is_full_payment'    => true,
                'total_covered'      => $totalCovered,
                'contract_completed' => $contractCompleted,
            ];
        }

        if ($totalCovered > 0.005) {
            if ($hasHistoryTable) {
                $this->repo->saveHistory(
                    $contractId,
                    'Pembayaran parsial via Cashout V2 ' . $voucherLabel
                        . ' pada ' . $tanggalBayar
                        . ' untuk: ' . $beritaAcara
                        . ' (Tercover Rp ' . number_format($totalCovered, 0, ',', '.')
                        . ' / Rp ' . number_format($nominal, 0, ',', '.') . ')',
                    CashoutSubkonDetailModel::STATUS_PENGAJUAN_DIREKSI,
                    'pembayaran_parsial_cashout_v2',
                    [
                        'id_cashout'      => $idCashout,
                        'no_voucher'      => $noVoucher !== '' ? $noVoucher : null,
                        'tanggal_bayar'   => $tanggalBayar !== '' ? $tanggalBayar : null,
                        'id_detail'       => $detailId,
                        'total_covered'   => $totalCovered,
                        'nominal_termin'  => $nominal,
                        'is_full_payment' => false,
                    ],
                    $effectiveActorId
                );
            }

            return [
                'synced'             => true,
                'is_full_payment'    => false,
                'total_covered'      => $totalCovered,
                'contract_completed' => false,
            ];
        }

        return [
            'synced'             => false,
            'is_full_payment'    => false,
            'total_covered'      => $totalCovered,
            'contract_completed' => false,
        ];
    }

    /**
     * Sinkronisasi balik saat CashOutService::voidCashOut() (dijalankan di dalam transaksi CashOutService).
     * Mengembalikan status termin & kontrak bila sisa coverage aktif turun di bawah nominal termin.
     */
    public function syncDetailRevertFromVoidCashout(
        int $detailId,
        array $cashoutHeader,
        string $reason = '',
        ?int $actorId = null
    ): array {
        if ($detailId <= 0) {
            return ['reverted' => false];
        }

        $detail = $this->repo->getDetailByID($detailId);
        if (! $detail) {
            return ['reverted' => false];
        }

        $contractId       = (int) ($detail['id_cashout_subkon'] ?? 0);
        $nominal          = round((float) ($detail['nominal'] ?? 0), 2);
        $coverageMap      = $this->cashoutSourceRepo->getCoveredSummaryBySources('cashout_subkon_detail', [$detailId]);
        $remainingCovered = round((float) ($coverageMap[$detailId]['total_covered'] ?? 0.0), 2);
        $noVoucher        = trim((string) ($cashoutHeader['no_voucher'] ?? ''));
        $idCashout        = (int) ($cashoutHeader['id'] ?? 0);
        $voucherLabel     = $noVoucher !== '' ? $noVoucher : ('#' . $idCashout);
        $cleanReason      = trim($reason);
        $beritaAcara      = (string) ($detail['berita_acara'] ?: ('#' . $detailId));
        $effectiveActorId = $actorId ?? $this->currentUserId();
        $hasHistoryTable  = $this->db->tableExists('history_log');

        if ($remainingCovered >= $nominal - 0.005) {
            return [
                'reverted'          => false,
                'remaining_covered' => $remainingCovered,
            ];
        }

        $currentStatus = (int) ($detail['status'] ?? 0);
        if ($currentStatus === CashoutSubkonDetailModel::STATUS_VOID) {
            return [
                'reverted'          => false,
                'remaining_covered' => $remainingCovered,
            ];
        }

        $revertStatus = $this->determineRevertStatusForDetail($detail);

        $this->repo->updateDetail($detailId, [
            'status'         => $revertStatus,
            'is_paid'        => 0,
            'paid_by'        => null,
            'paid_at'        => null,
            'cek_no'         => null,
            'cek_tgl'        => null,
            'cek_add_by'     => null,
            'cek_created_at' => null,
        ]);

        $contractReopened = false;
        $contract = $this->repo->getCashoutSubkonByID($contractId);
        if ($contract && (int) ($contract['status'] ?? 0) === CashoutSubkonModel::STATUS_SELESAI) {
            $this->repo->updateCashoutSubkonStatus($contractId, CashoutSubkonModel::STATUS_BERJALAN);
            $contractReopened = true;
        }

        if ($hasHistoryTable) {
            $summary = 'Pembatalan/Void Cashout V2 ' . $voucherLabel
                . ($cleanReason !== '' ? ': ' . $cleanReason : '')
                . ' untuk: ' . $beritaAcara;

            $this->repo->saveHistory(
                $contractId,
                $summary,
                $revertStatus,
                'void_cashout_v2',
                [
                    'id_cashout'        => $idCashout,
                    'no_voucher'        => $noVoucher !== '' ? $noVoucher : null,
                    'reason'            => $cleanReason !== '' ? $cleanReason : null,
                    'id_detail'         => $detailId,
                    'remaining_covered' => $remainingCovered,
                    'reverted_status'   => $revertStatus,
                    'contract_reopened' => $contractReopened,
                ],
                $effectiveActorId
            );
        }

        return [
            'reverted'          => true,
            'reverted_status'   => $revertStatus,
            'remaining_covered' => $remainingCovered,
            'contract_reopened' => $contractReopened,
        ];
    }

    private function determineRevertStatusForDetail(array $detail): int
    {
        $pengajuanCairTgl = trim((string) ($detail['pengajuan_cair_tgl'] ?? ''));
        if ($pengajuanCairTgl !== '' && $pengajuanCairTgl !== '0000-00-00') {
            return CashoutSubkonDetailModel::STATUS_PENGAJUAN_DIREKSI;
        }

        $sppNo  = trim((string) ($detail['spp_no'] ?? ''));
        $sppTgl = trim((string) ($detail['spp_tgl'] ?? ''));
        if ($sppNo !== '' || ($sppTgl !== '' && $sppTgl !== '0000-00-00')) {
            return CashoutSubkonDetailModel::STATUS_SPP;
        }

        $jatuhTempo = trim((string) ($detail['tanggal_jatuh_tempo'] ?? ''));
        if ($jatuhTempo !== '' && $jatuhTempo !== '0000-00-00') {
            return CashoutSubkonDetailModel::STATUS_KONTRABON;
        }

        return CashoutSubkonDetailModel::STATUS_TERBIT_SPK;
    }

    private function resolveProyekIdByDetailId(int $detailId): ?int
    {
        if (
            $detailId <= 0
            || ! $this->db->tableExists('cashout_subkon_detail')
            || ! $this->db->tableExists('cashout_subkon_kavling')
        ) {
            return null;
        }

        $row = $this->db->table('cashout_subkon_detail csd')
            ->select('MIN(cl.id_proyek) AS id_proyek', false)
            ->join('cashout_subkon_kavling csk', 'csk.id_cashout_subkon = csd.id_cashout_subkon', 'inner')
            ->join('kavling k', 'k.id_kavling = csk.id_kavling', 'inner')
            ->join('jalan j', 'j.id_jalan = k.id_jalan', 'inner')
            ->join('cluster cl', 'cl.id_cluster = j.id_cluster', 'inner')
            ->where('csd.id_cashout_subkon_detail', $detailId)
            ->get()
            ->getRowArray();

        return $row && isset($row['id_proyek']) && $row['id_proyek'] !== null
            ? (int) $row['id_proyek']
            : null;
    }

    /**
     * Tutup kontrak SPK Subkon lebih awal (Void atau Selesai Sebagian berdasarkan fakta pembayaran DB).
     */
    public function closeContract(int $idCashoutSubkon, string $alasan, ?int $actorId = null): array
    {
        $alasanTrim = trim($alasan);
        if ($idCashoutSubkon <= 0) {
            return $this->errorResponse('ID kontrak cashout subkon tidak valid');
        }
        if ($alasanTrim === '') {
            return $this->errorResponse('Alasan penutupan kontrak wajib diisi');
        }

        $effectiveActorId = $actorId ?? $this->currentUserId();

        try {
            $this->db->transStart();

            $result = $this->executeCloseContract($idCashoutSubkon, $alasanTrim, $effectiveActorId);
            if ($result['status'] !== 'success') {
                $this->db->transRollback();
                return $result;
            }

            $this->db->transComplete();
            if ($this->db->transStatus() === false) {
                return $this->errorResponse('Gagal menyimpan penutupan kontrak SPK Subkon');
            }

            $data = $result['data'];
            $statusLabel = (string) ($data['status_label'] ?? '');
            $this->notifyCashoutSubkon(
                $idCashoutSubkon,
                [3, 7],
                'Kontrak SPK Subkon #' . $idCashoutSubkon . ' telah ditutup (' . $statusLabel . '). Alasan: ' . $alasanTrim,
                $effectiveActorId
            );

            return $result;
        } catch (\Throwable $th) {
            $this->db->transRollback();
            return [
                'status' => 'error',
                'message' => 'Terjadi kesalahan saat menutup kontrak SPK Subkon',
                'error' => $th->getMessage(),
            ];
        }
    }

    /**
     * Ganti Subkon Atomik dalam 1 DB Transaction:
     * 1. Tutup kontrak lama (Selesai Sebagian / Void) sehingga kavling terbuka.
     * 2. Terbitkan SPK Subkon baru dengan replaced_from_id = $idOldContract.
     */
    public function replaceSubkon(int $idOldContract, array $post, ?int $actorId = null, $file = null): array
    {
        if ($idOldContract <= 0) {
            return $this->errorResponse('ID kontrak lama tidak valid');
        }

        $alasanTrim = trim((string) ($post['alasan'] ?? ($post['closed_reason'] ?? '')));
        if ($alasanTrim === '') {
            return $this->errorResponse('Alasan penggantian subkon wajib diisi');
        }

        $oldContract = $this->repo->getCashoutSubkonByID($idOldContract);
        if (!$oldContract) {
            return $this->errorResponse('Data kontrak cashout subkon lama tidak ditemukan');
        }

        if ((int) ($oldContract['status'] ?? 0) !== CashoutSubkonModel::STATUS_BERJALAN) {
            return $this->errorResponse('Hanya kontrak berstatus Berjalan yang dapat diganti subkonnya');
        }

        $oldKavlings = $this->normalizeIdList($this->repo->getKavlingBySubkonId($idOldContract));
        $requestedKavlings = isset($post['id_kavling']) && is_array($post['id_kavling'])
            ? $this->normalizeIdList($post['id_kavling'])
            : [];
        $newKavlings = $requestedKavlings !== [] ? $requestedKavlings : $oldKavlings;

        if ($newKavlings === []) {
            return $this->errorResponse('Kavling untuk SPK Subkon baru harus diisi');
        }

        $newSpkData = $post;
        unset($newSpkData['id_cashout_subkon']);
        $newSpkData['id_kavling'] = $newKavlings;
        $newSpkData['replaced_from_id'] = $idOldContract;

        if (empty($newSpkData['nama_subkon']) && !empty($newSpkData['subkon_nama'])) {
            $newSpkData['nama_subkon'] = $newSpkData['subkon_nama'];
        }

        if (!empty($newSpkData['id_subkon'])) {
            $existingSubkon = $this->repo->getSubkonByID((int) $newSpkData['id_subkon']);
            if ($existingSubkon) {
                $existingSubkonArr = is_array($existingSubkon) ? $existingSubkon : (array) $existingSubkon;
                if (empty($newSpkData['nama_subkon'])) {
                    $newSpkData['nama_subkon'] = (string) ($existingSubkonArr['nama_subkon'] ?? '');
                }
                if (empty($newSpkData['hp1_subkon'])) {
                    $newSpkData['hp1_subkon'] = (string) ($existingSubkonArr['hp1_subkon'] ?? '-');
                }
                if (empty($newSpkData['alamat_subkon'])) {
                    $newSpkData['alamat_subkon'] = (string) ($existingSubkonArr['alamat_subkon'] ?? '-');
                }
            }
        }

        $uploadedFile = $file;
        if ($uploadedFile === null && ($post['file_surat'] ?? null) instanceof \CodeIgniter\HTTP\Files\UploadedFile) {
            $uploadedFile = $post['file_surat'];
        }

        // Pre-validasi kontrak baru dengan mengecualikan $idOldContract yang akan ditutup di transaksi yang sama
        $validation = $this->validateCashoutSubkonData($newSpkData, $uploadedFile, false, $idOldContract);
        if ($validation['status'] === 'error') {
            return $validation;
        }

        $effectiveActorId = $actorId ?? $this->currentUserId();

        try {
            $this->db->transStart();

            $closeResult = $this->executeCloseContract($idOldContract, $alasanTrim, $effectiveActorId);
            if ($closeResult['status'] !== 'success') {
                $this->db->transRollback();
                return $closeResult;
            }

            $createResult = $this->executeSaveCashoutSubkon($newSpkData, $uploadedFile, $effectiveActorId);
            if ($createResult['status'] !== 'success') {
                $this->db->transRollback();
                return $createResult;
            }

            $newId = (int) $createResult['id_cashout_subkon'];
            $newContractRow = $this->repo->getCashoutSubkonByID($newId);
            $oldNomorSurat = (string) ($oldContract['nomor_surat'] ?? ('#' . $idOldContract));
            $newNomorSurat = (string) ($newContractRow['nomor_surat'] ?? $newSpkData['nomor_surat'] ?? ('#' . $newId));

            $this->repo->saveHistory(
                $idOldContract,
                'Digantikan oleh SPK baru #' . $newNomorSurat . ' (ID #' . $newId . ') | Alasan: ' . $alasanTrim,
                (int) ($closeResult['data']['status'] ?? CashoutSubkonModel::STATUS_SELESAI_SEBAGIAN),
                'replaced_by_contract',
                [
                    'new_contract_id' => $newId,
                    'new_nomor_surat' => $newNomorSurat,
                    'alasan' => $alasanTrim,
                ],
                $effectiveActorId
            );

            $this->repo->saveHistory(
                $newId,
                'Menggantikan SPK lama #' . $oldNomorSurat . ' (ID #' . $idOldContract . ') | Alasan: ' . $alasanTrim,
                CashoutSubkonDetailModel::STATUS_TERBIT_SPK,
                'replaces_contract',
                [
                    'replaced_from_id' => $idOldContract,
                    'old_nomor_surat' => $oldNomorSurat,
                    'alasan' => $alasanTrim,
                ],
                $effectiveActorId
            );

            $this->db->transComplete();
            if ($this->db->transStatus() === false) {
                return $this->errorResponse('Gagal memproses penggantian subkon');
            }

            $this->notifyCashoutSubkon(
                $newId,
                [3, 7],
                'Penggantian Subkon selesai: SPK lama ' . $oldNomorSurat . ' digantikan oleh SPK baru ' . $newNomorSurat . '. Alasan: ' . $alasanTrim,
                $effectiveActorId
            );

            $newStatus = (int) ($newContractRow['status'] ?? CashoutSubkonModel::STATUS_BERJALAN);

            return [
                'status' => 'success',
                'message' => 'Subkon berhasil diganti dan SPK baru berhasil dibuat',
                'data' => [
                    'old_contract' => $closeResult['data'],
                    'new_contract' => [
                        'id_cashout_subkon' => $newId,
                        'id_subkon' => (int) ($newContractRow['id_subkon'] ?? 0),
                        'nomor_surat' => $newNomorSurat,
                        'tanggal_surat' => (string) ($newContractRow['tanggal_surat'] ?? ($newSpkData['tanggal_surat'] ?? '')),
                        'total_nominal' => round((float) ($newContractRow['total_nominal'] ?? 0), 2),
                        'status' => $newStatus,
                        'status_label' => $this->contractStatusLabel($newStatus),
                        'replaced_from_id' => $idOldContract,
                        'id_kavling' => $newKavlings,
                    ],
                ],
            ];
        } catch (\Throwable $th) {
            $this->db->transRollback();
            return [
                'status' => 'error',
                'message' => 'Terjadi kesalahan saat memproses penggantian subkon',
                'error' => $th->getMessage(),
            ];
        }
    }

    /**
     * Eksekusi internal penutupan kontrak tanpa membuka transaksi baru (dipakai closeContract & replaceSubkon).
     */
    private function executeCloseContract(int $idCashoutSubkon, string $alasanTrim, ?int $actorId = null): array
    {
        $contract = $this->repo->getCashoutSubkonByID($idCashoutSubkon);
        if (!$contract) {
            return $this->errorResponse('Data kontrak cashout subkon tidak ditemukan');
        }

        if ((int) ($contract['status'] ?? 0) !== CashoutSubkonModel::STATUS_BERJALAN) {
            return $this->errorResponse('Hanya kontrak berstatus Berjalan yang dapat ditutup atau di-void');
        }

        $details = $this->repo->getDetailByCashoutSubkonID($idCashoutSubkon);
        $detailIds = array_values(array_unique(array_filter(array_map(
            static fn (array $d): int => (int) ($d['id_cashout_subkon_detail'] ?? 0),
            $details
        ))));

        $coverageMap = [];
        if ($detailIds !== [] && $this->db->tableExists('cashout_source') && $this->db->tableExists('cashout')) {
            $coverageMap = $this->cashoutSourceRepo->getCoveredSummaryBySources('cashout_subkon_detail', $detailIds);
        }

        $kavlingIds = $this->normalizeIdList($this->repo->getKavlingBySubkonId($idCashoutSubkon));
        $now = date('Y-m-d H:i:s');

        $totalKontrakAwal = round((float) ($contract['total_nominal'] ?? 0), 2);
        $totalTerbayar = 0.0;
        $totalDibatalkan = 0.0;
        $jumlahTerminLunas = 0;
        $jumlahTerminParsial = 0;
        $jumlahTerminVoid = 0;

        $fullyCoveredUpdates = [];
        $partialUpdates = [];
        $voidUpdates = [];

        foreach ($details as $detail) {
            $detailId = (int) ($detail['id_cashout_subkon_detail'] ?? 0);
            $nominal = round((float) ($detail['nominal'] ?? 0), 2);
            $status = (int) ($detail['status'] ?? 0);
            $isPaid = (int) ($detail['is_paid'] ?? 0);
            $nominalCovered = round((float) ($coverageMap[$detailId]['total_covered'] ?? 0.0), 2);
            $existingKet = (string) ($detail['keterangan'] ?? '');

            // 1. Sudah lunas utuh
            if ($isPaid === 1 || $status === CashoutSubkonDetailModel::STATUS_DIBAYAR) {
                $totalTerbayar = round($totalTerbayar + $nominal, 2);
                $jumlahTerminLunas++;
                continue;
            }

            // 2. Sudah void sebelumnya
            if ($status === CashoutSubkonDetailModel::STATUS_VOID) {
                $totalDibatalkan = round($totalDibatalkan + $nominal, 2);
                $jumlahTerminVoid++;
                continue;
            }

            // 3. Sudah ada coverage Cashout V2 aktif
            if ($nominalCovered > 0.005) {
                if ($nominalCovered < $nominal - 0.005) {
                    $finalNominal = round($nominalCovered, 2);
                    $cancelledPortion = round(max(0.0, $nominal - $finalNominal), 2);
                    $note = 'Ditutup parsial dari nominal awal Rp ' . number_format($nominal, 0, ',', '.') . ' saat penutupan kontrak (' . $alasanTrim . ')';

                    $partialUpdates[] = [
                        'id_detail' => $detailId,
                        'final_nominal' => $finalNominal,
                        'keterangan' => $this->appendKeteranganNote($existingKet, $note),
                    ];

                    $totalTerbayar = round($totalTerbayar + $finalNominal, 2);
                    $totalDibatalkan = round($totalDibatalkan + $cancelledPortion, 2);
                    $jumlahTerminParsial++;
                } else {
                    $fullyCoveredUpdates[] = [
                        'id_detail' => $detailId,
                    ];

                    $totalTerbayar = round($totalTerbayar + $nominal, 2);
                    $jumlahTerminLunas++;
                }
                continue;
            }

            // 4. Belum dibayar sama sekali -> Void
            $note = 'Dibatalkan saat penutupan kontrak: ' . $alasanTrim;
            $voidUpdates[] = [
                'id_detail' => $detailId,
                'keterangan' => $this->appendKeteranganNote($existingKet, $note),
            ];
            $totalDibatalkan = round($totalDibatalkan + $nominal, 2);
            $jumlahTerminVoid++;
        }

        if ($partialUpdates === [] && $voidUpdates === []) {
            return $this->errorResponse('Seluruh termin kontrak sudah lunas; kontrak tidak perlu dihentikan lebih awal.');
        }

        $newContractStatus = $totalTerbayar <= 0.005
            ? CashoutSubkonModel::STATUS_VOID
            : CashoutSubkonModel::STATUS_SELESAI_SEBAGIAN;

        foreach ($fullyCoveredUpdates as $item) {
            $this->repo->updateDetail((int) $item['id_detail'], [
                'status' => CashoutSubkonDetailModel::STATUS_DIBAYAR,
                'is_paid' => 1,
                'paid_by' => $actorId,
                'paid_at' => $now,
            ]);
        }

        foreach ($partialUpdates as $item) {
            $detailId = (int) $item['id_detail'];
            $finalNominal = (float) $item['final_nominal'];

            $this->repo->updateDetail($detailId, [
                'nominal' => $finalNominal,
                'status' => CashoutSubkonDetailModel::STATUS_DIBAYAR,
                'is_paid' => 1,
                'paid_by' => $actorId,
                'paid_at' => $now,
                'keterangan' => $item['keterangan'],
            ]);

            $this->repo->rebalanceDetailAllocationsForNominal($detailId, $finalNominal, $kavlingIds, $actorId);
        }

        foreach ($voidUpdates as $item) {
            $this->repo->updateDetail((int) $item['id_detail'], [
                'status' => CashoutSubkonDetailModel::STATUS_VOID,
                'is_paid' => 0,
                'keterangan' => $item['keterangan'],
            ]);
        }

        $this->repo->updateContract($idCashoutSubkon, [
            'status' => $newContractStatus,
            'closed_reason' => $alasanTrim,
            'closed_at' => $now,
            'closed_by' => $actorId,
            'updated_at' => $now,
            'edit_by' => $actorId,
        ]);

        $statusLabel = $this->contractStatusLabel($newContractStatus);
        $summary = 'Penutupan Kontrak (' . $statusLabel . ')'
            . ' | Terbayar: Rp ' . number_format($totalTerbayar, 0, ',', '.')
            . ' | Dibatalkan: Rp ' . number_format($totalDibatalkan, 0, ',', '.')
            . ' | Alasan: ' . $alasanTrim;

        $this->repo->saveHistory(
            $idCashoutSubkon,
            $summary,
            $newContractStatus,
            $newContractStatus === CashoutSubkonModel::STATUS_VOID ? 'void_contract' : 'close_contract_partial',
            [
                'contract_status' => $newContractStatus,
                'status_label' => $statusLabel,
                'total_kontrak_awal' => $totalKontrakAwal,
                'total_terbayar' => $totalTerbayar,
                'total_dibatalkan' => $totalDibatalkan,
                'jumlah_termin_lunas' => $jumlahTerminLunas,
                'jumlah_termin_parsial' => $jumlahTerminParsial,
                'jumlah_termin_void' => $jumlahTerminVoid,
                'alasan' => $alasanTrim,
                'kavling_ids_released' => $kavlingIds,
            ],
            $actorId
        );

        return [
            'status' => 'success',
            'message' => $newContractStatus === CashoutSubkonModel::STATUS_VOID
                ? 'Kontrak SPK Subkon berhasil di-void'
                : 'Kontrak SPK Subkon berhasil ditutup sebagian',
            'data' => [
                'id_cashout_subkon' => $idCashoutSubkon,
                'status' => $newContractStatus,
                'status_label' => $statusLabel,
                'total_kontrak_awal' => $totalKontrakAwal,
                'total_terbayar' => $totalTerbayar,
                'total_dibatalkan' => $totalDibatalkan,
                'jumlah_termin_lunas' => $jumlahTerminLunas,
                'jumlah_termin_parsial' => $jumlahTerminParsial,
                'jumlah_termin_void' => $jumlahTerminVoid,
                'kavling_ids_released' => $kavlingIds,
            ],
        ];
    }

    public function getHistory($id_cashout_subkon): array
    {
        if (empty($id_cashout_subkon)) {
            return $this->errorResponse('ID tidak ditemukan');
        }

        return [
            'status' => 'success',
            'data' => $this->repo->getHistoryByIDCashoutSubkon($id_cashout_subkon),
        ];
    }

    private function allTerminPaid(int $id_cashout_subkon): bool
    {
        $details = $this->repo->getDetailByCashoutSubkonID($id_cashout_subkon);
        if (empty($details)) {
            return false;
        }

        $activeCount = 0;
        foreach ($details as $detail) {
            $status = (int) $detail['status'];
            if ($status === CashoutSubkonDetailModel::STATUS_VOID) {
                continue;
            }
            $activeCount++;
            if ($status !== CashoutSubkonDetailModel::STATUS_DIBAYAR) {
                return false;
            }
        }

        return $activeCount > 0;
    }

    private function notifyCashoutSubkon(int $id_cashout_subkon, array $targets, string $message, ?int $actorId = null): void
    {
        try {
            $id_kavlings = $this->repo->getKavlingBySubkonId($id_cashout_subkon);
            if (empty($id_kavlings)) {
                return;
            }

            $effectiveActorId = $actorId ?? ($this->currentUserId() ?? 0);
            foreach ($id_kavlings as $id_kavling) {
                $this->notifikasiService->tambah_notif(
                    $targets,
                    $message,
                    $effectiveActorId,
                    $id_kavling,
                    null,
                    NotificationEvent::CASHOUT_SUBKON,
                    null,
                    'cashout/subkon?open_kavling=' . $id_kavling,
                    NotificationEvent::CASHOUT_SUBKON
                );
            }
        } catch (\Throwable $e) {
            log_message('error', '[CashoutSubkonService::notifyCashoutSubkon] {message}', ['message' => $e->getMessage()]);
        }
    }

    private function hasProgressedTermin(int $id_cashout_subkon): bool
    {
        foreach ($this->repo->getDetailByCashoutSubkonID($id_cashout_subkon) as $detail) {
            if ((int) $detail['status'] !== CashoutSubkonDetailModel::STATUS_TERBIT_SPK) {
                return true;
            }
        }

        return false;
    }

    private function validateCashoutSubkonData(
        array $data,
        $file,
        bool $requireFile = true,
        ?int $excludeConflictContractId = null
    ): array {
        if (empty($data['nama_subkon']) || empty($data['hp1_subkon']) || empty($data['alamat_subkon'])) {
            return $this->errorResponse('Subkon Harus diisi');
        }

        if (empty($data['id_kavling']) || ! is_array($data['id_kavling'])) {
            return $this->errorResponse('Kavling Harus diisi');
        }

        $kavlingIds = $this->normalizeIdList($data['id_kavling']);
        if ($kavlingIds === []) {
            return $this->errorResponse('Kavling Harus diisi');
        }

        if (empty($data['tanggal_surat'])) {
            return $this->errorResponse('Tanggal Surat Harus diisi');
        }

        if (empty($data['nomor_surat'])) {
            return $this->errorResponse('No. Surat Harus diisi');
        }

        $totalNominal = round($this->cleanNumeric($data['total_nominal'] ?? 0), 2);
        if ($totalNominal <= 0) {
            return $this->errorResponse('Total Nominal harus diisi');
        }

        $isNew = empty($data['id_cashout_subkon']);
        $hasUploadedFile = $file !== null && (!method_exists($file, 'getError') || $file->getError() !== UPLOAD_ERR_NO_FILE);

        if ($hasUploadedFile) {
            if (!method_exists($file, 'isValid') || !$file->isValid()) {
                return $this->errorResponse('File SPK tidak valid atau gagal diunggah');
            }
            $maxBytes = 10 * 1024 * 1024;
            if (method_exists($file, 'getSize') && (int) $file->getSize() > $maxBytes) {
                return $this->errorResponse('Ukuran file SPK maksimal 10 MB');
            }
            $allowedMimes = [
                'application/pdf',
                'image/jpeg',
                'image/png',
                'image/webp',
                'application/msword',
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            ];
            if (method_exists($file, 'getMimeType')) {
                $mime = strtolower((string) $file->getMimeType());
                if ($mime !== '' && !in_array($mime, $allowedMimes, true)) {
                    return $this->errorResponse('Format file SPK harus berupa PDF, gambar (JPG/PNG/WEBP), atau DOC/DOCX');
                }
            }
        } elseif ($isNew && $requireFile) {
            return $this->errorResponse('Soft file SPK harus diupload');
        }

        if (! $isNew) {
            $existingContract = $this->repo->getCashoutSubkonByID((int) $data['id_cashout_subkon']);
            if (! $existingContract) {
                return $this->errorResponse('Data kontrak cashout subkon tidak ditemukan');
            }
            if ((int) ($existingContract['status'] ?? 0) !== CashoutSubkonModel::STATUS_BERJALAN) {
                return $this->errorResponse('SPK tidak dapat diubah karena kontrak sudah tidak berstatus Berjalan');
            }
            if ($this->hasProgressedTermin((int) $data['id_cashout_subkon'])) {
                return $this->errorResponse('SPK tidak dapat diubah karena termin sudah berjalan');
            }
        }

        // Validasi konflik kavling terhadap SPK Subkon lain yang masih berstatus Berjalan (0)
        $excludeId = ($excludeConflictContractId !== null && $excludeConflictContractId > 0)
            ? $excludeConflictContractId
            : (!$isNew ? (int) $data['id_cashout_subkon'] : null);
        $conflicts = $this->repo->findActiveContractConflictsByKavlings($kavlingIds, $excludeId);
        if ($conflicts !== []) {
            $conflictLabels = [];
            foreach ($conflicts as $c) {
                $jalan = trim((string) ($c['nama_jalan'] ?? ''));
                $noKav = trim((string) ($c['no_kavling'] ?? ''));
                $kavLabel = ($jalan !== '' || $noKav !== '')
                    ? trim($jalan . ' No ' . $noKav)
                    : ('Kavling #' . (int) ($c['id_kavling'] ?? 0));
                $spkNo = trim((string) ($c['nomor_surat'] ?? ('#' . (int) ($c['id_cashout_subkon'] ?? 0))));
                $conflictLabels[] = $kavLabel . ' (' . $spkNo . ')';
            }

            return $this->errorResponse(
                'Kavling berikut masih terikat pada SPK Subkon aktif (Berjalan): '
                . implode(', ', array_unique($conflictLabels))
                . '. Tutup kontrak atau gunakan fitur Ganti Subkon terlebih dahulu.'
            );
        }

        $beritaAcara = isset($data['berita_acara']) && is_array($data['berita_acara']) ? array_values($data['berita_acara']) : [];
        $persentase = isset($data['persentase']) && is_array($data['persentase']) ? array_values($data['persentase']) : [];
        $detailIds = isset($data['id_cashout_subkon_detail']) && is_array($data['id_cashout_subkon_detail'])
            ? array_values($data['id_cashout_subkon_detail'])
            : array_fill(0, count($beritaAcara), '');

        if (count($beritaAcara) < 1 || count($detailIds) !== count($beritaAcara) || count($persentase) !== count($beritaAcara)) {
            return $this->errorResponse('Minimal harus terdapat 1 termin pembayaran yang lengkap');
        }

        foreach ($beritaAcara as $ba) {
            if (trim((string) $ba) === '') {
                return $this->errorResponse('Nama / Berita Acara setiap termin wajib diisi');
            }
        }

        $totalPercentage = 0.0;
        foreach ($persentase as $p) {
            $percentage = $this->cleanNumeric($p);
            if ($percentage <= 0) {
                return $this->errorResponse('Persentase termin harus lebih dari 0');
            }
            $totalPercentage += $percentage;
        }

        if (abs($totalPercentage - 100.0) > 0.01) {
            return $this->errorResponse('Total Persentase harus 100%');
        }

        if (isset($data['nominal']) && is_array($data['nominal']) && count($data['nominal']) > 0) {
            $nominals = array_values($data['nominal']);
            if (count($nominals) !== count($beritaAcara)) {
                return $this->errorResponse('Jumlah nominal termin tidak sesuai dengan jumlah termin');
            }
            $totalTerminNominal = 0.0;
            foreach ($nominals as $nom) {
                $val = round($this->cleanNumeric($nom), 2);
                if ($val <= 0) {
                    return $this->errorResponse('Nominal setiap termin harus lebih dari 0');
                }
                $totalTerminNominal = round($totalTerminNominal + $val, 2);
            }
            if (abs($totalTerminNominal - $totalNominal) > 0.01) {
                return $this->errorResponse('Total nominal termin harus sama dengan total nominal kontrak');
            }
        }

        return ['status' => 'success'];
    }

    private function contractStatusLabel(int $status): string
    {
        return match ($status) {
            CashoutSubkonModel::STATUS_BERJALAN => 'Berjalan',
            CashoutSubkonModel::STATUS_SELESAI => 'Selesai Penuh',
            CashoutSubkonModel::STATUS_SELESAI_SEBAGIAN => 'Selesai Sebagian / Ganti Subkon',
            CashoutSubkonModel::STATUS_VOID => 'Void / Dibatalkan',
            default => 'Tidak Diketahui',
        };
    }

    private function formatContractChainItem(?array $row): ?array
    {
        if (!$row) {
            return null;
        }

        $st = (int) ($row['status'] ?? 0);

        return [
            'id_cashout_subkon' => (int) ($row['id_cashout_subkon'] ?? 0),
            'nomor_surat' => (string) ($row['nomor_surat'] ?? ''),
            'nama_subkon' => (string) ($row['nama_subkon'] ?? ''),
            'status' => $st,
            'status_label' => $this->contractStatusLabel($st),
            'total_nominal' => round((float) ($row['total_nominal'] ?? 0), 2),
            'closed_at' => $row['closed_at'] ?? null,
            'created_at' => $row['created_at'] ?? null,
        ];
    }

    private function appendKeteranganNote(string $existing, string $note): string
    {
        $existingTrim = trim($existing);
        $noteTrim = trim($note);
        if ($existingTrim === '') {
            return $noteTrim;
        }
        if ($noteTrim === '') {
            return $existingTrim;
        }

        return $existingTrim . ' | ' . $noteTrim;
    }

    private function validateRequired(array $fields): array
    {
        foreach ($fields as $message => $value) {
            if (empty($value)) {
                return $this->errorResponse($message);
            }
        }

        return ['status' => 'success'];
    }

    private function errorResponse(string $message): array
    {
        return [
            'status' => 'error',
            'message' => $message,
        ];
    }

    private function decodeCsv(?string $csv): array
    {
        if (empty($csv)) {
            return [];
        }

        return array_values(array_filter(explode(',', $csv), static fn ($value) => $value !== ''));
    }

    private function decodeKavlings(?string $value): array
    {
        $items = [];
        foreach ($this->decodeCsv($value) as $item) {
            $parts = explode('|', $item);
            if (count($parts) < 3) {
                continue;
            }

            $items[] = [
                'id_kavling' => $parts[0],
                'nama_jalan' => $parts[1],
                'no_kavling' => $parts[2],
            ];
        }

        return $items;
    }

    private function formatKavlingList(array $kavlings): string
    {
        if (empty($kavlings)) {
            return '-';
        }

        return implode('<br>', array_map(
            fn ($item) => $this->escape($item['nama_jalan']) . ' No ' . $this->escape($item['no_kavling']),
            $kavlings
        ));
    }

    private function formatDateList(?string $csv): string
    {
        $dates = $this->decodeCsv($csv);
        if (empty($dates)) {
            return '-';
        }

        return implode('<br>', array_map(fn ($date) => $this->formatDate($date), $dates));
    }

    private function formatDate(?string $date): string
    {
        if (empty($date) || $date === '0000-00-00') {
            return '-';
        }

        return date('d M Y', strtotime($date));
    }

    private function formatDateTime(?string $datetime): string
    {
        if (empty($datetime) || $datetime === '0000-00-00 00:00:00') {
            return '-';
        }

        return date('d M Y H:i', strtotime($datetime));
    }

    private function formatHutang(float $total, ?string $dates): string
    {
        if ($total <= 0) {
            return '-';
        }

        $html = number_format($total, 0, '.', ',');
        $dateList = $this->formatDateList($dates);
        if ($dateList !== '-') {
            $html .= '<br><small class="text-muted">Tenggat: ' . $dateList . '</small>';
        }

        return $html;
    }

    private function normalizeTerminRows(array $rows): array
    {
        return array_map(function ($row) {
            return [
                'id_cashout_subkon_detail' => (int) ($row['id_cashout_subkon_detail'] ?? 0),
                'id_cashout_subkon' => (int) ($row['id_cashout_subkon'] ?? 0),
                'id_proyek' => isset($row['id_proyek']) && $row['id_proyek'] !== null ? (int) $row['id_proyek'] : null,
                'status_kontrak' => isset($row['status_kontrak']) ? (int) $row['status_kontrak'] : 0,
                'berita_acara' => (string) ($row['berita_acara'] ?? ''),
                'persentase' => (float) ($row['persentase'] ?? 0),
                'nominal' => (float) ($row['nominal'] ?? 0),
                'tanggal_jatuh_tempo' => $row['tanggal_jatuh_tempo'] ?? '',
                'status' => (int) ($row['status'] ?? 0),
                'spp_no' => (string) ($row['spp_no'] ?? ''),
                'spp_tgl' => $row['spp_tgl'] ?? '',
                'pengajuan_cair_tgl' => $row['pengajuan_cair_tgl'] ?? '',
                'pengajuan_cari_tgl_rencana_cair' => $row['pengajuan_cari_tgl_rencana_cair'] ?? '',
                'cek_no' => (string) ($row['cek_no'] ?? ''),
                'cek_tgl' => $row['cek_tgl'] ?? '',
                'is_paid' => (int) ($row['is_paid'] ?? 0),
                'keterangan' => (string) ($row['keterangan'] ?? ''),
                'has_active_cashout_link' => (bool) ($row['has_active_cashout_link'] ?? false),
                'nominal_covered' => round((float) ($row['nominal_covered'] ?? 0), 2),
                'nominal_sisa' => round((float) ($row['nominal_sisa'] ?? 0), 2),
                'cashout_vouchers' => array_values((array) ($row['cashout_vouchers'] ?? [])),
                'linked_cashouts' => array_values((array) ($row['linked_cashouts'] ?? [])),
            ];
        }, $rows);
    }

    private function escape(?string $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }

    private function statusBadge(int $detailStatus, int $mainStatus): string
    {
        if ($mainStatus === CashoutSubkonModel::STATUS_VOID || $detailStatus === CashoutSubkonDetailModel::STATUS_VOID) {
            return '<span class="badge badge-danger">Dibatalkan / Void</span>';
        }

        if ($mainStatus === CashoutSubkonModel::STATUS_SELESAI || $detailStatus === CashoutSubkonDetailModel::STATUS_DIBAYAR) {
            return '<span class="badge badge-success">Lunas / Dibayar</span>';
        }

        $labels = [
            CashoutSubkonDetailModel::STATUS_TERBIT_SPK => ['badge-primary', 'SPK Terbit / Menunggu Kontrabon'],
            CashoutSubkonDetailModel::STATUS_KONTRABON => ['badge-secondary', 'Kontrabon / Jatuh Tempo'],
            CashoutSubkonDetailModel::STATUS_SPP => ['badge-info', 'SPP Diajukan'],
            CashoutSubkonDetailModel::STATUS_PENGAJUAN_DIREKSI => ['badge-warning', 'Diajukan ke Direksi / Siap Cair'],
        ];

        [$class, $label] = $labels[$detailStatus] ?? ['badge-light', '-'];
        return '<span class="badge ' . $class . '">' . $label . '</span>';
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
        } elseif (substr_count($cleaned, '.') > 1) {
            $cleaned = str_replace('.', '', $cleaned);
        } else {
            $cleaned = str_replace(',', '', $cleaned);
        }

        return is_numeric($cleaned) ? (float) $cleaned : 0.0;
    }

    public function num($number): float
    {
        return $this->cleanNumeric($number);
    }

    private function normalizeIdList(array $ids): array
    {
        return array_values(array_unique(array_filter(
            array_map('intval', $ids),
            static fn (int $id): bool => $id > 0
        )));
    }

    private function isValidDate(string $date): bool
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return false;
        }

        $dt = \DateTimeImmutable::createFromFormat('Y-m-d', $date);

        return $dt !== false && $dt->format('Y-m-d') === $date;
    }

    private function currentUserId(): ?int
    {
        if (function_exists('user_id')) {
            $id = user_id();
            if ($id !== null && (int) $id > 0) {
                return (int) $id;
            }
        }

        return null;
    }
}
