<?php

namespace App\Services\Mkdt;

use App\Enums\NotificationEvent;
use App\Exceptions\ServiceException;
use App\Models\KonsumenModel;
use App\Models\MkdtModel;
use App\Repositories\Mkdt\NupRepository;
use App\Services\BookingPaymentService;
use App\Services\FileAccessService;
use App\Services\MGM\ReferralService;
use App\Services\Notifikasi\NotifikasiService;
use App\Services\Sales\CalonKonsumenService;
use App\Services\StorageService;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\HTTP\Files\UploadedFile;

class NupService
{
    private BaseConnection $db;
    private NupRepository $nupRepo;
    private MkdtModel $mkdtModel;
    private KonsumenModel $konsumenModel;
    private KonsumenService $konsumenService;
    private StorageService $storageService;
    private ReferralService $referralService;
    private FileAccessService $fileAccessService;
    private BookingPaymentService $bookingPaymentService;
    private MkdtHistoryService $mkdtHistoryService;
    private NotifikasiService $notifikasiService;

    public function __construct(
        ?BaseConnection $db = null,
        ?NupRepository $nupRepo = null,
        ?FileAccessService $fileAccessService = null,
        ?MkdtHistoryService $mkdtHistoryService = null,
        ?NotifikasiService $notifikasiService = null
    ) {
        $this->db                    = $db ?? \Config\Database::connect();
        $this->nupRepo               = $nupRepo ?? new NupRepository($this->db);
        $this->mkdtModel             = new MkdtModel($this->db);
        $this->konsumenModel         = new KonsumenModel($this->db);
        $this->konsumenService       = new KonsumenService();
        $this->storageService        = new StorageService();
        $this->referralService       = new ReferralService();
        $this->fileAccessService     = $fileAccessService ?? new FileAccessService();
        $this->bookingPaymentService = new BookingPaymentService($this->db);
        $this->mkdtHistoryService    = $mkdtHistoryService ?? new MkdtHistoryService();
        $this->notifikasiService     = $notifikasiService ?? new NotifikasiService();
    }

    public function getListByProyek(int $idProyek, ?string $search = null): array
    {
        if ($idProyek <= 0) {
            return [];
        }

        $rows = $this->nupRepo->getNupListByProyek($idProyek, $search);
        foreach ($rows as &$row) {
            $idMkdt     = (int) ($row['id_mkdt'] ?? 0);
            $idKonsumen = (int) ($row['id_konsumen'] ?? 0);

            $row['file_ktp_url']       = (! empty($row['file_ktp']) && $idKonsumen > 0) ? $this->fileAccessService->accessUrl('konsumen_ktp', $idKonsumen) : null;
            $row['file_npwp_url']      = (! empty($row['file_npwp']) && $idKonsumen > 0) ? $this->fileAccessService->accessUrl('konsumen_npwp', $idKonsumen) : null;
            $row['file_data_diri_url'] = (! empty($row['file_data_diri']) && $idKonsumen > 0) ? $this->fileAccessService->accessUrl('konsumen_data', $idKonsumen) : null;
            $row['file_nup_url']       = (! empty($row['file_nup']) && $idMkdt > 0) ? $this->fileAccessService->accessUrl('mkdt_file_nup', $idMkdt) : null;

            $lastJalan = trim((string) ($row['last_nama_jalan'] ?? ''));
            $lastNo    = trim((string) ($row['last_no_kavling'] ?? ''));
            $row['last_kavling_label'] = ($lastJalan !== '' || $lastNo !== '')
                ? trim($lastJalan . ' No. ' . ($lastNo !== '' ? $lastNo : '-'))
                : null;
        }
        unset($row);

        return $rows;
    }

