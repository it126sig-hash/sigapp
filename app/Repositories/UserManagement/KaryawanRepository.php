<?php

namespace App\Repositories\UserManagement;

use App\Models\KaryawanModel;
use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Database\BaseConnection;
use Myth\Auth\Authorization\GroupModel;
use Myth\Auth\Authorization\PermissionModel;

class KaryawanRepository
{
    protected BaseConnection $db;
    protected KaryawanModel $karyawanModel;
    protected GroupModel $groupModel;
    protected PermissionModel $permissionModel;

    public function __construct()
    {
        $this->db = \Config\Database::connect();
        $this->karyawanModel = new KaryawanModel();
        $this->groupModel = new GroupModel();
        $this->permissionModel = new PermissionModel();
    }

    /**
     * Mengambil seluruh karyawan bergabung dengan auth groups dan permissions.
     */
    public function getAll(): array
    {
        return $this->karyawanModel
            ->select('nik, nama_karyawan, karyawan.id_divisi, karyawan.id_level, karyawan.id_user, status, auth_groups.name as divisi, auth_permissions.name as level')
            ->join('auth_groups', 'auth_groups.id = karyawan.id_divisi', 'left')
            ->join('auth_permissions', 'auth_permissions.id = karyawan.id_level', 'left')
            ->findAll();
    }

    /**
     * Mengambil karyawan yang belum ditautkan ke akun user.
     */
    public function getUnlinkedKaryawan(): array
    {
        return $this->karyawanModel
            ->where('id_user', null)
            ->orWhere('id_user', '')
            ->orWhere('id_user', 0)
            ->findAll();
    }

    /**
     * Mencari karyawan berdasarkan NIK.
     */
    public function findByNik(string $nik): ?object
    {
        return $this->karyawanModel->where('nik', $nik)->first();
    }

    /**
     * Mengambil detail lengkap karyawan (join divisi, level, dan username akun).
     */
    public function findDetailByNik(string $nik): ?object
    {
        return $this->karyawanModel
            ->select('karyawan.nik, karyawan.nama_karyawan, karyawan.id_divisi, karyawan.id_level, karyawan.id_user, karyawan.status, auth_groups.name as divisi, auth_permissions.name as level, users.username')
            ->join('auth_groups', 'auth_groups.id = karyawan.id_divisi', 'left')
            ->join('auth_permissions', 'auth_permissions.id = karyawan.id_level', 'left')
            ->join('users', 'users.id = karyawan.id_user', 'left')
            ->where('karyawan.nik', $nik)
            ->first();
    }

