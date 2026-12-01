<?php

namespace App\Controllers;

use App\Models\ProyekModel;
use App\Services\FileAccessService;
use App\Services\SiteplanUrgentService;
use App\Services\SiteplanMenuService;
use App\Services\DashboardService;


class Home extends BaseController
{
    protected $db;
    protected $proyekModel;
    protected $notif;
    protected $fileAccessService;
    protected $siteplanUrgentService;
    protected $siteplanMenuService;
    protected $dashboardService;
    public function __construct()
    {
        $this->proyekModel = new ProyekModel();
        $this->notif = new Notif();
        $this->db = db_connect();
        $this->fileAccessService = new FileAccessService();
        $this->siteplanUrgentService = new SiteplanUrgentService();
        $this->siteplanMenuService = new SiteplanMenuService();
        $this->dashboardService = new DashboardService();
    }
    public function index()
    {
        echo "hello world";
    }
    public function dashboard()
    {
        $data['content'] = 'home/dashboard';
        $data['roleContext'] = $this->dashboardService->getRoleContext();

        return view('template', $data);
    }
    function getData($id_proyek, $sdate, $edate)
    {
        $builder = $this->db->table("mkdt");
        $sdate = $this->db->escape($sdate);
        $edate = $this->db->escape($edate);

        // Apply query conditions
        $builder->select("
            COUNT(CASE WHEN mkdt.booking_tgl BETWEEN $sdate AND $edate THEN 1 END) AS jumlah_booking,
            COUNT(CASE WHEN mkdt.akad_tgl BETWEEN $sdate AND $edate THEN 1 END) AS jumlah_akad,
            COUNT(CASE WHEN mkdt.sp3k_tgl BETWEEN $sdate AND $edate THEN 1 END) AS jumlah_sp3k,
            COUNT(CASE WHEN mkdt.mkdt_batal_tgl BETWEEN $sdate AND $edate THEN 1 END) AS jumlah_batal,
            COUNT(CASE WHEN mkdt.wawancara_tgl BETWEEN $sdate AND $edate THEN 1 END) AS jumlah_wawancara,
            COUNT(CASE WHEN COALESCE(mkdt.akad_indent, 0) = 1 AND COALESCE(mkdt.akad, 0) = 0 AND mkdt.akad_indent_tgl BETWEEN $sdate AND $edate THEN 1 END) AS jumlah_akad_indent,
            COUNT(CASE WHEN COALESCE(mkdt.akad, 0) = 1 AND mkdt.akad_tgl BETWEEN $sdate AND $edate THEN 1 END) AS jumlah_akad_ajb,
            COUNT(CASE WHEN produksi.tanggal_pembangunan BETWEEN $sdate AND $edate THEN 1 END) AS jumlah_pembangunan,
            COUNT(CASE WHEN produksi.tanggal_selesai_pembangunan BETWEEN $sdate AND $edate AND produksi.progres_bangunan = 100 THEN 1 END) AS jumlah_bangunan_selesai,
            COUNT(CASE WHEN produksi.tanggal_rencana_selesai_pembangunan < CURDATE() AND produksi.tanggal_selesai_pembangunan IS NULL AND COALESCE(produksi.progres_bangunan, 0) < 100 THEN 1 END) AS jumlah_bangunan_telat,
            COUNT(CASE WHEN mkdt.booking_tgl BETWEEN $sdate AND $edate AND mkdt.status_mkdt = 'Akad' THEN 1 END) AS jumlah_booking_akad,
            COUNT(CASE WHEN mkdt.booking_tgl BETWEEN $sdate AND $edate AND (mkdt.status_mkdt = 'Batal' OR mkdt.is_batal = 1) THEN 1 END) AS jumlah_booking_batal,
            COUNT(CASE WHEN mkdt.booking_tgl BETWEEN $sdate AND $edate AND mkdt.status_mkdt = 'Booking' AND COALESCE(mkdt.is_batal, 0) = 0 THEN 1 END) AS jumlah_booking_aktif
        ", false);

        $builder->join('kavling', 'kavling.id_kavling = mkdt.id_kavling', 'left')
            ->join('produksi', 'produksi.id_produksi = kavling.id_produksi', 'left')
            ->join('jalan', 'jalan.id_jalan = kavling.id_jalan', 'left')
            ->join('cluster', 'cluster.id_cluster = jalan.id_cluster', 'left')
            ->join('proyek', 'proyek.id_proyek = cluster.id_proyek', 'left')
            ->where('COALESCE(NULLIF(mkdt.id_proyek, 0), cluster.id_proyek) = ' . (int) $id_proyek, null, false);



        // Execute and return the query result
        return $builder->get()->getRow();
    }

    function getDashboard()
    {
        $sdate = $this->request->getVar('sdate') ?: date('Y-m-01');
        $edate = $this->request->getVar('edate') ?: date('Y-m-t');
        $tahun = $this->request->getVar('tahun') ?: date('Y');

        $id_proyek = resolve_active_proyek_id($this->request->getVar('id_proyek'));
        $withStatistik = $this->requestBool('statistik');
        $withAktivitas = $this->requestBool('aktivitas');
        $withChart = $this->requestBool('chart');
        $r = [
            'booking' => 0,
            'akad' => 0,
            'batal' => 0,
            'sp3k' => 0,
            'wawancara' => 0,
            'akad_indent' => 0,
            'akad_ajb' => 0,
            'pembangunan' => 0,
            'pembangunan_selesai' => 0,
            'pembangunan_telat' => 0,
            'booking_akad' => 0,
            'booking_batal' => 0,
            'booking_aktif' => 0,
            'summary' => [],
            'stock_sales' => [],
            'finance' => [],
            'production' => [],
            'target' => [],
            'alerts' => [],
            'aktivitas' => [],
            'cbooking' => [],
            'cakad' => [],
            'role_context' => [],
            'departments' => [],
            'action_queue' => [],
        ];

        //get statistik dashboard
        if ($withStatistik) {

            // $booking = 0;
            // $akad = 0;
            // $batal = 0;
            // $sp3k = 0;

            // var_dump($q);die();

            // foreach ($q as $a) {
            //     if ($a->status_mkdt == "Akad")
            //         $akad++;
            //     else if ($a->status_mkdt == "Batal")
            //         $batal++;

            //     if ($a->booking_tgl >= $sdate && $a->booking_tgl <= $edate) {
            //         $booking++;
            //     }

            //     if ($a->sp3k_tgl >= $sdate && $a->sp3k_tgl <= $edate)
            //         $sp3k++;
            // }
            //get statistik dashboard
            $q = $this->getData($id_proyek, $sdate, $edate);
            $r['booking'] = (int) ($q->jumlah_booking ?? 0);
            $r['akad'] = (int) ($q->jumlah_akad ?? 0);
            $r['batal'] = (int) ($q->jumlah_batal ?? 0);
            $r['sp3k'] = (int) ($q->jumlah_sp3k ?? 0);
            $r['wawancara'] = (int) ($q->jumlah_wawancara ?? 0);
            $r['akad_indent'] = (int) ($q->jumlah_akad_indent ?? 0);
            $r['akad_ajb'] = (int) ($q->jumlah_akad_ajb ?? 0);
            $r['pembangunan'] = (int) ($q->jumlah_pembangunan ?? 0);
            $r['pembangunan_selesai'] = (int) ($q->jumlah_bangunan_selesai ?? 0);
            $r['pembangunan_telat'] = (int) ($q->jumlah_bangunan_telat ?? 0);
            $r['booking_akad'] = (int) ($q->jumlah_booking_akad ?? 0);
            $r['booking_batal'] = (int) ($q->jumlah_booking_batal ?? 0);
            $r['booking_aktif'] = (int) ($q->jumlah_booking_aktif ?? 0);
            $r['summary'] = $this->getDashboardProjectSummary($id_proyek, $sdate, $edate);
            $r['stock_sales'] = $this->dashboardService->getStockAndSalesSummary((int) $id_proyek, $sdate, $edate);

            // Single source of truth: semua angka booking/akad/batal memakai getStockAndSalesSummary.
            $ssPeriode = $r['stock_sales']['periode'];
            $ssTotal = $r['stock_sales']['total'];
            $r['booking'] = (int) $ssPeriode['total_booking'];
            $r['akad'] = (int) $ssPeriode['akad'];
            $r['batal'] = (int) $ssPeriode['batal'];
            $r['akad_indent'] = (int) $ssPeriode['akad_indent'];
            $r['akad_ajb'] = (int) $ssPeriode['akad_ajb'];
            $r['summary']['kavling_booking'] = (int) $ssTotal['booking'];
            $r['summary']['kavling_akad'] = (int) $ssTotal['akad'];
            $r['summary']['kavling_batal'] = (int) $ssTotal['batal'];
            $r['summary']['booking_to_akad_rate'] = $r['booking'] > 0 ? round(($r['akad'] / $r['booking']) * 100, 1) : 0;
            $roleContext = $this->dashboardService->getRoleContext();
            $deptMetrics = $this->dashboardService->getDepartmentMetrics((int) $id_proyek, $sdate, $edate);
            $deptMetrics['mkdt_sales']['sudah_akad'] = $r['akad'];
            $r['wawancara'] = (int) ($deptMetrics['mkdt_sales']['sudah_wawancara'] ?? 0);
            $r['sp3k'] = (int) ($deptMetrics['mkdt_sales']['sudah_sp3k'] ?? 0);
            $actionQueue = $this->dashboardService->getActionQueue((int) $id_proyek, $roleContext);

            if ($roleContext['can_view_finance']) {
                $r['finance'] = $this->getDashboardFinanceSummary($id_proyek, $sdate, $edate);
                $r['hasil_akad'] = $this->getDashboardHasilAkadSummary($id_proyek, $sdate, $edate);
            } else {
                $r['finance'] = null;
                $r['hasil_akad'] = null;
            }

            $r['production'] = $this->getDashboardProductionSummary($id_proyek, $sdate, $edate);
            $deptMetrics['produksi']['progres_100'] = $r['production']['bangunan_selesai'];
            $r['target'] = $this->getDashboardTargetSummary($id_proyek, (int) $tahun);
            $alertCounts = $this->siteplanUrgentService->getDashboardAlertCounts($id_proyek);
            if (is_array($r['finance'])) {
                $r['finance']['tagihan_lewat_tempo'] = (int) ($alertCounts['tagihan_overdue'] ?? 0);
                $r['finance']['tagihan_jatuh_tempo'] = (int) ($alertCounts['tagihan_due'] ?? 0);
            }
            $r['alerts'] = $this->dashboardService->buildRoleAwareAlerts($alertCounts, $r['production'], $deptMetrics, $r['finance'] ?? [], $roleContext);
            
            $r['tiket_masalah'] = $this->getDashboardTiketMasalahSummary((int) $id_proyek, $sdate, $edate);
            $r['role_context'] = $roleContext;
            $r['departments'] = $deptMetrics;
            $r['action_queue'] = $actionQueue;
        }

        // get aktivitas dashboard
        if ($withAktivitas) {
            $r['aktivitas'] = $this->notif->getActivity(true, 0, $id_proyek);
        }

        if ($withChart) {
            $r['cbooking'] = $this->getBookingAkad('booking_tgl',  $id_proyek, $tahun);
            $r['cakad'] = $this->getBookingAkad('akad_tgl', $id_proyek,  $tahun);
        }

        //get chart dashboard

        return $this->response->setJSON($r);
    }

    private function requestBool(string $key): bool
    {
        return filter_var($this->request->getVar($key), FILTER_VALIDATE_BOOLEAN);
    }

    private function getDashboardProjectSummary(int $id_proyek, string $sdate, string $edate): array
    {
        $row = $this->db->table('kavling')
            ->select("
                COUNT(DISTINCT kavling.id_kavling) AS total_kavling,
                COUNT(DISTINCT CASE WHEN COALESCE(kavling.id_mkdt, 0) = 0 THEN kavling.id_kavling END) AS kavling_tersedia,
                COUNT(DISTINCT CASE WHEN mkdt.status_mkdt = 'Booking' THEN kavling.id_kavling END) AS kavling_booking,
                COUNT(DISTINCT CASE WHEN mkdt.status_mkdt = 'Akad' THEN kavling.id_kavling END) AS kavling_akad,
                COUNT(DISTINCT CASE WHEN mkdt.status_mkdt = 'Batal' OR mkdt.is_batal = 1 THEN kavling.id_kavling END) AS kavling_batal,
                COUNT(DISTINCT CASE WHEN mkdt.is_lunas = 1 THEN kavling.id_kavling END) AS kavling_lunas
            ", false)
            ->join('mkdt', 'mkdt.id_kavling = kavling.id_kavling', 'left')
            ->join('jalan', 'jalan.id_jalan = kavling.id_jalan')
            ->join('cluster', 'cluster.id_cluster = jalan.id_cluster')
            ->where('cluster.id_proyek', $id_proyek)
            ->get()
            ->getRow();

        $akad = (int) ($row->kavling_akad ?? 0);
        $booking = (int) ($row->kavling_booking ?? 0);

        return [
            'total_kavling' => (int) ($row->total_kavling ?? 0),
            'kavling_tersedia' => (int) ($row->kavling_tersedia ?? 0),
            'kavling_booking' => $booking,
            'kavling_akad' => $akad,
            'kavling_batal' => (int) ($row->kavling_batal ?? 0),
            'kavling_lunas' => (int) ($row->kavling_lunas ?? 0),
            'booking_to_akad_rate' => $booking > 0 ? round(($akad / $booking) * 100, 1) : 0,
        ];
    }

    private function getDashboardFinanceSummary(int $id_proyek, string $sdate, string $edate): array
    {
        $bill = $this->db->table('keuangan')
            ->select("
                COUNT(keuangan.id_keuangan) AS tagihan_belum_bayar,
                COALESCE(SUM(keuangan.nominal), 0) AS nominal_belum_bayar,
                COUNT(CASE WHEN keuangan.jatuh_tempo_tgl BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY) THEN 1 END) AS tagihan_jatuh_tempo,
                COUNT(CASE WHEN keuangan.jatuh_tempo_tgl < CURDATE() THEN 1 END) AS tagihan_lewat_tempo
            ", false)
            ->join('mkdt', 'mkdt.id_mkdt = keuangan.id_mkdt')
            ->join('kavling', 'kavling.id_kavling = mkdt.id_kavling AND kavling.id_mkdt = mkdt.id_mkdt')
            ->join('jalan', 'jalan.id_jalan = kavling.id_jalan')
            ->join('cluster', 'cluster.id_cluster = jalan.id_cluster')
            ->where('cluster.id_proyek', $id_proyek)
            ->where('keuangan.sudah_dibayar', 0)
            ->where('keuangan.is_void', 0)
            ->where('keuangan.jatuh_tempo_tgl IS NOT NULL', null, false)
            ->where('keuangan.jatuh_tempo_tgl >', '1000-01-01')
            ->groupStart()
            ->where('mkdt.is_lunas', 0)
            ->orWhere('mkdt.is_lunas IS NULL', null, false)
            ->groupEnd()
            ->groupStart()
            ->where('mkdt.is_batal', 0)
            ->orWhere('mkdt.is_batal IS NULL', null, false)
            ->groupEnd()
            ->where("LOWER(TRIM(COALESCE(mkdt.status_mkdt, ''))) != 'batal'", null, false)
            ->get()
            ->getRow();

        $payment = $this->db->table('log_pembayaran lp')
            ->select("
                COUNT(lp.id_pembayaran) AS pembayaran_count,
                COALESCE(SUM(lp.nominal), 0) AS pembayaran_masuk
            ", false)
            ->join('mkdt', 'mkdt.id_mkdt = lp.id_mkdt')
            ->join('kavling', 'kavling.id_kavling = mkdt.id_kavling')
            ->join('jalan', 'jalan.id_jalan = kavling.id_jalan')
            ->join('cluster', 'cluster.id_cluster = jalan.id_cluster')
            ->where('cluster.id_proyek', $id_proyek)
            ->where('lp.tanggal_bayar >=', $sdate)
            ->where('lp.tanggal_bayar <=', $edate)
            ->get()
            ->getRow();

        $cashout = $this->db->table('cashout')
            ->select("
                COUNT(cashout.id) AS cashout_count,
                COALESCE(SUM(cashout.nominal), 0) AS cashout_total
            ", false)
            ->join('kavling', 'kavling.id_kavling = cashout.id_kavling')
            ->join('jalan', 'jalan.id_jalan = kavling.id_jalan')
            ->join('cluster', 'cluster.id_cluster = jalan.id_cluster')
            ->where('cluster.id_proyek', $id_proyek)
            ->where('cashout.is_deleted', 0)
            ->where('cashout.tanggal_bayar >=', $sdate)
            ->where('cashout.tanggal_bayar <=', $edate)
            ->get()
            ->getRow();

        $cashoutSubkon = $this->db->table('cashout_subkon_detail csd')
            ->select("
                COUNT(DISTINCT csd.id_cashout_subkon_detail) AS cashout_subkon_jatuh_tempo,
                COALESCE(SUM(csd.nominal), 0) AS cashout_subkon_nominal
            ", false)
            ->join('cashout_subkon cs', 'cs.id_cashout_subkon = csd.id_cashout_subkon')
            ->join('cashout_subkon_kavling csk', 'csk.id_cashout_subkon = cs.id_cashout_subkon')
            ->join('kavling', 'kavling.id_kavling = csk.id_kavling')
            ->join('jalan', 'jalan.id_jalan = kavling.id_jalan')
            ->join('cluster', 'cluster.id_cluster = jalan.id_cluster')
            ->where('cluster.id_proyek', $id_proyek)
            ->where('csd.is_paid', 0)
            ->where('csd.tanggal_jatuh_tempo <=', date('Y-m-d', strtotime('+7 days')))
            ->get()
            ->getRow();

        $pencairanAkad = $this->db->table('pencairan_akad_pengajuan pg')
            ->select("
                COALESCE(SUM(pg.total_pengajuan - pg.total_cair), 0) AS piutang_pencairan_akad,
                COUNT(CASE WHEN pg.tanggal_rencana_cair < CURDATE() THEN 1 END) AS pencairan_akad_reminder
            ", false)
            ->join('pencairan_akad_plan pp', 'pp.id = pg.id_plan')
            ->join('kavling', 'kavling.id_kavling = pp.id_kavling')
            ->join('jalan', 'jalan.id_jalan = kavling.id_jalan')
            ->join('cluster', 'cluster.id_cluster = jalan.id_cluster')
            ->where('cluster.id_proyek', $id_proyek)
            ->whereIn('pg.status', ['active', 'partial'])
            ->get()
            ->getRow();

        return [
            'tagihan_belum_bayar' => (int) ($bill->tagihan_belum_bayar ?? 0),
            'nominal_belum_bayar' => (float) ($bill->nominal_belum_bayar ?? 0),
            'tagihan_jatuh_tempo' => (int) ($bill->tagihan_jatuh_tempo ?? 0),
            'tagihan_lewat_tempo' => (int) ($bill->tagihan_lewat_tempo ?? 0),
            'pembayaran_count' => (int) ($payment->pembayaran_count ?? 0),
            'pembayaran_masuk' => (float) ($payment->pembayaran_masuk ?? 0),
            'cashout_count' => (int) ($cashout->cashout_count ?? 0),
            'cashout_total' => (float) ($cashout->cashout_total ?? 0),
            'cashout_subkon_jatuh_tempo' => (int) ($cashoutSubkon->cashout_subkon_jatuh_tempo ?? 0),
            'cashout_subkon_nominal' => (float) ($cashoutSubkon->cashout_subkon_nominal ?? 0),
            'piutang_pencairan_akad' => (float) ($pencairanAkad->piutang_pencairan_akad ?? 0),
            'pencairan_akad_reminder' => (int) ($pencairanAkad->pencairan_akad_reminder ?? 0),
        ];
    }

    private function getDashboardProductionSummary(int $id_proyek, string $sdate, string $edate): array
    {
        $sdateEsc = $this->db->escape($sdate);
        $edateEsc = $this->db->escape($edate);
        $refDate = ((int) substr($edate, 0, 4) < (int) date('Y')) ? $edate : date('Y-m-d');
        $refDateEsc = $this->db->escape($refDate);

        $startDateExpr = "(CASE WHEN produksi.tanggal_pembangunan IS NOT NULL AND produksi.tanggal_pembangunan > '1000-01-01' THEN produksi.tanggal_pembangunan ELSE DATE(produksi.created_at) END)";
        $finishDateExpr = "(CASE WHEN produksi.tanggal_selesai_pembangunan IS NOT NULL AND produksi.tanggal_selesai_pembangunan > '1000-01-01' THEN produksi.tanggal_selesai_pembangunan WHEN produksi.tanggal_pembangunan IS NOT NULL AND produksi.tanggal_pembangunan > '1000-01-01' THEN produksi.tanggal_pembangunan ELSE NULL END)";

        $row = $this->db->table('produksi')
            ->select("
                COUNT(DISTINCT CASE WHEN {$startDateExpr} BETWEEN {$sdateEsc} AND {$edateEsc} THEN produksi.id_produksi END) AS total_produksi,
                COUNT(DISTINCT CASE WHEN produksi.tanggal_pembangunan IS NOT NULL AND produksi.tanggal_pembangunan > '1000-01-01' AND COALESCE(produksi.progres_bangunan, 0) < 100 AND {$startDateExpr} BETWEEN {$sdateEsc} AND {$edateEsc} THEN produksi.id_produksi END) AS pembangunan_berjalan,
                COUNT(DISTINCT CASE WHEN produksi.progres_bangunan = 100 AND {$finishDateExpr} BETWEEN {$sdateEsc} AND {$edateEsc} THEN produksi.id_produksi END) AS bangunan_selesai,
                COUNT(DISTINCT CASE WHEN produksi.tanggal_rencana_selesai_pembangunan IS NOT NULL AND produksi.tanggal_rencana_selesai_pembangunan > '1000-01-01' AND produksi.tanggal_rencana_selesai_pembangunan < {$refDateEsc} AND (produksi.tanggal_selesai_pembangunan IS NULL OR produksi.tanggal_selesai_pembangunan <= '1000-01-01') AND COALESCE(produksi.progres_bangunan, 0) < 100 THEN produksi.id_produksi END) AS bangunan_telat,
                COALESCE(AVG(CASE WHEN {$startDateExpr} BETWEEN {$sdateEsc} AND {$edateEsc} THEN produksi.progres_bangunan END), 0) AS progres_rata_rata,
                COUNT(DISTINCT CASE WHEN kavling.status_komplain IS NOT NULL AND kavling.status_komplain != 0 THEN kavling.id_kavling END) AS komplain_aktif
            ", false)
            ->join('kavling', 'kavling.id_produksi = produksi.id_produksi')
            ->join('jalan', 'jalan.id_jalan = kavling.id_jalan')
            ->join('cluster', 'cluster.id_cluster = jalan.id_cluster')
            ->where('cluster.id_proyek', $id_proyek)
            ->get()
            ->getRow();

        return [
            'total_produksi' => (int) ($row->total_produksi ?? 0),
            'pembangunan_berjalan' => (int) ($row->pembangunan_berjalan ?? 0),
            'bangunan_selesai' => (int) ($row->bangunan_selesai ?? 0),
            'bangunan_telat' => (int) ($row->bangunan_telat ?? 0),
            'progres_rata_rata' => round((float) ($row->progres_rata_rata ?? 0), 1),
            'komplain_aktif' => (int) ($row->komplain_aktif ?? 0),
        ];
    }

    private function getDashboardTargetSummary(int $id_proyek, int $tahun): array
    {
        $summary = [
            'tahun' => $tahun,
            'target_kavling' => 0,
            'realisasi_booking' => 0,
            'realisasi_akad' => 0,
            'persen_booking' => 0,
            'persen_akad' => 0,
        ];

        if (!$this->db->tableExists('target_siteplan') || !$this->db->tableExists('target_siteplan_kavling')) {
            return $summary;
        }

        $target = $this->db->table('target_siteplan t')
            ->select('COUNT(DISTINCT tk.id_kavling) AS target_kavling')
            ->join('target_siteplan_kavling tk', 'tk.id_target = t.id_target')
            ->where('t.id_proyek', $id_proyek)
            ->where('t.tahun_target', $tahun)
            ->where('t.status', 1)
            ->where('t.deleted_at', null)
            ->get()
            ->getRow();

        $realisasi = $this->db->table('mkdt')
            ->select("
                COUNT(CASE WHEN YEAR(mkdt.booking_tgl) = " . (int) $tahun . " THEN 1 END) AS realisasi_booking,
                COUNT(CASE WHEN YEAR(mkdt.akad_tgl) = " . (int) $tahun . " THEN 1 END) AS realisasi_akad
            ", false)
            ->join('kavling', 'kavling.id_kavling = mkdt.id_kavling')
            ->join('jalan', 'jalan.id_jalan = kavling.id_jalan')
            ->join('cluster', 'cluster.id_cluster = jalan.id_cluster')
            ->where('cluster.id_proyek', $id_proyek)
            ->get()
            ->getRow();

        $targetKavling = (int) ($target->target_kavling ?? 0);
        $booking = (int) ($realisasi->realisasi_booking ?? 0);
        $akad = (int) ($realisasi->realisasi_akad ?? 0);

        return [
            'tahun' => $tahun,
            'target_kavling' => $targetKavling,
            'realisasi_booking' => $booking,
            'realisasi_akad' => $akad,
            'persen_booking' => $targetKavling > 0 ? round(($booking / $targetKavling) * 100, 1) : 0,
            'persen_akad' => $targetKavling > 0 ? round(($akad / $targetKavling) * 100, 1) : 0,
        ];
    }

    private function buildDashboardAlerts(array $alertCounts, array $production): array
    {
        $count = static function (string $key) use ($alertCounts): int {
            return (int) ($alertCounts[$key] ?? 0);
        };

        return [
            [
                'label' => 'Tagihan lewat jatuh tempo',
                'value' => $count('tagihan_overdue'),
                'type' => 'danger',
                'description' => 'Perlu ditagih atau diverifikasi pembayarannya',
            ],
            [
                'label' => 'Tagihan jatuh tempo 7 hari',
                'value' => $count('tagihan_due'),
                'type' => 'warning',
                'description' => 'Perlu follow up sebelum lewat tempo',
            ],
            [
                'label' => 'Cashout subkon jatuh tempo',
                'value' => $count('cashout_subkon'),
                'type' => 'warning',
                'description' => 'Termin subkon belum dibayar',
            ],
            [
                'label' => 'Bangunan telat',
                'value' => $count('pembangunan_telat'),
                'type' => 'danger',
                'description' => 'Progres belum selesai melewati rencana selesai',
            ],
            [
                'label' => 'Komplain aktif',
                'value' => (int) ($production['komplain_aktif'] ?? 0),
                'type' => 'info',
                'description' => 'Komplain sales/produksi yang masih perlu dipantau',
            ],
        ];
    }

    private function getDashboardHasilAkadSummary(int $id_proyek, string $sdate, string $edate): array
    {
        $pengajuanAgg = $this->db->table('pencairan_akad_pengajuan')
            ->select("id_plan,
                      SUM(CASE WHEN status IN ('active','partial') THEN total_pengajuan - total_cair ELSE 0 END) AS outstanding,
                      SUM(CASE WHEN status != 'void' THEN total_cair ELSE 0 END) AS total_cair")
            ->groupBy('id_plan')
            ->getCompiledSelect();

        $row = $this->db->table('mkdt m')
            ->select('
                SUM(m.harga_kpr_acc) AS total_hasil_akad,
                SUM(COALESCE(pg.outstanding, 0)) AS pengajuan_pencairan,
                SUM(COALESCE(pg.total_cair, 0)) AS sudah_cair
            ', false)
            ->join('kavling k', 'k.id_mkdt = m.id_mkdt')
            ->join('jalan j', 'j.id_jalan = k.id_jalan')
            ->join('cluster cl', 'cl.id_cluster = j.id_cluster')
            ->join('pencairan_akad_plan pap', 'pap.id_mkdt = m.id_mkdt', 'left')
            ->join("({$pengajuanAgg}) pg", 'pg.id_plan = pap.id', 'left')
            ->where('cl.id_proyek', $id_proyek)
            ->where('m.status_mkdt', 'Akad')
            ->where('m.is_kpr', 1)
            ->where('m.akad_tgl >=', $sdate)
            ->where('m.akad_tgl <=', $edate)
            ->get()
            ->getRow();

        $total_hasil_akad = (float) ($row->total_hasil_akad ?? 0);
        $sudah_cair = (float) ($row->sudah_cair ?? 0);

        return [
            'total_hasil_akad' => $total_hasil_akad,
            'pengajuan_pencairan' => (float) ($row->pengajuan_pencairan ?? 0),
            'sudah_cair' => $sudah_cair,
            'sisa_cair' => max(0, $total_hasil_akad - $sudah_cair),
        ];
    }

    private function getDashboardTiketMasalahSummary(int $id_proyek, string $sdate, string $edate): array
    {
        $startDt = $this->db->escape($sdate . ' 00:00:00');
        $endDt = $this->db->escape($edate . ' 23:59:59');

        $rows = $this->db->table('tiket_masalah tm')
            ->select('
                tm.id, tm.keterangan, tm.status, tm.prioritas, tm.created_at, tm.updated_at,
                tm.ref_type, tm.ref_id, tm.id_proyek, COALESCE(jk.id_cluster, jo.id_cluster) as target_cluster_id,
                IF(tm.ref_type = "kavling", CONCAT(jk.nama_jalan, " - ", k.no_kavling), CONCAT(jo.nama_jalan, " - ", o.nama)) as lokasi
            ')
            ->join('kavling k', 'k.id_kavling = tm.ref_id AND tm.ref_type = "kavling"', 'left')
            ->join('jalan jk', 'jk.id_jalan = k.id_jalan', 'left')
            ->join('others o', 'o.id = tm.ref_id AND tm.ref_type = "others"', 'left')
            ->join('jalan jo', 'jo.id_jalan = o.id_jalan', 'left')
            ->where('tm.id_proyek', $id_proyek)
            ->where("COALESCE(tm.updated_at, tm.created_at) >= {$startDt} AND COALESCE(tm.updated_at, tm.created_at) <= {$endDt}", null, false)
            ->orderBy('tm.updated_at', 'DESC')
            ->limit(5)
            ->get()
            ->getResult();

        return [
            'recent_tickets' => $rows
        ];
    }

    function getBookingAkad($field = 'booking_tgl', $id_proyek = null, $thn = null, $bln = null)
    {
        $allowedFields = ['booking_tgl', 'akad_tgl', 'akad_indent_tgl', 'sp3k_tgl', 'wawancara_tgl'];
        if (! in_array($field, $allowedFields, true)) {
            $field = 'booking_tgl';
        }

        $id_proyek = (int) $id_proyek;
        $thn = (int) $thn;
        if ($thn <= 0) {
            return [];
        }

        // Definisi sama dengan DashboardService::getStockAndSalesSummary (sumber tunggal angka dashboard)
        $notBatal = "(COALESCE(mkdt.is_batal, 0) = 0 AND LOWER(TRIM(COALESCE(mkdt.status_mkdt, ''))) != 'batal')";
        if ($field === 'booking_tgl') {
            $dateExpr = "(CASE WHEN mkdt.booking_tgl IS NOT NULL AND mkdt.booking_tgl > '1000-01-01' THEN mkdt.booking_tgl ELSE DATE(mkdt.created_at) END)";
            $notBackfill = $this->db->fieldExists('is_selesai_backfill', 'kavling')
                ? 'NOT (kavling.id_kavling IS NOT NULL AND COALESCE(kavling.is_selesai_backfill, 0) = 1 AND kavling.id_mkdt = mkdt.id_mkdt)'
                : '1 = 1';
            $salesCond = "{$notBackfill} AND ({$notBatal} OR (COALESCE(mkdt.akad_indent, 0) = 0 AND COALESCE(mkdt.akad, 0) = 0))";
        } elseif ($field === 'akad_tgl') {
            $dateExpr = "(CASE WHEN mkdt.akad_tgl IS NOT NULL AND mkdt.akad_tgl > '1000-01-01' THEN mkdt.akad_tgl WHEN mkdt.akad_indent_tgl IS NOT NULL AND mkdt.akad_indent_tgl > '1000-01-01' THEN mkdt.akad_indent_tgl ELSE NULL END)";
            $salesCond = "{$notBatal} AND (COALESCE(mkdt.akad_indent, 0) = 1 OR COALESCE(mkdt.akad, 0) = 1)";
        } else {
            $dateExpr = "mkdt.{$field}";
            $salesCond = '1 = 1';
        }

        if ($bln !== null) {
            $bln = (int) $bln;

            return $this->db->table('mkdt')
                ->select("
                    YEAR({$dateExpr}) AS tahun,
                    MONTH({$dateExpr}) AS bulan,
                    DAY({$dateExpr}) AS hari,
                    COUNT({$dateExpr}) AS jumlah
                ", false)
                ->join('kavling', 'kavling.id_kavling = mkdt.id_kavling', 'left')
                ->join('jalan', 'jalan.id_jalan = kavling.id_jalan', 'left')
                ->join('cluster', 'cluster.id_cluster = jalan.id_cluster', 'left')
                ->join('proyek', 'proyek.id_proyek = cluster.id_proyek', 'left')
                ->join('konsumen', 'konsumen.id_konsumen = mkdt.id_konsumen', 'left')
                ->where("COALESCE(NULLIF(mkdt.id_proyek, 0), cluster.id_proyek) = " . $id_proyek, null, false)
                ->where("{$dateExpr} IS NOT NULL", null, false)
                ->where($salesCond, null, false)
                ->where("{$dateExpr} > '1970-01-01'", null, false)
                ->where("YEAR({$dateExpr}) = " . (int) $thn, null, false)
                ->where("MONTH({$dateExpr}) = " . (int) $bln, null, false)
                ->groupBy("YEAR({$dateExpr}), MONTH({$dateExpr}), DAY({$dateExpr})")
                ->get()->getResult();
        }

        $rows = $this->db->table('mkdt')
            ->select("
                MONTH({$dateExpr}) AS bulan,
                mkdt.id_mkdt,
                mkdt.id_kavling,
                mkdt.status_mkdt,
                mkdt.no_nup,
                jalan.nama_jalan,
                kavling.no_kavling,
                konsumen.nama_konsumen
            ", false)
            ->join('kavling', 'kavling.id_kavling = mkdt.id_kavling', 'left')
            ->join('jalan', 'jalan.id_jalan = kavling.id_jalan', 'left')
            ->join('cluster', 'cluster.id_cluster = jalan.id_cluster', 'left')
            ->join('proyek', 'proyek.id_proyek = cluster.id_proyek', 'left')
            ->join('konsumen', 'konsumen.id_konsumen = mkdt.id_konsumen', 'left')
            ->where("COALESCE(NULLIF(mkdt.id_proyek, 0), cluster.id_proyek) = " . $id_proyek, null, false)
            ->where("{$dateExpr} IS NOT NULL", null, false)
            ->where($salesCond, null, false)
            ->where("{$dateExpr} > '1970-01-01'", null, false)
            ->where("YEAR({$dateExpr}) = " . (int) $thn, null, false)
            ->orderBy(
                "MONTH({$dateExpr}) ASC, CASE WHEN LOWER(TRIM(COALESCE(mkdt.status_mkdt, ''))) = 'nup' THEN 1 ELSE 0 END ASC, kavling.no_kavling ASC, mkdt.no_nup ASC, mkdt.id_mkdt ASC",
                '',
                false
            )
            ->get()->getResult();

        $grouped = [];
        foreach ($rows as $r) {
            $bulan = (int) ($r->bulan ?? 0);
            if ($bulan < 1 || $bulan > 12) {
                continue;
            }

            $statusMkdt   = trim((string) ($r->status_mkdt ?? ''));
            $noNup        = trim((string) ($r->no_nup ?? ''));
            $namaKonsumen = trim((string) ($r->nama_konsumen ?? ''));
            $idKavling    = (int) ($r->id_kavling ?? 0);
            $isNup        = (strtolower($statusMkdt) === 'nup') || $idKavling <= 0;
            $isFromNup    = $noNup !== '';
            $noKavling    = trim((string) ($r->no_kavling ?? ''));
            $namaJalan    = trim((string) ($r->nama_jalan ?? ''));
            $kavlingLabel = ($idKavling > 0 && $noKavling !== '')
                ? trim(($namaJalan !== '' ? $namaJalan . ' ' : '') . 'No. ' . $noKavling)
                : '';

            if ($isNup) {
                $label = trim(preg_replace(
                    '/\s+/',
                    ' ',
                    'NUP ' . ($noNup !== '' ? $noNup : '-') . ($namaKonsumen !== '' ? ' — ' . $namaKonsumen : '')
                ));
            } elseif ($isFromNup) {
                $label = ($kavlingLabel !== '' ? $kavlingLabel : 'Unit') . " (NUP {$noNup})";
            } else {
                $label = $kavlingLabel !== '' ? $kavlingLabel : ($namaKonsumen !== '' ? $namaKonsumen : '-');
            }

            $grouped[$bulan][] = [
                'label'         => $label,
                'kavling_label' => $kavlingLabel,
                'is_nup'        => $isNup,
                'is_from_nup'   => $isFromNup,
                'no_nup'        => $noNup !== '' ? $noNup : null,
                'nama_konsumen' => $namaKonsumen !== '' ? $namaKonsumen : null,
                'status_mkdt'   => $statusMkdt !== '' ? $statusMkdt : null,
            ];
        }

        $result = [];
        foreach ($grouped as $bulan => $items) {
            $result[] = (object) [
                'tahun'   => $thn,
                'bulan'   => $bulan,
                'jumlah'  => count($items),
                'kavling' => array_column($items, 'label'),
                'items'   => $items,
            ];
        }

        return $result;
    }
    function loadAktivitas()
    {
        $r['token'] = csrf_hash();
        $offset = (int) $this->request->getVar('offset');
        $id_proyek = resolve_active_proyek_id($this->request->getVar('id_proyek'));

        $r['aktivitas'] = $this->notif->getActivity(true, $offset, $id_proyek);

        return $this->response->setJSON($r);
    }
    function generateMenu($menu)
    {
        $div = '<div id="' . $menu['id'] . '" class="float div_menu">';
    }
    function getMenuBtn()
    {
        $k = '';
        foreach (user()->getRoles() as $key => $val) {
            $k = $key;
        }

        $r['token'] = csrf_hash();
        $r['menu'] = $this->siteplanMenuService->renderForRole((int) $k);
        return $this->response->setJSON($r);
    }

    public function getMenuItemsJson()
    {
        $k = 0;
        foreach (user()->getRoles() as $key => $val) {
            $k = (int) $key;
        }

        return $this->response->setJSON([
            'token' => csrf_hash(),
            'items' => $this->siteplanMenuService->getActionItemsForList($k),
        ]);
    }

    function getKop()
    {
        $data['token'] = csrf_hash();
        // $id_proyek = $this->request->getPost('id_proyek');

        $search = "";
        if ($this->request->getPost('search'))
            $search = $this->request->getPost('search');

        $data['data'] = $this->db->table('kopsurat')
            ->like('nama', $search)
            ->get()->getResult();
        // $data['token'] = csrf_hash();
        return $this->response->setJSON($data);
    }
    function getHak($id_user, $nama_hak = null)
    {
        $q = $this->db->table('hak_akses')
            ->like('id_users', $id_user);
        if ($nama_hak)
            $q->like('nama_hak', ";" . $nama_hak . ";");
        return $q->get()->getResult();
    }
}
