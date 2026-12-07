<?php

namespace App\Services\Siteplan;

use App\Exceptions\ServiceException;
use App\Repositories\Produksi\ProduksiRepository;
use App\Repositories\Siteplan\KavlingCatatanRepository;
use App\Services\AuditTrail\HistoryService;
use App\Services\FileAccessService;
use App\Services\Proyek\ActiveProyekService;
use CodeIgniter\Database\BaseConnection;

class KavlingCatatanService
{
    public const ALLOWED_DEPARTEMEN = [
        'produksi',
        'keuangan',
        'mkdt',
        'legal',
        'planning',
        'promosi',
    ];

    public const DEPARTEMEN_LABELS = [
        'produksi' => 'Produksi',
        'keuangan' => 'Keuangan',
        'mkdt'     => 'MKDT',
        'legal'    => 'Legal',
        'planning' => 'Planning',
        'promosi'  => 'Promosi',
    ];

    public const DEPARTEMEN_ROLE_MAP = [
        'produksi' => [1, 7],
        'keuangan' => [1, 3],
        'mkdt'     => [1, 4],
        'legal'    => [1, 5],
        'planning' => [1, 6],
        'promosi'  => [1, 8],
    ];

    protected BaseConnection $db;
    protected KavlingCatatanRepository $repo;
    protected ProduksiRepository $produksiRepo;
    protected HistoryService $historyService;
    protected ActiveProyekService $activeProyekService;
    protected FileAccessService $fileAccessService;

    public function __construct(
        ?KavlingCatatanRepository $repo = null,
        ?ProduksiRepository $produksiRepo = null,
        ?HistoryService $historyService = null,
        ?ActiveProyekService $activeProyekService = null,
        ?FileAccessService $fileAccessService = null,
        ?BaseConnection $db = null
    ) {
        $this->db                  = $db ?? db_connect();
        $this->repo                = $repo ?? new KavlingCatatanRepository($this->db);
        $this->produksiRepo        = $produksiRepo ?? new ProduksiRepository($this->db);
        $this->historyService      = $historyService ?? new HistoryService();
        $this->activeProyekService = $activeProyekService ?? new ActiveProyekService();
        $this->fileAccessService   = $fileAccessService ?? new FileAccessService();
    }

    /**
     * Metadata opsi departemen dan hak akses tulis catatan per departemen.
     */
    public function getMeta(int $userId): array
    {
        $roleIds = $this->resolveUserRoleIds($userId);
        $isAdmin = in_array(1, $roleIds, true);

        $options     = [];
        $permissions = ['is_admin' => $isAdmin];

        foreach (self::ALLOWED_DEPARTEMEN as $dept) {
            $canWrite = $this->hasDepartemenWriteAccess($dept, $roleIds);
            $options[] = [
                'value'     => $dept,
                'label'     => self::DEPARTEMEN_LABELS[$dept] ?? ucfirst($dept),
                'can_write' => $canWrite,
            ];
            $permissions['can_write_' . $dept] = $canWrite;
        }

        return [
            'departemen_options' => $options,
            'departemen_labels'  => self::DEPARTEMEN_LABELS,
            'permissions'        => $permissions,
        ];
    }

