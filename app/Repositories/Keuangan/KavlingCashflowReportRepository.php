<?php

namespace App\Repositories\Keuangan;

use App\Repositories\Keuangan\CashoutSourceRepository;
use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Database\BaseConnection;

class KavlingCashflowReportRepository
{
    private const SUBKON_SOURCE_TYPE   = 'cashout_subkon_detail';
    private const CASHOUT_LEDGER_SOURCES = ['bayar_produksi', 'cashout_subkon_allocation'];
    private const PAJAK_LEDGER_SOURCES = ['pajak_pph42', 'pajak_ppn'];

    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? \Config\Database::connect();
    }

    public function getDb(): BaseConnection
    {
        return $this->db;
    }

    /**
     * @return array<int, object>
     */
    public function getProyekList(): array
    {
        if (! $this->db->tableExists('proyek')) {
            return [];
        }

        $builder = $this->db->table('proyek')
            ->select('id_proyek, nama_proyek, kode_keuangan');

        if ($this->db->fieldExists('deleted_at', 'proyek')) {
            $builder->where('deleted_at', null);
        }
        if ($this->db->fieldExists('order_by', 'proyek')) {
            $builder->orderBy('order_by', 'ASC');
        }

        return $builder->orderBy('id_proyek', 'ASC')
            ->get()
            ->getResult();
    }

    /**
     * @return array{clusters: array<int, array<string, mixed>>, jalan: array<int, array<string, mixed>>}
     */
    public function getClusterJalanOptions(?int $idProyek = null): array
    {
        if (! $this->db->tableExists('cluster') || ! $this->db->tableExists('jalan')) {
            return [
                'clusters' => [],
                'jalan'    => [],
            ];
        }

        $hasNamaCluster = $this->db->fieldExists('nama_cluster', 'cluster');
        $clusterSelect  = $hasNamaCluster
            ? 'cl.id_cluster, cl.nama_cluster, cl.id_proyek'
            : 'cl.id_cluster, cl.id_proyek';

        $clusterBuilder = $this->db->table('cluster cl')
            ->select($clusterSelect)
            ->join('proyek p', 'p.id_proyek = cl.id_proyek');

        if ($this->db->fieldExists('deleted_at', 'proyek')) {
            $clusterBuilder->where('p.deleted_at', null);
        }
        if ($this->db->fieldExists('deleted_at', 'cluster')) {
            $clusterBuilder->where('cl.deleted_at', null);
        }
        if ($idProyek !== null && $idProyek > 0) {
            $clusterBuilder->where('cl.id_proyek', $idProyek);
        }
        $clusterBuilder->orderBy($hasNamaCluster ? 'cl.nama_cluster' : 'cl.id_cluster', 'ASC');
        $clusters = $clusterBuilder->get()->getResultArray();

        $jalanBuilder = $this->db->table('jalan j')
            ->select('j.id_jalan, j.id_cluster, j.nama_jalan, cl.id_proyek')
            ->join('cluster cl', 'cl.id_cluster = j.id_cluster')
            ->join('proyek p', 'p.id_proyek = cl.id_proyek');

        if ($this->db->fieldExists('deleted_at', 'proyek')) {
            $jalanBuilder->where('p.deleted_at', null);
        }
        if ($this->db->fieldExists('deleted_at', 'cluster')) {
            $jalanBuilder->where('cl.deleted_at', null);
        }
        if ($this->db->fieldExists('deleted_at', 'jalan')) {
            $jalanBuilder->where('j.deleted_at', null);
        }
        if ($idProyek !== null && $idProyek > 0) {
            $jalanBuilder->where('cl.id_proyek', $idProyek);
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
                'id_proyek'  => (int) $r['id_proyek'],
                'nama_jalan' => (string) ($r['nama_jalan'] ?? ''),
            ], $jalan),
        ];
    }

    /**
     * @param array<string, mixed> $filters
     * @param array<string, mixed> $pagination
     * @return array{recordsTotal: int, recordsFiltered: int, kpi: array<string, int|float>, rows: array<int, array<string, mixed>>}
     */
    public function getSummary(array $filters, array $pagination = []): array
    {
        $scopeFilters = [
            'id_proyek'  => $filters['id_proyek'] ?? null,
            'id_cluster' => $filters['id_cluster'] ?? null,
            'id_jalan'   => $filters['id_jalan'] ?? null,
            'date_from'  => $filters['date_from'] ?? '',
            'date_to'    => $filters['date_to'] ?? '',
        ];

        $totalCompiled = $this->buildOuterSummaryQuery($scopeFilters, false)->getCompiledSelect();
        $recordsTotal  = (int) ($this->db->table("({$totalCompiled}) total_t")
            ->select('COUNT(*) AS total', false)
            ->get()
            ->getRow()
            ->total ?? 0);

        $filteredBuilder  = $this->buildOuterSummaryQuery($filters, true);
        $filteredCompiled = $filteredBuilder->getCompiledSelect();

        $kpiRow = $this->db->table("({$filteredCompiled}) kpi_t")
            ->select([
                'COUNT(*) AS total_kavling',
                'COALESCE(SUM(cashin_pembayaran), 0) AS cashin_pembayaran',
                'COALESCE(SUM(cashin_akad), 0) AS cashin_akad',
                'COALESCE(SUM(cashin_dajam), 0) AS cashin_dajam',
                'COALESCE(SUM(total_cashin), 0) AS total_cashin',
                'COALESCE(SUM(cashout_keuangan), 0) AS cashout_keuangan',
                'COALESCE(SUM(cashout_produksi), 0) AS cashout_produksi',
                'COALESCE(SUM(cashout_subkon), 0) AS cashout_subkon',
                'COALESCE(SUM(cashout_mgm), 0) AS cashout_mgm',
                'COALESCE(SUM(cashout_pajak), 0) AS cashout_pajak',
                'COALESCE(SUM(total_cashout), 0) AS total_cashout',
                'COALESCE(SUM(net_cashflow), 0) AS net_cashflow',
            ], false)
            ->get()
            ->getRowArray() ?? [];

        $recordsFiltered = (int) ($kpiRow['total_kavling'] ?? 0);

        $dataBuilder = $this->db->table("({$filteredCompiled}) data_t");
        $this->applySorting($dataBuilder, $pagination);

        $length = isset($pagination['length']) ? (int) $pagination['length'] : 25;
        $start  = isset($pagination['start']) ? max(0, (int) $pagination['start']) : 0;
        if ($length > 0) {
            $dataBuilder->limit($length, $start);
        }

        $rows = $dataBuilder->get()->getResultArray();

        return [
            'recordsTotal'    => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'kpi'             => [
                'total_kavling'     => $recordsFiltered,
                'cashin_pembayaran' => round((float) ($kpiRow['cashin_pembayaran'] ?? 0), 2),
                'cashin_akad'       => round((float) ($kpiRow['cashin_akad'] ?? 0), 2),
                'cashin_dajam'      => round((float) ($kpiRow['cashin_dajam'] ?? 0), 2),
                'total_cashin'      => round((float) ($kpiRow['total_cashin'] ?? 0), 2),
                'cashout_keuangan'  => round((float) ($kpiRow['cashout_keuangan'] ?? 0), 2),
                'cashout_produksi'  => round((float) ($kpiRow['cashout_produksi'] ?? 0), 2),
                'cashout_subkon'    => round((float) ($kpiRow['cashout_subkon'] ?? 0), 2),
                'cashout_mgm'       => round((float) ($kpiRow['cashout_mgm'] ?? 0), 2),
                'cashout_pajak'     => round((float) ($kpiRow['cashout_pajak'] ?? 0), 2),
                'total_cashout'     => round((float) ($kpiRow['total_cashout'] ?? 0), 2),
                'net_cashflow'      => round((float) ($kpiRow['net_cashflow'] ?? 0), 2),
            ],
            'rows'            => $rows,
        ];
    }

    /**
     * @param array<string, mixed> $filters
     * @param array<string, mixed> $sorting
     * @return array<int, array<string, mixed>>
     */
    public function getExportRows(array $filters, array $sorting = []): array
    {
        $filteredCompiled = $this->buildOuterSummaryQuery($filters, true)->getCompiledSelect();
        $dataBuilder      = $this->db->table("({$filteredCompiled}) export_t");
        $this->applySorting($dataBuilder, $sorting);

        return $dataBuilder->get()->getResultArray();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getKavlingHeader(int $idKavling): ?array
    {
        if ($idKavling <= 0 || ! $this->db->tableExists('kavling')) {
            return null;
        }

        $hasNamaCluster = $this->db->fieldExists('nama_cluster', 'cluster');
        $hasTipeManual  = $this->db->fieldExists('tipe_manual', 'kavling');
        $hasHargaJual   = $this->db->tableExists('hargajual');
        $hasHargaAkhir  = $hasHargaJual && $this->db->fieldExists('harga_akhir', 'kavling');
        $hasMkdtHj      = $hasHargaJual && $this->db->fieldExists('id_hargajual', 'mkdt');
        $hasHjIdTipe    = $hasHargaJual && $this->db->fieldExists('id_tipe', 'hargajual');

        $hjJoinExpr = $this->resolveHargaJualJoin($hasHargaAkhir, $hasMkdtHj);
        $tipeExpr   = $this->resolveTipeExpression($hjJoinExpr, $hasHjIdTipe, $hasTipeManual);
        $noTipeExpr = $this->resolveNoTipeExpression($hjJoinExpr, $hasHjIdTipe);
        $clusterSel = $hasNamaCluster ? 'cl.nama_cluster' : "'' AS nama_cluster";

        $builder = $this->db->table('kavling k')
            ->select("
                k.id_kavling,
                p.id_proyek,
                p.nama_proyek,
                cl.id_cluster,
                {$clusterSel},
                j.id_jalan,
                j.nama_jalan,
                k.no_kavling,
                {$tipeExpr} AS tipe_rumah,
                {$noTipeExpr} AS no_tipe_rumah,
                k.status_kavling,
                m.id_mkdt,
                m.status_mkdt,
                COALESCE(m.is_batal, 0) AS is_batal,
                kon.nama_konsumen
            ", false)
            ->join('jalan j', 'j.id_jalan = k.id_jalan')
            ->join('cluster cl', 'cl.id_cluster = j.id_cluster')
            ->join('proyek p', 'p.id_proyek = cl.id_proyek')
            ->join('tipe t', 't.id_tipe = k.id_tipe', 'left')
            ->join('mkdt m', 'm.id_mkdt = k.id_mkdt', 'left')
            ->join('konsumen kon', 'kon.id_konsumen = m.id_konsumen', 'left');

        if ($hjJoinExpr !== null) {
            $builder->join('hargajual hj', $hjJoinExpr, 'left', false);
            if ($hasHjIdTipe) {
                $builder->join('tipe t_hj', 'CAST(t_hj.id_tipe AS CHAR) = TRIM(hj.id_tipe)', 'left', false);
            }
        }

        $row = $builder->where('k.id_kavling', $idKavling)->get()->getRowArray();

        return $row ?: null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getKavlingCashInDetails(int $idKavling, string $dateFrom = '', string $dateTo = ''): array
    {
        if ($idKavling <= 0 || ! $this->db->tableExists('finance_ledger')) {
            return [];
        }

        $builder = $this->db->table('finance_ledger fl')
            ->select([
                'fl.id',
                'fl.source_type',
                'fl.source_id',
                'fl.tanggal_transaksi',
                'fl.nominal',
                'fl.label',
                'fl.keterangan',
                'lp.payment_type',
            ], false)
            ->join('mkdt m_fl', 'm_fl.id_mkdt = fl.id_mkdt', 'left')
            ->join('log_pembayaran lp', "fl.source_type = 'log_pembayaran' AND lp.id_pembayaran = fl.source_id", 'left', false)
            ->where('fl.direction', 'income')
            ->where('fl.status', 'active')
            ->where('fl.is_deleted', 0)
            ->where('COALESCE(fl.id_kavling, m_fl.id_kavling) =', $idKavling, false)
            ->where("LOWER(COALESCE(fl.label, '')) != 'refund'", null, false)
            ->where("(fl.source_type != 'log_pembayaran' OR (COALESCE(lp.is_deleted, 0) = 0 AND LOWER(COALESCE(lp.payment_type, '')) != 'refund'))", null, false);

        if ($dateFrom !== '') {
            $builder->where('fl.tanggal_transaksi >=', $dateFrom);
        }
        if ($dateTo !== '') {
            $builder->where('fl.tanggal_transaksi <=', $dateTo);
        }

        $rows = $builder
            ->orderBy('fl.tanggal_transaksi', 'DESC')
            ->orderBy('fl.id', 'DESC')
            ->get()
            ->getResultArray();

        $result = [];
        foreach ($rows as $row) {
            $sourceType = (string) ($row['source_type'] ?? '');
            $kategori   = match ($sourceType) {
                'pencairan_akad_payment_detail', 'bank_kpr_disbursement' => 'akad',
                'dana_jaminan' => 'dajam',
                default        => 'pembayaran',
            };
            $kategoriLabel = match ($kategori) {
                'akad'  => 'Pencairan Akad / KPR',
                'dajam' => 'Dana Jaminan',
                default => 'Pembayaran Konsumen',
            };

            $result[] = [
                'id'                => (int) ($row['id'] ?? 0),
                'kategori'          => $kategori,
                'kategori_label'    => $kategoriLabel,
                'source_type'       => $sourceType,
                'source_id'         => (int) ($row['source_id'] ?? 0),
                'tanggal_transaksi' => $row['tanggal_transaksi'] ?? null,
                'label'             => (string) ($row['label'] ?? $kategoriLabel),
                'keterangan'        => (string) ($row['keterangan'] ?? ''),
                'nominal'           => round((float) ($row['nominal'] ?? 0), 2),
            ];
        }

        return $result;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getKavlingCashOutDetails(int $idKavling, string $dateFrom = '', string $dateTo = ''): array
    {
        if ($idKavling <= 0) {
            return [];
        }

        $rows = array_merge(
            $this->getCashoutV2AndKeuanganRows($idKavling, $dateFrom, $dateTo),
            $this->getLedgerCashoutRows($idKavling, $dateFrom, $dateTo),
            $this->getMgmCashoutRows($idKavling, $dateFrom, $dateTo)
        );

        usort($rows, static function (array $a, array $b): int {
            $dateCmp = strcmp((string) ($b['tanggal_transaksi'] ?? ''), (string) ($a['tanggal_transaksi'] ?? ''));
            if ($dateCmp !== 0) {
                return $dateCmp;
            }

            return ((int) ($b['id_cashout'] ?? 0)) <=> ((int) ($a['id_cashout'] ?? 0));
        });

        return $rows;
    }

    /**
     * @param array<string, mixed> $filters
     */
    private function buildOuterSummaryQuery(array $filters, bool $applyStatusAndSearch): BaseBuilder
    {
        $innerCompiled = $this->buildInnerKavlingQuery($filters)->getCompiledSelect();
        $builder       = $this->db->table("({$innerCompiled}) base_t")
            ->select([
                'base_t.*',
                '(base_t.cashin_pembayaran + base_t.cashin_akad + base_t.cashin_dajam) AS total_cashin',
                '(base_t.cashout_keuangan + base_t.cashout_produksi + base_t.cashout_subkon + base_t.cashout_mgm + base_t.cashout_pajak) AS total_cashout',
                '((base_t.cashin_pembayaran + base_t.cashin_akad + base_t.cashin_dajam) - (base_t.cashout_keuangan + base_t.cashout_produksi + base_t.cashout_subkon + base_t.cashout_mgm + base_t.cashout_pajak)) AS net_cashflow',
            ], false);

        if (! $applyStatusAndSearch) {
            return $builder;
        }

        $statusFilter = strtolower(trim((string) ($filters['status_filter'] ?? 'all')));
        switch ($statusFilter) {
            case 'has_transaction':
                $builder->where(
                    '((base_t.cashin_pembayaran + base_t.cashin_akad + base_t.cashin_dajam) > 0 OR (base_t.cashout_keuangan + base_t.cashout_produksi + base_t.cashout_subkon + base_t.cashout_mgm + base_t.cashout_pajak) > 0)',
                    null,
                    false
                );
                break;
            case 'terjual':
                $builder->where('base_t.is_terjual', 1);
                break;
            case 'stock':
                $builder->where('base_t.is_terjual', 0);
                break;
            case 'surplus':
                $builder->where(
                    '((base_t.cashin_pembayaran + base_t.cashin_akad + base_t.cashin_dajam) - (base_t.cashout_keuangan + base_t.cashout_produksi + base_t.cashout_subkon + base_t.cashout_mgm + base_t.cashout_pajak)) > 0',
                    null,
                    false
                );
                break;
            case 'defisit':
                $builder->where(
                    '((base_t.cashin_pembayaran + base_t.cashin_akad + base_t.cashin_dajam) - (base_t.cashout_keuangan + base_t.cashout_produksi + base_t.cashout_subkon + base_t.cashout_mgm + base_t.cashout_pajak)) < 0',
                    null,
                    false
                );
                break;
        }

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $builder->groupStart()
                ->like('base_t.nama_proyek', $search)
                ->orLike('base_t.nama_cluster', $search)
                ->orLike('base_t.nama_jalan', $search)
                ->orLike('base_t.no_kavling', $search)
                ->orLike('base_t.nama_konsumen', $search)
                ->orLike('base_t.tipe_rumah', $search)
                ->groupEnd();
        }

        return $builder;
    }

    /**
     * @param array<string, mixed> $filters
     */
    private function buildInnerKavlingQuery(array $filters): BaseBuilder
    {
        $dateFrom = trim((string) ($filters['date_from'] ?? ''));
        $dateTo   = trim((string) ($filters['date_to'] ?? ''));

        $cashInSubquery = $this->buildCashInSubquery($dateFrom, $dateTo);

        $hasAlokasi = $this->db->tableExists('cashout_alokasi');
        $hasSource  = $this->db->tableExists('cashout_source');
        $subkonType = $this->db->escape(self::SUBKON_SOURCE_TYPE);
        $pajakTypes = implode(', ', array_map(fn (string $t): string => $this->db->escape($t), self::PAJAK_LEDGER_SOURCES));
        $excludedKeuTypes = $subkonType . ', ' . $pajakTypes;

        $cashoutDateFilter = $this->buildDateSql('c.tanggal_bayar', $dateFrom, $dateTo);
        $ledgerDateFilter  = $this->buildDateSql('tanggal_transaksi', $dateFrom, $dateTo);

        if ($hasAlokasi && $hasSource) {
            $coSubquery = "(SELECT ca.id_kavling, SUM(ca.nominal) AS total "
                . "FROM cashout_alokasi ca "
                . "JOIN cashout c ON c.id = ca.id_cashout "
                . "WHERE ca.target_type = 'kavling' AND ca.id_kavling IS NOT NULL "
                . "AND c.is_deleted = 0 AND (c.status IS NULL OR c.status != 'void') "
                . $cashoutDateFilter
                . "AND NOT EXISTS ("
                . "SELECT 1 FROM cashout_source cs_excl "
                . "WHERE cs_excl.id_cashout = c.id AND cs_excl.source_type IN ({$excludedKeuTypes})"
                . ") "
                . "GROUP BY ca.id_kavling) co";

            $skV2Subquery = "(SELECT ca.id_kavling, SUM(ca.nominal) AS total "
                . "FROM cashout_alokasi ca "
                . "JOIN cashout c ON c.id = ca.id_cashout "
                . "WHERE ca.target_type = 'kavling' AND ca.id_kavling IS NOT NULL "
                . "AND c.is_deleted = 0 AND (c.status IS NULL OR c.status != 'void') "
                . $cashoutDateFilter
                . "AND EXISTS ("
                . "SELECT 1 FROM cashout_source cs_sub "
                . "WHERE cs_sub.id_cashout = c.id AND cs_sub.source_type = {$subkonType}"
                . ") "
                . "GROUP BY ca.id_kavling) sk_v2";

            $pjV2Subquery = "(SELECT ca.id_kavling, SUM(ca.nominal) AS total "
                . "FROM cashout_alokasi ca "
                . "JOIN cashout c ON c.id = ca.id_cashout "
                . "WHERE ca.target_type = 'kavling' AND ca.id_kavling IS NOT NULL "
                . "AND c.is_deleted = 0 AND (c.status IS NULL OR c.status != 'void') "
                . $cashoutDateFilter
                . "AND EXISTS ("
                . "SELECT 1 FROM cashout_source cs_pj "
                . "WHERE cs_pj.id_cashout = c.id AND cs_pj.source_type IN ({$pajakTypes})"
                . ") "
                . "GROUP BY ca.id_kavling) pj_v2";
        } elseif ($hasAlokasi) {
            $coSubquery = "(SELECT ca.id_kavling, SUM(ca.nominal) AS total "
                . "FROM cashout_alokasi ca "
                . "JOIN cashout c ON c.id = ca.id_cashout "
                . "WHERE ca.target_type = 'kavling' AND ca.id_kavling IS NOT NULL "
                . "AND c.is_deleted = 0 AND (c.status IS NULL OR c.status != 'void') "
                . $cashoutDateFilter
                . "GROUP BY ca.id_kavling) co";
            $skV2Subquery = null;
            $pjV2Subquery = null;
        } else {
            $coSubquery = "(SELECT c.id_kavling, SUM(c.nominal) AS total "
                . "FROM cashout c "
                . "WHERE c.is_deleted = 0 AND c.id_kavling IS NOT NULL "
                . $cashoutDateFilter
                . "GROUP BY c.id_kavling) co";
            $skV2Subquery = null;
            $pjV2Subquery = null;
        }

        $totalSubkonSelect = $skV2Subquery !== null
            ? '(COALESCE(sk.total, 0) + COALESCE(sk_v2.total, 0)) AS cashout_subkon'
            : 'COALESCE(sk.total, 0) AS cashout_subkon';

        $totalPajakSelect = $pjV2Subquery !== null
            ? '(COALESCE(pj.total, 0) + COALESCE(pj_v2.total, 0)) AS cashout_pajak'
            : 'COALESCE(pj.total, 0) AS cashout_pajak';

        $hasNamaCluster = $this->db->fieldExists('nama_cluster', 'cluster');
        $hasTipeManual  = $this->db->fieldExists('tipe_manual', 'kavling');
        $hasHargaJual   = $this->db->tableExists('hargajual');
        $hasHargaAkhir  = $hasHargaJual && $this->db->fieldExists('harga_akhir', 'kavling');
        $hasMkdtHj      = $hasHargaJual && $this->db->fieldExists('id_hargajual', 'mkdt');
        $hasHjIdTipe    = $hasHargaJual && $this->db->fieldExists('id_tipe', 'hargajual');

        $hjJoinExpr = $this->resolveHargaJualJoin($hasHargaAkhir, $hasMkdtHj);
        $tipeExpr   = $this->resolveTipeExpression($hjJoinExpr, $hasHjIdTipe, $hasTipeManual);
        $noTipeExpr = $this->resolveNoTipeExpression($hjJoinExpr, $hasHjIdTipe);
        $clusterSel = $hasNamaCluster ? 'cl.nama_cluster' : "'' AS nama_cluster";

        $hasFinanceLedger   = $this->db->tableExists('finance_ledger');
        $hasReferralBonuses = $this->db->tableExists('referral_bonuses');

        $cashinSelect = $cashInSubquery !== null
            ? 'COALESCE(ci.cashin_pembayaran, 0) AS cashin_pembayaran, COALESCE(ci.cashin_akad, 0) AS cashin_akad, COALESCE(ci.cashin_dajam, 0) AS cashin_dajam'
            : '0 AS cashin_pembayaran, 0 AS cashin_akad, 0 AS cashin_dajam';
        $produksiSelect = $hasFinanceLedger ? 'COALESCE(pr.total, 0) AS cashout_produksi' : '0 AS cashout_produksi';
        $subkonSelect   = $hasFinanceLedger ? $totalSubkonSelect : ($skV2Subquery !== null ? 'COALESCE(sk_v2.total, 0) AS cashout_subkon' : '0 AS cashout_subkon');
        $pajakSelect    = $hasFinanceLedger ? $totalPajakSelect : ($pjV2Subquery !== null ? 'COALESCE(pj_v2.total, 0) AS cashout_pajak' : '0 AS cashout_pajak');
        $mgmSelect      = $hasReferralBonuses ? 'COALESCE(mgm.total, 0) AS cashout_mgm' : '0 AS cashout_mgm';

        $builder = $this->db->table('kavling k')
            ->select("
                k.id_kavling,
                p.id_proyek,
                p.nama_proyek,
                cl.id_cluster,
                {$clusterSel},
                j.id_jalan,
                j.nama_jalan,
                k.no_kavling,
                {$tipeExpr} AS tipe_rumah,
                {$noTipeExpr} AS no_tipe_rumah,
                k.status_kavling,
                m.id_mkdt,
                m.status_mkdt,
                CASE WHEN k.id_mkdt IS NOT NULL AND m.id_mkdt IS NOT NULL AND COALESCE(m.is_batal, 0) = 0 AND COALESCE(m.status_mkdt, '') != 'Batal' THEN 1 ELSE 0 END AS is_terjual,
                COALESCE(kon.nama_konsumen, '') AS nama_konsumen,
                {$cashinSelect},
                COALESCE(co.total, 0) AS cashout_keuangan,
                {$produksiSelect},
                {$subkonSelect},
                {$mgmSelect},
                {$pajakSelect}
            ", false)
            ->join('jalan j', 'j.id_jalan = k.id_jalan')
            ->join('cluster cl', 'cl.id_cluster = j.id_cluster')
            ->join('proyek p', 'p.id_proyek = cl.id_proyek')
            ->join('tipe t', 't.id_tipe = k.id_tipe', 'left')
            ->join('mkdt m', 'm.id_mkdt = k.id_mkdt', 'left')
            ->join('konsumen kon', 'kon.id_konsumen = m.id_konsumen', 'left');

        if ($hjJoinExpr !== null) {
            $builder->join('hargajual hj', $hjJoinExpr, 'left', false);
            if ($hasHjIdTipe) {
                $builder->join('tipe t_hj', 'CAST(t_hj.id_tipe AS CHAR) = TRIM(hj.id_tipe)', 'left', false);
            }
        }

        if ($cashInSubquery !== null) {
            $builder->join($cashInSubquery, 'ci.id_kavling = k.id_kavling', 'left', false);
        }

        $builder->join($coSubquery, 'co.id_kavling = k.id_kavling', 'left', false);

        if ($hasFinanceLedger) {
            $builder
                ->join(
                    "(SELECT id_kavling, SUM(nominal) AS total FROM finance_ledger "
                    . "WHERE direction = 'expense' AND source_type = 'bayar_produksi' "
                    . "AND status = 'active' AND is_deleted = 0 AND id_kavling IS NOT NULL "
                    . $ledgerDateFilter
                    . "GROUP BY id_kavling) pr",
                    'pr.id_kavling = k.id_kavling',
                    'left',
                    false
                )
                ->join(
                    "(SELECT id_kavling, SUM(nominal) AS total FROM finance_ledger "
                    . "WHERE direction = 'expense' AND source_type = 'cashout_subkon_allocation' "
                    . "AND status = 'active' AND is_deleted = 0 AND id_kavling IS NOT NULL "
                    . $ledgerDateFilter
                    . "GROUP BY id_kavling) sk",
                    'sk.id_kavling = k.id_kavling',
                    'left',
                    false
                )
                ->join(
                    "(SELECT id_kavling, SUM(nominal) AS total FROM finance_ledger "
                    . "WHERE direction = 'expense' AND source_type IN ('pajak_pph42', 'pajak_ppn') "
                    . "AND status = 'active' AND is_deleted = 0 AND id_kavling IS NOT NULL "
                    . $ledgerDateFilter
                    . "GROUP BY id_kavling) pj",
                    'pj.id_kavling = k.id_kavling',
                    'left',
                    false
                );
        }

        if ($skV2Subquery !== null) {
            $builder->join($skV2Subquery, 'sk_v2.id_kavling = k.id_kavling', 'left', false);
        }
        if ($pjV2Subquery !== null) {
            $builder->join($pjV2Subquery, 'pj_v2.id_kavling = k.id_kavling', 'left', false);
        }

        if ($hasReferralBonuses) {
            $mgmDateFilter = $this->buildDateSql('COALESCE(rb.tanggal_cair_keuangan, DATE(rb.cair_keuangan_at))', $dateFrom, $dateTo);
            $builder->join(
                '(SELECT kv.id_kavling, SUM(rb.nominal_cair_keuangan) AS total '
                . 'FROM referral_bonuses rb '
                . 'JOIN referrals r ON r.id = rb.id_referral '
                . 'JOIN kavling kv ON kv.id_mkdt = r.id_mkdt_referred '
                . 'WHERE rb.cair_keuangan_at IS NOT NULL AND rb.nominal_cair_keuangan > 0 '
                . $mgmDateFilter
                . 'GROUP BY kv.id_kavling) mgm',
                'mgm.id_kavling = k.id_kavling',
                'left',
                false
            );
        }

        if ($this->db->fieldExists('deleted_at', 'proyek')) {
            $builder->where('p.deleted_at', null);
        }
        if ($this->db->fieldExists('deleted_at', 'cluster')) {
            $builder->where('cl.deleted_at', null);
        }
        if ($this->db->fieldExists('deleted_at', 'jalan')) {
            $builder->where('j.deleted_at', null);
        }

        $idProyek = isset($filters['id_proyek']) && $filters['id_proyek'] !== '' ? (int) $filters['id_proyek'] : 0;
        if ($idProyek > 0) {
            $builder->where('p.id_proyek', $idProyek);
        }

        $idCluster = isset($filters['id_cluster']) && $filters['id_cluster'] !== '' ? (int) $filters['id_cluster'] : 0;
        if ($idCluster > 0) {
            $builder->where('cl.id_cluster', $idCluster);
        }

        $idJalan = isset($filters['id_jalan']) && $filters['id_jalan'] !== '' ? (int) $filters['id_jalan'] : 0;
        if ($idJalan > 0) {
            $builder->where('j.id_jalan', $idJalan);
        }

        return $builder;
    }

    private function buildCashInSubquery(string $dateFrom, string $dateTo): ?string
    {
        if (! $this->db->tableExists('finance_ledger')) {
            return null;
        }

        $dateFilter = $this->buildDateSql('fl.tanggal_transaksi', $dateFrom, $dateTo);

        return "(SELECT "
            . "COALESCE(fl.id_kavling, m_fl.id_kavling) AS id_kavling, "
            . "SUM(CASE WHEN fl.source_type = 'log_pembayaran' THEN fl.nominal ELSE 0 END) AS cashin_pembayaran, "
            . "SUM(CASE WHEN fl.source_type IN ('pencairan_akad_payment_detail', 'bank_kpr_disbursement') THEN fl.nominal ELSE 0 END) AS cashin_akad, "
            . "SUM(CASE WHEN fl.source_type = 'dana_jaminan' THEN fl.nominal ELSE 0 END) AS cashin_dajam "
            . "FROM finance_ledger fl "
            . "LEFT JOIN mkdt m_fl ON m_fl.id_mkdt = fl.id_mkdt "
            . "LEFT JOIN log_pembayaran lp ON fl.source_type = 'log_pembayaran' AND lp.id_pembayaran = fl.source_id "
            . "WHERE fl.direction = 'income' "
            . "AND fl.status = 'active' "
            . "AND fl.is_deleted = 0 "
            . "AND COALESCE(fl.id_kavling, m_fl.id_kavling) IS NOT NULL "
            . "AND LOWER(COALESCE(fl.label, '')) != 'refund' "
            . "AND (fl.source_type != 'log_pembayaran' OR (COALESCE(lp.is_deleted, 0) = 0 AND LOWER(COALESCE(lp.payment_type, '')) != 'refund')) "
            . $dateFilter
            . "GROUP BY COALESCE(fl.id_kavling, m_fl.id_kavling)) ci";
    }

    private function buildDateSql(string $column, string $dateFrom, string $dateTo): string
    {
        $sql = '';
        if ($dateFrom !== '') {
            $sql .= "AND {$column} >= " . $this->db->escape($dateFrom) . ' ';
        }
        if ($dateTo !== '') {
            $sql .= "AND {$column} <= " . $this->db->escape($dateTo) . ' ';
        }

        return $sql;
    }

    /**
     * @param array<string, mixed> $sorting
     */
    private function applySorting(BaseBuilder $builder, array $sorting): void
    {
        $orderBy  = (string) ($sorting['order_by'] ?? 'default');
        $orderDir = strtoupper((string) ($sorting['order_dir'] ?? 'ASC')) === 'DESC' ? 'DESC' : 'ASC';

        $allowed = [
            'nama_proyek'       => 'nama_proyek',
            'nama_cluster'      => 'nama_cluster',
            'nama_konsumen'     => 'nama_konsumen',
            'status_mkdt'       => 'status_mkdt',
            'cashin_pembayaran' => 'cashin_pembayaran',
            'cashin_akad'       => 'cashin_akad',
            'cashin_dajam'      => 'cashin_dajam',
            'total_cashin'      => 'total_cashin',
            'cashout_keuangan'  => 'cashout_keuangan',
            'cashout_produksi'  => 'cashout_produksi',
            'cashout_subkon'    => 'cashout_subkon',
            'cashout_mgm'       => 'cashout_mgm',
            'cashout_pajak'     => 'cashout_pajak',
            'total_cashout'     => 'total_cashout',
            'net_cashflow'      => 'net_cashflow',
        ];

        if ($orderBy === 'alamat_kavling') {
            $builder->orderBy('nama_jalan', $orderDir)
                ->orderBy('ABS(no_kavling)', $orderDir, false)
                ->orderBy('no_kavling', $orderDir);
            return;
        }

        if (isset($allowed[$orderBy])) {
            $builder->orderBy($allowed[$orderBy], $orderDir);
        } else {
            $builder->orderBy('nama_proyek', 'ASC')
                ->orderBy('nama_jalan', 'ASC')
                ->orderBy('ABS(no_kavling)', 'ASC', false)
                ->orderBy('no_kavling', 'ASC');
            return;
        }

        $builder->orderBy('id_kavling', 'ASC');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function getCashoutV2AndKeuanganRows(int $idKavling, string $dateFrom, string $dateTo): array
    {
        $rows = [];

        if ($this->db->tableExists('cashout_alokasi')) {
            $select = [
                'c.id',
                'c.id AS id_cashout',
                'ca.nominal',
                'c.total AS total_header',
                'c.tanggal_bayar',
                'c.keterangan',
                'c.no_voucher',
                'c.id_coa',
                'c.coa_no_akun',
                'c.coa_nama_akun',
                'c.id_coa_kas',
                'c.penerima',
                'c.lampiran_path',
                'c.lampiran_name',
                'ca.allocation_type',
                'lc.item',
            ];

            $builder = $this->db->table('cashout_alokasi ca')
                ->join('cashout c', 'c.id = ca.id_cashout')
                ->join('list_cashout lc', 'lc.id = c.id_item_cashout', 'left');

            if ($this->db->tableExists('coa')) {
                $builder->join('coa coa', 'coa.id = c.id_coa', 'left')
                    ->join('coa ck', 'ck.id = c.id_coa_kas', 'left');
                $select[] = 'coa.no_akun AS master_coa_no_akun';
                $select[] = 'coa.nama_akun AS master_coa_nama_akun';
                $select[] = 'ck.no_akun AS coa_kas_no_akun';
                $select[] = 'ck.nama_akun AS coa_kas_nama_akun';
            }

            $builder->select($select)
                ->where('ca.target_type', 'kavling')
                ->where('ca.id_kavling', $idKavling)
                ->where('c.is_deleted', 0)
                ->groupStart()
                    ->where('c.status', null)
                    ->orWhere('c.status !=', 'void')
                ->groupEnd();

            if ($dateFrom !== '') {
                $builder->where('c.tanggal_bayar >=', $dateFrom);
            }
            if ($dateTo !== '') {
                $builder->where('c.tanggal_bayar <=', $dateTo);
            }

            $cashoutRows = $builder->get()->getResult();

            $cashoutIds = array_values(array_unique(array_filter(
                array_map(static fn (object $r): int => (int) ($r->id ?? 0), $cashoutRows),
                static fn (int $id): bool => $id > 0
            )));

            $kavlingCountMap  = [];
            $subkonCashoutMap = [];
            $pajakCashoutMap  = [];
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

                if ($this->db->tableExists('cashout_source')) {
                    $sourceRepo = new CashoutSourceRepository($this->db);
                    foreach ($sourceRepo->getCashoutIdsBySourceType(self::SUBKON_SOURCE_TYPE, $cashoutIds) as $subCid) {
                        $subkonCashoutMap[$subCid] = true;
                    }
                    foreach (self::PAJAK_LEDGER_SOURCES as $pajakSourceType) {
                        foreach ($sourceRepo->getCashoutIdsBySourceType($pajakSourceType, $cashoutIds) as $pjCid) {
                            $pajakCashoutMap[$pjCid] = true;
                        }
                    }
                }
            }

            foreach ($cashoutRows as $row) {
                $cid            = (int) ($row->id ?? 0);
                $isPajakSource  = isset($pajakCashoutMap[$cid]);
                $isSubkonSource = ! $isPajakSource && isset($subkonCashoutMap[$cid]);

                $kategori = $isPajakSource ? 'pajak' : ($isSubkonSource ? 'subkon' : 'keuangan');
                $departemen = $isPajakSource ? 'Pajak' : ($isSubkonSource ? 'Subkon' : 'Keuangan');
                $defaultLabel = $isPajakSource ? 'Pembayaran Pajak' : ($isSubkonSource ? 'Pembayaran Subkon' : 'Cashout Keuangan');
                $sourceType = $isPajakSource ? 'cashout_pajak_v2' : ($isSubkonSource ? 'cashout_subkon_v2' : 'cashout_keuangan');

                $totalHeader = round((float) ($row->total_header ?? 0), 2);
                $coaNoAkun   = $this->nullableString($row->coa_no_akun ?? null)
                    ?? $this->nullableString($row->master_coa_no_akun ?? null);
                $coaNamaAkun = $this->nullableString($row->coa_nama_akun ?? null)
                    ?? $this->nullableString($row->master_coa_nama_akun ?? null);

                $rows[] = [
                    'kategori'          => $kategori,
                    'departemen'        => $departemen,
                    'source_type'       => $sourceType,
                    'id_cashout'        => $cid,
                    'tanggal_transaksi' => $row->tanggal_bayar ?? null,
                    'item'              => $row->item ?: $defaultLabel,
                    'keterangan'        => (string) ($row->keterangan ?? ''),
                    'nominal'           => round((float) ($row->nominal ?? 0), 2),
                    'no_voucher'        => $this->nullableString($row->no_voucher ?? null),
                    'coa_no_akun'       => $coaNoAkun,
                    'coa_nama_akun'     => $coaNamaAkun,
                    'coa_kas_no_akun'   => $this->nullableString($row->coa_kas_no_akun ?? null),
                    'coa_kas_nama_akun' => $this->nullableString($row->coa_kas_nama_akun ?? null),
                    'penerima'          => $this->nullableString($row->penerima ?? null),
                    'allocation_type'   => $this->nullableString($row->allocation_type ?? null) ?? 'direct',
                    'total_header'      => $totalHeader > 0 ? $totalHeader : round((float) ($row->nominal ?? 0), 2),
                    'kavling_count'     => $kavlingCountMap[$cid] ?? 1,
                    'lampiran_path'     => $this->nullableString($row->lampiran_path ?? null),
                    'lampiran_name'     => $this->nullableString($row->lampiran_name ?? null),
                    'lampiran_url'      => null,
                    'lampiran_download_url' => null,
                ];
            }

            return $rows;
        }

        if ($this->db->tableExists('cashout')) {
            $builder = $this->db->table('cashout c')
                ->select('c.id, c.nominal, c.tanggal_bayar, c.keterangan, lc.item')
                ->join('list_cashout lc', 'lc.id = c.id_item_cashout', 'left')
                ->where('c.id_kavling', $idKavling)
                ->where('c.is_deleted', 0);

            if ($dateFrom !== '') {
                $builder->where('c.tanggal_bayar >=', $dateFrom);
            }
            if ($dateTo !== '') {
                $builder->where('c.tanggal_bayar <=', $dateTo);
            }

            foreach ($builder->get()->getResult() as $row) {
                $rows[] = [
                    'kategori'          => 'keuangan',
                    'departemen'        => 'Keuangan',
                    'source_type'       => 'cashout_keuangan',
                    'id_cashout'        => (int) ($row->id ?? 0),
                    'tanggal_transaksi' => $row->tanggal_bayar ?? null,
                    'item'              => $row->item ?: 'Cashout Keuangan',
                    'keterangan'        => (string) ($row->keterangan ?? ''),
                    'nominal'           => round((float) ($row->nominal ?? 0), 2),
                    'no_voucher'        => null,
                    'coa_no_akun'       => null,
                    'coa_nama_akun'     => null,
                    'coa_kas_no_akun'   => null,
                    'coa_kas_nama_akun' => null,
                    'penerima'          => null,
                    'allocation_type'   => 'direct',
                    'total_header'      => round((float) ($row->nominal ?? 0), 2),
                    'kavling_count'     => 1,
                    'lampiran_path'     => null,
                    'lampiran_name'     => null,
                    'lampiran_url'      => null,
                    'lampiran_download_url' => null,
                ];
            }
        }

        return $rows;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function getLedgerCashoutRows(int $idKavling, string $dateFrom, string $dateTo): array
    {
        if (! $this->db->tableExists('finance_ledger')) {
            return [];
        }

        $sources = array_merge(self::CASHOUT_LEDGER_SOURCES, self::PAJAK_LEDGER_SOURCES);
        $builder = $this->db->table('finance_ledger')
            ->select('nominal, tanggal_transaksi, label, keterangan, source_type')
            ->where('id_kavling', $idKavling)
            ->where('direction', 'expense')
            ->whereIn('source_type', $sources)
            ->where('status', 'active')
            ->where('is_deleted', 0);

        if ($dateFrom !== '') {
            $builder->where('tanggal_transaksi >=', $dateFrom);
        }
        if ($dateTo !== '') {
            $builder->where('tanggal_transaksi <=', $dateTo);
        }

        $rows = [];
        foreach ($builder->get()->getResult() as $row) {
            $sourceType = (string) ($row->source_type ?? '');
            $kategori   = match ($sourceType) {
                'bayar_produksi'            => 'produksi',
                'cashout_subkon_allocation' => 'subkon',
                default                     => 'pajak',
            };
            $departemen = match ($kategori) {
                'produksi' => 'Produksi',
                'subkon'   => 'Subkon',
                default    => 'Pajak',
            };

            $rows[] = [
                'kategori'          => $kategori,
                'departemen'        => $departemen,
                'source_type'       => $sourceType,
                'id_cashout'        => null,
                'tanggal_transaksi' => $row->tanggal_transaksi ?? null,
                'item'              => (string) ($row->label ?? $departemen),
                'keterangan'        => (string) ($row->keterangan ?? ''),
                'nominal'           => round((float) ($row->nominal ?? 0), 2),
                'no_voucher'        => null,
                'coa_no_akun'       => null,
                'coa_nama_akun'     => null,
                'coa_kas_no_akun'   => null,
                'coa_kas_nama_akun' => null,
                'penerima'          => null,
                'allocation_type'   => null,
                'total_header'      => null,
                'kavling_count'     => null,
                'lampiran_path'     => null,
                'lampiran_name'     => null,
                'lampiran_url'      => null,
                'lampiran_download_url' => null,
            ];
        }

        return $rows;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function getMgmCashoutRows(int $idKavling, string $dateFrom, string $dateTo): array
    {
        if (! $this->db->tableExists('referral_bonuses')) {
            return [];
        }

        $builder = $this->db->table('referral_bonuses rb')
            ->select('rb.nominal_cair_keuangan, rb.tanggal_cair_keuangan, rb.cair_keuangan_at, rb.keterangan, st.nama_tahapan')
            ->join('referrals r', 'r.id = rb.id_referral')
            ->join('kavling kv', 'kv.id_mkdt = r.id_mkdt_referred')
            ->join('referral_bonus_stages st', 'st.id = rb.id_stage', 'left')
            ->where('kv.id_kavling', $idKavling)
            ->where('rb.cair_keuangan_at IS NOT NULL', null, false)
            ->where('rb.nominal_cair_keuangan >', 0);

        if ($dateFrom !== '') {
            $builder->where('COALESCE(rb.tanggal_cair_keuangan, DATE(rb.cair_keuangan_at)) >=', $dateFrom, false);
        }
        if ($dateTo !== '') {
            $builder->where('COALESCE(rb.tanggal_cair_keuangan, DATE(rb.cair_keuangan_at)) <=', $dateTo, false);
        }

        $rows = [];
        foreach ($builder->get()->getResult() as $row) {
            $label = 'Member Get Member - ' . ($row->nama_tahapan ?: 'Bonus');
            $tgl   = $row->tanggal_cair_keuangan ?: substr((string) $row->cair_keuangan_at, 0, 10);

            $rows[] = [
                'kategori'          => 'mgm',
                'departemen'        => 'MGM',
                'source_type'       => 'member_get_member',
                'id_cashout'        => null,
                'tanggal_transaksi' => $tgl,
                'item'              => $label,
                'keterangan'        => (string) ($row->keterangan ?? ''),
                'nominal'           => round((float) ($row->nominal_cair_keuangan ?? 0), 2),
                'no_voucher'        => null,
                'coa_no_akun'       => null,
                'coa_nama_akun'     => null,
                'coa_kas_no_akun'   => null,
                'coa_kas_nama_akun' => null,
                'penerima'          => null,
                'allocation_type'   => null,
                'total_header'      => null,
                'kavling_count'     => null,
                'lampiran_path'     => null,
                'lampiran_name'     => null,
                'lampiran_url'      => null,
                'lampiran_download_url' => null,
            ];
        }

        return $rows;
    }

    private function resolveHargaJualJoin(bool $hasHargaAkhir, bool $hasMkdtHj): ?string
    {
        if ($hasHargaAkhir && $hasMkdtHj) {
            return 'hj.id = COALESCE(NULLIF(k.harga_akhir, 0), NULLIF(m.id_hargajual, 0))';
        }
        if ($hasHargaAkhir) {
            return 'hj.id = k.harga_akhir';
        }
        if ($hasMkdtHj) {
            return 'hj.id = m.id_hargajual';
        }

        return null;
    }

    private function resolveTipeExpression(?string $hjJoinExpr, bool $hasHjIdTipe, bool $hasTipeManual): string
    {
        $parts = [];
        if ($hjJoinExpr !== null && $hasHjIdTipe) {
            $parts[] = "NULLIF(TRIM(t_hj.tipe_rumah), '')";
            $parts[] = "NULLIF(TRIM(hj.id_tipe), '')";
        }
        $parts[] = "NULLIF(TRIM(t.tipe_rumah), '')";
        if ($hasTipeManual) {
            $parts[] = "NULLIF(TRIM(k.tipe_manual), '')";
        }

        return 'COALESCE(' . implode(', ', $parts) . ", '')";
    }

    private function resolveNoTipeExpression(?string $hjJoinExpr, bool $hasHjIdTipe): string
    {
        if ($hjJoinExpr !== null && $hasHjIdTipe) {
            return "COALESCE(NULLIF(TRIM(t_hj.no_tipe_rumah), ''), NULLIF(TRIM(t.no_tipe_rumah), ''), '')";
        }

        return "COALESCE(NULLIF(TRIM(t.no_tipe_rumah), ''), '')";
    }

    private function nullableString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $str = trim((string) $value);

        return $str === '' ? null : $str;
    }
}
