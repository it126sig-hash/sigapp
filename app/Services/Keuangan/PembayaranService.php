<?php

namespace App\Services\Keuangan;

use App\Enums\NotificationEvent;
use App\Exceptions\DataNotFoundException;
use App\Models\MkdtModel;
use App\Repositories\Keuangan\BookingPaymentRepository;
use App\Repositories\Keuangan\KeuanganRepository;
use App\Repositories\Keuangan\LogPembayaranRepository;
use App\Repositories\Keuangan\PaymentSummaryRepository;
use App\Repositories\Transaksi\KavlingRepository;
use App\Services\Mkdt\MkdtFinancialBreakdownService;
use App\Services\Mkdt\MkdtSettlementService;
use App\Services\Notifikasi\NotifikasiService;
use App\Services\Proyek\ActiveProyekService;
use CodeIgniter\Database\BaseConnection;

class PembayaranService
{
    protected $notif;
    protected $lpModel;
    protected $db;
    protected $keuRepo;
    protected $kavRepo;
    protected $mkdtModel;
    protected $summaryRepo;
    protected $ledgerService;
    protected BookingPaymentService $bookingService;
    protected MkdtSettlementService $settlementService;
    protected MkdtFinancialBreakdownService $financialBreakdownService;
    protected ActiveProyekService $activeProyekService;
    protected TagihanAllocationService $tagihanAllocationService;
    protected bool $usingDefaultNotif = true;

    public function __construct(
        ?ActiveProyekService $activeProyekService = null,
        ?BaseConnection $db = null,
        ?NotifikasiService $notif = null
    ) {
        $this->db = $db ?? \Config\Database::connect();
        $this->usingDefaultNotif = ($notif === null);
        $this->notif = $notif ?? new NotifikasiService();
        $this->keuRepo = new KeuanganRepository($this->db);
        $this->kavRepo = new KavlingRepository($this->db);
        $this->mkdtModel = new MkdtModel($this->db);
        $this->lpModel = new LogPembayaranRepository($this->db);
        $this->summaryRepo = new PaymentSummaryRepository($this->db);
        $this->ledgerService = new FinanceLedgerService($this->db);
        $this->bookingService = new BookingPaymentService($this->db);
        $this->settlementService = new MkdtSettlementService($this->db);
        $this->financialBreakdownService = new MkdtFinancialBreakdownService($this->db);
        $this->activeProyekService = $activeProyekService ?? new ActiveProyekService();
        $this->tagihanAllocationService = new TagihanAllocationService($this->db);
    }

    protected function getTagihanAllocationService(): TagihanAllocationService
    {
        if (! isset($this->tagihanAllocationService)) {
            $this->tagihanAllocationService = new TagihanAllocationService($this->db);
        }

        return $this->tagihanAllocationService;
    }

    protected function currentUserId(): ?int
    {
        if (! function_exists('user_id')) {
            return null;
        }

        $uid = user_id();
        return $uid !== null ? (int) $uid : null;
    }

    public function findProjectIdByMkdt(int $idMkdt): ?int
    {
        if ($idMkdt <= 0) {
            return null;
        }

        return $this->bookingService->findProjectIdByMkdt($idMkdt);
    }

    public function findProjectIdByPembayaran(int $idPembayaran): ?int
    {
        if ($idPembayaran <= 0) {
            return null;
        }

        $payment = (new BookingPaymentRepository($this->db))->payment($idPembayaran);
        $idMkdt = (int) ($payment['id_mkdt'] ?? 0);
        if ($idMkdt <= 0) {
            return null;
        }

        return $this->findProjectIdByMkdt($idMkdt);
    }

    protected function checkMutationAuthorization(?int $idMkdt = null, ?int $idPembayaran = null): ?string
    {
        if (! function_exists('logged_in') || ! logged_in()) {
            return null;
        }

        if (! function_exists('in_groups') && function_exists('helper')) {
            helper('auth');
        }

        if (! function_exists('in_groups') || ! in_groups(['1', '3'])) {
            return 'Anda tidak memiliki izin untuk aksi pembayaran ini.';
        }

        $userId = function_exists('user_id') ? (int) (user_id() ?? 0) : 0;
        if ($userId <= 0) {
            return 'Anda tidak memiliki izin untuk aksi pembayaran ini.';
        }

        $projectId = null;
        if ($idMkdt !== null && $idMkdt > 0) {
            $projectId = $this->findProjectIdByMkdt($idMkdt);
        } elseif ($idPembayaran !== null && $idPembayaran > 0) {
            $projectId = $this->findProjectIdByPembayaran($idPembayaran);
        }

        if ($projectId !== null && ! $this->activeProyekService->userCanAccess($projectId, $userId)) {
            return 'Anda tidak memiliki akses ke proyek transaksi ini.';
        }

        return null;
    }

