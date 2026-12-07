<?php

namespace App\Repositories\Sales;

use App\Models\CalonKonsumenCatatanLogModel;
use App\Models\CalonKonsumenModel;
use App\Models\CalonKonsumenRequestModel;
use CodeIgniter\Database\BaseConnection;

class CalonKonsumenRepository
{
    protected BaseConnection $db;
    protected CalonKonsumenModel $model;
    protected CalonKonsumenCatatanLogModel $catatanModel;
    protected CalonKonsumenRequestModel $requestModel;

    public function __construct(
        ?BaseConnection $db = null,
        ?CalonKonsumenModel $model = null,
        ?CalonKonsumenCatatanLogModel $catatanModel = null,
        ?CalonKonsumenRequestModel $requestModel = null
    ) {
        $this->db           = $db ?? db_connect();
        $this->model        = $model ?? model(CalonKonsumenModel::class, true, $this->db);
        $this->catatanModel = $catatanModel ?? model(CalonKonsumenCatatanLogModel::class, true, $this->db);
        $this->requestModel = $requestModel ?? model(CalonKonsumenRequestModel::class, true, $this->db);
    }

    public function hasTables(): bool
    {
        return $this->db->tableExists('calon_konsumen')
            && $this->db->tableExists('calon_konsumen_catatan_log')
            && $this->db->tableExists('calon_konsumen_requests');
    }

    /**
     * @return int[]
     */
    public function getUserGroupIds(int $userId): array
    {
        if ($userId <= 0) {
            return [];
        }

        $rows = $this->db->table('auth_groups_users')
            ->select('group_id')
            ->where('user_id', $userId)
            ->get()
            ->getResultArray();

        return array_values(array_unique(array_map(
            static fn (array $r): int => (int) $r['group_id'],
            $rows
        )));
    }

    /**
     * @return array<int, array{id_proyek: int, nama_proyek: string, logo: ?string}>
     */
    public function getAccessibleProjects(int $userId, bool $isAdmin): array
    {
        $rows = $this->db->table('proyek')
            ->select('id_proyek, nama_proyek, logo, id_users')
            ->where('deleted_at IS NULL', null, false)
            ->orderBy('order_by', 'ASC')
            ->orderBy('nama_proyek', 'ASC')
            ->get()
            ->getResultArray();

        $userIdStr = (string) $userId;
        $projects  = [];

        foreach ($rows as $row) {
            if (! $isAdmin) {
                $allowed = array_filter(array_map('trim', explode(',', (string) ($row['id_users'] ?? ''))));
                if (! in_array($userIdStr, $allowed, true)) {
                    continue;
                }
            }

            $projects[] = [
                'id_proyek'   => (int) $row['id_proyek'],
                'nama_proyek' => (string) $row['nama_proyek'],
                'logo'        => $row['logo'] ?? null,
            ];
        }

        return $projects;
    }

    public function findRawById(int $id, bool $lock = false): ?array
    {
        if ($id <= 0 || ! $this->db->tableExists('calon_konsumen')) {
            return null;
        }

        $sql = 'SELECT * FROM ' . $this->db->prefixTable('calon_konsumen') . ' WHERE id = ? AND deleted_at IS NULL LIMIT 1';
        if ($lock && $this->db->DBDriver !== 'SQLite3') {
            $sql .= ' FOR UPDATE';
        }

        $row = $this->db->query($sql, [$id])->getRowArray();

        return $row ?: null;
    }

