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
        $search = trim((string) ($var['search']['value'] ?? ''));
        $idProyek = $var['id_proyek'] ?? null;
        $status = $var['status'] ?? null;
        $queueFilter = $var['queue_filter'] ?? ($var['queue'] ?? ($var['termin_status'] ?? null));
        $idCluster = ! empty($var['id_cluster']) ? (int) $var['id_cluster'] : null;
        $idJalan = ! empty($var['id_jalan']) ? (int) $var['id_jalan'] : null;
        $idSubkon = ! empty($var['id_subkon']) ? (int) $var['id_subkon'] : null;
        $openKavling = ! empty($var['open_kavling'])
            ? (int) $var['open_kavling']
            : (! empty($var['id_kavling']) ? (int) $var['id_kavling'] : null);

        $recordsTotal = $this->countDataTables('', $idProyek, $status, $queueFilter);
        $recordsFiltered = $this->countDataTables($search, $idProyek, $status, $queueFilter, $idCluster, $idJalan, $idSubkon, $openKavling);

        $builder = $this->dataTablesBaseQuery($search, $idProyek, $status, $queueFilter, $idCluster, $idJalan, $idSubkon, $openKavling);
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

    private function countDataTables(
        string $search = '',
        $idProyek = null,
        $status = null,
        $queueFilter = null,
        ?int $idCluster = null,
        ?int $idJalan = null,
        ?int $idSubkon = null,
        ?int $openKavling = null
    ): int {
        return count($this->dataTablesBaseQuery($search, $idProyek, $status, $queueFilter, $idCluster, $idJalan, $idSubkon, $openKavling)->get()->getResult());
    }

    private function dataTablesBaseQuery(
        string $search = '',
        $idProyek = null,
        $status = null,
        $queueFilter = null,
        ?int $idCluster = null,
        ?int $idJalan = null,
        ?int $idSubkon = null,
        ?int $openKavling = null
    ) {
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

        $hasCashoutSource = $this->db->tableExists('cashout_source') && $this->db->tableExists('cashout');

        $jatuhTempoListExpr = $isSqlite
            ? "GROUP_CONCAT(DISTINCT CASE WHEN csd.status != 5 THEN csd.tanggal_jatuh_tempo END) AS tanggal_jatuh_tempo_list"
            : "GROUP_CONCAT(DISTINCT CASE WHEN csd.status != 5 THEN csd.tanggal_jatuh_tempo END ORDER BY csd.tanggal_jatuh_tempo SEPARATOR ',') AS tanggal_jatuh_tempo_list";

        if ($hasCashoutSource) {
            $hutangListExpr = $isSqlite
                ? "GROUP_CONCAT(DISTINCT CASE WHEN csd.status >= 2 AND csd.status != 5 AND COALESCE(csd.is_paid, 0) = 0 AND (COALESCE(csd.nominal, 0) - COALESCE(cov.total_covered, 0)) > 0 THEN csd.tanggal_jatuh_tempo END) AS tanggal_hutang_list"
                : "GROUP_CONCAT(DISTINCT CASE WHEN csd.status >= 2 AND csd.status != 5 AND COALESCE(csd.is_paid, 0) = 0 AND (COALESCE(csd.nominal, 0) - COALESCE(cov.total_covered, 0)) > 0 THEN csd.tanggal_jatuh_tempo END ORDER BY csd.tanggal_jatuh_tempo SEPARATOR ',') AS tanggal_hutang_list";
            $totalSudahCairExpr = "COALESCE(SUM(
                            CASE
                                WHEN csd.status = 5 THEN 0
                                WHEN csd.status = 4 OR COALESCE(csd.is_paid, 0) = 1 THEN COALESCE(csd.nominal, 0)
                                WHEN COALESCE(cov.total_covered, 0) > COALESCE(csd.nominal, 0) THEN COALESCE(csd.nominal, 0)
                                ELSE COALESCE(cov.total_covered, 0)
                            END
                        ), 0) AS total_sudah_cair";
            $totalHutangExpr = "COALESCE(SUM(
                            CASE
                                WHEN csd.status >= 2 AND csd.status != 5 AND COALESCE(csd.is_paid, 0) = 0 THEN
                                    CASE
                                        WHEN (COALESCE(csd.nominal, 0) - COALESCE(cov.total_covered, 0)) > 0
                                            THEN (COALESCE(csd.nominal, 0) - COALESCE(cov.total_covered, 0))
                                        ELSE 0
                                    END
                                ELSE 0
                            END
                        ), 0) AS total_hutang";
            $covJoinSql = "
                        LEFT JOIN (
                            SELECT
                                src.source_id,
                                SUM(COALESCE(src.nominal_covered, 0)) AS total_covered
                            FROM cashout_source src
                            INNER JOIN cashout co ON co.id = src.id_cashout
                            WHERE src.source_type = 'cashout_subkon_detail'
                              AND COALESCE(co.is_deleted, 0) = 0
                              AND (co.status IS NULL OR co.status != 'void')
                            GROUP BY src.source_id
                        ) cov ON cov.source_id = csd.id_cashout_subkon_detail";
        } else {
            $hutangListExpr = $isSqlite
                ? "GROUP_CONCAT(DISTINCT CASE WHEN csd.status >= 2 AND csd.status != 5 AND COALESCE(csd.is_paid, 0) = 0 THEN csd.tanggal_jatuh_tempo END) AS tanggal_hutang_list"
                : "GROUP_CONCAT(DISTINCT CASE WHEN csd.status >= 2 AND csd.status != 5 AND COALESCE(csd.is_paid, 0) = 0 THEN csd.tanggal_jatuh_tempo END ORDER BY csd.tanggal_jatuh_tempo SEPARATOR ',') AS tanggal_hutang_list";
            $totalSudahCairExpr = "COALESCE(SUM(CASE WHEN csd.status = 5 THEN 0 WHEN csd.status = 4 OR COALESCE(csd.is_paid, 0) = 1 THEN COALESCE(csd.nominal, 0) ELSE 0 END), 0) AS total_sudah_cair";
            $totalHutangExpr = "COALESCE(SUM(CASE WHEN csd.status >= 2 AND csd.status != 5 AND COALESCE(csd.is_paid, 0) = 0 THEN COALESCE(csd.nominal, 0) ELSE 0 END), 0) AS total_hutang";
            $covJoinSql = '';
        }

        $builder = $this->db->table('cashout_subkon cs')
            ->select("
                cs.id_cashout_subkon,
                cs.id_subkon,
                cs.nomor_surat,
                cs.tanggal_surat,
                cs.file_surat,
                cs.total_nominal,
                cs.status,
                cs.closed_reason,
                cs.closed_at,
                cs.closed_by,
                cs.replaced_from_id,
                cs.created_at,
                MAX(s.nama_subkon) AS nama_subkon,
                MAX(cs_prev.nomor_surat) AS replaced_from_nomor_surat,
                MAX(s_prev.nama_subkon) AS replaced_from_nama_subkon,
                MAX(cs_next.id_cashout_subkon) AS replaced_by_id,
                MAX(cs_next.nomor_surat) AS replaced_by_nomor_surat,
                MAX(s_next.nama_subkon) AS replaced_by_nama_subkon,
                MIN(p.id_proyek) AS id_proyek,
                {$namaProyekExpr},
                {$kavlingListExpr},
                {$idKavlingsExpr},
                {$kavlingOptionsExpr},
                MAX(csds.tanggal_jatuh_tempo_list) AS tanggal_jatuh_tempo_list,
                MAX(csds.tanggal_hutang_list) AS tanggal_hutang_list,
                COALESCE(MAX(csds.total_sudah_cair), 0) AS total_sudah_cair,
                CASE WHEN cs.status = 0 THEN COALESCE(MAX(csds.total_hutang), 0) ELSE 0 END AS total_hutang,
                MAX(csds.max_detail_status) AS max_detail_status,
                COALESCE(MAX(csds.total_termin_aktif), 0) AS total_termin_aktif,
                COALESCE(MAX(csds.total_termin_lunas), 0) AS total_termin_lunas
            ", false)
            ->join('subkon s', 's.id = cs.id_subkon', 'left')
            ->join('cashout_subkon cs_prev', 'cs_prev.id_cashout_subkon = cs.replaced_from_id', 'left')
            ->join('subkon s_prev', 's_prev.id = cs_prev.id_subkon', 'left')
            ->join(
                '(SELECT replaced_from_id, MAX(id_cashout_subkon) AS id_cashout_subkon FROM cashout_subkon WHERE replaced_from_id IS NOT NULL GROUP BY replaced_from_id) cs_next_map',
                'cs_next_map.replaced_from_id = cs.id_cashout_subkon',
                'left',
                false
            )
            ->join('cashout_subkon cs_next', 'cs_next.id_cashout_subkon = cs_next_map.id_cashout_subkon', 'left')
            ->join('subkon s_next', 's_next.id = cs_next.id_subkon', 'left')
            ->join('cashout_subkon_kavling csk', 'csk.id_cashout_subkon = cs.id_cashout_subkon', 'left')
            ->join('kavling k', 'k.id_kavling = csk.id_kavling', 'left')
            ->join('jalan j', 'j.id_jalan = k.id_jalan', 'left')
            ->join('cluster cl', 'cl.id_cluster = j.id_cluster', 'left')
            ->join('proyek p', 'p.id_proyek = cl.id_proyek', 'left')
            ->join(
                "(
                    SELECT
                        csd.id_cashout_subkon,
                        {$jatuhTempoListExpr},
                        {$hutangListExpr},
                        {$totalSudahCairExpr},
                        {$totalHutangExpr},
                        MAX(CASE WHEN csd.status != 5 THEN csd.status ELSE NULL END) AS max_detail_status,
                        COUNT(CASE WHEN csd.status != 5 THEN 1 END) AS total_termin_aktif,
                        COUNT(CASE WHEN csd.status = 4 OR COALESCE(csd.is_paid, 0) = 1 THEN 1 END) AS total_termin_lunas
                    FROM cashout_subkon_detail csd
                    {$covJoinSql}
                    GROUP BY csd.id_cashout_subkon
                ) csds",
                'csds.id_cashout_subkon = cs.id_cashout_subkon',
                'left',
                false
            )
            ->groupBy([
                'cs.id_cashout_subkon',
                'cs.id_subkon',
                'cs.nomor_surat',
                'cs.tanggal_surat',
                'cs.file_surat',
                'cs.total_nominal',
                'cs.status',
                'cs.closed_reason',
                'cs.closed_at',
                'cs.closed_by',
                'cs.replaced_from_id',
                'cs.created_at',
            ]);

        if (!empty($idProyek)) {
            $builder->where('p.id_proyek', (int) $idProyek);
        }

        if ($status !== null && $status !== '' && strtolower((string) $status) !== 'all') {
            $builder->where('cs.status', (int) $status);
        }

        if ($idSubkon !== null && $idSubkon > 0) {
            $builder->where('cs.id_subkon', $idSubkon);
        }

        if ($idCluster !== null && $idCluster > 0) {
            $builder->where(
                "EXISTS (
                    SELECT 1
                    FROM cashout_subkon_kavling csk_f
                    JOIN kavling k_f ON k_f.id_kavling = csk_f.id_kavling
                    JOIN jalan j_f ON j_f.id_jalan = k_f.id_jalan
                    WHERE csk_f.id_cashout_subkon = cs.id_cashout_subkon
                      AND j_f.id_cluster = {$idCluster}
                )",
                null,
                false
            );
        }

        if ($idJalan !== null && $idJalan > 0) {
            $builder->where(
                "EXISTS (
                    SELECT 1
                    FROM cashout_subkon_kavling csk_f
                    JOIN kavling k_f ON k_f.id_kavling = csk_f.id_kavling
                    WHERE csk_f.id_cashout_subkon = cs.id_cashout_subkon
                      AND k_f.id_jalan = {$idJalan}
                )",
                null,
                false
            );
        }

        if ($openKavling !== null && $openKavling > 0) {
            $builder->where(
                "EXISTS (
                    SELECT 1
                    FROM cashout_subkon_kavling csk_f
                    WHERE csk_f.id_cashout_subkon = cs.id_cashout_subkon
                      AND csk_f.id_kavling = {$openKavling}
                )",
                null,
                false
            );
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
                          AND csd_q.tanggal_jatuh_tempo > '1000-01-01'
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
                     AND csd.tanggal_jatuh_tempo > '1000-01-01'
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

    /**
     * @return array{clusters: array<int, array<string, mixed>>, jalan: array<int, array<string, mixed>>}
     */
    public function getClusterJalanOptions(?int $idProyek): array
    {
        if ($idProyek === null || $idProyek <= 0 || ! $this->db->tableExists('cluster') || ! $this->db->tableExists('jalan')) {
            return [
                'clusters' => [],
                'jalan'    => [],
            ];
        }

        $hasNamaCluster = $this->db->fieldExists('nama_cluster', 'cluster');
        $clusterSelect = $hasNamaCluster ? 'id_cluster, nama_cluster, id_proyek' : 'id_cluster, id_proyek';

        $clusterBuilder = $this->db->table('cluster')
            ->select($clusterSelect)
            ->where('id_proyek', $idProyek);
        if ($this->db->fieldExists('deleted_at', 'cluster')) {
            $clusterBuilder->where('deleted_at', null);
        }
        $clusterBuilder->orderBy($hasNamaCluster ? 'nama_cluster' : 'id_cluster', 'ASC');
        $clusters = $clusterBuilder->get()->getResultArray();

        $jalanBuilder = $this->db->table('jalan j')
            ->select('j.id_jalan, j.id_cluster, j.nama_jalan')
            ->join('cluster cl', 'cl.id_cluster = j.id_cluster')
            ->where('cl.id_proyek', $idProyek);
        if ($this->db->fieldExists('deleted_at', 'cluster')) {
            $jalanBuilder->where('cl.deleted_at', null);
        }
        if ($this->db->fieldExists('deleted_at', 'jalan')) {
            $jalanBuilder->where('j.deleted_at', null);
        }
        $jalan = $jalanBuilder->orderBy('j.nama_jalan', 'ASC')->get()->getResultArray();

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

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getSubkonOptions(): array
    {
        if (! $this->db->tableExists('subkon')) {
            return [];
        }

        $builder = $this->db->table('subkon')
            ->select('id, nama_subkon, hp1_subkon, alamat_subkon');

        if ($this->db->fieldExists('deleted_at', 'subkon')) {
            $builder->where('deleted_at', null);
        }
        if ($this->db->fieldExists('is_deleted', 'subkon')) {
            $builder->groupStart()
                ->where('is_deleted', 0)
                ->orWhere('is_deleted', null)
                ->groupEnd();
        }

        $rows = $builder->orderBy('nama_subkon', 'ASC')->get()->getResultArray();

        return array_map(static fn (array $r): array => [
            'id'            => (int) $r['id'],
            'nama_subkon'   => (string) ($r['nama_subkon'] ?? ''),
            'hp1_subkon'    => (string) ($r['hp1_subkon'] ?? ''),
            'alamat_subkon' => (string) ($r['alamat_subkon'] ?? ''),
        ], $rows);
    }

    /**
     * Resolusi metadata kavling & tipe dengan prioritas hargajual.id_tipe -> kavling.id_tipe -> kavling.tipe_manual.
     *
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

        $hasNamaCluster = $this->db->fieldExists('nama_cluster', 'cluster');
        $hasTipeManual  = $this->db->fieldExists('tipe_manual', 'kavling');
        $hasNoTipeRumah = $this->db->fieldExists('no_tipe_rumah', 'tipe');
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

        $namaClusterSelect = $hasNamaCluster ? 'cl.nama_cluster' : "'' AS nama_cluster";

        $tipeParts = [];
        if ($hjJoinExpr !== null && $hasHjIdTipe) {
            $tipeParts[] = "NULLIF(TRIM(t_hj.tipe_rumah), '')";
            $tipeParts[] = "NULLIF(TRIM(hj.id_tipe), '')";
        }
        $tipeParts[] = "NULLIF(TRIM(t.tipe_rumah), '')";
        if ($hasTipeManual) {
            $tipeParts[] = "NULLIF(TRIM(k.tipe_manual), '')";
        }
        $tipeExpr = 'COALESCE(' . implode(', ', $tipeParts) . ", '')";

        if ($hasNoTipeRumah) {
            $noTipeExpr = ($hjJoinExpr !== null && $hasHjIdTipe)
                ? "COALESCE(NULLIF(TRIM(t_hj.no_tipe_rumah), ''), NULLIF(TRIM(t.no_tipe_rumah), ''), '')"
                : "COALESCE(NULLIF(TRIM(t.no_tipe_rumah), ''), '')";
        } else {
            $noTipeExpr = "''";
        }

        $builder = $this->db->table('kavling k')
            ->select("
                k.id_kavling,
                j.id_jalan,
                j.nama_jalan,
                k.no_kavling,
                cl.id_cluster,
                {$namaClusterSelect},
                {$tipeExpr} AS nama_tipe,
                {$noTipeExpr} AS no_tipe_rumah
            ", false)
            ->join('jalan j', 'j.id_jalan = k.id_jalan')
            ->join('cluster cl', 'cl.id_cluster = j.id_cluster')
            ->join('tipe t', 't.id_tipe = k.id_tipe', 'left');

        if ($hasMkdt) {
            $builder->join('mkdt m', 'm.id_mkdt = k.id_mkdt', 'left');
        }

        if ($hjJoinExpr !== null) {
            $builder->join('hargajual hj', $hjJoinExpr, 'left', false);
            if ($hasHjIdTipe) {
                $charType = $this->isSqliteDriver() ? 'TEXT' : 'CHAR';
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
                'no_tipe_rumah' => (string) ($row['no_tipe_rumah'] ?? ''),
            ];
        }

        return $map;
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

        foreach ($grouped as $subkonId => $subkonRows) {
            $grouped[$subkonId] = $this->sortDetailsByTermin($subkonRows);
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

    public function getListCashoutKavling(array $id_kavlings, ?int $statusFilter = null): array
    {
        $kavlingIds = array_values(array_unique(array_filter(
            array_map('intval', $id_kavlings),
            static fn (int $id): bool => $id > 0
        )));
        if ($kavlingIds === []) {
            return [];
        }

        $builder = $this->db->table('cashout_subkon_kavling csk')
            ->select('csk.id_cashout_subkon AS id_cashout_subkon, cs.status AS status', false)
            ->join('cashout_subkon cs', 'cs.id_cashout_subkon = csk.id_cashout_subkon')
            ->whereIn('csk.id_kavling', $kavlingIds);

        if ($statusFilter !== null) {
            $builder->where('cs.status', $statusFilter);
        }

        return $builder
            ->groupBy(['csk.id_cashout_subkon', 'cs.status'])
            ->orderBy('csk.id_cashout_subkon', 'DESC')
            ->get()
            ->getResult();
    }

    public function findActiveContractConflictsByKavlings(array $idKavlings, ?int $excludeContractId = null): array
    {
        $kavlingIds = array_values(array_unique(array_filter(
            array_map('intval', $idKavlings),
            static fn (int $id): bool => $id > 0
        )));
        if ($kavlingIds === []) {
            return [];
        }

        $builder = $this->db->table('cashout_subkon_kavling csk')
            ->select('
                csk.id_kavling,
                cs.id_cashout_subkon,
                cs.nomor_surat,
                cs.status,
                k.no_kavling,
                j.nama_jalan
            ')
            ->join('cashout_subkon cs', 'cs.id_cashout_subkon = csk.id_cashout_subkon')
            ->join('kavling k', 'k.id_kavling = csk.id_kavling', 'left')
            ->join('jalan j', 'j.id_jalan = k.id_jalan', 'left')
            ->whereIn('csk.id_kavling', $kavlingIds)
            ->where('cs.status', CashoutSubkonModel::STATUS_BERJALAN);

        if ($excludeContractId !== null && $excludeContractId > 0) {
            $builder->where('cs.id_cashout_subkon !=', $excludeContractId);
        }

        return $builder
            ->orderBy('csk.id_kavling', 'ASC')
            ->orderBy('cs.id_cashout_subkon', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function getRelatedContractsByKavlings(array $idKavlings): array
    {
        $kavlingIds = array_values(array_unique(array_filter(
            array_map('intval', $idKavlings),
            static fn (int $id): bool => $id > 0
        )));
        if ($kavlingIds === []) {
            return [];
        }

        return $this->db->table('cashout_subkon cs')
            ->select('
                cs.id_cashout_subkon,
                cs.nomor_surat,
                cs.tanggal_surat,
                cs.total_nominal,
                cs.status,
                cs.replaced_from_id,
                cs.closed_reason,
                cs.closed_at,
                cs.created_at,
                s.nama_subkon
            ')
            ->join('cashout_subkon_kavling csk', 'csk.id_cashout_subkon = cs.id_cashout_subkon')
            ->join('subkon s', 's.id = cs.id_subkon', 'left')
            ->whereIn('csk.id_kavling', $kavlingIds)
            ->groupBy([
                'cs.id_cashout_subkon',
                'cs.nomor_surat',
                'cs.tanggal_surat',
                'cs.total_nominal',
                'cs.status',
                'cs.replaced_from_id',
                'cs.closed_reason',
                'cs.closed_at',
                'cs.created_at',
                's.nama_subkon',
            ])
            ->orderBy('CASE WHEN cs.status = 0 THEN 0 ELSE 1 END', 'ASC', false)
            ->orderBy('cs.id_cashout_subkon', 'DESC')
            ->get()
            ->getResultArray();
    }

    public function getContractChainInfo(int $idCashoutSubkon, ?int $replacedFromId = null): array
    {
        $replacedFrom = null;
        if ($replacedFromId !== null && $replacedFromId > 0) {
            $row = $this->db->table('cashout_subkon cs')
                ->select('cs.id_cashout_subkon, cs.nomor_surat, cs.status, cs.total_nominal, cs.closed_at, cs.created_at, s.nama_subkon')
                ->join('subkon s', 's.id = cs.id_subkon', 'left')
                ->where('cs.id_cashout_subkon', $replacedFromId)
                ->get()
                ->getRowArray();

            if ($row) {
                $replacedFrom = $row;
            }
        }

        $replacedBy = null;
        if ($idCashoutSubkon > 0) {
            $row = $this->db->table('cashout_subkon cs')
                ->select('cs.id_cashout_subkon, cs.nomor_surat, cs.status, cs.total_nominal, cs.closed_at, cs.created_at, s.nama_subkon')
                ->join('subkon s', 's.id = cs.id_subkon', 'left')
                ->where('cs.replaced_from_id', $idCashoutSubkon)
                ->orderBy('cs.id_cashout_subkon', 'DESC')
                ->limit(1)
                ->get()
                ->getRowArray();

            if ($row) {
                $replacedBy = $row;
            }
        }

        return [
            'replaced_from' => $replacedFrom,
            'replaced_by' => $replacedBy,
        ];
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
        $rows = $this->db->table('cashout_subkon_detail csd')
            ->where('csd.id_cashout_subkon', $id_cashout_subkon)
            ->orderBy('csd.id_cashout_subkon_detail', 'ASC')
            ->get()
            ->getResult();

        return $this->sortDetailsByTermin($rows);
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
            $data['created_at'] = $data['created_at'] ?? date('Y-m-d H:i:s');
            $data['add_by'] = $data['add_by'] ?? $this->currentUserId();
            $this->cashoutSubkonModel->insert($data);
            $id_cashout_subkon = $this->cashoutSubkonModel->getInsertID();
            return $id_cashout_subkon;
        } else {
            $data['updated_at'] = $data['updated_at'] ?? date('Y-m-d H:i:s');
            $data['edit_by'] = $data['edit_by'] ?? $this->currentUserId();
            $this->cashoutSubkonModel->update($data['id_cashout_subkon'], $data);
            return $data['id_cashout_subkon'];
        }
    }

    public function updateContract(int $id_cashout_subkon, array $data): bool
    {
        if ($id_cashout_subkon <= 0 || $data === []) {
            return false;
        }

        return (bool) $this->cashoutSubkonModel->update($id_cashout_subkon, $data);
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
        array $extraMetadata = [],
        ?int $actorId = null
    ): bool {
        return $this->historyService->log('cashout_subkon', [
            'reference_type' => 'cashout_subkon',
            'reference_id' => $id_cashout_subkon,
            'action' => $action ?? $this->cashoutActionFromStatus($status),
            'summary' => $keterangan,
            'metadata' => array_merge([
                'status' => $status,
            ], $extraMetadata),
            'add_by' => $actorId ?? $this->currentUserId(),
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    public function getDetailByCashoutSubkonID(int $id_cashout_subkon): array
    {
        $rows = $this->cashoutSubkonDetailModel
            ->where('id_cashout_subkon', $id_cashout_subkon)
            ->orderBy('id_cashout_subkon_detail', 'ASC')
            ->findAll();

        return $this->sortDetailsByTermin($rows);
    }

    /**
     * Urutkan baris termin secara deterministik per nomor termin natural
     * (Termin 1, Termin 2, ..., Termin 10) lalu fallback id_cashout_subkon_detail ASC.
     */
    public function sortDetailsByTermin(array $rows): array
    {
        if (count($rows) <= 1) {
            return array_values($rows);
        }

        $extractKey = static function ($row): array {
            $beritaAcara = is_array($row)
                ? (string) ($row['berita_acara'] ?? '')
                : (string) ($row->berita_acara ?? '');
            $detailId = is_array($row)
                ? (int) ($row['id_cashout_subkon_detail'] ?? 0)
                : (int) ($row->id_cashout_subkon_detail ?? 0);

            if (preg_match('/\btermin\s*(\d+)/i', $beritaAcara, $m) === 1) {
                return [0, (int) $m[1], $detailId];
            }

            return [1, PHP_INT_MAX, $detailId];
        };

        usort($rows, static function ($a, $b) use ($extractKey): int {
            [$aHas, $aNum, $aId] = $extractKey($a);
            [$bHas, $bNum, $bId] = $extractKey($b);

            return [$aHas, $aNum, $aId] <=> [$bHas, $bNum, $bId];
        });

        return array_values($rows);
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

        $allDetailIds = array_values(array_unique(array_filter(array_map(
            static fn (array $d): int => (int) ($d['id_cashout_subkon_detail'] ?? 0),
            $details
        ))));

        $coverageMap = [];
        if ($allDetailIds !== [] && $this->db->tableExists('cashout_source') && $this->db->tableExists('cashout')) {
            $coverageMap = $this->cashoutSourceRepo->getCoveredSummaryBySources('cashout_subkon_detail', $allDetailIds);
        }

        $ledgerDetailMap = $this->getDetailIdsReferencedInFinanceLedger($id_cashout_subkon);

        $existingRows = $this->db->table('cashout_subkon_detail_allocation')
            ->select('id_cashout_subkon_detail')
            ->where('id_cashout_subkon', $id_cashout_subkon)
            ->get()
            ->getResultArray();

        $existingCountByDetail = [];
        foreach ($existingRows as $er) {
            $dId = (int) ($er['id_cashout_subkon_detail'] ?? 0);
            if ($dId > 0) {
                $existingCountByDetail[$dId] = ($existingCountByDetail[$dId] ?? 0) + 1;
            }
        }

        $editableDetailIds = [];
        $detailsToInsert = [];
        foreach ($details as $detail) {
            $detailId = (int) ($detail['id_cashout_subkon_detail'] ?? 0);
            if ($detailId <= 0) {
                continue;
            }

            $status = (int) ($detail['status'] ?? 0);
            $isPaid = (int) ($detail['is_paid'] ?? 0) === 1;
            $isLockedStatus = $isPaid
                || $status === CashoutSubkonDetailModel::STATUS_DIBAYAR
                || $status === CashoutSubkonDetailModel::STATUS_VOID;
            $hasActiveCashout = isset($coverageMap[$detailId]) && ((int) ($coverageMap[$detailId]['cashout_count'] ?? 0) > 0);
            $hasLedgerRef = isset($ledgerDetailMap[$detailId]);
            $hasExistingAlloc = ($existingCountByDetail[$detailId] ?? 0) > 0;

            if ($hasLedgerRef) {
                continue;
            }

            if ($isLockedStatus || $hasActiveCashout) {
                // Jangan pernah hapus/overwrite alokasi milik termin lunas/void/tertaut cashout aktif.
                // Hanya backfill bila termin non-void belum memiliki baris alokasi sama sekali (legacy pembayaran).
                if (!$hasExistingAlloc && $status !== CashoutSubkonDetailModel::STATUS_VOID) {
                    $detailsToInsert[] = $detail;
                }
                continue;
            }

            $editableDetailIds[] = $detailId;
            $detailsToInsert[] = $detail;
        }

        if ($editableDetailIds !== []) {
            $this->cashoutSubkonDetailAllocationModel
                ->where('id_cashout_subkon', $id_cashout_subkon)
                ->whereIn('id_cashout_subkon_detail', $editableDetailIds)
                ->delete();
        }

        // Bersihkan alokasi yatim dari termin yang sudah dihapus & tidak direferensikan di finance_ledger
        $orphanRows = array_diff(array_keys($existingCountByDetail), $allDetailIds);
        $deletableOrphans = array_values(array_filter(
            $orphanRows,
            static fn (int $dId): bool => !isset($ledgerDetailMap[$dId])
        ));
        if ($deletableOrphans !== []) {
            $this->cashoutSubkonDetailAllocationModel
                ->where('id_cashout_subkon', $id_cashout_subkon)
                ->whereIn('id_cashout_subkon_detail', $deletableOrphans)
                ->delete();
        }

        if (empty($detailsToInsert)) {
            return true;
        }

        $now = date('Y-m-d H:i:s');
        $rows = [];
        foreach ($detailsToInsert as $detail) {
            $rows = array_merge($rows, $this->buildEqualAllocationRows($detail, $id_kavlings, $now));
        }

        if (empty($rows)) {
            return true;
        }

        return (bool) $this->cashoutSubkonDetailAllocationModel->insertBatch($rows);
    }

    /**
     * Sesuaikan nominal alokasi kavling untuk termin yang ditutup parsial.
     * Aman terhadap finance_ledger: tidak menyentuh alokasi yang sudah direferensikan di finance_ledger.
     */
    public function rebalanceDetailAllocationsForNominal(
        int $idDetail,
        float $newNominal,
        array $fallbackKavlingIds = [],
        ?int $actorId = null
    ): bool {
        if ($idDetail <= 0 || !$this->db->tableExists('cashout_subkon_detail_allocation')) {
            return true;
        }

        $existing = $this->getAllocationsByDetailID($idDetail);
        if ($existing !== []) {
            if ($this->isDetailReferencedInFinanceLedger($idDetail)) {
                return true;
            }

            $now = date('Y-m-d H:i:s');
            $effectiveActor = $actorId ?? $this->currentUserId();
            $totalOld = 0.0;
            foreach ($existing as $alloc) {
                $totalOld = round($totalOld + (float) ($alloc['nominal'] ?? 0), 2);
            }

            $count = count($existing);
            $lastIdx = $count - 1;
            $allocated = 0.0;
            $targetTotal = round(max(0.0, $newNominal), 2);

            foreach ($existing as $idx => $alloc) {
                if ($idx === $lastIdx) {
                    $portion = round($targetTotal - $allocated, 2);
                } elseif ($totalOld > 0.005) {
                    $portion = round($targetTotal * ((float) ($alloc['nominal'] ?? 0) / $totalOld), 2);
                } else {
                    $portion = round($targetTotal / $count, 2);
                }
                $allocated = round($allocated + $portion, 2);

                $this->cashoutSubkonDetailAllocationModel->update(
                    (int) $alloc['id_cashout_subkon_detail_allocation'],
                    [
                        'nominal' => $portion,
                        'updated_at' => $now,
                        'edit_by' => $effectiveActor,
                    ]
                );
            }

            return true;
        }

        $kavlingIds = array_values(array_unique(array_map('intval', array_filter($fallbackKavlingIds))));
        sort($kavlingIds, SORT_NUMERIC);
        if ($kavlingIds === []) {
            return true;
        }

        $detail = $this->getDetailByID($idDetail);
        if (!$detail) {
            return true;
        }
        $detail['nominal'] = round(max(0.0, $newNominal), 2);

        $rows = $this->buildEqualAllocationRows($detail, $kavlingIds, date('Y-m-d H:i:s'));

        return $rows === [] ? true : (bool) $this->cashoutSubkonDetailAllocationModel->insertBatch($rows);
    }

    private function getDetailIdsReferencedInFinanceLedger(int $idCashoutSubkon): array
    {
        if ($idCashoutSubkon <= 0 || !$this->db->tableExists('finance_ledger')) {
            return [];
        }

        $rows = $this->db->table('cashout_subkon_detail_allocation csda')
            ->select('csda.id_cashout_subkon_detail')
            ->join(
                'finance_ledger fl',
                "fl.source_type = 'cashout_subkon_allocation' AND fl.source_id = csda.id_cashout_subkon_detail_allocation",
                'inner',
                false
            )
            ->where('csda.id_cashout_subkon', $idCashoutSubkon)
            ->groupBy('csda.id_cashout_subkon_detail')
            ->get()
            ->getResultArray();

        $map = [];
        foreach ($rows as $row) {
            $dId = (int) ($row['id_cashout_subkon_detail'] ?? 0);
            if ($dId > 0) {
                $map[$dId] = true;
            }
        }

        return $map;
    }

    private function isDetailReferencedInFinanceLedger(int $idDetail): bool
    {
        if ($idDetail <= 0 || !$this->db->tableExists('finance_ledger')) {
            return false;
        }

        return $this->db->table('cashout_subkon_detail_allocation csda')
            ->join(
                'finance_ledger fl',
                "fl.source_type = 'cashout_subkon_allocation' AND fl.source_id = csda.id_cashout_subkon_detail_allocation",
                'inner',
                false
            )
            ->where('csda.id_cashout_subkon_detail', $idDetail)
            ->countAllResults() > 0;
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
