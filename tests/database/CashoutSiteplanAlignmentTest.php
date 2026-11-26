<?php

use App\Models\KonsumenModel;
use App\Repositories\Keuangan\Cashout\CashoutKavlingRepo;
use App\Repositories\Keuangan\CashoutAlokasiRepository;
use App\Repositories\Keuangan\CashOutRepository;
use App\Repositories\Keuangan\CashoutSourceRepository;
use App\Repositories\Keuangan\CoaRepository;
use App\Repositories\Mkdt\KonsumenRepository;
use App\Repositories\Siteplan\SiteplanRepository;
use App\Repositories\Transaksi\KavlingRepository;
use App\Services\FileAccessService;
use App\Services\Keuangan\Cashout\CashoutKavlingService;
use App\Services\Keuangan\CashOutService;
use App\Services\Keuangan\FinanceLedgerService;
use App\Services\Keuangan\SumberPembayaran\ProduksiSourceAdapter;
use App\Services\Keuangan\SumberPembayaran\SumberPembayaranService;
use App\Services\Mkdt\KonsumenService as MkdtKonsumenService;
use App\Services\PencairanAkadService;
use App\Services\Siteplan\SiteplanDetailService;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;

final class CashoutSiteplanAlignmentTest extends CIUnitTestCase
{
    private BaseConnection $testDb;
    private CashOutRepository $cashoutRepo;
    private CashoutAlokasiRepository $alokasiRepo;
    private CashoutSourceRepository $sourceRepo;
    private CoaRepository $coaRepo;
    private FinanceLedgerService $ledgerService;
    private SumberPembayaranService $sumberService;
    private ProduksiSourceAdapter $produksiAdapter;
    private FileAccessService $fileAccessService;
    private CashOutService $cashoutService;
    private CashoutKavlingRepo $kavlingRepo;
    private CashoutKavlingService $kavlingService;

    protected function setUp(): void
    {
        parent::setUp();

        if (! function_exists('site_url')) {
            helper('url');
        }

        $this->testDb = Database::connect([
            'DBDriver'    => 'SQLite3',
            'database'    => ':memory:',
            'DBPrefix'    => '',
            'DBDebug'     => true,
            'foreignKeys' => false,
        ], false);

        $this->createSchema();
        $this->seedBaselineData();

        $this->cashoutRepo       = new CashOutRepository($this->testDb);
        $this->alokasiRepo       = new CashoutAlokasiRepository($this->testDb);
        $this->sourceRepo        = new CashoutSourceRepository($this->testDb);
        $this->coaRepo           = new CoaRepository($this->testDb);
        $this->ledgerService     = new FinanceLedgerService($this->testDb);
        $this->produksiAdapter   = new ProduksiSourceAdapter($this->testDb);
        $this->sumberService     = new SumberPembayaranService(
            [$this->produksiAdapter],
            $this->sourceRepo,
            null,
            $this->testDb
        );
        $this->fileAccessService = new FileAccessService($this->testDb);

        $testKavlingRepo = new class($this->testDb) extends KavlingRepository {
            public function __construct(BaseConnection $db)
            {
                $this->db = $db;
            }

            public function getKavlingById(int $idKavling): ?object
            {
                $row = $this->db->table('kavling')
                    ->select('kavling.id_kavling, kavling.id_mkdt, kavling.no_kavling, jalan.nama_jalan')
                    ->join('jalan', 'jalan.id_jalan = kavling.id_jalan')
                    ->where('kavling.id_kavling', $idKavling)
                    ->get()
                    ->getRow();

                return $row ?: null;
            }
        };

        $konsumenService = new MkdtKonsumenService(
            new KonsumenModel($this->testDb),
            new KonsumenRepository($this->testDb),
            $testKavlingRepo
        );

        $this->cashoutService = new CashOutService(
            $this->cashoutRepo,
            $konsumenService,
            $this->testDb,
            null,
            $this->alokasiRepo,
            $this->sourceRepo,
            $this->coaRepo,
            $this->ledgerService,
            $this->sumberService,
            $this->fileAccessService
        );

        $this->kavlingRepo    = new CashoutKavlingRepo($this->testDb);
        $this->kavlingService = new CashoutKavlingService(
            $this->kavlingRepo,
            $this->testDb,
            null,
            null,
            $this->fileAccessService
        );
    }

    protected function tearDown(): void
    {
        $this->testDb->close();
        parent::tearDown();
    }

