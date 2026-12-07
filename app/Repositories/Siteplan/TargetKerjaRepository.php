<?php

namespace App\Repositories\Siteplan;

use App\Models\TargetKerjaKavlingModel;
use App\Models\TargetKerjaKomentarModel;
use App\Models\TargetKerjaModel;
use App\Models\TargetKerjaPicModel;
use CodeIgniter\Database\BaseConnection;

class TargetKerjaRepository
{
    protected BaseConnection $db;
    protected TargetKerjaModel $targetModel;
    protected TargetKerjaKavlingModel $kavlingModel;
    protected TargetKerjaPicModel $picModel;
    protected TargetKerjaKomentarModel $komentarModel;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db            = $db ?? \Config\Database::connect();
        $this->targetModel   = new TargetKerjaModel($this->db);
        $this->kavlingModel  = new TargetKerjaKavlingModel($this->db);
        $this->picModel      = new TargetKerjaPicModel($this->db);
        $this->komentarModel = new TargetKerjaKomentarModel($this->db);
    }

    public function listByProyek(int $idProyek, array $filters = []): array
    {
        $sort    = strtolower(trim((string) ($filters['sort'] ?? 'deadline_asc')));
        $builder = $this->buildListQuery($idProyek, $filters);

        switch ($sort) {
            case 'updated_desc':
                $builder->orderBy('tk.updated_at', 'DESC')
                    ->orderBy('tk.id', 'DESC');
                break;

            case 'urgensi_desc':
                $builder->orderBy(
                    "CASE tk.urgensi WHEN 'urgent' THEN 1 WHEN 'tinggi' THEN 2 WHEN 'normal' THEN 3 WHEN 'rendah' THEN 4 ELSE 5 END",
                    'ASC',
                    false
                )
                    ->orderBy('tk.tanggal_target', 'ASC')
                    ->orderBy('tk.id', 'DESC');
                break;

            case 'deadline_asc':
            default:
                $builder->orderBy('tk.tanggal_target', 'ASC')
                    ->orderBy('tk.updated_at', 'DESC')
                    ->orderBy('tk.id', 'DESC');
                break;
        }

        $limit  = isset($filters['limit']) ? (int) $filters['limit'] : null;
        $offset = isset($filters['offset']) ? max(0, (int) $filters['offset']) : 0;
        if ($limit === null && (isset($filters['page']) || isset($filters['per_page']))) {
            $page    = max(1, (int) ($filters['page'] ?? 1));
            $perPage = max(1, min(100, (int) ($filters['per_page'] ?? 20)));
            $limit   = $perPage;
            $offset  = ($page - 1) * $perPage;
        }
        if ($limit !== null && $limit > 0) {
            $builder->limit($limit, $offset);
        }

        $rows = $builder->get()->getResultArray();
        if ($rows === []) {
            return [];
        }

        return $this->hydrateTargetRows($rows, false);
    }

    public function countByProyek(int $idProyek, array $filters = []): int
    {
        return (int) $this->buildListQuery($idProyek, $filters)->countAllResults();
    }

    private function buildListQuery(int $idProyek, array $filters = []): \CodeIgniter\Database\BaseBuilder
    {
        $status  = strtolower(trim((string) ($filters['status'] ?? 'aktif')));
        $urgensi = strtolower(trim((string) ($filters['urgensi'] ?? '')));
        $q       = trim((string) ($filters['q'] ?? ''));

        $matchingKavlingTargetIds = $q !== ''
            ? $this->findTargetIdsMatchingKavlingSearch($idProyek, $q)
            : [];

        $builder = $this->db->table('target_kerja tk')
            ->select('tk.*')
            ->join('users creator', 'creator.id = tk.created_by', 'left')
            ->where('tk.id_proyek', $idProyek)
            ->where('tk.deleted_at IS NULL', null, false);

        if ($status !== '' && $status !== 'all') {
            $builder->where('tk.status', $status);
        }

        if ($urgensi !== '') {
            $builder->where('tk.urgensi', $urgensi);
        }

        if ($q !== '') {
            $normalizedDateSearch = $this->normalizeDateSearchToken($q);

            $builder->groupStart()
                ->like('tk.nama_target', $q)
                ->orLike('tk.deskripsi', $q)
                ->orLike('tk.tanggal_target', $q)
                ->orLike('creator.name', $q)
                ->orLike('creator.username', $q);

            if ($normalizedDateSearch !== null) {
                $builder->orLike('tk.tanggal_target', $normalizedDateSearch);
            }

            if ($matchingKavlingTargetIds !== []) {
                $builder->orWhereIn('tk.id', $matchingKavlingTargetIds);
            }

            $builder->groupEnd();
        }

        return $builder;
    }

    /**
     * @return array{aktif: int, selesai: int, batal: int}
     */
    public function countByStatus(int $idProyek): array
    {
        $counts = [
            'aktif'   => 0,
            'selesai' => 0,
            'batal'   => 0,
        ];

        $rows = $this->db->table('target_kerja')
            ->select('status, COUNT(*) as total')
            ->where('id_proyek', $idProyek)
            ->where('deleted_at IS NULL', null, false)
            ->groupBy('status')
            ->get()
            ->getResultArray();

        foreach ($rows as $row) {
            $status = strtolower((string) ($row['status'] ?? ''));
            if (array_key_exists($status, $counts)) {
                $counts[$status] = (int) ($row['total'] ?? 0);
            }
        }

        return $counts;
    }

    public function findById(int $id): ?array
    {
        $row = $this->db->table('target_kerja')
            ->where('id', $id)
            ->where('deleted_at IS NULL', null, false)
            ->get()
            ->getRowArray();

        return $row ?: null;
    }

    public function findDetail(int $id): ?array
    {
        $row = $this->findById($id);
        if ($row === null) {
            return null;
        }

        $hydrated = $this->hydrateTargetRows([$row], true);

        return $hydrated[0] ?? null;
    }

    public function getProjectKavlingOptions(int $idProyek): array
    {
        $rows = $this->db->table('kavling k')
            ->select('k.id_kavling, k.no_kavling, j.nama_jalan, c.nama_cluster, c.id_cluster')
            ->join('jalan j', 'j.id_jalan = k.id_jalan')
            ->join('cluster c', 'c.id_cluster = j.id_cluster')
            ->where('c.id_proyek', $idProyek)
            ->orderBy('c.nama_cluster', 'ASC')
            ->orderBy('j.nama_jalan', 'ASC')
            ->orderBy('k.no_kavling', 'ASC')
            ->get()
            ->getResultArray();

        $options = [];
        foreach ($rows as $row) {
            $noKavling   = trim((string) ($row['no_kavling'] ?? ''));
            $namaJalan   = trim((string) ($row['nama_jalan'] ?? ''));
            $namaCluster = trim((string) ($row['nama_cluster'] ?? ''));
            $baseLabel   = trim($namaJalan . ' - ' . $noKavling, ' -');
            $label       = $namaCluster !== '' ? ($baseLabel . ' (' . $namaCluster . ')') : $baseLabel;

            $options[] = [
                'id_kavling'   => (int) $row['id_kavling'],
                'no_kavling'   => $noKavling,
                'nama_jalan'   => $namaJalan,
                'nama_cluster' => $namaCluster,
                'id_cluster'   => (int) $row['id_cluster'],
                'label'        => $label,
            ];
        }

        return $options;
    }

    /**
     * @param int[] $kavlingIds
     *
     * @return int[]
     */
    public function validateKavlingIdsInProyek(int $idProyek, array $kavlingIds): array
    {
        $ids = $this->uniquePositiveInts($kavlingIds);
        if ($ids === []) {
            return [];
        }

        $rows = $this->db->table('kavling k')
            ->select('k.id_kavling')
            ->join('jalan j', 'j.id_jalan = k.id_jalan')
            ->join('cluster c', 'c.id_cluster = j.id_cluster')
            ->where('c.id_proyek', $idProyek)
            ->whereIn('k.id_kavling', $ids)
            ->get()
            ->getResultArray();

        $validSet = [];
        foreach ($rows as $row) {
            $validSet[(int) $row['id_kavling']] = true;
        }

        $result = [];
        foreach ($ids as $id) {
            if (isset($validSet[$id])) {
                $result[] = $id;
            }
        }

        return $result;
    }

    public function getActiveUsersWithRoles(): array
    {
        $users = $this->db->table('users')
            ->select('id, name, username')
            ->where('active', 1)
            ->where('deleted_at IS NULL', null, false)
            ->orderBy('username', 'ASC')
            ->get()
            ->getResultArray();

        if ($users === []) {
            return [];
        }

        $userIds = array_map(static fn (array $u): int => (int) $u['id'], $users);
        $roleMap = $this->loadRoleMapByUserIds($userIds);

        $result = [];
        foreach ($users as $user) {
            $uid      = (int) $user['id'];
            $username = trim((string) ($user['username'] ?? ''));
            $rawName  = trim((string) ($user['name'] ?? ''));
            $name     = $rawName !== '' ? $rawName : $username;
            $roleName = $roleMap[$uid] ?? '';
            $label    = $roleName !== '' ? ($name . ' (' . $roleName . ')') : $name;

            $result[] = [
                'id'        => $uid,
                'name'      => $name,
                'username'  => $username,
                'role_name' => $roleName,
                'label'     => $label,
            ];
        }

        usort($result, static function (array $a, array $b): int {
            return strcasecmp($a['name'], $b['name']);
        });

        return $result;
    }

    /**
     * @param int[] $userIds
     *
     * @return int[]
     */
    public function getValidActiveUserIds(array $userIds): array
    {
        $ids = $this->uniquePositiveInts($userIds);
        if ($ids === []) {
            return [];
        }

        $rows = $this->db->table('users')
            ->select('id')
            ->where('active', 1)
            ->where('deleted_at IS NULL', null, false)
            ->whereIn('id', $ids)
            ->get()
            ->getResultArray();

        $validSet = [];
        foreach ($rows as $row) {
            $validSet[(int) $row['id']] = true;
        }

        $result = [];
        foreach ($ids as $id) {
            if (isset($validSet[$id])) {
                $result[] = $id;
            }
        }

        return $result;
    }

    /**
     * @return int[]
     */
    public function getPicUserIds(int $idTargetKerja): array
    {
        $rows = $this->db->table('target_kerja_pic')
            ->select('user_id')
            ->where('id_target_kerja', $idTargetKerja)
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        return array_values(array_unique(array_map(static fn (array $r): int => (int) $r['user_id'], $rows)));
    }

    public function createTarget(array $data): int
    {
        $insertId = $this->targetModel->insert($data, true);

        return (int) $insertId;
    }

    public function updateTarget(int $id, array $data): bool
    {
        return (bool) $this->targetModel->update($id, $data);
    }

    /**
     * @param int[] $kavlingIds
     */
    public function syncKavlings(int $idTargetKerja, array $kavlingIds): void
    {
        $this->db->table('target_kerja_kavling')
            ->where('id_target_kerja', $idTargetKerja)
            ->delete();

        $ids = $this->uniquePositiveInts($kavlingIds);
        if ($ids === []) {
            return;
        }

        $now  = date('Y-m-d H:i:s');
        $rows = [];
        foreach ($ids as $idKavling) {
            $rows[] = [
                'id_target_kerja' => $idTargetKerja,
                'id_kavling'      => $idKavling,
                'created_at'      => $now,
            ];
        }

        $this->db->table('target_kerja_kavling')->insertBatch($rows);
    }

    /**
     * @param int[] $userIds
     */
    public function syncPics(int $idTargetKerja, array $userIds): void
    {
        $this->db->table('target_kerja_pic')
            ->where('id_target_kerja', $idTargetKerja)
            ->delete();

        $ids = $this->uniquePositiveInts($userIds);
        if ($ids === []) {
            return;
        }

        $now  = date('Y-m-d H:i:s');
        $rows = [];
        foreach ($ids as $userId) {
            $rows[] = [
                'id_target_kerja' => $idTargetKerja,
                'user_id'         => $userId,
                'created_at'      => $now,
            ];
        }

        $this->db->table('target_kerja_pic')->insertBatch($rows);
    }

    /**
     * @param int[] $taggedUserIds
     */
    public function insertComment(
        int $idTargetKerja,
        int $userId,
        string $komentar,
        ?int $parentId = null,
        array $taggedUserIds = []
    ): int {
        $normalizedTags = $this->uniquePositiveInts($taggedUserIds);

        $insertId = $this->komentarModel->insert([
            'id_target_kerja' => $idTargetKerja,
            'parent_id'       => ($parentId !== null && $parentId > 0) ? $parentId : null,
            'user_id'         => $userId,
            'komentar'        => $komentar,
            'tagged_user_ids' => $normalizedTags !== [] ? json_encode($normalizedTags) : null,
        ], true);

        return (int) $insertId;
    }

    public function findCommentById(int $commentId): ?array
    {
        $row = $this->db->table('target_kerja_komentar')
            ->where('id', $commentId)
            ->where('deleted_at IS NULL', null, false)
            ->get()
            ->getRowArray();

        return $row ?: null;
    }

    public function touchTargetUpdated(int $idTargetKerja, int $actorUserId, ?string $timestamp = null): bool
    {
        return (bool) $this->db->table('target_kerja')
            ->where('id', $idTargetKerja)
            ->update([
                'updated_by' => $actorUserId,
                'updated_at' => $timestamp ?? date('Y-m-d H:i:s'),
            ]);
    }

    /**
     * Ambil warna urgensi dari `config_shape` dengan fallback default.
     *
     * @return array<string, array{config_name: string, fill: string, stroke: string, strokeWidth: int, dashed: string}>
     */
    public function getUrgensiColorConfigs(): array
    {
        $defaults = [
            'rendah' => [
                'config_name' => 'Target Kerja Rendah',
                'fill'        => '#10b981',
                'stroke'      => '#10b981',
                'strokeWidth' => 3,
                'dashed'      => '',
            ],
            'normal' => [
                'config_name' => 'Target Kerja Normal',
                'fill'        => '#2563eb',
                'stroke'      => '#2563eb',
                'strokeWidth' => 3,
                'dashed'      => '',
            ],
            'tinggi' => [
                'config_name' => 'Target Kerja Tinggi',
                'fill'        => '#f97316',
                'stroke'      => '#f97316',
                'strokeWidth' => 3,
                'dashed'      => '',
            ],
            'urgent' => [
                'config_name' => 'Target Kerja Urgent',
                'fill'        => '#ea5455',
                'stroke'      => '#ea5455',
                'strokeWidth' => 3,
                'dashed'      => '',
            ],
        ];

        if (! $this->db->tableExists('config_shape')) {
            return $defaults;
        }

        $nameToKey = [];
        foreach ($defaults as $key => $cfg) {
            $nameToKey[$cfg['config_name']] = $key;
        }

        $rows = $this->db->table('config_shape')
            ->select('config_name, fill, stroke, strokeWidth, dashed')
            ->whereIn('config_name', array_keys($nameToKey))
            ->get()
            ->getResultArray();

        foreach ($rows as $row) {
            $configName = (string) ($row['config_name'] ?? '');
            if (! isset($nameToKey[$configName])) {
                continue;
            }
            $key = $nameToKey[$configName];
            $fill = trim((string) ($row['fill'] ?? ''));
            $stroke = trim((string) ($row['stroke'] ?? ''));
            if ($fill !== '') {
                $defaults[$key]['fill'] = $fill;
            }
            if ($stroke !== '') {
                $defaults[$key]['stroke'] = $stroke;
            } elseif ($fill !== '') {
                $defaults[$key]['stroke'] = $fill;
            }
            if (isset($row['strokeWidth']) && $row['strokeWidth'] !== null && $row['strokeWidth'] !== '') {
                $defaults[$key]['strokeWidth'] = (int) $row['strokeWidth'];
            }
            if (isset($row['dashed'])) {
                $defaults[$key]['dashed'] = (string) $row['dashed'];
            }
        }

        return $defaults;
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     *
     * @return array<int, array<string, mixed>>
     */
    private function hydrateTargetRows(array $rows, bool $includeComments): array
    {
        $targetIds = array_map(static fn (array $r): int => (int) $r['id'], $rows);

        $kavlingMap = $this->loadKavlingsByTargetIds($targetIds);
        $picRowsMap = $this->loadPicUserIdsByTargetIds($targetIds);
        $commentStats = $this->loadCommentStatsByTargetIds($targetIds);
        $rawCommentsMap = $includeComments ? $this->loadCommentsByTargetIds($targetIds) : [];

        $userIds = [];
        foreach ($rows as $row) {
            if (! empty($row['created_by'])) {
                $userIds[] = (int) $row['created_by'];
            }
            if (! empty($row['updated_by'])) {
                $userIds[] = (int) $row['updated_by'];
            }
        }
        foreach ($picRowsMap as $picIds) {
            foreach ($picIds as $uid) {
                $userIds[] = $uid;
            }
        }
        foreach ($rawCommentsMap as $comments) {
            foreach ($comments as $comment) {
                if (! empty($comment['user_id'])) {
                    $userIds[] = (int) $comment['user_id'];
                }
                foreach ($this->decodeTaggedUserIds($comment['tagged_user_ids'] ?? null) as $taggedUid) {
                    $userIds[] = $taggedUid;
                }
            }
        }

        $userMap = $this->loadUserInfoMapByIds($userIds);

        $hydrated = [];
        foreach ($rows as $row) {
            $id        = (int) $row['id'];
            $createdBy = (int) $row['created_by'];
            $updatedBy = isset($row['updated_by']) && $row['updated_by'] !== null && $row['updated_by'] !== ''
                ? (int) $row['updated_by']
                : null;

            $creator = $userMap[$createdBy] ?? [
                'id'        => $createdBy,
                'name'      => '',
                'username'  => '',
                'role_name' => '',
            ];

            $updatedByName = null;
            if ($updatedBy !== null && isset($userMap[$updatedBy])) {
                $updatedByName = $userMap[$updatedBy]['name'];
            }

            $kavlings = $kavlingMap[$id] ?? [];

            $pics = [];
            foreach ($picRowsMap[$id] ?? [] as $picUserId) {
                $u = $userMap[$picUserId] ?? [
                    'id'        => $picUserId,
                    'name'      => '',
                    'username'  => '',
                    'role_name' => '',
                ];
                $pics[] = [
                    'user_id'   => $picUserId,
                    'name'      => $u['name'],
                    'username'  => $u['username'],
                    'role_name' => $u['role_name'],
                ];
            }

            $commentCount   = (int) ($commentStats[$id]['count'] ?? 0);
            $lastCommentAt  = $commentStats[$id]['last_comment_at'] ?? null;
            $updatedAt      = $row['updated_at'] ?? null;
            $createdAt      = $row['created_at'] ?? null;
            $lastActivityAt = $this->maxTimestamp($updatedAt ?? $createdAt, $lastCommentAt);

            $item = [
                'id'               => $id,
                'id_proyek'        => (int) $row['id_proyek'],
                'nama_target'      => (string) ($row['nama_target'] ?? ''),
                'deskripsi'        => $row['deskripsi'] !== null ? (string) $row['deskripsi'] : null,
                'tanggal_target'   => (string) ($row['tanggal_target'] ?? ''),
                'urgensi'          => (string) ($row['urgensi'] ?? 'normal'),
                'status'           => (string) ($row['status'] ?? 'aktif'),
                'created_by'       => $createdBy,
                'updated_by'       => $updatedBy,
                'created_at'       => $createdAt,
                'updated_at'       => $updatedAt,
                'creator_name'     => $creator['name'],
                'creator_username' => $creator['username'],
                'creator_role'     => $creator['role_name'],
                'updated_by_name'  => $updatedByName,
                'kavling_count'    => count($kavlings),
                'kavlings'         => $kavlings,
                'pics'             => $pics,
                'comment_count'    => $commentCount,
                'last_comment_at'  => $lastCommentAt,
                'last_activity_at' => $lastActivityAt,
            ];

            if ($includeComments) {
                $comments = [];
                foreach ($rawCommentsMap[$id] ?? [] as $c) {
                    $authorId   = (int) $c['user_id'];
                    $authorInfo = $userMap[$authorId] ?? [
                        'id'        => $authorId,
                        'name'      => '',
                        'username'  => '',
                        'role_name' => '',
                    ];

                    $taggedIds   = $this->decodeTaggedUserIds($c['tagged_user_ids'] ?? null);
                    $taggedUsers = [];
                    foreach ($taggedIds as $tUid) {
                        $tInfo = $userMap[$tUid] ?? [
                            'id'        => $tUid,
                            'name'      => '',
                            'username'  => '',
                            'role_name' => '',
                        ];
                        $taggedUsers[] = [
                            'user_id'   => $tUid,
                            'name'      => $tInfo['name'],
                            'username'  => $tInfo['username'],
                            'role_name' => $tInfo['role_name'],
                        ];
                    }

                    $comments[] = [
                        'id'              => (int) $c['id'],
                        'id_target_kerja' => (int) $c['id_target_kerja'],
                        'parent_id'       => isset($c['parent_id']) && $c['parent_id'] !== null && $c['parent_id'] !== '' ? (int) $c['parent_id'] : null,
                        'user_id'         => $authorId,
                        'author_name'     => $authorInfo['name'],
                        'author_username' => $authorInfo['username'],
                        'author_role'     => $authorInfo['role_name'],
                        'komentar'        => (string) ($c['komentar'] ?? ''),
                        'tagged_user_ids' => $taggedIds,
                        'tagged_users'    => $taggedUsers,
                        'created_at'      => $c['created_at'] ?? null,
                        'updated_at'      => $c['updated_at'] ?? null,
                    ];
                }
                $item['comments'] = $comments;
            }

            $hydrated[] = $item;
        }

        return $hydrated;
    }

    /**
     * @param int[] $targetIds
     *
     * @return array<int, array<int, array<string, mixed>>>
     */
    private function loadKavlingsByTargetIds(array $targetIds): array
    {
        if ($targetIds === []) {
            return [];
        }

        $rows = $this->db->table('target_kerja_kavling tkk')
            ->select('tkk.id_target_kerja, k.id_kavling, k.no_kavling, k.points, j.nama_jalan, c.nama_cluster, c.id_cluster')
            ->join('kavling k', 'k.id_kavling = tkk.id_kavling')
            ->join('jalan j', 'j.id_jalan = k.id_jalan', 'left')
            ->join('cluster c', 'c.id_cluster = j.id_cluster', 'left')
            ->whereIn('tkk.id_target_kerja', $targetIds)
            ->orderBy('j.nama_jalan', 'ASC')
            ->orderBy('k.no_kavling', 'ASC')
            ->get()
            ->getResultArray();

        $map = [];
        foreach ($rows as $row) {
            $tid = (int) $row['id_target_kerja'];
            $map[$tid][] = [
                'id_kavling'   => (int) $row['id_kavling'],
                'no_kavling'   => (string) ($row['no_kavling'] ?? ''),
                'nama_jalan'   => (string) ($row['nama_jalan'] ?? ''),
                'nama_cluster' => (string) ($row['nama_cluster'] ?? ''),
                'id_cluster'   => isset($row['id_cluster']) && $row['id_cluster'] !== null ? (int) $row['id_cluster'] : 0,
                'points'       => $row['points'] !== null ? (string) $row['points'] : null,
            ];
        }

        return $map;
    }

    /**
     * @param int[] $targetIds
     *
     * @return array<int, int[]>
     */
    private function loadPicUserIdsByTargetIds(array $targetIds): array
    {
        if ($targetIds === []) {
            return [];
        }

        $rows = $this->db->table('target_kerja_pic')
            ->select('id_target_kerja, user_id')
            ->whereIn('id_target_kerja', $targetIds)
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        $map = [];
        foreach ($rows as $row) {
            $tid = (int) $row['id_target_kerja'];
            $uid = (int) $row['user_id'];
            $map[$tid][] = $uid;
        }

        return $map;
    }

    /**
     * @param int[] $targetIds
     *
     * @return array<int, array{count: int, last_comment_at: ?string}>
     */
    private function loadCommentStatsByTargetIds(array $targetIds): array
    {
        if ($targetIds === []) {
            return [];
        }

        $rows = $this->db->table('target_kerja_komentar')
            ->select('id_target_kerja, COUNT(*) as total, MAX(created_at) as last_comment_at')
            ->whereIn('id_target_kerja', $targetIds)
            ->where('deleted_at IS NULL', null, false)
            ->groupBy('id_target_kerja')
            ->get()
            ->getResultArray();

        $map = [];
        foreach ($rows as $row) {
            $tid = (int) $row['id_target_kerja'];
            $map[$tid] = [
                'count'           => (int) ($row['total'] ?? 0),
                'last_comment_at' => $row['last_comment_at'] ?? null,
            ];
        }

        return $map;
    }

    /**
     * @param int[] $targetIds
     *
     * @return array<int, array<int, array<string, mixed>>>
     */
    private function loadCommentsByTargetIds(array $targetIds): array
    {
        if ($targetIds === []) {
            return [];
        }

        $rows = $this->db->table('target_kerja_komentar')
            ->whereIn('id_target_kerja', $targetIds)
            ->where('deleted_at IS NULL', null, false)
            ->orderBy('created_at', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        $map = [];
        foreach ($rows as $row) {
            $tid = (int) $row['id_target_kerja'];
            $map[$tid][] = $row;
        }

        return $map;
    }

    /**
     * @param int[] $userIds
     *
     * @return array<int, array{id: int, name: string, username: string, role_name: string}>
     */
    private function loadUserInfoMapByIds(array $userIds): array
    {
        $ids = $this->uniquePositiveInts($userIds);
        if ($ids === []) {
            return [];
        }

        $users = $this->db->table('users')
            ->select('id, name, username')
            ->whereIn('id', $ids)
            ->get()
            ->getResultArray();

        $roleMap = $this->loadRoleMapByUserIds($ids);

        $map = [];
        foreach ($users as $user) {
            $uid      = (int) $user['id'];
            $username = trim((string) ($user['username'] ?? ''));
            $rawName  = trim((string) ($user['name'] ?? ''));

            $map[$uid] = [
                'id'        => $uid,
                'name'      => $rawName !== '' ? $rawName : $username,
                'username'  => $username,
                'role_name' => $roleMap[$uid] ?? '',
            ];
        }

        return $map;
    }

    /**
     * @param int[] $userIds
     *
     * @return array<int, string>
     */
    private function loadRoleMapByUserIds(array $userIds): array
    {
        $ids = $this->uniquePositiveInts($userIds);
        if ($ids === [] || ! $this->db->tableExists('auth_groups_users') || ! $this->db->tableExists('auth_groups')) {
            return [];
        }

        $rows = $this->db->table('auth_groups_users agu')
            ->select('agu.user_id, ag.name')
            ->join('auth_groups ag', 'ag.id = agu.group_id')
            ->whereIn('agu.user_id', $ids)
            ->orderBy('agu.group_id', 'ASC')
            ->get()
            ->getResultArray();

        $grouped = [];
        foreach ($rows as $row) {
            $uid  = (int) $row['user_id'];
            $name = trim((string) ($row['name'] ?? ''));
            if ($name === '') {
                continue;
            }
            if (! isset($grouped[$uid])) {
                $grouped[$uid] = [];
            }
            if (! in_array($name, $grouped[$uid], true)) {
                $grouped[$uid][] = $name;
            }
        }

        $map = [];
        foreach ($grouped as $uid => $names) {
            $map[$uid] = implode(', ', $names);
        }

        return $map;
    }

    /**
     * @return int[]
     */
    private function findTargetIdsMatchingKavlingSearch(int $idProyek, string $q): array
    {
        $rows = $this->db->table('target_kerja_kavling tkk')
            ->select('tkk.id_target_kerja')
            ->join('target_kerja tk', 'tk.id = tkk.id_target_kerja')
            ->join('kavling k', 'k.id_kavling = tkk.id_kavling')
            ->join('jalan j', 'j.id_jalan = k.id_jalan', 'left')
            ->where('tk.id_proyek', $idProyek)
            ->where('tk.deleted_at IS NULL', null, false)
            ->groupStart()
                ->like('k.no_kavling', $q)
                ->orLike('j.nama_jalan', $q)
            ->groupEnd()
            ->groupBy('tkk.id_target_kerja')
            ->get()
            ->getResultArray();

        return array_values(array_unique(array_map(
            static fn (array $r): int => (int) $r['id_target_kerja'],
            $rows
        )));
    }

    private function normalizeDateSearchToken(string $q): ?string
    {
        if (preg_match('/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})$/', $q, $m)) {
            $day   = (int) $m[1];
            $month = (int) $m[2];
            $year  = (int) $m[3];
            if (checkdate($month, $day, $year)) {
                return sprintf('%04d-%02d-%02d', $year, $month, $day);
            }
        }

        return null;
    }

    /**
     * @return int[]
     */
    private function decodeTaggedUserIds(mixed $raw): array
    {
        if ($raw === null || $raw === '') {
            return [];
        }

        if (is_array($raw)) {
            return $this->uniquePositiveInts($raw);
        }

        $decoded = json_decode((string) $raw, true);
        if (! is_array($decoded)) {
            return [];
        }

        return $this->uniquePositiveInts($decoded);
    }

    private function maxTimestamp(?string $a, ?string $b): ?string
    {
        if ($a === null || $a === '') {
            return ($b !== null && $b !== '') ? $b : null;
        }
        if ($b === null || $b === '') {
            return $a;
        }

        return strcmp($a, $b) >= 0 ? $a : $b;
    }

    /**
     * @return int[]
     */
    private function uniquePositiveInts(array $values): array
    {
        $result = [];
        foreach ($values as $v) {
            if (is_array($v) || is_object($v)) {
                continue;
            }
            $id = (int) trim((string) $v);
            if ($id > 0) {
                $result[$id] = $id;
            }
        }

        return array_values($result);
    }
}
