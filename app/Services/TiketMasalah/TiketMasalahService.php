<?php

namespace App\Services\TiketMasalah;

use App\Models\TiketMasalahModel;
use App\Models\TiketMasalahUserModel;
use App\Models\TiketMasalahFotoModel;
use App\Models\TiketMasalahProgressModel;
use App\Repositories\TiketMasalah\TiketMasalahRepository;
use App\Services\FileAccessService;
use App\Services\NotifikasiService;
use App\Services\Proyek\ActiveProyekService;
use App\Services\Settings\MenuAccessService;
use CodeIgniter\Database\BaseConnection;

class TiketMasalahService
{
    private const SUPERVISOR_GROUP_NAMES = ['admin', 'direksi', 'manager', 'supervisor'];
    private const SUPERVISOR_GROUP_IDS   = [1, 9];

    protected $tiketModel;
    protected $tiketUserModel;
    protected $tiketFotoModel;
    protected $tiketProgressModel;
    protected $repository;
    protected $db;
    protected $fileAccessService;
    protected $notifikasiService;
    protected ActiveProyekService $activeProyekService;
    protected ?MenuAccessService $menuAccessService;

    public function __construct(
        ?TiketMasalahRepository $repository = null,
        ?FileAccessService $fileAccessService = null,
        ?NotifikasiService $notifikasiService = null,
        ?BaseConnection $db = null,
        ?TiketMasalahModel $tiketModel = null,
        ?TiketMasalahUserModel $tiketUserModel = null,
        ?TiketMasalahFotoModel $tiketFotoModel = null,
        ?TiketMasalahProgressModel $tiketProgressModel = null,
        ?ActiveProyekService $activeProyekService = null,
        ?MenuAccessService $menuAccessService = null
    ) {
        $this->db                  = $db ?? \Config\Database::connect();
        $this->tiketModel          = $tiketModel ?? new TiketMasalahModel();
        $this->tiketUserModel      = $tiketUserModel ?? new TiketMasalahUserModel();
        $this->tiketFotoModel      = $tiketFotoModel ?? new TiketMasalahFotoModel();
        $this->tiketProgressModel  = $tiketProgressModel ?? new TiketMasalahProgressModel();
        $this->repository          = $repository ?? new TiketMasalahRepository($this->db);
        $this->fileAccessService   = $fileAccessService ?? new FileAccessService($this->db);
        $this->notifikasiService   = $notifikasiService ?? new NotifikasiService();
        $this->activeProyekService = $activeProyekService ?? new ActiveProyekService();
        $this->menuAccessService   = $menuAccessService;
    }

    public function getMetaPayload(?int $projectId = null, ?int $actorId = null): array
    {
        $effectiveProyekId = ($projectId !== null && $projectId > 0) ? $projectId : null;
        if ($effectiveProyekId === null) {
            $activeId = $this->activeProyekService->getActiveId();
            if ($activeId !== null && $activeId > 0) {
                $effectiveProyekId = $activeId;
            } else {
                $resolvedId = $this->activeProyekService->resolveOnRequest();
                $effectiveProyekId = ($resolvedId !== null && $resolvedId > 0) ? $resolvedId : null;
            }
        }

        $uid          = $this->resolveCurrentUserId($actorId);
        $isSupervisor = $uid > 0 ? $this->isUserSupervisor($uid) : false;

        return [
            'active_project_id' => $effectiveProyekId,
            'clusters'          => $effectiveProyekId !== null ? $this->repository->getClustersByProyek($effectiveProyekId) : [],
            'kavlings'          => $effectiveProyekId !== null ? $this->repository->getKavlingsByProyek($effectiveProyekId) : [],
            'others'            => $effectiveProyekId !== null ? $this->repository->getOthersByProyek($effectiveProyekId) : [],
            'divisions'         => $this->repository->getDivisions(),
            'creators'          => $this->repository->getCreators(),
            'users'             => $this->repository->getActiveUsers(),
            'status_options'    => [
                ['value' => 'active', 'label' => 'Aktif (Tanpa Selesai/Batal)'],
                ['value' => '', 'label' => 'Semua Status'],
                ['value' => 'draft', 'label' => 'Draft'],
                ['value' => 'dibuat', 'label' => 'Dibuat'],
                ['value' => 'dalam_proses', 'label' => 'Dalam Proses'],
                ['value' => 'hold', 'label' => 'Hold'],
                ['value' => 'selesai', 'label' => 'Selesai'],
                ['value' => 'batal', 'label' => 'Batal'],
            ],
            'prioritas_options' => [
                ['value' => 'urgent', 'label' => 'Urgent'],
                ['value' => 'medium', 'label' => 'Medium'],
                ['value' => 'normal', 'label' => 'Normal'],
                ['value' => 'low', 'label' => 'Low'],
                ['value' => 'laporan', 'label' => 'Laporan'],
            ],
            'others_tipe_options' => [
                ['value' => 'jalan', 'label' => 'Jalan'],
                ['value' => 'fasos', 'label' => 'Fasos'],
                ['value' => 'rth', 'label' => 'RTH'],
                ['value' => 'fasum', 'label' => 'Fasum'],
                ['value' => 'ruko', 'label' => 'Ruko'],
            ],
            'permissions' => [
                'can_view'       => true,
                'can_create'     => $uid > 0,
                'can_comment'    => $uid > 0,
                'can_manage_any' => $isSupervisor,
                'is_supervisor'  => $isSupervisor,
            ],
        ];
    }

