<?php

namespace App\Services\Transaksi;

use App\Repositories\Transaksi\KavlingRepository;
use App\Repositories\Transaksi\HargaJualRepository;
use App\Repositories\Transaksi\TransaksiRepository;
use App\Repositories\KeuanganRepository;
use App\Repositories\LogPembayaranRepository;
use App\Repositories\SpptbRepository;
use App\Services\StorageService;
use App\Services\FileAccessService;
use App\Services\KonsumenService;
use App\Services\KeuanganService;
use App\Services\ReferralService;
use App\Services\MkdtHistoryService;
use App\Services\NotifikasiService;
use App\Services\BookingPaymentService;
use App\Services\MkdtFinancialBreakdownService;
use App\Services\NupService;
use App\Services\Sales\CalonKonsumenService;
use App\Services\Siteplan\KavlingCatatanService;
use App\Models\MkdtModel;
use App\Models\KavlingModel;

class TransaksiService
{
    protected $mkdt;
    protected $kavling;
    protected $db;
    protected $konsumenService;
    protected $keuanganService;
    protected $referralService;
    protected $notif;
    protected $kavlingRepo;
    protected $hargaJualRepo;
    protected $transaksiRepo;
    protected $keuRepo;
    protected $logRepo;
    protected $spptbRepo;
    protected $storageService;
    protected $fileAccessService;
    protected $mkdtHistoryService;
    protected BookingPaymentService $bookingPaymentService;
    protected MkdtFinancialBreakdownService $financialBreakdownService;
    protected KavlingCatatanService $kavlingCatatanService;

    public function __construct(
        ?\CodeIgniter\Database\BaseConnection $db = null,
        ?KavlingCatatanService $kavlingCatatanService = null
    ) {
        $this->db = $db ?? \Config\Database::connect();

        $this->konsumenService = $db !== null
            ? new KonsumenService(
                new \App\Models\KonsumenModel($this->db),
                new \App\Repositories\Mkdt\KonsumenRepository($this->db),
                new KavlingRepository($this->db)
            )
            : new KonsumenService();
        $this->keuanganService = $db !== null ? new KeuanganService($this->db) : new KeuanganService();
        $this->referralService = new ReferralService();
        $this->notif = new NotifikasiService();

        $this->kavlingRepo = new KavlingRepository($this->db);
        $this->hargaJualRepo = new HargaJualRepository($this->db);
        $this->transaksiRepo = new TransaksiRepository($this->db); // mkdt repo
        $this->keuRepo = new KeuanganRepository($this->db);
        $this->logRepo = new LogPembayaranRepository($this->db);
        $this->spptbRepo = new SpptbRepository($this->db);
        $this->storageService = new StorageService();
        $this->fileAccessService = new FileAccessService();
        $this->mkdtHistoryService = $db !== null
            ? new MkdtHistoryService(
                new \App\Services\AuditTrail\HistoryService(
                    new \App\Repositories\AuditTrail\HistoryRepository($this->db)
                ),
                new \App\Repositories\TransaksiRepository($this->db),
                $this->fileAccessService
            )
            : new MkdtHistoryService();
        $this->bookingPaymentService = new BookingPaymentService($this->db);
        $this->financialBreakdownService = new MkdtFinancialBreakdownService($this->db);
        $this->kavlingCatatanService = $kavlingCatatanService ?? new KavlingCatatanService(
            new \App\Repositories\Siteplan\KavlingCatatanRepository($this->db),
            new \App\Repositories\Produksi\ProduksiRepository($this->db),
            $db !== null
                ? new \App\Services\AuditTrail\HistoryService(
                    new \App\Repositories\AuditTrail\HistoryRepository($this->db)
                )
                : null,
            null,
            $this->fileAccessService,
            $this->db
        );

        $this->mkdt = new MkdtModel($this->db);
        $this->kavling = new KavlingModel($this->db);
    }

    public function getMeta(?int $idProyek = null, ?int $userId = null): array
    {
        $resolvedProyekId = $idProyek ?? (function_exists('resolve_active_proyek_id') ? resolve_active_proyek_id(null) : null);
        $resolvedUserId = $userId ?? (function_exists('user_id') ? (int) user_id() : 0);

        $isAdmin = function_exists('in_groups') ? (bool) in_groups(['1']) : false;
        $isMkdt = function_exists('in_groups') ? (bool) in_groups(['4']) : false;
        $isKeuangan = function_exists('in_groups') ? (bool) in_groups(['3']) : false;
        $canReplaceConsumer = function_exists('in_groups') ? (bool) in_groups(['1', '4']) : false;
        $canEditStatus = function_exists('in_groups') ? (bool) in_groups(['1', '4']) : false;
        $canSaveTransaksi = function_exists('in_groups') ? (bool) in_groups(['1', '3', '4']) : false;

        return [
            'id_proyek' => $resolvedProyekId ? (int) $resolvedProyekId : null,
            'user_id' => $resolvedUserId,
            'status_mkdt_options' => [
                ['value' => 'Booking', 'label' => 'Booking'],
                ['value' => 'Akad', 'label' => 'Akad'],
                ['value' => 'Batal', 'label' => 'Batal'],
                ['value' => 'NUP', 'label' => 'NUP'],
            ],
            'status_konsumen_options' => [
                ['value' => 'Normal', 'label' => 'Normal'],
                ['value' => 'Ganti Nama', 'label' => 'Ganti Nama'],
                ['value' => 'Ganti Kavling', 'label' => 'Ganti Kavling'],
                ['value' => 'NUP', 'label' => 'NUP'],
            ],
            'permissions' => [
                'is_admin' => $isAdmin,
                'is_mkdt' => $isMkdt,
                'is_keuangan' => $isKeuangan,
                'can_replace_consumer' => $canReplaceConsumer,
                'can_edit_status' => $canEditStatus,
                'can_save_transaksi' => $canSaveTransaksi,
            ],
        ];
    }

