<?php

namespace Tests\Unit;

use App\Services\AuditTrail\HistoryService;
use App\Services\Keuangan\FinanceLedgerService;
use App\Services\Keuangan\PencairanAkadService;
use App\Services\Notifikasi\NotifikasiService;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;
use ReflectionProperty;

/**
 * @internal
 */
final class PencairanAkadBatchServiceTest extends CIUnitTestCase
{
    protected $db;
    private PencairanAkadService $service;

    /** @var array<int, string> */
    private array $tables = [
        'pencairan_akad_payment_detail',
        'pencairan_akad_payment',
        'pencairan_akad_pengajuan_detail',
        'pencairan_akad_pengajuan',
        'pencairan_akad_batch',
        'pencairan_akad_item',
        'pencairan_akad_plan',
        'list_dajam',
        'list_bank',
        'users',
        'kavling',
        'mkdt',
        'konsumen',
        'jalan',
        'cluster',
        'proyek',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->db = Database::connect();
        $this->createSchema();
        $this->truncateTables();

        $this->service = new PencairanAkadService();
    }

    private function createSchema(): void
    {
        $p = fn (string $table): string => $this->db->prefixTable($table);

        $this->db->query("CREATE TABLE IF NOT EXISTS {$p('proyek')} (
            id_proyek INTEGER PRIMARY KEY AUTOINCREMENT,
            nama_proyek VARCHAR(100)
        )");

        $this->db->query("CREATE TABLE IF NOT EXISTS {$p('cluster')} (
            id_cluster INTEGER PRIMARY KEY AUTOINCREMENT,
            id_proyek INTEGER,
            nama_cluster VARCHAR(100)
        )");

        $this->db->query("CREATE TABLE IF NOT EXISTS {$p('jalan')} (
            id_jalan INTEGER PRIMARY KEY AUTOINCREMENT,
            id_cluster INTEGER,
            nama_jalan VARCHAR(100)
        )");

        $this->db->query("CREATE TABLE IF NOT EXISTS {$p('konsumen')} (
            id_konsumen INTEGER PRIMARY KEY AUTOINCREMENT,
            nama_konsumen VARCHAR(150)
        )");

        $this->db->query("CREATE TABLE IF NOT EXISTS {$p('list_bank')} (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            bank VARCHAR(100)
        )");

        $this->db->query("CREATE TABLE IF NOT EXISTS {$p('mkdt')} (
            id_mkdt INTEGER PRIMARY KEY AUTOINCREMENT,
            id_konsumen INTEGER,
            id_bank INTEGER,
            bank VARCHAR(100),
            status_mkdt VARCHAR(50),
            is_kpr INTEGER DEFAULT 1,
            harga_kpr_acc DECIMAL(15,2) DEFAULT 0
        )");

        $this->db->query("CREATE TABLE IF NOT EXISTS {$p('kavling')} (
            id_kavling INTEGER PRIMARY KEY AUTOINCREMENT,
            id_jalan INTEGER,
            id_mkdt INTEGER,
            no_kavling VARCHAR(50)
        )");

        $this->db->query("CREATE TABLE IF NOT EXISTS {$p('users')} (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username VARCHAR(100),
            name VARCHAR(100)
        )");

        $this->db->query("CREATE TABLE IF NOT EXISTS {$p('list_dajam')} (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            nama_jaminan VARCHAR(100),
            deleted_at DATETIME NULL
        )");

        $this->db->query("CREATE TABLE IF NOT EXISTS {$p('pencairan_akad_plan')} (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            id_mkdt INTEGER,
            id_kavling INTEGER,
            harga_kpr_acc DECIMAL(15,2) DEFAULT 0,
            total_retensi DECIMAL(15,2) DEFAULT 0,
            total_hasil_akad DECIMAL(15,2) DEFAULT 0,
            status VARCHAR(20) DEFAULT 'draft',
            legacy_source_type VARCHAR(50) NULL,
            legacy_source_id INTEGER NULL,
            add_by INTEGER NULL,
            edit_by INTEGER NULL,
            created_at DATETIME NULL,
            updated_at DATETIME NULL
        )");

        $this->db->query("CREATE TABLE IF NOT EXISTS {$p('pencairan_akad_item')} (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            id_plan INTEGER,
            jenis VARCHAR(20),
            id_list_dajam INTEGER NULL,
            urutan_tenor INTEGER NULL,
            nominal DECIMAL(15,2) DEFAULT 0,
            catatan TEXT NULL,
            add_by INTEGER NULL,
            created_at DATETIME NULL,
            updated_at DATETIME NULL
        )");

        $this->db->query("CREATE TABLE IF NOT EXISTS {$p('pencairan_akad_batch')} (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            nomor_batch VARCHAR(50),
            tanggal_pengajuan DATE,
            tanggal_rencana_cair DATE NULL,
            catatan TEXT NULL,
            lampiran_surat VARCHAR(255) NULL,
            total_pengajuan DECIMAL(15,2) DEFAULT 0,
            total_cair DECIMAL(15,2) DEFAULT 0,
            status VARCHAR(20) DEFAULT 'active',
            void_reason TEXT NULL,
            add_by INTEGER NULL,
            edit_by INTEGER NULL,
            created_at DATETIME NULL,
            updated_at DATETIME NULL
        )");

        $this->db->query("CREATE TABLE IF NOT EXISTS {$p('pencairan_akad_pengajuan')} (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            id_batch INTEGER NULL,
            id_plan INTEGER,
            tanggal_pengajuan DATE,
            tanggal_rencana_cair DATE NULL,
            catatan TEXT NULL,
            lampiran_surat TEXT NULL,
            total_pengajuan DECIMAL(15,2) DEFAULT 0,
            total_cair DECIMAL(15,2) DEFAULT 0,
            status VARCHAR(20) DEFAULT 'active',
            void_reason TEXT NULL,
            add_by INTEGER NULL,
            edit_by INTEGER NULL,
            created_at DATETIME NULL,
            updated_at DATETIME NULL
        )");

        $this->db->query("CREATE TABLE IF NOT EXISTS {$p('pencairan_akad_pengajuan_detail')} (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            id_pengajuan INTEGER,
            id_item INTEGER,
            nominal_pengajuan DECIMAL(15,2) DEFAULT 0,
            nominal_cair DECIMAL(15,2) DEFAULT 0,
            created_at DATETIME NULL,
            updated_at DATETIME NULL
        )");

        $this->db->query("CREATE TABLE IF NOT EXISTS {$p('pencairan_akad_payment')} (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            id_pengajuan INTEGER,
            tanggal_cair DATE,
            catatan TEXT NULL,
            total_cair DECIMAL(15,2) DEFAULT 0,
            add_by INTEGER NULL,
            created_at DATETIME NULL
        )");

        $this->db->query("CREATE TABLE IF NOT EXISTS {$p('pencairan_akad_payment_detail')} (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            id_payment INTEGER,
            id_pengajuan_detail INTEGER,
            nominal_cair DECIMAL(15,2) DEFAULT 0,
            created_at DATETIME NULL
        )");
    }

