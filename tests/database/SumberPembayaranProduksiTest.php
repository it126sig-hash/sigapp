<?php

use App\Repositories\Keuangan\CashoutSourceRepository;
use App\Services\Keuangan\SumberPembayaran\ProduksiSourceAdapter;
use App\Services\Keuangan\SumberPembayaran\SumberPembayaranService;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;

final class SumberPembayaranProduksiTest extends CIUnitTestCase
{
    private BaseConnection $testDb;
    private CashoutSourceRepository $sourceRepo;
    private SumberPembayaranService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->testDb = Database::connect([
            'DBDriver'    => 'SQLite3',
            'database'    => ':memory:',
            'DBPrefix'    => '',
            'DBDebug'     => true,
            'foreignKeys' => false,
        ], false);

        $this->testDb->query('CREATE TABLE proyek (id_proyek INTEGER PRIMARY KEY, nama_proyek TEXT, kode_keuangan TEXT, order_by INTEGER, deleted_at TEXT)');
        $this->testDb->query('CREATE TABLE cluster (id_cluster INTEGER PRIMARY KEY, id_proyek INTEGER)');
        $this->testDb->query('CREATE TABLE jalan (id_jalan INTEGER PRIMARY KEY, id_cluster INTEGER, nama_jalan TEXT)');
        $this->testDb->query('CREATE TABLE konsumen (id_konsumen INTEGER PRIMARY KEY, nama_konsumen TEXT)');
        $this->testDb->query('CREATE TABLE mkdt (id_mkdt INTEGER PRIMARY KEY, id_konsumen INTEGER)');
        $this->testDb->query('CREATE TABLE kavling (id_kavling INTEGER PRIMARY KEY, id_mkdt INTEGER, id_jalan INTEGER, no_kavling TEXT)');
        $this->testDb->query('CREATE TABLE users (id INTEGER PRIMARY KEY, username TEXT, name TEXT)');
        $this->testDb->query('CREATE TABLE list_bayar_produksi (id INTEGER PRIMARY KEY, item TEXT, sort INTEGER, deleted_at TEXT)');
        $this->testDb->query('CREATE TABLE bayar_produksi (id INTEGER PRIMARY KEY, id_kavling INTEGER, id_item_produksi INTEGER, nominal REAL, tanggal_bayar TEXT, keterangan TEXT, add_by INTEGER, created_at TEXT)');
        $this->testDb->query('CREATE TABLE cashout (id INTEGER PRIMARY KEY, id_kavling INTEGER, id_item_cashout INTEGER, nominal REAL, tanggal_bayar TEXT, no_voucher TEXT, id_proyek INTEGER, total REAL, status TEXT, is_deleted INTEGER)');
        $this->testDb->query('CREATE TABLE cashout_source (id INTEGER PRIMARY KEY AUTOINCREMENT, id_cashout INTEGER, source_type TEXT, source_id INTEGER, nominal_covered REAL, nominal_snapshot REAL, id_spp INTEGER, add_by INTEGER, created_at TEXT)');

        $this->testDb->table('proyek')->insertBatch([
            ['id_proyek' => 10, 'nama_proyek' => 'Proyek Alpha', 'kode_keuangan' => 'ALP', 'order_by' => 1, 'deleted_at' => null],
            ['id_proyek' => 20, 'nama_proyek' => 'Proyek Beta', 'kode_keuangan' => 'BET', 'order_by' => 2, 'deleted_at' => null],
        ]);
        $this->testDb->table('cluster')->insertBatch([
            ['id_cluster' => 1, 'id_proyek' => 10],
            ['id_cluster' => 2, 'id_proyek' => 20],
        ]);
        $this->testDb->table('jalan')->insertBatch([
            ['id_jalan' => 1, 'id_cluster' => 1, 'nama_jalan' => 'Blok A'],
            ['id_jalan' => 2, 'id_cluster' => 2, 'nama_jalan' => 'Blok B'],
        ]);
        $this->testDb->table('konsumen')->insertBatch([
            ['id_konsumen' => 1, 'nama_konsumen' => 'Andi'],
            ['id_konsumen' => 2, 'nama_konsumen' => 'Budi'],
            ['id_konsumen' => 3, 'nama_konsumen' => 'Citra'],
        ]);
        $this->testDb->table('mkdt')->insertBatch([
            ['id_mkdt' => 1, 'id_konsumen' => 1],
            ['id_mkdt' => 2, 'id_konsumen' => 2],
            ['id_mkdt' => 3, 'id_konsumen' => 3],
        ]);
        $this->testDb->table('kavling')->insertBatch([
            ['id_kavling' => 101, 'id_mkdt' => 1, 'id_jalan' => 1, 'no_kavling' => '1'],
            ['id_kavling' => 102, 'id_mkdt' => 2, 'id_jalan' => 1, 'no_kavling' => '2'],
            ['id_kavling' => 201, 'id_mkdt' => 3, 'id_jalan' => 2, 'no_kavling' => '5'],
        ]);
        $this->testDb->table('users')->insert([
            'id'       => 7,
            'username' => 'produksi_u',
            'name'     => 'Staf Produksi',
        ]);
        $this->testDb->table('list_bayar_produksi')->insertBatch([
            ['id' => 1, 'item' => 'SLO & NIDI', 'sort' => 1, 'deleted_at' => null],
            ['id' => 2, 'item' => 'KWH', 'sort' => 2, 'deleted_at' => null],
            ['id' => 3, 'item' => 'LPA', 'sort' => 3, 'deleted_at' => null],
            ['id' => 4, 'item' => 'Sumber air', 'sort' => 4, 'deleted_at' => null],
        ]);

