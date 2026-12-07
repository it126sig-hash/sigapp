<?php

use App\Repositories\Keuangan\Cashout\CashoutKavlingRepo;
use App\Repositories\Keuangan\CashoutAlokasiRepository;
use App\Repositories\Keuangan\CashOutRepository;
use App\Repositories\Keuangan\CashoutSourceRepository;
use App\Repositories\Keuangan\CoaRepository;
use App\Repositories\Keuangan\PajakRepository;
use App\Services\FileAccessService;
use App\Services\Keuangan\Cashout\CashoutKavlingService;
use App\Services\Keuangan\CashOutService;
use App\Services\Keuangan\FinanceLedgerService;
use App\Services\Keuangan\PajakService;
use App\Services\Keuangan\SumberPembayaran\PajakSourceAdapter;
use App\Services\Keuangan\SumberPembayaran\SumberPembayaranService;
use App\Services\Notifikasi\NotifikasiService;
use App\Services\Proyek\ActiveProyekService;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;

final class CashoutKavlingClassificationTest extends CIUnitTestCase
{
    private BaseConnection $testDb;

    protected function setUp(): void
    {
        parent::setUp();

        $this->testDb = Database::connect([
            'DBDriver' => 'SQLite3',
            'database' => ':memory:',
            'DBPrefix' => '',
            'DBDebug' => true,
            'foreignKeys' => false,
        ], false);

        $this->testDb->query('CREATE TABLE proyek (id_proyek INTEGER PRIMARY KEY)');
        $this->testDb->query('CREATE TABLE cluster (id_cluster INTEGER PRIMARY KEY, id_proyek INTEGER)');
        $this->testDb->query('CREATE TABLE jalan (id_jalan INTEGER PRIMARY KEY, id_cluster INTEGER, nama_jalan TEXT)');
        $this->testDb->query('CREATE TABLE tipe (id_tipe INTEGER PRIMARY KEY, tipe_rumah TEXT, no_tipe_rumah TEXT)');
        $this->testDb->query('CREATE TABLE konsumen (id_konsumen INTEGER PRIMARY KEY, nama_konsumen TEXT)');
        $this->testDb->query('CREATE TABLE mkdt (id_mkdt INTEGER PRIMARY KEY, id_konsumen INTEGER, status_mkdt TEXT)');
        $this->testDb->query('CREATE TABLE kavling (id_kavling INTEGER PRIMARY KEY, id_mkdt INTEGER, id_jalan INTEGER, id_tipe INTEGER, no_kavling TEXT)');
        $this->testDb->query('CREATE TABLE list_cashout (id INTEGER PRIMARY KEY, item TEXT)');
        $this->testDb->query('CREATE TABLE cashout (id INTEGER PRIMARY KEY, id_kavling INTEGER, id_item_cashout INTEGER, nominal REAL, tanggal_bayar TEXT, keterangan TEXT, is_deleted INTEGER)');
        $this->testDb->query('CREATE TABLE finance_ledger (id INTEGER PRIMARY KEY, id_kavling INTEGER, direction TEXT, source_type TEXT, nominal REAL, tanggal_transaksi TEXT, label TEXT, keterangan TEXT, status TEXT, is_deleted INTEGER)');
        $this->testDb->query('CREATE TABLE referrals (id INTEGER PRIMARY KEY, id_mkdt_referred INTEGER, id_konsumen_referrer INTEGER, status TEXT)');
        $this->testDb->query('CREATE TABLE referral_bonus_stages (id INTEGER PRIMARY KEY, nama_tahapan TEXT)');
        $this->testDb->query('CREATE TABLE referral_bonuses (id INTEGER PRIMARY KEY, id_referral INTEGER, id_stage INTEGER, status TEXT, nominal_cair_keuangan REAL, tanggal_cair_keuangan TEXT, cair_keuangan_at TEXT, keterangan TEXT)');

        $this->testDb->table('proyek')->insert(['id_proyek' => 10]);
        $this->testDb->table('cluster')->insert(['id_cluster' => 20, 'id_proyek' => 10]);
        $this->testDb->table('jalan')->insert(['id_jalan' => 30, 'id_cluster' => 20, 'nama_jalan' => 'Blok A']);
        $this->testDb->table('tipe')->insert(['id_tipe' => 40, 'tipe_rumah' => '36', 'no_tipe_rumah' => '36']);
        $this->testDb->table('konsumen')->insertBatch([
            ['id_konsumen' => 1, 'nama_konsumen' => 'Pembeli'],
            ['id_konsumen' => 2, 'nama_konsumen' => 'Member'],
        ]);
        $this->testDb->table('mkdt')->insert(['id_mkdt' => 201, 'id_konsumen' => 1, 'status_mkdt' => 'Akad']);
        $this->testDb->table('kavling')->insert(['id_kavling' => 101, 'id_mkdt' => 201, 'id_jalan' => 30, 'id_tipe' => 40, 'no_kavling' => '1']);
        $this->testDb->table('list_cashout')->insertBatch([
            ['id' => 1, 'item' => 'BPHTB'],
            ['id' => 2, 'item' => 'PPh 4(2)'],
        ]);
        $this->testDb->table('cashout')->insertBatch([
            ['id' => 1, 'id_kavling' => 101, 'id_item_cashout' => 1, 'nominal' => 100, 'tanggal_bayar' => '2026-09-01', 'is_deleted' => 0],
            ['id' => 2, 'id_kavling' => 101, 'id_item_cashout' => 2, 'nominal' => 25, 'tanggal_bayar' => '2026-09-02', 'is_deleted' => 0],
            ['id' => 3, 'id_kavling' => 101, 'id_item_cashout' => 1, 'nominal' => 500, 'tanggal_bayar' => '2026-09-03', 'is_deleted' => 1],
        ]);
        $this->testDb->table('finance_ledger')->insertBatch([
            ['id' => 1, 'id_kavling' => 101, 'direction' => 'expense', 'source_type' => 'bayar_produksi', 'nominal' => 30, 'tanggal_transaksi' => '2026-09-04', 'label' => 'LPA', 'status' => 'active', 'is_deleted' => 0],
            ['id' => 2, 'id_kavling' => 101, 'direction' => 'expense', 'source_type' => 'cashout_subkon_allocation', 'nominal' => 40, 'tanggal_transaksi' => '2026-09-05', 'label' => 'Subkon', 'status' => 'active', 'is_deleted' => 0],
            ['id' => 3, 'id_kavling' => 101, 'direction' => 'expense', 'source_type' => 'pajak_pph42', 'nominal' => 50, 'tanggal_transaksi' => '2026-09-06', 'label' => 'PPh', 'status' => 'active', 'is_deleted' => 0],
            ['id' => 4, 'id_kavling' => 101, 'direction' => 'expense', 'source_type' => 'pajak_ppn', 'nominal' => 60, 'tanggal_transaksi' => '2026-09-07', 'label' => 'PPN', 'status' => 'active', 'is_deleted' => 0],
            ['id' => 5, 'id_kavling' => 101, 'direction' => 'expense', 'source_type' => 'bayar_produksi', 'nominal' => 200, 'tanggal_transaksi' => '2026-09-08', 'label' => 'Void', 'status' => 'void', 'is_deleted' => 0],
            ['id' => 6, 'id_kavling' => 101, 'direction' => 'expense', 'source_type' => 'cashout_subkon_allocation', 'nominal' => 300, 'tanggal_transaksi' => '2026-09-09', 'label' => 'Deleted', 'status' => 'active', 'is_deleted' => 1],
        ]);
        $this->testDb->table('referrals')->insert(['id' => 1, 'id_mkdt_referred' => 201, 'id_konsumen_referrer' => 2, 'status' => 'active']);
        $this->testDb->table('referral_bonus_stages')->insertBatch([
            ['id' => 1, 'nama_tahapan' => 'Booking'],
            ['id' => 2, 'nama_tahapan' => 'Akad'],
        ]);
        $this->testDb->table('referral_bonuses')->insertBatch([
            ['id' => 1, 'id_referral' => 1, 'id_stage' => 1, 'status' => 'cair', 'nominal_cair_keuangan' => 70, 'tanggal_cair_keuangan' => '2026-09-10', 'cair_keuangan_at' => '2026-09-10 12:00:00'],
            ['id' => 2, 'id_referral' => 1, 'id_stage' => 2, 'status' => 'diajukan_keuangan', 'nominal_cair_keuangan' => 90, 'tanggal_cair_keuangan' => null, 'cair_keuangan_at' => null],
        ]);
    }