    private function truncateTables(): void
    {
        foreach ($this->tables as $table) {
            $this->db->table($table)->emptyTable();
        }
    }

    private function seedBaseLocation(): void
    {
        $this->db->table('proyek')->insert(['id_proyek' => 1, 'nama_proyek' => 'Grand Harmoni']);
        $this->db->table('cluster')->insert(['id_cluster' => 1, 'id_proyek' => 1, 'nama_cluster' => 'Cluster A']);
        $this->db->table('jalan')->insert(['id_jalan' => 1, 'id_cluster' => 1, 'nama_jalan' => 'Jl. Melati']);
        $this->db->table('list_bank')->insert(['id' => 1, 'bank' => 'BTN']);
        $this->db->table('users')->insert(['id' => 1, 'username' => 'keuangan_tester', 'name' => 'Keuangan Tester']);
        $this->db->table('list_dajam')->insert(['id' => 1, 'nama_jaminan' => 'Retensi IMB/PBG', 'deleted_at' => null]);
    }

    private function seedAkadKavling(int $id, string $noKavling, string $namaKonsumen, float $hargaKprAcc): void
    {
        $this->db->table('konsumen')->insert([
            'id_konsumen'   => $id,
            'nama_konsumen' => $namaKonsumen,
        ]);
        $this->db->table('mkdt')->insert([
            'id_mkdt'       => $id,
            'id_konsumen'   => $id,
            'id_bank'       => 1,
            'bank'          => 'BTN',
            'status_mkdt'   => 'Akad',
            'is_kpr'        => 1,
            'harga_kpr_acc' => $hargaKprAcc,
        ]);
        $this->db->table('kavling')->insert([
            'id_kavling' => $id,
            'id_jalan'   => 1,
            'id_mkdt'    => $id,
            'no_kavling' => $noKavling,
        ]);
    }