        $this->testDb->table('bayar_produksi')->insertBatch([
            ['id' => 1, 'id_kavling' => 101, 'id_item_produksi' => 1, 'nominal' => 500000, 'tanggal_bayar' => '2026-11-01', 'keterangan' => 'Belum bayar keu', 'add_by' => 7, 'created_at' => '2026-11-01 08:00:00'],
            ['id' => 2, 'id_kavling' => 102, 'id_item_produksi' => 2, 'nominal' => 1000000, 'tanggal_bayar' => '2026-11-05', 'keterangan' => 'Termin 1', 'add_by' => 7, 'created_at' => '2026-11-05 09:00:00'],
            ['id' => 3, 'id_kavling' => 101, 'id_item_produksi' => 3, 'nominal' => 750000, 'tanggal_bayar' => '2026-11-10', 'keterangan' => 'Lunas via 2 cashout', 'add_by' => 7, 'created_at' => '2026-11-10 10:00:00'],
            ['id' => 4, 'id_kavling' => 102, 'id_item_produksi' => 4, 'nominal' => 600000, 'tanggal_bayar' => '2026-11-12', 'keterangan' => 'Link void/deleted saja', 'add_by' => 7, 'created_at' => '2026-11-12 11:00:00'],
            ['id' => 5, 'id_kavling' => 201, 'id_item_produksi' => 2, 'nominal' => 900000, 'tanggal_bayar' => '2026-11-15', 'keterangan' => 'Nominal diubah pasca cashout', 'add_by' => 7, 'created_at' => '2026-11-15 12:00:00'],
        ]);

        $this->testDb->table('cashout')->insertBatch([
            ['id' => 10, 'id_kavling' => 102, 'id_item_cashout' => 1, 'nominal' => 400000, 'tanggal_bayar' => '2026-11-06', 'no_voucher' => 'CO/2026/11/0010', 'id_proyek' => 10, 'total' => 400000, 'status' => 'paid', 'is_deleted' => 0],
            ['id' => 11, 'id_kavling' => 101, 'id_item_cashout' => 1, 'nominal' => 500000, 'tanggal_bayar' => '2026-11-11', 'no_voucher' => 'CO/2026/11/0011', 'id_proyek' => 10, 'total' => 500000, 'status' => 'paid', 'is_deleted' => 0],
            ['id' => 12, 'id_kavling' => 101, 'id_item_cashout' => 1, 'nominal' => 250000, 'tanggal_bayar' => '2026-11-12', 'no_voucher' => 'CO/2026/11/0012', 'id_proyek' => 10, 'total' => 250000, 'status' => 'paid', 'is_deleted' => 0],
            ['id' => 13, 'id_kavling' => 102, 'id_item_cashout' => 1, 'nominal' => 600000, 'tanggal_bayar' => '2026-11-13', 'no_voucher' => 'CO/2026/11/0013', 'id_proyek' => 10, 'total' => 600000, 'status' => 'void', 'is_deleted' => 0],
            ['id' => 14, 'id_kavling' => 102, 'id_item_cashout' => 1, 'nominal' => 600000, 'tanggal_bayar' => '2026-11-14', 'no_voucher' => 'CO/2026/11/0014', 'id_proyek' => 10, 'total' => 600000, 'status' => 'paid', 'is_deleted' => 1],
            ['id' => 15, 'id_kavling' => 201, 'id_item_cashout' => 1, 'nominal' => 800000, 'tanggal_bayar' => '2026-11-16', 'no_voucher' => 'CO/2026/11/0015', 'id_proyek' => 20, 'total' => 800000, 'status' => null, 'is_deleted' => 0],
        ]);