    public function getDetail(int $idMkdt): array
    {
        $detail = $this->nupRepo->getNupDetail($idMkdt, false);
        if (! $detail) {
            throw new ServiceException('Data NUP tidak ditemukan.', 404);
        }

        $idKonsumen = (int) ($detail['id_konsumen'] ?? 0);
        $detail['file_ktp_url']       = (! empty($detail['file_ktp']) && $idKonsumen > 0) ? $this->fileAccessService->accessUrl('konsumen_ktp', $idKonsumen) : null;
        $detail['file_npwp_url']      = (! empty($detail['file_npwp']) && $idKonsumen > 0) ? $this->fileAccessService->accessUrl('konsumen_npwp', $idKonsumen) : null;
        $detail['file_data_diri_url'] = (! empty($detail['file_data_diri']) && $idKonsumen > 0) ? $this->fileAccessService->accessUrl('konsumen_data', $idKonsumen) : null;
        $detail['file_nup_url']       = (! empty($detail['file_nup']) && $idMkdt > 0) ? $this->fileAccessService->accessUrl('mkdt_file_nup', $idMkdt) : null;

        $lastJalan = trim((string) ($detail['last_nama_jalan'] ?? ''));
        $lastNo    = trim((string) ($detail['last_no_kavling'] ?? ''));
        $detail['last_kavling_label'] = ($lastJalan !== '' || $lastNo !== '')
            ? trim($lastJalan . ' No. ' . ($lastNo !== '' ? $lastNo : '-'))
            : null;

        $detail['booking_state']   = $this->bookingPaymentService->getBooking($idMkdt);
        $detail['kavling_history'] = $this->getFormattedKavlingHistory($idMkdt, 0);
        $detail['no_nup']          = ! empty($detail['no_nup']) ? (string) $detail['no_nup'] : '';

        return $detail;
    }

    public function saveNup(array $post, array $files, int $actorId): array
    {
        $idMkdt       = (int) ($post['id_mkdt'] ?? 0);
        $idProyek     = (int) ($post['id_proyek'] ?? 0);
        $noNup        = trim((string) ($post['no_nup'] ?? ''));
        $namaKonsumen = trim((string) ($post['nama_konsumen'] ?? ''));
        $bookingTgl   = trim((string) ($post['booking_tgl'] ?? ''));
        $bookingFee   = $this->cleanNumeric($post['booking_fee'] ?? 0);
        $catatanNup   = trim((string) ($post['catatan_nup'] ?? ''));

        if ($idProyek <= 0) {
            throw new ServiceException('Proyek wajib dipilih terlebih dahulu.', 422);
        }
        if ($noNup === '') {
            throw new ServiceException('Nomor Urut Pemesanan (No NUP) wajib diisi manual.', 422);
        }
        if ($this->nupRepo->isNoNupExists($noNup, $idProyek, $idMkdt)) {
            throw new ServiceException("Nomor NUP '{$noNup}' sudah digunakan pada proyek ini. Harap gunakan nomor NUP yang berbeda.", 422);
        }
        if ($namaKonsumen === '') {
            throw new ServiceException('Nama konsumen wajib diisi.', 422);
        }
        if ($bookingTgl === '' || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $bookingTgl)) {
            throw new ServiceException('Tanggal booking wajib diisi dengan format yang benar.', 422);
        }
        if ($bookingFee <= 0) {
            throw new ServiceException('Nominal Booking Fee pada NUP wajib lebih dari Rp 0.', 422);
        }
        if ($catatanNup === '') {
            throw new ServiceException('Catatan NUP wajib diisi.', 422);
        }

        $now = date('Y-m-d H:i:s');

        $this->db->transStart();