    public function testGetKavlingContextWithAndWithoutKonsumenSingleMultiAndLampiranRbac(): void
    {
        $this->assertNull($this->cashoutService->getKavlingContext(0, 9, true));
        $this->assertNull($this->cashoutService->getKavlingContext(999999, 9, true));

        // 1. Direct single kavling 101 dengan sumber bayar_produksi #1 (partial cover 300k dari 500k)
        $single = $this->cashoutService->saveCashOutV2([
            'id_proyek'       => 10,
            'id_item_cashout' => 1,
            'id_coa'          => 101,
            'id_coa_kas'      => 102,
            'tanggal_bayar'   => '2026-11-25',
            'total'           => 300000,
            'penerima'        => 'PLN Bekasi',
            'keterangan'      => 'Bayar KWH sebagian',
            'target_type'     => 'kavling',
            'kavling_ids'     => [101],
            'sources'         => [
                ['source_type' => 'bayar_produksi', 'source_id' => 1, 'nominal_covered' => 300000],
            ],
        ], null, 9);
        $this->assertTrue($single['success']);
        $idSingle = (int) $single['data']['id'];

        $this->testDb->table('cashout')->where('id', $idSingle)->update([
            'lampiran_path' => 'uploads/cashout/20261125/kwitansi_pln.pdf',
            'lampiran_name' => 'kwitansi_pln.pdf',
        ]);

        // 2. Multi-kavling 101, 102, 104 (termasuk kavling 104 tanpa konsumen)
        $multi = $this->cashoutService->saveCashOutV2([
            'id_proyek'       => 10,
            'id_item_cashout' => 2,
            'id_coa'          => 103,
            'id_coa_kas'      => 102,
            'tanggal_bayar'   => '2026-11-26',
            'total'           => 900000,
            'penerima'        => 'PDAM Tirta',
            'keterangan'      => 'Pemasangan pipa 3 kavling',
            'target_type'     => 'kavling',
            'allocation_mode' => 'auto_equal',
            'kavling_ids'     => [101, 102, 104],
        ], null, 9);
        $this->assertTrue($multi['success']);
        $idMulti = (int) $multi['data']['id'];

        // A. Kavling 101 dengan konsumen + lampiran diizinkan ($canAccessLampiran = true)
        $ctx101Allowed = $this->cashoutService->getKavlingContext(101, 9, true);
        $this->assertNotNull($ctx101Allowed);
        $this->assertSame(101, $ctx101Allowed['kavling']->id_kavling);
        $this->assertSame(10, $ctx101Allowed['kavling']->id_proyek);
        $this->assertSame('Proyek Alpha', $ctx101Allowed['kavling']->nama_proyek);
        $this->assertSame(1, $ctx101Allowed['kavling']->id_cluster);
        $this->assertSame('Cluster Alpha', $ctx101Allowed['kavling']->nama_cluster);
        $this->assertSame(1, $ctx101Allowed['kavling']->id_jalan);
        $this->assertSame('Blok A', $ctx101Allowed['kavling']->nama_jalan);
        $this->assertSame('1', $ctx101Allowed['kavling']->no_kavling);
        $this->assertSame(72.0, (float) $ctx101Allowed['kavling']->luas_kavling);
        $this->assertSame('36/72 Standar', $ctx101Allowed['kavling']->nama_tipe);
        $this->assertSame(1, $ctx101Allowed['kavling']->id_mkdt);

        $this->assertNotNull($ctx101Allowed['konsumen']);
        $this->assertSame('Andi Wijaya', $ctx101Allowed['konsumen']->nama_konsumen);
        $this->assertSame(10000000.0, $ctx101Allowed['biaya_mkdt']['harga_uang_muka']);
        $this->assertSame(10000000.0, $ctx101Allowed['biaya_mkdt']['total_um']);

        $this->assertCount(2, $ctx101Allowed['riwayat_bayar']);
        // Urut tanggal DESC: multi (2026-11-26) di index 0, single (2026-11-25) di index 1
        $rowMulti  = $ctx101Allowed['riwayat_bayar'][0];
        $rowSingle = $ctx101Allowed['riwayat_bayar'][1];

        $this->assertSame($idMulti, (int) $rowMulti->id);
        $this->assertSame(300000.0, (float) $rowMulti->nominal);
        $this->assertSame(900000.0, (float) $rowMulti->total_header);
        $this->assertSame(3, (int) $rowMulti->kavling_count);
        $this->assertSame(0, (int) $rowMulti->sources_count);
        $this->assertSame('auto_equal', $rowMulti->allocation_type);
        $this->assertSame('multi_kavling', $rowMulti->target_scope);
        $this->assertSame('6102', $rowMulti->coa_no_akun);
        $this->assertSame('Biaya Air PDAM', $rowMulti->coa_nama_akun);
        $this->assertSame('1101', $rowMulti->coa_kas_no_akun);
        $this->assertSame('Kas Proyek Alpha', $rowMulti->coa_kas_nama_akun);
        $this->assertSame('PDAM Tirta', $rowMulti->penerima);
        $this->assertFalse($rowMulti->has_lampiran);
        $this->assertNull($rowMulti->lampiran_access_url);
        $this->assertNull($rowMulti->lampiran_download_url);

        $this->assertSame($idSingle, (int) $rowSingle->id);
        $this->assertSame(300000.0, (float) $rowSingle->nominal);
        $this->assertSame(300000.0, (float) $rowSingle->total_header);
        $this->assertSame(1, (int) $rowSingle->kavling_count);
        $this->assertSame(1, (int) $rowSingle->sources_count);
        $this->assertSame('direct', $rowSingle->allocation_type);
        $this->assertSame('single_kavling', $rowSingle->target_scope);
        $this->assertSame('6101', $rowSingle->coa_no_akun);
        $this->assertSame('Biaya Listrik PLN', $rowSingle->coa_nama_akun);
        $this->assertSame('1101', $rowSingle->coa_kas_no_akun);
        $this->assertSame('Kas Proyek Alpha', $rowSingle->coa_kas_nama_akun);
        $this->assertSame('PLN Bekasi', $rowSingle->penerima);
        $this->assertTrue($rowSingle->has_lampiran);
        $this->assertSame('kwitansi_pln.pdf', $rowSingle->lampiran_name);
        $this->assertNotNull($rowSingle->lampiran_access_url);
        $this->assertStringContainsString('files/cashout_lampiran/' . $idSingle, (string) $rowSingle->lampiran_access_url);
        $this->assertStringContainsString('sig=', (string) $rowSingle->lampiran_access_url);
        $this->assertNotNull($rowSingle->lampiran_download_url);
        $this->assertStringContainsString('download=1', (string) $rowSingle->lampiran_download_url);

        // Sumber tersedia untuk kavling 101: hanya bayar_produksi #1 (sisa 200k), #2 (lunas) dan #3 (kavling 102) tidak masuk
        $this->assertCount(1, $ctx101Allowed['sumber_tersedia']);
        $this->assertSame(1, $ctx101Allowed['sumber_tersedia'][0]['source_id']);
        $this->assertSame(200000.0, $ctx101Allowed['sumber_tersedia'][0]['nominal_sisa']);
        $this->assertSame('sebagian', $ctx101Allowed['sumber_tersedia'][0]['status_cashout']);

        // B. RBAC lampiran ditolak ($canAccessLampiran = false) -> access & download URL wajib null
        $ctx101Denied = $this->cashoutService->getKavlingContext(101, 6, false);
        $this->assertNotNull($ctx101Denied);
        $this->assertTrue($ctx101Denied['riwayat_bayar'][1]->has_lampiran);
        $this->assertNull($ctx101Denied['riwayat_bayar'][1]->lampiran_access_url);
        $this->assertNull($ctx101Denied['riwayat_bayar'][1]->lampiran_download_url);

        // B2. RBAC lampiran otomatis via auth_groups_users ($canAccessLampiran = null)
        $ctxAutoKeuangan = $this->cashoutService->getKavlingContext(101, 9);
        $this->assertNotNull($ctxAutoKeuangan['riwayat_bayar'][1]->lampiran_access_url);
        $this->assertTrue($ctxAutoKeuangan['can_manage']);

        $ctxAutoPlanning = $this->cashoutService->getKavlingContext(101, 6);
        $this->assertNull($ctxAutoPlanning['riwayat_bayar'][1]->lampiran_access_url);
        $this->assertFalse($ctxAutoPlanning['can_manage']);

        // C. Kavling 104 tanpa konsumen (id_mkdt = null, tipe_manual = 'Tipe Custom 45', luas_tanah = 90)
        $ctx104 = $this->cashoutService->getKavlingContext(104, 9, true);
        $this->assertNotNull($ctx104);
        $this->assertSame(104, $ctx104['kavling']->id_kavling);
        $this->assertNull($ctx104['kavling']->id_mkdt);
        $this->assertSame(90.0, (float) $ctx104['kavling']->luas_kavling);
        $this->assertSame('Tipe Custom 45', $ctx104['kavling']->nama_tipe);
        $this->assertNull($ctx104['konsumen']);
        $this->assertSame([], $ctx104['biaya_mkdt']);
        $this->assertCount(1, $ctx104['riwayat_bayar']);
        $this->assertSame(300000.0, (float) $ctx104['riwayat_bayar'][0]->nominal);
        $this->assertSame(900000.0, (float) $ctx104['riwayat_bayar'][0]->total_header);
        $this->assertSame(3, (int) $ctx104['riwayat_bayar'][0]->kavling_count);
    }