    /**
     * @return array{
     *   data: ?object,
     *   hj: ?object,
     *   diskresi: ?object,
     *   tagihan: array,
     *   log_pembayaran: array,
     *   list_spptb: array,
     *   total_sudah_bayar: float,
     *   token: string
     * }
     */
    public function getBundle(?int $idMkdt, ?int $idHargajual, ?int $idKavling): array
    {
        $resp = [
            'data' => null,
            'hj' => null,
            'diskresi' => null,
            'tagihan' => [],
            'log_pembayaran' => [],
            'list_spptb' => [],
            'total_sudah_bayar' => 0.0,
            'token' => csrf_hash(), // optional
        ];

        if (!empty($idKavling)) {
            $resp['diskresi'] = $this->kavlingRepo->getDiskresiByKavlingId($idKavling);
        }

        if (!empty($idHargajual)) {
            $resp['hj'] = $this->hargaJualRepo->getHargaJualById($idHargajual);
        }

        if (!empty($idMkdt)) {
            $data = $this->transaksiRepo->getKonsumenTransaksi($idMkdt);

            if ($data) {
                if (!empty($data->id_konsumen)) {
                    if (!empty($data->ktp_lok)) {
                        $data->ktp_access_url = $this->fileAccessService->accessUrl('konsumen_ktp', $data->id_konsumen);
                    }
                    if (!empty($data->npwp_lok)) {
                        $data->npwp_access_url = $this->fileAccessService->accessUrl('konsumen_npwp', $data->id_konsumen);
                    }
                    if (!empty($data->data_diri_lok)) {
                        $data->data_diri_access_url = $this->fileAccessService->accessUrl('konsumen_data', $data->id_konsumen);
                    }
                }

                if (!empty($data->id_mkdt)) {
                    $mkdtFiles = [
                        'perintah_bangun_file' => 'mkdt_perintah',
                        'file_spptb'           => 'mkdt_file_spptb',
                        'sp3k_file'            => 'mkdt_sp3k',
                        'bast_file'            => 'mkdt_bast',
                        'surat_batal'          => 'mkdt_surat_batal',
                        'file_nup'             => 'mkdt_file_nup',
                        'file_surat_pindah'    => 'mkdt_surat_pindah',
                    ];

                    foreach ($mkdtFiles as $field => $source) {
                        if (!empty($data->$field)) {
                            $data->$field = $this->fileAccessService->accessUrl($source, $data->id_mkdt);
                        }
                    }
                }

                $resp['data'] = $data;
                $resp['tagihan'] = $this->keuRepo->getTagihanOnlyByID($idMkdt);
                $resp['log_pembayaran'] = $this->logRepo->getRiwayatBayarById($idMkdt);
                $resp['list_spptb'] = $this->fileAccessService->addAccessUrlsToRows($this->spptbRepo->getLatestByMkdtId($idMkdt, 3), 'file_spptb');
                $resp['total_sudah_bayar'] = $this->logRepo->getTotalBayarByIdMkdt($idMkdt);
                $resp['booking'] = $this->bookingPaymentService->getBooking((int) $idMkdt);
                $resp['angsuran'] = $this->bookingPaymentService->getInstallment((int) $idMkdt);
            }
        }

        $resp['kavling_history'] = (!empty($idMkdt) || !empty($idKavling))
            ? (new NupService($this->db))->getFormattedKavlingHistory((int) ($idMkdt ?? 0), (int) ($idKavling ?? 0))
            : [];

        return $resp;
    }

    public function getStatusById($id_hargajual, $id_kavling, $id_mkdt)
    {
        //ambil status perintah bangun
        $resp['perintah_bangun'] = $id_kavling ? $this->kavlingRepo->getPerintahBangun($id_kavling) : null;
        if ($resp['perintah_bangun'] && !empty($resp['perintah_bangun']->perintah_bangun_file) && !empty($id_kavling)) {
            $resp['perintah_bangun']->perintah_bangun_access_url = $this->fileAccessService->accessUrl('kavling_perintah_bangun', (int) $id_kavling);
        }

        //ambil data transaksi
        $resp['data'] = $id_mkdt ? $this->transaksiRepo->getKonsumenTransaksi((int) $id_mkdt) : null;

        if ($resp['data']) {
            if (!empty($resp['data']->sp3k_file) && !empty($resp['data']->id_mkdt)) {
                $resp['data']->sp3k_access_url = $this->fileAccessService->accessUrl('mkdt_sp3k', (int) $resp['data']->id_mkdt);
            }
            if (!empty($resp['data']->bast_file) && !empty($resp['data']->id_mkdt)) {
                $resp['data']->bast_access_url = $this->fileAccessService->accessUrl('mkdt_bast', (int) $resp['data']->id_mkdt);
            }
            $resp['tagihan'] = $this->keuRepo->getTagihanTurunKPRById($id_mkdt);
        }

        $proyekId = null;
        if ($resp['data'] && !empty($resp['data']->id_proyek)) {
            $proyekId = (int) $resp['data']->id_proyek;
        } elseif (!empty($id_kavling)) {
            $proyekId = $this->kavlingRepo->getIdProyekByKavling((int) $id_kavling);
        } elseif (!empty($id_mkdt)) {
            $proyekId = $this->kavlingRepo->getIdProyekByIdMkdt((int) $id_mkdt);
        }

        $namaProyek = null;
        if ($proyekId) {
            $proyekRow = $this->db->table('proyek')
                ->select('nama_proyek')
                ->where('id_proyek', $proyekId)
                ->get()
                ->getRow();
            $namaProyek = $proyekRow ? $proyekRow->nama_proyek : null;
        }

        if ($resp['data'] && is_object($resp['data'])) {
            if (!isset($resp['data']->nama_proyek)) {
                $resp['data']->nama_proyek = $namaProyek;
            }
            if (!isset($resp['data']->hp_konsumen)) {
                $resp['data']->hp_konsumen = null;
            }
        }
        $resp['nama_proyek'] = $namaProyek;

        $resp['token'] = csrf_hash();

        return $resp;
    }

