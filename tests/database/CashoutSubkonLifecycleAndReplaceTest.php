<?php

use App\Models\CashoutSubkonDetailModel;
use App\Models\CashoutSubkonModel;
use App\Repositories\AuditTrail\HistoryRepository;
use App\Repositories\Keuangan\Cashout\CashoutSubkonRepo;
use App\Repositories\Keuangan\CashoutSourceRepository;
use App\Repositories\Siteplan\SiteplanRepository;
use App\Repositories\Siteplan\SiteplanUrgentRepository;
use App\Repositories\Transaksi\KavlingRepository;
use App\Services\AuditTrail\HistoryService;
use App\Services\Keuangan\Cashout\CashoutSubkonService;
use App\Services\Notifikasi\NotifikasiService;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;

final class CashoutSubkonLifecycleAndReplaceTest extends CIUnitTestCase
{
    private BaseConnection $testDb;
    private CashoutSourceRepository $sourceRepo;
    private CashoutSubkonRepo $repo;
    private KavlingRepository $kavlingRepo;
    private SiteplanRepository $siteplanRepo;
    private SiteplanUrgentRepository $urgentRepo;
    private CashoutSubkonService $service;

    /** @var array<int, array{targets: array, message: string, actor: int, kavling: mixed}> */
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

        $this->sourceRepo   = new CashoutSourceRepository($this->testDb);
        $historyService     = new HistoryService(new HistoryRepository($this->testDb));
        $this->repo         = new CashoutSubkonRepo($this->testDb, $historyService, $this->sourceRepo);
        $this->kavlingRepo  = new KavlingRepository($this->testDb);
        $this->siteplanRepo = new SiteplanRepository($this->testDb);
        $this->urgentRepo   = new SiteplanUrgentRepository($this->testDb);

        $notifMock = $this->createMock(NotifikasiService::class);
        $notifMock->method('tambah_notif')
            ->willReturnCallback(function ($target, $notif, $addBy, $idKavling) {
                $this->sentNotifications[] = [
                    'targets' => (array) $target,
                    'message' => (string) $notif,
                    'actor'   => (int) $addBy,
                    'kavling' => $idKavling,
                ];

                return count($this->sentNotifications);
            });

