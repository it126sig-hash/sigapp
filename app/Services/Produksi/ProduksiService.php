<?php

namespace App\Services\Produksi;

use App\Exceptions\ServiceException;
use App\Repositories\Keuangan\CashoutSourceRepository;
use App\Repositories\Produksi\ProduksiRepository;
use App\Services\FileAccessService;
use App\Services\FinanceLedgerService;
use App\Services\KonsumenService;
use App\Services\NotifikasiService;
use App\Services\Siteplan\KavlingCatatanService;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\HTTP\Files\UploadedFile;
use RuntimeException;

class ProduksiService
{
    protected ProduksiRepository      $repo;
    protected ProduksiFileService     $fileService;
    protected NotifikasiService       $notifService;
    protected FileAccessService       $fileAccessService;
    protected FinanceLedgerService    $ledgerService;
    protected KonsumenService         $konsumenService;
    protected CashoutSourceRepository $cashoutSourceRepo;
    protected KavlingCatatanService   $kavlingCatatanService;
    protected $db;

    public function __construct(
        ?ProduksiRepository      $repo = null,
        ?ProduksiFileService     $fileService = null,
        ?NotifikasiService       $notifService = null,
        ?FileAccessService       $fileAccessService = null,
        ?FinanceLedgerService    $ledgerService = null,
        ?KonsumenService         $konsumenService = null,
        ?CashoutSourceRepository $cashoutSourceRepo = null,
        ?BaseConnection          $db = null,
        ?KavlingCatatanService   $kavlingCatatanService = null
    ) {
        $this->repo                  = $repo ?? new ProduksiRepository();
        $this->fileService           = $fileService ?? new ProduksiFileService();
        $this->notifService          = $notifService ?? new NotifikasiService();
        $this->fileAccessService     = $fileAccessService ?? new FileAccessService();
        $this->ledgerService         = $ledgerService ?? new FinanceLedgerService();
        $this->konsumenService       = $konsumenService ?? new KonsumenService();
        $this->db                    = $db ?? $cashoutSourceRepo?->getDb() ?? \Config\Database::connect();
        $this->cashoutSourceRepo     = $cashoutSourceRepo ?? new CashoutSourceRepository($this->db);
        $this->kavlingCatatanService = $kavlingCatatanService ?? new KavlingCatatanService(
            null,
            $this->repo,
            null,
            null,
            $this->fileAccessService,
            $this->db
        );
    }

    public function cleanNumeric(mixed $value): float
    {
        if (is_numeric($value)) {
            return (float) $value;
        }
        if (!is_string($value)) {
            return 0.0;
        }
        $cleaned = preg_replace('/[^\d.,-]/', '', $value);
        if (strpos($cleaned, ',') !== false && strpos($cleaned, '.') !== false) {
            if (strrpos($cleaned, ',') > strrpos($cleaned, '.')) {
                $cleaned = str_replace('.', '', $cleaned);
                $cleaned = str_replace(',', '.', $cleaned);
            } else {
                $cleaned = str_replace(',', '', $cleaned);
            }
        } else {
            $cleaned = str_replace(',', '', $cleaned);
        }
        return (float) $cleaned;
    }

    public function save(array $var, array $uploadedFiles, int $userId): array
    {
        $idKavling   = (int) ($var['id_kavling'] ?? 0);
        $idProduksi  = (int) ($var['id_produksi'] ?? 0);
        $oldProduksi = $idProduksi > 0 ? (array) ($this->repo->getProduksiRaw($idProduksi) ?? []) : [];

        $fotoRows = $this->fileService->uploadFotoGroups($uploadedFiles, $var, $idKavling);
        $f = $this->buildProduksiData($var, $userId);
        $historyPayload = $this->buildHistoryPayload($oldProduksi, $f, $var, $fotoRows);

        $notif    = 'Melakukan perubahan pada progres pembangunan = ' . ($var['progres_bangunan'] ?? '') . '%';
        $sumurbor = [
            'sumurbor'            => $var['sumurbor'] ?? null,
            'sumurbor_keterangan' => $var['sumurbor_keterangan'] ?? null,
            'sumurbor_tanggal'    => $var['sumurbor_tanggal'] ?? null,
            'sumurbor_oleh'       => $userId,
        ];

        $this->db->transStart();

        if (!empty($fotoRows)) {
            $this->repo->insertFiles($fotoRows);
        }

        $this->processChecklists($idKavling, $var, $userId);

        if (empty($f['id_produksi'])) {
            $f['add_by']     = $userId;
            $f['edit_by']    = $userId;
            $f['created_at'] = date('Y-m-d H:i:s');

            $idProduksi = $this->repo->insertProduksi($f);
            $this->repo->updateKavling($idKavling, array_merge($sumurbor, [
                'id_produksi'      => $idProduksi,
                'sumurbor_updated' => date('Y-m-d H:i:s'),
            ]));
        } else {
            $f['edit_by']    = $userId;
            $f['updated_at'] = date('Y-m-d H:i:s');

            $this->repo->updateProduksi((int) $f['id_produksi'], $f);
            $this->repo->updateKavling($idKavling, $sumurbor);
        }

        if ($this->repo->hasProduksiChangeHistoryTable() && $this->shouldWriteHistory($historyPayload)) {
            $this->repo->insertProduksiChangeHistory([
                'id_kavling'  => $idKavling,
                'id_produksi' => $idProduksi ?: null,
                'action'      => empty($oldProduksi) ? 'create' : 'update',
                'summary'     => $historyPayload['summary'],
                'old_data'    => json_encode($historyPayload['old_data']),
                'new_data'    => json_encode($historyPayload['new_data']),
                'files'       => json_encode($historyPayload['files']),
                'add_by'      => $userId,
                'created_at'  => date('Y-m-d H:i:s'),
            ]);
        }

        $oldKeterangan = trim((string) ($oldProduksi['keterangan'] ?? ''));
        $newKeterangan = trim((string) ($f['keterangan'] ?? ''));
        if ($idKavling > 0 && $newKeterangan !== '' && $newKeterangan !== $oldKeterangan) {
            $this->kavlingCatatanService->appendFromProduksiSave($idKavling, $newKeterangan, $userId, 'progress');
        }

        $this->db->transComplete();

        if ($this->db->transStatus() === false) {
            return ['success' => false, 'messages' => 'Terjadi Kesalahan'];
        }

        $this->notifService->tambah_notif(
            '7;4;9',
            $notif,
            $userId,
            $idKavling,
            '',
            \App\Enums\NotificationEvent::PROGRESS_PRODUKSI,
            null,
            "siteplan/view?id_kavling=" . $idKavling
        );

        return ['success' => true, 'messages' => 'Successfully updated'];
    }