    public function testCashoutKavlingRepoServiceAndSiteplanDetailEnrichV2MetadataAndLampiranRbac(): void
    {
        $saved = $this->cashoutService->saveCashOutV2([
            'id_proyek'       => 10,
            'id_item_cashout' => 1,
            'id_coa'          => 101,
            'id_coa_kas'      => 102,
            'tanggal_bayar'   => '2026-11-26',
            'total'           => 600000,
            'penerima'        => 'Vendor Air',
            'keterangan'      => 'Multi kavling 101 & 102',
            'target_type'     => 'kavling',
            'allocation_mode' => 'auto_equal',
            'kavling_ids'     => [101, 102],
        ], null, 9);
        $this->assertTrue($saved['success']);
        $idCashout = (int) $saved['data']['id'];

        $this->testDb->table('cashout')->where('id', $idCashout)->update([
            'lampiran_path' => 'uploads/cashout/20261126/nota_air.jpg',
            'lampiran_name' => 'nota_air.jpg',
        ]);

        // 1. CashoutKavlingRepo::getCashoutRowsByKavling() membawa metadata V2 lengkap
        $rows101 = $this->kavlingRepo->getCashoutRowsByKavling(101);
        $this->assertCount(1, $rows101);
        $row = $rows101[0];
        $this->assertSame($idCashout, (int) $row->id_cashout);
        $this->assertSame('CO/2026/11/0001', $row->no_voucher);
        $this->assertSame('6101', $row->coa_no_akun);
        $this->assertSame('Biaya Listrik PLN', $row->coa_nama_akun);
        $this->assertSame('1101', $row->coa_kas_no_akun);
        $this->assertSame('Kas Proyek Alpha', $row->coa_kas_nama_akun);
        $this->assertSame('Vendor Air', $row->penerima);
        $this->assertSame('auto_equal', $row->allocation_type);
        $this->assertSame(600000.0, (float) $row->total_header);
        $this->assertSame(300000.0, (float) $row->nominal);
        $this->assertSame(2, (int) $row->kavling_count);
        $this->assertSame('uploads/cashout/20261126/nota_air.jpg', $row->lampiran_path);
        $this->assertSame('nota_air.jpg', $row->lampiran_name);

        // 2. CashoutKavlingRepo::getDetailList() tidak memangkas field V2
        $detailRepoRows = $this->kavlingRepo->getDetailList(101);
        $this->assertCount(1, $detailRepoRows);
        $detailRow = $detailRepoRows[0];
        $this->assertSame('2026-11-26', $detailRow->tanggal);
        $this->assertSame(300000.0, (float) $detailRow->nominal);
        $this->assertSame('Keuangan', $detailRow->departemen);
        $this->assertSame($idCashout, (int) $detailRow->id_cashout);
        $this->assertSame('CO/2026/11/0001', $detailRow->no_voucher);
        $this->assertSame('6101', $detailRow->coa_no_akun);
        $this->assertSame('1101', $detailRow->coa_kas_no_akun);
        $this->assertSame('Kas Proyek Alpha', $detailRow->coa_kas_nama_akun);
        $this->assertSame('Vendor Air', $detailRow->penerima);
        $this->assertSame(600000.0, (float) $detailRow->total_header);
        $this->assertSame(2, (int) $detailRow->kavling_count);

        // 3. CashoutKavlingService::getDetailList() RBAC lampiran ([1,2,3,9] vs non-[1,2,3,9])
        $svcKeuangan = $this->kavlingService->getDetailList(101, 9);
        $this->assertSame('success', $svcKeuangan['status']);
        $this->assertCount(1, $svcKeuangan['data']);
        $this->assertTrue($svcKeuangan['data'][0]['has_lampiran']);
        $this->assertNotNull($svcKeuangan['data'][0]['lampiran_access_url']);
        $this->assertStringContainsString('files/cashout_lampiran/' . $idCashout, (string) $svcKeuangan['data'][0]['lampiran_access_url']);
        $this->assertNotNull($svcKeuangan['data'][0]['lampiran_download_url']);

        $svcPlanning = $this->kavlingService->getDetailList(101, 6);
        $this->assertSame('success', $svcPlanning['status']);
        $this->assertTrue($svcPlanning['data'][0]['has_lampiran']);
        $this->assertNull($svcPlanning['data'][0]['lampiran_access_url']);
        $this->assertNull($svcPlanning['data'][0]['lampiran_download_url']);

        // 4. SiteplanDetailService::getDetail() RBAC lampiran pada $d['cashout'] dan $d['finance_flow']['expense_rows']
        $stubSiteplanRepo = $this->createMock(SiteplanRepository::class);
        $stubSiteplanRepo->method('getDetailMkdt')->willReturn(null);
        $stubSiteplanRepo->method('getDetailKavling')->willReturn(null);
        $stubSiteplanRepo->method('getDetailKeuanganByMkdt')->willReturn([]);
        $stubSiteplanRepo->method('getLastQueryString')->willReturn('');
        $stubSiteplanRepo->method('getDetailLogPembayaranByMkdt')->willReturn([]);
        $stubSiteplanRepo->method('getDetailLogPembayaranDetailByMkdt')->willReturn([]);
        $stubSiteplanRepo->method('getDetailLastKeuanganUserByMkdt')->willReturn(null);
        $stubSiteplanRepo->method('getDetailLegal')->willReturn(null);
        $stubSiteplanRepo->method('getDetailProduksi')->willReturn(null);
        $stubSiteplanRepo->method('getDetailFileProduksi')->willReturn([]);
        $stubSiteplanRepo->method('getDetailFilePph')->willReturn([]);
        $stubSiteplanRepo->method('getDetailFilePpn')->willReturn([]);
        $stubSiteplanRepo->method('getDetailHutangSubkon')->willReturn([]);
        $stubSiteplanRepo->method('getDetailBayarProduksi')->willReturn([]);
        $stubSiteplanRepo->method('getDetailSi')->willReturn([]);
        $stubSiteplanRepo->method('getDetailFinanceLedgerIncome')->willReturn([]);
        $stubSiteplanRepo->method('getDetailBankRetensiPending')->willReturn(0.0);
        $stubSiteplanRepo->method('getDetailDanaAkadSummary')->willReturn(['total_nominal' => 0.0, 'total_pending' => 0.0]);

        $stubPencairanAkad = $this->createMock(PencairanAkadService::class);
        $stubPencairanAkad->method('getData')->willReturn([]);

        $siteplanDetailSvc = new SiteplanDetailService(
            $stubSiteplanRepo,
            $this->cashoutRepo,
            $this->kavlingRepo,
            $stubPencairanAkad,
            $this->fileAccessService
        );

        $detailKeuangan = $siteplanDetailSvc->getDetail(101, null, null, null, 9);
        $this->assertCount(1, $detailKeuangan['cashout']);
        $this->assertNotNull($detailKeuangan['cashout'][0]->lampiran_access_url);
        $this->assertNotNull($detailKeuangan['cashout'][0]->lampiran_download_url);
        $this->assertCount(1, $detailKeuangan['finance_flow']['expense_rows']);
        $this->assertNotNull($detailKeuangan['finance_flow']['expense_rows'][0]->lampiran_access_url);
        $this->assertNotNull($detailKeuangan['finance_flow']['expense_rows'][0]->lampiran_download_url);

        $detailPlanning = $siteplanDetailSvc->getDetail(101, null, null, null, 6);
        $this->assertCount(1, $detailPlanning['cashout']);
        $this->assertNull($detailPlanning['cashout'][0]->lampiran_access_url);
        $this->assertNull($detailPlanning['cashout'][0]->lampiran_download_url);
        $this->assertCount(1, $detailPlanning['finance_flow']['expense_rows']);
        $this->assertNull($detailPlanning['finance_flow']['expense_rows'][0]->lampiran_access_url);
        $this->assertNull($detailPlanning['finance_flow']['expense_rows'][0]->lampiran_download_url);
    }