    public function getListByRef(string $refType, int $refId, ?int $actorId = null): array
    {
        $uid  = $this->resolveCurrentUserId($actorId);
        $list = $this->repository->getListWithSummary($refType, $refId);
        foreach ($list as $item) {
            $item->foto_url_1 = !empty($item->foto_path_1)
                ? $this->buildSignedPhotoUrl((string) $item->foto_path_1, $uid)
                : null;
        }
        return $list;
    }

    public function getDetail(int $idTiket, ?int $actorId = null): ?object
    {
        $uid   = $this->resolveCurrentUserId($actorId);
        $tiket = $this->repository->getDetailFull($idTiket);
        if ($tiket) {
            foreach ($tiket->foto as $f) {
                $signedUrl       = $this->buildSignedPhotoUrl((string) $f->file_path, $uid);
                $f->url          = $signedUrl;
                $f->access_url   = $signedUrl;
                $f->download_url = $this->buildSignedPhotoUrl((string) $f->file_path, $uid, true);
            }
            $tiket->permissions = $this->buildTicketPermissions($tiket, $uid);
        }
        return $tiket;
    }

    public function getProgress(int $idTiket, int $limit = 10, int $offset = 0, ?int $actorId = null): array
    {
        $uid      = $this->resolveCurrentUserId($actorId);
        $limit    = max(1, min(100, $limit));
        $offset   = max(0, $offset);
        $progress = $this->repository->getProgressPaginated($idTiket, $limit, $offset);
        $total    = $this->repository->countProgress($idTiket);

        foreach ($progress as $p) {
            $p->foto_urls = [];
            if (!empty($p->foto_paths)) {
                $paths = array_filter(explode(';', (string) $p->foto_paths));
                foreach ($paths as $path) {
                    $p->foto_urls[] = $this->buildSignedPhotoUrl(trim($path), $uid);
                }
            }
        }

        return [
            'items'  => $progress,
            'total'  => $total,
            'limit'  => $limit,
            'offset' => $offset,
        ];
    }

    public function getDatatableData(array $params, ?int $actorId = null): array
    {
        $uid         = $this->resolveCurrentUserId($actorId);
        $queryParams = $this->buildDatatableQueryParams($params);

        $data = $this->repository->getDatatables($queryParams);
        $this->hydrateRowPhotoUrls($data, $uid);

        $recordsFiltered = $this->repository->countDatatables($queryParams);
        $recordsTotal    = $this->repository->countAll();

        return [
            'draw'            => (int) ($params['draw'] ?? 1),
            'recordsTotal'    => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data'            => $data,
        ];
    }

    public function getRawDatatableData(array $params, ?int $actorId = null): array
    {
        $uid     = $this->resolveCurrentUserId($actorId);
        $page    = max(1, (int) ($params['page'] ?? 1));
        $perPage = max(1, min(100, (int) ($params['per_page'] ?? 25)));
        $offset  = ($page - 1) * $perPage;

        $queryParams           = $this->buildDatatableQueryParams($params);
        $queryParams['limit']  = $perPage;
        $queryParams['offset'] = $offset;

        $items = $this->repository->getDatatables($queryParams);
        $this->hydrateRowPhotoUrls($items, $uid);

        $total        = $this->repository->countDatatables($queryParams);
        $totalAll     = $this->repository->countAll();
        $totalPages   = $total > 0 ? (int) ceil($total / $perPage) : 0;
        $statusCounts = $this->repository->countDatatableStatusSummary($queryParams);

        return [
            'items' => $items,
            'meta'  => [
                'page'        => $page,
                'per_page'    => $perPage,
                'total'       => $total,
                'total_pages' => $totalPages,
                'has_more'    => $page < $totalPages,
            ],
            'summary' => [
                'total'         => $total,
                'total_all'     => $totalAll,
                'status_counts' => $statusCounts,
            ],
        ];
    }