    /**
     * @param array $kons      Data konsumen dari request
     * @param array $mk        Data mkdt (keuangan/harga) dari request
     * @param array $um        Data tagihan dari request
     * @param array $files     File uploads (UploadedFile objects) dari request
     * @param array $opt       Opsional: is_ganti_nama, id_mkdt_old, id_konsumen_old, is_data_baru
     */
    public function saveTransaksi(array $kons, array $mk, array $um, array $files = [], array $opt = [])
    {
        $idKavling      = $kons['id_kavling'] ?? '';
        $isGantiNama    = $opt['is_ganti_nama'] ?? '';
        $idMkdtOld      = $opt['id_mkdt_old'] ?? null;
        $idKonsumenOld  = $opt['id_konsumen_old'] ?? null;
        $idKonsumen     = $opt['id_konsumen'] ?? null;
        $isDataBaru     = !empty($opt['is_data_baru']);
        $allowDuplicateNik = !empty($opt['allow_duplicate_nik']);

        if ($isDataBaru) {
            $kons['id_mkdt'] = null;
        }

        // --- 1) Validasi minimal
        if (!$idKavling) {
            return [
                'token' => csrf_hash(),
                'success' => false,
                'messages' => 'Tidak ada kavling terpilih',
            ];
        }

        if (empty($kons['nama_konsumen'])) {
            return [
                'token' => csrf_hash(),
                'success' => false,
                'messages' => 'Nama konsumen wajib diisi',
            ];
        }

        if (!$allowDuplicateNik && !empty($kons['nik'])) {
            $nikUsage = $this->transaksiRepo->findNikUsage(
                (string) $kons['nik'],
                !empty($kons['id_mkdt']) ? (int) $kons['id_mkdt'] : null,
                !empty($idKonsumen) ? (int) $idKonsumen : null
            );

            if (!empty($nikUsage)) {
                return [
                    'token' => csrf_hash(),
                    'success' => false,
                    'require_nik_confirmation' => true,
                    'messages' => 'NIK tersebut sudah digunakan di kavling/blok/proyek lain.',
                    'nik_usage' => $nikUsage,
                ];
            }
        }

        $oldMkdt = !empty($kons['id_mkdt'])
            ? $this->transaksiRepo->getKonsumenTransaksi((int) $kons['id_mkdt'])
            : null;
        $isNewMkdt = empty($kons['id_mkdt']) || $isDataBaru;
        $activatedMgmBonusIds = [];

        if ($isNewMkdt || $this->financialBreakdownService->hasFinancialChanges($oldMkdt, $mk)) {
            try {
                $this->financialBreakdownService->validateContractAndSchedule($mk, $um);
            } catch (\DomainException $e) {
                return [
                    'token' => csrf_hash(),
                    'success' => false,
                    'messages' => $e->getMessage(),
                ];
            }
        }

        // Transisi ke Akad hanya boleh lewat saveStatus() (modal status), bukan form data konsumen.
        $oldStatusMkdt = $oldMkdt->status_mkdt ?? null;
        if (($mk['status_mkdt'] ?? null) === 'Akad' && $oldStatusMkdt !== 'Akad') {
            return [
                'token' => csrf_hash(),
                'success' => false,
                'messages' => 'Status Akad tidak bisa diubah dari form data konsumen. Gunakan menu Ubah Status.',
            ];
        }

        // --- 2) Transactional flow
        $db = $this->db;
        $actorId = $this->resolveUserId($opt);
        $db->transException(true);
        try {
            $db->transStart();

            $nupRepo = new \App\Repositories\Mkdt\NupRepository($db);
            $wasNup = $oldMkdt && strcasecmp(trim((string) ($oldMkdt->status_mkdt ?? '')), 'NUP') === 0;
            $oldIdKavling = (int) ($oldMkdt->id_kavling ?? ($opt['from_id_kavling'] ?? 0));
            $isPindahKavling = !$wasNup && $oldMkdt && $oldIdKavling > 0 && (int) $idKavling > 0 && $oldIdKavling !== (int) $idKavling;

            if ($isNewMkdt || $wasNup || $isPindahKavling || ((int) ($oldMkdt->id_kavling ?? 0) !== (int) $idKavling)) {
                $excludeMkdtId = !empty($kons['id_mkdt']) ? (int) $kons['id_mkdt'] : null;
                $this->assertTargetKavlingAvailable((int) $idKavling, $excludeMkdtId, $nupRepo);
            }

            if ($wasNup) {
                if (empty($mk['status_mkdt']) || strcasecmp(trim((string) $mk['status_mkdt']), 'NUP') === 0) {
                    $mk['status_mkdt'] = 'Booking';
                }
                if (empty($kons['status_konsumen']) || strcasecmp(trim((string) $kons['status_konsumen']), 'NUP') === 0) {
                    $kons['status_konsumen'] = 'Normal';
                }
            }

            $storedSuratPindah = null;
            $fileSuratPindah = $files['file_surat_pindah'] ?? null;
            if ($fileSuratPindah && $fileSuratPindah->isValid() && !$fileSuratPindah->hasMoved()) {
                $storedSuratPindah = $this->storageService->store($fileSuratPindah, 'uploads/mkdt/surat_pindah/' . date('Ymd'));
                $mk['file_surat_pindah'] = $storedSuratPindah;
            }

            $targetProyekId = (int) ($this->kavlingRepo->getIdProyekByKavling($idKavling) ?: ($oldMkdt->id_proyek ?? 0));
            if ($targetProyekId > 0) {
                $mk['id_proyek'] = $targetProyekId;
            }

            if ($isPindahKavling) {
                $mk['last_id_kavling'] = $oldIdKavling;
                $mk['is_ganti_kavling'] = 'Ganti Kavling';
            }

            // Upload berkas konsumen
            foreach (['file_ktp', 'file_npwp', 'file_data_diri'] as $fieldName) {
                $file = $files[$fieldName] ?? null;
                if ($file && $file->isValid() && !$file->hasMoved()) {
                    $pathMap = [
                        'file_ktp' => 'uploads/konsumen/k/',
                        'file_npwp' => 'uploads/konsumen/n/',
                        'file_data_diri' => 'uploads/konsumen/d/',
                    ];
                    $kons[$fieldName] = $this->storageService->store($file, $pathMap[$fieldName] . date('Ymd'));
                }
            }

            // 2a. Upsert Konsumen
            $idKonsumen = $this->konsumenService->upsert($idKonsumen, $kons);
            if (!$idKonsumen) {
                throw new \RuntimeException('Gagal menyimpan data konsumen.');
            }
            // Generate referral code for this consumer
            $this->referralService->generateKodeReferal($idKonsumen);

            // 2b. Create/Update MKDT
            $mk['id_konsumen'] = $idKonsumen;
            $mk['keuangan_saved_by'] = $actorId;
            $mkResult = $this->createOrUpdate($kons['id_mkdt'], $mk, [
                'is_ganti_nama'    => $isGantiNama === 'Ganti Nama',
                'is_ganti_kavling' => $isGantiNama === 'Ganti Kavling',
                'id_mkdt_old'      => $idMkdtOld,
                'id_konsumen_old'  => $idKonsumenOld,
                'nama_konsumen'    => $kons['nama_konsumen'],
                'id_kavling'       => $idKavling,
                'actor_id'         => $actorId,
            ]);

            $idMkdt = $mkResult['id_mkdt'];
            $uniqId = $mkResult['uniq_id'];

            // MKDT is the source of truth for booking. This executes in the same
            // transaction so a failed payment/ledger sync also rolls MKDT back.
            $this->bookingPaymentService->synchronize($idMkdt, $actorId);

            if ($wasNup || $isPindahKavling) {
                $nowTs = date('Y-m-d H:i:s');
                if ($isPindahKavling && $oldIdKavling > 0) {
                    $db->table('kavling')
                        ->where('id_kavling', $oldIdKavling)
                        ->where('id_mkdt', $idMkdt)
                        ->update([
                            'id_mkdt'    => null,
                            'edit_by'    => $actorId,
                            'updated_at' => $nowTs,
                        ]);
                }

                $this->kavling->update((int) $idKavling, [
                    'id_mkdt' => $idMkdt,
                    'edit_by' => $actorId,
                ]);

                if ($db->tableExists('finance_ledger')) {
                    $db->table('finance_ledger')
                        ->where('id_mkdt', $idMkdt)
                        ->update([
                            'id_kavling' => (int) $idKavling,
                            'edit_by'    => $actorId,
                            'updated_at' => $nowTs,
                        ]);
                }

                $toLabel = $nupRepo->getKavlingLabel((int) $idKavling) ?? ('Kavling #' . $idKavling);
                $fromIdHist = $isPindahKavling ? $oldIdKavling : ((int) ($oldMkdt->last_id_kavling ?? 0) ?: null);
                $fromLabelHist = $isPindahKavling
                    ? ($nupRepo->getKavlingLabel($oldIdKavling) ?? ('Kavling #' . $oldIdKavling))
                    : ($fromIdHist ? ('NUP (Eks ' . ($nupRepo->getKavlingLabel($fromIdHist) ?? ('Kavling #' . $fromIdHist)) . ')') : 'NUP (Belum Pilih Kavling)');

                $totalSudahBayarNow = (float) $this->logRepo->getTotalBayarByIdMkdt($idMkdt);
                $catatanTransfer = trim((string) ($opt['catatan_pindah_kavling'] ?? ''));
                if ($catatanTransfer === '') {
                    $catatanTransfer = $wasNup
                        ? ('Aktivasi konsumen NUP ke ' . $toLabel . (!empty($oldMkdt->catatan_nup) ? ' (' . $oldMkdt->catatan_nup . ')' : ''))
                        : ('Pindah kavling dari ' . $fromLabelHist . ' ke ' . $toLabel);
                }

                $nupRepo->insertKavlingHistory([
                    'id_mkdt'                      => $idMkdt,
                    'id_konsumen'                  => (int) $idKonsumen,
                    'id_proyek'                    => $targetProyekId > 0 ? $targetProyekId : null,
                    'action_type'                  => $wasNup ? 'AKTIFKAN_NUP' : 'PINDAH_KAVLING',
                    'from_id_kavling'              => $fromIdHist,
                    'to_id_kavling'                => (int) $idKavling,
                    'from_kavling_label'           => $fromLabelHist,
                    'to_kavling_label'             => $toLabel,
                    'status_sebelum'               => (string) ($oldMkdt->status_mkdt ?? 'Booking'),
                    'status_sesudah'               => (string) ($mk['status_mkdt'] ?? 'Booking'),
                    'nominal_booking_snapshot'     => (float) ($mk['booking_fee'] ?? 0),
                    'nominal_sudah_bayar_snapshot' => $totalSudahBayarNow,
                    'catatan'                      => $catatanTransfer,
                    'file_lampiran'                => $storedSuratPindah ?: ($oldMkdt->file_nup ?? null),
                    'created_by'                   => $actorId,
                    'created_at'                   => $nowTs,
                ]);

                if ($isPindahKavling && $oldIdKavling > 0) {
                    $this->mkdtHistoryService->log(
                        $oldIdKavling,
                        $idMkdt,
                        MkdtHistoryService::ACTION_PINDAH_KAVLING,
                        'Konsumen ' . ($kons['nama_konsumen'] ?? '-') . ' pindah kavling dari ' . $fromLabelHist . ' ke ' . $toLabel . ($catatanTransfer !== '' ? '. Catatan: ' . $catatanTransfer : ''),
                        $oldMkdt ? (array) $oldMkdt : null,
                        ['id_kavling_baru' => (int) $idKavling, 'kavling_baru' => $toLabel, 'catatan' => $catatanTransfer],
                        $actorId
                    );
                }
            }

            // Process input, change, or removal of referral code.
            $idProyek = $this->kavlingRepo->getIdProyekByKavling($idKavling);
            if ($idProyek) {
                $referralResult = $this->referralService->syncReferralForMkdt(
                    $idMkdt,
                    (string) ($opt['kode_referal'] ?? ''),
                    (int) $idProyek,
                    (string) ($mk['status_mkdt'] ?? '')
                );
                if (!$referralResult['success']) {
                    throw new \RuntimeException($referralResult['message']);
                }
                $activatedMgmBonusIds = array_merge(
                    $activatedMgmBonusIds,
                    $referralResult['activated_bonus_ids'] ?? []
                );
            } elseif (!empty($opt['kode_referal'])) {
                throw new \RuntimeException('Proyek kavling tidak ditemukan untuk validasi kode referal.');
            }

            // Check status for bonus (Booking is initial status)
            if (!empty($mk['status_mkdt'])) {
                $activatedMgmBonusIds = array_merge(
                    $activatedMgmBonusIds,
                    $this->referralService->checkAndActivateBonuses($idMkdt, $mk['status_mkdt'])
                );
            }

            // 2c. Sync Tagihan
            $this->keuanganService->syncTagihan($idMkdt, $um, (int) ($actorId ?? 0));

            // 2d. Upload lampiran SPPTB
            foreach (['file_spptb' => 'uploads/spptb/', 'file_surat_kuasa' => 'uploads/spptb/lampiran/'] as $field => $path) {
                $file = $files[$field] ?? null;
                if ($file && $file->isValid() && !$file->hasMoved()) {
                    $stored = $this->storageService->store($file, $path . date('Ymd'));
                    $db->table('file_spptb')->insert([
                        'id_mkdt'    => $idMkdt,
                        'lokasi'     => $stored,
                        'created_at' => date('Y-m-d H:i:s'),
                        'add_by'     => $actorId,
                    ]);
                }
            }

            // 2e. Notifikasi
            $pesanNotif = $kons['id_mkdt']
                ? ('Melakukan perubahan data konsumen : ' . $kons['nama_konsumen'])
                : ('Booking kavling atas nama : ' . $kons['nama_konsumen']);
            $this->notif->tambah_notif('3;4;9', $pesanNotif, $actorId, $idKavling, $idKonsumen, $isNewMkdt ? \App\Enums\NotificationEvent::BOOKING_BARU : \App\Enums\NotificationEvent::DATA_KONSUMEN_UPDATE, null, "siteplan/view?id_kavling=" . $idKavling . "&tab=konsumen");

            $summary = $this->mkdtHistoryService->buildKonsumenSummary($oldMkdt, $kons, $mk, $isNewMkdt);
            $this->mkdtHistoryService->log(
                (int) $idKavling,
                $idMkdt,
                MkdtHistoryService::ACTION_ISI_DATA_KONSUMEN,
                $summary,
                $oldMkdt ? (array) $oldMkdt : null,
                array_merge($kons, $mk),
                $actorId
            );

            $idCalonKonsumen = (int) ($opt['id_calon_konsumen'] ?? 0);
            if ($idCalonKonsumen > 0) {
                (new CalonKonsumenService($db))->markPulled(
                    $idCalonKonsumen,
                    'isi_data_konsumen',
                    (int) $idMkdt,
                    (int) ($actorId ?? 0)
                );
            }

            $db->transComplete();
            if ($db->transStatus() === false) {
                throw new \RuntimeException('Transaksi database gagal.');
            }

            foreach (array_unique(array_map('intval', $activatedMgmBonusIds)) as $idBonus) {
                if ($idBonus > 0) {
                    $this->referralService->notifyMgmBonusEligible($idBonus);
                }
            }

            return [
                'success'     => true,
                'messages'    => $kons['id_mkdt'] ? 'Data berhasil diperbaharui' : 'Data berhasil ditambah',
                'id_mkdt'     => $idMkdt,
                'id_konsumen' => $idKonsumen,
                'uniq_id'     => $uniqId ?? null,
            ];
        } catch (\Throwable $e) {
            if ($db->transStatus() !== false) {
                $db->transRollback();
            }
            return [
                'token'    => csrf_hash(),
                'success'  => false,
                'messages' => 'Gagal menyimpan data: ' . $e->getMessage(),
            ];
        }
    }

