<?php

namespace App\Repositories\Keuangan\Cashout;

use App\Repositories\Keuangan\CashoutSourceRepository;
use CodeIgniter\Database\BaseConnection;

class CashoutKavlingRepo
{
    private const CASHOUT_LEDGER_SOURCES = ['bayar_produksi', 'cashout_subkon_allocation'];
    private const PAJAK_LEDGER_SOURCES = ['pajak_pph42', 'pajak_ppn'];
    private const SUBKON_SOURCE_TYPE = 'cashout_subkon_detail';

    protected BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? \Config\Database::connect();
    }

    public function getDataTables(array $var): array
    {
        $search = trim((string) ($var['search']['value'] ?? ''));
        $idProyek = $var['id_proyek'] ?? null;
        $idCluster = ! empty($var['id_cluster']) ? (int) $var['id_cluster'] : null;
        $idJalan = ! empty($var['id_jalan']) ? (int) $var['id_jalan'] : null;

        $recordsTotal = $this->countDataTables('', $idProyek);
        $recordsFiltered = $this->countDataTables($search, $idProyek, $idCluster, $idJalan);

        $builder = $this->dataTablesBaseQuery($search, $idProyek, $idCluster, $idJalan);
        $builder->orderBy('j.nama_jalan', 'ASC')->orderBy('ABS(k.no_kavling)', 'ASC')->orderBy('k.no_kavling', 'ASC');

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

    private function countDataTables(string $search = '', $idProyek = null, ?int $idCluster = null, ?int $idJalan = null): int
    {
        $countBuilder = $this->db->table('(' . $this->dataTablesBaseQuery($search, $idProyek, $idCluster, $idJalan)->getCompiledSelect() . ') t');
        return (int) ($countBuilder->select('COUNT(*) as total')->get()->getRow()->total ?? 0);
    }

    private function dataTablesBaseQuery(string $search = '', $idProyek = null, ?int $idCluster = null, ?int $idJalan = null)
    {
        $hasAlokasi = $this->db->tableExists('cashout_alokasi');
        $hasSource  = $this->db->tableExists('cashout_source');
        $subkonType = $this->db->escape(self::SUBKON_SOURCE_TYPE);
        $pajakTypes = implode(', ', array_map(fn (string $t): string => $this->db->escape($t), self::PAJAK_LEDGER_SOURCES));
        $excludedKeuTypes = $subkonType . ', ' . $pajakTypes;

        if ($hasAlokasi && $hasSource) {
            $coSubquery = "(SELECT ca.id_kavling, SUM(ca.nominal) AS total "
                . "FROM cashout_alokasi ca "
                . "JOIN cashout c ON c.id = ca.id_cashout "
                . "WHERE ca.target_type = 'kavling' AND ca.id_kavling IS NOT NULL "
                . "AND c.is_deleted = 0 AND (c.status IS NULL OR c.status != 'void') "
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
                . "GROUP BY ca.id_kavling) co";
            $skV2Subquery = null;
            $pjV2Subquery = null;
        } else {
            $coSubquery   = '(SELECT id_kavling, SUM(nominal) AS total FROM cashout WHERE is_deleted = 0 GROUP BY id_kavling) co';
            $skV2Subquery = null;
            $pjV2Subquery = null;
        }

        $totalSubkonSelect = $skV2Subquery !== null
            ? '(COALESCE(sk.total, 0) + COALESCE(sk_v2.total, 0)) AS total_subkon'
            : 'COALESCE(sk.total, 0) AS total_subkon';

        $totalPajakSelect = $pjV2Subquery !== null
            ? '(COALESCE(pj.total, 0) + COALESCE(pj_v2.total, 0)) AS total_pajak'
            : 'COALESCE(pj.total, 0) AS total_pajak';

        $hasNamaCluster = $this->db->fieldExists('nama_cluster', 'cluster');
        $hasTipeManual  = $this->db->fieldExists('tipe_manual', 'kavling');
        $hasHargaJual   = $this->db->tableExists('hargajual');
        $hasHargaAkhir  = $hasHargaJual && $this->db->fieldExists('harga_akhir', 'kavling');
        $hasMkdtHj      = $hasHargaJual && $this->db->fieldExists('id_hargajual', 'mkdt');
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

        $noTipeExpr = ($hjJoinExpr !== null && $hasHjIdTipe)
            ? "COALESCE(NULLIF(TRIM(t_hj.no_tipe_rumah), ''), NULLIF(TRIM(t.no_tipe_rumah), ''), '')"
            : "COALESCE(NULLIF(TRIM(t.no_tipe_rumah), ''), '')";

        $builder = $this->db->table('kavling k')
            ->select("
                k.id_kavling,
                j.id_jalan,
                j.nama_jalan,
                k.no_kavling,
                cl.id_cluster,
                {$namaClusterSelect},
                {$tipeExpr} AS tipe_rumah,
                {$tipeExpr} AS nama_tipe,
                {$noTipeExpr} AS no_tipe_rumah,
                m.id_mkdt,
                m.status_mkdt,
                kon.nama_konsumen,
                COALESCE(co.total, 0) AS total_cashout_keu,
                COALESCE(pr.total, 0) AS total_produksi,
                {$totalSubkonSelect},
                COALESCE(mgm.total, 0) AS total_mgm,
                {$totalPajakSelect}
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

        $builder
            ->join(
                $coSubquery,
                'co.id_kavling = k.id_kavling',
                'left',
                false
            )
            ->join(
                "(SELECT id_kavling, SUM(nominal) AS total FROM finance_ledger WHERE direction = 'expense' AND source_type = 'bayar_produksi' AND status = 'active' AND is_deleted = 0 GROUP BY id_kavling) pr",
                'pr.id_kavling = k.id_kavling',
                'left',
                false
            )
            ->join(
                "(SELECT id_kavling, SUM(nominal) AS total FROM finance_ledger WHERE direction = 'expense' AND source_type = 'cashout_subkon_allocation' AND status = 'active' AND is_deleted = 0 GROUP BY id_kavling) sk",
                'sk.id_kavling = k.id_kavling',
                'left',
                false
            );

        if ($skV2Subquery !== null) {
            $builder->join(
                $skV2Subquery,
                'sk_v2.id_kavling = k.id_kavling',
                'left',
                false
            );
        }

        if ($pjV2Subquery !== null) {
            $builder->join(
                $pjV2Subquery,
                'pj_v2.id_kavling = k.id_kavling',
                'left',
                false
            );
        }

        $builder
            ->join(
                "(SELECT id_kavling, SUM(nominal) AS total FROM finance_ledger WHERE direction = 'expense' AND source_type IN ('pajak_pph42', 'pajak_ppn') AND status = 'active' AND is_deleted = 0 GROUP BY id_kavling) pj",
                'pj.id_kavling = k.id_kavling',
                'left',
                false
            )
            ->join(
                '(SELECT kv.id_kavling, SUM(rb.nominal_cair_keuangan) AS total '
                . 'FROM referral_bonuses rb '
                . 'JOIN referrals r ON r.id = rb.id_referral '
                . 'JOIN kavling kv ON kv.id_mkdt = r.id_mkdt_referred '
                . 'WHERE rb.cair_keuangan_at IS NOT NULL AND rb.nominal_cair_keuangan > 0 '
                . 'GROUP BY kv.id_kavling) mgm',
                'mgm.id_kavling = k.id_kavling',
                'left',
                false
            )
            ->where('p.id_proyek', $idProyek);

        if ($idCluster !== null && $idCluster > 0) {
            $builder->where('cl.id_cluster', $idCluster);
        }

        if ($idJalan !== null && $idJalan > 0) {
            $builder->where('j.id_jalan', $idJalan);
        }

        if ($search !== '') {
            $builder->groupStart()
                ->like('j.nama_jalan', $search)
                ->orLike('k.no_kavling', $search)
                ->orLike('kon.nama_konsumen', $search);
            if ($hasNamaCluster) {
                $builder->orLike('cl.nama_cluster', $search);
            }
            $builder->groupEnd();
        }

        return $builder;
    }

    public function getDetailList(int $idKavling): array
    {
        $rows = array_merge($this->getCashoutRowsByKavling($idKavling), $this->getPajakRowsByKavling($idKavling));
        usort($rows, static fn ($a, $b) => strcmp((string) $b->tanggal_transaksi, (string) $a->tanggal_transaksi));

        return array_map(static function ($row) {
            $hasCashoutV2Meta = in_array($row->source_type ?? '', ['cashout_keuangan', 'cashout_subkon_v2', 'cashout_pajak_v2'], true);

            return (object) [
                'tanggal'           => $row->tanggal_transaksi,
                'nominal'           => $row->nominal,
                'keterangan'        => $row->keterangan,
                'departemen'        => $row->departemen,
                'item'              => $row->label,
                'source_type'       => $row->source_type ?? null,
                'id_cashout'        => $hasCashoutV2Meta ? ($row->id_cashout ?? null) : null,
                'no_voucher'        => $hasCashoutV2Meta ? ($row->no_voucher ?? null) : null,
                'coa_no_akun'       => $hasCashoutV2Meta ? ($row->coa_no_akun ?? null) : null,
                'coa_nama_akun'     => $hasCashoutV2Meta ? ($row->coa_nama_akun ?? null) : null,
                'coa_kas_no_akun'   => $hasCashoutV2Meta ? ($row->coa_kas_no_akun ?? null) : null,
                'coa_kas_nama_akun' => $hasCashoutV2Meta ? ($row->coa_kas_nama_akun ?? null) : null,
                'penerima'          => $hasCashoutV2Meta ? ($row->penerima ?? null) : null,
                'allocation_type'   => $hasCashoutV2Meta ? ($row->allocation_type ?? null) : null,
                'total_header'      => $hasCashoutV2Meta ? ($row->total_header ?? null) : null,
                'kavling_count'     => $hasCashoutV2Meta ? ($row->kavling_count ?? null) : null,
                'lampiran_path'     => $hasCashoutV2Meta ? ($row->lampiran_path ?? null) : null,
                'lampiran_name'     => $hasCashoutV2Meta ? ($row->lampiran_name ?? null) : null,
            ];
        }, $rows);
    }

    public function getCashoutRowsByKavling(int $idKavling): array
    {
        if ($idKavling <= 0) {
            return [];
        }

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
                $builder
                    ->join('coa coa', 'coa.id = c.id_coa', 'left')
                    ->join('coa ck', 'ck.id = c.id_coa_kas', 'left');
                $select[] = 'coa.no_akun AS master_coa_no_akun';
                $select[] = 'coa.nama_akun AS master_coa_nama_akun';
                $select[] = 'ck.no_akun AS coa_kas_no_akun';
                $select[] = 'ck.nama_akun AS coa_kas_nama_akun';
            }

            $cashoutRows = $builder
                ->select($select)
                ->where('ca.target_type', 'kavling')
                ->where('ca.id_kavling', $idKavling)
                ->where('c.is_deleted', 0)
                ->groupStart()
                    ->where('c.status', null)
                    ->orWhere('c.status !=', 'void')
                ->groupEnd()
                ->get()->getResult();

            $cashoutIds = array_values(array_unique(array_filter(
                array_map(static fn (object $r): int => (int) ($r->id ?? 0), $cashoutRows),
                static fn (int $id): bool => $id > 0
            )));

            $kavlingCountMap = [];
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
                $cid = (int) ($row->id ?? 0);
                if (isset($pajakCashoutMap[$cid])) {
                    continue;
                }
                $isSubkonSource = isset($subkonCashoutMap[$cid]);
                $totalHeader    = round((float) ($row->total_header ?? 0), 2);
                $coaNoAkun      = $this->nullableString($row->coa_no_akun ?? null)
                    ?? $this->nullableString($row->master_coa_no_akun ?? null);
                $coaNamaAkun    = $this->nullableString($row->coa_nama_akun ?? null)
                    ?? $this->nullableString($row->master_coa_nama_akun ?? null);
                $defaultLabel   = $isSubkonSource ? 'Pembayaran Subkon' : 'Cashout Keuangan';

                $rows[] = (object) [
                    'id_cashout'        => $cid,
                    'nominal'           => $row->nominal,
                    'total_header'      => $totalHeader > 0 ? $totalHeader : round((float) $row->nominal, 2),
                    'tanggal_transaksi' => $row->tanggal_bayar,
                    'tanggal_bayar'     => $row->tanggal_bayar,
                    'label'             => $row->item ?: $defaultLabel,
                    'item'              => $row->item ?: $defaultLabel,
                    'keterangan'        => $row->keterangan,
                    'source_type'       => $isSubkonSource ? 'cashout_subkon_v2' : 'cashout_keuangan',
                    'departemen'        => $isSubkonSource ? 'Subkon' : 'Keuangan',
                    'no_voucher'        => $this->nullableString($row->no_voucher ?? null),
                    'coa_no_akun'       => $coaNoAkun,
                    'coa_nama_akun'     => $coaNamaAkun,
                    'coa_kas_no_akun'   => $this->nullableString($row->coa_kas_no_akun ?? null),
                    'coa_kas_nama_akun' => $this->nullableString($row->coa_kas_nama_akun ?? null),
                    'penerima'          => $this->nullableString($row->penerima ?? null),
                    'allocation_type'   => $this->nullableString($row->allocation_type ?? null) ?? 'direct',
                    'kavling_count'     => $kavlingCountMap[$cid] ?? 1,
                    'lampiran_path'     => $this->nullableString($row->lampiran_path ?? null),
                    'lampiran_name'     => $this->nullableString($row->lampiran_name ?? null),
                ];
            }
        } else {
            $cashoutRows = $this->db->table('cashout c')
                ->select('c.id, c.nominal, c.tanggal_bayar, c.keterangan, lc.item')
                ->join('list_cashout lc', 'lc.id = c.id_item_cashout', 'left')
                ->where('c.id_kavling', $idKavling)
                ->where('c.is_deleted', 0)
                ->get()->getResult();

            foreach ($cashoutRows as $row) {
                $rows[] = (object) [
                    'id_cashout'        => (int) ($row->id ?? 0),
                    'nominal'           => $row->nominal,
                    'total_header'      => round((float) $row->nominal, 2),
                    'tanggal_transaksi' => $row->tanggal_bayar,
                    'tanggal_bayar'     => $row->tanggal_bayar,
                    'label'             => $row->item ?: 'Cashout Keuangan',
                    'item'              => $row->item ?: 'Cashout Keuangan',
                    'keterangan'        => $row->keterangan,
                    'source_type'       => 'cashout_keuangan',
                    'departemen'        => 'Keuangan',
                    'no_voucher'        => null,
                    'coa_no_akun'       => null,
                    'coa_nama_akun'     => null,
                    'coa_kas_no_akun'   => null,
                    'coa_kas_nama_akun' => null,
                    'penerima'          => null,
                    'allocation_type'   => 'direct',
                    'kavling_count'     => 1,
                    'lampiran_path'     => null,
                    'lampiran_name'     => null,
                ];
            }
        }

        if ($this->db->tableExists('finance_ledger')) {
            $ledgerRows = $this->db->table('finance_ledger')
                ->select('nominal, tanggal_transaksi, label, keterangan, source_type')
                ->where('id_kavling', $idKavling)
                ->where('direction', 'expense')
                ->whereIn('source_type', self::CASHOUT_LEDGER_SOURCES)
                ->where('status', 'active')
                ->where('is_deleted', 0)
                ->get()->getResult();

            foreach ($ledgerRows as $row) {
                $row->item = $row->label;
                $row->departemen = $row->source_type === 'bayar_produksi' ? 'Produksi' : 'Subkon';
                $rows[] = $row;
            }
        }

        if ($this->db->tableExists('referral_bonuses')) {
            $bonusRows = $this->db->table('referral_bonuses rb')
                ->select('rb.nominal_cair_keuangan, rb.tanggal_cair_keuangan, rb.cair_keuangan_at, rb.keterangan, st.nama_tahapan')
                ->join('referrals r', 'r.id = rb.id_referral')
                ->join('kavling kv', 'kv.id_mkdt = r.id_mkdt_referred')
                ->join('referral_bonus_stages st', 'st.id = rb.id_stage', 'left')
                ->where('kv.id_kavling', $idKavling)
                ->where('rb.cair_keuangan_at IS NOT NULL', null, false)
                ->where('rb.nominal_cair_keuangan >', 0)
                ->get()->getResult();

            foreach ($bonusRows as $row) {
                $label = 'Member Get Member - ' . ($row->nama_tahapan ?: 'Bonus');
                $rows[] = (object) [
                    'nominal' => $row->nominal_cair_keuangan,
                    'tanggal_transaksi' => $row->tanggal_cair_keuangan ?: substr((string) $row->cair_keuangan_at, 0, 10),
                    'label' => $label,
                    'item' => $label,
                    'keterangan' => $row->keterangan,
                    'source_type' => 'member_get_member',
                    'departemen' => 'MGM',
                ];
            }
        }

        usort($rows, static fn ($a, $b) => strcmp((string) $b->tanggal_transaksi, (string) $a->tanggal_transaksi));
        return $rows;
    }

    private function getPajakRowsByKavling(int $idKavling): array
    {
        if ($idKavling <= 0) {
            return [];
        }

        $rows = [];

        if ($this->db->tableExists('finance_ledger')) {
            $ledgerRows = $this->db->table('finance_ledger')
                ->select('nominal, tanggal_transaksi, label, keterangan, source_type')
                ->where('id_kavling', $idKavling)
                ->where('direction', 'expense')
                ->whereIn('source_type', self::PAJAK_LEDGER_SOURCES)
                ->where('status', 'active')
                ->where('is_deleted', 0)
                ->get()->getResult();

            foreach ($ledgerRows as $row) {
                $row->departemen = 'Pajak';
                $rows[] = $row;
            }
        }

        if ($this->db->tableExists('cashout_alokasi') && $this->db->tableExists('cashout_source')) {
            $pajakTypes = implode(', ', array_map(fn (string $t): string => $this->db->escape($t), self::PAJAK_LEDGER_SOURCES));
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
                $builder
                    ->join('coa coa', 'coa.id = c.id_coa', 'left')
                    ->join('coa ck', 'ck.id = c.id_coa_kas', 'left');
                $select[] = 'coa.no_akun AS master_coa_no_akun';
                $select[] = 'coa.nama_akun AS master_coa_nama_akun';
                $select[] = 'ck.no_akun AS coa_kas_no_akun';
                $select[] = 'ck.nama_akun AS coa_kas_nama_akun';
            }

            $pajakCashoutRows = $builder
                ->select($select)
                ->where('ca.target_type', 'kavling')
                ->where('ca.id_kavling', $idKavling)
                ->where('c.is_deleted', 0)
                ->groupStart()
                    ->where('c.status', null)
                    ->orWhere('c.status !=', 'void')
                ->groupEnd()
                ->where(
                    "EXISTS (SELECT 1 FROM cashout_source cs_pj WHERE cs_pj.id_cashout = c.id AND cs_pj.source_type IN ({$pajakTypes}))",
                    null,
                    false
                )
                ->get()
                ->getResult();

            $cashoutIds = array_values(array_unique(array_filter(
                array_map(static fn (object $r): int => (int) ($r->id ?? 0), $pajakCashoutRows),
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

            foreach ($pajakCashoutRows as $row) {
                $cid         = (int) ($row->id ?? 0);
                $totalHeader = round((float) ($row->total_header ?? 0), 2);
                $coaNoAkun   = $this->nullableString($row->coa_no_akun ?? null)
                    ?? $this->nullableString($row->master_coa_no_akun ?? null);
                $coaNamaAkun = $this->nullableString($row->coa_nama_akun ?? null)
                    ?? $this->nullableString($row->master_coa_nama_akun ?? null);

                $rows[] = (object) [
                    'id_cashout'        => $cid,
                    'nominal'           => $row->nominal,
                    'total_header'      => $totalHeader > 0 ? $totalHeader : round((float) $row->nominal, 2),
                    'tanggal_transaksi' => $row->tanggal_bayar,
                    'tanggal_bayar'     => $row->tanggal_bayar,
                    'label'             => $row->item ?: 'Pembayaran Pajak',
                    'item'              => $row->item ?: 'Pembayaran Pajak',
                    'keterangan'        => $row->keterangan,
                    'source_type'       => 'cashout_pajak_v2',
                    'departemen'        => 'Pajak',
                    'no_voucher'        => $this->nullableString($row->no_voucher ?? null),
                    'coa_no_akun'       => $coaNoAkun,
                    'coa_nama_akun'     => $coaNamaAkun,
                    'coa_kas_no_akun'   => $this->nullableString($row->coa_kas_no_akun ?? null),
                    'coa_kas_nama_akun' => $this->nullableString($row->coa_kas_nama_akun ?? null),
                    'penerima'          => $this->nullableString($row->penerima ?? null),
                    'allocation_type'   => $this->nullableString($row->allocation_type ?? null) ?? 'direct',
                    'kavling_count'     => $kavlingCountMap[$cid] ?? 1,
                    'lampiran_path'     => $this->nullableString($row->lampiran_path ?? null),
                    'lampiran_name'     => $this->nullableString($row->lampiran_name ?? null),
                ];
            }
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
}
