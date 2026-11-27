<?php

namespace App\Services\Keuangan\Cashout;

use App\Enums\NotificationEvent;
use App\Models\CashoutSubkonDetailModel;
use App\Models\CashoutSubkonModel;
use App\Repositories\Keuangan\Cashout\CashoutSubkonRepo;
use App\Repositories\Keuangan\CashoutSourceRepository;
use App\Repositories\KavlingRepository;
use App\Services\FileAccessService;
use App\Services\FinanceLedgerService;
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
    protected $ledgerService;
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
        $this->kavlingRepo = $kavlingRepo ?? new KavlingRepository();
        $this->storageService = new StorageService();
        $this->fileAccessService = new FileAccessService();
        $this->ledgerService = new FinanceLedgerService();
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

        return [
            'contract_statuses' => $contractStatuses,
            'detail_statuses' => $detailStatuses,
            'statuses' => $legacyStatuses,
            'termin_statuses' => $detailStatuses,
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

    public function getDataTablesRaw(array $var): array
    {
        $var = $this->normalizeDataTablesParams($var);
        $result = $this->repo->getDataTables($var);
        $items = [];

        foreach ($result['rows'] as $row) {
            $idKavlings = $this->decodeCsv($row->id_kavlings ?? null);
            $selectedKavlings = $this->decodeKavlings($row->kavling_options ?? null);

            $items[] = [
                'id_cashout_subkon' => (int) $row->id_cashout_subkon,
                'id_proyek' => isset($row->id_proyek) && $row->id_proyek !== null ? (int) $row->id_proyek : null,
                'nama_proyek' => (string) ($row->nama_proyek ?? ''),
                'nomor_surat' => (string) ($row->nomor_surat ?? ''),
                'tanggal_surat' => $row->tanggal_surat ?? null,
                'nama_subkon' => (string) ($row->nama_subkon ?? ''),
                'id_kavlings' => $idKavlings,
                'selected_kavlings' => $selectedKavlings,
                'total_nominal' => (float) ($row->total_nominal ?? 0),
                'total_sudah_cair' => (float) ($row->total_sudah_cair ?? 0),
                'total_hutang' => (float) ($row->total_hutang ?? 0),
                'tanggal_hutang_list' => $this->decodeCsv($row->tanggal_hutang_list ?? null),
                'tanggal_jatuh_tempo_list' => $this->decodeCsv($row->tanggal_jatuh_tempo_list ?? null),
                'max_detail_status' => isset($row->max_detail_status) && $row->max_detail_status !== null ? (int) $row->max_detail_status : null,
                'total_termin_aktif' => (int) ($row->total_termin_aktif ?? 0),
                'total_termin_lunas' => (int) ($row->total_termin_lunas ?? 0),
                'status' => isset($row->status) ? (int) $row->status : 0,
                'created_at' => $row->created_at ?? null,
            ];
        }

        return [
            'items' => $items,
            'meta' => [
                'draw' => (int) ($var['draw'] ?? 1),
                'recordsTotal' => $result['recordsTotal'],
                'recordsFiltered' => $result['recordsFiltered'],
                'total' => $result['recordsFiltered'],
            ],
        ];
    }

    private function normalizeDataTablesParams(array $var): array
    {
        $search = $var['search'] ?? '';
        if (! is_array($search)) {
            $search = ['value' => (string) $search];
        } elseif (! array_key_exists('value', $search)) {
            $search['value'] = '';
        }

        return array_merge($var, [
            'draw' => (int) ($var['draw'] ?? 1),
            'start' => max(0, (int) ($var['start'] ?? 0)),
            'length' => isset($var['length']) ? (int) $var['length'] : 25,
            'search' => $search,
            'order' => is_array($var['order'] ?? null) ? $var['order'] : [],
            'columns' => is_array($var['columns'] ?? null) ? $var['columns'] : [],
        ]);
    }

    public function getDetailList(int $id_cashout_subkon): array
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

    public function getCashoutSubkon(array $id_kavlings, ?int $id_cashout_subkon = null)
    {
        if (!empty($id_cashout_subkon)) {
            return $this->cashoutSubkonResponse($id_cashout_subkon);
        }

        $id_kavlings = array_values(array_filter($id_kavlings));
        if (empty($id_kavlings)) {
            return $this->errorResponse('Data tidak ditemukan');
        }

        $id_cashout_subkon = $this->repo->getListCashoutKavling($id_kavlings);
        if (count($id_cashout_subkon) > 1) {
            return [
                'status' => 'error',
                'message' => 'Tidak bisa memanggil SPK Subkon lebih dari 1 SPK'
            ];
        }
        if (count($id_cashout_subkon) == 0) {
            return [
                'status' => 'success',
                'kavling_subkon' => [],
                'cashout_subkon_detail' => [],
                'detail_kavling' => [],
                'cashout_subkon' => [],
                'subkon' => [],
            ];
        }
        return $this->cashoutSubkonResponse((int) $id_cashout_subkon[0]->id_cashout_subkon);
    }

    private function cashoutSubkonResponse(int $id_cashout_subkon): array
    {
        $cashout_subkon = $this->repo->getCashoutSubkonByID($id_cashout_subkon);
        if (empty($cashout_subkon)) {
            return $this->errorResponse('Data cashout subkon tidak ditemukan');
        }

        $kavling_subkon = $this->repo->getKavlingSubkonByID($id_cashout_subkon);
        $detail_kavling = $this->kavlingRepo->getKavlingByIds($kavling_subkon);
        $cashout_subkon_detail = $this->repo->getListItemDetailByIDCashoutsubkon($id_cashout_subkon);
        if (!empty($cashout_subkon['file_surat'])) {
            $idCashoutSubkon = (int) $cashout_subkon['id_cashout_subkon'];
            $cashout_subkon['file_surat_access_url'] = $this->fileAccessService->accessUrl('cashout_subkon', $idCashoutSubkon);
            $cashout_subkon['file_surat_download_url'] = $this->fileAccessService->accessUrl('cashout_subkon', $idCashoutSubkon, true);
        }
        $subkon = !empty($cashout_subkon['id_subkon']) ? $this->repo->getSubkonByID((int) $cashout_subkon['id_subkon']) : [];

        return [
            'status' => 'success',
            'kavling_subkon' => $kavling_subkon,
            'cashout_subkon_detail' => $cashout_subkon_detail,
            'detail_kavling' => $detail_kavling,
            'cashout_subkon' => $cashout_subkon,
            'subkon' => $subkon,
        ];
    }
    public function saveCashoutSubkon($post, bool $requireFile = true)
    {
        if ($post instanceof IncomingRequest) {
            $data = $post->getPost();
            $file = $post->getFile('file_surat');
        } elseif (is_array($post)) {
            $data = $post;
            $file = null;
        } else {
            $data = method_exists($post, 'getPost') ? (array) $post->getPost() : [];
            $file = method_exists($post, 'getFile') ? $post->getFile('file_surat') : null;
        }

        $validation = $this->validateCashoutSubkonData($data, $file, $requireFile);
        if ($validation['status'] === 'error') {
            return $validation;
        }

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

        if ($isNew) {
            $data_cashout_subkon['created_at'] = date('Y-m-d H:i:s');
            $data_cashout_subkon['add_by'] = $this->currentUserId();
        }

        $beritaAcaraList = array_values((array) ($data['berita_acara'] ?? []));
        $persentaseList = array_values((array) ($data['persentase'] ?? []));
        $detailIdList = isset($data['id_cashout_subkon_detail']) && is_array($data['id_cashout_subkon_detail'])
            ? array_values($data['id_cashout_subkon_detail'])
            : array_fill(0, count($beritaAcaraList), '');
        $submittedNominalList = isset($data['nominal']) && is_array($data['nominal'])
            ? array_values($data['nominal'])
            : [];

        $kavlingIds = array_values(array_unique(array_filter(
            array_map('intval', (array) ($data['id_kavling'] ?? [])),
            static fn (int $id): bool => $id > 0
        )));

        try {
            $this->db->transStart();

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
                $this->db->transRollback();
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
                CashoutSubkonDetailModel::STATUS_TERBIT_SPK
            );
            $this->repo->syncAutomaticDetailAllocations($id_cashout_subkon, $kavlingIds);

            $this->db->transComplete();
            if ($this->db->transStatus() === false) {
                return $this->errorResponse('Gagal menyimpan data');
            }

            $this->notifyCashoutSubkon(
                $id_cashout_subkon,
                [3],
                $isNew ? 'Cashout Subkon baru perlu dicatat kontrabon / jatuh tempo' : 'Cashout Subkon diperbarui dan perlu diperiksa Keuangan'
            );

            return [
                'status' => 'success',
                'message' => 'Data berhasil disimpan',
                'id_cashout_subkon' => $id_cashout_subkon,
                'id_kavling' => $kavlingIds,
            ];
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

    public function pembayaran($id_detail, $cek_no, $cek_tgl)
    {
        $validation = $this->validateRequired([
            'ID Detail tidak ditemukan' => $id_detail,
            'No Cek harus diisi' => $cek_no,
            'Tanggal Cek harus diisi' => $cek_tgl,
        ]);
        if ($validation['status'] === 'error') {
            return $validation;
        }

        try {
            $this->db->transStart();

            $detail = $this->repo->getDetailByID((int) $id_detail);
            if (!$detail) {
                $this->db->transRollback();
                return $this->errorResponse('Detail cashout subkon tidak ditemukan');
            }
            if ((int) $detail['status'] < 3) {
                $this->db->transRollback();
                return $this->errorResponse('Pembayaran hanya bisa dilakukan setelah pengajuan pencairan');
            }

            $this->repo->updateDetail((int) $id_detail, [
                'cek_no' => $cek_no,
                'cek_tgl' => $cek_tgl,
                'cek_add_by' => user_id(),
                'cek_created_at' => date('Y-m-d H:i:s'),
                'is_paid' => 1,
                'paid_by' => user_id(),
                'paid_at' => date('Y-m-d H:i:s'),
                'status' => 4,
            ]);
            $this->repo->saveHistory(
                (int) $detail['id_cashout_subkon'],
                "Pembayaran: No Cek " . $cek_no . " Pada Tanggal " . date('d F Y', strtotime($cek_tgl)) . " untuk: " . ($detail['berita_acara'] ?? "-"),
                4
            );

            if ($this->allTerminPaid((int) $detail['id_cashout_subkon'])) {
                $this->repo->updateCashoutSubkonStatus((int) $detail['id_cashout_subkon'], 1);
            }
            if (empty($this->repo->getAllocationsByDetailID((int) $id_detail))) {
                $this->repo->syncAutomaticDetailAllocations(
                    (int) $detail['id_cashout_subkon'],
                    $this->repo->getKavlingBySubkonId((int) $detail['id_cashout_subkon'])
                );
            }
            $this->ledgerService->recordExpenseFromCashoutSubkonDetail((int) $id_detail, user_id());

            $this->db->transComplete();

            if ($this->db->transStatus() === false) {
                return [
                    'status' => 'error',
                    'message' => 'Gagal menyimpan data',
                ];
            }

            $this->notifyCashoutSubkon(
                (int) $detail['id_cashout_subkon'],
                [7],
                'Pembayaran Cek No ' . $cek_no . ' Cashout Subkon telah disimpan untuk: ' . ($detail['berita_acara'] ?? '-')
            );

            return [
                'status' => 'success',
                'message' => 'Pembayaran berhasil disimpan',
            ];
        } catch (\Throwable $th) {
            $this->db->transRollback();
            return [
                'status' => 'error',
                'message' => 'Terjadi kesalahan saat menyimpan data',
                'error' => $th->getMessage(),
            ];
        }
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

    private function notifyCashoutSubkon(int $id_cashout_subkon, array $targets, string $message): void
    {
        try {
            $id_kavlings = $this->repo->getKavlingBySubkonId($id_cashout_subkon);
            if (empty($id_kavlings)) {
                return;
            }

            $actorId = $this->currentUserId() ?? 0;
            foreach ($id_kavlings as $id_kavling) {
                $this->notifikasiService->tambah_notif(
                    $targets,
                    $message,
                    $actorId,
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

    private function validateCashoutSubkonData(array $data, $file, bool $requireFile = true): array
    {
        if (empty($data['nama_subkon']) || empty($data['hp1_subkon']) || empty($data['alamat_subkon'])) {
            return $this->errorResponse('Subkon Harus diisi');
        }

        if (empty($data['id_kavling']) || ! is_array($data['id_kavling'])) {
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
        if ($isNew && $requireFile && (!$file || !$file->isValid())) {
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