    public function replaceConsumer(
        int $idMkdt,
        int $idKavling,
        int $oldConsumerId,
        array $consumer,
        array $files,
        string $referralCode,
        int $actorId,
        bool $allowDuplicateNik = false
    ): array {
        if (trim((string) ($consumer['nama_konsumen'] ?? '')) === '') {
            return ['success' => false, 'messages' => 'Nama konsumen baru wajib diisi.', 'status_code' => 422];
        }

        if (!$allowDuplicateNik && !empty($consumer['nik'])) {
            $nikUsage = $this->transaksiRepo->findNikUsage((string) $consumer['nik'], $idMkdt, $oldConsumerId);
            if ($nikUsage) {
                return [
                    'success' => false,
                    'require_nik_confirmation' => true,
                    'messages' => 'NIK tersebut sudah digunakan di kavling/blok/proyek lain.',
                    'nik_usage' => $nikUsage,
                    'status_code' => 409,
                ];
            }
        }

        $storedPaths = [];
        $activatedMgmBonusIds = [];
        $this->db->transException(true)->transBegin();
        try {
            $context = $this->transaksiRepo->lockConsumerReplacementContext($idMkdt, $idKavling);
            if (!$context || (int) $context->id_konsumen !== $oldConsumerId || (int) $context->kavling_id_mkdt !== $idMkdt) {
                throw new \DomainException('Konsumen aktif sudah berubah. Muat ulang data sebelum mencoba lagi.', 409);
            }
            if (strcasecmp(trim((string) ($context->konsumen_status ?? '')), 'Ganti Nama') === 0) {
                throw new \DomainException('Konsumen lama sudah tidak aktif. Muat ulang data sebelum mencoba lagi.', 409);
            }

            $spptbData = $this->transaksiRepo->getSpptbData($idKavling, $idMkdt);
            if (!$spptbData) {
                throw new \RuntimeException('Data SPPTB lama tidak ditemukan.');
            }
            $tagihanSnapshot = $this->keuRepo->getTagihanOnlyByID($idMkdt);

            foreach (['file_ktp', 'file_npwp', 'file_data_diri'] as $fieldName) {
                $file = $files[$fieldName] ?? null;
                if (!$file || $file->getError() === UPLOAD_ERR_NO_FILE) {
                    continue;
                }
                if (!$file->isValid() || $file->hasMoved()) {
                    throw new \RuntimeException('Berkas konsumen baru tidak valid: ' . $fieldName);
                }
                $pathMap = [
                    'file_ktp' => 'uploads/konsumen/k/',
                    'file_npwp' => 'uploads/konsumen/n/',
                    'file_data_diri' => 'uploads/konsumen/d/',
                ];
                $stored = $this->storageService->store($file, $pathMap[$fieldName] . date('Ymd'));
                $consumer[$fieldName] = $stored;
                $storedPaths[] = $stored;
            }

            $consumer = array_merge($consumer, [
                'id_kavling' => $idKavling,
                'no_spptb' => (string) ($context->no_spptb ?? ''),
                'status' => 'Normal',
                'uniq_id' => $context->uniq_id,
                'add_by' => $actorId,
                'edit_by' => $actorId,
            ]);
            $newConsumerId = $this->konsumenService->upsert(null, $consumer);
            if (!$newConsumerId) {
                throw new \RuntimeException('Gagal menyimpan konsumen baru.');
            }
            $this->referralService->generateKodeReferal($newConsumerId);

            if (!$this->db->table('konsumen')->where('id_konsumen', $oldConsumerId)->update([
                'status' => 'Ganti Nama',
                'uniq_id' => $context->uniq_id,
                'edit_by' => $actorId,
                'updated_at' => date('Y-m-d H:i:s'),
            ])) {
                throw new \RuntimeException('Gagal menandai konsumen lama.');
            }

            if (!$this->mkdt->update($idMkdt, [
                'id_konsumen' => $newConsumerId,
                'file_spptb' => null,
                'file_surat_kuasa' => null,
                'edit_by' => $actorId,
            ])) {
                throw new \RuntimeException('Gagal memindahkan konsumen aktif pada MKDT.');
            }

            $idProyek = $this->kavlingRepo->getIdProyekByKavling($idKavling);
            if (!$idProyek) {
                throw new \RuntimeException('Proyek kavling tidak ditemukan untuk validasi kode referal.');
            }
            $referralResult = $this->referralService->syncReferralForMkdt(
                $idMkdt,
                $referralCode,
                (int) $idProyek,
                (string) ($context->status_mkdt ?? '')
            );
            if (!$referralResult['success']) {
                throw new \RuntimeException($referralResult['message']);
            }
            $activatedMgmBonusIds = $referralResult['activated_bonus_ids'] ?? [];

            $historySaved = $this->mkdtHistoryService->log(
                $idKavling,
                $idMkdt,
                MkdtHistoryService::ACTION_GANTI_KONSUMEN,
                'Konsumen dipindahkan dari ' . ($context->nama_konsumen ?? '-') . ' ke ' . $consumer['nama_konsumen'],
                [
                    'spptb_data' => (array) $spptbData,
                    'list_tagihan' => array_map(static fn ($row) => (array) $row, $tagihanSnapshot),
                ],
                [
                    'id_mkdt' => $idMkdt,
                    'id_konsumen_lama' => $oldConsumerId,
                    'id_konsumen_baru' => $newConsumerId,
                    'nama_konsumen' => $consumer['nama_konsumen'],
                ],
                $actorId,
                ['id_konsumen_lama' => $oldConsumerId, 'id_konsumen_baru' => $newConsumerId]
            );
            if (!$historySaved) {
                throw new \RuntimeException('Gagal mencatat riwayat pindah konsumen.');
            }

            $this->db->transCommit();

            foreach (array_unique(array_map('intval', $activatedMgmBonusIds)) as $idBonus) {
                if ($idBonus > 0) {
                    $this->referralService->notifyMgmBonusEligible($idBonus);
                }
            }
            $this->notif->tambah_notif(
                '3;4;9',
                'Pindah konsumen dari ' . ($context->nama_konsumen ?? '-') . ' ke ' . $consumer['nama_konsumen'],
                $actorId,
                $idKavling,
                $newConsumerId,
                \App\Enums\NotificationEvent::DATA_KONSUMEN_UPDATE,
                null,
                'siteplan/view?id_kavling=' . $idKavling . '&tab=konsumen'
            );

            return [
                'success' => true,
                'messages' => 'Pindah konsumen berhasil disimpan.',
                'id_mkdt' => $idMkdt,
                'id_konsumen_lama' => $oldConsumerId,
                'id_konsumen_baru' => $newConsumerId,
            ];
        } catch (\Throwable $e) {
            $this->db->transRollback();
            foreach ($storedPaths as $storedPath) {
                $absolutePath = $this->fileAccessService->existingPath($storedPath);
                if ($absolutePath && is_file($absolutePath)) {
                    @unlink($absolutePath);
                }
            }
            $status = $e instanceof \DomainException && $e->getCode() === 409 ? 409 : 422;
            return [
                'success' => false,
                'messages' => $e->getMessage(),
                'status_code' => $status,
            ];
        }
    }