    private function injectStubCollaborators(PencairanAkadService $service, ?FinanceLedgerService $ledgerStub = null): void
    {
        if ($ledgerStub === null) {
            $ledgerStub = $this->createMock(FinanceLedgerService::class);
            $ledgerStub->method('recordIncomeFromPencairanAkadPaymentDetail')->willReturn(1);
            $ledgerStub->method('voidByPencairanAkadPaymentDetail')->willReturn(true);
        }

        $historyStub = $this->createMock(HistoryService::class);
        $notifikasiStub = $this->createMock(NotifikasiService::class);

        $setProp = static function (object $target, string $name, object $value): void {
            $prop = new ReflectionProperty(PencairanAkadService::class, $name);
            $prop->setAccessible(true);
            $prop->setValue($target, $value);
        };

        $setProp($service, 'ledgerService', $ledgerStub);
        $setProp($service, 'historyService', $historyStub);
        $setProp($service, 'notifikasiService', $notifikasiStub);
    }

    public function testGenerateBatchNumberFormat(): void
    {
        $batchNo = $this->service->generateBatchNumber();
        $expectedPrefix = 'PA-' . date('Ym') . '-';

        $this->assertStringStartsWith($expectedPrefix, $batchNo);
        $this->assertMatchesRegularExpression('/^PA-\d{6}-\d{4}$/', $batchNo);
    }

    public function testStoreBatchPengajuanRejectsEmptyKavlings(): void
    {
        $result = $this->service->storeBatchPengajuan([
            'kavlings' => [],
            'tanggal_pengajuan' => '2026-10-14',
        ], null, 1);

        $this->assertFalse($result['success']);
        $this->assertSame('Pilih minimal satu kavling untuk diajukan', $result['message']);
    }

    public function testStoreBatchPengajuanRejectsMissingTanggalPengajuan(): void
    {
        $result = $this->service->storeBatchPengajuan([
            'kavlings' => [
                ['id_kavling' => 1, 'id_mkdt' => 1, 'items' => [1]],
            ],
            'tanggal_pengajuan' => '',
        ], null, 1);

        $this->assertFalse($result['success']);
        $this->assertSame('Tanggal pengajuan harus diisi', $result['message']);
    }

    public function testCairkanBatchNonExistentBatch(): void
    {
        $result = $this->service->cairkanBatch([
            'id_batch' => 999999,
            'mode' => 'all',
            'tanggal_cair' => '2026-10-14',
            'cara_bayar' => 'transfer',
            'id_rekening' => 1,
        ], 1);

        $this->assertFalse($result['success']);
        $this->assertSame('Batch pengajuan tidak ditemukan', $result['message']);
    }

    public function testVoidBatchNonExistentBatch(): void
    {
        $result = $this->service->voidBatch(999999, 'Alasan test', 1);

        $this->assertFalse($result['success']);
        $this->assertSame('Batch pengajuan tidak ditemukan', $result['message']);
    }

