<?php

namespace Tests\Unit\Pajak;

use App\Repositories\Pajak\PajakRepository;
use App\Services\FileAccessService;
use App\Services\Keuangan\FinanceLedgerService;
use App\Services\Notifikasi\NotifikasiService;
use App\Services\Pajak\PajakService;
use App\Services\Proyek\ActiveProyekService;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;
use InvalidArgumentException;

final class PajakServiceTest extends CIUnitTestCase
{
    private PajakService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new PajakService(
            $this->createMock(PajakRepository::class),
            $this->createMock(FileAccessService::class),
            $this->createMock(FinanceLedgerService::class),
            $this->createMock(NotifikasiService::class),
            $this->createMock(ActiveProyekService::class),
            $this->createMock(BaseConnection::class)
        );
    }

    public function testZeroDowntimeShimsExtendCanonicalPajakClasses(): void
    {
        $this->assertTrue(is_subclass_of(
            \App\Controllers\Web\Keuangan\PajakController::class,
            \App\Controllers\Web\Pajak\PajakController::class
        ));
        $this->assertTrue(is_subclass_of(
            \App\Controllers\Api\Keuangan\PajakController::class,
            \App\Controllers\Api\Pajak\PajakController::class
        ));
        $this->assertTrue(is_subclass_of(
            \App\Controllers\Pajak::class,
            \App\Controllers\Api\Pajak\PajakController::class
        ));
        $this->assertTrue(is_subclass_of(
            \App\Services\Keuangan\PajakService::class,
            \App\Services\Pajak\PajakService::class
        ));
        $this->assertTrue(is_subclass_of(
            \App\Services\PajakService::class,
            \App\Services\Pajak\PajakService::class
        ));
        $this->assertTrue(is_subclass_of(
            \App\Repositories\Keuangan\PajakRepository::class,
            \App\Repositories\Pajak\PajakRepository::class
        ));
        $this->assertTrue(is_subclass_of(
            \App\Repositories\PajakRepository::class,
            \App\Repositories\Pajak\PajakRepository::class
        ));

        $this->assertSame('pajak_pph42', PajakService::SOURCE_TYPE_PPH42);
        $this->assertSame('pajak_ppn', PajakService::SOURCE_TYPE_PPN);
        $this->assertSame(PajakService::SOURCE_TYPE_PPH42, PajakRepository::SOURCE_TYPE_PPH42);
        $this->assertSame(PajakService::SOURCE_TYPE_PPN, PajakRepository::SOURCE_TYPE_PPN);
    }

    public function testCleanNumericHandlesIndonesianThousandFormat(): void
    {
        $this->assertSame(1500000.0, $this->service->cleanNumeric('1.500.000'));
        $this->assertSame(1500.0, $this->service->cleanNumeric('1.500'));
        $this->assertSame(250000.0, $this->service->cleanNumeric('250.000'));
        $this->assertSame(1500000.0, $this->service->cleanNumeric('Rp 1.500.000'));
        $this->assertSame(1500000.5, $this->service->cleanNumeric('1.500.000,50'));
        $this->assertSame(1500000.75, $this->service->cleanNumeric('Rp 1.500.000,75'));
    }

    public function testCleanNumericHandlesDotDecimalWithoutMultiplyingBy100(): void
    {
        $this->assertSame(1500000.5, $this->service->cleanNumeric('1500000.50'));
        $this->assertSame(1500000.5, $this->service->cleanNumeric(1500000.50));
        $this->assertSame(1500000.0, $this->service->cleanNumeric('1500000.00'));
        $this->assertSame(12.5, $this->service->cleanNumeric('12.5'));
        $this->assertSame(1500000.5, $this->service->cleanNumeric('1,500,000.50'));
        $this->assertSame(1500000.0, $this->service->cleanNumeric('1,500,000'));
    }

    public function testCleanNumericHandlesCommaDecimal(): void
    {
        $this->assertSame(1500000.5, $this->service->cleanNumeric('1500000,50'));
        $this->assertSame(12.75, $this->service->cleanNumeric('12,75'));
    }

    public function testCleanNumericHandlesEmptyAndNull(): void
    {
        $this->assertSame(0.0, $this->service->cleanNumeric(''));
        $this->assertSame(0.0, $this->service->cleanNumeric('   '));
        $this->assertSame(0.0, $this->service->cleanNumeric(null));
        $this->assertSame(0.0, $this->service->cleanNumeric('-'));
    }

    public function testCleanNumericPreservesNegativeValuesForValidation(): void
    {
        $this->assertSame(-50000.0, $this->service->cleanNumeric(-50000));
        $this->assertSame(-50000.0, $this->service->cleanNumeric('-50000'));
        $this->assertSame(-1500000.0, $this->service->cleanNumeric('-1.500.000'));
        $this->assertSame(-1500000.5, $this->service->cleanNumeric('-1.500.000,50'));
        $this->assertSame(-1500000.5, $this->service->cleanNumeric('-1500000.50'));
    }

    public function testNormalizeDateConvertsEmptyAndZeroDateToNull(): void
    {
        $this->assertNull($this->service->normalizeDate(null));
        $this->assertNull($this->service->normalizeDate(''));
        $this->assertNull($this->service->normalizeDate('   '));
        $this->assertNull($this->service->normalizeDate('0000-00-00'));
        $this->assertSame('2026-11-28', $this->service->normalizeDate('2026-11-28'));
        $this->assertSame('2026-11-28', $this->service->normalizeDate(' 2026-11-28 '));
    }

    public function testNormalizeDateRejectsInvalidFormat(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->service->normalizeDate('28-11-2026');
    }

    public function testNormalizeDateRejectsImpossibleCalendarDate(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->service->normalizeDate('2026-02-30');
    }

    public function testNormalizeNullableInt(): void
    {
        $this->assertNull($this->service->normalizeNullableInt(null));
        $this->assertNull($this->service->normalizeNullableInt(''));
        $this->assertNull($this->service->normalizeNullableInt('   '));
        $this->assertNull($this->service->normalizeNullableInt(0));
        $this->assertNull($this->service->normalizeNullableInt('0'));
        $this->assertNull($this->service->normalizeNullableInt(-5));
        $this->assertNull($this->service->normalizeNullableInt('abc'));

        $this->assertSame(1, $this->service->normalizeNullableInt(1));
        $this->assertSame(2, $this->service->normalizeNullableInt('2'));
        $this->assertSame(15, $this->service->normalizeNullableInt(' 15 '));
    }

    public function testNormalizeNullableString(): void
    {
        $this->assertNull($this->service->normalizeNullableString(null));
        $this->assertNull($this->service->normalizeNullableString(''));
        $this->assertNull($this->service->normalizeNullableString('   '));
        $this->assertSame('NTPN-12345', $this->service->normalizeNullableString('  NTPN-12345  '));
    }

    public function testGetKelolaPajakListReturnsAllRowsWithoutPaginationByDefault(): void
    {
        $rows = $this->buildSampleKelolaPajakRows(30);

        $repo = $this->createMock(PajakRepository::class);
        $repo->expects($this->once())
            ->method('getKelolaPajakRows')
            ->with(['id_proyek' => 3])
            ->willReturn($rows);

        $service = $this->makeServiceWithRepo($repo);
        $result  = $service->getKelolaPajakList(['id_proyek' => 3]);

        $this->assertCount(30, $result['rows']);
        $this->assertArrayNotHasKey('pagination', $result);
        $this->assertSame(30, $result['summary']['total_kavling']);
    }

    public function testGetKelolaPajakListPaginatesAndComputesFullDatasetSummary(): void
    {
        $rows = $this->buildSampleKelolaPajakRows(5);

        $repo = $this->createMock(PajakRepository::class);
        $repo->expects($this->exactly(4))
            ->method('getKelolaPajakRows')
            ->willReturn($rows);

        $service = $this->makeServiceWithRepo($repo);

        // Page 2 of 2 per page -> 2 rows returned, summary MUST reflect all 5 rows
        $page2 = $service->getKelolaPajakList(['page' => 2, 'per_page' => 2]);
        $this->assertCount(2, $page2['rows']);
        $this->assertSame(3, $page2['rows'][0]['id_kavling']);
        $this->assertSame(4, $page2['rows'][1]['id_kavling']);
        $this->assertSame([
            'page'        => 2,
            'per_page'    => 2,
            'total'       => 5,
            'total_pages' => 3,
        ], $page2['pagination']);

        // Full-dataset KPIs (not sliced)
        $this->assertSame(5, $page2['summary']['total_kavling']);
        $this->assertSame(5, $page2['summary']['sudah_ada_pajak']);
        $this->assertSame(5000000.0, $page2['summary']['pph42_terutang']);
        $this->assertSame(3000000.0, $page2['summary']['pph42_dibayar']);
        $this->assertSame(2000000.0, $page2['summary']['pph42_belum_bayar']);
        $this->assertSame(10000000.0, $page2['summary']['ppn_terutang']);
        $this->assertSame(6000000.0, $page2['summary']['ppn_dibayar']);
        $this->assertSame(4000000.0, $page2['summary']['ppn_belum_bayar']);
        $this->assertSame(7500000.0, $page2['summary']['sudah_cashout_nominal']);
        $this->assertSame(7500000.0, $page2['summary']['belum_cashout_nominal']);
        $this->assertSame(5, $page2['summary']['belum_cashout_count']);

        // Default page=1, per_page=25 when paginate=true (e.g. ?format=raw)
        $rawDefault = $service->getKelolaPajakList(['paginate' => true]);
        $this->assertCount(5, $rawDefault['rows']);
        $this->assertSame(1, $rawDefault['pagination']['page']);
        $this->assertSame(25, $rawDefault['pagination']['per_page']);
        $this->assertSame(1, $rawDefault['pagination']['total_pages']);

        // Clamping upper bound per_page <= 100
        $clampedMax = $service->getKelolaPajakList(['per_page' => 500]);
        $this->assertSame(1, $clampedMax['pagination']['page']);
        $this->assertSame(100, $clampedMax['pagination']['per_page']);

        // Clamping lower bound page >= 1 and per_page >= 1
        $clampedMin = $service->getKelolaPajakList(['page' => 0, 'per_page' => 0]);
        $this->assertSame(1, $clampedMin['pagination']['page']);
        $this->assertSame(1, $clampedMin['pagination']['per_page']);
        $this->assertCount(1, $clampedMin['rows']);
    }

    public function testRepositoryTipePriorityAndGetOneKavlingContext(): void
    {
        $db = $this->createInMemoryPajakDb();
        $repo = new PajakRepository($db);

        $rows = $repo->getKelolaPajakRows(['id_proyek' => 10]);
        $this->assertCount(3, $rows);

        $byKav = [];
        foreach ($rows as $row) {
            $byKav[$row['id_kavling']] = $row;
        }

        // Priority 1: hargajual.id_tipe overrides kavling.id_tipe & kavling.tipe_manual
        $this->assertSame('Type 45/90', $byKav[1]['tipe_rumah']);
        $this->assertSame('T45', $byKav[1]['no_tipe_rumah']);
        $this->assertSame('Manual 50', $byKav[1]['tipe_manual']);
        $this->assertSame('Type 45/90', $byKav[1]['tipe_label']);

        // Priority 2: kavling.id_tipe overrides kavling.tipe_manual when hargajual absent
        $this->assertSame('Type 36/72', $byKav[2]['tipe_rumah']);
        $this->assertSame('T36', $byKav[2]['no_tipe_rumah']);
        $this->assertSame('Manual 50', $byKav[2]['tipe_manual']);
        $this->assertSame('Type 36/72', $byKav[2]['tipe_label']);

        // Priority 3: fallback to kavling.tipe_manual when both hargajual & kavling.id_tipe absent
        $this->assertSame('Manual 60', $byKav[3]['tipe_rumah']);
        $this->assertNull($byKav[3]['no_tipe_rumah']);
        $this->assertSame('Manual 60', $byKav[3]['tipe_manual']);
        $this->assertSame('Manual 60', $byKav[3]['tipe_label']);

        // Verify getOne bundle includes full kavling/proyek/tipe identity even without pajak row
        $bundle1 = $repo->getPajakBundleByKavling(1)['pajak'];
        $this->assertNotNull($bundle1);
        $this->assertSame(1, $bundle1->id_kavling);
        $this->assertSame(101, $bundle1->id_mkdt);
        $this->assertSame(10, $bundle1->id_proyek);
        $this->assertSame('Grand Harmoni', $bundle1->nama_proyek);
        $this->assertSame('Cluster Melati', $bundle1->nama_cluster);
        $this->assertSame('Anggrek', $bundle1->nama_jalan);
        $this->assertSame('A1', $bundle1->no_kavling);
        $this->assertSame('Anggrek No A1', $bundle1->kavling_label);
        $this->assertSame('Type 45/90', $bundle1->tipe_rumah);
        $this->assertSame('T45', $bundle1->no_tipe_rumah);
        $this->assertSame('Manual 50', $bundle1->tipe_manual);
        $this->assertSame('Type 45/90', $bundle1->tipe_label);

        $bundle3 = $repo->getPajakBundleByKavling(3)['pajak'];
        $this->assertNotNull($bundle3);
        $this->assertSame(3, $bundle3->id_kavling);
        $this->assertSame(103, $bundle3->id_mkdt);
        $this->assertSame('Anggrek No A3', $bundle3->kavling_label);
        $this->assertSame('Manual 60', $bundle3->tipe_rumah);
        $this->assertNull($bundle3->no_tipe_rumah);
        $this->assertSame('Manual 60', $bundle3->tipe_manual);
        $this->assertSame('Manual 60', $bundle3->tipe_label);
    }

    private function makeServiceWithRepo(PajakRepository $repo): PajakService
    {
        return new PajakService(
            $repo,
            $this->createMock(FileAccessService::class),
            $this->createMock(FinanceLedgerService::class),
            $this->createMock(NotifikasiService::class),
            $this->createMock(ActiveProyekService::class),
            $this->createMock(BaseConnection::class)
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function buildSampleKelolaPajakRows(int $count): array
    {
        $rows = [];
        for ($i = 1; $i <= $count; $i++) {
            $isPaid = ($i % 2 === 1);
            $rows[] = [
                'id_kavling' => $i,
                'has_pajak'  => true,
                'pph42'      => [
                    'nilai'  => 1000000.0,
                    'status' => $isPaid ? 'dibayar' : 'belum_bayar',
                ],
                'ppn'        => [
                    'nilai'  => 2000000.0,
                    'status' => $isPaid ? 'dibayar' : 'belum_bayar',
                ],
                'cashout'    => [
                    'total_covered' => 1500000.0,
                    'total_sisa'    => 1500000.0,
                ],
            ];
        }

        return $rows;
    }

    private function createInMemoryPajakDb(): BaseConnection
    {
        $db = Database::connect([
            'DBDriver'    => 'SQLite3',
            'database'    => ':memory:',
            'DBPrefix'    => '',
            'DBDebug'     => true,
            'foreignKeys' => false,
        ], false);

        $ddls = [
            'CREATE TABLE proyek (id_proyek INTEGER PRIMARY KEY, nama_proyek TEXT, kode_keuangan TEXT, order_by INTEGER, deleted_at TEXT)',
            'CREATE TABLE cluster (id_cluster INTEGER PRIMARY KEY, id_proyek INTEGER, nama_cluster TEXT, deleted_at TEXT)',
            'CREATE TABLE jalan (id_jalan INTEGER PRIMARY KEY, id_cluster INTEGER, nama_jalan TEXT, deleted_at TEXT)',
            'CREATE TABLE tipe (id_tipe INTEGER PRIMARY KEY, tipe_rumah TEXT, no_tipe_rumah TEXT)',
            'CREATE TABLE hargajual (id INTEGER PRIMARY KEY, id_tipe TEXT)',
            'CREATE TABLE kavling (id_kavling INTEGER PRIMARY KEY, id_jalan INTEGER, no_kavling TEXT, id_tipe INTEGER, tipe_manual TEXT, harga_akhir INTEGER, id_mkdt INTEGER, id_pajak INTEGER, id_legal INTEGER)',
            'CREATE TABLE mkdt (id_mkdt INTEGER PRIMARY KEY, id_konsumen INTEGER, id_hargajual INTEGER, status_mkdt TEXT, harga_jual_net REAL, harga_ppn REAL, akad_tgl TEXT, is_subsidi INTEGER)',
            'CREATE TABLE konsumen (id_konsumen INTEGER PRIMARY KEY, nama_konsumen TEXT, npwp TEXT, alamat_konsumen TEXT, file_npwp TEXT, hp_konsumen TEXT)',
            'CREATE TABLE pajak (id INTEGER PRIMARY KEY, id_mkdt INTEGER, pph42_tarif INTEGER, pph42_nilai REAL, pph42_id_billing TEXT, pph42_ntpn TEXT, pph42_tgl_bayar TEXT, pph42_keterangan TEXT, ppn_tarif INTEGER, ppn_nilai REAL, ppn_id_billing TEXT, ppn_ntpn TEXT, ppn_tgl_bayar TEXT, ppn_no_faktur TEXT, ppn_keterangan TEXT, add_by INTEGER, edit_by INTEGER, created_at TEXT, updated_at TEXT)',
            'CREATE TABLE pph (id INTEGER PRIMARY KEY, besar REAL, ket TEXT, deleted_at TEXT)',
            'CREATE TABLE ppn (id INTEGER PRIMARY KEY, besar REAL, deleted_at TEXT)',
            'CREATE TABLE legal (id_legal INTEGER PRIMARY KEY, pbb_pecah_nop TEXT, bphtb_nominal_tervalidasi TEXT, bphtb_nominal_disetujui TEXT, bphtb_tanggal_pembayaran TEXT)',
            'CREATE TABLE users (id INTEGER PRIMARY KEY, username TEXT)',
            'CREATE TABLE file_upload (id INTEGER PRIMARY KEY, id_kavling INTEGER, id_group INTEGER, kategori INTEGER, upload_at TEXT, upload_by INTEGER)',
        ];

        foreach ($ddls as $sql) {
            $db->query($sql);
        }

        $db->table('proyek')->insert(['id_proyek' => 10, 'nama_proyek' => 'Grand Harmoni']);
        $db->table('cluster')->insert(['id_cluster' => 20, 'id_proyek' => 10, 'nama_cluster' => 'Cluster Melati']);
        $db->table('jalan')->insert(['id_jalan' => 30, 'id_cluster' => 20, 'nama_jalan' => 'Anggrek']);

        $db->table('tipe')->insertBatch([
            ['id_tipe' => 1, 'tipe_rumah' => 'Type 36/72', 'no_tipe_rumah' => 'T36'],
            ['id_tipe' => 2, 'tipe_rumah' => 'Type 45/90', 'no_tipe_rumah' => 'T45'],
        ]);
        $db->table('hargajual')->insert(['id' => 501, 'id_tipe' => '2']);
        $db->table('konsumen')->insert(['id_konsumen' => 1, 'nama_konsumen' => 'Budi']);

        $db->table('mkdt')->insertBatch([
            ['id_mkdt' => 101, 'id_konsumen' => 1, 'id_hargajual' => 501, 'status_mkdt' => 'Akad', 'harga_jual_net' => 300000000, 'harga_ppn' => 33000000],
            ['id_mkdt' => 102, 'id_konsumen' => 1, 'id_hargajual' => null, 'status_mkdt' => 'Akad', 'harga_jual_net' => 200000000, 'harga_ppn' => 22000000],
            ['id_mkdt' => 103, 'id_konsumen' => 1, 'id_hargajual' => null, 'status_mkdt' => 'Akad', 'harga_jual_net' => 250000000, 'harga_ppn' => 27500000],
        ]);

        $db->table('pajak')->insert([
            'id'          => 901,
            'id_mkdt'     => 101,
            'pph42_nilai' => 7500000,
            'ppn_nilai'   => 33000000,
        ]);

        $db->table('kavling')->insertBatch([
            ['id_kavling' => 1, 'id_jalan' => 30, 'no_kavling' => 'A1', 'id_tipe' => 1, 'tipe_manual' => 'Manual 50', 'harga_akhir' => 501, 'id_mkdt' => 101, 'id_pajak' => 901],
            ['id_kavling' => 2, 'id_jalan' => 30, 'no_kavling' => 'A2', 'id_tipe' => 1, 'tipe_manual' => 'Manual 50', 'harga_akhir' => null, 'id_mkdt' => 102, 'id_pajak' => null],
            ['id_kavling' => 3, 'id_jalan' => 30, 'no_kavling' => 'A3', 'id_tipe' => null, 'tipe_manual' => 'Manual 60', 'harga_akhir' => null, 'id_mkdt' => 103, 'id_pajak' => null],
        ]);

        $db->resetDataCache();

        return $db;
    }
}
