<?php

namespace App\Controllers\Api\Transaksi;

use App\Controllers\Api\BaseApiController;
use App\Services\Transaksi\HargaJualService;
use CodeIgniter\HTTP\ResponseInterface;

class HargajualController extends BaseApiController
{
    protected HargaJualService $hargaJualService;

    public function __construct(?HargaJualService $hargaJualService = null)
    {
        if (! function_exists('user_id')) {
            helper('auth');
        }

        $this->hargaJualService = $hargaJualService ?? new HargaJualService();
    }

    public function meta(): ResponseInterface
    {
        $input    = $this->readRequestData();
        $idProyek = resolve_active_proyek_id($input['id_proyek'] ?? null);
        $meta     = $this->hargaJualService->getMeta(
            $idProyek ? (int) $idProyek : null,
            $this->currentUserId()
        );

        return $this->success($meta, 'Metadata harga jual berhasil diambil');
    }

    public function getDataTable(): ResponseInterface
    {
        $var = $this->readRequestData();
        if (! isset($var['search'])) {
            $var['search'] = ['value' => '', 'regex' => false];
        }
        if (! array_key_exists('is_active', $var)) {
            $var['is_active'] = null;
        }

        $idProyek  = resolve_active_proyek_id($var['id_proyek'] ?? null);
        $rawFormat = $this->isRawRequest($var);

        $result             = $this->hargaJualService->getDataTable($var, $idProyek ? (int) $idProyek : null, $rawFormat);
        $result['success']  = true;
        $result['messages'] = 'Data pricelist berhasil diambil';

        return $this->response->setJSON($result);
    }

    public function getAll(): ResponseInterface
    {
        $input    = $this->readRequestData();
        $idProyek = resolve_active_proyek_id($input['id_proyek'] ?? null);
        $search   = (string) ($input['search'] ?? '');

        $rows = $this->hargaJualService->getAll(
            $idProyek ? (int) $idProyek : null,
            $search
        );

        return $this->response->setJSON([
            'success'  => true,
            'messages' => 'Daftar pricelist berhasil diambil',
            'data'     => $rows,
            'token'    => csrf_hash(),
        ]);
    }

    public function getOne(): ResponseInterface
    {
        $input = $this->readRequestData();
        $id    = (int) (($input['id'] ?? 0) ?: ($input['id_cluster'] ?? 0));
        if ($id <= 0) {
            return $this->error('ID pricelist wajib diisi', 422, [
                'id' => 'ID pricelist wajib diisi',
            ]);
        }

        $row = $this->hargaJualService->getOne($id);
        if (! $row) {
            return $this->error('Data pricelist tidak ditemukan', 404);
        }

        return $this->response->setJSON(array_merge($row, [
            'success'  => true,
            'messages' => 'Data pricelist berhasil diambil',
            'data'     => $row,
            'token'    => csrf_hash(),
        ]));
    }

    public function add(): ResponseInterface
    {
        if ($denied = $this->ensureManageAccess()) {
            return $denied;
        }

        $fields    = $this->readRequestData();
        $rawFormat = $this->isRawRequest($fields);
        $id        = (int) ($fields['id'] ?? 0);
        if ($id > 0) {
            return $this->edit($id);
        }

        if ($rawFormat) {
            if ($validationError = $this->validateRawPayload($fields)) {
                return $validationError;
            }
        }

        $file            = $this->request->getFile('id_filehj');
        $result          = $this->hargaJualService->create($fields, $file, $this->currentUserId());
        $result['token'] = csrf_hash();

        if ($rawFormat && ! ($result['success'] ?? false)) {
            return $this->error(
                (string) ($result['messages'] ?? 'Validasi gagal'),
                422,
                $result['errors'] ?? null
            );
        }

        return $this->response->setJSON($result);
    }

    public function edit($id = null): ResponseInterface
    {
        if ($denied = $this->ensureManageAccess()) {
            return $denied;
        }

        $fields    = $this->readRequestData();
        $rawFormat = $this->isRawRequest($fields);
        $id        = (int) (($fields['id'] ?? 0) ?: $id ?: 0);
        if ($id <= 0) {
            return $this->error('ID pricelist tidak valid', 422, [
                'id' => 'ID pricelist tidak valid',
            ]);
        }

        if (isset($fields['remove_filehj']) && ($fields['remove_filehj'] === true || $fields['remove_filehj'] === 1 || $fields['remove_filehj'] === '1')) {
            $fields['remove_filehj'] = '1';
        }

        if ($rawFormat) {
            if ($validationError = $this->validateRawPayload($fields)) {
                return $validationError;
            }
        }

        $file            = $this->request->getFile('id_filehj');
        $result          = $this->hargaJualService->update($id, $fields, $file, $this->currentUserId());
        $result['token'] = csrf_hash();

        if ($rawFormat && ! ($result['success'] ?? false)) {
            return $this->error(
                (string) ($result['messages'] ?? 'Validasi gagal'),
                422,
                $result['errors'] ?? null
            );
        }

        return $this->response->setJSON($result);
    }