    public function testGetEligibleBatchKavlingIsReadOnlyAndReturnsNeedsSetupWhenUnconfigured(): void
    {
        $this->seedBaseLocation();
        $this->seedAkadKavling(1, 'A-01', 'Andi Wijaya', 150000000);
        $this->seedAkadKavling(2, 'A-02', 'Siti Rahma', 200000000);

        // Kavling 2 sudah punya plan tetapi belum punya item sama sekali
        $this->db->table('pencairan_akad_plan')->insert([
            'id'               => 10,
            'id_mkdt'          => 2,
            'id_kavling'       => 2,
            'harga_kpr_acc'    => 200000000,
            'total_retensi'    => 0,
            'total_hasil_akad' => 200000000,
            'status'           => 'draft',
        ]);

        $planCountBefore = $this->db->table('pencairan_akad_plan')->countAllResults();
        $itemCountBefore = $this->db->table('pencairan_akad_item')->countAllResults();

        $res = $this->service->getEligibleBatchKavling([], 1);

        $this->assertTrue($res['success']);
        $this->assertSame([], $res['kavlings']);
        $this->assertCount(2, $res['needs_setup_kavlings']);
        $this->assertSame(0.0, $res['grand_total_available']);
        $this->assertSame(2, $res['total_needs_setup']);
        $this->assertMatchesRegularExpression('/^PA-\d{6}-\d{4}$/', $res['suggested_nomor_batch']);
        $this->assertSame($res['suggested_nomor_batch'], $res['nomor_pengajuan']);

        foreach ($res['needs_setup_kavlings'] as $ns) {
            $this->assertTrue($ns['needs_setup']);
            $this->assertSame('Belum atur Retensi / Termin di Kelola Hasil Akad', $ns['setup_message']);
        }

        // Pastikan TIDAK ADA INSERT ke pencairan_akad_plan maupun pencairan_akad_item
        $this->assertSame($planCountBefore, $this->db->table('pencairan_akad_plan')->countAllResults());
        $this->assertSame($itemCountBefore, $this->db->table('pencairan_akad_item')->countAllResults());
    }

    public function testGetEligibleBatchKavlingSeparatesReadyAndNeedsSetupKavlingsWithoutDbWrites(): void
    {
        $this->seedBaseLocation();
        $this->seedAkadKavling(1, 'A-01', 'Andi Wijaya', 150000000);
        $this->seedAkadKavling(2, 'A-02', 'Siti Rahma', 200000000);

        // Kavling 1 sudah dikonfigurasi dengan retensi & termin
        $this->db->table('pencairan_akad_plan')->insert([
            'id'               => 11,
            'id_mkdt'          => 1,
            'id_kavling'       => 1,
            'harga_kpr_acc'    => 150000000,
            'total_retensi'    => 30000000,
            'total_hasil_akad' => 120000000,
            'status'           => 'draft',
        ]);
        $this->db->table('pencairan_akad_item')->insert([
            'id'            => 101,
            'id_plan'       => 11,
            'jenis'         => 'tenor',
            'urutan_tenor'  => 1,
            'nominal'       => 120000000,
            'catatan'       => 'Termin 1',
        ]);

        $planCountBefore = $this->db->table('pencairan_akad_plan')->countAllResults();
        $itemCountBefore = $this->db->table('pencairan_akad_item')->countAllResults();

        $res = $this->service->getEligibleBatchKavling([], 1);

        $this->assertTrue($res['success']);
        $this->assertCount(1, $res['kavlings']);
        $this->assertCount(1, $res['needs_setup_kavlings']);
        $this->assertFalse($res['kavlings'][0]['needs_setup']);
        $this->assertSame(120000000.0, $res['kavlings'][0]['total_available']);
        $this->assertSame(120000000.0, $res['grand_total_available']);
        $this->assertSame(120000000.0, $res['total_nominal']);
        $this->assertTrue($res['needs_setup_kavlings'][0]['needs_setup']);
        $this->assertSame(2, $res['needs_setup_kavlings'][0]['id_kavling']);

        // Pastikan tetap 100% read-only
        $this->assertSame($planCountBefore, $this->db->table('pencairan_akad_plan')->countAllResults());
        $this->assertSame($itemCountBefore, $this->db->table('pencairan_akad_item')->countAllResults());
    }

