<?php

namespace App\Repositories\Keuangan\Cashout;

use App\Models\CashoutSubkonDetailModel;
use App\Models\CashoutSubkonDetailAllocationModel;
use App\Models\CashoutSubkonKavlingModel;
use App\Models\CashoutSubkonModel;
use App\Models\SubkonModel;
use App\Models\CashoutSubkonHistoryModel;
use App\Repositories\AuditTrail\HistoryRepository;
use App\Repositories\Keuangan\CashoutSourceRepository;
use App\Services\AuditTrail\HistoryService;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Model;

class CashoutSubkonRepo extends Model
{
    protected $table = 'cashout_subkon';
    protected $primaryKey = 'id_cashout_subkon';
    protected $returnType = 'object';
    protected $useTimestamps = true;
    protected $useSoftDeletes = false;
    protected $allowedFields = [
        'id_subkon',
        'total_nominal',
        'nomor_surat',
        'file_surat',
        'tanggal_surat',
        'keterangan',
        'status',
        'closed_reason',
        'closed_at',
        'closed_by',
        'replaced_from_id',
        'keuangan_diperiksa_by',
        'keuangan_diperiksa_at',
        'add_by',
        'edit_by',
    ];
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';
    protected $cashoutSubkonKavlingModel;
    protected $cashoutSubkonModel;
    protected $subkonModel;
    protected $cashoutSubkonDetailModel;
    protected $cashoutSubkonDetailAllocationModel;
    protected $cashoutSubkonHistoryModel;
    protected HistoryService $historyService;
    protected CashoutSourceRepository $cashoutSourceRepo;

    public function __construct(
        ?BaseConnection $db = null,
        ?HistoryService $historyService = null,
        ?CashoutSourceRepository $cashoutSourceRepo = null
    ) {
        parent::__construct($db);
        $this->cashoutSubkonKavlingModel = new CashoutSubkonKavlingModel($this->db);
        $this->cashoutSubkonModel = new CashoutSubkonModel($this->db);
        $this->subkonModel = new SubkonModel($this->db);
        $this->cashoutSubkonDetailModel = new CashoutSubkonDetailModel($this->db);
        $this->cashoutSubkonDetailAllocationModel = new CashoutSubkonDetailAllocationModel($this->db);
        $this->cashoutSubkonHistoryModel = new CashoutSubkonHistoryModel($this->db);
        $this->historyService = $historyService ?? new HistoryService(new HistoryRepository($this->db));
        $this->cashoutSourceRepo = $cashoutSourceRepo ?? new CashoutSourceRepository($this->db);
    }

    public function getSubkonByID(int $id_subkon)
    {
        return $this->subkonModel->where('id', $id_subkon)->first();
    }

    public function getDataTables(array $var): array
    {
        $search = $var['search']['value'] ?? '';
        $idProyek = $var['id_proyek'] ?? null;
        $status = $var['status'] ?? null;
        $queueFilter = $var['queue_filter'] ?? ($var['termin_status'] ?? null);

        $recordsTotal = $this->countDataTables('', $idProyek, $status, $queueFilter);
        $recordsFiltered = $this->countDataTables($search, $idProyek, $status, $queueFilter);

        $builder = $this->dataTablesBaseQuery($search, $idProyek, $status, $queueFilter);
        $builder->orderBy('cs.created_at', 'DESC');

        if (isset($var['start'], $var['length']) && (int) $var['length'] > 0) {
            $builder->limit((int) $var['length'], (int) $var['start']);
        }

        $rows = $builder->get()->getResult();

        return [
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'rows' => $rows,
        ];
    }

    private function countDataTables(string $search = '', $idProyek = null, $status = null, $queueFilter = null): int
    {
        return count($this->dataTablesBaseQuery($search, $idProyek, $status, $queueFilter)->get()->getResult());
    }