        try {
            $existingMkdt = null;
            $idKonsumen   = (int) ($post['id_konsumen'] ?? 0);

            if ($idMkdt > 0) {
                $existingMkdt = $this->nupRepo->getNupDetail($idMkdt, true);
                if (! $existingMkdt) {
                    throw new ServiceException('Data NUP yang akan diubah tidak ditemukan.', 404);
                }
                if (($existingMkdt['status_mkdt'] ?? '') !== 'NUP') {
                    throw new ServiceException('Data ini sudah bukan berstatus NUP.', 422);
                }
                $idKonsumen = (int) ($existingMkdt['id_konsumen'] ?? $idKonsumen);

                $bookingState = $this->bookingPaymentService->getBooking($idMkdt);
                if (! empty($bookingState['is_verified'])) {
                    $bookingFee = (float) ($existingMkdt['booking_fee'] ?? $bookingFee);
                    $bookingTgl = (string) ($existingMkdt['booking_tgl'] ?? $bookingTgl);
                }
            }

            $fileFields = [];
            $konsumenUploadMap = [
                'file_npwp'      => 'uploads/konsumen/n/' . date('Ymd'),
                'file_ktp'       => 'uploads/konsumen/k/' . date('Ymd'),
                'file_data_diri' => 'uploads/konsumen/d/' . date('Ymd'),
            ];
            foreach ($konsumenUploadMap as $field => $dir) {
                $file = $files[$field] ?? null;
                if ($file instanceof UploadedFile && $file->isValid() && ! $file->hasMoved()) {
                    $fileFields[$field] = $this->storageService->store($file, $dir);
                }
            }

            $fileNupPath = $existingMkdt['file_nup'] ?? null;
            $fileNup     = $files['file_nup'] ?? null;
            if ($fileNup instanceof UploadedFile && $fileNup->isValid() && ! $fileNup->hasMoved()) {
                $fileNupPath = $this->storageService->store($fileNup, 'uploads/mkdt/nup/' . date('Ymd'));
            }

            $konsData = [
                'no_spptb'                  => trim((string) ($post['no_spptb'] ?? '')),
                'nama_konsumen'             => $namaKonsumen,
                'npwp'                      => trim((string) ($post['npwp'] ?? $post['npwp_konsumen'] ?? '')),
                'nik'                       => trim((string) ($post['nik'] ?? $post['nik_konsumen'] ?? '')),
                'alamat_konsumen'           => trim((string) ($post['alamat_konsumen'] ?? '')),
                'hp_konsumen'               => trim((string) ($post['hp_konsumen'] ?? '')),
                'email_konsumen'            => trim((string) ($post['email_konsumen'] ?? '')),
                'nama_instansi'             => trim((string) ($post['nama_instansi'] ?? '')),
                'alamat_instansi'           => trim((string) ($post['alamat_instansi'] ?? '')),
                'tel_instansi'              => trim((string) ($post['tel_instansi'] ?? '')),
                'email_instansi'            => trim((string) ($post['email_instansi'] ?? '')),
                'alamat_surat'              => trim((string) ($post['alamat_surat'] ?? '')),
                'pekerjaan'                 => trim((string) ($post['pekerjaan'] ?? 'Pegawai')),
                'lama_bekerja'              => trim((string) ($post['lama_bekerja'] ?? '')),
                'bidang_pekerjaan'          => trim((string) ($post['bidang_pekerjaan'] ?? '')),
                'status_pernikahan'         => trim((string) ($post['status_pernikahan'] ?? 'Belum Menikah')),
                'nama_pasangan'             => trim((string) ($post['nama_pasangan'] ?? '')),
                'nik_pasangan'              => trim((string) ($post['nik_pasangan'] ?? '')),
                'hp_pasangan'               => trim((string) ($post['hp_pasangan'] ?? '')),
                'status_pekerjaan_pasangan' => trim((string) ($post['status_pekerjaan_pasangan'] ?? 'Tidak Bekerja')),
                'instansi_pasangan'         => trim((string) ($post['instansi_pasangan'] ?? '')),
                'id_sales'                  => ! empty($post['id_sales']) ? (int) $post['id_sales'] : null,
                'sales'                     => trim((string) ($post['sales'] ?? '')),
                'keterangan_sales'          => trim((string) ($post['keterangan_sales'] ?? '')),
                'id_kavling'                => null,
                'status_konsumen'           => 'NUP',
                'status'                    => 'Normal',
                'keterangan'                => $catatanNup,
                'edit_by'                   => $actorId,
            ];
            if ($idKonsumen <= 0) {
                $konsData['add_by']  = $actorId;
                $konsData['uniq_id'] = uniqid('', true);
            }
            foreach ($fileFields as $kField => $vPath) {
                $konsData[$kField] = $vPath;
            }

            $savedKonsumenId = $this->konsumenService->upsert($idKonsumen > 0 ? $idKonsumen : null, $konsData);
            if (! $savedKonsumenId) {
                throw new ServiceException('Gagal menyimpan data identitas konsumen NUP.', 500);
            }
            $this->referralService->generateKodeReferal((int) $savedKonsumenId);

            if ($idMkdt > 0) {
                $updateMkdt = [
                    'id_konsumen' => (int) $savedKonsumenId,
                    'id_proyek'   => $idProyek,
                    'no_nup'      => $noNup,
                    'booking_fee' => $bookingFee,
                    'booking_tgl' => $bookingTgl,
                    'catatan_nup' => $catatanNup,
                    'file_nup'    => $fileNupPath,
                    'edit_by'     => $actorId,
                ];
                if (empty($existingMkdt['keterangan'])) {
                    $updateMkdt['keterangan'] = $catatanNup;
                }
                if (! $this->mkdtModel->update($idMkdt, $updateMkdt)) {
                    throw new ServiceException('Gagal memperbarui data NUP.', 500);
                }
            } else {
                $insertMkdt = [
                    'id_konsumen'       => (int) $savedKonsumenId,
                    'id_proyek'         => $idProyek,
                    'no_nup'            => $noNup,
                    'id_kavling'        => null,
                    'status_mkdt'       => 'NUP',
                    'is_batal'          => 0,
                    'booking_fee'       => $bookingFee,
                    'booking_tgl'       => $bookingTgl,
                    'catatan_nup'       => $catatanNup,
                    'keterangan'        => $catatanNup,
                    'file_nup'          => $fileNupPath,
                    'nup_source'        => 'BARU',
                    'nup_at'            => $now,
                    'nup_by'            => $actorId,
                    'id_bank'           => 0,
                    'dajam_selesai'     => 0,
                    'harga_penambahan'  => 0,
                    'harga_harus_bayar' => 0,
                    'uniq_id'           => uniqid('', true),
                    'add_by'            => $actorId,
                    'edit_by'           => $actorId,
                ];
                if (! $this->mkdtModel->insert($insertMkdt)) {
                    throw new ServiceException('Gagal menyimpan transaksi NUP.', 500);
                }
                $idMkdt = (int) $this->mkdtModel->getInsertID();
            }

            $bookingResult = $this->bookingPaymentService->synchronize($idMkdt, $actorId);

            if (! $existingMkdt) {
                $this->nupRepo->insertKavlingHistory([
                    'id_mkdt'                      => $idMkdt,
                    'id_konsumen'                  => (int) $savedKonsumenId,
                    'id_proyek'                    => $idProyek,
                    'action_type'                  => 'NUP_BARU',
                    'from_id_kavling'              => null,
                    'to_id_kavling'                => null,
                    'from_kavling_label'           => '-',
                    'to_kavling_label'             => 'NUP (Belum Pilih Kavling)',
                    'status_sebelum'               => '-',
                    'status_sesudah'               => 'NUP',
                    'nominal_booking_snapshot'     => $bookingFee,
                    'nominal_sudah_bayar_snapshot' => $bookingFee,
                    'catatan'                      => $catatanNup,
                    'file_lampiran'                => $fileNupPath,
                    'created_by'                   => $actorId,
                    'created_at'                   => $now,
                ]);
            }

            if (! empty($post['id_calon_konsumen'])) {
                (new CalonKonsumenService($this->db))->markPulled(
                    (int) $post['id_calon_konsumen'],
                    'nup',
                    (int) $idMkdt,
                    $actorId
                );
            }

            $this->db->transComplete();

            if ($this->db->transStatus() === false) {
                throw new ServiceException('Transaksi database gagal saat menyimpan NUP.', 500);
            }

            return [
                'id_mkdt'     => $idMkdt,
                'id_konsumen' => (int) $savedKonsumenId,
                'booking'     => $bookingResult,
            ];
        } catch (\Throwable $e) {
            $this->db->transRollback();
            if ($e instanceof ServiceException) {
                throw $e;
            }
            throw new ServiceException($e->getMessage(), 500, [], $e);
        }
    }

    /**
     * Menarik konsumen aktif dari kavling kembali menjadi status NUP.
     * Semua data konsumen, transaksi, dan pembayaran tetap tersimpan pada id_mkdt yang sama,
     * sedangkan kavling di siteplan menjadi kosong (id_mkdt = NULL).
     */
    public function pullToNup(array $post, ?UploadedFile $fileLampiran, int $actorId): array
    {
        $idMkdt    = (int) ($post['id_mkdt'] ?? 0);
        $idKavling = (int) ($post['id_kavling'] ?? 0);
        $catatan   = trim((string) ($post['catatan_nup'] ?? ''));

        if ($idMkdt <= 0 || $idKavling <= 0) {
            throw new ServiceException('Parameter transaksi dan kavling tidak valid.', 422);
        }
        if ($catatan === '') {
            throw new ServiceException('Catatan / alasan penarikan konsumen ke NUP wajib diisi.', 422);
        }

        $now = date('Y-m-d H:i:s');

        $this->db->transStart();

        try {
            $kavling = $this->nupRepo->getKavlingRow($idKavling, true);
            if (! $kavling) {
                throw new ServiceException('Data kavling tidak ditemukan.', 404);
            }

            $mkdt = $this->nupRepo->getNupDetail($idMkdt, true);
            if (! $mkdt) {
                throw new ServiceException('Data transaksi konsumen tidak ditemukan.', 404);
            }

            if ((int) ($kavling['id_mkdt'] ?? 0) !== $idMkdt && (int) ($mkdt['id_kavling'] ?? 0) !== $idKavling) {
                throw new ServiceException('Konsumen sudah tidak terdaftar aktif pada kavling tersebut.', 422);
            }

            $oldStatus = trim((string) ($mkdt['status_mkdt'] ?? 'Booking'));
            if (strtolower($oldStatus) === 'batal' || (int) ($mkdt['is_batal'] ?? 0) === 1) {
                throw new ServiceException('Transaksi yang sudah dibatalkan tidak dapat ditarik ke NUP.', 422);
            }
            if (strtolower($oldStatus) === 'nup') {
                throw new ServiceException('Konsumen ini sudah berada dalam status NUP.', 422);
            }

            $idProyek   = (int) ($kavling['id_proyek'] ?? $mkdt['id_proyek'] ?? 0);
            $idKonsumen = (int) ($mkdt['id_konsumen'] ?? 0);
            $fromLabel  = $this->nupRepo->getKavlingLabel($idKavling) ?? ('Kavling #' . $idKavling);

            $filePath = null;
            if ($fileLampiran instanceof UploadedFile && $fileLampiran->isValid() && ! $fileLampiran->hasMoved()) {
                $filePath = $this->storageService->store($fileLampiran, 'uploads/mkdt/nup/' . date('Ymd'));
            }

            $totalBooking    = (float) ($mkdt['total_booking'] ?? $mkdt['booking_fee'] ?? 0);
            $totalSudahBayar = (float) ($mkdt['total_sudah_bayar'] ?? $totalBooking);

            // 1. Kosongkan kavling di siteplan (id_mkdt = NULL)
            $this->db->table('kavling')
                ->where('id_kavling', $idKavling)
                ->update([
                    'id_mkdt'    => null,
                    'edit_by'    => $actorId,
                    'updated_at' => $now,
                ]);

            // 2. Update status konsumen menjadi NUP (id_kavling = NULL)
            if ($idKonsumen > 0) {
                $this->konsumenModel->update($idKonsumen, [
                    'id_kavling'      => null,
                    'status_konsumen' => 'NUP',
                    'edit_by'         => $actorId,
                ]);
            }

            $noNup = trim((string) ($post['no_nup'] ?? ''));
            if ($noNup === '') {
                throw new ServiceException('Nomor Urut Pemesanan (No NUP) wajib diisi manual saat menarik konsumen ke NUP.', 422);
            }
            if ($this->nupRepo->isNoNupExists($noNup, $idProyek, $idMkdt)) {
                throw new ServiceException("Nomor NUP '{$noNup}' sudah digunakan pada proyek ini. Harap gunakan nomor NUP yang berbeda.", 422);
            }

            // 3. Update mkdt ke status NUP dengan tetap menyimpan seluruh data biaya & pembayaran
            $updateMkdt = [
                'no_nup'          => $noNup,
                'status_mkdt'     => 'NUP',
                'id_kavling'      => null,
                'id_proyek'       => $idProyek > 0 ? $idProyek : ($mkdt['id_proyek'] ?? null),
                'last_id_kavling' => $idKavling,
                'nup_source'      => 'TARIKAN',
                'catatan_nup'     => $catatan,
                'nup_at'          => $now,
                'nup_by'          => $actorId,
                'edit_by'         => $actorId,
            ];
            if ($filePath !== null) {
                $updateMkdt['file_nup'] = $filePath;
            }
            if (! $this->mkdtModel->update($idMkdt, $updateMkdt)) {
                throw new ServiceException('Gagal mengubah status transaksi menjadi NUP.', 500);
            }

            // 4. Lepas id_kavling pada finance_ledger untuk id_mkdt ini agar tidak mengikat kavling kosong
            if ($this->db->tableExists('finance_ledger')) {
                $this->db->table('finance_ledger')
                    ->where('id_mkdt', $idMkdt)
                    ->update([
                        'id_kavling' => null,
                        'edit_by'    => $actorId,
                        'updated_at' => $now,
                    ]);
            }

            // 5. Catat riwayat kavling & NUP
            $historyId = $this->nupRepo->insertKavlingHistory([
                'id_mkdt'                      => $idMkdt,
                'id_konsumen'                  => $idKonsumen > 0 ? $idKonsumen : null,
                'id_proyek'                    => $idProyek > 0 ? $idProyek : null,
                'action_type'                  => 'TARIK_KE_NUP',
                'from_id_kavling'              => $idKavling,
                'to_id_kavling'                => null,
                'from_kavling_label'           => $fromLabel,
                'to_kavling_label'             => 'NUP (Belum Pilih Kavling)',
                'status_sebelum'               => $oldStatus,
                'status_sesudah'               => 'NUP',
                'nominal_booking_snapshot'     => $totalBooking,
                'nominal_sudah_bayar_snapshot' => $totalSudahBayar,
                'catatan'                      => $catatan,
                'file_lampiran'                => $filePath,
                'created_by'                   => $actorId,
                'created_at'                   => $now,
            ]);

            // 6. Catat juga pada history_logs kavling
            $namaKonsumen = $mkdt['nama_konsumen'] ?? '-';
            $this->mkdtHistoryService->log(
                $idKavling,
                $idMkdt,
                MkdtHistoryService::ACTION_TARIK_KE_NUP,
                "Konsumen {$namaKonsumen} ditarik dari {$fromLabel} ke daftar NUP. Alasan: {$catatan}",
                [
                    'id_mkdt'          => $idMkdt,
                    'id_konsumen'      => $idKonsumen,
                    'nama_konsumen'    => $namaKonsumen,
                    'status_mkdt'      => $oldStatus,
                    'kavling'          => $fromLabel,
                    'sudah_bayar'      => $totalSudahBayar,
                ],
                [
                    'id_mkdt'          => $idMkdt,
                    'status_mkdt'      => 'NUP',
                    'kavling'          => 'Kosong (Ditarik ke NUP)',
                    'catatan_nup'      => $catatan,
                    'history_id'       => $historyId,
                ],
                $actorId
            );

            $this->db->transComplete();

            if ($this->db->transStatus() === false) {
                throw new ServiceException('Transaksi database gagal saat menarik konsumen ke NUP.', 500);
            }

            return [
                'id_mkdt'            => $idMkdt,
                'id_konsumen'        => $idKonsumen,
                'from_id_kavling'    => $idKavling,
                'from_kavling_label' => $fromLabel,
                'history_id'         => $historyId,
            ];
        } catch (\Throwable $e) {
            $this->db->transRollback();
            if ($e instanceof ServiceException) {
                throw $e;
            }
            throw new ServiceException($e->getMessage(), 500, [], $e);
        }
    }

    /**
     * Membatalkan transaksi NUP (status_mkdt = 'Batal', is_batal = 1),
     * mengunggah surat batal opsional via FileAccessService, mencatat history, dan mengirim notifikasi.
     *
     * @param array<string, mixed>   $input
     * @param array<int, int|string> $userGroupIds
     * @return array<string, mixed>
     */
    public function cancelNup(array $input, ?UploadedFile $suratBatalFile, int $actorId, array $userGroupIds = []): array
    {
        $idMkdt          = (int) ($input['id_mkdt'] ?? 0);
        $keteranganBatal = trim((string) ($input['keterangan_batal'] ?? ''));
        $perluRefund     = (int) (($input['perlu_refund'] ?? 0) == 1);

        if ($idMkdt <= 0) {
            throw new ServiceException('ID transaksi NUP tidak valid.', 422, ['id_mkdt' => 'ID transaksi NUP wajib diisi.']);
        }
        if ($keteranganBatal === '') {
            throw new ServiceException('Keterangan batal NUP wajib diisi.', 422, ['keterangan_batal' => 'Keterangan batal wajib diisi.']);
        }

        if ($suratBatalFile instanceof UploadedFile && $suratBatalFile->getError() !== UPLOAD_ERR_NO_FILE) {
            if (! $suratBatalFile->isValid() || $suratBatalFile->hasMoved()) {
                throw new ServiceException('File surat batal tidak valid atau gagal diunggah.', 422, ['surat_batal' => 'File surat batal tidak valid.']);
            }

            $ext = strtolower((string) $suratBatalFile->getClientExtension());
            if ($ext !== '' && ! in_array($ext, ['pdf', 'jpg', 'jpeg', 'png'], true)) {
                throw new ServiceException('Format file surat batal harus PDF, JPG, JPEG, atau PNG.', 422, ['surat_batal' => 'Format file harus PDF, JPG, JPEG, atau PNG.']);
            }
        }

        $now        = date('Y-m-d H:i:s');
        $isKeuangan = in_array(3, array_map('intval', $userGroupIds), true);

        $this->db->transStart();

        try {
            $mkdt = $this->nupRepo->getNupDetail($idMkdt, true);
            if (! $mkdt) {
                throw new ServiceException('Data NUP tidak ditemukan.', 404);
            }

            $statusMkdt = strtolower(trim((string) ($mkdt['status_mkdt'] ?? '')));
            if ((int) ($mkdt['is_batal'] ?? 0) === 1 || $statusMkdt === 'batal') {
                throw new ServiceException('NUP ini sudah dibatalkan sebelumnya.', 422);
            }
            if ($statusMkdt !== 'nup') {
                throw new ServiceException('Data ini tidak berstatus NUP sehingga tidak dapat dibatalkan melalui menu Batal NUP.', 422);
            }
            if (! empty($mkdt['id_kavling']) && (int) $mkdt['id_kavling'] > 0) {
                throw new ServiceException('Transaksi sudah memiliki kavling aktif. Gunakan menu Batal Booking pada kavling terkait.', 422);
            }

            $storedPath = null;
            if ($suratBatalFile instanceof UploadedFile && $suratBatalFile->isValid() && ! $suratBatalFile->hasMoved() && $suratBatalFile->getSize() > 0) {
                $fileName   = $suratBatalFile->getRandomName();
                $logicalDir = 'uploads/batal/' . date('Ymd') . '/';
                $storedPath = $this->fileAccessService->storeAs($suratBatalFile, $logicalDir, $fileName);
            }

            $updateData = [
                'status_mkdt'      => 'Batal',
                'is_batal'         => 1,
                'keterangan_batal' => $keteranganBatal,
                'perlu_refund'     => $perluRefund,
                'edit_by'          => $actorId > 0 ? $actorId : null,
            ];

            if ($isKeuangan) {
                $updateData['keuangan_batal_oleh'] = $actorId > 0 ? $actorId : null;
                $updateData['keuangan_batal_tgl']  = $now;
            } else {
                $updateData['mkdt_batal_oleh'] = $actorId > 0 ? $actorId : null;
                $updateData['mkdt_batal_tgl']  = $now;
            }

            if ($storedPath !== null) {
                $updateData['surat_batal'] = $storedPath;
            }

            if (! $this->nupRepo->updateBatalNup($idMkdt, $updateData)) {
                throw new ServiceException('Gagal menyimpan pembatalan NUP.', 500);
            }

            $this->db->transComplete();

            if ($this->db->transStatus() === false) {
                throw new ServiceException('Transaksi database gagal saat membatalkan NUP.', 500);
            }
        } catch (\Throwable $e) {
            $this->db->transRollback();
            if ($e instanceof ServiceException) {
                throw $e;
            }
            throw new ServiceException($e->getMessage(), 500, [], $e);
        }

        $idProyek     = (int) ($mkdt['id_proyek'] ?? 0);
        $idKonsumen   = (int) ($mkdt['id_konsumen'] ?? 0);
        $noNup        = trim((string) ($mkdt['no_nup'] ?? ''));
        $namaKonsumen = trim((string) ($mkdt['nama_konsumen'] ?? ''));
        $refundText   = $perluRefund === 1 ? 'Perlu refund' : 'Tidak perlu refund';
        $summary      = 'NUP ' . ($noNup !== '' ? $noNup . ' ' : '')
            . ($namaKonsumen !== '' ? "({$namaKonsumen}) " : '')
            . "dibatalkan. {$refundText}; Keterangan: {$keteranganBatal}";

        // id_kavling bertipe int pada MkdtHistoryService::log(), gunakan 0 untuk transaksi NUP tanpa kavling
        $this->mkdtHistoryService->log(
            0,
            $idMkdt,
            MkdtHistoryService::ACTION_BATAL_BOOKING,
            $summary,
            $mkdt,
            $updateData,
            $actorId > 0 ? $actorId : null,
            [
                'id_proyek'   => $idProyek > 0 ? $idProyek : null,
                'no_nup'      => $noNup,
                'jenis_batal' => 'NUP',
            ]
        );

        $notifLabel = $noNup !== '' ? "Membatalkan NUP {$noNup}" : 'Membatalkan NUP';
        if ($namaKonsumen !== '') {
            $notifLabel .= " ({$namaKonsumen})";
        }

        $this->notifikasiService->tambah_notif(
            '3;4;9',
            $notifLabel,
            $actorId,
            null,
            $idKonsumen > 0 ? $idKonsumen : null,
            NotificationEvent::BATAL_BOOKING,
            $idProyek > 0 ? $idProyek : null,
            'list-kavling/batal'
        );

        $suratBatalPath = $updateData['surat_batal'] ?? ($mkdt['surat_batal'] ?? null);

        return [
            'id_mkdt'                => $idMkdt,
            'id_konsumen'            => $idKonsumen > 0 ? $idKonsumen : null,
            'id_proyek'              => $idProyek > 0 ? $idProyek : null,
            'no_nup'                 => $noNup,
            'status_mkdt'            => 'Batal',
            'is_batal'               => 1,
            'perlu_refund'           => $perluRefund,
            'keterangan_batal'       => $keteranganBatal,
            'surat_batal'            => $suratBatalPath,
            'surat_batal_access_url' => ! empty($suratBatalPath)
                ? $this->fileAccessService->accessUrl('mkdt_surat_batal', $idMkdt)
                : null,
        ];
    }

    public function getKavlingOptions(
        int $idProyek,
        ?string $search = null,
        ?int $currentIdKavling = null,
        ?int $lastIdKavling = null,
        ?string $filterHargaJual = null
    ): array {
        if ($idProyek <= 0) {
            return [];
        }

        return $this->nupRepo->getKavlingOptionsForTransfer(
            $idProyek,
            $search,
            $currentIdKavling,
            $lastIdKavling,
            $filterHargaJual
        );
    }

    public function getFormattedKavlingHistory(int $idMkdt = 0, int $idKavling = 0): array
    {
        $rows = $this->nupRepo->getKavlingHistory($idMkdt, $idKavling);
        foreach ($rows as &$row) {
            $histId = (int) ($row['id'] ?? 0);
            $row['file_lampiran_url'] = (! empty($row['file_lampiran']) && $histId > 0)
                ? $this->fileAccessService->accessUrl('mkdt_kavling_history', $histId)
                : null;

            $actionMap = [
                'NUP_BARU'       => 'Input NUP Baru',
                'AKTIFKAN_NUP'   => 'Aktivasi NUP ke Kavling',
                'TARIK_KE_NUP'   => 'Penarikan Konsumen ke NUP',
                'PINDAH_KAVLING' => 'Pindah Kavling',
            ];
            $row['action_label'] = $actionMap[$row['action_type'] ?? ''] ?? ($row['action_type'] ?? '-');
        }
        unset($row);

        return $rows;
    }

    private function cleanNumeric(mixed $value): float
    {
        if ($value === null || $value === '') {
            return 0.0;
        }
        return (float) preg_replace('/[^\d.\-]/', '', str_replace(',', '', (string) $value));
    }
}