    public function remove(): ResponseInterface
    {
        if ($denied = $this->ensureManageAccess()) {
            return $denied;
        }

        $input     = $this->readRequestData();
        $rawFormat = $this->isRawRequest($input);
        $id        = (int) ($input['id'] ?? 0);
        if ($id <= 0) {
            return $this->error('Tidak ada Pricelist terpilih', 422, [
                'id' => 'Tidak ada Pricelist terpilih',
            ]);
        }

        $currentIsActive = (int) ($input['is_active'] ?? 0);
        $result          = $this->hargaJualService->toggleActive($id, $currentIsActive, $this->currentUserId());
        $result['token'] = csrf_hash();

        if ($rawFormat && ! ($result['success'] ?? false)) {
            return $this->error(
                (string) ($result['messages'] ?? 'Gagal mengubah status pricelist'),
                422,
                $result['errors'] ?? null
            );
        }

        return $this->response->setJSON($result);
    }

    public function set_harga(): ResponseInterface
    {
        $input          = $this->readRequestData();
        $rawFormat      = $this->isRawRequest($input);
        $rawIdKavlingIn = $input['id_kavling'] ?? $this->request->getVar('id_kavling') ?? '';
        if (is_array($rawIdKavlingIn)) {
            $ids          = array_values(array_filter(array_map('intval', $rawIdKavlingIn), static fn (int $id): bool => $id > 0));
            $rawIdKavling = implode(',', $ids);
        } else {
            $rawIdKavling = trim((string) $rawIdKavlingIn);
        }

        $idHargaAkhir = $input['id_hargajual']
            ?? $input['sh-id']
            ?? $input['harga_akhir']
            ?? $this->request->getVar('id_hargajual')
            ?? $this->request->getVar('sh-id')
            ?? $this->request->getVar('harga_akhir');

        if ($rawFormat && ($rawIdKavling === '' || $idHargaAkhir === null || $idHargaAkhir === '')) {
            $errors = [];
            if ($rawIdKavling === '') {
                $errors['id_kavling'] = 'Kavling wajib dipilih';
            }
            if ($idHargaAkhir === null || $idHargaAkhir === '') {
                $errors['id_hargajual'] = 'Pricelist harga jual wajib dipilih';
            }

            return $this->error('Validasi gagal', 422, $errors);
        }

        $result          = $this->hargaJualService->setHargaKavling($rawIdKavling, $idHargaAkhir, $this->currentUserId());
        $result['token'] = csrf_hash();

        if ($rawFormat && ! ($result['success'] ?? false)) {
            return $this->error(
                (string) ($result['messages'] ?? 'Update error!'),
                422,
                $result['errors'] ?? null
            );
        }

        return $this->response->setJSON($result);
    }

    protected function currentUserId(): int
    {
        return (int) (function_exists('user_id') ? (user_id() ?? 0) : 0);
    }

    protected function isRawRequest(array $input = []): bool
    {
        return $this->isRawFormat()
            || (($input['format'] ?? null) === 'raw')
            || ($this->request->getVar('format') === 'raw');
    }

    protected function ensureManageAccess(): ?ResponseInterface
    {
        $userId = $this->currentUserId();
        if ($userId <= 0) {
            return $this->error('Sesi telah berakhir, silakan login kembali.', 401);
        }

        if (! $this->hargaJualService->hasAccess($userId)) {
            return $this->error('Anda tidak memiliki akses ke fitur Harga Jual.', 403);
        }

        return null;
    }

    protected function validateRawPayload(array &$fields): ?ResponseInterface
    {
        if (! array_key_exists('id_proyek', $fields) && ! array_key_exists('idProyek', $fields)) {
            $resolved = resolve_active_proyek_id(null);
            if ($resolved !== null) {
                $fields['id_proyek'] = $resolved;
            }
        } elseif (! isset($fields['id_proyek']) && isset($fields['idProyek'])) {
            $fields['id_proyek'] = $fields['idProyek'];
        }

        if (isset($fields['is_subsidi']) && is_bool($fields['is_subsidi'])) {
            $fields['is_subsidi'] = $fields['is_subsidi'] ? '1' : '0';
        }

        $rules = [
            'id_proyek' => [
                'label' => 'Proyek',
                'rules' => 'required|is_natural_no_zero',
            ],
            'tgl_harga' => [
                'label' => 'Tanggal Pricelist',
                'rules' => 'required|valid_date[Y-m-d]',
            ],
            'row' => [
                'label' => 'Row (Jalan)',
                'rules' => 'required|max_length[50]',
            ],
            'id_tipe' => [
                'label' => 'Tipe Rumah',
                'rules' => 'required|max_length[100]',
            ],
            'lb' => [
                'label' => 'Luas Bangunan',
                'rules' => 'required|max_length[50]',
            ],
            'lt' => [
                'label' => 'Luas Tanah',
                'rules' => 'required|max_length[50]',
            ],
            'hargajual' => [
                'label' => 'Harga Jual',
                'rules' => 'required|max_length[255]',
            ],
            'is_subsidi' => [
                'label' => 'Kategori Subsidi',
                'rules' => 'permit_empty|in_list[0,1]',
            ],
        ];

        \Config\Services::validation()->reset();

        if (! $this->validateData($fields, $rules)) {
            return $this->error('Validasi gagal', 422, $this->validator->getErrors());
        }

        $rawHarga = (string) ($fields['hargajual'] ?? '');
        if (! preg_match('/\d/', $rawHarga) || $this->hargaJualService->cleanNumeric($rawHarga) < 0) {
            return $this->error('Validasi gagal', 422, [
                'hargajual' => 'Harga Jual harus berupa angka yang valid dan tidak negatif.',
            ]);
        }

        return null;
    }
}
