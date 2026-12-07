<?php

use App\Models\CashoutSubkonDetailModel;
use App\Models\CashoutSubkonModel;
use App\Repositories\AuditTrail\HistoryRepository;
use App\Repositories\Keuangan\Cashout\CashoutSubkonRepo;
use App\Repositories\Keuangan\CashoutSourceRepository;
use App\Services\AuditTrail\HistoryService;
use App\Services\Keuangan\Cashout\CashoutSubkonService;
use App\Services\Notifikasi\NotifikasiService;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;

final class CashoutSubkonWorkflowTest extends CIUnitTestCase
{
    private BaseConnection $testDb;
    private CashoutSourceRepository $sourceRepo;
    private CashoutSubkonRepo $repo;
    private CashoutSubkonService $service;

    /** @var array<int, array{targets: array, message: string, kavling: mixed}> */
    private array $sentNotifications = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->sentNotifications = [];

        $this->testDb = Database::connect([
            'DBDriver'    => 'SQLite3',
            'database'    => ':memory:',
            'DBPrefix'    => '',
            'DBDebug'     => true,
            'foreignKeys' => false,
        ], false);

        $this->createSchema();
        $this->seedMasterData();

        $this->sourceRepo = new CashoutSourceRepository($this->testDb);
        $historyService   = new HistoryService(new HistoryRepository($this->testDb));
        $this->repo       = new CashoutSubkonRepo($this->testDb, $historyService, $this->sourceRepo);

        $notifMock = $this->createMock(NotifikasiService::class);
        $notifMock->method('tambah_notif')
            ->willReturnCallback(function ($target, $notif, $addBy, $idKavling) {
                $this->sentNotifications[] = [
                    'targets' => (array) $target,
                    'message' => (string) $notif,
                    'kavling' => $idKavling,
                ];

                return count($this->sentNotifications);
            });