    /**
     * Menambahkan catatan kavling (single atau batch multi-kavling) secara append-only.
     *
     * @throws ServiceException
     */
    public function appendCatatan(
        array $payload,
        int $userId,
        bool $enforceRbac = true,
        bool $skipProduksiDualWrite = false,
        bool $skipMkdtDualWrite = false
    ): array {
        if ($enforceRbac && $userId <= 0) {
            throw new ServiceException('Silakan login terlebih dahulu.', 401);
        }

        if (! $this->repo->hasTable()) {
            throw new ServiceException('Tabel kavling_catatan_log belum tersedia.', 500);
        }

        $departemen = strtolower(trim((string) ($payload['departemen'] ?? '')));
        if ($departemen === '' || ! in_array($departemen, self::ALLOWED_DEPARTEMEN, true)) {
            throw new ServiceException('Departemen catatan tidak valid.', 422, [
                'departemen' => 'Departemen wajib dipilih dari: ' . implode(', ', self::ALLOWED_DEPARTEMEN) . '.',
            ]);
        }

        $cleanCatatan = trim((string) ($payload['catatan'] ?? ''));
        if ($cleanCatatan === '') {
            throw new ServiceException('Catatan wajib diisi.', 422, [
                'catatan' => 'Catatan tidak boleh kosong.',
            ]);
        }

        $rawKonteks = trim((string) ($payload['konteks'] ?? ''));
        $konteks    = $rawKonteks !== '' ? mb_substr($rawKonteks, 0, 50) : null;

        $kavlingIds = $this->normalizeKavlingIds($payload['id_kavling'] ?? null);
        if ($kavlingIds === []) {
            throw new ServiceException('Kavling wajib dipilih minimal satu.', 422, [
                'id_kavling' => 'Minimal satu id_kavling yang valid wajib diisi.',
            ]);
        }

        $roleIds = $this->resolveUserRoleIds($userId);
        if ($enforceRbac && ! $this->hasDepartemenWriteAccess($departemen, $roleIds)) {
            throw new ServiceException(
                'Anda tidak memiliki hak akses untuk menambahkan catatan departemen ' . (self::DEPARTEMEN_LABELS[$departemen] ?? $departemen) . '.',
                403
            );
        }

        $kavlingContexts = $this->repo->findKavlingsContextByIds($kavlingIds);
        foreach ($kavlingIds as $idKavling) {
            if (! isset($kavlingContexts[$idKavling])) {
                throw new ServiceException("Data kavling #{$idKavling} tidak ditemukan.", 404, [
                    'id_kavling' => "Kavling #{$idKavling} tidak ditemukan.",
                ]);
            }
        }

        if ($enforceRbac && ! in_array(1, $roleIds, true)) {
            $checkedProjects = [];
            foreach ($kavlingIds as $idKavling) {
                $idProyek = (int) ($kavlingContexts[$idKavling]['id_proyek'] ?? 0);
                if ($idProyek > 0 && ! isset($checkedProjects[$idProyek])) {
                    $checkedProjects[$idProyek] = true;
                    if (! $this->activeProyekService->userCanAccess($idProyek, $userId)) {
                        throw new ServiceException('Anda tidak memiliki akses ke proyek kavling ini.', 403);
                    }
                }
            }
        }

        $batchUuid      = count($kavlingIds) > 1 ? $this->generateUuidV4() : null;
        $now            = date('Y-m-d H:i:s');
        $effectiveUid   = $userId > 0 ? $userId : 1;
        $author         = $this->repo->findAuthorById($effectiveUid);
        $deptLabel      = self::DEPARTEMEN_LABELS[$departemen] ?? ucfirst($departemen);
        $explicitIdMkdt = isset($payload['id_mkdt']) && is_numeric($payload['id_mkdt']) && (int) $payload['id_mkdt'] > 0
            ? (int) $payload['id_mkdt']
            : null;
        $createdItems   = [];

        $this->db->transStart();

        foreach ($kavlingIds as $idKavling) {
            $ctx      = $kavlingContexts[$idKavling];
            $idProyek = (int) ($ctx['id_proyek'] ?? 0);
            $idMkdt   = ($ctx['id_mkdt'] ?? null) ?: $explicitIdMkdt;

            $insertRow = [
                'id_proyek'  => $idProyek,
                'id_kavling' => $idKavling,
                'id_mkdt'    => $idMkdt,
                'departemen' => $departemen,
                'konteks'    => $konteks,
                'catatan'    => $cleanCatatan,
                'batch_uuid' => $batchUuid,
                'add_by'     => $effectiveUid,
                'created_at' => $now,
            ];

            $logId = $this->repo->insertLog($insertRow);
            if ($logId <= 0) {
                continue;
            }

            if ($departemen === 'produksi' && ! $skipProduksiDualWrite) {
                $this->syncProduksiKeterangan($ctx, $cleanCatatan, $effectiveUid, $now);
            }

            if ($departemen === 'mkdt' && ! $skipMkdtDualWrite) {
                $this->syncMkdtKeteranganStatus($ctx, $cleanCatatan, $effectiveUid, $now);
            }

            $this->historyService->log('catatan', [
                'reference_type' => 'kavling_catatan_log',
                'reference_id'   => $logId,
                'id_kavling'     => $idKavling,
                'id_proyek'      => $idProyek > 0 ? $idProyek : null,
                'action'         => 'tambah_catatan',
                'summary'        => "[{$deptLabel}] " . mb_strimwidth($cleanCatatan, 0, 140, '...'),
                'new_data'       => [
                    'departemen' => $departemen,
                    'konteks'    => $konteks,
                    'catatan'    => $cleanCatatan,
                    'batch_uuid' => $batchUuid,
                ],
                'add_by'         => $effectiveUid,
                'created_at'     => $now,
            ]);

            $createdItems[] = $this->formatLogRow(array_merge($insertRow, [
                'id'              => $logId,
                'author_name'     => $author['author_name'],
                'author_username' => $author['author_username'],
            ]));
        }

        $this->db->transComplete();

        if ($this->db->transStatus() === false || $createdItems === []) {
            throw new ServiceException('Gagal menyimpan catatan kavling.', 500);
        }

        return [
            'batch_uuid' => $batchUuid,
            'departemen' => $departemen,
            'konteks'    => $konteks,
            'count'      => count($createdItems),
            'items'      => $createdItems,
        ];
    }