    protected function tearDown(): void
    {
        $this->testDb->close();
        parent::tearDown();
    }

    public function testCashoutRowsIncludeOnlyRealizedCategories(): void
    {
        $repo = new CashoutKavlingRepo($this->testDb);
        $rows = $repo->getCashoutRowsByKavling(101);

        $this->assertSame(265.0, array_sum(array_map(static fn ($row) => (float) $row->nominal, $rows)));
        $departments = array_map(static fn ($row) => $row->departemen, $rows);
        sort($departments);
        $this->assertSame(['Keuangan', 'Keuangan', 'MGM', 'Produksi', 'Subkon'], $departments);
    }

    public function testRecapTotalExcludesTaxButShowsItsOwnColumn(): void
    {
        $repo = new CashoutKavlingRepo($this->testDb);
        $result = $repo->getDataTables(['id_proyek' => 10, 'draw' => 1, 'start' => 0, 'length' => 10]);
        $row = $result['rows'][0];

        $this->assertSame(125.0, (float) $row->total_cashout_keu);
        $this->assertSame(30.0, (float) $row->total_produksi);
        $this->assertSame(40.0, (float) $row->total_subkon);
        $this->assertSame(70.0, (float) $row->total_mgm);
        $this->assertSame(110.0, (float) $row->total_pajak);
    }