    public function createTiket(array $data, array $files, ?int $actorId = null): array
    {
        $this->db->transStart();

        $userId              = $this->resolveCurrentUserId($actorId);
        $data['pic_user_id'] = $userId;
        $data['status']      = !empty($data['is_draft']) ? 'draft' : 'dibuat';
        unset($data['is_draft']);

        // Fallback safeguard jika id_proyek kosong/0
        if (empty($data['id_proyek']) || (int) $data['id_proyek'] === 0) {
            $this->activeProyekService->bootstrapForRequest();
            $active = $this->activeProyekService->getActive();
            if ($active) {
                $data['id_proyek'] = $active->id_proyek;
            }
        }

        // Handle MySQL strict mode untuk tanggal_kunjungan (opsional)
        if (isset($data['tanggal_kunjungan']) && trim((string) $data['tanggal_kunjungan']) === '') {
            $data['tanggal_kunjungan'] = null;
        }

        $idTiket = $this->tiketModel->insert($data);

        // Upload photos
        $lok = 'uploads/tiket_masalah/' . date('Ymd') . '/';
        foreach ($files as $img) {
            if ($img->isValid() && !$img->hasMoved()) {
                $name = $img->getRandomName();
                $path = $this->fileAccessService->storeAs($img, $lok, $name);

                // compress image (server-side safety net)
                $absPath = $this->fileAccessService->privatePath($path);
                $this->compressImageIfPossible($absPath);

                $this->tiketFotoModel->insert([
                    'id_tiket_masalah' => $idTiket,
                    'file_path'        => $path,
                    'file_name'        => $img->getClientName(),
                    'uploaded_by'      => $userId,
                ]);
            }
        }

        // Assign users
        $assignedUsers = $data['assigned_users'] ?? [];
        if (!is_array($assignedUsers)) {
            $assignedUsers = array_filter(explode(',', (string) $assignedUsers));
        }

        // Notifikasi ke departemen user pembuat (hanya jika bukan draft)
        $actionUrl = (($data['ref_type'] ?? '') === 'kavling')
            ? 'siteplan/view?id_kavling=' . $data['ref_id'] . '&filter=Masalah&tiket_ref_type=kavling'
            : null;

        $userGroupId = $this->resolveUserGroupId($userId);
        if ($userGroupId && $data['status'] !== 'draft') {
            $this->notifikasiService->tambah_notif(
                $userGroupId,                   // group_target = departemen user
                'Tiket masalah baru: ' . substr((string) $data['keterangan'], 0, 80),
                $userId,                        // add_by
                ($data['ref_type'] ?? '') === 'kavling' ? $data['ref_id'] : null,
                null,                           // id_konsumen
                $this->notificationType((string) $data['ref_type'], (int) $data['ref_id'], (int) $idTiket, \App\Enums\NotificationEvent::TIKET_MASALAH_BARU), // type
                $data['id_proyek'] ?? null,     // id_proyek
                $actionUrl,
                \App\Enums\NotificationEvent::TIKET_MASALAH_BARU
            );
        }

        foreach ($assignedUsers as $uid) {
            $uid = (int) $uid;
            if ($uid > 0 && $uid != $userId) {
                $this->tiketUserModel->insert([
                    'id_tiket_masalah' => $idTiket,
                    'user_id'          => $uid,
                ]);

                // Cek departemen user yang di-assign
                $assigneeGroupId = $this->repository->getUserPrimaryGroupId($uid);

                // Deduplikasi: jika dia ada di departemen pembuat yang sudah dinotif, skip individual notif
                if ($userGroupId && $assigneeGroupId == $userGroupId) {
                    continue;
                }

                // Notify user
                $this->notifikasiService->tambah_notif_user(
                    $uid,
                    'Tiket masalah baru ditugaskan ke Anda: ' . substr((string) $data['keterangan'], 0, 50),
                    $userId,
                    ($data['ref_type'] ?? '') === 'kavling' ? $data['ref_id'] : null,
                    null,
                    $this->notificationType((string) $data['ref_type'], (int) $data['ref_id'], (int) $idTiket, \App\Enums\NotificationEvent::TIKET_MASALAH_ASSIGN),
                    $data['id_proyek'] ?? null,
                    $actionUrl,
                    \App\Enums\NotificationEvent::TIKET_MASALAH_ASSIGN
                );
            }
        }

        $this->db->transComplete();
        $isSuccess = $this->db->transStatus();

        $response = [
            'success' => $isSuccess,
            'id'      => $idTiket,
        ];

        if (!$isSuccess) {
            $dbError = $this->db->error();
            $response['message'] = 'Database Error: ' . ($dbError['message'] ?? 'Unknown error during transaction');
            log_message('error', 'DB Error (TiketMasalahService::createTiket): ' . print_r($dbError, true));
        }

        return $response;
    }

