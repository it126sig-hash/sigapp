<?php

use App\Models\CashoutSubkonDetailModel;
use App\Models\CashoutSubkonModel;
use App\Repositories\AuditTrail\HistoryRepository;
use App\Repositories\Keuangan\Cashout\CashoutKavlingRepo;
use App\Repositories\Keuangan\Cashout\CashoutSubkonRepo;
use App\Repositories\Keuangan\CashoutAlokasiRepository;
use App\Repositories\Keuangan\CashoutReportRepository;
use App\Repositories\Keuangan\CashOutRepository;
use App\Repositories\Keuangan\CashoutSourceRepository;
use App\Repositories\Keuangan\CoaRepository;
use App\Repositories\Transaksi\KavlingRepository;
use App\Services\AuditTrail\HistoryService;
use App\Services\Keuangan\Cashout\CashoutSubkonService;
use App\Services\Keuangan\CashoutReportService;
use App\Services\Keuangan\CashOutService;
use App\Services\Keuangan\FinanceLedgerService;
use App\Services\Keuangan\SumberPembayaran\ProduksiSourceAdapter;
use App\Services\Keuangan\SumberPembayaran\SubkonSourceAdapter;
use App\Services\Keuangan\SumberPembayaran\SumberPembayaranService;
use App\Services\Mkdt\KonsumenService;
use App\Services\Notifikasi\NotifikasiService;
use App\Services\Proyek\ActiveProyekService;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;

final class SumberPembayaranSubkonAndCashoutV2Test extends CIUnitTestCase
{
    private BaseConnection $testDb;
    private CashOutRepository $cashoutRepo;
    private CashoutAlokasiRepository $alokasiRepo;
    private CashoutSourceRepository $sourceRepo;
    private CoaRepository $coaRepo;
    private FinanceLedgerService $ledgerService;
    private SubkonSourceAdapter $subkonAdapter;
    private SumberPembayaranService $sumberService;
    private CashoutSubkonRepo $subkonRepo;
    private CashoutSubkonService $subkonService;
    private CashOutService $cashoutService;
    private CashoutKavlingRepo $kavlingRepo;
    private CashoutReportService $reportService;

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
        $this->seedMasterData();

        $this->cashoutRepo   = new CashOutRepository($this->testDb);
        $this->alokasiRepo   = new CashoutAlokasiRepository($this->testDb);
        $this->sourceRepo    = new CashoutSourceRepository($this->testDb);
        $this->coaRepo       = new CoaRepository($this->testDb);
        $this->ledgerService = new FinanceLedgerService($this->testDb);
        $this->subkonAdapter = new SubkonSourceAdapter($this->testDb);
        $this->sumberService = new SumberPembayaranService(
            [
                new ProduksiSourceAdapter($this->testDb),
                $this->subkonAdapter,
            ],
            $this->sourceRepo,
            null,
            $this->testDb
        );

        $historyService = new HistoryService(new HistoryRepository($this->testDb));
        $this->subkonRepo = new CashoutSubkonRepo($this->testDb, $historyService, $this->sourceRepo);

        $notifMock = $this->createMock(NotifikasiService::class);
        $notifMock->method('tambah_notif')->willReturn(1);

        $this->subkonService = new CashoutSubkonService(
            $notifMock,
            $this->subkonRepo,
            new KavlingRepository($this->testDb),
            $this->testDb,
            $this->sourceRepo
        );

        $konsumenMock = $this->createMock(KonsumenService::class);
        $konsumenMock->method('getKonsumenTransaksi')->willReturn((object) [
            'id_mkdt'       => 1,
            'nama_konsumen' => 'Andi',
        ]);
        $konsumenMock->method('getByIDKavling')->willReturn(null);

        $this->cashoutService = new CashOutService(
            $this->cashoutRepo,
            $konsumenMock,
            $this->testDb,
            $notifMock,
            $this->alokasiRepo,
            $this->sourceRepo,
            $this->coaRepo,
            $this->ledgerService,
            $this->sumberService,
            null,
            null,
            $this->subkonService
        );

        $this->kavlingRepo = new CashoutKavlingRepo($this->testDb);

        $stubActive = $this->createMock(ActiveProyekService::class);
        $stubActive->method('resolveAndGet')->willReturn((object) [
            'id_proyek'   => 10,
            'nama_proyek' => 'Proyek Alpha',
        ]);

