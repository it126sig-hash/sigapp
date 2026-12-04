<?php

namespace App\Services\Siteplan;

use App\Data\NotificationAudience;
use App\Data\NotificationData;
use App\Enums\NotificationEvent;
use App\Exceptions\ServiceException;
use App\Repositories\Siteplan\TargetKerjaRepository;
use App\Services\Notifikasi\NotifikasiService;
use CodeIgniter\Database\BaseConnection;
use DateTimeImmutable;

class TargetKerjaService
{
    public const VALID_URGENSI       = ['rendah', 'normal', 'tinggi', 'urgent'];
    public const VALID_STATUS        = ['aktif', 'selesai', 'batal'];
    public const VALID_SORTS         = ['deadline_asc', 'updated_desc', 'urgensi_desc'];
    public const MAX_CANVAS_OVERLAYS = 3;

    private const URGENSI_LABELS = [
        'rendah' => 'Rendah',
        'normal' => 'Normal',
        'tinggi' => 'Tinggi',
        'urgent' => 'Urgent',
    ];

    private const STATUS_LABELS = [
        'aktif'   => 'Aktif',
        'selesai' => 'Selesai',
        'batal'   => 'Batal',
    ];

    protected BaseConnection $db;
    protected TargetKerjaRepository $repository;
    protected NotifikasiService $notifikasiService;

    public function __construct(
        ?TargetKerjaRepository $repository = null,
        ?NotifikasiService $notifikasiService = null,
        ?BaseConnection $db = null
    ) {
        $this->db                = $db ?? \Config\Database::connect();
        $this->repository        = $repository ?? new TargetKerjaRepository($this->db);
        $this->notifikasiService = $notifikasiService ?? new NotifikasiService();
    }

    public function getMeta(int $idProyek): array
    {
        if ($idProyek <= 0) {
            throw new ServiceException('Proyek tidak valid.', 422, ['id_proyek' => 'Proyek harus diisi.']);
        }

        $colorConfigs   = $this->repository->getUrgensiColorConfigs();
        $urgensiOptions = [];
        foreach (self::VALID_URGENSI as $value) {
            $cfg = $colorConfigs[$value] ?? [
                'config_name' => 'Target Kerja ' . self::URGENSI_LABELS[$value],
                'fill'        => '#2563eb',
                'stroke'      => '#2563eb',
                'strokeWidth' => 3,
                'dashed'      => '',
            ];
            $urgensiOptions[] = [
                'value'       => $value,
                'label'       => self::URGENSI_LABELS[$value],
                'config_name' => $cfg['config_name'],
                'fill'        => $cfg['fill'],
                'stroke'      => $cfg['stroke'],
                'strokeWidth' => (int) $cfg['strokeWidth'],
                'dashed'      => $cfg['dashed'],
            ];
        }

        $statusOptions = [];
        foreach (self::VALID_STATUS as $value) {
            $statusOptions[] = [
                'value' => $value,
                'label' => self::STATUS_LABELS[$value],
            ];
        }

        return [
            'users'               => $this->repository->getActiveUsersWithRoles(),
            'kavlings'            => $this->repository->getProjectKavlingOptions($idProyek),
            'urgensi_options'     => $urgensiOptions,
            'status_options'      => $statusOptions,
            'max_canvas_overlays' => self::MAX_CANVAS_OVERLAYS,
        ];
    }

