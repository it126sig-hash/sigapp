<?php

namespace App\Repositories\Pajak;

use App\Repositories\Keuangan\CashoutSourceRepository;
use CodeIgniter\Model;

class PajakRepository extends Model
{
    public const SOURCE_TYPE_PPH42 = 'pajak_pph42';
    public const SOURCE_TYPE_PPN   = 'pajak_ppn';

    protected $table = 'pajak';
    protected $primaryKey = 'id';
    protected $returnType = 'object';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'id_mkdt',
        'pph42_tarif',
        'pph42_nilai',
        'pph42_id_billing',
        'pph42_ntpn',
        'pph42_tgl_bayar',
        'pph42_keterangan',
        'ppn_tarif',
        'ppn_nilai',
        'ppn_id_billing',
        'ppn_ntpn',
        'ppn_tgl_bayar',
        'ppn_keterangan',
        'ppn_no_faktur',
        'add_by',
        'edit_by',
    ];
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';

    public function linkKavling(int $idKavling, int $idPajak): bool
    {
        return $this->db->table('kavling')
            ->where('id_kavling', $idKavling)
            ->update(['id_pajak' => $idPajak]);
    }

    public function updateTglBayarIfEmpty(int $idPajak, string $column, string $tanggalBayar, ?int $actorId = null): bool
    {
        if ($idPajak <= 0 || ! in_array($column, ['pph42_tgl_bayar', 'ppn_tgl_bayar'], true)) {
            return false;
        }

        $row = $this->db->table($this->table)
            ->select($column)
            ->where('id', $idPajak)
            ->get()
            ->getRow();

        if (! $row) {
            return false;
        }

        $current = trim((string) ($row->{$column} ?? ''));
        if ($current !== '' && $current !== '0000-00-00') {
            return false;
        }

        return (bool) $this->db->table($this->table)
            ->where('id', $idPajak)
            ->update([
                $column      => $tanggalBayar,
                'edit_by'    => ($actorId !== null && $actorId > 0) ? $actorId : null,
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
    }

    public function getPajakBundleByKavling(int $idKavling): array
    {
        $cfg = $this->resolveTipeMetadataConfig();

        $select = [
            'kavling.id_kavling',
            'kavling.id_mkdt AS kav_id_mkdt',
            'kavling.no_kavling',
            'jalan.id_jalan',
            'jalan.nama_jalan',
            'cluster.id_cluster',
            'cluster.nama_cluster',
            'proyek.id_proyek',
            'proyek.nama_proyek',
            't.tipe_rumah AS kav_tipe_rumah',
            't.no_tipe_rumah AS kav_no_tipe_rumah',
            $cfg['hasTipeManual'] ? 'kavling.tipe_manual AS kav_tipe_manual' : 'NULL AS kav_tipe_manual',
            ($cfg['hasHargaJual'] && $cfg['hasHjIdTipe']) ? 'thj.tipe_rumah AS hj_tipe_rumah' : 'NULL AS hj_tipe_rumah',
            ($cfg['hasHargaJual'] && $cfg['hasHjIdTipe']) ? 'thj.no_tipe_rumah AS hj_no_tipe_rumah' : 'NULL AS hj_no_tipe_rumah',
            ($cfg['hasHargaJual'] && $cfg['hasHjIdTipe']) ? 'hj.id_tipe AS hj_id_tipe' : 'NULL AS hj_id_tipe',
            'konsumen.nama_konsumen',
            'konsumen.npwp',
            'konsumen.alamat_konsumen',
            'konsumen.file_npwp',
            'konsumen.hp_konsumen',
            'legal.pbb_pecah_nop',
            'mkdt.harga_ppn',
            'mkdt.harga_jual_net',
            'mkdt.akad_tgl',
            'mkdt.is_subsidi',
            'pajak.*',
            'c.username as uadd_by',
            'd.username as uedit_by',
        ];

        $builder = $this->db->table('kavling')
            ->select(implode(', ', $select), false)
            ->join('jalan', 'jalan.id_jalan = kavling.id_jalan', 'left')
            ->join('cluster', 'cluster.id_cluster = jalan.id_cluster', 'left')
            ->join('proyek', 'proyek.id_proyek = cluster.id_proyek', 'left')
            ->join('tipe t', 't.id_tipe = kavling.id_tipe', 'left')
            ->join('mkdt', 'kavling.id_mkdt = mkdt.id_mkdt', 'left')
            ->join('konsumen', 'konsumen.id_konsumen = mkdt.id_konsumen', 'left')
            ->join('legal', 'legal.id_legal = kavling.id_legal', 'left')
            ->join('pajak', 'pajak.id = kavling.id_pajak', 'left')
            ->join('users as c', 'c.id = pajak.add_by', 'left')
            ->join('users as d', 'd.id = pajak.edit_by', 'left');

        if ($cfg['hasHargaJual']) {
            $hjJoinExpr = $cfg['hasHargaAkhir']
                ? 'hj.id = COALESCE(NULLIF(mkdt.id_hargajual, 0), NULLIF(kavling.harga_akhir, 0))'
                : 'hj.id = mkdt.id_hargajual';
            $builder->join('hargajual hj', $hjJoinExpr, 'left', false);
            if ($cfg['hasHjIdTipe']) {
                $builder->join('tipe thj', "CAST(thj.id_tipe AS {$cfg['charType']}) = TRIM(hj.id_tipe)", 'left', false);
            }
        }

        $row = $builder
            ->where('kavling.id_kavling', $idKavling)
            ->get()
            ->getRow(0);

        if ($row) {
            $kavId        = (int) ($row->id_kavling ?? $idKavling);
            $kavMkdt      = ! empty($row->kav_id_mkdt) && (int) $row->kav_id_mkdt > 0 ? (int) $row->kav_id_mkdt : null;
            $pajakMkdt    = ! empty($row->id_mkdt) && (int) $row->id_mkdt > 0 ? (int) $row->id_mkdt : null;
            $tipeFields   = $this->resolveTipeFields($row);

            $row->id_kavling    = $kavId;
            $row->id_mkdt       = $kavMkdt ?? $pajakMkdt;
            $row->id_proyek     = ! empty($row->id_proyek) && (int) $row->id_proyek > 0 ? (int) $row->id_proyek : null;
            $row->id_cluster    = ! empty($row->id_cluster) && (int) $row->id_cluster > 0 ? (int) $row->id_cluster : null;
            $row->id_jalan      = ! empty($row->id_jalan) && (int) $row->id_jalan > 0 ? (int) $row->id_jalan : null;
            $row->nama_proyek   = $this->nullableString($row->nama_proyek ?? null);
            $row->nama_cluster  = $this->nullableString($row->nama_cluster ?? null);
            $row->nama_jalan    = $this->nullableString($row->nama_jalan ?? null);
            $row->no_kavling    = $this->nullableString($row->no_kavling ?? null);
            $row->kavling_label = $this->formatKavlingLabel($kavId, $row->nama_jalan, $row->no_kavling);
            $row->tipe_rumah    = $tipeFields['tipe_rumah'];
            $row->no_tipe_rumah = $tipeFields['no_tipe_rumah'];
            $row->tipe_manual   = $tipeFields['tipe_manual'];
            $row->tipe_label    = $tipeFields['tipe_label'];

            unset(
                $row->kav_id_mkdt,
                $row->hj_tipe_rumah,
                $row->hj_no_tipe_rumah,
                $row->hj_id_tipe,
                $row->kav_tipe_rumah,
                $row->kav_no_tipe_rumah,
                $row->kav_tipe_manual
            );
        }

        return [
            'pajak'    => $row,
            'file_ajb' => $this->getLatestFilesByCategories($idKavling, [2, 6]),
            'file'     => $this->getLatestFilesByCategories($idKavling, [9, 10], 10),
            'file_ppn' => $this->getLatestFilesByCategories($idKavling, [11, 12, 13], 10),
        ];
    }

    public function getLatestFilesByCategories(int $idKavling, array $categories, ?int $idGroup = null): array
    {
        if (empty($categories)) {
            return [];
        }

        $parts = [];
        $bindings = [];
        $isSqlite = strtolower((string) ($this->db->DBDriver ?? '')) === 'sqlite3';

        foreach ($categories as $idx => $kategori) {
            if ($idGroup !== null) {
                $inner = 'SELECT
                    file_upload.*,
                    c.username as uupload_by
                    FROM `file_upload`
                    LEFT JOIN `users` AS c ON file_upload.upload_by = c.id
                    WHERE `id_kavling` = ?
                    AND `id_group` = ?
                    AND `kategori` = ?
                    ORDER BY `upload_at` DESC
                    LIMIT 1';
                $bindings[] = $idKavling;
                $bindings[] = $idGroup;
                $bindings[] = (int) $kategori;
            } else {
                $inner = 'SELECT
                    file_upload.*,
                    c.username as uupload_by
                    FROM `file_upload`
                    LEFT JOIN `users` AS c ON file_upload.upload_by = c.id
                    WHERE `id_kavling` = ?
                    AND `kategori` = ?
                    ORDER BY `upload_at` DESC
                    LIMIT 1';
                $bindings[] = $idKavling;
                $bindings[] = (int) $kategori;
            }

            $parts[] = $isSqlite ? "SELECT * FROM ({$inner}) AS sub_{$idx}" : "({$inner})";
        }

        $sql = implode("\nUNION ALL\n", $parts);

        return $this->db->query($sql, $bindings)->getResult();
    }

    public function insertFileUpload(array $data): int
    {
        $this->db->table('file_upload')->insert($data);

        return (int) $this->db->insertID();
    }

    public function getTarifPph(): array
    {
        if (! $this->db->tableExists('pph')) {
            return [];
        }

        return $this->db->table('pph')
            ->where('deleted_at', null)
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function getTarifPpn(): array
    {
        if (! $this->db->tableExists('ppn')) {
            return [];
        }

        return $this->db->table('ppn')
            ->where('deleted_at', null)
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function getProyekList(): array
    {
        if (! $this->db->tableExists('proyek')) {
            return [];
        }

        $rows = $this->db->table('proyek')
            ->select('id_proyek, nama_proyek, kode_keuangan')
            ->where('deleted_at', null)
            ->orderBy('order_by', 'ASC')
            ->orderBy('id_proyek', 'ASC')
            ->get()
            ->getResultArray();

        return array_map(static fn (array $r): array => [
            'id_proyek'     => (int) $r['id_proyek'],
            'nama_proyek'   => (string) ($r['nama_proyek'] ?? ''),
            'kode_keuangan' => (string) ($r['kode_keuangan'] ?? ''),
        ], $rows);
    }

    public function getClustersByProyek(int $proyekId): array
    {
        if ($proyekId <= 0 || ! $this->db->tableExists('cluster')) {
            return [];
        }

        $rows = $this->db->table('cluster')
            ->select('id_cluster, nama_cluster, id_proyek')
            ->where('id_proyek', $proyekId)
            ->where('deleted_at', null)
            ->orderBy('nama_cluster', 'ASC')
            ->get()
            ->getResultArray();

        return array_map(static fn (array $r): array => [
            'id_cluster'   => (int) $r['id_cluster'],
            'nama_cluster' => (string) ($r['nama_cluster'] ?? ''),
            'id_proyek'    => (int) $r['id_proyek'],
        ], $rows);
    }

    public function getJalanByCluster(int $clusterId): array
    {
        if ($clusterId <= 0 || ! $this->db->tableExists('jalan')) {
            return [];
        }

        $rows = $this->db->table('jalan')
            ->select('id_jalan, id_cluster, nama_jalan')
            ->where('id_cluster', $clusterId)
            ->where('deleted_at', null)
            ->orderBy('nama_jalan', 'ASC')
            ->get()
            ->getResultArray();

        return array_map(static fn (array $r): array => [
            'id_jalan'   => (int) $r['id_jalan'],
            'id_cluster' => (int) $r['id_cluster'],
            'nama_jalan' => (string) ($r['nama_jalan'] ?? ''),
        ], $rows);
    }

    public function getJalanByProyek(int $proyekId): array
    {
        if ($proyekId <= 0 || ! $this->db->tableExists('jalan') || ! $this->db->tableExists('cluster')) {
            return [];
        }

        $rows = $this->db->table('jalan j')
            ->select('j.id_jalan, j.id_cluster, j.nama_jalan')
            ->join('cluster cl', 'cl.id_cluster = j.id_cluster')
            ->where('cl.id_proyek', $proyekId)
            ->where('cl.deleted_at', null)
            ->where('j.deleted_at', null)
            ->orderBy('j.nama_jalan', 'ASC')
            ->get()
            ->getResultArray();

        return array_map(static fn (array $r): array => [
            'id_jalan'   => (int) $r['id_jalan'],
            'id_cluster' => (int) $r['id_cluster'],
            'nama_jalan' => (string) ($r['nama_jalan'] ?? ''),
        ], $rows);
    }

    /**
     * Ambil item default Pajak (`PPh Final 4(2)` & `PPN`) dari tabel `list_cashout`.
     *
     * @return array{
     *   pph42: ?array{id: int, item: string},
     *   ppn: ?array{id: int, item: string},
     *   items: array<int, array{id: int, item: string}>
     * }
     */
    public function getDefaultPajakCashoutItems(): array
    {
        if (! $this->db->tableExists('list_cashout')) {
            return ['pph42' => null, 'ppn' => null, 'items' => []];
        }

        $rows = $this->db->table('list_cashout')
            ->select('id, item')
            ->where('deleted_at', null)
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        $pph42 = null;
        $ppn   = null;
        $items = [];

        foreach ($rows as $r) {
            $id   = (int) ($r['id'] ?? 0);
            $item = trim((string) ($r['item'] ?? ''));
            if ($id <= 0 || $item === '') {
                continue;
            }

            $lower = strtolower($item);
            if ($lower === 'pph final 4(2)' && $pph42 === null) {
                $pph42 = ['id' => $id, 'item' => $item];
            } elseif ($lower === 'ppn' && $ppn === null) {
                $ppn = ['id' => $id, 'item' => $item];
            }

            if (str_contains($lower, 'pph') || str_contains($lower, 'ppn') || str_contains($lower, 'pajak')) {
                $items[] = ['id' => $id, 'item' => $item];
            }
        }

        return [
            'pph42' => $pph42,
            'ppn'   => $ppn,
            'items' => $items,
        ];
    }

    public function getPajakWithKavlingById(int $idPajak): ?object
    {
        if ($idPajak <= 0) {
            return null;
        }

        $row = $this->db->table('pajak p')
            ->select([
                'p.*',
                'k.id_kavling',
                'k.no_kavling',
                'j.id_jalan',
                'j.nama_jalan',
                'cl.id_cluster',
                'cl.nama_cluster',
                'cl.id_proyek',
                'pr.nama_proyek',
                'kon.nama_konsumen',
            ])
            ->join('kavling k', 'k.id_pajak = p.id', 'left')
            ->join('jalan j', 'j.id_jalan = k.id_jalan', 'left')
            ->join('cluster cl', 'cl.id_cluster = j.id_cluster', 'left')
            ->join('proyek pr', 'pr.id_proyek = cl.id_proyek', 'left')
            ->join('mkdt m', 'm.id_mkdt = COALESCE(k.id_mkdt, p.id_mkdt)', 'left', false)
            ->join('konsumen kon', 'kon.id_konsumen = m.id_konsumen', 'left')
            ->where('p.id', $idPajak)
            ->get()
            ->getRow();

        return $row ?: null;
    }

    /**
     * Daftar kavling untuk halaman Kelola Pajak (PPh Final 4(2) & PPN) dengan agregasi
     * bukti bayar (`file_upload` group 10) dan status coverage CashOut V2 (`cashout_source`).
     *
     * @param array<string, mixed> $filters
     * @return array<int, array<string, mixed>>
     */
    public function getKelolaPajakRows(array $filters = []): array
    {
        $cfg = $this->resolveTipeMetadataConfig();

        $select = [
            'k.id_kavling',
            'k.no_kavling',
            'k.id_mkdt',
            'k.id_pajak',
            'k.id_legal',
            'j.id_jalan',
            'j.nama_jalan',
            'cl.id_cluster',
            'cl.nama_cluster',
            'cl.id_proyek',
            'pr.nama_proyek',
            't.tipe_rumah AS kav_tipe_rumah',
            't.no_tipe_rumah AS kav_no_tipe_rumah',
            $cfg['hasTipeManual'] ? 'k.tipe_manual AS kav_tipe_manual' : 'NULL AS kav_tipe_manual',
            ($cfg['hasHargaJual'] && $cfg['hasHjIdTipe']) ? 'thj.tipe_rumah AS hj_tipe_rumah' : 'NULL AS hj_tipe_rumah',
            ($cfg['hasHargaJual'] && $cfg['hasHjIdTipe']) ? 'thj.no_tipe_rumah AS hj_no_tipe_rumah' : 'NULL AS hj_no_tipe_rumah',
            ($cfg['hasHargaJual'] && $cfg['hasHjIdTipe']) ? 'hj.id_tipe AS hj_id_tipe' : 'NULL AS hj_id_tipe',
            'm.status_mkdt',
            'm.harga_jual_net',
            'm.harga_ppn',
            'm.akad_tgl',
            'm.is_subsidi',
            'kon.nama_konsumen',
            'kon.npwp',
            'p.id AS pajak_id',
            'p.pph42_tarif',
            'tpph.besar AS pph42_tarif_besar',
            'tpph.ket AS pph42_tarif_ket',
            'p.pph42_nilai',
            'p.pph42_id_billing',
            'p.pph42_ntpn',
            'p.pph42_tgl_bayar',
            'p.pph42_keterangan',
            'p.ppn_tarif',
            'tppn.besar AS ppn_tarif_besar',
            'p.ppn_nilai',
            'p.ppn_id_billing',
            'p.ppn_ntpn',
            'p.ppn_tgl_bayar',
            'p.ppn_no_faktur',
            'p.ppn_keterangan',
            'p.created_at AS pajak_created_at',
            'p.updated_at AS pajak_updated_at',
            'ua.username AS uadd_by',
            'ue.username AS uedit_by',
            'l.pbb_pecah_nop AS nop_pbb',
            "COALESCE(NULLIF(l.bphtb_nominal_tervalidasi, ''), l.bphtb_nominal_disetujui) AS bphtb_nilai",
            'l.bphtb_tanggal_pembayaran AS bphtb_tgl_bayar',
        ];

        $builder = $this->db->table('kavling k')
            ->select($select, false)
            ->join('jalan j', 'j.id_jalan = k.id_jalan')
            ->join('cluster cl', 'cl.id_cluster = j.id_cluster')
            ->join('proyek pr', 'pr.id_proyek = cl.id_proyek')
            ->join('tipe t', 't.id_tipe = k.id_tipe', 'left')
            ->join('mkdt m', 'm.id_mkdt = k.id_mkdt', 'left');

        if ($cfg['hasHargaJual']) {
            $hjJoinExpr = $cfg['hasHargaAkhir']
                ? 'hj.id = COALESCE(NULLIF(m.id_hargajual, 0), NULLIF(k.harga_akhir, 0))'
                : 'hj.id = m.id_hargajual';
            $builder->join('hargajual hj', $hjJoinExpr, 'left', false);
            if ($cfg['hasHjIdTipe']) {
                $builder->join('tipe thj', "CAST(thj.id_tipe AS {$cfg['charType']}) = TRIM(hj.id_tipe)", 'left', false);
            }
        }

        $builder
            ->join('konsumen kon', 'kon.id_konsumen = m.id_konsumen', 'left')
            ->join('pajak p', 'p.id = k.id_pajak', 'left')
            ->join('pph tpph', 'tpph.id = p.pph42_tarif', 'left')
            ->join('ppn tppn', 'tppn.id = p.ppn_tarif', 'left')
            ->join('legal l', 'l.id_legal = k.id_legal', 'left')
            ->join('users ua', 'ua.id = p.add_by', 'left')
            ->join('users ue', 'ue.id = p.edit_by', 'left')
            ->where(
                "((k.id_mkdt IS NOT NULL AND k.id_mkdt != '' AND k.id_mkdt != '0' AND m.id_mkdt IS NOT NULL) OR p.id IS NOT NULL)",
                null,
                false
            );

        $idProyek = isset($filters['id_proyek']) && $filters['id_proyek'] !== '' ? (int) $filters['id_proyek'] : 0;
        if ($idProyek > 0) {
            $builder->where('cl.id_proyek', $idProyek);
        }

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
                ->orLike('p.pph42_id_billing', $search)
                ->orLike('p.pph42_ntpn', $search)
                ->orLike('p.ppn_id_billing', $search)
                ->orLike('p.ppn_ntpn', $search)
                ->orLike('p.ppn_no_faktur', $search)
                ->orLike('l.pbb_pecah_nop', $search)
                ->groupEnd();
        }

        $rawRows = $builder
            ->orderBy('cl.nama_cluster', 'ASC')
            ->orderBy('j.nama_jalan', 'ASC')
            ->orderBy('LENGTH(k.no_kavling)', 'ASC', false)
            ->orderBy('k.no_kavling', 'ASC')
            ->get()
            ->getResultArray();

        if ($rawRows === []) {
            return [];
        }

        $kavlingIds = [];
        $pajakIds   = [];
        foreach ($rawRows as $r) {
            $kid = (int) ($r['id_kavling'] ?? 0);
            if ($kid > 0) {
                $kavlingIds[] = $kid;
            }
            $pid = (int) ($r['pajak_id'] ?? 0);
            if ($pid > 0) {
                $pajakIds[] = $pid;
            }
        }

        $fileCountsMap = $this->getPajakFileCountsByKavlings($kavlingIds);

        $pph42CoverageMap = [];
        $ppnCoverageMap   = [];
        if ($pajakIds !== [] && $this->db->tableExists('cashout_source') && $this->db->tableExists('cashout')) {
            $sourceRepo       = new CashoutSourceRepository($this->db);
            $pph42CoverageMap = $sourceRepo->getCoveredSummaryBySources(self::SOURCE_TYPE_PPH42, $pajakIds);
            $ppnCoverageMap   = $sourceRepo->getCoveredSummaryBySources(self::SOURCE_TYPE_PPN, $pajakIds);
        }

        $filterStatusPajak   = strtolower(trim((string) ($filters['status_pajak'] ?? 'all')));
        $filterStatusCashout = strtolower(trim((string) ($filters['status_cashout'] ?? 'all')));

        $formatted = [];
        foreach ($rawRows as $r) {
            $kid     = (int) ($r['id_kavling'] ?? 0);
            $pajakId = ! empty($r['pajak_id']) ? (int) $r['pajak_id'] : null;

            $namaJalan    = trim((string) ($r['nama_jalan'] ?? ''));
            $noKavling    = trim((string) ($r['no_kavling'] ?? ''));
            $kavlingLabel = $this->formatKavlingLabel($kid, $namaJalan, $noKavling);
            $tipeFields   = $this->resolveTipeFields($r);

            $pph42Nilai    = round((float) ($r['pph42_nilai'] ?? 0), 2);
            $pph42TglBayar = $this->cleanDate($r['pph42_tgl_bayar'] ?? null);
            $ppnNilai      = round((float) ($r['ppn_nilai'] ?? 0), 2);
            $ppnTglBayar   = $this->cleanDate($r['ppn_tgl_bayar'] ?? null);

            $pph42Status = $pph42Nilai <= 0
                ? 'belum_input'
                : ($pph42TglBayar !== null ? 'dibayar' : 'belum_bayar');
            $ppnStatus = $ppnNilai <= 0
                ? 'belum_input'
                : ($ppnTglBayar !== null ? 'dibayar' : 'belum_bayar');

            if ($pajakId === null || ($pph42Nilai <= 0 && $ppnNilai <= 0)) {
                $statusPajak = 'belum_input';
            } elseif (($pph42Nilai <= 0 || $pph42TglBayar !== null) && ($ppnNilai <= 0 || $ppnTglBayar !== null)) {
                $statusPajak = 'selesai';
            } elseif ($pph42TglBayar !== null || $ppnTglBayar !== null) {
                $statusPajak = 'sebagian';
            } else {
                $statusPajak = 'belum_bayar';
            }

            $pph42Summary = $pajakId !== null ? ($pph42CoverageMap[$pajakId] ?? null) : null;
            $ppnSummary   = $pajakId !== null ? ($ppnCoverageMap[$pajakId] ?? null) : null;

            $pph42Cashout = $this->buildCashoutStatusBlock($pph42Nilai, $pph42Summary);
            $ppnCashout   = $this->buildCashoutStatusBlock($ppnNilai, $ppnSummary);

            $totalPajakNominal = round($pph42Nilai + $ppnNilai, 2);
            $totalCovered      = round($pph42Cashout['covered'] + $ppnCashout['covered'], 2);
            $totalSisa         = round($pph42Cashout['sisa'] + $ppnCashout['sisa'], 2);

            if ($totalPajakNominal <= 0) {
                $statusCashout = 'belum_input';
            } elseif ($totalCovered <= 0.004) {
                $statusCashout = 'belum_cashout';
            } elseif ($totalSisa > 0.004) {
                $statusCashout = 'sebagian';
            } else {
                $statusCashout = 'lunas_cashout';
            }

            if ($filterStatusPajak !== '' && $filterStatusPajak !== 'all') {
                $matchPajak = match ($filterStatusPajak) {
                    'belum_input'     => $statusPajak === 'belum_input',
                    'pph_belum_bayar' => $pph42Status === 'belum_bayar',
                    'pph_dibayar'     => $pph42Status === 'dibayar',
                    'ppn_belum_bayar' => $ppnStatus === 'belum_bayar',
                    'ppn_dibayar'     => $ppnStatus === 'dibayar',
                    'selesai'         => $statusPajak === 'selesai',
                    default           => true,
                };
                if (! $matchPajak) {
                    continue;
                }
            }

            if ($filterStatusCashout !== '' && $filterStatusCashout !== 'all') {
                if ($statusCashout !== $filterStatusCashout) {
                    continue;
                }
            }

            $fileCounts = $fileCountsMap[$kid] ?? ['total' => 0, 'pph42' => 0, 'ppn' => 0];

            $formatted[] = [
                'id_kavling'        => $kid,
                'kavling_label'     => $kavlingLabel,
                'no_kavling'        => $noKavling,
                'id_jalan'          => (int) ($r['id_jalan'] ?? 0),
                'nama_jalan'        => $namaJalan,
                'id_cluster'        => (int) ($r['id_cluster'] ?? 0),
                'nama_cluster'      => (string) ($r['nama_cluster'] ?? ''),
                'id_proyek'         => (int) ($r['id_proyek'] ?? 0),
                'nama_proyek'       => (string) ($r['nama_proyek'] ?? ''),
                'tipe_rumah'        => $tipeFields['tipe_rumah'],
                'no_tipe_rumah'     => $tipeFields['no_tipe_rumah'],
                'tipe_manual'       => $tipeFields['tipe_manual'],
                'tipe_label'        => $tipeFields['tipe_label'],
                'id_mkdt'           => ! empty($r['id_mkdt']) && (int) $r['id_mkdt'] > 0 ? (int) $r['id_mkdt'] : null,
                'status_mkdt'       => $this->nullableString($r['status_mkdt'] ?? null),
                'nama_konsumen'     => $this->nullableString($r['nama_konsumen'] ?? null),
                'npwp'              => $this->nullableString($r['npwp'] ?? null),
                'harga_jual_net'    => round((float) ($r['harga_jual_net'] ?? 0), 2),
                'harga_ppn'         => round((float) ($r['harga_ppn'] ?? 0), 2),
                'akad_tgl'          => $this->cleanDate($r['akad_tgl'] ?? null),
                'is_subsidi'        => isset($r['is_subsidi']) && $r['is_subsidi'] !== null ? (int) $r['is_subsidi'] : null,
                'id_pajak'          => $pajakId,
                'has_pajak'         => $pajakId !== null,
                'status_pajak'      => $statusPajak,
                'status_cashout'    => $statusCashout,
                'pph42'             => [
                    'tarif_id'    => ! empty($r['pph42_tarif']) ? (int) $r['pph42_tarif'] : null,
                    'tarif_besar' => isset($r['pph42_tarif_besar']) && $r['pph42_tarif_besar'] !== null ? (float) $r['pph42_tarif_besar'] : null,
                    'tarif_ket'   => $this->nullableString($r['pph42_tarif_ket'] ?? null),
                    'nilai'       => $pph42Nilai,
                    'id_billing'  => $this->nullableString($r['pph42_id_billing'] ?? null),
                    'ntpn'        => $this->nullableString($r['pph42_ntpn'] ?? null),
                    'tgl_bayar'   => $pph42TglBayar,
                    'keterangan'  => $this->nullableString($r['pph42_keterangan'] ?? null),
                    'status'      => $pph42Status,
                ],
                'ppn'               => [
                    'tarif_id'    => ! empty($r['ppn_tarif']) ? (int) $r['ppn_tarif'] : null,
                    'tarif_besar' => isset($r['ppn_tarif_besar']) && $r['ppn_tarif_besar'] !== null ? (float) $r['ppn_tarif_besar'] : null,
                    'nilai'       => $ppnNilai,
                    'id_billing'  => $this->nullableString($r['ppn_id_billing'] ?? null),
                    'ntpn'        => $this->nullableString($r['ppn_ntpn'] ?? null),
                    'tgl_bayar'   => $ppnTglBayar,
                    'no_faktur'   => $this->nullableString($r['ppn_no_faktur'] ?? null),
                    'keterangan'  => $this->nullableString($r['ppn_keterangan'] ?? null),
                    'status'      => $ppnStatus,
                ],
                'legal_ref'         => [
                    'nop_pbb'         => $this->nullableString($r['nop_pbb'] ?? null),
                    'bphtb_nilai'     => isset($r['bphtb_nilai']) && is_numeric($r['bphtb_nilai']) ? round((float) $r['bphtb_nilai'], 2) : null,
                    'bphtb_tgl_bayar' => $this->cleanDate($r['bphtb_tgl_bayar'] ?? null),
                ],
                'files'             => [
                    'total' => $fileCounts['total'],
                    'pph42' => $fileCounts['pph42'],
                    'ppn'   => $fileCounts['ppn'],
                ],
                'cashout'           => [
                    'pph42'         => $pph42Cashout,
                    'ppn'           => $ppnCashout,
                    'total_nominal' => $totalPajakNominal,
                    'total_covered' => $totalCovered,
                    'total_sisa'    => $totalSisa,
                ],
                'uadd_by'           => $this->nullableString($r['uadd_by'] ?? null),
                'uedit_by'          => $this->nullableString($r['uedit_by'] ?? null),
                'created_at'        => $this->nullableString($r['pajak_created_at'] ?? null),
                'updated_at'        => $this->nullableString($r['pajak_updated_at'] ?? null),
            ];
        }

        return $formatted;
    }

    /**
     * @param int[] $kavlingIds
     * @return array<int, array{total: int, pph42: int, ppn: int}>
     */
    private function getPajakFileCountsByKavlings(array $kavlingIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $kavlingIds), static fn (int $id): bool => $id > 0)));
        if ($ids === [] || ! $this->db->tableExists('file_upload')) {
            return [];
        }

        $rows = $this->db->table('file_upload')
            ->select('id_kavling, kategori')
            ->where('id_group', 10)
            ->whereIn('id_kavling', $ids)
            ->get()
            ->getResultArray();

        $counts = [];
        foreach ($rows as $row) {
            $kid = (int) ($row['id_kavling'] ?? 0);
            $kat = (int) ($row['kategori'] ?? 0);
            if ($kid <= 0) {
                continue;
            }
            if (! isset($counts[$kid])) {
                $counts[$kid] = ['total' => 0, 'pph42' => 0, 'ppn' => 0];
            }
            $counts[$kid]['total']++;
            if (in_array($kat, [9, 10], true)) {
                $counts[$kid]['pph42']++;
            } elseif (in_array($kat, [11, 12, 13], true)) {
                $counts[$kid]['ppn']++;
            }
        }

        return $counts;
    }

    /**
     * @param array<string, mixed>|null $coverageSummary
     * @return array{
     *   nominal: float,
     *   covered: float,
     *   sisa: float,
     *   status: string,
     *   linked_cashouts: array<int, array{id_cashout: int, no_voucher: ?string, tanggal_bayar: ?string, nominal_covered: float}>
     * }
     */
    private function buildCashoutStatusBlock(float $nominal, ?array $coverageSummary): array
    {
        $covered = round((float) ($coverageSummary['total_covered'] ?? 0), 2);
        $sisa    = max(0.0, round($nominal - $covered, 2));

        if ($nominal <= 0) {
            $status = 'tidak_ada';
        } elseif ($covered <= 0.004) {
            $status = 'belum_cashout';
        } elseif ($sisa > 0.004) {
            $status = 'sebagian';
        } else {
            $status = 'lunas_cashout';
        }

        $linked = array_map(static fn (array $lc): array => [
            'id_cashout'      => (int) ($lc['id_cashout'] ?? 0),
            'no_voucher'      => $lc['no_voucher'] ?? null,
            'tanggal_bayar'   => $lc['tanggal_bayar'] ?? null,
            'nominal_covered' => round((float) ($lc['nominal_covered'] ?? 0), 2),
        ], $coverageSummary['linked_cashouts'] ?? []);

        return [
            'nominal'         => round($nominal, 2),
            'covered'         => $covered,
            'sisa'            => $sisa,
            'status'          => $status,
            'linked_cashouts' => $linked,
        ];
    }

    private function cleanDate(mixed $value): ?string
    {
        $str = $this->nullableString($value);
        if ($str === null || $str === '0000-00-00') {
            return null;
        }

        return $str;
    }

    private function nullableString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $str = trim((string) $value);

        return $str === '' ? null : $str;
    }

    /**
     * @return array{hasHargaJual: bool, hasHargaAkhir: bool, hasHjIdTipe: bool, hasTipeManual: bool, charType: string}
     */
    private function resolveTipeMetadataConfig(): array
    {
        $hasHargaJual = $this->db->tableExists('hargajual') && $this->db->fieldExists('id_hargajual', 'mkdt');

        return [
            'hasHargaJual'  => $hasHargaJual,
            'hasHargaAkhir' => $hasHargaJual && $this->db->fieldExists('harga_akhir', 'kavling'),
            'hasHjIdTipe'   => $hasHargaJual && $this->db->fieldExists('id_tipe', 'hargajual'),
            'hasTipeManual' => $this->db->fieldExists('tipe_manual', 'kavling'),
            'charType'      => strtolower((string) ($this->db->DBDriver ?? '')) === 'sqlite3' ? 'TEXT' : 'CHAR',
        ];
    }

    private function formatKavlingLabel(int $idKavling, mixed $namaJalan, mixed $noKavling): string
    {
        $jalan = trim((string) ($namaJalan ?? ''));
        $no    = trim((string) ($noKavling ?? ''));

        if ($jalan !== '' && $no !== '') {
            return "{$jalan} No {$no}";
        }
        if ($jalan !== '') {
            return $jalan;
        }
        if ($no !== '') {
            return "No {$no}";
        }

        return "Kavling #{$idKavling}";
    }

    /**
     * Resolusi tipe kavling dengan prioritas:
     * 1. hargajual.id_tipe (tabel tipe `thj`, atau fallback non-numerik `hj.id_tipe`)
     * 2. kavling.id_tipe (tabel tipe `t`)
     * 3. kavling.tipe_manual
     *
     * @param array<string, mixed>|object $row
     * @return array{tipe_rumah: ?string, no_tipe_rumah: ?string, tipe_manual: ?string, tipe_label: ?string}
     */
    private function resolveTipeFields(array|object $row): array
    {
        $get = static fn (string $key): mixed => is_array($row) ? ($row[$key] ?? null) : ($row->{$key} ?? null);

        $hjTipeRumah = $this->nullableString($get('hj_tipe_rumah'));
        $hjNoTipe    = $this->nullableString($get('hj_no_tipe_rumah'));
        $hjIdTipeRaw = $this->nullableString($get('hj_id_tipe'));

        if ($hjTipeRumah === null && $hjIdTipeRaw !== null && ! ctype_digit($hjIdTipeRaw)) {
            $hjTipeRumah = $hjIdTipeRaw;
        }

        $kavTipeRumah = $this->nullableString($get('kav_tipe_rumah'));
        $kavNoTipe    = $this->nullableString($get('kav_no_tipe_rumah'));
        $tipeManual   = $this->nullableString($get('kav_tipe_manual'));

        $tipeRumah = $hjTipeRumah ?? $kavTipeRumah ?? $tipeManual;
        if ($hjTipeRumah !== null) {
            $noTipeRumah = $hjNoTipe ?? $kavNoTipe;
        } elseif ($kavTipeRumah !== null) {
            $noTipeRumah = $kavNoTipe;
        } else {
            $noTipeRumah = null;
        }

        $tipeLabel = $tipeRumah ?? $noTipeRumah;

        return [
            'tipe_rumah'    => $tipeRumah,
            'no_tipe_rumah' => $noTipeRumah,
            'tipe_manual'   => $tipeManual,
            'tipe_label'    => $tipeLabel,
        ];
    }
}