    public function saveMobileUpload(int $idKavling, ?int $idProduksi, array $files, array $vars, int $userId): array
    {
        if ($idKavling <= 0) {
            return ['success' => false, 'messages' => 'Kavling wajib dipilih'];
        }

        if (!$idProduksi || $idProduksi <= 0) {
            $kavling = $this->repo->getKavlingProduksiById($idKavling);
            $idProduksi = (int) ($kavling->id_produksi ?? 0);
        }

        try {
            $fotoRows = $this->fileService->uploadFotoGroups($files, $vars, $idKavling);
        } catch (\Throwable $e) {
            log_message('error', 'Gagal upload foto produksi mobile: ' . $e->getMessage());
            return ['success' => false, 'messages' => 'Gagal menyiapkan file upload'];
        }

        if (empty($fotoRows)) {
            return ['success' => false, 'messages' => 'Pilih minimal 1 foto untuk diunggah'];
        }

        $this->db->transStart();

        $this->repo->insertFiles($fotoRows);

        if ($this->repo->hasProduksiChangeHistoryTable()) {
            $this->repo->insertProduksiChangeHistory([
                'id_kavling'  => $idKavling,
                'id_produksi' => $idProduksi ?: null,
                'action'      => 'upload_mobile',
                'summary'     => count($fotoRows) . ' file/foto diunggah dari mode mobile',
                'old_data'    => json_encode([]),
                'new_data'    => json_encode([]),
                'files'       => json_encode(array_map(static function (array $row) {
                    return [
                        'kategori'        => $row['kategori'] ?? null,
                        'file_name'       => $row['file_name'] ?? null,
                        'tgl_capture'     => $row['tgl_capture'] ?? null,
                        'file_keterangan' => $row['file_keterangan'] ?? null,
                        'foto_lat'        => $row['foto_lat'] ?? null,
                        'foto_lng'        => $row['foto_lng'] ?? null,
                    ];
                }, $fotoRows)),
                'add_by'      => $userId,
                'created_at'  => date('Y-m-d H:i:s'),
            ]);
        }

        $this->db->transComplete();
        $success = $this->db->transStatus() !== false;

        $returnedFiles = $success ? $this->repo->getFilesByKavling($idKavling) : [];
        $returnedFiles = $this->fileAccessService->addAccessUrlsToRows($returnedFiles, 'file_produksi');

        return [
            'success'  => $success,
            'messages' => $success ? 'Foto berhasil diunggah' : 'Gagal menyimpan foto',
            'files'    => $returnedFiles,
        ];
    }

    public function saveBayarProduksi(int $idKavling, int $idItemProduksi, mixed $nominal, string $tanggalBayar, string $keterangan, int $userId): array
    {
        $cleanNominal = $this->cleanNumeric($nominal);

        if ($idKavling <= 0 || $idItemProduksi <= 0 || trim($tanggalBayar) === '' || $cleanNominal <= 0) {
            return ['success' => false, 'messages' => 'data tidak lengkap'];
        }

        try {
            $this->db->transBegin();

            $idBayarProduksi = $this->repo->insertBayarSingle([
                'id_kavling'       => $idKavling,
                'id_item_produksi' => $idItemProduksi,
                'nominal'          => $cleanNominal,
                'keterangan'       => $keterangan,
                'tanggal_bayar'    => trim($tanggalBayar),
                'add_by'           => $userId,
            ]);

            if (!$idBayarProduksi) {
                throw new RuntimeException('data gagal disimpan');
            }

            // Pengeluaran baru dicatat ke finance_ledger saat Keuangan membuat Cashout (source_type = cashout_alokasi).

            if ($this->db->transStatus() === false) {
                throw new RuntimeException('transaksi gagal');
            }

            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            log_message('error', 'ProduksiService::saveBayarProduksi error: ' . $e->getMessage());

            return ['success' => false, 'messages' => 'data gagal disimpan'];
        }

        return [
            'success'    => true,
            'messages'   => 'data berhasil disimpan',
            'id_kavling' => $idKavling,
            'id'         => (int) $idBayarProduksi,
        ];
    }

    public function deleteBayarProduksi(int $id, int $userId): array
    {
        if ($id <= 0) {
            return ['success' => false, 'messages' => 'data tidak ditemukan'];
        }

        try {
            $this->db->transBegin();

            if ($this->db->tableExists('cashout_source') && $this->cashoutSourceRepo->hasActiveLinks('bayar_produksi', $id)) {
                $this->db->transRollback();

                return [
                    'success'  => false,
                    'messages' => 'Pembayaran produksi sudah ditautkan ke Cashout Keuangan aktif. Void Cashout terkait terlebih dahulu sebelum menghapus.',
                ];
            }

            $idKavling = $this->repo->deleteBayar($id);
            if ($idKavling === null) {
                throw new RuntimeException('data gagal dihapus');
            }

            $this->ledgerService->voidByBayarProduksi($id, $userId);

            if ($this->db->transStatus() === false) {
                throw new RuntimeException('transaksi gagal');
            }

            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            log_message('error', 'ProduksiService::deleteBayarProduksi error: ' . $e->getMessage());

            return ['success' => false, 'messages' => 'data gagal dihapus'];
        }

        return [
            'success'    => true,
            'messages'   => 'data berhasil dihapus',
            'id_kavling' => $idKavling,
        ];
    }

    public function getBayarProduksiData(int $idKavling): array
    {
        if ($idKavling <= 0) {
            return ['success' => false, 'messages' => 'data tidak ditemukan'];
        }

        return [
            'success'             => true,
            'id_kavling'          => $idKavling,
            'konsumen'            => $this->konsumenService->getByIDKavling($idKavling),
            'riwayat_bayar'       => $this->repo->getRiwayatBayarByKavling($idKavling),
            'list_bayar_produksi' => $this->repo->getBayarList($idKavling),
        ];
    }