    public function list(int $idProyek, array $filters = []): array
    {
        if ($idProyek <= 0) {
            throw new ServiceException('Proyek tidak valid.', 422, ['id_proyek' => 'Proyek harus diisi.']);
        }

        $status  = strtolower(trim((string) ($filters['status'] ?? 'aktif')));
        $urgensi = strtolower(trim((string) ($filters['urgensi'] ?? '')));
        $q       = trim((string) ($filters['q'] ?? ''));
        $sort    = strtolower(trim((string) ($filters['sort'] ?? 'deadline_asc')));

        if ($status === '') {
            $status = 'aktif';
        }
        if ($status !== 'all' && ! in_array($status, self::VALID_STATUS, true)) {
            throw new ServiceException('Status filter tidak valid.', 422, ['status' => 'Status harus salah satu dari: aktif, selesai, batal.']);
        }

        if ($urgensi !== '' && ! in_array($urgensi, self::VALID_URGENSI, true)) {
            throw new ServiceException('Urgensi filter tidak valid.', 422, ['urgensi' => 'Urgensi harus salah satu dari: rendah, normal, tinggi, urgent.']);
        }

        if (! in_array($sort, self::VALID_SORTS, true)) {
            $sort = 'deadline_asc';
        }

        $repoFilters = [
            'status'  => $status,
            'urgensi' => $urgensi,
            'q'       => $q,
            'sort'    => $sort,
        ];

        $rawPage     = isset($filters['page']) ? (int) $filters['page'] : 0;
        $rawPerPage  = isset($filters['per_page']) ? (int) $filters['per_page'] : 0;
        $isPaginated = $rawPage > 0 || $rawPerPage > 0;

        if (! $isPaginated) {
            return [
                'items'  => $this->repository->listByProyek($idProyek, $repoFilters),
                'counts' => $this->repository->countByStatus($idProyek),
            ];
        }

        $page    = max(1, $rawPage > 0 ? $rawPage : 1);
        $perPage = max(1, min(100, $rawPerPage > 0 ? $rawPerPage : 20));
        $total   = $this->repository->countByProyek($idProyek, $repoFilters);
        $items   = $total > 0
            ? $this->repository->listByProyek($idProyek, $repoFilters + [
                'page'     => $page,
                'per_page' => $perPage,
            ])
            : [];
        $totalPages = $total > 0 ? (int) ceil($total / $perPage) : 0;

        return [
            'items'  => $items,
            'counts' => $this->repository->countByStatus($idProyek),
            'meta'   => [
                'page'        => $page,
                'per_page'    => $perPage,
                'total'       => $total,
                'total_pages' => $totalPages,
                'last_page'   => $totalPages,
            ],
        ];
    }

    public function detail(int $id, int $idProyek): array
    {
        if ($id <= 0) {
            throw new ServiceException('ID target kerja tidak valid.', 422, ['id' => 'ID target kerja tidak valid.']);
        }
        if ($idProyek <= 0) {
            throw new ServiceException('Proyek tidak valid.', 422, ['id_proyek' => 'Proyek harus diisi.']);
        }

        $detail = $this->repository->findDetail($id);
        if ($detail === null || (int) $detail['id_proyek'] !== $idProyek) {
            throw new ServiceException('Target kerja tidak ditemukan.', 404);
        }

        return $detail;
    }

    public function resolveProjectId(int $id): ?int
    {
        if ($id <= 0) {
            return null;
        }

        $row = $this->repository->findById($id);

        return $row !== null ? (int) $row['id_proyek'] : null;
    }