    private function dataTablesBaseQuery(string $search = '', $idProyek = null, $status = null, $queueFilter = null)
    {
        $isSqlite = $this->isSqliteDriver();
        $today = date('Y-m-d');

        $namaProyekExpr = $isSqlite
            ? "GROUP_CONCAT(DISTINCT p.nama_proyek) AS nama_proyek"
            : "GROUP_CONCAT(DISTINCT p.nama_proyek ORDER BY p.nama_proyek SEPARATOR ', ') AS nama_proyek";
        $kavlingListExpr = $isSqlite
            ? "GROUP_CONCAT(DISTINCT (j.nama_jalan || ' No ' || k.no_kavling)) AS kavling_list"
            : "GROUP_CONCAT(DISTINCT CONCAT(j.nama_jalan, ' No ', k.no_kavling) ORDER BY j.nama_jalan, ABS(k.no_kavling), k.no_kavling SEPARATOR ', ') AS kavling_list";
        $idKavlingsExpr = $isSqlite
            ? "GROUP_CONCAT(DISTINCT k.id_kavling) AS id_kavlings"
            : "GROUP_CONCAT(DISTINCT k.id_kavling ORDER BY j.nama_jalan, ABS(k.no_kavling), k.no_kavling SEPARATOR ',') AS id_kavlings";
        $kavlingOptionsExpr = $isSqlite
            ? "GROUP_CONCAT(DISTINCT (k.id_kavling || '|' || j.nama_jalan || '|' || k.no_kavling)) AS kavling_options"
            : "GROUP_CONCAT(DISTINCT CONCAT(k.id_kavling, '|', j.nama_jalan, '|', k.no_kavling) ORDER BY j.nama_jalan, ABS(k.no_kavling), k.no_kavling SEPARATOR ',') AS kavling_options";

        $jatuhTempoListExpr = $isSqlite
            ? "GROUP_CONCAT(DISTINCT CASE WHEN status != 5 THEN tanggal_jatuh_tempo END) AS tanggal_jatuh_tempo_list"
            : "GROUP_CONCAT(DISTINCT CASE WHEN status != 5 THEN tanggal_jatuh_tempo END ORDER BY tanggal_jatuh_tempo SEPARATOR ',') AS tanggal_jatuh_tempo_list";
        $hutangListExpr = $isSqlite
            ? "GROUP_CONCAT(DISTINCT CASE WHEN status >= 2 AND status != 5 AND (is_paid IS NULL OR is_paid = 0) THEN tanggal_jatuh_tempo END) AS tanggal_hutang_list"
            : "GROUP_CONCAT(DISTINCT CASE WHEN status >= 2 AND status != 5 AND (is_paid IS NULL OR is_paid = 0) THEN tanggal_jatuh_tempo END ORDER BY tanggal_jatuh_tempo SEPARATOR ',') AS tanggal_hutang_list";

        $builder = $this->db->table('cashout_subkon cs')
            ->select("
                cs.id_cashout_subkon,
                cs.nomor_surat,
                cs.tanggal_surat,
                cs.total_nominal,
                cs.status,
                cs.created_at,
                s.nama_subkon,
                MIN(p.id_proyek) AS id_proyek,
                {$namaProyekExpr},
                {$kavlingListExpr},
                {$idKavlingsExpr},
                {$kavlingOptionsExpr},
                csds.tanggal_jatuh_tempo_list,
                csds.tanggal_hutang_list,
                COALESCE(csds.total_sudah_cair, 0) AS total_sudah_cair,
                COALESCE(csds.total_hutang, 0) AS total_hutang,
                csds.max_detail_status,
                COALESCE(csds.total_termin_aktif, 0) AS total_termin_aktif,
                COALESCE(csds.total_termin_lunas, 0) AS total_termin_lunas
            ", false)
            ->join('subkon s', 's.id = cs.id_subkon', 'left')
            ->join('cashout_subkon_kavling csk', 'csk.id_cashout_subkon = cs.id_cashout_subkon', 'left')
            ->join('kavling k', 'k.id_kavling = csk.id_kavling', 'left')
            ->join('jalan j', 'j.id_jalan = k.id_jalan', 'left')
            ->join('cluster cl', 'cl.id_cluster = j.id_cluster', 'left')
            ->join('proyek p', 'p.id_proyek = cl.id_proyek', 'left')
            ->join(
                "(
                    SELECT
                        id_cashout_subkon,
                        {$jatuhTempoListExpr},
                        {$hutangListExpr},
                        COALESCE(SUM(CASE WHEN status = 4 OR is_paid = 1 THEN nominal ELSE 0 END), 0) AS total_sudah_cair,
                        COALESCE(SUM(CASE WHEN status >= 2 AND status != 5 AND (is_paid IS NULL OR is_paid = 0) THEN nominal ELSE 0 END), 0) AS total_hutang,
                        MAX(CASE WHEN status != 5 THEN status ELSE NULL END) AS max_detail_status,
                        COUNT(CASE WHEN status != 5 THEN 1 END) AS total_termin_aktif,
                        COUNT(CASE WHEN status = 4 OR is_paid = 1 THEN 1 END) AS total_termin_lunas
                    FROM cashout_subkon_detail
                    GROUP BY id_cashout_subkon
                ) csds",
                'csds.id_cashout_subkon = cs.id_cashout_subkon',
                'left',
                false
            )
            ->groupBy('cs.id_cashout_subkon');

        if (!empty($idProyek)) {
            $builder->where('p.id_proyek', (int) $idProyek);
        }

        if ($status !== null && $status !== '' && strtolower((string) $status) !== 'all') {
            $builder->where('cs.status', (int) $status);
        }

        $queueKey = $queueFilter !== null ? strtolower(trim((string) $queueFilter)) : '';
        if ($queueKey !== '' && $queueKey !== 'all') {
            $builder->where('cs.status', CashoutSubkonModel::STATUS_BERJALAN);

            if (in_array($queueKey, ['0', '1', '2', '3'], true)) {
                $targetStatus = (int) $queueKey;
                $builder->where(
                    "EXISTS (SELECT 1 FROM cashout_subkon_detail csd_q WHERE csd_q.id_cashout_subkon = cs.id_cashout_subkon AND csd_q.status = {$targetStatus})",
                    null,
                    false
                );
            } elseif ($queueKey === 'overdue') {
                $escapedToday = $this->db->escape($today);
                $builder->where(
                    "EXISTS (
                        SELECT 1 FROM cashout_subkon_detail csd_q
                        WHERE csd_q.id_cashout_subkon = cs.id_cashout_subkon
                          AND csd_q.status IN (1, 2, 3)
                          AND (csd_q.is_paid IS NULL OR csd_q.is_paid = 0)
                          AND csd_q.tanggal_jatuh_tempo IS NOT NULL
                          AND csd_q.tanggal_jatuh_tempo != ''
                          AND csd_q.tanggal_jatuh_tempo != '0000-00-00'
                          AND csd_q.tanggal_jatuh_tempo < {$escapedToday}
                    )",
                    null,
                    false
                );
            }
        }