    public function getDetailByKavling(int $idKavling, ?int $idProduksi): array
    {
        $files   = [];
        $kavling = null;

        if ($idKavling > 0) {
            $kavling = $this->repo->getKavlingProduksiById($idKavling);
            $files   = $this->repo->getFilesByKavling($idKavling);
            $files   = $this->fileAccessService->addAccessUrlsToRows($files, 'file_produksi');
        }

        if (($idProduksi === null || $idProduksi <= 0) && $kavling && !empty($kavling->id_produksi)) {
            $idProduksi = (int) $kavling->id_produksi;
        }

        $cl = $idKavling > 0 ? $this->repo->getChecklistWorkForProduksi($idKavling) : [];

        if ($idProduksi && $idProduksi > 0) {
            $prod = $this->repo->getByIdWithUsers($idProduksi);
            if ($prod) {
                if ($kavling) {
                    $prod->id_kavling          = (int) $kavling->id_kavling;
                    $prod->no_kavling          = $kavling->no_kavling ?? null;
                    $prod->nama_jalan          = $kavling->nama_jalan ?? null;
                    $prod->nama_cluster        = $kavling->nama_cluster ?? null;
                    $prod->no_tipe_rumah       = $kavling->no_tipe_rumah ?? null;
                    $prod->tipe_rumah          = $kavling->tipe_rumah ?? null;
                    $prod->hj_tipe_rumah       = $kavling->hj_tipe_rumah ?? null;
                    $prod->tipe_rumah_aktif    = $kavling->tipe_rumah_aktif ?? ($kavling->tipe_rumah ?? null);
                    $prod->id_gambar_kerja     = $kavling->id_gambar_kerja ?? null;
                    $prod->sumurbor            = $prod->sumurbor ?? $kavling->sumurbor ?? null;
                    $prod->sumurbor_tanggal    = $prod->sumurbor_tanggal ?? $kavling->sumurbor_tanggal ?? null;
                    $prod->sumurbor_keterangan = $prod->sumurbor_keterangan ?? $kavling->sumurbor_keterangan ?? null;
                    $prod->sumurbor_updated    = $prod->sumurbor_updated ?? $kavling->sumurbor_updated ?? null;
                    $prod->sumurbor_oleh_u     = $prod->sumurbor_oleh_u ?? $kavling->sumurbor_oleh_u ?? null;
                }
                $prod->cl    = $cl;
                $prod->files = $files;
                return (array) $prod;
            }
        }

        return [
            'id_kavling'          => $kavling ? (int) $kavling->id_kavling : ($idKavling > 0 ? $idKavling : null),
            'id_produksi'         => $idProduksi && $idProduksi > 0 ? $idProduksi : null,
            'no_kavling'          => $kavling->no_kavling ?? null,
            'nama_jalan'          => $kavling->nama_jalan ?? null,
            'nama_cluster'        => $kavling->nama_cluster ?? null,
            'no_tipe_rumah'       => $kavling->no_tipe_rumah ?? null,
            'tipe_rumah'          => $kavling->tipe_rumah ?? null,
            'hj_tipe_rumah'       => $kavling->hj_tipe_rumah ?? null,
            'tipe_rumah_aktif'    => $kavling->tipe_rumah_aktif ?? ($kavling->tipe_rumah ?? null),
            'id_gambar_kerja'     => $kavling->id_gambar_kerja ?? null,
            'sumurbor'            => $kavling->sumurbor ?? null,
            'sumurbor_tanggal'    => $kavling->sumurbor_tanggal ?? null,
            'sumurbor_keterangan' => $kavling->sumurbor_keterangan ?? null,
            'sumurbor_updated'    => $kavling->sumurbor_updated ?? null,
            'sumurbor_oleh_u'     => $kavling->sumurbor_oleh_u ?? null,
            'cl'                  => $cl,
            'files'               => $files,
        ];
    }

    public function getHistory(int $idKavling, int $limit = 10, int $offset = 0): array
    {
        $limit = max(1, min(50, $limit));
        $offset = max(0, $offset);

        $total = $this->repo->countProduksiChangeHistory($idKavling);
        $history = $this->repo->getProduksiChangeHistory($idKavling, $limit, $offset);

        foreach ($history as $item) {
            $item->old_data = json_decode($item->old_data ?? '{}', true) ?: [];
            $item->new_data = json_decode($item->new_data ?? '{}', true) ?: [];
            $item->files    = json_decode($item->files ?? '[]', true) ?: [];
        }

        return [
            'history'             => $history,
            'history_total'       => $total,
            'history_limit'       => $limit,
            'history_offset'      => $offset,
            'history_next_offset' => $offset + count($history),
            'history_has_more'    => ($offset + count($history)) < $total,
        ];
    }

    public function getKomplainDetail(int $idKavling): array
    {
        if ($idKavling <= 0) {
            return [];
        }

        $komplain = $this->repo->getKomplainWithUsers($idKavling);
        if ($komplain) {
            $komplain->upload_komplain_sales_urls = $this->fileAccessService->pathUrlsFromDelimitedString(
                $komplain->upload_komplain_sales,
                'komplain_sales'
            );
            $komplain->upload_komplain_produksi_urls = $this->fileAccessService->pathUrlsFromDelimitedString(
                $komplain->upload_komplain_produksi,
                'komplain_produksi'
            );
        }

        return ['komplain' => $komplain];
    }

    public function saveKomplainProduksi(array $data, array $uploadedFiles, int $userId): array
    {
        $terimaKomplain    = (int) ($data['terima_komplain'] ?? 0);
        $isSelesaiProduksi = (int) ($data['is_selesai_produksi'] ?? 0);
        $idKavling         = (int) ($data['id_kavling'] ?? 0);
        $idKomplain        = (int) ($data['id_komplain'] ?? 0);

        if ($terimaKomplain !== 1) {
            return ['success' => true, 'messages' => ''];
        }

        // Verify komplain ownership
        $owner = $this->repo->getKavlingOwnerKomplain($idKavling, $idKomplain);
        if (!$owner) {
            return ['success' => false, 'messages' => 'Data komplain tidak ditemukan'];
        }

        $f = [
            'keterangan_ditangani' => $data['keterangan_ditangani'] ?? '',
            'id_komplain'          => $idKomplain,
            'edit_by'              => $userId,
        ];

        if ($isSelesaiProduksi !== 1) {
            if (trim($f['keterangan_ditangani']) === '') {
                return ['success' => false, 'messages' => 'Keterangan harus diisi'];
            }

            $f['ditangani_oleh'] = $userId;
            $f['ditangani_tgl']  = date('Y-m-d');

            $this->db->transStart();
            $this->repo->updateKomplain($idKomplain, $f);
            $this->repo->updateKavling($idKavling, ['status_komplain' => 2]);
            $this->db->transComplete();

            $success = $this->db->transStatus() !== false;
            return [
                'success'  => $success,
                'messages' => $success ? 'Successfully updated' : 'Terjadi kesalahan',
            ];
        }

        $f['selesai_keterangan_produksi'] = trim((string) ($data['selesai_keterangan_produksi'] ?? ''));
        $f['is_selesai_produksi']         = 1;

        if ($f['selesai_keterangan_produksi'] === '') {
            return ['success' => false, 'messages' => 'Keterangan harus diisi'];
        }

        $imgFiles = $uploadedFiles['upload_komplain_produksi'] ?? [];
        if (!is_array($imgFiles)) {
            $imgFiles = [$imgFiles];
        }

        $uploadPaths = '';
        $lok = 'uploads/komplain_produksi/' . date('Ymd') . '/';
        foreach ($imgFiles as $img) {
            if ($img instanceof UploadedFile && $img->isValid() && !$img->hasMoved()) {
                $name = $img->getRandomName();
                $uploadPaths .= $lok . $name . ';';
                $this->fileAccessService->storeAs($img, $lok, $name);
            }
        }

        if ($uploadPaths === '') {
            return ['success' => false, 'messages' => 'File bukti selesai komplain harus diunggah'];
        }

        $f['upload_komplain_produksi'] = $uploadPaths;
        $f['selesai_oleh_produksi']    = $userId;
        $f['selesai_tgl_produksi']     = date('Y-m-d');

        $this->db->transStart();
        $this->repo->updateKomplain($idKomplain, $f);
        $this->repo->updateKavling($idKavling, ['status_komplain' => 3]);
        $this->db->transComplete();

        $success = $this->db->transStatus() !== false;
        return [
            'success'  => $success,
            'messages' => $success ? 'Successfully updated' : 'Terjadi kesalahan',
        ];
    }