        $this->service = new CashoutSubkonService(
            $notifMock,
            $this->repo,
            null,
            $this->testDb,
            $this->sourceRepo
        );
    }

    protected function tearDown(): void
    {
        $this->testDb->close();
        parent::tearDown();
    }

    private function createSchema(): void
    {
        $this->testDb->query('CREATE TABLE proyek (id_proyek INTEGER PRIMARY KEY, nama_proyek TEXT, deleted_at TEXT)');
        $this->testDb->query('CREATE TABLE cluster (id_cluster INTEGER PRIMARY KEY, id_proyek INTEGER, nama_cluster TEXT, deleted_at TEXT)');
        $this->testDb->query('CREATE TABLE jalan (id_jalan INTEGER PRIMARY KEY, id_cluster INTEGER, nama_jalan TEXT, deleted_at TEXT)');
        $this->testDb->query('CREATE TABLE tipe (id_tipe INTEGER PRIMARY KEY, tipe_rumah TEXT, lb REAL, lt REAL)');
        $this->testDb->query('CREATE TABLE kavling (
            id_kavling INTEGER PRIMARY KEY,
            id_jalan INTEGER,
            no_kavling TEXT,
            id_mkdt INTEGER,
            id_tipe INTEGER,
            tipe_manual TEXT
        )');
        $this->testDb->query('CREATE TABLE users (id INTEGER PRIMARY KEY, username TEXT, name TEXT)');
        $this->testDb->query('CREATE TABLE subkon (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            nama_subkon TEXT,
            hp1_subkon TEXT,
            hp2_subkon TEXT,
            alamat_subkon TEXT,
            is_deleted INTEGER DEFAULT 0,
            add_by INTEGER,
            edit_by INTEGER,
            deleted_by INTEGER,
            created_at TEXT,
            updated_at TEXT,
            deleted_at TEXT
        )');
        $this->testDb->query('CREATE TABLE cashout_subkon (
            id_cashout_subkon INTEGER PRIMARY KEY AUTOINCREMENT,
            id_subkon INTEGER,
            total_nominal REAL,
            nomor_surat TEXT,
            file_surat TEXT,
            tanggal_surat TEXT,
            keterangan TEXT,
            status INTEGER DEFAULT 0,
            closed_reason TEXT,
            closed_at TEXT,
            closed_by INTEGER,
            replaced_from_id INTEGER,
            keuangan_diperiksa_by INTEGER,
            keuangan_diperiksa_at TEXT,
            created_at TEXT,
            add_by INTEGER,
            updated_at TEXT,
            edit_by INTEGER
        )');
        $this->testDb->query('CREATE TABLE cashout_subkon_kavling (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            id_cashout_subkon INTEGER,
            id_kavling INTEGER,
            keterangan TEXT
        )');
        $this->testDb->query('CREATE TABLE cashout_subkon_detail (
            id_cashout_subkon_detail INTEGER PRIMARY KEY AUTOINCREMENT,
            id_cashout_subkon INTEGER,
            berita_acara TEXT,
            persentase REAL,
            nominal REAL,
            tanggal_jatuh_tempo TEXT,
            status INTEGER DEFAULT 0,
            spp_no TEXT,
            spp_tgl TEXT,
            spp_add_by INTEGER,
            spp_created_at TEXT,
            pengajuan_cair_tgl TEXT,
            pengajuan_cari_add_by INTEGER,
            pengajuan_cari_tgl_rencana_cair TEXT,
            pengajuan_cair_created_at TEXT,
            cek_no TEXT,
            cek_tgl TEXT,
            cek_add_by INTEGER,
            cek_created_at TEXT,
            is_paid INTEGER DEFAULT 0,
            paid_by INTEGER,
            paid_at TEXT,
            keterangan TEXT
        )');
        $this->testDb->query('CREATE TABLE cashout_subkon_detail_allocation (
            id_cashout_subkon_detail_allocation INTEGER PRIMARY KEY AUTOINCREMENT,
            id_cashout_subkon_detail INTEGER,
            id_cashout_subkon INTEGER,
            id_kavling INTEGER,
            nominal REAL,
            allocation_type TEXT,
            created_at TEXT,
            add_by INTEGER,
            updated_at TEXT,
            edit_by INTEGER
        )');
        $this->testDb->query('CREATE TABLE cashout (
            id INTEGER PRIMARY KEY,
            id_kavling INTEGER,
            id_item_cashout INTEGER,
            nominal REAL,
            tanggal_bayar TEXT,
            no_voucher TEXT,
            id_proyek INTEGER,
            total REAL,
            status TEXT,
            is_deleted INTEGER DEFAULT 0
        )');
        $this->testDb->query('CREATE TABLE cashout_source (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            id_cashout INTEGER,
            source_type TEXT,
            source_id INTEGER,
            nominal_covered REAL,
            nominal_snapshot REAL,
            id_spp INTEGER,
            add_by INTEGER,
            created_at TEXT
        )');
        $this->testDb->query('CREATE TABLE history_log (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            module TEXT,
            reference_type TEXT,
            reference_id INTEGER,
            id_proyek INTEGER,
            id_kavling INTEGER,
            action TEXT,
            summary TEXT,
            old_data TEXT,
            new_data TEXT,
            metadata TEXT,
            add_by INTEGER,
            created_at TEXT
        )');
    }

    private function seedMasterData(): void
    {
        $this->testDb->table('proyek')->insertBatch([
            ['id_proyek' => 10, 'nama_proyek' => 'Proyek Alpha', 'deleted_at' => null],
            ['id_proyek' => 20, 'nama_proyek' => 'Proyek Beta', 'deleted_at' => null],
        ]);
        $this->testDb->table('cluster')->insertBatch([
            ['id_cluster' => 1, 'id_proyek' => 10, 'nama_cluster' => 'Cluster A', 'deleted_at' => null],
            ['id_cluster' => 2, 'id_proyek' => 20, 'nama_cluster' => 'Cluster B', 'deleted_at' => null],
        ]);
        $this->testDb->table('jalan')->insertBatch([
            ['id_jalan' => 1, 'id_cluster' => 1, 'nama_jalan' => 'Blok A', 'deleted_at' => null],
            ['id_jalan' => 2, 'id_cluster' => 2, 'nama_jalan' => 'Blok B', 'deleted_at' => null],
        ]);
        $this->testDb->table('kavling')->insertBatch([
            ['id_kavling' => 101, 'id_jalan' => 1, 'no_kavling' => '1'],
            ['id_kavling' => 102, 'id_jalan' => 1, 'no_kavling' => '2'],
            ['id_kavling' => 201, 'id_jalan' => 2, 'no_kavling' => '10'],
        ]);
        $this->testDb->table('users')->insert([
            'id' => 1,
            'username' => 'tester',
            'name' => 'Tester User',
        ]);
    }

    private function createDynamicSpk(array $overrides = []): array
    {
        $payload = array_merge([
            'nama_subkon' => 'CV Bangun Jaya',
            'hp1_subkon' => '08123456789',
            'alamat_subkon' => 'Jl. Merdeka No 1',
            'id_kavling' => [101, 102],
            'nomor_surat' => 'SPK/2026/11/001',
            'tanggal_surat' => '2026-11-01',
            'keterangan_cashout_subkon' => 'Pembangunan 2 unit',
            'total_nominal' => '15,000,000',
            'id_cashout_subkon_detail' => ['', '', ''],
            'berita_acara' => ['Pondasi 30%', 'Struktur 40%', 'Finishing 30%'],
            'persentase' => ['30', '40', '30'],
            'nominal' => ['4,500,000', '6,000,000', '4,500,000'],
        ], $overrides);

        return $this->service->saveCashoutSubkon($payload, false);
    }

    public function testSaveSpkDynamicTerminsAndCleanNumericValidation(): void
    {
        // 1. Tolak jika persentase tidak 100%
        $badPercent = $this->createDynamicSpk([
            'persentase' => ['30', '30', '30'],
            'nominal' => ['4,500,000', '4,500,000', '4,500,000'],
        ]);
        $this->assertSame('error', $badPercent['status']);
        $this->assertStringContainsString('100%', $badPercent['message']);

        // 2. Tolak jika total nominal termin tidak sama dengan total_nominal kontrak
        $badNominal = $this->createDynamicSpk([
            'total_nominal' => '15.000.000',
            'nominal' => ['4.500.000', '5.000.000', '4.500.000'],
        ]);
        $this->assertSame('error', $badNominal['status']);
        $this->assertStringContainsString('Total nominal termin', $badNominal['message']);

        // 3. Sukses buat SPK dengan 3 termin dinamis (bukan 6) & format angka ribuan
        $saved = $this->createDynamicSpk([
            'total_nominal' => '15.000.000',
            'nominal' => ['4.500.000', '6.000.000', '4.500.000'],
        ]);
        $this->assertSame('success', $saved['status']);
        $contractId = (int) ($saved['id_cashout_subkon'] ?? 0);
        $this->assertGreaterThan(0, $contractId);

        $details = $this->repo->getDetailByCashoutSubkonID($contractId);
        $this->assertCount(3, $details);
        $this->assertSame(15000000.0, array_sum(array_map(static fn ($d) => (float) $d['nominal'], $details)));
        $this->assertSame(CashoutSubkonDetailModel::STATUS_TERBIT_SPK, (int) $details[0]['status']);

        // Notifikasi SPK terkirim ke Keuangan (grup 3)
        $this->assertNotEmpty($this->sentNotifications);
        $this->assertSame([3], $this->sentNotifications[0]['targets']);

        // History tercatat
        $history = $this->repo->getHistoryByIDCashoutSubkon($contractId);
        $this->assertNotEmpty($history);

        // 4. Edit SPK mengurangi termin dari 3 menjadi 2 saat semua masih status 0
        $editResult = $this->createDynamicSpk([
            'id_cashout_subkon' => $contractId,
            'total_nominal' => '10,000,000',
            'id_cashout_subkon_detail' => [$details[0]['id_cashout_subkon_detail'], ''],
            'berita_acara' => ['Termin A 50%', 'Termin B 50%'],
            'persentase' => ['50', '50'],
            'nominal' => ['5,000,000', '5,000,000'],
        ]);
        $this->assertSame('success', $editResult['status']);
        $updatedDetails = $this->repo->getDetailByCashoutSubkonID($contractId);
        $this->assertCount(2, $updatedDetails);
        $this->assertSame(10000000.0, array_sum(array_map(static fn ($d) => (float) $d['nominal'], $updatedDetails)));
    }

    public function testSingleAndBatchWorkflowAndZeroRetypingDireksi(): void
    {
        $saved = $this->createDynamicSpk();
        $contractId = (int) $saved['id_cashout_subkon'];
        $details = $this->repo->getDetailByCashoutSubkonID($contractId);
        $id1 = (int) $details[0]['id_cashout_subkon_detail'];
        $id2 = (int) $details[1]['id_cashout_subkon_detail'];
        $id3 = (int) $details[2]['id_cashout_subkon_detail'];

        // 1. Single catatKontrabon (0 -> 1) tanpa berita_acara -> pertahankan berita_acara eksisting
        $this->sentNotifications = [];
        $resK1 = $this->service->catatKontrabon([$id1], '2026-11-25', '', 'Kontrabon 1');
        $this->assertSame('success', $resK1['status']);
        $d1 = $this->repo->getDetailByID($id1);
        $this->assertSame(CashoutSubkonDetailModel::STATUS_KONTRABON, (int) $d1['status']);
        $this->assertSame('Pondasi 30%', $d1['berita_acara']);
        $this->assertSame('2026-11-25', $d1['tanggal_jatuh_tempo']);
        $this->assertSame('Kontrabon 1', $d1['keterangan']);
        // Notifikasi kontrabon ke Produksi (grup 7) via NotifikasiService
        $this->assertNotEmpty($this->sentNotifications);
        $this->assertSame([7], $this->sentNotifications[0]['targets']);

        // 2. Batch catatKontrabon (0 -> 1) untuk 2 termin sekaligus
        $resKBatch = $this->service->catatKontrabon([$id2, $id3], '2026-11-28');
        $this->assertSame('success', $resKBatch['status']);
        $this->assertSame(2, $resKBatch['updated_count']);
        $this->assertSame(1, (int) $this->repo->getDetailByID($id2)['status']);
        $this->assertSame(1, (int) $this->repo->getDetailByID($id3)['status']);

        // Tolak jika sudah status 1 dicatat kontrabon lagi
        $dupK = $this->service->catatKontrabon([$id1], '2026-11-30');
        $this->assertSame('error', $dupK['status']);

        // 3. Single ajukanSPP (legacy delegator) & Batch ajukanSppBatch (1 -> 2)
        $this->sentNotifications = [];
        $resSpp1 = $this->service->ajukanSPP($id1, 'SPP/2026/001', '2026-11-20');
        $this->assertSame('success', $resSpp1['status']);
        $this->assertSame([3], $this->sentNotifications[0]['targets']);

        $resSppBatch = $this->service->ajukanSppBatch([$id2, $id3], 'SPP/2026/002', '2026-11-21');
        $this->assertSame('success', $resSppBatch['status']);
        $this->assertSame(2, $resSppBatch['updated_count']);
        $this->assertSame('SPP/2026/002', $this->repo->getDetailByID($id2)['spp_no']);
        $this->assertSame('2026-11-21', $this->repo->getDetailByID($id3)['spp_tgl']);

        // 4. Batch ajukanDireksi (2 -> 3) ZERO RE-TYPING (tanpa kirim spp_no & spp_tgl!)
        $this->sentNotifications = [];
        $resDirBatch = $this->service->ajukanDireksi([$id2, $id3], '2026-11-22', '2026-11-29');
        $this->assertSame('success', $resDirBatch['status']);
        $this->assertSame(2, $resDirBatch['updated_count']);
        $this->assertSame([3], $this->sentNotifications[0]['targets']);

        $d2After = $this->repo->getDetailByID($id2);
        $d3After = $this->repo->getDetailByID($id3);
        $this->assertSame(CashoutSubkonDetailModel::STATUS_PENGAJUAN_DIREKSI, (int) $d2After['status']);
        $this->assertSame('2026-11-22', $d2After['pengajuan_cair_tgl']);
        $this->assertSame('2026-11-29', $d2After['pengajuan_cari_tgl_rencana_cair']);
        // Pastikan spp_no & spp_tgl TIDAK tertimpa kosong!
        $this->assertSame('SPP/2026/002', $d2After['spp_no']);
        $this->assertSame('2026-11-21', $d2After['spp_tgl']);
        $this->assertSame('SPP/2026/002', $d3After['spp_no']);
        $this->assertSame('2026-11-21', $d3After['spp_tgl']);

        // 5. Legacy ajukanPencairan dengan spp_no & spp_tgl kosong juga wajib mempertahankan SPP eksisting
        $resDirLegacy = $this->service->ajukanPencairan($id1, '', '', '2026-11-22', '2026-11-27');
        $this->assertSame('success', $resDirLegacy['status']);
        $d1After = $this->repo->getDetailByID($id1);
        $this->assertSame(CashoutSubkonDetailModel::STATUS_PENGAJUAN_DIREKSI, (int) $d1After['status']);
        $this->assertSame('SPP/2026/001', $d1After['spp_no']);
        $this->assertSame('2026-11-20', $d1After['spp_tgl']);
        $this->assertSame('2026-11-27', $d1After['pengajuan_cari_tgl_rencana_cair']);
    }

    public function testRevertStatusFlowRbacAndActiveCashoutLinkGuard(): void
    {
        $saved = $this->createDynamicSpk();
        $contractId = (int) $saved['id_cashout_subkon'];
        $details = $this->repo->getDetailByCashoutSubkonID($contractId);
        $id1 = (int) $details[0]['id_cashout_subkon_detail'];

        // Jalankan hingga status 3
        $this->service->catatKontrabon([$id1], '2026-11-25');
        $this->service->ajukanSppBatch([$id1], 'SPP/2026/010', '2026-11-20');
        $this->service->ajukanDireksi([$id1], '2026-11-21', '2026-11-26');

        // 1. RBAC: Produksi [7] ditolak revert 3 -> 2 (403)
        $deniedDir = $this->service->revertStatus([$id1], 'Salah klik', [7]);
        $this->assertSame('error', $deniedDir['status']);
        $this->assertSame(403, $deniedDir['status_code']);

        // 2. Guard cashout_source aktif: buat cashout paid tertaut ke termin $id1
        $this->testDb->table('cashout')->insert([
            'id' => 501,
            'id_kavling' => 101,
            'id_item_cashout' => 16,
            'nominal' => 2000000,
            'tanggal_bayar' => '2026-11-22',
            'no_voucher' => 'CO/2026/11/0501',
            'id_proyek' => 10,
            'total' => 2000000,
            'status' => 'paid',
            'is_deleted' => 0,
        ]);
        $this->sourceRepo->insertLinks(501, [[
            'source_type' => 'cashout_subkon_detail',
            'source_id' => $id1,
            'nominal_covered' => 2000000,
            'nominal_snapshot' => 4500000,
        ]], 1);

        // Cek getDetailList() mengekspos coverage, voucher aktif, id_proyek, status_kontrak
        $detailListRes = $this->service->getDetailList($contractId);
        $this->assertSame('success', $detailListRes['status']);
        $firstTermin = $detailListRes['data'][0];
        $this->assertSame(10, $firstTermin['id_proyek']);
        $this->assertSame(0, $firstTermin['status_kontrak']);
        $this->assertTrue($firstTermin['has_active_cashout_link']);
        $this->assertSame(2000000.0, $firstTermin['nominal_covered']);
        $this->assertSame(2500000.0, $firstTermin['nominal_sisa']);
        $this->assertSame(['CO/2026/11/0501'], $firstTermin['cashout_vouchers']);

        // Keuangan [3] tetap ditolak revert 3 -> 2 selama cashout_source aktif
        $blockedByCashout = $this->service->revertStatus([$id1], 'Ingin revisi', [3]);
        $this->assertSame('error', $blockedByCashout['status']);
        $this->assertStringContainsString('Cashout', $blockedByCashout['message']);

        // 3. Void cashout 501 -> revert 3 -> 2 oleh Keuangan [3] sekarang SUKSES
        $this->testDb->table('cashout')->where('id', 501)->update(['status' => 'void']);
        $rev32 = $this->service->revertStatus([$id1], 'Revisi jadwal cair', [3]);
        $this->assertSame('success', $rev32['status']);
        $this->assertSame(3, $rev32['from_status']);
        $this->assertSame(2, $rev32['to_status']);
        $d1 = $this->repo->getDetailByID($id1);
        $this->assertSame(CashoutSubkonDetailModel::STATUS_SPP, (int) $d1['status']);
        $this->assertNull($d1['pengajuan_cair_tgl']);
        $this->assertNull($d1['pengajuan_cari_tgl_rencana_cair']);
        $this->assertSame('SPP/2026/010', $d1['spp_no']);

        // 4. RBAC: Keuangan [3] ditolak revert 2 -> 1 (403); Produksi [7] SUKSES
        $deniedSpp = $this->service->revertStatus([$id1], 'Salah SPP', [3]);
        $this->assertSame('error', $deniedSpp['status']);
        $this->assertSame(403, $deniedSpp['status_code']);

        $rev21 = $this->service->revertStatus([$id1], 'Salah nomor SPP', [7]);
        $this->assertSame('success', $rev21['status']);
        $d1 = $this->repo->getDetailByID($id1);
        $this->assertSame(CashoutSubkonDetailModel::STATUS_KONTRABON, (int) $d1['status']);
        $this->assertNull($d1['spp_no']);
        $this->assertNull($d1['spp_tgl']);
        $this->assertSame('2026-11-25', $d1['tanggal_jatuh_tempo']);

        // 5. RBAC: Produksi [7] ditolak revert 1 -> 0 (403); Keuangan [3] SUKSES
        $deniedKontrabon = $this->service->revertStatus([$id1], 'Salah JT', [7]);
        $this->assertSame('error', $deniedKontrabon['status']);
        $this->assertSame(403, $deniedKontrabon['status_code']);

        $rev10 = $this->service->revertStatus([$id1], 'Salah tanggal JT', [3]);
        $this->assertSame('success', $rev10['status']);
        $d1 = $this->repo->getDetailByID($id1);
        $this->assertSame(CashoutSubkonDetailModel::STATUS_TERBIT_SPK, (int) $d1['status']);
        $this->assertNull($d1['tanggal_jatuh_tempo']);
    }

    public function testQueueCountsAndDataTablesQueueFilterAndVoidExclusion(): void
    {
        $yesterday = date('Y-m-d', strtotime('-2 days'));
        $tomorrow  = date('Y-m-d', strtotime('+5 days'));

        // Kontrak 1 (Proyek 10, status = 0 Berjalan, 2 kavling untuk uji anti-duplikasi):
        // termin1=status 0, termin2=status 1 overdue, termin3=status 2 overdue, termin4=status 5 VOID (nominal 9jt tidak boleh masuk hutang!)
        $this->testDb->table('subkon')->insert(['id' => 1, 'nama_subkon' => 'Subkon Alpha', 'hp1_subkon' => '081', 'alamat_subkon' => 'A']);
        $this->testDb->table('cashout_subkon')->insert([
            'id_cashout_subkon' => 1,
            'id_subkon' => 1,
            'total_nominal' => 20000000,
            'nomor_surat' => 'SPK-ALPHA-01',
            'tanggal_surat' => '2026-11-01',
            'status' => CashoutSubkonModel::STATUS_BERJALAN,
            'created_at' => '2026-11-01 08:00:00',
        ]);
        $this->testDb->table('cashout_subkon_kavling')->insertBatch([
            ['id_cashout_subkon' => 1, 'id_kavling' => 101],
            ['id_cashout_subkon' => 1, 'id_kavling' => 102],
        ]);
        $this->testDb->table('cashout_subkon_detail')->insertBatch([
            ['id_cashout_subkon' => 1, 'berita_acara' => 'T1', 'persentase' => 25, 'nominal' => 5000000, 'tanggal_jatuh_tempo' => null, 'status' => 0, 'is_paid' => 0],
            ['id_cashout_subkon' => 1, 'berita_acara' => 'T2', 'persentase' => 15, 'nominal' => 3000000, 'tanggal_jatuh_tempo' => $yesterday, 'status' => 1, 'is_paid' => 0],
            ['id_cashout_subkon' => 1, 'berita_acara' => 'T3', 'persentase' => 15, 'nominal' => 3000000, 'tanggal_jatuh_tempo' => $yesterday, 'status' => 2, 'is_paid' => 0],
            ['id_cashout_subkon' => 1, 'berita_acara' => 'T4-VOID', 'persentase' => 45, 'nominal' => 9000000, 'tanggal_jatuh_tempo' => $yesterday, 'status' => CashoutSubkonDetailModel::STATUS_VOID, 'is_paid' => 0],
        ]);

        // Kontrak 2 (Proyek 20, status = 0 Berjalan): termin status 3 (not overdue)
        $this->testDb->table('cashout_subkon')->insert([
            'id_cashout_subkon' => 2,
            'id_subkon' => 1,
            'total_nominal' => 8000000,
            'nomor_surat' => 'SPK-BETA-02',
            'tanggal_surat' => '2026-11-02',
            'status' => CashoutSubkonModel::STATUS_BERJALAN,
            'created_at' => '2026-11-02 08:00:00',
        ]);
        $this->testDb->table('cashout_subkon_kavling')->insert([
            'id_cashout_subkon' => 2,
            'id_kavling' => 201,
        ]);
        $this->testDb->table('cashout_subkon_detail')->insert([
            'id_cashout_subkon' => 2,
            'berita_acara' => 'T1-Beta',
            'persentase' => 100,
            'nominal' => 8000000,
            'tanggal_jatuh_tempo' => $tomorrow,
            'status' => 3,
            'is_paid' => 0,
        ]);

        // Kontrak 3 (Proyek 10, status = 2 Selesai Sebagian -> tidak boleh masuk queue_counts / queue_filter)
        $this->testDb->table('cashout_subkon')->insert([
            'id_cashout_subkon' => 3,
            'id_subkon' => 1,
            'total_nominal' => 4000000,
            'nomor_surat' => 'SPK-CLOSED-03',
            'tanggal_surat' => '2026-11-03',
            'status' => CashoutSubkonModel::STATUS_SELESAI_SEBAGIAN,
            'created_at' => '2026-11-03 08:00:00',
        ]);
        $this->testDb->table('cashout_subkon_kavling')->insert([
            'id_cashout_subkon' => 3,
            'id_kavling' => 101,
        ]);
        $this->testDb->table('cashout_subkon_detail')->insert([
            'id_cashout_subkon' => 3,
            'berita_acara' => 'Closed-T1',
            'persentase' => 100,
            'nominal' => 4000000,
            'tanggal_jatuh_tempo' => $yesterday,
            'status' => 3,
            'is_paid' => 0,
        ]);

        // 1. Global queue counts (hanya kontrak status = 0)
        $globalCounts = $this->repo->getQueueCounts();
        $this->assertSame([
            'menunggu_kontrabon' => 1,
            'siap_ajukan_spp' => 1,
            'perlu_ajukan_direksi' => 1,
            'siap_cair' => 1,
            'overdue_kontrabon' => 2, // T2 & T3 (T4-VOID & Kontrak 3 dikecualikan)
        ], $globalCounts);

        // 2. Per-proyek queue counts (Proyek 10)
        $proyek10Counts = $this->repo->getQueueCounts(10);
        $this->assertSame([
            'menunggu_kontrabon' => 1,
            'siap_ajukan_spp' => 1,
            'perlu_ajukan_direksi' => 1,
            'siap_cair' => 0,
            'overdue_kontrabon' => 2,
        ], $proyek10Counts);

        // 3. Filter queue_filter = '0', '3', 'overdue' pada getDataTables tanpa duplikasi baris
        $q0 = $this->repo->getDataTables(['queue_filter' => '0']);
        $this->assertSame(1, $q0['recordsFiltered']);
        $this->assertCount(1, $q0['rows']);
        $this->assertSame(1, (int) $q0['rows'][0]->id_cashout_subkon);
        $this->assertSame(10, (int) $q0['rows'][0]->id_proyek);
        $this->assertSame('Proyek Alpha', (string) $q0['rows'][0]->nama_proyek);
        // Pastikan total_hutang hanya 3jt (T3 status 2), BUKAN 12jt (T4-VOID 9jt dikecualikan!)
        $this->assertSame(3000000.0, (float) $q0['rows'][0]->total_hutang);

        $q3 = $this->repo->getDataTables(['queue_filter' => '3']);
        $this->assertSame(1, $q3['recordsFiltered']);
        $this->assertSame(2, (int) $q3['rows'][0]->id_cashout_subkon);

        $qOverdue = $this->repo->getDataTables(['queue_filter' => 'overdue']);
        $this->assertSame(1, $qOverdue['recordsFiltered']);
        $this->assertSame(1, (int) $qOverdue['rows'][0]->id_cashout_subkon);

        // 4. Filter status = '2' (Selesai Sebagian)
        $qClosed = $this->repo->getDataTables(['status' => '2']);
        $this->assertSame(1, $qClosed['recordsFiltered']);
        $this->assertSame(3, (int) $qClosed['rows'][0]->id_cashout_subkon);
    }

    public function testModalAndDetailListKeepDeterministicPerTerminOrder(): void
    {
        $this->testDb->table('subkon')->insert([
            'id' => 91,
            'nama_subkon' => 'Subkon Termin Order',
            'hp1_subkon' => '081999',
            'alamat_subkon' => 'Jl. Order',
        ]);

        // 1. Kasus termin bernomor dengan ID out-of-order (Termin 1 ber-ID paling besar) + mutasi status
        $this->testDb->table('cashout_subkon')->insert([
            'id_cashout_subkon' => 901,
            'id_subkon' => 91,
            'total_nominal' => 9000000,
            'nomor_surat' => 'SPK-ORD-901',
            'tanggal_surat' => '2026-11-10',
            'status' => CashoutSubkonModel::STATUS_BERJALAN,
            'created_at' => '2026-11-10 08:00:00',
        ]);
        $this->testDb->table('cashout_subkon_kavling')->insert([
            'id_cashout_subkon' => 901,
            'id_kavling' => 101,
        ]);
        $this->testDb->table('cashout_subkon_detail')->insertBatch([
            [
                'id_cashout_subkon_detail' => 501,
                'id_cashout_subkon' => 901,
                'berita_acara' => 'Termin 2',
                'persentase' => 30,
                'nominal' => 2700000,
                'status' => CashoutSubkonDetailModel::STATUS_TERBIT_SPK,
                'is_paid' => 0,
            ],
            [
                'id_cashout_subkon_detail' => 502,
                'id_cashout_subkon' => 901,
                'berita_acara' => 'Termin 10',
                'persentase' => 40,
                'nominal' => 3600000,
                'status' => CashoutSubkonDetailModel::STATUS_TERBIT_SPK,
                'is_paid' => 0,
            ],
            [
                'id_cashout_subkon_detail' => 503,
                'id_cashout_subkon' => 901,
                'berita_acara' => 'Termin 1',
                'persentase' => 30,
                'nominal' => 2700000,
                'status' => CashoutSubkonDetailModel::STATUS_TERBIT_SPK,
                'is_paid' => 0,
            ],
        ]);

        // Mutasi status pada Termin 2 (501) & Termin 10 (502) agar tidak bergantung urutan update
        $resKb = $this->service->catatKontrabon([501, 502], '2026-12-01');
        $this->assertSame('success', $resKb['status']);
        $resSpp = $this->service->ajukanSppBatch([502], 'SPP/2026/010', '2026-12-02');
        $this->assertSame('success', $resSpp['status']);

        $modalRes = $this->service->getCashoutSubkon([], 901);
        $this->assertSame('success', $modalRes['status']);
        $modalLabels = array_map(
            static fn ($row): string => (string) ($row->berita_acara ?? ''),
            $modalRes['cashout_subkon_detail']
        );
        $this->assertSame(['Termin 1', 'Termin 2', 'Termin 10'], $modalLabels);

        $detailListRes = $this->service->getDetailList(901);
        $this->assertSame('success', $detailListRes['status']);
        $childLabels = array_map(
            static fn (array $row): string => (string) ($row['berita_acara'] ?? ''),
            $detailListRes['data']
        );
        $this->assertSame(['Termin 1', 'Termin 2', 'Termin 10'], $childLabels);

        $repoLabels = array_map(
            static fn (array $row): string => (string) ($row['berita_acara'] ?? ''),
            $this->repo->getDetailByCashoutSubkonID(901)
        );
        $this->assertSame(['Termin 1', 'Termin 2', 'Termin 10'], $repoLabels);

        // 2. Kasus termin nama bebas tetap berurut sesuai id_cashout_subkon_detail ASC (bukan alfabetis)
        $this->testDb->table('cashout_subkon')->insert([
            'id_cashout_subkon' => 902,
            'id_subkon' => 91,
            'total_nominal' => 6000000,
            'nomor_surat' => 'SPK-ORD-902',
            'tanggal_surat' => '2026-11-11',
            'status' => CashoutSubkonModel::STATUS_BERJALAN,
            'created_at' => '2026-11-11 08:00:00',
        ]);
        $this->testDb->table('cashout_subkon_kavling')->insert([
            'id_cashout_subkon' => 902,
            'id_kavling' => 102,
        ]);
        $this->testDb->table('cashout_subkon_detail')->insertBatch([
            [
                'id_cashout_subkon_detail' => 601,
                'id_cashout_subkon' => 902,
                'berita_acara' => 'Pondasi',
                'persentase' => 40,
                'nominal' => 2400000,
                'status' => CashoutSubkonDetailModel::STATUS_TERBIT_SPK,
                'is_paid' => 0,
            ],
            [
                'id_cashout_subkon_detail' => 602,
                'id_cashout_subkon' => 902,
                'berita_acara' => 'Struktur',
                'persentase' => 30,
                'nominal' => 1800000,
                'status' => CashoutSubkonDetailModel::STATUS_TERBIT_SPK,
                'is_paid' => 0,
            ],
            [
                'id_cashout_subkon_detail' => 603,
                'id_cashout_subkon' => 902,
                'berita_acara' => 'Finishing',
                'persentase' => 30,
                'nominal' => 1800000,
                'status' => CashoutSubkonDetailModel::STATUS_TERBIT_SPK,
                'is_paid' => 0,
            ],
        ]);

        $resKbFree = $this->service->catatKontrabon([602], '2026-12-05');
        $this->assertSame('success', $resKbFree['status']);

        $modalFree = $this->service->getCashoutSubkon([], 902);
        $this->assertSame('success', $modalFree['status']);
        $this->assertSame(
            ['Pondasi', 'Struktur', 'Finishing'],
            array_map(static fn ($row): string => (string) ($row->berita_acara ?? ''), $modalFree['cashout_subkon_detail'])
        );

        $detailFree = $this->service->getDetailList(902);
        $this->assertSame('success', $detailFree['status']);
        $this->assertSame(
            ['Pondasi', 'Struktur', 'Finishing'],
            array_map(static fn (array $row): string => (string) ($row['berita_acara'] ?? ''), $detailFree['data'])
        );
    }
}