    /**
     * Helper internal untuk dual-write dari ProduksiService::save() agar tidak memicu infinite loop.
     */
    public function appendFromProduksiSave(int $idKavling, string $catatan, int $userId, string $konteks = 'progress'): ?array
    {
        $cleanCatatan = trim($catatan);
        if ($idKavling <= 0 || $cleanCatatan === '' || ! $this->repo->hasTable()) {
            return null;
        }

        return $this->appendCatatan([
            'departemen' => 'produksi',
            'id_kavling' => $idKavling,
            'catatan'    => $cleanCatatan,
            'konteks'    => $konteks,
        ], $userId, false, true);
    }

    /**
     * Membersihkan HTML richText (seperti output .richText() pada #status_keterangan) menjadi plain text rapi.
     */
    public function normalizePlainTextCatatan(string $raw): string
    {
        if (trim($raw) === '') {
            return '';
        }

        $text = preg_replace('/<br\s*\/?>/i', "\n", $raw) ?? $raw;
        $text = preg_replace('/<\/(p|div|li|h[1-6]|tr|blockquote)>/i', "\n", $text) ?? $text;
        $text = strip_tags($text);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = str_replace("\xC2\xA0", ' ', $text);
        $text = str_replace(["\r\n", "\r"], "\n", $text);

        $lines = array_map(static function (string $line): string {
            return trim((string) preg_replace('/[ \t]+/', ' ', $line));
        }, explode("\n", $text));

        $joined = implode("\n", $lines);
        $joined = preg_replace("/\n{3,}/", "\n\n", $joined) ?? $joined;

        return trim($joined);
    }

    /**
     * Helper internal untuk dual-write dari TransaksiService::saveStatus() ke kavling_catatan_log.
     * Menormalisasi richText HTML menjadi plain text dan mencegah append duplikat jika catatan tidak berubah.
     */
    public function appendFromMkdtStatus(
        int $idKavling,
        int $idMkdt,
        ?string $keteranganStatus,
        ?string $keteranganKhusus,
        int $userId,
        string $konteks = 'status'
    ): ?array {
        if ($idKavling <= 0 || ! $this->repo->hasTable()) {
            return null;
        }

        $primary      = $this->normalizePlainTextCatatan((string) ($keteranganStatus ?? ''));
        $cleanCatatan = $primary !== ''
            ? $primary
            : $this->normalizePlainTextCatatan((string) ($keteranganKhusus ?? ''));

        if ($cleanCatatan === '') {
            return null;
        }

        $latestRow  = $this->repo->getLatestNoteRowByDepartemen($idKavling, 'mkdt');
        $latestText = $latestRow
            ? $this->normalizePlainTextCatatan((string) ($latestRow['catatan'] ?? ''))
            : '';

        if ($latestText !== '' && $latestText === $cleanCatatan) {
            return null;
        }

        return $this->appendCatatan([
            'departemen' => 'mkdt',
            'id_kavling' => $idKavling,
            'id_mkdt'    => $idMkdt > 0 ? $idMkdt : null,
            'catatan'    => $cleanCatatan,
            'konteks'    => $konteks,
        ], $userId, false, false, true);
    }