    public function updateTiket(int $idTiket, array $data, array $files, ?int $actorId = null): array
    {
        $tiket = $this->tiketModel->find($idTiket);
        if (!$tiket) {
            return ['success' => false, 'code' => 404, 'message' => 'Tiket tidak ditemukan'];
        }

        if (in_array($tiket->status, ['selesai', 'batal'], true)) {
            return ['success' => false, 'code' => 422, 'message' => 'Tiket sudah selesai atau dibatalkan, tidak dapat diedit'];
        }

        $userId       = $this->resolveCurrentUserId($actorId);
        $isCreator    = ((int) $tiket->pic_user_id === $userId);
        $isSupervisor = $this->isUserSupervisor($userId);

        if (!$isCreator && !$isSupervisor) {
            return ['success' => false, 'code' => 403, 'message' => 'Anda tidak memiliki hak akses untuk mengedit tiket ini'];
        }

        $this->db->transStart();

        $isDraftSebelum = ($tiket->status === 'draft');

        if ($isDraftSebelum) {
            $data['status'] = !empty($data['is_draft']) ? 'draft' : 'dibuat';
        } else {
            $data['status'] = $tiket->status; // pertahankan status tiket
        }
        unset($data['is_draft']);

        // Update user PIC to the one who takes over (or keeps it if creator)
        $data['pic_user_id'] = $userId;

        // Fallback safeguard
        if (empty($data['id_proyek']) || (int) $data['id_proyek'] === 0) {
            $data['id_proyek'] = $tiket->id_proyek;
        }

        // Handle MySQL strict mode untuk tanggal_kunjungan (opsional)
        if (isset($data['tanggal_kunjungan']) && trim((string) $data['tanggal_kunjungan']) === '') {
            $data['tanggal_kunjungan'] = null;
        }

        // Hapus foto jika ada
        $deletedIds = [];
        if (!empty($data['deleted_foto_ids'])) {
            $deletedIds = $data['deleted_foto_ids'];
            if (!is_array($deletedIds)) {
                $deletedIds = explode(',', (string) $deletedIds);
            }

            foreach ($deletedIds as $fid) {
                $foto = $this->tiketFotoModel->find($fid);
                if ($foto && $foto->id_tiket_masalah == $idTiket) {
                    $this->tiketFotoModel->delete($fid);
                }
            }
            unset($data['deleted_foto_ids']);
        }

        $hasExplicitAssignedArray = array_key_exists('assigned_users', $data) && is_array($data['assigned_users']);
        $assignedUsers            = $data['assigned_users'] ?? [];
        if (!is_array($assignedUsers)) {
            $assignedUsers = array_filter(explode(',', (string) $assignedUsers));
        }

        unset($data['id_tiket_masalah'], $data['format']);

        $this->tiketModel->update($idTiket, $data);

        // Upload photos (tambahan ke yang sudah ada)
        $lok = 'uploads/tiket_masalah/' . date('Ymd') . '/';
        foreach ($files as $img) {
            if ($img->isValid() && !$img->hasMoved()) {
                $name = $img->getRandomName();
                $path = $this->fileAccessService->storeAs($img, $lok, $name);

                $absPath = $this->fileAccessService->privatePath($path);
                $this->compressImageIfPossible($absPath);

                $this->tiketFotoModel->insert([
                    'id_tiket_masalah' => $idTiket,
                    'file_path'        => $path,
                    'file_name'        => $img->getClientName(),
                    'uploaded_by'      => $userId,
                ]);
            }
        }

        // Log history (progress) if it was NOT a draft
        if (!$isDraftSebelum) {
            $changes = [];
            if (isset($data['keterangan']) && $data['keterangan'] != $tiket->keterangan) {
                $changes[] = 'keterangan masalah';
            }
            if (isset($data['prioritas']) && $data['prioritas'] != $tiket->prioritas) {
                $prioSebelum = strtoupper((string) $tiket->prioritas);
                $prioSesudah = strtoupper((string) $data['prioritas']);
                $changes[]   = "prioritas ($prioSebelum &rarr; $prioSesudah)";
            }
            if (!empty($files) || !empty($deletedIds)) {
                $changes[] = 'lampiran foto';
            }

            if (!empty($changes)) {
                $ketProgress = 'Tiket diperbarui (perubahan pada: ' . implode(', ', $changes) . ').';
                $this->tiketProgressModel->insert([
                    'id_tiket_masalah' => $idTiket,
                    'user_id'          => $userId,
                    'keterangan'       => $ketProgress,
                    'status_sebelum'   => $tiket->status,
                    'status_sesudah'   => $tiket->status,
                    'is_pin_requested' => 0,
                    'foto_paths'       => null,
                ]);
            }
        }

        // Assigned users di update
        if ($hasExplicitAssignedArray || !empty($assignedUsers)) {
            $this->tiketUserModel->where('id_tiket_masalah', $idTiket)->delete();

            foreach ($assignedUsers as $uid) {
                $uid = (int) $uid;
                if ($uid > 0 && $uid != $userId) {
                    $this->tiketUserModel->insert([
                        'id_tiket_masalah' => $idTiket,
                        'user_id'          => $uid,
                    ]);
                }
            }
        }

        // Notifikasi jika tiket aktif (bukan draft)
        if ($data['status'] !== 'draft') {
            $refType   = (string) ($data['ref_type'] ?? $tiket->ref_type);
            $refId     = (int) ($data['ref_id'] ?? $tiket->ref_id);
            $actionUrl = ($refType === 'kavling') ? 'siteplan/view?id_kavling=' . $refId . '&filter=Masalah&tiket_ref_type=kavling' : null;
            $msgNotif  = $isDraftSebelum ? 'Tiket masalah baru (dari draft): ' : 'Pembaruan tiket masalah: ';

            $userGroupId = $this->resolveUserGroupId($userId);
            if ($userGroupId) {
                $this->notifikasiService->tambah_notif(
                    $userGroupId,
                    $msgNotif . substr((string) ($data['keterangan'] ?? $tiket->keterangan), 0, 80),
                    $userId,
                    $refType === 'kavling' ? $refId : null,
                    null,
                    $this->notificationType($refType, $refId, $idTiket, \App\Enums\NotificationEvent::TIKET_MASALAH_UPDATE),
                    $data['id_proyek'] ?? null,
                    $actionUrl,
                    \App\Enums\NotificationEvent::TIKET_MASALAH_UPDATE
                );
            }

            $assignedRows = $this->tiketUserModel->where('id_tiket_masalah', $idTiket)->findAll();
            foreach ($assignedRows as $row) {
                $uid = $row->user_id;
                if ($uid != $userId) {
                    $assigneeGroupId = $this->repository->getUserPrimaryGroupId((int) $uid);
                    if ($userGroupId && $assigneeGroupId == $userGroupId) {
                        continue;
                    }
                    $this->notifikasiService->tambah_notif_user(
                        $uid,
                        'Tiket masalah ditugaskan ke Anda: ' . substr((string) ($data['keterangan'] ?? $tiket->keterangan), 0, 50),
                        $userId,
                        $refType === 'kavling' ? $refId : null,
                        null,
                        $this->notificationType($refType, $refId, $idTiket, \App\Enums\NotificationEvent::TIKET_MASALAH_UPDATE),
                        $data['id_proyek'] ?? null,
                        $actionUrl,
                        \App\Enums\NotificationEvent::TIKET_MASALAH_UPDATE
                    );
                }
            }
        }

        $this->db->transComplete();

        return [
            'success' => $this->db->transStatus(),
        ];
    }

