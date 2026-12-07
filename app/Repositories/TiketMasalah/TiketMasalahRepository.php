<?php

namespace App\Repositories\TiketMasalah;

use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Database\BaseConnection;

class TiketMasalahRepository
{
    protected BaseConnection $db;

    /** @var array<string, mixed>|null */
    private ?array $tipeMetadataConfig = null;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? \Config\Database::connect();
    }

    public function getListWithSummary(string $refType, int $refId): array
    {
        return $this->db->table('tiket_masalah tm')
            ->select('
                tm.*,
                u.username as pic_username,
                (SELECT COUNT(*) FROM tiket_masalah_foto tmf WHERE tmf.id_tiket_masalah = tm.id) as foto_count,
                (SELECT file_path FROM tiket_masalah_foto tmf WHERE tmf.id_tiket_masalah = tm.id ORDER BY tmf.id ASC LIMIT 1) as foto_path_1,
                (SELECT keterangan FROM tiket_masalah_progress tmp WHERE tmp.id_tiket_masalah = tm.id ORDER BY tmp.created_at DESC LIMIT 1) as last_progress_keterangan,
                (SELECT created_at FROM tiket_masalah_progress tmp WHERE tmp.id_tiket_masalah = tm.id ORDER BY tmp.created_at DESC LIMIT 1) as last_progress_date,
                (SELECT GROUP_CONCAT(u2.username SEPARATOR \', \') FROM tiket_masalah_user tmu JOIN users u2 ON u2.id = tmu.user_id WHERE tmu.id_tiket_masalah = tm.id) as assigned_users_list
            ')
            ->join('users u', 'u.id = tm.pic_user_id', 'left')
            ->where('tm.ref_type', $refType)
            ->where('tm.ref_id', $refId)
            ->orderBy('tm.created_at', 'DESC')
            ->get()
            ->getResult();
    }

    public function getDetailFull(int $idTiket): ?object
    {
        $tiket = $this->db->table('tiket_masalah tm')
            ->select('tm.*, u.username as pic_username')
            ->join('users u', 'u.id = tm.pic_user_id', 'left')
            ->where('tm.id', $idTiket)
            ->get()
            ->getRow();

        if (!$tiket) {
            return null;
        }

        $tiket->foto = $this->db->table('tiket_masalah_foto')
            ->where('id_tiket_masalah', $idTiket)
            ->get()
            ->getResult();

        $tiket->assigned_users = $this->db->table('tiket_masalah_user tmu')
            ->select('u.id, u.username')
            ->join('users u', 'u.id = tmu.user_id')
            ->where('tmu.id_tiket_masalah', $idTiket)
            ->get()
            ->getResult();

        return $tiket;
    }

    public function getProgressPaginated(int $idTiket, int $limit, int $offset): array
    {
        return $this->db->table('tiket_masalah_progress tmp')
            ->select('tmp.*, u.username as user_username')
            ->join('users u', 'u.id = tmp.user_id', 'left')
            ->where('tmp.id_tiket_masalah', $idTiket)
            ->orderBy('tmp.is_pinned', 'DESC')
            ->orderBy('tmp.created_at', 'DESC')
            ->limit($limit, $offset)
            ->get()
            ->getResult();
    }

    public function countProgress(int $idTiket): int
    {
        if ($idTiket <= 0) {
            return 0;
        }

        return (int) $this->db->table('tiket_masalah_progress')
            ->where('id_tiket_masalah', $idTiket)
            ->countAllResults();
    }

    private function buildDatatablesQuery(array $params)
    {
        $cfg      = $this->resolveTipeMetadataConfig();
        $isSqlite = $cfg['charType'] === 'TEXT';

        $progressTbl = $this->db->prefixTable('tiket_masalah_progress');
        $tmUserTbl   = $this->db->prefixTable('tiket_masalah_user');
        $usersTbl    = $this->db->prefixTable('users');
        $tmFotoTbl   = $this->db->prefixTable('tiket_masalah_foto');

        $lokasiExpr = $isSqlite
            ? "CASE WHEN tm.ref_type = 'kavling' THEN TRIM(COALESCE(jk.nama_jalan, '') || CASE WHEN jk.nama_jalan IS NOT NULL AND k.no_kavling IS NOT NULL THEN ' - ' ELSE '' END || COALESCE(k.no_kavling, '')) ELSE TRIM(COALESCE(jo.nama_jalan, '') || CASE WHEN jo.nama_jalan IS NOT NULL AND o.nama IS NOT NULL THEN ' - ' ELSE '' END || COALESCE(o.nama, '')) END as lokasi"
            : 'IF(tm.ref_type = "kavling", CONCAT_WS(" - ", jk.nama_jalan, k.no_kavling), CONCAT_WS(" - ", jo.nama_jalan, o.nama)) as lokasi';

        $assignedUsersExpr = $isSqlite
            ? "(SELECT GROUP_CONCAT(u2.username, ', ') FROM {$tmUserTbl} tmu JOIN {$usersTbl} u2 ON u2.id = tmu.user_id WHERE tmu.id_tiket_masalah = tm.id) as assigned_users_list"
            : "(SELECT GROUP_CONCAT(u2.username SEPARATOR ', ') FROM {$tmUserTbl} tmu JOIN {$usersTbl} u2 ON u2.id = tmu.user_id WHERE tmu.id_tiket_masalah = tm.id) as assigned_users_list";

        $fotoPathsExpr = $isSqlite
            ? "(SELECT GROUP_CONCAT(tmf.file_path, '||') FROM {$tmFotoTbl} tmf WHERE tmf.id_tiket_masalah = tm.id) as foto_paths"
            : "(SELECT GROUP_CONCAT(tmf.file_path ORDER BY tmf.id ASC SEPARATOR '||') FROM {$tmFotoTbl} tmf WHERE tmf.id_tiket_masalah = tm.id) as foto_paths";

        $selectParts = [
            'tm.id, tm.ref_type, tm.ref_id, tm.id_proyek, tm.tanggal_masalah',
            'COALESCE(jk.id_cluster, jo.id_cluster) as target_cluster_id',
            'COALESCE(jk.nama_jalan, jo.nama_jalan) as nama_jalan',
            "CASE WHEN tm.ref_type = 'kavling' THEN k.no_kavling ELSE o.nama END as no_kavling",
            'COALESCE(clk.nama_cluster, clo.nama_cluster) as nama_cluster',
            'o.tipe as others_tipe',
            'tm.keterangan, tm.prioritas, tm.status, tm.created_at',
            'u.username as pic_username',
            $lokasiExpr,
            $cfg['hasTipe'] ? 'tk.tipe_rumah as kav_tipe_rumah' : 'NULL as kav_tipe_rumah',
            $cfg['hasNoTipeRumah'] ? 'tk.no_tipe_rumah as kav_no_tipe_rumah' : 'NULL as kav_no_tipe_rumah',
            $cfg['hasTipeManual'] ? 'k.tipe_manual as kav_tipe_manual' : 'NULL as kav_tipe_manual',
            ($cfg['hasHjJoin'] && $cfg['hasHjIdTipe'] && $cfg['hasTipe']) ? 'thj.tipe_rumah as hj_tipe_rumah' : 'NULL as hj_tipe_rumah',
            ($cfg['hasHjJoin'] && $cfg['hasHjIdTipe'] && $cfg['hasNoTipeRumah']) ? 'thj.no_tipe_rumah as hj_no_tipe_rumah' : 'NULL as hj_no_tipe_rumah',
            ($cfg['hasHjJoin'] && $cfg['hasHjIdTipe']) ? 'hj.id_tipe as hj_id_tipe' : 'NULL as hj_id_tipe',
            "(SELECT keterangan FROM {$progressTbl} tmp WHERE tmp.id_tiket_masalah = tm.id ORDER BY tmp.created_at DESC LIMIT 1) as last_progress_keterangan",
            "(SELECT created_at FROM {$progressTbl} tmp WHERE tmp.id_tiket_masalah = tm.id ORDER BY tmp.created_at DESC LIMIT 1) as last_progress_date",
            $assignedUsersExpr,
            $fotoPathsExpr,
        ];

        $builder = $this->db->table('tiket_masalah tm')
            ->select(implode(",\n", $selectParts), false);

        $this->applyDatatablesBaseJoins($builder);
        $this->applyKavlingTipeJoins($builder, $cfg, 'k', 'm', 'hj', 'tk', 'thj');
        $this->applyDatatablesFilters($builder, $params, true);

        if (!empty($params['order_by']) && !empty($params['order_dir'])) {
            $builder->orderBy($params['order_by'], $params['order_dir']);
        } else {
            $builder->orderBy('tm.created_at', 'DESC');
        }

        return $builder;
    }

    private function applyDatatablesBaseJoins(BaseBuilder $builder): void
    {
        $builder
            ->join('users u', 'u.id = tm.pic_user_id', 'left')
            ->join('kavling k', "k.id_kavling = tm.ref_id AND tm.ref_type = 'kavling'", 'left')
            ->join('jalan jk', 'jk.id_jalan = k.id_jalan', 'left')
            ->join('cluster clk', 'clk.id_cluster = jk.id_cluster', 'left')
            ->join('others o', "o.id = tm.ref_id AND tm.ref_type = 'others'", 'left')
            ->join('jalan jo', 'jo.id_jalan = o.id_jalan', 'left')
            ->join('cluster clo', 'clo.id_cluster = jo.id_cluster', 'left');
    }

    private function applyDatatablesFilters(BaseBuilder $builder, array $params, bool $includeStatusFilter = true): void
    {
        if (!empty($params['search'])) {
            $search = $params['search'];
            $builder->groupStart()
                ->like('tm.keterangan', $search)
                ->orLike('k.no_kavling', $search)
                ->orLike('jk.nama_jalan', $search)
                ->orLike('clk.nama_cluster', $search)
                ->orLike('o.nama', $search)
                ->orLike('jo.nama_jalan', $search)
                ->orLike('clo.nama_cluster', $search)
                ->orLike('u.username', $search)
                ->orLike('tm.prioritas', $search)
                ->groupEnd();
        }

        if ($includeStatusFilter && !empty($params['filter_status'])) {
            if ($params['filter_status'] === 'active') {
                $builder->whereNotIn('tm.status', ['selesai', 'batal']);
            } else {
                $builder->where('tm.status', $params['filter_status']);
            }
        }

        if (!empty($params['filter_prioritas'])) {
            $builder->where('tm.prioritas', $params['filter_prioritas']);
        }

        if (!empty($params['filter_proyek'])) {
            $builder->where('tm.id_proyek', $params['filter_proyek']);
        }

        if (!empty($params['filter_cluster']) && (int) $params['filter_cluster'] > 0) {
            $clusterId = (int) $params['filter_cluster'];
            $builder->groupStart()
                ->where('jk.id_cluster', $clusterId)
                ->orWhere('jo.id_cluster', $clusterId)
                ->groupEnd();
        }

        if (!empty($params['filter_kavling']) && (int) $params['filter_kavling'] > 0) {
            $builder->where('tm.ref_type', 'kavling')
                ->where('tm.ref_id', (int) $params['filter_kavling']);
        }

        if (!empty($params['filter_pembuat'])) {
            $builder->where('tm.pic_user_id', $params['filter_pembuat']);
        }

        if (!empty($params['filter_divisi'])) {
            $builder->join('auth_groups_users agu', 'agu.user_id = tm.pic_user_id', 'left')
                ->where('agu.group_id', $params['filter_divisi']);
        }

        if (!empty($params['filter_periode'])) {
            $dates = explode(' to ', $params['filter_periode']);
            if (count($dates) == 2) {
                $builder->where('DATE(tm.tanggal_masalah) >=', trim($dates[0]))
                    ->where('DATE(tm.tanggal_masalah) <=', trim($dates[1]));
            } else {
                $builder->where('DATE(tm.tanggal_masalah)', trim($dates[0]));
            }
        }
    }

    public function getDatatables(array $params): array
    {
        $builder = $this->buildDatatablesQuery($params);
        if (isset($params['limit']) && isset($params['offset'])) {
            $builder->limit($params['limit'], $params['offset']);
        }

        $rows = $builder->get()->getResult();
        foreach ($rows as $row) {
            $this->hydrateDatatableRowTipe($row);
        }

        return $rows;
    }

    public function countDatatables(array $params): int
    {
        return $this->buildDatatablesQuery($params)->countAllResults(false);
    }

    /**
     * Hitung jumlah tiket per kelompok status mengikuti seluruh filter non-status.
     *
     * @return array{aktif: int, selesai: int, batal: int, semua: int}
     */
    public function countDatatableStatusSummary(array $params): array
    {
        $builder = $this->db->table('tiket_masalah tm')
            ->select('tm.status, COUNT(*) as total', false);

        $this->applyDatatablesBaseJoins($builder);
        $this->applyDatatablesFilters($builder, $params, false);

        $rows = $builder
            ->groupBy('tm.status')
            ->get()
            ->getResult();

        $summary = [
            'aktif'   => 0,
            'selesai' => 0,
            'batal'   => 0,
            'semua'   => 0,
        ];

        foreach ($rows as $row) {
            $count = (int) ($row->total ?? 0);
            $summary['semua'] += $count;

            if ($row->status === 'selesai') {
                $summary['selesai'] += $count;
            } elseif ($row->status === 'batal') {
                $summary['batal'] += $count;
            } elseif ($row->status !== null) {
                $summary['aktif'] += $count;
            }
        }

        return $summary;
    }

    public function countAll(): int
    {
        return $this->db->table('tiket_masalah')->countAllResults();
    }

    public function insertOthersArea(array $fields): int
    {
        $this->db->table('others')->insert($fields);
        return (int) $this->db->insertID();
    }

    public function getUserPrimaryGroupId(int $userId): ?int
    {
        $row = $this->db->table('auth_groups_users')
            ->select('group_id')
            ->where('user_id', $userId)
            ->get()
            ->getRow();

        return $row ? (int) $row->group_id : null;
    }

    public function getRefInfo(string $refType, int $refId): ?object
    {
        if ($refType === 'kavling') {
            $cfg = $this->resolveTipeMetadataConfig();

            $selectParts = [
                'k.id_kavling as id',
                'k.no_kavling',
                "'kavling' as tipe",
                'j.nama_jalan',
                'cl.id_cluster',
                'cl.nama_cluster',
                'p.nama_proyek',
                'p.id_proyek',
                'COALESCE(pr.progres_bangunan, 0) as progres_bangunan',
                $cfg['hasTipe'] ? 't.tipe_rumah as kav_tipe_rumah' : 'NULL as kav_tipe_rumah',
                $cfg['hasNoTipeRumah'] ? 't.no_tipe_rumah as kav_no_tipe_rumah' : 'NULL as kav_no_tipe_rumah',
                $cfg['hasTipeManual'] ? 'k.tipe_manual as kav_tipe_manual' : 'NULL as kav_tipe_manual',
                $cfg['hasTipeLbLt'] ? 't.lb as kav_lb' : 'NULL as kav_lb',
                $cfg['hasTipeLbLt'] ? 't.lt as kav_lt' : 'NULL as kav_lt',
                $cfg['hasTipeKeterangan'] ? 't.keterangan as kav_tipe_keterangan' : 'NULL as kav_tipe_keterangan',
                ($cfg['hasHjJoin'] && $cfg['hasHjIdTipe'] && $cfg['hasTipe']) ? 'thj.tipe_rumah as hj_tipe_rumah' : 'NULL as hj_tipe_rumah',
                ($cfg['hasHjJoin'] && $cfg['hasHjIdTipe'] && $cfg['hasNoTipeRumah']) ? 'thj.no_tipe_rumah as hj_no_tipe_rumah' : 'NULL as hj_no_tipe_rumah',
                ($cfg['hasHjJoin'] && $cfg['hasHjIdTipe']) ? 'hj.id_tipe as hj_id_tipe' : 'NULL as hj_id_tipe',
                ($cfg['hasHjJoin'] && $cfg['hasHjLbLt']) ? 'hj.lb as hj_lb' : 'NULL as hj_lb',
                ($cfg['hasHjJoin'] && $cfg['hasHjLbLt']) ? 'hj.lt as hj_lt' : 'NULL as hj_lt',
                ($cfg['hasHjJoin'] && $cfg['hasHjIdTipe'] && $cfg['hasTipeLbLt']) ? 'thj.lb as thj_lb' : 'NULL as thj_lb',
                ($cfg['hasHjJoin'] && $cfg['hasHjIdTipe'] && $cfg['hasTipeLbLt']) ? 'thj.lt as thj_lt' : 'NULL as thj_lt',
                ($cfg['hasHjJoin'] && $cfg['hasHjIdTipe'] && $cfg['hasTipeKeterangan']) ? 'thj.keterangan as thj_keterangan' : 'NULL as thj_keterangan',
            ];

            $builder = $this->db->table('kavling k')
                ->select(implode(",\n", $selectParts), false)
                ->join('jalan j', 'j.id_jalan = k.id_jalan')
                ->join('cluster cl', 'cl.id_cluster = j.id_cluster')
                ->join('proyek p', 'p.id_proyek = cl.id_proyek')
                ->join('produksi pr', 'pr.id_produksi = k.id_produksi', 'left');

            $this->applyKavlingTipeJoins($builder, $cfg, 'k', 'm', 'hj', 't', 'thj');

            $row = $builder->where('k.id_kavling', $refId)->get()->getRow();
            if (! $row) {
                return null;
            }

            $tipeFields = $this->resolveTipeFields($row);
            $row->tipe_rumah      = $tipeFields['tipe_rumah'];
            $row->no_tipe_rumah   = $tipeFields['no_tipe_rumah'];
            $row->tipe_manual     = $tipeFields['tipe_manual'];
            $row->tipe_unit       = $tipeFields['tipe_rumah'];
            $row->lb              = $this->nonZeroString($row->hj_lb ?? null)
                ?? $this->nonZeroString($row->thj_lb ?? null)
                ?? $this->nonZeroString($row->kav_lb ?? null);
            $row->lt              = $this->nonZeroString($row->hj_lt ?? null)
                ?? $this->nonZeroString($row->thj_lt ?? null)
                ?? $this->nonZeroString($row->kav_lt ?? null);
            $row->tipe_keterangan = $this->nullableString($row->thj_keterangan ?? null)
                ?? $this->nullableString($row->kav_tipe_keterangan ?? null);

            $this->cleanupTipeHelperProps($row);

            return $row;
        }

        $row = $this->db->table('others o')
            ->select('
                o.id,
                o.nama as no_kavling,
                o.tipe,
                j.nama_jalan,
                cl.id_cluster,
                cl.nama_cluster,
                p.nama_proyek,
                p.id_proyek,
                COALESCE(o.progres, 0) as progres_bangunan
            ')
            ->join('jalan j', 'j.id_jalan = o.id_jalan', 'left')
            ->join('cluster cl', 'cl.id_cluster = j.id_cluster', 'left')
            ->join('proyek p', 'p.id_proyek = cl.id_proyek', 'left')
            ->where('o.id', $refId)
            ->get()
            ->getRow();

        if ($row) {
            $row->tipe_unit = $this->nullableString($row->tipe ?? null);
        }

        return $row;
    }

    public function getClustersByProyek(?int $idProyek): array
    {
        if ($idProyek === null || $idProyek <= 0 || ! $this->db->tableExists('cluster')) {
            return [];
        }

        $builder = $this->db->table('cluster')
            ->select('id_cluster, nama_cluster, id_proyek')
            ->where('id_proyek', $idProyek);

        if ($this->db->fieldExists('deleted_at', 'cluster')) {
            $builder->where('deleted_at', null);
        }

        return $builder
            ->orderBy('nama_cluster', 'ASC')
            ->get()
            ->getResult();
    }

    public function getKavlingsByProyek(?int $idProyek): array
    {
        if ($idProyek === null || $idProyek <= 0 || ! $this->db->tableExists('kavling')) {
            return [];
        }

        $cfg = $this->resolveTipeMetadataConfig();

        $selectParts = [
            'k.id_kavling',
            'k.no_kavling',
            'j.id_jalan',
            'j.nama_jalan',
            'cl.id_cluster',
            'cl.nama_cluster',
            $cfg['hasTipe'] ? 't.tipe_rumah as kav_tipe_rumah' : 'NULL as kav_tipe_rumah',
            $cfg['hasNoTipeRumah'] ? 't.no_tipe_rumah as kav_no_tipe_rumah' : 'NULL as kav_no_tipe_rumah',
            $cfg['hasTipeManual'] ? 'k.tipe_manual as kav_tipe_manual' : 'NULL as kav_tipe_manual',
            ($cfg['hasHjJoin'] && $cfg['hasHjIdTipe'] && $cfg['hasTipe']) ? 'thj.tipe_rumah as hj_tipe_rumah' : 'NULL as hj_tipe_rumah',
            ($cfg['hasHjJoin'] && $cfg['hasHjIdTipe'] && $cfg['hasNoTipeRumah']) ? 'thj.no_tipe_rumah as hj_no_tipe_rumah' : 'NULL as hj_no_tipe_rumah',
            ($cfg['hasHjJoin'] && $cfg['hasHjIdTipe']) ? 'hj.id_tipe as hj_id_tipe' : 'NULL as hj_id_tipe',
        ];

        $builder = $this->db->table('kavling k')
            ->select(implode(",\n", $selectParts), false)
            ->join('jalan j', 'j.id_jalan = k.id_jalan')
            ->join('cluster cl', 'cl.id_cluster = j.id_cluster')
            ->where('cl.id_proyek', $idProyek);

        if ($this->db->fieldExists('deleted_at', 'cluster')) {
            $builder->where('cl.deleted_at', null);
        }
        if ($this->db->fieldExists('deleted_at', 'jalan')) {
            $builder->where('j.deleted_at', null);
        }

        $this->applyKavlingTipeJoins($builder, $cfg, 'k', 'm', 'hj', 't', 'thj');

        $rows = $builder
            ->orderBy('cl.nama_cluster', 'ASC')
            ->orderBy('j.nama_jalan', 'ASC')
            ->orderBy('LENGTH(k.no_kavling)', 'ASC', false)
            ->orderBy('k.no_kavling', 'ASC')
            ->get()
            ->getResult();

        foreach ($rows as $row) {
            $tipeFields = $this->resolveTipeFields($row);
            $row->tipe_rumah    = $tipeFields['tipe_rumah'];
            $row->no_tipe_rumah = $tipeFields['no_tipe_rumah'];
            $row->tipe_manual   = $tipeFields['tipe_manual'];
            $row->tipe_unit     = $tipeFields['tipe_rumah'];
            $this->cleanupTipeHelperProps($row);
        }

        return $rows;
    }

    /**
     * Ambil daftar area `others` proyek aktif (join jalan -> cluster + fallback tiket_masalah.id_proyek).
     */
    public function getOthersByProyek(?int $idProyek): array
    {
        if ($idProyek === null || $idProyek <= 0 || ! $this->db->tableExists('others')) {
            return [];
        }

        $hasScope        = $this->db->fieldExists('scope', 'others');
        $hasJalan        = $this->db->tableExists('jalan');
        $hasCluster      = $hasJalan && $this->db->tableExists('cluster');
        $hasTiketMasalah = $this->db->tableExists('tiket_masalah');

        if (! $hasCluster && ! $hasTiketMasalah) {
            return [];
        }

        $hasOthersDeletedAt  = $this->db->fieldExists('deleted_at', 'others');
        $hasJalanDeletedAt   = $hasJalan && $this->db->fieldExists('deleted_at', 'jalan');
        $hasClusterDeletedAt = $hasCluster && $this->db->fieldExists('deleted_at', 'cluster');

        $selectParts = [
            'o.id',
            'o.nama',
            'o.tipe',
            $hasScope ? 'o.scope' : 'NULL as scope',
            'o.id_jalan',
            $hasJalan ? 'j.nama_jalan' : 'NULL as nama_jalan',
            $hasCluster ? 'cl.id_cluster' : 'NULL as id_cluster',
            $hasCluster ? 'cl.nama_cluster' : 'NULL as nama_cluster',
        ];

        $builder = $this->db->table('others o')
            ->select(implode(",\n", $selectParts), false);

        if ($hasJalan) {
            $builder->join('jalan j', 'j.id_jalan = o.id_jalan', 'left');
        }
        if ($hasCluster) {
            $builder->join('cluster cl', 'cl.id_cluster = j.id_cluster', 'left');
        }

        if ($hasOthersDeletedAt) {
            $builder->where('o.deleted_at', null);
        }

        $safeProyekId = (int) $idProyek;
        $tmTbl        = $this->db->prefixTable('tiket_masalah');

        $builder->groupStart();
        if ($hasCluster) {
            $builder->groupStart()
                ->where('cl.id_proyek', $safeProyekId);
            if ($hasJalanDeletedAt) {
                $builder->where('j.deleted_at', null);
            }
            if ($hasClusterDeletedAt) {
                $builder->where('cl.deleted_at', null);
            }
            $builder->groupEnd();
        }

        if ($hasTiketMasalah) {
            $existsSql = "EXISTS (SELECT 1 FROM {$tmTbl} tm WHERE tm.ref_type = 'others' AND tm.ref_id = o.id AND tm.id_proyek = {$safeProyekId})";
            if ($hasCluster) {
                $builder->orWhere($existsSql, null, false);
            } else {
                $builder->where($existsSql, null, false);
            }
        }
        $builder->groupEnd();

        if ($hasCluster) {
            $builder->orderBy('cl.nama_cluster', 'ASC');
        }
        if ($hasJalan) {
            $builder->orderBy('j.nama_jalan', 'ASC');
        }

        return $builder
            ->orderBy('o.tipe', 'ASC')
            ->orderBy('o.nama', 'ASC')
            ->orderBy('o.id', 'ASC')
            ->get()
            ->getResult();
    }

    public function getActiveUsers(): array
    {
        return $this->db->table('users')
            ->select('id, username, name')
            ->where('active', 1)
            ->where('deleted_at IS NULL', null, false)
            ->orderBy('username', 'ASC')
            ->get()
            ->getResult();
    }

    public function getCreators(): array
    {
        return $this->db->table('users u')
            ->select('u.id, u.username, u.name')
            ->join('tiket_masalah tm', 'tm.pic_user_id = u.id')
            ->where('u.active', 1)
            ->where('u.deleted_at IS NULL', null, false)
            ->groupBy('u.id')
            ->orderBy('u.username', 'ASC')
            ->get()
            ->getResult();
    }

    public function getDivisions(): array
    {
        return $this->db->table('auth_groups')
            ->select('id, name')
            ->orderBy('name', 'ASC')
            ->get()
            ->getResult();
    }

    /**
     * @return array{
     *   hasTipe: bool,
     *   hasNoTipeRumah: bool,
     *   hasTipeKeterangan: bool,
     *   hasTipeLbLt: bool,
     *   hasTipeManual: bool,
     *   hasMkdt: bool,
     *   hasHargaJual: bool,
     *   hasHargaAkhir: bool,
     *   hasMkdtHj: bool,
     *   hasHjIdTipe: bool,
     *   hasHjLbLt: bool,
     *   hasHjJoin: bool,
     *   charType: string
     * }
     */
    private function resolveTipeMetadataConfig(): array
    {
        if ($this->tipeMetadataConfig !== null) {
            return $this->tipeMetadataConfig;
        }

        $hasKavling          = $this->db->tableExists('kavling');
        $hasTipe             = $hasKavling && $this->db->tableExists('tipe') && $this->db->fieldExists('id_tipe', 'kavling');
        $hasMkdt             = $hasKavling && $this->db->tableExists('mkdt') && $this->db->fieldExists('id_mkdt', 'kavling');
        $hasHargaJual        = $this->db->tableExists('hargajual');
        $hasHargaAkhir       = $hasKavling && $hasHargaJual && $this->db->fieldExists('harga_akhir', 'kavling');
        $hasMkdtHj           = $hasHargaJual && $hasMkdt && $this->db->fieldExists('id_hargajual', 'mkdt');

        $this->tipeMetadataConfig = [
            'hasTipe'           => $hasTipe,
            'hasNoTipeRumah'    => $hasTipe && $this->db->fieldExists('no_tipe_rumah', 'tipe'),
            'hasTipeKeterangan' => $hasTipe && $this->db->fieldExists('keterangan', 'tipe'),
            'hasTipeLbLt'       => $hasTipe && $this->db->fieldExists('lb', 'tipe') && $this->db->fieldExists('lt', 'tipe'),
            'hasTipeManual'     => $hasKavling && $this->db->fieldExists('tipe_manual', 'kavling'),
            'hasMkdt'           => $hasMkdt,
            'hasHargaJual'      => $hasHargaJual,
            'hasHargaAkhir'     => $hasHargaAkhir,
            'hasMkdtHj'         => $hasMkdtHj,
            'hasHjIdTipe'       => $hasHargaJual && $this->db->fieldExists('id_tipe', 'hargajual'),
            'hasHjLbLt'         => $hasHargaJual && $this->db->fieldExists('lb', 'hargajual') && $this->db->fieldExists('lt', 'hargajual'),
            'hasHjJoin'         => $hasHargaAkhir || $hasMkdtHj,
            'charType'          => strtolower((string) ($this->db->DBDriver ?? '')) === 'sqlite3' ? 'TEXT' : 'CHAR',
        ];

        return $this->tipeMetadataConfig;
    }

    private function applyKavlingTipeJoins(
        BaseBuilder $builder,
        array $cfg,
        string $kavAlias,
        string $mkdtAlias,
        string $hjAlias,
        string $tAlias,
        string $thjAlias
    ): void {
        if ($cfg['hasTipe']) {
            $builder->join("tipe {$tAlias}", "{$tAlias}.id_tipe = {$kavAlias}.id_tipe", 'left');
        }
        if ($cfg['hasMkdt']) {
            $builder->join("mkdt {$mkdtAlias}", "{$mkdtAlias}.id_mkdt = {$kavAlias}.id_mkdt", 'left');
        }

        $hjJoinExpr = null;
        if ($cfg['hasHargaAkhir'] && $cfg['hasMkdtHj']) {
            $hjJoinExpr = "{$hjAlias}.id = COALESCE(NULLIF({$mkdtAlias}.id_hargajual, 0), NULLIF({$kavAlias}.harga_akhir, 0))";
        } elseif ($cfg['hasMkdtHj']) {
            $hjJoinExpr = "{$hjAlias}.id = {$mkdtAlias}.id_hargajual";
        } elseif ($cfg['hasHargaAkhir']) {
            $hjJoinExpr = "{$hjAlias}.id = {$kavAlias}.harga_akhir";
        }

        if ($hjJoinExpr !== null) {
            $builder->join("hargajual {$hjAlias}", $hjJoinExpr, 'left', false);
            if ($cfg['hasHjIdTipe'] && $cfg['hasTipe']) {
                $builder->join("tipe {$thjAlias}", "CAST({$thjAlias}.id_tipe AS {$cfg['charType']}) = TRIM({$hjAlias}.id_tipe)", 'left', false);
            }
        }
    }

    private function hydrateDatatableRowTipe(object $row): void
    {
        if (($row->ref_type ?? '') === 'kavling') {
            $tipeFields = $this->resolveTipeFields($row);
            $row->tipe_rumah    = $tipeFields['tipe_rumah'];
            $row->no_tipe_rumah = $tipeFields['no_tipe_rumah'];
            $row->tipe_manual   = $tipeFields['tipe_manual'];
            $row->tipe_unit     = $tipeFields['tipe_rumah'];
        } else {
            $row->tipe_rumah    = null;
            $row->no_tipe_rumah = null;
            $row->tipe_manual   = null;
            $row->tipe_unit     = $this->nullableString($row->others_tipe ?? null);
        }

        $this->cleanupTipeHelperProps($row);
    }

    /**
     * Resolusi tipe kavling dengan prioritas: Harga Jual -> Kavling -> tipe_manual.
     *
     * @return array{tipe_rumah: ?string, no_tipe_rumah: ?string, tipe_manual: ?string}
     */
    private function resolveTipeFields(object $row): array
    {
        $hjTipeRumah = $this->nullableString($row->hj_tipe_rumah ?? null);
        $hjNoTipe    = $this->nullableString($row->hj_no_tipe_rumah ?? null);
        $hjIdTipeRaw = $this->nullableString($row->hj_id_tipe ?? null);

        if ($hjTipeRumah === null && $hjIdTipeRaw !== null && $hjIdTipeRaw !== '0' && ! ctype_digit($hjIdTipeRaw)) {
            $hjTipeRumah = $hjIdTipeRaw;
        }

        $kavTipeRumah = $this->nullableString($row->kav_tipe_rumah ?? null);
        $kavNoTipe    = $this->nullableString($row->kav_no_tipe_rumah ?? null);
        $tipeManual   = $this->nullableString($row->kav_tipe_manual ?? null);

        $tipeRumah = $hjTipeRumah ?? $kavTipeRumah ?? $tipeManual;
        if ($hjTipeRumah !== null) {
            $noTipeRumah = $hjNoTipe ?? $kavNoTipe;
        } elseif ($kavTipeRumah !== null) {
            $noTipeRumah = $kavNoTipe;
        } else {
            $noTipeRumah = null;
        }

        return [
            'tipe_rumah'    => $tipeRumah,
            'no_tipe_rumah' => $noTipeRumah,
            'tipe_manual'   => $tipeManual,
        ];
    }

    private function cleanupTipeHelperProps(object $row): void
    {
        unset(
            $row->kav_tipe_rumah,
            $row->kav_no_tipe_rumah,
            $row->kav_tipe_manual,
            $row->kav_lb,
            $row->kav_lt,
            $row->kav_tipe_keterangan,
            $row->hj_tipe_rumah,
            $row->hj_no_tipe_rumah,
            $row->hj_id_tipe,
            $row->hj_lb,
            $row->hj_lt,
            $row->thj_lb,
            $row->thj_lt,
            $row->thj_keterangan
        );
    }

    private function nullableString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $str = trim((string) $value);

        return $str === '' ? null : $str;
    }

    private function nonZeroString(mixed $value): ?string
    {
        $str = $this->nullableString($value);
        if ($str === null || $str === '0') {
            return null;
        }

        return $str;
    }
}
