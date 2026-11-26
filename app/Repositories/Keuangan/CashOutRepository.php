<?php

namespace App\Repositories\Keuangan;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Model;
use RuntimeException;

class CashOutRepository extends Model
{
    protected $table = 'cashout';
    protected $primaryKey = 'id';
    protected $returnType = 'object';
    protected $useTimestamps = true;
    protected $useSoftDeletes = true;
    protected $allowedFields = [
        'id_item_cashout',
        'id_kavling',
        'nominal',
        'tanggal_bayar',
        'keterangan',
        'no_voucher',
        'id_proyek',
        'total',
        'id_coa',
        'coa_no_akun',
        'coa_nama_akun',
        'id_coa_kas',
        'penerima',
        'lampiran_path',
        'lampiran_name',
        'status',
        'void_reason',
        'void_at',
        'void_by',
        'is_deleted',
        'deleted_at',
        'deleted_by',
        'add_by',
        'edit_by',
    ];
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';
    protected $deletedField = 'deleted_at';

    public function getDb(): BaseConnection
    {
        return $this->db;
    }

    public function getListItem(string $search = ''): array
    {
        return $this->db->table('list_cashout lc')
            ->where('lc.deleted_at', null)
            ->where('lc.item LIKE', '%' . $search . '%')
            ->orderBy('lc.sort', 'ASC')
            ->orderBy('lc.id', 'ASC')
            ->get()
            ->getResult();
    }

    public function getListItemSelect2(string $search = ''): array
    {
        return array_map(static function ($row): array {
            return [
                'id'   => (int) ($row->id ?? 0),
                'text' => (string) ($row->item ?? ''),
                'item' => (string) ($row->item ?? ''),
                'sort' => isset($row->sort) ? (int) $row->sort : null,
            ];
        }, $this->getListItem($search));
    }

    public function getKavlingDetail(int $idKavling): ?object
    {
        if ($idKavling <= 0) {
            return null;
        }

        $row = $this->db->table('kavling')
            ->select('id_kavling, id_mkdt')
            ->where('id_kavling', $idKavling)
            ->get()
            ->getRow();

        return $row ?: null;
    }

    public function hasKonsumenForKavling(int $idKavling): bool
    {
        if ($idKavling <= 0) {
            return false;
        }

        $row = $this->db->table('kavling k')
            ->select('k.id_kavling')
            ->join('mkdt m', 'm.id_mkdt = k.id_mkdt')
            ->join('konsumen kon', 'kon.id_konsumen = m.id_konsumen')
            ->where('k.id_kavling', $idKavling)
            ->get()
            ->getRow();

        return $row !== null;
    }

    public function getRiwayatBayarCashOutByIDKavling(int $id_kavling)
    {
        if ($id_kavling <= 0) {
            return [];
        }

        return $this->db->table('cashout_alokasi ca')
            ->select([
                'c.id',
                'c.id_kavling',
                'c.id_item_cashout',
                'ca.nominal AS nominal',
                'c.total',
                'c.tanggal_bayar',
                'c.keterangan',
                'c.no_voucher',
                'c.id_proyek',
                'c.id_coa',
                'c.coa_no_akun',
                'c.coa_nama_akun',
                'c.penerima',
                'c.status',
                'c.is_deleted',
                'c.add_by',
                'c.created_at',
                'c.edit_by',
                'c.updated_at',
                'ca.id AS id_alokasi',
                'ca.target_type',
                'ca.allocation_type',
                'lc.item',
                'u.username AS uadd_by',
                'e.username AS uedit_by',
                "COALESCE(NULLIF(u.name, ''), u.username) AS add_by_name",
            ], false)
            ->join('cashout c', 'c.id = ca.id_cashout')
            ->join('list_cashout lc', 'lc.id = c.id_item_cashout', 'left')
            ->join('users u', 'u.id = c.add_by', 'left')
            ->join('users e', 'e.id = c.edit_by', 'left')
            ->where('ca.target_type', 'kavling')
            ->where('ca.id_kavling', $id_kavling)
            ->where('c.is_deleted', 0)
            ->groupStart()
                ->where('c.status', null)
                ->orWhere('c.status !=', 'void')
            ->groupEnd()
            ->orderBy('c.tanggal_bayar', 'DESC')
            ->orderBy('c.id', 'DESC')
            ->orderBy('ca.id', 'DESC')
            ->get()
            ->getResult();
    }