    public function addProgress(int $idTiket, array $data, array $files, ?int $actorId = null): array
    {
        $tiket = $this->tiketModel->find($idTiket);
        if (!$tiket) {
            return ['success' => false, 'code' => 404, 'message' => 'Tiket tidak ditemukan'];
        }

        if (in_array($tiket->status, ['selesai', 'batal'], true)) {
            return ['success' => false, 'code' => 422, 'message' => 'Tiket sudah selesai atau dibatalkan, tidak dapat diubah'];
        }

        $userId  = $this->resolveCurrentUserId($actorId);
        $groupId = $this->resolveUserGroupId($userId);
        $isPic   = $this->isTicketPic($tiket, $userId, $groupId);

        $statusSebelum = $tiket->status;
        $statusSesudah = isset($data['status']) && trim((string) $data['status']) !== ''
            ? trim((string) $data['status'])
            : null;

        if ($statusSesudah !== null && !in_array($statusSesudah, ['draft', 'dibuat', 'dalam_proses', 'hold', 'selesai', 'batal'], true)) {
            return ['success' => false, 'code' => 422, 'message' => 'Status tiket tidak valid'];
        }

        if ($statusSesudah !== null && $statusSesudah !== $statusSebelum && !$isPic) {
            return ['success' => false, 'code' => 403, 'message' => 'Hanya PIC yang dapat mengubah status tiket'];
        }

        $this->db->transStart();

        if ($statusSesudah === null && $statusSebelum === 'dibuat') {
            $statusSesudah = 'dalam_proses';
            $this->tiketModel->update($idTiket, ['status' => $statusSesudah]);
        } elseif ($statusSesudah !== null && $statusSesudah !== $statusSebelum) {
            $this->tiketModel->update($idTiket, ['status' => $statusSesudah]);
        } else {
            $statusSesudah = null;
            $statusSebelum = null;
        }

        // Upload photos
        $lok       = 'uploads/tiket_masalah/' . date('Ymd') . '/';
        $fotoPaths = [];
        foreach ($files as $img) {
            if ($img->isValid() && !$img->hasMoved()) {
                $name = $img->getRandomName();
                $path = $this->fileAccessService->storeAs($img, $lok, $name);

                // compress image
                $absPath = $this->fileAccessService->privatePath($path);
                $this->compressImageIfPossible($absPath);

                $fotoPaths[] = $path;
            }
        }

        $this->tiketProgressModel->insert([
            'id_tiket_masalah' => $idTiket,
            'user_id'          => $userId,
            'keterangan'       => $data['keterangan'] ?? '',
            'status_sebelum'   => $statusSebelum,
            'status_sesudah'   => $statusSesudah,
            'is_pin_requested' => !empty($data['is_pin_requested']) ? 1 : 0,
            'foto_paths'       => !empty($fotoPaths) ? implode(';', $fotoPaths) : null,
        ]);

        // Notifications
        $assignedUsers = $this->tiketUserModel->where('id_tiket_masalah', $idTiket)->findAll();
        $notifyUids    = array_map(static fn ($u) => $u->user_id, $assignedUsers);
        if (!in_array($tiket->pic_user_id, $notifyUids)) {
            $notifyUids[] = $tiket->pic_user_id;
        }

        $actionUrl = ($tiket->ref_type === 'kavling')
            ? 'siteplan/view?id_kavling=' . $tiket->ref_id . '&filter=Masalah&tiket_ref_type=kavling'
            : null;

        foreach ($notifyUids as $uid) {
            if ($uid != $userId) {
                $this->notifikasiService->tambah_notif_user(
                    $uid,
                    'Update progress pada tiket masalah: ' . substr((string) ($data['keterangan'] ?? ''), 0, 50),
                    $userId,
                    $tiket->ref_type === 'kavling' ? $tiket->ref_id : null,
                    null,
                    $this->notificationType((string) $tiket->ref_type, (int) $tiket->ref_id, $idTiket, \App\Enums\NotificationEvent::TIKET_MASALAH_UPDATE),
                    $tiket->id_proyek ?? null,
                    $actionUrl,
                    \App\Enums\NotificationEvent::TIKET_MASALAH_UPDATE
                );
            }
        }

        $this->db->transComplete();

        return [
            'success' => $this->db->transStatus(),
        ];
    }