    public function simpan($data): array
    {
        $get = static function (string $key, mixed $default = null) use ($data): mixed {
            if (is_array($data)) {
                return $data[$key] ?? $default;
            }
            return $data->getVar($key) ?? $default;
        };
        $getPost = static function (string $key, mixed $default = null) use ($data): mixed {
            if (is_array($data)) {
                return $data[$key] ?? $default;
            }
            return $data->getPost($key) ?? $default;
        };

        $idMkdtInput = (int) $get('id_mkdt', 0);
        if ($authError = $this->checkMutationAuthorization($idMkdtInput > 0 ? $idMkdtInput : null)) {
            return [
                'token' => csrf_hash(),
                'status' => false,
                'http_status' => 403,
                'message' => $authError,
            ];
        }

        $allKategori = $this->keuRepo->getLIKeu();
        $kategoriMap = [];
        $total = 0.0;
        $pembayaran = [];

        foreach ($allKategori as $value) {
            $kategoriMap[$value->id_keuangan_item_list] = $value->kategori;
            $nominal = $getPost('nominal-' . $value->id_keuangan_item_list);
            if ($nominal !== null && $nominal !== '') {
                $cleanNominal = (float) $this->num($nominal);
                if ($cleanNominal != 0.0) {
                    $total += $cleanNominal;
                    $pembayaran[] = [
                        'id' => $value->id_keuangan_item_list,
                        'nominal' => $cleanNominal,
                    ];
                }
            }
        }

        $nominalBayar = (float) $this->num($getPost('bt-bayar_tagihan_um'));
        if ($nominalBayar <= 0) {
            return [
                'token' => csrf_hash(),
                'status' => false,
                'http_status' => 422,
                'message' => 'Nominal pembayaran tidak boleh 0!',
            ];
        }
        if (abs($total - $nominalBayar) > 0.001) {
            return [
                'token' => csrf_hash(),
                'status' => false,
                'http_status' => 422,
                'message' => 'Alokasi dana harus sama dengan nominal pembayaran!',
            ];
        }

        $rawMode = strtolower(trim((string) $get('allocation_mode', 'auto')));
        $allocationMode = $rawMode === 'manual' ? 'manual' : 'auto';

        $rawTagihanAllocations = $get('tagihan_allocations');
        $manualAllocations = [];
        $hasManualAllocationsInput = false;
        if (is_string($rawTagihanAllocations)) {
            $trimmedAlloc = trim($rawTagihanAllocations);
            if ($trimmedAlloc !== '') {
                $decodedAlloc = json_decode($trimmedAlloc, true);
                if (json_last_error() !== JSON_ERROR_NONE || ! is_array($decodedAlloc)) {
                    return [
                        'token' => csrf_hash(),
                        'status' => false,
                        'http_status' => 422,
                        'message' => 'Format rincian alokasi tagihan tidak valid.',
                    ];
                }
                $manualAllocations = $decodedAlloc;
                $hasManualAllocationsInput = $manualAllocations !== [];
            }
        } elseif (is_array($rawTagihanAllocations)) {
            $manualAllocations = $rawTagihanAllocations;
            $hasManualAllocationsInput = $manualAllocations !== [];
        }

        // Form untuk table log_pembayaran & preferred IDs dari bt-for
        $id_keus = $get('bt-for');
        $id_keu = '';
        $preferredIds = [];
        if (is_array($id_keus)) {
            foreach ($id_keus as $id) {
                $id_keu .= $id . ';';
                $intId = (int) trim((string) $id);
                if ($intId > 0) {
                    $preferredIds[] = $intId;
                }
            }
        } elseif (! empty($id_keus)) {
            $id_keu = (string) $id_keus;
            foreach (preg_split('/[;,]+/', $id_keu, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $part) {
                $intId = (int) trim((string) $part);
                if ($intId > 0) {
                    $preferredIds[] = $intId;
                }
            }
        }
        $preferredIds = array_values(array_unique($preferredIds));

        $actorId = $this->currentUserId();

        $form['id_keuangan'] = $id_keu;
        $form['id_mkdt'] = $get('id_mkdt');
        $form['nominal'] = $nominalBayar;
        $form['payment_type'] = (string) ($get('text_um') ?? '');
        $form['keterangan'] = $get('bt-berita_acara_um');
        $form['tanggal_bayar'] = $get('bt-tanggal_bayar_um');
        $form['created_at'] = date('Y-m-d H:i:s');
        $form['updated_at'] = date('Y-m-d H:i:s');
        $form['add_by'] = $actorId;
        $form['edit_by'] = $actorId;

        $db = $this->db;
        try {
            $db->transException(true)->transBegin();

            $idMkdt = (int) $form['id_mkdt'];
            $this->bookingService->assertManualAllocationAllowed($idMkdt, $pembayaran);
            $discrepancies = $this->financialBreakdownService->validatePaymentAllocation(
                $idMkdt,
                $pembayaran,
                (float) $form['nominal']
            );

            $allocations = [];
            $hasAllocationTable = $db->tableExists('log_pembayaran_tagihan');

            if ($hasManualAllocationsInput || $allocationMode === 'manual') {
                $allocations = $this->getTagihanAllocationService()->resolveAllocations(
                    $idMkdt,
                    $nominalBayar,
                    $manualAllocations,
                    $preferredIds,
                    'manual'
                );
            } elseif ($hasAllocationTable) {
                $activeBills = array_values(array_filter(
                    $this->getTagihanAllocationService()->getTagihanWithBalances($idMkdt),
                    static fn (array $row): bool => (int) ($row['is_void'] ?? 0) === 0
                ));
                if ($activeBills !== []) {
                    $allocations = $this->getTagihanAllocationService()->resolveAllocations(
                        $idMkdt,
                        $nominalBayar,
                        [],
                        $preferredIds,
                        'auto'
                    );
                }
            }

            if ($allocations !== []) {
                $form['id_keuangan'] = implode(';', array_map(
                    static fn (array $item): string => (string) $item['id_keuangan'],
                    $allocations
                )) . ';';
                $form['payment_type'] = implode(';', array_map(
                    static fn (array $item): string => (string) $item['berita_acara'],
                    $allocations
                )) . ';';
            }

            if ($this->lpModel->hasRecentDuplicate($idMkdt, (string) $form['id_keuangan'], $form['nominal'], (string) $form['tanggal_bayar'], (string) $form['payment_type'])) {
                throw new \DomainException('Pembayaran dengan nominal dan tanggal yang sama baru saja disimpan. Silakan cek Riwayat Pembayaran sebelum mengulang.');
            }

            $id_pembayaran = $this->lpModel->insert($form);
            if (! $id_pembayaran) {
                throw new \RuntimeException('Gagal menambahkan pembayaran');
            }

            foreach ($pembayaran as $v) {
                $form_pembayaran = [
                    'id_pembayaran' => $id_pembayaran,
                    'id_keuangan_item_list' => $v['id'],
                    'nominal' => $v['nominal'],
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s'),
                    'add_by' => $actorId,
                    'edit_by' => $actorId,
                    'booking_is_installment' => ($kategoriMap[$v['id']] === 'BO' ? 1 : 0),
                ];
                $r = $this->lpModel->insertDetail($form_pembayaran);
                if (! $r) {
                    throw new \RuntimeException('Gagal menambahkan detail pembayaran');
                }
            }

            if ($allocations !== [] && $hasAllocationTable) {
                $this->getTagihanAllocationService()->persistAllocations(
                    (int) $id_pembayaran,
                    $idMkdt,
                    $allocations,
                    $actorId
                );
            }

            $this->ledgerService->recordIncomeFromLogPembayaran((int) $id_pembayaran, $actorId);
            (new BookingPaymentRepository($db))->recalculate($idMkdt);
            $this->settlementService->synchronize($idMkdt);

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Transaksi gagal');
            }
            $db->transCommit();

            $this->dispatchPembayaranNotification(
                $idMkdt,
                $nominalBayar,
                $pembayaran,
                $allocations,
                $allKategori,
                $discrepancies,
                (string) ($form['payment_type'] ?? ''),
                $actorId
            );

            return [
                'token' => csrf_hash(),
                'status' => true,
                'message' => 'Pembayaran berhasil',
                'id_pembayaran' => (int) $id_pembayaran,
                'data' => $pembayaran,
                'tagihan_allocations' => $allocations,
            ];
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', '[PembayaranService::simpan] {message}', ['message' => $e->getMessage()]);
            return [
                'token' => csrf_hash(),
                'status' => false,
                'http_status' => 422,
                'message' => $e instanceof \DomainException ? $e->getMessage() : 'Gagal menambahkan pembayaran',
            ];
        }
    }