    public function saveKomplainSales(array $data, array $uploadedFiles, int $userId): array
    {
        $idKavling       = (int) ($data['id_kavling'] ?? 0);
        $isSelesaiSales  = (int) ($data['is_selesai_sales'] ?? 0);
        $idKomplain      = (int) ($data['id_komplain'] ?? 0);

        $f = [
            'id_komplain' => $idKomplain,
            'edit_by'     => $userId,
        ];

        if ($isSelesaiSales === 1) {
            $f['selesai_keterangan_sales'] = trim((string) ($data['selesai_keterangan_sales'] ?? ''));
            if ($f['selesai_keterangan_sales'] === '') {
                return ['success' => false, 'messages' => 'Keterangan harus diisi'];
            }

            $f['is_selesai_sales']    = 1;
            $f['selesai_oleh_sales']  = $userId;
            $f['selesai_tgl_sales']   = date('Y-m-d');

            $this->db->transStart();
            $this->repo->updateKomplain($idKomplain, $f);
            $this->repo->updateKavling($idKavling, ['status_komplain' => 4]);
            $this->db->transComplete();

            $success = $this->db->transStatus() !== false;
            return [
                'success'  => $success,
                'messages' => $success ? 'Successfully updated' : 'Terjadi kesalahan',
            ];
        }

        $f['keterangan_komplain'] = trim((string) ($data['keterangan_komplain'] ?? ''));
        if ($f['keterangan_komplain'] === '') {
            return ['success' => false, 'messages' => 'Keterangan harus diisi'];
        }

        $imgFiles = $uploadedFiles['upload_komplain_sales'] ?? [];
        if (!is_array($imgFiles)) {
            $imgFiles = [$imgFiles];
        }

        $uploadPaths = '';
        $lok = 'uploads/komplain_sales/' . date('Ymd') . '/';
        foreach ($imgFiles as $img) {
            if ($img instanceof UploadedFile && $img->isValid() && !$img->hasMoved()) {
                $name = $img->getRandomName();
                $uploadPaths .= $lok . $name . ';';
                $this->fileAccessService->storeAs($img, $lok, $name);
            }
        }

        if ($idKomplain <= 0) {
            if ($uploadPaths === '') {
                return ['success' => false, 'messages' => 'File komplain harus diunggah'];
            }

            $f['komplain_oleh']          = $userId;
            $f['komplain_tgl']           = date('Y-m-d');
            $f['add_by']                 = $userId;
            $f['upload_komplain_sales']  = $uploadPaths;

            $this->db->transStart();
            $insertedId = $this->repo->insertKomplain($f);
            $this->repo->updateKavling($idKavling, [
                'id_komplain'     => $insertedId,
                'status_komplain' => 1,
            ]);
            $this->db->transComplete();

            $success = $this->db->transStatus() !== false;
            return [
                'success'  => $success,
                'messages' => $success ? 'Successfully updated' : 'Terjadi kesalahan',
            ];
        }

        if ($uploadPaths !== '') {
            $f['upload_komplain_sales'] = $uploadPaths;
        }

        $this->db->transStart();
        $this->repo->updateKomplain($idKomplain, $f);
        $this->repo->updateKavling($idKavling, ['status_komplain' => 1]);
        $this->db->transComplete();

        $success = $this->db->transStatus() !== false;
        return [
            'success'  => $success,
            'messages' => $success ? 'Successfully updated' : 'Terjadi kesalahan',
        ];
    }

    public function batalkanKomplain(int $idKavling, ?int $idKomplain): array
    {
        if ($idKavling <= 0) {
            return ['success' => false, 'messages' => 'terjadi kesalahan'];
        }

        $this->db->transStart();
        $this->repo->updateKavling($idKavling, ['id_komplain' => null]);
        if ($idKomplain && $idKomplain > 0) {
            $this->repo->deleteKomplain($idKomplain);
        }
        $this->db->transComplete();

        $success = $this->db->transStatus() !== false;
        return [
            'success'  => $success,
            'messages' => $success ? 'Komplain berhasil dibatalkan' : 'terjadi kesalahan',
        ];
    }

    public function getSerahTerimaDetail(int $idKavling): array
    {
        if ($idKavling <= 0) {
            return [];
        }

        return ['serah_terima' => $this->repo->getSerahTerimaByKavling($idKavling)];
    }

    public function saveSerahTerima(array $data, int $userId): array
    {
        $idKavling = (int) ($data['id_kavling'] ?? 0);
        $idSt      = (int) ($data['id_serah_terima'] ?? 0);

        $f = [
            'is_serah_terima'        => !empty($data['is_serah_terima']) ? 1 : 0,
            'serah_terima_oleh'      => trim((string) ($data['serah_terima_oleh'] ?? '')),
            'serah_terima_ke'        => trim((string) ($data['serah_terima_ke'] ?? '')),
            'serah_terima_tgl'       => trim((string) ($data['serah_terima_tgl'] ?? '')),
            'serah_terima_keterangan'=> (string) ($data['serah_terima_keterangan'] ?? ''),
            'edit_by'                => $userId,
        ];

        if ($f['serah_terima_oleh'] === '' || $f['serah_terima_ke'] === '' || $f['serah_terima_tgl'] === '') {
            return ['success' => false, 'messages' => 'Data serah terima tidak lengkap'];
        }

        $this->db->transStart();

        if ($idSt <= 0) {
            $f['add_by'] = $userId;
            $newStId = $this->repo->insertSerahTerima($f);
            $this->repo->updateKavling($idKavling, [
                'is_serah_terima' => $f['is_serah_terima'],
                'id_serah_terima' => $newStId,
            ]);
        } else {
            $this->repo->updateSerahTerima($idSt, $f);
            $this->repo->updateKavling($idKavling, [
                'is_serah_terima' => $f['is_serah_terima'],
                'id_serah_terima' => $idSt,
            ]);
        }

        $this->db->transComplete();
        $success = $this->db->transStatus() !== false;

        return [
            'success'  => $success,
            'messages' => $success ? 'Successfully updated' : 'Terjadi kesalahan',
        ];
    }

    public function getChecklistSalesDetail(int $idKavling): array
    {
        if ($idKavling <= 0) {
            return [];
        }

        return [
            'kav' => $this->repo->getKavlingCheckStatus($idKavling),
            'cl'  => $this->repo->getChecklistWorkWithUsers($idKavling),
        ];
    }

    public function saveChecklistSales(int $idKavling, mixed $isChecked, array $postVars, int $userId): array
    {
        if ($idKavling <= 0) {
            return ['success' => false, 'messages' => 'Kavling tidak valid'];
        }

        $sub = $this->repo->getAllSubitemIds();
        $existingCw = $this->repo->getChecklistWorkByKavling($idKavling);
        $existingMap = [];
        foreach ($existingCw as $row) {
            $existingMap[$row->id_subitem] = true;
        }

        $this->db->transStart();

        foreach ($sub as $s) {
            $hct = isset($postVars['hasil_cek_t_s'][$s->id_subitem]) ? 1 : 0;
            $hcf = isset($postVars['hasil_cek_f_s'][$s->id_subitem]) ? 1 : 0;
            $hcv = isset($postVars['hasil_cek_v_s'][$s->id_subitem]) ? 1 : 0;
            $kcp = $postVars['keterangan_cek_sales'][$s->id_subitem] ?? null;

            if ($hct !== 0 || $hcf !== 0 || $hcv !== 0 || $kcp !== null) {
                $f2 = [
                    'sales_cek'            => $userId,
                    'sales_cek_tgl'        => date('Y-m-d'),
                    'keterangan_cek_sales' => $kcp,
                    'hasil_cek_t_s'        => $hct,
                    'hasil_cek_f_s'        => $hcf,
                    'hasil_cek_v_s'        => $hcv,
                ];

                $this->repo->upsertChecklistWork($idKavling, (int) $s->id_subitem, $f2);
            }
        }

        $this->repo->updateKavling($idKavling, ['is_checked' => $isChecked]);

        $this->db->transComplete();
        $success = $this->db->transStatus() !== false;

        return [
            'success'  => $success,
            'messages' => $success ? 'Successfully updated' : 'Terjadi Kesalahan',
        ];
    }