    public function testRecapAndDetailKeepTaxVisibleWithoutAddingItToCashout(): void
    {
        $repo = new CashoutKavlingRepo($this->testDb);
        $details = $repo->getDetailList(101);
        $byDepartment = [];
        foreach ($details as $detail) {
            $byDepartment[$detail->departemen] = ($byDepartment[$detail->departemen] ?? 0) + (float) $detail->nominal;
        }

        $this->assertSame(110.0, $byDepartment['Pajak']);
        $this->assertSame(70.0, $byDepartment['MGM']);

        $service = new CashoutKavlingService();
        $repoProperty = new ReflectionProperty($service, 'repo');
        $repoProperty->setValue($service, $repo);
        $response = $service->getDataTables(['id_proyek' => 10, 'draw' => 1, 'start' => 0, 'length' => 10]);
        $cells = $response['data'][0];

        $this->assertCount(10, $cells);
        $this->assertSame('70', $cells[7]);
        $this->assertStringContainsString('110', $cells[8]);
        $this->assertSame('<strong>265</strong>', $cells[9]);
    }

    public function testPajakCashoutV2IntegrationPreventsDoubleCountingAndRestoresOnVoid(): void
    {
        if (! function_exists('site_url')) {
            helper('url');
        }

        $v2Db = Database::connect([
            'DBDriver'    => 'SQLite3',
            'database'    => ':memory:',
            'DBPrefix'    => '',
            'DBDebug'     => true,
            'foreignKeys' => false,
        ], false);

        try {
            $v2Db->query('CREATE TABLE proyek (id_proyek INTEGER PRIMARY KEY, nama_proyek TEXT, kode_keuangan TEXT, order_by INTEGER, deleted_at TEXT)');
            $v2Db->query('CREATE TABLE cluster (id_cluster INTEGER PRIMARY KEY, id_proyek INTEGER, nama_cluster TEXT, deleted_at TEXT)');
            $v2Db->query('CREATE TABLE jalan (id_jalan INTEGER PRIMARY KEY, id_cluster INTEGER, nama_jalan TEXT, deleted_at TEXT)');
            $v2Db->query('CREATE TABLE tipe (id_tipe INTEGER PRIMARY KEY, tipe_rumah TEXT, no_tipe_rumah TEXT)');
            $v2Db->query('CREATE TABLE konsumen (id_konsumen INTEGER PRIMARY KEY, nama_konsumen TEXT, npwp TEXT)');
            $v2Db->query('CREATE TABLE mkdt (id_mkdt INTEGER PRIMARY KEY, id_konsumen INTEGER, status_mkdt TEXT, harga_jual_net REAL, harga_ppn REAL, akad_tgl TEXT, is_subsidi INTEGER)');
            $v2Db->query('CREATE TABLE legal (id_legal INTEGER PRIMARY KEY, pbb_pecah_nop TEXT, bphtb_nominal_disetujui REAL, bphtb_nominal_tervalidasi TEXT, bphtb_tanggal_pembayaran TEXT)');
            $v2Db->query('CREATE TABLE pph (id INTEGER PRIMARY KEY, besar REAL, ket TEXT, deleted_at TEXT)');
            $v2Db->query('CREATE TABLE ppn (id INTEGER PRIMARY KEY, besar REAL, deleted_at TEXT)');
            $v2Db->query('CREATE TABLE pajak (id INTEGER PRIMARY KEY AUTOINCREMENT, id_mkdt INTEGER, pph42_tarif INTEGER, pph42_nilai REAL, pph42_id_billing TEXT, pph42_ntpn TEXT, pph42_tgl_bayar TEXT, pph42_keterangan TEXT, ppn_tarif INTEGER, ppn_nilai REAL, ppn_id_billing TEXT, ppn_ntpn TEXT, ppn_tgl_bayar TEXT, ppn_no_faktur TEXT, ppn_keterangan TEXT, add_by INTEGER, created_at TEXT, edit_by INTEGER, updated_at TEXT)');
            $v2Db->query('CREATE TABLE kavling (id_kavling INTEGER PRIMARY KEY, id_mkdt INTEGER, id_jalan INTEGER, id_tipe INTEGER, id_pajak INTEGER, id_legal INTEGER, no_kavling TEXT)');
            $v2Db->query('CREATE TABLE users (id INTEGER PRIMARY KEY, username TEXT, name TEXT)');
            $v2Db->query('CREATE TABLE file_upload (id INTEGER PRIMARY KEY AUTOINCREMENT, id_kavling INTEGER, id_group INTEGER, kategori INTEGER, lokasi TEXT, file_name TEXT, upload_at TEXT, upload_by INTEGER)');
            $v2Db->query('CREATE TABLE list_cashout (id INTEGER PRIMARY KEY, item TEXT, sort INTEGER, deleted_at TEXT)');
            $v2Db->query('CREATE TABLE coa (id INTEGER PRIMARY KEY, id_proyek INTEGER, no_akun TEXT, nama_akun TEXT, tipe_akun TEXT, parent_id INTEGER, level INTEGER, sort_order INTEGER, is_header INTEGER, is_active INTEGER)');
            $v2Db->query('CREATE TABLE coa_item_default (id INTEGER PRIMARY KEY AUTOINCREMENT, id_proyek INTEGER, id_item_cashout INTEGER, id_coa INTEGER, created_at TEXT, updated_at TEXT)');
            $v2Db->query('CREATE TABLE cashout (id INTEGER PRIMARY KEY AUTOINCREMENT, id_kavling INTEGER, id_item_cashout INTEGER, nominal REAL, total REAL, tanggal_bayar TEXT, keterangan TEXT, no_voucher TEXT, id_proyek INTEGER, id_coa INTEGER, coa_no_akun TEXT, coa_nama_akun TEXT, id_coa_kas INTEGER, penerima TEXT, lampiran_path TEXT, lampiran_name TEXT, status TEXT, void_reason TEXT, void_at TEXT, void_by INTEGER, is_deleted INTEGER, deleted_at TEXT, deleted_by INTEGER, add_by INTEGER, created_at TEXT, edit_by INTEGER, updated_at TEXT)');
            $v2Db->query('CREATE TABLE cashout_alokasi (id INTEGER PRIMARY KEY AUTOINCREMENT, id_cashout INTEGER, target_type TEXT, id_kavling INTEGER, nominal REAL, allocation_type TEXT, created_at TEXT, updated_at TEXT)');
            $v2Db->query('CREATE TABLE cashout_source (id INTEGER PRIMARY KEY AUTOINCREMENT, id_cashout INTEGER, source_type TEXT, source_id INTEGER, nominal_covered REAL, nominal_snapshot REAL, id_spp INTEGER, add_by INTEGER, created_at TEXT)');
            $v2Db->query('CREATE TABLE finance_ledger (id INTEGER PRIMARY KEY AUTOINCREMENT, direction TEXT, source_type TEXT, source_id INTEGER, source_detail_id INTEGER, id_mkdt INTEGER, id_kavling INTEGER, id_proyek INTEGER, nominal REAL, tanggal_transaksi TEXT, label TEXT, keterangan TEXT, status TEXT, is_deleted INTEGER, deleted_at TEXT, deleted_by INTEGER, add_by INTEGER, created_at TEXT, edit_by INTEGER, updated_at TEXT)');
            $v2Db->query('CREATE TABLE referrals (id INTEGER PRIMARY KEY, id_mkdt_referred INTEGER, id_konsumen_referrer INTEGER, status TEXT)');
            $v2Db->query('CREATE TABLE referral_bonus_stages (id INTEGER PRIMARY KEY, nama_tahapan TEXT)');
            $v2Db->query('CREATE TABLE referral_bonuses (id INTEGER PRIMARY KEY, id_referral INTEGER, id_stage INTEGER, status TEXT, nominal_cair_keuangan REAL, tanggal_cair_keuangan TEXT, cair_keuangan_at TEXT, keterangan TEXT)');

            $v2Db->table('proyek')->insert(['id_proyek' => 10, 'nama_proyek' => 'Proyek Alpha', 'kode_keuangan' => 'ALP', 'order_by' => 1, 'deleted_at' => null]);
            $v2Db->table('cluster')->insert(['id_cluster' => 20, 'id_proyek' => 10, 'nama_cluster' => 'Cluster A', 'deleted_at' => null]);
            $v2Db->table('jalan')->insert(['id_jalan' => 30, 'id_cluster' => 20, 'nama_jalan' => 'Blok A', 'deleted_at' => null]);
            $v2Db->table('tipe')->insert(['id_tipe' => 40, 'tipe_rumah' => 'Type 45', 'no_tipe_rumah' => '45']);
            $v2Db->table('konsumen')->insert(['id_konsumen' => 1, 'nama_konsumen' => 'Budi Santoso', 'npwp' => '12.345.678.9-000.000']);
            $v2Db->table('mkdt')->insert(['id_mkdt' => 201, 'id_konsumen' => 1, 'status_mkdt' => 'Akad', 'harga_jual_net' => 400000000, 'harga_ppn' => 44000000, 'akad_tgl' => '2026-11-10', 'is_subsidi' => 0]);
            $v2Db->table('legal')->insert(['id_legal' => 50, 'pbb_pecah_nop' => '32.01.010.001.001-0001.0', 'bphtb_nominal_disetujui' => 15000000, 'bphtb_nominal_tervalidasi' => '15000000', 'bphtb_tanggal_pembayaran' => '2026-11-05']);
            $v2Db->table('pph')->insert(['id' => 1, 'besar' => 2.5, 'ket' => 'Komersil', 'deleted_at' => null]);
            $v2Db->table('ppn')->insert(['id' => 1, 'besar' => 11, 'deleted_at' => null]);
            $v2Db->table('users')->insert(['id' => 3, 'username' => 'keuangan', 'name' => 'Staf Keuangan']);
            $v2Db->table('list_cashout')->insertBatch([
                ['id' => 1, 'item' => 'Biaya Operasional', 'sort' => 1, 'deleted_at' => null],
                ['id' => 17, 'item' => 'PPh Final 4(2)', 'sort' => 17, 'deleted_at' => null],
                ['id' => 18, 'item' => 'PPN', 'sort' => 18, 'deleted_at' => null],
            ]);
            $v2Db->table('coa')->insertBatch([
                ['id' => 501, 'id_proyek' => 10, 'no_akun' => '5101', 'nama_akun' => 'Beban Pajak PPh 4(2)', 'tipe_akun' => 'Beban', 'parent_id' => null, 'level' => 2, 'sort_order' => 1, 'is_header' => 0, 'is_active' => 1],
                ['id' => 502, 'id_proyek' => 10, 'no_akun' => '5102', 'nama_akun' => 'Biaya Operasional Proyek', 'tipe_akun' => 'Beban', 'parent_id' => null, 'level' => 2, 'sort_order' => 2, 'is_header' => 0, 'is_active' => 1],
                ['id' => 101, 'id_proyek' => 10, 'no_akun' => '1101', 'nama_akun' => 'Bank BCA Operasional', 'tipe_akun' => 'Kas/Bank', 'parent_id' => null, 'level' => 2, 'sort_order' => 3, 'is_header' => 0, 'is_active' => 1],
            ]);
            $v2Db->table('pajak')->insert([
                'id'               => 500,
                'id_mkdt'          => 201,
                'pph42_tarif'      => 1,
                'pph42_nilai'      => 10000000,
                'pph42_id_billing' => 'BILL-PPH-01',
                'pph42_ntpn'       => 'NTPN-PPH-01',
                'pph42_tgl_bayar'  => '2026-11-15',
                'pph42_keterangan' => 'Setor PPh Final',
                'ppn_tarif'        => 1,
                'ppn_nilai'        => 44000000,
                'ppn_id_billing'   => 'BILL-PPN-01',
                'ppn_ntpn'         => 'NTPN-PPN-01',
                'ppn_tgl_bayar'    => '2026-11-16',
                'ppn_no_faktur'    => '010.001-26.00000001',
                'ppn_keterangan'   => 'Setor PPN',
                'add_by'           => 3,
                'created_at'       => '2026-11-15 10:00:00',
                'edit_by'          => 3,
                'updated_at'       => '2026-11-16 10:00:00',
            ]);
            $v2Db->table('kavling')->insert([
                'id_kavling' => 101,
                'id_mkdt'    => 201,
                'id_jalan'   => 30,
                'id_tipe'    => 40,
                'id_pajak'   => 500,
                'id_legal'   => 50,
                'no_kavling' => '1',
            ]);
            $v2Db->table('file_upload')->insert([
                'id_kavling' => 101,
                'id_group'   => 10,
                'kategori'   => 10,
                'lokasi'     => 'uploads/l/20261115/bpn.pdf',
                'file_name'  => 'bpn.pdf',
                'upload_at'  => '2026-11-15 11:00:00',
                'upload_by'  => 3,
            ]);

            $ledgerService  = new FinanceLedgerService($v2Db);
            $sourceRepo     = new CashoutSourceRepository($v2Db);
            $coaRepo        = new CoaRepository($v2Db);
            $cashoutRepo    = new CashOutRepository($v2Db);
            $alokasiRepo    = new CashoutAlokasiRepository($v2Db);
            $sumberService  = new SumberPembayaranService(
                [
                    new PajakSourceAdapter($v2Db, PajakSourceAdapter::SOURCE_TYPE_PPH42),
                    new PajakSourceAdapter($v2Db, PajakSourceAdapter::SOURCE_TYPE_PPN),
                ],
                $sourceRepo,
                null,
                $v2Db
            );

            $notifMock = $this->createMock(NotifikasiService::class);
            $notifMock->method('tambah_notif')->willReturn(1);

            $cashoutService = new CashOutService(
                $cashoutRepo,
                null,
                $v2Db,
                $notifMock,
                $alokasiRepo,
                $sourceRepo,
                $coaRepo,
                $ledgerService,
                $sumberService
            );

            $pajakService = new PajakService(
                new PajakRepository($v2Db),
                $this->createMock(FileAccessService::class),
                $ledgerService,
                $notifMock,
                $this->createMock(ActiveProyekService::class),
                $v2Db,
                $sourceRepo,
                $coaRepo,
                $cashoutService
            );

            // 1. Seed initial direct pajak ledger entries + 1 regular Keuangan cashout (2.000.000)
            $ledgerService->syncExpensesFromPajak(500, 3);

            $regularCashout = $cashoutService->saveCashOutV2([
                'id_proyek'       => 10,
                'id_item_cashout' => 1,
                'tanggal_bayar'   => '2026-11-12',
                'total'           => 2000000,
                'id_coa'          => 502,
                'id_coa_kas'      => 101,
                'target_type'     => 'kavling',
                'id_kavling'      => 101,
                'penerima'        => 'Notaris A',
            ], null, 3);
            $this->assertTrue($regularCashout['success']);

            // Verify SumberPembayaranService lists both PPh 4(2) and PPN under departemen = pajak
            $sumberList = $sumberService->listSources(['id_proyek' => 10, 'departemen' => 'pajak']);
            $this->assertCount(2, $sumberList['rows']);
            $this->assertSame(54000000.0, $sumberList['summary']['total_nominal']);
            $this->assertSame(2, $sumberList['summary']['belum_count']);

            // 2. Catat PPh 4(2) ke CashOut V2 via PajakService::createCashoutFromPajak
            $pphCashoutResult = $pajakService->createCashoutFromPajak([
                'id_pajak'      => 500,
                'jenis_pajak'   => 'pph42',
                'tanggal_bayar' => '2026-11-20',
                'nominal'       => '10.000.000',
                'id_coa'        => 501,
                'id_coa_kas'    => 101,
            ], 3);
            $this->assertTrue($pphCashoutResult['success'], $pphCashoutResult['messages'] ?? '');
            $pphCashoutId = (int) $pphCashoutResult['data']['cashout']['id'];
            $this->assertGreaterThan(0, $pphCashoutId);

            // Verify cashout, cashout_alokasi, cashout_source created
            $this->assertSame(1, $v2Db->table('cashout_source')->where('id_cashout', $pphCashoutId)->where('source_type', 'pajak_pph42')->where('source_id', 500)->countAllResults());
            $this->assertSame(1, $v2Db->table('cashout_alokasi')->where('id_cashout', $pphCashoutId)->where('id_kavling', 101)->countAllResults());

            // 3. Anti-duplikasi & anti-overpayment: mencoba catat ulang PPh 4(2) yang sudah lunas harus ditolak
            $duplicateAttempt = $pajakService->createCashoutFromPajak([
                'id_pajak'      => 500,
                'jenis_pajak'   => 'pph42',
                'tanggal_bayar' => '2026-11-21',
                'nominal'       => '1.000.000',
                'id_coa'        => 501,
            ], 3);
            $this->assertFalse($duplicateAttempt['success']);
            $this->assertSame(422, $duplicateAttempt['status_code']);

            // 4. Verify ZERO double-counting in finance_ledger:
            //    - direct pajak_pph42 MUST be void
            //    - direct pajak_ppn stays active (44.000.000)
            //    - cashout_alokasi active = regular (2.000.000) + pph42 voucher (10.000.000)
            $directPphRow = $v2Db->table('finance_ledger')
                ->where('source_type', 'pajak_pph42')
                ->where('source_id', 500)
                ->get()
                ->getRowArray();
            $this->assertSame('void', $directPphRow['status']);

            $activeExpenseTotal = (float) ($v2Db->table('finance_ledger')
                ->selectSum('nominal')
                ->where('direction', 'expense')
                ->where('status', 'active')
                ->where('is_deleted', 0)
                ->get()
                ->getRow()
                ->nominal ?? 0);
            // Expected: 2.000.000 (regular cashout) + 10.000.000 (pph42 via cashout_alokasi) + 44.000.000 (direct ppn) = 56.000.000
            $this->assertSame(56000000.0, $activeExpenseTotal);

            // 5. Verify CashoutKavlingRepo & CashoutKavlingService: ZERO double-counting!
            $kavlingRepo = new CashoutKavlingRepo($v2Db);
            $recap = $kavlingRepo->getDataTables(['id_proyek' => 10, 'draw' => 1, 'start' => 0, 'length' => 10]);
            $recapRow = $recap['rows'][0];

            // total_cashout_keu ONLY counts regular cashout (2.000.000), NOT the pajak CashOut V2 voucher
            $this->assertSame(2000000.0, (float) $recapRow->total_cashout_keu);
            // total_pajak counts cashout_pajak_v2 (10.000.000) + direct ppn (44.000.000) = 54.000.000
            $this->assertSame(54000000.0, (float) $recapRow->total_pajak);

            $kavlingService = new CashoutKavlingService($kavlingRepo, $v2Db);
            $rawRecap = $kavlingService->getDataTablesRaw(['id_proyek' => 10, 'draw' => 1, 'start' => 0, 'length' => 10]);
            $this->assertSame(2000000.0, $rawRecap['items'][0]['total_cashout_keu']);
            $this->assertSame(54000000.0, $rawRecap['items'][0]['total_pajak']);
            $this->assertSame(2000000.0, $rawRecap['items'][0]['grand_total']);

            // Detail list must show Pajak total = 54.000.000 (1 cashout_pajak_v2 + 1 direct pajak_ppn) and Keuangan = 2.000.000
            $detailList = $kavlingRepo->getDetailList(101);
            $detailByDept = [];
            $pajakVoucherFound = false;
            foreach ($detailList as $d) {
                $detailByDept[$d->departemen] = ($detailByDept[$d->departemen] ?? 0.0) + (float) $d->nominal;
                if ($d->departemen === 'Pajak' && $d->source_type === 'cashout_pajak_v2' && ! empty($d->no_voucher)) {
                    $pajakVoucherFound = true;
                }
            }
            $this->assertSame(2000000.0, $detailByDept['Keuangan']);
            $this->assertSame(54000000.0, $detailByDept['Pajak']);
            $this->assertTrue($pajakVoucherFound);

            // 6. Verify Kelola Pajak list & KPI summary
            $kelola = $pajakService->getKelolaPajakList(['id_proyek' => 10]);
            $this->assertCount(1, $kelola['rows']);
            $this->assertSame('sebagian', $kelola['rows'][0]['status_cashout']);
            $this->assertSame('lunas_cashout', $kelola['rows'][0]['cashout']['pph42']['status']);
            $this->assertSame('belum_cashout', $kelola['rows'][0]['cashout']['ppn']['status']);
            $this->assertSame(1, $kelola['rows'][0]['files']['total']);
            $this->assertSame('32.01.010.001.001-0001.0', $kelola['rows'][0]['legal_ref']['nop_pbb']);
            $this->assertSame(10000000.0, $kelola['summary']['sudah_cashout_nominal']);
            $this->assertSame(44000000.0, $kelola['summary']['belum_cashout_nominal']);
            $this->assertSame(1, $kelola['summary']['belum_cashout_count']);

            // 7. Void the PPh 4(2) CashOut voucher -> direct pajak_pph42 MUST be restored in finance_ledger!
            $voidResult = $cashoutService->voidCashOut($pphCashoutId, 'Batal uji integrasi', 3);
            $this->assertTrue($voidResult['success']);

            $directPphAfterVoid = $v2Db->table('finance_ledger')
                ->where('source_type', 'pajak_pph42')
                ->where('source_id', 500)
                ->get()
                ->getRowArray();
            $this->assertSame('active', $directPphAfterVoid['status']);
            $this->assertSame(0, (int) $directPphAfterVoid['is_deleted']);

            $activeExpenseAfterVoid = (float) ($v2Db->table('finance_ledger')
                ->selectSum('nominal')
                ->where('direction', 'expense')
                ->where('status', 'active')
                ->where('is_deleted', 0)
                ->get()
                ->getRow()
                ->nominal ?? 0);
            $this->assertSame(56000000.0, $activeExpenseAfterVoid);

            $recapAfterVoid = $kavlingRepo->getDataTables(['id_proyek' => 10, 'draw' => 1, 'start' => 0, 'length' => 10]);
            $this->assertSame(2000000.0, (float) $recapAfterVoid['rows'][0]->total_cashout_keu);
            $this->assertSame(54000000.0, (float) $recapAfterVoid['rows'][0]->total_pajak);
        } finally {
            $v2Db->close();
        }
    }
}