    public function testProduksiSourceAdapterFiltersByKavling(): void
    {
        $rowsKav101 = $this->produksiAdapter->fetchList(['id_proyek' => 10, 'id_kavling' => 101]);
        $this->assertCount(2, $rowsKav101);
        foreach ($rowsKav101 as $row) {
            $this->assertSame(101, $row['id_kavling']);
        }

        $rowsKav102 = $this->produksiAdapter->fetchList(['id_proyek' => 10, 'id_kavling' => 102]);
        $this->assertCount(1, $rowsKav102);
        $this->assertSame(3, $rowsKav102[0]['source_id']);
        $this->assertSame(102, $rowsKav102[0]['id_kavling']);

        $rowsKav104 = $this->produksiAdapter->fetchList(['id_proyek' => 10, 'id_kavling' => 104]);
        $this->assertSame([], $rowsKav104);
    }

    private function createSchema(): void
    {
        $this->testDb->query('CREATE TABLE proyek (id_proyek INTEGER PRIMARY KEY, nama_proyek TEXT, kode_keuangan TEXT, order_by INTEGER, deleted_at TEXT)');
        $this->testDb->query('CREATE TABLE cluster (id_cluster INTEGER PRIMARY KEY, id_proyek INTEGER, nama_cluster TEXT, is_active INTEGER, deleted_at TEXT)');
        $this->testDb->query('CREATE TABLE jalan (id_jalan INTEGER PRIMARY KEY, id_cluster INTEGER, nama_jalan TEXT, deleted_at TEXT)');
        $this->testDb->query('CREATE TABLE tipe (id_tipe INTEGER PRIMARY KEY, tipe_rumah TEXT, no_tipe_rumah TEXT, lt REAL, lb REAL)');
        $this->testDb->query('CREATE TABLE konsumen (
            id_konsumen INTEGER PRIMARY KEY,
            nama_konsumen TEXT,
            nik TEXT,
            npwp TEXT,
            alamat_konsumen TEXT,
            hp_konsumen TEXT,
            email_konsumen TEXT,
            no_spptb TEXT,
            file_ktp TEXT,
            file_npwp TEXT,
            file_data_diri TEXT,
            nama_instansi TEXT,
            alamat_instansi TEXT,
            tel_instansi TEXT,
            email_instansi TEXT,
            alamat_surat TEXT,
            pekerjaan TEXT,
            lama_bekerja TEXT,
            bidang_pekerjaan TEXT,
            status_pernikahan TEXT,
            nama_pasangan TEXT,
            nik_pasangan TEXT,
            hp_pasangan TEXT,
            status_pekerjaan_pasangan TEXT,
            instansi_pasangan TEXT,
            sales TEXT,
            status_konsumen TEXT
        )');
        $this->testDb->query('CREATE TABLE mkdt (
            id_mkdt INTEGER PRIMARY KEY,
            id_konsumen INTEGER,
            booking_tgl TEXT,
            harga_jual REAL,
            harga_jual_net REAL,
            harga_kpr REAL,
            harga_kpr_acc REAL,
            harga_uang_muka REAL,
            harga_diskon_uang_muka REAL,
            harga_sbum REAL,
            harga_administrasi REAL,
            harga_bphtb REAL,
            harga_biaya_proses REAL,
            harga_ppn REAL,
            harga_penambahan_um REAL,
            harga_penambahan REAL,
            harga_penambahan_tanah REAL,
            edit_by INTEGER
        )');
        $this->testDb->query('CREATE TABLE kavling (id_kavling INTEGER PRIMARY KEY, id_mkdt INTEGER, id_jalan INTEGER, id_tipe INTEGER, tipe_manual TEXT, no_kavling TEXT, luas_tanah REAL)');
        $this->testDb->query('CREATE TABLE users (id INTEGER PRIMARY KEY, username TEXT, name TEXT)');
        $this->testDb->query('CREATE TABLE auth_groups_users (group_id INTEGER, user_id INTEGER)');
        $this->testDb->query('CREATE TABLE list_cashout (id INTEGER PRIMARY KEY, item TEXT, sort INTEGER, deleted_at TEXT)');
        $this->testDb->query('CREATE TABLE coa (id INTEGER PRIMARY KEY AUTOINCREMENT, id_proyek INTEGER, no_akun TEXT, nama_akun TEXT, tipe_akun TEXT, parent_id INTEGER, level INTEGER, is_header INTEGER, is_active INTEGER, sort_order INTEGER, add_by INTEGER, edit_by INTEGER, created_at TEXT, updated_at TEXT)');
        $this->testDb->query('CREATE TABLE coa_item_default (id INTEGER PRIMARY KEY AUTOINCREMENT, id_proyek INTEGER, id_item_cashout INTEGER, id_coa INTEGER, created_at TEXT, updated_at TEXT)');
        $this->testDb->query('CREATE TABLE cashout (id INTEGER PRIMARY KEY AUTOINCREMENT, id_kavling INTEGER, id_item_cashout INTEGER, nominal REAL, tanggal_bayar TEXT, keterangan TEXT, is_deleted INTEGER DEFAULT 0, deleted_at TEXT, deleted_by INTEGER, add_by INTEGER, created_at TEXT, edit_by INTEGER, updated_at TEXT, no_voucher TEXT UNIQUE, id_proyek INTEGER, total REAL DEFAULT 0, id_coa INTEGER, coa_no_akun TEXT, coa_nama_akun TEXT, id_coa_kas INTEGER, penerima TEXT, lampiran_path TEXT, lampiran_name TEXT, status TEXT DEFAULT "paid", void_reason TEXT, void_at TEXT, void_by INTEGER)');
        $this->testDb->query('CREATE TABLE cashout_alokasi (id INTEGER PRIMARY KEY AUTOINCREMENT, id_cashout INTEGER, target_type TEXT, id_kavling INTEGER, nominal REAL, allocation_type TEXT, created_at TEXT, updated_at TEXT)');
        $this->testDb->query('CREATE TABLE cashout_source (id INTEGER PRIMARY KEY AUTOINCREMENT, id_cashout INTEGER, source_type TEXT, source_id INTEGER, nominal_covered REAL, nominal_snapshot REAL, id_spp INTEGER, add_by INTEGER, created_at TEXT)');
        $this->testDb->query('CREATE TABLE finance_ledger (id INTEGER PRIMARY KEY AUTOINCREMENT, direction TEXT, source_type TEXT, source_id INTEGER, source_detail_id INTEGER, id_mkdt INTEGER, id_kavling INTEGER, id_proyek INTEGER, nominal REAL, tanggal_transaksi TEXT, label TEXT, keterangan TEXT, status TEXT DEFAULT "active", is_deleted INTEGER DEFAULT 0, deleted_at TEXT, deleted_by INTEGER, add_by INTEGER, created_at TEXT, edit_by INTEGER, updated_at TEXT, UNIQUE(source_type, source_id))');
        $this->testDb->query('CREATE TABLE list_bayar_produksi (id INTEGER PRIMARY KEY, item TEXT, sort INTEGER, deleted_at TEXT)');
        $this->testDb->query('CREATE TABLE bayar_produksi (id INTEGER PRIMARY KEY AUTOINCREMENT, id_kavling INTEGER, id_item_produksi INTEGER, nominal REAL, tanggal_bayar TEXT, keterangan TEXT, add_by INTEGER, created_at TEXT)');
    }