    public function findDetailById(int $id): ?array
    {
        if ($id <= 0 || ! $this->hasTables()) {
            return null;
        }

        $row = $this->db->table('calon_konsumen ck')
            ->select("
                ck.*,
                p.nama_proyek,
                p.logo AS proyek_logo,
                kv.no_kavling,
                jl.nama_jalan,
                cl.nama_cluster,
                s.nama AS master_sales_nama,
                s.kontak AS master_sales_kontak,
                COALESCE(NULLIF(s.nama, ''), NULLIF(ck.nama_sales, ''), '-') AS nama_sales_display,
                m.no_nup AS mkdt_no_nup,
                m.status_mkdt AS mkdt_status,
                COALESCE(NULLIF(k_add.nama_karyawan, ''), NULLIF(u_add.name, ''), u_add.username, '-') AS created_by_name,
                COALESCE(NULLIF(k_pull.nama_karyawan, ''), NULLIF(u_pull.name, ''), u_pull.username, '-') AS ditarik_by_name,
                (SELECT COUNT(*) FROM calon_konsumen_catatan_log ccl WHERE ccl.id_calon_konsumen = ck.id) AS catatan_count
            ", false)
            ->join('proyek p', 'p.id_proyek = ck.id_proyek', 'left')
            ->join('kavling kv', 'kv.id_kavling = ck.id_kavling', 'left')
            ->join('jalan jl', 'jl.id_jalan = kv.id_jalan', 'left')
            ->join('cluster cl', 'cl.id_cluster = jl.id_cluster', 'left')
            ->join('sales s', 's.id = ck.id_sales', 'left')
            ->join('mkdt m', 'm.id_mkdt = ck.id_mkdt_terkait', 'left')
            ->join('users u_add', 'u_add.id = ck.created_by', 'left')
            ->join('karyawan k_add', 'k_add.id_user = u_add.id', 'left')
            ->join('users u_pull', 'u_pull.id = ck.ditarik_by', 'left')
            ->join('karyawan k_pull', 'k_pull.id_user = u_pull.id', 'left')
            ->where('ck.id', $id)
            ->where('ck.deleted_at IS NULL', null, false)
            ->get()
            ->getRowArray();

        return $row ?: null;
    }

    /**
     * @return array{draw: int, recordsTotal: int, recordsFiltered: int, rows: array<int, array<string, mixed>>}
     */
    public function getDatatableList(array $params): array
    {
        $draw       = max(1, (int) ($params['draw'] ?? 1));
        $start      = max(0, (int) ($params['start'] ?? 0));
        $length     = (int) ($params['length'] ?? 25);
        $userId     = (int) ($params['user_id'] ?? 0);
        $isAdmin    = ! empty($params['is_admin']);
        $scope      = ($params['scope'] ?? 'all') === 'mine' ? 'mine' : 'all';
        $idProyek   = ! empty($params['id_proyek']) ? (int) $params['id_proyek'] : null;
        $status     = trim((string) ($params['status'] ?? ''));
        $sumber     = trim((string) ($params['sumber_sales'] ?? ''));
        $tarikState = trim((string) ($params['tarik_status'] ?? ''));
        $search     = trim((string) ($params['search'] ?? ''));
        $projectIds = array_values(array_unique(array_filter(array_map('intval', $params['accessible_project_ids'] ?? []))));

        if (! $this->hasTables()) {
            return [
                'draw'            => $draw,
                'recordsTotal'    => 0,
                'recordsFiltered' => 0,
                'rows'            => [],
            ];
        }

        if (! $isAdmin && $scope !== 'mine' && $projectIds === []) {
            return [
                'draw'            => $draw,
                'recordsTotal'    => 0,
                'recordsFiltered' => 0,
                'rows'            => [],
            ];
        }

        $baseBuilder = $this->db->table('calon_konsumen ck')
            ->join('proyek p', 'p.id_proyek = ck.id_proyek', 'left')
            ->join('kavling kv', 'kv.id_kavling = ck.id_kavling', 'left')
            ->join('jalan jl', 'jl.id_jalan = kv.id_jalan', 'left')
            ->join('cluster cl', 'cl.id_cluster = jl.id_cluster', 'left')
            ->join('sales s', 's.id = ck.id_sales', 'left')
            ->join('mkdt m', 'm.id_mkdt = ck.id_mkdt_terkait', 'left')
            ->join('users u_add', 'u_add.id = ck.created_by', 'left')
            ->join('karyawan k_add', 'k_add.id_user = u_add.id', 'left')
            ->where('ck.deleted_at IS NULL', null, false);

        if ($scope === 'mine') {
            $baseBuilder->where('ck.created_by', $userId);
        } elseif (! $isAdmin) {
            $baseBuilder->whereIn('ck.id_proyek', $projectIds);
        }

        if ($idProyek !== null && $idProyek > 0) {
            $baseBuilder->where('ck.id_proyek', $idProyek);
        }

        $recordsTotal = (int) (clone $baseBuilder)->countAllResults();

        if ($status !== '' && $status !== 'all') {
            $baseBuilder->where('ck.status', $status);
        }
        if ($sumber !== '' && $sumber !== 'all') {
            $baseBuilder->where('ck.sumber_sales', $sumber);
        }
        if ($tarikState !== '' && $tarikState !== 'all') {
            $baseBuilder->where('ck.tarik_status', $tarikState);
        }

        if ($search !== '') {
            $baseBuilder->groupStart()
                ->like('ck.nama_konsumen', $search)
                ->orLike('ck.kontak', $search)
                ->orLike('ck.alamat', $search)
                ->orLike('ck.nama_sales', $search)
                ->orLike('s.nama', $search)
                ->orLike('ck.keterangan_sales', $search)
                ->orLike('kv.no_kavling', $search)
                ->orLike('jl.nama_jalan', $search)
                ->orLike('p.nama_proyek', $search)
                ->groupEnd();
        }

        $recordsFiltered = (int) (clone $baseBuilder)->countAllResults();

        $listBuilder = (clone $baseBuilder)->select("
            ck.*,
            p.nama_proyek,
            p.logo AS proyek_logo,
            kv.no_kavling,
            jl.nama_jalan,
            cl.nama_cluster,
            s.nama AS master_sales_nama,
            COALESCE(NULLIF(s.nama, ''), NULLIF(ck.nama_sales, ''), '-') AS nama_sales_display,
            m.no_nup AS mkdt_no_nup,
            m.status_mkdt AS mkdt_status,
            COALESCE(NULLIF(k_add.nama_karyawan, ''), NULLIF(u_add.name, ''), u_add.username, '-') AS created_by_name,
            (SELECT COUNT(*) FROM calon_konsumen_catatan_log ccl WHERE ccl.id_calon_konsumen = ck.id) AS catatan_count,
            (SELECT ccl2.catatan FROM calon_konsumen_catatan_log ccl2 WHERE ccl2.id_calon_konsumen = ck.id ORDER BY ccl2.created_at DESC, ccl2.id DESC LIMIT 1) AS latest_catatan,
            (SELECT ccl3.created_at FROM calon_konsumen_catatan_log ccl3 WHERE ccl3.id_calon_konsumen = ck.id ORDER BY ccl3.created_at DESC, ccl3.id DESC LIMIT 1) AS latest_catatan_at,
            req_last.id AS latest_request_id,
            req_last.status AS latest_request_status,
            req_last.target_tujuan AS latest_request_target,
            req_last.id_kavling_tujuan AS latest_request_kavling_tujuan,
            kv_tuj.no_kavling AS latest_request_no_kavling,
            jl_tuj.nama_jalan AS latest_request_nama_jalan,
            cl_tuj.nama_cluster AS latest_request_nama_cluster,
            req_last.catatan_request AS latest_request_catatan,
            req_last.catatan_respon AS latest_request_respon,
            req_last.created_at AS latest_request_created_at,
            req_last.responded_at AS latest_request_responded_at
        ", false)
            ->join(
                '(SELECT r1.* FROM calon_konsumen_requests r1 INNER JOIN (SELECT id_calon_konsumen, MAX(id) AS max_id FROM calon_konsumen_requests GROUP BY id_calon_konsumen) r2 ON r2.max_id = r1.id) req_last',
                'req_last.id_calon_konsumen = ck.id',
                'left',
                false
            )
            ->join('kavling kv_tuj', 'kv_tuj.id_kavling = req_last.id_kavling_tujuan', 'left')
            ->join('jalan jl_tuj', 'jl_tuj.id_jalan = kv_tuj.id_jalan', 'left')
            ->join('cluster cl_tuj', 'cl_tuj.id_cluster = jl_tuj.id_cluster', 'left')
            ->orderBy('ck.created_at', 'DESC')
            ->orderBy('ck.id', 'DESC');

        if ($length > 0) {
            $listBuilder->limit(min(200, $length), $start);
        }

        $rows = $listBuilder->get()->getResultArray();

        return [
            'draw'            => $draw,
            'recordsTotal'    => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'rows'            => $rows,
        ];
    }

    public function insertCalonKonsumen(array $data): int
    {
        $inserted = $this->model->insert($data, true);

        return is_numeric($inserted) ? (int) $inserted : 0;
    }

    public function updateCalonKonsumen(int $id, array $data): bool
    {
        if ($id <= 0) {
            return false;
        }

        return (bool) $this->model->update($id, $data);
    }

    public function insertCatatanLog(array $data): int
    {
        $inserted = $this->catatanModel->insert($data, true);

        return is_numeric($inserted) ? (int) $inserted : 0;
    }

    /**
     * @return array{items: array<int, array<string, mixed>>, total: int, page: int, per_page: int}
     */
    public function getCatatanPaginated(int $idCalonKonsumen, int $page = 1, int $perPage = 20): array
    {
        $page    = max(1, $page);
        $perPage = max(1, min(100, $perPage));
        $offset  = ($page - 1) * $perPage;

        if ($idCalonKonsumen <= 0 || ! $this->db->tableExists('calon_konsumen_catatan_log')) {
            return [
                'items'    => [],
                'total'    => 0,
                'page'     => $page,
                'per_page' => $perPage,
            ];
        }

        $total = (int) $this->db->table('calon_konsumen_catatan_log')
            ->where('id_calon_konsumen', $idCalonKonsumen)
            ->countAllResults();

        $rows = $this->db->table('calon_konsumen_catatan_log ccl')
            ->select("
                ccl.id,
                ccl.id_calon_konsumen,
                ccl.id_proyek,
                ccl.id_kavling,
                ccl.sumber_sales,
                ccl.catatan,
                ccl.add_by,
                ccl.created_at,
                COALESCE(NULLIF(kr.nama_karyawan, ''), NULLIF(u.name, ''), u.username, 'User') AS add_by_name,
                kv.no_kavling,
                jl.nama_jalan
            ", false)
            ->join('users u', 'u.id = ccl.add_by', 'left')
            ->join('karyawan kr', 'kr.id_user = u.id', 'left')
            ->join('kavling kv', 'kv.id_kavling = ccl.id_kavling', 'left')
            ->join('jalan jl', 'jl.id_jalan = kv.id_jalan', 'left')
            ->where('ccl.id_calon_konsumen', $idCalonKonsumen)
            ->orderBy('ccl.created_at', 'DESC')
            ->orderBy('ccl.id', 'DESC')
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
     * @return array<int, array<string, mixed>>
     */
    public function getAllCatatan(int $idCalonKonsumen): array
    {
        if ($idCalonKonsumen <= 0 || ! $this->db->tableExists('calon_konsumen_catatan_log')) {
            return [];
        }

        return $this->db->table('calon_konsumen_catatan_log ccl')
            ->select("
                ccl.id,
                ccl.id_calon_konsumen,
                ccl.id_proyek,
                ccl.id_kavling,
                ccl.sumber_sales,
                ccl.catatan,
                ccl.add_by,
                ccl.created_at,
                COALESCE(NULLIF(kr.nama_karyawan, ''), NULLIF(u.name, ''), u.username, 'User') AS add_by_name,
                kv.no_kavling,
                jl.nama_jalan
            ", false)
            ->join('users u', 'u.id = ccl.add_by', 'left')
            ->join('karyawan kr', 'kr.id_user = u.id', 'left')
            ->join('kavling kv', 'kv.id_kavling = ccl.id_kavling', 'left')
            ->join('jalan jl', 'jl.id_jalan = kv.id_jalan', 'left')
            ->where('ccl.id_calon_konsumen', $idCalonKonsumen)
            ->orderBy('ccl.created_at', 'DESC')
            ->orderBy('ccl.id', 'DESC')
            ->get()
            ->getResultArray();
    }

    public function findPendingRequest(int $idCalonKonsumen): ?array
    {
        if ($idCalonKonsumen <= 0 || ! $this->db->tableExists('calon_konsumen_requests')) {
            return null;
        }

        $row = $this->db->table('calon_konsumen_requests')
            ->where('id_calon_konsumen', $idCalonKonsumen)
            ->where('status', 'pending')
            ->orderBy('id', 'DESC')
            ->limit(1)
            ->get()
            ->getRowArray();

        return $row ?: null;
    }

    public function findRequestById(int $idRequest, bool $lock = false): ?array
    {
        if ($idRequest <= 0 || ! $this->db->tableExists('calon_konsumen_requests')) {
            return null;
        }

        $sql = 'SELECT * FROM ' . $this->db->prefixTable('calon_konsumen_requests') . ' WHERE id = ? LIMIT 1';
        if ($lock && $this->db->DBDriver !== 'SQLite3') {
            $sql .= ' FOR UPDATE';
        }

        $row = $this->db->query($sql, [$idRequest])->getRowArray();

        return $row ?: null;
    }

    public function getLatestRequestByCalon(int $idCalonKonsumen): ?array
    {
        if ($idCalonKonsumen <= 0 || ! $this->db->tableExists('calon_konsumen_requests')) {
            return null;
        }

        $row = $this->db->table('calon_konsumen_requests r')
            ->select("
                r.*,
                COALESCE(NULLIF(kr_req.nama_karyawan, ''), NULLIF(u_req.name, ''), u_req.username, '-') AS requested_by_name,
                COALESCE(NULLIF(kr_res.nama_karyawan, ''), NULLIF(u_res.name, ''), u_res.username, '-') AS responded_by_name,
                kv.no_kavling AS kavling_tujuan_no,
                jl.nama_jalan AS kavling_tujuan_jalan
            ", false)
            ->join('users u_req', 'u_req.id = r.requested_by', 'left')
            ->join('karyawan kr_req', 'kr_req.id_user = u_req.id', 'left')
            ->join('users u_res', 'u_res.id = r.responded_by', 'left')
            ->join('karyawan kr_res', 'kr_res.id_user = u_res.id', 'left')
            ->join('kavling kv', 'kv.id_kavling = r.id_kavling_tujuan', 'left')
            ->join('jalan jl', 'jl.id_jalan = kv.id_jalan', 'left')
            ->where('r.id_calon_konsumen', $idCalonKonsumen)
            ->orderBy('r.id', 'DESC')
            ->limit(1)
            ->get()
            ->getRowArray();

        return $row ?: null;
    }

    public function insertRequest(array $data): int
    {
        $inserted = $this->requestModel->insert($data, true);

        return is_numeric($inserted) ? (int) $inserted : 0;
    }

    public function updateRequest(int $idRequest, array $data): bool
    {
        if ($idRequest <= 0) {
            return false;
        }

        return (bool) $this->requestModel->update($idRequest, $data);
    }

    public function approvePendingRequestsByCalon(
        int $idCalonKonsumen,
        int $respondedBy,
        string $now,
        string $catatanRespon = 'Otomatis disetujui saat data ditarik ke transaksi'
    ): int {
        if ($idCalonKonsumen <= 0 || ! $this->db->tableExists('calon_konsumen_requests')) {
            return 0;
        }

        $this->db->table('calon_konsumen_requests')
            ->where('id_calon_konsumen', $idCalonKonsumen)
            ->where('status', 'pending')
            ->update([
                'status'         => 'approved',
                'responded_by'   => $respondedBy > 0 ? $respondedBy : null,
                'responded_at'   => $now,
                'catatan_respon' => $catatanRespon,
                'updated_at'     => $now,
            ]);

        return (int) $this->db->affectedRows();
    }

    public function findKavlingInProyek(int $idKavling, int $idProyek): ?array
    {
        if ($idKavling <= 0 || $idProyek <= 0) {
            return null;
        }

        $row = $this->db->table('kavling k')
            ->select('k.id_kavling, k.no_kavling, j.nama_jalan, cl.nama_cluster, cl.id_proyek')
            ->join('jalan j', 'j.id_jalan = k.id_jalan')
            ->join('cluster cl', 'cl.id_cluster = j.id_cluster')
            ->where('k.id_kavling', $idKavling)
            ->where('cl.id_proyek', $idProyek)
            ->get()
            ->getRowArray();

        return $row ?: null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getKavlingOptions(int $idProyek, ?string $search = null): array
    {
        if ($idProyek <= 0) {
            return [];
        }

        $builder = $this->db->table('kavling k')
            ->select("
                k.id_kavling,
                k.no_kavling,
                k.id_mkdt,
                j.nama_jalan,
                cl.nama_cluster,
                m.status_mkdt,
                m.is_batal,
                kon.nama_konsumen AS active_nama_konsumen
            ", false)
            ->join('jalan j', 'j.id_jalan = k.id_jalan')
            ->join('cluster cl', 'cl.id_cluster = j.id_cluster')
            ->join('mkdt m', 'm.id_mkdt = k.id_mkdt', 'left')
            ->join('konsumen kon', 'kon.id_konsumen = m.id_konsumen', 'left')
            ->where('cl.id_proyek', $idProyek);

        $search = trim((string) $search);
        if ($search !== '') {
            $builder->groupStart()
                ->like('cl.nama_cluster', $search)
                ->orLike('j.nama_jalan', $search)
                ->orLike('k.no_kavling', $search)
                ->orLike("CONCAT(j.nama_jalan, ' No. ', k.no_kavling)", $search)
                ->groupEnd();
        }

        $rows = $builder
            ->orderBy('cl.nama_cluster', 'ASC')
            ->orderBy('j.nama_jalan', 'ASC')
            ->orderBy('ABS(k.no_kavling)', 'ASC', false)
            ->orderBy('k.no_kavling', 'ASC')
            ->limit(1000)
            ->get()
            ->getResultArray();

        $options = [];
        foreach ($rows as $r) {
            $idMkdtKav = (int) ($r['id_mkdt'] ?? 0);
            $statusMk  = trim((string) ($r['status_mkdt'] ?? ''));
            $isBatal   = (int) ($r['is_batal'] ?? 0) === 1;

            $hasKonsumen = $idMkdtKav > 0
                && ! $isBatal
                && ! in_array(strtolower($statusMk), ['', 'batal', 'nup'], true);

            $cluster = trim((string) ($r['nama_cluster'] ?? ''));
            $jalan   = trim((string) ($r['nama_jalan'] ?? ''));
            $no      = trim((string) ($r['no_kavling'] ?? ''));
            $jalanNo = trim($jalan . ' No. ' . ($no !== '' ? $no : '-'));
            $label   = $cluster !== '' ? ($cluster . ' / ' . $jalanNo) : $jalanNo;

            $options[] = [
                'id_kavling'    => (int) $r['id_kavling'],
                'label'         => $label,
                'nama_cluster'  => $cluster,
                'nama_jalan'    => $jalan,
                'no_kavling'    => $no,
                'has_konsumen'  => $hasKonsumen,
                'nama_konsumen' => $hasKonsumen ? ($r['active_nama_konsumen'] ?: 'Terisi') : null,
            ];
        }

        return $options;
    }

    /**
     * Mengambil riwayat catatan sales (calon konsumen) yang terkait dengan kavling atau MKDT tertentu.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getSalesNotesByKavlingAndMkdt(int $idKavling, ?int $idMkdt = null): array
    {
        if (($idKavling <= 0 && ($idMkdt === null || $idMkdt <= 0)) || ! $this->hasTables()) {
            return [];
        }

        $builder = $this->db->table('calon_konsumen_catatan_log ccl')
            ->select("
                ccl.id,
                ccl.id_calon_konsumen,
                ck.nama_konsumen,
                ck.status,
                ck.sumber_sales,
                COALESCE(NULLIF(s.nama, ''), NULLIF(ck.nama_sales, ''), '-') AS nama_sales,
                ck.keterangan_sales,
                ccl.catatan,
                COALESCE(NULLIF(kr.nama_karyawan, ''), NULLIF(u.name, ''), u.username, 'User') AS add_by_name,
                ccl.created_at
            ", false)
            ->join('calon_konsumen ck', 'ck.id = ccl.id_calon_konsumen')
            ->join('sales s', 's.id = ck.id_sales', 'left')
            ->join('users u', 'u.id = ccl.add_by', 'left')
            ->join('karyawan kr', 'kr.id_user = u.id', 'left')
            ->where('ck.deleted_at IS NULL', null, false);

        $builder->groupStart();
        if ($idKavling > 0) {
            $builder->orWhere('ccl.id_kavling', $idKavling);
            $builder->orWhere('ck.id_kavling', $idKavling);
        }
        if ($idMkdt !== null && $idMkdt > 0) {
            $builder->orWhere('ck.id_mkdt_terkait', $idMkdt);
        }
        $builder->groupEnd();

        return $builder
            ->orderBy('ccl.created_at', 'DESC')
            ->orderBy('ccl.id', 'DESC')
            ->limit(100)
            ->get()
            ->getResultArray();
    }
}