        if ($search !== '') {
            $builder->groupStart()
                ->like('cs.nomor_surat', $search)
                ->orLike('s.nama_subkon', $search)
                ->orLike('p.nama_proyek', $search)
                ->orLike('j.nama_jalan', $search)
                ->orLike('k.no_kavling', $search)
                ->groupEnd();
        }

        return $builder;
    }

    public function getQueueCounts(?int $idProyek = null): array
    {
        $today = $this->db->escape(date('Y-m-d'));

        $builder = $this->db->table('cashout_subkon_detail csd')
            ->select("
                COALESCE(SUM(CASE WHEN csd.status = 0 THEN 1 ELSE 0 END), 0) AS menunggu_kontrabon,
                COALESCE(SUM(CASE WHEN csd.status = 1 THEN 1 ELSE 0 END), 0) AS siap_ajukan_spp,
                COALESCE(SUM(CASE WHEN csd.status = 2 THEN 1 ELSE 0 END), 0) AS perlu_ajukan_direksi,
                COALESCE(SUM(CASE WHEN csd.status = 3 THEN 1 ELSE 0 END), 0) AS siap_cair,
                COALESCE(SUM(CASE
                    WHEN csd.status IN (1, 2, 3)
                     AND (csd.is_paid IS NULL OR csd.is_paid = 0)
                     AND csd.tanggal_jatuh_tempo IS NOT NULL
                     AND csd.tanggal_jatuh_tempo != ''
                     AND csd.tanggal_jatuh_tempo != '0000-00-00'
                     AND csd.tanggal_jatuh_tempo < {$today}
                    THEN 1 ELSE 0 END), 0) AS overdue_kontrabon
            ", false)
            ->join('cashout_subkon cs', 'cs.id_cashout_subkon = csd.id_cashout_subkon')
            ->where('cs.status', CashoutSubkonModel::STATUS_BERJALAN);

        if ($idProyek !== null && $idProyek > 0) {
            $proyekId = (int) $idProyek;
            $builder->where(
                "EXISTS (
                    SELECT 1
                    FROM cashout_subkon_kavling csk
                    JOIN kavling k ON k.id_kavling = csk.id_kavling
                    JOIN jalan j ON j.id_jalan = k.id_jalan
                    JOIN cluster cl ON cl.id_cluster = j.id_cluster
                    WHERE csk.id_cashout_subkon = cs.id_cashout_subkon
                      AND cl.id_proyek = {$proyekId}
                )",
                null,
                false
            );
        }

        $row = $builder->get()->getRowArray() ?? [];

        return [
            'menunggu_kontrabon'   => (int) ($row['menunggu_kontrabon'] ?? 0),
            'siap_ajukan_spp'      => (int) ($row['siap_ajukan_spp'] ?? 0),
            'perlu_ajukan_direksi' => (int) ($row['perlu_ajukan_direksi'] ?? 0),
            'siap_cair'            => (int) ($row['siap_cair'] ?? 0),
            'overdue_kontrabon'    => (int) ($row['overdue_kontrabon'] ?? 0),
        ];
    }

    public function getDetailsByCashoutSubkonIds(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if (empty($ids)) {
            return [];
        }

        $rows = $this->db->table('cashout_subkon_detail csd')
            ->select('
                csd.id_cashout_subkon,
                csd.id_cashout_subkon_detail,
                csd.berita_acara,
                csd.persentase,
                csd.nominal,
                csd.tanggal_jatuh_tempo,
                csd.status,
                csd.spp_no,
                csd.spp_tgl,
                csd.pengajuan_cair_tgl,
                csd.pengajuan_cari_tgl_rencana_cair,
                csd.cek_no,
                csd.cek_tgl,
                csd.is_paid,
                csd.paid_at,
                csd.keterangan,
                cs.status AS status_kontrak
            ')
            ->join('cashout_subkon cs', 'cs.id_cashout_subkon = csd.id_cashout_subkon', 'left')
            ->whereIn('csd.id_cashout_subkon', $ids)
            ->orderBy('csd.id_cashout_subkon', 'ASC')
            ->orderBy('csd.id_cashout_subkon_detail', 'ASC')
            ->get()
            ->getResultArray();

        $proyekBySubkon = $this->getProyekIdsByCashoutSubkonIds($ids);
        $detailIds = array_values(array_unique(array_filter(array_map(
            static fn (array $r): int => (int) ($r['id_cashout_subkon_detail'] ?? 0),
            $rows
        ))));

        $coverageMap = [];
        if ($detailIds !== [] && $this->db->tableExists('cashout_source') && $this->db->tableExists('cashout')) {
            $coverageMap = $this->cashoutSourceRepo->getCoveredSummaryBySources('cashout_subkon_detail', $detailIds);
        }

        $grouped = [];
        foreach ($rows as $row) {
            $subkonId = (int) $row['id_cashout_subkon'];
            $detailId = (int) $row['id_cashout_subkon_detail'];
            $nominal = round((float) ($row['nominal'] ?? 0), 2);
            $status = (int) ($row['status'] ?? 0);
            $isPaid = (int) ($row['is_paid'] ?? 0);

            $coverage = $coverageMap[$detailId] ?? null;
            $hasActiveLink = $coverage !== null && ((int) ($coverage['cashout_count'] ?? 0) > 0);
            $nominalCovered = round((float) ($coverage['total_covered'] ?? 0.0), 2);
            $linkedCashouts = $coverage['linked_cashouts'] ?? [];

            if ($status === CashoutSubkonDetailModel::STATUS_VOID) {
                $nominalSisa = 0.0;
            } elseif ($status === CashoutSubkonDetailModel::STATUS_DIBAYAR || $isPaid === 1) {
                $nominalSisa = $hasActiveLink
                    ? max(0.0, round($nominal - $nominalCovered, 2))
                    : 0.0;
            } else {
                $nominalSisa = max(0.0, round($nominal - $nominalCovered, 2));
            }

            $vouchers = [];
            foreach ($linkedCashouts as $linked) {
                $voucher = trim((string) ($linked['no_voucher'] ?? ''));
                if ($voucher !== '' && ! in_array($voucher, $vouchers, true)) {
                    $vouchers[] = $voucher;
                }
            }

            $row['id_proyek'] = $proyekBySubkon[$subkonId] ?? null;
            $row['status_kontrak'] = isset($row['status_kontrak']) ? (int) $row['status_kontrak'] : 0;
            $row['has_active_cashout_link'] = $hasActiveLink;
            $row['nominal_covered'] = $nominalCovered;
            $row['nominal_sisa'] = $nominalSisa;
            $row['cashout_vouchers'] = $vouchers;
            $row['linked_cashouts'] = $linkedCashouts;

            $grouped[$subkonId][] = $row;
        }

        return $grouped;
    }

    public function getDetailsByIds(array $detailIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $detailIds), static fn (int $id): bool => $id > 0)));
        if ($ids === []) {
            return [];
        }

        return $this->db->table('cashout_subkon_detail csd')
            ->select('csd.*, cs.status AS status_kontrak, cs.nomor_surat, cs.id_subkon')
            ->join('cashout_subkon cs', 'cs.id_cashout_subkon = csd.id_cashout_subkon', 'left')
            ->whereIn('csd.id_cashout_subkon_detail', $ids)
            ->orderBy('csd.id_cashout_subkon_detail', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function hasActiveCashoutLink(int $idDetail): bool
    {
        if ($idDetail <= 0 || ! $this->db->tableExists('cashout_source') || ! $this->db->tableExists('cashout')) {
            return false;
        }

        return $this->cashoutSourceRepo->hasActiveLinks('cashout_subkon_detail', $idDetail);
    }

    private function getProyekIdsByCashoutSubkonIds(array $ids): array
    {
        $rows = $this->db->table('cashout_subkon_kavling csk')
            ->select('csk.id_cashout_subkon, MIN(cl.id_proyek) AS id_proyek', false)
            ->join('kavling k', 'k.id_kavling = csk.id_kavling', 'left')
            ->join('jalan j', 'j.id_jalan = k.id_jalan', 'left')
            ->join('cluster cl', 'cl.id_cluster = j.id_cluster', 'left')
            ->whereIn('csk.id_cashout_subkon', $ids)
            ->groupBy('csk.id_cashout_subkon')
            ->get()
            ->getResultArray();

        $map = [];
        foreach ($rows as $row) {
            $map[(int) $row['id_cashout_subkon']] = isset($row['id_proyek']) && $row['id_proyek'] !== null
                ? (int) $row['id_proyek']
                : null;
        }

        return $map;
    }

    private function isSqliteDriver(): bool
    {
        return strtolower((string) ($this->db->DBDriver ?? '')) === 'sqlite3';
    }

    public  function getListCashoutKavling(array $id_kavlings)
    {
        return $this->db->table('cashout_subkon_kavling csk')
            ->select('distinct(id_cashout_subkon) as id_cashout_subkon')
            ->whereIn('csk.id_kavling', $id_kavlings)
            ->get()->getResult();
    }

    public function getCashoutSubkonByID(int $id_cashout_subkon)
    {
        return $this->cashoutSubkonModel->where('id_cashout_subkon', $id_cashout_subkon)->first();
    }

    function getKavlingSubkonByID(int $id_cashout_subkon)
    {
        $result = $this->cashoutSubkonKavlingModel->select('distinct(id_kavling) as id_kavling')->where('id_cashout_subkon', $id_cashout_subkon)->get()->getResultArray();
        return array_column($result, 'id_kavling');
    }
    public function getListItemDetailByIDCashoutsubkon(int $id_cashout_subkon)
    {
        return $this->db->table('cashout_subkon_detail csd')
            ->where('csd.id_cashout_subkon', $id_cashout_subkon)
            ->get()->getResult();
    }

    public function upsertSubkon($id_subkon, array $data)
    {
        if (empty($id_subkon)) {
            $data['created_at'] = date('Y-m-d H:i:s');
            $data['add_by'] = $this->currentUserId();
            $this->subkonModel->insert($data);
            return $this->subkonModel->getInsertID();
        } else {
            $data['updated_at'] = date('Y-m-d H:i:s');
            $data['edit_by'] = $this->currentUserId();
            $this->subkonModel->update($id_subkon, $data);
            return $id_subkon;
        }
    }

    public function saveCashoutSubkon(array $data)
    {
        if (empty($data['id_cashout_subkon'])) {
            unset($data['id_cashout_subkon']);
            $data['created_at'] = date('Y-m-d H:i:s');
            $data['add_by'] = $this->currentUserId();
            $this->cashoutSubkonModel->insert($data);
            $id_cashout_subkon = $this->cashoutSubkonModel->getInsertID();
            return $id_cashout_subkon;
        } else {
            $data['updated_at'] = date('Y-m-d H:i:s');
            $data['edit_by'] = $this->currentUserId();
            $this->cashoutSubkonModel->update($data['id_cashout_subkon'], $data);
            return $data['id_cashout_subkon'];
        }
    }

    public function saveCashoutSubkonDetail(array $data, ?int $syncContractId = null)
    {
        $inserts = [];
        $updates = [];
        $keepIds = [];

        foreach ($data as $val) {
            $detailId = $val['id_cashout_subkon_detail'] ?? '';
            if ($detailId === '' || $detailId === null) {
                unset($val['id_cashout_subkon_detail']);
                $inserts[] = $val;
            } else {
                $val['id_cashout_subkon_detail'] = (int) $detailId;
                $keepIds[] = (int) $detailId;
                $updates[] = $val;
            }
        }

        if ($syncContractId !== null && $syncContractId > 0) {
            $deleteBuilder = $this->cashoutSubkonDetailModel
                ->where('id_cashout_subkon', $syncContractId);
            if ($keepIds !== []) {
                $deleteBuilder->whereNotIn('id_cashout_subkon_detail', $keepIds);
            }
            $deleteBuilder->delete();
        }

        if (!empty($updates)) {
            $this->cashoutSubkonDetailModel->updateBatch($updates, 'id_cashout_subkon_detail');
        }

        if (!empty($inserts)) {
            $this->cashoutSubkonDetailModel->insertBatch($inserts);
        }

        return true;
    }

    /**
     * Ambil daftar id_kavling yang terkait dengan sebuah id_cashout_subkon
     */
    public function getKavlingBySubkonId(int $id_cashout_subkon): array
    {
        $result = $this->cashoutSubkonKavlingModel
            ->select('id_kavling')
            ->where('id_cashout_subkon', $id_cashout_subkon)
            ->get()->getResultArray();
        return array_column($result, 'id_kavling');
    }

    public function getDetailByID(int $id_detail): ?array
    {
        return $this->cashoutSubkonDetailModel->find($id_detail);
    }

    public function updateDetail(int $id_detail, array $data): bool
    {
        return (bool) $this->cashoutSubkonDetailModel->update($id_detail, $data);
    }

    public function saveHistory(
        int $id_cashout_subkon,
        string $keterangan,
        int $status,
        ?string $action = null,
        array $extraMetadata = []
    ): bool {
        return $this->historyService->log('cashout_subkon', [
            'reference_type' => 'cashout_subkon',
            'reference_id' => $id_cashout_subkon,
            'action' => $action ?? $this->cashoutActionFromStatus($status),
            'summary' => $keterangan,
            'metadata' => array_merge([
                'status' => $status,
            ], $extraMetadata),
            'add_by' => $this->currentUserId(),
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    public function getDetailByCashoutSubkonID(int $id_cashout_subkon): array
    {
        return $this->cashoutSubkonDetailModel
            ->where('id_cashout_subkon', $id_cashout_subkon)
            ->findAll();
    }

    public function syncAutomaticDetailAllocations(int $id_cashout_subkon, array $id_kavlings): bool
    {
        if (!$this->db->tableExists('cashout_subkon_detail_allocation')) {
            return true;
        }

        $id_kavlings = array_values(array_unique(array_map('intval', array_filter($id_kavlings))));
        sort($id_kavlings, SORT_NUMERIC);
        if (empty($id_kavlings)) {
            return false;
        }

        $details = $this->getDetailByCashoutSubkonID($id_cashout_subkon);
        if (empty($details)) {
            return true;
        }

        $this->cashoutSubkonDetailAllocationModel
            ->where('id_cashout_subkon', $id_cashout_subkon)
            ->delete();

        $now = date('Y-m-d H:i:s');
        $rows = [];
        foreach ($details as $detail) {
            $rows = array_merge($rows, $this->buildEqualAllocationRows($detail, $id_kavlings, $now));
        }

        if (empty($rows)) {
            return true;
        }

        return (bool) $this->cashoutSubkonDetailAllocationModel->insertBatch($rows);
    }

    public function getAllocationsByDetailID(int $id_cashout_subkon_detail): array
    {
        if (!$this->db->tableExists('cashout_subkon_detail_allocation')) {
            return [];
        }

        return $this->cashoutSubkonDetailAllocationModel
            ->where('id_cashout_subkon_detail', $id_cashout_subkon_detail)
            ->orderBy('id_kavling', 'ASC')
            ->findAll();
    }

    public function updateCashoutSubkonStatus(int $id_cashout_subkon, int $status): bool
    {
        return (bool) $this->cashoutSubkonModel->update($id_cashout_subkon, ['status' => $status]);
    }

    public function saveCashoutSubkonKavling(array $data)
    {
        if (empty($data)) {
            return false;
        }
        $id_cashout_subkon = $data[0]['id_cashout_subkon'];
        $this->cashoutSubkonKavlingModel->where('id_cashout_subkon', $id_cashout_subkon)->delete();
        return $this->cashoutSubkonKavlingModel->insertBatch($data);
    }

    public function getHistoryByIDCashoutSubkon($id_cashout_subkon)
    {
        $result = $this->historyService->getList([
            'module' => 'cashout_subkon',
            'reference_type' => 'cashout_subkon',
            'reference_id' => $id_cashout_subkon,
        ], 1000, 0);

        $rows = [];
        foreach ($result['data'] as $row) {
            $metadata = $row['metadata'] ?? [];
            $rows[] = (object) [
                'id_cashout_subkon_history' => $row['id'],
                'id_cashout_subkon' => $row['reference_id'],
                'status' => (int) ($metadata['status'] ?? 0),
                'keterangan' => $row['summary'],
                'created_at' => $row['created_at'],
                'add_by' => $row['add_by'],
                'updated_at' => null,
                'edit_by' => null,
                'deleted_at' => null,
                'deleted_by' => null,
                'username' => $row['username'] ?? null,
            ];
        }

        return $rows;
    }

    private function cashoutActionFromStatus(int $status): string
    {
        return match ($status) {
            0 => 'update_spk',
            1 => 'turun_jatuh_tempo',
            2 => 'pengajuan_spp',
            3 => 'pengajuan_pencairan',
            4 => 'pembayaran',
            default => 'status_update',
        };
    }

    private function buildEqualAllocationRows(array $detail, array $id_kavlings, string $now): array
    {
        $rows = [];
        $count = count($id_kavlings);
        $total = round((float) ($detail['nominal'] ?? 0), 2);
        $allocated = 0.0;
        $lastIndex = $count - 1;

        foreach ($id_kavlings as $index => $id_kavling) {
            $nominal = round($total / $count, 2);
            if ($index === $lastIndex) {
                $nominal = round($total - $allocated, 2);
            }
            $allocated = round($allocated + $nominal, 2);

            $rows[] = [
                'id_cashout_subkon_detail' => (int) $detail['id_cashout_subkon_detail'],
                'id_cashout_subkon' => (int) $detail['id_cashout_subkon'],
                'id_kavling' => (int) $id_kavling,
                'nominal' => $nominal,
                'allocation_type' => 'auto_equal',
                'created_at' => $now,
                'add_by' => $this->currentUserId(),
                'updated_at' => $now,
                'edit_by' => $this->currentUserId(),
            ];
        }

        return $rows;
    }

    private function currentUserId(): ?int
    {
        if (function_exists('user_id')) {
            $id = user_id();
            if ($id !== null && (int) $id > 0) {
                return (int) $id;
            }
        }

        return null;
    }
}