    public function save(array $payload, int $actorUserId): array
    {
        if ($actorUserId <= 0) {
            throw new ServiceException('Pengguna tidak terautentikasi.', 401);
        }

        $id            = (int) ($payload['id'] ?? 0);
        $isEdit        = $id > 0;
        $idProyek      = (int) ($payload['id_proyek'] ?? 0);
        $namaTarget    = trim((string) ($payload['nama_target'] ?? ''));
        $deskripsiRaw  = isset($payload['deskripsi']) ? trim((string) $payload['deskripsi']) : null;
        $deskripsi     = ($deskripsiRaw !== null && $deskripsiRaw !== '') ? $deskripsiRaw : null;
        $tanggalTarget = trim((string) ($payload['tanggal_target'] ?? ''));
        $urgensiRaw    = strtolower(trim((string) ($payload['urgensi'] ?? 'normal')));
        $urgensi       = $urgensiRaw !== '' ? $urgensiRaw : 'normal';
        $hasStatusKey  = array_key_exists('status', $payload) && trim((string) $payload['status']) !== '';
        $status        = $hasStatusKey ? strtolower(trim((string) $payload['status'])) : 'aktif';

        $kavlingIds = $this->normalizeIdList($payload['kavling_ids'] ?? []);
        $picUserIds = $this->normalizeIdList($payload['pic_user_ids'] ?? []);

        $errors = [];
        if ($idProyek <= 0) {
            $errors['id_proyek'] = 'Proyek harus diisi.';
        }
        if ($namaTarget === '') {
            $errors['nama_target'] = 'Nama target kerja wajib diisi.';
        } elseif (mb_strlen($namaTarget) > 255) {
            $errors['nama_target'] = 'Nama target kerja maksimal 255 karakter.';
        }
        if (! $this->isValidDate($tanggalTarget)) {
            $errors['tanggal_target'] = 'Tanggal target wajib berformat YYYY-MM-DD yang valid.';
        }
        if (! in_array($urgensi, self::VALID_URGENSI, true)) {
            $errors['urgensi'] = 'Urgensi harus salah satu dari: rendah, normal, tinggi, urgent.';
        }
        if (! in_array($status, self::VALID_STATUS, true)) {
            $errors['status'] = 'Status harus salah satu dari: aktif, selesai, batal.';
        }

        if ($errors !== []) {
            $message = implode(' ', array_values($errors));
            throw new ServiceException($message, 422, $errors);
        }

        $existing       = null;
        $existingPicIds = [];
        if ($isEdit) {
            $existing = $this->repository->findById($id);
            if ($existing === null || (int) $existing['id_proyek'] !== $idProyek) {
                throw new ServiceException('Target kerja tidak ditemukan.', 404);
            }
            if (! $hasStatusKey) {
                $status = (string) ($existing['status'] ?? 'aktif');
            }
            $existingPicIds = $this->repository->getPicUserIds($id);
        }

        if ($kavlingIds !== []) {
            $validKavlingIds   = $this->repository->validateKavlingIdsInProyek($idProyek, $kavlingIds);
            $invalidKavlingIds = array_values(array_diff($kavlingIds, $validKavlingIds));
            if ($invalidKavlingIds !== []) {
                throw new ServiceException(
                    'Terdapat kavling yang tidak termasuk dalam proyek ini.',
                    422,
                    ['kavling_ids' => 'Kavling ID tidak valid untuk proyek ini: ' . implode(', ', $invalidKavlingIds)]
                );
            }
            $kavlingIds = $validKavlingIds;
        }

        if ($picUserIds !== []) {
            $validPicIds   = $this->repository->getValidActiveUserIds($picUserIds);
            $invalidPicIds = array_values(array_diff($picUserIds, $validPicIds));
            if ($invalidPicIds !== []) {
                throw new ServiceException(
                    'Terdapat PIC yang tidak ditemukan atau tidak aktif.',
                    422,
                    ['pic_user_ids' => 'User ID PIC tidak valid atau tidak aktif: ' . implode(', ', $invalidPicIds)]
                );
            }
            $picUserIds = $validPicIds;
        }

        $this->db->transStart();

        try {
            if ($isEdit) {
                $this->repository->updateTarget($id, [
                    'nama_target'    => $namaTarget,
                    'deskripsi'      => $deskripsi,
                    'tanggal_target' => $tanggalTarget,
                    'urgensi'        => $urgensi,
                    'status'         => $status,
                    'updated_by'     => $actorUserId,
                ]);
                $targetId = $id;
            } else {
                $targetId = $this->repository->createTarget([
                    'id_proyek'      => $idProyek,
                    'nama_target'    => $namaTarget,
                    'deskripsi'      => $deskripsi,
                    'tanggal_target' => $tanggalTarget,
                    'urgensi'        => $urgensi,
                    'status'         => $status,
                    'created_by'     => $actorUserId,
                    'updated_by'     => $actorUserId,
                ]);
            }

            if ($targetId <= 0) {
                $this->db->transRollback();
                throw new ServiceException('Gagal menyimpan target kerja.', 500);
            }

            $this->repository->syncKavlings($targetId, $kavlingIds);
            $this->repository->syncPics($targetId, $picUserIds);

            $this->db->transComplete();

            if ($this->db->transStatus() === false) {
                throw new ServiceException('Gagal menyimpan target kerja.', 500);
            }
        } catch (\Throwable $e) {
            if ($this->db->transDepth > 0) {
                $this->db->transRollback();
            }
            throw $e;
        }

        // Kirim notifikasi penugasan PIC (create: semua PIC, edit: hanya PIC baru; tanpa actor sendiri)
        $assignedPicIds = $isEdit
            ? array_values(array_diff($picUserIds, $existingPicIds))
            : $picUserIds;

        $recipientIds = $this->excludeActor($assignedPicIds, $actorUserId);
        if ($recipientIds !== []) {
            $urgensiLabel = self::URGENSI_LABELS[$urgensi] ?? ucfirst($urgensi);
            $message      = sprintf(
                'Anda ditugaskan sebagai PIC Target Kerja "%s" (Target: %s, Urgensi: %s).',
                $namaTarget,
                $tanggalTarget,
                $urgensiLabel
            );
            $this->dispatchNotification(
                eventType: NotificationEvent::TARGET_KERJA_ASSIGN,
                message: $message,
                actorUserId: $actorUserId,
                idProyek: $idProyek,
                targetId: $targetId,
                recipientIds: $recipientIds,
                firstKavlingId: $kavlingIds[0] ?? null
            );
        }

        $detail = $this->repository->findDetail($targetId);
        if ($detail === null) {
            throw new ServiceException('Target kerja tidak ditemukan setelah disimpan.', 500);
        }

        return $detail;
    }