        $this->service = new CashoutSubkonService(
            $notifMock,
            $this->repo,
            $this->kavlingRepo,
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
        $this->testDb->query('CREATE TABLE finance_ledger (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            direction TEXT,
            source_type TEXT,
            source_id INTEGER,
            source_detail_id INTEGER,
            id_mkdt INTEGER,
            id_kavling INTEGER,
            nominal REAL,
            tanggal_transaksi TEXT,
            label TEXT,
            keterangan TEXT,
            status TEXT DEFAULT "active",
            is_deleted INTEGER DEFAULT 0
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
        $this->testDb->table('proyek')->insert([
            'id_proyek' => 10,
            'nama_proyek' => 'Proyek Alpha',
            'deleted_at' => null,
        ]);
        $this->testDb->table('cluster')->insert([
            'id_cluster' => 1,
            'id_proyek' => 10,
            'nama_cluster' => 'Cluster A',
            'deleted_at' => null,
        ]);
        $this->testDb->table('jalan')->insert([
            'id_jalan' => 1,
            'id_cluster' => 1,
            'nama_jalan' => 'Blok A',
            'deleted_at' => null,
        ]);
        $this->testDb->table('tipe')->insert([
            'id_tipe' => 1,
            'tipe_rumah' => 'Type 45',
            'lb' => 45,
            'lt' => 90,
        ]);
        $this->testDb->table('kavling')->insertBatch([
            ['id_kavling' => 101, 'id_jalan' => 1, 'no_kavling' => '1', 'id_mkdt' => null, 'id_tipe' => 1, 'tipe_manual' => null],
            ['id_kavling' => 102, 'id_jalan' => 1, 'no_kavling' => '2', 'id_mkdt' => null, 'id_tipe' => 1, 'tipe_manual' => null],
            ['id_kavling' => 103, 'id_jalan' => 1, 'no_kavling' => '3', 'id_mkdt' => null, 'id_tipe' => 1, 'tipe_manual' => null],
        ]);
        $this->testDb->table('users')->insert([
            'id' => 9,
            'username' => 'keuangan_tester',
            'name' => 'Keuangan Tester',
        ]);
    }

    private function createSpk(array $overrides = []): array
    {
        $payload = array_merge([
            'nama_subkon' => 'CV Bangun Awal',
            'hp1_subkon' => '08123456789',
            'alamat_subkon' => 'Jl. Raya Proyek No 1',
            'id_kavling' => [101, 102],
            'nomor_surat' => 'SPK/2026/11/100',
            'tanggal_surat' => '2026-11-01',
            'keterangan_cashout_subkon' => 'Pembangunan 2 unit awal',
            'total_nominal' => '15,000,000',
            'id_cashout_subkon_detail' => ['', '', ''],
            'berita_acara' => ['Pondasi 30%', 'Struktur 40%', 'Finishing 30%'],
            'persentase' => ['30', '40', '30'],
            'nominal' => ['4,500,000', '6,000,000', '4,500,000'],
        ], $overrides);

        return $this->service->saveCashoutSubkon($payload, false);
    }

    public function testCloseContractWithZeroPaymentBecomesVoidAndUnlocksKavlings(): void
    {
        $saved = $this->createSpk();
        $this->assertSame('success', $saved['status']);
        $contractId = (int) $saved['id_cashout_subkon'];

        // Sebelum ditutup: kavling 101 & 102 terikat SPK aktif di KavlingRepository::getKavlingList()
        $listBefore = $this->kavlingRepo->getKavlingList(10, '', null, 1);
        $byIdBefore = [];
        foreach ($listBefore as $row) {
            $byIdBefore[(int) $row->id_kavling] = $row->id_cashout_subkon;
        }
        $this->assertSame($contractId, (int) $byIdBefore[101]);
        $this->assertSame($contractId, (int) $byIdBefore[102]);
        $this->assertNull($byIdBefore[103]);

        // Tolak alasan kosong
        $emptyReason = $this->service->closeContract($contractId, '   ', 9);
        $this->assertSame('error', $emptyReason['status']);

        // Tutup kontrak dengan 0 pembayaran -> STATUS_VOID (3)
        $this->sentNotifications = [];
        $res = $this->service->closeContract($contractId, 'Subkon mengundurkan diri sebelum mulai kerja', 9);
        $this->assertSame('success', $res['status']);
        $data = $res['data'];

        $this->assertSame($contractId, $data['id_cashout_subkon']);
        $this->assertSame(CashoutSubkonModel::STATUS_VOID, $data['status']);
        $this->assertSame(15000000.0, $data['total_kontrak_awal']);
        $this->assertSame(0.0, $data['total_terbayar']);
        $this->assertSame(15000000.0, $data['total_dibatalkan']);
        $this->assertSame(0, $data['jumlah_termin_lunas']);
        $this->assertSame(0, $data['jumlah_termin_parsial']);
        $this->assertSame(3, $data['jumlah_termin_void']);
        $this->assertSame([101, 102], $data['kavling_ids_released']);

        // Pastikan kontrak di DB berstatus VOID dan metadata closed tersimpan
        $contract = $this->repo->getCashoutSubkonByID($contractId);
        $this->assertSame(CashoutSubkonModel::STATUS_VOID, (int) $contract['status']);
        $this->assertSame('Subkon mengundurkan diri sebelum mulai kerja', $contract['closed_reason']);
        $this->assertSame(9, (int) $contract['closed_by']);
        $this->assertNotEmpty($contract['closed_at']);

        // Seluruh termin menjadi STATUS_VOID (5)
        $details = $this->repo->getDetailByCashoutSubkonID($contractId);
        $this->assertCount(3, $details);
        foreach ($details as $d) {
            $this->assertSame(CashoutSubkonDetailModel::STATUS_VOID, (int) $d['status']);
            $this->assertSame(0, (int) $d['is_paid']);
            $this->assertStringContainsString('Dibatalkan saat penutupan kontrak', (string) $d['keterangan']);
        }

        // Kavling 101 & 102 otomatis bebas di KavlingRepository & konflik aktif kosong!
        $this->assertSame([], $this->repo->findActiveContractConflictsByKavlings([101, 102]));
        $listAfter = $this->kavlingRepo->getKavlingList(10, '', null, 1);
        $this->assertCount(3, $listAfter);
        foreach ($listAfter as $row) {
            $this->assertNull($row->id_cashout_subkon);
        }

        // Notifikasi terkirim ke Keuangan [3] & Produksi [7] dengan actor 9
        $this->assertNotEmpty($this->sentNotifications);
        $this->assertSame([3, 7], $this->sentNotifications[0]['targets']);
        $this->assertSame(9, $this->sentNotifications[0]['actor']);

        // Menutup kontrak yang sudah Void harus ditolak
        $secondClose = $this->service->closeContract($contractId, 'Tutup ulang', 9);
        $this->assertSame('error', $secondClose['status']);
    }

    public function testCloseContractWithPaidTermin1BecomesPartialComplete(): void
    {
        $saved = $this->createSpk();
        $contractId = (int) $saved['id_cashout_subkon'];
        $details = $this->repo->getDetailByCashoutSubkonID($contractId);
        $id1 = (int) $details[0]['id_cashout_subkon_detail'];
        $id2 = (int) $details[1]['id_cashout_subkon_detail'];
        $id3 = (int) $details[2]['id_cashout_subkon_detail'];

        // Termin 1 sudah lunas (status 4, is_paid = 1)
        $this->repo->updateDetail($id1, [
            'status' => CashoutSubkonDetailModel::STATUS_DIBAYAR,
            'is_paid' => 1,
            'paid_by' => 9,
            'paid_at' => '2026-11-10 10:00:00',
        ]);

        $res = $this->service->closeContract($contractId, 'Subkon wanprestasi setelah pondasi selesai', 9);
        $this->assertSame('success', $res['status']);
        $data = $res['data'];

        $this->assertSame(CashoutSubkonModel::STATUS_SELESAI_SEBAGIAN, $data['status']);
        $this->assertSame(4500000.0, $data['total_terbayar']);
        $this->assertSame(10500000.0, $data['total_dibatalkan']);
        $this->assertSame(1, $data['jumlah_termin_lunas']);
        $this->assertSame(0, $data['jumlah_termin_parsial']);
        $this->assertSame(2, $data['jumlah_termin_void']);

        // Termin 1 tetap utuh status 4 & is_paid = 1; Termin 2 & 3 jadi status 5 (Void)
        $d1 = $this->repo->getDetailByID($id1);
        $d2 = $this->repo->getDetailByID($id2);
        $d3 = $this->repo->getDetailByID($id3);
        $this->assertSame(CashoutSubkonDetailModel::STATUS_DIBAYAR, (int) $d1['status']);
        $this->assertSame(1, (int) $d1['is_paid']);
        $this->assertSame(4500000.0, (float) $d1['nominal']);
        $this->assertSame(CashoutSubkonDetailModel::STATUS_VOID, (int) $d2['status']);
        $this->assertSame(CashoutSubkonDetailModel::STATUS_VOID, (int) $d3['status']);

        // Jika semua termin memang sudah lunas penuh -> tolak closeContract
        $savedAllPaid = $this->createSpk([
            'id_kavling' => [103],
            'nomor_surat' => 'SPK/2026/11/101',
            'total_nominal' => '5,000,000',
            'id_cashout_subkon_detail' => [''],
            'berita_acara' => ['Lunas 100%'],
            'persentase' => ['100'],
            'nominal' => ['5,000,000'],
        ]);
        $allPaidId = (int) $savedAllPaid['id_cashout_subkon'];
        $allPaidDetail = $this->repo->getDetailByCashoutSubkonID($allPaidId)[0];
        $this->repo->updateDetail((int) $allPaidDetail['id_cashout_subkon_detail'], [
            'status' => CashoutSubkonDetailModel::STATUS_DIBAYAR,
            'is_paid' => 1,
        ]);

        $rejectAllPaid = $this->service->closeContract($allPaidId, 'Coba tutup', 9);
        $this->assertSame('error', $rejectAllPaid['status']);
        $this->assertStringContainsString('Seluruh termin kontrak sudah lunas', $rejectAllPaid['message']);
    }

    public function testCloseContractAdjustsPartiallyCoveredTerminViaCashoutSource(): void
    {
        $saved = $this->createSpk();
        $contractId = (int) $saved['id_cashout_subkon'];
        $details = $this->repo->getDetailByCashoutSubkonID($contractId);
        $id1 = (int) $details[0]['id_cashout_subkon_detail'];
        $id2 = (int) $details[1]['id_cashout_subkon_detail']; // nominal 6.000.000
        $id3 = (int) $details[2]['id_cashout_subkon_detail']; // nominal 4.500.000

        // Termin 1 lunas 4.500.000
        $this->repo->updateDetail($id1, [
            'status' => CashoutSubkonDetailModel::STATUS_DIBAYAR,
            'is_paid' => 1,
        ]);

        // Termin 2 sudah terbayar parsial Rp 2.500.000 via Cashout V2 aktif (status = 3, is_paid = 0)
        $this->repo->updateDetail($id2, [
            'status' => CashoutSubkonDetailModel::STATUS_PENGAJUAN_DIREKSI,
            'is_paid' => 0,
        ]);
        $this->testDb->table('cashout')->insert([
            'id' => 701,
            'id_kavling' => 101,
            'id_item_cashout' => 16,
            'nominal' => 2500000,
            'tanggal_bayar' => '2026-11-15',
            'no_voucher' => 'CO/2026/11/0701',
            'id_proyek' => 10,
            'total' => 2500000,
            'status' => 'paid',
            'is_deleted' => 0,
        ]);
        $this->sourceRepo->insertLinks(701, [[
            'source_type' => 'cashout_subkon_detail',
            'source_id' => $id2,
            'nominal_covered' => 2500000,
            'nominal_snapshot' => 6000000,
        ]], 9);

        $res = $this->service->closeContract($contractId, 'Pekerjaan struktur berhenti di tengah jalan', 9);
        $this->assertSame('success', $res['status']);
        $data = $res['data'];

        $this->assertSame(CashoutSubkonModel::STATUS_SELESAI_SEBAGIAN, $data['status']);
        $this->assertSame(7000000.0, $data['total_terbayar']);   // 4.5jt + 2.5jt
        $this->assertSame(8000000.0, $data['total_dibatalkan']); // 3.5jt sisa T2 + 4.5jt T3
        $this->assertSame(1, $data['jumlah_termin_lunas']);
        $this->assertSame(1, $data['jumlah_termin_parsial']);
        $this->assertSame(1, $data['jumlah_termin_void']);

        // Termin 2 otomatis disesuaikan menjadi nominal 2.500.000, status 4, is_paid = 1
        $d2 = $this->repo->getDetailByID($id2);
        $this->assertSame(2500000.0, (float) $d2['nominal']);
        $this->assertSame(CashoutSubkonDetailModel::STATUS_DIBAYAR, (int) $d2['status']);
        $this->assertSame(1, (int) $d2['is_paid']);
        $this->assertStringContainsString('Ditutup parsial', (string) $d2['keterangan']);

        // Alokasi kavling Termin 2 juga disesuaikan proporsional ke total 2.500.000 (1.250.000 per kavling)
        $allocs2 = $this->repo->getAllocationsByDetailID($id2);
        $this->assertCount(2, $allocs2);
        $this->assertSame(2500000.0, array_sum(array_map(static fn ($a) => (float) $a['nominal'], $allocs2)));

        // Termin 3 menjadi STATUS_VOID (5)
        $d3 = $this->repo->getDetailByID($id3);
        $this->assertSame(CashoutSubkonDetailModel::STATUS_VOID, (int) $d3['status']);
    }

    public function testReplaceSubkonAtomicAndGetCashoutSubkonMultiContractHistory(): void
    {
        $saved = $this->createSpk([
            'id_kavling' => [101],
            'nomor_surat' => 'SPK/OLD/001',
        ]);
        $oldId = (int) $saved['id_cashout_subkon'];
        $oldDetails = $this->repo->getDetailByCashoutSubkonID($oldId);

        // Tandai Termin 1 kontrak lama sudah dibayar
        $this->repo->updateDetail((int) $oldDetails[0]['id_cashout_subkon_detail'], [
            'status' => CashoutSubkonDetailModel::STATUS_DIBAYAR,
            'is_paid' => 1,
        ]);

        // Ganti Subkon Atomik pada kavling yang sama (101)
        $replaceRes = $this->service->replaceSubkon($oldId, [
            'alasan' => 'Subkon lama tidak sanggup melanjutkan finishing',
            'nama_subkon' => 'PT Pengganti Andal',
            'hp1_subkon' => '08999999999',
            'alamat_subkon' => 'Jl. Pengganti No 9',
            'nomor_surat' => 'SPK/NEW/002',
            'tanggal_surat' => '2026-11-20',
            'keterangan_cashout_subkon' => 'Lanjutan pekerjaan dari SPK/OLD/001',
            'total_nominal' => '11,000,000',
            'berita_acara' => ['Lanjutan Struktur 50%', 'Finishing & Serah Terima 50%'],
            'persentase' => ['50', '50'],
            'nominal' => ['5,500,000', '5,500,000'],
        ], 9);

        $this->assertSame('success', $replaceRes['status']);
        $oldSummary = $replaceRes['data']['old_contract'];
        $newSummary = $replaceRes['data']['new_contract'];
        $newId = (int) $newSummary['id_cashout_subkon'];

        $this->assertSame(CashoutSubkonModel::STATUS_SELESAI_SEBAGIAN, $oldSummary['status']);
        $this->assertGreaterThan($oldId, $newId);
        $this->assertSame($oldId, $newSummary['replaced_from_id']);
        $this->assertSame('SPK/NEW/002', $newSummary['nomor_surat']);
        $this->assertSame(11000000.0, $newSummary['total_nominal']);
        $this->assertSame([101], $newSummary['id_kavling']);

        // getCashoutSubkon([101]) TIDAK error meski kavling 101 punya 2 kontrak;
        // otomatis memprioritaskan kontrak baru yang aktif & menampilkan related_contracts (2 kontrak) + replaced_from!
        $fetched = $this->service->getCashoutSubkon([101]);
        $this->assertSame('success', $fetched['status']);
        $this->assertSame($newId, (int) $fetched['cashout_subkon']['id_cashout_subkon']);
        $this->assertCount(2, $fetched['related_contracts']);
        $this->assertNotNull($fetched['replaced_from']);
        $this->assertSame($oldId, $fetched['replaced_from']['id_cashout_subkon']);
        $this->assertSame('SPK/OLD/001', $fetched['replaced_from']['nomor_surat']);
        $this->assertNull($fetched['replaced_by']);

        // Memanggil kontrak lama langsung via id_cashout_subkon menampilkan replaced_by mengarah ke kontrak baru
        $fetchedOld = $this->service->getCashoutSubkon([], $oldId);
        $this->assertSame('success', $fetchedOld['status']);
        $this->assertNotNull($fetchedOld['replaced_by']);
        $this->assertSame($newId, $fetchedOld['replaced_by']['id_cashout_subkon']);
        $this->assertSame('SPK/NEW/002', $fetchedOld['replaced_by']['nomor_surat']);

        // KavlingRepository::getKavlingList() tetap 3 baris tanpa duplikasi, dan kavling 101 menunjuk ke $newId
        $kavlingList = $this->kavlingRepo->getKavlingList(10, '', null, 1);
        $this->assertCount(3, $kavlingList);
        $map = [];
        foreach ($kavlingList as $k) {
            $map[(int) $k->id_kavling] = $k->id_cashout_subkon;
        }
        $this->assertSame($newId, (int) $map[101]);

        // DataTablesRaw juga mengekspos replaced_from & replaced_by
        $rawTable = $this->service->getDataTablesRaw(['id_proyek' => 10]);
        $itemsById = [];
        foreach ($rawTable['items'] as $item) {
            $itemsById[(int) $item['id_cashout_subkon']] = $item;
        }
        $this->assertSame($oldId, $itemsById[$newId]['replaced_from_id']);
        $this->assertSame('SPK/OLD/001', $itemsById[$newId]['replaced_from']['nomor_surat']);
        $this->assertSame($newId, $itemsById[$oldId]['replaced_by']['id_cashout_subkon']);
    }

    public function testRejectCreatingSecondActiveSpkOnLockedKavling(): void
    {
        $first = $this->createSpk([
            'id_kavling' => [101],
            'nomor_surat' => 'SPK/ACTIVE/001',
        ]);
        $this->assertSame('success', $first['status']);

        // Coba buat SPK kedua untuk kavling 101 yang masih Berjalan (status = 0) -> HARUS DITOLAK
        $duplicate = $this->createSpk([
            'id_kavling' => [101, 103],
            'nomor_surat' => 'SPK/ACTIVE/002',
        ]);
        $this->assertSame('error', $duplicate['status']);
        $this->assertStringContainsString('masih terikat pada SPK Subkon aktif', $duplicate['message']);
        $this->assertStringContainsString('SPK/ACTIVE/001', $duplicate['message']);

        // Setelah SPK pertama di-void -> membuat SPK baru untuk kavling 101 HARUS DIIZINKAN
        $closed = $this->service->closeContract((int) $first['id_cashout_subkon'], 'Batal SPK awal', 9);
        $this->assertSame('success', $closed['status']);

        $afterVoid = $this->createSpk([
            'id_kavling' => [101],
            'nomor_surat' => 'SPK/ACTIVE/003',
        ]);
        $this->assertSame('success', $afterVoid['status']);

        // Uji juga error >1 SPK aktif saat memanggil getCashoutSubkon([101, 103]) dengan 2 kontrak aktif berbeda
        $otherActive = $this->createSpk([
            'id_kavling' => [103],
            'nomor_surat' => 'SPK/ACTIVE/004',
        ]);
        $this->assertSame('success', $otherActive['status']);

        $multiActiveErr = $this->service->getCashoutSubkon([101, 103]);
        $this->assertSame('error', $multiActiveErr['status']);
        $this->assertSame('Tidak bisa memanggil SPK Subkon lebih dari 1 SPK aktif', $multiActiveErr['message']);
    }

    public function testSiteplanDebtAndUrgentExcludeClosedVoidContractsAndVoidTermins(): void
    {
        $limitDate = date('Y-m-d', strtotime('+7 days'));
        $dueDate = date('Y-m-d', strtotime('-1 day'));

        // Kontrak 1: Berjalan (status 0) pada kavling 101, punya 1 termin Kontrabon (status 1) & 1 termin Void (status 5)
        $c1 = $this->createSpk([
            'id_kavling' => [101],
            'nomor_surat' => 'SPK/DEBT/ACTIVE',
            'total_nominal' => '10,000,000',
            'id_cashout_subkon_detail' => ['', ''],
            'berita_acara' => ['Aktif T1', 'Void T2'],
            'persentase' => ['40', '60'],
            'nominal' => ['4,000,000', '6,000,000'],
        ]);
        $c1Id = (int) $c1['id_cashout_subkon'];
        $c1Details = $this->repo->getDetailByCashoutSubkonID($c1Id);
        $this->repo->updateDetail((int) $c1Details[0]['id_cashout_subkon_detail'], [
            'status' => CashoutSubkonDetailModel::STATUS_KONTRABON,
            'tanggal_jatuh_tempo' => $dueDate,
        ]);
        $this->repo->updateDetail((int) $c1Details[1]['id_cashout_subkon_detail'], [
            'status' => CashoutSubkonDetailModel::STATUS_VOID,
            'tanggal_jatuh_tempo' => $dueDate,
        ]);

        // Kontrak 2: Selesai Sebagian (status 2) pada kavling 101 dengan termin status 2 (simulasi data historis)
        $this->testDb->table('cashout_subkon')->insert([
            'id_cashout_subkon' => 902,
            'id_subkon' => 1,
            'total_nominal' => 5000000,
            'nomor_surat' => 'SPK/DEBT/PARTIAL',
            'tanggal_surat' => '2026-10-01',
            'status' => CashoutSubkonModel::STATUS_SELESAI_SEBAGIAN,
        ]);
        $this->testDb->table('cashout_subkon_kavling')->insert([
            'id_cashout_subkon' => 902,
            'id_kavling' => 101,
        ]);
        $this->testDb->table('cashout_subkon_detail')->insert([
            'id_cashout_subkon_detail' => 9021,
            'id_cashout_subkon' => 902,
            'berita_acara' => 'Sisa Partial',
            'persentase' => 100,
            'nominal' => 5000000,
            'tanggal_jatuh_tempo' => $dueDate,
            'status' => CashoutSubkonDetailModel::STATUS_SPP,
            'is_paid' => 0,
        ]);
        $this->testDb->table('cashout_subkon_detail_allocation')->insert([
            'id_cashout_subkon_detail' => 9021,
            'id_cashout_subkon' => 902,
            'id_kavling' => 101,
            'nominal' => 5000000,
            'allocation_type' => 'auto_equal',
        ]);

        // Kontrak 3: Void (status 3) pada kavling 101
        $this->testDb->table('cashout_subkon')->insert([
            'id_cashout_subkon' => 903,
            'id_subkon' => 1,
            'total_nominal' => 7000000,
            'nomor_surat' => 'SPK/DEBT/VOID',
            'tanggal_surat' => '2026-10-02',
            'status' => CashoutSubkonModel::STATUS_VOID,
        ]);
        $this->testDb->table('cashout_subkon_kavling')->insert([
            'id_cashout_subkon' => 903,
            'id_kavling' => 101,
        ]);
        $this->testDb->table('cashout_subkon_detail')->insert([
            'id_cashout_subkon_detail' => 9031,
            'id_cashout_subkon' => 903,
            'berita_acara' => 'Void Contract Termin',
            'persentase' => 100,
            'nominal' => 7000000,
            'tanggal_jatuh_tempo' => $dueDate,
            'status' => CashoutSubkonDetailModel::STATUS_KONTRABON,
            'is_paid' => 0,
        ]);
        $this->testDb->table('cashout_subkon_detail_allocation')->insert([
            'id_cashout_subkon_detail' => 9031,
            'id_cashout_subkon' => 903,
            'id_kavling' => 101,
            'nominal' => 7000000,
            'allocation_type' => 'auto_equal',
        ]);

        // SiteplanRepository::getDetailHutangSubkon(101) HANYA mengembalikan 1 baris (Aktif T1 = 4.000.000)
        $hutangRows = $this->siteplanRepo->getDetailHutangSubkon(101);
        $this->assertCount(1, $hutangRows);
        $this->assertSame('SPK/DEBT/ACTIVE', $hutangRows[0]->nomor_surat);
        $this->assertSame('Aktif T1', $hutangRows[0]->berita_acara);
        $this->assertSame(4000000.0, (float) $hutangRows[0]->nominal);

        // SiteplanUrgentRepository::countCashoutSubkonUrgent(10, $limitDate) HANYA menghitung 1 termin aktif
        $urgentCount = $this->urgentRepo->countCashoutSubkonUrgent(10, $limitDate);
        $this->assertSame(1, $urgentCount);

        // Setelah Kontrak 1 ditutup sebagian/void -> hutang & urgent harus turun ke 0!
        $this->service->closeContract($c1Id, 'Tutup kontrak uji urgent', 9);
        $this->assertSame([], $this->siteplanRepo->getDetailHutangSubkon(101));
        $this->assertSame(0, $this->urgentRepo->countCashoutSubkonUrgent(10, $limitDate));
    }

    public function testSyncAutomaticDetailAllocationsProtectsPaidAndFinanceLedgerAllocations(): void
    {
        $saved = $this->createSpk([
            'id_kavling' => [101, 102],
            'nomor_surat' => 'SPK/ALLOC/001',
        ]);
        $contractId = (int) $saved['id_cashout_subkon'];
        $details = $this->repo->getDetailByCashoutSubkonID($contractId);
        $id1 = (int) $details[0]['id_cashout_subkon_detail']; // akan dibuat paid + finance_ledger
        $id2 = (int) $details[1]['id_cashout_subkon_detail']; // masih status 0 (open)
        $id3 = (int) $details[2]['id_cashout_subkon_detail']; // akan dibuat status 0 tapi punya finance_ledger ref

        $allocs1Before = $this->repo->getAllocationsByDetailID($id1);
        $allocs2Before = $this->repo->getAllocationsByDetailID($id2);
        $allocs3Before = $this->repo->getAllocationsByDetailID($id3);

        $this->assertCount(2, $allocs1Before);
        $this->assertCount(2, $allocs2Before);
        $this->assertCount(2, $allocs3Before);

        $alloc1IdsBefore = array_map(static fn ($a) => (int) $a['id_cashout_subkon_detail_allocation'], $allocs1Before);
        $alloc2IdsBefore = array_map(static fn ($a) => (int) $a['id_cashout_subkon_detail_allocation'], $allocs2Before);
        $alloc3IdsBefore = array_map(static fn ($a) => (int) $a['id_cashout_subkon_detail_allocation'], $allocs3Before);

        // Tandai Termin 1 sudah lunas (status 4, is_paid = 1)
        $this->repo->updateDetail($id1, [
            'status' => CashoutSubkonDetailModel::STATUS_DIBAYAR,
            'is_paid' => 1,
        ]);

        // Tambahkan referensi finance_ledger ke salah satu alokasi Termin 3
        $this->testDb->table('finance_ledger')->insert([
            'direction' => 'expense',
            'source_type' => 'cashout_subkon_allocation',
            'source_id' => $alloc3IdsBefore[0],
            'source_detail_id' => $id3,
            'id_kavling' => 101,
            'nominal' => 2250000,
            'status' => 'active',
            'is_deleted' => 0,
        ]);

        // Jalankan syncAutomaticDetailAllocations dengan daftar kavling berbeda [101, 102, 103]
        $this->repo->syncAutomaticDetailAllocations($contractId, [101, 102, 103]);

        $allocs1After = $this->repo->getAllocationsByDetailID($id1);
        $allocs2After = $this->repo->getAllocationsByDetailID($id2);
        $allocs3After = $this->repo->getAllocationsByDetailID($id3);

        // Termin 1 (paid) & Termin 3 (referenced in finance_ledger): ID alokasi TIDAK terhapus/berubah!
        $this->assertSame(
            $alloc1IdsBefore,
            array_map(static fn ($a) => (int) $a['id_cashout_subkon_detail_allocation'], $allocs1After)
        );
        $this->assertSame(
            $alloc3IdsBefore,
            array_map(static fn ($a) => (int) $a['id_cashout_subkon_detail_allocation'], $allocs3After)
        );

        // Termin 2 (open/editable): alokasi disinkronkan ulang ke 3 kavling [101, 102, 103] dengan ID baru
        $this->assertCount(3, $allocs2After);
        $this->assertNotSame(
            $alloc2IdsBefore,
            array_map(static fn ($a) => (int) $a['id_cashout_subkon_detail_allocation'], $allocs2After)
        );
        $this->assertSame(6000000.0, array_sum(array_map(static fn ($a) => (float) $a['nominal'], $allocs2After)));
    }
}
