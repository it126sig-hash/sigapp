<?php

namespace App\Repositories\Siteplan;

use App\Models\KavlingCatatanLogModel;
use CodeIgniter\Database\BaseConnection;

class KavlingCatatanRepository
{
    protected BaseConnection $db;
    protected KavlingCatatanLogModel $model;

    public function __construct(?BaseConnection $db = null, ?KavlingCatatanLogModel $model = null)
    {
        $this->db    = $db ?? db_connect();
        $this->model = $model ?? new KavlingCatatanLogModel();
    }

    public function hasTable(): bool
    {
        return $this->db->tableExists('kavling_catatan_log');
    }

    public function insertLog(array $data): int
    {
        if (! $this->hasTable()) {
            return 0;
        }

        $inserted = $this->model->insert($data, true);

        return is_numeric($inserted) ? (int) $inserted : 0;
    }

    /**
     * Mengambil konteks proyek, jalan, mkdt, dan produksi terbaru dari database untuk daftar id_kavling.
     *
     * @param int[] $kavlingIds
     * @return array<int, array<string, mixed>>
     */
    public function findKavlingsContextByIds(array $kavlingIds): array
    {
        $ids = array_values(array_unique(array_filter(
            array_map('intval', $kavlingIds),
            static fn (int $id): bool => $id > 0
        )));

        if ($ids === []) {
            return [];
        }

        $rows = $this->db->table('kavling k')
            ->select('k.id_kavling, k.no_kavling, k.id_mkdt, k.id_produksi, j.nama_jalan, c.id_proyek')
            ->join('jalan j', 'j.id_jalan = k.id_jalan', 'left')
            ->join('cluster c', 'c.id_cluster = j.id_cluster', 'left')
            ->whereIn('k.id_kavling', $ids)
            ->get()
            ->getResultArray();

        $indexed = [];
        foreach ($rows as $row) {
            $id = (int) ($row['id_kavling'] ?? 0);
            if ($id > 0) {
                $indexed[$id] = [
                    'id_kavling'  => $id,
                    'no_kavling'  => (string) ($row['no_kavling'] ?? ''),
                    'nama_jalan'  => (string) ($row['nama_jalan'] ?? ''),
                    'id_proyek'   => (int) ($row['id_proyek'] ?? 0),
                    'id_mkdt'     => isset($row['id_mkdt']) && is_numeric($row['id_mkdt']) && (int) $row['id_mkdt'] > 0 ? (int) $row['id_mkdt'] : null,
                    'id_produksi' => isset($row['id_produksi']) && is_numeric($row['id_produksi']) && (int) $row['id_produksi'] > 0 ? (int) $row['id_produksi'] : null,
                ];
            }
        }

        return $indexed;
    }

    /**
     * @return array{author_name: string, author_username: string}
     */
    public function findAuthorById(int $userId): array
    {
        if ($userId <= 0) {
            return [
                'author_name'     => 'System',
                'author_username' => 'system',
            ];
        }

        $row = $this->db->table('users')
            ->select('id, username, name')
            ->where('id', $userId)
            ->get()
            ->getRowArray();

        if (! $row) {
            return [
                'author_name'     => 'User #' . $userId,
                'author_username' => '',
            ];
        }

        $name     = trim((string) ($row['name'] ?? ''));
        $username = trim((string) ($row['username'] ?? ''));

        return [
            'author_name'     => $name !== '' ? $name : ($username !== '' ? $username : 'User #' . $userId),
            'author_username' => $username,
        ];
    }

    /**
     * Mengambil riwayat catatan kavling berpaginasi beserta nama pembuat.
     *
     * @return array{items: array<int, array<string, mixed>>, total: int, page: int, per_page: int}
     */
    public function getHistory(int $idKavling, ?string $departemen = null, int $page = 1, int $perPage = 20): array
    {
        $page    = max(1, $page);
        $perPage = max(1, min(100, $perPage));
        $offset  = ($page - 1) * $perPage;

        if ($idKavling <= 0 || ! $this->hasTable()) {
            return [
                'items'    => [],
                'total'    => 0,
                'page'     => $page,
                'per_page' => $perPage,
            ];
        }

        $countBuilder = $this->db->table('kavling_catatan_log l')
            ->where('l.id_kavling', $idKavling);
        if ($departemen !== null && $departemen !== '') {
            $countBuilder->where('l.departemen', $departemen);
        }
        $total = (int) $countBuilder->countAllResults();

        $listBuilder = $this->db->table('kavling_catatan_log l')
            ->select("l.id, l.id_proyek, l.id_kavling, l.id_mkdt, l.departemen, l.konteks, l.catatan, l.batch_uuid, l.add_by, l.created_at, COALESCE(NULLIF(TRIM(u.name), ''), u.username, 'User') AS author_name, COALESCE(u.username, '') AS author_username", false)
            ->join('users u', 'u.id = l.add_by', 'left')
            ->where('l.id_kavling', $idKavling);

        if ($departemen !== null && $departemen !== '') {
            $listBuilder->where('l.departemen', $departemen);
        }

        $rows = $listBuilder
            ->orderBy('l.created_at', 'DESC')
            ->orderBy('l.id', 'DESC')
            ->limit($perPage, $offset)
            ->get()
            ->getResultArray();

        return [
            'items'    => $rows,
            'total'    => $total,
            'page'     => $page,
            'per_page' => $perPage,
        ];
    }