    public function updateStatus(
        int $id,
        int $idProyek,
        string $newStatus,
        ?string $catatan,
        int $actorUserId
    ): array {
        if ($actorUserId <= 0) {
            throw new ServiceException('Pengguna tidak terautentikasi.', 401);
        }
        if ($id <= 0) {
            throw new ServiceException('ID target kerja tidak valid.', 422, ['id' => 'ID target kerja wajib diisi.']);
        }
        if ($idProyek <= 0) {
            throw new ServiceException('Proyek tidak valid.', 422, ['id_proyek' => 'Proyek harus diisi.']);
        }

        $normalizedStatus = strtolower(trim($newStatus));
        if (! in_array($normalizedStatus, self::VALID_STATUS, true)) {
            throw new ServiceException(
                'Status tidak valid.',
                422,
                ['status' => 'Status harus salah satu dari: aktif, selesai, batal.']
            );
        }

        $existing = $this->repository->findById($id);
        if ($existing === null || (int) $existing['id_proyek'] !== $idProyek) {
            throw new ServiceException('Target kerja tidak ditemukan.', 404);
        }

        $cleanCatatan = $catatan !== null ? trim($catatan) : null;
        if ($cleanCatatan === '') {
            $cleanCatatan = null;
        }

        $statusLabel = self::STATUS_LABELS[$normalizedStatus] ?? ucfirst($normalizedStatus);
        $logMessage  = 'Mengubah status menjadi ' . $statusLabel;
        if ($cleanCatatan !== null) {
            $logMessage .= ': ' . $cleanCatatan;
        }

        $this->db->transStart();

        try {
            $this->repository->updateTarget($id, [
                'status'     => $normalizedStatus,
                'updated_by' => $actorUserId,
            ]);

            $this->repository->insertComment($id, $actorUserId, $logMessage, null, []);

            $this->db->transComplete();

            if ($this->db->transStatus() === false) {
                throw new ServiceException('Gagal memperbarui status target kerja.', 500);
            }
        } catch (\Throwable $e) {
            if ($this->db->transDepth > 0) {
                $this->db->transRollback();
            }
            throw $e;
        }

        $picIds       = $this->repository->getPicUserIds($id);
        $recipientIds = $this->excludeActor(
            array_merge([(int) $existing['created_by']], $picIds),
            $actorUserId
        );

        if ($recipientIds !== []) {
            $notifMessage = sprintf(
                'Status Target Kerja "%s" diubah menjadi %s%s.',
                (string) $existing['nama_target'],
                $statusLabel,
                $cleanCatatan !== null ? (' (' . $cleanCatatan . ')') : ''
            );

            $this->dispatchNotification(
                eventType: NotificationEvent::TARGET_KERJA_KOMENTAR,
                message: $notifMessage,
                actorUserId: $actorUserId,
                idProyek: $idProyek,
                targetId: $id,
                recipientIds: $recipientIds
            );
        }

        $detail = $this->repository->findDetail($id);
        if ($detail === null) {
            throw new ServiceException('Target kerja tidak ditemukan.', 404);
        }

        return $detail;
    }