    public function recalculateSummary($id_mkdt): void
    {
        if ($authError = $this->checkMutationAuthorization((int) $id_mkdt)) {
            throw new \RuntimeException($authError, 403);
        }

        (new BookingPaymentRepository($this->db))->recalculate((int) $id_mkdt);
        $this->getTagihanAllocationService()->syncSudahDibayar((int) $id_mkdt);
    }

    public function recalculateAllSummaries(): int
    {
        if ($authError = $this->checkMutationAuthorization()) {
            throw new \RuntimeException($authError, 403);
        }

        $isLoggedIn = function_exists('logged_in') && logged_in();
        $userId = $isLoggedIn && function_exists('user_id') ? (int) (user_id() ?? 0) : 0;

        $mkdtIds = $this->lpModel->getDistinctActiveMkdtIds();
        $processed = 0;
        foreach ($mkdtIds as $idMkdt) {
            if ($isLoggedIn && $userId > 0) {
                $projectId = $this->findProjectIdByMkdt($idMkdt);
                if ($projectId !== null && ! $this->activeProyekService->userCanAccess($projectId, $userId)) {
                    continue;
                }
            }
            $this->recalculateSummary($idMkdt);
            $processed++;
        }

        return $processed;
    }

    public function removeLP($request): array
    {
        $response = [
            'token' => csrf_hash(),
            'success' => false,
            'messages' => 'Gagal menghapus data',
        ];

        $idPembayaran = is_array($request)
            ? ($request['id_pembayaran'] ?? null)
            : $request->getVar('id_pembayaran');

        if ($authError = $this->checkMutationAuthorization(null, $idPembayaran ? (int) $idPembayaran : null)) {
            $response['http_status'] = 403;
            $response['messages'] = $authError;
            return $response;
        }

        if (! $idPembayaran) {
            $response['messages'] = 'ID pembayaran tidak valid';
            return $response;
        }

        $db = $this->db;

        try {
            $db->transException(true)->transBegin();
            $this->bookingService->assertMayDelete((int) $idPembayaran);
            // Soft delete log pembayaran
            $idMkdt = $this->lpModel->softDeleteAndReturnIdMkdt($idPembayaran);
            $this->ledgerService->voidByLogPembayaran((int) $idPembayaran, $this->currentUserId());
            $this->getTagihanAllocationService()->removeAllocationsByPembayaran((int) $idPembayaran, (int) $idMkdt);
            // Recalculate summary
            $this->recalculateSummary($idMkdt);
            $this->settlementService->synchronize((int) $idMkdt);

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Transaksi gagal');
            }

            $db->transCommit();

            $response['success'] = true;
            $response['messages'] = 'Berhasil menghapus data';
            return $response;
        } catch (DataNotFoundException $e) {
            $db->transRollback();
            $response['http_status'] = 404;
            $response['messages'] = $e->getMessage();
            return $response;
        } catch (\Throwable $e) {
            $db->transRollback();
            $response['http_status'] = 422;
            $response['messages'] = $e->getMessage();
            log_message('error', $e->getMessage());
            return $response;
        }
    }

    public function getNotificationContextByMkdt(int $idMkdt): ?array
    {
        if ($idMkdt <= 0 || ! $this->db->tableExists('mkdt')) {
            return null;
        }

        $hasIdKonsumen = $this->db->fieldExists('id_konsumen', 'mkdt');
        $hasIdKavling  = $this->db->fieldExists('id_kavling', 'mkdt');
        $hasNoNup      = $this->db->fieldExists('no_nup', 'mkdt');
        $hasStatusMkdt = $this->db->fieldExists('status_mkdt', 'mkdt');
        $hasIsLunas    = $this->db->fieldExists('is_lunas', 'mkdt');
        $hasIdProyek   = $this->db->fieldExists('id_proyek', 'mkdt');

        $select = ['m.id_mkdt'];
        if ($hasIdKonsumen) {
            $select[] = 'm.id_konsumen';
        }
        if ($hasIdKavling) {
            $select[] = 'm.id_kavling';
        }
        if ($hasNoNup) {
            $select[] = 'm.no_nup';
        }
        if ($hasStatusMkdt) {
            $select[] = 'm.status_mkdt';
        }
        if ($hasIsLunas) {
            $select[] = 'm.is_lunas';
        }
        if ($hasIdProyek) {
            $select[] = 'm.id_proyek';
        }

        $builder = $this->db->table('mkdt m');

        if ($hasIdKonsumen && $this->db->tableExists('konsumen')) {
            $select[] = 'c.nama_konsumen';
            $builder->join('konsumen c', 'c.id_konsumen = m.id_konsumen', 'left');
        }

        $hasKavlingTable = $this->db->tableExists('kavling');
        $hasJalanTable   = $this->db->tableExists('jalan');
        $hasClusterTable = $this->db->tableExists('cluster');

        if ($hasIdKavling && $hasKavlingTable) {
            $select[] = 'k.id_kavling AS resolved_id_kavling';
            $select[] = 'k.no_kavling';
            $builder->join('kavling k', 'k.id_kavling = m.id_kavling', 'left');

            if ($hasJalanTable) {
                $select[] = 'j.nama_jalan';
                $builder->join('jalan j', 'j.id_jalan = k.id_jalan', 'left');

                if ($hasClusterTable) {
                    $select[] = 'cl.id_proyek AS cluster_id_proyek';
                    $builder->join('cluster cl', 'cl.id_cluster = j.id_cluster', 'left');
                }
            }
        }

        $row = $builder->select($select)
            ->where('m.id_mkdt', $idMkdt)
            ->get()
            ->getRowArray();

        if (! $row) {
            return null;
        }

        $idKavling       = (int) ($row['resolved_id_kavling'] ?? $row['id_kavling'] ?? 0);
        $noKavling       = $this->nullableTrimmedString($row['no_kavling'] ?? null);
        $namaJalan       = $this->nullableTrimmedString($row['nama_jalan'] ?? null);
        $clusterIdProyek = (int) ($row['cluster_id_proyek'] ?? 0);

        if ($idKavling <= 0 && $hasKavlingTable && $this->db->fieldExists('id_mkdt', 'kavling')) {
            $fbSelect  = ['k.id_kavling', 'k.no_kavling'];
            $fbBuilder = $this->db->table('kavling k')->where('k.id_mkdt', $idMkdt);

            if ($hasJalanTable) {
                $fbSelect[] = 'j.nama_jalan';
                $fbBuilder->join('jalan j', 'j.id_jalan = k.id_jalan', 'left');

                if ($hasClusterTable) {
                    $fbSelect[] = 'cl.id_proyek AS cluster_id_proyek';
                    $fbBuilder->join('cluster cl', 'cl.id_cluster = j.id_cluster', 'left');
                }
            }

            $fbRow = $fbBuilder->select($fbSelect)
                ->limit(1)
                ->get()
                ->getRowArray();

            if ($fbRow) {
                $idKavling = (int) ($fbRow['id_kavling'] ?? 0);
                $noKavling = $this->nullableTrimmedString($fbRow['no_kavling'] ?? null) ?? $noKavling;
                $namaJalan = $this->nullableTrimmedString($fbRow['nama_jalan'] ?? null) ?? $namaJalan;
                if ($clusterIdProyek <= 0) {
                    $clusterIdProyek = (int) ($fbRow['cluster_id_proyek'] ?? 0);
                }
            }
        }

        $idKonsumen   = (int) ($row['id_konsumen'] ?? 0);
        $mkdtIdProyek = (int) ($row['id_proyek'] ?? 0);
        $idProyek     = $clusterIdProyek > 0 ? $clusterIdProyek : ($mkdtIdProyek > 0 ? $mkdtIdProyek : null);

        return [
            'id_mkdt'       => (int) $row['id_mkdt'],
            'id_kavling'    => $idKavling > 0 ? $idKavling : null,
            'id_konsumen'   => $idKonsumen > 0 ? $idKonsumen : null,
            'id_proyek'     => $idProyek,
            'nama_konsumen' => $this->nullableTrimmedString($row['nama_konsumen'] ?? null),
            'nama_jalan'    => $namaJalan,
            'no_kavling'    => $noKavling,
            'no_nup'        => $this->nullableTrimmedString($row['no_nup'] ?? null),
            'status_mkdt'   => $this->nullableTrimmedString($row['status_mkdt'] ?? null),
            'is_lunas'      => (int) ($row['is_lunas'] ?? 0),
        ];
    }

    /**
     * @param array<int, array<string, mixed>> $pembayaran
     * @param array<int, array<string, mixed>> $allocations
     * @param array<int, object> $allKategori
     * @param string[] $discrepancies
     */
    protected function dispatchPembayaranNotification(
        int $idMkdt,
        float $nominalBayar,
        array $pembayaran,
        array $allocations,
        array $allKategori,
        array $discrepancies,
        string $paymentType,
        ?int $actorId
    ): void {
        if (! $this->notif) {
            return;
        }

        if ($this->usingDefaultNotif && ! \Config\Database::connect()->tableExists('notification')) {
            return;
        }

        try {
            $context      = $this->getNotificationContextByMkdt($idMkdt);
            $actorUserId  = (int) ($actorId ?? 0);
            $idKavling    = $context['id_kavling'] ?? null;
            $idKonsumen   = $context['id_konsumen'] ?? null;
            $idProyek     = $context['id_proyek'] ?? null;
            $namaKonsumen = $context['nama_konsumen'] ?? null;
            $noNup        = $context['no_nup'] ?? null;
            $unitLabel    = $this->formatUnitLabel($idMkdt, $context);
            $itemNames    = $this->resolvePaymentItemNames($pembayaran, $allKategori);

            if (! empty($discrepancies) && $context !== null) {
                try {
                    $pesanRekon = sprintf(
                        'Pembayaran %s (%s): Alokasi %s tidak sesuai list tagihan MKDT. Perlu rekonsiliasi. Detail: %s',
                        $unitLabel,
                        $namaKonsumen ?? '-',
                        implode(', ', $itemNames),
                        implode('; ', $discrepancies)
                    );

                    $rekonActionUrl = 'list-kavling?search=' . urlencode((string) ($namaKonsumen ?? $noNup ?? ''));
                    $this->notif->tambah_notif(
                        '4',
                        $pesanRekon,
                        $actorUserId,
                        $idKavling,
                        $idKonsumen,
                        NotificationEvent::REKONSILIASI_KEUANGAN,
                        $idProyek,
                        $rekonActionUrl,
                        NotificationEvent::REKONSILIASI_KEUANGAN
                    );
                } catch (\Throwable $e) {
                    log_message('error', '[PembayaranService::dispatchPembayaranNotification][rekonsiliasi] {message}', ['message' => $e->getMessage()]);
                }
            }

            $rincianTagihan = $this->formatAllocationSummary($allocations, $itemNames, $paymentType);

            $summary = null;
            try {
                $summary = (new BookingPaymentRepository($this->db))->installmentSummary($idMkdt);
            } catch (\Throwable $e) {
                log_message('error', '[PembayaranService::dispatchPembayaranNotification][summary] {message}', ['message' => $e->getMessage()]);
            }

            $sisaTagihan = (float) ($summary['sisa_tagihan'] ?? 0.0);
            $totalTagihan = (float) ($summary['total_tagihan'] ?? 0.0);
            $isLunas = (int) ($context['is_lunas'] ?? 0);

            $statusText = '';
            if ($isLunas === 1 || ($summary !== null && $totalTagihan > 0 && $sisaTagihan <= 0.01)) {
                $statusText = 'Status: Lunas';
            } elseif ($sisaTagihan > 0.01) {
                $statusText = 'Sisa tagihan: Rp ' . number_format($sisaTagihan, 0, ',', '.');
            }

            $konsumenSuffix = $namaKonsumen !== null ? ' (' . $namaKonsumen . ')' : '';
            $pesanPembayaran = sprintf(
                'Pembayaran Rp %s untuk %s%s berhasil disimpan [%s].%s',
                number_format($nominalBayar, 0, ',', '.'),
                $unitLabel,
                $konsumenSuffix,
                $rincianTagihan,
                $statusText !== '' ? ' ' . $statusText : ''
            );

            $actionUrl = ($idKavling !== null && $idKavling > 0)
                ? 'siteplan/view?id_kavling=' . $idKavling . '&tab=tagihan'
                : 'list-kavling';

            $this->notif->tambah_notif(
                '4;9',
                $pesanPembayaran,
                $actorUserId,
                $idKavling,
                $idKonsumen,
                NotificationEvent::PEMBAYARAN_TAGIHAN,
                $idProyek,
                $actionUrl,
                NotificationEvent::PEMBAYARAN_TAGIHAN
            );
        } catch (\Throwable $e) {
            log_message('error', '[PembayaranService::dispatchPembayaranNotification] {message}', ['message' => $e->getMessage()]);
        }
    }

    /**
     * @param array<int, array<string, mixed>> $pembayaran
     * @param array<int, object> $allKategori
     * @return string[]
     */
    protected function resolvePaymentItemNames(array $pembayaran, array $allKategori): array
    {
        return array_map(static function ($v) use ($allKategori): string {
            foreach ($allKategori as $kat) {
                if ($kat->id_keuangan_item_list == ($v['id'] ?? null)) {
                    return (string) $kat->item;
                }
            }
            return 'Item Tidak Diketahui';
        }, $pembayaran);
    }

    /**
     * @param array<int, array<string, mixed>> $allocations
     * @param string[] $itemNames
     */
    protected function formatAllocationSummary(array $allocations, array $itemNames, string $paymentType): string
    {
        $entries = [];
        if ($allocations !== []) {
            foreach ($allocations as $alloc) {
                $label = trim((string) ($alloc['berita_acara'] ?? ''));
                $entries[] = sprintf(
                    '%s (Rp %s)',
                    $label !== '' ? $label : 'Tagihan',
                    number_format((float) ($alloc['nominal_alokasi'] ?? 0), 0, ',', '.')
                );
            }
        } else {
            $entries = array_values(array_filter(array_map('trim', $itemNames), static fn (string $v): bool => $v !== ''));
            if ($entries === []) {
                $entries = array_values(array_filter(array_map('trim', explode(';', $paymentType)), static fn (string $v): bool => $v !== ''));
            }
        }

        if ($entries === []) {
            return 'Tagihan';
        }

        $parts = array_slice($entries, 0, 3);
        $remaining = count($entries) - 3;
        if ($remaining > 0) {
            $parts[] = 'dan ' . $remaining . ' lainnya';
        }

        return implode(', ', $parts);
    }

    protected function formatUnitLabel(int $idMkdt, ?array $context): string
    {
        $idKavling = $context['id_kavling'] ?? null;
        $namaJalan = $context['nama_jalan'] ?? null;
        $noKavling = $context['no_kavling'] ?? null;
        $noNup     = $context['no_nup'] ?? null;

        if ($idKavling !== null && $idKavling > 0) {
            if ($namaJalan !== null && $noKavling !== null) {
                return 'Kavling ' . $namaJalan . ' No. ' . $noKavling;
            }
            if ($namaJalan !== null) {
                return 'Kavling ' . $namaJalan;
            }
            if ($noKavling !== null) {
                return 'Kavling No. ' . $noKavling;
            }

            return 'Kavling #' . $idKavling;
        }

        if ($noNup !== null) {
            return 'NUP ' . $noNup;
        }

        return 'Transaksi #' . $idMkdt;
    }

    protected function nullableTrimmedString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim((string) $value);
        return $trimmed === '' ? null : $trimmed;
    }

    protected function num($d): float
    {
        if ($d === null || $d === '') {
            return 0.0;
        }
        $cleaned = str_replace([',', ' '], '', (string) $d);
        return is_numeric($cleaned) ? (float) $cleaned : 0.0;
    }
}
