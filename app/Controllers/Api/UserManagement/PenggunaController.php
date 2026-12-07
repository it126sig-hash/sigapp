<?php

namespace App\Controllers\Api\UserManagement;

use App\Controllers\Api\BaseApiController;
use App\Services\UserManagement\PenggunaService;
use CodeIgniter\HTTP\ResponseInterface;

class PenggunaController extends BaseApiController
{
    private const MENU_URLS = ['pengguna/setuser', 'pengguna'];

    protected PenggunaService $penggunaService;

    public function __construct()
    {
        $this->penggunaService = new PenggunaService();
    }

    public function meta(): ResponseInterface
    {
        if ($denied = $this->ensureMenuAccess(self::MENU_URLS)) {
            return $denied;
        }

        $userId = function_exists('user_id') ? (int) (user_id() ?? 0) : 0;

        return $this->success(
            $this->penggunaService->getMetaData($userId),
            'Metadata pengguna berhasil dimuat.'
        );
    }

    public function getAll(): ResponseInterface
    {
        if ($denied = $this->ensureMenuAccess(self::MENU_URLS)) {
            return $denied;
        }

        if ($this->isRawFormat()) {
            return $this->success(
                $this->penggunaService->getRawList($this->readRequestData()),
                'Data pengguna berhasil dimuat.'
            );
        }

        return $this->respond($this->penggunaService->getDatatable());
    }

    public function getOne(): ResponseInterface
    {
        if ($denied = $this->ensureMenuAccess(self::MENU_URLS)) {
            return $denied;
        }

        $input = $this->readRequestData();
        $id    = (int) ($input['id_user'] ?? $input['id'] ?? 0);
        $raw   = $this->isRawFormat();

        if ($id <= 0) {
            if ($raw) {
                return $this->error('ID pengguna tidak valid', 400);
            }

            return $this->respond([
                'success'  => false,
                'messages' => 'ID pengguna tidak valid',
                'token'    => csrf_hash(),
            ], 400);
        }

        if ($raw) {
            $user = $this->penggunaService->getOneRaw($id);
            if (! $user) {
                return $this->error('Pengguna tidak ditemukan', 404);
            }

            return $this->success($user, 'Data pengguna berhasil dimuat.');
        }

        $user = $this->penggunaService->getOne($id);
        if (!$user) {
            return $this->respond([
                'success'  => false,
                'messages' => 'Pengguna tidak ditemukan',
                'token'    => csrf_hash(),
            ], 404);
        }

        return $this->respond($user);
    }

    public function add(): ResponseInterface
    {
        if ($denied = $this->ensureMenuAccess(self::MENU_URLS)) {
            return $denied;
        }

        $raw    = $this->isRawFormat();
        $result = $this->penggunaService->addUser($this->readRequestData(), $raw);

        return $this->respondResult($result, $raw);
    }

    public function edit($id = null): ResponseInterface
    {
        if ($denied = $this->ensureMenuAccess(self::MENU_URLS)) {
            return $denied;
        }

        $input = $this->readRequestData();
        if ($id !== null && (int) ($input['id'] ?? $input['id_user'] ?? 0) <= 0) {
            $input['id'] = (int) $id;
        }

        $raw    = $this->isRawFormat();
        $result = $this->penggunaService->editUser($input, $raw);

        return $this->respondResult($result, $raw);
    }

    public function edit_user(): ResponseInterface
    {
        return $this->edit();
    }

    public function remove(): ResponseInterface
    {
        if ($denied = $this->ensureMenuAccess(self::MENU_URLS)) {
            return $denied;
        }

        $input     = $this->readRequestData();
        $id        = (int) ($input['id'] ?? $input['id_user'] ?? 0);
        $hasActive = array_key_exists('active', $input) && $input['active'] !== '' && $input['active'] !== null;
        $active    = $hasActive ? (int) $input['active'] : null;
        $raw       = $this->isRawFormat();

        $result = $this->penggunaService->toggleStatus(
            $id,
            $raw ? $active : (int) ($active ?? 0),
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
