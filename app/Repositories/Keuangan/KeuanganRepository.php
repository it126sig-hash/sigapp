<?php

namespace App\Repositories\Keuangan;

use CodeIgniter\Model;

class KeuanganRepository extends Model
{
    protected $table = 'keuangan';
    protected $primaryKey = 'id_keuangan';
    protected $returnType = 'object';

    //ambil semua tagihan
    public function getTagihanById(int $idMkdt)
    {
        return $this->select(['keuangan.*', 'users.username'])
            ->join('users', 'users.id = keuangan.add_by', 'left')
            ->where('keuangan.id_mkdt', $idMkdt)
            ->orderBy('keuangan.jatuh_tempo_tgl', 'ASC')
            ->orderBy('keuangan.id_keuangan', 'ASC')
            ->findAll();
    }
    //hanya tagihan turun kpr
    public function getTagihanTurunKPRById(int $idMkdt)
    {
        //untuk
        return $this->select(['keuangan.*', 'users.username'])
            ->join('users', 'users.id = keuangan.add_by')
            ->where('keuangan.id_mkdt', $idMkdt)
            ->where('keuangan.berita_acara', 'Turun KPR')
            ->first();
    }
    function getAllJatuhTempo($id_proyek)
    {
        return $this->select('
            keuangan.berita_acara,
            keuangan.jatuh_tempo_tgl,
            keuangan.nominal,
            keuangan.keterangan,
            c.nama_konsumen,
            c.hp_konsumen,
            c.alamat_konsumen,
            k.no_kavling,
            hj.id_tipe,
            j.nama_jalan,
            cl.nama_cluster,
            m.id_mkdt,
                k.id_kavling,
                m.id_konsumen,
            m.status_mkdt,
            m.is_lunas,
            nama_proyek
        ')
            ->join('mkdt m', 'm.id_mkdt = keuangan.id_mkdt')
            ->join('kavling k', 'k.id_kavling = m.id_kavling AND k.id_mkdt = m.id_mkdt')
            ->join('jalan j', 'k.id_jalan = j.id_jalan')
            ->join('cluster cl', 'cl.id_cluster = j.id_cluster')
            ->join('proyek p', 'p.id_proyek = cl.id_proyek')
            ->join('konsumen c', 'c.id_konsumen = m.id_konsumen')
            ->join('hargajual hj', 'hj.id = k.harga_akhir')
            ->where('keuangan.sudah_dibayar', 0)
            ->where('keuangan.is_void', 0)
            ->where('keuangan.jatuh_tempo_tgl <=', date('Y-m-d', strtotime('+7 days')))
            ->groupStart()
            ->where('m.is_lunas', 0)
            ->orWhere('m.is_lunas IS NULL', null, false)
            ->groupEnd()
            ->groupStart()
            ->where('m.is_batal', 0)
            ->orWhere('m.is_batal IS NULL', null, false)
            ->groupEnd()
            ->where("LOWER(TRIM(COALESCE(m.status_mkdt, ''))) != 'batal'", null, false)
            ->where('COALESCE(k.is_selesai_backfill, 0) =', 0, false)
            ->where('p.id_proyek', $id_proyek)
            ->orderBy('keuangan.jatuh_tempo_tgl', 'ASC')
            // ->orderBy('m.id_mkdt', 'ASC')
            ->get()->getResult()
        ;
    }

    public function getAllJatuhTempoRaw(int $idProyek, ?string $cutoffDate = null): array
    {
        if ($idProyek <= 0) {
            return [];
        }

        $cutoff = $cutoffDate ?? date('Y-m-d', strtotime('+7 days'));

        return $this->db->table('keuangan')
            ->select('
                keuangan.id_keuangan,
                keuangan.berita_acara,
                keuangan.jatuh_tempo_tgl,
                keuangan.nominal,
                keuangan.keterangan,
                COALESCE(c.nama_konsumen, "") AS nama_konsumen,
                COALESCE(c.hp_konsumen, "") AS hp_konsumen,
                COALESCE(c.alamat_konsumen, "") AS alamat_konsumen,
                COALESCE(k.no_kavling, "") AS no_kavling,
                hj.id_tipe,
                COALESCE(
                    NULLIF(TRIM(t_hj.tipe_rumah), ""),
                    NULLIF(TRIM(hj.id_tipe), ""),
                    NULLIF(TRIM(t_k.tipe_rumah), ""),
                    NULLIF(TRIM(k.tipe_manual), ""),
                    "-"
                ) AS tipe_rumah,
                COALESCE(j.nama_jalan, "") AS nama_jalan,
                COALESCE(cl.nama_cluster, "") AS nama_cluster,
                m.id_mkdt,
                k.id_kavling,
                m.id_konsumen,
                COALESCE(m.status_mkdt, "") AS status_mkdt,
                COALESCE(m.is_lunas, 0) AS is_lunas,
                COALESCE(p.nama_proyek, "") AS nama_proyek
            ', false)
            ->join('mkdt m', 'm.id_mkdt = keuangan.id_mkdt')
            ->join('kavling k', 'k.id_kavling = m.id_kavling AND k.id_mkdt = m.id_mkdt')
            ->join('jalan j', 'k.id_jalan = j.id_jalan')
            ->join('cluster cl', 'cl.id_cluster = j.id_cluster')
            ->join('proyek p', 'p.id_proyek = cl.id_proyek')
            ->join('konsumen c', 'c.id_konsumen = m.id_konsumen', 'left')
            ->join('hargajual hj', 'hj.id = k.harga_akhir', 'left')
            ->join('tipe t_hj', 'CAST(t_hj.id_tipe AS CHAR) = TRIM(hj.id_tipe)', 'left', false)
            ->join('tipe t_k', 't_k.id_tipe = k.id_tipe', 'left')
            ->where('keuangan.sudah_dibayar', 0)
            ->where('keuangan.is_void', 0)
            ->where('keuangan.jatuh_tempo_tgl <=', $cutoff)
            ->groupStart()
                ->where('m.is_lunas', 0)
                ->orWhere('m.is_lunas IS NULL', null, false)
            ->groupEnd()
            ->groupStart()
                ->where('m.is_batal', 0)
                ->orWhere('m.is_batal IS NULL', null, false)
            ->groupEnd()
            ->where("LOWER(TRIM(COALESCE(m.status_mkdt, ''))) != 'batal'", null, false)
            ->where('COALESCE(k.is_selesai_backfill, 0) =', 0, false)
            ->where('p.id_proyek', $idProyek)
            ->orderBy('keuangan.jatuh_tempo_tgl', 'ASC')
            ->orderBy('m.id_mkdt', 'ASC')
            ->orderBy('keuangan.id_keuangan', 'ASC')
            ->get()
            ->getResult();
    }

    public function getLIKeu()
    {
        //ambil list item keuangan
        return  $this->db->table('keuangan_item_list')
            ->select("*")
            ->where('deleted_at', null)
            ->orderBy('id_keuangan_item_list', 'ASC')
            ->get()->getResult();
    }
    public function getClusterJalanOptions(int $idProyek): array
    {
        if ($idProyek <= 0) {
            return [
                'clusters' => [],
                'jalan' => [],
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
                'id_cluster' => (int) $r['id_cluster'],
                'nama_cluster' => (string) ($r['nama_cluster'] ?? ''),
                'id_proyek' => (int) $r['id_proyek'],
            ], $clusters),
            'jalan' => array_map(static fn (array $r): array => [
                'id_jalan' => (int) $r['id_jalan'],
                'id_cluster' => (int) $r['id_cluster'],
                'nama_jalan' => (string) ($r['nama_jalan'] ?? ''),
            ], $jalan),
        ];
    }

    public function getBelumLunasQuery()
    {
        //ambil list item keuangan
        return $this->select('
            j.nama_jalan,
            k.no_kavling,
            hj.id_tipe,
            c.nama_konsumen,
            m.booking_tgl,

            m.is_kpr,
            keuangan.jatuh_tempo_tgl,
            
            keuangan.nominal,
            "" as total_tagihan,
            "" as sudah_bayar,
            "" as sisa_tagihan,

            keuangan.berita_acara,
            keuangan.keterangan,


            c.alamat_konsumen,
            c.hp_konsumen,


            (m.harga_uang_muka - m.harga_diskon_uang_muka - m.harga_sbum) as um,
            (m.harga_administrasi) as adm,
            (m.harga_bphtb + m.harga_biaya_proses + m.harga_ppn + m.harga_penambahan_um +m.harga_penambahan +m.harga_penambahan_tanah) as bb,

            COALESCE(mps.total_um, 0) as total_um,
            COALESCE(mps.total_adm, 0) as total_adm,
            COALESCE(mps.total_bb, 0) as total_bb,
            COALESCE(mps.total_booking, 0) as total_booking,

            a.username as uadd_by,
            b.username as uedit_by,
            tipe.no_tipe_rumah,
            m.id_mkdt,
                k.id_kavling,
                m.id_konsumen,
            p.nama_proyek,
            cl.nama_cluster,
            COALESCE(
                NULLIF(TRIM(t_hj.tipe_rumah), ""),
                NULLIF(TRIM(hj.id_tipe), ""),
                NULLIF(TRIM(tipe.tipe_rumah), ""),
                NULLIF(TRIM(k.tipe_manual), ""),
                "-"
            ) AS tipe_rumah
        ')
            ->join('mkdt m', 'm.id_mkdt = keuangan.id_mkdt')
            ->join('kavling k', 'm.id_mkdt = k.id_mkdt')
            ->join('jalan j', 'k.id_jalan = j.id_jalan')
            ->join('cluster cl', 'cl.id_cluster = j.id_cluster')
            ->join('proyek p', 'p.id_proyek = cl.id_proyek')
            ->join('konsumen c', 'c.id_konsumen = m.id_konsumen')
            ->join('hargajual hj', 'hj.id = k.harga_akhir')
            ->join('tipe t_hj', 'CAST(t_hj.id_tipe AS CHAR) = TRIM(hj.id_tipe)', 'left', false)
            ->where('keuangan.sudah_dibayar', 0)
            ->where('keuangan.is_void', 0)
            ->join('tipe', "tipe.id_tipe = k.id_tipe", 'left')
            ->join('users a', "a.id = m.add_by", 'left')
            ->join('users b', "b.id = m.edit_by", 'left')
            ->join('mkdt_payment_summary mps', "mps.id_mkdt = m.id_mkdt", 'left')
            ->orderBy('jatuh_tempo_tgl', 'ASC')
            ->orderBy('jatuh_tempo_tgl', 'ASC')
            ->where('m.status_mkdt!=', "Batal")
            ->where('COALESCE(k.is_selesai_backfill, 0) =', 0, false)
            ->where('
            (m.harga_uang_muka - m.harga_diskon_uang_muka - m.harga_sbum) +
            (m.harga_administrasi) +
            (m.harga_bphtb + m.harga_biaya_proses + m.harga_ppn + m.harga_penambahan_um +m.harga_penambahan +m.harga_penambahan_tanah)
            >
            ', 0)

            ->where('m.is_lunas', "0");
        // return  $this->db->table('mkdt')
        //     ->select('
        //     jalan.nama_jalan,
        //     kavling.no_kavling,
        //     hargajual.id_tipe,
        //     konsumen.nama_konsumen,
        //     mkdt.booking_tgl,
        //     mkdt.is_kpr,
        //     (SELECT jatuh_tempo_tgl FROM keuangan WHERE id_mkdt = mkdt.id_mkdt AND sudah_dibayar = 0 ORDER BY jatuh_tempo_tgl ASC LIMIT 1) as jatuh_tempo_tgl,

        //     "" as total_tagihan,
        //     "" as sudah_bayar,
        //     "" as sisa_tagihan,

        //     (mkdt.harga_uang_muka - mkdt.harga_diskon_uang_muka - mkdt.harga_sbum) as um,
        //     (mkdt.harga_administrasi) as adm,
        //     (mkdt.harga_bphtb + mkdt.harga_biaya_proses + mkdt.harga_ppn + mkdt.harga_penambahan_um +mkdt.harga_penambahan +mkdt.harga_penambahan_tanah) as bb,

        //     mps.total_um,
        //     mps.total_adm,
        //     mps.total_bb,

        //     mkdt.id_mkdt,
        //     a.username as uadd_by,
        //     b.username as uedit_by, 
        //     proyek.nama_proyek,
        //     tipe.no_tipe_rumah
        //     ')
        //     ->join('kavling', "kavling.id_mkdt = mkdt.id_mkdt")
        //     ->join('hargajual', "mkdt.id_hargajual = hargajual.id", 'left')
        //     ->join('konsumen', "konsumen.id_konsumen = mkdt.id_konsumen", 'left')
        //     ->join('jalan', "jalan.id_jalan = kavling.id_jalan", 'left')
        //     ->join('tipe', "tipe.id_tipe = kavling.id_tipe", 'left')
        //     ->join('cluster', "jalan.id_cluster = cluster.id_cluster", 'left')
        //     ->join('proyek', "proyek.id_proyek = cluster.id_proyek", 'left')
        //     ->join('users a', "a.id = mkdt.add_by", 'left')
        //     ->join('users b', "b.id = mkdt.edit_by", 'left')
        //     ->join('mkdt_payment_summary mps', "mps.id_mkdt = mkdt.id_mkdt", 'left')
        //     ->orderBy('jatuh_tempo_tgl', 'ASC')
        //     ->where('mkdt.status_mkdt!=', "Batal")
        //     ->where('
        //     (mkdt.harga_uang_muka - mkdt.harga_diskon_uang_muka - mkdt.harga_sbum) +
        //     (mkdt.harga_administrasi) +
        //     (mkdt.harga_bphtb + mkdt.harga_biaya_proses + mkdt.harga_ppn + mkdt.harga_penambahan_um +mkdt.harga_penambahan +mkdt.harga_penambahan_tanah)
        //     >
        //     ', 0)

        //     ->where('mkdt.is_lunas', "0");
    }

    public function getBelumLunasGroupedQuery()
    {
        $keuAggSubQuery = $this->db->table('keuangan')
            ->select('
                id_mkdt,
                COALESCE(
                    MIN(CASE WHEN sudah_dibayar = 0 THEN jatuh_tempo_tgl END),
                    MAX(jatuh_tempo_tgl)
                ) AS jatuh_tempo_tgl,
                CASE 
                    WHEN SUM(CASE WHEN sudah_dibayar = 0 THEN 1 ELSE 0 END) > 0 
                    THEN SUM(CASE WHEN sudah_dibayar = 0 THEN 1 ELSE 0 END)
                    ELSE COUNT(*)
                END AS jumlah_tagihan
            ')
            ->where('is_void', 0)
            ->groupBy('id_mkdt')
            ->getCompiledSelect();

        $totalTagihanSubQuery = $this->db->table('keuangan')
            ->select('id_mkdt, COALESCE(SUM(nominal), 0) AS total_tagihan')
            ->where('is_void', 0)
            ->groupBy('id_mkdt')
            ->getCompiledSelect();

        $paidDetailSubQuery = $this->db->table('log_pembayaran_detail lpd')
            ->select('lp.id_mkdt, COALESCE(SUM(lpd.nominal), 0) AS total_sudah_bayar_detail')
            ->join('log_pembayaran lp', 'lp.id_pembayaran = lpd.id_pembayaran')
            ->join('keuangan_item_list kil', 'kil.id_keuangan_item_list = lpd.id_keuangan_item_list')
            ->where('lp.is_deleted', 0)
            ->where("NOT (kil.kategori = 'BO' AND COALESCE(lpd.booking_is_installment, 0) = 0)", null, false)
            ->where("LOWER(REPLACE(TRIM(COALESCE(lp.payment_type,'')), ';', '')) != 'refund'", null, false)
            ->groupBy('lp.id_mkdt')
            ->getCompiledSelect();

        $paidLogSubQuery = $this->db->table('log_pembayaran lp')
            ->select('lp.id_mkdt, COALESCE(SUM(lp.nominal), 0) AS total_sudah_bayar_log')
            ->join('log_pembayaran_detail lpd', 'lpd.id_pembayaran = lp.id_pembayaran', 'left')
            ->where('lp.is_deleted', 0)->where('lpd.id_pembayaran', null)
            ->where("LOWER(REPLACE(TRIM(COALESCE(lp.payment_type,'')), ';', '')) NOT IN ('booking','refund')", null, false)
            ->groupBy('lp.id_mkdt')
            ->getCompiledSelect();

        return $this->db->table("mkdt m")
            ->select('
                cl.nama_cluster,
                j.nama_jalan,
                k.no_kavling,
                hj.id_tipe AS tipe_pricelist,
                c.nama_konsumen,
                m.booking_tgl,
                m.is_kpr,
                keu_agg.jatuh_tempo_tgl,
                keu_agg.jumlah_tagihan,
                COALESCE(tagihan_agg.total_tagihan, 0) AS total_tagihan,
                (COALESCE(paid_detail_agg.total_sudah_bayar_detail, 0) + COALESCE(paid_log_agg.total_sudah_bayar_log, 0)) AS sudah_bayar,
                GREATEST(
                    COALESCE(tagihan_agg.total_tagihan, 0) -
                    (COALESCE(paid_detail_agg.total_sudah_bayar_detail, 0) + COALESCE(paid_log_agg.total_sudah_bayar_log, 0)),
                    0
                ) AS sisa_tagihan,
                (m.harga_uang_muka - m.harga_diskon_uang_muka - m.harga_sbum) as um,
                (m.harga_administrasi) as adm,
                (m.harga_bphtb + m.harga_biaya_proses + m.harga_ppn + m.harga_penambahan_um + m.harga_penambahan + m.harga_penambahan_tanah) as bb,
                tipe.no_tipe_rumah,
                COALESCE(
                    NULLIF(TRIM(t_hj.tipe_rumah), ""),
                    NULLIF(TRIM(hj.id_tipe), ""),
                    NULLIF(TRIM(tipe.tipe_rumah), ""),
                    NULLIF(TRIM(k.tipe_manual), ""),
                    "-"
                ) AS tipe_rumah,
                m.id_mkdt,
                k.id_kavling,
                m.id_konsumen,
                CASE WHEN m.is_lunas = 1 AND COALESCE(tagihan_agg.total_tagihan, 0) > (COALESCE(paid_detail_agg.total_sudah_bayar_detail, 0) + COALESCE(paid_log_agg.total_sudah_bayar_log, 0)) THEN 1 ELSE 0 END AS perlu_rekonsiliasi,
                p.nama_proyek
            ')
            ->join("({$keuAggSubQuery}) keu_agg", 'keu_agg.id_mkdt = m.id_mkdt', 'left')
            ->join("({$totalTagihanSubQuery}) tagihan_agg", 'tagihan_agg.id_mkdt = m.id_mkdt', 'left')
            ->join("({$paidDetailSubQuery}) paid_detail_agg", 'paid_detail_agg.id_mkdt = m.id_mkdt', 'left')
            ->join("({$paidLogSubQuery}) paid_log_agg", 'paid_log_agg.id_mkdt = m.id_mkdt', 'left')
            ->join('kavling k', 'k.id_mkdt = m.id_mkdt')
            ->join('jalan j', 'j.id_jalan = k.id_jalan')
            ->join('cluster cl', 'cl.id_cluster = j.id_cluster')
            ->join('proyek p', 'p.id_proyek = cl.id_proyek')
            ->join('konsumen c', 'c.id_konsumen = m.id_konsumen')
            ->join('hargajual hj', 'hj.id = k.harga_akhir')
            ->join('tipe t_hj', 'CAST(t_hj.id_tipe AS CHAR) = TRIM(hj.id_tipe)', 'left', false)
            ->join('tipe', 'tipe.id_tipe = k.id_tipe', 'left')
            ->join('users a', 'a.id = m.add_by', 'left')
            ->join('users b', 'b.id = m.edit_by', 'left')
            ->where('m.status_mkdt !=', 'Batal')
            ->where('COALESCE(k.is_selesai_backfill, 0) =', 0, false)
            ->where(
                'COALESCE(tagihan_agg.total_tagihan, 0) > (COALESCE(paid_detail_agg.total_sudah_bayar_detail, 0) + COALESCE(paid_log_agg.total_sudah_bayar_log, 0))',
                null,
                false
            );
    }

    public function getAllGroupedQuery()
    {
        $tagihanAggSubQuery = $this->db->table('keuangan')
            ->select('id_mkdt, MIN(jatuh_tempo_tgl) AS jatuh_tempo_tgl, COUNT(*) AS jumlah_tagihan')
            ->where('is_void', 0)
            ->groupBy('id_mkdt')
            ->getCompiledSelect();

        $totalTagihanSubQuery = $this->db->table('keuangan')
            ->select('id_mkdt, COALESCE(SUM(nominal), 0) AS total_tagihan')
            ->where('is_void', 0)
            ->groupBy('id_mkdt')
            ->getCompiledSelect();

        $paidDetailSubQuery = $this->db->table('log_pembayaran_detail lpd')
            ->select('lp.id_mkdt, COALESCE(SUM(lpd.nominal), 0) AS total_sudah_bayar_detail')
            ->join('log_pembayaran lp', 'lp.id_pembayaran = lpd.id_pembayaran')
            ->join('keuangan_item_list kil', 'kil.id_keuangan_item_list = lpd.id_keuangan_item_list')
            ->where('lp.is_deleted', 0)
            ->where("NOT (kil.kategori = 'BO' AND COALESCE(lpd.booking_is_installment, 0) = 0)", null, false)
            ->where("LOWER(REPLACE(TRIM(COALESCE(lp.payment_type,'')), ';', '')) != 'refund'", null, false)
            ->groupBy('lp.id_mkdt')
            ->getCompiledSelect();

        $paidLogSubQuery = $this->db->table('log_pembayaran lp')
            ->select('lp.id_mkdt, COALESCE(SUM(lp.nominal), 0) AS total_sudah_bayar_log')
            ->join('log_pembayaran_detail lpd', 'lpd.id_pembayaran = lp.id_pembayaran', 'left')
            ->where('lp.is_deleted', 0)->where('lpd.id_pembayaran', null)
            ->where("LOWER(REPLACE(TRIM(COALESCE(lp.payment_type,'')), ';', '')) NOT IN ('booking','refund')", null, false)
            ->groupBy('lp.id_mkdt')
            ->getCompiledSelect();

        return $this->db->table("mkdt m")
            ->select('
                cl.nama_cluster,
                j.nama_jalan,
                k.no_kavling,
                hj.id_tipe AS tipe_pricelist,
                c.nama_konsumen,
                m.booking_tgl,
                m.is_kpr,
                keu_agg.jatuh_tempo_tgl,
                keu_agg.jumlah_tagihan,
                COALESCE(tagihan_agg.total_tagihan, 0) AS total_tagihan,
                (COALESCE(paid_detail_agg.total_sudah_bayar_detail, 0) + COALESCE(paid_log_agg.total_sudah_bayar_log, 0)) AS sudah_bayar,
                GREATEST(
                    COALESCE(tagihan_agg.total_tagihan, 0) -
                    (COALESCE(paid_detail_agg.total_sudah_bayar_detail, 0) + COALESCE(paid_log_agg.total_sudah_bayar_log, 0)),
                    0
                ) AS sisa_tagihan,
                (m.harga_uang_muka - m.harga_diskon_uang_muka - m.harga_sbum) as um,
                (m.harga_administrasi) as adm,
                (m.harga_bphtb + m.harga_biaya_proses + m.harga_ppn + m.harga_penambahan_um + m.harga_penambahan + m.harga_penambahan_tanah) as bb,
                tipe.no_tipe_rumah,
                COALESCE(
                    NULLIF(TRIM(t_hj.tipe_rumah), ""),
                    NULLIF(TRIM(hj.id_tipe), ""),
                    NULLIF(TRIM(tipe.tipe_rumah), ""),
                    NULLIF(TRIM(k.tipe_manual), ""),
                    "-"
                ) AS tipe_rumah,
                m.id_mkdt,
                k.id_kavling,
                m.id_konsumen,
                CASE WHEN m.is_lunas = 1 AND COALESCE(tagihan_agg.total_tagihan, 0) > (COALESCE(paid_detail_agg.total_sudah_bayar_detail, 0) + COALESCE(paid_log_agg.total_sudah_bayar_log, 0)) THEN 1 ELSE 0 END AS perlu_rekonsiliasi,
                p.nama_proyek
            ')
            ->join("({$tagihanAggSubQuery}) keu_agg", 'keu_agg.id_mkdt = m.id_mkdt', 'left')
            ->join("({$totalTagihanSubQuery}) tagihan_agg", 'tagihan_agg.id_mkdt = m.id_mkdt', 'left')
            ->join("({$paidDetailSubQuery}) paid_detail_agg", 'paid_detail_agg.id_mkdt = m.id_mkdt', 'left')
            ->join("({$paidLogSubQuery}) paid_log_agg", 'paid_log_agg.id_mkdt = m.id_mkdt', 'left')
            ->join('kavling k', 'k.id_mkdt = m.id_mkdt')
            ->join('jalan j', 'j.id_jalan = k.id_jalan')
            ->join('cluster cl', 'cl.id_cluster = j.id_cluster')
            ->join('proyek p', 'p.id_proyek = cl.id_proyek')
            ->join('konsumen c', 'c.id_konsumen = m.id_konsumen')
            ->join('hargajual hj', 'hj.id = k.harga_akhir')
            ->join('tipe t_hj', 'CAST(t_hj.id_tipe AS CHAR) = TRIM(hj.id_tipe)', 'left', false)
            ->join('tipe', 'tipe.id_tipe = k.id_tipe', 'left')
            ->join('users a', 'a.id = m.add_by', 'left')
            ->join('users b', 'b.id = m.edit_by', 'left')
            ->where('m.status_mkdt !=', 'Batal')
            ->where('COALESCE(k.is_selesai_backfill, 0) =', 0, false);
    }

    public function getLunasGroupedQuery()
    {
        $tagihanAggSubQuery = $this->db->table('keuangan')
            ->select('id_mkdt, MAX(jatuh_tempo_tgl) AS jatuh_tempo_tgl, COUNT(*) AS jumlah_tagihan')
            ->where('is_void', 0)
            ->groupBy('id_mkdt')
            ->getCompiledSelect();

        $totalTagihanSubQuery = $this->db->table('keuangan')
            ->select('id_mkdt, COALESCE(SUM(nominal), 0) AS total_tagihan')
            ->where('is_void', 0)
            ->groupBy('id_mkdt')
            ->getCompiledSelect();

        $paidDetailSubQuery = $this->db->table('log_pembayaran_detail lpd')
            ->select('lp.id_mkdt, COALESCE(SUM(lpd.nominal), 0) AS total_sudah_bayar_detail')
            ->join('log_pembayaran lp', 'lp.id_pembayaran = lpd.id_pembayaran')
            ->join('keuangan_item_list kil', 'kil.id_keuangan_item_list = lpd.id_keuangan_item_list')
            ->where('lp.is_deleted', 0)
            ->where("NOT (kil.kategori = 'BO' AND COALESCE(lpd.booking_is_installment, 0) = 0)", null, false)
            ->where("LOWER(REPLACE(TRIM(COALESCE(lp.payment_type,'')), ';', '')) != 'refund'", null, false)
            ->groupBy('lp.id_mkdt')
            ->getCompiledSelect();

        $paidLogSubQuery = $this->db->table('log_pembayaran lp')
            ->select('lp.id_mkdt, COALESCE(SUM(lp.nominal), 0) AS total_sudah_bayar_log')
            ->join('log_pembayaran_detail lpd', 'lpd.id_pembayaran = lp.id_pembayaran', 'left')
            ->where('lp.is_deleted', 0)->where('lpd.id_pembayaran', null)
            ->where("LOWER(REPLACE(TRIM(COALESCE(lp.payment_type,'')), ';', '')) NOT IN ('booking','refund')", null, false)
            ->groupBy('lp.id_mkdt')
            ->getCompiledSelect();

        return $this->db->table("mkdt m")
            ->select('
                cl.nama_cluster,
                j.nama_jalan,
                k.no_kavling,
                hj.id_tipe AS tipe_pricelist,
                c.nama_konsumen,
                m.booking_tgl,
                m.is_kpr,
                keu_agg.jatuh_tempo_tgl,
                keu_agg.jumlah_tagihan,
                COALESCE(tagihan_agg.total_tagihan, 0) AS total_tagihan,
                (COALESCE(paid_detail_agg.total_sudah_bayar_detail, 0) + COALESCE(paid_log_agg.total_sudah_bayar_log, 0)) AS sudah_bayar,
                GREATEST(
                    COALESCE(tagihan_agg.total_tagihan, 0) -
                    (COALESCE(paid_detail_agg.total_sudah_bayar_detail, 0) + COALESCE(paid_log_agg.total_sudah_bayar_log, 0)),
                    0
                ) AS sisa_tagihan,
                (m.harga_uang_muka - m.harga_diskon_uang_muka - m.harga_sbum) as um,
                (m.harga_administrasi) as adm,
                (m.harga_bphtb + m.harga_biaya_proses + m.harga_ppn + m.harga_penambahan_um + m.harga_penambahan + m.harga_penambahan_tanah) as bb,
                tipe.no_tipe_rumah,
                COALESCE(
                    NULLIF(TRIM(t_hj.tipe_rumah), ""),
                    NULLIF(TRIM(hj.id_tipe), ""),
                    NULLIF(TRIM(tipe.tipe_rumah), ""),
                    NULLIF(TRIM(k.tipe_manual), ""),
                    "-"
                ) AS tipe_rumah,
                m.id_mkdt,
                k.id_kavling,
                m.id_konsumen,
                CASE WHEN m.is_lunas = 1 AND COALESCE(tagihan_agg.total_tagihan, 0) > (COALESCE(paid_detail_agg.total_sudah_bayar_detail, 0) + COALESCE(paid_log_agg.total_sudah_bayar_log, 0)) THEN 1 ELSE 0 END AS perlu_rekonsiliasi,
                p.nama_proyek
            ')
            ->join("({$tagihanAggSubQuery}) keu_agg", 'keu_agg.id_mkdt = m.id_mkdt', 'left')
            ->join("({$totalTagihanSubQuery}) tagihan_agg", 'tagihan_agg.id_mkdt = m.id_mkdt', 'left')
            ->join("({$paidDetailSubQuery}) paid_detail_agg", 'paid_detail_agg.id_mkdt = m.id_mkdt', 'left')
            ->join("({$paidLogSubQuery}) paid_log_agg", 'paid_log_agg.id_mkdt = m.id_mkdt', 'left')
            ->join('kavling k', 'k.id_mkdt = m.id_mkdt')
            ->join('jalan j', 'j.id_jalan = k.id_jalan')
            ->join('cluster cl', 'cl.id_cluster = j.id_cluster')
            ->join('proyek p', 'p.id_proyek = cl.id_proyek')
            ->join('konsumen c', 'c.id_konsumen = m.id_konsumen')
            ->join('hargajual hj', 'hj.id = k.harga_akhir')
            ->join('tipe t_hj', 'CAST(t_hj.id_tipe AS CHAR) = TRIM(hj.id_tipe)', 'left', false)
            ->join('tipe', 'tipe.id_tipe = k.id_tipe', 'left')
            ->join('users a', 'a.id = m.add_by', 'left')
            ->join('users b', 'b.id = m.edit_by', 'left')
            ->where('m.status_mkdt !=', 'Batal')
            ->groupStart()
                ->where('m.is_lunas', '1')
                ->orWhere(
                    'COALESCE(tagihan_agg.total_tagihan, 0) > 0 AND COALESCE(tagihan_agg.total_tagihan, 0) <= (COALESCE(paid_detail_agg.total_sudah_bayar_detail, 0) + COALESCE(paid_log_agg.total_sudah_bayar_log, 0))',
                    null,
                    false
                )
            ->groupEnd();
    }

    
    public function getListTagihanJatuhTempoDetailById(int $idMkdt): array
    {
        return $this->select([
                'keuangan.id_keuangan',
                'keuangan.berita_acara',
                'keuangan.jatuh_tempo_tgl',
                'keuangan.nominal',
                'keuangan.sudah_dibayar',
                'keuangan.status',
                'keuangan.is_void',
                'keuangan.void_reason',
            ])
            ->where('keuangan.id_mkdt', $idMkdt)
            ->where('keuangan.sudah_dibayar', 0)
            ->where('keuangan.jatuh_tempo_tgl <=', date('Y-m-d'))
            ->orderBy('keuangan.jatuh_tempo_tgl', 'ASC')
            ->orderBy('keuangan.id_keuangan', 'ASC')
            ->findAll();
    }

    public function getListTagihanDetailById(int $idMkdt): array
    {
        return $this->select([
                'keuangan.id_keuangan',
                'keuangan.berita_acara',
                'keuangan.jatuh_tempo_tgl',
                'keuangan.nominal',
                'keuangan.sudah_dibayar',
                'keuangan.status',
                'keuangan.is_void',
                'keuangan.void_reason',
            ])
            ->where('keuangan.id_mkdt', $idMkdt)
            ->orderBy('keuangan.jatuh_tempo_tgl', 'ASC')
            ->orderBy('keuangan.id_keuangan', 'ASC')
            ->findAll();
    }

    //tanpa tagihan turun kpr
    public function getTagihanOnlyByID(int $idMkdt)
    {
        //untuk 
        return $this->select(['keuangan.*', 'users.username'])
            ->join('users', 'users.id = keuangan.add_by')
            ->where('keuangan.id_mkdt', $idMkdt)
            ->where('berita_acara !=', 'Turun KPR')
            ->findAll();
    }

    public function getJatuhTempoByProyek(?int $idProyek = null): array
    {
        $builder = $this->db->table('mkdt m')
            ->select('
                c.nama_konsumen,
                c.hp_konsumen,
                c.alamat_konsumen,
                k.no_kavling,
                t.tipe_rumah,
                j.nama_jalan,
                cl.nama_cluster
            ')
            ->join('kavling k', 'm.id_mkdt = k.id_mkdt')
            ->join('jalan j', 'k.id_jalan = j.id_jalan')
            ->join('cluster cl', 'cl.id_cluster = j.id_cluster')
            ->join('proyek p', 'p.id_proyek = cl.id_proyek')
            ->join('konsumen c', 'c.id_konsumen = m.id_konsumen')
            ->join('hargajual hj', 'hj.id = k.harga_akhir')
            ->join('tipe t', 't.id_tipe = hj.id_tipe')
            ->where('m.is_lunas', 0)
            ->where('COALESCE(k.is_selesai_backfill, 0) =', 0, false);

        if ($idProyek !== null && $idProyek > 0) {
            $builder->where('p.id_proyek', $idProyek);
        }

        return $builder->get()->getResult();
    }

    public function getRiwayatSuratQuery(int $idProyek, $idCluster = null, $idJalan = null, $statusTagihan = null)
    {
        $builder = $this->db->table('invoice_log i')
            ->select('
                i.no_inv,
                i.nomor_surat,
                i.id_mkdt,
                i.id_kavling,
                i.id_konsumen,
                i.id_kopsurat,
                i.tanggal_invoice,
                i.tanggal_jatuh_tempo,
                i.status_tagihan,
                i.is_signed_direktur,
                i.signed_at,
                i.signed_by,
                i.date_add,
                i.date_edit,
                i.tanggal_ubah_status,
                i.keterangan_status,
                i.tagihan,
                COALESCE(c.nama_konsumen, "") AS nama_konsumen,
                COALESCE(k.no_kavling, "") AS no_kavling,
                COALESCE(j.nama_jalan, "") AS nama_jalan,
                COALESCE(cl.nama_cluster, "") AS nama_cluster,
                hj.id_tipe AS tipe_pricelist,
                COALESCE(
                    NULLIF(TRIM(t_hj.tipe_rumah), ""),
                    NULLIF(TRIM(hj.id_tipe), ""),
                    NULLIF(TRIM(tipe.tipe_rumah), ""),
                    NULLIF(TRIM(k.tipe_manual), ""),
                    "-"
                ) AS tipe_rumah,
                COALESCE(u.nama_karyawan, usr.username, "") AS pembuat
            ', false)
            ->join('mkdt m', 'm.id_mkdt = i.id_mkdt', 'left')
            ->join('konsumen c', 'c.id_konsumen = COALESCE(i.id_konsumen, m.id_konsumen)', 'left')
            ->join('kavling k', 'k.id_kavling = COALESCE(i.id_kavling, m.id_kavling)', 'left')
            ->join('jalan j', 'j.id_jalan = k.id_jalan', 'left')
            ->join('cluster cl', 'cl.id_cluster = j.id_cluster', 'left')
            ->join('hargajual hj', 'hj.id = k.harga_akhir', 'left')
            ->join('tipe t_hj', 'CAST(t_hj.id_tipe AS CHAR) = TRIM(hj.id_tipe)', 'left', false)
            ->join('tipe', 'tipe.id_tipe = k.id_tipe', 'left')
            ->join('karyawan u', 'u.id_user = i.add_by', 'left')
            ->join('users usr', 'usr.id = i.add_by', 'left')
            ->where('cl.id_proyek', $idProyek);

        if (!empty($idCluster)) {
            $builder->where('cl.id_cluster', $idCluster);
        }
        if (!empty($idJalan)) {
            $builder->where('j.id_jalan', $idJalan);
        }
        $status = is_string($statusTagihan) ? trim($statusTagihan) : '';
        if ($status !== '' && strtolower($status) !== 'all') {
            $builder->where('LOWER(i.status_tagihan)', strtolower($status));
        }

        $builder->orderBy('COALESCE(i.tanggal_ubah_status, i.date_edit, i.date_add)', 'DESC', false);

        return $builder;
    }
}