    public function deleteFoto(int $id, int $userId): array
    {
        if ($id <= 0) {
            return [
                'success'  => false,
                'code'     => 400,
                'messages' => 'ID file tidak valid',
            ];
        }

        $file = $this->repo->getFileById($id);
        if (!$file) {
            return [
                'success'  => false,
                'code'     => 404,
                'messages' => 'File tidak ditemukan',
            ];
        }

        if (!$this->fileService->moveFotoToTrash($file)) {
            return [
                'success'  => false,
                'code'     => 500,
                'messages' => 'Terjadi kesalahan saat memindahkan file ke folder trash',
            ];
        }

        $this->db->transStart();
        $deleted = $this->repo->deleteFileById($id);
        if ($deleted && $this->repo->hasProduksiChangeHistoryTable()) {
            $this->repo->insertProduksiChangeHistory([
                'id_kavling'  => (int) $file->id_kavling,
                'id_produksi' => null,
                'action'      => 'delete_file',
                'summary'     => 'File/foto produksi dihapus',
                'old_data'    => null,
                'new_data'    => null,
                'files'       => json_encode([[
                    'kategori'        => $file->kategori ?? null,
                    'file_name'       => $file->file_name ?? null,
                    'file_keterangan' => $file->file_keterangan ?? null,
                ]]),
                'add_by'      => $userId,
                'created_at'  => date('Y-m-d H:i:s'),
            ]);
        }
        $this->db->transComplete();

        if (!$deleted || $this->db->transStatus() === false) {
            return [
                'success'  => false,
                'code'     => 500,
                'messages' => 'Terjadi kesalahan saat menghapus data file dari database',
            ];
        }

        return [
            'success'  => true,
            'code'     => 200,
            'messages' => 'File berhasil dihapus',
            'data'     => [
                'id'         => $id,
                'id_kavling' => (int) ($file->id_kavling ?? 0),
            ],
        ];
    }

    public function getJalanListForProduksi(int $idProyek): array
    {
        if ($idProyek <= 0) {
            return [];
        }

        $rows = $this->repo->getJalanListForProduksi($idProyek);
        $othersIds = [];
        foreach ($rows as $row) {
            $id = (int) ($row->id ?? 0);
            if ($id > 0) {
                $othersIds[] = $id;
            }
        }

        $segmentsMap = $othersIds !== []
            ? $this->repo->getJalanSegmentsByOthersIds($othersIds)
            : [];

        foreach ($rows as $row) {
            $id = (int) ($row->id ?? 0);
            $row->segments = $id > 0 ? ($segmentsMap[$id] ?? []) : [];
        }

        return $rows;
    }

    public function getJalanSegments(int $idOthers): array
    {
        $jalan = $this->assertJalanOther($idOthers);
        $segments = $this->repo->getJalanSegmentsByOthersId($idOthers);
        $jalan->segments = $segments;

        $history = $this->enrichJalanHistoryFotos(
            $this->repo->getJalanProgressHistory($idOthers, null, 50, 0)
        );

        return [
            'jalan'    => $jalan,
            'segments' => $segments,
            'history'  => $history,
        ];
    }