    public function togglePinProgress(int $idProgress, ?int $actorId = null): array
    {
        $progress = $this->tiketProgressModel->find($idProgress);
        if (!$progress) {
            return ['success' => false, 'code' => 404, 'message' => 'Progress tidak ditemukan'];
        }

        $idTiket = (int) $progress->id_tiket_masalah;
        $tiket   = $this->tiketModel->find($idTiket);
        if (!$tiket) {
            return ['success' => false, 'code' => 404, 'message' => 'Tiket tidak ditemukan'];
        }

        $userId  = $this->resolveCurrentUserId($actorId);
        $groupId = $this->resolveUserGroupId($userId);
        $isPic   = $this->isTicketPic($tiket, $userId, $groupId);

        if (!$isPic) {
            return ['success' => false, 'code' => 403, 'message' => 'Hanya PIC yang dapat pin atau unpin progress'];
        }

        // Jika saat ini belum dipin, kita akan pin. Cek kuota.
        if ((int) $progress->is_pinned === 0) {
            $pinnedCount = $this->tiketProgressModel
                ->where('id_tiket_masalah', $idTiket)
                ->where('is_pinned', 1)
                ->countAllResults();

            if ($pinnedCount >= 3) {
                return ['success' => false, 'code' => 422, 'message' => 'Maksimal 3 progress yang dapat di-pin'];
            }
            $newStatus = 1;
        } else {
            // Jika saat ini sudah dipin, kita akan unpin.
            $newStatus = 0;
        }

        $this->tiketProgressModel->update($idProgress, ['is_pinned' => $newStatus]);

        return ['success' => true, 'is_pinned' => $newStatus];
    }

    private function notificationType(string $refType, int $refId, int $idTiket, ?string $eventType = null): string
    {
        $base = 'tiket_masalah|' . $refType . '|' . $refId . '|' . $idTiket;
        return $eventType ? $base . '|' . $eventType : $base;
    }

    public function getRefInfo(string $refType, int $refId): ?object
    {
        return $this->repository->getRefInfo($refType, $refId);
    }

    public function getUserList(): array
    {
        return $this->repository->getActiveUsers();
    }

    public function getCreatorList(): array
    {
        return $this->repository->getCreators();
    }

    public function getDivisionList(): array
    {
        return $this->repository->getDivisions();
    }