    /**
     * Mengambil catatan terakhir untuk masing-masing departemen pada sebuah kavling.
     *
     * @return array<string, array<string, mixed>>
     */
    public function getLatestByDepartemen(int $idKavling): array
    {
        if ($idKavling <= 0 || ! $this->hasTable()) {
            return [];
        }

        $rows = $this->db->table('kavling_catatan_log l')
            ->select("l.id, l.id_proyek, l.id_kavling, l.id_mkdt, l.departemen, l.konteks, l.catatan, l.batch_uuid, l.add_by, l.created_at, COALESCE(NULLIF(TRIM(u.name), ''), u.username, 'User') AS author_name, COALESCE(u.username, '') AS author_username", false)
            ->join('users u', 'u.id = l.add_by', 'left')
            ->where('l.id_kavling', $idKavling)
            ->orderBy('l.created_at', 'DESC')
            ->orderBy('l.id', 'DESC')
            ->get()
            ->getResultArray();

        $latest = [];
        foreach ($rows as $row) {
            $dept = (string) ($row['departemen'] ?? '');
            if ($dept !== '' && ! isset($latest[$dept])) {
                $latest[$dept] = $row;
            }
        }

        return $latest;
    }

    /**
     * Mengambil satu baris catatan terakhir untuk pasangan kavling & departemen.
     *
     * @return array<string, mixed>|null
     */
    public function getLatestNoteRowByDepartemen(int $idKavling, string $departemen): ?array
    {
        if ($idKavling <= 0 || $departemen === '' || ! $this->hasTable()) {
            return null;
        }

        $row = $this->db->table('kavling_catatan_log')
            ->select('id, id_proyek, id_kavling, id_mkdt, departemen, konteks, catatan, batch_uuid, add_by, created_at')
            ->where('id_kavling', $idKavling)
            ->where('departemen', $departemen)
            ->orderBy('created_at', 'DESC')
            ->orderBy('id', 'DESC')
            ->limit(1)
            ->get()
            ->getRowArray();

        return $row ?: null;
    }

    /**
     * Mencari transaksi MKDT aktif (non-Batal) terbaru pada sebuah kavling.
     *
     * @return array<string, mixed>|null
     */
    public function findActiveMkdtByKavling(int $idKavling): ?array
    {
        if ($idKavling <= 0 || ! $this->db->tableExists('mkdt')) {
            return null;
        }

        $kavlingRow = $this->db->table('kavling')
            ->select('id_mkdt')
            ->where('id_kavling', $idKavling)
            ->get()
            ->getRowArray();

        $linkedId = (int) ($kavlingRow['id_mkdt'] ?? 0);
        if ($linkedId > 0) {
            $linked = $this->db->table('mkdt')
                ->select('id_mkdt, id_kavling, status_mkdt, is_batal, keterangan_status, keterangan')
                ->where('id_mkdt', $linkedId)
                ->where('COALESCE(is_batal, 0)', 0, false)
                ->where("COALESCE(status_mkdt, '') !=", 'Batal')
                ->get()
                ->getRowArray();

            if ($linked) {
                return $linked;
            }
        }

        $latest = $this->db->table('mkdt')
            ->select('id_mkdt, id_kavling, status_mkdt, is_batal, keterangan_status, keterangan')
            ->where('id_kavling', $idKavling)
            ->where('COALESCE(is_batal, 0)', 0, false)
            ->where("COALESCE(status_mkdt, '') !=", 'Batal')
            ->orderBy('id_mkdt', 'DESC')
            ->limit(1)
            ->get()
            ->getRowArray();

        return $latest ?: null;
    }

    /**
     * Menyinkronkan kolom mkdt.keterangan_status dari catatan MKDT terbaru.
     */
    public function updateMkdtKeteranganStatus(int $idMkdt, string $keteranganStatus, int $userId, string $now): bool
    {
        if ($idMkdt <= 0 || ! $this->db->tableExists('mkdt')) {
            return false;
        }

        return (bool) $this->db->table('mkdt')
            ->where('id_mkdt', $idMkdt)
            ->update([
                'keterangan_status' => $keteranganStatus,
                'edit_by'           => $userId > 0 ? $userId : null,
                'updated_at'        => $now,
            ]);
    }
}