    public function addComment(int $idTargetKerja, int $idProyek, array $payload, int $actorUserId): array
    {
        if ($actorUserId <= 0) {
            throw new ServiceException('Pengguna tidak terautentikasi.', 401);
        }
        if ($idTargetKerja <= 0) {
            throw new ServiceException('ID target kerja tidak valid.', 422, ['id_target_kerja' => 'ID target kerja wajib diisi.']);
        }
        if ($idProyek <= 0) {
            throw new ServiceException('Proyek tidak valid.', 422, ['id_proyek' => 'Proyek harus diisi.']);
        }

        $existing = $this->repository->findById($idTargetKerja);
        if ($existing === null || (int) $existing['id_proyek'] !== $idProyek) {
            throw new ServiceException('Target kerja tidak ditemukan.', 404);
        }

        $komentar = trim((string) ($payload['komentar'] ?? ''));
        if ($komentar === '') {
            throw new ServiceException('Komentar wajib diisi.', 422, ['komentar' => 'Komentar tidak boleh kosong.']);
        }

        $parentId = isset($payload['parent_id']) && $payload['parent_id'] !== '' && $payload['parent_id'] !== null
            ? (int) $payload['parent_id']
            : null;

        if ($parentId !== null) {
            if ($parentId <= 0) {
                throw new ServiceException('Parent komentar tidak valid.', 422, ['parent_id' => 'Parent komentar tidak valid.']);
            }
            $parent = $this->repository->findCommentById($parentId);
            if ($parent === null || (int) $parent['id_target_kerja'] !== $idTargetKerja) {
                throw new ServiceException('Komentar induk tidak ditemukan pada target kerja ini.', 422, ['parent_id' => 'Komentar induk tidak ditemukan pada target kerja ini.']);
            }
        }

        $rawTaggedIds   = $this->normalizeIdList($payload['tagged_user_ids'] ?? []);
        $validTaggedIds = $rawTaggedIds !== [] ? $this->repository->getValidActiveUserIds($rawTaggedIds) : [];

        $this->db->transStart();

        try {
            $commentId = $this->repository->insertComment(
                $idTargetKerja,
                $actorUserId,
                $komentar,
                $parentId,
                $validTaggedIds
            );

            if ($commentId <= 0) {
                $this->db->transRollback();
                throw new ServiceException('Gagal menyimpan komentar.', 500);
            }

            $this->repository->touchTargetUpdated($idTargetKerja, $actorUserId);

            $this->db->transComplete();

            if ($this->db->transStatus() === false) {
                throw new ServiceException('Gagal menyimpan komentar.', 500);
            }
        } catch (\Throwable $e) {
            if ($this->db->transDepth > 0) {
                $this->db->transRollback();
            }
            throw $e;
        }

        $picIds       = $this->repository->getPicUserIds($idTargetKerja);
        $recipientIds = $this->excludeActor(
            array_merge($validTaggedIds, [(int) $existing['created_by']], $picIds),
            $actorUserId
        );

        if ($recipientIds !== []) {
            $excerpt = mb_strlen($komentar) > 120 ? (mb_substr($komentar, 0, 117) . '...') : $komentar;
            $notifMessage = sprintf(
                'Komentar baru pada Target Kerja "%s": %s',
                (string) $existing['nama_target'],
                $excerpt
            );

            $this->dispatchNotification(
                eventType: NotificationEvent::TARGET_KERJA_KOMENTAR,
                message: $notifMessage,
                actorUserId: $actorUserId,
                idProyek: $idProyek,
                targetId: $idTargetKerja,
                recipientIds: $recipientIds
            );
        }

        $detail = $this->repository->findDetail($idTargetKerja);
        if ($detail === null) {
            throw new ServiceException('Target kerja tidak ditemukan.', 404);
        }

        $createdComment = null;
        foreach ($detail['comments'] ?? [] as $commentItem) {
            if ((int) ($commentItem['id'] ?? 0) === $commentId) {
                $createdComment = $commentItem;
                break;
            }
        }

        return [
            'comment' => $createdComment,
            'target'  => $detail,
        ];
    }

