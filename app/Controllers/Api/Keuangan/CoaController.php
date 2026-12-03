<?php

namespace App\Controllers\Api\Keuangan;

use App\Controllers\Api\BaseApiController;
use App\Exceptions\ServiceException;
use App\Services\Keuangan\CoaService;
use App\Services\Proyek\ActiveProyekService;
use CodeIgniter\HTTP\Files\UploadedFile;
use CodeIgniter\HTTP\ResponseInterface;
use Throwable;

class CoaController extends BaseApiController
{
    private const READ_MENU_URLS = [
        'keuangan/coa',
        'keuangan/cashout',
        'keuangan/laporan-cashout',
    ];

    private const MANAGE_MENU_URL = 'keuangan/coa';

    private CoaService $coaService;
    private ActiveProyekService $activeProyekService;

    public function __construct()
    {
        $this->coaService          = new CoaService();
        $this->activeProyekService = new ActiveProyekService();
    }

    public function meta(): ResponseInterface
    {
        if ($denied = $this->ensureMenuAccess(self::READ_MENU_URLS)) {
            return $denied;
        }

        $idProyekRaw = $this->request->getGet('id_proyek');
        $idProyek    = ($idProyekRaw !== null && $idProyekRaw !== '' && (int) $idProyekRaw > 0)
            ? (int) $idProyekRaw
            : null;

        try {
            $meta = $this->coaService->getMetaPayload($idProyek);

            return $this->success($meta, 'Metadata Master COA berhasil dimuat.');
        } catch (ServiceException $e) {
            return $this->error($e->getMessage(), $e->getStatusCode(), $e->getErrors() ?: null);
        } catch (Throwable $e) {
            return $this->error('Gagal memuat metadata Master COA.', 500);
        }
    }

    public function list(): ResponseInterface
    {
        if ($denied = $this->ensureMenuAccess(self::READ_MENU_URLS)) {
            return $denied;
        }

        $input    = $this->readRequestData();
        $idProyek = (int) ($input['id_proyek'] ?? 0);
        if ($idProyek <= 0) {
            $active   = $this->activeProyekService->resolveAndGet();
            $idProyek = $active ? (int) $active->id_proyek : 0;
        }

        if ($idProyek <= 0) {
            return $this->error('Proyek wajib dipilih.', 422);
        }

        $filters = [
            'search'    => $input['search'] ?? '',
            'is_active' => $input['is_active'] ?? null,
            'is_header' => $input['is_header'] ?? null,
            'tipe_akun' => $input['tipe_akun'] ?? '',
        ];

        try {
            $result = $this->coaService->listCoa($idProyek, $filters);

            return $this->success($result, 'Daftar COA berhasil dimuat.');
        } catch (ServiceException $e) {
            return $this->error($e->getMessage(), $e->getStatusCode(), $e->getErrors() ?: null);
        } catch (Throwable $e) {
            return $this->error('Gagal memuat daftar COA.', 500);
        }
    }

    public function save(): ResponseInterface
    {
        if ($denied = $this->ensureMenuAccess(self::MANAGE_MENU_URL)) {
            return $denied;
        }

        $input    = $this->readRequestData();
        $isUpdate = isset($input['id']) && (int) $input['id'] > 0;

        try {
            $saved = $this->coaService->saveCoa($input, (int) (user_id() ?? 0));

            return $this->success(
                $saved,
                $isUpdate ? 'Akun COA berhasil diperbarui.' : 'Akun COA berhasil ditambahkan.'
            );
        } catch (ServiceException $e) {
            return $this->error($e->getMessage(), $e->getStatusCode(), $e->getErrors() ?: null);
        } catch (Throwable $e) {
            return $this->error('Gagal menyimpan akun COA.', 500);
        }
    }

