<?php

namespace App\Repositories\UserManagement;

use App\Models\UserModel;
use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Database\BaseConnection;
use Myth\Auth\Authorization\GroupModel;
use Myth\Auth\Authorization\PermissionModel;

class PenggunaRepository
{
    private const SAFE_SELECT = 'users.id, users.email, users.username, users.name, users.active, users.created_at, users.updated_at, karyawan.nik, karyawan.nama_karyawan, karyawan.id_divisi, karyawan.id_level, karyawan.status as karyawan_status, auth_groups.name as divisi, auth_permissions.name as level';

    protected BaseConnection $db;
    protected UserModel $userModel;
    protected GroupModel $groupModel;
    protected PermissionModel $permissionModel;

    public function __construct()
    {
        $this->db = \Config\Database::connect();
        $this->userModel = new UserModel();
        $this->groupModel = new GroupModel();
        $this->permissionModel = new PermissionModel();
    }

    /**
     * Mengambil seluruh user terhubung dengan karyawan, divisi, dan level.
     */
    public function getAll(): array
    {
        return $this->userModel
            ->select('users.id, users.email, users.username, users.name, users.active, users.created_at, users.updated_at, karyawan.nik, karyawan.nama_karyawan, karyawan.status, auth_groups.name as divisi, auth_permissions.name as level')
            ->join('karyawan', 'karyawan.id_user = users.id')
            ->join('auth_groups', 'auth_groups.id = karyawan.id_divisi', 'left')
            ->join('auth_permissions', 'auth_permissions.id = karyawan.id_level', 'left')
            ->findAll();
    }

    /**
     * Mengambil data single user dengan join data karyawan & auth.
     */
    public function findById(int $id): ?object
    {
        return $this->userModel
            ->select('users.id, users.email, users.username, users.name, users.active, users.created_at, users.updated_at, karyawan.nik, karyawan.nama_karyawan, karyawan.status, auth_groups.name as divisi, auth_permissions.name as level')
            ->join('karyawan', 'karyawan.id_user = users.id', 'left')
            ->join('auth_groups', 'auth_groups.id = karyawan.id_divisi', 'left')
            ->join('auth_permissions', 'auth_permissions.id = karyawan.id_level', 'left')
            ->where('users.id', $id)
            ->first();
    }

    /**
     * Mengambil detail single user dengan whitelist kolom aman (tanpa password_hash/reset_hash/activate_hash).
     */
    public function findSafeById(int $id): ?object
    {
        if ($id <= 0) {
            return null;
        }

        $row = $this->db->table('users')
            ->select(self::SAFE_SELECT)
            ->join('karyawan', 'karyawan.id_user = users.id', 'left')
            ->join('auth_groups', 'auth_groups.id = karyawan.id_divisi', 'left')
            ->join('auth_permissions', 'auth_permissions.id = karyawan.id_level', 'left')
            ->where('users.id', $id)
            ->where('users.deleted_at', null)
            ->get()
            ->getRow();

        return $row ?: null;
    }

    /**
     * Mengambil daftar pengguna terpaginasi dengan whitelist kolom aman + summary untuk API mode ?format=raw.
     */
    public function getPaginatedRaw(array $filters, int $page, int $perPage): array
    {
        $page       = max(1, $page);
        $perPage    = max(1, min(100, $perPage));
        $offset     = ($page - 1) * $perPage;
        $usersTable = $this->db->prefixTable('users');

        $summaryBuilder = $this->db->table('users')
            ->join('karyawan', 'karyawan.id_user = users.id', 'left')
            ->where('users.deleted_at', null);
        $this->applyRawFilters($summaryBuilder, $filters);

        $summaryRow = $summaryBuilder
            ->select('COUNT(*) AS total', false)
            ->select("COALESCE(SUM(CASE WHEN {$usersTable}.active = 1 THEN 1 ELSE 0 END), 0) AS aktif", false)
            ->select("COALESCE(SUM(CASE WHEN {$usersTable}.active = 0 THEN 1 ELSE 0 END), 0) AS nonaktif", false)
            ->get()
            ->getRowArray() ?? [];

        $total    = (int) ($summaryRow['total'] ?? 0);
        $lastPage = max(1, (int) ceil($total / $perPage));

        $listBuilder = $this->db->table('users')
            ->select(self::SAFE_SELECT)
            ->join('karyawan', 'karyawan.id_user = users.id', 'left')
            ->join('auth_groups', 'auth_groups.id = karyawan.id_divisi', 'left')
            ->join('auth_permissions', 'auth_permissions.id = karyawan.id_level', 'left')
            ->where('users.deleted_at', null);
        $this->applyRawFilters($listBuilder, $filters);

        $rows = $listBuilder
            ->orderBy('users.id', 'DESC')
            ->limit($perPage, $offset)
            ->get()
            ->getResult();

        return [
            'items' => array_map(fn (object $row): array => $this->formatRawRow($row), $rows),
            'meta'  => [
                'page'      => $page,
                'per_page'  => $perPage,
                'total'     => $total,
                'last_page' => $lastPage,
            ],
            'summary' => [
                'total'    => $total,
                'aktif'    => (int) ($summaryRow['aktif'] ?? 0),
                'nonaktif' => (int) ($summaryRow['nonaktif'] ?? 0),
            ],
        ];
    }