    public function testGetDataIncludesNamaKonsumenNomorBatchAndAccessUrl(): void
    {
        $this->seedBaseLocation();
        $this->seedAkadKavling(1, 'A-01', 'Budi Santoso', 180000000);

        $this->db->table('pencairan_akad_plan')->insert([
            'id'               => 20,
            'id_mkdt'          => 1,
            'id_kavling'       => 1,
            'harga_kpr_acc'    => 180000000,
            'total_retensi'    => 0,
            'total_hasil_akad' => 180000000,
            'status'           => 'diajukan',
        ]);
        $this->db->table('pencairan_akad_item')->insert([
            'id'           => 201,
            'id_plan'      => 20,
            'jenis'        => 'tenor',
            'urutan_tenor' => 1,
            'nominal'      => 180000000,
        ]);
        $this->db->table('pencairan_akad_batch')->insert([
            'id'                => 30,
            'nomor_batch'       => 'PA-202611-0007',
            'tanggal_pengajuan' => '2026-11-28',
            'total_pengajuan'   => 180000000,
            'total_cair'        => 0,
            'status'            => 'active',
        ]);
        $this->db->table('pencairan_akad_pengajuan')->insert([
            'id'                => 40,
            'id_batch'          => 30,
            'id_plan'           => 20,
            'tanggal_pengajuan' => '2026-11-28',
            'lampiran_surat'    => 'uploads/pencairan_akad/20261128/surat_pengajuan.pdf',
            'total_pengajuan'   => 180000000,
            'total_cair'        => 0,
            'status'            => 'active',
            'add_by'            => 1,
            'created_at'        => '2026-11-28 08:00:00',
        ]);
        $this->db->table('pencairan_akad_pengajuan_detail')->insert([
            'id'                => 50,
            'id_pengajuan'      => 40,
            'id_item'           => 201,
            'nominal_pengajuan' => 180000000,
            'nominal_cair'      => 0,
        ]);

        $res = $this->service->getData(1, 1);

        $this->assertTrue($res['success']);
        $this->assertSame('Budi Santoso', $res['nama_konsumen']);
        $this->assertSame('Budi Santoso', $res['mkdt']->nama_konsumen);
        $this->assertSame('Budi Santoso', $res['plan']->nama_konsumen);
        $this->assertCount(1, $res['list_pengajuan']);
        $this->assertSame('PA-202611-0007', $res['list_pengajuan'][0]['nomor_batch']);
        $this->assertNotEmpty($res['list_pengajuan'][0]['access_url']);
        $this->assertNotEmpty($res['list_pengajuan'][0]['download_url']);
        $this->assertStringContainsString('pencairan_akad/40', $res['list_pengajuan'][0]['access_url']);
    }