    /**
     * @param array $data           Data status mkdt (status_mkdt, sp3k, akad, kpr, dll)
     * @param array $perintahBangun Data perintah bangun
     * @param array $files          File uploads (UploadedFile objects): perintah_bangun_file, sp3k_file, bast_file
     */
    public function saveStatus(array $data, array $perintahBangun, array $files = [])
    {
        $idKavling  = $data['id_kavling'] ?? '';
        $idMkdt     = $data['id_mkdt'] ?? '';
        $statusMkdt = $data['status_mkdt'] ?? '';

        unset($data['id_kavling'], $data['id_mkdt']);

        if (empty($idMkdt)) {
            return [
                'token'    => csrf_hash(),
                'success'  => false,
                'messages' => 'ID MKDT tidak bisa kosong',
            ];
        }

        if (empty($statusMkdt)) {
            return [
                'token'    => csrf_hash(),
                'success'  => false,
                'messages' => 'Status kavling tidak bisa kosong',
            ];
        }

        if (empty($idKavling)) {
            return [
                'token'    => csrf_hash(),
                'success'  => false,
                'messages' => 'Tidak ada kavling terpilih',
            ];
        }

        // Kalkulasi Turun KPR dari DB — abaikan nilai dari frontend
        $oldData = $this->transaksiRepo->getKonsumenTransaksi((int) $idMkdt);
        $idKonsumen = $oldData ? $oldData->id_konsumen : null;
        $hargaKprDb = $oldData ? (float) $oldData->harga_kpr : 0;
        $accKpr = $this->cleanNumeric($data['harga_kpr_acc'] ?? 0);
        $data['harga_kpr']           = $hargaKprDb;
        $data['harga_kpr_acc']       = $accKpr;
        $data['harga_penambahan_um'] = $accKpr > 0 ? max(0, $hargaKprDb - $accKpr) : 0;

        $akadIndent = (int) ($data['akad_indent'] ?? 0);
        $akadIndentTgl = !empty($data['akad_indent_tgl']) ? trim((string) $data['akad_indent_tgl']) : null;
        if ($akadIndent === 1 && empty($akadIndentTgl)) {
            return [
                'token'    => csrf_hash(),
                'success'  => false,
                'messages' => 'Tanggal Akad Indent wajib diisi jika status Akad Indent diaktifkan',
            ];
        }
        $data['akad_indent'] = $akadIndent;
        $data['akad_indent_tgl'] = $akadIndent === 1 ? $akadIndentTgl : null;

        // Sinkronisasi status_mkdt <-> akad
        if ((int) ($data['akad'] ?? 0) === 1 || $akadIndent === 1) {
            $data['status_mkdt'] = 'Akad';
        }
        $data['akad'] = (int) ($data['akad'] ?? 0) === 1 ? 1 : 0;

        $wasAkad = ($oldData->akad ?? 0) == 1 || ($oldData->status_mkdt ?? null) === 'Akad';
        if ($data['status_mkdt'] === 'Akad' && !$wasAkad) {
            $isKpr = (int) ($oldData->is_kpr ?? 0) === 1;
            if ($isKpr && $accKpr <= 0) {
                return [
                    'token'    => csrf_hash(),
                    'success'  => false,
                    'messages' => 'Nominal ACC KPR masih 0. Tidak bisa ubah status jadi Akad sebelum nominal diisi.',
                ];
            }
        }

        // --- Transactional flow
        $db = $this->db;
        $db->transException(true);
        $activatedMgmBonusIds = [];
        try {
            $db->transStart();

            // Upload berkas status
            foreach ($files as $fieldName => $file) {
                if ($file && $file->isValid() && !$file->hasMoved()) {
                    $pathMap = [
                        'perintah_bangun_file' => 'uploads/perintah_bangun/',
                        'sp3k_file'            => 'uploads/sp3k/',
                        'bast_file'            => 'uploads/bast/',
                    ];
                    $path = $pathMap[$fieldName] ?? 'uploads/misc/';
                    $data[$fieldName] = $this->storageService->store($file, $path . date('Ymd'));
                }
            }

            $this->mkdt->update($idMkdt, $data);
            $this->kavlingRepo->setPerintahBangun($idKavling, $perintahBangun);

            if ($data['status_mkdt'] === 'Akad' && !$wasAkad) {
                $this->notif->tambah_notif(
                    "3;5;8;4;9",
                    'Telah melakukan akad pada kavling ini',
                    user_id(),
                    $idKavling,
                    $idKonsumen,
                    \App\Enums\NotificationEvent::AKAD,
                    null,
                    "siteplan/view?id_kavling=" . $idKavling . "&tab=konsumen"
                );
            }

            $activatedMgmBonusIds = $this->referralService->checkAndActivateBonuses($idMkdt, $data['status_mkdt']);

            $summary = $this->mkdtHistoryService->buildStatusSummary($oldData, $data, $perintahBangun);
            $this->mkdtHistoryService->log(
                (int) $idKavling,
                (int) $idMkdt,
                MkdtHistoryService::ACTION_UBAH_STATUS_KAVLING,
                $summary,
                $oldData ? (array) $oldData : null,
                $data,
                user_id()
            );

            $catatanActorId = function_exists('user_id') ? (int) (user_id() ?? 0) : 0;
            if ($catatanActorId <= 0) {
                $catatanActorId = (int) ($data['edit_by'] ?? $oldData->edit_by ?? $oldData->add_by ?? 1);
            }
            $this->kavlingCatatanService->appendFromMkdtStatus(
                (int) $idKavling,
                (int) $idMkdt,
                array_key_exists('keterangan_status', $data) ? (string) ($data['keterangan_status'] ?? '') : ($oldData->keterangan_status ?? null),
                array_key_exists('keterangan', $data) ? (string) ($data['keterangan'] ?? '') : ($oldData->keterangan ?? null),
                $catatanActorId,
                'status'
            );

            $db->transComplete();
            if ($db->transStatus() === false) {
                throw new \RuntimeException('Transaksi database gagal.');
            }

            foreach (array_unique(array_map('intval', $activatedMgmBonusIds)) as $idBonus) {
                if ($idBonus > 0) {
                    $this->referralService->notifyMgmBonusEligible($idBonus);
                }
            }

            return [
                'success'  => true,
                'messages' => 'Data berhasil diperbaharui',
            ];
        } catch (\Throwable $e) {
            if ($db->transStatus() !== false) {
                $db->transRollback();
            }
            return [
                'token'    => csrf_hash(),
                'success'  => false,
                'messages' => 'Gagal menyimpan data: ' . $e->getMessage(),
            ];
        }
    }