    private function seedBaselineData(): void
    {
        $this->testDb->table('proyek')->insert([
            'id_proyek'     => 10,
            'nama_proyek'   => 'Proyek Alpha',
            'kode_keuangan' => 'ALP',
            'order_by'      => 1,
            'deleted_at'    => null,
        ]);

        $this->testDb->table('cluster')->insert([
            'id_cluster'   => 1,
            'id_proyek'    => 10,
            'nama_cluster' => 'Cluster Alpha',
            'is_active'    => 1,
            'deleted_at'   => null,
        ]);

        $this->testDb->table('jalan')->insert([
            'id_jalan'   => 1,
            'id_cluster' => 1,
            'nama_jalan' => 'Blok A',
            'deleted_at' => null,
        ]);

        $this->testDb->table('tipe')->insert([
            'id_tipe'       => 1,
            'tipe_rumah'    => '36/72 Standar',
            'no_tipe_rumah' => 'T-36',
            'lt'            => 72,
            'lb'            => 36,
        ]);

        $this->testDb->table('konsumen')->insertBatch([
            ['id_konsumen' => 1, 'nama_konsumen' => 'Andi Wijaya'],
            ['id_konsumen' => 2, 'nama_konsumen' => 'Budi Santoso'],
        ]);

        $this->testDb->table('mkdt')->insertBatch([
            [
                'id_mkdt'         => 1,
                'id_konsumen'     => 1,
                'booking_tgl'     => '2026-10-01',
                'harga_jual'      => 185000000,
                'harga_jual_net'  => 180000000,
                'harga_kpr'       => 170000000,
                'harga_kpr_acc'   => 170000000,
                'harga_uang_muka' => 10000000,
                'edit_by'         => 9,
            ],
            [
                'id_mkdt'         => 2,
                'id_konsumen'     => 2,
                'booking_tgl'     => '2026-10-05',
                'harga_jual'      => 185000000,
                'harga_jual_net'  => 185000000,
                'harga_kpr'       => 180000000,
                'harga_kpr_acc'   => 180000000,
                'harga_uang_muka' => 5000000,
                'edit_by'         => 9,
            ],
        ]);

        $this->testDb->table('kavling')->insertBatch([
            ['id_kavling' => 101, 'id_mkdt' => 1, 'id_jalan' => 1, 'id_tipe' => 1, 'tipe_manual' => null, 'no_kavling' => '1', 'luas_tanah' => 72],
            ['id_kavling' => 102, 'id_mkdt' => 2, 'id_jalan' => 1, 'id_tipe' => 1, 'tipe_manual' => null, 'no_kavling' => '2', 'luas_tanah' => 72],
            ['id_kavling' => 104, 'id_mkdt' => null, 'id_jalan' => 1, 'id_tipe' => null, 'tipe_manual' => 'Tipe Custom 45', 'no_kavling' => '4', 'luas_tanah' => 90],
        ]);

        $this->testDb->table('users')->insertBatch([
            ['id' => 6, 'username' => 'planning_u', 'name' => 'Staf Planning'],
            ['id' => 7, 'username' => 'produksi_u', 'name' => 'Staf Produksi'],
            ['id' => 9, 'username' => 'keu_u', 'name' => 'Staf Keuangan'],
        ]);

        $this->testDb->table('auth_groups_users')->insertBatch([
            ['group_id' => 6, 'user_id' => 6],
            ['group_id' => 7, 'user_id' => 7],
            ['group_id' => 3, 'user_id' => 9],
        ]);

        $this->testDb->table('list_cashout')->insertBatch([
            ['id' => 1, 'item' => 'Listrik / PLN', 'sort' => 1, 'deleted_at' => null],
            ['id' => 2, 'item' => 'Air / PDAM', 'sort' => 2, 'deleted_at' => null],
        ]);

        $this->testDb->table('coa')->insertBatch([
            ['id' => 101, 'id_proyek' => 10, 'no_akun' => '6101', 'nama_akun' => 'Biaya Listrik PLN', 'tipe_akun' => 'Beban', 'parent_id' => null, 'level' => 0, 'is_header' => 0, 'is_active' => 1, 'sort_order' => 1],
            ['id' => 102, 'id_proyek' => 10, 'no_akun' => '1101', 'nama_akun' => 'Kas Proyek Alpha', 'tipe_akun' => 'Kas & Bank', 'parent_id' => null, 'level' => 0, 'is_header' => 0, 'is_active' => 1, 'sort_order' => 2],
            ['id' => 103, 'id_proyek' => 10, 'no_akun' => '6102', 'nama_akun' => 'Biaya Air PDAM', 'tipe_akun' => 'Beban', 'parent_id' => null, 'level' => 0, 'is_header' => 0, 'is_active' => 1, 'sort_order' => 3],
        ]);

        $this->testDb->table('list_bayar_produksi')->insertBatch([
            ['id' => 1, 'item' => 'KWH', 'sort' => 1, 'deleted_at' => null],
            ['id' => 2, 'item' => 'SLO & NIDI', 'sort' => 2, 'deleted_at' => null],
        ]);

        // Produksi sources: #1 (kav 101, 500k), #2 (kav 101, 250k sudah dicashout oleh cashout historis #99), #3 (kav 102, 400k)
        $this->testDb->table('bayar_produksi')->insertBatch([
            ['id' => 1, 'id_kavling' => 101, 'id_item_produksi' => 1, 'nominal' => 500000, 'tanggal_bayar' => '2026-11-01', 'keterangan' => 'KWH Kav 1', 'add_by' => 7, 'created_at' => '2026-11-01 08:00:00'],
            ['id' => 2, 'id_kavling' => 101, 'id_item_produksi' => 2, 'nominal' => 250000, 'tanggal_bayar' => '2026-11-02', 'keterangan' => 'SLO Lunas', 'add_by' => 7, 'created_at' => '2026-11-02 08:00:00'],
            ['id' => 3, 'id_kavling' => 102, 'id_item_produksi' => 1, 'nominal' => 400000, 'tanggal_bayar' => '2026-11-03', 'keterangan' => 'KWH Kav 2', 'add_by' => 7, 'created_at' => '2026-11-03 08:00:00'],
        ]);

        // Cashout #99 (milik kavling 102 agar tidak mengotori riwayat kavling 101, hanya menutup sumber produksi #2)
        $this->testDb->table('cashout')->insert([
            'id'              => 99,
            'id_kavling'      => 102,
            'id_item_cashout' => 1,
            'nominal'         => 250000,
            'tanggal_bayar'   => '2026-11-03',
            'keterangan'      => 'Penutup sumber #2',
            'is_deleted'      => 0,
            'no_voucher'      => 'CO/2026/10/0099',
            'id_proyek'       => 10,
            'total'           => 250000,
            'id_coa'          => 101,
            'coa_no_akun'     => '6101',
            'coa_nama_akun'   => 'Biaya Listrik PLN',
            'status'          => 'paid',
            'add_by'          => 9,
        ]);
        $this->testDb->table('cashout_source')->insert([
            'id_cashout'       => 99,
            'source_type'      => 'bayar_produksi',
            'source_id'        => 2,
            'nominal_covered'  => 250000,
            'nominal_snapshot' => 250000,
            'add_by'           => 9,
            'created_at'       => '2026-11-03 09:00:00',
        ]);
    }
}