    public function saveJalanSegment(array $postVars, array $uploadedFiles, int $userId): array
    {
        $idOthers = (int) ($postVars['id_others'] ?? 0);
        $jalan = $this->assertJalanOther($idOthers);

        if (!$this->repo->hasJalanSegmenTable() || !$this->repo->hasJalanProgressHistoryTable()) {
            throw new ServiceException('Tabel segmen atau history progres jalan belum tersedia. Jalankan migration terlebih dahulu.', 500);
        }

        $idSegmen = (int) ($postVars['id_segmen'] ?? $postVars['id'] ?? 0);
        if ($idSegmen > 0) {
            $existingSegment = $this->repo->getJalanSegmentById($idSegmen);
            if (!$existingSegment || (int) ($existingSegment->id_others ?? 0) !== $idOthers) {
                throw new ServiceException('Data segmen jalan tidak ditemukan.', 404);
            }
        }

        $errors     = [];
        $titikAwal  = $this->parseStrictInt($postVars['titik_awal'] ?? null);
        $titikAkhir = $this->parseStrictInt($postVars['titik_akhir'] ?? null);
        $progresRaw = array_key_exists('progres', $postVars)
            ? $postVars['progres']
            : ($postVars['f_progres_jalan'] ?? null);
        $progres    = $this->parseStrictInt($progresRaw);

        if ($titikAwal === null || $titikAwal < 0 || $titikAwal > 100) {
            $errors['titik_awal'] = 'Titik awal harus berupa bilangan bulat antara 0 sampai 100.';
        }

        if ($titikAkhir === null || $titikAkhir < 0 || $titikAkhir > 100) {
            $errors['titik_akhir'] = 'Titik akhir harus berupa bilangan bulat antara 0 sampai 100.';
        }

        if ($titikAwal !== null && $titikAkhir !== null && !isset($errors['titik_awal'], $errors['titik_akhir']) && $titikAwal >= $titikAkhir) {
            $errors['titik_akhir'] = 'Titik akhir harus lebih besar dari titik awal (0 <= titik_awal < titik_akhir <= 100).';
        }

        if ($progres === null || $progres < 0 || $progres > 100) {
            $errors['progres'] = 'Progres segmen harus berupa bilangan bulat antara 0 sampai 100.';
        }

        $jenisPekerjaanRaw = trim((string) ($postVars['jenis_pekerjaan'] ?? ''));
        $jenisPekerjaan    = $jenisPekerjaanRaw !== '' ? $jenisPekerjaanRaw : 'Basecourse';
        if (mb_strlen($jenisPekerjaan) > 50) {
            $errors['jenis_pekerjaan'] = 'Jenis pekerjaan maksimal 50 karakter.';
        }

        $namaSegmenRaw = trim((string) ($postVars['nama_segmen'] ?? ''));
        if ($namaSegmenRaw !== '' && mb_strlen($namaSegmenRaw) > 120) {
            $errors['nama_segmen'] = 'Nama segmen maksimal 120 karakter.';
        }

        $produksiLuas = $postVars['produksi_luas'] ?? $postVars['f_produksi_luas'] ?? null;
        $produksiLuas = $produksiLuas !== null ? trim((string) $produksiLuas) : null;
        if ($produksiLuas === '') {
            $produksiLuas = null;
        }
        if ($produksiLuas !== null && mb_strlen($produksiLuas) > 100) {
            $errors['produksi_luas'] = 'Luas produksi maksimal 100 karakter.';
        }

        if ($errors !== []) {
            throw new ServiceException('Validasi segmen jalan gagal.', 422, $errors);
        }

        $namaSegmen = $namaSegmenRaw !== ''
            ? $namaSegmenRaw
            : sprintf('Segmen %d%% - %d%%', $titikAwal, $titikAkhir);
        if (mb_strlen($namaSegmen) > 120) {
            throw new ServiceException('Validasi segmen jalan gagal.', 422, [
                'nama_segmen' => 'Nama segmen maksimal 120 karakter.',
            ]);
        }

        $overlaps = $this->repo->findOverlappingJalanSegments(
            $idOthers,
            $titikAwal,
            $titikAkhir,
            $idSegmen > 0 ? $idSegmen : null
        );
        if ($overlaps !== []) {
            $conflict      = $overlaps[0];
            $conflictName  = (string) ($conflict->nama_segmen ?? 'Segmen lain');
            $conflictRange = (int) ($conflict->titik_awal ?? 0) . '% - ' . (int) ($conflict->titik_akhir ?? 0) . '%';
            $conflictMsg   = sprintf(
                'Rentang segmen (%d%% - %d%%) bertabrakan dengan %s (%s).',
                $titikAwal,
                $titikAkhir,
                $conflictName,
                $conflictRange
            );
            throw new ServiceException($conflictMsg, 422, [
                'titik_awal'  => $conflictMsg,
                'titik_akhir' => $conflictMsg,
            ]);
        }

        $keterangan = $postVars['keterangan'] ?? $postVars['produksi_keterangan'] ?? $postVars['f_produksi_keterangan'] ?? null;
        $keterangan = $keterangan !== null ? trim((string) $keterangan) : null;
        if ($keterangan === '') {
            $keterangan = null;
        }

        $foto = $this->uploadJalanProgressFotos($uploadedFiles);
        $now  = date('Y-m-d H:i:s');

        $segmentPayload = [
            'id_others'       => $idOthers,
            'nama_segmen'     => $namaSegmen,
            'titik_awal'      => $titikAwal,
            'titik_akhir'     => $titikAkhir,
            'progres'         => $progres,
            'jenis_pekerjaan' => $jenisPekerjaan,
            'produksi_luas'   => $produksiLuas,
            'keterangan'      => $keterangan,
            'edit_by'         => $userId > 0 ? $userId : null,
            'updated_at'      => $now,
        ];

        $this->db->transStart();
        try {
            if ($idSegmen > 0) {
                $updated = $this->repo->updateJalanSegment($idSegmen, $segmentPayload);
                if (!$updated) {
                    throw new ServiceException('Gagal memperbarui segmen jalan.', 500);
                }
                $savedSegmentId = $idSegmen;
            } else {
                $segmentPayload['add_by']     = $userId > 0 ? $userId : null;
                $segmentPayload['created_at'] = $now;
                $savedSegmentId = $this->repo->insertJalanSegment($segmentPayload);
                if ($savedSegmentId <= 0) {
                    throw new ServiceException('Gagal menyimpan segmen jalan.', 500);
                }
            }

            $historyInserted = $this->repo->insertJalanProgressHistory([
                'id_others'       => $idOthers,
                'id_segmen'       => $savedSegmentId,
                'titik_awal'      => $titikAwal,
                'titik_akhir'     => $titikAkhir,
                'jenis_pekerjaan' => $jenisPekerjaan,
                'progres'         => $progres,
                'produksi_luas'   => $produksiLuas,
                'keterangan'      => $keterangan,
                'foto'            => $foto,
                'add_by'          => $userId > 0 ? $userId : null,
                'created_at'      => $now,
            ]);
            if (!$historyInserted) {
                throw new ServiceException('Gagal mencatat riwayat progres segmen jalan.', 500);
            }

            $progresTotal = $this->repo->recalculateOthersProgres($idOthers, $userId);
            $this->db->transComplete();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }

        if ($this->db->transStatus() === false) {
            throw new ServiceException('Gagal menyimpan progres segmen jalan.', 500);
        }

        $updatedJalan = $this->repo->getJalanOtherDetail($idOthers) ?? $jalan;
        $segments     = $this->repo->getJalanSegmentsByOthersId($idOthers);
        $savedSegment = $this->repo->getJalanSegmentById($savedSegmentId);
        $updatedJalan->segments = $segments;
        $history = $this->enrichJalanHistoryFotos(
            $this->repo->getJalanProgressHistory($idOthers, null, 50, 0)
        );

        return [
            'jalan'         => $updatedJalan,
            'segment'       => $savedSegment,
            'segments'      => $segments,
            'history'       => $history,
            'progres_total' => $progresTotal,
        ];
    }

    public function deleteJalanSegment(int $idSegmen, int $userId): array
    {
        $segment = $this->repo->getJalanSegmentById($idSegmen);
        if (!$segment) {
            throw new ServiceException('Data segmen jalan tidak ditemukan.', 404);
        }

        $idOthers = (int) ($segment->id_others ?? 0);

        $this->db->transStart();
        try {
            $deleted = $this->repo->softDeleteJalanSegment($idSegmen, $userId);
            if (!$deleted) {
                throw new ServiceException('Gagal menghapus segmen jalan.', 500);
            }

            $progresTotal = $this->repo->recalculateOthersProgres($idOthers, $userId);
            $this->db->transComplete();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }

        if ($this->db->transStatus() === false) {
            throw new ServiceException('Gagal menghapus segmen jalan.', 500);
        }

        $segments = $this->repo->getJalanSegmentsByOthersId($idOthers);

        return [
            'deleted_id'    => $idSegmen,
            'id_others'     => $idOthers,
            'progres_total' => $progresTotal,
            'segments'      => $segments,
        ];
    }

    /**
     * @deprecated Penambahan jalan manual oleh Produksi sudah dinonaktifkan; gunakan segmen progres pada jalan Planning.
     */
    public function addJalan(array $postVars, int $userId): array
    {
        $idJalan = (int) ($postVars['id_jalan'] ?? 0);
        $points  = trim((string) ($postVars['points'] ?? ''));
        $pointList = array_filter(array_map('trim', explode(',', $points)), static fn ($p) => $p !== '');

        if ($idJalan <= 0) {
            return ['success' => false, 'messages' => 'Blok/Jalan harus diisi'];
        }

        if (count($pointList) < 6 || count($pointList) % 2 !== 0) {
            return ['success' => false, 'messages' => 'Seleksi manual minimal 3 titik'];
        }

        $progres = $postVars['f_progres_jalan'] ?? null;
        $progres = ($progres === null || $progres === '') ? 0 : max(0, min(100, (int) $progres));

        $now = date('Y-m-d H:i:s');
        $fields = [
            'id_jalan'             => $idJalan,
            'tipe'                 => 'jalan',
            'scope'                => 'produksi',
            'points'               => implode(',', $pointList),
            'progres'              => $progres,
            'produksi_luas'        => $postVars['f_produksi_luas'] ?? null,
            'produksi_keterangan'  => $postVars['f_produksi_keterangan'] ?? null,
            'produksi_add_by'      => $userId,
            'produksi_created_at'  => $now,
            'produksi_edit_by'     => $userId,
            'produksi_updated_at'  => $now,
        ];

        $success = $this->repo->createOther($fields);

        return [
            'success'  => $success,
            'messages' => $success ? 'Jalan produksi berhasil ditambahkan' : 'Jalan produksi gagal ditambahkan',
        ];
    }