    public function softDelete($id)
    {
        return $this->db->table('cashout')
            ->where('id', $id)
            ->update(['is_deleted' => 1, 'deleted_at' => date('Y-m-d H:i:s')]);
    }

    public function insertHeader(array $payload): int
    {
        if (! $this->db->table('cashout')->insert($payload)) {
            throw new RuntimeException('Gagal menyimpan header cashout.');
        }

        return (int) $this->db->insertID();
    }

    public function findRawById(int $id): ?object
    {
        if ($id <= 0) {
            return null;
        }

        $row = $this->db->table('cashout')
            ->where('id', $id)
            ->get()
            ->getRow();

        return $row ?: null;
    }

    public function markVoid(int $id, array $payload): bool
    {
        if ($id <= 0) {
            return false;
        }

        return (bool) $this->db->table('cashout')
            ->where('id', $id)
            ->update($payload);
    }

    public function getListV2(array $filters = []): array
    {
        $builder = $this->db->table('cashout c')
            ->select([
                'c.id',
                'c.no_voucher',
                'c.id_proyek',
                'p.nama_proyek',
                'c.id_kavling',
                'c.id_item_cashout',
                'lc.item',
                'lc.item AS nama_item',
                'c.tanggal_bayar',
                'c.nominal',
                'c.total',
                'c.id_coa',
                'c.coa_no_akun',
                'c.coa_nama_akun',
                'c.id_coa_kas',
                'ck.no_akun AS coa_kas_no_akun',
                'ck.nama_akun AS coa_kas_nama_akun',
                'c.penerima',
                'c.keterangan',
                'c.lampiran_path',
                'c.lampiran_name',
                'c.status',
                'c.is_deleted',
                'c.void_reason',
                'c.void_at',
                'c.void_by',
                'c.add_by',
                'c.created_at',
                'c.edit_by',
                'c.updated_at',
                'u.username AS uadd_by',
                "COALESCE(NULLIF(u.name, ''), u.username) AS add_by_name",
                "COALESCE(NULLIF(uv.name, ''), uv.username) AS void_by_name",
            ], false)
            ->join('proyek p', 'p.id_proyek = c.id_proyek', 'left')
            ->join('list_cashout lc', 'lc.id = c.id_item_cashout', 'left')
            ->join('coa ck', 'ck.id = c.id_coa_kas', 'left')
            ->join('users u', 'u.id = c.add_by', 'left')
            ->join('users uv', 'uv.id = c.void_by', 'left');

        $idProyek = isset($filters['id_proyek']) && $filters['id_proyek'] !== '' ? (int) $filters['id_proyek'] : 0;
        if ($idProyek > 0) {
            $builder->where('c.id_proyek', $idProyek);
        }

        $dateFrom = trim((string) ($filters['date_from'] ?? ''));
        if ($dateFrom !== '') {
            $builder->where('c.tanggal_bayar >=', $dateFrom);
        }

        $dateTo = trim((string) ($filters['date_to'] ?? ''));
        if ($dateTo !== '') {
            $builder->where('c.tanggal_bayar <=', $dateTo);
        }

        $idCoa = isset($filters['id_coa']) && $filters['id_coa'] !== '' ? (int) $filters['id_coa'] : 0;
        if ($idCoa > 0) {
            $builder->where('c.id_coa', $idCoa);
        }

        $targetType = strtolower(trim((string) ($filters['target_type'] ?? '')));
        if (in_array($targetType, ['kavling', 'umum'], true)) {
            $escapedTarget = $this->db->escape($targetType);
            $builder->where(
                "EXISTS (SELECT 1 FROM cashout_alokasi ca_filter WHERE ca_filter.id_cashout = c.id AND ca_filter.target_type = {$escapedTarget})",
                null,
                false
            );
        }

        $idCluster = isset($filters['id_cluster']) && $filters['id_cluster'] !== '' ? (int) $filters['id_cluster'] : 0;
        $idJalan   = isset($filters['id_jalan']) && $filters['id_jalan'] !== '' ? (int) $filters['id_jalan'] : 0;
        if ($idCluster > 0 || $idJalan > 0) {
            $locConditions = [
                'ca_loc.id_cashout = c.id',
                "ca_loc.target_type = 'kavling'",
            ];
            if ($idCluster > 0) {
                $locConditions[] = "j_loc.id_cluster = {$idCluster}";
            }
            if ($idJalan > 0) {
                $locConditions[] = "j_loc.id_jalan = {$idJalan}";
            }
            $locWhere = implode(' AND ', $locConditions);
            $builder->where(
                "EXISTS (SELECT 1 FROM cashout_alokasi ca_loc JOIN kavling k_loc ON k_loc.id_kavling = ca_loc.id_kavling JOIN jalan j_loc ON j_loc.id_jalan = k_loc.id_jalan WHERE {$locWhere})",
                null,
                false
            );
        }

        $status = strtolower(trim((string) ($filters['status'] ?? 'paid')));
        if ($status === '' || $status === 'paid') {
            $builder->where('c.is_deleted', 0)
                ->groupStart()
                    ->where('c.status', null)
                    ->orWhere('c.status !=', 'void')
                ->groupEnd();
        } elseif ($status === 'void') {
            $builder->groupStart()
                ->where('c.is_deleted', 1)
                ->orWhere('c.status', 'void')
                ->groupEnd();
        }

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $builder->groupStart()
                ->like('c.no_voucher', $search)
                ->orLike('c.penerima', $search)
                ->orLike('c.keterangan', $search)
                ->orLike('c.coa_no_akun', $search)
                ->orLike('c.coa_nama_akun', $search)
                ->orLike('lc.item', $search)
                ->groupEnd();
        }

