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

        $hasJalan      = $this->db->tableExists('jalan');
        $hasCluster    = $hasJalan && $this->db->tableExists('cluster');
        $hasProyek     = $hasCluster && $this->db->tableExists('proyek');
        $hasTipe       = $this->db->tableExists('tipe') && $this->db->fieldExists('id_tipe', 'kavling');
        $hasLuasTanah  = $this->db->fieldExists('luas_tanah', 'kavling');
        $hasTipeManual = $this->db->fieldExists('tipe_manual', 'kavling');

        $select = [
            'k.id_kavling',
            'k.id_mkdt',
            'k.id_jalan',
            'k.no_kavling',
        ];
        if ($hasLuasTanah) {
            $select[] = 'k.luas_tanah';
        }
        if ($hasTipeManual) {
            $select[] = 'k.tipe_manual';
        }

        $builder = $this->db->table('kavling k');
        if ($hasJalan) {
            $builder->join('jalan j', 'j.id_jalan = k.id_jalan', 'left');
            $select[] = 'j.nama_jalan';
        }
        if ($hasCluster) {
            $builder->join('cluster cl', 'cl.id_cluster = j.id_cluster', 'left');
            $select[] = 'cl.id_cluster';
            $select[] = 'cl.nama_cluster';
            $select[] = 'cl.id_proyek';
        }
        if ($hasProyek) {
            $builder->join('proyek p', 'p.id_proyek = cl.id_proyek', 'left');
            $select[] = 'p.nama_proyek';
        }
        if ($hasTipe) {
            $builder->join('tipe t', 't.id_tipe = k.id_tipe', 'left');
            $select[] = 'k.id_tipe';
            if ($this->db->fieldExists('tipe_rumah', 'tipe')) {
                $select[] = 't.tipe_rumah';
            }
            if ($this->db->fieldExists('no_tipe_rumah', 'tipe')) {
                $select[] = 't.no_tipe_rumah';
            }
            if ($this->db->fieldExists('lt', 'tipe')) {
                $select[] = 't.lt';
            }
            if ($this->db->fieldExists('lb', 'tipe')) {
                $select[] = 't.lb';
            }
        }

        $row = $builder
            ->select($select)
            ->where('k.id_kavling', $idKavling)
            ->get()
            ->getRow();

        if (! $row) {
            return null;
        }

        $namaJalan = trim((string) ($row->nama_jalan ?? ''));
        $noKavling = trim((string) ($row->no_kavling ?? ''));
        if ($namaJalan !== '' && $noKavling !== '') {
            $kavlingLabel = "{$namaJalan} No {$noKavling}";
        } elseif ($namaJalan !== '') {
            $kavlingLabel = $namaJalan;
        } elseif ($noKavling !== '') {
            $kavlingLabel = "No {$noKavling}";
        } else {
            $kavlingLabel = '';
        }

        $luasTanah = isset($row->luas_tanah) && is_numeric($row->luas_tanah) ? (float) $row->luas_tanah : 0.0;
        $ltTipe    = isset($row->lt) && is_numeric($row->lt) ? (float) $row->lt : 0.0;

        $row->id_kavling    = (int) $row->id_kavling;
        $row->id_mkdt       = ! empty($row->id_mkdt) ? (int) $row->id_mkdt : null;
        $row->id_proyek     = ! empty($row->id_proyek) ? (int) $row->id_proyek : null;
        $row->nama_proyek   = $this->nullableString($row->nama_proyek ?? null);
        $row->id_cluster    = ! empty($row->id_cluster) ? (int) $row->id_cluster : null;
        $row->nama_cluster  = $this->nullableString($row->nama_cluster ?? null);
        $row->id_jalan      = ! empty($row->id_jalan) ? (int) $row->id_jalan : null;
        $row->nama_jalan    = $namaJalan !== '' ? $namaJalan : null;
        $row->no_kavling    = $noKavling !== '' ? $noKavling : null;
        $row->kavling_label = $kavlingLabel;
        $row->luas_kavling  = $luasTanah > 0 ? $luasTanah : ($ltTipe > 0 ? $ltTipe : null);
        $row->nama_tipe     = $this->nullableString($row->tipe_rumah ?? null)
            ?? $this->nullableString($row->tipe_manual ?? null);

        return $row;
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

        $select = [
            'c.id',
            'c.id_kavling',
            'c.id_item_cashout',
            'ca.nominal AS nominal',
            'c.total',
            'c.total AS total_header',
            'c.tanggal_bayar',
            'c.keterangan',
            'c.no_voucher',
            'c.id_proyek',
            'c.id_coa',
            'c.coa_no_akun',
            'c.coa_nama_akun',
            'c.id_coa_kas',
            'c.penerima',
            'c.lampiran_path',
            'c.lampiran_name',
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
        ];

        $builder = $this->db->table('cashout_alokasi ca')
            ->join('cashout c', 'c.id = ca.id_cashout')
            ->join('list_cashout lc', 'lc.id = c.id_item_cashout', 'left')
            ->join('users u', 'u.id = c.add_by', 'left')
            ->join('users e', 'e.id = c.edit_by', 'left');

        if ($this->db->tableExists('coa')) {
            $builder
                ->join('coa coa', 'coa.id = c.id_coa', 'left')
                ->join('coa ck', 'ck.id = c.id_coa_kas', 'left');
            $select[] = 'coa.no_akun AS master_coa_no_akun';
            $select[] = 'coa.nama_akun AS master_coa_nama_akun';
            $select[] = 'ck.no_akun AS coa_kas_no_akun';
            $select[] = 'ck.nama_akun AS coa_kas_nama_akun';
        }

        $rows = $builder
            ->select($select, false)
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

        if ($rows === []) {
            return [];
        }

        $cashoutIds = array_values(array_unique(array_filter(
            array_map(static fn (object $row): int => (int) ($row->id ?? 0), $rows),
            static fn (int $id): bool => $id > 0
        )));

        $kavlingCountMap = [];
        if ($cashoutIds !== []) {
            $countRows = $this->db->table('cashout_alokasi')
                ->select('id_cashout, COUNT(*) AS kavling_count', false)
                ->whereIn('id_cashout', $cashoutIds)
                ->where('target_type', 'kavling')
                ->groupBy('id_cashout')
                ->get()
                ->getResultArray();

            foreach ($countRows as $cr) {
                $kavlingCountMap[(int) $cr['id_cashout']] = (int) $cr['kavling_count'];
            }
        }

        $sourcesCountMap = [];
        if ($cashoutIds !== [] && $this->db->tableExists('cashout_source')) {
            $srcRows = $this->db->table('cashout_source')
                ->select('id_cashout, COUNT(*) AS sources_count', false)
                ->whereIn('id_cashout', $cashoutIds)
                ->groupBy('id_cashout')
                ->get()
                ->getResultArray();

            foreach ($srcRows as $sr) {
                $sourcesCountMap[(int) $sr['id_cashout']] = (int) $sr['sources_count'];
            }
        }

        foreach ($rows as $row) {
            $cid          = (int) ($row->id ?? 0);
            $kavlingCount = $kavlingCountMap[$cid] ?? 1;
            $sourcesCount = $sourcesCountMap[$cid] ?? 0;

            $row->id_coa        = isset($row->id_coa) && $row->id_coa !== null ? (int) $row->id_coa : null;
            $row->coa_no_akun   = $this->nullableString($row->coa_no_akun ?? null)
                ?? $this->nullableString($row->master_coa_no_akun ?? null);
            $row->coa_nama_akun = $this->nullableString($row->coa_nama_akun ?? null)
                ?? $this->nullableString($row->master_coa_nama_akun ?? null);
            unset($row->master_coa_no_akun, $row->master_coa_nama_akun);

            $row->id_coa_kas        = isset($row->id_coa_kas) && $row->id_coa_kas !== null ? (int) $row->id_coa_kas : null;
            $row->coa_kas_no_akun   = $this->nullableString($row->coa_kas_no_akun ?? null);
            $row->coa_kas_nama_akun = $this->nullableString($row->coa_kas_nama_akun ?? null);
            $row->penerima          = $this->nullableString($row->penerima ?? null);
            $row->lampiran_path     = $this->nullableString($row->lampiran_path ?? null);
            $row->lampiran_name     = $this->nullableString($row->lampiran_name ?? null);

            $totalHeader            = round((float) ($row->total_header ?? $row->total ?? 0), 2);
            $row->total_header      = $totalHeader > 0 ? $totalHeader : round((float) ($row->nominal ?? 0), 2);
            $row->allocation_type   = $this->nullableString($row->allocation_type ?? null) ?? 'direct';
            $row->kavling_count     = $kavlingCount;
            $row->sources_count     = $sourcesCount;
            $row->target_scope      = $kavlingCount > 1
                ? 'multi_kavling'
                : (($row->target_type ?? 'kavling') === 'umum' ? 'umum' : 'single_kavling');
        }

        return $rows;
    }

    private function nullableString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $str = trim((string) $value);

        return $str === '' ? null : $str;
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

    public function updateCoaFields(int $id, array $payload): bool
    {
        if ($id <= 0 || $payload === []) {
            return false;
        }

        return (bool) $this->db->table('cashout')
            ->where('id', $id)
            ->update($payload);
    }

    public function syncLedgerProyekIfNull(int $idCashout, int $idProyek, ?int $actorId = null, ?string $updatedAt = null): int
    {
        if ($idCashout <= 0 || $idProyek <= 0 || ! $this->db->tableExists('finance_ledger')) {
            return 0;
        }

        $payload = [
            'id_proyek' => $idProyek,
        ];
        if ($updatedAt !== null && $updatedAt !== '') {
            $payload['updated_at'] = $updatedAt;
        }
        if ($actorId !== null && $actorId > 0) {
            $payload['edit_by'] = $actorId;
        }

        $this->db->table('finance_ledger')
            ->where('source_type', 'cashout_alokasi')
            ->where('source_detail_id', $idCashout)
            ->groupStart()
                ->where('id_proyek', null)
                ->orWhere('id_proyek', 0)
            ->groupEnd()
            ->update($payload);

        return (int) $this->db->affectedRows();
    }

    public function getListV2(array $filters = []): array
    {
        $builder = $this->db->table('cashout c')
            ->select([
                'c.id',
                'c.no_voucher',
                'COALESCE(c.id_proyek, cl_p.id_proyek) AS id_proyek',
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
                'coa.no_akun AS master_coa_no_akun',
                'coa.nama_akun AS master_coa_nama_akun',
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
            ->join('kavling k_p', 'k_p.id_kavling = c.id_kavling', 'left')
            ->join('jalan j_p', 'j_p.id_jalan = k_p.id_jalan', 'left')
            ->join('cluster cl_p', 'cl_p.id_cluster = j_p.id_cluster', 'left')
            ->join('proyek p', 'p.id_proyek = COALESCE(c.id_proyek, cl_p.id_proyek)', 'left', false)
            ->join('list_cashout lc', 'lc.id = c.id_item_cashout', 'left')
            ->join('coa coa', 'coa.id = c.id_coa', 'left')
            ->join('coa ck', 'ck.id = c.id_coa_kas', 'left')
            ->join('users u', 'u.id = c.add_by', 'left')
            ->join('users uv', 'uv.id = c.void_by', 'left');

        $idProyek = isset($filters['id_proyek']) && $filters['id_proyek'] !== '' ? (int) $filters['id_proyek'] : 0;
        if ($idProyek > 0) {
            $builder->groupStart()
                ->where('c.id_proyek', $idProyek)
                ->orGroupStart()
                    ->where('c.id_proyek', null)
                    ->groupStart()
                        ->where('cl_p.id_proyek', $idProyek)
                        ->orWhere(
                            "EXISTS (SELECT 1 FROM cashout_alokasi ca_p JOIN kavling ka_p ON ka_p.id_kavling = ca_p.id_kavling JOIN jalan ja_p ON ja_p.id_jalan = ka_p.id_jalan JOIN cluster cla_p ON cla_p.id_cluster = ja_p.id_cluster WHERE ca_p.id_cashout = c.id AND cla_p.id_proyek = {$idProyek})",
                            null,
                            false
                        )
                    ->groupEnd()
                ->groupEnd()
            ->groupEnd();
        }

        $dateFrom = trim((string) ($filters['date_from'] ?? ''));
        if ($dateFrom !== '') {
            $builder->where('c.tanggal_bayar >=', $dateFrom);
        }

        $dateTo = trim((string) ($filters['date_to'] ?? ''));
        if ($dateTo !== '') {
            $builder->where('c.tanggal_bayar <=', $dateTo);
        }

        $idCoaRaw = strtolower(trim((string) ($filters['id_coa'] ?? '')));
        if (in_array($idCoaRaw, ['none', '0', 'tanpa_coa'], true)) {
            $builder->groupStart()
                ->where('c.id_coa', null)
                ->orWhere('c.id_coa', 0)
            ->groupEnd();
        } else {
            $idCoa = (int) $idCoaRaw;
            if ($idCoa > 0) {
                $builder->where('c.id_coa', $idCoa);
            }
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
                ->orLike('coa.no_akun', $search)
                ->orLike('coa.nama_akun', $search)
                ->orLike('lc.item', $search)
                ->groupEnd();
        }

        $rows = $builder
            ->orderBy('c.tanggal_bayar', 'DESC')
            ->orderBy('c.id', 'DESC')
            ->get()
            ->getResultArray();

        $missingProyekCashoutIds = [];
        foreach ($rows as $row) {
            if (empty($row['id_proyek'])) {
                $missingProyekCashoutIds[] = (int) $row['id'];
            }
        }
        if ($missingProyekCashoutIds !== []) {
            $allocProyekMap = $this->resolveProjectMetaFromAllocations($missingProyekCashoutIds);
            foreach ($rows as &$row) {
                if (empty($row['id_proyek'])) {
                    $cid = (int) $row['id'];
                    if (isset($allocProyekMap[$cid])) {
                        $row['id_proyek']   = $allocProyekMap[$cid]['id_proyek'];
                        $row['nama_proyek'] = $allocProyekMap[$cid]['nama_proyek'];
                    }
                }
            }
            unset($row);
        }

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
        $summary        = [
            'total_count'        => count($rows),
            'total_transaksi'    => count($rows),
            'paid_count'         => $paidCount,
            'void_count'         => $voidCount,
            'total_nominal'      => $summaryNominal,
            'total_nominal_paid' => $totalNominalPaid,
            'total_nominal_void' => $totalNominalVoid,
        ];

        $hasPage     = array_key_exists('page', $filters) && $filters['page'] !== '' && $filters['page'] !== null;
        $hasPerPage  = array_key_exists('per_page', $filters) && $filters['per_page'] !== '' && $filters['per_page'] !== null;
        $isPaginated = $hasPage || $hasPerPage;

        if (! $isPaginated) {
            return [
                'rows'    => $rows,
                'summary' => $summary,
            ];
        }

        $totalItems  = count($rows);
        $page        = $hasPage ? max(1, (int) $filters['page']) : 1;
        $perPage     = $hasPerPage ? max(1, min(200, (int) $filters['per_page'])) : 25;
        $totalPages  = $totalItems > 0 ? (int) ceil($totalItems / $perPage) : 0;
        $offset      = ($page - 1) * $perPage;
        $pagedRows   = array_slice($rows, $offset, $perPage);
        $countOnPage = count($pagedRows);
        $from        = $countOnPage > 0 ? ($offset + 1) : 0;
        $to          = $countOnPage > 0 ? ($offset + $countOnPage) : 0;

        return [
            'rows'       => $pagedRows,
            'summary'    => $summary,
            'pagination' => [
                'page'        => $page,
                'per_page'    => $perPage,
                'total'       => $totalItems,
                'total_items' => $totalItems,
                'total_pages' => $totalPages,
                'from'        => $from,
                'to'          => $to,
            ],
        ];
    }

    /**
     * Resolusi lokasi & tipe kavling dengan prioritas: hargajual.id_tipe -> kavling.id_tipe -> kavling.tipe_manual.
     *
     * @param int[] $kavlingIds
     * @return array<int, array<string, mixed>>
     */
    public function getKavlingMetaMapByIds(array $kavlingIds): array
    {
        $ids = array_values(array_unique(array_filter(
            array_map('intval', $kavlingIds),
            static fn (int $id): bool => $id > 0
        )));
        if ($ids === [] || ! $this->db->tableExists('kavling')) {
            return [];
        }

        $hasJalan       = $this->db->tableExists('jalan');
        $hasCluster     = $hasJalan && $this->db->tableExists('cluster');
        $hasNamaCluster = $hasCluster && $this->db->fieldExists('nama_cluster', 'cluster');
        $hasTipe        = $this->db->tableExists('tipe') && $this->db->fieldExists('id_tipe', 'kavling');
        $hasNoTipeRumah = $hasTipe && $this->db->fieldExists('no_tipe_rumah', 'tipe');
        $hasTipeManual  = $this->db->fieldExists('tipe_manual', 'kavling');
        $hasHargaJual   = $this->db->tableExists('hargajual');
        $hasHargaAkhir  = $hasHargaJual && $this->db->fieldExists('harga_akhir', 'kavling');
        $hasMkdt        = $this->db->tableExists('mkdt');
        $hasMkdtHj      = $hasHargaJual && $hasMkdt && $this->db->fieldExists('id_hargajual', 'mkdt');
        $hasHjIdTipe    = $hasHargaJual && $this->db->fieldExists('id_tipe', 'hargajual');

        $hjJoinExpr = null;
        if ($hasHargaAkhir && $hasMkdtHj) {
            $hjJoinExpr = 'hj.id = COALESCE(NULLIF(k.harga_akhir, 0), NULLIF(m.id_hargajual, 0))';
        } elseif ($hasHargaAkhir) {
            $hjJoinExpr = 'hj.id = k.harga_akhir';
        } elseif ($hasMkdtHj) {
            $hjJoinExpr = 'hj.id = m.id_hargajual';
        }

        $tipeParts = [];
        if ($hjJoinExpr !== null && $hasHjIdTipe) {
            if ($hasTipe) {
                $tipeParts[] = "NULLIF(TRIM(t_hj.tipe_rumah), '')";
            }
            $tipeParts[] = "NULLIF(TRIM(hj.id_tipe), '')";
        }
        if ($hasTipe) {
            $tipeParts[] = "NULLIF(TRIM(t.tipe_rumah), '')";
        }
        if ($hasTipeManual) {
            $tipeParts[] = "NULLIF(TRIM(k.tipe_manual), '')";
        }
        $tipeExpr = $tipeParts !== [] ? ('COALESCE(' . implode(', ', $tipeParts) . ", '')") : "''";

        if ($hasNoTipeRumah) {
            $noTipeExpr = ($hjJoinExpr !== null && $hasHjIdTipe)
                ? "COALESCE(NULLIF(TRIM(t_hj.no_tipe_rumah), ''), NULLIF(TRIM(t.no_tipe_rumah), ''), '')"
                : "COALESCE(NULLIF(TRIM(t.no_tipe_rumah), ''), '')";
        } else {
            $noTipeExpr = "''";
        }

        $select = [
            'k.id_kavling',
            'k.no_kavling',
            $hasJalan ? 'j.id_jalan' : 'NULL AS id_jalan',
            $hasJalan ? 'j.nama_jalan' : "'' AS nama_jalan",
            $hasCluster ? 'cl.id_cluster' : 'NULL AS id_cluster',
            $hasNamaCluster ? 'cl.nama_cluster' : "'' AS nama_cluster",
            "{$tipeExpr} AS nama_tipe",
            "{$noTipeExpr} AS no_tipe_rumah",
        ];

        $builder = $this->db->table('kavling k')->select(implode(', ', $select), false);

        if ($hasJalan) {
            $builder->join('jalan j', 'j.id_jalan = k.id_jalan', 'left');
        }
        if ($hasCluster) {
            $builder->join('cluster cl', 'cl.id_cluster = j.id_cluster', 'left');
        }
        if ($hasTipe) {
            $builder->join('tipe t', 't.id_tipe = k.id_tipe', 'left');
        }
        if ($hasMkdt) {
            $builder->join('mkdt m', 'm.id_mkdt = k.id_mkdt', 'left');
        }
        if ($hjJoinExpr !== null) {
            $builder->join('hargajual hj', $hjJoinExpr, 'left', false);
            if ($hasHjIdTipe && $hasTipe) {
                $charType = strtolower((string) ($this->db->DBDriver ?? '')) === 'sqlite3' ? 'TEXT' : 'CHAR';
                $builder->join('tipe t_hj', "CAST(t_hj.id_tipe AS {$charType}) = TRIM(hj.id_tipe)", 'left', false);
            }
        }

        $rows = $builder->whereIn('k.id_kavling', $ids)->get()->getResultArray();

        $map = [];
        foreach ($rows as $row) {
            $idKavling = (int) $row['id_kavling'];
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
            $namaTipe = trim((string) ($row['nama_tipe'] ?? ''));

            $map[$idKavling] = [
                'id_kavling'    => $idKavling,
                'id_cluster'    => isset($row['id_cluster']) && $row['id_cluster'] !== null ? (int) $row['id_cluster'] : null,
                'nama_cluster'  => (string) ($row['nama_cluster'] ?? ''),
                'id_jalan'      => isset($row['id_jalan']) && $row['id_jalan'] !== null ? (int) $row['id_jalan'] : null,
                'nama_jalan'    => $namaJalan,
                'no_kavling'    => $noKavling,
                'kavling_label' => $kavlingLabel,
                'tipe_rumah'    => $namaTipe,
                'nama_tipe'     => $namaTipe,
                'no_tipe_rumah' => trim((string) ($row['no_tipe_rumah'] ?? '')),
            ];
        }

        return $map;
    }

    public function findHeaderDetail(int $id): ?object
    {
        if ($id <= 0) {
            return null;
        }

        $row = $this->db->table('cashout c')
            ->select([
                'c.*',
                'COALESCE(c.id_proyek, cl_p.id_proyek) AS resolved_id_proyek',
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
            ->join('kavling k_p', 'k_p.id_kavling = c.id_kavling', 'left')
            ->join('jalan j_p', 'j_p.id_jalan = k_p.id_jalan', 'left')
            ->join('cluster cl_p', 'cl_p.id_cluster = j_p.id_cluster', 'left')
            ->join('proyek p', 'p.id_proyek = COALESCE(c.id_proyek, cl_p.id_proyek)', 'left', false)
            ->join('list_cashout lc', 'lc.id = c.id_item_cashout', 'left')
            ->join('coa coa', 'coa.id = c.id_coa', 'left')
            ->join('coa ck', 'ck.id = c.id_coa_kas', 'left')
            ->join('users u', 'u.id = c.add_by', 'left')
            ->join('users e', 'e.id = c.edit_by', 'left')
            ->join('users uv', 'uv.id = c.void_by', 'left')
            ->where('c.id', $id)
            ->get()
            ->getRow();

        if (! $row) {
            return null;
        }

        if (empty($row->id_proyek)) {
            if (! empty($row->resolved_id_proyek)) {
                $row->id_proyek = (int) $row->resolved_id_proyek;
            } else {
                $allocProyekMap = $this->resolveProjectMetaFromAllocations([$id]);
                if (isset($allocProyekMap[$id])) {
                    $row->id_proyek     = $allocProyekMap[$id]['id_proyek'];
                    $row->nama_proyek   = $row->nama_proyek ?? $allocProyekMap[$id]['nama_proyek'];
                    $row->kode_keuangan = $row->kode_keuangan ?? $allocProyekMap[$id]['kode_keuangan'];
                }
            }
        }
        unset($row->resolved_id_proyek);

        return $row;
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

    public function resolveProjectIdForCashout(int $idCashout): ?int
    {
        if ($idCashout <= 0) {
            return null;
        }

        $row = $this->db->table('cashout c')
            ->select('COALESCE(c.id_proyek, cl.id_proyek) AS id_proyek', false)
            ->join('kavling k', 'k.id_kavling = c.id_kavling', 'left')
            ->join('jalan j', 'j.id_jalan = k.id_jalan', 'left')
            ->join('cluster cl', 'cl.id_cluster = j.id_cluster', 'left')
            ->where('c.id', $idCashout)
            ->get()
            ->getRow();

        if ($row && ! empty($row->id_proyek)) {
            return (int) $row->id_proyek;
        }

        $allocMap = $this->resolveProjectMetaFromAllocations([$idCashout]);

        return $allocMap[$idCashout]['id_proyek'] ?? null;
    }

    /**
     * @param int[] $idCashouts
     * @return array<int, array{id_proyek: int, nama_proyek: ?string, kode_keuangan: ?string}>
     */
    private function resolveProjectMetaFromAllocations(array $idCashouts): array
    {
        $ids = array_values(array_unique(array_filter(
            array_map('intval', $idCashouts),
            static fn (int $id): bool => $id > 0
        )));

        if ($ids === [] || ! $this->db->tableExists('cashout_alokasi')) {
            return [];
        }

        $rows = $this->db->table('cashout_alokasi ca')
            ->select('ca.id_cashout, cl.id_proyek, p.nama_proyek, p.kode_keuangan')
            ->join('kavling k', 'k.id_kavling = ca.id_kavling')
            ->join('jalan j', 'j.id_jalan = k.id_jalan')
            ->join('cluster cl', 'cl.id_cluster = j.id_cluster')
            ->join('proyek p', 'p.id_proyek = cl.id_proyek', 'left')
            ->whereIn('ca.id_cashout', $ids)
            ->orderBy('ca.id', 'ASC')
            ->get()
            ->getResultArray();

        $map = [];
        foreach ($rows as $row) {
            $cid = (int) ($row['id_cashout'] ?? 0);
            $pid = (int) ($row['id_proyek'] ?? 0);
            if ($cid > 0 && $pid > 0 && ! isset($map[$cid])) {
                $map[$cid] = [
                    'id_proyek'     => $pid,
                    'nama_proyek'   => isset($row['nama_proyek']) ? (string) $row['nama_proyek'] : null,
                    'kode_keuangan' => isset($row['kode_keuangan']) ? (string) $row['kode_keuangan'] : null,
                ];
            }
        }

        return $map;
    }
}