    public function editOthers(int $id, array $postVars, array $uploadedFiles, int $userId): array
    {
        $other = $this->repo->getOtherById($id);
        if (!$other) {
            return ['success' => false, 'messages' => 'Data jalan tidak ditemukan'];
        }

        $progres = $postVars['f_progres_jalan'] ?? null;
        $progres = ($progres === null || $progres === '') ? 0 : max(0, min(100, (int) $progres));
        $now     = date('Y-m-d H:i:s');
        $foto    = '';
        $isJalan = ($other->tipe ?? '') === 'jalan';

        if ($isJalan && !$this->repo->hasJalanProgressHistoryTable()) {
            return ['success' => false, 'messages' => 'Tabel history progres jalan belum tersedia. Jalankan migration terlebih dahulu.'];
        }

        if ($isJalan) {
            try {
                $foto = $this->uploadJalanProgressFotos($uploadedFiles);
            } catch (ServiceException $e) {
                return ['success' => false, 'messages' => $e->getMessage()];
            }
        }

        $fields = [
            'progres'             => $progres,
            'produksi_luas'       => $postVars['f_produksi_luas'] ?? null,
            'produksi_keterangan' => $postVars['f_produksi_keterangan'] ?? null,
            'produksi_edit_by'    => $userId,
            'produksi_updated_at' => $now,
        ];

        $points = $postVars['points'] ?? null;
        if ($points !== null && $points !== '') {
            $fields['points'] = $points;
        }

        $this->db->transStart();
        $this->repo->updateOthers($id, $fields);

        if ($isJalan) {
            $historyPayload = [
                'id_others'       => $id,
                'progres'         => $progres,
                'produksi_luas'   => $fields['produksi_luas'],
                'keterangan'      => $fields['produksi_keterangan'],
                'foto'            => $foto,
                'add_by'          => $userId,
                'created_at'      => $now,
            ];

            if ($this->db->fieldExists('jenis_pekerjaan', 'produksi_jalan_progress_history')) {
                $jenisPekerjaan = trim((string) ($postVars['slf_jenis'] ?? $postVars['jenis_pekerjaan'] ?? ''));
                $historyPayload['jenis_pekerjaan'] = $jenisPekerjaan !== '' ? mb_substr($jenisPekerjaan, 0, 50) : null;
            }

            $this->repo->insertJalanProgressHistory($historyPayload);
        }

        $this->db->transComplete();
        $success = $this->db->transStatus() !== false;

        return [
            'success'  => $success,
            'messages' => $success ? 'Data berhasil diperbaharui' : 'Data gagal diperbaharui!',
        ];
    }

    private function assertJalanOther(int $idOthers): object
    {
        if ($idOthers <= 0) {
            throw new ServiceException('Data jalan tidak ditemukan.', 404);
        }

        $jalan = $this->repo->getJalanOtherDetail($idOthers);
        if (!$jalan || strtolower((string) ($jalan->tipe ?? '')) !== 'jalan') {
            throw new ServiceException('Data jalan tidak ditemukan.', 404);
        }

        return $jalan;
    }

    private function parseStrictInt(mixed $value): ?int
    {
        if (is_bool($value) || $value === null) {
            return null;
        }

        if (is_int($value)) {
            return $value;
        }

        if (is_string($value)) {
            $trimmed = trim($value);
            if ($trimmed === '' || !preg_match('/^-?\d+$/', $trimmed)) {
                return null;
            }

            return (int) $trimmed;
        }

        return null;
    }

    private function enrichJalanHistoryFotos(array $history): array
    {
        foreach ($history as $item) {
            $item->foto_urls = $this->fileAccessService->pathUrlsFromDelimitedString(
                $item->foto ?? '',
                'produksi_jalan_progress'
            );
        }

        return $history;
    }