    public function createOrUpdate(?int $idMkdtExisting, array $data, array $opt = []): array
    {
        $uniqId = $data['uniq_id'] ?? uniqid('', true);

        if (empty($idMkdtExisting)) {
            // handle ganti nama/kavling → pakai uniq_id lama
            if (!empty($opt['id_mkdt_old']) && ($opt['is_ganti_nama'] || $opt['is_ganti_kavling'])) {
                $row = $this->db->table('mkdt')->select('uniq_id')->where('id_mkdt', $opt['id_mkdt_old'])->get()->getRow();
                if ($row && $row->uniq_id) {
                    $uniqId = $row->uniq_id;
                }

                // set flag pada mkdt lama
                if ($opt['is_ganti_nama']) {
                    $this->mkdt->update($opt['id_mkdt_old'], ['is_ganti_nama' => 'Ganti Nama']);
                }
                if ($opt['is_ganti_kavling']) {
                    $this->mkdt->update($opt['id_mkdt_old'], ['is_ganti_kavling' => 'Ganti Kavling']);
                }

                // status pada konsumen lama + uniq_id
                if (!empty($opt['id_konsumen_old'])) {
                    $this->db->table('konsumen')->where('id_konsumen', $opt['id_konsumen_old'])
                        ->update(['status' => ($opt['is_ganti_nama'] ? 'Ganti Nama' : 'Ganti Kavling'), 'uniq_id' => $uniqId]);
                }
            }

            $targetKavlingId = !empty($opt['id_kavling'])
                ? (int) $opt['id_kavling']
                : (!empty($data['id_kavling']) ? (int) $data['id_kavling'] : 0);
            if ($targetKavlingId > 0) {
                $excludeMkdtId = !empty($opt['id_mkdt_old']) ? (int) $opt['id_mkdt_old'] : null;
                if ($this->transaksiRepo->findActiveOccupantMkdtByKavling($targetKavlingId, $excludeMkdtId) !== null) {
                    throw new \RuntimeException('Kavling tujuan masih terisi oleh konsumen aktif lain.');
                }
            }

            $data['uniq_id'] = $uniqId;
            $data['add_by'] = $data['add_by'] ?? ($opt['actor_id'] ?? null);
            $data['edit_by'] = $data['edit_by'] ?? ($opt['actor_id'] ?? null);

            if (!$this->mkdt->insert($data)) {
                throw new \RuntimeException('Gagal menginput data booking (mkdt).');
            }
            $idMkdt = (int) $this->mkdt->getInsertID();

            // update kavling.id_mkdt
            if ($targetKavlingId > 0) {
                $this->kavling->update($targetKavlingId, ['id_mkdt' => $idMkdt]);
            }

            return ['id_mkdt' => $idMkdt, 'uniq_id' => $uniqId];
        }

        // update
        if (array_key_exists('booking_fee', $data) || array_key_exists('booking_tgl', $data)) {
            $current = $this->bookingPaymentService->getBooking((int) $idMkdtExisting);
            $this->bookingPaymentService->assertEditable(
                (int) $idMkdtExisting,
                (float) ($data['booking_fee'] ?? $current['nominal_mkdt']),
                $data['booking_tgl'] ?? $current['tanggal_mkdt']
            );
        }
        $data['edit_by'] = $opt['actor_id'] ?? $data['edit_by'] ?? null;
        if (!$this->mkdt->update($idMkdtExisting, $data)) {
            throw new \RuntimeException('Gagal memperbaharui data booking (mkdt).');
        }

        // Ambil uniq_id eksisting
        $row = $this->db->table('mkdt')->select('uniq_id')->where('id_mkdt', $idMkdtExisting)->get()->getRow();
        $uniqId = $row->uniq_id ?? $uniqId;

        return ['id_mkdt' => (int) $idMkdtExisting, 'uniq_id' => $uniqId];
    }