    public function testCairkanBatchUsesSingleOuterTransactionAndSyncsPlanStatus(): void
    {
        $this->seedBaseLocation();
        $this->seedAkadKavling(1, 'A-01', 'Andi Wijaya', 100000000);
        $this->seedAkadKavling(2, 'A-02', 'Siti Rahma', 80000000);

        $this->db->table('pencairan_akad_plan')->insert([
            'id'               => 1,
            'id_mkdt'          => 1,
            'id_kavling'       => 1,
            'harga_kpr_acc'    => 100000000,
            'total_retensi'    => 0,
            'total_hasil_akad' => 100000000,
            'status'           => 'diajukan',
        ]);
        $this->db->table('pencairan_akad_plan')->insert([
            'id'               => 2,
            'id_mkdt'          => 2,
            'id_kavling'       => 2,
            'harga_kpr_acc'    => 80000000,
            'total_retensi'    => 0,
            'total_hasil_akad' => 80000000,
            'status'           => 'diajukan',
        ]);
        $this->db->table('pencairan_akad_item')->insert([
            'id' => 1, 'id_plan' => 1, 'jenis' => 'tenor', 'urutan_tenor' => 1, 'nominal' => 100000000,
        ]);
        $this->db->table('pencairan_akad_item')->insert([
            'id' => 2, 'id_plan' => 2, 'jenis' => 'tenor', 'urutan_tenor' => 1, 'nominal' => 80000000,
        ]);
        $this->db->table('pencairan_akad_batch')->insert([
            'id' => 1, 'nomor_batch' => 'PA-202611-0001', 'tanggal_pengajuan' => '2026-11-28',
            'total_pengajuan' => 180000000, 'total_cair' => 0, 'status' => 'active',
        ]);
        $this->db->table('pencairan_akad_pengajuan')->insert([
            'id' => 1, 'id_batch' => 1, 'id_plan' => 1, 'tanggal_pengajuan' => '2026-11-28',
            'total_pengajuan' => 100000000, 'total_cair' => 0, 'status' => 'active',
        ]);
        $this->db->table('pencairan_akad_pengajuan')->insert([
            'id' => 2, 'id_batch' => 1, 'id_plan' => 2, 'tanggal_pengajuan' => '2026-11-28',
            'total_pengajuan' => 80000000, 'total_cair' => 0, 'status' => 'active',
        ]);
        $this->db->table('pencairan_akad_pengajuan_detail')->insert([
            'id' => 1, 'id_pengajuan' => 1, 'id_item' => 1, 'nominal_pengajuan' => 100000000, 'nominal_cair' => 0,
        ]);
        $this->db->table('pencairan_akad_pengajuan_detail')->insert([
            'id' => 2, 'id_pengajuan' => 2, 'id_item' => 2, 'nominal_pengajuan' => 80000000, 'nominal_cair' => 0,
        ]);

        // Rekam transDepth di dalam callback ledger saat cairkanBatch berjalan
        $observedTransDepths = [];
        $db = $this->db;
        $ledgerStub = $this->createMock(FinanceLedgerService::class);
        $ledgerStub->method('recordIncomeFromPencairanAkadPaymentDetail')
            ->willReturnCallback(static function () use ($db, &$observedTransDepths): int {
                $depthProp = new ReflectionProperty($db, 'transDepth');
                $depthProp->setAccessible(true);
                $observedTransDepths[] = (int) $depthProp->getValue($db);

                return 1;
            });
        $ledgerStub->method('voidByPencairanAkadPaymentDetail')->willReturn(true);

        $this->injectStubCollaborators($this->service, $ledgerStub);

        // 1. Partial cairkan pada pengajuan #1 sebesar 40jt
        $partialRes = $this->service->cairkanBatch([
            'id_batch'     => 1,
            'mode'         => 'partial',
            'tanggal_cair' => '2026-11-28',
            'details'      => [
                1 => ['nominal_cair' => '40,000,000'],
            ],
        ], 1);

        $this->assertTrue($partialRes['success'], $partialRes['message'] ?? '');
        $this->assertSame([1], $observedTransDepths, 'cairkanBatch tidak boleh membuka nested transaction (transDepth harus 1)');
        $this->assertSame('partial', $this->db->table('pencairan_akad_plan')->where('id', 1)->get()->getRow()->status);
        $this->assertSame('diajukan', $this->db->table('pencairan_akad_plan')->where('id', 2)->get()->getRow()->status);
        $this->assertSame('partial', $this->db->table('pencairan_akad_batch')->where('id', 1)->get()->getRow()->status);

        // 2. Cairkan seluruh sisa (mode all)
        $observedTransDepths = [];
        $allRes = $this->service->cairkanBatch([
            'id_batch'     => 1,
            'mode'         => 'all',
            'tanggal_cair' => '2026-11-29',
        ], 1);

        $this->assertTrue($allRes['success'], $allRes['message'] ?? '');
        $this->assertSame([1, 1], $observedTransDepths, 'Semua iterasi cairkanCore dalam cairkanBatch harus pada transDepth 1');
        $this->assertSame('paid', $this->db->table('pencairan_akad_plan')->where('id', 1)->get()->getRow()->status);
        $this->assertSame('paid', $this->db->table('pencairan_akad_plan')->where('id', 2)->get()->getRow()->status);
        $this->assertSame('paid', $this->db->table('pencairan_akad_batch')->where('id', 1)->get()->getRow()->status);

        // 3. Void payment terakhir untuk pengajuan #1 -> plan #1 turun ke partial
        $lastPayment = $this->db->table('pencairan_akad_payment')
            ->where('id_pengajuan', 1)
            ->orderBy('id', 'DESC')
            ->get()
            ->getRow();
        $voidPayRes = $this->service->voidPayment((int) $lastPayment->id, 'Koreksi transfer', 1);

        $this->assertTrue($voidPayRes['success'], $voidPayRes['message'] ?? '');
        $this->assertSame('partial', $this->db->table('pencairan_akad_plan')->where('id', 1)->get()->getRow()->status);
    }