        $this->reportService = new CashoutReportService(
            new CashoutReportRepository($this->testDb),
            $this->coaRepo,
            $this->cashoutRepo,
            $this->sumberService,
            $stubActive,
            $this->testDb
        );
    }

    protected function tearDown(): void
    {
        $this->testDb->close();
        parent::tearDown();
    }

    public function testSubkonSourceAdapterMultiKavlingAntiDuplicationAndHistoricalCutoff(): void
    {
        // Kontrak 1 (Berjalan, 3 kavling: 101, 102, 103)
        // - Termin 1: status = 3 (Diajukan Direksi, is_paid = 0) -> HARUS MUNCUL (1 baris, tidak terduplikasi!)
        // - Termin 2: status = 2 (SPP saja) -> TIDAK MUNCUL
        // - Termin 3: status = 4 (is_paid = 1, historis TANPA cashout_source) -> TIDAK MUNCUL (Cut-off Opsi A)
        // - Termin 4: status = 5 (Void) -> TIDAK MUNCUL
        $this->testDb->table('cashout_subkon')->insert([
            'id_cashout_subkon' => 1,
            'id_subkon'         => 1,
            'total_nominal'     => 12000000,
            'nomor_surat'       => 'SPK/2026/11/001',
            'tanggal_surat'     => '2026-11-01',
            'status'            => CashoutSubkonModel::STATUS_BERJALAN,
            'created_at'        => '2026-11-01 08:00:00',
            'add_by'            => 7,
        ]);
        $this->testDb->table('cashout_subkon_kavling')->insertBatch([
            ['id_cashout_subkon' => 1, 'id_kavling' => 101],
            ['id_cashout_subkon' => 1, 'id_kavling' => 102],
            ['id_cashout_subkon' => 1, 'id_kavling' => 103],
        ]);
        $this->testDb->table('cashout_subkon_detail')->insertBatch([
            [
                'id_cashout_subkon_detail' => 11,
                'id_cashout_subkon'        => 1,
                'berita_acara'             => 'Termin 1 Pondasi',
                'persentase'               => 25,
                'nominal'                  => 3000000,
                'tanggal_jatuh_tempo'      => '2026-11-10',
                'spp_no'                   => 'SPP/001',
                'spp_tgl'                  => '2026-11-12',
                'pengajuan_cair_tgl'       => '2026-11-15',
                'pengajuan_cari_add_by'    => 9,
                'status'                   => CashoutSubkonDetailModel::STATUS_PENGAJUAN_DIREKSI,
                'is_paid'                  => 0,
                'keterangan'               => 'Siap cair direksi',
            ],
            [
                'id_cashout_subkon_detail' => 12,
                'id_cashout_subkon'        => 1,
                'berita_acara'             => 'Termin 2 Struktur',
                'persentase'               => 25,
                'nominal'                  => 3000000,
                'tanggal_jatuh_tempo'      => '2026-11-18',
                'spp_no'                   => 'SPP/002',
                'spp_tgl'                  => '2026-11-19',
                'pengajuan_cair_tgl'       => null,
                'pengajuan_cari_add_by'    => null,
                'status'                   => CashoutSubkonDetailModel::STATUS_SPP,
                'is_paid'                  => 0,
                'keterangan'               => null,
            ],
            [
                'id_cashout_subkon_detail' => 13,
                'id_cashout_subkon'        => 1,
                'berita_acara'             => 'Termin 3 Historis Lunas',
                'persentase'               => 25,
                'nominal'                  => 3000000,
                'tanggal_jatuh_tempo'      => '2026-10-10',
                'spp_no'                   => 'SPP/HIST',
                'spp_tgl'                  => '2026-10-11',
                'pengajuan_cair_tgl'       => '2026-10-12',
                'pengajuan_cari_add_by'    => null,
                'status'                   => CashoutSubkonDetailModel::STATUS_DIBAYAR,
                'is_paid'                  => 1,
                'keterangan'               => null,
            ],
            [
                'id_cashout_subkon_detail' => 14,
                'id_cashout_subkon'        => 1,
                'berita_acara'             => 'Termin 4 Void',
                'persentase'               => 25,
                'nominal'                  => 3000000,
                'tanggal_jatuh_tempo'      => '2026-11-20',
                'spp_no'                   => null,
                'spp_tgl'                  => null,
                'pengajuan_cair_tgl'       => null,
                'pengajuan_cari_add_by'    => null,
                'status'                   => CashoutSubkonDetailModel::STATUS_VOID,
                'is_paid'                  => 0,
                'keterangan'               => null,
            ],
        ]);
        // Alokasi manual non-merata pada termin 11 (1.5jt + 1jt + 500rb = 3jt)
        $this->testDb->table('cashout_subkon_detail_allocation')->insertBatch([
            ['id_cashout_subkon_detail' => 11, 'id_cashout_subkon' => 1, 'id_kavling' => 101, 'nominal' => 1500000, 'allocation_type' => 'manual'],
            ['id_cashout_subkon_detail' => 11, 'id_cashout_subkon' => 1, 'id_kavling' => 102, 'nominal' => 1000000, 'allocation_type' => 'manual'],
            ['id_cashout_subkon_detail' => 11, 'id_cashout_subkon' => 1, 'id_kavling' => 103, 'nominal' => 500000, 'allocation_type' => 'manual'],
        ]);

        // Kontrak 2 (Berjalan, 2 kavling: 101 & 102, TANPA baris cashout_subkon_detail_allocation -> uji fallback bagi rata!)
        $this->testDb->table('cashout_subkon')->insert([
            'id_cashout_subkon' => 2,
            'id_subkon'         => 2,
            'total_nominal'     => 1000000,
            'nomor_surat'       => 'SPK/2026/11/002',
            'tanggal_surat'     => '2026-11-02',
            'status'            => CashoutSubkonModel::STATUS_BERJALAN,
            'created_at'        => '2026-11-02 08:00:00',
            'add_by'            => 7,
        ]);
        $this->testDb->table('cashout_subkon_kavling')->insertBatch([
            ['id_cashout_subkon' => 2, 'id_kavling' => 101],
            ['id_cashout_subkon' => 2, 'id_kavling' => 102],
        ]);
        $this->testDb->table('cashout_subkon_detail')->insert([
            'id_cashout_subkon_detail' => 21,
            'id_cashout_subkon'        => 2,
            'berita_acara'             => 'Termin Fallback Bagi Rata',
            'persentase'               => 100,
            'nominal'                  => 1000000.01,
            'pengajuan_cair_tgl'       => '2026-11-16',
            'status'                   => CashoutSubkonDetailModel::STATUS_PENGAJUAN_DIREKSI,
            'is_paid'                  => 0,
        ]);

        // Kontrak 3 (VOID, status = 3) & Kontrak 4 (SELESAI_SEBAGIAN, status = 2) -> TIDAK BOLEH MUNCUL!
        $this->testDb->table('cashout_subkon')->insertBatch([
            [
                'id_cashout_subkon' => 3,
                'id_subkon'         => 1,
                'total_nominal'     => 2000000,
                'nomor_surat'       => 'SPK/VOID/003',
                'tanggal_surat'     => '2026-11-03',
                'status'            => CashoutSubkonModel::STATUS_VOID,
            ],
            [
                'id_cashout_subkon' => 4,
                'id_subkon'         => 1,
                'total_nominal'     => 2000000,
                'nomor_surat'       => 'SPK/PARTIAL/004',
                'tanggal_surat'     => '2026-11-04',
                'status'            => CashoutSubkonModel::STATUS_SELESAI_SEBAGIAN,
            ],
        ]);
        $this->testDb->table('cashout_subkon_kavling')->insertBatch([
            ['id_cashout_subkon' => 3, 'id_kavling' => 101],
            ['id_cashout_subkon' => 4, 'id_kavling' => 101],
        ]);
        $this->testDb->table('cashout_subkon_detail')->insertBatch([
            [
                'id_cashout_subkon_detail' => 31,
                'id_cashout_subkon'        => 3,
                'berita_acara'             => 'Termin Kontrak Void',
                'persentase'               => 100,
                'nominal'                  => 2000000,
                'pengajuan_cair_tgl'       => '2026-11-17',
                'status'                   => CashoutSubkonDetailModel::STATUS_PENGAJUAN_DIREKSI,
                'is_paid'                  => 0,
            ],
            [
                'id_cashout_subkon_detail' => 41,
                'id_cashout_subkon'        => 4,
                'berita_acara'             => 'Termin Kontrak Selesai Sebagian',
                'persentase'               => 100,
                'nominal'                  => 2000000,
                'pengajuan_cair_tgl'       => '2026-11-17',
                'status'                   => CashoutSubkonDetailModel::STATUS_PENGAJUAN_DIREKSI,
                'is_paid'                  => 0,
            ],
        ]);

        // 1. Fetch all without filter -> tepat 2 baris (11 & 21), 0 duplikasi!
        $all = $this->subkonAdapter->fetchList();
        $this->assertCount(2, $all);
        $byId = [];
        foreach ($all as $row) {
            $byId[$row['source_id']] = $row;
        }
        $this->assertArrayHasKey(11, $byId);
        $this->assertArrayHasKey(21, $byId);
        $this->assertArrayNotHasKey(12, $byId);
        $this->assertArrayNotHasKey(13, $byId);
        $this->assertArrayNotHasKey(14, $byId);
        $this->assertArrayNotHasKey(31, $byId);
        $this->assertArrayNotHasKey(41, $byId);

        // 2. Cek payload multi-kavling termin 11
        $row11 = $byId[11];
        $this->assertSame('cashout_subkon_detail', $row11['source_type']);
        $this->assertSame('subkon', $row11['departemen_code']);
        $this->assertSame('Subkon / Kontraktor', $row11['departemen_label']);
        $this->assertSame(10, $row11['id_proyek']);
        $this->assertNull($row11['id_kavling']);
        $this->assertTrue($row11['is_multi_kavling']);
        $this->assertSame(3, $row11['kavling_count']);
        $this->assertSame('Blok A No 1 (+ 2 kavling)', $row11['kavling_label']);
        $this->assertSame('CV Bangun Jaya', $row11['penerima']);
        $this->assertSame('SPK/2026/11/001 - Termin 1 Pondasi', $row11['referensi']);
        $this->assertSame(16, $row11['suggested_item_cashout_id']);
        $this->assertFalse($row11['can_select_single_kavling']);
        $this->assertCount(3, $row11['allocations']);
        $this->assertSame(1500000.0, $row11['allocations'][0]['nominal_alokasi']);
        $this->assertSame(1000000.0, $row11['allocations'][1]['nominal_alokasi']);
        $this->assertSame(500000.0, $row11['allocations'][2]['nominal_alokasi']);

        // 3. Cek fallback bagi rata termin 21 (1.000.000,01 / 2 -> 500000.00 & 500000.01)
        $row21 = $byId[21];
        $this->assertCount(2, $row21['allocations']);
        $this->assertSame(500000.00, $row21['allocations'][0]['nominal_alokasi']);
        $this->assertSame(500000.01, $row21['allocations'][1]['nominal_alokasi']);
        $this->assertSame(1000000.01, round(array_sum(array_column($row21['allocations'], 'nominal_alokasi')), 2));

        // 4. Anti-duplikasi saat filter id_proyek, id_cluster, id_jalan, id_kavling, search, date
        $this->assertCount(2, $this->subkonAdapter->fetchList(['id_proyek' => 10]));
        $this->assertCount(2, $this->subkonAdapter->fetchList(['id_cluster' => 1]));
        $this->assertCount(2, $this->subkonAdapter->fetchList(['id_jalan' => 1]));
        $this->assertCount(1, $this->subkonAdapter->fetchList(['id_kavling' => 103]));
        $this->assertCount(1, $this->subkonAdapter->fetchList(['search' => 'Pondasi']));
        $this->assertCount(1, $this->subkonAdapter->fetchList(['date_from' => '2026-11-16', 'date_to' => '2026-11-16']));
        $this->assertCount(0, $this->subkonAdapter->fetchList(['id_proyek' => 20]));

        // 5. SumberPembayaranService::listSources() menyertakan prefill_url & field Subkon
        $sumberRes = $this->sumberService->listSources(['departemen' => 'subkon', 'id_proyek' => 10]);
        $this->assertSame(2, $sumberRes['summary']['total_count']);
        $this->assertStringContainsString('prefill_sources=cashout_subkon_detail%3A', (string) $sumberRes['rows'][0]['prefill_url']);
        $this->assertSame(16, $sumberRes['rows'][0]['suggested_item_cashout_id']);
    }

    public function testSaveCashOutV2SyncsMultiKavlingTerminPaidAndCompletesContract(): void
    {
        // Kontrak dengan 2 termin aktif (101, 102) -> keduanya siap cair (status 3)
        $this->testDb->table('cashout_subkon')->insert([
            'id_cashout_subkon' => 10,
            'id_subkon'         => 1,
            'total_nominal'     => 10000000,
            'nomor_surat'       => 'SPK/2026/11/010',
            'tanggal_surat'     => '2026-11-01',
            'status'            => CashoutSubkonModel::STATUS_BERJALAN,
            'created_at'        => '2026-11-01 08:00:00',
            'add_by'            => 7,
        ]);
        $this->testDb->table('cashout_subkon_kavling')->insertBatch([
            ['id_cashout_subkon' => 10, 'id_kavling' => 101],
            ['id_cashout_subkon' => 10, 'id_kavling' => 102],
        ]);
        $this->testDb->table('cashout_subkon_detail')->insertBatch([
            [
                'id_cashout_subkon_detail' => 101,
                'id_cashout_subkon'        => 10,
                'berita_acara'             => 'Termin 1',
                'persentase'               => 50,
                'nominal'                  => 5000000,
                'tanggal_jatuh_tempo'      => '2026-11-10',
                'spp_no'                   => 'SPP/10/1',
                'spp_tgl'                  => '2026-11-11',
                'pengajuan_cair_tgl'       => '2026-11-12',
                'status'                   => CashoutSubkonDetailModel::STATUS_PENGAJUAN_DIREKSI,
                'is_paid'                  => 0,
            ],
            [
                'id_cashout_subkon_detail' => 102,
                'id_cashout_subkon'        => 10,
                'berita_acara'             => 'Termin 2',
                'persentase'               => 50,
                'nominal'                  => 5000000,
                'tanggal_jatuh_tempo'      => '2026-11-20',
                'spp_no'                   => 'SPP/10/2',
                'spp_tgl'                  => '2026-11-21',
                'pengajuan_cair_tgl'       => '2026-11-22',
                'status'                   => CashoutSubkonDetailModel::STATUS_PENGAJUAN_DIREKSI,
                'is_paid'                  => 0,
            ],
        ]);
        $this->testDb->table('cashout_subkon_detail_allocation')->insertBatch([
            ['id_cashout_subkon_detail' => 101, 'id_cashout_subkon' => 10, 'id_kavling' => 101, 'nominal' => 3000000, 'allocation_type' => 'manual'],
            ['id_cashout_subkon_detail' => 101, 'id_cashout_subkon' => 10, 'id_kavling' => 102, 'nominal' => 2000000, 'allocation_type' => 'manual'],
            ['id_cashout_subkon_detail' => 102, 'id_cashout_subkon' => 10, 'id_kavling' => 101, 'nominal' => 2500000, 'allocation_type' => 'manual'],
            ['id_cashout_subkon_detail' => 102, 'id_cashout_subkon' => 10, 'id_kavling' => 102, 'nominal' => 2500000, 'allocation_type' => 'manual'],
        ]);

        // 1. Bayar Termin 101 penuh via Cashout V2 manual sesuai allocations[]
        $res1 = $this->cashoutService->saveCashOutV2([
            'id_proyek'       => 10,
            'id_item_cashout' => 16,
            'id_coa'          => 101,
            'id_coa_kas'      => 102,
            'tanggal_bayar'   => '2026-11-25',
            'total'           => 5000000,
            'penerima'        => 'CV Bangun Jaya',
            'keterangan'      => 'Pencairan Termin 1 Subkon',
            'target_type'     => 'kavling',
            'allocation_mode' => 'manual',
            'allocations'     => [
                ['id_kavling' => 101, 'nominal' => 3000000],
                ['id_kavling' => 102, 'nominal' => 2000000],
            ],
            'sources' => [
                ['source_type' => 'cashout_subkon_detail', 'source_id' => 101, 'nominal_covered' => 5000000],
            ],
        ], null, 9);

        $this->assertTrue($res1['success']);
        $this->assertSame(201, $res1['status_code']);
        $voucher1 = $res1['data']['no_voucher'];

        // Cek cashout_alokasi, cashout_source, & finance_ledger (source_type = cashout_alokasi, id_proyek = 10)
        $this->assertCount(2, $res1['data']['allocations']);
        $this->assertCount(1, $res1['data']['sources']);
        $ledgers = $this->testDb->table('finance_ledger')->where('source_type', FinanceLedgerService::SOURCE_CASHOUT_ALOKASI)->get()->getResultArray();
        $this->assertCount(2, $ledgers);
        $this->assertSame(10, (int) $ledgers[0]['id_proyek']);
        $this->assertSame(3000000.0, (float) $ledgers[0]['nominal']);
        $this->assertSame(2000000.0, (float) $ledgers[1]['nominal']);
        // Pastikan TIDAK ada baris cashout_subkon_allocation di finance_ledger!
        $this->assertSame(0, $this->testDb->table('finance_ledger')->where('source_type', 'cashout_subkon_allocation')->countAllResults());

        // Cek termin 101 otomatis lunas & cek_no = no_voucher; kontrak masih Berjalan (0) karena termin 102 belum lunas
        $d101 = $this->subkonRepo->getDetailByID(101);
        $this->assertSame(CashoutSubkonDetailModel::STATUS_DIBAYAR, (int) $d101['status']);
        $this->assertSame(1, (int) $d101['is_paid']);
        $this->assertSame($voucher1, $d101['cek_no']);
        $this->assertSame('2026-11-25', $d101['cek_tgl']);
        $this->assertSame(CashoutSubkonModel::STATUS_BERJALAN, (int) $this->subkonRepo->getCashoutSubkonByID(10)['status']);

        // Termin 101 yang sudah lunas via Cashout V2 tetap terlihat di listSources dengan status_cashout = sudah_dicashout
        $src101 = $this->sumberService->getSourceDetail('cashout_subkon_detail', 101);
        $this->assertSame('sudah_dicashout', $src101['status_cashout']);
        $this->assertSame(0.0, $src101['nominal_sisa']);

        // 2. Bayar Termin 102 penuh -> kontrak otomatis jadi STATUS_SELESAI (1)!
        $res2 = $this->cashoutService->saveCashOutV2([
            'id_proyek'       => 10,
            'id_item_cashout' => 16,
            'id_coa'          => 101,
            'tanggal_bayar'   => '2026-11-26',
            'total'           => 5000000,
            'penerima'        => 'CV Bangun Jaya',
            'target_type'     => 'kavling',
            'allocation_mode' => 'auto_equal',
            'kavling_ids'     => [101, 102],
            'sources'         => [
                ['source_type' => 'cashout_subkon_detail', 'source_id' => 102, 'nominal_covered' => 5000000],
            ],
        ], null, 9);

        $this->assertTrue($res2['success']);
        $this->assertSame(CashoutSubkonDetailModel::STATUS_DIBAYAR, (int) $this->subkonRepo->getDetailByID(102)['status']);
        $this->assertSame(CashoutSubkonModel::STATUS_SELESAI, (int) $this->subkonRepo->getCashoutSubkonByID(10)['status']);

        // History log tercatat
        $history = $this->subkonRepo->getHistoryByIDCashoutSubkon(10);
        $this->assertCount(2, $history);
    }

    public function testPartialPaymentViaTwoVouchersAndVoidRevertsTerminAndContract(): void
    {
        // Kontrak single-termin (1 kavling 101) siap cair
        $this->testDb->table('cashout_subkon')->insert([
            'id_cashout_subkon' => 20,
            'id_subkon'         => 1,
            'total_nominal'     => 6000000,
            'nomor_surat'       => 'SPK/2026/11/020',
            'tanggal_surat'     => '2026-11-01',
            'status'            => CashoutSubkonModel::STATUS_BERJALAN,
        ]);
        $this->testDb->table('cashout_subkon_kavling')->insert([
            'id_cashout_subkon' => 20,
            'id_kavling'        => 101,
        ]);
        $this->testDb->table('cashout_subkon_detail')->insert([
            'id_cashout_subkon_detail' => 201,
            'id_cashout_subkon'        => 20,
            'berita_acara'             => 'Termin Tunggal',
            'persentase'               => 100,
            'nominal'                  => 6000000,
            'tanggal_jatuh_tempo'      => '2026-11-10',
            'spp_no'                   => 'SPP/20/1',
            'spp_tgl'                  => '2026-11-11',
            'pengajuan_cair_tgl'       => '2026-11-12',
            'status'                   => CashoutSubkonDetailModel::STATUS_PENGAJUAN_DIREKSI,
            'is_paid'                  => 0,
        ]);

        // 1. Voucher 1 parsial Rp 2.500.000 -> termin tetap status 3, is_paid 0, status_cashout = 'sebagian'
        $v1 = $this->cashoutService->saveCashOutV2([
            'id_proyek'       => 10,
            'id_item_cashout' => 16,
            'id_coa'          => 101,
            'tanggal_bayar'   => '2026-11-25',
            'total'           => 2500000,
            'target_type'     => 'kavling',
            'kavling_ids'     => [101],
            'sources'         => [
                ['source_type' => 'cashout_subkon_detail', 'source_id' => 201, 'nominal_covered' => 2500000],
            ],
        ], null, 9);

        $this->assertTrue($v1['success']);
        $idV1 = (int) $v1['data']['id'];

        $dAfterV1 = $this->subkonRepo->getDetailByID(201);
        $this->assertSame(CashoutSubkonDetailModel::STATUS_PENGAJUAN_DIREKSI, (int) $dAfterV1['status']);
        $this->assertSame(0, (int) $dAfterV1['is_paid']);
        $this->assertSame(CashoutSubkonModel::STATUS_BERJALAN, (int) $this->subkonRepo->getCashoutSubkonByID(20)['status']);

        $srcAfterV1 = $this->sumberService->getSourceDetail('cashout_subkon_detail', 201);
        $this->assertSame('sebagian', $srcAfterV1['status_cashout']);
        $this->assertSame(2500000.0, $srcAfterV1['nominal_covered']);
        $this->assertSame(3500000.0, $srcAfterV1['nominal_sisa']);

        // 2. Voucher 2 pelunasan sisa Rp 3.500.000 -> termin otomatis status 4, is_paid 1; kontrak otomatis status 1!
        $v2 = $this->cashoutService->saveCashOutV2([
            'id_proyek'       => 10,
            'id_item_cashout' => 16,
            'id_coa'          => 101,
            'tanggal_bayar'   => '2026-11-26',
            'total'           => 3500000,
            'target_type'     => 'kavling',
            'kavling_ids'     => [101],
            'sources'         => [
                ['source_type' => 'cashout_subkon_detail', 'source_id' => 201, 'nominal_covered' => 3500000],
            ],
        ], null, 9);

        $this->assertTrue($v2['success']);
        $idV2 = (int) $v2['data']['id'];

        $dAfterV2 = $this->subkonRepo->getDetailByID(201);
        $this->assertSame(CashoutSubkonDetailModel::STATUS_DIBAYAR, (int) $dAfterV2['status']);
        $this->assertSame(1, (int) $dAfterV2['is_paid']);
        $this->assertSame($v2['data']['no_voucher'], $dAfterV2['cek_no']);
        $this->assertSame(CashoutSubkonModel::STATUS_SELESAI, (int) $this->subkonRepo->getCashoutSubkonByID(20)['status']);

        // 3. Void Voucher 2 -> ledger V2 void, termin revert ke status 3 & is_paid 0, kontrak revert ke status 0, status_cashout = sebagian!
        $voidV2 = $this->cashoutService->voidCashOut($idV2, 'Salah nominal pelunasan', 9);
        $this->assertTrue($voidV2['success']);

        $dAfterVoid2 = $this->subkonRepo->getDetailByID(201);
        $this->assertSame(CashoutSubkonDetailModel::STATUS_PENGAJUAN_DIREKSI, (int) $dAfterVoid2['status']);
        $this->assertSame(0, (int) $dAfterVoid2['is_paid']);
        $this->assertNull($dAfterVoid2['cek_no']);
        $this->assertNull($dAfterVoid2['cek_tgl']);
        $this->assertNull($dAfterVoid2['paid_at']);
        $this->assertSame(CashoutSubkonModel::STATUS_BERJALAN, (int) $this->subkonRepo->getCashoutSubkonByID(20)['status']);

        $srcAfterVoid2 = $this->sumberService->getSourceDetail('cashout_subkon_detail', 201);
        $this->assertSame('sebagian', $srcAfterVoid2['status_cashout']);
        $this->assertSame(2500000.0, $srcAfterVoid2['nominal_covered']);

        // 4. Void Voucher 1 juga -> 0 ledger aktif, muncul lagi di listSources sebagai belum_dicashout!
        $voidV1 = $this->cashoutService->voidCashOut($idV1, 'Batal pencairan awal', 9);
        $this->assertTrue($voidV1['success']);

        $this->assertSame(0, $this->testDb->table('finance_ledger')->where('is_deleted', 0)->countAllResults());
        $listAfterVoidAll = $this->sumberService->listSources(['departemen' => 'subkon', 'id_proyek' => 10]);
        $this->assertSame(1, $listAfterVoidAll['summary']['total_count']);
        $this->assertSame(201, $listAfterVoidAll['rows'][0]['source_id']);
        $this->assertSame('belum_dicashout', $listAfterVoidAll['rows'][0]['status_cashout']);
        $this->assertSame(6000000.0, $listAfterVoidAll['rows'][0]['nominal_sisa']);
    }

    public function testLegacyPembayaranBlockedAndMultiKavlingDirectGuardEnforced(): void
    {
        // Setup kontrak multi-kavling (101, 102) dengan termin siap cair (301) & termin belum direksi (302)
        $this->testDb->table('cashout_subkon')->insert([
            'id_cashout_subkon' => 30,
            'id_subkon'         => 1,
            'total_nominal'     => 8000000,
            'nomor_surat'       => 'SPK/2026/11/030',
            'tanggal_surat'     => '2026-11-01',
            'status'            => CashoutSubkonModel::STATUS_BERJALAN,
        ]);
        $this->testDb->table('cashout_subkon_kavling')->insertBatch([
            ['id_cashout_subkon' => 30, 'id_kavling' => 101],
            ['id_cashout_subkon' => 30, 'id_kavling' => 102],
        ]);
        $this->testDb->table('cashout_subkon_detail')->insertBatch([
            [
                'id_cashout_subkon_detail' => 301,
                'id_cashout_subkon'        => 30,
                'berita_acara'             => 'Termin Multi Siap Cair',
                'persentase'               => 50,
                'nominal'                  => 4000000,
                'pengajuan_cair_tgl'       => '2026-11-15',
                'status'                   => CashoutSubkonDetailModel::STATUS_PENGAJUAN_DIREKSI,
                'is_paid'                  => 0,
            ],
            [
                'id_cashout_subkon_detail' => 302,
                'id_cashout_subkon'        => 30,
                'berita_acara'             => 'Termin Belum Direksi',
                'persentase'               => 50,
                'nominal'                  => 4000000,
                'pengajuan_cair_tgl'       => null,
                'status'                   => CashoutSubkonDetailModel::STATUS_SPP,
                'is_paid'                  => 0,
            ],
        ]);

        // 1. Legacy CashoutSubkonService::pembayaran() WAJIB ditolak 422, menyertakan redirect_url prefill, & 0 baris ledger
        $legacyPay = $this->subkonService->pembayaran(301, 'CEK-001', '2026-11-25');
        $this->assertSame('error', $legacyPay['status']);
        $this->assertFalse($legacyPay['success']);
        $this->assertSame(422, $legacyPay['status_code']);
        $this->assertStringContainsString('Cashout V2', $legacyPay['message']);
        $this->assertStringContainsString('prefill_sources=cashout_subkon_detail%3A301', (string) $legacyPay['redirect_url']);
        $this->assertStringContainsString('id_proyek=10', (string) $legacyPay['redirect_url']);
        $this->assertSame(0, $this->testDb->table('finance_ledger')->countAllResults());
        $this->assertSame(0, (int) $this->subkonRepo->getDetailByID(301)['is_paid']);

        // 2. getKavlingContext(101) menandai termin multi-kavling can_select_single_kavling = false & sertakan prefill_url
        $ctx = $this->cashoutService->getKavlingContext(101, 9, false);
        $this->assertNotNull($ctx);
        $this->assertCount(1, $ctx['sumber_tersedia']);
        $subkonItem = $ctx['sumber_tersedia'][0];
        $this->assertSame(301, $subkonItem['source_id']);
        $this->assertTrue($subkonItem['is_multi_kavling']);
        $this->assertFalse($subkonItem['can_select_single_kavling']);
        $this->assertStringContainsString('prefill_sources=cashout_subkon_detail%3A301', (string) $subkonItem['prefill_url']);

        // 3. saveCashOutV2() direct single-kavling (kavling_ids = [101]) ditolak untuk source multi-kavling (301)
        $blockedDirect = $this->cashoutService->saveCashOutV2([
            'id_proyek'       => 10,
            'id_item_cashout' => 16,
            'id_coa'          => 101,
            'tanggal_bayar'   => '2026-11-26',
            'total'           => 4000000,
            'target_type'     => 'kavling',
            'kavling_ids'     => [101],
            'sources'         => [
                ['source_type' => 'cashout_subkon_detail', 'source_id' => 301, 'nominal_covered' => 4000000],
            ],
        ], null, 9);
        $this->assertFalse($blockedDirect['success']);
        $this->assertSame(422, $blockedDirect['status_code']);
        $this->assertStringContainsString('Cashout V2', $blockedDirect['messages']);

        // 4. saveCashOutV2() menolak termin belum status 3 (302)
        $blockedNotReady = $this->cashoutService->saveCashOutV2([
            'id_proyek'       => 10,
            'id_item_cashout' => 16,
            'id_coa'          => 101,
            'tanggal_bayar'   => '2026-11-26',
            'total'           => 4000000,
            'target_type'     => 'kavling',
            'kavling_ids'     => [101, 102],
            'sources'         => [
                ['source_type' => 'cashout_subkon_detail', 'source_id' => 302, 'nominal_covered' => 4000000],
            ],
        ], null, 9);
        $this->assertFalse($blockedNotReady['success']);
        $this->assertSame(422, $blockedNotReady['status_code']);
        $this->assertStringContainsString('Direksi', $blockedNotReady['messages']);

        // 5. Kontrak status Void -> saveCashOutV2() menolak
        $this->testDb->table('cashout_subkon')->where('id_cashout_subkon', 30)->update(['status' => CashoutSubkonModel::STATUS_VOID]);
        $blockedVoidContract = $this->cashoutService->saveCashOutV2([
            'id_proyek'       => 10,
            'id_item_cashout' => 16,
            'id_coa'          => 101,
            'tanggal_bayar'   => '2026-11-26',
            'total'           => 4000000,
            'target_type'     => 'kavling',
            'kavling_ids'     => [101, 102],
            'sources'         => [
                ['source_type' => 'cashout_subkon_detail', 'source_id' => 301, 'nominal_covered' => 4000000],
            ],
        ], null, 9);
        $this->assertFalse($blockedVoidContract['success']);
        $this->assertSame(422, $blockedVoidContract['status_code']);
        $this->assertStringContainsString('Berjalan', $blockedVoidContract['messages']);
    }

    public function testCashoutKavlingRepoClassificationZeroDoubleCountingAndReportReconciliation(): void
    {
        // 1. Seed 1 data historis lama cashout_subkon_allocation di finance_ledger pada kavling 101 (Rp 1.000.000)
        $this->testDb->table('finance_ledger')->insert([
            'direction'         => 'expense',
            'source_type'       => 'cashout_subkon_allocation',
            'source_id'         => 9001,
            'source_detail_id'  => 9001,
            'id_kavling'        => 101,
            'id_proyek'         => 10,
            'nominal'           => 1000000,
            'tanggal_transaksi' => '2026-10-15',
            'label'             => 'Cashout Subkon - Historis',
            'keterangan'        => 'Historis sebelum cut-off',
            'status'            => 'active',
            'is_deleted'        => 0,
        ]);

        // 2. Buat Cashout V2 Keuangan reguler (tanpa source Subkon): Rp 500.000 di kavling 101
        $keuRes = $this->cashoutService->saveCashOutV2([
            'id_proyek'       => 10,
            'id_item_cashout' => 1,
            'id_coa'          => 101,
            'tanggal_bayar'   => '2026-11-20',
            'total'           => 500000,
            'target_type'     => 'kavling',
            'kavling_ids'     => [101],
            'penerima'        => 'PLN',
            'keterangan'      => 'Listrik reguler',
        ], null, 9);
        $this->assertTrue($keuRes['success']);

        // 3. Buat Cashout V2 bersumber Subkon multi-kavling (101: 2.000.000, 102: 3.000.000)
        $this->testDb->table('cashout_subkon')->insert([
            'id_cashout_subkon' => 40,
            'id_subkon'         => 1,
            'total_nominal'     => 5000000,
            'nomor_surat'       => 'SPK/2026/11/040',
            'tanggal_surat'     => '2026-11-01',
            'status'            => CashoutSubkonModel::STATUS_BERJALAN,
        ]);
        $this->testDb->table('cashout_subkon_kavling')->insertBatch([
            ['id_cashout_subkon' => 40, 'id_kavling' => 101],
            ['id_cashout_subkon' => 40, 'id_kavling' => 102],
        ]);
        $this->testDb->table('cashout_subkon_detail')->insert([
            'id_cashout_subkon_detail' => 401,
            'id_cashout_subkon'        => 40,
            'berita_acara'             => 'Termin Subkon V2',
            'persentase'               => 100,
            'nominal'                  => 5000000,
            'pengajuan_cair_tgl'       => '2026-11-22',
            'status'                   => CashoutSubkonDetailModel::STATUS_PENGAJUAN_DIREKSI,
            'is_paid'                  => 0,
        ]);

        $subkonRes = $this->cashoutService->saveCashOutV2([
            'id_proyek'       => 10,
            'id_item_cashout' => 16,
            'id_coa'          => 101,
            'tanggal_bayar'   => '2026-11-26',
            'total'           => 5000000,
            'penerima'        => 'CV Bangun Jaya',
            'keterangan'      => 'Bayar Subkon via V2',
            'target_type'     => 'kavling',
            'allocation_mode' => 'manual',
            'allocations'     => [
                ['id_kavling' => 101, 'nominal' => 2000000],
                ['id_kavling' => 102, 'nominal' => 3000000],
            ],
            'sources' => [
                ['source_type' => 'cashout_subkon_detail', 'source_id' => 401, 'nominal_covered' => 5000000],
            ],
        ], null, 9);
        $this->assertTrue($subkonRes['success']);

        // 4. Verifikasi CashoutKavlingRepo::getDataTables() -> 0 double-counting!
        // Kavling 101: total_cashout_keu = 500.000, total_subkon = 1.000.000 (historis) + 2.000.000 (V2) = 3.000.000
        // Kavling 102: total_cashout_keu = 0,       total_subkon = 3.000.000 (V2)
        $dt = $this->kavlingRepo->getDataTables(['id_proyek' => 10, 'draw' => 1, 'start' => 0, 'length' => 10]);
        $byKav = [];
        foreach ($dt['rows'] as $row) {
            $byKav[(int) $row->id_kavling] = $row;
        }

        $this->assertSame(500000.0, (float) $byKav[101]->total_cashout_keu);
        $this->assertSame(3000000.0, (float) $byKav[101]->total_subkon);
        $this->assertSame(0.0, (float) $byKav[102]->total_cashout_keu);
        $this->assertSame(3000000.0, (float) $byKav[102]->total_subkon);

        // 5. Verifikasi CashoutKavlingRepo::getCashoutRowsByKavling(101) & getDetailList(101)
        $rows101 = $this->kavlingRepo->getCashoutRowsByKavling(101);
        $this->assertCount(3, $rows101); // 1 Keuangan (500k) + 1 Subkon V2 (2jt) + 1 Subkon Historis (1jt)
        $sumByDept = [];
        foreach ($rows101 as $r) {
            $sumByDept[$r->departemen] = ($sumByDept[$r->departemen] ?? 0.0) + (float) $r->nominal;
        }
        $this->assertSame(500000.0, $sumByDept['Keuangan']);
        $this->assertSame(3000000.0, $sumByDept['Subkon']);

        $detailList101 = $this->kavlingRepo->getDetailList(101);
        $subkonV2Rows  = array_values(array_filter(
            $detailList101,
            static fn ($d): bool => ($d->source_type ?? '') === 'cashout_subkon_v2'
        ));
        $this->assertCount(1, $subkonV2Rows);
        $this->assertSame('Subkon', $subkonV2Rows[0]->departemen);
        $this->assertSame($subkonRes['data']['no_voucher'], $subkonV2Rows[0]->no_voucher);
        $this->assertSame('6101', $subkonV2Rows[0]->coa_no_akun);

        // 6. Verifikasi CashoutReportService::getKavlingVsUmumReport() -> ledger_selisih === 0.0!
        $report = $this->reportService->getKavlingVsUmumReport(['id_proyek' => 10]);
        $this->assertSame(5500000.0, $report['summary']['total_kavling']); // 500k + 2jt + 3jt
        $this->assertSame(5500000.0, $report['summary']['grand_total']);
        $this->assertSame(5500000.0, $report['summary']['ledger_cashout_total']);
        $this->assertSame(0.0, $report['summary']['ledger_selisih']);
    }

    public function testPartialDisbursementReflectedInDataTablesAndContractDetail(): void
    {
        // Kontrak Rp 50.000.000 (Termin 1 Rp 25.000.000 status=3 siap cair, Termin 2 Rp 25.000.000 status=0)
        $this->testDb->table('cashout_subkon')->insert([
            'id_cashout_subkon' => 50,
            'id_subkon'         => 1,
            'total_nominal'     => 50000000,
            'nomor_surat'       => 'SPK/2026/11/050',
            'tanggal_surat'     => '2026-11-01',
            'status'            => CashoutSubkonModel::STATUS_BERJALAN,
            'created_at'        => '2026-11-01 09:00:00',
            'add_by'            => 7,
        ]);
        $this->testDb->table('cashout_subkon_kavling')->insertBatch([
            ['id_cashout_subkon' => 50, 'id_kavling' => 101],
            ['id_cashout_subkon' => 50, 'id_kavling' => 102],
        ]);
        $this->testDb->table('cashout_subkon_detail')->insertBatch([
            [
                'id_cashout_subkon_detail' => 501,
                'id_cashout_subkon'        => 50,
                'berita_acara'             => 'Termin 1 Pondasi',
                'persentase'               => 50,
                'nominal'                  => 25000000,
                'tanggal_jatuh_tempo'      => '2026-11-15',
                'spp_no'                   => 'SPP/50/1',
                'spp_tgl'                  => '2026-11-16',
                'pengajuan_cair_tgl'       => '2026-11-18',
                'status'                   => CashoutSubkonDetailModel::STATUS_PENGAJUAN_DIREKSI,
                'is_paid'                  => 0,
            ],
            [
                'id_cashout_subkon_detail' => 502,
                'id_cashout_subkon'        => 50,
                'berita_acara'             => 'Termin 2 Finishing',
                'persentase'               => 50,
                'nominal'                  => 25000000,
                'tanggal_jatuh_tempo'      => null,
                'spp_no'                   => null,
                'spp_tgl'                  => null,
                'pengajuan_cair_tgl'       => null,
                'status'                   => CashoutSubkonDetailModel::STATUS_TERBIT_SPK,
                'is_paid'                  => 0,
            ],
        ]);

        // 1. Cairkan sebagian Termin 1 sebesar Rp 10.000.000 via Cashout V2
        $partialRes = $this->cashoutService->saveCashOutV2([
            'id_proyek'       => 10,
            'id_item_cashout' => 16,
            'id_coa'          => 101,
            'id_coa_kas'      => 102,
            'tanggal_bayar'   => '2026-11-26',
            'total'           => 10000000,
            'penerima'        => 'CV Bangun Jaya',
            'keterangan'      => 'Pencairan parsial Termin 1',
            'target_type'     => 'kavling',
            'allocation_mode' => 'auto_equal',
            'kavling_ids'     => [101, 102],
            'sources'         => [
                ['source_type' => 'cashout_subkon_detail', 'source_id' => 501, 'nominal_covered' => 10000000],
            ],
        ], null, 9);

        $this->assertTrue($partialRes['success']);
        $cashoutId = (int) $partialRes['data']['id'];
        $voucherNo = (string) $partialRes['data']['no_voucher'];

        // 2. Verifikasi getDataTablesRaw(): total_sudah_cair = 10jt, total_hutang = 15jt
        $dtRaw = $this->subkonService->getDataTablesRaw(['status' => '0']);
        $foundRow = null;
        foreach ($dtRaw['items'] as $item) {
            if ((int) $item['id_cashout_subkon'] === 50) {
                $foundRow = $item;
                break;
            }
        }
        $this->assertNotNull($foundRow);
        $this->assertSame(10000000.0, $foundRow['total_sudah_cair']);
        $this->assertSame(15000000.0, $foundRow['total_hutang']);

        // 3. Verifikasi getCashoutSubkon([], 50): ringkasan & enrichment per termin
        $detailRes = $this->subkonService->getCashoutSubkon([], 50);
        $this->assertSame('success', $detailRes['status']);
        $this->assertSame(10000000.0, $detailRes['cashout_subkon']['total_sudah_cair']);
        $this->assertSame(40000000.0, $detailRes['cashout_subkon']['total_sisa_belum_bayar']);
        $this->assertSame(40000000.0, $detailRes['cashout_subkon']['total_sisa_kontrak']);

        $this->assertCount(2, $detailRes['cashout_subkon_detail']);
        $termin1 = $detailRes['cashout_subkon_detail'][0];
        $termin2 = $detailRes['cashout_subkon_detail'][1];

        $this->assertSame(501, (int) $termin1->id_cashout_subkon_detail);
        $this->assertSame(10000000.0, $termin1->nominal_covered);
        $this->assertSame(15000000.0, $termin1->nominal_sisa);
        $this->assertTrue($termin1->has_active_cashout_link);
        $this->assertContains($voucherNo, $termin1->cashout_vouchers);
        $this->assertCount(1, $termin1->linked_cashouts);
        $this->assertSame($voucherNo, $termin1->linked_cashouts[0]['no_voucher']);
        $this->assertSame(10000000.0, $termin1->linked_cashouts[0]['nominal_covered']);

        $this->assertSame(502, (int) $termin2->id_cashout_subkon_detail);
        $this->assertSame(0.0, $termin2->nominal_covered);
        $this->assertSame(25000000.0, $termin2->nominal_sisa);
        $this->assertFalse($termin2->has_active_cashout_link);
        $this->assertSame([], $termin2->cashout_vouchers);

        // 4. Void voucher Cashout V2 parsial -> otomatis kembali ke 0 / 25jt / 50jt
        $voidRes = $this->cashoutService->voidCashOut($cashoutId, 'Batal pencairan parsial', 9);
        $this->assertTrue($voidRes['success']);

        $dtAfterVoid = $this->subkonService->getDataTablesRaw(['status' => '0']);
        $rowAfterVoid = null;
        foreach ($dtAfterVoid['items'] as $item) {
            if ((int) $item['id_cashout_subkon'] === 50) {
                $rowAfterVoid = $item;
                break;
            }
        }
        $this->assertNotNull($rowAfterVoid);
        $this->assertSame(0.0, $rowAfterVoid['total_sudah_cair']);
        $this->assertSame(25000000.0, $rowAfterVoid['total_hutang']);

        $detailAfterVoid = $this->subkonService->getCashoutSubkon([], 50);
        $this->assertSame(0.0, $detailAfterVoid['cashout_subkon']['total_sudah_cair']);
        $this->assertSame(50000000.0, $detailAfterVoid['cashout_subkon']['total_sisa_belum_bayar']);
        $this->assertSame(50000000.0, $detailAfterVoid['cashout_subkon']['total_sisa_kontrak']);

        $termin1AfterVoid = $detailAfterVoid['cashout_subkon_detail'][0];
        $this->assertSame(0.0, $termin1AfterVoid->nominal_covered);
        $this->assertSame(25000000.0, $termin1AfterVoid->nominal_sisa);
        $this->assertFalse($termin1AfterVoid->has_active_cashout_link);
        $this->assertSame([], $termin1AfterVoid->cashout_vouchers);
    }

    private function createSchema(): void
    {
        $this->testDb->query('CREATE TABLE proyek (id_proyek INTEGER PRIMARY KEY, nama_proyek TEXT, kode_keuangan TEXT, order_by INTEGER, deleted_at TEXT)');
        $this->testDb->query('CREATE TABLE cluster (id_cluster INTEGER PRIMARY KEY, id_proyek INTEGER, nama_cluster TEXT, is_active INTEGER, deleted_at TEXT)');
        $this->testDb->query('CREATE TABLE jalan (id_jalan INTEGER PRIMARY KEY, id_cluster INTEGER, nama_jalan TEXT, deleted_at TEXT)');
        $this->testDb->query('CREATE TABLE tipe (id_tipe INTEGER PRIMARY KEY, tipe_rumah TEXT, no_tipe_rumah TEXT, lb REAL, lt REAL)');
        $this->testDb->query('CREATE TABLE konsumen (id_konsumen INTEGER PRIMARY KEY, nama_konsumen TEXT)');
        $this->testDb->query('CREATE TABLE mkdt (id_mkdt INTEGER PRIMARY KEY, id_konsumen INTEGER, status_mkdt TEXT)');
        $this->testDb->query('CREATE TABLE kavling (id_kavling INTEGER PRIMARY KEY, id_mkdt INTEGER, id_jalan INTEGER, id_tipe INTEGER, no_kavling TEXT, tipe_manual TEXT)');
        $this->testDb->query('CREATE TABLE users (id INTEGER PRIMARY KEY, username TEXT, name TEXT)');
        $this->testDb->query('CREATE TABLE list_cashout (id INTEGER PRIMARY KEY, item TEXT, sort INTEGER, deleted_at TEXT)');
        $this->testDb->query('CREATE TABLE list_bayar_produksi (id INTEGER PRIMARY KEY, item TEXT, sort INTEGER, deleted_at TEXT)');
        $this->testDb->query('CREATE TABLE bayar_produksi (id INTEGER PRIMARY KEY AUTOINCREMENT, id_kavling INTEGER, id_item_produksi INTEGER, nominal REAL, tanggal_bayar TEXT, keterangan TEXT, add_by INTEGER, created_at TEXT)');
        $this->testDb->query('CREATE TABLE coa (id INTEGER PRIMARY KEY AUTOINCREMENT, id_proyek INTEGER, no_akun TEXT, nama_akun TEXT, tipe_akun TEXT, parent_id INTEGER, level INTEGER, is_header INTEGER, is_active INTEGER, sort_order INTEGER, add_by INTEGER, edit_by INTEGER, created_at TEXT, updated_at TEXT)');
        $this->testDb->query('CREATE TABLE coa_item_default (id INTEGER PRIMARY KEY AUTOINCREMENT, id_proyek INTEGER, id_item_cashout INTEGER, id_coa INTEGER, created_at TEXT, updated_at TEXT)');
        $this->testDb->query('CREATE TABLE cashout (id INTEGER PRIMARY KEY AUTOINCREMENT, id_kavling INTEGER, id_item_cashout INTEGER, nominal REAL, tanggal_bayar TEXT, keterangan TEXT, is_deleted INTEGER DEFAULT 0, deleted_at TEXT, deleted_by INTEGER, add_by INTEGER, created_at TEXT, edit_by INTEGER, updated_at TEXT, no_voucher TEXT UNIQUE, id_proyek INTEGER, total REAL DEFAULT 0, id_coa INTEGER, coa_no_akun TEXT, coa_nama_akun TEXT, id_coa_kas INTEGER, penerima TEXT, lampiran_path TEXT, lampiran_name TEXT, status TEXT DEFAULT "paid", void_reason TEXT, void_at TEXT, void_by INTEGER)');
        $this->testDb->query('CREATE TABLE cashout_alokasi (id INTEGER PRIMARY KEY AUTOINCREMENT, id_cashout INTEGER, target_type TEXT, id_kavling INTEGER, nominal REAL, allocation_type TEXT, created_at TEXT, updated_at TEXT)');
        $this->testDb->query('CREATE TABLE cashout_source (id INTEGER PRIMARY KEY AUTOINCREMENT, id_cashout INTEGER, source_type TEXT, source_id INTEGER, nominal_covered REAL, nominal_snapshot REAL, id_spp INTEGER, add_by INTEGER, created_at TEXT)');
        $this->testDb->query('CREATE TABLE finance_ledger (id INTEGER PRIMARY KEY AUTOINCREMENT, direction TEXT, source_type TEXT, source_id INTEGER, source_detail_id INTEGER, id_mkdt INTEGER, id_kavling INTEGER, id_proyek INTEGER, nominal REAL, tanggal_transaksi TEXT, label TEXT, keterangan TEXT, status TEXT DEFAULT "active", is_deleted INTEGER DEFAULT 0, deleted_at TEXT, deleted_by INTEGER, add_by INTEGER, created_at TEXT, edit_by INTEGER, updated_at TEXT, UNIQUE(source_type, source_id))');
        $this->testDb->query('CREATE TABLE subkon (id INTEGER PRIMARY KEY AUTOINCREMENT, nama_subkon TEXT, hp1_subkon TEXT, hp2_subkon TEXT, alamat_subkon TEXT, is_deleted INTEGER DEFAULT 0, add_by INTEGER, edit_by INTEGER, deleted_by INTEGER, created_at TEXT, updated_at TEXT, deleted_at TEXT)');
        $this->testDb->query('CREATE TABLE cashout_subkon (id_cashout_subkon INTEGER PRIMARY KEY AUTOINCREMENT, id_subkon INTEGER, total_nominal REAL, nomor_surat TEXT, file_surat TEXT, tanggal_surat TEXT, keterangan TEXT, status INTEGER DEFAULT 0, closed_reason TEXT, closed_at TEXT, closed_by INTEGER, replaced_from_id INTEGER, keuangan_diperiksa_by INTEGER, keuangan_diperiksa_at TEXT, created_at TEXT, add_by INTEGER, updated_at TEXT, edit_by INTEGER)');
        $this->testDb->query('CREATE TABLE cashout_subkon_kavling (id INTEGER PRIMARY KEY AUTOINCREMENT, id_cashout_subkon INTEGER, id_kavling INTEGER, keterangan TEXT)');
        $this->testDb->query('CREATE TABLE cashout_subkon_detail (id_cashout_subkon_detail INTEGER PRIMARY KEY AUTOINCREMENT, id_cashout_subkon INTEGER, berita_acara TEXT, persentase REAL, nominal REAL, tanggal_jatuh_tempo TEXT, status INTEGER DEFAULT 0, spp_no TEXT, spp_tgl TEXT, spp_add_by INTEGER, spp_created_at TEXT, pengajuan_cair_tgl TEXT, pengajuan_cari_add_by INTEGER, pengajuan_cari_tgl_rencana_cair TEXT, pengajuan_cair_created_at TEXT, cek_no TEXT, cek_tgl TEXT, cek_add_by INTEGER, cek_created_at TEXT, is_paid INTEGER DEFAULT 0, paid_by INTEGER, paid_at TEXT, keterangan TEXT)');
        $this->testDb->query('CREATE TABLE cashout_subkon_detail_allocation (id_cashout_subkon_detail_allocation INTEGER PRIMARY KEY AUTOINCREMENT, id_cashout_subkon_detail INTEGER, id_cashout_subkon INTEGER, id_kavling INTEGER, nominal REAL, allocation_type TEXT, created_at TEXT, add_by INTEGER, updated_at TEXT, edit_by INTEGER)');
        $this->testDb->query('CREATE TABLE history_log (id INTEGER PRIMARY KEY AUTOINCREMENT, module TEXT, reference_type TEXT, reference_id INTEGER, id_proyek INTEGER, id_kavling INTEGER, action TEXT, summary TEXT, old_data TEXT, new_data TEXT, metadata TEXT, add_by INTEGER, created_at TEXT)');
        $this->testDb->query('CREATE TABLE referrals (id INTEGER PRIMARY KEY, id_mkdt_referred INTEGER, id_konsumen_referrer INTEGER, status TEXT)');
        $this->testDb->query('CREATE TABLE referral_bonus_stages (id INTEGER PRIMARY KEY, nama_tahapan TEXT)');
        $this->testDb->query('CREATE TABLE referral_bonuses (id INTEGER PRIMARY KEY, id_referral INTEGER, id_stage INTEGER, status TEXT, nominal_cair_keuangan REAL, tanggal_cair_keuangan TEXT, cair_keuangan_at TEXT, keterangan TEXT)');
    }

    private function seedMasterData(): void
    {
        $this->testDb->table('proyek')->insertBatch([
            ['id_proyek' => 10, 'nama_proyek' => 'Proyek Alpha', 'kode_keuangan' => 'ALP', 'order_by' => 1, 'deleted_at' => null],
            ['id_proyek' => 20, 'nama_proyek' => 'Proyek Beta', 'kode_keuangan' => 'BET', 'order_by' => 2, 'deleted_at' => null],
        ]);
        $this->testDb->table('cluster')->insertBatch([
            ['id_cluster' => 1, 'id_proyek' => 10, 'nama_cluster' => 'Cluster 1', 'is_active' => 1, 'deleted_at' => null],
            ['id_cluster' => 2, 'id_proyek' => 20, 'nama_cluster' => 'Cluster 2', 'is_active' => 1, 'deleted_at' => null],
        ]);
        $this->testDb->table('jalan')->insertBatch([
            ['id_jalan' => 1, 'id_cluster' => 1, 'nama_jalan' => 'Blok A', 'deleted_at' => null],
            ['id_jalan' => 2, 'id_cluster' => 2, 'nama_jalan' => 'Blok B', 'deleted_at' => null],
        ]);
        $this->testDb->table('tipe')->insert(['id_tipe' => 1, 'tipe_rumah' => '36', 'no_tipe_rumah' => '36']);
        $this->testDb->table('konsumen')->insertBatch([
            ['id_konsumen' => 1, 'nama_konsumen' => 'Andi'],
            ['id_konsumen' => 2, 'nama_konsumen' => 'Budi'],
            ['id_konsumen' => 3, 'nama_konsumen' => 'Citra'],
        ]);
        $this->testDb->table('mkdt')->insertBatch([
            ['id_mkdt' => 1, 'id_konsumen' => 1, 'status_mkdt' => 'Akad'],
            ['id_mkdt' => 2, 'id_konsumen' => 2, 'status_mkdt' => 'Akad'],
            ['id_mkdt' => 3, 'id_konsumen' => 3, 'status_mkdt' => 'Booking'],
        ]);
        $this->testDb->table('kavling')->insertBatch([
            ['id_kavling' => 101, 'id_mkdt' => 1, 'id_jalan' => 1, 'id_tipe' => 1, 'no_kavling' => '1'],
            ['id_kavling' => 102, 'id_mkdt' => 2, 'id_jalan' => 1, 'id_tipe' => 1, 'no_kavling' => '2'],
            ['id_kavling' => 103, 'id_mkdt' => 3, 'id_jalan' => 1, 'id_tipe' => 1, 'no_kavling' => '3'],
            ['id_kavling' => 201, 'id_mkdt' => null, 'id_jalan' => 2, 'id_tipe' => 1, 'no_kavling' => '10'],
        ]);
        $this->testDb->table('users')->insertBatch([
            ['id' => 7, 'username' => 'produksi_u', 'name' => 'Staf Produksi'],
            ['id' => 9, 'username' => 'keu_u', 'name' => 'Staf Keuangan'],
        ]);
        $this->testDb->table('list_cashout')->insertBatch([
            ['id' => 1, 'item' => 'Listrik / PLN', 'sort' => 1, 'deleted_at' => null],
            ['id' => 16, 'item' => 'Pembayaran Subkon', 'sort' => 16, 'deleted_at' => null],
        ]);
        $this->testDb->table('coa')->insertBatch([
            ['id' => 101, 'id_proyek' => 10, 'no_akun' => '6101', 'nama_akun' => 'Biaya Subkon & Proyek', 'tipe_akun' => 'Beban', 'parent_id' => null, 'level' => 1, 'is_header' => 0, 'is_active' => 1, 'sort_order' => 1],
            ['id' => 102, 'id_proyek' => 10, 'no_akun' => '1101', 'nama_akun' => 'Kas Proyek Alpha', 'tipe_akun' => 'Kas & Bank', 'parent_id' => null, 'level' => 0, 'is_header' => 0, 'is_active' => 1, 'sort_order' => 2],
        ]);
        $this->testDb->table('subkon')->insertBatch([
            ['id' => 1, 'nama_subkon' => 'CV Bangun Jaya', 'hp1_subkon' => '0811111111', 'alamat_subkon' => 'Jl. Alpha 1'],
            ['id' => 2, 'nama_subkon' => 'PT Karya Mandiri', 'hp1_subkon' => '0822222222', 'alamat_subkon' => 'Jl. Alpha 2'],
        ]);
    }
}
