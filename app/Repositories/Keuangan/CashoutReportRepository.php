<?php

namespace App\Repositories\Keuangan;

use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Database\BaseConnection;

class CashoutReportRepository
{
    private BaseConnection $db;
    private ?CashoutAlokasiRepository $alokasiRepo = null;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? \Config\Database::connect();
    }

    public function getDb(): BaseConnection
    {
        return $this->db;
    }

    /**
     * Rekap total cashout Keuangan per akun COA berdasarkan alokasi (kavling & umum).
     *
     * @return array<int, array<string, mixed>>
     */
    public function getSummaryPerCoa(array $filters = []): array
    {
        if (! $this->db->tableExists('cashout_alokasi')) {
            return [];
        }

        $builder = $this->db->table('cashout_alokasi ca')
            ->select([
                'COALESCE(c.id_coa, 0) AS id_coa',
                'c.coa_no_akun AS snapshot_no_akun',
                'c.coa_nama_akun AS snapshot_nama_akun',
                'coa.no_akun AS master_no_akun',
                'coa.nama_akun AS master_nama_akun',
                'MAX(coa.tipe_akun) AS tipe_akun',
                'COUNT(DISTINCT c.id) AS transaksi_count',
                'COUNT(ca.id) AS alokasi_count',
                "SUM(CASE WHEN ca.target_type = 'kavling' THEN ca.nominal ELSE 0 END) AS kavling_nominal",
                "SUM(CASE WHEN ca.target_type = 'umum' THEN ca.nominal ELSE 0 END) AS umum_nominal",
                'SUM(ca.nominal) AS total_nominal',
            ], false)
            ->join('cashout c', 'c.id = ca.id_cashout')
            ->join('coa', 'coa.id = c.id_coa', 'left')
            ->where('c.is_deleted', 0)
            ->groupStart()
                ->where('c.status', null)
                ->orWhere('c.status !=', 'void')
            ->groupEnd();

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

        $targetType = strtolower(trim((string) ($filters['target_type'] ?? 'all')));
        if (in_array($targetType, ['kavling', 'umum'], true)) {
            $builder->where('ca.target_type', $targetType);
        }

        $idCluster = isset($filters['id_cluster']) && $filters['id_cluster'] !== '' ? (int) $filters['id_cluster'] : 0;
        $idJalan   = isset($filters['id_jalan']) && $filters['id_jalan'] !== '' ? (int) $filters['id_jalan'] : 0;
        if ($idCluster > 0 || $idJalan > 0) {
            $builder
                ->join('kavling k_loc', 'k_loc.id_kavling = ca.id_kavling', 'left')
                ->join('jalan j_loc', 'j_loc.id_jalan = k_loc.id_jalan', 'left')
                ->where('ca.target_type', 'kavling');

            if ($idCluster > 0) {
                $builder->where('j_loc.id_cluster', $idCluster);
            }
            if ($idJalan > 0) {
                $builder->where('j_loc.id_jalan', $idJalan);
            }
        }

        if (array_key_exists('id_coa', $filters) && $filters['id_coa'] !== null && $filters['id_coa'] !== '') {
            $rawCoa = trim((string) $filters['id_coa']);
            if ($rawCoa === '0' || strtolower($rawCoa) === 'none' || strtolower($rawCoa) === 'tanpa_coa') {
                $builder->where('c.id_coa', null);
            } elseif ((int) $rawCoa > 0) {
                $builder->where('c.id_coa', (int) $rawCoa);
            }
        }

        $rawRows = $builder
            ->groupBy([
                'COALESCE(c.id_coa, 0)',
                'c.coa_no_akun',
                'c.coa_nama_akun',
                'coa.no_akun',
                'coa.nama_akun',
            ], false)
            ->get()
            ->getResultArray();

        $grouped = [];
        foreach ($rawRows as $row) {
            $idCoa = (int) ($row['id_coa'] ?? 0);

            $snapshotNo = trim((string) ($row['snapshot_no_akun'] ?? ''));
            $masterNo   = trim((string) ($row['master_no_akun'] ?? ''));
            $noAkun     = $snapshotNo !== '' ? $snapshotNo : ($masterNo !== '' ? $masterNo : '-');

            $snapshotNama = trim((string) ($row['snapshot_nama_akun'] ?? ''));
            $masterNama   = trim((string) ($row['master_nama_akun'] ?? ''));
            $namaAkun     = $snapshotNama !== '' ? $snapshotNama : ($masterNama !== '' ? $masterNama : 'Tanpa COA (Historis)');

            $tipeAkun = isset($row['tipe_akun']) && trim((string) $row['tipe_akun']) !== ''
                ? trim((string) $row['tipe_akun'])
                : null;

            $key = $idCoa . '|' . $noAkun . '|' . $namaAkun;
            if (! isset($grouped[$key])) {
                $grouped[$key] = [
                    'id_coa'          => $idCoa,
                    'has_coa'         => $idCoa > 0,
                    'coa_no_akun'     => $noAkun,
                    'coa_nama_akun'   => $namaAkun,
                    'tipe_akun'       => $tipeAkun,
                    'transaksi_count' => 0,
                    'alokasi_count'   => 0,
                    'kavling_nominal' => 0.0,
                    'umum_nominal'    => 0.0,
                    'total_nominal'   => 0.0,
                ];
            }

            if ($grouped[$key]['tipe_akun'] === null && $tipeAkun !== null) {
                $grouped[$key]['tipe_akun'] = $tipeAkun;
            }
            $grouped[$key]['transaksi_count'] += (int) ($row['transaksi_count'] ?? 0);
            $grouped[$key]['alokasi_count']   += (int) ($row['alokasi_count'] ?? 0);
            $grouped[$key]['kavling_nominal']  = round($grouped[$key]['kavling_nominal'] + (float) ($row['kavling_nominal'] ?? 0), 2);
            $grouped[$key]['umum_nominal']     = round($grouped[$key]['umum_nominal'] + (float) ($row['umum_nominal'] ?? 0), 2);
            $grouped[$key]['total_nominal']    = round($grouped[$key]['total_nominal'] + (float) ($row['total_nominal'] ?? 0), 2);
        }

        $result = array_values($grouped);
        usort($result, static function (array $a, array $b): int {
            $aMissing = ($a['coa_no_akun'] === '-' && $a['id_coa'] === 0) ? 1 : 0;
            $bMissing = ($b['coa_no_akun'] === '-' && $b['id_coa'] === 0) ? 1 : 0;
            if ($aMissing !== $bMissing) {
                return $aMissing <=> $bMissing;
            }

            $noCmp = strcmp((string) $a['coa_no_akun'], (string) $b['coa_no_akun']);
            if ($noCmp !== 0) {
                return $noCmp;
            }

            return strcmp((string) $a['coa_nama_akun'], (string) $b['coa_nama_akun']);
        });

        return $result;
    }

    /**
     * Rekap total cashout Keuangan per kavling dari tabel alokasi.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getKavlingRecap(array $filters = []): array
    {
        if (! $this->db->tableExists('cashout_alokasi')) {
            return [];
        }

        $builder = $this->db->table('cashout_alokasi ca')
            ->select([
                'k.id_kavling',
                'MAX(COALESCE(c.id_proyek, cl.id_proyek)) AS id_proyek',
                'MAX(p.nama_proyek) AS nama_proyek',
                'MAX(cl.id_cluster) AS id_cluster',
                'MAX(cl.nama_cluster) AS nama_cluster',
                'MAX(j.id_jalan) AS id_jalan',
                'MAX(j.nama_jalan) AS nama_jalan',
                'MAX(k.no_kavling) AS no_kavling',
                'MAX(kon.nama_konsumen) AS nama_konsumen',
                'COUNT(DISTINCT c.id) AS transaksi_count',
                'COUNT(ca.id) AS alokasi_count',
                'SUM(ca.nominal) AS total_nominal',
            ], false)
            ->join('cashout c', 'c.id = ca.id_cashout')
            ->join('kavling k', 'k.id_kavling = ca.id_kavling')
            ->join('jalan j', 'j.id_jalan = k.id_jalan', 'left')
            ->join('cluster cl', 'cl.id_cluster = j.id_cluster', 'left')
            ->join('proyek p', 'p.id_proyek = COALESCE(c.id_proyek, cl.id_proyek)', 'left', false)
            ->join('mkdt m', 'm.id_mkdt = k.id_mkdt', 'left')
            ->join('konsumen kon', 'kon.id_konsumen = m.id_konsumen', 'left')
            ->where('ca.target_type', 'kavling')
            ->where('ca.id_kavling IS NOT NULL', null, false)
            ->where('c.is_deleted', 0)
            ->groupStart()
                ->where('c.status', null)
                ->orWhere('c.status !=', 'void')
            ->groupEnd();

        $idProyek = isset($filters['id_proyek']) && $filters['id_proyek'] !== '' ? (int) $filters['id_proyek'] : 0;
        if ($idProyek > 0) {
            $builder->where('COALESCE(c.id_proyek, cl.id_proyek)', $idProyek, false);
        }

        $dateFrom = trim((string) ($filters['date_from'] ?? ''));
        if ($dateFrom !== '') {
            $builder->where('c.tanggal_bayar >=', $dateFrom);
        }

        $dateTo = trim((string) ($filters['date_to'] ?? ''));
        if ($dateTo !== '') {
            $builder->where('c.tanggal_bayar <=', $dateTo);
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
                ->groupEnd();
        }

        $rows = $builder
            ->groupBy('k.id_kavling')
            ->orderBy('total_nominal', 'DESC')
            ->orderBy('nama_jalan', 'ASC')
            ->orderBy('no_kavling', 'ASC')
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

            return [
                'id_kavling'      => (int) ($row['id_kavling'] ?? 0),
                'id_proyek'       => isset($row['id_proyek']) && $row['id_proyek'] !== null ? (int) $row['id_proyek'] : null,
                'nama_proyek'     => isset($row['nama_proyek']) && $row['nama_proyek'] !== '' ? (string) $row['nama_proyek'] : null,
                'id_cluster'      => isset($row['id_cluster']) && $row['id_cluster'] !== null ? (int) $row['id_cluster'] : null,
                'nama_cluster'    => isset($row['nama_cluster']) && $row['nama_cluster'] !== '' ? (string) $row['nama_cluster'] : null,
                'id_jalan'        => isset($row['id_jalan']) && $row['id_jalan'] !== null ? (int) $row['id_jalan'] : null,
                'nama_jalan'      => $namaJalan !== '' ? $namaJalan : null,
                'no_kavling'      => $noKavling !== '' ? $noKavling : null,
                'kavling_label'   => $kavlingLabel,
                'nama_konsumen'   => isset($row['nama_konsumen']) && $row['nama_konsumen'] !== ''
                    ? (string) $row['nama_konsumen']
                    : null,
                'transaksi_count' => (int) ($row['transaksi_count'] ?? 0),
                'alokasi_count'   => (int) ($row['alokasi_count'] ?? 0),
                'total_nominal'   => round((float) ($row['total_nominal'] ?? 0), 2),
            ];
        }, $rows);
    }

    /**
     * Daftar rincian biaya umum proyek (non-kavling).
     *
     * @return array<int, array<string, mixed>>
     */
    public function getUmumList(array $filters = []): array
    {
        if (! $this->db->tableExists('cashout_alokasi')) {
            return [];
        }

        $idCluster = isset($filters['id_cluster']) && $filters['id_cluster'] !== '' ? (int) $filters['id_cluster'] : 0;
        $idJalan   = isset($filters['id_jalan']) && $filters['id_jalan'] !== '' ? (int) $filters['id_jalan'] : 0;
        if ($idCluster > 0 || $idJalan > 0) {
            return [];
        }

        $builder = $this->db->table('cashout_alokasi ca')
            ->select([
                'ca.id AS id_alokasi',
                'c.id AS id_cashout',
                'c.no_voucher',
                'c.tanggal_bayar',
                'c.id_proyek',
                'p.nama_proyek',
                'lc.item',
                'c.id_coa',
                'c.coa_no_akun AS snapshot_no_akun',
                'c.coa_nama_akun AS snapshot_nama_akun',
                'coa.no_akun AS master_no_akun',
                'coa.nama_akun AS master_nama_akun',
                'c.penerima',
                'c.keterangan',
                'ca.nominal',
                'u.name AS add_by_full_name',
                'u.username AS add_by_username',
            ])
            ->join('cashout c', 'c.id = ca.id_cashout')
            ->join('proyek p', 'p.id_proyek = c.id_proyek', 'left')
            ->join('list_cashout lc', 'lc.id = c.id_item_cashout', 'left')
            ->join('coa', 'coa.id = c.id_coa', 'left')
            ->join('users u', 'u.id = c.add_by', 'left')
            ->where('ca.target_type', 'umum')
            ->where('c.is_deleted', 0)
            ->groupStart()
                ->where('c.status', null)
                ->orWhere('c.status !=', 'void')
            ->groupEnd();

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

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $builder->groupStart()
                ->like('c.no_voucher', $search)
                ->orLike('c.penerima', $search)
                ->orLike('c.keterangan', $search)
                ->orLike('lc.item', $search)
                ->orLike('c.coa_no_akun', $search)
                ->orLike('c.coa_nama_akun', $search)
                ->groupEnd();
        }

        $rows = $builder
            ->orderBy('c.tanggal_bayar', 'DESC')
            ->orderBy('c.id', 'DESC')
            ->orderBy('ca.id', 'DESC')
            ->get()
            ->getResultArray();

        return array_map(static function (array $row): array {
            $snapshotNo   = trim((string) ($row['snapshot_no_akun'] ?? ''));
            $masterNo     = trim((string) ($row['master_no_akun'] ?? ''));
            $coaNoAkun    = $snapshotNo !== '' ? $snapshotNo : ($masterNo !== '' ? $masterNo : null);

            $snapshotNama = trim((string) ($row['snapshot_nama_akun'] ?? ''));
            $masterNama   = trim((string) ($row['master_nama_akun'] ?? ''));
            $coaNamaAkun  = $snapshotNama !== '' ? $snapshotNama : ($masterNama !== '' ? $masterNama : null);

            $fullName    = trim((string) ($row['add_by_full_name'] ?? ''));
            $username    = trim((string) ($row['add_by_username'] ?? ''));
            $addByName   = $fullName !== '' ? $fullName : ($username !== '' ? $username : null);

            return [
                'id_cashout'    => (int) ($row['id_cashout'] ?? 0),
                'no_voucher'    => isset($row['no_voucher']) && $row['no_voucher'] !== '' ? (string) $row['no_voucher'] : null,
                'tanggal_bayar' => isset($row['tanggal_bayar']) && $row['tanggal_bayar'] !== '' ? (string) $row['tanggal_bayar'] : null,
                'id_proyek'     => isset($row['id_proyek']) && $row['id_proyek'] !== null ? (int) $row['id_proyek'] : null,
                'nama_proyek'   => isset($row['nama_proyek']) && $row['nama_proyek'] !== '' ? (string) $row['nama_proyek'] : null,
                'item'          => isset($row['item']) && $row['item'] !== '' ? (string) $row['item'] : 'Cashout Keuangan',
                'id_coa'        => isset($row['id_coa']) && $row['id_coa'] !== null ? (int) $row['id_coa'] : null,
                'coa_no_akun'   => $coaNoAkun,
                'coa_nama_akun' => $coaNamaAkun,
                'penerima'      => isset($row['penerima']) && $row['penerima'] !== '' ? (string) $row['penerima'] : null,
                'keterangan'    => isset($row['keterangan']) && $row['keterangan'] !== '' ? (string) $row['keterangan'] : null,
                'nominal'       => round((float) ($row['nominal'] ?? 0), 2),
                'add_by_name'   => $addByName,
            ];
        }, $rows);
    }

    /**
     * Total cross-check dari finance_ledger untuk source_type = 'cashout_alokasi'.
     */
    public function getLedgerCashoutTotal(array $filters = []): float
    {
        if (! $this->db->tableExists('finance_ledger')) {
            return 0.0;
        }

        $builder = $this->db->table('finance_ledger fl')
            ->selectSum('fl.nominal', 'total')
            ->where('fl.direction', 'expense')
            ->where('fl.source_type', 'cashout_alokasi')
            ->where('fl.status', 'active')
            ->where('fl.is_deleted', 0);

        $idProyek = isset($filters['id_proyek']) && $filters['id_proyek'] !== '' ? (int) $filters['id_proyek'] : 0;
        if ($idProyek > 0) {
            $builder->where('fl.id_proyek', $idProyek);
        }

        $dateFrom = trim((string) ($filters['date_from'] ?? ''));
        if ($dateFrom !== '') {
            $builder->where('fl.tanggal_transaksi >=', $dateFrom);
        }

        $dateTo = trim((string) ($filters['date_to'] ?? ''));
        if ($dateTo !== '') {
            $builder->where('fl.tanggal_transaksi <=', $dateTo);
        }

        $idCluster = isset($filters['id_cluster']) && $filters['id_cluster'] !== '' ? (int) $filters['id_cluster'] : 0;
        $idJalan   = isset($filters['id_jalan']) && $filters['id_jalan'] !== '' ? (int) $filters['id_jalan'] : 0;
        if ($idCluster > 0 || $idJalan > 0) {
            $builder
                ->join('kavling k_loc', 'k_loc.id_kavling = fl.id_kavling')
                ->join('jalan j_loc', 'j_loc.id_jalan = k_loc.id_jalan');

            if ($idCluster > 0) {
                $builder->where('j_loc.id_cluster', $idCluster);
            }
            if ($idJalan > 0) {
                $builder->where('j_loc.id_jalan', $idJalan);
            }
        }

        $row = $builder->get()->getRowArray();

        return round((float) ($row['total'] ?? 0), 2);
    }

    /**
     * Daftar transaksi cashout berpaginasi untuk drill-down laporan (Per COA, Per Kavling, Umum).
     *
     * @return array{
     *     rows: array<int, array<string, mixed>>,
     *     pagination: array{page: int, per_page: int, total_items: int, total_pages: int, from: int, to: int},
     *     summary: array{total_transaksi: int, total_nominal: float}
     * }
     */
    public function getTransaksiListPaginated(array $filters = [], int $page = 1, int $perPage = 10): array
    {
        $perPage = max(5, min(100, $perPage));
        $page    = max(1, $page);

        $emptyResult = [
            'rows'       => [],
            'pagination' => [
                'page'        => 1,
                'per_page'    => $perPage,
                'total_items' => 0,
                'total_pages' => 0,
                'from'        => 0,
                'to'          => 0,
            ],
            'summary' => [
                'total_transaksi' => 0,
                'total_nominal'   => 0.0,
            ],
        ];

        if (! $this->db->tableExists('cashout_alokasi')) {
            return $emptyResult;
        }

        $summaryRow = $this->buildTransaksiBaseQuery($filters)
            ->select('COUNT(DISTINCT c.id) AS total_items, COALESCE(SUM(ca.nominal), 0) AS total_nominal', false)
            ->get()
            ->getRowArray();

        $totalItems   = (int) ($summaryRow['total_items'] ?? 0);
        $totalNominal = round((float) ($summaryRow['total_nominal'] ?? 0), 2);
        $totalPages   = $totalItems > 0 ? (int) ceil($totalItems / $perPage) : 0;

        if ($totalItems === 0) {
            return $emptyResult;
        }

        if ($page > $totalPages) {
            $page = $totalPages;
        }
        $offset = ($page - 1) * $perPage;

        $rawRows = $this->buildTransaksiBaseQuery($filters)
            ->select([
                'c.id AS id_cashout',
                'MAX(c.no_voucher) AS no_voucher',
                'MAX(c.tanggal_bayar) AS tanggal_bayar',
                'MAX(c.id_proyek) AS id_proyek',
                'MAX(p.nama_proyek) AS nama_proyek',
                'MAX(c.id_kavling) AS legacy_id_kavling',
                'MAX(lc.item) AS item',
                'MAX(c.id_coa) AS id_coa',
                'MAX(c.coa_no_akun) AS snapshot_no_akun',
                'MAX(c.coa_nama_akun) AS snapshot_nama_akun',
                'MAX(coa.no_akun) AS master_no_akun',
                'MAX(coa.nama_akun) AS master_nama_akun',
                'MAX(c.penerima) AS penerima',
                'MAX(c.keterangan) AS keterangan',
                'MAX(c.nominal) AS header_nominal',
                'MAX(c.total) AS header_total',
                'MAX(c.lampiran_path) AS lampiran_path',
                'MAX(c.lampiran_name) AS lampiran_name',
                'MAX(u.name) AS add_by_full_name',
                'MAX(u.username) AS add_by_username',
                'SUM(ca.nominal) AS nominal_filtered',
            ], false)
            ->groupBy('c.id')
            ->orderBy('tanggal_bayar', 'DESC')
            ->orderBy('c.id', 'DESC')
            ->limit($perPage, $offset)
            ->get()
            ->getResultArray();

        $cashoutIds = array_map(static fn (array $row): int => (int) ($row['id_cashout'] ?? 0), $rawRows);
        $allocMap   = $cashoutIds !== [] ? $this->getAlokasiRepo()->getByCashoutIds($cashoutIds) : [];

        $formattedRows = [];
        foreach ($rawRows as $row) {
            $idCashout    = (int) ($row['id_cashout'] ?? 0);
            $allocations  = $allocMap[$idCashout] ?? [];
            $targetMeta   = $this->summarizeAllocationsForTransaksi($allocations, $row['legacy_id_kavling'] ?? null);

            $snapshotNo   = trim((string) ($row['snapshot_no_akun'] ?? ''));
            $masterNo     = trim((string) ($row['master_no_akun'] ?? ''));
            $coaNoAkun    = $snapshotNo !== '' ? $snapshotNo : ($masterNo !== '' ? $masterNo : null);

            $snapshotNama = trim((string) ($row['snapshot_nama_akun'] ?? ''));
            $masterNama   = trim((string) ($row['master_nama_akun'] ?? ''));
            $coaNamaAkun  = $snapshotNama !== '' ? $snapshotNama : ($masterNama !== '' ? $masterNama : null);

            $fullName     = trim((string) ($row['add_by_full_name'] ?? ''));
            $username     = trim((string) ($row['add_by_username'] ?? ''));
            $addByName    = $fullName !== '' ? $fullName : ($username !== '' ? $username : null);

            $headerTotal   = round((float) ($row['header_total'] ?? 0), 2);
            $headerNominal = round((float) ($row['header_nominal'] ?? 0), 2);
            $totalCashout  = $headerTotal > 0 ? $headerTotal : $headerNominal;
            $lampiranPath  = trim((string) ($row['lampiran_path'] ?? ''));
            $lampiranName  = trim((string) ($row['lampiran_name'] ?? ''));

            $formattedRows[] = [
                'id_cashout'          => $idCashout,
                'no_voucher'          => isset($row['no_voucher']) && $row['no_voucher'] !== '' ? (string) $row['no_voucher'] : null,
                'tanggal_bayar'       => isset($row['tanggal_bayar']) && $row['tanggal_bayar'] !== '' ? (string) $row['tanggal_bayar'] : null,
                'id_proyek'           => isset($row['id_proyek']) && $row['id_proyek'] !== null ? (int) $row['id_proyek'] : null,
                'nama_proyek'         => isset($row['nama_proyek']) && $row['nama_proyek'] !== '' ? (string) $row['nama_proyek'] : null,
                'item'                => isset($row['item']) && $row['item'] !== '' ? (string) $row['item'] : 'Cashout Keuangan',
                'id_coa'              => isset($row['id_coa']) && $row['id_coa'] !== null ? (int) $row['id_coa'] : null,
                'coa_no_akun'         => $coaNoAkun,
                'coa_nama_akun'       => $coaNamaAkun,
                'penerima'            => isset($row['penerima']) && $row['penerima'] !== '' ? (string) $row['penerima'] : null,
                'keterangan'          => isset($row['keterangan']) && $row['keterangan'] !== '' ? (string) $row['keterangan'] : null,
                'target_type'         => $targetMeta['target_type'],
                'kavling_count'       => $targetMeta['kavling_count'],
                'kavling_summary'     => $targetMeta['kavling_summary'],
                'nominal_filtered'    => round((float) ($row['nominal_filtered'] ?? 0), 2),
                'total_cashout'       => $totalCashout,
                'has_lampiran'        => $lampiranPath !== '',
                'lampiran_name'       => $lampiranName !== '' ? $lampiranName : null,
                'lampiran_access_url' => null,
                'add_by_name'         => $addByName,
            ];
        }

        $countOnPage = count($formattedRows);
        $from        = $countOnPage > 0 ? ($offset + 1) : 0;
        $to          = $countOnPage > 0 ? ($offset + $countOnPage) : 0;

        return [
            'rows'       => $formattedRows,
            'pagination' => [
                'page'        => $page,
                'per_page'    => $perPage,
                'total_items' => $totalItems,
                'total_pages' => $totalPages,
                'from'        => $from,
                'to'          => $to,
            ],
            'summary' => [
                'total_transaksi' => $totalItems,
                'total_nominal'   => $totalNominal,
            ],
        ];
    }

    private function buildTransaksiBaseQuery(array $filters): BaseBuilder
    {
        $builder = $this->db->table('cashout_alokasi ca')
            ->join('cashout c', 'c.id = ca.id_cashout')
            ->join('proyek p', 'p.id_proyek = c.id_proyek', 'left')
            ->join('list_cashout lc', 'lc.id = c.id_item_cashout', 'left')
            ->join('coa', 'coa.id = c.id_coa', 'left')
            ->join('users u', 'u.id = c.add_by', 'left')
            ->join('kavling k', 'k.id_kavling = ca.id_kavling', 'left')
            ->join('jalan j', 'j.id_jalan = k.id_jalan', 'left')
            ->join('cluster cl', 'cl.id_cluster = j.id_cluster', 'left')
            ->where('c.is_deleted', 0)
            ->groupStart()
                ->where('c.status', null)
                ->orWhere('c.status !=', 'void')
            ->groupEnd();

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

        $targetType = strtolower(trim((string) ($filters['target_type'] ?? 'all')));
        if (in_array($targetType, ['kavling', 'umum'], true)) {
            $builder->where('ca.target_type', $targetType);
        }

        $idCluster = isset($filters['id_cluster']) && $filters['id_cluster'] !== '' ? (int) $filters['id_cluster'] : 0;
        $idJalan   = isset($filters['id_jalan']) && $filters['id_jalan'] !== '' ? (int) $filters['id_jalan'] : 0;
        if ($idCluster > 0 || $idJalan > 0) {
            $builder->where('ca.target_type', 'kavling');
            if ($idCluster > 0) {
                $builder->where('j.id_cluster', $idCluster);
            }
            if ($idJalan > 0) {
                $builder->where('j.id_jalan', $idJalan);
            }
        }

        if (array_key_exists('id_coa', $filters) && $filters['id_coa'] !== null && $filters['id_coa'] !== '') {
            $rawCoa = trim((string) $filters['id_coa']);
            if ($rawCoa === '0' || strtolower($rawCoa) === 'none' || strtolower($rawCoa) === 'tanpa_coa') {
                $builder->where('c.id_coa', null);
            } elseif ((int) $rawCoa > 0) {
                $builder->where('c.id_coa', (int) $rawCoa);
            }
        }

        $idKavling = isset($filters['id_kavling']) && $filters['id_kavling'] !== '' ? (int) $filters['id_kavling'] : 0;
        if ($idKavling > 0) {
            $builder->where('ca.target_type', 'kavling')
                ->where('ca.id_kavling', $idKavling);
        }

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $builder->groupStart()
                ->like('c.no_voucher', $search)
                ->orLike('c.penerima', $search)
                ->orLike('c.keterangan', $search)
                ->orLike('lc.item', $search)
                ->orLike('c.coa_no_akun', $search)
                ->orLike('c.coa_nama_akun', $search)
                ->orLike('j.nama_jalan', $search)
                ->orLike('k.no_kavling', $search)
                ->groupEnd();
        }

        return $builder;
    }

    /**
     * @param array<int, array<string, mixed>> $allocations
     * @return array{target_type: string, kavling_count: int, kavling_summary: string}
     */
    private function summarizeAllocationsForTransaksi(array $allocations, mixed $legacyKavlingId = null): array
    {
        if ($allocations === []) {
            $isKavling = ! empty($legacyKavlingId) && (int) $legacyKavlingId > 0;

            return [
                'target_type'     => $isKavling ? 'kavling' : 'umum',
                'kavling_count'   => $isKavling ? 1 : 0,
                'kavling_summary' => $isKavling ? "Kavling #{$legacyKavlingId}" : 'Biaya Umum Proyek',
            ];
        }

        $first      = $allocations[0];
        $targetType = (($first['target_type'] ?? 'kavling') === 'umum') ? 'umum' : 'kavling';

        if ($targetType === 'umum') {
            return [
                'target_type'     => 'umum',
                'kavling_count'   => 0,
                'kavling_summary' => 'Biaya Umum Proyek',
            ];
        }

        $labels = [];
        foreach ($allocations as $alloc) {
            $label = trim((string) ($alloc['kavling_label'] ?? ''));
            if ($label === '' && ! empty($alloc['id_kavling'])) {
                $label = 'Kavling #' . (int) $alloc['id_kavling'];
            }
            if ($label !== '') {
                $labels[] = $label;
            }
        }

        $count = count($allocations);
        if ($count === 1) {
            $summary = $labels[0] ?? 'Kavling';
        } elseif ($count === 2) {
            $summary = implode(', ', $labels);
        } else {
            $firstLabel = $labels[0] ?? 'Kavling';
            $summary    = "{$firstLabel} (+ " . ($count - 1) . ' kavling lainnya)';
        }

        return [
            'target_type'     => 'kavling',
            'kavling_count'   => $count,
            'kavling_summary' => $summary,
        ];
    }

    private function getAlokasiRepo(): CashoutAlokasiRepository
    {
        if ($this->alokasiRepo === null) {
            $this->alokasiRepo = new CashoutAlokasiRepository($this->db);
        }

        return $this->alokasiRepo;
    }
}
