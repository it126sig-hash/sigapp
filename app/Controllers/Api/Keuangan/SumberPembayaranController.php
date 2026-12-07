<?php

namespace App\Controllers\Api\Keuangan;

use App\Controllers\Api\BaseApiController;
use App\Exceptions\ServiceException;
use App\Services\Keuangan\SumberPembayaran\SumberPembayaranService;
use App\Services\Proyek\ActiveProyekService;
use CodeIgniter\HTTP\ResponseInterface;
use Throwable;

class SumberPembayaranController extends BaseApiController
{
    private const READ_MENU_URLS = [
        'keuangan/sumber-pembayaran',
        'keuangan/cashout',
        'keuangan/laporan-cashout',
    ];

    private SumberPembayaranService $sumberService;
    private ActiveProyekService $activeProyekService;

    public function __construct(
        ?SumberPembayaranService $sumberService = null,
        ?ActiveProyekService $activeProyekService = null
    ) {
        $this->sumberService       = $sumberService ?? new SumberPembayaranService();
        $this->activeProyekService = $activeProyekService ?? new ActiveProyekService();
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
            $meta = $this->sumberService->getMetaPayload($idProyek);

            return $this->success($meta, 'Metadata sumber pembayaran departemen berhasil dimuat.');
        } catch (ServiceException $e) {
            return $this->error($e->getMessage(), $e->getStatusCode(), $e->getErrors() ?: null);
        } catch (Throwable $e) {
            return $this->error('Gagal memuat metadata sumber pembayaran departemen.', 500);
        }
    }

    public function list(): ResponseInterface
    {
        if ($denied = $this->ensureMenuAccess(self::READ_MENU_URLS)) {
            return $denied;
        }

        $input    = $this->readRequestData();
        $idProyek = null;
        if (array_key_exists('id_proyek', $input)) {
            $idProyekVal = (int) ($input['id_proyek'] ?? 0);
            $idProyek    = $idProyekVal > 0 ? $idProyekVal : null;
        } else {
            $active   = $this->activeProyekService->resolveAndGet();
            $idProyek = $active ? (int) $active->id_proyek : null;
        }

        $filters = [
            'id_proyek'      => $idProyek,
            'id_cluster'     => $input['id_cluster'] ?? null,
            'id_jalan'       => $input['id_jalan'] ?? null,
            'id_kavling'     => $input['id_kavling'] ?? null,
            'departemen'     => $input['departemen'] ?? '',
            'source_type'    => $input['source_type'] ?? '',
            'status_cashout' => $input['status_cashout'] ?? '',
            'date_from'      => $input['date_from'] ?? '',
            'date_to'        => $input['date_to'] ?? '',
            'search'         => $input['search'] ?? '',
        ];
        if (array_key_exists('page', $input) && $input['page'] !== '' && $input['page'] !== null) {
            $filters['page'] = (int) $input['page'];
        }
        if (array_key_exists('per_page', $input) && $input['per_page'] !== '' && $input['per_page'] !== null) {
            $filters['per_page'] = (int) $input['per_page'];
        }

        try {
            $result = $this->sumberService->listSources($filters);

            return $this->success($result, 'Daftar sumber pembayaran departemen berhasil dimuat.');
        } catch (ServiceException $e) {
            return $this->error($e->getMessage(), $e->getStatusCode(), $e->getErrors() ?: null);
        } catch (Throwable $e) {
            return $this->error('Gagal memuat daftar sumber pembayaran departemen.', 500);
        }
    }

    public function detail(): ResponseInterface
    {
        if ($denied = $this->ensureMenuAccess(self::READ_MENU_URLS)) {
            return $denied;
        }

        $input      = $this->readRequestData();
        $sourceType = trim((string) ($input['source_type'] ?? ''));
        $sourceId   = (int) ($input['source_id'] ?? 0);

        if ($sourceType === '' || $sourceId <= 0) {
            return $this->error('Parameter source_type dan source_id wajib diisi.', 422);
        }

        if (! $this->sumberService->getAdapter($sourceType)) {
            return $this->error('Tipe sumber pembayaran tidak dikenali.', 422);
        }

        try {
            $detail = $this->sumberService->getSourceDetail($sourceType, $sourceId);
            if ($detail === null) {
                return $this->error('Data sumber pembayaran departemen tidak ditemukan.', 404);
            }

            return $this->success($detail, 'Detail sumber pembayaran departemen berhasil dimuat.');
        } catch (ServiceException $e) {
            return $this->error($e->getMessage(), $e->getStatusCode(), $e->getErrors() ?: null);
        } catch (Throwable $e) {
            return $this->error('Gagal memuat detail sumber pembayaran departemen.', 500);
        }
    }
}
