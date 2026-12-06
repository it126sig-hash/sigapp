<?php

namespace App\Controllers\Api\UserManagement;

use App\Controllers\Api\BaseApiController;
use App\Services\UserManagement\KaryawanService;
use CodeIgniter\HTTP\ResponseInterface;

class KaryawanController extends BaseApiController
{
    private const MENU_URLS = ['karyawan'];

    protected KaryawanService $karyawanService;

    public function __construct()
    {
        $this->karyawanService = new KaryawanService();
    }

    public function meta(): ResponseInterface
    {
        if ($denied = $this->ensureMenuAccess(self::MENU_URLS)) {
            return $denied;
        }

        return $this->success(
            $this->karyawanService->getMetaData(),
            'Metadata karyawan berhasil dimuat.'
        );
    }

    public function getAll(): ResponseInterface
    {
        if ($denied = $this->ensureMenuAccess(self::MENU_URLS)) {
            return $denied;
        }

        if ($this->isRawFormat()) {
            return $this->success(
                $this->karyawanService->getRawList($this->readRequestData()),
                'Data karyawan berhasil dimuat.'
            );
        }

        return $this->respond($this->karyawanService->getDatatable());
    }

    public function getOne(): ResponseInterface
    {
        if ($denied = $this->ensureMenuAccess(self::MENU_URLS)) {
            return $denied;
        }

        $input = $this->readRequestData();
        $nik   = trim((string) ($input['nik'] ?? ''));
        $raw   = $this->isRawFormat();

        if ($nik === '') {
            if ($raw) {
                return $this->error('NIK tidak valid', 400);
            }

            return $this->respond([
                'success'  => false,
                'messages' => 'NIK tidak valid',
                'token'    => csrf_hash(),
            ], 400);
        }

        if ($raw) {
            $karyawan = $this->karyawanService->getOneRaw($nik);
            if (! $karyawan) {
                return $this->error('Data karyawan tidak ditemukan', 404);
            }

            return $this->success($karyawan, 'Data karyawan berhasil dimuat.');
        }

        $karyawan = $this->karyawanService->getOne($nik);
        if (! $karyawan) {
            return $this->respond([
                'success'  => false,
                'messages' => 'Data karyawan tidak ditemukan',
                'token'    => csrf_hash(),
            ], 404);
        }

        return $this->respond($karyawan);
    }

    public function add(): ResponseInterface
    {
        if ($denied = $this->ensureMenuAccess(self::MENU_URLS)) {
            return $denied;
        }

        $raw    = $this->isRawFormat();
        $result = $this->karyawanService->addKaryawan($this->readRequestData(), $raw);

        return $this->respondResult($result, $raw);
    }

    public function edit($id = null): ResponseInterface
    {
        if ($denied = $this->ensureMenuAccess(self::MENU_URLS)) {
            return $denied;
        }

        $input = $this->readRequestData();
        if ($id !== null && trim((string) ($input['nik'] ?? '')) === '') {
            $input['nik'] = (string) $id;
        }

        $raw    = $this->isRawFormat();
        $result = $this->karyawanService->editKaryawan($input, $raw);

        return $this->respondResult($result, $raw);
    }

    public function remove(): ResponseInterface
    {
        if ($denied = $this->ensureMenuAccess(self::MENU_URLS)) {
            return $denied;
        }

        $input     = $this->readRequestData();
        $nik       = trim((string) ($input['nik'] ?? ''));
        $hasStatus = array_key_exists('status', $input) && $input['status'] !== '' && $input['status'] !== null;
        $status    = $hasStatus ? (int) $input['status'] : null;
        $raw       = $this->isRawFormat();

        $result = $this->karyawanService->toggleStatus(
            $nik,
            $raw ? $status : (int) ($status ?? 0),
            $raw
        );

        return $this->respondResult($result, $raw);
    }

    private function respondResult(array $result, bool $raw): ResponseInterface
    {
        if (! $raw) {
            return $this->respond($result);
        }

        if (! ($result['success'] ?? false)) {
            return $this->error(
                (string) ($result['messages'] ?? 'Permintaan gagal'),
                (int) ($result['status'] ?? 422),
                $result['errors'] ?? null
            );
        }

        if (! empty($result['created'])) {
            return $this->successCreated(
                $result['data'] ?? null,
                (string) ($result['messages'] ?? 'Created')
            );
        }

        return $this->success(
            $result['data'] ?? null,
            (string) ($result['messages'] ?? 'Success')
        );
    }
}