        $this->testDb->table('cashout_source')->insertBatch([
            ['id_cashout' => 10, 'source_type' => 'bayar_produksi', 'source_id' => 2, 'nominal_covered' => 400000, 'nominal_snapshot' => 1000000, 'id_spp' => null, 'add_by' => 1, 'created_at' => '2026-11-06 10:00:00'],
            ['id_cashout' => 11, 'source_type' => 'bayar_produksi', 'source_id' => 3, 'nominal_covered' => 500000, 'nominal_snapshot' => 750000, 'id_spp' => null, 'add_by' => 1, 'created_at' => '2026-11-11 10:00:00'],
            ['id_cashout' => 12, 'source_type' => 'bayar_produksi', 'source_id' => 3, 'nominal_covered' => 250000, 'nominal_snapshot' => 750000, 'id_spp' => null, 'add_by' => 1, 'created_at' => '2026-11-12 10:00:00'],
            ['id_cashout' => 13, 'source_type' => 'bayar_produksi', 'source_id' => 4, 'nominal_covered' => 600000, 'nominal_snapshot' => 600000, 'id_spp' => null, 'add_by' => 1, 'created_at' => '2026-11-13 10:00:00'],
            ['id_cashout' => 14, 'source_type' => 'bayar_produksi', 'source_id' => 4, 'nominal_covered' => 600000, 'nominal_snapshot' => 600000, 'id_spp' => null, 'add_by' => 1, 'created_at' => '2026-11-14 10:00:00'],
            ['id_cashout' => 15, 'source_type' => 'bayar_produksi', 'source_id' => 5, 'nominal_covered' => 800000, 'nominal_snapshot' => 800000, 'id_spp' => null, 'add_by' => 1, 'created_at' => '2026-11-16 10:00:00'],
        ]);