    public function createOthersArea(array $params, int $userId): array
    {
        $idJalan   = (int) ($params['id_jalan'] ?? 0);
        $rawPoints = $params['points'] ?? '';
        $tipe      = trim((string) ($params['tipe'] ?? ''));
        $nama      = trim((string) ($params['nama'] ?? ''));

        if (is_array($rawPoints)) {
            $pointList = array_values(array_filter(array_map(static fn ($point) => trim((string) $point), $rawPoints), static function ($point) {
                return $point !== '';
            }));
        } else {
            $pointList = array_values(array_filter(array_map('trim', explode(',', (string) $rawPoints)), static function ($point) {
                return $point !== '';
            }));
        }

        if (count($pointList) < 6 || count($pointList) % 2 !== 0) {
            return ['success' => false, 'message' => 'Seleksi manual minimal 3 titik', 'code' => 400];
        }

        if (!in_array($tipe, ['jalan', 'fasos', 'rth', 'fasum', 'ruko'], true)) {
            return ['success' => false, 'message' => 'Tipe tidak valid', 'code' => 400];
        }

        $now    = date('Y-m-d H:i:s');
        $fields = [
            'id_jalan'            => $idJalan > 0 ? $idJalan : null,
            'tipe'                => $tipe,
            'nama'                => $nama !== '' ? $nama : null,
            'scope'               => 'masalah',
            'points'              => implode(',', $pointList),
            'planning_add_by'     => $userId,
            'planning_created_at' => $now,
            'planning_edit_by'    => $userId,
            'planning_updated_at' => $now,
            'produksi_add_by'     => $userId,
            'produksi_created_at' => $now,
            'produksi_edit_by'    => $userId,
            'produksi_updated_at' => $now,
            'legal_add_by'        => $userId,
            'legal_created_at'    => $now,
            'legal_edit_by'       => $userId,
            'legal_updated_at'    => $now,
        ];

        $insertId = $this->repository->insertOthersArea($fields);

        return ['success' => true, 'id' => $insertId];
    }

    private function buildDatatableQueryParams(array $params): array
    {
        $limit  = (int) ($params['length'] ?? 10);
        $offset = (int) ($params['start'] ?? 0);

        $search = '';
        if (isset($params['search'])) {
            if (is_array($params['search'])) {
                $search = (string) ($params['search']['value'] ?? '');
            } else {
                $search = (string) $params['search'];
            }
        }

        $orderColIdx = $params['order'][0]['column'] ?? null;
        $orderDir    = $params['order'][0]['dir'] ?? 'desc';

        $orderColName = 'tm.created_at';
        $columns      = [
            0 => null, // action
            1 => null, // no
            2 => 'lokasi',
            3 => 'tm.keterangan',
            4 => 'tm.tanggal_masalah',
            5 => 'u.username',
            6 => null, // assigned users
            7 => 'tm.status',
            8 => 'tm.prioritas',
        ];

        if ($orderColIdx !== null && isset($columns[$orderColIdx])) {
            $orderColName = $columns[$orderColIdx];
        }

        if (!empty($params['sort_by'])) {
            $sortMap = [
                'created_at'      => 'tm.created_at',
                'tanggal_masalah' => 'tm.tanggal_masalah',
                'lokasi'          => 'lokasi',
                'keterangan'      => 'tm.keterangan',
                'pic_username'    => 'u.username',
                'status'          => 'tm.status',
                'prioritas'       => 'tm.prioritas',
            ];
            $sortKey = (string) $params['sort_by'];
            if (isset($sortMap[$sortKey])) {
                $orderColName = $sortMap[$sortKey];
            }
        }

        if (!empty($params['sort_dir'])) {
            $orderDir = strtolower((string) $params['sort_dir']) === 'asc' ? 'asc' : 'desc';
        } else {
            $orderDir = strtolower((string) $orderDir) === 'asc' ? 'asc' : 'desc';
        }

        return [
            'limit'            => $limit,
            'offset'           => $offset,
            'search'           => trim($search),
            'order_by'         => $orderColName,
            'order_dir'        => $orderDir,
            'filter_status'    => $params['filter_status'] ?? null,
            'filter_prioritas' => $params['filter_prioritas'] ?? null,
            'filter_proyek'    => $params['filter_proyek'] ?? null,
            'filter_cluster'   => $params['filter_cluster'] ?? null,
            'filter_kavling'   => $params['filter_kavling'] ?? null,
            'filter_periode'   => $params['filter_periode'] ?? null,
            'filter_pembuat'   => $params['filter_pembuat'] ?? null,
            'filter_divisi'    => $params['filter_divisi'] ?? null,
        ];
    }

    private function hydrateRowPhotoUrls(array $rows, int $uid): void
    {
        foreach ($rows as $row) {
            $row->foto_urls = [];
            if (!empty($row->foto_paths)) {
                $paths = array_filter(explode('||', (string) $row->foto_paths));
                foreach ($paths as $path) {
                    $row->foto_urls[] = $this->buildSignedPhotoUrl(trim($path), $uid);
                }
            }
        }
    }

    private function buildSignedPhotoUrl(string $path, int $uid, bool $download = false): string
    {
        if ($uid > 0) {
            return $this->fileAccessService->signedPathUrl('tiket_masalah', $path, 3600, false, $download, $uid);
        }

        return $this->fileAccessService->pathUrl('tiket_masalah', $path, $download);
    }