    /**
     * Mengambil riwayat catatan kavling berpaginasi beserta catatan terakhir per departemen.
     *
     * @throws ServiceException
     */
    public function getHistory(
        int $idKavling,
        ?string $departemen = null,
        int $page = 1,
        int $perPage = 20,
        ?int $userId = null
    ): array {
        if ($idKavling <= 0) {
            throw new ServiceException('ID kavling tidak valid.', 422, [
                'id_kavling' => 'Parameter id_kavling harus berupa angka positif.',
            ]);
        }

        $contexts = $this->repo->findKavlingsContextByIds([$idKavling]);
        if (! isset($contexts[$idKavling])) {
            throw new ServiceException('Data kavling tidak ditemukan.', 404);
        }

        if ($userId !== null && $userId > 0) {
            $roleIds  = $this->resolveUserRoleIds($userId);
            $idProyek = (int) ($contexts[$idKavling]['id_proyek'] ?? 0);
            if (! in_array(1, $roleIds, true) && $idProyek > 0 && ! $this->activeProyekService->userCanAccess($idProyek, $userId)) {
                throw new ServiceException('Anda tidak memiliki akses ke proyek kavling ini.', 403);
            }
        }

        $normalizedDept = $departemen !== null ? strtolower(trim($departemen)) : null;
        if ($normalizedDept === '') {
            $normalizedDept = null;
        }

        if ($normalizedDept !== null && ! in_array($normalizedDept, self::ALLOWED_DEPARTEMEN, true)) {
            throw new ServiceException('Filter departemen tidak valid.', 422, [
                'departemen' => 'Departemen tidak dikenali.',
            ]);
        }

        $result = $this->repo->getHistory($idKavling, $normalizedDept, $page, $perPage);
        $items  = array_map([$this, 'formatLogRow'], $result['items']);
        $total  = (int) $result['total'];
        $limit  = (int) $result['per_page'];

        return [
            'id_kavling'   => $idKavling,
            'departemen'   => $normalizedDept,
            'items'        => $items,
            'latest_notes' => $this->getLatestByDepartemen($idKavling),
            'meta'         => [
                'page'        => (int) $result['page'],
                'per_page'    => $limit,
                'total'       => $total,
                'total_pages' => $total > 0 ? (int) ceil($total / $limit) : 0,
            ],
        ];
    }

    /**
     * Mengembalikan catatan terakhir per departemen untuk satu kavling.
     *
     * @return array<string, array<string, mixed>>
     */
    public function getLatestByDepartemen(int $idKavling): array
    {
        if ($idKavling <= 0 || ! $this->repo->hasTable()) {
            return [];
        }

        $rawLatest = $this->repo->getLatestByDepartemen($idKavling);
        $formatted = [];

        foreach ($rawLatest as $dept => $row) {
            $formatted[$dept] = $this->formatLogRow($row);
        }

        return $formatted;
    }

