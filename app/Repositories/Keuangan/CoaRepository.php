<?php

namespace App\Repositories\Keuangan;

use CodeIgniter\Database\BaseConnection;

class CoaRepository
{
    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? \Config\Database::connect();
    }

    public function getDb(): BaseConnection
    {
        return $this->db;
    }

    public function getByProject(int $idProyek, array $filters = []): array
    {
        $builder = $this->db->table('coa c')
            ->select('c.*, p.no_akun AS parent_no_akun, p.nama_akun AS parent_nama_akun')
            ->join('coa p', 'p.id = c.parent_id', 'left')
            ->where('c.id_proyek', $idProyek);

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $builder->groupStart()
                ->like('c.no_akun', $search)
                ->orLike('c.nama_akun', $search)
                ->orLike('c.tipe_akun', $search)
                ->groupEnd();
        }

        if (array_key_exists('is_active', $filters) && $filters['is_active'] !== '' && $filters['is_active'] !== null) {
            $builder->where('c.is_active', (int) $filters['is_active']);
        }

        if (array_key_exists('is_header', $filters) && $filters['is_header'] !== '' && $filters['is_header'] !== null) {
            $builder->where('c.is_header', (int) $filters['is_header']);
        }

        $tipeAkun = trim((string) ($filters['tipe_akun'] ?? ''));
        if ($tipeAkun !== '') {
            $builder->where('c.tipe_akun', $tipeAkun);
        }

        return $builder
            ->orderBy('c.sort_order', 'ASC')
            ->orderBy('c.no_akun', 'ASC')
            ->get()
            ->getResult();
    }

    public function getActiveLeafOptions(int $idProyek): array
    {
        return $this->db->table('coa c')
            ->select('c.id, c.id_proyek, c.no_akun, c.nama_akun, c.tipe_akun, c.parent_id, c.level, c.sort_order, p.no_akun AS parent_no_akun, p.nama_akun AS parent_nama_akun')
            ->join('coa p', 'p.id = c.parent_id', 'left')
            ->where('c.id_proyek', $idProyek)
            ->where('c.is_header', 0)
            ->where('c.is_active', 1)
            ->orderBy('c.sort_order', 'ASC')
            ->orderBy('c.no_akun', 'ASC')
            ->get()
            ->getResult();
    }

    public function findById(int $id): ?object
    {
        if ($id <= 0) {
            return null;
        }

        $row = $this->db->table('coa')
            ->where('id', $id)
            ->get()
            ->getRow();

        return $row ?: null;
    }

    public function findByProjectAndNoAkun(int $idProyek, string $noAkun): ?object
    {
        if ($idProyek <= 0 || trim($noAkun) === '') {
            return null;
        }

        $row = $this->db->table('coa')
            ->where('id_proyek', $idProyek)
            ->where('no_akun', trim($noAkun))
            ->get()
            ->getRow();

        return $row ?: null;
    }

    public function hasActiveChildren(int $id): bool
    {
        if ($id <= 0) {
            return false;
        }

        return $this->db->table('coa')
            ->where('parent_id', $id)
            ->where('is_active', 1)
            ->countAllResults() > 0;
    }

    public function hasChildren(int $id): bool
    {
        if ($id <= 0) {
            return false;
        }

        return $this->db->table('coa')
            ->where('parent_id', $id)
            ->countAllResults() > 0;
    }

    public function countCashoutUsage(int $idCoa): int
    {
        if ($idCoa <= 0) {
            return 0;
        }

        return $this->db->table('cashout')
            ->where('is_deleted', 0)
            ->groupStart()
                ->where('id_coa', $idCoa)
                ->orWhere('id_coa_kas', $idCoa)
            ->groupEnd()
            ->countAllResults();
    }

    public function getItemDefaults(int $idProyek): array
    {
        $escapedProyekId = (int) $idProyek;

        return $this->db->table('list_cashout lc')
            ->select('lc.id AS id_item_cashout, lc.item AS nama_item, lc.sort, cid.id AS id_default, cid.id_coa, c.no_akun, c.nama_akun, c.tipe_akun, c.is_active AS coa_is_active, c.is_header AS coa_is_header')
            ->join('coa_item_default cid', "cid.id_item_cashout = lc.id AND cid.id_proyek = {$escapedProyekId}", 'left', false)
            ->join('coa c', 'c.id = cid.id_coa', 'left')
            ->where('lc.deleted_at', null)
            ->orderBy('lc.sort', 'ASC')
            ->orderBy('lc.id', 'ASC')
            ->get()
            ->getResult();
    }

    public function upsertItemDefault(int $idProyek, int $idItemCashout, ?int $idCoa): bool
    {
        if ($idCoa === null) {
            return (bool) $this->db->table('coa_item_default')
                ->where('id_proyek', $idProyek)
                ->where('id_item_cashout', $idItemCashout)
                ->delete();
        }

        $now = date('Y-m-d H:i:s');
        $existing = $this->db->table('coa_item_default')
            ->select('id')
            ->where('id_proyek', $idProyek)
            ->where('id_item_cashout', $idItemCashout)
            ->get()
            ->getRow();

        if ($existing) {
            return (bool) $this->db->table('coa_item_default')
                ->where('id', (int) $existing->id)
                ->update([
                    'id_coa'     => $idCoa,
                    'updated_at' => $now,
                ]);
        }

        return (bool) $this->db->table('coa_item_default')
            ->insert([
                'id_proyek'       => $idProyek,
                'id_item_cashout' => $idItemCashout,
                'id_coa'          => $idCoa,
                'created_at'      => $now,
                'updated_at'      => $now,
            ]);
    }

    public function getDefaultCoaForItem(int $idProyek, int $idItemCashout): ?object
    {
        if ($idProyek <= 0 || $idItemCashout <= 0) {
            return null;
        }

        $row = $this->db->table('coa_item_default cid')
            ->select('c.*, cid.id_item_cashout')
            ->join('coa c', 'c.id = cid.id_coa')
            ->where('cid.id_proyek', $idProyek)
            ->where('cid.id_item_cashout', $idItemCashout)
            ->where('c.is_active', 1)
            ->where('c.is_header', 0)
            ->get()
            ->getRow();

        return $row ?: null;
    }

    public function getProyekList(): array
    {
        return $this->db->table('proyek')
            ->select('id_proyek, nama_proyek, kode_keuangan')
            ->where('deleted_at', null)
            ->orderBy('order_by', 'ASC')
            ->orderBy('id_proyek', 'ASC')
            ->get()
            ->getResult();
    }

    public function itemCashoutExists(int $idItemCashout): bool
    {
        if ($idItemCashout <= 0) {
            return false;
        }

        return $this->db->table('list_cashout')
            ->where('id', $idItemCashout)
            ->where('deleted_at', null)
            ->countAllResults() > 0;
    }

    public function proyekExists(int $idProyek): bool
    {
        if ($idProyek <= 0) {
            return false;
        }

        return $this->db->table('proyek')
            ->where('id_proyek', $idProyek)
            ->where('deleted_at', null)
            ->countAllResults() > 0;
    }

    public function insertCoa(array $data): int
    {
        $this->db->table('coa')->insert($data);

        return (int) $this->db->insertID();
    }

    public function updateCoa(int $id, array $data): bool
    {
        return (bool) $this->db->table('coa')
            ->where('id', $id)
            ->update($data);
    }

    public function getChildrenByParent(int $parentId): array
    {
        return $this->db->table('coa')
            ->where('parent_id', $parentId)
            ->get()
            ->getResult();
    }
}
