<?php

namespace App\Repositories\Mkdt;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Database\BaseBuilder;

class PosisiKonsumenRepository
{
    protected $db;
    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? \Config\Database::connect();
    }

    public function updateHargaNetAjb(int $idMkdt, float $hargaNetAjb): bool
    {
        if ($idMkdt <= 0) {
            return false;
        }

        return (bool) $this->db->table('mkdt')
            ->where('id_mkdt', $idMkdt)
            ->update(['harga_net_ajb' => $hargaNetAjb]);
    }
    public function getBaseQuery($status = "Booking")
    {
        $hasTipeManual  = $this->db->tableExists('kavling') && $this->db->fieldExists('tipe_manual', 'kavling');
        $hasNamaCluster = $this->db->tableExists('cluster') && $this->db->fieldExists('nama_cluster', 'cluster');

        //pembagian um, adm, bb itu masih per field table, seharusnya di ubah ke dinamis agar sesuai dengan summary table
        //per tnalggal 29 des 2025, untuk sementara sbum di jadikan diskon uang muka(perlu konfirmasi ke mkdt/keuangan)
        //st jalan adalah status listrik
        $builder = $this->db->table('mkdt')
            ->select('
            "" as action,
            kavling.id_kavling,
            jalan.nama_jalan,
            kavling.no_kavling,
            hargajual.id_tipe,
            konsumen.nama_konsumen,
            konsumen.kode_referal,
            konsumen.sales,
            mkdt.booking_tgl,
            mkdt.wawancara_tgl,
            mkdt.akad_tgl,
            mkdt.is_kpr,
            list_bank.bank as bank,
            mkdt.keterangan,
            mkdt.sp3k_tgl,
            mkdt.sp3k_tgl_exp,
            "" as sikasep,
            "" as tunai,
            GREATEST(COALESCE(mkdt.harga_uang_muka, 0) - COALESCE(mkdt.harga_diskon_uang_muka, 0) - COALESCE(mkdt.harga_sbum, 0), 0) as um,
            COALESCE(mkdt.harga_administrasi, 0) as adm,
            (COALESCE(mkdt.harga_bphtb, 0) + COALESCE(mkdt.harga_biaya_proses, 0) + COALESCE(mkdt.harga_ppn, 0)
                + COALESCE(mkdt.harga_penambahan, 0) + COALESCE(mkdt.harga_penambahan_tanah, 0)
                + CASE WHEN COALESCE(mkdt.harga_kpr_acc, 0) > 0
                    THEN GREATEST(COALESCE(mkdt.harga_kpr, 0) - COALESCE(mkdt.harga_kpr_acc, 0), 0)
                    ELSE 0 END) as bb,
            produksi.progres_bangunan,
            produksi.lpa,
            produksi.st_jalan as st_listrik,
            "" as st_jalan,
            legal.sertifikat_split_no_hgb,
            legal.sertifikat_split_nib,
            legal.pbg_no,
            legal.pbb_pecah_nop,
            "" as sikumbang,
            mkdt.keterangan_status,
            mkdt.akad,
            mkdt.akad_indent,
            mkdt.akad_indent_tgl,
            COALESCE(mps.total_um, 0) as total_um,
            COALESCE(mps.total_adm, 0) as total_adm,
            COALESCE(mps.total_bb, 0) as total_bb,
            (COALESCE(mkdt.harga_uang_muka, 0) - COALESCE(mkdt.harga_diskon_uang_muka, 0) - COALESCE(mkdt.harga_sbum, 0)) as um_raw,

            mkdt.id_mkdt,

            tipe.lb,
            tipe.lt,
            tipe.tipe_rumah,
            tipe.no_tipe_rumah,
            kavling.id_produksi,
            kavling.id_legal,
            kavling.id_keuangan,
            kavling.id_jalan,
            jalan.id_cluster,
            hargajual.id as id_hargajual,
            hargajual.hargajual as harga_akhir,

            a.username as uadd_by,
            b.username as uedit_by,
            produksi.lpa_tanggal,
            proyek.id_proyek,
            proyek.nama_proyek,
            mkdt.status_mkdt
            ')
            ->select($hasTipeManual ? 'kavling.tipe_manual' : 'NULL as tipe_manual', false)
            ->select($hasNamaCluster ? 'cluster.nama_cluster' : "'' as nama_cluster", false)
            ->join('kavling', "kavling.id_mkdt = mkdt.id_mkdt")
            ->join('hargajual', "mkdt.id_hargajual = hargajual.id")
            ->join('list_bank', 'list_bank.id = mkdt.id_bank', 'left')
            ->join('produksi', "kavling.id_produksi = produksi.id_produksi", 'left')
            ->join('tipe', "tipe.id_tipe = kavling.id_tipe", 'left')
            ->join('konsumen', "konsumen.id_konsumen = mkdt.id_konsumen", 'left')
            ->join('legal', "kavling.id_legal = legal.id_legal", 'left')
            ->join('jalan', "jalan.id_jalan = kavling.id_jalan", 'left')
            ->join('cluster', "jalan.id_cluster = cluster.id_cluster", 'left')
            ->join('proyek', "proyek.id_proyek = cluster.id_proyek", 'left')
            ->join('users a', "a.id = mkdt.add_by", 'left')
            ->join('users b', "b.id = mkdt.edit_by", 'left')
            ->join('mkdt_payment_summary mps', "mps.id_mkdt = mkdt.id_mkdt", 'left');

        if ($status !== null && $status !== '') {
            $builder->where('mkdt.status_mkdt', $status);
        }

        if ($this->db->tableExists('kavling') && $this->db->fieldExists('is_selesai_backfill', 'kavling')) {
            $builder->where('COALESCE(kavling.is_selesai_backfill, 0) =', 0, false);
        }

        $builder->orderBy('jalan.nama_jalan', 'ASC')
            ->orderBy('ABS(kavling.no_kavling)', 'ASC');

        return $builder;
    }
    public function getQueryBatal()
    {
        $hasTipeManual  = $this->db->tableExists('kavling') && $this->db->fieldExists('tipe_manual', 'kavling');
        $hasNamaCluster = $this->db->tableExists('cluster') && $this->db->fieldExists('nama_cluster', 'cluster');

        return $this->db->table('mkdt')
            ->select("
            jalan.nama_jalan,
            kavling.no_kavling,
            tipe.tipe_rumah,
            mkdt.keterangan_batal,
            '' as tanggal_batal,
            mkdt.perlu_refund,
            konsumen.nama_konsumen,
            mkdt.booking_tgl,
            mkdt.is_kpr,
            '' as total_tagihan,
            '' as sudah_bayar,
            '' as sisa_tagihan,

            '' as action,
            kavling.id_kavling,

            GREATEST(COALESCE(mkdt.harga_uang_muka, 0) - COALESCE(mkdt.harga_diskon_uang_muka, 0) - COALESCE(mkdt.harga_sbum, 0), 0) as um,
            (COALESCE(mkdt.harga_uang_muka, 0) - COALESCE(mkdt.harga_diskon_uang_muka, 0) - COALESCE(mkdt.harga_sbum, 0)) as um_raw,
            COALESCE(mkdt.harga_administrasi, 0) as adm,
            (COALESCE(mkdt.harga_bphtb, 0) + COALESCE(mkdt.harga_biaya_proses, 0) + COALESCE(mkdt.harga_ppn, 0)
                + COALESCE(mkdt.harga_penambahan, 0) + COALESCE(mkdt.harga_penambahan_tanah, 0)
                + CASE WHEN COALESCE(mkdt.harga_kpr_acc, 0) > 0
                    THEN GREATEST(COALESCE(mkdt.harga_kpr, 0) - COALESCE(mkdt.harga_kpr_acc, 0), 0)
                    ELSE 0 END) as bb,

            COALESCE(mps.total_um, 0) as total_um,
            COALESCE(mps.total_adm, 0) as total_adm,
            COALESCE(mps.total_bb, 0) as total_bb,

            mkdt.id_mkdt
            ")
            ->select("COALESCE(CASE WHEN mkdt.mkdt_batal_tgl IS NOT NULL AND mkdt.mkdt_batal_tgl > '1970-01-01' THEN mkdt.mkdt_batal_tgl END, CASE WHEN mkdt.keuangan_batal_tgl IS NOT NULL AND mkdt.keuangan_batal_tgl > '1970-01-01' THEN mkdt.keuangan_batal_tgl END) as mkdt_batal_tgl", false)
            ->select("
            tipe.no_tipe_rumah,
            kavling.id_produksi,
            kavling.id_legal,
            kavling.id_keuangan,
            kavling.id_jalan,
            jalan.id_cluster,
            hargajual.id as id_hargajual,
            hargajual.id_tipe,
            hargajual.hargajual as harga_akhir,

            a.username as uadd_by,
            b.username as uedit_by,
            COALESCE(user_batal.username, user_batal_keu.username) as nama_pembatal,
            produksi.lpa_tanggal,
            proyek.nama_proyek,
            mkdt.no_nup
            ")
            ->select('COALESCE(NULLIF(mkdt.id_proyek, 0), cluster.id_proyek) as id_proyek', false)
            ->select('COALESCE(mkdt.booking_fee, 0) as booking_fee', false)
            ->select('COALESCE(mps.total_booking, 0) as total_booking', false)
            ->select("CASE WHEN (mkdt.id_kavling IS NULL OR mkdt.id_kavling = 0) THEN 'NUP' ELSE 'Kavling' END as jenis_batal", false)
            ->select('mkdt.status_mkdt')
            ->select($hasTipeManual ? 'kavling.tipe_manual' : 'NULL as tipe_manual', false)
            ->select($hasNamaCluster ? 'cluster.nama_cluster' : "'' as nama_cluster", false)
            ->join('kavling', "kavling.id_kavling = mkdt.id_kavling", 'left')
            ->join('hargajual', "mkdt.id_hargajual = hargajual.id", 'left')
            ->join('produksi', "kavling.id_produksi = produksi.id_produksi", 'left')
            ->join('tipe', "tipe.id_tipe = kavling.id_tipe", 'left')
            ->join('konsumen', "konsumen.id_konsumen = mkdt.id_konsumen", 'left')
            ->join('jalan', "jalan.id_jalan = kavling.id_jalan", 'left')
            ->join('cluster', "jalan.id_cluster = cluster.id_cluster", 'left')
            ->join('proyek', "proyek.id_proyek = COALESCE(NULLIF(mkdt.id_proyek, 0), cluster.id_proyek)", 'left')
            ->join('users a', "a.id = mkdt.add_by", 'left')
            ->join('users b', "b.id = mkdt.edit_by", 'left')
            ->join('users user_batal', "user_batal.id = mkdt.mkdt_batal_oleh", 'left')
            ->join('users user_batal_keu', "user_batal_keu.id = mkdt.keuangan_batal_oleh", 'left')
            ->join('mkdt_payment_summary mps', "mps.id_mkdt = mkdt.id_mkdt", 'left')
            ->groupStart()
                ->where('mkdt.status_mkdt', 'Batal')
                ->orWhere('COALESCE(mkdt.is_batal, 0) =', 1, false)
            ->groupEnd();
    }

    function getRiwayatExport($id_proyek, $status)
    {
        if ($id_proyek == null) {
            return $this->db->table('riwayat_export_poskon r')
                ->select('r.*, p.nama_proyek, u.username as export_by')
                ->join('proyek p', 'p.id_proyek = r.id_proyek', 'left')
                ->join('users u', 'u.id = r.export_by', 'left')
                ->orderBy('r.export_tgl', 'desc')
                ->where('r.status', $status)
                ->limit(20)
                ->get()
                ->getResult();
        }
        return $this->db->table('riwayat_export_poskon r')
            ->select('r.*, p.nama_proyek, u.username as export_by')
            ->join('proyek p', 'p.id_proyek = r.id_proyek', 'left')
            ->join('users u', 'u.id = r.export_by', 'left')
            ->where('r.id_proyek', $id_proyek)
            ->where('r.status', $status)
            ->orderBy('r.export_tgl', 'desc')
            ->limit(20)
            ->get()
            ->getResult();
    }

    function insertRiwayatExport($data)
    {
        return $this->db->table('riwayat_export_poskon')->insert($data);
    }

    public function getFirstProyek(): ?object
    {
        $row = $this->db->table('proyek')
            ->orderBy('id_proyek', 'ASC')
            ->limit(1)
            ->get()
            ->getRow();

        return $row ?: null;
    }

    public function getProyekById(int $idProyek): ?object
    {
        if ($idProyek <= 0) {
            return null;
        }

        $row = $this->db->table('proyek')
            ->where('id_proyek', $idProyek)
            ->get()
            ->getRow();

        return $row ?: null;
    }

    /**
     * @return array<int, object>
     */
    public function getClustersByProyek(int $idProyek): array
    {
        if ($idProyek <= 0 || !$this->db->tableExists('cluster')) {
            return [];
        }

        return $this->db->table('cluster')
            ->select('id_cluster, id_proyek, nama_cluster')
            ->where('id_proyek', $idProyek)
            ->orderBy('nama_cluster', 'ASC')
            ->orderBy('id_cluster', 'ASC')
            ->get()
            ->getResult();
    }

    /**
     * @return array<int, object>
     */
    public function getJalansByProyek(int $idProyek): array
    {
        if ($idProyek <= 0 || !$this->db->tableExists('jalan') || !$this->db->tableExists('cluster')) {
            return [];
        }

        return $this->db->table('jalan')
            ->select('jalan.id_jalan, jalan.id_cluster, jalan.nama_jalan, cluster.nama_cluster')
            ->join('cluster', 'cluster.id_cluster = jalan.id_cluster')
            ->where('cluster.id_proyek', $idProyek)
            ->orderBy('jalan.nama_jalan', 'ASC')
            ->orderBy('jalan.id_jalan', 'ASC')
            ->get()
            ->getResult();
    }

    /**
     * @return array<int, object>
     */
    public function getPphList(): array
    {
        return $this->db->table('pph')
            ->where('deleted_at', null)
            ->get()
            ->getResult();
    }

    /**
     * @return array<int, object>
     */
    public function getPpnList(): array
    {
        return $this->db->table('ppn')
            ->where('deleted_at', null)
            ->get()
            ->getResult();
    }

    /**
     * @return array<int, object>
     */
    public function getLiKeu(): array
    {
        return $this->db->table('keuangan_item_list')
            ->select('*')
            ->where('deleted_at', null)
            ->orderBy('id_keuangan_item_list', 'ASC')
            ->get()
            ->getResult();
    }

    /**
     * Struktur key/kolom map `config_shape` identik dengan PosisiKonsumen::getConfigShapeMap().
     *
     * @return array<string, array<string, mixed>>
     */
    public function getConfigShapeMap(): array
    {
        $map  = [];
        $rows = $this->db->table('config_shape')->get()->getResult();

        foreach ($rows as $row) {
            if (!isset($row->config_name)) {
                continue;
            }
            $map[$row->config_name] = [
                'fill'        => $row->fill ?? null,
                'stroke'      => $row->stroke ?? null,
                'strokeWidth' => $row->strokeWidth ?? null,
                'dashed'      => $row->dashed ?? null,
                'keterangan'  => $row->keterangan ?? null,
            ];
        }

        return $map;
    }

    /**
     * @return array<int, object>
     */
    public function getHakAksesByUser(int $userId, ?string $namaHak = null): array
    {
        if ($userId <= 0) {
            return [];
        }

        $builder = $this->db->table('hak_akses')
            ->like('id_users', (string) $userId);

        if ($namaHak !== null && $namaHak !== '') {
            $builder->like('nama_hak', ';' . $namaHak . ';');
        }

        return $builder->get()->getResult();
    }

    public function normalizeStatusKavling(?string $statusKavling): string
    {
        $value = strtolower(trim((string) $statusKavling));
        if ($value === 'booking') {
            return 'aktif';
        }

        return in_array($value, ['semua', 'aktif', 'indent', 'akad', 'ajb_indent'], true)
            ? $value
            : 'aktif';
    }

    public function applyStatusKavlingFilter(BaseBuilder $builder, string $statusKavling): void
    {
        $normalized = $this->normalizeStatusKavling($statusKavling);

        switch ($normalized) {
            case 'semua':
                $builder->whereIn('mkdt.status_mkdt', ['Booking', 'Akad']);
                break;

            case 'aktif':
                $builder->whereIn('mkdt.status_mkdt', ['Booking', 'Akad'])
                    ->where('COALESCE(mkdt.akad, 0) =', 0, false)
                    ->where('COALESCE(mkdt.akad_indent, 0) =', 0, false);
                break;

            case 'indent':
                $builder->whereIn('mkdt.status_mkdt', ['Booking', 'Akad'])
                    ->where('COALESCE(mkdt.akad, 0) =', 0, false)
                    ->where('COALESCE(mkdt.akad_indent, 0) =', 1, false);
                break;

            case 'akad':
                $builder->whereIn('mkdt.status_mkdt', ['Booking', 'Akad'])
                    ->where('COALESCE(mkdt.akad, 0) =', 1, false);
                break;

            case 'ajb_indent':
                $builder->whereIn('mkdt.status_mkdt', ['Booking', 'Akad'])
                    ->where('COALESCE(mkdt.akad_indent, 0) =', 1, false);
                break;
        }
    }

    /**
     * Raw DataTables query untuk posisi konsumen aktif/akad (?format=raw).
     *
     * @param array<string, mixed> $params
     * @return array{recordsTotal: int, recordsFiltered: int, rows: array<int, object>, start: int, page: int, per_page: int}
     */
    public function getRawDataTables(array $params, ?string $status = null): array
    {
        $hasExplicitStatusKavling = isset($params['status_kavling'])
            && is_scalar($params['status_kavling'])
            && trim((string) $params['status_kavling']) !== '';
        $hasLegacyAkadParams = (isset($params['akad']) && $params['akad'] !== '' && $params['akad'] !== null)
            || (isset($params['akad_indent']) && $params['akad_indent'] !== '' && $params['akad_indent'] !== null);
        $isLegacyAkadRoute = !$hasExplicitStatusKavling
            && $status !== null
            && strtolower(trim($status)) === 'akad';

        $useStatusKavlingFilter = $hasExplicitStatusKavling || (!$isLegacyAkadRoute && !$hasLegacyAkadParams);
        $baseStatus             = $useStatusKavlingFilter ? null : $this->resolveBaseStatus($status);
        $search                 = $this->extractSearchValue($params);
        $pagination             = $this->resolvePagination($params);
        $start                  = $pagination['start'];
        $length                 = $pagination['length'];

        $totalBuilder = $this->getBaseQuery($baseStatus);
        $this->applyBaseFilters($totalBuilder, $params, $useStatusKavlingFilter);
        $recordsTotal = (int) $totalBuilder->countAllResults();

        $filteredBuilder = $this->getBaseQuery($baseStatus);
        $this->applyBaseFilters($filteredBuilder, $params, $useStatusKavlingFilter);
        $this->applyBaseSearch($filteredBuilder, $search);
        $recordsFiltered = (int) $filteredBuilder->countAllResults();

        $dataBuilder = $this->getBaseQuery($baseStatus);
        $this->applyBaseFilters($dataBuilder, $params, $useStatusKavlingFilter);
        $this->applyBaseSearch($dataBuilder, $search);

        if ($length > 0) {
            $dataBuilder->limit($length, $start);
        } elseif ($start > 0) {
            $dataBuilder->offset($start);
        }

        return [
            'recordsTotal'    => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'rows'            => $dataBuilder->get()->getResult(),
            'start'           => $start,
            'page'            => $pagination['page'],
            'per_page'        => $pagination['per_page'] > 0
                ? $pagination['per_page']
                : ($recordsFiltered > 0 ? $recordsFiltered : 10),
        ];
    }

    /**
     * Raw DataTables query untuk posisi konsumen batal (?format=raw).
     *
     * @param array<string, mixed> $params
     * @return array{recordsTotal: int, recordsFiltered: int, rows: array<int, object>, start: int, page: int, per_page: int}
     */
    public function getRawDataTablesBatal(array $params): array
    {
        $search     = $this->extractSearchValue($params);
        $pagination = $this->resolvePagination($params);
        $start      = $pagination['start'];
        $length     = $pagination['length'];

        $totalBuilder = $this->getQueryBatal();
        $this->applyBatalFilters($totalBuilder, $params);
        $recordsTotal = (int) $totalBuilder->countAllResults();

        $filteredBuilder = $this->getQueryBatal();
        $this->applyBatalFilters($filteredBuilder, $params);
        $this->applyBatalSearch($filteredBuilder, $search);
        $recordsFiltered = (int) $filteredBuilder->countAllResults();

        $dataBuilder = $this->getQueryBatal();
        $this->applyBatalFilters($dataBuilder, $params);
        $this->applyBatalSearch($dataBuilder, $search);

        if ($length > 0) {
            $dataBuilder->limit($length, $start);
        } elseif ($start > 0) {
            $dataBuilder->offset($start);
        }

        return [
            'recordsTotal'    => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'rows'            => $dataBuilder->get()->getResult(),
            'start'           => $start,
            'page'            => $pagination['page'],
            'per_page'        => $pagination['per_page'] > 0
                ? $pagination['per_page']
                : ($recordsFiltered > 0 ? $recordsFiltered : 10),
        ];
    }

    /**
     * @param array<string, mixed> $params
     * @return array{start: int, length: int, page: int, per_page: int}
     */
    private function resolvePagination(array $params): array
    {
        $hasPage    = isset($params['page']) && $params['page'] !== '' && is_numeric($params['page']);
        $hasPerPage = isset($params['per_page']) && $params['per_page'] !== '' && is_numeric($params['per_page']);

        if ($hasPerPage) {
            $perPage = max(1, min(200, (int) $params['per_page']));
        } elseif (isset($params['length']) && $params['length'] !== '' && is_numeric($params['length'])) {
            $perPage = (int) $params['length'];
        } else {
            $perPage = 10;
        }

        if ($hasPage) {
            $page  = max(1, (int) $params['page']);
            $limit = $perPage > 0 ? $perPage : 10;

            return [
                'start'    => ($page - 1) * $limit,
                'length'   => $limit,
                'page'     => $page,
                'per_page' => $limit,
            ];
        }

        $start = max(0, (int) ($params['start'] ?? 0));
        if ($perPage > 0) {
            return [
                'start'    => $start,
                'length'   => $perPage,
                'page'     => (int) floor($start / $perPage) + 1,
                'per_page' => $perPage,
            ];
        }

        return [
            'start'    => $start,
            'length'   => $perPage,
            'page'     => 1,
            'per_page' => 0,
        ];
    }

    private function resolveBaseStatus(?string $status): string
    {
        if ($status === null || trim($status) === '' || strtolower(trim($status)) === 'aktif') {
            return 'Booking';
        }
        if (strtolower(trim($status)) === 'akad') {
            return 'Akad';
        }

        return trim($status);
    }

    /**
     * @param array<string, mixed> $params
     */
    private function extractSearchValue(array $params): string
    {
        if (isset($params['search']) && is_array($params['search'])) {
            return trim((string) ($params['search']['value'] ?? ''));
        }
        if (isset($params['search'])) {
            return trim((string) $params['search']);
        }

        return '';
    }

    /**
     * @param array<string, mixed> $params
     */
    public function applyBaseFilters(BaseBuilder $builder, array $params, bool $applyDefaultStatusKavling = true): void
    {
        if (!empty($params['id_proyek'])) {
            $builder->where('proyek.id_proyek', $params['id_proyek']);
        }
        if (!empty($params['id_cluster'])) {
            $builder->where('cluster.id_cluster', $params['id_cluster']);
        }
        if (!empty($params['id_jalan'])) {
            $builder->where('jalan.id_jalan', $params['id_jalan']);
        }

        if (isset($params['sp3k']) && $params['sp3k'] !== '' && $params['sp3k'] !== null) {
            $builder->where('mkdt.sp3k', $params['sp3k']);
        }
        if (isset($params['wawancara']) && $params['wawancara'] !== '' && $params['wawancara'] !== null) {
            $builder->where('mkdt.wawancara', $params['wawancara']);
        }

        $hasExplicitStatusKavling = isset($params['status_kavling'])
            && is_scalar($params['status_kavling'])
            && trim((string) $params['status_kavling']) !== '';
        $hasLegacyAkadParams = (isset($params['akad']) && $params['akad'] !== '' && $params['akad'] !== null)
            || (isset($params['akad_indent']) && $params['akad_indent'] !== '' && $params['akad_indent'] !== null);

        if ($hasExplicitStatusKavling || ($applyDefaultStatusKavling && !$hasLegacyAkadParams)) {
            $statusKavling = $this->normalizeStatusKavling(
                $hasExplicitStatusKavling ? (string) $params['status_kavling'] : null
            );
            $this->applyStatusKavlingFilter($builder, $statusKavling);
        } else {
            if (isset($params['akad']) && $params['akad'] !== '' && $params['akad'] !== null) {
                $builder->where('mkdt.akad', $params['akad']);
            }
            if (isset($params['akad_indent']) && $params['akad_indent'] !== '' && $params['akad_indent'] !== null) {
                $builder->where('mkdt.akad_indent', $params['akad_indent']);
                if ((int) $params['akad_indent'] === 1 && (!isset($params['akad']) || $params['akad'] === '' || $params['akad'] === null)) {
                    $builder->where('mkdt.akad', 0);
                }
            }
        }

        $bulan = $params['bulan'] ?? '';
        $tahun = $params['tahun'] ?? '';
        if ($bulan !== '' || $tahun !== '') {
            $bulanField = $params['bulan_field'] ?? '';
            if ($bulanField === 'akad') {
                $col = 'mkdt.akad_tgl';
            } elseif ($bulanField === 'indent') {
                $col = 'mkdt.akad_indent_tgl';
            } else {
                $col = 'mkdt.booking_tgl';
            }

            if ($bulan !== '' && $bulan !== null) {
                $builder->where("MONTH($col)", $bulan);
            }
            if ($tahun !== '' && $tahun !== null) {
                $builder->where("YEAR($col)", $tahun);
            }
        }
    }

    public function applyBaseSearch(BaseBuilder $builder, string $search): void
    {
        if ($search === '') {
            return;
        }

        $searchableColumns = [
            'kavling.id_kavling',
            'jalan.nama_jalan',
            'kavling.no_kavling',
            'hargajual.id_tipe',
            'tipe.tipe_rumah',
            'konsumen.nama_konsumen',
            'konsumen.kode_referal',
            'konsumen.sales',
            'mkdt.booking_tgl',
            'mkdt.wawancara_tgl',
            'mkdt.akad_tgl',
            'mkdt.akad_indent_tgl',
            'mkdt.is_kpr',
            'list_bank.bank',
            'mkdt.keterangan',
            'mkdt.sp3k_tgl',
            'mkdt.sp3k_tgl_exp',
            'produksi.progres_bangunan',
            'produksi.lpa',
            'produksi.st_jalan',
            'legal.sertifikat_split_no_hgb',
            'legal.sertifikat_split_nib',
            'legal.pbg_no',
            'legal.pbb_pecah_nop',
            'mkdt.keterangan_status',
        ];

        if ($this->db->tableExists('kavling') && $this->db->fieldExists('tipe_manual', 'kavling')) {
            $searchableColumns[] = 'kavling.tipe_manual';
        }
        if ($this->db->tableExists('cluster') && $this->db->fieldExists('nama_cluster', 'cluster')) {
            $searchableColumns[] = 'cluster.nama_cluster';
        }

        $builder->groupStart();
        foreach ($searchableColumns as $index => $column) {
            if ($index === 0) {
                $builder->like($column, $search);
            } else {
                $builder->orLike($column, $search);
            }
        }
        $builder->groupEnd();
    }

    /**
     * @param array<string, mixed> $params
     */
    public function applyBatalFilters(BaseBuilder $builder, array $params): void
    {
        if (!empty($params['id_proyek'])) {
            $builder->where('COALESCE(NULLIF(mkdt.id_proyek, 0), cluster.id_proyek) =', (int) $params['id_proyek'], false);
        }
        if (!empty($params['id_cluster'])) {
            $builder->where('cluster.id_cluster', $params['id_cluster']);
        }
        if (!empty($params['id_jalan'])) {
            $builder->where('jalan.id_jalan', $params['id_jalan']);
        }

        $jenisBatal = strtolower(trim((string) ($params['jenis_batal'] ?? '')));
        if ($jenisBatal === 'nup') {
            $builder->groupStart()
                ->where('mkdt.id_kavling IS NULL', null, false)
                ->orWhere('mkdt.id_kavling', 0)
                ->groupEnd();
        } elseif ($jenisBatal === 'kavling') {
            $builder->where('mkdt.id_kavling IS NOT NULL', null, false)
                ->where('mkdt.id_kavling >', 0);
        }

        if (isset($params['status_refund']) && $params['status_refund'] !== '' && $params['status_refund'] !== null) {
            $refundVal = strtolower(trim((string) $params['status_refund']));
            if ($refundVal === '1' || $refundVal === 'ya' || $refundVal === 'perlu') {
                $builder->where('COALESCE(mkdt.perlu_refund, 0) =', 1, false);
            } elseif ($refundVal === '0' || $refundVal === 'tidak') {
                $builder->where('COALESCE(mkdt.perlu_refund, 0) =', 0, false);
            }
        }

        if (!empty($params['periode_booking'])) {
            $dates = explode(' to ', (string) $params['periode_booking']);
            if (count($dates) === 2) {
                $builder->where('mkdt.booking_tgl >=', trim($dates[0]));
                $builder->where('mkdt.booking_tgl <=', trim($dates[1]));
            } elseif (count($dates) === 1 && trim($dates[0]) !== '') {
                $builder->where('mkdt.booking_tgl', trim($dates[0]));
            }
        }

        if (!empty($params['periode_batal'])) {
            $batalDateExpr = "COALESCE(CASE WHEN mkdt.mkdt_batal_tgl IS NOT NULL AND mkdt.mkdt_batal_tgl > '1970-01-01' THEN DATE(mkdt.mkdt_batal_tgl) END, CASE WHEN mkdt.keuangan_batal_tgl IS NOT NULL AND mkdt.keuangan_batal_tgl > '1970-01-01' THEN DATE(mkdt.keuangan_batal_tgl) END)";
            $dates = explode(' to ', (string) $params['periode_batal']);
            if (count($dates) === 2) {
                $startDate = $this->db->escape(trim($dates[0]));
                $endDate   = $this->db->escape(trim($dates[1]));
                $builder->where("{$batalDateExpr} >= {$startDate}", null, false);
                $builder->where("{$batalDateExpr} <= {$endDate}", null, false);
            } elseif (count($dates) === 1 && trim($dates[0]) !== '') {
                $singleDate = $this->db->escape(trim($dates[0]));
                $builder->where("{$batalDateExpr} = {$singleDate}", null, false);
            }
        }
    }

    public function applyBatalSearch(BaseBuilder $builder, string $search): void
    {
        if ($search === '') {
            return;
        }

        $searchableColumns = [
            'jalan.nama_jalan',
            'kavling.no_kavling',
            'mkdt.no_nup',
            'tipe.tipe_rumah',
            'mkdt.keterangan_batal',
            'konsumen.nama_konsumen',
            'mkdt.booking_tgl',
            'mkdt.is_kpr',
        ];

        if ($this->db->tableExists('kavling') && $this->db->fieldExists('tipe_manual', 'kavling')) {
            $searchableColumns[] = 'kavling.tipe_manual';
        }
        if ($this->db->tableExists('cluster') && $this->db->fieldExists('nama_cluster', 'cluster')) {
            $searchableColumns[] = 'cluster.nama_cluster';
        }

        $builder->groupStart();
        foreach ($searchableColumns as $index => $column) {
            if ($index === 0) {
                $builder->like($column, $search);
            } else {
                $builder->orLike($column, $search);
            }
        }
        $builder->groupEnd();
    }
}