    public function update($id, $data)
    {
        $this->db->transException(true)->transBegin();
        try {
            if (array_key_exists('booking_fee', $data) || array_key_exists('booking_tgl', $data)) {
                $current = $this->bookingPaymentService->getBooking((int) $id);
                $this->bookingPaymentService->assertEditable(
                    (int) $id,
                    (float) ($data['booking_fee'] ?? $current['nominal_mkdt']),
                    $data['booking_tgl'] ?? $current['tanggal_mkdt']
                );
            }
            if (!$this->mkdt->update($id, $data)) {
                throw new \RuntimeException('Gagal memperbarui MKDT.');
            }
            if (array_key_exists('booking_fee', $data) || array_key_exists('booking_tgl', $data)) {
                $this->bookingPaymentService->synchronize((int) $id, user_id());
            }
            $this->db->transCommit();
            return true;
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    public function cleanNumeric(mixed $value): float
    {
        if ($value === null || $value === '') {
            return 0.0;
        }

        if (is_int($value) || is_float($value)) {
            return (float) $value;
        }

        $clean = str_replace(',', '', trim((string) $value));
        $clean = preg_replace('/[^\d.\-]/', '', $clean);

        return is_numeric($clean) ? (float) $clean : 0.0;
    }

    protected function assertTargetKavlingAvailable(
        int $idKavling,
        ?int $excludeMkdtId,
        \App\Repositories\Mkdt\NupRepository $nupRepo
    ): void {
        $targetKavRow = $nupRepo->getKavlingRow($idKavling, true);
        if (!$targetKavRow) {
            throw new \RuntimeException('Data kavling tujuan tidak ditemukan.');
        }

        $existingKavMkdtId = (int) ($targetKavRow['id_mkdt'] ?? 0);
        if ($existingKavMkdtId > 0 && $existingKavMkdtId !== (int) ($excludeMkdtId ?? 0)) {
            $occupant = $this->db->table('mkdt')
                ->select('status_mkdt, is_batal')
                ->where('id_mkdt', $existingKavMkdtId)
                ->get()
                ->getRowArray();
            $occStatus = strtolower(trim((string) ($occupant['status_mkdt'] ?? '')));
            $occBatal = (int) ($occupant['is_batal'] ?? 0) === 1;
            if ($occupant && !$occBatal && !in_array($occStatus, ['', 'batal', 'nup'], true)) {
                throw new \RuntimeException('Kavling tujuan masih terisi oleh konsumen aktif lain.');
            }
        }

        if ($this->transaksiRepo->findActiveOccupantMkdtByKavling($idKavling, $excludeMkdtId) !== null) {
            throw new \RuntimeException('Kavling tujuan masih terisi oleh konsumen aktif lain.');
        }
    }

    private function resolveUserId(array $opt = []): ?int
    {
        if (isset($opt['actor_id']) && $opt['actor_id'] !== null && $opt['actor_id'] !== '') {
            return (int) $opt['actor_id'];
        }

        if (!function_exists('user_id')) {
            return null;
        }

        $id = user_id();

        return $id !== null ? (int) $id : null;
    }

    protected function num($d)
    {
        return str_replace(',', '', (string) $d);
    }
}