    /**
     * Mengambil daftar karyawan terpaginasi + summary untuk API mode ?format=raw.
     */
    public function getPaginatedRaw(array $filters, int $page, int $perPage): array
    {
        $page          = max(1, $page);
        $perPage       = max(1, min(100, $perPage));
        $offset        = ($page - 1) * $perPage;
        $karyawanTable = $this->db->prefixTable('karyawan');

        $summaryBuilder = $this->db->table('karyawan');
        $this->applyRawFilters($summaryBuilder, $filters);

        $summaryRow = $summaryBuilder
            ->select('COUNT(*) AS total', false)
            ->select("COALESCE(SUM(CASE WHEN {$karyawanTable}.status = 1 THEN 1 ELSE 0 END), 0) AS aktif", false)
            ->select("COALESCE(SUM(CASE WHEN {$karyawanTable}.status = 0 THEN 1 ELSE 0 END), 0) AS nonaktif", false)
            ->select("COALESCE(SUM(CASE WHEN {$karyawanTable}.id_user IS NOT NULL AND TRIM(CAST({$karyawanTable}.id_user AS CHAR)) NOT IN ('', '0') THEN 1 ELSE 0 END), 0) AS linked_user", false)
            ->get()
            ->getRowArray() ?? [];

        $total    = (int) ($summaryRow['total'] ?? 0);
        $lastPage = max(1, (int) ceil($total / $perPage));

        $listBuilder = $this->db->table('karyawan')
            ->select('karyawan.nik, karyawan.nama_karyawan, karyawan.id_divisi, karyawan.id_level, karyawan.id_user, karyawan.status, auth_groups.name as divisi, auth_permissions.name as level, users.username')
            ->join('auth_groups', 'auth_groups.id = karyawan.id_divisi', 'left')
            ->join('auth_permissions', 'auth_permissions.id = karyawan.id_level', 'left')
            ->join('users', 'users.id = karyawan.id_user', 'left');
        $this->applyRawFilters($listBuilder, $filters);

        $rows = $listBuilder
            ->orderBy('karyawan.nama_karyawan', 'ASC')
            ->orderBy('karyawan.nik', 'ASC')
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
                'total'       => $total,
                'aktif'       => (int) ($summaryRow['aktif'] ?? 0),
                'nonaktif'    => (int) ($summaryRow['nonaktif'] ?? 0),
                'linked_user' => (int) ($summaryRow['linked_user'] ?? 0),
            ],
        ];
    }

    public function formatRawRow(object $row): array
    {
        $idUser = $row->id_user ?? null;
        $normalizedUserId = ($idUser !== null && $idUser !== '' && (int) $idUser > 0) ? (int) $idUser : null;

        return [
            'nik'           => (string) ($row->nik ?? ''),
            'nama_karyawan' => (string) ($row->nama_karyawan ?? ''),
            'id_divisi'     => ($row->id_divisi !== null && $row->id_divisi !== '') ? (int) $row->id_divisi : null,
            'id_level'      => ($row->id_level !== null && $row->id_level !== '') ? (int) $row->id_level : null,
            'id_user'       => $normalizedUserId,
            'status'        => ((int) ($row->status ?? 0) === 1) ? 1 : 0,
            'divisi'        => isset($row->divisi) && $row->divisi !== '' ? (string) $row->divisi : null,
            'level'         => isset($row->level) && $row->level !== '' ? (string) $row->level : null,
            'username'      => isset($row->username) && $row->username !== '' ? (string) $row->username : null,
        ];
    }

    /**
     * Mencari karyawan berdasarkan id_user.
     */
    public function findByUserId(int $userId): ?object
    {
        return $this->karyawanModel->where('id_user', $userId)->first();
    }

    /**
     * Insert karyawan baru.
     */
    public function insert(array $data): bool
    {
        return (bool) $this->karyawanModel->insert($data);
    }

    /**
     * Update karyawan berdasarkan NIK.
     */
    public function update(string $nik, array $data): bool
    {
        return (bool) $this->karyawanModel->update($nik, $data);
    }

    /**
     * Tautkan user ID ke karyawan.
     */
    public function linkUser(string $nik, int $userId): bool
    {
        return (bool) $this->karyawanModel->update($nik, ['id_user' => $userId]);
    }

    /**
     * Toggle status aktif karyawan.
     */
    public function toggleStatus(string $nik, int $newStatus): bool
    {
        return (bool) $this->karyawanModel->update($nik, ['status' => $newStatus]);
    }

    /**
     * Mengambil daftar seluruh grup divisi (auth_groups).
     */
    public function getDivisiList(): array
    {
        return $this->groupModel->findAll();
    }

    /**
     * Mengambil daftar seluruh level hak akses (auth_permissions).
     */
    public function getLevelList(): array
    {
        return $this->permissionModel->findAll();
    }

    /**
     * Mengambil opsi divisi ternormalisasi untuk endpoint API /meta.
     */
    public function getNormalizedDivisiOptions(): array
    {
        return $this->normalizeOptionRows($this->getDivisiList());
    }

    /**
     * Mengambil opsi level ternormalisasi untuk endpoint API /meta.
     */
    public function getNormalizedLevelOptions(): array
    {
        return $this->normalizeOptionRows($this->getLevelList());
    }

    private function applyRawFilters(BaseBuilder $builder, array $filters): void
    {
        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $builder->groupStart()
                ->like('karyawan.nik', $search)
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

        $status = $filters['status'] ?? null;
        if ($status !== null && $status !== '' && $status !== 'all' && in_array((string) $status, ['0', '1'], true)) {
            $builder->where('karyawan.status', (int) $status);
        }
    }

    private function normalizeOptionRows(array $rows): array
    {
        return array_values(array_map(static function (object|array $row): array {
            return [
                'id'          => (int) (is_object($row) ? ($row->id ?? 0) : ($row['id'] ?? 0)),
                'name'        => (string) (is_object($row) ? ($row->name ?? '') : ($row['name'] ?? '')),
                'description' => (string) (is_object($row) ? ($row->description ?? '') : ($row['description'] ?? '')),
            ];
        }, $rows));
    }
}