    public function testCairkanBatchRollsBackAtomicallyOnMidBatchFailure(): void
    {
        $this->seedBaseLocation();
        $this->seedAkadKavling(1, 'A-01', 'Andi Wijaya', 100000000);
        $this->seedAkadKavling(2, 'A-02', 'Siti Rahma', 80000000);

        $this->db->table('pencairan_akad_plan')->insert([
            'id' => 1, 'id_mkdt' => 1, 'id_kavling' => 1, 'harga_kpr_acc' => 100000000,
            'total_retensi' => 0, 'total_hasil_akad' => 100000000, 'status' => 'diajukan',
        ]);
        $this->db->table('pencairan_akad_plan')->insert([
            'id' => 2, 'id_mkdt' => 2, 'id_kavling' => 2, 'harga_kpr_acc' => 80000000,
            'total_retensi' => 0, 'total_hasil_akad' => 80000000, 'status' => 'diajukan',
        ]);
        $this->db->table('pencairan_akad_item')->insert([
            'id' => 1, 'id_plan' => 1, 'jenis' => 'tenor', 'urutan_tenor' => 1, 'nominal' => 100000000,
        ]);
        $this->db->table('pencairan_akad_item')->insert([
            'id' => 2, 'id_plan' => 2, 'jenis' => 'tenor', 'urutan_tenor' => 1, 'nominal' => 80000000,
        ]);
        $this->db->table('pencairan_akad_batch')->insert([
            'id' => 1, 'nomor_batch' => 'PA-202611-0002', 'tanggal_pengajuan' => '2026-11-28',
            'total_pengajuan' => 180000000, 'total_cair' => 0, 'status' => 'active',
        ]);
        $this->db->table('pencairan_akad_pengajuan')->insert([
            'id' => 1, 'id_batch' => 1, 'id_plan' => 1, 'tanggal_pengajuan' => '2026-11-28',
            'total_pengajuan' => 100000000, 'total_cair' => 0, 'status' => 'active',
        ]);
        $this->db->table('pencairan_akad_pengajuan')->insert([
            'id' => 2, 'id_batch' => 1, 'id_plan' => 2, 'tanggal_pengajuan' => '2026-11-28',
            'total_pengajuan' => 80000000, 'total_cair' => 0, 'status' => 'active',
        ]);
        $this->db->table('pencairan_akad_pengajuan_detail')->insert([
            'id' => 1, 'id_pengajuan' => 1, 'id_item' => 1, 'nominal_pengajuan' => 100000000, 'nominal_cair' => 0,
        ]);
        $this->db->table('pencairan_akad_pengajuan_detail')->insert([
            'id' => 2, 'id_pengajuan' => 2, 'id_item' => 2, 'nominal_pengajuan' => 80000000, 'nominal_cair' => 0,
        ]);

        $callCount = 0;
        $ledgerStub = $this->createMock(FinanceLedgerService::class);
        $ledgerStub->method('recordIncomeFromPencairanAkadPaymentDetail')
            ->willReturnCallback(static function () use (&$callCount): int {
                $callCount++;
                if ($callCount === 2) {
                    throw new \RuntimeException('Simulasi gagal ledger di kavling ke-2');
                }

                return $callCount;
            });

        $this->injectStubCollaborators($this->service, $ledgerStub);

        $res = $this->service->cairkanBatch([
            'id_batch'     => 1,
            'mode'         => 'all',
            'tanggal_cair' => '2026-11-28',
        ], 1);

        $this->assertFalse($res['success']);
        $this->assertStringContainsString('Simulasi gagal ledger di kavling ke-2', $res['message']);
        // Pastikan pengajuan #1 ikut ter-rollback secara atomik
        $this->assertSame(0, $this->db->table('pencairan_akad_payment')->countAllResults());
        $this->assertSame(0.0, (float) $this->db->table('pencairan_akad_pengajuan')->where('id', 1)->get()->getRow()->total_cair);
        $this->assertSame('diajukan', $this->db->table('pencairan_akad_plan')->where('id', 1)->get()->getRow()->status);
        $this->assertSame('active', $this->db->table('pencairan_akad_batch')->where('id', 1)->get()->getRow()->status);
    }