        $this->sourceRepo = new CashoutSourceRepository($this->testDb);
        $this->service    = new SumberPembayaranService(
            [new ProduksiSourceAdapter($this->testDb)],
            $this->sourceRepo,
            null,
            $this->testDb
        );
    }

    protected function tearDown(): void
    {
        $this->testDb->close();
        parent::tearDown();
    }

    public function testListSourcesStatusCoverageAndSummary(): void
    {
        $result = $this->service->listSources();
        $rowsById = [];
        foreach ($result['rows'] as $row) {
            $rowsById[$row['source_id']] = $row;
        }

        $this->assertCount(5, $result['rows']);
        $this->assertSame(5, $result['rows'][0]['source_id']);
        $this->assertSame(1, $result['rows'][4]['source_id']);

        // belum_dicashout
        $this->assertSame('belum_dicashout', $rowsById[1]['status_cashout']);
        $this->assertSame(0.0, $rowsById[1]['nominal_covered']);
        $this->assertSame(500000.0, $rowsById[1]['nominal_sisa']);
        $this->assertFalse($rowsById[1]['has_snapshot_mismatch']);
        $this->assertSame('Blok A No 1', $rowsById[1]['kavling_label']);
        $this->assertSame('Staf Produksi', $rowsById[1]['created_by_name']);

        // sebagian
        $this->assertSame('sebagian', $rowsById[2]['status_cashout']);
        $this->assertSame(400000.0, $rowsById[2]['nominal_covered']);
        $this->assertSame(600000.0, $rowsById[2]['nominal_sisa']);
        $this->assertFalse($rowsById[2]['has_snapshot_mismatch']);
        $this->assertCount(1, $rowsById[2]['linked_cashouts']);

        // sudah_dicashout via 2 cashouts
        $this->assertSame('sudah_dicashout', $rowsById[3]['status_cashout']);
        $this->assertSame(750000.0, $rowsById[3]['nominal_covered']);
        $this->assertSame(0.0, $rowsById[3]['nominal_sisa']);
        $this->assertFalse($rowsById[3]['has_snapshot_mismatch']);
        $this->assertCount(2, $rowsById[3]['linked_cashouts']);

        // Summary across all 5 rows
        $this->assertSame(5, $result['summary']['total_count']);
        $this->assertSame(3750000.0, $result['summary']['total_nominal']);
        $this->assertSame(1950000.0, $result['summary']['total_covered']);
        $this->assertSame(1800000.0, $result['summary']['total_sisa']);
        $this->assertSame(2, $result['summary']['belum_count']);
        $this->assertSame(2, $result['summary']['sebagian_count']);
        $this->assertSame(1, $result['summary']['sudah_count']);
    }

    public function testVoidAndDeletedCashoutsAreExcludedFromCoverageAndActiveLinks(): void
    {
        $detail = $this->service->getSourceDetail('bayar_produksi', 4);

        $this->assertNotNull($detail);
        $this->assertSame('belum_dicashout', $detail['status_cashout']);
        $this->assertSame(0.0, $detail['nominal_covered']);
        $this->assertSame(600000.0, $detail['nominal_sisa']);
        $this->assertSame([], $detail['linked_cashouts']);

        $this->assertFalse($this->service->hasActiveCashoutLink('bayar_produksi', 4));
        $this->assertTrue($this->service->hasActiveCashoutLink('bayar_produksi', 2));
        $this->assertTrue($this->service->hasActiveCashoutLink('bayar_produksi', 3));
    }

    public function testSnapshotMismatchDetectionAndLegacyNullStatus(): void
    {
        $detail = $this->service->getSourceDetail('bayar_produksi', 5);

        $this->assertNotNull($detail);
        $this->assertSame('sebagian', $detail['status_cashout']);
        $this->assertSame(800000.0, $detail['nominal_covered']);
        $this->assertSame(100000.0, $detail['nominal_sisa']);
        $this->assertTrue($detail['has_snapshot_mismatch']);
        $this->assertCount(1, $detail['linked_cashouts']);
        $this->assertSame('CO/2026/11/0015', $detail['linked_cashouts'][0]['no_voucher']);
    }

    public function testFiltersProyekStatusDateRangeAndSearch(): void
    {
        $byProyek = $this->service->listSources(['id_proyek' => 10]);
        $this->assertSame(4, $byProyek['summary']['total_count']);

        $byStatus = $this->service->listSources(['id_proyek' => 10, 'status_cashout' => 'sudah_dicashout']);
        $this->assertSame(1, $byStatus['summary']['total_count']);
        $this->assertSame(3, $byStatus['rows'][0]['source_id']);

        $byDate = $this->service->listSources([
            'date_from' => '2026-11-05',
            'date_to'   => '2026-11-11',
        ]);
        $this->assertSame(2, $byDate['summary']['total_count']);

        $bySearch = $this->service->listSources(['search' => 'Citra']);
        $this->assertSame(1, $bySearch['summary']['total_count']);
        $this->assertSame(5, $bySearch['rows'][0]['source_id']);
    }

    public function testInsertLinksAndRepositoryHelpers(): void
    {
        $this->testDb->table('cashout')->insert([
            'id'            => 16,
            'id_kavling'    => 101,
            'id_item_cashout' => 1,
            'nominal'       => 250000,
            'tanggal_bayar' => '2026-11-20',
            'no_voucher'    => 'CO/2026/11/0016',
            'id_proyek'     => 10,
            'total'         => 250000,
            'status'        => 'paid',
            'is_deleted'    => 0,
        ]);

        $inserted = $this->sourceRepo->insertLinks(16, [
            [
                'source_type'      => 'bayar_produksi',
                'source_id'        => 1,
                'nominal_covered'  => 250000,
                'nominal_snapshot' => 500000,
            ],
        ], 99);

        $this->assertTrue($inserted);
        $this->assertCount(1, $this->sourceRepo->getByCashoutId(16));
        $this->assertCount(1, $this->sourceRepo->getActiveLinksForSource('bayar_produksi', 1));
        $this->assertTrue($this->sourceRepo->hasActiveLinks('bayar_produksi', 1));

        $updatedDetail = $this->service->getSourceDetail('bayar_produksi', 1);
        $this->assertSame('sebagian', $updatedDetail['status_cashout']);
        $this->assertSame(250000.0, $updatedDetail['nominal_covered']);
        $this->assertSame(250000.0, $updatedDetail['nominal_sisa']);
    }
}
