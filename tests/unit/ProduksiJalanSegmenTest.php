<?php

use App\Controllers\Api\Produksi\ProduksiController;
use App\Exceptions\ServiceException;
use App\Libraries\Mpdf_lib;
use App\Repositories\Keuangan\CashoutSourceRepository;
use App\Repositories\Produksi\ProduksiRepository;
use App\Services\FileAccessService;
use App\Services\HistoryService;
use App\Services\KonsumenService;
use App\Services\NotifikasiService;
use App\Services\FinanceLedgerService;
use App\Services\Produksi\ProduksiFileService;
use App\Services\Produksi\ProduksiService;
use App\Services\Proyek\ActiveProyekService;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;

final class ProduksiJalanSegmenTest extends CIUnitTestCase
{
    private BaseConnection $testDb;
    private ProduksiRepository $repo;
    private ProduksiService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->testDb = Database::connect();
        $this->resetSchema();

        $historyService = $this->createMock(HistoryService::class);
        $this->repo     = new ProduksiRepository($this->testDb, $historyService);

        $fileAccessService = $this->createMock(FileAccessService::class);
        $fileAccessService->method('pathUrlsFromDelimitedString')
            ->willReturnCallback(static function (?string $paths): array {
                $paths = trim((string) $paths);
                if ($paths === '') {
                    return [];
                }

                $urls = [];
                foreach (explode(';', $paths) as $path) {
                    $path = trim($path);
                    if ($path !== '') {
                        $urls[] = ['path' => $path, 'url' => 'https://example.test/files/' . $path];
                    }
                }

                return $urls;
            });