    public function testVoidBatchUsesSingleOuterTransactionAndRevertsPlanStatusToDraft(): void
    {
        $this->seedBaseLocation();
        $this->seedAkadKavling(1, 'A-01', 'Andi Wijaya', 100000000);
        $this->seedAkadKavling(2, 'A-02', 'Siti Rahma', 80000000);

        $this->db->table('pencairan_akad_plan')->insert([
            'id' => 1, 'id_mkdt' => 1, 'id_kavling' => 1, 'harga_kpr_acc' => 100000000,
            'total_retensi' => 0, 'total_hasil_akad' => 100000000, 'status' => 'diajukan',
        ]);
        $this->db->table('pencairan_akad_plan')->insert([
            'id' => 2, 'id_mkdt' => 2, 'id_kavling' => 2, 'harga_kpr_acc' => 80000000,
            'total_retensi' => 0, 'total_hasil_akad' => 80000000, 'status' => 'diajukan',
        ]);
        $this->db->table('pencairan_akad_batch')->insert([
            'id' => 1, 'nomor_batch' => 'PA-202611-0003', 'tanggal_pengajuan' => '2026-11-28',
            'total_pengajuan' => 180000000, 'total_cair' => 0, 'status' => 'active',
        ]);
        $this->db->table('pencairan_akad_pengajuan')->insert([
            'id' => 1, 'id_batch' => 1, 'id_plan' => 1, 'tanggal_pengajuan' => '2026-11-28',
            'total_pengajuan' => 100000000, 'total_cair' => 0, 'status' => 'active',
        ]);
        $this->db->table('pencairan_akad_pengajuan')->insert([
            'id' => 2, 'id_batch' => 1, 'id_plan' => 2, 'tanggal_pengajuan' => '2026-11-28',
            'total_pengajuan' => 80000000, 'total_cair' => 0, 'status' => 'active',
        ]);

        $observedTransDepths = [];
        $db = $this->db;
        $historyStub = $this->createMock(HistoryService::class);
        $historyStub->method('log')
            ->willReturnCallback(static function () use ($db, &$observedTransDepths): bool {
                $depthProp = new ReflectionProperty($db, 'transDepth');
                $depthProp->setAccessible(true);
                $observedTransDepths[] = (int) $depthProp->getValue($db);

                return true;
            });

        $this->injectStubCollaborators($this->service);
        $histProp = new ReflectionProperty(PencairanAkadService::class, 'historyService');
        $histProp->setAccessible(true);
        $histProp->setValue($this->service, $historyStub);

        $res = $this->service->voidBatch(1, 'Salah pilih kavling', 1);

        $this->assertTrue($res['success'], $res['message'] ?? '');
        $this->assertSame([1, 1, 1], $observedTransDepths, 'voidBatch dan seluruh voidCore harus berjalan dalam 1 outer transaction (transDepth = 1)');
        $this->assertSame('void', $this->db->table('pencairan_akad_batch')->where('id', 1)->get()->getRow()->status);
        $this->assertSame('void', $this->db->table('pencairan_akad_pengajuan')->where('id', 1)->get()->getRow()->status);
        $this->assertSame('void', $this->db->table('pencairan_akad_pengajuan')->where('id', 2)->get()->getRow()->status);
        $this->assertSame('draft', $this->db->table('pencairan_akad_plan')->where('id', 1)->get()->getRow()->status);
        $this->assertSame('draft', $this->db->table('pencairan_akad_plan')->where('id', 2)->get()->getRow()->status);
    }
}