        $rows = $builder
            ->orderBy('c.tanggal_bayar', 'DESC')
            ->orderBy('c.id', 'DESC')
            ->get()
            ->getResultArray();

        $paidCount       = 0;
        $voidCount       = 0;
        $totalNominalPaid = 0.0;
        $totalNominalVoid = 0.0;

        foreach ($rows as $row) {
            $isVoid = (int) ($row['is_deleted'] ?? 0) === 1 || (($row['status'] ?? '') === 'void');
            $amount = round((float) (($row['total'] ?? 0) > 0 ? $row['total'] : ($row['nominal'] ?? 0)), 2);

            if ($isVoid) {
                $voidCount++;
                $totalNominalVoid = round($totalNominalVoid + $amount, 2);
            } else {
                $paidCount++;
                $totalNominalPaid = round($totalNominalPaid + $amount, 2);
            }
        }

        $summaryNominal = $status === 'void' ? $totalNominalVoid : $totalNominalPaid;

        return [
            'rows'    => $rows,
            'summary' => [
                'total_count'        => count($rows),
                'total_transaksi'    => count($rows),
                'paid_count'         => $paidCount,
                'void_count'         => $voidCount,
                'total_nominal'      => $summaryNominal,
                'total_nominal_paid' => $totalNominalPaid,
                'total_nominal_void' => $totalNominalVoid,
            ],
        ];
    }

    public function findHeaderDetail(int $id): ?object
    {
        if ($id <= 0) {
            return null;
        }

        $row = $this->db->table('cashout c')
            ->select([
                'c.*',
                'p.nama_proyek',
                'p.kode_keuangan',
                'lc.item',
                'lc.item AS nama_item',
                'coa.no_akun AS master_coa_no_akun',
                'coa.nama_akun AS master_coa_nama_akun',
                'coa.tipe_akun AS coa_tipe_akun',
                'ck.no_akun AS coa_kas_no_akun',
                'ck.nama_akun AS coa_kas_nama_akun',
                'u.username AS uadd_by',
                "COALESCE(NULLIF(u.name, ''), u.username) AS add_by_name",
                'e.username AS uedit_by',
                "COALESCE(NULLIF(e.name, ''), e.username) AS edit_by_name",
                'uv.username AS uvoid_by',
                "COALESCE(NULLIF(uv.name, ''), uv.username) AS void_by_name",
            ], false)
            ->join('proyek p', 'p.id_proyek = c.id_proyek', 'left')
            ->join('list_cashout lc', 'lc.id = c.id_item_cashout', 'left')
            ->join('coa coa', 'coa.id = c.id_coa', 'left')
            ->join('coa ck', 'ck.id = c.id_coa_kas', 'left')
            ->join('users u', 'u.id = c.add_by', 'left')
            ->join('users e', 'e.id = c.edit_by', 'left')
            ->join('users uv', 'uv.id = c.void_by', 'left')
            ->where('c.id', $id)
            ->get()
            ->getRow();

        return $row ?: null;
    }

    /**
     * @param int[] $idCashouts
     * @return array<int, array{source_count: int, total_covered: float}>
     */
    public function getSourcesSummaryByCashoutIds(array $idCashouts): array
    {
        $ids = array_values(array_unique(array_filter(
            array_map('intval', $idCashouts),
            static fn (int $id): bool => $id > 0
        )));

        if ($ids === [] || ! $this->db->tableExists('cashout_source')) {
            return [];
        }

        $rows = $this->db->table('cashout_source')
            ->select('id_cashout, nominal_covered')
            ->whereIn('id_cashout', $ids)
            ->get()
            ->getResultArray();

        $summary = [];
        foreach ($rows as $row) {
            $cid = (int) $row['id_cashout'];
            if (! isset($summary[$cid])) {
                $summary[$cid] = [
                    'source_count'  => 0,
                    'total_covered' => 0.0,
                ];
            }
            $summary[$cid]['source_count']++;
            $summary[$cid]['total_covered'] = round(
                $summary[$cid]['total_covered'] + (float) ($row['nominal_covered'] ?? 0),
                2
            );
        }

        return $summary;
    }

    public function getKavlingOptions(int $idProyek, array $filters = []): array
    {
        if ($idProyek <= 0) {
            return [];
        }

        $builder = $this->db->table('kavling k')
            ->select([
                'k.id_kavling',
                'cl.id_cluster',
                'cl.nama_cluster',
                'j.id_jalan',
                'j.nama_jalan',
                'k.no_kavling',
                'k.id_mkdt',
                'm.id_mkdt AS mkdt_exists_id',
                'kon.id_konsumen AS konsumen_exists_id',
                'kon.nama_konsumen',
            ])
            ->join('jalan j', 'j.id_jalan = k.id_jalan')
            ->join('cluster cl', 'cl.id_cluster = j.id_cluster')
            ->join('mkdt m', 'm.id_mkdt = k.id_mkdt', 'left')
            ->join('konsumen kon', 'kon.id_konsumen = m.id_konsumen', 'left')
            ->where('cl.id_proyek', $idProyek)
            ->where('cl.deleted_at', null)
            ->where('j.deleted_at', null);

        $idCluster = isset($filters['id_cluster']) && $filters['id_cluster'] !== '' ? (int) $filters['id_cluster'] : 0;
        if ($idCluster > 0) {
            $builder->where('cl.id_cluster', $idCluster);
        }

        $idJalan = isset($filters['id_jalan']) && $filters['id_jalan'] !== '' ? (int) $filters['id_jalan'] : 0;
        if ($idJalan > 0) {
            $builder->where('j.id_jalan', $idJalan);
        }

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $builder->groupStart()
                ->like('cl.nama_cluster', $search)
                ->orLike('j.nama_jalan', $search)
                ->orLike('k.no_kavling', $search)
                ->orLike('kon.nama_konsumen', $search)
                ->groupEnd();
        }

        $rows = $builder
            ->orderBy('cl.nama_cluster', 'ASC')
            ->orderBy('j.nama_jalan', 'ASC')
            ->orderBy('LENGTH(k.no_kavling)', 'ASC', false)
            ->orderBy('k.no_kavling', 'ASC')
            ->get()
            ->getResultArray();

        return array_map(static function (array $row): array {
            $namaJalan = trim((string) ($row['nama_jalan'] ?? ''));
            $noKavling = trim((string) ($row['no_kavling'] ?? ''));
            if ($namaJalan !== '' && $noKavling !== '') {
                $kavlingLabel = "{$namaJalan} No {$noKavling}";
            } elseif ($namaJalan !== '') {
                $kavlingLabel = $namaJalan;
            } elseif ($noKavling !== '') {
                $kavlingLabel = "No {$noKavling}";
            } else {
                $kavlingLabel = '';
            }

            $idMkdt      = ! empty($row['id_mkdt']) ? (int) $row['id_mkdt'] : null;
            $hasKonsumen = ! empty($row['mkdt_exists_id']) && ! empty($row['konsumen_exists_id']);

            return [
                'id_kavling'    => (int) $row['id_kavling'],
                'id_cluster'    => (int) $row['id_cluster'],
                'nama_cluster'  => (string) ($row['nama_cluster'] ?? ''),
                'id_jalan'      => (int) $row['id_jalan'],
                'nama_jalan'    => $namaJalan,
                'no_kavling'    => $noKavling,
                'kavling_label' => $kavlingLabel,
                'id_mkdt'       => $idMkdt,
                'nama_konsumen' => isset($row['nama_konsumen']) && $row['nama_konsumen'] !== ''
                    ? (string) $row['nama_konsumen']
                    : null,
                'has_konsumen'  => $hasKonsumen,
            ];
        }, $rows);
    }

    /**
     * @return array{clusters: array<int, array<string, mixed>>, jalan: array<int, array<string, mixed>>}
     */
    public function getClusterJalanOptions(int $idProyek): array
    {
        if ($idProyek <= 0) {
            return [
                'clusters' => [],
                'jalan'    => [],
            ];
        }

        $clusters = $this->db->table('cluster')
            ->select('id_cluster, nama_cluster, id_proyek')
            ->where('id_proyek', $idProyek)
            ->where('deleted_at', null)
            ->orderBy('nama_cluster', 'ASC')
            ->get()
            ->getResultArray();

        $jalan = $this->db->table('jalan j')
            ->select('j.id_jalan, j.id_cluster, j.nama_jalan')
            ->join('cluster cl', 'cl.id_cluster = j.id_cluster')
            ->where('cl.id_proyek', $idProyek)
            ->where('cl.deleted_at', null)
            ->where('j.deleted_at', null)
            ->orderBy('j.nama_jalan', 'ASC')
            ->get()
            ->getResultArray();

        return [
            'clusters' => array_map(static fn (array $r): array => [
                'id_cluster'   => (int) $r['id_cluster'],
                'nama_cluster' => (string) ($r['nama_cluster'] ?? ''),
                'id_proyek'    => (int) $r['id_proyek'],
            ], $clusters),
            'jalan' => array_map(static fn (array $r): array => [
                'id_jalan'   => (int) $r['id_jalan'],
                'id_cluster' => (int) $r['id_cluster'],
                'nama_jalan' => (string) ($r['nama_jalan'] ?? ''),
            ], $jalan),
        ];
    }

    public function generateNextVoucherNumber(string $tanggalBayar): string
    {
        $cleanDate = substr(trim($tanggalBayar), 0, 10);
        $date      = \DateTime::createFromFormat('Y-m-d', $cleanDate);
        if ($date && $date->format('Y-m-d') === $cleanDate) {
            $year  = $date->format('Y');
            $month = $date->format('m');
        } else {
            $year  = date('Y');
            $month = date('m');
        }

        $prefix = "CO/{$year}/{$month}/";

        $rows = $this->db->table('cashout')
            ->select('no_voucher')
            ->like('no_voucher', $prefix, 'after')
            ->get()
            ->getResultArray();

        $max     = 0;
        $pattern = '/^' . preg_quote($prefix, '/') . '(\d+)$/';
        foreach ($rows as $row) {
            $code = (string) ($row['no_voucher'] ?? '');
            if (preg_match($pattern, $code, $matches)) {
                $seq = (int) $matches[1];
                if ($seq > $max) {
                    $max = $seq;
                }
            }
        }

        $next = $max + 1;

        return $prefix . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }

    public function resolveProjectIdByKavling(int $idKavling): ?int
    {
        if ($idKavling <= 0) {
            return null;
        }

        $row = $this->db->table('kavling k')
            ->select('cl.id_proyek')
            ->join('jalan j', 'j.id_jalan = k.id_jalan')
            ->join('cluster cl', 'cl.id_cluster = j.id_cluster')
            ->where('k.id_kavling', $idKavling)
            ->get()
            ->getRow();

        if (! $row || empty($row->id_proyek)) {
            return null;
        }

        return (int) $row->id_proyek;
    }

    /**
     * @param int[] $idKavlings
     * @return array<int, int>
     */
    public function resolveProjectIdsByKavlings(array $idKavlings): array
    {
        $ids = array_values(array_unique(array_filter(
            array_map('intval', $idKavlings),
            static fn (int $id): bool => $id > 0
        )));

        if ($ids === []) {
            return [];
        }

        $rows = $this->db->table('kavling k')
            ->select('k.id_kavling, cl.id_proyek')
            ->join('jalan j', 'j.id_jalan = k.id_jalan')
            ->join('cluster cl', 'cl.id_cluster = j.id_cluster')
            ->whereIn('k.id_kavling', $ids)
            ->get()
            ->getResultArray();

        $map = [];
        foreach ($rows as $row) {
            if (! empty($row['id_proyek'])) {
                $map[(int) $row['id_kavling']] = (int) $row['id_proyek'];
            }
        }

        return $map;
    }
}