    public function formatRawRow(object $row): array
    {
        return [
            'id'              => (int) ($row->id ?? 0),
            'id_user'         => (int) ($row->id ?? 0),
            'username'        => (string) ($row->username ?? ''),
            'email'           => isset($row->email) && $row->email !== '' ? (string) $row->email : null,
            'name'            => isset($row->name) && $row->name !== '' ? (string) $row->name : null,
            'active'          => ((int) ($row->active ?? 0) === 1) ? 1 : 0,
            'nik'             => isset($row->nik) && $row->nik !== '' ? (string) $row->nik : null,
            'nama_karyawan'   => isset($row->nama_karyawan) && $row->nama_karyawan !== '' ? (string) $row->nama_karyawan : null,
            'id_divisi'       => ($row->id_divisi !== null && $row->id_divisi !== '') ? (int) $row->id_divisi : null,
            'id_level'        => ($row->id_level !== null && $row->id_level !== '') ? (int) $row->id_level : null,
            'divisi'          => isset($row->divisi) && $row->divisi !== '' ? (string) $row->divisi : null,
            'level'           => isset($row->level) && $row->level !== '' ? (string) $row->level : null,
            'karyawan_status' => ($row->karyawan_status !== null && $row->karyawan_status !== '') ? (((int) $row->karyawan_status === 1) ? 1 : 0) : null,
            'created_at'      => isset($row->created_at) && $row->created_at !== '' ? (string) $row->created_at : null,
            'updated_at'      => isset($row->updated_at) && $row->updated_at !== '' ? (string) $row->updated_at : null,
        ];
    }

    /**
     * Mengambil entitas user murni berdasarkan ID.
     */
    public function findRawUser(int $id): ?object
    {
        return $this->userModel->where('id', $id)->first();
    }

    /**
     * Insert user baru.
     */
    public function insertUser(array $data): int
    {
        $this->userModel->insert($data);
        return (int) $this->userModel->getInsertID();
    }

    /**
     * Update data user.
     */
    public function updateUser(int $id, array $data): bool
    {
        return (bool) $this->userModel->update($id, $data);
    }

    public function getLastErrors(): array
    {
        $errors = $this->userModel->errors();
        return is_array($errors) ? $errors : [];
    }

    /**
     * Sinkronisasi grup divisi user.
     */
    public function syncGroup(int $userId, int $groupId): void
    {
        $this->groupModel->removeUserFromAllGroups($userId);
        if ($groupId > 0) {
            $this->groupModel->addUserToGroup($userId, $groupId);
        }
    }

    /**
     * Sinkronisasi level permission user (menghapus semua permission lama user sebelum menambah yang baru).
     */
    public function syncPermission(int $userId, int $permissionId): void
    {
        $this->db->table('auth_users_permissions')
            ->where('user_id', $userId)
            ->delete();
        cache()->delete("{$userId}_permissions");

        if ($permissionId > 0) {
            $this->permissionModel->addPermissionToUser($permissionId, $userId);
        }
    }

    /**
     * Update active status.
     */
    public function toggleActive(int $id, int $newActiveStatus): bool
    {
        return (bool) $this->userModel->update($id, ['active' => $newActiveStatus]);
    }

    private function applyRawFilters(BaseBuilder $builder, array $filters): void
    {
        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $builder->groupStart()
                ->like('users.username', $search)
                ->orLike('users.email', $search)
                ->orLike('karyawan.nik', $search)
                ->orLike('karyawan.nama_karyawan', $search)
                ->groupEnd();
        }

        $idDivisi = $filters['id_divisi'] ?? null;
        if ($idDivisi !== null && $idDivisi !== '' && $idDivisi !== 'all' && (int) $idDivisi > 0) {
            $builder->where('karyawan.id_divisi', (int) $idDivisi);
        }

        $idLevel = $filters['id_level'] ?? null;
        if ($idLevel !== null && $idLevel !== '' && $idLevel !== 'all' && (int) $idLevel > 0) {
            $builder->where('karyawan.id_level', (int) $idLevel);
        }

        $active = $filters['active'] ?? null;
        if ($active !== null && $active !== '' && $active !== 'all' && in_array((string) $active, ['0', '1'], true)) {
            $builder->where('users.active', (int) $active);
        }
    }
}