    private function uploadJalanProgressFotos(array $uploadedFiles): string
    {
        $files = $uploadedFiles['produksi_jalan_foto'] ?? [];
        if (!is_array($files)) {
            $files = [$files];
        }

        $paths       = [];
        $allowedMime = ['image/jpg', 'image/jpeg', 'image/gif', 'image/png', 'image/webp'];

        foreach ($files as $img) {
            if (!$img instanceof UploadedFile || $img->getError() === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            if (!$img->isValid()) {
                throw new ServiceException('Foto kondisi jalan tidak valid', 422, [
                    'produksi_jalan_foto' => 'Foto kondisi jalan tidak valid',
                ]);
            }
            if (!in_array($img->getMimeType(), $allowedMime, true)) {
                throw new ServiceException('Foto kondisi jalan harus berupa gambar', 422, [
                    'produksi_jalan_foto' => 'Foto kondisi jalan harus berupa gambar',
                ]);
            }
            if ($img->getSize() > 12000 * 1024) {
                throw new ServiceException('Ukuran foto kondisi jalan maksimal 12MB', 422, [
                    'produksi_jalan_foto' => 'Ukuran foto kondisi jalan maksimal 12MB',
                ]);
            }

            $paths[] = $this->fileAccessService->storeAs(
                $img,
                'uploads/produksi_jalan_progress/' . date('Ymd') . '/',
                $img->getRandomName()
            );
        }

        $foto = implode(';', $paths);

        return $foto !== '' ? $foto . ';' : '';
    }

    public function saveSlf(array $postVars, int $userId): bool
    {
        $idKavling = is_array($postVars['id_kavling'] ?? null)
            ? implode(',', $postVars['id_kavling'])
            : (string) ($postVars['id_kavling'] ?? '');

        $data = [
            'no_slf'                       => $postVars['no_slf'] ?? null,
            'tanggal_slf'                  => $postVars['tanggal_slf'] ?? $postVars['tgl_slf'] ?? null,
            'penanggungjawab'              => $postVars['penanggungjawab'] ?? null,
            'id_proyek'                    => $postVars['id_proyek'] ?? null,
            'fungsi_utama'                 => $postVars['fungsi_utama'] ?? null,
            'fungsi_tambahan'              => $postVars['fungsi_tambahan'] ?? null,
            'jenis_bangunan'               => $postVars['jenis_bangunan'] ?? null,
            'nama_bangunan'                => $postVars['nama_bangunan'] ?? null,
            'nomor_pendaftaran_bangunan'   => $postVars['nomor_pendaftaran_bangunan'] ?? null,
            'penerbitan_slf_no'            => $postVars['penerbitan_slf_no'] ?? null,
            'penerbitan_slf_tgl'           => $postVars['penerbitan_slf_tgl'] ?? null,
            'perpanjangan_slf_no'          => $postVars['perpanjangan_slf_no'] ?? null,
            'perpanjangan_slf_tgl'         => $postVars['perpanjangan_slf_tgl'] ?? null,
            'perpanjangan_slf_ke'          => $postVars['perpanjangan_slf_ke'] ?? null,
            'persyaratan_administrasi'     => $postVars['persyaratan_administrasi'] ?? null,
            'persyaratan_fungsi_bangunan'  => $postVars['persyaratan_fungsi_bangunan'] ?? $postVars['fungsi_bangunan'] ?? null,
            'persyaratan_peruntukan'       => $postVars['persyaratan_peruntukan'] ?? $postVars['fungsi_peruntukan'] ?? null,
            'persyaratan_tata_bangunan'    => $postVars['persyaratan_tata_bangunan'] ?? $postVars['fungsi_tata_bangunan'] ?? null,
            'persyaratan_kelaikan'         => $postVars['persyaratan_kelaikan'] ?? null,
            'id_kavling'                   => $idKavling,
            'created_at'                   => date('Y-m-d H:i:s'),
            'add_by'                       => $userId,
        ];

        return $this->repo->insertSlf($data);
    }

    public function deleteSlf(int $id): bool
    {
        return $this->repo->deleteSlfById($id);
    }

    protected function buildProduksiData(array $var, int $userId): array
    {
        $f = [];

        foreach ([
            'id_produksi', 'st_0', 'st_25', 'st_50', 'st_75', 'st_100',
            'bp', 'slo', 'lpa', 'lpa_tanggal', 'st_jalan', 'st_saluran', 'st_air',
            'air_jenis', 'listrik_jenis', 'progres_bangunan',
            'listrik_pln', 'listrik_disediakan_no', 'listrik_disediakan_tanggal',
            'air_deskripsi_unit', 'air_pdam_no',
        ] as $field) {
            $f[$field] = $var[$field] ?? null;
        }

        $f['keterangan'] = $var['produksi_keterangan'] ?? null;

        $tglBangun     = $var['tanggal_pembangunan'] ?? '';
        $tglBangunOld  = $var['tanggal_pembangunan_old'] ?? '';
        $tglRencana    = $var['tanggal_rencana_selesai_pembangunan'] ?? '';
        $tglRencanaOld = $var['tanggal_rencana_selesai_pembangunan_old'] ?? '';
        $tglSelesai    = $var['tanggal_selesai_pembangunan'] ?? '';
        $tglSelesaiOld = $var['tanggal_selesai_pembangunan_old'] ?? '';

        if (($tglBangun && $tglBangunOld === '') || ($tglRencana && $tglRencanaOld === '')) {
            $f['tanggal_pembangunan_oleh'] = $userId;
            $f['tanggal_pembangunan_pada'] = date('Y-m-d H:i:s');
        } elseif (($tglBangunOld !== '' && $tglBangun !== $tglBangunOld) || ($tglRencanaOld !== '' && $tglRencana !== $tglRencanaOld)) {
            $f['tanggal_pembangunan_diubah_oleh'] = $userId;
            $f['tanggal_pembangunan_diubah_pada'] = date('Y-m-d H:i:s');
        }

        if ($tglSelesai && $tglSelesaiOld === '') {
            $f['tanggal_selesai_pembangunan_oleh'] = $userId;
            $f['tanggal_selesai_pembangunan_pada'] = date('Y-m-d H:i:s');
        } elseif ($tglSelesaiOld !== '' && $tglSelesai !== $tglSelesaiOld) {
            $f['tanggal_selesai_pembangunan_diubah_oleh'] = $userId;
            $f['tanggal_selesai_pembangunan_diubah_pada'] = date('Y-m-d H:i:s');
        }

        if ($tglBangun)  $f['tanggal_pembangunan'] = $tglBangun;
        if ($tglSelesai) $f['tanggal_selesai_pembangunan'] = $tglSelesai ?: null;
        if ($tglRencana) $f['tanggal_rencana_selesai_pembangunan'] = $tglRencana;

        return $f;
    }

    protected function processChecklists(int $idKavling, array $var, int $userId): void
    {
        $subitems = $this->repo->getAllSubitemIds();

        foreach ($subitems as $s) {
            $hct = isset($var['hasil_cek_t'][$s->id_subitem]) ? 1 : 0;
            $hcf = isset($var['hasil_cek_f'][$s->id_subitem]) ? 1 : 0;
            $hcv = isset($var['hasil_cek_v'][$s->id_subitem]) ? 1 : 0;

            if ($hct === 0 && $hcf === 0 && $hcv === 0) {
                continue;
            }

            $row = [
                'produksi_cek'            => $userId,
                'produksi_cek_tgl'        => date('Y-m-d'),
                'keterangan_cek_produksi' => $var['keterangan_cek_produksi'][$s->id_subitem] ?? null,
                'hasil_cek_t'             => $hct,
                'hasil_cek_f'             => $hcf,
                'hasil_cek_v'             => $hcv,
            ];

            $this->repo->upsertChecklistWork($idKavling, (int) $s->id_subitem, $row);
        }
    }

    protected function buildHistoryPayload(array $oldProduksi, array $newProduksi, array $var, array $fotoRows): array
    {
        $watchedFields = [
            'progres_bangunan',
            'st_0',
            'st_25',
            'st_50',
            'st_75',
            'st_100',
            'slo',
            'bp',
            'lpa',
            'lpa_tanggal',
            'st_jalan',
            'st_saluran',
            'st_air',
            'air_jenis',
            'listrik_jenis',
            'listrik_pln',
            'listrik_disediakan_no',
            'listrik_disediakan_tanggal',
            'air_deskripsi_unit',
            'air_pdam_no',
            'keterangan',
            'tanggal_pembangunan',
            'tanggal_rencana_selesai_pembangunan',
            'tanggal_selesai_pembangunan',
        ];

        $oldData = [];
        $newData = [];
        foreach ($watchedFields as $field) {
            $oldValue = $oldProduksi[$field] ?? null;
            $newValue = $newProduksi[$field] ?? null;
            if ((string) $oldValue !== (string) $newValue) {
                $oldData[$field] = $oldValue;
                $newData[$field] = $newValue;
            }
        }

        $fileSummary = array_map(static function (array $row) {
            return [
                'kategori'        => $row['kategori'] ?? null,
                'file_name'       => $row['file_name'] ?? null,
                'tgl_capture'     => $row['tgl_capture'] ?? null,
                'file_keterangan' => $row['file_keterangan'] ?? null,
                'foto_lat'        => $row['foto_lat'] ?? null,
                'foto_lng'        => $row['foto_lng'] ?? null,
            ];
        }, $fotoRows);

        $summaryParts = [];
        if (!empty($newData)) {
            $summaryParts[] = count($newData) . ' field diperbarui';
        }
        if (!empty($fotoRows)) {
            $summaryParts[] = count($fotoRows) . ' file/foto diunggah';
        }

        return [
            'summary'  => !empty($summaryParts) ? implode(', ', $summaryParts) : 'Data produksi disimpan',
            'old_data' => $oldData,
            'new_data' => $newData,
            'files'    => $fileSummary,
        ];
    }

    protected function shouldWriteHistory(array $payload): bool
    {
        return !empty($payload['old_data']) || !empty($payload['new_data']) || !empty($payload['files']);
    }
}