        $this->service = new ProduksiService(
            $this->repo,
            $this->createMock(ProduksiFileService::class),
            $this->createMock(NotifikasiService::class),
            $fileAccessService,
            $this->createMock(FinanceLedgerService::class),
            $this->createMock(KonsumenService::class),
            new CashoutSourceRepository($this->testDb),
            $this->testDb
        );
    }

    private function resetSchema(): void
    {
        foreach ([
            'db_produksi_jalan_progress_history',
            'db_produksi_jalan_segmen',
            'db_others',
            'db_jalan',
            'db_cluster',
            'db_users',
        ] as $table) {
            $this->testDb->query('DROP TABLE IF EXISTS ' . $table);
        }

        $this->testDb->query('CREATE TABLE db_users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username TEXT NULL
        )');

        $this->testDb->query('CREATE TABLE db_cluster (
            id_cluster INTEGER PRIMARY KEY AUTOINCREMENT,
            id_proyek INTEGER NOT NULL,
            nama_cluster TEXT NOT NULL
        )');

        $this->testDb->query('CREATE TABLE db_jalan (
            id_jalan INTEGER PRIMARY KEY AUTOINCREMENT,
            id_cluster INTEGER NOT NULL,
            nama_jalan TEXT NOT NULL
        )');

        $this->testDb->query('CREATE TABLE db_others (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            id_jalan INTEGER NULL,
            tipe TEXT NOT NULL,
            scope TEXT NULL,
            nama TEXT NULL,
            points TEXT NULL,
            arah_points TEXT NULL,
            progres INTEGER DEFAULT 0,
            planning_luas TEXT NULL,
            planning_keterangan TEXT NULL,
            produksi_luas TEXT NULL,
            produksi_keterangan TEXT NULL,
            produksi_add_by INTEGER NULL,
            produksi_created_at TEXT NULL,
            produksi_edit_by INTEGER NULL,
            produksi_updated_at TEXT NULL
        )');

        $this->testDb->query('CREATE TABLE db_produksi_jalan_segmen (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            id_others INTEGER NOT NULL,
            nama_segmen TEXT NOT NULL,
            titik_awal INTEGER NOT NULL,
            titik_akhir INTEGER NOT NULL,
            progres INTEGER DEFAULT 0,
            jenis_pekerjaan TEXT DEFAULT "Basecourse",
            produksi_luas TEXT NULL,
            keterangan TEXT NULL,
            add_by INTEGER NULL,
            created_at TEXT NULL,
            edit_by INTEGER NULL,
            updated_at TEXT NULL,
            deleted_at TEXT NULL
        )');

        $this->testDb->query('CREATE TABLE db_produksi_jalan_progress_history (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            id_others INTEGER NOT NULL,
            id_segmen INTEGER NULL,
            titik_awal INTEGER NULL,
            titik_akhir INTEGER NULL,
            jenis_pekerjaan TEXT NULL,
            progres INTEGER DEFAULT 0,
            produksi_luas TEXT NULL,
            keterangan TEXT NULL,
            foto TEXT NULL,
            add_by INTEGER NULL,
            created_at TEXT NULL
        )');

        $this->testDb->resetDataCache();

        $this->testDb->table('users')->insert(['id' => 7, 'username' => 'produksi_tester']);
        $this->testDb->table('cluster')->insertBatch([
            ['id_cluster' => 1, 'id_proyek' => 10, 'nama_cluster' => 'Cluster Anggrek'],
            ['id_cluster' => 2, 'id_proyek' => 20, 'nama_cluster' => 'Cluster Lain'],
        ]);
        $this->testDb->table('jalan')->insertBatch([
            ['id_jalan' => 101, 'id_cluster' => 1, 'nama_jalan' => 'Jl. Utama'],
            ['id_jalan' => 102, 'id_cluster' => 2, 'nama_jalan' => 'Jl. Proyek Lain'],
        ]);
        $this->testDb->table('others')->insertBatch([
            [
                'id'          => 50,
                'id_jalan'    => 101,
                'tipe'        => 'jalan',
                'scope'       => 'siteplan',
                'nama'        => 'Poros Utama',
                'points'      => '0,0,100,0,100,20,0,20',
                'arah_points' => '0,10,100,10',
                'progres'     => 0,
            ],
            [
                'id'          => 51,
                'id_jalan'    => 101,
                'tipe'        => 'fasum',
                'scope'       => 'siteplan',
                'nama'        => 'Taman Bermain',
                'points'      => '10,10,30,10,30,30,10,30',
                'arah_points' => null,
                'progres'     => 0,
            ],
            [
                'id'          => 52,
                'id_jalan'    => 102,
                'tipe'        => 'jalan',
                'scope'       => 'siteplan',
                'nama'        => 'Jalan Proyek Lain',
                'points'      => '0,0,50,0,50,10,0,10',
                'arah_points' => null,
                'progres'     => 0,
            ],
        ]);
    }

    /**
     * @dataProvider invalidRangeAndProgresProvider
     */
    public function testSaveJalanSegmentRejectsInvalidRangeAndProgres(array $payload, string $expectedErrorKey): void
    {
        try {
            $this->service->saveJalanSegment($payload, [], 7);
            $this->fail('Seharusnya melempar ServiceException 422.');
        } catch (ServiceException $e) {
            $this->assertSame(422, $e->getStatusCode());
            $this->assertArrayHasKey($expectedErrorKey, $e->getErrors());
        }
    }

    public static function invalidRangeAndProgresProvider(): array
    {
        return [
            'titik_awal equals titik_akhir' => [
                ['id_others' => 50, 'titik_awal' => 30, 'titik_akhir' => 30, 'progres' => 50],
                'titik_akhir',
            ],
            'titik_awal greater than titik_akhir' => [
                ['id_others' => 50, 'titik_awal' => 60, 'titik_akhir' => 20, 'progres' => 50],
                'titik_akhir',
            ],
            'titik_awal negative' => [
                ['id_others' => 50, 'titik_awal' => -1, 'titik_akhir' => 20, 'progres' => 50],
                'titik_awal',
            ],
            'titik_akhir exceeds 100' => [
                ['id_others' => 50, 'titik_awal' => 10, 'titik_akhir' => 101, 'progres' => 50],
                'titik_akhir',
            ],
            'progres negative' => [
                ['id_others' => 50, 'titik_awal' => 0, 'titik_akhir' => 30, 'progres' => -5],
                'progres',
            ],
            'progres exceeds 100' => [
                ['id_others' => 50, 'titik_awal' => 0, 'titik_akhir' => 30, 'progres' => 105],
                'progres',
            ],
        ];
    }

    public function testSaveJalanSegmentEnforcesNonOverlappingAndAllowsBoundaryTouchAndSelfUpdate(): void
    {
        // [0, 30] lulus dan auto-fill nama_segmen & jenis_pekerjaan default
        $res1 = $this->service->saveJalanSegment([
            'id_others'   => 50,
            'titik_awal'  => 0,
            'titik_akhir' => 30,
            'progres'     => 100,
        ], [], 7);

        $seg1Id = (int) $res1['segment']->id;
        $this->assertSame('Segmen 0% - 30%', $res1['segment']->nama_segmen);
        $this->assertSame('Basecourse', $res1['segment']->jenis_pekerjaan);
        $this->assertSame(30, $res1['progres_total']);

        // [30, 70] menyentuh titik batas 30 -> WAJIB LULUS
        $res2 = $this->service->saveJalanSegment([
            'id_others'       => 50,
            'nama_segmen'     => 'Segmen Tengah',
            'titik_awal'      => 30,
            'titik_akhir'     => 70,
            'progres'         => 50,
            'jenis_pekerjaan' => 'Cor Beton',
        ], [], 7);

        $seg2Id = (int) $res2['segment']->id;
        $this->assertCount(2, $res2['segments']);
        // 30*100 + 40*50 = 5000 / 100 = 50
        $this->assertSame(50, $res2['progres_total']);

        // [20, 50] bertabrakan dengan kedua segmen -> DITOLAK 422
        try {
            $this->service->saveJalanSegment([
                'id_others'   => 50,
                'titik_awal'  => 20,
                'titik_akhir' => 50,
                'progres'     => 80,
            ], [], 7);
            $this->fail('Segmen overlapping [20, 50] seharusnya ditolak 422.');
        } catch (ServiceException $e) {
            $this->assertSame(422, $e->getStatusCode());
            $this->assertStringContainsString('bertabrakan', $e->getMessage());
        }

        // Hapus segmen [30, 70] lalu perlebar segmen 1 menjadi [0, 40] -> LULUS (self update)
        $this->service->deleteJalanSegment($seg2Id, 7);
        $resUpdate = $this->service->saveJalanSegment([
            'id_others'   => 50,
            'id_segmen'   => $seg1Id,
            'nama_segmen' => 'Segmen 1 Diperluas',
            'titik_awal'  => 0,
            'titik_akhir' => 40,
            'progres'     => 100,
        ], [], 7);

        $this->assertSame($seg1Id, (int) $resUpdate['segment']->id);
        $this->assertSame(0, (int) $resUpdate['segment']->titik_awal);
        $this->assertSame(40, (int) $resUpdate['segment']->titik_akhir);
        $this->assertSame(40, $resUpdate['progres_total']);
    }

    public function testWeightedProgresAggregateAndSegmentDeletion(): void
    {
        // [0, 40] @ 100% -> 4000
        $first = $this->service->saveJalanSegment([
            'id_others'       => 50,
            'nama_segmen'     => 'Segmen A',
            'titik_awal'      => 0,
            'titik_akhir'     => 40,
            'progres'         => 100,
            'jenis_pekerjaan' => 'Aspal',
        ], [], 7);
        $this->assertSame(40, $first['progres_total']);

        // [40, 80] @ 50% -> 2000; total = (4000 + 2000) / 100 = 60%
        $second = $this->service->saveJalanSegment([
            'id_others'       => 50,
            'nama_segmen'     => 'Segmen B',
            'titik_awal'      => 40,
            'titik_akhir'     => 80,
            'progres'         => 50,
            'jenis_pekerjaan' => 'Basecourse',
        ], [], 7);
        $this->assertSame(60, $second['progres_total']);

        $otherRow = $this->repo->getOtherById(50);
        $this->assertSame(60, (int) $otherRow->progres);

        // Verify list jalan proyek hanya mengambil tipe = 'jalan' di proyek 10 beserta segmennya
        $list = $this->service->getJalanListForProduksi(10);
        $this->assertCount(1, $list);
        $this->assertSame(50, (int) $list[0]->id);
        $this->assertCount(2, $list[0]->segments);

        // Verify getJalanSegments mengembalikan jalan, segments, dan history
        $detail = $this->service->getJalanSegments(50);
        $this->assertCount(2, $detail['segments']);
        $this->assertCount(2, $detail['history']);

        // Hapus segmen [40, 80] -> agregat kembali menjadi 40%
        $seg2Id = (int) $second['segment']->id;
        $delRes = $this->service->deleteJalanSegment($seg2Id, 7);
        $this->assertSame($seg2Id, $delRes['deleted_id']);
        $this->assertSame(50, $delRes['id_others']);
        $this->assertSame(40, $delRes['progres_total']);
        $this->assertCount(1, $delRes['segments']);

        $otherAfterDelete1 = $this->repo->getOtherById(50);
        $this->assertSame(40, (int) $otherAfterDelete1->progres);

        // Hapus segmen terakhir -> agregat menjadi 0%
        $seg1Id = (int) $first['segment']->id;
        $delLast = $this->service->deleteJalanSegment($seg1Id, 7);
        $this->assertSame(0, $delLast['progres_total']);
        $this->assertSame([], $delLast['segments']);

        $otherAfterDeleteAll = $this->repo->getOtherById(50);
        $this->assertSame(0, (int) $otherAfterDeleteAll->progres);
    }

    public function testGetJalanSegmentsSupportsHistoryLimitUpTo200AndIdSegmenFilter(): void
    {
        $seg1 = $this->service->saveJalanSegment([
            'id_others'   => 50,
            'nama_segmen' => 'Segmen Satu',
            'titik_awal'  => 0,
            'titik_akhir' => 30,
            'progres'     => 40,
        ], [], 7);
        $seg2 = $this->service->saveJalanSegment([
            'id_others'   => 50,
            'nama_segmen' => 'Segmen Dua',
            'titik_awal'  => 30,
            'titik_akhir' => 70,
            'progres'     => 60,
        ], [], 7);

        $seg1Id = (int) $seg1['segment']->id;
        $seg2Id = (int) $seg2['segment']->id;

        $batch = [];
        for ($i = 1; $i <= 205; $i++) {
            $batch[] = [
                'id_others'       => 50,
                'id_segmen'       => ($i % 2 === 0) ? $seg2Id : $seg1Id,
                'titik_awal'      => 0,
                'titik_akhir'     => 30,
                'jenis_pekerjaan' => 'Basecourse',
                'progres'         => 50,
                'keterangan'      => 'Log #' . $i,
                'add_by'          => 7,
                'created_at'      => '2026-12-05 10:00:00',
            ];
        }
        $this->testDb->table('produksi_jalan_progress_history')->insertBatch($batch);

        // Default limit = 50
        $defaultRes = $this->service->getJalanSegments(50);
        $this->assertCount(50, $defaultRes['history']);

        // Limit 200 diizinkan (sebelumnya terpotong 100 di repository)
        $limit200Res = $this->service->getJalanSegments(50, 7, 200);
        $this->assertCount(200, $limit200Res['history']);

        // Limit > 200 di-clamp maksimal 200
        $clampedRes = $this->service->getJalanSegments(50, 7, 350);
        $this->assertCount(200, $clampedRes['history']);

        // Filter id_segmen hanya mengembalikan history milik segmen target
        $filteredRes = $this->service->getJalanSegments(50, 7, 200, $seg1Id);
        $this->assertNotEmpty($filteredRes['history']);
        foreach ($filteredRes['history'] as $row) {
            $this->assertSame($seg1Id, (int) $row->id_segmen);
        }
    }

    public function testGetJalanSegmentsRejectsNonJalanOrMissingOtherWith404(): void
    {
        try {
            $this->service->getJalanSegments(51); // fasum, bukan jalan
            $this->fail('Seharusnya melempar 404 untuk tipe non-jalan.');
        } catch (ServiceException $e) {
            $this->assertSame(404, $e->getStatusCode());
        }

        try {
            $this->service->getJalanSegments(9999);
            $this->fail('Seharusnya melempar 404 untuk id_others tidak ditemukan.');
        } catch (ServiceException $e) {
            $this->assertSame(404, $e->getStatusCode());
        }
    }

    public function testAddJalanControllerEndpointReturns410Gone(): void
    {
        $controller = new ProduksiController(
            $this->repo,
            $this->service,
            $this->createMock(ProduksiFileService::class),
            $this->createMock(FileAccessService::class),
            $this->createMock(ActiveProyekService::class),
            $this->createMock(Mpdf_lib::class)
        );
        $controller->initController(
            \Config\Services::incomingrequest(null, false),
            \Config\Services::response(null, false),
            \Config\Services::logger(false)
        );

        $response = $controller->add_jalan();
        $this->assertSame(410, $response->getStatusCode());

        $json = json_decode((string) $response->getBody(), true);
        $this->assertIsArray($json);
        $this->assertFalse($json['success']);
        $this->assertStringContainsString('dinonaktifkan', $json['messages']);
        $this->assertArrayHasKey('token', $json);
    }
}
