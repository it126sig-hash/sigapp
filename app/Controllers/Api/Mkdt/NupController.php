<?php

namespace App\Controllers\Api\Mkdt;

use App\Controllers\Api\BaseApiController;
use App\Exceptions\ServiceException;
use App\Services\ActiveProyekService;
use App\Services\Mkdt\NupService;
use CodeIgniter\HTTP\Files\UploadedFile;
use CodeIgniter\HTTP\ResponseInterface;

class NupController extends BaseApiController
{
    public function __construct(
        private readonly NupService $nupService = new NupService(),
        private readonly ActiveProyekService $activeProyekService = new ActiveProyekService()
    ) {}

    public function list(): ResponseInterface
    {
        $input    = $this->readRequestData();
        $idProyek = (int) (($input['id_proyek'] ?? 0) ?: $this->activeProyekService->getActiveId() ?: 0);
        $search   = trim((string) ($input['search'] ?? ''));

        $rows = $this->nupService->getListByProyek($idProyek, $search);

        return $this->response->setJSON([
            'status'   => true,
            'success'  => true,
            'messages' => 'Daftar NUP berhasil diambil.',
            'data'     => $rows,
            'count'    => count($rows),
            'token'    => csrf_hash(),
        ]);
    }

    public function detail(): ResponseInterface
    {
        $input = $this->readRequestData();
        if (! $this->validateData($input, ['id_mkdt' => 'required|is_natural_no_zero'])) {
            return $this->response->setStatusCode(422)->setJSON([
                'status'   => false,
                'success'  => false,
                'messages' => 'ID transaksi NUP tidak valid.',
                'errors'   => $this->validator->getErrors(),
                'token'    => csrf_hash(),
            ]);
        }

        try {
            $idMkdt = (int) $input['id_mkdt'];
            $detail = $this->nupService->getDetail($idMkdt);

            return $this->response->setJSON([
                'status'   => true,
                'success'  => true,
                'messages' => 'Detail NUP berhasil diambil.',
                'data'     => $detail,
                'token'    => csrf_hash(),
            ]);
        } catch (ServiceException $e) {
            return $this->response->setStatusCode($e->getStatusCode())->setJSON([
                'status'   => false,
                'success'  => false,
                'messages' => $e->getMessage(),
                'token'    => csrf_hash(),
            ]);
        }
    }

    public function save(): ResponseInterface
    {
        if (! in_groups(['1', '3', '4', '8'])) {
            return $this->response->setStatusCode(403)->setJSON([
                'status'   => false,
                'success'  => false,
                'messages' => 'Akses input NUP hanya untuk MKDT, Keuangan, Sales, atau Administrator.',
                'token'    => csrf_hash(),
            ]);
        }

        try {
            $post = $this->request->getPost();
            if (empty($post['id_proyek'])) {
                $post['id_proyek'] = (int) ($this->activeProyekService->getActiveId() ?: 0);
            }

            $files = [
                'file_ktp'       => $this->request->getFile('file_ktp'),
                'file_npwp'      => $this->request->getFile('file_npwp'),
                'file_data_diri' => $this->request->getFile('file_data_diri'),
                'file_nup'       => $this->request->getFile('file_nup'),
            ];

            $result = $this->nupService->saveNup($post, $files, (int) user_id());

            return $this->response->setJSON([
                'status'   => true,
                'success'  => true,
                'messages' => ! empty($post['id_mkdt']) ? 'Data NUP berhasil diperbarui.' : 'Data NUP berhasil ditambahkan.',
                'data'     => $result,
                'token'    => csrf_hash(),
            ]);
        } catch (ServiceException $e) {
            return $this->response->setStatusCode($e->getStatusCode())->setJSON([
                'status'   => false,
                'success'  => false,
                'messages' => $e->getMessage(),
                'token'    => csrf_hash(),
            ]);
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(500)->setJSON([
                'status'   => false,
                'success'  => false,
                'messages' => 'Gagal menyimpan NUP: ' . $e->getMessage(),
                'token'    => csrf_hash(),
            ]);
        }
    }

    public function pull(): ResponseInterface
    {
        if (! in_groups(['1', '4'])) {
            return $this->response->setStatusCode(403)->setJSON([
                'status'   => false,
                'success'  => false,
                'messages' => 'Akses penarikan konsumen ke NUP hanya untuk MKDT atau Administrator.',
                'token'    => csrf_hash(),
            ]);
        }

        try {
            $post   = $this->request->getPost();
            $file   = $this->request->getFile('file_nup');
            $result = $this->nupService->pullToNup($post, $file, (int) user_id());

            return $this->response->setJSON([
                'status'   => true,
                'success'  => true,
                'messages' => 'Konsumen berhasil ditarik ke daftar NUP dan status kavling telah dikosongkan.',
                'data'     => $result,
                'token'    => csrf_hash(),
            ]);
        } catch (ServiceException $e) {
            return $this->response->setStatusCode($e->getStatusCode())->setJSON([
                'status'   => false,
                'success'  => false,
                'messages' => $e->getMessage(),
                'token'    => csrf_hash(),
            ]);
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(500)->setJSON([
                'status'   => false,
                'success'  => false,
                'messages' => 'Gagal menarik konsumen ke NUP: ' . $e->getMessage(),
                'token'    => csrf_hash(),
            ]);
        }
    }

