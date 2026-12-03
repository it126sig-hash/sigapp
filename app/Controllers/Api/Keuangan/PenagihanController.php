<?php

namespace App\Controllers\Api\Keuangan;

use App\Controllers\Api\BaseApiController;
use App\Services\Keuangan\PenagihanService;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

class PenagihanController extends BaseApiController
{
    protected PenagihanService $penagihanService;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
        $this->penagihanService = new PenagihanService();
    }

    public function meta()
    {
        $input = $this->readRequestData();
        $activeProjectId = $input['id_proyek'] ?? $this->request->getGet('id_proyek');
        $payload = $this->penagihanService->getMetaPayload(
            $activeProjectId !== null && $activeProjectId !== '' ? (int) $activeProjectId : null
        );

        return $this->success($payload, 'Metadata penagihan berhasil dimuat.');
    }

    public function isi_tagihan()
    {
        $input = $this->readRequestData();
        $actorId = function_exists('user_id') ? user_id() : null;
        $result = $this->penagihanService->isiTagihan($input, $actorId !== null ? (int) $actorId : null);

        return $this->respondMutationResult(
            $result,
            'Berhasil menyimpan isi tagihan.',
            'Gagal menyimpan isi tagihan.'
        );
    }

    public function save_sb()
    {
        $input = $this->readRequestData();
        $result = $this->penagihanService->saveSudahDibayar($input);

        return $this->respondMutationResult(
            $result,
            'Berhasil memperbarui status pembayaran.',
            'Gagal memperbarui status pembayaran.'
        );
    }

    public function save()
    {
        $input = $this->readRequestData();
        $actorId = function_exists('user_id') ? user_id() : null;
        $result = $this->penagihanService->saveLegacyPayment($input, $actorId !== null ? (int) $actorId : null);

        return $this->respondMutationResult(
            $result,
            'Pembayaran berhasil disimpan.',
            'Gagal menyimpan pembayaran.'
        );
    }

    public function get_tagihan($id = null)
    {
        $input = $this->readRequestData();
        $idMkdt = (int) ($input['id_mkdt'] ?? $this->request->getVar('id_mkdt') ?? 0);
        $bundle = $this->penagihanService->getTagihanBundle($idMkdt, $id !== null ? (string) $id : null);

        if ($this->isRawFormat()) {
            if ($idMkdt <= 0) {
                return $this->error('Parameter id_mkdt wajib diisi.', 422, [
                    'id_mkdt' => 'Parameter id_mkdt wajib diisi.',
                ]);
            }

            $rawBundle = $bundle;
            unset($rawBundle['token']);
            return $this->success($rawBundle, 'Data tagihan berhasil dimuat.');
        }

        return $this->response->setJSON($bundle);
    }

    public function get_riwayat_tagihan()
    {
        $input = $this->readRequestData();
        $idMkdtRaw = $input['id_mkdt'] ?? $this->request->getVar('id_mkdt');
        $noInvRaw = $input['no_inv'] ?? $this->request->getVar('no_inv');

        $idMkdt = ! empty($idMkdtRaw) ? (int) $idMkdtRaw : null;
        $noInv = ! empty($noInvRaw) ? trim((string) $noInvRaw) : null;

        $result = $this->penagihanService->getRiwayatTagihan($idMkdt, $noInv);

        if ($this->isRawFormat()) {
            $items = $result['data'] ?? [];
            $statusFilter = trim((string) ($input['status_tagihan'] ?? ''));
            if ($statusFilter !== '') {
                $targetStatus = mb_strtolower($statusFilter);
                $items = array_values(array_filter($items, static function ($row) use ($targetStatus): bool {
                    return mb_strtolower((string) ($row['status_tagihan'] ?? '')) === $targetStatus;
                }));
            }

            $search = trim((string) ($input['search'] ?? $input['q'] ?? ''));
            if ($search !== '') {
                $needle = mb_strtolower($search);
                $items = array_values(array_filter($items, static function ($row) use ($needle): bool {
                    $haystack = mb_strtolower(implode(' ', [
                        (string) ($row['no_inv'] ?? ''),
                        (string) ($row['nomor_surat'] ?? ''),
                        (string) ($row['status_tagihan'] ?? ''),
                        (string) ($row['pembuat'] ?? ''),
                        (string) ($row['keterangan_status'] ?? ''),
                    ]));
                    return str_contains($haystack, $needle);
                }));
            }

            return $this->success(
                $this->paginateRawItems($items, $input),
                'Riwayat surat penagihan berhasil dimuat.'
            );
        }

        return $this->response->setJSON($result);
    }

    public function simpan_penagihan()
    {
        $input = $this->readRequestData();
        $actorId = function_exists('user_id') ? (int) (user_id() ?? 0) : 0;
        $result = $this->penagihanService->simpanPenagihan($input, $actorId);

        return $this->respondMutationResult(
            $result,
            'Tagihan berhasil disimpan.',
            'Gagal menyimpan surat penagihan.'
        );
    }

    public function update_status_penagihan()
    {
        $input = $this->readRequestData();
        $actorId = function_exists('user_id') ? (int) (user_id() ?? 0) : 0;
        $result = $this->penagihanService->updateStatusPenagihan($input, $actorId);

        return $this->respondMutationResult(
            $result,
            'Status berhasil diubah.',
            'Gagal mengubah status surat penagihan.'
        );
    }

    public function get_kopsurat_list()
    {
        $input = $this->readRequestData();
        $result = $this->penagihanService->getKopsuratList();

        if ($this->isRawFormat()) {
            $items = $result['data'] ?? [];
            $search = trim((string) ($input['search'] ?? $input['q'] ?? ''));
            if ($search !== '') {
                $needle = mb_strtolower($search);
                $items = array_values(array_filter($items, static function ($row) use ($needle): bool {
                    $nama = mb_strtolower((string) ($row['nama'] ?? ''));
                    $ukuran = mb_strtolower((string) ($row['ukuran'] ?? ''));
                    return str_contains($nama, $needle) || str_contains($ukuran, $needle);
                }));
            }

            return $this->success(
                $this->paginateRawItems($items, $input),
                'Daftar kop surat berhasil dimuat.'
            );
        }

        return $this->response->setJSON($result);
    }

    public function get_kopsurat_detail()
    {
        $input = $this->readRequestData();
        $id = (int) ($input['id'] ?? $this->request->getVar('id') ?? 0);

        if ($this->isRawFormat() && $id <= 0) {
            return $this->error('Parameter id wajib diisi.', 422, [
                'id' => 'Parameter id wajib diisi.',
            ]);
        }

        $result = $this->penagihanService->getKopsuratDetail($id);

        if ($this->isRawFormat()) {
            if (! empty($result['success'])) {
                return $this->success($result['data'], 'Detail kop surat berhasil dimuat.');
            }
            return $this->error('Data kop surat tidak ditemukan.', 404);
        }

        return $this->response->setJSON($result);
    }

    public function simpan_kopsurat()
    {
        $postData = $this->readRequestData();
        $fileKop = $this->request->getFile('file_kop');

        $result = $this->penagihanService->simpanKopsurat($postData, $fileKop);

        return $this->respondMutationResult(
            $result,
            'Kop surat berhasil disimpan.',
            'Gagal menyimpan kop surat.',
            'message'
        );
    }

    public function hapus_kopsurat()
    {
        $postData = $this->readRequestData();
        $id = (int) ($postData['id'] ?? 0);

        $result = $this->penagihanService->hapusKopsurat($id);

        return $this->respondMutationResult(
            $result,
            'Kop surat berhasil dihapus.',
            'Gagal menghapus kop surat.',
            'message'
        );
    }

    protected function respondMutationResult(
        array $result,
        string $defaultSuccessMessage,
        string $defaultErrorMessage,
        string $messageKey = 'messages'
    ): ResponseInterface {
        $statusCode = (int) ($result['_http_status'] ?? 422);
        $errors = ! empty($result['errors']) && is_array($result['errors']) ? $result['errors'] : null;
        unset($result['_http_status'], $result['errors']);

        if ($this->isRawFormat()) {
            if (! empty($result['success'])) {
                $payload = $result;
                unset($payload['token']);
                return $this->success($payload, (string) ($result[$messageKey] ?? $defaultSuccessMessage));
            }

            return $this->error((string) ($result[$messageKey] ?? $defaultErrorMessage), $statusCode, $errors);
        }

        return $this->response->setJSON($result);
    }

    protected function paginateRawItems(array $items, array $input): array
    {
        $total = count($items);
        $perPage = (int) ($input['per_page'] ?? $input['length'] ?? 25);
        if ($perPage <= 0) {
            $perPage = 25;
        }
        $perPage = min($perPage, 200);
        $page = max(1, (int) ($input['page'] ?? 1));
        $offset = ($page - 1) * $perPage;

        return [
            'items' => array_slice(array_values($items), $offset, $perPage),
            'meta'  => [
                'page'     => $page,
                'per_page' => $perPage,
                'total'    => $total,
            ],
        ];
    }
}
