<?php

namespace App\Repositories\Auth;

use App\Models\UserModel;
use CodeIgniter\Database\BaseConnection;

class AuthUserRepository
{
    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    public function findProfileByUserId(int $userId): ?object
    {
        if ($userId <= 0) {
            return null;
        }

        $row = $this->db->table('users')
            ->select('users.id, users.username, users.email, users.name, users.profile_photo, karyawan.nama_karyawan')
            ->join('karyawan', 'karyawan.id_user = users.id', 'left')
            ->where('users.id', $userId)
            ->get()
            ->getRow();

        return $row ?: null;
    }

    public function getRolesByUserId(int $userId): array
    {
        if ($userId <= 0) {
            return [];
        }

        return $this->db->table('auth_groups')
            ->select('auth_groups.id, auth_groups.name, auth_groups.description')
            ->join('auth_groups_users', 'auth_groups.id = auth_groups_users.group_id')
            ->where('auth_groups_users.user_id', $userId)
            ->get()
            ->getResultArray();
    }

    public function findPasswordHash(int $userId): ?string
    {
        if ($userId <= 0) {
            return null;
        }

        $row = $this->db->table('users')
            ->select('password_hash')
            ->where('id', $userId)
            ->get()
            ->getRowArray();

        if (! $row || ! isset($row['password_hash'])) {
            return null;
        }

        return (string) $row['password_hash'];
    }

    public function existsUser(int $userId): bool
    {
        if ($userId <= 0) {
            return false;
        }

        return $this->db->table('users')
            ->where('id', $userId)
            ->countAllResults() === 1;
    }

    public function findAuthUser(int $userId): ?object
    {
        if ($userId <= 0) {
            return null;
        }

        $user = model(UserModel::class)->find($userId);

        return is_object($user) ? $user : null;
    }
}