    public function cancel(): ResponseInterface
    {
        if (! in_groups(['1', '3', '4'])) {
            return $this->response->setStatusCode(403)->setJSON([
                'status'   => false,
                'success'  => false,
                'messages' => 'Akses pembatalan NUP hanya untuk MKDT, Keuangan, atau Administrator.',
                'token'    => csrf_hash(),
            ]);
        }

        $input = $this->readRequestData();
        if (isset($input['keterangan_batal']) && is_string($input['keterangan_batal'])) {
            $input['keterangan_batal'] = trim($input['keterangan_batal']);
        }

        $rules = [
            'id_mkdt'          => 'required|is_natural_no_zero',
            'keterangan_batal' => 'required|string|min_length[1]',
            'perlu_refund'     => 'permit_empty|in_list[0,1]',
        ];

        if (! $this->validateData($input, $rules)) {
            return $this->response->setStatusCode(422)->setJSON([
                'status'   => false,
                'success'  => false,
                'messages' => 'Data pembatalan NUP tidak valid.',
                'errors'   => $this->validator->getErrors(),
                'token'    => csrf_hash(),
            ]);
        }

        $suratBatalFile = $this->request->getFile('surat_batal');
        if (! $suratBatalFile instanceof UploadedFile) {
            $suratBatalFile = $this->request->getFile('file_surat_batal');
        }

        if ($suratBatalFile instanceof UploadedFile && $suratBatalFile->getError() !== UPLOAD_ERR_NO_FILE) {
            if (! $suratBatalFile->isValid() || $suratBatalFile->hasMoved()) {
                return $this->response->setStatusCode(422)->setJSON([
                    'status'   => false,
                    'success'  => false,
                    'messages' => 'File surat batal tidak valid atau gagal diunggah.',
                    'errors'   => ['surat_batal' => 'File surat batal tidak valid.'],
                    'token'    => csrf_hash(),
                ]);
            }

            $ext = strtolower((string) $suratBatalFile->getClientExtension());
            if ($ext !== '' && ! in_array($ext, ['pdf', 'jpg', 'jpeg', 'png'], true)) {
                return $this->response->setStatusCode(422)->setJSON([
                    'status'   => false,
                    'success'  => false,
                    'messages' => 'Format file surat batal harus PDF, JPG, JPEG, atau PNG.',
                    'errors'   => ['surat_batal' => 'Format file harus PDF, JPG, JPEG, atau PNG.'],
                    'token'    => csrf_hash(),
                ]);
            }
        }

        if (! function_exists('user')) {
            helper('auth');
        }
        $userGroupIds = (function_exists('user') && user())
            ? array_map('intval', array_keys(user()->getRoles()))
            : [];

        try {
            $result = $this->nupService->cancelNup(
                $input,
                $suratBatalFile instanceof UploadedFile ? $suratBatalFile : null,
                (int) user_id(),
                $userGroupIds
            );

            return $this->response->setJSON([
                'status'   => true,
                'success'  => true,
                'messages' => 'Pembatalan NUP berhasil disimpan.',
                'data'     => $result,
                'token'    => csrf_hash(),
            ]);
        } catch (ServiceException $e) {
            $payload = [
                'status'   => false,
                'success'  => false,
                'messages' => $e->getMessage(),
                'token'    => csrf_hash(),
            ];
            if ($e->getErrors() !== []) {
                $payload['errors'] = $e->getErrors();
            }

            return $this->response->setStatusCode($e->getStatusCode())->setJSON($payload);
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(500)->setJSON([
                'status'   => false,
                'success'  => false,
                'messages' => 'Gagal membatalkan NUP: ' . $e->getMessage(),
                'token'    => csrf_hash(),
            ]);
        }
    }

    public function kavlingOptions(): ResponseInterface
    {
        $input            = $this->readRequestData();
        $idProyek         = (int) (($input['id_proyek'] ?? 0) ?: $this->activeProyekService->getActiveId() ?: 0);
        $search           = trim((string) ($input['search'] ?? ''));
        $currentIdKavling = (int) ($input['current_id_kavling'] ?? 0);
        $lastIdKavling    = (int) ($input['last_id_kavling'] ?? 0);
        $filterHargaJual  = trim((string) ($input['filter_hargajual'] ?? ''));

        $options = $this->nupService->getKavlingOptions(
            $idProyek,
            $search,
            $currentIdKavling > 0 ? $currentIdKavling : null,
            $lastIdKavling > 0 ? $lastIdKavling : null,
            $filterHargaJual !== '' ? $filterHargaJual : null
        );

        return $this->response->setJSON([
            'status'   => true,
            'success'  => true,
            'messages' => 'Daftar pilihan kavling berhasil diambil.',
            'data'     => $options,
            'token'    => csrf_hash(),
        ]);
    }

    public function kavlingHistory(): ResponseInterface
    {
        $input     = $this->readRequestData();
        $idMkdt    = (int) ($input['id_mkdt'] ?? 0);
        $idKavling = (int) ($input['id_kavling'] ?? 0);

        $history = $this->nupService->getFormattedKavlingHistory($idMkdt, $idKavling);

        return $this->response->setJSON([
            'status'      => true,
            'success'     => true,
            'messages'    => 'Riwayat kavling berhasil diambil.',
            'data'        => $history,
            'history'     => $history,
            'has_history' => count($history) > 0,
            'token'       => csrf_hash(),
        ]);
    }
}