    /**
     * @param int[] $recipientIds
     */
    private function dispatchNotification(
        string $eventType,
        string $message,
        int $actorUserId,
        int $idProyek,
        int $targetId,
        array $recipientIds,
        ?int $firstKavlingId = null
    ): void {
        if ($recipientIds === []) {
            return;
        }

        try {
            $data = new NotificationData(
                message: $message,
                actorUserId: $actorUserId,
                idKavling: $firstKavlingId,
                idKonsumen: null,
                type: $eventType,
                idProyek: $idProyek,
                actionUrl: 'siteplan/view?target_kerja=' . $targetId,
                eventType: $eventType
            );

            $this->notifikasiService->create($data, NotificationAudience::forUsers($recipientIds));
        } catch (\Throwable $e) {
            log_message('error', '[TargetKerjaService] Gagal mengirim notifikasi ' . $eventType . ' (target #' . $targetId . '): ' . $e->getMessage());
        }
    }

    /**
     * @param int[] $userIds
     *
     * @return int[]
     */
    private function excludeActor(array $userIds, int $actorUserId): array
    {
        $unique = [];
        foreach ($userIds as $uid) {
            $id = (int) $uid;
            if ($id > 0 && $id !== $actorUserId) {
                $unique[$id] = $id;
            }
        }

        return array_values($unique);
    }

    private function isValidDate(string $date): bool
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return false;
        }

        $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

        return $dt !== false && $dt->format('Y-m-d') === $date;
    }

    /**
     * @return int[]
     */
    private function normalizeIdList(mixed $raw): array
    {
        if ($raw === null || $raw === '' || $raw === false) {
            return [];
        }

        if (is_int($raw) || is_float($raw)) {
            $raw = [(int) $raw];
        } elseif (is_string($raw)) {
            $trimmed = trim($raw);
            if ($trimmed === '') {
                return [];
            }
            if (str_starts_with($trimmed, '[')) {
                $decoded = json_decode($trimmed, true);
                $raw     = is_array($decoded) ? $decoded : [];
            } else {
                $raw = preg_split('/[;,]+/', $trimmed) ?: [];
            }
        }

        if (! is_array($raw)) {
            return [];
        }

        $ids = [];
        foreach ($raw as $item) {
            if (is_array($item) || is_object($item)) {
                continue;
            }
            $id = (int) trim((string) $item);
            if ($id > 0) {
                $ids[$id] = $id;
            }
        }

        return array_values($ids);
    }
}