    /**
     * @return array{can_edit: bool, can_change_status: bool, can_pin: bool, can_comment: bool}
     */
    private function buildTicketPermissions(object $tiket, int $uid): array
    {
        $isClosed     = in_array((string) ($tiket->status ?? ''), ['selesai', 'batal'], true);
        $groupId      = $this->resolveUserGroupId($uid);
        $isCreator    = $uid > 0 && ((int) ($tiket->pic_user_id ?? 0) === $uid);
        $isSupervisor = $uid > 0 && $this->isUserSupervisor($uid);
        $isPic        = $uid > 0 && $this->isTicketPic($tiket, $uid, $groupId);

        return [
            'can_edit'          => !$isClosed && ($isCreator || $isSupervisor),
            'can_change_status' => !$isClosed && $isPic,
            'can_pin'           => $isPic,
            'can_comment'       => !$isClosed && $uid > 0,
        ];
    }

    private function resolveCurrentUserId(?int $actorId = null): int
    {
        if ($actorId !== null && $actorId > 0) {
            return $actorId;
        }

        if (function_exists('user_id')) {
            try {
                $uid = (int) (user_id() ?? 0);
                if ($uid > 0) {
                    return $uid;
                }
            } catch (\Throwable) {
                // Fallback to session in isolated contexts
            }
        }

        return (int) (session()->get('logged_in') ?? 0);
    }

    private function resolveUserGroupId(int $userId): ?int
    {
        $sessionGroupId = (int) (session()->get('group_id') ?? 0);
        if ($sessionGroupId > 0) {
            return $sessionGroupId;
        }

        if ($userId > 0) {
            return $this->repository->getUserPrimaryGroupId($userId);
        }

        return null;
    }

    private function isTicketPic(object $tiket, int $userId, ?int $primaryGroupId = null): bool
    {
        if ($userId <= 0) {
            return false;
        }

        if ((int) ($tiket->pic_user_id ?? 0) === $userId) {
            return true;
        }

        return $this->isUserAdmin($userId, $primaryGroupId) || $this->isUserSupervisor($userId);
    }

    private function isUserAdmin(int $userId, ?int $primaryGroupId = null): bool
    {
        if ($userId <= 0) {
            return false;
        }

        if ($primaryGroupId === 1) {
            return true;
        }

        $groupIds = $this->resolveUserGroupIds($userId);
        if (in_array(1, $groupIds, true)) {
            return true;
        }

        if (function_exists('in_groups') && function_exists('user_id')) {
            try {
                if ((int) (user_id() ?? 0) === $userId && in_groups(['Admin', '1'])) {
                    return true;
                }
            } catch (\Throwable) {
                // Ignore in isolated test contexts
            }
        }

        return false;
    }

    private function isUserSupervisor(int $userId): bool
    {
        if ($userId <= 0) {
            return false;
        }

        if (function_exists('in_groups') && function_exists('user_id')) {
            try {
                if ((int) (user_id() ?? 0) === $userId && in_groups(['Admin', 'Direksi', 'Manager', 'Supervisor'])) {
                    return true;
                }
            } catch (\Throwable) {
                // Fallback to repository/MenuAccessService below
            }
        }

        $groupIds = $this->resolveUserGroupIds($userId);
        if (array_intersect(self::SUPERVISOR_GROUP_IDS, $groupIds) !== []) {
            return true;
        }

        if ($groupIds !== []) {
            try {
                $divisions = $this->repository->getDivisions();
                foreach ($divisions as $division) {
                    $divId   = (int) ($division->id ?? 0);
                    $divName = strtolower(trim((string) ($division->name ?? '')));
                    if (in_array($divId, $groupIds, true) && in_array($divName, self::SUPERVISOR_GROUP_NAMES, true)) {
                        return true;
                    }
                }
            } catch (\Throwable) {
                return false;
            }
        }

        return false;
    }

    /**
     * @return int[]
     */
    private function resolveUserGroupIds(int $userId): array
    {
        $groupIds = [];

        try {
            $menuAccess = $this->menuAccessService ?? new MenuAccessService();
            $groupIds   = $menuAccess->getUserGroupIds($userId);
        } catch (\Throwable) {
            $groupIds = [];
        }

        $primaryGroupId = $this->repository->getUserPrimaryGroupId($userId);
        if ($primaryGroupId !== null && $primaryGroupId > 0 && !in_array($primaryGroupId, $groupIds, true)) {
            $groupIds[] = $primaryGroupId;
        }

        return array_values(array_unique(array_map('intval', $groupIds)));
    }

    private function compressImageIfPossible(string $absolutePath): void
    {
        if (!is_file($absolutePath)) {
            return;
        }

        $size = @getimagesize($absolutePath);
        if (!$size) {
            return;
        }

        [$width, $height] = $size;
        $maxDimension     = 1920;

        try {
            $image = \Config\Services::image()->withFile($absolutePath);
            if ($width > $maxDimension || $height > $maxDimension) {
                $image->resize($maxDimension, $maxDimension, true, 'auto');
            }
            $image->save($absolutePath, 78);
        } catch (\Throwable $e) {
            log_message('warning', 'Gagal kompres foto tiket masalah: ' . $e->getMessage());
        }
    }
}
