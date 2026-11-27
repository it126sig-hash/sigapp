<?php

namespace App\Controllers\Api\Keuangan\Cashout;

use App\Controllers\Api\BaseApiController;
use App\Services\Keuangan\Cashout\CashoutSubkonService;
use App\Services\Proyek\ActiveProyekService;
use App\Services\Settings\MenuAccessService;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

class CashoutSubkonController extends BaseApiController
{
    private const MENU_URL = 'cashout/subkon';
    private const ALLOWED_READ_GROUPS = [1, 3, 7];
    private const ALLOWED_PRODUKSI_GROUPS = [1, 7];
    private const ALLOWED_KEUANGAN_GROUPS = [1, 3];

    protected CashoutSubkonService $cashoutSubkonService;
    protected ActiveProyekService $activeProyekService;
    protected MenuAccessService $menuAccessService;

    public function __construct(
        ?CashoutSubkonService $cashoutSubkonService = null,
        ?ActiveProyekService $activeProyekService = null,
        ?MenuAccessService $menuAccessService = null
    ) {
        if ($cashoutSubkonService !== null) {
            $this->cashoutSubkonService = $cashoutSubkonService;
        }
        if ($activeProyekService !== null) {
            $this->activeProyekService = $activeProyekService;
        }
        if ($menuAccessService !== null) {
            $this->menuAccessService = $menuAccessService;
        }
    }

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
        helper(['auth', 'active_proyek']);
        $this->cashoutSubkonService ??= new CashoutSubkonService();
        $this->activeProyekService ??= new ActiveProyekService();
        $this->menuAccessService ??= new MenuAccessService();
    }

    public function meta(): ResponseInterface
    {
        if ($denied = $this->ensureReadAccess()) {
            return $denied;
        }

        $activeProyek = $this->activeProyekService->resolveAndGet();
        $idProyekRaw = $this->request->getGet('id_proyek');
        $idProyek = ($idProyekRaw !== null && $idProyekRaw !== '' && (int) $idProyekRaw > 0)
            ? (int) $idProyekRaw
            : ($activeProyek ? (int) $activeProyek->id_proyek : null);

        $meta = $this->cashoutSubkonService->getMetaPayload($idProyek);

        return $this->success(array_merge([
            'active_project' => $activeProyek ? [
                'id' => (int) $activeProyek->id_proyek,
                'name' => (string) ($activeProyek->nama_proyek ?? ''),
            ] : null,
        ], $meta), 'Metadata cashout subkon berhasil dimuat.');
    }

    public function getDataTables(): ResponseInterface
    {
        if ($denied = $this->ensureReadAccess()) {
            return $denied;
        }

        $input = $this->readRequestData();
        if (empty($input['id_proyek'])) {
            $input['id_proyek'] = $this->activeProyekService->getActiveId();
        }

        if ($this->isRawFormat()) {
            return $this->success(
                $this->cashoutSubkonService->getDataTablesRaw($input),
                'Daftar cashout subkon berhasil dimuat.'
            );
        }

        $payload = $this->cashoutSubkonService->getDataTables($input);
        $payload['token'] = $payload['token'] ?? csrf_hash();

        return $this->respond($payload);
    }

    public function getDetailList(): ResponseInterface
    {
        if ($denied = $this->ensureReadAccess()) {
            return $denied;
        }

        $input = $this->readRequestData();
        $result = $this->cashoutSubkonService->getDetailList((int) ($input['id_cashout_subkon'] ?? 0));

        return $this->respondSubkonDual($result, 'Detail termin cashout subkon berhasil dimuat.');
    }

    public function get(): ResponseInterface
    {
        if ($denied = $this->ensureReadAccess()) {
            return $denied;
        }

        $input = $this->readRequestData();
        $idKavlings = isset($input['id_kavlings']) ? (array) $input['id_kavlings'] : [];
        $idCashoutSubkon = ! empty($input['id_cashout_subkon']) ? (int) $input['id_cashout_subkon'] : null;

        $result = $this->cashoutSubkonService->getCashoutSubkon($idKavlings, $idCashoutSubkon);

        return $this->respondSubkonDual($result, 'Data cashout subkon berhasil dimuat.');
    }

    public function save(): ResponseInterface
    {
        if ($denied = $this->ensureGroupAccess(
            self::ALLOWED_PRODUKSI_GROUPS,
            'Hanya Admin atau divisi Produksi yang berhak membuat atau mengubah SPK Subkon.'
        )) {
            return $denied;
        }

        $result = $this->cashoutSubkonService->saveCashoutSubkon($this->request);

        return $this->respondSubkonDual($result, 'Data berhasil disimpan.');
    }

    public function catatKontrabon(): ResponseInterface
    {
        if ($denied = $this->ensureGroupAccess(
            self::ALLOWED_KEUANGAN_GROUPS,
            'Hanya Admin atau divisi Keuangan yang berhak mencatat kontrabon / jatuh tempo.'
        )) {
            return $denied;
        }

        $input = $this->readRequestData();
        $detailIds = $this->extractDetailIds($input);
        $result = $this->cashoutSubkonService->catatKontrabon(
            $detailIds,
            isset($input['tanggal_jatuh_tempo']) ? (string) $input['tanggal_jatuh_tempo'] : null,
            isset($input['berita_acara']) ? (string) $input['berita_acara'] : null,
            isset($input['keterangan']) ? (string) $input['keterangan'] : null
        );

        return $this->respondFullJson($result, 'Kontrabon / jatuh tempo berhasil dicatat.');
    }

    public function ajukanSppBatch(): ResponseInterface
    {
        if ($denied = $this->ensureGroupAccess(
            self::ALLOWED_PRODUKSI_GROUPS,
            'Hanya Admin atau divisi Produksi yang berhak mengajukan SPP.'
        )) {
            return $denied;
        }

        $input = $this->readRequestData();
        $detailIds = $this->extractDetailIds($input);
        $result = $this->cashoutSubkonService->ajukanSppBatch(
            $detailIds,
            isset($input['spp_no']) ? (string) $input['spp_no'] : null,
            isset($input['spp_tgl']) ? (string) $input['spp_tgl'] : null
        );

        return $this->respondFullJson($result, 'Pengajuan SPP berhasil disimpan.');
    }

    public function ajukanDireksi(): ResponseInterface
    {
        if ($denied = $this->ensureGroupAccess(
            self::ALLOWED_KEUANGAN_GROUPS,
            'Hanya Admin atau divisi Keuangan yang berhak mengajukan ke Direksi.'
        )) {
            return $denied;
        }

        $input = $this->readRequestData();
        $detailIds = $this->extractDetailIds($input);
        $pengajuanTgl = $input['pengajuan_cair_tgl'] ?? ($input['pencairan_tgl'] ?? null);
        $tglRencanaCair = $input['tgl_rencana_cair'] ?? ($input['pengajuan_cari_tgl_rencana_cair'] ?? null);

        $result = $this->cashoutSubkonService->ajukanDireksi(
            $detailIds,
            $pengajuanTgl !== null ? (string) $pengajuanTgl : null,
            $tglRencanaCair !== null ? (string) $tglRencanaCair : null,
            isset($input['spp_no']) ? (string) $input['spp_no'] : null,
            isset($input['spp_tgl']) ? (string) $input['spp_tgl'] : null
        );

        return $this->respondFullJson($result, 'Pengajuan ke Direksi berhasil disimpan.');
    }

    public function revertStatus(): ResponseInterface
    {
        if ($denied = $this->ensureReadAccess()) {
            return $denied;
        }

        $input = $this->readRequestData();
        $detailIds = $this->extractDetailIds($input);
        $alasan = isset($input['alasan']) ? (string) $input['alasan'] : null;

        $result = $this->cashoutSubkonService->revertStatus(
            $detailIds,
            $alasan,
            $this->getCurrentUserGroupIds()
        );

        return $this->respondFullJson($result, 'Status termin berhasil dikembalikan.');
    }

    public function closeContract(): ResponseInterface
    {
        if ($denied = $this->ensureGroupAccess(
            self::ALLOWED_READ_GROUPS,
            'Hanya Admin, Keuangan, atau Produksi yang berhak menutup kontrak SPK Subkon.'
        )) {
            return $denied;
        }

        $input = $this->readRequestData();
        $idCashoutSubkon = (int) ($input['id_cashout_subkon'] ?? 0);
        $alasan = (string) ($input['alasan'] ?? ($input['closed_reason'] ?? ''));
        $actorId = function_exists('user_id') && user_id() ? (int) user_id() : null;

        $result = $this->cashoutSubkonService->closeContract($idCashoutSubkon, $alasan, $actorId);

        return $this->respondFullJson($result, 'Kontrak SPK Subkon berhasil ditutup.');
    }

    public function replaceSubkon(): ResponseInterface
    {
        if ($denied = $this->ensureGroupAccess(
            self::ALLOWED_READ_GROUPS,
            'Hanya Admin, Keuangan, atau Produksi yang berhak mengganti subkon pada SPK Subkon.'
        )) {
            return $denied;
        }

        $input = $this->readRequestData();
        $idOldContract = (int) ($input['id_cashout_subkon'] ?? ($input['id_old_contract'] ?? ($input['replaced_from_id'] ?? 0)));
        $actorId = function_exists('user_id') && user_id() ? (int) user_id() : null;
        $file = $this->request->getFile('file_surat');

        $result = $this->cashoutSubkonService->replaceSubkon($idOldContract, $input, $actorId, $file);

        return $this->respondFullJson($result, 'Subkon berhasil diganti dan SPK baru berhasil dibuat.');
    }

    public function turunJatuhTempo(): ResponseInterface
    {
        if ($denied = $this->ensureGroupAccess(
            self::ALLOWED_KEUANGAN_GROUPS,
            'Hanya Admin atau divisi Keuangan yang berhak mencatat kontrabon / jatuh tempo.'
        )) {
            return $denied;
        }

        $input = $this->readRequestData();
        $result = $this->cashoutSubkonService->turunJatuhTempo(
            $input['id_cashout_subkon_detail'] ?? ($input['id_detail'] ?? null),
            $input['tanggal_jatuh_tempo'] ?? null,
            $input['berita_acara'] ?? null
        );

        return $this->respondSubkonDual($result, 'Tanggal Jatuh Tempo berhasil disimpan.');
    }

    public function ajukanSPP(): ResponseInterface
    {
        if ($denied = $this->ensureGroupAccess(
            self::ALLOWED_PRODUKSI_GROUPS,
            'Hanya Admin atau divisi Produksi yang berhak mengajukan SPP.'
        )) {
            return $denied;
        }

        $input = $this->readRequestData();
        $result = $this->cashoutSubkonService->ajukanSPP(
            $input['id_cashout_subkon_detail'] ?? ($input['id_detail'] ?? null),
            $input['spp_no'] ?? null,
            $input['spp_tgl'] ?? null
        );

        return $this->respondSubkonDual($result, 'Pengajuan SPP berhasil disimpan.');
    }

    public function ajukanPencairan(): ResponseInterface
    {
        if ($denied = $this->ensureGroupAccess(
            self::ALLOWED_KEUANGAN_GROUPS,
            'Hanya Admin atau divisi Keuangan yang berhak mengajukan ke Direksi.'
        )) {
            return $denied;
        }

        $input = $this->readRequestData();
        $result = $this->cashoutSubkonService->ajukanPencairan(
            $input['id_cashout_subkon_detail'] ?? ($input['id_detail'] ?? null),
            $input['spp_no'] ?? null,
            $input['spp_tgl'] ?? null,
            $input['pencairan_tgl'] ?? ($input['pengajuan_cair_tgl'] ?? null),
            $input['tgl_rencana_cair'] ?? ($input['pengajuan_cari_tgl_rencana_cair'] ?? null)
        );

        return $this->respondSubkonDual($result, 'Pengajuan Pencairan berhasil disimpan.');
    }

    public function pembayaran(): ResponseInterface
    {
        if ($denied = $this->ensureGroupAccess(
            self::ALLOWED_KEUANGAN_GROUPS,
            'Hanya Admin atau divisi Keuangan yang berhak mencatat pembayaran.'
        )) {
            return $denied;
        }

        $input = $this->readRequestData();
        $result = $this->cashoutSubkonService->pembayaran(
            $input['id_cashout_subkon_detail'] ?? ($input['id_detail'] ?? null),
            $input['cek_no'] ?? null,
            $input['cek_tgl'] ?? null
        );

        return $this->respondSubkonDual($result, 'Pembayaran berhasil disimpan.');
    }

    public function getHistory(): ResponseInterface
    {
        if ($denied = $this->ensureReadAccess()) {
            return $denied;
        }

        $input = $this->readRequestData();
        $result = $this->cashoutSubkonService->getHistory($input['id_cashout_subkon'] ?? null);

        return $this->respondSubkonDual($result, 'Riwayat cashout subkon berhasil dimuat.');
    }

    protected function extractDetailIds(array $input): array
    {
        $raw = $input['id_details'] ?? null;
        if (is_array($raw)) {
            return array_values(array_filter(array_map('intval', $raw), static fn (int $id): bool => $id > 0));
        }

        if (is_string($raw) && trim($raw) !== '') {
            return array_values(array_filter(
                array_map('intval', explode(',', $raw)),
                static fn (int $id): bool => $id > 0
            ));
        }

        $single = $input['id_detail'] ?? ($input['id_cashout_subkon_detail'] ?? null);
        if ($single !== null && $single !== '' && (int) $single > 0) {
            return [(int) $single];
        }

        return [];
    }

    protected function getCurrentUserGroupIds(): array
    {
        $userId = function_exists('user_id') ? (int) (user_id() ?? 0) : 0;
        if ($userId <= 0) {
            return [];
        }

        return $this->menuAccessService->getUserGroupIds($userId);
    }

    protected function ensureReadAccess(): ?ResponseInterface
    {
        $userId = function_exists('user_id') ? (int) (user_id() ?? 0) : 0;
        if ($userId <= 0) {
            return $this->error('Anda tidak memiliki akses ke fitur Cashout Subkon.', 403);
        }

        $groupIds = $this->menuAccessService->getUserGroupIds($userId);
        if (array_intersect($groupIds, self::ALLOWED_READ_GROUPS) !== []) {
            return null;
        }

        if ($this->menuAccessService->canAccessUrl($userId, self::MENU_URL)) {
            return null;
        }

        return $this->error('Anda tidak memiliki akses ke fitur Cashout Subkon.', 403);
    }

    protected function ensureGroupAccess(array $allowedGroups, string $deniedMessage): ?ResponseInterface
    {
        $groupIds = $this->getCurrentUserGroupIds();
        if ($groupIds === [] || array_intersect($groupIds, $allowedGroups) === []) {
            return $this->error($deniedMessage, 403);
        }

        return null;
    }

    protected function respondFullJson(array $result, string $defaultSuccessMessage, int $defaultErrorCode = 422): ResponseInterface
    {
        $status = (string) ($result['status'] ?? 'error');
        $message = (string) ($result['message'] ?? $defaultSuccessMessage);
        if ($status !== 'success') {
            $code = (int) ($result['status_code'] ?? $defaultErrorCode);

            return $this->error($message, $code, $result['errors'] ?? null);
        }

        $payload = $result;
        unset($payload['status'], $payload['message'], $payload['token'], $payload['status_code']);

        if (count($payload) === 1 && array_key_exists('data', $payload)) {
            $payload = $payload['data'];
        }

        return $this->success($payload === [] ? null : $payload, $message);
    }

    protected function respondSubkonDual(array $result, string $defaultSuccessMessage, int $errorCode = 422): ResponseInterface
    {
        if ($this->isRawFormat()) {
            return $this->respondFullJson($result, $defaultSuccessMessage, $errorCode);
        }

        $result['token'] = $result['token'] ?? csrf_hash();

        return $this->respond($result);
    }
}