    private function syncProduksiKeterangan(array $kavlingCtx, string $catatan, int $userId, string $now): void
    {
        $idKavling   = (int) ($kavlingCtx['id_kavling'] ?? 0);
        $idProduksi  = (int) ($kavlingCtx['id_produksi'] ?? 0);
        $ketSummary  = mb_substr($catatan, 0, 255);
        $existing    = $idProduksi > 0 ? $this->produksiRepo->getProduksiRaw($idProduksi) : null;

        if ($existing !== null) {
            $this->produksiRepo->updateProduksi($idProduksi, [
                'keterangan' => $ketSummary,
                'edit_by'    => $userId,
                'updated_at' => $now,
            ]);
            return;
        }

        $newIdProduksi = $this->produksiRepo->insertProduksi([
            'keterangan' => $ketSummary,
            'add_by'     => $userId,
            'edit_by'    => $userId,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        if ($newIdProduksi > 0 && $idKavling > 0) {
            $this->produksiRepo->updateKavling($idKavling, [
                'id_produksi' => $newIdProduksi,
            ]);
        }
    }

    private function syncMkdtKeteranganStatus(array $kavlingCtx, string $catatan, int $userId, string $now): void
    {
        $idKavling  = (int) ($kavlingCtx['id_kavling'] ?? 0);
        $activeMkdt = $this->repo->findActiveMkdtByKavling($idKavling);
        if (! $activeMkdt) {
            return;
        }

        $idMkdt = (int) ($activeMkdt['id_mkdt'] ?? 0);
        if ($idMkdt > 0) {
            $this->repo->updateMkdtKeteranganStatus($idMkdt, $catatan, $userId, $now);
        }
    }

    private function formatLogRow(array $row): array
    {
        $dept      = (string) ($row['departemen'] ?? '');
        $createdAt = (string) ($row['created_at'] ?? '');

        return [
            'id'                   => (int) ($row['id'] ?? 0),
            'id_proyek'            => (int) ($row['id_proyek'] ?? 0),
            'id_kavling'           => (int) ($row['id_kavling'] ?? 0),
            'id_mkdt'              => isset($row['id_mkdt']) && $row['id_mkdt'] !== null ? (int) $row['id_mkdt'] : null,
            'departemen'           => $dept,
            'departemen_label'     => self::DEPARTEMEN_LABELS[$dept] ?? ucfirst($dept),
            'konteks'              => ($row['konteks'] ?? '') !== '' ? (string) $row['konteks'] : null,
            'catatan'              => trim((string) ($row['catatan'] ?? '')),
            'batch_uuid'           => ($row['batch_uuid'] ?? '') !== '' ? (string) $row['batch_uuid'] : null,
            'add_by'               => (int) ($row['add_by'] ?? 0),
            'author_name'          => trim((string) ($row['author_name'] ?? '')) ?: 'User',
            'author_username'      => trim((string) ($row['author_username'] ?? '')),
            'created_at'           => $createdAt,
            'created_at_formatted' => $this->formatDateTime($createdAt),
        ];
    }

    /**
     * @return int[]
     */
    private function normalizeKavlingIds(mixed $raw): array
    {
        if ($raw === null || $raw === '' || is_bool($raw)) {
            return [];
        }

        $candidates = is_array($raw)
            ? $raw
            : preg_split('/[;,]+/', (string) $raw);

        if (! is_array($candidates)) {
            return [];
        }

        $ids = [];
        foreach ($candidates as $item) {
            if (is_bool($item) || is_array($item) || is_object($item)) {
                return [];
            }

            $str = trim((string) $item);
            if ($str === '') {
                continue;
            }
            if (! preg_match('/^\d+$/', $str)) {
                return [];
            }

            $val = (int) $str;
            if ($val <= 0) {
                return [];
            }
            $ids[] = $val;
        }

        return array_values(array_unique($ids));
    }

    /**
     * @return int[]
     */
    private function resolveUserRoleIds(int $userId): array
    {
        if ($userId <= 0) {
            return [];
        }

        if (function_exists('user') && user() && (int) (user()->id ?? 0) === $userId && method_exists(user(), 'getRoles')) {
            $roles = array_map('intval', array_keys(user()->getRoles()));
            if ($roles !== []) {
                return $roles;
            }
        }

        return array_map('intval', $this->fileAccessService->getUserRoles($userId));
    }

    /**
     * @param int[] $roleIds
     */
    private function hasDepartemenWriteAccess(string $departemen, array $roleIds): bool
    {
        $allowedRoles = self::DEPARTEMEN_ROLE_MAP[$departemen] ?? [1];
        foreach ($roleIds as $roleId) {
            if (in_array((int) $roleId, $allowedRoles, true)) {
                return true;
            }
        }

        return false;
    }

    private function formatDateTime(string $dateTime): string
    {
        if ($dateTime === '' || $dateTime === '0000-00-00 00:00:00') {
            return '-';
        }

        $ts = strtotime($dateTime);

        return $ts !== false ? date('d M Y H:i', $ts) : $dateTime;
    }

    private function generateUuidV4(): string
    {
        $bytes    = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
    }
}