    public function toggleActive(): ResponseInterface
    {
        if ($denied = $this->ensureMenuAccess(self::MANAGE_MENU_URL)) {
            return $denied;
        }

        $input = $this->readRequestData();
        $id    = (int) ($input['id'] ?? 0);
        if ($id <= 0) {
            return $this->error('ID akun COA wajib diisi.', 422);
        }

        try {
            $updated = $this->coaService->toggleActive($id, (int) (user_id() ?? 0));

            return $this->success($updated, 'Status aktif akun COA berhasil diperbarui.');
        } catch (ServiceException $e) {
            return $this->error($e->getMessage(), $e->getStatusCode(), $e->getErrors() ?: null);
        } catch (Throwable $e) {
            return $this->error('Gagal mengubah status aktif akun COA.', 500);
        }
    }

    public function importPreview(): ResponseInterface
    {
        if ($denied = $this->ensureMenuAccess(self::MANAGE_MENU_URL)) {
            return $denied;
        }

        $file = $this->resolveUploadedExcel();
        if ($file instanceof ResponseInterface) {
            return $file;
        }

        try {
            $result = $this->coaService->parseExcelFile($file->getTempName());

            return $this->success($result, 'Preview file Excel COA berhasil diproses.');
        } catch (ServiceException $e) {
            return $this->error($e->getMessage(), $e->getStatusCode(), $e->getErrors() ?: null);
        } catch (Throwable $e) {
            return $this->error('Gagal memproses file Excel COA.', 500);
        }
    }

    public function importCommit(): ResponseInterface
    {
        if ($denied = $this->ensureMenuAccess(self::MANAGE_MENU_URL)) {
            return $denied;
        }

        $idProyek = (int) ($this->request->getPost('id_proyek') ?? $this->request->getGet('id_proyek') ?? 0);
        if ($idProyek <= 0) {
            $active   = $this->activeProyekService->resolveAndGet();
            $idProyek = $active ? (int) $active->id_proyek : 0;
        }
        if ($idProyek <= 0) {
            return $this->error('Proyek wajib dipilih.', 422);
        }

        $file = $this->resolveUploadedExcel();
        if ($file instanceof ResponseInterface) {
            return $file;
        }

        try {
            $result = $this->coaService->commitImport(
                $idProyek,
                $file->getTempName(),
                (int) (user_id() ?? 0)
            );

            return $this->success($result, 'Import Master COA berhasil disimpan.');
        } catch (ServiceException $e) {
            return $this->error($e->getMessage(), $e->getStatusCode(), $e->getErrors() ?: null);
        } catch (Throwable $e) {
            return $this->error('Gagal menyimpan hasil import Master COA.', 500);
        }
    }

    public function saveItemDefault(): ResponseInterface
    {
        if ($denied = $this->ensureMenuAccess(self::MANAGE_MENU_URL)) {
            return $denied;
        }

        $input         = $this->readRequestData();
        $idProyek      = (int) ($input['id_proyek'] ?? 0);
        $idItemCashout = (int) ($input['id_item_cashout'] ?? 0);
        $idCoaRaw      = $input['id_coa'] ?? null;
        $idCoa         = ($idCoaRaw === null || $idCoaRaw === '' || (int) $idCoaRaw <= 0)
            ? null
            : (int) $idCoaRaw;

        try {
            $result = $this->coaService->saveItemDefault($idProyek, $idItemCashout, $idCoa);

            return $this->success($result, 'Mapping default COA item cashout berhasil disimpan.');
        } catch (ServiceException $e) {
            return $this->error($e->getMessage(), $e->getStatusCode(), $e->getErrors() ?: null);
        } catch (Throwable $e) {
            return $this->error('Gagal menyimpan mapping default COA item cashout.', 500);
        }
    }

    private function resolveUploadedExcel(): UploadedFile|ResponseInterface
    {
        $file = $this->request->getFile('file') ?? $this->request->getFile('excel');
        if (! $file || ! $file->isValid() || $file->hasMoved()) {
            return $this->error('File Excel (.xlsx / .xls) wajib diunggah.', 422);
        }

        $ext = strtolower((string) $file->getClientExtension());
        if (! in_array($ext, ['xlsx', 'xls'], true)) {
            return $this->error('Format file harus .xlsx atau .xls.', 422);
        }

        if ($file->getSize() > 10 * 1024 * 1024) {
            return $this->error('Ukuran file maksimal 10 MB.', 422);
        }

        return $file;
    }
}
